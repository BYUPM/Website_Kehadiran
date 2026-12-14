<?php
declare(strict_types=1);

// Variables available from dashboard.php: $pdo, $user, $csrf
$today = date('Y-m-d');

$totalClasses = (int) $pdo->query('SELECT COUNT(*) FROM classes')->fetchColumn();
$totalStudents = (int) $pdo->query("SELECT COUNT(DISTINCT user_id) FROM user_roles WHERE role = 'murid'")->fetchColumn();
$todayAttCount = (int) $pdo->query("SELECT COUNT(*) FROM attendances WHERE attendance_date = '$today'")->fetchColumn();

$openSessions = $pdo->query(
    "SELECT s.id, s.title, s.session_date, s.opened_at, s.status, c.name AS class_name, c.code AS class_code, u.full_name AS teacher_name
     FROM attendance_sessions s
     JOIN classes c ON c.id = s.class_id
     JOIN users u ON u.id = s.teacher_id
     ORDER BY s.session_date DESC, s.opened_at DESC
     LIMIT 6"
)->fetchAll();
?>

<!-- TAB 1: BERANDA GUEST -->
<section data-tab-panel="home" class="space-y-5">
    <!-- Guest Hero Banner -->
    <div class="rounded-3xl bg-gradient-to-br from-slate-900 via-blue-900 to-indigo-900 text-white p-5 sm:p-7 shadow-xl">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5">
            <div class="max-w-2xl">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 text-[11px] font-bold backdrop-blur">
                    <span class="w-2 h-2 rounded-full bg-amber-300 animate-pulse"></span>
                    Mode Tamu (Guest) • <?= date('d M Y') ?>
                </span>
                <h2 class="text-xl sm:text-2xl font-extrabold mt-3 tracking-tight">
                    Selamat Datang di <?= e(APP_NAME) ?> — Sistem Absensi Siswa PKL
                </h2>
                <p class="text-xs sm:text-sm text-blue-100 mt-1.5 leading-relaxed">
                    Anda sedang melihat Dashboard Publik dalam mode <strong>Guest</strong>. Silakan masuk ke akun <strong>Siswa</strong>, <strong>Guru Pembimbing</strong>, atau <strong>Admin</strong> Anda untuk melakukan absensi selfie, verifikasi izin, maupun memantau Super Audit Log.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <button type="button" onclick="openLoginModal()" class="px-5 py-3 rounded-2xl bg-white text-blue-700 hover:bg-blue-50 font-extrabold text-sm shadow-lg active:scale-[0.98] transition flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                    </svg>
                    <span>Masuk ke Akun</span>
                </button>
                <button type="button" onclick="activateTab('kamera')" class="px-4 py-3 rounded-2xl bg-white/10 hover:bg-white/20 text-white font-bold text-sm border border-white/20 transition">
                    Uji Kamera
                </button>
            </div>
        </div>
    </div>

    <!-- Live Aggregate Stats -->
    <div class="grid grid-cols-3 gap-3">
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
            <div class="text-[11px] font-semibold text-slate-400">Kelas PKL</div>
            <div class="text-2xl font-extrabold text-indigo-600 mt-1"><?= $totalClasses ?></div>
            <div class="text-[10px] text-slate-400">Aktif terdaftar</div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
            <div class="text-[11px] font-semibold text-slate-400">Siswa PKL</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1"><?= $totalStudents ?></div>
            <div class="text-[10px] text-slate-400">Peserta aktif</div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
            <div class="text-[11px] font-semibold text-slate-400">Absen Hari Ini</div>
            <div class="text-2xl font-extrabold text-emerald-600 mt-1"><?= $todayAttCount ?></div>
            <div class="text-[10px] text-slate-400"><?= e($today) ?></div>
        </div>
    </div>

    <!-- Quick Login Cards by Role -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Masuk Sesuai Peran Anda</h3>
                <p class="text-xs text-slate-500">Pilih akun demo atau masukkan username &amp; password akun Anda masing-masing.</p>
            </div>
            <button type="button" onclick="openLoginModal()" class="text-xs font-bold text-blue-600 hover:underline text-left">Buka Form Login &rarr;</button>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
            <div class="rounded-2xl border border-blue-100 bg-blue-50/50 p-4 flex flex-col justify-between gap-3">
                <div>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-700">ROLE MURID</span>
                    <h4 class="text-sm font-extrabold text-slate-900 mt-2">Siswa PKL</h4>
                    <p class="text-xs text-slate-600 mt-1">Check-In / Check-Out selfie WebRTC + GPS, ajukan izin/sakit beserta foto surat, &amp; lihat riwayat.</p>
                </div>
                <button type="button" onclick="openLoginModal('andi.pratama', 'murid123')" class="w-full py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition">
                    Masuk sebagai Murid
                </button>
            </div>

            <div class="rounded-2xl border border-emerald-100 bg-emerald-50/50 p-4 flex flex-col justify-between gap-3">
                <div>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700">ROLE GURU</span>
                    <h4 class="text-sm font-extrabold text-slate-900 mt-2">Guru Pembimbing</h4>
                    <p class="text-xs text-slate-600 mt-1">Buka sesi kelas dengan foto selfie &amp; kondisi kelas, verifikasi Approve/Reject izin, &amp; galeri siswa.</p>
                </div>
                <button type="button" onclick="openLoginModal('budi.santoso', 'guru123')" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">
                    Masuk sebagai Guru
                </button>
            </div>

            <div class="rounded-2xl border border-indigo-100 bg-indigo-50/50 p-4 flex flex-col justify-between gap-3">
                <div>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-indigo-100 text-indigo-700">MULTI-ROLE ADMIN</span>
                    <h4 class="text-sm font-extrabold text-slate-900 mt-2">Admin (3 Role Switcher)</h4>
                    <p class="text-xs text-slate-600 mt-1">Akses Super Audit Log real-time (Login, Role-Switch, CRUD &amp; Upload Foto) + pindah role instan.</p>
                </div>
                <button type="button" onclick="openLoginModal('admin', 'admin123')" class="w-full py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition">
                    Masuk sebagai Admin
                </button>
            </div>
        </div>
    </div>

    <!-- Active / Recent Class Sessions -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5">
        <h3 class="text-base font-extrabold text-slate-900 mb-3">Jadwal &amp; Sesi Monitoring PKL Terbaru</h3>
        <?php if (empty($openSessions)): ?>
            <p class="text-xs text-slate-500 py-4 text-center">Belum ada sesi absensi kelas yang dibuka.</p>
        <?php else: ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <?php foreach ($openSessions as $ses): ?>
                    <div class="p-3.5 rounded-2xl border border-slate-200/80 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase <?= $ses['status'] === 'open' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' ?>">
                                    <?= e($ses['status']) ?>
                                </span>
                                <span class="text-[11px] font-bold text-indigo-600"><?= e($ses['class_code']) ?></span>
                            </div>
                            <div class="text-xs font-extrabold text-slate-900 mt-1 truncate"><?= e($ses['title']) ?></div>
                            <div class="text-[11px] text-slate-500 truncate"><?= e($ses['teacher_name']) ?> • <?= e($ses['session_date']) ?></div>
                        </div>
                        <button type="button" onclick="openLoginModal()" class="shrink-0 px-3 py-1.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 text-[11px] font-bold transition">
                            Absen
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- TAB 2: UJI KAMERA & GPS SEBELUM LOGIN -->
<section data-tab-panel="kamera" class="hidden space-y-5">
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 sm:p-6 max-w-2xl mx-auto">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900">Uji Kamera WebRTC (Preview Guest)</h2>
                <p class="text-xs text-slate-500">Pastikan kamera laptop/HP berfungsi sebelum masuk untuk absen.</p>
            </div>
            <button type="button" onclick="openLoginModal()" class="px-3.5 py-2 rounded-xl bg-blue-600 text-white text-xs font-bold hover:bg-blue-700 transition">Masuk untuk Absen</button>
        </div>

        <div class="rounded-2xl overflow-hidden bg-slate-950 relative border border-slate-800">
            <div class="aspect-[4/3] w-full relative flex items-center justify-center">
                <video id="guestVideo" autoplay playsinline muted class="w-full h-full object-cover"></video>
                <img id="guestPhotoPreview" alt="Preview Kamera" class="hidden w-full h-full object-cover">
                <div id="guestCamPlaceholder" class="absolute inset-0 flex flex-col items-center justify-center text-slate-400 p-4 text-center">
                    <span class="text-xs font-medium">Klik "Aktifkan Kamera" untuk mengecek webcam / kamera HP</span>
                </div>
            </div>
            <div class="p-3 bg-slate-900 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <button type="button" id="btnStartGuestCam" class="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition">Aktifkan Kamera</button>
                    <button type="button" id="btnSwitchGuestCam" class="hidden px-3 py-2 rounded-xl bg-slate-700 hover:bg-slate-600 text-white text-xs font-semibold transition">Putar Kamera</button>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" id="btnCaptureGuestCam" class="hidden px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-extrabold transition">Tes Jepret</button>
                    <button type="button" id="btnRetakeGuestCam" class="hidden px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold transition">Ulangi</button>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- TAB 3: PANDUAN FITUR -->
