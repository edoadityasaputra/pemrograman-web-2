<?php
/**
 * API Books — Create
 * POST /api/books/create.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

$input = getInput();
$db = getDB();

// ===== Ambil field =====
$isbn          = trim(isset($input['isbn']) ? $input['isbn'] : '');
$judul         = trim(isset($input['judul']) ? $input['judul'] : '');
$kategori_id   = (int)(isset($input['kategori_id']) ? $input['kategori_id'] : 0);
$penulis_id    = (int)(isset($input['penulis_id']) ? $input['penulis_id'] : 0);
$penerbit_id   = (int)(isset($input['penerbit_id']) ? $input['penerbit_id'] : 0);
$tahun_terbit  = (int)(isset($input['tahun_terbit']) ? $input['tahun_terbit'] : 0);
$bahasa        = trim(isset($input['bahasa']) ? $input['bahasa'] : 'Indonesia');
$jumlah_halaman= (int)(isset($input['jumlah_halaman']) ? $input['jumlah_halaman'] : 0);
$deskripsi     = trim(isset($input['deskripsi']) ? $input['deskripsi'] : '');
$cover_url     = trim(isset($input['cover_url']) ? $input['cover_url'] : '');
$stok          = (int)(isset($input['stok']) ? $input['stok'] : 0);
$status        = isset($input['status']) ? $input['status'] : 'tersedia';

// ===== Validasi =====
$errors = array();
if ($judul === '') $errors['judul'] = 'Judul wajib diisi';
if ($kategori_id <= 0) $errors['kategori_id'] = 'Kategori wajib dipilih';
if ($penulis_id <= 0) $errors['penulis_id'] = 'Penulis wajib dipilih';
if ($penerbit_id <= 0) $errors['penerbit_id'] = 'Penerbit wajib dipilih';
if ($tahun_terbit < 1900 || $tahun_terbit > (int)date('Y') + 1) $errors['tahun_terbit'] = 'Tahun tidak valid';
if ($stok < 0) $errors['stok'] = 'Stok tidak boleh negatif';

$allowed_status = array('tersedia','dipinjam','tidak_tersedia');
if (!in_array($status, $allowed_status)) $status = 'tersedia';

if (!empty($errors)) validationError($errors);

// ===== Cek ISBN unik =====
if ($isbn !== '') {
    $stmt = $db->prepare("SELECT id FROM books WHERE isbn = ? AND deleted_at IS NULL LIMIT 1");
    $stmt->bind_param('s', $isbn);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        validationError(array('isbn' => 'ISBN sudah terdaftar'));
    }
}

// ===== Insert =====
$stok_tersedia = $stok;

$stmt = $db->prepare("
    INSERT INTO books
    (isbn, judul, kategori_id, penulis_id, penerbit_id, tahun_terbit,
     bahasa, jumlah_halaman, deskripsi, cover_url, stok, stok_tersedia, status)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");

// Tipe: s s i i i i s i s s i i s
$stmt->bind_param(
    'ssiiiisissiis',
    $isbn, $judul, $kategori_id, $penulis_id, $penerbit_id, $tahun_terbit,
    $bahasa, $jumlah_halaman, $deskripsi, $cover_url,
    $stok, $stok_tersedia, $status
);

if (!$stmt->execute()) {
    error('Gagal menyimpan buku: ' . $stmt->error, 500);
}

$new_id = $stmt->insert_id;

// ===== Log =====
$userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
$log = $db->prepare("INSERT INTO activity_logs (user_id, aksi, modul, keterangan) VALUES (?, 'create', 'books', ?)");
$ket = "Tambah buku: $judul";
$log->bind_param('is', $userId, $ket);
$log->execute();

success('Buku berhasil ditambahkan', array('id' => $new_id));