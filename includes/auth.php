<?php
declare(strict_types=1);

require_once __DIR__ . '/logger.php';

function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => $isHttps,
    ]);
    session_start();
}

function csrfToken(): string
{
    startSecureSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfOrFail(?string $token): void
{
    startSecureSession();
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (!$token || !$sessionToken || !hash_equals($sessionToken, $token)) {
        if (str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/api/')) {
            jsonResponse(['success' => false, 'message' => 'Token keamanan (CSRF) tidak valid. Muat ulang halaman.'], 403);
        }
        http_response_code(403);
        die('Token keamanan (CSRF) tidak valid.');
    }
}

function getUserRoles(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare('SELECT role FROM user_roles WHERE user_id = :uid ORDER BY FIELD(role, "admin", "guru", "murid")');
    $stmt->execute([':uid' => $userId]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
}

function getCurrentUser(PDO $pdo): ?array
{
    startSecureSession();
    $userId = (int) ($_SESSION['user_id'] ?? 0);
    if ($userId <= 0) {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT u.id, u.nis_nip, u.full_name, u.username, u.email, u.phone, u.class_id, u.default_role, u.is_active,
                c.name AS class_name, c.code AS class_code
         FROM users u
         LEFT JOIN classes c ON c.id = u.class_id
         WHERE u.id = :id LIMIT 1'
    );
    $stmt->execute([':id' => $userId]);
    $user = $stmt->fetch();

    if (!$user || (int) $user['is_active'] !== 1) {
        return null;
    }

    $roles = getUserRoles($pdo, $userId);
    if (empty($roles)) {
        $roles = [$user['default_role']];
    }

    $activeRole = $_SESSION['active_role'] ?? $user['default_role'];
    if (!in_array($activeRole, $roles, true)) {
        $activeRole = $roles[0];
        $_SESSION['active_role'] = $activeRole;
    }

    $user['roles'] = $roles;
    $user['active_role'] = $activeRole;
    $user['is_guest'] = false;
    return $user;
}

function guestUserProfile(): array
{
    return [
        'id'           => 0,
        'nis_nip'      => 'GUEST',
        'full_name'    => 'Mode Tamu (Guest)',
        'username'     => 'guest',
        'email'        => '',
        'phone'        => '',
        'class_id'     => null,
        'class_name'   => 'Akses Publik',
        'class_code'   => 'GUEST',
        'default_role' => 'guest',
        'is_active'    => 1,
        'roles'        => ['guest'],
        'active_role'  => 'guest',
        'is_guest'     => true,
    ];
}

function requireAuth(PDO $pdo): array
{
    $user = getCurrentUser($pdo);
    if ($user !== null) {
        return $user;
    }

    if (str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/api/')) {
        jsonResponse(['success' => false, 'message' => 'Sesi berakhir. Silakan login kembali.'], 401);
    }

    header('Location: ' . appUrl('login.php'));
    exit;
}

function requireApiRole(PDO $pdo, array $allowedRoles): array
{
    $user = requireAuth($pdo);
    if (!in_array($user['active_role'], $allowedRoles, true)) {
        jsonResponse([
            'success' => false,
            'message' => 'Akses ditolak untuk role aktif: ' . strtoupper($user['active_role']),
        ], 403);
    }
    return $user;
}

function roleLabel(string $role): string
{
    return match ($role) {
        'admin' => 'Administrator',
        'guru'  => 'Guru Pembimbing',
        'murid' => 'Siswa PKL',
        'guest' => 'Tamu (Guest)',
        default => ucfirst($role),
    };
}
