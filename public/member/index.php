<?php
/**
 * Dashboard Anggota
 * E-Library MIKHB — Member Area
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/core/Session.php';
require_once __DIR__ . '/../../app/middleware/MemberMiddleware.php';

MemberMiddleware::requireLogin();

$member = array(
    'id'            => Session::get('member_id'),
    'nomor_anggota' => Session::get('member_nomor'),
    'nama'          => Session::get('member_nama'),
    'email'         => Session::get('member_email'),
    'foto_url'      => Session::get('member_foto')
);

$db = getDB();

// Statistik anggota
$stats = array(
    'sedang_pinjam'    => 0,
    'total_pinjam'     => 0,
    'reservasi_aktif'  => 0,
    'terlambat'        => 0
);

$stmt = $db->prepare("SELECT COUNT(*) AS t FROM loans WHERE member_id = ? AND status IN ('dipinjam','terlambat')");
$stmt->bind_param('i', $member['id']);
$stmt->execute();
$stats['sedang_pinjam'] = (int) $stmt->get_result()->fetch_assoc()['t'];

$stmt = $db->prepare("SELECT COUNT(*) AS t FROM loans WHERE member_id = ?");
$stmt->bind_param('i', $member['id']);
$stmt->execute();
$stats['total_pinjam'] = (int) $stmt->get_result()->fetch_assoc()['t'];

$stmt = $db->prepare("SELECT COUNT(*) AS t FROM reservations WHERE member_id = ? AND status IN ('menunggu','disetujui')");
$stmt->bind_param('i', $member['id']);
$stmt->execute();
$stats['reservasi_aktif'] = (int) $stmt->get_result()->fetch_assoc()['t'];

$stmt = $db->prepare("SELECT COUNT(*) AS t FROM loans WHERE member_id = ? AND status = 'terlambat'");
$stmt->bind_param('i', $member['id']);
$stmt->execute();
$stats['terlambat'] = (int) $stmt->get_result()->fetch_assoc()['t'];

// Buku terbaru
$books = array();
$res = $db->query("
    SELECT id, judul, penulis_id, cover_url, kategori_id, tahun_terbit, stok_tersedia
    FROM books 
    WHERE deleted_at IS NULL 
    ORDER BY created_at DESC 
    LIMIT 8
");
if ($res) while ($row = $res->fetch_assoc()) $books[] = $row;

function esc($s) {
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard - E-Library MIKHB</title>
  <link rel="icon" type="image/png" href="../assets/img/mikhb.png">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="assets/css/member.css">
  <link rel="stylesheet" href="assets/css/member-app.css">
</head>
<body>

<!-- Header Member -->
<header class="member-header">
  <div class="member-header-inner">
    <a href="index.php" class="member-header-brand">
      <div class="member-header-logo">
        <img src="../assets/img/mikhb.png" alt="MIKHB">
      </div>
      <div>
        <div class="member-header-title">E-Library MIKHB</div>
        <div class="member-header-sub">Perpustakaan Digital</div>
      </div>
    </a>

    <nav class="member-nav">
      <a href="index.php" class="member-nav-link active">
        <i data-lucide="home"></i> Beranda
      </a>
      <a href="katalog.php" class="member-nav-link">
        <i data-lucide="book-open"></i> Katalog
      </a>
      <a href="e-book.php" class="member-nav-link">
        <i data-lucide="file-text"></i> E-Book
      </a>
      <a href="riwayat.php" class="member-nav-link">
        <i data-lucide="clock"></i> Riwayat
      </a>
    </nav>

    <div class="member-user">
      <div class="member-user-avatar">
        <?php if ($member['foto_url']): ?>
          <img src="<?= esc($member['foto_url']) ?>" alt="foto">
        <?php else: ?>
          <?= strtoupper(substr($member['nama'], 0, 1)) ?>
        <?php endif; ?>
      </div>
      <div class="member-user-info">
        <div class="member-user-name"><?= esc($member['nama']) ?></div>
        <div class="member-user-no"><?= esc($member['nomor_anggota']) ?></div>
      </div>
      <button class="member-user-logout" id="btnLogout" title="Logout">
        <i data-lucide="log-out"></i>
      </button>
    </div>
  </div>
</header>

<!-- Content -->
<main class="member-main">

  <!-- Welcome -->
  <div class="member-welcome">
    <h1>Halo, <?= esc($member['nama']) ?> 👋</h1>
    <p>Selamat datang di perpustakaan digital MIKHB</p>
  </div>

  <!-- Stats -->
  <div class="member-stats">
    <div class="member-stat-card">
      <div class="member-stat-icon blue"><i data-lucide="book-marked"></i></div>
      <div>
        <div class="member-stat-label">Sedang Dipinjam</div>
        <div class="member-stat-value"><?= $stats['sedang_pinjam'] ?></div>
      </div>
    </div>
    <div class="member-stat-card">
      <div class="member-stat-icon green"><i data-lucide="check-circle"></i></div>
      <div>
        <div class="member-stat-label">Total Pinjam</div>
        <div class="member-stat-value"><?= $stats['total_pinjam'] ?></div>
      </div>
    </div>
    <div class="member-stat-card">
      <div class="member-stat-icon orange"><i data-lucide="bookmark"></i></div>
      <div>
        <div class="member-stat-label">Reservasi Aktif</div>
        <div class="member-stat-value"><?= $stats['reservasi_aktif'] ?></div>
      </div>
    </div>
    <div class="member-stat-card">
      <div class="member-stat-icon red"><i data-lucide="alert-triangle"></i></div>
      <div>
        <div class="member-stat-label">Terlambat</div>
        <div class="member-stat-value"><?= $stats['terlambat'] ?></div>
      </div>
    </div>
  </div>

  <!-- Buku Terbaru -->
  <div class="member-section">
    <div class="member-section-header">
      <h2>Buku Terbaru</h2>
      <a href="katalog.php" class="member-link-all">
        Lihat Semua <i data-lucide="arrow-right"></i>
      </a>
    </div>

    <?php if (empty($books)): ?>
      <div class="member-empty">
        <i data-lucide="inbox"></i>
        <h3>Belum ada buku</h3>
        <p>Koleksi buku akan muncul di sini</p>
      </div>
    <?php else: ?>
      <div class="member-book-grid">
        <?php foreach ($books as $b): ?>
          <a href="buku-detail.php?id=<?= $b['id'] ?>" class="member-book-card">
            <div class="member-book-cover">
              <?php if ($b['cover_url']): ?>
                <img src="<?= esc($b['cover_url']) ?>" alt="cover">
              <?php else: ?>
                <i data-lucide="book"></i>
              <?php endif; ?>
            </div>
            <div class="member-book-info">
              <div class="member-book-title"><?= esc($b['judul']) ?></div>
              <div class="member-book-meta">
                <?= $b['tahun_terbit'] ?> · Stok: <?= $b['stok_tersedia'] ?>
              </div>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

</main>

<!-- Footer -->
<footer class="member-footer">
  <div>© <?= date('Y') ?> Perpustakaan MIKHB</div>
</footer>

<div class="member-toast" id="toast" hidden></div>

<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script>if (typeof lucide !== 'undefined') lucide.createIcons();</script>
<script>
(function () {
  'use strict';

  function showToast(message, type) {
    type = type || 'success';
    var t = document.getElementById('toast');
    t.textContent = message;
    t.className = 'member-toast ' + type;
    t.hidden = false;
    clearTimeout(t._timer);
    t._timer = setTimeout(function () { t.hidden = true; }, 3000);
  }

  // ===== Logout =====
  document.getElementById('btnLogout').addEventListener('click', async function () {
    if (!confirm('Yakin ingin logout?')) return;

    try {
      var res = await fetch('/api/auth/member-logout.php', {
        method: 'POST',
        credentials: 'include'
      });
      var data = await res.json();

      if (data.success) {
        showToast('Logout berhasil', 'success');
        setTimeout(function () {
          window.location.href = 'login.php';
        }, 800);
      } else {
        showToast(data.message || 'Logout gagal', 'error');
      }
    } catch (e) {
      console.error(e);
      showToast('Tidak dapat terhubung ke server', 'error');
    }
  });

})();
</script>

</body>
</html>