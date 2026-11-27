package gmicloud

import (
	"bytes"
	"context"
	"crypto/rand"
	"encoding/hex"
	"encoding/json"
	"errors"
	"fmt"
	"io"
	"net/http"
	"net/url"
	"os"
	"os/exec"
	"path/filepath"
	"runtime"
	"strconv"
	"strings"
	"time"
)

const (
	productionHost = "https://gmicloud.altervista.org"
	localhostHost  = "http://localhost:8080"
	defaultTimeout = 15 * time.Second
	pollInterval   = 3 * time.Second
	maxPolls       = 60
)

// APIError is the error payload returned by the SDK.
type APIError struct {
	Code      string `json:"code"`
	Message   string `json:"message"`
	Status    int    `json:"status"`
	Retryable bool   `json:"retryable"`
}

func (e *APIError) Error() string {
	if e == nil {
		return ""
	}
	return e.Code + ": " + e.Message
}

// Response is returned by every API call.
type Response struct {
	OK     bool           `json:"ok"`
	Status int            `json:"status"`
	Data   map[string]any `json:"data"`
	Error  *APIError      `json:"error,omitempty"`
}

// Config configures a Client.
type Config struct {
	GameID      int
	Secret      string
	Environment string // "production" (default) or "localhost"
	Timeout     time.Duration
	Retries     int
	TokenPath   string
	OpenURL     func(string) error
}

// Client is a GMI Cloud API client.
type Client struct {
	GameID      int
	Secret      string
	APIBase     string
	AuthBase    string
	Token       string
	Username    string
	UserID      int64
	TokenPath   string
	Queue       []SyncOperation
	openURL     func(string) error
	httpClient  *http.Client
	retries     int
}

// SyncOperation is one queued score.submit operation.
type SyncOperation struct {
	OpID    string         `json:"op_id"`
	Type    string         `json:"type"`
	Payload map[string]any `json:"payload"`
}

// ScoreOptions are the arguments of SendScore.
type ScoreOptions struct {
	LeaderboardID *int
	Score         any
	Player        string
	Tags          string
	InsertMode    string
	Data          string
	Env           string
	Token         string
}

// ListOptions are the arguments of GetScores.
type ListOptions struct {
	LeaderboardID int
	Page          *int
	Limit         *int
	Order         string
	Tags          string
	Player        any
	IncludePlayer string
	StartTime     string
	EndTime       string
	Env           string
	Token         string
}

// LoginOptions are the arguments of Login.
type LoginOptions struct {
	OpenBrowser  *bool
	PollInterval time.Duration
	MaxPolls     int
}

// New creates a client. The zero values use production, a 15s timeout and two retries.
func New(config Config) (*Client, error) {
	if config.GameID <= 0 {
		return nil, errors.New("gmicloud: GameID is required")
	}
	if config.Secret == "" {
		return nil, errors.New("gmicloud: Secret is required")
	}
	host := productionHost
	if config.Environment == "localhost" {
		host = localhostHost
	}
	timeout := config.Timeout
	if timeout <= 0 {
		timeout = defaultTimeout
	}
	openURL := config.OpenURL
	if openURL == nil {
		openURL = openSystemBrowser
	}
	retries := config.Retries
	if retries <= 0 {
		retries = 2
	}
	client := &Client{
		GameID:    config.GameID,
		Secret:    config.Secret,
		APIBase:   host + "/api/v1",
		AuthBase:  host + "/player-auth",
		TokenPath: config.TokenPath,
		openURL:   openURL,
		retries:   retries,
		httpClient: &http.Client{
			Timeout: timeout,
		},
	}
	if config.TokenPath != "" {
		_ = client.LoadToken(config.TokenPath)
	}
	return client, nil
}

// LoggedIn reports whether a player token is available.
func (c *Client) LoggedIn() bool { return c.Token != "" }

// Session returns the current player session.
func (c *Client) Session() map[string]any {
	return map[string]any{"token": c.Token, "username": c.Username, "user_id": c.UserID}
}

