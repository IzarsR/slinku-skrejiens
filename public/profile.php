<?php
$pdo = require __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../models/User.php';

nepieciesamsPieslegties();

$errors = [];
$success = [];
$lietotajs = atrastLietotajuPecId($pdo, $_SESSION['user_id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vecaParole = $_POST['old_password'] ?? '';
    $jaunaParole = $_POST['new_password'] ?? '';
    $atkartotaParole = $_POST['confirm_password'] ?? '';

    if (!parbauditTokenu()) {
        $errors[] = 'Nederīgs pieprasījums, mēģini vēlreiz.';
    } elseif (!password_verify($vecaParole, $lietotajs['password_hash'])) {
        $errors[] = 'Pašreizējā parole nav pareiza.';
    } elseif (strlen($jaunaParole) < 6) {
        $errors[] = 'Jaunajai parolei jābūt vismaz 6 simbolus garai.';
    } elseif ($jaunaParole !== $atkartotaParole) {
        $errors[] = 'Jaunās paroles nesakrīt.';
    } elseif ($jaunaParole === $vecaParole) {
        $errors[] = 'Jaunā parole nedrīkst būt tāda pati kā vecā.';
    } else {
        mainitParoli($pdo, $_SESSION['user_id'], password_hash($jaunaParole, PASSWORD_DEFAULT));
        // Jauna sesija, lai vecā sīkdatne pēc paroles maiņas vairs nederētu
        session_regenerate_id(true);
        $success[] = 'Parole nomainīta.';
    }
}

$virsraksts = 'Mans profils';
require_once __DIR__ . '/../includes/header.php';
?>

            <h1>Mans profils</h1>
            <div class="metadata">Vārds: <strong><?= htmlspecialchars($lietotajs['name']) ?></strong></div>
            <div class="metadata">E-pasts: <strong><?= htmlspecialchars($lietotajs['email']) ?></strong></div>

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

            <h2>Mainīt paroli</h2>
            <form method="POST" action="profile.php">
                <?= tokenaLauks() ?>
                <label for="old_password">Pašreizējā parole:</label>
                <input type="password" id="old_password" name="old_password" required>

                <label for="new_password">Jaunā parole:</label>
                <input type="password" id="new_password" name="new_password" required>

                <label for="confirm_password">Atkārto jauno paroli:</label>
                <input type="password" id="confirm_password" name="confirm_password" required>

                <button type="submit">Saglabāt paroli</button>
            </form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
