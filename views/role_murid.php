<?php
declare(strict_types=1);

// Variables available from dashboard.php: $pdo, $user, $csrf
$uid = (int) $user['id'];
$classId = (int) ($user['class_id'] ?? 0);
$today = date('Y-m-d');

// Today's attendance
$stmtToday = $pdo->prepare('SELECT * FROM attendances WHERE user_id = :uid AND attendance_date = :dt LIMIT 1');
$stmtToday->execute([':uid' => $uid, ':dt' => $today]);
$todayAtt = $stmtToday->fetch();

// Active session in student's class today
$openSession = null;
if ($classId > 0) {
    $sessStmt = $pdo->prepare(
        "SELECT s.*, u.full_name AS teacher_name, c.name AS class_name
         FROM attendance_sessions s
         JOIN users u ON u.id = s.teacher_id
         JOIN classes c ON c.id = s.class_id
         WHERE s.class_id = :cid AND s.session_date = :dt AND s.status = 'open'
         ORDER BY s.id DESC LIMIT 1"
    );
    $sessStmt->execute([':cid' => $classId, ':dt' => $today]);
    $openSession = $sessStmt->fetch();
}

// Monthly stats
$statStmt = $pdo->prepare(
    "SELECT
        SUM(status = 'hadir') AS hadir_cnt,
        SUM(status = 'telat') AS telat_cnt,
        SUM(status IN ('izin','sakit')) AS izin_cnt
     FROM attendances
     WHERE user_id = :uid AND DATE_FORMAT(attendance_date, '%Y-%m') = :ym"
);
$statStmt->execute([':uid' => $uid, ':ym' => date('Y-m')]);
$stats = $statStmt->fetch() ?: ['hadir_cnt' => 0, 'telat_cnt' => 0, 'izin_cnt' => 0];

// Attendance history
$histStmt = $pdo->prepare(
    'SELECT a.*, c.name AS class_name
     FROM attendances a
     JOIN classes c ON c.id = a.class_id
     WHERE a.user_id = :uid
     ORDER BY a.attendance_date DESC, a.id DESC
     LIMIT 30'
);
$histStmt->execute([':uid' => $uid]);
$attendanceHistory = $histStmt->fetchAll();

// Leave request history
$leaveStmt = $pdo->prepare(
    'SELECT lr.*, r.full_name AS reviewer_name
     FROM leave_requests lr
     LEFT JOIN users r ON r.id = lr.reviewed_by
     WHERE lr.user_id = :uid
     ORDER BY lr.created_at DESC
     LIMIT 20'
);
$leaveStmt->execute([':uid' => $uid]);
$leaveHistory = $leaveStmt->fetchAll();

$hasCheckedIn = $todayAtt && !empty($todayAtt['check_in_time']);
$hasCheckedOut = $todayAtt && !empty($todayAtt['check_out_time']);
$nextAction = !$hasCheckedIn ? 'check_in' : (!$hasCheckedOut ? 'check_out' : 'done');
?>

