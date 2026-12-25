# Storage

GMI Scores has two key-value storage services. Both accept any JSON value
(object, array, string, number, boolean or null) and store it as JSON text.

| Service | Scope | Who writes | Who reads |
| --- | --- | --- | --- |
| Game Storage | one game (global settings keys) | game owner, team admin (dashboard or Bearer token with `storage:write`) | game clients (public keys only), owner/team (`storage:read`, all keys) |
| Player Storage | one player in one game | the player (player token), owner/team (Bearer token with `storage:write` + `player_id`) | the player (player token), owner/team (`storage:read` + `player_id`) |

## Limits

| Limit | Value |
| --- | --- |
| Key length and characters | 1-64 characters: letters, digits, `.` `_` `:` `-` (case-sensitive) |
| Value size | 64 KB (JSON-encoded) |
| Game Storage keys per game | 200 |
| Player Storage keys per player, per game | 100 |

Writes are blocked while maintenance mode is active (`503 MaintenanceMode`).
Each update increments `version`, so clients can detect changes.

## Game Storage

Game Storage holds global settings for a game: season configuration, feature
flags, announcements, minimum client version, event data.

### Read keys

Without an API token the endpoint returns only **public** keys. Use `key` to
filter one key:

```bash
curl -G "https://gmicloud.altervista.org/api/v1/storage/game" \
  --data-urlencode "game=12"
```

Response:

```json
{
  "status": 200,
  "game_id": 12,
  "items": [
    { "key": "season", "value": { "id": 3, "active": true }, "is_public": true, "version": 2, "size": 30, "created_at": "2026-01-10 10:00:00", "updated_at": "2026-01-11 09:30:00" }
  ],
  "count": 1
}
```

With an API token that has `storage:read` and access to the game (owner or team
member), the response includes private keys too:

```bash
curl -G "https://gmicloud.altervista.org/api/v1/storage/game" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  --data-urlencode "game=12"
```

### Create or update a key

Requires a Bearer token with `storage:write` (owner or team admin). New keys are
public unless `is_public` is `false`. Updating a key keeps its visibility when
`is_public` is omitted.

```bash
curl -X PUT "https://gmicloud.altervista.org/api/v1/storage/game" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"game":12,"key":"season","value":{"id":3,"active":true},"is_public":true}'
```

Private key (visible only to your account and team):

```bash
curl -X PUT "https://gmicloud.altervista.org/api/v1/storage/game" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"game":12,"key":"internal_flags","value":{"beta":true},"is_public":false}'
```

In a form body (`application/x-www-form-urlencoded`) the `value` field is stored
as a string. Send JSON to store objects, arrays, numbers, booleans or null.

### Delete a key

Requires `storage:write` and `confirm` equal to the key name:

```bash
curl -X DELETE "https://gmicloud.altervista.org/api/v1/storage/game" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"game":12,"key":"season","confirm":"season"}'
```

## Player Storage

Player Storage holds data owned by one player in one game: save slots, player
settings, inventory, progress. Game clients authenticate with the **player
token** obtained from the `/player-auth/*` login flow. The `game` parameter
selects the game; the token identifies the player.

### Read own keys

```bash
curl -G "https://gmicloud.altervista.org/api/v1/storage/player" \
  --data-urlencode "game=12" \
  --data-urlencode "token=$PLAYER_TOKEN"
```

Optional `key` filter:

```bash
curl -G "https://gmicloud.altervista.org/api/v1/storage/player" \
  --data-urlencode "game=12" \
  --data-urlencode "key=settings" \
  --data-urlencode "token=$PLAYER_TOKEN"
```

Response:

```json
{
  "status": 200,
  "game_id": 12,
  "player_id": 45,
  "items": [
    { "key": "settings", "value": { "music": 0.5, "language": "it" }, "version": 1, "size": 36, "created_at": "2026-01-10 10:00:00", "updated_at": "2026-01-10 10:00:00" }
  ],
  "count": 1
}
```

### Save a key

Send the player token in the JSON body (or as a form/query value). `value` can
be any JSON value:

```bash
curl -X PUT "https://gmicloud.altervista.org/api/v1/storage/player" \
  -H "Content-Type: application/json" \
  -d '{"game":12,"token":"<player token>","key":"settings","value":{"music":0.5,"language":"it"}}'
```

Form body example (value stored as a string):

```bash
curl -X PUT "https://gmicloud.altervista.org/api/v1/storage/player" \
  --data-urlencode "game=12" \
  --data-urlencode "token=$PLAYER_TOKEN" \
  --data-urlencode "key=slot1" \
  --data-urlencode "value=level-3-checkpoint"
```

