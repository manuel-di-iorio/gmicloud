// Format server-rendered timestamps with the browser locale and timezone.
(function () {
  var nodes = document.querySelectorAll('time[data-local-date]');
  if (!nodes.length || !window.Intl || !Intl.DateTimeFormat) return;

  var locale = (navigator.languages && navigator.languages.length)
    ? navigator.languages
    : (navigator.language || undefined);

  var formatter;
  try {
    formatter = new Intl.DateTimeFormat(locale, {
      year: 'numeric',
      month: 'short',
      day: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
    });
  } catch (e) {
    return;
  }

  for (var i = 0; i < nodes.length; i++) {
    var iso = nodes[i].getAttribute('datetime');
    if (!iso) continue;
    var date = new Date(iso);
    if (isNaN(date.getTime())) continue;
    nodes[i].textContent = formatter.format(date);
  }
})();

// Sidebar
function w3_open() {
  var nav = document.getElementById("navbar");
  var overlay = document.getElementById("overlay");
  if (nav) nav.classList.add("ds-sidebar--visible");
  if (overlay) overlay.style.display = "block";
}

function w3_close() {
  var nav = document.getElementById("navbar");
  var overlay = document.getElementById("overlay");
  if (nav) nav.classList.remove("ds-sidebar--visible");
  if (overlay) overlay.style.display = "none";
}

// Destructive confirmation helpers.
// Default mode: the first click arms the button ("Confirm?"), the second click
// runs the action. Text mode is opt-in on the `.ui-destructive` button:
//   data-confirm-mode="text" data-confirm-text="expected value"
// The button stays disabled until the user types the expected value; once it
// matches the button is enabled and the normal two-click confirmation applies.
// The input is the first `[data-confirm-input-field]` in the modal, or the
// selector listed in `data-confirm-input`.
function confirmArmedHtml(btn) {
  var label = btn.getAttribute('data-confirm-label') || window.dsConfirmLabel || 'Conferma';
  return '<i class="fas fa-exclamation-triangle"></i> ' + label + '?';
}

function destructiveConfirmInput(overlay, btn) {
  var selector = btn.getAttribute('data-confirm-input');
  if (selector) {
    try { return overlay.querySelector(selector); } catch (e) { return null; }
  }
  return overlay.querySelector('[data-confirm-input-field]');
}

function setDestructiveDisabled(btn, disabled) {
  btn.disabled = disabled;
  var host = btn.closest('ds-button');
  if (host) {
    if (disabled) host.setAttribute('disabled', '');
    else host.removeAttribute('disabled');
  }
}

function syncTextConfirm(overlay, btn) {
  if (!btn || btn.getAttribute('data-confirm-mode') !== 'text') return;
  var input = destructiveConfirmInput(overlay, btn);
  if (!input) return;

  if (!btn.getAttribute('data-original-html')) {
    btn.setAttribute('data-original-html', btn.innerHTML);
  }

  var expected = (btn.getAttribute('data-confirm-text') || '').trim();
  var matched = expected !== '' && input.value.trim().toLowerCase() === expected.toLowerCase();

  // Any change to the confirmation field resets a pending two-click confirm.
  overlay.removeAttribute('data-armed');
  btn.classList.remove('is-armed', 'animate-confirm-pulse');
  btn.innerHTML = btn.getAttribute('data-original-html') || btn.innerHTML;
  setDestructiveDisabled(btn, !matched);
}

function resetDestructiveConfirm(overlay) {
  if (!overlay) return;
  overlay.removeAttribute('data-armed');
  var btn = overlay.querySelector('.ui-destructive');
  if (!btn) return;
  btn.classList.remove('is-armed', 'animate-confirm-pulse');
  if (btn.getAttribute('data-confirm-mode') === 'text') {
    var input = destructiveConfirmInput(overlay, btn);
    if (input) {
      input.value = '';
      if (typeof input.focus === 'function') input.focus();
    }
    syncTextConfirm(overlay, btn);
    return;
  }
  btn.innerHTML = btn.getAttribute('data-original-html') || btn.innerHTML;
}

