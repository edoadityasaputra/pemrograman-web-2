<?php
/**
 * API Ebooks — Delete Access
 * POST /api/ebooks/access-delete.php
 * Body: { ebook_id }
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

$input = getInput();
$db = getDB();

$ebook_id = (int)(isset($input['ebook_id']) ? $input['ebook_id'] : 0);
if ($ebook_id <= 0) error('ID ebook tidak valid', 422);

$stmt = $db->prepare("SELECT id FROM ebook_access WHERE ebook_id = ? LIMIT 1");
$stmt->bind_param('i', $ebook_id);
$stmt->execute();
if ($stmt->get_result()->num_rows === 0) notFound('Akses tidak ditemukan');

$stmt = $db->prepare("DELETE FROM ebook_access WHERE ebook_id = ?");
$stmt->bind_param('i', $ebook_id);
if (!$stmt->execute()) error('Gagal menghapus: ' . $stmt->error, 500);

$userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
$log = $db->prepare("INSERT INTO activity_logs (user_id, aksi, modul, keterangan) VALUES (?, 'delete', 'ebook_access', ?)");
$ket = "Hapus akses e-book ID $ebook_id";
$log->bind_param('is', $userId, $ket);
$log->execute();

success('Akses berhasil dihapus');