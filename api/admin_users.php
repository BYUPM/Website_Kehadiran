<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
}

$pdo = getPDO();
$user = requireApiRole($pdo, ['admin']);

$input = json_decode(file_get_contents('php://input') ?: '{}', true);
if (!is_array($input) || empty($input)) {
    $input = $_POST;
}

verifyCsrfOrFail($input['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null));

$action = trim((string) ($input['action'] ?? ''));

if ($action === 'create') {
    $nisNip = trim((string) ($input['nis_nip'] ?? ''));
    $fullName = trim((string) ($input['full_name'] ?? ''));
    $username = trim((string) ($input['username'] ?? ''));
    $email = trim((string) ($input['email'] ?? ''));
    $password = (string) ($input['password'] ?? 'pkl12345');
    $classId = !empty($input['class_id']) ? (int) $input['class_id'] : null;
    $roles = $input['roles'] ?? ['murid'];
    if (!is_array($roles) || empty($roles)) {
        $roles = ['murid'];
    }
    $roles = array_values(array_intersect($roles, ['admin', 'guru', 'murid']));
    if (empty($roles)) {
        $roles = ['murid'];
    }

    if ($nisNip === '' || $fullName === '' || $username === '' || $email === '') {
        jsonResponse(['success' => false, 'message' => 'NIS/NIP, Nama, Username, dan Email wajib diisi.'], 422);
    }

    $pdo->beginTransaction();
    try {
        $ins = $pdo->prepare(
            'INSERT INTO users (nis_nip, full_name, username, email, password_hash, class_id, default_role, is_active)
             VALUES (:nis, :name, :uname, :email, :hash, :cid, :def, 1)'
        );
        $ins->execute([
            ':nis'   => $nisNip,
            ':name'  => $fullName,
            ':uname' => $username,
            ':email' => $email,
            ':hash'  => password_hash($password, PASSWORD_BCRYPT),
            ':cid'   => $classId,
            ':def'   => $roles[0],
        ]);
        $newId = (int) $pdo->lastInsertId();

        $insRole = $pdo->prepare('INSERT INTO user_roles (user_id, role) VALUES (:uid, :role)');
        foreach ($roles as $r) {
            $insRole->execute([':uid' => $newId, ':role' => $r]);
        }

        if (in_array('guru', $roles, true) && $classId) {
            $pdo->prepare('INSERT IGNORE INTO teacher_classes (teacher_id, class_id) VALUES (:tid, :cid)')
                ->execute([':tid' => $newId, ':cid' => $classId]);
        }

        logActivity($pdo, (int) $user['id'], 'admin', 'CREATE', 'pengguna', 'users', $newId,
            $user['full_name'] . " menambahkan pengguna baru: $fullName ($username).",
            ['roles' => $roles]
        );

        $pdo->commit();
        jsonResponse(['success' => true, 'message' => 'Pengguna berhasil ditambahkan.']);
    } catch (Throwable $e) {
        $pdo->rollBack();
        jsonResponse(['success' => false, 'message' => 'Gagal menyimpan pengguna (NIS/Username/Email mungkin sudah terdaftar).'], 409);
    }
}

if ($action === 'update_roles') {
    $targetId = (int) ($input['user_id'] ?? 0);
    $roles = $input['roles'] ?? [];
    $isActive = isset($input['is_active']) ? (int) $input['is_active'] : 1;

    if (!is_array($roles)) {
        $roles = [];
    }
    $roles = array_values(array_intersect($roles, ['admin', 'guru', 'murid']));
    if ($targetId <= 0 || empty($roles)) {
        jsonResponse(['success' => false, 'message' => 'Pilih minimal 1 role yang valid.'], 422);
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE users SET default_role = :def, is_active = :act WHERE id = :id')
            ->execute([':def' => $roles[0], ':act' => $isActive ? 1 : 0, ':id' => $targetId]);
        $pdo->prepare('DELETE FROM user_roles WHERE user_id = :id')->execute([':id' => $targetId]);
        $insRole = $pdo->prepare('INSERT INTO user_roles (user_id, role) VALUES (:uid, :role)');
        foreach ($roles as $r) {
            $insRole->execute([':uid' => $targetId, ':role' => $r]);
        }

        logActivity($pdo, (int) $user['id'], 'admin', 'UPDATE', 'pengguna', 'users', $targetId,
            $user['full_name'] . " memperbarui hak akses multi-role user #$targetId.",
            ['roles' => $roles, 'is_active' => $isActive]
        );

        $pdo->commit();
        jsonResponse(['success' => true, 'message' => 'Hak akses multi-role pengguna berhasil diperbarui.']);
    } catch (Throwable $e) {
        $pdo->rollBack();
        jsonResponse(['success' => false, 'message' => 'Gagal memperbarui hak akses pengguna.'], 500);
    }
}

if ($action === 'delete') {
    $targetId = (int) ($input['user_id'] ?? 0);
    if ($targetId <= 0 || $targetId === (int) $user['id']) {
        jsonResponse(['success' => false, 'message' => 'Tidak dapat menghapus akun yang sedang digunakan.'], 400);
    }

    $stmt = $pdo->prepare('SELECT full_name, username FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $targetId]);
    $target = $stmt->fetch();
    if (!$target) {
        jsonResponse(['success' => false, 'message' => 'Pengguna tidak ditemukan.'], 404);
    }

    $pdo->prepare('DELETE FROM users WHERE id = :id')->execute([':id' => $targetId]);
    logActivity($pdo, (int) $user['id'], 'admin', 'DELETE', 'pengguna', 'users', $targetId,
        $user['full_name'] . ' menghapus pengguna: ' . $target['full_name'] . ' (' . $target['username'] . ').'
    );

    jsonResponse(['success' => true, 'message' => 'Pengguna berhasil dihapus.']);
}

jsonResponse(['success' => false, 'message' => 'Aksi tidak dikenali.'], 400);
