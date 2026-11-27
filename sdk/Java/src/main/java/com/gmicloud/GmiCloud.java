package com.gmicloud;

import java.awt.Desktop;
import java.io.ByteArrayOutputStream;
import java.io.IOException;
import java.io.InputStream;
import java.io.OutputStream;
import java.net.HttpURLConnection;
import java.net.URI;
import java.nio.charset.StandardCharsets;
import java.nio.file.Files;
import java.nio.file.Path;
import java.nio.file.Paths;
import java.util.ArrayList;
import java.util.Collections;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;
import java.util.UUID;

/**
 * GMI Cloud client: leaderboards, Discord player login and offline score sync.
 *
 * <pre>{@code
 * GmiCloud cloud = new GmiCloud(123, "YOUR_GAME_SECRET");
 * ScoreOptions options = new ScoreOptions();
 * options.leaderboardId = 30;
 * options.score = 5000;
 * options.player = "Harry";
 * Response result = cloud.sendScore(options);
 * if (result.ok) System.out.println(result.data.get("position"));
 * }</pre>
 */
public final class GmiCloud {
    public static final String PRODUCTION_HOST = "https://gmicloud.altervista.org";
    public static final String LOCALHOST_HOST = "http://localhost:8080";

    private static final int DEFAULT_TIMEOUT_MILLIS = 15000;
    private static final int DEFAULT_RETRIES = 2;

    public final int gameId;
    public final String secret;

    private final String apiBase;
    private final String authBase;
    private final int timeoutMillis;
    private final int retries;
    private final List<SyncOperation> queue = new ArrayList<SyncOperation>();

    private String token = "";
    private String username = "";
    private long userId;
    private String tokenPath;

    public GmiCloud(int gameId, String secret) {
        this(gameId, secret, "production");
    }

    public GmiCloud(int gameId, String secret, String environment) {
        if (gameId <= 0) {
            throw new IllegalArgumentException("gameId is required");
        }
        if (secret == null || secret.isEmpty()) {
            throw new IllegalArgumentException("secret is required");
        }
        this.gameId = gameId;
        this.secret = secret;
        String host = "localhost".equals(environment) ? LOCALHOST_HOST : PRODUCTION_HOST;
        this.apiBase = host + "/api/v1";
        this.authBase = host + "/player-auth";
        this.timeoutMillis = DEFAULT_TIMEOUT_MILLIS;
        this.retries = DEFAULT_RETRIES;
    }

    public boolean loggedIn() {
        return token != null && !token.isEmpty();
    }

    public String getToken() {
        return token;
    }

    public String getUsername() {
        return username;
    }

    public long getUserId() {
        return userId;
    }

    public int queuedOperations() {
        return queue.size();
    }

    /** Submit a score. Guests pass player; logged-in players ignore it. */
    public Response sendScore(ScoreOptions options) {
        if (options == null) {
            throw new IllegalArgumentException("options are required");
        }
        String playerName = loggedIn() && options.token == null ? username : options.player;
        String tokenValue = options.token == null ? token : options.token;
        Protocol.ScoreRequest request = Protocol.buildScoreRequest(
                secret, gameId, options.leaderboardId, options.tags, options.score, playerName);

        StringBuilder body = new StringBuilder(request.body);
        appendOptional(body, "insertMode", options.insertMode);
        appendOptional(body, "data", options.data);
        appendOptional(body, "env", options.env);
        if (tokenValue != null && !tokenValue.isEmpty()) {
            body.append("&token=").append(Protocol.percentEncode(tokenValue));
        }

        Response response = requestWithRetry(
                "POST", apiBase + "/scores/add.php", body.toString(),
                "application/x-www-form-urlencoded");
        if (!response.ok && response.error != null && response.error.retryable) {
            enqueue(request, options, tokenValue);
        }
        return response;
    }

    /** Read a leaderboard. The private-leaderboard hash is generated here. */
    public Response getScores(ListOptions options) {
        if (options == null) {
            throw new IllegalArgumentException("options are required");
        }
        List<String> query = new ArrayList<String>();
        query.add("game=" + gameId);
        query.add("leaderboard_id=" + options.leaderboardId);
        appendQuery(query, "page", options.page);
        appendQuery(query, "limit", options.limit);
        appendQuery(query, "order", options.order);
        appendQuery(query, "tags", options.tags);
        appendQuery(query, "startTime", options.startTime);
        appendQuery(query, "endTime", options.endTime);
        appendQuery(query, "env", options.env);

        if (options.player != null && !options.player.isEmpty()) {
            query.add("player=" + Protocol.percentEncode(Protocol.base64Encode(options.player)));
        }
        if (options.includePlayer != null && !options.includePlayer.isEmpty()) {
            query.add("includePlayer=" + Protocol.percentEncode(Protocol.base64Encode(options.includePlayer)));
        }
        String tokenValue = options.token == null ? token : options.token;
        if (tokenValue != null && !tokenValue.isEmpty()) {
            query.add("token=" + Protocol.percentEncode(tokenValue));
        }
        query.add("hash=" + Protocol.buildListHash(secret, gameId, options.leaderboardId));

        return requestWithRetry(
                "GET", apiBase + "/scores/list.php?" + String.join("&", query), null, null);
    }

