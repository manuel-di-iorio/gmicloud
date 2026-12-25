<?php
// GET    /api/v1/storage/game   - read global game settings keys (Game Storage).
//                                 Without auth: public keys only. With Bearer
//                                 token (storage:read): all keys of the game.
// PUT    /api/v1/storage/game   - create or update a key (Bearer storage:write)
// DELETE /api/v1/storage/game   - delete a key (Bearer storage:write, confirm=<key>)
require_once(__DIR__ . "/../../../lib/db.php");
require_once(__DIR__ . "/../../../lib/apiAuth.php");
require_once(__DIR__ . "/../../../lib/maintenance.php");
require_once(__DIR__ . "/../../../lib/storage.php");
require_once(__DIR__ . "/../../../models/Game.php");
require_once(__DIR__ . "/../../../models/GameStorage.php");

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$data = $method === 'GET' ? [] : storage_request_data();
[$hasGame, $rawGame] = storage_input($data, 'game');
$gameId = is_scalar($rawGame) ? (int)$rawGame : 0;
if ($gameId <= 0) {
  api_reply_error('Parameter game is required', 'ValidationError', 400);
}

if ($method === 'GET') {
  [$hasKey, $rawKey] = storage_input($data, 'key');
  $key = '';
  if ($hasKey && $rawKey !== null && $rawKey !== '') {
    $key = storage_clean_key($rawKey);
    if ($key === '') {
      api_reply_error('Invalid storage key (1-64 chars: letters, digits, . _ : -)', 'ValidationError', 400);
    }
  }

  $management = false;
  if (api_auth_has_authorization()) {
    $ctx = api_authenticate_bearer(['storage:read'], false, [120, 60]);
    if (!api_game_for_read($gameId, $ctx['user_id'])) {
      api_reply_error('Game not found', 'NotFoundError', 404);
    }
    $management = true;
  } else {
    check_rate_limit('game_storage_read', 120, 60);
    if (!storage_game_exists($gameId)) {
      api_reply_error('Game not found', 'NotFoundError', 404);
    }
  }

  $rows = $key !== ''
    ? array_filter([GameStorage::getRow($gameId, $key, !$management)])
    : GameStorage::listByGame($gameId, !$management);
  $items = [];
  foreach ($rows as $row) {
    $items[] = GameStorage::itemPayload($row);
  }
  api_json_response([
    'status' => 200,
    'game_id' => $gameId,
    'items' => $items,
    'count' => count($items),
  ]);
}

if ($method === 'PUT') {
  $ctx = api_authenticate_bearer(['storage:write'], false, [30, 60]);
  check_maintenance_api();
  if (!api_game_for_write($gameId, $ctx['user_id'])) {
    api_reply_error('Game not found', 'NotFoundError', 404);
  }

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

  $isPublic = null;
  if (array_key_exists('is_public', $data)) {
    $isPublic = storage_parse_bool($data['is_public']);
    if ($isPublic === null) {
      api_reply_error('Parameter is_public must be a boolean', 'ValidationError', 400);
    }
  }

  $existing = GameStorage::getRow($gameId, $key);
  if ($existing === null && GameStorage::countByGame($gameId) >= STORAGE_MAX_GAME_KEYS) {
    api_reply_error('Game storage key limit reached (max ' . STORAGE_MAX_GAME_KEYS . ')', 'ValidationError', 400);
  }

  $saved = GameStorage::set($gameId, $key, $encoded, $size, $isPublic);
  $item = GameStorage::itemPayload($saved['row']);
  ApiToken::audit($ctx['user_id'], $ctx['token_id'], 'game_storage.set', 'game_storage', $gameId . ':' . $key, [
    'game_id' => $gameId,
    'key' => $key,
    'size' => $size,
    'is_public' => $item['is_public'],
    'created' => $saved['created'],
  ], api_auth_client_ip());

  api_json_response([
    'status' => 200,
    'game_id' => $gameId,
    'created' => $saved['created'],
    'item' => $item,
  ]);
}

if ($method === 'DELETE') {
  $ctx = api_authenticate_bearer(['storage:write'], false, [10, 60]);
  check_maintenance_api();
  if (!api_game_for_write($gameId, $ctx['user_id'])) {
    api_reply_error('Game not found', 'NotFoundError', 404);
  }

  [$hasKey, $rawKey] = storage_input($data, 'key');
  $key = $hasKey ? storage_clean_key($rawKey) : '';
  if ($key === '') {
    api_reply_error('Invalid storage key (1-64 chars: letters, digits, . _ : -)', 'ValidationError', 400);
  }
  if (GameStorage::getRow($gameId, $key) === null) {
    api_reply_error('Storage key not found', 'NotFoundError', 404);
  }
  [$hasConfirm, $rawConfirm] = storage_input($data, 'confirm');
  $confirm = is_string($rawConfirm) ? $rawConfirm : '';
  api_require_confirmation($confirm, $key);

  GameStorage::delete($gameId, $key);
  ApiToken::audit($ctx['user_id'], $ctx['token_id'], 'game_storage.delete', 'game_storage', $gameId . ':' . $key, [
    'game_id' => $gameId,
    'key' => $key,
  ], api_auth_client_ip());

  api_json_response([
    'status' => 200,
    'message' => 'Game storage key deleted',
    'game_id' => $gameId,
    'key' => $key,
  ]);
}

api_reply_error('Request method not allowed', 'MethodNotAllowed', 405);
