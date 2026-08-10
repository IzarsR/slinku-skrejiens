<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../models/User.php';
?>
<!DOCTYPE html>
<html lang="lv">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($virsraksts ?? 'Slinko Skrējiens') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Space+Grotesk:wght@500;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <a class="nav-logo" href="<?= irPiesledzies() ? 'home.php' : 'index.php' ?>">Slinko Skrējiens</a>
            <nav class="nav-links">
                <?php if (irPiesledzies()): ?>
                    <a href="home.php">Sākums</a>
                    <?php if (isset($pdo) && irLapasAdmins($pdo, $_SESSION['user_id'])): ?>
                        <a href="admin.php">Admina rīki</a>
                    <?php endif; ?>
                    <a class="nav-user" href="profile.php"><?= htmlspecialchars($_SESSION['user_name'] ?? '') ?></a>
                    <a class="nav-exit" href="logout.php">Izlogoties</a>
                <?php else: ?>
                    <a href="login.php">Pieslēgties</a>
                    <a class="nav-cta" href="register.php">Reģistrēties</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <div class="page">
        <div class="card">
