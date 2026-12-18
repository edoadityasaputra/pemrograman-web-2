<?php
// ============================================
// Load .env sederhana (tanpa library)
// ============================================
$envFile = __DIR__ . '/../../.env'; // naik 2 level dari app/config ke root

if (!file_exists($envFile)) {
    die('❌ File .env tidak ditemukan di: ' . $envFile);
}

$lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
foreach ($lines as $line) {
    $line = trim($line);
    // Skip komentar
    if ($line === '' || str_starts_with($line, '#')) continue;
    // Skip kalau tidak ada '='
    if (!str_contains($line, '=')) continue;

    [$key, $value] = explode('=', $line, 2);
    $key   = trim($key);
    $value = trim($value);

    // Hapus tanda kutip kalau ada
    $value = trim($value, '"\'');

    $_ENV[$key] = $value;
    putenv("$key=$value");
}

// ============================================
// Helper ambil env
// ============================================
function env($key, $default = null) {
    return $_ENV[$key] ?? getenv($key) ?: $default;
}

// ============================================
// Konfigurasi Database dari .env
// ============================================
define('DB_HOST', env('DB_HOST', '127.0.0.1'));
define('DB_USER', env('DB_USER', 'root'));
define('DB_PASS', env('DB_PASS', ''));
define('DB_NAME', env('DB_NAME', 'perpus_mikhb'));
define('DB_PORT', (int) env('DB_PORT', 3306));

// ============================================
// Koneksi MySQLi
// ============================================
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);

if (!$conn) {
    die('❌ Koneksi gagal: ' . mysqli_connect_error());
}

mysqli_set_charset($conn, env('DB_CHARSET', 'utf8mb4'));