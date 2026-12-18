<?php
/**
 * API Member — Reservasi Buku
 * POST /api/member/reserve.php
 * Body: { book_id }
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/core/Session.php';
require_once __DIR__ . '/../../app/middleware/MemberMiddleware.php';

MemberMiddleware::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

$input = getInput();
$db = getDB();

$book_id = (int)(isset($input['book_id']) ? $input['book_id'] : 0);
if ($book_id <= 0) error('Buku tidak valid', 422);

$memberId = Session::get('member_id');

// Cek buku
$stmt = $db->prepare("SELECT id, judul FROM books WHERE id = ? AND deleted_at IS NULL LIMIT 1");
$stmt->bind_param('i', $book_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) error('Buku tidak ditemukan', 404);
$book = $res->fetch_assoc();

// Cek reservasi aktif
$stmt = $db->prepare("SELECT id FROM reservations WHERE member_id = ? AND book_id = ? AND status IN ('menunggu','disetujui') LIMIT 1");
$stmt->bind_param('ii', $memberId, $book_id);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    error('Kamu sudah punya reservasi aktif untuk buku ini', 400);
}

// Cek pinjaman aktif
$stmt = $db->prepare("
    SELECT l.id FROM loans l 
    JOIN loan_items li ON li.loan_id = l.id 
    WHERE l.member_id = ? AND li.book_id = ? AND l.status IN ('dipinjam','terlambat')
    LIMIT 1
");
$stmt->bind_param('ii', $memberId, $book_id);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    error('Kamu sedang meminjam buku ini', 400);
}

// Max reservasi
$max_reservasi = 2;
$res_set = $db->query("SELECT `value` FROM system_settings WHERE kategori='peminjaman' AND `key`='max_reservasi' LIMIT 1");
if ($res_set && $res_set->num_rows > 0) {
    $max_reservasi = (int) $res_set->fetch_assoc()['value'];
}

$stmt = $db->prepare("SELECT COUNT(*) AS t FROM reservations WHERE member_id = ? AND status IN ('menunggu','disetujui')");
$stmt->bind_param('i', $memberId);
$stmt->execute();
$aktif = (int) $stmt->get_result()->fetch_assoc()['t'];

if ($aktif >= $max_reservasi) {
    error('Kamu sudah mencapai batas maksimal reservasi (' . $max_reservasi . ')', 400);
}

// Generate kode
$prefix = 'RSV-' . date('Ymd') . '-';
$stmt = $db->prepare("SELECT kode_reservasi FROM reservations WHERE kode_reservasi LIKE ? ORDER BY id DESC LIMIT 1");
$like = $prefix . '%';
$stmt->bind_param('s', $like);
$stmt->execute();
$rc = $stmt->get_result();
$next = 1;
if ($rc->num_rows > 0) {
    $last = $rc->fetch_assoc()['kode_reservasi'];
    $next = (int) substr($last, -4) + 1;
}
$kode = $prefix . str_pad($next, 4, '0', STR_PAD_LEFT);

$tgl_reservasi = date('Y-m-d');
$batas = date('Y-m-d', strtotime('+3 days'));

$stmt = $db->prepare("
    INSERT INTO reservations (kode_reservasi, member_id, book_id, tanggal_reservasi, batas_pengambilan, status)
    VALUES (?, ?, ?, ?, ?, 'menunggu')
");
$stmt->bind_param('siiss', $kode, $memberId, $book_id, $tgl_reservasi, $batas);
if (!$stmt->execute()) error('Gagal menyimpan: ' . $stmt->error, 500);

$new_id = $stmt->insert_id;

$log = $db->prepare("INSERT INTO activity_logs (user_id, aksi, modul, keterangan) VALUES (?, 'create', 'reservations_member', ?)");
$ket = "Anggota reservasi: {$book['judul']}";
$log->bind_param('is', $memberId, $ket);
$log->execute();

success('Reservasi berhasil', array(
    'id' => $new_id,
    'kode_reservasi' => $kode
));