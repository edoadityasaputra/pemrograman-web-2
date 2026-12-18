<?php
/**
 * API Ebooks — Update/Create Access
 * POST /api/ebooks/access-update.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

$input = getInput();
$db = getDB();

$ebook_id         = (int)(isset($input['ebook_id']) ? $input['ebook_id'] : 0);
$jenis_akses      = isset($input['jenis_akses']) ? $input['jenis_akses'] : 'anggota';
$role_allowed     = trim(isset($input['role_allowed']) ? $input['role_allowed'] : '');
$can_read_online  = !empty($input['can_read_online']) ? 1 : 0;
$can_download     = !empty($input['can_download']) ? 1 : 0;
$tanggal_mulai    = trim(isset($input['tanggal_mulai']) ? $input['tanggal_mulai'] : '');
$tanggal_berakhir = trim(isset($input['tanggal_berakhir']) ? $input['tanggal_berakhir'] : '');
$status           = isset($input['status']) ? $input['status'] : 'aktif';

if ($ebook_id <= 0) error('ID ebook tidak valid', 422);

$allowed_jenis = array('publik','anggota','admin','terbatas');
if (!in_array($jenis_akses, $allowed_jenis)) $jenis_akses = 'anggota';

$allowed_status = array('aktif','nonaktif');
if (!in_array($status, $allowed_status)) $status = 'aktif';

// Cek ebook
$stmt = $db->prepare("SELECT id FROM ebook_files WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $ebook_id);
$stmt->execute();
if ($stmt->get_result()->num_rows === 0) notFound('E-book tidak ditemukan');

// Null handling untuk tanggal
$tgl_mulai_val    = $tanggal_mulai !== '' ? $tanggal_mulai : null;
$tgl_berakhir_val = $tanggal_berakhir !== '' ? $tanggal_berakhir : null;

// Cek apakah sudah ada
$stmt = $db->prepare("SELECT id FROM ebook_access WHERE ebook_id = ? LIMIT 1");
$stmt->bind_param('i', $ebook_id);
$stmt->execute();
$exists = $stmt->get_result()->num_rows > 0;

if ($exists) {
    // Update
    $stmt = $db->prepare("
        UPDATE ebook_access SET
            jenis_akses = ?, role_allowed = ?, can_read_online = ?, can_download = ?,
            tanggal_mulai = ?, tanggal_berakhir = ?, status = ?
        WHERE ebook_id = ?
    ");
    $stmt->bind_param(
        'ssiisssi',
        $jenis_akses, $role_allowed, $can_read_online, $can_download,
        $tgl_mulai_val, $tgl_berakhir_val, $status, $ebook_id
    );
    if (!$stmt->execute()) error('Gagal update: ' . $stmt->error, 500);
} else {
    // Insert
    $stmt = $db->prepare("
        INSERT INTO ebook_access
        (ebook_id, jenis_akses, role_allowed, can_read_online, can_download, tanggal_mulai, tanggal_berakhir, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param(
        'issiisss',
        $ebook_id, $jenis_akses, $role_allowed, $can_read_online, $can_download,
        $tgl_mulai_val, $tgl_berakhir_val, $status
    );
    if (!$stmt->execute()) error('Gagal menyimpan: ' . $stmt->error, 500);
}

// Log
$userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
$log = $db->prepare("INSERT INTO activity_logs (user_id, aksi, modul, keterangan) VALUES (?, 'update', 'ebook_access', ?)");
$ket = "Update akses e-book ID $ebook_id ($jenis_akses)";
$log->bind_param('is', $userId, $ket);
$log->execute();

success($exists ? 'Akses berhasil diupdate' : 'Akses berhasil dibuat');