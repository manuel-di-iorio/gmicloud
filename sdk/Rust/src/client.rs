use std::fs;
use std::path::{Path, PathBuf};
use std::process::Command;
use std::sync::atomic::{AtomicU64, Ordering};
use std::time::{Duration, SystemTime, UNIX_EPOCH};

use serde_json::{json, Value};

use crate::protocol::{
    build_list_hash, build_score_request, format_score, percent_encode, MAX_SYNC_BATCH,
};

const PRODUCTION_HOST: &str = "https://gmicloud.altervista.org";
const LOCALHOST_HOST: &str = "http://localhost:8080";
const POLL_INTERVAL: Duration = Duration::from_secs(3);
const MAX_POLLS: usize = 60;

/// Error returned by an API call.
#[derive(Debug, Clone)]
pub struct ApiError {
    pub code: String,
    pub message: String,
    pub status: u16,
    pub retryable: bool,
}

/// Response returned by every API call.
#[derive(Debug, Clone)]
pub struct Response {
    pub ok: bool,
    pub status: u16,
    pub data: Value,
    pub error: Option<ApiError>,
}

/// Options for [`Client::send_score`].
#[derive(Debug, Clone, Default)]
pub struct ScoreOptions {
    pub leaderboard_id: Option<i32>,
    pub score: f64,
    pub player: String,
    pub tags: String,
    pub insert_mode: Option<String>,
    pub data: String,
    pub env: Option<String>,
    pub token: Option<String>,
}

/// Options for [`Client::get_scores`].
#[derive(Debug, Clone, Default)]
pub struct ListOptions {
    pub leaderboard_id: i32,
    pub page: Option<i32>,
    pub limit: Option<i32>,
    pub order: Option<String>,
    pub tags: Option<String>,
    pub player: Option<String>,
    pub include_player: Option<String>,
    pub start_time: Option<String>,
    pub end_time: Option<String>,
    pub env: Option<String>,
    pub token: Option<String>,
}

/// Options for [`Client::login`].
#[derive(Debug, Clone)]
pub struct LoginOptions {
    pub open_browser: bool,
    pub max_polls: usize,
}

impl Default for LoginOptions {
    fn default() -> Self {
        Self {
            open_browser: true,
            max_polls: MAX_POLLS,
        }
    }
}

/// GMI Cloud client: leaderboards, Discord player login and offline score sync.
pub struct Client {
    pub game_id: i32,
    pub secret: String,
    api_base: String,
    auth_base: String,
    pub token: String,
    pub username: String,
    pub user_id: i64,
    token_path: Option<PathBuf>,
    queue: Vec<Value>,
    agent: ureq::Agent,
}

impl Client {
    pub fn new(game_id: i32, secret: &str, environment: &str) -> Self {
        let host = if environment == "localhost" {
            LOCALHOST_HOST
        } else {
            PRODUCTION_HOST
        };
        Self {
            game_id,
            secret: secret.to_string(),
            api_base: format!("{host}/api/v1"),
            auth_base: format!("{host}/player-auth"),
            token: String::new(),
            username: String::new(),
            user_id: 0,
            token_path: None,
            queue: Vec::new(),
            agent: ureq::AgentBuilder::new()
                .timeout(Duration::from_secs(15))
                .build(),
        }
    }

    pub fn with_token_path(mut self, path: impl AsRef<Path>) -> Self {
        self.token_path = Some(path.as_ref().to_path_buf());
        self.load_token(path.as_ref());
        self
    }

    pub fn logged_in(&self) -> bool {
        !self.token.is_empty()
    }

    pub fn queued_operations(&self) -> usize {
        self.queue.len()
    }

    pub fn session_data(&self) -> Value {
        json!({ "token": self.token, "username": self.username, "user_id": self.user_id })
    }

    pub fn clear_token(&mut self) {
        self.token.clear();
        self.username.clear();
        self.user_id = 0;
    }

    /// Submit a score. Guests pass `player`; logged-in players ignore it.
    pub fn send_score(&mut self, options: ScoreOptions) -> Response {
        let player_name = if self.logged_in() && options.token.is_none() {
            self.username.clone()
        } else {
            options.player.clone()
        };
        let token = options.token.clone().unwrap_or_else(|| self.token.clone());
        let score_text = format_score(options.score);
        let request = build_score_request(
            &self.secret,
            self.game_id,
            options.leaderboard_id,
            Some(options.tags.as_str()),
            &score_text,
            &player_name,
        );

        let mut body = request.body.clone();
        for (key, value) in [
            ("insertMode", options.insert_mode.as_deref()),
            ("data", Some(options.data.as_str())),
            ("env", options.env.as_deref()),
        ] {
            if let Some(value) = value.filter(|value| !value.is_empty()) {
                body.push_str(&format!("&{key}={}", percent_encode(value)));
            }
        }
        if !token.is_empty() {
            body.push_str(&format!("&token={}", percent_encode(&token)));
        }

        let response = self.request_with_retry(
            "POST",
            &format!("{}/scores/add.php", self.api_base),
            Some(body),
            Some("application/x-www-form-urlencoded"),
        );
        if !response.ok && response.error.as_ref().is_some_and(|error| error.retryable) {
            self.enqueue(&request, &options, &token);
        }
        response
    }

