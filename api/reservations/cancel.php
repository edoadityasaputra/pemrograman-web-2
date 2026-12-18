<?php
/**
 * API Reservations — Cancel
 * POST /api/reservations/cancel.php
 * Body: { id }
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

$input = getInput();
$db = getDB();

$id = (int)(isset($input['id']) ? $input['id'] : 0);
if ($id <= 0) error('ID tidak valid', 422);

$stmt = $db->prepare("SELECT id, kode_reservasi, status FROM reservations WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) notFound('Reservasi tidak ditemukan');
$r = $res->fetch_assoc();

if (!in_array($r['status'], array('menunggu','disetujui'))) {
    error('Reservasi tidak bisa dibatalkan', 400);
}

$stmt = $db->prepare("UPDATE reservations SET status = 'ditolak' WHERE id = ?");
$stmt->bind_param('i', $id);
if (!$stmt->execute()) error('Gagal membatalkan: ' . $stmt->error, 500);

$userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
$log = $db->prepare("INSERT INTO activity_logs (user_id, aksi, modul, keterangan) VALUES (?, 'cancel', 'reservations', ?)");
$ket = "Batalkan reservasi " . $r['kode_reservasi'];
$log->bind_param('is', $userId, $ket);
$log->execute();

success('Reservasi dibatalkan');