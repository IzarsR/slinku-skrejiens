<?php
require_once __DIR__ . '/Run.php';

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

function atrastLietotajaGrupas($pdo, $user_id) {
    $sql = "SELECT g.id, g.name, g.invite_code, g.created_by
            FROM groups g
            JOIN group_members gm ON gm.group_id = g.id
            WHERE gm.user_id = ?
            ORDER BY g.name ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function atrastGrupasDalibniekus($pdo, $group_id) {
    $sql = "SELECT u.id, u.name, gm.is_admin
            FROM users u
            JOIN group_members gm ON gm.user_id = u.id
            WHERE gm.group_id = ?
            ORDER BY gm.is_admin DESC, u.name ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$group_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function atrastGrupasIzaicinajumus($pdo, $group_id) {
    $sql = "SELECT * FROM challenges WHERE group_id = ? ORDER BY start_date DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$group_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function izveidotGrupu($pdo, $name, $invite_code, $created_by) {
    $stmt = $pdo->prepare("INSERT INTO groups (name, invite_code, created_by) VALUES (?, ?, ?)");
    $stmt->execute([$name, $invite_code, $created_by]);
    return $pdo->lastInsertId();
}
function pievienotDalibnieku($pdo, $group_id, $user_id, $is_admin = 0) {
    $stmt = $pdo->prepare("INSERT INTO group_members (group_id, user_id, is_admin) VALUES (?, ?, ?)");
    $stmt->execute([$group_id, $user_id, $is_admin]);
}

function irGrupasDalibnieks($pdo, $group_id, $user_id) {
    $stmt = $pdo->prepare("SELECT * FROM group_members WHERE group_id = ? AND user_id = ?");
    $stmt->execute([$group_id, $user_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC) !== false;
}

// Dalībnieks pamet grupu vai tiek izmests; viņa skrējieni šajā grupā tiek dzēsti
function izmestDalibnieku($pdo, $group_id, $user_id) {
    izdzestLietotajaSkrejienusGrupa($pdo, $group_id, $user_id);

    $stmt = $pdo->prepare("DELETE FROM group_members WHERE group_id = ? AND user_id = ?");
    $stmt->execute([$group_id, $user_id]);
}

// Admina tiesības pāriet citam dalībniekam, iepriekšējais paliek parasts dalībnieks
function nodotAdminaTiesibas($pdo, $group_id, $jaunais_admins) {
    $pdo->prepare("UPDATE group_members SET is_admin = 0 WHERE group_id = ?")->execute([$group_id]);
    $pdo->prepare("UPDATE group_members SET is_admin = 1 WHERE group_id = ? AND user_id = ?")->execute([$group_id, $jaunais_admins]);
}

function skaititGrupasDalibniekus($pdo, $group_id) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM group_members WHERE group_id = ?");
    $stmt->execute([$group_id]);
    return (int)$stmt->fetchColumn();
}

function irGrupasAdmins($pdo, $group_id, $user_id) {
    $stmt = $pdo->prepare("SELECT is_admin FROM group_members WHERE group_id = ? AND user_id = ?");
    $stmt->execute([$group_id, $user_id]);
    $dalibnieks = $stmt->fetch(PDO::FETCH_ASSOC);
    return $dalibnieks && (int)$dalibnieks['is_admin'] === 1;
}

// Dalībniekus, izaicinājumus, skrējienus un sodus izdzēš datubāzes kaskāde,
// bet augšupielādētie attēli jāizdzēš atsevišķi, jo tie glabājas mapē
function izdzestGrupu($pdo, $group_id) {
    $sql = "SELECT r.proof_file
            FROM runs r
            JOIN challenges c ON c.id = r.challenge_id
            WHERE c.group_id = ? AND r.proof_file IS NOT NULL";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$group_id]);

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $skrejiens) {
        izdzestPieradijumu($skrejiens['proof_file']);
    }

    $stmt = $pdo->prepare("DELETE FROM groups WHERE id = ?");
    $stmt->execute([$group_id]);
    return $stmt->rowCount() > 0;
}