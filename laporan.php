<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pdo = getPDO();
$user = requireAuth($pdo);
$role = (string) ($user['active_role'] ?? '');
$userId = (int) ($user['id'] ?? 0);
if (!in_array($role, ['murid', 'guru', 'admin'], true)) {
    http_response_code(403);
    exit('Role tidak memiliki akses laporan.');
}

function reportEscape($value): string
{
    return htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
}

$today = date('Y-m-d');
$from = (string) ($_GET['from'] ?? date('Y-m-01'));
$to = (string) ($_GET['to'] ?? $today);
$printMode = (($_GET['cetak'] ?? '') === '1');
$dateValid = static function (string $date): bool {
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    return $d !== false && $d->format('Y-m-d') === $date;
};
if (!$dateValid($from) || !$dateValid($to) || $from > $to) {
    http_response_code(422);
    exit('Rentang tanggal tidak valid.');
}

$attendanceParams = $leaveParams = $activityParams = $authParams = [':from' => $from, ':to' => $to];
$whereAttendance = 'a.attendance_date BETWEEN :from AND :to';
$whereLeave = 'lr.start_date <= :to AND lr.end_date >= :from';
$whereActivity = 'DATE(al.created_at) BETWEEN :from AND :to';
$whereAuth = 'DATE(arl.created_at) BETWEEN :from AND :to';

if ($role === 'murid') {
    $whereAttendance .= ' AND a.user_id = :uid';
    $whereLeave .= ' AND lr.user_id = :uid';
    $whereActivity .= ' AND al.user_id = :uid';
    $whereAuth .= ' AND arl.user_id = :uid';
    $attendanceParams[':uid'] = $leaveParams[':uid'] = $activityParams[':uid'] = $authParams[':uid'] = $userId;
} elseif ($role === 'guru') {
    $whereAttendance .= ' AND a.class_id IN (SELECT tc.class_id FROM teacher_classes tc WHERE tc.teacher_id = :teacher_att)';
    $whereLeave .= ' AND lr.class_id IN (SELECT tc.class_id FROM teacher_classes tc WHERE tc.teacher_id = :teacher_leave)';
    $whereActivity .= " AND (
        al.user_id = :teacher_actor
        OR (al.target_table = 'attendances' AND al.target_id IN (
            SELECT ax.id FROM attendances ax WHERE ax.class_id IN (SELECT tc.class_id FROM teacher_classes tc WHERE tc.teacher_id = :teacher_att_log)
        ))
        OR (al.target_table = 'leave_requests' AND al.target_id IN (
            SELECT lx.id FROM leave_requests lx WHERE lx.class_id IN (SELECT tc.class_id FROM teacher_classes tc WHERE tc.teacher_id = :teacher_leave_log)
        ))
        OR (al.target_table = 'attendance_sessions' AND al.target_id IN (
            SELECT sx.id FROM attendance_sessions sx WHERE sx.class_id IN (SELECT tc.class_id FROM teacher_classes tc WHERE tc.teacher_id = :teacher_session_log)
        ))
    )";
    $whereAuth .= " AND (arl.user_id = :teacher_auth_actor OR arl.user_id IN (
        SELECT u2.id FROM users u2 WHERE u2.class_id IN (SELECT tc.class_id FROM teacher_classes tc WHERE tc.teacher_id = :teacher_auth_class)
    ))";
    $attendanceParams[':teacher_att'] = $userId;
    $leaveParams[':teacher_leave'] = $userId;
    $activityParams[':teacher_actor'] = $userId;
    $activityParams[':teacher_att_log'] = $userId;
    $activityParams[':teacher_leave_log'] = $userId;
    $activityParams[':teacher_session_log'] = $userId;
    $authParams[':teacher_auth_actor'] = $userId;
    $authParams[':teacher_auth_class'] = $userId;
}

