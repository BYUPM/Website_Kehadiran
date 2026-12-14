<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
}

$pdo = getPDO();
$user = requireAuth($pdo);

$input = json_decode(file_get_contents('php://input') ?: '{}', true);
if (!is_array($input) || empty($input)) {
    $input = $_POST;
}

verifyCsrfOrFail($input['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null));

$targetRole = trim((string) ($input['role'] ?? ''));
if (!in_array($targetRole, $user['roles'], true)) {
    jsonResponse([
        'success' => false,
        'message' => 'Anda tidak memiliki izin akses untuk role ' . $targetRole,
    ], 403);
}

$previousRole = $user['active_role'];
if ($previousRole === $targetRole) {
    jsonResponse([
        'success'     => true,
        'active_role' => $targetRole,
        'message'     => 'Anda sudah berada pada tampilan ' . roleLabel($targetRole),
    ]);
}

$_SESSION['active_role'] = $targetRole;

logAuthRole(
    $pdo,
    (int) $user['id'],
    $user['username'],
    'role_switch',
    $previousRole,
    $targetRole
);

jsonResponse([
    'success'     => true,
    'active_role' => $targetRole,
    'message'     => 'Berhasil berpindah ke role ' . roleLabel($targetRole),
]);
