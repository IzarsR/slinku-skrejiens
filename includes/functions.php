<?php

// PHP noklusētā laika josla var atšķirties no servera un datubāzes laika,
// tāpēc to nosakām skaidri. Citādi tūlīt pēc pusnakts PHP vēl rāda vakardienu,
// un šodienas skrējiens tiek noraidīts kā "nākotnē".
date_default_timezone_set('Europe/Riga');

function iegutTokenu() {
    if (empty($_SESSION['token'])) {
        $_SESSION['token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['token'];
}

function tokenaLauks() {
    return '<input type="hidden" name="token" value="' . htmlspecialchars(iegutTokenu()) . '">';
}

function parbauditTokenu() {
    if (empty($_POST['token']) || empty($_SESSION['token'])) {
        return false;
    }
    return hash_equals($_SESSION['token'], $_POST['token']);
}
