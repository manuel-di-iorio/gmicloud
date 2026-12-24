<?php

class Score {
  public static array $schema = [
    'table'       => 'scores',
    'primaryKey'  => 'score_id',
    'timestamps'  => true,
    'columns'     => [
      'score_id'       => ['type' => 'bigint',   'auto' => true],
      'game_id'        => ['type' => 'int'],
      'leaderboard_id' => ['type' => 'int',      'nullable' => true],
      'player_id'      => ['type' => 'bigint'],
      'user_id'        => ['type' => 'int',      'nullable' => true],
      'score'          => ['type' => 'double'],
      'ip'             => ['type' => 'string',   'nullable' => true],
      'ip_country'     => ['type' => 'string',   'nullable' => true],
      'sign'           => ['type' => 'string',   'nullable' => true],
      'tags'           => ['type' => 'string',   'nullable' => true],
      'data'           => ['type' => 'text',     'nullable' => true],
      'env'            => ['type' => 'string',   'default' => 'production'],
      'created_at'     => ['type' => 'datetime'],
      'updated_at'     => ['type' => 'datetime'],
    ],
    'indexes'     => [
      ['columns' => ['game_id']],
      ['columns' => ['player_id']],
      ['columns' => ['leaderboard_id']],
      ['columns' => ['score']],
      ['columns' => ['ip']],
      ['columns' => ['updated_at']],
      ['columns' => ['game_id', 'leaderboard_id']],
      ['columns' => ['game_id', 'updated_at']],
      ['columns' => ['env']],
    ],
    'foreignKeys' => [
      ['columns' => ['game_id'],   'references' => ['games', 'game_id']],
      ['columns' => ['player_id'], 'references' => ['players', 'player_id']],
    ],
    'relations'   => [
      'game'        => ['type' => 'belongsTo', 'model' => 'Game',        'foreignKey' => 'game_id'],
      'player'      => ['type' => 'belongsTo', 'model' => 'Player',      'foreignKey' => 'player_id'],
      'leaderboard' => ['type' => 'belongsTo', 'model' => 'Leaderboard', 'foreignKey' => 'leaderboard_id'],
    ],
  ];
  public static function create(int $gameId, int $playerId, float $score, ?string $ip = NULL, ?string $country = NULL,
  ?string $createdAt = NULL, ?string $sign = NULL, ?int $leaderboardId = NULL, ?string $tags = NULL, ?string $data = NULL,
  string $env = 'production', ?int $userId = NULL) {
    global $dbTableScores;
    global $db;
    $now = date('Y-m-d H:i:s');
    if ($createdAt === NULL) $createdAt = $now;
    $sql = "INSERT INTO $dbTableScores (game_id, leaderboard_id, player_id, user_id, score, ip, ip_country, created_at, updated_at, sign, tags, data, env) 
      VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    exec_query($sql, [ "iiiidssssssss", $gameId, $leaderboardId, $playerId, $userId, $score, $ip, $country, $createdAt, $now, $sign, $tags, $data, $env ]);

    return $db->insert_id;
  }

  public static function findByGameLeaderboardAndPlayerId(int $gameId, int $leaderboardId, int $playerId, int $limit = 1) {
    global $dbTableScores;
    $sql = "SELECT score_id, score, sign FROM $dbTableScores WHERE game_id=? AND leaderboard_id=? AND player_id=? LIMIT ?";
    return exec_query($sql, ["iiii", $gameId, $leaderboardId, $playerId, $limit]);
  }

  public static function update(int $scoreId, float $score, ?string $ip = NULL, ?string $country = NULL, ?string $sign = NULL, ?string $data = NULL, ?string $tags = NULL, ?string $env = 'production') {
    global $dbTableScores;
    $sql = "UPDATE $dbTableScores SET score=?, ip=?, ip_country=?, sign=?, data=?, tags=?, env=?, updated_at=NOW() WHERE score_id=?";

    exec_query($sql, [ "dssssssi", $score, $ip, $country, $sign, $data, $tags, $env, $scoreId]);
  }

  /** Replace only the custom data payload, leaving the score unchanged. */
  public static function updateData(int $scoreId, ?string $data) {
    global $dbTableScores;
    $sql = "UPDATE $dbTableScores SET data=?, updated_at=NOW() WHERE score_id=?";

    exec_query($sql, [ "si", $data, $scoreId]);
  }

