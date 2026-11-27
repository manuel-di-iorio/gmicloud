#!/usr/bin/env node
// Validates sdk/spec/fixtures/*.json against the rules in sdk/PROTOCOL.md.
// Every SDK implementation is expected to reproduce these values.

import { readFileSync, readdirSync } from 'node:fs';
import { createHash } from 'node:crypto';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.join(path.dirname(fileURLToPath(import.meta.url)), '..');
const fixturesDir = path.join(root, 'sdk', 'spec', 'fixtures');

const sha1 = (value) => createHash('sha1').update(value, 'utf8').digest('hex');
const base64 = (value) => Buffer.from(value, 'utf8').toString('base64');
const isBase64 = (value) =>
  typeof value === 'string' && value.length > 0 && Buffer.from(value, 'base64').toString('base64') === value;

const failures = [];
let checks = 0;

function check(condition, label) {
  checks += 1;
  if (!condition) failures.push(label);
}

function signScore(payload, secret, includeLeaderboard, tags) {
  let canonical = `game=${payload.game}`;
  if (includeLeaderboard) canonical += `&leaderboard_id=${payload.leaderboard_id}`;
  if (tags) canonical += `&tags=${tags}`;
  canonical += `&score=${payload.score}&player=${payload.player_base64 ?? payload.player}`;
  return { canonical, hash: sha1(canonical + secret) };
}

const files = readdirSync(fixturesDir).filter((name) => name.endsWith('.json')).sort();
check(files.length > 0, 'no fixtures found');

for (const file of files) {
  const fixture = JSON.parse(readFileSync(path.join(fixturesDir, file), 'utf8'));
  const label = file;

  switch (fixture.kind) {
    case 'score.submit': {
      const p = fixture.params;
      check(base64(p.player) === p.player_base64, `${label}: player_base64 does not encode player`);
      const expected = signScore(
        p,
        fixture.secret,
        p.leaderboard_id !== undefined,
        p.tags || null
      );
      check(expected.canonical === fixture.canonical, `${label}: canonical string mismatch`);
      check(expected.hash === fixture.hash, `${label}: hash mismatch`);
      const body =
        expected.canonical.replace(
          `player=${p.player_base64}`,
          `player=${encodeURIComponent(p.player_base64)}`
        ) + `&hash=${fixture.hash}`;
      check(body === fixture.body, `${label}: form body mismatch`);
      const sentPlayer = new URLSearchParams(fixture.body).get('player');
      check(sentPlayer === p.player_base64, `${label}: form body loses the raw Base64 player`);
      if (p.player_base64.includes('+')) {
        check(fixture.body.includes('%2B'), `${label}: "+" must be percent-encoded in the body`);
      }
      check(fixture.response.status === 200, `${label}: unexpected response status`);
      break;
    }
    case 'score.list': {
      const p = fixture.params;
      const canonical = `game=${p.game}&leaderboard_id=${p.leaderboard_id}`;
      check(canonical === fixture.canonical, `${label}: canonical string mismatch`);
      check(sha1(canonical + fixture.secret) === fixture.hash, `${label}: hash mismatch`);
      check(fixture.query.includes(`hash=${fixture.hash}`), `${label}: query misses the hash`);
      check(fixture.query.includes(`limit=${p.limit}`), `${label}: query misses the limit`);
      break;
    }
    case 'sync.batch': {
      const operations = fixture.operations;
      check(Array.isArray(operations) && operations.length > 0, `${label}: no operations`);
      check(operations.length <= fixture.max_operations, `${label}: batch over the limit`);
      check(new Set(operations.map((op) => op.op_id)).size === operations.length, `${label}: duplicate op_id`);
      for (const op of operations) {
        const p = op.payload;
        check(op.type === 'score.submit', `${label}: unsupported operation type`);
        check(p.game > 0, `${label}: invalid game in payload`);
        check(!p.player.includes('%'), `${label}: JSON payload must not percent-encode player`);
        check(isBase64(p.player), `${label}: payload player is not raw Base64`);
        const expected = signScore(p, fixture.secret, p.leaderboard_id !== undefined, p.tags || null);
        check(expected.canonical === op.canonical, `${label}: payload canonical mismatch`);
        check(expected.hash === p.hash, `${label}: payload hash mismatch`);
      }
      break;
    }
    case 'login.flow': {
      check(/^[a-f0-9]{64}$/.test(fixture.session_token), `${label}: session token is not 64 hex chars`);
      check(fixture.login_start.session_token === fixture.session_token, `${label}: login-start token mismatch`);
      check(fixture.check_session_pending.logged === false, `${label}: pending poll must not be logged`);
      check(fixture.check_session_logged.logged === true, `${label}: completed poll must be logged`);
      check(typeof fixture.check_session_logged.token === 'string', `${label}: missing player token`);
      check(fixture.check_token_valid.valid === true, `${label}: valid token fixture`);
      check(fixture.check_token_invalid.valid === false, `${label}: invalid token fixture`);
      check(fixture.poll_interval_seconds === 3, `${label}: poll interval must be 3 seconds`);
      check(fixture.max_polls === 60, `${label}: poll count must be 60`);
      break;
    }
    case 'error': {
      check(fixture.status === fixture.response.status, `${label}: error status mismatch`);
      check(typeof fixture.response.code === 'string' && fixture.response.code.length > 0, `${label}: missing error code`);
      check(typeof fixture.response.message === 'string', `${label}: missing error message`);
      break;
    }
    default:
      failures.push(`${label}: unknown fixture kind "${fixture.kind}"`);
  }
}

if (failures.length > 0) {
  console.error(`SDK conformance failed (${failures.length} of ${checks} checks):`);
  for (const failure of failures) console.error(`  - ${failure}`);
  process.exit(1);
}

console.log(`SDK conformance passed: ${checks} checks across ${files.length} fixtures.`);
