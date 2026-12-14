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

$leaveType = trim((string) ($_POST['leave_type'] ?? 'izin'));
if (!in_array($leaveType, ['izin', 'sakit', 'dispen'], true)) {
    jsonResponse(['success' => false, 'message' => 'Jenis izin tidak valid.'], 400);
}

$startDate = trim((string) ($_POST['start_date'] ?? ''));
$endDate = trim((string) ($_POST['end_date'] ?? ''));
$reason = trim((string) ($_POST['reason'] ?? ''));

if ($startDate === '' || $endDate === '' || $reason === '') {
    jsonResponse(['success' => false, 'message' => 'Tanggal dan alasan pengajuan izin wajib diisi.'], 422);
}

if ($endDate < $startDate) {
    jsonResponse(['success' => false, 'message' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.'], 422);
}

$classId = (int) ($user['class_id'] ?? 0);
if ($classId <= 0) {
    $classId = (int) ($pdo->query('SELECT id FROM classes ORDER BY id ASC LIMIT 1')->fetchColumn() ?: 0);
}

$upload = saveUploadedImage('attachment', 'leave', 'surat');
if (!$upload['ok']) {
    jsonResponse(['success' => false, 'message' => 'Lampiran foto surat: ' . $upload['error']], 422);
}

$ins = $pdo->prepare(
    'INSERT INTO leave_requests (user_id, class_id, leave_type, start_date, end_date, reason, attachment_path, status, created_at)
     VALUES (:uid, :cid, :type, :sd, :ed, :reason, :att, "pending", :now)'
);
$ins->execute([
    ':uid'    => (int) $user['id'],
    ':cid'    => $classId,
    ':type'   => $leaveType,
    ':sd'     => $startDate,
    ':ed'     => $endDate,
    ':reason' => $reason,
    ':att'    => $upload['path'],
    ':now'    => nowMicro(),
]);
$leaveId = (int) $pdo->lastInsertId();

logActivity($pdo, (int) $user['id'], 'murid', 'UPLOAD_FOTO', 'izin', 'leave_requests', $leaveId,
    $user['full_name'] . ' mengunggah lampiran foto surat ' . $leaveType . '.',
    ['attachment' => $upload['path']]
);
logActivity($pdo, (int) $user['id'], 'murid', 'CREATE', 'izin', 'leave_requests', $leaveId,
    $user['full_name'] . ' mengajukan permohonan ' . strtoupper($leaveType) . " ($startDate s/d $endDate).",
    ['leave_type' => $leaveType, 'start_date' => $startDate, 'end_date' => $endDate]
);

jsonResponse([
    'success' => true,
    'message' => 'Pengajuan izin berhasil dikirim dan menunggu verifikasi Guru Pembimbing.',
]);
