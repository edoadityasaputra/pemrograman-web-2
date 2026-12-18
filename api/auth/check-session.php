<?php
/**
 * API Check Session
 * GET /api/auth/check-session.php
 * Dipakai topbar / halaman untuk cek status login
 */

require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/core/Session.php';

Session::start();

if (!Session::isLoggedIn()) {
    unauthorized('Belum login');
}

$user = Session::user();

// Ambil data tambahan dari DB (opsional, biar fresh)
$db = getDB();
$stmt = $db->prepare("
    SELECT id, nama, username, email, role, foto_url, last_login
    FROM users WHERE id = ? AND deleted_at IS NULL LIMIT 1
");
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    // User sudah dihapus/nonaktif
    Session::destroy();
    unauthorized('Akun tidak ditemukan. Silakan login kembali.');
}

$data = $result->fetch_assoc();

success('Sudah login', array(
    'user'           => $data,
    'session_expires'=> isset($_ENV['SESSION_LIFETIME'])
        ? (int)$_ENV['SESSION_LIFETIME'] . ' menit'
        : '30 menit'
));