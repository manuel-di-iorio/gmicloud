<?php

class PlayerStorage {
  public static array $schema = [
    'table'      => 'player_storage',
    'primaryKey' => 'id',
    'timestamps' => true,
    'columns'    => [
      'id'            => ['type' => 'bigint',  'auto' => true],
      'game_id'       => ['type' => 'int'],
      'player_id'     => ['type' => 'bigint'],
      'storage_key'   => ['type' => 'string'],
      'storage_value' => ['type' => 'text'],
      'value_size'    => ['type' => 'int'],
      'version'       => ['type' => 'int',  'default' => 1],
      'created_at'    => ['type' => 'datetime'],
      'updated_at'    => ['type' => 'datetime'],
    ],
    'indexes'     => [
      ['columns' => ['game_id', 'player_id', 'storage_key'], 'unique' => true],
      ['columns' => ['player_id']],
      ['columns' => ['game_id', 'updated_at']],
    ],
    'foreignKeys' => [
      ['columns' => ['game_id'],   'references' => ['games', 'game_id']],
      ['columns' => ['player_id'], 'references' => ['players', 'player_id']],
    ],
    'relations'   => [
      'game'   => ['type' => 'belongsTo', 'model' => 'Game',   'foreignKey' => 'game_id'],
      'player' => ['type' => 'belongsTo', 'model' => 'Player', 'foreignKey' => 'player_id'],
    ],
  ];

  public static function getRow(int $gameId, int $playerId, string $key): ?array {
    global $dbTablePlayerStorage;
    $sql = "SELECT storage_key, storage_value, value_size, version, created_at, updated_at
            FROM $dbTablePlayerStorage
            WHERE game_id = ? AND player_id = ? AND storage_key = ?
            LIMIT 1";
    $result = exec_query($sql, ["iis", $gameId, $playerId, $key]);
    return $result && $result->num_rows ? $result->fetch_assoc() : null;
  }

  /** @return array<int, array<string, mixed>> */
  public static function listByGameAndPlayer(int $gameId, int $playerId, ?string $key = null): array {
    global $dbTablePlayerStorage;
    $sql = "SELECT storage_key, storage_value, value_size, version, created_at, updated_at
            FROM $dbTablePlayerStorage
            WHERE game_id = ? AND player_id = ?";
    $params = ["ii", $gameId, $playerId];
    if ($key !== null && $key !== '') {
      $sql .= " AND storage_key = ?";
      $params[0] .= "s";
      $params[] = $key;
    }
    $sql .= " ORDER BY storage_key ASC";
    $result = exec_query($sql, $params);
    $rows = [];
    while ($result && ($row = $result->fetch_assoc())) {
      $rows[] = $row;
    }
    return $rows;
  }

  public static function countByPlayer(int $gameId, int $playerId): int {
    global $dbTablePlayerStorage;
    $result = exec_query(
      "SELECT COUNT(*) AS c FROM $dbTablePlayerStorage WHERE game_id = ? AND player_id = ?",
      ["ii", $gameId, $playerId]
    );
    return (int)($result->fetch_assoc()['c'] ?? 0);
  }

  /** @return array{created: bool, row: array<string, mixed>} */
  public static function set(int $gameId, int $playerId, string $key, string $jsonValue, int $size): array {
    global $dbTablePlayerStorage;
    $existing = self::getRow($gameId, $playerId, $key);
    if ($existing === null) {
      exec_query(
        "INSERT INTO $dbTablePlayerStorage (game_id, player_id, storage_key, storage_value, value_size, version, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, 1, NOW(), NOW())",
        ["iissi", $gameId, $playerId, $key, $jsonValue, $size]
      );
      $created = true;
    } else {
      exec_query(
        "UPDATE $dbTablePlayerStorage
         SET storage_value = ?, value_size = ?, version = version + 1, updated_at = NOW()
         WHERE game_id = ? AND player_id = ? AND storage_key = ?",
        ["siiis", $jsonValue, $size, $gameId, $playerId, $key]
      );
      $created = false;
    }
    return ['created' => $created, 'row' => (array)self::getRow($gameId, $playerId, $key)];
  }

  public static function delete(int $gameId, int $playerId, string $key): void {
    global $dbTablePlayerStorage;
    exec_query(
      "DELETE FROM $dbTablePlayerStorage WHERE game_id = ? AND player_id = ? AND storage_key = ?",
      ["iis", $gameId, $playerId, $key]
    );
  }

