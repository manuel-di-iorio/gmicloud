using System;
using System.Collections;
using System.Collections.Generic;
using System.Globalization;
using System.Text;
using UnityEngine;
using UnityEngine.Networking;

namespace GmiCloud
{
    [Serializable]
    public sealed class GmiScoreOptions
    {
        public int LeaderboardId;
        public double Score;
        public string Player;
        public string Tags;
        public string InsertMode;
        public string Data;
        public string Env;
    }

    [Serializable]
    public sealed class GmiListOptions
    {
        public int LeaderboardId;
        public int Page = -1;
        public int Limit = 10;
        public string Order;
        public string Tags;
        public string Player;
        public string IncludePlayer;
        public string Env;
    }

    [Serializable]
    public sealed class GmiSyncOperation
    {
        public string OpId;
        public string Type = "score.submit";
        public Dictionary<string, object> Payload = new Dictionary<string, object>();
    }

    public sealed class GmiError
    {
        public string Code = "";
        public string Message = "";
        public long Status;
        public bool Retryable;
    }

    public sealed class GmiResponse
    {
        public bool Ok;
        public long Status;
        public Dictionary<string, object> Data = new Dictionary<string, object>();
        public GmiError Error;
    }

    /// <summary>
    /// Unity client. Add this component to a GameObject, assign a GmiCloudConfig
    /// (or call Initialize with the game credentials) and use the callback API.
    /// </summary>
    [AddComponentMenu("GMI Cloud/GMI Cloud Client")]
    public sealed class GmiCloudClient : MonoBehaviour
    {
        private const int TimeoutSeconds = 15;
        private const int LoginPollIntervalSeconds = 3;
        private const int LoginMaxPolls = 60;
        private const string FormContentType = "application/x-www-form-urlencoded";

        [SerializeField] private GmiCloudConfig config;

        public string Token { get; private set; }
        public string Username { get; private set; }
        public long UserId { get; private set; }

        public bool IsLoggedIn
        {
            get { return !string.IsNullOrEmpty(Token); }
        }

        private int _gameId;
        private string _secret;
        private string _apiBase;
        private string _authBase;

        private void Awake()
        {
            Token = "";
            Username = "";
            if (config != null)
            {
                Initialize(config);
            }
        }

        public void Initialize(GmiCloudConfig cloudConfig)
        {
            if (cloudConfig == null)
            {
                throw new ArgumentNullException("cloudConfig");
            }
            Initialize(cloudConfig.GameId, cloudConfig.GameSecret, cloudConfig.Environment);
        }

        public void Initialize(int gameId, string gameSecret, string environment)
        {
            if (gameId <= 0 || string.IsNullOrEmpty(gameSecret))
            {
                Debug.LogError("GMI Cloud: a valid game id and secret are required.");
                return;
            }

            _gameId = gameId;
            _secret = gameSecret;
            var host = string.Equals(environment, "localhost", StringComparison.OrdinalIgnoreCase)
                ? "http://localhost:8080"
                : "https://gmicloud.altervista.org";
            _apiBase = host + "/api/v1";
            _authBase = host + "/player-auth";

            string storedToken;
            string storedUsername;
            long storedUserId;
            if (GmiTokenStore.Load(out storedToken, out storedUsername, out storedUserId))
            {
                Token = storedToken;
                Username = storedUsername;
                UserId = storedUserId;
            }
        }

        public void SetPlayer(string token, string username, long userId)
        {
            Token = token ?? "";
            Username = username ?? "";
            UserId = userId;
            if (IsLoggedIn)
            {
                GmiTokenStore.Save(Token, Username, UserId);
            }
            else
            {
                GmiTokenStore.Clear();
            }
        }

        public void ClearPlayer()
        {
            Token = "";
            Username = "";
            UserId = 0;
            GmiTokenStore.Clear();
        }

