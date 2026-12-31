<?php
require_once(__DIR__ . "/../lib/csrf.php");
require_once(__DIR__ . "/../lib/consent.php");
require_once(__DIR__ . "/holiday.php");
$consentAnalytics = consent_has_analytics();
$consentDecided = consent_has_decided();
$pageURI = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);
if (!is_string($pageURI) || $pageURI === '') { $pageURI = '/'; }
$isIndexPage = $pageURI === '/' || $pageURI === '/index.php';
$holidayNow = holiday_now();
$holidayActive = holiday_is_active($holidayNow);
// Fireworks are a landing-page-only effect. The script is loaded before New
// Year's Day too, so it can start at midnight without a page reload.
$fireworksActive = $isIndexPage && holiday_fireworks_is_active($holidayNow);
$fireworksScript = $isIndexPage && $holidayActive && $holidayNow < holiday_fireworks_end();
// Chart.js is only needed by the pages that actually render charts. Keeping it
// out of the other pages avoids a third-party request on every navigation.
$needsChart = $needsChart ?? in_array($view ?? '', ['home', 'admin', 'game'], true);
$gameNameShowBackIcon = strpos($pageURI, "/game-scores.php") === 0 || strpos($pageURI, "/game-scores-export.php") === 0 || strpos($pageURI, "/game-scores-import.php") === 0 || strpos($pageURI, "/game-bans.php") === 0 ||
  strpos($pageURI, "/game.php") === 0 || strpos($pageURI, "/leaderboards.php") === 0 ||
  strpos($pageURI, "/add-team.php") === 0 || strpos($pageURI, "/team-move-game.php") === 0 ||
  strpos($pageURI, "/team.php") === 0;
