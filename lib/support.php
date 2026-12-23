<?php

require_once(__DIR__ . "/csrf.php");
require_once(__DIR__ . "/loginSession.php");
require_once(__DIR__ . "/../models/SupportConversation.php");
require_once(__DIR__ . "/../models/SupportMessage.php");

/** Read a JSON request body as an array. */
function support_json_input(): array {
  $raw = file_get_contents("php://input");
  $data = json_decode($raw, true);
  return is_array($data) ? $data : [];
}

/** Validate the CSRF token sent by the support widget / admin page. */
function support_require_csrf(): void {
  $token = $_SERVER["HTTP_X_CSRF_TOKEN"] ?? null;
  if (!csrf_validate($token)) {
    api_reply_error("CSRF token invalid", "CsrfError", 403);
  }
}

/**
 * Load the website user from the encrypted cookie.
 *
 * Support endpoints use $apiMode = true so lib/db.php does not redirect
 * unapproved users to approval.php; the session is still honoured here.
 */
function support_load_user(): ?array {
  global $user;

  if (isset($user) && is_array($user)) {
    return $user;
  }

  if (empty($_COOKIE["user"])) {
    return null;
  }

  try {
    $cookieUser = login_cookie_read($_COOKIE["user"]);
    if (!is_array($cookieUser) || empty($cookieUser["id"])) {
      return null;
    }
    $row = User::getById((string)$cookieUser["id"])->fetch_assoc();
    if (!$row) {
      return null;
    }
    if (!login_session_validate_payload($cookieUser, (int)$row["id"], false)) {
      return null;
    }
    $GLOBALS["user"] = $row;
    return $row;
  } catch (Throwable $e) {
    return null;
  }
}

function support_current_user_id(): ?int {
  $user = support_load_user();
  return $user !== null && isset($user["id"]) ? (int)$user["id"] : null;
}

/** Require an authenticated administrator for the internal support endpoints. */
function support_require_admin(): array {
  $user = support_load_user();
  if ($user === null || !isset($user["admin"]) || (int)$user["admin"] !== 1) {
    api_reply_error("Not authenticated", "AuthenticationError", 401);
  }
  return $user;
}

function support_clean_name(?string $name): string {
  $name = trim((string)$name);
  $name = preg_replace('/\s+/u', ' ', $name) ?? '';
  return mb_substr($name, 0, 64);
}

function support_clean_body(?string $body): string {
  $body = trim((string)$body);
  $body = str_replace("\r\n", "\n", $body);
  return mb_substr($body, 0, 2000);
}

/** Localized body of the automatic Staff greeting, with the platform name. */
function support_auto_greeting_body(): string {
  global $config;
  $siteName = trim((string)($config["platformTitle"] ?? ""));
  if ($siteName === "") {
    $siteName = "GMI";
  }
  return __("support_auto_reply", ["sitename" => $siteName]);
}

/**
 * Create the automatic Staff greeting for a brand-new conversation.
 *
 * Pass $force when the caller already locked the conversation and verified it
 * was empty before inserting the first user message. Without $force the helper
 * refuses to greet a conversation that already contains messages.
 */
function support_auto_greeting_create(int $conversationId, bool $force = false): ?array {
  if (!$force && SupportMessage::countByConversation($conversationId) > 0) {
    return null;
  }

  $message = SupportMessage::create(
    $conversationId,
    "admin",
    null,
    support_auto_greeting_body(),
    ["auto" => "greeting"]
  );
  SupportConversation::touchAutoStaff($conversationId);
  return $message;
}

/**
 * Render a support message as safe HTML: a small markdown subset plus clickable links.
 * Raw HTML in the message is escaped. Only http(s) and mailto links are emitted.
 */
