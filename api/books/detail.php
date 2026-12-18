<?php
/**
 * API Books — Detail
 * GET /api/books/detail.php?id=1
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
        b.*,
        c.nama AS kategori_nama,
        a.nama AS penulis_nama,
        p.nama AS penerbit_nama
    FROM books b
    LEFT JOIN categories c ON c.id = b.kategori_id
    LEFT JOIN authors    a ON a.id = b.penulis_id
    LEFT JOIN publishers p ON p.id = b.penerbit_id
    WHERE b.id = ? AND b.deleted_at IS NULL
    LIMIT 1
");
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) notFound('Buku tidak ditemukan');

success('Detail buku', $result->fetch_assoc());