  /** Total stored bytes of Player Storage for one game. */
  public static function totalBytesByGame(int $gameId): int {
    global $dbTablePlayerStorage;
    $result = exec_query("SELECT COALESCE(SUM(value_size), 0) AS total FROM $dbTablePlayerStorage WHERE game_id = ?", ["i", $gameId]);
    return (int)($result->fetch_assoc()['total'] ?? 0);
  }

  /** Total stored bytes of Player Storage for all games owned by a user. */
  public static function totalBytesByUser(int $userId): int {
    global $dbTablePlayerStorage, $dbTableGames;
    $result = exec_query(
      "SELECT COALESCE(SUM(ps.value_size), 0) AS total
       FROM $dbTablePlayerStorage ps
       INNER JOIN $dbTableGames g ON g.game_id = ps.game_id
       WHERE g.user_id = ?",
      ["i", $userId]
    );
    return (int)($result->fetch_assoc()['total'] ?? 0);
  }

  /** Total stored bytes of Player Storage for all games of a team. */
  public static function totalBytesByTeam(int $teamId): int {
    global $dbTablePlayerStorage, $dbTableGames;
    $result = exec_query(
      "SELECT COALESCE(SUM(ps.value_size), 0) AS total
       FROM $dbTablePlayerStorage ps
       INNER JOIN $dbTableGames g ON g.game_id = ps.game_id
       WHERE g.team_id = ?",
      ["i", $teamId]
    );
    return (int)($result->fetch_assoc()['total'] ?? 0);
  }

  /** Dashboard overview: key counts per player for one game. */
  public static function listPlayersSummaryByGame(int $gameId, int $limit = 200): array {
    global $dbTablePlayerStorage, $dbTablePlayers, $dbTableUsers;
    $sql = "SELECT ps.player_id,
                   COALESCE(u.username, p.username, '') AS player_name,
                   COUNT(*) AS key_count,
                   COALESCE(SUM(ps.value_size), 0) AS total_size,
                   MAX(ps.updated_at) AS last_updated_at
            FROM $dbTablePlayerStorage ps
            INNER JOIN $dbTablePlayers p ON p.player_id = ps.player_id
            LEFT JOIN $dbTableUsers u ON u.id = p.user_id
            WHERE ps.game_id = ?
            GROUP BY ps.player_id, u.username, p.username
            ORDER BY last_updated_at DESC
            LIMIT ?";
    $result = exec_query($sql, ["ii", $gameId, $limit]);
    $rows = [];
    while ($result && ($row = $result->fetch_assoc())) {
      $rows[] = $row;
    }
    return $rows;
  }

  /** Total Player Storage keys for one game. */
  public static function countByGame(int $gameId): int {
    global $dbTablePlayerStorage;
    $result = exec_query("SELECT COUNT(*) AS c FROM $dbTablePlayerStorage WHERE game_id = ?", ["i", $gameId]);
    return (int)($result->fetch_assoc()['c'] ?? 0);
  }

  /** Dashboard overview: latest stored keys for one game with player names. */
  public static function listRecentByGame(int $gameId, int $limit = 30, int $offset = 0): array {
    global $dbTablePlayerStorage, $dbTablePlayers, $dbTableUsers;
    $sql = "SELECT ps.player_id,
                   COALESCE(u.username, p.username, '') AS player_name,
                   ps.storage_key,
                   ps.storage_value,
                   ps.value_size,
                   ps.version,
                   ps.updated_at
            FROM $dbTablePlayerStorage ps
            INNER JOIN $dbTablePlayers p ON p.player_id = ps.player_id
            LEFT JOIN $dbTableUsers u ON u.id = p.user_id
            WHERE ps.game_id = ?
            ORDER BY ps.updated_at DESC, ps.id DESC
            LIMIT ? OFFSET ?";
    $result = exec_query($sql, ["iii", $gameId, $limit, $offset]);
    $rows = [];
    while ($result && ($row = $result->fetch_assoc())) {
      $row['value'] = storage_value_decode((string)$row['storage_value']);
      unset($row['storage_value']);
      $rows[] = $row;
    }
    return $rows;
  }

  /** Public API representation of a stored player key. */
  public static function itemPayload(array $row): array {
    return [
      'key' => (string)$row['storage_key'],
      'value' => storage_value_decode((string)$row['storage_value']),
      'version' => (int)$row['version'],
      'size' => (int)$row['value_size'],
      'created_at' => $row['created_at'] ?? null,
      'updated_at' => $row['updated_at'] ?? null,
    ];
  }
}