    public Response login() {
        return login(new LoginOptions());
    }

    /** Open the Discord page and poll until the player logs in (max 3 minutes). */
    public Response login(LoginOptions options) {
        LoginOptions settings = options == null ? new LoginOptions() : options;
        if (loggedIn()) {
            return Response.success(200, sessionData());
        }

        Response start = requestWithRetry("POST", authBase + "/login-start.php", null, null);
        if (!start.ok) {
            return start;
        }
        String session = string(start.data.get("session_token"));
        if (session.isEmpty()) {
            return Response.failure("LoginError", "No session token returned.", start.status, false);
        }

        String verificationUrl = authBase + "/discord/login.php?session=" + Protocol.percentEncode(session);
        if (settings.openBrowser) {
            openBrowser(verificationUrl);
        }

        int polls = settings.maxPolls > 0 ? settings.maxPolls : 60;
        long interval = settings.pollIntervalMillis >= 0 ? settings.pollIntervalMillis : 3000L;
        for (int attempt = 0; attempt < polls; attempt++) {
            try {
                Thread.sleep(interval);
            } catch (InterruptedException exception) {
                Thread.currentThread().interrupt();
                return Response.failure("LoginCancelled", "Login polling was interrupted.", 0, false);
            }
            Response poll = request(
                    "GET", authBase + "/check-session.php?session=" + Protocol.percentEncode(session), null, null);
            if (poll.ok && bool(poll.data.get("logged"))) {
                token = string(poll.data.get("token"));
                username = string(poll.data.get("username"));
                userId = longValue(poll.data.get("user_id"));
                if (tokenPath != null) {
                    saveToken(tokenPath);
                }
                return Response.success(poll.status, sessionData());
            }
            if (!poll.ok && poll.error != null && !poll.error.retryable) {
                return poll;
            }
        }
        return Response.failure("LoginTimeout", "Login was not completed within 3 minutes.", 0, false);
    }

    /** Validate the current token with check-token.php. */
    public Response restoreSession() {
        if (!loggedIn()) {
            return Response.failure("NotLoggedIn", "No player token.", 0, false);
        }
        Response response = request(
                "GET",
                authBase + "/check-token.php?token=" + Protocol.percentEncode(token) + "&game=" + gameId,
                null,
                null);
        if (!response.ok) {
            return response;
        }
        if (!bool(response.data.get("valid")) || bool(response.data.get("is_banned"))) {
            clearToken();
            Map<String, Object> data = new LinkedHashMap<String, Object>();
            data.put("valid", Boolean.FALSE);
            return Response.success(response.status, data);
        }
        token = valueOrDefault(response.data.get("token"), token);
        username = valueOrDefault(response.data.get("username"), username);
        userId = response.data.get("user_id") instanceof Number
                ? ((Number) response.data.get("user_id")).longValue()
                : userId;
        if (tokenPath != null) {
            saveToken(tokenPath);
        }
        return Response.success(response.status, sessionData());
    }

    /** Log out locally and tell the server (whatever the HTTP result). */
    public Response logout() {
        String oldToken = token;
        clearToken();
        if (oldToken.isEmpty()) {
            return Response.success(200, new LinkedHashMap<String, Object>());
        }
        return request(
                "POST", apiBase + "/player-logout.php?token=" + Protocol.percentEncode(oldToken), null, null);
    }

    /** Persist the session as plain JSON. Returns false on I/O errors. */
    public boolean saveToken(String path) {
        if (!loggedIn() || path == null) {
            return false;
        }
        try {
            Path target = Paths.get(path).toAbsolutePath();
            if (target.getParent() != null) {
                Files.createDirectories(target.getParent());
            }
            Files.write(target, Json.stringify(sessionData()).getBytes(StandardCharsets.UTF_8));
            return true;
        } catch (IOException exception) {
            return false;
        }
    }

