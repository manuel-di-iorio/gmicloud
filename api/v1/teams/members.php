<?php
// GET  /api/v1/teams/{team}/members (teams:read)  - list team members (members only)
// POST /api/v1/teams/{team}/members (teams:write) - add a member by Discord user ID (team admin)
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
  if (!api_team_for_read($teamId, (int)$ctx['user_id'])) {
    api_reply_error('Team not found', 'NotFoundError', 404);
  }
  $members = [];
  $result = Team::getMembers($teamId);
  while ($row = $result->fetch_assoc()) {
    $members[] = api_team_member_payload($row);
  }
  api_json_response(['status' => 200, 'team_id' => $teamId, 'members' => $members]);
}

if ($method === 'POST') {
  $ctx = api_authenticate_bearer(['teams:write'], false, [30, 60]);
  check_maintenance_api();
  $userId = (int)$ctx['user_id'];
  api_team_require_admin($teamId, $userId);

  $data = api_request_data();
  $discordId = isset($data['discord_id']) && is_string($data['discord_id']) ? trim($data['discord_id']) : '';
  if ($discordId === '' || strlen($discordId) > 64) {
    api_reply_error('Parameter discord_id is required (1-64 characters)', 'ValidationError', 400);
  }

  $role = 'member';
  if (array_key_exists('role', $data) && $data['role'] !== null && $data['role'] !== '') {
    if (!is_string($data['role']) || !in_array($data['role'], ['admin', 'member'], true)) {
      api_reply_error('Parameter role must be admin or member', 'ValidationError', 400);
    }
    $role = $data['role'];
  }

  $result = Team::addMember($teamId, $userId, $discordId, $role);
  if ($result === 'not_found') {
    api_reply_error('User not found for this Discord ID', 'NotFoundError', 404);
  }
  if ($result === 'already_member') {
    api_reply_error('User is already a member of this team', 'ValidationError', 400);
  }

  $userResult = exec_query("SELECT id FROM $dbTableUsers WHERE auth_discord_id = ? LIMIT 1", ["s", $discordId]);
  $targetUser = $userResult->num_rows ? $userResult->fetch_assoc() : null;
  if (!$targetUser) {
    api_reply_error('Unable to load team member', 'InternalServerError', 500);
  }
  $targetUserId = (int)$targetUser['id'];
  $memberResult = Team::getMember($teamId, $targetUserId);
  $member = $memberResult->num_rows ? $memberResult->fetch_assoc() : null;
  if (!$member) {
    api_reply_error('Unable to load team member', 'InternalServerError', 500);
  }

  ApiToken::audit($userId, $ctx['token_id'], 'team.member.add', 'team', (string)$teamId, ['user_id' => $targetUserId, 'role' => $role], api_auth_client_ip());
  api_json_response(['status' => 201, 'member' => api_team_member_payload($member)], 201);
}

api_reply_error('Request method not allowed', 'MethodNotAllowed', 405);