function support_render_body(?string $body): string {
  $text = str_replace(["\r\n", "\r", "\0"], ["\n", "\n", ""], (string)$body);
  if ($text === "") {
    return "";
  }

  $blocks = [];
  $text = preg_replace_callback('/```[^\n]*\n?(.*?)```/s', function ($match) use (&$blocks) {
    $html = '<pre class="ds-support__pre"><code>'
      . support_md_escape(rtrim($match[1], "\n"))
      . '</code></pre>';
    return support_md_token("B", $blocks, $html);
  }, $text) ?? $text;

  $html = support_md_escape($text);

  $codes = [];
  $html = preg_replace_callback('/`([^`\n]+)`/', function ($match) use (&$codes) {
    return support_md_token("C", $codes, '<code class="ds-support__code">' . $match[1] . '</code>');
  }, $html) ?? $html;

  $links = [];
  $html = support_md_extract_links($html, $links);

  $lines = explode("\n", $html);
  $out = [];
  $list = null;
  $closeList = function () use (&$out, &$list) {
    if ($list !== null) {
      $out[] = "</{$list}>";
      $list = null;
    }
  };

  foreach ($lines as $line) {
    if (preg_match('/\x00B\d+\x00/', $line)) {
      $closeList();
      $parts = preg_split('/(\x00B\d+\x00)/', $line, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
      foreach ($parts as $part) {
        if ($part === "") {
          continue;
        }
        if (preg_match('/^\x00B\d+\x00$/', $part)) {
          $out[] = support_md_restore($part, $codes, $links, $blocks);
          continue;
        }
        $part = support_md_restore(support_md_emphasis($part), $codes, $links, $blocks);
        if (trim($part) !== "") {
          $out[] = '<span class="ds-support__line">' . $part . '</span>';
        }
      }
      continue;
    }

    $line = support_md_emphasis($line);
    $line = support_md_restore($line, $codes, $links, $blocks);

    if (preg_match('/^(#{1,3})\s+(.+)$/', $line, $match)) {
      $closeList();
      $level = strlen($match[1]) + 2;
      $out[] = "<h{$level} class=\"ds-support__h\">{$match[2]}</h{$level}>";
      continue;
    }

    if (preg_match('/^&gt;\s?(.*)$/', $line, $match)) {
      $closeList();
      $out[] = '<blockquote class="ds-support__quote">' . $match[1] . '</blockquote>';
      continue;
    }

    if (preg_match('/^[-*]\s+(.+)$/', $line, $match)) {
      if ($list !== "ul") {
        $closeList();
        $out[] = '<ul class="ds-support__list">';
        $list = "ul";
      }
      $out[] = "<li>{$match[1]}</li>";
      continue;
    }

    if (preg_match('/^\d+\.\s+(.+)$/', $line, $match)) {
      if ($list !== "ol") {
        $closeList();
        $out[] = '<ol class="ds-support__list">';
        $list = "ol";
      }
      $out[] = "<li>{$match[1]}</li>";
      continue;
    }

    $closeList();
    if (trim($line) === "") {
      $out[] = '<span class="ds-support__line ds-support__line--empty"></span>';
    } else {
      $out[] = '<span class="ds-support__line">' . $line . '</span>';
    }
  }

  $closeList();
  return implode("", $out);
}

function support_md_escape(string $text): string {
  return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
}

function support_md_token(string $kind, array &$bag, string $html): string {
  $index = count($bag);
  $bag[$index] = $html;
  return "\x00{$kind}{$index}\x00";
}

function support_md_restore(string $html, array $codes, array $links, array $blocks): string {
  $restored = preg_replace_callback('/\x00([CBL])(\d+)\x00/', function ($match) use ($codes, $links, $blocks) {
    $bag = $match[1] === "C" ? $codes : ($match[1] === "L" ? $links : $blocks);
    return $bag[(int)$match[2]] ?? "";
  }, $html);
  return $restored ?? $html;
}

function support_md_href(string $url): ?string {
  $raw = trim(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, "UTF-8"));
  if (preg_match('/^www\./i', $raw)) {
    $raw = "https://" . $raw;
  }
  if (!preg_match('#^(https?://|mailto:)#i', $raw)) {
    return null;
  }
  if (preg_match('/[\x00-\x1F\s<>"\']/', $raw)) {
    return null;
  }
  return support_md_escape($raw);
}

function support_md_anchor(string $href, string $label): string {
  return '<a href="' . $href . '" target="_blank" rel="noopener noreferrer">' . $label . '</a>';
}

function support_md_extract_links(string $html, array &$links): string {
  $stash = function (string $anchor) use (&$links) {
    return support_md_token("L", $links, $anchor);
  };

  $html = preg_replace_callback('/!\[([^\]]*)\]\(([^)\s]+)\)/', function ($match) use ($stash) {
    $href = support_md_href($match[2]);
    if ($href === null) {
      return $match[0];
    }
    $label = $match[1] !== "" ? $match[1] : $href;
    return $stash(support_md_anchor($href, $label));
  }, $html) ?? $html;

  $html = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/', function ($match) use ($stash) {
    $href = support_md_href($match[2]);
    if ($href === null) {
      return $match[0];
    }
    return $stash(support_md_anchor($href, $match[1]));
  }, $html) ?? $html;

  $html = preg_replace_callback('/&lt;(https?:\/\/[^&\s]+)&gt;/i', function ($match) use ($stash) {
    $href = support_md_href($match[1]);
    if ($href === null) {
      return $match[0];
    }
    return $stash(support_md_anchor($href, $match[1]));
  }, $html) ?? $html;

  $html = preg_replace_callback('/https?:\/\/[^\s<]+/i', function ($match) use ($stash) {
    $url = $match[0];
    $clean = preg_replace('/[.,;:!?)*_~]+$/', '', $url) ?? $url;
    $trail = substr($url, strlen($clean));
    $href = support_md_href($clean);
    if ($href === null) {
      return $url;
    }
    return $stash(support_md_anchor($href, $clean)) . $trail;
  }, $html) ?? $html;

  $html = preg_replace_callback('/(^|[\s(])(www\.[^\s<]+)/i', function ($match) use ($stash) {
    $url = $match[2];
    $clean = preg_replace('/[.,;:!?)*_~]+$/', '', $url) ?? $url;
    $trail = substr($url, strlen($clean));
    $href = support_md_href($clean);
    if ($href === null) {
      return $match[0];
    }
    return $match[1] . $stash(support_md_anchor($href, $clean)) . $trail;
  }, $html) ?? $html;

  return $html;
}

