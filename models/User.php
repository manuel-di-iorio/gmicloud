<?php

class User {
  public static array $schema = [
    'table'      => 'users',
    'primaryKey' => 'id',
    'timestamps' => true,
    'columns'    => [
      'id'              => ['type' => 'int',    'auto' => true],
      'auth_discord_id' => ['type' => 'string', 'nullable' => true, 'unique' => true],
      'auth_discord_avatar' => ['type' => 'string', 'nullable' => true],
      'username'        => ['type' => 'string'],
      'approved'        => ['type' => 'bool',   'default' => false],
      'admin'             => ['type' => 'bool',   'default' => false],
      'tutorial_progress' => ['type' => 'string', 'nullable' => true],
      'tutorial_skipped'  => ['type' => 'bool',   'default' => false],
      'created_at'        => ['type' => 'datetime'],
      'updated_at'        => ['type' => 'datetime'],
    ],
    'indexes'    => [
      ['columns' => ['auth_discord_id'], 'unique' => true],
      ['columns' => ['created_at']],
    ],
    'relations'  => [
      'games' => ['type' => 'hasMany', 'model' => 'Game', 'foreignKey' => 'user_id'],
    ],
  ];
  /**
   * Upsert the user
   */
  public static function upsert(string $discordUserId, $username, $avatar) {
    global $dbTableUsers;

    $sql = "INSERT INTO $dbTableUsers (auth_discord_id, username, auth_discord_avatar) VALUES (?, ?, ?)
    ON DUPLICATE KEY UPDATE username = ?, auth_discord_avatar = ?";

    exec_query($sql, [ "sssss", $discordUserId, $username, $avatar, $username, $avatar ]);
  }

  /**
   * Get the user by the id
   */
  public static function getById(string $userId) {
    global $dbTableUsers;
    $sql = "SELECT * FROM $dbTableUsers WHERE id = ?";
    return exec_query($sql, [ "i", $userId ]);
  }

  /**
   * List all users with optional search and pending filter
   */
  public static function listAll(?string $search = null, bool $pendingOnly = false, int $page = 0, int $perPage = 50) {
    global $dbTableUsers;
    $offset = $page * $perPage;

    $sql = "SELECT id, auth_discord_id, username, approved, admin, tutorial_progress, tutorial_skipped FROM $dbTableUsers";

    $conditions = [];
    $params = [];
    $types = "";

    if (!is_null($search) && $search !== '') {
      $conditions[] = "username LIKE ?";
      $types .= "s";
      $params[] = "%" . $search . "%";
    }

    if ($pendingOnly) {
      $conditions[] = "approved = 0";
    }

    if (!empty($conditions)) {
      $sql .= " WHERE " . implode(" AND ", $conditions);
    }

    $sql .= " ORDER BY id ASC LIMIT ?,?";
    $types .= "ii";
    $params[] = $offset;
    $params[] = $perPage;

    if ($types) {
      array_unshift($params, $types);
    }

    return exec_query($sql, $params);
  }

  /**
   * Count all users with optional search and pending filter
   */
  public static function countAll(?string $search = null, bool $pendingOnly = false) {
    global $dbTableUsers;
    $sql = "SELECT COUNT(id) AS count FROM $dbTableUsers";

    $conditions = [];
    $params = [];
    $types = "";

    if (!is_null($search) && $search !== '') {
      $conditions[] = "username LIKE ?";
      $types .= "s";
      $params[] = "%" . $search . "%";
    }

    if ($pendingOnly) {
      $conditions[] = "approved = 0";
    }

    if (!empty($conditions)) {
      $sql .= " WHERE " . implode(" AND ", $conditions);
    }

    if ($types) {
      array_unshift($params, $types);
      $result = exec_query($sql, $params);
    } else {
      $result = exec_query($sql);
    }

    return $result->num_rows ? $result->fetch_assoc()["count"] : 0;
  }

  /**
   * Toggle the approved status of a user
   */
  public static function toggleApproved(int $userId) {
    global $dbTableUsers;
    $sql = "UPDATE $dbTableUsers SET approved = NOT approved WHERE id = ?";
    exec_query($sql, ["i", $userId]);
  }

  /**
   * Count unapproved users
   */
  public static function countUnapproved() {
    global $dbTableUsers;
    $sql = "SELECT COUNT(id) AS count FROM $dbTableUsers WHERE approved = 0";
    $result = exec_query($sql);
    return $result->num_rows ? $result->fetch_assoc()["count"] : 0;
  }

  /**
   * Get the user by the discord user id
   */
  public static function getByDiscordUserId(string $discordUserId) {
    global $dbTableUsers;
    $sql = "SELECT id, auth_discord_id, auth_discord_avatar, username FROM $dbTableUsers WHERE auth_discord_id = ?";
    return exec_query($sql, [ "s", $discordUserId ]);
  }

