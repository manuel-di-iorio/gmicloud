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

$supportUnread = SupportConversation::countUnreadForAdmin();
$pendingUsers = User::countUnapproved();

global $dbTableSupportMessages;
$latestRes = exec_query("SELECT COALESCE(MAX(id), 0) AS max_id FROM $dbTableSupportMessages");
$latestMessageId = $latestRes && $latestRes->num_rows ? (int)$latestRes->fetch_assoc()["max_id"] : 0;

echo json_encode([
  "ok" => true,
  "support_unread" => $supportUnread,
  "pending_users" => $pendingUsers,
  "total_badge" => $supportUnread + $pendingUsers,
  "latest_message_id" => $latestMessageId,
]);
