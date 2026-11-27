package gmicloud

import (
	"crypto/sha1"
	"encoding/base64"
	"encoding/hex"
	"encoding/json"
	"fmt"
	"net/url"
	"strconv"
	"strings"
)

const (
	ProtocolVersion = "1.0.0"
	MaxSyncBatch    = 20
)

// ScoreRequest is a signed score submission ready to be sent.
type ScoreRequest struct {
	Signed       string
	Hash         string
	Body         string
	ScoreText    string
	PlayerBase64 string
}

// Base64Encode returns standard Base64 (with padding) of the UTF-8 string.
func Base64Encode(value string) string {
	return base64.StdEncoding.EncodeToString([]byte(value))
}

// PercentEncode encodes application/x-www-form-urlencoded values. Plus signs
// in Base64 become %2B and are never treated as spaces.
func PercentEncode(value string) string {
	return url.QueryEscape(value)
}

// FormatScore formats a score exactly as it is signed: 1337, not 1337.0.
func FormatScore(value any) string {
	switch number := value.(type) {
	case nil:
		return "0"
	case int:
		return strconv.Itoa(number)
	case int8:
		return strconv.FormatInt(int64(number), 10)
	case int16:
		return strconv.FormatInt(int64(number), 10)
	case int32:
		return strconv.FormatInt(int64(number), 10)
	case int64:
		return strconv.FormatInt(number, 10)
	case uint:
		return strconv.FormatUint(uint64(number), 10)
	case uint64:
		return strconv.FormatUint(number, 10)
	case float32:
		return formatFloat(float64(number))
	case float64:
		return formatFloat(number)
	case json.Number:
		return number.String()
	case string:
		return number
	default:
		return fmt.Sprint(number)
	}
}

func formatFloat(value float64) string {
	if value == float64(int64(value)) {
		return strconv.FormatInt(int64(value), 10)
	}
	return strconv.FormatFloat(value, 'f', -1, 64)
}

// SHA1Hex returns the lowercase hexadecimal SHA-1 of the string.
func SHA1Hex(value string) string {
	sum := sha1.Sum([]byte(value))
	return hex.EncodeToString(sum[:])
}

// BuildScoreRequest builds the canonical string, hash and form body for
// POST /scores/add.php.
func BuildScoreRequest(secret string, gameID int, leaderboardID *int, tags string, score any, playerName string) ScoreRequest {
	scoreText := FormatScore(score)
	playerBase64 := Base64Encode(playerName)

	signed := fmt.Sprintf("game=%d", gameID)
	form := signed
	if leaderboardID != nil {
		part := fmt.Sprintf("&leaderboard_id=%d", *leaderboardID)
		signed += part
		form += part
	}
	if tags != "" {
		signed += "&tags=" + tags
		form += "&tags=" + PercentEncode(tags)
	}
	signed += "&score=" + scoreText + "&player=" + playerBase64
	form += "&score=" + scoreText + "&player=" + PercentEncode(playerBase64)

	hash := SHA1Hex(signed + secret)
	form += "&hash=" + hash
	return ScoreRequest{Signed: signed, Hash: hash, Body: form, ScoreText: scoreText, PlayerBase64: playerBase64}
}

// BuildListHash returns the hash required by private leaderboards.
func BuildListHash(secret string, gameID, leaderboardID int) string {
	canonical := fmt.Sprintf("game=%d&leaderboard_id=%d", gameID, leaderboardID)
	return SHA1Hex(canonical + secret)
}

func joinNonEmpty(values ...string) string {
	var parts []string
	for _, value := range values {
		if value != "" {
			parts = append(parts, value)
		}
	}
	return strings.Join(parts, "&")
}
