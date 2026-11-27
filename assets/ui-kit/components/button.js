import { DsElement, define, attr, flag, cls, syncClasses, icon } from './core.js';

const VARIANTS = new Set([
  'primary', 'secondary', 'accent', 'light', 'outline-light',
  'ghost', 'ghost-light', 'text', 'danger', 'success', 'warning',
]);
const SIZES = new Set(['sm', 'md', 'lg', 'icon']);

/** `<ds-button variant="primary" size="md" href="/x">Save</ds-button>` */
export class DsButton extends DsElement {
  static observedAttributes = [
    'variant', 'size', 'href', 'target', 'rel', 'disabled', 'loading', 'type', 'full',
  ];

  upgrade() {
    const existing = this.querySelector(':scope > .ds-btn');
    if (existing) {
      this._control = existing;
      return;
    }

    const href = this.getAttribute('href');
    const control = document.createElement(href ? 'a' : 'button');
    if (!href) control.setAttribute('type', attr(this, 'type', 'button'));

    const left = this.getAttribute('icon');
    const right = this.getAttribute('icon-right');
    if (left) control.appendChild(icon(left));
    while (this.firstChild) control.appendChild(this.firstChild);
    if (right) control.appendChild(icon(right));

    this.appendChild(control);
    this._control = control;
  }

  update() {
    const control = this._control;
    if (!control) return;

    const variant = VARIANTS.has(attr(this, 'variant')) ? attr(this, 'variant') : 'primary';
    const size = SIZES.has(attr(this, 'size')) ? attr(this, 'size') : 'md';
    syncClasses(
      control,
      ['ds-btn', `ds-btn--${variant}`, `ds-btn--${size}`, flag(this, 'full') && 'ds-btn--full'],
      ['ds-btn'],
    );

    const href = this.getAttribute('href');
    if (href !== null) {
      control.setAttribute('href', href);
      const target = this.getAttribute('target');
      const rel = this.getAttribute('rel') || (target === '_blank' ? 'noopener noreferrer' : null);
      target ? control.setAttribute('target', target) : control.removeAttribute('target');
      rel ? control.setAttribute('rel', rel) : control.removeAttribute('rel');
    }

    this.syncLoading();
    this.syncDisabled();
  }

  syncLoading() {
    const loading = flag(this, 'loading');
    const spinner = this.querySelector(':scope > [data-ds-loading]');
    if (loading && !spinner) {
      const node = document.createElement('span');
      node.className = 'ds-spinner ds-spinner--sm';
      node.setAttribute('aria-hidden', 'true');
      node.setAttribute('data-ds-loading', '');
      this._control.insertBefore(node, this._control.firstChild);
    } else if (!loading && spinner) {
      spinner.remove();
    }
  }

  syncDisabled() {
    const disabled = flag(this, 'disabled');
    const control = this._control;
    if (control.tagName === 'BUTTON') {
      control.disabled = disabled;
    } else if (disabled) {
      control.setAttribute('aria-disabled', 'true');
      control.setAttribute('tabindex', '-1');
    } else {
      control.removeAttribute('aria-disabled');
      control.removeAttribute('tabindex');
    }
  }
}

define('ds-button', DsButton);

export default DsButton;
