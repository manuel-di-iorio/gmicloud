<?php
$settingsSuccessMessages = [
  'session_revoked' => __('settings_success_session_revoked'),
  'token_created' => __('settings_success_token_created'),
  'token_revoked' => __('settings_success_token_revoked'),
];
$settingsErrorMessages = [
  'invalid_request' => __('settings_error_invalid_request'),
  'current_session' => __('settings_error_current_session'),
  'revoke_failed' => __('settings_error_revoke_failed'),
  'delete_failed' => __('settings_error_delete_failed'),
  'token_invalid_name' => __('settings_error_token_invalid_name'),
  'token_invalid_scopes' => __('settings_error_token_invalid_scopes'),
  'token_invalid_expiry' => __('settings_error_token_invalid_expiry'),
  'token_create_failed' => __('settings_error_token_create_failed'),
  'token_revoke_failed' => __('settings_error_token_revoke_failed'),
];
$apiTokens = isset($apiTokens) && is_array($apiTokens) ? $apiTokens : [];
$apiTokenScopes = isset($apiTokenScopes) && is_array($apiTokenScopes) ? $apiTokenScopes : api_token_scope_definitions();
$apiTokenFlash = isset($apiTokenFlash) && is_array($apiTokenFlash) ? $apiTokenFlash : null;
$settingsSuccessKey = isset($_GET['success']) && is_string($_GET['success']) ? $_GET['success'] : '';
$settingsErrorKey = isset($_GET['error']) && is_string($_GET['error']) ? $_GET['error'] : '';
$settingsSuccess = $settingsSuccessMessages[$settingsSuccessKey] ?? null;
$settingsError = $settingsErrorMessages[$settingsErrorKey] ?? null;

