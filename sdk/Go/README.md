# GMI Cloud SDK for Go

Go client for leaderboards, Discord player login and offline score sync. It
implements [`sdk/PROTOCOL.md`](../PROTOCOL.md) version 1.0.0 using only the Go
standard library.

- Go **1.21+**
- No third-party dependencies

## Install

The module is distributed as `dist/gmi-cloud-go-1.0.0.zip`. Copy the folder into
your project and use a local replacement; the module is not fetched from a remote
repository:

```bash
go mod edit -require github.com/gmicloud/sdk-go@v0.0.0
go mod edit -replace github.com/gmicloud/sdk-go=./sdk/Go
```

## Quick start

```go
package main

import (
    "context"
    "fmt"

    gmicloud "github.com/gmicloud/sdk-go"
)

func main() {
    cloud, err := gmicloud.New(gmicloud.Config{
        GameID: 123,
        Secret: "YOUR_GAME_SECRET",
        // Environment: "localhost" for local development
    })
    if err != nil {
        panic(err)
    }

    leaderboard := 30
    result := cloud.SendScore(context.Background(), gmicloud.ScoreOptions{
        LeaderboardID: &leaderboard,
        Score:         5000,
        Player:        "Harry",
    })
    if result.OK {
        fmt.Println(result.Data["position"])
    } else {
        fmt.Println(result.Error.Code, result.Error.Message)
    }
}
```

Read a leaderboard:

```go
limit := 10
result := cloud.GetScores(ctx, gmicloud.ListOptions{
    LeaderboardID: 30,
    Limit:         &limit,
})
for _, row := range result.Data["scores"].([]any) {
    fmt.Println(row)
}
```

The private-leaderboard hash is generated automatically.

## Player login

```go
session := cloud.Login(ctx, gmicloud.LoginOptions{})
if session.OK {
    fmt.Println("Logged in as", cloud.Username)
}
```

`Login` opens the Discord page and polls for up to three minutes. Set
`OpenBrowser: &falseValue` to handle the URL yourself. When logged in,
`SendScore` uses the stored username and token and ignores `Player`.

```go
cloud, _ := gmicloud.New(gmicloud.Config{
    GameID:    123,
    Secret:    "YOUR_GAME_SECRET",
    TokenPath: "./gmi_player.json",
})
if cloud.LoggedIn() {
    cloud.RestoreSession(ctx)
}
```

`TokenPath` stores `{token, username, user_id}` as **plain JSON**. Use the OS
keychain or launcher storage in production; never log the token.

```go
cloud.Logout(ctx)
```

## Offline queue

A submission that fails with a network error, `429` or `5xx` is queued in
memory. Flush it with:

```go
cloud.Sync(ctx, nil) // nil uses the internal queue
fmt.Println(len(cloud.Queue))
```

At most 20 operations are sent per request. Permanent failures are dropped.

## API

| Method | Description |
| --- | --- |
| `New(Config)` | Create the client |
| `SendScore(ctx, ScoreOptions)` | Submit a score |
| `GetScores(ctx, ListOptions)` | Read a leaderboard |
| `Login(ctx, LoginOptions)` | Browser login with polling |
| `RestoreSession(ctx)` | Validate the current token |
| `Logout(ctx)` | Server logout and local cleanup |
| `SaveToken(path)` / `LoadToken(path)` | Plain JSON session storage |
| `Sync(ctx, operations)` | Flush queued submissions |
| `Queue` | Pending operations |

Every call returns a `Response` with `OK`, `Status`, `Data` and `Error`; errors
have `Code`, `Message`, `Status` and `Retryable`.

## Tests

```bash
go test ./...
```

The tests rebuild the signatures from `sdk/spec/fixtures/` and do not need a
server.

## License

Same license as the GMI Cloud platform repository.