// Modals
function openModal(modalId, onOpen, ctx) {
  var el = document.getElementById(modalId);
  if (!el) return;
  // <ds-modal> hosts expose their own API (the dashed overlay keeps the id on
  // server rendered modals, so both shapes are supported here).
  if (el.tagName === 'DS-MODAL') {
    resetDestructiveConfirm(el);
    if (typeof el.show === 'function') el.show();
    if (onOpen) onOpen(ctx);
    return;
  }
  el.classList.remove('hidden');
  resetDestructiveConfirm(el);
  if (onOpen) onOpen(ctx);
}

function closeModal(modalId, onClose, ctx) {
  var el = document.getElementById(modalId);
  if (!el) return;
  if (el.tagName === 'DS-MODAL') {
    if (typeof el.close === 'function') el.close();
    if (onClose) onClose(ctx);
    return;
  }
  el.classList.add('hidden');
  if (onClose) onClose(ctx);
}

// Text confirmation: typing in the confirmation field enables the destructive button.
document.addEventListener('input', function(e) {
  var input = e.target.closest('[data-confirm-input-field]');
  if (!input) return;
  var overlay = input.closest('.ds-modal-overlay');
  if (!overlay) return;
  var btn = overlay.querySelector('.ui-destructive[data-confirm-mode="text"]');
  if (btn) syncTextConfirm(overlay, btn);
});

document.addEventListener('keydown', function(e) {
  if (e.key !== 'Enter') return;
  var input = e.target.closest('[data-confirm-input-field]');
  if (!input) return;
  var overlay = input.closest('.ds-modal-overlay');
  if (!overlay) return;
  var btn = overlay.querySelector('.ui-destructive[data-confirm-mode="text"]');
  if (!btn || btn.disabled) return;
  e.preventDefault();
  btn.click();
});

// Two-click destructive confirmation (capture phase to intercept before onclick)
document.addEventListener('click', function(e) {
  var btn = e.target.closest('.ui-destructive');
  if (!btn) return;
  var overlay = btn.closest('.ds-modal-overlay');
  if (!overlay) return;

  // Text mode only unlocks the button; the two-click confirmation still applies.
  if (btn.getAttribute('data-confirm-mode') === 'text' && btn.disabled) {
    e.stopPropagation();
    e.preventDefault();
    return;
  }

  if (overlay.getAttribute('data-armed') === '1') {
    overlay.removeAttribute('data-armed');
    btn.classList.remove('is-armed', 'animate-confirm-pulse');
    return;
  }
  e.stopPropagation();
  e.preventDefault();
  overlay.setAttribute('data-armed', '1');
  if (!btn.getAttribute('data-original-html')) {
    btn.setAttribute('data-original-html', btn.innerHTML);
  }
  btn.innerHTML = confirmArmedHtml(btn);
  btn.classList.add('is-armed', 'animate-confirm-pulse');
  setTimeout(function() {
    overlay.removeAttribute('data-armed');
    btn.innerHTML = btn.getAttribute('data-original-html') || btn.innerHTML;
    btn.classList.remove('is-armed', 'animate-confirm-pulse');
  }, 5000);
}, true);

// Accordions (legacy helper)
function toggleAccordion(el) {
  const elIcon = el.querySelector("i");
  if (!elIcon) return;
  direction = elIcon.className.includes("down") ? "up" : "down";
  elIcon.classList.remove("fa-arrow-circle-down");
  elIcon.classList.remove("fa-arrow-circle-up");
  elIcon.classList.add("fa-arrow-circle-" + direction);
  if (direction === "down") {
    el.nextElementSibling.style.display = "none";
  } else {
    el.nextElementSibling.style.display = "block";
  }
}

