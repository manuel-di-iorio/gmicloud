<?php
// GET    /api/v1/storage/player - read Player Storage for a game.
//                                 Game clients: player token (own storage).
//                                 Management: Bearer storage:read + player_id.
// PUT    /api/v1/storage/player - create or update a key (player token or
//                                 Bearer storage:write + player_id)
// DELETE /api/v1/storage/player - delete a key (same auth as PUT; confirm=<key>)
require_once(__DIR__ . "/../../../lib/db.php");
require_once(__DIR__ . "/../../../lib/apiAuth.php");
require_once(__DIR__ . "/../../../lib/maintenance.php");
require_once(__DIR__ . "/../../../lib/storage.php");
require_once(__DIR__ . "/../../../models/Game.php");
require_once(__DIR__ . "/../../../models/Player.php");
require_once(__DIR__ . "/../../../models/Ban.php");
require_once(__DIR__ . "/../../../models/PlayerStorage.php");

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$data = $method === 'GET' ? [] : storage_request_data();
[$hasGame, $rawGame] = storage_input($data, 'game');
$gameId = is_scalar($rawGame) ? (int)$rawGame : 0;
if ($gameId <= 0) {
  api_reply_error('Parameter game is required', 'ValidationError', 400);
}

/**
 * Resolve the target player and auth mode for this request.
 *
 * @return array{mode: string, player_id: int, ctx: ?array}
 *   mode "management" (Bearer token) or "player" (player token)
 */
function storage_player_request_auth(int $gameId, string $mode, array $data): array {
  if (api_auth_has_authorization()) {
    $scope = $mode === 'read' ? 'storage:read' : 'storage:write';
    $limiter = $mode === 'read' ? [120, 60] : ($mode === 'delete' ? [10, 60] : [30, 60]);
    $ctx = api_authenticate_bearer([$scope], false, $limiter);
    if ($mode !== 'read') {
      check_maintenance_api();
    }
    $game = $mode === 'read'
      ? api_game_for_read($gameId, $ctx['user_id'])
      : api_game_for_write($gameId, $ctx['user_id']);
    if (!$game) {
      api_reply_error('Game not found', 'NotFoundError', 404);
    }
    [$hasPlayer, $rawPlayer] = storage_input($data, 'player_id');
    $playerId = is_scalar($rawPlayer) ? (int)$rawPlayer : 0;
    if ($playerId <= 0) {
      api_reply_error('Parameter player_id is required with a Bearer token', 'ValidationError', 400);
    }
    if (!storage_player_exists($playerId)) {
      api_reply_error('Player not found', 'NotFoundError', 404);
    }
    return ['mode' => 'management', 'player_id' => $playerId, 'ctx' => $ctx];
  }

  if ($mode !== 'read') {
    check_maintenance_api();
  }
  $limitEndpoint = $mode === 'read' ? 'player_storage_read' : ($mode === 'delete' ? 'player_storage_delete' : 'player_storage_write');
  $limitMax = $mode === 'read' ? 120 : ($mode === 'delete' ? 30 : 60);
  check_rate_limit($limitEndpoint, $limitMax, 60);

  if (!storage_game_exists($gameId)) {
    api_reply_error('Game not found', 'NotFoundError', 404);
  }
  [$hasToken, $rawToken] = storage_input($data, 'token');
  $token = is_string($rawToken) ? $rawToken : '';
  $player = storage_player_from_token($gameId, $token);
  if ($player === null) {
    api_reply_error('Player authentication required', 'AuthenticationRequired', 401);
  }
  $playerId = (int)$player['player_id'];
  $ban = Ban::getByPlayerAndGame($playerId, $gameId);
  if ($ban && $ban->num_rows) {
    api_reply_error('Player is banned for this game', 'AuthorizationError', 403);
  }
  return ['mode' => 'player', 'player_id' => $playerId, 'ctx' => null];
}

