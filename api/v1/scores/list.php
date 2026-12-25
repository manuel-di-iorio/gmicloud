<?php
require_once(__DIR__ . "/../../../lib/db.php");
require_once(__DIR__ . "/../../../lib/rateLimit.php");
require_once(__DIR__ . "/../../../lib/apiAuth.php");
require_once(__DIR__ . "/../../../lib/playerToken.php");
require_once(__DIR__ . "/../../../models/Score.php");
require_once(__DIR__ . "/../../../models/Game.php");
require_once(__DIR__ . "/../../../models/Player.php");
require_once(__DIR__ . "/../../../models/Leaderboard.php");

header("Access-Control-Allow-Origin: *");

if ($_SERVER['REQUEST_METHOD'] !== "GET") {
  api_reply_error("Request method not allowed", "MethodNotAllowed", 405);
}

if (!isset($_GET["game"])) {
  api_reply_error("Missing parameters", "ValidationError", 400);
}

// Optional management auth: a valid Bearer token with scores:read lets the
// game owner/team read scores even with player auth or private leaderboards.
// Without the Authorization header the existing behaviour is unchanged.
$bearerCtx = null;
$ownerAccess = false;
if (api_auth_has_authorization()) {
  $bearerCtx = api_authenticate_bearer(['scores:read'], false, [120, 60]);
}
if ($bearerCtx === null) {
  check_rate_limit('get_scores', 60, 60);
}

$gameId = (int)$_GET["game"];
if ($bearerCtx !== null && $gameId > 0) {
  $ownerAccess = api_game_for_read($gameId, $bearerCtx['user_id']) !== null;
}
$tags = isset($_GET["tags"]) && $_GET["tags"] !== '' ? (string)$_GET["tags"] : NULL;
$page = isset($_GET["page"]) ? max(0, (int)$_GET["page"]) : 0;
$limit = isset($_GET["limit"]) ? max(0, min(1000, (int)$_GET["limit"])) : 10;
$order = isset($_GET["order"]) && strtoupper($_GET["order"]) === "ASC" ? "ASC" : "DESC";
$startTime = isset($_GET["startTime"]) ? $_GET["startTime"] : NULL;
$endTime = isset($_GET["endTime"]) ? $_GET["endTime"] : NULL;
$env = isset($_GET["env"]) ? $_GET["env"] : "production";

$token = isset($_GET["token"]) ? $_GET["token"] : NULL;

$requiresAuth = Game::requiresPlayerAuth($gameId);

$userId = null;
$playerIdOrName = null;
$includePlayer = null;

if (is_string($token) && $token !== '') {
  try {
    $tokenData = player_token_read($token);
    if ($tokenData !== null && isset($tokenData["id"])) {
      $userResult = User::getById((string)$tokenData["id"]);
      if ($userResult->num_rows) {
        $loggedUser = $userResult->fetch_assoc();
        $userId = (int)$loggedUser["id"];
      }
    }
  } catch (Exception $e) {
    $userId = null;
  }
}

if ($requiresAuth && !$ownerAccess) {
  if (!$userId) {
    api_reply_error("Player authentication required", "AuthenticationRequired", 401);
  }
  $playerResult = Player::getByUserId($userId);
  if ($playerResult->num_rows) {
    $player = $playerResult->fetch_assoc();
    $playerIdOrName = (string)$player["player_id"];
  }
} elseif (!$requiresAuth) {
  if (isset($_GET["player"])) {
    $playerIdOrName = $_GET["player"];
  }
  if (isset($_GET["includePlayer"])) {
    $includePlayer = $_GET["includePlayer"];
  }
}

// leaderboardId is the canonical query field; leaderboard_id is the legacy alias.
// Accept an integer id (new clients) or a tag string (old clients).
$leaderboardId = NULL;
$leaderboardField = null;

