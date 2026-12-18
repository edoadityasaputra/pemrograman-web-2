<?php
/**
 * API Members — Create
 * POST /api/members/create.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();
AuthMiddleware::requirePermission('data_anggota', 'create');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

$input = getInput();
$db = getDB();

$nama           = trim($input['nama'] ?? '');
$email          = trim($input['email'] ?? '');
$telepon        = trim($input['telepon'] ?? '');
$alamat         = trim($input['alamat'] ?? '');
$tanggal_lahir  = trim($input['tanggal_lahir'] ?? '');
$tanggal_daftar = trim($input['tanggal_daftar'] ?? date('Y-m-d'));
$status         = $input['status'] ?? 'aktif';

// ===== Validasi =====
$errors = array();
if ($nama === '') $errors['nama'] = 'Nama wajib diisi';
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Format email tidak valid';
if ($tanggal_lahir === '') $errors['tanggal_lahir'] = 'Tanggal lahir wajib diisi';

$allowed_status = array('aktif', 'nonaktif');
if (!in_array($status, $allowed_status)) $status = 'aktif';

if (!empty($errors)) validationError($errors);

// ===== Cek email unik =====
if ($email !== '') {
    $stmt = $db->prepare("SELECT id FROM members WHERE email = ? AND deleted_at IS NULL LIMIT 1");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        validationError(array('email' => 'Email sudah terdaftar'));
    }
}

// ===== Generate nomor anggota =====
$tahun = date('Y');
$stmt = $db->prepare("SELECT COUNT(*) AS total FROM members WHERE YEAR(created_at) = ?");
$stmt->bind_param('i', $tahun);
$stmt->execute();
$urut = (int) $stmt->get_result()->fetch_assoc()['total'] + 1;
$nomor_anggota = 'AGT' . $tahun . str_pad($urut, 4, '0', STR_PAD_LEFT);

// ===== Generate password dari tanggal lahir =====
// Format: ttbbyyyy (tanggal + bulan + tahun)
// Contoh: 2010-05-15 → "15052010"
$password_plain = date('dmY', strtotime($tanggal_lahir));
$password_hash  = password_hash($password_plain, PASSWORD_DEFAULT);

// ===== Insert =====
$stmt = $db->prepare("
    INSERT INTO members 
    (nomor_anggota, nama, email, telepon, alamat, tanggal_lahir, tanggal_daftar, password, status)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
");

$stmt->bind_param(
    'sssssssss',
    $nomor_anggota,
    $nama,
    $email,
    $telepon,
    $alamat,
    $tanggal_lahir,
    $tanggal_daftar,
    $password_hash,
    $status
);

if (!$stmt->execute()) {
    error('Gagal menyimpan: ' . $stmt->error, 500);
}

$new_id = $stmt->insert_id;

// ===== Log =====
$userId = $_SESSION['user_id'] ?? 0;
$log = $db->prepare("INSERT INTO activity_logs (user_id, aksi, modul, keterangan) VALUES (?, 'create', 'members', ?)");
$ket = "Tambah anggota: $nama ($nomor_anggota)";
$log->bind_param('is', $userId, $ket);
$log->execute();

success('Anggota berhasil ditambahkan', array(
    'id'             => $new_id,
    'nomor_anggota'  => $nomor_anggota,
    'password_default' => $password_plain  // dikirim untuk info ke admin
));