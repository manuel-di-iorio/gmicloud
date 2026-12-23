<?php

class ApiToken {
  public static array $schema = [
    'table'      => 'api_tokens',
    'primaryKey' => 'id',
    'timestamps' => false,
    'columns'    => [
      'id'            => ['type' => 'bigint',  'auto' => true],
      'user_id'       => ['type' => 'int'],
      'name'          => ['type' => 'string'],
      'token_hash'    => ['type' => 'string',  'unique' => true],
      'token_prefix'  => ['type' => 'string'],
      'scopes'        => ['type' => 'text'],
      'created_at'    => ['type' => 'datetime'],
      'last_used_at'  => ['type' => 'datetime', 'nullable' => true],
      'last_used_ip'  => ['type' => 'string',   'nullable' => true],
      'expires_at'    => ['type' => 'datetime', 'nullable' => true],
      'revoked_at'    => ['type' => 'datetime', 'nullable' => true],
    ],
    'indexes'    => [
      ['columns' => ['token_hash'], 'unique' => true],
      ['columns' => ['user_id', 'revoked_at']],
      ['columns' => ['user_id', 'created_at']],
    ],
    'foreignKeys' => [
      ['columns' => ['user_id'], 'references' => ['users', 'id']],
    ],
  ];

  public static array $auditSchema = [
    'table'      => 'api_audit_log',
    'primaryKey' => 'id',
    'timestamps' => false,
    'columns'    => [
      'id'            => ['type' => 'bigint',  'auto' => true],
      'user_id'       => ['type' => 'int',     'nullable' => true],
      'token_id'      => ['type' => 'bigint',  'nullable' => true],
      'action'        => ['type' => 'string'],
      'resource_type' => ['type' => 'string'],
      'resource_id'   => ['type' => 'string',  'nullable' => true],
      'details'       => ['type' => 'text',    'nullable' => true],
      'ip'            => ['type' => 'string',  'nullable' => true],
      'created_at'    => ['type' => 'datetime'],
    ],
    'indexes'    => [
      ['columns' => ['user_id', 'created_at']],
      ['columns' => ['action', 'created_at']],
    ],
    'foreignKeys' => [
      ['columns' => ['user_id'],  'references' => ['users', 'id']],
      ['columns' => ['token_id'], 'references' => ['api_tokens', 'id']],
    ],
  ];

  /** Insert a new token row and return its id. */
  public static function create(int $userId, string $name, string $tokenHash, string $tokenPrefix, array $scopes, ?string $expiresAt): int {
    global $dbTableApiTokens, $db;
    $scopesJson = json_encode(array_values($scopes), JSON_UNESCAPED_SLASHES);
    $sql = "INSERT INTO $dbTableApiTokens (user_id, name, token_hash, token_prefix, scopes, expires_at)
            VALUES (?, ?, ?, ?, ?, ?)";
    exec_query($sql, ["isssss", $userId, $name, $tokenHash, $tokenPrefix, $scopesJson, $expiresAt]);
    return (int)$db->insert_id;
  }

  /** Find a token row by its SHA-256 hash (any state). */
  public static function findByHash(string $tokenHash): ?array {
    global $dbTableApiTokens;
    $sql = "SELECT id, user_id, name, token_hash, token_prefix, scopes, created_at, last_used_at, last_used_ip, expires_at, revoked_at
            FROM $dbTableApiTokens WHERE token_hash = ? LIMIT 1";
    $result = exec_query($sql, ["s", $tokenHash]);
    return $result->num_rows ? $result->fetch_assoc() : null;
  }

  /** Find a token owned by a user (any state). */
  public static function findByIdForUser(int $tokenId, int $userId): ?array {
    global $dbTableApiTokens;
    $sql = "SELECT id, user_id, name, token_prefix, scopes, created_at, last_used_at, last_used_ip, expires_at, revoked_at
            FROM $dbTableApiTokens WHERE id = ? AND user_id = ? LIMIT 1";
    $result = exec_query($sql, ["ii", $tokenId, $userId]);
    return $result->num_rows ? $result->fetch_assoc() : null;
  }

  /** Active, non-expired tokens of a user for the Settings page. */
  public static function listActiveByUser(int $userId): array {
    global $dbTableApiTokens;
    $sql = "SELECT id, user_id, name, token_prefix, scopes, created_at, last_used_at, last_used_ip, expires_at, revoked_at
            FROM $dbTableApiTokens
            WHERE user_id = ? AND revoked_at IS NULL AND (expires_at IS NULL OR expires_at > NOW())
            ORDER BY created_at DESC, id DESC";
    $result = exec_query($sql, ["i", $userId]);
    $rows = [];
    while ($row = $result->fetch_assoc()) {
      $rows[] = $row;
    }
    return $rows;
  }

  /** Decode the JSON scopes column. */
  public static function decodeScopes(?string $json): array {
    $decoded = json_decode((string)$json, true);
    return is_array($decoded) ? array_values(array_filter($decoded, 'is_string')) : [];
  }

  /** Update last usage at most once per minute to keep writes low. */
  public static function touch(int $tokenId, ?string $ip): void {
    global $dbTableApiTokens;
    $sql = "UPDATE $dbTableApiTokens
            SET last_used_at = NOW(), last_used_ip = ?
            WHERE id = ?
              AND (last_used_at IS NULL OR last_used_at < DATE_SUB(NOW(), INTERVAL 60 SECOND))";
    exec_query($sql, ["si", $ip, $tokenId]);
  }

  /** Revoke a token owned by the user. Returns true when a row changed. */
  public static function revoke(int $tokenId, int $userId): bool {
    global $dbTableApiTokens, $db;
    $sql = "UPDATE $dbTableApiTokens SET revoked_at = NOW()
            WHERE id = ? AND user_id = ? AND revoked_at IS NULL";
    $stmt = $db->prepare($sql);
    $stmt->bind_param("ii", $tokenId, $userId);
    $stmt->execute();
    $changed = $stmt->affected_rows > 0;
    $stmt->close();
    return $changed;
  }

  /** Revoke a token by id without ownership check (used by token renewal). */
  public static function revokeById(int $tokenId): void {
    global $dbTableApiTokens;
    exec_query("UPDATE $dbTableApiTokens SET revoked_at = NOW() WHERE id = ? AND revoked_at IS NULL", ["i", $tokenId]);
  }

  /** Append an entry to the API audit log. Never throws into the caller. */
  public static function audit(?int $userId, ?int $tokenId, string $action, string $resourceType, ?string $resourceId, array $details = [], ?string $ip = null): void {
    global $dbTableApiAuditLog;
    try {
      $json = $details ? json_encode($details, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null;
      exec_query(
        "INSERT INTO $dbTableApiAuditLog (user_id, token_id, action, resource_type, resource_id, details, ip)
         VALUES (?, ?, ?, ?, ?, ?, ?)",
        ["iisssss", $userId, $tokenId, $action, $resourceType, $resourceId, $json, $ip]
      );
    } catch (Throwable $e) {
      // Audit logging must never break a completed operation.
    }
  }
}
