'use strict';

const crypto = require('node:crypto');
const fs = require('node:fs');
const http = require('node:http');
const https = require('node:https');
const path = require('node:path');
const { spawn } = require('node:child_process');

const {
  MAX_SYNC_BATCH,
  base64Encode,
  buildListHash,
  buildScoreRequest,
  percentEncode,
} = require('./protocol');

const PRODUCTION_HOST = 'https://gmicloud.altervista.org';
const LOCALHOST_HOST = 'http://localhost:8080';
const HTTP_TIMEOUT = 15000;
const HTTP_RETRIES = 2;
const POLL_INTERVAL = 3000;
const MAX_POLLS = 60;

function sleep(ms) {
  return new Promise((resolve) => setTimeout(resolve, ms));
}

function errorResponse(code, message, status = 0, retryable = false) {
  return { ok: false, status, data: {}, error: { code, message, status, retryable } };
}

function isRetryable(code, status) {
  return status === 429 || status >= 500 || ['NetworkError', 'RateLimitExceeded', 'MaintenanceMode'].includes(code);
}

class GmiCloud {
  constructor(options = {}) {
    if (!options.gameId) throw new TypeError('gameId is required');
    if (!options.secret) throw new TypeError('secret is required');
    this.gameId = Number(options.gameId);
    this.secret = options.secret;
    const host = options.environment === 'localhost' ? LOCALHOST_HOST : PRODUCTION_HOST;
    this.apiBase = `${host}/api/v1`;
    this.authBase = `${host}/player-auth`;
    this.timeout = options.timeout || HTTP_TIMEOUT;
    this.retries = options.retries == null ? HTTP_RETRIES : options.retries;
    this.tokenPath = options.tokenPath || null;
    this.token = '';
    this.username = '';
    this.userId = 0;
    this.queue = [];
    this._openBrowser = options.openBrowser || openBrowser;
    if (this.tokenPath) this.loadToken(this.tokenPath);
  }

  get loggedIn() {
    return Boolean(this.token);
  }

  get queuedOperations() {
    return this.queue.length;
  }

  async sendScore(options = {}) {
    const {
      score,
      leaderboardId = null,
      player = '',
      tags = '',
      insertMode = null,
      data = '',
      env = null,
      token = null,
    } = options;

    const playerName = this.loggedIn && token == null ? this.username : player;
    const request = buildScoreRequest(
      this.secret,
      this.gameId,
      leaderboardId,
      tags,
      score,
      playerName
    );

    let body = request.body;
    for (const [key, value] of Object.entries({ insertMode, data, env })) {
      if (value !== null && value !== undefined && String(value) !== '') {
        body += `&${key}=${percentEncode(value)}`;
      }
    }
    const tokenValue = token == null ? this.token : token;
    if (tokenValue) body += `&token=${percentEncode(tokenValue)}`;

    const response = await this.requestWithRetry(
      'POST',
      `${this.apiBase}/scores/add.php`,
      body,
      'application/x-www-form-urlencoded'
    );
    if (!response.ok && response.error && response.error.retryable) {
      this.enqueue(request, score, leaderboardId, tags, insertMode, data, env, tokenValue);
    }
    return response;
  }

  async getScores(options = {}) {
    const { leaderboardId } = options;
    if (leaderboardId == null) throw new TypeError('leaderboardId is required');

    const query = [`game=${this.gameId}`, `leaderboard_id=${Number(leaderboardId)}`];
    for (const [key, value] of Object.entries({
      page: options.page,
      limit: options.limit,
      order: options.order,
      tags: options.tags,
      startTime: options.startTime,
      endTime: options.endTime,
      env: options.env,
    })) {
      if (value !== null && value !== undefined && String(value) !== '') {
        query.push(`${key}=${percentEncode(value)}`);
      }
    }
    if (options.player !== null && options.player !== undefined && String(options.player) !== '') {
      const value = typeof options.player === 'string' ? base64Encode(options.player) : String(options.player);
      query.push(`player=${percentEncode(value)}`);
    }
    if (options.includePlayer) {
      query.push(`includePlayer=${percentEncode(base64Encode(options.includePlayer))}`);
    }
    const token = options.token == null ? this.token : options.token;
    if (token) query.push(`token=${percentEncode(token)}`);
    query.push(`hash=${buildListHash(this.secret, this.gameId, leaderboardId)}`);

    return this.requestWithRetry('GET', `${this.apiBase}/scores/list.php?${query.join('&')}`);
  }

