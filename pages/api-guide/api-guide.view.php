<?php
$apiGuides = isset($apiGuides) && is_array($apiGuides) ? $apiGuides : api_guide_nav();
$apiGuideNavTitle = __('docs_guide_nav_title');
?>
<div class="internal-page api-guide-page">
  <div class="api-guide-layout">
    <aside class="api-guide-nav" aria-label="<?= htmlspecialchars($apiGuideNavTitle, ENT_QUOTES, 'UTF-8') ?>">
      <div class="api-guide-nav__title"><?= htmlspecialchars($apiGuideNavTitle, ENT_QUOTES, 'UTF-8') ?></div>
      <?php foreach ($apiGuides as $navGuide): ?>
        <a class="api-guide-nav__link<?= $navGuide['slug'] === $apiGuide['slug'] ? ' is-active' : '' ?>" href="<?= htmlspecialchars($navGuide['path'], ENT_QUOTES, 'UTF-8') ?>"<?= $navGuide['slug'] === $apiGuide['slug'] ? ' aria-current="page"' : '' ?>>
          <i class="<?= htmlspecialchars($navGuide['icon'], ENT_QUOTES, 'UTF-8') ?>"></i>
          <span>
            <strong><?= htmlspecialchars($navGuide['title'], ENT_QUOTES, 'UTF-8') ?></strong>
            <small><?= htmlspecialchars($navGuide['description'], ENT_QUOTES, 'UTF-8') ?></small>
          </span>
        </a>
      <?php endforeach; ?>
      <div class="api-guide-nav__links">
        <a href="/docs/api"><i class="fas fa-book"></i> Swagger UI</a>
        <a href="/openapi.json"><i class="fas fa-code"></i> OpenAPI 3.1</a>
        <a href="<?= htmlspecialchars((string)$apiGuide['markdown_path'], ENT_QUOTES, 'UTF-8') ?>"><i class="fas fa-file-alt"></i> <?= htmlspecialchars(__('docs_guide_markdown'), ENT_QUOTES, 'UTF-8') ?></a>
      </div>
    </aside>

    <article class="api-guide">
      <div class="api-guide__meta">
        <span></span>
        <a class="api-guide__back" href="/documentation"><i class="fas fa-arrow-left"></i> <?= htmlspecialchars(__('docs_guide_back'), ENT_QUOTES, 'UTF-8') ?></a>
      </div>
      <?= $apiGuide['html'] ?>
    </article>
  </div>
</div>

<script>
(function () {
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-copy-code]');
    if (!btn) return;
    var wrap = btn.closest('.api-guide-code');
    var code = wrap ? wrap.querySelector('pre code') : null;
    if (!code) return;
    var text = code.innerText || code.textContent || '';
    var label = btn.querySelector('span');
    var icon = btn.querySelector('i');
    var original = label ? label.textContent : '';
    var copied = btn.getAttribute('data-copied-label') || original;
    var done = function () {
      if (icon) icon.className = 'fas fa-check';
      if (label) label.textContent = copied;
      clearTimeout(btn._copyTimer);
      btn._copyTimer = setTimeout(function () {
        if (icon) icon.className = 'far fa-copy';
        if (label) label.textContent = original;
      }, 2000);
    };
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(done, function () {});
    }
  });
})();
</script>
