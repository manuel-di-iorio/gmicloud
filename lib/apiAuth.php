<?php
require_once __DIR__ . '/rateLimit.php';
require_once __DIR__ . '/request.php';
require_once __DIR__ . '/apiTokens.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Game.php';
require_once __DIR__ . '/../models/Team.php';

/**
 * Raw Authorization header value, or null when absent.
 * Supports Apache/FastCGI variants; the value is never logged or echoed.
 */
function api_auth_header(): ?string {
  foreach (['HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION'] as $key) {
    if (!empty($_SERVER[$key]) && is_string($_SERVER[$key])) {
      return trim($_SERVER[$key]);
    }
  }
  if (function_exists('getallheaders')) {
    $headers = getallheaders();
    if (is_array($headers)) {
      foreach ($headers as $name => $value) {
        if (strcasecmp((string)$name, 'Authorization') === 0 && is_string($value) && $value !== '') {
          return trim($value);
        }
      }
    }
  }
  return null;
}

/** True when the request carries any Authorization header (valid or not). */
function api_auth_has_authorization(): bool {
  $header = api_auth_header();
  return $header !== null && $header !== '';
}

/** Client IP used for usage tracking and rate limits. */
function api_auth_client_ip(): string {
  return request_client_ip('unknown');
}

/** Check whether an auth context holds a scope. */
function api_token_can(array $context, string $scope): bool {
  return in_array($scope, $context['scopes'] ?? [], true);
}

/** 403 InsufficientScope when the token lacks a required scope. */
function api_token_require_scope(array $context, string $scope): void {
  if (!api_token_can($context, $scope)) {
    api_reply_error('Insufficient scope: ' . $scope . ' is required', 'InsufficientScope', 403);
  }
}

/**
 * Authenticate an API token from the Authorization: Bearer gmi_... header.
 *
 * - $requiredScopes: every listed scope must be granted (403 otherwise).
 * - $optional: when true, a missing header returns null instead of 401.
 * - $rateLimit: [maxRequests, windowSeconds] for the per-token limiter.
 *
 * Returns null (optional mode) or a context array:
 *   ['token_id', 'user_id', 'name', 'token_prefix', 'scopes', 'token', 'user']
 */
function api_authenticate_bearer(array $requiredScopes = [], bool $optional = false, array $rateLimit = [120, 60]): ?array {
  $header = api_auth_header();

  if ($header === null || $header === '') {
    if ($optional) {
      return null;
    }
    api_reply_error('Authentication required', 'AuthenticationRequired', 401);
  }

  if (!preg_match('/^Bearer\s+(\S+)$/i', $header, $m)) {
    api_reply_error('Invalid API token', 'InvalidToken', 401);
  }
  $raw = $m[1];
  if (!preg_match('/^gmi_[A-Za-z0-9_-]{20,128}$/', $raw)) {
    api_reply_error('Invalid API token', 'InvalidToken', 401);
  }

  $row = ApiToken::findByHash(api_token_hash($raw));
  if (!$row) {
    api_reply_error('Invalid API token', 'InvalidToken', 401);
  }
  if (!empty($row['revoked_at'])) {
    api_reply_error('API token has been revoked', 'InvalidToken', 401);
  }
  if (!empty($row['expires_at']) && strtotime((string)$row['expires_at']) !== false && strtotime((string)$row['expires_at']) <= time()) {
    api_reply_error('API token has expired', 'InvalidToken', 401);
  }

  $userResult = User::getById((string)(int)$row['user_id']);
  $user = $userResult && $userResult->num_rows ? $userResult->fetch_assoc() : null;
  if (!$user || (int)($user['approved'] ?? 0) !== 1) {
    api_reply_error('Account is not active', 'InvalidToken', 401);
  }

  $scopes = ApiToken::decodeScopes($row['scopes'] ?? '[]');
  $context = [
    'token_id' => (int)$row['id'],
    'user_id' => (int)$user['id'],
    'name' => (string)$row['name'],
    'token_prefix' => (string)$row['token_prefix'],
    'scopes' => $scopes,
    'token' => $row,
    'user' => $user,
  ];

  if (function_exists('request_log_set_token')) {
    request_log_set_token((int)$row['id']);
  } else {
    $GLOBALS['gmi_request_token_id'] = (int)$row['id'];
  }

  foreach ($requiredScopes as $scope) {
    api_token_require_scope($context, (string)$scope);
  }

  // Rate limit per IP (shared) and per token. Never include the raw token.
  // Each limit class (read 120/min, write 30/min, destructive 10/min, renew
  // 10/min) uses its own bucket so a burst of writes cannot exhaust reads.
  check_rate_limit('api_token_ip', 600, 60);
  $limitMax = max(1, (int)($rateLimit[0] ?? 120));
  $limitWindow = max(1, (int)($rateLimit[1] ?? 60));
  $limitBucket = (string)($rateLimit[2] ?? ('api_token_' . $limitMax . '_' . $limitWindow));
  check_rate_limit($limitBucket, $limitMax, $limitWindow, 'token:' . (int)$row['id']);

  // Usage tracking, throttled to one write per minute by ApiToken::touch().
  ApiToken::touch((int)$row['id'], api_auth_client_ip());

  return $context;
}