$routeName = (string)($GLOBALS["gmi_route"]["name"] ?? "");
$backIconRoutes = [
  "games.show", "games.players", "games.leaderboards", "games.leaderboards.create",
  "games.leaderboards.edit", "games.scores", "games.leaderboards.scores",
  "games.scores.export", "games.scores.import", "games.bans", "games.move",
  "teams.create", "teams.show", "teams.members", "teams.settings",
];
if ($routeName !== "" && $routeName !== "legacy" && $routeName !== "not-found") {
  $gameNameShowBackIcon = in_array($routeName, $backIconRoutes, true);
}
$backUrl = $backUrl ?? "/games";
$layoutPageTitle = $pageName ?? $pageTitle ?? $config["platformTitle"];
$layoutPageDesc = $pageDesc ?? '';
$layoutPageBackUrl = $gameNameShowBackIcon ? $backUrl : '';
if (!empty($pageNoStore)) {
  header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
  header("Pragma: no-cache");
} else {
  header("Cache-Control: private, must-revalidate");
}
require_once __DIR__ . '/../assets/ui-kit/kit.php';
?>
<!DOCTYPE html>
<html lang="<?= __("html_lang") ?>">
  <head>
    <?php /* <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('consent', 'default', { ad_storage: 'denied', analytics_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied' });
    </script> */
    /*if ($config["analytics"] && $consentAnalytics) { ?>
    <script async src="https://www.googletagmanager.com/gtag/js?id=<?= htmlspecialchars($config["analyticsId"]) ?>"></script>
    <script>
      gtag('js', new Date());
      gtag('consent', 'update', { ad_storage: 'denied', analytics_storage: 'granted' });
      gtag('config', '<?= htmlspecialchars($config["analyticsId"]) ?>', { anonymize_ip: true });
    </script>
    <?php }*/ ?>

    <meta charset="UTF-8">
    <base href="/">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="shortcut icon" href="/assets/images/favicon.ico">

    <title><?= $config["platformTitle"] ?></title>
    <meta name="description" content="<?= $config["platformDescription"] ?>">
    <meta property="og:title" content="<?= $config["platformTitle"]; ?>">
    <meta property="og:description" content="<?= $config["platformDescription"] ?>">
    <meta property="og:image" content="<?= $config["logo"] ?>">
    <meta property="og:image:width" content="<?= $config["logoWidth"] ?>">
    <meta property="og:image:height" content="<?= $config["logoHeight"] ?>">
    <meta property="og:site_name" content="<?= $config["platformTitle"] ?>">

    <link rel="stylesheet" href="/assets/css/app.css?v=<?= asset_version('assets/css/app.css') ?>">
    <?php if ($holidayActive): ?>
    <link rel="stylesheet" href="/assets/css/holiday.css?v=<?= asset_version('assets/css/holiday.css') ?>">
    <?php endif; ?>
    <script defer src="/assets/ui-kit/dist/ui-kit.min.js?v=<?= asset_version('assets/ui-kit/dist/ui-kit.min.js') ?>"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css"></noscript>
    <?php if ($needsChart): ?>
    <script src="/assets/vendor/chartjs/chart.umd.min.js?v=<?= asset_version('assets/vendor/chartjs/chart.umd.min.js') ?>"></script>
    <?php endif; ?>
  </head>

  <body data-holiday-until="<?= holiday_epiphany_end() * 1000 ?>"
    data-holiday-newyear="<?= holiday_newyear() * 1000 ?>"
    data-holiday-now-offset="<?= holiday_clock_offset_ms() ?>"<?php if ($isIndexPage): ?>
    data-fireworks-start="<?= holiday_fireworks_start() * 1000 ?>"
    data-fireworks-end="<?= holiday_fireworks_end() * 1000 ?>"<?php endif; ?>>
    <?php if ($fireworksActive): ?>
    <canvas id="holiday-fireworks" class="ds-fireworks" aria-hidden="true"></canvas>
    <?php endif; ?>
    <?php if ($holidayActive) require_once(__DIR__ . "/holiday-banner.php"); ?>
    <?= ui_toast_container() ?>
    <?php require_once(__DIR__ . "/cookie-banner.php"); ?>
    <?php if ($config["maintenance"]) { ?>
      <div class="m-0 bg-amber-500 px-4 py-2 text-center text-black">
        <i class="fas fa-tools mr-2"></i><?= htmlspecialchars($config["maintenanceMessage"]) ?>
      </div>
    <?php } ?>
    <?php if (!$isIndexPage) {
      require_once(__DIR__ . "/../includes/navbar.php");
    } ?>

    <main class="ds-content<?= $isIndexPage || !empty($hidePageHeader) ? ' ds-content--full' : '' ?>">
      <?php if (!$isIndexPage && empty($hidePageHeader)) { ?>
        <header id="portfolio" class="pb-0">
          <a href="/"><img src="/assets/images/logo-240.webp" srcset="/assets/images/logo-240.webp 240w, /assets/images/logo-480.webp 480w" sizes="120px" class="shape-circle LogoSmall float-right m-4 hidden w-[120px]" id="logo-small" width="1940" height="368" alt="Logo" decoding="async"></a>
          <button type="button" id="btn-sidebar-open" class="ds-btn ds-btn--secondary ds-btn--sm" onclick="w3_open()" aria-label="Menu"><i class="fas fa-bars"></i></button>
          <?php if (!empty($breadcrumbs)) { ?>
            <?= ui_breadcrumbs($breadcrumbs, ['class' => 'ds-breadcrumbs--page', 'id' => 'ds-breadcrumbs']) ?>
          <?php } ?>
          <?php if ($layoutPageTitle !== $config["platformTitle"] && !$isIndexPage) { ?>
            <?= ui_page_header(
              $layoutPageTitle,
              ['desc' => $layoutPageDesc, 'back_url' => $layoutPageBackUrl, 'back_label' => __("back_tooltip")]
            ) ?>
          <?php } ?>
      </header>
      <?php } ?>

      <?php
        require_once(__DIR__ . "/../includes/table-filters.php");
        require_once(__DIR__ . "/../pages/$view/$view.view.php");
        // Pages that render a table filter form (or set the flag explicitly,
        // like admin.php) get the skeleton template and the AJAX script below.
        if (!empty($GLOBALS['ds_table_filters_used']) || !empty($needsTableFilters)) {
            render_table_filter_skeleton();
        }
      ?>
    </main>

    <?php
      $footerMarginLeft = $isIndexPage ? '0 !important' : '';
      require_once(__DIR__ . "/footer.php");
      require_once(__DIR__ . "/support-chat.php");
    ?>
  </body>

  <?php if (!$isIndexPage): ?>
  <script src="/assets/vendor/popper/popper.min.js?v=<?= asset_version('assets/vendor/popper/popper.min.js') ?>"></script>
  <script src="/assets/vendor/tippy/tippy-bundle.umd.min.js?v=<?= asset_version('assets/vendor/tippy/tippy-bundle.umd.min.js') ?>"></script>
  <?php endif; ?>

  <script>window.dsConfirmLabel = <?= json_encode(__("admin_confirm_confirm")) ?>;</script>
  <script src="/assets/js/dist/main.min.js?v=<?= asset_version('assets/js/dist/main.min.js') ?>"></script>
  <?php if ($holidayActive): ?>
  <script src="/assets/js/holiday.js?v=<?= asset_version('assets/js/holiday.js') ?>"></script>
  <?php endif; ?>
  <?php if ($fireworksScript): ?>
  <script src="/assets/js/fireworks.js?v=<?= asset_version('assets/js/fireworks.js') ?>"></script>
  <?php endif; ?>
  <script src="/assets/js/dist/support-chat.min.js?v=<?= asset_version('assets/js/dist/support-chat.min.js') ?>"></script>
  <?php if (!empty($GLOBALS['ds_table_filters_used']) || !empty($needsTableFilters)): ?>
  <script src="/assets/js/dist/table-filters.min.js?v=<?= asset_version('assets/js/dist/table-filters.min.js') ?>"></script>
  <?php endif; ?>
  <?php if (!$isIndexPage): ?>
  <script src="/assets/ui-kit/dist/toast.min.js?v=<?= asset_version('assets/ui-kit/dist/toast.min.js') ?>"></script>
  <script>
    if (window.tippy) tippy('[data-tippy-content]', { delay: [300, 200] });
  </script>
  <?= ui_tutorial_render() ?>
  <script src="/assets/ui-kit/dist/tutorial.min.js?v=<?= asset_version('assets/ui-kit/dist/tutorial.min.js') ?>"></script>
  <?php endif; ?>
</html>
