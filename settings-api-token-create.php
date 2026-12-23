<?php
require_once("lib/db.php");
require_once("lib/checkSession.php");
require_once("lib/maintenance.php"); check_maintenance();
require_once("lib/csrf.php");
require_once("lib/apiTokens.php");

header("Referrer-Policy: no-referrer");
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");

csrf_validate_request();

if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? '')) !== 'POST') {
  redirect("/settings");
}

$userId = (int)$user['id'];
$name = isset($_POST['name']) && is_string($_POST['name']) ? trim($_POST['name']) : '';
if ($name === '' || mb_strlen($name) > 100) {
  redirect("/settings", ["error" => "token_invalid_name"]);
}

$scopesInput = $_POST['scopes'] ?? [];
if (!is_array($scopesInput)) {
  $scopesInput = [$scopesInput];
}
try {
  $scopes = api_token_validate_scopes($scopesInput);
} catch (InvalidArgumentException $e) {
  redirect("/settings", ["error" => "token_invalid_scopes"]);
}

$expiresDays = isset($_POST['expires_days']) ? (int)$_POST['expires_days'] : 90;
if (!in_array($expiresDays, [30, 90], true)) {
  redirect("/settings", ["error" => "token_invalid_expiry"]);
}

try {
  $created = api_token_create($userId, $name, $scopes, $expiresDays);
} catch (Throwable $e) {
  redirect("/settings", ["error" => "token_create_failed"]);
}

if (session_status() !== PHP_SESSION_ACTIVE) {
  @session_start();
}
// Raw token is kept in the session flash for one render only.
$_SESSION['api_token_flash'] = [
  'token' => $created['token'],
  'name' => $created['record']['name'],
  'prefix' => $created['record']['token_prefix'],
  'scopes' => $created['record']['scopes'],
  'expires_at' => $created['record']['expires_at'],
];

$ip = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? null;
ApiToken::audit($userId, null, 'token.create', 'api_token', (string)$created['record']['id'], [
  'name' => $created['record']['name'],
  'scopes' => $created['record']['scopes'],
  'expires_days' => $expiresDays,
], is_string($ip) ? substr($ip, 0, 45) : null);

redirect("/settings", ["success" => "token_created"]);
