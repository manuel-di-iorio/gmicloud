<?php
require_once(__DIR__ . '/request.php');

/**
 * Exit with a JSON API error.
 * The error code/message is stored for the request logger (lib/requestLog.php);
 * the row is written once in the shutdown handler.
 */
function api_reply_error(string $message, string $code, int $status) {
  if (function_exists('request_log_set_error')) {
    request_log_set_error($code, $message);
  } else {
    $GLOBALS['gmi_request_error'] = [
      'code' => $code,
      'message' => $message,
    ];
  }

  http_response_code($status);
  header('Content-Type: application/json');

  exit(json_encode([
    "message" => $message,
    "code" => $code,
    "status" => $status,
  ]));
}
