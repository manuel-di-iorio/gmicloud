<?php
require_once("lib/db.php");
require_once("lib/checkSession.php");
require_once("lib/maintenance.php"); check_maintenance();
require_once("lib/csrf.php");
require_once("lib/apiTokens.php");

header("Referrer-Policy: no-referrer");

csrf_validate_request();

if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? '')) !== 'POST') {
  redirect("/settings");
}

$userId = (int)$user['id'];
$tokenId = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($tokenId <= 0) {
  redirect("/settings", ["error" => "invalid_request"]);
}

// Ownership check: a user can only revoke their own tokens.
$token = ApiToken::findByIdForUser($tokenId, $userId);
if (!$token || !empty($token['revoked_at'])) {
  redirect("/settings", ["error" => "token_revoke_failed"]);
}

if (!ApiToken::revoke($tokenId, $userId)) {
  redirect("/settings", ["error" => "token_revoke_failed"]);
}

$ip = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? null;
ApiToken::audit($userId, null, 'token.revoke', 'api_token', (string)$tokenId, [
  'name' => $token['name'],
  'token_prefix' => $token['token_prefix'],
], is_string($ip) ? substr($ip, 0, 45) : null);

redirect("/settings", ["success" => "token_revoked"]);