  public static function listSortedByGameId(int $gameId, int $leaderboardId, int $page, int $limit, string $order, $playerIdOrName = NULL,
  ?string $startTime = NULL, ?string $endTime = NULL, ?string $env = NULL) {
    global $dbTableScores;
    global $dbTablePlayers;
    global $dbTableUsers;

    $pageOffset = $page * $limit;
    $allowedOrders = ['ASC', 'DESC'];
    $orderDir = strtoupper($order) === 'ASC' ? 'ASC' : 'DESC';

    $sql = "SELECT P.player_id, COALESCE(U.username, P.username) AS username, S.score_id, S.tags, S.score, S.created_at, S.updated_at, S.sign, S.data, S.env
            FROM $dbTableScores AS S
            INNER JOIN $dbTablePlayers AS P ON S.player_id = P.player_id
            LEFT JOIN $dbTableUsers AS U ON P.user_id = U.id
            WHERE S.game_id=? AND S.leaderboard_id=?";

    $params = ["ii", $gameId, $leaderboardId];
    
    if (!is_null($playerIdOrName)) {
      if (is_numeric($playerIdOrName)) {
        $sql .= " AND P.player_id=?";
        $params[0] .= "i";
        $params[] = (int)$playerIdOrName;
      } else {
        $sql .= " AND P.username=?";
        $params[0] .= "s";
        $params[] = base64_decode($playerIdOrName);
      }
    }

    if (!is_null($startTime)) {
      $sql .= " AND S.updated_at>=?";
      $params[0] .= "s";
      $params[] = $startTime;
    }
    if (!is_null($endTime)) {
      $sql .= " AND S.updated_at<=?";
      $params[0] .= "s";
      $params[] = $endTime;
    }
    if (!is_null($env)) {
      $sql .= " AND S.env=?";
      $params[0] .= "s";
      $params[] = $env;
    }

    $sql .= " ORDER BY S.score $orderDir LIMIT ?,?";
    $params[0] .= "ii";
    $params[] = $pageOffset;
    $params[] = $limit;
    
    return exec_query($sql, $params);
  }

  public static function countSortedByGameId(int $gameId, int $leaderboardId, $playerIdOrName = NULL,
  ?string $startTime = NULL, ?string $endTime = NULL, ?string $env = NULL): int {
    global $dbTableScores;
    global $dbTablePlayers;

    $sql = "SELECT COUNT(S.score_id) AS count
            FROM $dbTableScores AS S
            INNER JOIN $dbTablePlayers AS P ON S.player_id = P.player_id
            WHERE S.game_id=? AND S.leaderboard_id=?";

    $params = ["ii", $gameId, $leaderboardId];

    if (!is_null($playerIdOrName)) {
      if (is_numeric($playerIdOrName)) {
        $sql .= " AND P.player_id=?";
        $params[0] .= "i";
        $params[] = (int)$playerIdOrName;
      } else {
        $sql .= " AND P.username=?";
        $params[0] .= "s";
        $params[] = base64_decode($playerIdOrName);
      }
    }

    if (!is_null($startTime)) {
      $sql .= " AND S.updated_at>=?";
      $params[0] .= "s";
      $params[] = $startTime;
    }
    if (!is_null($endTime)) {
      $sql .= " AND S.updated_at<=?";
      $params[0] .= "s";
      $params[] = $endTime;
    }
    if (!is_null($env)) {
      $sql .= " AND S.env=?";
      $params[0] .= "s";
      $params[] = $env;
    }

    $result = exec_query($sql, $params);
    $row = $result->fetch_assoc();

    return (int)($row["count"] ?? 0);
  }

