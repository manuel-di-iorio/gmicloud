<?php
$apiMode = true;
require_once("../lib/db.php");
require_once("../lib/rateLimit.php");

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] !== "POST") {
  api_reply_error("Request method not allowed", "MethodNotAllowed", 405);
}

check_rate_limit('player_login_start', 30, 60);

$sessionToken = bin2hex(random_bytes(32));

global $db;
$db->query("DELETE FROM player_login_sessions WHERE created_at < DATE_SUB(NOW(), INTERVAL 10 MINUTE)");
$ins = $db->prepare("INSERT INTO player_login_sessions (session_token) VALUES (?)");
$ins->bind_param("s", $sessionToken);
$ins->execute();
$ins->close();

echo json_encode(["status" => 200, "session_token" => $sessionToken]);
