<?php
/**
 * API Permissions — Reset ke Default
 * POST /api/permissions/reset.php
 * Body: { role }  — atau kosong untuk reset semua
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

if (isset($_SESSION['role']) && $_SESSION['role'] !== 'admin') {
    forbidden('Hanya admin yang dapat reset hak akses');
}

$input = getInput();
$db = getDB();

$role = isset($input['role']) ? trim($input['role']) : '';

// Default permissions
$defaults = array(
    'admin' => array(
        'dashboard' => array(1,0,0,0,0),
        'data_buku' => array(1,1,1,1,1),
        'data_kategori' => array(1,1,1,1,0),
        'data_penulis' => array(1,1,1,1,0),
        'data_penerbit' => array(1,1,1,1,0),
        'data_anggota' => array(1,1,1,1,1),
        'peminjaman' => array(1,1,1,1,0),
        'pengembalian' => array(1,1,1,0,0),
        'reservasi' => array(1,1,1,1,0),
        'file_ebook' => array(1,1,1,1,0),
        'akses_ebook' => array(1,1,1,1,0),
        'laporan_buku' => array(1,0,0,0,1),
        'laporan_anggota' => array(1,0,0,0,1),
        'laporan_peminjaman' => array(1,0,0,0,1),
        'laporan_pengembalian' => array(1,0,0,0,1),
        'data_user' => array(1,1,1,1,0),
        'hak_akses' => array(1,1,1,1,0),
        'profil_perpustakaan' => array(1,1,1,0,0),
        'pengaturan_sistem' => array(1,1,1,0,0)
    ),
    'petugas' => array(
        'dashboard' => array(1,0,0,0,0),
        'data_buku' => array(1,1,1,0,0),
        'data_kategori' => array(1,1,1,0,0),
        'data_penulis' => array(1,1,1,0,0),
        'data_penerbit' => array(1,1,1,0,0),
        'data_anggota' => array(1,1,1,0,0),
        'peminjaman' => array(1,1,0,0,0),
        'pengembalian' => array(1,1,0,0,0),
        'reservasi' => array(1,1,1,0,0),
        'file_ebook' => array(1,1,1,0,0),
        'akses_ebook' => array(1,1,1,0,0),
        'laporan_buku' => array(1,0,0,0,0),
        'laporan_anggota' => array(1,0,0,0,0),
        'laporan_peminjaman' => array(1,0,0,0,0),
        'laporan_pengembalian' => array(1,0,0,0,0),
        'data_user' => array(0,0,0,0,0),
        'hak_akses' => array(0,0,0,0,0),
        'profil_perpustakaan' => array(0,0,0,0,0),
        'pengaturan_sistem' => array(0,0,0,0,0)
    ),
    'pimpinan' => array(
        'dashboard' => array(1,0,0,0,0),
        'data_buku' => array(1,0,0,0,1),
        'data_kategori' => array(1,0,0,0,0),
        'data_penulis' => array(1,0,0,0,0),
        'data_penerbit' => array(1,0,0,0,0),
        'data_anggota' => array(1,0,0,0,1),
        'peminjaman' => array(1,0,0,0,0),
        'pengembalian' => array(1,0,0,0,0),
        'reservasi' => array(1,0,0,0,0),
        'file_ebook' => array(1,0,0,0,0),
        'akses_ebook' => array(1,0,0,0,0),
        'laporan_buku' => array(1,0,0,0,1),
        'laporan_anggota' => array(1,0,0,0,1),
        'laporan_peminjaman' => array(1,0,0,0,1),
        'laporan_pengembalian' => array(1,0,0,0,1),
        'data_user' => array(1,0,0,0,0),
        'hak_akses' => array(1,0,0,0,0),
        'profil_perpustakaan' => array(1,0,0,0,0),
        'pengaturan_sistem' => array(1,0,0,0,0)
    )
);

$roles_to_reset = $role !== '' ? array($role) : array_keys($defaults);

$db->begin_transaction();

try {
    $count = 0;
    foreach ($roles_to_reset as $r) {
        if (!isset($defaults[$r])) continue;

        foreach ($defaults[$r] as $mod => $perms) {
            $can_view   = $perms[0];
            $can_create = $perms[1];
            $can_edit   = $perms[2];
            $can_delete = $perms[3];
            $can_export = $perms[4];

            $stmt = $db->prepare("
                INSERT INTO permissions (role, modul, can_view, can_create, can_edit, can_delete, can_export)
                VALUES (?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    can_view = VALUES(can_view),
                    can_create = VALUES(can_create),
                    can_edit = VALUES(can_edit),
                    can_delete = VALUES(can_delete),
                    can_export = VALUES(can_export)
            ");
            $stmt->bind_param('ssiiiii', $r, $mod, $can_view, $can_create, $can_edit, $can_delete, $can_export);
            if (!$stmt->execute()) throw new Exception('Gagal reset ' . $r . '/' . $mod);
            $count++;
        }
    }

    $userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
    $log = $db->prepare("INSERT INTO activity_logs (user_id, aksi, modul, keterangan) VALUES (?, 'reset', 'permissions', ?)");
    $ket = "Reset hak akses ($count item)";
    $log->bind_param('is', $userId, $ket);
    $log->execute();

    $db->commit();
    success("Reset berhasil ($count permission)");
} catch (Exception $e) {
    $db->rollback();
    error('Gagal reset: ' . $e->getMessage(), 500);
}