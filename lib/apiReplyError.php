<?php

/**
 * Exit with a JSON API error
 */
function api_reply_error(string $message, string $code, int $status) {
  global $db;

  // Log only server-side/internal errors on API v1 endpoints (skip during test runs).
  // Client-side mistakes (validation, wrong method, not found, auth) are the dev's fault and are not stored.
  // MaintenanceMode is expected and repeated while the portal is closed: do not flood api_errors.
  $skipCodes = ["ValidationError", "MethodNotAllowed", "NotFoundError", "AuthorizationError", "AuthenticationRequired", "InvalidToken", "InsufficientScope", "RateLimitExceeded", "MaintenanceMode"];
  if (!in_array($code, $skipCodes, true) && isset($db) && empty($_SERVER["HTTP_X_TEST_RUN"])) {
    $uri = $_SERVER["REQUEST_URI"] ?? "";
    $uriPath = $GLOBALS["gmi_api_path"] ?? parse_url($uri, PHP_URL_PATH);
    if (is_string($uriPath) && strpos($uriPath, "/api/") === 0) {
      $method = $_SERVER["REQUEST_METHOD"] ?? "N/A";
      $ip = $_SERVER["HTTP_CF_CONNECTING_IP"] ?? $_SERVER["REMOTE_ADDR"] ?? "N/A";
      $gameId = isset($_POST["game"]) ? (int)$_POST["game"] : (isset($_GET["game"]) ? (int)$_GET["game"] : null);

      $requestData = null;
      if ($method === "POST") {
        $sanitized = $_POST;
        unset($sanitized["hash"], $sanitized["token"], $sanitized["client_secret"], $sanitized["access_token"], $sanitized["refresh_token"], $sanitized["api_token"], $sanitized["authorization"]);
        $requestData = json_encode($sanitized);
      } elseif ($method === "GET") {
        $sanitized = $_GET;
        unset($sanitized["hash"], $sanitized["token"], $sanitized["access_token"], $sanitized["api_token"], $sanitized["authorization"]);
        $requestData = json_encode($sanitized);
      }
      // The Authorization header is never read or stored: API tokens stay out of logs.

      $stmt = $db->prepare("INSERT INTO api_errors (error_code, message, status, endpoint, method, ip, game_id, request_data) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
      if ($stmt) {
        $stmt->bind_param("ssisssis", $code, $message, $status, $uriPath, $method, $ip, $gameId, $requestData);
        $stmt->execute();
        $stmt->close();
      }
    }
  }

  http_response_code($status);
  header('Content-Type: application/json');

  exit(json_encode([
    "message" => $message,
    "code" => $code,
    "status" => $status,
  ]));
}