// FAQ accordion (flat, no animation library)
(function initFAQ() {
  document.querySelectorAll('.ds-faq__q').forEach(function(q) {
    // Accordions rendered by the <ds-accordion> web component handle this.
    if (q.closest('ds-accordion')) return;
    q.addEventListener('click', function () {
      var item = this.parentElement;
      var isOpen = item.classList.contains('is-open');
      var list = item.parentElement;
      if (list) list.querySelectorAll('.ds-faq__item.is-open').forEach(function(open) {
        open.classList.remove('is-open');
      });
      if (!isOpen) item.classList.add('is-open');
    });
  });
  // legacy class support
  document.querySelectorAll('.faq-question').forEach(function(q) {
    if (q.classList.contains('ds-faq__q')) return;
    q.addEventListener('click', function () {
      var item = this.parentElement;
      var isOpen = item.classList.contains('is-open');
      if (item.parentElement) item.parentElement.querySelectorAll('.faq-item.is-open').forEach(function(open) { open.classList.remove('is-open'); });
      if (!isOpen) item.classList.add('is-open');
    });
  });
})();

// Smooth scroll for anchor links
document.querySelectorAll('a[href^="#"]').forEach(function(anchor) {
  anchor.addEventListener('click', function (e) {
    var hrefAttribute = this.getAttribute('href');
    if (hrefAttribute && hrefAttribute.length > 1) {
      var target = document.querySelector(hrefAttribute);
      if (target) {
        e.preventDefault();
        var offset = 80;
        var top = target.getBoundingClientRect().top + window.scrollY - offset;
        window.scrollTo({ top: top, behavior: 'smooth' });
      }
    }
  });
});

// Tabs - style driven by .is-active in CSS only
document.addEventListener('click', function (e) {
  var btn = e.target.closest('.ds-tabs__btn, .ui-tabs__btn');
  if (!btn) return;
  // <ds-tabs> owns selection, lazy panels and breadcrumb sync.
  if (btn.closest('ds-tabs')) return;
  var tabsEl = btn.closest('.ds-tabs, .ui-tabs');
  if (!tabsEl) return;
  var tabId = btn.getAttribute('data-tab');
  if (!tabId) return;

  tabsEl.querySelectorAll('.ds-tabs__btn, .ui-tabs__btn').forEach(function (b) {
    b.classList.remove('is-active');
    b.setAttribute('aria-selected', 'false');
  });
  btn.classList.add('is-active');
  btn.setAttribute('aria-selected', 'true');

  // Keep the dashboard breadcrumb in sync with the active tab
  var crumbs = document.getElementById('ds-breadcrumbs');
  if (crumbs) {
    var tabCrumb = crumbs.querySelector('[data-crumb-tab]');
    var baseCrumb = crumbs.querySelector('[data-crumb-base]');
    var firstBtn = tabsEl.querySelector('.ds-tabs__btn, .ui-tabs__btn');
    if (tabCrumb && firstBtn) {
      var isFirstTab = tabId === firstBtn.getAttribute('data-tab');
      var tabLi = tabCrumb.closest('li');
      if (isFirstTab) {
        if (tabLi) tabLi.hidden = true;
        tabCrumb.removeAttribute('aria-current');
        if (baseCrumb) baseCrumb.setAttribute('aria-current', 'page');
      } else {
        if (tabLi) tabLi.hidden = false;
        tabCrumb.setAttribute('aria-current', 'page');
        var labelEl = btn.querySelector('span');
        tabCrumb.textContent = labelEl ? labelEl.textContent : btn.textContent.trim();
        if (baseCrumb) baseCrumb.removeAttribute('aria-current');
      }
    }
  }

  tabsEl.querySelectorAll('.ds-tabs__panel, .ui-tabs__panel').forEach(function (p) {
    p.classList.remove('is-active');
    p.classList.add('hidden');
    p.hidden = true;
  });
  var panel = tabsEl.querySelector('#panel-' + tabId);
  if (panel) {
    panel.classList.add('is-active');
    panel.classList.remove('hidden');
    panel.hidden = false;
    panel.dispatchEvent(new CustomEvent('tabshown', { bubbles: true }));

    var url = panel.getAttribute('data-url');
    if (url && panel.getAttribute('data-loaded') === 'false') {
      panel.setAttribute('data-loaded', 'loading');
      fetch(url)
        .then(function (r) { return r.text(); })
        .then(function (html) {
          panel.innerHTML = html;
          panel.setAttribute('data-loaded', 'true');
          panel.querySelectorAll('script').forEach(function (s) {
            var ns = document.createElement('script');
            if (s.src) { ns.src = s.src; } else { ns.textContent = s.textContent; }
            s.parentNode.replaceChild(ns, s);
          });
          panel.dispatchEvent(new CustomEvent('tabloaded', { bubbles: true }));
          if (window.tippy) tippy(panel.querySelectorAll('[data-tippy-content]'));
        })
        .catch(function () {
          panel.setAttribute('data-loaded', 'false');
        });
    }
  }
});

