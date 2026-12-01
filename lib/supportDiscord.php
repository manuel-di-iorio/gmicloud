<?php

require_once(__DIR__ . "/http.php");
require_once(__DIR__ . "/../models/SupportConversation.php");

function support_discord_config(): array {
  global $config;

  return [
    "webhook" => trim((string)($config["supportDiscordWebhookUrl"] ?? "")),
    "cooldown" => max(0, (int)($config["supportDiscordCooldown"] ?? 60)),
    "host" => rtrim((string)($config["host"] ?? ""), "/"),
  ];
}

function support_discord_enabled(): bool {
  return support_discord_config()["webhook"] !== "";
}

function support_discord_build_payload(array $conversation, array $message): array {
  $name = trim((string)($conversation["username"] ?? ""));
  if ($name === "") {
    $name = trim((string)($conversation["guest_name"] ?? ""));
  }
  if ($name === "") {
    $name = __("support_guest");
  }

  $body = trim((string)($message["body"] ?? ""));
  $body = mb_substr($body, 0, 900);
  if ($body === "") {
    $body = "(messaggio vuoto)";
  }

  $embed = [
    "title" => "Nuovo messaggio di supporto",
    "description" => $body,
    "color" => 0x5865F2,
    "fields" => [
      ["name" => "Da", "value" => mb_substr($name, 0, 256), "inline" => true],
    ],
    "timestamp" => gmdate("c"),
  ];

  $conversationId = (int)($conversation["id"] ?? 0);
  if ($conversationId > 0) {
    $embed["fields"][] = [
      "name" => "Conversazione",
      "value" => "#" . $conversationId,
      "inline" => true,
    ];

    $c = support_discord_config();
    if ($c["host"] !== "") {
      $embed["url"] = $c["host"] . "/admin.php?tab=support&conversation=" . $conversationId;
    }
  }

  return [
    "username" => "GMI Support",
    "embeds" => [$embed],
  ];
}

/**
 * Send a payload to the configured Discord webhook.
 * Returns [ok, status, body] and never throws.
 */
function support_discord_send(array $payload): array {
  $c = support_discord_config();

  if ($c["webhook"] === "") {
    return ["ok" => false, "status" => 0, "body" => ""];
  }

  $url = $c["webhook"];
  $separator = strpos($url, "?") === false ? "?" : "&";
  return http_post_json($url . $separator . "wait=true", $payload, [], 5);
}

/**
 * Notify Discord about a new user message.
 * Failures are logged but never block the user's message.
 */
function support_discord_notify(array $conversation, array $message): void {
  $c = support_discord_config();
  if (!support_discord_enabled()) {
    return;
  }

  $conversationId = (int)($conversation["id"] ?? 0);
  if ($conversationId <= 0) {
    return;
  }

  if ($c["cooldown"] > 0 && !empty($conversation["notified_at"])) {
    $last = strtotime((string)$conversation["notified_at"]);
    if ($last !== false && (time() - $last) < $c["cooldown"]) {
      return;
    }
  }

  $payload = support_discord_build_payload($conversation, $message);
  $result = support_discord_send($payload);

  if (empty($result["ok"])) {
    error_log("[GMI SUPPORT] Discord notification failed: HTTP "
      . ($result["status"] ?? 0)
      . " " . mb_substr((string)($result["body"] ?? ""), 0, 500));
    return;
  }

  SupportConversation::markNotified($conversationId);
}
