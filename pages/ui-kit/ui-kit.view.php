<?php
$dsSnippet = static function (string $html, string $lang = ''): string {
  $langAttr = $lang !== '' ? ' data-lang="' . htmlspecialchars($lang, ENT_QUOTES, 'UTF-8') . '"' : '';
  return '<div class="ui-kit-code"' . $langAttr . '><button type="button" class="ui-kit-code__copy" aria-label="Copy code">Copy</button>'
    . '<pre><code>' . htmlspecialchars($html, ENT_QUOTES, 'UTF-8') . '</code></pre></div>';
};
?>
<style>
  .ui-kit-tag {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-family: ui-monospace, Consolas, "Andale Mono", monospace;
    font-size: 0.64rem;
    font-weight: 600;
    letter-spacing: 0.04em;
    line-height: 1.4;
    text-transform: uppercase;
    padding: 0.24rem 0.5rem;
    border: 1px solid var(--ds-color-border);
    background: var(--ds-color-surface-muted);
    color: var(--ds-color-content-muted);
  }
  .ui-kit-code {
    position: relative;
    margin: 0.75rem 0 0;
    background: var(--ds-color-surface-muted);
    border: 1px solid var(--ds-color-border);
  }
  .ui-kit-code pre {
    margin: 0;
    padding: 0.75rem 4.75rem 0.75rem 1rem;
    overflow-x: auto;
  }
  .ui-kit-code code {
    display: block;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
    color: var(--ds-color-content);
    font-family: ui-monospace, Consolas, "Andale Mono", monospace;
    font-size: 0.8rem;
    line-height: 1.55;
  }
  .ui-kit-code__copy {
    position: absolute;
    top: 0.45rem;
    right: 0.45rem;
    padding: 0.25rem 0.55rem;
    border: 1px solid var(--ds-color-border);
    background: var(--ds-color-surface);
    color: var(--ds-color-content-muted);
    font-size: 0.65rem;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    cursor: pointer;
    transition: color var(--ds-transition-fast), border-color var(--ds-transition-fast);
  }
  .ui-kit-code__copy:hover {
    color: var(--ds-color-content);
    border-color: var(--ds-color-content-muted);
  }
  .ui-kit-code__copy.is-copied {
    color: var(--ds-color-success);
    border-color: var(--ds-color-success);
  }
  .ui-kit-tok-tag { color: #4615B2; font-weight: 600; }
  .ui-kit-tok-attr { color: var(--ui-kit-brand); }
  .ui-kit-tok-string { color: var(--ds-color-success); }
  .ui-kit-tok-punct { color: var(--ds-color-content-muted); }
  .ui-kit-tok-keyword { color: #4615B2; font-weight: 600; }
  .ui-kit-tok-fn { color: var(--ui-kit-brand); }
  .ui-kit-tok-number { color: #b45309; }
  .ui-kit-tok-comment { color: var(--ds-color-content-muted); font-style: italic; }

  .ui-kit-page {
    padding-top: 1.5rem;
  }
  .ui-kit-page .ui-kit-tag {
    flex-shrink: 0;
  }
  .ui-kit-hero {
    position: relative;
    display: grid;
    grid-template-columns: minmax(0, 1.15fr) minmax(280px, 0.85fr);
    gap: clamp(1.5rem, 4vw, 3.5rem);
    align-items: center;
    overflow: hidden;
    padding: clamp(1.5rem, 3vw, 2.75rem);
    border: 1px solid var(--ds-color-border);
    border-top: 3px solid var(--ui-kit-brand);
    background:
      radial-gradient(circle at 100% 0, rgba(222, 154, 70, 0.14), transparent 34%),
      var(--ds-color-surface);
  }
  .ui-kit-page {
    --ui-kit-brand: #0389ed;
    --ui-kit-brand-deep: #06183d;
  }
  .ui-kit-hero::before {
    content: "";
    position: absolute;
    inset: 0;
    pointer-events: none;
    background-image: linear-gradient(rgba(17, 24, 39, 0.035) 1px, transparent 1px), linear-gradient(90deg, rgba(17, 24, 39, 0.035) 1px, transparent 1px);
    background-size: 28px 28px;
    mask-image: linear-gradient(90deg, transparent, black 55%);
  }
  .ui-kit-hero__copy,
  .ui-kit-hero__visual {
    position: relative;
    z-index: 1;
  }
  .ui-kit-eyebrow {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-family: ui-monospace, Consolas, "Andale Mono", monospace;
    font-size: 0.68rem;
    font-weight: 600;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    color: var(--ui-kit-brand);
  }
  .ui-kit-eyebrow__dot {
    width: 0.42rem;
    height: 0.42rem;
    background: var(--ui-kit-brand);
  }
  .ui-kit-version {
    margin-left: 0.35rem;
    padding-left: 0.6rem;
    border-left: 1px solid var(--ds-color-border);
    color: var(--ds-color-content-muted);
  }
  .ui-kit-hero__title {
    max-width: 12ch;
    margin: 1rem 0 1.1rem;
    color: var(--ds-color-content);
    font-size: clamp(2.15rem, 3.8vw, 3.35rem);
    font-weight: 700;
    letter-spacing: -0.055em;
    line-height: 1.02;
  }
  .ui-kit-hero__title span {
    color: var(--ui-kit-brand);
  }
  .ui-kit-hero__lead {
    max-width: 56ch;
    margin: 0;
    color: var(--ds-color-content-muted);
    font-size: 0.98rem;
    line-height: 1.7;
  }
  .ui-kit-hero__actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.6rem;
    margin-top: 1.5rem;
  }
  .ui-kit-hero__visual {
    display: flex;
    justify-content: center;
    min-width: 0;
  }
  .ui-kit-window {
    width: 100%;
    max-width: 430px;
    border: 1px solid #1f2937;
    background: var(--ds-color-code-surface);
    color: #e5e7eb;
    font-family: ui-monospace, Consolas, "Andale Mono", monospace;
  }
  .ui-kit-window__bar {
    display: flex;
    align-items: center;
    gap: 0.32rem;
    padding: 0.6rem 0.75rem;
    border-bottom: 1px solid #3d3d3d;
    background: #232323;
  }
  .ui-kit-window__dot {
    width: 0.5rem;
    height: 0.5rem;
    border-radius: 50%;
    background: #6b7280;
  }
  .ui-kit-window__dot:first-child { background: #d97706; }
  .ui-kit-window__bar em {
    margin-left: auto;
    color: #9ca3af;
    font-size: 0.64rem;
    font-style: normal;
  }
  .ui-kit-window pre {
    margin: 0;
    padding: 1rem;
    overflow-x: auto;
    font-size: 0.74rem;
    line-height: 1.75;
  }
  .ui-kit-window code {
    color: #e5e7eb;
    font-family: inherit;
  }
  .ui-kit-code-tag { color: #f2cc7c; }
  .ui-kit-code-attr { color: #7dd3c7; }
  .ui-kit-code-string { color: #a7f3d0; }
  .ui-kit-code-punct { color: #9ca3af; }
  .ui-kit-window__footer {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    padding: 0.65rem 0.8rem;
    border-top: 1px solid #3d3d3d;
    color: #9ca3af;
    font-size: 0.65rem;
  }
  .ui-kit-window__footer i { color: var(--ui-kit-brand); }
  .ui-kit-section {
    margin-top: 3.25rem;
  }
  .ui-kit-section__head {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 1rem;
    margin-bottom: 1rem;
    padding-bottom: 0.8rem;
    border-bottom: 1px solid var(--ds-color-border);
  }
  .ui-kit-kicker {
    display: block;
    margin-bottom: 0.3rem;
    color: var(--ui-kit-brand);
    font-family: ui-monospace, Consolas, "Andale Mono", monospace;
    font-size: 0.64rem;
    letter-spacing: 0.1em;
    text-transform: uppercase;
  }
  .ui-kit-section__head h2,
  .ui-kit-components-head h2 {
    margin: 0;
    border: 0;
    padding: 0;
    color: var(--ds-color-content);
    font-size: 1.35rem;
    font-weight: 700;
    letter-spacing: -0.025em;
  }
  .ui-kit-download {
    display: grid;
    grid-template-columns: minmax(0, 1.15fr) minmax(260px, 0.85fr);
    gap: 1.25rem;
  }
  .ui-kit-download__copy {
    padding: 1.25rem;
    border: 1px solid var(--ds-color-border);
    background: var(--ds-color-surface);
  }
  .ui-kit-download__copy p {
    margin: 0 0 1rem;
    color: var(--ds-color-content-muted);
    font-size: 0.92rem;
    line-height: 1.7;
  }
  .ui-kit-download__copy .ds-btn { margin-bottom: 0.25rem; }
  .ui-kit-download__note {
    display: flex;
    gap: 0.5rem;
    align-items: flex-start;
    margin-top: 1rem !important;
    font-size: 0.8rem !important;
  }
  .ui-kit-download__note i {
    margin-top: 0.2rem;
    color: var(--ui-kit-brand);
  }
  .ui-kit-files {
    border: 1px solid var(--ds-color-border);
    background: var(--ds-color-surface);
  }
  .ui-kit-file {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    min-height: 4rem;
    padding: 0.75rem 0.9rem;
    border-bottom: 1px solid var(--ds-color-border);
  }
  .ui-kit-file:last-child { border-bottom: 0; }
  .ui-kit-file__icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 2rem;
    height: 2rem;
    flex: 0 0 2rem;
    background: var(--ds-color-surface-muted);
    color: var(--ui-kit-brand);
    font-size: 0.8rem;
  }
  .ui-kit-file code {
    display: block;
    color: var(--ds-color-content);
    font-family: ui-monospace, Consolas, "Andale Mono", monospace;
    font-size: 0.72rem;
    overflow-wrap: anywhere;
  }
  .ui-kit-file small {
    display: block;
    margin-top: 0.2rem;
    color: var(--ds-color-content-muted);
    font-size: 0.72rem;
  }
  .ui-kit-file .ui-kit-tag {
    margin-left: auto;
    font-size: 0.58rem;
    padding: 0.15rem 0.35rem;
  }
  .ui-kit-steps {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    border: 1px solid var(--ds-color-border);
    background: var(--ds-color-surface);
  }
  .ui-kit-step {
    padding: 1.15rem;
    border-right: 1px solid var(--ds-color-border);
  }
  .ui-kit-step:last-child { border-right: 0; }
  .ui-kit-step__num {
    display: block;
    margin-bottom: 0.65rem;
    color: var(--ui-kit-brand);
    font-family: ui-monospace, Consolas, "Andale Mono", monospace;
    font-size: 0.68rem;
    letter-spacing: 0.08em;
  }
  .ui-kit-step h3 {
    margin: 0 0 0.4rem;
    color: var(--ds-color-content);
    font-size: 0.88rem;
    font-weight: 700;
  }
  .ui-kit-step p {
    margin: 0;
    color: var(--ds-color-content-muted);
    font-size: 0.8rem;
    line-height: 1.55;
  }
  .ui-kit-guide {
    display: grid;
    grid-template-columns: minmax(0, 1.3fr) minmax(240px, 0.7fr);
    gap: 1.25rem;
    margin-top: 1.25rem;
  }
  .ui-kit-guide__code {
    min-width: 0;
  }
  .ui-kit-guide__label {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    margin-bottom: 0.5rem;
    color: var(--ds-color-content-muted);
    font-family: ui-monospace, Consolas, "Andale Mono", monospace;
    font-size: 0.68rem;
    text-transform: uppercase;
    letter-spacing: 0.08em;
  }
  .ui-kit-guide .ui-kit-code { margin-top: 0; }
  .ui-kit-note {
    padding: 1.15rem;
    border: 1px solid var(--ds-color-border);
    background: var(--ds-color-surface-muted);
  }
  .ui-kit-note h3 {
    margin: 0 0 0.5rem;
    color: var(--ds-color-content);
    font-size: 0.88rem;
    font-weight: 700;
  }
  .ui-kit-note p {
    margin: 0;
    color: var(--ds-color-content-muted);
    font-size: 0.8rem;
    line-height: 1.6;
  }
  .ui-kit-note ul {
    margin: 0.75rem 0 0;
    padding-left: 1rem;
    color: var(--ds-color-content-muted);
    font-size: 0.78rem;
    line-height: 1.7;
  }
  .ui-kit-components-head {
    margin-top: 3.5rem;
    padding-bottom: 0.8rem;
    border-bottom: 1px solid var(--ds-color-border);
  }
  .ui-kit-components-head p {
    max-width: 64ch;
    margin: 0.45rem 0 0;
    color: var(--ds-color-content-muted);
    font-size: 0.88rem;
    line-height: 1.6;
  }
  .ui-kit-index {
    display: flex;
    flex-wrap: wrap;
    gap: 0.4rem;
    margin-top: 0.9rem;
  }
  .ui-kit-index a {
    padding: 0.3rem 0.5rem;
    border: 1px solid var(--ds-color-border);
    background: var(--ds-color-surface);
    color: var(--ds-color-content-muted);
    font-size: 0.72rem;
    line-height: 1.3;
    text-decoration: none;
    transition: color var(--ds-transition-fast), border-color var(--ds-transition-fast), background var(--ds-transition-fast);
  }
  .ui-kit-index a:hover,
  .ui-kit-index a:focus-visible {
    border-color: var(--ui-kit-brand);
    background: rgba(222, 154, 70, 0.08);
    color: var(--ui-kit-brand);
  }
  .ui-kit-page > h2 {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    scroll-margin-top: 1.5rem;
    margin: 3rem 0 0.85rem;
    padding: 0 0 0.65rem;
    border-bottom: 1px solid var(--ds-color-border);
    color: var(--ds-color-content);
    font-size: 1.05rem;
    font-weight: 700;
    letter-spacing: -0.015em;
  }
  .ui-kit-page > h2 .ui-kit-tag { float: none; }
  @media (max-width: 900px) {
    .ui-kit-hero,
    .ui-kit-download,
    .ui-kit-guide {
      grid-template-columns: minmax(0, 1fr);
    }
    .ui-kit-hero__visual { justify-content: flex-start; }
    .ui-kit-window { max-width: none; }
    .ui-kit-steps { grid-template-columns: minmax(0, 1fr); }
    .ui-kit-step {
      border-right: 0;
      border-bottom: 1px solid var(--ds-color-border);
    }
    .ui-kit-step:last-child { border-bottom: 0; }
  }
  @media (max-width: 640px) {
    .ui-kit-page { padding-top: 1rem; }
    .ui-kit-hero { padding: 1.25rem; }
    .ui-kit-hero__title { font-size: 2.05rem; }
    .ui-kit-section__head { align-items: flex-start; }
    .ui-kit-download__copy { padding: 1rem; }
    .ui-kit-page > h2 { margin-top: 2.25rem; }
  }
</style>

<div class="internal-page ui-kit-page">
  <section id="introduction" class="ui-kit-hero">
    <div class="ui-kit-hero__copy">
      <h2 class="ui-kit-hero__title">GMI <span>UI Kit</span></h2>
      <p class="ui-kit-hero__lead">
        A small, framework-agnostic component library built from compiled CSS, SCSS sources and standards-based custom elements.
        Use the same markup in plain HTML, PHP, React, Vue, Svelte or any other stack.
      </p>
      <div class="ui-kit-hero__actions">
        <a class="ds-btn ds-btn--primary ds-btn--md" href="/assets/ui-kit/dist/gmi-ui-kit-1.0.0.zip" download>
          <i class="fas fa-download" aria-hidden="true"></i> Download UI Kit
        </a>
        <a class="ds-btn ds-btn--secondary ds-btn--md" href="#how-to-use">How to use</a>
      </div>
    </div>
    <div class="ui-kit-hero__visual" aria-hidden="true">
      <div class="ui-kit-window">
        <div class="ui-kit-window__bar">
          <span class="ui-kit-window__dot"></span><span class="ui-kit-window__dot"></span><span class="ui-kit-window__dot"></span>
          <em>example.html</em>
        </div>
        <pre><code><span class="ui-kit-code-tag">&lt;ds-button</span> <span class="ui-kit-code-attr">variant</span><span class="ui-kit-code-punct">=</span><span class="ui-kit-code-string">"primary"</span><span class="ui-kit-code-punct">&gt;</span>
  Save
<span class="ui-kit-code-tag">&lt;/ds-button&gt;</span>

<span class="ui-kit-code-tag">&lt;ds-alert</span> <span class="ui-kit-code-attr">variant</span><span class="ui-kit-code-punct">=</span><span class="ui-kit-code-string">"info"</span><span class="ui-kit-code-punct">&gt;</span>
  Your changes were saved.
<span class="ui-kit-code-tag">&lt;/ds-alert&gt;</span></code></pre>
      </div>
    </div>
  </section>

  <section id="download" class="ui-kit-section">
    <div class="ui-kit-section__head">
      <div><span class="ui-kit-kicker">Get the package</span><h2>Download</h2></div>
    </div>
    <div class="ui-kit-download">
      <div class="ui-kit-download__copy">
        <p>Download the complete package and use it in any project. It contains the compiled CSS, the SCSS sources, all web components and a standalone example.</p>
        <a class="ds-btn ds-btn--primary ds-btn--md" href="/assets/ui-kit/dist/gmi-ui-kit-1.0.0.zip" download>
          <i class="fas fa-download" aria-hidden="true"></i> Download UI Kit
        </a>
        <p class="ui-kit-download__note"><i class="fas fa-info-circle" aria-hidden="true"></i><span>Icons use Font Awesome 5. Include it from a CDN, or swap the icon classes for your own icon set.</span></p>
      </div>
      <div class="ui-kit-files">
        <div class="ui-kit-file"><span class="ui-kit-file__icon"><i class="fas fa-palette"></i></span><div><code>css/gmi-ui-kit.css</code><small>Design tokens, utilities and ds-* classes</small></div><span class="ui-kit-tag">CSS</span></div>
        <div class="ui-kit-file"><span class="ui-kit-file__icon"><i class="fab fa-sass"></i></span><div><code>scss/</code><small>Source partials and tokens for deep customization</small></div><span class="ui-kit-tag">SCSS</span></div>
        <div class="ui-kit-file"><span class="ui-kit-file__icon"><i class="fas fa-code"></i></span><div><code>js/components/</code><small>Vanilla custom elements imported by index.js</small></div><span class="ui-kit-tag">JS</span></div>
        <div class="ui-kit-file"><span class="ui-kit-file__icon"><i class="fas fa-file-code"></i></span><div><code>example.html</code><small>Full gallery with every component</small></div><span class="ui-kit-tag">HTML</span></div>
        <div class="ui-kit-file"><span class="ui-kit-file__icon"><i class="fas fa-image"></i></span><div><code>images/</code><small>Logo and empty-state illustration</small></div><span class="ui-kit-tag">ASSETS</span></div>
        <div class="ui-kit-file"><span class="ui-kit-file__icon"><i class="fas fa-book-open"></i></span><div><code>README.md</code><small>Installation, usage and theming notes</small></div><span class="ui-kit-tag">DOC</span></div>
      </div>
    </div>
  </section>

  <section id="how-to-use" class="ui-kit-section">
    <div class="ui-kit-section__head">
      <div><span class="ui-kit-kicker">Quick start</span><h2>How to use</h2></div>
    </div>
    <div class="ui-kit-steps">
      <div class="ui-kit-step"><span class="ui-kit-step__num">01</span><h3>Load the styles</h3><p>Copy the package into your project and include the compiled stylesheet.</p></div>
      <div class="ui-kit-step"><span class="ui-kit-step__num">02</span><h3>Import the module</h3><p>Load the component module once per page. ES modules need HTTP or HTTPS, not <code>file://</code>.</p></div>
      <div class="ui-kit-step"><span class="ui-kit-step__num">03</span><h3>Use the tags</h3><p>Write the custom-element tags anywhere in your HTML and theme through CSS variables.</p></div>
    </div>
    <div class="ui-kit-guide">
      <div class="ui-kit-guide__code">
        <div class="ui-kit-guide__label"><span>Quick start</span><span>HTML</span></div>
        <?= $dsSnippet(<<<'HTML'
<link rel="stylesheet" href="css/gmi-ui-kit.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<script type="module" src="js/components/index.js"></script>

<ds-button variant="primary" size="md">Save</ds-button>
<ds-alert variant="info" title="Info">Your changes were saved.</ds-alert>
HTML
        ) ?>
      </div>
    </div>
  </section>

  <div id="components" class="ui-kit-components-head">
    <span class="ui-kit-kicker">Reference</span>
    <h2>Components</h2>
    <p>Every component below is a plain custom element. Use the index to jump to a section or copy a snippet.</p>
    <nav id="component-index" class="ui-kit-index" aria-label="Component sections"></nav>
  </div>

  <h2 class="mt-8 border-b border-default pb-2">Buttons</h2>
  <div class="ds-panel" style="display:flex;flex-wrap:wrap;gap:0.5rem;align-items:center">
    <ds-button variant="primary" size="md">Primary</ds-button>
    <ds-button variant="secondary" size="md">Secondary</ds-button>
    <ds-button variant="ghost" size="md">Ghost</ds-button>
    <ds-button variant="danger" size="md">Danger</ds-button>
    <ds-button variant="success" size="md">Success</ds-button>
    <ds-button variant="warning" size="md">Warning</ds-button>
    <ds-button variant="text" size="md">Text</ds-button>
    <ds-button variant="primary" size="sm">Small</ds-button>
    <ds-button variant="secondary" size="lg">Large</ds-button>
    <ds-button variant="secondary" size="icon" icon="fas fa-cog" aria-label="Settings"></ds-button>
    <ds-button variant="primary" size="md" loading>Loading</ds-button>
    <ds-button variant="primary" size="md" disabled>Disabled</ds-button>
    <ds-button variant="primary" size="md" href="/documentation">Link</ds-button>
  </div>
  <div class="ds-panel" style="background:#111827;display:flex;flex-wrap:wrap;gap:0.5rem;align-items:center">
    <ds-button variant="light" size="md">Light</ds-button>
    <ds-button variant="outline-light" size="md">Outline light</ds-button>
    <ds-button variant="ghost-light" size="md">Ghost light</ds-button>
  </div>
  <div class="ds-panel">
    <ds-button variant="primary" size="md" full>Full width</ds-button>
  </div>
  <?= $dsSnippet(<<<'HTML'
<!-- Variants -->
<ds-button variant="primary" size="md">Primary</ds-button>
<ds-button variant="secondary" size="md">Secondary</ds-button>
<ds-button variant="ghost" size="md">Ghost</ds-button>
<ds-button variant="danger" size="md">Danger</ds-button>
<ds-button variant="success" size="md">Success</ds-button>
<ds-button variant="warning" size="md">Warning</ds-button>
<ds-button variant="text" size="md">Text</ds-button>

<!-- Variants for dark backgrounds -->
<ds-button variant="light" size="md">Light</ds-button>
<ds-button variant="outline-light" size="md">Outline light</ds-button>
<ds-button variant="ghost-light" size="md">Ghost light</ds-button>

<!-- Sizes -->
<ds-button variant="primary" size="sm">Small</ds-button>
<ds-button variant="primary" size="md">Medium</ds-button>
<ds-button variant="primary" size="lg">Large</ds-button>
<ds-button variant="secondary" size="icon" icon="fas fa-cog" aria-label="Settings"></ds-button>

<!-- States and options -->
<ds-button variant="primary" size="md" icon="fas fa-save">With icon</ds-button>
<ds-button variant="primary" size="md" loading>Loading</ds-button>
<ds-button variant="primary" size="md" disabled>Disabled</ds-button>
<ds-button variant="primary" size="md" full>Full width</ds-button>
<ds-button variant="primary" size="md" href="/documentation">Link</ds-button>
HTML
  ) ?>

  <h2 class="mt-8 border-b border-default pb-2">Alerts</h2>
  <ds-alert variant="info" title="Info">Informational message</ds-alert>
  <ds-alert variant="success" title="Success">Operation completed</ds-alert>
  <ds-alert variant="warning" title="Warning">Pay attention</ds-alert>
  <ds-alert variant="danger" title="Error">Something went wrong</ds-alert>
  <?= $dsSnippet(<<<'HTML'
<ds-alert variant="info" title="Info">Informational message</ds-alert>
<ds-alert variant="success" title="Success">Operation completed</ds-alert>
<ds-alert variant="warning" title="Warning">Pay attention</ds-alert>
<ds-alert variant="danger" title="Error">Something went wrong</ds-alert>
HTML
  ) ?>

  <h2 class="mt-8 border-b border-default pb-2">Badges</h2>
  <div class="ds-panel" style="display:flex;flex-wrap:wrap;gap:0.5rem">
    <ds-badge>Neutral</ds-badge>
    <ds-badge variant="accent">Accent</ds-badge>
    <ds-badge variant="success">Success</ds-badge>
    <ds-badge variant="warning">Warning</ds-badge>
    <ds-badge variant="danger">Danger</ds-badge>
  </div>
  <?= $dsSnippet(<<<'HTML'
<ds-badge>Neutral</ds-badge>
<ds-badge variant="accent">Accent</ds-badge>
<ds-badge variant="success">Success</ds-badge>
<ds-badge variant="warning">Warning</ds-badge>
<ds-badge variant="danger">Danger</ds-badge>
HTML
  ) ?>

  <h2 class="mt-8 border-b border-default pb-2">Cards</h2>
  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:1rem">
    <ds-card title="Padding sm" padding="sm">
      <p class="ds-muted">Compact card body content.</p>
      <ds-button variant="secondary" size="sm" data-slot="footer">Action</ds-button>
    </ds-card>
    <ds-card title="Padding md (default)" padding="md">
      <p class="ds-muted">Standard card body content.</p>
      <ds-button variant="secondary" size="sm" data-slot="footer">Action</ds-button>
    </ds-card>
    <ds-card title="Padding lg" padding="lg">
      <p class="ds-muted">Spacious card body content.</p>
      <ds-button variant="secondary" size="sm" data-slot="footer">Action</ds-button>
    </ds-card>
  </div>
  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:1rem;margin-top:1rem">
    <ds-card title="Image media">
      <img src="/assets/images/hero-image.jpg" alt="Preview" class="ds-card__media" data-slot="media">
      <p class="ds-muted">Card with 16:9 top image.</p>
    </ds-card>
    <ds-card title="Icon media">
      <div class="ds-card__media--icon" data-slot="media"><i class="fas fa-gamepad" aria-hidden="true"></i></div>
      <p class="ds-muted">Card with 16:9 icon header.</p>
    </ds-card>
  </div>
  <?= $dsSnippet(<<<'HTML'
<ds-card title="Card title" padding="sm">...</ds-card>
<ds-card title="Card title" padding="md">...</ds-card>
<ds-card title="Card title" padding="lg">...</ds-card>

<ds-card title="Image media">
  <img src="/assets/images/hero-image.jpg" alt="Preview" class="ds-card__media" data-slot="media">
  <p class="ds-muted">Card with 16:9 top image.</p>
</ds-card>

<ds-card title="Icon media">
  <div class="ds-card__media--icon" data-slot="media"><i class="fas fa-gamepad"></i></div>
  <p class="ds-muted">Card with 16:9 icon header.</p>
</ds-card>
HTML
  ) ?>

  <h2 class="mt-8 border-b border-default pb-2">Inputs</h2>
  <div class="ds-panel">
    <ds-input name="demo_text" label="Text" placeholder="Type here" hint="Optional helper text"></ds-input>
    <ds-input type="email" name="demo_email" label="Email" placeholder="name@example.com" required></ds-input>
    <ds-input type="password" name="demo_password" label="Password" placeholder="••••••••"></ds-input>
    <ds-input type="number" name="demo_number" label="Number" value="42" error="Value must be positive"></ds-input>
    <ds-input type="date" name="demo_date" label="Date" disabled></ds-input>
    <ds-input type="select" name="demo_select" label="Select" value="a">
      <option value="a">Option A</option>
      <option value="b">Option B</option>
    </ds-input>
    <ds-input type="textarea" name="demo_area" label="Textarea" value="Hello"></ds-input>
    <div class="ds-field">
      <label class="ds-field__label" for="demo_range">Range</label>
      <input type="range" id="demo_range" class="ds-range" min="0" max="100" value="60">
    </div>
    <div class="ds-field" style="display:flex;align-items:center;gap:0.75rem">
      <ds-toggle on label-on="On" label-off="Off"></ds-toggle>
      <span class="ds-muted">Toggle</span>
    </div>
    <ds-checkbox name="demo_check" checked label="Accept" description="Optional description"></ds-checkbox>
    <ds-search placeholder="Search..." aria-label="Search"></ds-search>
  </div>
  <?= $dsSnippet(<<<'HTML'
<ds-input name="title" label="Text" placeholder="Type here" hint="Helper text"></ds-input>
<ds-input type="email" name="email" label="Email" placeholder="name@example.com" required></ds-input>
<ds-input type="password" name="password" label="Password"></ds-input>
<ds-input type="number" name="score" label="Number" error="Invalid number"></ds-input>
<ds-input type="date" name="date" label="Date" disabled></ds-input>

<ds-input type="select" name="visibility" label="Select" value="public">
  <option value="public">Public</option>
  <option value="private">Private</option>
</ds-input>

<ds-input type="textarea" name="description" label="Textarea"></ds-input>

<input type="range" class="ds-range" min="0" max="100" value="60">

<ds-toggle on label-on="On" label-off="Off"></ds-toggle>

<ds-checkbox name="accept" checked label="Accept" description="Optional description"></ds-checkbox>

<ds-search name="q" placeholder="Search..." aria-label="Search"></ds-search>
HTML
  ) ?>

  <h2 class="mt-8 border-b border-default pb-2">Empty state</h2>
  <ds-empty-state title="Nothing here yet" description="Try adjusting your filters.">
    <ds-button variant="primary" size="md" data-slot="action">Create</ds-button>
  </ds-empty-state>
  <?= $dsSnippet(<<<'HTML'
<ds-empty-state title="Nothing here yet" description="Try adjusting your filters.">
  <ds-button variant="primary" size="md" data-slot="action">Create</ds-button>
</ds-empty-state>
HTML
  ) ?>

  <h2 class="mt-8 border-b border-default pb-2">Stat cards</h2>
  <div class="ds-grid-4">
    <ds-stat value="1,234" label="Scores" icon="fas fa-star"></ds-stat>
    <ds-stat value="56" label="Players" icon="fas fa-users"></ds-stat>
  </div>
  <?= $dsSnippet(<<<'HTML'
<ds-stat value="1,234" label="Scores" icon="fas fa-star"></ds-stat>
<ds-stat value="56" label="Players" icon="fas fa-users"></ds-stat>
HTML
  ) ?>

  <h2 class="mt-8 border-b border-default pb-2">Tabs</h2>
  <div class="ds-panel">
    <ds-tabs active="one">
      <ds-tab id="one" label="First"><p class="ds-muted">First panel.</p></ds-tab>
      <ds-tab id="two" label="Second"><p class="ds-muted">Second panel.</p></ds-tab>
    </ds-tabs>
  </div>
  <?= $dsSnippet(<<<'HTML'
<ds-tabs active="one">
  <ds-tab id="one" label="First">First panel.</ds-tab>
  <ds-tab id="two" label="Second">Second panel.</ds-tab>
</ds-tabs>
HTML
  ) ?>

  <h2 class="mt-8 border-b border-default pb-2">Accordion</h2>
  <div class="ds-panel">
    <ds-accordion>
      <ds-accordion-item title="First item"><p class="ds-muted">First panel content.</p></ds-accordion-item>
      <ds-accordion-item title="Second item"><p class="ds-muted">Second panel content.</p></ds-accordion-item>
    </ds-accordion>
  </div>
  <?= $dsSnippet(<<<'HTML'
<ds-accordion>
  <ds-accordion-item title="First item">First panel content.</ds-accordion-item>
  <ds-accordion-item title="Second item">Second panel content.</ds-accordion-item>
</ds-accordion>
HTML
  ) ?>

  <h2 class="mt-8 border-b border-default pb-2">Table</h2>
  <div class="ds-table-wrap">
    <table class="ds-table">
      <thead class="ds-table__head">
        <tr>
          <th class="ds-table__th">ID</th>
          <th class="ds-table__th">Name</th>
        </tr>
      </thead>
      <tbody class="ds-table__body">
        <tr class="ds-table__row">
          <td class="ds-table__cell">1</td>
          <td class="ds-table__cell">Alpha</td>
        </tr>
        <tr class="ds-table__row">
          <td class="ds-table__cell">2</td>
          <td class="ds-table__cell">Beta</td>
        </tr>
      </tbody>
    </table>
  </div>
  <?= $dsSnippet(<<<'HTML'
<div class="ds-table-wrap">
  <table class="ds-table">
    <thead class="ds-table__head">
      <tr>
        <th class="ds-table__th">ID</th>
        <th class="ds-table__th">Name</th>
      </tr>
    </thead>
    <tbody class="ds-table__body">
      <tr class="ds-table__row">
        <td class="ds-table__cell">1</td>
        <td class="ds-table__cell">Alpha</td>
      </tr>
    </tbody>
  </table>
</div>
HTML
  ) ?>

  <h2 class="mt-8 border-b border-default pb-2">Paginator</h2>
  <div class="ds-panel">
    <ds-paginator page="1" total="5" url="/ui-kit?page={page}"></ds-paginator>
  </div>
  <?= $dsSnippet('<ds-paginator page="1" total="5" url="/games?page={page}"></ds-paginator>') ?>

  <h2 class="mt-8 border-b border-default pb-2">Modal</h2>
  <div class="ds-panel">
    <ds-button variant="secondary" size="md" onclick="openModal('ds-demo-modal')">Open modal</ds-button>
    <ds-modal id="ds-demo-modal" title="Demo modal" size="md" close-button footer-right>
      <p class="ds-muted">Modal body.</p>
      <ds-button variant="secondary" size="sm" data-slot="footer" onclick="closeModal('ds-demo-modal')">Close</ds-button>
    </ds-modal>
  </div>
  <?= $dsSnippet(<<<'HTML'
<ds-button variant="secondary" size="md" onclick="openModal('demo-modal')">Open modal</ds-button>

<ds-modal id="demo-modal" title="Demo modal" size="md" close-button footer-right>
  <p class="ds-muted">Modal body.</p>
  <ds-button variant="secondary" size="sm" data-slot="footer" onclick="closeModal('demo-modal')">Close</ds-button>
</ds-modal>
HTML
  ) ?>

  <h2 class="mt-8 border-b border-default pb-2">Spinner</h2>
  <div class="ds-panel" style="display:flex;align-items:center;gap:2rem;flex-wrap:wrap">
    <ds-spinner size="sm"></ds-spinner>
    <ds-spinner size="md"></ds-spinner>
    <ds-spinner size="lg"></ds-spinner>
    <?= ui_spinner_block('Loading data...', 'md') ?>
  </div>
  <?= $dsSnippet(<<<'HTML'
<ds-spinner size="md"></ds-spinner>

<div style="display:flex;flex-direction:column;align-items:center;gap:1rem">
  <ds-spinner size="md"></ds-spinner>
  <span class="ds-muted">Loading data...</span>
</div>
HTML
  ) ?>

  <h2 class="mt-8 border-b border-default pb-2">Skeleton</h2>
  <div class="ds-panel" style="display:flex;flex-direction:column;gap:1rem">
    <ds-skeleton type="text" count="2"></ds-skeleton>
    <div style="display:flex;align-items:center;gap:1rem">
      <ds-skeleton type="avatar" count="1"></ds-skeleton>
      <div style="flex:1"><ds-skeleton type="stat" count="1"></ds-skeleton></div>
    </div>
    <ds-skeleton type="table-row" count="2"></ds-skeleton>
    <ds-skeleton type="chart" count="1"></ds-skeleton>
  </div>
  <?= $dsSnippet(<<<'HTML'
<ds-skeleton type="text" count="2"></ds-skeleton>
<ds-skeleton type="avatar" count="1"></ds-skeleton>
<ds-skeleton type="stat" count="1"></ds-skeleton>
<ds-skeleton type="table-row" count="2"></ds-skeleton>
<ds-skeleton type="chart" count="1"></ds-skeleton>
HTML
  ) ?>

  <h2 class="mt-8 border-b border-default pb-2">Actions menu</h2>
  <div class="ds-panel">
    <ds-actions-menu>
      <a href="#"><i class="fas fa-edit"></i> <span>Edit</span></a>
      <hr data-divider>
      <button type="button" data-danger><i class="fas fa-trash"></i> <span>Delete</span></button>
    </ds-actions-menu>
  </div>
  <?= $dsSnippet(<<<'HTML'
<ds-actions-menu>
  <a href="/edit"><i class="fas fa-edit"></i> <span>Edit</span></a>
  <hr data-divider>
  <button type="button" data-danger><i class="fas fa-trash"></i> <span>Delete</span></button>
</ds-actions-menu>
HTML
  ) ?>

  <h2 class="mt-8 border-b border-default pb-2">Code</h2>
  <ds-code code="gmi_init(GAME_ID, &quot;SECRET&quot;);"></ds-code>
  <?= $dsSnippet('<ds-code code="gmi_init(GAME_ID, &quot;SECRET&quot;);"></ds-code>') ?>

  <h2 class="mt-8 border-b border-default pb-2">Page header</h2>
  <ds-page-header heading="Page title" desc="Short description" badge="New" back-url="/home"></ds-page-header>
  <?= $dsSnippet('<ds-page-header heading="Page title" desc="Short description" badge="New" back-url="/home"></ds-page-header>') ?>

  <h2 class="mt-8 border-b border-default pb-2">Breadcrumbs</h2>
  <div class="ds-panel">
    <ds-breadcrumbs>
      <ds-breadcrumb label="Home" href="/"></ds-breadcrumb>
      <ds-breadcrumb label="Section" href="#"></ds-breadcrumb>
      <ds-breadcrumb label="Current"></ds-breadcrumb>
    </ds-breadcrumbs>
  </div>
  <?= $dsSnippet(<<<'HTML'
<ds-breadcrumbs>
  <ds-breadcrumb label="Home" href="/"></ds-breadcrumb>
  <ds-breadcrumb label="Section" href="/documentation"></ds-breadcrumb>
  <ds-breadcrumb label="Current"></ds-breadcrumb>
</ds-breadcrumbs>
HTML
  ) ?>

  <h2 class="mt-8 border-b border-default pb-2">Area title</h2>
  <div class="ds-panel">
    <ds-area-title>Area title</ds-area-title>
    <ds-area-title inverted>Inverted area title</ds-area-title>
  </div>
  <?= $dsSnippet(<<<'HTML'
<ds-area-title>Area title</ds-area-title>
<ds-area-title inverted>Inverted area title</ds-area-title>
HTML
  ) ?>

  <h2 class="mt-8 border-b border-default pb-2">Social icons</h2>
  <div class="ds-panel" style="display:flex;gap:0.5rem">
    <ds-social href="https://discord.gg/" icon="fab fa-discord" label="Discord"></ds-social>
    <ds-social href="https://twitter.com/" icon="fab fa-twitter" label="Twitter"></ds-social>
    <ds-social href="https://github.com/" icon="fab fa-github" label="GitHub"></ds-social>
  </div>
  <?= $dsSnippet('<ds-social href="https://discord.gg/" icon="fab fa-discord" label="Discord"></ds-social>') ?>

  <h2 class="mt-8 border-b border-default pb-2">Logo</h2>
  <div class="ds-panel"><img src="/assets/images/logo.webp" class="Logo" alt="Logo" width="256"></div>
  <?= $dsSnippet('<img src="/assets/images/logo.webp" class="Logo" alt="Logo" width="256">') ?>

  <h2 class="mt-8 border-b border-default pb-2">Prose</h2>
  <ds-prose><p>Prose content with <strong>bold</strong> and <a href="#">links</a>.</p></ds-prose>
  <?= $dsSnippet('<ds-prose><p>Prose content with <strong>bold</strong> and <a href="#">links</a>.</p></ds-prose>') ?>

  <h2 class="mt-8 border-b border-default pb-2">File upload</h2>
  <div class="ds-panel">
    <ds-file-upload name="demo_file" id="demo_file" label="Upload a file" accept=".csv" formats="CSV" max-size="Max 5 MB"></ds-file-upload>
  </div>
  <?= $dsSnippet('<ds-file-upload name="file" id="file" label="Upload a file" accept=".csv" formats="CSV" max-size="Max 5 MB"></ds-file-upload>') ?>

  <h2 class="mt-8 border-b border-default pb-2">Icons</h2>
  <div class="ds-panel" style="display:flex;gap:1rem;font-size:1.5rem">
    <ds-icon name="fas fa-gamepad" size="xl"></ds-icon>
    <ds-icon name="fas fa-trophy" size="xl"></ds-icon>
    <ds-icon name="fas fa-users" size="xl"></ds-icon>
  </div>
  <?= $dsSnippet('<ds-icon name="fas fa-trophy" size="xl"></ds-icon>') ?>

  <h2 class="mt-8 border-b border-default pb-2">Sidebar</h2>
  <div class="ds-panel" style="padding:0;overflow:hidden">
    <div class="ds-sidebar" style="position:static;transform:none;width:100%;height:auto;max-width:260px">
      <div class="ds-sidebar__brand">
        <a href="#" class="navbar-logo-link"><img src="/assets/images/logo.webp" class="Logo" alt="Logo" style="max-width:120px;height:auto"></a>
      </div>
      <div class="ds-sidebar__menu">
        <a href="#" class="ds-sidebar__item ds-sidebar__item--active"><span class="navbar-item-label">Dashboard</span></a>
        <a href="#" class="ds-sidebar__item"><span class="navbar-item-label">Your games</span></a>
        <a href="#" class="ds-sidebar__item"><span class="navbar-item-label">Your teams</span></a>
        <a href="#" class="ds-sidebar__item"><span class="navbar-item-label">Documentation</span></a>
      </div>
      <div class="ds-sidebar__user">
        <div class="ds-sidebar__user-row">
          <span class="ds-avatar"><i class="fab fa-discord"></i></span>
          <div class="ds-sidebar__user-meta">
            <span class="ds-sidebar__user-name">ethmanu</span>
          </div>
        </div>
        <a href="#" class="ds-sidebar__logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
      </div>
    </div>
  </div>
  <?= $dsSnippet(<<<'HTML'
<div class="ds-sidebar">
  <div class="ds-sidebar__brand">
    <a href="/" class="navbar-logo-link"><img src="/assets/images/logo.webp" class="Logo" alt="Logo"></a>
  </div>
  <div class="ds-sidebar__menu">
    <a href="/home" class="ds-sidebar__item ds-sidebar__item--active"><span class="navbar-item-label">Dashboard</span></a>
  </div>
  <div class="ds-sidebar__user">
    <form method="POST" action="/logout" style="margin:0">
      <?= csrf_field() ?>
      <button type="submit" class="ds-sidebar__logout" style="cursor:pointer;font-family:inherit"><i class="fas fa-sign-out-alt"></i> Logout</button>
    </form>
  </div>
</div>
HTML
  ) ?>

  <h2 class="mt-8 border-b border-default pb-2">Toast</h2>
  <div class="ds-panel" style="display:flex;flex-wrap:wrap;gap:0.5rem">
    <ds-button variant="success" size="sm" onclick="uiToastSuccess('Saved', 'Changes saved successfully.')">Success toast</ds-button>
    <ds-button variant="danger" size="sm" onclick="uiToastError('Error', 'Something went wrong.')">Error toast</ds-button>
    <ds-button variant="warning" size="sm" onclick="uiToastWarning('Warning', 'Check your input.')">Warning toast</ds-button>
    <ds-button variant="secondary" size="sm" onclick="uiToastInfo('Info', 'New update available.')">Info toast</ds-button>
  </div>
  <?= $dsSnippet(<<<'HTML'
uiToastSuccess('Saved', 'Changes saved successfully.');
uiToastError('Error', 'Something went wrong.');
uiToastWarning('Warning', 'Check your input.');
uiToastInfo('Info', 'New update available.');
HTML
  ) ?>
  <p class="mt-4 mb-0 text-sm text-content-muted">
    Toast is a JavaScript helper, not a custom element. Include <code>gmi-ui-kit.css</code> and Font Awesome, then import the functions from <code>js/components/toast.js</code> (or from <code>js/components/index.js</code>). The toast container is created automatically on the first call.
  </p>

  <h3 class="mb-0 mt-5 text-base font-semibold">Vanilla JS</h3>
  <?= $dsSnippet(<<<'HTML'
<button id="save-btn" class="ds-btn ds-btn--primary ds-btn--md">Save</button>

<script type="module">
  import { uiToastSuccess } from './js/components/toast.js';

  document.getElementById('save-btn').addEventListener('click', () => {
    uiToastSuccess('Saved', 'Changes saved successfully.');
  });
</script>
HTML
  ) ?>

  <h3 class="mb-0 mt-5 text-base font-semibold">React</h3>
  <?= $dsSnippet(<<<'REACT'
import { uiToastSuccess } from './ui-kit/js/components/index.js';

export function SaveButton() {
  return (
    <button
      type="button"
      className="ds-btn ds-btn--primary ds-btn--md"
      onClick={() => uiToastSuccess('Saved', 'Changes saved successfully.')}
    >
      Save
    </button>
  );
}
REACT
  ) ?>

  <h3 class="mb-0 mt-5 text-base font-semibold">Vue</h3>
  <?= $dsSnippet(<<<'VUE'
<script setup>
import { uiToastSuccess } from './ui-kit/js/components/index.js';

function save() {
  uiToastSuccess('Saved', 'Changes saved successfully.');
}
</script>

<template>
  <button type="button" class="ds-btn ds-btn--primary ds-btn--md" @click="save">
    Save
  </button>
</template>
VUE
  ) ?>

  <h3 class="mb-0 mt-5 text-base font-semibold">Angular</h3>
  <?= $dsSnippet(<<<'ANGULAR'
import { Component } from '@angular/core';
import { uiToastSuccess } from './ui-kit/js/components/index.js';

@Component({
  selector: 'app-save-button',
  template: `
    <button type="button" class="ds-btn ds-btn--primary ds-btn--md" (click)="save()">
      Save
    </button>
  `,
})
export class SaveButtonComponent {
  save() {
    uiToastSuccess('Saved', 'Changes saved successfully.');
  }
}
ANGULAR
  ) ?>

  <h3 class="mb-0 mt-5 text-base font-semibold">Options</h3>
  <?= $dsSnippet(<<<'JS'
uiToast({
  title: 'Upload complete',
  message: '3 files were imported.',
  variant: 'success', // success | error | warning | info
  duration: 5000,
  closable: true,
});

const id = uiToastInfo('Heads up', 'New update available.');
uiToastDismiss(id);
JS, 'js'
  ) ?>

  <h2 class="mt-8 border-b border-default pb-2">Tooltips</h2>
  <div class="ds-panel" style="display:flex;flex-wrap:wrap;gap:0.75rem;align-items:center">
    <button type="button" class="ds-btn ds-btn--secondary ds-btn--md" data-tippy-content="Tooltip on a button">Hover me</button>
    <span class="ds-badge ds-badge--neutral" data-tippy-content="More details here" tabindex="0">Info badge</span>
  </div>
  <?= $dsSnippet(<<<'HTML'
<button type="button" class="ds-btn ds-btn--secondary ds-btn--md" data-tippy-content="Tooltip on a button">Hover me</button>
HTML
  ) ?>

  <h2 class="mt-8 border-b border-default pb-2">Avatar</h2>
  <div class="ds-panel" style="display:flex;flex-wrap:wrap;gap:0.75rem;align-items:center">
    <span class="ds-avatar"><i class="fab fa-discord" aria-hidden="true"></i></span>
    <span class="ds-avatar"><i class="fas fa-user" aria-hidden="true"></i></span>
  </div>
  <?= $dsSnippet(<<<'HTML'
<span class="ds-avatar"><i class="fab fa-discord" aria-hidden="true"></i></span>
HTML
  ) ?>

  <h2 class="mt-8 border-b border-default pb-2">Link</h2>
  <div class="ds-panel" style="display:flex;flex-wrap:wrap;gap:1.25rem;align-items:center">
    <a href="#" class="ds-link">Standard ds-link</a>
    <a href="/documentation" class="ds-link">Read documentation</a>
  </div>
  <?= $dsSnippet('<a href="/documentation" class="ds-link">Read documentation</a>') ?>
</div>

<script>
(function () {
  function escapeHtml(value) {
    return value.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
  }

  function highlightTag(tag) {
    return escapeHtml(tag)
      .replace(/([\w:-]+)=("[^"]*")/g, '<span class="ui-kit-tok-attr">$1</span>=<span class="ui-kit-tok-string">$2</span>')
      .replace(/^(&lt;\/?)([A-Za-z][\w:-]*)/, '$1<span class="ui-kit-tok-tag">$2</span>')
      .replace(/(\/?&gt;)$/, '<span class="ui-kit-tok-punct">$1</span>');
  }

  function highlight(source) {
    var out = '';
    var index = 0;
    while (index < source.length) {
      var open = source.indexOf('<', index);
      if (open === -1) {
        out += escapeHtml(source.slice(index));
        break;
      }
      out += escapeHtml(source.slice(index, open));
      var close = source.indexOf('>', open);
      if (close === -1) {
        out += escapeHtml(source.slice(open));
        break;
      }
      out += highlightTag(source.slice(open, close + 1));
      index = close + 1;
    }
    return out;
  }

  var jsKeywords = /^(?:import|from|export|default|const|let|var|function|return|new|true|false|null|undefined|if|else|for|while|of|in|class|extends|async|await|typeof|instanceof|this)$/;

  function highlightJs(source) {
    var out = '';
    var index = 0;
    var length = source.length;

    while (index < length) {
      var rest = source.slice(index);
      var ch = source[index];

      // Single-line comment
      if (source.substr(index, 2) === '//') {
        var lineEnd = source.indexOf('\n', index);
        if (lineEnd === -1) lineEnd = length;
        out += '<span class="ui-kit-tok-comment">' + escapeHtml(source.slice(index, lineEnd)) + '</span>';
        index = lineEnd;
        continue;
      }

      // Block comment
      if (source.substr(index, 2) === '/*') {
        var blockEnd = source.indexOf('*/', index + 2);
        blockEnd = blockEnd === -1 ? length : blockEnd + 2;
        out += '<span class="ui-kit-tok-comment">' + escapeHtml(source.slice(index, blockEnd)) + '</span>';
        index = blockEnd;
        continue;
      }

      // Quoted strings (single, double, template literal)
      if (ch === "'" || ch === '"' || ch === '`') {
        var quoteEnd = index + 1;
        while (quoteEnd < length) {
          if (source[quoteEnd] === '\\') {
            quoteEnd += 2;
            continue;
          }
          if (source[quoteEnd] === ch) {
            quoteEnd++;
            break;
          }
          quoteEnd++;
        }
        out += '<span class="ui-kit-tok-string">' + escapeHtml(source.slice(index, quoteEnd)) + '</span>';
        index = quoteEnd;
        continue;
      }

      // Numbers
      var numberMatch = rest.match(/^\d+(?:\.\d+)?/);
      if (numberMatch) {
        out += '<span class="ui-kit-tok-number">' + numberMatch[0] + '</span>';
        index += numberMatch[0].length;
        continue;
      }

      // Keywords, function calls and identifiers
      var wordMatch = rest.match(/^[A-Za-z_$][\w$]*/);
      if (wordMatch) {
        var word = wordMatch[0];
        var after = rest.slice(word.length);
        var tokenClass = '';
        if (jsKeywords.test(word)) {
          tokenClass = 'ui-kit-tok-keyword';
        } else if (/^\s*\(/.test(after)) {
          tokenClass = 'ui-kit-tok-fn';
        }
        out += tokenClass ? '<span class="' + tokenClass + '">' + word + '</span>' : word;
        index += word.length;
        continue;
      }

      out += escapeHtml(ch);
      index++;
    }

    return out;
  }

  function copyFallback(text) {
    return new Promise(function (resolve, reject) {
      var area = document.createElement('textarea');
      area.value = text;
      area.setAttribute('readonly', '');
      area.style.position = 'fixed';
      area.style.opacity = '0';
      document.body.appendChild(area);
      area.select();
      var ok = false;
      try { ok = document.execCommand('copy'); } catch (error) { ok = false; }
      document.body.removeChild(area);
      if (ok) resolve();
      else reject(new Error('copy failed'));
    });
  }

  function copyText(text) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
      return navigator.clipboard.writeText(text).catch(function () {
        return copyFallback(text);
      });
    }
    return copyFallback(text);
  }

  document.querySelectorAll('.ui-kit-code').forEach(function (block) {
    var code = block.querySelector('code');
    var button = block.querySelector('.ui-kit-code__copy');
    if (!code || !button) return;

    var text = code.textContent;
    var language = block.getAttribute('data-lang');
    if (!language) language = text.indexOf('<') === -1 ? 'js' : 'html';
    code.innerHTML = language === 'js' ? highlightJs(text) : highlight(text);

    button.addEventListener('click', function () {
      copyText(text).then(function () {
        button.textContent = 'Copied';
        button.classList.add('is-copied');
        setTimeout(function () {
          button.textContent = 'Copy';
          button.classList.remove('is-copied');
        }, 1600);
      }).catch(function () {
        button.textContent = 'Error';
        setTimeout(function () { button.textContent = 'Copy'; }, 1600);
      });
    });
  });
})();
</script>

<script>
(function () {
  var page = document.querySelector('.ui-kit-page');
  var index = document.getElementById('component-index');
  var start = document.getElementById('components');
  if (!page || !index || !start) return;

  var headings = Array.from(page.children).filter(function (node) {
    return node.tagName === 'H2' && (start.compareDocumentPosition(node) & Node.DOCUMENT_POSITION_FOLLOWING);
  });

  headings.forEach(function (heading) {
    var clone = heading.cloneNode(true);
    var tag = clone.querySelector('.ui-kit-tag');
    if (tag) tag.remove();
    var label = clone.textContent.replace(/\s+/g, ' ').trim();
    var slug = label.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
    var id = 'ui-kit-' + slug;
    var suffix = 2;
    while (document.getElementById(id)) id = 'ui-kit-' + slug + '-' + suffix++;
    heading.id = id;

    var link = document.createElement('a');
    link.href = '#' + id;
    link.textContent = label;
    index.appendChild(link);
  });

  if (!headings.length) index.hidden = true;
})();
</script>
