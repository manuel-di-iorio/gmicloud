import { DsElement, define, attr, el } from './core.js';

/** `<ds-breadcrumb label="Home" href="/home.php">` — one crumb. */
export class DsBreadcrumb extends DsElement {}

/**
 * `<ds-breadcrumbs><ds-breadcrumb label="Home" href="/">…</ds-breadcrumbs>`
 */
export class DsBreadcrumbs extends DsElement {
  upgrade() {
    const existing = this.querySelector(':scope > .ds-breadcrumbs');
    if (existing) {
      this._root = existing;
      return;
    }

    const root = el('nav', 'ds-breadcrumbs');
    root.setAttribute('aria-label', 'Breadcrumb');
    const list = el('ol');
    root.appendChild(list);

    const crumbs = Array.from(this.querySelectorAll(':scope > ds-breadcrumb'));
    crumbs.forEach((crumb, index) => {
      if (crumb.id) root.id = root.id || crumb.id;
      const item = el('li');
      if (index > 0) {
        const separator = el('span', null, '/');
        separator.setAttribute('aria-hidden', 'true');
        item.appendChild(separator);
      }
      const label = attr(crumb, 'label');
      const href = crumb.getAttribute('href');
      const current = crumb.hasAttribute('current') ? crumb.getAttribute('current') !== 'false' : index === crumbs.length - 1;
      const node = href && !current ? el('a', null, label) : el('span', null, label);
      if (href && !current) node.setAttribute('href', href);
      if (current) node.setAttribute('aria-current', 'page');
      item.appendChild(node);
      if (crumb.hasAttribute('hidden')) item.hidden = true;
      list.appendChild(item);
      crumb.remove();
    });

    this.appendChild(root);
    this._root = root;
  }

  update() {
    if (!this._root) return;
    const className = this.getAttribute('class');
    if (className !== null) this._root.className = `ds-breadcrumbs ${className}`.trim();
  }
}

define('ds-breadcrumb', DsBreadcrumb);
define('ds-breadcrumbs', DsBreadcrumbs);
