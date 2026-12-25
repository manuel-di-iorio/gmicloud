<?php
/**
 * Single source of truth for the public GMI Scores API contract.
 *
 * Used by:
 * - openapi.php (GET /openapi.json)
 * - llms.php (GET /llms.txt and /llms-full.txt endpoint index)
 * - scripts/validate-openapi.php and lib/tests.php (route coverage + shape checks)
 */
final class OpenApiSpec
{
    public const VERSION = '1.3.0';

    public static function build(?string $host = null): array
    {
        $host = rtrim((string)($host ?? ''), '/');
        $servers = [];
        if ($host !== '') {
            $servers[] = ['url' => $host, 'description' => 'Current environment'];
        }
        $servers[] = ['url' => 'https://gmicloud.altervista.org', 'description' => 'Production'];

        return [
            'openapi' => '3.1.0',
            'info' => [
                'title' => 'GMI Scores API',
                'version' => self::VERSION,
                'summary' => 'Score submission, leaderboards, player auth and account API tokens for GMI Scores.',
                'description' => "Public REST API for GMI Scores.\n\n"
                    . "- Game clients submit and read scores with a game hash: `sha1(signed_string + client_secret)`. Player names are Base64-encoded before signing and URL-encoded in forms/query strings; JSON bodies keep the raw Base64 value.\n"
                    . "- Player authentication uses the `/player-auth/*` flow and an opaque encrypted player token.\n"
                    . "- Account owners and team admins can manage their games and teams with API tokens created in `/settings` (`Authorization: Bearer gmi_...`). Tokens are hashed at rest, expire after at most 90 days and can be renewed with `POST /api/v1/tokens/renew`.\n\n"
                    . "Machine-readable companion documents: `/llms.txt`, `/llms-full.txt`, `/docs/api` (Swagger UI) and `/docs/api/*.md`. "
                    . "Legacy `.php` endpoints and `/api/internal/*` stay available for compatibility but are intentionally not part of this public specification.",
                'contact' => ['name' => 'GMI Cloud', 'url' => 'https://gmicloud.altervista.org/documentation'],
                'license' => ['name' => 'Proprietary'],
            ],
            'servers' => $servers,
            'tags' => [
                ['name' => 'Scores', 'description' => 'Score submission and leaderboard reads'],
                ['name' => 'Sync', 'description' => 'Offline operation batching'],
                ['name' => 'Player auth', 'description' => 'Player login flow and tokens'],
                ['name' => 'Games', 'description' => 'Account game management (Bearer API token)'],
                ['name' => 'Leaderboards', 'description' => 'Leaderboard management (Bearer API token)'],
                ['name' => 'Analytics', 'description' => 'Aggregate game statistics (Bearer API token)'],
                ['name' => 'Bans', 'description' => 'Player ban management (Bearer API token)'],
                ['name' => 'Teams', 'description' => 'Team and team member management (Bearer API token)'],
                ['name' => 'Tokens', 'description' => 'Account API token renewal'],
                ['name' => 'Storage', 'description' => 'Game Storage (global game settings keys) and Player Storage (per-player key-value data)'],
            ],
            'paths' => self::paths(),
            'components' => self::components(),
        ];
    }

    /**
     * Routes from routes/api.php that are intentionally outside the public spec.
     *
     * @return array<string, string> route name => reason
     */
    public static function excludedRouteNames(): array
    {
        return [
            'api.support.start' => 'Support chat widget, not part of the score API contract',
            'api.support.messages' => 'Support chat widget, not part of the score API contract',
            'api.support.send' => 'Support chat widget, not part of the score API contract',
            'api.support.read' => 'Support chat widget, not part of the score API contract',
            'api.internal.support.list' => 'Internal server-to-server endpoint',
            'api.internal.support.messages' => 'Internal server-to-server endpoint',
            'api.internal.support.read' => 'Internal server-to-server endpoint',
            'api.internal.support.reply' => 'Internal server-to-server endpoint',
            'api.internal.support.status' => 'Internal server-to-server endpoint',
            'api.internal.support.unread' => 'Internal server-to-server endpoint',
            'api.internal.admin.errors' => 'Internal admin endpoint',
            'api.internal.games.player-auth' => 'Internal admin endpoint',
            'api.tutorial-progress' => 'Dashboard onboarding helper',
        ];
    }

    private static function ref(string $schema): array
    {
        return ['$ref' => '#/components/schemas/' . $schema];
    }

    private static function json(string $schema, string $description = 'OK'): array
    {
        return [
            'description' => $description,
            'content' => [
                'application/json' => ['schema' => self::ref($schema)],
            ],
        ];
    }

    private static function err(string $description): array
    {
        return self::json('Error', $description);
    }

    private static function jsonBody(string $schema, string $description = 'Request body', array $extra = []): array
    {
        return array_merge([
            'required' => true,
            'description' => $description,
            'content' => [
                'application/json' => ['schema' => self::ref($schema)],
            ],
        ], $extra);
    }

