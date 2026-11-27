import { DsElement, define, attr, cls, el } from './core.js';

const SIZES = { sm: 'text-sm', md: 'text-base', lg: 'text-lg', xl: 'text-2xl' };
const COLORS = {
  primary: 'text-secondary',
  secondary: 'text-secondary',
  success: 'text-emerald-500',
  danger: 'text-red-500',
  warning: 'text-amber-500',
  muted: 'text-gray-400',
};

/** `<ds-icon name="fas fa-star" size="lg" color="primary"></ds-icon>` */
export class DsIcon extends DsElement {
  static observedAttributes = ['name', 'icon', 'size', 'color'];

  upgrade() {
    const existing = this.querySelector(':scope > i');
    if (existing) {
      this._root = existing;
      return;
    }
    const root = el('i');
    root.setAttribute('aria-hidden', 'true');
    this.appendChild(root);
    this._root = root;
  }

  update() {
    if (!this._root) return;
    // "fas fa-star" is two classes, not one token: split before touching classList.
    const tokens = attr(this, 'name', attr(this, 'icon')).split(/\s+/).filter(Boolean);
    const size = SIZES[attr(this, 'size')];
    const color = COLORS[attr(this, 'color')];
    const next = [...tokens, 'inline-flex', 'items-center', 'justify-center', size, color].filter(Boolean);

    (this._managed || []).forEach((name) => {
      if (!next.includes(name)) this._root.classList.remove(name);
    });
    next.forEach((name) => this._root.classList.add(name));
    this._managed = next;
  }
}

define('ds-icon', DsIcon);
