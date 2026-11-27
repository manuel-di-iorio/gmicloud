extends Node

## GMI Cloud autoload: leaderboards, player login and offline score queue.
## Install the addon, then either enable the plugin (it registers this autoload)
## or add `GmiCloud="*res://addons/gmi_cloud/gmi_cloud.gd"` to [autoload].

signal login_completed(success: bool, username: String)
signal logged_out()
signal score_sent(result: Dictionary)
signal scores_received(result: Dictionary)
signal sync_flushed(results: Array)
signal request_failed(error: Dictionary)

const Protocol = preload("res://addons/gmi_cloud/gmi_protocol.gd")

const PRODUCTION_HOST := "https://gmicloud.altervista.org"
const LOCALHOST_HOST := "http://localhost:8080"
const TOKEN_FILE := "user://gmi_player.dat"
const TOKEN_KEY_FILE := "user://gmi_cloud.key"
const QUEUE_FILE := "user://gmi_cloud_queue.dat"
const POLL_INTERVAL := 3.0
const POLL_MAX := 60
const FLUSH_INTERVAL := 15.0
const HTTP_TIMEOUT := 15.0
const HTTP_RETRIES := 2

var player_logged_in := false
var player_token := ""
var player_username := ""
var player_user_id := 0
var game_id := 0

var _secret := ""
var _api_host := ""
var _auth_host := ""
var _initialized := false
var _queue: Array = []
var _flushing := false
var _flush_timer: Timer


func gmi_init(p_game_id: int, p_game_secret: String, environment: String = "production") -> void:
	game_id = p_game_id
	_secret = p_game_secret
	var host := LOCALHOST_HOST if environment == "localhost" else PRODUCTION_HOST
	_api_host = host
	_auth_host = host + "/player-auth"
	_initialized = true

	_load_queue()
	_start_flush_timer()

	if _restore_saved_token():
		player_logged_in = true
		gmi_restore_session()

	if not _queue.is_empty():
		gmi_sync_flush()


func gmi_init_from_config(config: GmiCloudConfig) -> void:
	gmi_init(config.game_id, config.game_secret, config.environment)


## Send a score. Returns {ok, status, data, error}; `data` is the server response.
## Options: leaderboard_id, score, player, tags, insertMode, data, env.
func gmi_scores_send(opts: Dictionary = {}) -> Dictionary:
	if not _initialized:
		return _fail("NotInitialized", "Call GmiCloud.gmi_init() before sending scores.")

	var player_name := str(opts.get("player", ""))
	if player_logged_in:
		player_name = player_username

	var request := Protocol.build_score_request(
		_secret,
		game_id,
		opts.get("leaderboard_id"),
		opts.get("tags"),
		opts.get("score", 0),
		player_name
	)

	var body: String = request.body
	for key in ["insertMode", "data", "env"]:
		if opts.has(key) and str(opts[key]) != "":
			body += "&%s=%s" % [key, Protocol.percent_encode(str(opts[key]))]
	if player_logged_in:
		body += "&token=" + Protocol.percent_encode(player_token)

	var response := await _request_with_retry(
		_api_host + "/api/v1/scores/add.php",
		HTTPClient.METHOD_POST,
		body,
		"application/x-www-form-urlencoded"
	)

	if response.ok:
		score_sent.emit(response.data)
	else:
		request_failed.emit(response.error)
		if response.error.get("retryable", false):
			_enqueue_score(request, opts)
	return response