$discordId = isset($user['auth_discord_id']) ? (string)$user['auth_discord_id'] : '';
$username = isset($user['username']) ? (string)$user['username'] : '';
$platformName = isset($config['platformTitle']) ? (string)$config['platformTitle'] : '';
?>
<div class="internal-page settings-page" id="settings-page">
  <?php if ($settingsSuccess !== null) { ?>
    <div class="mb-5"><?= ui_alert($settingsSuccess, 'success') ?></div>
  <?php } ?>
  <?php if ($settingsError !== null) { ?>
    <div class="mb-5"><?= ui_alert($settingsError, 'danger') ?></div>
  <?php } ?>

  <?php if ($apiTokenFlash !== null && !empty($apiTokenFlash['token'])) {
    $flashExpiresTs = !empty($apiTokenFlash['expires_at']) ? strtotime((string)$apiTokenFlash['expires_at']) : false;
    $flashExpiresLabel = $flashExpiresTs ? date('Y-m-d H:i', $flashExpiresTs) : '-';
    $flashExpiresIso = $flashExpiresTs ? date('c', $flashExpiresTs) : '';
  ?>
    <div class="settings-token-flash" id="api-token-flash" role="alert">
      <div class="settings-token-flash__head">
        <i class="fas fa-key"></i>
        <strong><?= htmlspecialchars(__('settings_tokens_reveal_title'), ENT_QUOTES, 'UTF-8') ?></strong>
      </div>
      <p class="settings-token-flash__desc"><?= htmlspecialchars(__('settings_tokens_reveal_desc'), ENT_QUOTES, 'UTF-8') ?></p>
      <div class="settings-token-flash__row">
        <code class="settings-token-value" id="api-token-value" data-token-value spellcheck="false" autocomplete="off"><?= htmlspecialchars((string)$apiTokenFlash['token'], ENT_QUOTES, 'UTF-8') ?></code>
        <?= ui_button(__('settings_tokens_copy'), 'primary', 'sm', [
          'icon' => 'far fa-copy',
          'attrs' => [
            'type' => 'button',
            'data-copy-token' => 'api-token-value',
            'data-copied-label' => __('settings_tokens_copied'),
          ],
        ]) ?>
      </div>
      <p class="settings-token-flash__meta">
        <?= htmlspecialchars(__('settings_tokens_reveal_meta', [
          'name' => (string)($apiTokenFlash['name'] ?? ''),
          'prefix' => (string)($apiTokenFlash['prefix'] ?? ''),
          'scopes' => implode(', ', array_map('strval', (array)($apiTokenFlash['scopes'] ?? []))),
        ]), ENT_QUOTES, 'UTF-8') ?>
        &middot;
        <time datetime="<?= htmlspecialchars($flashExpiresIso, ENT_QUOTES, 'UTF-8') ?>" data-local-date><?= htmlspecialchars($flashExpiresLabel, ENT_QUOTES, 'UTF-8') ?></time>
      </p>
      <button type="button" class="ds-btn ds-btn--ghost ds-btn--sm settings-token-flash__dismiss" data-clear-token="api-token-value">
        <i class="fas fa-eye-slash"></i> <span><?= htmlspecialchars(__('settings_tokens_dismiss'), ENT_QUOTES, 'UTF-8') ?></span>
      </button>
    </div>
  <?php } ?>

  <div class="settings-grid">
    <div class="<?= ui_card_classes(['padding' => 'md', 'class' => 'settings-card']) ?>">
      <?= ui_card_title(__('settings_profile_title'), ['icon' => 'fas fa-user']) ?>
      <div class="settings-profile">
        <span class="ds-avatar settings-avatar"><?= render_user_avatar($user) ?></span>
        <div class="min-w-0">
          <div class="settings-profile__label"><?= __('settings_profile_username') ?></div>
          <div class="settings-profile__name"><?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?></div>
          <?php if ($discordId !== '') { ?>
            <div class="settings-profile__meta">
              <span class="settings-profile__label"><?= __('settings_profile_discord_id') ?>:</span>
              <span><?= htmlspecialchars($discordId, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
          <?php } ?>
          <p class="settings-profile__note"><?= htmlspecialchars(__('settings_profile_readonly'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
      </div>
    </div>

    <?php /* Connections section commented out for now
    <div class="<?= ui_card_classes(['padding' => 'md', 'class' => 'settings-card']) ?>">
      <?= ui_card_title(__('settings_connections_title'), ['icon' => 'fas fa-link']) ?>
      <div class="settings-connection">
        <div class="settings-connection__info">
          <span class="ds-avatar settings-connection__icon"><i class="fab fa-discord"></i></span>
          <div class="min-w-0">
            <div class="settings-connection__name">Discord</div>
            <div class="settings-connection__meta"><?= htmlspecialchars(__('settings_connections_discord_connected', ['username' => $username]), ENT_QUOTES, 'UTF-8') ?></div>
          </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <?= ui_badge(__('settings_connections_connected'), 'success', ['icon' => 'fas fa-check']) ?>
          <?= ui_button(__('settings_connections_disconnect'), 'secondary', 'sm', [
            'icon' => 'fas fa-unlink',
            'disabled' => true,
            'attrs' => ['title' => __('settings_connections_discord_no_disconnect')],
          ]) ?>
        </div>
      </div>
      <p class="settings-connection__note"><?= htmlspecialchars(__('settings_connections_discord_note'), ENT_QUOTES, 'UTF-8') ?></p>
    </div>
    */ ?>
  </div>

  <div class="<?= ui_card_classes(['padding' => 'md', 'class' => 'settings-card']) ?>">
    <?= ui_card_title(__('settings_sessions_title'), ['icon' => 'fas fa-history']) ?>
    <p class="settings-sessions__desc"><?= htmlspecialchars(__('settings_sessions_desc'), ENT_QUOTES, 'UTF-8') ?></p>

    <?php if (!empty($sessions)) { ?>
      <div class="ds-table-wrap">
        <table class="ds-table settings-sessions-table">
          <thead class="ds-table__head">
            <tr>
              <th class="ds-table__th"><?= __('settings_sessions_col_device') ?></th>
              <th class="ds-table__th"><?= __('settings_sessions_col_ip') ?></th>
              <th class="ds-table__th"><?= __('settings_sessions_col_location') ?></th>
              <th class="ds-table__th"><?= __('settings_sessions_col_date') ?></th>
              <th class="ds-table__th"><?= __('settings_sessions_col_status') ?></th>
              <th class="ds-table__th ds-table__th--actions"><?= __('table_actions') ?></th>
            </tr>
          </thead>
          <tbody class="ds-table__body">
            <?php foreach ($sessions as $session) {
              $tokenHash = (string)$session['token_hash'];
              $isCurrent = $currentSessionHash !== null && hash_equals($tokenHash, (string)$currentSessionHash);
              $userAgent = isset($session['user_agent']) ? (string)$session['user_agent'] : '';
              $deviceSummary = login_session_device_summary($userAgent);
              $createdTs = !empty($session['created_at']) ? strtotime((string)$session['created_at']) : false;
              $lastActivityTs = !empty($session['last_activity_at']) ? strtotime((string)$session['last_activity_at']) : false;
              $createdLabel = $createdTs ? date('Y-m-d H:i', $createdTs) : '-';
              $createdIso = $createdTs ? date('c', $createdTs) : '';
              $lastActivityLabel = $lastActivityTs ? date('Y-m-d H:i', $lastActivityTs) : '';
              $lastActivityIso = $lastActivityTs ? date('c', $lastActivityTs) : '';
              $lastActivityParts = $lastActivityTs ? explode('{date}', __('settings_sessions_last_activity'), 2) : [];
              $revokeConfirm = json_encode(__('settings_sessions_revoke_confirm'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
            ?>
              <tr class="ds-table__row">
                <td class="ds-table__cell">
                  <span class="settings-session-device" title="<?= htmlspecialchars($userAgent, ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars($deviceSummary !== '' ? $deviceSummary : __('settings_sessions_unknown_device'), ENT_QUOTES, 'UTF-8') ?>
                  </span>
                </td>
                <td class="ds-table__cell"><?= htmlspecialchars(isset($session['ip']) && $session['ip'] !== '' ? (string)$session['ip'] : 'N/A', ENT_QUOTES, 'UTF-8') ?></td>
                <td class="ds-table__cell"><?= htmlspecialchars(isset($session['location']) && $session['location'] !== '' ? (string)$session['location'] : 'N/A', ENT_QUOTES, 'UTF-8') ?></td>
                <td class="ds-table__cell">
                  <span><?php if ($createdTs) { ?><time datetime="<?= htmlspecialchars($createdIso, ENT_QUOTES, 'UTF-8') ?>" data-local-date><?= htmlspecialchars($createdLabel, ENT_QUOTES, 'UTF-8') ?></time><?php } else { ?>-<?php } ?></span>
                  <?php if ($lastActivityTs) { ?>
                    <span class="settings-session-meta"><?= htmlspecialchars($lastActivityParts[0] ?? '', ENT_QUOTES, 'UTF-8') ?><time datetime="<?= htmlspecialchars($lastActivityIso, ENT_QUOTES, 'UTF-8') ?>" data-local-date><?= htmlspecialchars($lastActivityLabel, ENT_QUOTES, 'UTF-8') ?></time><?= htmlspecialchars($lastActivityParts[1] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                  <?php } ?>
                </td>
                <td class="ds-table__cell">
                  <?php if ($isCurrent) {
                    echo ui_badge(__('settings_sessions_status_current'), 'success');
                  } else {
                    echo ui_badge(__('settings_sessions_status_active'), 'default');
                  } ?>
                </td>
                <td class="ds-table__cell ds-table__cell--actions">
                  <?php if ($isCurrent) { ?>
                    <span class="settings-session-current"><?= __('settings_sessions_this_device') ?></span>
                  <?php } else { ?>
                    <form method="POST" action="/settings/sessions/<?= (int)$session['id'] ?>/revoke" class="settings-session-revoke" onsubmit="return confirm(<?= htmlspecialchars($revokeConfirm, ENT_QUOTES, 'UTF-8') ?>);">
                      <?= csrf_field() ?>
                      <?= ui_button(__('settings_sessions_revoke'), 'danger', 'sm', ['type' => 'submit', 'icon' => 'fas fa-sign-out-alt']) ?>
                    </form>
                  <?php } ?>
                </td>
              </tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
      <?php if ($settingsSessionsTotalPages > 1) { ?>
        <div class="settings-sessions__pagination">
          <?= ui_paginator($settingsSessionsPage, $settingsSessionsTotalPages, [
            'url' => '/settings?page={page}',
            'prevLabel' => htmlspecialchars(__('table_prev'), ENT_QUOTES, 'UTF-8'),
            'nextLabel' => htmlspecialchars(__('table_next'), ENT_QUOTES, 'UTF-8'),
          ]) ?>
        </div>
      <?php } ?>
    <?php } else { ?>
      <?= ui_empty_state(__('settings_sessions_empty_title'), [
        'icon' => 'fas fa-history',
        'description' => __('settings_sessions_empty_desc'),
      ]) ?>
    <?php } ?>
  </div>

  <div class="<?= ui_card_classes(['padding' => 'md', 'class' => 'settings-card settings-tokens-card']) ?>">
    <?= ui_card_title(__('settings_tokens_title'), ['icon' => 'fas fa-key']) ?>
    <p class="settings-sessions__desc"><?= htmlspecialchars(__('settings_tokens_desc'), ENT_QUOTES, 'UTF-8') ?></p>

    <div class="settings-tokens__toolbar">
      <?= ui_button(__('settings_tokens_create'), 'primary', 'sm', [
        'icon' => 'fas fa-plus',
        'attrs' => ['type' => 'button', 'onclick' => "openModal('modal-create-api-token')"],
      ]) ?>
      <span class="settings-tokens__docs">
        <a href="/docs/api" target="_blank" rel="noopener noreferrer"><i class="fas fa-book"></i> Swagger UI</a>
        <a href="/openapi.json" target="_blank" rel="noopener noreferrer"><i class="fas fa-code"></i> OpenAPI</a>
        <a href="/docs/api/tokens"><i class="fas fa-file-alt"></i> <?= htmlspecialchars(__('settings_tokens_docs_link'), ENT_QUOTES, 'UTF-8') ?></a>
      </span>
    </div>

    <?php if (!empty($apiTokens)) { ?>
      <div class="ds-table-wrap">
        <table class="ds-table settings-tokens-table">
          <thead class="ds-table__head">
            <tr>
              <th class="ds-table__th"><?= __('settings_tokens_col_name') ?></th>
              <th class="ds-table__th"><?= __('settings_tokens_col_prefix') ?></th>
              <th class="ds-table__th"><?= __('settings_tokens_col_scopes') ?></th>
              <th class="ds-table__th"><?= __('settings_tokens_col_last_used') ?></th>
              <th class="ds-table__th"><?= __('settings_tokens_col_expires') ?></th>
              <th class="ds-table__th"><?= __('settings_tokens_col_status') ?></th>
              <th class="ds-table__th ds-table__th--actions"><?= __('table_actions') ?></th>
            </tr>
          </thead>
          <tbody class="ds-table__body">
            <?php foreach ($apiTokens as $tokenRow) {
              $tokenScopes = ApiToken::decodeScopes((string)($tokenRow['scopes'] ?? '[]'));
              $lastUsedTs = !empty($tokenRow['last_used_at']) ? strtotime((string)$tokenRow['last_used_at']) : false;
              $expiresTs = !empty($tokenRow['expires_at']) ? strtotime((string)$tokenRow['expires_at']) : false;
              $revokeModalData = json_encode([
                'action' => '/settings/api-tokens/' . (int)$tokenRow['id'] . '/revoke',
                'name' => (string)$tokenRow['name'],
              ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
            ?>
              <tr class="ds-table__row">
                <td class="ds-table__cell settings-token-name"><?= htmlspecialchars((string)$tokenRow['name'], ENT_QUOTES, 'UTF-8') ?></td>
                <td class="ds-table__cell"><code class="settings-token-prefix"><?= htmlspecialchars((string)$tokenRow['token_prefix'], ENT_QUOTES, 'UTF-8') ?></code></td>
                <td class="ds-table__cell">
                  <span class="settings-token-scopes">
                    <?php foreach ($tokenScopes as $scopeKey) {
                      echo ui_badge((string)$scopeKey, 'default');
                    } ?>
                  </span>
                </td>
                <td class="ds-table__cell">
                  <?php if ($lastUsedTs) { ?>
                    <time datetime="<?= htmlspecialchars(date('c', $lastUsedTs), ENT_QUOTES, 'UTF-8') ?>" data-local-date><?= htmlspecialchars(date('Y-m-d H:i', $lastUsedTs), ENT_QUOTES, 'UTF-8') ?></time>
                    <?php if (!empty($tokenRow['last_used_ip'])) { ?>
                      <span class="settings-session-meta"><?= htmlspecialchars((string)$tokenRow['last_used_ip'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php } ?>
                  <?php } else { ?>
                    <span class="settings-session-current"><?= __('settings_tokens_never_used') ?></span>
                  <?php } ?>
                </td>
                <td class="ds-table__cell">
                  <?php if ($expiresTs) { ?>
                    <time datetime="<?= htmlspecialchars(date('c', $expiresTs), ENT_QUOTES, 'UTF-8') ?>" data-local-date><?= htmlspecialchars(date('Y-m-d H:i', $expiresTs), ENT_QUOTES, 'UTF-8') ?></time>
                  <?php } else { ?>-<?php } ?>
                </td>
                <td class="ds-table__cell"><?= ui_badge(__('settings_tokens_status_active'), 'success') ?></td>
                <td class="ds-table__cell ds-table__cell--actions">
                  <span class="settings-session-revoke">
                    <?= ui_button(__('settings_tokens_revoke'), 'danger', 'sm', [
                      'icon' => 'fas fa-ban',
                      'attrs' => [
                        'type' => 'button',
                        'onclick' => "openModal('modal-revoke-api-token', onRevokeTokenModalOpen, " . $revokeModalData . ")",
                      ],
                    ]) ?>
                  </span>
                </td>
              </tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    <?php } else { ?>
      <?= ui_empty_state(__('settings_tokens_empty_title'), [
        'icon' => 'fas fa-key',
        'description' => __('settings_tokens_empty_desc'),
      ]) ?>
    <?php } ?>
  </div>

  <div class="<?= ui_card_classes(['padding' => 'md', 'class' => 'settings-card settings-danger-card']) ?>">
    <?= ui_card_title(__('settings_danger_title'), ['icon' => 'fas fa-exclamation-triangle']) ?>
    <p class="settings-danger__desc"><?= htmlspecialchars(__('settings_danger_desc', ['site' => $platformName]), ENT_QUOTES, 'UTF-8') ?></p>
    <?= ui_button(__('settings_delete_account'), 'danger', 'md', [
      'icon' => 'fas fa-trash-alt',
      'attrs' => ['onclick' => "openModal('modal-delete-account')"],
    ]) ?>
  </div>
</div>

<?= ui_modal('modal-revoke-api-token', [
  'title' => __('settings_tokens_revoke_modal_title'),
  'content' => '<p class="settings-delete-modal__text" id="revoke-api-token-text"></p>',
  'footer' =>
    ui_button(__('settings_tokens_cancel'), 'secondary', 'md', ['attrs' => ['type' => 'button', 'onclick' => "closeModal('modal-revoke-api-token')"]]) .
    ui_button(__('settings_tokens_revoke'), 'danger', 'md', [
      'type' => 'submit',
      'icon' => 'fas fa-ban',
      'attrs' => ['form' => 'revoke-api-token-form'],
      'class' => 'ui-destructive',
    ]),
  'footer_right' => true,
]) ?>

<form id="revoke-api-token-form" method="POST" action="" class="hidden">
  <?= csrf_field() ?>
</form>

<script>
  var revokeApiTokenConfirmTemplate = <?= json_encode(__('settings_tokens_revoke_confirm', ['name' => '{name}']), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  function onRevokeTokenModalOpen(ctx) {
    if (!ctx) return;
    var text = document.getElementById('revoke-api-token-text');
    if (text) text.textContent = revokeApiTokenConfirmTemplate.replace('{name}', function () { return ctx.name || ''; });
    var form = document.getElementById('revoke-api-token-form');
    if (form) form.setAttribute('action', ctx.action || '');
  }
</script>

<?= ui_modal('modal-delete-account', [
  'title' => __('settings_delete_modal_title'),
  'content' =>
    '<p class="settings-delete-modal__text">' . htmlspecialchars(__('settings_delete_modal_body', ['site' => $platformName]), ENT_QUOTES, 'UTF-8') . '</p>' .
    '<p class="settings-delete-modal__warning">' . htmlspecialchars(__('settings_delete_modal_warning'), ENT_QUOTES, 'UTF-8') . '</p>' .
    '<div class="ds-field settings-delete-modal__confirm">' .
      '<label class="ds-field__label" for="delete-account-confirm-input">' . htmlspecialchars(__('settings_delete_modal_type_confirm', ['username' => $username]), ENT_QUOTES, 'UTF-8') . '</label>' .
      '<input id="delete-account-confirm-input" data-confirm-input-field type="text" class="ds-input" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="' . htmlspecialchars(__('settings_profile_username'), ENT_QUOTES, 'UTF-8') . '">' .
    '</div>',
  'footer' =>
    ui_button(__('settings_delete_modal_cancel'), 'secondary', 'md', ['attrs' => ['onclick' => "closeModal('modal-delete-account')"]]) .
    ui_button(__('settings_delete_modal_confirm'), 'danger', 'md', [
      'type' => 'submit',
      'icon' => 'fas fa-trash-alt',
      'disabled' => true,
      'attrs' => [
        'form' => 'delete-account-form',
        'data-confirm-mode' => 'text',
        'data-confirm-text' => $username,
      ],
      'class' => 'ui-destructive',
    ]),
  'footer_right' => true,
]) ?>

<form id="delete-account-form" method="POST" action="/settings/account/delete" class="hidden">
  <?= csrf_field() ?>
</form>

<?php
$tokenModalContent = '<form id="create-api-token-form" method="POST" action="/settings/api-tokens" class="settings-token-form">' .
  csrf_field() .
  ui_input('name', [
    'label' => __('settings_tokens_name'),
    'required' => true,
    'placeholder' => __('settings_tokens_name_placeholder'),
    'hint' => __('settings_tokens_name_hint'),
  ]) .
  '<div class="ds-field settings-token-scopes-field">' .
    '<div class="ds-field__label">' . htmlspecialchars(__('settings_tokens_scopes'), ENT_QUOTES, 'UTF-8') . '</div>' .
    '<div class="settings-token-scopes-presets">' .
      '<button type="button" class="ds-btn ds-btn--secondary ds-btn--sm" data-scope-preset="read">' . htmlspecialchars(__('settings_tokens_preset_read'), ENT_QUOTES, 'UTF-8') . '</button>' .
      '<button type="button" class="ds-btn ds-btn--secondary ds-btn--sm" data-scope-preset="all">' . htmlspecialchars(__('settings_tokens_preset_all'), ENT_QUOTES, 'UTF-8') . '</button>' .
      '<button type="button" class="ds-btn ds-btn--secondary ds-btn--sm" data-scope-preset="none">' . htmlspecialchars(__('settings_tokens_preset_none'), ENT_QUOTES, 'UTF-8') . '</button>' .
    '</div>' .
    '<div class="settings-token-scopes-list">';
foreach ($apiTokenScopes as $scopeKey => $scopeMeta) {
  $tokenModalContent .= '<div class="settings-token-scope" data-scope-group="' . htmlspecialchars($scopeMeta['group'], ENT_QUOTES, 'UTF-8') . '">' .
    ui_checkbox('scopes[]', $scopeMeta['group'] === 'read', [
      'label' => __($scopeMeta['label']),
      'description' => __($scopeMeta['description']),
      'value' => $scopeKey,
    ]) . '</div>';
}
$tokenModalContent .= '</div>' .
    '<div class="ds-hint">' . htmlspecialchars(__('settings_tokens_scopes_hint'), ENT_QUOTES, 'UTF-8') . '</div>' .
  '</div>' .
  ui_input('expires_days', [
    'type' => 'select',
    'label' => __('settings_tokens_expiry'),
    'value' => '90',
    'options' => [
      '90' => __('settings_tokens_expiry_90'),
      '30' => __('settings_tokens_expiry_30'),
    ],
    'hint' => __('settings_tokens_expiry_hint'),
  ]) .
  '<p class="settings-token-form__note"><i class="fas fa-exclamation-triangle"></i> ' . htmlspecialchars(__('settings_tokens_scope_note'), ENT_QUOTES, 'UTF-8') . '</p>' .
'</form>';

echo ui_modal('modal-create-api-token', [
  'title' => __('settings_tokens_create_title'),
  'size' => 'lg',
  'content' => $tokenModalContent,
  'footer' =>
    ui_button(__('settings_tokens_cancel'), 'secondary', 'md', ['attrs' => ['type' => 'button', 'onclick' => "closeModal('modal-create-api-token')"]]) .
    ui_button(__('settings_tokens_create_confirm'), 'primary', 'md', [
      'type' => 'submit',
      'icon' => 'fas fa-key',
      'attrs' => ['form' => 'create-api-token-form'],
    ]),
  'footer_right' => true,
]);
?>
