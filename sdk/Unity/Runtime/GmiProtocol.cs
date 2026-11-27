using System;
using System.Globalization;
using System.Security.Cryptography;
using System.Text;

namespace GmiCloud
{
    /// <summary>Signed score request ready to be sent.</summary>
    public sealed class GmiScoreRequest
    {
        public string Signed { get; private set; }
        public string Hash { get; private set; }
        public string Body { get; private set; }
        public string ScoreText { get; private set; }
        public string PlayerBase64 { get; private set; }

        internal GmiScoreRequest(string signed, string hash, string body, string scoreText, string playerBase64)
        {
            Signed = signed;
            Hash = hash;
            Body = body;
            ScoreText = scoreText;
            PlayerBase64 = playerBase64;
        }
    }

    /// <summary>
    /// Pure implementation of sdk/PROTOCOL.md. It has no UnityEngine dependency so
    /// it can be tested outside Unity.
    /// </summary>
    public static class GmiProtocol
    {
        public const string Version = "1.0.0";
        public const int MaxSyncBatch = 20;

        public static string Base64Encode(string value)
        {
            return Convert.ToBase64String(Encoding.UTF8.GetBytes(value ?? string.Empty));
        }

        public static string PercentEncode(string value)
        {
            return Uri.EscapeDataString(value ?? string.Empty);
        }

        public static string FormatScore(long score)
        {
            return score.ToString(CultureInfo.InvariantCulture);
        }

        public static string FormatScore(double score)
        {
            if (Math.Abs(score) < 9007199254740992d && score == Math.Truncate(score))
            {
                return ((long)score).ToString(CultureInfo.InvariantCulture);
            }
            return score.ToString("R", CultureInfo.InvariantCulture);
        }

        public static string Sha1Hex(string value)
        {
            using (var sha1 = SHA1.Create())
            {
                var digest = sha1.ComputeHash(Encoding.UTF8.GetBytes(value));
                var builder = new StringBuilder(digest.Length * 2);
                foreach (var item in digest)
                {
                    builder.Append(item.ToString("x2", CultureInfo.InvariantCulture));
                }
                return builder.ToString();
            }
        }

        public static GmiScoreRequest BuildScoreRequest(
            string secret,
            int gameId,
            int? leaderboardId,
            string tags,
            long score,
            string playerName)
        {
            return Build(secret, gameId, leaderboardId, tags, FormatScore(score), playerName);
        }

        public static GmiScoreRequest BuildScoreRequest(
            string secret,
            int gameId,
            int? leaderboardId,
            string tags,
            double score,
            string playerName)
        {
            return Build(secret, gameId, leaderboardId, tags, FormatScore(score), playerName);
        }

        public static string BuildListHash(string secret, int gameId, int leaderboardId)
        {
            return Sha1Hex("game=" + gameId.ToString(CultureInfo.InvariantCulture) +
                           "&leaderboard_id=" + leaderboardId.ToString(CultureInfo.InvariantCulture) + secret);
        }

        private static GmiScoreRequest Build(
            string secret,
            int gameId,
            int? leaderboardId,
            string tags,
            string scoreText,
            string playerName)
        {
            var playerBase64 = Base64Encode(playerName);
            var signed = "game=" + gameId.ToString(CultureInfo.InvariantCulture);
            var form = signed;

            if (leaderboardId.HasValue)
            {
                var leaderboard = "&leaderboard_id=" + leaderboardId.Value.ToString(CultureInfo.InvariantCulture);
                signed += leaderboard;
                form += leaderboard;
            }

            if (!string.IsNullOrEmpty(tags))
            {
                signed += "&tags=" + tags;
                form += "&tags=" + PercentEncode(tags);
            }

            var scorePart = "&score=" + scoreText + "&player=";
            signed += scorePart + playerBase64;
            form += scorePart + PercentEncode(playerBase64);

            var hash = Sha1Hex(signed + secret);
            form += "&hash=" + hash;

            return new GmiScoreRequest(signed, hash, form, scoreText, playerBase64);
        }
    }
}
