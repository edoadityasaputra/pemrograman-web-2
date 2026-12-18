<?php
require_once __DIR__ . '/../app/config/database.php';

$db = getDB();
$res = $db->query("
    SELECT id, nomor_anggota, nama, email, tanggal_lahir 
    FROM members 
    WHERE (password IS NULL OR password = '') 
      AND email IS NOT NULL 
      AND email != ''
");

$count = 0;
$skip = 0;
while ($row = $res->fetch_assoc()) {
    if (empty($row['tanggal_lahir'])) {
        echo "SKIP: {$row['nama']} (tanggal lahir kosong)<br>";
        $skip++;
        continue;
    }
    
    // Format password: DDMMYYYY
    $tgl = strtotime($row['tanggal_lahir']);
    $password_plain = date('dmY', $tgl);
    $hash = password_hash($password_plain, PASSWORD_BCRYPT);
    
    $stmt = $db->prepare("UPDATE members SET password = ? WHERE id = ?");
    $stmt->bind_param('si', $hash, $row['id']);
    $stmt->execute();
    
    echo "OK: {$row['nama']} ({$row['email']}) — password: {$password_plain}<br>";
    $count++;
}

echo "<hr>";
echo "<strong>Selesai: $count anggota di-set password, $skip di-skip.</strong>";
echo "<br>Password format: DDMMYYYY dari tanggal lahir.";
echo "<br><br><strong style='color:red'>HAPUS FILE INI SETELAH SELESAI!</strong>";