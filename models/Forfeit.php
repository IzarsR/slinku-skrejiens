<?php

function izveidotForfeitu($pdo, $challenge_id, $user_id, $description) {
    $sql = "INSERT INTO forfeit_submissions (challenge_id, user_id, description) VALUES (?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$challenge_id, $user_id, $description]);
    return $pdo->lastInsertId();
}

function atrastForfeituPecID($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM forfeit_submissions WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function atrastForfeituPecIzaicinajumaUnLietotaja($pdo, $challenge_id, $user_id) {
    $stmt = $pdo->prepare("SELECT * FROM forfeit_submissions WHERE challenge_id = ? AND user_id = ?");
    $stmt->execute([$challenge_id, $user_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function atrastVisusForfeitus($pdo, $challenge_id) {
    $sql = "SELECT f.id, f.description, u.name
            FROM forfeit_submissions f
            JOIN users u ON u.id = f.user_id
            WHERE f.challenge_id = ?
            ORDER BY f.id ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$challenge_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Vai soda priekšlikumus vēl var iesniegt
function irForfeitaLogsAtverts($challenge) {
    if ($challenge['status'] !== 'pending') {
        return false;
    }
    if (empty($challenge['forfeit_deadline'])) {
        return true;
    }
    return time() < strtotime($challenge['forfeit_deadline']);
}

// Dalībnieks, kurš izaicinājumā noskrējis vismazāk
function atrastZaudejuLietotaju($pdo, $challenge_id) {
    $sql = "SELECT u.id, u.name, COALESCE(SUM(r.distance_km), 0) AS total_distance
            FROM users u
            JOIN group_members gm ON gm.user_id = u.id
            JOIN challenges c ON c.group_id = gm.group_id
            LEFT JOIN runs r ON r.user_id = u.id AND r.challenge_id = c.id
            WHERE c.id = ?
            GROUP BY u.id, u.name
            ORDER BY total_distance ASC, u.name ASC
            LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$challenge_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}
