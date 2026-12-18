<?php
/**
 * Katalog Buku — Member Area
 * E-Library MIKHB
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/core/Session.php';

Session::start();

// Cek login member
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
  <title>Katalog Buku - E-Library MIKHB</title>
  <link rel="icon" type="image/png" href="../assets/img/mikhb.png">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="assets/css/member.css">
  <link rel="stylesheet" href="assets/css/member-app.css">

  <style>
    .katalog-toolbar {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius-md);
      padding: 16px;
      margin-bottom: 20px;
      box-shadow: var(--shadow);
    }
    .katalog-search {
      position: relative;
      margin-bottom: 12px;
    }
    .katalog-search input {
      width: 100%;
      padding: 12px 14px 12px 42px;
      font-size: 14px;
      border: 1.5px solid var(--border);
      border-radius: var(--radius);
      font-family: inherit;
      outline: none;
      transition: all 0.15s;
      background: var(--surface);
    }
    .katalog-search input:focus {
      border-color: var(--primary);
      box-shadow: 0 0 0 4px rgba(37,99,235,0.1);
    }
    .katalog-search svg {
      position: absolute;
      left: 14px;
      top: 50%;
      transform: translateY(-50%);
      width: 18px;
      height: 18px;
      color: var(--text-light);
      pointer-events: none;
    }
    .katalog-filters {
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
      align-items: center;
    }
    .katalog-filters select {
      padding: 9px 32px 9px 12px;
      font-size: 13px;
      border: 1.5px solid var(--border);
      border-radius: var(--radius);
      background: var(--surface) url("data:image/svg+xml;charset=utf-8,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%2364748B' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E") no-repeat right 12px center;
      appearance: none;
      font-family: inherit;
      cursor: pointer;
      outline: none;
      color: var(--text);
    }
    .katalog-filters select:focus {
      border-color: var(--primary);
    }
    .katalog-filters button {
      padding: 9px 14px;
      font-size: 13px;
      font-weight: 600;
      border-radius: var(--radius);
      border: none;
      background: var(--surface-hover);
      color: var(--text-muted);
      cursor: pointer;
      font-family: inherit;
      display: flex;
      align-items: center;
      gap: 6px;
    }
    .katalog-filters button:hover {
      background: var(--primary-light);
      color: var(--primary);
    }

    .katalog-info {
      font-size: 13px;
      color: var(--text-muted);
      margin-bottom: 16px;
    }
    .katalog-info strong {
      color: var(--text);
    }

    .book-grid-member {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
      gap: 16px;
      margin-bottom: 24px;
    }

    .book-card-member {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius-md);
      overflow: hidden;
      transition: all 0.2s;
      text-decoration: none;
      color: var(--text);
      display: flex;
      flex-direction: column;
      position: relative;
    }
    .book-card-member:hover {
      transform: translateY(-4px);
      box-shadow: var(--shadow-md);
      border-color: var(--primary);
    }

    .book-card-cover {
      aspect-ratio: 3/4;
      background: var(--surface-hover);
      display: grid;
      place-items: center;
      overflow: hidden;
      position: relative;
    }
    .book-card-cover img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
    .book-card-cover > svg {
      width: 40px;
      height: 40px;
      color: var(--text-light);
    }
    .book-card-status {
      position: absolute;
      top: 8px;
      right: 8px;
      padding: 3px 8px;
      border-radius: 6px;
      font-size: 10px;
      font-weight: 700;
      text-transform: uppercase;
      color: #fff;
    }
    .book-card-status.tersedia { background: var(--success); }
    .book-card-status.dipinjam { background: var(--warning); }
    .book-card-status.habis { background: var(--danger); }

    .book-card-body {
      padding: 12px;
      flex: 1;
      display: flex;
      flex-direction: column;
    }
    .book-card-title {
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
    .book-card-author {
      font-size: 11px;
      color: var(--text-muted);
      margin-bottom: 8px;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }
    .book-card-meta {
      font-size: 11px;
      color: var(--text-muted);
      margin-top: auto;
      padding-top: 8px;
      border-top: 1px solid var(--border);
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .book-card-stok {
      font-weight: 600;
      color: var(--text);
    }

    .pagination-member {
      display: flex;
      justify-content: center;
      align-items: center;
      gap: 4px;
      margin-top: 24px;
      flex-wrap: wrap;
    }
    .pagination-member button {
      min-width: 36px;
      height: 36px;
      padding: 0 10px;
      border: 1.5px solid var(--border);
      border-radius: var(--radius-sm);
      background: var(--surface);
      color: var(--text);
      font-family: inherit;
      font-size: 13px;
      font-weight: 500;
      cursor: pointer;
      transition: all 0.15s;
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }
    .pagination-member button:hover:not(:disabled):not(.active) {
      border-color: var(--primary);
      color: var(--primary);
      background: var(--primary-light);
    }
    .pagination-member button.active {
      background: var(--primary);
      border-color: var(--primary);
      color: #fff;
    }
    .pagination-member button:disabled {
      opacity: 0.4;
      cursor: not-allowed;
    }
    .pagination-member button svg { width: 14px; height: 14px; }

    .skeleton-card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius-md);
      overflow: hidden;
    }
    .skeleton-cover {
      aspect-ratio: 3/4;
      background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%);
      background-size: 200% 100%;
      animation: skeleton 1.5s infinite;
    }
    .skeleton-body {
      padding: 12px;
    }
    .skeleton-line {
      height: 10px;
      border-radius: 4px;
      background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%);
      background-size: 200% 100%;
      animation: skeleton 1.5s infinite;
      margin-bottom: 6px;
    }
    @keyframes skeleton {
      from { background-position: 200% 0; }
      to   { background-position: -200% 0; }
    }

    @media (max-width: 600px) {
      .book-grid-member {
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
      }
      .katalog-filters {
        flex-direction: column;
        align-items: stretch;
      }
      .katalog-filters select,
      .katalog-filters button {
        width: 100%;
      }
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

<!-- Content -->
<main class="member-main">

  <div class="member-welcome">
    <h1>Katalog Buku</h1>
    <p>Temukan buku favoritmu di sini</p>
  </div>

  <!-- Toolbar -->
  <div class="katalog-toolbar">
    <div class="katalog-search">
      <i data-lucide="search"></i>
      <input type="text" id="searchInput" placeholder="Cari judul atau ISBN...">
    </div>

    <div class="katalog-filters">
      <select id="filterKategori">
        <option value="">Semua Kategori</option>
      </select>

      <select id="filterPenulis">
        <option value="">Semua Penulis</option>
      </select>

      <select id="filterStatus">
        <option value="">Semua Status</option>
        <option value="tersedia">Tersedia</option>
        <option value="dipinjam">Dipinjam</option>
      </select>

      <button id="btnReset">
        <i data-lucide="rotate-ccw"></i> Reset
      </button>
    </div>
  </div>

  <!-- Info -->
  <div class="katalog-info" id="katalogInfo">
    Menampilkan <strong>0</strong> buku
  </div>

  <!-- Grid -->
  <div class="book-grid-member" id="bookGrid">
    <!-- skeleton -->
  </div>

  <!-- Pagination -->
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

  var state = {
    page: 1,
    search: '',
    kategori_id: '',
    penulis_id: '',
    status: '',
    total_pages: 1,
    total: 0
  };

  var bookGrid = document.getElementById('bookGrid');
  var pagination = document.getElementById('pagination');
  var katalogInfo = document.getElementById('katalogInfo');
  var searchInput = document.getElementById('searchInput');
  var filterKategori = document.getElementById('filterKategori');
  var filterPenulis = document.getElementById('filterPenulis');
  var filterStatus = document.getElementById('filterStatus');
  var btnReset = document.getElementById('btnReset');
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

  // ===== Skeleton =====
  function showSkeleton() {
    var html = '';
    for (var i = 0; i < 8; i++) {
      html += '<div class="skeleton-card">' +
        '<div class="skeleton-cover"></div>' +
        '<div class="skeleton-body">' +
          '<div class="skeleton-line" style="width:80%;"></div>' +
          '<div class="skeleton-line" style="width:60%;"></div>' +
          '<div class="skeleton-line" style="width:40%;"></div>' +
        '</div>' +
        '</div>';
    }
    bookGrid.innerHTML = html;
  }

  // ===== Render Buku =====
  function renderBooks(items) {
    if (!items.length) {
      bookGrid.innerHTML = '<div style="grid-column:1/-1;">' +
        '<div class="member-empty">' +
        '<i data-lucide="search-x"></i>' +
        '<h3>Tidak ada buku ditemukan</h3>' +
        '<p>Coba ubah kata kunci atau filter</p>' +
        '</div></div>';
      if (typeof lucide !== 'undefined') lucide.createIcons();
      return;
    }

    var html = '';
    items.forEach(function (b) {
      var cover = b.cover_url
        ? '<img src="' + esc(b.cover_url) + '" alt="cover">'
        : '<i data-lucide="book"></i>';

      var statusClass = '';
      var statusLabel = '';
      if (b.stok_tersedia > 0) {
        statusClass = 'tersedia';
        statusLabel = 'Tersedia';
      } else if (b.status === 'dipinjam') {
        statusClass = 'dipinjam';
        statusLabel = 'Dipinjam';
      } else {
        statusClass = 'habis';
        statusLabel = 'Habis';
      }

      html += '<a href="buku-detail.php?id=' + b.id + '" class="book-card-member">' +
        '<div class="book-card-cover">' +
          cover +
          '<span class="book-card-status ' + statusClass + '">' + statusLabel + '</span>' +
        '</div>' +
        '<div class="book-card-body">' +
          '<div class="book-card-title">' + esc(b.judul) + '</div>' +
          '<div class="book-card-author">' + esc(b.penulis_nama || 'Tanpa penulis') + '</div>' +
          '<div class="book-card-meta">' +
            '<span>' + esc(b.tahun_terbit || '-') + '</span>' +
            '<span class="book-card-stok">Stok: ' + (b.stok_tersedia || 0) + '</span>' +
          '</div>' +
        '</div>' +
        '</a>';
    });
    bookGrid.innerHTML = html;
    if (typeof lucide !== 'undefined') lucide.createIcons();
  }

  // ===== Pagination =====
  function renderPagination() {
    if (state.total_pages <= 1) {
      pagination.innerHTML = '';
      return;
    }

    var html = '';
    var cur = state.page;

    html += '<button data-page="' + (cur - 1) + '" ' + (cur <= 1 ? 'disabled' : '') + '>' +
      '<i data-lucide="chevron-left"></i></button>';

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

    html += '<button data-page="' + (cur + 1) + '" ' + (cur >= state.total_pages ? 'disabled' : '') + '>' +
      '<i data-lucide="chevron-right"></i></button>';

    pagination.innerHTML = html;
    if (typeof lucide !== 'undefined') lucide.createIcons();

    pagination.querySelectorAll('[data-page]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var p = parseInt(btn.getAttribute('data-page'));
        if (p >= 1 && p <= state.total_pages && p !== state.page) {
          state.page = p;
          loadBooks();
          window.scrollTo({ top: 0, behavior: 'smooth' });
        }
      });
    });
  }

  // ===== Load =====
  async function loadBooks() {
    showSkeleton();

    var params = new URLSearchParams();
    params.append('page', state.page);
    params.append('per_page', PER_PAGE);
    if (state.search) params.append('search', state.search);
    if (state.kategori_id) params.append('kategori_id', state.kategori_id);
    if (state.penulis_id) params.append('penulis_id', state.penulis_id);
    if (state.status) params.append('status', state.status);

    try {
      var res = await fetch(API + '/books-list.php?' + params.toString(), { credentials: 'include' });
      var data = await res.json();

      if (!data.success) {
        showToast(data.message || 'Gagal memuat', 'error');
        return;
      }

      state.total = data.data.total;
      state.total_pages = data.data.total_pages;

      renderBooks(data.data.items);
      renderPagination();

      katalogInfo.innerHTML = 'Menampilkan <strong>' + data.data.total + '</strong> buku' +
        (state.search ? ' untuk "' + esc(state.search) + '"' : '');
    } catch (e) {
      console.error(e);
      showToast('Tidak dapat terhubung ke server', 'error');
    }
  }

  // ===== Load Options =====
  async function loadOptions() {
    try {
      var res = await fetch(API + '/books-options.php', { credentials: 'include' });
      var data = await res.json();
      if (!data.success) return;

      (data.data.categories || []).forEach(function (c) {
        filterKategori.insertAdjacentHTML('beforeend',
          '<option value="' + c.id + '">' + esc(c.nama) + '</option>');
      });

      (data.data.authors || []).forEach(function (a) {
        filterPenulis.insertAdjacentHTML('beforeend',
          '<option value="' + a.id + '">' + esc(a.nama) + '</option>');
      });
    } catch (e) { console.error(e); }
  }

  // ===== Logout =====
  var btnLogout = document.getElementById('btnLogout');
  if (btnLogout) {
    btnLogout.addEventListener('click', async function () {
      if (!confirm('Yakin ingin logout?')) return;
      try {
        var res = await fetch('/api/auth/member-logout.php', {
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

  // ===== Events =====
  var searchTimer;
  searchInput.addEventListener('input', function () {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(function () {
      state.search = searchInput.value.trim();
      state.page = 1;
      loadBooks();
    }, 400);
  });

  filterKategori.addEventListener('change', function () {
    state.kategori_id = filterKategori.value;
    state.page = 1;
    loadBooks();
  });

  filterPenulis.addEventListener('change', function () {
    state.penulis_id = filterPenulis.value;
    state.page = 1;
    loadBooks();
  });

  filterStatus.addEventListener('change', function () {
    state.status = filterStatus.value;
    state.page = 1;
    loadBooks();
  });

  btnReset.addEventListener('click', function () {
    searchInput.value = '';
    filterKategori.value = '';
    filterPenulis.value = '';
    filterStatus.value = '';
    state.search = '';
    state.kategori_id = '';
    state.penulis_id = '';
    state.status = '';
    state.page = 1;
    loadBooks();
  });

  // ===== Init =====
  loadOptions().then(loadBooks);

})();
</script>

</body>
</html>