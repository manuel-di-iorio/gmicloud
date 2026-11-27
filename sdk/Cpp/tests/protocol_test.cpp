#include "gmi/protocol.hpp"

#include <iostream>
#include <stdexcept>
#include <string>

namespace {

void check(bool condition, const std::string& label) {
    if (!condition) {
        throw std::runtime_error("check failed: " + label);
    }
}

}  // namespace

int main() {
    const auto submit = gmi::buildScoreRequest("test-secret", 1, 42, "weekly", 1337.0, "~~~");
    check(submit.signedString ==
              "game=1&leaderboard_id=42&tags=weekly&score=1337&player=fn5+",
          "canonical string");
    check(submit.hash == "14c813033498f4ec178c57e5cefb5feb6b69935a", "score hash");
    check(submit.body ==
              "game=1&leaderboard_id=42&tags=weekly&score=1337&player=fn5%2B&hash="
              "14c813033498f4ec178c57e5cefb5feb6b69935a",
          "form body");
    check(submit.playerBase64 == "fn5+", "player Base64");

    check(gmi::buildListHash("test-secret", 1, 42) ==
              "da2b50c191ddce85c1793d60ca3423b52db5205c",
          "list hash");

    const auto sync = gmi::buildScoreRequest("test-secret", 1, 42, "", 1337.0, "~~~");
    check(sync.signedString == "game=1&leaderboard_id=42&score=1337&player=fn5+",
          "sync canonical string");
    check(sync.hash == "114618ce57e015fe58591bfcd33514d3b8180c7f", "sync hash");

    check(gmi::base64Encode("~~~") == "fn5+", "Base64");
    check(gmi::base64Encode("Player One") == "UGxheWVyIE9uZQ==", "Base64 with padding");
    check(gmi::percentEncode("fn5+") == "fn5%2B", "plus encoding");
    check(gmi::percentEncode("UGxheWVyIE9uZQ==") == "UGxheWVyIE9uZQ%3D%3D",
          "padding encoding");
    check(gmi::formatScore(1337.0) == "1337", "integral score formatting");
    check(gmi::formatScore(12.5) == "12.5", "decimal score formatting");

    std::cout << "C++ protocol checks passed\n";
    return 0;
}
