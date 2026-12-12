<script>
(function () {
  'use strict';

  var root = document.getElementById('support-admin');
  if (!root) return;

  var csrf = root.getAttribute('data-csrf') || '';
  var conversationId = parseInt(root.getAttribute('data-conversation'), 10) || 0;
  var lastId = parseInt(root.getAttribute('data-last-id'), 10) || 0;
  var customerName = root.getAttribute('data-name') || '';
  var teamLabel = root.getAttribute('data-team-label') || 'Staff';
  var logoSrc = root.getAttribute('data-logo') || '/assets/images/logo.svg';
  var emptyLabel = root.getAttribute('data-empty-label') || '';

  var thread = document.getElementById('support-admin-messages');
  var form = document.getElementById('support-admin-form');
  var textarea = document.getElementById('support_reply');
  var sendBtn = document.getElementById('support-admin-send');
  var statusBtn = document.getElementById('support-toggle-status');
  var markReadBtn = document.getElementById('support-mark-read');

  var rendered = {};
  if (window._supportAdminPollTimer) {
    clearTimeout(window._supportAdminPollTimer);
    window._supportAdminPollTimer = null;
  }
  var inflight = false;
  var lastDay = '';

  if (thread) {
    thread.querySelectorAll('[data-id]').forEach(function (el) {
      rendered[el.getAttribute('data-id')] = true;
    });
    var days = thread.querySelectorAll('.ds-support__day');
    if (days.length) lastDay = days[days.length - 1].textContent;
    thread.scrollTop = thread.scrollHeight;
  }

  function toast(kind, title, message) {
    var fn = window['uiToast' + kind];
    if (typeof fn === 'function') {
      fn(title, message || '');
    }
  }

  function api(url, opts) {
    opts = opts || {};
    var headers = { 'Accept': 'application/json' };
    if (opts.body) headers['Content-Type'] = 'application/json';
    if (opts.method && opts.method !== 'GET') headers['X-CSRF-Token'] = csrf;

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

  function parseDate(value) {
    if (!value) return null;
    var date = new Date(String(value).replace(' ', 'T'));
    return isNaN(date.getTime()) ? null : date;
  }

  function formatDay(date) {
    return date.toLocaleDateString('en-GB');
  }

  function appendMessage(message) {
    if (!thread || !message) return false;
    var id = String(message.id);
    if (rendered[id]) return false;

    var date = parseDate(message.created_at) || new Date();
    var day = formatDay(date);
    if (day !== lastDay) {
      var dayEl = document.createElement('div');
      dayEl.className = 'ds-support__day';
      dayEl.textContent = day;
      thread.appendChild(dayEl);
      lastDay = day;
    }

    var isAdmin = message.sender === 'admin';
    var wrap = document.createElement('div');
    wrap.className = 'ds-support__msg ' + (isAdmin ? 'ds-support__msg--admin' : 'ds-support__msg--user');
    wrap.setAttribute('data-id', id);

    var bubble = document.createElement('div');
    bubble.className = 'ds-support__bubble';
    if (typeof window.dsFormatSupportMessage === 'function') {
      bubble.innerHTML = window.dsFormatSupportMessage(message.body);
    } else {
      bubble.textContent = message.body || '';
    }

    var meta = document.createElement('div');
    meta.className = 'ds-support__meta';
    var time = date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    if (isAdmin) {
      var logo = document.createElement('img');
      logo.className = 'ds-support__staff-logo';
      logo.src = logoSrc;
      logo.alt = '';
      logo.setAttribute('aria-hidden', 'true');
      meta.appendChild(logo);
    }
    meta.appendChild(document.createTextNode((isAdmin ? teamLabel : (customerName || 'User')) + ' · ' + time));

    wrap.appendChild(bubble);
    wrap.appendChild(meta);
    thread.appendChild(wrap);
    rendered[id] = true;

    var numericId = parseInt(id, 10);
    if (numericId > lastId) lastId = numericId;

    return true;
  }

  function scrollToBottom() {
    if (!thread) return;
    thread.scrollTop = thread.scrollHeight;
  }

  function markRead() {
    if (!conversationId) return;
    api('/api/internal/support/read.php', {
      method: 'POST',
      body: { conversation_id: conversationId }
    }).catch(function () {});
  }

  function isVisible() {
    if (document.hidden || !document.body.contains(root)) return false;
    var panel = root.closest('.ds-tabs__panel');
    return !panel || (!panel.hidden && !panel.classList.contains('hidden'));
  }

  function poll() {
    if (!conversationId || !isVisible() || inflight) return Promise.resolve();
    inflight = true;

    return api('/api/internal/support/messages.php?conversation=' + encodeURIComponent(conversationId) + '&after_id=' + encodeURIComponent(lastId))
      .then(function (data) {
        var added = false;
        (data.messages || []).forEach(function (message) {
          if (appendMessage(message)) added = true;
        });
        if (added) {
          scrollToBottom();
          markRead();
        }
      })
      .catch(function () {})
      .finally(function () {
        inflight = false;
      });
  }

  function schedulePoll() {
    clearTimeout(window._supportAdminPollTimer);
    if (!conversationId || !document.body.contains(root)) return;
    window._supportAdminPollTimer = setTimeout(function () {
      poll().finally(schedulePoll);
    }, 5000);
  }

  if (form && textarea) {
    form.addEventListener('submit', function (event) {
      event.preventDefault();
      var body = textarea.value.trim();
      if (!body || !conversationId) return;

      if (sendBtn) sendBtn.disabled = true;

      api('/api/internal/support/reply.php', {
        method: 'POST',
        body: { conversation_id: conversationId, body: body }
      })
        .then(function (data) {
          textarea.value = '';
          if (data.message) {
            appendMessage(data.message);
            scrollToBottom();
          }
          toast('Success', 'Reply sent');
        })
        .catch(function (error) {
          if (error.status === 429) {
            toast('Error', 'Too many messages', 'Wait a few seconds and try again.');
          } else if (error.status === 401 || error.status === 403) {
            toast('Error', 'Session expired', 'Reload the page.');
          } else {
            toast('Error', 'Failed to send', error.message || '');
          }
        })
        .finally(function () {
          if (sendBtn) sendBtn.disabled = false;
          if (textarea) textarea.focus();
        });
    });

    textarea.addEventListener('keydown', function (event) {
      if (event.key === 'Enter' && !event.shiftKey) {
        event.preventDefault();
        form.dispatchEvent(new Event('submit', { cancelable: true }));
      }
    });
  }

  if (statusBtn) {
    statusBtn.addEventListener('click', function () {
      var next = statusBtn.getAttribute('data-status') === 'closed' ? 'closed' : 'open';
      statusBtn.disabled = true;

      api('/api/internal/support/status.php', {
        method: 'POST',
        body: { conversation_id: conversationId, status: next }
      })
        .then(function () {
          window.location.reload();
        })
        .catch(function (error) {
          statusBtn.disabled = false;
          toast('Error', 'Operation failed', error.message || '');
        });
    });
  }

  if (markReadBtn) {
    markReadBtn.addEventListener('click', function () {
      markRead();
      toast('Success', 'Conversation marked as read');
    });
  }

  function formatListTime(value) {
    var date = parseDate(value);
    if (!date) return '';
    var pad = function (n) { return n < 10 ? '0' + n : String(n); };
    return pad(date.getDate()) + '/' + pad(date.getMonth() + 1) + ' ' + pad(date.getHours()) + ':' + pad(date.getMinutes());
  }

  function refreshList() {
    var listEl = root.querySelector('.ds-support-admin__list-scroll');
    if (!listEl || !isVisible()) return;

    var params = new URLSearchParams(window.location.search);
    var url = '/api/internal/support/list.php?status=' + encodeURIComponent(params.get('status') || 'all')
      + '&search=' + encodeURIComponent(params.get('search') || '')
      + '&page=' + encodeURIComponent(params.get('page') || '0');

    api(url).then(function (data) {
      var items = data.conversations || [];
      if (!items.length) return;

      var frag = document.createDocumentFragment();
      items.forEach(function (c) {
        var linkParams = new URLSearchParams(window.location.search);
        linkParams.set('tab', 'support');
        linkParams.set('conversation', String(c.id));
        linkParams.delete('ajax');

        var a = document.createElement('a');
        a.href = '/admin.php?' + linkParams.toString();
        a.className = 'ds-support-admin__conv' + (c.id === conversationId ? ' is-active' : '');

        var avatar = document.createElement('span');
        avatar.className = 'ds-support-admin__conv-avatar';
        if (c.avatar_url) {
          var img = document.createElement('img');
          img.src = c.avatar_url;
          img.alt = '';
          img.loading = 'lazy';
          img.decoding = 'async';
          img.referrerPolicy = 'no-referrer';
          avatar.appendChild(img);
        } else {
          var ico = document.createElement('i');
          ico.className = 'fas fa-user';
          avatar.appendChild(ico);
        }

        var main = document.createElement('span');
        main.className = 'ds-support-admin__conv-main';

        var nameSpan = document.createElement('span');
        nameSpan.className = 'ds-support-admin__conv-name';
        nameSpan.appendChild(document.createTextNode(c.name || 'Guest'));
        if (c.is_guest) {
          var badgeWrap = document.createElement('ds-badge');
          badgeWrap.setAttribute('variant', 'default');
          badgeWrap.textContent = 'Guest';
          nameSpan.appendChild(document.createTextNode(' '));
          nameSpan.appendChild(badgeWrap);
        }

        var preview = document.createElement('span');
        preview.className = 'ds-support-admin__conv-preview';
        var previewText = (c.last_body || '').trim() || emptyLabel || 'No messages';
        preview.textContent = previewText.slice(0, 90);

        main.appendChild(nameSpan);
        main.appendChild(preview);

        var meta = document.createElement('span');
        meta.className = 'ds-support-admin__conv-meta';
        var timeStr = formatListTime(c.last_message_at);
        if (timeStr) {
          var timeSpan = document.createElement('span');
          timeSpan.textContent = timeStr;
          meta.appendChild(timeSpan);
        }
        if (c.unread > 0 && c.id !== conversationId) {
          var unreadSpan = document.createElement('span');
          unreadSpan.className = 'ds-badge ds-badge--danger';
          unreadSpan.textContent = c.unread > 99 ? '99+' : String(c.unread);
          meta.appendChild(unreadSpan);
        }

        a.appendChild(avatar);
        a.appendChild(main);
        a.appendChild(meta);
        frag.appendChild(a);
      });

      listEl.replaceChildren(frag);
    }).catch(function () {});
  }

  document.addEventListener('gmi:support-list-refresh', refreshList);

  document.addEventListener('visibilitychange', function () {
    if (!document.hidden && conversationId) {
      poll().finally(schedulePoll);
    }
  });

  if (conversationId) schedulePoll();
})();
</script>
