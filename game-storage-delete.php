<?php
// POST /games/{id}/storage/{key}/delete - dashboard: delete a Game Storage key.
require_once("lib/db.php");
require_once("lib/checkSession.php");
require_once("lib/maintenance.php"); check_maintenance();
require_once("lib/csrf.php");
require_once("lib/storage.php");
require_once("models/Game.php");
require_once("models/GameStorage.php");

csrf_validate_request();

$gameId = isset($_POST['id']) ? (int)$_POST['id'] : (isset($_GET['id']) ? (int)$_GET['id'] : 0);
$gameResult = $gameId > 0 ? Game::getByIdForWrite($gameId, $user['id']) : null;
if (!$gameResult || !$gameResult->num_rows) {
  redirect("/games");
}

$key = isset($_POST['key']) && is_string($_POST['key']) ? storage_clean_key($_POST['key']) : '';
if ($key === '') {
  redirect("/games/$gameId", ["tab" => "storage", "storage_error" => "invalid_key"]);
}
if (GameStorage::getRow($gameId, $key) === null) {
  redirect("/games/$gameId", ["tab" => "storage", "storage_error" => "not_found"]);
}

GameStorage::delete($gameId, $key);
redirect("/games/$gameId", ["tab" => "storage", "storage_saved" => "deleted"]);
