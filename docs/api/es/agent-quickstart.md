# Inicio rápido para agentes

Esta guía muestra el camino más corto desde un token de API hasta los datos de
una cuenta. El contrato canónico es `/openapi.json`; la documentación
interactiva está en `/docs/api`.

## 1. Crea un token

1. Inicia sesión y abre `/settings`.
2. En **Tokens de API** elige **Crear token**.
3. Dale un nombre, selecciona los alcances (para agentes de informes bastan los
   alcances de lectura), elige una caducidad (30 o 90 días) y créalo.
4. Copia el token de inmediato: se muestra una sola vez y nunca más. Empieza
   por `gmi_`.

Guárdalo en un gestor de secretos o en una variable de entorno:

```bash
export GMI_HOST="https://gmicloud.altervista.org"
export GMI_TOKEN="gmi_your_token_here"
```

## 2. Lee tus juegos

```bash
curl "$GMI_HOST/api/v1/games" -H "Authorization: Bearer $GMI_TOKEN"
```

Python 3 (solo biblioteca estándar):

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

JavaScript (Node 18+ o `fetch` del navegador):

```javascript
const HOST = process.env.GMI_HOST.replace(/\/$/, "");
const TOKEN = process.env.GMI_TOKEN; // nunca registres este valor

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

## 3. Inspecciona clasificaciones y analytics

```bash
curl "$GMI_HOST/api/v1/games/12/leaderboards" -H "Authorization: Bearer $GMI_TOKEN"
curl "$GMI_HOST/api/v1/games/12/analytics" -H "Authorization: Bearer $GMI_TOKEN"
```

`GET /api/v1/games/{game}/analytics` devuelve los totales por entorno, los
jugadores únicos, el número de clasificaciones, los vetos, la marca de tiempo
del último puntaje, una serie de 30 días y los recuentos por clasificación.

## 4. Lee puntajes (también juegos privados o con autenticación de jugador)

Con un token que tiene `scores:read` y acceso al juego (propietario o miembro
del equipo), la lista normal de puntajes funciona aunque el juego requiera
autenticación de jugador o la clasificación sea privada:

```bash
curl -G "$GMI_HOST/api/v1/scores" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  --data-urlencode "game=12" \
  --data-urlencode "leaderboard_id=42" \
  --data-urlencode "limit=25"
```

Sin el encabezado, el endpoint mantiene el comportamiento público: los juegos
con autenticación de jugador requieren un token de jugador y las clasificaciones
privadas requieren un hash del juego.

## 5. Operaciones de escritura (opcionales)

Los endpoints de escritura requieren el alcance de escritura correspondiente.
Funcionan para el propietario del juego o un administrador del equipo.

```bash
# Crea una clasificación (leaderboards:write)
curl -X POST "$GMI_HOST/api/v1/games/12/leaderboards" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"name":"Weekly","description":"Weekly best","is_private":false}'

# Envía o actualiza un puntaje para un jugador (scores:write, nombre de jugador simple)
curl -X POST "$GMI_HOST/api/v1/games/12/scores" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"player":"Player One","score":1337,"leaderboard_id":42,"env":"test"}'

# Elimina un puntaje (scores:write, confirmación explícita)
curl -X DELETE "$GMI_HOST/api/v1/games/12/scores/9001" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"confirm":"DELETE"}'
```

Las acciones destructivas requieren un valor `confirm` explícito (nombre del
juego, nombre de la clasificación o `DELETE`) y se escriben en el registro de
auditoría. Los tokens nunca devuelven el `client_secret` de un juego; léelo en
el panel cuando necesites configurar el cliente del juego.

## 6. Gestiona equipos (opcional)

La lectura de equipos requiere `teams:read`; la escritura requiere `teams:write`
y el rol de administrador del equipo. Los miembros del equipo pueden leer sus
equipos; solo los administradores pueden renombrar o eliminar un equipo y
añadir o quitar miembros.

```bash
# Lista tus equipos (teams:read)
curl "$GMI_HOST/api/v1/teams" -H "Authorization: Bearer $GMI_TOKEN"

# Crea un equipo (teams:write)
curl -X POST "$GMI_HOST/api/v1/teams" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"name":"Esports"}'

# Añade un miembro por Discord ID (teams:write)
curl -X POST "$GMI_HOST/api/v1/teams/7/members" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"discord_id":"123456789012345678","role":"member"}'

# Elimina un equipo (teams:write, confirm = nombre actual del equipo)
curl -X DELETE "$GMI_HOST/api/v1/teams/7" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"confirm":"Esports"}'
```

## 7. Renueva antes de la caducidad

Los tokens duran como máximo 90 días. Renueva desde la automatización con el
token actual:

```bash
curl -X POST "$GMI_HOST/api/v1/tokens/renew" \
  -H "Authorization: Bearer $GMI_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"expires_in_days":90,"revoke_previous":false}'
```

La respuesta contiene el nuevo `token` en claro una sola vez. Guárdalo, cambia
`GMI_TOKEN` al nuevo valor y deja caducar el token antiguo (o envía
`revoke_previous: true`). Si una petición devuelve `401 InvalidToken`, crea un
token nuevo en `/settings`.

## 8. Manejo de errores

- `401` / `403`: corrige o rota el token, o añade el alcance que falta.
- `429`: espera `Retry-After` segundos y reintenta con retroceso exponencial.
- `5xx` o `503`: reintenta con retroceso; las respuestas de mantenimiento
  incluyen `Retry-After`.
- `400`: no reintentes sin cambios; lee `message` y `code`.

Más detalles: [authentication.md](authentication.md), [tokens.md](tokens.md),
[errors.md](errors.md).
