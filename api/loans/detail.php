<?php
/**
 * API Loans — Detail
 * GET /api/loans/detail.php?id=1
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) error('ID tidak valid', 422);

$db = getDB();

// Header — l.* sudah include waktu_pinjam & waktu_kembali otomatis
$stmt = $db->prepare("
    SELECT 
        l.*,
        m.nomor_anggota, m.nama AS member_nama, m.email AS member_email, m.telepon AS member_telepon, m.alamat AS member_alamat,
        u.nama AS petugas_nama
    FROM loans l
    LEFT JOIN members m ON m.id = l.member_id
    LEFT JOIN users u ON u.id = l.petugas_id
    WHERE l.id = ?
    LIMIT 1
");
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) notFound('Transaksi tidak ditemukan');
$loan = $result->fetch_assoc();

// Hitung durasi kalau sudah selesai
$loan['durasi_jam'] = null;
$loan['durasi_text'] = null;
if (!empty($loan['waktu_pinjam']) && !empty($loan['waktu_kembali'])) {
    $detik = strtotime($loan['waktu_kembali']) - strtotime($loan['waktu_pinjam']);
    $detik = max(0, $detik);
    $hari = floor($detik / 86400);
    $jam  = floor(($detik % 86400) / 3600);
    $menit = floor(($detik % 3600) / 60);
    
    $loan['durasi_jam'] = floor($detik / 3600);
    $loan['durasi_text'] = ($hari > 0 ? $hari . ' hari ' : '') . $jam . ' jam ' . $menit . ' menit';
}

// Items
$stmt = $db->prepare("
    SELECT 
        li.id, li.jumlah,
        b.id AS book_id, b.isbn, b.judul, b.cover_url, b.tahun_terbit
    FROM loan_items li
    JOIN books b ON b.id = li.book_id
    WHERE li.loan_id = ?
");
$stmt->bind_param('i', $id);
$stmt->execute();
$res_items = $stmt->get_result();

$items = array();
while ($row = $res_items->fetch_assoc()) $items[] = $row;
$loan['items'] = $items;

success('Detail transaksi', $loan);