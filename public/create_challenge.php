<?php
$pdo = require __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Challenge.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../models/Group.php';

nepieciesamsPieslegties();

if (!isset($_GET['group_id'])) {
    die('Nav norādīta grupa.');
}
$group_id = (int)$_GET['group_id'];
$group = atrastGrupuPecID($pdo, $group_id);
$irAdmins = $group && irGrupasAdmins($pdo, $group_id, $_SESSION['user_id']);
$errors = [];

$existingPending = $group ? atrastGrupasPagaidamaIzaicinajumu($pdo, $group_id) : null;
$existingActive = $group ? atrastGrupasAktivoIzaicinajumu($pdo, $group_id) : null;

if ($irAdmins && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $start_date = trim($_POST['start_date'] ?? '');
    $end_date = trim($_POST['end_date'] ?? '');

    if (!parbauditTokenu()) {
        $errors[] = "Nederīgs pieprasījums, mēģini vēlreiz.";
    }
    if ($existingPending) {
        $errors[] = "Grupā jau ir viens gaidāmais izaicinājums.";
    }
    if ($existingActive) {
        $errors[] = "Grupā jau ir aktīvs izaicinājums.";
    }
    if (empty($start_date) || empty($end_date)) {
        $errors[] = "Jānorāda gan sākuma, gan beigu datums.";
    } elseif ($start_date > $end_date) {
        $errors[] = "Sākuma datums nevar būt vēlāk par beigu datumu.";
    } elseif ($start_date < date('Y-m-d')) {
        $errors[] = "Sākuma datums nevar būt pagātnē.";
    } elseif (irIzaicinajumsArDatumu($pdo, $group_id, $start_date)) {
        $errors[] = "Šajā grupā jau ir izaicinājums ar tādu sākuma datumu.";
    }

    if (empty($errors)) {
        izveidotIzaicinajumu($pdo, $group_id, $start_date, $end_date);
        header('Location: group.php?group_id=' . (int)$group_id);
        exit;
    }
}
$virsraksts = 'Izveidot izaicinājumu';
require_once __DIR__ . '/../includes/header.php';
?>

            <?php if (!$irAdmins): ?>
                <p>Jums nav atļaujas izveidot izaicinājumu šai grupai.</p>
            <?php else: ?>
                <?php if (!empty($errors)): ?>
                    <ul class="error">
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <h1>Izveidot izaicinājumu</h1>
                <p>Izvēlies sākuma un beigu datumu, lai izveidotu gaidāmo izaicinājumu. Grupas admins varēs to sākt vēlāk.</p>
                <?php if ($existingPending || $existingActive): ?>
                    <div class="warning">
                        Šajā grupā jau ir <?= $existingActive ? 'aktīvs' : 'pagaidāms' ?> izaicinājums.
                        <?php if ($existingPending): ?>Lūdzu, gaidi, līdz admins to sāks vai dzēs šo izaicinājumu.<?php endif; ?>
                    </div>
                <?php else: ?>
                    <form method="POST" action="create_challenge.php?group_id=<?= (int)$group_id ?>">
                        <?= tokenaLauks() ?>
                        <label for="start_date">Sākuma datums:</label>
                        <input type="date" id="start_date" name="start_date" value="<?= htmlspecialchars($start_date ?? '') ?>"
                               min="<?= date('Y-m-d') ?>" required>

                        <label for="end_date">Beigu datums:</label>
                        <input type="date" id="end_date" name="end_date" value="<?= htmlspecialchars($end_date ?? '') ?>" required>

                        <button type="submit">Izveidot izaicinājumu</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
            <div class="actions">
                <a class="btn btn-secondary" href="group.php?group_id=<?= (int)$group_id ?>">Atpakaļ uz grupu</a>
            </div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>