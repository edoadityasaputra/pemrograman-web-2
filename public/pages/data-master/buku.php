<?php
/**
 * Data Buku
 * E-Library MIKHB
 */
require_once __DIR__ . '/../../../app/config/database.php';
require_once __DIR__ . '/../../../app/core/Session.php';
require_once __DIR__ . '/../../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$user = Session::user();

$page_title  = 'Data Buku';
$breadcrumb  = array('Data Master' => '#', 'Data Buku' => '#');
$active_menu = 'buku';
$base_url    = '../../';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Data Buku - E-Library MIKHB</title>
  <link rel="icon" type="image/png" href="<?= $base_url ?>assets/img/mikhb.png">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= $base_url ?>assets/css/main.css">
  <link rel="stylesheet" href="<?= $base_url ?>assets/css/sidebar.css">
  <link rel="stylesheet" href="<?= $base_url ?>assets/css/topbar.css">
  <link rel="stylesheet" href="<?= $base_url ?>assets/css/table.css">

  <style>
    .cover-upload-wrapper { display: flex; gap: 16px; align-items: flex-start; }
    .cover-preview {
      width: 110px; height: 150px; border: 2px dashed var(--border);
      border-radius: var(--radius); display: flex; flex-direction: column;
      align-items: center; justify-content: center; gap: 6px;
      background: var(--surface-hover); color: var(--text-light);
      font-size: 11px; flex-shrink: 0; overflow: hidden;
      transition: all 0.2s; position: relative;
    }
    .cover-preview:hover { border-color: var(--primary); background: var(--primary-light); }
    .cover-preview img { width: 100%; height: 100%; object-fit: cover; }
    .cover-preview svg { width: 24px; height: 24px; }
    .cover-preview .cover-loading {
      position: absolute; inset: 0; background: rgba(255,255,255,0.85);
      display: grid; place-items: center; font-size: 11px;
      color: var(--primary); font-weight: 600;
    }
    .cover-upload-info { display: flex; flex-direction: column; gap: 8px; flex: 1; min-width: 0; }
    .cover-upload-actions { display: flex; gap: 6px; flex-wrap: wrap; }
    .cover-hint { font-size: 11px; color: var(--text-muted); line-height: 1.5; }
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
          <h1>Data Buku</h1>
          <p>Kelola koleksi buku perpustakaan</p>
        </div>
        <button class="btn btn-primary" id="btnTambahBuku">
          <i data-lucide="plus"></i> Tambah Buku
        </button>
      </div>

      <div class="toolbar">
        <div class="toolbar-search">
          <i data-lucide="search"></i>
          <input type="text" id="searchInput" placeholder="Cari judul atau ISBN...">
        </div>
        <div class="toolbar-filter">
          <select class="filter-select" id="filterKategori"><option value="">Semua Kategori</option></select>
          <select class="filter-select" id="filterPenulis"><option value="">Semua Penulis</option></select>
          <select class="filter-select" id="filterPenerbit"><option value="">Semua Penerbit</option></select>
          <select class="filter-select" id="filterStatus">
            <option value="">Semua Status</option>
            <option value="tersedia">Tersedia</option>
            <option value="dipinjam">Dipinjam</option>
            <option value="tidak_tersedia">Tidak Tersedia</option>
          </select>
          <button class="btn btn-outline btn-sm" id="btnReset">
            <i data-lucide="rotate-ccw"></i> Reset
          </button>
        </div>
      </div>

      <div class="table-container">
        <div class="table-header">
          <div class="table-title">Daftar Buku <span id="totalInfo">-</span></div>
        </div>
        <div class="table-scroll">
          <table class="data-table">
            <thead>
              <tr>
                <th style="width:60px;">Cover</th>
                <th>Judul Buku</th>
                <th>Kategori</th>
                <th>Penulis</th>
                <th>Penerbit</th>
                <th>Tahun</th>
                <th>Stok</th>
                <th>Status</th>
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

