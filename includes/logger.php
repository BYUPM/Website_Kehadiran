<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

function getClientIp(): string
{
    $candidates = [
        $_SERVER['HTTP_CF_CONNECTING_IP'] ?? '',
        $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '',
        $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
    ];

    foreach ($candidates as $raw) {
        if ($raw === '') {
            continue;
        }
        $first = trim(explode(',', $raw)[0]);
        if (filter_var($first, FILTER_VALIDATE_IP)) {
            return $first;
        }
    }

    return '127.0.0.1';
}

function getUserAgent(): string
{
    return substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown-Agent'), 0, 500);
}

function parseDeviceSummary(string $ua): string
{
    $os = 'Unknown OS';
    if (preg_match('/Android/i', $ua)) {
        $os = 'Android Mobile';
    } elseif (preg_match('/iPhone|iPad|iPod/i', $ua)) {
        $os = 'iOS Device';
    } elseif (preg_match('/Windows NT/i', $ua)) {
        $os = 'Windows Desktop';
    } elseif (preg_match('/Macintosh|Mac OS X/i', $ua)) {
        $os = 'macOS Desktop';
    } elseif (preg_match('/Linux/i', $ua)) {
        $os = 'Linux Desktop';
    }

    $browser = 'Browser';
    if (preg_match('/Edg/i', $ua)) {
        $browser = 'Edge';
    } elseif (preg_match('/Chrome/i', $ua)) {
        $browser = 'Chrome';
    } elseif (preg_match('/Firefox/i', $ua)) {
        $browser = 'Firefox';
    } elseif (preg_match('/Safari/i', $ua)) {
        $browser = 'Safari';
    }

    return $os . ' • ' . $browser;
}

/**
 * Record login success, login failed, logout, or role switch into auth_role_logs.
 */
function logAuthRole(
    PDO $pdo,
    ?int $userId,
    string $usernameAttempted,
    string $eventType,
    ?string $roleBefore = null,
    ?string $roleAfter = null
): void {
    $ua = getUserAgent();
    $stmt = $pdo->prepare(
        'INSERT INTO auth_role_logs
            (user_id, username_attempted, event_type, role_before, role_after, ip_address, user_agent, device_summary, created_at)
         VALUES
            (:user_id, :username_attempted, :event_type, :role_before, :role_after, :ip_address, :user_agent, :device_summary, :created_at)'
    );
    $stmt->execute([
        ':user_id'            => $userId,
        ':username_attempted' => substr($usernameAttempted, 0, 100),
        ':event_type'         => $eventType,
        ':role_before'        => $roleBefore,
        ':role_after'         => $roleAfter,
        ':ip_address'         => getClientIp(),
        ':user_agent'         => $ua,
        ':device_summary'     => parseDeviceSummary($ua),
        ':created_at'         => nowMicro(),
    ]);
}

/**
 * Record daily operational activity (CREATE, UPDATE, DELETE, UPLOAD_FOTO) into activity_logs.
 */
function logActivity(
    PDO $pdo,
    ?int $userId,
    string $activeRole,
    string $actionType,
    string $module,
    ?string $targetTable,
    ?int $targetId,
    string $description,
    array $meta = []
): void {
    $stmt = $pdo->prepare(
        'INSERT INTO activity_logs
            (user_id, active_role, action_type, module, target_table, target_id, description, meta_json, ip_address, user_agent, created_at)
         VALUES
            (:user_id, :active_role, :action_type, :module, :target_table, :target_id, :description, :meta_json, :ip_address, :user_agent, :created_at)'
    );
    $stmt->execute([
        ':user_id'      => $userId,
        ':active_role'  => $activeRole,
        ':action_type'  => $actionType,
        ':module'       => $module,
        ':target_table' => $targetTable,
        ':target_id'    => $targetId,
        ':description'  => $description,
        ':meta_json'    => empty($meta) ? null : json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ':ip_address'   => getClientIp(),
        ':user_agent'   => getUserAgent(),
        ':created_at'   => nowMicro(),
    ]);
}
