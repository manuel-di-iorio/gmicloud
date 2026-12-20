<?php
require_once("lib/db.php");
require_once("lib/checkSession.php");
require_once("lib/maintenance.php"); check_maintenance();
require_once("lib/csrf.php");
require_once("models/Team.php");

if (!isset($_GET["id"])) {
  redirect("teams.php");
  exit;
}

$teamId = (int)$_GET["id"];
$userId = $user["id"];

if (!Team::isAdmin($teamId, $userId)) {
  redirect("teams.php");
  exit;
}

if ($_SERVER['REQUEST_METHOD'] === "POST") {
  csrf_validate_request();
  $discordId = isset($_POST["discord_id"]) ? trim($_POST["discord_id"]) : "";
  $role = isset($_POST["role"]) ? $_POST["role"] : "member";

  if (!empty($discordId)) {
    if ($role !== "admin") $role = "member";
    $result = Team::addMember($teamId, $userId, $discordId, $role);
    if ($result === 'not_found') {
      redirect("team.php?id=$teamId&tab=members&error=member_not_found");
      exit;
    }
    if ($result === 'already_member') {
      redirect("team.php?id=$teamId&tab=members&error=member_already_exists");
      exit;
    }
  }
  redirect("team.php?id=$teamId&tab=members");
  exit;
}

redirect("team.php?id=$teamId&tab=members");
