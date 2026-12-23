<?php
// DELETE /api/v1/games/{game}/bans/{ban} (players:write, confirm=DELETE) - remove a player ban
require_once(__DIR__ . "/../../../lib/db.php");
require_once(__DIR__ . "/../../../lib/apiAuth.php");
require_once(__DIR__ . "/../../../lib/maintenance.php");
require_once(__DIR__ . "/../../../models/Game.php");
require_once(__DIR__ . "/../../../models/Ban.php");

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'DELETE') {
  api_reply_error('Request method not allowed', 'MethodNotAllowed', 405);
}

$ctx = api_authenticate_bearer(['players:write'], false, [10, 60]);
check_maintenance_api();

$gameId = isset($_GET['game']) ? (int)$_GET['game'] : 0;
$banId = isset($_GET['ban']) ? (int)$_GET['ban'] : 0;
if ($gameId <= 0 || $banId <= 0) {
  api_reply_error('Invalid game or ban id', 'ValidationError', 400);
}
if (!api_game_for_write($gameId, $ctx['user_id'])) {
  api_reply_error('Ban not found', 'NotFoundError', 404);
}

$result = exec_query("SELECT ban_id, player_id, player_name, ip, game_id, created_at FROM $dbTableBans WHERE ban_id = ? AND game_id = ? LIMIT 1", ["ii", $banId, $gameId]);
$ban = $result->num_rows ? $result->fetch_assoc() : null;
if (!$ban) {
  api_reply_error('Ban not found', 'NotFoundError', 404);
}

$data = api_request_data();
$confirm = isset($data['confirm']) && is_string($data['confirm']) ? $data['confirm'] : '';
api_require_confirmation($confirm, 'DELETE');

exec_query("DELETE FROM $dbTableBans WHERE ban_id = ? AND game_id = ?", ["ii", $banId, $gameId]);
ApiToken::audit($ctx['user_id'], $ctx['token_id'], 'ban.delete', 'ban', (string)$banId, ['game_id' => $gameId, 'player_id' => (int)$ban['player_id'], 'player_name' => $ban['player_name']], api_auth_client_ip());

api_json_response(['status' => 200, 'message' => 'Ban removed', 'ban_id' => $banId]);
