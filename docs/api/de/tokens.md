# Konto-API-Tokens

Konto-API-Tokens ermöglichen Agenten und Automatisierungen, die Spiele eines
Kontos mit ausdrücklichen Scopes zu lesen und zu verwalten. Sie sind zusätzliche
Zugangsdaten: Sie ersetzen weder das `client_secret` eines Spiels noch
Spieler-Tokens.

## Format und Speicherung

- Rohes Format: `gmi_` + 32 zufällige Bytes, kodiert als base64url (ohne
  Padding).
- Serverseitig nur als SHA-256-Hex gespeichert (`token_hash`).
- `token_prefix` (zum Beispiel `gmi_ab12`) wird in den Einstellungen angezeigt,
  um ein Token zu identifizieren, ohne es zu verraten.
- Das rohe Token wird einmal bei der Erstellung und einmal bei der Erneuerung
  angezeigt. Es bleibt für ein einziges Rendern im Session-Flash und wird nie im
  Browser gespeichert.

## Scopes

| Scope | Zugriff |
| --- | --- |
| `games:read` | `GET /api/v1/games`, `GET /api/v1/games/{game}` |
| `scores:read` | `GET /api/v1/scores`, `GET /api/v1/games/{game}/scores` (auch Spiele mit Spieler-Authentifizierung und private Bestenlisten für Eigentümer/Teammitglieder) |
| `leaderboards:read` | `GET /api/v1/games/{game}/leaderboards`, `GET /api/v1/games/{game}/leaderboards/{leaderboard}` |
| `analytics:read` | `GET /api/v1/games/{game}/analytics` |
| `players:read` | `GET /api/v1/games/{game}/bans` |
| `teams:read` | `GET /api/v1/teams`, `GET /api/v1/teams/{team}`, `GET /api/v1/teams/{team}/members` |
| `storage:read` | `GET /api/v1/storage/game` (alle Schlüssel, auch private), `GET /api/v1/storage/player` (mit `player_id`) |
| `games:write` | `POST /api/v1/games`, `PATCH /api/v1/games/{game}`, `DELETE /api/v1/games/{game}` |
| `leaderboards:write` | `POST`, `PATCH`, `DELETE` unter `/api/v1/games/{game}/leaderboards` |
| `scores:write` | `POST /api/v1/scores` (Verwaltungsmodus), `PATCH`/`DELETE /api/v1/games/{game}/scores/{score}` |
| `players:write` | `POST /api/v1/games/{game}/bans`, `DELETE /api/v1/games/{game}/bans/{ban}` |
| `teams:write` | `POST /api/v1/teams`, `PATCH`/`DELETE /api/v1/teams/{team}`, `POST /api/v1/teams/{team}/members`, `DELETE /api/v1/teams/{team}/members/{user}` |
| `storage:write` | `PUT`/`DELETE /api/v1/storage/game`, `PUT`/`DELETE /api/v1/storage/player` (mit `player_id`; Spielclients schreiben ihren eigenen Player Storage mit dem Player-Token) |

Team-Endpunkte stehen Teammitgliedern offen (`teams:read`); nur Team-Admins
können ein Team oder seine Mitglieder ändern (`teams:write`).

Schreib-Scopes sind mächtig. Vergib nur, was ein Agent braucht. Destruktive
Anfragen benötigen ein ausdrückliches Bestätigungsfeld im JSON-Body:

- Spiel löschen: `confirm` = aktueller Spielname;
- Bestenliste löschen: `confirm` = aktueller Name der Bestenliste;
- Score löschen oder Ban entfernen: `confirm` = `DELETE`;
- Team löschen: `confirm` = aktueller Teamname;
- Teammitglied entfernen: `confirm` = `DELETE`.

Alle erfolgreichen Schreibvorgänge mit Token werden an `api_audit_log` angehängt
(Benutzer, Token-ID, Aktion, Ressource, Zeitstempel, IP).

## Ablauf und Erneuerung

Tokens laufen nach 1 bis 90 Tagen ab (Standard und Maximum: 90). Der Dialog in
den Einstellungen bietet 30 oder 90 Tage.

Eine Automatisierung kann ihr Token vor dem Ablauf erneuern:

```bash
curl -X POST "https://gmicloud.altervista.org/api/v1/tokens/renew" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"expires_in_days":90,"revoke_previous":false}'
```

Die Antwort enthält ein neues rohes `token` (einmal angezeigt), denselben Namen
und dieselben Scopes sowie einen neuen Ablaufzeitpunkt. Standardmäßig bleibt das
alte Token bis zu seinem ursprünglichen Ablauf gültig, damit der Client ohne
Ausfall wechseln kann. Sende `"revoke_previous": true`, um das alte Token sofort
zu widerrufen.

Empfohlene Rotationsschleife:

1. Speichere das neue Token vor der nächsten Anfrage im Secret Manager.
2. Ersetze `$GMI_TOKEN` durch den neuen Wert.
3. Widerrufe optional das alte Token oder lass es ablaufen.

## Widerruf und Sichtbarkeit

- Widerrufe ein Token unter Einstellungen > API-Tokens. Der Widerruf wirkt sofort.
- Das Löschen des Kontos löscht alle zugehörigen Tokens mit.
- Die Einstellungen listen aktive, nicht abgelaufene Tokens mit Name, Präfix,
  Scopes, letzter Verwendung und Ablauf.
- `last_used_at` und `last_used_ip` werden höchstens einmal pro Minute
  aktualisiert.

## Rate-Limits

Token-Anfragen sind pro Token und pro IP begrenzt, zusätzlich zu den
öffentlichen IP-Limits:

| Vorgang | Limit |
| --- | --- |
| Lesezugriffe mit Token | 120 Anfragen / Minute pro Token |
| Schreibzugriffe mit Token (`create`, `update`, `submit`) | 30 Anfragen / Minute pro Token |
| Destruktive Anfragen mit Token (`DELETE`) | 10 Anfragen / Minute pro Token |
| Token-Erneuerung | 10 Anfragen / Minute pro Token |
| Token-Anfragen pro IP (geteilt) | 600 Anfragen / Minute |

Das Überschreiten eines Limits liefert `429 RateLimitExceeded` mit `Retry-After`
und `X-RateLimit-*`-Headern.

## Was Tokens nicht können

- Das `client_secret` eines Spiels lesen oder zurückgeben.
- Das Konto löschen oder Profil-/Admin-Einstellungen ändern.
- Beliebige Tokens erstellen (nur die Einstellungen können Tokens erstellen; die
  Erneuerung rotiert nur das für die Anfrage verwendete Token).
- `/api/internal/*` aufrufen.
