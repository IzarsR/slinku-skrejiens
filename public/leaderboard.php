<?php
$pdo = require __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Run.php';
require_once __DIR__ . '/../includes/auth.php';

nepieciesamsPieslegties();

if (empty($_GET['challenge_id'])) {
    die('Jānorāda izaicinājuma ID (challenge_id) adresē.');
}
$challenge_id = $_GET['challenge_id'];
$liderusaraksts = iegutLiderusarakstu($pdo, $challenge_id);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Līderu saraksts</title>
    <link rel="stylesheet" href="assets/css/leaderboard.css">
</head>
<body>
    <h1>Līderu saraksts</h1>
    <table>
        <thead>
            <tr>
                <th>Lietotājs</th>
                <th>Kopējā Distance (km)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($liderusaraksts as $līderis): ?>
                <tr>
                    <td><?php echo htmlspecialchars($līderis['name']); ?></td>
                    <td><?php echo htmlspecialchars($līderis['total_distance']); ?> km</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>