// ActionsMenu dropdown toggle
document.addEventListener('click', function(e) {
  var trigger = e.target.closest('.ds-actions__trigger, .ui-actions-menu__trigger');
  if (trigger) {
    e.stopPropagation();
    // <ds-actions-menu> owns open/close and outside clicks.
    if (trigger.closest('ds-actions-menu')) return;
    var menu = trigger.closest('.ds-actions, .ui-actions-menu');
    var dropdown = menu.querySelector('.ds-actions__dropdown, .ui-actions-menu__dropdown');
    var isOpen = !dropdown.classList.contains('hidden');

    document.querySelectorAll('.ds-actions__dropdown, .ui-actions-menu__dropdown').forEach(function(d) {
      d.classList.add('hidden');
      var t = d.closest('.ds-actions, .ui-actions-menu').querySelector('.ds-actions__trigger, .ui-actions-menu__trigger');
      if (t) t.setAttribute('aria-expanded', 'false');
    });

    if (!isOpen) {
      dropdown.classList.remove('hidden');
      trigger.setAttribute('aria-expanded', 'true');
    }
    return;
  }

  document.querySelectorAll('.ds-actions__dropdown, .ui-actions-menu__dropdown').forEach(function(d) {
    d.classList.add('hidden');
    var t = d.closest('.ds-actions, .ui-actions-menu').querySelector('.ds-actions__trigger, .ui-actions-menu__trigger');
    if (t) t.setAttribute('aria-expanded', 'false');
  });
});

// Cookie consent. main.js is loaded on every page that renders the cookie
// banner, so this used to be a separate request (assets/js/consent.js) for no
// benefit.
(function () {
  var NAME = 'cookie_consent';
  var DAYS = 182;
  function get() {
    var m = document.cookie.match(new RegExp('(?:^|; )' + NAME + '=([^;]*)'));
    if (!m) return null;
    try { return JSON.parse(decodeURIComponent(m[1])); } catch (e) { return null; }
  }
  function set(v) {
    var d = new Date();
    d.setTime(d.getTime() + DAYS * 864e5);
    var val = encodeURIComponent(JSON.stringify(v));
    var secure = location.protocol === 'https:' ? ';Secure' : '';
    document.cookie = NAME + '=' + val + ';expires=' + d.toUTCString() + ';path=/' + secure + ';SameSite=Lax';
  }
  function save(analytics, reload) {
    set({ necessary: true, analytics: !!analytics, t: new Date().toISOString() });
    try { localStorage.removeItem('cookieConsentAccepted'); } catch (e) {}
    if (reload !== false) location.reload();
  }
  function dismiss(banner) {
    set({ necessary: true, analytics: false, t: new Date().toISOString() });
    try { localStorage.removeItem('cookieConsentAccepted'); } catch (e) {}
    show(banner, false);
  }
  function show(el, on) { if (!el) return; el.classList.toggle('hidden', !on); el.classList.toggle('flex', on); }
  document.addEventListener('DOMContentLoaded', function () {
    var banner = document.getElementById('cookie-banner');
    var modal = document.getElementById('cookie-preferences-modal');
    var box = document.getElementById('cookie-pref-analytics');
    if (!banner) return;
    show(banner, !get());
    var cur = get();
    if (box) box.checked = !!(cur && cur.analytics);
    var acceptBtn = document.getElementById('accept-cookie-banner');
    var rejectBtn = document.getElementById('reject-cookie-banner');
    var customBtn = document.getElementById('customize-cookie-banner');
    var closeBannerBtn = document.getElementById('close-cookie-banner');
    var closeBtn = document.getElementById('close-cookie-preferences');
    var saveBtn = document.getElementById('save-cookie-preferences');
    if (acceptBtn) acceptBtn.onclick = function () { save(true); };
    if (rejectBtn) rejectBtn.onclick = function () { save(false); };
    if (closeBannerBtn) closeBannerBtn.onclick = function () { dismiss(banner); };
    if (customBtn) customBtn.onclick = function () { show(modal, true); };
    if (closeBtn) closeBtn.onclick = function () { show(modal, false); };
    if (saveBtn) saveBtn.onclick = function () { save(box && box.checked); };
    window.openCookiePreferences = function () { var c = get(); if (box) box.checked = !!(c && c.analytics); show(modal, true); };
  });
})();

