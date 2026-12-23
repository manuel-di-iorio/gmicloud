<?php
require_once("lib/config.php");
require_once("lib/getLang.php");
require_once("lib/request.php");

$go = $_GET["go"] ?? "";
$lang = $_GET["lang"] ?? "";

if (!in_array($lang, $availableLangs) || !is_string($go) || strlen($go) < 1 || $go[0] !== "/" || (strlen($go) > 1 && $go[1] === "/")) {
  redirect("/");
  exit;
}

// Sanitize go: strip CRLF characters and canonicalize legacy paths
$go = str_replace(["\r", "\n"], "", $go);
if (function_exists("canonicalize_url")) {
  $go = canonicalize_url($go);
}
if (!is_string($go) || strlen($go) < 1 || $go[0] !== "/" || (strlen($go) > 1 && $go[1] === "/")) {
  redirect("/");
  exit;
}

setcookie("lang", $lang, app_cookie_options(time() + 60 * 60 * 24 * 365, true));

redirect("" . $go);
exit;
