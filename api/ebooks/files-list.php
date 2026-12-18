<?php
/**
 * API Ebooks — List Files
 * GET /api/ebooks/files-list.php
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
$format = isset($_GET['format']) ? trim($_GET['format']) : '';
$status = isset($_GET['status']) ? trim($_GET['status']) : '';

$where = array("ef.id IS NOT NULL");
$params = array();
$types = '';

if ($search !== '') {
    $where[] = "(b.judul LIKE ? OR b.isbn LIKE ? OR ef.deskripsi LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'sss';
}

if ($format !== '') {
    $where[] = "ef.format = ?";
    $params[] = $format;
    $types .= 's';
}

if ($status !== '') {
    $where[] = "ef.status = ?";
    $params[] = $status;
    $types .= 's';
}

$where_sql = implode(' AND ', $where);

// Count
$count_sql = "
    SELECT COUNT(*) AS total
    FROM ebook_files ef
    LEFT JOIN books b ON b.id = ef.book_id
    WHERE $where_sql
";
$stmt = $db->prepare($count_sql);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_assoc()['total'];

// Data
$sql = "
    SELECT
        ef.id, ef.book_id, ef.file_url, ef.format, ef.ukuran_file,
        ef.deskripsi, ef.status, ef.uploaded_at,
        b.judul, b.isbn, b.cover_url,
        (SELECT COUNT(*) FROM ebook_access ea WHERE ea.ebook_id = ef.id) AS has_access
    FROM ebook_files ef
    LEFT JOIN books b ON b.id = ef.book_id
    WHERE $where_sql
    ORDER BY ef.uploaded_at DESC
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

success('Daftar file e-book', array(
    'items'    => $data,
    'total'    => $total,
    'page'     => $page,
    'per_page' => $per_page,
    'total_pages' => (int) ceil($total / $per_page)
));