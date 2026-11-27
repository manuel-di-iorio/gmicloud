import { DsElement, define, attr, cls, el } from './core.js';

/**
 * `<ds-actions-menu><button>Edit</button><hr data-divider><button danger>Delete</button></ds-actions-menu>`
 */
export class DsActionsMenu extends DsElement {
  static observedAttributes = ['trigger-icon', 'trigger-label', 'open'];

  connectedCallback() {
    super.connectedCallback();
    if (this._dsBound) return;
    this._dsBound = true;

    this.addEventListener('click', (event) => {
      const trigger = event.target.closest('.ds-actions__trigger');
      if (trigger && this.contains(trigger)) {
        event.stopPropagation();
        this.toggle();
        return;
      }
      if (event.target.closest('.ds-actions__item')) this.close();
    });

    this._onDocumentClick = (event) => {
      if (!this.contains(event.target)) this.close();
    };
    document.addEventListener('click', this._onDocumentClick);
    this.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') this.close();
    });
  }

  disconnectedCallback() {
    document.removeEventListener('click', this._onDocumentClick);
  }

  upgrade() {
    const existing = this.querySelector(':scope > .ds-actions');
    if (existing) {
      this._root = existing;
      this._dropdown = existing.querySelector('.ds-actions__dropdown');
      this._trigger = existing.querySelector('.ds-actions__trigger');
      return;
    }

    const root = el('div', 'ds-actions ui-actions-menu');
    const trigger = el('button', 'ds-actions__trigger ui-actions-menu__trigger');
    trigger.type = 'button';
    trigger.setAttribute('aria-expanded', 'false');
    const glyph = el('i', attr(this, 'trigger-icon', 'fas fa-ellipsis-v'));
    trigger.appendChild(glyph);
    const label = this.getAttribute('trigger-label');
    if (label) {
      trigger.setAttribute('aria-label', label);
      trigger.setAttribute('data-tippy-content', label);
    }

    const dropdown = el('div', 'ds-actions__dropdown ui-actions-menu__dropdown hidden');
    for (const node of Array.from(this.childNodes)) {
      if (node.nodeType !== 1) continue;
      if (node.tagName === 'HR' || node.hasAttribute('data-divider')) {
        dropdown.appendChild(el('div', 'ds-actions__divider'));
        continue;
      }
      if (node.tagName !== 'A' && node.tagName !== 'BUTTON') continue;
      node.classList.add('ds-actions__item');
      if (node.hasAttribute('danger') || node.hasAttribute('data-danger')) {
        node.classList.add('ds-actions__item--danger');
        node.removeAttribute('danger');
        node.removeAttribute('data-danger');
      }
      dropdown.appendChild(node);
    }

    root.appendChild(trigger);
    root.appendChild(dropdown);
    this.appendChild(root);
    this._root = root;
    this._trigger = trigger;
    this._dropdown = dropdown;
  }

  get isOpen() {
    return !!this._dropdown && !this._dropdown.classList.contains('hidden');
  }

  open() {
    this._dropdown?.classList.remove('hidden');
    this._trigger?.setAttribute('aria-expanded', 'true');
    this.setAttribute('open', '');
  }

  close() {
    this._dropdown?.classList.add('hidden');
    this._trigger?.setAttribute('aria-expanded', 'false');
    this.removeAttribute('open');
    if (this._dropdown) this._dropdown.style.marginTop = '';
  }

  toggle() {
    if (this.isOpen) this.close();
    else this.open();
  }

  update() {
    if (!this._dropdown) return;
    if (this.hasAttribute('open') && !this.isOpen) this.open();
    else if (!this.hasAttribute('open') && this.isOpen) this.close();
  }
}

define('ds-actions-menu', DsActionsMenu);
