<?php
/**
 * API Ebooks — List Access
 * GET /api/ebooks/access-list.php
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
$jenis  = isset($_GET['jenis_akses']) ? trim($_GET['jenis_akses']) : '';
$status = isset($_GET['status']) ? trim($_GET['status']) : '';

$where = array("1=1");
$params = array();
$types = '';

if ($search !== '') {
    $where[] = "(b.judul LIKE ? OR b.isbn LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $types .= 'ss';
}

if ($jenis !== '') {
    $where[] = "ea.jenis_akses = ?";
    $params[] = $jenis;
    $types .= 's';
}

if ($status !== '') {
    $where[] = "ea.status = ?";
    $params[] = $status;
    $types .= 's';
}

$where_sql = implode(' AND ', $where);

// Count — pakai LEFT JOIN biar e-book tanpa akses tetap terhitung
$count_sql = "
    SELECT COUNT(*) AS total
    FROM ebook_files ef
    LEFT JOIN books b ON b.id = ef.book_id
    LEFT JOIN ebook_access ea ON ea.ebook_id = ef.id
    WHERE $where_sql
";
$stmt = $db->prepare($count_sql);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_assoc()['total'];

// Data
$sql = "
    SELECT
        ef.id AS ebook_id, ef.file_url, ef.format, ef.ukuran_file, ef.uploaded_at,
        b.judul, b.isbn, b.cover_url, b.tahun_terbit,
        ea.id AS access_id, ea.jenis_akses, ea.role_allowed,
        ea.can_read_online, ea.can_download,
        ea.tanggal_mulai, ea.tanggal_berakhir, ea.status AS access_status,
        ea.updated_at AS access_updated_at
    FROM ebook_files ef
    LEFT JOIN books b ON b.id = ef.book_id
    LEFT JOIN ebook_access ea ON ea.ebook_id = ef.id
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

success('Daftar akses e-book', array(
    'items'    => $data,
    'total'    => $total,
    'page'     => $page,
    'per_page' => $per_page,
    'total_pages' => (int) ceil($total / $per_page)
));