        public void SendScore(GmiScoreOptions options, Action<GmiResponse> onComplete)
        {
            if (!EnsureReady(onComplete))
            {
                return;
            }
            if (options == null)
            {
                Complete(onComplete, ErrorResponse("ValidationError", "Missing score options."));
                return;
            }

            var player = IsLoggedIn ? Username : options.Player;
            if (string.IsNullOrEmpty(player))
            {
                Complete(onComplete, ErrorResponse("ValidationError", "A player name is required for guest scores."));
                return;
            }

            var request = GmiProtocol.BuildScoreRequest(
                _secret,
                _gameId,
                options.LeaderboardId > 0 ? (int?)options.LeaderboardId : null,
                options.Tags,
                options.Score,
                player);

            var body = request.Body;
            body = AppendField(body, "insertMode", options.InsertMode);
            body = AppendField(body, "data", options.Data);
            body = AppendField(body, "env", options.Env);
            if (IsLoggedIn)
            {
                body += "&token=" + GmiProtocol.PercentEncode(Token);
            }

            StartCoroutine(SendRoutine(_apiBase + "/scores/add.php", "POST", body, FormContentType, onComplete));
        }

        public void GetScores(GmiListOptions options, Action<GmiResponse> onComplete)
        {
            if (!EnsureReady(onComplete))
            {
                return;
            }
            if (options == null || options.LeaderboardId <= 0)
            {
                Complete(onComplete, ErrorResponse("ValidationError", "A leaderboard id is required."));
                return;
            }

            var query = new List<string>();
            query.Add("game=" + _gameId.ToString(CultureInfo.InvariantCulture));
            query.Add("leaderboard_id=" + options.LeaderboardId.ToString(CultureInfo.InvariantCulture));
            if (options.Page >= 0) query.Add("page=" + options.Page.ToString(CultureInfo.InvariantCulture));
            if (options.Limit > 0) query.Add("limit=" + options.Limit.ToString(CultureInfo.InvariantCulture));
            AddQuery(query, "order", options.Order);
            AddQuery(query, "tags", options.Tags);
            AddQuery(query, "env", options.Env);
            if (!string.IsNullOrEmpty(options.Player))
            {
                query.Add("player=" + GmiProtocol.PercentEncode(GmiProtocol.Base64Encode(options.Player)));
            }
            if (!string.IsNullOrEmpty(options.IncludePlayer))
            {
                query.Add("includePlayer=" + GmiProtocol.PercentEncode(GmiProtocol.Base64Encode(options.IncludePlayer)));
            }
            if (IsLoggedIn)
            {
                query.Add("token=" + GmiProtocol.PercentEncode(Token));
            }
            query.Add("hash=" + GmiProtocol.BuildListHash(_secret, _gameId, options.LeaderboardId));

            var url = _apiBase + "/scores/list.php?" + string.Join("&", query.ToArray());
            StartCoroutine(SendRoutine(url, "GET", null, null, onComplete));
        }

        public void Login(Action<GmiResponse> onComplete)
        {
            StartCoroutine(LoginRoutine(onComplete));
        }

        public void LoginStart(Action<GmiResponse> onComplete)
        {
            StartCoroutine(LoginStartRoutine(onComplete));
        }

        public void LoginPoll(string sessionToken, Action<GmiResponse> onComplete)
        {
            if (string.IsNullOrEmpty(sessionToken))
            {
                Complete(onComplete, ErrorResponse("ValidationError", "A session token is required."));
                return;
            }
            StartCoroutine(LoginPollRoutine(sessionToken, onComplete));
        }

        public void ValidateToken(Action<GmiResponse> onComplete)
        {
            if (!EnsureReady(onComplete))
            {
                return;
            }
            if (!IsLoggedIn)
            {
                Complete(onComplete, ErrorResponse("NotLoggedIn", "No saved player token."));
                return;
            }
            StartCoroutine(ValidateTokenRoutine(onComplete));
        }

        public void Logout(Action<GmiResponse> onComplete = null)
        {
            var token = Token;
            ClearPlayer();
            if (string.IsNullOrEmpty(token))
            {
                Complete(onComplete, new GmiResponse { Ok = true, Status = 200 });
                return;
            }
            var url = _apiBase + "/player-logout.php?token=" + GmiProtocol.PercentEncode(token);
            StartCoroutine(SendRoutine(url, "POST", null, null, onComplete));
        }

