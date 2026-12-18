<?php
/**
 * Koneksi Database
 * E-Library MIKHB — Kompatibel PHP 7.4+
 */

// Polyfill untuk PHP 7.4
if (!function_exists('str_starts_with')) {
    function str_starts_with($haystack, $needle) {
        return substr($haystack, 0, strlen($needle)) === $needle;
    }
}

/**
 * Load file .env sederhana
 */
function loadEnv($path) {
    if (!file_exists($path)) return;

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) return;

    foreach ($lines as $line) {
        $line = trim($line);

        // Skip baris kosong & komentar
        if ($line === '' || substr($line, 0, 1) === '#') continue;

        // Skip baris tanpa '='
        if (strpos($line, '=') === false) continue;

        // Pisah key=value
        $parts = explode('=', $line, 2);
        $key   = trim($parts[0]);
        $value = trim($parts[1], " \"'");

        $_ENV[$key] = $value;
        putenv("$key=$value");
    }
}

// Load .env dari root project
// Sesuaikan path kalau struktur folder kamu berbeda
loadEnv(__DIR__ . '/../.env');

// Konfigurasi DB (fallback jika .env tidak ada)
define('DB_HOST',    isset($_ENV['DB_HOST'])    ? $_ENV['DB_HOST']    : 'localhost');
define('DB_NAME',    isset($_ENV['DB_NAME'])    ? $_ENV['DB_NAME']    : 'datm7517_perpus_mikhb'); // ✅ diperbaiki
define('DB_USER',    isset($_ENV['DB_USER'])    ? $_ENV['DB_USER']    : 'root');
define('DB_PASS',    isset($_ENV['DB_PASS'])    ? $_ENV['DB_PASS']    : '');  // ✅ diperbaiki (kosong)
define('DB_CHARSET', isset($_ENV['DB_CHARSET']) ? $_ENV['DB_CHARSET'] : 'utf8mb4');

/**
 * Ambil koneksi database (singleton)
 * @return mysqli
 */
function getDB() {
    static $conn = null;
    if ($conn !== null) return $conn;

    mysqli_report(MYSQLI_REPORT_OFF);

    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    if ($conn->connect_error) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array(
            'success' => false,
            'message' => 'Koneksi database gagal: ' . $conn->connect_error
        ));
        exit;
    }

    $conn->set_charset(DB_CHARSET);
    return $conn;
}

/**
 * Cek koneksi (untuk debugging)
 */
function testConnection() {
    $db = getDB();
    return $db->ping() ? 'OK' : 'GAGAL';
}