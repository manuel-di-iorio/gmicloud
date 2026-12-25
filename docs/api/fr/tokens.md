# Jetons d'API du compte

Les jetons d'API du compte permettent aux agents et aux automatisations de lire
et gérer les jeux d'un compte avec des portées explicites. Ce sont des
identifiants supplémentaires : ils ne remplacent ni le `client_secret` du jeu ni
les jetons de joueur.

## Format et stockage

- Format brut : `gmi_` + 32 octets aléatoires encodés en base64url (sans
  remplissage).
- Stocké côté serveur uniquement sous forme de hash SHA-256 hexadécimal
  (`token_hash`).
- `token_prefix` (par exemple `gmi_ab12`) est affiché dans Paramètres pour
  identifier un jeton sans le révéler.
- Le jeton brut est affiché une fois à la création et une fois au renouvellement.
  Il reste dans le flash de session pour un seul rendu et n'est jamais stocké
  dans le navigateur.

## Portées

| Portée | Accès |
| --- | --- |
| `games:read` | `GET /api/v1/games`, `GET /api/v1/games/{game}` |
| `scores:read` | `GET /api/v1/scores`, `GET /api/v1/games/{game}/scores` (y compris jeux avec authentification joueur et classements privés pour propriétaire/membres de l'équipe) |
| `leaderboards:read` | `GET /api/v1/games/{game}/leaderboards`, `GET /api/v1/games/{game}/leaderboards/{leaderboard}` |
| `analytics:read` | `GET /api/v1/games/{game}/analytics` |
| `players:read` | `GET /api/v1/games/{game}/bans` |
| `teams:read` | `GET /api/v1/teams`, `GET /api/v1/teams/{team}`, `GET /api/v1/teams/{team}/members` |
| `storage:read` | `GET /api/v1/storage/game` (toutes les clés, y compris privées), `GET /api/v1/storage/player` (avec `player_id`) |
| `games:write` | `POST /api/v1/games`, `PATCH /api/v1/games/{game}`, `DELETE /api/v1/games/{game}` |
| `leaderboards:write` | `POST`, `PATCH`, `DELETE` sous `/api/v1/games/{game}/leaderboards` |
| `scores:write` | `POST /api/v1/scores` (mode gestion), `PATCH`/`DELETE /api/v1/games/{game}/scores/{score}` |
| `players:write` | `POST /api/v1/games/{game}/bans`, `DELETE /api/v1/games/{game}/bans/{ban}` |
| `teams:write` | `POST /api/v1/teams`, `PATCH`/`DELETE /api/v1/teams/{team}`, `POST /api/v1/teams/{team}/members`, `DELETE /api/v1/teams/{team}/members/{user}` |
| `storage:write` | `PUT`/`DELETE /api/v1/storage/game`, `PUT`/`DELETE /api/v1/storage/player` (avec `player_id` ; les clients du jeu écrivent leur propre Player Storage avec le jeton du joueur) |

Les endpoints d'équipe sont accessibles aux membres de l'équipe (`teams:read`) ;
seuls les administrateurs de l'équipe peuvent modifier une équipe ou ses membres
(`teams:write`).

Les portées d'écriture sont puissantes. N'accordez que ce dont un agent a
besoin. Les requêtes destructives exigent un champ de confirmation explicite dans
le corps JSON :

- supprimer un jeu : `confirm` = nom actuel du jeu ;
- supprimer un classement : `confirm` = nom actuel du classement ;
- supprimer un score ou retirer un bannissement : `confirm` = `DELETE` ;
- supprimer une équipe : `confirm` = nom actuel de l'équipe ;
- retirer un membre de l'équipe : `confirm` = `DELETE`.

Toutes les écritures réussies avec jeton sont ajoutées à `api_audit_log`
(utilisateur, id du jeton, action, ressource, horodatage, IP).

## Expiration et renouvellement

Les jetons expirent après 1 à 90 jours (par défaut et au maximum : 90). La
fenêtre modale de Paramètres propose 30 ou 90 jours.

Une automatisation peut renouveler son jeton avant l'expiration :

```bash
curl -X POST "https://gmicloud.altervista.org/api/v1/tokens/renew" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"expires_in_days":90,"revoke_previous":false}'
```

La réponse contient un nouveau `token` brut (affiché une fois), le même nom et
les mêmes portées, et une nouvelle expiration. Par défaut, l'ancien jeton reste
valide jusqu'à son expiration d'origine pour que le client puisse basculer sans
interruption. Envoyez `"revoke_previous": true` pour révoquer immédiatement
l'ancien jeton.

Boucle de rotation recommandée :

1. Enregistrez le nouveau jeton dans le gestionnaire de secrets avant la requête
   suivante.
2. Remplacez `$GMI_TOKEN` par la nouvelle valeur.
3. Facultativement, révoquez l'ancien jeton ou laissez-le expirer.

## Révocation et visibilité

- Révoquez un jeton depuis Paramètres > Jetons d'API. La révocation prend effet
  immédiatement.
- La suppression du compte supprime en cascade tous ses jetons.
- Paramètres liste les jetons actifs et non expirés avec nom, préfixe, portées,
  dernière utilisation et expiration.
- `last_used_at` et `last_used_ip` sont mis à jour au plus une fois par minute.

## Limites de débit

Les requêtes avec jeton sont limitées par jeton et par IP, en plus des limites
publiques par IP :

| Opération | Limite |
| --- | --- |
| Lectures avec jeton | 120 requêtes / minute par jeton |
| Écritures avec jeton (`create`, `update`, `submit`) | 30 requêtes / minute par jeton |
| Requêtes destructives avec jeton (`DELETE`) | 10 requêtes / minute par jeton |
| Renouvellement de jeton | 10 requêtes / minute par jeton |
| Requêtes avec jeton par IP (partagé) | 600 requêtes / minute |

Le dépassement d'une limite renvoie `429 RateLimitExceeded` avec `Retry-After` et
les en-têtes `X-RateLimit-*`.

## Ce que les jetons ne peuvent pas faire

- Lire ou renvoyer le `client_secret` d'un jeu.
- Supprimer le compte ou modifier le profil/les paramètres d'administration.
- Créer des jetons arbitraires (seuls les Paramètres peuvent créer des jetons ;
  le renouvellement ne fait que faire tourner le jeton utilisé pour la requête).
- Appeler `/api/internal/*`.
