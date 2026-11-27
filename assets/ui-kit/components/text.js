import { DsElement, define, attr, flag, cls, syncClasses, el, moveChildren } from './core.js';

/** `<ds-area-title inverted>Area</ds-area-title>` */
export class DsAreaTitle extends DsElement {
  static observedAttributes = ['inverted'];

  upgrade() {
    const existing = this.querySelector(':scope > .ds-area-title');
    if (existing) {
      this._root = existing;
      return;
    }
    const root = el('h3', 'ds-area-title');
    moveChildren(this, root);
    this.appendChild(root);
    this._root = root;
  }

  update() {
    if (!this._root) return;
    syncClasses(
      this._root,
      ['ds-area-title', flag(this, 'inverted') && 'ds-area-title--inverted'],
      ['ds-area-title'],
    );
  }
}

/** `<ds-social href="https://discord.gg/…" icon="fab fa-discord" label="Discord"></ds-social>` */
export class DsSocial extends DsElement {
  static observedAttributes = ['href', 'icon', 'label'];

  upgrade() {
    const existing = this.querySelector(':scope > .ds-social');
    if (existing) {
      this._root = existing;
      return;
    }
    const root = el('a', 'ds-social');
    root.setAttribute('target', '_blank');
    root.setAttribute('rel', 'noopener noreferrer');
    root.appendChild(el('i'));
    this.appendChild(root);
    this._root = root;
  }

  update() {
    if (!this._root) return;
    const href = this.getAttribute('href');
    if (href !== null) this._root.setAttribute('href', href);
    const label = this.getAttribute('label');
    label ? this._root.setAttribute('aria-label', label) : this._root.removeAttribute('aria-label');
    const glyph = this._root.querySelector('i');
    if (glyph) glyph.className = attr(this, 'icon');
  }
}

/** `<ds-prose><p>…</p></ds-prose>` */
export class DsProse extends DsElement {
  upgrade() {
    const existing = this.querySelector(':scope > .ds-prose');
    if (existing) {
      this._root = existing;
      return;
    }
    const root = el('div', cls('ds-prose', 'prose', 'max-w-none'));
    moveChildren(this, root);
    this.appendChild(root);
    this._root = root;
  }
}

/** `<ds-code code="gmi_init(GAME_ID, 'secret');"></ds-code>` */
export class DsCode extends DsElement {
  static observedAttributes = ['code'];

  upgrade() {
    const existing = this.querySelector(':scope > .ds-code');
    if (existing) {
      this._root = existing;
      return;
    }
    const root = el('pre', 'ds-code');
    if (!this.hasAttribute('code')) moveChildren(this, root);
    this.appendChild(root);
    this._root = root;
  }

  update() {
    if (!this._root || !this.hasAttribute('code')) return;
    this._root.textContent = attr(this, 'code');
  }
}

define('ds-area-title', DsAreaTitle);
define('ds-social', DsSocial);
define('ds-prose', DsProse);
define('ds-code', DsCode);
