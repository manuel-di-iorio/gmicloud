<?php
if (!empty($hideSupportChat)) {
  return;
}

$supportUserName = isset($user["username"]) ? (string)$user["username"] : "";
$supportLogo = "/" . ltrim((string)($config["logo"] ?? "assets/images/logo.svg"), "/");
$supportI18n = [
  "you" => __("support_you"),
  "team" => __("support_team"),
  "guest" => __("support_guest"),
  "empty" => __("support_empty"),
  "send" => __("support_send"),
  "nameRequired" => __("support_name_required"),
  "closed" => __("support_closed"),
  "errorGeneric" => __("support_error_generic"),
  "errorNetwork" => __("support_error_network"),
  "errorRate" => __("support_error_rate"),
];
?>
<div id="ds-support-chat"
     class="ds-support"
     data-csrf="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, "UTF-8") ?>"
     data-logged-in="<?= isset($user) ? "1" : "0" ?>"
     data-user-name="<?= htmlspecialchars($supportUserName, ENT_QUOTES, "UTF-8") ?>"
     data-logo="<?= htmlspecialchars($supportLogo, ENT_QUOTES, "UTF-8") ?>">

  <section id="ds-support-panel" class="ds-support__panel hidden" role="dialog" aria-modal="false" aria-labelledby="ds-support-title">
    <header class="ds-support__header">
      <div class="ds-support__header-main">
        <span class="ds-support__header-icon" aria-hidden="true"><i class="fas fa-headset"></i></span>
        <div class="ds-support__header-text">
          <h2 id="ds-support-title" class="ds-support__title"><?= htmlspecialchars(__("support_title"), ENT_QUOTES, "UTF-8") ?></h2>
        </div>
      </div>
      <button type="button" id="ds-support-close" class="ds-support__close" aria-label="<?= htmlspecialchars(__("support_close"), ENT_QUOTES, "UTF-8") ?>">&times;</button>
    </header>

    <div class="ds-support__body">
      <div id="ds-support-messages" class="ds-support__messages" aria-live="polite" aria-relevant="additions"></div>

      <div id="ds-support-empty" class="ds-support__empty">
        <?= ui_empty_state(__("support_intro_title"), [
          "icon" => "fas fa-comments",
          "description" => __("support_intro_desc"),
        ]) ?>
      </div>

      <div id="ds-support-loading" class="ds-support__loading hidden">
        <?= ui_spinner_block(__("support_loading"), "lg") ?>
      </div>

      <form id="ds-support-name-form" class="ds-support__name-form hidden">
        <?= ui_input("support_name", [
          "label" => __("support_name_label"),
          "placeholder" => __("support_name_placeholder"),
          "required" => true,
        ]) ?>
        <?= ui_button(__("support_start"), "primary", "md", ["type" => "submit", "full" => true]) ?>
      </form>
    </div>

    <form id="ds-support-form" class="ds-support__composer hidden">
      <?= ui_input("support_body", [
        "type" => "textarea",
        "placeholder" => __("support_message_placeholder"),
        "class" => "ds-support__textarea",
      ]) ?>
      <?= ui_button(__("support_send"), "primary", "md", [
        "icon" => "fas fa-paper-plane",
        "type" => "submit",
        "class" => "ds-support__send",
      ]) ?>
    </form>

    <div id="ds-support-error" class="ds-support__error hidden" role="alert"></div>
  </section>

  <button type="button"
          id="ds-support-launcher"
          class="ds-btn ds-btn--primary ds-btn--icon ds-support__launcher"
          aria-label="<?= htmlspecialchars(__("support_launcher"), ENT_QUOTES, "UTF-8") ?>"
          data-tippy-content="<?= htmlspecialchars(__("support_launcher"), ENT_QUOTES, "UTF-8") ?>"
          aria-expanded="false"
          aria-controls="ds-support-panel">
    <i class="fas fa-comments" aria-hidden="true"></i>
    <span id="ds-support-unread" class="ds-badge ds-badge--danger ds-support__badge hidden">0</span>
  </button>
</div>

<script>
window.GMI_SUPPORT_I18N = <?= json_encode($supportI18n, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
