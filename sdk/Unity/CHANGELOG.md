# Changelog

## 1.0.0

- First public release of the Unity SDK.
- `GmiCloudClient` MonoBehaviour with send, list, login, token validation, logout
  and sync batch methods.
- `GmiCloudConfig` ScriptableObject and `GmiTokenStore` persistence: a JSON
  `GmiTokenData` payload encrypted with AES-256-CBC and authenticated with
  HMAC-SHA256 in `Application.persistentDataPath/gmi_player.dat` (no PlayerPrefs).
- Pure `GmiProtocol` and `GmiJson` helpers, testable outside Unity.
- Leaderboard sample and package manifest for Unity Package Manager.
