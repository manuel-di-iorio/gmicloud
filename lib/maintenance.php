<?php

/**
 * Maintenance mode helpers.
 *
 * Enabled from .env with MAINTENANCE=true (see lib/config.php).
 * Read-only pages keep working and show the banner rendered by includes/layout.php;
 * actions that write data are blocked by calling one of the guards below.
 */

function maintenance_enabled() {
    global $config;
    return !empty($config["maintenance"]);
}

function maintenance_message() {
    global $config;
    $msg = isset($config["maintenanceMessage"]) ? trim((string)$config["maintenanceMessage"]) : "";
    return $msg !== "" ? $msg : "Il portale è in manutenzione.";
}

/**
 * Block a browser action page while maintenance mode is on.
 * Keeps the historical behaviour: redirect back to games.php with a toast.
 */
function check_maintenance() {
    if (!maintenance_enabled()) {
        return;
    }
    if (function_exists("redirect")) {
        redirect("/games", ["error" => maintenance_message()], 303);
    }
    if (!headers_sent()) {
        header("Location: /games?error=" . urlencode(maintenance_message()), true, 303);
    }
    exit;
}

/**
 * Block a JSON API endpoint while maintenance mode is on.
 * Returns 503 + Retry-After so API clients can back off and retry.
 */
function check_maintenance_api() {
    if (!maintenance_enabled()) {
        return;
    }
    if (!headers_sent()) {
        header("Retry-After: 600");
    }
    api_reply_error("Service unavailable: maintenance in progress", "MaintenanceMode", 503);
}