if (isset($_GET["leaderboardId"]) && $_GET["leaderboardId"] !== "") {
  $leaderboardField = "leaderboardId";
} elseif (isset($_GET["leaderboard_id"])) {
  $leaderboardField = "leaderboard_id";
}

if ($leaderboardField !== null) {
  $rawLeaderboard = $_GET[$leaderboardField];
  if (is_numeric($rawLeaderboard)) {
    $leaderboardId = (int)$rawLeaderboard;
    $lb = Leaderboard::getById($leaderboardId);
    if (!$lb || $lb['game_id'] != $gameId) {
      api_reply_error("Invalid $leaderboardField", "ValidationError", 400);
    }
  } else {
    $tags = (string)$rawLeaderboard;
  }
}

if (!$leaderboardId) {
  $allLbs = Leaderboard::listByGame($gameId);
  if (empty($allLbs)) {
    api_reply_error("No leaderboard found for this game", "NotFoundError", 404);
  }
  $leaderboardId = $allLbs[0]['leaderboard_id'];
}

// Check if leaderboard is private
$lb = Leaderboard::getById($leaderboardId);
if ($lb && $lb['is_private'] && !$ownerAccess) {
  $clientHash = $_GET["hash"] ?? '';
  if (!is_string($clientHash)) {
    api_reply_error("Parameter 'hash' must be a string", "ValidationError", 400);
  }
  $secretResult = Game::getClientSecretById($gameId);
  if (!$secretResult->num_rows) {
    api_reply_error("Game not found", "NotFoundError", 404);
  }
  $clientSecret = $secretResult->fetch_assoc()["client_secret"];
  $hashField = $leaderboardField !== null ? $leaderboardField : "leaderboard_id";
  $salt = "game=$gameId&$hashField=$leaderboardId";
  $serverHash = sha1($salt . $clientSecret);
  if (!hash_equals($clientHash, $serverHash)) {
    api_reply_error("Access denied: private leaderboard", "AuthorizationError", 403);
  }
}

if (!is_null($startTime)) {
  try {
    new DateTime($startTime);
  } catch (Exception $e) {
    api_reply_error("Parameter 'startTime' is not a valid date", "ValidationError", 400);
  }
}

if (!is_null($endTime)) {
  try {
    new DateTime($endTime);
  } catch (Exception $e) {
    api_reply_error("Parameter 'endTime' is not a valid date", "ValidationError", 400);
  }
}

$result = Game::getById($gameId);
if (!$result->num_rows) {
  api_reply_error("Game #$gameId does not exists", "NotFoundError", 404);
}

$envFilter = in_array($env, ['test', 'production']) ? $env : ($env === 'all' ? null : 'production');

$result = Score::listSortedByGameId($gameId, $leaderboardId, $page, $limit, $order, $playerIdOrName, $startTime, $endTime, $envFilter);
$scores = [];
while ($row = $result->fetch_assoc()) {
  $scores[] = $row;
}

$totalCount = Score::countSortedByGameId($gameId, $leaderboardId, $playerIdOrName, $startTime, $endTime, $envFilter);
$totalPages = $limit > 0 ? (int)ceil($totalCount / $limit) : 0;

$resp = [
  "status" => 200,
  "scores" => $scores,
  "limit" => $limit,
  "page" => $page,
  "pages" => $totalPages,
  "count" => $totalCount,
  "playerScore" => NULL
];

if (!is_null($includePlayer)) {
  $result = Score::listSortedByGameId($gameId, $leaderboardId, 0, 1, $order, $includePlayer, $startTime, $endTime, $envFilter);
  if ($result->num_rows) {
    $resp["playerScore"] = $result->fetch_assoc();
  }
  
  if (!is_null($resp["playerScore"])) {
    $resp["playerScore"]["position"] = (int)Score::getRankByScoreId($resp["playerScore"]["score_id"], $gameId);
  }
}

header('Content-Type: application/json');
echo json_encode($resp);
