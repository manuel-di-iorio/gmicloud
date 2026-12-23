<?php
// DELETE /api/v1/teams/{team}/members/{user} (teams:write, confirm=DELETE) - remove a team member (team admin)
require_once(__DIR__ . "/../../../lib/db.php");
require_once(__DIR__ . "/../../../lib/apiAuth.php");
require_once(__DIR__ . "/../../../lib/maintenance.php");
require_once(__DIR__ . "/../../../models/Team.php");

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'DELETE') {
  api_reply_error('Request method not allowed', 'MethodNotAllowed', 405);
}

$ctx = api_authenticate_bearer(['teams:write'], false, [10, 60]);
check_maintenance_api();

$teamId = isset($_GET['team']) ? (int)$_GET['team'] : 0;
$targetUserId = isset($_GET['user']) ? (int)$_GET['user'] : 0;
if ($teamId <= 0 || $targetUserId <= 0) {
  api_reply_error('Invalid team or user id', 'ValidationError', 400);
}

$userId = (int)$ctx['user_id'];
api_team_require_admin($teamId, $userId);

$memberResult = Team::getMember($teamId, $targetUserId);
if (!$memberResult || !$memberResult->num_rows) {
  api_reply_error('Team member not found', 'NotFoundError', 404);
}
if ($targetUserId === $userId) {
  api_reply_error('You cannot remove yourself from the team', 'ValidationError', 400);
}

$data = api_request_data();
$confirm = isset($data['confirm']) && is_string($data['confirm']) ? $data['confirm'] : '';
api_require_confirmation($confirm, 'DELETE');

Team::removeMember($teamId, $userId, $targetUserId);
ApiToken::audit($userId, $ctx['token_id'], 'team.member.remove', 'team', (string)$teamId, ['user_id' => $targetUserId], api_auth_client_ip());
api_json_response(['status' => 200, 'message' => 'Team member removed', 'team_id' => $teamId, 'user_id' => $targetUserId]);
