<?php
// Storage services V1:
// - game_storage: global settings keys for a game (optionally private)
// - player_storage: per-game, per-player key-value data (cloud saves, settings)
//
// Column types for game_id and player_id are read from the live schema so the
// columns match the referenced tables (games.game_id is INT in the base schema,
// players.player_id is BIGINT UNSIGNED after migration 018).
//
// Only game_id has a foreign key: games is InnoDB on every install, while
// players can be MyISAM on older installs and InnoDB cannot reference a MyISAM
// table. Player Storage rows are removed explicitly by User::deleteAccount()
// and through the game_id cascade when a game is deleted.
$gmiStorageGameIdType = 'INT NOT NULL';
$gmiStoragePlayerIdType = 'BIGINT UNSIGNED NOT NULL';
$gmiStorageDb = $GLOBALS['db'] ?? null;
if ($gmiStorageDb instanceof mysqli) {
  try {
    $gmiStorageCol = $gmiStorageDb->query(
      "SELECT COLUMN_TYPE FROM information_schema.COLUMNS
       WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'games' AND COLUMN_NAME = 'game_id'"
    );
    if ($gmiStorageCol && ($gmiRow = $gmiStorageCol->fetch_assoc()) && !empty($gmiRow['COLUMN_TYPE'])) {
      $gmiType = strtolower((string)$gmiRow['COLUMN_TYPE']);
      $gmiUnsigned = str_contains($gmiType, 'unsigned');
      if (str_starts_with($gmiType, 'bigint')) {
        $gmiStorageGameIdType = ($gmiUnsigned ? 'BIGINT UNSIGNED' : 'BIGINT') . ' NOT NULL';
      } elseif (str_starts_with($gmiType, 'int')) {
        $gmiStorageGameIdType = ($gmiUnsigned ? 'INT UNSIGNED' : 'INT') . ' NOT NULL';
      }
    }
    $gmiStorageCol = $gmiStorageDb->query(
      "SELECT COLUMN_TYPE FROM information_schema.COLUMNS
       WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'players' AND COLUMN_NAME = 'player_id'"
    );
    if ($gmiStorageCol && ($gmiRow = $gmiStorageCol->fetch_assoc()) && !empty($gmiRow['COLUMN_TYPE'])) {
      $gmiType = strtolower((string)$gmiRow['COLUMN_TYPE']);
      $gmiUnsigned = str_contains($gmiType, 'unsigned');
      if (str_starts_with($gmiType, 'bigint')) {
        $gmiStoragePlayerIdType = ($gmiUnsigned ? 'BIGINT UNSIGNED' : 'BIGINT') . ' NOT NULL';
      } elseif (str_starts_with($gmiType, 'int')) {
        $gmiStoragePlayerIdType = ($gmiUnsigned ? 'INT UNSIGNED' : 'INT') . ' NOT NULL';
      }
    }
  } catch (Throwable $e) {
    // Fall back to the standard schema types.
  }
}

return [
  'description' => 'Create game_storage (global per-game settings keys) and player_storage (per-game, per-player key-value data) tables',
  'sql' => [
    "CREATE TABLE IF NOT EXISTS game_storage (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      game_id $gmiStorageGameIdType,
      storage_key VARCHAR(64) NOT NULL,
      storage_value MEDIUMTEXT NOT NULL,
      value_size INT UNSIGNED NOT NULL DEFAULT 0,
      is_public TINYINT(1) NOT NULL DEFAULT 1,
      version INT UNSIGNED NOT NULL DEFAULT 1,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      UNIQUE KEY game_storage_game_key_uniq (game_id, storage_key),
      KEY game_storage_game_public_index (game_id, is_public),
      CONSTRAINT fk_game_storage_game FOREIGN KEY (game_id) REFERENCES games(game_id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS player_storage (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      game_id $gmiStorageGameIdType,
      player_id $gmiStoragePlayerIdType,
      storage_key VARCHAR(64) NOT NULL,
      storage_value MEDIUMTEXT NOT NULL,
      value_size INT UNSIGNED NOT NULL DEFAULT 0,
      version INT UNSIGNED NOT NULL DEFAULT 1,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      UNIQUE KEY player_storage_game_player_key_uniq (game_id, player_id, storage_key),
      KEY player_storage_player_index (player_id),
      KEY player_storage_game_updated_index (game_id, updated_at),
      CONSTRAINT fk_player_storage_game FOREIGN KEY (game_id) REFERENCES games(game_id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
  ],
];
