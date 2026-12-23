<div class="internal-page" id="games-page">
  <?php if (!empty($games)) { ?>
    <div class="mb-6 flex flex-wrap items-center justify-end gap-2 md:gap-2.5">
      <?= ui_button(__('games_add_button'), 'primary', 'md', ['icon' => 'fas fa-plus-circle', 'href' => '/games/new']) ?>
    </div>
  <?php } ?>

  <?php
    // Filters for the games table (always shown)
    $filters = [
      [ 'name' => 'name', 'label' => __('games_filter_name'), 'type' => 'text', 'placeholder' => __('games_filter_placeholder') ]
    ];
    render_table_filters($filters, ['target' => '#games-page', 'loading_target' => '#games-results']);

    echo '<div id="games-results">';

    if (!empty($games)) {
    $tableColumns = [
      [
        "label" => __('games_col_name'),
        "key" => "name",
        "sortable" => true,
        "format_callback" => function ($value, $row) {
          return '<a href="/games/' . $row["game_id"] . '" class="link" data-tippy-content="' . __('games_row_tooltip') . '">' . htmlspecialchars($value) . '</a>';
        }
      ],
      ["label" => __('games_col_scores'), "key" => "_scoresCount", "sortable" => true],
      ["label" => __('games_col_players'), "key" => "_playersCount", "sortable" => true],
    ];

    $tableActions = [
    [
        "label" => __('games_action_manage'),
        "icon" => "fas fa-cog",
        "url" => function ($data) {
          return "/games/{$data['game_id']}";
        },
        "class" => "btn-link"
      ],  
      [
        "label" => __('games_action_leaderboards'),
        "icon" => "fas fa-trophy",
        "url" => function ($data) {
          return "/games/{$data['game_id']}?tab=leaderboards";
        },
        "class" => "btn-link"
      ],
      [
        "label" => __('games_action_delete'),
        "icon" => "fas fa-trash",
        "class" => "btn-link",
        "url" => "javascript:;",
        "onclick" => function ($data) {
          return "openModal('modal-delete-game', onDeleteGameModalOpen, { gameId: {$data['game_id']}, gameName: '" . htmlspecialchars($data['name']) . "' })";
        }
      ]
    ];

    $tableOptions = [
      "pagination" => [
        "current_page" => $_GET['page'] ?? 1,
        "items_per_page" => 25,
        // total_items sarà calcolato automaticamente dalla funzione se non fornito e se si passa l'array completo dei dati
      ],
      "base_url" => "/games?",
      "primary_key" => "game_id"
    ];

    render_table($games, $tableColumns, $tableActions, $tableOptions);

    } else {
      // Se è stato applicato un filtro, mostra messaggio specifico
      $hasFilter = isset($_GET['name']) && trim($_GET['name']) !== '';
      if ($hasFilter) { ?>
        <?= ui_empty_state(__('games_empty_filter_title'), [
          'icon' => 'fas fa-search',
          'description' => __('games_empty_filter_desc'),
          'action' => ui_button(__('games_empty_filter_btn'), 'primary', 'md', ['href' => '/games']),
        ]) ?>
      <?php } else { ?>
        <?= ui_empty_state(__('games_empty_title'), [
          'icon' => 'fas fa-gamepad',
          'description' => __('games_empty_desc'),
          'action' => ui_button(__('games_empty_btn'), 'primary', 'md', ['icon' => 'fas fa-plus-circle', 'href' => '/games/new']),
        ]) ?>
      <?php } }
    echo '</div>';
  ?>
</div>

<?= ui_modal('modal-delete-game', [
  'title' => __('games_modal_delete_title'),
  'content' =>
    '<p>' . __('games_modal_delete_body') . ' <strong><span id="modal-game-name"></span></strong> ?</p>' .
    '<p>' . __('games_modal_delete_warning') . '</p>' .
    '<div class="ds-field ds-confirm-field">' .
      '<label class="ds-field__label" for="delete-game-confirm-input" id="modal-game-confirm-label"></label>' .
      '<input id="delete-game-confirm-input" data-confirm-input-field type="text" class="ds-input" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="' . htmlspecialchars(__('games_filter_name'), ENT_QUOTES, 'UTF-8') . '">' .
    '</div>',
  'footer' =>
    ui_button(__('games_modal_cancel'), 'secondary', 'md', ['attrs' => ['onclick' => "closeModal('modal-delete-game', onDeleteGameModalClose)"]]) .
    ui_button(__('games_modal_confirm_delete'), 'danger', 'md', [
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

<script>
  var csrfToken = '<?= csrf_token() ?>';
  var modalDeleteGameConfirmTemplate = <?= json_encode(__('games_modal_delete_type_confirm'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  const modalDivGameName = document.getElementById('modal-game-name');
  const modalGameConfirmLabel = document.getElementById('modal-game-confirm-label');
  const modalGameConfirmInput = document.getElementById('delete-game-confirm-input');
  const modalDeleteGameConfirmBtn = document.querySelector('#modal-delete-game .ui-destructive');
  let modalSelectedGame;

  function onDeleteGameModalOpen({ gameId, gameName }) {
    modalSelectedGame = gameId;
    modalDivGameName.textContent = gameName;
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
    modalDivGameName.textContent = "";
    if (modalGameConfirmLabel) modalGameConfirmLabel.textContent = "";
    if (modalGameConfirmInput) modalGameConfirmInput.value = "";
    if (modalDeleteGameConfirmBtn) modalDeleteGameConfirmBtn.setAttribute('data-confirm-text', '');
  }

  function deleteGame() {
    fetch("/games/" + encodeURIComponent(modalSelectedGame), {
      method: "POST",
      headers: {"Content-Type": "application/x-www-form-urlencoded"},
      body: "csrf_token=" + encodeURIComponent(csrfToken)
    }).then(function() { location.reload(); });
  }

</script>
