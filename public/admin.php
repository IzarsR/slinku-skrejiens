<?php
$pdo = require __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../models/User.php';

nepieciesamsPieslegties();

if (!irLapasAdmins($pdo, $_SESSION['user_id'])) {
    http_response_code(403);
    die('Piekļuve liegta.');
}

$messages = [];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = (int)($_POST['user_id'] ?? 0);

    if (!parbauditTokenu()) {
        $errors[] = 'Nederīgs pieprasījums, mēģini vēlreiz.';
    } elseif ($user_id === (int)$_SESSION['user_id']) {
        $errors[] = 'Savu adminu statusu nevar mainīt.';
    } elseif (isset($_POST['promote'])) {
        mainitAdminaStatusu($pdo, $user_id, 1);
        $messages[] = 'Lietotājs #' . $user_id . ' padarīts par adminu.';
    } elseif (isset($_POST['demote'])) {
        mainitAdminaStatusu($pdo, $user_id, 0);
        $messages[] = 'Lietotājam #' . $user_id . ' atņemtas adminu tiesības.';
    }
}

$lietotaji = atrastVisusLietotajus($pdo);
$virsraksts = 'Admina rīki';
require_once __DIR__ . '/../includes/header.php';
?>

            <h1>Admina rīki</h1>

            <?php if (!empty($errors)): ?>
                <ul class="error">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php if (!empty($messages)): ?>
                <ul class="success">
                    <?php foreach ($messages as $message): ?>
                        <li><?= htmlspecialchars($message) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <h2>Lietotāji</h2>
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Vārds</th>
                        <th>E-pasts</th>
                        <th>Admins</th>
                        <th>Darbības</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lietotaji as $lietotajs): ?>
                        <tr>
                            <td><?= (int)$lietotajs['id'] ?></td>
                            <td><?= htmlspecialchars($lietotajs['name']) ?></td>
                            <td><?= htmlspecialchars($lietotajs['email']) ?></td>
                            <td><?= $lietotajs['is_admin'] ? 'Jā' : 'Nē' ?></td>
                            <td>
                                <?php if ((int)$lietotajs['id'] === (int)$_SESSION['user_id']): ?>
                                    <span class="metadata">tu pats</span>
                                <?php else: ?>
                                    <form class="inline-form" method="POST" action="admin.php">
                                        <?= tokenaLauks() ?>
                                        <input type="hidden" name="user_id" value="<?= (int)$lietotajs['id'] ?>">
                                        <?php if ($lietotajs['is_admin']): ?>
                                            <button class="btn btn-danger" type="submit" name="demote">Atņemt</button>
                                        <?php else: ?>
                                            <button class="btn btn-success" type="submit" name="promote">Piešķirt</button>
                                        <?php endif; ?>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>


<?php require_once __DIR__ . '/../includes/footer.php'; ?>
