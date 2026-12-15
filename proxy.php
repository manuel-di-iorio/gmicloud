<?php
declare(strict_types=1);

$path = $_GET['path'] ?? '';
$method = strtoupper((string) ($_GET['_method'] ?? $_POST['_method'] ?? 'GET'));

// 1. Shape
if (!is_string($path)
    || $path === ''
    || str_contains($path, "\0")
    || str_contains($path, '\\')
    || str_contains($path, '//')
    || stripos($path, '%00') !== false) {
    http_response_code(404);
    exit;
}
if (!str_starts_with($path, 'api/') || !str_ends_with($path, '.php')) {
    http_response_code(404);
    exit;
}

// 2. No traversal (also after the single decode applied by PHP to $_GET)
if (preg_match('#(^|/)\.\.?(/|$)#', $path)) {
    http_response_code(404);
    exit;
}

// 3. Containment with realpath
$root = realpath(__DIR__ . '/api');
$file = realpath(__DIR__ . '/' . $path);
if ($root === false || $file === false
    || !str_starts_with($file, $root . DIRECTORY_SEPARATOR)
    || !is_file($file) || !is_readable($file)) {
    http_response_code(404);
    exit;
}

// 4. Explicit allowlist
$allowed = require __DIR__ . '/app/Api/legacy-manifest.php';
$rel = str_replace('\\', '/', substr($file, strlen(__DIR__) + 1));
if (!in_array($rel, $allowed, true)) {
    http_response_code(404);
    exit;
}

// 5. Method
if (!in_array($method, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'], true)) {
    http_response_code(405);
    exit;
}

// 6. Form body only. Never touch JSON or multipart bodies.
$contentType = (string) ($_SERVER['CONTENT_TYPE'] ?? '');
if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)
    && stripos($contentType, 'application/x-www-form-urlencoded') !== false) {
    $raw = file_get_contents('php://input');
    if (is_string($raw) && $raw !== '') {
        parse_str($raw, $_POST);
    }
}

// 7. Clean subrequest
$prev = [
    $_SERVER['REQUEST_METHOD'] ?? null,
    $_SERVER['SCRIPT_NAME'] ?? null,
    $_SERVER['PHP_SELF'] ?? null,
    $_SERVER['SCRIPT_FILENAME'] ?? null,
    getcwd() ?: null,
];
$prevGet = $_GET;
$prevApiPath = $GLOBALS['gmi_api_path'] ?? null;

$_SERVER['REQUEST_METHOD'] = $method;
$_SERVER['SCRIPT_NAME'] = '/' . $rel;
$_SERVER['PHP_SELF'] = '/' . $rel;
$_SERVER['SCRIPT_FILENAME'] = $file;
$GLOBALS['gmi_api_path'] = '/' . $rel;
unset($_GET['path'], $_GET['_method']);

try {
    chdir(dirname($file));
    require $file;
} finally {
    if ($prev[4] !== null) {
        chdir((string) $prev[4]);
    }
    if ($prev[0] !== null) {
        $_SERVER['REQUEST_METHOD'] = $prev[0];
    }
    if ($prev[1] !== null) {
        $_SERVER['SCRIPT_NAME'] = $prev[1];
    }
    if ($prev[2] !== null) {
        $_SERVER['PHP_SELF'] = $prev[2];
    }
    if ($prev[3] !== null) {
        $_SERVER['SCRIPT_FILENAME'] = $prev[3];
    }
    $_GET = $prevGet;
    if ($prevApiPath === null) {
        unset($GLOBALS['gmi_api_path']);
    } else {
        $GLOBALS['gmi_api_path'] = $prevApiPath;
    }
}
