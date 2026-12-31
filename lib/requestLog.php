<?php
require_once __DIR__ . '/request.php';

const REQUEST_LOG_RETENTION_DAYS = 30;
const REQUEST_LOG_CLEANUP_INTERVAL = 3600;
const REQUEST_LOG_MAX_STRING = 300;
const REQUEST_LOG_MAX_JSON = 4000;

/** Keys removed recursively from query and body before storing. */
function request_log_sensitive_keys(): array {
  return [
    'token', 'csrf_token', 'hash', 'password', 'passwd', 'secret',
    'client_secret', 'access_token', 'refresh_token', 'api_token',
    'authorization', 'code', 'session', 'support_token',
  ];
}

function request_log_is_sensitive_key(string $key): bool {
  return in_array(strtolower(trim($key)), request_log_sensitive_keys(), true);
}

function request_log_limit(string $value, int $max): string {
  if (function_exists('mb_substr')) {
    return mb_substr($value, 0, $max, 'UTF-8');
  }
  return substr($value, 0, $max);
}

function request_log_sanitize($value, int $depth = 0) {
  if ($depth > 6) {
    return '[truncated]';
  }
  if (is_array($value)) {
    $out = [];
    $count = 0;
    foreach ($value as $key => $item) {
      if ($count >= 100) {
        $out['...'] = '[truncated]';
        break;
      }
      if (request_log_is_sensitive_key((string)$key)) {
        continue;
      }
      $out[(string)$key] = request_log_sanitize($item, $depth + 1);
      $count++;
    }
    return $out;
  }
  if (is_object($value)) {
    return request_log_sanitize((array)$value, $depth + 1);
  }
  if (is_string($value)) {
    return request_log_limit($value, REQUEST_LOG_MAX_STRING);
  }
  if (is_bool($value) || is_int($value) || is_float($value) || $value === null) {
    return $value;
  }
  return request_log_limit((string)$value, REQUEST_LOG_MAX_STRING);
}

/** Real request path (proxy subrequests use gmi_api_path). */
function request_log_path(): string {
  $path = $GLOBALS['gmi_api_path'] ?? null;
  if (!is_string($path) || $path === '') {
    $uri = (string)($_SERVER['REQUEST_URI'] ?? '/');
    $parsed = parse_url($uri, PHP_URL_PATH);
    $path = is_string($parsed) && $parsed !== '' ? $parsed : '/';
  }
  if ($path === '' || $path[0] !== '/') {
    $path = '/' . $path;
  }
  return $path;
}

/** Channel of the call: site_api, sdk, player_auth; null for web pages/assets. */
function request_log_channel_for_path(string $path): ?string {
  if (preg_match('#^/api/v1(/|$)#', $path)) {
    return 'sdk';
  }
  if (preg_match('#^/player-auth(/|$)#', $path)) {
    return 'player_auth';
  }
  if (preg_match('#^/api(/|$)#', $path)) {
    return 'site_api';
  }
  return null;
}

/** Endpoints that read the log table and must not log themselves. */
function request_log_is_excluded_path(string $path): bool {
  $normalized = rtrim($path, '/');
  return in_array($normalized, [
    '/api/internal/admin/calls',
    '/api/internal/admin/calls.php',
    '/api/internal/admin/api-errors.php',
  ], true);
}

/** Read form or JSON body (never multipart beyond $_POST). */
function request_log_request_body(): array {
  $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
  if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
    return [];
  }
  if (!empty($_POST)) {
    return $_POST;
  }
  $contentType = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
  if (str_contains($contentType, 'application/json')) {
    $raw = @file_get_contents('php://input');
    if (is_string($raw) && $raw !== '') {
      $decoded = json_decode($raw, true);
      if (is_array($decoded)) {
        return $decoded;
      }
    }
    return [];
  }
  if (str_contains($contentType, 'application/x-www-form-urlencoded')) {
    $raw = @file_get_contents('php://input');
    if (is_string($raw) && $raw !== '') {
      $parsed = [];
      parse_str($raw, $parsed);
      return $parsed;
    }
  }
  return [];
}

