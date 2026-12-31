# GMI Cloud - GameMaker Italia Platform

A server-side platform for managing game leaderboards, scores, and player data. Designed for game developers using GameMaker Studio 2, it provides a REST API for score submission and retrieval, player authentication, cloud save synchronization, and team-based game management.

## Tech Stack

| Layer | Technology |
|---|---|
| Language | PHP 8.0+ (vanilla, no framework) |
| Database | MySQL (mysqli, prepared statements) |
| Auth | Discord OAuth2 (developers), separate player auth flow |
| Session | AES-128-CBC encrypted cookies with HMAC-SHA256 signing |
| Frontend CSS | Compiled `assets/css/app.css` (Tailwind 3.4 + Sass design system, light only) |
| Frontend JS | Vanilla JS + bundled UI kit (esbuild), Chart.js, Tippy.js, Popper.js |
| i18n | Custom JSON-based system with `__()` helper (EN, IT, ES, FR, DE) |
| API | REST (JSON), OpenAPI 3.1 + self-hosted Swagger UI, account API tokens (Bearer + scopes), rate-limited, hash-verified score submission (SHA-1 + secret) |
| SDKs | GameMaker (GML), Godot (GDScript), Unity (C#), Unreal Engine (C++), Python, JavaScript (browser), Node.js, Go, Rust, C#/.NET, C++, Java; protocol shared by all |
| Hosting | Altervista / XAMPP, Cloudflare-compatible |

## File Structure

```
/
├── assets/              Static files (compiled CSS, JS, images, UI Kit)
├── assets/design-system/  Design system sources (Tailwind entry + SCSS tokens/atoms/sections)
├── scripts/build-css.mjs  CSS build (Tailwind → Sass → assets/css/app.css, committed)
├── scripts/build-js.mjs   JS build (esbuild → assets/js/dist/*.min.js + assets/ui-kit/dist/*.min.js, committed)
├── includes/            Master layout and reusable template partials
├── lib/                 Core server libraries (DB, auth, CSRF, i18n, etc.)
├── models/              Database entity classes with schema definitions
├── pages/               View templates organized per page
├── api/                 REST API endpoints (v1 + internal)
├── sdk/                 SDK packages (GameMaker, Godot, Unity, Unreal, Python, JavaScript, Node.js, Go, Rust, C#, C++, Java) and shared protocol
├── locales/             Translation files (JSON)
├── migrations/          Database migration scripts
├── player-auth/         Player-side OAuth flow
├── app/                 Front-controller bootstrap, router, request/route objects, URL/legacy helpers
├── routes/              Route tables (web.php, api.php, legacy.php)
├── docs/routing.md      Complete route tables, legacy rules and proxy contract
├── docs/api/            Machine-readable API docs (Markdown: auth, tokens, errors, agent quickstart)
├── assets/vendor/swagger-ui/  Self-hosted Swagger UI assets (built with npm run build:swagger)
├── .env.example         Environment configuration template
├── .htaccess            Security rules, routing rewrite and PHP engine config
└── *.php                Root-level controller scripts (included by the router)
```

## Architecture

The project follows a custom MVC-like pattern with a single front controller:

1. **`index.php`** is the front controller: it loads `app/bootstrap.php` and calls `App\Router::dispatch()`. The router matches canonical routes in `routes/web.php` / `routes/api.php`, then handles legacy `.php` aliases via `routes/legacy.php`. Root PHP files remain the controller scripts and are included by the router; only the landing page lives in `app/Pages/landing.php`.
2. **`/pages/`** contains view templates organized in subdirectories. Each page folder holds `.view.php` (HTML template), optional `.script.php` (page-specific JS), and `-tab-render.php` files for multi-tab interfaces.
3. **`/models/`** defines static entity classes with a `$schema` array describing table structure, indexes, foreign keys, and relations.
4. **`/lib/`** provides shared services: database connection, session management, CSRF protection, rate limiting, encryption, i18n, and more.
5. **`/includes/`** contains the master layout and reusable components (navbar, footer, table, filters).
6. **`/assets/ui-kit/`** exposes 16+ reusable PHP UI components (Button, Input, Modal, Table, Tabs, Toast, etc.) each with its own render function (the `ds-*` styles come from the compiled design system).
7. **`/routes/`** holds the web, API and legacy route tables. **`app/Support/urls.php`** and **`app/Support/legacy.php`** provide `url()`, `redirect()`, `redirect_legacy()`, `canonicalize_url()` and the legacy-to-canonical path builder. The bootstrap does not connect to the database.

### Request Flow

```
Browser/SDK request --> Apache .htaccess
  --> static file / api|player-auth|lib/*.php / proxy.php / 404.php: direct
  --> everything else: index.php (App\Router::dispatch())
      --> canonical route match --> include root controller or api handler
      --> legacy .php match
          --> GET/HEAD web (no ajax) --> 301 canonical URL
          --> POST/DELETE/AJAX/API     --> internal dispatch, no redirect
      --> no match --> 404.php (status 404)
  --> controller sets $view, $pageName, loads data
  --> require "includes/layout.php"
      --> renders full HTML (head, <base href="/">, navbar, sidebar)
      --> includes pages/$view/$view.view.php, footer, toast, tutorial
```

## Environment Configuration

The `.env` file is not tracked in the repository. Copy `.env.example` to `.env` and fill in your values:

```bash
cp .env.example .env
```

Key configuration sections:

- **Database** -- MySQL host, port, name, user, password
- **Discord OAuth2** -- Client ID, client secret, redirect URI for developer login
- **reCAPTCHA** -- Site key and secret for form protection
- **Cookie encryption** -- AES key and HMAC secret for session security
- **Analytics** -- Google Tag Manager ID
- **HTTPS** -- Toggle HTTPS enforcement (set behind Cloudflare)
- **Maintenance** -- Toggle maintenance mode

Maintenance mode (`MAINTENANCE=true`) blocks every write action: browser action
pages redirect back with a toast and JSON API write endpoints answer `503` with
`Retry-After`. Read-only pages keep working and show a banner. `migrate.php` and
the admin *Migrations* tab stay reachable, so maintenance mode can be enabled
while applying a migration.

### Holiday and fireworks local preview

Holiday timestamps use `Europe/Rome`. The holiday theme runs until 7 January
2027 00:00, while the New Year fireworks overlay (`assets/js/fireworks.js`)
runs on the landing page only, on 1 January 2027 from 00:00 through 23:59:59,
and removes itself at midnight without a reload. The landing page countdown
targets New Year 2027 only.

To preview the fireworks before the real date, set this in `.env`:

```ini
APP_ENV=local
HOLIDAY_SIMULATED_NOW="2027-01-01T20:00:00+01:00"
```

`HOLIDAY_SIMULATED_NOW` accepts any date parsable by PHP and defaults to
`Europe/Rome` when no offset is given. It is ignored unless `APP_ENV=local`.
PHP and `holiday.js`/`fireworks.js` share the same simulated clock, so the
countdown, snowfall, fireworks start/stop and holiday cleanup all behave as if
it were that date. Leave the value empty to use real time.

## .htaccess

The root `.htaccess` handles:

- **Security** -- Blocks direct browser access to `/includes` and `/pages`
- **Routing** -- Serves real static files, directory assets, `index.php`, `proxy.php`, `404.php` and real `.php` files under `api/`, `player-auth/`, `lib/` directly; everything else goes to `index.php` with `[L,QSA]` (`Options -Indexes -MultiViews`, `DirectorySlash Off`)
- **Caching** -- Sets 1-year cache headers for static assets
- **404** -- Custom error page
- **PHP Engine** -- Routes requests through Altervista's PHP 8 engine

## Routing and legacy URLs

Web pages use clean nested routes, for example `/games/12`, `/games/12/players`,
`/games/12/leaderboards/5/scores`, `/teams/3/members`, `/admin/users` and
`/documentation`. Legacy `.php` web URLs remain compatible: GET requests are
redirected `301` to the canonical route with the query preserved, while POST,
DELETE and AJAX requests are dispatched internally without a redirect. API and
`player-auth` `.php` paths are never redirected because SDKs and existing game
clients rely on them. `proxy.php` keeps the `?path=api/...&_method=...` contract
used by the external `gmiscores` deployment and now validates paths against
`app/Api/legacy-manifest.php`.

The complete route tables, legacy map, proxy hardening details and URL helper
semantics are documented in [`docs/routing.md`](docs/routing.md).

## API

Endpoints live under `/api/`. The public v1 API handles:

| Canonical endpoint | Method | Description |
|---|---|---|
| `/api/v1/scores` | POST | Submit a score (rate-limited, hash-verified: SHA-1 + secret) |
| `/api/v1/scores` | GET | Retrieve scores for a game/leaderboard |
| `/api/v1/sync` | POST | Cloud save synchronization (JSON body) |
| `/api/v1/storage/game` | GET, PUT, DELETE | Game Storage: global game settings keys (public reads, Bearer `storage:write` writes) |
| `/api/v1/storage/player` | GET, PUT, DELETE | Player Storage: per-player key-value data (player token or Bearer + `player_id`) |
| `/api/v1/players/logout` | POST | Player session logout |
| `/api/v1/auth/discord/callback` | GET | Discord OAuth callback alias for player login |

Additive REST aliases also expose `/api/v1/games/{game}/scores` (POST and GET),
`/player-auth/sessions`, `/player-auth/tokens/{token}`, and the support/internal
endpoints. The historical `.php` paths (`/api/v1/scores/add.php`,
`/api/v1/add.php`, `/api/v1/list.php`, `/api/v1/sync.php`, `player-auth/*.php`)
remain available and byte-compatible for existing SDKs.

Internal admin endpoints under `/api/internal/` require server-side authentication.

### OpenAPI, Swagger UI and agent docs

- `/openapi.json` -- OpenAPI 3.1 specification generated from `lib/OpenApiSpec.php` (single source, `servers[0].url` from `config['host']`).
- `/docs/api` -- self-hosted Swagger UI (assets in `assets/vendor/swagger-ui/`, no CDN; built by `npm run build:swagger`).
- `/llms.txt` and `/llms-full.txt` -- machine-readable index and concatenated Markdown corpus derived from the spec, `docs/api/*.md` and `sdk/PROTOCOL.md`.
- `/docs/api/agent-quickstart`, `/docs/api/authentication`, `/docs/api/tokens` -- human-readable site pages rendered from `docs/api/*.md` by `lib/apiDocs.php` (site layout, tables, code blocks with copy button). Translated copies for `it`, `es`, `fr` and `de` live in `docs/api/{lang}/*.md` and are used automatically for the current site language; English stays the fallback.
- `/docs/api/*.md` -- static Markdown docs: `authentication.md`, `tokens.md`, `errors.md`, `agent-quickstart.md` (canonical content in English, kept for agents).
- `npm run validate:openapi` -- checks the spec (refs, operationIds, responses, security schemes) and two-way coverage of canonical `routes/api.php` routes. Legacy `.php` endpoints and `/api/internal/*` stay out of the public spec.

### Account API tokens and management endpoints

Account owners create scoped API tokens in `/settings` (card **API tokens**). The raw token (`gmi_...`) is shown once and stored only as a SHA-256 hash; tokens expire after 1–90 days (UI offers 30 or 90, default 90) and can be rotated with `POST /api/v1/tokens/renew` (same name/scopes; old token stays valid until expiry unless `revoke_previous: true`). Tokens are additive credentials and never replace `client_secret` or player tokens; `client_secret` is never returned by token endpoints or logs, and token values stay out of URLs/logs.

Scopes:

- Read: `games:read`, `scores:read`, `leaderboards:read`, `analytics:read`, `players:read`, `teams:read`, `storage:read`
- Write: `games:write`, `leaderboards:write`, `scores:write`, `players:write`, `teams:write`, `storage:write`

Management endpoints (Bearer token, owned or team resources; team members can read, team admins and owners can write):

| Endpoint | Methods | Scope(s) |
|---|---|---|
| `/api/v1/games` | GET, POST | `games:read`, `games:write` |
| `/api/v1/games/{game}` | GET, PATCH, DELETE | `games:read`, `games:write` |
| `/api/v1/games/{game}/leaderboards` | GET, POST | `leaderboards:read`, `leaderboards:write` |
| `/api/v1/games/{game}/leaderboards/{leaderboard}` | GET, PATCH, DELETE | `leaderboards:read`, `leaderboards:write` |
| `/api/v1/games/{game}/analytics` | GET | `analytics:read` |
| `/api/v1/games/{game}/bans` | GET, POST | `players:read`, `players:write` |
| `/api/v1/games/{game}/bans/{ban}` | DELETE | `players:write` |
| `/api/v1/teams` | GET, POST | `teams:read`, `teams:write` |
| `/api/v1/teams/{team}` | GET, PATCH, DELETE | `teams:read`, `teams:write` |
| `/api/v1/teams/{team}/members` | GET, POST | `teams:read`, `teams:write` |
| `/api/v1/teams/{team}/members/{user}` | DELETE | `teams:write` |
| `/api/v1/games/{game}/scores/{score}` | PATCH, DELETE | `scores:write` |
| `/api/v1/tokens/renew` | POST | any valid token |

Destructive calls need explicit confirmation: game delete = current game name, leaderboard delete = current leaderboard name, team delete = current team name, score/ban/member delete = `DELETE`; the only leaderboard of a game cannot be deleted. Writes are recorded in `api_audit_log`; token/audit tables come from migration `020_create_api_tokens.php`, which must run before the code that reads them is deployed. See [`docs/api/tokens.md`](docs/api/tokens.md), [`docs/api/authentication.md`](docs/api/authentication.md), [`docs/api/errors.md`](docs/api/errors.md) and [`docs/api/agent-quickstart.md`](docs/api/agent-quickstart.md).

## Testing

Open `/lib/tests.php` in a browser while signed in as an administrator. The page
runs the server test suite and shows passed and failed checks. No CLI tools are
required on the production host.

## Official SDKs

All SDKs implement the same contract, documented in [`sdk/PROTOCOL.md`](sdk/PROTOCOL.md): signing rules, Base64/URL encoding, player login, offline queue and error codes. Shared test vectors live in `sdk/spec/fixtures/` and are checked with `npm run test:sdk`.

### GameMaker Studio 2

The GameMaker package (`sdk/GameMaker/sdk.yymps`) contains GML scripts:

- `gmi_init` -- Initialize SDK with game credentials
- `gmi_scores_send` -- Submit a score
- `gmi_scores_get_list` -- Fetch leaderboard data
- `gmi_login` / `gmi_logout` -- Player authentication
- `gmi_sync_flush` -- Cloud save synchronization
- `gmi_game_storage_get` / `gmi_game_storage_set` / `gmi_game_storage_delete` -- Game Storage (global keys per game)
- `gmi_player_storage_get` / `gmi_player_storage_set` / `gmi_player_storage_delete` -- Player Storage (keys of the logged-in player)
- `gmi_draw_debug` -- Debug overlay for development

Import the `.yymps` file into your GameMaker project via Marketplace > Local Package.

### Godot

The GDScript addon lives in `sdk/Godot/addons/gmi_cloud/` and is distributed as `sdk/Godot/dist/gmi-cloud-godot-1.0.0.zip`. Copy the addon into your project, enable it (or register `GmiCloud` as an autoload) and call `GmiCloud.gmi_init()`. See `sdk/Godot/README.md` and the sample project in `sdk/Godot/sample/`.

### Unity

The UPM package lives in `sdk/Unity/` and is distributed as `sdk/Unity/dist/gmi-cloud-unity-1.0.0.zip`. Install it from Package Manager with **Add package from disk** (`sdk/Unity/package.json`), create a `GmiCloudConfig` asset and add `GmiCloudClient` to a GameObject. Player sessions are stored in an AES-encrypted JSON file in `Application.persistentDataPath`. See `sdk/Unity/README.md`.

### Unreal Engine

The C++ plugin lives in `sdk/Unreal/GMICloud/` and is distributed as `sdk/Unreal/dist/gmi-cloud-unreal-1.0.0.zip`. Copy `GMICloud` into your project's `Plugins/` folder, enable the plugin and configure `UGMICloudSubsystem` from C++. See `sdk/Unreal/README.md` and the C++ sample in `sdk/Unreal/Samples/`.

### JavaScript (browser)

The browser SDK lives in `sdk/JavaScript/` and is distributed as `sdk/JavaScript/dist/gmi-cloud-javascript-1.0.0.zip`. Include `gmi-cloud.js` with a `<script>` tag and use the global `GmiCloud` class; it uses `fetch`, Web Crypto SHA-1 and optional `localStorage`/`sessionStorage` sessions without dependencies. See `sdk/JavaScript/README.md`.

### Language SDKs

All packages implement the same signing rules, login flow and sync contract:

| Language | Source | Download |
| --- | --- | --- |
| Python 3.9+ | `sdk/Python/` | `sdk/Python/dist/gmi-cloud-python-1.0.0.zip` |
| JavaScript (browser) | `sdk/JavaScript/` | `sdk/JavaScript/dist/gmi-cloud-javascript-1.0.0.zip` |
| Node.js 26.13.1+ | `sdk/Node/` | `sdk/Node/dist/gmi-cloud-node-1.0.0.zip` |
| Go 1.21+ | `sdk/Go/` | `sdk/Go/dist/gmi-cloud-go-1.0.0.zip` |
| Rust 1.70+ | `sdk/Rust/` | `sdk/Rust/dist/gmi-cloud-rust-1.0.0.zip` |
| C# / .NET 8 | `sdk/CSharp/` | `sdk/CSharp/dist/gmi-cloud-csharp-1.0.0.zip` |
| C++17 | `sdk/Cpp/` | `sdk/Cpp/dist/gmi-cloud-cpp-1.0.0.zip` |
| Java 25 LTS+ | `sdk/Java/` | `sdk/Java/dist/gmi-cloud-java-1.0.0.zip` |

JavaScript uses browser `fetch` and Web Crypto with no dependencies; Python and Node.js use only their standard library, Go uses the standard library,
Rust keeps the signing layer dependency-free (the optional client uses `ureq`),
C# uses `HttpClient` and `System.Text.Json`, and C++ ships a libcurl client with
vendored nlohmann/json. See each `README.md` for install and API details.

## Database

MySQL tables are defined in `/models/` via schema arrays and managed through numbered migration scripts in `/migrations/`. Run the migration endpoint to apply pending schema changes.

Core tables: `users`, `games`, `players`, `scores`, `bans`, `leaderboards`, `teams`, `team_members`, `cloud_saves`, `achievements`, `player_achievements`, `api_errors`, `sync_operations`, `api_tokens`, `api_audit_log`, `game_storage`, `player_storage`.

Storage services: `migrations/021_create_storage_tables.php` creates `game_storage` and `player_storage`. See [`docs/storage.md`](docs/storage.md) (evaluation) and [`docs/api/storage.md`](docs/api/storage.md) (API guide).

Migration order for API tokens: deploy and run `020_create_api_tokens.php` (via `/admin/migrate/run`) before enabling the code/UI that reads `api_tokens` and `api_audit_log`.

## Internationalization

Translations are stored as JSON files in `/locales/`. The `getLang.php` library reads the locale from the user's cookie or browser preference and loads the corresponding file. Use the `__()` helper function to retrieve translated strings throughout the codebase.

Supported languages: English, Italian, Spanish, French, German.

## Design System

The UI follows the GMI Frontend portal design system (light only, square corners, no shadows):

- **Tokens**: `assets/design-system/scss/tokens.scss` (`--ds-*` variables, page `#E8EDF1`, surface `#FFFFFF`)
- **Atoms**: `assets/design-system/scss/atoms/` - one `ds-*` class per component (`ds-btn`, `ds-alert`, `ds-badge`, `ds-card`, `ds-input`, `ds-table`, `ds-tabs`, `ds-modal`, `ds-toast`, …)
- **PHP API unchanged**: `ui_button()`, `ui_alert()`, etc. keep their signatures; only the emitted HTML/CSS changed
- **Preview**: open `/ui-kit.php` in the browser to see every atom rendered

Rebuild the CSS and the UI-kit JS bundle after touching the design system (requires Node 20+):

```bash
npm ci
npm run build           # minified CSS + JS bundles + self-hosted Swagger UI assets
npm run build:css       # writes assets/css/app.css (committed: the deploy is git-ftp)
npm run build:js        # writes assets/js/dist/*.min.js and assets/ui-kit/dist/*.min.js
npm run build:swagger   # copies Swagger UI files into assets/vendor/swagger-ui/
npm run validate:openapi # validates the spec and API route coverage
npm run dev             # rebuild CSS + JS on change
```

CI verifies reproducibility (`npm ci && npm run build` must not dirty the committed assets).

## Development

1. Ensure PHP 8+ and MySQL are available (XAMPP or similar)
2. Clone the repository
3. Copy `.env.example` to `.env` and configure
4. Import the database schema or run migrations
5. Access the site via `http://localhost/htdocs/` (XAMPP) or the Altervista URL
