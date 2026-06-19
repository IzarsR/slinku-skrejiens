<?php
$pdo = require __DIR__ . '/../config/database.php';
require_once(__DIR__ . '/../includes/auth.php');
require_once(__DIR__ . '/../models/Group.php');

nepieciesamsPieslegties();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $invite_code = $_POST['invite_code'];

    if (empty($name)) {
        $errors[] = "Jānorāda grupas nosaukums.";
    }
    if (empty($invite_code)) {
        $errors[] = "Jānorāda uzaicinājuma kods.";
    } else {
        $existingGroup = atrastGrupuPecKoda($pdo, $invite_code);
        if ($existingGroup) {
            $errors[] = "Šāds uzaicinājuma kods jau pastāv. Lūdzu, izvēlieties citu.";
        }
    }

    if (empty($errors)) {
        $user_id = $_SESSION['user_id'];
        $group_id = izveidotGrupu($pdo, $name, $invite_code, $user_id);
        pievienotDalibnieku($pdo, $group_id, $user_id);
        header('Location: home.php');
        exit;
    }
}

$kods = substr(bin2hex(random_bytes(4)), 0, 8);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jaunas grupas izveide</title>
    <link rel="stylesheet" href="assets/css/create_group.css">
</head>
<body>
    <h1>Izveidot jaunu grupu</h1>
    <?php if (!empty($errors)): ?>
        <ul style="color: red;">
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <form method="POST" action="create_group.php">
        <label for="name">Grupas nosaukums:</label>
        <input type="text" id="name" name="name" required>

        <label for="invite_code">Uzaicinājuma kods:</label>
        <input type="text" id="invite_code" name="invite_code" value="<?= htmlspecialchars($kods) ?>" required maxlength="8">

        <button type="submit">Izveidot grupu</button>
    </form>
</body>
</html>