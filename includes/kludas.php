<?php

// Lietotājam rāda saprotamu paziņojumu, bet tehniskās detaļas nonāk tikai
// servera žurnālā, lai neatklātu datubāzes vai failu sistēmas informāciju
function paraditKludasLapu($detalas) {
    error_log('Slinko Skrējiens: ' . $detalas);

    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    ?>
    <!DOCTYPE html>
    <html lang="lv">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Radusies kļūda</title>
        <link rel="stylesheet" href="assets/css/style.css">
    </head>
    <body>
        <div class="page">
            <div class="card">
                <h1>Radusies kļūda</h1>
                <div class="error">
                    Diemžēl pieprasījumu neizdevās izpildīt. Kļūda ir pierakstīta, un problēma tiks novērsta.
                </div>
                <p>Mēģini atgriezties atpakaļ un veikt darbību vēlreiz.</p>
                <div class="actions">
                    <a class="btn" href="home.php">Uz sākumu</a>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Visas neapstrādātās kļūdas noved uz to pašu lapu, nevis uz balta ekrāna
set_exception_handler(function ($e) {
    paraditKludasLapu($e->getMessage() . ' (' . $e->getFile() . ':' . $e->getLine() . ')');
});
