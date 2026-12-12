(function () {
  'use strict';

  function escapeHtml(text) {
    return String(text)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function decodeEntities(text) {
    return String(text)
      .replace(/&amp;/g, '&')
      .replace(/&lt;/g, '<')
      .replace(/&gt;/g, '>')
      .replace(/&quot;/g, '"')
      .replace(/&#039;/g, "'");
  }

  function mdToken(kind, bag, html) {
    var index = bag.length;
    bag.push(html);
    return '\u0000' + kind + index + '\u0000';
  }

  function mdRestore(html, codes, links, blocks) {
    return html.replace(/\u0000([CBL])(\d+)\u0000/g, function (_, kind, index) {
      var bag = kind === 'C' ? codes : (kind === 'L' ? links : blocks);
      return bag[Number(index)] || '';
    });
  }

  function safeHref(url) {
    var raw = decodeEntities(url).trim();
    if (/^www\./i.test(raw)) raw = 'https://' + raw;
    if (!/^(https?:\/\/|mailto:)/i.test(raw)) return null;
    if (/[\u0000-\u001F\s<>"']/.test(raw)) return null;
    return escapeHtml(raw);
  }

  function anchor(href, label) {
    return '<a href="' + href + '" target="_blank" rel="noopener noreferrer">' + label + '</a>';
  }

  function trimTrail(url) {
    var clean = url.replace(/[.,;:!?)*_~]+$/, '');
    return { clean: clean, trail: url.slice(clean.length) };
  }

  function extractLinks(html, links) {
    html = html.replace(/!\[([^\]]*)\]\(([^)\s]+)\)/g, function (all, alt, url) {
      var href = safeHref(url);
      if (!href) return all;
      return mdToken('L', links, anchor(href, alt || href));
    });
    html = html.replace(/\[([^\]]+)\]\(([^)\s]+)\)/g, function (all, label, url) {
      var href = safeHref(url);
      if (!href) return all;
      return mdToken('L', links, anchor(href, label));
    });
    html = html.replace(/&lt;(https?:\/\/[^&\s]+)&gt;/gi, function (all, url) {
      var href = safeHref(url);
      if (!href) return all;
      return mdToken('L', links, anchor(href, url));
    });
    html = html.replace(/https?:\/\/[^\s<]+/gi, function (url) {
      var parts = trimTrail(url);
      var href = safeHref(parts.clean);
      if (!href) return url;
      return mdToken('L', links, anchor(href, parts.clean)) + parts.trail;
    });
    html = html.replace(/(^|[\s(])(www\.[^\s<]+)/gi, function (all, pre, url) {
      var parts = trimTrail(url);
      var href = safeHref(parts.clean);
      if (!href) return all;
      return pre + mdToken('L', links, anchor(href, parts.clean)) + parts.trail;
    });
    return html;
  }

  function emphasis(text) {
    return text
      .replace(/\*\*([^*\n]+)\*\*/g, '<strong>$1</strong>')
      .replace(/__([^_\n]+)__/g, '<strong>$1</strong>')
      .replace(/(^|[^*])\*([^*\n]+)\*(?!\*)/g, '$1<em>$2</em>')
      .replace(/(^|\s)_([^_\n]+)_(?=\s|$)/g, '$1<em>$2</em>')
      .replace(/~~([^~\n]+)~~/g, '<s>$1</s>');
  }

  function formatSupportMessage(text) {
    var src = String(text || '').replace(/\r\n/g, '\n').replace(/\r/g, '\n').replace(/\u0000/g, '');
    if (!src) return '';

    var blocks = [];
    src = src.replace(/```[^\n]*\n?([\s\S]*?)```/g, function (_, code) {
      var html = '<pre class="ds-support__pre"><code>' + escapeHtml(code.replace(/\n$/, '')) + '</code></pre>';
      return mdToken('B', blocks, html);
    });

    var html = escapeHtml(src);
    var codes = [];
    html = html.replace(/`([^`\n]+)`/g, function (_, code) {
      return mdToken('C', codes, '<code class="ds-support__code">' + code + '</code>');
    });

    var links = [];
    html = extractLinks(html, links);

    var lines = html.split('\n');
    var out = [];
    var list = null;

    function closeList() {
      if (list) {
        out.push('</' + list + '>');
        list = null;
      }
    }

    lines.forEach(function (line) {
      if (/\u0000B\d+\u0000/.test(line)) {
        closeList();
        line.split(/(\u0000B\d+\u0000)/).forEach(function (part) {
          if (!part) return;
          if (/^\u0000B\d+\u0000$/.test(part)) {
            out.push(mdRestore(part, codes, links, blocks));
            return;
          }
          part = mdRestore(emphasis(part), codes, links, blocks);
          if (part.trim() !== '') out.push('<span class="ds-support__line">' + part + '</span>');
        });
        return;
      }

      line = mdRestore(emphasis(line), codes, links, blocks);

      var heading = line.match(/^(#{1,3})\s+(.+)$/);
      if (heading) {
        closeList();
        var level = heading[1].length + 2;
        out.push('<h' + level + ' class="ds-support__h">' + heading[2] + '</h' + level + '>');
        return;
      }

      var quote = line.match(/^&gt;\s?(.*)$/);
      if (quote) {
        closeList();
        out.push('<blockquote class="ds-support__quote">' + quote[1] + '</blockquote>');
        return;
      }

      var bullet = line.match(/^[-*]\s+(.+)$/);
      if (bullet) {
        if (list !== 'ul') {
          closeList();
          out.push('<ul class="ds-support__list">');
          list = 'ul';
        }
        out.push('<li>' + bullet[1] + '</li>');
        return;
      }

      var numbered = line.match(/^\d+\.\s+(.+)$/);
      if (numbered) {
        if (list !== 'ol') {
          closeList();
          out.push('<ol class="ds-support__list">');
          list = 'ol';
        }
        out.push('<li>' + numbered[1] + '</li>');
        return;
      }

      closeList();
      if (line.trim() === '') {
        out.push('<span class="ds-support__line ds-support__line--empty"></span>');
      } else {
        out.push('<span class="ds-support__line">' + line + '</span>');
      }
    });

    closeList();
    return out.join('');
  }

  window.dsFormatSupportMessage = formatSupportMessage;

  var root = document.getElementById('ds-support-chat');
  if (!root) return;

  var panel = document.getElementById('ds-support-panel');
  var launcher = document.getElementById('ds-support-launcher');
  var closeBtn = document.getElementById('ds-support-close');
  var messagesEl = document.getElementById('ds-support-messages');
  var emptyEl = document.getElementById('ds-support-empty');
  var loadingEl = document.getElementById('ds-support-loading');
  var nameForm = document.getElementById('ds-support-name-form');
  var composer = document.getElementById('ds-support-form');
  var bodyInput = document.getElementById('support_body');
  var nameInput = document.getElementById('support_name');
  var sendBtn = composer ? composer.querySelector('.ds-support__send') : null;
  var unreadEl = document.getElementById('ds-support-unread');
  var errorEl = document.getElementById('ds-support-error');

  var i18n = window.GMI_SUPPORT_I18N || {};
  var csrf = root.getAttribute('data-csrf') || '';
  var loggedIn = root.getAttribute('data-logged-in') === '1';
  var serverUserName = root.getAttribute('data-user-name') || '';
  var logoSrc = root.getAttribute('data-logo') || '/assets/images/logo.svg';

  var KEYS = {
    token: 'gmi_support_token',
    name: 'gmi_support_name',
    lastId: 'gmi_support_last_id'
  };

  var endpoints = {
    start: '/api/support/start.php',
    messages: '/api/support/messages.php',
    send: '/api/support/send.php',
    read: '/api/support/read.php'
  };

  function lsGet(key) {
    try { return window.localStorage.getItem(key) || ''; } catch (e) { return ''; }
  }
  function lsSet(key, value) {
    try { window.localStorage.setItem(key, value); } catch (e) {}
  }
  function lsRemove(key) {
    try { window.localStorage.removeItem(key); } catch (e) {}
  }

  var state = {
    token: lsGet(KEYS.token),
    name: loggedIn ? serverUserName : (lsGet(KEYS.name) || ''),
    lastId: parseInt(lsGet(KEYS.lastId), 10) || 0,
    lastDay: '',
    started: false,
    loading: false,
    open: false,
    unread: 0,
    pollTimer: null,
    inflight: false,
    rendered: {}
  };

  function api(url, opts) {
    opts = opts || {};
    var headers = { 'Accept': 'application/json' };
    if (opts.body) headers['Content-Type'] = 'application/json';
    if (opts.method && opts.method !== 'GET') headers['X-CSRF-Token'] = csrf;
    if (state.token) headers['X-Support-Token'] = state.token;

    return fetch(url, {
      method: opts.method || 'GET',
      credentials: 'same-origin',
      cache: 'no-store',
      headers: headers,
      body: opts.body ? JSON.stringify(opts.body) : undefined
    }).then(function (response) {
      return response.json().catch(function () { return {}; }).then(function (data) {
        if (!response.ok) {
          var error = new Error(data.message || ('HTTP ' + response.status));
          error.status = response.status;
          error.code = data.code;
          throw error;
        }
        return data;
      });
    });
  }

  function showError(message) {
    if (!message) message = i18n.errorGeneric || 'Error';
    if (window.uiToastError) {
      window.uiToastError(i18n.errorGeneric || 'Error', message);
      return;
    }
    if (!errorEl) return;
    errorEl.textContent = message;
    errorEl.classList.remove('hidden');
    clearTimeout(errorEl._timer);
    errorEl._timer = setTimeout(function () {
      errorEl.classList.add('hidden');
    }, 5000);
  }

  function setLoading(loading) {
    state.loading = loading;
    if (loadingEl) loadingEl.classList.toggle('hidden', !loading);
  }

  function showEmpty(show) {
    if (emptyEl) emptyEl.classList.toggle('hidden', !show);
  }

  function showNameForm(show) {
    var canCompose = loggedIn || !!state.name;
    if (nameForm) nameForm.classList.toggle('hidden', !show);
    if (composer) composer.classList.toggle('hidden', show || !canCompose);
    if (show && nameInput) {
      setTimeout(function () { nameInput.focus(); }, 30);
    }
  }

  function updateUnread() {
    if (!unreadEl) return;
    var count = state.unread || 0;
    unreadEl.textContent = count > 99 ? '99+' : String(count);
    unreadEl.classList.toggle('hidden', count <= 0);
  }

  function parseDate(value) {
    if (!value) return null;
    var date = new Date(String(value).replace(' ', 'T'));
    return isNaN(date.getTime()) ? null : date;
  }

  function formatTime(value) {
    var date = parseDate(value);
    if (!date) return '';
    return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
  }

  function formatDay(value) {
    var date = parseDate(value);
    if (!date) return '';
    var today = new Date();
    if (date.toDateString() === today.toDateString()) return '';
    return date.toLocaleDateString();
  }

  function renderMessage(message, pending) {
    if (!messagesEl) return null;

    var id = String(message.id);
    if (!pending && state.rendered[id]) return null;

    var isAdmin = message.sender === 'admin';
    var day = formatDay(message.created_at);
    if (day && day !== state.lastDay) {
      var dayEl = document.createElement('div');
      dayEl.className = 'ds-support__day';
      dayEl.textContent = day;
      messagesEl.appendChild(dayEl);
      state.lastDay = day;
    }

    var wrap = document.createElement('div');
    wrap.className = 'ds-support__msg ' + (isAdmin ? 'ds-support__msg--admin' : 'ds-support__msg--user');
    if (pending) wrap.classList.add('is-pending');
    wrap.setAttribute('data-id', id);

    var bubble = document.createElement('div');
    bubble.className = 'ds-support__bubble';
    bubble.innerHTML = formatSupportMessage(message.body);

    var meta = document.createElement('div');
    meta.className = 'ds-support__meta';
    var author = isAdmin
      ? (i18n.team || 'Staff')
      : (state.name || i18n.you || 'You');

    if (isAdmin) {
      var logo = document.createElement('img');
      logo.className = 'ds-support__staff-logo';
      logo.src = logoSrc;
      logo.alt = '';
      logo.setAttribute('aria-hidden', 'true');
      meta.appendChild(logo);
    }
    meta.appendChild(document.createTextNode(author + ' · ' + formatTime(message.created_at)));

    wrap.appendChild(bubble);
    wrap.appendChild(meta);
    messagesEl.appendChild(wrap);

    if (!pending) state.rendered[id] = true;
    return wrap;
  }

  function clearMessages() {
    if (messagesEl) messagesEl.textContent = '';
    state.rendered = {};
    state.lastDay = '';
  }

  function scrollToBottom(force) {
    if (!messagesEl) return;
    var distance = messagesEl.scrollHeight - messagesEl.scrollTop - messagesEl.clientHeight;
    if (force || distance < 120) messagesEl.scrollTop = messagesEl.scrollHeight;
  }

  function appendMessages(messages, opts) {
    if (!messages || !messages.length) return false;
    var added = false;

    messages.forEach(function (message) {
      if (renderMessage(message, false)) added = true;
      var id = parseInt(message.id, 10);
      if (id > state.lastId) state.lastId = id;
    });

    lsSet(KEYS.lastId, String(state.lastId));
    if (added) {
      showEmpty(false);
      scrollToBottom(opts && opts.force);
    }
    return added;
  }

  function markRead() {
    if (!state.token) return;
    api(endpoints.read, { method: 'POST', body: { token: state.token } })
      .then(function () {
        state.unread = 0;
        updateUnread();
      })
      .catch(function () {});
  }

  function startPolling() {
    clearTimeout(state.pollTimer);
    if (!state.started || !state.token) return;

    poll().finally(function () {
      state.pollTimer = setTimeout(function () {
        startPolling();
      }, state.open ? 5000 : 30000);
    });
  }

  function poll() {
    if (!state.started || (!state.token && !loggedIn) || document.hidden || state.inflight) {
      return Promise.resolve();
    }

    state.inflight = true;
    var after = state.lastId || 0;

    return api(endpoints.messages + '?after_id=' + encodeURIComponent(after))
      .then(function (data) {
        if (data.status === 'closed' || !data.token) {
          if (!state.open) state.started = false;
          state.unread = 0;
          updateUnread();
          return;
        }
        if (data.token !== state.token) {
          state.token = data.token;
          lsSet(KEYS.token, state.token);
          state.lastId = 0;
          lsRemove(KEYS.lastId);
          state.inflight = false;
          startChat(!state.open);
          return;
        }
        if (state.lastId > 0 && messagesEl && !messagesEl.children.length) {
          state.inflight = false;
          startChat(!state.open);
          return;
        }
        var added = appendMessages(data.messages || [], { force: false });
        if (typeof data.unread === 'number') {
          state.unread = data.unread;
          updateUnread();
        }
        if (added && state.open) markRead();
      })
      .catch(function (error) {
        if (error.status === 404 || error.status === 401 || error.status === 403) {
          state.started = false;
          state.token = '';
          state.lastId = 0;
          lsRemove(KEYS.token);
          lsRemove(KEYS.lastId);
          updateUnread();
        }
      })
      .finally(function () {
        state.inflight = false;
      });
  }

  function startChat(silent) {
    if (state.loading) return Promise.resolve();
    if (!loggedIn && !state.name && !state.token) {
      if (!silent) {
        showNameForm(true);
        showEmpty(false);
      }
      return Promise.resolve();
    }

    setLoading(true);

    return api(endpoints.start, {
      method: 'POST',
      body: { token: state.token, name: state.name }
    })
      .then(function (data) {
        if (data.user && data.user.name) {
          state.name = data.user.name;
          if (!loggedIn) lsSet(KEYS.name, state.name);
        }

        if (!data.conversation) {
          state.started = false;
          state.unread = 0;
          clearMessages();
          updateUnread();

          if (!loggedIn && !state.name) {
            if (!silent) {
              showNameForm(true);
              showEmpty(false);
            }
          } else if (!silent || state.open) {
            showNameForm(false);
            showEmpty(true);
            if (bodyInput) {
              setTimeout(function () { bodyInput.focus(); }, 30);
            }
          }
          return;
        }

        state.started = true;
        var nextToken = data.token || state.token;
        if (nextToken !== state.token) {
          state.lastId = 0;
          lsRemove(KEYS.lastId);
        }
        state.token = nextToken;
        lsSet(KEYS.token, state.token);

        state.unread = data.unread || 0;
        clearMessages();
        appendMessages(data.messages || [], { force: true });
        updateUnread();

        if (!loggedIn && !state.name) {
          state.started = false;
          showNameForm(true);
          showEmpty(!(data.messages && data.messages.length));
        } else if (!silent || state.open) {
          showNameForm(false);
          showEmpty(!(data.messages && data.messages.length));
          if (bodyInput) {
            setTimeout(function () { bodyInput.focus(); }, 30);
          }
          if (state.open) markRead();
        }

        startPolling();
      })
      .catch(function (error) {
        if (error.status === 422 || error.code === 'ValidationError') {
          state.started = false;
          state.token = '';
          lsRemove(KEYS.token);
          showNameForm(true);
          showEmpty(false);
          return;
        }

        if (error.status === 404 || error.status === 401 || error.status === 403) {
          state.started = false;
          state.token = '';
          lsRemove(KEYS.token);
          lsRemove(KEYS.lastId);
          state.lastId = 0;

          if (!loggedIn) {
            state.name = '';
            lsRemove(KEYS.name);
            showNameForm(true);
            showEmpty(false);
          } else {
            showError(i18n.errorGeneric);
          }
          return;
        }

        showError(i18n.errorNetwork);
      })
      .finally(function () {
        setLoading(false);
      });
  }

  function setSending(sending) {
    if (sendBtn) sendBtn.disabled = sending;
    if (composer) composer.classList.toggle('is-sending', sending);
  }

  function sendMessage(text) {
    text = String(text || '').trim();
    if (!text) return;

    if (!loggedIn && !state.name) {
      startChat(false);
      return;
    }

    var tempId = 'temp-' + Date.now();
    renderMessage({
      id: tempId,
      sender: 'user',
      body: text,
      created_at: new Date().toISOString()
    }, true);

    showEmpty(false);
    scrollToBottom(true);
    if (bodyInput) bodyInput.value = '';
    setSending(true);

    api(endpoints.send, {
      method: 'POST',
      body: {
        token: state.token,
        name: state.name,
        body: text,
        page_url: window.location.href
      }
    })
      .then(function (data) {
        var pending = messagesEl.querySelector('[data-id="' + tempId + '"]');
        if (pending) pending.remove();
        if (data.token && data.token !== state.token) {
          state.token = data.token;
          lsSet(KEYS.token, state.token);
        }
        if (data.message) appendMessages([data.message], { force: true });
        if (data.greeting) appendMessages([data.greeting], { force: true });
        if (!state.started && state.token) {
          state.started = true;
          startPolling();
        }
      })
      .catch(function (error) {
        var pending = messagesEl.querySelector('[data-id="' + tempId + '"]');
        if (pending) pending.remove();
        if (bodyInput && !bodyInput.value) bodyInput.value = text;

        if (error.status === 429) {
          showError(i18n.errorRate);
        } else if (error.status === 422) {
          showError(i18n.nameRequired);
        } else {
          showError(i18n.errorGeneric);
        }
      })
      .finally(function () {
        setSending(false);
      });
  }

  function togglePanel(open) {
    state.open = open;
    if (panel) panel.classList.toggle('hidden', !open);
    if (launcher) launcher.setAttribute('aria-expanded', open ? 'true' : 'false');

    if (!open) {
      clearTimeout(state.pollTimer);
      state.pollTimer = setTimeout(function () { startPolling(); }, 30000);
      return;
    }

    if (!state.started || (messagesEl && !messagesEl.children.length)) {
      startChat(false);
    } else {
      showEmpty(!messagesEl || !messagesEl.children.length);
      if (composer) composer.classList.remove('hidden');
      if (nameForm) nameForm.classList.add('hidden');
      scrollToBottom(true);
      if (bodyInput) {
        setTimeout(function () { bodyInput.focus(); }, 30);
      }
      markRead();
      startPolling();
    }
  }

  if (launcher) {
    launcher.addEventListener('click', function () {
      togglePanel(!state.open);
    });
  }

  if (closeBtn) {
    closeBtn.addEventListener('click', function () {
      togglePanel(false);
    });
  }

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && state.open) togglePanel(false);
  });

  document.addEventListener('visibilitychange', function () {
    if (document.hidden) {
      clearTimeout(state.pollTimer);
    } else if (state.started) {
      startPolling();
    }
  });

  if (nameForm) {
    nameForm.addEventListener('submit', function (event) {
      event.preventDefault();
      var value = nameInput ? nameInput.value.trim() : '';
      if (!value) {
        showError(i18n.nameRequired);
        if (nameInput) nameInput.focus();
        return;
      }
      state.name = value;
      lsSet(KEYS.name, value);
      state.started = false;
      startChat(false);
    });
  }

  if (composer) {
    composer.addEventListener('submit', function (event) {
      event.preventDefault();
      sendMessage(bodyInput ? bodyInput.value : '');
    });
  }

  if (bodyInput) {
    bodyInput.addEventListener('keydown', function (event) {
      if (event.key === 'Enter' && !event.shiftKey) {
        event.preventDefault();
        sendMessage(bodyInput.value);
      }
    });
  }

  if (launcher && !window.tippy && !launcher.getAttribute('title')) {
    var launcherTip = launcher.getAttribute('data-tippy-content');
    if (launcherTip) launcher.setAttribute('title', launcherTip);
  }

  updateUnread();

  if (state.token || loggedIn) {
    startChat(true);
  }
})();
