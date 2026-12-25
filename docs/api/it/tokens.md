# API token dell'account

Gli API token dell'account permettono ad agenti e automazioni di leggere e
gestire i giochi di un account con scope espliciti. Sono credenziali aggiuntive:
non sostituiscono il `client_secret` del gioco né i player token.

## Formato e archiviazione

- Formato in chiaro: `gmi_` + 32 byte casuali codificati in base64url (senza
  padding).
- Salvato lato server solo come hash SHA-256 hex (`token_hash`).
- `token_prefix` (per esempio `gmi_ab12`) è mostrato in Impostazioni per
  identificare un token senza rivelarlo.
- Il token in chiaro è mostrato una volta alla creazione e una volta al rinnovo.
  Resta nel flash di sessione per una sola renderizzazione e non viene mai
  salvato nel browser.

## Scope

| Scope | Accesso |
| --- | --- |
| `games:read` | `GET /api/v1/games`, `GET /api/v1/games/{game}` |
| `scores:read` | `GET /api/v1/scores`, `GET /api/v1/games/{game}/scores` (anche giochi con autenticazione giocatore e classifiche private per proprietario/membri del team) |
| `leaderboards:read` | `GET /api/v1/games/{game}/leaderboards`, `GET /api/v1/games/{game}/leaderboards/{leaderboard}` |
| `analytics:read` | `GET /api/v1/games/{game}/analytics` |
| `players:read` | `GET /api/v1/games/{game}/bans` |
| `teams:read` | `GET /api/v1/teams`, `GET /api/v1/teams/{team}`, `GET /api/v1/teams/{team}/members` |
| `storage:read` | `GET /api/v1/storage/game` (tutte le chiavi, incluse le private), `GET /api/v1/storage/player` (con `player_id`) |
| `games:write` | `POST /api/v1/games`, `PATCH /api/v1/games/{game}`, `DELETE /api/v1/games/{game}` |
| `leaderboards:write` | `POST`, `PATCH`, `DELETE` sotto `/api/v1/games/{game}/leaderboards` |
| `scores:write` | `POST /api/v1/scores` (modalità gestione), `PATCH`/`DELETE /api/v1/games/{game}/scores/{score}` |
| `players:write` | `POST /api/v1/games/{game}/bans`, `DELETE /api/v1/games/{game}/bans/{ban}` |
| `teams:write` | `POST /api/v1/teams`, `PATCH`/`DELETE /api/v1/teams/{team}`, `POST /api/v1/teams/{team}/members`, `DELETE /api/v1/teams/{team}/members/{user}` |
| `storage:write` | `PUT`/`DELETE /api/v1/storage/game`, `PUT`/`DELETE /api/v1/storage/player` (con `player_id`; i client di gioco scrivono il proprio Player Storage con il player token) |

Gli endpoint dei team sono accessibili ai membri del team (`teams:read`); solo
gli admin del team possono modificare un team o i suoi membri (`teams:write`).

Gli scope di scrittura sono potenti. Concedi solo ciò che serve a un agente. Le
richieste distruttive richiedono un campo di conferma esplicito nel corpo JSON:

- eliminare un gioco: `confirm` = nome attuale del gioco;
- eliminare una classifica: `confirm` = nome attuale della classifica;
- eliminare un punteggio o rimuovere un ban: `confirm` = `DELETE`;
- eliminare un team: `confirm` = nome attuale del team;
- rimuovere un membro del team: `confirm` = `DELETE`.

Tutte le scritture riuscite con token vengono aggiunte a `api_audit_log`
(utente, id token, azione, risorsa, timestamp, IP).

## Scadenza e rinnovo

I token scadono dopo 1-90 giorni (predefinito e massimo: 90). La modale in
Impostazioni offre 30 o 90 giorni.

Un'automazione può rinnovare il proprio token prima della scadenza:

```bash
curl -X POST "https://gmicloud.altervista.org/api/v1/tokens/renew" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"expires_in_days":90,"revoke_previous":false}'
```

La risposta contiene un nuovo `token` in chiaro (mostrato una volta), lo stesso
nome e gli stessi scope e una nuova scadenza. Per impostazione predefinita il
vecchio token resta valido fino alla sua scadenza originale, così il client può
passare al nuovo senza interruzioni. Invia `"revoke_previous": true` per revocare
subito il vecchio token.

Ciclo di rotazione consigliato:

1. Salva il nuovo token nel secret manager prima della richiesta successiva.
2. Sostituisci `$GMI_TOKEN` con il nuovo valore.
3. Facoltativamente revoca il vecchio token, oppure lascialo scadere.

## Revoca e visibilità

- Revoca un token da Impostazioni > API token. La revoca ha effetto immediato.
- Eliminare l'account elimina a cascata tutti i suoi token.
- Impostazioni elenca i token attivi e non scaduti con nome, prefisso, scope,
  ultimo utilizzo e scadenza.
- `last_used_at` e `last_used_ip` vengono aggiornati al massimo una volta al
  minuto.

## Limiti di frequenza

Le richieste con token sono limitate per token e per IP, oltre ai limiti pubblici
per IP:

| Operazione | Limite |
| --- | --- |
| Letture con token | 120 richieste / minuto per token |
| Scritture con token (`create`, `update`, `submit`) | 30 richieste / minuto per token |
| Richieste distruttive con token (`DELETE`) | 10 richieste / minuto per token |
| Rinnovo del token | 10 richieste / minuto per token |
| Richieste con token per IP (condiviso) | 600 richieste / minuto |

Superare un limite restituisce `429 RateLimitExceeded` con `Retry-After` e gli
header `X-RateLimit-*`.

## Cosa non possono fare i token

- Leggere o restituire il `client_secret` di un gioco.
- Eliminare l'account o cambiare il profilo/le impostazioni di amministrazione.
- Creare token arbitrari (solo Impostazioni può creare token; il rinnovo ruota
  solo il token usato per la richiesta).
- Chiamare `/api/internal/*`.
