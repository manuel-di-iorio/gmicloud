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

$conversationId = (int)($_GET["conversation"] ?? 0);
$conversation = SupportConversation::findByIdWithUser($conversationId);

if (!$conversation) {
  api_reply_error("Conversation not found", "SupportNotFound", 404);
}

$afterId = isset($_GET["after_id"]) ? max(0, (int)$_GET["after_id"]) : null;
$messages = SupportMessage::listByConversation($conversationId, $afterId, 100);

if (!empty($_GET["mark_read"])) {
  SupportConversation::markReadByAdmin($conversationId);
  SupportMessage::markUserMessagesRead($conversationId);
  $conversation["admin_unread_count"] = 0;
}

echo json_encode([
  "ok" => true,
  "messages" => array_map("support_message_payload", $messages),
  "conversation" => support_conversation_payload($conversation),
  "last_id" => $messages ? (int)$messages[count($messages) - 1]["id"] : $afterId,
]);
