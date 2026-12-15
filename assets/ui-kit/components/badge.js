import { DsElement, define, attr, syncClasses, icon, moveChildren } from './core.js';

const VARIANTS = {
  default: 'ds-badge--neutral',
  neutral: 'ds-badge--neutral',
  primary: 'ds-badge--accent',
  accent: 'ds-badge--accent',
  success: 'ds-badge--success',
  danger: 'ds-badge--danger',
  warning: 'ds-badge--warning',
  info: 'ds-badge--neutral',
};

/** `<ds-badge variant="success">Active</ds-badge>` */
export class DsBadge extends DsElement {
  static observedAttributes = ['variant'];

  upgrade() {
    const existing = this.querySelector(':scope > .ds-badge');
    if (existing) {
      this._root = existing;
      return;
    }
    const root = document.createElement('span');
    const name = this.getAttribute('icon');
    if (name) root.appendChild(icon(name));
    moveChildren(this, root);
    this.appendChild(root);
    this._root = root;
  }

  update() {
    if (!this._root) return;
    const key = attr(this, 'variant', 'default');
    syncClasses(this._root, ['ds-badge', VARIANTS[key] || VARIANTS.default], ['ds-badge']);
  }
}

define('ds-badge', DsBadge);
