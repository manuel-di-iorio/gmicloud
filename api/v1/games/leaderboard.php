<?php
// GET    /api/v1/games/{game}/leaderboards/{leaderboard} (leaderboards:read)
// PATCH  /api/v1/games/{game}/leaderboards/{leaderboard} (leaderboards:write)
// DELETE /api/v1/games/{game}/leaderboards/{leaderboard} (leaderboards:write, confirm=<leaderboard name>)
require_once(__DIR__ . "/../../../lib/db.php");
require_once(__DIR__ . "/../../../lib/apiAuth.php");
require_once(__DIR__ . "/../../../lib/maintenance.php");
require_once(__DIR__ . "/../../../models/Game.php");
require_once(__DIR__ . "/../../../models/Leaderboard.php");

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$gameId = isset($_GET['game']) ? (int)$_GET['game'] : 0;
$leaderboardId = isset($_GET['leaderboard']) ? (int)$_GET['leaderboard'] : 0;
if ($gameId <= 0 || $leaderboardId <= 0) {
  api_reply_error('Invalid game or leaderboard id', 'ValidationError', 400);
}

$lb = Leaderboard::getById($leaderboardId);
if (!$lb || (int)$lb['game_id'] !== $gameId) {
  api_reply_error('Leaderboard not found', 'NotFoundError', 404);
}

if ($method === 'GET') {
  $ctx = api_authenticate_bearer(['leaderboards:read'], false, [120, 60]);
  if (!api_game_for_read($gameId, $ctx['user_id'])) {
    api_reply_error('Leaderboard not found', 'NotFoundError', 404);
  }
  api_json_response(['status' => 200, 'leaderboard' => api_leaderboard_payload($lb)]);
}

if ($method === 'PATCH') {
  $ctx = api_authenticate_bearer(['leaderboards:write'], false, [30, 60]);
  check_maintenance_api();
  if (!api_game_for_write($gameId, $ctx['user_id'])) {
    api_reply_error('Leaderboard not found', 'NotFoundError', 404);
  }
  $data = api_request_data();

  $name = array_key_exists('name', $data) ? (is_string($data['name']) ? trim($data['name']) : '') : (string)$lb['name'];
  if ($name === '' || mb_strlen($name) > 100) {
    api_reply_error('Parameter name must be 1-100 characters', 'ValidationError', 400);
  }
  $description = array_key_exists('description', $data)
    ? (is_string($data['description']) ? trim($data['description']) : null)
    : $lb['description'];
  if ($description === '') {
    $description = null;
  }
  $isPrivate = array_key_exists('is_private', $data) ? !empty($data['is_private']) : (bool)$lb['is_private'];

  Leaderboard::update($leaderboardId, $name, $description, $gameId, $isPrivate);
  ApiToken::audit($ctx['user_id'], $ctx['token_id'], 'leaderboard.update', 'leaderboard', (string)$leaderboardId, ['game_id' => $gameId, 'name' => $name, 'is_private' => $isPrivate], api_auth_client_ip());

  $fresh = Leaderboard::getById($leaderboardId);
  api_json_response(['status' => 200, 'leaderboard' => api_leaderboard_payload($fresh)]);
}

if ($method === 'DELETE') {
  $ctx = api_authenticate_bearer(['leaderboards:write'], false, [10, 60]);
  check_maintenance_api();
  if (!api_game_for_write($gameId, $ctx['user_id'])) {
    api_reply_error('Leaderboard not found', 'NotFoundError', 404);
  }
  $data = api_request_data();
  $confirm = isset($data['confirm']) && is_string($data['confirm']) ? $data['confirm'] : '';
  api_require_confirmation($confirm, (string)$lb['name']);

  if (count(Leaderboard::listByGame($gameId)) <= 1) {
    api_reply_error('Cannot delete the only leaderboard of the game', 'ValidationError', 400);
  }

  Leaderboard::delete($leaderboardId, $gameId);
  ApiToken::audit($ctx['user_id'], $ctx['token_id'], 'leaderboard.delete', 'leaderboard', (string)$leaderboardId, ['game_id' => $gameId, 'name' => $lb['name']], api_auth_client_ip());
  api_json_response(['status' => 200, 'message' => 'Leaderboard deleted', 'leaderboard_id' => $leaderboardId]);
}

api_reply_error('Request method not allowed', 'MethodNotAllowed', 405);