  /** Get the count of all users */
  public static function count() {
    global $dbTableUsers;
    $sql = "SELECT COUNT(id) AS count FROM $dbTableUsers";
    $result = exec_query($sql);
    return $result->num_rows ? $result->fetch_assoc()["count"] : 0;
  }

  /**
   * Check if the user has completed the tutorial
   */
  public static function isTutorialComplete(int $userId): bool {
    global $dbTableUsers;
    $sql = "SELECT tutorial_progress, tutorial_skipped FROM $dbTableUsers WHERE id = ?";
    $result = exec_query($sql, ["i", $userId]);
    if (!$result || !$result->num_rows) return true;
    $row = $result->fetch_assoc();
    return (int)$row['tutorial_skipped'] === 1 || $row['tutorial_progress'] === '__complete__';
  }

  /**
   * Advance the tutorial to a given step
   */
  public static function advanceTutorial(int $userId, string $step): void {
    global $dbTableUsers;
    $sql = "UPDATE $dbTableUsers SET tutorial_progress = ? WHERE id = ?";
    exec_query($sql, ["si", $step, $userId]);
  }

  /**
   * Skip the tutorial entirely
   */
  public static function skipTutorial(int $userId): void {
    global $dbTableUsers;
    $sql = "UPDATE $dbTableUsers SET tutorial_skipped = 1 WHERE id = ?";
    exec_query($sql, ["i", $userId]);
  }

  /**
   * Permanently delete a user account and the games they own.
   *
   * Scores, bans, sync operations, players and leaderboards of the owned games
   * are removed explicitly (several tables have no foreign keys). Remaining
   * leaderboards owned by the user are reassigned to their game owner. The
   * final DELETE removes teams, team members, login sessions and support/tutorial
   * data through the database foreign keys.
   */
  public static function deleteAccount(int $userId): void {
    global $db, $dbTableUsers, $dbTableGames, $dbTablePlayers, $dbTableScores;
    global $dbTableBans, $dbTableLeaderboards, $dbTableSyncOperations;
    global $dbTableGameStorage, $dbTablePlayerStorage;

    $run = static function (string $sql, string $types = "", array $values = []) use ($db): void {
      $stmt = $db->prepare($sql);
      if ($types !== "") {
        $refs = [];
        foreach ($values as $key => $value) {
          $refs[$key] = &$values[$key];
        }
        call_user_func_array([$stmt, "bind_param"], array_merge([$types], $refs));
      }
      $stmt->execute();
      $stmt->close();
    };

    $db->begin_transaction();
    try {
      $stmt = $db->prepare("SELECT game_id FROM $dbTableGames WHERE user_id = ?");
      $stmt->bind_param("i", $userId);
      $stmt->execute();
      $result = $stmt->get_result();
      $gameIds = [];
      while ($row = $result->fetch_assoc()) {
        $gameIds[] = (int)$row["game_id"];
      }
      $stmt->close();

      if ($gameIds) {
        $placeholders = implode(",", array_fill(0, count($gameIds), "?"));
        $types = str_repeat("i", count($gameIds));

        $run("DELETE FROM $dbTableScores WHERE game_id IN ($placeholders)", $types, $gameIds);
        $run("DELETE FROM $dbTableBans WHERE game_id IN ($placeholders)", $types, $gameIds);
        $run("DELETE FROM $dbTableSyncOperations WHERE game_id IN ($placeholders)", $types, $gameIds);
        $run("DELETE FROM $dbTableGameStorage WHERE game_id IN ($placeholders)", $types, $gameIds);
        $run("DELETE FROM $dbTablePlayerStorage WHERE game_id IN ($placeholders)", $types, $gameIds);
        $run("DELETE FROM $dbTablePlayers WHERE game_id IN ($placeholders)", $types, $gameIds);
        $run("DELETE FROM $dbTableLeaderboards WHERE game_id IN ($placeholders)", $types, $gameIds);
        $run("DELETE FROM $dbTableGames WHERE game_id IN ($placeholders)", $types, $gameIds);
      }

      // Keep leaderboards created by this user on games owned by others.
      $run(
        "UPDATE $dbTableLeaderboards LB
         INNER JOIN $dbTableGames G ON G.game_id = LB.game_id
         SET LB.user_id = G.user_id
         WHERE LB.user_id = ? AND G.user_id <> ?",
        "ii",
        [$userId, $userId]
      );

      // `players` is MyISAM and cannot hold the foreign key in every install.
      $run("UPDATE $dbTablePlayers SET user_id = NULL WHERE user_id = ?", "i", [$userId]);

      $run("DELETE FROM $dbTableUsers WHERE id = ?", "i", [$userId]);
      $db->commit();
    } catch (Throwable $e) {
      $db->rollback();
      throw $e;
    }
  }
}
