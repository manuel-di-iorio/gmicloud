/// @func gmi_player_storage_delete(opts)
/// @desc Delete a Player Storage key for the logged-in player (or opts.token).
/// @example gmi_player_storage_delete({ key: "settings", on_success: function(data) { show_debug_message("deleted"); }, on_error: function(err) { show_debug_message(string(err)); } })
/// @arg {struct} opts
function gmi_player_storage_delete(opts = {}) {
	var _token = variable_struct_exists(opts, "token") ? opts.token : undefined;
	if (is_undefined(_token) && global.GMI_PLAYER_LOGGED) _token = global.GMI_PLAYER_TOKEN;
	if (is_undefined(_token)) {
		if (variable_struct_exists(opts, "on_error")) opts.on_error({ status: 400, code: "AuthenticationRequired", message: "Player token required" });
		return;
	}
	if (!variable_struct_exists(opts, "key")) {
		if (variable_struct_exists(opts, "on_error")) opts.on_error({ status: 400, code: "ValidationError", message: "key is required" });
		return;
	}

	var _key = string(opts.key);
	var _confirm = variable_struct_exists(opts, "confirm") ? string(opts.confirm) : _key;
	var _path = "player?game=" + string(global.GMI_GAME_CLIENT_ID) + "&key=" + _key + "&confirm=" + _confirm + "&token=" + __gmi_storage_token_query(_token);

	__gmi_storage_request("DELETE", _path, undefined, undefined, opts);
}
