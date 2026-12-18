<?php
/**
 * File E-Book
 * E-Library MIKHB
 */
require_once __DIR__ . '/../../../app/config/database.php';
require_once __DIR__ . '/../../../app/core/Session.php';
require_once __DIR__ . '/../../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$user = Session::user();

$page_title  = 'File E-Book';
$breadcrumb  = array('Koleksi Digital' => '#', 'File E-Book' => '#');
$active_menu = 'file-ebook';
$base_url    = '../../';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>File E-Book - E-Library MIKHB</title>
  <link rel="icon" type="image/png" href="<?= $base_url ?>assets/img/mikhb.png">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= $base_url ?>assets/css/main.css">
  <link rel="stylesheet" href="<?= $base_url ?>assets/css/sidebar.css">
  <link rel="stylesheet" href="<?= $base_url ?>assets/css/topbar.css">
  <link rel="stylesheet" href="<?= $base_url ?>assets/css/table.css">

  <style>
    .view-toggle {
      display: inline-flex;
      background: var(--surface-hover);
      border-radius: var(--radius);
      padding: 3px;
      gap: 2px;
    }
    .view-toggle button {
      padding: 6px 10px;
      background: transparent;
      border: none;
      border-radius: var(--radius-sm);
      cursor: pointer;
      color: var(--text-muted);
      display: grid; place-items: center;
      transition: all 0.15s;
    }
    .view-toggle button.active {
      background: var(--surface);
      color: var(--primary);
      box-shadow: 0 1px 3px rgba(0,0,0,0.08);
    }
    .view-toggle button svg { width: 16px; height: 16px; }

    /* Grid View */
    .ebook-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
      gap: 16px;
      padding: 20px;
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
      transform: translateY(-3px);
      box-shadow: var(--shadow-md);
      border-color: var(--primary);
    }
    .ebook-cover {
      width: 100%;
      aspect-ratio: 3/4;
      background: var(--surface-hover);
      display: grid; place-items: center;
      overflow: hidden;
      position: relative;
    }
    .ebook-cover img {
      width: 100%; height: 100%; object-fit: cover;
    }
    .ebook-cover .format-badge {
      position: absolute;
      top: 8px; right: 8px;
      background: rgba(15,23,42,0.85);
      color: #fff;
      padding: 3px 8px;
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
      font-weight: 600;
      font-size: 13px;
      margin-bottom: 4px;
      overflow: hidden;
      text-overflow: ellipsis;
      display: -webkit-box;
      -webkit-line-clamp: 2;
      -webkit-box-orient: vertical;
    }
    .ebook-meta {
      font-size: 11px;
      color: var(--text-muted);
      margin-bottom: 8px;
    }
    .ebook-actions {
      display: flex;
      gap: 4px;
      margin-top: auto;
      padding-top: 8px;
      border-top: 1px solid var(--border);
    }
    .ebook-actions button {
      flex: 1;
      padding: 6px;
      background: var(--surface-hover);
      border: none;
      border-radius: var(--radius-sm);
      color: var(--text-muted);
      cursor: pointer;
      font-size: 11px;
      display: flex; align-items: center; justify-content: center; gap: 4px;
      transition: all 0.15s;
      font-family: inherit;
    }
    .ebook-actions button:hover { background: var(--primary-light); color: var(--primary); }
    .ebook-actions button.danger:hover { background: var(--danger-bg); color: var(--danger); }
    .ebook-actions button svg { width: 13px; height: 13px; }

    /* Upload area */
    .upload-zone {
      border: 2px dashed var(--border);
      border-radius: var(--radius);
      padding: 24px;
      text-align: center;
      cursor: pointer;
      transition: all 0.2s;
      background: var(--surface-hover);
    }
    .upload-zone:hover {
      border-color: var(--primary);
      background: var(--primary-light);
    }
    .upload-zone svg { width: 32px; height: 32px; color: var(--text-light); margin-bottom: 8px; }
    .upload-zone p { font-size: 13px; color: var(--text-muted); }
    .upload-zone strong { color: var(--primary); }
    .upload-file-info {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 12px;
      background: var(--primary-light);
      border-radius: var(--radius);
      margin-top: 8px;
      font-size: 13px;
    }
    .upload-file-info svg { width: 20px; height: 20px; color: var(--primary); flex-shrink: 0; }
    .upload-file-info .filename { flex: 1; font-weight: 600; overflow: hidden; text-overflow: ellipsis; }
    .upload-file-info .filesize { font-size: 11px; color: var(--text-muted); }

    .cover-upload-wrapper { display: flex; gap: 12px; align-items: flex-start; }
    .cover-preview-small {
      width: 80px; height: 110px;
      border: 2px dashed var(--border);
      border-radius: var(--radius);
      display: flex; flex-direction: column;
      align-items: center; justify-content: center; gap: 4px;
      background: var(--surface-hover);
      color: var(--text-light);
      font-size: 10px;
      flex-shrink: 0;
      overflow: hidden;
    }
    .cover-preview-small img { width: 100%; height: 100%; object-fit: cover; }
    .cover-preview-small svg { width: 20px; height: 20px; }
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
          <h1>File E-Book</h1>
          <p>Kelola koleksi file e-book digital</p>
        </div>
        <button class="btn btn-primary" id="btnTambah">
          <i data-lucide="upload"></i> Upload E-Book
        </button>
      </div>

      <!-- Toolbar -->
      <div class="toolbar">
        <div class="toolbar-search">
          <i data-lucide="search"></i>
          <input type="text" id="searchInput" placeholder="Cari judul atau ISBN...">
        </div>
        <div class="toolbar-filter">
          <select class="filter-select" id="filterFormat">
            <option value="">Semua Format</option>
            <option value="pdf">PDF</option>
            <option value="epub">EPUB</option>
            <option value="mobi">MOBI</option>
          </select>
          <select class="filter-select" id="filterStatus">
            <option value="">Semua Status</option>
            <option value="aktif">Aktif</option>
            <option value="nonaktif">Nonaktif</option>
          </select>
          <button class="btn btn-outline btn-sm" id="btnReset">
            <i data-lucide="rotate-ccw"></i> Reset
          </button>
          <div class="view-toggle" style="margin-left:8px;">
            <button id="viewTable" title="Tampilan Tabel"><i data-lucide="list"></i></button>
            <button id="viewGrid" class="active" title="Tampilan Grid"><i data-lucide="grid"></i></button>
          </div>
        </div>
      </div>

      <!-- Table Container -->
      <div class="table-container" id="tableContainer" style="display:none;">
        <div class="table-header">
          <div class="table-title">Daftar E-Book <span id="totalInfo">-</span></div>
        </div>
        <div class="table-scroll">
          <table class="data-table">
            <thead>
              <tr>
                <th style="width:60px;">Cover</th>
                <th>Judul</th>
                <th>Format</th>
                <th>Ukuran</th>
                <th>Tanggal Upload</th>
                <th>Status</th>
                <th style="width:140px;text-align:center;">Aksi</th>
              </tr>
            </thead>
            <tbody id="tableBody"></tbody>
          </table>
        </div>
      </div>

      <!-- Grid Container -->
      <div class="table-container" id="gridContainer">
        <div class="table-header">
          <div class="table-title">Koleksi E-Book <span id="totalInfoGrid">-</span></div>
        </div>
        <div class="ebook-grid" id="ebookGrid"></div>
      </div>

      <!-- Pagination -->
      <div class="table-container" style="margin-top:12px;">
        <div class="pagination" style="border-top:none;">
          <div class="pagination-info" id="paginationInfo">-</div>
          <div class="pagination-controls" id="paginationControls"></div>
        </div>
      </div>

    </div>

    <?php include __DIR__ . '/../components/footer.php'; ?>

  </div>
