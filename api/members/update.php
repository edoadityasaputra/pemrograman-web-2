<?php
/**
 * API Members — Update
 * POST /api/members/update.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();
AuthMiddleware::requirePermission('data_anggota', 'edit');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

$input = getInput();
$db = getDB();

$id            = (int)($input['id'] ?? 0);
$nama          = trim($input['nama'] ?? '');
$email         = trim($input['email'] ?? '');
$telepon       = trim($input['telepon'] ?? '');
$alamat        = trim($input['alamat'] ?? '');
$tanggal_lahir = trim($input['tanggal_lahir'] ?? '');
$tanggal_daftar= trim($input['tanggal_daftar'] ?? '');
$status        = $input['status'] ?? 'aktif';

if ($id <= 0) error('ID tidak valid', 422);

$stmt = $db->prepare("SELECT id, nomor_anggota FROM members WHERE id = ? AND deleted_at IS NULL LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
if ($stmt->get_result()->num_rows === 0) notFound('Anggota tidak ditemukan');

$errors = array();
if ($nama === '') $errors['nama'] = 'Nama wajib diisi';
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Format email tidak valid';
}
if ($tanggal_lahir !== '' && !strtotime($tanggal_lahir)) {
    $errors['tanggal_lahir'] = 'Format tanggal tidak valid';
}
if ($tanggal_daftar !== '' && !strtotime($tanggal_daftar)) {
    $errors['tanggal_daftar'] = 'Format tanggal tidak valid';
}

$allowed_status = array('aktif','nonaktif');
if (!in_array($status, $allowed_status)) $status = 'aktif';

if (!empty($errors)) validationError($errors);

$tgl_lahir_val  = $tanggal_lahir !== '' ? $tanggal_lahir : null;
$tgl_daftar_val = $tanggal_daftar !== '' ? $tanggal_daftar : date('Y-m-d');

$stmt = $db->prepare("
    UPDATE members SET
        nama = ?, email = ?, telepon = ?, alamat = ?,
        tanggal_lahir = ?, tanggal_daftar = ?, status = ?
    WHERE id = ?
");
$stmt->bind_param(
    'sssssssi',
    $nama, $email, $telepon, $alamat,
    $tgl_lahir_val, $tgl_daftar_val, $status, $id
);

if (!$stmt->execute()) error('Gagal update: ' . $stmt->error, 500);

$userId = $_SESSION['user_id'] ?? 0;
$log = $db->prepare("INSERT INTO activity_logs (user_id, aksi, modul, keterangan) VALUES (?, 'update', 'members', ?)");
$ket = "Update anggota: $nama";
$log->bind_param('is', $userId, $ket);
$log->execute();

success('Anggota berhasil diupdate');