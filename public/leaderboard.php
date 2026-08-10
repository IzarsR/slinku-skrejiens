<?php
$pdo = require __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Run.php';
require_once __DIR__ . '/../models/Challenge.php';
require_once __DIR__ . '/../models/Group.php';
require_once __DIR__ . '/../models/Penalty.php';
require_once __DIR__ . '/../includes/auth.php';

nepieciesamsPieslegties();

pabeigtBeigusosIzaicinajumus($pdo);

if (empty($_GET['challenge_id'])) {
    die('Jānorāda izaicinājuma ID (challenge_id) adresē.');
}
$challenge_id = (int)$_GET['challenge_id'];
$challenge = atrastIzaicinajumuPecID($pdo, $challenge_id);
if (!$challenge || !irGrupasDalibnieks($pdo, $challenge['group_id'], $_SESSION['user_id'])) {
    die('Jums nav piekļuve šim izaicinājumam.');
}
$liderusaraksts = iegutLiderusarakstu($pdo, $challenge_id);
$sods = atrastSoduPecIzaicinajuma($pdo, $challenge_id);
$virsraksts = 'Līderu saraksts';
require_once __DIR__ . '/../includes/header.php';
?>

            <h1>Līderu saraksts</h1>
            <p class="metadata">Izaicinājums: <?= htmlspecialchars($challenge['start_date']) ?> - <?= htmlspecialchars($challenge['end_date']) ?></p>

            <?php if ($sods): ?>
                <div class="warning">
                    <p>Izaicinājums pabeigts. Sodu pilda <strong><?= htmlspecialchars($sods['name']) ?></strong>:
                        <?= htmlspecialchars($sods['description']) ?></p>
                </div>
            <?php endif; ?>

            <?php if (!empty($liderusaraksts)): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Vieta</th>
                            <th>Lietotājs</th>
                            <th>Kopējā distance (km)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $vieta = 1; ?>
                        <?php foreach ($liderusaraksts as $lideris): ?>
                            <tr>
                                <td><?= $vieta++ ?></td>
                                <td><?= htmlspecialchars($lideris['name']) ?></td>
                                <td><?= number_format((float)$lideris['total_distance'], 2) ?> km</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Šajā izaicinājumā vēl neviens nav pievienojis skrējienu.</p>
            <?php endif; ?>

            <div class="actions">
                <a class="btn btn-secondary" href="group.php?group_id=<?= (int)$challenge['group_id'] ?>">Atpakaļ uz grupu</a>
                <?php if ($challenge['status'] === 'active'): ?>
                    <a class="btn" href="add_run.php?challenge_id=<?= (int)$challenge_id ?>">Mani skrējieni</a>
                <?php endif; ?>
            </div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>