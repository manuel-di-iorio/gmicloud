# Tokens de API de la cuenta

Los tokens de API de la cuenta permiten a agentes y automatizaciones leer y
gestionar los juegos de una cuenta con alcances explícitos. Son credenciales
adicionales: no sustituyen al `client_secret` del juego ni a los tokens de
jugador.

## Formato y almacenamiento

- Formato en claro: `gmi_` + 32 bytes aleatorios codificados en base64url (sin
  relleno).
- Se guarda en el servidor solo como hash SHA-256 hex (`token_hash`).
- `token_prefix` (por ejemplo `gmi_ab12`) se muestra en Configuración para
  identificar un token sin revelarlo.
- El token en claro se muestra una vez al crearlo y una vez al renovarlo. Se
  mantiene en el flash de sesión para un solo render y nunca se guarda en el
  navegador.

## Alcances

| Alcance | Acceso |
| --- | --- |
| `games:read` | `GET /api/v1/games`, `GET /api/v1/games/{game}` |
| `scores:read` | `GET /api/v1/scores`, `GET /api/v1/games/{game}/scores` (incluidos juegos con autenticación de jugador y clasificaciones privadas para propietario/miembros del equipo) |
| `leaderboards:read` | `GET /api/v1/games/{game}/leaderboards`, `GET /api/v1/games/{game}/leaderboards/{leaderboard}` |
| `analytics:read` | `GET /api/v1/games/{game}/analytics` |
| `players:read` | `GET /api/v1/games/{game}/bans` |
| `teams:read` | `GET /api/v1/teams`, `GET /api/v1/teams/{team}`, `GET /api/v1/teams/{team}/members` |
| `storage:read` | `GET /api/v1/storage/game` (todas las claves, incluidas las privadas), `GET /api/v1/storage/player` (con `player_id`) |
| `games:write` | `POST /api/v1/games`, `PATCH /api/v1/games/{game}`, `DELETE /api/v1/games/{game}` |
| `leaderboards:write` | `POST`, `PATCH`, `DELETE` bajo `/api/v1/games/{game}/leaderboards` |
| `scores:write` | `POST /api/v1/scores` (modo gestión), `PATCH`/`DELETE /api/v1/games/{game}/scores/{score}` |
| `players:write` | `POST /api/v1/games/{game}/bans`, `DELETE /api/v1/games/{game}/bans/{ban}` |
| `teams:write` | `POST /api/v1/teams`, `PATCH`/`DELETE /api/v1/teams/{team}`, `POST /api/v1/teams/{team}/members`, `DELETE /api/v1/teams/{team}/members/{user}` |
| `storage:write` | `PUT`/`DELETE /api/v1/storage/game`, `PUT`/`DELETE /api/v1/storage/player` (con `player_id`; los clientes del juego escriben su propio Player Storage con el token del jugador) |

Los endpoints de equipos están disponibles para los miembros del equipo
(`teams:read`); solo los administradores del equipo pueden modificar un equipo
o sus miembros (`teams:write`).

Los alcances de escritura son potentes. Concede solo lo que un agente necesita.
Las peticiones destructivas requieren un campo de confirmación explícito en el
cuerpo JSON:

- eliminar un juego: `confirm` = nombre actual del juego;
- eliminar una clasificación: `confirm` = nombre actual de la clasificación;
- eliminar un puntaje o quitar un veto: `confirm` = `DELETE`;
- eliminar un equipo: `confirm` = nombre actual del equipo;
- eliminar a un miembro del equipo: `confirm` = `DELETE`.

Todas las escrituras exitosas con token se añaden a `api_audit_log` (usuario,
id de token, acción, recurso, marca de tiempo, IP).

## Caducidad y renovación

Los tokens caducan después de 1-90 días (predeterminado y máximo: 90). El modal
de Configuración ofrece 30 o 90 días.

Una automatización puede renovar su token antes de la caducidad:

```bash
curl -X POST "https://gmicloud.altervista.org/api/v1/tokens/renew" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"expires_in_days":90,"revoke_previous":false}'
```

La respuesta contiene un nuevo `token` en claro (mostrado una vez), el mismo
nombre y los mismos alcances, y una nueva caducidad. Por defecto el token
antiguo sigue siendo válido hasta su caducidad original, para que el cliente
pueda cambiar sin interrupciones. Envía `"revoke_previous": true` para revocar
el token antiguo de inmediato.

Ciclo de rotación recomendado:

1. Guarda el nuevo token en el gestor de secretos antes de la siguiente
   petición.
2. Sustituye `$GMI_TOKEN` por el nuevo valor.
3. Opcionalmente revoca el token antiguo, o deja que caduque.

## Revocación y visibilidad

- Revoca un token desde Configuración > Tokens de API. La revocación surte
  efecto de inmediato.
- Eliminar la cuenta elimina en cascada todos sus tokens.
- Configuración enumera los tokens activos y no caducados con nombre, prefijo,
  alcances, último uso y caducidad.
- `last_used_at` y `last_used_ip` se actualizan como máximo una vez por minuto.

## Límites de frecuencia

Las peticiones con token están limitadas por token y por IP, además de los
límites públicos por IP:

| Operación | Límite |
| --- | --- |
| Lecturas con token | 120 peticiones / minuto por token |
| Escrituras con token (`create`, `update`, `submit`) | 30 peticiones / minuto por token |
| Peticiones destructivas con token (`DELETE`) | 10 peticiones / minuto por token |
| Renovación de token | 10 peticiones / minuto por token |
| Peticiones con token por IP (compartido) | 600 peticiones / minuto |

Superar un límite devuelve `429 RateLimitExceeded` con `Retry-After` y los
encabezados `X-RateLimit-*`.

## Lo que los tokens no pueden hacer

- Leer o devolver el `client_secret` de un juego.
- Eliminar la cuenta o cambiar el perfil/la configuración de administración.
- Crear tokens arbitrarios (solo Configuración puede crear tokens; la renovación
  solo rota el token usado en la petición).
- Llamar a `/api/internal/*`.
