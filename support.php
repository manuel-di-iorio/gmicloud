<?php
$params = $_GET;
unset($params["tab"]);
if (function_exists("redirect")) {
  redirect("/admin/support", $params, 302);
}
$target = "/admin/support" . ($params ? "?" . http_build_query($params) : "");
header("Location: " . $target, true, 302);
exit;