// SendScore submits a score. Guests pass Player; logged-in players ignore it.
func (c *Client) SendScore(ctx context.Context, options ScoreOptions) Response {
	playerName := options.Player
	token := options.Token
	if c.LoggedIn() && options.Token == "" {
		playerName = c.Username
		token = c.Token
	}
	request := BuildScoreRequest(c.Secret, c.GameID, options.LeaderboardID, options.Tags, options.Score, playerName)

	body := request.Body
	for _, field := range []struct{ key, value string }{
		{"insertMode", options.InsertMode},
		{"data", options.Data},
		{"env", options.Env},
	} {
		if field.value != "" {
			body += "&" + field.key + "=" + PercentEncode(field.value)
		}
	}
	if token != "" {
		body += "&token=" + PercentEncode(token)
	}

	response := c.requestWithRetry(ctx, http.MethodPost, c.APIBase+"/scores/add.php", body, "application/x-www-form-urlencoded")
	if !response.OK && response.Error != nil && response.Error.Retryable {
		c.enqueue(request, options, token)
	}
	return response
}

// GetScores reads a leaderboard. The private-leaderboard hash is generated here.
func (c *Client) GetScores(ctx context.Context, options ListOptions) Response {
	query := url.Values{}
	query.Set("game", strconv.Itoa(c.GameID))
	query.Set("leaderboard_id", strconv.Itoa(options.LeaderboardID))
	setOptional(query, "page", intPointer(options.Page))
	setOptional(query, "limit", intPointer(options.Limit))
	setOptional(query, "order", options.Order)
	setOptional(query, "tags", options.Tags)
	setOptional(query, "startTime", options.StartTime)
	setOptional(query, "endTime", options.EndTime)
	setOptional(query, "env", options.Env)

	if options.Player != nil {
		switch player := options.Player.(type) {
		case string:
			if player != "" {
				query.Set("player", Base64Encode(player))
			}
		default:
			query.Set("player", fmt.Sprint(player))
		}
	}
	if options.IncludePlayer != "" {
		query.Set("includePlayer", Base64Encode(options.IncludePlayer))
	}
	token := options.Token
	if token == "" {
		token = c.Token
	}
	if token != "" {
		query.Set("token", token)
	}
	query.Set("hash", BuildListHash(c.Secret, c.GameID, options.LeaderboardID))

	return c.requestWithRetry(ctx, http.MethodGet, c.APIBase+"/scores/list.php?"+query.Encode(), "", "")
}

// Login opens the Discord page and polls until the player logs in (max 3 minutes).
func (c *Client) Login(ctx context.Context, options LoginOptions) Response {
	if c.LoggedIn() {
		return Response{OK: true, Status: 200, Data: c.Session()}
	}
	start := c.requestWithRetry(ctx, http.MethodPost, c.AuthBase+"/login-start.php", "", "")
	if !start.OK {
		return start
	}
	session, _ := start.Data["session_token"].(string)
	if session == "" {
		return errorResponse("LoginError", "No session token returned.", start.Status, false)
	}

	if options.OpenBrowser == nil || *options.OpenBrowser {
		_ = c.openURL(c.AuthBase + "/discord/login.php?session=" + PercentEncode(session))
	}
	interval := options.PollInterval
	if interval <= 0 {
		interval = pollInterval
	}
	attempts := options.MaxPolls
	if attempts <= 0 {
		attempts = maxPolls
	}

	for attempt := 0; attempt < attempts; attempt++ {
		select {
		case <-ctx.Done():
			return errorResponse("LoginCancelled", ctx.Err().Error(), 0, false)
		case <-time.After(interval):
		}
		poll := c.request(ctx, http.MethodGet, c.AuthBase+"/check-session.php?session="+PercentEncode(session), "", "")
		if poll.OK {
			if logged, _ := poll.Data["logged"].(bool); logged {
				c.Token, _ = poll.Data["token"].(string)
				c.Username, _ = poll.Data["username"].(string)
				c.UserID = intValue(poll.Data["user_id"])
				if c.TokenPath != "" {
					_ = c.SaveToken(c.TokenPath)
				}
				return Response{OK: true, Status: poll.Status, Data: c.Session()}
			}
			continue
		}
		if poll.Error != nil && !poll.Error.Retryable {
			return poll
		}
	}
	return errorResponse("LoginTimeout", "Login was not completed within 3 minutes.", 0, false)
}