    /** Restore a session saved with {@link #saveToken(String)}. */
    public boolean loadToken(String path) {
        if (path == null) {
            return false;
        }
        try {
            String text = new String(Files.readAllBytes(Paths.get(path)), StandardCharsets.UTF_8);
            Map<String, Object> data = Json.parseObject(text);
            token = string(data.get("token"));
            username = string(data.get("username"));
            userId = longValue(data.get("user_id"));
            return loggedIn();
        } catch (IOException exception) {
            return false;
        } catch (RuntimeException exception) {
            return false;
        }
    }

    public void setTokenPath(String path) {
        tokenPath = path;
        loadToken(path);
    }

    public void clearToken() {
        token = "";
        username = "";
        userId = 0;
    }

    /** Flush queued operations. A null list uses the internal queue. */
    @SuppressWarnings("unchecked")
    public Response sync(List<SyncOperation> operations) {
        List<SyncOperation> batch = operations == null ? new ArrayList<SyncOperation>(queue) : operations;
        if (batch.isEmpty()) {
            Map<String, Object> empty = new LinkedHashMap<String, Object>();
            empty.put("results", new ArrayList<Object>());
            return Response.success(0, empty);
        }
        if (batch.size() > Protocol.MAX_SYNC_BATCH) {
            batch = batch.subList(0, Protocol.MAX_SYNC_BATCH);
        }

        List<Object> serialized = new ArrayList<Object>();
        for (SyncOperation operation : batch) {
            Map<String, Object> entry = new LinkedHashMap<String, Object>();
            entry.put("op_id", operation.opId);
            entry.put("type", operation.type);
            entry.put("payload", operation.payload);
            serialized.add(entry);
        }
        Map<String, Object> body = new LinkedHashMap<String, Object>();
        body.put("operations", serialized);

        Response response = requestWithRetry(
                "POST", apiBase + "/sync.php", Json.stringify(body), "application/json");
        if (!response.ok) {
            return response;
        }

        Object rawResults = response.data.get("results");
        List<Object> results = rawResults instanceof List
                ? (List<Object>) rawResults
                : new ArrayList<Object>();
        for (Object raw : results) {
            if (!(raw instanceof Map)) {
                continue;
            }
            Map<?, ?> entry = (Map<?, ?>) raw;
            String status = string(entry.get("status"));
            String opId = string(entry.get("op_id"));
            if ("applied".equals(status) || "duplicate".equals(status)) {
                removeOperation(opId);
            } else if ("failed".equals(status)) {
                String code = string(entry.get("error"));
                if (!"RateLimitExceeded".equals(code) && !"MaintenanceMode".equals(code)
                        && !code.startsWith("Network")) {
                    removeOperation(opId);
                }
            }
        }
        Map<String, Object> data = new LinkedHashMap<String, Object>();
        data.put("results", results);
        return Response.success(response.status, data);
    }

    public Response flushQueue() {
        return sync(null);
    }

    public Map<String, Object> sessionData() {
        Map<String, Object> data = new LinkedHashMap<String, Object>();
        data.put("token", token);
        data.put("username", username);
        data.put("user_id", userId);
        return data;
    }

    private void enqueue(Protocol.ScoreRequest request, ScoreOptions options, String tokenValue) {
        for (SyncOperation operation : queue) {
            String hash = string(operation.payload.get("hash"));
            if (hash.equals(request.hash)) {
                return;
            }
        }
        Map<String, Object> payload = new LinkedHashMap<String, Object>();
        payload.put("game", gameId);
        payload.put("score", options.score);
        payload.put("player", request.playerBase64);
        payload.put("hash", request.hash);
        if (options.leaderboardId != null) {
            payload.put("leaderboard_id", options.leaderboardId);
        }
        if (options.tags != null && !options.tags.isEmpty()) {
            payload.put("tags", options.tags);
        }
        if (options.insertMode != null && !options.insertMode.isEmpty()) {
            payload.put("insertMode", options.insertMode);
        }
        if (options.data != null && !options.data.isEmpty()) {
            payload.put("data", options.data);
        }
        if (options.env != null && !options.env.isEmpty()) {
            payload.put("env", options.env);
        }
        if (tokenValue != null && !tokenValue.isEmpty()) {
            payload.put("token", tokenValue);
        }
        SyncOperation operation = new SyncOperation();
        operation.opId = UUID.randomUUID().toString().replace("-", "");
        operation.payload = payload;
        queue.add(operation);
    }

    private void removeOperation(String opId) {
        for (int index = queue.size() - 1; index >= 0; index--) {
            if (queue.get(index).opId.equals(opId)) {
                queue.remove(index);
            }
        }
    }

