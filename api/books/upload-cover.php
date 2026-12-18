<?php
/**
 * API Books — Upload Cover
 * POST /api/books/upload-cover.php
 * Form-data: cover (file)
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error('Metode tidak diizinkan', 405);
}

if (!isset($_FILES['cover']) || $_FILES['cover']['error'] !== UPLOAD_ERR_OK) {
    $msg = 'File tidak ditemukan atau gagal di-upload';
    if (isset($_FILES['cover']['error'])) {
        switch ($_FILES['cover']['error']) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                $msg = 'Ukuran file terlalu besar';
                break;
            case UPLOAD_ERR_PARTIAL:
                $msg = 'Upload tidak selesai, coba lagi';
                break;
            case UPLOAD_ERR_NO_FILE:
                $msg = 'Tidak ada file yang dipilih';
                break;
        }
    }
    error($msg, 400);
}

$file = $_FILES['cover'];

// Validasi ukuran (max 2MB)
if ($file['size'] > 2 * 1024 * 1024) {
    error('Ukuran file maksimal 2MB', 422);
}
if ($file['size'] === 0) {
    error('File kosong', 422);
}

// Validasi MIME
$allowed_mime = array('image/jpeg', 'image/jpg', 'image/png', 'image/webp');
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime  = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!in_array($mime, $allowed_mime)) {
    error('Format file harus JPG, PNG, atau WEBP', 422);
}

// Validasi ekstensi
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if (!in_array($ext, array('jpg', 'jpeg', 'png', 'webp'))) {
    error('Ekstensi file tidak valid', 422);
}

// Validasi gambar asli
$img_info = @getimagesize($file['tmp_name']);
if ($img_info === false) {
    error('File bukan gambar yang valid', 422);
}

// Generate nama file unik
$new_name = 'cover_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;

// Path folder upload
$upload_dir = __DIR__ . '/../../public/uploads/covers/';

if (!is_dir($upload_dir)) {
    if (!mkdir($upload_dir, 0755, true)) {
        error('Folder upload tidak dapat dibuat', 500);
    }
}

if (!is_writable($upload_dir)) {
    error('Folder upload tidak dapat ditulis. Cek permission (755).', 500);
}

$target = $upload_dir . $new_name;

if (!move_uploaded_file($file['tmp_name'], $target)) {
    error('Gagal menyimpan file', 500);
}

@chmod($target, 0644);

// ============================================
// URL yang disimpan ke database
// ============================================
// LOKAL: /uploads/covers/xxx.png
// (DocumentRoot sudah di public/, jadi tidak perlu prefix /perpus_mikhb/public)
$cover_url = '/uploads/covers/' . $new_name;

success('Cover berhasil di-upload', array(
    'cover_url' => $cover_url,
    'filename'  => $new_name,
    'size'      => $file['size'],
    'mime'      => $mime
));