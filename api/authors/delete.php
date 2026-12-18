<?php
/**
 * API Authors — Delete
 * POST /api/authors/delete.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();
AuthMiddleware::requirePermission('data_penulis', 'delete');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

$input = getInput();
$db = getDB();

$id = (int)($input['id'] ?? 0);
if ($id <= 0) error('ID tidak valid', 422);

$stmt = $db->prepare("SELECT id, nama FROM authors WHERE id = ? AND deleted_at IS NULL LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) notFound('Penulis tidak ditemukan');
$penulis = $result->fetch_assoc();

$stmt = $db->prepare("SELECT COUNT(*) AS total FROM books WHERE penulis_id = ? AND deleted_at IS NULL");
$stmt->bind_param('i', $id);
$stmt->execute();
$dipakai = (int) $stmt->get_result()->fetch_assoc()['total'];

if ($dipakai > 0) {
    error('Tidak bisa dihapus. Masih ada ' . $dipakai . ' buku dari penulis ini.', 400);
}

$stmt = $db->prepare("UPDATE authors SET deleted_at = NOW() WHERE id = ?");
$stmt->bind_param('i', $id);
if (!$stmt->execute()) error('Gagal menghapus', 500);

$userId = $_SESSION['user_id'] ?? 0;
$log = $db->prepare("INSERT INTO activity_logs (user_id, aksi, modul, keterangan) VALUES (?, 'delete', 'authors', ?)");
$ket = "Hapus penulis: " . $penulis['nama'];
$log->bind_param('is', $userId, $ket);
$log->execute();

success('Penulis berhasil dihapus');