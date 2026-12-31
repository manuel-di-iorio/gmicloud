<?php
/**
 * Renders a single admin tab's content.
 * Expects $activeTab and all required data variables to be set.
 */

switch ($activeTab) {
  case 'support':
    require "pages/support/support.view.php";
    break;

  case 'users':
    $searchValue = htmlspecialchars($search ?? "");

    $html = '
<div class="mb-4 flex flex-wrap items-center gap-2">
  <form method="GET" action="/admin/users" class="flex flex-1 flex-wrap items-center gap-2" data-ajax-filter="1" data-ajax-target="#panel-users" data-ajax-mode="content" data-ajax-loading-target="#admin-users-results" data-ajax-params="ajax=1">
    ' . ($pendingOnly ? '<input type="hidden" name="pending" value="1">' : '') . '
    <input type="text" name="search" class="h-10 w-full max-w-[220px] rounded-sm border border-solid border-default bg-surface-solid px-3.5 py-2 text-[0.95rem] leading-normal text-content transition-colors placeholder:text-content-muted focus:border-content/40 focus:outline-none" placeholder="' . 'Search by username...' . '" value="' . $searchValue . '">
    ' . ui_button('Apply filters', 'primary', 'md', ['icon' => 'fas fa-search', 'type' => 'submit']) . '
    ' . (($search || $pendingOnly) ? ui_button('Reset', 'secondary', 'md', ['icon' => 'fas fa-times', 'href' => '/admin/users', 'attrs' => ['data-ajax-filter-link' => '1']]) : '') . '
    <a href="/admin/users' . ($pendingOnly ? '' : '&pending=1') . ($search ? '&search=' . urlencode($search) : '') . '" class="inline-flex h-[38px] min-w-20 items-center gap-1.5 whitespace-nowrap rounded-sm border border-solid px-3.5 text-[0.85rem] font-semibold no-underline transition-colors ' . ($pendingOnly ? 'border-amber-500/30 bg-amber-500/15 text-amber-500' : 'border-default bg-surface-muted text-content-muted hover:bg-surface hover:text-content') . '" data-ajax-filter-link="1">
      <i class="fas fa-clock"></i> ' . 'Pending only' . '
      ' . ($unapprovedCount > 0 ? ui_badge((string)$unapprovedCount, 'warning', ['pill' => true]) : '') . '
    </a>
  </form>
  <div class="whitespace-nowrap text-[0.85rem] text-content-muted">
    ' . 'Total users' . ': ' . $totalUsers . '
    ' . ($unapprovedCount > 0 && !$pendingOnly ? '<span class="ml-2 text-red-500">(' . $unapprovedCount . ' ' . 'pending approval' . ')</span>' : '') . '
  </div>
</div>';

    $html .= '<div id="admin-users-results">';

    if (empty($users)) {
      $html .= ui_empty_state('No data available.', ['icon' => 'fas fa-users']);
    } else {
      $html .= '<div class="ds-table-wrap"><table class="ds-table"><thead class="ds-table__head"><tr>
        <th class="ds-table__th">ID</th>
        <th class="ds-table__th">' . 'Username' . '</th>
        <th class="ds-table__th">' . 'Discord ID' . '</th>
        <th class="ds-table__th">' . 'Approved' . '</th>
        <th class="ds-table__th">' . 'Admin' . '</th>
        <th class="ds-table__th">' . 'Actions' . '</th>
      </tr></thead><tbody class="ds-table__body">';

      foreach ($users as $u) {
        $isUserApproved = (int)$u["approved"] === 1;
        $isUserAdmin = (int)($u["admin"] ?? 0) === 1;

        $togglePostBody = http_build_query(array_merge(
          ['id' => (int)$u["id"], 'csrf_token' => csrf_token()],
          $search ? ['search' => $search] : [],
          $pendingOnly ? ['pending' => '1'] : [],
          $page > 0 ? ['page' => $page] : []
        ));

        $html .= '<tr class="ds-table__row">
          <td class="ds-table__cell">' . (int)$u["id"] . '</td>
          <td class="ds-table__cell">' . htmlspecialchars($u["username"]) . '</td>
          <td class="ds-table__cell"><code class="text-[0.85rem]">' . htmlspecialchars($u["auth_discord_id"]) . '</code></td>
          <td class="ds-table__cell">' . ($isUserApproved
            ? ui_badge('Yes', 'success', ['icon' => 'fas fa-check-circle'])
            : ui_badge('No', 'danger', ['icon' => 'fas fa-times-circle'])) . '</td>
          <td class="ds-table__cell">' . ($isUserAdmin
            ? '<span class="text-secondary"><i class="fas fa-crown"></i></span>'
            : '') . '</td>
          <td class="ds-table__cell ds-table__cell--actions">
            ' . ui_toggle($isUserApproved, '/admin/users/' . (int)$u["id"] . '/toggle', ['labelOn' => 'Disable user', 'labelOff' => 'Enable user', 'size' => 'md', 'method' => 'POST', 'postBody' => $togglePostBody]) . '
          </td>
        </tr>';
      }

      $html .= '</tbody></table></div>';

      $totalPages = ceil($totalUsers / $perPage) - 1;
      if ($totalPages > 0) {
        $urlParams = $_GET;
        unset($urlParams['page'], $urlParams['ajax'], $urlParams['tab']);
        $baseQuery = http_build_query($urlParams);
        $urlPattern = $baseQuery ? '/admin/users?' . $baseQuery . '&page={page}' : '/admin/users?page={page}';
        $html .= '<div class="mt-4 text-center">' .
          ui_paginator($page, $totalPages, [
            'url' => $urlPattern,
            'prevLabel' => 'Previous',
            'nextLabel' => 'Next',
          ]) . '</div>';
      }
    }

    $html .= '</div>';

    echo $html;
    break;

  case 'games':
    $gamesSearchValue = htmlspecialchars($gamesSearch ?? "");

    $html = '
