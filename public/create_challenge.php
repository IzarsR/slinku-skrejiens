<?php
$pdo = require __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Challenge.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../models/Group.php';

nepieciesamsPieslegties();

$group_id = $_GET['group_id'];
$group = atrastGrupuPecID($pdo, $group_id);
$irAdmins = $group && $group['created_by'] == $_SESSION['user_id'];
$errors = [];

if ($irAdmins && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];

    if (empty($start_date) || empty($end_date)) {
        $errors[] = "Jānorāda gan sākuma, gan beigu datums.";
    } elseif ($start_date > $end_date) {
        $errors[] = "Sākuma datums nevar būt vēlāk par beigu datumu.";
    }

    if (empty($errors)) {
        izveidotIzaicinajumu($pdo, $group_id, $start_date, $end_date);
        header('Location: home.php');
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Izveidot izaicinājumu</title>
    <link rel="stylesheet" href="assets/css/create_challenges.css">
</head>
<body>
    <?php if (!$irAdmins): ?>
    <p>Jums nav atļaujas izveidot izaicinājumu šai grupai.</p>
<?php else: ?>
    <?php if (!empty($errors)): ?>
        <ul style="color: red;">
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <h1>Izveidot izaicinājumu</h1>
    <form method="POST" action="create_challenge.php?group_id=<?= htmlspecialchars($group_id) ?>">
        <label for="start_date">Sākuma datums:</label>

        <input type="date" id="start_date" name="start_date" required>

        <label for="end_date">Beigu datums:</label>

        <input type="date" id="end_date" name="end_date" required>

        <button type="submit">Izveidot izaicinājumu</button>
    </form>
<?php endif; ?>

</body>
</html>