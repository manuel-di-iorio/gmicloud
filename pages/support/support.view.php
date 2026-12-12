<?php
require_once(__DIR__ . "/../../lib/support.php");
$supportCsrf = csrf_token();
$supportLogo = "/" . ltrim((string)($config["logo"] ?? "assets/images/logo.svg"), "/");
$supportTotalPages = max(1, (int)ceil($supportTotalConversations / $supportPerPage));
$supportBaseQuery = $_GET;
unset($supportBaseQuery["page"], $supportBaseQuery["conversation"], $supportBaseQuery["ajax"]);
$supportBaseQuery["tab"] = "support";

$supportStatusLabels = [
  "all" => "All",
  "open" => "Open",
  "unread" => "Unread",
  "closed" => "Closed",
];

$supportName = function (array $row): string {
  $name = trim((string)($row["username"] ?? ""));
  if ($name === "") $name = trim((string)($row["guest_name"] ?? ""));
  if ($name === "") $name = "Guest";
  return $name;
};

$supportStatusBadge = function (string $status): string {
  if ($status === "closed") {
    return ui_badge("Closed", "default", ["icon" => "fas fa-lock"]);
  }
  if ($status === "pending") {
    return ui_badge("Pending", "warning", ["icon" => "fas fa-clock"]);
  }
  return ui_badge("Open", "success", ["icon" => "fas fa-circle"]);
};
?>

