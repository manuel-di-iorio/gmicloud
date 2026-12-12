<?php

class SupportConversation {
  public static array $schema = [
    'table'      => 'support_conversations',
    'primaryKey' => 'id',
    'timestamps' => true,
    'columns'    => [
      'id'                 => ['type' => 'bigint', 'auto' => true],
      'token'              => ['type' => 'string', 'unique' => true],
      'user_id'            => ['type' => 'int',    'nullable' => true],
      'guest_name'         => ['type' => 'string', 'nullable' => true],
      'status'             => ['type' => 'string', 'default' => 'open'],
      'last_message_at'    => ['type' => 'datetime', 'nullable' => true],
      'user_unread_count'  => ['type' => 'int',    'default' => 0],
      'admin_unread_count' => ['type' => 'int',    'default' => 0],
      'notified_at'        => ['type' => 'datetime', 'nullable' => true],
      'created_at'         => ['type' => 'datetime'],
      'updated_at'         => ['type' => 'datetime'],
    ],
    'indexes'    => [
      ['columns' => ['token'], 'unique' => true],
      ['columns' => ['user_id']],
      ['columns' => ['status', 'last_message_at']],
    ],
    'relations'  => [
      'messages' => ['type' => 'hasMany', 'model' => 'SupportMessage', 'foreignKey' => 'conversation_id'],
      'user'     => ['type' => 'belongsTo', 'model' => 'User', 'foreignKey' => 'user_id'],
    ],
  ];

  public static function generateToken(): string {
    return bin2hex(random_bytes(32));
  }

  public static function findById(int $id) {
    global $dbTableSupportConversations;
    $result = exec_query(
      "SELECT * FROM $dbTableSupportConversations WHERE id = ?",
      ["i", $id]
    );
    return $result->num_rows ? $result->fetch_assoc() : null;
  }

  public static function findByIdWithUser(int $id) {
    global $dbTableSupportConversations, $dbTableUsers;
    $result = exec_query(
      "SELECT c.*, u.username, u.auth_discord_id, u.auth_discord_avatar
       FROM $dbTableSupportConversations c
       LEFT JOIN $dbTableUsers u ON u.id = c.user_id
       WHERE c.id = ?",
      ["i", $id]
    );
    return $result->num_rows ? $result->fetch_assoc() : null;
  }

