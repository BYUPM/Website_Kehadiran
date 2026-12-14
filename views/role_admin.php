<?php
declare(strict_types=1);

// Variables available from dashboard.php: $pdo, $user, $csrf
$today = date('Y-m-d');

$totalUsers = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalClasses = (int) $pdo->query('SELECT COUNT(*) FROM classes')->fetchColumn();
$todayAttCount = (int) $pdo->query("SELECT COUNT(*) FROM attendances WHERE attendance_date = '$today'")->fetchColumn();
$todayLogCount = (int) $pdo->query("SELECT COUNT(*) FROM activity_logs WHERE DATE(created_at) = '$today'")->fetchColumn();

$allClasses = $pdo->query('SELECT * FROM classes ORDER BY name ASC')->fetchAll();
$allUsers = $pdo->query(
    "SELECT u.*, c.name AS class_name,
            GROUP_CONCAT(ur.role ORDER BY FIELD(ur.role,'admin','guru','murid') SEPARATOR ',') AS role_list
     FROM users u
     LEFT JOIN classes c ON c.id = u.class_id
     LEFT JOIN user_roles ur ON ur.user_id = u.id
     GROUP BY u.id
     ORDER BY u.id ASC"
)->fetchAll();
?>

<!-- TAB 1: RINGKASAN ADMIN -->
<section data-tab-panel="home" class="space-y-5">
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
            <div class="text-[11px] font-semibold text-slate-400">Total Pengguna</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1"><?= $totalUsers ?></div>
            <div class="text-[10px] text-slate-400">Multi-role aktif</div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
            <div class="text-[11px] font-semibold text-slate-400">Total Kelas PKL</div>
            <div class="text-2xl font-extrabold text-indigo-600 mt-1"><?= $totalClasses ?></div>
            <div class="text-[10px] text-slate-400">Jurusan terdata</div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
            <div class="text-[11px] font-semibold text-slate-400">Absensi Hari Ini</div>
            <div class="text-2xl font-extrabold text-emerald-600 mt-1"><?= $todayAttCount ?></div>
            <div class="text-[10px] text-slate-400"><?= e($today) ?></div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-sm">
            <div class="text-[11px] font-semibold text-slate-400">Log Aktivitas Hari Ini</div>
            <div class="text-2xl font-extrabold text-blue-600 mt-1"><?= $todayLogCount ?></div>
            <div class="text-[10px] text-slate-400">Real-time audit</div>
        </div>
    </div>

    <div class="rounded-3xl bg-gradient-to-r from-indigo-600 to-slate-900 text-white p-5 sm:p-6 shadow-xl flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/15 text-[10px] font-bold">LIVE TELEMETRY</span>
            <h2 class="text-lg sm:text-xl font-extrabold mt-2">Super Audit Log Sistem PKL</h2>
            <p class="text-xs sm:text-sm text-indigo-100 mt-1">Pantau real-time siapa yang login, gagal login, logout, berpindah role, serta seluruh operasi CRUD &amp; Upload Foto.</p>
        </div>
        <button type="button" onclick="activateTab('audit')" class="shrink-0 px-5 py-3 rounded-2xl bg-white text-indigo-700 font-extrabold text-sm shadow hover:bg-indigo-50 transition">
            Buka Super Audit Log &rarr;
        </button>
    </div>
</section>

