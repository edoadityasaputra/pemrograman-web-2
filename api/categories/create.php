<?php
/**
 * API Categories — Create
 * POST /api/categories/create.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();
AuthMiddleware::requirePermission('data_kategori', 'create');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

$input = getInput();
$db = getDB();

$nama      = trim($input['nama'] ?? '');
$deskripsi = trim($input['deskripsi'] ?? '');
$status    = $input['status'] ?? 'aktif';

// Validasi
$errors = array();
if ($nama === '') $errors['nama'] = 'Nama kategori wajib diisi';
if (strlen($nama) > 100) $errors['nama'] = 'Nama maksimal 100 karakter';

$allowed_status = array('aktif','nonaktif');
if (!in_array($status, $allowed_status)) $status = 'aktif';

if (!empty($errors)) validationError($errors);

// Cek nama unik
$stmt = $db->prepare("SELECT id FROM categories WHERE nama = ? AND deleted_at IS NULL LIMIT 1");
$stmt->bind_param('s', $nama);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    validationError(array('nama' => 'Nama kategori sudah ada'));
}

// Generate slug
$slug = strtolower($nama);
$slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
$slug = trim($slug, '-');

// Pastikan slug unik
$base_slug = $slug;
$i = 1;
while (true) {
    $stmt = $db->prepare("SELECT id FROM categories WHERE slug = ? AND deleted_at IS NULL LIMIT 1");
    $stmt->bind_param('s', $slug);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) break;
    $slug = $base_slug . '-' . $i++;
}

// Insert
$stmt = $db->prepare("INSERT INTO categories (nama, slug, deskripsi, status) VALUES (?, ?, ?, ?)");
$stmt->bind_param('ssss', $nama, $slug, $deskripsi, $status);

if (!$stmt->execute()) error('Gagal menyimpan: ' . $stmt->error, 500);

$new_id = $stmt->insert_id;

// Log
$userId = $_SESSION['user_id'] ?? 0;
$log = $db->prepare("INSERT INTO activity_logs (user_id, aksi, modul, keterangan) VALUES (?, 'create', 'categories', ?)");
$ket = "Tambah kategori: $nama";
$log->bind_param('is', $userId, $ket);
$log->execute();

success('Kategori berhasil ditambahkan', array('id' => $new_id));