<?php
// GET /llms.txt and /llms-full.txt - machine-readable documentation index and
// concatenated corpus for agents. Markdown is canonical in English.
require_once(__DIR__ . '/lib/config.php');
require_once(__DIR__ . '/lib/OpenApiSpec.php');

$gmiLlmsRoute = $GLOBALS['gmi_route']['name'] ?? '';
$gmiLlmsFull = ($gmiLlmsRoute === 'llms-full.txt');
$gmiLlmsHost = rtrim((string)($config['host'] ?? ''), '/');
$gmiLlmsBase = $gmiLlmsHost !== '' ? $gmiLlmsHost : '';

header('Content-Type: text/markdown; charset=utf-8');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=300');

$spec = OpenApiSpec::build($config['host'] ?? '');
$docFiles = [
  'authentication.md' => 'Authentication',
  'tokens.md' => 'Account API tokens and scopes',
  'agent-quickstart.md' => 'Agent quickstart',
  'errors.md' => 'Errors, rate limits and environments',
  'storage.md' => 'Storage (Game Storage and Player Storage)',
];

$endpointLines = [];
foreach ($spec['paths'] as $path => $operations) {
  foreach ($operations as $method => $operation) {
    if (!is_array($operation) || !isset($operation['operationId'])) {
      continue;
    }
    $methodUpper = strtoupper((string)$method);
    $summary = $operation['summary'] ?? '';
    $endpointLines[] = '- `' . $methodUpper . ' ' . $path . '` - ' . $summary . ' (`' . $operation['operationId'] . '`)';
  }
}
$endpointIndex = implode("\n", $endpointLines);

$index = "# GMI Scores API\n\n"
  . "> REST API for GMI Scores: score submission and leaderboard reads for game clients, player authentication, "
  . "and scoped account API tokens for agents and automation. Canonical documentation is in English.\n\n"
  . "Base URL: " . ($gmiLlmsBase !== '' ? $gmiLlmsBase : 'https://gmicloud.altervista.org') . "/api/v1\n\n"
  . "## Machine-readable documentation\n\n"
  . "- [OpenAPI 3.1 specification](" . ($gmiLlmsBase !== '' ? $gmiLlmsBase : '') . "/openapi.json): complete paths, schemas, security schemes and examples. This is the contract.\n"
  . "- [Swagger UI](" . ($gmiLlmsBase !== '' ? $gmiLlmsBase : '') . "/docs/api): interactive API explorer, self-hosted.\n"
  . "- [Full agent documentation](" . ($gmiLlmsBase !== '' ? $gmiLlmsBase : '') . "/llms-full.txt): concatenated Markdown for ingestion.\n"
  . "- [Agent quickstart](" . ($gmiLlmsBase !== '' ? $gmiLlmsBase : '') . "/docs/api/agent-quickstart.md): first requests with cURL, Python and JavaScript.\n"
  . "- [Authentication](" . ($gmiLlmsBase !== '' ? $gmiLlmsBase : '') . "/docs/api/authentication.md): game hash, player token and Bearer API token.\n"
  . "- [API tokens](" . ($gmiLlmsBase !== '' ? $gmiLlmsBase : '') . "/docs/api/tokens.md): scopes, expiry, renewal and revocation.\n"
  . "- [Errors and rate limits](" . ($gmiLlmsBase !== '' ? $gmiLlmsBase : '') . "/docs/api/errors.md): error codes, limits and test/production.\n"
  . "- [Storage](" . ($gmiLlmsBase !== '' ? $gmiLlmsBase : '') . "/docs/api/storage.md): Game Storage and Player Storage keys, limits and examples.\n"
  . "- [SDK protocol](" . ($gmiLlmsBase !== '' ? $gmiLlmsBase : '') . "/sdk/PROTOCOL.md): signing rules shared by all game SDKs.\n\n"
  . "## Authentication at a glance\n\n"
  . "- Game clients: signed requests with `sha1(signed_string + client_secret)` (Base64 player name, URL-encoded in forms).\n"
  . "- Players: opaque player token from `/player-auth/sessions` and `/player-auth/discord/login`.\n"
  . "- Agents and automation: account API token from Settings > API tokens, sent as `Authorization: Bearer gmi_...`. Tokens are hashed at rest, never returned twice, expire after at most 90 days, and can be renewed with `POST /api/v1/tokens/renew`.\n\n"
  . "## Scopes\n\n"
  . "Read: `games:read`, `scores:read`, `leaderboards:read`, `analytics:read`, `players:read`, `teams:read`, `storage:read`. "
  . "Write: `games:write`, `leaderboards:write`, `scores:write`, `players:write`, `teams:write`, `storage:write`. "
  . "Read-only tokens never expose `client_secret`. Destructive writes need an explicit `confirm` value and are audited.\n\n"
  . "## Endpoints\n\n" . $endpointIndex . "\n\n"
  . "## Rules for agents\n\n"
  . "- Never put tokens in URLs, logs, screenshots or source control. Use the `Authorization` header.\n"
  . "- Use `env=test` while developing and `env=production` for real scores.\n"
  . "- Handle `429` with `Retry-After` and exponential backoff.\n"
  . "- Renew a token before its 90-day expiry and store the new token safely.\n"
  . "- `.php` legacy paths and `/api/internal/*` exist for compatibility only and are outside the public specification.\n";

if (!$gmiLlmsFull) {
  echo $index;
  exit;
}

$full = $index . "\n\n---\n\n# Full documentation\n\n";
foreach ($docFiles as $file => $title) {
  $path = __DIR__ . '/docs/api/' . $file;
  if (!is_file($path)) {
    continue;
  }
  $full .= "# " . $title . "\n\n" . rtrim((string)file_get_contents($path)) . "\n\n---\n\n";
}

$protocolPath = __DIR__ . '/sdk/PROTOCOL.md';
if (is_file($protocolPath)) {
  $full .= "# SDK Protocol\n\n" . rtrim((string)file_get_contents($protocolPath)) . "\n\n---\n\n";
}

echo $full;
