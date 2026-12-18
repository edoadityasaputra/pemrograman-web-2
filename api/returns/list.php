<?php
/**
 * API Returns — List
 * GET /api/returns/list.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$db = getDB();

$page     = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = isset($_GET['per_page']) ? min(100, max(5, (int)$_GET['per_page'])) : 10;
$offset   = ($page - 1) * $per_page;

$search     = isset($_GET['search']) ? trim($_GET['search']) : '';
$kondisi    = isset($_GET['kondisi']) ? trim($_GET['kondisi']) : '';
$tgl_dari   = isset($_GET['tgl_dari']) ? trim($_GET['tgl_dari']) : '';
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

$where_sql = implode(' AND ', $where);

// Count
$count_sql = "
    SELECT COUNT(*) AS total 
    FROM returns r
    LEFT JOIN loans l ON l.id = r.loan_id
    LEFT JOIN members m ON m.id = l.member_id
    WHERE $where_sql
";
$stmt = $db->prepare($count_sql);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_assoc()['total'];

// Data
$sql = "
    SELECT 
        r.id, r.loan_id, r.tanggal_kembali, r.keterlambatan_hari, r.denda, r.kondisi_buku, r.created_at,
        l.kode_transaksi, l.waktu_pinjam, l.waktu_kembali,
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
    ORDER BY r.created_at DESC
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
    // Hitung durasi
    $row['durasi_jam'] = null;
    $row['durasi_text'] = null;
    if (!empty($row['waktu_pinjam']) && !empty($row['waktu_kembali'])) {
        $detik = max(0, strtotime($row['waktu_kembali']) - strtotime($row['waktu_pinjam']));
        $hari = floor($detik / 86400);
        $jam  = floor(($detik % 86400) / 3600);
        $menit = floor(($detik % 3600) / 60);

        $row['durasi_jam'] = floor($detik / 3600);

        $parts = array();
        if ($hari > 0) $parts[] = $hari . ' hari';
        if ($jam > 0)  $parts[] = $jam . ' jam';
        if ($menit > 0 && $hari === 0) $parts[] = $menit . ' menit';
        $row['durasi_text'] = empty($parts) ? '< 1 menit' : implode(' ', $parts);
    }
    $data[] = $row;
}

success('Daftar pengembalian', array(
    'items'    => $data,
    'total'    => $total,
    'page'     => $page,
    'per_page' => $per_page,
    'total_pages' => (int) ceil($total / $per_page)
));