import { DsElement, define, attr, cls, flag, syncClasses, el, setHidden } from './core.js';

/**
 * `<ds-modal id="edit" title="Edit" size="md" open>…</ds-modal>`
 *
 * Server rendered modals keep their `.ds-modal-overlay` (and its id, so the
 * legacy `openModal('edit')` helpers keep addressing it); the component only
 * adds behaviour and the `open` attribute API for client-side usage.
 */
export class DsModal extends DsElement {
  static observedAttributes = ['open', 'title', 'size', 'close-button', 'footer-right'];

  connectedCallback() {
    super.connectedCallback();
    if (this._dsBound) return;
    this._dsBound = true;

    if (this._prebuilt) return;

    this.addEventListener('mousedown', (event) => {
      if (event.target === this._overlay) this._armed = true;
    });
    this.addEventListener('mouseup', (event) => {
      const dismiss = this._armed && event.target === this._overlay;
      this._armed = false;
      if (dismiss) this.close();
    });
    this.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && this.isOpen) this.close();
    });
  }

  upgrade() {
    const existing = this.querySelector(':scope > .ds-modal-overlay');
    if (existing) {
      this._prebuilt = true;
      this._overlay = existing;
      this._dialog = existing.querySelector('.ds-modal');
      return;
    }

    const overlay = el('div', 'ds-modal-overlay hidden');
    const dialog = el('div', 'ds-modal');
    dialog.setAttribute('role', 'dialog');
    dialog.setAttribute('aria-modal', 'true');
    overlay.appendChild(dialog);

    const header = el('div', 'ds-modal__header');
    header.appendChild(el('h3', 'ds-modal__title'));
    const close = el('button', 'ds-modal__close', '×');
    close.type = 'button';
    close.setAttribute('aria-label', 'Chiudi');
    close.addEventListener('click', () => this.close());
    header.appendChild(close);

    const body = el('div', 'ds-modal__body');
    const footer = el('div', 'ds-modal__footer');

    for (const node of Array.from(this.childNodes)) {
      const slot = node.nodeType === 1 ? node.getAttribute('data-slot') : null;
      if (slot === 'footer') footer.appendChild(node);
      else body.appendChild(node);
    }

    dialog.appendChild(header);
    dialog.appendChild(body);
    if (footer.childNodes.length) dialog.appendChild(footer);

    this.appendChild(overlay);
    this._overlay = overlay;
    this._dialog = dialog;
  }

  get isOpen() {
    return !!this._overlay && !this._overlay.classList.contains('hidden');
  }

  show() {
    if (this._overlay) this._overlay.classList.remove('hidden');
    this.setAttribute('open', '');
    return this;
  }

  close() {
    if (this._overlay) this._overlay.classList.add('hidden');
    this.removeAttribute('open');
    return this;
  }

  toggle() {
    return this.isOpen ? this.close() : this.show();
  }

  update() {
    if (!this._overlay) return;

    const size = attr(this, 'size', 'md');
    const sizeClass = {
      sm: 'ds-modal--sm',
      md: 'ds-modal--md',
      lg: 'ds-modal--lg',
      xl: 'ds-modal--xl',
    }[size] || 'ds-modal--md';
    syncClasses(this._dialog, [sizeClass], ['ds-modal--']);

    const title = this._dialog.querySelector('.ds-modal__title');
    if (title && this.hasAttribute('title')) title.textContent = attr(this, 'title');

    const header = this._dialog.querySelector('.ds-modal__header');
    if (header && this.hasAttribute('title')) setHidden(header, !attr(this, 'title'));

    const close = this._dialog.querySelector('.ds-modal__close');
    if (close && this.hasAttribute('close-button')) setHidden(close, !flag(this, 'close-button'));

    const footer = this._dialog.querySelector('.ds-modal__footer');
    if (footer) footer.classList.toggle('ds-modal__footer--right', flag(this, 'footer-right'));

    const before = this.isOpen;
    if (this.hasAttribute('open') && !before) {
      this._overlay.classList.remove('hidden');
      this.dispatchEvent(new CustomEvent('ds-modal-open', { bubbles: true }));
    } else if (!this.hasAttribute('open') && before && !this._prebuilt) {
      this._overlay.classList.add('hidden');
      this.dispatchEvent(new CustomEvent('ds-modal-close', { bubbles: true }));
    }
  }
}

define('ds-modal', DsModal);
