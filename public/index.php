<?php
require_once __DIR__ . '/../includes/auth.php';

if (irPiesledzies()) {
    header('Location: home.php');
    exit;
}

?>

<!DOCTYPE html>
<html lang="lv">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sākumlapa</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <h1>Laipni lūdzam!</h1>
    <!-- JĀPIEVIENO BŪS ĪSS APRAKSTS + POGAS!!!! -->
    <p><a href="login.php">Pieslēgties</a> vai <a href="register.php">reģistrēties</a>.</p>
</body>
</html>