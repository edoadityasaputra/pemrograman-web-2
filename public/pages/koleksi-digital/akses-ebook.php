<?php
/**
 * Akses E-Book
 * E-Library MIKHB
 */
require_once __DIR__ . '/../../../app/config/database.php';
require_once __DIR__ . '/../../../app/core/Session.php';
require_once __DIR__ . '/../../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$user = Session::user();

$page_title  = 'Akses E-Book';
$breadcrumb  = array('Koleksi Digital' => '#', 'Akses E-Book' => '#');
$active_menu = 'akses-ebook';
$base_url    = '../../';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Akses E-Book - E-Library MIKHB</title>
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
    .summary-icon.info   { background: var(--info-bg);       color: var(--info); }
    .summary-info { flex: 1; min-width: 0; }
    .summary-label { font-size: 11px; color: var(--text-muted); margin-bottom: 2px; }
    .summary-value { font-size: 20px; font-weight: 700; color: var(--text); line-height: 1; }

    /* Toggle Switch */
    .toggle-switch {
      position: relative;
      display: inline-block;
      width: 40px;
      height: 22px;
      flex-shrink: 0;
    }
    .toggle-switch input {
      opacity: 0;
      width: 0;
      height: 0;
    }
    .toggle-slider {
      position: absolute;
      cursor: pointer;
      inset: 0;
      background: #CBD5E1;
      transition: .3s;
      border-radius: 22px;
    }
    .toggle-slider:before {
      content: "";
      position: absolute;
      height: 16px; width: 16px;
      left: 3px; bottom: 3px;
      background: white;
      transition: .3s;
      border-radius: 50%;
      box-shadow: 0 1px 3px rgba(0,0,0,0.2);
    }
    .toggle-switch input:checked + .toggle-slider {
      background: var(--primary);
    }
    .toggle-switch input:checked + .toggle-slider:before {
      transform: translateX(18px);
    }

    .toggle-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 10px 12px;
      background: var(--surface-hover);
      border-radius: var(--radius);
      margin-bottom: 8px;
    }
    .toggle-row-label {
      display: flex;
      flex-direction: column;
    }
    .toggle-row-label strong {
      font-size: 13px;
      font-weight: 600;
      color: var(--text);
    }
    .toggle-row-label span {
      font-size: 11px;
      color: var(--text-muted);
      margin-top: 2px;
    }

    .ebook-preview-mini {
      display: flex;
      gap: 12px;
      padding: 12px;
      background: var(--surface-hover);
      border-radius: var(--radius);
      margin-bottom: 16px;
      align-items: center;
    }
    .ebook-preview-mini img {
      width: 50px; height: 68px;
      object-fit: cover;
      border-radius: 6px;
    }
    .ebook-preview-mini .no-cover {
      width: 50px; height: 68px;
      background: var(--surface);
      border-radius: 6px;
      display: grid; place-items: center;
      color: var(--text-light);
    }
    .ebook-preview-mini .no-cover svg { width: 20px; height: 20px; }

    .jenis-badge {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      padding: 3px 10px;
      border-radius: 20px;
      font-size: 11px;
      font-weight: 600;
    }
    .jenis-publik   { background: #ECFDF5; color: #047857; }
    .jenis-anggota  { background: #EFF6FF; color: #1D4ED8; }
    .jenis-admin    { background: #FEF3C7; color: #92400E; }
    .jenis-terbatas { background: #F3E8FF; color: #6B21A8; }
    .jenis-none     { background: var(--surface-hover); color: var(--text-muted); }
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
          <h1>Akses E-Book</h1>
          <p>Atur siapa yang dapat mengakses koleksi digital</p>
        </div>
      </div>

      <!-- Summary -->
      <div class="summary-grid">
        <div class="summary-card">
          <div class="summary-icon blue"><i data-lucide="file-text"></i></div>
          <div class="summary-info">
            <div class="summary-label">Total E-Book</div>
            <div class="summary-value" id="sumTotal">0</div>
          </div>
        </div>
        <div class="summary-card">
          <div class="summary-icon green"><i data-lucide="globe"></i></div>
          <div class="summary-info">
            <div class="summary-label">Akses Publik</div>
            <div class="summary-value" id="sumPublik">0</div>
          </div>
        </div>
        <div class="summary-card">
          <div class="summary-icon info"><i data-lucide="users"></i></div>
          <div class="summary-info">
            <div class="summary-label">Akses Anggota</div>
            <div class="summary-value" id="sumAnggota">0</div>
          </div>
        </div>
        <div class="summary-card">
          <div class="summary-icon orange"><i data-lucide="shield"></i></div>
          <div class="summary-info">
            <div class="summary-label">Akses Terbatas</div>
            <div class="summary-value" id="sumTerbatas">0</div>
          </div>
        </div>
        <div class="summary-card">
          <div class="summary-icon gray"><i data-lucide="lock"></i></div>
          <div class="summary-info">
            <div class="summary-label">Tanpa Akses</div>
            <div class="summary-value" id="sumTanpa">0</div>
          </div>
        </div>
      </div>

      <!-- Toolbar -->
      <div class="toolbar">
        <div class="toolbar-search">
          <i data-lucide="search"></i>
          <input type="text" id="searchInput" placeholder="Cari judul atau ISBN...">
        </div>
        <div class="toolbar-filter">
          <select class="filter-select" id="filterJenis">
            <option value="">Semua Jenis</option>
            <option value="publik">Publik</option>
            <option value="anggota">Anggota</option>
            <option value="admin">Admin</option>
            <option value="terbatas">Terbatas</option>
          </select>
          <select class="filter-select" id="filterStatus">
            <option value="">Semua Status</option>
            <option value="aktif">Aktif</option>
            <option value="nonaktif">Nonaktif</option>
          </select>
          <button class="btn btn-outline btn-sm" id="btnReset">
            <i data-lucide="rotate-ccw"></i> Reset
          </button>
        </div>
      </div>

      <!-- Table -->
      <div class="table-container">
        <div class="table-header">
          <div class="table-title">Daftar Akses E-Book <span id="totalInfo">-</span></div>
        </div>
        <div class="table-scroll">
          <table class="data-table">
            <thead>
              <tr>
                <th style="width:60px;">Cover</th>
                <th>Judul</th>
                <th style="width:120px;">Jenis Akses</th>
                <th style="width:100px;">Baca Online</th>
                <th style="width:100px;">Download</th>
                <th style="width:100px;">Status</th>
                <th style="width:120px;">Tgl Update</th>
                <th style="width:120px;text-align:center;">Aksi</th>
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
     Modal Atur Akses
     ============================================ -->
<div class="modal-overlay" id="modalForm">
  <div class="modal modal-lg">
    <div class="modal-header">
      <h3 class="modal-title" id="modalTitle">Atur Akses E-Book</h3>
      <button class="modal-close" data-close="modalForm"><i data-lucide="x"></i></button>
    </div>
    <form id="formAccess">
      <div class="modal-body">
        <input type="hidden" id="ebook_id">

        <!-- Preview E-Book -->
        <div class="ebook-preview-mini" id="ebookPreview">
          <div class="no-cover"><i data-lucide="file-text"></i></div>
          <div style="flex:1;min-width:0;">
            <div style="font-weight:600;font-size:14px;" id="pvJudul">-</div>
            <div class="text-muted" style="font-size:11px;" id="pvIsbn">-</div>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Jenis Akses <span class="text-danger">*</span></label>
          <select class="form-control" id="jenis_akses" required>
            <option value="publik">Publik — siapa saja bisa akses</option>
            <option value="anggota">Anggota — hanya anggota terdaftar</option>
            <option value="admin">Admin — hanya admin & petugas</option>
            <option value="terbatas">Terbatas — hanya role tertentu</option>
          </select>
        </div>

        <div class="form-group" id="roleGroup" style="display:none;">
          <label class="form-label">Role yang Diperbolehkan</label>
          <input type="text" class="form-control" id="role_allowed" placeholder="contoh: admin,petugas,pimpinan">
          <p class="text-muted" style="font-size:11px;margin-top:4px;">Pisahkan dengan koma</p>
        </div>

        <div class="toggle-row">
          <div class="toggle-row-label">
            <strong>Baca Online</strong>
            <span>Pengguna dapat membaca langsung di browser</span>
          </div>
          <label class="toggle-switch">
            <input type="checkbox" id="can_read_online" checked>
            <span class="toggle-slider"></span>
          </label>
        </div>

        <div class="toggle-row">
          <div class="toggle-row-label">
            <strong>Download</strong>
            <span>Pengguna dapat mengunduh file e-book</span>
          </div>
          <label class="toggle-switch">
            <input type="checkbox" id="can_download">
            <span class="toggle-slider"></span>
          </label>
        </div>

        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">Tanggal Mulai</label>
            <input type="date" class="form-control" id="tanggal_mulai">
          </div>

          <div class="form-group">
            <label class="form-label">Tanggal Berakhir</label>
            <input type="date" class="form-control" id="tanggal_berakhir">
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Status Akses</label>
          <select class="form-control" id="status">
            <option value="aktif">Aktif</option>
            <option value="nonaktif">Nonaktif</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-close="modalForm">Batal</button>
        <button type="submit" class="btn btn-primary" id="btnSimpan">
          <i data-lucide="save"></i> Simpan Akses
        </button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Delete -->
<div class="modal-overlay" id="modalDelete">
  <div class="modal modal-sm">
    <div class="modal-header">
      <h3 class="modal-title">Hapus Akses</h3>
      <button class="modal-close" data-close="modalDelete"><i data-lucide="x"></i></button>
    </div>
    <div class="modal-body">
      <div style="text-align:center;padding:8px 0;">
        <div style="width:56px;height:56px;margin:0 auto 16px;background:var(--danger-bg);color:var(--danger);border-radius:50%;display:grid;place-items:center;">
          <i data-lucide="alert-triangle" style="width:28px;height:28px;"></i>
        </div>
        <p style="font-size:14px;color:var(--text);margin-bottom:6px;">Hapus pengaturan akses untuk e-book ini?</p>
        <p style="font-size:13px;color:var(--text-muted);" id="deleteTitle">-</p>
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-outline" data-close="modalDelete">Batal</button>
      <button type="button" class="btn btn-danger" id="btnConfirmDelete">
        <i data-lucide="trash-2"></i> Hapus
      </button>
    </div>
  </div>
</div>

<div class="toast-container" id="toastContainer"></div>

<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script>if (typeof lucide !== 'undefined') lucide.createIcons();</script>
<script src="<?= $base_url ?>assets/js/sidebar.js"></script>
<script src="<?= $base_url ?>assets/js/topbar.js"></script>
<script src="<?= $base_url ?>assets/js/ebooks-access.js?v=1"></script>

</body>
</html>