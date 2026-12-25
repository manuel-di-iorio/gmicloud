# Autenticación

GMI Scores usa tres tipos de credenciales independientes. No se sustituyen entre
sí:

| Credencial | La usa | Dónde va | Endpoints |
| --- | --- | --- | --- |
| Secreto del juego + hash SHA-1 | Clientes de juego (SDK) | Campos form/query (`hash`, `player`) | `POST /api/v1/scores`, `GET /api/v1/scores` (clasificaciones privadas), `POST /api/v1/sync`, `/api/v1/auth/discord/callback` (OAuth) |
| Token de jugador | Jugadores, a través del cliente de juego | Campo form/query `token` | Envío y lectura de puntajes para juegos con autenticación de jugador, `/api/v1/players/logout`, `/player-auth/tokens/{token}` |
| Token de API de la cuenta (`Bearer gmi_...`) | Agentes, scripts, paneles | Encabezado `Authorization: Bearer gmi_...` | Endpoints de juegos, clasificaciones, puntajes, vetos, analytics y renovación de tokens |

La especificación OpenAPI en `/openapi.json` es el contrato. Los esquemas de
seguridad se declaran en `components.securitySchemes` (`bearerAuth`, `gameHash`,
`playerToken`).

## 1. Secreto del juego y hash SHA-1

Cada juego tiene un `game_id` numérico y un `client_secret`, visibles para el
propietario en el panel. El secreto va integrado en los clientes de juego, así
que es una comprobación de integridad contra alteraciones casuales, no un
secreto del lado del servidor.

### Envío de puntaje (`POST /api/v1/scores`)

1. Codifica el nombre del jugador en UTF-8, elimina los espacios al inicio y al
   final y codifícalo en Base64 estándar (`+`, `/`, relleno `=` permitido).
2. Construye la cadena firmada con el valor Base64 **sin procesar**:
   `game=<game>[&leaderboardId=<id>][&tags=<tags>]&score=<score>&player=<base64 player>`
   El campo preferido es `leaderboardId`; el antiguo `leaderboard_id` sigue siendo aceptado (fírmalo con el mismo nombre enviado en la solicitud).
3. Calcula el hash: `hash = sha1(signed_string + client_secret)` (hex en
   minúsculas).
4. Envía `application/x-www-form-urlencoded`. Codifica en URL el valor Base64
   del jugador en el cuerpo del formulario (`fn5+` pasa a `fn5%2B`).

Ejemplo con marcadores (jugador `~~~`, Base64 `fn5+`):

```bash
curl -X POST "https://gmicloud.altervista.org/api/v1/scores" \
  -d "game=12&leaderboardId=42&score=1337&player=fn5%2B&hash=<sha1_of_signed_string_plus_secret>"
```

### Clasificaciones privadas (`GET /api/v1/scores`)

Las clasificaciones privadas requieren:

`hash = sha1("game=<game>&leaderboardId=<leaderboardId>" + client_secret)`

Envíalo como parámetro query `hash`. `leaderboardId` es el campo query preferido; el antiguo `leaderboard_id` sigue siendo aceptado y debe firmarse como `leaderboard_id=<id>`. El token de jugador no se firma.

No uses secretos reales en ejemplos, tickets ni registros.

## 2. Token de jugador

Los juegos con autenticación de jugador requieren un token de jugador. El flujo
del SDK es:

1. `POST /player-auth/sessions` devuelve `session_token`.
2. Abre `/player-auth/discord/login?session=<session_token>` en el navegador.
3. Consulta `GET /player-auth/sessions/{token}` cada 3 segundos (máx. 60 veces)
   hasta `logged: true`. La respuesta contiene el `token` opaco del jugador,
   `username` y `user_id`.
4. Guarda el token y valídalo en lanzamientos posteriores con
   `GET /player-auth/tokens/{token}?game=<game>`.
5. Cierra sesión con `POST /api/v1/players/logout?token=<token>`.

El token de jugador es una cadena cifrada opaca. Nunca lo analices, lo
registres ni lo envíes a terceros. No es un token de API de la cuenta y no puede
llamar a endpoints de gestión.

## 3. Token de API de la cuenta (`Authorization: Bearer gmi_...`)

Crea un token en Configuración > Tokens de API. El token completo (`gmi_` + 32
bytes aleatorios en base64url) se muestra una sola vez. Solo se guarda su hash
SHA-256.

```bash
curl "https://gmicloud.altervista.org/api/v1/games" \
  -H "Authorization: Bearer gmi_your_token_here"
```

Reglas:

- Envía el token solo en el encabezado `Authorization`. Nunca lo pongas en una
  URL, cadena de consulta, línea de registro o informe de error.
- Un token ausente, mal formado, revocado o caducado devuelve `401`
  (`AuthenticationRequired` o `InvalidToken`).
- Un token válido sin el alcance requerido devuelve `403` (`InsufficientScope`).
- El propietario del token debe ser un usuario aprobado. Las escrituras en
  juegos requieren el propietario o un administrador del equipo; las lecturas de
  juegos también permiten a los miembros del equipo.
- Los tokens caducan después de 90 días como máximo. Renuévalos con
  `POST /api/v1/tokens/renew` antes de la caducidad.
- Los tokens de solo lectura nunca devuelven `client_secret`. Crear un juego con
  un token tampoco devuelve el nuevo secreto del juego: léelo en el panel.
- Los tokens no pueden eliminar la cuenta, gestionar otros usuarios, cambiar la
  configuración de administración ni crear tokens arbitrarios.

Consulta [tokens.md](tokens.md) para alcances, renovación y revocación.

## Compatibilidad heredada

Las rutas `.php` usadas por los SDK existentes (`/api/v1/add.php`,
`/api/v1/list.php`, `/api/v1/sync.php`, `/api/v1/scores/add.php`,
`/api/v1/scores/list.php`, `/player-auth/*.php`) siguen disponibles sin cambios.
`/api/internal/*` es solo para uso servidor a servidor.
