<?php
$pdo = require __DIR__ . '/../config/database.php';
require_once '../includes/auth.php';
require_once '../models/Group.php';

nepieciesamsPieslegties();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $invite_code = $_POST['invite_code'];

    if (empty($invite_code)) {
        $errors[] = "Jānorāda uzaicinājuma kods.";
    }

    if (empty($errors)) {
        $group = atrastGrupuPecKoda($pdo, $invite_code);
        if (!$group) {
            $errors[] = "Nederīgs uzaicinājuma kods.";
        } elseif (irGrupasDalibnieks($pdo, $group['id'], $_SESSION['user_id'])) {
            $errors[] = "Tu jau esi šīs grupas dalībnieks.";
        } else {
            pievienotDalibnieku($pdo, $group['id'], $_SESSION['user_id']);
            header('Location: home.php');
            exit;
        }
    }
}

?>

<!DOCTYPE html>
<html lang="lv">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Slinko Skrējiens</title>
    <link rel="stylesheet" href="assets/css/home.css">
</head>
<body>
    <h1>Sveicināti, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</h1>
    <p>Jūs esat veiksmīgi pieslēdzies.</p>

    <?php if (!empty($errors)): ?>
        <ul style="color: red;">
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <h2>Pievienoties grupai</h2>
    <form method="POST" action="home.php">
        <label for="invite_code">Uzaicinājuma kods:</label>
        <input type="text" id="invite_code" name="invite_code" maxlength="8" required>
        <button type="submit">Pievienoties</button>
    </form>

    <a href="logout.php">Izlogoties</a>
</body>
</html>
