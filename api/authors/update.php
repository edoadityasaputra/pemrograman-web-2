<?php
/**
 * API Authors — Update
 * POST /api/authors/update.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();
AuthMiddleware::requirePermission('data_penulis', 'edit');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

$input = getInput();
$db = getDB();

$id       = (int)($input['id'] ?? 0);
$nama     = trim($input['nama'] ?? '');
$biografi = trim($input['biografi'] ?? '');
$status   = $input['status'] ?? 'aktif';

if ($id <= 0) error('ID tidak valid', 422);

$stmt = $db->prepare("SELECT id FROM authors WHERE id = ? AND deleted_at IS NULL LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
if ($stmt->get_result()->num_rows === 0) notFound('Penulis tidak ditemukan');

$errors = array();
if ($nama === '') $errors['nama'] = 'Nama penulis wajib diisi';
if (strlen($nama) > 150) $errors['nama'] = 'Nama maksimal 150 karakter';

$allowed_status = array('aktif','nonaktif');
if (!in_array($status, $allowed_status)) $status = 'aktif';

if (!empty($errors)) validationError($errors);

$stmt = $db->prepare("SELECT id FROM authors WHERE nama = ? AND id != ? AND deleted_at IS NULL LIMIT 1");
$stmt->bind_param('si', $nama, $id);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    validationError(array('nama' => 'Nama penulis sudah dipakai'));
}

$stmt = $db->prepare("UPDATE authors SET nama = ?, biografi = ?, status = ? WHERE id = ?");
$stmt->bind_param('sssi', $nama, $biografi, $status, $id);
if (!$stmt->execute()) error('Gagal update: ' . $stmt->error, 500);

$userId = $_SESSION['user_id'] ?? 0;
$log = $db->prepare("INSERT INTO activity_logs (user_id, aksi, modul, keterangan) VALUES (?, 'update', 'authors', ?)");
$ket = "Update penulis: $nama";
$log->bind_param('is', $userId, $ket);
$log->execute();

success('Penulis berhasil diupdate');