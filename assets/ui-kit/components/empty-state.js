import { DsElement, define, attr, flag, cls, syncClasses, icon, el, moveChildren } from './core.js';

const DEFAULT_IMAGE = '/assets/images/empty_state.svg';

/**
 * `<ds-empty-state title="Nothing here" description="Try another filter">`
 * A action button can be passed with `data-slot="action"`.
 */
export class DsEmptyState extends DsElement {
  static observedAttributes = ['title', 'description', 'icon', 'image', 'spacious'];

  upgrade() {
    const existing = this.querySelector(':scope > .ds-empty');
    if (existing) {
      this._root = existing;
      return;
    }

    const root = el('div', 'ds-empty');
    const name = this.getAttribute('icon');
    if (name) {
      const glyph = icon(name, 'mb-3 text-5xl text-content-muted');
      glyph.style.opacity = '.35';
      root.appendChild(glyph);
    } else {
      const image = el('img', 'ds-empty__icon');
      image.src = attr(this, 'image', DEFAULT_IMAGE);
      image.alt = '';
      image.setAttribute('aria-hidden', 'true');
      image.loading = 'lazy';
      root.appendChild(image);
    }

    root.appendChild(el('h4', 'ds-empty__title'));

    let description = this.querySelector(':scope > [data-slot="description"]');
    if (!description) {
      description = el('p', 'ds-empty__desc');
      root.appendChild(description);
    } else {
      description.classList.add('ds-empty__desc');
      description.removeAttribute('data-slot');
      root.appendChild(description);
    }

    let action = this.querySelector(':scope > [data-slot="action"]');
    if (action) {
      action.removeAttribute('data-slot');
      const wrap = el('div', 'flex justify-center');
      wrap.appendChild(action);
      root.appendChild(wrap);
    }

    if (!description.childNodes.length && !action) moveChildren(this, description);

    this.appendChild(root);
    this._root = root;
  }

  update() {
    if (!this._root) return;
    syncClasses(this._root, ['ds-empty', flag(this, 'spacious') && 'ds-empty--spacious'], ['ds-empty']);

    const title = this._root.querySelector('.ds-empty__title');
    if (title) title.textContent = attr(this, 'title');

    const description = this._root.querySelector('.ds-empty__desc');
    const text = attr(this, 'description');
    if (description && text) {
      description.replaceChildren(...text.split('\n').map((line) => el('span', 'block', line)));
    }
  }
}

define('ds-empty-state', DsEmptyState);