// RestoreSession validates the current token with check-token.php.
func (c *Client) RestoreSession(ctx context.Context) Response {
	if c.Token == "" {
		return errorResponse("NotLoggedIn", "No player token.", 0, false)
	}
	response := c.request(ctx, http.MethodGet, c.AuthBase+"/check-token.php?token="+PercentEncode(c.Token)+"&game="+strconv.Itoa(c.GameID), "", "")
	if !response.OK {
		return response
	}
	valid, _ := response.Data["valid"].(bool)
	banned, _ := response.Data["is_banned"].(bool)
	if !valid || banned {
		c.ClearToken()
		return Response{OK: true, Status: response.Status, Data: map[string]any{"valid": false}}
	}
	if token, ok := response.Data["token"].(string); ok && token != "" {
		c.Token = token
	}
	if username, ok := response.Data["username"].(string); ok {
		c.Username = username
	}
	if userID, ok := response.Data["user_id"]; ok {
		c.UserID = intValue(userID)
	}
	if c.TokenPath != "" {
		_ = c.SaveToken(c.TokenPath)
	}
	return Response{OK: true, Status: response.Status, Data: c.Session()}
}

// Logout clears the local token and calls the player-logout endpoint.
func (c *Client) Logout(ctx context.Context) Response {
	token := c.Token
	c.ClearToken()
	if token == "" {
		return Response{OK: true, Status: 200, Data: map[string]any{}}
	}
	return c.request(ctx, http.MethodPost, c.APIBase+"/player-logout.php?token="+PercentEncode(token), "", "")
}

// SaveToken persists the session as plain JSON. Use a platform keystore in production.
func (c *Client) SaveToken(path string) error {
	if c.Token == "" {
		return nil
	}
	if err := os.MkdirAll(filepath.Dir(path), 0o755); err != nil {
		return err
	}
	data, err := json.Marshal(c.Session())
	if err != nil {
		return err
	}
	return os.WriteFile(path, data, 0o600)
}

// LoadToken restores a session saved with SaveToken.
func (c *Client) LoadToken(path string) error {
	data, err := os.ReadFile(path)
	if err != nil {
		return err
	}
	var session struct {
		Token    string `json:"token"`
		Username string `json:"username"`
		UserID   int64  `json:"user_id"`
	}
	if err := json.Unmarshal(data, &session); err != nil {
		return err
	}
	c.Token = session.Token
	c.Username = session.Username
	c.UserID = session.UserID
	return nil
}

// ClearToken forgets the local player session.
func (c *Client) ClearToken() {
	c.Token = ""
	c.Username = ""
	c.UserID = 0
}

// Sync flushes up to 20 queued operations. A nil slice uses the internal queue.
func (c *Client) Sync(ctx context.Context, operations []SyncOperation) Response {
	batch := operations
	if batch == nil {
		batch = c.Queue
	}
	if len(batch) == 0 {
		return Response{OK: true, Data: map[string]any{"results": []any{}}}
	}
	if len(batch) > MaxSyncBatch {
		batch = batch[:MaxSyncBatch]
	}
	payload, err := json.Marshal(map[string]any{"operations": batch})
	if err != nil {
		return errorResponse("ValidationError", err.Error(), 0, false)
	}
	response := c.requestWithRetry(ctx, http.MethodPost, c.APIBase+"/sync.php", string(payload), "application/json")
	if !response.OK {
		return response
	}
	results, _ := response.Data["results"].([]any)
	for _, raw := range results {
		entry, ok := raw.(map[string]any)
		if !ok {
			continue
		}
		status, _ := entry["status"].(string)
		opID, _ := entry["op_id"].(string)
		if status == "applied" || status == "duplicate" {
			c.removeOperation(opID)
			continue
		}
		if status == "failed" {
			code, _ := entry["error"].(string)
			if code != "RateLimitExceeded" && code != "MaintenanceMode" && !strings.HasPrefix(code, "Network") {
				c.removeOperation(opID)
			}
		}
	}
	return Response{OK: true, Status: response.Status, Data: map[string]any{"results": results}}
}

func (c *Client) enqueue(request ScoreRequest, options ScoreOptions, token string) {
	for _, operation := range c.Queue {
		if operation.Payload["hash"] == request.Hash {
			return
		}
	}
	payload := map[string]any{
		"game":   c.GameID,
		"score":  options.Score,
		"player": request.PlayerBase64,
		"hash":   request.Hash,
	}
	if options.LeaderboardID != nil {
		payload["leaderboard_id"] = *options.LeaderboardID
	}
	if options.Tags != "" {
		payload["tags"] = options.Tags
	}
	for key, value := range map[string]string{"insertMode": options.InsertMode, "data": options.Data, "env": options.Env} {
		if value != "" {
			payload[key] = value
		}
	}
	if token != "" {
		payload["token"] = token
	}
	c.Queue = append(c.Queue, SyncOperation{OpID: newOperationID(), Type: "score.submit", Payload: payload})
}

