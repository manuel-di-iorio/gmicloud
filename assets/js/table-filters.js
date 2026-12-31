(function () {
  'use strict';

  function getSkeletonHtml() {
    var tpl = document.getElementById('ds-filter-skeleton');
    if (tpl && tpl.content) {
      var wrapper = document.createElement('div');
      wrapper.appendChild(tpl.content.cloneNode(true));
      return wrapper.innerHTML;
    }
    return '<div class="ds-skeleton" style="height:4rem;width:100%"></div>';
  }

  function getForm(scope) {
    if (!scope) return null;
    if (scope.tagName === 'FORM') return scope;
    return scope.closest('form[data-ajax-filter]');
  }

  function findScope(el) {
    if (!el || !el.closest) return null;
    return el.closest('form[data-ajax-filter], [data-ajax-target]');
  }

  function setBusy(scope, busy) {
    scope.setAttribute('aria-busy', busy ? 'true' : 'false');
    var form = getForm(scope);
    if (!form) return;
    form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (btn) {
      btn.disabled = busy;
    });
  }

  function replaceUrl(url) {
    if (window.history && window.history.replaceState) {
      window.history.replaceState(null, '', url);
    }
  }

  // The ajax flag is an internal transport detail: keeping it in the address
  // bar would make a refresh render the raw partial instead of the page.
  function displayUrl(url) {
    var clean = new URL(url.toString());
    clean.searchParams.delete('ajax');
    return clean.toString();
  }

  function initTippy(root) {
    if (typeof window.tippy === 'function') {
      window.tippy(root.querySelectorAll('[data-tippy-content]'));
    }
  }

  function applyResponse(target, targetSelector, html, mode) {
    if (mode === 'content') {
      target.innerHTML = html;
      // In content mode the response may contain script tags already executed
      // by the tab loader; injecting them again would redeclare let/const globals.
      target.querySelectorAll('script').forEach(function (s) {
        s.parentNode.removeChild(s);
      });
      return;
    }

    var doc = new DOMParser().parseFromString(html, 'text/html');
    var fresh = doc.querySelector(targetSelector);
    if (!fresh) {
      throw new Error('AJAX filter target not found in response');
    }
    target.innerHTML = fresh.innerHTML;
  }

  // Extra params (e.g. the ajax flag) that the trigger itself cannot carry.
  function applyExtraParams(url, scope) {
    var raw = scope.getAttribute('data-ajax-params');
    if (!raw) return url;
    new URLSearchParams(raw).forEach(function (value, key) {
      url.searchParams.set(key, value);
    });
    return url;
  }

  function load(scope, url) {
    var targetSelector = scope.getAttribute('data-ajax-target');
    if (!targetSelector) return false;

    var target = document.querySelector(targetSelector);
    if (!target) return false;

    var mode = scope.getAttribute('data-ajax-mode') || 'extract';
    var loadingSelector = scope.getAttribute('data-ajax-loading-target');
    var loadingTarget = loadingSelector ? document.querySelector(loadingSelector) : null;
    if (!loadingTarget) loadingTarget = target;

    var targetHtml = target.innerHTML;
    var loadingHtml = loadingTarget.innerHTML;
    var skeleton = getSkeletonHtml();

    setBusy(scope, true);
    target.setAttribute('aria-busy', 'true');
    loadingTarget.classList.add('is-loading');
    loadingTarget.innerHTML = skeleton;

    fetch(url.toString(), {
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
      .then(function (response) {
        if (!response.ok) throw new Error('HTTP ' + response.status);
        return response.text();
      })
      .then(function (html) {
        applyResponse(target, targetSelector, html, mode);
        target.removeAttribute('aria-busy');
        loadingTarget.classList.remove('is-loading');

        replaceUrl(displayUrl(url));
        if (mode === 'content') {
          target.setAttribute('data-url', url.toString());
          target.setAttribute('data-loaded', 'true');
        }

        initTippy(target);
      })
      .catch(function (err) {
        target.innerHTML = targetHtml;
        if (loadingTarget !== target) {
          loadingTarget.innerHTML = loadingHtml;
        }
        target.removeAttribute('aria-busy');
        loadingTarget.classList.remove('is-loading');
        if (window.console && console.error) {
          console.error('AJAX filter request failed:', err);
        }
      })
      .finally(function () {
        setBusy(scope, false);
      });

    return true;
  }

  document.addEventListener('submit', function (e) {
    var form = e.target && e.target.closest ? e.target.closest('form[data-ajax-filter]') : null;
    if (!form) return;
    if (!form.getAttribute('data-ajax-target')) return;

    e.preventDefault();

    var params = new URLSearchParams();
    new FormData(form).forEach(function (value, key) {
      params.append(key, value);
    });

    var action = form.getAttribute('action') || window.location.href;
    var url = new URL(action, window.location.href);
    url.search = params.toString();

    load(form, applyExtraParams(url, form));
  });

  document.addEventListener('click', function (e) {
    var reset = e.target && e.target.closest ? e.target.closest('[data-ajax-filter-reset]') : null;
    if (reset) {
      var form = reset.closest('form[data-ajax-filter]');
      if (form) {
        e.preventDefault();

        form.querySelectorAll('input[name]:not([type="hidden"]), select[name]').forEach(function (field) {
          if (field.type === 'checkbox' || field.type === 'radio') {
            field.checked = false;
          } else {
            field.value = '';
          }
        });

        if (typeof form.requestSubmit === 'function') {
          form.requestSubmit();
        } else {
          form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
        }
        return;
      }
    }

    // Filter toggles, reset links and other filter triggers that are plain links.
    var link = e.target && e.target.closest ? e.target.closest('[data-ajax-filter-link]') : null;
    if (!link) return;

    var scope = findScope(link);
    if (!scope) return;

    var href = link.getAttribute('href');
    if (!href || href.charAt(0) === '#') return;

    e.preventDefault();

    var url = applyExtraParams(new URL(href, window.location.href), scope);
    if (!load(scope, url)) {
      window.location.href = href;
    }
  });
})();
