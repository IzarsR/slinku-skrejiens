<?php
$pdo = require __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../models/Challenge.php';
require_once __DIR__ . '/../models/Run.php';

nepieciesamsPieslegties();

pabeigtBeigusosIzaicinajumus($pdo);

$errors = [];
$success = [];
$maniIzaicinajumi = atrastLietotajaAktivosIzaicinajumus($pdo, $_SESSION['user_id']);
$requestedChallengeId = isset($_GET['challenge_id']) ? (int)$_GET['challenge_id'] : 0;
$activeChallenge = null;

if ($requestedChallengeId) {
    foreach ($maniIzaicinajumi as $izaicinajums) {
        if ((int)$izaicinajums['id'] === $requestedChallengeId) {
            $activeChallenge = $izaicinajums;
        }
    }
    if (!$activeChallenge) {
        $errors[] = 'Šis izaicinājums nav aktīvs, vai arī tu neesi šīs grupas dalībnieks.';
    }
} elseif (count($maniIzaicinajumi) === 1) {
    $activeChallenge = $maniIzaicinajumi[0];
}

// Ja augšupielādētais fails pārsniedz servera limitu, PHP atgriež tukšu $_POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && !empty($_SERVER['CONTENT_LENGTH'])) {
    $errors[] = 'Attēls ir par lielu. Maksimālais izmērs ir 5 MB.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $activeChallenge && empty($errors)) {
    if (!parbauditTokenu()) {
        $errors[] = 'Nederīgs pieprasījums, mēģini vēlreiz.';
    } elseif (isset($_POST['delete_run'])) {
        $skrejiens = atrastSkrejienuPecID($pdo, (int)$_POST['run_id']);
        if (!$skrejiens || (int)$skrejiens['user_id'] !== (int)$_SESSION['user_id']) {
            $errors[] = 'Šo skrējienu dzēst nevar.';
        } else {
            izdzestPieradijumu($skrejiens['proof_file']);
            izdzestSkrejienu($pdo, $skrejiens['id']);
            $success[] = 'Skrējiens izdzēsts.';
        }
    } else {
        $distance_km = $_POST['distance_km'] ?? '';
        $run_date = $_POST['run_date'] ?? '';

        $pieradijums = $_FILES['proof'] ?? null;
        $errors = parbauditSkrejienu($activeChallenge, $distance_km, $run_date);

        if (empty($pieradijums) || $pieradijums['error'] === UPLOAD_ERR_NO_FILE) {
            $errors[] = 'Jāpievieno pierādījuma attēls.';
        }

        if (empty($errors)) {
            $augsupielade = saglabatPieradijumu($pieradijums);

            if ($augsupielade['kluda']) {
                $errors[] = $augsupielade['kluda'];
            } else {
                izveidotSkrejienu($pdo, $_SESSION['user_id'], $activeChallenge['id'], $distance_km, $run_date, $augsupielade['nosaukums']);
                header('Location: add_run.php?challenge_id=' . (int)$activeChallenge['id']);
                exit;
            }
        }
    }
}

$mani_skrejieni = [];
$mans_kopa = 0;
if ($activeChallenge) {
    $mani_skrejieni = atrastLietotajaSkrejienus($pdo, $activeChallenge['id'], $_SESSION['user_id']);
    foreach ($mani_skrejieni as $skrejiens) {
        $mans_kopa += (float)$skrejiens['distance_km'];
    }
}

