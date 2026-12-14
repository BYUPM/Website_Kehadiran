<?php
declare(strict_types=1);

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'db_absensi_pkl');
define('DB_USER', 'root');
define('DB_PASS', '');

/**
 * Split a SQL script into individual executable statements while respecting quotes and comments.
 */
function splitSqlStatements(string $sql): array
{
    $lines = preg_split("/\r\n|\n|\r/", $sql) ?: [];
    $cleaned = [];
    foreach ($lines as $line) {
        $trimmed = ltrim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '--')) {
            continue;
        }
        $cleaned[] = $line;
    }
    $body = implode("\n", $cleaned);

    $statements = [];
    $current = '';
    $inSingle = false;
    $inDouble = false;
    $len = strlen($body);

    for ($i = 0; $i < $len; $i++) {
        $ch = $body[$i];
        $prev = $i > 0 ? $body[$i - 1] : '';

        if ($ch === "'" && !$inDouble && $prev !== '\\') {
            $inSingle = !$inSingle;
        } elseif ($ch === '"' && !$inSingle && $prev !== '\\') {
            $inDouble = !$inDouble;
        } elseif ($ch === ';' && !$inSingle && !$inDouble) {
            $stmt = trim($current);
            if ($stmt !== '') {
                $statements[] = $stmt;
            }
            $current = '';
            continue;
        }

        $current .= $ch;
    }

    $tail = trim($current);
    if ($tail !== '') {
        $statements[] = $tail;
    }

    return $statements;
}

/**
 * Auto-initialize schema & dummy data from database.sql if tables are missing.
 */
function ensureDatabaseInitialized(PDO $pdo): void
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = :db AND table_name = :tbl'
    );
    $stmt->execute([':db' => DB_NAME, ':tbl' => 'classes']);
    if ((int) $stmt->fetchColumn() > 0) {
        return;
    }

    $sqlFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'database.sql';
    if (!is_file($sqlFile)) {
        throw new RuntimeException('File database.sql tidak ditemukan.');
    }

    $sql = file_get_contents($sqlFile);
    if ($sql === false) {
        throw new RuntimeException('Gagal membaca file database.sql.');
    }

    foreach (splitSqlStatements($sql) as $query) {
        $pdo->exec($query);
    }
}

function getPDO(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $serverDsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', DB_HOST, DB_PORT);
        $pdo = new PDO($serverDsn, DB_USER, DB_PASS, $options);
        $pdo->exec(sprintf(
            'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
            DB_NAME
        ));
        $pdo->exec(sprintf('USE `%s`', DB_NAME));
        $pdo->exec("SET time_zone = '+07:00'");

        ensureDatabaseInitialized($pdo);
        return $pdo;
    } catch (Throwable $e) {
        http_response_code(500);
        if (str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/api/')) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'message' => 'Koneksi/Inisialisasi database gagal: ' . $e->getMessage(),
            ]);
            exit;
        }
        die(
            '<h2>Koneksi / Inisialisasi Database Gagal</h2>'
            . '<p>Pastikan MySQL di Laragon sudah menyala (hijau). Detail error:</p>'
            . '<pre>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre>'
        );
    }
}
