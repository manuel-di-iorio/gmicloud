<?php
require_once(__DIR__ . "/ipLocation.php");
require_once(__DIR__ . "/request.php");
require_once(__DIR__ . "/playerToken.php");

function insert_score($params) {
  [
    "insertMode" => $insertMode,
    "playerName" => $playerName,
    "gameId" => $gameId,
    "score" => $score,
    "ip" => $ip,
    "country" => $country,
    "sign" => $sign,
    "leaderboardId" => $leaderboardId,
    "tags" => $tags,
    "data" => $data,
    "minScore" => $minScore,
    "maxScore" => $maxScore,
    "env" => $env,
    "userId" => $userId,
  ] = $params + ["userId" => null];

  if ($userId) {
    $player = Player::getOrCreateForUser($userId, $playerName, $gameId);
  } else {
    Player::create($playerName, $gameId);
    $player = Player::getByName($playerName)->fetch_assoc();
  }
  $playerId = $player["player_id"];

  $result = Score::findByGameLeaderboardAndPlayerId($gameId, $leaderboardId, $playerId);
  if (!$result->num_rows) {
    $scoreId = Score::create($gameId, $playerId, $score, $ip, $country, NULL, $sign, $leaderboardId, $tags, $data, $env, $userId);
    $scoreAction = "inserted";
  } else {
    $scoreAction = "nothing";
    
    $currentScore = $result->fetch_assoc();
    $scoreId = $currentScore["score_id"];
    
    if (
      ($insertMode === "higher" && $score > $currentScore["score"]) ||
      ($insertMode === "lower" && $score < $currentScore["score"]) 
    ) {        
      Score::update($scoreId, $score, $ip, $country, $sign, $data, $tags, $env);        
      $scoreAction = "updated";
    } else {
      // Custom data is a save payload: replace it on every submission, even
      // when the score itself is not updated (equal or worse under insertMode).
      Score::updateData($scoreId, $data);
    }
  }

  $position = Score::getRankByScoreId($scoreId, $gameId);

  return [
    "scoreId" => $scoreId,
    "score" => $score,
    "scoreAction" => $scoreAction,
    "position" => $position
  ];
}

