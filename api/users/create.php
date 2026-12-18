<?php
/**
 * API Users — Create
 * POST /api/users/create.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

// Hanya admin yang bisa tambah user
if (isset($_SESSION['role']) && $_SESSION['role'] !== 'admin') {
    forbidden('Hanya admin yang dapat menambah user');
}

$input = getInput();
$db = getDB();

$nama     = trim(isset($input['nama']) ? $input['nama'] : '');
$username = trim(isset($input['username']) ? $input['username'] : '');
$email    = trim(isset($input['email']) ? $input['email'] : '');
$password = isset($input['password']) ? $input['password'] : '';
$role     = isset($input['role']) ? $input['role'] : 'petugas';
$status   = isset($input['status']) ? $input['status'] : 'aktif';

$errors = array();
if ($nama === '') $errors['nama'] = 'Nama wajib diisi';
if ($username === '') $errors['username'] = 'Username wajib diisi';
if (strlen($username) < 4) $errors['username'] = 'Username minimal 4 karakter';
if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) $errors['username'] = 'Username hanya huruf, angka, dan underscore';
if ($email === '') $errors['email'] = 'Email wajib diisi';
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Format email tidak valid';
if ($password === '') $errors['password'] = 'Password wajib diisi';
if (strlen($password) < 6) $errors['password'] = 'Password minimal 6 karakter';

$allowed_role = array('admin','petugas','pimpinan');
if (!in_array($role, $allowed_role)) $role = 'petugas';

$allowed_status = array('aktif','nonaktif');
if (!in_array($status, $allowed_status)) $status = 'aktif';

if (!empty($errors)) validationError($errors);

// Cek username unik
$stmt = $db->prepare("SELECT id FROM users WHERE username = ? AND deleted_at IS NULL LIMIT 1");
$stmt->bind_param('s', $username);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    validationError(array('username' => 'Username sudah dipakai'));
}

// Cek email unik
$stmt = $db->prepare("SELECT id FROM users WHERE email = ? AND deleted_at IS NULL LIMIT 1");
$stmt->bind_param('s', $email);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    validationError(array('email' => 'Email sudah terdaftar'));
}

// Hash password
$hashed = password_hash($password, PASSWORD_BCRYPT);

// Insert
$stmt = $db->prepare("
    INSERT INTO users (nama, username, email, password, role, status)
    VALUES (?, ?, ?, ?, ?, ?)
");
$stmt->bind_param('ssssss', $nama, $username, $email, $hashed, $role, $status);
if (!$stmt->execute()) error('Gagal menyimpan: ' . $stmt->error, 500);

$new_id = $stmt->insert_id;

// Log
$userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
$log = $db->prepare("INSERT INTO activity_logs (user_id, aksi, modul, keterangan) VALUES (?, 'create', 'users', ?)");
$ket = "Tambah user: $nama ($username) — $role";
$log->bind_param('is', $userId, $ket);
$log->execute();

success('User berhasil ditambahkan', array('id' => $new_id));