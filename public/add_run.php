<?php
$pdo = require __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Challenge.php';
require_once __DIR__ . '/../models/Run.php';
require_once __DIR__ . '/../includes/auth.php';

nepieciesamsPieslegties();

$activeChallenge = atrastAktivoIzaicinajumu($pdo);

$errors = [];

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $distance_km = $_POST['distance_km'];
    $run_date = $_POST['run_date'];
    $proof_url = $_POST['proof_url'];

    if (!$activeChallenge) {
        $errors[] = "Šobrīd nav aktīva izaicinājuma.";
    }
    if (!is_numeric($distance_km) || $distance_km <= 0) {
        $errors[] = "Attālumam jābūt skaitlim, lielākam par 0.";
    }
    if (empty($run_date)) {
        $errors[] = "Jānorāda skrējiena datums.";
    }
    if (empty($proof_url)) {
        $errors[] = "Jāpievieno pierādījuma saite.";
    }

    if (empty($errors)) {
        $challenge_id = $activeChallenge['id'];
        $user_id = $_SESSION['user_id'];

        izveidotSkrejienu($pdo, $user_id, $challenge_id, $distance_km, $run_date, $proof_url);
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
    <title>Skrējienu pievienošana</title>
</head>
<body>
    <?php if (!$activeChallenge): ?>
    <p>Šobrīd nav aktīva izaicinājuma, skrējienu nevar pievienot.</p>
<?php else: ?>
    <?php if (!empty($errors)): ?>
        <ul style="color: red;">
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <h1>Pievienot skrējienu izaicinājumam: <?php echo htmlspecialchars($activeChallenge['week_start_date']) . ' - ' . htmlspecialchars($activeChallenge['week_end_date']); ?></h1>
    <form action="add_run.php" method="POST">
        <label for="distance_km">Noskrietais attālums (km):</label>
        <input type="number" step="0.01" name="distance_km" id="distance_km" required>

        <label for="run_date">Skrējiena datums:</label>
        <input type="date" name="run_date" id="run_date" required>

        <label for="proof_url">Pierādījuma Foto:</label>
        <input type="url" name="proof_url" id="proof_url" required>

        <button type="submit">Pievienot skrējienu</button>
    </form>
<?php endif; ?>

</body>
</html>