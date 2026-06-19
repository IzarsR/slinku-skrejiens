<?php

function atrastGrupuPecID($pdo, $group_id) {
    $stmt = $pdo->prepare("SELECT * FROM groups WHERE id = ?");
    $stmt->execute([$group_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function atrastGrupuPecKoda($pdo, $invite_code) {
    $stmt = $pdo->prepare("SELECT * FROM groups WHERE invite_code = ?");
    $stmt->execute([$invite_code]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function izveidotGrupu($pdo, $name, $invite_code, $created_by) {
    $stmt = $pdo->prepare("INSERT INTO groups (name, invite_code, created_by) VALUES (?, ?, ?)");
    $stmt->execute([$name, $invite_code, $created_by]);
    return $pdo->lastInsertId();
}
function pievienotDalibnieku($pdo, $group_id, $user_id) {
    $stmt = $pdo->prepare("INSERT INTO group_members (group_id, user_id) VALUES (?, ?)");
    $stmt->execute([$group_id, $user_id]);
}

function irGrupasDalibnieks($pdo, $group_id, $user_id) {
    $stmt = $pdo->prepare("SELECT * FROM group_members WHERE group_id = ? AND user_id = ?");
    $stmt->execute([$group_id, $user_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC) !== false;
}