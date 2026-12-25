/// @func gmi_game_storage_delete(opts)
/// @desc Delete a Game Storage key. Requires an account API token with the storage:write scope.
/// @example gmi_game_storage_delete({ key: "season_config", token: "gmi_...", on_success: function(data) { show_debug_message("deleted"); }, on_error: function(err) { show_debug_message(string(err)); } })
/// @arg {struct} opts
function gmi_game_storage_delete(opts = {}) {
	var _token = variable_struct_exists(opts, "token") ? opts.token : undefined;
	if (is_undefined(_token)) {
		if (variable_struct_exists(opts, "on_error")) opts.on_error({ status: 400, code: "AuthenticationRequired", message: "API token required" });
		return;
	}
	if (!variable_struct_exists(opts, "key")) {
		if (variable_struct_exists(opts, "on_error")) opts.on_error({ status: 400, code: "ValidationError", message: "key is required" });
		return;
	}

	var _key = string(opts.key);
	var _confirm = variable_struct_exists(opts, "confirm") ? string(opts.confirm) : _key;
	var _path = "game?game=" + string(global.GMI_GAME_CLIENT_ID) + "&key=" + _key + "&confirm=" + _confirm;

	__gmi_storage_request("DELETE", _path, undefined, _token, opts);
}
