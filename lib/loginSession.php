<?php
require_once(__DIR__ . "/../models/LoginSession.php");

/** Generate a new random login session token (64 hex chars). */
function login_session_token(): string {
  return bin2hex(random_bytes(32));
}

/** Hash stored in the database instead of the raw cookie token. */
function login_session_hash_token(string $token): string {
  return hash("sha256", $token);
}

/** Client IP, preferring the Cloudflare connecting IP like the score API. */
function login_session_client_ip(): ?string {
  $ip = $_SERVER["HTTP_CF_CONNECTING_IP"] ?? $_SERVER["REMOTE_ADDR"] ?? null;
  if (!is_string($ip)) return null;
  $ip = trim($ip);
  if ($ip === "") return null;
  return substr($ip, 0, 45);
}

/**
 * Country code and location label from Cloudflare headers.
 * Matches the score API (lib/insertScore.php): the label is localized in Italian
 * through Locale::getDisplayRegion('-CC', 'it').
 */
function login_session_client_location(): array {
  $header = $_SERVER["HTTP_CF_IPCOUNTRY"] ?? null;
  $code = is_string($header) ? strtoupper(trim($header)) : "";
  if ($code === "") {
    return ["country_code" => null, "location" => "N/A"];
  }

  $code = substr($code, 0, 8);
  $location = "N/A";
  if ($code !== "XX" && $code !== "T1") {
    if (class_exists("Locale")) {
      $display = @Locale::getDisplayRegion("-" . $code, "it");
      $location = (is_string($display) && $display !== "") ? $display : $code;
    } else {
      $location = $code;
    }
  }

  return ["country_code" => $code, "location" => $location];
}

/** Normalized browser user agent, truncated to the column size. */
function login_session_client_user_agent(): ?string {
  $ua = $_SERVER["HTTP_USER_AGENT"] ?? null;
  if (!is_string($ua)) return null;
  $ua = trim(preg_replace('/\s+/', ' ', $ua) ?? "");
  if ($ua === "") return null;
  return function_exists("mb_substr") ? mb_substr($ua, 0, 255) : substr($ua, 0, 255);
}

/** Short "Browser · OS" summary of a user agent for the recent logins table. */
function login_session_device_summary(?string $userAgent): string {
  $ua = trim((string)$userAgent);
  if ($ua === "") return "";

  $browser = "";
  if (preg_match('/Edg(?:e|A|iOS)?\//i', $ua)) {
    $browser = "Edge";
  } elseif (preg_match('/OPR\/|Opera/i', $ua)) {
    $browser = "Opera";
  } elseif (preg_match('/Firefox\//i', $ua)) {
    $browser = "Firefox";
  } elseif (preg_match('/Chrome\/|CriOS\//i', $ua)) {
    $browser = "Chrome";
  } elseif (preg_match('/Safari\//i', $ua) && preg_match('/Version\//i', $ua)) {
    $browser = "Safari";
  }

  $os = "";
  if (preg_match('/Windows NT/i', $ua)) {
    $os = "Windows";
  } elseif (preg_match('/Android/i', $ua)) {
    $os = "Android";
  } elseif (preg_match('/iPhone|iPad|iPod/i', $ua)) {
    $os = "iOS";
  } elseif (preg_match('/Mac OS X|Macintosh/i', $ua)) {
    $os = "macOS";
  } elseif (preg_match('/Linux/i', $ua)) {
    $os = "Linux";
  }

  $parts = array_values(array_filter([$browser, $os], static fn($part) => $part !== ""));
  if ($parts) {
    return implode(" · ", $parts);
  }

  $summary = preg_replace('/\s+/', ' ', $ua) ?? $ua;
  return function_exists("mb_substr") ? mb_substr($summary, 0, 64) : substr($summary, 0, 64);
}

/**
 * Create a tracked login session row and return the raw token for the cookie.
 * Returns an empty string when the session table is not available yet (the
 * migration has not been applied), so the caller can fall back to a legacy
 * cookie and the website stays usable.
 */
