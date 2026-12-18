<?php
/**
 * API Login
 * POST /api/auth/login.php
 * Body: { username, password }
 */

require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/core/Session.php';

// Hanya terima POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error('Metode tidak diizinkan', 405);
}

// Ambil input (support JSON & form)
$input = getInput();

$username = isset($input['username']) ? trim($input['username']) : '';
$password = isset($input['password']) ? trim($input['password']) : '';

// Validasi
$errors = array();
if ($username === '') $errors['username'] = 'Username wajib diisi';
if ($password === '') $errors['password'] = 'Password wajib diisi';

if (!empty($errors)) {
    validationError($errors);
}

$db = getDB();

// Cari user (username atau email)
$stmt = $db->prepare("
    SELECT id, nama, username, email, password, role, foto_url, status
    FROM users
    WHERE (username = ? OR email = ?) AND deleted_at IS NULL
    LIMIT 1
");
$stmt->bind_param('ss', $username, $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    error('Username atau password salah', 401);
}

$user = $result->fetch_assoc();

// Cek status akun
if ($user['status'] !== 'aktif') {
    error('Akun Anda tidak aktif. Hubungi admin.', 403);
}

// Verifikasi password
if (!password_verify($password, $user['password'])) {
    error('Username atau password salah', 401);
}

// Set session
Session::start();
Session::regenerate(); // cegah session fixation

Session::set('user_id',       $user['id']);
Session::set('nama',          $user['nama']);
Session::set('username',      $user['username']);
Session::set('email',         $user['email']);
Session::set('role',          $user['role']);
Session::set('foto_url',      $user['foto_url']);
Session::set('login_at',      time());
Session::set('last_activity', time());

// Update last_login
$upd = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
$upd->bind_param('i', $user['id']);
$upd->execute();

// Catat activity log
$log = $db->prepare("
    INSERT INTO activity_logs (user_id, aksi, modul, keterangan)
    VALUES (?, 'login', 'auth', 'User berhasil login')
");
$log->bind_param('i', $user['id']);
$log->execute();

// Response (jangan kirim password)
unset($user['password']);

success('Login berhasil', array(
    'user'       => $user,
    'redirect'   => 'pages/dashboard.php'
));