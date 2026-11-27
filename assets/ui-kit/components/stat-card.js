import { DsElement, define, attr, icon, el, moveChildren } from './core.js';

/** `<ds-stat value="1,234" label="Scores" icon="fas fa-star"></ds-stat>` */
export class DsStat extends DsElement {
  static observedAttributes = ['value', 'label', 'icon'];

  upgrade() {
    const existing = this.querySelector(':scope > .ds-stat');
    if (existing) {
      this._root = existing;
      return;
    }

    const root = el('div', 'ds-stat');
    const name = this.getAttribute('icon');
    if (name) {
      const box = el('div', 'ds-stat__icon');
      box.appendChild(icon(name));
      root.appendChild(box);
    }
    const column = el('div', 'min-w-0');
    column.appendChild(el('div', 'ds-stat__value'));
    column.appendChild(el('div', 'ds-stat__label'));
    root.appendChild(column);

    this.appendChild(root);
    this._root = root;
  }

  update() {
    if (!this._root) return;
    const value = this._root.querySelector('.ds-stat__value');
    const label = this._root.querySelector('.ds-stat__label');
    if (value) value.textContent = attr(this, 'value');
    if (label) label.textContent = attr(this, 'label');
  }
}

define('ds-stat', DsStat);
