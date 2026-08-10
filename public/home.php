<?php
$pdo = require __DIR__ . '/../config/database.php';
require_once '../includes/auth.php';
require_once '../models/Challenge.php';
require_once '../models/Group.php';
require_once '../models/User.php';

nepieciesamsPieslegties();

pabeigtBeigusosIzaicinajumus($pdo);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $invite_code = trim($_POST['invite_code'] ?? '');

    if (!parbauditTokenu()) {
        $errors[] = "Nederīgs pieprasījums, mēģini vēlreiz.";
    } elseif (empty($invite_code)) {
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
            header('Location: group.php?group_id=' . (int)$group['id']);
            exit;
        }
    }
}

$maniIzaicinajumi = atrastLietotajaAktivosIzaicinajumus($pdo, $_SESSION['user_id']);
$manasGrupas = atrastLietotajaGrupas($pdo, $_SESSION['user_id']);

$virsraksts = 'Sākums';
require_once __DIR__ . '/../includes/header.php';
?>

            <h1>Sveicināti, <?= htmlspecialchars($_SESSION['user_name']) ?>!</h1>
            <p>Šeit vari izveidot grupu, pievienoties grupai un sekot izaicinājumiem.</p>

            <?php if (!empty($errors)): ?>
                <ul class="error">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php foreach ($maniIzaicinajumi as $izaicinajums): ?>
                <div class="panel panel-active">
                    <h3><?= htmlspecialchars($izaicinajums['group_name']) ?></h3>
                    <div class="metadata">Aktīvs izaicinājums: <?= htmlspecialchars($izaicinajums['start_date']) ?> - <?= htmlspecialchars($izaicinajums['end_date']) ?></div>
                    <div class="actions">
                        <a class="btn" href="add_run.php?challenge_id=<?= (int)$izaicinajums['id'] ?>">Pievienot skrējienu</a>
                        <a class="btn btn-secondary" href="leaderboard.php?challenge_id=<?= (int)$izaicinajums['id'] ?>">Līderu saraksts</a>
                    </div>
                </div>
            <?php endforeach; ?>

            <h2>Manas grupas</h2>
            <?php if (!empty($manasGrupas)): ?>
                <ul>
                    <?php foreach ($manasGrupas as $grupa): ?>
                        <?php $active = atrastGrupasAktivoIzaicinajumu($pdo, $grupa['id']); $pending = atrastGrupasPagaidamaIzaicinajumu($pdo, $grupa['id']); ?>
                        <li class="group-item">
                            <?= htmlspecialchars($grupa['name']) ?>
                            <?php if ($active): ?>
                                <span class="status-tag status-active">(Aktīvs izaicinājums)</span>
                            <?php elseif ($pending): ?>
                                <span class="status-tag status-pending">(Pagaidāms izaicinājums)</span>
                            <?php endif; ?>
                            <?php if (!empty($grupa['invite_code'])): ?>
                                <div class="metadata">kods: <?= htmlspecialchars($grupa['invite_code']) ?></div>
                            <?php endif; ?>
                            <div class="actions">
                                <a class="btn" href="group.php?group_id=<?= (int)$grupa['id'] ?>">Skatīt grupu</a>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>Tu vēl neesi nevienā grupā. Izveido savu vai pievienojies ar draugu atsūtīto kodu.</p>
            <?php endif; ?>

            <div class="actions">
                <a class="btn" href="create_group.php">Izveidot jaunu grupu</a>
            </div>

            <h2>Pievienoties grupai</h2>
            <form method="POST" action="home.php">
                <?= tokenaLauks() ?>
                <label for="invite_code">Uzaicinājuma kods:</label>
                <input type="text" id="invite_code" name="invite_code" maxlength="8" required>
                <button type="submit">Pievienoties</button>
            </form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
