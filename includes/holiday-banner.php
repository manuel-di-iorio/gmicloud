<?php
$holidayText = htmlspecialchars(__('holiday_banner_badge'), ENT_QUOTES, 'UTF-8');
?>
<div class="ds-holiday-banner" id="holiday-banner" role="region" aria-label="<?= $holidayText ?>">
  <span class="ds-holiday-banner__text"><?= $holidayText ?> 🎅</span>
</div>
