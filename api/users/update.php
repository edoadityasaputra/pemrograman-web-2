<?php
/**
 * API Users — Update
 * POST /api/users/update.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

if (isset($_SESSION['role']) && $_SESSION['role'] !== 'admin') {
    forbidden('Hanya admin yang dapat mengubah user');
}

$input = getInput();
$db = getDB();

$id       = (int)(isset($input['id']) ? $input['id'] : 0);
$nama     = trim(isset($input['nama']) ? $input['nama'] : '');
$username = trim(isset($input['username']) ? $input['username'] : '');
$email    = trim(isset($input['email']) ? $input['email'] : '');
$role     = isset($input['role']) ? $input['role'] : 'petugas';
$status   = isset($input['status']) ? $input['status'] : 'aktif';
$password = isset($input['password']) ? $input['password'] : '';

if ($id <= 0) error('ID tidak valid', 422);

// Cek user
$stmt = $db->prepare("SELECT id, role FROM users WHERE id = ? AND deleted_at IS NULL LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) notFound('User tidak ditemukan');
$old = $res->fetch_assoc();

$errors = array();
if ($nama === '') $errors['nama'] = 'Nama wajib diisi';
if ($username === '') $errors['username'] = 'Username wajib diisi';
if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) $errors['username'] = 'Username hanya huruf, angka, underscore';
if ($email === '') $errors['email'] = 'Email wajib diisi';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Format email tidak valid';
if ($password !== '' && strlen($password) < 6) $errors['password'] = 'Password minimal 6 karakter';

$allowed_role = array('admin','petugas','pimpinan');
if (!in_array($role, $allowed_role)) $role = 'petugas';

$allowed_status = array('aktif','nonaktif');
if (!in_array($status, $allowed_status)) $status = 'aktif';

// Cegah diri sendiri nonaktif
if ($id == (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0) && $status === 'nonaktif') {
    $errors['status'] = 'Tidak bisa menonaktifkan akun sendiri';
}

if (!empty($errors)) validationError($errors);

// Cek username unik
$stmt = $db->prepare("SELECT id FROM users WHERE username = ? AND id != ? AND deleted_at IS NULL LIMIT 1");
$stmt->bind_param('si', $username, $id);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    validationError(array('username' => 'Username sudah dipakai user lain'));
}

// Cek email unik
$stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ? AND deleted_at IS NULL LIMIT 1");
$stmt->bind_param('si', $email, $id);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    validationError(array('email' => 'Email sudah terdaftar'));
}

// Update
if ($password !== '') {
    $hashed = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $db->prepare("UPDATE users SET nama = ?, username = ?, email = ?, password = ?, role = ?, status = ? WHERE id = ?");
    $stmt->bind_param('ssssssi', $nama, $username, $email, $hashed, $role, $status, $id);
} else {
    $stmt = $db->prepare("UPDATE users SET nama = ?, username = ?, email = ?, role = ?, status = ? WHERE id = ?");
    $stmt->bind_param('sssssi', $nama, $username, $email, $role, $status, $id);
}

if (!$stmt->execute()) error('Gagal update: ' . $stmt->error, 500);

// Log
$userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
$log = $db->prepare("INSERT INTO activity_logs (user_id, aksi, modul, keterangan) VALUES (?, 'update', 'users', ?)");
$ket = "Update user: $nama ($username)";
$log->bind_param('is', $userId, $ket);
$log->execute();

success('User berhasil diupdate');