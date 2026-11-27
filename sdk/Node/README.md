# GMI Cloud SDK for Node.js

Node.js client for leaderboards, Discord player login and offline score sync.
It implements [`sdk/PROTOCOL.md`](../PROTOCOL.md) version 1.0.0 with the Node.js
standard library only.

- Node.js **26.13.1+** (current LTS)
- No third-party dependencies

## Install

Download `dist/gmi-cloud-node-1.0.0.zip`, extract it and install the local
package:

```bash
npm install ./gmi-cloud-node-1.0.0
```

The package is not published on the npm registry. The example below requires the
extracted folder by relative path; keep `gmi-cloud-node-1.0.0` next to your
script or adjust the path. After `npm install`, `require('gmi-cloud')` also works
through `node_modules`.

The package declares Node.js `>=26.13.1` in `engines`.

## Quick start

```js
const { GmiCloud } = require('./gmi-cloud-node-1.0.0');

const cloud = new GmiCloud({ gameId: 123, secret: 'YOUR_GAME_SECRET' });
// environment: 'localhost' for local development

const result = await cloud.sendScore({ leaderboardId: 30, score: 5000, player: 'Harry' });
if (result.ok) {
  console.log(result.data.position, result.data.scoreAction);
} else {
  console.log(result.error.code, result.error.message);
}
```

Read a leaderboard:

```js
const result = await cloud.getScores({ leaderboardId: 30, limit: 10, page: 0 });
for (const row of result.data.scores || []) {
  console.log(row.username, row.score);
}
```

The private-leaderboard hash is generated automatically.

## Player login

```js
const session = await cloud.login(); // opens Discord, polls for up to 3 minutes
if (session.ok) console.log('Logged in as', cloud.username);
```

When logged in, `sendScore` uses the stored username and token and ignores the
`player` option.

```js
const cloud = new GmiCloud({
  gameId: 123,
  secret: 'YOUR_GAME_SECRET',
  tokenPath: './gmi_player.json',
});
if (cloud.loggedIn) await cloud.restoreSession();
```

`tokenPath` stores `{token, username, user_id}` as **plain JSON**. Use the OS
keychain or launcher storage in production; never log the token.

```js
await cloud.logout();
```

## Offline queue

A submission that fails with a network error, `429` or `5xx` is queued in
memory. Flush it with:

```js
await cloud.sync();       // or cloud.flushQueue()
console.log(cloud.queuedOperations);
```

At most 20 operations are sent per request. Permanent failures are dropped.

## API

| Method | Description |
| --- | --- |
| `new GmiCloud({ gameId, secret, environment, tokenPath })` | Create the client |
| `sendScore(options)` | Submit a score |
| `getScores(options)` | Read a leaderboard |
| `login(options)` | Browser login with polling |
| `restoreSession()` | Validate the current token |
| `logout()` | Server logout and local cleanup |
| `saveToken(path)` / `loadToken(path)` | Plain JSON session storage |
| `sync(operations?)` / `flushQueue()` | Flush queued submissions |
| `queuedOperations` | Number of pending operations |

Every async call resolves to `{ ok, status, data, error }`; errors have `code`,
`message`, `status` and `retryable`.

## Tests

```bash
npm test
```

The tests rebuild the signatures from `sdk/spec/fixtures/` and do not need a
server.

## License

Same license as the GMI Cloud platform repository.
