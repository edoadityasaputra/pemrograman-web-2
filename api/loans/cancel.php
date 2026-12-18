<?php
/**
 * API Loans — Cancel (Batalkan peminjaman)
 * POST /api/loans/cancel.php
 * Body: { id }
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

$input = getInput();
$db = getDB();

$id = (int)(isset($input['id']) ? $input['id'] : 0);
if ($id <= 0) error('ID tidak valid', 422);

// Cek transaksi
$stmt = $db->prepare("SELECT id, kode_transaksi, status FROM loans WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) notFound('Transaksi tidak ditemukan');
$loan = $res->fetch_assoc();

if ($loan['status'] === 'selesai') {
    error('Transaksi sudah selesai, tidak bisa dibatalkan', 400);
}

// Ambil items untuk restore stok
$stmt = $db->prepare("SELECT book_id FROM loan_items WHERE loan_id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$res_items = $stmt->get_result();

$items = array();
while ($row = $res_items->fetch_assoc()) $items[] = $row;

$db->begin_transaction();

try {
    // Restore stok
    foreach ($items as $item) {
        $stmt = $db->prepare("UPDATE books SET stok_tersedia = stok_tersedia + 1 WHERE id = ?");
        $stmt->bind_param('i', $item['book_id']);
        if (!$stmt->execute()) throw new Exception('Gagal restore stok');
    }

    // Update status
    $stmt = $db->prepare("UPDATE loans SET status = 'dibatalkan' WHERE id = ?");
    $stmt->bind_param('i', $id);
    if (!$stmt->execute()) throw new Exception('Gagal update status');

    // Log
    $userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
    $log = $db->prepare("INSERT INTO activity_logs (user_id, aksi, modul, keterangan) VALUES (?, 'cancel', 'loans', ?)");
    $ket = "Batalkan peminjaman " . $loan['kode_transaksi'];
    $log->bind_param('is', $userId, $ket);
    $log->execute();

    $db->commit();
    success('Peminjaman berhasil dibatalkan');

} catch (Exception $e) {
    $db->rollback();
    error('Gagal membatalkan: ' . $e->getMessage(), 500);
}