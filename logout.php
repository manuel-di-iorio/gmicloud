<?php
$apiMode = true;
require_once("lib/db.php");
require_once("lib/loginSession.php");

// Mark the current website session as revoked before clearing the cookie.
if (isset($_COOKIE["user"])) {
  try {
    login_session_revoke_current_cookie($_COOKIE["user"]);
  } catch (Throwable $e) {
    // Logging out must always succeed even if the session table is unavailable.
  }
}

if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
session_destroy();
login_cookie_clear();
setcookie("selected_team_id", "", time() - 3600, "/");
redirect("/");
