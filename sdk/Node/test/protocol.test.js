'use strict';

const assert = require('node:assert');
const fs = require('node:fs');
const path = require('node:path');
const {
  buildListHash,
  buildScoreRequest,
  formatScore,
  percentEncode,
} = require('../src');

const fixtures = path.join(__dirname, '..', '..', 'spec', 'fixtures');
const load = (name) => JSON.parse(fs.readFileSync(path.join(fixtures, name), 'utf8'));

const submit = load('submit_public.json');
const params = submit.params;
const request = buildScoreRequest(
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

const list = load('list_private.json');
assert.strictEqual(
  buildListHash(list.secret, list.params.game, list.params.leaderboard_id),
  list.hash
);
assert.ok(list.query.includes(`hash=${list.hash}`));

const sync = load('sync_batch.json');
assert.ok(sync.operations.length <= sync.max_operations);
assert.strictEqual(new Set(sync.operations.map((op) => op.op_id)).size, sync.operations.length);
for (const operation of sync.operations) {
  const payload = operation.payload;
  const player = Buffer.from(payload.player, 'base64').toString('utf8');
  const signed = buildScoreRequest(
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

assert.strictEqual(percentEncode('fn5+'), 'fn5%2B');
assert.strictEqual(percentEncode('UGxheWVyIE9uZQ=='), 'UGxheWVyIE9uZQ%3D%3D');

console.log('Node protocol checks passed');
