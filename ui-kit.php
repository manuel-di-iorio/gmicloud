<?php
require_once("lib/db.php");
require_once("includes/table.php");

$pageName = "UI Kit";
$pageDesc = "Framework-agnostic design system";
// The page view renders its own breadcrumb above the kit sections.
$breadcrumbs = [['label' => 'Home', 'href' => '/home.php'], ['label' => 'UI Kit']];
$view = "ui-kit";
require_once("includes/layout.php");
?>
