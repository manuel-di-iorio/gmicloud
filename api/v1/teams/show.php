<?php
// GET    /api/v1/teams/{team} (teams:read)  - team details (members only)
// PATCH  /api/v1/teams/{team} (teams:write) - rename a team (team admin)
// DELETE /api/v1/teams/{team} (teams:write, confirm=<team name>) - delete a team (team admin)
require_once(__DIR__ . "/../../../lib/db.php");
require_once(__DIR__ . "/../../../lib/apiAuth.php");
require_once(__DIR__ . "/../../../lib/maintenance.php");
require_once(__DIR__ . "/../../../models/Team.php");

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$teamId = isset($_GET['team']) ? (int)$_GET['team'] : 0;
if ($teamId <= 0) {
  api_reply_error('Invalid team id', 'ValidationError', 400);
}

if ($method === 'GET') {
  $ctx = api_authenticate_bearer(['teams:read'], false, [120, 60]);
  $team = api_team_for_read($teamId, (int)$ctx['user_id']);
  if (!$team) {
    api_reply_error('Team not found', 'NotFoundError', 404);
  }
  api_json_response(['status' => 200, 'team' => api_team_payload($team)]);
}

if ($method === 'PATCH') {
  $ctx = api_authenticate_bearer(['teams:write'], false, [30, 60]);
  check_maintenance_api();
  $userId = (int)$ctx['user_id'];
  $team = api_team_require_admin($teamId, $userId);

  $data = api_request_data();
  $name = isset($data['name']) && is_string($data['name']) ? trim($data['name']) : '';
  if ($name === '' || mb_strlen($name) > 50) {
    api_reply_error('Parameter name is required (1-50 characters)', 'ValidationError', 400);
  }

  $previousName = (string)$team['name'];
  Team::updateNameForAdmin($teamId, $userId, $name);
  ApiToken::audit($userId, $ctx['token_id'], 'team.update', 'team', (string)$teamId, ['name' => $name, 'previous_name' => $previousName], api_auth_client_ip());

  $fresh = api_team_for_read($teamId, $userId);
  if (!$fresh) {
    api_reply_error('Unable to load team', 'InternalServerError', 500);
  }
  api_json_response(['status' => 200, 'team' => api_team_payload($fresh)]);
}

if ($method === 'DELETE') {
  $ctx = api_authenticate_bearer(['teams:write'], false, [10, 60]);
  check_maintenance_api();
  $userId = (int)$ctx['user_id'];
  $team = api_team_require_admin($teamId, $userId);

  $data = api_request_data();
  $confirm = isset($data['confirm']) && is_string($data['confirm']) ? $data['confirm'] : '';
  api_require_confirmation($confirm, (string)$team['name']);

  Team::deleteForAdmin($teamId, $userId);
  ApiToken::audit($userId, $ctx['token_id'], 'team.delete', 'team', (string)$teamId, ['name' => $team['name']], api_auth_client_ip());
  api_json_response(['status' => 200, 'message' => 'Team deleted', 'team_id' => $teamId]);
}

api_reply_error('Request method not allowed', 'MethodNotAllowed', 405);
