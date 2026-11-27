import base64
import json
import unittest
from pathlib import Path

from gmi_cloud import (
    build_list_hash,
    build_score_request,
    format_score,
    percent_encode,
)

FIXTURES = Path(__file__).resolve().parents[2] / "spec" / "fixtures"


def load(name):
    with (FIXTURES / name).open(encoding="utf-8") as handle:
        return json.load(handle)


class ProtocolTests(unittest.TestCase):
    def test_public_score_submission(self):
        fixture = load("submit_public.json")
        params = fixture["params"]
        request = build_score_request(
            fixture["secret"],
            params["game"],
            params["leaderboard_id"],
            params["tags"],
            params["score"],
            params["player"],
        )
        self.assertEqual(request.signed, fixture["canonical"])
        self.assertEqual(request.hash, fixture["hash"])
        self.assertEqual(request.body, fixture["body"])
        self.assertEqual(request.player_base64, params["player_base64"])
        self.assertIn("%2B", request.body)
        self.assertNotIn("player=fn5+&", request.body)

    def test_score_without_leaderboard_or_tags(self):
        request = build_score_request("test-secret", 1, None, "", 1337, "~~~")
        self.assertEqual(request.signed, "game=1&score=1337&player=fn5+")

    def test_integer_floats_are_not_signed_with_decimals(self):
        self.assertEqual(format_score(1337.0), "1337")
        self.assertEqual(format_score(12.5), "12.5")

    def test_private_list_hash(self):
        fixture = load("list_private.json")
        self.assertEqual(
            build_list_hash(fixture["secret"], fixture["params"]["game"], fixture["params"]["leaderboard_id"]),
            fixture["hash"],
        )
        self.assertIn("hash=" + fixture["hash"], fixture["query"])

    def test_sync_payloads(self):
        fixture = load("sync_batch.json")
        self.assertLessEqual(len(fixture["operations"]), fixture["max_operations"])
        ids = [operation["op_id"] for operation in fixture["operations"]]
        self.assertEqual(len(ids), len(set(ids)))
        for operation in fixture["operations"]:
            payload = operation["payload"]
            player_name = base64.b64decode(payload["player"]).decode("utf-8")
            request = build_score_request(
                fixture["secret"],
                payload["game"],
                payload.get("leaderboard_id"),
                payload.get("tags"),
                payload["score"],
                player_name,
            )
            self.assertEqual(request.signed, operation["canonical"])
            self.assertEqual(request.hash, payload["hash"])
            self.assertNotIn("%", payload["player"])

    def test_percent_encoding(self):
        self.assertEqual(percent_encode("fn5+"), "fn5%2B")
        self.assertEqual(percent_encode("UGxheWVyIE9uZQ=="), "UGxheWVyIE9uZQ%3D%3D")


if __name__ == "__main__":
    unittest.main()
