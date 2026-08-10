<?php

function izveidotSodu($pdo, $challenge_id, $user_id, $description) {
    $sql = "INSERT INTO penalties (challenge_id, user_id, description) VALUES (?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$challenge_id, $user_id, $description]);
    return $pdo->lastInsertId();
}

function atrastSoduPecIzaicinajuma($pdo, $challenge_id) {
    $sql = "SELECT p.*, u.name
            FROM penalties p
            JOIN users u ON u.id = p.user_id
            WHERE p.challenge_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$challenge_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function atrastSoduPecID($pdo, $penalty_id) {
    $sql = "SELECT p.*, c.group_id
            FROM penalties p
            JOIN challenges c ON c.id = p.challenge_id
            WHERE p.id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$penalty_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function atrastGrupasSodus($pdo, $group_id) {
    $sql = "SELECT p.*, u.name, c.start_date, c.end_date
            FROM penalties p
            JOIN users u ON u.id = p.user_id
            JOIN challenges c ON c.id = p.challenge_id
            WHERE c.group_id = ?
            ORDER BY c.start_date DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$group_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function nokartotSodu($pdo, $penalty_id) {
    $stmt = $pdo->prepare("UPDATE penalties SET status = 'Nokārtots' WHERE id = ?");
    $stmt->execute([$penalty_id]);
}