<!-- TAB 1: BERANDA MURID -->
<section data-tab-panel="home" class="space-y-5">
    <!-- Hero Status Card -->
    <div class="rounded-3xl bg-gradient-to-br from-blue-600 via-blue-700 to-indigo-700 text-white p-5 sm:p-6 shadow-xl shadow-blue-600/20">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white/15 text-[11px] font-bold backdrop-blur">
                    <span class="w-2 h-2 rounded-full <?= $hasCheckedIn ? 'bg-emerald-300' : 'bg-amber-300 animate-pulse' ?>"></span>
                    <?= date('d M Y') ?> • <?= e($user['class_name'] ?? 'Siswa PKL') ?>
                </span>
                <h2 class="text-xl sm:text-2xl font-extrabold mt-2.5">
                    <?php if ($nextAction === 'check_in'): ?>
                        Belum Absen Masuk Hari Ini
                    <?php elseif ($nextAction === 'check_out'): ?>
                        Sudah Check-In (<?= e(substr((string) $todayAtt['check_in_time'], 11, 5)) ?> WIB)
                    <?php else: ?>
                        Absensi Hari Ini Lengkap!
                    <?php endif; ?>
                </h2>
                <p class="text-xs sm:text-sm text-blue-100 mt-1">
                    <?php if ($nextAction === 'check_in'): ?>
                        Ambil foto selfie langsung via kamera HP untuk Check-In PKL (batas tepat waktu <?= e(substr(CHECK_IN_LATE_TIME, 0, 5)) ?> WIB).
                    <?php elseif ($nextAction === 'check_out'): ?>
                        Jangan lupa ambil foto selfie Check-Out saat jam PKL selesai.
                    <?php else: ?>
                        Check-In <?= e(substr((string) $todayAtt['check_in_time'], 11, 5)) ?> • Check-Out <?= e(substr((string) $todayAtt['check_out_time'], 11, 5)) ?> WIB.
                    <?php endif; ?>
                </p>
            </div>
            <?php if ($nextAction !== 'done'): ?>
                <button type="button" onclick="activateTab('absen')" class="shrink-0 inline-flex items-center justify-center gap-2 px-5 py-3 rounded-2xl bg-white text-blue-700 font-extrabold text-sm shadow-lg hover:bg-blue-50 active:scale-[0.98] transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    <span><?= $nextAction === 'check_in' ? 'Check-In Kamera' : 'Check-Out Kamera' ?></span>
                </button>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($openSession): ?>
        <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-4 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                </div>
                <div>
                    <div class="text-xs font-extrabold text-emerald-900">Sesi Kelas Dibuka: <?= e($openSession['title']) ?></div>
                    <div class="text-[11px] text-emerald-700">Oleh <?= e($openSession['teacher_name']) ?> • Dibuka <?= e(substr((string) $openSession['opened_at'], 11, 5)) ?> WIB</div>
                </div>
            </div>
            <button type="button" onclick="openImageModal('<?= e(appUrl($openSession['teacher_selfie_path'])) ?>', 'Bukti Pembukaan Sesi Guru', '<?= e($openSession['teacher_name']) ?>')" class="text-xs font-bold text-emerald-700 underline shrink-0">Lihat Foto</button>
        </div>
    <?php endif; ?>

    <!-- Monthly Summary Grid -->
    <div class="grid grid-cols-3 gap-3">
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
            <div class="text-[11px] font-semibold text-slate-400">Hadir</div>
            <div class="text-2xl font-extrabold text-emerald-600 mt-1"><?= (int) ($stats['hadir_cnt'] ?? 0) ?></div>
            <div class="text-[10px] text-slate-400">Bulan ini</div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
            <div class="text-[11px] font-semibold text-slate-400">Telat</div>
            <div class="text-2xl font-extrabold text-amber-500 mt-1"><?= (int) ($stats['telat_cnt'] ?? 0) ?></div>
            <div class="text-[10px] text-slate-400">Bulan ini</div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
            <div class="text-[11px] font-semibold text-slate-400">Izin/Sakit</div>
            <div class="text-2xl font-extrabold text-blue-600 mt-1"><?= (int) ($stats['izin_cnt'] ?? 0) ?></div>
            <div class="text-[10px] text-slate-400">Bulan ini</div>
        </div>
    </div>

    <!-- Quick Shortcuts -->
    <div class="grid grid-cols-2 gap-3">
        <button type="button" onclick="activateTab('izin')" class="bg-white hover:bg-slate-50 rounded-2xl p-4 border border-slate-200/80 shadow-sm text-left transition flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            </div>
            <div>
                <div class="text-xs font-bold text-slate-900">Ajukan Izin / Sakit</div>
                <div class="text-[11px] text-slate-500">Unggah foto surat dokter</div>
            </div>
        </button>
        <button type="button" onclick="activateTab('riwayat')" class="bg-white hover:bg-slate-50 rounded-2xl p-4 border border-slate-200/80 shadow-sm text-left transition flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-indigo-100 text-indigo-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div>
                <div class="text-xs font-bold text-slate-900">Riwayat &amp; Bukti</div>
                <div class="text-[11px] text-slate-500">Lihat selfie &amp; status izin</div>
            </div>
        </button>
    </div>
