<?php
/**
 * API Reports — Laporan Buku
 * GET /api/reports/books.php
 * Query: kategori_id, penulis_id, penerbit_id, status, tahun
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$db = getDB();

$kategori_id = isset($_GET['kategori_id']) ? (int)$_GET['kategori_id'] : 0;
$penulis_id  = isset($_GET['penulis_id'])  ? (int)$_GET['penulis_id']  : 0;
$penerbit_id = isset($_GET['penerbit_id']) ? (int)$_GET['penerbit_id'] : 0;
$status      = isset($_GET['status'])      ? trim($_GET['status']) : '';
$tahun       = isset($_GET['tahun'])       ? (int)$_GET['tahun'] : 0;

// ===== WHERE =====
$where = array("b.deleted_at IS NULL");
$params = array();
$types = '';

if ($kategori_id > 0) { $where[] = "b.kategori_id = ?"; $params[] = $kategori_id; $types .= 'i'; }
if ($penulis_id > 0)  { $where[] = "b.penulis_id = ?";  $params[] = $penulis_id;  $types .= 'i'; }
if ($penerbit_id > 0) { $where[] = "b.penerbit_id = ?"; $params[] = $penerbit_id; $types .= 'i'; }
if ($status !== '')   { $where[] = "b.status = ?";      $params[] = $status;      $types .= 's'; }
if ($tahun > 0)       { $where[] = "b.tahun_terbit = ?";$params[] = $tahun;       $types .= 'i'; }

$where_sql = implode(' AND ', $where);

// ===== Summary =====
$summary = array(
    'total_buku'    => 0,
    'tersedia'      => 0,
    'dipinjam'      => 0,
    'tidak_tersedia'=> 0,
    'total_kategori'=> 0,
    'total_eksemplar'=> 0
);

$sql = "SELECT 
    COUNT(*) AS total_buku,
    SUM(CASE WHEN status='tersedia' THEN 1 ELSE 0 END) AS tersedia,
    SUM(CASE WHEN status='dipinjam' THEN 1 ELSE 0 END) AS dipinjam,
    SUM(CASE WHEN status='tidak_tersedia' THEN 1 ELSE 0 END) AS tidak_tersedia,
    COALESCE(SUM(stok), 0) AS total_eksemplar
    FROM books b WHERE $where_sql";
$stmt = $db->prepare($sql);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
if ($row) {
    $summary['total_buku']     = (int) $row['total_buku'];
    $summary['tersedia']       = (int) $row['tersedia'];
    $summary['dipinjam']       = (int) $row['dipinjam'];
    $summary['tidak_tersedia'] = (int) $row['tidak_tersedia'];
    $summary['total_eksemplar']= (int) $row['total_eksemplar'];
}

$res = $db->query("SELECT COUNT(*) AS t FROM categories WHERE deleted_at IS NULL");
if ($res) $summary['total_kategori'] = (int) $res->fetch_assoc()['t'];

// ===== Grafik per kategori =====
$chart_kategori = array();
$sql_chart = "
    SELECT c.nama AS kategori, COUNT(b.id) AS jumlah
    FROM books b
    LEFT JOIN categories c ON c.id = b.kategori_id
    WHERE $where_sql
    GROUP BY b.kategori_id, c.nama
    ORDER BY jumlah DESC
    LIMIT 10
";
$stmt = $db->prepare($sql_chart);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) $chart_kategori[] = $row;

// ===== Grafik per tahun =====
$chart_tahun = array();
$res = $db->query("
    SELECT tahun_terbit AS tahun, COUNT(*) AS jumlah 
    FROM books 
    WHERE deleted_at IS NULL AND tahun_terbit > 0
    GROUP BY tahun_terbit 
    ORDER BY tahun_terbit ASC 
    LIMIT 20
");
if ($res) while ($row = $res->fetch_assoc()) $chart_tahun[] = $row;

// ===== Data tabel =====
$sql_data = "
    SELECT
        b.id, b.isbn, b.judul, b.tahun_terbit, b.stok, b.stok_tersedia, b.status,
        c.nama AS kategori_nama,
        a.nama AS penulis_nama,
        p.nama AS penerbit_nama
    FROM books b
    LEFT JOIN categories c ON c.id = b.kategori_id
    LEFT JOIN authors    a ON a.id = b.penulis_id
    LEFT JOIN publishers p ON p.id = b.penerbit_id
    WHERE $where_sql
    ORDER BY b.judul ASC
";
$stmt = $db->prepare($sql_data);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();

$data = array();
while ($row = $res->fetch_assoc()) $data[] = $row;

success('Laporan buku', array(
    'summary'       => $summary,
    'chart_kategori'=> $chart_kategori,
    'chart_tahun'   => $chart_tahun,
    'items'         => $data
));