<?php
$apiMode = true;
require_once(__DIR__ . "/../../lib/db.php");
require_once(__DIR__ . "/../../lib/support.php");
require_once(__DIR__ . "/../../lib/rateLimit.php");
require_once(__DIR__ . "/../../lib/maintenance.php");

header("Content-Type: application/json");
header("Cache-Control: no-store");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  api_reply_error("Request method not allowed", "MethodNotAllowed", 405);
}

check_maintenance_api();

check_rate_limit("support_start", 30, 60);
support_require_csrf();

$input = support_json_input();
$token = isset($input["token"]) && is_string($input["token"]) ? $input["token"] : null;
$name = isset($input["name"]) ? support_clean_name((string)$input["name"]) : "";

$user = support_load_user();
$create = !empty($input["create"]);
$conversation = support_resolve_conversation($token, $create, $name);

if (!$conversation) {
  echo json_encode([
    "ok" => true,
    "token" => null,
    "conversation" => null,
    "user" => [
      "logged_in" => $user !== null,
      "name" => $user["username"] ?? $name,
    ],
    "messages" => [],
    "unread" => 0,
  ]);
  exit;
}

if ($user === null) {
  if ($name === "") {
    // Existing guest conversations can still be opened; the widget asks the
    // name before sending the first message.
    $name = (string)($conversation["guest_name"] ?? "");
  } else {
    SupportConversation::setGuestName((int)$conversation["id"], $name);
    $conversation["guest_name"] = $name;
  }
}

$messages = SupportMessage::listByConversation((int)$conversation["id"], null, 50);

echo json_encode([
  "ok" => true,
  "token" => (string)$conversation["token"],
  "conversation" => [
    "id" => (int)$conversation["id"],
    "status" => (string)$conversation["status"],
    "guest_name" => $conversation["guest_name"] ?? null,
  ],
  "user" => [
    "logged_in" => $user !== null,
    "name" => $user["username"] ?? ($conversation["guest_name"] ?? ""),
  ],
  "messages" => array_map("support_message_payload", $messages),
  "unread" => (int)$conversation["user_unread_count"],
]);
