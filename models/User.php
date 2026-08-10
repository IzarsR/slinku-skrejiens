<?php

function izveidotLietotaju($pdo, $name, $email, $password_hash) {
    $sql = "INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$name, $email, $password_hash]);
    return $pdo->lastInsertId();
}

function atrastLietotajuPecEpasta($pdo, $email) {
    $sql = "SELECT * FROM users WHERE email = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$email]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function atrastLietotajuPecId($pdo, $id) {
    $sql = "SELECT * FROM users WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function irLapasAdmins($pdo, $user_id) {
    $lietotajs = atrastLietotajuPecId($pdo, $user_id);
    return $lietotajs && (int)$lietotajs['is_admin'] === 1;
}

function atrastVisusLietotajus($pdo) {
    $stmt = $pdo->query("SELECT id, name, email, is_admin FROM users ORDER BY id ASC");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

define('MAX_PIESLEGSANAS_MEGINAJUMI', 5);
define('BLOKESANAS_MINUTES', 15);

function skaititNeveiksmigosMeginajumus($pdo, $email) {
    $sql = "SELECT COUNT(*) FROM login_attempts
            WHERE email = ? AND attempted_at > DATE_SUB(NOW(), INTERVAL ? MINUTE)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$email, BLOKESANAS_MINUTES]);
    return (int)$stmt->fetchColumn();
}

function pierakstitNeveiksmiguMeginajumu($pdo, $email, $ip) {
    $stmt = $pdo->prepare("INSERT INTO login_attempts (email, ip) VALUES (?, ?)");
    $stmt->execute([$email, $ip]);
}

// Pēc veiksmīgas pieslēgšanās skaitītājs jānodzēš, lai lietotāju vēlāk nebloķētu
function notiritMeginajumus($pdo, $email) {
    $stmt = $pdo->prepare("DELETE FROM login_attempts WHERE email = ?");
    $stmt->execute([$email]);
}

function mainitParoli($pdo, $user_id, $password_hash) {
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
    $stmt->execute([$password_hash, $user_id]);
}

function mainitAdminaStatusu($pdo, $user_id, $is_admin) {
    $stmt = $pdo->prepare("UPDATE users SET is_admin = ? WHERE id = ?");
    $stmt->execute([$is_admin, $user_id]);
}