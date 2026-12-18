<?php
/**
 * API Publishers — List
 * GET /api/publishers/list.php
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

$where  = array("p.deleted_at IS NULL");
$params = array();
$types  = '';

if ($search !== '') {
    $where[] = "(p.nama LIKE ? OR p.email LIKE ? OR p.alamat LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'sss';
}

if ($status !== '') {
    $where[] = "p.status = ?";
    $params[] = $status;
    $types .= 's';
}

$where_sql = implode(' AND ', $where);

$stmt = $db->prepare("SELECT COUNT(*) AS total FROM publishers p WHERE $where_sql");
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_assoc()['total'];

$sql = "
    SELECT
        p.id, p.nama, p.alamat, p.email, p.telepon, p.website, p.status, p.created_at,
        (SELECT COUNT(*) FROM books b WHERE b.penerbit_id = p.id AND b.deleted_at IS NULL) AS jumlah_buku
    FROM publishers p
    WHERE $where_sql
    ORDER BY p.created_at DESC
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

success('Daftar penerbit', array(
    'items'    => $data,
    'total'    => $total,
    'page'     => $page,
    'per_page' => $per_page,
    'total_pages' => (int) ceil($total / $per_page)
));