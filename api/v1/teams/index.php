<?php
// GET  /api/v1/teams (teams:read)  - list teams of the token user
// POST /api/v1/teams (teams:write) - create a team (token user becomes team admin)
require_once(__DIR__ . "/../../../lib/db.php");
require_once(__DIR__ . "/../../../lib/apiAuth.php");
require_once(__DIR__ . "/../../../lib/maintenance.php");
require_once(__DIR__ . "/../../../models/Team.php");

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));

if ($method === 'GET') {
  $ctx = api_authenticate_bearer(['teams:read'], false, [120, 60]);
  $nameFilter = isset($_GET['name']) && is_string($_GET['name']) ? trim($_GET['name']) : null;
  if ($nameFilter !== null && mb_strlen($nameFilter) > 100) {
    api_reply_error('Parameter name must be at most 100 characters', 'ValidationError', 400);
  }

  $teams = [];
  $result = Team::listByUser((int)$ctx['user_id'], $nameFilter);
  while ($row = $result->fetch_assoc()) {
    $teams[] = api_team_payload($row);
  }
  api_json_response(['status' => 200, 'teams' => $teams]);
}

if ($method === 'POST') {
  $ctx = api_authenticate_bearer(['teams:write'], false, [30, 60]);
  check_maintenance_api();
  $data = api_request_data();

  $name = isset($data['name']) && is_string($data['name']) ? trim($data['name']) : '';
  if ($name === '' || mb_strlen($name) > 50) {
    api_reply_error('Parameter name is required (1-50 characters)', 'ValidationError', 400);
  }

  $userId = (int)$ctx['user_id'];
  $teamId = (int)Team::create($userId, $name);
  if ($teamId <= 0) {
    api_reply_error('Unable to create team', 'InternalServerError', 500);
  }

  ApiToken::audit($userId, $ctx['token_id'], 'team.create', 'team', (string)$teamId, ['name' => $name], api_auth_client_ip());

  $team = api_team_for_read($teamId, $userId);
  if (!$team) {
    api_reply_error('Unable to load team', 'InternalServerError', 500);
  }
  api_json_response(['status' => 201, 'team' => api_team_payload($team)], 201);
}

api_reply_error('Request method not allowed', 'MethodNotAllowed', 405);
