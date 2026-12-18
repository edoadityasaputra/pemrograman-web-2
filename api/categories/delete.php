<?php
/**
 * API Categories — Delete
 * POST /api/categories/delete.php
 * Body: { id }
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();
AuthMiddleware::requirePermission('data_kategori', 'delete');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

$input = getInput();
$db = getDB();

$id = (int)($input['id'] ?? 0);
if ($id <= 0) error('ID tidak valid', 422);

// Cek kategori ada
$stmt = $db->prepare("SELECT id, nama FROM categories WHERE id = ? AND deleted_at IS NULL LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) notFound('Kategori tidak ditemukan');
$kat = $result->fetch_assoc();

// Cek apakah masih dipakai buku
$stmt = $db->prepare("SELECT COUNT(*) AS total FROM books WHERE kategori_id = ? AND deleted_at IS NULL");
$stmt->bind_param('i', $id);
$stmt->execute();
$dipakai = (int) $stmt->get_result()->fetch_assoc()['total'];

if ($dipakai > 0) {
    error('Tidak bisa dihapus. Masih ada ' . $dipakai . ' buku dengan kategori ini.', 400);
}

// Soft delete
$stmt = $db->prepare("UPDATE categories SET deleted_at = NOW() WHERE id = ?");
$stmt->bind_param('i', $id);
if (!$stmt->execute()) error('Gagal menghapus', 500);

// Log
$userId = $_SESSION['user_id'] ?? 0;
$log = $db->prepare("INSERT INTO activity_logs (user_id, aksi, modul, keterangan) VALUES (?, 'delete', 'categories', ?)");
$ket = "Hapus kategori: " . $kat['nama'];
$log->bind_param('is', $userId, $ket);
$log->execute();

success('Kategori berhasil dihapus');