<?php
/**
 * API Ebooks — Update File Record
 * POST /api/ebooks/files-update.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

$input = getInput();
$db = getDB();

$id          = (int)(isset($input['id']) ? $input['id'] : 0);
$deskripsi   = trim(isset($input['deskripsi']) ? $input['deskripsi'] : '');
$status      = isset($input['status']) ? $input['status'] : 'aktif';

if ($id <= 0) error('ID tidak valid', 422);

$stmt = $db->prepare("SELECT id, file_url FROM ebook_files WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) notFound('File e-book tidak ditemukan');
$old = $res->fetch_assoc();

$allowed_status = array('aktif','nonaktif');
if (!in_array($status, $allowed_status)) $status = 'aktif';

// Kalau ada file baru, ganti
$new_file_url = trim(isset($input['file_url']) ? $input['file_url'] : '');
$file_url = $old['file_url'];
$format = null;
$ukuran_file = null;

if ($new_file_url !== '' && $new_file_url !== $old['file_url']) {
    // Hapus file lama
    if (!empty($old['file_url'])) {
        $old_path = __DIR__ . '/../../public' . str_replace('/perpus_mikhb/public', '', $old['file_url']);
        if (file_exists($old_path) && is_file($old_path)) @unlink($old_path);
    }
    $file_url = $new_file_url;

    if (isset($input['format'])) $format = $input['format'];
    if (isset($input['ukuran_file'])) $ukuran_file = (int) $input['ukuran_file'];

    $stmt = $db->prepare("UPDATE ebook_files SET file_url = ?, format = ?, ukuran_file = ?, deskripsi = ?, status = ? WHERE id = ?");
    $stmt->bind_param('ssissi', $file_url, $format, $ukuran_file, $deskripsi, $status, $id);
} else {
    $stmt = $db->prepare("UPDATE ebook_files SET deskripsi = ?, status = ? WHERE id = ?");
    $stmt->bind_param('ssi', $deskripsi, $status, $id);
}

if (!$stmt->execute()) error('Gagal update: ' . $stmt->error, 500);

$userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
$log = $db->prepare("INSERT INTO activity_logs (user_id, aksi, modul, keterangan) VALUES (?, 'update', 'ebooks', ?)");
$ket = "Update e-book ID $id";
$log->bind_param('is', $userId, $ket);
$log->execute();

success('File e-book berhasil diupdate');