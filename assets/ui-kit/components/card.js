import { DsElement, define, attr, cls, syncClasses, el } from './core.js';

/**
 * `<ds-card title="Card title" padding="md">`
 * Children go to the body by default; `data-slot="header|footer|media"` moves them.
 */
export class DsCard extends DsElement {
  static observedAttributes = ['title', 'padding'];

  upgrade() {
    const existing = this.querySelector(':scope > .ds-card');
    if (existing) {
      this._root = existing;
      this._body = existing.querySelector('.ds-card__body');
      return;
    }

    // Children may still be appended in the same tick (client-side usage).
    queueMicrotask(() => {
      if (this.isConnected && !this._root) {
        this.build();
        this.update();
      }
    });
  }

  build() {
    const root = el('div', 'ds-card');
    const header = el('div', 'ds-card__header');
    const body = el('div', 'ds-card__body');
    const footer = el('div', 'ds-card__footer');

    const title = this.getAttribute('title');
    if (title) header.appendChild(el('span', null, title));

    for (const node of Array.from(this.childNodes)) {
      const slot = node.nodeType === 1 ? node.getAttribute('data-slot') : null;
      if (slot === 'header') header.appendChild(node);
      else if (slot === 'footer') footer.appendChild(node);
      else if (slot === 'media') root.appendChild(node);
      else body.appendChild(node);
    }

    if (header.childNodes.length) root.appendChild(header);
    root.appendChild(body);
    if (footer.childNodes.length) root.appendChild(footer);

    this.appendChild(root);
    this._root = root;
    this._body = body;
  }

  update() {
    if (!this._body) return;
    const padding = attr(this, 'padding', 'md');
    const bodyClass = padding === 'sm' ? 'ds-card__body--sm' : padding === 'lg' ? 'ds-card__body--lg' : '';
    syncClasses(this._body, ['ds-card__body', bodyClass], ['ds-card__body']);

    const title = this._root.querySelector(':scope > .ds-card__header > span');
    if (title && this.hasAttribute('title')) title.textContent = attr(this, 'title');
  }
}

define('ds-card', DsCard);
