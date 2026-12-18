<?php
/**
 * API Reservations — Create
 * POST /api/reservations/create.php
 * Body: { member_id, book_id, tanggal_reservasi, batas_pengambilan }
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();
AuthMiddleware::requirePermission('reservasi', 'create');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

$input = getInput();
$db = getDB();

$member_id           = (int)(isset($input['member_id']) ? $input['member_id'] : 0);
$book_id             = (int)(isset($input['book_id']) ? $input['book_id'] : 0);
$tanggal_reservasi   = trim(isset($input['tanggal_reservasi']) ? $input['tanggal_reservasi'] : date('Y-m-d'));
$batas_pengambilan   = trim(isset($input['batas_pengambilan']) ? $input['batas_pengambilan'] : date('Y-m-d', strtotime('+3 days')));

$errors = array();
if ($member_id <= 0) $errors['member_id'] = 'Anggota wajib dipilih';
if ($book_id <= 0) $errors['book_id'] = 'Buku wajib dipilih';
if (!strtotime($tanggal_reservasi)) $errors['tanggal_reservasi'] = 'Tanggal tidak valid';
if (!strtotime($batas_pengambilan)) $errors['batas_pengambilan'] = 'Batas pengambilan tidak valid';
if (strtotime($batas_pengambilan) < strtotime($tanggal_reservasi)) {
    $errors['batas_pengambilan'] = 'Batas pengambilan harus setelah tanggal reservasi';
}

if (!empty($errors)) validationError($errors);

// Cek anggota
$stmt = $db->prepare("SELECT id, nama FROM members WHERE id = ? AND status = 'aktif' AND deleted_at IS NULL LIMIT 1");
$stmt->bind_param('i', $member_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) error('Anggota tidak ditemukan atau tidak aktif', 404);
$member = $res->fetch_assoc();

// Cek buku
$stmt = $db->prepare("SELECT id, judul FROM books WHERE id = ? AND deleted_at IS NULL LIMIT 1");
$stmt->bind_param('i', $book_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) error('Buku tidak ditemukan', 404);
$book = $res->fetch_assoc();

// Cek apakah anggota sudah reservasi buku yang sama & belum selesai
$stmt = $db->prepare("
    SELECT id FROM reservations 
    WHERE member_id = ? AND book_id = ? 
      AND status IN ('menunggu','disetujui')
    LIMIT 1
");
$stmt->bind_param('ii', $member_id, $book_id);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    validationError(array('book_id' => 'Anggota sudah punya reservasi aktif untuk buku ini'));
}

// Cek batas maksimal reservasi
$max_reservasi = 2;
$res_set = $db->query("SELECT `value` FROM system_settings WHERE kategori='peminjaman' AND `key`='max_reservasi' LIMIT 1");
if ($res_set && $res_set->num_rows > 0) {
    $max_reservasi = (int) $res_set->fetch_assoc()['value'];
}

$stmt = $db->prepare("SELECT COUNT(*) AS t FROM reservations WHERE member_id = ? AND status IN ('menunggu','disetujui')");
$stmt->bind_param('i', $member_id);
$stmt->execute();
$aktif = (int) $stmt->get_result()->fetch_assoc()['t'];

if ($aktif >= $max_reservasi) {
    error('Anggota sudah mencapai batas maksimal reservasi (' . $max_reservasi . ')', 400);
}

// Generate kode
$prefix = 'RSV-' . date('Ymd') . '-';
$stmt = $db->prepare("SELECT kode_reservasi FROM reservations WHERE kode_reservasi LIKE ? ORDER BY id DESC LIMIT 1");
$like = $prefix . '%';
$stmt->bind_param('s', $like);
$stmt->execute();
$res_code = $stmt->get_result();

$next = 1;
if ($res_code->num_rows > 0) {
    $last = $res_code->fetch_assoc()['kode_reservasi'];
    $next = (int) substr($last, -4) + 1;
}
$kode = $prefix . str_pad($next, 4, '0', STR_PAD_LEFT);

// Insert
$stmt = $db->prepare("
    INSERT INTO reservations 
    (kode_reservasi, member_id, book_id, tanggal_reservasi, batas_pengambilan, status)
    VALUES (?, ?, ?, ?, ?, 'menunggu')
");
$stmt->bind_param('siiss', $kode, $member_id, $book_id, $tanggal_reservasi, $batas_pengambilan);
if (!$stmt->execute()) error('Gagal menyimpan: ' . $stmt->error, 500);

$new_id = $stmt->insert_id;

// Log
$userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
$log = $db->prepare("INSERT INTO activity_logs (user_id, aksi, modul, keterangan) VALUES (?, 'create', 'reservations', ?)");
$ket = "Reservasi $kode untuk {$member['nama']} — buku: {$book['judul']}";
$log->bind_param('is', $userId, $ket);
$log->execute();

success('Reservasi berhasil dibuat', array(
    'id' => $new_id,
    'kode_reservasi' => $kode
));