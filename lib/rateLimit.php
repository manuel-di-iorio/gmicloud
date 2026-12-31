<?php
require_once(__DIR__ . '/request.php');

/**
 * Check rate limit using a sliding window in MySQL.
 *
 * Limits are per identifier (IP) per endpoint.
 *
 * @param string $endpoint  Endpoint name (e.g. 'add_score', 'get_scores')
 * @param int    $maxRequests  Max requests allowed in the window
 * @param int    $windowSeconds  Time window in seconds
 * @param string|null $identifier  Optional limiter key; defaults to the client IP.
 *                                 Token limiters pass 'token:<id>' (never the raw token).
 *
 * Sends 429 + JSON error if exceeded.
 */
function check_rate_limit(string $endpoint, int $maxRequests = 10, int $windowSeconds = 60, ?string $identifier = null): void {
  global $db;
  $table = 'api_rate_limits';
  if ($identifier === null || $identifier === '') {
    $identifier = request_client_ip();
  }

  // Record this request first
  exec_query(
    "INSERT INTO $table (identifier, endpoint, requested_at) VALUES (?, ?, NOW())",
    ["ss", $identifier, $endpoint]
  );
  $insertedId = (isset($db) && isset($db->insert_id)) ? (int)$db->insert_id : 0;

  // Count requests in the current window using the database clock so the
  // window stays correct even when PHP and MySQL timezones differ.
  $countResult = exec_query(
    "SELECT COUNT(*) AS cnt FROM $table WHERE identifier = ? AND endpoint = ? AND requested_at >= DATE_SUB(NOW(), INTERVAL ? SECOND)",
    ["ssi", $identifier, $endpoint, $windowSeconds]
  );
  $row = $countResult->fetch_assoc();
  $count = $row ? (int)$row['cnt'] : 0;

  // If exceeded, remove the record we just inserted and reject
  if ($count > $maxRequests) {
    if ($insertedId > 0) {
      exec_query("DELETE FROM $table WHERE id = ?", ["i", $insertedId]);
    } else {
      exec_query(
        "DELETE FROM $table WHERE identifier = ? AND endpoint = ? ORDER BY id DESC LIMIT 1",
        ["ss", $identifier, $endpoint]
      );
    }
    $retryAfter = $windowSeconds;
    header('X-RateLimit-Limit: ' . $maxRequests);
    header('X-RateLimit-Remaining: 0');
    header('X-RateLimit-Reset: ' . (time() + $retryAfter));
    header('Retry-After: ' . $retryAfter);
    api_reply_error('Rate limit exceeded. Try again in ' . $retryAfter . ' seconds.', 'RateLimitExceeded', 429);
  }

  // Opportunistic cleanup of old rows (no cron needed)
  if (mt_rand(1, 20) === 1) {
    try {
      exec_query("DELETE FROM $table WHERE requested_at < DATE_SUB(NOW(), INTERVAL 1 DAY)");
    } catch (Throwable $e) {
      // Cleanup must never break the request.
    }
  }

  // Send rate limit headers
  header('X-RateLimit-Limit: ' . $maxRequests);
  header('X-RateLimit-Remaining: ' . ($maxRequests - $count));
  header('X-RateLimit-Reset: ' . (time() + $windowSeconds));
}
