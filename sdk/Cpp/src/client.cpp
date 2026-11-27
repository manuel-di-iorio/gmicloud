#include "gmi/client.hpp"

#include <curl/curl.h>

#include <algorithm>
#include <chrono>
#include <cstdlib>
#include <fstream>
#include <random>
#include <sstream>
#include <thread>
#include <utility>

#ifdef _WIN32
#include <windows.h>
#endif

namespace gmi {
namespace {

constexpr const char* kProductionHost = "https://gmicloud.altervista.org";
constexpr const char* kLocalhostHost = "http://localhost:8080";
constexpr long kTimeoutSeconds = 15;

struct WriteBuffer {
    std::string data;
};

std::size_t writeCallback(char* pointer, std::size_t size, std::size_t count, void* userdata) {
    const std::size_t total = size * count;
    static_cast<WriteBuffer*>(userdata)->data.append(pointer, total);
    return total;
}

Response errorResponse(const std::string& code, const std::string& message, long status = 0,
                       bool retryable = false) {
    Response response;
    response.ok = false;
    response.status = status;
    response.error = Error{code, message, status, retryable};
    return response;
}

bool isRetryable(const std::string& code, long status) {
    return status == 429 || status >= 500 || code == "NetworkError" ||
           code == "RateLimitExceeded" || code == "MaintenanceMode";
}

std::string operationId() {
    static std::mt19937_64 generator{std::random_device{}()};
    std::ostringstream stream;
    stream << std::hex << generator() << generator();
    return stream.str();
}

void openBrowser(const std::string& url) {
#ifdef _WIN32
    ShellExecuteA(nullptr, "open", url.c_str(), nullptr, nullptr, SW_SHOWNORMAL);
#else
    const std::string command = "xdg-open '" + url + "' >/dev/null 2>&1 &";
    std::system(command.c_str());
#endif
}

}  // namespace

struct Client::Impl {
    CURL* curl = nullptr;

    Impl() {
        curl_global_init(CURL_GLOBAL_DEFAULT);
        curl = curl_easy_init();
    }