<section data-tab-panel="fitur" class="hidden space-y-5">
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 sm:p-6">
        <h2 class="text-lg font-extrabold text-slate-900 mb-3">Alur Sistem Absensi PKL</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs text-slate-600">
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70 space-y-1.5">
                <div class="font-extrabold text-slate-900 text-sm">1. Mulai dari Dashboard Guest</div>
                <p>Siapa pun dapat melihat informasi umum sesi PKL hari ini dari dashboard utama, lalu menekan tombol <strong>Masuk Akun</strong> untuk login ke akun masing-masing.</p>
            </div>
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70 space-y-1.5">
                <div class="font-extrabold text-slate-900 text-sm">2. Dynamic Role-Switcher</div>
                <p>Akun dengan lebih dari satu hak akses (contoh: Admin atau Guru) dapat berpindah tampilan <strong>Murid / Guru / Admin</strong> secara instan di header atas.</p>
            </div>
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70 space-y-1.5">
                <div class="font-extrabold text-slate-900 text-sm">3. Bukti Foto Selfie &amp; Surat Izin</div>
                <p>Murid dan Guru dapat menangkap foto langsung dari kamera WebRTC (atau unggah file di PC tanpa webcam), lengkap dengan pratinjau modal dan koordinat GPS.</p>
            </div>
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70 space-y-1.5">
                <div class="font-extrabold text-slate-900 text-sm">4. Super Audit Log Real-Time</div>
                <p>Setiap login berhasil, gagal login, logout, perpindahan role, serta operasi CREATE/UPDATE/DELETE/UPLOAD_FOTO terekam otomatis dengan waktu presisi milidetik.</p>
            </div>
        </div>
    </div>
</section>
