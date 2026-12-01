<?php
return [
  'description' => 'Create support chat conversations and messages tables',
  'sql' => [
    "CREATE TABLE IF NOT EXISTS support_conversations (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      token VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
      user_id INT NULL,
      guest_name VARCHAR(64) NULL,
      status ENUM('open','pending','closed') NOT NULL DEFAULT 'open',
      last_message_at DATETIME NULL,
      user_unread_count INT UNSIGNED NOT NULL DEFAULT 0,
      admin_unread_count INT UNSIGNED NOT NULL DEFAULT 0,
      notified_at DATETIME NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      UNIQUE KEY support_conversations_token_uniq (token),
      KEY support_conversations_user_index (user_id),
      KEY support_conversations_status_last_index (status, last_message_at),
      CONSTRAINT fk_support_conversations_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS support_messages (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      conversation_id BIGINT UNSIGNED NOT NULL,
      sender ENUM('user','admin','system') NOT NULL,
      user_id INT NULL,
      body TEXT NOT NULL,
      meta TEXT NULL,
      read_at DATETIME NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      KEY support_messages_conversation_index (conversation_id, id),
      KEY support_messages_created_index (created_at),
      CONSTRAINT fk_support_messages_conversation FOREIGN KEY (conversation_id) REFERENCES support_conversations(id) ON DELETE CASCADE,
      CONSTRAINT fk_support_messages_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
  ],
];
