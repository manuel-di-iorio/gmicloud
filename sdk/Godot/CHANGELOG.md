# Changelog

## 1.0.0

- First public release of the Godot SDK.
- `GmiCloud` autoload with `gmi_init`, `gmi_scores_send`, `gmi_scores_get_list`,
  `gmi_login`, `gmi_logout`, `gmi_restore_session` and `gmi_sync_flush`.
- Encrypted token storage in `user://` with periodic `check-token.php` validation.
- Persistent offline queue with batches of 20 and 15 second flush interval.
- Implements `sdk/PROTOCOL.md` 1.0.0, including percent-encoded Base64 players.
