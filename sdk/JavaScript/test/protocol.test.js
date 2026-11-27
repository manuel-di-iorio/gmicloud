'use strict';

const assert = require('node:assert');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const {
  GmiCloud,
  base64Encode,
  buildListHash,
  buildScoreRequest,
  formatScore,
  percentEncode,
  sha1Hex,
} = require('../src/gmi-cloud');

if (!globalThis.crypto) globalThis.crypto = require('node:crypto').webcrypto;

const fixtures = path.join(__dirname, '..', '..', 'spec', 'fixtures');
const load = (name) => JSON.parse(fs.readFileSync(path.join(fixtures, name), 'utf8'));

function memoryStorage() {
  const values = new Map();
  return {
    getItem: (key) => (values.has(key) ? values.get(key) : null),
    setItem: (key, value) => values.set(key, String(value)),
    removeItem: (key) => values.delete(key),
  };
}

(async () => {
  const submit = load('submit_public.json');
  const params = submit.params;
  const request = await buildScoreRequest(
    submit.secret,
    params.game,
    params.leaderboard_id,
    params.tags,
    params.score,
    params.player
  );
  assert.strictEqual(request.signed, submit.canonical, 'canonical string');
  assert.strictEqual(request.hash, submit.hash, 'score hash');
  assert.strictEqual(request.body, submit.body, 'form body');
  assert.strictEqual(request.playerBase64, params.player_base64, 'player Base64');
  assert.ok(request.body.includes('%2B'), 'plus must be percent-encoded');
  assert.ok(!request.body.includes('player=fn5+&'), 'raw plus must not reach the form');

  assert.strictEqual(formatScore(1337.0), '1337');
  assert.strictEqual(formatScore(12.5), '12.5');
  assert.strictEqual(await sha1Hex('hello'), 'aaf4c61ddcc5e8a2dabede0f3b482cd9aea9434d');
  assert.strictEqual(base64Encode('fn5+'), 'Zm41Kw==');
  assert.strictEqual(percentEncode('fn5+'), 'fn5%2B');
  assert.strictEqual(percentEncode('UGxheWVyIE9uZQ=='), 'UGxheWVyIE9uZQ%3D%3D');

  const list = load('list_private.json');
  assert.strictEqual(
    await buildListHash(list.secret, list.params.game, list.params.leaderboard_id),
    list.hash
  );

  const sync = load('sync_batch.json');
  assert.ok(sync.operations.length <= sync.max_operations);
  for (const operation of sync.operations) {
    const payload = operation.payload;
    const player = Buffer.from(payload.player, 'base64').toString('utf8');
    const signed = await buildScoreRequest(
      sync.secret,
      payload.game,
      payload.leaderboard_id,
      payload.tags,
      payload.score,
      player
    );
    assert.strictEqual(signed.signed, operation.canonical);
    assert.strictEqual(signed.hash, payload.hash);
    assert.ok(!payload.player.includes('%'));
  }

  const storage = memoryStorage();
  const cloud = new GmiCloud({ gameId: 1, secret: 'test', storage: storage });
  cloud.token = 'token-value';
  cloud.username = 'Player One';
  cloud.userId = 42;
  assert.strictEqual(cloud.saveToken(), true);
  const restored = new GmiCloud({ gameId: 1, secret: 'test', storage: storage });
  assert.strictEqual(restored.loggedIn, true);
  assert.deepStrictEqual(restored.sessionData(), {
    token: 'token-value',
    username: 'Player One',
    user_id: 42,
  });
  restored.clearToken();
  assert.strictEqual(storage.getItem('gmi_cloud_player'), null);

  // Verify the UMD path used by a plain <script> tag, without CommonJS.
  const source = fs.readFileSync(path.join(__dirname, '..', 'src', 'gmi-cloud.js'), 'utf8');
  const context = {
    console,
    TextEncoder,
    btoa,
    crypto: globalThis.crypto || require('node:crypto').webcrypto,
    setTimeout,
    clearTimeout,
    AbortController,
    window: { open: () => {} },
  };
  context.globalThis = context;
  vm.runInNewContext(source, context, { filename: 'gmi-cloud.js' });
  assert.strictEqual(typeof context.GmiCloud, 'function');
  assert.strictEqual(typeof context.GmiCloudSDK.buildScoreRequest, 'function');
  assert.strictEqual(
    await context.GmiCloudSDK.sha1Hex('hello'),
    'aaf4c61ddcc5e8a2dabede0f3b482cd9aea9434d'
  );

  console.log('JavaScript protocol checks passed');
})().catch((error) => {
  console.error(error);
  process.exitCode = 1;
});
