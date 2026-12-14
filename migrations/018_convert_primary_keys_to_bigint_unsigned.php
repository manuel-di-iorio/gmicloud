<?php
// Converts the primary keys to BIGINT UNSIGNED and realigns the columns that
// reference players.player_id, so parent and child columns share the same type
// (required for foreign keys and consistent index usage).
//
// Notes for production (AlterVista, InnoDB):
// - Changing a column type rebuilds the table and takes a write lock while it
//   runs. Enable maintenance mode first (MAINTENANCE=true in .env) so the app
//   stops writing; migrate.php / the admin Migrate tab stay reachable.
// - Every statement is a plain MODIFY, so re-running this migration after a
//   failure is safe (idempotent).
// - players.player_id is altered first: if a foreign key referencing it ever
//   exists, MySQL/MariaDB aborts here before any other table is touched:
//     ERROR 1833 / 3780: Cannot change column ... used in a foreign key constraint
//   In that case drop the FK, run this migration, then recreate the FK with the
//   same ON DELETE / ON UPDATE rules. Check with:
//     SELECT TABLE_NAME, COLUMN_NAME, CONSTRAINT_NAME
//     FROM information_schema.KEY_COLUMN_USAGE
//     WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME = 'players';
//   (No migration in this repository creates such a foreign key.)
return [
  'description' => 'Convert primary keys of scores, players, api_errors, api_rate_limits, bans, hero_game_scores, player_login_sessions and sync_operations to BIGINT UNSIGNED, aligning the player_id columns that reference players.player_id',
  'sql' => [
    "ALTER TABLE players MODIFY player_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT",
    "ALTER TABLE scores MODIFY score_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, MODIFY player_id BIGINT UNSIGNED DEFAULT NULL",
    "ALTER TABLE bans MODIFY ban_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, MODIFY player_id BIGINT UNSIGNED NOT NULL",
    "ALTER TABLE sync_operations MODIFY id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, MODIFY player_id BIGINT UNSIGNED DEFAULT NULL",
    "ALTER TABLE api_errors MODIFY id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT",
    "ALTER TABLE api_rate_limits MODIFY id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT",
    "ALTER TABLE hero_game_scores MODIFY id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT",
    "ALTER TABLE player_login_sessions MODIFY id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT",
  ],
];
