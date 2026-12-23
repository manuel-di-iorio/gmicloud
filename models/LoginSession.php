<?php

class LoginSession {
  public static array $schema = [
    'table'      => 'user_login_sessions',
    'primaryKey' => 'id',
    'timestamps' => false,
    'columns'    => [
      'id'               => ['type' => 'bigint',   'auto' => true],
      'user_id'          => ['type' => 'int'],
      'token_hash'       => ['type' => 'string',   'unique' => true],
      'ip'               => ['type' => 'string',   'nullable' => true],
      'country_code'     => ['type' => 'string',   'nullable' => true],
      'location'         => ['type' => 'string',   'nullable' => true],
      'user_agent'       => ['type' => 'string',   'nullable' => true],
      'created_at'       => ['type' => 'datetime'],
      'last_activity_at' => ['type' => 'datetime', 'nullable' => true],
      'revoked_at'       => ['type' => 'datetime', 'nullable' => true],
    ],
    'indexes'    => [
      ['columns' => ['token_hash'], 'unique' => true],
      ['columns' => ['user_id', 'created_at']],
      ['columns' => ['user_id', 'revoked_at']],
    ],
    'foreignKeys' => [
      ['columns' => ['user_id'], 'references' => ['users', 'id']],
    ],
  ];

  /**
   * Record a new website login session and return its id.
   */
  public static function create(int $userId, string $tokenHash, ?string $ip, ?string $countryCode, ?string $location, ?string $userAgent): int {
    global $dbTableUserLoginSessions, $db;

    $sql = "INSERT INTO $dbTableUserLoginSessions
            (user_id, token_hash, ip, country_code, location, user_agent, last_activity_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW())";
    exec_query($sql, ["isssss", $userId, $tokenHash, $ip, $countryCode, $location, $userAgent]);
    return (int)$db->insert_id;
  }

  /**
   * Find an active (not revoked) session by token hash for a user.
   */
  public static function findActiveByTokenHash(string $tokenHash, int $userId): ?array {
    global $dbTableUserLoginSessions;

    $sql = "SELECT id, user_id, created_at, last_activity_at
            FROM $dbTableUserLoginSessions
            WHERE token_hash = ? AND user_id = ? AND revoked_at IS NULL
              AND created_at >= DATE_SUB(NOW(), INTERVAL 365 DAY)
              AND COALESCE(last_activity_at, created_at) >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            LIMIT 1";
    $result = exec_query($sql, ["si", $tokenHash, $userId]);
    return $result->num_rows ? $result->fetch_assoc() : null;
  }

  /**
   * Find a session owned by the user (including revoked ones).
   */
  public static function findByIdForUser(int $sessionId, int $userId): ?array {
    global $dbTableUserLoginSessions;

    $sql = "SELECT id, user_id, token_hash, revoked_at
            FROM $dbTableUserLoginSessions
            WHERE id = ? AND user_id = ?
            LIMIT 1";
    $result = exec_query($sql, ["ii", $sessionId, $userId]);
    return $result->num_rows ? $result->fetch_assoc() : null;
  }

  /**
   * Update last activity at most once per minute to keep writes low.
   */
  public static function touch(int $sessionId): void {
    global $dbTableUserLoginSessions;

    $sql = "UPDATE $dbTableUserLoginSessions
            SET last_activity_at = NOW()
            WHERE id = ?
              AND (last_activity_at IS NULL OR last_activity_at < DATE_SUB(NOW(), INTERVAL 60 SECOND))";
    exec_query($sql, ["i", $sessionId]);
  }

  /**
   * Number of active login sessions of a user.
   */
  public static function countByUser(int $userId): int {
    global $dbTableUserLoginSessions;

    $sql = "SELECT COUNT(*) AS total
            FROM $dbTableUserLoginSessions
            WHERE user_id = ? AND revoked_at IS NULL
              AND created_at >= DATE_SUB(NOW(), INTERVAL 365 DAY)
              AND COALESCE(last_activity_at, created_at) >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
    $result = exec_query($sql, ["i", $userId]);
    $row = $result ? $result->fetch_assoc() : null;
    return $row ? (int)$row["total"] : 0;
  }

  /**
   * Recent login sessions of a user, newest first.
   */
  public static function listByUser(int $userId, int $limit = 30, int $offset = 0): array {
    global $dbTableUserLoginSessions;

    $limit = max(1, min(100, $limit));
    $offset = max(0, $offset);
    $sql = "SELECT id, user_id, token_hash, ip, country_code, location, user_agent,
                   created_at, last_activity_at, revoked_at
            FROM $dbTableUserLoginSessions
            WHERE user_id = ? AND revoked_at IS NULL
              AND created_at >= DATE_SUB(NOW(), INTERVAL 365 DAY)
              AND COALESCE(last_activity_at, created_at) >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            ORDER BY created_at DESC, id DESC
            LIMIT $limit OFFSET $offset";
    $result = exec_query($sql, ["i", $userId]);

    $rows = [];
    while ($row = $result->fetch_assoc()) {
      $rows[] = $row;
    }
    return $rows;
  }

  /**
   * Revoke a single active session owned by the user.
   */
  public static function revoke(int $sessionId, int $userId): bool {
    global $dbTableUserLoginSessions, $db;

    $sql = "UPDATE $dbTableUserLoginSessions
            SET revoked_at = NOW()
            WHERE id = ? AND user_id = ? AND revoked_at IS NULL";
    $stmt = $db->prepare($sql);
    $stmt->bind_param("ii", $sessionId, $userId);
    $stmt->execute();
    $changed = $stmt->affected_rows > 0;
    $stmt->close();
    return $changed;
  }

  /**
   * Revoke a session identified by its token hash (used by logout).
   */
  public static function revokeByTokenHash(string $tokenHash, int $userId): void {
    global $dbTableUserLoginSessions;

    $sql = "UPDATE $dbTableUserLoginSessions
            SET revoked_at = NOW()
            WHERE token_hash = ? AND user_id = ? AND revoked_at IS NULL";
    exec_query($sql, ["si", $tokenHash, $userId]);
  }
}
