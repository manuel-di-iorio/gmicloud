<div class="internal-page prose max-w-none">
    <div class="internal-page__header">
      <h2><?= __('privacy_title') ?></h2>
      <p><?= __('privacy_last_update') ?></p>
    </div>

    <h2><?= __('privacy_section1_title') ?></h2>
    <p><?= __('privacy_section1_text', ['site' => $config['platformTitle']]) ?></p>

    <h2><?= __('privacy_section2_title') ?></h2>
    <p><?= __('privacy_section2_text') ?></p>
    <ul>
        <li><strong><?= __('privacy_section2_bullet1_title') ?></strong> <?= __('privacy_section2_bullet1_text') ?></li>
        <li><strong><?= __('privacy_section2_bullet2_title') ?></strong> <?= __('privacy_section2_bullet2_text') ?></li>
        <li><strong><?= __('privacy_section2_bullet3_title') ?></strong> <?= __('privacy_section2_bullet3_text') ?></li>
    </ul>

    <h2><?= __('privacy_section3_title') ?></h2>
    <p><?= __('privacy_section3_text') ?></p>
    <ul>
        <li><?= __('privacy_section3_item1') ?></li>
        <li><?= __('privacy_section3_item2') ?></li>
        <li><?= __('privacy_section3_item3') ?></li>
        <li><?= __('privacy_section3_item4') ?></li>
        <li><?= __('privacy_section3_item5') ?></li>
        <li><?= __('privacy_section3_item6') ?></li>
        <li><?= __('privacy_section3_item7') ?></li>
    </ul>
    
    <h2><?= __('privacy_section4_title') ?></h2>
    <p><?= !empty($config["analytics"]) ? __('privacy_section4_text') : __('privacy_section4_text_tech') ?> <a class="text-[var(--ds-color-secondary)] hover:underline" href="cookie.php"><?= __('cookie_title') ?></a>.</p>

    <h2><?= __('privacy_section5_title') ?></h2>
    <p><?= __('privacy_section5_text') ?></p>
    <ul>
        <li><strong><?= __('privacy_section5_bullet1_title') ?></strong> <?= __('privacy_section5_bullet1_text') ?></li>
        <li><strong><?= __('privacy_section5_bullet2_title') ?></strong> <?= __('privacy_section5_bullet2_text') ?></li>
    </ul>

    <h2><?= __('privacy_section6_title') ?></h2>
    <p><?= __('privacy_section6_text') ?></p>

    <h2><?= __('privacy_section7_title') ?></h2>
    <p><?= __('privacy_section7_text') ?></p>
    <ul>
        <li><?= __('privacy_section7_item1') ?></li>
        <li><?= __('privacy_section7_item2') ?></li>
        <li><?= __('privacy_section7_item3') ?></li>
        <li><?= __('privacy_section7_item4') ?></li>
        <li><?= __('privacy_section7_item5') ?></li>
        <li><?= __('privacy_section7_item6') ?></li>
    </ul>
    <p><?= __('privacy_section7_text2') ?></p>

    <h2><?= __('privacy_section8_title') ?></h2>
    <p><?= __('privacy_section8_text') ?></p>

    <h2><?= __('privacy_section9_title') ?></h2>
    <p><?= __('privacy_section9_text') ?></p>
</div>
