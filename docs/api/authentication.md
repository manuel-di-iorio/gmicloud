# Authentication

GMI Scores uses three independent credential types. They do not replace each
other:

| Credential | Used by | Where it goes | Endpoints |
| --- | --- | --- | --- |
| Game secret + SHA-1 hash | Game clients (SDKs) | Form/query fields (`hash`, `player`) | `POST /api/v1/scores`, `GET /api/v1/scores` (private leaderboards), `POST /api/v1/sync`, `/api/v1/auth/discord/callback` (OAuth) |
| Player token | Players, through the game client | `token` form/query field | Score submission and reads for games with player auth, `/api/v1/players/logout`, `/player-auth/tokens/{token}` |
| Account API token (`Bearer gmi_...`) | Agents, scripts, dashboards | `Authorization: Bearer gmi_...` header | Game, leaderboard, score, ban, analytics and token renewal endpoints |

The OpenAPI specification at `/openapi.json` is the contract. Security schemes
are declared in `components.securitySchemes` (`bearerAuth`, `gameHash`,
`playerToken`).

## 1. Game secret and SHA-1 hash

Every game has a numeric `game_id` and a `client_secret`, visible to the owner in
the dashboard. The secret is embedded in game clients, so it is an integrity
check against casual tampering, not a server-side secret.

### Score submission (`POST /api/v1/scores`)

1. Encode the player name as UTF-8, trim it, then encode it with standard Base64
   (`+`, `/`, `=` padding allowed).
2. Build the signed string with the **raw** Base64 value:
   `game=<game>[&leaderboardId=<id>][&tags=<tags>]&score=<score>&player=<base64 player>`
   The preferred field is `leaderboardId`; the legacy `leaderboard_id` is still accepted (sign it with the same name used in the request).
3. Hash it: `hash = sha1(signed_string + client_secret)` (lowercase hex).
4. Send `application/x-www-form-urlencoded`. URL-encode the Base64 player in the
   form body (`fn5+` becomes `fn5%2B`).

Example with placeholders (player `~~~`, Base64 `fn5+`):

```bash
curl -X POST "https://gmicloud.altervista.org/api/v1/scores" \
  -d "game=12&leaderboardId=42&score=1337&player=fn5%2B&hash=<sha1_of_signed_string_plus_secret>"
```

### Private leaderboards (`GET /api/v1/scores`)

Private leaderboards require:

`hash = sha1("game=<game>&leaderboardId=<leaderboardId>" + client_secret)`

Send it as the `hash` query parameter. `leaderboardId` is the preferred query field; the legacy `leaderboard_id` is still accepted and must be signed as `leaderboard_id=<id>`. The player token is not signed.

Do not use real secrets in examples, tickets or logs.

## 2. Player token

Games with player authentication require a player token. The SDK flow is:

1. `POST /player-auth/sessions` returns `session_token`.
2. Open `/player-auth/discord/login?session=<session_token>` in the browser.
3. Poll `GET /player-auth/sessions/{token}` every 3 seconds (max 60 times) until
   `logged: true`. The response contains the opaque player `token`, `username`
   and `user_id`.
4. Save the token and validate it on later launches with
   `GET /player-auth/tokens/{token}?game=<game>`.
5. Log out with `POST /api/v1/players/logout?token=<token>`.

The player token is an opaque encrypted string. Never parse it, log it or send
it to third parties. It is not an account API token and cannot call management
endpoints.

## 3. Account API token (`Authorization: Bearer gmi_...`)

Create a token in Settings > API tokens. The full token (`gmi_` + 32 random bytes
in base64url) is shown once. Only its SHA-256 hash is stored.

```bash
curl "https://gmicloud.altervista.org/api/v1/games" \
  -H "Authorization: Bearer gmi_your_token_here"
```

Rules:

- Send the token only in the `Authorization` header. Never put it in a URL,
  query string, log line or error report.
- A missing, malformed, revoked or expired token returns `401`
  (`AuthenticationRequired` or `InvalidToken`).
- A valid token without the required scope returns `403` (`InsufficientScope`).
- The token owner must be an approved user. Game writes require the owner or a
  team admin; game reads also allow team members.
- Tokens expire after at most 90 days. Renew them with
  `POST /api/v1/tokens/renew` before expiry.
- Read-only tokens never return `client_secret`. Creating a game with a token
  does not return the new game secret either: read it in the dashboard.
- Tokens cannot delete the account, manage other users, change admin settings or
  create arbitrary tokens.

See [tokens.md](tokens.md) for scopes, renewal and revocation.

## Legacy compatibility

The `.php` paths used by existing SDKs (`/api/v1/add.php`, `/api/v1/list.php`,
`/api/v1/sync.php`, `/api/v1/scores/add.php`, `/api/v1/scores/list.php`,
`/player-auth/*.php`) remain available and unchanged. `/api/internal/*` is for
server-to-server use only.
