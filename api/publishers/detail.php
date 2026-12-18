<?php
/**
 * API Publishers — Detail
 * GET /api/publishers/detail.php?id=1
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) error('ID tidak valid', 422);

$db = getDB();

$stmt = $db->prepare("
    SELECT p.*,
        (SELECT COUNT(*) FROM books b WHERE b.penerbit_id = p.id AND b.deleted_at IS NULL) AS jumlah_buku
    FROM publishers p
    WHERE p.id = ? AND p.deleted_at IS NULL
    LIMIT 1
");
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) notFound('Penerbit tidak ditemukan');

success('Detail penerbit', $result->fetch_assoc());