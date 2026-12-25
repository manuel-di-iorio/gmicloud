/// @func gmi_game_storage_set(opts)
/// @desc Create or update a Game Storage key. Requires an account API token with the storage:write scope.
/// @example gmi_game_storage_set({ key: "season_config", value: { enabled: true }, is_public: true, token: "gmi_...", on_success: function(data) { show_debug_message(string(data.item)); }, on_error: function(err) { show_debug_message(string(err)); } })
/// @arg {struct} opts
function gmi_game_storage_set(opts = {}) {
	var _token = variable_struct_exists(opts, "token") ? opts.token : undefined;
	if (is_undefined(_token)) {
		if (variable_struct_exists(opts, "on_error")) opts.on_error({ status: 400, code: "AuthenticationRequired", message: "API token required" });
		return;
	}
	if (!variable_struct_exists(opts, "key") || !variable_struct_exists(opts, "value")) {
		if (variable_struct_exists(opts, "on_error")) opts.on_error({ status: 400, code: "ValidationError", message: "key and value are required" });
		return;
	}

	var _body = {
		game: global.GMI_GAME_CLIENT_ID,
		key: opts.key,
		value: opts.value
	};
	if (variable_struct_exists(opts, "is_public")) _body[$ "is_public"] = opts.is_public;

	__gmi_storage_request("PUT", "game", json_stringify(_body), _token, opts);
}
