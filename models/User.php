<?php
$pdo = require __DIR__ . '/../config/database.php';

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