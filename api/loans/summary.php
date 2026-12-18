<?php
/**
 * API Loans — Summary
 * GET /api/loans/summary.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$db = getDB();

$summary = array(
    'total'           => 0,
    'menunggu'        => 0,
    'dipinjam'        => 0,
    'selesai'         => 0,
    'terlambat'       => 0,
    'jatuh_tempo_hari_ini' => 0
);

$res = $db->query("SELECT COUNT(*) AS t FROM loans");
if ($res) $summary['total'] = (int) $res->fetch_assoc()['t'];

$res = $db->query("SELECT COUNT(*) AS t FROM loans WHERE status = 'menunggu'");
if ($res) $summary['menunggu'] = (int) $res->fetch_assoc()['t'];

$res = $db->query("SELECT COUNT(*) AS t FROM loans WHERE status = 'dipinjam'");
if ($res) $summary['dipinjam'] = (int) $res->fetch_assoc()['t'];

$res = $db->query("SELECT COUNT(*) AS t FROM loans WHERE status = 'selesai'");
if ($res) $summary['selesai'] = (int) $res->fetch_assoc()['t'];

$res = $db->query("SELECT COUNT(*) AS t FROM loans WHERE status = 'terlambat'");
if ($res) $summary['terlambat'] = (int) $res->fetch_assoc()['t'];

$res = $db->query("SELECT COUNT(*) AS t FROM loans WHERE status = 'dipinjam' AND tanggal_jatuh_tempo = CURDATE()");
if ($res) $summary['jatuh_tempo_hari_ini'] = (int) $res->fetch_assoc()['t'];

success('Summary peminjaman', $summary);