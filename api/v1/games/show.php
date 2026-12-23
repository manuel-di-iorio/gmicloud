<?php
// GET    /api/v1/games/{game} (games:read)  - game details without client_secret
// PATCH  /api/v1/games/{game} (games:write) - rename, toggle player auth, move team
// DELETE /api/v1/games/{game} (games:write) - destructive, requires confirm=<game name>
require_once(__DIR__ . "/../../../lib/db.php");
require_once(__DIR__ . "/../../../lib/apiAuth.php");
require_once(__DIR__ . "/../../../lib/maintenance.php");
require_once(__DIR__ . "/../../../models/Game.php");
require_once(__DIR__ . "/../../../models/Team.php");

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$gameId = isset($_GET['game']) ? (int)$_GET['game'] : 0;
if ($gameId <= 0) {
  api_reply_error('Invalid game id', 'ValidationError', 400);
}

if ($method === 'GET') {
  $ctx = api_authenticate_bearer(['games:read'], false, [120, 60]);
  $game = api_game_for_read($gameId, $ctx['user_id']);
  if (!$game) {
    api_reply_error('Game not found', 'NotFoundError', 404);
  }
  api_json_response(['status' => 200, 'game' => api_game_payload($game)]);
}

if ($method === 'PATCH') {
  $ctx = api_authenticate_bearer(['games:write'], false, [30, 60]);
  check_maintenance_api();
  $game = api_game_for_write($gameId, $ctx['user_id']);
  if (!$game) {
    api_reply_error('Game not found', 'NotFoundError', 404);
  }
  $data = api_request_data();
  $changed = [];

  if (array_key_exists('name', $data)) {
    $name = is_string($data['name']) ? trim($data['name']) : '';
    if ($name === '' || mb_strlen($name) > 100) {
      api_reply_error('Parameter name must be 1-100 characters', 'ValidationError', 400);
    }
    Game::renameWithAccess($gameId, $ctx['user_id'], $name);
    $changed['name'] = $name;
  }

  if (array_key_exists('require_player_auth', $data)) {
    $flag = !empty($data['require_player_auth']) ? 1 : 0;
    exec_query("UPDATE $dbTableGames SET require_player_auth = ? WHERE game_id = ?", ["ii", $flag, $gameId]);
    $changed['require_player_auth'] = (bool)$flag;
  }

  if (array_key_exists('team_id', $data)) {
    $teamId = ($data['team_id'] === null || $data['team_id'] === '') ? null : (int)$data['team_id'];
    if ($teamId !== null && ($teamId <= 0 || !Team::isAdmin($teamId, $ctx['user_id']))) {
      api_reply_error('Team not found or you are not a team admin', 'ValidationError', 400);
    }
    exec_query("UPDATE $dbTableGames SET team_id = ? WHERE game_id = ?", ["ii", $teamId, $gameId]);
    $changed['team_id'] = $teamId;
  }

  if (empty($changed)) {
    api_reply_error('No updatable fields provided', 'ValidationError', 400);
  }

  ApiToken::audit($ctx['user_id'], $ctx['token_id'], 'game.update', 'game', (string)$gameId, $changed, api_auth_client_ip());
  $fresh = api_game_for_write($gameId, $ctx['user_id']);
  api_json_response(['status' => 200, 'game' => api_game_payload($fresh)]);
}

if ($method === 'DELETE') {
  $ctx = api_authenticate_bearer(['games:write'], false, [10, 60]);
  check_maintenance_api();
  $game = api_game_for_write($gameId, $ctx['user_id']);
  if (!$game) {
    api_reply_error('Game not found', 'NotFoundError', 404);
  }
  $data = api_request_data();
  $confirm = isset($data['confirm']) && is_string($data['confirm']) ? $data['confirm'] : '';
  api_require_confirmation($confirm, (string)$game['name']);

  Game::deleteWithAccess($gameId, $ctx['user_id']);
  ApiToken::audit($ctx['user_id'], $ctx['token_id'], 'game.delete', 'game', (string)$gameId, ['name' => $game['name']], api_auth_client_ip());
  api_json_response(['status' => 200, 'message' => 'Game deleted', 'game_id' => $gameId]);
}

api_reply_error('Request method not allowed', 'MethodNotAllowed', 405);
