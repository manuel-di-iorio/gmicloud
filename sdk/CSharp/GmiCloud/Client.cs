using System.Diagnostics;
using System.Net.Http.Headers;
using System.Text;
using System.Text.Json;
using System.Text.Json.Nodes;

namespace GmiCloud;

/// <summary>
/// GMI Cloud client: leaderboards, Discord player login and offline score sync.
/// </summary>
public sealed class GmiCloudClient : IDisposable
{
    public const string ProductionHost = "https://gmicloud.altervista.org";
    public const string LocalhostHost = "http://localhost:8080";
    private const int DefaultTimeoutSeconds = 15;
    private const int DefaultRetries = 2;
    private static readonly TimeSpan PollDelay = TimeSpan.FromSeconds(3);

    private readonly HttpClient _http;
    private readonly string _apiBase;
    private readonly string _authBase;
    private readonly int _retries;
    private readonly List<GmiSyncOperation> _queue = new();

    public int GameId { get; }
    public string Secret { get; }
    public string Token { get; private set; } = string.Empty;
    public string Username { get; private set; } = string.Empty;
    public long UserId { get; private set; }
    public bool LoggedIn => !string.IsNullOrEmpty(Token);
    public int QueuedOperations => _queue.Count;

    public GmiCloudClient(
        int gameId,
        string secret,
        string environment = "production",
        int timeoutSeconds = DefaultTimeoutSeconds,
        int retries = DefaultRetries)
    {
        if (gameId <= 0) throw new ArgumentException("gameId is required", nameof(gameId));
        if (string.IsNullOrEmpty(secret)) throw new ArgumentException("secret is required", nameof(secret));
        GameId = gameId;
        Secret = secret;
        var host = environment == "localhost" ? LocalhostHost : ProductionHost;
        _apiBase = host + "/api/v1";
        _authBase = host + "/player-auth";
        _retries = retries;
        _http = new HttpClient { Timeout = TimeSpan.FromSeconds(timeoutSeconds) };
        _http.DefaultRequestHeaders.Accept.Add(new MediaTypeWithQualityHeaderValue("application/json"));
    }

    public async Task<GmiResponse> SendScoreAsync(
        double score,
        int? leaderboardId = null,
        string player = "",
        string tags = "",
        string? insertMode = null,
        string data = "",
        string? env = null,
        string? token = null,
        CancellationToken cancellationToken = default)
    {
        var playerName = LoggedIn && token is null ? Username : player;
        var request = GmiProtocol.BuildScoreRequest(Secret, GameId, leaderboardId, tags, score, playerName);
        var body = request.Body;

        foreach (var (key, value) in new (string Key, string? Value)[]
                 {
                     ("insertMode", insertMode), ("data", data), ("env", env)
                 })
        {
            if (!string.IsNullOrEmpty(value))
            {
                body += $"&{key}={GmiProtocol.PercentEncode(value)}";
            }
        }
        var tokenValue = token ?? Token;
        if (!string.IsNullOrEmpty(tokenValue))
        {
            body += "&token=" + GmiProtocol.PercentEncode(tokenValue);
        }

        var response = await RequestWithRetryAsync(
            HttpMethod.Post,
            _apiBase + "/scores/add.php",
            body,
            "application/x-www-form-urlencoded",
            cancellationToken).ConfigureAwait(false);

        if (!response.Ok && response.Error?.Retryable == true)
        {
            Enqueue(request, score, leaderboardId, tags, insertMode, data, env, tokenValue);
        }
        return response;
    }

