<?php
$apiMode = true;
require_once("lib/db.php");
require_once("lib/loginSession.php");
require_once("lib/csrf.php");

if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
  http_response_code(405);
  header('Allow: POST');
  exit;
}
csrf_validate_request();

// Mark the current website session as revoked before clearing the cookie.
if (isset($_COOKIE["user"])) {
  try {
    login_session_revoke_current_cookie($_COOKIE["user"]);
  } catch (Throwable $e) {
    // Logging out must always succeed even if the session table is unavailable.
  }
}

app_session_start();
$_SESSION = [];
if (ini_get("session.use_cookies")) {
  setcookie(session_name(), "", app_cookie_options(time() - 42000, true));
}
session_destroy();
login_cookie_clear();
setcookie("selected_team_id", "", app_cookie_options(time() - 3600, false));
redirect("/");
