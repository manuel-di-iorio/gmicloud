<?php
// GET /docs/api - self-hosted Swagger UI for /openapi.json
require_once(__DIR__ . '/lib/config.php');

header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=300');

$apiDocsHost = rtrim((string)($config['host'] ?? ''), '/');
$view = 'api-docs';
require __DIR__ . '/pages/api-docs/api-docs.view.php';
