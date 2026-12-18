<?php
/**
 * E-Book Anggota
 * E-Library MIKHB
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/core/Session.php';

Session::start();

$isLoggedIn = Session::has('member_id');
$member = array(
    'id'            => Session::get('member_id'),
    'nama'          => Session::get('member_nama', 'Tamu'),
    'nomor_anggota' => Session::get('member_nomor', '-'),
    'foto_url'      => Session::get('member_foto')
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
  <title>E-Book - E-Library MIKHB</title>
  <link rel="icon" type="image/png" href="../assets/img/mikhb.png">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="assets/css/member.css">
  <link rel="stylesheet" href="assets/css/member-app.css">

  <style>
    .ebook-toolbar {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius-md);
      padding: 16px;
      margin-bottom: 20px;
      box-shadow: var(--shadow);
    }
    .ebook-search {
      position: relative;
    }
    .ebook-search input {
      width: 100%;
      padding: 12px 14px 12px 42px;
      font-size: 14px;
      border: 1.5px solid var(--border);
      border-radius: var(--radius);
      font-family: inherit;
      outline: none;
      transition: all 0.15s;
    }
    .ebook-search input:focus {
      border-color: var(--primary);
      box-shadow: 0 0 0 4px rgba(37,99,235,0.1);
    }
    .ebook-search svg {
      position: absolute;
      left: 14px;
      top: 50%;
      transform: translateY(-50%);
      width: 18px;
      height: 18px;
      color: var(--text-light);
      pointer-events: none;
    }

    .ebook-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
      gap: 16px;
      margin-bottom: 24px;
    }
    .ebook-card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius-md);
      overflow: hidden;
      transition: all 0.2s;
      display: flex;
      flex-direction: column;
    }
    .ebook-card:hover {
      transform: translateY(-4px);
      box-shadow: var(--shadow-md);
      border-color: var(--primary);
    }
    .ebook-cover {
      aspect-ratio: 3/4;
      background: var(--surface-hover);
      display: grid;
      place-items: center;
      overflow: hidden;
      position: relative;
    }
    .ebook-cover img { width: 100%; height: 100%; object-fit: cover; }
    .ebook-cover > svg { width: 40px; height: 40px; color: var(--text-light); }
    .ebook-format {
      position: absolute;
      top: 8px;
      right: 8px;
      padding: 3px 8px;
      background: rgba(15,23,42,0.85);
      color: #fff;
      border-radius: 6px;
      font-size: 10px;
      font-weight: 700;
      text-transform: uppercase;
    }
    .ebook-body {
      padding: 12px;
      flex: 1;
      display: flex;
      flex-direction: column;
    }
    .ebook-title {
      font-size: 13px;
      font-weight: 600;
      margin-bottom: 4px;
      line-height: 1.4;
      overflow: hidden;
      text-overflow: ellipsis;
      display: -webkit-box;
      -webkit-line-clamp: 2;
      -webkit-box-orient: vertical;
    }
    .ebook-author {
      font-size: 11px;
      color: var(--text-muted);
      margin-bottom: 8px;
    }
    .ebook-actions {
      display: flex;
      gap: 6px;
      margin-top: auto;
      padding-top: 8px;
      border-top: 1px solid var(--border);
    }
    .ebook-btn {
      flex: 1;
      padding: 7px;
      border-radius: var(--radius-sm);
      border: none;
      font-family: inherit;
      font-size: 11px;
      font-weight: 600;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 4px;
      text-decoration: none;
      transition: all 0.15s;
    }
    .ebook-btn-read {
      background: var(--primary);
      color: #fff;
    }
    .ebook-btn-read:hover {
      background: var(--primary-dark);
      color: #fff;
    }
    .ebook-btn-download {
      background: var(--surface-hover);
      color: var(--text-muted);
    }
    .ebook-btn-download:hover {
      background: var(--success-bg);
      color: var(--success);
    }
    .ebook-btn svg { width: 13px; height: 13px; }

    .ebook-info-box {
      display: flex;
      gap: 10px;
      padding: 12px 14px;
      background: var(--info-bg);
      border-radius: var(--radius);
      font-size: 13px;
      color: #0E7490;
      border-left: 3px solid var(--info);
      margin-bottom: 20px;
      line-height: 1.6;
    }
    .ebook-info-box svg { width: 16px; height: 16px; flex-shrink: 0; margin-top: 2px; }

    @media (max-width: 600px) {
      .ebook-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
      }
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
      <a href="e-book.php" class="member-nav-link active"><i data-lucide="file-text"></i> E-Book</a>
      <a href="riwayat.php" class="member-nav-link"><i data-lucide="clock"></i> Riwayat</a>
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
        <button class="member-user-logout" id="btnLogout" title="Logout"><i data-lucide="log-out"></i></button>
      </div>
    <?php else: ?>
      <a href="login.php" class="member-btn-login" style="padding:8px 20px;font-size:13px;">Login</a>
    <?php endif; ?>
  </div>
</header>

<main class="member-main">

  <div class="member-welcome">
    <h1>E-Book</h1>
    <p>Koleksi buku digital yang bisa dibaca online</p>
  </div>

  <?php if (!$isLoggedIn): ?>
    <div class="ebook-info-box">
      <i data-lucide="info"></i>
      <div>
        Login untuk mengakses koleksi e-book anggota. Saat ini kamu hanya bisa melihat e-book dengan akses publik.
      </div>
    </div>
  <?php endif; ?>

  <div class="ebook-toolbar">
    <div class="ebook-search">
      <i data-lucide="search"></i>
      <input type="text" id="searchInput" placeholder="Cari judul atau ISBN...">
    </div>
  </div>

  <div class="katalog-info" id="ebookInfo" style="font-size:13px;color:var(--text-muted);margin-bottom:16px;">
    Menampilkan <strong>0</strong> e-book
  </div>

  <div class="ebook-grid" id="ebookGrid"></div>

  <div class="pagination-member" id="pagination"></div>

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
  var PER_PAGE = 12;
  var IS_LOGGED_IN = <?= $isLoggedIn ? 'true' : 'false' ?>;

  var state = { page: 1, search: '', total_pages: 1, total: 0 };

  var ebookGrid = document.getElementById('ebookGrid');
  var pagination = document.getElementById('pagination');
  var ebookInfo = document.getElementById('ebookInfo');
  var searchInput = document.getElementById('searchInput');
  var toast = document.getElementById('toast');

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
    toast._timer = setTimeout(function () { toast.hidden = true; }, 3000);
  }

  function showSkeleton() {
    var html = '';
    for (var i = 0; i < 8; i++) {
      html += '<div class="skeleton-card">' +
        '<div class="skeleton-cover"></div>' +
        '<div class="skeleton-body">' +
          '<div class="skeleton-line" style="width:80%;"></div>' +
          '<div class="skeleton-line" style="width:60%;"></div>' +
        '</div></div>';
    }
    ebookGrid.innerHTML = html;
  }

  function renderEbooks(items) {
    if (!items.length) {
      ebookGrid.innerHTML = '<div style="grid-column:1/-1;">' +
        '<div class="member-empty">' +
        '<i data-lucide="file-x"></i>' +
        '<h3>Belum ada e-book</h3>' +
        '<p>Koleksi e-book akan muncul di sini</p>' +
        '</div></div>';
      if (typeof lucide !== 'undefined') lucide.createIcons();
      return;
    }

    var html = '';
    items.forEach(function (e) {
      var cover = e.cover_url
        ? '<img src="' + esc(e.cover_url) + '" alt="cover">'
        : '<i data-lucide="file-text"></i>';

      var actions = '';
      if (e.can_read_online == 1) {
        actions += '<a href="e-book-baca.php?id=' + e.id + '" class="ebook-btn ebook-btn-read">' +
          '<i data-lucide="eye"></i> Baca</a>';
      }
      if (e.can_download == 1) {
        actions += '<a href="e-book-baca.php?id=' + e.id + '&download=1" class="ebook-btn ebook-btn-download">' +
          '<i data-lucide="download"></i></a>';
      }
      if (!actions) {
        actions = '<span style="font-size:11px;color:var(--text-muted);padding:7px;">Tidak tersedia</span>';
      }

      html += '<div class="ebook-card">' +
        '<div class="ebook-cover">' + cover +
          '<span class="ebook-format">' + esc(e.format || 'pdf') + '</span>' +
        '</div>' +
        '<div class="ebook-body">' +
          '<div class="ebook-title">' + esc(e.judul) + '</div>' +
          '<div class="ebook-author">' + esc(e.penulis_nama || 'Tanpa penulis') + '</div>' +
          '<div class="ebook-actions">' + actions + '</div>' +
        '</div>' +
        '</div>';
    });
    ebookGrid.innerHTML = html;
    if (typeof lucide !== 'undefined') lucide.createIcons();
  }

  function renderPagination() {
    if (state.total_pages <= 1) { pagination.innerHTML = ''; return; }
    var cur = state.page;
    var html = '<button data-page="' + (cur - 1) + '" ' + (cur <= 1 ? 'disabled' : '') + '><i data-lucide="chevron-left"></i></button>';
    var start = Math.max(1, cur - 2);
    var end = Math.min(state.total_pages, cur + 2);
    if (start > 1) {
      html += '<button data-page="1">1</button>';
      if (start > 2) html += '<span style="padding:0 4px;color:var(--text-muted);">...</span>';
    }
    for (var i = start; i <= end; i++) {
      html += '<button data-page="' + i + '" class="' + (i === cur ? 'active' : '') + '">' + i + '</button>';
    }
    if (end < state.total_pages) {
      if (end < state.total_pages - 1) html += '<span style="padding:0 4px;color:var(--text-muted);">...</span>';
      html += '<button data-page="' + state.total_pages + '">' + state.total_pages + '</button>';
    }
    html += '<button data-page="' + (cur + 1) + '" ' + (cur >= state.total_pages ? 'disabled' : '') + '><i data-lucide="chevron-right"></i></button>';
    pagination.innerHTML = html;
    if (typeof lucide !== 'undefined') lucide.createIcons();
    pagination.querySelectorAll('[data-page]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var p = parseInt(btn.getAttribute('data-page'));
        if (p >= 1 && p <= state.total_pages && p !== state.page) {
          state.page = p; loadEbooks();
          window.scrollTo({ top: 0, behavior: 'smooth' });
        }
      });
    });
  }

  async function loadEbooks() {
    showSkeleton();
    var params = new URLSearchParams();
    params.append('page', state.page);
    params.append('per_page', PER_PAGE);
    if (state.search) params.append('search', state.search);

    try {
      var res = await fetch(API + '/ebooks-list.php?' + params.toString(), { credentials: 'include' });
      var data = await res.json();
      if (!data.success) { showToast(data.message, 'error'); return; }

      state.total = data.data.total;
      state.total_pages = data.data.total_pages;

      renderEbooks(data.data.items);
      renderPagination();
      ebookInfo.innerHTML = 'Menampilkan <strong>' + data.data.total + '</strong> e-book';
    } catch (e) {
      console.error(e);
      showToast('Tidak dapat terhubung ke server', 'error');
    }
  }

  var searchTimer;
  searchInput.addEventListener('input', function () {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(function () {
      state.search = searchInput.value.trim();
      state.page = 1;
      loadEbooks();
    }, 400);
  });

  var btnLogout = document.getElementById('btnLogout');
  if (btnLogout) {
    btnLogout.addEventListener('click', async function () {
      if (!confirm('Yakin ingin logout?')) return;
      try {
        var res = await fetch('/api/auth/member-logout.php', {
          method: 'POST', credentials: 'include'
        });
        var data = await res.json();
        if (data.success) window.location.href = 'login.php';
        else showToast(data.message || 'Logout gagal', 'error');
      } catch (e) { showToast('Tidak dapat terhubung ke server', 'error'); }
    });
  }

  loadEbooks();
})();
</script>
</body>
</html>