<!-- TAB 2: SUPER AUDIT LOG (2 TAB UTAMA REAL-TIME) -->
<section data-tab-panel="audit" class="hidden space-y-4">
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-4 sm:p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900">Super Audit Log Real-Time</h2>
                <p class="text-xs text-slate-500">Pemantauan keamanan sesi, perpindahan role, dan jejak aktivitas seluruh pengguna.</p>
            </div>
            <div class="flex items-center gap-2">
                <span id="auditSyncStatus" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold border border-emerald-200">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    Live Sync
                </span>
                <button type="button" onclick="refreshAuditLogs()" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                    Refresh
                </button>
            </div>
        </div>

        <!-- Two Main Audit Tabs -->
        <div class="flex flex-wrap gap-2 p-1.5 rounded-2xl bg-slate-100 mb-4">
            <button type="button" id="btnAuditTabAuth" onclick="switchAuditSubTab('auth')" class="flex-1 sm:flex-none px-4 py-2 rounded-xl text-xs font-extrabold bg-white text-indigo-600 shadow-sm transition">
                1. Log Sesi Login &amp; Perpindahan Role
            </button>
            <button type="button" id="btnAuditTabActivity" onclick="switchAuditSubTab('activity')" class="flex-1 sm:flex-none px-4 py-2 rounded-xl text-xs font-extrabold text-slate-600 hover:text-slate-900 transition">
                2. Log Aktivitas Harian (CRUD &amp; Upload)
            </button>
        </div>

        <!-- Sub-Panel 1: Auth & Role Switch Logs -->
        <div id="auditPanelAuth" class="space-y-3">
            <div class="flex flex-col sm:flex-row gap-2">
                <select id="filterAuthEvent" onchange="refreshAuditLogs()" class="rounded-xl border border-slate-200 px-3 py-2 text-xs bg-white">
                    <option value="">Semua Event Sesi</option>
                    <option value="login_success">Login Berhasil</option>
                    <option value="login_failed">Login Gagal</option>
                    <option value="role_switch">Perpindahan Role</option>
                    <option value="logout">Logout</option>
                </select>
                <input type="text" id="searchAuthLog" oninput="refreshAuditLogs()" placeholder="Cari username, IP, atau perangkat..." class="flex-1 rounded-xl border border-slate-200 px-3.5 py-2 text-xs outline-none focus:border-indigo-500">
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="text-[11px] uppercase text-slate-400 border-b border-slate-100">
                        <tr>
                            <th class="py-2.5 pr-3">Waktu Presisi</th>
                            <th class="py-2.5 pr-3">Pengguna</th>
                            <th class="py-2.5 pr-3">Event</th>
                            <th class="py-2.5 pr-3">Role / Transisi</th>
                            <th class="py-2.5 pr-3">IP Address</th>
                            <th class="py-2.5">Perangkat (User-Agent)</th>
                        </tr>
                    </thead>
                    <tbody id="auditAuthTableBody" class="divide-y divide-slate-100">
                        <tr><td colspan="6" class="py-6 text-center text-slate-400">Memuat log sesi real-time...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Sub-Panel 2: Daily Activity Logs -->
        <div id="auditPanelActivity" class="hidden space-y-3">
            <div class="flex flex-col sm:flex-row gap-2">
                <select id="filterActivityAction" onchange="refreshAuditLogs()" class="rounded-xl border border-slate-200 px-3 py-2 text-xs bg-white">
                    <option value="">Semua Tipe Aksi</option>
                    <option value="CREATE">CREATE</option>
                    <option value="UPDATE">UPDATE</option>
                    <option value="DELETE">DELETE</option>
                    <option value="UPLOAD_FOTO">UPLOAD_FOTO</option>
                </select>
                <input type="text" id="searchActivityLog" oninput="refreshAuditLogs()" placeholder="Cari deskripsi, modul, atau nama..." class="flex-1 rounded-xl border border-slate-200 px-3.5 py-2 text-xs outline-none focus:border-indigo-500">
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="text-[11px] uppercase text-slate-400 border-b border-slate-100">
                        <tr>
                            <th class="py-2.5 pr-3">Waktu Presisi</th>
                            <th class="py-2.5 pr-3">Pengguna &amp; Role</th>
                            <th class="py-2.5 pr-3">Aksi</th>
                            <th class="py-2.5 pr-3">Modul</th>
                            <th class="py-2.5 pr-3">Deskripsi Aktivitas</th>
                            <th class="py-2.5">IP</th>
                        </tr>
                    </thead>
                    <tbody id="auditActivityTableBody" class="divide-y divide-slate-100">
                        <tr><td colspan="6" class="py-6 text-center text-slate-400">Memuat log aktivitas real-time...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<!-- TAB 3: MANAJEMEN PENGGUNA & MULTI-ROLE -->
