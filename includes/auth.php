<?php
session_start();

require_once __DIR__ . '/functions.php';

function irPiesledzies() {
    return isset($_SESSION['user_id']);
}

// Pēc pieslēgšanās sesijai piešķir jaunu ID, lai iepriekš zināmu sesijas ID
// nevarētu izmantot svešas sesijas pārņemšanai
function pieslegties($user_id) {
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user_id;
}

function izlogoties() {
    $_SESSION = [];

    // Sesijas sīkdatne jādzēš atsevišķi, citādi tā paliek pārlūkā
    if (ini_get('session.use_cookies')) {
        $sikdatne = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $sikdatne['path'], $sikdatne['domain'], $sikdatne['secure'], $sikdatne['httponly']);
    }

    session_destroy();
}

function nepieciesamsPieslegties() {
    if (!irPiesledzies()) {
        header("Location: login.php");
        exit();
    }
}