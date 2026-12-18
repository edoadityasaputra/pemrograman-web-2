<?php
/**
 * API Loans — List
 * GET /api/loans/list.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$db = getDB();

$page     = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = isset($_GET['per_page']) ? min(100, max(5, (int)$_GET['per_page'])) : 10;
$offset   = ($page - 1) * $per_page;

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status = isset($_GET['status']) ? trim($_GET['status']) : '';
$tgl_dari = isset($_GET['tgl_dari']) ? trim($_GET['tgl_dari']) : '';
$tgl_sampai = isset($_GET['tgl_sampai']) ? trim($_GET['tgl_sampai']) : '';

$where = array("1=1");
$params = array();
$types = '';

if ($search !== '') {
    $where[] = "(l.kode_transaksi LIKE ? OR m.nama LIKE ? OR m.nomor_anggota LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'sss';
}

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

$where_sql = implode(' AND ', $where);

// Count
$count_sql = "
    SELECT COUNT(*) AS total 
    FROM loans l
    LEFT JOIN members m ON m.id = l.member_id
    WHERE $where_sql
";
$stmt = $db->prepare($count_sql);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_assoc()['total'];

// Data — TAMBAH waktu_pinjam + waktu_kembali
$sql = "
    SELECT 
        l.id, l.kode_transaksi, 
        l.tanggal_pinjam, l.waktu_pinjam, 
        l.tanggal_jatuh_tempo, 
        l.tanggal_kembali, l.waktu_kembali, 
        l.status, l.catatan, l.created_at,
        m.id AS member_id, m.nama AS member_nama, m.nomor_anggota,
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
    ORDER BY l.created_at DESC
    LIMIT ? OFFSET ?
";

$params_data = $params;
$params_data[] = $per_page;
$params_data[] = $offset;
$types_data = $types . 'ii';

$stmt = $db->prepare($sql);
$stmt->bind_param($types_data, ...$params_data);
$stmt->execute();
$result = $stmt->get_result();

$data = array();
while ($row = $result->fetch_assoc()) {
    // Hitung durasi kalau sudah ada waktu_kembali
    $row['durasi_jam'] = null;
    if (!empty($row['waktu_pinjam']) && !empty($row['waktu_kembali'])) {
        $detik = strtotime($row['waktu_kembali']) - strtotime($row['waktu_pinjam']);
        $row['durasi_jam'] = max(0, floor($detik / 3600));
    }
    $data[] = $row;
}

success('Daftar peminjaman', array(
    'items'    => $data,
    'total'    => $total,
    'page'     => $page,
    'per_page' => $per_page,
    'total_pages' => (int) ceil($total / $per_page)
));