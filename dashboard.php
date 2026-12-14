<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pdo = getPDO();
$user = getCurrentUser($pdo) ?? guestUserProfile();
$isGuest = !empty($user['is_guest']);
$activeRole = $user['active_role'];
$csrf = csrfToken();

// Define navigation items dynamically per active role
$navItems = match ($activeRole) {
    'guest' => [
        ['id' => 'home', 'label' => 'Beranda', 'icon' => 'home'],
        ['id' => 'kamera', 'label' => 'Uji Kamera', 'icon' => 'camera'],
        ['id' => 'fitur', 'label' => 'Panduan', 'icon' => 'file'],
        ['id' => '__login__', 'label' => 'Masuk Akun', 'icon' => 'login'],
    ],
    'murid' => [
        ['id' => 'home', 'label' => 'Beranda', 'icon' => 'home'],
        ['id' => 'absen', 'label' => 'Absen', 'icon' => 'camera'],
        ['id' => 'izin', 'label' => 'Izin', 'icon' => 'file'],
        ['id' => 'riwayat', 'label' => 'Riwayat', 'icon' => 'clock'],
    ],
    'guru' => [
        ['id' => 'home', 'label' => 'Beranda', 'icon' => 'home'],
        ['id' => 'sesi', 'label' => 'Buka Sesi', 'icon' => 'camera'],
        ['id' => 'verifikasi', 'label' => 'Izin Siswa', 'icon' => 'check'],
        ['id' => 'galeri', 'label' => 'Galeri & Log', 'icon' => 'grid'],
    ],
    'admin' => [
        ['id' => 'home', 'label' => 'Ringkasan', 'icon' => 'home'],
        ['id' => 'audit', 'label' => 'Super Audit', 'icon' => 'shield'],
        ['id' => 'users', 'label' => 'Pengguna', 'icon' => 'users'],
        ['id' => 'classes', 'label' => 'Kelas', 'icon' => 'layers'],
    ],
    default => [
        ['id' => 'home', 'label' => 'Beranda', 'icon' => 'home'],
    ],
};

// Menu laporan tersedia untuk semua role yang sudah login.
if (in_array($activeRole, ['murid', 'guru', 'admin'], true)) {
    $navItems[] = ['id' => '__report__', 'label' => 'Laporan', 'icon' => 'report'];
}

function renderNavSvg(string $icon): string
{
    return match ($icon) {
        'home'   => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>',
        'camera' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>',
        'file'   => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>',
        'clock'  => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
        'check'  => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
        'grid'   => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>',
        'shield' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>',
        'users'  => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>',
        'layers' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>',
        'login'  => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/></svg>',
        'report' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 3h7l5 5v13H7a2 2 0 01-2-2V5a2 2 0 012-2z"/><path stroke-linecap="round" stroke-linejoin="round" d="M14 3v6h6M9 13h6M9 17h6"/></svg>',
        default  => '',
    };
}

$roleBadgeClasses = match ($activeRole) {
    'admin' => 'bg-indigo-100 text-indigo-700 border-indigo-200',
    'guru'  => 'bg-emerald-100 text-emerald-700 border-emerald-200',
    'guest' => 'bg-amber-100 text-amber-800 border-amber-200',
    default => 'bg-blue-100 text-blue-700 border-blue-200',
};
?>
<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#2563eb">
    <meta name="csrf-token" content="<?= e($csrf) ?>">
    <title>Dashboard <?= e(roleLabel($activeRole)) ?> — <?= e(APP_NAME) ?></title>
    <link rel="manifest" href="<?= e(appUrl('manifest.webmanifest')) ?>">
    <link rel="icon" type="image/svg+xml" href="<?= e(appUrl('assets/icons/icon.svg')) ?>">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(appUrl('assets/css/app.css')) ?>">
