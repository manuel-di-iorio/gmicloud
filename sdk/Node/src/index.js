'use strict';

const { GmiCloud, PRODUCTION_HOST, LOCALHOST_HOST, openBrowser } = require('./client');
const {
  MAX_SYNC_BATCH,
  PROTOCOL_VERSION,
  base64Encode,
  buildListHash,
  buildScoreRequest,
  formatScore,
  percentEncode,
  sha1Hex,
} = require('./protocol');

module.exports = {
  GmiCloud,
  PRODUCTION_HOST,
  LOCALHOST_HOST,
  openBrowser,
  PROTOCOL_VERSION,
  MAX_SYNC_BATCH,
  base64Encode,
  percentEncode,
  formatScore,
  sha1Hex,
  buildScoreRequest,
  buildListHash,
};