    /// Read a leaderboard. The private-leaderboard hash is generated here.
    pub fn get_scores(&self, options: ListOptions) -> Response {
        let mut query = vec![
            format!("game={}", self.game_id),
            format!("leaderboard_id={}", options.leaderboard_id),
        ];
        for (key, value) in [
            ("page", options.page.map(|value| value.to_string())),
            ("limit", options.limit.map(|value| value.to_string())),
            ("order", options.order),
            ("tags", options.tags),
            ("startTime", options.start_time),
            ("endTime", options.end_time),
            ("env", options.env),
        ] {
            if let Some(value) = value.filter(|value| !value.is_empty()) {
                query.push(format!("{key}={}", percent_encode(&value)));
            }
        }
        if let Some(player) = options.player.filter(|value| !value.is_empty()) {
            query.push(format!("player={}", percent_encode(&player)));
        }
        if let Some(include) = options.include_player.filter(|value| !value.is_empty()) {
            query.push(format!(
                "includePlayer={}",
                percent_encode(&crate::protocol::base64_encode(&include))
            ));
        }
        let token = options.token.unwrap_or_else(|| self.token.clone());
        if !token.is_empty() {
            query.push(format!("token={}", percent_encode(&token)));
        }
        query.push(format!(
            "hash={}",
            build_list_hash(&self.secret, self.game_id, options.leaderboard_id)
        ));

        self.request_with_retry(
            "GET",
            &format!("{}/scores/list.php?{}", self.api_base, query.join("&")),
            None,
            None,
        )
    }

    /// Open the Discord page and poll until the player logs in (max 3 minutes).
    pub fn login(&mut self, options: LoginOptions) -> Response {
        if self.logged_in() {
            return Response {
                ok: true,
                status: 200,
                data: self.session_data(),
                error: None,
            };
        }
        let start = self.request_with_retry(
            "POST",
            &format!("{}/login-start.php", self.auth_base),
            None,
            None,
        );
        if !start.ok {
            return start;
        }
        let session = start
            .data
            .get("session_token")
            .and_then(Value::as_str)
            .unwrap_or_default()
            .to_string();
        if session.is_empty() {
            return error_response("LoginError", "No session token returned.", start.status);
        }

        let verification_url = format!(
            "{}/discord/login.php?session={}",
            self.auth_base,
            percent_encode(&session)
        );
        if options.open_browser {
            open_browser(&verification_url);
        }

        let polls = if options.max_polls == 0 {
            MAX_POLLS
        } else {
            options.max_polls
        };
        for _ in 0..polls {
            std::thread::sleep(POLL_INTERVAL);
            let poll = self.request(
                "GET",
                &format!(
                    "{}/check-session.php?session={}",
                    self.auth_base,
                    percent_encode(&session)
                ),
                None,
                None,
            );
            if poll.ok && poll.data.get("logged").and_then(Value::as_bool) == Some(true) {
                self.token = poll
                    .data
                    .get("token")
                    .and_then(Value::as_str)
                    .unwrap_or_default()
                    .to_string();
                self.username = poll
                    .data
                    .get("username")
                    .and_then(Value::as_str)
                    .unwrap_or_default()
                    .to_string();
                self.user_id = poll.data.get("user_id").and_then(Value::as_i64).unwrap_or(0);
                if let Some(path) = &self.token_path {
                    let _ = self.save_token(path);
                }
                return Response {
                    ok: true,
                    status: poll.status,
                    data: self.session_data(),
                    error: None,
                };
            }
            if !poll.ok && poll.error.as_ref().is_some_and(|error| !error.retryable) {
                return poll;
            }
        }
        error_response(
            "LoginTimeout",
            "Login was not completed within 3 minutes.",
            0,
        )
    }

