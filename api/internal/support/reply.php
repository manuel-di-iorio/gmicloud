<?php
$apiMode = true;
require_once(__DIR__ . "/../../../lib/db.php");
require_once(__DIR__ . "/../../../lib/support.php");

header("Content-Type: application/json");
header("Cache-Control: no-store");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  api_reply_error("Request method not allowed", "MethodNotAllowed", 405);
}

$user = support_require_admin();
support_require_csrf();

$input = support_json_input();
$conversationId = (int)($input["conversation_id"] ?? 0);
$body = support_clean_body(isset($input["body"]) ? (string)$input["body"] : "");

if ($conversationId <= 0) {
  api_reply_error("Conversation required", "ValidationError", 422);
}
if ($body === "") {
  api_reply_error("Message required", "ValidationError", 422);
}

$conversation = SupportConversation::findById($conversationId);
if (!$conversation) {
  api_reply_error("Conversation not found", "SupportNotFound", 404);
}

$message = SupportMessage::create($conversationId, "admin", (int)$user["id"], $body);
SupportConversation::touch($conversationId, "admin");

echo json_encode([
  "ok" => true,
  "message" => support_message_payload($message),
]);
