<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
}

$pdo = getPDO();
$user = requireApiRole($pdo, ['murid']);
verifyCsrfOrFail($_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null));

$action = trim((string) ($_POST['action'] ?? 'check_in'));
if (!in_array($action, ['check_in', 'check_out'], true)) {
    jsonResponse(['success' => false, 'message' => 'Aksi absensi tidak valid.'], 400);
}

$classId = (int) ($user['class_id'] ?? 0);
if ($classId <= 0) {
    // Fallback to first available class if multi-role admin testing as murid without class_id
    $classId = (int) ($pdo->query('SELECT id FROM classes ORDER BY id ASC LIMIT 1')->fetchColumn() ?: 0);
    if ($classId <= 0) {
        jsonResponse(['success' => false, 'message' => 'Data kelas siswa belum ditetapkan.'], 400);
    }
}

$lat = isset($_POST['latitude']) && $_POST['latitude'] !== '' ? (float) $_POST['latitude'] : null;
$lng = isset($_POST['longitude']) && $_POST['longitude'] !== '' ? (float) $_POST['longitude'] : null;
$notes = trim((string) ($_POST['notes'] ?? ''));
$today = date('Y-m-d');
$now = nowMicro();

$upload = saveUploadedImage('photo', 'attendance', $action === 'check_in' ? 'checkin' : 'checkout');
if (!$upload['ok']) {
    jsonResponse(['success' => false, 'message' => $upload['error']], 422);
}

$photoPath = $upload['path'];

$stmtToday = $pdo->prepare('SELECT * FROM attendances WHERE user_id = :uid AND attendance_date = :dt LIMIT 1');
$stmtToday->execute([':uid' => (int) $user['id'], ':dt' => $today]);
$existing = $stmtToday->fetch();

if ($action === 'check_in') {
    if ($existing && !empty($existing['check_in_time'])) {
        jsonResponse(['success' => false, 'message' => 'Anda sudah melakukan Check-In hari ini.'], 409);
    }

    // Link latest open session for this class today if exists
    $sessStmt = $pdo->prepare(
        "SELECT id FROM attendance_sessions WHERE class_id = :cid AND session_date = :dt AND status = 'open' ORDER BY id DESC LIMIT 1"
    );
    $sessStmt->execute([':cid' => $classId, ':dt' => $today]);
    $sessionId = $sessStmt->fetchColumn() ?: null;

    $isLate = date('H:i:s') > CHECK_IN_LATE_TIME;
    $status = $isLate ? 'telat' : 'hadir';

    if ($existing) {
        $upd = $pdo->prepare(
            'UPDATE attendances
             SET session_id = :sid, check_in_time = :cit, check_in_photo_path = :cip,
                 check_in_lat = :lat, check_in_lng = :lng, status = :st, notes = :notes
             WHERE id = :id'
        );
        $upd->execute([
            ':sid'   => $sessionId,
            ':cit'   => $now,
            ':cip'   => $photoPath,
            ':lat'   => $lat,
            ':lng'   => $lng,
            ':st'    => $status,
            ':notes' => $notes !== '' ? $notes : null,
            ':id'    => (int) $existing['id'],
        ]);
        $attId = (int) $existing['id'];
    } else {
        $ins = $pdo->prepare(
            'INSERT INTO attendances
                (user_id, class_id, session_id, attendance_date, check_in_time, check_in_photo_path, check_in_lat, check_in_lng, status, notes, created_at)
             VALUES
                (:uid, :cid, :sid, :dt, :cit, :cip, :lat, :lng, :st, :notes, :now)'
        );
        $ins->execute([
            ':uid'   => (int) $user['id'],
            ':cid'   => $classId,
            ':sid'   => $sessionId,
            ':dt'    => $today,
            ':cit'   => $now,
            ':cip'   => $photoPath,
            ':lat'   => $lat,
            ':lng'   => $lng,
            ':st'    => $status,
            ':notes' => $notes !== '' ? $notes : null,
            ':now'   => $now,
        ]);
        $attId = (int) $pdo->lastInsertId();
    }

    logActivity($pdo, (int) $user['id'], 'murid', 'UPLOAD_FOTO', 'absensi', 'attendances', $attId,
        $user['full_name'] . ' mengunggah foto selfie Check-In via kamera WebRTC.',
        ['photo' => $photoPath, 'lat' => $lat, 'lng' => $lng]
    );
    logActivity($pdo, (int) $user['id'], 'murid', 'CREATE', 'absensi', 'attendances', $attId,
        $user['full_name'] . ' melakukan Check-In PKL (Status: ' . $status . ').',
        ['status' => $status, 'time' => $now]
    );

    jsonResponse([
        'success' => true,
        'message' => 'Check-In berhasil direkam (' . strtoupper($status) . ').',
        'data'    => ['id' => $attId, 'status' => $status, 'photo' => appUrl($photoPath), 'time' => $now],
    ]);
}

// Check-out flow
if (!$existing || empty($existing['check_in_time'])) {
    jsonResponse(['success' => false, 'message' => 'Anda belum melakukan Check-In hari ini.'], 400);
}
if (!empty($existing['check_out_time'])) {
    jsonResponse(['success' => false, 'message' => 'Anda sudah melakukan Check-Out hari ini.'], 409);
}

$attId = (int) $existing['id'];
$mergedNotes = $existing['notes'] ?? '';
if ($notes !== '') {
    $mergedNotes = $mergedNotes !== '' ? ($mergedNotes . ' | Pulang: ' . $notes) : $notes;
}

$upd = $pdo->prepare(
    'UPDATE attendances
     SET check_out_time = :cot, check_out_photo_path = :cop, check_out_lat = :lat, check_out_lng = :lng, notes = :notes
     WHERE id = :id'
);
$upd->execute([
    ':cot'   => $now,
    ':cop'   => $photoPath,
    ':lat'   => $lat,
    ':lng'   => $lng,
    ':notes' => $mergedNotes !== '' ? $mergedNotes : null,
    ':id'    => $attId,
]);

logActivity($pdo, (int) $user['id'], 'murid', 'UPLOAD_FOTO', 'absensi', 'attendances', $attId,
    $user['full_name'] . ' mengunggah foto selfie Check-Out via kamera WebRTC.',
    ['photo' => $photoPath, 'lat' => $lat, 'lng' => $lng]
);
logActivity($pdo, (int) $user['id'], 'murid', 'UPDATE', 'absensi', 'attendances', $attId,
    $user['full_name'] . ' melakukan Check-Out PKL.',
    ['time' => $now]
);

jsonResponse([
    'success' => true,
    'message' => 'Check-Out berhasil direkam. Selamat beristirahat!',
    'data'    => ['id' => $attId, 'photo' => appUrl($photoPath), 'time' => $now],
]);
