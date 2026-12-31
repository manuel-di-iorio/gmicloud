# Routing, legacy URLs and proxy contract

GMI Cloud uses a small vanilla-PHP front controller in the root `index.php`.
The root controller scripts stay in place and are included by the router;
their behaviour and database access are unchanged. Only the landing page moved
to `app/Pages/landing.php` because `index.php` is now the front controller.

## Request lifecycle

```
Browser / SDK
  -> Apache (.htaccess)
     -> real static files and directories  -> served directly
     -> api|player-auth|lib/*.php real     -> served directly (frozen SDK contract)
     -> proxy.php / 404.php / index.php    -> dedicated entry point
     -> everything else                    -> index.php front controller
        -> Router: canonical route match
        -> Router: legacy .php match
           -> GET/HEAD web without ajax    -> 301 canonical (query preserved)
           -> other methods                -> internal dispatch, no redirect
        -> no match                        -> 404.php with status 404
```

- `app/bootstrap.php` defines `ROOT_PATH`, changes directory to it, loads
  helpers and the router, and registers a `header_register_callback()` safety
  net that canonicalizes any remaining legacy `Location` header. It does not
  open a database connection and produces no output.
- `app/Request.php` reads `$_SERVER['REQUEST_URI']`, decodes the path exactly
  once, rejects NUL bytes, backslashes, `..` segments and `//`, and strips a
  trailing slash (which the router answers with a 301 for GET/HEAD).
- `app/Route.php` / `app/Router.php` match static segments before parameter
  segments. All numeric placeholders use `\d+`; `/admin/{tab}` uses an
  allowlist. A matched route sets `$GLOBALS['gmi_route']` (`name`, `params`)
  and normalizes `PHP_SELF`, `SCRIPT_NAME`, and `REQUEST_URI`; it never reads
  `php://input` and never touches `$_FILES`.
- Path parameters are injected into `$_GET` / `$_POST` as listed below.
  Handlers under `api/` and `player-auth/` run with `chdir(dirname($handler))`,
  then the original working directory is restored.
- Unknown paths render `404.php` with status 404. Known paths with an
  unsupported method return 405 (JSON `MethodNotAllowed` for API/player-auth,
  plain text for web).

## Web routes

