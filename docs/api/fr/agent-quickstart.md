# Démarrage rapide pour agents

Ce guide montre le chemin le plus court d'un jeton d'API aux données d'un
compte. Le contrat canonique est `/openapi.json` ; la documentation interactive
est sur `/docs/api`.

## 1. Créez un jeton

1. Connectez-vous et ouvrez `/settings`.
2. Dans **Jetons d'API**, choisissez **Créer un jeton**.
3. Donnez-lui un nom, sélectionnez les portées (les portées de lecture suffisent
   pour les agents de reporting), choisissez une expiration (30 ou 90 jours) et
   créez-le.
4. Copiez le jeton immédiatement : il est affiché une seule fois et jamais
   plus. Il commence par `gmi_`.

Stockez-le dans un gestionnaire de secrets ou une variable d'environnement :

```bash
export GMI_HOST="https://gmicloud.altervista.org"
export GMI_TOKEN="gmi_your_token_here"
```

## 2. Lisez vos jeux

```bash
curl "$GMI_HOST/api/v1/games" -H "Authorization: Bearer $GMI_TOKEN"
```

Python 3 (bibliothèque standard uniquement) :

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

JavaScript (Node 18+ ou `fetch` du navigateur) :

```javascript
const HOST = process.env.GMI_HOST.replace(/\/$/, "");
const TOKEN = process.env.GMI_TOKEN; // ne journalisez jamais cette valeur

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

## 3. Inspectez les classements et les analyses

```bash
curl "$GMI_HOST/api/v1/games/12/leaderboards" -H "Authorization: Bearer $GMI_TOKEN"
curl "$GMI_HOST/api/v1/games/12/analytics" -H "Authorization: Bearer $GMI_TOKEN"
```

`GET /api/v1/games/{game}/analytics` renvoie les totaux par environnement, les
joueurs uniques, le nombre de classements, les bannissements, l'horodatage du
dernier score, une série sur 30 jours et les comptes par classement.

## 4. Lisez les scores (y compris jeux privés ou avec authentification joueur)

Avec un jeton qui possède `scores:read` et l'accès au jeu (propriétaire ou
membre de l'équipe), la liste normale des scores fonctionne même si le jeu
exige l'authentification joueur ou si le classement est privé :

```bash
curl -G "$GMI_HOST/api/v1/scores" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  --data-urlencode "game=12" \
  --data-urlencode "leaderboard_id=42" \
  --data-urlencode "limit=25"
```

Sans l'en-tête, l'endpoint garde le comportement public : les jeux avec
authentification joueur exigent un jeton de joueur et les classements privés
exigent un hash du jeu.

## 5. Opérations d'écriture (facultatives)

Les endpoints d'écriture exigent la portée d'écriture correspondante. Ils
fonctionnent pour le propriétaire du jeu ou un administrateur d'équipe.

```bash
# Créez un classement (leaderboards:write)
curl -X POST "$GMI_HOST/api/v1/games/12/leaderboards" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"name":"Weekly","description":"Weekly best","is_private":false}'

# Soumettez ou mettez à jour un score pour un joueur (scores:write, nom de joueur simple)
curl -X POST "$GMI_HOST/api/v1/games/12/scores" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"player":"Player One","score":1337,"leaderboard_id":42,"env":"test"}'

# Supprimez un score (scores:write, confirmation explicite)
curl -X DELETE "$GMI_HOST/api/v1/games/12/scores/9001" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"confirm":"DELETE"}'
```

Les actions destructives exigent une valeur `confirm` explicite (nom du jeu, nom
du classement ou `DELETE`) et sont écrites dans le journal d'audit. Les jetons
ne renvoient jamais le `client_secret` d'un jeu ; lisez-le dans le tableau de
bord lorsque vous devez configurer le client du jeu.

## 6. Gérez les équipes (facultatif)

La lecture des équipes nécessite `teams:read` ; l'écriture nécessite
`teams:write` et le rôle d'administrateur de l'équipe. Les membres de l'équipe
peuvent lire leurs équipes ; seuls les administrateurs peuvent renommer ou
supprimer une équipe et ajouter ou retirer des membres.

```bash
# Liste tes équipes (teams:read)
curl "$GMI_HOST/api/v1/teams" -H "Authorization: Bearer $GMI_TOKEN"

# Crée une équipe (teams:write)
curl -X POST "$GMI_HOST/api/v1/teams" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"name":"Esports"}'

# Ajoute un membre par Discord ID (teams:write)
curl -X POST "$GMI_HOST/api/v1/teams/7/members" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"discord_id":"123456789012345678","role":"member"}'

# Supprime une équipe (teams:write, confirm = nom actuel de l'équipe)
curl -X DELETE "$GMI_HOST/api/v1/teams/7" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"confirm":"Esports"}'
```

## 7. Renouvelez avant l'expiration

Les jetons durent au maximum 90 jours. Renouvelez depuis l'automatisation avec
le jeton actuel :

```bash
curl -X POST "$GMI_HOST/api/v1/tokens/renew" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"expires_in_days":90,"revoke_previous":false}'
```

La réponse contient le nouveau `token` en clair une seule fois. Enregistrez-le,
passez `GMI_TOKEN` à la nouvelle valeur et laissez l'ancien jeton expirer (ou
envoyez `revoke_previous: true`). Si une requête renvoie `401 InvalidToken`,
créez un nouveau jeton dans `/settings`.

## 8. Gestion des erreurs

- `401` / `403` : corrigez ou faites tourner le jeton, ou ajoutez la portée
  manquante.
- `429` : attendez `Retry-After` secondes, puis réessayez avec un backoff
  exponentiel.
- `5xx` ou `503` : réessayez avec un backoff ; les réponses de maintenance
  incluent `Retry-After`.
- `400` : ne réessayez pas sans modification ; lisez `message` et `code`.

Plus de détails : [authentication.md](authentication.md), [tokens.md](tokens.md),
[errors.md](errors.md).
