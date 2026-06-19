<?php

function izveidotSkrejienu($pdo, $user_id, $challenge_id, $distance_km, $run_date, $proof_url) {
    $sql = "INSERT INTO runs (user_id, challenge_id, distance_km, run_date, proof_url) VALUES (?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id, $challenge_id, $distance_km, $run_date, $proof_url]);
    return $pdo->lastInsertId();
}
function iegutLiderusarakstu($pdo, $challenge_id) {
    $sql = "SELECT u.name, SUM(r.distance_km) AS total_distance
            FROM runs r
            JOIN users u ON r.user_id = u.id
            WHERE r.challenge_id = ?
            GROUP BY r.user_id
            ORDER BY total_distance DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$challenge_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}