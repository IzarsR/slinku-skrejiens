<?php
session_start();

function irPiesledzies() {
    return isset($_SESSION['user_id']);
}

function pieslegties($user_id) {
    $_SESSION['user_id'] = $user_id;
}

function izlogoties() {
    session_destroy();
}

function nepieciesamsPieslegties() {
    if (!irPiesledzies()) {
        header("Location: login.php");
        exit();
    }
}