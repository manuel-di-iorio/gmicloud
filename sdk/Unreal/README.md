# GMI Cloud SDK for Unreal Engine

C++ plugin for leaderboards, Discord player login and score sync, available from
C++ through `UGMICloudSubsystem`. It implements [`sdk/PROTOCOL.md`](../PROTOCOL.md)
version 1.0.0.

- Unreal Engine **5.3+**
- Modules: `HTTP`, `Json` (built-in)
- No external dependencies

A complete C++ example is in [`Samples/GMICloudExampleGameMode.cpp`](Samples/GMICloudExampleGameMode.cpp).

## Install

1. Copy the `GMICloud` folder into your project's `Plugins/` directory
   (`YourGame/Plugins/GMICloud`).
2. Restart the editor and enable **GMI Cloud** in **Edit > Plugins**.
3. Configure the subsystem from C++ with `ConfigureWithCredentials`, or create a
   **GMI Cloud Config** data asset (**Content Browser > Add > Miscellaneous >
   Data Asset > GMICloudConfig**) and pass it to `Configure`.

## C++ setup

Call `ConfigureWithCredentials` once, for example in your Game Mode's `BeginPlay`:

```cpp
#include "Engine/GameInstance.h"
#include "GMICloudSubsystem.h"

UGMICloudSubsystem* Cloud = GetGameInstance()->GetSubsystem<UGMICloudSubsystem>();
Cloud->ConfigureWithCredentials(123, TEXT("YOUR_GAME_SECRET"), TEXT("localhost"));
```

For a config asset, use `Cloud->Configure(ConfigAsset)` instead.

`Configure` also loads the token saved in the `GMICloud_<gameId>` save slot.

## Send a score

`FGMICloudResponseDelegate` is a dynamic delegate, so bind it to a `UFUNCTION`
rather than a lambda:

```cpp
UFUNCTION()
void OnScoreResponse(const FGMICloudResponse& Response);

// In BeginPlay, after Configure:
FGMICloudResponseDelegate OnScore;
OnScore.BindDynamic(this, &AMyGameMode::OnScoreResponse);
Cloud->SendScore(30, 5000.0f, TEXT("Harry"), TEXT("weekly"), TEXT("higher"), OnScore);
```

```cpp
void AMyGameMode::OnScoreResponse(const FGMICloudResponse& Response)
{
    if (Response.bSuccess)
    {
        UE_LOG(LogTemp, Log, TEXT("Score body: %s"), *Response.Body);
    }
    else
    {
        UE_LOG(LogTemp, Error, TEXT("%s: %s"), *Response.ErrorCode, *Response.ErrorMessage);
    }
}
```

The response struct contains `Body` (raw JSON), `StatusCode`, `ErrorCode`,
`ErrorMessage` and `Retryable`. When a player is logged in, the subsystem signs
with the authenticated username and adds the token automatically.

## Read a leaderboard

```cpp
UFUNCTION()
void OnScoresResponse(const FGMICloudResponse& Response);

FGMICloudResponseDelegate OnScores;
OnScores.BindDynamic(this, &AMyGameMode::OnScoresResponse);
Cloud->GetScores(30, 10, 0, TEXT(""), OnScores);
```

`Response.Body` is the JSON leaderboard list.

## Player login

```cpp
UFUNCTION()
void OnLoginResponse(const FGMICloudResponse& Response);

FGMICloudResponseDelegate OnLogin;
OnLogin.BindDynamic(this, &AMyGameMode::OnLoginResponse);
Cloud->Login(OnLogin);
```

`Login` requests a session, opens the Discord page with the platform browser,
polls every 3 seconds for up to 3 minutes and saves the token in a `USaveGame`.
`ValidateToken` verifies a restored token; `Logout` clears the local player and
calls the logout endpoint.

The token is stored in a plain save file. For stronger protection, store it in
your platform's secure storage and restore it with `SetPlayer`.

## Sync

```cpp
UFUNCTION()
void OnSyncResponse(const FGMICloudResponse& Response);

TArray<FGMICloudSyncOperation> Operations;
FGMICloudSyncOperation Operation;
Operation.OpId = FGuid::NewGuid().ToString(EGuidFormats::Digits);
Operation.Type = TEXT("score.submit");
Operation.PayloadJson = TEXT("{\"game\":123,\"leaderboard_id\":30,\"score\":\"5000\",\"player\":\"SGFycnk=\",\"hash\":\"...\"}");
Operations.Add(Operation);

FGMICloudResponseDelegate OnSync;
OnSync.BindDynamic(this, &AMyGameMode::OnSyncResponse);
Cloud->SendSyncBatch(Operations, OnSync);
```

The caller owns persistence of pending operations; the SDK sends batches of up to
20 operations.

## API

| Method | Description |
| --- | --- |
| `Configure(Config)` / `ConfigureWithCredentials` | Set credentials and load the saved player |
| `SendScore` | Submit a score |
| `GetScores` | Read a leaderboard |
| `Login` | Browser login with polling |
| `ValidateToken` | Validate the saved token |
| `Logout` | Logout and clear the local player |
| `SendSyncBatch` | Send a sync batch |
| `SetPlayer` / `ClearPlayer` | Manage the local player |
| `IsLoggedIn` / `GetUsername` | Read player state |

Every async call takes `FGMICloudResponseDelegate` and returns an
`FGMICloudResponse`. `Body` is the raw server JSON; parse it with Unreal's
`FJsonSerializer` (or expose typed wrappers in your project).

## Signing rules

The hash is computed on the raw Base64 player name; the form body sends it
percent-encoded (`+` → `%2B`, `=` → `%3D`). `FGMICloudProtocol` implements the same
rules as the other SDKs.

## Build

The plugin builds with the project. If you use a source build of the engine, add
the plugin normally; no extra modules are required.

## License

Same license as the GMI Cloud platform repository.
