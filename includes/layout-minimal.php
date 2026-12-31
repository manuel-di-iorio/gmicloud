<?php
require_once(__DIR__ . "/../lib/csrf.php");
require_once(__DIR__ . "/holiday.php");
$holidayNow = holiday_now();
$holidayActive = holiday_is_active($holidayNow);
$fireworksActive = holiday_fireworks_is_active($holidayNow);
$fireworksScript = $holidayActive && $holidayNow < holiday_fireworks_end();
$pageURI = $_SERVER["REQUEST_URI"];
$isIndexPage = false;
$layoutPageTitle = $pageName ?? $config["platformTitle"];
header("Cache-Control: private, must-revalidate");
require_once __DIR__ . '/../assets/ui-kit/kit.php';
?>
<!DOCTYPE html>
<html lang="<?= __("html_lang") ?>">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="shortcut icon" href="/assets/images/favicon.ico">
    <title><?= $config["platformTitle"] ?></title>
    <link rel="stylesheet" href="/assets/css/app.css?v=<?= asset_version('assets/css/app.css') ?>">
    <?php if ($holidayActive): ?>
    <link rel="stylesheet" href="/assets/css/holiday.css?v=<?= asset_version('assets/css/holiday.css') ?>">
    <?php endif; ?>
    <script defer src="/assets/ui-kit/dist/ui-kit.min.js?v=<?= asset_version('assets/ui-kit/dist/ui-kit.min.js') ?>"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
  </head>
  <body class="minimal-layout" data-holiday-until="<?= holiday_epiphany_end() * 1000 ?>"
    data-holiday-newyear="<?= holiday_newyear() * 1000 ?>"
    data-holiday-now-offset="<?= holiday_clock_offset_ms() ?>"
    data-fireworks-start="<?= holiday_fireworks_start() * 1000 ?>"
    data-fireworks-end="<?= holiday_fireworks_end() * 1000 ?>">
    <?php if ($fireworksActive): ?>
    <canvas id="holiday-fireworks" class="ds-fireworks" aria-hidden="true"></canvas>
    <?php endif; ?>
    <?= ui_toast_container() ?>
    <?php require_once(__DIR__ . "/../pages/$view/$view.view.php"); ?>
    <?php require_once(__DIR__ . "/footer.php"); ?>
    <?php if ($holidayActive): ?>
    <script src="/assets/js/holiday.js?v=<?= asset_version('assets/js/holiday.js') ?>"></script>
    <?php endif; ?>
    <?php if ($fireworksScript): ?>
    <script src="/assets/js/fireworks.js?v=<?= asset_version('assets/js/fireworks.js') ?>"></script>
    <?php endif; ?>
  </body>
</html>
