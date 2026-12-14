<?php
$apiMode = true;
require_once(__DIR__ . "/../../lib/db.php");
require_once(__DIR__ . "/../../lib/support.php");
require_once(__DIR__ . "/../../lib/maintenance.php");

header("Content-Type: application/json");
header("Cache-Control: no-store");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  api_reply_error("Request method not allowed", "MethodNotAllowed", 405);
}

check_maintenance_api();

support_require_csrf();

$input = support_json_input();
$token = isset($input["token"]) && is_string($input["token"]) ? $input["token"] : null;
$conversation = support_resolve_conversation($token, false);

if (!$conversation) {
  api_reply_error("Conversation not found", "SupportNotFound", 404);
}

SupportConversation::markReadByUser((int)$conversation["id"]);
SupportMessage::markAdminMessagesRead((int)$conversation["id"]);

echo json_encode(["ok" => true, "unread" => 0]);
