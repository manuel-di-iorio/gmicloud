<?php
/**
 * Shared helpers for the Storage services (V1).
 *
 * - Game Storage: global key/value settings for a game (public or private keys).
 * - Player Storage: key/value data for one player in one game.
 *
 * Values are stored as JSON text, so any JSON value (object, array, string,
 * number, boolean, null) can be saved and read back with the same type.
 */
require_once __DIR__ . '/playerToken.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Player.php';

const STORAGE_KEY_MAX_LEN = 64;
const STORAGE_KEY_REGEX = '/^[A-Za-z0-9_][A-Za-z0-9._:-]*$/';
const STORAGE_VALUE_MAX_BYTES = 65536;
const STORAGE_MAX_PLAYER_KEYS = 100;
const STORAGE_MAX_GAME_KEYS = 200;

/** True when $key is a valid storage key (1-64 chars, letters, digits, . _ : -). */
function storage_key_valid(string $key): bool {
  return $key !== ''
    && strlen($key) <= STORAGE_KEY_MAX_LEN
    && preg_match(STORAGE_KEY_REGEX, $key) === 1;
}

/** Trimmed key from raw input, or '' when it is missing or not valid. */
function storage_clean_key($raw): string {
  if (!is_string($raw)) {
    return '';
  }
  $key = trim($raw);
  return storage_key_valid($key) ? $key : '';
}

/**
 * Encode a value as JSON text. Returns null when the value cannot be encoded
 * (for example invalid UTF-8 or INF/NAN numbers).
 */
function storage_value_encode($value): ?string {
  $json = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  return $json === false ? null : $json;
}

/** Decode stored JSON text, keeping objects as stdClass so the type round-trips. */
function storage_value_decode(string $json) {
  return json_decode($json, false);
}

/** Pretty JSON for dashboard previews. */
function storage_value_pretty($value): string {
  $pretty = json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  return $pretty === false ? '' : $pretty;
}

/** Optional boolean flag (JSON true/false or form "1"/"0"/"true"/"false"). */
function storage_parse_bool($raw): ?bool {
  if (is_bool($raw)) {
    return $raw;
  }
  if (is_int($raw) || is_string($raw)) {
    $value = strtolower(trim((string)$raw));
    if (in_array($value, ['1', 'true', 'yes', 'on'], true)) {
      return true;
    }
    if (in_array($value, ['0', 'false', 'no', 'off', ''], true)) {
      return false;
    }
  }
  return null;
}

/**
 * Read a JSON or form body for storage endpoints. JSON is decoded with objects
 * as stdClass, so a stored object stays an object ({}) and an array stays an
 * array ([]). Form fields are plain strings.
 */
function storage_request_data(): array {
  static $data = null;
  if ($data !== null) {
    return $data;
  }
  $contentType = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
  if (str_contains($contentType, 'application/json')) {
    $raw = file_get_contents('php://input');
    $decoded = json_decode((string)$raw, false);
    if (is_object($decoded)) {
      $data = get_object_vars($decoded);
    } elseif (is_array($decoded)) {
      $data = $decoded;
    } else {
      $data = [];
    }
    return $data;
  }
  $data = $_POST;
  if (empty($data)) {
    $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if (in_array($method, ['PUT', 'PATCH', 'DELETE'], true)) {
      $raw = file_get_contents('php://input');
      if (is_string($raw) && $raw !== '') {
        parse_str($raw, $parsed);
        if (is_array($parsed) && !empty($parsed)) {
          $data = $parsed;
        }
      }
    }
  }
  return $data;
}

/** Human-readable size for storage totals ("0 B", "512 B", "1.5 KB", "2.25 MB"). */
function storage_format_bytes(int $bytes): string {
  $bytes = max(0, $bytes);
  if ($bytes < 1024) {
    return number_format($bytes) . ' B';
  }
  $units = ['KB', 'MB', 'GB', 'TB'];
  $value = $bytes / 1024;
  $index = 0;
  while ($value >= 1024 && $index < count($units) - 1) {
    $value /= 1024;
    $index++;
  }
  $decimals = $value >= 100 ? 0 : ($value >= 10 ? 1 : 2);
  return number_format($value, $decimals, '.', ',') . ' ' . $units[$index];
}

/** [found, value] for a field in the request body or query string. */
function storage_input(array $data, string $name): array {
  if (array_key_exists($name, $data)) {
    return [true, $data[$name]];
  }
  if (array_key_exists($name, $_GET)) {
    return [true, $_GET[$name]];
  }
  return [false, null];
}

/** True when the game exists. */
function storage_game_exists(int $gameId): bool {
  require_once __DIR__ . '/../models/Game.php';
  $result = Game::getById($gameId);
  return $result && $result->num_rows > 0;
}

/** True when the player exists. */
function storage_player_exists(int $playerId): bool {
  global $dbTablePlayers;
  $result = exec_query("SELECT player_id FROM $dbTablePlayers WHERE player_id = ? LIMIT 1", ["i", $playerId]);
  return $result && $result->num_rows > 0;
}

/**
 * Resolve the player owning a player token for a game.
 * Returns the player row (player_id, username, user_id, game_id) or null when
 * the token is invalid, expired or the account no longer exists.
 */
function storage_player_from_token(int $gameId, string $token): ?array {
  if ($token === '') {
    return null;
  }
  $tokenData = player_token_read($token);
  if (!is_array($tokenData) || !isset($tokenData['id'])) {
    return null;
  }
  $userResult = User::getById((string)(int)$tokenData['id']);
  if (!$userResult || !$userResult->num_rows) {
    return null;
  }
  $account = $userResult->fetch_assoc();
  $player = Player::getOrCreateForUser((int)$account['id'], (string)($account['username'] ?? ''), $gameId);
  return is_array($player) && isset($player['player_id']) ? $player : null;
}