    pub fn restore_session(&mut self) -> Response {
        if !self.logged_in() {
            return error_response("NotLoggedIn", "No player token.", 0);
        }
        let response = self.request(
            "GET",
            &format!(
                "{}/check-token.php?token={}&game={}",
                self.auth_base,
                percent_encode(&self.token),
                self.game_id
            ),
            None,
            None,
        );
        if !response.ok {
            return response;
        }
        let valid = response.data.get("valid").and_then(Value::as_bool) == Some(true);
        let banned = response.data.get("is_banned").and_then(Value::as_bool) == Some(true);
        if !valid || banned {
            self.clear_token();
            return Response {
                ok: true,
                status: response.status,
                data: json!({ "valid": false }),
                error: None,
            };
        }
        if let Some(token) = response.data.get("token").and_then(Value::as_str) {
            self.token = token.to_string();
        }
        if let Some(username) = response.data.get("username").and_then(Value::as_str) {
            self.username = username.to_string();
        }
        if let Some(user_id) = response.data.get("user_id").and_then(Value::as_i64) {
            self.user_id = user_id;
        }
        if let Some(path) = &self.token_path {
            let _ = self.save_token(path);
        }
        Response {
            ok: true,
            status: response.status,
            data: self.session_data(),
            error: None,
        }
    }

    pub fn logout(&mut self) -> Response {
        let token = std::mem::take(&mut self.token);
        self.username.clear();
        self.user_id = 0;
        if token.is_empty() {
            return Response {
                ok: true,
                status: 200,
                data: json!({}),
                error: None,
            };
        }
        self.request(
            "POST",
            &format!(
                "{}/player-logout.php?token={}",
                self.api_base,
                percent_encode(&token)
            ),
            None,
            None,
        )
    }

    pub fn save_token(&self, path: impl AsRef<Path>) -> std::io::Result<()> {
        if self.token.is_empty() {
            return Ok(());
        }
        if let Some(parent) = path.as_ref().parent() {
            fs::create_dir_all(parent)?;
        }
        fs::write(path, self.session_data().to_string())
    }

    pub fn load_token(&mut self, path: impl AsRef<Path>) -> bool {
        let Ok(text) = fs::read_to_string(path) else {
            return false;
        };
        let Ok(data) = serde_json::from_str::<Value>(&text) else {
            return false;
        };
        self.token = data
            .get("token")
            .and_then(Value::as_str)
            .unwrap_or_default()
            .to_string();
        self.username = data
            .get("username")
            .and_then(Value::as_str)
            .unwrap_or_default()
            .to_string();
        self.user_id = data.get("user_id").and_then(Value::as_i64).unwrap_or(0);
        self.logged_in()
    }

    pub fn sync(&mut self, operations: Option<Vec<Value>>) -> Response {
        let batch: Vec<Value> = operations.unwrap_or_else(|| self.queue.clone());
        let batch: Vec<Value> = batch.into_iter().take(MAX_SYNC_BATCH).collect();
        if batch.is_empty() {
            return Response {
                ok: true,
                status: 0,
                data: json!({ "results": [] }),
                error: None,
            };
        }
        let body = json!({ "operations": batch }).to_string();
        let response = self.request_with_retry(
            "POST",
            &format!("{}/sync.php", self.api_base),
            Some(body),
            Some("application/json"),
        );
        if !response.ok {
            return response;
        }
        let results = response
            .data
            .get("results")
            .and_then(Value::as_array)
            .cloned()
            .unwrap_or_default();
        for entry in &results {
            let status = entry.get("status").and_then(Value::as_str).unwrap_or_default();
            let op_id = entry.get("op_id").and_then(Value::as_str).unwrap_or_default();
            if status == "applied" || status == "duplicate" {
                self.remove_operation(op_id);
            } else if status == "failed" {
                let code = entry.get("error").and_then(Value::as_str).unwrap_or_default();
                if code != "RateLimitExceeded" && code != "MaintenanceMode" && !code.starts_with("Network") {
                    self.remove_operation(op_id);
                }
            }
        }
        Response {
            ok: true,
            status: response.status,
            data: json!({ "results": results }),
            error: None,
        }
    }

    pub fn flush_queue(&mut self) -> Response {
        self.sync(None)
    }

