<?php
/**
 * API Reservations — Options
 * GET /api/reservations/options.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$db = getDB();

// Anggota aktif
$members = array();
$res = $db->query("
    SELECT id, nomor_anggota, nama 
    FROM members 
    WHERE status = 'aktif' AND deleted_at IS NULL 
    ORDER BY nama ASC 
    LIMIT 50
");
if ($res) while ($row = $res->fetch_assoc()) $members[] = $row;

// Buku (semua yang tidak deleted, tidak harus ada stok)
$books = array();
$res = $db->query("
    SELECT id, isbn, judul, stok_tersedia, cover_url
    FROM books 
    WHERE deleted_at IS NULL 
    ORDER BY judul ASC 
    LIMIT 50
");
if ($res) while ($row = $res->fetch_assoc()) $books[] = $row;

success('Options', array(
    'members' => $members,
    'books'   => $books
));