<?php
/**
 * API Returns — Detail
 * GET /api/returns/detail.php?id=1
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) error('ID tidak valid', 422);

$db = getDB();

// Ambil data returns + loans (termasuk waktu_pinjam & waktu_kembali)
$stmt = $db->prepare("
    SELECT 
        r.*,
        l.kode_transaksi, l.tanggal_pinjam, l.waktu_pinjam,
        l.tanggal_jatuh_tempo, l.tanggal_kembali, l.waktu_kembali,
        m.nama AS member_nama, m.nomor_anggota, m.email AS member_email, m.telepon AS member_telepon,
        u.nama AS petugas_nama
    FROM returns r
    LEFT JOIN loans l ON l.id = r.loan_id
    LEFT JOIN members m ON m.id = l.member_id
    LEFT JOIN users u ON u.id = r.petugas_id
    WHERE r.id = ?
    LIMIT 1
");
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) notFound('Data pengembalian tidak ditemukan');
$return = $result->fetch_assoc();

// Hitung durasi
$return['durasi_jam'] = null;
$return['durasi_text'] = null;
if (!empty($return['waktu_pinjam']) && !empty($return['waktu_kembali'])) {
    $detik = max(0, strtotime($return['waktu_kembali']) - strtotime($return['waktu_pinjam']));
    $hari = floor($detik / 86400);
    $jam  = floor(($detik % 86400) / 3600);
    $menit = floor(($detik % 3600) / 60);

    $return['durasi_jam'] = floor($detik / 3600);

    $parts = array();
    if ($hari > 0) $parts[] = $hari . ' hari';
    if ($jam > 0)  $parts[] = $jam . ' jam';
    if ($menit > 0 && $hari === 0) $parts[] = $menit . ' menit';
    $return['durasi_text'] = empty($parts) ? '< 1 menit' : implode(' ', $parts);
}

// Items
$stmt = $db->prepare("
    SELECT 
        li.id, li.jumlah,
        b.id AS book_id, b.isbn, b.judul, b.cover_url
    FROM loan_items li
    JOIN books b ON b.id = li.book_id
    WHERE li.loan_id = ?
");
$stmt->bind_param('i', $return['loan_id']);
$stmt->execute();
$res_items = $stmt->get_result();

$items = array();
while ($row = $res_items->fetch_assoc()) $items[] = $row;
$return['items'] = $items;

success('Detail pengembalian', $return);