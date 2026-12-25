# Authentification

GMI Scores utilise trois types d'identifiants indépendants. Ils ne se
remplacent pas :

| Identifiant | Utilisé par | Où il va | Endpoints |
| --- | --- | --- | --- |
| Secret du jeu + hash SHA-1 | Clients de jeu (SDK) | Champs form/query (`hash`, `player`) | `POST /api/v1/scores`, `GET /api/v1/scores` (classements privés), `POST /api/v1/sync`, `/api/v1/auth/discord/callback` (OAuth) |
| Jeton de joueur | Joueurs, via le client de jeu | Champ form/query `token` | Envoi et lecture des scores pour les jeux avec authentification joueur, `/api/v1/players/logout`, `/player-auth/tokens/{token}` |
| Jeton d'API du compte (`Bearer gmi_...`) | Agents, scripts, tableaux de bord | En-tête `Authorization: Bearer gmi_...` | Endpoints jeux, classements, scores, bannissements, analyses et renouvellement de jeton |

La spécification OpenAPI sur `/openapi.json` est le contrat. Les schémas de
sécurité sont déclarés dans `components.securitySchemes` (`bearerAuth`,
`gameHash`, `playerToken`).

## 1. Secret du jeu et hash SHA-1

Chaque jeu possède un `game_id` numérique et un `client_secret`, visibles par le
propriétaire dans le tableau de bord. Le secret est intégré aux clients de jeu,
c'est donc un contrôle d'intégrité contre les altérations occasionnelles, pas un
secret côté serveur.

### Envoi d'un score (`POST /api/v1/scores`)

1. Encodez le nom du joueur en UTF-8, supprimez les espaces au début et à la fin,
   puis encodez-le en Base64 standard (`+`, `/`, remplissage `=` autorisé).
2. Construisez la chaîne signée avec la valeur Base64 **brute** :
   `game=<game>[&leaderboardId=<id>][&tags=<tags>]&score=<score>&player=<base64 player>`
   Le champ préféré est `leaderboardId` ; l'ancien `leaderboard_id` reste accepté (signez-le avec le même nom que dans la requête).
3. Calculez le hash : `hash = sha1(signed_string + client_secret)` (hexadécimal
   minuscule).
4. Envoyez `application/x-www-form-urlencoded`. Encodez en URL la valeur Base64
   du joueur dans le corps du formulaire (`fn5+` devient `fn5%2B`).

Exemple avec des espaces réservés (joueur `~~~`, Base64 `fn5+`) :

```bash
curl -X POST "https://gmicloud.altervista.org/api/v1/scores" \
  -d "game=12&leaderboardId=42&score=1337&player=fn5%2B&hash=<sha1_of_signed_string_plus_secret>"
```

### Classements privés (`GET /api/v1/scores`)

Les classements privés exigent :

`hash = sha1("game=<game>&leaderboardId=<leaderboardId>" + client_secret)`

Envoyez-le comme paramètre query `hash`. `leaderboardId` est le champ query préféré ; l'ancien `leaderboard_id` reste accepté et doit être signé comme `leaderboard_id=<id>`. Le jeton de joueur n'est pas signé.

N'utilisez pas de vrais secrets dans les exemples, tickets ou journaux.

## 2. Jeton de joueur

Les jeux avec authentification joueur exigent un jeton de joueur. Le flux du SDK
est :

1. `POST /player-auth/sessions` renvoie `session_token`.
2. Ouvrez `/player-auth/discord/login?session=<session_token>` dans le
   navigateur.
3. Interrogez `GET /player-auth/sessions/{token}` toutes les 3 secondes (60 fois
   au maximum) jusqu'à `logged: true`. La réponse contient le `token` opaque du
   joueur, `username` et `user_id`.
4. Enregistrez le jeton et validez-le aux lancements suivants avec
   `GET /player-auth/tokens/{token}?game=<game>`.
5. Déconnectez-vous avec `POST /api/v1/players/logout?token=<token>`.

Le jeton de joueur est une chaîne chiffrée opaque. Ne l'analysez jamais, ne le
journalisez pas et ne l'envoyez pas à des tiers. Ce n'est pas un jeton d'API du
compte et il ne peut pas appeler les endpoints de gestion.

## 3. Jeton d'API du compte (`Authorization: Bearer gmi_...`)

Créez un jeton dans Paramètres > Jetons d'API. Le jeton complet (`gmi_` + 32
octets aléatoires en base64url) est affiché une seule fois. Seul son hash SHA-256
est stocké.

```bash
curl "https://gmicloud.altervista.org/api/v1/games" \
  -H "Authorization: Bearer gmi_your_token_here"
```

Règles :

- Envoyez le jeton uniquement dans l'en-tête `Authorization`. Ne le mettez jamais
  dans une URL, une query string, une ligne de journal ou un rapport d'erreur.
- Un jeton absent, malformé, révoqué ou expiré renvoie `401`
  (`AuthenticationRequired` ou `InvalidToken`).
- Un jeton valide sans la portée requise renvoie `403` (`InsufficientScope`).
- Le propriétaire du jeton doit être un utilisateur approuvé. Les écritures sur
  les jeux exigent le propriétaire ou un administrateur d'équipe ; les lectures
  des jeux autorisent aussi les membres de l'équipe.
- Les jetons expirent après 90 jours au maximum. Renouvelez-les avec
  `POST /api/v1/tokens/renew` avant l'expiration.
- Les jetons en lecture seule ne renvoient jamais `client_secret`. Créer un jeu
  avec un jeton ne renvoie pas non plus le nouveau secret du jeu : lisez-le dans
  le tableau de bord.
- Les jetons ne peuvent pas supprimer le compte, gérer d'autres utilisateurs,
  modifier les paramètres d'administration ni créer des jetons arbitraires.

Voir [tokens.md](tokens.md) pour les portées, le renouvellement et la
révocation.

## Compatibilité héritée

Les chemins `.php` utilisés par les SDK existants (`/api/v1/add.php`,
`/api/v1/list.php`, `/api/v1/sync.php`, `/api/v1/scores/add.php`,
`/api/v1/scores/list.php`, `/player-auth/*.php`) restent disponibles et
inchangés. `/api/internal/*` est réservé au serveur à serveur.
