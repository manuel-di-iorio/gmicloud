/// @func gmi_scores_send(opts)
/// @desc Send a score to a game leaderboard.
/// @example gmi_scores_send({ leaderboard_id: 30, score: 5000 })
/// @arg {struct} opts
function gmi_scores_send(opts = {}) {
	var player = variable_struct_exists(opts, "player") ? opts.player : undefined;
	var points = opts.score;
	var leaderboard_id = opts.leaderboard_id;
	var insert_mode = variable_struct_exists(opts, "insertMode") ? opts.insertMode : "higher";
	var scoreData = variable_struct_exists(opts, "data") ? opts.data : undefined;
	var tags = variable_struct_exists(opts, "tags") ? opts.tags : undefined;
	var on_success = variable_struct_exists(opts, "on_success") ? opts.on_success : undefined;
	var on_error = variable_struct_exists(opts, "on_error") ? opts.on_error : undefined;

	var authToken = undefined;
	if (global.GMI_PLAYER_LOGGED) {
		authToken = global.GMI_PLAYER_TOKEN;
		player = global.GMI_PLAYER_USERNAME;
	}

	// The hash is computed on the raw Base64 value, but the form body must carry it
	// URL-encoded: a "+" in Base64 would otherwise be decoded as a space and the
	// server would rebuild a different hash.
	var player_b64 = base64_encode(is_undefined(player) ? "" : player);
	var signed = "game=" + string(global.GMI_GAME_CLIENT_ID);
	signed += "&leaderboard_id=" + string(leaderboard_id);
	if (!is_undefined(tags)) signed += "&tags=" + string(tags);
	signed += "&score=" + string(points) + "&player=" + player_b64;

	var hash = sha1_string_utf8(signed + global.GMI_GAME_CLIENT_SECRET);
	var player_encoded = string_replace_all(player_b64, "+", "%2B");
	player_encoded = string_replace_all(player_encoded, "/", "%2F");
	player_encoded = string_replace_all(player_encoded, "=", "%3D");
	var totalData = string_replace(signed, "&player=" + player_b64, "&player=" + player_encoded);
	totalData += "&hash=" + hash;

	if (!is_undefined(insert_mode)) totalData += "&insertMode=" + insert_mode;
	if (!is_undefined(scoreData)) totalData += "&data=" + scoreData;
	if (!is_undefined(authToken)) totalData += "&token=" + string_replace_all(string_replace_all(string_replace_all(authToken, "+", "%2B"), "/", "%2F"), "=", "%3D");

	if (global.GMI_LOGS) show_debug_message("[GMI] SendScore → POST /scores/add.php: " + totalData);

	var _req_id = http_post_string(global.GMI_ENDPOINT_HOST + "/scores/add.php", totalData);
	global.gmi_requests[$ string(_req_id)] = {
		on_success: on_success,
		on_error: on_error,
		fallback_payload: totalData,
		fallback_type: "score.submit"
	};
}
