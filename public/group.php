<?php
$pdo = require __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../models/Group.php';
require_once __DIR__ . '/../models/Challenge.php';
require_once __DIR__ . '/../models/Forfeit.php';
require_once __DIR__ . '/../models/Penalty.php';

nepieciesamsPieslegties();

pabeigtBeigusosIzaicinajumus($pdo);

if (!isset($_GET['group_id'])) {
    die('Nav norādīta grupa.');
}

$group_id = (int)$_GET['group_id'];
$grupa = atrastGrupuPecID($pdo, $group_id);

if (!$grupa) {
    die('Šāda grupa neeksistē.');
}

if (!irGrupasDalibnieks($pdo, $group_id, $_SESSION['user_id'])) {
    die('Jums nav piekļuve šai grupai.');
}

$irAdmins = irGrupasAdmins($pdo, $group_id, $_SESSION['user_id']);
$pendingChallenge = atrastGrupasPagaidamaIzaicinajumu($pdo, $group_id);
$errors = [];

// Izstāties var jebkurš dalībnieks, tāpēc šo pārbauda pirms admina darbībām
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['leave_group']) && parbauditTokenu()) {
    if ($irAdmins && skaititGrupasDalibniekus($pdo, $group_id) > 1) {
        $errors[] = 'Vispirms nodod admina tiesības citam dalībniekam.';
    } else {
        if ($irAdmins) {
            izdzestGrupu($pdo, $group_id);
        } else {
            izmestDalibnieku($pdo, $group_id, $_SESSION['user_id']);
        }
        header('Location: home.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $irAdmins && parbauditTokenu()) {
    if (isset($_POST['start_challenge']) && $pendingChallenge) {
        saktIzaicinajumu($pdo, $pendingChallenge['id']);
        header('Location: group.php?group_id=' . $group_id);
        exit;
    }

    if (isset($_POST['delete_group'])) {
        izdzestGrupu($pdo, $group_id);
        header('Location: home.php');
        exit;
    }

    // Izmest un padarīt par adminu var tikai šīs grupas dalībniekus
    if (isset($_POST['remove_member'])) {
        $dalibnieks = (int)$_POST['user_id'];
        if ($dalibnieks === (int)$_SESSION['user_id']) {
            $errors[] = 'Sevi izmest nevar. Izmanto izstāšanos.';
        } elseif (irGrupasDalibnieks($pdo, $group_id, $dalibnieks)) {
            izmestDalibnieku($pdo, $group_id, $dalibnieks);
            header('Location: group.php?group_id=' . $group_id);
            exit;
        }
    }

    if (isset($_POST['make_admin'])) {
        $dalibnieks = (int)$_POST['user_id'];
        if (irGrupasDalibnieks($pdo, $group_id, $dalibnieks)) {
            nodotAdminaTiesibas($pdo, $group_id, $dalibnieks);
            header('Location: group.php?group_id=' . $group_id);
            exit;
        }
    }

    // Sodu var atzīmēt tikai tad, ja tas tiešām pieder šai grupai
    if (isset($_POST['settle_penalty'])) {
        $sods = atrastSoduPecID($pdo, (int)$_POST['penalty_id']);
        if ($sods && (int)$sods['group_id'] === $group_id) {
            nokartotSodu($pdo, $sods['id']);
        }
        header('Location: group.php?group_id=' . $group_id);
        exit;
    }
}

$dalibnieki = atrastGrupasDalibniekus($pdo, $group_id);
$izaicinajumi = atrastGrupasIzaicinajumus($pdo, $group_id);
$sodi = atrastGrupasSodus($pdo, $group_id);
$pendingChallenge = atrastGrupasPagaidamaIzaicinajumu($pdo, $group_id);
$activeChallenge = atrastGrupasAktivoIzaicinajumu($pdo, $group_id);
$virsraksts = $grupa['name'];
require_once __DIR__ . '/../includes/header.php';
?>

            <h1><?= htmlspecialchars($grupa['name']) ?></h1>
            <div class="metadata">Uzaicinājuma kods: <strong><?= htmlspecialchars($grupa['invite_code']) ?></strong></div>

            <?php if (!empty($errors)): ?>
                <ul class="error">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php if ($pendingChallenge): ?>
                <div class="panel">
                    <h3>Gaidāmais izaicinājums</h3>
                    <div class="metadata"><?= htmlspecialchars($pendingChallenge['start_date']) ?> - <?= htmlspecialchars($pendingChallenge['end_date']) ?></div>
                    <div class="actions">
                        <a class="btn" href="forfeit.php?challenge_id=<?= (int)$pendingChallenge['id'] ?>">Iesniegt soda priekšlikumu</a>
                        <?php if ($irAdmins): ?>
                            <form class="inline-form" method="POST" action="group.php?group_id=<?= (int)$grupa['id'] ?>"
                                  onsubmit="return confirm('Sākt izaicinājumu? Pēc tam soda priekšlikumus vairs nevarēs iesniegt.');">
                                <?= tokenaLauks() ?>
                                <button class="btn btn-secondary" type="submit" name="start_challenge">Sākt izaicinājumu</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php elseif ($irAdmins && !$activeChallenge): ?>
                <div class="actions">
                    <a class="btn" href="create_challenge.php?group_id=<?= (int)$grupa['id'] ?>">Izveidot izaicinājumu</a>
                </div>
            <?php endif; ?>

            <h2>Dalībnieki</h2>
            <table class="table">
                <tbody>
                    <?php foreach ($dalibnieki as $dalibnieks): ?>
                        <tr>
                            <td>
                                <?= htmlspecialchars($dalibnieks['name']) ?>
                                <?php if ($dalibnieks['is_admin']): ?>
                                    <span class="status-tag status-active">admins</span>
                                <?php endif; ?>
                                <?php if ((int)$dalibnieks['id'] === (int)$_SESSION['user_id']): ?>
                                    <span class="metadata">tu</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($irAdmins && (int)$dalibnieks['id'] !== (int)$_SESSION['user_id']): ?>
                                    <form class="inline-form" method="POST" action="group.php?group_id=<?= (int)$grupa['id'] ?>">
                                        <?= tokenaLauks() ?>
                                        <input type="hidden" name="user_id" value="<?= (int)$dalibnieks['id'] ?>">
                                        <button class="btn btn-secondary" type="submit" name="make_admin"
                                                onclick="return confirm('Nodot admina tiesības šim dalībniekam? Tu kļūsi par parastu dalībnieku.');">Padarīt par adminu</button>
                                        <button class="btn btn-danger" type="submit" name="remove_member"
                                                onclick="return confirm('Izmest dalībnieku no grupas? Viņa skrējieni šajā grupā tiks izdzēsti.');">Izmest</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <h2>Izaicinājumi</h2>
            <?php if (!empty($izaicinajumi)): ?>
                <ul>
                    <?php foreach ($izaicinajumi as $izaicinajums): ?>
                        <li class="group-item">
                            <strong><?= htmlspecialchars($izaicinajums['start_date']) ?> - <?= htmlspecialchars($izaicinajums['end_date']) ?></strong>
                            <?php if ($izaicinajums['status'] === 'active'): ?>
                                <span class="status-tag status-active">aktīvs</span>
                            <?php elseif ($izaicinajums['status'] === 'pending'): ?>
                                <span class="status-tag status-pending">pagaidāmais</span>
                            <?php else: ?>
                                <span class="status-tag status-offline">pabeigts</span>
                            <?php endif; ?>

                            <?php if (!empty($izaicinajums['selected_forfeit_id'])): ?>
                                <?php $izveletais = atrastForfeituPecID($pdo, $izaicinajums['selected_forfeit_id']); ?>
                                <div class="metadata">Izlozētais sods: <?= htmlspecialchars($izveletais['description'] ?? 'nav pieejams') ?></div>
                            <?php endif; ?>

                            <div class="actions">
                                <?php if ($izaicinajums['status'] === 'active'): ?>
                                    <a class="btn" href="add_run.php?challenge_id=<?= (int)$izaicinajums['id'] ?>">Pievienot skrējienu</a>
                                <?php endif; ?>
                                <?php if ($izaicinajums['status'] !== 'pending'): ?>
                                    <a class="btn btn-secondary" href="leaderboard.php?challenge_id=<?= (int)$izaicinajums['id'] ?>">Līderu saraksts</a>
                                <?php else: ?>
                                    <a class="btn btn-secondary" href="forfeit.php?challenge_id=<?= (int)$izaicinajums['id'] ?>">Soda priekšlikumi</a>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>Šajā grupā vēl nav izaicinājumu.</p>
            <?php endif; ?>

            <h2>Sodi</h2>
            <?php if (!empty($sodi)): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Izaicinājums</th>
                            <th>Dalībnieks</th>
                            <th>Sods</th>
                            <th>Statuss</th>
                            <?php if ($irAdmins): ?>
                                <th>Darbības</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sodi as $sods): ?>
                            <tr>
                                <td><?= htmlspecialchars($sods['start_date']) ?> - <?= htmlspecialchars($sods['end_date']) ?></td>
                                <td><?= htmlspecialchars($sods['name']) ?></td>
                                <td><?= htmlspecialchars($sods['description']) ?></td>
                                <td>
                                    <span class="status-tag <?= $sods['status'] === 'Nokārtots' ? 'status-active' : 'status-pending' ?>">
                                        <?= htmlspecialchars($sods['status']) ?>
                                    </span>
                                </td>
                                <?php if ($irAdmins): ?>
                                    <td>
                                        <?php if ($sods['status'] !== 'Nokārtots'): ?>
                                            <form class="inline-form" method="POST" action="group.php?group_id=<?= (int)$grupa['id'] ?>">
                                                <?= tokenaLauks() ?>
                                                <input type="hidden" name="penalty_id" value="<?= (int)$sods['id'] ?>">
                                                <button class="btn btn-success" type="submit" name="settle_penalty">Atzīmēt nokārtotu</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="metadata">&mdash;</span>
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Vēl nevienam nav piešķirts sods.</p>
            <?php endif; ?>

            <div class="danger-zone">
                <?php if ($irAdmins && skaititGrupasDalibniekus($pdo, $group_id) > 1): ?>
                    <p class="metadata">Tu esi šīs grupas admins. Lai izstātos, vispirms nodod admina tiesības citam dalībniekam.</p>
                <?php else: ?>
                    <p class="metadata">Izstājoties no grupas, tavi skrējieni šajā grupā tiks izdzēsti.</p>
                    <form class="inline-form" method="POST" action="group.php?group_id=<?= (int)$grupa['id'] ?>"
                          onsubmit="return confirm('Tiešām izstāties no grupas? Tavi skrējieni šajā grupā tiks izdzēsti.');">
                        <?= tokenaLauks() ?>
                        <button class="btn btn-danger" type="submit" name="leave_group">Izstāties no grupas</button>
                    </form>
                <?php endif; ?>

                <?php if ($irAdmins): ?>
                    <p class="metadata">Grupas dzēšana ir neatgriezeniska — kopā ar grupu tiks izdzēsti visi tās izaicinājumi, skrējieni un sodi.</p>
                    <form class="inline-form" method="POST" action="group.php?group_id=<?= (int)$grupa['id'] ?>"
                          onsubmit="return confirm('Vai tiešām vēlies izdzēst šo grupu?');">
                        <?= tokenaLauks() ?>
                        <button class="btn btn-danger" type="submit" name="delete_group">Izdzēst grupu</button>
                    </form>
                <?php endif; ?>
            </div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
