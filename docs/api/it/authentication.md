# Autenticazione

GMI Scores usa tre tipi di credenziali indipendenti. Non si sostituiscono tra
loro:

| Credenziale | Usata da | Dove va | Endpoint |
| --- | --- | --- | --- |
| Segreto del gioco + hash SHA-1 | Client di gioco (SDK) | Campi form/query (`hash`, `player`) | `POST /api/v1/scores`, `GET /api/v1/scores` (classifiche private), `POST /api/v1/sync`, `/api/v1/auth/discord/callback` (OAuth) |
| Player token | Giocatori, tramite il client di gioco | Campo form/query `token` | Invio e lettura dei punteggi per giochi con autenticazione giocatore, `/api/v1/players/logout`, `/player-auth/tokens/{token}` |
| API token dell'account (`Bearer gmi_...`) | Agenti, script, dashboard | Header `Authorization: Bearer gmi_...` | Endpoint per giochi, classifiche, punteggi, ban, analytics e rinnovo token |

La specifica OpenAPI su `/openapi.json` è il contratto. Gli schemi di sicurezza
sono dichiarati in `components.securitySchemes` (`bearerAuth`, `gameHash`,
`playerToken`).

## 1. Segreto del gioco e hash SHA-1

Ogni gioco ha un `game_id` numerico e un `client_secret`, visibile al
proprietario nella dashboard. Il segreto è incorporato nei client di gioco,
quindi è un controllo di integrità contro modifiche casuali, non un segreto
lato server.

### Invio di un punteggio (`POST /api/v1/scores`)

1. Codifica il nome del giocatore in UTF-8, rimuovi gli spazi iniziali e finali,
   poi codificalo in Base64 standard (`+`, `/`, padding `=` consentito).
2. Costruisci la stringa firmata con il valore Base64 **grezzo**:
   `game=<game>[&leaderboardId=<id>][&tags=<tags>]&score=<score>&player=<base64 player>`
   Il campo preferito è `leaderboardId`; il vecchio `leaderboard_id` è ancora accettato (firmalo con lo stesso nome inviato nella richiesta).
3. Calcola l'hash: `hash = sha1(signed_string + client_secret)` (hex minuscolo).
4. Invia `application/x-www-form-urlencoded`. Codifica in URL il valore Base64
   del giocatore nel corpo del form (`fn5+` diventa `fn5%2B`).

Esempio con segnaposto (giocatore `~~~`, Base64 `fn5+`):

```bash
curl -X POST "https://gmicloud.altervista.org/api/v1/scores" \
  -d "game=12&leaderboardId=42&score=1337&player=fn5%2B&hash=<sha1_of_signed_string_plus_secret>"
```

### Classifiche private (`GET /api/v1/scores`)

Le classifiche private richiedono:

`hash = sha1("game=<game>&leaderboardId=<leaderboardId>" + client_secret)`

Invialo come parametro query `hash`. `leaderboardId` è il campo query preferito; il vecchio `leaderboard_id` è ancora accettato e va firmato come `leaderboard_id=<id>`. Il player token non viene firmato.

Non usare segreti reali in esempi, ticket o log.

## 2. Player token

I giochi con autenticazione giocatore richiedono un player token. Il flusso
dell'SDK è:

1. `POST /player-auth/sessions` restituisce `session_token`.
2. Apri `/player-auth/discord/login?session=<session_token>` nel browser.
3. Esegui il polling di `GET /player-auth/sessions/{token}` ogni 3 secondi (max
   60 volte) finché `logged: true`. La risposta contiene il `token` opaco del
   giocatore, `username` e `user_id`.
4. Salva il token e convalidalo agli avvii successivi con
   `GET /player-auth/tokens/{token}?game=<game>`.
5. Esegui il logout con `POST /api/v1/players/logout?token=<token>`.

Il player token è una stringa cifrata opaca. Non analizzarlo, non registrarlo nei
log e non inviarlo a terze parti. Non è un API token dell'account e non può
chiamare gli endpoint di gestione.

## 3. API token dell'account (`Authorization: Bearer gmi_...`)

Crea un token in Impostazioni > API token. Il token completo (`gmi_` + 32 byte
casuali in base64url) viene mostrato una sola volta. Viene salvato solo il suo
hash SHA-256.

```bash
curl "https://gmicloud.altervista.org/api/v1/games" \
  -H "Authorization: Bearer gmi_your_token_here"
```

Regole:

- Invia il token solo nell'header `Authorization`. Non metterlo mai in un URL,
  in una query string, in una riga di log o in una segnalazione di errore.
- Un token mancante, malformato, revocato o scaduto restituisce `401`
  (`AuthenticationRequired` o `InvalidToken`).
- Un token valido senza lo scope richiesto restituisce `403`
  (`InsufficientScope`).
- Il proprietario del token deve essere un utente approvato. Le scritture sui
  giochi richiedono il proprietario o un admin del team; le letture dei giochi
  permettono anche i membri del team.
- I token scadono dopo al massimo 90 giorni. Rinnovali con
  `POST /api/v1/tokens/renew` prima della scadenza.
- I token di sola lettura non restituiscono mai `client_secret`. Anche creare un
  gioco con un token non restituisce il nuovo segreto del gioco: leggilo nella
  dashboard.
- I token non possono eliminare l'account, gestire altri utenti, cambiare le
  impostazioni di amministrazione o creare token arbitrari.

Vedi [tokens.md](tokens.md) per scope, rinnovo e revoca.

## Compatibilità legacy

I percorsi `.php` usati dagli SDK esistenti (`/api/v1/add.php`, `/api/v1/list.php`,
`/api/v1/sync.php`, `/api/v1/scores/add.php`, `/api/v1/scores/list.php`,
`/player-auth/*.php`) restano disponibili e invariati. `/api/internal/*` è solo
per l'uso server-to-server.
