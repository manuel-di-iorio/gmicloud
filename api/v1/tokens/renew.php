<?php
// POST /api/v1/tokens/renew (Bearer auth, any scope)
// Issues a replacement token with the same name and scopes, valid up to 90 days.
// The new raw token is returned once. Set revoke_previous=true to revoke the old
// token immediately; by default the old token stays valid until its own expiry.
require_once(__DIR__ . "/../../../lib/db.php");
require_once(__DIR__ . "/../../../lib/apiAuth.php");
require_once(__DIR__ . "/../../../lib/apiTokens.php");
require_once(__DIR__ . "/../../../lib/maintenance.php");

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
  api_reply_error('Request method not allowed', 'MethodNotAllowed', 405);
}

$ctx = api_authenticate_bearer([], false, [10, 60]);
check_maintenance_api();
$data = api_request_data();

$expiresInDays = API_TOKEN_MAX_EXPIRY_DAYS;
if (array_key_exists('expires_in_days', $data) && $data['expires_in_days'] !== null && $data['expires_in_days'] !== '') {
  if (!is_numeric($data['expires_in_days'])) {
    api_reply_error('Parameter expires_in_days must be an integer between 1 and ' . API_TOKEN_MAX_EXPIRY_DAYS, 'ValidationError', 400);
  }
  $expiresInDays = (int)$data['expires_in_days'];
  if ($expiresInDays < 1 || $expiresInDays > API_TOKEN_MAX_EXPIRY_DAYS) {
    api_reply_error('Parameter expires_in_days must be between 1 and ' . API_TOKEN_MAX_EXPIRY_DAYS, 'ValidationError', 400);
  }
}
$revokePrevious = false;
if (array_key_exists('revoke_previous', $data) && $data['revoke_previous'] !== null) {
  if (!is_bool($data['revoke_previous'])) {
    api_reply_error('Parameter revoke_previous must be a boolean', 'ValidationError', 400);
  }
  $revokePrevious = $data['revoke_previous'];
}

try {
  $created = api_token_create($ctx['user_id'], (string)$ctx['name'], $ctx['scopes'], $expiresInDays);
} catch (InvalidArgumentException $e) {
  api_reply_error($e->getMessage(), 'ValidationError', 400);
}

if ($revokePrevious) {
  ApiToken::revokeById($ctx['token_id']);
}

ApiToken::audit(
  $ctx['user_id'],
  $ctx['token_id'],
  'token.renew',
  'api_token',
  (string)$created['record']['id'],
  ['previous_token_id' => $ctx['token_id'], 'revoke_previous' => $revokePrevious, 'expires_in_days' => $expiresInDays],
  api_auth_client_ip()
);

api_json_response([
  'status' => 200,
  'token_type' => 'Bearer',
  'token' => $created['token'],
  'api_token' => api_token_payload($created['record']),
]);