    public async Task<GmiResponse> GetScoresAsync(
        int leaderboardId,
        int? page = null,
        int? limit = null,
        string? order = null,
        string? tags = null,
        object? player = null,
        string? includePlayer = null,
        string? startTime = null,
        string? endTime = null,
        string? env = null,
        string? token = null,
        CancellationToken cancellationToken = default)
    {
        var query = new List<string>
        {
            $"game={GameId}",
            $"leaderboard_id={leaderboardId}"
        };
        foreach (var (key, value) in new (string Key, string? Value)[]
                 {
                     ("page", page?.ToString()), ("limit", limit?.ToString()), ("order", order),
                     ("tags", tags), ("startTime", startTime), ("endTime", endTime), ("env", env)
                 })
        {
            if (!string.IsNullOrEmpty(value))
            {
                query.Add($"{key}={GmiProtocol.PercentEncode(value)}");
            }
        }
        if (player is string playerName && !string.IsNullOrEmpty(playerName))
        {
            query.Add("player=" + GmiProtocol.PercentEncode(GmiProtocol.Base64Encode(playerName)));
        }
        else if (player is not null)
        {
            query.Add("player=" + GmiProtocol.PercentEncode(player.ToString() ?? string.Empty));
        }
        if (!string.IsNullOrEmpty(includePlayer))
        {
            query.Add("includePlayer=" + GmiProtocol.PercentEncode(GmiProtocol.Base64Encode(includePlayer)));
        }
        var tokenValue = token ?? Token;
        if (!string.IsNullOrEmpty(tokenValue))
        {
            query.Add("token=" + GmiProtocol.PercentEncode(tokenValue));
        }
        query.Add("hash=" + GmiProtocol.BuildListHash(Secret, GameId, leaderboardId));

        return await RequestWithRetryAsync(
            HttpMethod.Get,
            _apiBase + "/scores/list.php?" + string.Join("&", query),
            null,
            null,
            cancellationToken).ConfigureAwait(false);
    }

    public async Task<GmiResponse> LoginAsync(
        bool openBrowser = true,
        TimeSpan? pollInterval = null,
        int maxPolls = 60,
        CancellationToken cancellationToken = default)
    {
        if (LoggedIn)
        {
            return new GmiResponse { Ok = true, Status = 200, Data = SessionData() };
        }

        var start = await RequestWithRetryAsync(
            HttpMethod.Post,
            _authBase + "/login-start.php",
            null,
            null,
            cancellationToken).ConfigureAwait(false);
        if (!start.Ok) return start;

        var session = start.Data["session_token"]?.GetValue<string>() ?? string.Empty;
        if (session.Length == 0)
        {
            return ErrorResponse("LoginError", "No session token returned.", start.Status);
        }

        if (openBrowser)
        {
            var url = _authBase + "/discord/login.php?session=" + GmiProtocol.PercentEncode(session);
            try
            {
                Process.Start(new ProcessStartInfo(url) { UseShellExecute = true });
            }
            catch (Exception)
            {
                // The caller can still show the URL if the desktop has no browser.
            }
        }

        var delay = pollInterval ?? PollDelay;
        for (var attempt = 0; attempt < maxPolls; attempt++)
        {
            await Task.Delay(delay, cancellationToken).ConfigureAwait(false);
            var poll = await RequestAsync(
                HttpMethod.Get,
                _authBase + "/check-session.php?session=" + GmiProtocol.PercentEncode(session),
                null,
                null,
                cancellationToken).ConfigureAwait(false);

            if (poll.Ok && poll.Data["logged"]?.GetValue<bool>() == true)
            {
                Token = poll.Data["token"]?.GetValue<string>() ?? string.Empty;
                Username = poll.Data["username"]?.GetValue<string>() ?? string.Empty;
                UserId = poll.Data["user_id"]?.GetValue<long>() ?? 0;
                return new GmiResponse { Ok = true, Status = poll.Status, Data = SessionData() };
            }
            if (!poll.Ok && poll.Error?.Retryable == false) return poll;
        }

        return ErrorResponse("LoginTimeout", "Login was not completed within 3 minutes.");
    }

    public async Task<GmiResponse> RestoreSessionAsync(CancellationToken cancellationToken = default)
    {
        if (!LoggedIn)
        {
            return ErrorResponse("NotLoggedIn", "No player token.");
        }
        var url = _authBase + "/check-token.php?token=" + GmiProtocol.PercentEncode(Token) + "&game=" + GameId;
        var response = await RequestAsync(HttpMethod.Get, url, null, null, cancellationToken).ConfigureAwait(false);
        if (!response.Ok) return response;

        var valid = response.Data["valid"]?.GetValue<bool>() == true;
        var banned = response.Data["is_banned"]?.GetValue<bool>() == true;
        if (!valid || banned)
        {
            ClearToken();
            return new GmiResponse { Ok = true, Status = response.Status, Data = new JsonObject { ["valid"] = false } };
        }

        Token = response.Data["token"]?.GetValue<string>() ?? Token;
        Username = response.Data["username"]?.GetValue<string>() ?? Username;
        UserId = response.Data["user_id"]?.GetValue<long>() ?? UserId;
        return new GmiResponse { Ok = true, Status = response.Status, Data = SessionData() };
    }

