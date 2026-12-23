<?php
require_once("lib/db.php");
require_once("lib/checkSession.php");
require_once("lib/maintenance.php"); check_maintenance();
require_once("lib/csrf.php");
require_once("models/Team.php");
require_once("models/Game.php");

if (!isset($_GET["id"])) {
  redirect("teams.php");
  exit;
}

$gameId = (int)$_GET["id"];
$userId = $user["id"];

if ($_SERVER['REQUEST_METHOD'] === "POST") {
  csrf_validate_request();
  $targetTeamId = isset($_POST["target_team_id"]) ? (int)$_POST["target_team_id"] : null;
  if ($targetTeamId === 0) $targetTeamId = null;

  $writeResult = Game::getByIdForWrite($gameId, $userId);
  if (!$writeResult || !$writeResult->num_rows) {
    redirect("games.php");
    exit;
  }
  if ($targetTeamId !== null && !Team::isAdmin($targetTeamId, $userId)) {
    redirect("games.php");
    exit;
  }

  Game::moveToTeamWithAccess($gameId, $userId, $targetTeamId);

  if ($targetTeamId !== null) {
    redirect("team.php?id=$targetTeamId&tab=games");
  } else {
    redirect("games.php");
  }
  exit;
}

$gameResult = Game::getByIdForWrite($gameId, $userId);
if (!$gameResult || !$gameResult->num_rows) {
  redirect("games.php");
  exit;
}
$game = $gameResult->fetch_assoc();
$currentTeamId = $game["team_id"];

if ($currentTeamId !== null && !Team::isAdmin($currentTeamId, $userId)) {
  redirect("team.php?id=$currentTeamId&tab=games");
  exit;
}

$userTeams = [];
$teamsResult = Team::listByUser($userId);
while ($row = $teamsResult->fetch_assoc()) {
  if ($row["team_id"] != $currentTeamId && Team::isAdmin($row["team_id"], $userId)) {
    $userTeams[] = $row;
  }
}

$pageName = __('team_games_move_title') . ' - ' . $game["name"];
$view = "team-move-game";
$backUrl = $currentTeamId ? "team.php?id=$currentTeamId&tab=games" : "games.php";
require_once("includes/layout.php");
