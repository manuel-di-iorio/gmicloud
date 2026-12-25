<header class="ds-landing-header" role="banner">
  <div class="ds-landing-header__inner">
    <a href="/" title="GMI Cloud - Home" class="ds-landing-header__logo">
      <?php if (holiday_is_active()): ?><span class="ds-holiday-hat" aria-hidden="true"></span><?php endif; ?>
      <img src="/assets/images/logo-480.webp" srcset="/assets/images/logo-240.webp 240w, /assets/images/logo-480.webp 480w" sizes="202px" alt="GMI Cloud" width="1940" height="368" decoding="async">
    </a>

    <!-- Desktop navigation -->
    <nav class="ds-landing-header__nav-desktop">
      <ul class="ds-landing-header__nav-list">
        <li><a href="#come-funziona" class="ds-landing-header__link"><?= __('index_nav_how') ?></a></li>
        <li><a href="#caratteristiche" class="ds-landing-header__link"><?= __('index_nav_features') ?></a></li>
        <li class="ds-landing-header__nav-spacer"><a href="#servizi" class="ds-landing-header__link"><?= __('index_nav_services') ?></a></li>
        <li>
          <?php if (isset($user)) { ?>
            <div class="ds-landing-header__user">
              <a href="/home" class="ds-landing-header__user-link">
                <span class="ds-landing-header__avatar"><?= render_user_avatar($user) ?></span>
                <span class="ds-landing-header__user-name"><?= htmlspecialchars($user["username"]) ?></span>
              </a>
              <form method="POST" action="/logout" style="display:inline">
                <?= csrf_field() ?>
                <button type="submit" class="ds-landing-header__logout" style="background:none;border:0;padding:0;font:inherit;cursor:pointer"><?= __('nav_logout') ?></button>
              </form>
            </div>
          <?php } else { ?>
            <a href="/login" class="ds-btn ds-btn--secondary ds-btn--md"><?= __('nav_login') ?></a>
          <?php } ?>
        </li>
      </ul>
    </nav>

    <!-- Mobile hamburger -->
    <button type="button" class="ds-landing-header__hamburger" id="landing-menu-toggle" aria-label="Apri menu" aria-expanded="false" aria-controls="landing-main-nav">
      <span class="ds-landing-header__bar"></span>
      <span class="ds-landing-header__bar"></span>
      <span class="ds-landing-header__bar"></span>
    </button>

    <!-- Mobile navigation -->
    <nav id="landing-main-nav" class="ds-landing-header__mobile-nav" aria-hidden="true">
      <ul class="ds-landing-header__mobile-list">
        <li><a href="#come-funziona" class="ds-landing-header__link" onclick="closeLandingMenu()"><?= __('index_nav_how') ?></a></li>
        <li><a href="#servizi" class="ds-landing-header__link" onclick="closeLandingMenu()"><?= __('index_nav_services') ?></a></li>
        <li><a href="#caratteristiche" class="ds-landing-header__link" onclick="closeLandingMenu()"><?= __('index_nav_features') ?></a></li>
        <li class="ds-landing-header__mobile-user">
          <?php if (isset($user)) { ?>
            <div class="ds-landing-header__user">
              <a href="/home" class="ds-landing-header__user-link" onclick="closeLandingMenu()">
                <span class="ds-landing-header__avatar"><?= render_user_avatar($user) ?></span>
                <span class="ds-landing-header__user-name"><?= htmlspecialchars($user["username"]) ?></span>
              </a>
              <form method="POST" action="/logout" style="display:inline">
                <?= csrf_field() ?>
                <button type="submit" class="ds-landing-header__logout" onclick="closeLandingMenu()" style="background:none;border:0;padding:0;font:inherit;cursor:pointer"><?= __('nav_logout') ?></button>
              </form>
            </div>
          <?php } else { ?>
            <a href="/login" class="ds-btn ds-btn--secondary ds-btn--md ds-btn--full" onclick="closeLandingMenu()"><?= __('nav_login') ?></a>
          <?php } ?>
        </li>
      </ul>
    </nav>
  </div>
  <?php if (holiday_is_active()): ?><div class="ds-holiday-garland" aria-hidden="true"></div><?php endif; ?>
