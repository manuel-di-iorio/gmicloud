<?php
require_once("lib/db.php");
require_once("lib/checkSession.php");
require_once("lib/maintenance.php"); check_maintenance();
require_once("models/Game.php");
require_once("lib/csrf.php");
require_once("models/Leaderboard.php");

if (!isset($_GET['game_id']) || !is_numeric($_GET['game_id'])) {
    header("Location: games.php?error=" . urlencode("ID gioco non valido."));
    exit;
}

$game_id = (int)$_GET['game_id'];
require_once("models/Team.php");
$gameResult = Game::getByIdWithAccess($game_id, $user['id']);
if (!$gameResult || !$gameResult->num_rows) {
    header("Location: games.php?error=" . urlencode("Gioco non trovato."));
    exit;
}
$game = $gameResult->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validate_request();
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $description = isset($_POST['description']) ? trim($_POST['description']) : '';

    if (empty($name)) {
        $error = "Il nome è obbligatorio.";
    } elseif (strlen($name) > 100) {
        $error = "Il nome è troppo lungo (max 100 caratteri).";
    } else {
        $isPrivate = isset($_POST['is_private']) && $_POST['is_private'] === '1';
        Leaderboard::create($game_id, $name, $description ?: null, $user['id'], $isPrivate);
        header("Location: leaderboards.php?game_id=$game_id");
        exit;
    }
}

$view = "add-leaderboard";
$pageName = __('add_lb_page_title', ['game' => htmlspecialchars($game['name'])]);
$breadcrumbs = [
    ['label' => __('breadcrumb_home'), 'href' => 'home.php'],
    ['label' => __('breadcrumb_games'), 'href' => 'games.php'],
    ['label' => $game['name'], 'href' => 'game.php?id=' . $game_id],
    ['label' => __('breadcrumb_leaderboards'), 'href' => 'leaderboards.php?game_id=' . $game_id],
    ['label' => __('add_lb_title')],
];
$backUrl = "leaderboards.php?game_id=$game_id";
require_once("includes/layout.php");
?>