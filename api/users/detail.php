<?php
/**
 * API Users — Detail
 * GET /api/users/detail.php?id=1
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) error('ID tidak valid', 422);

$db = getDB();

$stmt = $db->prepare("
    SELECT id, nama, username, email, role, foto_url, status, last_login, created_at, updated_at
    FROM users 
    WHERE id = ? AND deleted_at IS NULL 
    LIMIT 1
");
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) notFound('User tidak ditemukan');

success('Detail user', $result->fetch_assoc());