</header>
<script>
(function () {
  var btn = document.getElementById('landing-menu-toggle');
  var nav = document.getElementById('landing-main-nav');
  if (!btn || !nav) return;
  function setOpen(open) {
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    btn.setAttribute('aria-label', open ? 'Chiudi menu' : 'Apri menu');
    nav.classList.toggle('is-open', open);
    document.body.style.overflow = open ? 'hidden' : '';
  }
  btn.addEventListener('click', function () { setOpen(!nav.classList.contains('is-open')); });
  window.closeLandingMenu = function () { setOpen(false); };
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setOpen(false); });
})();
</script>

<div class="ds-hero is-loading" id="hero-stage">
  <canvas id="hero-game" class="ds-hero__game" aria-hidden="true"></canvas>
  <div class="ds-hero__scrim" aria-hidden="true"></div>
  <div class="ds-hero__vignette" aria-hidden="true"></div>
  <div class="ds-hero__grain" aria-hidden="true"></div>
  <?php if (holiday_is_active()): ?><div class="ds-holiday-garland ds-holiday-garland--hero" aria-hidden="true"></div><?php endif; ?>

  <div class="ds-hero__leaderboard" id="hero-leaderboard" aria-hidden="true">
    <div class="ds-hero__leaderboard-title"><i class="fas fa-crown" aria-hidden="true"></i> <?= __('hero_game_top_scores') ?></div>
    <table class="ds-hero__leaderboard-table">
      <thead>
        <tr><th scope="col">#</th><th scope="col"><?= __('hero_game_th_player') ?></th><th scope="col"><?= __('hero_game_th_pts') ?></th><th scope="col"><?= __('hero_game_th_distance') ?></th></tr>
      </thead>
      <tbody id="hero-leaderboard-body"></tbody>
    </table>
  </div>

  <div class="ds-hero__hud" aria-hidden="true">
    <div class="ds-hud ds-hud--score">
      <div class="ds-hud__label"><?= __('hero_game_hud_score') ?></div>
      <div class="ds-hud__score" id="hero-score">0</div>
      <div class="ds-hud__meta">
        <span class="ds-hud__distance"><i class="fas fa-arrows-alt-h" aria-hidden="true"></i><b id="hero-distance">0</b><em>m</em></span>
        <span class="ds-hud__gears"><i class="fas fa-cog" aria-hidden="true"></i><b id="hero-gems">0</b></span>
      </div>
    </div>
    <div class="ds-hud ds-hud--status">
      <div class="ds-gauge" id="hero-gauge">
        <svg viewBox="0 0 100 100" aria-hidden="true">
          <defs>
            <linearGradient id="gauge-brass" x1="0" y1="0" x2="1" y2="1">
              <stop offset="0" stop-color="#fbe2a2"/><stop offset="0.35" stop-color="#c9963c"/>
              <stop offset="0.6" stop-color="#7d5420"/><stop offset="1" stop-color="#f2cc7c"/>
            </linearGradient>
            <radialGradient id="gauge-face" cx="0.4" cy="0.35" r="0.75">
              <stop offset="0" stop-color="#fbf5e4"/><stop offset="0.75" stop-color="#e6d7b2"/><stop offset="1" stop-color="#b9a27a"/>
            </radialGradient>
          </defs>
          <circle cx="50" cy="50" r="48" fill="url(#gauge-brass)" stroke="#2a1606" stroke-width="1.5"/>
          <circle cx="50" cy="50" r="41" fill="url(#gauge-face)" stroke="#5a3a16" stroke-width="1.5"/>
          <circle cx="50" cy="50" r="35" fill="none" stroke="#d2402a" stroke-width="5" pathLength="360" stroke-dasharray="60 300" transform="rotate(330 50 50)" opacity="0.85"/>
          <?php for ($i = 0; $i <= 12; $i++): $a = deg2rad(150 + $i * 20); $r1 = $i % 3 === 0 ? 27 : 30; ?>
          <line class="ds-gauge__tick<?= $i % 3 === 0 ? ' is-major' : '' ?>" x1="<?= round(50 + cos($a) * $r1, 2) ?>" y1="<?= round(50 + sin($a) * $r1, 2) ?>" x2="<?= round(50 + cos($a) * 37, 2) ?>" y2="<?= round(50 + sin($a) * 37, 2) ?>"/>
          <?php endfor; ?>
          <g class="ds-gauge__needle"><g class="ds-gauge__jitter">
            <path d="M50 15 L53 50 L50 58 L47 50 Z" fill="#b3261a" stroke="#4a0d06" stroke-width="0.8"/>
          </g></g>
          <circle cx="50" cy="50" r="6" fill="url(#gauge-brass)" stroke="#2a1606" stroke-width="1"/>
          <circle cx="50" cy="50" r="41" fill="none" stroke="rgba(255,255,255,0.35)" stroke-width="1" pathLength="360" stroke-dasharray="70 290" transform="rotate(200 50 50)"/>
        </svg>
        <span id="hero-speed">5.0 m/s</span>
      </div>
      <div class="ds-hud__status-col">
        <div class="ds-hud__topline">
          <span id="hero-tier-label"><?= __('hero_game_tier') ?> 1</span>
          <button type="button" class="ds-hero__sound" id="hero-sound" aria-label="<?= htmlspecialchars(__('hero_game_music_toggle'), ENT_QUOTES, 'UTF-8') ?>" aria-pressed="false">&#9834;</button>
        </div>
        <div class="ds-hud__bar"><i id="hero-tier-fill"></i></div>
        <div class="ds-hud__bottomline">
          <span id="hero-time">0.0s</span>
        </div>
      </div>
    </div>
  </div>

  <div class="ds-hero__best" id="hero-best" aria-hidden="true"></div>
  <div class="ds-hero__event" id="hero-event" aria-hidden="true"></div>
  <div class="ds-hero__hint" id="hero-hint" aria-hidden="true"><?= __('hero_game_hint_play') ?></div>
  <div class="ds-hero__progress" aria-hidden="true"><i id="hero-progress-fill"></i></div>

  <div class="ds-hero__inner">
    <div class="ds-hero__copy">

      <h1><?= __('index_hero_title1') ?><br><?= __('index_hero_title2') ?></h1>
      <p><?= __('index_hero_subtitle') ?></p>
      <div class="ds-hero__actions">
        <a href="<?= isset($user) ? '/home' : '/games/new' ?>" class="ds-btn ds-btn--light ds-btn--lg"><?= __('index_hero_cta') ?></a>
        <a href="/documentation" class="ds-btn ds-btn--outline-light ds-btn--lg"><?= __('index_hero_docs') ?></a>
      </div>
    </div>
    <!-- <div class="ds-hero__visual">
      <a class="ds-hero__visual-link" href="https://gx.games/games/4amoqj/supersonic-fever/" target="_blank" rel="noopener noreferrer">
        <img src="/assets/images/supersonic.webp" alt="<?= __('index_hero_title2') ?>" width="1280" height="720" fetchpriority="high" decoding="async">
        <span class="ds-hero__visual-hint"><em>Supersonic Fever - Award "Popular Game"</em></span>
      </a>
    </div> -->
  </div>

  <div class="ds-hero__recap" id="hero-recap" aria-hidden="true">
    <div class="ds-recap__rays" aria-hidden="true"></div>
    <div class="ds-hero__recap-card" role="dialog" aria-modal="true" aria-labelledby="recap-title">
      <h2 class="ds-hero__recap-title" id="recap-title"><?= __('hero_game_recap_title') ?></h2>
      <div class="ds-recap__score">
        <span><?= __('hero_game_recap_points') ?></span>
        <strong id="recap-points">0</strong>
      </div>
      <div class="ds-recap__grid">
        <div><span><?= __('hero_game_recap_distance') ?></span><strong id="recap-distance">0 m</strong></div>
        <div><span><?= __('hero_game_th_time') ?></span><strong id="recap-time">0.00s</strong></div>
        <div><span><?= __('hero_game_recap_gems') ?></span><strong id="recap-gems">0</strong></div>
        <div><span><?= __('hero_game_recap_tier') ?></span><strong id="recap-tier">1</strong></div>
      </div>
      <div class="ds-hero__recap-best" id="recap-best"></div>
      <form class="ds-hero__recap-form" id="hero-score-form" autocomplete="off" inert>
        <label class="ds-hero__recap-label" for="hero-player-name"><?= __('hero_game_player_name') ?></label>
        <div class="ds-hero__recap-controls">
          <input type="text" id="hero-player-name" name="player" maxlength="64" placeholder="<?= htmlspecialchars(__('hero_game_your_name'), ENT_QUOTES, 'UTF-8') ?>" autocomplete="nickname" spellcheck="false">
          <button type="submit" id="hero-score-save"><i class="fas fa-cloud-upload-alt" aria-hidden="true"></i> <?= __('hero_game_save_score') ?></button>
        </div>
        <div class="ds-hero__recap-status" id="hero-score-status" role="status"></div>
      </form>
      <div class="ds-recap__actions">
        <button type="button" class="ds-recap__restart" id="hero-restart"><i class="fas fa-redo-alt" aria-hidden="true"></i> <?= __('hero_game_restart') ?></button>
        <span class="ds-recap__enter"><?= __('hero_game_press_enter') ?></span>
      </div>
    </div>
  </div>
