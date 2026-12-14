<?php
declare(strict_types=1);

// Variables available from dashboard.php: $pdo, $user, $csrf
$uid = (int) $user['id'];
$today = date('Y-m-d');

// Classes managed by this teacher (fallback to all classes if none explicitly mapped, e.g., admin switching to guru)
$clsStmt = $pdo->prepare(
    'SELECT c.* FROM classes c
     JOIN teacher_classes tc ON tc.class_id = c.id
     WHERE tc.teacher_id = :tid
     ORDER BY c.name ASC'
);
$clsStmt->execute([':tid' => $uid]);
$managedClasses = $clsStmt->fetchAll();

if (empty($managedClasses)) {
    $managedClasses = $pdo->query('SELECT * FROM classes ORDER BY name ASC')->fetchAll();
}

$classIds = array_map(static fn ($c) => (int) $c['id'], $managedClasses);
$inClause = implode(',', $classIds ?: [0]);

// Summary counts for managed classes today
$todayCountStmt = $pdo->query(
    "SELECT
        SUM(status = 'hadir') AS hadir_cnt,
        SUM(status = 'telat') AS telat_cnt
     FROM attendances
     WHERE attendance_date = '$today' AND class_id IN ($inClause)"
);
$todayCounts = $todayCountStmt->fetch() ?: ['hadir_cnt' => 0, 'telat_cnt' => 0];

$pendingLeaveCnt = (int) $pdo->query(
    "SELECT COUNT(*) FROM leave_requests WHERE status = 'pending' AND class_id IN ($inClause)"
)->fetchColumn();

$studentCount = (int) $pdo->query(
    "SELECT COUNT(DISTINCT u.id) FROM users u
     JOIN user_roles ur ON ur.user_id = u.id AND ur.role = 'murid'
     WHERE u.class_id IN ($inClause)"
)->fetchColumn();

// Recent teacher sessions
$sessions = $pdo->query(
    "SELECT s.*, c.name AS class_name, u.full_name AS teacher_name
     FROM attendance_sessions s
     JOIN classes c ON c.id = s.class_id
     JOIN users u ON u.id = s.teacher_id
     WHERE s.class_id IN ($inClause)
     ORDER BY s.opened_at DESC
     LIMIT 15"
)->fetchAll();

// Recent attendance recap in managed classes
$recapRows = $pdo->query(
    "SELECT a.*, u.full_name, u.nis_nip, c.name AS class_name
     FROM attendances a
     JOIN users u ON u.id = a.user_id
     JOIN classes c ON c.id = a.class_id
     WHERE a.class_id IN ($inClause)
     ORDER BY a.attendance_date DESC, a.check_in_time DESC
     LIMIT 40"
)->fetchAll();

// Leave requests in managed classes
$leaveRows = $pdo->query(
    "SELECT lr.*, u.full_name AS student_name, u.nis_nip, c.name AS class_name, r.full_name AS reviewer_name
     FROM leave_requests lr
     JOIN users u ON u.id = lr.user_id
     JOIN classes c ON c.id = lr.class_id
     LEFT JOIN users r ON r.id = lr.reviewed_by
     WHERE lr.class_id IN ($inClause)
     ORDER BY FIELD(lr.status, 'pending', 'approved', 'rejected'), lr.created_at DESC
     LIMIT 40"
)->fetchAll();

// Activity logs of students in managed classes
$studentLogs = $pdo->query(
    "SELECT al.*, u.full_name, u.username
     FROM activity_logs al
     JOIN users u ON u.id = al.user_id
     WHERE u.class_id IN ($inClause) AND al.active_role = 'murid'
     ORDER BY al.created_at DESC
     LIMIT 50"
)->fetchAll();
?>

