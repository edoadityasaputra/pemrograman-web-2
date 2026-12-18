<?php
/**
 * API Ebooks — Access Summary
 * GET /api/ebooks/access-summary.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$db = getDB();

$summary = array(
    'total_ebook'   => 0,
    'ada_akses'     => 0,
    'tanpa_akses'   => 0,
    'publik'        => 0,
    'anggota'       => 0,
    'admin'         => 0,
    'terbatas'      => 0
);

$res = $db->query("SELECT COUNT(*) AS t FROM ebook_files");
if ($res) $summary['total_ebook'] = (int) $res->fetch_assoc()['t'];

$res = $db->query("SELECT COUNT(*) AS t FROM ebook_access");
if ($res) $summary['ada_akses'] = (int) $res->fetch_assoc()['t'];

$summary['tanpa_akses'] = max(0, $summary['total_ebook'] - $summary['ada_akses']);

$types = array('publik','anggota','admin','terbatas');
foreach ($types as $t) {
    $stmt = $db->prepare("SELECT COUNT(*) AS t FROM ebook_access WHERE jenis_akses = ? AND status = 'aktif'");
    $stmt->bind_param('s', $t);
    $stmt->execute();
    $summary[$t] = (int) $stmt->get_result()->fetch_assoc()['t'];
}

success('Summary akses', $summary);