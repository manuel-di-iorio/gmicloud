<?php
require_once("lib/db.php");
require_once("lib/checkSession.php");
require_once("lib/csrf.php");
require_once("models/Game.php");
require_once("models/Team.php");
require_once("models/Player.php");
require_once("models/Score.php");
require_once("models/Leaderboard.php");

const SCORE_IMPORT_MAX_BYTES = 2 * 1024 * 1024; // 2 MB
const SCORE_IMPORT_MAX_ROWS = 10000;
const SCORE_IMPORT_TTL = 900; // 15 minutes

if (!isset($_GET["id"])) {
  redirect("games.php");
  exit;
}

$gameId = (int)$_GET["id"];
$gameResult = Game::getByIdForWrite($gameId, $user["id"]);
if (!$gameResult || !$gameResult->num_rows) {
  redirect("games.php");
  exit;
}
$game = $gameResult->fetch_assoc();

$leaderboardId = isset($_GET["leaderboard_id"]) ? (int)$_GET["leaderboard_id"] : null;

// Verify leaderboard
if ($leaderboardId) {
  $lb = Leaderboard::getById($leaderboardId);
  if (!$lb || $lb['game_id'] != $gameId) {
    $leaderboardId = null;
  }
}

/** Read CSV rows from a file with a hard row limit. */
function score_import_read_rows(string $path): array {
  $rows = [];
  $fh = @fopen($path, 'rb');
  if (!$fh) {
    throw new RuntimeException('open_failed');
  }
  try {
    while (($row = fgetcsv($fh, 0, ',', '"', '\\')) !== false) {
      if ($row === [null] || $row === [false]) {
        continue;
      }
      if (count($row) === 1 && trim((string)$row[0]) === '') {
        continue;
      }
      $rows[] = $row;
      if (count($rows) > SCORE_IMPORT_MAX_ROWS + 1) {
        throw new RuntimeException('too_many_rows');
      }
    }
  } finally {
    fclose($fh);
  }
  return $rows;
}

/** Decrypt an exported IP; new exports use HMAC, legacy files remain readable. */
function score_import_decrypt_ip(string $value): string {
  if ($value === '') {
    return '';
  }
  try {
    $plain = aes_decrypt($value, true);
  } catch (Throwable $e) {
    $plain = false;
  }
  if (is_string($plain)) {
    return $plain;
  }
  try {
    $plain = @aes_decrypt($value, false);
  } catch (Throwable $e) {
    $plain = false;
  }
  return is_string($plain) ? $plain : '';
}

/** Parse and validate one CSV row. */
function score_import_parse_row(array $line): array {
  $columnCount = count($line);
  if ($columnCount > 10) {
    return ['ok' => false, 'error_key' => 'scores_import_error_too_many_columns'];
  }
  $rawName = $line[0] ?? '';
  $decoded = is_string($rawName) ? base64_decode($rawName, true) : false;
  $playerName = $decoded === false ? '' : $decoded;
  $score = isset($line[1]) ? (string)$line[1] : '';

  if ($playerName === '') {
    return ['ok' => false, 'error_key' => 'scores_import_error_empty_player'];
  }
  if ($score === '' || !is_numeric($score)) {
    return ['ok' => false, 'error_key' => 'scores_import_error_invalid_score'];
  }

  $ip = score_import_decrypt_ip(isset($line[2]) ? (string)$line[2] : '');
  $countryRaw = isset($line[3]) ? (string)$line[3] : '';
  $dateRaw = isset($line[4]) ? (string)$line[4] : '';
  $sign = $columnCount > 5 && ($line[5] ?? '') !== '' ? (string)$line[5] : null;
  $tags = $columnCount > 6 && ($line[6] ?? '') !== '' ? (string)$line[6] : null;
  $data = $columnCount > 8 && ($line[8] ?? '') !== '' ? (string)$line[8] : null;
  $env = $columnCount > 9 && ($line[9] ?? '') === 'test' ? 'test' : 'production';
  $createdAt = $dateRaw !== '' ? $dateRaw : null;

  return [
    'ok' => true,
    'playerName' => $playerName,
    'score' => $score,
    'ip' => $ip,
    'country' => $countryRaw !== '' ? $countryRaw : null,
    'country_raw' => $countryRaw,
    'date_raw' => $dateRaw,
    'createdAt' => $createdAt,
    'sign' => $sign,
    'tags' => $tags,
    'data' => $data,
    'env' => $env,
  ];
}

/** Prune expired import tokens and their temp files. */
function score_import_prune_tokens(): void {
  if (!isset($_SESSION['score_imports']) || !is_array($_SESSION['score_imports'])) {
    return;
  }
  $now = time();
  foreach ($_SESSION['score_imports'] as $token => $entry) {
    if (!is_array($entry) || (int)($entry['expires'] ?? 0) < $now) {
      if (is_array($entry) && isset($entry['path']) && is_string($entry['path']) && is_file($entry['path'])) {
        @unlink($entry['path']);
      }
      unset($_SESSION['score_imports'][$token]);
    }
  }
}

