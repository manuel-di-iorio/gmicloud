import { DsElement, define, attr, flag, cls, el } from './core.js';

const KNOBS = { sm: { size: 15, shift: 13 }, md: { size: 17, shift: 16 }, lg: { size: 21, shift: 19 } };

/**
 * `<ds-toggle on label-on="Enable" label-off="Disable"></ds-toggle>` is a
 * standalone switch that toggles on click; with `href` (or the data-post-*
 * contract used by the PHP helper) it renders a link instead.
 */
export class DsToggle extends DsElement {
  static observedAttributes = ['on', 'href', 'size', 'label-on', 'label-off', 'url', 'method', 'body'];

  upgrade() {
    const existing = this.querySelector(':scope > .ds-toggle');
    if (existing) {
      this._root = existing;
      this._track = existing.querySelector('.ds-toggle__track');
      this._knob = existing.querySelector('.ds-toggle__knob');
      this.bindStandalone();
      return;
    }

    const hasUrl = this.hasAttribute('href') || this.hasAttribute('url');
    const root = el(hasUrl ? 'a' : 'button', 'ds-toggle ui-toggle');
    if (!hasUrl) root.setAttribute('type', 'button');
    const track = el('span', 'ds-toggle__track');
    const knob = el('span', 'ds-toggle__knob');
    track.appendChild(knob);
    root.appendChild(track);
    this.appendChild(root);
    this._root = root;
    this._track = track;
    this._knob = knob;
    this.bindStandalone();
  }

  bindStandalone() {
    if (!this._root || this._root.tagName !== 'BUTTON') return;
    this._root.addEventListener('click', () => this.toggleAttribute('on'));
  }

  update() {
    if (!this._root) return;
    const on = flag(this, 'on');
    const size = KNOBS[attr(this, 'size', 'md')] ? attr(this, 'size', 'md') : 'md';
    const { size: knob, shift } = KNOBS[size];

    if (this._root.tagName === 'A') {
      const url = this.getAttribute('href') ?? this.getAttribute('url') ?? '#';
      const method = attr(this, 'method', 'GET').toUpperCase();
      const body = this.getAttribute('body');

      if (method === 'POST' && body !== null) {
        this._root.setAttribute('href', 'javascript:void(0)');
        this._root.setAttribute('data-post-url', url);
        this._root.setAttribute('data-post-body', body);
        this._root.setAttribute('data-ui-toggle-post', '1');
      } else {
        this._root.setAttribute('href', url);
      }
    }

    const title = on ? attr(this, 'label-on', 'Enable') : attr(this, 'label-off', 'Disable');
    this._root.setAttribute('title', title);

    if (this._track) {
      this._track.className = cls(
        'ds-toggle__track',
        `ds-toggle__track--${size}`,
        on ? 'ds-toggle__track--on' : 'ds-toggle__track--off',
      );
    }
    if (this._knob) {
      this._knob.style.width = `${knob}px`;
      this._knob.style.height = `${knob}px`;
      this._knob.style.transform = `translateX(${on ? shift : 0}px)`;
    }

    this._root.setAttribute('aria-checked', on ? 'true' : 'false');
    this._root.setAttribute('role', 'switch');
  }
}

define('ds-toggle', DsToggle);
