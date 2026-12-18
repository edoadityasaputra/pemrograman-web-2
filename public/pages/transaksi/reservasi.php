<?php
/**
 * Reservasi
 * E-Library MIKHB
 */
require_once __DIR__ . '/../../../app/config/database.php';
require_once __DIR__ . '/../../../app/core/Session.php';
require_once __DIR__ . '/../../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$user = Session::user();

$page_title  = 'Reservasi';
$breadcrumb  = array('Transaksi' => '#', 'Reservasi' => '#');
$active_menu = 'reservasi';
$base_url    = '../../';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reservasi - E-Library MIKHB</title>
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
    .summary-icon.gray   { background: var(--surface-hover); color: var(--text-muted); }
    .summary-info { flex: 1; min-width: 0; }
    .summary-label { font-size: 11px; color: var(--text-muted); margin-bottom: 2px; }
    .summary-value { font-size: 20px; font-weight: 700; color: var(--text); line-height: 1; }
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
          <h1>Reservasi</h1>
          <p>Kelola reservasi buku perpustakaan</p>
        </div>
        <button class="btn btn-primary" id="btnTambah">
          <i data-lucide="plus"></i> Reservasi Baru
        </button>
      </div>

      <!-- Summary -->
      <div class="summary-grid">
        <div class="summary-card">
          <div class="summary-icon orange"><i data-lucide="clock"></i></div>
          <div class="summary-info">
            <div class="summary-label">Menunggu</div>
            <div class="summary-value" id="sumMenunggu">0</div>
          </div>
        </div>
        <div class="summary-card">
          <div class="summary-icon green"><i data-lucide="check-circle"></i></div>
          <div class="summary-info">
            <div class="summary-label">Disetujui</div>
            <div class="summary-value" id="sumDisetujui">0</div>
          </div>
        </div>
        <div class="summary-card">
          <div class="summary-icon red"><i data-lucide="x-circle"></i></div>
          <div class="summary-info">
            <div class="summary-label">Ditolak</div>
            <div class="summary-value" id="sumDitolak">0</div>
          </div>
        </div>
        <div class="summary-card">
          <div class="summary-icon blue"><i data-lucide="check-check"></i></div>
          <div class="summary-info">
            <div class="summary-label">Selesai</div>
            <div class="summary-value" id="sumSelesai">0</div>
          </div>
        </div>
        <div class="summary-card">
          <div class="summary-icon gray"><i data-lucide="calendar-x"></i></div>
          <div class="summary-info">
            <div class="summary-label">Kadaluarsa</div>
            <div class="summary-value" id="sumKadaluarsa">0</div>
          </div>
        </div>
      </div>

      <!-- Toolbar -->
      <div class="toolbar">
        <div class="toolbar-search">
          <i data-lucide="search"></i>
          <input type="text" id="searchInput" placeholder="Cari kode reservasi, anggota, atau buku...">
        </div>
        <div class="toolbar-filter">
          <select class="filter-select" id="filterStatus">
            <option value="">Semua Status</option>
            <option value="menunggu">Menunggu</option>
            <option value="disetujui">Disetujui</option>
            <option value="ditolak">Ditolak</option>
            <option value="selesai">Selesai</option>
            <option value="kadaluarsa">Kadaluarsa</option>
          </select>
          <button class="btn btn-outline btn-sm" id="btnReset">
            <i data-lucide="rotate-ccw"></i> Reset
          </button>
        </div>
      </div>

      <!-- Table -->
      <div class="table-container">
        <div class="table-header">
          <div class="table-title">Daftar Reservasi <span id="totalInfo">-</span></div>
        </div>
        <div class="table-scroll">
          <table class="data-table">
            <thead>
              <tr>
                <th>Kode</th>
                <th>Anggota</th>
                <th>Buku</th>
                <th>Tgl Reservasi</th>
                <th>Batas Ambil</th>
                <th>Status</th>
                <th style="width:160px;text-align:center;">Aksi</th>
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

<!-- Modal Form Reservasi -->
<div class="modal-overlay" id="modalForm">
  <div class="modal">
    <div class="modal-header">
      <h3 class="modal-title">Reservasi Baru</h3>
      <button class="modal-close" data-close="modalForm"><i data-lucide="x"></i></button>
    </div>
    <form id="formReservasi">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Anggota <span class="text-danger">*</span></label>
          <select class="form-control" id="member_id" required>
            <option value="">-- Pilih Anggota --</option>
          </select>
          <span class="error-text" id="err-member_id"></span>
        </div>

        <div class="form-group">
          <label class="form-label">Buku <span class="text-danger">*</span></label>
          <select class="form-control" id="book_id" required>
            <option value="">-- Pilih Buku --</option>
          </select>
          <span class="error-text" id="err-book_id"></span>
        </div>

        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">Tanggal Reservasi</label>
            <input type="date" class="form-control" id="tanggal_reservasi" value="<?= date('Y-m-d') ?>">
          </div>

          <div class="form-group">
            <label class="form-label">Batas Pengambilan</label>
            <input type="date" class="form-control" id="batas_pengambilan" value="<?= date('Y-m-d', strtotime('+3 days')) ?>">
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-close="modalForm">Batal</button>
        <button type="submit" class="btn btn-primary" id="btnSimpan">
          <i data-lucide="save"></i> Simpan
        </button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Detail -->
<div class="modal-overlay" id="modalDetail">
  <div class="modal">
    <div class="modal-header">
      <h3 class="modal-title">Detail Reservasi</h3>
      <button class="modal-close" data-close="modalDetail"><i data-lucide="x"></i></button>
    </div>
    <div class="modal-body" id="detailContent"></div>
    <div class="modal-footer">
      <button type="button" class="btn btn-outline" data-close="modalDetail">Tutup</button>
    </div>
  </div>
</div>

<!-- Modal Konfirmasi -->
<div class="modal-overlay" id="modalConfirm">
  <div class="modal modal-sm">
    <div class="modal-header">
      <h3 class="modal-title" id="confirmTitle">Konfirmasi</h3>
      <button class="modal-close" data-close="modalConfirm"><i data-lucide="x"></i></button>
    </div>
    <div class="modal-body">
      <div style="text-align:center;padding:8px 0;">
        <div style="width:56px;height:56px;margin:0 auto 16px;background:var(--warning-bg);color:var(--warning);border-radius:50%;display:grid;place-items:center;">
          <i data-lucide="alert-triangle" style="width:28px;height:28px;"></i>
        </div>
        <p style="font-size:14px;color:var(--text);" id="confirmMessage">Yakin?</p>
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-outline" data-close="modalConfirm">Batal</button>
      <button type="button" class="btn btn-primary" id="btnConfirmAction">Ya, Lanjutkan</button>
    </div>
  </div>
</div>

<div class="toast-container" id="toastContainer"></div>

<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script>if (typeof lucide !== 'undefined') lucide.createIcons();</script>
<script src="<?= $base_url ?>assets/js/sidebar.js"></script>
<script src="<?= $base_url ?>assets/js/topbar.js"></script>
<script src="<?= $base_url ?>assets/js/reservations.js?v=1"></script>

</body>
</html>