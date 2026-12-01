<?php

function httpPost($url, $body, $headers = []) {
  $ctx = stream_context_create([
    'http' => [
      'method' => 'POST',
      'header' => "Content-Type: application/x-www-form-urlencoded\r\n" . implode("\r\n", $headers),
      'content' => $body,
      'timeout' => 10,
    ],
  ]);
  return @file_get_contents($url, false, $ctx);
}

/**
 * POST a JSON body. Returns [ok, status, body] and never throws.
 */
function http_post_json($url, array $payload, array $headers = [], int $timeout = 5): array {
  $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  $allHeaders = array_merge(["Content-Type: application/json"], $headers);

  if (function_exists("curl_init")) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
      CURLOPT_POST => true,
      CURLOPT_POSTFIELDS => $body,
      CURLOPT_HTTPHEADER => $allHeaders,
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_CONNECTTIMEOUT => $timeout,
      CURLOPT_TIMEOUT => $timeout,
      CURLOPT_FOLLOWLOCATION => false,
    ]);
    $response = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
      return ["ok" => false, "status" => $status, "body" => $error];
    }
    return ["ok" => $status >= 200 && $status < 300, "status" => $status, "body" => (string)$response];
  }

  $ctx = stream_context_create([
    "http" => [
      "method" => "POST",
      "header" => implode("\r\n", $allHeaders),
      "content" => $body,
      "timeout" => $timeout,
      "ignore_errors" => true,
    ],
  ]);
  $response = @file_get_contents($url, false, $ctx);
  $status = 0;
  if (!empty($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
    $status = (int)$m[1];
  }

  return [
    "ok" => $response !== false && $status >= 200 && $status < 300,
    "status" => $status,
    "body" => $response === false ? "" : (string)$response,
  ];
}

function httpGet($url, $bearerToken = null, $headers = []) {
  $httpHeaders = "Content-Type: application/json\r\n";
  if ($bearerToken) {
    $httpHeaders .= "Authorization: Bearer $bearerToken\r\n";
  }
  foreach ($headers as $h) {
    $httpHeaders .= "$h\r\n";
  }
  $ctx = stream_context_create([
    'http' => [
      'method' => 'GET',
      'header' => $httpHeaders,
      'timeout' => 10,
    ],
  ]);
  return @file_get_contents($url, false, $ctx);
}
