<?php
require_once(__DIR__ . "/http.php");

/** Local cache of the Discord avatars (written at login) and its public URL. */
const AVATAR_CACHE_DIR = __DIR__ . "/../assets/images/avatars";
const AVATAR_CACHE_URL = "/assets/images/avatars";
const AVATAR_MAX_BYTES = 2097152; // 2 MB

/**
 * Build the Discord CDN url of an avatar, requesting WebP from the CDN.
 * Discord hashes look like "0123..." (static) or "a_0123..." (animated).
 * Animated avatars are served as animated WebP with the animated=true flag.
 */
function discord_avatar_cdn_url(?string $discordUserId, ?string $avatarHash, int $size = 128): ?string {
  if (empty($discordUserId) || empty($avatarHash)) return null;
  if (!preg_match('/^(a_)?[a-f0-9]{32}$/i', $avatarHash)) return null;
  if (!preg_match('/^[0-9]+$/', (string)$discordUserId)) return null;
  if (!in_array($size, [16, 32, 64, 128, 256, 512, 1024], true)) $size = 128;

  $url = "https://cdn.discordapp.com/avatars/" . $discordUserId . "/" . $avatarHash . ".webp?size=" . $size;
  if (strpos($avatarHash, "a_") === 0) $url .= "&animated=true";
  return $url;
}

/** Path of the locally cached avatar of a Discord user, if it exists. */
function cached_avatar_path(string $discordUserId): ?string {
  $safeId = preg_replace('/[^0-9]/', '', $discordUserId);
  if ($safeId === '') return null;

  foreach (["webp", "png", "gif", "jpg"] as $extension) {
    $path = AVATAR_CACHE_DIR . "/" . $safeId . "." . $extension;
    if (is_file($path)) return $path;
  }
  return null;
}

/**
 * Public url of the avatar to show, or null when the user has none.
 * The local copy is preferred: a Discord CDN link can stop resolving, a local file cannot.
 */
function user_avatar_url(?array $user): ?string {
  if (empty($user) || empty($user["auth_discord_id"])) return null;
  if (!empty($user["avatar_url"])) return $user["avatar_url"];

  $cached = cached_avatar_path((string)$user["auth_discord_id"]);
  if ($cached !== null) {
    // The timestamp busts the browser cache when the user changes avatar
    return AVATAR_CACHE_URL . "/" . basename($cached) . "?v=" . filemtime($cached);
  }

  return discord_avatar_cdn_url((string)$user["auth_discord_id"], $user["auth_discord_avatar"] ?? null);
}

/** Download the avatar from the Discord CDN and store it locally. */
function cache_discord_avatar(string $discordUserId, ?string $avatarHash): bool {
  $known = cached_avatar_path($discordUserId);
  $url = discord_avatar_cdn_url($discordUserId, $avatarHash);

  // No avatar on Discord: drop the previously cached file
  if ($url === null) {
    if ($known !== null) @unlink($known);
    return false;
  }

  $binary = httpGet($url);
  if ($binary === false || strlen($binary) < 32 || strlen($binary) > AVATAR_MAX_BYTES) return false;

  $info = @getimagesizefromstring($binary);
  $extensions = [IMAGETYPE_PNG => "png", IMAGETYPE_GIF => "gif", IMAGETYPE_JPEG => "jpg", IMAGETYPE_WEBP => "webp"];
  if ($info === false || !isset($extensions[$info[2]])) return false;

  if (!is_dir(AVATAR_CACHE_DIR) && !@mkdir(AVATAR_CACHE_DIR, 0775, true) && !is_dir(AVATAR_CACHE_DIR)) return false;

  $safeId = preg_replace('/[^0-9]/', '', $discordUserId);
  if ($safeId === '') return false;

  $target = AVATAR_CACHE_DIR . "/" . $safeId . "." . $extensions[$info[2]];
  if ($known !== null && $known !== $target) @unlink($known);

  return @file_put_contents($target, $binary) !== false;
}

/**
 * Discord icon with the avatar layered on top, so the icon stays as fallback.
 * The inline onerror drops the image when a stale url answers 404.
 */
function render_user_avatar(?array $user): string {
  $html = '<i class="fab fa-discord"></i>';

  $url = user_avatar_url($user);
  if ($url === null) return $html;

  return $html
    . '<img class="ds-avatar-img" src="' . htmlspecialchars($url, ENT_QUOTES, "UTF-8") . '"'
    . ' alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer"'
    . ' onerror="this.remove()">';
}
