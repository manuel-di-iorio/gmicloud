<?php
$apiMode = true;
require_once(__DIR__ . "/../../lib/db.php");
require_once(__DIR__ . "/../../lib/support.php");
require_once(__DIR__ . "/../../lib/supportDiscord.php");
require_once(__DIR__ . "/../../lib/rateLimit.php");
require_once(__DIR__ . "/../../lib/maintenance.php");

header("Content-Type: application/json");
header("Cache-Control: no-store");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  api_reply_error("Request method not allowed", "MethodNotAllowed", 405);
}

check_maintenance_api();

check_rate_limit("support_send", 10, 60);
support_require_csrf();

$input = support_json_input();
$token = isset($input["token"]) && is_string($input["token"]) ? $input["token"] : null;
$name = isset($input["name"]) ? support_clean_name((string)$input["name"]) : "";
$body = support_clean_body(isset($input["body"]) ? (string)$input["body"] : "");

if ($body === "") {
  api_reply_error("Message required", "ValidationError", 422);
}

$user = support_load_user();
$conversation = support_resolve_conversation($token, true, $name);

if (!$conversation) {
  if ($user === null && $name === "") {
    api_reply_error("Name required", "ValidationError", 422);
  }
  api_reply_error("Conversation not found", "SupportNotFound", 404);
}

if ($user === null) {
  if ($name === "") {
    api_reply_error("Name required", "ValidationError", 422);
  }
  if (($conversation["guest_name"] ?? "") !== $name) {
    SupportConversation::setGuestName((int)$conversation["id"], $name);
  }
}

support_check_conversation_rate((int)$conversation["id"], 20, 60);

$conversationId = (int)$conversation["id"];
$pageUrl = isset($input["page_url"]) ? mb_substr((string)$input["page_url"], 0, 500) : null;
$userAgent = isset($_SERVER["HTTP_USER_AGENT"]) ? mb_substr((string)$_SERVER["HTTP_USER_AGENT"], 0, 500) : null;

$db->begin_transaction();
try {
  // Serialize concurrent first messages on the same conversation, so the
  // automatic Staff greeting can only be created once.
  exec_query(
    "SELECT id FROM $dbTableSupportConversations WHERE id = ? FOR UPDATE",
    ["i", $conversationId]
  );

  $isFirstMessage = SupportMessage::countByConversation($conversationId) === 0;

  $message = SupportMessage::create(
    $conversationId,
    "user",
    null,
    $body,
    ["page_url" => $pageUrl, "user_agent" => $userAgent]
  );

  SupportConversation::touch($conversationId, "user");

  $greeting = $isFirstMessage
    ? support_auto_greeting_create($conversationId, true)
    : null;

  $db->commit();
} catch (Throwable $e) {
  $db->rollback();
  throw $e;
}

$conversationForNotify = SupportConversation::findByIdWithUser($conversationId);
if ($conversationForNotify) {
  support_discord_notify($conversationForNotify, $message);
}

echo json_encode([
  "ok" => true,
  "token" => (string)$conversation["token"],
  "message" => support_message_payload($message),
  "greeting" => $greeting ? support_message_payload($greeting) : null,
]);
