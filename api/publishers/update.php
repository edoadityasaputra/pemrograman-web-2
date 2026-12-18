<?php
/**
 * API Publishers — Update
 * POST /api/publishers/update.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();
AuthMiddleware::requirePermission('data_penerbit', 'edit');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

$input = getInput();
$db = getDB();

$id       = (int)($input['id'] ?? 0);
$nama     = trim($input['nama'] ?? '');
$alamat   = trim($input['alamat'] ?? '');
$email    = trim($input['email'] ?? '');
$telepon  = trim($input['telepon'] ?? '');
$website  = trim($input['website'] ?? '');
$status   = $input['status'] ?? 'aktif';

if ($id <= 0) error('ID tidak valid', 422);

$stmt = $db->prepare("SELECT id FROM publishers WHERE id = ? AND deleted_at IS NULL LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
if ($stmt->get_result()->num_rows === 0) notFound('Penerbit tidak ditemukan');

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

$stmt = $db->prepare("SELECT id FROM publishers WHERE nama = ? AND id != ? AND deleted_at IS NULL LIMIT 1");
$stmt->bind_param('si', $nama, $id);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    validationError(array('nama' => 'Nama penerbit sudah dipakai'));
}

$stmt = $db->prepare("UPDATE publishers SET nama = ?, alamat = ?, email = ?, telepon = ?, website = ?, status = ? WHERE id = ?");
$stmt->bind_param('ssssssi', $nama, $alamat, $email, $telepon, $website, $status, $id);
if (!$stmt->execute()) error('Gagal update: ' . $stmt->error, 500);

$userId = $_SESSION['user_id'] ?? 0;
$log = $db->prepare("INSERT INTO activity_logs (user_id, aksi, modul, keterangan) VALUES (?, 'update', 'publishers', ?)");
$ket = "Update penerbit: $nama";
$log->bind_param('is', $userId, $ket);
$log->execute();

success('Penerbit berhasil diupdate');