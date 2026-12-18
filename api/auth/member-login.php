<?php
/**
 * API Member — Login
 * POST /api/auth/member-login.php
 * Body: { email, password }
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/core/Session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

$input = getInput();

$email    = trim(isset($input['email']) ? $input['email'] : '');
$password = isset($input['password']) ? $input['password'] : '';

// Validasi
$errors = array();
if ($email === '') $errors['email'] = 'Email wajib diisi';
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Format email tidak valid';
if ($password === '') $errors['password'] = 'Password wajib diisi';

if (!empty($errors)) validationError($errors);

$db = getDB();

// Cari anggota berdasarkan email
$stmt = $db->prepare("
    SELECT id, nomor_anggota, nama, email, password, status, foto_url
    FROM members 
    WHERE email = ? AND deleted_at IS NULL 
    LIMIT 1
");
$stmt->bind_param('s', $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    error('Email atau password salah', 401);
}

$member = $result->fetch_assoc();

// Cek status
if ($member['status'] !== 'aktif') {
    error('Akun Anda tidak aktif. Hubungi petugas perpustakaan.', 403);
}

// Cek password ada
if (empty($member['password'])) {
    error('Akun Anda belum di-set password. Hubungi petugas.', 403);
}

// Verifikasi password
if (!password_verify($password, $member['password'])) {
    error('Email atau password salah', 401);
}

// Set session
Session::start();
Session::regenerate();

Session::set('member_id',        $member['id']);
Session::set('member_email',     $member['email']);
Session::set('member_nama',      $member['nama']);
Session::set('member_nomor',     $member['nomor_anggota']);
Session::set('member_foto',      $member['foto_url']);
Session::set('member_login_at',  time());
Session::set('member_last_activity', time());

// Catat log
$log = $db->prepare("
    INSERT INTO activity_logs (user_id, aksi, modul, keterangan)
    VALUES (?, 'login', 'member_auth', ?)
");
$ket = "Anggota login: {$member['nama']} ({$member['email']})";
$log->bind_param('is', $member['id'], $ket);
$log->execute();

success('Login berhasil', array(
    'member' => array(
        'id'            => $member['id'],
        'nomor_anggota' => $member['nomor_anggota'],
        'nama'          => $member['nama'],
        'email'         => $member['email'],
        'foto_url'      => $member['foto_url']
    ),
    'redirect' => 'index.php'
));