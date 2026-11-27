extends Node

## Minimal Godot sample for the GMI Cloud addon.
## Replace GAME_ID / GAME_SECRET / LEADERBOARD_ID with your game values.
## Run it against the local platform: start Apache on port 8080 and keep
## `environment` set to "localhost".

const GAME_ID := 1
const GAME_SECRET := "replace-with-your-secret"
const LEADERBOARD_ID := 42

var _status: Label
var _output: RichTextLabel


func _ready() -> void:
	_build_ui()
	GmiCloud.gmi_init(GAME_ID, GAME_SECRET, "localhost")
	GmiCloud.login_completed.connect(_on_login_completed)
	_refresh_status()


func _build_ui() -> void:
	var margin := MarginContainer.new()
	margin.set_anchors_and_offsets_preset(Control.PRESET_FULL_RECT)
	for side in ["margin_left", "margin_right", "margin_top", "margin_bottom"]:
		margin.add_theme_constant_override(side, 24)
	add_child(margin)

	var column := VBoxContainer.new()
	column.add_theme_constant_override("separation", 10)
	margin.add_child(column)

	var title := Label.new()
	title.text = "GMI Cloud - Godot sample"
	title.add_theme_font_size_override("font_size", 22)
	column.add_child(title)

	_status = Label.new()
	column.add_child(_status)

	var actions := HBoxContainer.new()
	actions.add_theme_constant_override("separation", 8)
	column.add_child(actions)
	actions.add_child(_action_button("Send score", _on_send_pressed))
	actions.add_child(_action_button("Leaderboard", _on_list_pressed))
	actions.add_child(_action_button("Login", _on_login_pressed))
	actions.add_child(_action_button("Logout", _on_logout_pressed))
	actions.add_child(_action_button("Flush queue", _on_flush_pressed))

	_output = RichTextLabel.new()
	_output.size_flags_vertical = Control.SIZE_EXPAND_FILL
	_output.scroll_following = true
	_output.custom_minimum_size = Vector2(0, 320)
	column.add_child(_output)


func _action_button(label: String, handler: Callable) -> Button:
	var button := Button.new()
	button.text = label
	button.pressed.connect(handler)
	return button


func _refresh_status() -> void:
	var player := GmiCloud.player_username if GmiCloud.player_logged_in else "guest"
	_status.text = "Player: %s | queued operations: %d" % [player, GmiCloud.queued_operations()]


func _log(message: String) -> void:
	_output.append_text(message + "\n")


func _on_send_pressed() -> void:
	_log("sending score...")
	var result: Dictionary = await GmiCloud.gmi_scores_send({
		"leaderboard_id": LEADERBOARD_ID,
		"player": "Harry",
		"score": randi_range(100, 5000),
	})
	if result.ok:
		_log("position: %s (action: %s)" % [result.data.get("position", "?"), result.data.get("scoreAction", "?")])
	else:
		_log("send failed: %s - %s" % [result.error.get("code", "?"), result.error.get("message", "")])
	_refresh_status()


func _on_list_pressed() -> void:
	_log("loading leaderboard...")
	var result: Dictionary = await GmiCloud.gmi_scores_get_list({
		"leaderboard_id": LEADERBOARD_ID,
		"limit": 10,
	})
	if not result.ok:
		_log("list failed: " + str(result.error))
		return
	var lines := PackedStringArray()
	for row in result.data.get("scores", []):
		lines.append("%s: %s" % [row.get("username", "?"), row.get("score", 0)])
	_log("leaderboard:\n" + "\n".join(lines))


func _on_login_pressed() -> void:
	_log("opening the Discord login page in your browser...")
	var result: Dictionary = await GmiCloud.gmi_login()
	if not result.ok:
		_log("login failed: " + str(result.error))
	_refresh_status()


func _on_logout_pressed() -> void:
	await GmiCloud.gmi_logout()
	_log("logged out.")
	_refresh_status()


func _on_flush_pressed() -> void:
	var result: Dictionary = await GmiCloud.gmi_sync_flush()
	_log("flush: " + str(result.data))
	_refresh_status()


func _on_login_completed(success: bool, username: String) -> void:
	_log("login completed: %s (%s)" % [str(success), username])
	_refresh_status()
