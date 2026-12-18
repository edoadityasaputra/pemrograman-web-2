<?php
/**
 * API Members — Delete
 * POST /api/members/delete.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();
AuthMiddleware::requirePermission('data_anggota', 'delete');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

$input = getInput();
$db = getDB();

$id = (int)($input['id'] ?? 0);
if ($id <= 0) error('ID tidak valid', 422);

$stmt = $db->prepare("SELECT id, nama, nomor_anggota FROM members WHERE id = ? AND deleted_at IS NULL LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) notFound('Anggota tidak ditemukan');
$member = $result->fetch_assoc();

// Cek apakah masih ada peminjaman aktif
$stmt = $db->prepare("SELECT COUNT(*) AS total FROM loans WHERE member_id = ? AND status IN ('dipinjam','terlambat','menunggu')");
$stmt->bind_param('i', $id);
$stmt->execute();
$aktif = (int) $stmt->get_result()->fetch_assoc()['total'];

if ($aktif > 0) {
    error('Tidak bisa dihapus. Anggota masih punya ' . $aktif . ' peminjaman aktif.', 400);
}

$stmt = $db->prepare("UPDATE members SET deleted_at = NOW() WHERE id = ?");
$stmt->bind_param('i', $id);
if (!$stmt->execute()) error('Gagal menghapus', 500);

$userId = $_SESSION['user_id'] ?? 0;
$log = $db->prepare("INSERT INTO activity_logs (user_id, aksi, modul, keterangan) VALUES (?, 'delete', 'members', ?)");
$ket = "Hapus anggota: " . $member['nama'] . " (" . $member['nomor_anggota'] . ")";
$log->bind_param('is', $userId, $ket);
$log->execute();

success('Anggota berhasil dihapus');