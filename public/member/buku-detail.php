<?php
/**
 * Detail Buku — Member Area
 * E-Library MIKHB
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/core/Session.php';

Session::start();

$isLoggedIn = Session::has('member_id');
$member = array(
    'id'   => Session::get('member_id'),
    'nama' => Session::get('member_nama', 'Tamu'),
    'nomor_anggota' => Session::get('member_nomor', '-'),
    'foto_url' => Session::get('member_foto')
);

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header('Location: katalog.php');
    exit;
}

$db = getDB();
$stmt = $db->prepare("
    SELECT
        b.*,
        c.nama AS kategori_nama,
        a.nama AS penulis_nama,
        p.nama AS penerbit_nama
    FROM books b
    LEFT JOIN categories c ON c.id = b.kategori_id
    LEFT JOIN authors    a ON a.id = b.penulis_id
    LEFT JOIN publishers p ON p.id = b.penerbit_id
    WHERE b.id = ? AND b.deleted_at IS NULL
    LIMIT 1
");
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    header('Location: katalog.php');
    exit;
}
$book = $res->fetch_assoc();

// Cek e-book
$stmt = $db->prepare("SELECT id FROM ebook_files WHERE book_id = ? AND status = 'aktif' LIMIT 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$hasEbook = $stmt->get_result()->num_rows > 0;

// Cek apakah member punya reservasi aktif untuk buku ini
$hasActiveReservation = false;
$hasActiveLoan = false;
if ($isLoggedIn) {
    $stmt = $db->prepare("
        SELECT id FROM reservations 
        WHERE member_id = ? AND book_id = ? 
          AND status IN ('menunggu','disetujui') 
        LIMIT 1
    ");
    $stmt->bind_param('ii', $member['id'], $id);
    $stmt->execute();
    $hasActiveReservation = $stmt->get_result()->num_rows > 0;

    $stmt = $db->prepare("
        SELECT l.id FROM loans l 
        JOIN loan_items li ON li.loan_id = l.id 
        WHERE l.member_id = ? AND li.book_id = ? 
          AND l.status IN ('dipinjam','terlambat')
        LIMIT 1
    ");
    $stmt->bind_param('ii', $member['id'], $id);
    $stmt->execute();
    $hasActiveLoan = $stmt->get_result()->num_rows > 0;
}

function esc($s) {
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= esc($book['judul']) ?> - E-Library MIKHB</title>
  <link rel="icon" type="image/png" href="../assets/img/mikhb.png">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="assets/css/member.css">
  <link rel="stylesheet" href="assets/css/member-app.css">

  <style>
    .detail-back {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      font-size: 13px;
      color: var(--text-muted);
      margin-bottom: 16px;
      text-decoration: none;
      font-weight: 500;
    }
    .detail-back:hover { color: var(--primary); }
    .detail-back svg { width: 14px; height: 14px; }

    .detail-layout {
      display: grid;
      grid-template-columns: 280px 1fr;
      gap: 32px;
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius-lg);
      padding: 28px;
      box-shadow: var(--shadow);
    }
    @media (max-width: 768px) {
      .detail-layout { grid-template-columns: 1fr; padding: 20px; gap: 20px; }
    }

    .detail-cover {
      aspect-ratio: 3/4;
      background: var(--surface-hover);
      border-radius: var(--radius-md);
      overflow: hidden;
      display: grid;
      place-items: center;
      box-shadow: 0 8px 24px rgba(0,0,0,0.1);
    }
    .detail-cover img { width: 100%; height: 100%; object-fit: cover; }
    .detail-cover svg { width: 60px; height: 60px; color: var(--text-light); }

    .detail-category {
      display: inline-block;
      padding: 4px 10px;
      background: var(--primary-light);
      color: var(--primary);
      font-size: 11px;
      font-weight: 600;
      border-radius: 20px;
      margin-bottom: 12px;
      text-transform: uppercase;
      letter-spacing: 0.3px;
    }
    .detail-title {
      font-size: 24px;
      font-weight: 700;
      color: var(--text);
      line-height: 1.3;
      margin-bottom: 6px;
    }
    .detail-author {
      font-size: 14px;
      color: var(--text-muted);
      margin-bottom: 16px;
    }
    .detail-author strong { color: var(--text); }

    .detail-info-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 12px;
      padding: 16px 0;
      border-top: 1px solid var(--border);
      border-bottom: 1px solid var(--border);
      margin: 16px 0;
    }
    .detail-info-item { font-size: 13px; }
    .detail-info-item .label {
      color: var(--text-muted);
      font-size: 11px;
      margin-bottom: 2px;
    }
    .detail-info-item .value {
      color: var(--text);
      font-weight: 600;
    }

    .detail-desc {
      font-size: 14px;
      color: var(--text);
      line-height: 1.7;
      margin-bottom: 20px;
    }
    .detail-desc-label {
      font-size: 12px;
      font-weight: 600;
      color: var(--text-muted);
      text-transform: uppercase;
      letter-spacing: 0.5px;
      margin-bottom: 6px;
    }

    .detail-actions {
      display: flex;
      gap: 10px;
      flex-wrap: wrap;
      margin-top: 20px;
    }

    .btn-detail {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 12px 22px;
      font-size: 14px;
      font-weight: 600;
      border-radius: var(--radius);
      border: none;
      cursor: pointer;
      transition: all 0.15s;
      font-family: inherit;
      text-decoration: none;
    }
    .btn-primary-detail {
      background: var(--primary);
      color: #fff;
      box-shadow: 0 4px 12px rgba(37,99,235,0.25);
    }
    .btn-primary-detail:hover {
      background: var(--primary-dark);
      transform: translateY(-1px);
      color: #fff;
      box-shadow: 0 6px 16px rgba(37,99,235,0.35);
    }
    .btn-primary-detail:disabled {
      opacity: 0.6;
      cursor: not-allowed;
      transform: none;
    }
    .btn-outline-detail {
      background: transparent;
      color: var(--text);
      border: 1.5px solid var(--border-dark);
    }
    .btn-outline-detail:hover {
      border-color: var(--primary);
      color: var(--primary);
    }
    .btn-detail svg { width: 16px; height: 16px; }

    .alert-detail {
      padding: 12px 16px;
      border-radius: var(--radius);
      font-size: 13px;
      margin-top: 16px;
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .alert-detail svg { width: 16px; height: 16px; flex-shrink: 0; }
    .alert-detail.info {
      background: var(--info-bg);
      color: #0E7490;
      border-left: 3px solid var(--info);
    }
    .alert-detail.success {
      background: var(--success-bg);
      color: #166534;
      border-left: 3px solid var(--success);
    }
    .alert-detail.warning {
      background: var(--warning-bg);
      color: #92400E;
      border-left: 3px solid var(--warning);
    }
    .alert-detail.danger {
      background: var(--danger-bg);
      color: #991B1B;
      border-left: 3px solid var(--danger);
    }
  </style>
</head>
<body>

<!-- Header -->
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
      <a href="index.php" class="member-nav-link">
        <i data-lucide="home"></i> Beranda
      </a>
      <a href="katalog.php" class="member-nav-link active">
        <i data-lucide="book-open"></i> Katalog
      </a>
      <a href="e-book.php" class="member-nav-link">
        <i data-lucide="file-text"></i> E-Book
      </a>
      <a href="riwayat.php" class="member-nav-link">
        <i data-lucide="clock"></i> Riwayat
      </a>
    </nav>

    <?php if ($isLoggedIn): ?>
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
    <?php else: ?>
      <a href="login.php" class="member-btn-login" style="padding:8px 20px;font-size:13px;">
        Login
      </a>
    <?php endif; ?>
  </div>
</header>

<main class="member-main">

  <a href="katalog.php" class="detail-back">
    <i data-lucide="arrow-left"></i> Kembali ke Katalog
  </a>

  <div class="detail-layout">

    <!-- Cover -->
    <div class="detail-cover">
      <?php if ($book['cover_url']): ?>
        <img src="<?= esc($book['cover_url']) ?>" alt="cover">
      <?php else: ?>
        <i data-lucide="book"></i>
      <?php endif; ?>
    </div>

    <!-- Info -->
    <div>
      <?php if ($book['kategori_nama']): ?>
        <div class="detail-category"><?= esc($book['kategori_nama']) ?></div>
      <?php endif; ?>

      <h1 class="detail-title"><?= esc($book['judul']) ?></h1>
      <div class="detail-author">
        oleh <strong><?= esc($book['penulis_nama'] ?: 'Tanpa penulis') ?></strong>
      </div>

      <div class="detail-info-grid">
        <div class="detail-info-item">
          <div class="label">Penerbit</div>
          <div class="value"><?= esc($book['penerbit_nama'] ?: '-') ?></div>
        </div>
        <div class="detail-info-item">
          <div class="label">Tahun Terbit</div>
          <div class="value"><?= esc($book['tahun_terbit'] ?: '-') ?></div>
        </div>
        <div class="detail-info-item">
          <div class="label">ISBN</div>
          <div class="value"><?= esc($book['isbn'] ?: '-') ?></div>
        </div>
        <div class="detail-info-item">
          <div class="label">Bahasa</div>
          <div class="value"><?= esc($book['bahasa'] ?: '-') ?></div>
        </div>
        <div class="detail-info-item">
          <div class="label">Jumlah Halaman</div>
          <div class="value"><?= esc($book['jumlah_halaman'] ?: '-') ?></div>
        </div>
        <div class="detail-info-item">
          <div class="label">Stok Tersedia</div>
          <div class="value" style="color: <?= $book['stok_tersedia'] > 0 ? 'var(--success)' : 'var(--danger)' ?>;">
            <?= $book['stok_tersedia'] ?> dari <?= $book['stok'] ?>
          </div>
        </div>
      </div>

      <?php if ($book['deskripsi']): ?>
        <div class="detail-desc-label">Deskripsi</div>
        <div class="detail-desc"><?= nl2br(esc($book['deskripsi'])) ?></div>
      <?php endif; ?>

      <!-- Alerts -->
      <?php if (!$isLoggedIn): ?>
        <div class="alert-detail info">
          <i data-lucide="info"></i>
          <span>Login dulu untuk meminjam atau reservasi buku ini.</span>
        </div>
      <?php endif; ?>

      <?php if ($hasActiveLoan): ?>
        <div class="alert-detail success">
          <i data-lucide="check-circle"></i>
          <span>Buku ini sedang kamu pinjam.</span>
        </div>
      <?php elseif ($hasActiveReservation): ?>
        <div class="alert-detail warning">
          <i data-lucide="clock"></i>
          <span>Kamu sudah punya reservasi aktif untuk buku ini.</span>
        </div>
      <?php endif; ?>

      <!-- Actions -->
      <div class="detail-actions">
        <?php if ($hasEbook): ?>
          <a href="e-book.php?book_id=<?= $book['id'] ?>" class="btn-detail btn-primary-detail">
            <i data-lucide="file-text"></i> Baca E-Book
          </a>
        <?php endif; ?>

        <?php if (!$isLoggedIn): ?>
          <a href="login.php" class="btn-detail btn-outline-detail">
            <i data-lucide="log-in"></i> Login untuk Reservasi
          </a>
        <?php elseif ($hasActiveLoan): ?>
          <button class="btn-detail btn-outline-detail" disabled>
            <i data-lucide="check"></i> Sudah Dipinjam
          </button>
        <?php elseif ($hasActiveReservation): ?>
          <button class="btn-detail btn-outline-detail" disabled>
            <i data-lucide="clock"></i> Reservasi Aktif
          </button>
        <?php elseif ($book['stok_tersedia'] > 0): ?>
          <button class="btn-detail btn-primary-detail" id="btnReservasi">
            <i data-lucide="bookmark"></i> Reservasi Buku
          </button>
        <?php else: ?>
          <button class="btn-detail btn-outline-detail" id="btnReservasi">
            <i data-lucide="bookmark"></i> Masuk Daftar Tunggu
          </button>
        <?php endif; ?>
      </div>

    </div>
  </div>

</main>

<footer class="member-footer">
  <div>© <?= date('Y') ?> Perpustakaan MIKHB</div>
</footer>

<div class="member-toast" id="toast" hidden></div>

<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script>if (typeof lucide !== 'undefined') lucide.createIcons();</script>
<script>
(function () {
  'use strict';

  var BOOK_ID = <?= (int) $book['id'] ?>;
  var IS_LOGGED_IN = <?= $isLoggedIn ? 'true' : 'false' ?>;

  var toast = document.getElementById('toast');

  function showToast(message, type) {
    type = type || 'success';
    toast.textContent = message;
    toast.className = 'member-toast ' + type;
    toast.hidden = false;
    clearTimeout(toast._timer);
    toast._timer = setTimeout(function () { toast.hidden = true; }, 3500);
  }

  // ===== Reservasi =====
  var btnReservasi = document.getElementById('btnReservasi');
  if (btnReservasi) {
    btnReservasi.addEventListener('click', async function () {
      if (!IS_LOGGED_IN) {
        window.location.href = 'login.php';
        return;
      }

      if (!confirm('Yakin ingin reservasi buku ini?')) return;

      btnReservasi.disabled = true;
      var oldHtml = btnReservasi.innerHTML;
      btnReservasi.innerHTML = '<i data-lucide="loader-2"></i> Memproses...';
      if (typeof lucide !== 'undefined') lucide.createIcons();

      try {
        // ✅ FIX: pakai endpoint member reserve
        var res = await fetch('/api/member/reserve.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          credentials: 'include',
          body: JSON.stringify({ book_id: BOOK_ID })
        });
        var data = await res.json();

        if (data.success) {
          showToast('Reservasi berhasil! Kode: ' + data.data.kode_reservasi, 'success');
          setTimeout(function () {
            window.location.href = 'riwayat.php?tab=reservasi';
          }, 1500);
        } else {
          showToast(data.message || 'Gagal reservasi', 'error');
          btnReservasi.disabled = false;
          btnReservasi.innerHTML = oldHtml;
          if (typeof lucide !== 'undefined') lucide.createIcons();
        }
      } catch (e) {
        console.error(e);
        showToast('Tidak dapat terhubung ke server', 'error');
        btnReservasi.disabled = false;
        btnReservasi.innerHTML = oldHtml;
        if (typeof lucide !== 'undefined') lucide.createIcons();
      }
    });
  }

  // ===== Logout =====
  var btnLogout = document.getElementById('btnLogout');
  if (btnLogout) {
    btnLogout.addEventListener('click', async function () {
      if (!confirm('Yakin ingin logout?')) return;
      try {
        var res = await fetch('/perpus_mikhb/api/auth/member-logout.php', {
          method: 'POST',
          credentials: 'include'
        });
        var data = await res.json();
        if (data.success) {
          window.location.href = 'login.php';
        } else {
          showToast(data.message || 'Logout gagal', 'error');
        }
      } catch (e) {
        showToast('Tidak dapat terhubung ke server', 'error');
      }
    });
  }

})();
</script>

</body>
</html>