<?php
/**
 * API Member — Ebook Detail
 * GET /api/member/ebook-detail.php?id=1
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/core/Session.php';

Session::start();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) error('ID tidak valid', 422);

$isLoggedIn = Session::has('member_id');
$db = getDB();

$stmt = $db->prepare("
    SELECT
        ef.id, ef.file_url, ef.format, ef.ukuran_file, ef.deskripsi, ef.uploaded_at,
        b.id AS book_id, b.judul, b.isbn, b.cover_url, b.tahun_terbit, b.bahasa, b.jumlah_halaman,
        a.nama AS penulis_nama,
        p.nama AS penerbit_nama,
        c.nama AS kategori_nama,
        ea.jenis_akses, ea.role_allowed, ea.can_read_online, ea.can_download,
        ea.tanggal_mulai, ea.tanggal_berakhir, ea.status AS access_status
    FROM ebook_files ef
    JOIN books b ON b.id = ef.book_id
    LEFT JOIN authors a ON a.id = b.penulis_id
    LEFT JOIN publishers p ON p.id = b.penerbit_id
    LEFT JOIN categories c ON c.id = b.kategori_id
    LEFT JOIN ebook_access ea ON ea.ebook_id = ef.id
    WHERE ef.id = ? AND ef.status = 'aktif' AND b.deleted_at IS NULL
    LIMIT 1
");
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) notFound('E-book tidak ditemukan');
$ebook = $res->fetch_assoc();

// Cek akses
$jenis = $ebook['jenis_akses'] ?: 'anggota';

if (!$isLoggedIn && $jenis !== 'publik') {
    error('Login dulu untuk mengakses e-book ini', 401);
}

if ($isLoggedIn && $jenis === 'admin') {
    error('E-book ini hanya untuk admin', 403);
}

// Cek periode akses
if (!empty($ebook['tanggal_mulai']) && strtotime($ebook['tanggal_mulai']) > time()) {
    error('Akses e-book belum dimulai', 403);
}
if (!empty($ebook['tanggal_berakhir']) && strtotime($ebook['tanggal_berakhir']) < time()) {
    error('Akses e-book sudah berakhir', 403);
}

// Jangan kirim file_url di list — kirim hanya kalau boleh baca
$canRead = (int) ($ebook['can_read_online'] ?? 0) === 1;
$canDownload = (int) ($ebook['can_download'] ?? 0) === 1;

if (!$canRead && !$canDownload) {
    error('E-book ini tidak dapat dibaca atau diunduh', 403);
}

// Kirim file_url
$ebook['file_available'] = true;
$ebook['can_read'] = $canRead;
$ebook['can_download'] = $canDownload;

success('Detail e-book', $ebook);