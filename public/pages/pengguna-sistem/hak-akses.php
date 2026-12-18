<?php
/**
 * Hak Akses
 * E-Library MIKHB
 */
require_once __DIR__ . '/../../../app/config/database.php';
require_once __DIR__ . '/../../../app/core/Session.php';
require_once __DIR__ . '/../../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$user = Session::user();

$page_title  = 'Hak Akses';
$breadcrumb  = array('Pengguna & Sistem' => '#', 'Hak Akses' => '#');
$active_menu = 'hak-akses';
$base_url    = '../../';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Hak Akses - E-Library MIKHB</title>
  <link rel="icon" type="image/png" href="<?= $base_url ?>assets/img/mikhb.png">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= $base_url ?>assets/css/main.css">
  <link rel="stylesheet" href="<?= $base_url ?>assets/css/sidebar.css">
  <link rel="stylesheet" href="<?= $base_url ?>assets/css/topbar.css">
  <link rel="stylesheet" href="<?= $base_url ?>assets/css/table.css">

  <style>
    .perm-info {
      background: var(--info-bg);
      border-left: 4px solid var(--info);
      border-radius: var(--radius);
      padding: 12px 16px;
      margin-bottom: 16px;
      font-size: 13px;
      color: #0E7490;
      display: flex;
      align-items: flex-start;
      gap: 10px;
    }
    .perm-info svg { width: 18px; height: 18px; flex-shrink: 0; margin-top: 2px; }

    .role-tabs {
      display: flex;
      gap: 6px;
      margin-bottom: 16px;
      flex-wrap: wrap;
      border-bottom: 1px solid var(--border);
    }
    .role-tab {
      padding: 10px 18px;
      background: transparent;
      border: none;
      border-bottom: 2px solid transparent;
      color: var(--text-muted);
      font-family: inherit;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 8px;
      transition: all 0.15s;
      margin-bottom: -1px;
    }
    .role-tab:hover { color: var(--text); }
    .role-tab.active {
      color: var(--primary);
      border-bottom-color: var(--primary);
    }
    .role-tab svg { width: 16px; height: 16px; }
    .role-tab .count {
      background: var(--surface-hover);
      color: var(--text-muted);
      font-size: 10px;
      padding: 2px 7px;
      border-radius: 10px;
      font-weight: 700;
    }
    .role-tab.active .count {
      background: var(--primary-light);
      color: var(--primary);
    }

    .perm-table {
      width: 100%;
      border-collapse: separate;
      border-spacing: 0;
      font-size: 13px;
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius-md);
      overflow: hidden;
    }
    .perm-table thead th {
      background: var(--surface-hover);
      padding: 12px 12px;
      text-align: center;
      font-weight: 600;
      font-size: 11px;
      color: var(--text-muted);
      text-transform: uppercase;
      letter-spacing: 0.5px;
      border-bottom: 1px solid var(--border);
    }
    .perm-table thead th:first-child {
      text-align: left;
      padding-left: 20px;
    }
    .perm-table tbody td {
      padding: 10px 12px;
      border-bottom: 1px solid var(--border);
      text-align: center;
      vertical-align: middle;
    }
    .perm-table tbody tr:last-child td { border-bottom: none; }
    .perm-table tbody tr:hover { background: var(--surface-hover); }
    .perm-table tbody td:first-child {
      text-align: left;
      padding-left: 20px;
      font-weight: 500;
      color: var(--text);
    }

    .perm-checkbox {
      width: 18px;
      height: 18px;
      accent-color: var(--primary);
      cursor: pointer;
      vertical-align: middle;
    }

    .perm-checkbox:disabled {
      cursor: not-allowed;
      opacity: 0.6;
    }

    .perm-checkbox-wrap {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 32px;
      height: 32px;
      border-radius: var(--radius-sm);
      transition: background 0.15s;
    }
    .perm-checkbox-wrap:hover {
      background: var(--primary-light);
    }

    .perm-actions {
      display: flex;
      gap: 8px;
      justify-content: flex-end;
      margin-top: 16px;
      flex-wrap: wrap;
    }

    .perm-legend {
      display: flex;
      gap: 16px;
      font-size: 11px;
      color: var(--text-muted);
      margin-bottom: 12px;
      flex-wrap: wrap;
    }
    .perm-legend-item {
      display: flex;
      align-items: center;
      gap: 6px;
    }
    .perm-legend-box {
      width: 14px;
      height: 14px;
      border-radius: 4px;
      border: 1.5px solid var(--border-dark);
    }
    .perm-legend-box.checked {
      background: var(--primary);
      border-color: var(--primary);
    }

    @media (max-width: 768px) {
      .perm-table { font-size: 12px; }
      .perm-table thead th, .perm-table tbody td { padding: 8px 6px; }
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
          <h1>Hak Akses</h1>
          <p>Atur permission per role pengguna</p>
        </div>
      </div>

      <div class="perm-info">
        <i data-lucide="info"></i>
        <div>
          Centang aksi yang diizinkan untuk setiap role. Admin selalu punya akses penuh ke semua modul.
          Perubahan langsung berlaku setelah disimpan.
        </div>
      </div>

      <div class="perm-legend">
        <div class="perm-legend-item">
          <div class="perm-legend-box checked"></div>
          <span>Diizinkan</span>
        </div>
        <div class="perm-legend-item">
          <div class="perm-legend-box"></div>
          <span>Tidak diizinkan</span>
        </div>
      </div>

      <!-- Role Tabs -->
      <div class="role-tabs">
        <button class="role-tab active" data-role="admin">
          <i data-lucide="shield-check"></i> Admin
        </button>
        <button class="role-tab" data-role="petugas">
          <i data-lucide="user-cog"></i> Petugas
        </button>
        <button class="role-tab" data-role="pimpinan">
          <i data-lucide="briefcase"></i> Pimpinan
        </button>
      </div>

      <!-- Table -->
      <div class="table-container">
        <div class="table-scroll">
          <table class="perm-table">
            <thead>
              <tr>
                <th style="width:220px;">Modul</th>
                <th style="width:90px;">Lihat</th>
                <th style="width:90px;">Tambah</th>
                <th style="width:90px;">Edit</th>
                <th style="width:90px;">Hapus</th>
                <th style="width:90px;">Export</th>
              </tr>
            </thead>
            <tbody id="permBody">
              <tr><td colspan="6"><div class="empty-state" style="padding:20px;"><p class="text-muted">Memuat...</p></div></td></tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Actions -->
      <div class="perm-actions">
        <button class="btn btn-outline" id="btnReset">
          <i data-lucide="rotate-ccw"></i> Reset ke Default
        </button>
        <button class="btn btn-primary" id="btnSimpan">
          <i data-lucide="save"></i> Simpan Perubahan
        </button>
      </div>

    </div>

    <?php include __DIR__ . '/../components/footer.php'; ?>

  </div>
</div>

<!-- Modal Confirm -->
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
      <button type="button" class="btn btn-danger" id="btnConfirmAction">Ya, Lanjutkan</button>
    </div>
  </div>
</div>

<div class="toast-container" id="toastContainer"></div>

<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script>if (typeof lucide !== 'undefined') lucide.createIcons();</script>
<script src="<?= $base_url ?>assets/js/sidebar.js"></script>
<script src="<?= $base_url ?>assets/js/topbar.js"></script>
<script>
(function () {
  'use strict';

  var API = '/api/permissions';
  var permBody = document.getElementById('permBody');
  var toastContainer = document.getElementById('toastContainer');
  var currentRole = 'admin';
  var allData = null;
  var allModules = null;

  function esc(s) {
    if (s === null || s === undefined) return '';
    return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }

  function showToast(message, type) {
    type = type || 'success';
    var el = document.createElement('div');
    el.className = 'toast-item ' + type;
    var icon = type === 'success' ? 'check-circle' : type === 'error' ? 'x-circle' : 'alert-circle';
    el.innerHTML = '<i data-lucide="' + icon + '"></i><span>' + message + '</span>';
    toastContainer.appendChild(el);
    if (typeof lucide !== 'undefined') lucide.createIcons();
    setTimeout(function () {
      el.style.opacity = '0';
      el.style.transform = 'translateX(100%)';
      setTimeout(function () { el.remove(); }, 300);
    }, 3000);
  }

  function openModal(id) {
    var el = document.getElementById(id);
    if (el) el.classList.add('is-open');
    document.body.style.overflow = 'hidden';
  }
  function closeModal(id) {
    var el = document.getElementById(id);
    if (el) el.classList.remove('is-open');
    document.body.style.overflow = '';
  }

  document.querySelectorAll('[data-close]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      closeModal(btn.getAttribute('data-close'));
    });
  });
  document.querySelectorAll('.modal-overlay').forEach(function (ov) {
    ov.addEventListener('click', function (e) {
      if (e.target === ov) closeModal(ov.id);
    });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      document.querySelectorAll('.modal-overlay.is-open').forEach(function (m) {
        closeModal(m.id);
      });
    }
  });

  // ===== Render Matriks =====
  function renderMatrix() {
    if (!allData || !allModules) return;

    var role = currentRole;
    var roleData = allData[role] || {};
    var isAdmin = role === 'admin';

    var html = '';
    Object.keys(allModules).forEach(function (mod) {
      var label = allModules[mod];
      var perm = roleData[mod] || { can_view: 0, can_create: 0, can_edit: 0, can_delete: 0, can_export: 0 };

      var check = function (field, value) {
        return '<label class="perm-checkbox-wrap">' +
          '<input type="checkbox" class="perm-checkbox" ' +
            'data-role="' + role + '" data-modul="' + mod + '" data-field="' + field + '" ' +
            (value ? 'checked' : '') +
            (isAdmin ? ' disabled' : '') +
            '>' +
          '</label>';
      };

      html += '<tr data-modul="' + mod + '">' +
        '<td>' + esc(label) + '</td>' +
        '<td>' + check('can_view', perm.can_view) + '</td>' +
        '<td>' + check('can_create', perm.can_create) + '</td>' +
        '<td>' + check('can_edit', perm.can_edit) + '</td>' +
        '<td>' + check('can_delete', perm.can_delete) + '</td>' +
        '<td>' + check('can_export', perm.can_export) + '</td>' +
        '</tr>';
    });

    permBody.innerHTML = html;

    // Simpan perubahan ke allData saat checkbox diubah
    permBody.querySelectorAll('.perm-checkbox').forEach(function (cb) {
      cb.addEventListener('change', function () {
        var r = cb.getAttribute('data-role');
        var m = cb.getAttribute('data-modul');
        var f = cb.getAttribute('data-field');
        var v = cb.checked ? 1 : 0;

        if (!allData[r]) allData[r] = {};
        if (!allData[r][m]) allData[r][m] = { can_view: 0, can_create: 0, can_edit: 0, can_delete: 0, can_export: 0 };
        allData[r][m][f] = v;
      });
    });

    if (typeof lucide !== 'undefined') lucide.createIcons();
  }

  // ===== Load Data =====
  async function loadData() {
    permBody.innerHTML = '<tr><td colspan="6"><div class="empty-state" style="padding:20px;"><p class="text-muted">Memuat...</p></div></td></tr>';

    try {
      var res = await fetch(API + '/list.php', { credentials: 'include' });
      var data = await res.json();
      if (!data.success) { showToast(data.message, 'error'); return; }

      allModules = data.data.modules;
      allData = data.data.data;

      renderMatrix();
    } catch (e) {
      console.error(e);
      showToast('Tidak dapat terhubung ke server', 'error');
    }
  }

  // ===== Tab Switching =====
  document.querySelectorAll('.role-tab').forEach(function (tab) {
    tab.addEventListener('click', function () {
      document.querySelectorAll('.role-tab').forEach(function (t) { t.classList.remove('active'); });
      tab.classList.add('active');
      currentRole = tab.getAttribute('data-role');
      renderMatrix();
    });
  });

  // ===== Save =====
  document.getElementById('btnSimpan').addEventListener('click', function () {
    // Kumpulkan semua permission
    var permissions = [];
    Object.keys(allData).forEach(function (role) {
      Object.keys(allData[role]).forEach(function (mod) {
        var p = allData[role][mod];
        permissions.push({
          role: role,
          modul: mod,
          can_view: p.can_view,
          can_create: p.can_create,
          can_edit: p.can_edit,
          can_delete: p.can_delete,
          can_export: p.can_export
        });
      });
    });

    if (!permissions.length) {
      showToast('Tidak ada data untuk disimpan', 'warning');
      return;
    }

    document.getElementById('confirmTitle').textContent = 'Simpan Perubahan';
    document.getElementById('confirmMessage').textContent = 'Simpan ' + permissions.length + ' pengaturan hak akses?';

    // Set action
    var btnAction = document.getElementById('btnConfirmAction');
    var newBtn = btnAction.cloneNode(true);
    btnAction.parentNode.replaceChild(newBtn, btnAction);

    newBtn.addEventListener('click', async function () {
      newBtn.disabled = true;
      try {
        var res = await fetch(API + '/update.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          credentials: 'include',
          body: JSON.stringify({ permissions: permissions })
        });
        var data = await res.json();
        if (data.success) {
          showToast(data.message, 'success');
          closeModal('modalConfirm');
          loadData();
        } else {
          showToast(data.message || 'Gagal menyimpan', 'error');
        }
      } catch (err) {
        console.error(err);
        showToast('Tidak dapat terhubung ke server', 'error');
      } finally {
        newBtn.disabled = false;
      }
    });

    openModal('modalConfirm');
  });

  // ===== Reset =====
  document.getElementById('btnReset').addEventListener('click', function () {
    document.getElementById('confirmTitle').textContent = 'Reset ke Default';
    document.getElementById('confirmMessage').textContent = 'Reset SEMUA hak akses ke pengaturan default? Perubahan yang belum disimpan akan hilang.';

    var btnAction = document.getElementById('btnConfirmAction');
    var newBtn = btnAction.cloneNode(true);
    btnAction.parentNode.replaceChild(newBtn, btnAction);

    newBtn.addEventListener('click', async function () {
      newBtn.disabled = true;
      try {
        var res = await fetch(API + '/reset.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          credentials: 'include',
          body: JSON.stringify({})
        });
        var data = await res.json();
        if (data.success) {
          showToast(data.message, 'success');
          closeModal('modalConfirm');
          loadData();
        } else {
          showToast(data.message || 'Gagal reset', 'error');
        }
      } catch (err) {
        console.error(err);
        showToast('Tidak dapat terhubung ke server', 'error');
      } finally {
        newBtn.disabled = false;
      }
    });

    openModal('modalConfirm');
  });

  // ===== Init =====
  loadData();

})();
</script>

</body>
</html>