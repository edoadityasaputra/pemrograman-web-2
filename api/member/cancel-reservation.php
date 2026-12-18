<?php
/**
 * API Member — Cancel Reservation
 * POST /api/member/cancel-reservation.php
 * Body: { id }
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/core/Session.php';
require_once __DIR__ . '/../../app/middleware/MemberMiddleware.php';

MemberMiddleware::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

$input = getInput();
$db = getDB();
$memberId = Session::get('member_id');

$id = (int)(isset($input['id']) ? $input['id'] : 0);
if ($id <= 0) error('ID tidak valid', 422);

// Cek reservasi milik anggota ini
$stmt = $db->prepare("
    SELECT id, kode_reservasi, status 
    FROM reservations 
    WHERE id = ? AND member_id = ? 
    LIMIT 1
");
$stmt->bind_param('ii', $id, $memberId);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) notFound('Reservasi tidak ditemukan');
$r = $res->fetch_assoc();

if (!in_array($r['status'], array('menunggu','disetujui'))) {
    error('Reservasi tidak bisa dibatalkan (status: ' . $r['status'] . ')', 400);
}

// Update status
$stmt = $db->prepare("UPDATE reservations SET status = 'ditolak' WHERE id = ?");
$stmt->bind_param('i', $id);
if (!$stmt->execute()) error('Gagal membatalkan: ' . $stmt->error, 500);

// Log
$log = $db->prepare("INSERT INTO activity_logs (user_id, aksi, modul, keterangan) VALUES (?, 'cancel', 'reservations_member', ?)");
$ket = "Anggota batalkan reservasi " . $r['kode_reservasi'];
$log->bind_param('is', $memberId, $ket);
$log->execute();

success('Reservasi berhasil dibatalkan');