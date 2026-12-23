<?php
// GET  /api/v1/games  (games:read)  - list games accessible to the token owner
// POST /api/v1/games  (games:write) - create a game (client_secret is not returned)
require_once(__DIR__ . "/../../../lib/db.php");
require_once(__DIR__ . "/../../../lib/apiAuth.php");
require_once(__DIR__ . "/../../../lib/maintenance.php");
require_once(__DIR__ . "/../../../models/Game.php");
require_once(__DIR__ . "/../../../models/Team.php");

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));

if ($method === 'GET') {
  $ctx = api_authenticate_bearer(['games:read'], false, [120, 60]);
  $userId = $ctx['user_id'];

  $sql = "SELECT G.game_id, G.name, G.user_id, G.team_id, G.require_player_auth, G.created_at, G.updated_at,
                 T.name AS team_name, TM.role AS team_role
          FROM $dbTableGames G
          LEFT JOIN $dbTableTeams T ON T.team_id = G.team_id
          LEFT JOIN $dbTableTeamMembers TM ON G.team_id = TM.team_id AND TM.user_id = ?
          WHERE G.user_id = ? OR TM.id IS NOT NULL";
  $params = ["ii", $userId, $userId];

  $teamFilter = isset($_GET['team_id']) && $_GET['team_id'] !== '' ? (int)$_GET['team_id'] : null;
  if ($teamFilter !== null) {
    $sql .= " AND G.team_id = ?";
    $params[0] .= "i";
    $params[] = $teamFilter;
  }
  $search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
  if ($search !== '') {
    $sql .= " AND G.name LIKE ?";
    $params[0] .= "s";
    $params[] = "%" . $search . "%";
  }
  $sql .= " ORDER BY G.name ASC, G.game_id ASC LIMIT 500";

  $result = exec_query($sql, $params);
  $games = [];
  while ($row = $result->fetch_assoc()) {
    if ((int)$row['user_id'] === $userId) {
      $row['_role'] = 'owner';
    } elseif (($row['team_role'] ?? '') === 'admin') {
      $row['_role'] = 'team_admin';
    } else {
      $row['_role'] = 'team_member';
    }
    unset($row['user_id'], $row['team_role']);
    $games[] = api_game_payload($row);
  }

  api_json_response(['status' => 200, 'games' => $games]);
}

if ($method === 'POST') {
  $ctx = api_authenticate_bearer(['games:write'], false, [30, 60]);
  check_maintenance_api();
  $data = api_request_data();

  $name = isset($data['name']) && is_string($data['name']) ? trim($data['name']) : '';
  if ($name === '' || mb_strlen($name) > 100) {
    api_reply_error('Parameter name is required (1-100 characters)', 'ValidationError', 400);
  }

  $userId = $ctx['user_id'];
  $teamId = null;
  if (array_key_exists('team_id', $data) && $data['team_id'] !== null && $data['team_id'] !== '') {
    $teamId = (int)$data['team_id'];
    if ($teamId <= 0 || !Team::isAdmin($teamId, $userId)) {
      api_reply_error('Team not found or you are not a team admin', 'ValidationError', 400);
    }
  }

  $requirePlayerAuth = !empty($data['require_player_auth']);
  $clientSecret = bin2hex(random_bytes(16));
  Game::create($userId, $name, $clientSecret, $teamId, $requirePlayerAuth);
  $gameId = (int)$db->insert_id;

  ApiToken::audit($userId, $ctx['token_id'], 'game.create', 'game', (string)$gameId, ['name' => $name, 'team_id' => $teamId], api_auth_client_ip());

  $game = api_game_for_write($gameId, $userId);
  api_json_response(['status' => 201, 'game' => api_game_payload($game)], 201);
}

api_reply_error('Request method not allowed', 'MethodNotAllowed', 405);