    private Response requestWithRetry(String method, String url, String body, String contentType) {
        Response response = Response.failure("NetworkError", "Request failed.", 0, true);
        for (int attempt = 0; attempt <= retries; attempt++) {
            response = request(method, url, body, contentType);
            if (response.ok || response.error == null || !response.error.retryable) {
                return response;
            }
            if (attempt < retries) {
                try {
                    Thread.sleep(750L * (1L << attempt));
                } catch (InterruptedException exception) {
                    Thread.currentThread().interrupt();
                    return response;
                }
            }
        }
        return response;
    }

    private Response request(String method, String url, String body, String contentType) {
        HttpURLConnection connection = null;
        try {
            connection = (HttpURLConnection) URI.create(url).toURL().openConnection();
            connection.setRequestMethod(method);
            connection.setConnectTimeout(timeoutMillis);
            connection.setReadTimeout(timeoutMillis);
            connection.setRequestProperty("Accept", "application/json");
            if (body != null) {
                byte[] bytes = body.getBytes(StandardCharsets.UTF_8);
                connection.setDoOutput(true);
                connection.setFixedLengthStreamingMode(bytes.length);
                if (contentType != null) {
                    connection.setRequestProperty("Content-Type", contentType);
                }
                OutputStream output = connection.getOutputStream();
                try {
                    output.write(bytes);
                } finally {
                    output.close();
                }
            }

            int status = connection.getResponseCode();
            InputStream input = status >= 400 ? connection.getErrorStream() : connection.getInputStream();
            String text = read(input);
            Map<String, Object> data;
            try {
                data = text.isEmpty() ? new LinkedHashMap<String, Object>() : Json.parseObject(text);
            } catch (IllegalArgumentException exception) {
                return Response.failure(
                        "InvalidResponse", "Server returned invalid JSON.", status, status >= 500);
            }

            long reported = data.get("status") instanceof Number
                    ? ((Number) data.get("status")).longValue()
                    : status;
            if (status >= 400 || reported >= 400) {
                String code = string(data.get("code"));
                if (code.isEmpty()) {
                    code = "HttpError";
                }
                String message = string(data.get("message"));
                if (message.isEmpty()) {
                    message = "Request failed with status " + status + ".";
                }
                return new Response(false, status, data,
                        new GmiError(code, message, status, isRetryable(code, status)));
            }
            return Response.success(status, data);
        } catch (IOException exception) {
            return Response.failure("NetworkError", exception.getMessage(), 0, true);
        } finally {
            if (connection != null) {
                connection.disconnect();
            }
        }
    }

    private static String read(InputStream input) throws IOException {
        if (input == null) {
            return "";
        }
        ByteArrayOutputStream output = new ByteArrayOutputStream();
        byte[] buffer = new byte[4096];
        int count;
        try {
            while ((count = input.read(buffer)) != -1) {
                output.write(buffer, 0, count);
            }
        } finally {
            input.close();
        }
        return new String(output.toByteArray(), StandardCharsets.UTF_8);
    }

    private static void openBrowser(String url) {
        try {
            if (Desktop.isDesktopSupported()
                    && Desktop.getDesktop().isSupported(Desktop.Action.BROWSE)) {
                Desktop.getDesktop().browse(new URI(url));
                return;
            }
        } catch (Exception exception) {
            // Fall through to the printed URL.
        }
        System.err.println("GMI Cloud login URL: " + url);
    }

    private static void appendOptional(StringBuilder body, String key, String value) {
        if (value != null && !value.isEmpty()) {
            body.append('&').append(key).append('=').append(Protocol.percentEncode(value));
        }
    }

    private static void appendQuery(List<String> query, String key, Object value) {
        if (value != null && !value.toString().isEmpty()) {
            query.add(key + "=" + Protocol.percentEncode(value.toString()));
        }
    }

    private static boolean isRetryable(String code, int status) {
        return status == 429 || status >= 500
                || "NetworkError".equals(code)
                || "RateLimitExceeded".equals(code)
                || "MaintenanceMode".equals(code);
    }

    private static String string(Object value) {
        return value == null ? "" : String.valueOf(value);
    }

    private static String valueOrDefault(Object value, String fallback) {
        String text = string(value);
        return text.isEmpty() ? fallback : text;
    }

    private static boolean bool(Object value) {
        return value instanceof Boolean && (Boolean) value;
    }

    private static long longValue(Object value) {
        return value instanceof Number ? ((Number) value).longValue() : 0L;
    }
}