</div>

<!-- ============================================
     Modal Upload/Edit
     ============================================ -->
<div class="modal-overlay" id="modalForm">
  <div class="modal modal-lg">
    <div class="modal-header">
      <h3 class="modal-title" id="modalTitle">Upload E-Book</h3>
      <button class="modal-close" data-close="modalForm"><i data-lucide="x"></i></button>
    </div>
    <form id="formEbook">
      <div class="modal-body">
        <input type="hidden" id="ebookId">
        <input type="hidden" id="file_url">

        <!-- Preview Cover + Pilih Buku -->
        <div class="form-group full">
          <label class="form-label">Pilih Buku <span class="text-danger">*</span></label>
          <select class="form-control" id="book_id" required>
            <option value="">-- Pilih Buku --</option>
          </select>
          <span class="error-text" id="err-book_id"></span>
        </div>

        <!-- Pilih File -->
        <div class="form-group full">
          <label class="form-label">File E-Book <span class="text-danger">*</span></label>
          <input type="file" id="ebookFile" accept=".pdf,.epub,.mobi" hidden>

          <div class="upload-zone" id="uploadZone" style="display:none;">
            <i data-lucide="upload-cloud"></i>
            <p>Klik untuk pilih file<br><strong>PDF, EPUB, MOBI</strong> — Maks 50MB</p>
          </div>

          <div class="upload-file-info" id="fileInfo" style="display:none;">
            <i data-lucide="file-text"></i>
            <div style="flex:1;min-width:0;">
              <div class="filename" id="fileName">-</div>
              <div class="filesize" id="fileSize">-</div>
            </div>
            <button type="button" class="btn btn-ghost btn-sm" id="btnGantiFile">
              <i data-lucide="refresh-cw"></i> Ganti
            </button>
          </div>

          <span class="error-text" id="err-file_url"></span>
        </div>

        <div class="form-group full">
          <label class="form-label">Deskripsi</label>
          <textarea class="form-control" id="deskripsi" rows="2" placeholder="Catatan tentang file ini..."></textarea>
        </div>

        <div class="form-group">
          <label class="form-label">Status</label>
          <select class="form-control" id="status">
            <option value="aktif">Aktif</option>
            <option value="nonaktif">Nonaktif</option>
          </select>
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
      <h3 class="modal-title">Detail E-Book</h3>
      <button class="modal-close" data-close="modalDetail"><i data-lucide="x"></i></button>
    </div>
    <div class="modal-body" id="detailContent"></div>
    <div class="modal-footer">
      <button type="button" class="btn btn-outline" data-close="modalDetail">Tutup</button>
    </div>
  </div>
</div>

<!-- Modal Delete -->
<div class="modal-overlay" id="modalDelete">
  <div class="modal modal-sm">
    <div class="modal-header">
      <h3 class="modal-title">Konfirmasi Hapus</h3>
      <button class="modal-close" data-close="modalDelete"><i data-lucide="x"></i></button>
    </div>
    <div class="modal-body">
      <div style="text-align:center;padding:8px 0;">
        <div style="width:56px;height:56px;margin:0 auto 16px;background:var(--danger-bg);color:var(--danger);border-radius:50%;display:grid;place-items:center;">
          <i data-lucide="alert-triangle" style="width:28px;height:28px;"></i>
        </div>
        <p style="font-size:14px;color:var(--text);margin-bottom:6px;">Yakin ingin menghapus file e-book ini?</p>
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
<script src="<?= $base_url ?>assets/js/ebooks.js?v=1"></script>

</body>
</html>