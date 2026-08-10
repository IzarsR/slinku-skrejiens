<?php
$pdo = require __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../models/Challenge.php';
require_once __DIR__ . '/../models/Forfeit.php';
require_once __DIR__ . '/../models/Group.php';

nepieciesamsPieslegties();

$errors = [];
$success = [];

if (empty($_GET['challenge_id'])) {
    die('Jānorāda izaicinājuma ID.');
}

$challenge_id = (int)$_GET['challenge_id'];
$izaicinajums = atrastIzaicinajumuPecID($pdo, $challenge_id);

if (!$izaicinajums) {
    die('Šāds izaicinājums neeksistē.');
}

if (!irGrupasDalibnieks($pdo, $izaicinajums['group_id'], $_SESSION['user_id'])) {
    die('Jums nav piekļuve šim izaicinājumam.');
}

$logs_atverts = irForfeitaLogsAtverts($izaicinajums);
$mans_forfeits = atrastForfeituPecIzaicinajumaUnLietotaja($pdo, $challenge_id, $_SESSION['user_id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $description = trim($_POST['description'] ?? '');

    if (!parbauditTokenu()) {
        $errors[] = 'Nederīgs pieprasījums, mēģini vēlreiz.';
    } elseif (!$logs_atverts) {
        $errors[] = 'Soda priekšlikumu iesniegšana ir slēgta.';
    } elseif (empty($description)) {
        $errors[] = 'Jānorāda soda priekšlikums.';
    } elseif (mb_strlen($description) > 255) {
        $errors[] = 'Soda priekšlikums nedrīkst būt garāks par 255 simboliem.';
    } elseif ($mans_forfeits) {
        $errors[] = 'Tu jau esi iesniedzis soda priekšlikumu.';
    } else {
        izveidotForfeitu($pdo, $challenge_id, $_SESSION['user_id'], $description);
        $success[] = 'Tavs soda priekšlikums ir pievienots.';
        $mans_forfeits = atrastForfeituPecIzaicinajumaUnLietotaja($pdo, $challenge_id, $_SESSION['user_id']);
    }
}

$forfeiti = atrastVisusForfeitus($pdo, $challenge_id);
$izveletais = null;
if (!empty($izaicinajums['selected_forfeit_id'])) {
    $izveletais = atrastForfeituPecID($pdo, $izaicinajums['selected_forfeit_id']);
}
$virsraksts = 'Soda priekšlikumi';
require_once __DIR__ . '/../includes/header.php';
?>

            <h1>Soda priekšlikumi</h1>

            <?php if (!empty($errors)): ?>
                <ul class="error">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <ul class="success">
                    <?php foreach ($success as $message): ?>
                        <li><?= htmlspecialchars($message) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php if ($logs_atverts): ?>
                <p class="status-tag status-active">Priekšlikumus vēl var iesniegt</p>
                <?php if (!empty($izaicinajums['forfeit_deadline'])): ?>
                    <p>Atlikušais laiks: <strong id="countdown" data-deadline="<?= strtotime($izaicinajums['forfeit_deadline']) ?>"></strong></p>
                <?php endif; ?>
            <?php else: ?>
                <p class="status-tag status-offline">Priekšlikumu iesniegšana ir slēgta</p>
            <?php endif; ?>

            <?php if ($izveletais): ?>
                <div class="warning">
                    <p>Izlozētais sods: <strong><?= htmlspecialchars($izveletais['description']) ?></strong></p>
                    <p>To pildīs tas, kurš izaicinājuma beigās būs noskrējis vismazāk.</p>
                </div>
            <?php endif; ?>

            <h2>Iesniegt soda priekšlikumu</h2>
            <?php if (!$logs_atverts): ?>
                <p>Šobrīd soda priekšlikumu iesniegšana nav pieejama.</p>
            <?php elseif ($mans_forfeits): ?>
                <p>Tu jau esi iesniedzis: <strong><?= htmlspecialchars($mans_forfeits['description']) ?></strong></p>
            <?php else: ?>
                <form method="POST" action="forfeit.php?challenge_id=<?= (int)$challenge_id ?>">
                    <?= tokenaLauks() ?>
                    <label for="description">Soda priekšlikums:</label>
                    <input type="text" id="description" name="description" maxlength="255" required>
                    <button type="submit">Pievienot</button>
                </form>
            <?php endif; ?>

            <h2>Visi priekšlikumi</h2>
            <?php if (!empty($forfeiti)): ?>
                <ul>
                    <?php foreach ($forfeiti as $forfeits): ?>
                        <li>
                            <?= htmlspecialchars($forfeits['description']) ?>
                            <div class="metadata">iesniedza: <?= htmlspecialchars($forfeits['name']) ?></div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>Vēl nav neviena soda priekšlikuma.</p>
            <?php endif; ?>

            <div class="actions">
                <a class="btn btn-secondary" href="group.php?group_id=<?= (int)$izaicinajums['group_id'] ?>">Atpakaļ uz grupu</a>
                <?php if ($izaicinajums['status'] === 'active'): ?>
                    <a class="btn" href="add_run.php?challenge_id=<?= (int)$challenge_id ?>">Pievienot skrējienu</a>
                <?php endif; ?>
            </div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