</div>

<?php if (holiday_is_active()): ?>
<section id="feste" class="ds-holiday-section" aria-labelledby="holiday-section-title">
  <div class="ds-container">
    <h2 id="holiday-section-title" class="ds-section-title ds-section-title--left"><?= __('holiday_section_title') ?></h2>
    <div class="ds-holiday-countdown" data-holiday-countdown
      data-label-newyear="<?= htmlspecialchars(__('holiday_countdown_newyear'), ENT_QUOTES, 'UTF-8') ?>"
      data-label-epiphany="<?= htmlspecialchars(__('holiday_countdown_epiphany'), ENT_QUOTES, 'UTF-8') ?>"
      data-label-done="<?= htmlspecialchars(__('holiday_countdown_done'), ENT_QUOTES, 'UTF-8') ?>">
      <span class="ds-holiday-countdown__label"><?= __('holiday_countdown_newyear') ?></span>
      <div class="ds-holiday-countdown__units">
        <div class="ds-holiday-countdown__unit"><b data-unit="days">0</b><span><?= __('holiday_unit_days') ?></span></div>
        <div class="ds-holiday-countdown__unit"><b data-unit="hours">00</b><span><?= __('holiday_unit_hours') ?></span></div>
        <div class="ds-holiday-countdown__unit"><b data-unit="minutes">00</b><span><?= __('holiday_unit_minutes') ?></span></div>
        <div class="ds-holiday-countdown__unit"><b data-unit="seconds">00</b><span><?= __('holiday_unit_seconds') ?></span></div>
      </div>
      <span class="ds-holiday-countdown__done" hidden><?= __('holiday_countdown_done') ?></span>
    </div>
  </div>
