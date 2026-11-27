#include "gmi/protocol.hpp"

#include <array>
#include <cmath>
#include <cstdint>
#include <iomanip>
#include <sstream>
#include <vector>

namespace gmi {
namespace {

uint32_t rotateLeft(uint32_t value, int bits) {
    return (value << bits) | (value >> (32 - bits));
}

void processBlock(const uint8_t* block, std::array<uint32_t, 5>& state) {
    uint32_t words[80]{};
    for (int index = 0; index < 16; ++index) {
        words[index] = (static_cast<uint32_t>(block[index * 4]) << 24) |
                       (static_cast<uint32_t>(block[index * 4 + 1]) << 16) |
                       (static_cast<uint32_t>(block[index * 4 + 2]) << 8) |
                       static_cast<uint32_t>(block[index * 4 + 3]);
    }
    for (int index = 16; index < 80; ++index) {
        words[index] = rotateLeft(
            words[index - 3] ^ words[index - 8] ^ words[index - 14] ^ words[index - 16], 1);
    }

    uint32_t a = state[0];
    uint32_t b = state[1];
    uint32_t c = state[2];
    uint32_t d = state[3];
    uint32_t e = state[4];

    for (int index = 0; index < 80; ++index) {
        uint32_t f = 0;
        uint32_t k = 0;
        if (index < 20) {
            f = (b & c) | ((~b) & d);
            k = 0x5A827999u;
        } else if (index < 40) {
            f = b ^ c ^ d;
            k = 0x6ED9EBA1u;
        } else if (index < 60) {
            f = (b & c) | (b & d) | (c & d);
            k = 0x8F1BBCDCu;
        } else {
            f = b ^ c ^ d;
            k = 0xCA62C1D6u;
        }
        const uint32_t temp = rotateLeft(a, 5) + f + e + k + words[index];
        e = d;
        d = c;
        c = rotateLeft(b, 30);
        b = a;
        a = temp;
    }

    state[0] += a;
    state[1] += b;
    state[2] += c;
    state[3] += d;
    state[4] += e;
}

}  // namespace

std::string base64Encode(const std::string& value) {
    static constexpr char kTable[] =
        "ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+/";
    std::string out;
    out.reserve(((value.size() + 2) / 3) * 4);
    for (std::size_t index = 0; index < value.size(); index += 3) {
        const std::size_t remaining = value.size() - index;
        const uint32_t first = static_cast<uint8_t>(value[index]);
        const uint32_t second = remaining > 1 ? static_cast<uint8_t>(value[index + 1]) : 0;
        const uint32_t third = remaining > 2 ? static_cast<uint8_t>(value[index + 2]) : 0;
        const uint32_t triple = (first << 16) | (second << 8) | third;
        out.push_back(kTable[(triple >> 18) & 0x3F]);
        out.push_back(kTable[(triple >> 12) & 0x3F]);
        out.push_back(remaining > 1 ? kTable[(triple >> 6) & 0x3F] : '=');
        out.push_back(remaining > 2 ? kTable[triple & 0x3F] : '=');
    }
    return out;
}

std::string percentEncode(const std::string& value) {
    static constexpr char kHex[] = "0123456789ABCDEF";
    std::string out;
    out.reserve(value.size());
    for (const unsigned char byte : value) {
        const bool unreserved =
            (byte >= 'A' && byte <= 'Z') || (byte >= 'a' && byte <= 'z') ||
            (byte >= '0' && byte <= '9') || byte == '-' || byte == '.' || byte == '_' ||
            byte == '~';
        if (unreserved) {
            out.push_back(static_cast<char>(byte));
        } else {
            out.push_back('%');
            out.push_back(kHex[byte >> 4]);
            out.push_back(kHex[byte & 0x0F]);
        }
    }
    return out;
}

std::string formatScore(double value) {
    if (!std::isfinite(value)) {
        return "0";
    }
    if (std::floor(value) == value && std::fabs(value) < 9007199254740992.0) {
        return formatScore(static_cast<long long>(value));
    }
    std::ostringstream stream;
    stream << std::setprecision(15) << value;
    return stream.str();
}

std::string formatScore(long long value) { return std::to_string(value); }

std::string sha1Hex(const std::string& value) {
    std::array<uint32_t, 5> state{0x67452301u, 0xEFCDAB89u, 0x98BADCFEu, 0x10325476u, 0xC3D2E1F0u};
    std::vector<uint8_t> message(value.begin(), value.end());
    const uint64_t bitLength = static_cast<uint64_t>(message.size()) * 8;
    message.push_back(0x80);
    while (message.size() % 64 != 56) {
        message.push_back(0);
    }
    for (int shift = 56; shift >= 0; shift -= 8) {
        message.push_back(static_cast<uint8_t>((bitLength >> shift) & 0xFF));
    }
    for (std::size_t offset = 0; offset < message.size(); offset += 64) {
        processBlock(message.data() + offset, state);
    }

    std::ostringstream stream;
    stream << std::hex << std::setfill('0');
    for (const uint32_t word : state) {
        stream << std::setw(8) << word;
    }
    return stream.str();
}

ScoreRequest buildScoreRequest(
    const std::string& secret,
    int gameId,
    std::optional<int> leaderboardId,
    const std::string& tags,
    double score,
    const std::string& playerName) {
    const std::string scoreText = formatScore(score);
    const std::string playerBase64 = base64Encode(playerName);

    std::string signedString = "game=" + std::to_string(gameId);
    std::string form = signedString;
    if (leaderboardId.has_value()) {
        const std::string part = "&leaderboard_id=" + std::to_string(*leaderboardId);
        signedString += part;
        form += part;
    }
    if (!tags.empty()) {
        signedString += "&tags=" + tags;
        form += "&tags=" + percentEncode(tags);
    }
    signedString += "&score=" + scoreText + "&player=" + playerBase64;
    form += "&score=" + scoreText + "&player=" + percentEncode(playerBase64);

    const std::string hash = sha1Hex(signedString + secret);
    form += "&hash=" + hash;
    return ScoreRequest{signedString, hash, form, scoreText, playerBase64};
}

std::string buildListHash(const std::string& secret, int gameId, int leaderboardId) {
    return sha1Hex(
        "game=" + std::to_string(gameId) + "&leaderboard_id=" + std::to_string(leaderboardId) +
        secret);
}

}  // namespace gmi
