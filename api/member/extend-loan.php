<?php
/**
 * API Member — Extend Loan (Perpanjang)
 * POST /api/member/extend-loan.php
 * Body: { loan_id, extra_days }
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/core/Session.php';
require_once __DIR__ . '/../../app/middleware/MemberMiddleware.php';

MemberMiddleware::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

$input = getInput();
$db = getDB();
$memberId = Session::get('member_id');

$loan_id    = (int)(isset($input['loan_id']) ? $input['loan_id'] : 0);
$extra_days = (int)(isset($input['extra_days']) ? $input['extra_days'] : 7);

if ($loan_id <= 0) error('ID peminjaman tidak valid', 422);
if ($extra_days < 1 || $extra_days > 30) $extra_days = 7;

// Cek peminjaman milik anggota ini
$stmt = $db->prepare("
    SELECT id, kode_transaksi, tanggal_jatuh_tempo, status, 
           DATEDIFF(CURDATE(), tanggal_jatuh_tempo) AS hari_terlambat
    FROM loans 
    WHERE id = ? AND member_id = ? 
    LIMIT 1
");
$stmt->bind_param('ii', $loan_id, $memberId);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) notFound('Peminjaman tidak ditemukan');
$loan = $res->fetch_assoc();

if ($loan['status'] !== 'dipinjam') {
    error('Hanya peminjaman aktif yang bisa diperpanjang', 400);
}

if ($loan['hari_terlambat'] > 0) {
    error('Tidak bisa perpanjang. Buku sudah terlambat.', 400);
}

// Cek max perpanjangan
$max_perpanjangan = 1;
$res_set = $db->query("SELECT `value` FROM system_settings WHERE kategori='peminjaman' AND `key`='max_perpanjangan' LIMIT 1");
if ($res_set && $res_set->num_rows > 0) {
    $max_perpanjangan = (int) $res_set->fetch_assoc()['value'];
}

// Cek sudah berapa kali diperpanjang (via activity_logs)
$stmt = $db->prepare("
    SELECT COUNT(*) AS total FROM activity_logs 
    WHERE user_id = ? AND aksi = 'extend' AND modul = 'loans_member' 
      AND keterangan LIKE ?
");
$pattern = '%' . $loan['kode_transaksi'] . '%';
$stmt->bind_param('is', $memberId, $pattern);
$stmt->execute();
$sudah = (int) $stmt->get_result()->fetch_assoc()['total'];

if ($sudah >= $max_perpanjangan) {
    error('Sudah mencapai batas maksimal perpanjangan (' . $max_perpanjangan . 'x)', 400);
}

// Update tanggal jatuh tempo
$new_jatuh_tempo = date('Y-m-d', strtotime($loan['tanggal_jatuh_tempo'] . ' + ' . $extra_days . ' days'));

$stmt = $db->prepare("UPDATE loans SET tanggal_jatuh_tempo = ? WHERE id = ?");
$stmt->bind_param('si', $new_jatuh_tempo, $loan_id);
if (!$stmt->execute()) error('Gagal perpanjang: ' . $stmt->error, 500);

// Log
$log = $db->prepare("INSERT INTO activity_logs (user_id, aksi, modul, keterangan) VALUES (?, 'extend', 'loans_member', ?)");
$ket = "Anggota perpanjang " . $loan['kode_transaksi'] . " (+{$extra_days} hari)";
$log->bind_param('is', $memberId, $ket);
$log->execute();

success('Berhasil diperpanjang ' . $extra_days . ' hari', array(
    'new_jatuh_tempo' => $new_jatuh_tempo
));