## Read a leaderboard. Options: leaderboard_id, page, limit, order, tags,
## player, includePlayer, startTime, endTime, env, token.
func gmi_scores_get_list(opts: Dictionary = {}) -> Dictionary:
	if not _initialized:
		return _fail("NotInitialized", "Call GmiCloud.gmi_init() before reading scores.")

	var leaderboard_id := int(opts.get("leaderboard_id", 0))
	var query := PackedStringArray()
	query.append("game=%d" % game_id)
	query.append("leaderboard_id=%d" % leaderboard_id)
	for key in ["page", "limit", "order", "tags", "startTime", "endTime", "env"]:
		if opts.has(key) and str(opts[key]) != "":
			query.append("%s=%s" % [key, Protocol.percent_encode(str(opts[key]))])

	if opts.has("player") and str(opts["player"]) != "":
		var player_value = opts["player"]
		if typeof(player_value) == TYPE_STRING:
			player_value = Protocol.base64_encode(player_value)
		query.append("player=" + Protocol.percent_encode(str(player_value)))
	if opts.has("includePlayer") and str(opts["includePlayer"]) != "":
		query.append("includePlayer=" + Protocol.percent_encode(Protocol.base64_encode(str(opts["includePlayer"]))))

	var token := str(opts.get("token", player_token if player_logged_in else ""))
	if not token.is_empty():
		query.append("token=" + Protocol.percent_encode(token))

	query.append("hash=" + Protocol.build_list_hash(_secret, game_id, leaderboard_id))

	var url := _api_host + "/api/v1/scores/list.php?" + "&".join(query)
	var response := await _request_with_retry(url, HTTPClient.METHOD_GET, "", "")
	if response.ok:
		scores_received.emit(response.data)
	else:
		request_failed.emit(response.error)
	return response


## Open the Discord login page in the browser and poll until the player logs in.
func gmi_login() -> Dictionary:
	if player_logged_in:
		return {"ok": true, "status": 200, "data": _session_data(), "error": {}}

	var start := await _request_with_retry(_auth_host + "/login-start.php", HTTPClient.METHOD_POST, "", "")
	if not start.ok:
		login_completed.emit(false, "")
		return start

	var session := str(start.data.get("session_token", ""))
	if session.is_empty():
		var missing := _fail("LoginError", "The server did not return a session token.")
		login_completed.emit(false, "")
		return missing

	OS.shell_open(_auth_host + "/discord/login.php?session=" + Protocol.percent_encode(session))

	for _attempt in range(POLL_MAX):
		await get_tree().create_timer(POLL_INTERVAL).timeout
		var poll := await _request(
			_auth_host + "/check-session.php?session=" + Protocol.percent_encode(session),
			HTTPClient.METHOD_GET,
			"",
			""
		)
		if poll.ok and bool(poll.data.get("logged", false)):
			player_token = str(poll.data.get("token", ""))
			player_username = str(poll.data.get("username", ""))
			player_user_id = int(poll.data.get("user_id", 0))
			player_logged_in = not player_token.is_empty()
			_save_token()
			login_completed.emit(player_logged_in, player_username)
			return {"ok": true, "status": poll.status, "data": _session_data(), "error": {}}
		if not poll.ok and not poll.error.get("retryable", false):
			login_completed.emit(false, "")
			return poll

	var timeout := _fail("LoginTimeout", "Login was not completed within 3 minutes.")
	login_completed.emit(false, "")
	return timeout


## Restore the saved token and validate it with the server.
func gmi_restore_session() -> Dictionary:
	if player_token.is_empty() and not _restore_saved_token():
		return _fail("NotLoggedIn", "No saved player token.")

	player_logged_in = true
	var url := _auth_host + "/check-token.php?token=" + Protocol.percent_encode(player_token)
	url += "&game=%d" % game_id
	var response := await _request(url, HTTPClient.METHOD_GET, "", "")
	if not response.ok:
		return response

	var data: Dictionary = response.data
	if not bool(data.get("valid", false)) or bool(data.get("is_banned", false)):
		clear_saved_token()
		logged_out.emit()
		return {"ok": true, "status": response.status, "data": {"valid": false}, "error": {}}

	player_token = str(data.get("token", player_token))
	player_username = str(data.get("username", player_username))
	player_user_id = int(data.get("user_id", player_user_id))
	player_logged_in = true
	_save_token()
	return {"ok": true, "status": response.status, "data": _session_data(), "error": {}}


func gmi_logout() -> Dictionary:
	var token := player_token
	clear_saved_token()
	logged_out.emit()
	if token.is_empty():
		return {"ok": true, "status": 200, "data": {}, "error": {}}
	return await _request(
		_api_host + "/api/v1/player-logout.php?token=" + Protocol.percent_encode(token),
		HTTPClient.METHOD_POST,
		"",
		""
	)


