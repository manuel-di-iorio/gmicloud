<?php
require_once("lib/db.php");
require_once("lib/checkSession.php");
require_once("models/Team.php");
require_once("models/Game.php");
require_once("assets/ui-kit/kit.php");
require_once("includes/table-filters.php");
require_once("includes/table.php");

if (!isset($_GET["id"])) {
  redirect("teams.php");
  exit;
}

$teamId = (int)$_GET["id"];
$userId = $user["id"];

if (!Team::isMember($teamId, $userId)) {
  redirect("teams.php");
  exit;
}

$team = Team::getById($teamId);
if (!$team) {
  redirect("teams.php");
  exit;
}

$isTeamAdmin = Team::isAdmin($teamId, $userId);
$activeTab = $_GET["tab"] ?? "config";

switch ($activeTab) {
  case 'members':
    $members = [];
    $membersResult = Team::getMembers($teamId);
    while ($row = $membersResult->fetch_assoc()) {
      $members[] = $row;
    }
    $membersError = null;
    if (isset($_GET['error'])) {
      $memberErrorMessages = [
        'member_not_found' => __('team_members_error_not_found', ['site' => $config['platformTitle']]),
        'member_already_exists' => __('team_members_error_already_member'),
      ];
      $membersError = $memberErrorMessages[$_GET['error']] ?? null;
    }
    break;
  case 'games':
    $nameFilter = isset($_GET['name']) ? trim($_GET['name']) : null;
    $games = [];
    $gamesResult = Game::listByTeam($teamId, $nameFilter);
    while ($row = $gamesResult->fetch_assoc()) {
      $games[] = $row;
    }
    break;
}

require_once("lib/csrf.php");

if (isset($_GET['ajax'])) {
  header('Content-Type: text/html; charset=utf-8');
  ob_start();
  require "pages/team/team-tab-render.php";
  echo ob_get_clean();
  exit;
}

$pageName = $team["name"];
$tabCrumbs = [
  'members' => __('team_tab_members'),
  'games' => __('team_tab_games'),
];
$activeTabCrumb = $tabCrumbs[$activeTab] ?? null;
$breadcrumbs = [
  ['label' => __('breadcrumb_home'), 'href' => 'home.php'],
  ['label' => __('breadcrumb_teams'), 'href' => 'teams.php'],
  [
    'label' => $team["name"],
    'href' => 'team.php?id=' . $teamId,
    'current' => $activeTabCrumb === null,
    'link' => true,
    'attrs' => ['data-crumb-base' => ''],
  ],
  [
    'label' => $activeTabCrumb ?? '',
    'current' => $activeTabCrumb !== null,
    'hidden' => $activeTabCrumb === null,
    'attrs' => ['data-crumb-tab' => ''],
  ],
];
$view = "team";
$backUrl = "teams.php";
// The members/games tabs are loaded via AJAX and may contain filter forms.
$needsTableFilters = true;
require_once("includes/layout.php");
