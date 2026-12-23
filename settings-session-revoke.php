<?php
require_once("lib/db.php");
require_once("lib/checkSession.php");
require_once("lib/maintenance.php"); check_maintenance();
require_once("lib/csrf.php");

csrf_validate_request();

$sessionId = isset($_POST["id"]) ? (int)$_POST["id"] : 0;
$userId = (int)$user["id"];

if ($sessionId <= 0) {
  redirect("/settings", ["error" => "invalid_request"]);
}

$session = LoginSession::findByIdForUser($sessionId, $userId);
if (!$session || !empty($session["revoked_at"])) {
  redirect("/settings", ["error" => "revoke_failed"]);
}

// The current device must be signed out through Logout.
$currentHash = login_session_current_hash();
if ($currentHash !== null && hash_equals((string)$session["token_hash"], $currentHash)) {
  redirect("/settings", ["error" => "current_session"]);
}

if (!LoginSession::revoke($sessionId, $userId)) {
  redirect("/settings", ["error" => "revoke_failed"]);
}

redirect("/settings", ["success" => "session_revoked"]);