<!-- TAB 1: BERANDA GURU -->
<section data-tab-panel="home" class="space-y-5">
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
            <div class="text-[11px] font-semibold text-slate-400">Siswa Binaan</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1"><?= $studentCount ?></div>
            <div class="text-[10px] text-slate-400"><?= count($managedClasses) ?> kelas aktif</div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
            <div class="text-[11px] font-semibold text-slate-400">Hadir Hari Ini</div>
            <div class="text-2xl font-extrabold text-emerald-600 mt-1"><?= (int) ($todayCounts['hadir_cnt'] ?? 0) ?></div>
            <div class="text-[10px] text-slate-400">Tepat waktu</div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
            <div class="text-[11px] font-semibold text-slate-400">Terlambat</div>
            <div class="text-2xl font-extrabold text-amber-500 mt-1"><?= (int) ($todayCounts['telat_cnt'] ?? 0) ?></div>
            <div class="text-[10px] text-slate-400">Hari ini</div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
            <div class="text-[11px] font-semibold text-slate-400">Izin Pending</div>
            <div class="text-2xl font-extrabold text-rose-600 mt-1"><?= $pendingLeaveCnt ?></div>
            <div class="text-[10px] text-slate-400">Butuh verifikasi</div>
        </div>
    </div>

    <!-- Action Banner -->
    <div class="rounded-3xl bg-gradient-to-r from-emerald-600 to-teal-600 text-white p-5 sm:p-6 shadow-lg shadow-emerald-600/20 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-lg sm:text-xl font-extrabold">Buka Sesi Absensi &amp; Monitoring PKL</h2>
            <p class="text-xs sm:text-sm text-emerald-50 mt-1">Ambil foto selfie mengajar atau unggah dokumentasi kondisi kelas saat memulai sesi.</p>
        </div>
        <button type="button" onclick="activateTab('sesi')" class="shrink-0 px-5 py-3 rounded-2xl bg-white text-emerald-700 font-extrabold text-sm shadow hover:bg-emerald-50 transition">
            + Buka Sesi Kelas
        </button>
    </div>

    <!-- Rekap Absensi Terbaru dengan Thumbnail Modal -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-base font-extrabold text-slate-900">Rekap Kehadiran Siswa Terbaru</h3>
            <button type="button" onclick="activateTab('galeri')" class="text-xs font-bold text-blue-600 hover:underline">Lihat Galeri &rarr;</button>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="text-[11px] uppercase text-slate-400 border-b border-slate-100">
                    <tr>
                        <th class="py-2.5 pr-3">Siswa</th>
                        <th class="py-2.5 pr-3">Kelas</th>
                        <th class="py-2.5 pr-3">Tanggal</th>
                        <th class="py-2.5 pr-3">Status</th>
                        <th class="py-2.5 pr-3">Jam In/Out</th>
                        <th class="py-2.5">Foto Bukti</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach (array_slice($recapRows, 0, 12) as $row): ?>
                        <?php
                        $badge = match ($row['status']) {
                            'hadir' => 'bg-emerald-100 text-emerald-700',
                            'telat' => 'bg-amber-100 text-amber-700',
                            'sakit' => 'bg-rose-100 text-rose-700',
                            'izin'  => 'bg-blue-100 text-blue-700',
                            default => 'bg-slate-100 text-slate-600',
                        };
                        ?>
                        <tr>
                            <td class="py-3 pr-3 font-bold text-slate-800 whitespace-nowrap">
                                <?= e($row['full_name']) ?>
                                <div class="text-[10px] font-normal text-slate-400"><?= e($row['nis_nip']) ?></div>
                            </td>
                            <td class="py-3 pr-3 whitespace-nowrap text-slate-600"><?= e($row['class_name']) ?></td>
                            <td class="py-3 pr-3 whitespace-nowrap text-slate-600"><?= e($row['attendance_date']) ?></td>
                            <td class="py-3 pr-3">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase <?= e($badge) ?>"><?= e($row['status']) ?></span>
                            </td>
                            <td class="py-3 pr-3 whitespace-nowrap text-slate-600">
                                <?= $row['check_in_time'] ? e(substr((string) $row['check_in_time'], 11, 5)) : '-' ?>
                                /
                                <?= $row['check_out_time'] ? e(substr((string) $row['check_out_time'], 11, 5)) : '-' ?>
                            </td>
                            <td class="py-3">
                                <div class="flex items-center gap-1.5">
                                    <?php if (!empty($row['check_in_photo_path'])): ?>
                                        <button type="button" onclick="openImageModal('<?= e(appUrl($row['check_in_photo_path'])) ?>', 'Selfie Masuk — <?= e($row['full_name']) ?>', '<?= e($row['attendance_date']) ?>', '<?= e((string) $row['check_in_lat']) ?>', '<?= e((string) $row['check_in_lng']) ?>')" class="w-10 h-10 rounded-xl overflow-hidden border border-slate-200 hover:ring-2 hover:ring-blue-500 transition">
                                            <img src="<?= e(appUrl($row['check_in_photo_path'])) ?>" alt="Selfie In" class="w-full h-full object-cover">
                                        </button>
                                    <?php endif; ?>
                                    <?php if (!empty($row['check_out_photo_path'])): ?>
                                        <button type="button" onclick="openImageModal('<?= e(appUrl($row['check_out_photo_path'])) ?>', 'Selfie Pulang — <?= e($row['full_name']) ?>', '<?= e($row['attendance_date']) ?>', '<?= e((string) $row['check_out_lat']) ?>', '<?= e((string) $row['check_out_lng']) ?>')" class="w-10 h-10 rounded-xl overflow-hidden border border-emerald-200 hover:ring-2 hover:ring-emerald-500 transition">
                                            <img src="<?= e(appUrl($row['check_out_photo_path'])) ?>" alt="Selfie Out" class="w-full h-full object-cover">
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<!-- TAB 2: BUKA SESI ABSEN GURU (WEBRTC SELFIE + DOKUMENTASI KELAS) -->
<section data-tab-panel="sesi" class="hidden space-y-5">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 sm:p-6">
            <h2 class="text-lg font-extrabold text-slate-900">Buka Sesi Absensi Mengajar</h2>
            <p class="text-xs text-slate-500 mb-4">Ambil selfie mengajar langsung via WebRTC dan/atau unggah dokumentasi kondisi kelas.</p>

            <form id="teacherSessionForm" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="latitude" id="guruLat">
                <input type="hidden" name="longitude" id="guruLng">

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih Kelas</label>
                    <select name="class_id" required class="w-full rounded-2xl border border-slate-200 px-3.5 py-2.5 text-sm bg-white focus:border-emerald-500 outline-none">
                        <?php foreach ($managedClasses as $cls): ?>
                            <option value="<?= (int) $cls['id'] ?>"><?= e($cls['name']) ?> (<?= e($cls['code']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Judul Sesi / Agenda Monitoring</label>
                    <input type="text" name="title" required placeholder="Contoh: Monitoring PKL Pagi - XII RPL 1" class="w-full rounded-2xl border border-slate-200 px-4 py-2.5 text-sm focus:border-emerald-500 outline-none">
                </div>

                <!-- WebRTC Camera Widget Guru -->
                <div class="rounded-2xl overflow-hidden bg-slate-950 relative border border-slate-800">
                    <div class="aspect-[4/3] w-full relative flex items-center justify-center">
                        <video id="guruVideo" autoplay playsinline muted class="w-full h-full object-cover"></video>
                        <img id="guruPhotoPreview" alt="Selfie Guru" class="hidden w-full h-full object-cover">
                        <div id="guruCamPlaceholder" class="absolute inset-0 flex flex-col items-center justify-center text-slate-400 p-4 text-center">
                            <span class="text-xs font-medium">Klik "Aktifkan Kamera" untuk Selfie Kehadiran Mengajar</span>
                        </div>
                    </div>
                    <div class="p-3 bg-slate-900 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <button type="button" id="btnStartGuruCam" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">Aktifkan Kamera</button>
                            <button type="button" id="btnSwitchGuruCam" class="hidden px-3 py-2 rounded-xl bg-slate-700 hover:bg-slate-600 text-white text-xs font-semibold transition">Putar</button>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" id="btnCaptureGuruCam" class="hidden px-4 py-2 rounded-xl bg-blue-500 hover:bg-blue-600 text-white text-xs font-extrabold transition">Ambil Selfie</button>
                            <button type="button" id="btnRetakeGuruCam" class="hidden px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold transition">Ulangi</button>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Foto Dokumentasi Kondisi Kelas (Opsional / Alternatif Upload)</label>
                    <input type="file" name="class_doc_photo" id="classDocInput" accept="image/jpeg,image/png,image/webp" capture="environment" class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 border border-dashed border-slate-300 rounded-2xl p-2">
                    <img id="classDocPreview" alt="Preview Kelas" class="hidden mt-2 max-h-36 rounded-xl border border-slate-200 object-contain">
                </div>

                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-3 flex items-center justify-between text-xs">
                    <span id="guruGeoText" class="text-slate-500 truncate">Koordinat lokasi belum terdeteksi</span>
                    <button type="button" onclick="detectGeoLocation('guruLat', 'guruLng', 'guruGeoText')" class="font-bold text-emerald-700 hover:underline shrink-0 ml-2">Deteksi GPS</button>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Catatan Kondisi Kelas</label>
                    <textarea name="notes" rows="2" placeholder="Catatan singkat pembukaan sesi..." class="w-full rounded-2xl border border-slate-200 px-4 py-2.5 text-sm focus:border-emerald-500 outline-none"></textarea>
                </div>

                <button type="submit" class="w-full py-3.5 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-sm shadow-lg shadow-emerald-600/25 transition">
                    Simpan &amp; Buka Sesi Absensi
                </button>
            </form>
        </div>

        <!-- Daftar Sesi Guru -->
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 sm:p-6">
            <h3 class="text-base font-extrabold text-slate-900 mb-3">Riwayat Sesi Dibuka</h3>
            <div class="space-y-3">
                <?php foreach ($sessions as $ses): ?>
                    <div class="p-3.5 rounded-2xl border border-slate-200/80 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="text-xs font-extrabold text-slate-900"><?= e($ses['title']) ?></div>
                                <div class="text-[11px] text-slate-500"><?= e($ses['class_name']) ?> • <?= e($ses['session_date']) ?> (<?= e(substr((string) $ses['opened_at'], 11, 5)) ?>)</div>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase <?= $ses['status'] === 'open' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' ?>">
                                <?= e($ses['status']) ?>
                            </span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <button type="button" onclick="openImageModal('<?= e(appUrl($ses['teacher_selfie_path'])) ?>', 'Selfie Guru Mengajar', '<?= e($ses['title']) ?>', '<?= e((string) $ses['latitude']) ?>', '<?= e((string) $ses['longitude']) ?>')" class="w-12 h-12 rounded-xl overflow-hidden border border-slate-200 hover:ring-2 hover:ring-emerald-500">
                                    <img src="<?= e(appUrl($ses['teacher_selfie_path'])) ?>" alt="Guru" class="w-full h-full object-cover">
                                </button>
                                <?php if (!empty($ses['class_doc_photo_path'])): ?>
                                    <button type="button" onclick="openImageModal('<?= e(appUrl($ses['class_doc_photo_path'])) ?>', 'Dokumentasi Kondisi Kelas', '<?= e($ses['title']) ?>')" class="w-12 h-12 rounded-xl overflow-hidden border border-slate-200 hover:ring-2 hover:ring-teal-500">
                                        <img src="<?= e(appUrl($ses['class_doc_photo_path'])) ?>" alt="Kelas" class="w-full h-full object-cover">
                                    </button>
                                <?php endif; ?>
                            </div>
                            <?php if ($ses['status'] === 'open'): ?>
                                <button type="button" onclick="closeTeacherSession(<?= (int) $ses['id'] ?>)" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-rose-50 hover:text-rose-600 text-slate-700 text-[11px] font-bold transition">
                                    Tutup Sesi
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<!-- TAB 3: VERIFIKASI IZIN SISWA -->
<section data-tab-panel="verifikasi" class="hidden space-y-5">
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5">
        <h2 class="text-base font-extrabold text-slate-900 mb-1">Verifikasi Pengajuan Izin &amp; Surat Dokter</h2>
        <p class="text-xs text-slate-500 mb-4">Klik thumbnail surat untuk memeriksa keaslian lampiran sebelum menyetujui atau menolak.</p>

        <div class="space-y-3">
            <?php if (empty($leaveRows)): ?>
                <p class="text-xs text-slate-500 py-6 text-center">Belum ada pengajuan izin dari siswa.</p>
            <?php else: ?>
                <?php foreach ($leaveRows as $lv): ?>
                    <?php
                    $lvBadge = match ($lv['status']) {
                        'approved' => 'bg-emerald-100 text-emerald-700',
                        'rejected' => 'bg-rose-100 text-rose-700',
                        default    => 'bg-amber-100 text-amber-700',
                    };
                    ?>
                    <div class="p-4 rounded-2xl border border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-start gap-3.5">
                            <button type="button" onclick="openImageModal('<?= e(appUrl($lv['attachment_path'])) ?>', 'Surat <?= e(strtoupper($lv['leave_type'])) ?> — <?= e($lv['student_name']) ?>', '<?= e($lv['start_date']) ?> s/d <?= e($lv['end_date']) ?>')" class="w-16 h-16 rounded-2xl overflow-hidden border border-slate-200 shrink-0 hover:ring-2 hover:ring-blue-500 transition">
                                <img src="<?= e(appUrl($lv['attachment_path'])) ?>" alt="Lampiran Surat" class="w-full h-full object-cover">
                            </button>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-extrabold text-slate-900"><?= e($lv['student_name']) ?></span>
                                    <span class="text-[11px] text-slate-500"><?= e($lv['class_name']) ?></span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase <?= e($lvBadge) ?>"><?= e($lv['status']) ?></span>
                                </div>
                                <div class="text-xs font-semibold text-blue-700 mt-0.5 uppercase"><?= e($lv['leave_type']) ?> • <?= e($lv['start_date']) ?> s/d <?= e($lv['end_date']) ?></div>
                                <p class="text-xs text-slate-600 mt-1"><?= e($lv['reason']) ?></p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <?php if ($lv['status'] === 'pending'): ?>
                                <button type="button" onclick="reviewLeave(<?= (int) $lv['id'] ?>, 'approved')" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">Approve</button>
                                <button type="button" onclick="reviewLeave(<?= (int) $lv['id'] ?>, 'rejected')" class="px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition">Reject</button>
                            <?php else: ?>
                                <span class="text-[11px] text-slate-400">Oleh: <?= e($lv['reviewer_name'] ?? '-') ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- TAB 4: GALERI FOTO & LOG AKTIVITAS SISWA -->
<section data-tab-panel="galeri" class="hidden space-y-5">
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5">
        <h2 class="text-base font-extrabold text-slate-900 mb-3">Galeri Foto Bukti Kehadiran Siswa</h2>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
            <?php foreach ($recapRows as $row): ?>
                <?php if (!empty($row['check_in_photo_path'])): ?>
                    <div class="group rounded-2xl overflow-hidden border border-slate-200 bg-slate-50 cursor-pointer" onclick="openImageModal('<?= e(appUrl($row['check_in_photo_path'])) ?>', '<?= e($row['full_name']) ?> (<?= e(strtoupper($row['status'])) ?>)', '<?= e($row['attendance_date']) ?> • <?= e($row['class_name']) ?>', '<?= e((string) $row['check_in_lat']) ?>', '<?= e((string) $row['check_in_lng']) ?>')">
                        <div class="aspect-square overflow-hidden bg-slate-200">
                            <img src="<?= e(appUrl($row['check_in_photo_path'])) ?>" alt="Selfie" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                        </div>
                        <div class="p-2.5">
                            <div class="text-xs font-bold text-slate-900 truncate"><?= e($row['full_name']) ?></div>
                            <div class="text-[10px] text-slate-500"><?= e($row['attendance_date']) ?> • <?= e(strtoupper($row['status'])) ?></div>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5">
        <h2 class="text-base font-extrabold text-slate-900 mb-3">Log Aktivitas Siswa di Kelas Binaan</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="text-[11px] uppercase text-slate-400 border-b border-slate-100">
                    <tr>
                        <th class="py-2 pr-3">Waktu</th>
                        <th class="py-2 pr-3">Siswa</th>
                        <th class="py-2 pr-3">Aksi</th>
                        <th class="py-2">Deskripsi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($studentLogs as $lg): ?>
                        <tr>
                            <td class="py-2.5 pr-3 whitespace-nowrap text-slate-500"><?= e(substr((string) $lg['created_at'], 0, 19)) ?></td>
                            <td class="py-2.5 pr-3 font-bold text-slate-800 whitespace-nowrap"><?= e($lg['full_name']) ?></td>
                            <td class="py-2.5 pr-3"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700"><?= e($lg['action_type']) ?></span></td>
                            <td class="py-2.5 text-slate-600"><?= e($lg['description']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
