<?php
require_once("lib/db.php");
require_once("lib/checkSession.php");
require_once("lib/maintenance.php"); check_maintenance();
require_once("lib/csrf.php");

csrf_validate_request();

$userId = (int)$user["id"];
$discordId = isset($user["auth_discord_id"]) ? (string)$user["auth_discord_id"] : "";
$avatarPath = $discordId !== "" ? cached_avatar_path($discordId) : null;

try {
  User::deleteAccount($userId);
} catch (Throwable $e) {
  redirect("/settings", ["error" => "delete_failed"]);
}

if ($avatarPath !== null && is_file($avatarPath)) {
  @unlink($avatarPath);
}

if (session_status() === PHP_SESSION_ACTIVE || session_status() === PHP_SESSION_NONE) {
  if (session_status() === PHP_SESSION_NONE) {
    session_start();
  }
  $_SESSION = [];
  if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
      session_name(),
      "",
      time() - 42000,
      $params["path"] ?? "/",
      $params["domain"] ?? "",
      (bool)($params["secure"] ?? false),
      (bool)($params["httponly"] ?? true)
    );
  }
  session_destroy();
}

login_cookie_clear();
setcookie("selected_team_id", "", time() - 3600, "/");
redirect("/");