function fetchWithSpinner(opts) {
  var btn = opts.button;
  var spinner = opts.spinner;
  var fetchOpts = opts.fetch;
  var delay = opts.delay || 2000;
  var onSuccess = opts.onSuccess || function() {};
  var onError = opts.onError || function() {};

  btn.disabled = true;
  var showSpinnerTimer = setTimeout(function() {
    spinner.style.display = "inline-block";
  }, delay);

  fetch(fetchOpts.url, fetchOpts.options || {}).then(function(response) {
    return response.json();
  }).then(function(data) {
    clearTimeout(showSpinnerTimer);
    spinner.style.display = "none";
    btn.disabled = false;
    onSuccess(data);
  }).catch(function(err) {
    clearTimeout(showSpinnerTimer);
    spinner.style.display = "none";
    btn.disabled = false;
    onError(err);
  });
}

// Images that opt in with data-src are fetched only when they approach the
// viewport. Native loading="lazy" lets Chromium start several screens early,
// which defeats the purpose on long pages like the landing.
(function () {
  function load(img) {
    var src = img.getAttribute('data-src');
    if (!src) return;
    img.src = src;
    img.removeAttribute('data-src');
  }

  function init() {
    var imgs = document.querySelectorAll('img[data-src]');
    if (!imgs.length) return;
    if (!('IntersectionObserver' in window)) {
      for (var i = 0; i < imgs.length; i++) load(imgs[i]);
      return;
    }
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          load(entry.target);
          io.unobserve(entry.target);
        }
      });
    }, { rootMargin: '0px' });
    for (var j = 0; j < imgs.length; j++) io.observe(imgs[j]);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();

// Admin support & badge polling: 5s when Support tab is open, 30s on any other page.
(function () {
  var adminLink = document.getElementById('nav-admin-link');
  if (!adminLink) return;

  var timer = null;
  var inflight = false;
  var lastLatestId = null;
  var lastSupportUnread = null;

  function isSupportTabOpen() {
    var root = document.getElementById('support-admin');
    if (!root) return false;
    var panel = root.closest('.ds-tabs__panel');
    return !panel || (!panel.hidden && !panel.classList.contains('hidden'));
  }

  function updateBadge(total) {
    var label = adminLink.querySelector('.navbar-item-label');
    if (!label) return;
    var badge = label.querySelector('.ds-sidebar__badge');
    if (total > 0) {
      if (!badge) {
        badge = document.createElement('span');
        badge.className = 'ds-sidebar__badge';
        label.appendChild(document.createTextNode(' '));
        label.appendChild(badge);
      }
      badge.textContent = total > 99 ? '99+' : String(total);
    } else if (badge) {
      badge.remove();
    }
  }

  function check() {
    if (document.hidden || inflight) return Promise.resolve();
    inflight = true;

    return fetch('/api/internal/support/unread', {
      credentials: 'same-origin',
      cache: 'no-store',
      headers: { 'Accept': 'application/json' }
    })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (data) {
        if (!data || !data.ok) return;
        updateBadge(data.total_badge || 0);
        if (isSupportTabOpen() && lastLatestId !== null && (data.latest_message_id !== lastLatestId || data.support_unread !== lastSupportUnread)) {
          document.dispatchEvent(new CustomEvent('gmi:support-list-refresh'));
        }
        lastLatestId = data.latest_message_id;
        lastSupportUnread = data.support_unread;
      })
      .catch(function () {})
      .finally(function () {
        inflight = false;
      });
  }

  function schedule() {
    clearTimeout(timer);
    if (document.hidden) return;
    var delay = isSupportTabOpen() ? 5000 : 30000;
    timer = setTimeout(function () {
      check().finally(schedule);
    }, delay);
  }

  document.addEventListener('visibilitychange', function () {
    if (document.hidden) {
      clearTimeout(timer);
    } else {
      check().finally(schedule);
    }
  });

  document.addEventListener('ds-tab-change', schedule);
  document.addEventListener('tabloaded', schedule);

  check().finally(schedule);
})();

