<?php
/**
 * Cetak Kartu Anggota - E-Library MIKHB
 * Lokasi: public/print/cetak_kartu.php
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/core/Session.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    http_response_code(400);
    exit('ID anggota tidak valid');
}

$db = getDB();

$stmt = $db->prepare("
    SELECT id, nomor_anggota, nama, email, telepon, alamat,
           tanggal_lahir, tanggal_daftar, status, foto_url
    FROM members
    WHERE id = ? AND deleted_at IS NULL
    LIMIT 1
");
$stmt->bind_param('i', $id);
$stmt->execute();
$m = $stmt->get_result()->fetch_assoc();

if (!$m) {
    http_response_code(404);
    exit('Anggota tidak ditemukan');
}

/* ---- Data kartu ---- */
$nama       = $m['nama'] ?: '-';
$nomor      = $m['nomor_anggota'] ?: '-';
$email      = $m['email'] ?: '-';
$telepon    = $m['telepon'] ?: '-';
$alamat     = $m['alamat'] ?: '-';
$tglDaftar  = $m['tanggal_daftar'] ? date('d M Y', strtotime($m['tanggal_daftar'])) : '-';

$tglLahirRaw = $m['tanggal_lahir'];
$tglLahirFmt = $tglLahirRaw ? date('d M Y', strtotime($tglLahirRaw)) : '-';

/* Username = email. Password = ddmmyyyy */
$username = $email;
$password = $tglLahirRaw ? date('dmY', strtotime($tglLahirRaw)) : '-';

/* Inisial avatar */
$parts   = preg_split('/\s+/', trim($nama));
$initial = strtoupper(substr($parts[0] ?? '?', 0, 1));
if (count($parts) > 1) {
    $initial .= strtoupper(substr(end($parts), 0, 1));
}

/* Foto — kolomnya foto_url */
$fotoUrl = null;
if (!empty($m['foto_url'])) {
    $fotoUrl = (strpos($m['foto_url'], 'http') === 0)
        ? $m['foto_url']
        : '../../' . ltrim($m['foto_url'], '/');
}

$statusLabel = $m['status'] === 'aktif' ? 'AKTIF' : 'NONAKTIF';

$u = Session::user();
$petugas = $u['nama'] ?? $u['name'] ?? $u['username'] ?? 'Admin';

