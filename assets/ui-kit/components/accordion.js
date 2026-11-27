import { DsElement, define, attr, el } from './core.js';

/** `<ds-accordion-item title="First item">…</ds-accordion-item>` */
export class DsAccordionItem extends DsElement {}

/**
 * `<ds-accordion open="0">…</ds-accordion>` — one item open at a time unless
 * the `multiple` attribute is set. With no children items the server rendered
 * `.ds-faq` markup is reused.
 */
export class DsAccordion extends DsElement {
  static observedAttributes = ['open', 'multiple'];

  connectedCallback() {
    super.connectedCallback();
    if (this._dsBound) return;
    this._dsBound = true;
    this.addEventListener('click', (event) => {
      const button = event.target.closest('.ds-faq__q');
      if (!button || !this.contains(button)) return;
      event.stopPropagation();
      this.toggleItem(button);
    });
  }

  upgrade() {
    const existing = this.querySelector(':scope > .ds-faq');
    if (existing) {
      this._root = existing;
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
    const root = el('div', 'ds-faq');
    for (const item of Array.from(this.querySelectorAll(':scope > ds-accordion-item'))) {
      const wrapper = el('div', 'ds-faq__item');
      const button = el('button', 'ds-faq__q');
      button.type = 'button';
      button.setAttribute('aria-expanded', 'false');
      button.appendChild(el('span', null, attr(item, 'title')));

      const glyphBox = el('span', 'ds-faq__icon');
      const glyph = el('i', 'fas fa-chevron-down');
      glyphBox.appendChild(glyph);
      button.appendChild(glyphBox);

      const answer = el('div', 'ds-faq__a');
      const inner = el('div', 'ds-faq__a-inner');
      while (item.firstChild) inner.appendChild(item.firstChild);
      answer.appendChild(inner);

      wrapper.appendChild(button);
      wrapper.appendChild(answer);
      if (item.hasAttribute('open')) wrapper.classList.add('is-open');
      root.appendChild(wrapper);
      item.remove();
    }

    this.appendChild(root);
    this._root = root;
  }

  update() {
    if (!this._root) return;
    const open = this.getAttribute('open');
    if (open === null) return;
    const items = Array.from(this._root.querySelectorAll(':scope > .ds-faq__item'));
    const index = Number(open);
    items.forEach((item, i) => {
      const isOpen = item.id ? item.id === open : i === index;
      item.classList.toggle('is-open', isOpen);
      const button = item.querySelector('.ds-faq__q');
      if (button) button.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
  }

  toggleItem(button) {
    const item = button.parentElement;
    if (!item) return;
    const isOpen = item.classList.contains('is-open');
    if (!item.classList.contains('ds-faq__item')) {
      item.classList.toggle('is-open');
      return;
    }

    if (!this.hasAttribute('multiple')) {
      this._root.querySelectorAll('.ds-faq__item.is-open').forEach((node) => {
        node.classList.remove('is-open');
        const q = node.querySelector('.ds-faq__q');
        if (q) q.setAttribute('aria-expanded', 'false');
      });
    }

    item.classList.toggle('is-open', !isOpen);
    button.setAttribute('aria-expanded', !isOpen ? 'true' : 'false');
    this.dispatchEvent(new CustomEvent('ds-accordion-toggle', {
      detail: { item, open: !isOpen },
      bubbles: true,
    }));
  }
}

define('ds-accordion-item', DsAccordionItem);
define('ds-accordion', DsAccordion);