        public void Sync(IList<GmiSyncOperation> operations, Action<GmiResponse> onComplete)
        {
            if (!EnsureReady(onComplete))
            {
                return;
            }
            if (operations == null || operations.Count == 0)
            {
                Complete(onComplete, ErrorResponse("ValidationError", "No operations to sync."));
                return;
            }
            if (operations.Count > GmiProtocol.MaxSyncBatch)
            {
                Complete(onComplete, ErrorResponse("ValidationError", "Max 20 operations per request."));
                return;
            }

            var list = new List<object>();
            foreach (var operation in operations)
            {
                list.Add(new Dictionary<string, object>
                {
                    { "op_id", operation.OpId },
                    { "type", operation.Type },
                    { "payload", operation.Payload }
                });
            }
            var body = GmiJson.Serialize(new Dictionary<string, object> { { "operations", list } });
            StartCoroutine(SendRoutine(_apiBase + "/sync.php", "POST", body, "application/json", onComplete));
        }

        private IEnumerator LoginRoutine(Action<GmiResponse> onComplete)
        {
            GmiResponse start = null;
            yield return LoginStartRoutine(response => start = response);
            if (start == null || !start.Ok)
            {
                Complete(onComplete, start);
                yield break;
            }

            var session = GetString(start.Data, "session_token");
            if (string.IsNullOrEmpty(session))
            {
                Complete(onComplete, ErrorResponse("LoginError", "The server did not return a session token."));
                yield break;
            }

            Application.OpenURL(_authBase + "/discord/login.php?session=" + GmiProtocol.PercentEncode(session));

            for (var attempt = 0; attempt < LoginMaxPolls; attempt++)
            {
                yield return new WaitForSecondsRealtime(LoginPollIntervalSeconds);
                GmiResponse poll = null;
                yield return LoginPollRoutine(session, response => poll = response);
                if (poll == null)
                {
                    break;
                }
                if (poll.Ok && GetBool(poll.Data, "logged"))
                {
                    Token = GetString(poll.Data, "token");
                    Username = GetString(poll.Data, "username");
                    UserId = GetLong(poll.Data, "user_id");
                    GmiTokenStore.Save(Token, Username, UserId);
                    Complete(onComplete, poll);
                    yield break;
                }
                if (!poll.Ok && poll.Error != null && !poll.Error.Retryable)
                {
                    Complete(onComplete, poll);
                    yield break;
                }
            }

            Complete(onComplete, ErrorResponse("LoginTimeout", "Login was not completed within 3 minutes."));
        }

        private IEnumerator LoginStartRoutine(Action<GmiResponse> onComplete)
        {
            yield return SendRoutine(_authBase + "/login-start.php", "POST", null, FormContentType, onComplete);
        }

        private IEnumerator LoginPollRoutine(string sessionToken, Action<GmiResponse> onComplete)
        {
            var url = _authBase + "/check-session.php?session=" + GmiProtocol.PercentEncode(sessionToken);
            yield return SendRoutine(url, "GET", null, null, onComplete);
        }

        private IEnumerator ValidateTokenRoutine(Action<GmiResponse> onComplete)
        {
            var url = _authBase + "/check-token.php?token=" + GmiProtocol.PercentEncode(Token) +
                      "&game=" + _gameId.ToString(CultureInfo.InvariantCulture);
            GmiResponse response = null;
            yield return SendRoutine(url, "GET", null, null, result => response = result);

            if (response != null && response.Ok)
            {
                if (GetBool(response.Data, "valid") && !GetBool(response.Data, "is_banned"))
                {
                    Token = GetString(response.Data, "token", Token);
                    Username = GetString(response.Data, "username", Username);
                    UserId = GetLong(response.Data, "user_id", UserId);
                    GmiTokenStore.Save(Token, Username, UserId);
                }
                else
                {
                    ClearPlayer();
                }
            }
            Complete(onComplete, response);
        }

