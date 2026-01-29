<?php
$config = require __DIR__ . '/../config/config.php';
$pdo = require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/auth.php';
require __DIR__ . '/../src/layout.php';
require __DIR__ . '/../src/mailer.php';

start_app_session($config);

$errors = [];
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $email === '' || $password === '') {
        $errors[] = 'Bitte alle Felder ausfüllen.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Bitte eine gültige E-Mail eingeben.';
    }

    if (strlen($password) < 6) {
        $errors[] = 'Das Passwort muss mindestens 6 Zeichen haben.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            $errors[] = 'Benutzername oder E-Mail existiert bereits.';
        }
    }

    if (!$errors) {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $codeHash = password_hash($code, PASSWORD_DEFAULT);
        $expiresAt = (new DateTime('now'))
            ->modify('+' . (int)$config['app']['verification_expiry_minutes'] . ' minutes')
            ->format('Y-m-d H:i:s');

        $stmt = $pdo->prepare('INSERT INTO users (username, email, password_hash, is_verified, verification_code_hash, verification_expires, created_at) VALUES (?, ?, ?, 0, ?, ?, NOW())');
        $stmt->execute([$username, $email, $passwordHash, $codeHash, $expiresAt]);

        send_verification_email($config, $email, $username, $code);
        $notice = 'Registrierung erfolgreich! Bitte überprüfe deine E-Mail und gib den 6-stelligen Code ein.';
    }
}

render_header('Registrierung', $config);
?>
<h1>Registrierung</h1>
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
        <label>Benutzername</label>
        <input type="text" name="username" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required>
    </div>
    <div class="form-group">
        <label>E-Mail</label>
        <input type="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
    </div>
    <div class="form-group">
        <label>Passwort</label>
        <input type="password" name="password" required>
    </div>
    <button type="submit">Registrieren</button>
</form>
<p>Schon registriert? <a href="/login.php">Hier einloggen</a>.</p>
<p>Code bereits erhalten? <a href="/verify.php">E-Mail bestätigen</a>.</p>
<?php
render_footer();