  public static function listByGame(int $gameId, int $page, string $sort, string $sortOrder, array $filters = []) {
    global $dbTableScores;
    global $dbTablePlayers;
    $pageOffset = $page * 100;
    $sortSanitized = preg_replace("/[^A-Za-z_]/", '', $sort);

    $allowedSortColumns = [
        'tags' => 'S.tags',
      'username' => 'P.username',
        'score' => 'S.score',
        'ip_country' => 'S.ip_country',
        'updated_at' => 'S.updated_at'
    ];

    $sqlSortExpression = $allowedSortColumns[$sortSanitized] ?? 'S.updated_at';
    $sortDirection = strtoupper($sortOrder) === 'ASC' ? 'ASC' : 'DESC';

    $sql = "SELECT P.player_id, P.username AS username, S.score_id, S.score, S.data, S.updated_at, S.ip_country, S.tags, S.env
            FROM $dbTableScores AS S
            INNER JOIN $dbTablePlayers AS P ON S.player_id = P.player_id
            WHERE S.game_id=?";

    $params = [ "i", $gameId ];

    if (!empty($filters['leaderboard_id'])) {
      $sql .= " AND S.leaderboard_id=?";
      $params[0] .= "i";
      $params[] = (int)$filters['leaderboard_id'];
    }

    if (!empty($filters['player'])) {
      $sql .= " AND P.username LIKE ?";
      $params[0] .= "s";
      $params[] = "%" . $filters['player'] . "%";
    }
    if (isset($filters['score_min']) && $filters['score_min'] !== '') {
      $sql .= " AND S.score >= ?";
      $params[0] .= "d";
      $params[] = (float)$filters['score_min'];
    }
    if (isset($filters['score_max']) && $filters['score_max'] !== '') {
      $sql .= " AND S.score <= ?";
      $params[0] .= "d";
      $params[] = (float)$filters['score_max'];
    }
    if (!empty($filters['ip_country'])) {
      $sql .= " AND S.ip_country = ?";
      $params[0] .= "s";
      $params[] = $filters['ip_country'];
    }
    if (!empty($filters['tags'])) {
      $sql .= " AND S.tags LIKE ?";
      $params[0] .= "s";
      $params[] = "%" . $filters['tags'] . "%";
    }
    if (!empty($filters['date_from'])) {
      $sql .= " AND S.updated_at >= ?";
      $params[0] .= "s";
      $params[] = $filters['date_from'];
    }
    if (!empty($filters['date_to'])) {
      $sql .= " AND S.updated_at <= ?";
      $params[0] .= "s";
      $params[] = $filters['date_to'];
    }
    if (!empty($filters['env'])) {
      $sql .= " AND S.env = ?";
      $params[0] .= "s";
      $params[] = $filters['env'];
    }

    $sql .= "\n            ORDER BY $sqlSortExpression $sortDirection\n            LIMIT ?,?";

    $params[0] .= "ii";
    $params[] = $pageOffset;
    $params[] = 100;

    return exec_query($sql, $params);
  }

  public static function countByGame(int $gameId, array $filters = []) {
    global $dbTableScores;
    global $dbTablePlayers;

    $sql = "SELECT COUNT(S.score_id) as count FROM $dbTableScores AS S
            INNER JOIN $dbTablePlayers AS P ON S.player_id = P.player_id
            WHERE S.game_id=?";

    $params = [ "i", $gameId ];

    if (!empty($filters['leaderboard_id'])) {
      $sql .= " AND S.leaderboard_id=?";
      $params[0] .= "i";
      $params[] = (int)$filters['leaderboard_id'];
    }

    if (!empty($filters['player'])) {
      $sql .= " AND P.username LIKE ?";
      $params[0] .= "s";
      $params[] = "%" . $filters['player'] . "%";
    }
    if (isset($filters['score_min']) && $filters['score_min'] !== '') {
      $sql .= " AND S.score >= ?";
      $params[0] .= "d";
      $params[] = (float)$filters['score_min'];
    }
    if (isset($filters['score_max']) && $filters['score_max'] !== '') {
      $sql .= " AND S.score <= ?";
      $params[0] .= "d";
      $params[] = (float)$filters['score_max'];
    }
    if (!empty($filters['ip_country'])) {
      $sql .= " AND S.ip_country = ?";
      $params[0] .= "s";
      $params[] = $filters['ip_country'];
    }
    if (!empty($filters['tags'])) {
      $sql .= " AND S.tags LIKE ?";
      $params[0] .= "s";
      $params[] = "%" . $filters['tags'] . "%";
    }
    if (!empty($filters['date_from'])) {
      $sql .= " AND S.updated_at >= ?";
      $params[0] .= "s";
      $params[] = $filters['date_from'];
    }
    if (!empty($filters['date_to'])) {
      $sql .= " AND S.updated_at <= ?";
      $params[0] .= "s";
      $params[] = $filters['date_to'];
    }
    if (!empty($filters['env'])) {
      $sql .= " AND S.env = ?";
      $params[0] .= "s";
      $params[] = $filters['env'];
    }

    return exec_query($sql, $params);
  }

