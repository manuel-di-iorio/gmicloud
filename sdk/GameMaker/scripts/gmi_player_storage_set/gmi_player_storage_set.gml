/// @func gmi_player_storage_set(opts)
/// @desc Create or update a Player Storage key for the logged-in player (or opts.token).
/// @example gmi_player_storage_set({ key: "settings", value: { music: 0.5, lang: "it" }, on_success: function(data) { show_debug_message(string(data.item)); }, on_error: function(err) { show_debug_message(string(err)); } })
/// @arg {struct} opts
function gmi_player_storage_set(opts = {}) {
	var _token = variable_struct_exists(opts, "token") ? opts.token : undefined;
	if (is_undefined(_token) && global.GMI_PLAYER_LOGGED) _token = global.GMI_PLAYER_TOKEN;
	if (is_undefined(_token)) {
		if (variable_struct_exists(opts, "on_error")) opts.on_error({ status: 400, code: "AuthenticationRequired", message: "Player token required" });
		return;
	}
	if (!variable_struct_exists(opts, "key") || !variable_struct_exists(opts, "value")) {
		if (variable_struct_exists(opts, "on_error")) opts.on_error({ status: 400, code: "ValidationError", message: "key and value are required" });
		return;
	}

	var _body = {
		game: global.GMI_GAME_CLIENT_ID,
		token: _token,
		key: opts.key,
		value: opts.value
	};

	__gmi_storage_request("PUT", "player", json_stringify(_body), undefined, opts);
}
