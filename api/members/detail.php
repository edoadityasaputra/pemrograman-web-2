<?php
/**
 * API Members — Detail
 * GET /api/members/detail.php?id=1
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) error('ID tidak valid', 422);

$db = getDB();

$stmt = $db->prepare("
    SELECT m.*,
        (SELECT COUNT(*) FROM loans l WHERE l.member_id = m.id AND l.status IN ('dipinjam','terlambat')) AS sedang_pinjam,
        (SELECT COUNT(*) FROM loans l WHERE l.member_id = m.id) AS total_pinjam
    FROM members m
    WHERE m.id = ? AND m.deleted_at IS NULL
    LIMIT 1
");
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) notFound('Anggota tidak ditemukan');

success('Detail anggota', $result->fetch_assoc());