$attendanceStmt = $pdo->prepare(
    "SELECT a.attendance_date, u.full_name, u.nis_nip, c.name AS class_name,
            a.check_in_time, a.check_out_time, a.status, a.notes
     FROM attendances a
     JOIN users u ON u.id = a.user_id
     LEFT JOIN classes c ON c.id = a.class_id
     WHERE $whereAttendance
     ORDER BY a.attendance_date DESC, u.full_name ASC"
);
$attendanceStmt->execute($attendanceParams);
$attendanceRows = $attendanceStmt->fetchAll(PDO::FETCH_ASSOC);

$leaveStmt = $pdo->prepare(
    "SELECT lr.start_date, lr.end_date, lr.leave_type, lr.status, lr.reason,
            lr.reviewed_at, u.full_name, u.nis_nip, c.name AS class_name,
            reviewer.full_name AS reviewer_name
     FROM leave_requests lr
     JOIN users u ON u.id = lr.user_id
     LEFT JOIN classes c ON c.id = lr.class_id
     LEFT JOIN users reviewer ON reviewer.id = lr.reviewed_by
     WHERE $whereLeave
     ORDER BY lr.created_at DESC"
);
$leaveStmt->execute($leaveParams);
$leaveRows = $leaveStmt->fetchAll(PDO::FETCH_ASSOC);

$activityStmt = $pdo->prepare(
    "SELECT al.created_at, al.active_role, al.action_type, al.module,
            al.description, u.full_name, u.username
     FROM activity_logs al
     LEFT JOIN users u ON u.id = al.user_id
     WHERE $whereActivity
     ORDER BY al.created_at DESC"
);
$activityStmt->execute($activityParams);
$activityRows = $activityStmt->fetchAll(PDO::FETCH_ASSOC);

$authStmt = $pdo->prepare(
    "SELECT arl.created_at, arl.username_attempted, arl.event_type,
            arl.role_before, arl.role_after, arl.device_summary,
            arl.ip_address, u.full_name
     FROM auth_role_logs arl
     LEFT JOIN users u ON u.id = arl.user_id
     WHERE $whereAuth
     ORDER BY arl.created_at DESC"
);
$authStmt->execute($authParams);
$authRows = $authStmt->fetchAll(PDO::FETCH_ASSOC);

