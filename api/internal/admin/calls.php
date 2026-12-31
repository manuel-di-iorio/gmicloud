<?php
require_once("../../../lib/db.php");
require_once("../../../lib/csrf.php");
require_once("../../../models/ApiCall.php");

header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] !== "GET") {
  api_reply_error("Request method not allowed", "MethodNotAllowed", 405);
}

csrf_validate_request();

if (!isset($user) || !isset($user["admin"]) || (int)$user["admin"] !== 1) {
  api_reply_error("Not authenticated", "AuthenticationError", 401);
}

global $db;

// Lazy retention cleanup when the tab is opened (at most once per hour).
request_log_cleanup_if_due($db);

$page = isset($_GET["page"]) ? max(0, (int)$_GET["page"]) : 0;
$perPage = 50;
$filters = ApiCall::filtersFromInput($_GET);

echo json_encode([
  "status" => 200,
  "calls" => ApiCall::listFiltered($filters, $page, $perPage),
  "total" => ApiCall::countFiltered($filters),
  "page" => $page,
  "perPage" => $perPage,
]);