    public async Task<GmiResponse> LogoutAsync(CancellationToken cancellationToken = default)
    {
        var token = Token;
        ClearToken();
        if (string.IsNullOrEmpty(token))
        {
            return new GmiResponse { Ok = true, Status = 200 };
        }
        return await RequestAsync(
            HttpMethod.Post,
            _apiBase + "/player-logout.php?token=" + GmiProtocol.PercentEncode(token),
            null,
            null,
            cancellationToken).ConfigureAwait(false);
    }

    public void SaveToken(string path)
    {
        if (!LoggedIn) return;
        var directory = Path.GetDirectoryName(Path.GetFullPath(path));
        if (!string.IsNullOrEmpty(directory)) Directory.CreateDirectory(directory);
        File.WriteAllText(path, SessionData().ToJsonString());
    }

    public bool LoadToken(string path)
    {
        try
        {
            var data = JsonNode.Parse(File.ReadAllText(path)) as JsonObject;
            if (data is null) return false;
            Token = data["token"]?.GetValue<string>() ?? string.Empty;
            Username = data["username"]?.GetValue<string>() ?? string.Empty;
            UserId = data["user_id"]?.GetValue<long>() ?? 0;
            return LoggedIn;
        }
        catch (Exception)
        {
            return false;
        }
    }

    public void ClearToken()
    {
        Token = string.Empty;
        Username = string.Empty;
        UserId = 0;
    }

    public async Task<GmiResponse> SyncAsync(
        IEnumerable<GmiSyncOperation>? operations = null,
        CancellationToken cancellationToken = default)
    {
        var batch = operations?.Take(GmiProtocol.MaxSyncBatch).ToList() ?? _queue.Take(GmiProtocol.MaxSyncBatch).ToList();
        if (batch.Count == 0)
        {
            return new GmiResponse { Ok = true, Data = new JsonObject { ["results"] = new JsonArray() } };
        }

        var body = JsonSerializer.Serialize(new { operations = batch });
        var response = await RequestWithRetryAsync(
            HttpMethod.Post,
            _apiBase + "/sync.php",
            body,
            "application/json",
            cancellationToken).ConfigureAwait(false);
        if (!response.Ok) return response;

        var results = response.Data["results"] as JsonArray ?? new JsonArray();
        foreach (var node in results)
        {
            if (node is not JsonObject entry) continue;
            var status = entry["status"]?.GetValue<string>() ?? string.Empty;
            var opId = entry["op_id"]?.GetValue<string>() ?? string.Empty;
            if (status is "applied" or "duplicate")
            {
                _queue.RemoveAll(item => item.OpId == opId);
            }
            else if (status == "failed")
            {
                var code = entry["error"]?.GetValue<string>() ?? string.Empty;
                if (code is not ("RateLimitExceeded" or "MaintenanceMode") && !code.StartsWith("Network", StringComparison.Ordinal))
                {
                    _queue.RemoveAll(item => item.OpId == opId);
                }
            }
        }
        return new GmiResponse
        {
            Ok = true,
            Status = response.Status,
            Data = new JsonObject { ["results"] = results.DeepClone() }
        };
    }

    public Task<GmiResponse> FlushQueueAsync(CancellationToken cancellationToken = default) =>
        SyncAsync(cancellationToken: cancellationToken);

    public void Dispose() => _http.Dispose();

    private JsonObject SessionData() => new()
    {
        ["token"] = Token,
        ["username"] = Username,
        ["user_id"] = UserId
    };

