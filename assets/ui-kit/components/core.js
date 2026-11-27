/**
 * GMI UI Kit — shared helpers for the design-system web components.
 *
 * The components live in the light DOM on purpose: they reuse the same
 * `.ds-*` classes as the PHP helpers, so markup rendered on the server keeps
 * working (and keeps its styles) before — or without — JavaScript.
 *
 * Two usage modes are supported:
 *   1. server rendered: `<ds-button variant="primary"><a class="ds-btn …">…</a></ds-button>`
 *      the component finds the inner control that PHP already printed and only
 *      keeps attributes and modifier classes in sync;
 *   2. client rendered (React/other): `<ds-button variant="primary">Save</ds-button>`
 *      the component builds the inner markup itself.
 */

export function define(name, ctor) {
  if (!customElements.get(name)) customElements.define(name, ctor);
}

export function cls(...parts) {
  return parts.filter(Boolean).join(' ');
}

export function attr(el, name, fallback = '') {
  const value = el.getAttribute(name);
  return value === null ? fallback : value;
}

export function flag(el, name) {
  const value = el.getAttribute(name);
  return value !== null && value !== 'false';
}

/**
 * Adds the wanted classes and drops stale ones owned by the component,
 * leaving unrelated utility classes (mb-4, min-w-0 …) untouched.
 */
export function syncClasses(el, wanted, ownedPrefixes) {
  const target = new Set(wanted.filter(Boolean));
  for (const name of Array.from(el.classList)) {
    const owned = ownedPrefixes.some((prefix) => name.startsWith(prefix));
    if (owned && !target.has(name)) el.classList.remove(name);
  }
  target.forEach((name) => el.classList.add(name));
}

/** Existing (server rendered) node, or a new one appended to the host. */
export function part(host, selector, build) {
  const existing = host.querySelector(selector);
  if (existing) return existing;
  const node = build();
  host.appendChild(node);
  return node;
}

/**
 * Hides/shows a node even when its CSS sets a display value
 * (`[hidden]` is overridden by any explicit `display` rule).
 */
export function setHidden(node, hidden) {
  if (!node) return;
  node.hidden = !!hidden;
  node.style.display = hidden ? 'none' : '';
}

export function moveChildren(from, to) {
  while (from.firstChild) to.appendChild(from.firstChild);
}

export function el(tag, className, text) {
  const node = document.createElement(tag);
  if (className) node.className = className;
  if (text !== undefined && text !== null) node.textContent = text;
  return node;
}

export function icon(name, className) {
  const node = el('i', cls(name, className));
  node.setAttribute('aria-hidden', 'true');
  return node;
}

/** Base class: one attributeChangedCallback that re-runs update(). */
export class DsElement extends HTMLElement {
  connectedCallback() {
    if (this._dsUpgraded) return;
    this._dsUpgraded = true;
    this.upgrade();
    this.update();
  }

  disconnectedCallback() {
    if (typeof this.teardown === 'function') this.teardown();
  }

  attributeChangedCallback() {
    if (this._dsUpgraded && this.isConnected) this.update();
  }

  upgrade() {}

  update() {}
}
