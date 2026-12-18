<?php
/**
 * API Settings — System Update
 * POST /api/settings/system-update.php
 * Body: { kategori, settings: { key: value, ... } }
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

if (isset($_SESSION['role']) && $_SESSION['role'] !== 'admin') {
    forbidden('Hanya admin yang dapat mengubah pengaturan');
}

$input = getInput();
$db = getDB();

$kategori = isset($input['kategori']) ? $input['kategori'] : '';
$settings = isset($input['settings']) && is_array($input['settings']) ? $input['settings'] : array();

$allowed_kategori = array('umum','peminjaman','notifikasi','tampilan','keamanan');
if (!in_array($kategori, $allowed_kategori)) {
    error('Kategori tidak valid', 422);
}

if (empty($settings)) {
    error('Tidak ada pengaturan yang diubah', 422);
}

$db->begin_transaction();

try {
    $updated = 0;

    foreach ($settings as $key => $value) {
        $key = trim($key);
        if ($key === '') continue;

        // Cek apakah sudah ada
        $stmt = $db->prepare("SELECT id FROM system_settings WHERE kategori = ? AND `key` = ? LIMIT 1");
        $stmt->bind_param('ss', $kategori, $key);
        $stmt->execute();
        $res = $stmt->get_result();

        $val_str = is_bool($value) ? ($value ? '1' : '0') : (string) $value;

        if ($res->num_rows > 0) {
            $row = $res->fetch_assoc();
            $stmt = $db->prepare("UPDATE system_settings SET `value` = ? WHERE id = ?");
            $stmt->bind_param('si', $val_str, $row['id']);
        } else {
            $stmt = $db->prepare("INSERT INTO system_settings (kategori, `key`, `value`) VALUES (?, ?, ?)");
            $stmt->bind_param('sss', $kategori, $key, $val_str);
        }

        if (!$stmt->execute()) throw new Exception('Gagal update ' . $key);
        $updated++;
    }

    // Log
    $userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
    $log = $db->prepare("INSERT INTO activity_logs (user_id, aksi, modul, keterangan) VALUES (?, 'update', 'settings', ?)");
    $ket = "Update pengaturan $kategori ($updated item)";
    $log->bind_param('is', $userId, $ket);
    $log->execute();

    $db->commit();
    success('Pengaturan berhasil disimpan');

} catch (Exception $e) {
    $db->rollback();
    error('Gagal menyimpan: ' . $e->getMessage(), 500);
}