func (c *Client) removeOperation(opID string) {
	filtered := c.Queue[:0]
	for _, operation := range c.Queue {
		if operation.OpID != opID {
			filtered = append(filtered, operation)
		}
	}
	c.Queue = filtered
}

func (c *Client) requestWithRetry(ctx context.Context, method, endpoint, body, contentType string) Response {
	response := errorResponse("NetworkError", "Request failed.", 0, true)
	for attempt := 0; attempt <= c.retries; attempt++ {
		response = c.request(ctx, method, endpoint, body, contentType)
		if response.OK || response.Error == nil || !response.Error.Retryable {
			return response
		}
		if attempt < c.retries {
			select {
			case <-ctx.Done():
				return errorResponse("NetworkError", ctx.Err().Error(), 0, true)
			case <-time.After(time.Duration(750*(1<<attempt)) * time.Millisecond):
			}
		}
	}
	return response
}

func (c *Client) request(ctx context.Context, method, endpoint, body, contentType string) Response {
	var reader io.Reader
	if body != "" {
		reader = bytes.NewBufferString(body)
	}
	request, err := http.NewRequestWithContext(ctx, method, endpoint, reader)
	if err != nil {
		return errorResponse("NetworkError", err.Error(), 0, false)
	}
	request.Header.Set("Accept", "application/json")
	if contentType != "" {
		request.Header.Set("Content-Type", contentType)
	}
	raw, err := c.httpClient.Do(request)
	if err != nil {
		return errorResponse("NetworkError", err.Error(), 0, true)
	}
	defer raw.Body.Close()
	text, err := io.ReadAll(raw.Body)
	if err != nil {
		return errorResponse("NetworkError", err.Error(), raw.StatusCode, true)
	}

	status := raw.StatusCode
	data := map[string]any{}
	if len(text) > 0 {
		if err := json.Unmarshal(text, &data); err != nil {
			return errorResponse("InvalidResponse", "Server returned invalid JSON.", status, status >= 500)
		}
	}
	reported := intValue(data["status"])
	if reported == 0 {
		reported = int64(status)
	}
	if status >= 400 || reported >= 400 {
		code, _ := data["code"].(string)
		if code == "" {
			code = "HttpError"
		}
		message, _ := data["message"].(string)
		if message == "" {
			message = "Request failed with status " + strconv.Itoa(status) + "."
		}
		return Response{OK: false, Status: status, Data: data, Error: &APIError{Code: code, Message: message, Status: status, Retryable: isRetryable(code, status)}}
	}
	return Response{OK: true, Status: status, Data: data}
}

func errorResponse(code, message string, status int, retryable bool) Response {
	return Response{OK: false, Status: status, Data: map[string]any{}, Error: &APIError{Code: code, Message: message, Status: status, Retryable: retryable}}
}

func isRetryable(code string, status int) bool {
	return status == 429 || status >= 500 || code == "NetworkError" || code == "RateLimitExceeded" || code == "MaintenanceMode"
}

func intValue(value any) int64 {
	switch number := value.(type) {
	case float64:
		return int64(number)
	case int:
		return int64(number)
	case int64:
		return number
	case json.Number:
		result, _ := number.Int64()
		return result
	default:
		return 0
	}
}

func intPointer(value *int) string {
	if value == nil {
		return ""
	}
	return strconv.Itoa(*value)
}

func setOptional(values url.Values, key, value string) {
	if value != "" {
		values.Set(key, value)
	}
}

func newOperationID() string {
	buffer := make([]byte, 16)
	if _, err := rand.Read(buffer); err != nil {
		return strconv.FormatInt(time.Now().UnixNano(), 16)
	}
	return hex.EncodeToString(buffer)
}

func openSystemBrowser(target string) error {
	var command *exec.Cmd
	switch runtime.GOOS {
	case "windows":
		command = exec.Command("cmd", "/c", "start", "", target)
	case "darwin":
		command = exec.Command("open", target)
	default:
		command = exec.Command("xdg-open", target)
	}
	return command.Start()
}