// Handle AJAX parse request (validate CSV and show preview)
if (isset($_POST["action"]) && $_POST["action"] === "parse") {
  csrf_validate_request();
  header('Content-Type: application/json');
  app_session_start();

  if (!isset($_FILES["file"]) || !is_array($_FILES["file"])) {
    echo json_encode(["success" => false, "error" => __('scores_import_error_no_file')]);
    exit;
  }

  $file = $_FILES["file"];

  if (($file["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    echo json_encode(["success" => false, "error" => __('scores_import_error_upload')]);
    exit;
  }
  $uploadTmp = isset($file["tmp_name"]) && is_string($file["tmp_name"]) ? $file["tmp_name"] : '';
  if ($uploadTmp === '' || !is_uploaded_file($uploadTmp)) {
    echo json_encode(["success" => false, "error" => __('scores_import_error_upload')]);
    exit;
  }
  $fileName = isset($file["name"]) && is_string($file["name"]) ? $file["name"] : '';
  if (strtolower(pathinfo($fileName, PATHINFO_EXTENSION)) !== "csv") {
    echo json_encode(["success" => false, "error" => __('scores_import_error_invalid_csv')]);
    exit;
  }
  $fileSize = @filesize($uploadTmp);
  if ($fileSize === false || $fileSize <= 0) {
    echo json_encode(["success" => false, "error" => __('scores_import_error_empty_csv')]);
    exit;
  }
  if ($fileSize > SCORE_IMPORT_MAX_BYTES) {
    echo json_encode(["success" => false, "error" => __('scores_import_error_too_large')]);
    exit;
  }

  // Trust finfo rather than the client-provided MIME type.
  if (function_exists('finfo_open')) {
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_file($finfo, $uploadTmp) : false;
    if ($finfo) {
      finfo_close($finfo);
    }
    $allowedMimes = ['text/plain', 'text/csv', 'text/x-csv', 'application/csv', 'application/x-csv', 'application/vnd.ms-excel'];
    if (!is_string($mime) || !in_array(strtolower($mime), $allowedMimes, true)) {
      echo json_encode(["success" => false, "error" => __('scores_import_error_invalid_csv')]);
      exit;
    }
  }

  $tmpPath = null;
  try {
    $csv = score_import_read_rows($uploadTmp);
    if (count($csv) < 2) {
      echo json_encode(["success" => false, "error" => __('scores_import_error_empty_csv')]);
      exit;
    }

    array_shift($csv); // Remove header
    $totalRows = count($csv);

    $preview = [];
    $errors = [];
    $validCount = 0;

    foreach ($csv as $idx => $line) {
      $rowNum = $idx + 2; // +2 because we removed header and 1-indexed
      $parsed = score_import_parse_row($line);
      if (!$parsed['ok']) {
        $errors[] = ['row' => $rowNum, 'error' => __($parsed['error_key'])];
        continue;
      }

      $validCount++;
      if (count($preview) < 10) {
        $preview[] = [
          'row' => $rowNum,
          'player' => $parsed['playerName'],
          'score' => $parsed['score'],
          'country' => $parsed['country_raw'],
          'date' => $parsed['date_raw'],
        ];
      }
    }

    // Save temp file for import under an unguessable session-bound token.
    $token = null;
    if ($validCount > 0) {
      $tmpPath = rtrim(sys_get_temp_dir(), "/\\") . DIRECTORY_SEPARATOR . 'gmi_import_' . bin2hex(random_bytes(16)) . '.csv';
      if (file_exists($tmpPath)) {
        throw new RuntimeException('temp_exists');
      }
      if (!move_uploaded_file($uploadTmp, $tmpPath)) {
        throw new RuntimeException('move_failed');
      }
      @chmod($tmpPath, 0600);

      score_import_prune_tokens();
      $token = bin2hex(random_bytes(24));
      $_SESSION['score_imports'][$token] = [
        'path' => $tmpPath,
        'game_id' => $gameId,
        'user_id' => (int)$user['id'],
        'expires' => time() + SCORE_IMPORT_TTL,
      ];
      $tmpPath = null; // stored in session map; keep on success
    }

    echo json_encode([
      "success" => true,
      "total" => $totalRows,
      "valid" => $validCount,
      "errors_count" => count($errors),
      "preview" => $preview,
      "errors" => array_slice($errors, 0, 20),
      "tmp_file" => $token
    ]);
  } catch (Throwable $e) {
    if (is_string($tmpPath) && is_file($tmpPath)) {
      @unlink($tmpPath);
    }
    error_log('[score-import] parse failed: ' . $e->getMessage());
    $message = $e->getMessage() === 'too_many_rows'
      ? __('scores_import_error_too_many_rows')
      : __('scores_import_error_parse');
    echo json_encode(["success" => false, "error" => $message]);
  }
  exit;
}

// Handle AJAX import request (execute the import)
if (isset($_POST["action"]) && $_POST["action"] === "import") {
  csrf_validate_request();
  header('Content-Type: application/json');
  app_session_start();

  $token = isset($_POST["tmp_file"]) && is_string($_POST["tmp_file"]) ? $_POST["tmp_file"] : '';
  $entry = null;
  if (preg_match('/^[a-f0-9]{48}$/', $token) && isset($_SESSION['score_imports'][$token]) && is_array($_SESSION['score_imports'][$token])) {
    $entry = $_SESSION['score_imports'][$token];
    unset($_SESSION['score_imports'][$token]);
  }

  $tmpFile = '';
  if (
    is_array($entry)
    && (int)($entry['user_id'] ?? 0) === (int)$user['id']
    && (int)($entry['game_id'] ?? 0) === $gameId
    && (int)($entry['expires'] ?? 0) >= time()
    && isset($entry['path']) && is_string($entry['path'])
    && is_file($entry['path'])
  ) {
    $realDir = realpath(dirname($entry['path']));
    $tempDir = realpath(sys_get_temp_dir());
    if ($realDir !== false && $tempDir !== false && strcasecmp($realDir, $tempDir) === 0 && strpos(basename($entry['path']), 'gmi_import_') === 0) {
      $tmpFile = $entry['path'];
    }
  }

  if ($tmpFile === '' || !is_file($tmpFile)) {
    echo json_encode(["success" => false, "error" => __('scores_import_error_temp_missing')]);
    exit;
  }

  $inTransaction = false;
  try {
    $csv = score_import_read_rows($tmpFile);
    if (count($csv) < 2) {
      throw new RuntimeException('empty_csv');
    }
    array_shift($csv); // Remove header

    $db->begin_transaction();
    $inTransaction = true;

    $imported = 0;
    $skipped = 0;
    $errors = [];
    $total = count($csv);

    foreach ($csv as $idx => $line) {
      $rowNum = $idx + 2;
      $parsed = score_import_parse_row($line);
      if (!$parsed['ok']) {
        $skipped++;
        continue;
      }

      try {
        Player::create($parsed['playerName'], $gameId);
        $playerResult = Player::getByName($parsed['playerName']);
        $player = $playerResult ? $playerResult->fetch_assoc() : null;
        if (!$player) {
          throw new RuntimeException('player_lookup_failed');
        }
        Score::create(
          $gameId,
          (int)$player["player_id"],
          $parsed['score'],
          $parsed['ip'],
          $parsed['country'],
          $parsed['createdAt'],
          $parsed['sign'],
          $leaderboardId,
          $parsed['tags'],
          $parsed['data'],
          $parsed['env']
        );
        $imported++;
      } catch (Throwable $e) {
        $skipped++;
        error_log('[score-import] row ' . $rowNum . ' failed: ' . $e->getMessage());
        $errors[] = ['row' => $rowNum, 'error' => __('scores_import_error_row')];
      }
    }

    if (!$db->commit()) {
      throw new RuntimeException('commit_failed');
    }
    $inTransaction = false;

    echo json_encode([
      "success" => true,
      "total" => $total,
      "imported" => $imported,
      "skipped" => $skipped,
      "errors" => array_slice($errors, 0, 20)
    ]);
  } catch (Throwable $e) {
    if ($inTransaction) {
      try {
        $db->rollback();
      } catch (Throwable $rollbackError) {
      }
    }
    error_log('[score-import] import failed: ' . $e->getMessage());
    $message = $e->getMessage() === 'too_many_rows'
      ? __('scores_import_error_too_many_rows')
      : __('scores_import_error_parse');
    echo json_encode(["success" => false, "error" => $message]);
  } finally {
    if (is_file($tmpFile)) {
      @unlink($tmpFile);
    }
  }
  exit;
}

$pageName = __('scores_import_page_title', ['game' => htmlspecialchars($game["name"])]);
$breadcrumbs = [
  ['label' => __('breadcrumb_home'), 'href' => 'home.php'],
  ['label' => __('breadcrumb_games'), 'href' => 'games.php'],
  ['label' => $game['name'], 'href' => 'game.php?id=' . $gameId],
  ['label' => __('breadcrumb_leaderboards'), 'href' => 'leaderboards.php?game_id=' . $gameId],
];
if ($leaderboardId && !empty($lb)) {
  $breadcrumbs[] = ['label' => $lb['name']];
}
$breadcrumbs[] = ['label' => __('breadcrumb_import_scores')];
$backUrl = "game-scores.php?id=" . $gameId . ($leaderboardId ? "&leaderboard_id=" . $leaderboardId : "");
$view = "game-scores-import";
require_once("includes/layout.php");
