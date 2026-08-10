<?php
$pdo = require __DIR__ . '/../config/database.php';
require_once __DIR__ .'/../models/User.php';
require_once __DIR__ . '/../includes/auth.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!parbauditTokenu()) {
        $errors[] = "Nederīgs pieprasījums, mēģini vēlreiz.";
    } elseif (skaititNeveiksmigosMeginajumus($pdo, $email) >= MAX_PIESLEGSANAS_MEGINAJUMI) {
        $errors[] = "Par daudz neveiksmīgu mēģinājumu. Pamēģini vēlreiz pēc " . BLOKESANAS_MINUTES . " minūtēm.";
    } else {
        $user = atrastLietotajuPecEpasta($pdo, $email);

        if ($user && password_verify($password, $user['password_hash'])) {
            notiritMeginajumus($pdo, $email);
            pieslegties($user['id']);
            $_SESSION['user_name'] = $user['name'];
            header("Location: home.php");
            exit();
        } else {
            pierakstitNeveiksmiguMeginajumu($pdo, $email, $_SERVER['REMOTE_ADDR'] ?? '');
            $errors[] = "Nepareizs e-pasts vai parole.";
        }
    }
}
$virsraksts = 'Pieslēgties';
require_once __DIR__ . '/../includes/header.php';
?>

            <h1>Pieslēgties</h1>

            <?php if (!empty($errors)): ?>
                <div class="error">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo htmlspecialchars($error); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST">
                <?= tokenaLauks() ?>
                <label for="email">E-pasts:</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($email ?? '') ?>" required>

                <label for="password">Parole:</label>
                <input type="password" id="password" name="password" required>

                <button type="submit">Pieslēgties</button>
            </form>

            <p>Ja vēl neesi reģistrējies, <a href="register.php">reģistrējies šeit</a>.</p>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>