function request_log_game_id(array $body): ?int {
  $candidates = [];
  $routeParams = $GLOBALS['gmi_route']['params'] ?? null;
  if (is_array($routeParams) && isset($routeParams['game'])) {
    $candidates[] = $routeParams['game'];
  }
  foreach (['game', 'game_id'] as $key) {
    if (isset($_GET[$key])) {
      $candidates[] = $_GET[$key];
    }
    if (isset($_POST[$key])) {
      $candidates[] = $_POST[$key];
    }
    if (isset($body[$key])) {
      $candidates[] = $body[$key];
    }
  }
  foreach ($candidates as $candidate) {
    if (is_int($candidate) || (is_string($candidate) && ctype_digit($candidate))) {
      $id = (int)$candidate;
      if ($id > 0) {
        return $id;
      }
    }
  }
  return null;
}

/** SDK token used by the request (set by api_authenticate_bearer). */
function request_log_set_token(int $tokenId): void {
  if ($tokenId > 0) {
    $GLOBALS['gmi_request_token_id'] = $tokenId;
  }
}

/** API error code/message recorded by api_reply_error and the router. */
function request_log_set_error(string $code, string $message): void {
  $GLOBALS['gmi_request_error'] = [
    'code' => $code,
    'message' => $message,
  ];
}

/** Register the shutdown logger once per request. */
function request_log_register(): void {
  if (!empty($GLOBALS['gmi_request_log_registered'])) {
    return;
  }
  $GLOBALS['gmi_request_log_registered'] = true;
  register_shutdown_function('request_log_shutdown');
}

/** Lazy retention cleanup: at most once per hour, marker in cache/. */
function request_log_cleanup_if_due($db = null): void {
  if (!($db instanceof mysqli)) {
    $db = $GLOBALS['db'] ?? null;
  }
  if (!($db instanceof mysqli)) {
    return;
  }
  try {
    $marker = __DIR__ . '/../cache/api_calls_retention.ts';
    $now = time();
    if (is_file($marker)) {
      $last = (int)@file_get_contents($marker);
      if ($last > 0 && ($now - $last) < REQUEST_LOG_CLEANUP_INTERVAL) {
        return;
      }
    }
    if (@file_put_contents($marker, (string)$now, LOCK_EX) === false) {
      return;
    }
    $table = $GLOBALS['dbTableApiCalls'] ?? 'api_calls';
    if (!preg_match('/^[A-Za-z0-9_]+$/', (string)$table)) {
      $table = 'api_calls';
    }
    $sql = "DELETE FROM $table WHERE created_at < (NOW() - INTERVAL " . REQUEST_LOG_RETENTION_DAYS . " DAY) LIMIT 5000";
    for ($i = 0; $i < 10; $i++) {
      $db->query($sql);
      if ($db->affected_rows < 5000) {
        break;
      }
    }
  } catch (Throwable $e) {
    // Cleanup is best effort and must never break the request.
  }
}

