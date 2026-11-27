package com.gmicloud;

import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;

/** Run with: java -cp target/classes:target/test-classes com.gmicloud.ProtocolTest */
public final class ProtocolTest {
    private ProtocolTest() {
    }

    public static void main(String[] args) {
        Protocol.ScoreRequest submit =
                Protocol.buildScoreRequest("test-secret", 1, 42, "weekly", 1337.0, "~~~");
        check("game=1&leaderboard_id=42&tags=weekly&score=1337&player=fn5+".equals(submit.signed),
                "canonical string");
        check("14c813033498f4ec178c57e5cefb5feb6b69935a".equals(submit.hash), "score hash");
        check(("game=1&leaderboard_id=42&tags=weekly&score=1337&player=fn5%2B"
                + "&hash=14c813033498f4ec178c57e5cefb5feb6b69935a").equals(submit.body), "form body");
        check("fn5+".equals(submit.playerBase64), "player Base64");

        check("da2b50c191ddce85c1793d60ca3423b52db5205c".equals(Protocol.buildListHash("test-secret", 1, 42)),
                "list hash");

        Protocol.ScoreRequest sync = Protocol.buildScoreRequest("test-secret", 1, 42, null, 1337.0, "~~~");
        check("game=1&leaderboard_id=42&score=1337&player=fn5+".equals(sync.signed), "sync canonical string");
        check("114618ce57e015fe58591bfcd33514d3b8180c7f".equals(sync.hash), "sync hash");

        check("fn5+".equals(Protocol.base64Encode("~~~")), "Base64");
        check("UGxheWVyIE9uZQ==".equals(Protocol.base64Encode("Player One")), "Base64 padding");
        check("fn5%2B".equals(Protocol.percentEncode("fn5+")), "plus encoding");
        check("UGxheWVyIE9uZQ%3D%3D".equals(Protocol.percentEncode("UGxheWVyIE9uZQ==")), "padding encoding");
        check("1337".equals(Protocol.formatScore(1337.0)), "integral score");
        check("12.5".equals(Protocol.formatScore(12.5)), "decimal score");

        Map<String, Object> parsed = Json.parseObject(
                "{\"status\":200,\"scores\":[{\"username\":\"Harry\",\"score\":5000}],\"name\":\"A\\\"B\"}");
        check(((Number) parsed.get("status")).intValue() == 200, "JSON object");
        List<?> scores = (List<?>) parsed.get("scores");
        check(scores.size() == 1, "JSON array");
        check("Harry".equals(((Map<?, ?>) scores.get(0)).get("username")), "JSON nested object");
        check("A\"B".equals(parsed.get("name")), "JSON string escape");

        Map<String, Object> payload = new LinkedHashMap<String, Object>();
        payload.put("score", 5000.0);
        payload.put("player", "fn5+");
        String serialized = Json.stringify(payload);
        check(serialized.contains("\"score\":5000"), "integral numbers are serialized without decimals");
        check(Json.parseObject(serialized).get("player").equals("fn5+"), "JSON round trip");

        System.out.println("Java protocol checks passed");
    }

    private static void check(boolean condition, String label) {
        if (!condition) {
            throw new IllegalStateException("check failed: " + label);
        }
    }
}
