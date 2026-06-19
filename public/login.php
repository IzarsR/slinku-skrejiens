<?php
$pdo = require __DIR__ . '/../config/database.php';
require_once __DIR__ .'/../models/User.php';
require_once __DIR__ . '/../includes/auth.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $user = atrastLietotajuPecEpasta($pdo, $email);

    if ($user && password_verify($password, $user['password_hash'])) {
        pieslegties($user['id']);
        $_SESSION['user_name'] = $user['name'];
        header("Location: home.php");
        exit();
    } else {
        $errors[] = "Nepareizs e-pasts vai parole.";
    }
}
?>

<!DOCTYPE html>
<html lang="lv">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pieslēgties</title>
    <link rel="stylesheet" href="../css/login.css">
</head>
<body>
    
    <h1>Pieslēgties</h1>

    <?php if (!empty($errors)): ?>
        <div class="errors">
            <?php foreach ($errors as $error): ?>
                <p><?php echo htmlspecialchars($error); ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form action="login.php" method="POST">
        <label for="email">E-pasts:</label>
        <input type="email" id="email" name="email" required>

        <label for="password">Parole:</label>
        <input type="password" id="password" name="password" required>

        <button type="submit">Pieslēgties</button>
    </form>

    <p>Ja vēl neesi reģistrējies, <a href="register.php">reģistrējies šeit</a>.</p>
</body>
</html>