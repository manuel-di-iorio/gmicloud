<?php
// GET /openapi.json - OpenAPI 3.1 specification generated from lib/OpenApiSpec.php
require_once(__DIR__ . '/lib/config.php');
require_once(__DIR__ . '/lib/OpenApiSpec.php');

header('Content-Type: application/json; charset=utf-8');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=300');

$spec = OpenApiSpec::build($config['host'] ?? '');
echo json_encode($spec, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