| Method(s) | Canonical path | Handler | Injection |
|---|---|---|---|
| GET | `/` | `app/Pages/landing.php` | - |
| GET | `/home` | `home.php` | - |
| GET | `/login` | `login.php` | - |
| GET, POST | `/logout` | `logout.php` | - |
| GET | `/approval` | `approval.php` | - |
| GET | `/support` | `support.php` (302 → `/admin/support`) | - |
| GET | `/documentation` | `documentation.php` | - |
| GET | `/achievements` | `achievements.php` | - |
| GET | `/privacy` | `privacy.php` | - |
| GET | `/terms` | `terms.php` | - |
| GET | `/cookie` | `cookie.php` | - |
| GET | `/ui-kit` | `ui-kit.php` | - |
| GET | `/switch-lang` | `switch-lang.php` | - |
| GET, POST | `/hero-scores` | `hero-scores.php` | - |
| POST | `/api/tutorial-progress` | `api/tutorial-progress.php` | - |
| GET | `/404` | `404.php` (status 404) | - |
| GET | `/games` | `games.php` | - |
| GET, POST | `/games/new` | `add-game.php` | - |
| GET | `/games/{id}` | `game.php` | `$_GET['id']` |
| GET | `/games/{id}/players` | `game.php` | `$_GET['id']`, `tab=players` |
| GET | `/games/{id}/leaderboards` | `leaderboards.php` | `$_GET['game_id']` |
| GET, POST | `/games/{id}/leaderboards/new` | `add-leaderboard.php` | `$_GET['game_id']` |
| GET, POST | `/games/{id}/leaderboards/{lb}/edit` | `edit-leaderboard.php` | `$_GET['leaderboard_id']` |
| POST | `/games/{id}/leaderboards/{lb}/delete` | `delete-leaderboard.php` | `$_POST['game_id']`, `$_POST['leaderboard_id']` |
| GET | `/games/{id}/scores` | `game-scores.php` | `$_GET['id']`, query `leaderboard_id` |
| GET | `/games/{id}/leaderboards/{lb}/scores` | `game-scores.php` | `$_GET['id']`, `$_GET['leaderboard_id']` |
| POST | `/games/{id}/scores` | `game-scores-add.php` | `$_GET['id']` |
| POST | `/games/{id}/scores/{scoreId}/edit` | `game-scores-edit.php` | `$_POST['score_id']`, `$_POST['game_id']` |
| POST, DELETE | `/games/{id}/scores/{scoreId}` | `game-scores-delete.php` | `$_POST['id']`, `$_POST['game']` |
| POST | `/games/{id}/scores/clear` | `game-scores-clear.php` | `$_POST['id']` |
| POST | `/games/{id}/scores/delete-batch` | `game-scores-delete-batch.php` | `$_POST['game_id']` |
| POST | `/games/{id}/scores/{scoreId}/ban-player` | `game-scores-ban-player.php` | `$_POST['id']`, `$_POST['game']` |
| GET, POST | `/games/{id}/scores/export` | `game-scores-export.php` | `$_GET['id']` |
| GET, POST | `/games/{id}/scores/import` | `game-scores-import.php` | `$_GET['id']` |
| GET | `/games/{id}/storage` | `game.php` | `$_GET['id']`, `tab=storage` |
| POST | `/games/{id}/storage` | `game-storage-save.php` | `$_GET['id']`; CSRF form: key, value (JSON), is_public |
| POST | `/games/{id}/storage/{key}/delete` | `game-storage-delete.php` | `$_POST['id']`, `$_POST['key']` |
| POST | `/games/{id}/player-storage/delete` | `game-player-storage-delete.php` | `$_POST['game_id']`, `player_id`, `key` |
| GET | `/games/{id}/bans` | `game-bans.php` | `$_GET['id']` |
| POST | `/games/{id}/bans` | `game-ban-add.php` | `$_POST['game_id']` |
| POST | `/games/{id}/bans/remove` | `game-bans-remove.php` | `$_POST['game_id']` |
| POST | `/games/{id}/rename` | `game-rename.php` | `$_GET['id']` (JSON body untouched) |
| POST | `/games/{id}/regenerate-secret` | `game-regenerate-secret.php` | `$_POST['id']` |
| POST, DELETE | `/games/{id}` | `delete-game.php` | `$_POST['id']` |
| GET, POST | `/games/{id}/move` | `team-move-game.php` | `$_GET['id']` |
| GET | `/teams` | `teams.php` | - |
| GET, POST | `/teams/new` | `add-team.php` | - |
| GET | `/teams/{id}` | `team.php` | `$_GET['id']` |
| GET | `/teams/{id}/members` | `team.php` | `$_GET['id']`, `tab=members` |
| POST | `/teams/{id}/members` | `team-members.php` | `$_GET['id']` |
| POST | `/teams/{id}/members/{userId}/remove` | `team-members-remove.php` | `$_POST['id']`, `$_POST['user_id']` |
| GET | `/teams/{id}/settings` | `team.php` | `$_GET['id']`, `tab=config` |
| POST, DELETE | `/teams/{id}/settings` | `team-settings.php` | `$_GET['id']` |
| GET | `/settings` | `settings.php` | - |
| POST | `/settings/sessions/{id}/revoke` | `settings-session-revoke.php` | `$_POST['id']` |
| POST | `/settings/api-tokens` | `settings-api-token-create.php` | CSRF form; name, scopes[], expires_in_days (30/90) |
| POST | `/settings/api-tokens/{id}/revoke` | `settings-api-token-revoke.php` | `$_POST['id']`; owner check |
| POST, DELETE | `/settings/account/delete` | `settings-account-delete.php` | - |
| GET | `/admin` | `admin.php` | - |
| GET, POST | `/admin/{tab}` | `admin.php` | `tab` (support, users, games, players, scores, analytics, api-calls, migrate) |
| GET | `/admin/api-errors` | `admin.php` (301 → `/admin/api-calls`) | - |
| POST | `/admin/users/{id}/toggle` | `admin-users-toggle.php` | `$_POST['id']` |
| POST | `/admin/players/{id}/toggle` | `admin-players-toggle.php` | `$_POST['id']` |
| POST | `/admin/scores/{id}/delete` | `admin-scores-delete.php` | `$_POST['id']` |
| POST | `/admin/scores/{id}/ban-player` | `admin-scores-ban-player.php` | `$_POST['id']` |
| GET | `/admin/locales` | `admin-locales.php` | - |
| GET | `/admin/migrate/run` | `migrate.php` | - |
| POST | `/admin/sync-indexes` | `sync-indexes.php` | - |
| GET | `/openapi.json` | `openapi.php` | `application/json`; servers[0].url from `config['host']`; `Referrer-Policy: no-referrer` |
| GET | `/docs/api` | `api-docs.php` (view `pages/api-docs/api-docs.view.php`) | Self-hosted Swagger UI, CSP nonce, `persistAuthorization: false` |
| GET | `/docs/api/{guide}` | `api-guide.php` (view `pages/api-guide/api-guide.view.php`) | Human-readable guide rendered from `docs/api/*.md` inside the site layout; allowlist: `agent-quickstart`, `authentication`, `tokens`, `storage` |
| GET | `/llms.txt` | `llms.php` | Markdown index (`text/markdown`) |
| GET | `/llms-full.txt` | `llms.php` | Concatenated Markdown corpus (`text/markdown`) |
| GET | `/docs/api/{doc}.md` | static files (`docs/api/*.md`) | Served directly (`text/markdown` via `.htaccess`) |

