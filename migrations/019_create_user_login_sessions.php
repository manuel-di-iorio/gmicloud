<?php
return [
  'description' => 'Create user_login_sessions table to track website logins (IP, location, user agent) and allow revoking individual sessions',
  'sql' => [
    "CREATE TABLE IF NOT EXISTS user_login_sessions (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      user_id INT NOT NULL,
      token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
      ip VARCHAR(45) NULL,
      country_code VARCHAR(8) NULL,
      location VARCHAR(100) NULL,
      user_agent VARCHAR(255) NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      last_activity_at DATETIME NULL,
      revoked_at DATETIME NULL,
      UNIQUE KEY user_login_sessions_token_hash_uniq (token_hash),
      KEY user_login_sessions_user_id_created_at_index (user_id, created_at),
      KEY user_login_sessions_user_id_revoked_at_index (user_id, revoked_at),
      CONSTRAINT fk_user_login_sessions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
  ],
];