<div id="support-admin"
     data-csrf="<?= htmlspecialchars($supportCsrf, ENT_QUOTES, "UTF-8") ?>"
     data-conversation="<?= $supportSelected ? (int)$supportSelected["id"] : 0 ?>"
     data-last-id="<?= !empty($supportMessages) ? (int)$supportMessages[count($supportMessages) - 1]["id"] : 0 ?>"
     data-name="<?= $supportSelected ? htmlspecialchars($supportName($supportSelected), ENT_QUOTES, "UTF-8") : "" ?>"
     data-team-label="Staff"
     data-logo="<?= htmlspecialchars($supportLogo, ENT_QUOTES, "UTF-8") ?>"
     data-empty-label="No messages">

  <div class="ds-support-admin">
    <aside class="ds-support-admin__list">
      <form class="ds-support-admin__toolbar" method="get" action="/admin.php">
        <input type="hidden" name="tab" value="support">
        <input type="hidden" name="status" value="<?= htmlspecialchars($supportStatus) ?>">
        <div class="ds-support-admin__search">
          <?= ui_input("search", [
            "placeholder" => "Search by name...",
            "value" => $supportSearch,
          ]) ?>
        </div>
        <div class="ds-support-admin__filters">
          <?php foreach ($supportStatusLabels as $key => $label) {
            $query = $supportBaseQuery;
            $query["status"] = $key;
            $url = "/admin.php?" . http_build_query($query);
          ?>
            <a href="<?= htmlspecialchars($url) ?>"
               class="ds-btn ds-btn--sm <?= $supportStatus === $key ? "ds-btn--primary" : "ds-btn--ghost" ?>">
              <?= htmlspecialchars($label) ?>
            </a>
          <?php } ?>
        </div>
        <?= ui_button("Search", "primary", "sm", [
          "type" => "submit",
          "icon" => "fas fa-search",
          "full" => true,
        ]) ?>
      </form>

      <div class="ds-support-admin__list-scroll">
        <?php if (empty($supportConversations)) { ?>
          <div class="ds-support-admin__empty">
            <?= ui_empty_state("No conversations", [
              "icon" => "fas fa-inbox",
              "description" => "New requests will appear here.",
            ]) ?>
          </div>
        <?php } else { ?>
          <?php foreach ($supportConversations as $conversation) {
            $conversationId = (int)$conversation["id"];
            $isActive = $supportSelected && (int)$supportSelected["id"] === $conversationId;
            $query = $supportBaseQuery;
            $query["conversation"] = $conversationId;
            $url = "/admin.php?" . http_build_query($query);
            $avatarUrl = user_avatar_url($conversation);
            $preview = trim((string)($conversation["last_body"] ?? ""));
            if ($preview === "") $preview = "No messages";
            $preview = mb_substr($preview, 0, 90);
            $unread = (int)($conversation["admin_unread_count"] ?? 0);
            $lastAt = (string)($conversation["last_message_created"] ?? $conversation["created_at"] ?? "");
          ?>
            <a href="<?= htmlspecialchars($url) ?>"
               class="ds-support-admin__conv<?= $isActive ? " is-active" : "" ?>">
              <span class="ds-support-admin__conv-avatar">
                <?php if ($avatarUrl) { ?>
                  <img src="<?= htmlspecialchars($avatarUrl) ?>" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer">
                <?php } else { ?>
                  <i class="fas fa-user"></i>
                <?php } ?>
              </span>
              <span class="ds-support-admin__conv-main">
                <span class="ds-support-admin__conv-name">
                  <?= htmlspecialchars($supportName($conversation)) ?>
                  <?php if (empty($conversation["user_id"])) { ?>
                    <?= ui_badge("Guest", "default") ?>
                  <?php } ?>
                </span>
                <span class="ds-support-admin__conv-preview"><?= htmlspecialchars($preview) ?></span>
              </span>
              <span class="ds-support-admin__conv-meta">
                <?php if ($lastAt) { ?>
                  <span><?= htmlspecialchars(date("d/m H:i", strtotime($lastAt))) ?></span>
                <?php } ?>
                <?php if ($unread > 0) { ?>
                  <span class="ds-badge ds-badge--danger"><?= $unread > 99 ? "99+" : $unread ?></span>
                <?php } ?>
              </span>
            </a>
          <?php } ?>
        <?php } ?>
      </div>

      <?php if ($supportTotalPages > 1) { ?>
        <div class="ds-support-admin__pagination">
          <?= ui_paginator($supportPage, $supportTotalPages, [
            "url" => "/admin.php?" . http_build_query($supportBaseQuery) . "&page={page}",
            "prevLabel" => "Previous",
            "nextLabel" => "Next",
          ]) ?>
        </div>
      <?php } ?>
    </aside>

    <section class="ds-support-admin__thread">
      <?php if (!$supportSelected) { ?>
        <div class="ds-support-admin__empty">
          <?= ui_empty_state("Select a conversation", [
            "icon" => "fas fa-comments",
            "description" => "Pick a chat from the list to read and reply.",
          ]) ?>
        </div>
      <?php } else {
        $selectedName = $supportName($supportSelected);
        $selectedStatus = (string)$supportSelected["status"];
      ?>
        <header class="ds-support-admin__thread-header">
          <div class="ds-support-admin__thread-title">
            <span class="ds-support-admin__conv-avatar">
              <?php $selectedAvatar = user_avatar_url($supportSelected); ?>
              <?php if ($selectedAvatar) { ?>
                <img src="<?= htmlspecialchars($selectedAvatar) ?>" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer">
              <?php } else { ?>
                <i class="fas fa-user"></i>
              <?php } ?>
            </span>
            <span>
              <?= htmlspecialchars($selectedName) ?>
              <?= $supportStatusBadge($selectedStatus) ?>
              <?php if (!empty($supportSelected["user_id"])) { ?>
                <?= ui_badge("Registered", "primary") ?>
              <?php } else { ?>
                <?= ui_badge("Guest", "default") ?>
              <?php } ?>
            </span>
          </div>
          <div class="ds-support-admin__thread-actions">
            <span class="text-xs text-[var(--ds-color-content-muted)]">
              #<?= (int)$supportSelected["id"] ?>
            </span>
            <?= ui_button("Mark as read", "ghost", "sm", [
              "icon" => "fas fa-check",
              "attrs" => ["id" => "support-mark-read", "type" => "button"],
            ]) ?>
            <?= ui_button(
              $selectedStatus === "closed" ? "Reopen" : "Close",
              $selectedStatus === "closed" ? "secondary" : "danger",
              "sm",
              [
                "icon" => $selectedStatus === "closed" ? "fas fa-lock-open" : "fas fa-lock",
                "attrs" => [
                  "id" => "support-toggle-status",
                  "type" => "button",
                  "data-status" => $selectedStatus === "closed" ? "open" : "closed",
                ],
              ]
            ) ?>
          </div>
        </header>

        <div class="ds-support-admin__thread-body" id="support-admin-messages" aria-live="polite">
          <?php if (empty($supportMessages)) { ?>
            <p class="ds-support-admin__placeholder">No messages</p>
          <?php } else { ?>
            <?php $lastDay = ""; ?>
            <?php foreach ($supportMessages as $message) {
              $isAdminMessage = $message["sender"] === "admin";
              $day = date("d/m/Y", strtotime($message["created_at"]));
              if ($day !== $lastDay) {
                $lastDay = $day;
                echo '<div class="ds-support__day">' . htmlspecialchars($day) . "</div>";
              }
              $author = $isAdminMessage
                ? "Staff"
                : $selectedName;
            ?>
              <div class="ds-support__msg <?= $isAdminMessage ? "ds-support__msg--admin" : "ds-support__msg--user" ?>"
                   data-id="<?= (int)$message["id"] ?>">
                <div class="ds-support__bubble"><?= support_render_body($message["body"]) ?></div>
                <div class="ds-support__meta">
                  <?php if ($isAdminMessage) { ?>
                    <img class="ds-support__staff-logo" src="<?= htmlspecialchars($supportLogo) ?>" alt="" aria-hidden="true">
                  <?php } ?>
                  <?= htmlspecialchars($author) ?> · <?= htmlspecialchars(date("H:i", strtotime($message["created_at"]))) ?>
                </div>
              </div>
            <?php } ?>
          <?php } ?>
        </div>

        <?php if ($selectedStatus === "closed") { ?>
          <div class="ds-support-admin__closed">
            <i class="fas fa-lock"></i> This conversation is closed. Reopen it to reply.
          </div>
        <?php } else { ?>
          <form class="ds-support-admin__composer" id="support-admin-form">
            <?= ui_input("support_reply", [
              "type" => "textarea",
              "placeholder" => "Write a reply...",
              "class" => "ds-textarea",
            ]) ?>
            <?= ui_button("Reply", "primary", "md", [
              "icon" => "fas fa-paper-plane",
              "type" => "submit",
              "attrs" => ["id" => "support-admin-send"],
            ]) ?>
          </form>
        <?php } ?>
      <?php } ?>
    </section>
  </div>
</div>

<?php require_once("pages/support/support.script.php"); ?>
