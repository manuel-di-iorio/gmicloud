import { DsElement, define, attr, flag, cls, syncClasses, el, setHidden } from './core.js';

const TEXT_TYPES = new Set(['text', 'email', 'password', 'number', 'date', 'search', 'tel', 'url']);
let counter = 0;

/**
 * `<ds-input name="title" label="Title" placeholder="…"></ds-input>`
 * `type="select"` takes `<option>` children, `type="textarea"` renders a textarea.
 * The control is a real form element in the light DOM, so forms keep submitting.
 */
export class DsInput extends DsElement {
  static observedAttributes = [
    'label', 'type', 'value', 'placeholder', 'required', 'disabled', 'hint', 'error', 'name', 'id',
  ];

  upgrade() {
    const existing = this.querySelector(':scope > .ds-field');
    if (existing) {
      this._prebuilt = true;
      this._field = existing;
      this._control = existing.querySelector('input, select, textarea');
      return;
    }

    const kind = attr(this, 'type', 'text');
    const field = el('div', 'ds-field');
    const label = el('label', 'ds-field__label');
    field.appendChild(label);

    let control;
    if (kind === 'select') {
      control = el('select', 'ds-select ds-input');
      for (const option of Array.from(this.querySelectorAll(':scope > option'))) control.appendChild(option);
    } else if (kind === 'textarea') {
      control = el('textarea', 'ds-textarea');
    } else {
      control = el('input', 'ds-input');
      control.type = TEXT_TYPES.has(kind) ? kind : 'text';
    }
    field.appendChild(control);
    field.appendChild(el('div', 'ds-hint'));
    field.appendChild(el('div', 'ds-error'));

    this.appendChild(field);
    this._field = field;
    this._control = control;
  }

  update() {
    if (!this._control || this._prebuilt) return;

    const hostId = this.getAttribute('id');
    const id = hostId
      ? `${hostId}-input`
      : (this.getAttribute('name') || `ds-input-${++counter}`);
    this._control.id = id;
    this._control.name = attr(this, 'name');

    const label = this._field.querySelector('.ds-field__label');
    const text = this.getAttribute('label');
    label.textContent = text || '';
    label.htmlFor = id;
    setHidden(label, !text);

    this._control.placeholder = attr(this, 'placeholder');
    this._control.required = flag(this, 'required');
    this._control.disabled = flag(this, 'disabled');
    if (this.hasAttribute('value')) this._control.value = attr(this, 'value');

    syncClasses(
      this._control,
      [
        this.getAttribute('type') === 'textarea' ? 'ds-textarea' : 'ds-input',
        this.getAttribute('type') === 'select' && 'ds-select',
        this.getAttribute('error') && 'ds-input--error',
      ],
      ['ds-input', 'ds-textarea', 'ds-select'],
    );

    const hint = this._field.querySelector('.ds-hint');
    hint.textContent = attr(this, 'hint');
    setHidden(hint, !this.getAttribute('hint'));

    const error = this._field.querySelector('.ds-error');
    error.textContent = attr(this, 'error');
    setHidden(error, !this.getAttribute('error'));
  }

  get value() {
    return this._control ? this._control.value : attr(this, 'value');
  }

  set value(next) {
    if (this._control) this._control.value = next;
  }
}

/** `<ds-checkbox name="accept" checked label="Accept" description="Optional"></ds-checkbox>` */
export class DsCheckbox extends DsElement {
  static observedAttributes = ['label', 'description', 'icon', 'checked', 'disabled', 'name', 'value'];

  upgrade() {
    // Server-rendered markup wraps the row in .ds-field; client-side usage
    // may provide the .ds-checkbox directly, so accept both.
    const existing = this.querySelector(':scope > .ds-field, :scope > .ds-checkbox');
    if (existing) {
      this._prebuilt = true;
      this._input = existing.querySelector('input');
      return;
    }

    const field = el('div', 'ds-field');
    const label = el('label', 'ds-checkbox');
    const input = el('input');
    input.type = 'checkbox';
    const text = el('span');
    label.appendChild(input);
    label.appendChild(text);
    field.appendChild(label);
    this.appendChild(field);
    this._field = field;
    this._input = input;
  }