  public static function findByToken(string $token) {
    global $dbTableSupportConversations;
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
      return null;
    }
    $result = exec_query(
      "SELECT * FROM $dbTableSupportConversations WHERE token = ?",
      ["s", $token]
    );
    return $result->num_rows ? $result->fetch_assoc() : null;
  }

  public static function findOpenByUser(int $userId) {
    global $dbTableSupportConversations, $dbTableSupportMessages;
    $result = exec_query(
      "SELECT c.* FROM $dbTableSupportConversations c
       WHERE c.user_id = ? AND c.status <> 'closed'
       ORDER BY EXISTS (SELECT 1 FROM $dbTableSupportMessages m WHERE m.conversation_id = c.id) DESC,
                COALESCE(c.updated_at, c.last_message_at, c.created_at) DESC,
                c.id DESC
       LIMIT 1",
      ["i", $userId]
    );
    return $result->num_rows ? $result->fetch_assoc() : null;
  }

  public static function createForUser(int $userId): array {
    global $dbTableSupportConversations, $db;
    $token = self::generateToken();
    exec_query(
      "INSERT INTO $dbTableSupportConversations (token, user_id, status, last_message_at)
       VALUES (?, ?, 'open', NOW())",
      ["si", $token, $userId]
    );
    return self::findById((int)$db->insert_id);
  }

  public static function createForGuest(string $guestName): array {
    global $dbTableSupportConversations, $db;
    $token = self::generateToken();
    exec_query(
      "INSERT INTO $dbTableSupportConversations (token, guest_name, status, last_message_at)
       VALUES (?, ?, 'open', NOW())",
      ["ss", $token, $guestName]
    );
    return self::findById((int)$db->insert_id);
  }

  public static function attachUser(int $conversationId, int $userId): void {
    global $dbTableSupportConversations;
    exec_query(
      "UPDATE $dbTableSupportConversations SET user_id = ? WHERE id = ? AND user_id IS NULL",
      ["ii", $userId, $conversationId]
    );
  }

  public static function setGuestName(int $conversationId, string $guestName): void {
    global $dbTableSupportConversations;
    exec_query(
      "UPDATE $dbTableSupportConversations SET guest_name = ? WHERE id = ?",
      ["si", $guestName, $conversationId]
    );
  }

  /**
   * Update the conversation after a new message and keep the unread counters.
   */
  public static function touch(int $conversationId, string $sender): void {
    global $dbTableSupportConversations;

    if ($sender === 'admin') {
      exec_query(
        "UPDATE $dbTableSupportConversations
         SET last_message_at = NOW(),
             status = 'open',
             user_unread_count = user_unread_count + 1,
             admin_unread_count = 0
         WHERE id = ?",
        ["i", $conversationId]
      );
      return;
    }

    exec_query(
      "UPDATE $dbTableSupportConversations
       SET last_message_at = NOW(),
           status = IF(status = 'closed', 'open', status),
           admin_unread_count = admin_unread_count + 1
       WHERE id = ?",
      ["i", $conversationId]
    );
  }

  /**
   * Register the automatic Staff greeting: counts as a new unread message for
   * the user but must not clear the admin unread counter (the user's first
   * message is what the staff still has to read).
   */
  public static function touchAutoStaff(int $conversationId): void {
    global $dbTableSupportConversations;
    exec_query(
      "UPDATE $dbTableSupportConversations
       SET last_message_at = NOW(),
           user_unread_count = user_unread_count + 1
       WHERE id = ?",
      ["i", $conversationId]
    );
  }

  public static function markReadByUser(int $conversationId): void {
    global $dbTableSupportConversations;
    exec_query(
      "UPDATE $dbTableSupportConversations SET user_unread_count = 0 WHERE id = ?",
      ["i", $conversationId]
    );
  }

  public static function markReadByAdmin(int $conversationId): void {
    global $dbTableSupportConversations;
    exec_query(
      "UPDATE $dbTableSupportConversations SET admin_unread_count = 0 WHERE id = ?",
      ["i", $conversationId]
    );
  }

  public static function setStatus(int $conversationId, string $status): void {
    global $dbTableSupportConversations;
    if (!in_array($status, ['open', 'pending', 'closed'], true)) {
      return;
    }
    exec_query(
      "UPDATE $dbTableSupportConversations SET status = ?, updated_at = NOW() WHERE id = ?",
      ["si", $status, $conversationId]
    );
  }

  public static function markNotified(int $conversationId): void {
    global $dbTableSupportConversations;
    exec_query(
      "UPDATE $dbTableSupportConversations SET notified_at = NOW() WHERE id = ?",
      ["i", $conversationId]
    );
  }

  public static function countUnreadForAdmin(): int {
    global $dbTableSupportConversations;
    $result = exec_query(
      "SELECT COALESCE(SUM(admin_unread_count), 0) AS cnt
       FROM $dbTableSupportConversations
       WHERE admin_unread_count > 0"
    );
    return $result && $result->num_rows ? (int)$result->fetch_assoc()['cnt'] : 0;
  }

  public static function listForAdmin(string $search = '', string $status = 'all', int $page = 0, int $perPage = 30): array {
    global $dbTableSupportConversations, $dbTableUsers, $dbTableSupportMessages;

    $offset = max(0, $page) * $perPage;
    $conditions = ["EXISTS (SELECT 1 FROM $dbTableSupportMessages m WHERE m.conversation_id = c.id)"];
    $params = [];
    $types = '';

    if ($search !== '') {
      $like = '%' . $search . '%';
      $conditions[] = "(c.guest_name LIKE ? OR u.username LIKE ? OR c.token LIKE ?)";
      $types .= 'sss';
      $params[] = $like;
      $params[] = $like;
      $params[] = $like;
    }

    if ($status === 'open') {
      $conditions[] = "c.status <> 'closed'";
    } elseif ($status === 'closed') {
      $conditions[] = "c.status = 'closed'";
    } elseif ($status === 'unread') {
      $conditions[] = "c.admin_unread_count > 0";
    }

    $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';

    $sql = "SELECT c.*, u.username, u.auth_discord_id, u.auth_discord_avatar,
              (SELECT m.body FROM $dbTableSupportMessages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_body,
              (SELECT m.sender FROM $dbTableSupportMessages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_sender,
              (SELECT m.created_at FROM $dbTableSupportMessages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_message_created
            FROM $dbTableSupportConversations c
            LEFT JOIN $dbTableUsers u ON u.id = c.user_id
            $where
            ORDER BY COALESCE(c.last_message_at, c.created_at) DESC, c.id DESC
            LIMIT ?, ?";

    $types .= 'ii';
    $params[] = $offset;
    $params[] = $perPage;

    array_unshift($params, $types);
    $result = exec_query($sql, $params);

    $rows = [];
    while ($row = $result->fetch_assoc()) {
      $rows[] = $row;
    }
    return $rows;
  }

  public static function countForAdmin(string $search = '', string $status = 'all'): int {
    global $dbTableSupportConversations, $dbTableUsers, $dbTableSupportMessages;

    $conditions = ["EXISTS (SELECT 1 FROM $dbTableSupportMessages m WHERE m.conversation_id = c.id)"];
    $params = [];
    $types = '';

    if ($search !== '') {
      $like = '%' . $search . '%';
      $conditions[] = "(c.guest_name LIKE ? OR u.username LIKE ? OR c.token LIKE ?)";
      $types .= 'sss';
      $params[] = $like;
      $params[] = $like;
      $params[] = $like;
    }

    if ($status === 'open') {
      $conditions[] = "c.status <> 'closed'";
    } elseif ($status === 'closed') {
      $conditions[] = "c.status = 'closed'";
    } elseif ($status === 'unread') {
      $conditions[] = "c.admin_unread_count > 0";
    }

    $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
    $sql = "SELECT COUNT(c.id) AS cnt
            FROM $dbTableSupportConversations c
            LEFT JOIN $dbTableUsers u ON u.id = c.user_id
            $where";

    if ($types !== '') {
      array_unshift($params, $types);
      $result = exec_query($sql, $params);
    } else {
      $result = exec_query($sql);
    }

    return $result && $result->num_rows ? (int)$result->fetch_assoc()['cnt'] : 0;
  }
}
