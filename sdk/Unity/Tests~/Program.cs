using System;
using System.Collections.Generic;
using GmiCloud;

internal static class Program
{
    private static int _failures;

    private static void Check(bool condition, string label)
    {
        if (!condition)
        {
            Console.Error.WriteLine("FAIL: " + label);
            _failures++;
        }
    }

    private static int Main()
    {
        var publicRequest = GmiProtocol.BuildScoreRequest("test-secret", 1, 42, "weekly", 1337L, "~~~");
        Check(
            publicRequest.Body == "game=1&leaderboard_id=42&tags=weekly&score=1337&player=fn5%2B&hash=14c813033498f4ec178c57e5cefb5feb6b69935a",
            "public body");
        Check(publicRequest.Hash == "14c813033498f4ec178c57e5cefb5feb6b69935a", "public hash");

        var noLeaderboard = GmiProtocol.BuildScoreRequest("test-secret", 1, null, null, 900L, "Player One");
        Check(
            noLeaderboard.Body == "game=1&score=900&player=UGxheWVyIE9uZQ%3D%3D&hash=114b4f5416ebfec5100f79ef874a8e253b3af397",
            "no-leaderboard body");

        Check(
            GmiProtocol.BuildListHash("test-secret", 1, 42) == "da2b50c191ddce85c1793d60ca3423b52db5205c",
            "list hash");

        Check(GmiProtocol.FormatScore(5000.0) == "5000", "integer-valued double");
        Check(GmiProtocol.FormatScore(12.5) == "12.5", "fractional score");

        var parsed = GmiJson.ParseObject("{\"status\":200,\"logged\":true,\"user_id\":42,\"name\":\"a\\\"b\"}");
        Check(parsed != null && (long)parsed["user_id"] == 42, "json number");
        Check(parsed != null && (bool)parsed["logged"], "json bool");
        Check(parsed != null && (string)parsed["name"] == "a\"b", "json escape");
        Check(GmiJson.Serialize(new Dictionary<string, object> { { "ok", true }, { "n", 3 } }) == "{\"ok\":true,\"n\":3}", "json serialize");

        if (_failures > 0)
        {
            Console.Error.WriteLine(_failures + " check(s) failed");
            return 1;
        }
        Console.WriteLine("Unity protocol checks passed");
        return 0;
    }
}
