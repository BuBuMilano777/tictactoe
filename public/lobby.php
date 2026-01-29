<?php
$config = require __DIR__ . '/../config/config.php';
$pdo = require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/auth.php';
require __DIR__ . '/../src/layout.php';

start_app_session($config);
require_login();

if (!is_verified_user()) {
    header('Location: /login.php');
    exit;
}

$notice = '';
$errors = [];
$userId = current_user_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_game'])) {
        $stmt = $pdo->prepare('INSERT INTO games (player_x, status, created_at) VALUES (?, "waiting", NOW())');
        $stmt->execute([$userId]);
        $gameId = (int)$pdo->lastInsertId();
        header('Location: /game.php?id=' . $gameId);
        exit;
    }

    if (isset($_POST['join_game'], $_POST['game_id'])) {
        $gameId = (int)$_POST['game_id'];
        $stmt = $pdo->prepare('SELECT id, player_x, player_o, status FROM games WHERE id = ?');
        $stmt->execute([$gameId]);
        $game = $stmt->fetch();
        if (!$game) {
            $errors[] = 'Spiel nicht gefunden.';
        } elseif ($game['status'] !== 'waiting' || $game['player_o']) {
            $errors[] = 'Das Spiel ist nicht mehr verfügbar.';
        } elseif ((int)$game['player_x'] === $userId) {
            $errors[] = 'Du kannst deinem eigenen Spiel nicht beitreten.';
        } else {
            $update = $pdo->prepare('UPDATE games SET player_o = ?, status = "running" WHERE id = ?');
            $update->execute([$userId, $gameId]);
            header('Location: /game.php?id=' . $gameId);
            exit;
        }
    }
}

$openGames = $pdo->query('SELECT g.id, u.username AS host_name, g.created_at FROM games g JOIN users u ON g.player_x = u.id WHERE g.status = "waiting" ORDER BY g.created_at DESC')->fetchAll();

render_header('Lobby', $config);
?>
<h1>Lobby</h1>
<?php if ($notice): ?>
    <div class="notice"><?php echo htmlspecialchars($notice); ?></div>
<?php endif; ?>
<?php if ($errors): ?>
    <div class="error">
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?php echo htmlspecialchars($error); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
<form method="post">
    <button type="submit" name="create_game">Neues Spiel erstellen</button>
</form>

<h2>Offene Spiele</h2>
<?php if (!$openGames): ?>
    <p>Aktuell keine offenen Spiele. Erstelle selbst eins!</p>
<?php else: ?>
    <table class="table">
        <thead>
            <tr>
                <th>Spiel-ID</th>
                <th>Host</th>
                <th>Erstellt</th>
                <th>Aktion</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($openGames as $game): ?>
                <tr>
                    <td><?php echo (int)$game['id']; ?></td>
                    <td><?php echo htmlspecialchars($game['host_name']); ?></td>
                    <td><?php echo htmlspecialchars($game['created_at']); ?></td>
                    <td>
                        <form method="post" style="margin:0;">
                            <input type="hidden" name="game_id" value="<?php echo (int)$game['id']; ?>">
                            <button type="submit" name="join_game">Beitreten</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<?php
render_footer();