$statusCounts = ['hadir' => 0, 'telat' => 0, 'izin' => 0, 'sakit' => 0, 'alpha' => 0];
foreach ($attendanceRows as $row) {
    $status = (string) $row['status'];
    if (isset($statusCounts[$status])) $statusCounts[$status]++;
}
$roleLabel = ['murid' => 'Murid', 'guru' => 'Guru', 'admin' => 'Administrator'][$role];
$generatedAt = date('d-m-Y H:i:s');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Laporan PKL Hadir+ - <?= reportEscape($from) ?> s/d <?= reportEscape($to) ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<style>
body{font-family:Arial,sans-serif}.report-table{width:100%;border-collapse:collapse;font-size:11px}.report-table th,.report-table td{border:1px solid #cbd5e1;padding:7px;text-align:left;vertical-align:top}.report-table th{background:#eff6ff;color:#1e3a8a}.section{break-inside:avoid;margin-top:24px}.muted{color:#64748b}
@media print{.no-print{display:none!important}body{background:#fff!important}.print-wrap{max-width:none!important;padding:0!important}.section{break-inside:auto}.report-table thead{display:table-header-group}.report-table tr{break-inside:avoid} @page{size:A4 landscape;margin:12mm}}
</style>
</head>
<body class="bg-slate-100 text-slate-800">
<?php if (!$printMode): ?>
<div class="no-print max-w-3xl mx-auto px-4 py-10">
  <a href="<?= reportEscape(appUrl('dashboard.php')) ?>" class="text-sm font-semibold text-blue-700">&larr; Kembali ke Dashboard</a>
  <div class="mt-5 rounded-3xl bg-white p-6 sm:p-8 shadow-sm border border-slate-200">
    <div class="text-xs font-bold uppercase tracking-widest text-blue-600">PKL Hadir+</div>
    <h1 class="mt-2 text-2xl font-extrabold">Laporan &amp; Riwayat Aktivitas</h1>
    <p class="mt-2 text-sm text-slate-500">Laporan mencakup rekap absensi, pengajuan izin, log aktivitas, serta riwayat login sesuai hak akses <?= reportEscape($roleLabel) ?>.</p>
    <form method="get" class="mt-6 grid sm:grid-cols-2 gap-4">
      <input type="hidden" name="cetak" value="1">
      <div><label for="from" class="block text-sm font-semibold mb-1">Tanggal awal</label><input id="from" name="from" type="date" value="<?= reportEscape($from) ?>" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5"></div>
      <div><label for="to" class="block text-sm font-semibold mb-1">Tanggal akhir</label><input id="to" name="to" type="date" value="<?= reportEscape($to) ?>" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5"></div>
      <div class="sm:col-span-2"><button class="w-full rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold py-3">Buat PDF / Cetak Laporan</button></div>
    </form>
    <div class="mt-4 rounded-xl bg-blue-50 border border-blue-100 p-4 text-sm text-blue-900">Setelah laporan terbuka, pilih <b>Print / Simpan PDF</b>, lalu pilih <b>Save as PDF</b> pada dialog cetak browser.</div>
  </div>
</div>
<?php else: ?>
<main class="print-wrap max-w-screen-2xl mx-auto p-6 bg-white">
  <div class="no-print flex justify-end gap-2 mb-5">
    <button onclick="window.print()" class="rounded-xl bg-blue-600 text-white font-bold px-5 py-2.5">Print / Simpan PDF</button>
    <a href="<?= reportEscape(appUrl('laporan.php?from=' . rawurlencode($from) . '&to=' . rawurlencode($to))) ?>" class="rounded-xl bg-slate-100 px-5 py-2.5 font-bold">Ubah Filter</a>
  </div>
  <header class="border-b-2 border-blue-700 pb-4">
    <div class="text-sm font-bold tracking-widest text-blue-700">PKL HADIR+</div>
    <h1 class="text-2xl font-extrabold mt-1">Laporan Absensi &amp; Audit Aktivitas</h1>
    <div class="mt-2 text-sm">Periode: <b><?= reportEscape(date('d-m-Y', strtotime($from))) ?></b> sampai <b><?= reportEscape(date('d-m-Y', strtotime($to))) ?></b></div>
    <div class="mt-1 text-xs muted">Dicetak oleh: <?= reportEscape($user['full_name'] ?? '') ?> (<?= reportEscape($roleLabel) ?>) · Dibuat: <?= reportEscape($generatedAt) ?></div>
  </header>
  <section class="section">
    <h2 class="font-extrabold text-lg mb-3">1. Ringkasan Kehadiran</h2>
    <div class="grid grid-cols-5 gap-2">
      <?php foreach (['hadir'=>'Hadir','telat'=>'Terlambat','izin'=>'Izin','sakit'=>'Sakit','alpha'=>'Alpha'] as $key=>$label): ?>
      <div class="rounded-lg border border-slate-200 p-3"><div class="text-xs muted"><?= reportEscape($label) ?></div><div class="text-xl font-extrabold"><?= (int) $statusCounts[$key] ?></div></div>
      <?php endforeach; ?>
    </div>
  </section>
  <section class="section">
    <h2 class="font-extrabold text-lg mb-3">2. Detail Absensi</h2>
    <table class="report-table"><thead><tr><th>Tanggal</th><th>Nama</th><th>NIS/NIP</th><th>Kelas</th><th>Check-In</th><th>Check-Out</th><th>Status</th><th>Catatan</th></tr></thead><tbody>
    <?php if (!$attendanceRows): ?><tr><td colspan="8">Tidak ada data absensi pada periode ini.</td></tr><?php endif; ?>
    <?php foreach ($attendanceRows as $r): ?><tr><td><?= reportEscape($r['attendance_date']) ?></td><td><?= reportEscape($r['full_name']) ?></td><td><?= reportEscape($r['nis_nip']) ?></td><td><?= reportEscape($r['class_name']) ?></td><td><?= reportEscape($r['check_in_time']) ?></td><td><?= reportEscape($r['check_out_time']) ?></td><td><?= reportEscape(strtoupper($r['status'])) ?></td><td><?= reportEscape($r['notes']) ?></td></tr><?php endforeach; ?>
    </tbody></table>
  </section>
  <section class="section">
    <h2 class="font-extrabold text-lg mb-3">3. Riwayat Pengajuan Izin</h2>
    <table class="report-table"><thead><tr><th>Nama</th><th>Kelas</th><th>Jenis</th><th>Periode Izin</th><th>Status</th><th>Diverifikasi Oleh</th><th>Alasan</th><th>Catatan Verifikasi</th></tr></thead><tbody>
    <?php if (!$leaveRows): ?><tr><td colspan="8">Tidak ada pengajuan izin pada periode ini.</td></tr><?php endif; ?>
    <?php foreach ($leaveRows as $r): ?><tr><td><?= reportEscape($r['full_name']) ?><br><span class="muted"><?= reportEscape($r['nis_nip']) ?></span></td><td><?= reportEscape($r['class_name']) ?></td><td><?= reportEscape(strtoupper($r['leave_type'])) ?></td><td><?= reportEscape($r['start_date']) ?> s/d <?= reportEscape($r['end_date']) ?></td><td><?= reportEscape(strtoupper($r['status'])) ?></td><td><?= reportEscape($r['reviewer_name']) ?><br><span class="muted"><?= reportEscape($r['reviewed_at']) ?></span></td><td><?= reportEscape($r['reason']) ?></td><td><?= reportEscape($r['review_note'] ?? '-') ?></td></tr><?php endforeach; ?>
    </tbody></table>
  </section>
  <section class="section">
    <h2 class="font-extrabold text-lg mb-3">4. Log Aktivitas Sistem</h2>
    <table class="report-table"><thead><tr><th>Waktu</th><th>Pengguna</th><th>Role</th><th>Aksi</th><th>Modul</th><th>Deskripsi</th></tr></thead><tbody>
    <?php if (!$activityRows): ?><tr><td colspan="6">Tidak ada log aktivitas pada periode ini.</td></tr><?php endif; ?>
    <?php foreach ($activityRows as $r): ?><tr><td><?= reportEscape($r['created_at']) ?></td><td><?= reportEscape($r['full_name'] ?: $r['username']) ?></td><td><?= reportEscape($r['active_role']) ?></td><td><?= reportEscape($r['action_type']) ?></td><td><?= reportEscape($r['module']) ?></td><td><?= reportEscape($r['description']) ?></td></tr><?php endforeach; ?>
    </tbody></table>
  </section>
  <section class="section">
    <h2 class="font-extrabold text-lg mb-3">5. Riwayat Login &amp; Perpindahan Role</h2>
    <table class="report-table"><thead><tr><th>Waktu</th><th>Nama / Username</th><th>Peristiwa</th><th>Role Sebelumnya</th><th>Role Berikutnya</th><th>Perangkat</th><th>IP</th></tr></thead><tbody>
    <?php if (!$authRows): ?><tr><td colspan="7">Tidak ada riwayat autentikasi pada periode ini.</td></tr><?php endif; ?>
    <?php foreach ($authRows as $r): ?><tr><td><?= reportEscape($r['created_at']) ?></td><td><?= reportEscape($r['full_name'] ?: $r['username_attempted']) ?></td><td><?= reportEscape($r['event_type']) ?></td><td><?= reportEscape($r['role_before']) ?></td><td><?= reportEscape($r['role_after']) ?></td><td><?= reportEscape($r['device_summary']) ?></td><td><?= reportEscape($r['ip_address']) ?></td></tr><?php endforeach; ?>
    </tbody></table>
  </section>
  <footer class="mt-8 border-t border-slate-300 pt-3 text-xs muted">Dokumen dihasilkan oleh PKL Hadir+. Data ditampilkan sesuai kewenangan akun yang sedang aktif.</footer>
</main>
<script>window.addEventListener('load',()=>setTimeout(()=>window.print(),350));</script>
<?php endif; ?>
</body>
</html>
