<?php
require_once(__DIR__ . "/../../../lib/db.php");
require_once(__DIR__ . "/../../../lib/insertScore.php");
require_once(__DIR__ . "/../../../lib/rateLimit.php");
require_once(__DIR__ . "/../../../lib/maintenance.php");
require_once(__DIR__ . "/../../../lib/apiAuth.php");
require_once(__DIR__ . "/../../../models/Game.php");
require_once(__DIR__ . "/../../../models/Player.php");
require_once(__DIR__ . "/../../../models/Score.php");
require_once(__DIR__ . "/../../../models/Ban.php");
require_once(__DIR__ . "/../../../models/Leaderboard.php");

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

try {
  if ($_SERVER['REQUEST_METHOD'] !== "POST") {
    api_reply_error("Request method not allowed", "MethodNotAllowed", 405);
  }

  check_maintenance_api();

  // Management mode: Authorization: Bearer gmi_... with scores:write.
  // Without the header the existing signed submission flow below is unchanged.
  if (api_auth_has_authorization()) {
    $ctx = api_authenticate_bearer(['scores:write'], false, [30, 60]);
    $data = api_request_data();

    $gameId = isset($data['game']) && $data['game'] !== ''
      ? (int)$data['game']
      : (isset($_POST['game']) && $_POST['game'] !== ''
        ? (int)$_POST['game']
        : (isset($_GET['game']) ? (int)$_GET['game'] : 0));
    if ($gameId <= 0) {
      api_reply_error("Missing parameters", "ValidationError", 400);
    }
    if (!api_game_for_write($gameId, $ctx['user_id'])) {
      api_reply_error("Game not found", "NotFoundError", 404);
    }

    $playerName = isset($data['player']) && is_string($data['player']) ? trim($data['player']) : '';
    if ($playerName === '' || mb_strlen($playerName) > 32) {
      api_reply_error("Invalid player name (1-32 characters)", "ValidationError", 400);
    }
    if (!array_key_exists('score', $data) || !is_numeric($data['score'])) {
      api_reply_error("Invalid parameter 'score'", "ValidationError", 400);
    }
    $score = (float)$data['score'];

    $insertMode = isset($data['insertMode']) && $data['insertMode'] !== '' ? (string)$data['insertMode'] : 'higher';
    if ($insertMode === 'all') {
      $insertMode = 'higher';
    }
    if ($insertMode !== 'higher' && $insertMode !== 'lower') {
      api_reply_error("Invalid parameter 'insertMode'", "ValidationError", 400);
    }

    $tags = isset($data['tags']) && $data['tags'] !== '' ? (string)$data['tags'] : null;
    $scoreData = isset($data['data']) && $data['data'] !== '' ? (string)$data['data'] : null;
    $env = isset($data['env']) && $data['env'] === 'test' ? 'test' : 'production';

    $leaderboardId = null;
    $leaderboardParam = null;
    if (isset($data['leaderboardId']) && $data['leaderboardId'] !== '') {
      $leaderboardParam = $data['leaderboardId'];
    } elseif (isset($data['leaderboard_id']) && $data['leaderboard_id'] !== '') {
      $leaderboardParam = $data['leaderboard_id'];
    }
    if ($leaderboardParam !== null) {
      if (!is_numeric($leaderboardParam)) {
        api_reply_error("Invalid leaderboardId", "ValidationError", 400);
      }
      $leaderboardId = (int)$leaderboardParam;
      $lb = Leaderboard::getById($leaderboardId);
      if (!$lb || (int)$lb['game_id'] !== $gameId) {
        api_reply_error("Invalid leaderboardId", "ValidationError", 400);
      }
    }
    if (!$leaderboardId) {
      $allLbs = Leaderboard::listByGame($gameId);
      if (empty($allLbs)) {
        api_reply_error("No leaderboard found for this game", "NotFoundError", 404);
      }
      $leaderboardId = (int)$allLbs[0]['leaderboard_id'];
    }

    $result = insert_score([
      "insertMode" => $insertMode,
      "playerName" => $playerName,
      "gameId" => $gameId,
      "score" => $score,
      "ip" => null,
      "country" => null,
      "sign" => null,
      "leaderboardId" => $leaderboardId,
      "tags" => $tags,
      "data" => $scoreData,
      "minScore" => null,
      "maxScore" => null,
      "env" => $env,
      "userId" => null,
    ]);

    ApiToken::audit(
      $ctx['user_id'],
      $ctx['token_id'],
      'score.submit',
      'score',
      (string)$result['scoreId'],
      ['game_id' => $gameId, 'leaderboard_id' => $leaderboardId, 'player' => $playerName, 'score' => $result['score'], 'env' => $env],
      api_auth_client_ip()
    );

    echo json_encode([
      "status" => 200,
      "score" => $result["score"],
      "scoreAction" => $result["scoreAction"],
      "position" => $result["position"],
      "score_id" => (int)$result["scoreId"],
    ]);
    return;
  }

  check_rate_limit('add_score', 10, 60);

  $result = process_score_submission($_POST);

  if (!$result['ok']) {
    api_reply_error($result['error'], $result['code'], $result['status']);
  }

  echo json_encode([
    "status" => 200,
    "score" => $result['data']["score"],
    "scoreAction" => $result['data']["scoreAction"],
    "position" => $result['data']["position"]
  ]);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode([
    "status" => 500,
    "message" => $e->getMessage(),
    "file" => $e->getFile(),
    "line" => $e->getLine()
  ]);
}
