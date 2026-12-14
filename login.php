<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pdo = getPDO();
startSecureSession();

if (getCurrentUser($pdo) !== null) {
    header('Location: ' . appUrl('dashboard.php'));
    exit;
}

$error = '';
$usernameInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfOrFail($_POST['csrf_token'] ?? null);

    $usernameInput = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($usernameInput === '' || $password === '') {
        $error = 'Username/Email dan password wajib diisi.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT id, username, email, full_name, password_hash, default_role, is_active
             FROM users
             WHERE username = :u1 OR email = :u2
             LIMIT 1'
        );
        $stmt->execute([
            ':u1' => $usernameInput,
            ':u2' => $usernameInput,
        ]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            logAuthRole(
                $pdo,
                $user ? (int) $user['id'] : null,
                $usernameInput,
                'login_failed',
                null,
                null
            );
            $error = 'Username atau password salah. Percobaan login ini telah dicatat oleh sistem.';
        } elseif ((int) $user['is_active'] !== 1) {
            logAuthRole($pdo, (int) $user['id'], $usernameInput, 'login_failed', null, null);
            $error = 'Akun Anda sedang dinonaktifkan oleh Administrator.';
        } else {
            $roles = getUserRoles($pdo, (int) $user['id']);
            $activeRole = in_array($user['default_role'], $roles, true)
                ? $user['default_role']
                : ($roles[0] ?? 'murid');

            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['active_role'] = $activeRole;
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            $pdo->prepare('UPDATE users SET last_login_at = :now WHERE id = :id')
                ->execute([':now' => nowMicro(), ':id' => (int) $user['id']]);

            logAuthRole(
                $pdo,
                (int) $user['id'],
                $user['username'],
                'login_success',
                null,
                $activeRole
            );

            header('Location: ' . appUrl('dashboard.php'));
            exit;
        }
    }
}

$csrf = csrfToken();
?>
<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#2563eb">
    <title>Masuk — <?= e(APP_NAME) ?></title>
    <link rel="manifest" href="<?= e(appUrl('manifest.webmanifest')) ?>">
    <link rel="icon" type="image/svg+xml" href="<?= e(appUrl('assets/icons/icon.svg')) ?>">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(appUrl('assets/css/app.css')) ?>">
</head>
<body class="min-h-full font-sans antialiased text-slate-800 bg-gradient-to-br from-slate-100 via-blue-50 to-indigo-100 flex flex-col justify-center py-6 px-4 sm:px-6">

    <main class="w-full max-w-md mx-auto">
        <!-- App Brand Header -->
        <div class="text-center mb-6">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-600 text-white shadow-lg shadow-blue-500/30 mb-3">
                <svg class="w-9 h-9" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
            </div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900"><?= e(APP_NAME) ?></h1>
            <p class="text-sm text-slate-500 mt-1"><?= e(APP_SUBTITLE) ?> • Live Selfie &amp; Geo-Tracking</p>
        </div>

        <!-- Login Card -->
        <div class="bg-white/95 backdrop-blur rounded-3xl shadow-xl shadow-slate-200/70 border border-white p-6 sm:p-8">
            <h2 class="text-lg font-bold text-slate-900 mb-1">Selamat Datang</h2>
            <p class="text-xs text-slate-500 mb-5">Masuk menggunakan akun Siswa, Guru Pembimbing, atau Admin.</p>

            <?php if ($error !== ''): ?>
                <div class="mb-4 rounded-2xl bg-rose-50 border border-rose-200 p-3.5 flex items-start gap-2.5 text-rose-700 text-xs font-medium">
                    <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A2 2 0 004.5 20h15a2 2 0 001.71-3.14l-7.5-13a2 2 0 00-3.42 0z"/>
                    </svg>
                    <span><?= e($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?= e(appUrl('login.php')) ?>" class="space-y-4" autocomplete="on">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">

                <div>
                    <label for="username" class="block text-xs font-semibold text-slate-700 mb-1.5">Username atau Email</label>
                    <input
                        id="username"
                        name="username"
                        type="text"
                        required
                        value="<?= e($usernameInput) ?>"
                        placeholder="contoh: andi.pratama atau admin"
                        class="w-full rounded-2xl border border-slate-200 bg-slate-50/70 px-4 py-3 text-sm text-slate-900 placeholder-slate-400 focus:bg-white focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 outline-none transition"
                    >
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">Password</label>
                    <div class="relative">
                        <input
                            id="password"
                            name="password"
                            type="password"
                            required
                            placeholder="Masukkan password"
                            class="w-full rounded-2xl border border-slate-200 bg-slate-50/70 px-4 py-3 pr-11 text-sm text-slate-900 placeholder-slate-400 focus:bg-white focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 outline-none transition"
                        >
                        <button type="button" onclick="togglePassword()" class="absolute right-3 top-1/2 -translate-y-1/2 p-1.5 text-slate-400 hover:text-slate-600" aria-label="Tampilkan password">
                            <svg id="eyeIcon" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="w-full py-3.5 px-4 rounded-2xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 active:scale-[0.99] text-white font-semibold text-sm shadow-lg shadow-blue-600/25 transition flex items-center justify-center gap-2">
                    <span>Masuk ke Dashboard</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                    </svg>
                </button>
            </form>

            <!-- Demo Account Quick Fill -->
            <div class="mt-6 pt-5 border-t border-slate-100">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-2.5">Akun Demo Cepat (Klik untuk isi)</p>
                <div class="grid grid-cols-1 gap-2">
                    <button type="button" onclick="fillDemo('admin', 'admin123')" class="text-left px-3 py-2 rounded-xl bg-slate-50 hover:bg-blue-50 border border-slate-200/80 hover:border-blue-200 transition flex items-center justify-between">
                        <div>
                            <span class="text-xs font-bold text-slate-800 block">admin / admin123</span>
                            <span class="text-[11px] text-slate-500">Multi-Role: Admin + Guru + Murid</span>
                        </div>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-700">3 Role</span>
                    </button>
                    <button type="button" onclick="fillDemo('budi.santoso', 'guru123')" class="text-left px-3 py-2 rounded-xl bg-slate-50 hover:bg-blue-50 border border-slate-200/80 hover:border-blue-200 transition flex items-center justify-between">
                        <div>
                            <span class="text-xs font-bold text-slate-800 block">budi.santoso / guru123</span>
                            <span class="text-[11px] text-slate-500">Multi-Role: Guru + Murid</span>
                        </div>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700">2 Role</span>
                    </button>
                    <button type="button" onclick="fillDemo('andi.pratama', 'murid123')" class="text-left px-3 py-2 rounded-xl bg-slate-50 hover:bg-blue-50 border border-slate-200/80 hover:border-blue-200 transition flex items-center justify-between">
                        <div>
                            <span class="text-xs font-bold text-slate-800 block">andi.pratama / murid123</span>
                            <span class="text-[11px] text-slate-500">Siswa PKL (XII RPL 1)</span>
                        </div>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-blue-100 text-blue-700">Murid</span>
                    </button>
                </div>
            </div>
        </div>

        <p class="text-center text-[11px] text-slate-400 mt-5">
            Aktivitas login, IP address, &amp; perangkat otomatis terekam untuk keamanan audit PKL.
        </p>
    </main>

    <script>
        function fillDemo(user, pass) {
            document.getElementById('username').value = user;
            document.getElementById('password').value = pass;
        }
        function togglePassword() {
            const input = document.getElementById('password');
            input.type = input.type === 'password' ? 'text' : 'password';
        }
    </script>
</body>
</html>
