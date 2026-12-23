# Agent quickstart

This guide shows the shortest path from an API token to the data of an account.
The canonical contract is `/openapi.json`; interactive docs are at `/docs/api`.

## 1. Create a token

1. Sign in and open `/settings`.
2. In **API tokens** choose **Create token**.
3. Give it a name, select scopes (read scopes are enough for reporting agents),
   choose an expiry (30 or 90 days) and create it.
4. Copy the token immediately: it is shown once and never again. It starts with
   `gmi_`.

Store it in a secret manager or environment variable:

```bash
export GMI_HOST="https://gmicloud.altervista.org"
export GMI_TOKEN="gmi_your_token_here"
```

## 2. Read your games

```bash
curl "$GMI_HOST/api/v1/games" -H "Authorization: Bearer $GMI_TOKEN"
```

Python 3 (standard library only):

```python
import json, os, urllib.request

HOST = os.environ["GMI_HOST"].rstrip("/")
TOKEN = os.environ["GMI_TOKEN"]

def gmi(method, path, body=None):
    data = json.dumps(body).encode() if body is not None else None
    req = urllib.request.Request(
        f"{HOST}{path}",
        data=data,
        method=method,
        headers={
            "Authorization": f"Bearer {TOKEN}",
            "Content-Type": "application/json",
            "Accept": "application/json",
        },
    )
    with urllib.request.urlopen(req, timeout=20) as resp:
        return json.load(resp)

games = gmi("GET", "/api/v1/games")
print(games["games"])
```

JavaScript (Node 18+ or browser `fetch`):

```javascript
const HOST = process.env.GMI_HOST.replace(/\/$/, "");
const TOKEN = process.env.GMI_TOKEN; // never log this value

async function gmi(method, path, body) {
  const res = await fetch(`${HOST}${path}`, {
    method,
    headers: {
      Authorization: `Bearer ${TOKEN}`,
      "Content-Type": "application/json",
      Accept: "application/json",
    },
    body: body === undefined ? undefined : JSON.stringify(body),
  });
  const data = await res.json();
  if (!res.ok) throw new Error(`${res.status} ${data.code}: ${data.message}`);
  return data;
}

const { games } = await gmi("GET", "/api/v1/games");
console.log(games.map((g) => `${g.game_id} ${g.name}`));
```

## 3. Inspect leaderboards and analytics

```bash
curl "$GMI_HOST/api/v1/games/12/leaderboards" -H "Authorization: Bearer $GMI_TOKEN"
curl "$GMI_HOST/api/v1/games/12/analytics" -H "Authorization: Bearer $GMI_TOKEN"
```

`GET /api/v1/games/{game}/analytics` returns totals by environment, unique
players, leaderboard counts, bans, the last score timestamp, a 30-day series
and per-leaderboard counts.

## 4. Read scores (including private or player-auth games)

With a token that has `scores:read` and access to the game (owner or team
member), the regular score list works even if the game requires player auth or
the leaderboard is private:

```bash
curl -G "$GMI_HOST/api/v1/scores" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  --data-urlencode "game=12" \
  --data-urlencode "leaderboard_id=42" \
  --data-urlencode "limit=25"
```

Without the header the endpoint keeps the public behaviour: player auth games
need a player token and private leaderboards need a game hash.

## 5. Write operations (optional)

Write endpoints need the matching write scope. They work for the game owner or
a team admin.

```bash
# Create a leaderboard (leaderboards:write)
curl -X POST "$GMI_HOST/api/v1/games/12/leaderboards" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"name":"Weekly","description":"Weekly best","is_private":false}'

# Submit or update a score for a player (scores:write, plain player name)
curl -X POST "$GMI_HOST/api/v1/games/12/scores" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"player":"Player One","score":1337,"leaderboard_id":42,"env":"test"}'

# Delete a score (scores:write, explicit confirmation)
curl -X DELETE "$GMI_HOST/api/v1/games/12/scores/9001" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"confirm":"DELETE"}'
```

Destructive actions require an explicit `confirm` value (game name, leaderboard
name or `DELETE`) and are written to the audit log. Tokens never return a game
`client_secret`; read it in the dashboard when you need to configure the game
client.

## 6. Manage teams (optional)

Team reads need `teams:read`; writes need `teams:write` and a team admin role.
Team members can read their teams; only team admins can rename or delete a team
and add or remove members.

```bash
# List your teams (teams:read)
curl "$GMI_HOST/api/v1/teams" -H "Authorization: Bearer $GMI_TOKEN"

# Create a team (teams:write)
curl -X POST "$GMI_HOST/api/v1/teams" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"name":"Esports"}'

# Add a member by Discord ID (teams:write)
curl -X POST "$GMI_HOST/api/v1/teams/7/members" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"discord_id":"123456789012345678","role":"member"}'

# Delete a team (teams:write, confirm = current team name)
curl -X DELETE "$GMI_HOST/api/v1/teams/7" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"confirm":"Esports"}'
```

## 7. Renew before expiry

Tokens last at most 90 days. Renew from the automation with the current token:

```bash
curl -X POST "$GMI_HOST/api/v1/tokens/renew" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"expires_in_days":90,"revoke_previous":false}'
```

The response contains the new raw `token` once. Save it, switch `GMI_TOKEN` to
the new value, and let the old token expire (or send `revoke_previous: true`).
If a request returns `401 InvalidToken`, create a new token in `/settings`.

## 8. Error handling

- `401` / `403`: fix or rotate the token, or add the missing scope.
- `429`: wait `Retry-After` seconds, then retry with exponential backoff.
- `5xx` or `503`: retry with backoff; maintenance responses include
  `Retry-After`.
- `400`: do not retry unchanged; read `message` and `code`.

More details: [authentication.md](authentication.md), [tokens.md](tokens.md),
[errors.md](errors.md).
