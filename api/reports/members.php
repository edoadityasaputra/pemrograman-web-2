<?php
/**
 * API Reports — Laporan Anggota
 * GET /api/reports/members.php
 * Query: status, tgl_dari, tgl_sampai
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$db = getDB();

$status     = isset($_GET['status']) ? trim($_GET['status']) : '';
$tgl_dari   = isset($_GET['tgl_dari']) ? trim($_GET['tgl_dari']) : '';
$tgl_sampai = isset($_GET['tgl_sampai']) ? trim($_GET['tgl_sampai']) : '';

// ===== WHERE =====
$where = array("m.deleted_at IS NULL");
$params = array();
$types = '';

if ($status !== '') {
    $where[] = "m.status = ?";
    $params[] = $status;
    $types .= 's';
}

if ($tgl_dari !== '') {
    $where[] = "m.tanggal_daftar >= ?";
    $params[] = $tgl_dari;
    $types .= 's';
}

if ($tgl_sampai !== '') {
    $where[] = "m.tanggal_daftar <= ?";
    $params[] = $tgl_sampai;
    $types .= 's';
}

$where_sql = implode(' AND ', $where);

// ===== Summary =====
$summary = array(
    'total'       => 0,
    'aktif'       => 0,
    'nonaktif'    => 0,
    'baru_bulan'  => 0,
    'total_pinjam'=> 0
);

$sql = "SELECT 
    COUNT(*) AS total,
    SUM(CASE WHEN status='aktif' THEN 1 ELSE 0 END) AS aktif,
    SUM(CASE WHEN status='nonaktif' THEN 1 ELSE 0 END) AS nonaktif
    FROM members m WHERE $where_sql";
$stmt = $db->prepare($sql);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
if ($row) {
    $summary['total']    = (int) $row['total'];
    $summary['aktif']    = (int) $row['aktif'];
    $summary['nonaktif'] = (int) $row['nonaktif'];
}

// Anggota baru bulan ini
$res = $db->query("
    SELECT COUNT(*) AS t FROM members 
    WHERE MONTH(tanggal_daftar) = MONTH(CURDATE()) 
      AND YEAR(tanggal_daftar) = YEAR(CURDATE())
      AND deleted_at IS NULL
");
if ($res) $summary['baru_bulan'] = (int) $res->fetch_assoc()['t'];

// Total peminjaman
$res = $db->query("SELECT COUNT(*) AS t FROM loans");
if ($res) $summary['total_pinjam'] = (int) $res->fetch_assoc()['t'];

// ===== Grafik pertumbuhan anggota (per bulan) =====
$chart_growth = array();
$res = $db->query("
    SELECT 
        DATE_FORMAT(tanggal_daftar, '%Y-%m') AS bulan,
        COUNT(*) AS jumlah
    FROM members
    WHERE deleted_at IS NULL 
      AND tanggal_daftar IS NOT NULL
      AND tanggal_daftar >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(tanggal_daftar, '%Y-%m')
    ORDER BY bulan ASC
");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        // Format label: "Jan 2025"
        $label = date('M Y', strtotime($row['bulan'] . '-01'));
        $row['label'] = $label;
        $chart_growth[] = $row;
    }
}

// ===== Data tabel =====
$sql_data = "
    SELECT
        m.id, m.nomor_anggota, m.nama, m.email, m.telepon, m.alamat,
        m.tanggal_daftar, m.status, m.foto_url,
        (SELECT COUNT(*) FROM loans l WHERE l.member_id = m.id) AS total_pinjam,
        (SELECT COUNT(*) FROM loans l WHERE l.member_id = m.id AND l.status IN ('dipinjam','terlambat')) AS sedang_pinjam
    FROM members m
    WHERE $where_sql
    ORDER BY m.tanggal_daftar DESC, m.nama ASC
";
$stmt = $db->prepare($sql_data);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();

$data = array();
while ($row = $res->fetch_assoc()) $data[] = $row;

success('Laporan anggota', array(
    'summary'      => $summary,
    'chart_growth' => $chart_growth,
    'items'        => $data
));