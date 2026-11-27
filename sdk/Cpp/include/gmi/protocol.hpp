#pragma once

#include <optional>
#include <string>

namespace gmi {

inline constexpr const char* kProtocolVersion = "1.0.0";
inline constexpr int kMaxSyncBatch = 20;

/// Signed score submission ready to be sent.
struct ScoreRequest {
    std::string signedString;
    std::string hash;
    std::string body;
    std::string scoreText;
    std::string playerBase64;
};

/// Standard Base64 (with padding) of the UTF-8 string.
std::string base64Encode(const std::string& value);

/// application/x-www-form-urlencoded encoding (`+` becomes `%2B`).
std::string percentEncode(const std::string& value);

/// Format a score exactly as it is signed: 1337, not 1337.0.
std::string formatScore(double value);
std::string formatScore(long long value);

/// Lowercase hexadecimal SHA-1.
std::string sha1Hex(const std::string& value);

/// Build the canonical string, hash and form body for POST /scores/add.php.
ScoreRequest buildScoreRequest(
    const std::string& secret,
    int gameId,
    std::optional<int> leaderboardId,
    const std::string& tags,
    double score,
    const std::string& playerName);

/// Hash required by private leaderboards.
std::string buildListHash(const std::string& secret, int gameId, int leaderboardId);

}  // namespace gmi
