<?php
$apiMode = true;
require_once(__DIR__ . "/../../../lib/db.php");
require_once(__DIR__ . "/../../../lib/support.php");

header("Content-Type: application/json");
header("Cache-Control: no-store");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  api_reply_error("Request method not allowed", "MethodNotAllowed", 405);
}

support_require_admin();
support_require_csrf();

$input = support_json_input();
$conversationId = (int)($input["conversation_id"] ?? 0);

if ($conversationId <= 0) {
  api_reply_error("Conversation required", "ValidationError", 422);
}

SupportConversation::markReadByAdmin($conversationId);
SupportMessage::markUserMessagesRead($conversationId);

echo json_encode(["ok" => true, "unread" => 0]);