function login_session_create(int $userId): string {
  $token = login_session_token();
  $location = login_session_client_location();
  $id = LoginSession::create(
    $userId,
    login_session_hash_token($token),
    login_session_client_ip(),
    $location["country_code"],
    $location["location"],
    login_session_client_user_agent()
  );
  return $id > 0 ? $token : "";
}

/**
 * Encrypt and store the user + session token in the long-lived `user` cookie.
 * When the token is empty (session tracking unavailable) the legacy payload
 * with only the user id is stored.
 */
function login_cookie_set(int $userId, ?string $token = null): void {
  $payload = ["id" => $userId];
  if ($token !== null && $token !== "") {
    $payload["sid"] = $token;
  }
  $encrypted = aes_encrypt(json_encode($payload), true);
  $_COOKIE["user"] = $encrypted;
  if (!headers_sent()) {
    setcookie("user", $encrypted, time() + 60 * 60 * 24 * 365, "/", "", false, true);
  }
}

/** Remove the `user` cookie. */
function login_cookie_clear(): void {
  unset($_COOKIE["user"]);
  if (!headers_sent()) {
    setcookie("user", "", time() - 3600, "/", "", false, true);
  }
}

/** Decrypt and decode the `user` cookie. Returns null when missing/invalid. */
function login_cookie_read(?string $rawCookie = null): ?array {
  if ($rawCookie === null) $rawCookie = $_COOKIE["user"] ?? null;
  if (!is_string($rawCookie) || $rawCookie === "") return null;

  try {
    $decoded = json_decode(aes_decrypt($rawCookie, true), true);
  } catch (Throwable $e) {
    return null;
  }
  return is_array($decoded) ? $decoded : null;
}

/**
 * Create a new login session and set the auth cookie after a successful login.
 */
function login_session_complete_login(array $user): string {
  $userId = (int)$user["id"];
  $token = login_session_create($userId);
  login_cookie_set($userId, $token !== "" ? $token : null);
  return $token;
}

/** Hash of the session token carried by the current `user` cookie, if any. */
function login_session_current_hash(): ?string {
  $cookie = login_cookie_read();
  if (!$cookie || empty($cookie["sid"]) || !is_string($cookie["sid"])) return null;
  return login_session_hash_token($cookie["sid"]);
}

/**
 * Validate the session carried by a decrypted cookie payload.
 *
 * Cookies created before session tracking only contain {"id": ...}: when
 * allowed, they are upgraded in place to a tracked session so revocation works.
 */
function login_session_validate_payload(array $cookieData, int $userId, bool $allowLegacyUpgrade = true): bool {
  $sid = $cookieData["sid"] ?? null;

  if ($sid === null || $sid === "") {
    if (!$allowLegacyUpgrade || headers_sent()) {
      return true;
    }
    $token = login_session_create($userId);
    // Keep the legacy cookie when the sessions table is not migrated yet.
    if ($token !== "") {
      login_cookie_set($userId, $token);
    }
    return true;
  }

  if (!is_string($sid) || !preg_match('/^[a-f0-9]{64}$/', $sid)) {
    return false;
  }

  // Until migration 019 has run, do not reject cookies with a session token:
  // the website keeps working with legacy-style validation.
  if (!LoginSession::tableAvailable()) {
    return true;
  }

  $session = LoginSession::findActiveByTokenHash(login_session_hash_token($sid), $userId);
  if (!$session) {
    return false;
  }

  LoginSession::touch((int)$session["id"]);
  return true;
}

/** Mark the session referenced by the current cookie as revoked. */
function login_session_revoke_current_cookie(?string $rawCookie = null): void {
  $cookie = login_cookie_read($rawCookie);
  if (!$cookie || empty($cookie["sid"]) || !is_string($cookie["sid"])) return;
  if (!preg_match('/^[a-f0-9]{64}$/', $cookie["sid"])) return;

  $userId = (int)($cookie["id"] ?? 0);
  if ($userId <= 0) return;

  LoginSession::revokeByTokenHash(login_session_hash_token($cookie["sid"]), $userId);
}
