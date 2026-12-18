<?php
/**
 * API Logout
 * POST /api/auth/logout.php
 */

require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/core/Session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error('Metode tidak diizinkan', 405);
}

Session::start();

// Catat log sebelum destroy
if (Session::isLoggedIn()) {
    $db = getDB();
    $userId = Session::get('user_id');

    $log = $db->prepare("
        INSERT INTO activity_logs (user_id, aksi, modul, keterangan)
        VALUES (?, 'logout', 'auth', 'User logout')
    ");
    $log->bind_param('i', $userId);
    $log->execute();
}

// Hancurkan session
Session::destroy();

success('Logout berhasil');