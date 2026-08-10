<?php
require_once __DIR__ . '/../includes/auth.php';

if (irPiesledzies()) {
    header('Location: home.php');
    exit;
}

$virsraksts = 'Sākumlapa';
require_once __DIR__ . '/../includes/header.php';
?>

            <h1>Laipni lūdzam!</h1>
            <p>Slinko Skrējiens ir vienkārša aplikācija, kurā vari izveidot grupu, izaicināt draugus un sekot, kurš ir noskrējis visvairāk.</p>
            <p>Tas, kurš izaicinājuma beigās būs noskrējis vismazāk, pilda sodu, ko pirms starta izlozē no dalībnieku priekšlikumiem.</p>
            <div class="actions">
                <a class="btn" href="login.php">Pieslēgties</a>
                <a class="btn btn-secondary" href="register.php">Reģistrēties</a>
            </div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>