</section>
<?php endif; ?>

<div id="come-funziona" class="ds-section">
  <div class="ds-container">
    <div class="ds-how">
      <div class="ds-how__band mb-6">
        <h2 class="ds-how__title"><?= __('index_how_title') ?></h2>
        <p class="ds-how__subtitle"><?= __('index_how_subtitle') ?></p>
      </div>
      <div class="ds-how__grid">
      <noscript><style>.ds-how__img--lazy{display:none!important}</style></noscript>
      <?php
      $lazyPlaceholder = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
      $howSteps = [
        ['img' => '/assets/images/how-it-works/step-1.webp', 'w' => 891, 'h' => 675, 'title' => __('index_step1_title'), 'desc' => __('index_step1_desc')],
        ['img' => '/assets/images/how-it-works/step-2.webp', 'w' => 885, 'h' => 852, 'title' => __('index_step2_title'), 'desc' => __('index_step2_desc')],
        ['img' => '/assets/images/how-it-works/step-3.webp', 'w' => 955, 'h' => 884, 'title' => __('index_step3_title'), 'desc' => __('index_step3_desc')],
        ['img' => '/assets/images/how-it-works/step-4.webp', 'w' => 1138, 'h' => 826, 'title' => __('index_step4_title'), 'desc' => __('index_step4_desc')],
      ];
      foreach ($howSteps as $index => $step) { ?>
        <div class="ds-how__step">
          <span class="ds-how__badge" aria-hidden="true"><?= $index + 1 ?></span>
          <noscript><img class="ds-how__img" src="<?= htmlspecialchars($step['img'], ENT_QUOTES, 'UTF-8') ?>" alt="" width="<?= $step['w'] ?>" height="<?= $step['h'] ?>" loading="lazy" decoding="async"></noscript>
          <img class="ds-how__img ds-how__img--lazy" src="<?= $lazyPlaceholder ?>" data-src="<?= htmlspecialchars($step['img'], ENT_QUOTES, 'UTF-8') ?>" alt="" width="<?= $step['w'] ?>" height="<?= $step['h'] ?>" loading="lazy" decoding="async">
          <h3><?= htmlspecialchars($step['title']) ?></h3>
          <p><?= htmlspecialchars($step['desc']) ?></p>
        </div>
      <?php }
      ?>
      </div>
    </div>
  </div>
