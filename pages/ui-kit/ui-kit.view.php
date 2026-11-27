<?php
$dsSnippet = static function (string $html): string {
  return '<div class="ui-kit-code"><button type="button" class="ui-kit-code__copy" aria-label="Copy code">Copy</button>'
    . '<pre><code>' . htmlspecialchars($html, ENT_QUOTES, 'UTF-8') . '</code></pre></div>';
};
?>
<style>
  .ui-kit-tag {
    float: right;
    font-family: ui-monospace, Consolas, "Andale Mono", monospace;
    font-size: 0.7rem;
    font-weight: 400;
    padding: 0.15rem 0.45rem;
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
  .ui-kit-tok-tag { color: var(--ds-color-category-game-jam); font-weight: 600; }
  .ui-kit-tok-attr { color: var(--ds-color-accent-warm); }
  .ui-kit-tok-string { color: var(--ds-color-success); }
  .ui-kit-tok-punct { color: var(--ds-color-content-muted); }
</style>

<div class="internal-page">
  <div class="ds-toolbar">
    <?= ui_breadcrumbs([['label' => 'Home', 'href' => '/home.php'], ['label' => 'UI Kit']]) ?>
  </div>

  <h2 class="mt-8 border-b border-default pb-2">Buttons <span class="ui-kit-tag">ds-button</span></h2>
  <div class="ds-panel" style="display:flex;flex-wrap:wrap;gap:0.5rem">
    <ds-button variant="primary" size="md">Primary</ds-button>
    <ds-button variant="secondary" size="md">Secondary</ds-button>
    <ds-button variant="accent" size="md">Accent</ds-button>
    <ds-button variant="ghost" size="md">Ghost</ds-button>
    <ds-button variant="danger" size="md">Danger</ds-button>
    <ds-button variant="success" size="md">Success</ds-button>
    <ds-button variant="primary" size="sm">Small</ds-button>
    <ds-button variant="secondary" size="lg">Large</ds-button>
    <ds-button variant="primary" size="md" href="/documentation.php">Link</ds-button>
  </div>
  <?= $dsSnippet(<<<'HTML'
<ds-button variant="primary" size="md">Primary</ds-button>
<ds-button variant="secondary" size="lg">Secondary</ds-button>
<ds-button variant="primary" size="md" href="/documentation.php">Link</ds-button>
HTML
  ) ?>

  <h2 class="mt-8 border-b border-default pb-2">Alerts <span class="ui-kit-tag">ds-alert</span></h2>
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

  <h2 class="mt-8 border-b border-default pb-2">Badges <span class="ui-kit-tag">ds-badge</span></h2>
  <div class="ds-panel" style="display:flex;flex-wrap:wrap;gap:0.5rem">
    <ds-badge>Neutral</ds-badge>
    <ds-badge variant="accent">Accent</ds-badge>
    <ds-badge variant="success">Success</ds-badge>
    <ds-badge variant="warning">Warning</ds-badge>
    <ds-badge variant="danger">Danger</ds-badge>
    <ds-category-label category="tutorial">Tutorial</ds-category-label>
    <ds-category-label category="news">News</ds-category-label>
  </div>
  <?= $dsSnippet(<<<'HTML'
<ds-badge variant="success">Success</ds-badge>
<ds-badge variant="danger">Danger</ds-badge>
<ds-category-label category="news">News</ds-category-label>
HTML
  ) ?>

  <h2 class="mt-8 border-b border-default pb-2">Cards <span class="ui-kit-tag">ds-card</span></h2>
  <ds-card title="Card title">
    <p class="ds-muted">Card body content.</p>
    <ds-button variant="secondary" size="sm" data-slot="footer">Action</ds-button>
  </ds-card>
  <?= $dsSnippet(<<<'HTML'
<ds-card title="Card title">
  <p class="ds-muted">Card body content.</p>
  <ds-button variant="secondary" size="sm" data-slot="footer">Action</ds-button>
</ds-card>
HTML
  ) ?>

  <h2 class="mt-8 border-b border-default pb-2">Inputs <span class="ui-kit-tag">ds-input</span></h2>
  <div class="ds-panel">
    <ds-input name="demo_text" label="Text" placeholder="Type here"></ds-input>
    <ds-input type="select" name="demo_select" label="Select" value="a">
      <option value="a">Option A</option>
      <option value="b">Option B</option>
    </ds-input>
    <ds-input type="textarea" name="demo_area" label="Textarea" value="Hello"></ds-input>
    <ds-checkbox name="demo_check" checked label="Accept" description="Optional description"></ds-checkbox>
    <ds-search placeholder="Cerca..." aria-label="Cerca"></ds-search>
  </div>
  <?= $dsSnippet(<<<'HTML'
<ds-input name="title" label="Text" placeholder="Type here"></ds-input>

<ds-input type="select" name="visibility" label="Select" value="public">
  <option value="public">Public</option>
  <option value="private">Private</option>
</ds-input>

<ds-input type="textarea" name="description" label="Textarea"></ds-input>

<ds-checkbox name="accept" checked label="Accept" description="Optional description"></ds-checkbox>

<ds-search name="q" placeholder="Search..." aria-label="Search"></ds-search>
HTML
  ) ?>

  <h2 class="mt-8 border-b border-default pb-2">Empty state <span class="ui-kit-tag">ds-empty-state</span></h2>
  <ds-empty-state title="Nothing here yet" description="Try adjusting your filters.">
    <ds-button variant="primary" size="md" data-slot="action">Create</ds-button>
  </ds-empty-state>
  <?= $dsSnippet(<<<'HTML'
<ds-empty-state title="Nothing here yet" description="Try adjusting your filters.">
  <ds-button variant="primary" size="md" data-slot="action">Create</ds-button>
</ds-empty-state>
HTML
  ) ?>

  <h2 class="mt-8 border-b border-default pb-2">Stat cards <span class="ui-kit-tag">ds-stat</span></h2>
  <div class="ds-grid-4">
    <ds-stat value="1,234" label="Scores" icon="fas fa-star"></ds-stat>
    <ds-stat value="56" label="Players" icon="fas fa-users"></ds-stat>
  </div>
  <?= $dsSnippet(<<<'HTML'
<ds-stat value="1,234" label="Scores" icon="fas fa-star"></ds-stat>
<ds-stat value="56" label="Players" icon="fas fa-users"></ds-stat>
HTML
  ) ?>

  <h2 class="mt-8 border-b border-default pb-2">Tabs <span class="ui-kit-tag">ds-tabs</span></h2>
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

  <h2 class="mt-8 border-b border-default pb-2">Accordion <span class="ui-kit-tag">ds-accordion</span></h2>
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

  <h2 class="mt-8 border-b border-default pb-2">Table <span class="ui-kit-tag">classi ds-table</span></h2>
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

  <h2 class="mt-8 border-b border-default pb-2">Paginator <span class="ui-kit-tag">ds-paginator</span></h2>
  <div class="ds-panel">
    <ds-paginator page="1" total="5" url="/ui-kit.php?page={page}"></ds-paginator>
  </div>
  <?= $dsSnippet('<ds-paginator page="1" total="5" url="/scores.php?page={page}"></ds-paginator>') ?>

  <h2 class="mt-8 border-b border-default pb-2">Modal <span class="ui-kit-tag">ds-modal</span></h2>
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

  <h2 class="mt-8 border-b border-default pb-2">Spinner / Skeleton / Toggle / Actions <span class="ui-kit-tag">ds-spinner</span></h2>
  <div class="ds-panel" style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap">
    <ds-spinner size="md"></ds-spinner>
    <ds-toggle on href="#" label-on="On" label-off="Off"></ds-toggle>
    <ds-actions-menu>
      <a href="#"><i class="fas fa-edit"></i> <span>Edit</span></a>
      <hr data-divider>
      <button type="button" data-danger><i class="fas fa-trash"></i> <span>Delete</span></button>
    </ds-actions-menu>
  </div>
  <ds-skeleton type="text" count="2"></ds-skeleton>
  <?= $dsSnippet(<<<'HTML'
<ds-spinner size="md"></ds-spinner>
<ds-skeleton type="text" count="2"></ds-skeleton>
<ds-toggle on href="/settings.php" label-on="On" label-off="Off"></ds-toggle>

<ds-actions-menu>
  <a href="/edit.php"><i class="fas fa-edit"></i> <span>Edit</span></a>
  <hr data-divider>
  <button type="button" data-danger><i class="fas fa-trash"></i> <span>Delete</span></button>
</ds-actions-menu>
HTML
  ) ?>

  <h2 class="mt-8 border-b border-default pb-2">Code <span class="ui-kit-tag">ds-code</span></h2>
  <ds-code code="gmi_init(GAME_ID, &quot;SECRET&quot;);"></ds-code>
  <?= $dsSnippet('<ds-code code="gmi_init(GAME_ID, &quot;SECRET&quot;);"></ds-code>') ?>

  <h2 class="mt-8 border-b border-default pb-2">Page header <span class="ui-kit-tag">ds-page-header</span></h2>
  <ds-page-header title="Page title" desc="Short description" badge="New" back-url="/home.php"></ds-page-header>
  <?= $dsSnippet('<ds-page-header title="Page title" desc="Short description" badge="New" back-url="/home.php"></ds-page-header>') ?>

  <h2 class="mt-8 border-b border-default pb-2">Breadcrumbs <span class="ui-kit-tag">ds-breadcrumbs</span></h2>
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
  <ds-breadcrumb label="Section" href="/section.php"></ds-breadcrumb>
  <ds-breadcrumb label="Current"></ds-breadcrumb>
</ds-breadcrumbs>
HTML
  ) ?>

  <h2 class="mt-8 border-b border-default pb-2">Area title <span class="ui-kit-tag">ds-area-title</span></h2>
  <div class="ds-panel">
    <ds-area-title>Area title</ds-area-title>
    <ds-area-title inverted>Inverted area title</ds-area-title>
  </div>
  <?= $dsSnippet(<<<'HTML'
<ds-area-title>Area title</ds-area-title>
<ds-area-title inverted>Inverted area title</ds-area-title>
HTML
  ) ?>

  <h2 class="mt-8 border-b border-default pb-2">Social icons <span class="ui-kit-tag">ds-social</span></h2>
  <div class="ds-panel" style="display:flex;gap:0.5rem">
    <ds-social href="https://discord.gg/" icon="fab fa-discord" label="Discord"></ds-social>
    <ds-social href="https://twitter.com/" icon="fab fa-twitter" label="Twitter"></ds-social>
    <ds-social href="https://github.com/" icon="fab fa-github" label="GitHub"></ds-social>
  </div>
  <?= $dsSnippet('<ds-social href="https://discord.gg/" icon="fab fa-discord" label="Discord"></ds-social>') ?>

  <h2 class="mt-8 border-b border-default pb-2">Logo</h2>
  <div class="ds-panel"><img src="/assets/images/logo.png" class="Logo" alt="Logo" width="451" height="109"></div>
  <?= $dsSnippet('<img src="/assets/images/logo.png" class="Logo" alt="Logo" width="451" height="109">') ?>

  <h2 class="mt-8 border-b border-default pb-2">Prose <span class="ui-kit-tag">ds-prose</span></h2>
  <ds-prose><p>Prose content with <strong>bold</strong> and <a href="#">links</a>.</p></ds-prose>
  <?= $dsSnippet('<ds-prose><p>Prose content with <strong>bold</strong> and <a href="#">links</a>.</p></ds-prose>') ?>

  <h2 class="mt-8 border-b border-default pb-2">File upload <span class="ui-kit-tag">ds-file-upload</span></h2>
  <div class="ds-panel">
    <ds-file-upload name="demo_file" id="demo_file" label="Upload a file" accept=".csv" formats="CSV" max-size="Max 5 MB"></ds-file-upload>
  </div>
  <?= $dsSnippet('<ds-file-upload name="file" id="file" label="Upload a file" accept=".csv" formats="CSV" max-size="Max 5 MB"></ds-file-upload>') ?>

  <h2 class="mt-8 border-b border-default pb-2">Icons <span class="ui-kit-tag">ds-icon</span></h2>
  <div class="ds-panel" style="display:flex;gap:1rem;font-size:1.5rem">
    <ds-icon name="fas fa-gamepad" size="xl"></ds-icon>
    <ds-icon name="fas fa-trophy" size="xl"></ds-icon>
    <ds-icon name="fas fa-users" size="xl"></ds-icon>
  </div>
  <?= $dsSnippet('<ds-icon name="fas fa-trophy" size="xl"></ds-icon>') ?>

  <h2 class="mt-8 border-b border-default pb-2">Sidebar (static)</h2>
  <div class="ds-panel" style="padding:0;overflow:hidden">
    <div class="ds-sidebar" style="position:static;transform:none;width:100%;height:auto;max-width:260px">
      <div class="ds-sidebar__brand">
        <a href="#" class="navbar-logo-link"><img src="/assets/images/logo.png" class="Logo" alt="Logo" style="max-width:120px;height:auto"></a>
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
    <a href="/" class="navbar-logo-link"><img src="/assets/images/logo.png" class="Logo" alt="Logo"></a>
  </div>
  <div class="ds-sidebar__menu">
    <a href="/home.php" class="ds-sidebar__item ds-sidebar__item--active"><span class="navbar-item-label">Dashboard</span></a>
  </div>
  <div class="ds-sidebar__user">
    <a href="/logout.php" class="ds-sidebar__logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </div>
</div>
HTML
  ) ?>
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
    code.innerHTML = highlight(text);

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
