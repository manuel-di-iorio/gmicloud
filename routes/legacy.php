<?php
declare(strict_types=1);

$legacy = [
    // Public pages
    '/index.php' => ['route' => 'home.landing', 'handler' => 'app/Pages/landing.php'],
    '/home.php' => ['route' => 'home.dashboard'],
    '/login.php' => ['route' => 'auth.login'],
    '/logout.php' => ['route' => 'auth.logout'],
    '/approval.php' => ['route' => 'approval'],
    '/games.php' => ['route' => 'games.index'],
    '/add-game.php' => ['route' => 'games.create'],
    '/game.php' => [
        'route' => 'games.show',
        'params' => ['id' => 'id'],
        'tab_routes' => [
            'players' => 'games.players',
            'leaderboards' => 'games.leaderboards',
        ],
    ],
    '/leaderboards.php' => ['route' => 'games.leaderboards', 'params' => ['game_id' => 'id']],
    '/add-leaderboard.php' => ['route' => 'games.leaderboards.create', 'params' => ['game_id' => 'id']],
    '/edit-leaderboard.php' => [
        'route' => 'games.leaderboards.edit',
        'params' => ['id' => 'id', 'leaderboard_id' => 'lb'],
    ],
    '/delete-leaderboard.php' => ['route' => 'games.leaderboards.delete', 'redirect' => false],
    '/game-scores.php' => [
        'route' => 'games.scores',
        'params' => ['id' => 'id'],
        'variants' => [[
            'match' => ['leaderboard_id' => '/^\d+$/'],
            'route' => 'games.leaderboards.scores',
            'params' => ['id' => 'id', 'leaderboard_id' => 'lb'],
            'consume' => ['leaderboard_id'],
        ]],
    ],
    '/game-scores-add.php' => ['route' => 'games.scores.add', 'redirect' => false],
    '/game-scores-edit.php' => ['route' => 'games.scores.edit', 'redirect' => false],
    '/game-scores-delete.php' => ['route' => 'games.scores.delete', 'redirect' => false],
    '/delete-score.php' => ['redirect' => false],
    '/game-scores-clear.php' => ['route' => 'games.scores.clear', 'redirect' => false],
    '/game-scores-delete-batch.php' => ['route' => 'games.scores.delete-batch', 'redirect' => false],
    '/game-scores-ban-player.php' => ['route' => 'games.scores.ban-player', 'redirect' => false],
    '/game-scores-export.php' => ['route' => 'games.scores.export', 'params' => ['id' => 'id']],
    '/game-scores-import.php' => ['route' => 'games.scores.import', 'params' => ['id' => 'id']],
    '/game-bans.php' => ['route' => 'games.bans', 'params' => ['id' => 'id']],
    '/game-ban-add.php' => ['route' => 'games.bans.add', 'redirect' => false],
    '/game-bans-remove.php' => ['route' => 'games.bans.remove', 'redirect' => false],
    '/game-regenerate-secret.php' => ['route' => 'games.regenerate-secret', 'redirect' => false],
    '/game-rename.php' => ['route' => 'games.rename', 'redirect' => false],
    '/delete-game.php' => ['route' => 'games.delete', 'redirect' => false],
    '/team-move-game.php' => ['route' => 'games.move', 'params' => ['id' => 'id']],

    // Teams
    '/teams.php' => ['route' => 'teams.index'],
    '/add-team.php' => ['route' => 'teams.create'],
    '/team.php' => [
        'route' => 'teams.show',
        'params' => ['id' => 'id'],
        'tab_routes' => [
            'members' => 'teams.members',
            'config' => 'teams.settings',
        ],
    ],
    '/team-members.php' => ['route' => 'teams.members.add', 'redirect' => false],
    '/team-members-remove.php' => ['route' => 'teams.members.remove', 'redirect' => false],
    '/team-settings.php' => ['route' => 'teams.settings.save', 'redirect' => false],

    // Settings
    '/settings.php' => ['route' => 'settings.index'],
    '/settings-session-revoke.php' => ['route' => 'settings.sessions.revoke', 'redirect' => false],
    '/settings-account-delete.php' => ['route' => 'settings.account.delete', 'redirect' => false],

    // Admin
    '/admin.php' => [
        'route' => 'admin.index',
        'params' => ['tab' => 'tab'],
        'tab_routes' => [
            'support' => 'admin.tab',
            'users' => 'admin.tab',
            'games' => 'admin.tab',
            'players' => 'admin.tab',
            'scores' => 'admin.tab',
            'analytics' => 'admin.tab',
            'api-errors' => ['route' => 'admin.api-calls'],
            'api-calls' => ['route' => 'admin.api-calls'],
            'migrate' => 'admin.tab',
        ],
    ],
    '/admin-locales.php' => ['route' => 'admin.locales'],
    '/migrate.php' => ['route' => 'admin.migrate.run'],
    '/sync-indexes.php' => ['route' => 'admin.sync-indexes', 'redirect' => false],
    '/admin-users-toggle.php' => ['route' => 'admin.users.toggle', 'redirect' => false],
    '/admin-players-toggle.php' => ['route' => 'admin.players.toggle', 'redirect' => false],
    '/admin-scores-delete.php' => ['route' => 'admin.scores.delete', 'redirect' => false],
    '/admin-scores-ban-player.php' => ['route' => 'admin.scores.ban-player', 'redirect' => false],

    // Static / secondary pages
    '/support.php' => ['route' => 'support'],
    '/documentation.php' => ['route' => 'documentation'],
    '/achievements.php' => ['route' => 'achievements'],
    '/privacy.php' => ['route' => 'privacy'],
    '/terms.php' => ['route' => 'terms'],
    '/cookie.php' => ['route' => 'cookie'],
    '/ui-kit.php' => ['route' => 'ui-kit'],
    '/switch-lang.php' => ['route' => 'switch-lang'],
    '/hero-scores.php' => ['route' => 'hero-scores'],
];

// API and player-auth entry points are never redirected. They are normally
// served directly by Apache, but are registered here too for completeness.
$manifest = require ROOT_PATH . '/app/Api/legacy-manifest.php';
foreach ($manifest as $rel) {
    $legacy['/' . $rel] = ['redirect' => false];
}
foreach ([
    'player-auth/login-start.php',
    'player-auth/check-session.php',
    'player-auth/check-token.php',
    'player-auth/discord/login.php',
    'player-auth/discord/callback.php',
] as $rel) {
    $legacy['/' . $rel] = ['redirect' => false];
}

return $legacy;
