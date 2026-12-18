<?php
/**
 * API Users — Toggle Status
 * POST /api/users/toggle-status.php
 * Body: { id }
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

if (isset($_SESSION['role']) && $_SESSION['role'] !== 'admin') {
    forbidden('Hanya admin yang dapat mengubah status');
}

$input = getInput();
$db = getDB();

$id = (int)(isset($input['id']) ? $input['id'] : 0);
if ($id <= 0) error('ID tidak valid', 422);

$myId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
if ($id == $myId) error('Tidak bisa mengubah status akun sendiri', 400);

$stmt = $db->prepare("SELECT id, nama, username, status FROM users WHERE id = ? AND deleted_at IS NULL LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) notFound('User tidak ditemukan');
$u = $res->fetch_assoc();

$new_status = $u['status'] === 'aktif' ? 'nonaktif' : 'aktif';

$stmt = $db->prepare("UPDATE users SET status = ? WHERE id = ?");
$stmt->bind_param('si', $new_status, $id);
if (!$stmt->execute()) error('Gagal update status: ' . $stmt->error, 500);

$log = $db->prepare("INSERT INTO activity_logs (user_id, aksi, modul, keterangan) VALUES (?, 'toggle_status', 'users', ?)");
$ket = "Ubah status user " . $u['username'] . " → " . $new_status;
$log->bind_param('is', $myId, $ket);
$log->execute();

success('Status user diubah menjadi ' . $new_status, array('status' => $new_status));