<div class="mb-4 flex flex-wrap items-center gap-2">
  <form method="GET" action="/admin/games" class="flex flex-1 flex-wrap items-center gap-2" data-ajax-filter="1" data-ajax-target="#panel-games" data-ajax-mode="content" data-ajax-loading-target="#admin-games-results" data-ajax-params="ajax=1">
    <input type="text" name="games_search" class="h-10 w-full max-w-[220px] rounded-sm border border-solid border-default bg-surface-solid px-3.5 py-2 text-[0.95rem] leading-normal text-content transition-colors placeholder:text-content-muted focus:border-content/40 focus:outline-none" placeholder="Search by name..." value="' . $gamesSearchValue . '">
    ' . ui_button('Apply filters', 'primary', 'md', ['icon' => 'fas fa-search', 'type' => 'submit']) . '
    ' . ($gamesSearch ? ui_button('Reset', 'secondary', 'md', ['icon' => 'fas fa-times', 'href' => '/admin/games', 'attrs' => ['data-ajax-filter-link' => '1']]) : '') . '
  </form>
  <div class="whitespace-nowrap text-[0.85rem] text-content-muted">
    Total games: ' . number_format($totalGames) . '
  </div>
</div>';

    $html .= '<div id="admin-games-results">';

    if (empty($gamesList)) {
      $html .= ui_empty_state('No data available.', ['icon' => 'fas fa-gamepad']);
    } else {
      $html .= '<div class="ds-table-wrap"><table class="ds-table"><thead class="ds-table__head"><tr>
        <th class="ds-table__th">ID</th>
        <th class="ds-table__th">Name</th>
        <th class="ds-table__th">Owner</th>
        <th class="ds-table__th">Team</th>
        <th class="ds-table__th">Created at</th>
      </tr></thead><tbody class="ds-table__body">';

      foreach ($gamesList as $g) {
        $html .= '<tr class="ds-table__row">
          <td class="ds-table__cell">' . (int)$g["game_id"] . '</td>
          <td class="ds-table__cell">' . htmlspecialchars($g["name"]) . '</td>
          <td class="ds-table__cell">' . ($g["owner_username"] ? htmlspecialchars($g["owner_username"]) : '<span class="text-content-muted">-</span>') . '</td>
          <td class="ds-table__cell">' . ($g["team_name"] ? htmlspecialchars($g["team_name"]) : '<span class="text-content-muted">-</span>') . '</td>
          <td class="ds-table__cell">' . htmlspecialchars($g["created_at"]) . '</td>
        </tr>';
      }

      $html .= '</tbody></table></div>';

      $gamesTotalPages = (int)ceil($totalGames / $gamesPerPage);
      if ($gamesTotalPages > 1) {
        $urlParams = $_GET;
        unset($urlParams['games_page'], $urlParams['ajax'], $urlParams['tab']);
        $baseQuery = http_build_query($urlParams);
        $urlPattern = $baseQuery ? '/admin/games?' . $baseQuery . '&games_page={page}' : '/admin/games?games_page={page}';
        $html .= '<div class="mt-4 text-center">' .
          ui_paginator($gamesPage, $gamesTotalPages, [
            'url' => $urlPattern,
            'prevLabel' => 'Previous',
            'nextLabel' => 'Next',
          ]) . '</div>';
      }
    }

    $html .= '</div>';

    echo $html;
    break;

  case 'players':
    $playersSearchValue = htmlspecialchars($playersSearch ?? "");
    $pCurrentSort = $playersSortBy ?? '';
    $pCurrentDir = strtoupper($playersSortDir) === 'ASC' ? 'ASC' : 'DESC';
    $pBannedOnly = $playersBannedOnly ?? false;

    $pSortUrlBase = '/admin/players?';
    if ($playersSearch) $pSortUrlBase .= 'players_search=' . urlencode($playersSearch) . '&';
    if ($pBannedOnly) $pSortUrlBase .= 'players_banned=1&';

    function playerSortLink($label, $key, $pCurrentSort, $pCurrentDir, $pSortUrlBase) {
      $isActive = $pCurrentSort === $key;
      $nextDir = ($isActive && $pCurrentDir === 'DESC') ? 'ASC' : 'DESC';
      $icon = '';
      if ($isActive) {
        $icon = $pCurrentDir === 'ASC' ? ' <i class="fas fa-sort-up"></i>' : ' <i class="fas fa-sort-down"></i>';
      } else {
        $icon = ' <i class="fas fa-sort opacity-30"></i>';
      }
      $url = $pSortUrlBase . 'players_sort=' . $key . '&players_dir=' . $nextDir;
      return '<a href="' . htmlspecialchars($url) . '" class="inline-flex items-center gap-1 text-inherit no-underline">' . $label . $icon . '</a>';
    }

    $bannedFilterActive = $pBannedOnly;
    $bannedFilterUrl = '/admin/players?';
    if ($playersSearch) $bannedFilterUrl .= 'players_search=' . urlencode($playersSearch) . '&';
    if (!$bannedFilterActive) $bannedFilterUrl .= 'players_banned=1';

    $html = '