## Flush queued score submissions (max 20 per request).
func gmi_sync_flush() -> Dictionary:
	if _flushing:
		return {"ok": true, "status": 0, "data": {"results": [], "skipped": true}, "error": {}}
	if _queue.is_empty():
		return {"ok": true, "status": 0, "data": {"results": []}, "error": {}}

	_flushing = true
	var batch := _queue.slice(0, mini(Protocol.MAX_SYNC_BATCH, _queue.size()))
	var response := await _request_with_retry(
		_api_host + "/api/v1/sync.php",
		HTTPClient.METHOD_POST,
		JSON.stringify({"operations": batch}),
		"application/json"
	)
	_flushing = false

	if not response.ok:
		request_failed.emit(response.error)
		return response

	var results: Array = response.data.get("results", [])
	for entry in results:
		var status := str(entry.get("status", ""))
		var op_id := str(entry.get("op_id", ""))
		if status == "applied" or status == "duplicate":
			_remove_operation(op_id)
		elif not _error_is_retryable(str(entry.get("error", ""))):
			# Permanent failures (validation, hash) are dropped instead of retried forever.
			_remove_operation(op_id)
	_save_queue()
	sync_flushed.emit(results)
	return {"ok": true, "status": response.status, "data": {"results": results}, "error": {}}


## Forget the local player token without calling the server.
func clear_saved_token() -> void:
	player_logged_in = false
	player_token = ""
	player_username = ""
	player_user_id = 0
	if FileAccess.file_exists(TOKEN_FILE):
		DirAccess.remove_absolute(ProjectSettings.globalize_path(TOKEN_FILE))


func queued_operations() -> int:
	return _queue.size()


func _session_data() -> Dictionary:
	return {
		"token": player_token,
		"username": player_username,
		"user_id": player_user_id,
	}


func _enqueue_score(request: Dictionary, opts: Dictionary) -> void:
	var payload := {
		"game": game_id,
		"score": request.score_text,
		"player": request.player_base64,
		"hash": request.hash,
	}
	if opts.has("leaderboard_id") and opts["leaderboard_id"] != null:
		payload["leaderboard_id"] = int(opts["leaderboard_id"])
	if opts.has("tags") and str(opts["tags"]) != "":
		payload["tags"] = str(opts["tags"])
	for key in ["insertMode", "data", "env"]:
		if opts.has(key) and str(opts[key]) != "":
			payload[key] = str(opts[key])
	if player_logged_in:
		payload["token"] = player_token

	for entry in _queue:
		if entry.get("payload", {}).get("hash", "") == request.hash:
			return

	_queue.append({
		"op_id": _new_operation_id(),
		"type": "score.submit",
		"payload": payload,
	})
	_save_queue()


func _new_operation_id() -> String:
	return Crypto.new().generate_random_bytes(16).hex_encode()


func _remove_operation(op_id: String) -> void:
	if op_id.is_empty():
		return
	for index in range(_queue.size() - 1, -1, -1):
		if str(_queue[index].get("op_id", "")) == op_id:
			_queue.remove_at(index)


func _start_flush_timer() -> void:
	if _flush_timer == null:
		_flush_timer = Timer.new()
		_flush_timer.wait_time = FLUSH_INTERVAL
		_flush_timer.autostart = true
		_flush_timer.timeout.connect(_on_flush_timer)
		add_child(_flush_timer)
	else:
		_flush_timer.start()


func _on_flush_timer() -> void:
	if not _queue.is_empty():
		gmi_sync_flush()


func _request_with_retry(url: String, method: int, body: String, content_type: String) -> Dictionary:
	var response := {}
	for attempt in range(HTTP_RETRIES + 1):
		response = await _request(url, method, body, content_type)
		if response.ok or not response.error.get("retryable", false):
			return response
		await get_tree().create_timer(0.75 * pow(2, attempt)).timeout
	return response