  public static function delete(int $scoreId, int $userId) {
    global $dbTableScores;
    global $dbTableGames;
    global $dbTableTeamMembers;
    
    $sql = "DELETE S FROM $dbTableScores AS S
            INNER JOIN $dbTableGames AS G ON S.game_id = G.game_id
            LEFT JOIN $dbTableTeamMembers TM ON G.team_id = TM.team_id AND TM.user_id = ?
            WHERE S.score_id = ? AND (G.user_id = ? OR TM.role = 'admin')";

    exec_query($sql, [ "iii", $userId, $scoreId, $userId ]);
  }

  public static function deleteBatch(array $scoreIds, int $userId) {
    global $dbTableScores;
    global $dbTableGames;
    global $dbTableTeamMembers;

    if (empty($scoreIds)) return;

    $ids = array_map('intval', $scoreIds);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $sql = "DELETE S FROM $dbTableScores AS S
            INNER JOIN $dbTableGames AS G ON S.game_id = G.game_id
            LEFT JOIN $dbTableTeamMembers TM ON G.team_id = TM.team_id AND TM.user_id = ?
            WHERE S.score_id IN ($placeholders) AND (G.user_id = ? OR TM.role = 'admin')";

    $params = array_merge(["i" . str_repeat("i", count($ids) + 1), $userId], $ids, [$userId]);
    exec_query($sql, $params);
  }  

  public static function clear(int $gameId, int $userId, ?int $leaderboardId = NULL) {
    global $dbTableScores;
    global $dbTableGames;
    global $dbTableTeamMembers;
    
    $sql = "DELETE S FROM $dbTableScores AS S
            INNER JOIN $dbTableGames AS G ON S.game_id = G.game_id
            LEFT JOIN $dbTableTeamMembers TM ON G.team_id = TM.team_id AND TM.user_id = ?
            WHERE S.game_id = ? AND (G.user_id = ? OR TM.role = 'admin')";
    $params = ["iii", $userId, $gameId, $userId];

    if (!is_null($leaderboardId)) {
      $sql .= " AND S.leaderboard_id = ?";
      $params[0] .= "i";
      $params[] = $leaderboardId;
    }

    exec_query($sql, $params);
  }

  public static function getAll(int $gameId, int $userId, ?string $env = NULL) {
    global $dbTableScores;
    global $dbTablePlayers;
    global $dbTableUsers;
    global $dbTableGames;
    global $dbTableTeamMembers;
    
    $sql = "SELECT P.player_id, COALESCE(U.username, P.username) AS username, S.score, S.ip, S.ip_country, S.created_at, S.sign, S.tags, S.leaderboard_id, S.data, S.env
    FROM $dbTableScores AS S
    INNER JOIN $dbTablePlayers AS P ON S.player_id = P.player_id
    LEFT JOIN $dbTableUsers AS U ON P.user_id = U.id
    INNER JOIN $dbTableGames AS G ON S.game_id = G.game_id
    LEFT JOIN $dbTableTeamMembers AS TM ON G.team_id = TM.team_id AND TM.user_id = ?
    WHERE S.game_id=? AND (G.user_id = ? OR TM.id IS NOT NULL)";
    $params = [ "iii", $userId, $gameId, $userId ];

    if (!is_null($env)) {
      $sql .= " AND S.env=?";
      $params[0] .= "s";
      $params[] = $env;
    }

    return exec_query($sql, $params);
  }

  public static function getById(int $scoreId) {
    global $dbTableScores;
    global $dbTablePlayers;
    
    $sql = "SELECT S.ip, P.player_id, P.username, S.leaderboard_id
            FROM $dbTableScores AS S
            INNER JOIN $dbTablePlayers AS P ON S.player_id = P.player_id
            WHERE S.score_id=?";

    return exec_query($sql, [ "i", $scoreId ]);
  }

