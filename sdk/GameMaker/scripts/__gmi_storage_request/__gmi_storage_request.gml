/// @func __gmi_storage_request(method, path, body, bearer, opts)
/// @desc Internal helper for Storage API requests.
/// @internal
function __gmi_storage_request(_method, _path, _body, _bearer, _opts) {
	var _url = global.GMI_ENDPOINT_HOST + "/storage/" + _path;
	var _req_id;
	if (_method == "GET" && is_undefined(_bearer)) {
		_req_id = http_get(_url);
	} else {
		var _headers = ds_map_create();
		if (!is_undefined(_bearer)) {
			ds_map_add(_headers, "Authorization", "Bearer " + string(_bearer));
		}
		if (_method == "PUT") {
			ds_map_add(_headers, "Content-Type", "application/json");
		}
		_req_id = http_request(_url, _method, _headers, _method == "PUT" ? string(_body) : "");
		ds_map_destroy(_headers);
	}
	if (global.GMI_LOGS) show_debug_message("[GMI] Storage " + _method + " " + _path);
	global.gmi_requests[$ string(_req_id)] = {
		on_success: variable_struct_exists(_opts, "on_success") ? _opts.on_success : undefined,
		on_error: variable_struct_exists(_opts, "on_error") ? _opts.on_error : undefined
	};
	return _req_id;
}

/// @func __gmi_storage_token_query(token)
/// @desc Percent-encode the Base64 characters of a token for the query string.
/// @internal
function __gmi_storage_token_query(_token) {
	var _encoded = string(_token);
	_encoded = string_replace_all(_encoded, "+", "%2B");
	_encoded = string_replace_all(_encoded, "/", "%2F");
	_encoded = string_replace_all(_encoded, "=", "%3D");
	return _encoded;
}
