<?php

function izveidotForfeitu($pdo, $challenge_id, $user_id, $description) {
    $sql = "INSERT INTO forfeit_submissions (challenge_id, user_id, description) VALUES (?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$challenge_id, $user_id, $description]);
    return $pdo->lastInsertId();
}

function atrastForfeituPecChallangeUnUser($pdo, $challenge_id, $user_id) {
    $sql = "SELECT * FROM forfeit_submissions WHERE challenge_id = ? AND user_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$challenge_id, $user_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function atrastVisusForfeitusPecChallenge($pdo, $challenge_id) {
    $sql = "SELECT * FROM forfeit_submissions WHERE challenge_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$challenge_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
function jauNobalsojisSaja($pdo, $challenge_id, $user_id) {
    $sql = "SELECT v.* FROM forfeit_votes v
            JOIN forfeit_submissions s ON v.submission_id = s.id
            WHERE s.challenge_id = ? AND v.user_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$challenge_id, $user_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC) !== false;
}

function nobalsoForfeitu($pdo, $submission_id, $user_id) {
    $sql = "INSERT INTO forfeit_votes (submission_id, user_id) VALUES (?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$submission_id, $user_id]);
    return $pdo->lastInsertId();
}

function atrastUzvarejusoForfeitu($pdo, $challenge_id) {
    $sql = "SELECT s.id, s.description, s.user_id, COUNT(v.id) AS vote_count
            FROM forfeit_submissions s
            LEFT JOIN forfeit_votes v ON v.submission_id = s.id
            WHERE s.challenge_id = ?
            GROUP BY s.id
            ORDER BY vote_count DESC
            LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$challenge_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}