/** Read JSON or form body for PATCH/DELETE/POST management handlers. */
function api_request_data(): array {
  static $data = null;
  if ($data !== null) {
    return $data;
  }
  $contentType = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
  if (str_contains($contentType, 'application/json')) {
    $raw = file_get_contents('php://input');
    $decoded = json_decode((string)$raw, true);
    $data = is_array($decoded) ? $decoded : [];
    return $data;
  }
  $data = $_POST;
  if (empty($data) && in_array(strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')), ['PATCH', 'PUT', 'DELETE'], true)) {
    $raw = file_get_contents('php://input');
    if (is_string($raw) && $raw !== '') {
      parse_str($raw, $parsed);
      if (is_array($parsed)) {
        $data = $parsed;
      }
    }
  }
  return $data;
}

/** JSON success response and exit. */
function api_json_response(array $payload, int $status = 200): void {
  http_response_code($status);
  header('Content-Type: application/json');
  echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
  exit;
}

/**
 * Game accessible for reading: owner or any team member (same rule as the
 * dashboard game pages via Game::getByIdWithAccess).
 */
function api_game_for_read(int $gameId, int $userId): ?array {
  global $dbTableGames, $dbTableTeams, $dbTableTeamMembers;
  $sql = "SELECT G.game_id, G.name, G.user_id, G.team_id, G.require_player_auth, G.created_at, G.updated_at,
                 T.name AS team_name
          FROM $dbTableGames G
          LEFT JOIN $dbTableTeams T ON T.team_id = G.team_id
          LEFT JOIN $dbTableTeamMembers TM ON G.team_id = TM.team_id AND TM.user_id = ?
          WHERE G.game_id = ? AND (G.user_id = ? OR TM.id IS NOT NULL)
          LIMIT 1";
  $result = exec_query($sql, ["iii", $userId, $gameId, $userId]);
  if (!$result || !$result->num_rows) {
    return null;
  }
  $row = $result->fetch_assoc();
  if ((int)$row['user_id'] === $userId) {
    $row['_role'] = 'owner';
  } elseif (!empty($row['team_id']) && Team::isAdmin((int)$row['team_id'], $userId)) {
    $row['_role'] = 'team_admin';
  } else {
    $row['_role'] = 'team_member';
  }
  return $row;
}

/**
 * Game accessible for write operations: owner or team admin of the game team.
 */
function api_game_for_write(int $gameId, int $userId): ?array {
  global $dbTableGames, $dbTableUsers, $dbTableTeams;
  $sql = "SELECT G.game_id, G.name, G.user_id, G.team_id, G.require_player_auth, G.created_at, G.updated_at,
                 T.name AS team_name
          FROM $dbTableGames G
          LEFT JOIN $dbTableTeams T ON T.team_id = G.team_id
          WHERE G.game_id = ? LIMIT 1";
  $result = exec_query($sql, ["i", $gameId]);
  if (!$result || !$result->num_rows) {
    return null;
  }
  $row = $result->fetch_assoc();
  if ((int)$row['user_id'] === $userId) {
    $row['_role'] = 'owner';
    return $row;
  }
  if (!empty($row['team_id']) && Team::isAdmin((int)$row['team_id'], $userId)) {
    $row['_role'] = 'team_admin';
    return $row;
  }
  return null;
}

/** Public game representation (never includes client_secret). */
function api_game_payload(array $row): array {
  global $dbTableScores, $dbTablePlayers, $dbTableLeaderboards, $dbTableBans;
  $gameId = (int)$row['game_id'];
  $leaderboards = Game::getLeaderboardCountByGame($gameId);
  $scores = exec_query("SELECT COUNT(*) AS c FROM $dbTableScores WHERE game_id = ?", ["i", $gameId]);
  $players = exec_query("SELECT COUNT(DISTINCT player_id) AS c FROM $dbTableScores WHERE game_id = ?", ["i", $gameId]);
  $bans = exec_query("SELECT COUNT(*) AS c FROM $dbTableBans WHERE game_id = ?", ["i", $gameId]);
  return [
    'game_id' => $gameId,
    'name' => (string)$row['name'],
    'team_id' => $row['team_id'] !== null ? (int)$row['team_id'] : null,
    'team_name' => $row['team_name'] ?? null,
    'require_player_auth' => (bool)($row['require_player_auth'] ?? false),
    'role' => $row['_role'] ?? null,
    'leaderboards_count' => (int)$leaderboards,
    'scores_count' => (int)($scores->fetch_assoc()['c'] ?? 0),
    'players_count' => (int)($players->fetch_assoc()['c'] ?? 0),
    'bans_count' => (int)($bans->fetch_assoc()['c'] ?? 0),
    'created_at' => $row['created_at'] ?? null,
    'updated_at' => $row['updated_at'] ?? null,
  ];
}

/** Public team representation. */
function api_team_payload(array $row): array {
  return [
    'team_id' => (int)($row['team_id'] ?? 0),
    'name' => (string)($row['name'] ?? ''),
    'role' => (string)($row['role'] ?? 'member'),
    'member_count' => (int)($row['member_count'] ?? 0),
    'created_at' => $row['created_at'] ?? null,
    'updated_at' => $row['updated_at'] ?? null,
  ];
}

/** Public team member representation (never includes Discord IDs). */
function api_team_member_payload(array $row): array {
  return [
    'membership_id' => (int)($row['id'] ?? 0),
    'user_id' => (int)($row['user_id'] ?? 0),
    'username' => (string)($row['username'] ?? ''),
    'role' => (string)($row['role'] ?? 'member'),
    'created_at' => $row['created_at'] ?? null,
  ];
}

/** Team readable by the user (any member), with the user's role and member count. */
function api_team_for_read(int $teamId, int $userId): ?array {
  $team = Team::getById($teamId);
  if (!$team) {
    return null;
  }
  $memberResult = Team::getMember($teamId, $userId);
  if (!$memberResult || !$memberResult->num_rows) {
    return null;
  }
  $member = $memberResult->fetch_assoc();
  $team['role'] = (string)($member['role'] ?? 'member');
  $team['member_count'] = Team::countMembers($teamId);
  return $team;
}

/** Require a team admin for write operations (404 for non-members, 403 for members). */
function api_team_require_admin(int $teamId, int $userId): array {
  $team = Team::getById($teamId);
  if (!$team || !Team::isMember($teamId, $userId)) {
    api_reply_error('Team not found', 'NotFoundError', 404);
  }
  if (!Team::isAdmin($teamId, $userId)) {
    api_reply_error('Team admin role required', 'AuthorizationError', 403);
  }
  return $team;
}

/** Require the explicit confirmation value for destructive actions. */
function api_require_confirmation(string $provided, string $expected, string $field = 'confirm'): void {
  if ($expected === '' || !hash_equals($expected, $provided)) {
    api_reply_error('Explicit confirmation required: send ' . $field . ' with the exact resource name', 'ValidationError', 400);
  }
}

/** Public leaderboard representation. */
function api_leaderboard_payload(array $row): array {
  $out = [
    'leaderboard_id' => (int)($row['leaderboard_id'] ?? 0),
    'game_id' => isset($row['game_id']) ? (int)$row['game_id'] : null,
    'name' => (string)($row['name'] ?? ''),
    'description' => isset($row['description']) && $row['description'] !== '' ? (string)$row['description'] : null,
    'is_private' => !empty($row['is_private']),
    'created_at' => $row['created_at'] ?? null,
    'updated_at' => $row['updated_at'] ?? null,
  ];
  if (array_key_exists('score_count', $row) && $row['score_count'] !== null) {
    $out['score_count'] = (int)$row['score_count'];
  }
  return $out;
}

/** Public ban representation. */
function api_ban_payload(array $row): array {
  return [
    'ban_id' => (int)($row['ban_id'] ?? 0),
    'player_id' => (int)($row['player_id'] ?? 0),
    'player_name' => (string)($row['player_name'] ?? ''),
    'ip' => isset($row['ip']) && $row['ip'] !== '' ? (string)$row['ip'] : null,
    'game_id' => isset($row['game_id']) ? (int)$row['game_id'] : null,
    'created_at' => $row['created_at'] ?? null,
  ];
}

/** Public API token metadata (never includes the raw token or its hash). */
function api_token_payload(array $row): array {
  $scopes = isset($row['scopes']) && is_array($row['scopes'])
    ? $row['scopes']
    : ApiToken::decodeScopes($row['scopes'] ?? '[]');
  return [
    'id' => (int)($row['id'] ?? 0),
    'name' => (string)($row['name'] ?? ''),
    'token_prefix' => (string)($row['token_prefix'] ?? ''),
    'scopes' => array_values($scopes),
    'status' => api_token_status($row),
    'created_at' => $row['created_at'] ?? null,
    'last_used_at' => $row['last_used_at'] ?? null,
    'last_used_ip' => $row['last_used_ip'] ?? null,
    'expires_at' => $row['expires_at'] ?? null,
    'revoked_at' => $row['revoked_at'] ?? null,
  ];
}