if ($method === 'GET') {
  $auth = storage_player_request_auth($gameId, 'read', $data);
  $playerId = $auth['player_id'];

  [$hasKey, $rawKey] = storage_input($data, 'key');
  $key = '';
  if ($hasKey && $rawKey !== null && $rawKey !== '') {
    $key = storage_clean_key($rawKey);
    if ($key === '') {
      api_reply_error('Invalid storage key (1-64 chars: letters, digits, . _ : -)', 'ValidationError', 400);
    }
  }

  $rows = PlayerStorage::listByGameAndPlayer($gameId, $playerId, $key !== '' ? $key : null);
  $items = [];
  foreach ($rows as $row) {
    $items[] = PlayerStorage::itemPayload($row);
  }
  api_json_response([
    'status' => 200,
    'game_id' => $gameId,
    'player_id' => $playerId,
    'items' => $items,
    'count' => count($items),
  ]);
}

if ($method === 'PUT') {
  $auth = storage_player_request_auth($gameId, 'write', $data);
  $playerId = $auth['player_id'];

  [$hasKey, $rawKey] = storage_input($data, 'key');
  $key = $hasKey ? storage_clean_key($rawKey) : '';
  if ($key === '') {
    api_reply_error('Invalid storage key (1-64 chars: letters, digits, . _ : -)', 'ValidationError', 400);
  }
  if (!array_key_exists('value', $data)) {
    api_reply_error('Parameter value is required', 'ValidationError', 400);
  }
  $encoded = storage_value_encode($data['value']);
  if ($encoded === null) {
    api_reply_error('Parameter value is not valid JSON', 'ValidationError', 400);
  }
  $size = strlen($encoded);
  if ($size > STORAGE_VALUE_MAX_BYTES) {
    api_reply_error('Storage value exceeds the ' . STORAGE_VALUE_MAX_BYTES . ' byte limit', 'ValidationError', 400);
  }

  $existing = PlayerStorage::getRow($gameId, $playerId, $key);
  if ($existing === null && PlayerStorage::countByPlayer($gameId, $playerId) >= STORAGE_MAX_PLAYER_KEYS) {
    api_reply_error('Player storage key limit reached (max ' . STORAGE_MAX_PLAYER_KEYS . ')', 'ValidationError', 400);
  }

  $saved = PlayerStorage::set($gameId, $playerId, $key, $encoded, $size);
  $item = PlayerStorage::itemPayload($saved['row']);
  if ($auth['ctx'] !== null) {
    ApiToken::audit($auth['ctx']['user_id'], $auth['ctx']['token_id'], 'player_storage.set', 'player_storage', $gameId . ':' . $playerId . ':' . $key, [
      'game_id' => $gameId,
      'player_id' => $playerId,
      'key' => $key,
      'size' => $size,
      'created' => $saved['created'],
    ], api_auth_client_ip());
  }

  api_json_response([
    'status' => 200,
    'game_id' => $gameId,
    'player_id' => $playerId,
    'created' => $saved['created'],
    'item' => $item,
  ]);
}

if ($method === 'DELETE') {
  $auth = storage_player_request_auth($gameId, 'delete', $data);
  $playerId = $auth['player_id'];

  [$hasKey, $rawKey] = storage_input($data, 'key');
  $key = $hasKey ? storage_clean_key($rawKey) : '';
  if ($key === '') {
    api_reply_error('Invalid storage key (1-64 chars: letters, digits, . _ : -)', 'ValidationError', 400);
  }
  if (PlayerStorage::getRow($gameId, $playerId, $key) === null) {
    api_reply_error('Storage key not found', 'NotFoundError', 404);
  }
  [$hasConfirm, $rawConfirm] = storage_input($data, 'confirm');
  $confirm = is_string($rawConfirm) ? $rawConfirm : '';
  api_require_confirmation($confirm, $key);

  PlayerStorage::delete($gameId, $playerId, $key);
  if ($auth['ctx'] !== null) {
    ApiToken::audit($auth['ctx']['user_id'], $auth['ctx']['token_id'], 'player_storage.delete', 'player_storage', $gameId . ':' . $playerId . ':' . $key, [
      'game_id' => $gameId,
      'player_id' => $playerId,
      'key' => $key,
    ], api_auth_client_ip());
  }

  api_json_response([
    'status' => 200,
    'message' => 'Player storage key deleted',
    'game_id' => $gameId,
    'player_id' => $playerId,
    'key' => $key,
  ]);
}

api_reply_error('Request method not allowed', 'MethodNotAllowed', 405);
