<?php
// POST /games/{id}/player-storage/delete - dashboard: delete one Player Storage key.
require_once("lib/db.php");
require_once("lib/checkSession.php");
require_once("lib/maintenance.php"); check_maintenance();
require_once("lib/csrf.php");
require_once("lib/storage.php");
require_once("models/Game.php");
require_once("models/PlayerStorage.php");

csrf_validate_request();

$gameId = isset($_POST['game_id']) ? (int)$_POST['game_id'] : (isset($_GET['id']) ? (int)$_GET['id'] : 0);
$gameResult = $gameId > 0 ? Game::getByIdForWrite($gameId, $user['id']) : null;
if (!$gameResult || !$gameResult->num_rows) {
  redirect("/games");
}

$playerId = isset($_POST['player_id']) ? (int)$_POST['player_id'] : 0;
$key = isset($_POST['key']) && is_string($_POST['key']) ? storage_clean_key($_POST['key']) : '';
if ($playerId <= 0 || $key === '') {
  redirect("/games/$gameId", ["tab" => "storage", "storage_error" => "not_found"]);
}
if (PlayerStorage::getRow($gameId, $playerId, $key) === null) {
  redirect("/games/$gameId", ["tab" => "storage", "storage_error" => "not_found"]);
}

PlayerStorage::delete($gameId, $playerId, $key);
redirect("/games/$gameId", ["tab" => "storage", "storage_saved" => "player_deleted"]);
