<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

define('APP_NAME', 'PKL Hadir+');
define('APP_SUBTITLE', 'Sistem Absensi Siswa PKL');
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_ROOT', ROOT_PATH . DIRECTORY_SEPARATOR . 'uploads');
define('MAX_UPLOAD_BYTES', 5 * 1024 * 1024); // 5 MB

// Jam batas terlambat check-in (08:00:00 WIB)
define('CHECK_IN_LATE_TIME', '08:00:00');

/**
 * Resolve base URL path dynamically so it works on both
 * http://websitepkl.test/ and http://localhost/websitePKL/
 */
function appBasePath(): string
{
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $dir = str_replace('\\', '/', dirname($scriptName));

    // Normalize when called inside /api/ or /views/
    foreach (['/api', '/views', '/includes', '/config'] as $sub) {
        if (str_ends_with($dir, $sub)) {
            $dir = substr($dir, 0, -strlen($sub));
            break;
        }
    }

    $dir = rtrim($dir, '/');
    return ($dir === '' || $dir === '.') ? '' : $dir;
}

function appUrl(string $path = ''): string
{
    $base = appBasePath();
    $clean = ltrim($path, '/');
    return $clean === '' ? ($base === '' ? '/' : $base . '/') : $base . '/' . $clean;
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function jsonResponse(array $payload, int $statusCode = 200): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function nowMicro(): string
{
    $dt = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
    return $dt->format('Y-m-d H:i:s.v');
}
