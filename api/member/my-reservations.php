<?php
/**
 * API Member — My Reservations
 * GET /api/member/my-reservations.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/core/Session.php';
require_once __DIR__ . '/../../app/middleware/MemberMiddleware.php';

MemberMiddleware::requireLogin();

$db = getDB();
$memberId = Session::get('member_id');

$status = isset($_GET['status']) ? trim($_GET['status']) : '';

$where = array("r.member_id = ?");
$params = array($memberId);
$types = 'i';

if ($status !== '') {
    $where[] = "r.status = ?";
    $params[] = $status;
    $types .= 's';
}

$where_sql = implode(' AND ', $where);

$sql = "
    SELECT
        r.id, r.kode_reservasi, r.tanggal_reservasi, r.batas_pengambilan, r.status,
        b.id AS book_id, b.judul, b.isbn, b.cover_url, b.tahun_terbit,
        a.nama AS penulis_nama,
        DATEDIFF(CURDATE(), r.batas_pengambilan) AS hari_lewat
    FROM reservations r
    LEFT JOIN books b ON b.id = r.book_id
    LEFT JOIN authors a ON a.id = b.penulis_id
    WHERE $where_sql
    ORDER BY r.created_at DESC
";

$stmt = $db->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$items = array();
while ($row = $result->fetch_assoc()) $items[] = $row;

success('Riwayat reservasi', array('items' => $items));