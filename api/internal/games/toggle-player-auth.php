<?php
require_once("../../../lib/db.php");
require_once("../../../lib/csrf.php");
require_once("../../../models/Game.php");

header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] !== "POST") {
  api_reply_error("Request method not allowed", "MethodNotAllowed", 405);
}

csrf_validate_request();

if (!isset($_POST["id"]) || !isset($_POST["enabled"])) {
  api_reply_error("Missing parameters", "ValidationError", 400);
}

$gameId = (int)$_POST["id"];
$enabled = $_POST["enabled"] === "1";
$name = isset($_POST["name"]) ? trim((string)$_POST["name"]) : null;

if (!isset($user)) {
  api_reply_error("Not authenticated", "AuthenticationError", 401);
}

$gameResult = Game::getByIdForWrite($gameId, (int)$user["id"]);
if (!$gameResult || !$gameResult->num_rows) {
  api_reply_error("Game not found", "NotFoundError", 404);
}

if ($name !== null && strlen($name) > 100) {
  api_reply_error("Game name too long", "ValidationError", 400);
}

if ($name !== null && strlen($name) > 0) {
  Game::renameWithAccess($gameId, (int)$user["id"], $name);
}
Game::setRequirePlayerAuth($gameId, (int)$user["id"], $enabled);

echo json_encode(["status" => 200, "message" => "Updated successfully"]);
