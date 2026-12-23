<?php
require_once("lib/db.php");
require_once("lib/checkSession.php");
require_once("lib/maintenance.php"); check_maintenance();
require_once("lib/csrf.php");
require_once("lib/apiTokens.php");

header("Referrer-Policy: no-referrer");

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

// API tokens: active, non-expired tokens of the current user.
$apiTokens = ApiToken::listActiveByUser((int)$user["id"]);
$apiTokenScopes = api_token_scope_definitions();

// One-time token reveal: read and consume the session flash on the first render.
$apiTokenFlash = null;
if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['api_token_flash']) && is_array($_SESSION['api_token_flash'])) {
  $apiTokenFlash = $_SESSION['api_token_flash'];
  unset($_SESSION['api_token_flash']);
  $pageNoStore = true;
}

$view = "settings";
$pageName = __('settings_title');
$pageDesc = __('settings_desc');
$breadcrumbs = [
  ['label' => __('breadcrumb_home'), 'href' => 'home.php'],
  ['label' => __('nav_settings')],
];
require_once("includes/layout.php");
