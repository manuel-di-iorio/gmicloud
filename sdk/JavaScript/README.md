# GMI Cloud SDK for JavaScript (browser)

Browser-only SDK for GMI Cloud leaderboards, Discord player login and score sync.
It has no dependencies and is distributed as a single UMD file: use it with a
normal `<script>` tag and the global `GmiCloud` class.

## Requirements

- A modern browser with `fetch`, Web Crypto (`crypto.subtle`), `TextEncoder` and
  `AbortController`.
- HTTPS in production (Web Crypto and most browser APIs require a secure
  context). `http://localhost` is also a secure context for local development.
- CORS is enabled on the GMI Cloud API. No cookies or credentials are sent.

## Install

Download `gmi-cloud-javascript-1.0.0.zip`, extract it and include the source file:

```html
<script src="gmi-cloud.js"></script>
<script>
  const cloud = new GmiCloud(123, "YOUR_GAME_SECRET");

  cloud.sendScore({
    leaderboardId: 42,
    score: 1337,
    player: "~~~",
    tags: "weekly",
  }).then((result) => {
    console.log(result.ok, result.data);
  });
</script>
```

There is no npm registry publication for this package. For a bundler, install
the extracted folder locally (`npm install ./gmi-cloud-javascript-1.0.0`) and
import it with `require("gmi-cloud-browser")`; the browser global is the
simplest option for a plain HTML page.

## API

```js
const cloud = new GmiCloud({
  gameId: 123,
  secret: "YOUR_GAME_SECRET",
  environment: "production", // or "localhost"
});
```

| Method | Description |
| --- | --- |
| `sendScore({ score, leaderboardId, player, tags, insertMode, data, env, token })` | Submit a score. A retryable failure is queued in memory. |
| `getScores({ leaderboardId, page, limit, order, tags, startTime, endTime, player, includePlayer, env, token })` | Read a leaderboard. |
| `login({ openBrowser, pollInterval, maxPolls })` | Start Discord login and poll until completed. Opens a popup by default. |
| `restoreSession()` | Validate the stored token with the server. |
| `logout()` | Clear the local session and call the logout endpoint. |
| `sync(operations?)` / `flushQueue()` | Send queued operations. |
| `queuedOperations` | Number of in-memory operations waiting for sync. |
| `loggedIn` | Whether a player token is loaded. |
| `saveToken()` / `loadToken()` / `clearToken()` | Manage the browser-stored session. |
| `lastLoginUrl` | The Discord URL created by `login()`; useful when popups are blocked. |

Login example:

```js
const result = await cloud.login();
if (!result.ok) {
  // If the popup was blocked, open cloud.lastLoginUrl in a new tab.
  console.error(cloud.lastLoginUrl);
}
```

The login request opens Discord in a new tab/window and polls the API for up to
3 minutes. To control the popup yourself, pass `{ openBrowser: false }` and open
`cloud.lastLoginUrl` manually.

## Session storage

By default the encrypted player token returned by the API is saved as JSON in
`localStorage` under `gmi_cloud_player`. This survives page reloads but is
readable by JavaScript on the same origin, so any XSS vulnerability can expose
it. Use `sessionStorage` or memory-only storage when appropriate:

```js
const cloud = new GmiCloud({
  gameId: 123,
  secret: "YOUR_GAME_SECRET",
  storage: window.sessionStorage, // or false for memory-only
});
```

Never log the token or put it in analytics. The SDK itself does not use
cookies or `credentials`, so CORS requests work with the public `*` policy.

## Offline queue

Failed score submissions with retryable errors (`NetworkError`, `429`, `5xx`,
`RateLimitExceeded`, `MaintenanceMode`) are kept in memory and retried by
`sync()` / `flushQueue()`. The queue is intentionally not persisted: a page
reload discards it. To avoid losing scores, persist the queue in your game's
own storage and pass it to `sync(operations)`.

`sync()` uses a `text/plain` request body so the browser sends a CORS-simple
request; `sync.php` parses the raw JSON body. Other endpoints use form-encoded
or empty bodies.

## Protocol helpers

The global `GmiCloudSDK` object (and the CommonJS module) exports the pure
helpers for tests and advanced use:

```js
const hash = await GmiCloudSDK.buildListHash(secret, 123, 42);
const request = await GmiCloudSDK.buildScoreRequest(secret, 123, 42, "weekly", 1337, "~~~");
```

`sha1Hex` and the request builders are asynchronous because browsers expose
SHA-1 through Web Crypto. Protocol version: `1.0.0`.

## Development

The browser SDK has the same protocol fixtures as the other SDKs:

```bash
node test/protocol.test.js
```

The tests require Node 20+ with Web Crypto support; they also verify the UMD
global path used by a plain `<script>` tag.

## License

MIT
