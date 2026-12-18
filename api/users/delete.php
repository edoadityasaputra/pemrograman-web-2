<?php
/**
 * API Users — Delete
 * POST /api/users/delete.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

if (isset($_SESSION['role']) && $_SESSION['role'] !== 'admin') {
    forbidden('Hanya admin yang dapat menghapus user');
}

$input = getInput();
$db = getDB();

$id = (int)(isset($input['id']) ? $input['id'] : 0);
if ($id <= 0) error('ID tidak valid', 422);

$myId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
if ($id == $myId) error('Tidak bisa menghapus akun sendiri', 400);

$stmt = $db->prepare("SELECT id, nama, username FROM users WHERE id = ? AND deleted_at IS NULL LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) notFound('User tidak ditemukan');
$u = $res->fetch_assoc();

// Cek apakah user punya aktivitas terkait (loans)
$stmt = $db->prepare("SELECT COUNT(*) AS t FROM loans WHERE petugas_id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$pinjam = (int) $stmt->get_result()->fetch_assoc()['t'];

// Soft delete (biar aktivitas tetap terjaga)
$stmt = $db->prepare("UPDATE users SET deleted_at = NOW(), status = 'nonaktif' WHERE id = ?");
$stmt->bind_param('i', $id);
if (!$stmt->execute()) error('Gagal menghapus: ' . $stmt->error, 500);

// Log
$log = $db->prepare("INSERT INTO activity_logs (user_id, aksi, modul, keterangan) VALUES (?, 'delete', 'users', ?)");
$ket = "Hapus user: " . $u['nama'] . " (" . $u['username'] . ")";
$log->bind_param('is', $myId, $ket);
$log->execute();

success('User berhasil dihapus');