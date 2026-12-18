<?php
/**
 * API Notifications — List
 * GET /api/notifications/list.php
 * Mengembalikan notifikasi: reservasi pending & peminjaman telat
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$db = getDB();
$notifications = array();
$total = 0;

// ============================================
// 1. Reservasi yang menunggu (pending)
// ============================================
$sql = "
    SELECT
        r.id,
        r.tanggal_reservasi,
        r.status,
        b.judul AS judul_buku,
        m.nama  AS nama_anggota
    FROM reservations r
    LEFT JOIN books   b ON b.id = r.book_id
    LEFT JOIN members m ON m.id = r.member_id
    WHERE r.status IN ('pending','menunggu','menunggu_konfirmasi')
    ORDER BY r.tanggal_reservasi DESC
    LIMIT 10
";
$res = $db->query($sql);
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $notifications[] = array(
            'type'  => 'reservasi',
            'icon'  => 'calendar-check',
            'title' => 'Reservasi Baru',
            'text'  => ($row['nama_anggota'] ?: 'Anggota') . ' memesan "' . ($row['judul_buku'] ?: 'Buku') . '"',
            'time'  => $row['tanggal_reservasi'],
            'url'   => '/pages/transaksi/reservasi.php',
        );
    }
}

// Hitung total reservasi pending
$res = $db->query("SELECT COUNT(*) AS total FROM reservations WHERE status IN ('pending','menunggu','menunggu_konfirmasi')");
if ($res) $total += (int) $res->fetch_assoc()['total'];

// ============================================
// 2. Peminjaman yang telat
// ============================================
$sql = "
    SELECT
        l.id,
        l.tanggal_jatuh_tempo,
        m.nama AS nama_anggota,
        GROUP_CONCAT(b.judul SEPARATOR ', ') AS judul_buku
    FROM loans l
    LEFT JOIN members m ON m.id = l.member_id
    LEFT JOIN loan_items li ON li.loan_id = l.id
    LEFT JOIN books b ON b.id = li.book_id
    WHERE l.status IN ('dipinjam','terlambat')
      AND l.tanggal_jatuh_tempo < CURDATE()
    GROUP BY l.id
    ORDER BY l.tanggal_jatuh_tempo ASC
    LIMIT 10
";
$res = $db->query($sql);
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $telat_hari = (int) ((strtotime(date('Y-m-d')) - strtotime($row['tanggal_jatuh_tempo'])) / 86400);
        $notifications[] = array(
            'type'  => 'terlambat',
            'icon'  => 'alert-triangle',
            'title' => 'Peminjaman Terlambat',
            'text'  => ($row['nama_anggota'] ?: 'Anggota') . ' telat ' . $telat_hari . ' hari — "' . ($row['judul_buku'] ?: '-') . '"',
            'time'  => $row['tanggal_jatuh_tempo'],
            'url'   => '/pages/transaksi/pengembalian.php',
        );
    }
}

// Hitung total peminjaman telat
$res = $db->query("
    SELECT COUNT(*) AS total FROM loans
    WHERE status IN ('dipinjam','terlambat')
      AND tanggal_jatuh_tempo < CURDATE()
");
if ($res) $total += (int) $res->fetch_assoc()['total'];

// ============================================
// Sort by time (terbaru dulu)
// ============================================
usort($notifications, function ($a, $b) {
    return strtotime($b['time']) - strtotime($a['time']);
});

// Ambil 10 teratas
$notifications = array_slice($notifications, 0, 10);

success('Daftar notifikasi', array(
    'items' => $notifications,
    'total' => $total,
));