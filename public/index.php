<?php
$config = require __DIR__ . '/../config/config.php';
require __DIR__ . '/../src/auth.php';
require __DIR__ . '/../src/layout.php';

start_app_session($config);

render_header('Tic-Tac-Toe', $config);
?>
<h1>Tic-Tac-Toe</h1>
<p>Willkommen zur 1-gegen-1 Tic-Tac-Toe Web-App.</p>
<?php if (!empty($_SESSION['user'])): ?>
    <p>Du bist eingeloggt. Gehe zur <a href="/lobby.php">Lobby</a>, um ein Spiel zu starten.</p>
<?php else: ?>
    <p>Bitte registriere dich oder logge dich ein, um zu spielen.</p>
<?php endif; ?>
<?php
render_footer();
