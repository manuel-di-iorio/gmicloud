<?php

class GameStorage {
  public static array $schema = [
    'table'      => 'game_storage',
    'primaryKey' => 'id',
    'timestamps' => true,
    'columns'    => [
      'id'            => ['type' => 'bigint',  'auto' => true],
      'game_id'       => ['type' => 'int'],
      'storage_key'   => ['type' => 'string'],
      'storage_value' => ['type' => 'text'],
      'value_size'    => ['type' => 'int'],
      'is_public'     => ['type' => 'bool', 'default' => true],
      'version'       => ['type' => 'int',  'default' => 1],
      'created_at'    => ['type' => 'datetime'],
      'updated_at'    => ['type' => 'datetime'],
    ],
    'indexes'     => [
      ['columns' => ['game_id', 'storage_key'], 'unique' => true],
      ['columns' => ['game_id', 'is_public']],
    ],
    'foreignKeys' => [
      ['columns' => ['game_id'], 'references' => ['games', 'game_id']],
    ],
    'relations'   => [
      'game' => ['type' => 'belongsTo', 'model' => 'Game', 'foreignKey' => 'game_id'],
    ],
  ];

  public static function getRow(int $gameId, string $key, bool $publicOnly = false): ?array {
    global $dbTableGameStorage;
    $sql = "SELECT storage_key, storage_value, value_size, is_public, version, created_at, updated_at
            FROM $dbTableGameStorage
            WHERE game_id = ? AND storage_key = ?";
    if ($publicOnly) {
      $sql .= " AND is_public = 1";
    }
    $sql .= " LIMIT 1";
    $result = exec_query($sql, ["is", $gameId, $key]);
    return $result && $result->num_rows ? $result->fetch_assoc() : null;
  }

  /** @return array<int, array<string, mixed>> */
  public static function listByGame(int $gameId, bool $publicOnly = false): array {
    global $dbTableGameStorage;
    $sql = "SELECT storage_key, storage_value, value_size, is_public, version, created_at, updated_at
            FROM $dbTableGameStorage
            WHERE game_id = ?";
    if ($publicOnly) {
      $sql .= " AND is_public = 1";
    }
    $sql .= " ORDER BY storage_key ASC";
    $result = exec_query($sql, ["i", $gameId]);
    $rows = [];
    while ($result && ($row = $result->fetch_assoc())) {
      $rows[] = $row;
    }
    return $rows;
  }

  public static function countByGame(int $gameId): int {
    global $dbTableGameStorage;
    $result = exec_query("SELECT COUNT(*) AS c FROM $dbTableGameStorage WHERE game_id = ?", ["i", $gameId]);
    return (int)($result->fetch_assoc()['c'] ?? 0);
  }

  /** Total stored bytes of Game Storage for one game. */
  public static function totalBytesByGame(int $gameId): int {
    global $dbTableGameStorage;
    $result = exec_query("SELECT COALESCE(SUM(value_size), 0) AS total FROM $dbTableGameStorage WHERE game_id = ?", ["i", $gameId]);
    return (int)($result->fetch_assoc()['total'] ?? 0);
  }

  /** Total stored bytes of Game Storage for all games owned by a user. */
  public static function totalBytesByUser(int $userId): int {
    global $dbTableGameStorage, $dbTableGames;
    $result = exec_query(
      "SELECT COALESCE(SUM(gs.value_size), 0) AS total
       FROM $dbTableGameStorage gs
       INNER JOIN $dbTableGames g ON g.game_id = gs.game_id
       WHERE g.user_id = ?",
      ["i", $userId]
    );
    return (int)($result->fetch_assoc()['total'] ?? 0);
  }

  /** Total stored bytes of Game Storage for all games of a team. */
  public static function totalBytesByTeam(int $teamId): int {
    global $dbTableGameStorage, $dbTableGames;
    $result = exec_query(
      "SELECT COALESCE(SUM(gs.value_size), 0) AS total
       FROM $dbTableGameStorage gs
       INNER JOIN $dbTableGames g ON g.game_id = gs.game_id
       WHERE g.team_id = ?",
      ["i", $teamId]
    );
    return (int)($result->fetch_assoc()['total'] ?? 0);
  }

  /**
   * Insert or update a game key. A new key defaults to public when $isPublic is
   * null; an existing key keeps its current visibility when $isPublic is null.
   *
   * @return array{created: bool, row: array<string, mixed>}
   */
  public static function set(int $gameId, string $key, string $jsonValue, int $size, ?bool $isPublic = null): array {
    global $dbTableGameStorage;
    $existing = self::getRow($gameId, $key);
    if ($existing === null) {
      $public = $isPublic === null ? true : $isPublic;
      exec_query(
        "INSERT INTO $dbTableGameStorage (game_id, storage_key, storage_value, value_size, is_public, version, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, 1, NOW(), NOW())",
        ["issii", $gameId, $key, $jsonValue, $size, $public ? 1 : 0]
      );
      $created = true;
    } else {
      $public = $isPublic === null ? (bool)$existing['is_public'] : $isPublic;
      exec_query(
        "UPDATE $dbTableGameStorage
         SET storage_value = ?, value_size = ?, is_public = ?, version = version + 1, updated_at = NOW()
         WHERE game_id = ? AND storage_key = ?",
        ["siiis", $jsonValue, $size, $public ? 1 : 0, $gameId, $key]
      );
      $created = false;
    }
    return ['created' => $created, 'row' => (array)self::getRow($gameId, $key)];
  }

  public static function delete(int $gameId, string $key): void {
    global $dbTableGameStorage;
    exec_query("DELETE FROM $dbTableGameStorage WHERE game_id = ? AND storage_key = ?", ["is", $gameId, $key]);
  }

  /** Public API representation of a stored game key. */
  public static function itemPayload(array $row): array {
    return [
      'key' => (string)$row['storage_key'],
      'value' => storage_value_decode((string)$row['storage_value']),
      'is_public' => (bool)$row['is_public'],
      'version' => (int)$row['version'],
      'size' => (int)$row['value_size'],
      'created_at' => $row['created_at'] ?? null,
      'updated_at' => $row['updated_at'] ?? null,
    ];
  }
}
