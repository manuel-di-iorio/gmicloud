<?php
require_once __DIR__ . '/../models/ApiToken.php';

/** Maximum lifetime of an API token in days (renewable via POST /api/v1/tokens/renew). */
const API_TOKEN_MAX_EXPIRY_DAYS = 90;

/** Scope catalogue: key => metadata. Write scopes are gated by explicit confirmation and audit logs. */
function api_token_scope_definitions(): array {
  return [
    'games:read'         => ['group' => 'read',  'label' => 'api_token_scope_games_read',         'description' => 'api_token_scope_games_read_desc'],
    'scores:read'        => ['group' => 'read',  'label' => 'api_token_scope_scores_read',        'description' => 'api_token_scope_scores_read_desc'],
    'leaderboards:read'  => ['group' => 'read',  'label' => 'api_token_scope_leaderboards_read',  'description' => 'api_token_scope_leaderboards_read_desc'],
    'analytics:read'     => ['group' => 'read',  'label' => 'api_token_scope_analytics_read',     'description' => 'api_token_scope_analytics_read_desc'],
    'players:read'       => ['group' => 'read',  'label' => 'api_token_scope_players_read',       'description' => 'api_token_scope_players_read_desc'],
    'teams:read'         => ['group' => 'read',  'label' => 'api_token_scope_teams_read',         'description' => 'api_token_scope_teams_read_desc'],
    'storage:read'       => ['group' => 'read',  'label' => 'api_token_scope_storage_read',       'description' => 'api_token_scope_storage_read_desc'],
    'games:write'        => ['group' => 'write', 'label' => 'api_token_scope_games_write',        'description' => 'api_token_scope_games_write_desc'],
    'leaderboards:write' => ['group' => 'write', 'label' => 'api_token_scope_leaderboards_write', 'description' => 'api_token_scope_leaderboards_write_desc'],
    'scores:write'       => ['group' => 'write', 'label' => 'api_token_scope_scores_write',       'description' => 'api_token_scope_scores_write_desc'],
    'players:write'      => ['group' => 'write', 'label' => 'api_token_scope_players_write',      'description' => 'api_token_scope_players_write_desc'],
    'teams:write'        => ['group' => 'write', 'label' => 'api_token_scope_teams_write',        'description' => 'api_token_scope_teams_write_desc'],
    'storage:write'      => ['group' => 'write', 'label' => 'api_token_scope_storage_write',      'description' => 'api_token_scope_storage_write_desc'],
  ];
}

/** @return string[] */
function api_token_allowed_scopes(): array {
  return array_keys(api_token_scope_definitions());
}

/**
 * Validate and normalize a list of scopes.
 * Throws InvalidArgumentException when empty or when it contains unknown scopes.
 *
 * @param mixed $scopes
 * @return string[]
 */
function api_token_validate_scopes($scopes): array {
  if (is_string($scopes)) {
    $scopes = [$scopes];
  }
  if (!is_array($scopes)) {
    throw new InvalidArgumentException('Scopes must be an array.');
  }
  $allowed = api_token_allowed_scopes();
  $clean = [];
  foreach ($scopes as $scope) {
    if (!is_string($scope) || !in_array($scope, $allowed, true)) {
      throw new InvalidArgumentException('Unknown scope.');
    }
    if (!in_array($scope, $clean, true)) {
      $clean[] = $scope;
    }
  }
  if (empty($clean)) {
    throw new InvalidArgumentException('At least one scope is required.');
  }
  return $clean;
}

/** Generate a new raw API token: gmi_ + 32 random bytes in base64url (no padding). */
function api_token_generate_raw(): string {
  return 'gmi_' . rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
}

/** Only the SHA-256 hash of a token is stored in the database. */
function api_token_hash(string $rawToken): string {
  return hash('sha256', $rawToken);
}

/** Short display prefix (e.g. gmi_ab12), never enough to authenticate. */
function api_token_prefix(string $rawToken): string {
  return substr($rawToken, 0, 8);
}

/** Human status for a token row. */
function api_token_status(array $row): string {
  if (!empty($row['revoked_at'])) {
    return 'revoked';
  }
  if (!empty($row['expires_at']) && strtotime((string)$row['expires_at']) !== false && strtotime((string)$row['expires_at']) <= time()) {
    return 'expired';
  }
  return 'active';
}

/**
 * Create an API token. The raw token is returned only in this result and is
 * never stored in clear. Expiry is capped at API_TOKEN_MAX_EXPIRY_DAYS (90).
 *
 * @param string[] $scopes
 * @return array{token:string, record:array<string,mixed>}
 */
function api_token_create(int $userId, string $name, array $scopes, int $expiresInDays = API_TOKEN_MAX_EXPIRY_DAYS): array {
  $userId = (int)$userId;
  if ($userId <= 0) {
    throw new InvalidArgumentException('Invalid user.');
  }
  $name = trim($name);
  if ($name === '' || mb_strlen($name) > 100) {
    throw new InvalidArgumentException('Token name must be 1-100 characters.');
  }
  $scopes = api_token_validate_scopes($scopes);
  $expiresInDays = (int)$expiresInDays;
  if ($expiresInDays < 1 || $expiresInDays > API_TOKEN_MAX_EXPIRY_DAYS) {
    throw new InvalidArgumentException('Token expiry must be between 1 and ' . API_TOKEN_MAX_EXPIRY_DAYS . ' days.');
  }

  $raw = api_token_generate_raw();
  $hash = api_token_hash($raw);
  $prefix = api_token_prefix($raw);
  $expiresAt = date('Y-m-d H:i:s', time() + $expiresInDays * 86400);
  $id = ApiToken::create($userId, $name, $hash, $prefix, $scopes, $expiresAt);

  return [
    'token' => $raw,
    'record' => [
      'id' => $id,
      'user_id' => $userId,
      'name' => $name,
      'token_prefix' => $prefix,
      'scopes' => $scopes,
      'created_at' => date('Y-m-d H:i:s'),
      'expires_at' => $expiresAt,
    ],
  ];
}
