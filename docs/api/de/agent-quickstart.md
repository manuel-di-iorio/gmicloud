# Agent-Schnellstart

Dieser Leitfaden zeigt den kürzesten Weg von einem API-Token zu den Daten eines
Kontos. Der kanonische Vertrag ist `/openapi.json`; die interaktive
Dokumentation liegt unter `/docs/api`.

## 1. Token erstellen

1. Melde dich an und öffne `/settings`.
2. Wähle unter **API-Tokens** die Option **Token erstellen**.
3. Gib ihm einen Namen, wähle Scopes (für Reporting-Agenten reichen Lese-Scopes),
   wähle eine Ablaufzeit (30 oder 90 Tage) und erstelle es.
4. Kopiere das Token sofort: Es wird nur einmal angezeigt und nie wieder. Es
   beginnt mit `gmi_`.

Speichere es in einem Secret Manager oder in einer Umgebungsvariablen:

```bash
export GMI_HOST="https://gmicloud.altervista.org"
export GMI_TOKEN="gmi_your_token_here"
```

## 2. Deine Spiele lesen

```bash
curl "$GMI_HOST/api/v1/games" -H "Authorization: Bearer $GMI_TOKEN"
```

Python 3 (nur Standardbibliothek):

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

JavaScript (Node 18+ oder `fetch` im Browser):

```javascript
const HOST = process.env.GMI_HOST.replace(/\/$/, "");
const TOKEN = process.env.GMI_TOKEN; // diesen Wert niemals protokollieren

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

## 3. Bestenlisten und Analytics prüfen

```bash
curl "$GMI_HOST/api/v1/games/12/leaderboards" -H "Authorization: Bearer $GMI_TOKEN"
curl "$GMI_HOST/api/v1/games/12/analytics" -H "Authorization: Bearer $GMI_TOKEN"
```

`GET /api/v1/games/{game}/analytics` liefert Summen pro Umgebung, eindeutige
Spieler, Anzahl der Bestenlisten, Bans, den Zeitstempel des letzten Scores,
eine 30-Tage-Reihe und Zählungen pro Bestenliste.

## 4. Scores lesen (auch bei privaten Spielen oder Spieler-Authentifizierung)

Mit einem Token, das `scores:read` hat und Zugriff auf das Spiel hat
(Eigentümer oder Teammitglied), funktioniert die normale Score-Liste auch dann,
wenn das Spiel Spieler-Authentifizierung erfordert oder die Bestenliste privat
ist:

```bash
curl -G "$GMI_HOST/api/v1/scores" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  --data-urlencode "game=12" \
  --data-urlencode "leaderboard_id=42" \
  --data-urlencode "limit=25"
```

Ohne den Header behält der Endpoint das öffentliche Verhalten: Spiele mit
Spieler-Authentifizierung benötigen ein Spieler-Token und private Bestenlisten
benötigen einen Spiel-Hash.

## 5. Schreibvorgänge (optional)

Schreib-Endpoints benötigen den passenden Schreib-Scope. Sie funktionieren für
den Spieleigentümer oder einen Team-Admin.

```bash
# Bestenliste erstellen (leaderboards:write)
curl -X POST "$GMI_HOST/api/v1/games/12/leaderboards" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"name":"Weekly","description":"Weekly best","is_private":false}'

# Score für einen Spieler senden oder aktualisieren (scores:write, einfacher Spielername)
curl -X POST "$GMI_HOST/api/v1/games/12/scores" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"player":"Player One","score":1337,"leaderboard_id":42,"env":"test"}'

# Score löschen (scores:write, ausdrückliche Bestätigung)
curl -X DELETE "$GMI_HOST/api/v1/games/12/scores/9001" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"confirm":"DELETE"}'
```

Destruktive Aktionen benötigen einen ausdrücklichen `confirm`-Wert (Spielname,
Name der Bestenliste oder `DELETE`) und werden ins Audit-Log geschrieben. Tokens
geben niemals das `client_secret` eines Spiels zurück; lies es im Dashboard,
wenn du den Spiel-Client konfigurieren musst.

## 6. Teams verwalten (optional)

Lesen erfordert `teams:read`; Schreiben erfordert `teams:write` und die Rolle
Team-Admin. Teammitglieder können ihre Teams lesen; nur Team-Admins können ein
Team umbenennen oder löschen und Mitglieder hinzufügen oder entfernen.

```bash
# Teams auflisten (teams:read)
curl "$GMI_HOST/api/v1/teams" -H "Authorization: Bearer $GMI_TOKEN"

# Team erstellen (teams:write)
curl -X POST "$GMI_HOST/api/v1/teams" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"name":"Esports"}'

# Mitglied per Discord-ID hinzufügen (teams:write)
curl -X POST "$GMI_HOST/api/v1/teams/7/members" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"discord_id":"123456789012345678","role":"member"}'

# Team löschen (teams:write, confirm = aktueller Teamname)
curl -X DELETE "$GMI_HOST/api/v1/teams/7" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"confirm":"Esports"}'
```

## 7. Vor dem Ablauf erneuern

Tokens gelten höchstens 90 Tage. Erneuere sie aus der Automatisierung mit dem
aktuellen Token:

```bash
curl -X POST "$GMI_HOST/api/v1/tokens/renew" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"expires_in_days":90,"revoke_previous":false}'
```

Die Antwort enthält das neue `token` im Klartext einmalig. Speichere es, stelle
`GMI_TOKEN` auf den neuen Wert um und lass das alte Token ablaufen (oder sende
`revoke_previous: true`). Wenn eine Anfrage `401 InvalidToken` zurückgibt,
erstelle ein neues Token in `/settings`.

## 8. Fehlerbehandlung

- `401` / `403`: Korrigiere oder rotiere das Token, oder füge den fehlenden
  Scope hinzu.
- `429`: Warte `Retry-After` Sekunden und versuche es dann mit exponentiellem
  Backoff erneut.
- `5xx` oder `503`: Versuche es mit Backoff erneut; Wartungsantworten enthalten
  `Retry-After`.
- `400`: Versuche es nicht unverändert erneut; lies `message` und `code`.

Weitere Details: [authentication.md](authentication.md), [tokens.md](tokens.md),
[errors.md](errors.md).
