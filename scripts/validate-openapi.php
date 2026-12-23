<?php
// CLI validator for the OpenAPI 3.1 specification (single source: lib/OpenApiSpec.php).
// Usage: php scripts/validate-openapi.php [host]
$root = dirname(__DIR__);
require $root . '/lib/OpenApiSpec.php';

$host = $argv[1] ?? 'http://localhost:8080';
$spec = OpenApiSpec::build($host);
$routes = require $root . '/routes/api.php';
$errors = OpenApiSpec::validate($spec, $routes, $host);

if (!empty($errors)) {
  fwrite(STDERR, "OpenAPI validation failed:\n - " . implode("\n - ", $errors) . "\n");
  exit(1);
}

$operationCount = 0;
foreach ($spec['paths'] as $operations) {
  foreach ($operations as $method => $op) {
    if (is_array($op) && isset($op['operationId'])) {
      $operationCount++;
    }
  }
}
echo "OpenAPI OK: " . count($spec['paths']) . " paths, " . $operationCount . " operations, "
  . count($spec['components']['schemas']) . " schemas\n";
