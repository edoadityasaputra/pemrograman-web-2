<?php
require_once __DIR__ . '/../app/config/database.php';

echo "<h2>Test Koneksi Database</h2>";
echo "<p><b>DB_HOST:</b> " . DB_HOST . "</p>";
echo "<p><b>DB_NAME:</b> " . DB_NAME . "</p>";
echo "<p><b>DB_USER:</b> " . DB_USER . "</p>";
echo "<hr>";

// Test connection
try {
    $db = getDB();
    echo "<p style='color:green;font-size:20px'>✅ Koneksi BERHASIL ke database <b>" . DB_NAME . "</b></p>";
    
    // Cek isi tabel users
    $result = $db->query("SHOW TABLES");
    if ($result) {
        echo "<p><b>Daftar tabel:</b></p><ul>";
        while ($row = $result->fetch_row()) {
            echo "<li>" . htmlspecialchars($row[0]) . "</li>";
        }
        echo "</ul>";
    } else {
        echo "<p style='color:orange'>⚠️ Koneksi OK, tapi tidak bisa baca tabel. Mungkin database kosong.</p>";
    }
    
    // Cek isi tabel users (kalau ada)
    $cek = $db->query("SELECT COUNT(*) as jml FROM users");
    if ($cek) {
        $data = $cek->fetch_assoc();
        echo "<p><b>Jumlah user di tabel `users`:</b> " . $data['jml'] . "</p>";
    } else {
        echo "<p style='color:orange'>⚠️ Tabel `users` tidak ditemukan: " . $db->error . "</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color:red'>❌ GAGAL: " . htmlspecialchars($e->getMessage()) . "</p>";
}