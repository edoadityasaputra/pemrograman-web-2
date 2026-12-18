<?php
/**
 * API Permissions — List
 * GET /api/permissions/list.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$db = getDB();

// Daftar modul
$modules = array(
    'dashboard'              => 'Dashboard',
    'data_buku'              => 'Data Buku',
    'data_kategori'          => 'Data Kategori',
    'data_penulis'           => 'Data Penulis',
    'data_penerbit'          => 'Data Penerbit',
    'data_anggota'           => 'Data Anggota',
    'peminjaman'             => 'Peminjaman',
    'pengembalian'           => 'Pengembalian',
    'reservasi'              => 'Reservasi',
    'file_ebook'             => 'File E-Book',
    'akses_ebook'            => 'Akses E-Book',
    'laporan_buku'           => 'Laporan Buku',
    'laporan_anggota'        => 'Laporan Anggota',
    'laporan_peminjaman'     => 'Laporan Peminjaman',
    'laporan_pengembalian'   => 'Laporan Pengembalian',
    'data_user'              => 'Data User',
    'hak_akses'              => 'Hak Akses',
    'profil_perpustakaan'    => 'Profil Perpustakaan',
    'pengaturan_sistem'      => 'Pengaturan Sistem'
);

$roles = array('admin', 'petugas', 'pimpinan');

// Ambil data dari database
$res = $db->query("SELECT role, modul, can_view, can_create, can_edit, can_delete, can_export FROM permissions");
$data = array();

// Inisialisasi default 0
foreach ($roles as $r) {
    $data[$r] = array();
    foreach ($modules as $k => $v) {
        $data[$r][$k] = array(
            'can_view'   => 0,
            'can_create' => 0,
            'can_edit'   => 0,
            'can_delete' => 0,
            'can_export' => 0
        );
    }
}

// Isi dari DB
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $role = $row['role'];
        $mod  = $row['modul'];
        if (!isset($data[$role][$mod])) continue;
        $data[$role][$mod] = array(
            'can_view'   => (int) $row['can_view'],
            'can_create' => (int) $row['can_create'],
            'can_edit'   => (int) $row['can_edit'],
            'can_delete' => (int) $row['can_delete'],
            'can_export' => (int) $row['can_export']
        );
    }
}

success('Daftar permission', array(
    'modules' => $modules,
    'roles'   => $roles,
    'data'    => $data
));