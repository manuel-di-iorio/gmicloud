<?php
// GET /api/v1/games/{game}/analytics (analytics:read) - aggregate statistics already available in the dashboard
require_once(__DIR__ . "/../../../lib/db.php");
require_once(__DIR__ . "/../../../lib/apiAuth.php");
require_once(__DIR__ . "/../../../models/Game.php");
require_once(__DIR__ . "/../../../models/Score.php");
require_once(__DIR__ . "/../../../models/GameStorage.php");
require_once(__DIR__ . "/../../../models/PlayerStorage.php");

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'GET') {
  api_reply_error('Request method not allowed', 'MethodNotAllowed', 405);
}

$ctx = api_authenticate_bearer(['analytics:read'], false, [120, 60]);
$gameId = isset($_GET['game']) ? (int)$_GET['game'] : 0;
if ($gameId <= 0) {
  api_reply_error('Invalid game id', 'ValidationError', 400);
}
if (!api_game_for_read($gameId, $ctx['user_id'])) {
  api_reply_error('Game not found', 'NotFoundError', 404);
}

$totalResult = exec_query("SELECT COUNT(*) AS c FROM $dbTableScores WHERE game_id = ?", ["i", $gameId]);
$scoresTotal = (int)($totalResult->fetch_assoc()['c'] ?? 0);
$prodResult = exec_query("SELECT COUNT(*) AS c FROM $dbTableScores WHERE game_id = ? AND env = 'production'", ["i", $gameId]);
$scoresProduction = (int)($prodResult->fetch_assoc()['c'] ?? 0);
$testResult = exec_query("SELECT COUNT(*) AS c FROM $dbTableScores WHERE game_id = ? AND env = 'test'", ["i", $gameId]);
$scoresTest = (int)($testResult->fetch_assoc()['c'] ?? 0);
$playersResult = exec_query("SELECT COUNT(DISTINCT player_id) AS c FROM $dbTableScores WHERE game_id = ?", ["i", $gameId]);
$playersTotal = (int)($playersResult->fetch_assoc()['c'] ?? 0);
$bansResult = exec_query("SELECT COUNT(*) AS c FROM $dbTableBans WHERE game_id = ?", ["i", $gameId]);
$bansTotal = (int)($bansResult->fetch_assoc()['c'] ?? 0);
$lastResult = exec_query("SELECT MAX(created_at) AS last_score_at FROM $dbTableScores WHERE game_id = ?", ["i", $gameId]);
$lastScoreAt = $lastResult->fetch_assoc()['last_score_at'] ?? null;
$gameStorageBytes = GameStorage::totalBytesByGame($gameId);
$playerStorageBytes = PlayerStorage::totalBytesByGame($gameId);

$scoresPerDay = [];
$result = Score::getScoresOverTimeByGame($gameId, 30);
while ($row = $result->fetch_assoc()) {
  $scoresPerDay[] = ['day' => (string)$row['day'], 'count' => (int)$row['count']];
}

$leaderboardStats = [];
$result = Score::getScoresByLeaderboardByGame($gameId);
while ($row = $result->fetch_assoc()) {
  $leaderboardStats[] = [
    'leaderboard_id' => (int)$row['leaderboard_id'],
    'name' => (string)$row['name'],
    'count' => (int)$row['count'],
  ];
}

api_json_response([
  'status' => 200,
  'game_id' => $gameId,
  'scores_total' => $scoresTotal,
  'scores_production' => $scoresProduction,
  'scores_test' => $scoresTest,
  'players_total' => $playersTotal,
  'leaderboards_total' => (int)Game::getLeaderboardCountByGame($gameId),
  'bans_total' => $bansTotal,
  'storage_total_bytes' => $gameStorageBytes + $playerStorageBytes,
  'game_storage_bytes' => $gameStorageBytes,
  'player_storage_bytes' => $playerStorageBytes,
  'last_score_at' => $lastScoreAt,
  'scores_per_day' => $scoresPerDay,
  'leaderboards' => $leaderboardStats,
]);