$virsraksts = 'Mani skrējieni';
require_once __DIR__ . '/../includes/header.php';
?>

            <?php if (!$activeChallenge): ?>
                <h1>Mani skrējieni</h1>
                <?php if (!empty($errors)): ?>
                    <ul class="error">
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <?php if (count($maniIzaicinajumi) > 1): ?>
                    <p>Tev ir vairāki aktīvi izaicinājumi. Izvēlies, kuram pievienot skrējienu:</p>
                    <?php foreach ($maniIzaicinajumi as $izaicinajums): ?>
                        <div class="panel">
                            <h3><?= htmlspecialchars($izaicinajums['group_name']) ?></h3>
                            <div class="metadata"><?= htmlspecialchars($izaicinajums['start_date']) ?> - <?= htmlspecialchars($izaicinajums['end_date']) ?></div>
                            <div class="actions">
                                <a class="btn" href="add_run.php?challenge_id=<?= (int)$izaicinajums['id'] ?>">Pievienot skrējienu</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="warning">Šobrīd nav aktīva izaicinājuma, skrējienu nevar pievienot.</div>
                    <div class="actions">
                        <a class="btn btn-secondary" href="home.php">Atpakaļ uz sākumu</a>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <h1>Mani skrējieni</h1>
                <p class="metadata"><strong><?= htmlspecialchars($activeChallenge['group_name']) ?></strong> &middot;
                    <?= htmlspecialchars($activeChallenge['start_date']) ?> - <?= htmlspecialchars($activeChallenge['end_date']) ?></p>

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

                <h2>Pievienot skrējienu</h2>
                <form action="add_run.php?challenge_id=<?= (int)$activeChallenge['id'] ?>" method="POST" enctype="multipart/form-data">
                    <?= tokenaLauks() ?>
                    <label for="distance_km">Noskrietais attālums (km):</label>
                    <input type="number" step="0.01" min="0.01" name="distance_km" id="distance_km" value="<?= htmlspecialchars($distance_km ?? '') ?>" required>

                    <label for="run_date">Skrējiena datums:</label>
                    <input type="date" name="run_date" id="run_date" value="<?= htmlspecialchars($run_date ?? '') ?>"
                           min="<?= htmlspecialchars($activeChallenge['start_date']) ?>"
                           max="<?= htmlspecialchars($activeChallenge['end_date']) ?>" required>

                    <label for="proof">Pierādījuma attēls:</label>
                    <input type="file" name="proof" id="proof" accept="image/png,image/jpeg,image/webp" required>
                    <div class="metadata">Atļauti PNG, JPG un WEBP attēli līdz 5 MB.</div>

                    <button type="submit" class="btn">Pievienot skrējienu</button>
                </form>

                <h2>Mani pieteiktie skrējieni</h2>
                <?php if (!empty($mani_skrejieni)): ?>
                    <p>Kopā: <strong><?= number_format($mans_kopa, 2) ?> km</strong></p>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Datums</th>
                                <th>Distance</th>
                                <th>Pierādījums</th>
                                <th>Darbības</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($mani_skrejieni as $skrejiens): ?>
                                <tr>
                                    <td><?= htmlspecialchars($skrejiens['run_date']) ?></td>
                                    <td><?= number_format((float)$skrejiens['distance_km'], 2) ?> km</td>
                                    <td>
                                        <?php if (!empty($skrejiens['proof_file'])): ?>
                                            <a href="uploads/<?= htmlspecialchars($skrejiens['proof_file']) ?>" target="_blank" rel="noopener">
                                                <img class="proof-thumb" src="uploads/<?= htmlspecialchars($skrejiens['proof_file']) ?>" alt="Pierādījums">
                                            </a>
                                        <?php else: ?>
                                            &mdash;
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a class="btn btn-secondary" href="edit_run.php?run_id=<?= (int)$skrejiens['id'] ?>">Labot</a>
                                        <form class="inline-form" method="POST" action="add_run.php?challenge_id=<?= (int)$activeChallenge['id'] ?>"
                                              onsubmit="return confirm('Vai tiešām dzēst šo skrējienu?');">
                                            <?= tokenaLauks() ?>
                                            <input type="hidden" name="run_id" value="<?= (int)$skrejiens['id'] ?>">
                                            <button class="btn btn-danger" type="submit" name="delete_run">Dzēst</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>Tu vēl neesi pieteicis nevienu skrējienu šajā izaicinājumā.</p>
                <?php endif; ?>

                <div class="actions">
                    <a class="btn btn-secondary" href="leaderboard.php?challenge_id=<?= (int)$activeChallenge['id'] ?>">Līderu saraksts</a>
                    <a class="btn btn-secondary" href="group.php?group_id=<?= (int)$activeChallenge['group_id'] ?>">Atpakaļ uz grupu</a>
                </div>
            <?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
