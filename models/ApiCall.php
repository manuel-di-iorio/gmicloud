<?php

class ApiCall {
  public static function filtersFromInput(array $input): array {
    $channel = isset($input['channel']) ? trim((string)$input['channel']) : '';
    if (!in_array($channel, ['site_api', 'sdk', 'player_auth'], true)) {
      $channel = '';
    }
    $method = isset($input['method']) ? strtoupper(trim((string)$input['method'])) : '';
    if ($method !== '' && !preg_match('/^[A-Z]{1,10}$/', $method)) {
      $method = '';
    }
    $gameId = isset($input['game_id']) ? (int)$input['game_id'] : 0;
    $q = isset($input['q']) ? trim((string)$input['q']) : '';
    return [
      'q' => $q,
      'channel' => $channel,
      'method' => $method,
      'game_id' => $gameId > 0 ? $gameId : null,
      'only_errors' => isset($input['only_errors']) && (string)$input['only_errors'] === '1',
      'status_min' => isset($input['status_min']) && $input['status_min'] !== '' && is_numeric($input['status_min']) ? (int)$input['status_min'] : null,
      'status_max' => isset($input['status_max']) && $input['status_max'] !== '' && is_numeric($input['status_max']) ? (int)$input['status_max'] : null,
    ];
  }

  private static function buildWhere(array $filters, string &$types, array &$values): string {
    $where = [];
    $types = '';
    $values = [];

    $q = (string)($filters['q'] ?? '');
    if ($q !== '') {
      $like = '%' . addcslashes($q, "%_\\") . '%';
      $where[] = '(c.path LIKE ? OR c.ip LIKE ? OR u.username LIKE ?)';
      $types .= 'sss';
      $values[] = $like;
      $values[] = $like;
      $values[] = $like;
    }
    $channel = (string)($filters['channel'] ?? '');
    if (in_array($channel, ['site_api', 'sdk', 'player_auth'], true)) {
      $where[] = 'c.channel = ?';
      $types .= 's';
      $values[] = $channel;
    }
    $method = (string)($filters['method'] ?? '');
    if ($method !== '') {
      $where[] = 'c.method = ?';
      $types .= 's';
      $values[] = $method;
    }
    $gameId = (int)($filters['game_id'] ?? 0);
    if ($gameId > 0) {
      $where[] = 'c.game_id = ?';
      $types .= 'i';
      $values[] = $gameId;
    }
    if (!empty($filters['only_errors'])) {
      $where[] = 'c.status >= 400';
    }
    if (isset($filters['status_min']) && $filters['status_min'] !== null) {
      $where[] = 'c.status >= ?';
      $types .= 'i';
      $values[] = (int)$filters['status_min'];
    }
    if (isset($filters['status_max']) && $filters['status_max'] !== null) {
      $where[] = 'c.status <= ?';
      $types .= 'i';
      $values[] = (int)$filters['status_max'];
    }

    return $where ? (' WHERE ' . implode(' AND ', $where)) : '';
  }

  private static function fromSql(): string {
    global $dbTableApiCalls, $dbTableUsers, $dbTableApiTokens, $dbTableGames;
    $table = $dbTableApiCalls ?? 'api_calls';
    return " FROM $table c
      LEFT JOIN $dbTableUsers u ON u.id = c.user_id
      LEFT JOIN $dbTableApiTokens t ON t.id = c.token_id
      LEFT JOIN $dbTableGames g ON g.game_id = c.game_id";
  }

  private static function runQuery($db, string $sql, string $types, array $values) {
    $stmt = $db->prepare($sql);
    if ($types !== '') {
      $refs = [&$types];
      foreach ($values as $key => $unused) {
        $refs[] = &$values[$key];
      }
      call_user_func_array([$stmt, 'bind_param'], $refs);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
    return $result;
  }

  public static function countFiltered(array $filters): int {
    global $db;
    $types = '';
    $values = [];
    $where = self::buildWhere($filters, $types, $values);
    $result = self::runQuery($db, 'SELECT COUNT(*) AS cnt' . self::fromSql() . $where, $types, $values);
    return $result ? (int)($result->fetch_assoc()['cnt'] ?? 0) : 0;
  }

  public static function listFiltered(array $filters, int $page = 0, int $perPage = 50): array {
    global $db;
    $types = '';
    $values = [];
    $where = self::buildWhere($filters, $types, $values);
    $page = max(0, $page);
    $perPage = max(1, $perPage);
    $offset = $page * $perPage;

    $sql = "SELECT c.id, c.created_at, c.channel, c.method, c.path, c.route_name, c.status,
      c.duration_ms, c.error_code, c.message, c.user_id, c.token_id, c.game_id, c.ip,
      c.country_code, c.user_agent, c.referer, c.request_data,
      u.username AS username, t.name AS token_name, t.token_prefix AS token_prefix,
      g.name AS game_name"
      . self::fromSql() . $where
      . " ORDER BY c.created_at DESC, c.id DESC LIMIT $perPage OFFSET $offset";

    $result = self::runQuery($db, $sql, $types, $values);
    $calls = [];
    if ($result) {
      while ($row = $result->fetch_assoc()) {
        $row['id'] = (int)$row['id'];
        $row['status'] = (int)$row['status'];
        $row['duration_ms'] = $row['duration_ms'] !== null ? (int)$row['duration_ms'] : null;
        $row['user_id'] = $row['user_id'] !== null ? (int)$row['user_id'] : null;
        $row['token_id'] = $row['token_id'] !== null ? (int)$row['token_id'] : null;
        $row['game_id'] = $row['game_id'] !== null ? (int)$row['game_id'] : null;
        $calls[] = $row;
      }
    }
    return $calls;
  }
}
