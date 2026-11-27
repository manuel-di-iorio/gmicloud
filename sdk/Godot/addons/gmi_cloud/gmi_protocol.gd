extends RefCounted

## Pure helpers for the GMI Cloud protocol (see sdk/PROTOCOL.md).
## Keeping them static makes the signing rules testable without HTTP.

const PROTOCOL_VERSION := "1.0.0"
const MAX_SYNC_BATCH := 20


static func base64_encode(value: String) -> String:
	return Marshalls.utf8_to_base64(value)


static func percent_encode(value: String) -> String:
	return value.uri_encode()


static func format_score(value) -> String:
	if typeof(value) == TYPE_INT:
		return str(int(value))
	if typeof(value) == TYPE_FLOAT:
		var number: float = value
		if is_equal_approx(number, roundf(number)):
			return str(int(number))
		return str(number)
	return str(value)


static func hash_payload(secret: String, signed: String) -> String:
	return (signed + secret).sha1_text()


static func build_score_request(
	secret: String,
	game_id: int,
	leaderboard_id,
	tags,
	score,
	player_name: String
) -> Dictionary:
	var score_text := format_score(score)
	var player_b64 := base64_encode(player_name)

	var signed := "game=%d" % game_id
	var form := "game=%d" % game_id
	if leaderboard_id != null:
		signed += "&leaderboard_id=%d" % int(leaderboard_id)
		form += "&leaderboard_id=%d" % int(leaderboard_id)
	var tags_text := "" if tags == null else str(tags)
	if not tags_text.is_empty():
		signed += "&tags=%s" % tags_text
		form += "&tags=%s" % percent_encode(tags_text)
	signed += "&score=%s&player=%s" % [score_text, player_b64]
	form += "&score=%s&player=%s" % [score_text, percent_encode(player_b64)]

	var hash := hash_payload(secret, signed)
	form += "&hash=" + hash

	return {
		"signed": signed,
		"hash": hash,
		"body": form,
		"score_text": score_text,
		"player_base64": player_b64,
	}


static func build_list_hash(secret: String, game_id: int, leaderboard_id: int) -> String:
	return hash_payload(secret, "game=%d&leaderboard_id=%d" % [game_id, leaderboard_id])