</div>

<div id="caratteristiche" class="ds-section">
  <div class="ds-container">
    <h2 class="ds-section-title ds-section-title--left"><?= __('index_features_title1') ?> <?= __('index_features_title2') ?></h2>
    <p class="ds-section-subtitle ds-section-subtitle--left"><?= __('index_features_subtitle') ?></p>
    <div class="ds-grid-4">
      <?php
      $featureCards = [
        ['icon' => 'fas fa-cogs', 'title' => __('index_feature1_title'), 'desc' => __('index_feature1_desc')],
        ['icon' => 'fas fa-expand-arrows-alt', 'title' => __('index_feature2_title'), 'desc' => __('index_feature2_desc')],
        ['icon' => 'fas fa-shield-alt', 'title' => __('index_feature3_title'), 'desc' => __('index_feature3_desc')],
        ['icon' => 'fas fa-server', 'title' => __('index_feature4_title'), 'desc' => __('index_feature4_desc')],
        ['icon' => 'fas fa-tachometer-alt', 'title' => __('index_feature5_title'), 'desc' => __('index_feature5_desc')],
        ['icon' => 'fas fa-users', 'title' => __('index_feature6_title'), 'desc' => __('index_feature6_desc')],
        ['icon' => 'fab fa-github', 'title' => __('index_feature7_title'), 'desc' => __('index_feature7_desc1') . ' <a class="ds-link" href="https://github.com/manuel-di-iorio/gmicloud">' . __('index_feature7_github') . '</a>. ' . __('index_feature7_desc2')],
        ['icon' => 'fas fa-rocket', 'title' => __('index_feature8_title'), 'desc' => __('index_feature8_desc')],
      ];
      foreach ($featureCards as $feature) {
        echo ui_card(
          '<h3>' . htmlspecialchars($feature['title']) . '</h3><p>' . $feature['desc'] . '</p>',
          ['media' => '<div class="ds-card__media--icon"><i class="' . $feature['icon'] . '" aria-hidden="true"></i></div>']
        );
      }
      ?>
    </div>
  </div>
</div>

