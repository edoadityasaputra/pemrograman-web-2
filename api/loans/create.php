<?php
/**
 * API Loans — Create (Peminjaman Baru)
 * POST /api/loans/create.php
 * Body: { member_id, book_ids: [1,2], tanggal_pinjam, tanggal_jatuh_tempo, catatan }
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();
AuthMiddleware::requirePermission('peminjaman', 'create');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

$input = getInput();
$db = getDB();

$member_id          = (int)(isset($input['member_id']) ? $input['member_id'] : 0);
$book_ids           = isset($input['book_ids']) && is_array($input['book_ids']) ? $input['book_ids'] : array();
$tanggal_pinjam     = trim(isset($input['tanggal_pinjam']) ? $input['tanggal_pinjam'] : date('Y-m-d'));
$tanggal_jatuh_tempo= trim(isset($input['tanggal_jatuh_tempo']) ? $input['tanggal_jatuh_tempo'] : date('Y-m-d', strtotime('+7 days')));
$catatan            = trim(isset($input['catatan']) ? $input['catatan'] : '');

// Waktu pinjam lengkap (tanggal + jam sekarang)
$waktu_pinjam = date('Y-m-d H:i:s');

// Validasi
$errors = array();
if ($member_id <= 0) $errors['member_id'] = 'Anggota wajib dipilih';
if (empty($book_ids)) $errors['book_ids'] = 'Minimal pilih 1 buku';
if (!strtotime($tanggal_pinjam)) $errors['tanggal_pinjam'] = 'Tanggal pinjam tidak valid';
if (!strtotime($tanggal_jatuh_tempo)) $errors['tanggal_jatuh_tempo'] = 'Tanggal jatuh tempo tidak valid';
if (strtotime($tanggal_jatuh_tempo) < strtotime($tanggal_pinjam)) {
    $errors['tanggal_jatuh_tempo'] = 'Jatuh tempo harus setelah tanggal pinjam';
}

if (!empty($errors)) validationError($errors);

// Cek anggota
$stmt = $db->prepare("SELECT id, nama, nomor_anggota FROM members WHERE id = ? AND status = 'aktif' AND deleted_at IS NULL LIMIT 1");
$stmt->bind_param('i', $member_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) error('Anggota tidak ditemukan atau tidak aktif', 404);
$member = $res->fetch_assoc();

// Cek setting peminjaman
$max_buku = 3;
$res_setting = $db->query("SELECT `value` FROM system_settings WHERE kategori='peminjaman' AND `key`='max_buku' LIMIT 1");
if ($res_setting && $res_setting->num_rows > 0) {
    $max_buku = (int) $res_setting->fetch_assoc()['value'];
}

if (count($book_ids) > $max_buku) {
    validationError(array('book_ids' => 'Maksimal ' . $max_buku . ' buku per transaksi'));
}

// Cek apakah anggota masih punya pinjaman aktif
$stmt = $db->prepare("
    SELECT COUNT(*) AS total FROM loans 
    WHERE member_id = ? AND status IN ('menunggu','dipinjam','terlambat')
");
$stmt->bind_param('i', $member_id);
$stmt->execute();
$pinjaman_aktif = (int) $stmt->get_result()->fetch_assoc()['total'];

if ($pinjaman_aktif > 0) {
    error('Anggota masih memiliki pinjaman aktif. Selesaikan dulu.', 400);
}

// Validasi buku & stok
$books_data = array();
foreach ($book_ids as $bid) {
    $bid = (int) $bid;
    if ($bid <= 0) continue;

    $stmt = $db->prepare("SELECT id, judul, stok_tersedia FROM books WHERE id = ? AND deleted_at IS NULL LIMIT 1");
    $stmt->bind_param('i', $bid);
    $stmt->execute();
    $res_b = $stmt->get_result();
    if ($res_b->num_rows === 0) {
        validationError(array('book_ids' => "Buku dengan ID $bid tidak ditemukan"));
    }
    $book = $res_b->fetch_assoc();
    if ($book['stok_tersedia'] <= 0) {
        validationError(array('book_ids' => "Buku \"{$book['judul']}\" tidak tersedia (stok habis)"));
    }
    $books_data[] = $book;
}

// Mulai transaksi database
$db->begin_transaction();

try {
    // Generate kode transaksi
    $prefix = 'PJM-' . date('Ymd') . '-';
    $stmt = $db->prepare("SELECT kode_transaksi FROM loans WHERE kode_transaksi LIKE ? ORDER BY id DESC LIMIT 1");
    $like = $prefix . '%';
    $stmt->bind_param('s', $like);
    $stmt->execute();
    $res_code = $stmt->get_result();

    $next = 1;
    if ($res_code->num_rows > 0) {
        $last = $res_code->fetch_assoc()['kode_transaksi'];
        $next = (int) substr($last, -4) + 1;
    }
    $kode = $prefix . str_pad($next, 4, '0', STR_PAD_LEFT);

    $userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;

    // Insert loans — TAMBAH waktu_pinjam
    $stmt = $db->prepare("
        INSERT INTO loans 
        (kode_transaksi, member_id, petugas_id, tanggal_pinjam, waktu_pinjam, tanggal_jatuh_tempo, status, catatan)
        VALUES (?, ?, ?, ?, ?, ?, 'dipinjam', ?)
    ");
    $stmt->bind_param('siissss', $kode, $member_id, $userId, $tanggal_pinjam, $waktu_pinjam, $tanggal_jatuh_tempo, $catatan);
    if (!$stmt->execute()) throw new Exception('Gagal menyimpan transaksi: ' . $stmt->error);

    $loan_id = $stmt->insert_id;

    // Insert loan_items + update stok
    foreach ($books_data as $book) {
        $stmt = $db->prepare("INSERT INTO loan_items (loan_id, book_id, jumlah) VALUES (?, ?, 1)");
        $stmt->bind_param('ii', $loan_id, $book['id']);
        if (!$stmt->execute()) throw new Exception('Gagal menyimpan item: ' . $stmt->error);

        // Update stok
        $stmt = $db->prepare("UPDATE books SET stok_tersedia = stok_tersedia - 1 WHERE id = ? AND stok_tersedia > 0");
        $stmt->bind_param('i', $book['id']);
        if (!$stmt->execute()) throw new Exception('Gagal update stok: ' . $stmt->error);
    }

    // Log
    $log = $db->prepare("INSERT INTO activity_logs (user_id, aksi, modul, keterangan) VALUES (?, 'create', 'loans', ?)");
    $ket = "Peminjaman $kode untuk {$member['nama']}";
    $log->bind_param('is', $userId, $ket);
    $log->execute();

    $db->commit();

    success('Peminjaman berhasil dibuat', array(
        'id' => $loan_id,
        'kode_transaksi' => $kode,
        'waktu_pinjam' => $waktu_pinjam
    ));

} catch (Exception $e) {
    $db->rollback();
    error('Gagal membuat peminjaman: ' . $e->getMessage(), 500);
}