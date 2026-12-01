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
$status = (string)($input["status"] ?? "closed");

if (!in_array($status, ["open", "closed"], true)) {
  api_reply_error("Invalid status", "ValidationError", 422);
}

$conversation = SupportConversation::findById($conversationId);
if (!$conversation) {
  api_reply_error("Conversation not found", "SupportNotFound", 404);
}

SupportConversation::setStatus($conversationId, $status);

echo json_encode(["ok" => true, "status" => $status]);
