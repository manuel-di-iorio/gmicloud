<?php
declare(strict_types=1);

if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__));
}

chdir(ROOT_PATH);

require_once __DIR__ . '/Support/urls.php';
require_once __DIR__ . '/Request.php';
require_once __DIR__ . '/Route.php';
require_once __DIR__ . '/Router.php';

// Last-resort safety net: rewrite any legacy Location header emitted by an
// older controller to its canonical URL before the response is sent.
header_register_callback(static function (): void {
    $location = null;
    foreach (headers_list() as $header) {
        if (stripos($header, 'Location:') === 0) {
            $location = trim(substr($header, 9));
        }
    }
    if ($location === null || !function_exists('canonicalize_url')) {
        return;
    }
    $canonical = canonicalize_url($location);
    if ($canonical === $location) {
        return;
    }
    $status = http_response_code();
    header_remove('Location');
    header('Location: ' . $canonical, true, is_int($status) ? $status : 302);
});
