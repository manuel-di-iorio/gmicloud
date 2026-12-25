<?php

$navbarItems = [
  ["label" => __("nav_dashboard"), "url" => isset($user) ? "/home" : "/", "icon" => "home", "showOnlyLogged" => false],
  ["label" => __("nav_your_games"), "url" => "/games", "icon" => "gamepad", "showOnlyLogged" => true],
  ["label" => __("nav_your_teams"), "url" => "/teams", "icon" => "users", "showOnlyLogged" => true],
  ["label" => __("nav_documentation"), "url" => "/documentation", "icon" => "book", "showOnlyLogged" => false]
];

$isAdminUser = isset($user) && isset($user["admin"]) && (int)$user["admin"] === 1;
if ($isAdminUser) {
  $adminLabel = __("nav_admin");
  $pendingCount = User::countUnapproved();
  try {
    require_once __DIR__ . '/../models/SupportConversation.php';
    $supportUnread = SupportConversation::countUnreadForAdmin();
  } catch (Throwable $e) {
    $supportUnread = 0;
  }
  $adminBadgeCount = $pendingCount + $supportUnread;
  if ($adminBadgeCount > 0) {
    $adminLabel .= ' <span class="ds-sidebar__badge">' . ($adminBadgeCount > 99 ? '99+' : (int)$adminBadgeCount) . '</span>';
  }
  $navbarItems[] = ["label" => $adminLabel, "url" => "/admin", "icon" => "cogs", "showOnlyLogged" => true, "allowHtml" => true, "id" => "nav-admin-link"];
}

$userTeamsList = [];
if (isset($user)) {
  require_once __DIR__ . '/../models/Team.php';
  $utResult = Team::listByUser($user["id"]);
  while ($utRow = $utResult->fetch_assoc()) {
    $userTeamsList[] = $utRow;
  }
}

$selectedTeamId = isset($_COOKIE['selected_team_id']) && $_COOKIE['selected_team_id'] !== '' ? (int)$_COOKIE['selected_team_id'] : null;
if ($selectedTeamId !== null && isset($user)) {
  $found = false;
  foreach ($userTeamsList as $ut) {
    if ((int)$ut['team_id'] === (int)$selectedTeamId) { $found = true; break; }
  }
  if (!$found) $selectedTeamId = null;
}
?>

<div class="ds-overlay" id="overlay" onclick="w3_close()"></div>

<nav id="navbar" class="ds-sidebar">
  <div class="ds-sidebar__brand">
    <a href="/" class="navbar-logo-link">
      <?php if (holiday_is_active()): ?><span class="ds-holiday-hat" aria-hidden="true"></span><?php endif; ?>
      <img src="/assets/images/logo-240.webp" srcset="/assets/images/logo-240.webp 240w, /assets/images/logo-480.webp 480w" sizes="120px" class="Logo" alt="Logo Piattaforma" width="1940" height="368" decoding="async">
    </a>
  </div>

  <div class="ds-sidebar__menu">
    <?php if (isset($user) && count($userTeamsList) > 0) { ?>
      <div class="ds-team-select">
        <label class="ds-label" style="display:block;margin-bottom:8px"><?= __('team_selector_label') ?></label>
        <select onchange="document.cookie='selected_team_id='+(this.value==='0'?'':this.value)+';path=/;max-age=31536000;SameSite=Lax';location.reload();" class="ds-select" style="width:100%">
          <option value="0" <?= $selectedTeamId === null ? 'selected' : '' ?>><?= __('team_selector_personal') ?></option>
          <?php foreach ($userTeamsList as $ut) { ?>
            <option value="<?= $ut['team_id'] ?>" <?= (int)$selectedTeamId === (int)$ut['team_id'] ? 'selected' : '' ?>><?= htmlspecialchars($ut['name']) ?></option>
          <?php } ?>
        </select>
      </div>
    <?php } ?>

    <?php foreach ($navbarItems as $navbarItem) {
      if (!$navbarItem["showOnlyLogged"] || isset($user)) { ?>
        <a<?= !empty($navbarItem["id"]) ? ' id="' . htmlspecialchars($navbarItem["id"]) . '"' : '' ?> href="<?= $navbarItem["url"] ?>" class="ds-sidebar__item <?php
            $navUrl = $navbarItem["url"];
            $isNavActive = $navUrl === "/" ? $pageURI === "/" : ($pageURI === $navUrl || str_starts_with($pageURI, $navUrl . "/"));
            if ($isNavActive) { echo "ds-sidebar__item--active"; }
          ?>">
          <i class="fas fa-<?= $navbarItem["icon"] ?> fa-fw"></i>
          <span class="navbar-item-label"><?= isset($navbarItem["allowHtml"]) && $navbarItem["allowHtml"] ? $navbarItem["label"] : htmlspecialchars($navbarItem["label"]) ?></span>
        </a>
      <?php } ?>
    <?php } ?>
  </div>

  <div class="ds-sidebar__user">
  <?php if (isset($user)) { ?>
    <a href="/settings" class="ds-sidebar__user-row<?= ($pageURI === '/settings' || $pageURI === '/settings.php') ? ' ds-sidebar__user-row--active' : '' ?>" aria-label="<?= htmlspecialchars(__('nav_settings'), ENT_QUOTES, 'UTF-8') ?>">
      <span class="ds-avatar"><?= render_user_avatar($user) ?></span>
      <div class="ds-sidebar__user-meta">
        <span class="ds-sidebar__user-name"><?= htmlspecialchars($user["username"]) ?></span>
      </div>
    </a>
    <form method="POST" action="/logout" style="margin:0">
      <?= csrf_field() ?>
      <button type="submit" class="ds-sidebar__logout" data-tippy-content="<?= __('nav_logout') ?>" style="cursor:pointer;font-family:inherit"><i class="fas fa-sign-out-alt"></i> <?= __('nav_logout') ?></button>
    </form>
  <?php } else { ?>
    <a href="/login" class="ds-btn ds-btn--primary ds-btn--md ds-btn--full"><?= __('nav_login') ?></a>
  <?php } ?>
  </div>
</nav>
