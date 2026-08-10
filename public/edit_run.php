<?php
$pdo = require __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../models/Challenge.php';
require_once __DIR__ . '/../models/Run.php';

nepieciesamsPieslegties();

if (empty($_GET['run_id'])) {
    die('Jānorāda skrējiena ID.');
}

$run_id = (int)$_GET['run_id'];
$skrejiens = atrastSkrejienuPecID($pdo, $run_id);

if (!$skrejiens) {
    die('Šāds skrējiens neeksistē.');
}

// Labot drīkst tikai savus skrējienus
if ((int)$skrejiens['user_id'] !== (int)$_SESSION['user_id']) {
    die('Jums nav piekļuve šim skrējienam.');
}

$izaicinajums = atrastIzaicinajumuPecID($pdo, $skrejiens['challenge_id']);

// Pabeigtā izaicinājumā rezultātus vairs nemaina, jo sods jau ir piešķirts
if ($izaicinajums['status'] !== 'active') {
    die('Šo izaicinājumu vairs nevar labot.');
}

$errors = [];
$distance_km = $skrejiens['distance_km'];
$run_date = $skrejiens['run_date'];

// Ja augšupielādētais fails pārsniedz servera limitu, PHP atgriež tukšu $_POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && !empty($_SERVER['CONTENT_LENGTH'])) {
    $errors[] = 'Attēls ir par lielu. Maksimālais izmērs ir 5 MB.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($errors)) {
    $distance_km = $_POST['distance_km'] ?? '';
    $run_date = $_POST['run_date'] ?? '';

    if (!parbauditTokenu()) {
        $errors[] = 'Nederīgs pieprasījums, mēģini vēlreiz.';
    } else {
        $errors = parbauditSkrejienu($izaicinajums, $distance_km, $run_date);
    }

    if (empty($errors)) {
        // Ja jauns attēls nav izvēlēts, paliek vecais
        $proof_file = $skrejiens['proof_file'];
        $augsupielade = saglabatPieradijumu($_FILES['proof'] ?? null);

        if ($augsupielade['kluda']) {
            $errors[] = $augsupielade['kluda'];
        } else {
            if ($augsupielade['nosaukums']) {
                izdzestPieradijumu($skrejiens['proof_file']);
                $proof_file = $augsupielade['nosaukums'];
            }

            labotSkrejienu($pdo, $run_id, $distance_km, $run_date, $proof_file);
            header('Location: add_run.php?challenge_id=' . (int)$izaicinajums['id']);
            exit;
        }
    }
}

$virsraksts = 'Labot skrējienu';
require_once __DIR__ . '/../includes/header.php';
?>

            <h1>Labot skrējienu</h1>
            <p class="metadata">Izaicinājums: <?= htmlspecialchars($izaicinajums['start_date']) ?> - <?= htmlspecialchars($izaicinajums['end_date']) ?></p>

            <?php if (!empty($errors)): ?>
                <ul class="error">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <form method="POST" action="edit_run.php?run_id=<?= (int)$run_id ?>" enctype="multipart/form-data">
                <?= tokenaLauks() ?>
                <label for="distance_km">Noskrietais attālums (km):</label>
                <input type="number" step="0.01" min="0.01" name="distance_km" id="distance_km" value="<?= htmlspecialchars($distance_km) ?>" required>

                <label for="run_date">Skrējiena datums:</label>
                <input type="date" name="run_date" id="run_date" value="<?= htmlspecialchars($run_date) ?>"
                       min="<?= htmlspecialchars($izaicinajums['start_date']) ?>"
                       max="<?= htmlspecialchars($izaicinajums['end_date']) ?>" required>

                <label>Pašreizējais pierādījums:</label>
                <?php if (!empty($skrejiens['proof_file'])): ?>
                    <a href="uploads/<?= htmlspecialchars($skrejiens['proof_file']) ?>" target="_blank" rel="noopener">
                        <img class="proof-preview" src="uploads/<?= htmlspecialchars($skrejiens['proof_file']) ?>" alt="Pierādījums">
                    </a>
                <?php else: ?>
                    <div class="metadata">Attēls nav pievienots.</div>
                <?php endif; ?>

                <label for="proof">Nomainīt attēlu:</label>
                <input type="file" name="proof" id="proof" accept="image/png,image/jpeg,image/webp">
                <div class="metadata">Ja neizvēlēsies jaunu failu, paliks pašreizējais attēls.</div>

                <button type="submit" class="btn">Saglabāt</button>
            </form>

            <div class="actions">
                <a class="btn btn-secondary" href="add_run.php?challenge_id=<?= (int)$izaicinajums['id'] ?>">Atcelt</a>
            </div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
