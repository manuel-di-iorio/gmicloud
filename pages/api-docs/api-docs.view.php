<?php
$assetBase = '/assets/vendor/swagger-ui';
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
$nonce = base64_encode(random_bytes(12));
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-$nonce'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; connect-src 'self'; font-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="referrer" content="no-referrer">
  <title>GMI Scores API - Swagger UI</title>
  <link rel="shortcut icon" href="/assets/images/favicon.ico">
  <link rel="stylesheet" href="<?= htmlspecialchars($assetBase, ENT_QUOTES, 'UTF-8') ?>/swagger-ui.css">
  <style>
    html, body { margin: 0; padding: 0; background: #fff; }
    .gmi-docs-bar {
      display: flex; flex-wrap: wrap; align-items: center; gap: .75rem;
      padding: .65rem 1.1rem; background: #0f172a; color: #fff;
      font: 600 14px/1.3 system-ui, -apple-system, "Segoe UI", sans-serif;
    }
    .gmi-docs-bar a { color: #dbeafe; text-decoration: none; padding: .25rem .5rem; border: 1px solid rgba(255,255,255,.25); }
    .gmi-docs-bar a:hover, .gmi-docs-bar a:focus { background: rgba(255,255,255,.12); color: #fff; }
    .gmi-docs-bar__title { margin-right: auto; letter-spacing: .02em; }
    .gmi-docs-note { padding: .5rem 1.1rem; background: #f1f5f9; color: #334155; font: 13px/1.45 system-ui, sans-serif; border-bottom: 1px solid #e2e8f0; }
    .swagger-ui .topbar { display: none; }
  </style>
</head>
<body>
  <div class="gmi-docs-bar">
    <span class="gmi-docs-bar__title">GMI Scores API - OpenAPI 3.1</span>
    <a href="/documentation">Documentation</a>
    <a href="/openapi.json">openapi.json</a>
    <a href="/llms.txt">llms.txt</a>
    <a href="/llms-full.txt">llms-full.txt</a>
  </div>
  <div class="gmi-docs-note">
    Use <strong>Authorize</strong> with <code>Bearer gmi_...</code> to try account endpoints. The token stays in this page memory only and is not saved to storage.
    Machine-readable docs: <a href="/openapi.json">/openapi.json</a>, <a href="/llms.txt">/llms.txt</a>, <a href="/docs/api/agent-quickstart.md">/docs/api/agent-quickstart.md</a>.
  </div>
  <div id="swagger-ui"></div>
  <script nonce="<?= htmlspecialchars($nonce, ENT_QUOTES, 'UTF-8') ?>" src="<?= htmlspecialchars($assetBase, ENT_QUOTES, 'UTF-8') ?>/swagger-ui-bundle.js"></script>
  <script nonce="<?= htmlspecialchars($nonce, ENT_QUOTES, 'UTF-8') ?>" src="<?= htmlspecialchars($assetBase, ENT_QUOTES, 'UTF-8') ?>/swagger-ui-standalone-preset.js"></script>
  <script nonce="<?= htmlspecialchars($nonce, ENT_QUOTES, 'UTF-8') ?>">
    window.addEventListener('load', function () {
      if (typeof SwaggerUIBundle !== 'function') return;
      window.ui = SwaggerUIBundle({
        url: '/openapi.json',
        dom_id: '#swagger-ui',
        deepLinking: true,
        docExpansion: 'list',
        defaultModelsExpandDepth: 1,
        persistAuthorization: false,
        tryItOutEnabled: false,
        presets: [
          SwaggerUIBundle.presets.apis,
          SwaggerUIStandalonePreset
        ],
        layout: 'BaseLayout'
      });
    });
  </script>
</body>
</html>
