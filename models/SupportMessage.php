<?php

class SupportMessage {
  public static array $schema = [
    'table'      => 'support_messages',
    'primaryKey' => 'id',
    'timestamps' => false,
    'columns'    => [
      'id'                  => ['type' => 'bigint', 'auto' => true],
      'conversation_id'     => ['type' => 'bigint'],
      'sender'              => ['type' => 'string'],
      'user_id'             => ['type' => 'int', 'nullable' => true],
      'body'                => ['type' => 'text'],
      'meta'                => ['type' => 'text', 'nullable' => true],
      'read_at'             => ['type' => 'datetime', 'nullable' => true],
      'created_at'          => ['type' => 'datetime'],
    ],
    'indexes'    => [
      ['columns' => ['conversation_id', 'id']],
      ['columns' => ['created_at']],
    ],
    'relations'  => [
      'conversation' => ['type' => 'belongsTo', 'model' => 'SupportConversation', 'foreignKey' => 'conversation_id'],
      'user'         => ['type' => 'belongsTo', 'model' => 'User', 'foreignKey' => 'user_id'],
    ],
  ];

  public static function findById(int $id) {
    global $dbTableSupportMessages;
    $result = exec_query(
      "SELECT * FROM $dbTableSupportMessages WHERE id = ?",
      ["i", $id]
    );
    return $result->num_rows ? $result->fetch_assoc() : null;
  }

  /** Number of messages stored in a conversation (used to detect first contact). */
  public static function countByConversation(int $conversationId): int {
    global $dbTableSupportMessages;
    $result = exec_query(
      "SELECT COUNT(id) AS cnt FROM $dbTableSupportMessages WHERE conversation_id = ?",
      ["i", $conversationId]
    );
    return $result && $result->num_rows ? (int)$result->fetch_assoc()['cnt'] : 0;
  }

  /**
   * Return messages in ascending order. With $afterId only the newer rows are
   * returned (used by the polling endpoint); otherwise the latest $limit rows.
   */
  public static function listByConversation(int $conversationId, ?int $afterId = null, int $limit = 50): array {
    global $dbTableSupportMessages;

    $limit = max(1, min(200, $limit));

    if ($afterId !== null) {
      $result = exec_query(
        "SELECT * FROM $dbTableSupportMessages
         WHERE conversation_id = ? AND id > ?
         ORDER BY id ASC LIMIT ?",
        ["iii", $conversationId, $afterId, $limit]
      );
    } else {
      $result = exec_query(
        "SELECT * FROM (
           SELECT * FROM $dbTableSupportMessages
           WHERE conversation_id = ?
           ORDER BY id DESC LIMIT ?
         ) recent
         ORDER BY id ASC",
        ["ii", $conversationId, $limit]
      );
    }

    $rows = [];
    while ($row = $result->fetch_assoc()) {
      $rows[] = $row;
    }
    return $rows;
  }

  public static function create(int $conversationId, string $sender, ?int $userId, string $body, ?array $meta = null): array {
    global $dbTableSupportMessages, $db;

    $metaJson = $meta !== null
      ? json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
      : null;

    exec_query(
      "INSERT INTO $dbTableSupportMessages (conversation_id, sender, user_id, body, meta, created_at)
       VALUES (?, ?, ?, ?, ?, NOW())",
      ["isiss", $conversationId, $sender, $userId, $body, $metaJson]
    );

    return self::findById((int)$db->insert_id);
  }

  public static function countSince(int $conversationId, int $seconds, ?string $sender = null): int {
    global $dbTableSupportMessages;

    $sql = "SELECT COUNT(id) AS cnt FROM $dbTableSupportMessages
            WHERE conversation_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL ? SECOND)";
    $params = ["ii", $conversationId, max(1, $seconds)];

    if ($sender !== null) {
      $sql .= " AND sender = ?";
      $params[0] .= "s";
      $params[] = $sender;
    }

    $result = exec_query($sql, $params);
    return $result && $result->num_rows ? (int)$result->fetch_assoc()['cnt'] : 0;
  }

  public static function markAdminMessagesRead(int $conversationId): void {
    global $dbTableSupportMessages;
    exec_query(
      "UPDATE $dbTableSupportMessages SET read_at = NOW()
       WHERE conversation_id = ? AND sender = 'admin' AND read_at IS NULL",
      ["i", $conversationId]
    );
  }

  public static function markUserMessagesRead(int $conversationId): void {
    global $dbTableSupportMessages;
    exec_query(
      "UPDATE $dbTableSupportMessages SET read_at = NOW()
       WHERE conversation_id = ? AND sender = 'user' AND read_at IS NULL",
      ["i", $conversationId]
    );
  }
}
