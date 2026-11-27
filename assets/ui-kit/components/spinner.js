import { DsElement, define, attr, cls, syncClasses, el } from './core.js';

const SIZES = { sm: 'ds-spinner--sm', md: 'ds-spinner--md', lg: 'ds-spinner--lg', xl: 'ds-spinner--xl' };

/**
 * `<ds-spinner size="md">` — inline, or `<ds-spinner size="xl" label="Loading…">`
 * for a centred block.
 */
export class DsSpinner extends DsElement {
  static observedAttributes = ['size', 'label'];

  upgrade() {
    const existing = this.querySelector(':scope > .ds-spinner');
    if (existing) {
      this._root = existing;
      return;
    }
    const root = el('span', 'ds-spinner');
    this.appendChild(root);
    this._root = root;
  }

  update() {
    if (!this._root) return;
    const size = attr(this, 'size', 'md');
    syncClasses(this._root, ['ds-spinner', SIZES[size] || SIZES.md], ['ds-spinner']);

    const label = this.getAttribute('label');
    if (label) {
      this._root.setAttribute('role', 'status');
      this._root.setAttribute('aria-label', label);
    } else {
      this._root.removeAttribute('aria-label');
      this._root.removeAttribute('role');
    }
  }
}

define('ds-spinner', DsSpinner);
