<?php
/**
 * Pengembalian
 * E-Library MIKHB
 */
require_once __DIR__ . '/../../../app/config/database.php';
require_once __DIR__ . '/../../../app/core/Session.php';
require_once __DIR__ . '/../../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$user = Session::user();

$page_title  = 'Pengembalian';
$breadcrumb  = array('Transaksi' => '#', 'Pengembalian' => '#');
$active_menu = 'pengembalian';
$base_url    = '../../';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pengembalian - E-Library MIKHB</title>
  <link rel="icon" type="image/png" href="<?= $base_url ?>assets/img/mikhb.png">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= $base_url ?>assets/css/main.css">
  <link rel="stylesheet" href="<?= $base_url ?>assets/css/sidebar.css">
  <link rel="stylesheet" href="<?= $base_url ?>assets/css/topbar.css">
  <link rel="stylesheet" href="<?= $base_url ?>assets/css/table.css">

  <style>
    .summary-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
      gap: 12px;
      margin-bottom: 20px;
    }
    .summary-card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius-md);
      padding: 16px;
      display: flex; align-items: center; gap: 12px;
      box-shadow: var(--shadow);
    }
    .summary-icon {
      width: 42px; height: 42px;
      border-radius: var(--radius-md);
      display: grid; place-items: center;
      flex-shrink: 0;
    }
    .summary-icon svg { width: 20px; height: 20px; }
    .summary-icon.blue   { background: var(--primary-light); color: var(--primary); }
    .summary-icon.green  { background: var(--success-bg);    color: var(--success); }
    .summary-icon.orange { background: var(--warning-bg);    color: var(--warning); }
    .summary-icon.red    { background: var(--danger-bg);     color: var(--danger); }
    .summary-info { flex: 1; min-width: 0; }
    .summary-label { font-size: 11px; color: var(--text-muted); margin-bottom: 2px; }
    .summary-value { font-size: 20px; font-weight: 700; color: var(--text); line-height: 1; }

    .loan-search-result {
      border: 1px solid var(--border);
      border-radius: var(--radius);
      max-height: 300px;
      overflow-y: auto;
    }
    .loan-item {
      padding: 12px 14px;
      border-bottom: 1px solid var(--border);
      cursor: pointer;
      transition: background 0.15s;
    }
    .loan-item:last-child { border-bottom: none; }
    .loan-item:hover { background: var(--surface-hover); }
    .loan-item.selected { background: var(--primary-light); }
    .loan-item-kode {
      font-family: monospace;
      font-size: 12px;
      color: var(--primary);
      font-weight: 600;
    }
    .loan-item-nama {
      font-size: 14px;
      font-weight: 600;
      margin: 2px 0;
    }
    .loan-item-info {
      font-size: 11px;
      color: var(--text-muted);
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
    }
    .loan-item-denda {
      font-size: 12px;
      font-weight: 700;
      color: var(--danger);
      margin-top: 4px;
    }
  </style>
</head>
<body>

<div class="app-layout">

  <?php include __DIR__ . '/../components/sidebar.php'; ?>

  <div class="app-main">

    <?php include __DIR__ . '/../components/topbar.php'; ?>

    <div class="app-content">

      <div class="page-header">
        <div>
          <h1>Pengembalian</h1>
          <p>Kelola pengembalian buku perpustakaan</p>
        </div>
        <button class="btn btn-primary" id="btnProses">
          <i data-lucide="rotate-ccw"></i> Proses Pengembalian
        </button>
      </div>

      <!-- Summary -->
      <div class="summary-grid">
        <div class="summary-card">
          <div class="summary-icon blue"><i data-lucide="calendar-check"></i></div>
          <div class="summary-info">
            <div class="summary-label">Pengembalian Hari Ini</div>
            <div class="summary-value" id="sumHariIni">0</div>
          </div>
        </div>
        <div class="summary-card">
          <div class="summary-icon orange"><i data-lucide="clock"></i></div>
          <div class="summary-info">
            <div class="summary-label">Terlambat</div>
            <div class="summary-value" id="sumTerlambat">0</div>
          </div>
        </div>
        <div class="summary-card">
          <div class="summary-icon red"><i data-lucide="wallet"></i></div>
          <div class="summary-info">
            <div class="summary-label">Total Denda</div>
            <div class="summary-value" id="sumDenda" style="font-size:16px;">Rp 0</div>
          </div>
        </div>
        <div class="summary-card">
          <div class="summary-icon green"><i data-lucide="alert-circle"></i></div>
          <div class="summary-info">
            <div class="summary-label">Buku Rusak/Hilang</div>
            <div class="summary-value" id="sumRusak">0</div>
          </div>
        </div>
      </div>

      <!-- Toolbar -->
      <div class="toolbar">
        <div class="toolbar-search">
          <i data-lucide="search"></i>
          <input type="text" id="searchInput" placeholder="Cari kode transaksi atau nama anggota...">
        </div>
        <div class="toolbar-filter">
          <input type="date" class="filter-select" id="filterDari" title="Dari">
          <input type="date" class="filter-select" id="filterSampai" title="Sampai">
          <select class="filter-select" id="filterKondisi">
            <option value="">Semua Kondisi</option>
            <option value="baik">Baik</option>
            <option value="rusak">Rusak</option>
            <option value="hilang">Hilang</option>
          </select>
          <button class="btn btn-outline btn-sm" id="btnReset">
            <i data-lucide="rotate-ccw"></i> Reset
          </button>
        </div>
      </div>

      <!-- Table -->
      <div class="table-container">
        <div class="table-header">
          <div class="table-title">Riwayat Pengembalian <span id="totalInfo">-</span></div>
        </div>
        <div class="table-scroll">
          <table class="data-table">
            <thead>
              <tr>
                <th>Kode Pinjam</th>
                <th>Anggota</th>
                <th>Buku</th>
                <th>Tgl Kembali</th>
                <th>Terlambat</th>
                <th>Denda</th>
                <th>Kondisi</th>
                <th style="width:80px;text-align:center;">Aksi</th>
              </tr>
            </thead>
            <tbody id="tableBody"></tbody>
          </table>
        </div>
        <div class="pagination">
          <div class="pagination-info" id="paginationInfo">-</div>
          <div class="pagination-controls" id="paginationControls"></div>
        </div>
      </div>

    </div>

    <?php include __DIR__ . '/../components/footer.php'; ?>

  </div>
