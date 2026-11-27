import { DsElement, define, attr, cls, syncClasses, icon, moveChildren, el, setHidden } from './core.js';

const VARIANTS = { info: 'info', success: 'success', warning: 'warning', danger: 'danger', error: 'danger' };
const ICONS = {
  info: 'fas fa-info-circle',
  success: 'fas fa-check-circle',
  warning: 'fas fa-exclamation-triangle',
  danger: 'fas fa-exclamation-circle',
};

/** `<ds-alert variant="warning" title="Pay attention">Body</ds-alert>` */
export class DsAlert extends DsElement {
  static observedAttributes = ['variant', 'title', 'icon'];

  upgrade() {
    const existing = this.querySelector(':scope > .ds-alert');
    if (existing) {
      this._root = existing;
      return;
    }

    const root = el('div', 'ds-alert');
    root.setAttribute('role', 'alert');
    root.appendChild(icon(ICONS.info, 'ds-alert__icon'));
    const body = el('div');
    body.appendChild(el('div', 'ds-alert__title'));
    body.appendChild(el('div'));
    root.appendChild(body);
    moveChildren(this, body.lastChild);
    this.appendChild(root);
    this._root = root;
  }

  update() {
    if (!this._root) return;
    const key = VARIANTS[attr(this, 'variant', 'info')] || 'info';
    syncClasses(this._root, ['ds-alert', cls(`ds-alert--${key}`)], ['ds-alert']);

    const glyph = this._root.querySelector(':scope > .ds-alert__icon');
    if (glyph) {
      const name = attr(this, 'icon', ICONS[key]);
      if (glyph.className !== cls('ds-alert__icon', name)) glyph.className = cls('ds-alert__icon', name);
    }

    const title = this._root.querySelector('.ds-alert__title');
    const text = this.getAttribute('title');
    if (title) {
      title.textContent = text || '';
      setHidden(title, !text);
    }
  }
}

define('ds-alert', DsAlert);
