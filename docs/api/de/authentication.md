# Authentifizierung

GMI Scores verwendet drei unabhängige Arten von Zugangsdaten. Sie ersetzen
einander nicht:

| Zugangsdaten | Verwendet von | Wohin sie gehören | Endpoints |
| --- | --- | --- | --- |
| Spiele-Secret + SHA-1-Hash | Spiel-Clients (SDKs) | Form-/Query-Felder (`hash`, `player`) | `POST /api/v1/scores`, `GET /api/v1/scores` (private Bestenlisten), `POST /api/v1/sync`, `/api/v1/auth/discord/callback` (OAuth) |
| Spieler-Token | Spieler über den Spiel-Client | Form-/Query-Feld `token` | Score-Übermittlung und -Abruf für Spiele mit Spieler-Authentifizierung, `/api/v1/players/logout`, `/player-auth/tokens/{token}` |
| Konto-API-Token (`Bearer gmi_...`) | Agenten, Skripte, Dashboards | Header `Authorization: Bearer gmi_...` | Endpoints für Spiele, Bestenlisten, Scores, Bans, Analytics und Token-Erneuerung |

Die OpenAPI-Spezifikation unter `/openapi.json` ist der Vertrag. Die
Sicherheitsschemata sind in `components.securitySchemes` deklariert
(`bearerAuth`, `gameHash`, `playerToken`).

## 1. Spiele-Secret und SHA-1-Hash

Jedes Spiel hat eine numerische `game_id` und ein `client_secret`, die der
Eigentümer im Dashboard sieht. Das Secret ist in Spiel-Clients eingebettet und
dient daher als Integritätsprüfung gegen versehentliche Manipulation, nicht als
serverseitiges Secret.

### Score-Übermittlung (`POST /api/v1/scores`)

1. Kodiere den Spielernamen als UTF-8, entferne Leerzeichen am Anfang und Ende
   und kodiere ihn dann in Standard-Base64 (`+`, `/`, Padding `=` erlaubt).
2. Baue die signierte Zeichenkette mit dem **rohen** Base64-Wert:
   `game=<game>[&leaderboardId=<id>][&tags=<tags>]&score=<score>&player=<base64 player>`
   Das bevorzugte Feld ist `leaderboardId`; das alte `leaderboard_id` wird weiterhin akzeptiert (signiere es mit demselben Namen wie in der Anfrage).
3. Berechne den Hash: `hash = sha1(signed_string + client_secret)` (Hex in
   Kleinbuchstaben).
4. Sende `application/x-www-form-urlencoded`. URL-kodiere den Base64-Wert des
   Spielers im Formular-Body (`fn5+` wird zu `fn5%2B`).

Beispiel mit Platzhaltern (Spieler `~~~`, Base64 `fn5+`):

```bash
curl -X POST "https://gmicloud.altervista.org/api/v1/scores" \
  -d "game=12&leaderboardId=42&score=1337&player=fn5%2B&hash=<sha1_of_signed_string_plus_secret>"
```

### Private Bestenlisten (`GET /api/v1/scores`)

Private Bestenlisten erfordern:

`hash = sha1("game=<game>&leaderboardId=<leaderboardId>" + client_secret)`

Sende es als Query-Parameter `hash`. `leaderboardId` ist das bevorzugte Query-Feld; das alte `leaderboard_id` wird weiterhin akzeptiert und muss als `leaderboard_id=<id>` signiert werden. Das Spieler-Token wird nicht signiert.

Verwende keine echten Secrets in Beispielen, Tickets oder Logs.

## 2. Spieler-Token

Spiele mit Spieler-Authentifizierung benötigen ein Spieler-Token. Der SDK-Ablauf
ist:

1. `POST /player-auth/sessions` liefert `session_token`.
2. Öffne `/player-auth/discord/login?session=<session_token>` im Browser.
3. Frage `GET /player-auth/sessions/{token}` alle 3 Sekunden ab (max. 60 Mal),
   bis `logged: true`. Die Antwort enthält das opake Spieler-`token`,
   `username` und `user_id`.
4. Speichere das Token und validiere es bei späteren Starts mit
   `GET /player-auth/tokens/{token}?game=<game>`.
5. Melde dich mit `POST /api/v1/players/logout?token=<token>` ab.

Das Spieler-Token ist eine opake verschlüsselte Zeichenkette. Analysiere es
niemals, protokolliere es nicht und sende es nicht an Dritte. Es ist kein
Konto-API-Token und kann keine Verwaltungs-Endpoints aufrufen.

## 3. Konto-API-Token (`Authorization: Bearer gmi_...`)

Erstelle ein Token unter Einstellungen > API-Tokens. Das vollständige Token
(`gmi_` + 32 zufällige Bytes in base64url) wird einmal angezeigt. Nur sein
SHA-256-Hash wird gespeichert.

```bash
curl "https://gmicloud.altervista.org/api/v1/games" \
  -H "Authorization: Bearer gmi_your_token_here"
```

Regeln:

- Sende das Token nur im Header `Authorization`. Setze es niemals in eine URL,
  Query-Zeichenkette, Log-Zeile oder Fehlermeldung.
- Ein fehlendes, fehlerhaftes, widerrufenes oder abgelaufenes Token liefert `401`
  (`AuthenticationRequired` oder `InvalidToken`).
- Ein gültiges Token ohne den erforderlichen Scope liefert `403`
  (`InsufficientScope`).
- Der Token-Eigentümer muss ein freigegebener Benutzer sein. Schreibvorgänge auf
  Spiele erfordern den Eigentümer oder einen Team-Admin; Lesezugriffe auf Spiele
  erlauben auch Teammitglieder.
- Tokens laufen nach höchstens 90 Tagen ab. Erneuere sie vor dem Ablauf mit
  `POST /api/v1/tokens/renew`.
- Nur-Lese-Tokens geben niemals `client_secret` zurück. Auch das Erstellen eines
  Spiels mit einem Token gibt das neue Spiele-Secret nicht zurück: Lies es im
  Dashboard.
- Tokens können das Konto nicht löschen, keine anderen Benutzer verwalten, keine
  Admin-Einstellungen ändern und keine beliebigen Tokens erstellen.

Siehe [tokens.md](tokens.md) für Scopes, Erneuerung und Widerruf.

## Legacy-Kompatibilität

Die `.php`-Pfade, die bestehende SDKs verwenden (`/api/v1/add.php`,
`/api/v1/list.php`, `/api/v1/sync.php`, `/api/v1/scores/add.php`,
`/api/v1/scores/list.php`, `/player-auth/*.php`), bleiben verfügbar und
unverändert. `/api/internal/*` ist nur für Server-zu-Server-Nutzung.