<div id="servizi" class="ds-section">
  <div class="ds-container">
    <h2 class="ds-section-title ds-section-title--left"><?= __('index_services_title') ?></h2>
    <p class="ds-section-subtitle ds-section-subtitle--left"><?= __('index_services_subtitle') ?></p>
    <div class="ds-grid-4">
      <?php
      $serviceCards = [
        ['icon' => 'fas fa-trophy', 'title' => __('index_service1_title'), 'desc' => __('index_service1_desc')],
        ['icon' => 'fas fa-chart-pie', 'title' => __('index_service2_title'), 'desc' => __('index_service2_desc')],
        ['icon' => 'fas fa-user-shield', 'title' => __('index_service3_title'), 'desc' => __('index_service3_desc')],
        ['icon' => 'fas fa-cloud-upload-alt', 'title' => __('index_service4_title'), 'desc' => __('index_service4_desc')],
        ['icon' => 'fas fa-database', 'title' => __('index_service6_title'), 'desc' => __('index_service6_desc'), 'badge' => __('label_new')],
        ['icon' => 'fas fa-sliders-h', 'title' => __('index_service5_title'), 'desc' => __('index_service5_desc'), 'badge' => __('label_new')],
      ];
      foreach ($serviceCards as $service) {
        $serviceTitleHtml = htmlspecialchars($service['title']);
        if (!empty($service['badge'])) {
          $serviceTitleHtml .= ' ' . ui_badge($service['badge'], 'primary');
        }
        echo ui_card(
          '<h3 class="flex flex-wrap items-center gap-2">' . $serviceTitleHtml . '</h3><p>' . htmlspecialchars($service['desc']) . '</p>',
          ['media' => '<div class="ds-card__media--icon"><i class="' . $service['icon'] . '" aria-hidden="true"></i></div>']
        );
      }
      ?>
    </div>
  </div>
</div>

<div id="numeri" class="ds-section">
  <div class="ds-container">
    <h2 class="ds-section-title ds-section-title--left"><?= __('index_stats_title1') ?> <?= __('index_stats_title2') ?></h2>
    <p class="ds-section-subtitle ds-section-subtitle--left"><?= __('index_stats_subtitle') ?></p>
    <div class="ds-grid-4" style="grid-template-columns:repeat(2,minmax(0,1fr))">
      <?php
        $statIcons = [
          "scores" => "fas fa-star", "players" => "fas fa-users", "games" => "fas fa-gamepad",
          "active-games" => "fas fa-bolt", "unique-scores-countries" => "fas fa-globe-americas", "users" => "fas fa-code"
        ];
      ?>
      <?php foreach ($stats as $key => $stat) { ?>
      <div class="ds-stat">
        <div class="ds-stat__icon"><i class="<?= $statIcons[$key] ?? 'fas fa-chart-bar' ?>"></i></div>
        <div><div class="ds-stat__value"><?= htmlspecialchars($stat["count"]) ?></div><div class="ds-stat__label"><?= htmlspecialchars($stat["label"]) ?></div></div>
      </div>
      <?php } ?>
    </div>
  </div>
</div>

<div id="faq" class="ds-section">
  <div class="ds-container" style="display:grid;grid-template-columns:1fr;gap:2.5rem">
    <div>
      <h2 class="ds-section-title ds-section-title--left"><?= __('index_faq_title1') ?> <?= __('index_faq_title2') ?></h2>
      <div>
        <?= ui_accordion([
          ['title' => __('index_faq1_q'), 'content' => __('index_faq1_a')],
          ['title' => __('index_faq2_q'), 'content' => __('index_faq2_a')],
          ['title' => __('index_faq3_q'), 'content' => __('index_faq3_a')],
          ['title' => __('index_faq4_q'), 'content' => __('index_faq4_a')],
        ]) ?>
      </div>
    </div>
    <div class="ds-cta-card">
      <h3 style="margin:0 0 1rem 0;font-size:1.5rem;font-weight:500"><?= __('index_cta_title1') ?> <?= __('index_cta_title2') ?></h3>
      <p class="ds-muted" style="margin:0 0 1.75rem 0;line-height:1.6"><?= __('index_cta_desc') ?></p>
      <a href="<?= isset($user) ? '/home' : '/games/new' ?>" class="ds-btn ds-btn--primary ds-btn--lg"><?= __('index_cta_button') ?> <i class="fas fa-arrow-right"></i></a>
    </div>
  </div>