    private void Enqueue(
        GmiScoreRequest request,
        double score,
        int? leaderboardId,
        string tags,
        string? insertMode,
        string data,
        string? env,
        string? token)
    {
        if (_queue.Any(item => item.Payload["hash"]?.GetValue<string>() == request.Hash)) return;
        var payload = new JsonObject
        {
            ["game"] = GameId,
            ["score"] = score,
            ["player"] = request.PlayerBase64,
            ["hash"] = request.Hash
        };
        if (leaderboardId.HasValue) payload["leaderboard_id"] = leaderboardId.Value;
        if (!string.IsNullOrEmpty(tags)) payload["tags"] = tags;
        foreach (var (key, value) in new (string Key, string? Value)[]
                 {
                     ("insertMode", insertMode), ("data", data), ("env", env)
                 })
        {
            if (!string.IsNullOrEmpty(value)) payload[key] = value;
        }
        if (!string.IsNullOrEmpty(token)) payload["token"] = token;
        _queue.Add(new GmiSyncOperation { Payload = payload });
    }

    private async Task<GmiResponse> RequestWithRetryAsync(
        HttpMethod method,
        string url,
        string? body,
        string? contentType,
        CancellationToken cancellationToken)
    {
        var response = ErrorResponse("NetworkError", "Request failed.");
        for (var attempt = 0; attempt <= _retries; attempt++)
        {
            response = await RequestAsync(method, url, body, contentType, cancellationToken).ConfigureAwait(false);
            if (response.Ok || response.Error?.Retryable != true) return response;
            if (attempt < _retries)
            {
                await Task.Delay(TimeSpan.FromMilliseconds(750 * Math.Pow(2, attempt)), cancellationToken)
                    .ConfigureAwait(false);
            }
        }
        return response;
    }

    private async Task<GmiResponse> RequestAsync(
        HttpMethod method,
        string url,
        string? body,
        string? contentType,
        CancellationToken cancellationToken)
    {
        using var requestMessage = new HttpRequestMessage(method, url);
        if (body is not null)
        {
            requestMessage.Content = new StringContent(body, Encoding.UTF8);
            if (!string.IsNullOrEmpty(contentType))
            {
                requestMessage.Content.Headers.ContentType = MediaTypeHeaderValue.Parse(contentType);
            }
        }

        HttpResponseMessage raw;
        try
        {
            raw = await _http.SendAsync(requestMessage, cancellationToken).ConfigureAwait(false);
        }
        catch (Exception error) when (error is HttpRequestException or TaskCanceledException)
        {
            return ErrorResponse("NetworkError", error.Message, retryable: true);
        }

        using (raw)
        {
            var status = (int)raw.StatusCode;
            var text = await raw.Content.ReadAsStringAsync(cancellationToken).ConfigureAwait(false);
            JsonObject data;
            try
            {
                data = string.IsNullOrWhiteSpace(text)
                    ? new JsonObject()
                    : JsonNode.Parse(text) as JsonObject ?? new JsonObject();
            }
            catch (JsonException)
            {
                return ErrorResponse("InvalidResponse", "Server returned invalid JSON.", status, status >= 500);
            }

            var reported = data["status"]?.GetValue<int>() ?? status;
            if (status >= 400 || reported >= 400)
            {
                var code = data["code"]?.GetValue<string>() ?? "HttpError";
                var message = data["message"]?.GetValue<string>() ?? $"Request failed with status {status}.";
                return new GmiResponse
                {
                    Ok = false,
                    Status = status,
                    Data = data,
                    Error = new GmiError
                    {
                        Code = code,
                        Message = message,
                        Status = status,
                        Retryable = IsRetryable(code, status)
                    }
                };
            }
            return new GmiResponse { Ok = true, Status = status, Data = data };
        }
    }

    private static bool IsRetryable(string code, int status) =>
        status == 429 || status >= 500 ||
        code is "NetworkError" or "RateLimitExceeded" or "MaintenanceMode";

    private static GmiResponse ErrorResponse(string code, string message, int status = 0, bool retryable = false) =>
        new()
        {
            Ok = false,
            Status = status,
            Error = new GmiError { Code = code, Message = message, Status = status, Retryable = retryable }
        };
}
