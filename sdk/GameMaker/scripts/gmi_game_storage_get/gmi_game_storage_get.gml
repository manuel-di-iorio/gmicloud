/// @func gmi_game_storage_get(opts)
/// @desc Read public Game Storage keys. Pass an account API token (storage:read) to read private keys too.
/// @example gmi_game_storage_get({ key: "season_config", on_success: function(data) { show_debug_message(string(data.items)); }, on_error: function(err) { show_debug_message(string(err)); } })
/// @arg {struct} opts
function gmi_game_storage_get(opts = {}) {
	var _key = variable_struct_exists(opts, "key") ? opts.key : undefined;
	var _token = variable_struct_exists(opts, "token") ? opts.token : undefined;

	var _path = "game?game=" + string(global.GMI_GAME_CLIENT_ID);
	if (!is_undefined(_key)) _path += "&key=" + string(_key);

	__gmi_storage_request("GET", _path, undefined, _token, opts);
}
