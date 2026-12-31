<?php
declare(strict_types=1);

$adminTabs = ['support', 'users', 'games', 'players', 'scores', 'analytics', 'api-calls', 'migrate'];

return [
    // Public pages
    ['name' => 'home.landing', 'methods' => ['GET'], 'path' => '/', 'handler' => 'app/Pages/landing.php'],
    ['name' => 'home.dashboard', 'methods' => ['GET'], 'path' => '/home', 'handler' => 'home.php'],
    ['name' => 'auth.login', 'methods' => ['GET'], 'path' => '/login', 'handler' => 'login.php'],
    ['name' => 'auth.logout', 'methods' => ['POST'], 'path' => '/logout', 'handler' => 'logout.php'],
    ['name' => 'approval', 'methods' => ['GET'], 'path' => '/approval', 'handler' => 'approval.php'],
    ['name' => 'support', 'methods' => ['GET'], 'path' => '/support', 'handler' => 'support.php'],
    ['name' => 'documentation', 'methods' => ['GET'], 'path' => '/documentation', 'handler' => 'documentation.php'],

    // Machine-readable API documentation
    ['name' => 'openapi.json', 'methods' => ['GET'], 'path' => '/openapi.json', 'handler' => 'openapi.php'],
    ['name' => 'docs.api', 'methods' => ['GET'], 'path' => '/docs/api', 'handler' => 'api-docs.php'],
    ['name' => 'docs.api.guide', 'methods' => ['GET'], 'path' => '/docs/api/{guide}', 'handler' => 'api-guide.php', 'get' => ['guide' => 'guide'], 'where' => ['guide' => '[a-z][a-z0-9-]*'], 'allow' => ['guide' => ['agent-quickstart', 'authentication', 'tokens', 'storage']]],
    ['name' => 'llms.txt', 'methods' => ['GET'], 'path' => '/llms.txt', 'handler' => 'llms.php'],
    ['name' => 'llms-full.txt', 'methods' => ['GET'], 'path' => '/llms-full.txt', 'handler' => 'llms.php'],
    ['name' => 'achievements', 'methods' => ['GET'], 'path' => '/achievements', 'handler' => 'achievements.php'],
    ['name' => 'privacy', 'methods' => ['GET'], 'path' => '/privacy', 'handler' => 'privacy.php'],
    ['name' => 'terms', 'methods' => ['GET'], 'path' => '/terms', 'handler' => 'terms.php'],
    ['name' => 'cookie', 'methods' => ['GET'], 'path' => '/cookie', 'handler' => 'cookie.php'],
    ['name' => 'ui-kit', 'methods' => ['GET'], 'path' => '/ui-kit', 'handler' => 'ui-kit.php'],
    ['name' => 'switch-lang', 'methods' => ['GET'], 'path' => '/switch-lang', 'handler' => 'switch-lang.php'],
    ['name' => 'hero-scores', 'methods' => ['GET', 'POST'], 'path' => '/hero-scores', 'handler' => 'hero-scores.php'],
    ['name' => 'not-found', 'methods' => ['GET'], 'path' => '/404', 'handler' => '404.php', 'status' => 404],

    // Games
    ['name' => 'games.index', 'methods' => ['GET'], 'path' => '/games', 'handler' => 'games.php'],
    ['name' => 'games.create', 'methods' => ['GET', 'POST'], 'path' => '/games/new', 'handler' => 'add-game.php'],
    ['name' => 'games.show', 'methods' => ['GET'], 'path' => '/games/{id}', 'handler' => 'game.php', 'get' => ['id' => 'id']],
    ['name' => 'games.players', 'methods' => ['GET'], 'path' => '/games/{id}/players', 'handler' => 'game.php', 'get' => ['id' => 'id'], 'query' => ['tab' => 'players']],
    ['name' => 'games.leaderboards', 'methods' => ['GET'], 'path' => '/games/{id}/leaderboards', 'handler' => 'leaderboards.php', 'get' => ['game_id' => 'id']],
    ['name' => 'games.leaderboards.create', 'methods' => ['GET', 'POST'], 'path' => '/games/{id}/leaderboards/new', 'handler' => 'add-leaderboard.php', 'get' => ['game_id' => 'id']],
    ['name' => 'games.leaderboards.edit', 'methods' => ['GET', 'POST'], 'path' => '/games/{id}/leaderboards/{lb}/edit', 'handler' => 'edit-leaderboard.php', 'get' => ['leaderboard_id' => 'lb']],
    ['name' => 'games.leaderboards.delete', 'methods' => ['POST'], 'path' => '/games/{id}/leaderboards/{lb}/delete', 'handler' => 'delete-leaderboard.php', 'post' => ['game_id' => 'id', 'leaderboard_id' => 'lb']],
    ['name' => 'games.scores', 'methods' => ['GET'], 'path' => '/games/{id}/scores', 'handler' => 'game-scores.php', 'get' => ['id' => 'id']],
    ['name' => 'games.leaderboards.scores', 'methods' => ['GET'], 'path' => '/games/{id}/leaderboards/{lb}/scores', 'handler' => 'game-scores.php', 'get' => ['id' => 'id', 'leaderboard_id' => 'lb']],
    ['name' => 'games.scores.add', 'methods' => ['POST'], 'path' => '/games/{id}/scores', 'handler' => 'game-scores-add.php', 'get' => ['id' => 'id']],
    ['name' => 'games.scores.clear', 'methods' => ['POST'], 'path' => '/games/{id}/scores/clear', 'handler' => 'game-scores-clear.php', 'post' => ['id' => 'id']],
    ['name' => 'games.scores.delete-batch', 'methods' => ['POST'], 'path' => '/games/{id}/scores/delete-batch', 'handler' => 'game-scores-delete-batch.php', 'get' => ['id' => 'id'], 'post' => ['game_id' => 'id']],
    ['name' => 'games.scores.export', 'methods' => ['GET', 'POST'], 'path' => '/games/{id}/scores/export', 'handler' => 'game-scores-export.php', 'get' => ['id' => 'id']],
    ['name' => 'games.scores.import', 'methods' => ['GET', 'POST'], 'path' => '/games/{id}/scores/import', 'handler' => 'game-scores-import.php', 'get' => ['id' => 'id']],
    ['name' => 'games.scores.edit', 'methods' => ['POST'], 'path' => '/games/{id}/scores/{scoreId}/edit', 'handler' => 'game-scores-edit.php', 'post' => ['score_id' => 'scoreId', 'game_id' => 'id']],
    ['name' => 'games.scores.ban-player', 'methods' => ['POST'], 'path' => '/games/{id}/scores/{scoreId}/ban-player', 'handler' => 'game-scores-ban-player.php', 'post' => ['id' => 'scoreId', 'game' => 'id']],
    ['name' => 'games.scores.delete', 'methods' => ['POST', 'DELETE'], 'path' => '/games/{id}/scores/{scoreId}', 'handler' => 'game-scores-delete.php', 'post' => ['id' => 'scoreId', 'game' => 'id']],
    ['name' => 'games.storage', 'methods' => ['GET'], 'path' => '/games/{id}/storage', 'handler' => 'game.php', 'get' => ['id' => 'id'], 'query' => ['tab' => 'storage']],
    ['name' => 'games.storage.save', 'methods' => ['POST'], 'path' => '/games/{id}/storage', 'handler' => 'game-storage-save.php', 'get' => ['id' => 'id']],
    ['name' => 'games.storage.delete', 'methods' => ['POST'], 'path' => '/games/{id}/storage/{key}/delete', 'handler' => 'game-storage-delete.php', 'post' => ['id' => 'id', 'key' => 'key'], 'where' => ['key' => '[A-Za-z0-9_][A-Za-z0-9._:-]{0,63}']],
    ['name' => 'games.player-storage.delete', 'methods' => ['POST'], 'path' => '/games/{id}/player-storage/delete', 'handler' => 'game-player-storage-delete.php', 'post' => ['game_id' => 'id']],
    ['name' => 'games.bans', 'methods' => ['GET'], 'path' => '/games/{id}/bans', 'handler' => 'game-bans.php', 'get' => ['id' => 'id']],
    ['name' => 'games.bans.add', 'methods' => ['POST'], 'path' => '/games/{id}/bans', 'handler' => 'game-ban-add.php', 'post' => ['game_id' => 'id']],
    ['name' => 'games.bans.remove', 'methods' => ['POST'], 'path' => '/games/{id}/bans/remove', 'handler' => 'game-bans-remove.php', 'post' => ['game_id' => 'id']],
    ['name' => 'games.rename', 'methods' => ['POST'], 'path' => '/games/{id}/rename', 'handler' => 'game-rename.php', 'get' => ['id' => 'id']],
    ['name' => 'games.regenerate-secret', 'methods' => ['POST'], 'path' => '/games/{id}/regenerate-secret', 'handler' => 'game-regenerate-secret.php', 'post' => ['id' => 'id']],
    ['name' => 'games.delete', 'methods' => ['POST', 'DELETE'], 'path' => '/games/{id}', 'handler' => 'delete-game.php', 'post' => ['id' => 'id']],
    ['name' => 'games.move', 'methods' => ['GET', 'POST'], 'path' => '/games/{id}/move', 'handler' => 'team-move-game.php', 'get' => ['id' => 'id']],

    // Teams
    ['name' => 'teams.index', 'methods' => ['GET'], 'path' => '/teams', 'handler' => 'teams.php'],
    ['name' => 'teams.create', 'methods' => ['GET', 'POST'], 'path' => '/teams/new', 'handler' => 'add-team.php'],
    ['name' => 'teams.show', 'methods' => ['GET'], 'path' => '/teams/{id}', 'handler' => 'team.php', 'get' => ['id' => 'id']],
    ['name' => 'teams.members', 'methods' => ['GET'], 'path' => '/teams/{id}/members', 'handler' => 'team.php', 'get' => ['id' => 'id'], 'query' => ['tab' => 'members']],
    ['name' => 'teams.members.add', 'methods' => ['POST'], 'path' => '/teams/{id}/members', 'handler' => 'team-members.php', 'get' => ['id' => 'id']],
    ['name' => 'teams.members.remove', 'methods' => ['POST'], 'path' => '/teams/{id}/members/{userId}/remove', 'handler' => 'team-members-remove.php', 'post' => ['id' => 'id', 'user_id' => 'userId']],
    ['name' => 'teams.settings', 'methods' => ['GET'], 'path' => '/teams/{id}/settings', 'handler' => 'team.php', 'get' => ['id' => 'id'], 'query' => ['tab' => 'config']],
    ['name' => 'teams.settings.save', 'methods' => ['POST', 'DELETE'], 'path' => '/teams/{id}/settings', 'handler' => 'team-settings.php', 'get' => ['id' => 'id']],

    // Settings
    ['name' => 'settings.index', 'methods' => ['GET'], 'path' => '/settings', 'handler' => 'settings.php'],
    ['name' => 'settings.api-tokens.create', 'methods' => ['POST'], 'path' => '/settings/api-tokens', 'handler' => 'settings-api-token-create.php'],
    ['name' => 'settings.api-tokens.revoke', 'methods' => ['POST'], 'path' => '/settings/api-tokens/{id}/revoke', 'handler' => 'settings-api-token-revoke.php', 'post' => ['id' => 'id']],
    ['name' => 'settings.sessions.revoke', 'methods' => ['POST'], 'path' => '/settings/sessions/{id}/revoke', 'handler' => 'settings-session-revoke.php', 'post' => ['id' => 'id']],
    ['name' => 'settings.account.delete', 'methods' => ['POST', 'DELETE'], 'path' => '/settings/account/delete', 'handler' => 'settings-account-delete.php'],

    // Admin
    ['name' => 'admin.index', 'methods' => ['GET'], 'path' => '/admin', 'handler' => 'admin.php'],
    ['name' => 'admin.api-calls', 'methods' => ['GET', 'POST'], 'path' => '/admin/api-calls', 'handler' => 'admin.php', 'query' => ['tab' => 'api-calls']],
    ['name' => 'admin.api-errors.redirect', 'methods' => ['GET'], 'path' => '/admin/api-errors', 'handler' => 'admin.php'],
    ['name' => 'admin.users.toggle', 'methods' => ['POST'], 'path' => '/admin/users/{id}/toggle', 'handler' => 'admin-users-toggle.php', 'post' => ['id' => 'id']],
    ['name' => 'admin.players.toggle', 'methods' => ['POST'], 'path' => '/admin/players/{id}/toggle', 'handler' => 'admin-players-toggle.php', 'post' => ['id' => 'id']],
    ['name' => 'admin.scores.delete', 'methods' => ['POST'], 'path' => '/admin/scores/{id}/delete', 'handler' => 'admin-scores-delete.php', 'post' => ['id' => 'id']],
    ['name' => 'admin.scores.ban-player', 'methods' => ['POST'], 'path' => '/admin/scores/{id}/ban-player', 'handler' => 'admin-scores-ban-player.php', 'post' => ['id' => 'id']],
    ['name' => 'admin.locales', 'methods' => ['GET'], 'path' => '/admin/locales', 'handler' => 'admin-locales.php'],
    ['name' => 'admin.migrate.run', 'methods' => ['GET'], 'path' => '/admin/migrate/run', 'handler' => 'migrate.php'],
    ['name' => 'admin.sync-indexes', 'methods' => ['POST'], 'path' => '/admin/sync-indexes', 'handler' => 'sync-indexes.php'],
    ['name' => 'admin.tab', 'methods' => ['GET', 'POST'], 'path' => '/admin/{tab}', 'handler' => 'admin.php', 'get' => ['tab' => 'tab'], 'where' => ['tab' => '[a-z][a-z-]*'], 'allow' => ['tab' => $adminTabs]],
];
