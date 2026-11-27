# GMI Cloud SDK for Rust

Rust client for leaderboards, Discord player login and offline score sync. It
implements [`sdk/PROTOCOL.md`](../PROTOCOL.md) version 1.0.0.

- Rust **1.70+**
- `protocol` layer has no dependencies
- `Client` uses [`ureq`](https://crates.io/crates/ureq) and `serde_json`
  (default feature `http`)

## Install

Download `dist/gmi-cloud-rust-1.0.0.zip`, extract it next to your project and
add a path dependency:

```toml
[dependencies]
gmi-cloud = { path = "../sdk/Rust" }
```

For protocol-only builds without HTTP dependencies:

```toml
gmi-cloud = { path = "../sdk/Rust", default-features = false }
```

## Quick start

```rust
use gmi_cloud::{Client, ScoreOptions};

let mut cloud = Client::new(123, "YOUR_GAME_SECRET", "production");
// "localhost" for local development

let result = cloud.send_score(ScoreOptions {
    leaderboard_id: Some(30),
    score: 5000.0,
    player: "Harry".to_string(),
    ..Default::default()
});
if result.ok {
    println!("{}", result.data["position"]);
} else if let Some(error) = result.error {
    eprintln!("{}: {}", error.code, error.message);
}
```

Read a leaderboard:

```rust
use gmi_cloud::ListOptions;

let result = cloud.get_scores(ListOptions {
    leaderboard_id: 30,
    limit: Some(10),
    ..Default::default()
});
for row in result.data["scores"].as_array().into_iter().flatten() {
    println!("{}: {}", row["username"], row["score"]);
}
```

The private-leaderboard hash is generated automatically.

## Player login

```rust
use gmi_cloud::LoginOptions;

let session = cloud.login(LoginOptions::default());
if session.ok {
    println!("Logged in as {}", cloud.username);
}
```

`login` opens the Discord page and polls for up to three minutes. Set
`open_browser: false` to handle the URL yourself. When logged in, `send_score`
uses the stored username and token and ignores `player`.

```rust
let mut cloud = Client::new(123, "YOUR_GAME_SECRET", "production")
    .with_token_path("./gmi_player.json");
if cloud.logged_in() {
    cloud.restore_session();
}
```

Tokens are saved as **plain JSON**. Use the OS keychain or launcher storage in
production; never log the token.

```rust
cloud.logout();
```

## Offline queue

A submission that fails with a network error, `429` or `5xx` is queued in
memory. Flush it with:

```rust
cloud.flush_queue(); // same as cloud.sync(None)
println!("{}", cloud.queued_operations());
```

At most 20 operations are sent per request. Permanent failures are dropped.

## API

| Method | Description |
| --- | --- |
| `Client::new(game_id, secret, environment)` | Create the client |
| `send_score(ScoreOptions)` | Submit a score |
| `get_scores(ListOptions)` | Read a leaderboard |
| `login(LoginOptions)` | Browser login with polling |
| `restore_session()` | Validate the current token |
| `logout()` | Server logout and local cleanup |
| `save_token(path)` / `load_token(path)` | Plain JSON session storage |
| `sync(operations)` / `flush_queue()` | Flush queued submissions |

The protocol module exports `build_score_request`, `build_list_hash`,
`base64_encode`, `percent_encode` and `sha1_hex` for custom transports.

## Tests

Protocol tests do not need network access:

```bash
cargo test --no-default-features
```

With the HTTP client:

```bash
cargo test
```

## License

Same license as the GMI Cloud platform repository.
