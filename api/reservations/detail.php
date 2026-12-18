<?php
/**
 * API Reservations — Detail
 * GET /api/reservations/detail.php?id=1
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
        r.*,
        m.nomor_anggota, m.nama AS member_nama, m.email AS member_email, m.telepon AS member_telepon,
        b.id AS book_id, b.isbn, b.judul AS book_judul, b.cover_url, b.tahun_terbit, b.stok_tersedia
    FROM reservations r
    LEFT JOIN members m ON m.id = r.member_id
    LEFT JOIN books b ON b.id = r.book_id
    WHERE r.id = ?
    LIMIT 1
");
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) notFound('Reservasi tidak ditemukan');

success('Detail reservasi', $result->fetch_assoc());