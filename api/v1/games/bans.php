<?php
// GET  /api/v1/games/{game}/bans (players:read) - list player bans
// POST /api/v1/games/{game}/bans (players:write) - ban a player and delete their scores for this game
require_once(__DIR__ . "/../../../lib/db.php");
require_once(__DIR__ . "/../../../lib/apiAuth.php");
require_once(__DIR__ . "/../../../lib/maintenance.php");
require_once(__DIR__ . "/../../../models/Game.php");
require_once(__DIR__ . "/../../../models/Player.php");
require_once(__DIR__ . "/../../../models/Score.php");
require_once(__DIR__ . "/../../../models/Ban.php");

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$gameId = isset($_GET['game']) ? (int)$_GET['game'] : 0;
if ($gameId <= 0) {
  api_reply_error('Invalid game id', 'ValidationError', 400);
}

if ($method === 'GET') {
  $ctx = api_authenticate_bearer(['players:read'], false, [120, 60]);
  if (!api_game_for_read($gameId, $ctx['user_id'])) {
    api_reply_error('Game not found', 'NotFoundError', 404);
  }
  $result = exec_query(
    "SELECT ban_id, player_id, player_name, ip, game_id, created_at FROM $dbTableBans WHERE game_id = ? ORDER BY created_at DESC, ban_id DESC LIMIT 500",
    ["i", $gameId]
  );
  $bans = [];
  while ($row = $result->fetch_assoc()) {
    $bans[] = api_ban_payload($row);
  }
  api_json_response(['status' => 200, 'game_id' => $gameId, 'bans' => $bans]);
}

if ($method === 'POST') {
  $ctx = api_authenticate_bearer(['players:write'], false, [30, 60]);
  check_maintenance_api();
  if (!api_game_for_write($gameId, $ctx['user_id'])) {
    api_reply_error('Game not found', 'NotFoundError', 404);
  }
  $data = api_request_data();

  $playerId = isset($data['player_id']) ? (int)$data['player_id'] : 0;
  $playerName = isset($data['player_name']) && is_string($data['player_name']) ? trim($data['player_name']) : '';
  $ip = isset($data['ip']) && is_string($data['ip']) ? trim($data['ip']) : null;
  if ($ip === '') {
    $ip = null;
  }
  if ($ip !== null && strlen($ip) > 45) {
    api_reply_error('Parameter ip is too long', 'ValidationError', 400);
  }

  $player = null;
  if ($playerId > 0) {
    $result = exec_query(
      "SELECT P.player_id, P.username AS player_name, P.game_id FROM $dbTablePlayers P WHERE P.player_id = ? AND (P.game_id = ? OR EXISTS (SELECT 1 FROM $dbTableScores S WHERE S.player_id = P.player_id AND S.game_id = ?)) LIMIT 1",
      ["iii", $playerId, $gameId, $gameId]
    );
    $player = $result->num_rows ? $result->fetch_assoc() : null;
    if (!$player) {
      api_reply_error('Player not found for this game', 'NotFoundError', 404);
    }
  } elseif ($playerName !== '') {
    if (mb_strlen($playerName) > 32) {
      api_reply_error('Parameter player_name must be at most 32 characters', 'ValidationError', 400);
    }
    $existing = Player::getByName($playerName);
    if ($existing->num_rows) {
      $player = $existing->fetch_assoc();
    } else {
      Player::create($playerName, $gameId);
      $fresh = Player::getByName($playerName);
      $player = $fresh->num_rows ? $fresh->fetch_assoc() : null;
    }
    if (!$player) {
      api_reply_error('Unable to resolve player', 'InternalServerError', 500);
    }
  } else {
    api_reply_error('Parameter player_id or player_name is required', 'ValidationError', 400);
  }

  $resolvedPlayerId = (int)$player['player_id'];
  $resolvedName = (string)($player['player_name'] ?? $player['username'] ?? $playerName);
  $existingBan = Ban::getByPlayerAndGame($resolvedPlayerId, $gameId);
  if ($existingBan->num_rows) {
    api_reply_error('Player is already banned for this game', 'ValidationError', 400);
  }

  try {
    $db->begin_transaction();
    Score::deleteByPlayerAndGame($resolvedPlayerId, $gameId);
    Ban::add($resolvedPlayerId, $resolvedName, $ip, $gameId);
    if (!$db->commit()) {
      throw new Exception('TransactionCommitFailed');
    }
  } catch (Throwable $e) {
    $db->rollback();
    api_reply_error('Unable to ban player', 'InternalServerError', 500);
  }

  $banResult = exec_query(
    "SELECT ban_id, player_id, player_name, ip, game_id, created_at FROM $dbTableBans WHERE player_id = ? AND game_id = ? ORDER BY ban_id DESC LIMIT 1",
    ["ii", $resolvedPlayerId, $gameId]
  );
  $ban = $banResult->num_rows ? $banResult->fetch_assoc() : [];

  ApiToken::audit($ctx['user_id'], $ctx['token_id'], 'ban.create', 'ban', isset($ban['ban_id']) ? (string)$ban['ban_id'] : null, ['game_id' => $gameId, 'player_id' => $resolvedPlayerId, 'player_name' => $resolvedName], api_auth_client_ip());
  api_json_response(['status' => 201, 'ban' => api_ban_payload($ban)], 201);
}

api_reply_error('Request method not allowed', 'MethodNotAllowed', 405);