        private IEnumerator SendRoutine(string url, string method, string body, string contentType, Action<GmiResponse> onComplete)
        {
            using (var request = new UnityWebRequest(url, method))
            {
                if (body != null)
                {
                    request.uploadHandler = new UploadHandlerRaw(Encoding.UTF8.GetBytes(body));
                }
                request.downloadHandler = new DownloadHandlerBuffer();
                if (!string.IsNullOrEmpty(contentType))
                {
                    request.SetRequestHeader("Content-Type", contentType);
                }
                request.SetRequestHeader("Accept", "application/json");
                request.timeout = TimeoutSeconds;

                yield return request.SendWebRequest();

                var text = request.downloadHandler != null ? request.downloadHandler.text : "";
                Complete(onComplete, BuildResponse(request.responseCode, text, request.result, request.error));
            }
        }

        private static GmiResponse BuildResponse(long status, string text, UnityWebRequest.Result result, string networkError)
        {
            Dictionary<string, object> data = null;
            try
            {
                data = GmiJson.ParseObject(text);
            }
            catch (Exception)
            {
                data = null;
            }

            var reported = data != null ? GetLong(data, "status", status) : status;
            var success = result == UnityWebRequest.Result.Success && status < 400 && reported < 400 && data != null;
            if (success)
            {
                return new GmiResponse { Ok = true, Status = status, Data = data };
            }

            var code = data != null
                ? GetString(data, "code", "HttpError")
                : (result == UnityWebRequest.Result.Success ? "InvalidResponse" : "NetworkError");
            var message = data != null ? GetString(data, "message", "") : (networkError ?? "");
            if (string.IsNullOrEmpty(message))
            {
                message = "Request failed with status " + status.ToString(CultureInfo.InvariantCulture) + ".";
            }

            return new GmiResponse
            {
                Ok = false,
                Status = status,
                Data = data ?? new Dictionary<string, object>(),
                Error = new GmiError
                {
                    Code = code,
                    Message = message,
                    Status = status,
                    Retryable = IsRetryable(code, status)
                }
            };
        }

        private bool EnsureReady(Action<GmiResponse> onComplete)
        {
            if (_gameId > 0 && !string.IsNullOrEmpty(_secret))
            {
                return true;
            }
            Complete(onComplete, ErrorResponse("NotInitialized", "Call Initialize() before using the client."));
            return false;
        }

        private static bool IsRetryable(string code, long status)
        {
            if (status == 429 || status >= 500)
            {
                return true;
            }
            return code == "NetworkError" || code == "RateLimitExceeded" || code == "MaintenanceMode";
        }

        private static string AppendField(string body, string key, string value)
        {
            if (string.IsNullOrEmpty(value))
            {
                return body;
            }
            return body + "&" + key + "=" + GmiProtocol.PercentEncode(value);
        }

        private static void AddQuery(List<string> query, string key, string value)
        {
            if (!string.IsNullOrEmpty(value))
            {
                query.Add(key + "=" + GmiProtocol.PercentEncode(value));
            }
        }

        private static void Complete(Action<GmiResponse> callback, GmiResponse response)
        {
            if (callback != null)
            {
                callback(response);
            }
        }

        private static GmiResponse ErrorResponse(string code, string message)
        {
            return new GmiResponse
            {
                Ok = false,
                Status = 0,
                Data = new Dictionary<string, object>(),
                Error = new GmiError { Code = code, Message = message, Status = 0, Retryable = false }
            };
        }

        private static string GetString(Dictionary<string, object> data, string key, string fallback = "")
        {
            object value;
            if (data != null && data.TryGetValue(key, out value) && value != null)
            {
                return Convert.ToString(value, CultureInfo.InvariantCulture);
            }
            return fallback;
        }

        private static long GetLong(Dictionary<string, object> data, string key, long fallback = 0)
        {
            object value;
            if (data != null && data.TryGetValue(key, out value) && value != null)
            {
                try
                {
                    return Convert.ToInt64(value, CultureInfo.InvariantCulture);
                }
                catch (Exception)
                {
                    return fallback;
                }
            }
            return fallback;
        }

        private static bool GetBool(Dictionary<string, object> data, string key)
        {
            object value;
            if (data == null || !data.TryGetValue(key, out value) || value == null)
            {
                return false;
            }
            if (value is bool)
            {
                return (bool)value;
            }
            return string.Equals(Convert.ToString(value, CultureInfo.InvariantCulture), "true", StringComparison.OrdinalIgnoreCase);
        }
    }
}
