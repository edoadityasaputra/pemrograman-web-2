<?php
/**
 * Data User
 * E-Library MIKHB
 */
require_once __DIR__ . '/../../../app/config/database.php';
require_once __DIR__ . '/../../../app/core/Session.php';
require_once __DIR__ . '/../../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$user = Session::user();

$page_title  = 'Data User';
$breadcrumb  = array('Pengguna & Sistem' => '#', 'Data User' => '#');
$active_menu = 'data-user';
$base_url    = '../../';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Data User - E-Library MIKHB</title>
  <link rel="icon" type="image/png" href="<?= $base_url ?>assets/img/mikhb.png">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= $base_url ?>assets/css/main.css">
  <link rel="stylesheet" href="<?= $base_url ?>assets/css/sidebar.css">
  <link rel="stylesheet" href="<?= $base_url ?>assets/css/topbar.css">
  <link rel="stylesheet" href="<?= $base_url ?>assets/css/table.css">

  <style>
    .user-cell {
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .user-avatar {
      width: 38px;
      height: 38px;
      border-radius: 50%;
      background: var(--primary-light);
      color: var(--primary);
      display: grid;
      place-items: center;
      font-weight: 700;
      font-size: 14px;
      flex-shrink: 0;
      overflow: hidden;
    }
    .user-avatar img { width: 100%; height: 100%; object-fit: cover; }
    .user-name { font-weight: 600; }
    .user-username {
      font-size: 11px;
      color: var(--text-muted);
      font-family: monospace;
    }

    .role-badge {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      padding: 3px 10px;
      border-radius: 20px;
      font-size: 11px;
      font-weight: 600;
    }
    .role-admin    { background: #FEF3C7; color: #92400E; }
    .role-petugas  { background: #EFF6FF; color: #1D4ED8; }
    .role-pimpinan { background: #F3E8FF; color: #6B21A8; }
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
          <h1>Data User</h1>
          <p>Kelola pengguna sistem (admin, petugas, pimpinan)</p>
        </div>
        <button class="btn btn-primary" id="btnTambah">
          <i data-lucide="plus"></i> Tambah User
        </button>
      </div>

      <div class="toolbar">
        <div class="toolbar-search">
          <i data-lucide="search"></i>
          <input type="text" id="searchInput" placeholder="Cari nama, username, atau email...">
        </div>
        <div class="toolbar-filter">
          <select class="filter-select" id="filterRole">
            <option value="">Semua Role</option>
            <option value="admin">Admin</option>
            <option value="petugas">Petugas</option>
            <option value="pimpinan">Pimpinan</option>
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

      <div class="table-container">
        <div class="table-header">
          <div class="table-title">Daftar User <span id="totalInfo">-</span></div>
        </div>
        <div class="table-scroll">
          <table class="data-table">
            <thead>
              <tr>
                <th style="width:60px;">No</th>
                <th>User</th>
                <th>Email</th>
                <th style="width:110px;">Role</th>
                <th style="width:100px;">Status</th>
                <th style="width:150px;">Login Terakhir</th>
                <th style="width:180px;text-align:center;">Aksi</th>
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
      <h3 class="modal-title" id="modalTitle">Tambah User</h3>
      <button class="modal-close" data-close="modalForm"><i data-lucide="x"></i></button>
    </div>
    <form id="formUser">
      <div class="modal-body">
        <input type="hidden" id="userId">

        <div class="form-grid">
          <div class="form-group full">
            <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="nama" required>
            <span class="error-text" id="err-nama"></span>
          </div>

          <div class="form-group">
            <label class="form-label">Username <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="username" required placeholder="huruf/angka/underscore">
            <span class="error-text" id="err-username"></span>
          </div>

          <div class="form-group">
            <label class="form-label">Email <span class="text-danger">*</span></label>
            <input type="email" class="form-control" id="email" required>
            <span class="error-text" id="err-email"></span>
          </div>

          <div class="form-group">
            <label class="form-label">Role <span class="text-danger">*</span></label>
            <select class="form-control" id="role" required>
              <option value="petugas">Petugas</option>
              <option value="admin">Admin</option>
              <option value="pimpinan">Pimpinan</option>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label">Status</label>
            <select class="form-control" id="status">
              <option value="aktif">Aktif</option>
              <option value="nonaktif">Nonaktif</option>
            </select>
          </div>

          <div class="form-group full">
            <label class="form-label">Password <span class="text-danger" id="pwReq">*</span></label>
            <input type="password" class="form-control" id="password" placeholder="Minimal 6 karakter">
            <span class="error-text" id="err-password"></span>
            <p class="text-muted" style="font-size:11px;margin-top:4px;" id="pwHint">Wajib diisi untuk user baru</p>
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

<!-- Modal Reset Password -->
<div class="modal-overlay" id="modalReset">
  <div class="modal modal-sm">
    <div class="modal-header">
      <h3 class="modal-title">Reset Password</h3>
      <button class="modal-close" data-close="modalReset"><i data-lucide="x"></i></button>
    </div>
    <form id="formReset">
      <div class="modal-body">
        <input type="hidden" id="resetUserId">
        <p style="font-size:13px;margin-bottom:12px;">
          Reset password untuk: <strong id="resetUserName">-</strong>
        </p>
        <div class="form-group">
          <label class="form-label">Password Baru <span class="text-danger">*</span></label>
          <input type="password" class="form-control" id="new_password" required placeholder="Minimal 6 karakter">
          <span class="error-text" id="err-new_password"></span>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-close="modalReset">Batal</button>
        <button type="submit" class="btn btn-primary" id="btnResetPw">
          <i data-lucide="key"></i> Reset Password
        </button>
      </div>
    </form>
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
        <p style="font-size:14px;color:var(--text);margin-bottom:6px;">Yakin ingin menghapus user ini?</p>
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
<script src="<?= $base_url ?>assets/js/users.js?v=1"></script>

</body>
</html>