<div class="mb-4 flex flex-wrap items-center gap-2">
  <form method="GET" action="/admin/players" class="flex flex-1 flex-wrap items-center gap-2" data-ajax-filter="1" data-ajax-target="#panel-players" data-ajax-mode="content" data-ajax-loading-target="#admin-players-results" data-ajax-params="ajax=1">
    <input type="text" name="players_search" class="h-10 w-full max-w-[220px] rounded-sm border border-solid border-default bg-surface-solid px-3.5 py-2 text-[0.95rem] leading-normal text-content transition-colors placeholder:text-content-muted focus:border-content/40 focus:outline-none" placeholder="' . 'Search by username...' . '" value="' . $playersSearchValue . '">
    ' . ui_button('Apply filters', 'primary', 'md', ['icon' => 'fas fa-search', 'type' => 'submit']) . '
    ' . ($playersSearch ? ui_button('Reset', 'secondary', 'md', ['icon' => 'fas fa-times', 'href' => '/admin/players', 'attrs' => ['data-ajax-filter-link' => '1']]) : '') . '
    <a href="' . htmlspecialchars($bannedFilterUrl) . '" class="inline-flex h-[38px] min-w-20 items-center gap-1.5 whitespace-nowrap rounded-sm border border-solid px-3.5 text-[0.85rem] font-semibold no-underline transition-colors ' . ($bannedFilterActive ? 'border-amber-500/30 bg-amber-500/15 text-amber-500' : 'border-default bg-surface-muted text-content-muted hover:bg-surface hover:text-content') . '" data-ajax-filter-link="1">
      <i class="fas fa-ban"></i> ' . 'Banned' . '
    </a>
  </form>
  <div class="whitespace-nowrap text-[0.85rem] text-content-muted">
    ' . 'Total players' . ': ' . $totalPlayers . '
  </div>
</div>';

    $html .= '<div id="admin-players-results">';

    if (empty($players)) {
      $html .= ui_empty_state('No data available.', ['icon' => 'fas fa-user-friends']);
    } else {
      $html .= '<div class="ds-table-wrap"><table class="ds-table"><thead class="ds-table__head"><tr>
        <th class="ds-table__th">' . playerSortLink('ID', 'id', $pCurrentSort, $pCurrentDir, $pSortUrlBase) . '</th>
        <th class="ds-table__th">' . playerSortLink('Username', 'username', $pCurrentSort, $pCurrentDir, $pSortUrlBase) . '</th>
        <th class="ds-table__th">' . playerSortLink('Top score', 'top_score', $pCurrentSort, $pCurrentDir, $pSortUrlBase) . '</th>
        <th class="ds-table__th">' . playerSortLink('Game', 'game', $pCurrentSort, $pCurrentDir, $pSortUrlBase) . '</th>
        <th class="ds-table__th">' . 'Banned' . '</th>
        <th class="ds-table__th">' . 'Actions' . '</th>
      </tr></thead><tbody class="ds-table__body">';

      foreach ($players as $p) {
        $isBanned = (int)($p["has_bans"] ?? 0) === 1;
        $togglePostBody = http_build_query(array_merge(
          ['id' => (int)$p["player_id"], 'csrf_token' => csrf_token()],
          $playersSearch ? ['players_search' => $playersSearch] : [],
          $playersPage > 0 ? ['players_page' => $playersPage] : [],
          $pCurrentSort ? ['players_sort' => $pCurrentSort] : [],
          $pCurrentDir !== 'DESC' ? ['players_dir' => $pCurrentDir] : [],
          $pBannedOnly ? ['players_banned' => '1'] : []
        ));

        $html .= '<tr class="ds-table__row">
          <td class="ds-table__cell">' . (int)$p["player_id"] . '</td>
          <td class="ds-table__cell">' . htmlspecialchars($p["username"]) . '</td>
          <td class="ds-table__cell">' . (isset($p["top_score"]) ? number_format((float)$p["top_score"], 2) : '<span class="text-content-muted">-</span>') . '</td>
          <td class="ds-table__cell">' . ($p["top_game"] ? htmlspecialchars($p["top_game"]) : '<span class="text-content-muted">-</span>') . '</td>
          <td class="ds-table__cell">' . ($isBanned
            ? ui_badge('Yes', 'danger', ['icon' => 'fas fa-ban'])
            : ui_badge('No', 'default', ['icon' => 'fas fa-check'])) . '</td>
          <td class="ds-table__cell ds-table__cell--actions">
            ' . ui_toggle($isBanned, '/admin/players/' . (int)$p["player_id"] . '/toggle', ['labelOn' => 'Unban', 'labelOff' => 'Ban', 'size' => 'md', 'method' => 'POST', 'postBody' => $togglePostBody]) . '
          </td>
        </tr>';
      }

      $html .= '</tbody></table></div>';

      $playersTotalPages = ceil($totalPlayers / $playersPerPage) - 1;
      if ($playersTotalPages > 0) {
        $urlParams = $_GET;
        unset($urlParams['players_page'], $urlParams['ajax'], $urlParams['tab']);
        $baseQuery = http_build_query($urlParams);
        $urlPattern = $baseQuery ? '/admin/players?' . $baseQuery . '&players_page={page}' : '/admin/players?players_page={page}';
        $html .= '<div class="mt-4 text-center">' .
          ui_paginator($playersPage, $playersTotalPages, [
            'url' => $urlPattern,
            'prevLabel' => 'Previous',
            'nextLabel' => 'Next',
          ]) . '</div>';
      }
    }

    $html .= '</div>';

    echo $html;
    break;

  case 'scores':
    $scoresSearchValue = htmlspecialchars($scoresSearch ?? "");
    $currentSort = $scoresSortBy ?? 'date';
    $currentDir = strtoupper($scoresSortDir) === 'ASC' ? 'ASC' : 'DESC';

    $sortUrlBase = '/admin/scores?';
    if ($scoresSearch) $sortUrlBase .= 'scores_search=' . urlencode($scoresSearch) . '&';

    function scoreSortLink($label, $key, $currentSort, $currentDir, $sortUrlBase) {
      $isActive = $currentSort === $key;
      $nextDir = ($isActive && $currentDir === 'DESC') ? 'ASC' : 'DESC';
      $icon = '';
      if ($isActive) {
        $icon = $currentDir === 'ASC' ? ' <i class="fas fa-sort-up"></i>' : ' <i class="fas fa-sort-down"></i>';
      } else {
        $icon = ' <i class="fas fa-sort opacity-30"></i>';
      }
      $url = $sortUrlBase . 'scores_sort=' . $key . '&scores_dir=' . $nextDir;
      return '<a href="' . htmlspecialchars($url) . '" class="inline-flex items-center gap-1 text-inherit no-underline">' . $label . $icon . '</a>';
    }

    $html = '
