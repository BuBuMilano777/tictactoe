<?php
$config = require __DIR__ . '/../config/config.php';
$pdo = require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/auth.php';
require __DIR__ . '/../src/layout.php';

start_app_session($config);

$errors = [];
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($identifier === '' || $password === '') {
        $errors[] = 'Bitte alle Felder ausfüllen.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT id, username, email, password_hash, is_verified FROM users WHERE username = ? OR email = ?');
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $errors[] = 'Ungültige Login-Daten.';
        } elseif ((int)$user['is_verified'] !== 1) {
            $errors[] = 'Bitte bestätige zuerst deine E-Mail-Adresse.';
        } else {
            $_SESSION['user'] = [
                'id' => (int)$user['id'],
                'username' => $user['username'],
                'email' => $user['email'],
                'is_verified' => (int)$user['is_verified'],
            ];
            header('Location: /lobby.php');
            exit;
        }
    }
}

render_header('Login', $config);
?>
<h1>Login</h1>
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
    <div class="form-group">
        <label>Benutzername oder E-Mail</label>
        <input type="text" name="identifier" value="<?php echo htmlspecialchars($_POST['identifier'] ?? ''); ?>" required>
    </div>
    <div class="form-group">
        <label>Passwort</label>
        <input type="password" name="password" required>
    </div>
    <button type="submit">Login</button>
</form>
<p>Noch keinen Account? <a href="/register.php">Jetzt registrieren</a>.</p>
<?php
render_footer();