function support_md_emphasis(string $text): string {
  $text = preg_replace('/\*\*([^*\n]+)\*\*/', '<strong>$1</strong>', $text) ?? $text;
  $text = preg_replace('/__([^_\n]+)__/', '<strong>$1</strong>', $text) ?? $text;
  $text = preg_replace('/(^|[^*])\*([^*\n]+)\*(?!\*)/', '$1<em>$2</em>', $text) ?? $text;
  $text = preg_replace('/(^|\s)_([^_\n]+)_(?=\s|$)/', '$1<em>$2</em>', $text) ?? $text;
  $text = preg_replace('/~~([^~\n]+)~~/', '<s>$1</s>', $text) ?? $text;
  return $text;
}

/**
 * Resolve the open conversation for the current request.
 * - logged in: most recent open conversation for the user (guest token is attached if free and open)
 * - guest: open conversation matching the opaque token stored in localStorage
 */
function support_resolve_conversation(?string $token, bool $create = false, ?string $guestName = null): ?array {
  $userId = support_current_user_id();

  if ($userId !== null) {
    $conversation = SupportConversation::findOpenByUser($userId);
    if ($conversation) {
      return $conversation;
    }

    if ($token !== null && $token !== '') {
      $byToken = SupportConversation::findByToken($token);
      if ($byToken && $byToken["user_id"] === null) {
        SupportConversation::attachUser((int)$byToken["id"], $userId);
        $attached = SupportConversation::findById((int)$byToken["id"]);
        if ($attached && $attached["status"] !== 'closed') {
          return $attached;
        }
      }
    }

    return $create ? SupportConversation::createForUser($userId) : null;
  }

  if ($token !== null && $token !== '') {
    $conversation = SupportConversation::findByToken($token);
    if ($conversation && $conversation["user_id"] === null && $conversation["status"] !== 'closed') {
      return $conversation;
    }
  }

  if (!$create) {
    return null;
  }

  $guestName = support_clean_name($guestName);
  if ($guestName === '') {
    return null;
  }

  return SupportConversation::createForGuest($guestName);
}

/**
 * Look up a conversation by token if it belongs to the current user (or is an unattached guest chat).
 * Used to detect closed conversations without discarding the client's token.
 */
function support_find_owned_conversation(?string $token): ?array {
  if ($token === null || $token === '') {
    return null;
  }

  $conversation = SupportConversation::findByToken($token);
  if (!$conversation) {
    return null;
  }

  $userId = support_current_user_id();
  if ($userId !== null) {
    return (int)($conversation["user_id"] ?? 0) === $userId || $conversation["user_id"] === null
      ? $conversation
      : null;
  }

  return $conversation["user_id"] === null ? $conversation : null;
}

function support_message_payload(array $row): array {
  return [
    "id" => (int)$row["id"],
    "sender" => (string)$row["sender"],
    "body" => (string)$row["body"],
    "created_at" => (string)$row["created_at"],
  ];
}

function support_conversation_payload(array $row): array {
  $name = $row["username"] ?? null;
  if ($name === null || $name === "") {
    $name = $row["guest_name"] ?? null;
  }
  if ($name === null || $name === "") {
    $name = __("support_guest");
  }

  return [
    "id" => (int)$row["id"],
    "name" => (string)$name,
    "is_guest" => empty($row["user_id"]),
    "status" => (string)$row["status"],
    "last_body" => (string)($row["last_body"] ?? ""),
    "last_sender" => (string)($row["last_sender"] ?? ""),
    "last_message_at" => (string)($row["last_message_created"] ?? $row["created_at"] ?? ""),
    "unread" => (int)($row["admin_unread_count"] ?? 0),
    "avatar_url" => user_avatar_url($row),
  ];
}

/** Additional per-conversation rate limit (the IP limit is in lib/rateLimit.php). */
function support_check_conversation_rate(int $conversationId, int $max = 20, int $window = 60): void {
  if (SupportMessage::countSince($conversationId, $window, "user") >= $max) {
    api_reply_error(
      "Rate limit exceeded. Try again in " . $window . " seconds.",
      "RateLimitExceeded",
      429
    );
  }
}