  async login(options = {}) {
    if (this.loggedIn) return { ok: true, status: 200, data: this.sessionData(), error: null };

    const start = await this.requestWithRetry('POST', `${this.authBase}/login-start.php`);
    if (!start.ok) return start;

    const session = String(start.data.session_token || '');
    if (!session) return errorResponse('LoginError', 'No session token returned.', start.status);

    const verificationUrl = `${this.authBase}/discord/login.php?session=${percentEncode(session)}`;
    if (options.openBrowser !== false) this._openBrowser(verificationUrl);

    const pollInterval = options.pollInterval == null ? POLL_INTERVAL : options.pollInterval;
    const maxPolls = options.maxPolls == null ? MAX_POLLS : options.maxPolls;
    for (let attempt = 0; attempt < maxPolls; attempt += 1) {
      await sleep(pollInterval);
      const poll = await this.request(
        'GET',
        `${this.authBase}/check-session.php?session=${percentEncode(session)}`
      );
      if (poll.ok && poll.data.logged) {
        this.token = String(poll.data.token || '');
        this.username = String(poll.data.username || '');
        this.userId = Number(poll.data.user_id || 0);
        if (this.tokenPath) this.saveToken(this.tokenPath);
        return { ok: true, status: poll.status, data: this.sessionData(), error: null };
      }
      if (!poll.ok && poll.error && !poll.error.retryable) return poll;
    }

    return errorResponse('LoginTimeout', 'Login was not completed within 3 minutes.');
  }

  async restoreSession() {
    if (!this.token) return errorResponse('NotLoggedIn', 'No player token.');
    const url = `${this.authBase}/check-token.php?token=${percentEncode(this.token)}&game=${this.gameId}`;
    const response = await this.request('GET', url);
    if (!response.ok) return response;
    if (!response.data.valid || response.data.is_banned) {
      this.clearToken();
      return { ok: true, status: response.status, data: { valid: false }, error: null };
    }
    this.token = String(response.data.token || this.token);
    this.username = String(response.data.username || this.username);
    this.userId = Number(response.data.user_id || this.userId);
    if (this.tokenPath) this.saveToken(this.tokenPath);
    return { ok: true, status: response.status, data: this.sessionData(), error: null };
  }

  async logout() {
    const token = this.token;
    this.clearToken();
    if (!token) return { ok: true, status: 200, data: {}, error: null };
    return this.request('POST', `${this.apiBase}/player-logout.php?token=${percentEncode(token)}`);
  }

  saveToken(filePath = this.tokenPath) {
    if (!filePath) throw new TypeError('token path is required');
    if (!this.token) return;
    fs.mkdirSync(path.dirname(path.resolve(filePath)), { recursive: true });
    fs.writeFileSync(filePath, JSON.stringify(this.sessionData()), 'utf8');
  }

  loadToken(filePath = this.tokenPath) {
    if (!filePath) return false;
    try {
      const data = JSON.parse(fs.readFileSync(filePath, 'utf8'));
      this.token = String(data.token || '');
      this.username = String(data.username || '');
      this.userId = Number(data.user_id || 0);
      return this.loggedIn;
    } catch (error) {
      return false;
    }
  }

  clearToken() {
    this.token = '';
    this.username = '';
    this.userId = 0;
  }

  async sync(operations = null) {
    const batch = operations || this.queue;
    if (!batch.length) return { ok: true, status: 0, data: { results: [] }, error: null };

    const response = await this.requestWithRetry(
      'POST',
      `${this.apiBase}/sync.php`,
      JSON.stringify({ operations: batch.slice(0, MAX_SYNC_BATCH) }),
      'application/json'
    );
    if (!response.ok) return response;

    const results = response.data.results || [];
    for (const entry of results) {
      if (entry.status === 'applied' || entry.status === 'duplicate') {
        this.removeOperation(entry.op_id);
      } else if (entry.status === 'failed') {
        const code = String(entry.error || '');
        if (!['RateLimitExceeded', 'MaintenanceMode'].includes(code) && !code.startsWith('Network')) {
          this.removeOperation(entry.op_id);
        }
      }
    }
    return { ok: true, status: response.status, data: { results }, error: null };
  }

