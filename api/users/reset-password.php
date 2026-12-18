<?php
/**
 * API Users — Reset Password
 * POST /api/users/reset-password.php
 * Body: { id, new_password }
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

if (isset($_SESSION['role']) && $_SESSION['role'] !== 'admin') {
    forbidden('Hanya admin yang dapat reset password');
}

$input = getInput();
$db = getDB();

$id           = (int)(isset($input['id']) ? $input['id'] : 0);
$new_password = isset($input['new_password']) ? $input['new_password'] : '';

if ($id <= 0) error('ID tidak valid', 422);
if ($new_password === '') validationError(array('new_password' => 'Password baru wajib diisi'));
if (strlen($new_password) < 6) validationError(array('new_password' => 'Password minimal 6 karakter'));

$stmt = $db->prepare("SELECT id, nama, username FROM users WHERE id = ? AND deleted_at IS NULL LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) notFound('User tidak ditemukan');
$u = $res->fetch_assoc();

$hashed = password_hash($new_password, PASSWORD_BCRYPT);
$stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
$stmt->bind_param('si', $hashed, $id);
if (!$stmt->execute()) error('Gagal reset password: ' . $stmt->error, 500);

$userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
$log = $db->prepare("INSERT INTO activity_logs (user_id, aksi, modul, keterangan) VALUES (?, 'reset_password', 'users', ?)");
$ket = "Reset password user: " . $u['username'];
$log->bind_param('is', $userId, $ket);
$log->execute();

success('Password berhasil direset');