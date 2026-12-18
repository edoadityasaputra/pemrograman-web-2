<?php
/**
 * API Ebooks — Detail Access
 * GET /api/ebooks/access-detail.php?ebook_id=1
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$ebook_id = isset($_GET['ebook_id']) ? (int)$_GET['ebook_id'] : 0;
if ($ebook_id <= 0) error('ID ebook tidak valid', 422);

$db = getDB();

// Info ebook
$stmt = $db->prepare("
    SELECT ef.*, b.judul, b.isbn, b.cover_url
    FROM ebook_files ef
    LEFT JOIN books b ON b.id = ef.book_id
    WHERE ef.id = ? LIMIT 1
");
$stmt->bind_param('i', $ebook_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) notFound('E-book tidak ditemukan');
$ebook = $res->fetch_assoc();

// Info akses (kalau ada)
$stmt = $db->prepare("SELECT * FROM ebook_access WHERE ebook_id = ? LIMIT 1");
$stmt->bind_param('i', $ebook_id);
$stmt->execute();
$res = $stmt->get_result();
$access = $res->num_rows > 0 ? $res->fetch_assoc() : null;

success('Detail akses', array(
    'ebook'  => $ebook,
    'access' => $access
));