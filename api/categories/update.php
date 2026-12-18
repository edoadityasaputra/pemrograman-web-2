<?php
/**
 * API Categories — Update
 * POST /api/categories/update.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();
AuthMiddleware::requirePermission('data_kategori', 'edit');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

$input = getInput();
$db = getDB();

$id        = (int)($input['id'] ?? 0);
$nama      = trim($input['nama'] ?? '');
$deskripsi = trim($input['deskripsi'] ?? '');
$status    = $input['status'] ?? 'aktif';

if ($id <= 0) error('ID tidak valid', 422);

// Cek kategori ada
$stmt = $db->prepare("SELECT id FROM categories WHERE id = ? AND deleted_at IS NULL LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
if ($stmt->get_result()->num_rows === 0) notFound('Kategori tidak ditemukan');

// Validasi
$errors = array();
if ($nama === '') $errors['nama'] = 'Nama kategori wajib diisi';
if (strlen($nama) > 100) $errors['nama'] = 'Nama maksimal 100 karakter';

$allowed_status = array('aktif','nonaktif');
if (!in_array($status, $allowed_status)) $status = 'aktif';

if (!empty($errors)) validationError($errors);

// Cek nama unik (kecuali diri sendiri)
$stmt = $db->prepare("SELECT id FROM categories WHERE nama = ? AND id != ? AND deleted_at IS NULL LIMIT 1");
$stmt->bind_param('si', $nama, $id);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    validationError(array('nama' => 'Nama kategori sudah dipakai'));
}

// Update (slug tidak diubah otomatis biar URL tidak berubah)
$stmt = $db->prepare("UPDATE categories SET nama = ?, deskripsi = ?, status = ? WHERE id = ?");
$stmt->bind_param('sssi', $nama, $deskripsi, $status, $id);

if (!$stmt->execute()) error('Gagal update: ' . $stmt->error, 500);

// Log
$userId = $_SESSION['user_id'] ?? 0;
$log = $db->prepare("INSERT INTO activity_logs (user_id, aksi, modul, keterangan) VALUES (?, 'update', 'categories', ?)");
$ket = "Update kategori: $nama";
$log->bind_param('is', $userId, $ket);
$log->execute();

success('Kategori berhasil diupdate');