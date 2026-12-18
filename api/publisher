<?php
/**
 * API Authors — Detail
 * GET /api/authors/detail.php?id=1
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) error('ID tidak valid', 422);

$db = getDB();

$stmt = $db->prepare("
    SELECT a.*,
        (SELECT COUNT(*) FROM books b WHERE b.penulis_id = a.id AND b.deleted_at IS NULL) AS jumlah_buku
    FROM authors a
    WHERE a.id = ? AND a.deleted_at IS NULL
    LIMIT 1
");
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) notFound('Penulis tidak ditemukan');

success('Detail penulis', $result->fetch_assoc());