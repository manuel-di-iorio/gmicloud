# GMI Cloud SDK for Java

Java client for leaderboards, Discord player login and offline score sync. It
implements [`sdk/PROTOCOL.md`](../PROTOCOL.md) version 1.0.0.

- Java **25 LTS+** (the current long-term-support release)
- No third-party dependencies (`HttpURLConnection`, SHA-1, Base64 and a small
  JSON parser are built in)

## Build

Download `dist/gmi-cloud-java-1.0.0.zip`, extract it and build the jar:

```bash
mvn package
```

The artifact is `target/gmi-cloud-1.0.0.jar`. Add it to the classpath of your
game or server. Without Maven:

```bash
javac -encoding UTF-8 --release 25 -d target/classes $(find src/main/java -name '*.java')
jar cf gmi-cloud-1.0.0.jar -C target/classes .
```

## Quick start

```java
import com.gmicloud.GmiCloud;
import com.gmicloud.Response;
import com.gmicloud.ScoreOptions;

GmiCloud cloud = new GmiCloud(123, "YOUR_GAME_SECRET");
// new GmiCloud(123, "YOUR_GAME_SECRET", "localhost") for local development

ScoreOptions options = new ScoreOptions();
options.leaderboardId = 30;
options.score = 5000;
options.player = "Harry";

Response result = cloud.sendScore(options);
if (result.ok) {
    System.out.println(result.data.get("position"));
} else {
    System.err.println(result.error.code + ": " + result.error.message);
}
```

Read a leaderboard:

```java
import com.gmicloud.ListOptions;

ListOptions options = new ListOptions();
options.leaderboardId = 30;
options.limit = 10;

Response result = cloud.getScores(options);
for (Object row : (java.util.List<?>) result.data.get("scores")) {
    System.out.println(row);
}
```

The private-leaderboard hash is generated automatically.

## Player login

```java
Response session = cloud.login(); // opens Discord, polls for up to 3 minutes
if (session.ok) {
    System.out.println("Logged in as " + cloud.getUsername());
}
```

When logged in, `sendScore` uses the stored username and token and ignores the
`player` option.

```java
GmiCloud cloud = new GmiCloud(123, "YOUR_GAME_SECRET");
cloud.setTokenPath("./gmi_player.json"); // loads an existing session
if (cloud.loggedIn()) {
    cloud.restoreSession();
}
```

`saveToken` / `loadToken` write `{token, username, user_id}` as **plain JSON**.
Use the OS keychain or launcher storage in production; never log the token.

```java
cloud.logout();
```

## Offline queue

A submission that fails with a network error, `429` or `5xx` is queued in
memory. Flush it with:

```java
cloud.flushQueue(); // same as cloud.sync(null)
System.out.println(cloud.queuedOperations());
```

At most 20 operations are sent per request. Permanent failures are dropped.

## API

| Method | Description |
| --- | --- |
| `new GmiCloud(gameId, secret, environment)` | Create the client |
| `sendScore(ScoreOptions)` | Submit a score |
| `getScores(ListOptions)` | Read a leaderboard |
| `login(LoginOptions)` | Browser login with polling |
| `restoreSession()` | Validate the current token |
| `logout()` | Server logout and local cleanup |
| `saveToken(path)` / `loadToken(path)` | Plain JSON session storage |
| `sync(operations)` / `flushQueue()` | Flush queued submissions |
| `queuedOperations()` | Number of pending operations |

Every call returns `Response` with `ok`, `status`, `data` and `error`; errors
have `code`, `message`, `status` and `retryable`.

The protocol helpers in `com.gmicloud.Protocol` (`buildScoreRequest`,
`buildListHash`, `sha1Hex`, `base64Encode`, `percentEncode`) can be used without
the HTTP client.

## Tests

From this directory:

```bash
javac -encoding UTF-8 --release 25 -d target/classes $(find src/main/java -name '*.java')
javac -encoding UTF-8 --release 25 -cp target/classes -d target/test-classes src/test/java/com/gmicloud/ProtocolTest.java
java -cp "target/classes:target/test-classes" com.gmicloud.ProtocolTest
```

The checks rebuild the signatures from the shared fixtures and do not need a
server.

## License

Same license as the GMI Cloud platform repository.
