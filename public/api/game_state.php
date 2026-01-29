<?php
header('Content-Type: application/json');

$config = require __DIR__ . '/../../config/config.php';
$pdo = require __DIR__ . '/../../src/db.php';
require __DIR__ . '/../../src/auth.php';
require __DIR__ . '/../../src/game.php';

start_app_session($config);

if (empty($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Nicht eingeloggt.']);
    exit;
}

$userId = current_user_id();
$gameId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare('SELECT id, player_x, player_o, status, winner FROM games WHERE id = ?');
$stmt->execute([$gameId]);
$game = $stmt->fetch();

if (!$game || ((int)$game['player_x'] !== $userId && (int)$game['player_o'] !== $userId)) {
    http_response_code(404);
    echo json_encode(['error' => 'Spiel nicht gefunden.']);
    exit;
}

$movesStmt = $pdo->prepare('SELECT player_id, position, move_number FROM moves WHERE game_id = ? ORDER BY move_number ASC');
$movesStmt->execute([$gameId]);
$moves = $movesStmt->fetchAll();

$boardIds = build_board($moves);
$board = [];
foreach ($boardIds as $cellId) {
    if ($cellId === null) {
        $board[] = null;
    } elseif ($cellId == $game['player_x']) {
        $board[] = 'X';
    } else {
        $board[] = 'O';
    }
}

$nextPlayer = (count($moves) % 2 === 0) ? (int)$game['player_x'] : (int)$game['player_o'];
$isMyTurn = $nextPlayer === $userId && $game['status'] === 'running';

$message = '';
$isFinished = $game['status'] === 'finished';

if ($game['status'] === 'waiting') {
    $message = 'Warte auf einen Gegner.';
} elseif ($game['status'] === 'running') {
    $message = $isMyTurn ? 'Du bist am Zug.' : 'Warte auf den Gegner.';
} else {
    if ($game['winner']) {
        $message = ((int)$game['winner'] === $userId) ? 'Du hast gewonnen!' : 'Du hast verloren.';
    } else {
        $message = 'Unentschieden.';
    }
}

echo json_encode([
    'board' => $board,
    'isMyTurn' => $isMyTurn,
    'isFinished' => $isFinished,
    'message' => $message,
]);
