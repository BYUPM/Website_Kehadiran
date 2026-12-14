<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
}

$pdo = getPDO();
$user = requireApiRole($pdo, ['guru', 'admin']);
verifyCsrfOrFail($_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null));

$action = trim((string) ($_POST['action'] ?? 'open'));

if ($action === 'close') {
    $sessionId = (int) ($_POST['session_id'] ?? 0);
    if ($sessionId <= 0) {
        jsonResponse(['success' => false, 'message' => 'ID sesi tidak valid.'], 400);
    }

    $upd = $pdo->prepare("UPDATE attendance_sessions SET status = 'closed', closed_at = :now WHERE id = :id");
    $upd->execute([':now' => nowMicro(), ':id' => $sessionId]);

    logActivity($pdo, (int) $user['id'], $user['active_role'], 'UPDATE', 'sesi_kelas', 'attendance_sessions', $sessionId,
        $user['full_name'] . ' menutup sesi absensi kelas #' . $sessionId . '.'
    );

    jsonResponse(['success' => true, 'message' => 'Sesi absensi berhasil ditutup.']);
}

$classId = (int) ($_POST['class_id'] ?? 0);
$title = trim((string) ($_POST['title'] ?? ''));
$notes = trim((string) ($_POST['notes'] ?? ''));
$lat = isset($_POST['latitude']) && $_POST['latitude'] !== '' ? (float) $_POST['latitude'] : null;
$lng = isset($_POST['longitude']) && $_POST['longitude'] !== '' ? (float) $_POST['longitude'] : null;

if ($classId <= 0 || $title === '') {
    jsonResponse(['success' => false, 'message' => 'Kelas dan judul sesi absensi wajib diisi.'], 422);
}

$selfieUpload = saveUploadedImage('teacher_selfie', 'sessions', 'guru_selfie');
$hasSelfie = $selfieUpload['ok'];

$classDocPath = null;
$hasClassDoc = false;
if (isset($_FILES['class_doc_photo']) && $_FILES['class_doc_photo']['error'] !== UPLOAD_ERR_NO_FILE) {
    $docUpload = saveUploadedImage('class_doc_photo', 'sessions', 'kelas_doc');
    if (!$docUpload['ok']) {
        jsonResponse(['success' => false, 'message' => 'Foto dokumentasi kelas: ' . $docUpload['error']], 422);
    }
    $classDocPath = $docUpload['path'];
    $hasClassDoc = true;
}

if (!$hasSelfie && !$hasClassDoc) {
    jsonResponse([
        'success' => false,
        'message' => 'Guru wajib mengambil foto selfie kehadiran mengajar atau mengunggah foto dokumentasi kelas.',
    ], 422);
}

$selfiePath = $hasSelfie ? $selfieUpload['path'] : $classDocPath;
$now = nowMicro();

$ins = $pdo->prepare(
    'INSERT INTO attendance_sessions
        (teacher_id, class_id, session_date, title, teacher_selfie_path, class_doc_photo_path, latitude, longitude, notes, status, opened_at)
     VALUES
        (:tid, :cid, :dt, :title, :selfie, :doc, :lat, :lng, :notes, "open", :now)'
);
$ins->execute([
    ':tid'    => (int) $user['id'],
    ':cid'    => $classId,
    ':dt'     => date('Y-m-d'),
    ':title'  => $title,
    ':selfie' => $selfiePath,
    ':doc'    => $classDocPath,
    ':lat'    => $lat,
    ':lng'    => $lng,
    ':notes'  => $notes !== '' ? $notes : null,
    ':now'    => $now,
]);
$sessionId = (int) $pdo->lastInsertId();

logActivity($pdo, (int) $user['id'], $user['active_role'], 'UPLOAD_FOTO', 'sesi_kelas', 'attendance_sessions', $sessionId,
    $user['full_name'] . ' mengunggah foto selfie mengajar' . ($hasClassDoc ? ' & dokumentasi kondisi kelas.' : '.'),
    ['selfie' => $selfiePath, 'class_doc' => $classDocPath]
);
logActivity($pdo, (int) $user['id'], $user['active_role'], 'CREATE', 'sesi_kelas', 'attendance_sessions', $sessionId,
    'Membuka sesi absensi: ' . $title,
    ['class_id' => $classId]
);

jsonResponse([
    'success' => true,
    'message' => 'Sesi absensi kelas berhasil dibuka dengan bukti foto.',
]);
