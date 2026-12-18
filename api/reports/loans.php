<?php
/**
 * API Reports — Laporan Peminjaman
 * GET /api/reports/loans.php
 * Query: status, tgl_dari, tgl_sampai, kategori_id
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$db = getDB();

$status      = isset($_GET['status']) ? trim($_GET['status']) : '';
$tgl_dari    = isset($_GET['tgl_dari']) ? trim($_GET['tgl_dari']) : '';
$tgl_sampai  = isset($_GET['tgl_sampai']) ? trim($_GET['tgl_sampai']) : '';
$kategori_id = isset($_GET['kategori_id']) ? (int)$_GET['kategori_id'] : 0;

// ===== WHERE =====
$where = array("1=1");
$params = array();
$types = '';

if ($status !== '') {
    $where[] = "l.status = ?";
    $params[] = $status;
    $types .= 's';
}

if ($tgl_dari !== '') {
    $where[] = "l.tanggal_pinjam >= ?";
    $params[] = $tgl_dari;
    $types .= 's';
}

if ($tgl_sampai !== '') {
    $where[] = "l.tanggal_pinjam <= ?";
    $params[] = $tgl_sampai;
    $types .= 's';
}

if ($kategori_id > 0) {
    $where[] = "EXISTS (SELECT 1 FROM loan_items li JOIN books b ON b.id = li.book_id WHERE li.loan_id = l.id AND b.kategori_id = ?)";
    $params[] = $kategori_id;
    $types .= 'i';
}

$where_sql = implode(' AND ', $where);

// ===== Summary =====
$summary = array(
    'total'        => 0,
    'dipinjam'     => 0,
    'selesai'      => 0,
    'terlambat'    => 0,
    'dibatalkan'   => 0,
    'total_buku'   => 0
);

$sql = "SELECT 
    COUNT(*) AS total,
    SUM(CASE WHEN l.status='dipinjam' THEN 1 ELSE 0 END) AS dipinjam,
    SUM(CASE WHEN l.status='selesai' THEN 1 ELSE 0 END) AS selesai,
    SUM(CASE WHEN l.status='terlambat' THEN 1 ELSE 0 END) AS terlambat,
    SUM(CASE WHEN l.status='dibatalkan' THEN 1 ELSE 0 END) AS dibatalkan
    FROM loans l WHERE $where_sql";
$stmt = $db->prepare($sql);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
if ($row) {
    $summary['total']      = (int) $row['total'];
    $summary['dipinjam']   = (int) $row['dipinjam'];
    $summary['selesai']    = (int) $row['selesai'];
    $summary['terlambat']  = (int) $row['terlambat'];
    $summary['dibatalkan'] = (int) $row['dibatalkan'];
}

// Total buku dipinjam
$sql_buku = "
    SELECT COALESCE(SUM(li.jumlah), 0) AS total_buku
    FROM loan_items li
    JOIN loans l ON l.id = li.loan_id
    WHERE $where_sql
";
$stmt = $db->prepare($sql_buku);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
if ($row) $summary['total_buku'] = (int) $row['total_buku'];

// ===== Grafik tren per bulan (12 bulan terakhir) =====
$chart_tren = array();
$sql_tren = "
    SELECT 
        DATE_FORMAT(l.tanggal_pinjam, '%Y-%m') AS bulan,
        COUNT(*) AS jumlah
    FROM loans l
    WHERE l.tanggal_pinjam >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
      AND $where_sql
    GROUP BY DATE_FORMAT(l.tanggal_pinjam, '%Y-%m')
    ORDER BY bulan ASC
";
$stmt = $db->prepare($sql_tren);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $row['label'] = date('M Y', strtotime($row['bulan'] . '-01'));
    $chart_tren[] = $row;
}

// ===== Grafik buku paling sering dipinjam (Top 10) =====
$chart_top = array();
$sql_top = "
    SELECT b.judul AS judul, COUNT(li.id) AS jumlah
    FROM loan_items li
    JOIN books b ON b.id = li.book_id
    JOIN loans l ON l.id = li.loan_id
    WHERE $where_sql
    GROUP BY b.id, b.judul
    ORDER BY jumlah DESC
    LIMIT 10
";
$stmt = $db->prepare($sql_top);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) $chart_top[] = $row;

// ===== Data tabel =====
$sql_data = "
    SELECT
        l.id, l.kode_transaksi, l.tanggal_pinjam, l.tanggal_jatuh_tempo,
        l.tanggal_kembali, l.status,
        m.nama AS member_nama, m.nomor_anggota,
        u.nama AS petugas_nama,
        (SELECT COUNT(*) FROM loan_items li WHERE li.loan_id = l.id) AS jumlah_buku,
        (SELECT GROUP_CONCAT(b.judul SEPARATOR ', ')
         FROM loan_items li 
         JOIN books b ON b.id = li.book_id 
         WHERE li.loan_id = l.id) AS judul_buku
    FROM loans l
    LEFT JOIN members m ON m.id = l.member_id
    LEFT JOIN users u ON u.id = l.petugas_id
    WHERE $where_sql
    ORDER BY l.tanggal_pinjam DESC, l.id DESC
";
$stmt = $db->prepare($sql_data);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();

$data = array();
while ($row = $res->fetch_assoc()) $data[] = $row;

success('Laporan peminjaman', array(
    'summary'    => $summary,
    'chart_tren' => $chart_tren,
    'chart_top'  => $chart_top,
    'items'      => $data
));