<?php

define('PIERADIJUMU_MAPE', __DIR__ . '/../public/uploads/');
define('PIERADIJUMA_MAX_IZMERS', 5 * 1024 * 1024);

function izveidotSkrejienu($pdo, $user_id, $challenge_id, $distance_km, $run_date, $proof_file) {
    $sql = "INSERT INTO runs (user_id, challenge_id, distance_km, run_date, proof_file) VALUES (?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id, $challenge_id, $distance_km, $run_date, $proof_file]);
    return $pdo->lastInsertId();
}

// Pārbauda un saglabā augšupielādēto attēlu.
// Atgriež masīvu ar faila nosaukumu vai kļūdas paziņojumu.
function saglabatPieradijumu($fails) {
    if (empty($fails) || $fails['error'] === UPLOAD_ERR_NO_FILE) {
        return ['nosaukums' => null, 'kluda' => null];
    }

    if ($fails['error'] !== UPLOAD_ERR_OK) {
        return ['nosaukums' => null, 'kluda' => 'Neizdevās augšupielādēt attēlu.'];
    }

    if ($fails['size'] > PIERADIJUMA_MAX_IZMERS) {
        return ['nosaukums' => null, 'kluda' => 'Attēls nedrīkst būt lielāks par 5 MB.'];
    }

    // Faila tipu nosaka pēc satura, nevis pēc nosaukuma vai pārlūka norādītā tipa
    $info = getimagesize($fails['tmp_name']);
    $atlautie = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_WEBP => 'webp'];

    if ($info === false || !isset($atlautie[$info[2]])) {
        return ['nosaukums' => null, 'kluda' => 'Atļauti tikai PNG, JPG un WEBP attēli.'];
    }

    // Nosaukumu izdomā sistēma, lai lietotājs nevar ietekmēt faila ceļu
    $nosaukums = bin2hex(random_bytes(16)) . '.' . $atlautie[$info[2]];

    if (!move_uploaded_file($fails['tmp_name'], PIERADIJUMU_MAPE . $nosaukums)) {
        return ['nosaukums' => null, 'kluda' => 'Neizdevās saglabāt attēlu.'];
    }

    return ['nosaukums' => $nosaukums, 'kluda' => null];
}

function izdzestPieradijumu($nosaukums) {
    if (empty($nosaukums)) {
        return;
    }
    $celns = PIERADIJUMU_MAPE . basename($nosaukums);
    if (is_file($celns)) {
        unlink($celns);
    }
}

function atrastSkrejienuPecID($pdo, $run_id) {
    $stmt = $pdo->prepare("SELECT * FROM runs WHERE id = ?");
    $stmt->execute([$run_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function atrastLietotajaSkrejienus($pdo, $challenge_id, $user_id) {
    $sql = "SELECT * FROM runs
            WHERE challenge_id = ? AND user_id = ?
            ORDER BY run_date DESC, id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$challenge_id, $user_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function labotSkrejienu($pdo, $run_id, $distance_km, $run_date, $proof_file) {
    $sql = "UPDATE runs SET distance_km = ?, run_date = ?, proof_file = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$distance_km, $run_date, $proof_file, $run_id]);
}

function izdzestSkrejienu($pdo, $run_id) {
    $stmt = $pdo->prepare("DELETE FROM runs WHERE id = ?");
    $stmt->execute([$run_id]);
}

// Izmanto, kad dalībnieks pamet grupu vai tiek no tās izmests
function izdzestLietotajaSkrejienusGrupa($pdo, $group_id, $user_id) {
    $sql = "SELECT r.id, r.proof_file
            FROM runs r
            JOIN challenges c ON c.id = r.challenge_id
            WHERE c.group_id = ? AND r.user_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$group_id, $user_id]);

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $skrejiens) {
        izdzestPieradijumu($skrejiens['proof_file']);
        izdzestSkrejienu($pdo, $skrejiens['id']);
    }
}

// Skrējiena pārbaudes ir vienādas gan pievienojot, gan labojot
function parbauditSkrejienu($izaicinajums, $distance_km, $run_date) {
    $errors = [];

    if (!is_numeric($distance_km) || $distance_km <= 0) {
        $errors[] = "Attālumam jābūt skaitlim, lielākam par 0.";
    } elseif ($distance_km > 9999) {
        $errors[] = "Attālums ir pārāk liels.";
    }

    if (empty($run_date)) {
        $errors[] = "Jānorāda skrējiena datums.";
    } elseif ($run_date < $izaicinajums['start_date'] || $run_date > $izaicinajums['end_date']) {
        $errors[] = "Skrējiena datumam jābūt izaicinājuma laikā (" . $izaicinajums['start_date'] . " - " . $izaicinajums['end_date'] . ").";
    } elseif ($run_date > date('Y-m-d')) {
        $errors[] = "Skrējiena datums nevar būt nākotnē.";
    }

    return $errors;
}

// Sarakstā jābūt visiem grupas dalībniekiem, arī tiem, kas vēl nav skrējuši,
// jo tieši viņi izaicinājuma beigās saņem sodu
function iegutLiderusarakstu($pdo, $challenge_id) {
    $sql = "SELECT u.id, u.name, COALESCE(SUM(r.distance_km), 0) AS total_distance
            FROM users u
            JOIN group_members gm ON gm.user_id = u.id
            JOIN challenges c ON c.group_id = gm.group_id
            LEFT JOIN runs r ON r.user_id = u.id AND r.challenge_id = c.id
            WHERE c.id = ?
            GROUP BY u.id, u.name
            ORDER BY total_distance DESC, u.name ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$challenge_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
