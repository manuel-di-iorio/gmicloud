# Quickstart per agenti

Questa guida mostra il percorso più breve da un API token ai dati di un account.
Il contratto canonico è `/openapi.json`; la documentazione interattiva è su `/docs/api`.

## 1. Crea un token

1. Accedi e apri `/settings`.
2. In **API token** scegli **Crea token**.
3. Dagli un nome, seleziona gli scope (per gli agenti di report bastano gli scope
   di lettura), scegli una scadenza (30 o 90 giorni) e crealo.
4. Copia subito il token: viene mostrato una sola volta e mai più. Inizia con
   `gmi_`.

Salvalo in un secret manager o in una variabile d'ambiente:

```bash
export GMI_HOST="https://gmicloud.altervista.org"
export GMI_TOKEN="gmi_your_token_here"
```

## 2. Leggi i tuoi giochi

```bash
curl "$GMI_HOST/api/v1/games" -H "Authorization: Bearer $GMI_TOKEN"
```

Python 3 (solo libreria standard):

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

JavaScript (Node 18+ o `fetch` del browser):

```javascript
const HOST = process.env.GMI_HOST.replace(/\/$/, "");
const TOKEN = process.env.GMI_TOKEN; // non registrare mai questo valore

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

## 3. Ispeziona classifiche e analytics

```bash
curl "$GMI_HOST/api/v1/games/12/leaderboards" -H "Authorization: Bearer $GMI_TOKEN"
curl "$GMI_HOST/api/v1/games/12/analytics" -H "Authorization: Bearer $GMI_TOKEN"
```

`GET /api/v1/games/{game}/analytics` restituisce i totali per ambiente, i
giocatori unici, il numero di classifiche, i ban, il timestamp dell'ultimo
punteggio, una serie di 30 giorni e i conteggi per classifica.

## 4. Leggi i punteggi (anche giochi privati o con autenticazione giocatore)

Con un token che ha `scores:read` e l'accesso al gioco (proprietario o membro
del team), la lista dei punteggi normale funziona anche se il gioco richiede
l'autenticazione giocatore o la classifica è privata:

```bash
curl -G "$GMI_HOST/api/v1/scores" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  --data-urlencode "game=12" \
  --data-urlencode "leaderboard_id=42" \
  --data-urlencode "limit=25"
```

Senza l'header l'endpoint mantiene il comportamento pubblico: i giochi con
autenticazione giocatore richiedono un player token e le classifiche private
richiedono un hash del gioco.

## 5. Operazioni di scrittura (facoltative)

Gli endpoint di scrittura richiedono lo scope di scrittura corrispondente.
Funzionano per il proprietario del gioco o per un admin del team.

```bash
# Crea una classifica (leaderboards:write)
curl -X POST "$GMI_HOST/api/v1/games/12/leaderboards" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"name":"Weekly","description":"Weekly best","is_private":false}'

# Invia o aggiorna un punteggio per un giocatore (scores:write, nome giocatore semplice)
curl -X POST "$GMI_HOST/api/v1/games/12/scores" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"player":"Player One","score":1337,"leaderboard_id":42,"env":"test"}'

# Elimina un punteggio (scores:write, conferma esplicita)
curl -X DELETE "$GMI_HOST/api/v1/games/12/scores/9001" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"confirm":"DELETE"}'
```

Le azioni distruttive richiedono un valore `confirm` esplicito (nome del gioco,
nome della classifica o `DELETE`) e vengono scritte nell'audit log. I token non
restituiscono mai il `client_secret` di un gioco; leggilo nella dashboard quando
devi configurare il client del gioco.

## 6. Gestisci i team (facoltativo)

La lettura dei team richiede `teams:read`; la scrittura richiede `teams:write` e
il ruolo di admin del team. I membri del team possono leggere i propri team;
solo gli admin possono rinominare o eliminare un team e aggiungere o rimuovere
membri.

```bash
# Elenca i tuoi team (teams:read)
curl "$GMI_HOST/api/v1/teams" -H "Authorization: Bearer $GMI_TOKEN"

# Crea un team (teams:write)
curl -X POST "$GMI_HOST/api/v1/teams" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"name":"Esports"}'

# Aggiungi un membro tramite Discord ID (teams:write)
curl -X POST "$GMI_HOST/api/v1/teams/7/members" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"discord_id":"123456789012345678","role":"member"}'

# Elimina un team (teams:write, confirm = nome attuale del team)
curl -X DELETE "$GMI_HOST/api/v1/teams/7" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"confirm":"Esports"}'
```

## 7. Rinnova prima della scadenza

I token durano al massimo 90 giorni. Rinnova dall'automazione con il token
corrente:

```bash
curl -X POST "$GMI_HOST/api/v1/tokens/renew" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"expires_in_days":90,"revoke_previous":false}'
```

La risposta contiene il nuovo `token` in chiaro una sola volta. Salvalo, passa
`GMI_TOKEN` al nuovo valore e lascia scadere il vecchio token (oppure invia
`revoke_previous: true`). Se una richiesta restituisce `401 InvalidToken`, crea
un nuovo token in `/settings`.

## 8. Gestione errori

- `401` / `403`: correggi o ruota il token, oppure aggiungi lo scope mancante.
- `429`: attendi `Retry-After` secondi, poi riprova con backoff esponenziale.
- `5xx` o `503`: riprova con backoff; le risposte di manutenzione includono
  `Retry-After`.
- `400`: non riprovare senza modifiche; leggi `message` e `code`.

Altri dettagli: [authentication.md](authentication.md), [tokens.md](tokens.md),
[errors.md](errors.md).