/* Link login — auto-detect dari request */
$scheme   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host     = $_SERVER['HTTP_HOST'] ?? 'perpus_mikhb.test';
$loginUrl = $scheme . '://' . $host . '/member/login.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Kartu Anggota - <?= htmlspecialchars($nama) ?></title>
<style>
  @page { size: A4 portrait; margin: 15mm; }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    font-family: 'Segoe UI', 'Inter', Arial, sans-serif;
    background: #e9edf3; color: #1f2937;
    -webkit-print-color-adjust: exact; print-color-adjust: exact;
  }
  .toolbar {
    position: sticky; top: 0; z-index: 10;
    background: #0f172a; color: #fff;
    padding: 12px 20px;
    display: flex; align-items: center; justify-content: space-between; gap: 12px;
  }
  .toolbar h1 { font-size: 15px; font-weight: 600; }
  .toolbar .actions { display: flex; gap: 8px; }
  .btn {
    border: 0; cursor: pointer; border-radius: 8px;
    padding: 9px 16px; font-size: 13px; font-weight: 600;
    display: inline-flex; align-items: center; gap: 6px; text-decoration: none;
  }
  .btn-print { background: #2563eb; color: #fff; }
  .btn-print:hover { background: #1d4ed8; }
  .btn-back { background: #334155; color: #fff; }
  .btn-back:hover { background: #475569; }

  .page {
    width: 180mm; min-height: 267mm;
    margin: 20px auto; background: #fff;
    padding: 18mm 15mm;
    box-shadow: 0 6px 24px rgba(0,0,0,.15);
  }

  .doc-header {
    text-align: center;
    border-bottom: 3px double #0f172a;
    padding-bottom: 12px; margin-bottom: 18px;
  }
  .doc-header .brand {
    display: flex; align-items: center; justify-content: center;
    gap: 10px; margin-bottom: 4px;
  }
  .doc-header .brand img { width: 40px; height: 40px; object-fit: contain; }
  .doc-header h2 { font-size: 20px; letter-spacing: .5px; }
  .doc-header p  { font-size: 12px; color: #64748b; margin-top: 2px; }

  .card {
    width: 100%; border-radius: 14px; overflow: hidden;
    border: 1px solid #dbe3ee; background: #fff;
    box-shadow: 0 2px 10px rgba(15,23,42,.06);
  }
  .card-head {
    background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 55%, #3b82f6 100%);
    color: #fff; padding: 16px 20px;
    display: flex; align-items: center; justify-content: space-between;
  }
  .card-head .lib { display: flex; align-items: center; gap: 12px; }
  .card-head .lib-badge {
    width: 46px; height: 46px; border-radius: 10px;
    background: rgba(255,255,255,.18);
    display: grid; place-items: center;
    font-weight: 800; font-size: 18px; letter-spacing: .5px;
  }
  .card-head .lib-text h3 { font-size: 16px; font-weight: 700; }
  .card-head .lib-text p  { font-size: 11px; opacity: .85; margin-top: 2px; }
  .card-head .status-pill {
    font-size: 10px; font-weight: 700; letter-spacing: 1px;
    padding: 6px 12px; border-radius: 999px;
    background: rgba(255,255,255,.2);
    border: 1px solid rgba(255,255,255,.35);
  }

  .card-body {
    display: grid; grid-template-columns: 110px 1fr;
    gap: 18px; padding: 20px;
  }
  .avatar {
    width: 100px; height: 100px; border-radius: 12px;
    background: #e0e7ff; color: #1e3a8a;
    display: grid; place-items: center;
    font-size: 34px; font-weight: 800;
    overflow: hidden; border: 2px solid #c7d2fe;
  }
  .avatar img { width: 100%; height: 100%; object-fit: cover; }

  .member-name {
    font-size: 20px; font-weight: 800; color: #0f172a;
    line-height: 1.2; margin-bottom: 2px;
  }
  .member-no {
    font-family: 'Courier New', monospace;
    font-size: 13px; color: #2563eb; font-weight: 700;
    letter-spacing: .5px; margin-bottom: 12px;
  }

  .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px 18px; }
  .info-item { font-size: 12px; }
  .info-item .label {
    color: #64748b; font-size: 10px; text-transform: uppercase;
    letter-spacing: .5px; margin-bottom: 2px;
  }
  .info-item .value { font-weight: 600; color: #1e293b; word-break: break-word; }
  .info-item.full { grid-column: 1 / -1; }

  .cred-box {
    margin: 0 20px 20px;
    border: 1.5px dashed #f59e0b;
    background: #fffbeb; border-radius: 10px;
    padding: 14px 16px;
  }
  .cred-box .cred-title {
    display: flex; align-items: center; gap: 6px;
    font-size: 11px; font-weight: 800; color: #b45309;
    text-transform: uppercase; letter-spacing: 1px;
    margin-bottom: 10px;
  }
  .cred-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px 20px; }
  .cred-item .cred-label,
  .cred-login-url .cred-label {
    font-size: 10px; color: #92400e; text-transform: uppercase;
    letter-spacing: .5px; margin-bottom: 3px;
  }
  .cred-item .cred-value,
  .cred-login-url .cred-value {
    font-family: 'Courier New', monospace;
    font-size: 13px; font-weight: 700; color: #0f172a;
    background: #fff; border: 1px solid #fde68a;
    border-radius: 6px; padding: 5px 9px; word-break: break-all;
  }
  .cred-login-url {
    margin-top: 10px;
    padding-top: 10px;
    border-top: 1px dashed #fde68a;
  }
  .cred-login-url .cred-value {
    color: #1d4ed8;
    border-color: #bfdbfe;
    font-size: 12px;
    display: block;
  }
  .cred-hint {
    font-size: 10.5px; color: #92400e; margin-top: 10px; font-style: italic;
  }
  .cred-hint code { background: #fde68a; padding: 1px 5px; border-radius: 3px; }

  .card-foot {
    border-top: 1px solid #e2e8f0; padding: 10px 20px;
    display: flex; justify-content: space-between; align-items: center;
    font-size: 10.5px; color: #64748b; background: #f8fafc;
  }

  .sign-area { margin-top: 28px; display: flex; justify-content: flex-end; }
  .sign-box { text-align: center; font-size: 11px; color: #475569; }
  .sign-box .line {
    margin-top: 48px; border-top: 1px solid #94a3b8;
    padding-top: 4px; font-weight: 600; color: #0f172a;
  }

  @media print {
    body { background: #fff; }
    .toolbar { display: none !important; }
    .page { margin: 0; box-shadow: none; padding: 0; width: auto; min-height: auto; }
    .card { box-shadow: none; }
    .no-print { display: none !important; }
  }
</style>
</head>
<body>

<div class="toolbar no-print">
  <h1>🖨️ Preview Kartu Anggota — <?= htmlspecialchars($nama) ?></h1>
  <div class="actions">
    <a class="btn btn-back" href="../pages/data-master/anggota.php">← Kembali</a>
    <button class="btn btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
  </div>
</div>

<div class="page">

  <div class="doc-header">
    <div class="brand">
      <img src="../assets/img/mikhb.png" alt="Logo" onerror="this.style.display='none'">
      <div>
        <h2>E-LIBRARY MIKHB</h2>
        <p>Kartu Tanda Anggota Perpustakaan</p>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-head">
      <div class="lib">
        <div class="lib-badge">M</div>
        <div class="lib-text">
          <h3>Perpustakaan MIKHB</h3>
          <p>Kartu Anggota Resmi</p>
        </div>
      </div>
      <div class="status-pill"><?= $statusLabel ?></div>
    </div>

    <div class="card-body">
      <div class="avatar">
        <?php if ($fotoUrl): ?>
          <img src="<?= htmlspecialchars($fotoUrl) ?>" alt="Foto">
        <?php else: ?>
          <?= htmlspecialchars($initial) ?>
        <?php endif; ?>
      </div>

      <div>
        <div class="member-name"><?= htmlspecialchars($nama) ?></div>
        <div class="member-no"><?= htmlspecialchars($nomor) ?></div>

        <div class="info-grid">
          <div class="info-item">
            <div class="label">Tanggal Lahir</div>
            <div class="value"><?= htmlspecialchars($tglLahirFmt) ?></div>
          </div>
          <div class="info-item">
            <div class="label">Tanggal Daftar</div>
            <div class="value"><?= htmlspecialchars($tglDaftar) ?></div>
          </div>
          <div class="info-item">
            <div class="label">Telepon</div>
            <div class="value"><?= htmlspecialchars($telepon) ?></div>
          </div>
          <div class="info-item">
            <div class="label">Email</div>
            <div class="value"><?= htmlspecialchars($email) ?></div>
          </div>
          <div class="info-item full">
            <div class="label">Alamat</div>
            <div class="value"><?= htmlspecialchars($alamat) ?></div>
          </div>
        </div>
      </div>
    </div>

    <div class="cred-box">
      <div class="cred-title">🔐 Informasi Login Anggota</div>
      <div class="cred-grid">
        <div class="cred-item">
          <div class="cred-label">Username</div>
          <div class="cred-value"><?= htmlspecialchars($username) ?></div>
        </div>
        <div class="cred-item">
          <div class="cred-label">Password</div>
          <div class="cred-value"><?= htmlspecialchars($password) ?></div>
        </div>
      </div>

      <div class="cred-login-url">
        <div class="cred-label">Link Login</div>
        <div class="cred-value"><?= htmlspecialchars($loginUrl) ?></div>
      </div>

      <div class="cred-hint">
        * Password menggunakan format tanggal lahir <strong>hhbbtttt</strong>
        (contoh: 17 Agustus 2005 → <code>17082005</code>).
        Segera ganti password setelah login pertama.
      </div>
    </div>

    <div class="card-foot">
      <span>Diterbitkan: <?= date('d M Y') ?></span>
      <span>Berlaku selama menjadi anggota aktif</span>
    </div>
  </div>

  <div class="sign-area">
    <div class="sign-box">
      <div>Petugas Perpustakaan</div>
      <div class="line"><?= htmlspecialchars($petugas) ?></div>
    </div>
  </div>

</div>

<script>
  if (new URLSearchParams(location.search).get('auto') === '1') {
    window.addEventListener('load', function () { window.print(); });
  }
</script>
</body>
</html>