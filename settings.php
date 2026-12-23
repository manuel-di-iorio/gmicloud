<?php
require_once("lib/db.php");
require_once("lib/checkSession.php");
require_once("lib/maintenance.php"); check_maintenance();
require_once("lib/csrf.php");

$sessions = LoginSession::listByUser((int)$user["id"], 50);
$currentSessionHash = login_session_current_hash();

$view = "settings";
$pageName = __('settings_title');
$pageDesc = __('settings_desc');
$breadcrumbs = [
  ['label' => __('breadcrumb_home'), 'href' => 'home.php'],
  ['label' => __('nav_settings')],
];
require_once("includes/layout.php");
