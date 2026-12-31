<?php
// Renames api_errors to api_calls and extends it to log every API call
// (site API, SDK and player-auth). Existing rows are backfilled: path keeps
// the old endpoint value, channel is sdk for /api/v1/* and site_api otherwise.
return [
  'description' => 'Rename api_errors to api_calls and add fields/indexes for full API call logging',
  'sql' => [
    "RENAME TABLE api_errors TO api_calls",
    "ALTER TABLE api_calls
      CHANGE COLUMN endpoint path VARCHAR(255) NOT NULL,
      ADD COLUMN channel VARCHAR(16) NULL AFTER id,
      ADD COLUMN route_name VARCHAR(120) NULL AFTER path,
      ADD COLUMN duration_ms INT UNSIGNED NULL AFTER status,
      ADD COLUMN user_id BIGINT UNSIGNED NULL AFTER message,
      ADD COLUMN token_id BIGINT UNSIGNED NULL AFTER user_id,
      ADD COLUMN country_code VARCHAR(2) NULL AFTER ip,
      ADD COLUMN user_agent VARCHAR(255) NULL AFTER country_code,
      ADD COLUMN referer VARCHAR(512) NULL AFTER user_agent,
      MODIFY COLUMN error_code VARCHAR(64) NULL,
      MODIFY COLUMN message VARCHAR(512) NULL",
    "UPDATE api_calls
      SET channel = CASE WHEN path LIKE '/api/v1/%' THEN 'sdk' ELSE 'site_api' END
      WHERE channel IS NULL",
    "ALTER TABLE api_calls MODIFY COLUMN channel VARCHAR(16) NOT NULL",
    "ALTER TABLE api_calls
      MODIFY COLUMN channel VARCHAR(16) NOT NULL AFTER id,
      MODIFY COLUMN method VARCHAR(10) NOT NULL AFTER channel,
      MODIFY COLUMN path VARCHAR(255) NOT NULL AFTER method,
      MODIFY COLUMN route_name VARCHAR(120) NULL AFTER path,
      MODIFY COLUMN status INT NOT NULL AFTER route_name,
      MODIFY COLUMN duration_ms INT UNSIGNED NULL AFTER status,
      MODIFY COLUMN error_code VARCHAR(64) NULL AFTER duration_ms,
      MODIFY COLUMN message VARCHAR(512) NULL AFTER error_code,
      MODIFY COLUMN user_id BIGINT UNSIGNED NULL AFTER message,
      MODIFY COLUMN token_id BIGINT UNSIGNED NULL AFTER user_id,
      MODIFY COLUMN game_id INT NULL AFTER token_id,
      MODIFY COLUMN ip VARCHAR(45) NULL AFTER game_id,
      MODIFY COLUMN country_code VARCHAR(2) NULL AFTER ip,
      MODIFY COLUMN user_agent VARCHAR(255) NULL AFTER country_code,
      MODIFY COLUMN referer VARCHAR(512) NULL AFTER user_agent,
      MODIFY COLUMN request_data TEXT NULL AFTER referer,
      MODIFY COLUMN created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) AFTER request_data",
    "ALTER TABLE api_calls
      DROP INDEX idx_error_code,
      ADD INDEX idx_status (status),
      ADD INDEX idx_channel_created (channel, created_at),
      ADD INDEX idx_user_created (user_id, created_at),
      ADD INDEX idx_token_id (token_id),
      ADD INDEX idx_path (path),
      ADD INDEX idx_ip (ip)",
  ],
];
