import { DsElement, define, attr, cls, el } from './core.js';

/** `<ds-tab label="First" id="one">…</ds-tab>` */
export class DsTab extends DsElement {}

/**
 * `<ds-tabs active="one"><ds-tab label="First" id="one">…</ds-tab></ds-tabs>`
 * Owns the tab behaviour (selection, lazy panels, breadcrumb sync) so the
 * component works on its own - main.js skips markup rendered by this element.
 */
export class DsTabs extends DsElement {
  static observedAttributes = ['active'];

  connectedCallback() {
    super.connectedCallback();
    if (this._dsBound) return;
    this._dsBound = true;
    this.addEventListener('click', (event) => {
      const btn = event.target.closest('.ds-tabs__btn');
      if (!btn || !this.contains(btn) || !btn.getAttribute('data-tab')) return;
      event.stopPropagation();
      this.select(btn.getAttribute('data-tab'));
    });
  }

  upgrade() {
    const existing = this.querySelector(':scope > .ds-tabs');
    if (existing) {
      this._root = existing;
      return;
    }

    // Children may still be appended in the same tick (client-side usage):
    // build on the next microtask so every <ds-tab> is present.
    queueMicrotask(() => {
      if (this.isConnected && !this._root) {
        this.build();
        this.update();
      }
    });
  }

  build() {
    const root = el('div', 'ds-tabs');
    const nav = el('div', 'ds-tabs__nav');
    nav.setAttribute('role', 'tablist');
    const panels = el('div', 'ds-tabs__panels');
    root.appendChild(nav);
    root.appendChild(panels);

    for (const [index, tab] of Array.from(this.querySelectorAll(':scope > ds-tab')).entries()) {
      const id = tab.getAttribute('id') || `tab-${index}`;
      const button = el('button', 'ds-tabs__btn');
      button.type = 'button';
      button.setAttribute('role', 'tab');
      button.setAttribute('data-tab', id);
      button.setAttribute('aria-controls', `panel-${id}`);
      const href = tab.getAttribute('href');
      if (href) button.setAttribute('data-href', href);
      const glyph = tab.getAttribute('icon');
      if (glyph) {
        const node = el('i', glyph);
        node.setAttribute('aria-hidden', 'true');
        button.appendChild(node);
      }
      button.appendChild(el('span', null, attr(tab, 'label', `Tab ${index + 1}`)));
      nav.appendChild(button);

      const panel = el('div', 'ds-tabs__panel');
      panel.id = `panel-${id}`;
      panel.setAttribute('role', 'tabpanel');
      while (tab.firstChild) panel.appendChild(tab.firstChild);
      panels.appendChild(panel);
      tab.remove();
    }

    this.appendChild(root);
    this._root = root;
  }

  update() {
    const declared = this.getAttribute('active');
    if (declared && declared !== this._active) this.select(declared, { emit: false });
    else if (!declared && !this._active) {
      const first = this._root?.querySelector('.ds-tabs__btn');
      if (first) this.select(first.getAttribute('data-tab'), { emit: false });
    }
  }

  get activeTab() {
    return this._active || null;
  }

  select(tabId, { emit = true } = {}) {
    if (!tabId || !this._root) return;
    const changed = this._active !== tabId;
    this._active = tabId;

    const buttons = this._root.querySelectorAll('.ds-tabs__btn');
    buttons.forEach((button) => {
      const isActive = button.getAttribute('data-tab') === tabId;
      button.classList.toggle('is-active', isActive);
      button.setAttribute('aria-selected', isActive ? 'true' : 'false');
    });

    const panels = this._root.querySelectorAll('.ds-tabs__panel');
    panels.forEach((panel) => {
      panel.classList.remove('is-active', 'hidden');
      panel.hidden = true;
    });

    const panel = this._root.querySelector(`#panel-${CSS.escape(tabId)}`) ||
      Array.from(panels).find((node) => node.id === `panel-${tabId}`);
    if (panel) {
      panel.classList.add('is-active');
      panel.classList.remove('hidden');
      panel.hidden = false;
      this.loadPanel(panel);
      panel.dispatchEvent(new CustomEvent('tabshown', { bubbles: true }));
    }

    const active = this._root.querySelector(`.ds-tabs__btn[data-tab="${CSS.escape(tabId)}"]`);
    if (active) this.syncBreadcrumb(active, tabId);

    if (this.getAttribute('active') !== tabId) this.setAttribute('active', tabId);
    if (emit) this.syncUrl(tabId);
    if (changed && emit) {
      this.dispatchEvent(new CustomEvent('ds-tab-change', { detail: { tab: tabId, panel }, bubbles: true }));
    }
  }

  loadPanel(panel) {
    const url = panel.getAttribute('data-url');
    if (!url || panel.getAttribute('data-loaded') !== 'false') return;
    panel.setAttribute('data-loaded', 'loading');
    fetch(url)
      .then((response) => response.text())
      .then((html) => {
        panel.innerHTML = html;
        panel.setAttribute('data-loaded', 'true');
        panel.querySelectorAll('script').forEach((script) => {
          const next = document.createElement('script');
          if (script.src) next.src = script.src;
          else next.textContent = script.textContent;
          script.parentNode.replaceChild(next, script);
        });
        panel.dispatchEvent(new CustomEvent('tabloaded', { bubbles: true }));
        if (window.tippy) window.tippy(panel.querySelectorAll('[data-tippy-content]'));
      })
      .catch(() => panel.setAttribute('data-loaded', 'false'));
  }

  /** Keeps the active tab in the URL so a reload reopens the selected panel. */
  syncUrl(tabId) {
    if (!window.history || !window.history.replaceState) return;
    const active = this._root?.querySelector(`.ds-tabs__btn[data-tab="${CSS.escape(tabId)}"]`);
    const href = active?.getAttribute('data-href');
    if (href) {
      const target = new URL(href, window.location.href);
      window.history.replaceState(null, '', target.toString());
      return;
    }
    const param = this.getAttribute('url-param');
    if (!param) return;
    const url = new URL(window.location.href);
    url.searchParams.set(param, tabId);
    window.history.replaceState(null, '', url.toString());
  }

  syncBreadcrumb(button, tabId) {
    const crumbs = document.getElementById('ds-breadcrumbs');
    if (!crumbs) return;
    const tabCrumb = crumbs.querySelector('[data-crumb-tab]');
    const baseCrumb = crumbs.querySelector('[data-crumb-base]');
    const first = this._root.querySelector('.ds-tabs__btn');
    if (!tabCrumb || !first) return;

    const isFirst = tabId === first.getAttribute('data-tab');
    const item = tabCrumb.closest('li');
    if (isFirst) {
      if (item) item.hidden = true;
      tabCrumb.removeAttribute('aria-current');
      if (baseCrumb) baseCrumb.setAttribute('aria-current', 'page');
      return;
    }
    if (item) item.hidden = false;
    tabCrumb.setAttribute('aria-current', 'page');
    const label = button.querySelector('span');
    tabCrumb.textContent = label ? label.textContent : button.textContent.trim();
    if (baseCrumb) baseCrumb.removeAttribute('aria-current');
  }
}

define('ds-tab', DsTab);
define('ds-tabs', DsTabs);