<section data-tab-panel="users" class="hidden space-y-5">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5">
            <h2 class="text-base font-extrabold text-slate-900 mb-3">Tambah Pengguna Baru</h2>
            <form id="adminCreateUserForm" class="space-y-3">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="create">
                <input type="text" name="nis_nip" required placeholder="NIS / NIP" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-xs">
                <input type="text" name="full_name" required placeholder="Nama Lengkap" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-xs">
                <input type="text" name="username" required placeholder="Username" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-xs">
                <input type="email" name="email" required placeholder="Email" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-xs">
                <input type="password" name="password" required placeholder="Password awal" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-xs">
                <select name="class_id" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-xs bg-white">
                    <option value="">-- Tanpa Kelas Khusus --</option>
                    <?php foreach ($allClasses as $cls): ?>
                        <option value="<?= (int) $cls['id'] ?>"><?= e($cls['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <div>
                    <div class="text-[11px] font-bold text-slate-600 mb-1.5">Hak Akses Multi-Role:</div>
                    <div class="flex items-center gap-3 text-xs">
                        <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="roles[]" value="murid" checked> Murid</label>
                        <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="roles[]" value="guru"> Guru</label>
                        <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="roles[]" value="admin"> Admin</label>
                    </div>
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold transition">Simpan Pengguna</button>
            </form>
        </div>

        <div class="lg:col-span-2 bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5">
            <h2 class="text-base font-extrabold text-slate-900 mb-3">Daftar Pengguna &amp; Multi-Role</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="text-[11px] uppercase text-slate-400 border-b border-slate-100">
                        <tr>
                            <th class="py-2 pr-3">Nama / Username</th>
                            <th class="py-2 pr-3">Kelas</th>
                            <th class="py-2 pr-3">Multi-Role</th>
                            <th class="py-2">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($allUsers as $u): ?>
                            <?php $uRoles = explode(',', (string) ($u['role_list'] ?: $u['default_role'])); ?>
                            <tr>
                                <td class="py-3 pr-3">
                                    <div class="font-bold text-slate-900"><?= e($u['full_name']) ?></div>
                                    <div class="text-[11px] text-slate-400">@<?= e($u['username']) ?> • <?= e($u['nis_nip']) ?></div>
                                </td>
                                <td class="py-3 pr-3 text-slate-600"><?= e($u['class_name'] ?? '-') ?></td>
                                <td class="py-3 pr-3">
                                    <div class="flex flex-wrap gap-1">
                                        <?php foreach ($uRoles as $rl): ?>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-indigo-50 text-indigo-700"><?= e($rl) ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                </td>
                                <td class="py-3 whitespace-nowrap space-x-2">
                                    <button type="button" onclick="openEditRoleModal(<?= (int) $u['id'] ?>, '<?= e($u['full_name']) ?>', '<?= e(implode(',', $uRoles)) ?>', <?= (int) $u['is_active'] ?>)" class="text-indigo-600 hover:underline font-bold">Edit Role</button>
                                    <?php if ((int) $u['id'] !== (int) $user['id']): ?>
                                        <button type="button" onclick="deleteAdminUser(<?= (int) $u['id'] ?>)" class="text-rose-600 hover:underline font-bold">Hapus</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<!-- Modal Edit Multi-Role Pengguna -->
<div id="editRoleModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/70 backdrop-blur-sm p-4" onclick="if (event.target === this) closeEditRoleModal()">
    <div class="bg-white rounded-3xl max-w-sm w-full p-5 shadow-2xl animate-modal-in">
        <h3 class="text-base font-extrabold text-slate-900">Edit Multi-Role Pengguna</h3>
        <p id="editRoleUserName" class="text-xs text-slate-500 mt-0.5 mb-4"></p>
        <form id="adminEditRoleForm" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="update_roles">
            <input type="hidden" name="user_id" id="editRoleUserId">
            <div class="space-y-2 text-xs">
                <div class="font-bold text-slate-700">Pilih Role Akses:</div>
                <label class="flex items-center gap-2"><input type="checkbox" name="roles[]" value="murid" class="edit-role-cb"> Murid (Siswa PKL)</label>
                <label class="flex items-center gap-2"><input type="checkbox" name="roles[]" value="guru" class="edit-role-cb"> Guru Pembimbing</label>
                <label class="flex items-center gap-2"><input type="checkbox" name="roles[]" value="admin" class="edit-role-cb"> Administrator</label>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Status Akun</label>
                <select name="is_active" id="editRoleIsActive" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs bg-white">
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeEditRoleModal()" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 text-xs font-bold">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs font-bold">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- TAB 4: MANAJEMEN KELAS -->
<section data-tab-panel="classes" class="hidden space-y-5">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5">
            <h2 class="text-base font-extrabold text-slate-900 mb-3">Tambah Kelas PKL</h2>
            <form id="adminCreateClassForm" class="space-y-3">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="create">
                <input type="text" name="code" required placeholder="Kode (cth: XII-MM-1)" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-xs">
                <input type="text" name="name" required placeholder="Nama Kelas" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-xs">
                <input type="text" name="department" required placeholder="Kompetensi Keahlian / Jurusan" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-xs">
                <input type="text" name="academic_year" value="2026/2027" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-xs">
                <button type="submit" class="w-full py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-extrabold transition">Tambah Kelas</button>
            </form>
        </div>

        <div class="lg:col-span-2 bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5">
            <h2 class="text-base font-extrabold text-slate-900 mb-3">Daftar Kelas Terdaftar</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="text-[11px] uppercase text-slate-400 border-b border-slate-100">
                        <tr>
                            <th class="py-2 pr-3">Kode</th>
                            <th class="py-2 pr-3">Nama Kelas</th>
                            <th class="py-2 pr-3">Jurusan</th>
                            <th class="py-2">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($allClasses as $cls): ?>
                            <tr>
                                <td class="py-3 pr-3 font-bold text-indigo-700"><?= e($cls['code']) ?></td>
                                <td class="py-3 pr-3 font-bold text-slate-900"><?= e($cls['name']) ?></td>
                                <td class="py-3 pr-3 text-slate-600"><?= e($cls['department']) ?></td>
                                <td class="py-3">
                                    <button type="button" onclick="deleteAdminClass(<?= (int) $cls['id'] ?>)" class="text-rose-600 hover:underline font-bold">Hapus</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<!-- Modal Edit Multi-Role Pengguna -->
<div id="editRoleModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/70 backdrop-blur-sm p-4" onclick="if (event.target === this) closeEditRoleModal()">
    <div class="bg-white rounded-3xl max-w-sm w-full p-5 shadow-2xl animate-modal-in">
        <h3 class="text-base font-extrabold text-slate-900">Edit Multi-Role Pengguna</h3>
        <p id="editRoleUserName" class="text-xs text-slate-500 mt-0.5 mb-4"></p>
        <form id="adminEditRoleForm" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="update_roles">
            <input type="hidden" name="user_id" id="editRoleUserId">
            <div class="space-y-2 text-xs">
                <div class="font-bold text-slate-700">Pilih Role Akses:</div>
                <label class="flex items-center gap-2"><input type="checkbox" name="roles[]" value="murid" class="edit-role-cb"> Murid (Siswa PKL)</label>
                <label class="flex items-center gap-2"><input type="checkbox" name="roles[]" value="guru" class="edit-role-cb"> Guru Pembimbing</label>
                <label class="flex items-center gap-2"><input type="checkbox" name="roles[]" value="admin" class="edit-role-cb"> Administrator</label>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Status Akun</label>
                <select name="is_active" id="editRoleIsActive" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs bg-white">
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeEditRoleModal()" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 text-xs font-bold">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs font-bold">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
