<?php

function atrastAktivoIzaicinajumu($pdo) {
    $sql = "SELECT * FROM challenges WHERE status = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['active']);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function izveidotIzaicinajumu($pdo, $group_id, $start_date, $end_date) {
    $sql = "INSERT INTO challenges (group_id, start_date, end_date, status) VALUES (?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$group_id, $start_date, $end_date, 'active']);
    return $pdo->lastInsertId();
}