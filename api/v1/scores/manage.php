<?php
// PATCH  /api/v1/games/{game}/scores/{score} (scores:write) - edit a score
// DELETE /api/v1/games/{game}/scores/{score} (scores:write, confirm=DELETE) - delete a score
require_once(__DIR__ . "/../../../lib/db.php");
require_once(__DIR__ . "/../../../lib/apiAuth.php");
require_once(__DIR__ . "/../../../lib/maintenance.php");
require_once(__DIR__ . "/../../../models/Game.php");
require_once(__DIR__ . "/../../../models/Score.php");

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$gameId = isset($_GET['game']) ? (int)$_GET['game'] : 0;
$scoreId = isset($_GET['score']) ? (int)$_GET['score'] : 0;
if ($gameId <= 0 || $scoreId <= 0) {
  api_reply_error('Invalid game or score id', 'ValidationError', 400);
}

if ($method === 'PATCH') {
  $ctx = api_authenticate_bearer(['scores:write'], false, [30, 60]);
  check_maintenance_api();
  if (!api_game_for_write($gameId, $ctx['user_id'])) {
    api_reply_error('Score not found', 'NotFoundError', 404);
  }
  $existing = Score::getForEdit($scoreId);
  if (!$existing || (int)$existing['game_id'] !== $gameId) {
    api_reply_error('Score not found', 'NotFoundError', 404);
  }
  $data = api_request_data();

  if (array_key_exists('score', $data)) {
    if (!is_numeric($data['score'])) {
      api_reply_error("Invalid parameter 'score'", 'ValidationError', 400);
    }
    $score = (float)$data['score'];
  } else {
    $score = (float)$existing['score'];
  }
  $tags = array_key_exists('tags', $data)
    ? (is_string($data['tags']) && $data['tags'] !== '' ? (string)$data['tags'] : null)
    : $existing['tags'];
  $scoreData = array_key_exists('data', $data)
    ? (is_string($data['data']) && $data['data'] !== '' ? (string)$data['data'] : null)
    : $existing['data'];
  $country = array_key_exists('country', $data)
    ? (is_string($data['country']) && $data['country'] !== '' ? (string)$data['country'] : null)
    : $existing['ip_country'];
  $env = array_key_exists('env', $data)
    ? (($data['env'] === 'test') ? 'test' : 'production')
    : (($existing['env'] ?? 'production') === 'test' ? 'test' : 'production');

  Score::update($scoreId, $score, $existing['ip'], $country, $existing['sign'], $scoreData, $tags, $env);
  ApiToken::audit($ctx['user_id'], $ctx['token_id'], 'score.update', 'score', (string)$scoreId, ['game_id' => $gameId, 'score' => $score], api_auth_client_ip());

  $fresh = Score::getForEdit($scoreId);
  api_json_response([
    'status' => 200,
    'score' => [
      'score_id' => (int)$fresh['score_id'],
      'game_id' => (int)$fresh['game_id'],
      'score' => (float)$fresh['score'],
      'tags' => $fresh['tags'],
      'data' => $fresh['data'],
      'country' => $fresh['ip_country'],
      'env' => $fresh['env'],
    ],
  ]);
}

if ($method === 'DELETE') {
  $ctx = api_authenticate_bearer(['scores:write'], false, [10, 60]);
  check_maintenance_api();
  if (!api_game_for_write($gameId, $ctx['user_id'])) {
    api_reply_error('Score not found', 'NotFoundError', 404);
  }
  $existing = Score::getForEdit($scoreId);
  if (!$existing || (int)$existing['game_id'] !== $gameId) {
    api_reply_error('Score not found', 'NotFoundError', 404);
  }
  $data = api_request_data();
  $confirm = isset($data['confirm']) && is_string($data['confirm']) ? $data['confirm'] : '';
  api_require_confirmation($confirm, 'DELETE');

  exec_query("DELETE FROM $dbTableScores WHERE score_id = ? AND game_id = ?", ["ii", $scoreId, $gameId]);
  ApiToken::audit($ctx['user_id'], $ctx['token_id'], 'score.delete', 'score', (string)$scoreId, ['game_id' => $gameId], api_auth_client_ip());
  api_json_response(['status' => 200, 'message' => 'Score deleted', 'score_id' => $scoreId]);
}

api_reply_error('Request method not allowed', 'MethodNotAllowed', 405);
