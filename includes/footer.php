<?php
/**
 * Site footer - white, bordered, uppercase titles, square social icons.
 */
$footerMarginLeft = $footerMarginLeft ?? '0!important';
$footerFlush = $footerMarginLeft !== '' ? ' ds-footer--full' : '';
$footerGo = function_exists('canonicalize_url')
  ? canonicalize_url((string)($_SERVER['REQUEST_URI'] ?? '/'))
  : (string)($_SERVER['REQUEST_URI'] ?? '/');
?>
<footer class="ds-footer<?= $footerFlush ?>">
  <div class="ds-footer__grid">
    <div class="ds-footer__col">
      <a href="/"><img src="/assets/images/logo-240.webp" srcset="/assets/images/logo-240.webp 240w, /assets/images/logo-480.webp 480w" sizes="120px" style="margin-bottom:0.75rem;max-width:120px;height:auto" alt="Logo" width="1940" height="368" loading="lazy" decoding="async" fetchpriority="low"></a>
      <p style="font-size:0.9em;line-height:1.6"><?= __("footer_about") ?></p>
      <p style="font-size:0.9em;line-height:1.6">&copy; <?= date("Y") ?> <?= __("footer_company") ?>. <?= __("footer_copyright") ?></p>
    </div>
    <div class="ds-footer__col">
      <h2 class="ds-footer__title"><?= __("footer_links_title") ?></h2>
      <ul>
        <li><a class="ds-footer__link" href="/documentation"><?= __("footer_documentation") ?></a></li>
        <li><a class="ds-footer__link" href="/ui-kit"><?= __("footer_ui_kit") ?></a></li>
        <li><a class="ds-footer__link" href="/terms"><?= __("footer_terms") ?></a></li>
        <li><a class="ds-footer__link" href="/privacy"><?= __("footer_privacy") ?></a></li>
        <li><a class="ds-footer__link" href="/cookie"><?= __("footer_cookie") ?></a></li>
        <?php if (!empty($config["analytics"])) { ?><li><a class="ds-footer__link" href="#" onclick="window.openCookiePreferences&&window.openCookiePreferences();return false;"><?= __("footer_manage_consent") ?></a></li><?php } ?>
        <li><a class="ds-footer__link" href="https://github.com/manuel-di-iorio/gmicloud/issues" target="_blank" rel="noopener noreferrer"><?= __("footer_report_issue") ?></a></li>
      </ul>
    </div>
    <div class="ds-footer__col">
      <h2 class="ds-footer__title"><?= __("footer_follow_title") ?></h2>
      <?= ui_social_icon("https://discord.gg/85RCMD9VQD", "fab fa-discord", ["label" => "Discord"]) ?>
      <?= ui_social_icon("https://www.facebook.com/gmitalia", "fab fa-facebook-f", ["label" => "Facebook"]) ?>
      <?= ui_social_icon("https://twitter.com/gamemakerita", "fab fa-twitter", ["label" => "Twitter"]) ?>
      <?= ui_social_icon("https://github.com/manuel-di-iorio/gmicloud", "fab fa-github", ["label" => "GitHub"]) ?>
    </div>
  </div>
  <div class="ds-footer__bottom">
    <div class="ds-footer__langs" style="display:flex;align-items:center;gap:0.5rem;justify-content:center">
      <a href="/switch-lang?lang=en&go=<?= urlencode($footerGo) ?>" <?= $currentLang === 'en' ? 'aria-current="true"' : '' ?>><?= __("lang_en") ?></a>
      <span style="opacity:.4">|</span>
      <a href="/switch-lang?lang=it&go=<?= urlencode($footerGo) ?>" <?= $currentLang === 'it' ? 'aria-current="true"' : '' ?>><?= __("lang_it") ?></a>
      <span style="opacity:.4">|</span>
      <a href="/switch-lang?lang=es&go=<?= urlencode($footerGo) ?>" <?= $currentLang === 'es' ? 'aria-current="true"' : '' ?>><?= __("lang_es") ?></a>
      <span style="opacity:.4">|</span>
      <a href="/switch-lang?lang=fr&go=<?= urlencode($footerGo) ?>" <?= $currentLang === 'fr' ? 'aria-current="true"' : '' ?>><?= __("lang_fr") ?></a>
      <span style="opacity:.4">|</span>
      <a href="/switch-lang?lang=de&go=<?= urlencode($footerGo) ?>" <?= $currentLang === 'de' ? 'aria-current="true"' : '' ?>><?= __("lang_de") ?></a>
    </div>
    <p class="ds-holiday-footer-note"><span aria-hidden="true">🎄 🎆 👑</span> <?= __("holiday_footer_note") ?></p>
  </div>
</footer>
