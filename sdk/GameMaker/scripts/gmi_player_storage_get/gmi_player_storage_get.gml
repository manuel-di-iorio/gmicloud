/// @func gmi_player_storage_get(opts)
/// @desc Read Player Storage keys for the logged-in player (or opts.token). Optional key filter.
/// @example gmi_player_storage_get({ on_success: function(data) { show_debug_message(string(data.items)); }, on_error: function(err) { show_debug_message(string(err)); } })
/// @arg {struct} opts
function gmi_player_storage_get(opts = {}) {
	var _token = variable_struct_exists(opts, "token") ? opts.token : undefined;
	if (is_undefined(_token) && global.GMI_PLAYER_LOGGED) _token = global.GMI_PLAYER_TOKEN;
	if (is_undefined(_token)) {
		if (variable_struct_exists(opts, "on_error")) opts.on_error({ status: 400, code: "AuthenticationRequired", message: "Player token required" });
		return;
	}

	var _path = "player?game=" + string(global.GMI_GAME_CLIENT_ID) + "&token=" + __gmi_storage_token_query(_token);
	if (variable_struct_exists(opts, "key")) _path += "&key=" + string(opts.key);

	__gmi_storage_request("GET", _path, undefined, undefined, opts);
}
