<?php

/**
 * Request helpers: trusted client IP, scheme and country.
 * Cloudflare headers are honoured only when REMOTE_ADDR is a Cloudflare edge IP.
 */

function request_cloudflare_ranges(): array {
  return [
    // IPv4
    '173.245.48.0/20',
    '103.21.244.0/22',
    '103.22.200.0/22',
    '103.31.4.0/22',
    '141.101.64.0/18',
    '108.162.192.0/18',
    '190.93.240.0/20',
    '188.114.96.0/20',
    '197.234.240.0/22',
    '198.41.128.0/17',
    '162.158.0.0/15',
    '104.16.0.0/13',
    '104.24.0.0/14',
    '172.64.0.0/13',
    '131.0.72.0/22',
    // IPv6
    '2400:cb00::/32',
    '2606:4700::/32',
    '2803:f800::/32',
    '2405:b500::/32',
    '2405:8100::/32',
    '2a06:98c0::/29',
    '2c0f:f248::/32',
  ];
}

/** Check whether an IP address belongs to a CIDR range (IPv4 or IPv6). */
function request_ip_in_cidr(string $ip, string $cidr): bool {
  $packed = @inet_pton($ip);
  if ($packed === false) {
    return false;
  }
  $parts = explode('/', $cidr, 2);
  $subnetPacked = @inet_pton($parts[0] ?? '');
  if ($subnetPacked === false || strlen($subnetPacked) !== strlen($packed)) {
    return false;
  }
  $maxBits = strlen($packed) * 8;
  $bits = isset($parts[1]) ? (int)$parts[1] : $maxBits;
  if ($bits < 0 || $bits > $maxBits) {
    return false;
  }
  $bytes = intdiv($bits, 8);
  if ($bytes > 0 && substr($packed, 0, $bytes) !== substr($subnetPacked, 0, $bytes)) {
    return false;
  }
  $remaining = $bits % 8;
  if ($remaining > 0) {
    $mask = (0xFF << (8 - $remaining)) & 0xFF;
    return (ord($packed[$bytes]) & $mask) === (ord($subnetPacked[$bytes]) & $mask);
  }
  return true;
}

function request_remote_addr(): string {
  $ip = $_SERVER['REMOTE_ADDR'] ?? '';
  return is_string($ip) ? trim($ip) : '';
}

function request_is_from_cloudflare(): bool {
  $remote = request_remote_addr();
  if ($remote === '' || filter_var($remote, FILTER_VALIDATE_IP) === false) {
    return false;
  }
  foreach (request_cloudflare_ranges() as $cidr) {
    if (request_ip_in_cidr($remote, $cidr)) {
      return true;
    }
  }
  return false;
}

/** Client IP: CF-Connecting-IP only when the request comes from Cloudflare. */
function request_client_ip(?string $fallback = 'unknown'): string {
  $ip = '';
  if (request_is_from_cloudflare()) {
    $cf = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? '';
    if (is_string($cf) && filter_var(trim($cf), FILTER_VALIDATE_IP) !== false) {
      $ip = trim($cf);
    }
  }
  if ($ip === '') {
    $ip = request_remote_addr();
  }
  if ($ip === '' || filter_var($ip, FILTER_VALIDATE_IP) === false) {
    $ip = $fallback === null ? '' : (string)$fallback;
  }
  return substr($ip, 0, 45);
}

/** Cloudflare country code, only when the request comes from Cloudflare. */
function request_country_code(): ?string {
  if (!request_is_from_cloudflare()) {
    return null;
  }
  $header = $_SERVER['HTTP_CF_IPCOUNTRY'] ?? null;
  if (!is_string($header)) {
    return null;
  }
  $code = strtoupper(trim($header));
  if (!preg_match('/^[A-Z]{2}$/', $code) || $code === 'XX' || $code === 'T1') {
    return null;
  }
  return $code;
}

/** Cloudflare city header, only when the request comes from Cloudflare. */
function request_city_header(): ?string {
  if (!request_is_from_cloudflare()) {
    return null;
  }
  $city = $_SERVER['HTTP_CF_IPCITY'] ?? null;
  if (!is_string($city)) {
    return null;
  }
  $city = trim(preg_replace('/\s+/', ' ', $city) ?? '');
  if ($city === '') {
    return null;
  }
  return function_exists('mb_substr') ? mb_substr($city, 0, 100) : substr($city, 0, 100);
}

function request_is_https(): bool {
  if (request_is_from_cloudflare()) {
    $visitor = $_SERVER['HTTP_CF_VISITOR'] ?? '';
    if (is_string($visitor) && $visitor !== '') {
      $decoded = json_decode($visitor, true);
      if (is_array($decoded) && isset($decoded['scheme']) && $decoded['scheme'] === 'https') {
        return true;
      }
    }
  }
  if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
    return true;
  }
  if (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443) {
    return true;
  }
  return false;
}

/** Shared cookie options (SameSite=Lax, HttpOnly, Secure on HTTPS). */
function app_cookie_options(int $expires = 0, bool $httpOnly = true): array {
  return [
    'expires' => $expires,
    'path' => '/',
    'domain' => '',
    'secure' => request_is_https(),
    'httponly' => $httpOnly,
    'samesite' => 'Lax',
  ];
}
