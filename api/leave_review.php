<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
}

$pdo = getPDO();
$user = requireApiRole($pdo, ['guru', 'admin']);

$input = json_decode(file_get_contents('php://input') ?: '{}', true);
if (!is_array($input) || empty($input)) {
    $input = $_POST;
}

verifyCsrfOrFail($input['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null));

$leaveId = (int) ($input['leave_id'] ?? 0);
$decision = trim((string) ($input['decision'] ?? ''));
$reviewNote = trim((string) ($input['review_note'] ?? ''));

if ($leaveId <= 0 || !in_array($decision, ['approved', 'rejected'], true)) {
    jsonResponse(['success' => false, 'message' => 'Data keputusan verifikasi tidak valid.'], 422);
}

$stmt = $pdo->prepare(
    'SELECT lr.*, u.full_name AS student_name
     FROM leave_requests lr
     JOIN users u ON u.id = lr.user_id
     WHERE lr.id = :id LIMIT 1'
);
$stmt->execute([':id' => $leaveId]);
$leave = $stmt->fetch();

if (!$leave) {
    jsonResponse(['success' => false, 'message' => 'Pengajuan izin tidak ditemukan.'], 404);
}

$now = nowMicro();
$upd = $pdo->prepare(
    'UPDATE leave_requests
     SET status = :st, reviewed_by = :rb, reviewed_at = :ra, review_note = :rn
     WHERE id = :id'
);
$upd->execute([
    ':st' => $decision,
    ':rb' => (int) $user['id'],
    ':ra' => $now,
    ':rn' => $reviewNote !== '' ? $reviewNote : ($decision === 'approved' ? 'Disetujui pembimbing.' : 'Ditolak pembimbing.'),
    ':id' => $leaveId,
]);

// If approved, automatically mark attendance status for dates in range if no check-in exists
if ($decision === 'approved') {
    $attStatus = $leave['leave_type'] === 'sakit' ? 'sakit' : 'izin';
    $period = new DatePeriod(
        new DateTimeImmutable($leave['start_date']),
        new DateInterval('P1D'),
        (new DateTimeImmutable($leave['end_date']))->modify('+1 day')
    );

    $checkStmt = $pdo->prepare('SELECT id FROM attendances WHERE user_id = :uid AND attendance_date = :dt LIMIT 1');
    $insAtt = $pdo->prepare(
        'INSERT INTO attendances (user_id, class_id, attendance_date, status, notes, created_at)
         VALUES (:uid, :cid, :dt, :st, :notes, :now)'
    );

    foreach ($period as $day) {
        $dtStr = $day->format('Y-m-d');
        $checkStmt->execute([':uid' => (int) $leave['user_id'], ':dt' => $dtStr]);
        if (!$checkStmt->fetchColumn()) {
            $insAtt->execute([
                ':uid'   => (int) $leave['user_id'],
                ':cid'   => (int) $leave['class_id'],
                ':dt'    => $dtStr,
                ':st'    => $attStatus,
                ':notes' => 'Izin disetujui: ' . $leave['reason'],
                ':now'   => $now,
            ]);
        }
    }
}

$verb = $decision === 'approved' ? 'menyetujui (approved)' : 'menolak (rejected)';
logActivity($pdo, (int) $user['id'], $user['active_role'], 'UPDATE', 'izin', 'leave_requests', $leaveId,
    $user['full_name'] . " $verb pengajuan izin " . $leave['student_name'] . '.',
    ['decision' => $decision, 'review_note' => $reviewNote]
);

jsonResponse([
    'success' => true,
    'message' => 'Pengajuan izin berhasil ' . ($decision === 'approved' ? 'disetujui.' : 'ditolak.'),
]);
