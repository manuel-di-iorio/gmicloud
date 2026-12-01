<?php
$apiMode = true;
require_once(__DIR__ . "/../../lib/db.php");
require_once(__DIR__ . "/../../lib/support.php");

header("Content-Type: application/json");
header("Cache-Control: no-store");

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
  api_reply_error("Request method not allowed", "MethodNotAllowed", 405);
}

$token = $_SERVER["HTTP_X_SUPPORT_TOKEN"] ?? ($_GET["token"] ?? "");
$conversation = support_resolve_conversation((string)$token, false);

if (!$conversation) {
  $owned = support_find_owned_conversation((string)$token);
  if ($owned && $owned["status"] === "closed") {
    echo json_encode([
      "ok" => true,
      "token" => null,
      "messages" => [],
      "unread" => 0,
      "status" => "closed",
      "last_id" => isset($_GET["after_id"]) ? max(0, (int)$_GET["after_id"]) : 0,
    ]);
    exit;
  }

  if (support_current_user_id() !== null) {
    echo json_encode([
      "ok" => true,
      "token" => null,
      "messages" => [],
      "unread" => 0,
      "status" => null,
      "last_id" => isset($_GET["after_id"]) ? max(0, (int)$_GET["after_id"]) : 0,
    ]);
    exit;
  }

  api_reply_error("Conversation not found", "SupportNotFound", 404);
}

$afterId = isset($_GET["after_id"]) ? max(0, (int)$_GET["after_id"]) : null;
$messages = SupportMessage::listByConversation((int)$conversation["id"], $afterId, 100);

echo json_encode([
  "ok" => true,
  "token" => (string)$conversation["token"],
  "messages" => array_map("support_message_payload", $messages),
  "unread" => (int)$conversation["user_unread_count"],
  "status" => (string)$conversation["status"],
  "last_id" => $messages ? (int)$messages[count($messages) - 1]["id"] : $afterId,
]);
