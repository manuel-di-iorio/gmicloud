# GMI Cloud SDK Protocol

Version: **1.0.0**

This document is the contract every official GMI Cloud SDK implements (GameMaker,
Godot, Unity, Unreal Engine, Python, JavaScript, Node.js, Go, Rust, C#, C++ and Java). It describes the HTTP calls,
the exact signing rules and the shared behaviour (login, offline queue). If an SDK
and this document disagree, the document and the conformance fixtures win.

## 1. Environments

| Environment | API base URL |
| --- | --- |
| `production` | `https://gmicloud.altervista.org/api/v1` |
| `localhost` | `http://localhost:8080/api/v1` |

Player authentication endpoints live outside `/api/v1`:

| Environment | Auth base URL |
| --- | --- |
| `production` | `https://gmicloud.altervista.org/player-auth` |
| `localhost` | `http://localhost:8080/player-auth` |

Score and list calls accept an optional `env` field. Send `env=test` while
developing so test scores can be filtered server-side; omit it (or send
`production`) for real scores. The login flow does not use `env`.

## 2. Credentials

Every game has a numeric **game id** and a **client secret**, both available in the
game settings of the dashboard. The secret is embedded in the game client because
scores are submitted directly from the client; it is an integrity check against
casual tampering, not a secret that can be hidden from a determined player. Games
that need trusted scores must enable player authentication and validate the
player token server-side.

## 3. Encoding rules

These rules are the most common source of `InvalidHashError` and broken player
names. Follow them exactly.

1. **Player name** is UTF-8, trimmed, at most 64 characters. Encode it with
   standard Base64 (`+`, `/`, `=` padding allowed) before signing and sending.
2. **Signing** always uses the *raw* Base64 string. Never sign a percent-encoded
   value.
3. **Form bodies and query strings** must URL-encode the Base64 value, because
   `+` means space in `application/x-www-form-urlencoded` and in query strings.
   `fn5+` becomes `fn5%2B`, `UGxheWVyIE9uZQ==` becomes `UGxheWVyIE9uZQ%3D%3D`.
   Most HTTP clients have a form/query encoder that does this (Godot
   `String.uri_encode`, Unity `UnityWebRequest.EscapeURL`, Unreal
   `FGenericPlatformHttp::UrlEncode`, GameMaker `url_encode`).
4. **JSON bodies** (`/sync.php`) carry the *raw* Base64 string as a JSON string.
   JSON has no form decoding, so `/sync.php` payloads must **not** be
   percent-encoded.
5. Hashes are lowercase hexadecimal SHA-1 (`sha1(utf8_bytes)`).

## 4. Submit a score

`POST /scores/add.php` with `application/x-www-form-urlencoded`.

### Fields

| Field | Type | Required | Notes |
| --- | --- | --- | --- |
| `game` | int | yes | Game id |
| `leaderboardId` | int | no | Preferred field name; defaults to the game's first leaderboard |
| `leaderboard_id` | int | no | Legacy alias, still accepted for backwards compatibility |
| `tags` | string | no | Omit entirely when empty |
| `score` | number | yes | Sent as-is in the signed string |
| `player` | string | conditional | URL-encoded Base64 name; ignored when `token` is valid |
| `hash` | string | yes | See below |
| `insertMode` | string | no | `higher` (default) or `lower` |
| `data` | string | no | Free-form metadata, not signed. Replaced on every submission, even when the score is not updated (equal or worse for the selected `insertMode`). |
| `env` | string | no | `test` or `production` |
| `token` | string | no | Player token, URL-encoded |

### Signed string

Build the string in this exact order, then append the secret and hash it:

```
game=<game>[&leaderboardId=<leaderboardId>][&tags=<tags>]&score=<score>&player=<base64 player>
```

- Include `leaderboardId` only if the request includes it.
- For backwards compatibility, `leaderboard_id` is still accepted as a legacy
  alias of `leaderboardId`. When using the legacy field, sign it with the same
  name (`&leaderboard_id=<id>`) that is sent in the request.
- Include `tags` only if the request includes a non-empty `tags`.
- `player` here is the **raw** Base64 string.

`hash = sha1(signed_string + client_secret)`

### Request body

Append `&hash=<hash>` to the signed string, but send the Base64 player value
URL-encoded. Example (player `~~~`, Base64 `fn5+`, secret `test-secret`):

```
game=1&leaderboardId=42&tags=weekly&score=1337&player=fn5%2B&hash=0c73e66dfa10b0c47b7f1f7d3be75cb6574eabe3
```

The signed string for that request is
`game=1&leaderboardId=42&tags=weekly&score=1337&player=fn5+`.

### Response

```json
{ "status": 200, "score": 1337, "scoreAction": "inserted", "position": 3 }
```

`scoreAction` is `inserted`, `updated` or `nothing`.

## 5. Read a leaderboard

`GET /scores/list.php` with query parameters. Public leaderboards work without a
hash; private leaderboards require the hash and usually a token.

| Field | Type | Required | Notes |
| --- | --- | --- | --- |
| `game` | int | yes | Game id |
| `leaderboardId` | int | yes | Preferred field name: leaderboard id |
| `leaderboard_id` | int | no | Legacy alias, still accepted for backwards compatibility |
| `hash` | string | private only | See below |
| `token` | string | private only | URL-encoded player token |
| `tags` | string | no | Filter by tag |
| `page` | int | no | 0-based page |
| `limit` | int | no | Page size |
| `order` | string | no | `asc` or `desc` |
| `player` | int or string | no | Player id or Base64 name |
| `startTime` / `endTime` | string | no | Date range |
| `includePlayer` | string | no | Base64 name to include in `playerScore` |
| `env` | string | no | `test` or `production` |

Private hash: `sha1("game=<game>&leaderboardId=<leaderboardId>" + client_secret)`.
For backwards compatibility, the legacy field signs as
`sha1("game=<game>&leaderboard_id=<leaderboard_id>" + client_secret)`.
The token is not signed.

Example: `game=1&leaderboardId=42` → `7cff7f133aa4f3f077b4297a1302904c23590992`.

### Response

```json
{
  "status": 200,
  "scores": [{ "player_id": 130, "username": "Freank", "score": 2000, "created_at": "2020-05-03 08:58:12" }],
  "limit": 10,
  "page": 0,
  "count": 13,
  "pages": 2,
  "playerScore": { "player_id": 75, "username": "Rolando", "score": 1000, "position": 1 }
}
```

`playerScore` is only present when a player filter or a token is supplied.

## 6. Player login

The SDK opens the system browser; the game keeps polling until the player finishes
the Discord login. No Discord credentials ever pass through the game.

1. `POST /player-auth/login-start.php` (empty body) →
   `{ "status": 200, "session_token": "<64 hex chars>" }`
2. Open `GET /player-auth/discord/login.php?session=<session_token>` in the
   browser.
3. Poll `GET /player-auth/check-session.php?session=<session_token>` every 3
   seconds, at most 60 times (3 minutes):
   - pending: `{ "status": 200, "logged": false }`
   - done: `{ "status": 200, "logged": true, "token": "...", "username": "...", "user_id": 42 }`
4. Store `token`, `username` and `user_id`; set the player as logged in.
5. On the next launch, restore the saved token and validate it with
   `GET /player-auth/check-token.php?token=<token>&game=<game>`:
   - valid: `{ "status": 200, "valid": true, "approved": true, "is_banned": false, "token": "...", "username": "...", "user_id": 42 }`
   - invalid: `{ "status": 200, "valid": false }`
   - when `is_banned` is `true`, treat the player as logged out and stop sending
     authenticated scores.
6. Logout: `POST /api/v1/player-logout.php?token=<token>` and delete the local
   token, whatever the HTTP result.

The token is an opaque encrypted string: do not parse it, do not log it, and never
send it to a third party. The `token` always travels URL-encoded in forms and query
strings.

### Token storage per engine

| Engine | Storage |
| --- | --- |
| GameMaker | `ds_map_secure_save` (`gmi_player.dat`) |
| Godot | `FileAccess.open_encrypted_with_pass` (`user://gmi_player.dat`, per-install key in `user://gmi_cloud.key`) |
| Unity | AES-256-CBC + HMAC-SHA256 JSON file (`gmi_player.dat` in `Application.persistentDataPath`); key derived from the device, not a keystore |
| Unreal | `USaveGame` slot `GMICloud_<gameId>`; plain save file, not encrypted |
| Python | Plain JSON via `save_token(path)` / `load_token(path)` (opt-in) |
| JavaScript | Browser `localStorage` / `sessionStorage` JSON by default (`gmi_cloud_player`); opt-out memory |
| Node.js | Plain JSON via `tokenPath` (opt-in) |
| Go | Plain JSON via `TokenPath` (opt-in) |
| Rust | Plain JSON via `with_token_path()` (opt-in) |
| C# | Plain JSON via `SaveToken(path)` / `LoadToken(path)` (opt-in) |
| C++ | Plain JSON via `setTokenPath()` (opt-in) |
| Java | Plain JSON via `saveToken(path)` / `loadToken(path)` (opt-in) |

Encrypted local storage protects against casual file reading only; a determined
player with access to the device can always recover a client-side token.

## 7. Offline sync

When a score submission fails because of a network error or a 5xx response, an
SDK can store the signed payload locally and retry in batches. GameMaker and
Godot persist the queue automatically; the other SDKs keep it in memory and
expose `sync()` / `flushQueue()` so the game decides when to flush.

`POST /sync.php` with a JSON body (`application/json`; browser clients may
send it as `text/plain` to keep the request CORS-simple):

```json
{
  "operations": [
    {
      "op_id": "op_2024_0001",
      "type": "score.submit",
      "payload": {
        "game": 1,
        "leaderboardId": 42,
        "score": 1337,
        "player": "fn5+",
        "hash": "67bbb523c5df55820aa40505add40fbd9eba8a98"
      }
    }
  ]
}
```

Rules:

- `score.submit` is the only operation type supported today.
- Maximum 20 operations per request. SDKs flush every 15 seconds while the queue
  is not empty and immediately after a successful submission.
- `op_id` must be unique per operation (UUID v4 or a random hex string). The server
  deduplicates applied operations and answers `duplicate` with the cached result.
- `payload.player` is the raw Base64 name (no percent-encoding).
- `payload.hash` is the same hash as the direct form submission, computed over the
  same signed string (using `leaderboardId`, or the legacy `leaderboard_id` alias
  if that is the field present in the payload). `tags`, `insertMode`, `data` and
  `token` may be added to the payload and are handled like their form counterparts.
- A `failed` result for `ValidationError`/`InvalidHashError` is permanent: drop the
  operation instead of retrying it forever. Network errors and 429/5xx are
  retryable.

### Response

```json
{
  "status": 200,
  "results": [
    { "op_id": "op_2024_0001", "status": "applied", "score": 1337, "scoreAction": "updated", "position": 2 }
  ]
}
```

`status` per operation is `applied`, `duplicate` or `failed`.

## 8. Errors

Errors are JSON: `{ "status": 400, "message": "...", "code": "..." }`.

| HTTP | `code` | Meaning | Retry |
| --- | --- | --- | --- |
| 400 | `ValidationError` | Missing/invalid parameter | no |
| 401 | `InvalidHashError` | Hash mismatch (usually player not URL-encoded) | no |
| 401 | `AuthenticationRequired` | Game requires a player token | after login |
| 403 | `AuthorizationError` | Player banned for this game | no |
| 404 | `NotFoundError` | Unknown game or leaderboard | no |
| 405 | `MethodNotAllowed` | Wrong HTTP verb | no |
| 429 | `RateLimitExceeded` | Too many requests | yes, with backoff |
| 503 | `MaintenanceMode` | Platform maintenance | yes, with backoff |

Rate limits: score submission 10 requests/60 s, leaderboard list 60/60 s, sync
30/60 s. Counted per IP.

## 9. Conformance

`sdk/spec/fixtures/*.json` contains frozen payloads, signed strings and hashes for
each flow. `npm run test:sdk` (`scripts/sdk-conformance.mjs`) rebuilds every
signature from the fixture parameters and fails if a fixture is internally
inconsistent.

SDK authors should port those checks to their own test suite: given the fixture
parameters and the documented rules, the SDK must produce the same signed string,
hash and request body. A fixture has a `kind` field:

| `kind` | What to verify |
| --- | --- |
| `score.submit` | canonical string, hash, form body |
| `score.list` | canonical string, hash, query string |
| `sync.batch` | operation count, unique ids, payload hashes, raw Base64 player |
| `login.flow` | login response shapes, session token format, polling limits |
| `error` | error payload shape |

## 10. Versioning

The protocol and every SDK share a `MAJOR.MINOR.PATCH` version. A breaking change
to signing, endpoints or response parsing bumps `MAJOR` and requires a new fixture
set. Additive fields bump `MINOR`. Documentation and internal fixes bump `PATCH`.
