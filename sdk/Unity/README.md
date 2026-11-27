# GMI Cloud SDK for Unity

C# package for leaderboards, Discord player login and score sync.
It implements [`sdk/PROTOCOL.md`](../PROTOCOL.md) version 1.0.0.

- Unity **2021.3+**
- No external dependencies
- `GmiCloudClient` MonoBehaviour + `GmiCloudConfig` ScriptableObject

## Install

From the repository:

1. In Unity open **Window > Package Manager**.
2. Click **+ > Add package from disk...** and select `sdk/Unity/package.json`.
3. Import the **Leaderboard** sample from the package page.

Alternatively copy the `sdk/Unity` folder into your project's `Packages/` folder
and rename it to `cloud.gmi.sdk`.

## Setup

Create the config asset with **Assets > Create > GMI Cloud > Config**, set
`GameId`, `GameSecret` and `Environment` (`localhost` while developing, otherwise
`production`). Add the `GmiCloudClient` component to a GameObject and assign the
asset, or configure it from code:

```csharp
var client = gameObject.AddComponent<GmiCloudClient>();
client.Initialize(123, "YOUR_GAME_SECRET");
```

`Initialize` loads a saved player token, if present.

## Send a score

```csharp
client.SendScore(new GmiScoreOptions
{
    LeaderboardId = 30,
    Player = "Harry",
    Score = 5000,
}, response =>
{
    if (response.Ok)
        Debug.Log("Position: " + response.Data["position"]);
    else
        Debug.LogError(response.Error.Code + ": " + response.Error.Message);
});
```

When a player is logged in, the SDK signs with the authenticated username and adds
the token automatically.

## Read a leaderboard

```csharp
client.GetScores(new GmiListOptions { LeaderboardId = 30, Limit = 10 }, response =>
{
    if (!response.Ok) return;
    var scores = (List<object>)response.Data["scores"];
    foreach (Dictionary<string, object> row in scores)
        Debug.Log(row["username"] + ": " + row["score"]);
});
```

## Player login

```csharp
client.Login(response =>
{
    if (response.Ok) Debug.Log("Logged in as " + client.Username);
});
```

`Login` opens the Discord page with `Application.OpenURL`, polls every 3 seconds
for up to 3 minutes and stores the session automatically.
`ValidateToken()` checks a restored token with the server; `Logout()` clears it.

### Session storage

`GmiTokenStore` serializes a `[Serializable]` `GmiTokenData` object with
`JsonUtility.ToJson()`, encrypts the JSON with **AES-256-CBC** and authenticates
it with **HMAC-SHA256**. The result is written to
`Application.persistentDataPath/gmi_player.dat`; `PlayerPrefs` is not used.
The AES and MAC keys are derived from the device identifier and application id,
so the file is tied to the installation. If the file is missing, corrupt or
belongs to another device, `Load` returns `false` and the player logs in again.

This is comparable to GameMaker's `ds_map_secure_save`: it protects against
casual file reading and tampering, not against a determined attacker with access
to the device. Use a platform keystore for stronger protection.

## Sync

```csharp
client.Sync(new List<GmiSyncOperation>
{
    new GmiSyncOperation
    {
        OpId = System.Guid.NewGuid().ToString("N"),
        Payload = new Dictionary<string, object>
        {
            { "game", 123 },
            { "leaderboard_id", 30 },
            { "score", "5000" },
            { "player", GmiProtocol.Base64Encode("Harry") },
            { "hash", "..." },
        },
    },
}, response => { /* ... */ });
```

The caller owns persistence of pending operations; the SDK only sends the batch
(max 20 operations per request).

## API

| Method | Description |
| --- | --- |
| `Initialize(config)` / `Initialize(gameId, secret, env)` | Configure credentials |
| `SendScore(options, callback)` | Submit a score |
| `GetScores(options, callback)` | Read a leaderboard |
| `Login(callback)` | Browser login with polling |
| `ValidateToken(callback)` | Validate the saved token |
| `Logout(callback)` | Server logout and local cleanup |
| `Sync(operations, callback)` | Send a sync batch |
| `SetPlayer(token, username, userId)` / `ClearPlayer()` | Manage local player state |
| `GmiTokenStore.FilePath` | Encrypted session file path |

Every callback receives `GmiResponse` with `Ok`, `Status`, `Data`
(`Dictionary<string, object>`) and `Error` (`Code`, `Message`, `Status`,
`Retryable`).

## Signing rules

The hash is computed on the raw Base64 player name; the form body sends that
Base64 percent-encoded (`+` → `%2B`, `=` → `%3D`). `GmiProtocol` handles this and
has no Unity dependency.

## Tests

The pure protocol layer can be checked without Unity:

```bash
dotnet run --project sdk/Unity/Tests~
```

## License

Same license as the GMI Cloud platform repository.
