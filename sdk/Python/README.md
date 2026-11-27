# GMI Cloud SDK for Python

Python client for leaderboards, Discord player login and offline score sync.
It implements [`sdk/PROTOCOL.md`](../PROTOCOL.md) version 1.0.0 and has no
third-party dependencies.

- Python **3.9+**
- Standard library only (`urllib`, `hashlib`, `base64`)

## Install

Download `dist/gmi-cloud-python-1.0.0.zip`, extract it and install the local
package:

```bash
pip install ./gmi-cloud-python-1.0.0
```

For a quick test without installing, copy the `gmi_cloud` folder into your
project or add this directory to `PYTHONPATH`.

## Quick start

```python
from gmi_cloud import GmiCloud

cloud = GmiCloud(123, "YOUR_GAME_SECRET")
# GmiCloud(123, "YOUR_GAME_SECRET", "localhost") for local development

result = cloud.send_score(5000, leaderboard_id=30, player="Harry")
if result.ok:
    print(result.data["position"], result.data["scoreAction"])
else:
    print(result.error.code, result.error.message)
```

Read a leaderboard:

```python
result = cloud.get_scores(30, limit=10, page=0)
for row in result.data.get("scores", []):
    print(row["username"], row["score"])
```

The private-leaderboard hash is generated automatically.

## Player login

```python
session = cloud.login()  # opens the Discord page, polls for up to 3 minutes
if session.ok:
    print("Logged in as", cloud.username)
```

When a player is logged in, `send_score` uses the stored username and token and
ignores the `player` argument.

Restore a saved session on the next launch:

```python
cloud.load_token("gmi_player.json")
if cloud.logged_in:
    cloud.restore_session()
```

`save_token(path)` writes `{token, username, user_id}` as **plain JSON**. That is
convenience storage, not real security: use the OS keychain or your launcher's
secure storage in production. Never log the token.

Logout:

```python
cloud.logout()
```

## Offline queue

Submissions that fail with a network error, `429` or `5xx` are queued in memory.
Flush them with:

```python
cloud.sync()        # or cloud.flush_queue()
print(cloud.queued_operations)
```

At most 20 operations are sent per request. Permanent failures
(`ValidationError`, `InvalidHashError`, `AuthenticationRequired`,
`AuthorizationError`) are dropped instead of retried forever.

## API

| Method | Description |
| --- | --- |
| `GmiCloud(game_id, secret, environment="production")` | Create the client |
| `send_score(score, leaderboard_id=None, player="", tags="", insert_mode=None, ...)` | Submit a score |
| `get_scores(leaderboard_id, limit=None, page=None, ...)` | Read a leaderboard |
| `login()` | Browser login with polling |
| `restore_session()` | Validate the current token |
| `logout()` | Server logout and local cleanup |
| `save_token(path)` / `load_token(path)` | Plain JSON session storage |
| `sync()` / `flush_queue()` | Flush queued submissions |
| `queued_operations` | Number of pending operations |

Every call returns a `Response` with `ok`, `status`, `data` and `error`; errors
have `code`, `message`, `status` and `retryable`.

## Signing rules

The player name is Base64-encoded, the hash is computed on the **raw** Base64
string, and the form body sends that Base64 percent-encoded (`+` → `%2B`,
`=` → `%3D`). `send_score` handles this; for custom HTTP calls follow
[`sdk/PROTOCOL.md`](../PROTOCOL.md).

## Tests

From this directory:

```bash
python -m unittest discover -s tests -v
```

The tests rebuild the signatures from `sdk/spec/fixtures/` and do not need a
server. The package is also checked by `npm run test:sdk` at repository root.

## License

Same license as the GMI Cloud platform repository.
