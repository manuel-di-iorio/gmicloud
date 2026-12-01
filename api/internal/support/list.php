<?php
$apiMode = true;
require_once(__DIR__ . "/../../../lib/db.php");
require_once(__DIR__ . "/../../../lib/support.php");

header("Content-Type: application/json");
header("Cache-Control: no-store");

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
  api_reply_error("Request method not allowed", "MethodNotAllowed", 405);
}

support_require_admin();

$search = trim((string)($_GET["search"] ?? ""));
$status = (string)($_GET["status"] ?? "all");
if (!in_array($status, ["all", "open", "closed", "unread"], true)) {
  $status = "all";
}

$page = max(0, (int)($_GET["page"] ?? 0));
$perPage = 30;

$conversations = SupportConversation::listForAdmin($search, $status, $page, $perPage);
$total = SupportConversation::countForAdmin($search, $status);

echo json_encode([
  "ok" => true,
  "conversations" => array_map("support_conversation_payload", $conversations),
  "total" => $total,
  "page" => $page,
  "perPage" => $perPage,
]);
