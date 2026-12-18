<?php
/**
 * API Ebooks — Detail File
 * GET /api/ebooks/files-detail.php?id=1
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) error('ID tidak valid', 422);

$db = getDB();

$stmt = $db->prepare("
    SELECT
        ef.*,
        b.judul, b.isbn, b.cover_url, b.tahun_terbit,
        a.nama AS penulis_nama,
        c.nama AS kategori_nama
    FROM ebook_files ef
    LEFT JOIN books b ON b.id = ef.book_id
    LEFT JOIN authors a ON a.id = b.penulis_id
    LEFT JOIN categories c ON c.id = b.kategori_id
    WHERE ef.id = ?
    LIMIT 1
");
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) notFound('File e-book tidak ditemukan');

success('Detail file e-book', $result->fetch_assoc());