<?php

/**
 * IP -> location resolution used for recent logins and score submissions.
 *
 * When the request goes through Cloudflare we trust CF-IPCountry (and CF-IPCity
 * when the "Add visitor location headers" transform is enabled). Otherwise
 * (direct origin requests, local development, stripped headers) we fall back to
 * an external lookup, cached on disk to avoid a request per hit.
 */

const IP_LOCATION_CACHE_VERSION = 2;
const IP_LOCATION_CACHE_TTL = 2592000; // 30 days
const IP_LOCATION_FAILURE_TTL = 300;   // 5 minutes
const IP_LOCATION_LOOKUP_URL = 'https://ipwho.is/';
const IP_LOCATION_REVERSE_URL = 'https://api.bigdatacloud.net/data/reverse-geocode-client';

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

/** City from Cloudflare's CF-IPCity header (visitor location headers transform). */
function ip_location_city_from_cloudflare_header(): ?string {
  $city = $_SERVER["HTTP_CF_IPCITY"] ?? null;
  if (!is_string($city)) return null;

  $city = trim(preg_replace('/\s+/', ' ', $city) ?? '');
  if ($city === '') return null;
  return function_exists('mb_substr') ? mb_substr($city, 0, 100) : substr($city, 0, 100);
}

function ip_location_cache_dir(): string {
  return dirname(__DIR__) . '/cache/ip-geo';
}

function ip_location_cache_file(string $ip): string {
  return ip_location_cache_dir() . '/' . hash('sha256', $ip) . '.json';
}

function ip_location_city_cache_file(string $ip, string $locale): string {
  return ip_location_cache_dir() . '/' . hash('sha256', $ip . '|' . $locale) . '-city.json';
}

/** @return array<string, mixed>|null decoded payload or null on miss/expired */
function ip_location_cache_read_payload(string $file): ?array {
  if (!is_file($file)) return null;

  $raw = @file_get_contents($file);
  if (!is_string($raw) || $raw === '') return null;

  $data = json_decode($raw, true);
  if (!is_array($data) || !isset($data['expires_at']) || (int)$data['expires_at'] < time()) {
    return null;
  }
  return $data;
}

function ip_location_cache_write_payload(string $file, array $payload, int $ttl): void {
  $dir = ip_location_cache_dir();
  if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
    return;
  }

  $payload['expires_at'] = time() + $ttl;
  $json = json_encode($payload);
  if ($json === false) return;

  @file_put_contents($file, $json, LOCK_EX);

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

/** @return array{details: ?array}|null null on cache miss, details null for cached failures */
function ip_location_details_cache_read(string $ip): ?array {
  $data = ip_location_cache_read_payload(ip_location_cache_file($ip));
  if ($data === null || ($data['version'] ?? null) !== IP_LOCATION_CACHE_VERSION) {
    return null;
  }
  if (!array_key_exists('details', $data)) return null;

  $details = $data['details'];
  if ($details === null) return ['details' => null];
  if (!is_array($details)) return null;

  $code = $details['country_code'] ?? null;
  if (!is_string($code) || !preg_match('/^[A-Z]{2}$/', $code)) return null;

  return ['details' => [
    'country_code' => $code,
    'city' => isset($details['city']) && is_string($details['city']) ? $details['city'] : null,
    'latitude' => isset($details['latitude']) && is_numeric($details['latitude']) ? (float)$details['latitude'] : null,
    'longitude' => isset($details['longitude']) && is_numeric($details['longitude']) ? (float)$details['longitude'] : null,
  ]];
}

function ip_location_details_cache_write(string $ip, ?array $details, int $ttl): void {
  ip_location_cache_write_payload(
    ip_location_cache_file($ip),
    ['version' => IP_LOCATION_CACHE_VERSION, 'details' => $details],
    $ttl
  );
}

/** @return array{city: ?string}|null null on cache miss, city null for cached failures */
function ip_location_city_cache_read(string $ip, string $locale): ?array {
  $data = ip_location_cache_read_payload(ip_location_city_cache_file($ip, $locale));
  if ($data === null || !array_key_exists('city', $data)) return null;

  $city = $data['city'];
  if ($city !== null && !is_string($city)) return null;
  return ['city' => $city];
}

function ip_location_city_cache_write(string $ip, string $locale, ?string $city, int $ttl): void {
  ip_location_cache_write_payload(
    ip_location_city_cache_file($ip, $locale),
    ['city' => $city],
    $ttl
  );
}

function ip_location_http_get(string $url, int $timeout = 2): ?string {
  if (function_exists('curl_init')) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_CONNECTTIMEOUT => $timeout,
      CURLOPT_TIMEOUT => $timeout,
      CURLOPT_FOLLOWLOCATION => true,
      CURLOPT_MAXREDIRS => 2,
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
      'follow_location' => 1,
      'max_redirects' => 2,
    ],
  ]);
  $response = @file_get_contents($url, false, $ctx);
  return is_string($response) ? $response : null;
}

