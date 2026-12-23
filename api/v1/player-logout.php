<?php
$apiMode = true;
require_once("../../lib/db.php");
require_once("../../lib/loginSession.php");

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
  header('Allow: POST');
  api_reply_error('Request method not allowed', 'MethodNotAllowed', 405);
}

if (isset($_COOKIE["user"])) {
  try {
    login_session_revoke_current_cookie($_COOKIE["user"]);
  } catch (Throwable $e) {
    // Clearing the cookie is still attempted below.
  }
}
login_cookie_clear();

echo json_encode(["status" => 200, "message" => "Logged out"]);