    private static function formBody(array $properties, array $required = [], string $description = 'Form body'): array
    {
        $schema = ['type' => 'object', 'properties' => $properties];
        if ($required) {
            $schema['required'] = $required;
        }
        return [
            'required' => true,
            'description' => $description,
            'content' => [
                'application/x-www-form-urlencoded' => ['schema' => $schema],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function standardErrors(): array
    {
        return [
            '400' => self::err('Validation error'),
            '429' => ['$ref' => '#/components/responses/RateLimited'],
            '503' => ['$ref' => '#/components/responses/Maintenance'],
        ];
    }

    /** @return array<string, mixed> */
    private static function authErrors(): array
    {
        return [
            '401' => ['$ref' => '#/components/responses/Unauthorized'],
            '403' => ['$ref' => '#/components/responses/Forbidden'],
            '404' => ['$ref' => '#/components/responses/NotFound'],
        ];
    }

    private static function paths(): array
    {
        $bearer = [['bearerAuth' => []]];
        $optionalAuth = [[], ['bearerAuth' => []], ['playerToken' => []]];

        return [
            '/api/v1/scores' => [
                'get' => [
                    'tags' => ['Scores'],
                    'operationId' => 'listScores',
                    'summary' => 'List scores for a game',
                    'description' => "Returns paginated scores for a game/leaderboard.\n\n"
                        . "Without Authorization the existing public rules apply: games with player auth require `token`, private leaderboards require `hash=sha1(\"game=<game>&leaderboardId=<leaderboardId>\" + client_secret)`. The legacy `leaderboard_id` query field is still accepted; when used, sign it as `leaderboard_id=<id>`. "
                        . "With a valid Bearer token that has `scores:read` and access to the game (owner or team member), player auth and private leaderboard checks are skipped.",
                    'security' => $optionalAuth,
                    'parameters' => [
                        ['$ref' => '#/components/parameters/GameQuery'],
                        ['$ref' => '#/components/parameters/LeaderboardId'],
                        ['$ref' => '#/components/parameters/LegacyLeaderboardId'],
                        ['$ref' => '#/components/parameters/Tags'],
                        ['$ref' => '#/components/parameters/Page'],
                        ['$ref' => '#/components/parameters/Limit'],
                        ['$ref' => '#/components/parameters/Order'],
                        ['$ref' => '#/components/parameters/Player'],
                        ['$ref' => '#/components/parameters/IncludePlayer'],
                        ['$ref' => '#/components/parameters/StartTime'],
                        ['$ref' => '#/components/parameters/EndTime'],
                        ['$ref' => '#/components/parameters/Env'],
                        ['$ref' => '#/components/parameters/HashQuery'],
                        ['$ref' => '#/components/parameters/PlayerTokenQuery'],
                    ],
                    'responses' => array_merge([
                        '200' => self::json('ScoreList'),
                        '403' => self::err('Private leaderboard: invalid or missing hash (or insufficient token scope)'),
                        '404' => self::err('Game or leaderboard not found'),
                    ], self::standardErrors(), [
                        '401' => self::err('Player authentication required or invalid API token'),
                    ]),
                    'x-codeSamples' => [
                        ['lang' => 'cURL', 'label' => 'Public list', 'source' => "curl -G \"\$GMI_HOST/api/v1/scores\" \\\n  --data-urlencode \"game=12\" \\\n  --data-urlencode \"leaderboardId=42\" \\\n  --data-urlencode \"limit=10\""],
                        ['lang' => 'cURL', 'label' => 'Owner list with API token', 'source' => "curl -G \"\$GMI_HOST/api/v1/scores\" \\\n  -H \"Authorization: Bearer \$GMI_TOKEN\" \\\n  --data-urlencode \"game=12\" \\\n  --data-urlencode \"leaderboardId=42\""],
                    ],
                ],
                'post' => [
                    'tags' => ['Scores'],
                    'operationId' => 'submitScore',
                    'summary' => 'Submit a score',
                    'description' => "Signed game-client flow (form-urlencoded):\n\n"
                        . "1. Player name is UTF-8, trimmed (max 64 chars), encoded with standard Base64.\n"
                        . "2. Build the signed string with the **raw** Base64 value: `game=<game>[&leaderboardId=<id>][&tags=<tags>]&score=<score>&player=<base64 player>`. The legacy `leaderboard_id` field name is still accepted; when used, sign it as `leaderboard_id=<id>`.\n"
                        . "3. `hash = sha1(signed_string + client_secret)` (lowercase hex).\n"
                        . "4. URL-encode the Base64 player in the form body (for example `fn5+` becomes `fn5%2B`).\n\n"
                        . "Management flow: with a Bearer token that has `scores:write` and write access to the game, send JSON or form data with a plain `player` name, `score` and optional `leaderboardId` (legacy alias: `leaderboard_id`), `tags`, `data`, `insertMode`, `env`. No hash is needed in this mode.",
                    'security' => [[], ['bearerAuth' => []], ['playerToken' => []]],
                    'requestBody' => [
                        'required' => true,
                        'content' => [
                            'application/x-www-form-urlencoded' => [
                                'schema' => self::ref('ScoreSubmitRequest'),
                                'examples' => [
                                    'signed' => [
                                        'summary' => 'Signed score submission',
                                        'value' => [
                                            'game' => 12,
                                            'leaderboardId' => 42,
                                            'score' => 1337,
                                            'player' => 'fn5+',
                                            'hash' => '<sha1(signed_string + client_secret)>',
                                        ],
                                    ],
                                    'owner' => [
                                        'summary' => 'Owner submission with API token (plain player name)',
                                        'value' => ['game' => 12, 'player' => 'Player One', 'score' => 1337, 'leaderboardId' => 42],
                                    ],
                                ],
                            ],
                            'application/json' => [
                                'schema' => self::ref('ScoreSubmitRequest'),
                                'examples' => [
                                    'owner' => [
                                        'summary' => 'Owner submission with API token',
                                        'value' => ['player' => 'Player One', 'score' => 1337, 'leaderboardId' => 42, 'env' => 'test'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                    'responses' => array_merge([
                        '200' => self::json('ScoreSubmitResponse'),
                    ], self::standardErrors(), [
                        '401' => self::err('InvalidHashError, player authentication required or invalid API token'),
                        '403' => self::err('Player banned, insufficient scope or game access denied'),
                        '404' => self::err('Game or leaderboard not found'),
                    ]),
                    'x-codeSamples' => [
                        ['lang' => 'cURL', 'label' => 'Owner submission with API token', 'source' => "curl -X POST \"\$GMI_HOST/api/v1/scores\" \\\n  -H \"Authorization: Bearer \$GMI_TOKEN\" \\\n  -H \"Content-Type: application/json\" \\\n  -d '{\"game\":12,\"player\":\"Player One\",\"score\":1337,\"env\":\"test\"}'"],
                    ],
                ],
            ],

            '/api/v1/games/{game}/scores' => [
                'get' => [
                    'tags' => ['Scores'],
                    'operationId' => 'listGameScores',
                    'summary' => 'List scores for a game (path parameter alias)',
                    'description' => 'Same as `GET /api/v1/scores?game={game}`. A conflicting `game` query parameter returns 400.',
                    'security' => $optionalAuth,
                    'parameters' => [
                        ['$ref' => '#/components/parameters/GamePath'],
                        ['$ref' => '#/components/parameters/LeaderboardId'],
                        ['$ref' => '#/components/parameters/LegacyLeaderboardId'],
                        ['$ref' => '#/components/parameters/Tags'],
                        ['$ref' => '#/components/parameters/Page'],
                        ['$ref' => '#/components/parameters/Limit'],
                        ['$ref' => '#/components/parameters/Order'],
                        ['$ref' => '#/components/parameters/Player'],
                        ['$ref' => '#/components/parameters/IncludePlayer'],
                        ['$ref' => '#/components/parameters/StartTime'],
                        ['$ref' => '#/components/parameters/EndTime'],
                        ['$ref' => '#/components/parameters/Env'],
                        ['$ref' => '#/components/parameters/HashQuery'],
                        ['$ref' => '#/components/parameters/PlayerTokenQuery'],
                    ],
                    'responses' => array_merge([
                        '200' => self::json('ScoreList'),
                        '403' => self::err('Private leaderboard: invalid or missing hash'),
                        '404' => self::err('Game or leaderboard not found'),
                    ], self::standardErrors(), [
                        '401' => self::err('Player authentication required or invalid API token'),
                    ]),
                ],
                'post' => [
                    'tags' => ['Scores'],
                    'operationId' => 'submitGameScore',
                    'summary' => 'Submit a score for a game (path parameter alias)',
                    'description' => 'Same as `POST /api/v1/scores` with `game` taken from the path. A conflicting `game` form field returns 400.',
                    'security' => [[], ['bearerAuth' => []], ['playerToken' => []]],
                    'parameters' => [['$ref' => '#/components/parameters/GamePath']],
                    'requestBody' => [
                        'required' => true,
                        'content' => [
                            'application/x-www-form-urlencoded' => ['schema' => self::ref('ScoreSubmitRequest')],
                            'application/json' => ['schema' => self::ref('ScoreSubmitRequest')],
                        ],
                    ],
                    'responses' => array_merge([
                        '200' => self::json('ScoreSubmitResponse'),
                    ], self::standardErrors(), [
                        '401' => self::err('InvalidHashError, player authentication required or invalid API token'),
                        '403' => self::err('Player banned, insufficient scope or game access denied'),
                        '404' => self::err('Game or leaderboard not found'),
                    ]),
                ],
            ],

            '/api/v1/games/{game}/scores/{score}' => [
                'patch' => [
                    'tags' => ['Scores'],
                    'operationId' => 'updateScore',
                    'summary' => 'Edit a score (scores:write)',
                    'description' => 'Owner or team admin only. IP and sign are preserved.',
                    'security' => $bearer,
                    'parameters' => [
                        ['$ref' => '#/components/parameters/GamePath'],
                        ['$ref' => '#/components/parameters/ScorePath'],
                    ],
                    'requestBody' => self::jsonBody('ScoreUpdateRequest', 'Fields to update'),
                    'responses' => array_merge([
                        '200' => self::json('ScoreItemResponse'),
                    ], self::authErrors(), self::standardErrors()),
                ],
                'delete' => [
                    'tags' => ['Scores'],
                    'operationId' => 'deleteScore',
                    'summary' => 'Delete a score (scores:write)',
                    'description' => 'Destructive action. Requires `confirm: "DELETE"` in the JSON/form body. Audited.',
                    'security' => $bearer,
                    'parameters' => [
                        ['$ref' => '#/components/parameters/GamePath'],
                        ['$ref' => '#/components/parameters/ScorePath'],
                    ],
                    'requestBody' => self::jsonBody('ConfirmDeleteRequest', 'Explicit confirmation: {"confirm":"DELETE"}'),
                    'responses' => array_merge([
                        '200' => self::json('MessageResponse'),
                    ], self::authErrors(), self::standardErrors()),
                ],
            ],

            '/api/v1/sync' => [
                'post' => [
                    'tags' => ['Sync'],
                    'operationId' => 'syncOperations',
                    'summary' => 'Apply a batch of offline operations',
                    'description' => "JSON body with at most 20 operations. `score.submit` is the supported type. `op_id` is idempotent: an already applied operation returns `duplicate` with the cached result. Player names are raw Base64 in JSON payloads (no percent-encoding).",
                    'security' => [[], ['playerToken' => []]],
                    'requestBody' => self::jsonBody('SyncRequest'),
                    'responses' => array_merge([
                        '200' => self::json('SyncResponse'),
                    ], self::standardErrors()),
                ],
            ],

            '/api/v1/storage/game' => [
                'get' => [
                    'tags' => ['Storage'],
                    'operationId' => 'getGameStorage',
                    'summary' => 'Read global game settings keys (Game Storage)',
                    'description' => "Without Authorization the endpoint returns only public keys, so game clients can read settings with the game id. With a Bearer token that has `storage:read` and access to the game (owner or team member) it returns all keys, private keys included.\n\nUse the optional `key` query parameter to read a single key.",
                    'security' => [[], ['bearerAuth' => []]],
                    'parameters' => [
                        ['$ref' => '#/components/parameters/GameQuery'],
                        ['$ref' => '#/components/parameters/StorageKeyQuery'],
                    ],
                    'responses' => array_merge([
                        '200' => self::json('GameStorageList'),
                    ], self::authErrors(), self::standardErrors()),
                    'x-codeSamples' => [
                        ['lang' => 'cURL', 'label' => 'Public keys (game client)', 'source' => "curl -G \"\$GMI_HOST/api/v1/storage/game\" --data-urlencode \"game=12\""],
                        ['lang' => 'cURL', 'label' => 'All keys with API token', 'source' => "curl -G \"\$GMI_HOST/api/v1/storage/game\" \\\n  -H \"Authorization: Bearer \$GMI_TOKEN\" \\\n  --data-urlencode \"game=12\""],
                    ],
                ],
                'put' => [
                    'tags' => ['Storage'],
                    'operationId' => 'setGameStorageKey',
                    'summary' => 'Create or update a global game setting key (storage:write)',
                    'description' => 'Owner or team admin. `value` can be any JSON value in a JSON body (object, array, string, number, boolean, null); in a form body it is stored as a string. New keys are public unless `is_public` is false. Updating a key increments `version` and keeps the current visibility when `is_public` is omitted. Maximum 64 KB per value and 200 keys per game.',
                    'security' => $bearer,
                    'requestBody' => self::jsonBody('GameStorageSetRequest'),
                    'responses' => array_merge([
                        '200' => self::json('GameStorageItemResponse'),
                    ], self::authErrors(), self::standardErrors()),
                    'x-codeSamples' => [
                        ['lang' => 'cURL', 'label' => 'Set a public key with API token', 'source' => "curl -X PUT \"\$GMI_HOST/api/v1/storage/game\" \\\n  -H \"Authorization: Bearer \$GMI_TOKEN\" \\\n  -H \"Content-Type: application/json\" \\\n  -d '{\"game\":12,\"key\":\"season\",\"value\":{\"id\":3,\"active\":true},\"is_public\":true}'"],
                    ],
                ],
                'delete' => [
                    'tags' => ['Storage'],
                    'operationId' => 'deleteGameStorageKey',
                    'summary' => 'Delete a global game setting key (storage:write)',
                    'description' => 'Destructive action. Requires `confirm` equal to the key name. Audited.',
                    'security' => $bearer,
                    'requestBody' => self::jsonBody('GameStorageDeleteRequest'),
                    'responses' => array_merge([
                        '200' => self::json('MessageResponse'),
                    ], self::authErrors(), self::standardErrors()),
                ],
            ],

            '/api/v1/storage/player' => [
                'get' => [
                    'tags' => ['Storage'],
                    'operationId' => 'getPlayerStorage',
                    'summary' => 'Read a player storage (Player Storage)',
                    'description' => 'Game clients send the player `token` (query or JSON/form body) and read their own keys for the game. With a Bearer token that has `storage:read` and access to the game, send `player_id` to read any player keys. Banned players receive 403 AuthorizationError. Maximum 100 keys per player per game.',
                    'security' => [['playerToken' => []], ['bearerAuth' => []]],
                    'parameters' => [
                        ['$ref' => '#/components/parameters/GameQuery'],
                        ['$ref' => '#/components/parameters/PlayerTokenQuery'],
                        ['$ref' => '#/components/parameters/PlayerIdQuery'],
                        ['$ref' => '#/components/parameters/StorageKeyQuery'],
                    ],
                    'responses' => array_merge([
                        '200' => self::json('PlayerStorageList'),
                    ], self::authErrors(), self::standardErrors()),
                    'x-codeSamples' => [
                        ['lang' => 'cURL', 'label' => 'Player reads own storage', 'source' => "curl -G \"\$GMI_HOST/api/v1/storage/player\" \\\n  --data-urlencode \"game=12\" \\\n  --data-urlencode \"token=\$PLAYER_TOKEN\""],
                    ],
                ],
                'put' => [
                    'tags' => ['Storage'],
                    'operationId' => 'setPlayerStorageKey',
                    'summary' => 'Create or update a player storage key (player token or storage:write)',
                    'description' => 'Game clients send the player `token` and write their own keys. With a Bearer token that has `storage:write`, send `player_id` to write any player key. `value` can be any JSON value in a JSON body; in a form body it is stored as a string. Maximum 64 KB per value and 100 keys per player per game.',
                    'security' => [['playerToken' => []], ['bearerAuth' => []]],
                    'requestBody' => self::jsonBody('PlayerStorageSetRequest'),
                    'responses' => array_merge([
                        '200' => self::json('PlayerStorageItemResponse'),
                    ], self::authErrors(), self::standardErrors()),
                    'x-codeSamples' => [
                        ['lang' => 'cURL', 'label' => 'Player saves a key', 'source' => "curl -X PUT \"\$GMI_HOST/api/v1/storage/player\" \\\n  -H \"Content-Type: application/json\" \\\n  -d '{\"game\":12,\"token\":\"PLAYER_TOKEN\",\"key\":\"settings\",\"value\":{\"music\":0.5}}'"],
                    ],
                ],
                'delete' => [
                    'tags' => ['Storage'],
                    'operationId' => 'deletePlayerStorageKey',
                    'summary' => 'Delete a player storage key (player token or storage:write)',
                    'description' => 'Destructive action. Requires `confirm` equal to the key name. Use a player token for own data, or a Bearer token with `storage:write` and `player_id` for any player. Audited in Bearer mode.',
                    'security' => [['playerToken' => []], ['bearerAuth' => []]],
                    'requestBody' => self::jsonBody('PlayerStorageDeleteRequest'),
                    'responses' => array_merge([
                        '200' => self::json('MessageResponse'),
                    ], self::authErrors(), self::standardErrors()),
                ],
            ],

            '/api/v1/players/logout' => [
                'post' => [
                    'tags' => ['Player auth'],
                    'operationId' => 'playerLogout',
                    'summary' => 'Log out the current player session',
                    'description' => 'Clears the player cookie and revokes the current player session if present. Send the player token in the query string (`?token=...`) when using an SDK.',
                    'security' => [['playerToken' => []]],
                    'parameters' => [['$ref' => '#/components/parameters/PlayerTokenQuery']],
                    'responses' => [
                        '200' => self::json('MessageResponse'),
                    ],
                ],
            ],

            '/api/v1/auth/discord/callback' => [
                'get' => [
                    'tags' => ['Player auth'],
                    'operationId' => 'playerDiscordCallbackAlias',
                    'summary' => 'Discord OAuth callback alias for player login',
                    'description' => 'Compatibility alias of `/player-auth/discord/callback.php`. Validates the OAuth state and redirects to the stored page.',
                    'security' => [[]],
                    'parameters' => [
                        ['name' => 'code', 'in' => 'query', 'required' => true, 'schema' => ['type' => 'string']],
                        ['name' => 'state', 'in' => 'query', 'required' => true, 'schema' => ['type' => 'string']],
                    ],
                    'responses' => [
                        '302' => ['description' => 'Redirect to the dashboard after login'],
                    ],
                ],
            ],

            '/player-auth/sessions' => [
                'post' => [
                    'tags' => ['Player auth'],
                    'operationId' => 'createPlayerSession',
                    'summary' => 'Start a player login session',
                    'description' => 'Returns a short-lived session token. The SDK opens `/player-auth/discord/login?session=<session_token>` and polls the session until the player finishes Discord login.',
                    'security' => [[]],
                    'responses' => array_merge([
                        '200' => self::json('PlayerSessionStart'),
                    ], self::standardErrors()),
                ],
            ],

            '/player-auth/sessions/{token}' => [
                'get' => [
                    'tags' => ['Player auth'],
                    'operationId' => 'getPlayerSession',
                    'summary' => 'Poll a player login session',
                    'description' => 'Returns `logged: false` while pending; when complete returns the opaque player `token`, `username` and `user_id`. Do not log or parse the token.',
                    'security' => [[]],
                    'parameters' => [['$ref' => '#/components/parameters/SessionTokenPath']],
                    'responses' => array_merge([
                        '200' => [
                            'description' => 'Session status',
                            'content' => ['application/json' => ['schema' => ['oneOf' => [self::ref('PlayerSessionPending'), self::ref('PlayerSessionComplete')]]]],
                        ],
                    ], self::standardErrors()),
                ],
            ],

            '/player-auth/tokens/{token}' => [
                'get' => [
                    'tags' => ['Player auth'],
                    'operationId' => 'checkPlayerToken',
                    'summary' => 'Validate a player token',
                    'description' => 'Checks a saved player token, optionally for a specific `game`. Always returns 200 with `valid: true/false`.',
                    'security' => [[]],
                    'parameters' => [
                        ['$ref' => '#/components/parameters/AuthTokenPath'],
                        ['name' => 'game', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'integer'], 'description' => 'Game id to also compute ban status'],
                    ],
                    'responses' => array_merge([
                        '200' => self::json('PlayerTokenCheck'),
                    ], self::standardErrors()),
                ],
            ],

            '/player-auth/discord/login' => [
                'get' => [
                    'tags' => ['Player auth'],
                    'operationId' => 'playerDiscordLogin',
                    'summary' => 'Start Discord OAuth for a player session',
                    'description' => 'Redirects the browser to Discord. Pass `session=<session_token>` from `POST /player-auth/sessions`.',
                    'security' => [[]],
                    'parameters' => [
                        ['name' => 'session', 'in' => 'query', 'required' => true, 'schema' => ['type' => 'string']],
                    ],
                    'responses' => [
                        '302' => ['description' => 'Redirect to Discord OAuth'],
                    ],
                ],
            ],

            '/player-auth/discord/callback' => [
                'get' => [
                    'tags' => ['Player auth'],
                    'operationId' => 'playerDiscordCallback',
                    'summary' => 'Discord OAuth callback for player login',
                    'description' => 'Completes the player login and marks the session as logged.',
                    'security' => [[]],
                    'parameters' => [
                        ['name' => 'code', 'in' => 'query', 'required' => true, 'schema' => ['type' => 'string']],
                        ['name' => 'state', 'in' => 'query', 'required' => true, 'schema' => ['type' => 'string']],
                    ],
                    'responses' => [
                        '302' => ['description' => 'Redirect to the player login result page'],
                    ],
                ],
            ],

            '/api/v1/games' => [
                'get' => [
                    'tags' => ['Games'],
                    'operationId' => 'listGames',
                    'summary' => 'List games accessible to the token owner (games:read)',
                    'description' => 'Returns games owned by the user and games of teams the user belongs to. Team admins and owners can write; team members can read. `client_secret` is never returned.',
                    'security' => $bearer,
                    'parameters' => [
                        ['name' => 'team_id', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'integer'], 'description' => 'Filter by team id'],
                        ['name' => 'q', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'string'], 'description' => 'Filter by game name'],
                    ],
                    'responses' => array_merge([
                        '200' => self::json('GameList'),
                    ], self::authErrors(), self::standardErrors()),
                    'x-codeSamples' => [
                        ['lang' => 'cURL', 'label' => 'List games', 'source' => "curl \"\$GMI_HOST/api/v1/games\" -H \"Authorization: Bearer \$GMI_TOKEN\""],
                    ],
                ],
                'post' => [
                    'tags' => ['Games'],
                    'operationId' => 'createGame',
                    'summary' => 'Create a game (games:write)',
                    'description' => 'Creates a game owned by the token user. A `client_secret` is generated but never returned by token endpoints: read it in the dashboard or ask the owner.',
                    'security' => $bearer,
                    'requestBody' => self::jsonBody('GameCreateRequest'),
                    'responses' => array_merge([
                        '201' => self::json('GameResponse', 'Game created'),
                    ], self::authErrors(), self::standardErrors()),
                ],
            ],

            '/api/v1/games/{game}' => [
                'get' => [
                    'tags' => ['Games'],
                    'operationId' => 'getGame',
                    'summary' => 'Get game details (games:read)',
                    'description' => 'Returns game metadata and counters. Never includes `client_secret`.',
                    'security' => $bearer,
                    'parameters' => [['$ref' => '#/components/parameters/GamePath']],
                    'responses' => array_merge([
                        '200' => self::json('GameResponse'),
                    ], self::authErrors(), self::standardErrors()),
                ],
                'patch' => [
                    'tags' => ['Games'],
                    'operationId' => 'updateGame',
                    'summary' => 'Update a game (games:write)',
                    'description' => 'Owner or team admin. Updatable fields: `name`, `require_player_auth`, `team_id` (team where you are admin, or `null`).',
                    'security' => $bearer,
                    'parameters' => [['$ref' => '#/components/parameters/GamePath']],
                    'requestBody' => self::jsonBody('GameUpdateRequest'),
                    'responses' => array_merge([
                        '200' => self::json('GameResponse'),
                    ], self::authErrors(), self::standardErrors()),
                ],
                'delete' => [
                    'tags' => ['Games'],
                    'operationId' => 'deleteGame',
                    'summary' => 'Delete a game (games:write)',
                    'description' => 'Destructive action. Requires `confirm` equal to the current game name. Audited. Rate limited to 10 requests/minute per token.',
                    'security' => $bearer,
                    'parameters' => [['$ref' => '#/components/parameters/GamePath']],
                    'requestBody' => self::jsonBody('GameDeleteRequest', 'Explicit confirmation with the game name'),
                    'responses' => array_merge([
                        '200' => self::json('MessageResponse'),
                    ], self::authErrors(), self::standardErrors()),
                ],
            ],

            '/api/v1/games/{game}/leaderboards' => [
                'get' => [
                    'tags' => ['Leaderboards'],
                    'operationId' => 'listLeaderboards',
                    'summary' => 'List leaderboards of a game (leaderboards:read)',
                    'security' => $bearer,
                    'parameters' => [['$ref' => '#/components/parameters/GamePath']],
                    'responses' => array_merge([
                        '200' => self::json('LeaderboardList'),
                    ], self::authErrors(), self::standardErrors()),
                    'x-codeSamples' => [
                        ['lang' => 'cURL', 'label' => 'List leaderboards', 'source' => "curl \"\$GMI_HOST/api/v1/games/12/leaderboards\" -H \"Authorization: Bearer \$GMI_TOKEN\""],
                    ],
                ],
                'post' => [
                    'tags' => ['Leaderboards'],
                    'operationId' => 'createLeaderboard',
                    'summary' => 'Create a leaderboard (leaderboards:write)',
                    'description' => 'Owner or team admin of the game.',
                    'security' => $bearer,
                    'parameters' => [['$ref' => '#/components/parameters/GamePath']],
                    'requestBody' => self::jsonBody('LeaderboardCreateRequest'),
                    'responses' => array_merge([
                        '201' => self::json('LeaderboardResponse', 'Leaderboard created'),
                    ], self::authErrors(), self::standardErrors()),
                ],
            ],

            '/api/v1/games/{game}/leaderboards/{leaderboard}' => [
                'get' => [
                    'tags' => ['Leaderboards'],
                    'operationId' => 'getLeaderboard',
                    'summary' => 'Get a leaderboard (leaderboards:read)',
                    'security' => $bearer,
                    'parameters' => [
                        ['$ref' => '#/components/parameters/GamePath'],
                        ['$ref' => '#/components/parameters/LeaderboardPath'],
                    ],
                    'responses' => array_merge([
                        '200' => self::json('LeaderboardResponse'),
                    ], self::authErrors(), self::standardErrors()),
                ],
                'patch' => [
                    'tags' => ['Leaderboards'],
                    'operationId' => 'updateLeaderboard',
                    'summary' => 'Update a leaderboard (leaderboards:write)',
                    'security' => $bearer,
                    'parameters' => [
                        ['$ref' => '#/components/parameters/GamePath'],
                        ['$ref' => '#/components/parameters/LeaderboardPath'],
                    ],
                    'requestBody' => self::jsonBody('LeaderboardUpdateRequest'),
                    'responses' => array_merge([
                        '200' => self::json('LeaderboardResponse'),
                    ], self::authErrors(), self::standardErrors()),
                ],
                'delete' => [
                    'tags' => ['Leaderboards'],
                    'operationId' => 'deleteLeaderboard',
                    'summary' => 'Delete a leaderboard (leaderboards:write)',
                    'description' => 'Destructive action. Requires `confirm` equal to the leaderboard name. The only leaderboard of a game cannot be deleted. Audited.',
                    'security' => $bearer,
                    'parameters' => [
                        ['$ref' => '#/components/parameters/GamePath'],
                        ['$ref' => '#/components/parameters/LeaderboardPath'],
                    ],
                    'requestBody' => self::jsonBody('ConfirmNameRequest', 'Explicit confirmation with the leaderboard name'),
                    'responses' => array_merge([
                        '200' => self::json('MessageResponse'),
                    ], self::authErrors(), self::standardErrors()),
                ],
            ],

            '/api/v1/games/{game}/analytics' => [
                'get' => [
                    'tags' => ['Analytics'],
                    'operationId' => 'getGameAnalytics',
                    'summary' => 'Get aggregate analytics for a game (analytics:read)',
                    'description' => 'Aggregated statistics already shown in the dashboard: totals by environment, unique players, leaderboards, bans, last score and 30-day series.',
                    'security' => $bearer,
                    'parameters' => [['$ref' => '#/components/parameters/GamePath']],
                    'responses' => array_merge([
                        '200' => self::json('Analytics'),
                    ], self::authErrors(), self::standardErrors()),
                ],
            ],

            '/api/v1/games/{game}/bans' => [
                'get' => [
                    'tags' => ['Bans'],
                    'operationId' => 'listBans',
                    'summary' => 'List player bans for a game (players:read)',
                    'description' => 'Game owner or team member. Read-only scope players:read.',
                    'security' => $bearer,
                    'parameters' => [['$ref' => '#/components/parameters/GamePath']],
                    'responses' => array_merge([
                        '200' => self::json('BanList'),
                    ], self::authErrors(), self::standardErrors()),
                ],
                'post' => [
                    'tags' => ['Bans'],
                    'operationId' => 'createBan',
                    'summary' => 'Ban a player (players:write)',
                    'description' => 'Owner or team admin. Deletes the player scores for this game and adds a ban row. Send `player_id` or `player_name`.',
                    'security' => $bearer,
                    'parameters' => [['$ref' => '#/components/parameters/GamePath']],
                    'requestBody' => self::jsonBody('BanCreateRequest'),
                    'responses' => array_merge([
                        '201' => self::json('BanResponse', 'Player banned'),
                    ], self::authErrors(), self::standardErrors()),
                ],
            ],

            '/api/v1/games/{game}/bans/{ban}' => [
                'delete' => [
                    'tags' => ['Bans'],
                    'operationId' => 'deleteBan',
                    'summary' => 'Remove a player ban (players:write)',
                    'description' => 'Destructive action. Requires `confirm: "DELETE"`. Audited.',
                    'security' => $bearer,
                    'parameters' => [
                        ['$ref' => '#/components/parameters/GamePath'],
                        ['$ref' => '#/components/parameters/BanPath'],
                    ],
                    'requestBody' => self::jsonBody('ConfirmDeleteRequest', 'Explicit confirmation: {"confirm":"DELETE"}'),
                    'responses' => array_merge([
                        '200' => self::json('MessageResponse'),
                    ], self::authErrors(), self::standardErrors()),
                ],
            ],

            '/api/v1/teams' => [
                'get' => [
                    'tags' => ['Teams'],
                    'operationId' => 'listTeams',
                    'summary' => 'List your teams (teams:read)',
                    'description' => 'Returns the teams where the token user is a member, with the user role and member count.',
                    'security' => $bearer,
                    'parameters' => [
                        ['name' => 'name', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'string'], 'description' => 'Filter by team name (substring)'],
                    ],
                    'responses' => array_merge([
                        '200' => self::json('TeamList'),
                    ], self::authErrors(), self::standardErrors()),
                    'x-codeSamples' => [
                        ['lang' => 'cURL', 'label' => 'List teams', 'source' => "curl \"\$GMI_HOST/api/v1/teams\" -H \"Authorization: Bearer \$GMI_TOKEN\""],
                    ],
                ],
                'post' => [
                    'tags' => ['Teams'],
                    'operationId' => 'createTeam',
                    'summary' => 'Create a team (teams:write)',
                    'description' => 'Creates a team. The token user becomes a team admin. Audited.',
                    'security' => $bearer,
                    'requestBody' => self::jsonBody('TeamCreateRequest'),
                    'responses' => array_merge([
                        '201' => self::json('TeamResponse', 'Team created'),
                    ], self::authErrors(), self::standardErrors()),
                ],
            ],

            '/api/v1/teams/{team}' => [
                'get' => [
                    'tags' => ['Teams'],
                    'operationId' => 'getTeam',
                    'summary' => 'Get a team (teams:read)',
                    'description' => 'Team members only.',
                    'security' => $bearer,
                    'parameters' => [['$ref' => '#/components/parameters/TeamPath']],
                    'responses' => array_merge([
                        '200' => self::json('TeamResponse'),
                    ], self::authErrors(), self::standardErrors()),
                ],
                'patch' => [
                    'tags' => ['Teams'],
                    'operationId' => 'updateTeam',
                    'summary' => 'Rename a team (teams:write)',
                    'description' => 'Team admin only. Audited.',
                    'security' => $bearer,
                    'parameters' => [['$ref' => '#/components/parameters/TeamPath']],
                    'requestBody' => self::jsonBody('TeamUpdateRequest'),
                    'responses' => array_merge([
                        '200' => self::json('TeamResponse'),
                    ], self::authErrors(), self::standardErrors()),
                ],
                'delete' => [
                    'tags' => ['Teams'],
                    'operationId' => 'deleteTeam',
                    'summary' => 'Delete a team (teams:write)',
                    'description' => 'Destructive action. Team admin only. Requires `confirm` equal to the current team name. Games of the team are detached (team_id becomes null). Audited.',
                    'security' => $bearer,
                    'parameters' => [['$ref' => '#/components/parameters/TeamPath']],
                    'requestBody' => self::jsonBody('TeamDeleteRequest', 'Explicit confirmation with the team name'),
                    'responses' => array_merge([
                        '200' => self::json('MessageResponse'),
                    ], self::authErrors(), self::standardErrors()),
                ],
            ],

            '/api/v1/teams/{team}/members' => [
                'get' => [
                    'tags' => ['Teams'],
                    'operationId' => 'listTeamMembers',
                    'summary' => 'List team members (teams:read)',
                    'description' => 'Team members only.',
                    'security' => $bearer,
                    'parameters' => [['$ref' => '#/components/parameters/TeamPath']],
                    'responses' => array_merge([
                        '200' => self::json('TeamMemberList'),
                    ], self::authErrors(), self::standardErrors()),
                ],
                'post' => [
                    'tags' => ['Teams'],
                    'operationId' => 'addTeamMember',
                    'summary' => 'Add a team member (teams:write)',
                    'description' => 'Team admin only. Looks up the target account by Discord user ID. Audited.',
                    'security' => $bearer,
                    'parameters' => [['$ref' => '#/components/parameters/TeamPath']],
                    'requestBody' => self::jsonBody('TeamMemberAddRequest'),
                    'responses' => array_merge([
                        '201' => self::json('TeamMemberResponse', 'Team member added'),
                    ], self::authErrors(), self::standardErrors()),
                ],
            ],

            '/api/v1/teams/{team}/members/{user}' => [
                'delete' => [
                    'tags' => ['Teams'],
                    'operationId' => 'removeTeamMember',
                    'summary' => 'Remove a team member (teams:write)',
                    'description' => 'Destructive action. Team admin only. A user cannot remove themselves. Requires `confirm: "DELETE"`. Audited.',
                    'security' => $bearer,
                    'parameters' => [
                        ['$ref' => '#/components/parameters/TeamPath'],
                        ['$ref' => '#/components/parameters/TeamMemberUserPath'],
                    ],
                    'requestBody' => self::jsonBody('ConfirmDeleteRequest', 'Explicit confirmation: {"confirm":"DELETE"}'),
                    'responses' => array_merge([
                        '200' => self::json('MessageResponse'),
                    ], self::authErrors(), self::standardErrors()),
                ],
            ],

            '/api/v1/tokens/renew' => [
                'post' => [
                    'tags' => ['Tokens'],
                    'operationId' => 'renewApiToken',
                    'summary' => 'Renew the API token used for this request',
                    'description' => "Creates a replacement token with the same name and scopes, valid for 1-90 days (default 90). The new raw token is returned only once in this response.\n\n"
                        . "By default the old token stays valid until its own expiry, so an automation can switch safely. Send `revoke_previous: true` to revoke the old token immediately. Store the new token in your secret manager and never in logs or URLs.",
                    'security' => $bearer,
                    'requestBody' => [
                        'required' => false,
                        'content' => [
                            'application/json' => ['schema' => self::ref('TokenRenewRequest')],
                        ],
                    ],
                    'responses' => array_merge([
                        '200' => self::json('TokenCreatedResponse'),
                    ], self::authErrors(), self::standardErrors()),
                ],
            ],
        ];
    }

    private static function components(): array
    {
        $nullableString = ['type' => ['string', 'null']];
        $nullableInteger = ['type' => ['integer', 'null']];

        return [
            'securitySchemes' => [
                'bearerAuth' => [
                    'type' => 'http',
                    'scheme' => 'bearer',
                    'bearerFormat' => 'gmi_<base64url>',
                    'description' => 'Account API token created in Settings > API tokens. Send `Authorization: Bearer gmi_...`. Tokens are stored as SHA-256 hashes, expire after at most 90 days and carry explicit scopes (games:read, scores:read, leaderboards:read, analytics:read, players:read, teams:read, storage:read, games:write, leaderboards:write, scores:write, players:write, teams:write, storage:write). Read-only tokens never expose game client secrets. Tokens cannot delete the account or perform admin actions.',
                ],
                'gameHash' => [
                    'type' => 'apiKey',
                    'in' => 'query',
                    'name' => 'hash',
                    'description' => 'SHA-1 game hash for private leaderboards and score submission: `sha1(signed_string + client_secret)`. Player names inside the signed string are standard Base64 of the UTF-8 name; form and query values must be URL-encoded (JSON keeps raw Base64). Score submission example: `sha1("game=12&leaderboardId=42&score=1337&player=fn5+" + client_secret)`; private leaderboard listing uses `game=<game>&leaderboardId=<id>` (or `leaderboard_id=<id>` when using the legacy field).',
                ],
                'playerToken' => [
                    'type' => 'apiKey',
                    'in' => 'query',
                    'name' => 'token',
                    'description' => 'Opaque encrypted player token returned by the `/player-auth/*` login flow. Send it URL-encoded in forms or query strings. Do not parse, log or share it. Distinct from account API tokens (Bearer gmi_...).',
                ],
            ],
            'parameters' => [
                'GamePath' => ['name' => 'game', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer'], 'description' => 'Game id'],
                'LeaderboardPath' => ['name' => 'leaderboard', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer'], 'description' => 'Leaderboard id'],
                'ScorePath' => ['name' => 'score', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer'], 'description' => 'Score id'],
                'BanPath' => ['name' => 'ban', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer'], 'description' => 'Ban id'],
                'TeamPath' => ['name' => 'team', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer'], 'description' => 'Team id'],
                'TeamMemberUserPath' => ['name' => 'user', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer'], 'description' => 'User id of the team member'],
                'SessionTokenPath' => ['name' => 'token', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string'], 'description' => 'Login session token (64 hex chars)'],
                'AuthTokenPath' => ['name' => 'token', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string'], 'description' => 'Opaque player token (URL-encoded)'],
                'GameQuery' => ['name' => 'game', 'in' => 'query', 'required' => true, 'schema' => ['type' => 'integer'], 'description' => 'Game id'],
                'LeaderboardId' => ['name' => 'leaderboardId', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'string'], 'description' => 'Leaderboard id (integer) or legacy tag string; defaults to the first leaderboard. Takes precedence over legacy `leaderboard_id`.'],
                'LegacyLeaderboardId' => ['name' => 'leaderboard_id', 'in' => 'query', 'required' => false, 'deprecated' => true, 'schema' => ['type' => 'string'], 'description' => 'Legacy alias of `leaderboardId`, kept for backwards compatibility. When reading a private leaderboard with this field, sign it as `leaderboard_id=<id>`.'],
                'Tags' => ['name' => 'tags', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'string'], 'description' => 'Filter by tag'],
                'Page' => ['name' => 'page', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'integer', 'minimum' => 0, 'default' => 0]],
                'Limit' => ['name' => 'limit', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'integer', 'minimum' => 0, 'maximum' => 1000, 'default' => 10]],
                'Order' => ['name' => 'order', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'string', 'enum' => ['ASC', 'DESC'], 'default' => 'DESC']],
                'Player' => ['name' => 'player', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'string'], 'description' => 'Player id or Base64 player name'],
                'IncludePlayer' => ['name' => 'includePlayer', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'string'], 'description' => 'Base64 player name to include as playerScore'],
                'StartTime' => ['name' => 'startTime', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'string'], 'description' => 'ISO/date start filter'],
                'EndTime' => ['name' => 'endTime', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'string'], 'description' => 'ISO/date end filter'],
                'Env' => ['name' => 'env', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'string', 'enum' => ['production', 'test', 'all'], 'default' => 'production']],
                'HashQuery' => ['name' => 'hash', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'string'], 'description' => 'SHA-1 hash required for private leaderboards'],
                'PlayerTokenQuery' => ['name' => 'token', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'string'], 'description' => 'Opaque player token (URL-encoded)'],
                'PlayerIdQuery' => ['name' => 'player_id', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'integer'], 'description' => 'Player id (Bearer management mode only)'],
                'StorageKeyQuery' => ['name' => 'key', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'string'], 'description' => 'Storage key (1-64 chars: letters, digits, . _ : -)'],
            ],
            'headers' => [
                'X-RateLimit-Limit' => ['schema' => ['type' => 'integer'], 'description' => 'Maximum requests in the current window'],
                'X-RateLimit-Remaining' => ['schema' => ['type' => 'integer'], 'description' => 'Requests left in the current window'],
                'X-RateLimit-Reset' => ['schema' => ['type' => 'integer'], 'description' => 'Unix time when the window resets'],
                'Retry-After' => ['schema' => ['type' => 'integer'], 'description' => 'Seconds to wait before retrying'],
            ],
            'responses' => [
                'Unauthorized' => [
                    'description' => 'Missing, malformed, revoked or expired API token (AuthenticationRequired / InvalidToken)',
                    'content' => ['application/json' => ['schema' => self::ref('Error')]],
                ],
                'Forbidden' => [
                    'description' => 'Token lacks the required scope (InsufficientScope) or access is denied',
                    'content' => ['application/json' => ['schema' => self::ref('Error')]],
                ],
                'NotFound' => [
                    'description' => 'Resource not found or not accessible to the token owner',
                    'content' => ['application/json' => ['schema' => self::ref('Error')]],
                ],
                'RateLimited' => [
                    'description' => 'Rate limit exceeded (RateLimitExceeded)',
                    'headers' => [
                        'X-RateLimit-Limit' => ['$ref' => '#/components/headers/X-RateLimit-Limit'],
                        'X-RateLimit-Remaining' => ['$ref' => '#/components/headers/X-RateLimit-Remaining'],
                        'X-RateLimit-Reset' => ['$ref' => '#/components/headers/X-RateLimit-Reset'],
                        'Retry-After' => ['$ref' => '#/components/headers/Retry-After'],
                    ],
                    'content' => ['application/json' => ['schema' => self::ref('Error')]],
                ],
                'Maintenance' => [
                    'description' => 'Platform in maintenance mode (MaintenanceMode)',
                    'headers' => ['Retry-After' => ['$ref' => '#/components/headers/Retry-After']],
                    'content' => ['application/json' => ['schema' => self::ref('Error')]],
                ],
            ],
            'schemas' => [
                'Error' => [
                    'type' => 'object',
                    'description' => 'Standard error envelope',
                    'required' => ['message', 'code', 'status'],
                    'properties' => [
                        'message' => ['type' => 'string'],
                        'code' => [
                            'type' => 'string',
                            'enum' => [
                                'ValidationError', 'InvalidHashError', 'AuthenticationRequired', 'InvalidToken',
                                'InsufficientScope', 'AuthorizationError', 'NotFoundError', 'MethodNotAllowed',
                                'RateLimitExceeded', 'MaintenanceMode', 'InternalServerError', 'DatabaseConnectionError',
                            ],
                        ],
                        'status' => ['type' => 'integer'],
                    ],
                    'examples' => [
                        ['message' => 'Parameter game is required', 'code' => 'ValidationError', 'status' => 400],
                        ['message' => 'Insufficient scope: games:write is required', 'code' => 'InsufficientScope', 'status' => 403],
                    ],
                ],
                'MessageResponse' => [
                    'type' => 'object',
                    'required' => ['status', 'message'],
                    'properties' => [
                        'status' => ['type' => 'integer', 'example' => 200],
                        'message' => ['type' => 'string'],
                        'game_id' => ['type' => 'integer'],
                        'leaderboard_id' => ['type' => 'integer'],
                        'score_id' => ['type' => 'integer'],
                        'ban_id' => ['type' => 'integer'],
                        'team_id' => ['type' => 'integer'],
                        'user_id' => ['type' => 'integer'],
                        'key' => ['type' => 'string'],
                    ],
                ],
                'GameStorageItem' => [
                    'type' => 'object',
                    'required' => ['key', 'value', 'is_public', 'version', 'size'],
                    'properties' => [
                        'key' => ['type' => 'string'],
                        'value' => ['description' => 'Stored JSON value (object, array, string, number, boolean or null)'],
                        'is_public' => ['type' => 'boolean'],
                        'version' => ['type' => 'integer'],
                        'size' => ['type' => 'integer', 'description' => 'Encoded JSON size in bytes'],
                        'created_at' => $nullableString,
                        'updated_at' => $nullableString,
                    ],
                ],
                'GameStorageList' => [
                    'type' => 'object',
                    'required' => ['status', 'game_id', 'items', 'count'],
                    'properties' => [
                        'status' => ['type' => 'integer', 'example' => 200],
                        'game_id' => ['type' => 'integer'],
                        'items' => ['type' => 'array', 'items' => self::ref('GameStorageItem')],
                        'count' => ['type' => 'integer'],
                    ],
                ],
                'GameStorageItemResponse' => [
                    'type' => 'object',
                    'required' => ['status', 'game_id', 'created', 'item'],
                    'properties' => [
                        'status' => ['type' => 'integer', 'example' => 200],
                        'game_id' => ['type' => 'integer'],
                        'created' => ['type' => 'boolean'],
                        'item' => self::ref('GameStorageItem'),
                    ],
                ],
                'GameStorageSetRequest' => [
                    'type' => 'object',
                    'required' => ['game', 'key', 'value'],
                    'properties' => [
                        'game' => ['type' => 'integer'],
                        'key' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 64],
                        'value' => ['description' => 'Any JSON value (object, array, string, number, boolean or null)'],
                        'is_public' => ['type' => 'boolean', 'default' => true],
                    ],
                ],
                'GameStorageDeleteRequest' => [
                    'type' => 'object',
                    'required' => ['game', 'key', 'confirm'],
                    'properties' => [
                        'game' => ['type' => 'integer'],
                        'key' => ['type' => 'string'],
                        'confirm' => ['type' => 'string', 'description' => 'Must equal the key name'],
                    ],
                ],
                'PlayerStorageItem' => [
                    'type' => 'object',
                    'required' => ['key', 'value', 'version', 'size'],
                    'properties' => [
                        'key' => ['type' => 'string'],
                        'value' => ['description' => 'Stored JSON value (object, array, string, number, boolean or null)'],
                        'version' => ['type' => 'integer'],
                        'size' => ['type' => 'integer', 'description' => 'Encoded JSON size in bytes'],
                        'created_at' => $nullableString,
                        'updated_at' => $nullableString,
                    ],
                ],
                'PlayerStorageList' => [
                    'type' => 'object',
                    'required' => ['status', 'game_id', 'player_id', 'items', 'count'],
                    'properties' => [
                        'status' => ['type' => 'integer', 'example' => 200],
                        'game_id' => ['type' => 'integer'],
                        'player_id' => ['type' => 'integer'],
                        'items' => ['type' => 'array', 'items' => self::ref('PlayerStorageItem')],
                        'count' => ['type' => 'integer'],
                    ],
                ],
                'PlayerStorageItemResponse' => [
                    'type' => 'object',
                    'required' => ['status', 'game_id', 'player_id', 'created', 'item'],
                    'properties' => [
                        'status' => ['type' => 'integer', 'example' => 200],
                        'game_id' => ['type' => 'integer'],
                        'player_id' => ['type' => 'integer'],
                        'created' => ['type' => 'boolean'],
                        'item' => self::ref('PlayerStorageItem'),
                    ],
                ],
                'PlayerStorageSetRequest' => [
                    'type' => 'object',
                    'required' => ['game', 'key', 'value'],
                    'properties' => [
                        'game' => ['type' => 'integer'],
                        'key' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 64],
                        'value' => ['description' => 'Any JSON value (object, array, string, number, boolean or null)'],
                        'token' => ['type' => 'string', 'description' => 'Player token (game client mode)'],
                        'player_id' => ['type' => 'integer', 'description' => 'Player id (Bearer management mode only)'],
                    ],
                ],
                'PlayerStorageDeleteRequest' => [
                    'type' => 'object',
                    'required' => ['game', 'key', 'confirm'],
                    'properties' => [
                        'game' => ['type' => 'integer'],
                        'key' => ['type' => 'string'],
                        'confirm' => ['type' => 'string', 'description' => 'Must equal the key name'],
                        'token' => ['type' => 'string', 'description' => 'Player token (game client mode)'],
                        'player_id' => ['type' => 'integer', 'description' => 'Player id (Bearer management mode only)'],
                    ],
                ],
                'ScoreSubmitRequest' => [
                    'type' => 'object',
                    'properties' => [
                        'game' => ['type' => 'integer', 'description' => 'Game id (from path when using /games/{game}/scores)'],
                        'leaderboardId' => ['type' => 'string', 'description' => 'Leaderboard id (integer) or legacy tag; defaults to the first leaderboard'],
                        'leaderboard_id' => ['type' => 'string', 'deprecated' => true, 'description' => 'Legacy alias of `leaderboardId`, kept for backwards compatibility. Sign it as `leaderboard_id` when using the signed flow.'],
                        'tags' => ['type' => 'string'],
                        'score' => ['type' => 'number'],
                        'player' => ['type' => 'string', 'description' => 'Signed flow: URL-encoded Base64 player name. Bearer management flow: plain player name (1-32 chars).'],
                        'hash' => ['type' => 'string', 'description' => 'Signed flow only: sha1(signed_string + client_secret), lowercase hex'],
                        'insertMode' => ['type' => 'string', 'enum' => ['higher', 'lower', 'all'], 'default' => 'higher'],
                        'data' => ['type' => 'string', 'description' => 'Free-form metadata (max ~64 KB). Always replaces the existing player/leaderboard row data, even when the score is not updated (equal or worse for the selected insertMode).'],
                        'env' => ['type' => 'string', 'enum' => ['test', 'production'], 'default' => 'production'],
                        'token' => ['type' => 'string', 'description' => 'Opaque player token (URL-encoded)'],
                        'sign' => ['type' => 'string'],
                    ],
                    'required' => ['score'],
                ],
                'ScoreSubmitResponse' => [
                    'type' => 'object',
                    'required' => ['status', 'score', 'scoreAction', 'position'],
                    'properties' => [
                        'status' => ['type' => 'integer', 'example' => 200],
                        'score' => ['type' => 'number', 'example' => 1337],
                        'scoreAction' => ['type' => 'string', 'enum' => ['inserted', 'updated', 'nothing']],
                        'position' => ['type' => 'integer'],
                        'score_id' => ['type' => 'integer', 'description' => 'Present in Bearer management mode'],
                    ],
                ],
                'ScoreUpdateRequest' => [
                    'type' => 'object',
                    'properties' => [
                        'score' => ['type' => 'number'],
                        'tags' => $nullableString,
                        'data' => $nullableString,
                        'env' => ['type' => 'string', 'enum' => ['test', 'production']],
                        'country' => $nullableString,
                    ],
                ],
                'ScoreItemResponse' => [
                    'type' => 'object',
                    'required' => ['status', 'score'],
                    'properties' => [
                        'status' => ['type' => 'integer', 'example' => 200],
                        'score' => [
                            'type' => 'object',
                            'properties' => [
                                'score_id' => ['type' => 'integer'],
                                'game_id' => ['type' => 'integer'],
                                'score' => ['type' => 'number'],
                                'tags' => $nullableString,
                                'data' => $nullableString,
                                'country' => $nullableString,
                                'env' => ['type' => 'string'],
                            ],
                        ],
                    ],
                ],
                'Score' => [
                    'type' => 'object',
                    'additionalProperties' => true,
                    'properties' => [
                        'score_id' => ['type' => 'integer'],
                        'game_id' => ['type' => 'integer'],
                        'leaderboard_id' => ['type' => 'integer'],
                        'player_id' => ['type' => 'integer'],
                        'username' => ['type' => 'string'],
                        'score' => ['type' => 'number'],
                        'data' => $nullableString,
                        'tags' => $nullableString,
                        'country' => $nullableString,
                        'env' => ['type' => 'string'],
                        'created_at' => ['type' => 'string'],
                        'updated_at' => ['type' => 'string'],
                        'position' => ['type' => 'integer'],
                    ],
                ],
                'ScoreList' => [
                    'type' => 'object',
                    'required' => ['status', 'scores', 'limit', 'page', 'pages', 'count'],
                    'properties' => [
                        'status' => ['type' => 'integer', 'example' => 200],
                        'scores' => ['type' => 'array', 'items' => self::ref('Score')],
                        'limit' => ['type' => 'integer'],
                        'page' => ['type' => 'integer'],
                        'pages' => ['type' => 'integer'],
                        'count' => ['type' => 'integer'],
                        'playerScore' => ['anyOf' => [self::ref('Score'), ['type' => 'null']]],
                    ],
                ],
                'SyncRequest' => [
                    'type' => 'object',
                    'required' => ['operations'],
                    'properties' => [
                        'operations' => [
                            'type' => 'array',
                            'maxItems' => 20,
                            'items' => [
                                'type' => 'object',
                                'required' => ['op_id', 'type', 'payload'],
                                'properties' => [
                                    'op_id' => ['type' => 'string'],
                                    'type' => ['type' => 'string', 'enum' => ['score.submit']],
                                    'payload' => self::ref('ScoreSubmitRequest'),
                                ],
                            ],
                        ],
                    ],
                ],
                'SyncResponse' => [
                    'type' => 'object',
                    'required' => ['status', 'results'],
                    'properties' => [
                        'status' => ['type' => 'integer', 'example' => 200],
                        'results' => [
                            'type' => 'array',
                            'items' => [
                                'type' => 'object',
                                'additionalProperties' => true,
                                'required' => ['op_id', 'status'],
                                'properties' => [
                                    'op_id' => ['type' => 'string'],
                                    'status' => ['type' => 'string', 'enum' => ['applied', 'duplicate', 'failed']],
                                    'error' => ['type' => 'string'],
                                    'score' => ['type' => 'number'],
                                    'scoreAction' => ['type' => 'string'],
                                    'position' => ['type' => 'integer'],
                                ],
                            ],
                        ],
                    ],
                ],
                'PlayerSessionStart' => [
                    'type' => 'object',
                    'required' => ['status', 'session_token'],
                    'properties' => [
                        'status' => ['type' => 'integer', 'example' => 200],
                        'session_token' => ['type' => 'string', 'description' => '64 hex chars; poll the session endpoint'],
                    ],
                ],
                'PlayerSessionPending' => [
                    'type' => 'object',
                    'required' => ['status', 'logged'],
                    'properties' => [
                        'status' => ['type' => 'integer', 'example' => 200],
                        'logged' => ['type' => 'boolean', 'const' => false],
                    ],
                ],
                'PlayerSessionComplete' => [
                    'type' => 'object',
                    'required' => ['status', 'logged', 'token', 'username', 'user_id'],
                    'properties' => [
                        'status' => ['type' => 'integer', 'example' => 200],
                        'logged' => ['type' => 'boolean', 'const' => true],
                        'token' => ['type' => 'string', 'description' => 'Opaque encrypted player token'],
                        'username' => ['type' => 'string'],
                        'user_id' => ['type' => 'integer'],
                    ],
                ],
                'PlayerTokenCheck' => [
                    'type' => 'object',
                    'required' => ['status', 'valid'],
                    'properties' => [
                        'status' => ['type' => 'integer', 'example' => 200],
                        'valid' => ['type' => 'boolean'],
                        'approved' => ['type' => 'boolean'],
                        'is_banned' => ['type' => 'boolean'],
                        'token' => ['type' => 'string'],
                        'username' => ['type' => 'string'],
                        'user_id' => ['type' => 'integer'],
                    ],
                ],
                'Game' => [
                    'type' => 'object',
                    'description' => 'Game metadata. client_secret is intentionally never included.',
                    'required' => ['game_id', 'name'],
                    'properties' => [
                        'game_id' => ['type' => 'integer'],
                        'name' => ['type' => 'string'],
                        'team_id' => $nullableInteger,
                        'team_name' => $nullableString,
                        'require_player_auth' => ['type' => 'boolean'],
                        'role' => ['type' => 'string', 'enum' => ['owner', 'team_admin', 'team_member'], 'description' => 'Access level of the token user for this game'],
                        'leaderboards_count' => ['type' => 'integer'],
                        'scores_count' => ['type' => 'integer'],
                        'players_count' => ['type' => 'integer'],
                        'bans_count' => ['type' => 'integer'],
                        'created_at' => $nullableString,
                        'updated_at' => $nullableString,
                    ],
                ],
                'GameList' => [
                    'type' => 'object',
                    'required' => ['status', 'games'],
                    'properties' => [
                        'status' => ['type' => 'integer', 'example' => 200],
                        'games' => ['type' => 'array', 'items' => self::ref('Game')],
                    ],
                ],
                'GameResponse' => [
                    'type' => 'object',
                    'required' => ['status', 'game'],
                    'properties' => [
                        'status' => ['type' => 'integer', 'example' => 200],
                        'game' => self::ref('Game'),
                    ],
                ],
                'GameCreateRequest' => [
                    'type' => 'object',
                    'required' => ['name'],
                    'properties' => [
                        'name' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 100],
                        'team_id' => ['anyOf' => [['type' => 'integer'], ['type' => 'null']], 'description' => 'Team where the token user is an admin'],
                        'require_player_auth' => ['type' => 'boolean', 'default' => false],
                    ],
                ],
                'GameUpdateRequest' => [
                    'type' => 'object',
                    'properties' => [
                        'name' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 100],
                        'require_player_auth' => ['type' => 'boolean'],
                        'team_id' => ['anyOf' => [['type' => 'integer'], ['type' => 'null']], 'description' => 'Target team where the token user is an admin, or null to detach'],
                    ],
                ],
                'GameDeleteRequest' => [
                    'type' => 'object',
                    'required' => ['confirm'],
                    'properties' => ['confirm' => ['type' => 'string', 'description' => 'Current game name']],
                ],
                'Leaderboard' => [
                    'type' => 'object',
                    'required' => ['leaderboard_id', 'name'],
                    'properties' => [
                        'leaderboard_id' => ['type' => 'integer'],
                        'game_id' => $nullableInteger,
                        'name' => ['type' => 'string'],
                        'description' => $nullableString,
                        'is_private' => ['type' => 'boolean'],
                        'score_count' => $nullableInteger,
                        'created_at' => $nullableString,
                        'updated_at' => $nullableString,
                    ],
                ],
                'LeaderboardList' => [
                    'type' => 'object',
                    'required' => ['status', 'game_id', 'leaderboards'],
                    'properties' => [
                        'status' => ['type' => 'integer', 'example' => 200],
                        'game_id' => ['type' => 'integer'],
                        'leaderboards' => ['type' => 'array', 'items' => self::ref('Leaderboard')],
                    ],
                ],
                'LeaderboardResponse' => [
                    'type' => 'object',
                    'required' => ['status', 'leaderboard'],
                    'properties' => [
                        'status' => ['type' => 'integer', 'example' => 200],
                        'leaderboard' => self::ref('Leaderboard'),
                    ],
                ],
                'LeaderboardCreateRequest' => [
                    'type' => 'object',
                    'required' => ['name'],
                    'properties' => [
                        'name' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 100],
                        'description' => $nullableString,
                        'is_private' => ['type' => 'boolean', 'default' => false],
                    ],
                ],
                'LeaderboardUpdateRequest' => [
                    'type' => 'object',
                    'properties' => [
                        'name' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 100],
                        'description' => $nullableString,
                        'is_private' => ['type' => 'boolean'],
                    ],
                ],
                'ConfirmNameRequest' => [
                    'type' => 'object',
                    'required' => ['confirm'],
                    'properties' => ['confirm' => ['type' => 'string', 'description' => 'Current leaderboard name']],
                ],
                'ConfirmDeleteRequest' => [
                    'type' => 'object',
                    'required' => ['confirm'],
                    'properties' => ['confirm' => ['type' => 'string', 'const' => 'DELETE']],
                ],
                'Analytics' => [
                    'type' => 'object',
                    'required' => ['status', 'game_id', 'scores_total', 'players_total', 'leaderboards_total'],
                    'properties' => [
                        'status' => ['type' => 'integer', 'example' => 200],
                        'game_id' => ['type' => 'integer'],
                        'scores_total' => ['type' => 'integer'],
                        'scores_production' => ['type' => 'integer'],
                        'scores_test' => ['type' => 'integer'],
                        'players_total' => ['type' => 'integer'],
                        'leaderboards_total' => ['type' => 'integer'],
                        'bans_total' => ['type' => 'integer'],
                        'storage_total_bytes' => ['type' => 'integer', 'description' => 'Total bytes used by Game Storage and Player Storage for this game.'],
                        'game_storage_bytes' => ['type' => 'integer'],
                        'player_storage_bytes' => ['type' => 'integer'],
                        'last_score_at' => $nullableString,
                        'scores_per_day' => [
                            'type' => 'array',
                            'items' => ['type' => 'object', 'properties' => ['day' => ['type' => 'string'], 'count' => ['type' => 'integer']]],
                        ],
                        'leaderboards' => [
                            'type' => 'array',
                            'items' => ['type' => 'object', 'properties' => ['leaderboard_id' => ['type' => 'integer'], 'name' => ['type' => 'string'], 'count' => ['type' => 'integer']]],
                        ],
                    ],
                ],
                'Ban' => [
                    'type' => 'object',
                    'required' => ['ban_id', 'player_id', 'player_name'],
                    'properties' => [
                        'ban_id' => ['type' => 'integer'],
                        'player_id' => ['type' => 'integer'],
                        'player_name' => ['type' => 'string'],
                        'ip' => $nullableString,
                        'game_id' => $nullableInteger,
                        'created_at' => $nullableString,
                    ],
                ],
                'BanList' => [
                    'type' => 'object',
                    'required' => ['status', 'game_id', 'bans'],
                    'properties' => [
                        'status' => ['type' => 'integer', 'example' => 200],
                        'game_id' => ['type' => 'integer'],
                        'bans' => ['type' => 'array', 'items' => self::ref('Ban')],
                    ],
                ],
                'BanResponse' => [
                    'type' => 'object',
                    'required' => ['status', 'ban'],
                    'properties' => [
                        'status' => ['type' => 'integer', 'example' => 201],
                        'ban' => self::ref('Ban'),
                    ],
                ],
                'BanCreateRequest' => [
                    'type' => 'object',
                    'properties' => [
                        'player_id' => ['type' => 'integer', 'description' => 'Existing player id'],
                        'player_name' => ['type' => 'string', 'maxLength' => 32, 'description' => 'Player name (created if missing)'],
                        'ip' => $nullableString,
                    ],
                ],
                'Team' => [
                    'type' => 'object',
                    'required' => ['team_id', 'name', 'role'],
                    'properties' => [
                        'team_id' => ['type' => 'integer'],
                        'name' => ['type' => 'string'],
                        'role' => ['type' => 'string', 'enum' => ['admin', 'member'], 'description' => 'Role of the token user in this team'],
                        'member_count' => ['type' => 'integer'],
                        'created_at' => $nullableString,
                        'updated_at' => $nullableString,
                    ],
                ],
                'TeamList' => [
                    'type' => 'object',
                    'required' => ['status', 'teams'],
                    'properties' => [
                        'status' => ['type' => 'integer', 'example' => 200],
                        'teams' => ['type' => 'array', 'items' => self::ref('Team')],
                    ],
                ],
                'TeamResponse' => [
                    'type' => 'object',
                    'required' => ['status', 'team'],
                    'properties' => [
                        'status' => ['type' => 'integer', 'example' => 200],
                        'team' => self::ref('Team'),
                    ],
                ],
                'TeamCreateRequest' => [
                    'type' => 'object',
                    'required' => ['name'],
                    'properties' => [
                        'name' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 50],
                    ],
                ],
                'TeamUpdateRequest' => [
                    'type' => 'object',
                    'required' => ['name'],
                    'properties' => [
                        'name' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 50],
                    ],
                ],
                'TeamDeleteRequest' => [
                    'type' => 'object',
                    'required' => ['confirm'],
                    'properties' => ['confirm' => ['type' => 'string', 'description' => 'Current team name']],
                ],
                'TeamMember' => [
                    'type' => 'object',
                    'required' => ['membership_id', 'user_id', 'username', 'role'],
                    'properties' => [
                        'membership_id' => ['type' => 'integer'],
                        'user_id' => ['type' => 'integer'],
                        'username' => ['type' => 'string'],
                        'role' => ['type' => 'string', 'enum' => ['admin', 'member']],
                        'created_at' => $nullableString,
                    ],
                ],
                'TeamMemberList' => [
                    'type' => 'object',
                    'required' => ['status', 'team_id', 'members'],
                    'properties' => [
                        'status' => ['type' => 'integer', 'example' => 200],
                        'team_id' => ['type' => 'integer'],
                        'members' => ['type' => 'array', 'items' => self::ref('TeamMember')],
                    ],
                ],
                'TeamMemberResponse' => [
                    'type' => 'object',
                    'required' => ['status', 'member'],
                    'properties' => [
                        'status' => ['type' => 'integer', 'example' => 201],
                        'member' => self::ref('TeamMember'),
                    ],
                ],
                'TeamMemberAddRequest' => [
                    'type' => 'object',
                    'required' => ['discord_id'],
                    'properties' => [
                        'discord_id' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 64, 'description' => 'Discord user ID of a registered GMI Scores account'],
                        'role' => ['type' => 'string', 'enum' => ['admin', 'member'], 'default' => 'member'],
                    ],
                ],
                'ApiToken' => [
                    'type' => 'object',
                    'description' => 'API token metadata. The raw token and its hash are never returned here.',
                    'required' => ['id', 'name', 'token_prefix', 'scopes'],
                    'properties' => [
                        'id' => ['type' => 'integer'],
                        'name' => ['type' => 'string'],
                        'token_prefix' => ['type' => 'string', 'example' => 'gmi_ab12'],
                        'scopes' => ['type' => 'array', 'items' => ['type' => 'string', 'enum' => ['games:read', 'scores:read', 'leaderboards:read', 'analytics:read', 'players:read', 'teams:read', 'storage:read', 'games:write', 'leaderboards:write', 'scores:write', 'players:write', 'teams:write', 'storage:write']]],
                        'status' => ['type' => 'string', 'enum' => ['active', 'expired', 'revoked']],
                        'created_at' => $nullableString,
                        'last_used_at' => $nullableString,
                        'last_used_ip' => $nullableString,
                        'expires_at' => $nullableString,
                        'revoked_at' => $nullableString,
                    ],
                ],
                'TokenRenewRequest' => [
                    'type' => 'object',
                    'properties' => [
                        'expires_in_days' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 90, 'default' => 90],
                        'revoke_previous' => ['type' => 'boolean', 'default' => false, 'description' => 'Revoke the old token immediately after creating the new one'],
                    ],
                ],
                'TokenCreatedResponse' => [
                    'type' => 'object',
                    'required' => ['status', 'token_type', 'token', 'api_token'],
                    'properties' => [
                        'status' => ['type' => 'integer', 'example' => 200],
                        'token_type' => ['type' => 'string', 'const' => 'Bearer'],
                        'token' => ['type' => 'string', 'description' => 'Raw token, shown only once. Store it securely.'],
                        'api_token' => self::ref('ApiToken'),
                    ],
                ],
            ],
        ];
    }

    /**
     * Structural validation and canonical route coverage.
     *
     * @param array<string, mixed> $spec
     * @param array<int, array<string, mixed>> $routes definitions from routes/api.php
     * @return string[] errors (empty means valid)
     */
    public static function validate(array $spec, array $routes, ?string $host = null): array
    {
        $errors = [];
        if (($spec['openapi'] ?? '') !== '3.1.0') {
            $errors[] = 'openapi must be 3.1.0';
        }
        if (empty($spec['info']['title']) || empty($spec['info']['version'])) {
            $errors[] = 'info.title and info.version are required';
        }
        if (empty($spec['servers']) || !is_array($spec['servers'])) {
            $errors[] = 'servers is required';
        }
        if ($host !== null && $host !== '') {
            $expected = rtrim($host, '/');
            if (($spec['servers'][0]['url'] ?? '') !== $expected) {
                $errors[] = 'servers[0].url must match config host';
            }
        }
        if (empty($spec['paths']) || !is_array($spec['paths'])) {
            $errors[] = 'paths is required';
        }

        $walk = function ($node) use (&$walk, &$errors, $spec): void {
            if (!is_array($node)) {
                return;
            }
            if (isset($node['$ref']) && is_string($node['$ref'])) {
                if (self::resolveRef($spec, $node['$ref']) === null) {
                    $errors[] = 'Unresolved $ref: ' . $node['$ref'];
                }
                return;
            }
            foreach ($node as $value) {
                $walk($value);
            }
        };
        $walk($spec);

        $specOps = [];
        $operationIds = [];
        foreach (($spec['paths'] ?? []) as $path => $operations) {
            if (!is_array($operations)) {
                $errors[] = 'Path ' . $path . ' must be an object';
                continue;
            }
            foreach ($operations as $method => $op) {
                $methodLower = strtolower((string)$method);
                if (!in_array($methodLower, ['get', 'post', 'put', 'patch', 'delete', 'head', 'options'], true)) {
                    continue;
                }
                if (!is_array($op)) {
                    $errors[] = strtoupper($methodLower) . ' ' . $path . ' must be an object';
                    continue;
                }
                $specOps[] = strtoupper($methodLower) . ' ' . $path;
                $opId = $op['operationId'] ?? '';
                if (!is_string($opId) || $opId === '') {
                    $errors[] = strtoupper($methodLower) . ' ' . $path . ' is missing operationId';
                } elseif (isset($operationIds[$opId])) {
                    $errors[] = 'Duplicate operationId: ' . $opId;
                } else {
                    $operationIds[$opId] = true;
                }
                if (empty($op['responses']) || !is_array($op['responses'])) {
                    $errors[] = strtoupper($methodLower) . ' ' . $path . ' is missing responses';
                }
                if (empty($op['summary'])) {
                    $errors[] = strtoupper($methodLower) . ' ' . $path . ' is missing summary';
                }
                if (preg_match_all('/\{([A-Za-z_][A-Za-z0-9_]*)\}/', (string)$path, $m)) {
                    $declared = [];
                    foreach (($op['parameters'] ?? []) as $param) {
                        if (is_array($param) && isset($param['$ref']) && is_string($param['$ref'])) {
                            $param = self::resolveRef($spec, $param['$ref']) ?? [];
                        }
                        if (is_array($param) && ($param['in'] ?? '') === 'path' && isset($param['name'])) {
                            $declared[] = (string)$param['name'];
                        }
                    }
                    foreach ($m[1] as $name) {
                        if (!in_array($name, $declared, true)) {
                            $errors[] = strtoupper($methodLower) . ' ' . $path . ' is missing path parameter definition for ' . $name;
                        }
                    }
                }
            }
        }
        if (count($specOps) !== count(array_unique($specOps))) {
            $errors[] = 'Duplicate method/path pairs in paths';
        }

        $excluded = self::excludedRouteNames();
        $canonicalOps = [];
        foreach ($routes as $route) {
            $name = (string)($route['name'] ?? '');
            if (isset($excluded[$name])) {
                continue;
            }
            foreach ((array)($route['methods'] ?? ['GET']) as $method) {
                $ops = strtoupper((string)$method) . ' ' . (string)$route['path'];
                $canonicalOps[$ops] = $name;
                if (!in_array($ops, $specOps, true)) {
                    $errors[] = 'Canonical route not covered by OpenAPI: ' . $ops . ' (' . $name . ')';
                }
            }
        }
        foreach ($specOps as $ops) {
            if (!isset($canonicalOps[$ops])) {
                $errors[] = 'OpenAPI operation has no canonical route in routes/api.php: ' . $ops;
            }
        }

        foreach (['Error', 'Score', 'ScoreList', 'ScoreSubmitRequest', 'ScoreSubmitResponse', 'SyncRequest', 'SyncResponse', 'PlayerSessionStart', 'PlayerTokenCheck', 'ApiToken', 'TokenCreatedResponse', 'Game', 'Leaderboard', 'Analytics', 'Ban', 'Team', 'TeamList', 'TeamResponse', 'TeamMember', 'TeamMemberList', 'TeamMemberResponse', 'GameStorageItem', 'GameStorageList', 'PlayerStorageItem', 'PlayerStorageList'] as $schemaName) {
            if (!isset($spec['components']['schemas'][$schemaName])) {
                $errors[] = 'Missing schema: ' . $schemaName;
            }
        }
        $bearer = $spec['components']['securitySchemes']['bearerAuth'] ?? null;
        if (!is_array($bearer) || ($bearer['type'] ?? '') !== 'http' || ($bearer['scheme'] ?? '') !== 'bearer') {
            $errors[] = 'securitySchemes.bearerAuth must be http bearer';
        }
        foreach (['gameHash', 'playerToken'] as $scheme) {
            if (!isset($spec['components']['securitySchemes'][$scheme])) {
                $errors[] = 'Missing security scheme: ' . $scheme;
            }
        }
        if (json_encode($spec) === false) {
            $errors[] = 'Spec is not JSON encodable';
        }
        return $errors;
    }

    private static function resolveRef(array $spec, string $ref): ?array
    {
        if (!str_starts_with($ref, '#/')) {
            return null;
        }
        $node = $spec;
        foreach (explode('/', substr($ref, 2)) as $segment) {
            $segment = str_replace(['~1', '~0'], ['/', '~'], $segment);
            if (!is_array($node) || !array_key_exists($segment, $node)) {
                return null;
            }
            $node = $node[$segment];
        }
        return is_array($node) ? $node : null;
    }
}