  flushQueue() {
    return this.sync();
  }

  sessionData() {
    return { token: this.token, username: this.username, user_id: this.userId };
  }

  enqueue(request, score, leaderboardId, tags, insertMode, data, env, token) {
    if (this.queue.some((item) => item.payload.hash === request.hash)) return;
    const payload = {
      game: this.gameId,
      score,
      player: request.playerBase64,
      hash: request.hash,
    };
    if (leaderboardId != null) payload.leaderboard_id = Number(leaderboardId);
    if (tags) payload.tags = String(tags);
    for (const [key, value] of Object.entries({ insertMode, data, env })) {
      if (value !== null && value !== undefined && String(value) !== '') payload[key] = String(value);
    }
    if (token) payload.token = token;
    this.queue.push({ op_id: crypto.randomUUID ? crypto.randomUUID().replace(/-/g, '') : crypto.randomBytes(16).toString('hex'), type: 'score.submit', payload });
  }

  removeOperation(opId) {
    this.queue = this.queue.filter((item) => item.op_id !== opId);
  }

  async requestWithRetry(method, url, body = null, contentType = null) {
    let response = errorResponse('NetworkError', 'Request failed.');
    for (let attempt = 0; attempt <= this.retries; attempt += 1) {
      response = await this.request(method, url, body, contentType);
      if (response.ok || !(response.error && response.error.retryable)) return response;
      if (attempt < this.retries) await sleep(750 * 2 ** attempt);
    }
    return response;
  }

  request(method, url, body = null, contentType = null) {
    return new Promise((resolve) => {
      let settled = false;
      const finish = (value) => {
        if (settled) return;
        settled = true;
        resolve(value);
      };

      let parsed;
      try {
        parsed = new URL(url);
      } catch (error) {
        finish(errorResponse('NetworkError', error.message));
        return;
      }
      const transport = parsed.protocol === 'https:' ? https : http;
      const headers = { Accept: 'application/json' };
      if (contentType) headers['Content-Type'] = contentType;
      if (body) headers['Content-Length'] = Buffer.byteLength(body);

      const request = transport.request(
        parsed,
        { method, headers, timeout: this.timeout },
        (response) => {
          const chunks = [];
          response.on('data', (chunk) => chunks.push(chunk));
          response.on('end', () => {
            const status = response.statusCode || 0;
            const text = Buffer.concat(chunks).toString('utf8');
            let data = {};
            if (text) {
              try {
                data = JSON.parse(text);
              } catch (error) {
                finish(errorResponse('InvalidResponse', 'Server returned invalid JSON.', status, status >= 500));
                return;
              }
            }
            const reported = Number(data.status || status);
            if (status >= 400 || reported >= 400) {
              const code = String(data.code || 'HttpError');
              const message = String(data.message || `Request failed with status ${status}.`);
              finish({
                ok: false,
                status,
                data,
                error: { code, message, status, retryable: isRetryable(code, status) },
              });
              return;
            }
            finish({ ok: true, status, data, error: null });
          });
        }
      );

      request.on('timeout', () => request.destroy(new Error('Request timed out')));
      request.on('error', (error) => finish(errorResponse('NetworkError', error.message, 0, true)));
      if (body) request.write(body);
      request.end();
    });
  }
}

function openBrowser(url) {
  const command = process.platform === 'win32' ? 'cmd' : process.platform === 'darwin' ? 'open' : 'xdg-open';
  const args = process.platform === 'win32' ? ['/c', 'start', '', url] : [url];
  try {
    const child = spawn(command, args, { detached: true, stdio: 'ignore' });
    child.unref();
  } catch (error) {
    // The login URL is still returned by the caller; printing it is enough.
  }
}

module.exports = { GmiCloud, PRODUCTION_HOST, LOCALHOST_HOST, openBrowser };
