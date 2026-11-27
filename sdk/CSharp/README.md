# GMI Cloud SDK for C# / .NET

.NET client for leaderboards, Discord player login and offline score sync. It
implements [`sdk/PROTOCOL.md`](../PROTOCOL.md) version 1.0.0.

- .NET **8.0**
- `HttpClient` and `System.Text.Json` only, no NuGet dependencies

This is the standalone .NET SDK. Unity games should use the UPM package in
[`sdk/Unity`](../Unity/README.md).

## Install

Download `dist/gmi-cloud-csharp-1.0.0.zip`, extract it and reference the project:

```bash
dotnet add reference ./gmi-cloud-csharp-1.0.0/GmiCloud/GmiCloud.csproj
```

You can also build `GmiCloud.csproj` and reference the resulting
`GmiCloud.dll`.

## Quick start

```csharp
using GmiCloud;

var cloud = new GmiCloudClient(123, "YOUR_GAME_SECRET");
// new GmiCloudClient(123, "YOUR_GAME_SECRET", "localhost") for local development

var result = await cloud.SendScoreAsync(5000, leaderboardId: 30, player: "Harry");
if (result.Ok)
{
    Console.WriteLine(result.Data["position"]);
}
else
{
    Console.WriteLine($"{result.Error?.Code}: {result.Error?.Message}");
}
```

Read a leaderboard:

```csharp
var result = await cloud.GetScoresAsync(30, limit: 10, page: 0);
var scores = result.Data["scores"]?.AsArray();
if (scores != null)
{
    foreach (var row in scores)
    {
        Console.WriteLine($"{row?["username"]}: {row?["score"]}");
    }
}
```

The private-leaderboard hash is generated automatically.

## Player login

```csharp
var session = await cloud.LoginAsync(); // opens Discord, polls for up to 3 min
if (session.Ok)
{
    Console.WriteLine($"Logged in as {cloud.Username}");
}
```

When logged in, `SendScoreAsync` uses the stored username and token and ignores
`player`.

```csharp
var cloud = new GmiCloudClient(123, "YOUR_GAME_SECRET");
cloud.LoadToken("./gmi_player.json");
if (cloud.LoggedIn)
{
    await cloud.RestoreSessionAsync();
}
```

`SaveToken` / `LoadToken` write `{token, username, user_id}` as **plain JSON**.
Use the OS keychain or launcher storage in production; never log the token.

```csharp
await cloud.LogoutAsync();
```

## Offline queue

A submission that fails with a network error, `429` or `5xx` is queued in
memory. Flush it with:

```csharp
await cloud.SyncAsync();      // or cloud.FlushQueueAsync()
Console.WriteLine(cloud.QueuedOperations);
```

At most 20 operations are sent per request. Permanent failures are dropped.

## API

| Method | Description |
| --- | --- |
| `new GmiCloudClient(gameId, secret, environment)` | Create the client |
| `SendScoreAsync(score, leaderboardId, player, ...)` | Submit a score |
| `GetScoresAsync(leaderboardId, limit, page, ...)` | Read a leaderboard |
| `LoginAsync()` | Browser login with polling |
| `RestoreSessionAsync()` | Validate the current token |
| `LogoutAsync()` | Server logout and local cleanup |
| `SaveToken(path)` / `LoadToken(path)` | Plain JSON session storage |
| `SyncAsync(operations?)` / `FlushQueueAsync()` | Flush queued submissions |
| `QueuedOperations` | Number of pending operations |

Every call returns `GmiResponse` with `Ok`, `Status`, `Data` and `Error`; errors
have `Code`, `Message`, `Status` and `Retryable`.

## Tests

```bash
dotnet run --project tests
```

The tests rebuild the signatures from `sdk/spec/fixtures/` and do not need a
server.

## License

Same license as the GMI Cloud platform repository.