</head>
<body class="min-h-full font-sans antialiased text-slate-800 bg-slate-100"
      data-base-url="<?= e(appUrl('')) ?>"
      data-active-role="<?= e($activeRole) ?>"
      data-csrf="<?= e($csrf) ?>">

    <div class="min-h-screen flex flex-col md:flex-row">
        <!-- Desktop Sidebar -->
        <aside class="hidden md:flex md:w-64 lg:w-72 md:flex-col md:fixed md:inset-y-0 bg-white border-r border-slate-200/80 z-30">
            <div class="p-5 border-b border-slate-100 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-blue-600 to-indigo-600 text-white flex items-center justify-center shadow-md shadow-blue-500/25">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </div>
                <div>
                    <div class="font-extrabold text-slate-900 leading-tight"><?= e(APP_NAME) ?></div>
                    <div class="text-[11px] text-slate-400 font-medium">Sistem Absensi PKL</div>
                </div>
            </div>

            <nav class="flex-1 p-4 space-y-1.5 overflow-y-auto">
                <div class="px-3 pb-1 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                    Menu <?= e(roleLabel($activeRole)) ?>
                </div>
                <?php foreach ($navItems as $idx => $item): ?>
                    <?php if ($item['id'] === '__login__'): ?>
                        <button
                            type="button"
                            onclick="openLoginModal()"
                            class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-sm font-bold text-blue-700 bg-blue-50 hover:bg-blue-100 transition"
                        >
                            <?= renderNavSvg($item['icon']) ?>
                            <span><?= e($item['label']) ?></span>
                        </button>
                    <?php elseif ($item['id'] === '__report__'): ?>
                        <a href="<?= e(appUrl('laporan.php')) ?>" class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-sm font-semibold text-slate-600 hover:bg-slate-100 transition">
                            <?= renderNavSvg($item['icon']) ?>
                            <span><?= e($item['label']) ?></span>
                        </a>
                    <?php else: ?>
                        <button
                            type="button"
                            data-nav-target="<?= e($item['id']) ?>"
                            class="app-nav-btn w-full flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-sm font-semibold transition <?= $idx === 0 ? 'bg-blue-600 text-white shadow-md shadow-blue-600/20' : 'text-slate-600 hover:bg-slate-100' ?>"
                        >
                            <?= renderNavSvg($item['icon']) ?>
                            <span><?= e($item['label']) ?></span>
                        </button>
                    <?php endif; ?>
                <?php endforeach; ?>
            </nav>

            <div class="p-4 border-t border-slate-100">
                <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200/70 mb-3">
                    <div class="text-xs font-bold text-slate-900 truncate"><?= e($user['full_name']) ?></div>
                    <div class="text-[11px] text-slate-500 truncate"><?= e($user['nis_nip']) ?> • <?= e($user['class_name'] ?? 'Semua Kelas') ?></div>
                </div>
                <?php if ($isGuest): ?>
                    <button type="button" onclick="openLoginModal()" class="w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm transition">
                        <?= renderNavSvg('login') ?>
                        <span>Masuk ke Akun</span>
                    </button>
                <?php else: ?>
                    <a href="<?= e(appUrl('logout.php')) ?>" class="w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-rose-200 text-rose-600 hover:bg-rose-50 text-xs font-bold transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                        <span>Keluar</span>
                    </a>
                <?php endif; ?>
            </div>
        </aside>

        <!-- Main Content Wrapper -->
        <div class="flex-1 md:pl-64 lg:pl-72 flex flex-col min-h-screen pb-24 md:pb-8">
            <!-- Top App Bar (Mobile-First Sticky Header with Dynamic Role-Switcher) -->
            <header class="sticky top-0 z-20 bg-white/90 backdrop-blur-lg border-b border-slate-200/80 px-4 sm:px-6 py-3">
                <div class="max-w-6xl mx-auto flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-600 text-white font-bold flex items-center justify-center shrink-0 shadow-sm md:hidden">
                            <?= e(strtoupper(substr($user['full_name'], 0, 1))) ?>
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <h1 class="text-sm sm:text-base font-extrabold text-slate-900 truncate"><?= e($user['full_name']) ?></h1>
                                <span class="hidden sm:inline-flex text-[10px] font-bold px-2 py-0.5 rounded-full border <?= e($roleBadgeClasses) ?>">
                                    <?= e(strtoupper($activeRole)) ?>
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-500 truncate">
                                <span id="liveClock" class="font-semibold text-slate-600"></span>
                                • <?= e($user['class_name'] ?? 'Lintas Kelas') ?>
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <?php if ($isGuest): ?>
                            <span class="hidden sm:inline-flex px-3 py-1.5 rounded-xl text-[11px] font-bold border <?= e($roleBadgeClasses) ?>">
                                <?= e(roleLabel($activeRole)) ?>
                            </span>
                            <button type="button" onclick="openLoginModal()" class="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm transition">
                                Masuk Akun
                            </button>
                        <?php elseif (count($user['roles']) > 1): ?>
                            <!-- Dynamic Role-Switcher -->
                            <div class="flex items-center bg-slate-100 p-1 rounded-2xl border border-slate-200/80" role="group" aria-label="Dynamic Role Switcher">
                                <?php foreach ($user['roles'] as $r): ?>
                                    <?php $isCurrent = ($r === $activeRole); ?>
                                    <button
                                        type="button"
                                        onclick="switchUserRole('<?= e($r) ?>')"
                                        class="px-2.5 sm:px-3 py-1.5 rounded-xl text-[11px] font-bold transition <?= $isCurrent ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-500 hover:text-slate-800' ?>"
                                        title="Pindah ke tampilan <?= e(roleLabel($r)) ?>"
                                    >
                                        <?= e(ucfirst($r)) ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <span class="px-3 py-1.5 rounded-xl text-[11px] font-bold border <?= e($roleBadgeClasses) ?>">
                                <?= e(roleLabel($activeRole)) ?>
                            </span>
                        <?php endif; ?>

                        <?php if (!$isGuest): ?>
                            <!-- Mobile Logout Button -->
                            <a href="<?= e(appUrl('logout.php')) ?>" class="md:hidden p-2 rounded-xl bg-rose-50 text-rose-600 hover:bg-rose-100 transition" title="Keluar">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                </svg>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </header>

            <!-- Dynamic Role Content -->
            <main class="flex-1 px-4 sm:px-6 py-5 max-w-6xl w-full mx-auto">
                <?php
                $viewMap = [
                    'guest' => __DIR__ . '/views/role_guest.php',
                    'murid' => __DIR__ . '/views/role_murid.php',
                    'guru'  => __DIR__ . '/views/role_guru.php',
                    'admin' => __DIR__ . '/views/role_admin.php',
                ];
                $viewFile = $viewMap[$activeRole] ?? $viewMap['guest'];
                require $viewFile;
                ?>
            </main>
        </div>
    </div>

    <!-- Mobile Bottom Navigation Bar (PWA App-Like Experience) -->
    <nav class="md:hidden fixed bottom-0 inset-x-0 z-30 bg-white/95 backdrop-blur-lg border-t border-slate-200/90 px-2 pt-1.5 pb-safe shadow-[0_-4px_20px_rgba(15,23,42,0.06)]">
        <div class="grid grid-cols-<?= count($navItems) ?> gap-1 max-w-md mx-auto">
            <?php foreach ($navItems as $idx => $item): ?>
                <?php if ($item['id'] === '__login__'): ?>
                    <button
                        type="button"
                        onclick="openLoginModal()"
                        class="flex flex-col items-center justify-center py-1.5 px-1 rounded-xl text-blue-600 font-bold transition"
                    >
                        <div class="p-1 rounded-xl bg-blue-50">
                            <?= renderNavSvg($item['icon']) ?>
                        </div>
                        <span class="text-[10px] font-bold mt-0.5 truncate max-w-full"><?= e($item['label']) ?></span>
                    </button>
                <?php elseif ($item['id'] === '__report__'): ?>
                    <a href="<?= e(appUrl('laporan.php')) ?>" class="flex flex-col items-center justify-center py-1.5 px-1 rounded-xl text-slate-500 hover:text-blue-600 transition">
                        <div class="p-1 rounded-xl"><?= renderNavSvg($item['icon']) ?></div>
                        <span class="text-[10px] font-bold mt-0.5 truncate max-w-full"><?= e($item['label']) ?></span>
                    </a>
                <?php else: ?>
                    <button
                        type="button"
                        data-nav-target="<?= e($item['id']) ?>"
                        class="app-bottom-btn flex flex-col items-center justify-center py-1.5 px-1 rounded-xl transition <?= $idx === 0 ? 'text-blue-600' : 'text-slate-400 hover:text-slate-600' ?>"
                    >
                        <div class="p-1 rounded-xl transition <?= $idx === 0 ? 'bg-blue-50' : '' ?>">
                            <?= renderNavSvg($item['icon']) ?>
                        </div>
                        <span class="text-[10px] font-bold mt-0.5 truncate max-w-full"><?= e($item['label']) ?></span>
                    </button>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </nav>

    <?php if ($isGuest): ?>
    <!-- Modal Login Akun (dari Dashboard Guest) -->
    <div id="loginModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/75 backdrop-blur-sm p-4" onclick="if (event.target === this) closeLoginModal()">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl animate-modal-in max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-lg font-extrabold text-slate-900">Masuk ke Akun Anda</h3>
                    <p class="text-xs text-slate-500">Login sebagai Murid, Guru, atau Admin.</p>
                </div>
                <button type="button" onclick="closeLoginModal()" class="p-1.5 rounded-xl bg-slate-100 text-slate-500 hover:bg-slate-200">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div id="modalLoginError" class="hidden mb-3 rounded-xl bg-rose-50 border border-rose-200 p-3 text-xs text-rose-700 font-semibold"></div>

            <form id="guestLoginForm" class="space-y-3.5">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Username atau Email</label>
                    <input type="text" id="modalUsername" name="username" required placeholder="contoh: andi.pratama atau admin" class="w-full rounded-2xl border border-slate-200 px-4 py-2.5 text-sm focus:border-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Password</label>
                    <input type="password" id="modalPassword" name="password" required placeholder="Masukkan password" class="w-full rounded-2xl border border-slate-200 px-4 py-2.5 text-sm focus:border-blue-500 outline-none">
                </div>
                <button type="submit" id="btnGuestLoginSubmit" class="w-full py-3 rounded-2xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-extrabold text-sm shadow-lg shadow-blue-600/20 transition">
                    Masuk Sekarang
                </button>
            </form>

            <div class="mt-4 pt-4 border-t border-slate-100">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2">Isi Cepat Akun Demo</p>
                <div class="grid grid-cols-1 gap-1.5">
                    <button type="button" onclick="fillModalDemo('andi.pratama', 'murid123')" class="text-left px-3 py-2 rounded-xl bg-slate-50 hover:bg-blue-50 border border-slate-200/80 text-xs flex items-center justify-between">
                        <span class="font-bold text-slate-800">andi.pratama / murid123</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-700">Murid</span>
                    </button>
                    <button type="button" onclick="fillModalDemo('budi.santoso', 'guru123')" class="text-left px-3 py-2 rounded-xl bg-slate-50 hover:bg-emerald-50 border border-slate-200/80 text-xs flex items-center justify-between">
                        <span class="font-bold text-slate-800">budi.santoso / guru123</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700">Guru + Murid</span>
                    </button>
                    <button type="button" onclick="fillModalDemo('admin', 'admin123')" class="text-left px-3 py-2 rounded-xl bg-slate-50 hover:bg-indigo-50 border border-slate-200/80 text-xs flex items-center justify-between">
                        <span class="font-bold text-slate-800">admin / admin123</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-100 text-indigo-700">Admin (3 Role)</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Global Thumbnail Preview Modal -->
    <div id="imagePreviewModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/80 backdrop-blur-sm p-4" onclick="if (event.target === this) closeImageModal()">
        <div class="bg-white rounded-3xl max-w-lg w-full overflow-hidden shadow-2xl animate-modal-in">
            <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 id="modalImageTitle" class="text-sm font-bold text-slate-900">Pratinjau Foto Bukti</h3>
                    <p id="modalImageSub" class="text-[11px] text-slate-500"></p>
                </div>
                <button type="button" onclick="closeImageModal()" class="p-1.5 rounded-xl bg-slate-100 text-slate-500 hover:bg-slate-200">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            <div class="bg-slate-950 flex items-center justify-center max-h-[65vh] overflow-hidden">
                <img id="modalImageSrc" src="" alt="Preview Foto" class="max-h-[65vh] w-auto object-contain">
            </div>
            <div id="modalImageFooter" class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex items-center justify-between text-xs text-slate-600">
                <span id="modalImageMeta"></span>
                <a id="modalImageMapLink" href="#" target="_blank" rel="noopener" class="hidden text-blue-600 font-semibold hover:underline">Buka Lokasi di Maps &rarr;</a>
            </div>
        </div>
    </div>

    <!-- Global Toast Container -->
    <div id="toastContainer" class="fixed top-16 right-4 left-4 sm:left-auto sm:w-96 z-50 space-y-2 pointer-events-none"></div>

    <script src="<?= e(appUrl('assets/js/app.js')) ?>"></script>
    <script src="<?= e(appUrl('assets/js/camera.js')) ?>"></script>
    <script src="<?= e(appUrl('assets/js/roles.js')) ?>"></script>
</body>
</html>