<div class="mb-4 flex flex-wrap items-center gap-2">
  <form method="GET" action="/admin/scores" class="flex flex-1 flex-wrap items-center gap-2" data-ajax-filter="1" data-ajax-target="#panel-scores" data-ajax-mode="content" data-ajax-loading-target="#admin-scores-results" data-ajax-params="ajax=1">
    <input type="text" name="scores_search" class="h-10 w-full max-w-[220px] rounded-sm border border-solid border-default bg-surface-solid px-3.5 py-2 text-[0.95rem] leading-normal text-content transition-colors placeholder:text-content-muted focus:border-content/40 focus:outline-none" placeholder="' . 'Search by username...' . '" value="' . $scoresSearchValue . '">
    ' . ui_button('Apply filters', 'primary', 'md', ['icon' => 'fas fa-search', 'type' => 'submit']) . '
    ' . ($scoresSearch ? ui_button('Reset', 'secondary', 'md', ['icon' => 'fas fa-times', 'href' => '/admin/scores', 'attrs' => ['data-ajax-filter-link' => '1']]) : '') . '
  </form>
  <div class="whitespace-nowrap text-[0.85rem] text-content-muted">
    ' . 'Total scores' . ': ' . number_format($totalScores) . '
  </div>
</div>';

    $html .= '<div id="admin-scores-results">';

    if (empty($scores)) {
      $html .= ui_empty_state('No data available.', ['icon' => 'fas fa-star']);
    } else {
      $html .= '<div class="ds-table-wrap"><table class="ds-table"><thead class="ds-table__head"><tr>
        <th class="ds-table__th">' . scoreSortLink('Username', 'username', $currentSort, $currentDir, $sortUrlBase) . '</th>
        <th class="ds-table__th">' . scoreSortLink('Score', 'score', $currentSort, $currentDir, $sortUrlBase) . '</th>
        <th class="ds-table__th">' . scoreSortLink('Game', 'game', $currentSort, $currentDir, $sortUrlBase) . '</th>
        <th class="ds-table__th">' . scoreSortLink('Date', 'date', $currentSort, $currentDir, $sortUrlBase) . '</th>
        <th class="ds-table__th">' . 'Actions' . '</th>
      </tr></thead><tbody class="ds-table__body">';

      foreach ($scores as $score) {
        $scoreId = (int)$score["score_id"];
        $playerName = htmlspecialchars($score["username"]);
        $gameName = htmlspecialchars($score["game_name"]);
        $scoreValue = number_format((float)$score["score"], 2);
        $dateValue = htmlspecialchars($score["updated_at"]);
        $pageParam = max(0, (int)($scoresPage ?? 0));
        $deletePostBody = http_build_query(array_merge(
          ['id' => $scoreId, 'scores_page' => $pageParam, 'csrf_token' => csrf_token()],
          $scoresSearch ? ['scores_search' => $scoresSearch] : [],
          $currentSort !== 'date' ? ['scores_sort' => $currentSort] : [],
          $currentDir !== 'DESC' ? ['scores_dir' => $currentDir] : []
        ));
        $banPostBody = http_build_query(array_merge(
          ['id' => $scoreId, 'scores_page' => $pageParam, 'csrf_token' => csrf_token()],
          $scoresSearch ? ['scores_search' => $scoresSearch] : [],
          $currentSort !== 'date' ? ['scores_sort' => $currentSort] : [],
          $currentDir !== 'DESC' ? ['scores_dir' => $currentDir] : []
        ));

        $html .= '<tr class="ds-table__row">
          <td class="ds-table__cell">' . $playerName . '</td>
          <td class="ds-table__cell">' . $scoreValue . '</td>
          <td class="ds-table__cell">' . $gameName . '</td>
          <td class="ds-table__cell">' . $dateValue . '</td>
          <td class="ds-table__cell ds-table__cell--actions">
            <a href="javascript:void(0)" class="admin-score-action admin-score-action--danger" data-admin-score-delete data-post-url="/admin/scores/' . (int)$scoreId . '/delete" data-post-body="' . htmlspecialchars($deletePostBody) . '" data-player="' . $playerName . '" data-tippy-content="' . __('scores_action_delete') . '" aria-label="' . __('scores_action_delete') . '">
              <i class="fas fa-trash"></i>
            </a>
            <a href="javascript:void(0)" class="admin-score-action admin-score-action--danger" data-admin-score-ban data-post-url="/admin/scores/' . (int)$scoreId . '/ban-player" data-post-body="' . htmlspecialchars($banPostBody) . '" data-player="' . $playerName . '" data-game="' . $gameName . '" data-tippy-content="' . __('scores_action_ban') . '" aria-label="' . __('scores_action_ban') . '">
              <i class="fas fa-user-times"></i>
            </a>
          </td>
        </tr>';
      }

      $html .= '</tbody></table></div>';

      $scoresTotalPages = ceil($totalScores / $scoresPerPage) - 1;
      if ($scoresTotalPages > 0) {
        $scoresUrlParams = [];
        if ($scoresSearch) $scoresUrlParams['scores_search'] = $scoresSearch;
        if ($currentSort !== 'date') $scoresUrlParams['scores_sort'] = $currentSort;
        if ($currentDir !== 'DESC') $scoresUrlParams['scores_dir'] = $currentDir;
        $scoresBaseQuery = http_build_query($scoresUrlParams);
        $scoresUrlPattern = $scoresBaseQuery ? '/admin/scores?' . $scoresBaseQuery . '&scores_page={page}' : '/admin/scores?scores_page={page}';
        $html .= '<div class="mt-4 text-center">' .
          ui_paginator($scoresPage, $scoresTotalPages, [
            'url' => $scoresUrlPattern,
            'prevLabel' => 'Previous',
            'nextLabel' => 'Next',
          ]) . '</div>';
      }
    }

    $html .= '</div>';

    echo $html;
    break;

  case 'analytics':
    $chartDays = [];
    $chartCounts = [];
    $scoreDataByDay = [];
    foreach ($globalScoresOverTime as $row) {
      $scoreDataByDay[$row["day"]] = (int)$row["count"];
    }
    for ($i = 29; $i >= 0; $i--) {
      $date = date('Y-m-d', strtotime("-$i days"));
      $chartDays[] = date('d/m', strtotime("-$i days"));
      $chartCounts[] = $scoreDataByDay[$date] ?? 0;
    }

    $gameNames = [];
    $gameCounts = [];
    foreach ($globalScoresByGame as $row) {
      $gameNames[] = $row["name"];
      $gameCounts[] = (int)$row["count"];
    }

    $countryLabels = [];
    $countryCounts = [];
    $countryLabelsAll = [];
    $countryCountsAll = [];
    foreach ($globalCountriesList as $i => $row) {
      if (!$row["ip_country"]) continue;
      $countryLabelsAll[] = $row["ip_country"];
      $countryCountsAll[] = (int)$row["count"];
      if ($i < 30) {
        $countryLabels[] = $row["ip_country"];
        $countryCounts[] = (int)$row["count"];
      }
    }
    $countryCountVal = count($countryLabelsAll);

    $html = '<div class="mb-6 grid grid-cols-[repeat(auto-fit,minmax(140px,1fr))] gap-4 md:grid-cols-[repeat(auto-fit,minmax(180px,1fr))]">' .
      ui_stat_card(number_format($globalTotalScores), 'Scores', ['icon' => 'fas fa-star']) .
      ui_stat_card($globalTotalGames, 'Games', ['icon' => 'fas fa-gamepad', 'variant' => 'success']) .
      ui_stat_card(number_format($globalTotalPlayers), 'Players', ['icon' => 'fas fa-users', 'variant' => 'info']) .
      ui_stat_card(number_format($totalUsers), 'Users', ['icon' => 'fas fa-user-friends', 'variant' => 'purple']) .
      ui_stat_card($globalActiveGames, 'Active games', ['icon' => 'fas fa-play-circle', 'variant' => 'warning']) .
      ui_stat_card($countryCountVal, 'Countries', ['icon' => 'fas fa-globe', 'variant' => 'pink']) .
    '</div>';

    if ($globalTotalScores > 0) {
      $html .= '<div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-2">' .
        ui_stat_card($globalTopGame["name"] ?? "N/A", 'Top game (' . ($globalTopGame["count"] ?? 0) . ' Scores)', ['icon' => 'fas fa-trophy']) .
        ui_stat_card($globalTopPlayer["username"] ?? "N/A", 'Top player (' . ($globalTopPlayer["count"] ?? 0) . ' Scores)', ['icon' => 'fas fa-crown', 'variant' => 'success']) .
      '</div>';

      $html .= '
<div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-2">
  <div class="bg-surface border border-default rounded-sm overflow-hidden flex flex-col h-[360px]">
    <div class="p-5 flex-1 flex flex-col">
      <div class="font-semibold text-headings mb-3">
        <i class="fas fa-chart-line text-secondary mr-2"></i>' . 'Global scores last 30 days' . '
      </div>
      <div class="relative min-h-[200px] w-full flex-1">
        <canvas id="chartAdminScoresOverTime"></canvas>
      </div>
    </div>
  </div>
  <div class="bg-surface border border-default rounded-sm overflow-hidden flex flex-col h-[360px]">
    <div class="p-5 flex-1 flex flex-col">
      <div class="font-semibold text-headings mb-3">
        <i class="fas fa-chart-bar text-secondary mr-2"></i>' . 'Total scores per game' . '
      </div>
      <div class="relative min-h-[200px] w-full flex-1">
        <canvas id="chartAdminScoresByGame"></canvas>
      </div>
    </div>
  </div>
</div>';

      if (count($countryLabelsAll) > 0) {
        $moreCountries = count($countryLabelsAll) - 30;
        $html .= '
<div class="mt-5">
  <div class="bg-surface border border-default rounded-sm overflow-hidden flex flex-col">
    <div class="p-5 flex-1 flex flex-col">
      <div class="font-semibold text-headings mb-3">
        <i class="fas fa-globe text-secondary mr-2"></i>' . 'Countries' . '
        ' . ($moreCountries > 0 ? '<span class="ml-2 text-[0.8rem] font-normal text-content-muted">(' . 'Top 30 - ' . $moreCountries . ' more' . ')</span>' : '') . '
      </div>
      <div class="relative max-h-[350px] w-full">
        <canvas id="chartAdminCountries"></canvas>
      </div>
    </div>
  </div>
</div>';
      }
    } else {
      $html .= ui_empty_state('No scores have been submitted yet.', ['icon' => 'fas fa-chart-bar']);
    }

    echo $html;

    // Output inline chart init script
    if ($globalTotalScores > 0) {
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
            "rgba(31,41,55,0.7)", "rgba(0,122,105,0.7)", "rgba(223,123,0,0.7)", "rgba(222,154,70,0.7)",
            "rgba(214,51,108,0.7)", "rgba(70,21,178,0.7)", "rgba(220,38,38,0.7)", "rgba(125,211,199,0.7)"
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

  createLineCtx("chartAdminScoresOverTime", ' . json_encode($chartDays) . ', ' . json_encode($chartCounts) . ', "' . 'Scores' . '");
  createBarCtx("chartAdminScoresByGame", ' . json_encode($gameNames) . ', ' . json_encode($gameCounts) . ', "' . 'Scores' . '");
  createDoughnutCtx("chartAdminCountries", ' . json_encode($countryLabels) . ', ' . json_encode($countryCounts) . ');
})();
</script>';
    }
    break;

  case 'api-calls':
    require_once(__DIR__ . "/../../includes/table-filters.php");

    $apiCallChannelOptions = [
      'site_api' => 'Site API',
      'sdk' => 'SDK',
      'player_auth' => 'Player Auth',
    ];
    $apiCallMethodOptions = [
      'GET' => 'GET',
      'POST' => 'POST',
      'PUT' => 'PUT',
      'PATCH' => 'PATCH',
      'DELETE' => 'DELETE',
    ];
    $apiCallFilterFields = [
      ['name' => 'q', 'label' => 'Search', 'type' => 'text', 'placeholder' => 'Path, IP, user...'],
      ['name' => 'channel', 'label' => 'Tipo', 'type' => 'select', 'options' => $apiCallChannelOptions],
      ['name' => 'method', 'label' => 'Metodo', 'type' => 'select', 'options' => $apiCallMethodOptions],
      ['name' => 'game_id', 'label' => 'Gioco', 'type' => 'number', 'placeholder' => 'Game ID'],
      ['name' => 'only_errors', 'label' => 'Solo errori', 'type' => 'checkbox'],
    ];
    render_table_filters($apiCallFilterFields, [
      'action' => '/admin/api-calls',
      'reset_preserve' => [],
      'target' => '#panel-api-calls',
      'mode' => 'content',
      'loading_target' => '#api-calls-results',
      'ajax_params' => ['ajax' => '1'],
    ]);

    $apiCalls = $apiCalls ?? [];
    $totalApiCalls = (int)($totalApiCalls ?? 0);
    $apiCallsPage = max(0, (int)($apiCallsPage ?? 0));
    $apiCallsPerPage = max(1, (int)($apiCallsPerPage ?? 50));
    $apiCallFilters = $apiCallFilters ?? [
      'q' => '',
      'channel' => '',
      'method' => '',
      'game_id' => null,
      'only_errors' => false,
    ];

    $e = function ($value): string {
      return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    };

    $html = '<div id="api-calls-results">';
    $html .= '<div class="mb-3 text-[0.85rem] text-content-muted">Total results: ' . number_format($totalApiCalls) . '</div>';

    if (empty($apiCalls)) {
      $html .= ui_empty_state('No API calls found.', ['icon' => 'fas fa-inbox']);
    } else {
      $html .= '<div class="ds-table-wrap"><table class="ds-table"><thead class="ds-table__head"><tr>';
      $html .= '<th class="ds-table__th">Data/ora</th>';
      $html .= '<th class="ds-table__th">Tipo</th>';
      $html .= '<th class="ds-table__th">Metodo</th>';
      $html .= '<th class="ds-table__th">Endpoint</th>';
      $html .= '<th class="ds-table__th">Status</th>';
      $html .= '<th class="ds-table__th">Durata</th>';
      $html .= '<th class="ds-table__th">Utente / Token</th>';
      $html .= '<th class="ds-table__th">Gioco</th>';
      $html .= '<th class="ds-table__th">IP</th>';
      $html .= '<th class="ds-table__th">Errore</th>';
      $html .= '</tr></thead><tbody class="ds-table__body">';

      foreach ($apiCalls as $call) {
        $id = (int)$call['id'];
        $status = (int)$call['status'];
        $channel = (string)$call['channel'];

        $rowStyle = 'cursor:pointer;';
        if ($status >= 500) {
          $rowStyle .= 'background:rgba(239,68,68,0.12);';
        } elseif ($status >= 400) {
          $rowStyle .= 'background:rgba(245,158,11,0.12);';
        }

        $channelLabel = $channel === 'site_api' ? 'Site API' : ($channel === 'sdk' ? 'SDK' : ($channel === 'player_auth' ? 'Player Auth' : $channel));
        $channelBadge = $channel === 'sdk' ? 'ds-badge--accent' : ($channel === 'player_auth' ? 'ds-badge--warning' : 'ds-badge--neutral');
        $statusBadge = $status >= 500 ? 'ds-badge--danger' : ($status >= 400 ? 'ds-badge--warning' : ($status >= 300 ? 'ds-badge--neutral' : 'ds-badge--success'));

        $who = 'Anon';
        if (!empty($call['username'])) {
          $who = $e($call['username']);
        } elseif (!empty($call['token_name']) || !empty($call['token_prefix'])) {
          $who = $e(!empty($call['token_name']) ? $call['token_name'] : $call['token_prefix']);
          if (!empty($call['token_prefix'])) {
            $who .= ' <code class="text-[0.8rem]">' . $e($call['token_prefix']) . '</code>';
          }
        }

        $game = !empty($call['game_name']) ? $e($call['game_name']) : (!empty($call['game_id']) ? '#' . (int)$call['game_id'] : '-');
        $ip = !empty($call['ip']) ? $e($call['ip']) : '-';
        if (!empty($call['country_code'])) {
          $ip .= ' <span class="text-content-muted">(' . $e($call['country_code']) . ')</span>';
        }

        $err = '-';
        if (!empty($call['error_code']) || !empty($call['message'])) {
          $err = !empty($call['error_code']) ? '<code class="text-[0.8rem]">' . $e($call['error_code']) . '</code>' : '';
          if (!empty($call['message'])) {
            $err .= '<div class="max-w-[300px] truncate" title="' . $e($call['message']) . '">' . $e($call['message']) . '</div>';
          }
        }

        $route = !empty($call['route_name']) ? '<div class="text-[0.8rem] text-content-muted">' . $e($call['route_name']) . '</div>' : '';
        $duration = isset($call['duration_ms']) && $call['duration_ms'] !== null ? ((int)$call['duration_ms'] . ' ms') : '-';

        $pretty = '-';
        if (!empty($call['request_data'])) {
          $decoded = json_decode((string)$call['request_data'], true);
          if ($decoded !== null) {
            $prettyJson = json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            $pretty = $prettyJson !== false ? $prettyJson : (string)$call['request_data'];
          } else {
            $pretty = (string)$call['request_data'];
          }
        }

        $html .= '<tr class="ds-table__row" data-api-call-row="' . $id . '" style="' . $rowStyle . '">';
        $html .= '<td class="ds-table__cell whitespace-nowrap text-[0.85rem]">' . $e($call['created_at']) . '</td>';
        $html .= '<td class="ds-table__cell"><span class="ds-badge ' . $channelBadge . '">' . $e($channelLabel) . '</span></td>';
        $html .= '<td class="ds-table__cell">' . $e($call['method']) . '</td>';
        $html .= '<td class="ds-table__cell"><code class="text-[0.85rem]">' . $e($call['path']) . '</code>' . $route . '</td>';
        $html .= '<td class="ds-table__cell"><span class="ds-badge ' . $statusBadge . '">' . $status . '</span></td>';
        $html .= '<td class="ds-table__cell whitespace-nowrap">' . $duration . '</td>';
        $html .= '<td class="ds-table__cell">' . $who . '</td>';
        $html .= '<td class="ds-table__cell">' . $game . '</td>';
        $html .= '<td class="ds-table__cell"><code class="text-[0.85rem]">' . $ip . '</code></td>';
        $html .= '<td class="ds-table__cell">' . $err . '</td>';
        $html .= '</tr>';

        $detail = 'route_name: ' . $e($call['route_name'] ?? '-')
          . ' | user_id: ' . ($call['user_id'] !== null ? (int)$call['user_id'] : '-')
          . ' | token_id: ' . ($call['token_id'] !== null ? (int)$call['token_id'] : '-')
          . ' | token_prefix: ' . $e($call['token_prefix'] ?? '-')
          . ' | game_id: ' . ($call['game_id'] !== null ? (int)$call['game_id'] : '-');

        $detailHtml = '<div style="padding:0.75rem 1rem;font-size:0.82rem;line-height:1.5;">';
        $detailHtml .= '<div style="margin-bottom:0.35rem;">' . $detail . '</div>';
        if (!empty($call['message'])) {
          $detailHtml .= '<div style="margin-bottom:0.35rem;"><strong>Message:</strong> ' . $e($call['message']) . '</div>';
        }
        $detailHtml .= '<div style="margin-bottom:0.35rem;"><strong>Request data:</strong><pre style="margin:0.25rem 0 0;white-space:pre-wrap;word-break:break-all;">' . $e($pretty) . '</pre></div>';
        $detailHtml .= '<div style="margin-bottom:0.2rem;"><strong>User-Agent:</strong> ' . $e($call['user_agent'] ?: '-') . '</div>';
        $detailHtml .= '<div><strong>Referer:</strong> ' . $e($call['referer'] ?: '-') . '</div>';
        $detailHtml .= '</div>';

        $html .= '<tr data-api-call-detail="' . $id . '" style="display:none;"><td class="ds-table__cell" colspan="10">' . $detailHtml . '</td></tr>';
      }

      $html .= '</tbody></table></div>';

      $urlParams = [];
      if (($apiCallFilters['q'] ?? '') !== '') $urlParams['q'] = $apiCallFilters['q'];
      if (($apiCallFilters['channel'] ?? '') !== '') $urlParams['channel'] = $apiCallFilters['channel'];
      if (($apiCallFilters['method'] ?? '') !== '') $urlParams['method'] = $apiCallFilters['method'];
      if (!empty($apiCallFilters['game_id'])) $urlParams['game_id'] = (string)$apiCallFilters['game_id'];
      if (!empty($apiCallFilters['only_errors'])) $urlParams['only_errors'] = '1';
      $baseQuery = http_build_query($urlParams);
      $totalPages = (int)ceil($totalApiCalls / $apiCallsPerPage);
      if ($totalPages > 1) {
        $urlPattern = '/admin/api-calls?' . ($baseQuery !== '' ? $baseQuery . '&' : '') . 'page={page}';
        $html .= '<div class="mt-4 text-center">' . ui_paginator($apiCallsPage, $totalPages, [
          'url' => $urlPattern,
          'prevLabel' => 'Previous',
          'nextLabel' => 'Next',
        ]) . '</div>';
      }
    }
    $html .= '</div>';

    echo $html;
    echo <<<'HTML'
