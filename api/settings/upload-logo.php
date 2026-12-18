<?php
/**
 * API Settings — Upload Logo
 * POST /api/settings/upload-logo.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

if (!isset($_FILES['logo']) || $_FILES['logo']['error'] !== UPLOAD_ERR_OK) {
    error('File tidak ditemukan atau gagal di-upload', 400);
}

$file = $_FILES['logo'];

if ($file['size'] > 2 * 1024 * 1024) error('Ukuran file maksimal 2MB', 422);
if ($file['size'] === 0) error('File kosong', 422);

$allowed_mime = array('image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'image/svg+xml');
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime  = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!in_array($mime, $allowed_mime)) {
    error('Format harus JPG, PNG, WEBP, atau SVG', 422);
}

$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$allowed_ext = array('jpg','jpeg','png','webp','svg');
if (!in_array($ext, $allowed_ext)) error('Ekstensi file tidak valid', 422);

$new_name = 'logo_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
$upload_dir = __DIR__ . '/../../public/uploads/logo/';

if (!is_dir($upload_dir)) {
    if (!mkdir($upload_dir, 0755, true)) error('Folder upload tidak dapat dibuat', 500);
}
if (!is_writable($upload_dir)) error('Folder upload tidak dapat ditulis', 500);

$target = $upload_dir . $new_name;
if (!move_uploaded_file($file['tmp_name'], $target)) error('Gagal menyimpan file', 500);

@chmod($target, 0644);

// ============================================
// URL relatif — LOKAL
// DocumentRoot sudah di public/, jadi tidak perlu prefix /perpus_mikhb/public
// ============================================
$logo_url = '/uploads/logo/' . $new_name;

success('Logo berhasil di-upload', array('logo_url' => $logo_url));