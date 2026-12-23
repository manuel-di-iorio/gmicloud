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
   * The table is created by migration 019. Until it has been applied the
   * website must keep working (and the admin migration page must be reachable),
   * so every method degrades to a no-op when MySQL reports ER_NO_SUCH_TABLE.
   */
  private static function isMissingTable(Throwable $e): bool {
    if ($e instanceof mysqli_sql_exception && (int)$e->getCode() === 1146) {
      return true;
    }
    $message = $e->getMessage();
    return stripos($message, "doesn't exist") !== false && stripos($message, "user_login_sessions") !== false;
  }

  /**
   * Whether the sessions table exists. Called before rejecting a cookie that
   * carries a session token, so a not-yet-migrated database never locks users
   * out (or returns a 500 on the admin migration page).
   */
  public static function tableAvailable(): bool {
    global $dbTableUserLoginSessions, $db;

    try {
      $result = $db->query("SELECT 1 FROM $dbTableUserLoginSessions LIMIT 1");
      if ($result instanceof mysqli_result) $result->free();
      return true;
    } catch (Throwable $e) {
      if (self::isMissingTable($e)) return false;
      throw $e;
    }
  }

  /**
   * Record a new website login session and return its id (0 when the table
   * does not exist yet).
   */
  public static function create(int $userId, string $tokenHash, ?string $ip, ?string $countryCode, ?string $location, ?string $userAgent): int {
    global $dbTableUserLoginSessions, $db;

    $sql = "INSERT INTO $dbTableUserLoginSessions
            (user_id, token_hash, ip, country_code, location, user_agent, last_activity_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW())";
    try {
      $stmt = $db->prepare($sql);
      $stmt->bind_param("isssss", $userId, $tokenHash, $ip, $countryCode, $location, $userAgent);
      $stmt->execute();
      $id = (int)$db->insert_id;
      $stmt->close();
      return $id;
    } catch (Throwable $e) {
      if (self::isMissingTable($e)) return 0;
      throw $e;
    }
  }

  /**
   * Find an active (not revoked) session by token hash for a user.
   */
  public static function findActiveByTokenHash(string $tokenHash, int $userId): ?array {
    global $dbTableUserLoginSessions, $db;

    $sql = "SELECT id, user_id, created_at, last_activity_at
            FROM $dbTableUserLoginSessions
            WHERE token_hash = ? AND user_id = ? AND revoked_at IS NULL
            LIMIT 1";
    try {
      $stmt = $db->prepare($sql);
      $stmt->bind_param("si", $tokenHash, $userId);
      $stmt->execute();
      $result = $stmt->get_result();
      $row = $result->num_rows ? $result->fetch_assoc() : null;
      $stmt->close();
      return $row ?: null;
    } catch (Throwable $e) {
      if (self::isMissingTable($e)) return null;
      throw $e;
    }
  }

  /**
   * Find a session owned by the user (including revoked ones).
   */
  public static function findByIdForUser(int $sessionId, int $userId): ?array {
    global $dbTableUserLoginSessions, $db;

    $sql = "SELECT id, user_id, token_hash, revoked_at
            FROM $dbTableUserLoginSessions
            WHERE id = ? AND user_id = ?
            LIMIT 1";
    try {
      $stmt = $db->prepare($sql);
      $stmt->bind_param("ii", $sessionId, $userId);
      $stmt->execute();
      $result = $stmt->get_result();
      $row = $result->num_rows ? $result->fetch_assoc() : null;
      $stmt->close();
      return $row ?: null;
    } catch (Throwable $e) {
      if (self::isMissingTable($e)) return null;
      throw $e;
    }
  }

  /**
   * Update last activity at most once per minute to keep writes low.
   */
  public static function touch(int $sessionId): void {
    global $dbTableUserLoginSessions, $db;

    $sql = "UPDATE $dbTableUserLoginSessions
            SET last_activity_at = NOW()
            WHERE id = ?
              AND (last_activity_at IS NULL OR last_activity_at < DATE_SUB(NOW(), INTERVAL 60 SECOND))";
    try {
      $stmt = $db->prepare($sql);
      $stmt->bind_param("i", $sessionId);
      $stmt->execute();
      $stmt->close();
    } catch (Throwable $e) {
      if (!self::isMissingTable($e)) throw $e;
    }
  }

  /**
   * Recent login sessions of a user, newest first.
   */
  public static function listByUser(int $userId, int $limit = 30): array {
    global $dbTableUserLoginSessions, $db;

    $limit = max(1, min(100, $limit));
    $sql = "SELECT id, user_id, token_hash, ip, country_code, location, user_agent,
                   created_at, last_activity_at, revoked_at
            FROM $dbTableUserLoginSessions
            WHERE user_id = ?
            ORDER BY created_at DESC, id DESC
            LIMIT $limit";
    try {
      $stmt = $db->prepare($sql);
      $stmt->bind_param("i", $userId);
      $stmt->execute();
      $result = $stmt->get_result();
      $rows = [];
      while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
      }
      $stmt->close();
      return $rows;
    } catch (Throwable $e) {
      if (self::isMissingTable($e)) return [];
      throw $e;
    }
  }

  /**
   * Revoke a single active session owned by the user.
   */
  public static function revoke(int $sessionId, int $userId): bool {
    global $dbTableUserLoginSessions, $db;

    $sql = "UPDATE $dbTableUserLoginSessions
            SET revoked_at = NOW()
            WHERE id = ? AND user_id = ? AND revoked_at IS NULL";
    try {
      $stmt = $db->prepare($sql);
      $stmt->bind_param("ii", $sessionId, $userId);
      $stmt->execute();
      $changed = $stmt->affected_rows > 0;
      $stmt->close();
      return $changed;
    } catch (Throwable $e) {
      if (self::isMissingTable($e)) return false;
      throw $e;
    }
  }

  /**
   * Revoke a session identified by its token hash (used by logout).
   */
  public static function revokeByTokenHash(string $tokenHash, int $userId): void {
    global $dbTableUserLoginSessions, $db;

    $sql = "UPDATE $dbTableUserLoginSessions
            SET revoked_at = NOW()
            WHERE token_hash = ? AND user_id = ? AND revoked_at IS NULL";
    try {
      $stmt = $db->prepare($sql);
      $stmt->bind_param("si", $tokenHash, $userId);
      $stmt->execute();
      $stmt->close();
    } catch (Throwable $e) {
      if (!self::isMissingTable($e)) throw $e;
    }
  }
}