</div>

<!-- ============================================
     Modal Proses Pengembalian
     ============================================ -->
<div class="modal-overlay" id="modalProses">
  <div class="modal modal-lg">
    <div class="modal-header">
      <h3 class="modal-title">Proses Pengembalian</h3>
      <button class="modal-close" data-close="modalProses"><i data-lucide="x"></i></button>
    </div>
    <div class="modal-body">

      <!-- Step 1: Cari transaksi -->
      <div id="stepCari">
        <label class="form-label">Cari Transaksi Peminjaman</label>
        <div class="toolbar-search" style="margin-bottom:12px;">
          <i data-lucide="search"></i>
          <input type="text" id="loanSearch" placeholder="Ketik kode transaksi / nama anggota / nomor anggota...">
        </div>
        <div class="loan-search-result" id="loanSearchResult">
          <div class="empty-state" style="padding:24px;">
            <p class="text-muted">Ketik untuk mencari transaksi yang belum dikembalikan</p>
          </div>
        </div>
      </div>

      <!-- Step 2: Detail transaksi terpilih -->
      <div id="stepDetail" style="display:none;">

        <button type="button" class="btn btn-ghost btn-sm" id="btnGantiTransaksi" style="margin-bottom:12px;">
          <i data-lucide="arrow-left"></i> Ganti Transaksi
        </button>

        <div class="card" style="margin-bottom:16px;">
          <div class="card-body">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;font-size:13px;">
              <div><span class="text-muted">Kode:</span> <strong id="dtKode">-</strong></div>
              <div><span class="text-muted">Anggota:</span> <strong id="dtNama">-</strong></div>
              <div><span class="text-muted">Tgl Pinjam:</span> <strong id="dtTglPinjam">-</strong></div>
              <div><span class="text-muted">Jatuh Tempo:</span> <strong id="dtJatuhTempo">-</strong></div>
            </div>
          </div>
        </div>

        <div style="font-size:12px;font-weight:600;color:var(--text-muted);text-transform:uppercase;margin-bottom:8px;">Buku yang Dipinjam</div>
        <div id="dtItems" style="margin-bottom:16px;"></div>

        <div class="form-grid">
          <div class="form-group full">
            <label class="form-label">Tanggal Kembali</label>
            <input type="date" class="form-control" id="dtTglKembali" value="<?= date('Y-m-d') ?>" readonly style="background:var(--surface-hover);">
          </div>

          <div class="form-group">
            <label class="form-label">Hari Terlambat</label>
            <input type="text" class="form-control" id="dtHariTerlambat" readonly style="background:var(--surface-hover);">
          </div>

          <div class="form-group">
            <label class="form-label">Denda</label>
            <input type="text" class="form-control" id="dtDenda" readonly style="background:var(--surface-hover);color:var(--danger);font-weight:700;">
          </div>

          <div class="form-group full">
            <label class="form-label">Kondisi Buku <span class="text-danger">*</span></label>
            <select class="form-control" id="dtKondisi">
              <option value="baik">Baik</option>
              <option value="rusak">Rusak</option>
              <option value="hilang">Hilang</option>
            </select>
          </div>
        </div>

      </div>

    </div>
    <div class="modal-footer" id="modalFooter" style="display:none;">
      <button type="button" class="btn btn-outline" data-close="modalProses">Batal</button>
      <button type="button" class="btn btn-primary" id="btnProsesFinal">
        <i data-lucide="check"></i> Proses Pengembalian
      </button>
    </div>
  </div>
</div>

<!-- Modal Detail Pengembalian -->
<div class="modal-overlay" id="modalDetail">
  <div class="modal">
    <div class="modal-header">
      <h3 class="modal-title">Detail Pengembalian</h3>
      <button class="modal-close" data-close="modalDetail"><i data-lucide="x"></i></button>
    </div>
    <div class="modal-body" id="detailContent"></div>
    <div class="modal-footer">
      <button type="button" class="btn btn-outline" data-close="modalDetail">Tutup</button>
    </div>
  </div>
</div>

<div class="toast-container" id="toastContainer"></div>

<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script>if (typeof lucide !== 'undefined') lucide.createIcons();</script>
<script src="<?= $base_url ?>assets/js/sidebar.js"></script>
<script src="<?= $base_url ?>assets/js/topbar.js"></script>
<script src="<?= $base_url ?>assets/js/returns.js?v=5"></script>

</body>
</html>