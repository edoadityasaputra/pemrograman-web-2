<?php
/**
 * API Returns — Summary
 * GET /api/returns/summary.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$db = getDB();

$summary = array(
    'hari_ini'      => 0,
    'total'         => 0,
    'terlambat'     => 0,
    'total_denda'   => 0,
    'rusak'         => 0,
    'hilang'        => 0
);

$res = $db->query("SELECT COUNT(*) AS t FROM returns WHERE DATE(tanggal_kembali) = CURDATE()");
if ($res) $summary['hari_ini'] = (int) $res->fetch_assoc()['t'];

$res = $db->query("SELECT COUNT(*) AS t FROM returns");
if ($res) $summary['total'] = (int) $res->fetch_assoc()['t'];

$res = $db->query("SELECT COUNT(*) AS t FROM returns WHERE keterlambatan_hari > 0");
if ($res) $summary['terlambat'] = (int) $res->fetch_assoc()['t'];

$res = $db->query("SELECT COALESCE(SUM(denda), 0) AS t FROM returns");
if ($res) $summary['total_denda'] = (float) $res->fetch_assoc()['t'];

$res = $db->query("SELECT COUNT(*) AS t FROM returns WHERE kondisi_buku = 'rusak'");
if ($res) $summary['rusak'] = (int) $res->fetch_assoc()['t'];

$res = $db->query("SELECT COUNT(*) AS t FROM returns WHERE kondisi_buku = 'hilang'");
if ($res) $summary['hilang'] = (int) $res->fetch_assoc()['t'];

success('Summary pengembalian', $summary);