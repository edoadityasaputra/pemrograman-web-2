<?php
/**
 * API Reservations — Summary
 * GET /api/reservations/summary.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$db = getDB();

$summary = array(
    'total'      => 0,
    'menunggu'   => 0,
    'disetujui'  => 0,
    'ditolak'    => 0,
    'selesai'    => 0,
    'kadaluarsa' => 0
);

$res = $db->query("SELECT COUNT(*) AS t FROM reservations");
if ($res) $summary['total'] = (int) $res->fetch_assoc()['t'];

$statuses = array('menunggu','disetujui','ditolak','selesai','kadaluarsa');
foreach ($statuses as $s) {
    $stmt = $db->prepare("SELECT COUNT(*) AS t FROM reservations WHERE status = ?");
    $stmt->bind_param('s', $s);
    $stmt->execute();
    $summary[$s] = (int) $stmt->get_result()->fetch_assoc()['t'];
}

// Auto-update kadaluarsa
$db->query("
    UPDATE reservations 
    SET status = 'kadaluarsa' 
    WHERE status IN ('menunggu','disetujui') 
      AND batas_pengambilan IS NOT NULL 
      AND batas_pengambilan < CURDATE()
");

success('Summary reservasi', $summary);