`/admin/{tab}` returns 404 for any tab outside the allowlist. `/admin/api-errors`
returns `301` to `/admin/api-calls`.

## API, player-auth and support routes

All `/api/*` routes answer `OPTIONS` with `204` and these headers:

```
Access-Control-Allow-Origin: *
Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS
Access-Control-Allow-Headers: Content-Type, Authorization, X-CSRF-Token, X-Support-Token, X-Requested-With
```

Every `/api/*` response also carries `Access-Control-Allow-Origin: *`.

| Method(s) | Canonical path | Handler | Injection / rule |
|---|---|---|---|
| POST | `/api/v1/scores` | `api/v1/scores/add.php` | form body or JSON per endpoint |
| GET | `/api/v1/scores` | `api/v1/scores/list.php` | `?game=` |
| POST | `/api/v1/games/{game}/scores` | `api/v1/scores/add.php` | `$_POST['game']`; 400 on conflict |
| GET | `/api/v1/games/{game}/scores` | `api/v1/scores/list.php` | `$_GET['game']`; 400 on conflict |
| POST | `/api/v1/sync` | `api/v1/sync.php` | JSON body passed through untouched |
| GET, PUT, DELETE | `/api/v1/storage/game` | `api/v1/storage/game.php` | GET: public keys, or all keys with Bearer `storage:read`; PUT/DELETE: Bearer `storage:write`, DELETE needs `confirm=<key>` |
| GET, PUT, DELETE | `/api/v1/storage/player` | `api/v1/storage/player.php` | Player token (own data) or Bearer `storage:read`/`storage:write` + `player_id`; DELETE needs `confirm=<key>` |
| POST | `/api/v1/players/logout` | `api/v1/player-logout.php` | `?token=` |
| GET | `/api/v1/auth/discord/callback` | `api/v1/gmi-login.php` | OAuth alias; `.php` callback stays registered |
| GET, POST | `/api/v1/games` | `api/v1/games/index.php` | Bearer `games:read` / `games:write` |
| GET, PATCH, DELETE | `/api/v1/games/{game}` | `api/v1/games/show.php` | Bearer; DELETE needs `confirm=<game name>` |
| GET, POST | `/api/v1/games/{game}/leaderboards` | `api/v1/games/leaderboards.php` | Bearer `leaderboards:read` / `leaderboards:write` |
| GET, PATCH, DELETE | `/api/v1/games/{game}/leaderboards/{leaderboard}` | `api/v1/games/leaderboard.php` | Bearer; DELETE needs `confirm=<leaderboard name>` |
| GET | `/api/v1/games/{game}/analytics` | `api/v1/games/analytics.php` | Bearer `analytics:read` |
| GET, POST | `/api/v1/games/{game}/bans` | `api/v1/games/bans.php` | Bearer `players:read` (GET) / `players:write` (POST) |
| GET, POST | `/api/v1/teams` | `api/v1/teams/index.php` | Bearer `teams:read` (GET) / `teams:write` (POST) |
| GET, PATCH, DELETE | `/api/v1/teams/{team}` | `api/v1/teams/show.php` | Bearer `teams:read` (GET) / `teams:write` (PATCH, DELETE with `confirm=<team name>`) |
| GET, POST | `/api/v1/teams/{team}/members` | `api/v1/teams/members.php` | Bearer `teams:read` (GET) / `teams:write` (POST) |
| DELETE | `/api/v1/teams/{team}/members/{user}` | `api/v1/teams/member.php` | Bearer `teams:write` with `confirm=DELETE` |
| DELETE | `/api/v1/games/{game}/bans/{ban}` | `api/v1/games/ban.php` | Bearer; `confirm=DELETE` |
| PATCH, DELETE | `/api/v1/games/{game}/scores/{score}` | `api/v1/scores/manage.php` | Bearer `scores:write`; DELETE `confirm=DELETE` |
| POST | `/api/v1/tokens/renew` | `api/v1/tokens/renew.php` | Bearer token; same name/scopes, 1–90 days, optional `revoke_previous` |
| POST | `/player-auth/sessions` | `player-auth/login-start.php` | - |
| GET | `/player-auth/sessions/{token}` | `player-auth/check-session.php` | `$_GET['session'] = {token}` |
| GET | `/player-auth/tokens/{token}` | `player-auth/check-token.php` | `$_GET['token'] = {token}`; `game` stays in query |
| GET | `/player-auth/discord/login` | `player-auth/discord/login.php` | - |
| GET | `/player-auth/discord/callback` | `player-auth/discord/callback.php` | - |
| POST | `/api/support/start` | `api/support/start.php` | - |
| GET | `/api/support/messages` | `api/support/messages.php` | - |
| POST | `/api/support/send` | `api/support/send.php` | - |
| POST | `/api/support/read` | `api/support/read.php` | - |
| GET | `/api/internal/support/list` | `api/internal/support/list.php` | - |
| GET | `/api/internal/support/messages` | `api/internal/support/messages.php` | - |
| POST | `/api/internal/support/read` | `api/internal/support/read.php` | - |
| POST | `/api/internal/support/reply` | `api/internal/support/reply.php` | - |
| POST | `/api/internal/support/status` | `api/internal/support/status.php` | - |
| GET | `/api/internal/support/unread` | `api/internal/support/unread.php` | - |
| GET | `/api/internal/admin/calls` | `api/internal/admin/calls.php` | - |
| POST | `/api/internal/games/{id}/player-auth` | `api/internal/games/toggle-player-auth.php` | `$_POST['id']` |