    ~Impl() {
        if (curl != nullptr) {
            curl_easy_cleanup(curl);
        }
        curl_global_cleanup();
    }
};

Client::Client(int game, std::string clientSecret, std::string environment)
    : gameId(game), secret(std::move(clientSecret)), impl_(std::make_unique<Impl>()) {
    const std::string host = environment == "localhost" ? kLocalhostHost : kProductionHost;
    apiBase = host + "/api/v1";
    authBase = host + "/player-auth";
}

Client::~Client() = default;

nlohmann::json Client::sessionData() const {
    return {{"token", token}, {"username", username}, {"user_id", userId}};
}

void Client::clearToken() {
    token.clear();
    username.clear();
    userId = 0;
}

void Client::setTokenPath(const std::string& path) {
    tokenPath = path;
    loadToken(path);
}

bool Client::saveToken(const std::string& path) const {
    if (token.empty()) {
        return false;
    }
    std::ofstream file(path, std::ios::binary | std::ios::trunc);
    if (!file) {
        return false;
    }
    file << sessionData().dump();
    return file.good();
}

bool Client::loadToken(const std::string& path) {
    std::ifstream file(path, std::ios::binary);
    if (!file) {
        return false;
    }
    try {
        const auto data = nlohmann::json::parse(file);
        token = data.value("token", "");
        username = data.value("username", "");
        userId = data.value("user_id", 0LL);
        return !token.empty();
    } catch (const nlohmann::json::exception&) {
        return false;
    }
}

Response Client::sendScore(const ScoreOptions& options) {
    const std::string playerName = loggedIn() && !options.token.has_value() ? username : options.player;
    const std::string tokenValue = options.token.value_or(token);
    const ScoreRequest request =
        buildScoreRequest(secret, gameId, options.leaderboardId, options.tags, options.score, playerName);

    std::string body = request.body;
    const std::pair<const char*, std::optional<std::string>> optionalFields[] = {
        {"insertMode", options.insertMode},
        {"data", options.data.empty() ? std::nullopt : std::optional<std::string>(options.data)},
        {"env", options.env},
    };
    for (const auto& [key, value] : optionalFields) {
        if (value.has_value() && !value->empty()) {
            body += "&" + std::string(key) + "=" + percentEncode(*value);
        }
    }
    if (!tokenValue.empty()) {
        body += "&token=" + percentEncode(tokenValue);
    }

    const Response response = requestWithRetry(
        "POST", apiBase + "/scores/add.php", body, "application/x-www-form-urlencoded");
    if (!response.ok && response.error.retryable) {
        enqueue(request, options, tokenValue);
    }
    return response;
}

Response Client::getScores(const ListOptions& options) {
    std::vector<std::string> query = {
        "game=" + std::to_string(gameId),
        "leaderboard_id=" + std::to_string(options.leaderboardId),
    };
    const std::pair<const char*, std::optional<std::string>> optionalFields[] = {
        {"page", options.page ? std::optional<std::string>(std::to_string(*options.page)) : std::nullopt},
        {"limit", options.limit ? std::optional<std::string>(std::to_string(*options.limit)) : std::nullopt},
        {"order", options.order},
        {"tags", options.tags},
        {"startTime", options.startTime},
        {"endTime", options.endTime},
        {"env", options.env},
    };
    for (const auto& [key, value] : optionalFields) {
        if (value.has_value() && !value->empty()) {
            query.push_back(std::string(key) + "=" + percentEncode(*value));
        }
    }
    if (options.player.has_value() && !options.player->empty()) {
        query.push_back("player=" + percentEncode(base64Encode(*options.player)));
    }
    if (options.includePlayer.has_value() && !options.includePlayer->empty()) {
        query.push_back("includePlayer=" + percentEncode(base64Encode(*options.includePlayer)));
    }
    const std::string tokenValue = options.token.value_or(token);
    if (!tokenValue.empty()) {
        query.push_back("token=" + percentEncode(tokenValue));
    }
    query.push_back("hash=" + buildListHash(secret, gameId, options.leaderboardId));

    std::string url = apiBase + "/scores/list.php?";
    for (std::size_t index = 0; index < query.size(); ++index) {
        if (index > 0) {
            url += "&";
        }
        url += query[index];
    }
    return requestWithRetry("GET", url, std::nullopt, std::nullopt);
}

Response Client::login(const LoginOptions& options) {
    if (loggedIn()) {
        return Response{true, 200, sessionData(), {}};
    }
    const Response start = requestWithRetry("POST", authBase + "/login-start.php", std::nullopt, std::nullopt);
    if (!start.ok) {
        return start;
    }
    const std::string session = start.data.value("session_token", "");
    if (session.empty()) {
        return errorResponse("LoginError", "No session token returned.", start.status);
    }

    const std::string verificationUrl =
        authBase + "/discord/login.php?session=" + percentEncode(session);
    if (options.openBrowser) {
        openBrowser(verificationUrl);
    }

    const int polls = options.maxPolls > 0 ? options.maxPolls : 60;
    for (int attempt = 0; attempt < polls; ++attempt) {
        std::this_thread::sleep_for(std::chrono::seconds(3));
        const Response poll = request(
            "GET", authBase + "/check-session.php?session=" + percentEncode(session), std::nullopt,
            std::nullopt);
        if (poll.ok && poll.data.value("logged", false)) {
            token = poll.data.value("token", "");
            username = poll.data.value("username", "");
            userId = poll.data.value("user_id", 0LL);
            if (tokenPath.has_value()) {
                saveToken(*tokenPath);
            }
            return Response{true, poll.status, sessionData(), {}};
        }
        if (!poll.ok && !poll.error.retryable) {
            return poll;
        }
    }
    return errorResponse("LoginTimeout", "Login was not completed within 3 minutes.");
}

Response Client::restoreSession() {
    if (!loggedIn()) {
        return errorResponse("NotLoggedIn", "No player token.");
    }
    const Response response = request(
        "GET",
        authBase + "/check-token.php?token=" + percentEncode(token) + "&game=" + std::to_string(gameId),
        std::nullopt, std::nullopt);
    if (!response.ok) {
        return response;
    }
    if (!response.data.value("valid", false) || response.data.value("is_banned", false)) {
        clearToken();
        return Response{true, response.status, {{"valid", false}}, {}};
    }
    token = response.data.value("token", token);
    username = response.data.value("username", username);
    userId = response.data.value("user_id", userId);
    if (tokenPath.has_value()) {
        saveToken(*tokenPath);
    }
    return Response{true, response.status, sessionData(), {}};
}

Response Client::logout() {
    const std::string oldToken = token;
    clearToken();
    if (oldToken.empty()) {
        return Response{true, 200, nlohmann::json::object(), {}};
    }
    return request("POST", apiBase + "/player-logout.php?token=" + percentEncode(oldToken), std::nullopt,
                   std::nullopt);
}

Response Client::sync(const std::vector<SyncOperation>& operations) {
    std::vector<SyncOperation> batch = operations.empty() ? queue : operations;
    if (batch.empty()) {
        return Response{true, 0, {{"results", nlohmann::json::array()}}, {}};
    }
    if (batch.size() > static_cast<std::size_t>(kMaxSyncBatch)) {
        batch.resize(kMaxSyncBatch);
    }

    nlohmann::json payload = {{"operations", nlohmann::json::array()}};
    for (const auto& operation : batch) {
        payload["operations"].push_back(
            {{"op_id", operation.opId}, {"type", operation.type}, {"payload", operation.payload}});
    }
    const Response response =
        requestWithRetry("POST", apiBase + "/sync.php", payload.dump(), "application/json");
    if (!response.ok) {
        return response;
    }

    const nlohmann::json results = response.data.value("results", nlohmann::json::array());
    for (const auto& entry : results) {
        const std::string status = entry.value("status", "");
        const std::string opId = entry.value("op_id", "");
        if (status == "applied" || status == "duplicate") {
            removeOperation(opId);
        } else if (status == "failed") {
            const std::string code = entry.value("error", "");
            if (code != "RateLimitExceeded" && code != "MaintenanceMode" &&
                code.rfind("Network", 0) != 0) {
                removeOperation(opId);
            }
        }
    }
    return Response{true, response.status, {{"results", results}}, {}};
}

Response Client::flushQueue() { return sync({}); }

void Client::enqueue(const ScoreRequest& request, const ScoreOptions& options,
                     const std::string& tokenValue) {
    for (const auto& operation : queue) {
        if (operation.payload.value("hash", "") == request.hash) {
            return;
        }
    }
    nlohmann::json payload = {
        {"game", gameId},
        {"score", options.score},
        {"player", request.playerBase64},
        {"hash", request.hash},
    };
    if (options.leaderboardId.has_value()) {
        payload["leaderboard_id"] = *options.leaderboardId;
    }
    if (!options.tags.empty()) {
        payload["tags"] = options.tags;
    }
    if (options.insertMode.has_value() && !options.insertMode->empty()) {
        payload["insertMode"] = *options.insertMode;
    }
    if (!options.data.empty()) {
        payload["data"] = options.data;
    }
    if (options.env.has_value() && !options.env->empty()) {
        payload["env"] = *options.env;
    }
    if (!tokenValue.empty()) {
        payload["token"] = tokenValue;
    }
    queue.push_back(SyncOperation{operationId(), "score.submit", payload});
}

void Client::removeOperation(const std::string& opId) {
    queue.erase(
        std::remove_if(queue.begin(), queue.end(),
                       [&opId](const SyncOperation& operation) { return operation.opId == opId; }),
        queue.end());
}

Response Client::requestWithRetry(const std::string& method, const std::string& url,
                                  const std::optional<std::string>& body,
                                  const std::optional<std::string>& contentType) {
    Response response = errorResponse("NetworkError", "Request failed.");
    for (int attempt = 0; attempt <= 2; ++attempt) {
        response = request(method, url, body, contentType);
        if (response.ok || !response.error.retryable) {
            return response;
        }
        if (attempt < 2) {
            std::this_thread::sleep_for(std::chrono::milliseconds(750 * (1 << attempt)));
        }
    }
    return response;
}

Response Client::request(const std::string& method, const std::string& url,
                         const std::optional<std::string>& body,
                         const std::optional<std::string>& contentType) {
    if (impl_->curl == nullptr) {
        return errorResponse("NetworkError", "libcurl could not be initialised.");
    }
    CURL* curl = impl_->curl;
    curl_easy_reset(curl);

    WriteBuffer buffer;
    curl_slist* headers = nullptr;
    headers = curl_slist_append(headers, "Accept: application/json");
    if (contentType.has_value()) {
        headers = curl_slist_append(headers, ("Content-Type: " + *contentType).c_str());
    }

    curl_easy_setopt(curl, CURLOPT_URL, url.c_str());
    curl_easy_setopt(curl, CURLOPT_CUSTOMREQUEST, method.c_str());
    curl_easy_setopt(curl, CURLOPT_HTTPHEADER, headers);
    curl_easy_setopt(curl, CURLOPT_TIMEOUT, kTimeoutSeconds);
    curl_easy_setopt(curl, CURLOPT_NOSIGNAL, 1L);
    curl_easy_setopt(curl, CURLOPT_FOLLOWLOCATION, 1L);
    curl_easy_setopt(curl, CURLOPT_WRITEFUNCTION, writeCallback);
    curl_easy_setopt(curl, CURLOPT_WRITEDATA, &buffer);
    if (body.has_value()) {
        curl_easy_setopt(curl, CURLOPT_POSTFIELDS, body->c_str());
        curl_easy_setopt(curl, CURLOPT_POSTFIELDSIZE, static_cast<long>(body->size()));
    }

    const CURLcode result = curl_easy_perform(curl);
    long status = 0;
    curl_easy_getinfo(curl, CURLINFO_RESPONSE_CODE, &status);
    curl_slist_free_all(headers);

    if (result != CURLE_OK) {
        return errorResponse("NetworkError", curl_easy_strerror(result), 0, true);
    }

    nlohmann::json data = nlohmann::json::object();
    if (!buffer.data.empty()) {
        try {
            data = nlohmann::json::parse(buffer.data);
        } catch (const nlohmann::json::exception&) {
            return errorResponse("InvalidResponse", "Server returned invalid JSON.", status,
                                 status >= 500);
        }
        if (!data.is_object()) {
            data = nlohmann::json::object();
        }
    }

    const long reported =
        data.contains("status") && data["status"].is_number() ? data["status"].get<long>() : status;
    if (status >= 400 || reported >= 400) {
        const std::string code = data.value("code", "HttpError");
        const std::string message =
            data.value("message", "Request failed with status " + std::to_string(status) + ".");
        Response response;
        response.ok = false;
        response.status = status;
        response.data = data;
        response.error = Error{code, message, status, isRetryable(code, status)};
        return response;
    }

    Response response;
    response.ok = true;
    response.status = status;
    response.data = data;
    return response;
}

}  // namespace gmi
