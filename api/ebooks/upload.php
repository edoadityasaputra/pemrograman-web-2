<?php
/**
 * API Ebooks — Upload File (PDF/EPUB)
 * POST /api/ebooks/upload.php
 * Form-data: ebook (file)
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

if (!isset($_FILES['ebook']) || $_FILES['ebook']['error'] !== UPLOAD_ERR_OK) {
    $msg = 'File tidak ditemukan atau gagal di-upload';
    if (isset($_FILES['ebook']['error'])) {
        switch ($_FILES['ebook']['error']) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                $msg = 'Ukuran file terlalu besar';
                break;
            case UPLOAD_ERR_NO_FILE:
                $msg = 'Tidak ada file yang dipilih';
                break;
        }
    }
    error($msg, 400);
}

$file = $_FILES['ebook'];

// Validasi ukuran (max 50MB)
$max_size = 50 * 1024 * 1024;
if ($file['size'] > $max_size) {
    error('Ukuran file maksimal 50MB', 422);
}
if ($file['size'] === 0) {
    error('File kosong', 422);
}

// Validasi MIME
$allowed_mime = array(
    'application/pdf',
    'application/epub+zip',
    'application/x-mobipocket-ebook'
);
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime  = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!in_array($mime, $allowed_mime)) {
    error('Format harus PDF, EPUB, atau MOBI', 422);
}

// Validasi ekstensi
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$allowed_ext = array('pdf', 'epub', 'mobi');
if (!in_array($ext, $allowed_ext)) {
    error('Ekstensi file tidak valid (harus pdf, epub, atau mobi)', 422);
}

// Tentukan format
$format = 'pdf';
if ($ext === 'epub') $format = 'epub';
elseif ($ext === 'mobi') $format = 'mobi';

// Generate nama file
$new_name = 'ebook_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;

// Path folder
$upload_dir = __DIR__ . '/../../public/uploads/ebooks/';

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
// URL relatif — LOKAL
// DocumentRoot sudah di public/, jadi tidak perlu prefix /perpus_mikhb/public
// ============================================
$file_url = '/uploads/ebooks/' . $new_name;

// Ukuran dalam KB
$size_kb = round($file['size'] / 1024, 2);

success('File e-book berhasil di-upload', array(
    'file_url'   => $file_url,
    'filename'   => $new_name,
    'format'     => $format,
    'ukuran_file'=> $size_kb,
    'mime'       => $mime,
    'size_bytes' => $file['size']
));