  update() {
    if (!this._input || this._prebuilt) return;

    this._input.name = attr(this, 'name');
    this._input.value = attr(this, 'value', '1');
    this._input.checked = flag(this, 'checked');
    this._input.disabled = flag(this, 'disabled');

    const text = this._field.querySelector('.ds-checkbox > span');
    const label = attr(this, 'label');
    const description = attr(this, 'description');
    const glyph = attr(this, 'icon');
    text.replaceChildren();

    if (label) {
      const bold = el('b', null, label);
      text.appendChild(bold);
    }
    if (description) {
      text.appendChild(document.createElement('br'));
      const small = el('small', 'ds-hint');
      if (glyph) {
        const icon = el('i', glyph);
        small.appendChild(icon);
        small.appendChild(document.createTextNode(' '));
      }
      small.appendChild(document.createTextNode(description));
      text.appendChild(small);
    }
    setHidden(text, !label && !description);
  }

  get checked() {
    return !!this._input && this._input.checked;
  }

  set checked(next) {
    if (this._input) this._input.checked = !!next;
  }
}

/** `<ds-search name="q" placeholder="Cerca…"></ds-search>` */
export class DsSearch extends DsElement {
  static observedAttributes = ['name', 'value', 'placeholder', 'aria-label'];

  connectedCallback() {
    super.connectedCallback();
    if (this._dsBound) return;
    this._dsBound = true;

    this.addEventListener('click', (event) => {
      const clear = event.target.closest('.ds-search__clear');
      if (!clear || !this.contains(clear)) return;
      event.preventDefault();
      const input = this.querySelector('.ds-search__input');
      if (!input) return;
      input.value = '';
      this.setAttribute('value', '');
      input.focus();
      if (input.form) input.form.submit();
    });

    this.addEventListener('input', (event) => {
      if (event.target.classList.contains('ds-search__input')) this.syncClear(event.target.value !== '');
    });
  }

  upgrade() {
    const existing = this.querySelector(':scope > .ds-search');
    if (existing) {
      this._prebuilt = true;
      this._root = existing;
      this._input = existing.querySelector('.ds-search__input');
      return;
    }

    const root = el('div', 'ds-search');
    const icon = el('span', 'ds-search__icon');
    const glyph = el('i', 'fas fa-search');
    glyph.setAttribute('aria-hidden', 'true');
    icon.appendChild(glyph);

    const input = el('input', 'ds-search__input');
    input.type = 'text';
    input.setAttribute('data-ds-search-input', '');

    const clear = el('button', 'ds-search__clear');
    clear.type = 'button';
    clear.setAttribute('aria-label', 'Cancella ricerca');
    clear.appendChild(el('i', 'fas fa-times'));

    root.appendChild(icon);
    root.appendChild(input);
    root.appendChild(clear);
    this.appendChild(root);
    this._root = root;
    this._input = input;
  }

  update() {
    if (!this._input) return;

    const name = attr(this, 'name', 'q');
    this._input.name = name;
    this._input.placeholder = attr(this, 'placeholder', 'Cerca...');
    this._input.setAttribute('aria-label', attr(this, 'aria-label', 'Cerca'));
    if (this.hasAttribute('value') && this._input.value !== attr(this, 'value')) {
      this._input.value = attr(this, 'value');
    }
    if (this._prebuilt && !this.getAttribute('id')) {
      this._input.id = `ds-search-${++counter}`;
    }
    this.syncClear(this._input.value !== '');
  }

  syncClear(visible) {
    if (!this._root) return;
    let clear = this._root.querySelector('.ds-search__clear');
    if (!clear) {
      clear = el('button', 'ds-search__clear');
      clear.type = 'button';
      clear.setAttribute('aria-label', 'Cancella ricerca');
      clear.appendChild(el('i', 'fas fa-times'));
      this._root.appendChild(clear);
    }
    setHidden(clear, !visible);
  }

  get value() {
    return this._input ? this._input.value : '';
  }
}

define('ds-input', DsInput);
define('ds-checkbox', DsCheckbox);
define('ds-search', DsSearch);
