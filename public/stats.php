<?php
$config = require __DIR__ . '/../config/config.php';
$pdo = require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/auth.php';
require __DIR__ . '/../src/layout.php';

start_app_session($config);
require_login();

$userId = current_user_id();

$statsStmt = $pdo->prepare('SELECT
    COUNT(*) AS total_games,
    SUM(CASE WHEN winner = ? THEN 1 ELSE 0 END) AS wins,
    SUM(CASE WHEN winner IS NOT NULL AND winner != ? THEN 1 ELSE 0 END) AS losses,
    SUM(CASE WHEN status = "finished" AND winner IS NULL THEN 1 ELSE 0 END) AS draws
    FROM games
    WHERE player_x = ? OR player_o = ?');
$statsStmt->execute([$userId, $userId, $userId, $userId]);
$userStats = $statsStmt->fetch();

$recentStmt = $pdo->prepare('SELECT g.id, g.finished_at, g.status, g.winner,
    CASE WHEN g.player_x = ? THEN uo.username ELSE ux.username END AS opponent
    FROM games g
    LEFT JOIN users ux ON g.player_x = ux.id
    LEFT JOIN users uo ON g.player_o = uo.id
    WHERE g.player_x = ? OR g.player_o = ?
    ORDER BY g.finished_at DESC, g.created_at DESC
    LIMIT 10');
$recentStmt->execute([$userId, $userId, $userId]);
$recentGames = $recentStmt->fetchAll();

$globalStmt = $pdo->query('SELECT u.username,
    SUM(CASE WHEN g.winner = u.id THEN 1 ELSE 0 END) AS wins,
    SUM(CASE WHEN g.winner IS NOT NULL AND g.winner != u.id THEN 1 ELSE 0 END) AS losses,
    SUM(CASE WHEN g.status = "finished" AND g.winner IS NULL THEN 1 ELSE 0 END) AS draws
    FROM users u
    LEFT JOIN games g ON (g.player_x = u.id OR g.player_o = u.id)
    GROUP BY u.id, u.username
    ORDER BY wins DESC, draws DESC');
$globalStats = $globalStmt->fetchAll();

render_header('Statistiken', $config);
?>
<h1>Deine Statistiken</h1>
<table class="table">
    <tr>
        <th>Gesamtspiele</th>
        <td><?php echo (int)($userStats['total_games'] ?? 0); ?></td>
    </tr>
    <tr>
        <th>Siege</th>
        <td><?php echo (int)($userStats['wins'] ?? 0); ?></td>
    </tr>
    <tr>
        <th>Niederlagen</th>
        <td><?php echo (int)($userStats['losses'] ?? 0); ?></td>
    </tr>
    <tr>
        <th>Unentschieden</th>
        <td><?php echo (int)($userStats['draws'] ?? 0); ?></td>
    </tr>
</table>

<h2>Letzte Spiele</h2>
<?php if (!$recentGames): ?>
    <p>Noch keine Spiele gespielt.</p>
<?php else: ?>
    <table class="table">
        <thead>
            <tr>
                <th>Datum</th>
                <th>Gegner</th>
                <th>Ergebnis</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($recentGames as $game): ?>
                <?php
                if ($game['status'] !== 'finished') {
                    $result = 'Laufend';
                } elseif ($game['winner'] === null) {
                    $result = 'Unentschieden';
                } elseif ((int)$game['winner'] === $userId) {
                    $result = 'Sieg';
                } else {
                    $result = 'Niederlage';
                }
                ?>
                <tr>
                    <td><?php echo htmlspecialchars($game['finished_at'] ?? 'Noch nicht beendet'); ?></td>
                    <td><?php echo htmlspecialchars($game['opponent'] ?? 'Wartet'); ?></td>
                    <td><?php echo htmlspecialchars($result); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<h2>Globale Übersicht</h2>
<table class="table">
    <thead>
        <tr>
            <th>User</th>
            <th>Siege</th>
            <th>Niederlagen</th>
            <th>Unentschieden</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($globalStats as $row): ?>
            <tr>
                <td><?php echo htmlspecialchars($row['username']); ?></td>
                <td><?php echo (int)$row['wins']; ?></td>
                <td><?php echo (int)$row['losses']; ?></td>
                <td><?php echo (int)$row['draws']; ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php
render_footer();