The canonical player-auth routes are additive aliases. The `.php` paths under
`player-auth/` remain the SDK contract and are never redirected.

Management routes authenticate with `Authorization: Bearer gmi_...` (scope-checked,
rate-limited per token and per IP, audit-logged for writes). On `GET /api/v1/scores`
and `GET /api/v1/games/{game}/scores`, a valid Bearer token with `scores:read` lets
the owner or a team member bypass player-auth and private-leaderboard checks;
without the header the existing flow is unchanged. On `POST` score endpoints, an
`Authorization` header selects the plain management flow (no game hash); without it
the signed SDK flow is unchanged. `client_secret` is never returned by token routes.

## API documentation routes

- `lib/OpenApiSpec.php` is the single OpenAPI 3.1 source. `openapi.php` serves it at
  `/openapi.json`; `llms.php` derives `/llms.txt` and `/llms-full.txt` from it plus the
  Markdown docs and `sdk/PROTOCOL.md`.
- `api-docs.php` renders self-hosted Swagger UI from `assets/vendor/swagger-ui/`
  (copied from the `swagger-ui-dist` npm package by `npm run build:swagger`).
- Markdown docs live in `docs/api/` and are served as static files. `.htaccess`
  excludes the exact `/docs/api` redirect target from the real-directory rule so the
  front controller can serve the Swagger page, and maps `.md` to `text/markdown`.
- `lib/apiDocs.php` renders the `docs/api/*.md` files as human-readable site
  pages at `/docs/api/agent-quickstart`, `/docs/api/authentication` and
  `/docs/api/tokens` (site layout, tables and code blocks with copy button).
  Translated copies live in `docs/api/{it,es,fr,de}/*.md` and are picked by the
  current site language, with the English files as fallback. The English `.md`
  files stay the canonical source for agents; documentation and settings link
  to the human pages.
- `npm run validate:openapi` (`php scripts/validate-openapi.php`) checks refs,
  operationIds, parameters, responses, security schemes and two-way coverage of the
  canonical routes in `routes/api.php` (legacy `.php` and `/api/internal/*` excluded).
- New management handlers under `api/v1/` are listed in `app/Api/legacy-manifest.php`.

## Legacy `.php` compatibility

`routes/legacy.php` is the single map used by `app/Support/legacy.php`.
`routes/api.php` and `api/**/*.php` paths listed in
`app/Api/legacy-manifest.php`, plus `player-auth/**/*.php`, are registered
with `redirect => false`.

Rules:

- `GET`/`HEAD` for a legacy web path, without `ajax=1` and without
  `X-Requested-With`, redirects `301` to the canonical URL built from the
  legacy query. Extra query parameters are preserved (`/game.php?id=12&name=x`
  → `/games/12?name=x`).
