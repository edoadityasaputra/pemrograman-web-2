<?php
/**
 * API Member — Ebooks List
 * GET /api/member/ebooks-list.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/core/Session.php';

Session::start();

$db = getDB();

$isLoggedIn = Session::has('member_id');
$memberRole = $isLoggedIn ? 'anggota' : 'guest';

$page     = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = isset($_GET['per_page']) ? min(50, max(6, (int)$_GET['per_page'])) : 12;
$offset   = ($page - 1) * $per_page;

$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// ===== WHERE: hanya e-book yang boleh diakses =====
// Kalau login → akses: publik + anggota
// Kalau guest → akses: publik saja
$accessFilter = $isLoggedIn ? "'publik','anggota'" : "'publik'";

$where = array(
    "ef.status = 'aktif'",
    "b.deleted_at IS NULL",
    "ea.status = 'aktif'",
    "ea.jenis_akses IN ($accessFilter)"
);

$params = array();
$types = '';

if ($search !== '') {
    $where[] = "(b.judul LIKE ? OR b.isbn LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $types .= 'ss';
}

$where_sql = implode(' AND ', $where);

// Count
$stmt = $db->prepare("
    SELECT COUNT(*) AS total 
    FROM ebook_files ef
    JOIN books b ON b.id = ef.book_id
    LEFT JOIN ebook_access ea ON ea.ebook_id = ef.id
    WHERE $where_sql
");
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$total = (int) $stmt->get_result()->fetch_assoc()['total'];

// Data
$sql = "
    SELECT
        ef.id, ef.format, ef.ukuran_file, ef.uploaded_at,
        b.id AS book_id, b.judul, b.isbn, b.cover_url, b.tahun_terbit,
        a.nama AS penulis_nama,
        c.nama AS kategori_nama,
        ea.jenis_akses, ea.can_read_online, ea.can_download
    FROM ebook_files ef
    JOIN books b ON b.id = ef.book_id
    LEFT JOIN authors a ON a.id = b.penulis_id
    LEFT JOIN categories c ON c.id = b.kategori_id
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

success('Daftar e-book', array(
    'items' => $data,
    'total' => $total,
    'page' => $page,
    'per_page' => $per_page,
    'total_pages' => (int) ceil($total / $per_page),
    'is_logged_in' => $isLoggedIn
));