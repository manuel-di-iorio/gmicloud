<?php
switch ($activeTab) {
  case 'config':
    $html = '';

    if ($isTeamAdmin) {
      $html .= '<div class="mb-5 flex flex-wrap items-center justify-end gap-2 md:gap-2.5">
        ' . ui_button(__('team_settings_delete'), 'danger', 'md', ['icon' => 'fas fa-trash', 'attrs' => ['onclick' => "openModal('modal-delete-team')"]]) . '
      </div>';
    }

    $html .= '<div class="max-w-[500px]">
      <div class="' . ui_card_classes(['padding' => 'md']) . '">
        ' . ui_card_title(__('team_settings_title'), ['icon' => 'fas fa-edit']) . '
        <form method="POST" action="/teams/' . $teamId . '/settings">
          ' . csrf_field() . '
          <label class="mb-2 block font-semibold text-content">' . __('team_settings_name') . '</label>
          <div class="mb-5">
            <input name="name" type="text" class="w-full px-3.5 py-2.5 border border-solid border-default rounded-sm text-[0.95rem] leading-normal bg-surface-solid text-content placeholder:text-content-muted transition-colors duration-200 box-border focus:border-content/40 focus:outline-none disabled:bg-surface-muted disabled:text-content-muted disabled:cursor-not-allowed" value="' . htmlspecialchars($team['name']) . '" required>
          </div>
          ' . ui_button(__('team_settings_save'), 'primary', 'md', ['icon' => 'fa fa-edit', 'type' => 'submit', 'class' => 'mt-2']) . '
        </form>
      </div>
    </div>';
    echo $html;
    break;

  case 'members':
    $html = '';

    if ($isTeamAdmin) {
      $html .= '<div class="' . ui_card_classes(['padding' => 'md', 'class' => 'mb-5']) . '">
        ' . ui_card_title(__('team_members_add_title'), ['icon' => 'fas fa-user-plus']) . '
        <p class="mb-4 mt-0 text-sm text-content-muted">' . __('team_members_add_note', ['site' => $config['platformTitle']]) . '</p>';
      if (!empty($membersError)) {
        $html .= ui_alert($membersError, 'danger', ['class' => 'mb-4']);
      }
      $html .= '
        <form method="POST" action="/teams/' . $teamId . '/members" class="flex flex-wrap items-end gap-3">
          ' . csrf_field() . '
          <div class="min-w-[200px] flex-1">
            <label class="mb-2 block font-semibold text-content">' . __('team_members_add_discord_id') . '</label>
            <input name="discord_id" type="text" required class="h-[42px] w-full px-3.5 border border-solid border-default rounded-sm text-[0.95rem] leading-normal bg-surface-solid text-content placeholder:text-content-muted transition-colors duration-200 box-border focus:border-content/40 focus:outline-none disabled:bg-surface-muted disabled:text-content-muted disabled:cursor-not-allowed" placeholder="' . __('team_members_add_discord_id') . '">
          </div>
          <div class="min-w-[150px]">
            <label class="mb-2 block font-semibold text-content">' . __('team_members_add_role') . '</label>
            <select name="role" class="h-[42px] w-full px-3.5 border border-solid border-default rounded-sm text-[0.95rem] leading-normal bg-surface-solid text-content transition-colors duration-200 box-border focus:border-content/40 focus:outline-none">
              <option value="member">' . __('team_members_role_member') . '</option>
              <option value="admin">' . __('team_members_role_admin') . '</option>
            </select>
          </div>
          <div>
            <label class="invisible mb-2 block">-</label>
            ' . ui_button(__('team_members_add_submit'), 'primary', 'md', ['icon' => 'fas fa-user-plus', 'type' => 'submit', 'class' => '!h-[42px]']) . '
          </div>
        </form>
      </div>';
    }

    if (!empty($members)) {
      $html .= '<div class="ds-table-wrap"><table class="ds-table"><thead class="ds-table__head"><tr>
        <th class="ds-table__th">' . __('admin_col_username') . '</th>
        <th class="ds-table__th">' . __('teams_col_role') . '</th>';

      if ($isTeamAdmin) {
        $html .= '<th class="ds-table__th ds-table__th--actions">' . __('table_actions') . '</th>';
      }

      $html .= '</tr></thead><tbody class="ds-table__body">';

      foreach ($members as $m) {
        $isSelf = (int)$m['user_id'] === $userId;
        $html .= '<tr class="ds-table__row">
          <td class="ds-table__cell">' . htmlspecialchars($m['username']) . ($isSelf ? ' <span class="text-content-muted">(' . __('team_members_you') . ')</span>' : '') . '</td>
          <td class="ds-table__cell">';

        if ($m['role'] === 'admin') {
          $html .= ui_badge(__('team_members_role_admin'), 'primary', ['icon' => 'fas fa-crown']);
        } else {
          $html .= ui_badge(__('team_members_role_member'), 'default');
        }

        $html .= '</td>';

        if ($isTeamAdmin) {
          $html .= '<td class="ds-table__cell ds-table__cell--actions">';
          if (!$isSelf) {
            $postBody = http_build_query(['id' => $teamId, 'user_id' => $m['user_id'], 'csrf_token' => csrf_token()]);
            $html .= '<a href="javascript:void(0)" class="admin-score-action admin-score-action--danger" data-tippy-content="' . __('team_members_remove') . '" onclick="if(confirm(\'' . __('team_members_remove') . '?\'))fetch(\'/teams/' . $teamId . '/members/' . $m['user_id'] . '/remove\',{method:\'POST\',headers:{\'Content-Type\':\'application/x-www-form-urlencoded\'},body:\'' . addslashes($postBody) . '\'}).then(function(){location.reload();})">
              <i class="fas fa-times-circle"></i>
            </a>';
          }
          $html .= '</td>';
        }

        $html .= '</tr>';
      }

      $html .= '</tbody></table></div>';
    } else {
      $html .= ui_empty_state(__('table_empty'), ['icon' => 'fas fa-users']);
    }

    echo $html;
    break;

  case 'games':
    $html = '';

    if ($isTeamAdmin) {
      $html .= '<div class="mb-5 flex flex-wrap items-center justify-end gap-2 md:gap-2.5">
        ' . ui_button(__('add_game_submit'), 'primary', 'md', ['icon' => 'fas fa-plus-circle', 'href' => '/games/new']) . '
      </div>';
    }

    ob_start();
    render_table_filters([
      ['name' => 'name', 'label' => __('games_filter_name'), 'type' => 'text', 'placeholder' => __('games_filter_placeholder')],
    ], [
      'action' => "/teams/$teamId?tab=games",
      'reset_preserve' => ['id', 'tab', 'sort', 'dir'],
      'target' => '#panel-games',
      'mode' => 'content',
      'loading_target' => '#team-games-results',
      'ajax_params' => ['ajax' => '1'],
    ]);
    $html .= ob_get_clean();

    $html .= '<div id="team-games-results">';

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
          "label" => __('games_action_leaderboards'),
          "icon" => "fas fa-trophy",
          "url" => function ($data) {
            return "/games/{$data['game_id']}/leaderboards";
          },
          "class" => "btn-link"
        ],
      ];

      if ($isTeamAdmin) {
        $tableActions[] = [
          "label" => __('team_games_move'),
          "icon" => "fas fa-exchange-alt",
          "url" => function ($data) {
            return "/games/{$data['game_id']}/move";
          },
          "class" => "btn-link"
        ];
      }

      $tableOptions = [
        "base_url" => "/teams/$teamId?tab=games&",
        "primary_key" => "game_id"
      ];

      ob_start();
      render_table($games, $tableColumns, $tableActions, $tableOptions);
      $html .= ob_get_clean();
    } else {
      $hasFilter = isset($_GET['name']) && trim($_GET['name']) !== '';
      if ($hasFilter) {
        $html .= ui_empty_state(__('games_empty_filter_title'), [
          'icon' => 'fas fa-search',
          'description' => __('games_empty_filter_desc'),
          'action' => ui_button(__('games_empty_filter_btn'), 'primary', 'md', ['href' => '/teams/' . $teamId . '?tab=games']),
        ]);
      } else {
        $html .= ui_empty_state(__('team_games_empty'), ['icon' => 'fas fa-gamepad']);
      }
    }
    $html .= '</div>';

    echo $html;
    break;
}