- If the canonical cannot be built (for example `/game.php` without `id`), the
  request is dispatched to the legacy script without a redirect.
- `POST`, `PUT`, `PATCH`, `DELETE` and AJAX requests are dispatched internally,
  never redirected. The legacy action scripts keep their CSRF and auth checks.
- `/index.php` → `301 /`.
- `/delete-score.php` has no canonical route of its own; it stays registered
  with `redirect => false` and its existing handler.
- `/switch-lang.php`, `/login.php`, `lib/checkSession.php`, `lib/db.php` and
  `lib/maintenance.php` produce canonical redirect targets. `go` is
  canonicalized and only internal single-slash paths are accepted
  (`//evil.com` falls back to `/`).
- API and player-auth `.php` paths answer with their normal status (typically
  `200`) and never receive a `301`.

`app/Support/urls.php` exposes:

- `url(string $path, array $query = []): string` - builds and canonicalizes an
  internal URL.
- `redirect(string $target, array $query = [], int $status = 302, bool $allowExternal = false): void`
  - canonicalizes the target, preserves query/fragment, rejects external and
  protocol-relative URLs unless explicitly allowed, then exits.
- `redirect_legacy(string $target, array $query = [], int $status = 302): void`.
- `canonicalize_url(string $url): string`.

## Proxy contract (`proxy.php`)

The public contract used by `gmiscores.altervista.org` is unchanged:

```
GET/POST /proxy.php?path=api/v1/list.php&game=12
POST     /proxy.php?path=api/v1/add.php&_method=POST   (form-urlencoded body)
```

Hardening:

1. `path` must be a string, start with `api/`, end with `.php`, and contain no
   NUL, backslash, `//`, or `.`/`..` segment.
2. `realpath()` must stay inside `api/`, the target must be a readable file,
   and its relative path must be listed in `app/Api/legacy-manifest.php`.
3. Methods allowed: `GET, POST, PUT, PATCH, DELETE, OPTIONS`; anything else is
   `405`. Invalid paths are `404`.
4. The body is parsed into `$_POST` only when the request is a write method and
   `Content-Type` is `application/x-www-form-urlencoded`. JSON and multipart
   bodies are left untouched for the endpoint (`sync.php` reads
   `php://input`).
5. The endpoint runs as a clean subrequest: `REQUEST_METHOD`, `SCRIPT_NAME`,
   `PHP_SELF`, `SCRIPT_FILENAME` are set, `$GLOBALS['gmi_api_path']` is set to
   the endpoint path for request logging, `chdir(dirname($file))` is applied and
   restored afterwards. `path` and `_method` are removed from `$_GET`.
6. `lib/requestLog.php` logs each API call once in the shutdown handler
   (channel, path, status, duration, sanitized data) and prefers
   `$GLOBALS['gmi_api_path']`. `lib/apiReplyError.php` and `app/Router.php` only
   record the error code/message in `$GLOBALS['gmi_request_error']`.

The test suite verifies that the manifest and the files under `api/` match
exactly, and covers traversal, invalid paths, invalid methods, form bodies and
JSON bodies through the proxy.

## Compatibility notes

- `includes/layout.php` emits `<base href="/">`; `includes/navbar.php`,
  `includes/footer.php`, `includes/table-filters.php`,
  `assets/ui-kit/PageHeader/page-header.php` (breadcrumbs and page header) use
  canonical URLs and route-aware active/back state.
- Templates and JS sources use canonical `href`, `action`, `fetch()` and
  `window.location` URLs. Bundles are rebuilt with `npm run build:js`.
- The tutorial targets `/games/new` and uses `/api/tutorial-progress`; the
  landing hero posts to `/hero-scores`.
- `sitemap.xml` and `robots.txt` use canonical paths and exclude `/admin`,
  `/api/`, `/settings`, `/login`, `/logout`, `/switch-lang`; robots allows
  `/openapi.json`, `/docs/`, `/llms.txt` and `/llms-full.txt`.
- `pages/documentation/*` shows the canonical extensionless API and player-auth routes and notes that the old `.php` paths remain available as backward-compatible aliases. `sdk/PROTOCOL.md` keeps the `.php` SDK wire contract examples. REST aliases are additive.
- `.env` OAuth callbacks keep their `.php` paths (registered with Discord).
## Testing

Open `/lib/tests.php` in a browser while signed in as an administrator. The page
runs the server test suite and reports each passed or failed check. No CLI tools
are required on the production host.
