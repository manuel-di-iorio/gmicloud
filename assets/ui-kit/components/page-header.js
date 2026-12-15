import { DsElement, define, attr, cls, el, moveChildren } from './core.js';

/**
 * `<ds-page-header heading="Game" desc="…" badge="New" back-url="/games.php">`
 * Extra actions can be passed with `data-slot="actions"`.
 *
 * `heading` is used instead of `title` because the native title attribute
 * would make the browser show a tooltip over the whole header.
 */
export class DsPageHeader extends DsElement {
  static observedAttributes = ['heading', 'title', 'desc', 'badge', 'badge-variant', 'back-url', 'back-label'];

  upgrade() {
    const legacyTitle = this.getAttribute('title');
    if (legacyTitle !== null) {
      if (!this.hasAttribute('heading')) this.setAttribute('heading', legacyTitle);
      this.removeAttribute('title');
    }

    const existing = this.querySelector(':scope > .ds-page-header');
    if (existing) {
      this._prebuilt = true;
      this._root = existing;
      return;
    }

    const root = el('div', cls('ds-page-header', 'ui-page-header'));
    const row = el('div', 'ds-page-header__row');

    const backUrl = this.getAttribute('back-url');
    if (backUrl) {
      const back = el('a', 'ds-page-header__back');
      back.setAttribute('href', backUrl);
      const label = this.getAttribute('back-label');
      if (label) {
        back.setAttribute('aria-label', label);
        back.setAttribute('data-tippy-content', label);
      }
      const glyph = el('i', 'fas fa-arrow-left');
      glyph.setAttribute('aria-hidden', 'true');
      back.appendChild(glyph);
      row.appendChild(back);
    }

    const column = el('div', 'min-w-0');
    column.appendChild(el('div', 'ds-page-header__badge'));
    column.appendChild(el('h1', 'ui-page-header_h1'));
    column.appendChild(el('p', 'ds-page-header__desc'));
    row.appendChild(column);

    const slot = el('div', cls('ds-page-header__slot', 'ui-page-header__slot'));
    row.appendChild(slot);

    root.appendChild(row);
    this.appendChild(root);
    this._root = root;
  }

  update() {
    if (!this._root || this._prebuilt) return;

    const heading = this._root.querySelector('.ui-page-header_h1');
    if (heading) heading.textContent = attr(this, 'heading', attr(this, 'title'));

    const desc = this._root.querySelector('.ds-page-header__desc');
    const text = this.getAttribute('desc');
    if (desc) {
      desc.textContent = text || '';
      desc.hidden = !text;
    }

    const badgeBox = this._root.querySelector('.ds-page-header__badge');
    const badge = this.getAttribute('badge');
    if (badgeBox) {
      badgeBox.replaceChildren();
      badgeBox.hidden = !badge;
      if (badge) {
        const node = document.createElement('ds-badge');
        node.setAttribute('variant', attr(this, 'badge-variant', 'neutral'));
        node.textContent = badge;
        badgeBox.appendChild(node);
      }
    }
  }
}

define('ds-page-header', DsPageHeader);
