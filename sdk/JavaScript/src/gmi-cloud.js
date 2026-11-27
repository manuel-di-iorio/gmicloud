/*!
 * GMI Cloud SDK for browsers v1.0.0
 * Leaderboards, Discord player login and score sync.
 * Requires fetch, Web Crypto and TextEncoder (modern browsers, HTTPS/localhost).
 */
(function (root, factory) {
  var api = factory();
  if (typeof module === 'object' && module.exports) {
    module.exports = api;
  } else {
    root.GmiCloud = api.GmiCloud;
    root.GmiCloudSDK = api;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this, function () {
  'use strict';

  var PROTOCOL_VERSION = '1.0.0';
  var MAX_SYNC_BATCH = 20;
  var PRODUCTION_HOST = 'https://gmicloud.altervista.org';
  var LOCALHOST_HOST = 'http://localhost:8080';
  var HTTP_TIMEOUT = 15000;
  var HTTP_RETRIES = 2;
  var POLL_INTERVAL = 3000;
  var MAX_POLLS = 60;

  function sleep(ms) {
    return new Promise(function (resolve) {
      setTimeout(resolve, ms);
    });
  }

  function errorResponse(code, message, status, retryable) {
    return {
      ok: false,
      status: status || 0,
      data: {},
      error: {
        code: code,
        message: message,
        status: status || 0,
        retryable: Boolean(retryable),
      },
    };
  }

  function isRetryable(code, status) {
    return status === 429 || status >= 500 ||
      ['NetworkError', 'RateLimitExceeded', 'MaintenanceMode'].indexOf(code) !== -1;
  }

  function utf8Bytes(value) {
    return new TextEncoder().encode(String(value == null ? '' : value));
  }

  function base64Encode(value) {
    var bytes = utf8Bytes(value);
    var binary = '';
    for (var index = 0; index < bytes.length; index += 1) {
      binary += String.fromCharCode(bytes[index]);
    }
    return btoa(binary);
  }

  // Strict application/x-www-form-urlencoded encoding. encodeURIComponent leaves
  // !'()* alone, so those are escaped too; + in Base64 always becomes %2B.
  function percentEncode(value) {
    return encodeURIComponent(String(value == null ? '' : value)).replace(/[!'()*]/g, function (char) {
      return '%' + char.charCodeAt(0).toString(16).toUpperCase();
    });
  }

  function formatScore(value) {
    if (typeof value === 'number') {
      if (!Number.isFinite(value)) throw new TypeError('score must be a finite number');
      return String(value);
    }
    return String(value == null ? '' : value);
  }

  async function sha1Hex(value) {
    var cryptoObject = globalThis.crypto;
    if (!cryptoObject || !cryptoObject.subtle) {
      throw new Error('Web Crypto is not available; use HTTPS or localhost in a modern browser.');
    }
    var digest = await cryptoObject.subtle.digest('SHA-1', utf8Bytes(value));
    var bytes = new Uint8Array(digest);
    var hex = '';
    for (var index = 0; index < bytes.length; index += 1) {
      hex += bytes[index].toString(16).padStart(2, '0');
    }
    return hex;
  }

  async function buildScoreRequest(secret, gameId, leaderboardId, tags, score, playerName) {
    var scoreText = formatScore(score);
    var playerBase64 = base64Encode(playerName);

    var signed = 'game=' + Number(gameId);
    var body = signed;
    if (leaderboardId !== undefined && leaderboardId !== null) {
      var leaderboardPart = '&leaderboard_id=' + Number(leaderboardId);
      signed += leaderboardPart;
      body += leaderboardPart;
    }
    var tagsText = tags == null ? '' : String(tags);
    if (tagsText) {
      signed += '&tags=' + tagsText;
      body += '&tags=' + percentEncode(tagsText);
    }
    signed += '&score=' + scoreText + '&player=' + playerBase64;
    body += '&score=' + scoreText + '&player=' + percentEncode(playerBase64);

    var hash = await sha1Hex(signed + (secret == null ? '' : secret));
    body += '&hash=' + hash;
    return {
      signed: signed,
      hash: hash,
      body: body,
      scoreText: scoreText,
      playerBase64: playerBase64,
    };
  }

  async function buildListHash(secret, gameId, leaderboardId) {
    return sha1Hex('game=' + Number(gameId) + '&leaderboard_id=' + Number(leaderboardId) +
      (secret == null ? '' : secret));
  }

  function createMemoryStorage() {
    var values = new Map();
    return {
      getItem: function (key) {
        return values.has(key) ? values.get(key) : null;
      },
      setItem: function (key, value) {
        values.set(key, String(value));
      },
      removeItem: function (key) {
        values.delete(key);
      },
    };
  }

  function defaultStorage() {
    try {
      if (typeof globalThis.localStorage !== 'undefined' && globalThis.localStorage) {
        var probe = '__gmi_cloud_storage_probe__';
        globalThis.localStorage.setItem(probe, '1');
        globalThis.localStorage.removeItem(probe);
        return globalThis.localStorage;
      }
    } catch (error) {
      // Storage can be blocked by privacy settings or a sandboxed iframe.
    }
    return createMemoryStorage();
  }

  function openBrowser(url) {
    if (typeof globalThis.window !== 'undefined' && typeof globalThis.window.open === 'function') {
      globalThis.window.open(url, '_blank', 'noopener,noreferrer');
      return true;
    }
    return false;
  }

  function randomId() {
    var cryptoObject = globalThis.crypto;
    if (cryptoObject && typeof cryptoObject.randomUUID === 'function') {
      return cryptoObject.randomUUID().replace(/-/g, '');
    }
    if (cryptoObject && typeof cryptoObject.getRandomValues === 'function') {
      var bytes = new Uint8Array(16);
      cryptoObject.getRandomValues(bytes);
      var hex = '';
      for (var index = 0; index < bytes.length; index += 1) {
        hex += bytes[index].toString(16).padStart(2, '0');
      }
      return hex;
    }
    return 'op_' + Date.now().toString(16) + Math.random().toString(16).slice(2);
  }

  class GmiCloud {
    constructor(options) {
      options = options || {};
      if (!options.gameId) throw new TypeError('gameId is required');
      if (!options.secret) throw new TypeError('secret is required');

      this.gameId = Number(options.gameId);
      this.secret = String(options.secret);
      var environment = String(options.environment || 'production').toLowerCase();
      var host = environment === 'localhost' ? LOCALHOST_HOST : PRODUCTION_HOST;
      this.apiBase = host + '/api/v1';
      this.authBase = host + '/player-auth';
      this.timeout = options.timeout || HTTP_TIMEOUT;
      this.retries = options.retries == null ? HTTP_RETRIES : options.retries;
      this.storageKey = options.storageKey || 'gmi_cloud_player';
      this.storage = options.storage === false
        ? null
        : (options.storage === undefined ? defaultStorage() : options.storage);
      this.fetchImpl = options.fetch || (typeof globalThis.fetch === 'function'
        ? globalThis.fetch.bind(globalThis)
        : null);
      this.openBrowser = options.openBrowser === false ? null : (options.openBrowser || openBrowser);

      this.token = '';
      this.username = '';
      this.userId = 0;
      this.queue = [];
      this.lastLoginUrl = '';

      this.loadToken();
    }

    get loggedIn() {
      return Boolean(this.token);
    }

    get queuedOperations() {
      return this.queue.length;
    }

    async sendScore(options) {
      options = options || {};
      var playerName = this.loggedIn && options.token == null ? this.username : (options.player || '');
      var request = await buildScoreRequest(
        this.secret,
        this.gameId,
        options.leaderboardId,
        options.tags,
        options.score,
        playerName
      );

      var body = request.body;
      var optional = {
        insertMode: options.insertMode,
        data: options.data,
        env: options.env,
      };
      Object.keys(optional).forEach(function (key) {
        var value = optional[key];
        if (value !== null && value !== undefined && String(value) !== '') {
          body += '&' + key + '=' + percentEncode(value);
        }
      });
      var tokenValue = options.token == null ? this.token : options.token;
      if (tokenValue) body += '&token=' + percentEncode(tokenValue);

      var response = await this.requestWithRetry(
        'POST',
        this.apiBase + '/scores/add.php',
        body,
        'application/x-www-form-urlencoded'
      );
      if (!response.ok && response.error && response.error.retryable) {
        this.enqueue(request, options, tokenValue);
      }
      return response;
    }

    async getScores(options) {
      options = options || {};
      if (options.leaderboardId == null) throw new TypeError('leaderboardId is required');

      var query = ['game=' + this.gameId, 'leaderboard_id=' + Number(options.leaderboardId)];
      var optional = {
        page: options.page,
        limit: options.limit,
        order: options.order,
        tags: options.tags,
        startTime: options.startTime,
        endTime: options.endTime,
        env: options.env,
      };
      Object.keys(optional).forEach(function (key) {
        var value = optional[key];
        if (value !== null && value !== undefined && String(value) !== '') {
          query.push(key + '=' + percentEncode(value));
        }
      });
      if (options.player !== null && options.player !== undefined && String(options.player) !== '') {
        var playerValue = typeof options.player === 'string'
          ? base64Encode(options.player)
          : String(options.player);
        query.push('player=' + percentEncode(playerValue));
      }
      if (options.includePlayer) {
        query.push('includePlayer=' + percentEncode(base64Encode(options.includePlayer)));
      }
      var token = options.token == null ? this.token : options.token;
      if (token) query.push('token=' + percentEncode(token));
      query.push('hash=' + await buildListHash(this.secret, this.gameId, options.leaderboardId));

      return this.requestWithRetry(
        'GET',
        this.apiBase + '/scores/list.php?' + query.join('&')
      );
    }

    async login(options) {
      options = options || {};
      if (this.loggedIn) {
        return { ok: true, status: 200, data: this.sessionData(), error: null };
      }

      var start = await this.requestWithRetry('POST', this.authBase + '/login-start.php');
      if (!start.ok) return start;

      var session = String(start.data.session_token || '');
      if (!session) {
        return errorResponse('LoginError', 'No session token returned.', start.status);
      }

      this.lastLoginUrl = this.authBase + '/discord/login.php?session=' + percentEncode(session);
      if (options.openBrowser !== false && this.openBrowser) {
        try {
          this.openBrowser(this.lastLoginUrl);
        } catch (error) {
          // The URL remains available in lastLoginUrl.
        }
      }

      var pollInterval = options.pollInterval == null ? POLL_INTERVAL : options.pollInterval;
      var maxPolls = options.maxPolls == null ? MAX_POLLS : options.maxPolls;
      for (var attempt = 0; attempt < maxPolls; attempt += 1) {
        await sleep(pollInterval);
        var poll = await this.request(
          'GET',
          this.authBase + '/check-session.php?session=' + percentEncode(session)
        );
        if (poll.ok && poll.data.logged) {
          this.token = String(poll.data.token || '');
          this.username = String(poll.data.username || '');
          this.userId = Number(poll.data.user_id || 0);
          this.saveToken();
          return { ok: true, status: poll.status, data: this.sessionData(), error: null };
        }
        if (!poll.ok && poll.error && !poll.error.retryable) return poll;
      }

      return errorResponse('LoginTimeout', 'Login was not completed within 3 minutes.');
    }

    async restoreSession() {
      if (!this.token) return errorResponse('NotLoggedIn', 'No player token.');
      var response = await this.request(
        'GET',
        this.authBase + '/check-token.php?token=' + percentEncode(this.token) +
          '&game=' + this.gameId
      );
      if (!response.ok) return response;
      if (!response.data.valid || response.data.is_banned) {
        this.clearToken();
        return { ok: true, status: response.status, data: { valid: false }, error: null };
      }
      this.token = String(response.data.token || this.token);
      this.username = String(response.data.username || this.username);
      this.userId = Number(response.data.user_id || this.userId);
      this.saveToken();
      return { ok: true, status: response.status, data: this.sessionData(), error: null };
    }

    async logout() {
      var token = this.token;
      this.clearToken();
      if (!token) return { ok: true, status: 200, data: {}, error: null };
      return this.request(
        'POST',
        this.apiBase + '/player-logout.php?token=' + percentEncode(token)
      );
    }

    async sync(operations) {
      var batch = operations || this.queue;
      if (!batch.length) {
        return { ok: true, status: 0, data: { results: [] }, error: null };
      }

      // text/plain keeps this CORS-simple; sync.php reads the raw JSON body.
      var response = await this.requestWithRetry(
        'POST',
        this.apiBase + '/sync.php',
        JSON.stringify({ operations: batch.slice(0, MAX_SYNC_BATCH) }),
        'text/plain;charset=UTF-8'
      );
      if (!response.ok) return response;

      var results = response.data.results || [];
      for (var index = 0; index < results.length; index += 1) {
        var entry = results[index];
        if (entry.status === 'applied' || entry.status === 'duplicate') {
          this.removeOperation(entry.op_id);
        } else if (entry.status === 'failed') {
          var code = String(entry.error || '');
          if (['RateLimitExceeded', 'MaintenanceMode'].indexOf(code) === -1 && code.indexOf('Network') !== 0) {
            this.removeOperation(entry.op_id);
          }
        }
      }
      return { ok: true, status: response.status, data: { results: results }, error: null };
    }

    flushQueue() {
      return this.sync();
    }

    saveToken() {
      if (!this.storage || !this.token) return false;
      try {
        this.storage.setItem(this.storageKey, JSON.stringify(this.sessionData()));
        return true;
      } catch (error) {
        return false;
      }
    }

    loadToken() {
      if (!this.storage) return false;
      try {
        var raw = this.storage.getItem(this.storageKey);
        if (!raw) return false;
        var data = JSON.parse(raw);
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
      if (this.storage) {
        try {
          this.storage.removeItem(this.storageKey);
        } catch (error) {
          // Storage can be unavailable in privacy mode.
        }
      }
    }

    sessionData() {
      return { token: this.token, username: this.username, user_id: this.userId };
    }

    enqueue(request, options, token) {
      if (this.queue.some(function (item) {
        return item.payload.hash === request.hash;
      })) return;

      var payload = {
        game: this.gameId,
        score: options.score,
        player: request.playerBase64,
        hash: request.hash,
      };
      if (options.leaderboardId != null) payload.leaderboard_id = Number(options.leaderboardId);
      if (options.tags) payload.tags = String(options.tags);
      ['insertMode', 'data', 'env'].forEach(function (key) {
        if (options[key] !== null && options[key] !== undefined && String(options[key]) !== '') {
          payload[key] = String(options[key]);
        }
      });
      if (token) payload.token = token;

      this.queue.push({
        op_id: randomId(),
        type: 'score.submit',
        payload: payload,
      });
    }

    removeOperation(opId) {
      this.queue = this.queue.filter(function (item) {
        return item.op_id !== opId;
      });
    }

    async requestWithRetry(method, url, body, contentType) {
      var response = errorResponse('NetworkError', 'Request failed.');
      for (var attempt = 0; attempt <= this.retries; attempt += 1) {
        response = await this.request(method, url, body, contentType);
        if (response.ok || !(response.error && response.error.retryable)) return response;
        if (attempt < this.retries) await sleep(750 * 2 ** attempt);
      }
      return response;
    }

    async request(method, url, body, contentType) {
      if (!this.fetchImpl) {
        return errorResponse('NetworkError', 'fetch is not available in this browser.', 0, true);
      }

      var headers = { Accept: 'application/json' };
      if (contentType) headers['Content-Type'] = contentType;

      var controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
      var timer = controller
        ? setTimeout(function () {
            controller.abort();
          }, this.timeout)
        : null;

      try {
        var response = await this.fetchImpl(url, {
          method: method,
          headers: headers,
          body: body == null ? undefined : body,
          mode: 'cors',
          credentials: 'omit',
          signal: controller ? controller.signal : undefined,
        });
        var text = await response.text();
        var data = {};
        if (text) {
          try {
            data = JSON.parse(text);
          } catch (error) {
            return errorResponse(
              'InvalidResponse',
              'Server returned invalid JSON.',
              response.status,
              response.status >= 500
            );
          }
        }

        var reported = Number(data.status == null ? response.status : data.status);
        if (response.status >= 400 || reported >= 400) {
          var code = String(data.code || 'HttpError');
          var message = String(data.message || 'Request failed with status ' + response.status + '.');
          return {
            ok: false,
            status: response.status,
            data: data,
            error: {
              code: code,
              message: message,
              status: response.status,
              retryable: isRetryable(code, response.status),
            },
          };
        }
        return { ok: true, status: response.status, data: data, error: null };
      } catch (error) {
        var networkMessage = error && error.name === 'AbortError'
          ? 'Request timed out.'
          : (error && error.message ? error.message : 'Request failed.');
        return errorResponse('NetworkError', networkMessage, 0, true);
      } finally {
        if (timer !== null) clearTimeout(timer);
      }
    }
  }

  return {
    GmiCloud: GmiCloud,
    PRODUCTION_HOST: PRODUCTION_HOST,
    LOCALHOST_HOST: LOCALHOST_HOST,
    PROTOCOL_VERSION: PROTOCOL_VERSION,
    MAX_SYNC_BATCH: MAX_SYNC_BATCH,
    base64Encode: base64Encode,
    percentEncode: percentEncode,
    formatScore: formatScore,
    sha1Hex: sha1Hex,
    buildScoreRequest: buildScoreRequest,
    buildListHash: buildListHash,
  };
});
