# Account API tokens

Account API tokens let agents and automation read and manage the games of an
account with explicit scopes. They are additional credentials: they do not
replace the game `client_secret` or player tokens.

## Format and storage

- Raw format: `gmi_` + 32 random bytes encoded as base64url (no padding).
- Stored server-side as SHA-256 hex only (`token_hash`).
- `token_prefix` (for example `gmi_ab12`) is shown in Settings to identify a
  token without revealing it.
- The raw token is shown once at creation and once at renewal. It is kept in the
  session flash for a single render and is never stored in the browser.

## Scopes

| Scope | Access |
| --- | --- |
| `games:read` | `GET /api/v1/games`, `GET /api/v1/games/{game}` |
| `scores:read` | `GET /api/v1/scores`, `GET /api/v1/games/{game}/scores` (including games with player auth and private leaderboards for owner/team members) |
| `leaderboards:read` | `GET /api/v1/games/{game}/leaderboards`, `GET /api/v1/games/{game}/leaderboards/{leaderboard}` |
| `analytics:read` | `GET /api/v1/games/{game}/analytics` |
| `players:read` | `GET /api/v1/games/{game}/bans` |
| `teams:read` | `GET /api/v1/teams`, `GET /api/v1/teams/{team}`, `GET /api/v1/teams/{team}/members` |
| `storage:read` | `GET /api/v1/storage/game` (all keys, including private), `GET /api/v1/storage/player` (with `player_id`) |
| `games:write` | `POST /api/v1/games`, `PATCH /api/v1/games/{game}`, `DELETE /api/v1/games/{game}` |
| `leaderboards:write` | `POST`, `PATCH`, `DELETE` under `/api/v1/games/{game}/leaderboards` |
| `scores:write` | `POST /api/v1/scores` (management mode), `PATCH`/`DELETE /api/v1/games/{game}/scores/{score}` |
| `players:write` | `POST /api/v1/games/{game}/bans`, `DELETE /api/v1/games/{game}/bans/{ban}` |
| `teams:write` | `POST /api/v1/teams`, `PATCH`/`DELETE /api/v1/teams/{team}`, `POST /api/v1/teams/{team}/members`, `DELETE /api/v1/teams/{team}/members/{user}` |
| `storage:write` | `PUT`/`DELETE /api/v1/storage/game`, `PUT`/`DELETE /api/v1/storage/player` (with `player_id`; game clients write their own Player Storage with the player token) |

Team endpoints are readable by team members (`teams:read`); only team admins
can change a team or its members (`teams:write`).

Write scopes are powerful. Grant only what an agent needs. Destructive requests
require an explicit confirmation field in the JSON body:

- delete a game: `confirm` = current game name;
- delete a leaderboard: `confirm` = current leaderboard name;
- delete a score or remove a ban: `confirm` = `DELETE`;
- delete a team: `confirm` = current team name;
- remove a team member: `confirm` = `DELETE`.

All successful token writes are appended to `api_audit_log` (user, token id,
action, resource, timestamp, IP).

## Expiry and renewal

Tokens expire after 1-90 days (default and maximum: 90). The Settings modal
offers 30 or 90 days.

An automation can renew its token before expiry:

```bash
curl -X POST "https://gmicloud.altervista.org/api/v1/tokens/renew" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"expires_in_days":90,"revoke_previous":false}'
```

The response contains a new raw `token` (shown once), the same name and scopes,
and a fresh expiry. By default the old token stays valid until its original
expiry so the client can switch without downtime. Send `"revoke_previous": true`
to revoke the old token immediately.

Recommended rotation loop:

1. Store the new token in the secret manager before the next request.
2. Replace `$GMI_TOKEN` with the new value.
3. Optionally revoke the old token, or let it expire.

## Revocation and visibility

- Revoke a token from Settings > API tokens. Revocation takes effect
  immediately.
- Deleting the account cascades to all its tokens.
- Settings lists active, non-expired tokens with name, prefix, scopes, last use
  and expiry.
- `last_used_at` and `last_used_ip` are updated at most once per minute.

## Rate limits

Token requests are limited per token and per IP in addition to the public IP
limits:

| Operation | Limit |
| --- | --- |
| Token reads | 120 requests / minute per token |
| Token writes (`create`, `update`, `submit`) | 30 requests / minute per token |
| Token destructive requests (`DELETE`) | 10 requests / minute per token |
| Token renewal | 10 requests / minute per token |
| Token requests per IP (shared) | 600 requests / minute |

Exceeding a limit returns `429 RateLimitExceeded` with `Retry-After` and
`X-RateLimit-*` headers.

## What tokens cannot do

- Read or return a game `client_secret`.
- Delete the account or change profile/admin settings.
- Create arbitrary tokens (only Settings can create tokens; renewal only rotates
  the token used for the request).
- Call `/api/internal/*`.
