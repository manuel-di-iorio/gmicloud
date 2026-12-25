<?php
declare(strict_types=1);

/**
 * Allowlist for proxy.php. Every PHP entry point under api/ must be listed
 * here, and no path outside api/ may be listed.
 */
return [
    'api/internal/admin/api-errors.php',
    'api/internal/games/toggle-player-auth.php',
    'api/internal/support/list.php',
    'api/internal/support/messages.php',
    'api/internal/support/read.php',
    'api/internal/support/reply.php',
    'api/internal/support/status.php',
    'api/internal/support/unread.php',
    'api/support/messages.php',
    'api/support/read.php',
    'api/support/send.php',
    'api/support/start.php',
    'api/tutorial-progress.php',
    'api/v1/add.php',
    'api/v1/games/analytics.php',
    'api/v1/games/ban.php',
    'api/v1/games/bans.php',
    'api/v1/games/index.php',
    'api/v1/games/leaderboard.php',
    'api/v1/games/leaderboards.php',
    'api/v1/games/show.php',
    'api/v1/gmi-login.php',
    'api/v1/list.php',
    'api/v1/player-logout.php',
    'api/v1/scores/add.php',
    'api/v1/scores/list.php',
    'api/v1/scores/manage.php',
    'api/v1/storage/game.php',
    'api/v1/storage/player.php',
    'api/v1/sync.php',
    'api/v1/tokens/renew.php',
];
