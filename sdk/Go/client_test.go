package gmicloud

import (
	"encoding/base64"
	"encoding/json"
	"os"
	"path/filepath"
	"testing"
)

func loadFixture(t *testing.T, name string) map[string]any {
	t.Helper()
	path := filepath.Join("..", "spec", "fixtures", name)
	bytes, err := os.ReadFile(path)
	if err != nil {
		t.Fatalf("read %s: %v", name, err)
	}
	var fixture map[string]any
	if err := json.Unmarshal(bytes, &fixture); err != nil {
		t.Fatalf("parse %s: %v", name, err)
	}
	return fixture
}

func TestPublicScoreSubmission(t *testing.T) {
	fixture := loadFixture(t, "submit_public.json")
	params := fixture["params"].(map[string]any)
	leaderboard := int(params["leaderboard_id"].(float64))
	request := BuildScoreRequest(
		fixture["secret"].(string),
		int(params["game"].(float64)),
		&leaderboard,
		params["tags"].(string),
		int(params["score"].(float64)),
		params["player"].(string),
	)
	if request.Signed != fixture["canonical"] {
		t.Fatalf("canonical: got %q", request.Signed)
	}
	if request.Hash != fixture["hash"] {
		t.Fatalf("hash: got %q", request.Hash)
	}
	if request.Body != fixture["body"] {
		t.Fatalf("body: got %q", request.Body)
	}
	if request.PlayerBase64 != params["player_base64"] {
		t.Fatalf("player Base64: got %q", request.PlayerBase64)
	}
	if !contains(request.Body, "%2B") {
		t.Fatal("plus must be percent-encoded in the form body")
	}
}

func TestFormatScore(t *testing.T) {
	if FormatScore(1337.0) != "1337" {
		t.Fatalf("integral float: %q", FormatScore(1337.0))
	}
	if FormatScore(12.5) != "12.5" {
		t.Fatalf("decimal: %q", FormatScore(12.5))
	}
}

func TestPrivateListHash(t *testing.T) {
	fixture := loadFixture(t, "list_private.json")
	params := fixture["params"].(map[string]any)
	hash := BuildListHash(
		fixture["secret"].(string),
		int(params["game"].(float64)),
		int(params["leaderboard_id"].(float64)),
	)
	if hash != fixture["hash"] {
		t.Fatalf("hash: got %q", hash)
	}
}

func TestSyncPayloads(t *testing.T) {
	fixture := loadFixture(t, "sync_batch.json")
	operations := fixture["operations"].([]any)
	if len(operations) > int(fixture["max_operations"].(float64)) {
		t.Fatal("batch over the limit")
	}
	seen := map[string]bool{}
	for _, raw := range operations {
		operation := raw.(map[string]any)
		id := operation["op_id"].(string)
		if seen[id] {
			t.Fatalf("duplicate op_id %s", id)
		}
		seen[id] = true
		payload := operation["payload"].(map[string]any)
		playerBytes, err := base64.StdEncoding.DecodeString(payload["player"].(string))
		if err != nil {
			t.Fatalf("player Base64: %v", err)
		}
		var leaderboard *int
		if value, ok := payload["leaderboard_id"].(float64); ok {
			number := int(value)
			leaderboard = &number
		}
		request := BuildScoreRequest(
			fixture["secret"].(string),
			int(payload["game"].(float64)),
			leaderboard,
			"",
			int(payload["score"].(float64)),
			string(playerBytes),
		)
		if request.Signed != operation["canonical"] {
			t.Fatalf("canonical: got %q", request.Signed)
		}
		if request.Hash != payload["hash"] {
			t.Fatalf("hash: got %q", request.Hash)
		}
		if contains(payload["player"].(string), "%") {
			t.Fatal("JSON payload must not percent-encode player")
		}
	}
}

func TestPercentEncoding(t *testing.T) {
	if PercentEncode("fn5+") != "fn5%2B" {
		t.Fatalf("plus: %q", PercentEncode("fn5+"))
	}
	if PercentEncode("UGxheWVyIE9uZQ==") != "UGxheWVyIE9uZQ%3D%3D" {
		t.Fatalf("padding: %q", PercentEncode("UGxheWVyIE9uZQ=="))
	}
}

func contains(value, substring string) bool {
	for index := 0; index+len(substring) <= len(value); index++ {
		if value[index:index+len(substring)] == substring {
			return true
		}
	}
	return false
}
