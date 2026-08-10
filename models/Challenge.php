<?php
require_once __DIR__ . '/Forfeit.php';
require_once __DIR__ . '/Penalty.php';

function atrastIzaicinajumuPecID($pdo, $challenge_id) {
    $stmt = $pdo->prepare("SELECT * FROM challenges WHERE id = ?");
    $stmt->execute([$challenge_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Lietotājs var būt vairākās grupās, tāpēc aktīvi izaicinājumi var būt vairāki
function atrastLietotajaAktivosIzaicinajumus($pdo, $user_id) {
    $sql = "SELECT c.*, g.name AS group_name
            FROM challenges c
            JOIN `groups` g ON g.id = c.group_id
            JOIN group_members gm ON gm.group_id = c.group_id
            WHERE gm.user_id = ? AND c.status = 'active'
            ORDER BY c.start_date DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function atrastGrupasAktivoIzaicinajumu($pdo, $group_id) {
    $sql = "SELECT * FROM challenges WHERE group_id = ? AND status = 'active' ORDER BY start_date DESC LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$group_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function atrastGrupasPagaidamaIzaicinajumu($pdo, $group_id) {
    $sql = "SELECT * FROM challenges WHERE group_id = ? AND status = 'pending' ORDER BY start_date DESC LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$group_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Datubāzē grupai nedrīkst būt divi izaicinājumi ar vienu sākuma datumu
function irIzaicinajumsArDatumu($pdo, $group_id, $start_date) {
    $stmt = $pdo->prepare("SELECT id FROM challenges WHERE group_id = ? AND start_date = ?");
    $stmt->execute([$group_id, $start_date]);
    return $stmt->fetch(PDO::FETCH_ASSOC) !== false;
}

// Izveido gaidāmo izaicinājumu un atver soda priekšlikumu logu uz vienu stundu
function izveidotIzaicinajumu($pdo, $group_id, $start_date, $end_date) {
    $forfeit_open_at = date('Y-m-d H:i:s');
    $forfeit_deadline = date('Y-m-d H:i:s', strtotime('+1 hour'));

    $sql = "INSERT INTO challenges (group_id, start_date, end_date, status, forfeit_open_at, forfeit_deadline)
            VALUES (?, ?, ?, 'pending', ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$group_id, $start_date, $end_date, $forfeit_open_at, $forfeit_deadline]);
    return $pdo->lastInsertId();
}

// Sāk izaicinājumu un izvēlas nejaušu soda priekšlikumu
function saktIzaicinajumu($pdo, $challenge_id) {
    $stmt = $pdo->prepare("SELECT id FROM forfeit_submissions WHERE challenge_id = ? ORDER BY RAND() LIMIT 1");
    $stmt->execute([$challenge_id]);
    $forfeit = $stmt->fetch(PDO::FETCH_ASSOC);
    $selected_id = $forfeit ? $forfeit['id'] : null;

    $stmt = $pdo->prepare("UPDATE challenges SET status = 'active', selected_forfeit_id = ? WHERE id = ?");
    $stmt->execute([$selected_id, $challenge_id]);

    return $selected_id;
}

// Noslēdz izaicinājumu un piešķir sodu tam, kurš noskrējis vismazāk
function pabeigtIzaicinajumu($pdo, $challenge_id) {
    $izaicinajums = atrastIzaicinajumuPecID($pdo, $challenge_id);
    if (!$izaicinajums || $izaicinajums['status'] !== 'active') {
        return false;
    }

    $zaudetajs = atrastZaudejuLietotaju($pdo, $challenge_id);

    if ($zaudetajs) {
        $apraksts = 'Sods nav noteikts.';
        if (!empty($izaicinajums['selected_forfeit_id'])) {
            $forfeits = atrastForfeituPecID($pdo, $izaicinajums['selected_forfeit_id']);
            if ($forfeits) {
                $apraksts = $forfeits['description'];
            }
        }
        izveidotSodu($pdo, $challenge_id, $zaudetajs['id'], $apraksts);
    }

    $stmt = $pdo->prepare("UPDATE challenges SET status = 'finished' WHERE id = ?");
    $stmt->execute([$challenge_id]);

    return true;
}

// Noslēdz visus izaicinājumus, kuriem beigu datums jau pagājis
function pabeigtBeigusosIzaicinajumus($pdo) {
    $stmt = $pdo->prepare("SELECT id FROM challenges WHERE status = 'active' AND end_date < CURDATE()");
    $stmt->execute();
    $izaicinajumi = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($izaicinajumi as $izaicinajums) {
        pabeigtIzaicinajumu($pdo, $izaicinajums['id']);
    }
}
