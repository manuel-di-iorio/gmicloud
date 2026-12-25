# Valutazione: Player Storage e Game Storage (V1)

## 1. Bisogno

GMI Scores oggi copre punteggi, classifiche, autenticazione giocatore, sincronizzazione offline e gestione giochi/team con API token. Mancano due primitive:

- **Player Storage**: dati chiave-valore di un giocatore in un gioco (impostazioni, salvataggi, inventario, progresso). Devono essere leggibili e scrivibili dal client di gioco, sempre per il solo giocatore autenticato.
- **Game Storage**: chiavi di impostazioni globali per gioco (configurazione stagione, feature flag, annunci, versione minima client, dati evento). Il client di gioco legge le chiavi pubbliche; il proprietario o il team gestisce tutte le chiavi dalla dashboard o con un API token.

## 2. Scelte di progetto

### Modello dati

Due tabelle InnoDB dedicate (migrazione `021_create_storage_tables.php`):

- `game_storage`: `game_id`, `storage_key`, `storage_value` (JSON testuale), `value_size`, `is_public`, `version`, `created_at`, `updated_at`. Chiave unica `(game_id, storage_key)`.
- `player_storage`: come sopra, con `player_id` e senza `is_public`. Chiave unica `(game_id, player_id, storage_key)`.

Vantaggi: indici unici compatti, foreign key con `ON DELETE CASCADE` su `game_id` (la cancellazione di un gioco rimuove i dati) e isolamento naturale tra giochi e giocatori. `players` può essere MyISAM su installazioni vecchie, quindi la chiave esterna su `player_id` non è prevista: `User::deleteAccount()` cancella esplicitamente anche le righe di storage. I valori sono JSON, quindi oggetti, array, stringhe, numeri, booleani e `null` tornano con lo stesso tipo. `version` cresce a ogni aggiornamento e permette al client di rilevare modifiche.

### API

Endpoint REST pubblici sotto `/api/v1/storage/game` e `/api/v1/storage/player` (GET/PUT/DELETE), documentati in OpenAPI e nella guida `/docs/api/storage`.

- **Game Storage GET**: senza token restituisce solo le chiavi pubbliche (il client di gioco usa solo `game`); con Bearer `storage:read` e accesso al gioco restituisce tutte le chiavi, private incluse. Filtro opzionale `key`.
- **Game Storage PUT/DELETE**: Bearer `storage:write` (proprietario o team admin). `DELETE` richiede `confirm` uguale al nome della chiave.
- **Player Storage**: il client di gioco usa il player token del flusso `/player-auth/*` (`token` in query o body). Il token identifica il giocatore, `game` seleziona il gioco. Con Bearer `storage:read`/`storage:write` e `player_id` il proprietario o il team può leggere e correggere i dati di qualsiasi giocatore del gioco.
- **Ban**: un giocatore bannato per il gioco riceve `403 AuthorizationError` su Player Storage.
- **Rate limit**: riusa il limitatore MySQL esistente (letture 120/60 s, scritture 60/60 s, cancellazioni 30/60 s; token Bearer con i bucket standard 120/30/10).
- **Audit**: le scritture di gestione (Game Storage e Player Storage in modalità Bearer) finiscono in `api_audit_log`, senza il contenuto del valore.
- **Manutenzione**: le scritture rispettano `check_maintenance_api()` e la dashboard `check_maintenance()`.
- **Scope API token**: aggiunti `storage:read` e `storage:write` al catalogo scope, alla UI dei token e alla documentazione.

### Dashboard

Nuova tab **Storage** in `/games/{id}/storage` (via anche da `/games/{id}?tab=storage`):

- **Game Storage**: elenco chiavi con valore, visibilità, versione e data; form per creare/modificare una chiave con valore JSON validato; modifica rapida, eliminazione con conferma. Sola lettura per i membri del team senza ruolo admin.
- **Player Storage**: statistiche (giocatori con dati, chiavi, byte) ed elenco delle ultime 100 chiavi con nome giocatore, valore espandibile ed eliminazione per proprietario/team admin.

### Limiti V1

| Limite | Valore | Motivo |
| --- | --- | --- |
| Chiave | 1-64 caratteri `[A-Za-z0-9._:-]` | URL-safe, indici compatti |
| Valore | 64 KB JSON | evita righe enormi e abusi su hosting condiviso |
| Chiavi gioco | 200 per gioco | quota ragionevole per impostazioni globali |
| Chiavi giocatore | 100 per giocatore per gioco | copre salvataggi e impostazioni comuni |

## 3. Rischi e mitigazioni

