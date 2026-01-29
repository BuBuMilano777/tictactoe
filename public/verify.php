<?php
$config = require __DIR__ . '/../config/config.php';
$pdo = require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/auth.php';
require __DIR__ . '/../src/layout.php';

start_app_session($config);

$errors = [];
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $code = trim($_POST['code'] ?? '');

    if ($email === '' || $code === '') {
        $errors[] = 'Bitte alle Felder ausfüllen.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Bitte eine gültige E-Mail eingeben.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT id, verification_code_hash, verification_expires, is_verified FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) {
            $errors[] = 'Nutzer nicht gefunden.';
        } elseif ((int)$user['is_verified'] === 1) {
            $errors[] = 'Dieser Account ist bereits bestätigt.';
        } else {
            $expires = $user['verification_expires'] ? new DateTime($user['verification_expires']) : null;
            if (!$expires || $expires < new DateTime('now')) {
                $errors[] = 'Der Code ist abgelaufen. Bitte registriere dich erneut oder fordere einen neuen Code an.';
            } elseif (!password_verify($code, $user['verification_code_hash'])) {
                $errors[] = 'Der Code ist ungültig.';
            } else {
                $update = $pdo->prepare('UPDATE users SET is_verified = 1, verification_code_hash = NULL, verification_expires = NULL WHERE id = ?');
                $update->execute([$user['id']]);
                $notice = 'E-Mail erfolgreich bestätigt! Du kannst dich jetzt einloggen.';
            }
        }
    }
}

render_header('E-Mail bestätigen', $config);
?>
<h1>E-Mail bestätigen</h1>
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
        <label>E-Mail</label>
        <input type="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
    </div>
    <div class="form-group">
        <label>Bestätigungscode (6-stellig)</label>
        <input type="text" name="code" maxlength="6" required>
    </div>
    <button type="submit">Bestätigen</button>
</form>
<?php
render_footer();
