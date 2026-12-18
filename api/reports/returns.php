<?php
/**
 * API Reports — Laporan Pengembalian
 * GET /api/reports/returns.php
 * Query: kondisi, tgl_dari, tgl_sampai, status_keterlambatan
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$db = getDB();

$kondisi     = isset($_GET['kondisi']) ? trim($_GET['kondisi']) : '';
$tgl_dari    = isset($_GET['tgl_dari']) ? trim($_GET['tgl_dari']) : '';
$tgl_sampai  = isset($_GET['tgl_sampai']) ? trim($_GET['tgl_sampai']) : '';
$ket_status  = isset($_GET['ket_status']) ? trim($_GET['ket_status']) : '';

// ===== WHERE =====
$where = array("1=1");
$params = array();
$types = '';

if ($kondisi !== '') {
    $where[] = "r.kondisi_buku = ?";
    $params[] = $kondisi;
    $types .= 's';
}

if ($tgl_dari !== '') {
    $where[] = "r.tanggal_kembali >= ?";
    $params[] = $tgl_dari;
    $types .= 's';
}

if ($tgl_sampai !== '') {
    $where[] = "r.tanggal_kembali <= ?";
    $params[] = $tgl_sampai;
    $types .= 's';
}

if ($ket_status === 'tepat') {
    $where[] = "r.keterlambatan_hari = 0";
} elseif ($ket_status === 'terlambat') {
    $where[] = "r.keterlambatan_hari > 0";
}

$where_sql = implode(' AND ', $where);

// ===== Summary =====
$summary = array(
    'total'        => 0,
    'tepat_waktu'  => 0,
    'terlambat'    => 0,
    'total_denda'  => 0,
    'baik'         => 0,
    'rusak'        => 0,
    'hilang'       => 0,
    'rata_terlambat' => 0
);

$sql = "SELECT 
    COUNT(*) AS total,
    SUM(CASE WHEN keterlambatan_hari = 0 THEN 1 ELSE 0 END) AS tepat_waktu,
    SUM(CASE WHEN keterlambatan_hari > 0 THEN 1 ELSE 0 END) AS terlambat,
    COALESCE(SUM(denda), 0) AS total_denda,
    SUM(CASE WHEN kondisi_buku = 'baik' THEN 1 ELSE 0 END) AS baik,
    SUM(CASE WHEN kondisi_buku = 'rusak' THEN 1 ELSE 0 END) AS rusak,
    SUM(CASE WHEN kondisi_buku = 'hilang' THEN 1 ELSE 0 END) AS hilang,
    COALESCE(AVG(keterlambatan_hari), 0) AS rata_terlambat
    FROM returns r WHERE $where_sql";
$stmt = $db->prepare($sql);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
if ($row) {
    $summary['total']         = (int) $row['total'];
    $summary['tepat_waktu']   = (int) $row['tepat_waktu'];
    $summary['terlambat']     = (int) $row['terlambat'];
    $summary['total_denda']   = (float) $row['total_denda'];
    $summary['baik']          = (int) $row['baik'];
    $summary['rusak']         = (int) $row['rusak'];
    $summary['hilang']        = (int) $row['hilang'];
    $summary['rata_terlambat']= round((float) $row['rata_terlambat'], 1);
}

// ===== Grafik tren per bulan =====
$chart_tren = array();
$sql_tren = "
    SELECT 
        DATE_FORMAT(r.tanggal_kembali, '%Y-%m') AS bulan,
        COUNT(*) AS jumlah,
        COALESCE(SUM(r.denda), 0) AS total_denda
    FROM returns r
    WHERE r.tanggal_kembali >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
      AND $where_sql
    GROUP BY DATE_FORMAT(r.tanggal_kembali, '%Y-%m')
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

// ===== Grafik distribusi kondisi =====
$chart_kondisi = array(
    array('kondisi' => 'Baik',   'jumlah' => $summary['baik']),
    array('kondisi' => 'Rusak',  'jumlah' => $summary['rusak']),
    array('kondisi' => 'Hilang', 'jumlah' => $summary['hilang'])
);

// ===== Data tabel =====
$sql_data = "
    SELECT
        r.id, r.tanggal_kembali, r.keterlambatan_hari, r.denda, r.kondisi_buku,
        l.kode_transaksi, l.tanggal_pinjam, l.tanggal_jatuh_tempo,
        m.nama AS member_nama, m.nomor_anggota,
        u.nama AS petugas_nama,
        (SELECT GROUP_CONCAT(b.judul SEPARATOR ', ')
         FROM loan_items li 
         JOIN books b ON b.id = li.book_id 
         WHERE li.loan_id = l.id) AS judul_buku
    FROM returns r
    LEFT JOIN loans l ON l.id = r.loan_id
    LEFT JOIN members m ON m.id = l.member_id
    LEFT JOIN users u ON u.id = r.petugas_id
    WHERE $where_sql
    ORDER BY r.tanggal_kembali DESC, r.id DESC
";
$stmt = $db->prepare($sql_data);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();

$data = array();
while ($row = $res->fetch_assoc()) $data[] = $row;

success('Laporan pengembalian', array(
    'summary'       => $summary,
    'chart_tren'    => $chart_tren,
    'chart_kondisi' => $chart_kondisi,
    'items'         => $data
));