<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';

/**
 * Handle image file upload from $_FILES[$field] safely.
 * Returns relative path e.g. "uploads/attendance/att_20261201_abc123.jpg".
 */
function saveUploadedImage(string $fieldName, string $subFolder, string $prefix = 'img'): array
{
    if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'error' => 'File foto wajib dilampirkan.', 'path' => null];
    }

    $file = $_FILES[$fieldName];
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return ['ok' => false, 'error' => 'Ukuran file melebihi batas server (maks ' . ini_get('upload_max_filesize') . ').', 'path' => null];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Gagal mengunggah file (kode error: ' . $file['error'] . ').', 'path' => null];
    }

    if ($file['size'] <= 0 || $file['size'] > MAX_UPLOAD_BYTES) {
        return ['ok' => false, 'error' => 'Ukuran foto maksimal 5 MB.', 'path' => null];
    }

    $mime = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? (string) finfo_file($finfo, $file['tmp_name']) : '';
        if ($finfo) {
            finfo_close($finfo);
        }
    }
    if ($mime === '' && function_exists('getimagesize')) {
        $info = @getimagesize($file['tmp_name']);
        if (is_array($info) && !empty($info['mime'])) {
            $mime = (string) $info['mime'];
        }
    }

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowedMimes[$mime])) {
        return ['ok' => false, 'error' => 'Format file harus JPG, PNG, atau WEBP.', 'path' => null];
    }

    $ext = $allowedMimes[$mime];
    $safeFolder = preg_replace('/[^a-zA-Z0-9_-]/', '', $subFolder);
    $targetDir = UPLOAD_ROOT . DIRECTORY_SEPARATOR . $safeFolder;
    if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
        return ['ok' => false, 'error' => 'Direktori upload server tidak dapat dibuat.', 'path' => null];
    }

    $filename = sprintf('%s_%s_%s.%s', $prefix, date('Ymd_His'), bin2hex(random_bytes(5)), $ext);
    $destPath = $targetDir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['ok' => false, 'error' => 'Gagal menyimpan foto ke server.', 'path' => null];
    }

    return [
        'ok'   => true,
        'path' => 'uploads/' . $safeFolder . '/' . $filename,
        'mime' => $mime,
        'size' => (int) $file['size'],
    ];
}
