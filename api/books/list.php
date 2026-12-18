<?php
/**
 * API Books — List
 * GET /api/books/list.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$db = getDB();

// Pagination
$page     = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = isset($_GET['per_page']) ? min(100, max(5, (int)$_GET['per_page'])) : 10;
$offset   = ($page - 1) * $per_page;

// Filter
$search      = isset($_GET['search'])      ? trim($_GET['search']) : '';
$kategori_id = isset($_GET['kategori_id']) ? (int)$_GET['kategori_id'] : 0;
$penulis_id  = isset($_GET['penulis_id'])  ? (int)$_GET['penulis_id']  : 0;
$penerbit_id = isset($_GET['penerbit_id']) ? (int)$_GET['penerbit_id'] : 0;
$status      = isset($_GET['status'])      ? trim($_GET['status']) : '';

// Sorting
$sort_by  = isset($_GET['sort_by']) ? $_GET['sort_by'] : 'created_at';
$sort_dir = (isset($_GET['sort_dir']) && strtolower($_GET['sort_dir']) === 'asc') ? 'ASC' : 'DESC';

$allowed_sort = array('judul', 'tahun_terbit', 'stok', 'created_at');
if (!in_array($sort_by, $allowed_sort)) $sort_by = 'created_at';

// Bangun WHERE
$where = array("b.deleted_at IS NULL");
$params = array();
$types  = '';

if ($search !== '') {
    $where[] = "(b.judul LIKE ? OR b.isbn LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $types .= 'ss';
}

if ($kategori_id > 0) { $where[] = "b.kategori_id = ?"; $params[] = $kategori_id; $types .= 'i'; }
if ($penulis_id > 0)  { $where[] = "b.penulis_id = ?";  $params[] = $penulis_id;  $types .= 'i'; }
if ($penerbit_id > 0) { $where[] = "b.penerbit_id = ?"; $params[] = $penerbit_id; $types .= 'i'; }

if ($status !== '') {
    $where[] = "b.status = ?";
    $params[] = $status;
    $types .= 's';
}

$where_sql = implode(' AND ', $where);

// Count total
$stmt = $db->prepare("SELECT COUNT(*) AS total FROM books b WHERE $where_sql");
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_assoc()['total'];

// Ambil data
$sql = "
    SELECT
        b.id, b.isbn, b.judul, b.tahun_terbit, b.stok, b.stok_tersedia,
        b.cover_url, b.status, b.created_at,
        c.nama AS kategori_nama,
        a.nama AS penulis_nama,
        p.nama AS penerbit_nama
    FROM books b
    LEFT JOIN categories c ON c.id = b.kategori_id
    LEFT JOIN authors    a ON a.id = b.penulis_id
    LEFT JOIN publishers p ON p.id = b.penerbit_id
    WHERE $where_sql
    ORDER BY b.$sort_by $sort_dir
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

success('Daftar buku', array(
    'items'    => $data,
    'total'    => $total,
    'page'     => $page,
    'per_page' => $per_page,
    'total_pages' => (int) ceil($total / $per_page)
));