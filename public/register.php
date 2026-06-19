<?php
$pdo = require __DIR__ . '/../config/database.php';
require_once __DIR__ .'/../models/User.php';
require_once __DIR__ . '/../includes/auth.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirm_password'];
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
?>

<!DOCTYPE html>
<html lang="lv">
<head>
    <meta charset="UTF-8">
    <title>Reģistrācija</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php if (!empty($errors)): ?>
        <ul style="color: red;">
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <form method="POST" action="register.php">
        <input type="text" name="name" placeholder="Vārds" required>
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Parole" required>
        <input type="password" name="confirm_password" placeholder="Apstiprini paroli" required>
        <button type="submit">Reģistrēties</button>
    </form>
    <p>Jau ir konts? <a href="login.php">Pieslēgties</a></p>
</body>
</html>
