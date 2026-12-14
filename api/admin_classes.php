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
    $code = strtoupper(trim((string) ($input['code'] ?? '')));
    $name = trim((string) ($input['name'] ?? ''));
    $department = trim((string) ($input['department'] ?? ''));
    $year = trim((string) ($input['academic_year'] ?? '2026/2027'));

    if ($code === '' || $name === '' || $department === '') {
        jsonResponse(['success' => false, 'message' => 'Kode kelas, nama kelas, dan jurusan wajib diisi.'], 422);
    }

    try {
        $ins = $pdo->prepare('INSERT INTO classes (code, name, department, academic_year) VALUES (:c, :n, :d, :y)');
        $ins->execute([':c' => $code, ':n' => $name, ':d' => $department, ':y' => $year]);
        $newId = (int) $pdo->lastInsertId();

        logActivity($pdo, (int) $user['id'], 'admin', 'CREATE', 'kelas', 'classes', $newId,
            $user['full_name'] . " menambahkan kelas baru: $name ($code)."
        );
        jsonResponse(['success' => true, 'message' => 'Kelas berhasil ditambahkan.']);
    } catch (Throwable $e) {
        jsonResponse(['success' => false, 'message' => 'Kode kelas sudah terdaftar.'], 409);
    }
}

if ($action === 'delete') {
    $classId = (int) ($input['class_id'] ?? 0);
    if ($classId <= 0) {
        jsonResponse(['success' => false, 'message' => 'ID kelas tidak valid.'], 400);
    }
    $stmt = $pdo->prepare('SELECT name, code FROM classes WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $classId]);
    $cls = $stmt->fetch();
    if (!$cls) {
        jsonResponse(['success' => false, 'message' => 'Kelas tidak ditemukan.'], 404);
    }

    $pdo->prepare('DELETE FROM classes WHERE id = :id')->execute([':id' => $classId]);
    logActivity($pdo, (int) $user['id'], 'admin', 'DELETE', 'kelas', 'classes', $classId,
        $user['full_name'] . ' menghapus kelas ' . $cls['name'] . ' (' . $cls['code'] . ').'
    );
    jsonResponse(['success' => true, 'message' => 'Kelas berhasil dihapus.']);
}

jsonResponse(['success' => false, 'message' => 'Aksi tidak valid.'], 400);
