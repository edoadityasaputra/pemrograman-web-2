<?php
/**
 * API Member — Logout
 * POST /api/auth/member-logout.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/core/Session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

Session::start();

if (Session::has('member_id')) {
    $db = getDB();
    $memberId = Session::get('member_id');
    $log = $db->prepare("
        INSERT INTO activity_logs (user_id, aksi, modul, keterangan)
        VALUES (?, 'logout', 'member_auth', 'Anggota logout')
    ");
    $log->bind_param('i', $memberId);
    $log->execute();
}

// Hapus session member saja (jangan destroy semua, karena mungkin admin juga login)
Session::remove('member_id');
Session::remove('member_email');
Session::remove('member_nama');
Session::remove('member_nomor');
Session::remove('member_foto');
Session::remove('member_login_at');
Session::remove('member_last_activity');

success('Logout berhasil');