<!-- Modal Form -->
<div class="modal-overlay" id="modalForm">
  <div class="modal modal-lg">
    <div class="modal-header">
      <h3 class="modal-title" id="modalFormTitle">Tambah Buku</h3>
      <button class="modal-close" data-close="modalForm"><i data-lucide="x"></i></button>
    </div>
    <form id="formBuku">
      <div class="modal-body">
        <input type="hidden" id="bookId">

        <div class="form-grid">

          <div class="form-group full">
            <label class="form-label">Cover Buku</label>
            <div class="cover-upload-wrapper">
              <div class="cover-preview" id="coverPreview">
                <i data-lucide="image"></i>
                <span>Belum ada cover</span>
              </div>
              <div class="cover-upload-info">
                <input type="file" id="coverFile" accept="image/jpeg,image/png,image/webp" hidden>
                <input type="hidden" id="cover_url">
                <div class="cover-upload-actions">
                  <label for="coverFile" class="btn btn-outline btn-sm" id="btnPilihCover" style="cursor:pointer;">
                    <i data-lucide="upload"></i> Pilih Cover
                  </label>
                  <button type="button" class="btn btn-ghost btn-sm" id="btnHapusCover" style="display:none;">
                    <i data-lucide="trash-2"></i> Hapus
                  </button>
                </div>
                <p class="cover-hint">
                  Format: <strong>JPG, PNG, WEBP</strong><br>
                  Maks: <strong>2MB</strong> — Rekomendasi: <strong>300×450 px</strong>
                </p>
              </div>
            </div>
          </div>

          <div class="form-group full">
            <label class="form-label">Judul Buku <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="judul" required>
            <span class="error-text" id="err-judul"></span>
          </div>

          <div class="form-group">
            <label class="form-label">ISBN</label>
            <input type="text" class="form-control" id="isbn" placeholder="978-xxx-xxx">
            <span class="error-text" id="err-isbn"></span>
          </div>

          <div class="form-group">
            <label class="form-label">Tahun Terbit</label>
            <input type="number" class="form-control" id="tahun_terbit" min="1900" max="<?= date('Y') + 1 ?>" value="<?= date('Y') ?>">
          </div>

          <div class="form-group">
            <label class="form-label">Kategori <span class="text-danger">*</span></label>
            <select class="form-control" id="kategori_id" required><option value="">-- Pilih Kategori --</option></select>
            <span class="error-text" id="err-kategori_id"></span>
          </div>

          <div class="form-group">
            <label class="form-label">Penulis <span class="text-danger">*</span></label>
            <select class="form-control" id="penulis_id" required><option value="">-- Pilih Penulis --</option></select>
            <span class="error-text" id="err-penulis_id"></span>
          </div>

          <div class="form-group">
            <label class="form-label">Penerbit <span class="text-danger">*</span></label>
            <select class="form-control" id="penerbit_id" required><option value="">-- Pilih Penerbit --</option></select>
            <span class="error-text" id="err-penerbit_id"></span>
          </div>

          <div class="form-group">
            <label class="form-label">Jumlah Halaman</label>
            <input type="number" class="form-control" id="jumlah_halaman" min="0" value="0">
          </div>

          <div class="form-group">
            <label class="form-label">Bahasa</label>
            <input type="text" class="form-control" id="bahasa" value="Indonesia">
          </div>

          <div class="form-group">
            <label class="form-label">Stok <span class="text-danger">*</span></label>
            <input type="number" class="form-control" id="stok" min="0" value="1" required>
          </div>

          <div class="form-group">
            <label class="form-label">Status</label>
            <select class="form-control" id="status">
              <option value="tersedia">Tersedia</option>
              <option value="dipinjam">Dipinjam</option>
              <option value="tidak_tersedia">Tidak Tersedia</option>
            </select>
          </div>

          <div class="form-group full">
            <label class="form-label">Deskripsi</label>
            <textarea class="form-control" id="deskripsi" rows="3"></textarea>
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
      <h3 class="modal-title">Detail Buku</h3>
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
        <p style="font-size:14px;color:var(--text);margin-bottom:6px;">Yakin ingin menghapus buku ini?</p>
        <p style="font-size:13px;color:var(--text-muted);" id="deleteBookTitle">-</p>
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
<script src="<?= $base_url ?>assets/js/books.js?v=10"></script>

</body>
</html>