</section>

<!-- TAB 2: ABSEN LIVE CAMERA WEBRTC -->
<section data-tab-panel="absen" class="hidden space-y-5">
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 sm:p-6 max-w-2xl mx-auto">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900">Live Selfie Absensi PKL</h2>
                <p class="text-xs text-slate-500">Wajib mengambil foto langsung dari kamera perangkat.</p>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-bold <?= $nextAction === 'check_in' ? 'bg-blue-100 text-blue-700' : ($nextAction === 'check_out' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600') ?>">
                <?= $nextAction === 'check_in' ? 'Mode Check-In' : ($nextAction === 'check_out' ? 'Mode Check-Out' : 'Selesai Hari Ini') ?>
            </span>
        </div>

        <?php if ($nextAction === 'done'): ?>
            <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-6 text-center">
                <div class="text-emerald-700 font-bold text-sm">Absensi Check-In &amp; Check-Out hari ini sudah lengkap!</div>
                <p class="text-xs text-emerald-600 mt-1">Lihat foto bukti kehadiran Anda pada tab Riwayat.</p>
            </div>
        <?php else: ?>
            <form id="muridAttendanceForm" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="<?= e($nextAction) ?>">
                <input type="hidden" name="latitude" id="attLat">
                <input type="hidden" name="longitude" id="attLng">

                <!-- WebRTC Camera Box -->
                <div id="studentCamWidget" class="rounded-2xl overflow-hidden bg-slate-950 relative border border-slate-800">
                    <div class="aspect-[4/3] w-full relative flex items-center justify-center">
                        <video id="studentVideo" autoplay playsinline muted class="w-full h-full object-cover"></video>
                        <img id="studentPhotoPreview" alt="Hasil Selfie" class="hidden w-full h-full object-cover">
                        <div id="studentCamPlaceholder" class="absolute inset-0 flex flex-col items-center justify-center text-slate-400 p-4 text-center">
                            <svg class="w-10 h-10 mb-2 opacity-70" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <span class="text-xs font-medium">Klik "Aktifkan Kamera" untuk mulai mengambil selfie</span>
                        </div>
                    </div>

                    <div class="p-3 bg-slate-900/95 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <button type="button" id="btnStartStudentCam" class="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition">
                                Aktifkan Kamera
                            </button>
                            <button type="button" id="btnSwitchStudentCam" class="hidden px-3 py-2 rounded-xl bg-slate-700 hover:bg-slate-600 text-white text-xs font-semibold transition">
                                Putar Kamera
                            </button>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" id="btnCaptureStudentCam" class="hidden px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-extrabold transition">
                                Ambil Foto
                            </button>
                            <button type="button" id="btnRetakeStudentCam" class="hidden px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold transition">
                                Foto Ulang
                            </button>
                        </div>
                    </div>
                    <div class="px-3 py-2 bg-slate-900/80 border-t border-slate-800 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-300">
                        <span>PC tanpa webcam? Unggah foto bukti:</span>
                        <input type="file" id="studentFallbackFile" accept="image/jpeg,image/png,image/webp" class="text-[11px] text-slate-300 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-bold file:bg-slate-700 file:text-white hover:file:bg-slate-600 cursor-pointer">
                    </div>
                </div>

                <!-- GPS Location Indicator -->
                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-3.5 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-slate-800">Koordinat Lokasi (GPS)</div>
                            <div id="attGeoText" class="text-[11px] text-slate-500 truncate">Menunggu deteksi lokasi...</div>
                        </div>
                    </div>
                    <button type="button" onclick="detectGeoLocation('attLat', 'attLng', 'attGeoText')" class="text-xs font-bold text-blue-600 hover:underline shrink-0">Refresh GPS</button>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Catatan Aktivitas PKL (Opsional)</label>
                    <input type="text" name="notes" placeholder="Contoh: Hadir di PT Mitra Digital, divisi backend" class="w-full rounded-2xl border border-slate-200 px-4 py-2.5 text-sm focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 outline-none">
                </div>

                <button type="submit" id="btnSubmitAttendance" class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-extrabold text-sm shadow-lg shadow-blue-600/25 transition">
                    <?= $nextAction === 'check_in' ? 'Kirim Check-In & Selfie' : 'Kirim Check-Out & Selfie' ?>
                </button>
            </form>
        <?php endif; ?>
    </div>
</section>

<!-- TAB 3: PENGAJUAN IZIN -->
<section data-tab-panel="izin" class="hidden space-y-5">
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 sm:p-6 max-w-2xl mx-auto">
        <h2 class="text-lg font-extrabold text-slate-900">Ajukan Izin / Sakit / Dispen</h2>
        <p class="text-xs text-slate-500 mb-4">Lampirkan foto surat keterangan dokter atau surat izin resmi.</p>

        <form id="leaveRequestForm" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jenis Izin</label>
                    <select name="leave_type" class="w-full rounded-2xl border border-slate-200 px-3.5 py-2.5 text-sm bg-white focus:border-blue-500 outline-none">
                        <option value="sakit">Sakit</option>
                        <option value="izin">Izin Pribadi</option>
                        <option value="dispen">Dispensasi Sekolah</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tanggal Mulai</label>
                    <input type="date" name="start_date" required value="<?= e($today) ?>" class="w-full rounded-2xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tanggal Selesai</label>
                    <input type="date" name="end_date" required value="<?= e($today) ?>" class="w-full rounded-2xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-blue-500 outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Alasan Lengkap</label>
                <textarea name="reason" rows="3" required placeholder="Jelaskan alasan izin/sakit..." class="w-full rounded-2xl border border-slate-200 px-4 py-2.5 text-sm focus:border-blue-500 outline-none"></textarea>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Foto Bukti Surat Dokter / Izin (JPG, PNG, WEBP, maks 5MB)</label>
                <input type="file" name="attachment" id="leaveAttachmentInput" accept="image/jpeg,image/png,image/webp" capture="environment" required class="block w-full text-xs text-slate-600 file:mr-3 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 border border-dashed border-slate-300 rounded-2xl p-2.5">
                <img id="leavePreviewImg" alt="Preview Surat" class="hidden mt-3 max-h-48 rounded-2xl border border-slate-200 object-contain">
            </div>

            <button type="submit" class="w-full py-3.5 rounded-2xl bg-amber-500 hover:bg-amber-600 text-white font-extrabold text-sm shadow-lg shadow-amber-500/25 transition">
                Kirim Pengajuan Izin
            </button>
        </form>
    </div>
</section>

<!-- TAB 4: RIWAYAT ABSENSI & IZIN -->
<section data-tab-panel="riwayat" class="hidden space-y-5">
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5">
        <h2 class="text-base font-extrabold text-slate-900 mb-3">Riwayat Absensi &amp; Foto Selfie Saya</h2>
        <?php if (empty($attendanceHistory)): ?>
            <p class="text-xs text-slate-500 py-4 text-center">Belum ada riwayat absensi.</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="text-[11px] uppercase text-slate-400 border-b border-slate-100">
                        <tr>
                            <th class="py-2.5 pr-3">Tanggal</th>
                            <th class="py-2.5 pr-3">Status</th>
                            <th class="py-2.5 pr-3">Masuk / Pulang</th>
                            <th class="py-2.5 pr-3">Bukti Selfie</th>
                            <th class="py-2.5">Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($attendanceHistory as $row): ?>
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
                                <td class="py-3 pr-3 font-bold text-slate-800 whitespace-nowrap"><?= e($row['attendance_date']) ?></td>
                                <td class="py-3 pr-3">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase <?= e($badge) ?>"><?= e($row['status']) ?></span>
                                </td>
                                <td class="py-3 pr-3 whitespace-nowrap text-slate-600">
                                    <div>In: <?= $row['check_in_time'] ? e(substr((string) $row['check_in_time'], 11, 5)) : '-' ?></div>
                                    <div>Out: <?= $row['check_out_time'] ? e(substr((string) $row['check_out_time'], 11, 5)) : '-' ?></div>
                                </td>
                                <td class="py-3 pr-3">
                                    <div class="flex items-center gap-1.5">
                                        <?php if (!empty($row['check_in_photo_path'])): ?>
                                            <button type="button" onclick="openImageModal('<?= e(appUrl($row['check_in_photo_path'])) ?>', 'Selfie Check-In', '<?= e($row['attendance_date']) ?>', '<?= e((string) $row['check_in_lat']) ?>', '<?= e((string) $row['check_in_lng']) ?>')" class="w-10 h-10 rounded-xl overflow-hidden border border-slate-200 hover:ring-2 hover:ring-blue-500 transition shrink-0">
                                                <img src="<?= e(appUrl($row['check_in_photo_path'])) ?>" alt="Selfie In" class="w-full h-full object-cover">
                                            </button>
                                        <?php endif; ?>
                                        <?php if (!empty($row['check_out_photo_path'])): ?>
                                            <button type="button" onclick="openImageModal('<?= e(appUrl($row['check_out_photo_path'])) ?>', 'Selfie Check-Out', '<?= e($row['attendance_date']) ?>', '<?= e((string) $row['check_out_lat']) ?>', '<?= e((string) $row['check_out_lng']) ?>')" class="w-10 h-10 rounded-xl overflow-hidden border border-emerald-200 hover:ring-2 hover:ring-emerald-500 transition shrink-0">
                                                <img src="<?= e(appUrl($row['check_out_photo_path'])) ?>" alt="Selfie Out" class="w-full h-full object-cover">
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="py-3 text-slate-500 max-w-[200px] truncate"><?= e($row['notes'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5">
        <h2 class="text-base font-extrabold text-slate-900 mb-3">Status Pengajuan Izin Saya</h2>
        <?php if (empty($leaveHistory)): ?>
            <p class="text-xs text-slate-500 py-4 text-center">Belum ada riwayat pengajuan izin.</p>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($leaveHistory as $lv): ?>
                    <?php
                    $lvBadge = match ($lv['status']) {
                        'approved' => 'bg-emerald-100 text-emerald-700',
                        'rejected' => 'bg-rose-100 text-rose-700',
                        default    => 'bg-amber-100 text-amber-700',
                    };
                    ?>
                    <div class="p-3.5 rounded-2xl border border-slate-200/80 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <button type="button" onclick="openImageModal('<?= e(appUrl($lv['attachment_path'])) ?>', 'Lampiran Surat <?= e(strtoupper($lv['leave_type'])) ?>', '<?= e($lv['start_date']) ?> s/d <?= e($lv['end_date']) ?>')" class="w-12 h-12 rounded-xl overflow-hidden border border-slate-200 shrink-0 hover:ring-2 hover:ring-blue-500">
                                <img src="<?= e(appUrl($lv['attachment_path'])) ?>" alt="Surat" class="w-full h-full object-cover">
                            </button>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-extrabold uppercase text-slate-900"><?= e($lv['leave_type']) ?></span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase <?= e($lvBadge) ?>"><?= e($lv['status']) ?></span>
                                </div>
                                <div class="text-[11px] text-slate-500"><?= e($lv['start_date']) ?> s/d <?= e($lv['end_date']) ?></div>
                                <div class="text-xs text-slate-700 truncate"><?= e($lv['reason']) ?></div>
                                <?php if (!empty($lv['review_note'])): ?>
                                    <div class="text-[11px] text-slate-500 mt-0.5">Catatan Guru: <?= e($lv['review_note']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
