<?php
/**
 * API Member — My Loans
 * GET /api/member/my-loans.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/core/Session.php';
require_once __DIR__ . '/../../app/middleware/MemberMiddleware.php';

MemberMiddleware::requireLogin();

$db = getDB();
$memberId = Session::get('member_id');

$status = isset($_GET['status']) ? trim($_GET['status']) : '';

$where = array("l.member_id = ?");
$params = array($memberId);
$types = 'i';

if ($status !== '') {
    $where[] = "l.status = ?";
    $params[] = $status;
    $types .= 's';
}

$where_sql = implode(' AND ', $where);

$sql = "
    SELECT
        l.id, l.kode_transaksi, l.tanggal_pinjam, l.tanggal_jatuh_tempo,
        l.tanggal_kembali, l.status, l.catatan,
        u.nama AS petugas_nama,
        (SELECT COUNT(*) FROM loan_items li WHERE li.loan_id = l.id) AS jumlah_buku,
        DATEDIFF(CURDATE(), l.tanggal_jatuh_tempo) AS hari_terlambat,
        (SELECT GROUP_CONCAT(
            CONCAT(b.judul, '|', COALESCE(b.cover_url, ''), '|', b.isbn)
            SEPARATOR ';;'
         )
         FROM loan_items li 
         JOIN books b ON b.id = li.book_id 
         WHERE li.loan_id = l.id) AS books_data
    FROM loans l
    LEFT JOIN users u ON u.id = l.petugas_id
    WHERE $where_sql
    ORDER BY l.created_at DESC
";

$stmt = $db->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$items = array();
while ($row = $result->fetch_assoc()) {
    // Parse books_data
    $books = array();
    if (!empty($row['books_data'])) {
        $parts = explode(';;', $row['books_data']);
        foreach ($parts as $p) {
            $b = explode('|', $p);
            $books[] = array(
                'judul' => $b[0] ?? '',
                'cover_url' => $b[1] ?? '',
                'isbn' => $b[2] ?? ''
            );
        }
    }
    $row['books'] = $books;
    unset($row['books_data']);
    $items[] = $row;
}

success('Riwayat peminjaman', array('items' => $items));