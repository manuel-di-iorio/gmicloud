<?php

// Check if the user is logged in
if (!isset($user)) {
  // Store the go path (canonical, relative only)
  $go = $_SERVER["REQUEST_URI"] ?? "/";
  $go = str_replace(["\r", "\n"], "", $go);
  if (function_exists("canonicalize_url")) {
    $go = canonicalize_url($go);
  }
  if (!is_string($go) || strlen($go) < 1 || $go[0] !== "/" || (strlen($go) > 1 && $go[1] === "/")) {
    $go = "/";
  }
  if (function_exists("redirect")) {
    redirect("/login", ["go" => $go]);
  }
  header("Location: /login?go=" . urlencode($go));
  exit;
}
