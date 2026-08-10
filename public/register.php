<?php
$pdo = require __DIR__ . '/../config/database.php';
require_once __DIR__ .'/../models/User.php';
require_once __DIR__ . '/../includes/auth.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (!parbauditTokenu()) {
        $errors[] = 'Nederīgs pieprasījums, mēģini vēlreiz';
    }
    if (empty($name)) {
        $errors[] = 'Jānorāda vārds';
    } elseif (mb_strlen($name) > 100) {
        $errors[] = 'Vārds nedrīkst būt garāks par 100 simboliem';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Nederīgs e-pasta formāts';
    } elseif (mb_strlen($email) > 150) {
        $errors[] = 'E-pasts nedrīkst būt garāks par 150 simboliem';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'Paroles nesakrīt';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Parolei jābūt vismaz 6 simbolus garai';
    }
    if (atrastLietotajuPecEpasta($pdo, $email)) {
        $errors[] = 'Šis email jau ir reģistrēts';
    }
    if (empty($errors)) {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $userId = izveidotLietotaju($pdo, $name, $email, $passwordHash);
        pieslegties($userId);
        $_SESSION['user_name'] = $name;
        header('Location: home.php');
        exit;
    }
}
$virsraksts = 'Reģistrācija';
require_once __DIR__ . '/../includes/header.php';
?>

            <h1>Reģistrācija</h1>
            <?php if (!empty($errors)): ?>
                <ul class="error">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <form method="POST" action="register.php">
                <?= tokenaLauks() ?>
                <input type="text" name="name" placeholder="Vārds" value="<?= htmlspecialchars($name ?? '') ?>" maxlength="100" required>
                <input type="email" name="email" placeholder="Email" value="<?= htmlspecialchars($email ?? '') ?>" required>
                <input type="password" name="password" placeholder="Parole" required>
                <input type="password" name="confirm_password" placeholder="Apstiprini paroli" required>
                <button type="submit">Reģistrēties</button>
            </form>
            <p>Jau ir konts? <a href="login.php">Pieslēgties</a></p>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
