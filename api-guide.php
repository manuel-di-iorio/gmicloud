<?php
// GET /docs/api/{guide} - human-readable API guides rendered from docs/api/*.md
require_once(__DIR__ . "/lib/db.php");
require_once(__DIR__ . "/lib/apiDocs.php");

$apiGuideSlug = isset($_GET["guide"]) && is_string($_GET["guide"]) ? $_GET["guide"] : "";
$apiGuide = api_guide_load($apiGuideSlug);
if ($apiGuide === null) {
  http_response_code(404);
  $view = "not-found";
  $pageName = __("not_found_title");
  $pageDesc = __("not_found_desc");
  require_once("includes/layout.php");
  exit;
}

$apiGuides = api_guide_nav();
$view = "api-guide";
$pageName = $apiGuide["title"];
$pageDesc = $apiGuide["description"];
$breadcrumbs = [
  ["label" => __("breadcrumb_home"), "href" => isset($user) ? "/home" : "/"],
  ["label" => __("docs_page_title"), "href" => "/documentation"],
  ["label" => $apiGuide["title"]],
];
require_once("includes/layout.php");
