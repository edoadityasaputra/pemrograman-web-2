<?php
/**
 * Logout Page
 * E-Library MIKHB
 */
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/core/Session.php';

Session::start();

// Catat log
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

// Redirect ke login
header('Location: login.php');
exit;