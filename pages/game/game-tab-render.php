<?php
/**
 * Expects $activeTab, $gameId, $game, and tab-specific data variables.
 */

$canManageGame = $canManageGame ?? false;

switch ($activeTab) {
  case 'players':
    require_once("models/Player.php");
    require_once("models/Ban.php");
    require_once("includes/table.php");
    require_once("includes/table-filters.php");

    $playerSearch = isset($_GET['player']) ? trim($_GET['player']) : null;
    $showBanned = isset($_GET['banned']) && $_GET['banned'] === '1';

    $players = Player::listByGameWithBanStatus($gameId, $playerSearch, $showBanned);
    $playersData = [];
    while ($row = $players->fetch_assoc()) {
      $playersData[] = $row;
    }

    $baseUrl = "/games/$gameId/players";

    echo '<div class="internal-page">';

    $playerFilters = [
      ['name' => 'player', 'label' => __('bans_filter_player'), 'type' => 'text', 'placeholder' => __('bans_filter_player_placeholder')],
      ['name' => 'banned', 'label' => __('game_players_filter_banned'), 'type' => 'select', 'options' => ['0' => __('game_players_filter_banned_no'), '1' => __('game_players_filter_banned_yes')]],
    ];
    render_table_filters($playerFilters, [
      'action' => "/games/$gameId?tab=players",
      'reset_preserve' => ['id', 'tab', 'sort', 'dir'],
      'target' => '#panel-players',
      'mode' => 'content',
      'loading_target' => '#players-results',
      'ajax_params' => ['ajax' => '1'],
    ]);

    echo '<div id="players-results">';

    if (!empty($playersData)) {
      $tableColumns = [
        [
          "label" => __('bans_col_player'),
          "key" => "username",
        ],
        [
          "label" => __('game_players_col_login'),
          "key" => "user_id",
          "format_callback" => function ($value) {
            if ($value) {
              return '<span class="ds-badge ds-badge--accent"><i class="fab fa-discord"></i> Discord</span>';
            }
            return '<span class="ds-badge ds-badge--neutral"><i class="fas fa-user"></i> Guest</span>';
          }
        ],
        [
          "label" => __('game_players_col_banned'),
          "key" => "is_banned",
          "format_callback" => function ($value) {
            return $value ? '<span class="ds-badge ds-badge--danger"><i class="fas fa-ban"></i> ' . __('game_players_badge_banned') . '</span>' : '<span class="ds-badge ds-badge--success"><i class="fas fa-check-circle"></i> ' . __('game_players_badge_active') . '</span>';
          }
        ],
      ];

      $tableActions = $canManageGame ? [
        [
          "label" => __('game_players_action_ban'),
          "icon" => "fas fa-user-times",
          "class" => "btn-link",
          "url" => "javascript:;",
          "onclick" => function ($data) {
            $action = $data['is_banned'] ? 'unban' : 'ban';
            $name = addslashes($data['username']);
            return "playerAction({id:{$data['player_id']},name:'{$name}',action:'{$action}'})";
          }
        ]
      ] : [];

      $tableOptions = [
        "primary_key" => "player_id",
        "base_url" => $baseUrl,
        "default_sort_column" => "username",
        "default_sort_direction" => "asc",
      ];

      render_table($playersData, $tableColumns, $tableActions, $tableOptions);
    } else {
      $hasFilter = ($playerSearch && $playerSearch !== '') || $showBanned;
      if ($hasFilter) { ?>
        <?= ui_empty_state(__('game_players_empty_filter_title'), [
          'icon' => 'fas fa-search',
          'description' => __('game_players_empty_filter_desc'),
          'action' => ui_button(__('game_players_empty_filter_btn'), 'primary', 'md', ['attrs' => ['onclick' => "window.location.href='/games/$gameId/players'"]]),
        ]) ?>
      <?php } else { ?>
        <?= ui_empty_state(__('game_players_empty_title'), [
          'icon' => 'fas fa-users',
          'description' => __('game_players_empty_desc'),
        ]) ?>
      <?php }
    }

    echo '</div>';
    echo '</div>';

    echo ui_modal('modal-player-action', [
      'title' => __('game_players_modal_ban_title'),
      'content' => '<p id="modal-player-action-body"></p>',
      'footer' =>
        ui_button(__('game_players_modal_cancel'), 'secondary', 'md', ['attrs' => ['onclick' => "closeModal('modal-player-action')"]]) .
        ui_button(__('game_players_modal_ban_confirm'), 'danger', 'md', ['icon' => 'fas fa-user-times', 'attrs' => ['id' => 'btn-player-action-confirm', 'onclick' => 'performPlayerAction()'], 'class' => 'ui-destructive']),
      'footer_right' => true,
    ]);

    echo '<script>
var csrfToken = \'' . csrf_token() . '\';
var currentPlayerAction = {};

function playerAction(data) {
  currentPlayerAction = data;
  var isBan = data.action === "ban";
  var titleEl = document.querySelector("#modal-player-action .ui-modal-title, #modal-player-action h3");
  var bodyEl = document.getElementById("modal-player-action-body");
  var btnEl = document.getElementById("btn-player-action-confirm");

  if (titleEl) titleEl.textContent = isBan ? ' . json_encode(__('game_players_modal_ban_title')) . ' : ' . json_encode(__('game_players_modal_unban_title')) . ';
  if (bodyEl) bodyEl.innerHTML = isBan
    ? ' . json_encode(__('game_players_modal_ban_body')) . ' + " <strong>" + data.name + "</strong> ?<br><br>" + ' . json_encode(__('game_players_modal_ban_warning')) . '
    : ' . json_encode(__('game_players_modal_unban_body')) . ' + " <strong>" + data.name + "</strong> ?";
  if (btnEl) {
    btnEl.innerHTML = isBan
      ? "<i class=\\"fas fa-user-times\\"></i> " + ' . json_encode(__('game_players_modal_ban_confirm')) . '
      : "<i class=\\"fas fa-user-check\\"></i> " + ' . json_encode(__('game_players_modal_unban_confirm')) . ';
  }
  openModal("modal-player-action");
}

function performPlayerAction() {
  var url = currentPlayerAction.action === "ban" ? "/games/<?= $gameId ?>/bans" : "/games/<?= $gameId ?>/bans/remove";
  var body = "player_id=" + encodeURIComponent(currentPlayerAction.id)
    + "&game_id=' . $gameId . '"
    + "&csrf_token=" + encodeURIComponent(csrfToken);
  fetch(url, {
    method: "POST",
    headers: {"Content-Type": "application/x-www-form-urlencoded"},
    body: body
  }).then(function() {
    closeModal("modal-player-action");
    location.reload();
  });
}
</script>';
    break;

  case 'leaderboards':
    require_once("models/Leaderboard.php");
    require_once("includes/table.php");
    require_once("includes/table-filters.php");

    $lbNameFilter = isset($_GET['name']) ? trim($_GET['name']) : null;
    $leaderboards = Leaderboard::listByGame($gameId, ['name' => $lbNameFilter]);

    echo '<div class="internal-page">';
    echo '<div class="mb-6 flex flex-wrap items-center justify-end gap-2 md:gap-2.5">';
    if ($canManageGame) {
      echo ui_button(__('leaderboards_create_btn'), 'primary', 'md', ['icon' => 'fas fa-plus-circle', 'href' => '/games/' . $gameId . '/leaderboards/new']);
    }
    echo '</div>';

    $lbFilters = [
      ['name' => 'name', 'label' => __('leaderboards_filter_name'), 'type' => 'text', 'placeholder' => __('leaderboards_filter_placeholder')],
    ];
    $lbBaseUrl = "/games/$gameId?tab=leaderboards";
    render_table_filters($lbFilters, [
      'action' => "/games/$gameId?tab=leaderboards",
      'reset_preserve' => ['id', 'tab', 'sort', 'dir'],
      'target' => '#panel-leaderboards',
      'mode' => 'content',
      'loading_target' => '#leaderboards-results',
      'ajax_params' => ['ajax' => '1'],
    ]);

    echo '<div id="leaderboards-results">';

    if (!empty($leaderboards)) {
      foreach ($leaderboards as &$row) {
        $row["_created_at_pretty"] = date("H:i:s - d/m/Y", strtotime($row["created_at"]));
      }
      unset($row);

      $tableColumns = [
        [
          "label" => __('leaderboards_col_id'),
          "key" => "leaderboard_id",
          "sortable" => true,
          "format_callback" => function ($value, $row) use ($gameId) {
            return '<a href="/games/' . $gameId . '/leaderboards/' . $row['leaderboard_id'] . '/scores" class="link" data-tippy-content="' . __('leaderboards_row_tooltip') . '">' . htmlspecialchars($value) . '</a>';
          }
        ],
        [
          "label" => __('leaderboards_col_name'),
          "key" => "name",
          "sortable" => true,
          "format_callback" => function ($value, $row) {
            $icon = !empty($row['is_private']) ? ' <i class="fas fa-lock text-gray" title="' . __('leaderboards_col_private') . '"></i>' : '';
            return htmlspecialchars($value) . $icon;
          }
        ],
        [
          "label" => __('leaderboards_col_description'),
          "key" => "description",
          "sortable" => false,
          "format_callback" => function ($value) {
            return htmlspecialchars($value ?? __('leaderboards_col_description_na'));
          }
        ],
        [
          "label" => __('leaderboards_col_scores'),
          "key" => "score_count",
          "sortable" => true
        ],
        [
          "label" => __('leaderboards_col_created'),
          "key" => "created_at",
          "sortable" => true,
          "format_callback" => function ($value, $row) {
            return $row["_created_at_pretty"] ?? $value;
          }
        ]
      ];

      $tableActions = [
        [
          "label" => __('leaderboards_action_view'),
          "icon" => "fas fa-list-ol",
          "url" => function ($row) use ($gameId) {
            return "/games/" . $gameId . "/leaderboards/" . $row['leaderboard_id'] . "/scores";
          },
          "class" => "btn-link"
        ],
        [
          "label" => __('leaderboards_action_edit'),
          "icon" => "fas fa-edit",
          "url" => function ($row) use ($gameId) {
            return "/games/" . $gameId . "/leaderboards/" . $row['leaderboard_id'] . "/edit";
          },
          "class" => "btn-link"
        ]
      ];

      if ($canManageGame) {
      $tableActions[] = [
        "label" => __('leaderboards_action_delete'),
        "icon" => "fas fa-trash",
        "url" => "javascript:;",
        "class" => "btn-link",
        "onclick" => function ($row) use ($gameId) {
          $leaderboard_id = $row['leaderboard_id'] ?? 'null';
          $leaderboard_name = escapeChars($row['name'] ?? '');
          return "openModal('modal-delete-leaderboard', onDeleteLeaderboardModalOpen, { leaderboardId: " . $leaderboard_id . ", leaderboardName: '" . $leaderboard_name . "', gameId: " . $gameId . " })";
        }
      ];
      }

      $tableOptions = [
        "table_id" => "leaderboardsTable",
        "primary_key" => "leaderboard_id",
        "base_url" => $lbBaseUrl,
        "default_sort_column" => "name",
        "default_sort_direction" => "asc",
      ];

      render_table($leaderboards, $tableColumns, $tableActions, $tableOptions);
    } else {
      $hasFilter = ($lbNameFilter && $lbNameFilter !== '');
      if ($hasFilter) { ?>
        <?= ui_empty_state(__('leaderboards_empty_filter_title'), [
          'icon' => 'fas fa-search',
          'description' => __('leaderboards_empty_filter_desc'),
          'action' => ui_button(__('leaderboards_empty_filter_btn'), 'primary', 'md', ['attrs' => ['onclick' => "window.location.href='/games/$gameId?tab=leaderboards'"]]),
        ]) ?>
      <?php } else { ?>
        <?= ui_empty_state(__('leaderboards_empty_title'), [
          'icon' => 'fas fa-trophy',
          'description' => __('leaderboards_empty_desc'),
          'action' => $canManageGame ? ui_button(__('leaderboards_empty_btn'), 'primary', 'md', ['icon' => 'fas fa-plus-circle', 'href' => '/games/' . $gameId . '/leaderboards/new']) : null,
        ]) ?>
      <?php }
    }
    echo '</div>';
    echo '</div>';

    echo ui_modal('modal-delete-leaderboard', [
      'title' => __('leaderboards_modal_delete_title'),
      'content' => '<p>' . __('leaderboards_modal_delete_body') . ' <strong id="modal-delete-leaderboard__name"></strong>?</p><p>' . __('leaderboards_modal_delete_warning') . '</p>',
      'footer' =>
        ui_button(__('leaderboards_modal_delete_cancel'), 'secondary', 'md', ['attrs' => ['onclick' => "closeModal('modal-delete-leaderboard')"]]) .
        ui_button(__('leaderboards_modal_delete_confirm'), 'danger', 'md', ['icon' => 'fas fa-trash', 'attrs' => ['onclick' => 'deleteLeaderboard()'], 'class' => 'ui-destructive']),
      'footer_right' => true,
    ]);

    echo '<script>
var csrfToken = \'' . csrf_token() . '\';
let deleteLeaderboardData = {};

function onDeleteLeaderboardModalOpen(params) {
  document.getElementById("modal-delete-leaderboard__name").textContent = params.leaderboardName;
  deleteLeaderboardData = { leaderboard_id: params.leaderboardId, game_id: params.gameId };
}

function deleteLeaderboard() {
  if (deleteLeaderboardData.leaderboard_id) {
    var body = "leaderboard_id=" + encodeURIComponent(deleteLeaderboardData.leaderboard_id)
      + "&game_id=" + encodeURIComponent(deleteLeaderboardData.game_id)
      + "&csrf_token=" + encodeURIComponent(csrfToken);
    fetch("/games/<?= $gameId ?>/leaderboards/" + encodeURIComponent(deleteLeaderboardData.leaderboard_id) + "/delete", {
      method: "POST",
      headers: {"Content-Type": "application/x-www-form-urlencoded"},
      body: body
    }).then(function() { location.reload(); });
  }
}
</script>';
    break;

  case 'storage':
    require_once("lib/storage.php");
    require_once("models/GameStorage.php");
    require_once("models/PlayerStorage.php");

    $gameStorageItems = GameStorage::listByGame($gameId);
    $playerStorageSummary = PlayerStorage::listPlayersSummaryByGame($gameId);
    $playerStoragePerPage = 30;
    $playerStorageTotalEntries = PlayerStorage::countByGame($gameId);
    $playerStorageTotalPages = max(1, (int)ceil($playerStorageTotalEntries / $playerStoragePerPage));
    $playerStoragePage = isset($_GET['page']) ? max(0, (int)$_GET['page']) : 0;
    if ($playerStoragePage >= $playerStorageTotalPages) {
      $playerStoragePage = $playerStorageTotalPages - 1;
    }
    $playerStorageRecent = PlayerStorage::listRecentByGame($gameId, $playerStoragePerPage, $playerStoragePage * $playerStoragePerPage);
    $playerStorageTotalKeys = 0;
    $playerStorageTotalBytes = 0;
    foreach ($playerStorageSummary as $summaryRow) {
      $playerStorageTotalKeys += (int)$summaryRow['key_count'];
      $playerStorageTotalBytes += (int)$summaryRow['total_size'];
    }

    $storageSavedKey = isset($_GET['storage_saved']) && is_string($_GET['storage_saved']) ? $_GET['storage_saved'] : '';
    $storageErrorKey = isset($_GET['storage_error']) && is_string($_GET['storage_error']) ? $_GET['storage_error'] : '';
    $storageSavedMessages = [
      'key' => __('game_storage_saved'),
      'deleted' => __('game_storage_deleted'),
      'player_deleted' => __('game_player_storage_deleted'),
    ];
    $storageErrorMessages = [
      'invalid_key' => __('game_storage_error_invalid_key'),
      'invalid_value' => __('game_storage_error_invalid_value'),
      'value_too_large' => __('game_storage_error_value_too_large'),
      'limit_reached' => __('game_storage_error_limit_reached'),
      'not_found' => __('game_storage_error_not_found'),
      'generic' => __('game_storage_error_generic'),
    ];

    echo '<div class="internal-page">';
    $storageToastJs = '';
    if (isset($storageSavedMessages[$storageSavedKey])) {
      $storageToastJs .= 'uiToastSuccess(' . json_encode($storageSavedMessages[$storageSavedKey], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ');';
    }
    if (isset($storageErrorMessages[$storageErrorKey])) {
      $storageToastJs .= 'uiToastError(' . json_encode($storageErrorMessages[$storageErrorKey], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ');';
    }
    if ($storageToastJs !== '') {
      echo '<script>(function(){function show(){' . $storageToastJs . '}if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",show);}else{show();}})();</script>';
    }

    // --- Player Storage card (read-only overview + delete) ---
    echo '<div class="' . ui_card_classes(['padding' => 'md']) . ' mb-5">';
    echo ui_card_title(__('game_player_storage_title'), ['icon' => 'fas fa-database', 'badge' => ui_badge(__('label_new'), 'primary')]);
    echo '<p class="mb-4">' . htmlspecialchars(__('game_player_storage_desc'), ENT_QUOTES, 'UTF-8') . '</p>';
    echo '<div class="mb-5 flex flex-wrap items-center gap-2">';
    echo ui_stat_card(number_format(count($playerStorageSummary)), __('game_player_storage_stat_players'), ['icon' => 'fas fa-users']);
    echo ui_stat_card(number_format($playerStorageTotalKeys), __('game_player_storage_stat_keys'), ['icon' => 'fas fa-key', 'variant' => 'info']);
    echo ui_stat_card(number_format($playerStorageTotalBytes), __('game_player_storage_stat_bytes'), ['icon' => 'fas fa-hdd', 'variant' => 'purple']);
    echo '</div>';

    if (!empty($playerStorageRecent)) {
      echo '<div class="ds-table-wrap"><table class="ds-table"><thead class="ds-table__head"><tr>';
      echo '<th class="ds-table__th">' . __('game_player_storage_col_player') . '</th>';
      echo '<th class="ds-table__th">' . __('game_player_storage_col_key') . '</th>';
      echo '<th class="ds-table__th">' . __('game_storage_col_value') . '</th>';
      echo '<th class="ds-table__th">' . __('game_player_storage_col_size') . '</th>';
      echo '<th class="ds-table__th">' . __('game_storage_col_updated') . '</th>';
      if ($canManageGame) {
        echo '<th class="ds-table__th ds-table__th--actions">' . __('table_actions') . '</th>';
      }
      echo '</tr></thead><tbody class="ds-table__body">';
      foreach ($playerStorageRecent as $pRow) {
        $pretty = storage_value_pretty($pRow['value']);
        $preview = function_exists('mb_strimwidth') ? mb_strimwidth($pretty, 0, 100, '…') : (strlen($pretty) > 100 ? substr($pretty, 0, 100) . '…' : $pretty);
        $playerLabel = (string)$pRow['player_name'] !== '' ? (string)$pRow['player_name'] : ('#' . (int)$pRow['player_id']);
        $updatedTs = !empty($pRow['updated_at']) ? strtotime((string)$pRow['updated_at']) : false;
        $updatedLabel = $updatedTs ? date('Y-m-d H:i', $updatedTs) : '-';
        $updatedIso = $updatedTs ? date('c', $updatedTs) : '';
        echo '<tr class="ds-table__row">';
        echo '<td class="ds-table__cell">' . htmlspecialchars($playerLabel, ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td class="ds-table__cell"><code>' . htmlspecialchars((string)$pRow['storage_key'], ENT_QUOTES, 'UTF-8') . '</code></td>';
        echo '<td class="ds-table__cell"><details><summary><code class="break-all">' . htmlspecialchars($preview, ENT_QUOTES, 'UTF-8') . '</code></summary><pre class="break-all">' . htmlspecialchars($pretty, ENT_QUOTES, 'UTF-8') . '</pre></details></td>';
        echo '<td class="ds-table__cell">' . (int)$pRow['value_size'] . '</td>';
        echo '<td class="ds-table__cell">' . ($updatedTs ? '<time datetime="' . htmlspecialchars($updatedIso, ENT_QUOTES, 'UTF-8') . '" data-local-date>' . htmlspecialchars($updatedLabel, ENT_QUOTES, 'UTF-8') . '</time>' : '-') . '</td>';
        if ($canManageGame) {
          echo '<td class="ds-table__cell ds-table__cell--actions"><button type="button" class="ds-btn ds-btn--danger ds-btn--sm" data-player-storage-delete data-player-id="' . (int)$pRow['player_id'] . '" data-player-label="' . htmlspecialchars($playerLabel, ENT_QUOTES, 'UTF-8') . '" data-key="' . htmlspecialchars((string)$pRow['storage_key'], ENT_QUOTES, 'UTF-8') . '"><i class="fas fa-trash"></i> ' . htmlspecialchars(__('game_storage_delete_btn'), ENT_QUOTES, 'UTF-8') . '</button></td>';
        }
        echo '</tr>';
      }
      echo '</tbody></table></div>';
      if ($playerStorageTotalPages > 1) {
        echo ui_paginator($playerStoragePage, $playerStorageTotalPages, [
          'url' => '/games/' . $gameId . '?tab=storage&page={page}',
          'prevLabel' => htmlspecialchars(__('table_prev'), ENT_QUOTES, 'UTF-8'),
          'nextLabel' => htmlspecialchars(__('table_next'), ENT_QUOTES, 'UTF-8'),
        ]);
      }
    } else {
      echo ui_empty_state(__('game_player_storage_empty_title'), [
        'icon' => 'fas fa-database',
        'description' => __('game_player_storage_empty_desc'),
      ]);
    }
    echo '</div>';

    // --- Game Storage card (global keys) ---
    echo '<div class="' . ui_card_classes(['padding' => 'md']) . '">';
    echo ui_card_title(__('game_storage_title'), ['icon' => 'fas fa-sliders-h', 'badge' => ui_badge(__('label_new'), 'primary')]);
    echo '<p class="mb-4">' . htmlspecialchars(__('game_storage_desc'), ENT_QUOTES, 'UTF-8') . '</p>';
    if ($canManageGame) {
      echo '<div class="mb-4 flex flex-wrap items-center justify-end gap-2">';
      echo ui_button(__('game_storage_add_btn'), 'primary', 'md', ['icon' => 'fas fa-plus-circle', 'attrs' => ['onclick' => "openModal('modal-add-game-storage', resetAddGameStorageForm)"]]);
      echo '</div>';
    }

    if (!empty($gameStorageItems)) {
      echo '<div class="ds-table-wrap"><table class="ds-table"><thead class="ds-table__head"><tr>';
      echo '<th class="ds-table__th">' . __('game_storage_col_key') . '</th>';
      echo '<th class="ds-table__th">' . __('game_storage_col_value') . '</th>';
      echo '<th class="ds-table__th">' . __('game_storage_col_access') . '</th>';
      echo '<th class="ds-table__th">' . __('game_storage_col_version') . '</th>';
      echo '<th class="ds-table__th">' . __('game_storage_col_updated') . '</th>';
      if ($canManageGame) {
        echo '<th class="ds-table__th ds-table__th--actions">' . __('table_actions') . '</th>';
      }
      echo '</tr></thead><tbody class="ds-table__body">';
      foreach ($gameStorageItems as $item) {
        $decoded = storage_value_decode((string)$item['storage_value']);
        $pretty = storage_value_pretty($decoded);
        $preview = function_exists('mb_strimwidth') ? mb_strimwidth($pretty, 0, 140, '…') : (strlen($pretty) > 140 ? substr($pretty, 0, 140) . '…' : $pretty);
        $updatedTs = !empty($item['updated_at']) ? strtotime((string)$item['updated_at']) : false;
        $updatedLabel = $updatedTs ? date('Y-m-d H:i', $updatedTs) : '-';
        $updatedIso = $updatedTs ? date('c', $updatedTs) : '';
        echo '<tr class="ds-table__row">';
        echo '<td class="ds-table__cell"><code>' . htmlspecialchars((string)$item['storage_key'], ENT_QUOTES, 'UTF-8') . '</code></td>';
        echo '<td class="ds-table__cell"><code class="break-all" title="' . htmlspecialchars($pretty, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($preview, ENT_QUOTES, 'UTF-8') . '</code></td>';
        echo '<td class="ds-table__cell">' . ($item['is_public'] ? ui_badge(__('game_storage_badge_public'), 'success') : ui_badge(__('game_storage_badge_private'), 'default')) . '</td>';
        echo '<td class="ds-table__cell">' . (int)$item['version'] . '</td>';
        echo '<td class="ds-table__cell">' . ($updatedTs ? '<time datetime="' . htmlspecialchars($updatedIso, ENT_QUOTES, 'UTF-8') . '" data-local-date>' . htmlspecialchars($updatedLabel, ENT_QUOTES, 'UTF-8') . '</time>' : '-') . '</td>';
        if ($canManageGame) {
          echo '<td class="ds-table__cell ds-table__cell--actions"><div class="flex flex-wrap items-center gap-2">';
          echo '<button type="button" class="ds-btn ds-btn--secondary ds-btn--sm" data-storage-edit data-key="' . htmlspecialchars((string)$item['storage_key'], ENT_QUOTES, 'UTF-8') . '" data-value="' . htmlspecialchars($pretty, ENT_QUOTES, 'UTF-8') . '" data-public="' . ($item['is_public'] ? '1' : '0') . '"><i class="fas fa-edit"></i> ' . htmlspecialchars(__('game_storage_edit_btn'), ENT_QUOTES, 'UTF-8') . '</button>';
          echo '<button type="button" class="ds-btn ds-btn--danger ds-btn--sm" data-storage-delete data-key="' . htmlspecialchars((string)$item['storage_key'], ENT_QUOTES, 'UTF-8') . '"><i class="fas fa-trash"></i> ' . htmlspecialchars(__('game_storage_delete_btn'), ENT_QUOTES, 'UTF-8') . '</button>';
          echo '</div></td>';
        }
        echo '</tr>';
      }
      echo '</tbody></table></div>';
    } else {
      echo ui_empty_state(__('game_storage_empty_title'), [
        'icon' => 'fas fa-sliders-h',
        'description' => __('game_storage_empty_desc'),
      ]);
    }
    echo '</div>';

    echo '</div>';

    if ($canManageGame) {
      echo ui_modal('modal-add-game-storage', [
        'title' => __('game_storage_add_title'),
        'content' =>
          '<form id="form-add-game-storage" class="mb-0" method="POST" action="/games/' . $gameId . '/storage">' .
          csrf_field() .
          '<div class="mb-4">' . ui_input('key', [
            'label' => __('game_storage_key_label'),
            'required' => true,
            'placeholder' => __('game_storage_key_placeholder'),
            'hint' => __('game_storage_key_hint'),
            'id' => 'add-game-storage-key',
          ]) . '</div>' .
          '<div class="mb-4">' . ui_input('value', [
            'type' => 'textarea',
            'label' => __('game_storage_value_label'),
            'required' => true,
            'placeholder' => __('game_storage_value_placeholder'),
            'hint' => __('game_storage_value_hint'),
            'id' => 'add-game-storage-value',
            'value' => '{}',
          ]) . '</div>' .
          '<div class="mb-4">' . ui_checkbox('is_public', true, [
            'label' => __('game_storage_public_label'),
            'description' => __('game_storage_public_desc'),
            'value' => '1',
          ]) . '</div>' .
          '<div class="flex justify-end gap-2 pt-4">' .
            ui_button(__('game_storage_modal_cancel'), 'secondary', 'md', ['attrs' => ['onclick' => "closeModal('modal-add-game-storage')"]]) .
            ui_button(__('game_storage_save_btn'), 'primary', 'md', ['type' => 'submit', 'icon' => 'fas fa-save']) .
          '</div>' .
          '</form>',
      ]);

      echo ui_modal('modal-edit-game-storage', [
        'title' => __('game_storage_edit_title'),
        'content' =>
          '<form id="form-edit-game-storage" class="mb-0" method="POST" action="/games/' . $gameId . '/storage">' .
          csrf_field() .
          '<input type="hidden" name="key" id="edit-game-storage-key" value="">' .
          '<div class="mb-4">' . ui_input('key_display', [
            'label' => __('game_storage_key_label'),
            'disabled' => true,
            'hint' => __('game_storage_edit_key_hint'),
            'id' => 'edit-game-storage-key-display',
          ]) . '</div>' .
          '<div class="mb-4">' . ui_input('value', [
            'type' => 'textarea',
            'label' => __('game_storage_value_label'),
            'required' => true,
            'placeholder' => __('game_storage_value_placeholder'),
            'hint' => __('game_storage_value_hint'),
            'id' => 'edit-game-storage-value',
            'value' => '{}',
          ]) . '</div>' .
          '<div class="mb-4">' . ui_checkbox('is_public', true, [
            'label' => __('game_storage_public_label'),
            'description' => __('game_storage_public_desc'),
            'value' => '1',
          ]) . '</div>' .
          '<div class="flex justify-end gap-2 pt-4">' .
            ui_button(__('game_storage_modal_cancel'), 'secondary', 'md', ['attrs' => ['onclick' => "closeModal('modal-edit-game-storage')"]]) .
            ui_button(__('game_storage_save_btn'), 'primary', 'md', ['type' => 'submit', 'icon' => 'fas fa-save']) .
          '</div>' .
          '</form>',
      ]);

      echo ui_modal('modal-delete-game-storage', [
        'title' => __('game_storage_modal_delete_title'),
        'content' =>
          '<p>' . htmlspecialchars(__('game_storage_modal_delete_body'), ENT_QUOTES, 'UTF-8') . '</p>' .
          '<p><code id="delete-game-storage-key"></code></p>' .
          '<p>' . htmlspecialchars(__('game_storage_modal_delete_warning'), ENT_QUOTES, 'UTF-8') . '</p>' .
          '<form id="form-delete-game-storage" method="POST" action="">' .
          csrf_field() .
          '<input type="hidden" name="key" id="delete-game-storage-key-input" value="">' .
          '</form>',
        'footer' =>
          ui_button(__('game_storage_modal_cancel'), 'secondary', 'md', ['attrs' => ['onclick' => "closeModal('modal-delete-game-storage')"]]) .
          ui_button(__('game_storage_modal_delete_confirm'), 'danger', 'md', ['icon' => 'fas fa-trash', 'attrs' => ['onclick' => "document.getElementById('form-delete-game-storage').submit()"], 'class' => 'ui-destructive']),
        'footer_right' => true,
      ]);

      echo ui_modal('modal-delete-player-storage', [
        'title' => __('game_storage_modal_delete_title'),
        'content' =>
          '<p>' . htmlspecialchars(__('game_player_storage_modal_delete_body'), ENT_QUOTES, 'UTF-8') . '</p>' .
          '<p><strong id="delete-player-storage-player"></strong> · <code id="delete-player-storage-key-label"></code></p>' .
          '<p>' . htmlspecialchars(__('game_storage_modal_delete_warning'), ENT_QUOTES, 'UTF-8') . '</p>' .
          '<form id="form-delete-player-storage" method="POST" action="/games/' . $gameId . '/player-storage/delete">' .
          csrf_field() .
          '<input type="hidden" name="player_id" id="delete-player-storage-player-id" value="">' .
          '<input type="hidden" name="key" id="delete-player-storage-key" value="">' .
          '</form>',
        'footer' =>
          ui_button(__('game_storage_modal_cancel'), 'secondary', 'md', ['attrs' => ['onclick' => "closeModal('modal-delete-player-storage')"]]) .
          ui_button(__('game_storage_modal_delete_confirm'), 'danger', 'md', ['icon' => 'fas fa-trash', 'attrs' => ['onclick' => "document.getElementById('form-delete-player-storage').submit()"], 'class' => 'ui-destructive']),
        'footer_right' => true,
      ]);

      echo '<script>
function resetAddGameStorageForm() {
  var form = document.getElementById("form-add-game-storage");
  if (form) form.reset();
}
(function () {
  var gameId = ' . (int)$gameId . ';
  document.addEventListener("click", function (e) {
    if (!e.target || !e.target.closest) return;

    var editBtn = e.target.closest("[data-storage-edit]");
    if (editBtn) {
      var key = editBtn.getAttribute("data-key") || "";
      var hiddenKey = document.getElementById("edit-game-storage-key");
      var displayKey = document.getElementById("edit-game-storage-key-display");
      var valueInput = document.getElementById("edit-game-storage-value");
      var editForm = document.getElementById("form-edit-game-storage");
      if (hiddenKey) hiddenKey.value = key;
      if (displayKey) displayKey.value = key;
      if (valueInput) valueInput.value = editBtn.getAttribute("data-value") || "{}";
      var pub = editForm ? editForm.querySelector("input[name=\"is_public\"]") : null;
      if (pub) pub.checked = editBtn.getAttribute("data-public") === "1";
      openModal("modal-edit-game-storage");
      return;
    }

    var deleteBtn = e.target.closest("[data-storage-delete]");
    if (deleteBtn) {
      var deleteKey = deleteBtn.getAttribute("data-key") || "";
      var keyLabel = document.getElementById("delete-game-storage-key");
      var keyField = document.getElementById("delete-game-storage-key-input");
      var deleteForm = document.getElementById("form-delete-game-storage");
      if (keyLabel) keyLabel.textContent = deleteKey;
      if (keyField) keyField.value = deleteKey;
      if (deleteForm) deleteForm.action = "/games/" + gameId + "/storage/" + encodeURIComponent(deleteKey) + "/delete";
      openModal("modal-delete-game-storage");
      return;
    }

    var playerDeleteBtn = e.target.closest("[data-player-storage-delete]");
    if (playerDeleteBtn) {
      var pLabel = playerDeleteBtn.getAttribute("data-player-label") || "";
      var pKey = playerDeleteBtn.getAttribute("data-key") || "";
      var pId = playerDeleteBtn.getAttribute("data-player-id") || "";
      var pPlayer = document.getElementById("delete-player-storage-player");
      var pKeyLabel = document.getElementById("delete-player-storage-key-label");
      var pIdField = document.getElementById("delete-player-storage-player-id");
      var pKeyField = document.getElementById("delete-player-storage-key");
      if (pPlayer) pPlayer.textContent = pLabel;
      if (pKeyLabel) pKeyLabel.textContent = pKey;
      if (pIdField) pIdField.value = pId;
      if (pKeyField) pKeyField.value = pKey;
      openModal("modal-delete-player-storage");
    }
  });
})();
</script>';
    }
    break;

  case 'analytics':
    $gameChartDays = [];
    $gameChartCounts = [];
    $scoreDataByDay = [];
    foreach ($gameScoresOverTime as $row) {
      $scoreDataByDay[$row["day"]] = (int)$row["count"];
    }
    for ($i = 29; $i >= 0; $i--) {
      $date = date('Y-m-d', strtotime("-$i days"));
      $gameChartDays[] = date('d/m', strtotime("-$i days"));
      $gameChartCounts[] = $scoreDataByDay[$date] ?? 0;
    }

    $lbNames = [];
    $lbCounts = [];
    foreach ($gameScoresByLb as $row) {
      $lbNames[] = $row["name"];
      $lbCounts[] = (int)$row["count"];
    }

    $gameCountryLabels = [];
    $gameCountryCounts = [];
    foreach ($gameCountries as $row) {
      $gameCountryLabels[] = $row["ip_country"];
      $gameCountryCounts[] = (int)$row["count"];
    }

    echo '<div class="mb-6 grid grid-cols-[repeat(auto-fit,minmax(140px,1fr))] gap-4 md:grid-cols-[repeat(auto-fit,minmax(180px,1fr))]">' .
      ui_stat_card(number_format($gameTotalScores), __('game_stat_scores'), ['icon' => 'fas fa-star']) .
      ui_stat_card(number_format($gameUniquePlayers), __('game_stat_players'), ['icon' => 'fas fa-users', 'variant' => 'success']) .
      ui_stat_card($gameCountryCount, __('game_stat_countries'), ['icon' => 'fas fa-globe', 'variant' => 'info']) .
      ui_stat_card($gameLeaderboardCount, __('game_stat_leaderboards'), ['icon' => 'fas fa-trophy', 'variant' => 'purple']) .
      ui_stat_card(storage_format_bytes((int)($gameStorageBytes ?? 0)), __('game_stat_storage'), ['icon' => 'fas fa-hdd', 'variant' => 'warning']) .
    '</div>';

    if ($gameTotalScores > 0) {
      echo '
<div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-2">
  <div class="bg-surface border border-default rounded-sm overflow-hidden flex flex-col h-[360px]">
    <div class="p-5 flex-1 flex flex-col">
      <div class="font-semibold text-headings mb-3">
        <i class="fas fa-chart-line text-secondary mr-2"></i>' . __('game_chart_30days') . '
      </div>
      <div class="relative min-h-[200px] w-full flex-1">
        <canvas id="chartGameScoresOverTime"></canvas>
      </div>
    </div>
  </div>
  <div class="bg-surface border border-default rounded-sm overflow-hidden flex flex-col h-[360px]">
    <div class="p-5 flex-1 flex flex-col">
      <div class="font-semibold text-headings mb-3">
        <i class="fas fa-chart-bar text-secondary mr-2"></i>' . __('game_chart_by_lb') . '
      </div>
      <div class="relative min-h-[200px] w-full flex-1">
        <canvas id="chartGameScoresByLb"></canvas>
      </div>
    </div>
  </div>
</div>';

      if (count($gameCountryLabels) > 0) {
        echo '
<div class="mt-5">
  <div class="bg-surface border border-default rounded-sm overflow-hidden flex flex-col">
    <div class="p-5 flex-1 flex flex-col">
      <div class="font-semibold text-headings mb-3">
        <i class="fas fa-globe text-secondary mr-2"></i>' . __('game_chart_countries') . '
      </div>
      <div class="relative min-h-[200px] max-h-[350px] w-full flex-1">
        <canvas id="chartGameCountries"></canvas>
      </div>
    </div>
  </div>
</div>';
      }
    } else {
      echo ui_empty_state(__('game_analytics_empty'), ['icon' => 'fas fa-chart-bar']);
    }

    // Chart init script
    if ($gameTotalScores > 0) {
      echo '<script>
(function () {
  var isDark = false;
  var textColor = "#6B7280";
  var gridColor = "rgba(0,0,0,0.06)";

  function createLineCtx(id, labels, data, label) {
    var el = document.getElementById(id);
    if (!el) return;
    new Chart(el, {
      type: "line",
      data: {
        labels: labels,
        datasets: [{
          label: label,
          data: data,
          borderColor: "#1F2937",
          backgroundColor: "rgba(31,41,55,0.08)",
          borderWidth: 2,
          fill: true,
          tension: 0.3,
          pointRadius: 2,
          pointHoverRadius: 5,
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          x: { ticks: { color: textColor, maxTicksLimit: 10 }, grid: { color: gridColor } },
          y: { ticks: { color: textColor }, grid: { color: gridColor }, beginAtZero: true }
        }
      }
    });
  }

  function createBarCtx(id, labels, data, label) {
    var el = document.getElementById(id);
    if (!el) return;
    new Chart(el, {
      type: "bar",
      data: {
        labels: labels,
        datasets: [{
          label: label,
          data: data,
          backgroundColor: [
            "rgba(31,41,55,0.7)", "rgba(16,185,129,0.7)", "rgba(245,158,11,0.7)",
            "rgba(236,72,153,0.7)", "rgba(59,130,246,0.7)", "rgba(168,85,247,0.7)",
            "rgba(239,68,68,0.7)", "rgba(34,211,238,0.7)"
          ],
          borderColor: "#1F2937",
          borderWidth: 1,
          borderRadius: 4,
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          x: { ticks: { color: textColor }, grid: { display: false } },
          y: { ticks: { color: textColor }, grid: { color: gridColor }, beginAtZero: true }
        }
      }
    });
  }

  function createDoughnutCtx(id, labels, data) {
    var el = document.getElementById(id);
    if (!el) return;
    new Chart(el, {
      type: "doughnut",
      data: {
        labels: labels,
        datasets: [{
          data: data,
          backgroundColor: [
            "rgba(99,102,241,0.8)", "rgba(16,185,129,0.8)", "rgba(245,158,11,0.8)",
            "rgba(236,72,153,0.8)", "rgba(59,130,246,0.8)", "rgba(168,85,247,0.8)",
            "rgba(239,68,68,0.8)", "rgba(34,211,238,0.8)", "rgba(251,191,36,0.8)",
            "rgba(52,211,153,0.8)"
          ],
          borderWidth: 0,
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: {
            position: "right",
            labels: { color: textColor, boxWidth: 12, padding: 12 }
          }
        }
      }
    });
  }

  createLineCtx("chartGameScoresOverTime", ' . json_encode($gameChartDays) . ', ' . json_encode($gameChartCounts) . ', "' . __('game_stat_scores') . '");
  createBarCtx("chartGameScoresByLb", ' . json_encode($lbNames) . ', ' . json_encode($lbCounts) . ', "' . __('game_stat_scores') . '");
  createDoughnutCtx("chartGameCountries", ' . json_encode($gameCountryLabels) . ', ' . json_encode($gameCountryCounts) . ');
})();
</script>';
    }
    break;
}
