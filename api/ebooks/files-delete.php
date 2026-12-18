<?php
/**
 * API Ebooks — Delete File
 * POST /api/ebooks/files-delete.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

$input = getInput();
$db = getDB();

$id = (int)(isset($input['id']) ? $input['id'] : 0);
if ($id <= 0) error('ID tidak valid', 422);

$stmt = $db->prepare("SELECT id, file_url FROM ebook_files WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) notFound('File e-book tidak ditemukan');
$ef = $res->fetch_assoc();

// Hapus akses terkait
$db->query("DELETE FROM ebook_access WHERE ebook_id = " . (int)$id);

// Hapus record
$stmt = $db->prepare("DELETE FROM ebook_files WHERE id = ?");
$stmt->bind_param('i', $id);
if (!$stmt->execute()) error('Gagal menghapus: ' . $stmt->error, 500);

// Hapus file fisik
if (!empty($ef['file_url'])) {
    $path = __DIR__ . '/../../public' . str_replace('/perpus_mikhb/public', '', $ef['file_url']);
    if (file_exists($path) && is_file($path)) @unlink($path);
}

$userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
$log = $db->prepare("INSERT INTO activity_logs (user_id, aksi, modul, keterangan) VALUES (?, 'delete', 'ebooks', ?)");
$ket = "Hapus e-book ID $id";
$log->bind_param('is', $userId, $ket);
$log->execute();

success('File e-book berhasil dihapus');