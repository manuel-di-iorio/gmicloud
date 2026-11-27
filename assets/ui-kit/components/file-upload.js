import { DsElement, define, attr, flag, cls, el, setHidden } from './core.js';

function formatSize(bytes) {
  if (bytes < 1024) return `${bytes} B`;
  if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
  return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

/**
 * `<ds-file-upload name="file" label="Upload a file" accept=".csv"></ds-file-upload>`
 * Drag & drop, file info and clear built in; the hidden input stays in the
 * light DOM so the file is submitted with the form.
 */
export class DsFileUpload extends DsElement {
  static observedAttributes = ['name', 'id', 'label', 'accept', 'placeholder', 'formats', 'max-size', 'info', 'hint', 'error', 'required', 'disabled'];

  connectedCallback() {
    super.connectedCallback();
    if (this._dsBound) return;
    this._dsBound = true;

    this._dropzone?.addEventListener('click', () => this._input?.click());

    ['dragenter', 'dragover'].forEach((type) => {
      this._dropzone?.addEventListener(type, (event) => {
        event.preventDefault();
        event.stopPropagation();
        this._dropzone.style.borderColor = 'var(--ds-color-secondary)';
      });
    });
    ['dragleave', 'drop'].forEach((type) => {
      this._dropzone?.addEventListener(type, (event) => {
        event.preventDefault();
        event.stopPropagation();
        this._dropzone.style.borderColor = '';
      });
    });
    this._dropzone?.addEventListener('drop', (event) => {
      const file = event.dataTransfer?.files?.[0];
      if (!file || !this._input) return;
      const transfer = new DataTransfer();
      transfer.items.add(file);
      this._input.files = transfer.files;
      this.showFile(file);
      this._input.dispatchEvent(new Event('change', { bubbles: true }));
    });

    this._input?.addEventListener('change', () => {
      const file = this._input.files?.[0];
      if (file) this.showFile(file);
    });

    this.querySelector('.ds-file__clear')?.addEventListener('click', () => this.clear());
  }

  upgrade() {
    const existing = this.querySelector(':scope > .ds-field');
    if (existing) {
      this._prebuilt = true;
      this._field = existing;
      this._dropzone = existing.querySelector('[data-file-upload]');
      this._input = existing.querySelector('input[type="file"]');
      this._info = existing.querySelector('.ds-file__info, [id$="-file-info"]');
      return;
    }

    const name = attr(this, 'name', 'file');
    const id = this.getAttribute('id') || name;

    const field = el('div', 'ds-field');
    const label = el('label', 'ds-field__label');
    label.htmlFor = `${id}-input`;
    field.appendChild(label);

    const dropzone = el('div', 'ds-file');
    dropzone.id = `${id}-dropzone`;
    dropzone.setAttribute('data-file-upload', id);
    const glyph = el('i', 'fas fa-cloud-upload-alt');
    glyph.style.cssText = 'font-size:1.875rem;color:var(--ds-color-content-muted);margin-bottom:0.75rem';
    const prompt = el('p');
    prompt.style.cssText = 'color:var(--ds-color-content);font-weight:500';
    const meta = el('p', 'ds-hint');
    dropzone.appendChild(glyph);
    dropzone.appendChild(prompt);
    dropzone.appendChild(meta);
    field.appendChild(dropzone);

    const input = el('input');
    input.type = 'file';
    input.id = `${id}-input`;
    input.className = 'hidden';
    input.style.display = 'none';
    input.name = name;
    field.appendChild(input);

    const info = el('div', cls('ds-panel', 'ds-panel--muted', 'ds-file__info', 'hidden'));
    info.style.cssText = 'display:none;align-items:center;gap:0.75rem;margin-top:0.5rem';
    const fileIcon = el('i', 'fas fa-file');
    fileIcon.style.cssText = 'color:var(--ds-color-secondary);font-size:1.25rem';
    const metaBox = el('div');
    metaBox.style.cssText = 'flex:1;min-width:0';
    const fileName = el('p', 'ds-file__name');
    fileName.style.fontWeight = '500';
    const fileSize = el('p', 'ds-file__size ds-hint');
    metaBox.appendChild(fileName);
    metaBox.appendChild(fileSize);
    const clear = el('button', 'ds-muted ds-file__clear');
    clear.type = 'button';
    clear.style.cssText = 'background:none;border:0;cursor:pointer';
    clear.appendChild(el('i', 'fas fa-times'));
    info.appendChild(fileIcon);
    info.appendChild(metaBox);
    info.appendChild(clear);
    field.appendChild(info);

    field.appendChild(el('div', 'ds-hint ds-file__info-text'));
    field.appendChild(el('div', 'ds-hint ds-file__hint'));
    field.appendChild(el('div', 'ds-error ds-file__error'));

    this.appendChild(field);
    this._field = field;
    this._dropzone = dropzone;
    this._input = input;
    this._info = info;
  }

  update() {
    if (!this._field) return;
    const id = this.getAttribute('id') || attr(this, 'name', 'file');

    if (!this._prebuilt) {
      const label = this._field.querySelector('.ds-field__label');
      const text = this.getAttribute('label');
      label.textContent = text || '';
      setHidden(label, !text);
      label.className = cls('ds-field__label', flag(this, 'required') && 'ds-field__label--required');

      this._input.accept = attr(this, 'accept', '.csv');
      this._input.disabled = flag(this, 'disabled');

      this._dropzone.querySelector('p').textContent = attr(this, 'placeholder', 'Clicca per selezionare il file');
      const metaParts = [this.getAttribute('formats'), this.getAttribute('max-size')].filter(Boolean);
      const meta = this._dropzone.querySelector('.ds-hint');
      meta.textContent = metaParts.join(' · ');
      setHidden(meta, metaParts.length === 0);

      const infoText = this._field.querySelector('.ds-file__info-text');
      setHidden(infoText, !this.getAttribute('info'));
      infoText.textContent = attr(this, 'info');

      const hint = this._field.querySelector('.ds-file__hint');
      setHidden(hint, !this.getAttribute('hint'));
      hint.textContent = attr(this, 'hint');

      const error = this._field.querySelector('.ds-file__error');
      setHidden(error, !this.getAttribute('error'));
      error.textContent = attr(this, 'error');
      this._dropzone.classList.toggle('ds-file--error', !!this.getAttribute('error'));
    }

    this._dropzone.id = `${id}-dropzone`;
    if (this.getAttribute('id')) this._input.id = `${id}-input`;
  }

  showFile(file) {
    if (this._dropzone) this._dropzone.style.display = 'none';
    if (this._info) this._info.style.display = 'flex';
    const name = this.querySelector('.ds-file__name') || this.querySelector(`#${CSS.escape(this._input.id.replace(/-input$/, '-file-name'))}`);
    const size = this.querySelector('.ds-file__size') || this.querySelector(`#${CSS.escape(this._input.id.replace(/-input$/, '-file-size'))}`);
    if (name) name.textContent = file.name;
    if (size) size.textContent = formatSize(file.size);
  }

  clear() {
    if (this._input) {
      this._input.value = '';
      this._input.dispatchEvent(new Event('change', { bubbles: true }));
    }
    if (this._info) this._info.style.display = 'none';
    if (this._dropzone) this._dropzone.style.display = 'block';
  }
}

define('ds-file-upload', DsFileUpload);
