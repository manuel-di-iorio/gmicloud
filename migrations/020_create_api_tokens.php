<?php
// Create api_tokens (hashed personal access tokens with scopes) and
// api_audit_log (audit trail for token-driven write operations).
//
// users.id is INT in the current schema (migration 018 did not convert it), and
// MySQL/MariaDB requires a foreign key column to have the exact same type as
// the referenced column. Inspect users.id and use the matching type so the FK
// ON DELETE CASCADE is always created (BIGINT UNSIGNED on installs where
// users.id was converted, INT elsewhere).
$userColumnType = 'INT NOT NULL';
$gmiMigrationDb = $GLOBALS['db'] ?? null;
if ($gmiMigrationDb instanceof mysqli) {
  try {
    $gmiColResult = $gmiMigrationDb->query(
      "SELECT COLUMN_TYPE FROM information_schema.COLUMNS
       WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'id'"
    );
    if ($gmiColResult && ($gmiCol = $gmiColResult->fetch_assoc())) {
      $gmiType = strtolower((string)$gmiCol['COLUMN_TYPE']);
      if (str_starts_with($gmiType, 'bigint')) {
        $userColumnType = 'BIGINT UNSIGNED NOT NULL';
      } elseif (str_starts_with($gmiType, 'int')) {
        $userColumnType = (str_contains($gmiType, 'unsigned') ? 'INT UNSIGNED' : 'INT') . ' NOT NULL';
      } elseif (str_starts_with($gmiType, 'smallint')) {
        $userColumnType = (str_contains($gmiType, 'unsigned') ? 'SMALLINT UNSIGNED' : 'SMALLINT') . ' NOT NULL';
      } elseif (str_starts_with($gmiType, 'mediumint')) {
        $userColumnType = (str_contains($gmiType, 'unsigned') ? 'MEDIUMINT UNSIGNED' : 'MEDIUMINT') . ' NOT NULL';
      }
    }
  } catch (Throwable $e) {
    // Fall back to INT NOT NULL (the type used by user_login_sessions).
  }
}
$userColumnTypeNullable = str_replace('NOT NULL', 'NULL', $userColumnType);

return [
  'description' => 'Create api_tokens table (hashed account API tokens with scopes, expiry and revocation) and api_audit_log table',
  'sql' => [
    "CREATE TABLE IF NOT EXISTS api_tokens (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      user_id $userColumnType,
      name VARCHAR(100) NOT NULL,
      token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
      token_prefix VARCHAR(16) NOT NULL,
      scopes TEXT NOT NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      last_used_at DATETIME NULL,
      last_used_ip VARCHAR(45) NULL,
      expires_at DATETIME NULL,
      revoked_at DATETIME NULL,
      UNIQUE KEY api_tokens_token_hash_uniq (token_hash),
      KEY api_tokens_user_id_revoked_at_index (user_id, revoked_at),
      KEY api_tokens_user_id_created_at_index (user_id, created_at),
      CONSTRAINT fk_api_tokens_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS api_audit_log (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      user_id $userColumnTypeNullable,
      token_id BIGINT UNSIGNED NULL,
      action VARCHAR(64) NOT NULL,
      resource_type VARCHAR(32) NOT NULL,
      resource_id VARCHAR(64) NULL,
      details TEXT NULL,
      ip VARCHAR(45) NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      KEY api_audit_log_user_id_created_at_index (user_id, created_at),
      KEY api_audit_log_action_created_at_index (action, created_at),
      CONSTRAINT fk_api_audit_log_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
      CONSTRAINT fk_api_audit_log_token FOREIGN KEY (token_id) REFERENCES api_tokens(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
  ],
];
