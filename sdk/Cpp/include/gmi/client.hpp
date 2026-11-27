#pragma once

#include "gmi/protocol.hpp"

#include <nlohmann/json.hpp>

#include <memory>
#include <optional>
#include <string>
#include <vector>

namespace gmi {

struct Error {
    std::string code;
    std::string message;
    long status = 0;
    bool retryable = false;
};

struct Response {
    bool ok = false;
    long status = 0;
    nlohmann::json data = nlohmann::json::object();
    Error error;
};

struct SyncOperation {
    std::string opId;
    std::string type = "score.submit";
    nlohmann::json payload = nlohmann::json::object();
};

struct ScoreOptions {
    std::optional<int> leaderboardId;
    double score = 0;
    std::string player;
    std::string tags;
    std::optional<std::string> insertMode;
    std::string data;
    std::optional<std::string> env;
    std::optional<std::string> token;
};

struct ListOptions {
    int leaderboardId = 0;
    std::optional<int> page;
    std::optional<int> limit;
    std::optional<std::string> order;
    std::optional<std::string> tags;
    std::optional<std::string> player;
    std::optional<std::string> includePlayer;
    std::optional<std::string> startTime;
    std::optional<std::string> endTime;
    std::optional<std::string> env;
    std::optional<std::string> token;
};

struct LoginOptions {
    bool openBrowser = true;
    int maxPolls = 60;
};

/// GMI Cloud client: leaderboards, Discord player login and offline score sync.
class Client {
public:
    Client(int gameId, std::string secret, std::string environment = "production");
    ~Client();
    Client(const Client&) = delete;
    Client& operator=(const Client&) = delete;

    Response sendScore(const ScoreOptions& options);
    Response getScores(const ListOptions& options);
    Response login(const LoginOptions& options = {});
    Response restoreSession();
    Response logout();
    Response sync(const std::vector<SyncOperation>& operations);
    Response flushQueue();

    bool loggedIn() const { return !token.empty(); }
    std::size_t queuedOperations() const { return queue.size(); }
    nlohmann::json sessionData() const;
    void clearToken();

    void setTokenPath(const std::string& path);
    bool saveToken(const std::string& path) const;
    bool loadToken(const std::string& path);

    int gameId;
    std::string secret;
    std::string token;
    std::string username;
    long long userId = 0;
    std::vector<SyncOperation> queue;

private:
    struct Impl;
    std::unique_ptr<Impl> impl_;

    std::string apiBase;
    std::string authBase;
    std::optional<std::string> tokenPath;

    Response requestWithRetry(
        const std::string& method,
        const std::string& url,
        const std::optional<std::string>& body,
        const std::optional<std::string>& contentType);
    Response request(
        const std::string& method,
        const std::string& url,
        const std::optional<std::string>& body,
        const std::optional<std::string>& contentType);

    void enqueue(const ScoreRequest& request, const ScoreOptions& options, const std::string& token);
    void removeOperation(const std::string& opId);
};

}  // namespace gmi
