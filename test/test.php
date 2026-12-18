<?php
// Panggil file konfigurasi
require_once __DIR__ . '/config.php';

echo "<h2>🔍 Test Koneksi Database</h2>";

// 1. Cek koneksi
if ($conn) {
    echo "<p>✅ <b>Koneksi berhasil</b> ke database: <code>" . DB_NAME . "</code></p>";
} else {
    echo "<p>❌ Koneksi gagal</p>";
    exit;
}

// 2. Cek versi MySQL/MariaDB
$result = mysqli_query($conn, "SELECT VERSION() AS versi");
$row = mysqli_fetch_assoc($result);
echo "<p>📦 Versi Server: <b>" . $row['versi'] . "</b></p>";

// 3. Tampilkan daftar tabel di database
echo "<h3>📋 Daftar Tabel di Database</h3>";
$tables = mysqli_query($conn, "SHOW TABLES");

if (mysqli_num_rows($tables) > 0) {
    echo "<ul>";
    while ($t = mysqli_fetch_array($tables)) {
        echo "<li>" . $t[0] . "</li>";
    }
    echo "</ul>";
} else {
    echo "<p><i>Belum ada tabel di database ini.</i></p>";
}

// Tutup koneksi
mysqli_close($conn);
?>