function process_score_submission(array $params): array {
  if (!isset($params["game"]) || !isset($params["score"]) || !isset($params["hash"])) {
    return ['ok' => false, 'error' => 'Missing parameters', 'code' => 'ValidationError', 'status' => 400];
  }

  if (!is_string($params["hash"])) {
    return ['ok' => false, 'error' => 'Invalid hash provided', 'code' => 'ValidationError', 'status' => 400];
  }

  $gameId = (int)$params["game"];
  $score = (string)$params["score"];
  $clientHash = $params["hash"];
  $sign = isset($params["sign"]) ? $params["sign"] : NULL;
  $tags = isset($params["tags"]) && $params["tags"] !== '' ? (string)$params["tags"] : NULL;
  $insertMode = isset($params["insertMode"]) ? $params["insertMode"] : "higher";
  if ($insertMode === "all") $insertMode = "higher";
  $data = isset($params["data"]) ? (string)$params["data"] : NULL;
  $minScore = isset($params["minScore"]) ? (float)$params["minScore"] : NULL;
  $maxScore = isset($params["maxScore"]) ? (float)$params["maxScore"] : NULL;
  $env = isset($params["env"]) && $params["env"] === "test" ? "test" : "production";
  $token = isset($params["token"]) ? $params["token"] : NULL;

  $requiresAuth = Game::requiresPlayerAuth($gameId);

  $userId = null;
  $playerName = null;

  if (is_string($token) && $token !== '') {
    $tokenData = player_token_read($token);
    if ($tokenData !== null && isset($tokenData["id"])) {
      $userResult = User::getById((string)$tokenData["id"]);
      if ($userResult->num_rows) {
        $loggedUser = $userResult->fetch_assoc();
        $userId = (int)$loggedUser["id"];
        $playerName = $loggedUser["username"];
      }
    }
  }

  if ($requiresAuth) {
    if (!$userId) {
      return ['ok' => false, 'error' => 'Player authentication required', 'code' => 'AuthenticationRequired', 'status' => 401];
    }
  } else {
    if (!$playerName && isset($params["player"])) {
      $playerName = trim(base64_decode($params["player"]));
    }
  }

  if (empty($playerName) || strlen($playerName) > 64) {
    return ['ok' => false, 'error' => 'Invalid player name', 'code' => 'ValidationError', 'status' => 400];
  }

  $playerNameEncoded = base64_encode($playerName);

  $leaderboardId = NULL;

  // Accept the canonical camelCase field and the legacy snake_case alias.
  $leaderboardField = null;
  if (isset($params["leaderboardId"]) && $params["leaderboardId"] !== "") {
    $leaderboardField = "leaderboardId";
  } elseif (isset($params["leaderboard_id"])) {
    $leaderboardField = "leaderboard_id";
  }

  if ($leaderboardField !== null) {
    $rawLeaderboard = $params[$leaderboardField];
    if (is_numeric($rawLeaderboard)) {
      $leaderboardId = (int)$rawLeaderboard;
      $lb = Leaderboard::getById($leaderboardId);
      if (!$lb || $lb['game_id'] != $gameId) {
        return ['ok' => false, 'error' => "Invalid $leaderboardField", 'code' => 'ValidationError', 'status' => 400];
      }
    } else {
      $tags = (string)$rawLeaderboard;
    }
  }

  if (!$leaderboardId) {
    $allLbs = Leaderboard::listByGame($gameId);
    if (empty($allLbs)) {
      return ['ok' => false, 'error' => 'No leaderboard found for this game', 'code' => 'NotFoundError', 'status' => 404];
    }
    $leaderboardId = $allLbs[0]['leaderboard_id'];
  }

  if (!is_null($insertMode) && $insertMode !== "higher" && $insertMode !== "lower") {
    return ['ok' => false, 'error' => "Invalid parameter 'insertMode'", 'code' => 'ValidationError', 'status' => 400];
  }

  if (!is_numeric($score)) {
    return ['ok' => false, 'error' => "Invalid parameter 'score'", 'code' => 'ValidationError', 'status' => 400];
  }

  $result = Game::getClientSecretById($gameId);
  if (!$result->num_rows) {
    return ['ok' => false, 'error' => "Game #$gameId does not exists", 'code' => 'NotFoundError', 'status' => 404];
  }
  $clientSecret = $result->fetch_assoc()["client_secret"];

  $salt = "game=$gameId";
  if ($leaderboardField !== null) {
    if (is_numeric($params[$leaderboardField])) {
      $salt .= "&$leaderboardField=$leaderboardId";
    } else {
      $salt .= "&$leaderboardField=" . $params[$leaderboardField];
    }
  }
  if (isset($params["tags"])) $salt .= "&tags=$tags";
  $salt .= "&score=$score&player=$playerNameEncoded&hash=$clientHash";
  $saltRaw = preg_replace("/&hash=([a-z0-9]+)+/i", "", $salt);
  $serverHash = sha1($saltRaw . $clientSecret);

  if (!hash_equals($clientHash, $serverHash)) {
    return ['ok' => false, 'error' => 'Invalid hash provided', 'code' => 'InvalidHashError', 'status' => 401];
  }

  $score = floatval($score);

  $ip = request_client_ip("N/A");
  $countryCode = ip_location_country_code_for_request($ip !== "N/A" ? $ip : null);
  $country = ip_location_display_name($countryCode, 'it');

  $result = Ban::isBanned($gameId, $playerName, $ip);
  if ($result->num_rows) {
    return ['ok' => false, 'error' => 'Not authorized to send scores on this game', 'code' => 'AuthorizationError', 'status' => 403];
  }

  [
    "scoreId" => $scoreId,
    "score" => $score,
    "scoreAction" => $scoreAction,
    "position" => $position,
  ] = insert_score([
    "insertMode" => $insertMode,
    "playerName" => $playerName,
    "gameId" => $gameId,
    "score" => $score,
    "ip" => $ip,
    "country" => $country,
    "sign" => $sign,
    "leaderboardId" => $leaderboardId,
    "tags" => $tags,
    "data" => $data,
    "minScore" => $minScore,
    "maxScore" => $maxScore,
    "env" => $env,
    "userId" => $userId
  ]);

  return [
    'ok' => true,
    'data' => [
      "score" => $score,
      "scoreAction" => $scoreAction,
      "position" => intval($position)
    ]
  ];
}
