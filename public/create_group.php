<?php
$pdo = require __DIR__ . '/../config/database.php';
require_once(__DIR__ . '/../includes/auth.php');
require_once(__DIR__ . '/../models/Group.php');
require_once(__DIR__ . '/../models/Challenge.php');

nepieciesamsPieslegties();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $invite_code = trim($_POST['invite_code'] ?? '');
    if (!parbauditTokenu()) {
        $errors[] = "Nederīgs pieprasījums, mēģini vēlreiz.";
    }
    if (empty($name)) {
        $errors[] = "Jānorāda grupas nosaukums.";
    } elseif (mb_strlen($name) > 100) {
        $errors[] = "Grupas nosaukums nedrīkst būt garāks par 100 simboliem.";
    }
    if (empty($invite_code)) {
        $errors[] = "Jānorāda uzaicinājuma kods.";
    } elseif (!preg_match('/^[A-Za-z0-9]{4,8}$/', $invite_code)) {
        $errors[] = "Uzaicinājuma kodam jābūt 4–8 burtiem vai cipariem.";
    } else {
        $existingGroup = atrastGrupuPecKoda($pdo, $invite_code);
        if ($existingGroup) {
            $errors[] = "Šāds uzaicinājuma kods jau pastāv. Lūdzu, izvēlieties citu.";
        }
    }

    if (empty($errors)) {
        $user_id = $_SESSION['user_id'];

        try {
            $pdo->beginTransaction();
            $group_id = izveidotGrupu($pdo, $name, $invite_code, $user_id);
            // grupas izveidotājs uzreiz kļūst par grupas adminu
            pievienotDalibnieku($pdo, $group_id, $user_id, 1);
            $pdo->commit();
            header('Location: group.php?group_id=' . (int)$group_id);
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Neizdevās izveidot grupu. Lūdzu, mēģiniet vēlreiz.";
        }
    }
}

$kods = substr(bin2hex(random_bytes(4)), 0, 8);
$virsraksts = 'Jaunas grupas izveide';
require_once __DIR__ . '/../includes/header.php';
?>

            <h1>Izveidot jaunu grupu</h1>
            <p>Izveido grupu un uzaicini dalībniekus. Pēc tam grupas admins varēs izveidot un sākt izaicinājumu.</p>
            <?php if (!empty($errors)): ?>
                <ul class="error">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <form method="POST" action="create_group.php">
                <?= tokenaLauks() ?>
                <label for="name">Grupas nosaukums:</label>
                <input type="text" id="name" name="name" value="<?= htmlspecialchars($name ?? '') ?>" required>

                <label for="invite_code">Uzaicinājuma kods:</label>
                <input type="text" id="invite_code" name="invite_code" value="<?= htmlspecialchars($invite_code ?? $kods) ?>" required maxlength="8">

                <button type="submit">Izveidot grupu</button>
            </form>
            <div class="actions">
                <a class="btn btn-secondary" href="home.php">Atcelt</a>
            </div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>