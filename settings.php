<?php
require_once("lib/db.php");
require_once("lib/checkSession.php");
require_once("lib/maintenance.php"); check_maintenance();
require_once("lib/csrf.php");

$settingsSessionsPerPage = 10;
$settingsSessionsTotal = LoginSession::countByUser((int)$user["id"]);
$settingsSessionsTotalPages = max(1, (int)ceil($settingsSessionsTotal / $settingsSessionsPerPage));
$settingsSessionsPage = max(0, (int)($_GET["page"] ?? 0));
if ($settingsSessionsPage >= $settingsSessionsTotalPages) {
  $settingsSessionsPage = $settingsSessionsTotalPages - 1;
}
$sessions = LoginSession::listByUser(
  (int)$user["id"],
  $settingsSessionsPerPage,
  $settingsSessionsPage * $settingsSessionsPerPage
);
$currentSessionHash = login_session_current_hash();

$view = "settings";
$pageName = __('settings_title');
$pageDesc = __('settings_desc');
$breadcrumbs = [
  ['label' => __('breadcrumb_home'), 'href' => 'home.php'],
  ['label' => __('nav_settings')],
];
require_once("includes/layout.php");
