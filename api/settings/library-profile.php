<?php
/**
 * API Settings — Library Profile
 * GET  → ambil profil
 * POST → update profil
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/response.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$db = getDB();

// ===== GET =====
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $res = $db->query("SELECT * FROM library_profile LIMIT 1");
    if (!$res || $res->num_rows === 0) {
        // Belum ada → return default kosong
        success('Profil belum diisi', array(
            'id' => null, 'nama' => '', 'kepala' => '', 'alamat' => '',
            'telepon' => '', 'email' => '', 'website' => '', 'deskripsi' => '',
            'visi' => '', 'misi' => '', 'logo_url' => ''
        ));
    }
    success('Profil perpustakaan', $res->fetch_assoc());
}

// ===== POST =====
if ($_SERVER['REQUEST_METHOD'] !== 'POST') error('Metode tidak diizinkan', 405);

$input = getInput();

$id        = (int)(isset($input['id']) ? $input['id'] : 0);
$nama      = trim(isset($input['nama']) ? $input['nama'] : '');
$kepala    = trim(isset($input['kepala']) ? $input['kepala'] : '');
$alamat    = trim(isset($input['alamat']) ? $input['alamat'] : '');
$telepon   = trim(isset($input['telepon']) ? $input['telepon'] : '');
$email     = trim(isset($input['email']) ? $input['email'] : '');
$website   = trim(isset($input['website']) ? $input['website'] : '');
$deskripsi = trim(isset($input['deskripsi']) ? $input['deskripsi'] : '');
$visi      = trim(isset($input['visi']) ? $input['visi'] : '');
$misi      = trim(isset($input['misi']) ? $input['misi'] : '');
$logo_url  = trim(isset($input['logo_url']) ? $input['logo_url'] : '');

$errors = array();
if ($nama === '') $errors['nama'] = 'Nama perpustakaan wajib diisi';
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Format email tidak valid';
}
if ($website !== '' && !filter_var($website, FILTER_VALIDATE_URL)) {
    $errors['website'] = 'Format website tidak valid (contoh: https://...)';
}

if (!empty($errors)) validationError($errors);

if ($id > 0) {
    // Update
    $stmt = $db->prepare("
        UPDATE library_profile SET
            nama = ?, kepala = ?, alamat = ?, telepon = ?, email = ?,
            website = ?, deskripsi = ?, visi = ?, misi = ?, logo_url = ?
        WHERE id = ?
    ");
    $stmt->bind_param(
        'ssssssssssi',
        $nama, $kepala, $alamat, $telepon, $email,
        $website, $deskripsi, $visi, $misi, $logo_url, $id
    );
    if (!$stmt->execute()) error('Gagal update: ' . $stmt->error, 500);
} else {
    // Cek apakah sudah ada record
    $res = $db->query("SELECT id FROM library_profile LIMIT 1");
    if ($res && $res->num_rows > 0) {
        $existing = $res->fetch_assoc();
        $id = $existing['id'];
        $stmt = $db->prepare("
            UPDATE library_profile SET
                nama = ?, kepala = ?, alamat = ?, telepon = ?, email = ?,
                website = ?, deskripsi = ?, visi = ?, misi = ?, logo_url = ?
            WHERE id = ?
        ");
        $stmt->bind_param(
            'ssssssssssi',
            $nama, $kepala, $alamat, $telepon, $email,
            $website, $deskripsi, $visi, $misi, $logo_url, $id
        );
    } else {
        $stmt = $db->prepare("
            INSERT INTO library_profile
            (nama, kepala, alamat, telepon, email, website, deskripsi, visi, misi, logo_url)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param(
            'ssssssssss',
            $nama, $kepala, $alamat, $telepon, $email,
            $website, $deskripsi, $visi, $misi, $logo_url
        );
    }
    if (!$stmt->execute()) error('Gagal menyimpan: ' . $stmt->error, 500);
}

// Log
$userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
$log = $db->prepare("INSERT INTO activity_logs (user_id, aksi, modul, keterangan) VALUES (?, 'update', 'library_profile', 'Update profil perpustakaan')");
$log->bind_param('i', $userId);
$log->execute();

success('Profil perpustakaan berhasil disimpan');