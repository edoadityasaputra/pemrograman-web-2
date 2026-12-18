<?php
/**
 * API Loans — Options (dropdown anggota + buku)
 * GET /api/loans/options.php
 * Query: member_search, book_search
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$db = getDB();

$member_search = isset($_GET['member_search']) ? trim($_GET['member_search']) : '';
$book_search   = isset($_GET['book_search'])   ? trim($_GET['book_search'])   : '';

// ===== Anggota aktif =====
$members = array();
$sql = "SELECT id, nomor_anggota, nama, email, telepon 
        FROM members 
        WHERE status = 'aktif' AND deleted_at IS NULL";
$params = array();
$types = '';

if ($member_search !== '') {
    $sql .= " AND (nama LIKE ? OR nomor_anggota LIKE ? OR email LIKE ?)";
    $like = '%' . $member_search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'sss';
}

$sql .= " ORDER BY nama ASC LIMIT 20";

if (!empty($params)) {
    $stmt = $db->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();
} else {
    $res = $db->query($sql);
}
if ($res) while ($row = $res->fetch_assoc()) $members[] = $row;

// ===== Buku tersedia =====
$books = array();
$sql = "SELECT id, isbn, judul, stok_tersedia, cover_url
        FROM books 
        WHERE status = 'tersedia' 
          AND stok_tersedia > 0 
          AND deleted_at IS NULL";
$params = array();
$types = '';

if ($book_search !== '') {
    $sql .= " AND (judul LIKE ? OR isbn LIKE ?)";
    $like = '%' . $book_search . '%';
    $params[] = $like;
    $params[] = $like;
    $types .= 'ss';
}

$sql .= " ORDER BY judul ASC LIMIT 20";

if (!empty($params)) {
    $stmt = $db->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();
} else {
    $res = $db->query($sql);
}
if ($res) while ($row = $res->fetch_assoc()) $books[] = $row;

success('Options', array(
    'members' => $members,
    'books'   => $books
));