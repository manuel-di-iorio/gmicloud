<!-- AUTOMATED SCORE TESTS -->
<?php
require_once("./db.php");
require_once("./checkSession.php");

$isAdmin = isset($user["admin"]) && (int)$user["admin"] === 1;
if (!$isAdmin) {
  http_response_code(403);
  exit("Forbidden");
}

ini_set('display_errors', 1);
error_reporting(E_ALL);
require_once("../models/Game.php");
require_once("../models/Score.php");
require_once("../models/Leaderboard.php");
require_once("../models/Player.php");
require_once("./insertScore.php");

// Flush output while tests run so the live summary updates in real time.
@ini_set('zlib.output_compression', '0');
while (ob_get_level() > 0) { @ob_end_flush(); }
@ob_implicit_flush(true);

$gameId = 36;
$userId = 19;
$lbs = Leaderboard::listByGame($gameId);
$testLbId = !empty($lbs) ? $lbs[0]['leaderboard_id'] : 1;

function clearScores() {
  global $gameId, $userId, $testLbId;
  Score::clear($gameId, $userId, $testLbId);
}

function clearAllScores() {
  global $gameId, $userId;
  Score::clear($gameId, $userId);
}

function clearRateLimit($endpoint = null) {
  global $db;
  if ($endpoint) {
    $db->query("DELETE FROM api_rate_limits WHERE endpoint = '" . $endpoint . "'");
  } else {
    $db->query("DELETE FROM api_rate_limits");
  }
}

function rawRequest($method, $url, $data = null) {
  $content = null;
  if ($method === "POST" && $data) {
    $content = http_build_query($data);
  }
  $ctx = stream_context_create([
    'http' => [
      'method' => $method,
      'header'  => "Content-type: application/x-www-form-urlencoded\r\nX-Test-Run: 1",
      'content' => $content,
      'ignore_errors' => true
    ]
  ]);
  $response = file_get_contents($url, false, $ctx);
  return json_decode($response, true);
}

function rawJsonRequest($method, $url, $data = null) {
  $content = $data ? json_encode($data) : null;
  $ctx = stream_context_create([
    'http' => [
      'method' => $method,
      'header'  => "Content-type: application/json\r\nX-Test-Run: 1",
      'content' => $content,
      'ignore_errors' => true
    ]
  ]);
  $response = file_get_contents($url, false, $ctx);
  return json_decode($response, true);
}

