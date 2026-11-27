import { DsElement, define, attr, el } from './core.js';

function bar(width, height) {
  const node = el('div', 'ds-skeleton');
  node.style.height = height;
  node.style.width = width;
  return node;
}

const PARTS = {
  text: () => [bar('100%', '0.875rem')],
  title: () => [bar('60%', '1.25rem')],
  avatar: () => [bar('2.75rem', '2.75rem')],
  chart: () => [bar('100%', '16rem')],
  stat: () => {
    const row = el('div', 'ds-stat');
    const box = bar('2.75rem', '2.75rem');
    box.style.flexShrink = '0';
    const column = el('div');
    column.style.cssText = 'flex:1;display:flex;flex-direction:column;gap:0.5rem';
    column.appendChild(bar('50%', '1.25rem'));
    column.appendChild(bar('70%', '0.875rem'));
    row.appendChild(box);
    row.appendChild(column);
    return [row];
  },
  'table-row': () => {
    const row = el('div');
    row.style.cssText = 'display:flex;align-items:center;gap:1rem;padding:0.75rem 1rem';
    ['6%', '22%', '16%', '14%', '18%', '8%'].forEach((width) => row.appendChild(bar(width, '0.75rem')));
    return [row];
  },
};

/**
 * `<ds-skeleton type="text" count="2">` — placeholder blocks while data loads.
 * Server-rendered markup (the wrapper with `.ds-skeleton` children) is reused.
 */
export class DsSkeleton extends DsElement {
  static observedAttributes = ['type', 'count'];

  upgrade() {
    if (this.querySelector('.ds-skeleton')) {
      this._prebuilt = true;
      return;
    }
    const wrapper = el('div');
    wrapper.style.cssText = 'display:flex;flex-direction:column;gap:0.75rem;padding:0.5rem 0';
    this.appendChild(wrapper);
    this._wrapper = wrapper;
  }

  update() {
    if (this._prebuilt || !this._wrapper) return;
    const type = PARTS[attr(this, 'type', 'text')] ? attr(this, 'type', 'text') : 'text';
    const count = Math.max(1, parseInt(attr(this, 'count', '1'), 10) || 1);
    this._wrapper.replaceChildren();
    for (let i = 0; i < count; i += 1) PARTS[type]().forEach((node) => this._wrapper.appendChild(node));
  }
}

define('ds-skeleton', DsSkeleton);
