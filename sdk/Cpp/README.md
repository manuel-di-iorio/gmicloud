# GMI Cloud SDK for C++

C++17 library for leaderboards, Discord player login and offline score sync. It
implements [`sdk/PROTOCOL.md`](../PROTOCOL.md) version 1.0.0.

- C++ **17**
- `gmi_cloud`: SHA-1, Base64, percent-encoding and signing, no dependencies
- `gmi_cloud_http`: libcurl client + vendored [nlohmann/json](https://github.com/nlohmann/json)

This is the standalone C++ SDK. Unreal Engine games should use the plugin in
[`sdk/Unreal`](../Unreal/README.md).

## Build

Download `dist/gmi-cloud-cpp-1.0.0.zip` and use it with CMake:

```cmake
add_subdirectory(sdk/Cpp)
target_link_libraries(your_game PRIVATE gmi_cloud_http)
```

The HTTP client is built when CMake finds libcurl:

```bash
cmake -S sdk/Cpp -B build -DGMI_BUILD_CLIENT=ON
cmake --build build
ctest --test-dir build --output-on-failure
```

If libcurl is not available, set `-DGMI_BUILD_CLIENT=OFF` to build only the
protocol library.

## Quick start

```cpp
#include "gmi/client.hpp"

#include <iostream>

gmi::Client cloud(123, "YOUR_GAME_SECRET");
// gmi::Client cloud(123, "YOUR_GAME_SECRET", "localhost"); for local development

gmi::ScoreOptions options;
options.leaderboardId = 30;
options.score = 5000;
options.player = "Harry";

const gmi::Response result = cloud.sendScore(options);
if (result.ok) {
    std::cout << result.data["position"] << "\n";
} else {
    std::cerr << result.error.code << ": " << result.error.message << "\n";
}
```

Read a leaderboard:

```cpp
gmi::ListOptions list;
list.leaderboardId = 30;
list.limit = 10;

const gmi::Response result = cloud.getScores(list);
for (const auto& row : result.data["scores"]) {
    std::cout << row["username"] << ": " << row["score"] << "\n";
}
```

The private-leaderboard hash is generated automatically.

## Player login

```cpp
const gmi::Response session = cloud.login(); // opens Discord, polls up to 3 min
if (session.ok) {
    std::cout << "Logged in as " << cloud.username << "\n";
}
```

Set `gmi::LoginOptions{false}` to handle the URL yourself. When logged in,
`sendScore` uses the stored username and token and ignores `player`.

```cpp
gmi::Client cloud(123, "YOUR_GAME_SECRET");
cloud.setTokenPath("./gmi_player.json"); // loads an existing session
if (cloud.loggedIn()) {
    cloud.restoreSession();
}
```

Tokens are saved as **plain JSON**. Use the OS keychain or launcher storage in
production; never log the token.

```cpp
cloud.logout();
```

## Offline queue

A submission that fails with a network error, `429` or `5xx` is queued in
memory. Flush it with:

```cpp
cloud.flushQueue(); // same as cloud.sync({})
std::cout << cloud.queuedOperations() << "\n";
```

At most 20 operations are sent per request. Permanent failures are dropped.

## API

| Method | Description |
| --- | --- |
| `Client(gameId, secret, environment)` | Create the client |
| `sendScore(ScoreOptions)` | Submit a score |
| `getScores(ListOptions)` | Read a leaderboard |
| `login(LoginOptions)` | Browser login with polling |
| `restoreSession()` | Validate the current token |
| `logout()` | Server logout and local cleanup |
| `saveToken(path)` / `loadToken(path)` | Plain JSON session storage |
| `sync(operations)` / `flushQueue()` | Flush queued submissions |
| `queuedOperations()` | Number of pending operations |

Every call returns `gmi::Response` with `ok`, `status`, `data` and `error`.

The protocol symbols in `gmi/protocol.hpp` (`buildScoreRequest`,
`buildListHash`, `sha1Hex`, `base64Encode`, `percentEncode`) can be used
without libcurl.

## Tests

The protocol test has no dependencies:

```bash
g++ -std=c++17 -Iinclude src/protocol.cpp tests/protocol_test.cpp -o protocol_test
./protocol_test
```

or with CMake/CTest as shown above. The HTTP client is syntax-checked against
minimal curl stubs in `tests/stubs`; it is not linked in the default test.

## License

Same license as the GMI Cloud platform repository. nlohmann/json is MIT
licensed; its header is vendored in `third_party/`.
