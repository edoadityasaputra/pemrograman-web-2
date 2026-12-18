<?php
/**
 * API Ebooks — Create File Record
 * POST /api/ebooks/files-create.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

$input = getInput();
$db = getDB();

$book_id     = (int)(isset($input['book_id']) ? $input['book_id'] : 0);
$file_url    = trim(isset($input['file_url']) ? $input['file_url'] : '');
$format      = isset($input['format']) ? $input['format'] : 'pdf';
$ukuran_file = (int)(isset($input['ukuran_file']) ? $input['ukuran_file'] : 0);
$deskripsi   = trim(isset($input['deskripsi']) ? $input['deskripsi'] : '');
$status      = isset($input['status']) ? $input['status'] : 'aktif';

$errors = array();
if ($book_id <= 0) $errors['book_id'] = 'Buku wajib dipilih';
if ($file_url === '') $errors['file_url'] = 'File e-book wajib di-upload';

$allowed_format = array('pdf','epub','mobi');
if (!in_array($format, $allowed_format)) $format = 'pdf';

$allowed_status = array('aktif','nonaktif');
if (!in_array($status, $allowed_status)) $status = 'aktif';

if (!empty($errors)) validationError($errors);

// Cek buku
$stmt = $db->prepare("SELECT id, judul FROM books WHERE id = ? AND deleted_at IS NULL LIMIT 1");
$stmt->bind_param('i', $book_id);
$stmt->execute();
if ($stmt->get_result()->num_rows === 0) error('Buku tidak ditemukan', 404);

// Cek duplikat (1 buku boleh punya max 1 file)
$stmt = $db->prepare("SELECT id FROM ebook_files WHERE book_id = ? LIMIT 1");
$stmt->bind_param('i', $book_id);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    validationError(array('book_id' => 'Buku ini sudah punya file e-book. Edit file yang ada.'));
}

$stmt = $db->prepare("
    INSERT INTO ebook_files (book_id, file_url, format, ukuran_file, deskripsi, status)
    VALUES (?, ?, ?, ?, ?, ?)
");
$stmt->bind_param('ississ', $book_id, $file_url, $format, $ukuran_file, $deskripsi, $status);
if (!$stmt->execute()) error('Gagal menyimpan: ' . $stmt->error, 500);

$new_id = $stmt->insert_id;

$userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
$log = $db->prepare("INSERT INTO activity_logs (user_id, aksi, modul, keterangan) VALUES (?, 'create', 'ebooks', ?)");
$ket = "Upload e-book (book_id: $book_id)";
$log->bind_param('is', $userId, $ket);
$log->execute();

success('File e-book berhasil disimpan', array('id' => $new_id));