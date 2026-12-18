<?php
/**
 * API Reservations — List
 * GET /api/reservations/list.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$db = getDB();

$page     = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = isset($_GET['per_page']) ? min(100, max(5, (int)$_GET['per_page'])) : 10;
$offset   = ($page - 1) * $per_page;

$search   = isset($_GET['search']) ? trim($_GET['search']) : '';
$status   = isset($_GET['status']) ? trim($_GET['status']) : '';

$where = array("1=1");
$params = array();
$types = '';

if ($search !== '') {
    $where[] = "(r.kode_reservasi LIKE ? OR m.nama LIKE ? OR b.judul LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'sss';
}

if ($status !== '') {
    $where[] = "r.status = ?";
    $params[] = $status;
    $types .= 's';
}

$where_sql = implode(' AND ', $where);

// Count
$count_sql = "
    SELECT COUNT(*) AS total 
    FROM reservations r
    LEFT JOIN members m ON m.id = r.member_id
    LEFT JOIN books b ON b.id = r.book_id
    WHERE $where_sql
";
$stmt = $db->prepare($count_sql);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_assoc()['total'];

// Data
$sql = "
    SELECT 
        r.id, r.kode_reservasi, r.tanggal_reservasi, r.batas_pengambilan,
        r.status, r.created_at,
        m.id AS member_id, m.nama AS member_nama, m.nomor_anggota,
        b.id AS book_id, b.judul AS book_judul, b.isbn, b.cover_url
    FROM reservations r
    LEFT JOIN members m ON m.id = r.member_id
    LEFT JOIN books b ON b.id = r.book_id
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
while ($row = $result->fetch_assoc()) $data[] = $row;

success('Daftar reservasi', array(
    'items'    => $data,
    'total'    => $total,
    'page'     => $page,
    'per_page' => $per_page,
    'total_pages' => (int) ceil($total / $per_page)
));