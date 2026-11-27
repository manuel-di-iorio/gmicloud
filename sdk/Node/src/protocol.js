'use strict';

const crypto = require('node:crypto');

const PROTOCOL_VERSION = '1.0.0';
const MAX_SYNC_BATCH = 20;

function base64Encode(value) {
  return Buffer.from(String(value == null ? '' : value), 'utf8').toString('base64');
}

// Strict application/x-www-form-urlencoded encoding. encodeURIComponent leaves
// !'()* alone, so those are escaped too; + in Base64 always becomes %2B.
function percentEncode(value) {
  return encodeURIComponent(String(value == null ? '' : value)).replace(/[!'()*]/g, (char) =>
    '%' + char.charCodeAt(0).toString(16).toUpperCase()
  );
}

function formatScore(value) {
  if (typeof value === 'number') {
    if (!Number.isFinite(value)) throw new TypeError('score must be a finite number');
    return Number.isInteger(value) ? String(value) : String(value);
  }
  return String(value == null ? '' : value);
}

function sha1Hex(value) {
  return crypto.createHash('sha1').update(value, 'utf8').digest('hex');
}

function buildScoreRequest(secret, gameId, leaderboardId, tags, score, playerName) {
  const scoreText = formatScore(score);
  const playerBase64 = base64Encode(playerName);

  let signed = `game=${Number(gameId)}`;
  let body = signed;
  if (leaderboardId !== undefined && leaderboardId !== null) {
    const part = `&leaderboard_id=${Number(leaderboardId)}`;
    signed += part;
    body += part;
  }
  const tagsText = tags == null ? '' : String(tags);
  if (tagsText) {
    signed += `&tags=${tagsText}`;
    body += `&tags=${percentEncode(tagsText)}`;
  }
  signed += `&score=${scoreText}&player=${playerBase64}`;
  body += `&score=${scoreText}&player=${percentEncode(playerBase64)}`;

  const hash = sha1Hex(signed + secret);
  body += `&hash=${hash}`;
  return { signed, hash, body, scoreText, playerBase64 };
}

function buildListHash(secret, gameId, leaderboardId) {
  return sha1Hex(`game=${Number(gameId)}&leaderboard_id=${Number(leaderboardId)}${secret}`);
}

module.exports = {
  PROTOCOL_VERSION,
  MAX_SYNC_BATCH,
  base64Encode,
  percentEncode,
  formatScore,
  sha1Hex,
  buildScoreRequest,
  buildListHash,
};