</div>
<script>
window.HERO_GAME_CONFIG = <?= json_encode([
  'mode'      => 'endless',
  'maxGears'  => HERO_GAME_MAX_GEARS,
  'maxScore'  => hero_game_max_points(),
  'scoresUrl' => '/hero-scores',
  'signKey'   => $config['heroGameSignToken'] ?? '',
  'modelsUrl' => '/assets/models/hero/',
  'modelsVersion' => max(array_map(fn($m) => (int) asset_version("assets/models/hero/$m.glb"), ['drone', 'sprocket', 'zeppelin', 'platform', 'skyprops'])),
  'i18n'      => [
    'hero_game_hint_play'    => __('hero_game_hint_play'),
    'hero_game_hint_jump'    => __('hero_game_hint_jump'),
    'hero_game_hint_retry'   => __('hero_game_hint_retry'),
    'hero_game_hud_best'     => __('hero_game_hud_best'),
    'hero_game_hud_score'    => __('hero_game_hud_score'),
    'hero_game_tier'         => __('hero_game_tier'),
    'hero_game_no_scores'    => __('hero_game_no_scores'),
    'hero_game_enter_name'   => __('hero_game_enter_name'),
    'hero_game_invalid_name' => __('hero_game_invalid_name'),
    'hero_game_saving'       => __('hero_game_saving'),
    'hero_game_save_error'   => __('hero_game_save_error'),
    'hero_game_sign_error'   => __('hero_game_sign_error'),
    'hero_game_saved'        => __('hero_game_saved'),
    'hero_game_kept'         => __('hero_game_kept'),
    'hero_game_new_best'     => __('hero_game_new_best'),
    'hero_game_best_pts'     => __('hero_game_best_pts'),
    'hero_game_pts'          => __('hero_game_pts'),
    'hero_game_music_on'     => __('hero_game_music_on'),
    'hero_game_music_off'    => __('hero_game_music_off'),
    'hero_game_restart'      => __('hero_game_restart'),
    'hero_game_press_enter'  => __('hero_game_press_enter'),
  ],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<script>
(function () {
  var hero = document.getElementById('hero-stage');
  if (!hero) return;

  // The 3D scene is a large progressive enhancement: skip it when the user
  // prefers reduced motion / saves data or when only software WebGL exists
  // (e.g. headless browsers, VMs). The hero gradient stays as the fallback.
  function canRunHero() {
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return false;
    var connection = navigator.connection;
    if (connection && connection.saveData) return false;
    if (!window.WebGLRenderingContext) return false;
    try {
      var probe = document.createElement('canvas');
      var attrs = { failIfMajorPerformanceCaveat: true };
      var gl = probe.getContext('webgl', attrs) || probe.getContext('experimental-webgl', attrs);
      if (!gl) return false;
      var debug = gl.getExtension('WEBGL_debug_renderer_info');
      var rendererName = debug ? gl.getParameter(debug.UNMASKED_RENDERER_WEBGL) : gl.getParameter(gl.RENDERER);
      var lose = gl.getExtension('WEBGL_lose_context');
      if (lose) lose.loseContext();
      return !/swiftshader|llvmpipe|software|basic render/i.test(String(rendererName || ''));
    } catch (e) {
      return false;
    }
  }

  if (!canRunHero()) return;

  var steps = [
    'https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js',
    'https://cdn.jsdelivr.net/npm/three@0.128.0/examples/js/loaders/GLTFLoader.js',
    <?= json_encode('/assets/js/dist/hero-game.min.js?v=' . asset_version('assets/js/dist/hero-game.min.js')) ?>
  ];
  function loadStep(index) {
    if (index >= steps.length) return;
    var script = document.createElement('script');
    script.src = steps[index];
    script.async = false;
    script.onload = function () { loadStep(index + 1); };
    document.body.appendChild(script);
  }
  function boot() { loadStep(0); }
  if (document.readyState === 'complete') boot();
  else window.addEventListener('load', boot, { once: true });
})();
</script>
