<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
}

$pdo = getPDO();
startSecureSession();

$input = json_decode(file_get_contents('php://input') ?: '{}', true);
if (!is_array($input) || empty($input)) {
    $input = $_POST;
}

verifyCsrfOrFail($input['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null));

$usernameInput = trim((string) ($input['username'] ?? ''));
$password = (string) ($input['password'] ?? '');

if ($usernameInput === '' || $password === '') {
    jsonResponse(['success' => false, 'message' => 'Username/Email dan password wajib diisi.'], 422);
}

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
    jsonResponse([
        'success' => false,
        'message' => 'Username atau password salah. Percobaan login ini telah dicatat oleh sistem.',
    ], 401);
}

if ((int) $user['is_active'] !== 1) {
    logAuthRole($pdo, (int) $user['id'], $usernameInput, 'login_failed', null, null);
    jsonResponse([
        'success' => false,
        'message' => 'Akun Anda sedang dinonaktifkan oleh Administrator.',
    ], 403);
}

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
    'guest',
    $activeRole
);

jsonResponse([
    'success'     => true,
    'active_role' => $activeRole,
    'message'     => 'Selamat datang, ' . $user['full_name'] . '!',
]);
