<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$pdo = getPDO();
$user = requireAuth($pdo);
$scope = trim((string) ($_GET['scope'] ?? 'admin_auth'));

if ($scope === 'admin_auth') {
    if ($user['active_role'] !== 'admin') {
        jsonResponse(['success' => false, 'message' => 'Akses khusus Admin.'], 403);
    }

    $eventFilter = trim((string) ($_GET['event_type'] ?? ''));
    $search = trim((string) ($_GET['q'] ?? ''));

    $sql = 'SELECT arl.*, u.full_name, u.nis_nip
            FROM auth_role_logs arl
            LEFT JOIN users u ON u.id = arl.user_id
            WHERE 1=1';
    $params = [];

    if ($eventFilter !== '' && in_array($eventFilter, ['login_success', 'login_failed', 'logout', 'role_switch'], true)) {
        $sql .= ' AND arl.event_type = :evt';
        $params[':evt'] = $eventFilter;
    }
    if ($search !== '') {
        $sql .= ' AND (arl.username_attempted LIKE :q1 OR u.full_name LIKE :q2 OR arl.ip_address LIKE :q3 OR arl.device_summary LIKE :q4)';
        $like = '%' . $search . '%';
        $params[':q1'] = $like;
        $params[':q2'] = $like;
        $params[':q3'] = $like;
        $params[':q4'] = $like;
    }

    $sql .= ' ORDER BY arl.created_at DESC LIMIT 80';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    jsonResponse([
        'success' => true,
        'server_time' => date('H:i:s'),
        'rows' => $stmt->fetchAll(),
    ]);
}

if ($scope === 'admin_activity') {
    if ($user['active_role'] !== 'admin') {
        jsonResponse(['success' => false, 'message' => 'Akses khusus Admin.'], 403);
    }

    $actionFilter = trim((string) ($_GET['action_type'] ?? ''));
    $search = trim((string) ($_GET['q'] ?? ''));

    $sql = 'SELECT al.*, u.full_name, u.username
            FROM activity_logs al
            LEFT JOIN users u ON u.id = al.user_id
            WHERE 1=1';
    $params = [];

    if ($actionFilter !== '' && in_array($actionFilter, ['CREATE', 'UPDATE', 'DELETE', 'UPLOAD_FOTO'], true)) {
        $sql .= ' AND al.action_type = :act';
        $params[':act'] = $actionFilter;
    }
    if ($search !== '') {
        $sql .= ' AND (al.description LIKE :q1 OR al.module LIKE :q2 OR u.full_name LIKE :q3 OR u.username LIKE :q4)';
        $like = '%' . $search . '%';
        $params[':q1'] = $like;
        $params[':q2'] = $like;
        $params[':q3'] = $like;
        $params[':q4'] = $like;
    }

    $sql .= ' ORDER BY al.created_at DESC LIMIT 100';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    jsonResponse([
        'success' => true,
        'server_time' => date('H:i:s'),
        'rows' => $stmt->fetchAll(),
    ]);
}

jsonResponse(['success' => false, 'message' => 'Scope log tidak valid.'], 400);
