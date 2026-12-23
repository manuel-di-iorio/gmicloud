// Copy the self-hosted Swagger UI assets from node_modules/swagger-ui-dist
// into assets/vendor/swagger-ui so /docs/api never depends on a CDN.
import { cpSync, existsSync, mkdirSync, rmSync } from 'node:fs';
import path from 'node:path';

const root = process.cwd();
const src = path.join(root, 'node_modules/swagger-ui-dist');
const dest = path.join(root, 'assets/vendor/swagger-ui');

if (!existsSync(src)) {
  console.error('[build:swagger] node_modules/swagger-ui-dist is missing. Run npm ci first.');
  process.exit(1);
}

rmSync(dest, { recursive: true, force: true });
mkdirSync(dest, { recursive: true });

const files = [
  'swagger-ui-bundle.js',
  'swagger-ui-standalone-preset.js',
  'swagger-ui.css',
  'favicon-16x16.png',
  'favicon-32x32.png',
  'oauth2-redirect.html',
  'LICENSE',
  'NOTICE',
];

for (const file of files) {
  const from = path.join(src, file);
  if (!existsSync(from)) {
    console.error(`[build:swagger] missing file: ${file}`);
    process.exit(1);
  }
  cpSync(from, path.join(dest, file));
}

console.log(`[build:swagger] copied ${files.length} files to assets/vendor/swagger-ui`);
