<?php
/**
 * API Returns — Search Loan
 * GET /api/returns/search-loan.php?q=...
 * Cari transaksi peminjaman yang belum dikembalikan
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$db = getDB();

$q = isset($_GET['q']) ? trim($_GET['q']) : '';

$sql = "
    SELECT 
        l.id, l.kode_transaksi, 
        l.tanggal_pinjam, l.waktu_pinjam, 
        l.tanggal_jatuh_tempo, l.status,
        m.id AS member_id, m.nama AS member_nama, m.nomor_anggota,
        (SELECT COUNT(*) FROM loan_items li WHERE li.loan_id = l.id) AS jumlah_buku,
        DATEDIFF(CURDATE(), l.tanggal_jatuh_tempo) AS hari_terlambat
    FROM loans l
    LEFT JOIN members m ON m.id = l.member_id
    WHERE l.status IN ('dipinjam', 'terlambat')
";

$params = array();
$types = '';

if ($q !== '') {
    $sql .= " AND (l.kode_transaksi LIKE ? OR m.nama LIKE ? OR m.nomor_anggota LIKE ?)";
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'sss';
}

$sql .= " ORDER BY l.tanggal_jatuh_tempo ASC LIMIT 20";

if (!empty($params)) {
    $stmt = $db->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $db->query($sql);
}

// Ambil denda_per_hari sekali saja (di luar loop)
$denda_per_hari = 1000;
$res_set = $db->query("SELECT `value` FROM system_settings WHERE kategori='peminjaman' AND `key`='denda_per_hari' LIMIT 1");
if ($res_set && $res_set->num_rows > 0) {
    $denda_per_hari = (int) $res_set->fetch_assoc()['value'];
}

$data = array();
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $hari = max(0, (int)$row['hari_terlambat']);
        $row['denda_estimasi'] = $hari * $denda_per_hari;
        $row['denda_per_hari'] = $denda_per_hari;

        // Hitung durasi berjalan (dari waktu_pinjam sampai sekarang)
        if (!empty($row['waktu_pinjam'])) {
            $detik = max(0, time() - strtotime($row['waktu_pinjam']));
            $h = floor($detik / 86400);
            $j = floor(($detik % 86400) / 3600);
            $m = floor(($detik % 3600) / 60);

            $parts = array();
            if ($h > 0) $parts[] = $h . ' hari';
            if ($j > 0) $parts[] = $j . ' jam';
            if ($m > 0 && $h === 0) $parts[] = $m . ' menit';
            $row['durasi_berjalan'] = empty($parts) ? '< 1 menit' : implode(' ', $parts);
        } else {
            $row['durasi_berjalan'] = null;
        }

        $data[] = $row;
    }
}

success('Hasil pencarian', $data);