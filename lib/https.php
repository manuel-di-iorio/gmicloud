<?php
require_once(__DIR__ . '/request.php');

// Enforce HTTPS by redirecting if necessary
if ($config["httpsRedirect"] === "true") {
  if (!request_is_https()) {
    $host = $_SERVER["HTTP_HOST"] ?? "";
    header("Location: https://" . $host . ($_SERVER["REQUEST_URI"] ?? "/"));
    exit;
  }
}