function request_log_shutdown(): void {
  try {
    $db = $GLOBALS['db'] ?? null;
    if (!($db instanceof mysqli)) {
      return;
    }

    $path = request_log_path();
    $channel = request_log_channel_for_path($path);
    if ($channel === null) {
      return;
    }

    $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if ($method === '') {
      $method = 'GET';
    }
    if ($method === 'OPTIONS') {
      return;
    }
    if (isset($_SERVER['HTTP_X_TEST_RUN']) && (string)$_SERVER['HTTP_X_TEST_RUN'] !== '') {
      return;
    }
    if (request_log_is_excluded_path($path)) {
      return;
    }

    $body = request_log_request_body();
    $queryData = request_log_sanitize($_GET);
    $bodyData = request_log_sanitize($body);
    $payload = [];
    if (!empty($queryData)) {
      $payload['query'] = $queryData;
    }
    if (!empty($bodyData)) {
      $payload['body'] = $bodyData;
    }
    $requestData = null;
    if (!empty($payload)) {
      $flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE;
      $encoded = json_encode($payload, $flags);
      if (is_string($encoded)) {
        if (strlen($encoded) > REQUEST_LOG_MAX_JSON) {
          $encoded = json_encode([
            'truncated' => true,
            'data' => request_log_limit($encoded, REQUEST_LOG_MAX_JSON - 80),
          ], $flags);
        }
        $requestData = is_string($encoded) ? $encoded : null;
      }
    }

    $status = http_response_code();
    if (!is_int($status) || $status < 100) {
      $status = 200;
    }

    $durationMs = (int)round((microtime(true) - (float)($_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true))) * 1000);
    if ($durationMs < 0) {
      $durationMs = 0;
    }

    $routeName = $GLOBALS['gmi_route']['name'] ?? null;
    $routeName = is_string($routeName) && $routeName !== '' ? request_log_limit($routeName, 120) : null;

    $errorCode = null;
    $message = null;
    $error = $GLOBALS['gmi_request_error'] ?? null;
    if (is_array($error)) {
      if (isset($error['code']) && is_scalar($error['code']) && (string)$error['code'] !== '') {
        $errorCode = request_log_limit((string)$error['code'], 64);
      }
      if (isset($error['message']) && is_scalar($error['message']) && (string)$error['message'] !== '') {
        $message = request_log_limit((string)$error['message'], 512);
      }
    }

    $userId = null;
    if (isset($GLOBALS['user']) && is_array($GLOBALS['user']) && !empty($GLOBALS['user']['id'])) {
      $candidate = (int)$GLOBALS['user']['id'];
      if ($candidate > 0) {
        $userId = $candidate;
      }
    }

    $tokenId = null;
    if (isset($GLOBALS['gmi_request_token_id'])) {
      $candidate = (int)$GLOBALS['gmi_request_token_id'];
      if ($candidate > 0) {
        $tokenId = $candidate;
      }
    }

    $gameId = request_log_game_id($body);

    $ip = request_client_ip('');
    $ip = $ip === '' ? null : request_log_limit($ip, 45);
    $countryCode = request_country_code();
    if (!is_string($countryCode) || $countryCode === '') {
      $countryCode = null;
    }

    $userAgent = isset($_SERVER['HTTP_USER_AGENT']) && is_scalar($_SERVER['HTTP_USER_AGENT'])
      ? trim((string)$_SERVER['HTTP_USER_AGENT']) : '';
    $userAgent = $userAgent === '' ? null : request_log_limit($userAgent, 255);

    $referer = isset($_SERVER['HTTP_REFERER']) && is_scalar($_SERVER['HTTP_REFERER'])
      ? trim((string)$_SERVER['HTTP_REFERER']) : '';
    $referer = $referer === '' ? null : request_log_limit($referer, 512);

    $path = request_log_limit($path, 255);
    $method = request_log_limit($method, 10);
    $channel = request_log_limit($channel, 16);

    // Send the response before the log write when the SAPI supports it.
    if (function_exists('fastcgi_finish_request')) {
      @fastcgi_finish_request();
    }

    try {
      $stmt = $db->prepare(
        "INSERT INTO api_calls (channel, method, path, route_name, status, duration_ms, error_code, message, user_id, token_id, game_id, ip, country_code, user_agent, referer, request_data) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
      );
      if ($stmt) {
        $types = "ssssiissiiisssss";
        $refs = [
          &$types, &$channel, &$method, &$path, &$routeName, &$status, &$durationMs,
          &$errorCode, &$message, &$userId, &$tokenId, &$gameId, &$ip, &$countryCode,
          &$userAgent, &$referer, &$requestData,
        ];
        call_user_func_array([$stmt, 'bind_param'], $refs);
        $stmt->execute();
        $stmt->close();
      }
    } catch (Throwable $e) {
      // The log write must never break the request.
    }

    request_log_cleanup_if_due($db);
  } catch (Throwable $e) {
    // Swallow: logging is best effort.
  }
}