// API tokens (Settings): copy the one-time token, clear it from the DOM, scope presets.
(function () {
  function fallbackCopy(text) {
    var ta = document.createElement('textarea');
    ta.value = text;
    ta.setAttribute('readonly', '');
    ta.style.position = 'fixed';
    ta.style.top = '-1000px';
    document.body.appendChild(ta);
    ta.select();
    var ok = false;
    try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
    document.body.removeChild(ta);
    return ok;
  }

  function markCopied(btn, ok) {
    if (!ok) return;
    if (!btn.getAttribute('data-original-html')) {
      btn.setAttribute('data-original-html', btn.innerHTML);
    }
    var label = btn.getAttribute('data-copied-label') || 'Copied';
    var span = btn.querySelector('span');
    var icon = btn.querySelector('i');
    if (icon) icon.className = 'fas fa-check';
    if (span) span.textContent = label;
    clearTimeout(btn._copyTimer);
    btn._copyTimer = setTimeout(function () {
      btn.innerHTML = btn.getAttribute('data-original-html') || btn.innerHTML;
    }, 2000);
  }

  document.addEventListener('click', function (e) {
    var copyBtn = e.target.closest('[data-copy-token]');
    if (copyBtn) {
      e.preventDefault();
      var id = copyBtn.getAttribute('data-copy-token');
      var el = id ? document.getElementById(id) : null;
      var text = el ? (el.textContent || '').trim() : '';
      if (!text) return;
      var done = function (ok) { markCopied(copyBtn, ok); };
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(function () { done(true); }, function () { done(fallbackCopy(text)); });
      } else {
        done(fallbackCopy(text));
      }
      return;
    }

    var clearBtn = e.target.closest('[data-clear-token]');
    if (clearBtn) {
      e.preventDefault();
      var clearId = clearBtn.getAttribute('data-clear-token');
      var target = clearId ? document.getElementById(clearId) : null;
      if (target) target.textContent = '';
      var box = clearBtn.closest('.settings-token-flash');
      if (box) {
        var value = box.querySelector('.settings-token-value');
        if (value) value.textContent = '';
        if (box.parentNode) box.parentNode.removeChild(box);
      }
      try {
        if (window.history && history.replaceState) {
          var url = new URL(window.location.href);
          url.searchParams.delete('success');
          history.replaceState(null, '', url.pathname + (url.search || '') + url.hash);
        }
      } catch (err) {}
      return;
    }

    var presetBtn = e.target.closest('[data-scope-preset]');
    if (presetBtn) {
      e.preventDefault();
      var form = presetBtn.closest('form') || document.getElementById('create-api-token-form');
      if (!form) return;
      var preset = presetBtn.getAttribute('data-scope-preset');
      form.querySelectorAll('[data-scope-group]').forEach(function (group) {
        var groupName = group.getAttribute('data-scope-group');
        group.querySelectorAll('input[type="checkbox"]').forEach(function (input) {
          if (preset === 'none') input.checked = false;
          else if (preset === 'all') input.checked = true;
          else input.checked = groupName === 'read';
        });
      });
    }
  });
})();
