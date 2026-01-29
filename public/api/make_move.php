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
$gameId = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$position = isset($_POST['position']) ? (int)$_POST['position'] : -1;

if ($position < 0 || $position > 8) {
    echo json_encode(['error' => 'Ungültige Position.']);
    exit;
}

$pdo->beginTransaction();

try {
    $stmt = $pdo->prepare('SELECT id, player_x, player_o, status, winner FROM games WHERE id = ? FOR UPDATE');
    $stmt->execute([$gameId]);
    $game = $stmt->fetch();

    if (!$game || ((int)$game['player_x'] !== $userId && (int)$game['player_o'] !== $userId)) {
        $pdo->rollBack();
        echo json_encode(['error' => 'Spiel nicht gefunden.']);
        exit;
    }

    if ($game['status'] !== 'running') {
        $pdo->rollBack();
        echo json_encode(['error' => 'Spiel ist nicht aktiv.']);
        exit;
    }

    $movesStmt = $pdo->prepare('SELECT player_id, position, move_number FROM moves WHERE game_id = ? ORDER BY move_number ASC');
    $movesStmt->execute([$gameId]);
    $moves = $movesStmt->fetchAll();

    foreach ($moves as $move) {
        if ((int)$move['position'] === $position) {
            $pdo->rollBack();
            echo json_encode(['error' => 'Feld ist bereits belegt.']);
            exit;
        }
    }

    $nextPlayer = (count($moves) % 2 === 0) ? (int)$game['player_x'] : (int)$game['player_o'];
    if ($nextPlayer !== $userId) {
        $pdo->rollBack();
        echo json_encode(['error' => 'Du bist nicht am Zug.']);
        exit;
    }

    $moveNumber = count($moves) + 1;
    $insert = $pdo->prepare('INSERT INTO moves (game_id, player_id, position, move_number, created_at) VALUES (?, ?, ?, ?, NOW())');
    $insert->execute([$gameId, $userId, $position, $moveNumber]);

    $moves[] = ['player_id' => $userId, 'position' => $position, 'move_number' => $moveNumber];
    $board = build_board($moves);
    $winner = check_winner($board, (int)$game['player_x'], (int)$game['player_o']);

    if ($winner) {
        $update = $pdo->prepare('UPDATE games SET status = "finished", winner = ?, finished_at = NOW() WHERE id = ?');
        $update->execute([$winner, $gameId]);
    } elseif (board_is_full($board)) {
        $update = $pdo->prepare('UPDATE games SET status = "finished", winner = NULL, finished_at = NOW() WHERE id = ?');
        $update->execute([$gameId]);
    }

    $pdo->commit();
    echo json_encode(['success' => true]);
} catch (Throwable $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['error' => 'Serverfehler.']);
}
