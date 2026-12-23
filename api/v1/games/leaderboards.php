<?php
// GET  /api/v1/games/{game}/leaderboards (leaderboards:read)  - list leaderboards
// POST /api/v1/games/{game}/leaderboards (leaderboards:write) - create a leaderboard
require_once(__DIR__ . "/../../../lib/db.php");
require_once(__DIR__ . "/../../../lib/apiAuth.php");
require_once(__DIR__ . "/../../../lib/maintenance.php");
require_once(__DIR__ . "/../../../models/Game.php");
require_once(__DIR__ . "/../../../models/Leaderboard.php");

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$gameId = isset($_GET['game']) ? (int)$_GET['game'] : 0;
if ($gameId <= 0) {
  api_reply_error('Invalid game id', 'ValidationError', 400);
}

if ($method === 'GET') {
  $ctx = api_authenticate_bearer(['leaderboards:read'], false, [120, 60]);
  if (!api_game_for_read($gameId, $ctx['user_id'])) {
    api_reply_error('Game not found', 'NotFoundError', 404);
  }
  $leaderboards = [];
  foreach (Leaderboard::listByGame($gameId) as $row) {
    $leaderboards[] = api_leaderboard_payload($row);
  }
  api_json_response(['status' => 200, 'game_id' => $gameId, 'leaderboards' => $leaderboards]);
}

if ($method === 'POST') {
  $ctx = api_authenticate_bearer(['leaderboards:write'], false, [30, 60]);
  check_maintenance_api();
  if (!api_game_for_write($gameId, $ctx['user_id'])) {
    api_reply_error('Game not found', 'NotFoundError', 404);
  }
  $data = api_request_data();

  $name = isset($data['name']) && is_string($data['name']) ? trim($data['name']) : '';
  if ($name === '' || mb_strlen($name) > 100) {
    api_reply_error('Parameter name is required (1-100 characters)', 'ValidationError', 400);
  }
  $description = isset($data['description']) && is_string($data['description']) ? trim($data['description']) : null;
  if ($description === '') {
    $description = null;
  }
  $isPrivate = !empty($data['is_private']);

  Leaderboard::create($gameId, $name, $description, $ctx['user_id'], $isPrivate);
  $leaderboardId = (int)$db->insert_id;

  ApiToken::audit($ctx['user_id'], $ctx['token_id'], 'leaderboard.create', 'leaderboard', (string)$leaderboardId, ['game_id' => $gameId, 'name' => $name, 'is_private' => $isPrivate], api_auth_client_ip());

  $row = Leaderboard::getById($leaderboardId);
  api_json_response(['status' => 201, 'leaderboard' => api_leaderboard_payload($row)], 201);
}

api_reply_error('Request method not allowed', 'MethodNotAllowed', 405);