    fn enqueue(&mut self, request: &crate::protocol::ScoreRequest, options: &ScoreOptions, token: &str) {
        if self.queue.iter().any(|operation| {
            operation
                .get("payload")
                .and_then(|payload| payload.get("hash"))
                .and_then(Value::as_str)
                == Some(request.hash.as_str())
        }) {
            return;
        }
        let mut payload = json!({
            "game": self.game_id,
            "score": options.score,
            "player": request.player_base64,
            "hash": request.hash,
        });
        if let Some(leaderboard) = options.leaderboard_id {
            payload["leaderboard_id"] = json!(leaderboard);
        }
        if !options.tags.is_empty() {
            payload["tags"] = json!(options.tags);
        }
        for (key, value) in [
            ("insertMode", options.insert_mode.as_deref()),
            ("data", Some(options.data.as_str())),
            ("env", options.env.as_deref()),
        ] {
            if let Some(value) = value.filter(|value| !value.is_empty()) {
                payload[key] = json!(value);
            }
        }
        if !token.is_empty() {
            payload["token"] = json!(token);
        }
        self.queue.push(json!({
            "op_id": operation_id(),
            "type": "score.submit",
            "payload": payload,
        }));
    }

    fn remove_operation(&mut self, op_id: &str) {
        self.queue.retain(|operation| {
            operation.get("op_id").and_then(Value::as_str) != Some(op_id)
        });
    }

    fn request_with_retry(
        &self,
        method: &str,
        url: &str,
        body: Option<String>,
        content_type: Option<&str>,
    ) -> Response {
        let mut response = error_response("NetworkError", "Request failed.", 0);
        for attempt in 0..=2 {
            response = self.request(method, url, body.clone(), content_type);
            if response.ok || response.error.as_ref().is_some_and(|error| !error.retryable) {
                return response;
            }
            if attempt < 2 {
                std::thread::sleep(Duration::from_millis(750 * (1 << attempt)));
            }
        }
        response
    }

    fn request(
        &self,
        method: &str,
        url: &str,
        body: Option<String>,
        content_type: Option<&str>,
    ) -> Response {
        let request = self.agent.request(method, url).set("Accept", "application/json");
        let result = if let Some(body) = body {
            request
                .set("Content-Type", content_type.unwrap_or("text/plain"))
                .send_string(&body)
        } else {
            request.call()
        };

        match result {
            Ok(response) => {
                let status = response.status();
                let text = response.into_string().unwrap_or_default();
                parse_response(status, &text)
            }
            Err(ureq::Error::Status(status, response)) => {
                let text = response.into_string().unwrap_or_default();
                parse_response(status, &text)
            }
            Err(error) => error_response("NetworkError", &error.to_string(), 0),
        }
    }
}

fn parse_response(status: u16, text: &str) -> Response {
    let data: Value = if text.trim().is_empty() {
        json!({})
    } else {
        match serde_json::from_str(text) {
            Ok(value) => value,
            Err(_) => {
                return error_response_with(
                    "InvalidResponse",
                    "Server returned invalid JSON.",
                    status,
                    status >= 500,
                )
            }
        }
    };
    let reported = data.get("status").and_then(Value::as_u64).unwrap_or(status as u64) as u16;
    if status >= 400 || reported >= 400 {
        let code = data
            .get("code")
            .and_then(Value::as_str)
            .unwrap_or("HttpError")
            .to_string();
        let message = data
            .get("message")
            .and_then(Value::as_str)
            .map(str::to_string)
            .unwrap_or_else(|| format!("Request failed with status {status}."));
        let retryable = is_retryable(&code, status);
        return Response {
            ok: false,
            status,
            data,
            error: Some(ApiError {
                code,
                message,
                status,
                retryable,
            }),
        };
    }
    Response {
        ok: true,
        status,
        data,
        error: None,
    }
}

fn error_response(code: &str, message: &str, status: u16) -> Response {
    error_response_with(code, message, status, false)
}

fn error_response_with(code: &str, message: &str, status: u16, retryable: bool) -> Response {
    Response {
        ok: false,
        status,
        data: json!({}),
        error: Some(ApiError {
            code: code.to_string(),
            message: message.to_string(),
            status,
            retryable,
        }),
    }
}

fn is_retryable(code: &str, status: u16) -> bool {
    status == 429
        || status >= 500
        || matches!(code, "NetworkError" | "RateLimitExceeded" | "MaintenanceMode")
}

fn operation_id() -> String {
    static COUNTER: AtomicU64 = AtomicU64::new(0);
    let count = COUNTER.fetch_add(1, Ordering::Relaxed);
    let nanos = SystemTime::now()
        .duration_since(UNIX_EPOCH)
        .map(|duration| duration.as_nanos())
        .unwrap_or(0);
    format!("{nanos:032x}{count:08x}")
}

fn open_browser(url: &str) {
    let result = if cfg!(target_os = "windows") {
        Command::new("cmd").args(["/c", "start", "", url]).spawn()
    } else if cfg!(target_os = "macos") {
        Command::new("open").arg(url).spawn()
    } else {
        Command::new("xdg-open").arg(url).spawn()
    };
    let _ = result;
}