- **Dati di giocatori non autenticati**: in V1 Player Storage richiede un player token. I giocatori guest (solo nome, senza login Discord) non possono usarlo. Mitigazione futura (V2): identità guest firmata con `client_secret` e nome giocatore, con gli stessi rischi di spoofing dei punteggi non autenticati.
- **Segreti in Game Storage**: una chiave pubblica è leggibile da chiunque conosca l'id gioco. La UI e la documentazione ricordano di usare chiavi private per i dati riservati; non va comunque usato per segreti veri (il `client_secret` resta nel gioco).
- **Concorrenza**: `version` viene restituita ma in V1 non c'è controllo ottimistico in scrittura (`if_version`). Due scritture simultanee dell'ultima vincono. V2: `if_version` con `409 Conflict`.
- **Crescita dati**: la cancellazione a cascata su gioco/giocatore evita orfani. Manca una quota per giocatore/gioco espressa in byte totali e una scadenza (TTL): P2.
- **Backup e privacy**: i dati stanno nelle stesse tabelle MySQL del portale. Cancellazione account: il giocatore viene scollegato (`players.user_id = NULL`), i dati restano legati al player. V2: policy di cancellazione su richiesta e ban con pulizia opzionale.
- **SDK**: la V1 è lato server (API + dashboard + docs). Gli helper negli 11 SDK richiedono una modifica coordinata al protocollo e ai fixture.

## 4. Cosa contiene la V1

- Migrazione `migrations/021_create_storage_tables.php`.
- Modelli `models/GameStorage.php` e `models/PlayerStorage.php`, helper `lib/storage.php`.
- Endpoint `api/v1/storage/game.php` e `api/v1/storage/player.php` con route, manifest proxy, OpenAPI 3.1 e guida `/docs/api/storage`.
- Scope `storage:read` e `storage:write` in creazione token e documentazione.
- Tab **Storage** nella pagina gioco con gestione Game Storage e vista Player Storage.
- SDK GameMaker: script `gmi_game_storage_get/set/delete` e `gmi_player_storage_get/set/delete` (più helper interno) in `sdk/GameMaker/` e nel pacchetto `sdk/GameMaker/sdk.yymps`.
- Documentazione: esempi GameMaker nella tab SDK di `/documentation`, accordion dei 6 endpoint storage nella tab Lista API con parametri, risposta, cURL ed esempi GML; box strumenti API visibile solo nella Lista API.
- Statistiche storage: totale occupato nella Dashboard (`/home`) e nella tab Analytics del gioco; `GET /api/v1/games/{game}/analytics` espone `storage_total_bytes`, `game_storage_bytes`, `player_storage_bytes`.
- Traduzioni UI in EN, IT, ES, FR, DE.
- Questa valutazione.

## 5. Come provarla in locale

1. Applicare la migrazione: dalla dashboard admin **Migrations** (o `/admin/migrate/run`) dopo il deploy; in locale le tabelle sono già state create.
2. Aprire un gioco e la tab **Storage** (`/games/{id}?tab=storage`).
3. Creare una chiave Game Storage, ad esempio `season` con valore `{"id":3,"active":true}`, lasciando **Chiave pubblica** attiva.
4. Leggere la chiave senza autenticazione:
   ```bash
   curl -G "http://localhost:8080/api/v1/storage/game" --data-urlencode "game=1"
   ```
5. Con un API token con `storage:write` (da `/settings`):
   ```bash
   curl -X PUT "http://localhost:8080/api/v1/storage/game" \
     -H "Authorization: Bearer $GMI_TOKEN" -H "Content-Type: application/json" \
     -d '{"game":1,"key":"internal","value":{"beta":true},"is_public":false}'
   ```
6. Player Storage: con un player token del flusso `/player-auth/*`:
   ```bash
   curl -X PUT "http://localhost:8080/api/v1/storage/player" \
     -H "Content-Type: application/json" \
     -d '{"game":1,"token":"<player token>","key":"settings","value":{"music":0.5}}'
   curl -G "http://localhost:8080/api/v1/storage/player" \
     --data-urlencode "game=1" --data-urlencode "token=<player token>"
   ```

Dettagli completi: [`docs/api/storage.md`](api/storage.md).

## 6. Evoluzione suggerita (V2)

1. Helper Storage negli altri SDK (Godot, Unity, JS, ecc.) con test di conformità.
2. Controllo di concorrenza con `if_version` e risposta `409 Conflict`.
3. Identità guest firmata per Player Storage e supporto `require_player_auth`.
4. Operazioni batch (lettura/scrittura di più chiavi in una richiesta) e `POST /api/v1/sync` per i salvataggi offline.
5. Quota in byte per giocatore/gioco, TTL opzionale, pulizia su ban e cancellazione account.
6. Cache HTTP (`ETag`/`If-None-Match`) per le letture pubbliche di Game Storage.
7. Cronologia versioni (retention breve) e ripristino per Game Storage.
