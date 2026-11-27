import { DsElement, define, attr, flag, cls, el } from './core.js';

const KNOBS = { sm: { size: 16, shift: 13 }, md: { size: 18, shift: 15 }, lg: { size: 22, shift: 19 } };

/**
 * `<ds-toggle on href="/toggle.php?id=1" label-on="Enable" label-off="Disable">`
 * Presentation only: the anchor keeps its href (or the data-post-* contract
 * used by the PHP helper), so existing handlers keep working.
 */
export class DsToggle extends DsElement {
  static observedAttributes = ['on', 'href', 'size', 'label-on', 'label-off', 'url', 'method', 'body'];

  upgrade() {
    const existing = this.querySelector(':scope > .ds-toggle');
    if (existing) {
      this._root = existing;
      this._track = existing.querySelector('.ds-toggle__track');
      this._knob = existing.querySelector('.ds-toggle__knob');
      return;
    }

    const root = el('a', 'ds-toggle ui-toggle');
    const track = el('span', 'ds-toggle__track');
    const knob = el('span', 'ds-toggle__knob');
    track.appendChild(knob);
    root.appendChild(track);
    this.appendChild(root);
    this._root = root;
    this._track = track;
    this._knob = knob;
  }

  update() {
    if (!this._root) return;
    const on = flag(this, 'on');
    const size = KNOBS[attr(this, 'size', 'md')] ? attr(this, 'size', 'md') : 'md';
    const { size: knob, shift } = KNOBS[size];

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
