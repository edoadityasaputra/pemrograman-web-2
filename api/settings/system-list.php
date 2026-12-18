<?php
/**
 * API Settings — System List
 * GET /api/settings/system-list.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$db = getDB();

$res = $db->query("SELECT id, kategori, `key`, `value` FROM system_settings ORDER BY kategori, `key`");
if (!$res) error('Gagal ambil data', 500);

$data = array(
    'umum'        => array(),
    'peminjaman'  => array(),
    'notifikasi'  => array(),
    'tampilan'    => array(),
    'keamanan'    => array()
);

while ($row = $res->fetch_assoc()) {
    $kat = $row['kategori'];
    if (!isset($data[$kat])) $data[$kat] = array();
    $data[$kat][$row['key']] = array(
        'id'    => $row['id'],
        'value' => $row['value']
    );
}

success('Pengaturan sistem', $data);