<?php
declare(strict_types=1);

return [
    // Public v1 API
    ['name' => 'api.v1.scores.create', 'methods' => ['POST'], 'path' => '/api/v1/scores', 'handler' => 'api/v1/scores/add.php'],
    ['name' => 'api.v1.scores.index', 'methods' => ['GET'], 'path' => '/api/v1/scores', 'handler' => 'api/v1/scores/list.php'],
    ['name' => 'api.v1.games.scores.create', 'methods' => ['POST'], 'path' => '/api/v1/games/{game}/scores', 'handler' => 'api/v1/scores/add.php', 'post' => ['game' => 'game'], 'strict_post' => ['game' => 'game']],
    ['name' => 'api.v1.games.scores.index', 'methods' => ['GET'], 'path' => '/api/v1/games/{game}/scores', 'handler' => 'api/v1/scores/list.php', 'get' => ['game' => 'game'], 'strict_get' => ['game' => 'game']],
    ['name' => 'api.v1.sync', 'methods' => ['POST'], 'path' => '/api/v1/sync', 'handler' => 'api/v1/sync.php'],
    ['name' => 'api.v1.players.logout', 'methods' => ['POST'], 'path' => '/api/v1/players/logout', 'handler' => 'api/v1/player-logout.php'],
    ['name' => 'api.v1.auth.discord.callback', 'methods' => ['GET'], 'path' => '/api/v1/auth/discord/callback', 'handler' => 'api/v1/gmi-login.php'],

    // Player auth (additive clean aliases; legacy .php paths stay canonical for SDKs)
    ['name' => 'player-auth.sessions.create', 'methods' => ['POST'], 'path' => '/player-auth/sessions', 'handler' => 'player-auth/login-start.php'],
    ['name' => 'player-auth.sessions.show', 'methods' => ['GET'], 'path' => '/player-auth/sessions/{token}', 'handler' => 'player-auth/check-session.php', 'get' => ['session' => 'token'], 'where' => ['token' => '[A-Za-z0-9._-]+']],
    ['name' => 'player-auth.tokens.show', 'methods' => ['GET'], 'path' => '/player-auth/tokens/{token}', 'handler' => 'player-auth/check-token.php', 'get' => ['token' => 'token'], 'where' => ['token' => '[A-Za-z0-9._~+=\/-]+']],
    ['name' => 'player-auth.discord.login', 'methods' => ['GET'], 'path' => '/player-auth/discord/login', 'handler' => 'player-auth/discord/login.php'],
    ['name' => 'player-auth.discord.callback', 'methods' => ['GET'], 'path' => '/player-auth/discord/callback', 'handler' => 'player-auth/discord/callback.php'],

    // Support chat (public)
    ['name' => 'api.support.start', 'methods' => ['POST'], 'path' => '/api/support/start', 'handler' => 'api/support/start.php'],
    ['name' => 'api.support.messages', 'methods' => ['GET'], 'path' => '/api/support/messages', 'handler' => 'api/support/messages.php'],
    ['name' => 'api.support.send', 'methods' => ['POST'], 'path' => '/api/support/send', 'handler' => 'api/support/send.php'],
    ['name' => 'api.support.read', 'methods' => ['POST'], 'path' => '/api/support/read', 'handler' => 'api/support/read.php'],

    // Support chat (internal)
    ['name' => 'api.internal.support.list', 'methods' => ['GET'], 'path' => '/api/internal/support/list', 'handler' => 'api/internal/support/list.php'],
    ['name' => 'api.internal.support.messages', 'methods' => ['GET'], 'path' => '/api/internal/support/messages', 'handler' => 'api/internal/support/messages.php'],
    ['name' => 'api.internal.support.read', 'methods' => ['POST'], 'path' => '/api/internal/support/read', 'handler' => 'api/internal/support/read.php'],
    ['name' => 'api.internal.support.reply', 'methods' => ['POST'], 'path' => '/api/internal/support/reply', 'handler' => 'api/internal/support/reply.php'],
    ['name' => 'api.internal.support.status', 'methods' => ['POST'], 'path' => '/api/internal/support/status', 'handler' => 'api/internal/support/status.php'],
    ['name' => 'api.internal.support.unread', 'methods' => ['GET'], 'path' => '/api/internal/support/unread', 'handler' => 'api/internal/support/unread.php'],
    ['name' => 'api.internal.admin.errors', 'methods' => ['GET'], 'path' => '/api/internal/admin/errors', 'handler' => 'api/internal/admin/api-errors.php'],
    ['name' => 'api.internal.games.player-auth', 'methods' => ['POST'], 'path' => '/api/internal/games/{id}/player-auth', 'handler' => 'api/internal/games/toggle-player-auth.php', 'post' => ['id' => 'id']],

    // Tutorial progress (JSON, authenticated)
    ['name' => 'api.tutorial-progress', 'methods' => ['POST'], 'path' => '/api/tutorial-progress', 'handler' => 'api/tutorial-progress.php'],
];
