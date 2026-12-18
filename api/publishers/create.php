<?php
/**
 * API Publishers — Create
 * POST /api/publishers/create.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();
AuthMiddleware::requirePermission('data_penerbit', 'create');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

$input = getInput();
$db = getDB();

$nama     = trim($input['nama'] ?? '');
$alamat   = trim($input['alamat'] ?? '');
$email    = trim($input['email'] ?? '');
$telepon  = trim($input['telepon'] ?? '');
$website  = trim($input['website'] ?? '');
$status   = $input['status'] ?? 'aktif';

$errors = array();
if ($nama === '') $errors['nama'] = 'Nama penerbit wajib diisi';
if (strlen($nama) > 150) $errors['nama'] = 'Nama maksimal 150 karakter';
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Format email tidak valid';
}
if ($website !== '' && !filter_var($website, FILTER_VALIDATE_URL)) {
    $errors['website'] = 'Format website tidak valid (contoh: https://...)';
}

$allowed_status = array('aktif','nonaktif');
if (!in_array($status, $allowed_status)) $status = 'aktif';

if (!empty($errors)) validationError($errors);

// Cek nama unik
$stmt = $db->prepare("SELECT id FROM publishers WHERE nama = ? AND deleted_at IS NULL LIMIT 1");
$stmt->bind_param('s', $nama);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    validationError(array('nama' => 'Nama penerbit sudah ada'));
}

$stmt = $db->prepare("INSERT INTO publishers (nama, alamat, email, telepon, website, status) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->bind_param('ssssss', $nama, $alamat, $email, $telepon, $website, $status);
if (!$stmt->execute()) error('Gagal menyimpan: ' . $stmt->error, 500);

$new_id = $stmt->insert_id;

$userId = $_SESSION['user_id'] ?? 0;
$log = $db->prepare("INSERT INTO activity_logs (user_id, aksi, modul, keterangan) VALUES (?, 'create', 'publishers', ?)");
$ket = "Tambah penerbit: $nama";
$log->bind_param('is', $userId, $ket);
$log->execute();

success('Penerbit berhasil ditambahkan', array('id' => $new_id));