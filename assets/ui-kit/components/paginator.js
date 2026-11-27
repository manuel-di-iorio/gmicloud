import { DsElement, define, attr, cls, el } from './core.js';

/**
 * `<ds-paginator page="1" total="5" url="/list.php?page={page}"></ds-paginator>`
 * `page` is 0-based, like the PHP helper.
 */
export class DsPaginator extends DsElement {
  static observedAttributes = ['page', 'total', 'url', 'max-buttons', 'first-last'];

  upgrade() {
    const existing = this.querySelector(':scope > .ds-pagination');
    if (existing) {
      this._prebuilt = true;
      this._root = existing;
      return;
    }
    const root = el('nav', 'ds-pagination');
    root.appendChild(el('div', 'ds-pagination__list'));
    this.appendChild(root);
    this._root = root;
  }

  update() {
    if (!this._root || this._prebuilt) return;
    const page = Math.max(0, parseInt(attr(this, 'page', '0'), 10) || 0);
    const total = parseInt(attr(this, 'total', '1'), 10) || 1;
    const pattern = attr(this, 'url', '?page={page}');
    const max = Math.max(1, parseInt(attr(this, 'max-buttons', '3'), 10) || 3);
    const firstLast = attr(this, 'first-last', 'true') !== 'false';
    const list = this._root.querySelector('.ds-pagination__list');
    if (!list) return;

    this._root.hidden = total <= 1;
    if (total <= 1) return;

    const href = (index) => pattern.replace('{page}', String(index));
    const nodes = [];

    const link = (index, label, options = {}) => {
      const node = el(options.active ? 'button' : 'a', cls('ds-pagination__btn', options.active && 'ds-pagination__btn--active'), label);
      if (node.tagName === 'A') node.setAttribute('href', href(index));
      if (options.rel) node.setAttribute('rel', options.rel);
      return node;
    };
    const dots = () => el('span', 'ds-pagination__btn ds-pagination__btn--disabled', '…');

    if (firstLast && page > 0) nodes.push(link(0, '««'));
    nodes.push(page > 0 ? link(page - 1, '«', { rel: 'prev' }) : el('span', 'ds-pagination__btn ds-pagination__btn--disabled', '«'));

    const half = Math.floor((max - 1) / 2);
    const start = Math.max(1, Math.min(page - half, total - 1 - max));
    const end = Math.min(total - 2, start + max - 1);

    nodes.push(link(0, '1', { active: page === 0 }));
    if (start > 1) nodes.push(dots());
    for (let i = start; i <= end; i += 1) nodes.push(link(i, String(i + 1), { active: i === page }));
    if (end < total - 2) nodes.push(dots());
    if (total > 1) nodes.push(link(total - 1, String(total), { active: page === total - 1 }));

    nodes.push(page < total - 1 ? link(page + 1, '»', { rel: 'next' }) : el('span', 'ds-pagination__btn ds-pagination__btn--disabled', '»'));
    if (firstLast && page < total - 1) nodes.push(link(total - 1, '»»'));

    list.replaceChildren(...nodes);
  }
}

define('ds-paginator', DsPaginator);
