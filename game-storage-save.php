<?php
// POST /games/{id}/storage - dashboard: create or update a Game Storage key.
require_once("lib/db.php");
require_once("lib/checkSession.php");
require_once("lib/maintenance.php"); check_maintenance();
require_once("lib/csrf.php");
require_once("lib/storage.php");
require_once("models/Game.php");
require_once("models/GameStorage.php");

csrf_validate_request();

$gameId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$gameResult = $gameId > 0 ? Game::getByIdForWrite($gameId, $user['id']) : null;
if (!$gameResult || !$gameResult->num_rows) {
  redirect("/games");
}

$key = isset($_POST['key']) && is_string($_POST['key']) ? storage_clean_key($_POST['key']) : '';
if ($key === '') {
  redirect("/games/$gameId", ["tab" => "storage", "storage_error" => "invalid_key"]);
}

$rawValue = isset($_POST['value']) && is_string($_POST['value']) ? trim($_POST['value']) : '';
$decodedValue = json_decode($rawValue, false);
if ($rawValue === '' || json_last_error() !== JSON_ERROR_NONE) {
  redirect("/games/$gameId", ["tab" => "storage", "storage_error" => "invalid_value"]);
}
$encoded = storage_value_encode($decodedValue);
if ($encoded === null) {
  redirect("/games/$gameId", ["tab" => "storage", "storage_error" => "invalid_value"]);
}
$size = strlen($encoded);
if ($size > STORAGE_VALUE_MAX_BYTES) {
  redirect("/games/$gameId", ["tab" => "storage", "storage_error" => "value_too_large"]);
}

$existing = GameStorage::getRow($gameId, $key);
if ($existing === null && GameStorage::countByGame($gameId) >= STORAGE_MAX_GAME_KEYS) {
  redirect("/games/$gameId", ["tab" => "storage", "storage_error" => "limit_reached"]);
}

$isPublic = !empty($_POST['is_public']);
GameStorage::set($gameId, $key, $encoded, $size, $isPublic);

redirect("/games/$gameId", ["tab" => "storage", "storage_saved" => "key"]);
