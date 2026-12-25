# Errors, rate limits and environments

## Error envelope

All API errors use the same JSON shape:

```json
{ "message": "Insufficient scope: games:write is required", "code": "InsufficientScope", "status": 403 }
```

| HTTP | Code | Meaning |
| --- | --- | --- |
| 400 | `ValidationError` | Missing or invalid parameter, or missing destructive confirmation |
| 401 | `InvalidHashError` | Game hash mismatch (check Base64 and URL encoding) |
| 401 | `AuthenticationRequired` | Player login or Bearer token header required |
| 401 | `InvalidToken` | Malformed, unknown, revoked or expired API token |
| 403 | `InsufficientScope` | Bearer token lacks the required scope |
| 403 | `AuthorizationError` | Player banned or private leaderboard access denied |
| 404 | `NotFoundError` | Game, leaderboard, score, ban or session not found |
| 405 | `MethodNotAllowed` | Wrong HTTP method (see `Allow`) |
| 429 | `RateLimitExceeded` | Too many requests; retry after `Retry-After` seconds |
| 500 | `InternalServerError` | Server error; safe to retry with backoff |
| 503 | `MaintenanceMode` | Platform maintenance; retry after `Retry-After` |

Authentication errors are not written to the API error log, and the
`Authorization` header is never logged.

## Rate limits

Limits use a sliding window stored in MySQL. Responses include
`X-RateLimit-Limit`, `X-RateLimit-Remaining` and `X-RateLimit-Reset`; rejected
requests also include `Retry-After`.

| Endpoint | Public limit (per IP) | Token limit |
| --- | --- | --- |
| `POST /api/v1/scores` (signed) | 10 / 60 s | 30 / 60 s per token |
| `GET /api/v1/scores` (public) | 60 / 60 s | 120 / 60 s per token |
| `POST /api/v1/sync` | 30 / 60 s | - |
| `GET /api/v1/storage/game` (public) | 120 / 60 s | 120 / 60 s per token |
| `GET /api/v1/storage/player` (player token) | 120 / 60 s | 120 / 60 s per token |
| Player Storage writes (player token) | 60 / 60 s | 30 / 60 s per token |
| Player Storage deletes (player token) | 30 / 60 s | 10 / 60 s per token |
| Management reads | - | 120 / 60 s per token |
| Management writes | - | 30 / 60 s per token |
| Destructive `DELETE` | - | 10 / 60 s per token |
| `POST /api/v1/tokens/renew` | - | 10 / 60 s per token |
| All token requests | - | 600 / 60 s per IP |

## Environments: test and production

- Use `env=test` while developing. Test scores are stored separately and can be
  requested with `env=test` or `env=all`.
- Omit `env` (or send `env=production`) for real scores. Public reads default to
  `production`.
- Analytics endpoints report both `scores_production` and `scores_test`.

## Encoding reminders

- Player names in signed requests are standard Base64 of the UTF-8 name.
- Sign the raw Base64 string, never the percent-encoded value.
- Form bodies and query strings must URL-encode the Base64 value (`+` becomes
  `%2B`, `=` becomes `%3D`).
- JSON bodies (`/api/v1/sync`, Bearer management requests) carry plain values
  without percent-encoding.
- Hashes are lowercase hexadecimal SHA-1.

## Destructive operations

`DELETE` endpoints with a Bearer token require an explicit confirmation in the
JSON body:

| Endpoint | `confirm` value |
| --- | --- |
| `DELETE /api/v1/games/{game}` | current game name |
| `DELETE /api/v1/games/{game}/leaderboards/{leaderboard}` | current leaderboard name |
| `DELETE /api/v1/games/{game}/scores/{score}` | `DELETE` |
| `DELETE /api/v1/games/{game}/bans/{ban}` | `DELETE` |
| `DELETE /api/v1/storage/game` | current key name |
| `DELETE /api/v1/storage/player` | current key name |

The only leaderboard of a game cannot be deleted (the SDK needs at least one).
Every completed write is recorded in `api_audit_log`.