/** @return array{country_code: string, city: ?string, latitude: ?float, longitude: ?float}|null */
function ip_location_fetch_details(string $ip): ?array {
  $url = IP_LOCATION_LOOKUP_URL . rawurlencode($ip) . '?fields=success,country_code,city,latitude,longitude';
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

  $city = isset($data['city']) && is_string($data['city']) ? trim($data['city']) : '';
  $latitude = isset($data['latitude']) && is_numeric($data['latitude']) ? (float)$data['latitude'] : null;
  $longitude = isset($data['longitude']) && is_numeric($data['longitude']) ? (float)$data['longitude'] : null;

  return [
    'country_code' => $code,
    'city' => $city !== '' ? $city : null,
    'latitude' => $latitude,
    'longitude' => $longitude,
  ];
}

function ip_location_reverse_geocode_city(float $latitude, float $longitude, string $locale = 'it'): ?string {
  $url = IP_LOCATION_REVERSE_URL . '?' . http_build_query([
    'latitude' => $latitude,
    'longitude' => $longitude,
    'localityLanguage' => $locale,
  ]);
  $body = ip_location_http_get($url, 2);
  if ($body === null) return null;

  $data = json_decode($body, true);
  if (!is_array($data)) return null;

  foreach (['city', 'locality'] as $field) {
    if (isset($data[$field]) && is_string($data[$field]) && trim($data[$field]) !== '') {
      return trim($data[$field]);
    }
  }
  return null;
}

/**
 * Resolve country/city details for an IP (disk cached, ipwho.is lookup).
 * Returns null when location data cannot be determined.
 */
function ip_location_lookup_details(?string $ip): ?array {
  static $memo = [];

  $publicIp = ip_location_public_ip($ip);
  if ($publicIp === null) return null;
  if (array_key_exists($publicIp, $memo)) return $memo[$publicIp];

  $cached = ip_location_details_cache_read($publicIp);
  if ($cached !== null) {
    return $memo[$publicIp] = $cached['details'];
  }

  $details = ip_location_fetch_details($publicIp);
  ip_location_details_cache_write(
    $publicIp,
    $details,
    $details !== null ? IP_LOCATION_CACHE_TTL : IP_LOCATION_FAILURE_TTL
  );

  return $memo[$publicIp] = $details;
}

/**
 * Localized city name for the IP (Italian by default), using the coordinates
 * from the IP lookup and a reverse geocode. Falls back to the raw city name.
 */
function ip_location_localized_city(?string $ip, array $details, string $locale = 'it'): ?string {
  static $memo = [];

  $fallback = isset($details['city']) && is_string($details['city']) && $details['city'] !== ''
    ? $details['city']
    : null;

  $publicIp = ip_location_public_ip($ip);
  if ($publicIp === null) return $fallback;

  $memoKey = $publicIp . '|' . $locale;
  if (array_key_exists($memoKey, $memo)) return $memo[$memoKey];

  $cached = ip_location_city_cache_read($publicIp, $locale);
  if ($cached !== null) {
    return $memo[$memoKey] = $cached['city'] ?? $fallback;
  }

  $latitude = $details['latitude'] ?? null;
  $longitude = $details['longitude'] ?? null;
  $city = null;
  if (is_float($latitude) && is_float($longitude)) {
    $city = ip_location_reverse_geocode_city($latitude, $longitude, $locale);
  }
  if ($city === null || $city === '') $city = $fallback;

  ip_location_city_cache_write(
    $publicIp,
    $locale,
    $city,
    $city !== null ? IP_LOCATION_CACHE_TTL : IP_LOCATION_FAILURE_TTL
  );

  return $memo[$memoKey] = $city;
}

/**
 * Resolve the ISO country code of an IP, using a disk cache and falling back
 * to the external lookup service. Returns null when it cannot be determined.
 */
function ip_location_lookup_country(?string $ip): ?string {
  $details = ip_location_lookup_details($ip);
  return $details !== null ? ($details['country_code'] ?? null) : null;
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

/**
 * Location for a login session: {country_code, location} where location is
 * "City, Country" (e.g. "Milano, Italia") when the city is available.
 */
function ip_location_request_location(?string $ip, string $locale = 'it'): array {
  $headerCode = ip_location_from_cloudflare_header();
  $headerCity = ip_location_city_from_cloudflare_header();

  if ($headerCode !== null && $headerCity !== null) {
    return [
      'country_code' => $headerCode,
      'location' => $headerCity . ', ' . ip_location_display_name($headerCode, $locale),
    ];
  }

  $details = ip_location_lookup_details($ip);
  $countryCode = $headerCode ?? ($details['country_code'] ?? null);

  $city = $headerCity;
  if ($city === null && is_array($details)) {
    $city = ip_location_localized_city($ip, $details, $locale);
  }

  $countryName = ip_location_display_name($countryCode, $locale);
  if ($city !== null && $city !== '') {
    return [
      'country_code' => $countryCode,
      'location' => $city . ', ' . $countryName,
    ];
  }

  return [
    'country_code' => $countryCode,
    'location' => $countryName,
  ];
}