  public static function getByIdForAdmin(int $scoreId) {
    global $dbTableScores;
    global $dbTablePlayers;
    
    $sql = "SELECT S.score_id, S.game_id, S.ip, P.player_id, P.username
            FROM $dbTableScores AS S
            INNER JOIN $dbTablePlayers AS P ON S.player_id = P.player_id
            WHERE S.score_id=?
            LIMIT 1";

    $result = exec_query($sql, [ "i", $scoreId ]);
    return $result->num_rows ? $result->fetch_assoc() : null;
  }

  public static function getForEdit(int $scoreId): ?array {
    global $dbTableScores;
    $sql = "SELECT score_id, game_id, score, ip, sign, ip_country, tags, data, env FROM $dbTableScores WHERE score_id=? LIMIT 1";
    $result = exec_query($sql, [ "i", $scoreId ]);
    return $result->num_rows ? $result->fetch_assoc() : null;
  }

  public static function deleteAsAdmin(int $scoreId) {
    global $dbTableScores;
    $sql = "DELETE FROM $dbTableScores WHERE score_id=?";
    exec_query($sql, [ "i", $scoreId ]);
  }

  public static function listAllRecent(int $page = 0, int $perPage = 50, ?string $search = null, ?string $sortBy = null, ?string $sortDir = null) {
    global $dbTableScores;
    global $dbTablePlayers;
    global $dbTableUsers;
    global $dbTableGames;

    $offset = $page * $perPage;
    $allowedSorts = [
      'score' => 'S.score',
      'date' => 'S.updated_at',
      'username' => 'COALESCE(U.username, P.username)',
      'game' => 'G.name',
    ];
    $sortCol = $allowedSorts[$sortBy] ?? 'S.updated_at';
    $sortDirection = strtoupper($sortDir) === 'ASC' ? 'ASC' : 'DESC';

    $sql = "SELECT S.score_id, S.game_id, S.player_id, S.score, S.updated_at, S.ip,
                   COALESCE(U.username, P.username) AS username, G.name AS game_name
            FROM $dbTableScores AS S
            INNER JOIN $dbTablePlayers AS P ON S.player_id = P.player_id
            LEFT JOIN $dbTableUsers AS U ON P.user_id = U.id
            INNER JOIN $dbTableGames AS G ON S.game_id = G.game_id";

    if (!empty($search)) {
      $sql .= " WHERE (COALESCE(U.username, P.username) LIKE ? OR G.name LIKE ?)";
      $sql .= " ORDER BY $sortCol $sortDirection, S.score_id DESC LIMIT ?,?";
      return exec_query($sql, ["ssii", "%" . $search . "%", "%" . $search . "%", $offset, $perPage]);
    }

    $sql .= " ORDER BY $sortCol $sortDirection, S.score_id DESC LIMIT ?,?";
    return exec_query($sql, ["ii", $offset, $perPage]);
  }

  public static function countAllFiltered(?string $search = null) {
    global $dbTableScores;
    global $dbTablePlayers;
    global $dbTableUsers;
    global $dbTableGames;

    $sql = "SELECT COUNT(S.score_id) AS count
            FROM $dbTableScores AS S
            INNER JOIN $dbTablePlayers AS P ON S.player_id = P.player_id
            LEFT JOIN $dbTableUsers AS U ON P.user_id = U.id
            INNER JOIN $dbTableGames AS G ON S.game_id = G.game_id";

    if (!empty($search)) {
      $sql .= " WHERE (COALESCE(U.username, P.username) LIKE ? OR G.name LIKE ?)";
      $result = exec_query($sql, ["ss", "%" . $search . "%", "%" . $search . "%"]);
    } else {
      $result = exec_query($sql);
    }

    return $result->num_rows ? (int)$result->fetch_assoc()["count"] : 0;
  }

  public static function countAll() {
    global $dbTableScores;
    $sql = "SELECT COUNT(score_id) AS count FROM $dbTableScores";
    $result = exec_query($sql);
    return $result->num_rows ? (int)$result->fetch_assoc()["count"] : 0;
  }