<script>
(function() {
  if (window.__apiCallsRowHandlerBound) return;
  window.__apiCallsRowHandlerBound = true;
  document.addEventListener("click", function(e) {
    if (!e.target || !e.target.closest) return;
    var row = e.target.closest("[data-api-call-row]");
    if (!row) return;
    var id = row.getAttribute("data-api-call-row");
    var detail = document.querySelector("[data-api-call-detail=\"" + id + "\"]");
    if (detail) detail.style.display = detail.style.display === "none" ? "" : "none";
  });
})();
</script>
HTML;
    break;

  case 'migrate':
    $html = '
<div class="mb-4 flex items-center justify-between gap-4">
  <p class="m-0 text-content-muted">' . __('migrate_desc') . '</p>
  ' . ui_button(__('admin_sync_indexes'), 'primary', 'md', ['icon' => 'fas fa-sync', 'attrs' => ['onclick' => "openModal('modal-sync-indexes')"]]) . '
</div>';

    if (!empty($migrateOutput)) {
      $html .= '<div class="my-4 max-h-[400px] overflow-y-auto whitespace-pre-wrap break-all rounded-sm bg-[#1e1e2e] p-4 font-mono text-[0.85rem] text-[#cdd6f4]">';
      foreach ($migrateOutput as $line) {
        $cls = 'text-[#a6e3a1]';
        if (strpos($line, 'ERROR') === 0) $cls = 'text-[#f38ba8]';
        elseif (strpos($line, 'FAIL') === 0) $cls = 'text-[#fab387]';
        $html .= '<div class="' . $cls . '">' . htmlspecialchars($line) . '</div>';
      }
      $html .= '</div>';
    }

    if (empty($migrations)) {
      $html .= ui_empty_state('No migration files found.', ['icon' => 'fas fa-database']);
    } else {
      $html .= '
<div class="ds-table-wrap"><table class="ds-table"><thead class="ds-table__head"><tr>
  <th class="ds-table__th">' . 'File' . '</th>
  <th class="ds-table__th">' . 'Description' . '</th>
  <th class="ds-table__th">' . 'Status' . '</th>
  <th class="ds-table__th">' . 'Date' . '</th>
</tr></thead><tbody class="ds-table__body">';

      foreach ($migrations as $m) {
        $statusLabel = $m['is_applied'] ? 'Applied' : 'Pending';
        $statusBadge = $m['is_applied']
          ? ui_badge($statusLabel, 'success', ['icon' => 'fas fa-check'])
          : ui_badge($statusLabel, 'warning', ['icon' => 'fas fa-clock']);
        $appliedDate = $m['is_applied'] ? htmlspecialchars($applied[$m['name']]) : '-';

        $html .= '<tr class="ds-table__row">
          <td class="ds-table__cell"><code>' . htmlspecialchars($m['name']) . '</code></td>
          <td class="ds-table__cell">' . htmlspecialchars($m['description']) . '</td>
          <td class="ds-table__cell">' . $statusBadge . '</td>
          <td class="ds-table__cell">' . $appliedDate . '</td>
        </tr>';
      }

      $html .= '</tbody></table></div>';

      if ($pendingMigrateCount > 0) {
        $html .= '
        <form method="POST" action="/admin/migrate" class="mt-4">
          ' . csrf_field() . '
          <input type="hidden" name="run" value="1">
          ' . ui_button('Run pending migrations (' . $pendingMigrateCount . ')', 'primary', 'md', ['icon' => 'fas fa-play', 'type' => 'submit']) . '
        </form>';
      } else {
        $html .= '<div class="mt-4 text-content-muted"><i class="fas fa-check-circle mr-2 text-emerald-500"></i>' . 'All migrations have been applied.' . '</div>';
      }
    }

    $html .= '<div id="sync-indexes-output" class="my-4 hidden max-h-[400px] overflow-y-auto whitespace-pre-wrap break-all rounded-sm bg-[#1e1e2e] p-4 font-mono text-[0.85rem] text-[#cdd6f4]"></div>';

    $html .= '</div>';
    echo $html;
    break;
}
?>
<script>
document.addEventListener('click', function(e) {
  var toggle = e.target.closest('[data-ui-toggle-post]');
  if (toggle && !toggle.classList.contains('ui-toggle')) {
    e.preventDefault();
    var url = toggle.getAttribute('data-post-url');
    var body = toggle.getAttribute('data-post-body');
    if (url && body) {
      fetch(url, { method: 'POST', headers: {'Content-Type': 'application/x-www-form-urlencoded'}, body: body })
        .then(function() { location.reload(); });
    }
    return;
  }
  var action = e.target.closest('[data-post-url]');
  if (action && !action.classList.contains('ui-toggle') && !action.hasAttribute('data-admin-score-delete') && !action.hasAttribute('data-admin-score-ban')) {
    e.preventDefault();
    var url = action.getAttribute('data-post-url');
    var body = action.getAttribute('data-post-body');
    if (url && body) {
      fetch(url, { method: 'POST', headers: {'Content-Type': 'application/x-www-form-urlencoded'}, body: body })
        .then(function() { location.reload(); });
    }
  }
});
</script>