function rawRequestsParallel($requests) {
  $mh = curl_multi_init();
  $ch = [];
  foreach ($requests as $i => $req) {
    $method = $req['method'] ?? 'GET';
    $url = $req['url'];
    $body = $req['body'] ?? null;
    $headers = $req['headers'] ?? [];

    $c = curl_init($url);
    curl_setopt($c, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($c, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($c, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($c, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($c, CURLOPT_TIMEOUT, 30);
    if ($method === 'POST' && $body) {
      curl_setopt($c, CURLOPT_POSTFIELDS, $body);
    }
    if (!empty($headers)) {
      curl_setopt($c, CURLOPT_HTTPHEADER, array_merge($headers, ['X-Test-Run: 1']));
    } else {
      curl_setopt($c, CURLOPT_HTTPHEADER, ['X-Test-Run: 1']);
    }
    curl_multi_add_handle($mh, $c);
    $ch[$i] = $c;
  }

  do {
    $status = curl_multi_exec($mh, $running);
    if ($running) {
      curl_multi_select($mh, 1);
    }
  } while ($running && $status === CURLM_OK);

  $results = [];
  foreach ($ch as $i => $c) {
    $results[$i] = json_decode(curl_multi_getcontent($c), true);
    curl_multi_remove_handle($mh, $c);
    curl_close($c);
  }
  curl_multi_close($mh);
  return $results;
}

function syncUrl() {
  global $config;
  return $config["host"] . "/api/v1/sync.php";
}

function addUrl($params = []) {
  global $config;
  $query = http_build_query($params);
  return $config["host"] . "/api/v1/scores/add.php" . ($query ? "?$query" : "");
}

function listUrl($params = []) {
  global $config;
  $query = http_build_query($params);
  return $config["host"] . "/api/v1/scores/list.php" . ($query ? "?$query" : "");
}

function playerAuthUrl($path, $params = []) {
  global $config;
  $query = http_build_query($params);
  return $config["host"] . "/player-auth/" . $path . ($query ? "?$query" : "");
}

function apiV1Url($path, $params = []) {
  global $config;
  $query = http_build_query($params);
  return $config["host"] . "/api/v1/" . $path . ($query ? "?$query" : "");
}

function clearLoginSessions() {
  global $db;
  $db->query("DELETE FROM player_login_sessions");
}

$player = base64_encode("test");
$player2 = base64_encode("test2");
$secretData = Game::getClientSecretById($gameId)->fetch_assoc();
if (!$secretData || !isset($secretData["client_secret"])) {
  die("Error: Could not retrieve client_secret for gameId $gameId");
}
$secret = $secretData["client_secret"];

function computeAddHash($overrides = [], $lbId = null, $tagVal = null, $leaderboardField = "leaderboard_id") {
  global $gameId, $score, $player, $secret;
  $salt = "game=$gameId";
  if ($lbId !== null) {
    $salt .= "&$leaderboardField=$lbId";
  }
  if ($tagVal !== null) {
    $salt .= "&tags=$tagVal";
  }
  $p = $overrides["player"] ?? $player;
  $s = $overrides["score"] ?? $score;
  $salt .= "&score=$s&player=$p";
  return sha1($salt . $secret);
}

$score = 50;
$testStartTime = microtime(true);
$passed = 0;
$failed = 0;
$testName = "";
$lastTestTime = 0;

function ok() {
  global $passed, $testName, $lastTestTime;
  $passed++;
  $time = $lastTestTime > 0 ? " <span class=\"detail\">(" . round($lastTestTime * 1000, 0) . "ms)</span>" : "";
  echo "<li class=\"ok\"><span class=\"icon\">&#10003;</span><span class=\"label\">" . htmlspecialchars($testName) . $time . "</span></li>\n";
}

function fail($detail = "") {
  global $failed, $testName, $lastTestTime;
  $failed++;
  $extra = $detail ? " <span class=\"detail\">- " . htmlspecialchars($detail) . "</span>" : "";
  $time = $lastTestTime > 0 ? " <span class=\"detail\">(" . round($lastTestTime * 1000, 0) . "ms)</span>" : "";
  echo "<li class=\"fail\"><span class=\"icon\">&#10007;</span><span class=\"label\">" . htmlspecialchars($testName) . $extra . $time . "</span></li>\n";
}

function reportPass($name, $detail = "") {
  global $passed, $lastTestTime;
  $passed++;
  $extra = $detail ? " <span class=\"detail\">" . htmlspecialchars($detail) . "</span>" : "";
  $time = $lastTestTime > 0 ? " <span class=\"detail\">(" . round($lastTestTime * 1000, 0) . "ms)</span>" : "";
  echo "<li class=\"ok\"><span class=\"icon\">&#10003;</span><span class=\"label\">" . htmlspecialchars($name) . $extra . $time . "</span></li>\n";
}

function reportFail($name, $detail = "") {
  global $failed, $lastTestTime;
  $failed++;
  $extra = $detail ? " <span class=\"detail\">- " . htmlspecialchars($detail) . "</span>" : "";
  $time = $lastTestTime > 0 ? " <span class=\"detail\">(" . round($lastTestTime * 1000, 0) . "ms)</span>" : "";
  echo "<li class=\"fail\"><span class=\"icon\">&#10007;</span><span class=\"label\">" . htmlspecialchars($name) . $extra . $time . "</span></li>\n";
}

function assertTest($name, $cond, $detail = "") {
  if ($cond) {
    reportPass($name);
  } else {
    reportFail($name, $detail);
  }
}

function addRequest($name, $data, $expectStatus = 200) {
  global $config, $passed, $failed, $lastTestTime;
  $testName = $name;
  clearScores();
  clearRateLimit();
  $t0 = microtime(true);
  $resp = rawRequest("POST", addUrl(), $data);
  $lastTestTime = microtime(true) - $t0;
  if ($expectStatus === 200) {
    if (isset($resp["status"]) && $resp["status"] === 200) {
      $passed++;
      echo "<li class=\"ok\"><span class=\"icon\">&#10003;</span><span class=\"label\">" . htmlspecialchars($testName) . " <span class=\"detail\">(" . round($lastTestTime * 1000, 0) . "ms)</span></span></li>\n";
    } else {
      $failed++;
      echo "<li class=\"fail\"><span class=\"icon\">&#10007;</span><span class=\"label\">" . htmlspecialchars($testName) . " <span class=\"detail\">- expected 200, got " . htmlspecialchars(json_encode($resp)) . " (" . round($lastTestTime * 1000, 0) . "ms)</span></span></li>\n";
    }
  } else {
    if (!isset($resp["status"]) || $resp["status"] !== 200) {
      $passed++;
      echo "<li class=\"ok\"><span class=\"icon\">&#10003;</span><span class=\"label\">" . htmlspecialchars($testName) . " <span class=\"detail\">(expected error $expectStatus) (" . round($lastTestTime * 1000, 0) . "ms)</span></span></li>\n";
    } else {
      $failed++;
      echo "<li class=\"fail\"><span class=\"icon\">&#10007;</span><span class=\"label\">" . htmlspecialchars($testName) . " <span class=\"detail\">- expected error $expectStatus, got 200 (" . round($lastTestTime * 1000, 0) . "ms)</span></span></li>\n";
    }
  }
}

function listRequest($name, $params, $expectStatus = 200) {
  global $passed, $failed, $lastTestTime;
  $testName = $name;
  clearRateLimit("get_scores");
  $resp = rawRequest("GET", listUrl($params));
  if ($expectStatus === 200) {
    if (isset($resp["status"]) && $resp["status"] === 200) {
      $passed++;
      echo "<li class=\"ok\"><span class=\"icon\">&#10003;</span><span class=\"label\">" . htmlspecialchars($testName) . "</span></li>\n";
    } else {
      $failed++;
      echo "<li class=\"fail\"><span class=\"icon\">&#10007;</span><span class=\"label\">" . htmlspecialchars($testName) . " <span class=\"detail\">- expected 200, got " . htmlspecialchars(json_encode($resp)) . "</span></span></li>\n";
    }
  } else {
    if (!isset($resp["status"]) || $resp["status"] !== 200) {
      $passed++;
      echo "<li class=\"ok\"><span class=\"icon\">&#10003;</span><span class=\"label\">" . htmlspecialchars($testName) . " <span class=\"detail\">(expected error $expectStatus)</span></span></li>\n";
    } else {
      $failed++;
      echo "<li class=\"fail\"><span class=\"icon\">&#10007;</span><span class=\"label\">" . htmlspecialchars($testName) . " <span class=\"detail\">- expected error $expectStatus, got 200</span></span></li>\n";
    }
  }
}

/**
 * Run independent add-score requests in parallel while staying below the
 * add_score rate limit. Each chunk clears the rate limit table once; callers
 * that insert scores concurrently must use distinct player names.
 */
function addRequestBatch(array $cases) {
  global $passed, $failed;
  foreach (array_chunk($cases, 10) as $chunk) {
    clearScores();
    clearRateLimit();
    $reqs = [];
    foreach ($chunk as $i => $case) {
      $method = $case['method'] ?? 'POST';
      if ($method === 'GET') {
        $reqs[$i] = [
          'method' => 'GET',
          'url' => $case['url'],
        ];
      } else {
        $reqs[$i] = [
          'method' => 'POST',
          'url' => $case['url'] ?? addUrl(),
          'body' => http_build_query($case['data'] ?? []),
          'headers' => ['Content-type: application/x-www-form-urlencoded'],
        ];
      }
    }
    $t0 = microtime(true);
    $results = rawRequestsParallel($reqs);
    $ms = round((microtime(true) - $t0) * 1000, 0);
    foreach ($chunk as $i => $case) {
      $resp = $results[$i] ?? null;
      $expectStatus = $case['expectStatus'] ?? 200;
      $name = $case['name'];
      if ($expectStatus === 200) {
        if (isset($resp["status"]) && $resp["status"] === 200) {
          $passed++;
          echo "<li class=\"ok\"><span class=\"icon\">&#10003;</span><span class=\"label\">" . htmlspecialchars($name) . " <span class=\"detail\">(" . $ms . "ms)</span></span></li>\n";
        } else {
          $failed++;
          echo "<li class=\"fail\"><span class=\"icon\">&#10007;</span><span class=\"label\">" . htmlspecialchars($name) . " <span class=\"detail\">- expected 200, got " . htmlspecialchars(json_encode($resp)) . " (" . $ms . "ms)</span></span></li>\n";
        }
      } else {
        if (!isset($resp["status"]) || $resp["status"] !== 200) {
          $passed++;
          echo "<li class=\"ok\"><span class=\"icon\">&#10003;</span><span class=\"label\">" . htmlspecialchars($name) . " <span class=\"detail\">(expected error $expectStatus) (" . $ms . "ms)</span></span></li>\n";
        } else {
          $failed++;
          echo "<li class=\"fail\"><span class=\"icon\">&#10007;</span><span class=\"label\">" . htmlspecialchars($name) . " <span class=\"detail\">- expected error $expectStatus, got 200 (" . $ms . "ms)</span></span></li>\n";
        }
      }
    }
  }
}

/**
 * Run independent list-score requests in parallel. A single rate-limit reset
 * covers the whole batch (the get_scores limit is 60/minute and batches stay
 * below that).
 */
function listRequestBatch(array $cases) {
  global $passed, $failed;
  clearRateLimit("get_scores");
  foreach (array_chunk($cases, 50) as $chunk) {
    $reqs = [];
    foreach ($chunk as $i => $case) {
      $reqs[$i] = [
        'method' => 'GET',
        'url' => listUrl($case['params'] ?? []),
      ];
    }
    $results = rawRequestsParallel($reqs);
    foreach ($chunk as $i => $case) {
      $resp = $results[$i] ?? null;
      $expectStatus = $case['expectStatus'] ?? 200;
      $name = $case['name'];
      if ($expectStatus === 200) {
        if (isset($resp["status"]) && $resp["status"] === 200) {
          $passed++;
          echo "<li class=\"ok\"><span class=\"icon\">&#10003;</span><span class=\"label\">" . htmlspecialchars($name) . "</span></li>\n";
        } else {
          $failed++;
          echo "<li class=\"fail\"><span class=\"icon\">&#10007;</span><span class=\"label\">" . htmlspecialchars($name) . " <span class=\"detail\">- expected 200, got " . htmlspecialchars(json_encode($resp)) . "</span></span></li>\n";
        }
      } else {
        if (!isset($resp["status"]) || $resp["status"] !== 200) {
          $passed++;
          echo "<li class=\"ok\"><span class=\"icon\">&#10003;</span><span class=\"label\">" . htmlspecialchars($name) . " <span class=\"detail\">(expected error $expectStatus)</span></span></li>\n";
        } else {
          $failed++;
          echo "<li class=\"fail\"><span class=\"icon\">&#10007;</span><span class=\"label\">" . htmlspecialchars($name) . " <span class=\"detail\">- expected error $expectStatus, got 200</span></span></li>\n";
        }
      }
    }
  }
}

// =========================================================================
// ADD TESTS - Happy path
// =========================================================================
echo "<!DOCTYPE html>\n<html lang=\"en\">\n<head>\n<meta charset=\"UTF-8\">\n<meta name=\"viewport\" content=\"width=device-width, initial-scale=1\">\n<title>Score API Test Report</title>\n<style>\n*,*::before,*::after{box-sizing:border-box}\nbody{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;background:#0f172a;color:#cbd5e1;margin:0;padding:2rem 2.5rem;min-height:100vh}\nh1{color:#f1f5f9;font-size:1.6rem;font-weight:700;margin:0 0 .25rem;letter-spacing:-.02em}\n.subtitle{color:#64748b;font-size:.875rem;margin:0 0 2.5rem}\nh2{font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:#475569;margin:2rem 0 .4rem;padding-bottom:.4rem;border-bottom:1px solid #1e293b}\nul{list-style:none;padding:0;margin:0}\nli{display:flex;align-items:baseline;gap:.5rem;padding:.3rem .6rem;border-radius:5px;font-size:.84rem;line-height:1.5;margin-bottom:1px}\nli.ok{background:rgba(34,197,94,.07)}\nli.ok .icon{color:#22c55e;font-weight:700;flex-shrink:0;font-size:.85rem}\nli.fail{background:rgba(239,68,68,.1)}\nli.fail .icon{color:#ef4444;font-weight:700;flex-shrink:0;font-size:.85rem}\n.label{color:#e2e8f0}\n.detail{color:#64748b;font-size:.78rem;font-family:'Courier New',monospace}\n.summary{margin-top:2.5rem;padding:1.5rem 2rem;border-radius:10px;display:flex;gap:2.5rem;align-items:center;border:1px solid}\n.summary.all-pass{background:rgba(34,197,94,.07);border-color:rgba(34,197,94,.2)}\n.summary.has-fail{background:rgba(239,68,68,.07);border-color:rgba(239,68,68,.2)}\n.stat .num{font-size:2.8rem;font-weight:800;line-height:1}\n.stat .lbl{font-size:.7rem;color:#64748b;text-transform:uppercase;letter-spacing:.06em;margin-top:.2rem}\n.num.pass{color:#22c55e}\n.num.fail{color:#ef4444}\n.divider{width:1px;background:#1e293b;align-self:stretch}\n.msg{font-size:1rem;font-weight:600}\n.msg.ok{color:#22c55e}\n.msg.fail{color:#ef4444}\n</style>\n</head>\n<body>\n<h1>Score API Test Report</h1>\n<p class=\"subtitle\">Generated " . date('Y-m-d H:i:s') . "</p>\n";
// Live summary above the results, updated while the tests stream in.
echo <<<'HTML'
<style>
.summary.live{position:sticky;top:0;z-index:10;margin:0 0 2rem;background:rgba(15,23,42,.96);border-color:#1e293b;backdrop-filter:blur(8px);box-shadow:0 10px 30px rgba(0,0,0,.35)}
.summary.live .num{font-size:1.8rem}
.summary.live .stat .lbl{font-size:.62rem}
.summary.live .msg{font-size:.9rem}
</style>
<div class="summary live" id="live-summary">
  <div class="stat"><div class="num pass" id="live-passed">0</div><div class="lbl">Passed</div></div>
  <div class="divider"></div>
  <div class="stat"><div class="num fail" id="live-failed">0</div><div class="lbl">Failed</div></div>
  <div class="divider"></div>
  <div class="stat"><div class="num" id="live-total" style="color:#94a3b8">0</div><div class="lbl">Total</div></div>
  <div class="divider"></div>
  <div class="stat"><div class="num" id="live-time" style="color:#94a3b8">0.0s</div><div class="lbl">Time</div></div>
  <div class="divider"></div>
  <div class="msg ok" id="live-msg">Running&hellip;</div>
</div>
<div id="test-results">
<script>
(function () {
  var results = document.getElementById('test-results');
  var summary = document.getElementById('live-summary');
  var passedEl = document.getElementById('live-passed');
  var failedEl = document.getElementById('live-failed');
  var totalEl = document.getElementById('live-total');
  var timeEl = document.getElementById('live-time');
  var msgEl = document.getElementById('live-msg');
  var started = performance.now();
  var finished = false;

  function render() {
    var passed = results.querySelectorAll('li.ok').length;
    var failed = results.querySelectorAll('li.fail').length;
    passedEl.textContent = passed;
    failedEl.textContent = failed;
    totalEl.textContent = passed + failed;
    if (finished) return;
    var elapsed = (performance.now() - started) / 1000;
    timeEl.textContent = elapsed.toFixed(1) + 's';
    summary.classList.toggle('all-pass', failed === 0 && passed > 0);
    summary.classList.toggle('has-fail', failed > 0);
    if (failed > 0) {
      msgEl.textContent = failed + (failed === 1 ? ' test failed' : ' tests failed');
      msgEl.className = 'msg fail';
    } else if (passed > 0) {
      msgEl.textContent = 'Running...';
      msgEl.className = 'msg ok';
    }
  }

  new MutationObserver(render).observe(results, { childList: true, subtree: true });
  setInterval(render, 100);
  render();

  window.__testsFinished = function (passed, failed, elapsed) {
    finished = true;
    passedEl.textContent = passed;
    failedEl.textContent = failed;
    totalEl.textContent = passed + failed;
    timeEl.textContent = elapsed + 's';
    summary.classList.toggle('all-pass', failed === 0);
    summary.classList.toggle('has-fail', failed > 0);
    msgEl.className = 'msg ' + (failed > 0 ? 'fail' : 'ok');
    msgEl.textContent = failed > 0
      ? failed + (failed === 1 ? ' test failed' : ' tests failed')
      : 'All tests passed!';
  };
})();
</script>
HTML;
echo "<section>\n<h2>ADD API &mdash; Happy Path</h2>\n<ul>\n";

$tagLeaderboardId = "secondary";
$addPlayer = static fn($suffix) => base64_encode("test_" . $suffix);
$addCases = [];

// 1. Minimal: game + score + player + hash (no leaderboard_id)
$p = $addPlayer("01");
$addCases[] = ["name" => "add: minimal (game, score, player, hash)", "data" => [
  "game" => $gameId,
  "score" => $score,
  "player" => $p,
  "hash" => computeAddHash(["player" => $p]),
]];

// 2. With leaderboard_id (numeric, legacy)
$p = $addPlayer("02");
$addCases[] = ["name" => "add: + leaderboard_id (numeric)", "data" => [
  "game" => $gameId,
  "leaderboard_id" => $testLbId,
  "score" => $score,
  "player" => $p,
  "hash" => computeAddHash(["player" => $p], $testLbId),
]];

// 2b. With leaderboardId (numeric, canonical)
$p = $addPlayer("02b");
$addCases[] = ["name" => "add: + leaderboardId (numeric)", "data" => [
  "game" => $gameId,
  "leaderboardId" => $testLbId,
  "score" => $score,
  "player" => $p,
  "hash" => computeAddHash(["player" => $p], $testLbId, null, "leaderboardId"),
]];

// 3. With leaderboard_id as tag string (old client compat)
$p = $addPlayer("03");
$addCases[] = ["name" => "add: + leaderboard_id as tag string", "data" => [
  "game" => $gameId,
  "leaderboard_id" => $tagLeaderboardId,
  "score" => $score,
  "player" => $p,
  "hash" => computeAddHash(["player" => $p], $tagLeaderboardId),
]];

// 3b. With leaderboardId as tag string (canonical)
$p = $addPlayer("03b");
$addCases[] = ["name" => "add: + leaderboardId as tag string", "data" => [
  "game" => $gameId,
  "leaderboardId" => $tagLeaderboardId,
  "score" => $score,
  "player" => $p,
  "hash" => computeAddHash(["player" => $p], $tagLeaderboardId, null, "leaderboardId"),
]];

// 4. With tags
$p = $addPlayer("04");
$addCases[] = ["name" => "add: + tags", "data" => [
  "game" => $gameId,
  "score" => $score,
  "player" => $p,
  "tags" => "secondary",
  "hash" => computeAddHash(["player" => $p], null, "secondary"),
]];

// 5. With leaderboard_id (numeric) + tags
$p = $addPlayer("05");
$addCases[] = ["name" => "add: + leaderboard_id (numeric) + tags", "data" => [
  "game" => $gameId,
  "leaderboard_id" => $testLbId,
  "score" => $score,
  "player" => $p,
  "tags" => "secondary",
  "hash" => computeAddHash(["player" => $p], $testLbId, "secondary"),
]];

// 6. With sign
$p = $addPlayer("06");
$addCases[] = ["name" => "add: + sign", "data" => [
  "game" => $gameId,
  "score" => $score,
  "player" => $p,
  "sign" => "my_signature",
  "hash" => computeAddHash(["player" => $p]),
]];

// 7. With data
$p = $addPlayer("07");
$addCases[] = ["name" => "add: + data", "data" => [
  "game" => $gameId,
  "score" => $score,
  "player" => $p,
  "data" => json_encode(["level" => 5, "time" => 120]),
  "hash" => computeAddHash(["player" => $p]),
]];

// 8. With insertMode = higher (explicit default)
$p = $addPlayer("08");
$addCases[] = ["name" => "add: + insertMode=higher (explicit default)", "data" => [
  "game" => $gameId,
  "score" => $score,
  "player" => $p,
  "insertMode" => "higher",
  "hash" => computeAddHash(["player" => $p]),
]];

// 9. With insertMode = lower
$p = $addPlayer("09");
$addCases[] = ["name" => "add: + insertMode=lower", "data" => [
  "game" => $gameId,
  "score" => $score,
  "player" => $p,
  "insertMode" => "lower",
  "hash" => computeAddHash(["player" => $p]),
]];

// 10. With insertMode = all (should be treated as "higher")
$p = $addPlayer("10");
$addCases[] = ["name" => "add: + insertMode=all (treated as higher)", "data" => [
  "game" => $gameId,
  "score" => $score,
  "player" => $p,
  "insertMode" => "all",
  "hash" => computeAddHash(["player" => $p]),
]];

// 11. With minScore
$p = $addPlayer("11");
$addCases[] = ["name" => "add: + minScore", "data" => [
  "game" => $gameId,
  "score" => $score,
  "player" => $p,
  "minScore" => 10,
  "hash" => computeAddHash(["player" => $p]),
]];

// 12. With maxScore
$p = $addPlayer("12");
$addCases[] = ["name" => "add: + maxScore", "data" => [
  "game" => $gameId,
  "score" => $score,
  "player" => $p,
  "maxScore" => 100,
  "hash" => computeAddHash(["player" => $p]),
]];

// 13. With minScore + maxScore
$p = $addPlayer("13");
$addCases[] = ["name" => "add: + minScore + maxScore", "data" => [
  "game" => $gameId,
  "score" => $score,
  "player" => $p,
  "minScore" => 10,
  "maxScore" => 100,
  "hash" => computeAddHash(["player" => $p]),
]];

// 14. With env = test
$p = $addPlayer("14");
$addCases[] = ["name" => "add: + env=test", "data" => [
  "game" => $gameId,
  "score" => $score,
  "player" => $p,
  "env" => "test",
  "hash" => computeAddHash(["player" => $p]),
]];

// 15. Score = 0
$p = $addPlayer("15");
$addCases[] = ["name" => "add: score=0", "data" => [
  "game" => $gameId,
  "score" => 0,
  "player" => $p,
  "hash" => computeAddHash(["player" => $p, "score" => 0]),
], "expectStatus" => 200];

// 16. Negative score
$p = $addPlayer("16");
$addCases[] = ["name" => "add: negative score", "data" => [
  "game" => $gameId,
  "score" => -100,
  "player" => $p,
  "hash" => computeAddHash(["player" => $p, "score" => -100]),
], "expectStatus" => 200];

// 17. Float score
$p = $addPlayer("17");
$addCases[] = ["name" => "add: float score (99.5)", "data" => [
  "game" => $gameId,
  "score" => 99.5,
  "player" => $p,
  "hash" => computeAddHash(["player" => $p, "score" => 99.5]),
], "expectStatus" => 200];

// 18. Large score
$p = $addPlayer("18");
$addCases[] = ["name" => "add: large score (999999999)", "data" => [
  "game" => $gameId,
  "score" => 999999999,
  "player" => $p,
  "hash" => computeAddHash(["player" => $p, "score" => 999999999]),
], "expectStatus" => 200];

// 19. All optional params combined
$p = $addPlayer("19");
$addCases[] = ["name" => "add: all optional params combined", "data" => [
  "game" => $gameId,
  "leaderboard_id" => $testLbId,
  "score" => $score,
  "player" => $p,
  "tags" => "secondary",
  "sign" => "my_sign",
  "data" => '{"key":"value"}',
  "insertMode" => "higher",
  "minScore" => 10,
  "maxScore" => 200,
  "env" => "test",
  "hash" => computeAddHash(["player" => $p], $testLbId, "secondary"),
]];

// 20. Different player
$p = $addPlayer("20");
$addCases[] = ["name" => "add: different player", "data" => [
  "game" => $gameId,
  "score" => $score,
  "player" => $p,
  "hash" => computeAddHash(["player" => $p]),
]];

// 21. Empty tags (API keeps &tags= in hash because isset($_POST["tags"]) is true)
$p = $addPlayer("21");
$emptyTagsHash = sha1("game=$gameId&tags=&score=$score&player=$p" . $secret);
$addCases[] = ["name" => "add: empty tags", "data" => [
  "game" => $gameId,
  "score" => $score,
  "player" => $p,
  "tags" => "",
  "hash" => $emptyTagsHash,
]];

// 22. score as string "100"
$p = $addPlayer("22");
$addCases[] = ["name" => "add: score as string '100'", "data" => [
  "game" => $gameId,
  "score" => "100",
  "player" => $p,
  "hash" => computeAddHash(["player" => $p, "score" => "100"]),
]];

addRequestBatch($addCases);

// =========================================================================
// ADD TESTS - Update behavior (insertMode)
// =========================================================================
echo "</ul></section>\n<section>\n<h2>ADD API &mdash; Update Behavior</h2>\n<ul>\n";

// 23-26. insertMode update behavior: distinct players let the two steps run as
// parallel waves instead of eight sequential requests.
clearScores();
clearRateLimit();
$updateCases = [
  ["mode" => "higher", "first" => 200, "second" => 100, "expect" => "nothing", "label" => "insertMode=higher: lower score does not update"],
  ["mode" => "higher", "first" => 50, "second" => 100, "expect" => "updated", "label" => "insertMode=higher: higher score updates"],
  ["mode" => "lower", "first" => 200, "second" => 100, "expect" => "updated", "label" => "insertMode=lower: lower score updates"],
  ["mode" => "lower", "first" => 50, "second" => 100, "expect" => "nothing", "label" => "insertMode=lower: higher score does not update"],
];
$firstReqs = [];
$secondReqs = [];
foreach ($updateCases as $i => $case) {
  $p = base64_encode("upd_" . $i);
  $updateCases[$i]["player"] = $p;
  $firstReqs[$i] = [
    'method' => 'POST',
    'url' => addUrl(),
    'body' => http_build_query([
      "game" => $gameId,
      "leaderboard_id" => $testLbId,
      "score" => $case["first"],
      "player" => $p,
      "hash" => computeAddHash(["player" => $p, "score" => $case["first"]], $testLbId),
    ]),
    'headers' => ['Content-type: application/x-www-form-urlencoded'],
  ];
  $secondReqs[$i] = [
    'method' => 'POST',
    'url' => addUrl(),
    'body' => http_build_query([
      "game" => $gameId,
      "leaderboard_id" => $testLbId,
      "score" => $case["second"],
      "player" => $p,
      "insertMode" => $case["mode"],
      "hash" => computeAddHash(["player" => $p, "score" => $case["second"]], $testLbId),
    ]),
    'headers' => ['Content-type: application/x-www-form-urlencoded'],
  ];
}
rawRequestsParallel($firstReqs);
$secondResults = rawRequestsParallel($secondReqs);
foreach ($updateCases as $i => $case) {
  $resp2 = $secondResults[$i] ?? null;
  if (isset($resp2["scoreAction"]) && $resp2["scoreAction"] === $case["expect"]) {
    $passed++; echo "<li class=\"ok\"><span class=\"icon\">&#10003;</span><span class=\"label\">" . htmlspecialchars($case["label"]) . "</span></li>\n";
  } else {
    $failed++; echo "<li class=\"fail\"><span class=\"icon\">&#10007;</span><span class=\"label\">insertMode=" . htmlspecialchars($case["mode"]) . " <span class=\"detail\">- expected '" . htmlspecialchars($case["expect"]) . "', got " . htmlspecialchars(json_encode($resp2)) . "</span></span></li>\n";
  }
}

// =========================================================================
// ADD TESTS - Error paths
// =========================================================================
echo "</ul></section>\n<section>\n<h2>ADD API &mdash; Error Paths</h2>\n<ul>\n";

// 27-38. Error paths: independent requests in two rate-limit-safe waves.
$longPlayer = base64_encode(str_repeat("a", 65));
$addErrorCases = [
  ["name" => "add error: missing game", "expectStatus" => 400, "data" => [
    "score" => $score, "player" => $player, "hash" => "dummy",
  ]],
  ["name" => "add error: missing score", "expectStatus" => 400, "data" => [
    "game" => $gameId, "player" => $player, "hash" => "dummy",
  ]],
  ["name" => "add error: missing hash", "expectStatus" => 400, "data" => [
    "game" => $gameId, "score" => $score, "player" => $player,
  ]],
  ["name" => "add error: invalid hash", "expectStatus" => 401, "data" => [
    "game" => $gameId, "score" => $score, "player" => $player, "hash" => "invalidhash123",
  ]],
  ["name" => "add error: invalid insertMode", "expectStatus" => 400, "data" => [
    "game" => $gameId, "score" => $score, "player" => $player,
    "insertMode" => "invalid", "hash" => computeAddHash(),
  ]],
  ["name" => "add error: non-numeric score", "expectStatus" => 400, "data" => [
    "game" => $gameId, "score" => "abc", "player" => $player,
    "hash" => computeAddHash(["score" => "abc"]),
  ]],
  ["name" => "add error: player name too long", "expectStatus" => 400, "data" => [
    "game" => $gameId, "score" => $score, "player" => $longPlayer,
    "hash" => computeAddHash(["player" => $longPlayer]),
  ]],
  ["name" => "add error: invalid leaderboard_id (wrong game)", "expectStatus" => 400, "data" => [
    "game" => $gameId, "leaderboard_id" => 99999, "score" => $score, "player" => $player,
    "hash" => computeAddHash([], 99999),
  ]],
  ["name" => "add error: non-existent game", "expectStatus" => 404, "data" => [
    "game" => 99999, "score" => $score, "player" => $player, "hash" => "dummy",
  ]],
  ["name" => "add error: GET method not allowed", "expectStatus" => 405,
    "method" => "GET", "url" => addUrl(["game" => $gameId, "score" => $score])],
  ["name" => "add error: hash with wrong secret", "expectStatus" => 401, "data" => [
    "game" => $gameId, "score" => $score, "player" => $player,
    "hash" => sha1("game=$gameId&score=$score&player=$player" . "wrong_secret"),
  ]],
  ["name" => "add error: empty POST body", "expectStatus" => 400, "data" => []],
];
addRequestBatch($addErrorCases);

// =========================================================================
// LIST TESTS - Happy path
// =========================================================================
echo "</ul></section>\n<section>\n<h2>LIST API &mdash; Happy Path</h2>\n<ul>\n";

$listCases = [
  ["name" => "list: minimal (game only)", "params" => ["game" => $gameId]],
  ["name" => "list: + leaderboard_id (numeric)", "params" => ["game" => $gameId, "leaderboard_id" => $testLbId]],
  ["name" => "list: + leaderboardId (numeric)", "params" => ["game" => $gameId, "leaderboardId" => $testLbId]],
  ["name" => "list: + leaderboard_id as tag string", "params" => ["game" => $gameId, "leaderboard_id" => "secondary"]],
  ["name" => "list: + leaderboardId as tag string", "params" => ["game" => $gameId, "leaderboardId" => "secondary"]],
  ["name" => "list: + tags", "params" => ["game" => $gameId, "tags" => "secondary"]],
  ["name" => "list: + page=0", "params" => ["game" => $gameId, "page" => 0]],
  ["name" => "list: + page=1", "params" => ["game" => $gameId, "page" => 1]],
  ["name" => "list: + limit=1", "params" => ["game" => $gameId, "limit" => 1]],
  ["name" => "list: + limit=50", "params" => ["game" => $gameId, "limit" => 50]],
  ["name" => "list: + limit=1000", "params" => ["game" => $gameId, "limit" => 1000]],
  ["name" => "list: + page=2 + limit=5", "params" => ["game" => $gameId, "page" => 2, "limit" => 5]],
  ["name" => "list: + order=ASC", "params" => ["game" => $gameId, "order" => "ASC"]],
  ["name" => "list: + order=DESC", "params" => ["game" => $gameId, "order" => "DESC"]],
  ["name" => "list: + player (base64)", "params" => ["game" => $gameId, "player" => $player]],
  ["name" => "list: + includePlayer", "params" => ["game" => $gameId, "includePlayer" => $player]],
  ["name" => "list: + startTime", "params" => ["game" => $gameId, "startTime" => "2024-01-01"]],
  ["name" => "list: + endTime", "params" => ["game" => $gameId, "endTime" => "2025-12-31"]],
  ["name" => "list: + startTime + endTime", "params" => ["game" => $gameId, "startTime" => "2024-01-01", "endTime" => "2025-12-31"]],
  ["name" => "list: + env=test", "params" => ["game" => $gameId, "env" => "test"]],
  ["name" => "list: + env=production", "params" => ["game" => $gameId, "env" => "production"]],
  ["name" => "list: + env=all", "params" => ["game" => $gameId, "env" => "all"]],
  ["name" => "list: combined (page + limit + order + tags)", "params" => ["game" => $gameId, "page" => 0, "limit" => 10, "order" => "ASC", "tags" => "secondary"]],
  ["name" => "list: limit=0 (edge case)", "params" => ["game" => $gameId, "limit" => 0]],
  ["name" => "list: limit=5000 (clamped to 1000)", "params" => ["game" => $gameId, "limit" => 5000]],
  ["name" => "list: page=-1 (clamped to 0)", "params" => ["game" => $gameId, "page" => -1]],
  ["name" => "list: limit=-5 (clamped to 0)", "params" => ["game" => $gameId, "limit" => -5]],
  ["name" => "list: combined (startTime + endTime + player + order)", "params" => ["game" => $gameId, "startTime" => "2024-01-01", "endTime" => "2025-12-31", "player" => $player, "order" => "ASC"]],
  ["name" => "list: order=asc (lowercase)", "params" => ["game" => $gameId, "order" => "asc"]],
  ["name" => "list: combined (env + page + limit + order)", "params" => ["game" => $gameId, "env" => "production", "page" => 0, "limit" => 20, "order" => "DESC"]],
  ["name" => "list: startTime with datetime", "params" => ["game" => $gameId, "startTime" => "2024-06-15 10:30:00"]],
  ["name" => "list: endTime with datetime", "params" => ["game" => $gameId, "endTime" => "2025-06-15 23:59:59"]],
  ["name" => "list: includePlayer + player together", "params" => ["game" => $gameId, "player" => $player, "includePlayer" => $player]],
  ["name" => "list: leaderboard_id tag + tags (tag overrides)", "params" => ["game" => $gameId, "leaderboard_id" => "secondary", "tags" => "primary"]],
  ["name" => "list: leaderboardId tag + tags (tag overrides)", "params" => ["game" => $gameId, "leaderboardId" => "secondary", "tags" => "primary"]],
];
listRequestBatch($listCases);

// 32c. Private leaderboard hash: canonical name, legacy name and matching rules
$testLbRow = Leaderboard::getById($testLbId);
$testLbWasPrivate = !empty($testLbRow["is_private"]);
exec_query("UPDATE $dbTableLeaderboards SET is_private = 1 WHERE leaderboard_id = ?", ["i", $testLbId]);
try {
  clearRateLimit("get_scores");
  $privateResults = rawRequestsParallel([
    ['method' => 'GET', 'url' => listUrl([
      "game" => $gameId,
      "leaderboardId" => $testLbId,
      "hash" => sha1("game=$gameId&leaderboardId=$testLbId" . $secret),
    ])],
    ['method' => 'GET', 'url' => listUrl([
      "game" => $gameId,
      "leaderboard_id" => $testLbId,
      "hash" => sha1("game=$gameId&leaderboard_id=$testLbId" . $secret),
    ])],
    ['method' => 'GET', 'url' => listUrl([
      "game" => $gameId,
      "leaderboardId" => $testLbId,
      "hash" => sha1("game=$gameId&leaderboard_id=$testLbId" . $secret),
    ])],
  ]);
  $resp = $privateResults[0];
  assertTest(
    "list private hash: leaderboardId signed as leaderboardId",
    isset($resp["status"]) && $resp["status"] === 200,
    "got " . json_encode($resp)
  );
  $resp = $privateResults[1];
  assertTest(
    "list private hash: legacy leaderboard_id still works",
    isset($resp["status"]) && $resp["status"] === 200,
    "got " . json_encode($resp)
  );
  $resp = $privateResults[2];
  assertTest(
    "list private hash: leaderboardId requires matching canonical signature",
    isset($resp["status"]) && $resp["status"] !== 200 && ($resp["code"] ?? "") === "AuthorizationError",
    "got " . json_encode($resp)
  );
} finally {
  exec_query("UPDATE $dbTableLeaderboards SET is_private = ? WHERE leaderboard_id = ?", ["ii", $testLbWasPrivate ? 1 : 0, $testLbId]);
}

// =========================================================================
// LIST TESTS - Error paths
// =========================================================================
echo "</ul></section>\n<section>\n<h2>LIST API &mdash; Error Paths</h2>\n<ul>\n";

listRequestBatch([
  ["name" => "list error: missing game", "params" => [], "expectStatus" => 400],
  ["name" => "list error: invalid leaderboard_id (wrong game)", "params" => ["game" => $gameId, "leaderboard_id" => 99999], "expectStatus" => 400],
  ["name" => "list error: invalid leaderboardId (wrong game)", "params" => ["game" => $gameId, "leaderboardId" => 99999], "expectStatus" => 400],
  ["name" => "list error: invalid startTime", "params" => ["game" => $gameId, "startTime" => "not-a-date"], "expectStatus" => 400],
  ["name" => "list error: invalid endTime", "params" => ["game" => $gameId, "endTime" => "not-a-date"], "expectStatus" => 400],
  ["name" => "list error: non-existent game", "params" => ["game" => 99999], "expectStatus" => 404],
]);

// 38. POST method not allowed
$testName = "list error: POST method not allowed";
$resp = rawRequest("POST", listUrl(["game" => $gameId]));
if (!isset($resp["status"]) || $resp["status"] !== 200) {
  $passed++; echo "<li class=\"ok\"><span class=\"icon\">&#10003;</span><span class=\"label\">" . htmlspecialchars($testName) . " <span class=\"detail\">(expected error)</span></span></li>\n";
} else {
  $failed++; echo "<li class=\"fail\"><span class=\"icon\">&#10007;</span><span class=\"label\">" . htmlspecialchars($testName) . " <span class=\"detail\">- expected error, got 200</span></span></li>\n";
}

// =========================================================================
// PLAYER LOGIN TESTS - OAuth flow (browser step mocked)
// =========================================================================
// The real flow is: SDK calls login-start -> opens a browser -> Discord OAuth2
// -> discord/callback.php links the authenticated user to the login session.
// OAuth2 cannot be replayed in an automated test, so we mock the browser+Discord
// step by writing user_id directly into player_login_sessions, exactly like
// callback.php does after a successful Discord authentication.
echo "</ul></section>\n<section>\n<h2>PLAYER LOGIN API &mdash; OAuth Flow (browser mocked)</h2>\n<ul>\n";

// --- login-start ---------------------------------------------------------

// 1. POST login-start returns a valid 64-hex session token
clearLoginSessions();
$resp = rawRequest("POST", playerAuthUrl("login-start.php"));
$sessionToken = $resp["session_token"] ?? "";
assertTest(
  "login-start: POST returns a 64-hex session_token",
  isset($resp["status"]) && $resp["status"] === 200 && (bool)preg_match('/^[a-f0-9]{64}$/', $sessionToken),
  "got " . json_encode($resp)
);

// 2-6. Independent login-start/check-session requests in one parallel batch.
$earlyLoginResults = rawRequestsParallel([
  'login_get' => ['method' => 'GET', 'url' => playerAuthUrl("login-start.php")],
  'pending' => ['method' => 'GET', 'url' => playerAuthUrl("check-session.php", ["session" => $sessionToken])],
  'missing_session' => ['method' => 'GET', 'url' => playerAuthUrl("check-session.php")],
  'invalid_session' => ['method' => 'GET', 'url' => playerAuthUrl("check-session.php", ["session" => "abc123"])],
  'post_check_session' => ['method' => 'POST', 'url' => playerAuthUrl("check-session.php", ["session" => $sessionToken])],
]);

// 2. login-start GET not allowed
$resp = $earlyLoginResults['login_get'];
assertTest(
  "login-start error: GET method not allowed",
  isset($resp["status"]) && $resp["status"] === 405,
  "got " . json_encode($resp)
);

// --- check-session (polling, before OAuth completes) ---------------------

// 3. Pending session → logged=false
$resp = $earlyLoginResults['pending'];
assertTest(
  "check-session: pending session returns logged=false",
  isset($resp["logged"]) && $resp["logged"] === false,
  "got " . json_encode($resp)
);

// 4. Missing session param → 400
$resp = $earlyLoginResults['missing_session'];
assertTest(
  "check-session error: missing session param",
  isset($resp["status"]) && $resp["status"] === 400,
  "got " . json_encode($resp)
);

// 5. Invalid session token length → 400
$resp = $earlyLoginResults['invalid_session'];
assertTest(
  "check-session error: invalid session token length",
  isset($resp["status"]) && $resp["status"] === 400,
  "got " . json_encode($resp)
);

// 6. POST not allowed → 405
$resp = $earlyLoginResults['post_check_session'];
assertTest(
  "check-session error: POST method not allowed",
  isset($resp["status"]) && $resp["status"] === 405,
  "got " . json_encode($resp)
);

// --- MOCK: simulate the browser + Discord OAuth callback -----------------

// 7. Link the user to the session (mock of discord/callback.php), then poll
exec_query(
  "UPDATE player_login_sessions SET user_id = ? WHERE session_token = ?",
  ["is", $userId, $sessionToken]
);
$resp = rawRequest("GET", playerAuthUrl("check-session.php", ["session" => $sessionToken]));
$loginToken = $resp["token"] ?? "";
assertTest(
  "check-session: after mocked OAuth returns logged=true + token + username",
  isset($resp["logged"]) && $resp["logged"] === true
    && isset($resp["user_id"]) && (int)$resp["user_id"] === $userId
    && !empty($resp["token"]) && isset($resp["username"]),
  "got " . json_encode($resp)
);

// Build a valid encrypted token exactly like the server issues it
$validToken = aes_encrypt(json_encode(["id" => $userId]), true);
$garbageToken = base64_encode(str_repeat("\x42", 64));
$ghostToken = aes_encrypt(json_encode(["id" => 99999999]), true);

// 8-16. Independent session/token/logout checks in one parallel batch.
$loginRequests = [
  'consumed' => ['method' => 'GET', 'url' => playerAuthUrl("check-session.php", ["session" => $sessionToken])],
  'valid' => ['method' => 'GET', 'url' => playerAuthUrl("check-token.php", ["token" => $validToken, "game" => $gameId])],
  'missing_token' => ['method' => 'GET', 'url' => playerAuthUrl("check-token.php", ["game" => $gameId])],
  'missing_game' => ['method' => 'GET', 'url' => playerAuthUrl("check-token.php", ["token" => $validToken])],
  'garbage' => ['method' => 'GET', 'url' => playerAuthUrl("check-token.php", ["token" => $garbageToken, "game" => $gameId])],
  'ghost' => ['method' => 'GET', 'url' => playerAuthUrl("check-token.php", ["token" => $ghostToken, "game" => $gameId])],
  'post_check_token' => ['method' => 'POST', 'url' => playerAuthUrl("check-token.php", ["token" => $validToken, "game" => $gameId])],
  'logout' => ['method' => 'POST', 'url' => apiV1Url("player-logout.php")],
];
if (!empty($loginToken)) {
  $loginRequests['issued'] = ['method' => 'GET', 'url' => playerAuthUrl("check-token.php", ["token" => $loginToken, "game" => $gameId])];
}
$loginResults = rawRequestsParallel($loginRequests);

// 8. Session is single-use: consumed (deleted) after a successful poll
$resp = $loginResults['consumed'];
assertTest(
  "check-session: session consumed (single-use) after success",
  isset($resp["logged"]) && $resp["logged"] === false,
  "got " . json_encode($resp)
);

// --- check-token ---------------------------------------------------------

// 9. Valid token + game → valid=true
$resp = $loginResults['valid'];
assertTest(
  "check-token: valid token returns valid=true",
  isset($resp["valid"]) && $resp["valid"] === true
    && isset($resp["user_id"]) && (int)$resp["user_id"] === $userId,
  "got " . json_encode($resp)
);

// 10. Token issued by check-session also validates
if (!empty($loginToken)) {
  $resp = $loginResults['issued'];
  assertTest(
    "check-token: token issued by check-session is valid",
    isset($resp["valid"]) && $resp["valid"] === true,
    "got " . json_encode($resp)
  );
} else {
  reportFail("check-token: token issued by check-session is valid", "no login token captured");
}

// 11. Missing token → 400
$resp = $loginResults['missing_token'];
assertTest(
  "check-token error: missing token",
  isset($resp["status"]) && $resp["status"] === 400,
  "got " . json_encode($resp)
);

// 12. Missing game → 400
$resp = $loginResults['missing_game'];
assertTest(
  "check-token error: missing game",
  isset($resp["status"]) && $resp["status"] === 400,
  "got " . json_encode($resp)
);

// 13. Garbage token → valid=false (status 200)
// Must be a base64 string that decodes to ≥49 bytes (16 IV + 32 HMAC + 1 payload) so
// openssl_decrypt() receives a full-length IV and emits no E_WARNING that would
// corrupt the JSON output on servers with display_errors=On (e.g. XAMPP dev).
// The HMAC check still fails → Exception caught → valid=false.
$resp = $loginResults['garbage'];
assertTest(
  "check-token: garbage token returns valid=false",
  isset($resp["valid"]) && $resp["valid"] === false,
  "got " . json_encode($resp)
);

// 14. Token for a non-existent user → valid=false
$resp = $loginResults['ghost'];
assertTest(
  "check-token: non-existent user returns valid=false",
  isset($resp["valid"]) && $resp["valid"] === false,
  "got " . json_encode($resp)
);

// 15. POST not allowed → 405
$resp = $loginResults['post_check_token'];
assertTest(
  "check-token error: POST method not allowed",
  isset($resp["status"]) && $resp["status"] === 405,
  "got " . json_encode($resp)
);

// --- player-logout -------------------------------------------------------

// 16. player-logout clears the cookie and returns success
$resp = $loginResults['logout'];
assertTest(
  "player-logout: returns status 200",
  isset($resp["status"]) && $resp["status"] === 200,
  "got " . json_encode($resp)
);

// =========================================================================
// SYNC API TESTS
// =========================================================================
echo "<section>\n<h2>SYNC API</h2><ul>\n";

function syncOpId() {
  return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
    mt_rand(0, 0xffff), mt_rand(0, 0xffff),
    mt_rand(0, 0xffff),
    mt_rand(0, 0x0fff) | 0x4000,
    mt_rand(0, 0x3fff) | 0x8000,
    mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
  );
}

function syncHash($overrides = []) {
  global $gameId, $player, $secret, $testLbId;
  $s = $overrides["score"] ?? 100;
  $p = $overrides["player"] ?? $player;
  $lb = $overrides["leaderboard_id"] ?? $testLbId;
  $salt = "game=$gameId";
  if ($lb !== null) $salt .= "&leaderboard_id=$lb";
  $salt .= "&score=$s&player=$p";
  return sha1($salt . $secret);
}

// 1. Single op → applied (sequential - needed for test 2)
clearScores();
$opId1 = syncOpId();
$hash1 = syncHash(["score" => 200]);
$resp = rawJsonRequest("POST", syncUrl(), [
  "operations" => [[
    "op_id" => $opId1,
    "type" => "score.submit",
    "payload" => [
      "game" => $gameId, "score" => 200, "player" => $player,
      "hash" => $hash1, "leaderboard_id" => $testLbId
    ]
  ]]
]);
assertTest(
  "sync: single op → applied",
  isset($resp["status"]) && $resp["status"] === 200
  && isset($resp["results"][0]) && $resp["results"][0]["status"] === "applied",
  "got " . json_encode($resp)
);

// 2. Same op again → duplicate (depends on test 1)
$resp = rawJsonRequest("POST", syncUrl(), [
  "operations" => [[
    "op_id" => $opId1,
    "type" => "score.submit",
    "payload" => [
      "game" => $gameId, "score" => 200, "player" => $player,
      "hash" => $hash1, "leaderboard_id" => $testLbId
    ]
  ]]
]);
assertTest(
  "sync: duplicate op → duplicate status",
  isset($resp["results"][0]) && $resp["results"][0]["status"] === "duplicate",
  "got " . json_encode($resp)
);

// 3-10. Independent tests → parallel batch
clearScores();
clearRateLimit('sync_batch');

$opId2a = syncOpId();
$opId2b = syncOpId();
$opId3a = syncOpId();
$opId3b = syncOpId();
$opId4 = syncOpId();
$opId5 = syncOpId();
$ops21 = [];
for ($i = 0; $i < 21; $i++) {
  $ops21[] = ["op_id" => syncOpId(), "type" => "score.submit", "payload" => ["game" => $gameId]];
}

$syncTests = [
  ['name' => 'batch of 2', 'body' => ["operations" => [
    ["op_id" => $opId2a, "type" => "score.submit", "payload" => ["game" => $gameId, "score" => 300, "player" => $player, "hash" => syncHash(["score" => 300]), "leaderboard_id" => $testLbId]],
    ["op_id" => $opId2b, "type" => "score.submit", "payload" => ["game" => $gameId, "score" => 400, "player" => $player, "hash" => syncHash(["score" => 400]), "leaderboard_id" => $testLbId]]
  ]]],
  ['name' => 'wrong hash', 'body' => ["operations" => [
    ["op_id" => $opId3a, "type" => "score.submit", "payload" => ["game" => $gameId, "score" => 500, "player" => $player, "hash" => "invalidhash", "leaderboard_id" => $testLbId]],
    ["op_id" => $opId3b, "type" => "score.submit", "payload" => ["game" => $gameId, "score" => 600, "player" => $player, "hash" => syncHash(["score" => 600]), "leaderboard_id" => $testLbId]]
  ]]],
  ['name' => 'unknown type', 'body' => ["operations" => [
    ["op_id" => $opId4, "type" => "cloud_save.set", "payload" => ["game" => $gameId]]
  ]]],
  ['name' => 'missing op_id', 'body' => ["operations" => [
    ["type" => "score.submit", "payload" => ["game" => $gameId]]
  ]]],
  ['name' => 'invalid game_id', 'body' => ["operations" => [
    ["op_id" => $opId5, "type" => "score.submit", "payload" => ["game" => 0]]
  ]]],
  ['name' => 'empty body', 'body' => []],
  ['name' => '>20 ops', 'body' => ["operations" => $ops21]],
];

$reqs = [];
foreach ($syncTests as $t) {
  $reqs[] = [
    'method' => 'POST', 'url' => syncUrl(),
    'body' => json_encode($t['body']),
    'headers' => ['Content-type: application/json']
  ];
}
$reqs[] = ['method' => 'GET', 'url' => syncUrl()];

$results = rawRequestsParallel($reqs);

// Batch of 2
$resp = $results[0];
assertTest(
  "sync: batch of 2 → both applied",
  isset($resp["results"][0]) && $resp["results"][0]["status"] === "applied"
  && isset($resp["results"][1]) && $resp["results"][1]["status"] === "applied",
  "got " . json_encode($resp)
);

// Wrong hash
$resp = $results[1];
assertTest(
  "sync: wrong hash → failed",
  isset($resp["results"][0]) && $resp["results"][0]["status"] === "failed",
  "got " . json_encode($resp)
);
assertTest(
  "sync: wrong hash → other op still applied",
  isset($resp["results"][1]) && $resp["results"][1]["status"] === "applied",
  "got " . json_encode($resp)
);

// Unknown type
$resp = $results[2];
assertTest(
  "sync: unknown type → failed with UnknownOperationType",
  isset($resp["results"][0]) && $resp["results"][0]["status"] === "failed"
  && isset($resp["results"][0]["error"]) && $resp["results"][0]["error"] === "UnknownOperationType",
  "got " . json_encode($resp)
);

// Missing op_id
$resp = $results[3];
assertTest(
  "sync: missing op_id → failed",
  isset($resp["results"][0]) && $resp["results"][0]["status"] === "failed",
  "got " . json_encode($resp)
);

// Invalid game_id
$resp = $results[4];
assertTest(
  "sync: invalid game_id → failed",
  isset($resp["results"][0]) && $resp["results"][0]["status"] === "failed",
  "got " . json_encode($resp)
);

// Empty body
$resp = $results[5];
assertTest(
  "sync: empty body → 400",
  isset($resp["status"]) && $resp["status"] === 400,
  "got " . json_encode($resp)
);

// >20 ops
$resp = $results[6];
assertTest(
  "sync: >20 ops → 400",
  isset($resp["status"]) && $resp["status"] === 400,
  "got " . json_encode($resp)
);

// GET not allowed
$resp = $results[7];
assertTest(
  "sync: GET not allowed → 405",
  isset($resp["status"]) && $resp["status"] === 405,
  "got " . json_encode($resp)
);

clearScores();
clearRateLimit('sync_batch');

// =========================================================================
// RATE LIMIT TESTS
// =========================================================================
echo "<section>\n<h2>Rate Limit</h2><ul>\n";

clearRateLimit('add_score');

// Send 10 independent requests in parallel: the per-IP limit is a count in the
// sliding window, so all 10 are accepted even when they arrive concurrently.
// Distinct players avoid racing on the same score row.
clearScores();
$limitRequests = [];
for ($i = 0; $i < 10; $i++) {
  $limitPlayer = base64_encode("rl_" . $i);
  $limitRequests[$i] = [
    'method' => 'POST',
    'url' => addUrl(),
    'body' => http_build_query([
      "game" => $gameId,
      "score" => 100 + $i,
      "player" => $limitPlayer,
      "hash" => computeAddHash(["player" => $limitPlayer, "score" => 100 + $i], $testLbId),
      "leaderboard_id" => $testLbId,
    ]),
    'headers' => ['Content-type: application/x-www-form-urlencoded'],
  ];
}
$limitResults = rawRequestsParallel($limitRequests);
$limitOk = true;
foreach ($limitResults as $limitResp) {
  if (!isset($limitResp["status"]) || $limitResp["status"] !== 200) { $limitOk = false; break; }
}

assertTest("rate limit: 10 requests within limit → all 200", $limitOk);

// 11th request should be rate limited
clearScores();
$hash = computeAddHash(["score" => 999], $testLbId);
$resp = rawRequest("POST", addUrl(), [
  "game" => $gameId, "score" => 999, "player" => $player,
  "hash" => $hash, "leaderboard_id" => $testLbId
]);
assertTest(
  "rate limit: 11th request returns 429",
  isset($resp["status"]) && $resp["status"] === 429,
  "got " . json_encode($resp)
);

assertTest(
  "rate limit: error code is RateLimitExceeded",
  isset($resp["code"]) && $resp["code"] === "RateLimitExceeded",
  "got " . json_encode($resp)
);

clearRateLimit('add_score');
clearScores();

// =========================================================================
// INSERT SCORE MODAL - direct insert_score() unit tests
// =========================================================================
echo "</ul></section>\n<section>\n<h2>INSERT SCORE MODAL &mdash; insert_score() Direct Tests</h2>\n<ul>\n";

// Batch all direct writes in one transaction: these tests only check
// insert_score() return values and read back their own uncommitted changes.
$db->begin_transaction();

function modalFetchScore($scoreId) {
  global $dbTableScores;
  $result = exec_query("SELECT score, data FROM $dbTableScores WHERE score_id = ?", ["i", (int)$scoreId]);
  return $result->num_rows ? $result->fetch_assoc() : null;
}

function modalScoreParams($overrides = []) {
  global $gameId, $testLbId, $userId;
  return array_merge([
    "insertMode"   => "higher",
    "playerName"   => "ModalTestPlayer",
    "gameId"       => $gameId,
    "score"        => 100,
    "ip"           => null,
    "country"      => null,
    "sign"         => null,
    "leaderboardId"=> $testLbId,
    "tags"         => null,
    "data"         => null,
    "minScore"     => null,
    "maxScore"     => null,
    "env"          => "production",
    "userId"       => null,
  ], $overrides);
}

// 1. Insert new score → scoreAction = "inserted"
clearScores();
$res = insert_score(modalScoreParams());
assertTest(
  "modal: new score → scoreAction = inserted",
  isset($res["scoreAction"]) && $res["scoreAction"] === "inserted",
  "got " . json_encode($res)
);

// 2. Return value contains scoreId, score, position
assertTest(
  "modal: return value has scoreId, score, position",
  isset($res["scoreId"]) && isset($res["score"]) && isset($res["position"]),
  "got " . json_encode($res)
);

// 3. insertMode=higher: same player, lower score → "nothing"
clearScores();
insert_score(modalScoreParams(["score" => 200]));
$res = insert_score(modalScoreParams(["score" => 100, "insertMode" => "higher"]));
assertTest(
  "modal: insertMode=higher + lower score → nothing",
  isset($res["scoreAction"]) && $res["scoreAction"] === "nothing",
  "got " . json_encode($res)
);

// 4. insertMode=higher: same player, higher score → "updated"
clearScores();
insert_score(modalScoreParams(["score" => 100]));
$res = insert_score(modalScoreParams(["score" => 200, "insertMode" => "higher"]));
assertTest(
  "modal: insertMode=higher + higher score → updated",
  isset($res["scoreAction"]) && $res["scoreAction"] === "updated",
  "got " . json_encode($res)
);

// 5. insertMode=lower: same player, higher score → "nothing"
clearScores();
insert_score(modalScoreParams(["score" => 100]));
$res = insert_score(modalScoreParams(["score" => 200, "insertMode" => "lower"]));
assertTest(
  "modal: insertMode=lower + higher score → nothing",
  isset($res["scoreAction"]) && $res["scoreAction"] === "nothing",
  "got " . json_encode($res)
);

// 6. insertMode=lower: same player, lower score → "updated"
clearScores();
insert_score(modalScoreParams(["score" => 200]));
$res = insert_score(modalScoreParams(["score" => 50, "insertMode" => "lower"]));
assertTest(
  "modal: insertMode=lower + lower score → updated",
  isset($res["scoreAction"]) && $res["scoreAction"] === "updated",
  "got " . json_encode($res)
);

// 7. Two different players → both "inserted"
clearScores();
$res1 = insert_score(modalScoreParams(["playerName" => "ModalPlayer1", "score" => 100]));
$res2 = insert_score(modalScoreParams(["playerName" => "ModalPlayer2", "score" => 200]));
assertTest(
  "modal: two different players → both inserted",
  ($res1["scoreAction"] ?? "") === "inserted" && ($res2["scoreAction"] ?? "") === "inserted",
  "p1=" . json_encode($res1) . " p2=" . json_encode($res2)
);

// 8. With tags → inserted
clearScores();
$res = insert_score(modalScoreParams(["tags" => "secondary", "score" => 50]));
assertTest(
  "modal: with tags → inserted",
  ($res["scoreAction"] ?? "") === "inserted",
  "got " . json_encode($res)
);

// 9. With data → inserted
clearScores();
$res = insert_score(modalScoreParams(["data" => '{"level":3}', "score" => 75]));
assertTest(
  "modal: with data → inserted",
  ($res["scoreAction"] ?? "") === "inserted",
  "got " . json_encode($res)
);

// 10. With env=test → inserted (test environment)
clearScores();
$res = insert_score(modalScoreParams(["env" => "test", "score" => 99]));
assertTest(
  "modal: with env=test → inserted",
  ($res["scoreAction"] ?? "") === "inserted",
  "got " . json_encode($res)
);

// 11. Score = 0 → inserted
clearScores();
$res = insert_score(modalScoreParams(["score" => 0]));
assertTest(
  "modal: score=0 → inserted",
  ($res["scoreAction"] ?? "") === "inserted",
  "got " . json_encode($res)
);

// 12. Negative score → inserted
clearScores();
$res = insert_score(modalScoreParams(["score" => -999]));
assertTest(
  "modal: negative score → inserted",
  ($res["scoreAction"] ?? "") === "inserted",
  "got " . json_encode($res)
);

// 13. Float score → inserted
clearScores();
$res = insert_score(modalScoreParams(["score" => 99.5]));
assertTest(
  "modal: float score → inserted",
  ($res["scoreAction"] ?? "") === "inserted",
  "got " . json_encode($res)
);

// 14. insertMode=higher equal score → "nothing" (score unchanged)
clearScores();
insert_score(modalScoreParams(["score" => 100]));
$res = insert_score(modalScoreParams(["score" => 100, "insertMode" => "higher"]));
assertTest(
  "modal: insertMode=higher equal score → nothing (score unchanged)",
  ($res["scoreAction"] ?? "") === "nothing",
  "got " . json_encode($res)
);

// 14a. insertMode=higher: equal score still replaces data (score unchanged)
clearScores();
$first = insert_score(modalScoreParams(["score" => 100, "data" => '{"v":1}']));
$res = insert_score(modalScoreParams(["score" => 100, "insertMode" => "higher", "data" => '{"v":2}']));
$row = modalFetchScore($first["scoreId"]);
assertTest(
  "modal: insertMode=higher equal score → nothing but data replaced",
  ($res["scoreAction"] ?? "") === "nothing"
  && (float)($row["score"] ?? 0) === 100.0
  && ($row["data"] ?? null) === '{"v":2}',
  "got " . json_encode($res) . " row=" . json_encode($row)
);

// 14b. insertMode=higher: lower score still replaces data (score unchanged)
clearScores();
$first = insert_score(modalScoreParams(["score" => 200, "data" => '{"v":1}']));
$res = insert_score(modalScoreParams(["score" => 100, "insertMode" => "higher", "data" => '{"v":2}']));
$row = modalFetchScore($first["scoreId"]);
assertTest(
  "modal: insertMode=higher lower score → nothing but data replaced",
  ($res["scoreAction"] ?? "") === "nothing"
  && (float)($row["score"] ?? 0) === 200.0
  && ($row["data"] ?? null) === '{"v":2}',
  "got " . json_encode($res) . " row=" . json_encode($row)
);

// 14c. insertMode=lower: equal score still replaces data (score unchanged)
clearScores();
$first = insert_score(modalScoreParams(["score" => 100, "data" => '{"v":1}']));
$res = insert_score(modalScoreParams(["score" => 100, "insertMode" => "lower", "data" => '{"v":2}']));
$row = modalFetchScore($first["scoreId"]);
assertTest(
  "modal: insertMode=lower equal score → nothing but data replaced",
  ($res["scoreAction"] ?? "") === "nothing"
  && (float)($row["score"] ?? 0) === 100.0
  && ($row["data"] ?? null) === '{"v":2}',
  "got " . json_encode($res) . " row=" . json_encode($row)
);

// 14d. insertMode=lower: higher score still replaces data (score unchanged)
clearScores();
$first = insert_score(modalScoreParams(["score" => 100, "data" => '{"v":1}']));
$res = insert_score(modalScoreParams(["score" => 200, "insertMode" => "lower", "data" => '{"v":2}']));
$row = modalFetchScore($first["scoreId"]);
assertTest(
  "modal: insertMode=lower higher score → nothing but data replaced",
  ($res["scoreAction"] ?? "") === "nothing"
  && (float)($row["score"] ?? 0) === 100.0
  && ($row["data"] ?? null) === '{"v":2}',
  "got " . json_encode($res) . " row=" . json_encode($row)
);

// 15. position is a positive integer
clearScores();
$res = insert_score(modalScoreParams(["score" => 500]));
assertTest(
  "modal: position is a positive integer",
  isset($res["position"]) && is_numeric($res["position"]) && (int)$res["position"] >= 1,
  "got position=" . json_encode($res["position"] ?? null)
);

clearScores();
$db->commit();

// =========================================================================
// LEGACY ENDPOINT TESTS - /api/v1/list.php and /api/v1/add.php
// =========================================================================
echo "</ul></section>\n<section>\n<h2>LEGACY ENDPOINTS &mdash; /api/v1/add.php &amp; /api/v1/list.php</h2>\n<ul>\n";

function legacyAddUrl($params = []) {
  global $config;
  $query = http_build_query($params);
  return $config["host"] . "/api/v1/add.php" . ($query ? "?$query" : "");
}

function legacyListUrl($params = []) {
  global $config;
  $query = http_build_query($params);
  return $config["host"] . "/api/v1/list.php" . ($query ? "?$query" : "");
}

// 1. Legacy add: minimal valid request → 200
clearScores(); clearRateLimit();
$t0 = microtime(true);
$resp = rawRequest("POST", legacyAddUrl(), [
  "game" => $gameId, "score" => $score, "player" => $player,
  "hash" => computeAddHash(),
]);
$lastTestTime = microtime(true) - $t0;
assertTest(
  "legacy add: minimal valid request → 200",
  isset($resp["status"]) && $resp["status"] === 200,
  "got " . json_encode($resp)
);

// 2. Legacy add: score is in response
assertTest(
  "legacy add: response contains scoreAction",
  isset($resp["scoreAction"]),
  "got " . json_encode($resp)
);

// 3-5. Legacy add error paths (non-mutating) in one parallel batch.
clearRateLimit();
$legacyAddErrorResults = rawRequestsParallel([
  'invalid_hash' => [
    'method' => 'POST', 'url' => legacyAddUrl(),
    'body' => http_build_query(["game" => $gameId, "score" => $score, "player" => $player, "hash" => "badhash"]),
    'headers' => ['Content-type: application/x-www-form-urlencoded'],
  ],
  'missing_hash' => [
    'method' => 'POST', 'url' => legacyAddUrl(),
    'body' => http_build_query(["game" => $gameId, "score" => $score, "player" => $player]),
    'headers' => ['Content-type: application/x-www-form-urlencoded'],
  ],
  'get_not_allowed' => ['method' => 'GET', 'url' => legacyAddUrl()],
]);
// 3. Legacy add: invalid hash → 401
$resp = $legacyAddErrorResults['invalid_hash'];
assertTest(
  "legacy add error: invalid hash → 401",
  isset($resp["status"]) && $resp["status"] === 401,
  "got " . json_encode($resp)
);

// 4. Legacy add: missing hash → 400
$resp = $legacyAddErrorResults['missing_hash'];
assertTest(
  "legacy add error: missing hash → 400",
  isset($resp["status"]) && $resp["status"] === 400,
  "got " . json_encode($resp)
);

// 5. Legacy add: GET method not allowed → error
$resp = $legacyAddErrorResults['get_not_allowed'];
assertTest(
  "legacy add error: GET method not allowed",
  !isset($resp["status"]) || $resp["status"] !== 200,
  "got " . json_encode($resp)
);

// 6. Legacy list: minimal valid request → 200
clearRateLimit("get_scores");
$resp = rawRequest("GET", legacyListUrl(["game" => $gameId]));
assertTest(
  "legacy list: minimal valid request → 200",
  isset($resp["status"]) && $resp["status"] === 200,
  "got " . json_encode($resp)
);

// 7. Legacy list: response has scores array
assertTest(
  "legacy list: response contains scores array",
  isset($resp["scores"]) && is_array($resp["scores"]),
  "got " . json_encode($resp)
);

// 8. Legacy list: inserted score is visible
clearScores(); clearRateLimit();
rawRequest("POST", legacyAddUrl(), [
  "game" => $gameId, "score" => 777, "player" => $player,
  "hash" => computeAddHash(["score" => 777]),
]);
clearRateLimit("get_scores");
$resp = rawRequest("GET", legacyListUrl(["game" => $gameId]));
$found = false;
if (isset($resp["scores"]) && is_array($resp["scores"])) {
  foreach ($resp["scores"] as $s) {
    if ((float)($s["score"] ?? 0) === 777.0) { $found = true; break; }
  }
}
assertTest(
  "legacy list: score inserted via legacy add is visible",
  $found,
  "got scores=" . json_encode($resp["scores"] ?? null)
);

// 9-10. Legacy list error paths in one parallel batch.
clearRateLimit("get_scores");
$legacyListErrorResults = rawRequestsParallel([
  'missing_game' => ['method' => 'GET', 'url' => legacyListUrl()],
  'unknown_game' => ['method' => 'GET', 'url' => legacyListUrl(["game" => 99999])],
]);
// 9. Legacy list: missing game → 400
$resp = $legacyListErrorResults['missing_game'];
assertTest(
  "legacy list error: missing game → 400",
  isset($resp["status"]) && $resp["status"] === 400,
  "got " . json_encode($resp)
);

// 10. Legacy list: non-existent game → 404
$resp = $legacyListErrorResults['unknown_game'];
assertTest(
  "legacy list error: non-existent game → 404",
  isset($resp["status"]) && $resp["status"] === 404,
  "got " . json_encode($resp)
);

clearScores();

// =========================================================================
// LEGACY PROXY CHAIN - /proxy.php?path=api/v1/... (simula vecchio server)
// =========================================================================
echo "</ul></section>\n<section>\n<h2>LEGACY PROXY CHAIN &mdash; via proxy.php (old-server simulation)</h2>\n<ul>\n";

function proxyUrl($path, $params = []) {
  global $config;
  $query = http_build_query(array_merge(["path" => $path], $params));
  return $config["host"] . "/proxy.php?" . $query;
}

// 1-3. Proxy list variants in one parallel batch.
clearRateLimit("get_scores");
$proxyListResults = rawRequestsParallel([
  'list' => ['method' => 'GET', 'url' => proxyUrl("api/v1/list.php", ["game" => $gameId])],
  'scores_subpath' => ['method' => 'GET', 'url' => proxyUrl("api/v1/scores/list.php", ["game" => $gameId])],
]);
// 1. Proxy list: game param forwarded → 200
$resp = $proxyListResults['list'];
assertTest(
  "proxy list: game param forwarded correctly → 200",
  isset($resp["status"]) && $resp["status"] === 200,
  "got " . json_encode($resp)
);

// 2. Proxy list: scores array present
assertTest(
  "proxy list: response contains scores array",
  isset($resp["scores"]) && is_array($resp["scores"]),
  "got " . json_encode($resp)
);

// 3. Proxy list via scores/ subpath still works
$resp = $proxyListResults['scores_subpath'];
assertTest(
  "proxy list: scores/ subpath also routed correctly → 200",
  isset($resp["status"]) && $resp["status"] === 200,
  "got " . json_encode($resp)
);

// 4. Proxy add: POST body forwarded → 200
clearScores(); clearRateLimit();
$resp = rawRequest("POST", proxyUrl("api/v1/add.php", ["_method" => "POST"]), [
  "game" => $gameId, "score" => $score, "player" => $player,
  "hash" => computeAddHash(),
]);
assertTest(
  "proxy add: POST body forwarded → 200",
  isset($resp["status"]) && $resp["status"] === 200,
  "got " . json_encode($resp)
);

// 5-7. Proxy list visibility and path validation in one parallel batch.
clearRateLimit("get_scores");
$proxyAfterAddResults = rawRequestsParallel([
  'visible' => ['method' => 'GET', 'url' => proxyUrl("api/v1/list.php", ["game" => $gameId])],
  'outside_api' => ['method' => 'GET', 'url' => proxyUrl("lib/db.php")],
  'missing_path' => ['method' => 'GET', 'url' => $config["host"] . "/proxy.php"],
]);
// 5. Proxy add: score inserted via proxy is visible in list
$resp = $proxyAfterAddResults['visible'];
$found = false;
if (isset($resp["scores"]) && is_array($resp["scores"])) {
  foreach ($resp["scores"] as $s) {
    if ((float)($s["score"] ?? 0) === (float)$score) { $found = true; break; }
  }
}
assertTest(
  "proxy add: inserted score visible via proxy list",
  $found,
  "got scores=" . json_encode($resp["scores"] ?? null)
);

// 6. Proxy: path outside api/ → 404
$resp = $proxyAfterAddResults['outside_api'];
assertTest(
  "proxy: path outside api/ rejected → 404",
  !isset($resp["status"]) || $resp["status"] !== 200,
  "got http response (should be 404)"
);

// 7. Proxy: missing path → 400
$resp = $proxyAfterAddResults['missing_path'];
assertTest(
  "proxy: missing path param → 400/404",
  !isset($resp["status"]) || $resp["status"] !== 200,
  "got " . json_encode($resp)
);

clearScores();

// =========================================================================
// =========================================================================
// API TOKENS, OPENAPI, SWAGGER, LLMS
// =========================================================================
require_once(__DIR__ . "/../models/Team.php");
echo "</ul></section>\n<section>\n<h2>API TOKENS &amp; OPENAPI</h2>\n<ul>\n";

function apiTokenTestHttp($method, $url, $headers = [], $body = null) {
  $ch = curl_init($url);
  $hdrs = array_merge($headers, ['X-Test-Run: 1']);
  if ($body !== null) {
    $hdrs[] = 'Content-Type: application/json';
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
  }
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CUSTOMREQUEST => $method,
    CURLOPT_HTTPHEADER => $hdrs,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_HEADER => true,
  ]);
  $raw = curl_exec($ch);
  $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
  $headerSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
  curl_close($ch);
  $headerText = substr((string)$raw, 0, $headerSize);
  $bodyText = substr((string)$raw, $headerSize);
  $contentType = '';
  if (preg_match('/^content-type:\s*(.+)$/mi', $headerText, $m)) {
    $contentType = trim($m[1]);
  }
  return [
    'status' => $status,
    'headers' => $headerText,
    'content_type' => $contentType,
    'body' => $bodyText,
    'json' => json_decode($bodyText, true),
  ];
}

/**
 * Parallel variant of apiTokenTestHttp returning the same response shape,
 * keyed like the input requests.
 */
function apiTokenTestHttpBatch(array $requests) {
  $mh = curl_multi_init();
  $handles = [];
  foreach ($requests as $key => $req) {
    $method = $req['method'] ?? 'GET';
    $url = $req['url'];
    $headers = $req['headers'] ?? [];
    $body = $req['body'] ?? null;
    $hdrs = array_merge($headers, ['X-Test-Run: 1']);
    $ch = curl_init($url);
    if ($body !== null) {
      $hdrs[] = 'Content-Type: application/json';
      curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }
    curl_setopt_array($ch, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_CUSTOMREQUEST => $method,
      CURLOPT_HTTPHEADER => $hdrs,
      CURLOPT_TIMEOUT => 20,
      CURLOPT_HEADER => true,
    ]);
    curl_multi_add_handle($mh, $ch);
    $handles[$key] = $ch;
  }
  do {
    $status = curl_multi_exec($mh, $running);
    if ($running) {
      curl_multi_select($mh, 1);
    }
  } while ($running && $status === CURLM_OK);

  $results = [];
  foreach ($handles as $key => $ch) {
    $raw = curl_multi_getcontent($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_multi_remove_handle($mh, $ch);
    curl_close($ch);
    $headerText = substr((string)$raw, 0, $headerSize);
    $bodyText = substr((string)$raw, $headerSize);
    $contentType = '';
    if (preg_match('/^content-type:\s*(.+)$/mi', $headerText, $m)) {
      $contentType = trim($m[1]);
    }
    $results[$key] = [
      'status' => $code,
      'headers' => $headerText,
      'content_type' => $contentType,
      'body' => $bodyText,
      'json' => json_decode($bodyText, true),
    ];
  }
  curl_multi_close($mh);
  return $results;
}

function apiTokenTestUrl($path) {
  global $config;
  return rtrim((string)$config['host'], '/') . $path;
}

$atSuffix = bin2hex(random_bytes(4));
$atUserIds = [];
$atGameIds = [];
$atTeamIds = [];
$atUserA = 0;
$atUserB = 0;
try {
  exec_query("INSERT INTO $dbTableUsers (auth_discord_id, username, approved, admin) VALUES (?, ?, 1, 0)", ["ss", "at_a_$atSuffix", "at_a_$atSuffix"]);
  $atUserA = (int)$db->insert_id;
  exec_query("INSERT INTO $dbTableUsers (auth_discord_id, username, approved, admin) VALUES (?, ?, 1, 0)", ["ss", "at_b_$atSuffix", "at_b_$atSuffix"]);
  $atUserB = (int)$db->insert_id;
  $atUserIds = [$atUserA, $atUserB];

  Game::create($atUserA, "AT Game $atSuffix", "at_secret_$atSuffix", null, true);
  $atGameA = (int)$db->insert_id;
  $atGameIds[] = $atGameA;
  Leaderboard::create($atGameA, "AT LB $atSuffix", null, $atUserA, true);
  $atLbA = (int)$db->insert_id;

  // --- Token creation: raw once, hash stored, scopes and expiry validated ---
  $atCreated = api_token_create($atUserA, 'at read token', ['games:read', 'scores:read', 'leaderboards:read', 'analytics:read', 'players:read', 'teams:read'], 90);
  $atReadToken = $atCreated['token'];
  $atReadRow = ApiToken::findByIdForUser((int)$atCreated['record']['id'], $atUserA);
  assertTest('api token: raw format gmi_ + 43 base64url chars', (bool)preg_match('/^gmi_[A-Za-z0-9_-]{43}$/', $atReadToken), $atReadToken === '' ? 'empty' : 'bad format');
  $atHashRow = ApiToken::findByHash(hash('sha256', $atReadToken));
  assertTest('api token: only SHA-256 hash stored', $atHashRow && $atHashRow['token_hash'] === hash('sha256', $atReadToken) && $atHashRow['token_hash'] !== $atReadToken);
  assertTest('api token: raw token not found by raw hash lookup', ApiToken::findByHash($atReadToken) === null);
  assertTest('api token: prefix is first 8 chars', $atReadRow && $atReadRow['token_prefix'] === substr($atReadToken, 0, 8));
  assertTest('api token: scopes stored as JSON array', $atReadRow && ApiToken::decodeScopes($atReadRow['scopes']) === ['games:read', 'scores:read', 'leaderboards:read', 'analytics:read', 'players:read', 'teams:read']);
  $atExpiresTs = $atReadRow ? strtotime((string)$atReadRow['expires_at']) : 0;
  assertTest('api token: expiry capped at 90 days', $atExpiresTs > time() + 89 * 86400 && $atExpiresTs <= time() + 90 * 86400 + 60);
  $atInvalidScope = false;
  try { api_token_validate_scopes(['games:read', 'admin:all']); } catch (InvalidArgumentException $e) { $atInvalidScope = true; }
  assertTest('api token: unknown scope rejected', $atInvalidScope);
  $atInvalidExpiry = false;
  try { api_token_create($atUserA, 'too long', ['games:read'], 91); } catch (InvalidArgumentException $e) { $atInvalidExpiry = true; }
  assertTest('api token: expiry over 90 days rejected', $atInvalidExpiry);

  $atWriteAllScopes = api_token_allowed_scopes();
  $atWriteToken = api_token_create($atUserA, 'at write token', $atWriteAllScopes, 90)['token'];
  $atOtherToken = api_token_create($atUserB, 'at other token', $atWriteAllScopes, 90)['token'];
  $atReadH = ['Authorization: Bearer ' . $atReadToken];
  $atWriteH = ['Authorization: Bearer ' . $atWriteToken];
  $atOtherH = ['Authorization: Bearer ' . $atOtherToken];

  // --- Auth errors ---
  clearRateLimit();
  $atRevoked = api_token_create($atUserA, 'at revoked token', ['games:read'], 30);
  ApiToken::revoke((int)$atRevoked['record']['id'], $atUserA);
  $atExpired = api_token_create($atUserA, 'at expired token', ['games:read'], 30);
  exec_query("UPDATE $dbTableApiTokens SET expires_at = DATE_SUB(NOW(), INTERVAL 1 DAY) WHERE id = ?", ["i", (int)$atExpired['record']['id']]);
  $authResults = apiTokenTestHttpBatch([
    'missing' => ['method' => 'GET', 'url' => apiTokenTestUrl('/api/v1/games')],
    'malformed' => ['method' => 'GET', 'url' => apiTokenTestUrl('/api/v1/games'), 'headers' => ['Authorization: Bearer not-a-token']],
    'basic' => ['method' => 'GET', 'url' => apiTokenTestUrl('/api/v1/games'), 'headers' => ['Authorization: Basic dXNlcjpwYXNz']],
    'unknown' => ['method' => 'GET', 'url' => apiTokenTestUrl('/api/v1/games'), 'headers' => ['Authorization: Bearer ' . api_token_generate_raw()]],
    'revoked' => ['method' => 'GET', 'url' => apiTokenTestUrl('/api/v1/games'), 'headers' => ['Authorization: Bearer ' . $atRevoked['token']]],
    'expired' => ['method' => 'GET', 'url' => apiTokenTestUrl('/api/v1/games'), 'headers' => ['Authorization: Bearer ' . $atExpired['token']]],
  ]);
  $r = $authResults['missing'];
  assertTest('api token auth: missing header → 401 AuthenticationRequired', $r['status'] === 401 && ($r['json']['code'] ?? '') === 'AuthenticationRequired', $r['body']);
  $r = $authResults['malformed'];
  assertTest('api token auth: malformed header → 401 InvalidToken', $r['status'] === 401 && ($r['json']['code'] ?? '') === 'InvalidToken', $r['body']);
  $r = $authResults['basic'];
  assertTest('api token auth: non-bearer scheme → 401 InvalidToken', $r['status'] === 401 && ($r['json']['code'] ?? '') === 'InvalidToken', $r['body']);
  $r = $authResults['unknown'];
  assertTest('api token auth: unknown token → 401 InvalidToken', $r['status'] === 401 && ($r['json']['code'] ?? '') === 'InvalidToken', $r['body']);
  $r = $authResults['revoked'];
  assertTest('api token auth: revoked token → 401 InvalidToken', $r['status'] === 401 && ($r['json']['code'] ?? '') === 'InvalidToken', $r['body']);
  $r = $authResults['expired'];
  assertTest('api token auth: expired token → 401 InvalidToken', $r['status'] === 401 && ($r['json']['code'] ?? '') === 'InvalidToken', $r['body']);

  // --- Read endpoints, scopes, isolation ---
  $readResults = apiTokenTestHttpBatch([
    'games' => ['method' => 'GET', 'url' => apiTokenTestUrl('/api/v1/games'), 'headers' => $atReadH],
    'game' => ['method' => 'GET', 'url' => apiTokenTestUrl('/api/v1/games/' . $atGameA), 'headers' => $atReadH],
    'games_other' => ['method' => 'GET', 'url' => apiTokenTestUrl('/api/v1/games'), 'headers' => $atOtherH],
    'game_other' => ['method' => 'GET', 'url' => apiTokenTestUrl('/api/v1/games/' . $atGameA), 'headers' => $atOtherH],
    'analytics_other' => ['method' => 'GET', 'url' => apiTokenTestUrl('/api/v1/games/' . $atGameA . '/analytics'), 'headers' => $atOtherH],
    'write_scope' => ['method' => 'POST', 'url' => apiTokenTestUrl('/api/v1/games'), 'headers' => $atReadH, 'body' => ['name' => 'Should fail']],
    'leaderboards' => ['method' => 'GET', 'url' => apiTokenTestUrl('/api/v1/games/' . $atGameA . '/leaderboards'), 'headers' => $atReadH],
    'leaderboard_detail' => ['method' => 'GET', 'url' => apiTokenTestUrl('/api/v1/games/' . $atGameA . '/leaderboards/' . $atLbA), 'headers' => $atReadH],
    'analytics' => ['method' => 'GET', 'url' => apiTokenTestUrl('/api/v1/games/' . $atGameA . '/analytics'), 'headers' => $atReadH],
    'scores_no_header' => ['method' => 'GET', 'url' => apiTokenTestUrl('/api/v1/scores?game=' . $atGameA . '&leaderboard_id=' . $atLbA)],
    'scores_owner' => ['method' => 'GET', 'url' => apiTokenTestUrl('/api/v1/scores?game=' . $atGameA . '&leaderboard_id=' . $atLbA), 'headers' => $atReadH],
    'scores_canonical' => ['method' => 'GET', 'url' => apiTokenTestUrl('/api/v1/games/' . $atGameA . '/scores'), 'headers' => $atReadH],
    'scores_non_owner' => ['method' => 'GET', 'url' => apiTokenTestUrl('/api/v1/scores?game=' . $atGameA . '&leaderboard_id=' . $atLbA), 'headers' => $atOtherH],
  ]);

  $r = $readResults['games'];
  $atIds = array_map('intval', array_column($r['json']['games'] ?? [], 'game_id'));
  assertTest('api token: GET /api/v1/games → 200 with own game', $r['status'] === 200 && in_array($atGameA, $atIds, true), $r['body']);
  assertTest('api token: games response never exposes client_secret', strpos($r['body'], 'client_secret') === false && strpos($r['body'], "at_secret_$atSuffix") === false);

  $r = $readResults['game'];
  assertTest('api token: GET /api/v1/games/{game} → 200 without secret', $r['status'] === 200 && ($r['json']['game']['name'] ?? '') === "AT Game $atSuffix" && strpos($r['body'], 'client_secret') === false, $r['body']);

  $r = $readResults['games_other'];
  $atOtherIds = array_map('intval', array_column($r['json']['games'] ?? [], 'game_id'));
  assertTest('api token isolation: other user list excludes game', $r['status'] === 200 && !in_array($atGameA, $atOtherIds, true), $r['body']);
  $r = $readResults['game_other'];
  assertTest('api token isolation: other user game detail → 404', $r['status'] === 404, $r['body']);
  $r = $readResults['analytics_other'];
  assertTest('api token isolation: other user game analytics → 404', $r['status'] === 404, $r['body']);

  $r = $readResults['write_scope'];
  assertTest('api token scope: write scope missing → 403 InsufficientScope', $r['status'] === 403 && ($r['json']['code'] ?? '') === 'InsufficientScope', $r['body']);

  $r = $readResults['leaderboards'];
  assertTest('api token: GET leaderboards → 200', $r['status'] === 200 && count($r['json']['leaderboards'] ?? []) === 1, $r['body']);
  $r = $readResults['leaderboard_detail'];
  assertTest('api token: GET leaderboard detail → 200 private flag', $r['status'] === 200 && ($r['json']['leaderboard']['is_private'] ?? null) === true, $r['body']);
  $r = $readResults['analytics'];
  assertTest('api token: GET analytics → 200', $r['status'] === 200 && isset($r['json']['scores_total'], $r['json']['leaderboards']), $r['body']);

  // --- Scores read: Bearer scores:read bypasses player auth and private leaderboard ---
  $r = $readResults['scores_no_header'];
  assertTest('scores read: no header on player-auth private game keeps 401', $r['status'] === 401 && ($r['json']['code'] ?? '') === 'AuthenticationRequired', $r['body']);
  $r = $readResults['scores_owner'];
  assertTest('scores read: owner Bearer token reads player-auth private leaderboard → 200', $r['status'] === 200 && is_array($r['json']['scores'] ?? null), $r['body']);
  $r = $readResults['scores_canonical'];
  assertTest('scores read: canonical /games/{game}/scores with Bearer → 200', $r['status'] === 200 && is_array($r['json']['scores'] ?? null), $r['body']);
  $r = $readResults['scores_non_owner'];
  assertTest('scores read: non-owner Bearer does not bypass player auth → 401', $r['status'] === 401, $r['body']);

  // --- Write endpoints ---
  clearRateLimit();
  $r = apiTokenTestHttp('POST', apiTokenTestUrl('/api/v1/games/' . $atGameA . '/scores'), $atWriteH, ['player' => 'AT Player', 'score' => 777, 'leaderboard_id' => $atLbA, 'env' => 'test']);
  $atScoreId = (int)($r['json']['score_id'] ?? 0);
  assertTest('api token write: submit score (scores:write) → 200 inserted', $r['status'] === 200 && ($r['json']['scoreAction'] ?? '') === 'inserted' && $atScoreId > 0, $r['body']);
  $r = apiTokenTestHttp('POST', apiTokenTestUrl('/api/v1/scores'), $atWriteH, ['game' => $atGameA, 'player' => 'AT Player', 'score' => 888, 'leaderboard_id' => $atLbA, 'env' => 'test']);
  assertTest('api token write: POST /api/v1/scores management mode → 200 updated', $r['status'] === 200 && ($r['json']['scoreAction'] ?? '') === 'updated', $r['body']);
  $r = apiTokenTestHttp('PATCH', apiTokenTestUrl('/api/v1/games/' . $atGameA . '/scores/' . $atScoreId), $atWriteH, ['score' => 999]);
  assertTest('api token write: PATCH score → 200', $r['status'] === 200 && (float)($r['json']['score']['score'] ?? 0) === 999.0, $r['body']);
  $r = apiTokenTestHttp('DELETE', apiTokenTestUrl('/api/v1/games/' . $atGameA . '/scores/' . $atScoreId), $atWriteH, []);
  assertTest('api token write: DELETE score without confirm → 400', $r['status'] === 400, $r['body']);
  $r = apiTokenTestHttp('DELETE', apiTokenTestUrl('/api/v1/games/' . $atGameA . '/scores/' . $atScoreId), $atWriteH, ['confirm' => 'DELETE']);
  assertTest('api token write: DELETE score with confirm=DELETE → 200', $r['status'] === 200, $r['body']);
  $r = apiTokenTestHttp('DELETE', apiTokenTestUrl('/api/v1/games/' . $atGameA . '/scores/' . $atScoreId), $atWriteH, ['confirm' => 'DELETE']);
  assertTest('api token write: deleted score is gone → 404', $r['status'] === 404, $r['body']);

  $r = apiTokenTestHttp('POST', apiTokenTestUrl('/api/v1/games/' . $atGameA . '/leaderboards'), $atWriteH, ['name' => "AT LB2 $atSuffix", 'description' => 'second', 'is_private' => false]);
  $atLb2 = (int)($r['json']['leaderboard']['leaderboard_id'] ?? 0);
  assertTest('api token write: create leaderboard → 201', $r['status'] === 201 && $atLb2 > 0, $r['body']);
  $atLb2Results = apiTokenTestHttpBatch([
    'patch' => ['method' => 'PATCH', 'url' => apiTokenTestUrl('/api/v1/games/' . $atGameA . '/leaderboards/' . $atLb2), 'headers' => $atWriteH, 'body' => ['name' => "AT LB2E $atSuffix", 'is_private' => true]],
    'delete_wrong' => ['method' => 'DELETE', 'url' => apiTokenTestUrl('/api/v1/games/' . $atGameA . '/leaderboards/' . $atLb2), 'headers' => $atWriteH, 'body' => ['confirm' => 'wrong']],
  ]);
  $r = $atLb2Results['patch'];
  assertTest('api token write: PATCH leaderboard → 200', $r['status'] === 200 && ($r['json']['leaderboard']['name'] ?? '') === "AT LB2E $atSuffix" && ($r['json']['leaderboard']['is_private'] ?? false) === true, $r['body']);
  $r = $atLb2Results['delete_wrong'];
  assertTest('api token write: DELETE leaderboard wrong confirm → 400', $r['status'] === 400, $r['body']);
  $r = apiTokenTestHttp('DELETE', apiTokenTestUrl('/api/v1/games/' . $atGameA . '/leaderboards/' . $atLb2), $atWriteH, ['confirm' => "AT LB2E $atSuffix"]);
  assertTest('api token write: DELETE leaderboard with name confirm → 200', $r['status'] === 200, $r['body']);
  $atOnlyLbResults = apiTokenTestHttpBatch([
    'owner' => ['method' => 'DELETE', 'url' => apiTokenTestUrl('/api/v1/games/' . $atGameA . '/leaderboards/' . $atLbA), 'headers' => $atWriteH, 'body' => ['confirm' => "AT LB $atSuffix"]],
    'other' => ['method' => 'DELETE', 'url' => apiTokenTestUrl('/api/v1/games/' . $atGameA . '/leaderboards/' . $atLbA), 'headers' => $atOtherH, 'body' => ['confirm' => "AT LB $atSuffix"]],
  ]);
  $r = $atOnlyLbResults['owner'];
  assertTest('api token write: deleting only leaderboard → 400', $r['status'] === 400, $r['body']);
  $r = $atOnlyLbResults['other'];
  assertTest('api token isolation: other user delete leaderboard → 404', $r['status'] === 404, $r['body']);

  $r = apiTokenTestHttp('POST', apiTokenTestUrl('/api/v1/games/' . $atGameA . '/bans'), $atWriteH, ['player_name' => "ATBan$atSuffix", 'ip' => '203.0.113.7']);
  $atBanId = (int)($r['json']['ban']['ban_id'] ?? 0);
  assertTest('api token write: create ban (players:write) → 201', $r['status'] === 201 && $atBanId > 0, $r['body']);
  $atGamesOnlyToken = api_token_create($atUserA, 'at games only', ['games:read'], 30)['token'];
  $atBanResults = apiTokenTestHttpBatch([
    'list_write' => ['method' => 'GET', 'url' => apiTokenTestUrl('/api/v1/games/' . $atGameA . '/bans'), 'headers' => $atWriteH],
    'list_read' => ['method' => 'GET', 'url' => apiTokenTestUrl('/api/v1/games/' . $atGameA . '/bans'), 'headers' => $atReadH],
    'list_games_only' => ['method' => 'GET', 'url' => apiTokenTestUrl('/api/v1/games/' . $atGameA . '/bans'), 'headers' => ['Authorization: Bearer ' . $atGamesOnlyToken]],
    'post_read_only' => ['method' => 'POST', 'url' => apiTokenTestUrl('/api/v1/games/' . $atGameA . '/bans'), 'headers' => $atReadH, 'body' => ['player_name' => "ATBanNoWrite$atSuffix"]],
  ]);
  $r = $atBanResults['list_write'];
  assertTest('api token write: list bans → 200', $r['status'] === 200 && count($r['json']['bans'] ?? []) >= 1, $r['body']);
  $r = $atBanResults['list_read'];
  assertTest('api token read: GET bans with players:read → 200', $r['status'] === 200 && count($r['json']['bans'] ?? []) >= 1, $r['body']);
  $r = $atBanResults['list_games_only'];
  assertTest('api token scope: GET bans without players:read → 403 InsufficientScope', $r['status'] === 403 && ($r['json']['code'] ?? '') === 'InsufficientScope', $r['body']);
  $r = $atBanResults['post_read_only'];
  assertTest('api token scope: POST bans with read-only token → 403 InsufficientScope', $r['status'] === 403 && ($r['json']['code'] ?? '') === 'InsufficientScope', $r['body']);
  $r = apiTokenTestHttp('DELETE', apiTokenTestUrl('/api/v1/games/' . $atGameA . '/bans/' . $atBanId), $atWriteH, ['confirm' => 'DELETE']);
  assertTest('api token write: delete ban with confirm=DELETE → 200', $r['status'] === 200, $r['body']);

  $r = apiTokenTestHttp('POST', apiTokenTestUrl('/api/v1/games'), $atWriteH, ['name' => "AT New Game $atSuffix"]);
  $atNewGame = (int)($r['json']['game']['game_id'] ?? 0);
  if ($atNewGame > 0) { $atGameIds[] = $atNewGame; }
  assertTest('api token write: create game → 201 without client_secret', $r['status'] === 201 && $atNewGame > 0 && strpos($r['body'], 'client_secret') === false, $r['body']);
  $r = apiTokenTestHttp('PATCH', apiTokenTestUrl('/api/v1/games/' . $atNewGame), $atWriteH, ['name' => "AT Renamed $atSuffix", 'require_player_auth' => true]);
  assertTest('api token write: PATCH game → 200', $r['status'] === 200 && ($r['json']['game']['name'] ?? '') === "AT Renamed $atSuffix" && ($r['json']['game']['require_player_auth'] ?? false) === true, $r['body']);
  $r = apiTokenTestHttp('DELETE', apiTokenTestUrl('/api/v1/games/' . $atNewGame), $atWriteH, ['confirm' => 'wrong']);
  assertTest('api token write: DELETE game wrong confirm → 400', $r['status'] === 400, $r['body']);
  $r = apiTokenTestHttp('DELETE', apiTokenTestUrl('/api/v1/games/' . $atNewGame), $atWriteH, ['confirm' => "AT Renamed $atSuffix"]);
  assertTest('api token write: DELETE game with name confirm → 200', $r['status'] === 200, $r['body']);
  $r = apiTokenTestHttp('GET', apiTokenTestUrl('/api/v1/games/' . $atNewGame), $atWriteH);
  assertTest('api token write: deleted game → 404', $r['status'] === 404, $r['body']);

  // --- Team access: members read, team admins write ---
  $atTeamId = Team::create($atUserA, "AT Team $atSuffix");
  $atTeamIds[] = $atTeamId;
  exec_query("INSERT INTO $dbTableTeamMembers (team_id, user_id, role, added_by) VALUES (?, ?, 'member', ?)", ["iii", $atTeamId, $atUserB, $atUserA]);
  Game::create($atUserA, "AT Team Game $atSuffix", "at_team_secret_$atSuffix", $atTeamId, false);
  $atTeamGame = (int)$db->insert_id;
  $atGameIds[] = $atTeamGame;
  $atTeamGameResults = apiTokenTestHttpBatch([
    'read' => ['method' => 'GET', 'url' => apiTokenTestUrl('/api/v1/games/' . $atTeamGame), 'headers' => $atOtherH],
    'write_denied' => ['method' => 'PATCH', 'url' => apiTokenTestUrl('/api/v1/games/' . $atTeamGame), 'headers' => $atOtherH, 'body' => ['name' => 'Member should fail']],
  ]);
  $r = $atTeamGameResults['read'];
  assertTest('api token team: member can read team game → 200', $r['status'] === 200, $r['body']);
  $r = $atTeamGameResults['write_denied'];
  assertTest('api token team: member cannot write team game → 404', $r['status'] === 404, $r['body']);
  exec_query("UPDATE $dbTableTeamMembers SET role = 'admin' WHERE team_id = ? AND user_id = ?", ["ii", $atTeamId, $atUserB]);
  $r = apiTokenTestHttp('PATCH', apiTokenTestUrl('/api/v1/games/' . $atTeamGame), $atOtherH, ['name' => "AT Team Game Renamed $atSuffix"]);
  assertTest('api token team: team admin can write team game → 200', $r['status'] === 200 && ($r['json']['game']['name'] ?? '') === "AT Team Game Renamed $atSuffix", $r['body']);

  // --- Team management endpoints ---
  clearRateLimit();
  $atApiTeamName = "AT API Team $atSuffix";
  $atTeamCreateResults = apiTokenTestHttpBatch([
    'no_write' => ['method' => 'POST', 'url' => apiTokenTestUrl('/api/v1/teams'), 'headers' => $atReadH, 'body' => ['name' => 'No write']],
    'create' => ['method' => 'POST', 'url' => apiTokenTestUrl('/api/v1/teams'), 'headers' => $atWriteH, 'body' => ['name' => $atApiTeamName]],
  ]);
  $r = $atTeamCreateResults['no_write'];
  assertTest('api token team api: POST /teams without teams:write → 403 InsufficientScope', $r['status'] === 403 && ($r['json']['code'] ?? '') === 'InsufficientScope', $r['body']);
  $r = $atTeamCreateResults['create'];
  $atApiTeamId = (int)($r['json']['team']['team_id'] ?? 0);
  if ($atApiTeamId > 0) { $atTeamIds[] = $atApiTeamId; }
  assertTest('api token team api: create team → 201 admin with 1 member', $r['status'] === 201 && $atApiTeamId > 0 && ($r['json']['team']['name'] ?? '') === $atApiTeamName && ($r['json']['team']['role'] ?? '') === 'admin' && (int)($r['json']['team']['member_count'] ?? 0) === 1, $r['body']);

  $atTeamReadResults = apiTokenTestHttpBatch([
    'list' => ['method' => 'GET', 'url' => apiTokenTestUrl('/api/v1/teams'), 'headers' => $atReadH],
    'own' => ['method' => 'GET', 'url' => apiTokenTestUrl('/api/v1/teams/' . $atApiTeamId), 'headers' => $atReadH],
    'other' => ['method' => 'GET', 'url' => apiTokenTestUrl('/api/v1/teams/' . $atApiTeamId), 'headers' => $atOtherH],
    'members' => ['method' => 'GET', 'url' => apiTokenTestUrl('/api/v1/teams/' . $atApiTeamId . '/members'), 'headers' => $atReadH],
  ]);
  $r = $atTeamReadResults['list'];
  $atApiTeamIds = array_map('intval', array_column($r['json']['teams'] ?? [], 'team_id'));
  assertTest('api token team api: GET /teams (teams:read) lists own team', $r['status'] === 200 && in_array($atApiTeamId, $atApiTeamIds, true), $r['body']);
  $r = $atTeamReadResults['own'];
  assertTest('api token team api: GET /teams/{team} → 200', $r['status'] === 200 && ($r['json']['team']['name'] ?? '') === $atApiTeamName && ($r['json']['team']['role'] ?? '') === 'admin', $r['body']);
  $r = $atTeamReadResults['other'];
  assertTest('api token team api: non-member GET team → 404', $r['status'] === 404, $r['body']);
  $r = $atTeamReadResults['members'];
  assertTest('api token team api: list members → 200', $r['status'] === 200 && count($r['json']['members'] ?? []) === 1 && (int)($r['json']['members'][0]['user_id'] ?? 0) === $atUserA && strpos($r['body'], 'auth_discord_id') === false, $r['body']);

  $atApiTeamRenamed = "AT API Team Ren $atSuffix";
  $r = apiTokenTestHttp('PATCH', apiTokenTestUrl('/api/v1/teams/' . $atApiTeamId), $atWriteH, ['name' => $atApiTeamRenamed]);
  assertTest('api token team api: PATCH /teams/{team} → 200', $r['status'] === 200 && ($r['json']['team']['name'] ?? '') === $atApiTeamRenamed, $r['body']);

  $r = apiTokenTestHttp('POST', apiTokenTestUrl('/api/v1/teams/' . $atApiTeamId . '/members'), $atWriteH, ['discord_id' => "at_b_$atSuffix", 'role' => 'member']);
  assertTest('api token team api: add member by Discord ID → 201', $r['status'] === 201 && (int)($r['json']['member']['user_id'] ?? 0) === $atUserB && ($r['json']['member']['role'] ?? '') === 'member', $r['body']);

  $atMemberResults = apiTokenTestHttpBatch([
    'duplicate' => ['method' => 'POST', 'url' => apiTokenTestUrl('/api/v1/teams/' . $atApiTeamId . '/members'), 'headers' => $atWriteH, 'body' => ['discord_id' => "at_b_$atSuffix"]],
    'unknown' => ['method' => 'POST', 'url' => apiTokenTestUrl('/api/v1/teams/' . $atApiTeamId . '/members'), 'headers' => $atWriteH, 'body' => ['discord_id' => 'missing_' . $atSuffix]],
    'list_as_member' => ['method' => 'GET', 'url' => apiTokenTestUrl('/api/v1/teams'), 'headers' => $atOtherH],
    'rename_denied' => ['method' => 'PATCH', 'url' => apiTokenTestUrl('/api/v1/teams/' . $atApiTeamId), 'headers' => $atOtherH, 'body' => ['name' => 'Member should fail']],
    'add_member_denied' => ['method' => 'POST', 'url' => apiTokenTestUrl('/api/v1/teams/' . $atApiTeamId . '/members'), 'headers' => $atOtherH, 'body' => ['discord_id' => "at_a_$atSuffix"]],
    'delete_self' => ['method' => 'DELETE', 'url' => apiTokenTestUrl('/api/v1/teams/' . $atApiTeamId . '/members/' . $atUserA), 'headers' => $atWriteH, 'body' => ['confirm' => 'DELETE']],
    'delete_wrong_confirm' => ['method' => 'DELETE', 'url' => apiTokenTestUrl('/api/v1/teams/' . $atApiTeamId . '/members/' . $atUserB), 'headers' => $atWriteH, 'body' => ['confirm' => 'wrong']],
  ]);
  $r = $atMemberResults['duplicate'];
  assertTest('api token team api: duplicate member → 400', $r['status'] === 400, $r['body']);
  $r = $atMemberResults['unknown'];
  assertTest('api token team api: unknown Discord ID → 404', $r['status'] === 404, $r['body']);
  $r = $atMemberResults['list_as_member'];
  $atMemberRole = '';
  foreach (($r['json']['teams'] ?? []) as $atTeamRow) {
    if ((int)($atTeamRow['team_id'] ?? 0) === $atApiTeamId) { $atMemberRole = (string)($atTeamRow['role'] ?? ''); }
  }
  assertTest('api token team api: member lists team with role member', $r['status'] === 200 && $atMemberRole === 'member', $r['body']);
  $r = $atMemberResults['rename_denied'];
  assertTest('api token team api: member cannot rename team → 403 AuthorizationError', $r['status'] === 403 && ($r['json']['code'] ?? '') === 'AuthorizationError', $r['body']);
  $r = $atMemberResults['add_member_denied'];
  assertTest('api token team api: member cannot add members → 403 AuthorizationError', $r['status'] === 403 && ($r['json']['code'] ?? '') === 'AuthorizationError', $r['body']);
  $r = $atMemberResults['delete_self'];
  assertTest('api token team api: cannot remove yourself → 400', $r['status'] === 400, $r['body']);
  $r = $atMemberResults['delete_wrong_confirm'];
  assertTest('api token team api: remove member wrong confirm → 400', $r['status'] === 400, $r['body']);

  $r = apiTokenTestHttp('DELETE', apiTokenTestUrl('/api/v1/teams/' . $atApiTeamId . '/members/' . $atUserB), $atWriteH, ['confirm' => 'DELETE']);
  assertTest('api token team api: remove member with confirm=DELETE → 200', $r['status'] === 200 && ($r['json']['message'] ?? '') === 'Team member removed', $r['body']);

  $atTeamRemovedResults = apiTokenTestHttpBatch([
    'removed_access' => ['method' => 'GET', 'url' => apiTokenTestUrl('/api/v1/teams/' . $atApiTeamId), 'headers' => $atOtherH],
    'delete_wrong' => ['method' => 'DELETE', 'url' => apiTokenTestUrl('/api/v1/teams/' . $atApiTeamId), 'headers' => $atWriteH, 'body' => ['confirm' => 'wrong']],
  ]);
  $r = $atTeamRemovedResults['removed_access'];
  assertTest('api token team api: removed member loses access → 404', $r['status'] === 404, $r['body']);
  $r = $atTeamRemovedResults['delete_wrong'];
  assertTest('api token team api: delete team wrong confirm → 400', $r['status'] === 400, $r['body']);

  $r = apiTokenTestHttp('DELETE', apiTokenTestUrl('/api/v1/teams/' . $atApiTeamId), $atWriteH, ['confirm' => $atApiTeamRenamed]);
  assertTest('api token team api: delete team with name confirm → 200', $r['status'] === 200, $r['body']);
  $r = apiTokenTestHttp('GET', apiTokenTestUrl('/api/v1/teams/' . $atApiTeamId), $atReadH);
  assertTest('api token team api: deleted team → 404', $r['status'] === 404, $r['body']);

  // --- Renewal ---
  $r = apiTokenTestHttp('POST', apiTokenTestUrl('/api/v1/tokens/renew'), $atReadH, ['expires_in_days' => 90]);
  $atRenewedToken = (string)($r['json']['token'] ?? '');
  assertTest('api token renew: returns new gmi_ token once', $r['status'] === 200 && preg_match('/^gmi_[A-Za-z0-9_-]{43}$/', $atRenewedToken) === 1 && $atRenewedToken !== $atReadToken, $r['body']);
  assertTest('api token renew: response never includes token_hash', strpos($r['body'], 'token_hash') === false);
  $atRenewResults = apiTokenTestHttpBatch([
    'too_long' => ['method' => 'POST', 'url' => apiTokenTestUrl('/api/v1/tokens/renew'), 'headers' => $atReadH, 'body' => ['expires_in_days' => 91]],
    'old_still_valid' => ['method' => 'GET', 'url' => apiTokenTestUrl('/api/v1/games'), 'headers' => $atReadH],
  ]);
  $r = $atRenewResults['too_long'];
  assertTest('api token renew: more than 90 days → 400', $r['status'] === 400, $r['body']);
  $r = $atRenewResults['old_still_valid'];
  assertTest('api token renew: old token stays valid by default', $r['status'] === 200, $r['body']);
  apiTokenTestHttp('POST', apiTokenTestUrl('/api/v1/tokens/renew'), ['Authorization: Bearer ' . $atRenewedToken], ['revoke_previous' => true]);
  $r = apiTokenTestHttp('GET', apiTokenTestUrl('/api/v1/games'), ['Authorization: Bearer ' . $atRenewedToken]);
  assertTest('api token renew: revoke_previous revokes the used token → 401', $r['status'] === 401, $r['body']);

  // --- last_used_at throttle ---
  $atWriteId = (int)(ApiToken::findByHash(api_token_hash($atWriteToken))['id'] ?? 0);
  assertTest('api token: last_used_at set after requests', !empty(ApiToken::findByIdForUser($atWriteId, $atUserA)['last_used_at']));
  exec_query("UPDATE $dbTableApiTokens SET last_used_at = DATE_SUB(NOW(), INTERVAL 5 MINUTE) WHERE id = ?", ["i", $atWriteId]);
  $atBefore = ApiToken::findByIdForUser($atWriteId, $atUserA)['last_used_at'];
  apiTokenTestHttp('GET', apiTokenTestUrl('/api/v1/games'), $atWriteH);
  $atAfter = ApiToken::findByIdForUser($atWriteId, $atUserA)['last_used_at'];
  assertTest('api token: last_used_at updates after the 60s window', $atAfter !== $atBefore, "$atBefore -> $atAfter");
  apiTokenTestHttp('GET', apiTokenTestUrl('/api/v1/games'), $atWriteH);
  $atAfter2 = ApiToken::findByIdForUser($atWriteId, $atUserA)['last_used_at'];
  assertTest('api token: last_used_at throttled within 60s', $atAfter2 === $atAfter, "$atAfter -> $atAfter2");

  // --- Audit log ---
  $atAuditRes = exec_query("SELECT COUNT(*) AS c FROM $dbTableApiAuditLog WHERE user_id = ?", ["i", $atUserA]);
  assertTest('api token: write actions recorded in audit log', (int)($atAuditRes->fetch_assoc()['c'] ?? 0) >= 5);

  // --- Cascade on account deletion ---
  exec_query("INSERT INTO $dbTableUsers (auth_discord_id, username, approved, admin) VALUES (?, ?, 1, 0)", ["ss", "at_c_$atSuffix", "at_c_$atSuffix"]);
  $atUserC = (int)$db->insert_id;
  $atUserIds[] = $atUserC;
  api_token_create($atUserC, 'at cascade token', ['games:read'], 30);
  User::deleteAccount($atUserC);
  $atCascade = exec_query("SELECT COUNT(*) AS c FROM $dbTableApiTokens WHERE user_id = ?", ["i", $atUserC]);
  assertTest('api token: tokens deleted by account cascade', (int)($atCascade->fetch_assoc()['c'] ?? 1) === 0);
  $atUserIds = array_values(array_filter($atUserIds, static fn($id) => (int)$id !== $atUserC));

  // --- OpenAPI, Swagger UI, llms.txt, Markdown (all read-only, one parallel batch) ---
  $atLocalePages = [
    'quickstart' => [
      'path' => '/docs/api/agent-quickstart',
      'headings' => ['it' => 'Il contratto canonico', 'es' => 'El contrato canónico', 'fr' => 'Le contrat canonique', 'de' => 'Der kanonische Vertrag'],
    ],
    'authentication' => [
      'path' => '/docs/api/authentication',
      'headings' => ['it' => 'Classifiche private', 'es' => 'Clasificaciones privadas', 'fr' => 'Classements privés', 'de' => 'Private Bestenlisten'],
    ],
    'tokens' => [
      'path' => '/docs/api/tokens',
      'headings' => ['it' => 'Gli scope di scrittura sono potenti', 'es' => 'Los alcances de escritura son potentes', 'fr' => 'sont puissantes', 'de' => 'Schreib-Scopes sind mächtig'],
    ],
  ];
  $atDocsReqs = [
    'openapi' => ['method' => 'GET', 'url' => apiTokenTestUrl('/openapi.json')],
    'docs_api' => ['method' => 'GET', 'url' => apiTokenTestUrl('/docs/api')],
    'swagger_js' => ['method' => 'GET', 'url' => apiTokenTestUrl('/assets/vendor/swagger-ui/swagger-ui-bundle.js')],
    'llms' => ['method' => 'GET', 'url' => apiTokenTestUrl('/llms.txt')],
    'llms_full' => ['method' => 'GET', 'url' => apiTokenTestUrl('/llms-full.txt')],
    'md_quickstart' => ['method' => 'GET', 'url' => apiTokenTestUrl('/docs/api/agent-quickstart.md')],
    'md_authentication' => ['method' => 'GET', 'url' => apiTokenTestUrl('/docs/api/authentication.md')],
    'md_tokens' => ['method' => 'GET', 'url' => apiTokenTestUrl('/docs/api/tokens.md')],
    'md_errors' => ['method' => 'GET', 'url' => apiTokenTestUrl('/docs/api/errors.md')],
    'page_quickstart' => ['method' => 'GET', 'url' => apiTokenTestUrl('/docs/api/agent-quickstart')],
    'page_authentication' => ['method' => 'GET', 'url' => apiTokenTestUrl('/docs/api/authentication')],
    'page_tokens' => ['method' => 'GET', 'url' => apiTokenTestUrl('/docs/api/tokens')],
    'page_unknown' => ['method' => 'GET', 'url' => apiTokenTestUrl('/docs/api/not-a-guide')],
    'documentation' => ['method' => 'GET', 'url' => apiTokenTestUrl('/documentation')],
    'robots' => ['method' => 'GET', 'url' => apiTokenTestUrl('/robots.txt')],
    'options_games' => ['method' => 'OPTIONS', 'url' => apiTokenTestUrl('/api/v1/games')],
  ];
  foreach ($atLocalePages as $pageKey => $pageDef) {
    foreach (array_keys($pageDef['headings']) as $atLocale) {
      $atDocsReqs['loc_' . $pageKey . '_' . $atLocale] = [
        'method' => 'GET',
        'url' => apiTokenTestUrl($pageDef['path']),
        'headers' => ['Cookie: lang=' . $atLocale],
      ];
    }
  }
  $atDocsResults = apiTokenTestHttpBatch($atDocsReqs);

  $r = $atDocsResults['openapi'];
  $atSpec = $r['json'];
  assertTest('openapi.json: 200 application/json', $r['status'] === 200 && stripos($r['content_type'], 'application/json') !== false, $r['content_type']);
  assertTest('openapi.json: OpenAPI 3.1.0 + host server', is_array($atSpec) && ($atSpec['openapi'] ?? '') === '3.1.0' && ($atSpec['servers'][0]['url'] ?? '') === rtrim((string)$config['host'], '/'));
  $atRequiredPaths = ['/api/v1/scores', '/api/v1/games/{game}/scores', '/api/v1/sync', '/api/v1/players/logout', '/api/v1/auth/discord/callback', '/player-auth/sessions', '/player-auth/sessions/{token}', '/player-auth/tokens/{token}', '/player-auth/discord/login', '/player-auth/discord/callback', '/api/v1/games', '/api/v1/games/{game}', '/api/v1/games/{game}/leaderboards', '/api/v1/games/{game}/analytics', '/api/v1/games/{game}/bans', '/api/v1/teams', '/api/v1/teams/{team}', '/api/v1/teams/{team}/members', '/api/v1/teams/{team}/members/{user}', '/api/v1/tokens/renew'];
  $atMissingPaths = array_values(array_filter($atRequiredPaths, static fn($p) => !isset($atSpec['paths'][$p])));
  assertTest('openapi.json: required public and management paths present', empty($atMissingPaths), implode(', ', $atMissingPaths));
  $atSchemasOk = true;
  foreach (['Error', 'Score', 'ScoreList', 'SyncRequest', 'SyncResponse', 'PlayerSessionStart', 'ApiToken', 'Team', 'TeamMember'] as $atSchemaName) {
    if (!isset($atSpec['components']['schemas'][$atSchemaName])) { $atSchemasOk = false; }
  }
  assertTest('openapi.json: bans list documents players:read', ($atSpec['paths']['/api/v1/games/{game}/bans']['get']['summary'] ?? '') === 'List player bans for a game (players:read)');
  assertTest('openapi.json: common schemas and security schemes declared', $atSchemasOk && isset($atSpec['components']['securitySchemes']['bearerAuth'], $atSpec['components']['securitySchemes']['gameHash'], $atSpec['components']['securitySchemes']['playerToken']));
  require_once(__DIR__ . '/OpenApiSpec.php');
  $atRoutes = require __DIR__ . '/../routes/api.php';
  $atErrors = OpenApiSpec::validate(OpenApiSpec::build((string)$config['host']), $atRoutes, (string)$config['host']);
  assertTest('openapi: validation passes (refs, operationIds, route coverage)', empty($atErrors), implode('; ', array_slice($atErrors, 0, 5)));

  $r = $atDocsResults['docs_api'];
  assertTest('swagger UI: /docs/api → 200 HTML self-hosted assets', $r['status'] === 200 && stripos($r['content_type'], 'text/html') !== false && strpos($r['body'], '/assets/vendor/swagger-ui/swagger-ui-bundle.js') !== false && strpos($r['body'], '/openapi.json') !== false, $r['content_type']);
  $r = $atDocsResults['swagger_js'];
  assertTest('swagger UI: self-hosted bundle served', $r['status'] === 200 && strlen($r['body']) > 100000, 'status=' . $r['status']);
  $r = $atDocsResults['docs_api'];
  assertTest('swagger UI: no CDN dependency in page', stripos($r['body'], 'cdn.jsdelivr') === false && stripos($r['body'], 'unpkg.com') === false);

  $r = $atDocsResults['llms'];
  $atLlms = $r['body'];
  assertTest('llms.txt: 200 markdown/text', $r['status'] === 200 && (stripos($r['content_type'], 'text/markdown') !== false || stripos($r['content_type'], 'text/plain') !== false), $r['content_type']);
  $atLlmsOk = true;
  foreach (['/openapi.json', '/docs/api', '/llms-full.txt', '/docs/api/agent-quickstart.md', '/docs/api/authentication.md', '/docs/api/tokens.md', '/sdk/PROTOCOL.md'] as $atLink) {
    if (strpos($atLlms, $atLink) === false) { $atLlmsOk = false; }
  }
  assertTest('llms.txt: links to spec, Swagger, full docs, markdown and SDK protocol', $atLlmsOk);
  assertTest('llms.txt: lists players:read and teams scopes', strpos($atLlms, 'players:read') !== false && strpos($atLlms, 'teams:read') !== false && strpos($atLlms, 'teams:write') !== false);

  $r = $atDocsResults['llms_full'];
  assertTest('llms-full.txt: 200 extended concatenated corpus', $r['status'] === 200 && strlen($r['body']) > strlen($atLlms) && strpos($r['body'], '# Authentication') !== false && strpos($r['body'], '# Account API tokens') !== false, 'len=' . strlen($r['body']));

  $r = $atDocsResults['md_quickstart'];
  assertTest('docs markdown: agent-quickstart.md → 200 markdown', $r['status'] === 200 && stripos($r['content_type'], 'text/markdown') !== false && strpos($r['body'], 'curl') !== false && strpos($r['body'], 'Python') !== false && strpos($r['body'], 'JavaScript') !== false, $r['content_type']);
  $r = $atDocsResults['md_authentication'];
  assertTest('docs markdown: authentication.md → 200 markdown', $r['status'] === 200 && stripos($r['content_type'], 'text/markdown') !== false && strpos($r['body'], 'SHA-1') !== false && strpos($r['body'], 'Bearer') !== false, $r['content_type']);
  $r = $atDocsResults['md_tokens'];
  assertTest('docs markdown: tokens.md → 200 markdown with scopes', $r['status'] === 200 && stripos($r['content_type'], 'text/markdown') !== false && strpos($r['body'], 'games:read') !== false && strpos($r['body'], 'games:write') !== false && strpos($r['body'], 'players:read') !== false && strpos($r['body'], 'teams:read') !== false, $r['content_type']);
  $r = $atDocsResults['md_errors'];
  assertTest('docs markdown: errors.md → 200 markdown', $r['status'] === 200 && stripos($r['content_type'], 'text/markdown') !== false && strpos($r['body'], 'InsufficientScope') !== false, $r['content_type']);

  $r = $atDocsResults['page_quickstart'];
  assertTest('docs page: /docs/api/agent-quickstart → 200 HTML site layout with code blocks', $r['status'] === 200 && stripos($r['content_type'], 'text/html') !== false && strpos($r['body'], 'api-guide-layout') !== false && strpos($r['body'], 'api-guide-code__pre') !== false && strpos($r['body'], '```') === false && strpos($r['body'], 'Authorization: Bearer') !== false && strpos($r['body'], 'href="/docs/api/authentication"') !== false, $r['content_type']);
  $r = $atDocsResults['page_authentication'];
  assertTest('docs page: /docs/api/authentication → 200 HTML with credential table', $r['status'] === 200 && stripos($r['content_type'], 'text/html') !== false && strpos($r['body'], '<table>') !== false && strpos($r['body'], 'gameHash') !== false && strpos($r['body'], 'Bearer') !== false && strpos($r['body'], '```') === false, $r['content_type']);
  $r = $atDocsResults['page_tokens'];
  assertTest('docs page: /docs/api/tokens → 200 HTML with scopes table', $r['status'] === 200 && stripos($r['content_type'], 'text/html') !== false && strpos($r['body'], '<table>') !== false && strpos($r['body'], 'games:read') !== false && strpos($r['body'], 'games:write') !== false && strpos($r['body'], '```') === false, $r['content_type']);
  $r = $atDocsResults['page_unknown'];
  assertTest('docs page: unknown guide → 404', $r['status'] === 404, 'status=' . $r['status']);
  $atLocaleOk = true;
  $atLocaleDetail = '';
  foreach ($atLocalePages as $pageKey => $pageDef) {
    foreach ($pageDef['headings'] as $atLocale => $atHeading) {
      $r = $atDocsResults['loc_' . $pageKey . '_' . $atLocale];
      if ($r['status'] !== 200 || strpos($r['body'], $atHeading) === false) { $atLocaleOk = false; $atLocaleDetail = $atLocale . ' status=' . $r['status']; }
    }
  }
  assertTest('docs page: guides available in it, es, fr and de', $atLocaleOk, $atLocaleDetail);
  $r = $atDocsResults['documentation'];
  assertTest('documentation page: links to human-readable API guides', $r['status'] === 200 && strpos($r['body'], 'href="/docs/api/agent-quickstart"') !== false && strpos($r['body'], 'href="/docs/api/authentication"') !== false && strpos($r['body'], 'href="/docs/api/tokens"') !== false, 'status=' . $r['status']);

  $r = $atDocsResults['robots'];
  assertTest('robots.txt: allows /openapi.json, /docs/, /llms.txt and keeps /api/ disallowed', $r['status'] === 200 && strpos($r['body'], 'Allow: /openapi.json') !== false && strpos($r['body'], 'Allow: /docs/') !== false && strpos($r['body'], 'Allow: /llms.txt') !== false && strpos($r['body'], 'Disallow: /api/') !== false, $r['body']);

  $r = $atDocsResults['options_games'];
  assertTest('CORS: OPTIONS allows Authorization header', $r['status'] === 204 && stripos($r['headers'], 'Access-Control-Allow-Headers:') !== false && stripos($r['headers'], 'Authorization') !== false, $r['status'] . ' ' . $r['headers']);
} finally {
  foreach ($atGameIds as $atGid) {
    if ((int)$atGid <= 0) continue;
    exec_query("DELETE FROM $dbTableScores WHERE game_id = ?", ["i", (int)$atGid]);
    exec_query("DELETE FROM $dbTableBans WHERE game_id = ?", ["i", (int)$atGid]);
    exec_query("DELETE FROM $dbTableLeaderboards WHERE game_id = ?", ["i", (int)$atGid]);
    exec_query("DELETE FROM $dbTableSyncOperations WHERE game_id = ?", ["i", (int)$atGid]);
    exec_query("DELETE FROM $dbTablePlayers WHERE game_id = ?", ["i", (int)$atGid]);
    exec_query("DELETE FROM $dbTableGames WHERE game_id = ?", ["i", (int)$atGid]);
  }
  foreach ($atTeamIds as $atTid) {
    exec_query("DELETE FROM $dbTableTeamMembers WHERE team_id = ?", ["i", (int)$atTid]);
    exec_query("DELETE FROM $dbTableTeams WHERE team_id = ?", ["i", (int)$atTid]);
  }
  if (!empty($atUserIds)) {
    $atPlaceholders = implode(',', array_fill(0, count($atUserIds), '?'));
    $atTypes = 'i' . str_repeat('i', count($atUserIds) - 1);
    $atParams = array_merge([$atTypes], array_map('intval', $atUserIds));
    exec_query("DELETE FROM $dbTableApiAuditLog WHERE user_id IN ($atPlaceholders)", $atParams);
    exec_query("DELETE FROM $dbTableApiTokens WHERE user_id IN ($atPlaceholders)", $atParams);
    exec_query("DELETE FROM $dbTableUsers WHERE id IN ($atPlaceholders)", $atParams);
  }
  foreach (['api_token_ip', 'api_token_120_60', 'api_token_30_60', 'api_token_10_60'] as $atEndpoint) {
    $db->query("DELETE FROM api_rate_limits WHERE endpoint = '" . $db->real_escape_string($atEndpoint) . "'");
  }
}

// Cleanup & Summary
// =========================================================================
clearAllScores();
clearLoginSessions();

$elapsed = round(microtime(true) - $testStartTime, 2);
echo "</ul></section>\n";
echo "</div>\n";
echo "<script>window.__testsFinished(" . (int)$passed . ", " . (int)$failed . ", " . json_encode($elapsed) . ");</script>\n";
echo "</body>\n</html>\n";

if ($failed > 0) {
  http_response_code(500);
  exit();
}