### Delete a key

Requires `confirm` equal to the key name:

```bash
curl -X DELETE "https://gmicloud.altervista.org/api/v1/storage/player" \
  -H "Content-Type: application/json" \
  -d '{"game":12,"token":"<player token>","key":"slot1","confirm":"slot1"}'
```

### Management access (owner or team)

With a Bearer API token you can inspect or edit any player of your game by
adding `player_id`. Reads need `storage:read` (owner or team member); writes
need `storage:write` (owner or team admin):

```bash
curl -G "https://gmicloud.altervista.org/api/v1/storage/player" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  --data-urlencode "game=12" \
  --data-urlencode "player_id=45"

curl -X PUT "https://gmicloud.altervista.org/api/v1/storage/player" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"game":12,"player_id":45,"key":"grant","value":{"coins":100}}'
```

## Storage usage

The Dashboard shows the total storage used by the account or the selected team.
The game Analytics tab shows the storage used by that game. The analytics
endpoint returns the same data:

```bash
curl "https://gmicloud.altervista.org/api/v1/games/12/analytics" \
  -H "Authorization: Bearer $GMI_TOKEN"
```

`storage_total_bytes` is the sum of `game_storage_bytes` and
`player_storage_bytes`. Sizes are JSON-encoded bytes.

## GameMaker SDK

The GameMaker package (`sdk/GameMaker/sdk.yymps`, project in `sdk/GameMaker/`)
includes the Storage module. Call `gmi_event_http()` in the Async HTTP event as
for the other SDK functions. Each function accepts `on_success(data)` and
`on_error(err)` callbacks; errors receive the parsed API error object.

| Function | Description |
| --- | --- |
| `gmi_game_storage_get(opts)` | Read public Game Storage keys. Optional `key`; pass `token` (API token with `storage:read`) to read private keys. |
| `gmi_game_storage_set(opts)` | Create or update a key. Requires `key`, `value`, `token` (API token with `storage:write`); optional `is_public`. |
| `gmi_game_storage_delete(opts)` | Delete a key. Requires `key` and `token`; `confirm` defaults to the key. |
| `gmi_player_storage_get(opts)` | Read the logged-in player keys. Optional `key`; uses the player token automatically (or pass `token`). |
| `gmi_player_storage_set(opts)` | Create or update a key. Requires `key` and `value`; uses the player token automatically (or pass `token`). |
| `gmi_player_storage_delete(opts)` | Delete a key. Requires `key`; `confirm` defaults to the key; uses the player token automatically (or pass `token`). |

```gml
// Public Game Storage read
gmi_game_storage_get({
  key: "season_config",
  on_success: function(data) { show_debug_message(string(data.items)); },
  on_error: function(err) { show_debug_message(string(err)); }
});

// Game Storage write (account API token with storage:write)
gmi_game_storage_set({
  key: "season_config",
  value: { enabled: true, season: 4 },
  is_public: true,
  token: "gmi_...",
  on_success: function(data) { show_debug_message(string(data.item)); }
});

// Player Storage write (logged-in player)
gmi_player_storage_set({
  key: "settings",
  value: { music: 0.5, lang: "it" }
});

// Player Storage read
gmi_player_storage_get({
  on_success: function(data) { show_debug_message(string(data.items)); }
});
```

The same examples are shown in `/documentation` (GameMaker SDK tab and API
List tab). Storage DELETE requests accept `game`, `key`, `confirm` and the
player `token` in the query string; the SDK uses that form.

## Errors and rules

| Case | Response |
| --- | --- |
| Missing or invalid key | `400 ValidationError` |
| Value larger than 64 KB | `400 ValidationError` |
| Key limit reached | `400 ValidationError` |
| Missing or invalid player token | `401 AuthenticationRequired` |
| Banned player (Player Storage) | `403 AuthorizationError` |
| Missing `storage:read` / `storage:write` scope | `403 InsufficientScope` |
| Game or key not found | `404 NotFoundError` |
| Delete without `confirm` equal to the key | `400 ValidationError` |

- Private Game Storage keys are never returned without a valid Bearer token
  with access to the game.
- Player tokens can only read and write the storage of their own player.
- Game Storage management writes and Player Storage management writes (Bearer
  mode) are recorded in `api_audit_log`; raw values are not logged.
- Rate limits: public Game Storage reads and player reads 120 requests / 60 s
  per IP; player writes 60 / 60 s; player deletes 30 / 60 s per IP; Bearer
  requests use the standard token limits (120 read, 30 write, 10 delete).
- In a form body the `value` field is a string. Send JSON to store typed values.
