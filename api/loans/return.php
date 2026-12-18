<?php
/**
 * API Loans — Return (Proses Pengembalian)
 * POST /api/loans/return.php
 * Body: { loan_id, kondisi_buku }
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

$input = getInput();
$db = getDB();

$loan_id = (int)(isset($input['loan_id']) ? $input['loan_id'] : 0);
$kondisi = isset($input['kondisi_buku']) ? $input['kondisi_buku'] : 'baik';

if ($loan_id <= 0) error('ID transaksi tidak valid', 422);

$allowed_kondisi = array('baik','rusak','hilang');
if (!in_array($kondisi, $allowed_kondisi)) $kondisi = 'baik';

// Waktu kembali lengkap
$waktu_kembali = date('Y-m-d H:i:s');
$tgl_kembali   = date('Y-m-d');

// Cek transaksi — tambah ambil waktu_pinjam
$stmt = $db->prepare("SELECT id, kode_transaksi, tanggal_jatuh_tempo, waktu_pinjam, status FROM loans WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $loan_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) notFound('Transaksi tidak ditemukan');
$loan = $res->fetch_assoc();

if ($loan['status'] === 'selesai') {
    error('Transaksi sudah selesai', 400);
}

// Hitung denda
$jatuh_tempo = $loan['tanggal_jatuh_tempo'];
$keterlambatan = 0;
if (strtotime($tgl_kembali) > strtotime($jatuh_tempo)) {
    $keterlambatan = floor((strtotime($tgl_kembali) - strtotime($jatuh_tempo)) / 86400);
}

$denda_per_hari = 1000;
$res_setting = $db->query("SELECT `value` FROM system_settings WHERE kategori='peminjaman' AND `key`='denda_per_hari' LIMIT 1");
if ($res_setting && $res_setting->num_rows > 0) {
    $denda_per_hari = (int) $res_setting->fetch_assoc()['value'];
}

$total_denda = $keterlambatan * $denda_per_hari;

// Hitung durasi peminjaman (dalam jam)
$durasi_jam = 0;
if (!empty($loan['waktu_pinjam'])) {
    $durasi_detik = strtotime($waktu_kembali) - strtotime($loan['waktu_pinjam']);
    $durasi_jam = max(0, floor($durasi_detik / 3600));
}

// Ambil items
$stmt = $db->prepare("SELECT book_id FROM loan_items WHERE loan_id = ?");
$stmt->bind_param('i', $loan_id);
$stmt->execute();
$res_items = $stmt->get_result();
$items = array();
while ($row = $res_items->fetch_assoc()) $items[] = $row;

$db->begin_transaction();

try {
    // Restore stok (kecuali hilang)
    foreach ($items as $item) {
        if ($kondisi !== 'hilang') {
            $stmt = $db->prepare("UPDATE books SET stok_tersedia = stok_tersedia + 1 WHERE id = ?");
            $stmt->bind_param('i', $item['book_id']);
            if (!$stmt->execute()) throw new Exception('Gagal restore stok');
        }
    }

    // Update loans — TAMBAH waktu_kembali
    $stmt = $db->prepare("
        UPDATE loans 
        SET status = 'selesai', tanggal_kembali = ?, waktu_kembali = ?
        WHERE id = ?
    ");
    $stmt->bind_param('ssi', $tgl_kembali, $waktu_kembali, $loan_id);
    if (!$stmt->execute()) throw new Exception('Gagal update transaksi');

    // Insert returns
    $userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
    $stmt = $db->prepare("
        INSERT INTO returns (loan_id, tanggal_kembali, keterlambatan_hari, denda, kondisi_buku, petugas_id)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param('isiisi', $loan_id, $tgl_kembali, $keterlambatan, $total_denda, $kondisi, $userId);
    if (!$stmt->execute()) throw new Exception('Gagal menyimpan pengembalian: ' . $stmt->error);

    // Log
    $log = $db->prepare("INSERT INTO activity_logs (user_id, aksi, modul, keterangan) VALUES (?, 'return', 'loans', ?)");
    $ket = "Pengembalian " . $loan['kode_transaksi'] . " (durasi: " . $durasi_jam . " jam, denda: Rp " . number_format($total_denda, 0, ',', '.') . ")";
    $log->bind_param('is', $userId, $ket);
    $log->execute();

    $db->commit();

    success('Pengembalian berhasil', array(
        'keterlambatan_hari' => $keterlambatan,
        'denda' => $total_denda,
        'kondisi' => $kondisi,
        'waktu_kembali' => $waktu_kembali,
        'durasi_jam' => $durasi_jam
    ));

} catch (Exception $e) {
    $db->rollback();
    error('Gagal memproses pengembalian: ' . $e->getMessage(), 500);
}