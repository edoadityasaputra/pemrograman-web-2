<?php
/**
 * API Books — Delete
 * POST /api/books/delete.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

$input = getInput();
$db = getDB();

$id = (int)(isset($input['id']) ? $input['id'] : 0);
if ($id <= 0) error('ID tidak valid', 422);

$stmt = $db->prepare("SELECT id, judul, cover_url FROM books WHERE id = ? AND deleted_at IS NULL LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) notFound('Buku tidak ditemukan');
$book = $result->fetch_assoc();

// Cek apakah sedang dipinjam
$stmt = $db->prepare("
    SELECT COUNT(*) AS total FROM loan_items li
    JOIN loans l ON l.id = li.loan_id
    WHERE li.book_id = ? AND l.status IN ('dipinjam','terlambat')
");
$stmt->bind_param('i', $id);
$stmt->execute();
$dipinjam = (int) $stmt->get_result()->fetch_assoc()['total'];

if ($dipinjam > 0) {
    error('Tidak bisa dihapus. Buku sedang dipinjam.', 400);
}

// Soft delete
$stmt = $db->prepare("UPDATE books SET deleted_at = NOW() WHERE id = ?");
$stmt->bind_param('i', $id);
if (!$stmt->execute()) error('Gagal menghapus', 500);

// ============================================
// Hapus file cover fisik
// ============================================
// cover_url sekarang berbentuk: /uploads/covers/xxx.png
// Path fisiknya: public/uploads/covers/xxx.png
if (!empty($book['cover_url'])) {
    // Bersihkan kemungkinan prefix lama (jaga-jaga untuk data lama)
    $clean_url = str_replace('/perpus_mikhb/public', '', $book['cover_url']);
    $old_path  = __DIR__ . '/../../public' . $clean_url;

    if (file_exists($old_path) && is_file($old_path)) {
        @unlink($old_path);
    }
}

// Log
$userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
$log = $db->prepare("INSERT INTO activity_logs (user_id, aksi, modul, keterangan) VALUES (?, 'delete', 'books', ?)");
$ket = "Hapus buku: " . $book['judul'];
$log->bind_param('is', $userId, $ket);
$log->execute();

success('Buku berhasil dihapus');