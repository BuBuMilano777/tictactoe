<?php
$config = require __DIR__ . '/../config/config.php';
$pdo = require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/auth.php';
require __DIR__ . '/../src/layout.php';

start_app_session($config);
require_login();

$userId = current_user_id();
$gameId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare('SELECT g.*, ux.username AS player_x_name, uo.username AS player_o_name FROM games g LEFT JOIN users ux ON g.player_x = ux.id LEFT JOIN users uo ON g.player_o = uo.id WHERE g.id = ?');
$stmt->execute([$gameId]);
$game = $stmt->fetch();

if (!$game || ((int)$game['player_x'] !== $userId && (int)$game['player_o'] !== $userId)) {
    header('Location: /lobby.php');
    exit;
}

$playerSymbol = ((int)$game['player_x'] === $userId) ? 'X' : 'O';

render_header('Spiel', $config);
?>
<h1>Spiel #<?php echo (int)$game['id']; ?></h1>
<p>Du spielst als <strong><?php echo htmlspecialchars($playerSymbol); ?></strong>.</p>
<p>Spieler X: <?php echo htmlspecialchars($game['player_x_name'] ?? 'Warte auf Gegner'); ?></p>
<p>Spieler O: <?php echo htmlspecialchars($game['player_o_name'] ?? 'Warte auf Gegner'); ?></p>

<div id="status" class="notice">Warte auf Spielstatus...</div>
<div class="board" id="board"></div>

<script>
const gameId = <?php echo (int)$game['id']; ?>;
let currentState = null;

function renderBoard(state) {
    const boardEl = document.getElementById('board');
    boardEl.innerHTML = '';
    state.board.forEach((cell, index) => {
        const div = document.createElement('div');
        div.className = 'cell' + (cell || state.isFinished || !state.isMyTurn ? ' disabled' : '');
        div.textContent = cell || '';
        if (!cell && state.isMyTurn && !state.isFinished) {
            div.addEventListener('click', () => makeMove(index));
        }
        boardEl.appendChild(div);
    });

    const statusEl = document.getElementById('status');
    statusEl.textContent = state.message;
}

async function fetchState() {
    const response = await fetch(`/api/game_state.php?id=${gameId}`);
    if (!response.ok) {
        return;
    }
    const data = await response.json();
    currentState = data;
    renderBoard(data);
}

async function makeMove(position) {
    if (!currentState || !currentState.isMyTurn) {
        return;
    }
    const response = await fetch('/api/make_move.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${gameId}&position=${position}`
    });
    const data = await response.json();
    if (data.error) {
        alert(data.error);
    }
    fetchState();
}

fetchState();
setInterval(fetchState, 1500);
</script>
<?php
render_footer();
