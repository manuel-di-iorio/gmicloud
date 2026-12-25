<?php
$configContent = ($canManageGame ? '
  <div class="mb-5 flex flex-wrap items-center justify-end gap-2 md:gap-2.5">
    ' . ui_button(__('game_tab_delete'), 'danger', 'md', ['icon' => 'fas fa-trash', 'attrs' => ['onclick' => "openModal('modal-delete-game', onDeleteGameModalOpen, { gameId: $gameId, gameName: '" . escapeChars($game['name']) . "' })"]]) . '
  </div>
' : '') . '

  <div class="flex flex-wrap gap-5">
    <div class="min-w-[300px] flex-1">
      <div class="' . ui_card_classes(['padding' => 'md']) . '">
        ' . ui_card_title(__('game_details_title'), ['icon' => 'fas fa-cog']) . '

        ' . ($gameTeam ? '<div class="mb-4 p-3 rounded-sm border border-secondary/20 bg-secondary/5">
          <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-content-muted">' . __('team_selector_label') . '</label>
          <div class="flex items-center justify-between">
            <span class="flex items-center gap-2 font-semibold text-content"><i class="fas fa-users text-secondary"></i>' . htmlspecialchars($gameTeam["name"]) . '</span>
            ' . ($isTeamAdmin ? ui_button(__('team_games_move'), 'secondary', 'sm', ['icon' => 'fas fa-exchange-alt', 'href' => '/games/' . $gameId . '/move']) : '') . '
          </div>
        </div>' : '<div class="mb-4 p-3 rounded-sm border border-default bg-surface-muted">
          <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-content-muted">' . __('team_selector_label') . '</label>
          <div class="flex items-center justify-between">
            <span class="flex items-center gap-2 text-content-muted"><i class="fas fa-user"></i>' . __('team_selector_personal') . '</span>
            ' . ui_button(__('team_games_move'), 'secondary', 'sm', ['icon' => 'fas fa-exchange-alt', 'href' => '/games/' . $gameId . '/move']) . '
          </div>
        </div>') . '

        <label class="mb-2.5 block font-semibold text-content">' . __('game_details_id') . '</label>
        <div class="relative mb-5">
          <input id="input-gameid" class="w-full px-3.5 py-2.5 border border-solid border-default rounded-sm text-[0.95rem] leading-normal bg-surface-solid text-content placeholder:text-content-muted transition-colors duration-200 box-border focus:border-content/40 focus:outline-none disabled:bg-surface-muted disabled:text-content-muted disabled:cursor-not-allowed" value="' . $gameId . '" disabled>
        </div>

        <label class="mb-2.5 mt-4 block font-semibold text-content">' . __('game_details_secret') . '</label>
        <div class="mb-3 text-sm text-content-muted">' . __('game_details_secret_help') . '</div>
        <div class="relative mb-5">
          <input id="input-secret" type="password" class="w-full px-3.5 py-2.5 border border-solid border-default rounded-sm text-[0.95rem] leading-normal bg-surface-solid text-content placeholder:text-content-muted transition-colors duration-200 box-border focus:border-content/40 focus:outline-none disabled:bg-surface-muted disabled:text-content-muted disabled:cursor-not-allowed" value="' . ($canManageGame ? htmlspecialchars($game["client_secret"]) : '') . '" disabled>
          ' . ($canManageGame ? '<i class="fas fa-sync absolute right-16 top-1/2 -translate-y-1/2 cursor-pointer p-2 text-content-muted transition-colors hover:text-content" onclick="openModal(\'modal-regenerate-secret\')" data-tippy-content="' . __('game_details_secret_regenerate_tooltip') . '"></i>
          <i class="fas fa-eye absolute right-4 top-1/2 -translate-y-1/2 cursor-pointer p-2 text-content-muted transition-colors hover:text-content" onclick="toggleSecretVisibility(this)" data-tippy-content="' . __('game_details_secret_toggle_tooltip') . '"></i>' : '') . '
        </div>

        <div class="mt-4 border-0 border-t border-solid border-default pt-4">
          <label class="mb-2.5 block font-semibold text-content">' . __('game_rename_title') . '</label>
          <div class="relative mb-5">
            <input id="input-game-name" name="name" type="text" class="w-full px-3.5 py-2.5 border border-solid border-default rounded-sm text-[0.95rem] leading-normal bg-surface-solid text-content placeholder:text-content-muted transition-colors duration-200 box-border focus:border-content/40 focus:outline-none disabled:bg-surface-muted disabled:text-content-muted disabled:cursor-not-allowed" value="' . htmlspecialchars($game["name"]) . '" required' . (!$canManageGame ? ' disabled' : '') . '>
          </div>

          <label class="mt-3 flex cursor-pointer items-center gap-3">
            <input type="checkbox" id="toggle-player-auth" class="w-4 h-4 rounded border-default text-[var(--ds-color-secondary)] focus:ring-[var(--ds-color-secondary)]" ' . ($game["require_player_auth"] ? 'checked' : '') . (!$canManageGame ? ' disabled' : '') . '>
            <div>
              <span class="text-sm font-semibold text-[var(--ds-color-content)]">' . __('game_require_player_auth') . '</span>
              <p class="text-xs text-[var(--ds-color-content-muted)] mt-0.5">' . __('game_require_player_auth_desc') . '</p>
            </div>
          </label>
          <div class="mt-3 flex items-center gap-2">
            ' . ($canManageGame ? ui_button(__('game_save'), 'primary', 'sm', ['icon' => 'fas fa-save', 'attrs' => ['id' => 'btn-save-player-auth']]) : '') . '
            <span id="spinner-player-auth" class="hidden">' . ui_spinner('sm') . '</span>
          </div>
        </div>
      </div>
    </div>
  </div>

';


$activeTab = $_GET["tab"] ?? "config";

$tabContent = '';
if (in_array($activeTab, ['analytics', 'players', 'leaderboards', 'storage'])) {
  ob_start();
  require "pages/game/game-tab-render.php";
  $tabContent = ob_get_clean();
}

echo ui_tabs([
  ["id" => "config", "label" => __('game_tab_config'), "icon" => "fas fa-cog", "content" => $configContent, "href" => "/games/$gameId?tab=config"],
  ["id" => "players", "label" => __('game_tab_players'), "icon" => "fas fa-users", "content" => $activeTab === 'players' ? $tabContent : ui_skeleton('chart', 2), "url" => $activeTab !== 'players' ? "/games/$gameId/players?ajax=1" : null, "href" => "/games/$gameId?tab=players"],
  ["id" => "leaderboards", "label" => __('game_tab_leaderboards_tab'), "icon" => "fas fa-trophy", "content" => $activeTab === 'leaderboards' ? $tabContent : ui_skeleton('chart', 2), "url" => $activeTab !== 'leaderboards' ? "/games/$gameId?tab=leaderboards&ajax=1" : null, "href" => "/games/$gameId?tab=leaderboards"],
  ["id" => "storage", "label" => __('game_tab_storage'), "icon" => "fas fa-database", "badge" => ui_badge(__('label_new'), 'primary'), "content" => $activeTab === 'storage' ? $tabContent : ui_skeleton('chart', 2), "url" => $activeTab !== 'storage' ? "/games/$gameId?tab=storage&ajax=1" : null, "href" => "/games/$gameId?tab=storage"],
  ["id" => "analytics", "label" => __('game_tab_analytics'), "icon" => "fas fa-chart-pie", "content" => $activeTab === 'analytics' ? $tabContent : ui_skeleton('chart', 2), "url" => $activeTab !== 'analytics' ? "/games/$gameId?tab=analytics&ajax=1" : null, "href" => "/games/$gameId?tab=analytics"],
], ["active" => $activeTab]);
?>

<?php if ($canManageGame) { ?>
<?= ui_modal('modal-regenerate-secret', [
  'title' => __('game_modal_secret_title'),
  'content' => '<p>' . __('game_modal_secret_body') . '</p>
    <div class="mt-4 rounded-sm border-0 border-l-4 border-solid border-amber-500 bg-amber-500/10 p-4 text-amber-800">
      <p><i class="fas fa-exclamation-triangle mr-2"></i><strong>' . __('game_modal_secret_warning_label') . '</strong> ' . __('game_modal_secret_warning') . '</p>
      <p>' . __('game_modal_secret_irreversible') . '</p>
    </div>',
  'footer' =>
    ui_button(__('game_modal_secret_cancel'), 'secondary', 'md', ['attrs' => ['onclick' => "closeModal('modal-regenerate-secret')"]]) .
    ui_button(__('game_modal_secret_confirm'), 'danger', 'md', ['icon' => 'fas fa-sync', 'attrs' => ['onclick' => 'regenerateSecret()'], 'class' => 'ui-destructive']),
  'footer_right' => true,
]) ?>

<?= ui_modal('modal-delete-game', [
  'title' => __('game_modal_delete_title'),
  'content' =>
    '<p>' . __('game_modal_delete_body') . ' <strong><span id="modal-game-name"></span></strong> ?</p>' .
    '<p>' . __('game_modal_delete_irreversible') . '</p>' .
    '<div class="ds-field ds-confirm-field">' .
      '<label class="ds-field__label" for="delete-game-confirm-input" id="modal-game-confirm-label"></label>' .
      '<input id="delete-game-confirm-input" data-confirm-input-field type="text" class="ds-input" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="' . htmlspecialchars(__('games_filter_name'), ENT_QUOTES, 'UTF-8') . '">' .
    '</div>',
  'footer' =>
    ui_button(__('game_modal_delete_cancel'), 'secondary', 'md', ['attrs' => ['onclick' => "closeModal('modal-delete-game', onDeleteGameModalClose)"]]) .
    ui_button(__('game_modal_delete_confirm'), 'danger', 'md', [
      'icon' => 'fas fa-trash',
      'disabled' => true,
      'attrs' => [
        'onclick' => 'deleteGame()',
        'data-confirm-mode' => 'text',
        'data-confirm-text' => '',
      ],
      'class' => 'ui-destructive',
    ]),
  'footer_right' => true,
]) ?>
<?php } ?>

<script>
var csrfToken = '<?= csrf_token() ?>';
var modalDeleteGameConfirmTemplate = <?= json_encode(__('game_modal_delete_type_confirm'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const modalGameDiv = document.getElementById('modal-game-name');
const modalGameConfirmLabel = document.getElementById('modal-game-confirm-label');
const modalGameConfirmInput = document.getElementById('delete-game-confirm-input');
const modalDeleteGameConfirmBtn = document.querySelector('#modal-delete-game .ui-destructive');
let modalSelectedGameId;

function onDeleteGameModalOpen({ gameId, gameName }) {
  modalSelectedGameId = gameId;
  modalGameDiv.textContent = gameName;
  if (modalGameConfirmLabel) {
    modalGameConfirmLabel.textContent = modalDeleteGameConfirmTemplate.replace('{game}', gameName);
  }
  if (modalGameConfirmInput) {
    modalGameConfirmInput.value = '';
  }
  if (modalDeleteGameConfirmBtn) {
    modalDeleteGameConfirmBtn.setAttribute('data-confirm-text', gameName);
    modalDeleteGameConfirmBtn.disabled = true;
    var host = modalDeleteGameConfirmBtn.closest('ds-button');
    if (host) host.setAttribute('disabled', '');
  }
}

function onDeleteGameModalClose() {
  modalGameDiv.textContent = "";
  if (modalGameConfirmLabel) modalGameConfirmLabel.textContent = "";
  if (modalGameConfirmInput) modalGameConfirmInput.value = "";
  if (modalDeleteGameConfirmBtn) modalDeleteGameConfirmBtn.setAttribute('data-confirm-text', '');
}

function deleteGame() {
  fetch("/games/" + encodeURIComponent(modalSelectedGameId), {
    method: "POST",
    headers: {"Content-Type": "application/x-www-form-urlencoded"},
    body: "csrf_token=" + encodeURIComponent(csrfToken)
  }).then(function() { location.href = "/games"; });
}

function saveRequirePlayerAuth() {
  var btn = document.getElementById("btn-save-player-auth");
  var spinner = document.getElementById("spinner-player-auth");
  var checkbox = document.getElementById("toggle-player-auth");
  var nameInput = document.getElementById("input-game-name");
  var enabled = checkbox.checked ? "1" : "0";

  var body = "id=" + encodeURIComponent(<?= $gameId ?>) + "&enabled=" + enabled + "&name=" + encodeURIComponent(nameInput.value) + "&csrf_token=" + encodeURIComponent(csrfToken);

  fetchWithSpinner({
    button: btn,
    spinner: spinner,
    fetch: {
      url: "/api/internal/games/<?= $gameId ?>/player-auth",
      options: {
        method: "POST",
        headers: {"Content-Type": "application/x-www-form-urlencoded"},
        body: body
      }
    },
    onSuccess: function(data) {
      if (data.status === 200) {
        uiToastSuccess(<?= json_encode(__("toast_settings_saved")) ?>);
      } else {
        uiToastError(<?= json_encode(__("toast_error_update")) ?>);
      }
    },
    onError: function() {
      uiToastError(<?= json_encode(__("toast_network_error")) ?>);
    }
  });
}

document.addEventListener("click", function(e) {
  // The button content (icon/label) is a child of #btn-save-player-auth,
  // so check the whole ancestor chain instead of only the exact target.
  var saveBtn = e.target && e.target.closest ? e.target.closest("#btn-save-player-auth") : null;
  if (saveBtn) {
    saveRequirePlayerAuth();
  }
});
</script>

<?php require_once("game.view.script.php"); ?>
