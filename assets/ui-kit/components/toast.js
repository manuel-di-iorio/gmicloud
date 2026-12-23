// ================================================================
// TOAST SYSTEM - ES module API
// ================================================================
// Usage:
//   import { uiToastSuccess } from './js/components/toast.js';
//   uiToastSuccess('Saved', 'Changes saved successfully.');
//
// The toast container is created automatically on the first call, so no
// extra markup is required. The package stylesheet (gmi-ui-kit.css) and
// Font Awesome provide the look and icons.

var uiToastContainer = null;

export function uiToastEnsureContainer() {
  if (!uiToastContainer) {
    uiToastContainer = document.getElementById('ui-toast-container');
    if (!uiToastContainer) {
      uiToastContainer = document.createElement('div');
      uiToastContainer.id = 'ui-toast-container';
      uiToastContainer.className = 'ds-toast-container ui-toast-container';
      document.body.appendChild(uiToastContainer);
    }
  }
  return uiToastContainer;
}

export function uiToast(options) {
  var title = options.title || '';
  var message = options.message || '';
  var variant = options.variant || 'info';
  var closable = options.closable !== false;
  var duration = options.duration !== undefined ? options.duration : 5000;
  var id = options.id || ('toast-' + Math.random().toString(36).substring(2, 10));

  var icons = {
    success: 'fa-check-circle',
    error: 'fa-times-circle',
    warning: 'fa-exclamation-triangle',
    info: 'fa-info-circle'
  };
  var iconClass = icons[variant] || icons.info;

  var container = uiToastEnsureContainer();

  var el = document.createElement('div');
  el.id = id;
  var dsVariant = variant === 'error' ? 'error' : variant;
  el.className = 'ds-toast ds-toast--' + dsVariant + ' ui-toast ui-toast--' + variant;
  el.setAttribute('role', 'alert');

  var html = '<div class="ds-toast__icon ui-toast__icon"><i class="fas ' + iconClass + '"></i></div>';
  html += '<div class="ds-toast__body ui-toast__body">';
  html += '<div class="ds-toast__title ui-toast__title">' + title + '</div>';
  if (message) {
    html += '<div class="ds-toast__message ui-toast__message">' + message + '</div>';
  }
  html += '</div>';

  if (closable) {
    html += '<button type="button" class="ds-toast__close ui-toast__close" aria-label="Close">&times;</button>';
  }

  el.innerHTML = html;

  if (closable) {
    el.querySelector('.ui-toast__close').addEventListener('click', function () {
      uiToastDismiss(id);
    });
  }

  var remaining = duration;
  var startedAt = Date.now();

  el.addEventListener('mouseenter', function () {
    if (el._timer) {
      clearTimeout(el._timer);
      el._timer = null;
      remaining = Math.max(0, remaining - (Date.now() - startedAt));
    }
  });

  el.addEventListener('mouseleave', function () {
    if (duration > 0 && remaining > 0) {
      startedAt = Date.now();
      el._timer = setTimeout(function () {
        uiToastDismiss(id);
      }, remaining);
    }
  });

  container.appendChild(el);

  if (duration > 0) {
    el._timer = setTimeout(function () {
      uiToastDismiss(id);
    }, duration);
  }

  return id;
}

export function uiToastDismiss(id) {
  var el = document.getElementById(id);
  if (!el || el.classList.contains('ui-toast--exiting')) return;

  if (el._timer) {
    clearTimeout(el._timer);
    el._timer = null;
  }

  el.classList.add('ui-toast--exiting');
  el.addEventListener('animationend', function () {
    el.remove();
  });
}

export function uiToastSuccess(title, message, opts) {
  return uiToast(Object.assign({ title: title, message: message, variant: 'success' }, opts || {}));
}

export function uiToastError(title, message, opts) {
  return uiToast(Object.assign({ title: title, message: message, variant: 'error' }, opts || {}));
}

export function uiToastWarning(title, message, opts) {
  return uiToast(Object.assign({ title: title, message: message, variant: 'warning' }, opts || {}));
}

export function uiToastInfo(title, message, opts) {
  return uiToast(Object.assign({ title: title, message: message, variant: 'info' }, opts || {}));
}

export default uiToast;
