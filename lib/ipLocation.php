<?php

/**
 * IP -> country resolution used for recent logins and score submissions.
 *
 * When the request goes through Cloudflare we trust the CF-IPCountry header.
 * Otherwise (direct origin requests, local development, stripped headers) we
 * fall back to an external lookup, cached on disk to avoid a request per hit.
 */

const IP_LOCATION_CACHE_TTL = 2592000; // 30 days
const IP_LOCATION_FAILURE_TTL = 300;   // 5 minutes
const IP_LOCATION_LOOKUP_URL = 'https://ipwho.is/';

/** Valid public IP address ready for lookup, or null for private/invalid IPs. */
function ip_location_public_ip(?string $ip): ?string {
  if (!is_string($ip)) return null;
  $ip = trim($ip);
  if ($ip === '') return null;
  return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false
    ? $ip
    : null;
}

/** Country code from Cloudflare's CF-IPCountry header, if usable. */
function ip_location_from_cloudflare_header(): ?string {
  $header = $_SERVER["HTTP_CF_IPCOUNTRY"] ?? null;
  if (!is_string($header)) return null;

  $code = strtoupper(trim($header));
  if (!preg_match('/^[A-Z]{2}$/', $code) || $code === 'XX' || $code === 'T1') {
    return null;
  }
  return $code;
}

function ip_location_cache_dir(): string {
  return dirname(__DIR__) . '/cache/ip-geo';
}

function ip_location_cache_file(string $ip): string {
  return ip_location_cache_dir() . '/' . hash('sha256', $ip) . '.json';
}

/** @return array{country_code: ?string}|null null on cache miss/expired */
function ip_location_cache_read(string $ip): ?array {
  $file = ip_location_cache_file($ip);
  if (!is_file($file)) return null;

  $raw = @file_get_contents($file);
  if (!is_string($raw) || $raw === '') return null;

  $data = json_decode($raw, true);
  if (!is_array($data) || !isset($data['expires_at']) || (int)$data['expires_at'] < time()) {
    return null;
  }
  if (!array_key_exists('country_code', $data)) return null;

  $code = $data['country_code'];
  if ($code !== null && (!is_string($code) || !preg_match('/^[A-Z]{2}$/', $code))) {
    return null;
  }

  return ['country_code' => $code];
}

function ip_location_cache_write(string $ip, ?string $countryCode, int $ttl): void {
  $dir = ip_location_cache_dir();
  if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
    return;
  }

  $payload = json_encode([
    'country_code' => $countryCode,
    'expires_at' => time() + $ttl,
  ]);
  if ($payload === false) return;

  @file_put_contents(ip_location_cache_file($ip), $payload, LOCK_EX);

  if (mt_rand(1, 200) === 1) {
    ip_location_prune_cache($dir);
  }
}

function ip_location_prune_cache(string $dir): void {
  $files = glob($dir . '/*.json');
  if (!$files) return;

  $cutoff = time() - IP_LOCATION_CACHE_TTL - 86400;
  foreach ($files as $file) {
    if (@filemtime($file) < $cutoff) {
      @unlink($file);
    }
  }
}

function ip_location_http_get(string $url, int $timeout = 2): ?string {
  if (function_exists('curl_init')) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_CONNECTTIMEOUT => $timeout,
      CURLOPT_TIMEOUT => $timeout,
      CURLOPT_FOLLOWLOCATION => false,
      CURLOPT_HTTPHEADER => ['Accept: application/json'],
      CURLOPT_USERAGENT => 'GMICloud/1.0',
    ]);
    $response = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if (!is_string($response) || $status < 200 || $status >= 300) return null;
    return $response;
  }

  $ctx = stream_context_create([
    'http' => [
      'method' => 'GET',
      'header' => "Accept: application/json\r\n",
      'timeout' => $timeout,
    ],
  ]);
  $response = @file_get_contents($url, false, $ctx);
  return is_string($response) ? $response : null;
}

function ip_location_fetch_country(string $ip): ?string {
  $url = IP_LOCATION_LOOKUP_URL . rawurlencode($ip) . '?fields=success,country_code';
  $body = ip_location_http_get($url, 2);
  if ($body === null) return null;

  $data = json_decode($body, true);
  if (!is_array($data) || empty($data['success'])) return null;

  $code = isset($data['country_code']) && is_string($data['country_code'])
    ? strtoupper(trim($data['country_code']))
    : '';
  if (!preg_match('/^[A-Z]{2}$/', $code) || $code === 'XX' || $code === 'T1') {
    return null;
  }
  return $code;
}

/**
 * Resolve the ISO country code of an IP, using a disk cache and falling back
 * to the external lookup service. Returns null when it cannot be determined.
 */
function ip_location_lookup_country(?string $ip): ?string {
  static $memo = [];

  $publicIp = ip_location_public_ip($ip);
  if ($publicIp === null) return null;
  if (array_key_exists($publicIp, $memo)) return $memo[$publicIp];

  $cached = ip_location_cache_read($publicIp);
  if ($cached !== null) {
    return $memo[$publicIp] = $cached['country_code'];
  }

  $code = ip_location_fetch_country($publicIp);
  ip_location_cache_write(
    $publicIp,
    $code,
    $code !== null ? IP_LOCATION_CACHE_TTL : IP_LOCATION_FAILURE_TTL
  );

  return $memo[$publicIp] = $code;
}

/**
 * Country code for the current request: Cloudflare header first, then the IP
 * lookup fallback.
 */
function ip_location_country_code_for_request(?string $ip): ?string {
  return ip_location_from_cloudflare_header() ?? ip_location_lookup_country($ip);
}

/** Localized region name (Italian by default) for a country code. */
function ip_location_display_name(?string $countryCode, string $locale = 'it'): string {
  if ($countryCode === null || $countryCode === '') return 'N/A';

  if (class_exists('Locale')) {
    $display = @Locale::getDisplayRegion('-' . $countryCode, $locale);
    if (is_string($display) && $display !== '') return $display;
  }

  return $countryCode;
}