func _request(url: String, method: int, body: String, content_type: String) -> Dictionary:
	var http := HTTPRequest.new()
	http.timeout = HTTP_TIMEOUT
	add_child(http)

	var headers := PackedStringArray(["Accept: application/json"])
	if not content_type.is_empty():
		headers.append("Content-Type: " + content_type)

	var started := http.request(url, headers, method, body)
	if started != OK:
		http.queue_free()
		return _fail("NetworkError", "Request could not be started (error %d)." % started, 0, true)

	var result: Array = await http.request_completed
	http.queue_free()

	var result_code: int = result[0]
	var status: int = result[1]
	var raw_body: PackedByteArray = result[3]
	var text := raw_body.get_string_from_utf8()

	if result_code != HTTPRequest.RESULT_SUCCESS:
		return _fail("NetworkError", "HTTP request failed (result %d)." % result_code, status, true)

	var parsed = JSON.parse_string(text)
	if typeof(parsed) != TYPE_DICTIONARY:
		return _fail("InvalidResponse", "The server did not return a JSON object.", status, status >= 500)

	var data: Dictionary = parsed
	var reported := int(data.get("status", status))
	if status >= 400 or reported >= 400:
		var code := str(data.get("code", "HttpError"))
		var message := str(data.get("message", "Request failed with status %d." % status))
		return {
			"ok": false,
			"status": status,
			"data": data,
			"error": {
				"code": code,
				"message": message,
				"status": status,
				"retryable": _error_is_retryable(code, status),
			},
		}

	return {"ok": true, "status": status, "data": data, "error": {}}


func _error_is_retryable(code: String, status: int = 0) -> bool:
	if status == 429 or status >= 500:
		return true
	return code in ["NetworkError", "RateLimitExceeded", "MaintenanceMode"]


func _fail(code: String, message: String, status: int = 0, retryable: bool = false) -> Dictionary:
	return {
		"ok": false,
		"status": status,
		"data": {},
		"error": {
			"code": code,
			"message": message,
			"status": status,
			"retryable": retryable,
		},
	}


func _passphrase() -> String:
	if FileAccess.file_exists(TOKEN_KEY_FILE):
		var existing := FileAccess.get_file_as_string(TOKEN_KEY_FILE).strip_edges()
		if not existing.is_empty():
			return existing
	var key := Crypto.new().generate_random_bytes(32).hex_encode()
	var file := FileAccess.open(TOKEN_KEY_FILE, FileAccess.WRITE)
	if file != null:
		file.store_string(key)
		file.close()
	return key


func _save_token() -> void:
	if player_token.is_empty():
		return
	var payload := JSON.stringify(_session_data())
	var file := FileAccess.open_encrypted_with_pass(TOKEN_FILE, FileAccess.WRITE, _passphrase())
	if file == null:
		push_warning("GmiCloud: cannot write " + TOKEN_FILE)
		return
	file.store_string(payload)
	file.close()


func _restore_saved_token() -> bool:
	if not FileAccess.file_exists(TOKEN_FILE):
		return false
	var file := FileAccess.open_encrypted_with_pass(TOKEN_FILE, FileAccess.READ, _passphrase())
	if file == null:
		clear_saved_token()
		return false
	var parsed = JSON.parse_string(file.get_as_text())
	file.close()
	if typeof(parsed) != TYPE_DICTIONARY:
		clear_saved_token()
		return false
	player_token = str(parsed.get("token", ""))
	player_username = str(parsed.get("username", ""))
	player_user_id = int(parsed.get("user_id", 0))
	return not player_token.is_empty()


func _save_queue() -> void:
	var file := FileAccess.open_encrypted_with_pass(QUEUE_FILE, FileAccess.WRITE, _passphrase())
	if file == null:
		push_warning("GmiCloud: cannot write " + QUEUE_FILE)
		return
	file.store_string(JSON.stringify(_queue))
	file.close()


func _load_queue() -> void:
	_queue = []
	if not FileAccess.file_exists(QUEUE_FILE):
		return
	var file := FileAccess.open_encrypted_with_pass(QUEUE_FILE, FileAccess.READ, _passphrase())
	if file == null:
		return
	var parsed = JSON.parse_string(file.get_as_text())
	file.close()
	if typeof(parsed) == TYPE_ARRAY:
		_queue = parsed