  public static function deleteByPlayerAndGame(int $playerId, int $gameId) {
    global $dbTableScores;
    $sql = "DELETE FROM $dbTableScores WHERE player_id=? AND game_id=?";
    return exec_query($sql, [ "ii", $playerId, $gameId ]);
  }

  public static function count() {
    global $dbTableScores;
    $sql = "SELECT COUNT(score_id) AS count FROM $dbTableScores";
    $result = exec_query($sql);
    return $result->num_rows ? $result->fetch_assoc()["count"] : 0;
  }

  public static function getRankByScoreId($scoreId, $gameId) {
    global $dbTableScores;

    $sql = "SELECT 1 + (
                SELECT COUNT(*) FROM $dbTableScores AS T
                WHERE T.game_id = S.game_id AND T.leaderboard_id = S.leaderboard_id AND T.score > S.score
            ) AS `rank`
            FROM $dbTableScores AS S
            WHERE S.score_id = ? AND S.game_id = ?
            LIMIT 1";

    $result = exec_query($sql, ["ii", (int)$scoreId, (int)$gameId]);
    return $result->num_rows ? (int)$result->fetch_assoc()["rank"] : -1;
  }
  
  public static function getActiveGames() {
    global $dbTableScores;
    $prevTime = date('Y-m-d', strtotime('-3 MONTH'));
    $sql = "SELECT game_id FROM $dbTableScores WHERE updated_at >= '" . $prevTime . "' GROUP BY game_id";
    $result = exec_query($sql);    
    return $result->num_rows;
  }
  
  public static function getGameWithMoreScores() {
    global $dbTableScores;    
    global $dbTableGames;
    $sql = "SELECT count(S.score_id) count, G.name FROM $dbTableScores S INNER JOIN $dbTableGames G ON G.game_id = S.game_id GROUP BY G.game_id ORDER BY count DESC LIMIT 1";
    $result = exec_query($sql);    
    return $result->fetch_assoc();
  }
  
  public static function getPlayerWithMoreScores() {
    global $dbTableScores;    
    global $dbTablePlayers;
    global $dbTableUsers;
    $sql = "SELECT count(S.player_id) count, COALESCE(U.username, P.username) AS username 
            FROM $dbTableScores S 
            INNER JOIN $dbTablePlayers P ON P.player_id = S.player_id 
            LEFT JOIN $dbTableUsers U ON P.user_id = U.id
            GROUP BY P.player_id LIMIT 1";
    $result = exec_query($sql);    
    return $result->fetch_assoc();
  }  
  
  public static function getUniqueCountriesCount() {
    global $dbTableScores;  
    $sql = "SELECT DISTINCT ip_country FROM $dbTableScores";
    $result = exec_query($sql);    
    return $result->num_rows;
  }

  public static function countByUser(int $userId) {
    global $dbTableScores;
    global $dbTableGames;
    $sql = "SELECT COUNT(S.score_id) AS count FROM $dbTableScores S
            INNER JOIN $dbTableGames G ON S.game_id = G.game_id
            WHERE G.user_id = ? AND G.team_id IS NULL AND S.env = 'production'";
    $result = exec_query($sql, ["i", $userId]);
    return $result->fetch_assoc()["count"] ?? 0;
  }

  public static function countByUserToday(int $userId) {
    global $dbTableScores;
    global $dbTableGames;
    $sql = "SELECT COUNT(S.score_id) AS count FROM $dbTableScores S
            INNER JOIN $dbTableGames G ON S.game_id = G.game_id
            WHERE G.user_id = ? AND G.team_id IS NULL AND S.env = 'production' AND DATE(COALESCE(S.updated_at, S.created_at)) = CURDATE()";
    $result = exec_query($sql, ["i", $userId]);
    return $result->fetch_assoc()["count"] ?? 0;
  }

  public static function getUniquePlayersByUser(int $userId) {
    global $dbTableScores;
    global $dbTableGames;
    $sql = "SELECT COUNT(DISTINCT S.player_id) AS count FROM $dbTableScores S
            INNER JOIN $dbTableGames G ON S.game_id = G.game_id
            WHERE G.user_id = ? AND G.team_id IS NULL AND S.env = 'production'";
    $result = exec_query($sql, ["i", $userId]);
    return $result->fetch_assoc()["count"] ?? 0;
  }

  public static function getCountriesByUser(int $userId) {
    global $dbTableScores;
    global $dbTableGames;
    $sql = "SELECT S.ip_country, COUNT(*) AS count FROM $dbTableScores S
            INNER JOIN $dbTableGames G ON S.game_id = G.game_id
            WHERE G.user_id = ? AND G.team_id IS NULL AND S.env = 'production' AND S.ip_country IS NOT NULL AND S.ip_country != ''
            GROUP BY S.ip_country ORDER BY count DESC";
    return exec_query($sql, ["i", $userId]);
  }

  public static function getScoresPerDayByUser(int $userId, int $days = 30) {
    global $dbTableScores;
    global $dbTableGames;
    $sql = "SELECT DATE(COALESCE(S.updated_at, S.created_at)) AS day, COUNT(*) AS count FROM $dbTableScores S
            INNER JOIN $dbTableGames G ON S.game_id = G.game_id
            WHERE G.user_id = ? AND G.team_id IS NULL AND S.env = 'production' AND COALESCE(S.updated_at, S.created_at) >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
            GROUP BY DATE(COALESCE(S.updated_at, S.created_at)) ORDER BY day ASC";
    return exec_query($sql, ["ii", $userId, $days]);
  }

  public static function getScoresByGameByUser(int $userId) {
    global $dbTableScores;
    global $dbTableGames;
    $sql = "SELECT G.name, G.game_id, COUNT(S.score_id) AS count FROM $dbTableScores S
            INNER JOIN $dbTableGames G ON S.game_id = G.game_id
            WHERE G.user_id = ? AND G.team_id IS NULL AND S.env = 'production'
            GROUP BY G.game_id ORDER BY count DESC";
    return exec_query($sql, ["i", $userId]);
  }

  public static function countByTeam(int $teamId) {
    global $dbTableScores;
    global $dbTableGames;
    $sql = "SELECT COUNT(S.score_id) AS count FROM $dbTableScores S
            INNER JOIN $dbTableGames G ON S.game_id = G.game_id
            WHERE G.team_id = ? AND S.env = 'production'";
    $result = exec_query($sql, ["i", $teamId]);
    return $result->fetch_assoc()["count"] ?? 0;
  }

  public static function countByTeamToday(int $teamId) {
    global $dbTableScores;
    global $dbTableGames;
    $sql = "SELECT COUNT(S.score_id) AS count FROM $dbTableScores S
            INNER JOIN $dbTableGames G ON S.game_id = G.game_id
            WHERE G.team_id = ? AND S.env = 'production' AND DATE(COALESCE(S.updated_at, S.created_at)) = CURDATE()";
    $result = exec_query($sql, ["i", $teamId]);
    return $result->fetch_assoc()["count"] ?? 0;
  }

  public static function getUniquePlayersByTeam(int $teamId) {
    global $dbTableScores;
    global $dbTableGames;
    $sql = "SELECT COUNT(DISTINCT S.player_id) AS count FROM $dbTableScores S
            INNER JOIN $dbTableGames G ON S.game_id = G.game_id
            WHERE G.team_id = ? AND S.env = 'production'";
    $result = exec_query($sql, ["i", $teamId]);
    return $result->fetch_assoc()["count"] ?? 0;
  }

  public static function getCountriesByTeam(int $teamId) {
    global $dbTableScores;
    global $dbTableGames;
    $sql = "SELECT S.ip_country, COUNT(*) AS count FROM $dbTableScores S
            INNER JOIN $dbTableGames G ON S.game_id = G.game_id
            WHERE G.team_id = ? AND S.env = 'production' AND S.ip_country IS NOT NULL AND S.ip_country != ''
            GROUP BY S.ip_country ORDER BY count DESC";
    return exec_query($sql, ["i", $teamId]);
  }

  public static function getScoresPerDayByTeam(int $teamId, int $days = 30) {
    global $dbTableScores;
    global $dbTableGames;
    $sql = "SELECT DATE(COALESCE(S.updated_at, S.created_at)) AS day, COUNT(*) AS count FROM $dbTableScores S
            INNER JOIN $dbTableGames G ON S.game_id = G.game_id
            WHERE G.team_id = ? AND S.env = 'production' AND COALESCE(S.updated_at, S.created_at) >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
            GROUP BY DATE(COALESCE(S.updated_at, S.created_at)) ORDER BY day ASC";
    return exec_query($sql, ["ii", $teamId, $days]);
  }

  public static function getScoresByGameByTeam(int $teamId) {
    global $dbTableScores;
    global $dbTableGames;
    $sql = "SELECT G.name, G.game_id, COUNT(S.score_id) AS count FROM $dbTableScores S
            INNER JOIN $dbTableGames G ON S.game_id = G.game_id
            WHERE G.team_id = ? AND S.env = 'production'
            GROUP BY G.game_id ORDER BY count DESC";
    return exec_query($sql, ["i", $teamId]);
  }

  public static function getCountriesByGame(int $gameId) {
    global $dbTableScores;
    $sql = "SELECT S.ip_country, COUNT(*) AS count FROM $dbTableScores S
            WHERE S.game_id = ? AND S.env = 'production' AND S.ip_country IS NOT NULL AND S.ip_country != ''
            GROUP BY S.ip_country ORDER BY count DESC";
    return exec_query($sql, ["i", $gameId]);
  }

  public static function getScoresOverTimeByGame(int $gameId, int $days = 30) {
    global $dbTableScores;
    $sql = "SELECT DATE(COALESCE(S.updated_at, S.created_at)) AS day, COUNT(*) AS count FROM $dbTableScores S
            WHERE S.game_id = ? AND S.env = 'production' AND COALESCE(S.updated_at, S.created_at) >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
            GROUP BY DATE(COALESCE(S.updated_at, S.created_at)) ORDER BY day ASC";
    return exec_query($sql, ["ii", $gameId, $days]);
  }

  public static function getScoresByLeaderboardByGame(int $gameId) {
    global $dbTableScores;
    global $dbTableLeaderboards;
    $sql = "SELECT L.name, L.leaderboard_id, COUNT(S.score_id) AS count FROM $dbTableScores S
            INNER JOIN $dbTableLeaderboards L ON S.leaderboard_id = L.leaderboard_id
            WHERE S.game_id = ? AND S.env = 'production'
            GROUP BY S.leaderboard_id ORDER BY count DESC";
    return exec_query($sql, ["i", $gameId]);
  }

  public static function getDistinctEnvsByUser(int $userId) {
    global $dbTableScores;
    global $dbTableGames;
    $sql = "SELECT DISTINCT S.env FROM $dbTableScores S
            INNER JOIN $dbTableGames G ON S.game_id = G.game_id
            WHERE G.user_id = ? AND S.env IS NOT NULL";
    return exec_query($sql, ["i", $userId]);
  }

  public static function getUniquePlayersByGame(int $gameId) {
    global $dbTableScores;
    $sql = "SELECT COUNT(DISTINCT player_id) AS count FROM $dbTableScores WHERE game_id = ? AND env = 'production'";
    $result = exec_query($sql, ["i", $gameId]);
    return $result->fetch_assoc()["count"] ?? 0;
  }

  public static function getScoresOverTime(int $days = 30) {
    global $dbTableScores;
    $sql = "SELECT DATE(COALESCE(updated_at, created_at)) AS day, COUNT(*) AS count FROM $dbTableScores
            WHERE env = 'production' AND COALESCE(updated_at, created_at) >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
            GROUP BY DATE(COALESCE(updated_at, created_at)) ORDER BY day ASC";
    return exec_query($sql, ["i", $days]);
  }

  public static function getScoresByGame() {
    global $dbTableScores;
    global $dbTableGames;
    $sql = "SELECT G.name, G.game_id, COUNT(S.score_id) AS count FROM $dbTableScores S
            INNER JOIN $dbTableGames G ON S.game_id = G.game_id
            WHERE S.env = 'production'
            GROUP BY G.game_id ORDER BY count DESC";
    return exec_query($sql);
  }

  public static function getCountries() {
    global $dbTableScores;
    $sql = "SELECT ip_country, COUNT(*) AS count FROM $dbTableScores
            WHERE env = 'production' AND ip_country IS NOT NULL AND ip_country != ''
            GROUP BY ip_country ORDER BY count DESC";
    return exec_query($sql);
  }
}
