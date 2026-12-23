<?php
require_once(__DIR__ . '/request.php');

/**
 * Start the PHP session with hardened cookie parameters.
 */
function app_session_start(): void {
  if (session_status() === PHP_SESSION_ACTIVE || session_status() === PHP_SESSION_DISABLED) {
    return;
  }
  ini_set('session.use_strict_mode', '1');
  ini_set('session.use_only_cookies', '1');
  $options = app_cookie_options(0, true);
  $options['lifetime'] = 0;
  unset($options['expires']);
  session_set_cookie_params($options);
  session_start();
}
