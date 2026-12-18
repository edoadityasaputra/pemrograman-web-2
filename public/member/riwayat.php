<?php
/**
 * Riwayat — Member Area
 * E-Library MIKHB
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/core/Session.php';
require_once __DIR__ . '/../../app/middleware/MemberMiddleware.php';

MemberMiddleware::requireLogin();

$member = array(
    'id'   => Session::get('member_id'),
    'nama' => Session::get('member_nama'),
    'nomor_anggota' => Session::get('member_nomor'),
    'foto_url' => Session::get('member_foto')
);

function esc($s) {
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Riwayat - E-Library MIKHB</title>
  <link rel="icon" type="image/png" href="../assets/img/mikhb.png">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="assets/css/member.css">
  <link rel="stylesheet" href="assets/css/member-app.css">

  <style>
    .riwayat-tabs {
      display: flex;
      gap: 4px;
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius-md);
      padding: 6px;
      margin-bottom: 20px;
      box-shadow: var(--shadow);
    }
    .riwayat-tab {
      flex: 1;
      padding: 10px 16px;
      background: transparent;
      border: none;
      border-radius: var(--radius);
      font-family: inherit;
      font-size: 13px;
      font-weight: 600;
      color: var(--text-muted);
      cursor: pointer;
      transition: all 0.15s;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
    }
    .riwayat-tab:hover { color: var(--text); }
    .riwayat-tab.active {
      background: var(--primary);
      color: #fff;
      box-shadow: 0 2px 8px rgba(37,99,235,0.3);
    }
    .riwayat-tab svg { width: 16px; height: 16px; }
    .riwayat-tab .count {
      background: rgba(255,255,255,0.2);
      color: inherit;
      padding: 2px 8px;
      border-radius: 10px;
      font-size: 10px;
      font-weight: 700;
    }
    .riwayat-tab:not(.active) .count {
      background: var(--surface-hover);
      color: var(--text-muted);
    }

    .riwayat-content { display: none; }
    .riwayat-content.active { display: block; }

    .riwayat-filters {
      display: flex;
      gap: 8px;
      margin-bottom: 16px;
      flex-wrap: wrap;
    }
    .riwayat-filters button {
      padding: 8px 16px;
      border: 1.5px solid var(--border);
      border-radius: var(--radius);
      background: var(--surface);
      color: var(--text-muted);
      font-family: inherit;
      font-size: 12px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.15s;
    }
    .riwayat-filters button:hover {
      border-color: var(--primary);
      color: var(--primary);
    }
    .riwayat-filters button.active {
      background: var(--primary);
      border-color: var(--primary);
      color: #fff;
    }

    .riwayat-list {
      display: flex;
      flex-direction: column;
      gap: 12px;
    }

    .riwayat-card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius-md);
      padding: 16px;
      box-shadow: var(--shadow);
      transition: all 0.15s;
    }
    .riwayat-card:hover {
      border-color: var(--primary);
      box-shadow: var(--shadow-md);
    }
    .riwayat-card-header {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      gap: 12px;
      margin-bottom: 12px;
      flex-wrap: wrap;
    }
    .riwayat-kode {
      font-family: monospace;
      font-size: 12px;
      font-weight: 600;
      color: var(--primary);
      margin-bottom: 2px;
    }
    .riwayat-tanggal {
      font-size: 11px;
      color: var(--text-muted);
    }
    .riwayat-status {
      padding: 4px 12px;
      border-radius: 20px;
      font-size: 11px;
      font-weight: 700;
      white-space: nowrap;
    }
    .riwayat-status.dipinjam { background: var(--warning-bg); color: var(--warning); }
    .riwayat-status.selesai { background: var(--success-bg); color: var(--success); }
    .riwayat-status.terlambat { background: var(--danger-bg); color: var(--danger); }
    .riwayat-status.dibatalkan { background: var(--surface-hover); color: var(--text-muted); }
    .riwayat-status.menunggu { background: var(--info-bg); color: var(--info); }
    .riwayat-status.disetujui { background: var(--success-bg); color: var(--success); }
    .riwayat-status.ditolak { background: var(--danger-bg); color: var(--danger); }
    .riwayat-status.kadaluarsa { background: var(--surface-hover); color: var(--text-muted); }

    .riwayat-books {
      display: flex;
      gap: 10px;
      flex-wrap: wrap;
      padding: 12px 0;
      border-top: 1px solid var(--border);
      border-bottom: 1px solid var(--border);
    }
    .riwayat-book {
      display: flex;
      gap: 8px;
      align-items: center;
      background: var(--surface-hover);
      padding: 6px 10px 6px 6px;
      border-radius: var(--radius);
      max-width: 100%;
    }
    .riwayat-book img {
      width: 30px; height: 42px;
      object-fit: cover;
      border-radius: 4px;
    }
    .riwayat-book .no-cover {
      width: 30px; height: 42px;
      background: var(--surface);
      border-radius: 4px;
      display: grid;
      place-items: center;
      color: var(--text-light);
    }
    .riwayat-book .no-cover svg { width: 14px; height: 14px; }
    .riwayat-book-title {
      font-size: 12px;
      font-weight: 600;
      line-height: 1.3;
      max-width: 200px;
      overflow: hidden;
      text-overflow: ellipsis;
      display: -webkit-box;
      -webkit-line-clamp: 2;
      -webkit-box-orient: vertical;
    }

    .riwayat-footer {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-top: 12px;
      gap: 12px;
      flex-wrap: wrap;
    }
    .riwayat-dates {
      display: flex;
      gap: 20px;
      font-size: 12px;
      color: var(--text-muted);
      flex-wrap: wrap;
    }
    .riwayat-dates strong { color: var(--text); font-weight: 600; }
    .riwayat-dates .terlambat { color: var(--danger); font-weight: 700; }

    .riwayat-actions {
      display: flex;
      gap: 8px;
    }
    .riwayat-btn {
      padding: 8px 14px;
      border-radius: var(--radius);
      border: none;
      font-family: inherit;
      font-size: 12px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.15s;
      display: flex;
      align-items: center;
      gap: 6px;
      text-decoration: none;
    }
    .riwayat-btn-primary {
      background: var(--primary);
      color: #fff;
    }
    .riwayat-btn-primary:hover { background: var(--primary-dark); color: #fff; }
    .riwayat-btn-outline {
      background: transparent;
      color: var(--danger);
      border: 1.5px solid var(--border);
    }
    .riwayat-btn-outline:hover {
      border-color: var(--danger);
      background: var(--danger-bg);
    }
    .riwayat-btn:disabled {
      opacity: 0.5;
      cursor: not-allowed;
    }
    .riwayat-btn svg { width: 14px; height: 14px; }

    .skeleton-riwayat {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius-md);
      padding: 20px;
      margin-bottom: 12px;
    }
    .skeleton-riwayat-line {
      height: 12px;
      background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%);
      background-size: 200% 100%;
      animation: skeleton 1.5s infinite;
      border-radius: 4px;
      margin-bottom: 8px;
    }
    @keyframes skeleton {
      from { background-position: 200% 0; }
      to   { background-position: -200% 0; }
    }

    @media (max-width: 600px) {
      .riwayat-footer { flex-direction: column; align-items: stretch; }
      .riwayat-actions { width: 100%; }
      .riwayat-btn { flex: 1; justify-content: center; }
      .riwayat-tab { font-size: 12px; padding: 8px; }
      .riwayat-tab .count { display: none; }
    }
  </style>
</head>
<body>

<header class="member-header">
  <div class="member-header-inner">
    <a href="index.php" class="member-header-brand">
      <div class="member-header-logo"><img src="../assets/img/mikhb.png" alt="MIKHB"></div>
      <div>
        <div class="member-header-title">E-Library MIKHB</div>
        <div class="member-header-sub">Perpustakaan Digital</div>
      </div>
    </a>

    <nav class="member-nav">
      <a href="index.php" class="member-nav-link"><i data-lucide="home"></i> Beranda</a>
      <a href="katalog.php" class="member-nav-link"><i data-lucide="book-open"></i> Katalog</a>
      <a href="e-book.php" class="member-nav-link"><i data-lucide="file-text"></i> E-Book</a>
      <a href="riwayat.php" class="member-nav-link active"><i data-lucide="clock"></i> Riwayat</a>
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
      <button class="member-user-logout" id="btnLogout" title="Logout"><i data-lucide="log-out"></i></button>
    </div>
  </div>
</header>

<main class="member-main">

  <div class="member-welcome">
    <h1>Riwayat Saya</h1>
    <p>Daftar peminjaman & reservasi kamu</p>
  </div>

  <!-- Tabs -->
  <div class="riwayat-tabs">
    <button class="riwayat-tab active" data-tab="peminjaman">
      <i data-lucide="book-marked"></i> Peminjaman
      <span class="count" id="countLoans">0</span>
    </button>
    <button class="riwayat-tab" data-tab="reservasi">
      <i data-lucide="bookmark"></i> Reservasi
      <span class="count" id="countReservations">0</span>
    </button>
  </div>

  <!-- PEMINJAMAN -->
  <div class="riwayat-content active" id="tab-peminjaman">
    <div class="riwayat-filters">
      <button class="filter-loan active" data-status="">Semua</button>
      <button class="filter-loan" data-status="dipinjam">Dipinjam</button>
      <button class="filter-loan" data-status="terlambat">Terlambat</button>
      <button class="filter-loan" data-status="selesai">Selesai</button>
    </div>
    <div class="riwayat-list" id="loansList"></div>
  </div>

  <!-- RESERVASI -->
  <div class="riwayat-content" id="tab-reservasi">
    <div class="riwayat-filters">
      <button class="filter-res active" data-status="">Semua</button>
      <button class="filter-res" data-status="menunggu">Menunggu</button>
      <button class="filter-res" data-status="disetujui">Disetujui</button>
      <button class="filter-res" data-status="ditolak">Ditolak</button>
      <button class="filter-res" data-status="kadaluarsa">Kadaluarsa</button>
    </div>
    <div class="riwayat-list" id="reservationsList"></div>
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

  var API = '/api/member';
  var loansList = document.getElementById('loansList');
  var reservationsList = document.getElementById('reservationsList');
  var countLoans = document.getElementById('countLoans');
  var countReservations = document.getElementById('countReservations');
  var toast = document.getElementById('toast');

  var loanStatus = '';
  var resStatus = '';
  var totalLoans = 0;
  var totalRes = 0;

  function esc(s) {
    if (s === null || s === undefined) return '';
    return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }

  function showToast(message, type) {
    type = type || 'success';
    toast.textContent = message;
    toast.className = 'member-toast ' + type;
    toast.hidden = false;
    clearTimeout(toast._timer);
    toast._timer = setTimeout(function () { toast.hidden = true; }, 3500);
  }

  function formatTanggal(d) {
    if (!d) return '-';
    var dt = new Date(d.replace(' ', 'T'));
    var bulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    return dt.getDate() + ' ' + bulan[dt.getMonth()] + ' ' + dt.getFullYear();
  }

  function statusBadge(s) {
    var map = {
      'menunggu': 'menunggu', 'dipinjam': 'dipinjam', 'selesai': 'selesai',
      'terlambat': 'terlambat', 'dibatalkan': 'dibatalkan',
      'disetujui': 'disetujui', 'ditolak': 'ditolak', 'kadaluarsa': 'kadaluarsa'
    };
    var cls = map[s] || 'dibatalkan';
    var label = (s || '').charAt(0).toUpperCase() + (s || '').slice(1);
    return '<span class="riwayat-status ' + cls + '">' + label + '</span>';
  }

  // ===== LOANS =====
  function renderLoans(items) {
    if (!items.length) {
      loansList.innerHTML = '<div class="member-empty">' +
        '<i data-lucide="book-x"></i>' +
        '<h3>Belum ada peminjaman</h3>' +
        '<p>Riwayat peminjaman akan muncul di sini</p>' +
        '</div>';
      if (typeof lucide !== 'undefined') lucide.createIcons();
      return;
    }

    var html = '';
    items.forEach(function (l) {
      var canExtend = l.status === 'dipinjam' && (l.hari_terlambat || 0) <= 0;

      var booksHtml = '';
      (l.books || []).forEach(function (b) {
        booksHtml += '<div class="riwayat-book">' +
          (b.cover_url
            ? '<img src="' + esc(b.cover_url) + '" alt="cover">'
            : '<div class="no-cover"><i data-lucide="book"></i></div>') +
          '<div class="riwayat-book-title">' + esc(b.judul) + '</div>' +
          '</div>';
      });

      var aksi = '';
      if (canExtend) {
        aksi += '<button class="riwayat-btn riwayat-btn-primary" data-action="extend" data-id="' + l.id + '">' +
          '<i data-lucide="calendar-plus"></i> Perpanjang</button>';
      }

      html += '<div class="riwayat-card">' +
        '<div class="riwayat-card-header">' +
          '<div>' +
            '<div class="riwayat-kode">' + esc(l.kode_transaksi) + '</div>' +
            '<div class="riwayat-tanggal">' + l.jumlah_buku + ' buku · Dipinjam ' + formatTanggal(l.tanggal_pinjam) + '</div>' +
          '</div>' +
          statusBadge(l.status) +
        '</div>' +

        '<div class="riwayat-books">' + booksHtml + '</div>' +

        '<div class="riwayat-footer">' +
          '<div class="riwayat-dates">' +
            '<div>Jatuh tempo: <strong>' + formatTanggal(l.tanggal_jatuh_tempo) + '</strong></div>' +
            (l.tanggal_kembali
              ? '<div>Dikembalikan: <strong>' + formatTanggal(l.tanggal_kembali) + '</strong></div>'
              : '') +
            ((l.hari_terlambat || 0) > 0
              ? '<div class="terlambat"><i data-lucide="alert-triangle" style="width:12px;height:12px;display:inline;vertical-align:middle;"></i> Terlambat ' + l.hari_terlambat + ' hari</div>'
              : '') +
          '</div>' +
          (aksi ? '<div class="riwayat-actions">' + aksi + '</div>' : '') +
        '</div>' +
        '</div>';
    });

    loansList.innerHTML = html;
    if (typeof lucide !== 'undefined') lucide.createIcons();

    loansList.querySelectorAll('[data-action="extend"]').forEach(function (btn) {
      btn.addEventListener('click', function () { doExtend(btn.getAttribute('data-id')); });
    });
  }

  async function loadLoans() {
    loansList.innerHTML = '<div class="skeleton-riwayat">' +
      '<div class="skeleton-riwayat-line" style="width:40%;"></div>' +
      '<div class="skeleton-riwayat-line" style="width:70%;"></div>' +
      '<div class="skeleton-riwayat-line" style="width:50%;"></div>' +
      '</div>';

    var params = new URLSearchParams();
    if (loanStatus) params.append('status', loanStatus);

    try {
      var res = await fetch(API + '/my-loans.php?' + params.toString(), { credentials: 'include' });
      var data = await res.json();
      if (!data.success) { showToast(data.message, 'error'); return; }

      renderLoans(data.data.items);
      countLoans.textContent = data.data.items.length;
    } catch (e) {
      console.error(e);
      showToast('Tidak dapat terhubung ke server', 'error');
    }
  }

  async function doExtend(loanId) {
    var days = prompt('Berapa hari perpanjangan? (1-30)', '7');
    if (!days) return;
    days = parseInt(days);
    if (isNaN(days) || days < 1 || days > 30) {
      showToast('Jumlah hari tidak valid (1-30)', 'error');
      return;
    }

    try {
      var res = await fetch(API + '/extend-loan.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'include',
        body: JSON.stringify({ loan_id: loanId, extra_days: days })
      });
      var data = await res.json();
      if (data.success) {
        showToast(data.message, 'success');
        loadLoans();
      } else {
        showToast(data.message || 'Gagal perpanjang', 'error');
      }
    } catch (e) {
      showToast('Tidak dapat terhubung ke server', 'error');
    }
  }

  // ===== RESERVATIONS =====
  function renderReservations(items) {
    if (!items.length) {
      reservationsList.innerHTML = '<div class="member-empty">' +
        '<i data-lucide="bookmark"></i>' +
        '<h3>Belum ada reservasi</h3>' +
        '<p>Reservasi buku akan muncul di sini</p>' +
        '</div>';
      if (typeof lucide !== 'undefined') lucide.createIcons();
      return;
    }

    var html = '';
    items.forEach(function (r) {
      var canCancel = r.status === 'menunggu' || r.status === 'disetujui';

      var aksi = '';
      if (canCancel) {
        aksi += '<button class="riwayat-btn riwayat-btn-outline" data-action="cancel" data-id="' + r.id + '">' +
          '<i data-lucide="x-circle"></i> Batalkan</button>';
      }

      html += '<div class="riwayat-card">' +
        '<div class="riwayat-card-header">' +
          '<div>' +
            '<div class="riwayat-kode">' + esc(r.kode_reservasi) + '</div>' +
            '<div class="riwayat-tanggal">Direservasi ' + formatTanggal(r.tanggal_reservasi) + '</div>' +
          '</div>' +
          statusBadge(r.status) +
        '</div>' +

        '<div class="riwayat-books">' +
          '<div class="riwayat-book">' +
            (r.cover_url
              ? '<img src="' + esc(r.cover_url) + '" alt="cover">'
              : '<div class="no-cover"><i data-lucide="book"></i></div>') +
            '<div class="riwayat-book-title">' + esc(r.judul) + '</div>' +
          '</div>' +
        '</div>' +

        '<div class="riwayat-footer">' +
          '<div class="riwayat-dates">' +
            '<div>Batas ambil: <strong>' + formatTanggal(r.batas_pengambilan) + '</strong></div>' +
            (r.status === 'menunggu' && r.hari_lewat > 0
              ? '<div class="terlambat">Lewat ' + r.hari_lewat + ' hari</div>'
              : '') +
          '</div>' +
          (aksi ? '<div class="riwayat-actions">' + aksi + '</div>' : '') +
        '</div>' +
        '</div>';
    });

    reservationsList.innerHTML = html;
    if (typeof lucide !== 'undefined') lucide.createIcons();

    reservationsList.querySelectorAll('[data-action="cancel"]').forEach(function (btn) {
      btn.addEventListener('click', function () { doCancel(btn.getAttribute('data-id')); });
    });
  }

  async function loadReservations() {
    reservationsList.innerHTML = '<div class="skeleton-riwayat">' +
      '<div class="skeleton-riwayat-line" style="width:40%;"></div>' +
      '<div class="skeleton-riwayat-line" style="width:70%;"></div>' +
      '</div>';

    var params = new URLSearchParams();
    if (resStatus) params.append('status', resStatus);

    try {
      var res = await fetch(API + '/my-reservations.php?' + params.toString(), { credentials: 'include' });
      var data = await res.json();
      if (!data.success) { showToast(data.message, 'error'); return; }

      renderReservations(data.data.items);
      countReservations.textContent = data.data.items.length;
    } catch (e) {
      console.error(e);
      showToast('Tidak dapat terhubung ke server', 'error');
    }
  }

  async function doCancel(id) {
    if (!confirm('Yakin ingin membatalkan reservasi ini?')) return;
    try {
      var res = await fetch(API + '/cancel-reservation.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'include',
        body: JSON.stringify({ id: id })
      });
      var data = await res.json();
      if (data.success) {
        showToast(data.message, 'success');
        loadReservations();
      } else {
        showToast(data.message || 'Gagal batalkan', 'error');
      }
    } catch (e) {
      showToast('Tidak dapat terhubung ke server', 'error');
    }
  }

  // ===== TABS =====
  document.querySelectorAll('.riwayat-tab').forEach(function (tab) {
    tab.addEventListener('click', function () {
      var t = tab.getAttribute('data-tab');
      document.querySelectorAll('.riwayat-tab').forEach(function (x) { x.classList.remove('active'); });
      tab.classList.add('active');
      document.querySelectorAll('.riwayat-content').forEach(function (c) { c.classList.remove('active'); });
      document.getElementById('tab-' + t).classList.add('active');
    });
  });

  // ===== FILTER LOANS =====
  document.querySelectorAll('.filter-loan').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.querySelectorAll('.filter-loan').forEach(function (x) { x.classList.remove('active'); });
      btn.classList.add('active');
      loanStatus = btn.getAttribute('data-status');
      loadLoans();
    });
  });

  // ===== FILTER RESERVATIONS =====
  document.querySelectorAll('.filter-res').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.querySelectorAll('.filter-res').forEach(function (x) { x.classList.remove('active'); });
      btn.classList.add('active');
      resStatus = btn.getAttribute('data-status');
      loadReservations();
    });
  });

  // ===== Logout =====
  document.getElementById('btnLogout').addEventListener('click', async function () {
    if (!confirm('Yakin ingin logout?')) return;
    try {
      var res = await fetch('/api/auth/member-logout.php', {
        method: 'POST', credentials: 'include'
      });
      var data = await res.json();
      if (data.success) window.location.href = 'login.php';
    } catch (e) { showToast('Tidak dapat terhubung', 'error'); }
  });

  // ===== INIT =====
  var urlParams = new URLSearchParams(window.location.search);
  var tabParam = urlParams.get('tab');
  if (tabParam === 'reservasi') {
    document.querySelector('.riwayat-tab[data-tab="reservasi"]').click();
  }

  loadLoans();
  loadReservations();

})();
</script>
</body>
</html>