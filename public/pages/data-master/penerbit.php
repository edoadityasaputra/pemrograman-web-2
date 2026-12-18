<?php
/**
 * Data Penerbit
 * E-Library MIKHB
 */
require_once __DIR__ . '/../../../app/config/database.php';
require_once __DIR__ . '/../../../app/core/Session.php';
require_once __DIR__ . '/../../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$user = Session::user();

$page_title  = 'Data Penerbit';
$breadcrumb  = array('Data Master' => '#', 'Data Penerbit' => '#');
$active_menu = 'penerbit';
$base_url    = '../../';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Data Penerbit - E-Library MIKHB</title>
  <link rel="icon" type="image/png" href="<?= $base_url ?>assets/img/mikhb.png">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= $base_url ?>assets/css/main.css">
  <link rel="stylesheet" href="<?= $base_url ?>assets/css/sidebar.css">
  <link rel="stylesheet" href="<?= $base_url ?>assets/css/topbar.css">
  <link rel="stylesheet" href="<?= $base_url ?>assets/css/table.css">
</head>
<body>

<div class="app-layout">

  <?php include __DIR__ . '/../components/sidebar.php'; ?>

  <div class="app-main">

    <?php include __DIR__ . '/../components/topbar.php'; ?>

    <div class="app-content">

      <div class="page-header">
        <div>
          <h1>Data Penerbit</h1>
          <p>Kelola data penerbit buku perpustakaan</p>
        </div>
        <button class="btn btn-primary" id="btnTambah">
          <i data-lucide="plus"></i>
          Tambah Penerbit
        </button>
      </div>

      <div class="toolbar">
        <div class="toolbar-search">
          <i data-lucide="search"></i>
          <input type="text" id="searchInput" placeholder="Cari nama, email, atau alamat...">
        </div>
        <div class="toolbar-filter">
          <select class="filter-select" id="filterStatus">
            <option value="">Semua Status</option>
            <option value="aktif">Aktif</option>
            <option value="nonaktif">Nonaktif</option>
          </select>
          <button class="btn btn-outline btn-sm" id="btnReset">
            <i data-lucide="rotate-ccw"></i>
            Reset
          </button>
        </div>
      </div>

      <div class="table-container">
        <div class="table-header">
          <div class="table-title">
            Daftar Penerbit
            <span id="totalInfo">-</span>
          </div>
        </div>

        <div class="table-scroll">
          <table class="data-table">
            <thead>
              <tr>
                <th style="width:60px;">No</th>
                <th>Nama Penerbit</th>
                <th>Alamat</th>
                <th>Email</th>
                <th>Telepon</th>
                <th style="width:80px;">Buku</th>
                <th style="width:100px;">Status</th>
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
  <div class="modal">
    <div class="modal-header">
      <h3 class="modal-title" id="modalTitle">Tambah Penerbit</h3>
      <button class="modal-close" data-close="modalForm">
        <i data-lucide="x"></i>
      </button>
    </div>
    <form id="formPenerbit">
      <div class="modal-body">
        <input type="hidden" id="pubId">

        <div class="form-group">
          <label class="form-label">Nama Penerbit <span class="text-danger">*</span></label>
          <input type="text" class="form-control" id="nama" required>
          <span class="error-text" id="err-nama"></span>
        </div>

        <div class="form-group">
          <label class="form-label">Alamat</label>
          <textarea class="form-control" id="alamat" rows="2"></textarea>
        </div>

        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">Email</label>
            <input type="email" class="form-control" id="email" placeholder="email@contoh.com">
            <span class="error-text" id="err-email"></span>
          </div>

          <div class="form-group">
            <label class="form-label">No. Telepon</label>
            <input type="text" class="form-control" id="telepon" placeholder="021-1234567">
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Website</label>
          <input type="url" class="form-control" id="website" placeholder="https://contoh.com">
          <span class="error-text" id="err-website"></span>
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

<!-- Modal Delete -->
<div class="modal-overlay" id="modalDelete">
  <div class="modal modal-sm">
    <div class="modal-header">
      <h3 class="modal-title">Konfirmasi Hapus</h3>
      <button class="modal-close" data-close="modalDelete">
        <i data-lucide="x"></i>
      </button>
    </div>
    <div class="modal-body">
      <div style="text-align:center;padding:8px 0;">
        <div style="width:56px;height:56px;margin:0 auto 16px;background:var(--danger-bg);color:var(--danger);border-radius:50%;display:grid;place-items:center;">
          <i data-lucide="alert-triangle" style="width:28px;height:28px;"></i>
        </div>
        <p style="font-size:14px;color:var(--text);margin-bottom:6px;">
          Yakin ingin menghapus penerbit ini?
        </p>
        <p style="font-size:13px;color:var(--text-muted);" id="deleteName">-</p>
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
<script>
/**
 * Penerbit Module
 */
(function () {
  'use strict';

  const API = '/api/publishers';
  const PER_PAGE = 10;

  let state = { page: 1, search: '', status: '', total_pages: 1, total: 0 };
  let deleteTargetId = null;

  const tableBody      = document.getElementById('tableBody');
  const totalInfo      = document.getElementById('totalInfo');
  const paginationInfo = document.getElementById('paginationInfo');
  const paginationCtr  = document.getElementById('paginationControls');
  const searchInput    = document.getElementById('searchInput');
  const filterStatus   = document.getElementById('filterStatus');
  const btnReset       = document.getElementById('btnReset');
  const btnTambah      = document.getElementById('btnTambah');
  const formPenerbit   = document.getElementById('formPenerbit');
  const modalTitle     = document.getElementById('modalTitle');
  const pubIdEl        = document.getElementById('pubId');
  const btnSimpan      = document.getElementById('btnSimpan');
  const btnConfirmDel  = document.getElementById('btnConfirmDelete');
  const deleteName     = document.getElementById('deleteName');
  const toastContainer = document.getElementById('toastContainer');

  function esc(s) {
    if (s === null || s === undefined) return '';
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
  }

  function showToast(msg, type) {
    type = type || 'success';
    const el = document.createElement('div');
    el.className = 'toast-item ' + type;
    const icon = type === 'success' ? 'check-circle' : type === 'error' ? 'x-circle' : 'alert-circle';
    el.innerHTML = '<i data-lucide="' + icon + '"></i><span>' + msg + '</span>';
    toastContainer.appendChild(el);
    if (typeof lucide !== 'undefined') lucide.createIcons();
    setTimeout(function () {
      el.style.opacity = '0';
      el.style.transform = 'translateX(100%)';
      setTimeout(function () { el.remove(); }, 300);
    }, 3000);
  }

  function openModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.add('is-open');
    document.body.style.overflow = 'hidden';
  }

  function closeModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.remove('is-open');
    document.body.style.overflow = '';
  }

  function statusBadge(s) {
    return s === 'aktif'
      ? '<span class="badge badge-success">Aktif</span>'
      : '<span class="badge badge-muted">Nonaktif</span>';
  }

  document.querySelectorAll('[data-close]').forEach(function (btn) {
    btn.addEventListener('click', function () { closeModal(btn.getAttribute('data-close')); });
  });
  document.querySelectorAll('.modal-overlay').forEach(function (ov) {
    ov.addEventListener('click', function (e) { if (e.target === ov) closeModal(ov.id); });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') document.querySelectorAll('.modal-overlay.is-open').forEach(function (m) { closeModal(m.id); });
  });

  function showSkeleton() {
    let html = '';
    for (let i = 0; i < 5; i++) {
      html += '<tr class="skeleton-row">' +
        '<td><div class="skeleton skeleton-line" style="width:20px;"></div></td>' +
        '<td><div class="skeleton skeleton-line" style="width:70%;"></div></td>' +
        '<td><div class="skeleton skeleton-line" style="width:80%;"></div></td>' +
        '<td><div class="skeleton skeleton-line" style="width:70%;"></div></td>' +
        '<td><div class="skeleton skeleton-line" style="width:60%;"></div></td>' +
        '<td><div class="skeleton skeleton-line" style="width:30px;"></div></td>' +
        '<td><div class="skeleton skeleton-line" style="width:60px;"></div></td>' +
        '<td><div class="skeleton skeleton-line" style="width:80px;"></div></td>' +
        '</tr>';
    }
    tableBody.innerHTML = html;
  }

  function renderTable(items) {
    if (!items.length) {
      tableBody.innerHTML = '<tr><td colspan="8">' +
        '<div class="empty-state">' +
        '<i data-lucide="inbox"></i>' +
        '<h3>Belum ada penerbit</h3>' +
        '<p>Klik "Tambah Penerbit" untuk memulai</p>' +
        '</div></td></tr>';
      if (typeof lucide !== 'undefined') lucide.createIcons();
      return;
    }

    let html = '';
    items.forEach(function (p, i) {
      const no = (state.page - 1) * PER_PAGE + i + 1;
      html += '<tr>' +
        '<td>' + no + '</td>' +
        '<td><strong>' + esc(p.nama) + '</strong></td>' +
        '<td class="text-muted">' + (p.alamat ? esc(p.alamat.substring(0, 50)) + (p.alamat.length > 50 ? '...' : '') : '-') + '</td>' +
        '<td class="text-muted">' + (p.email ? esc(p.email) : '-') + '</td>' +
        '<td class="text-muted">' + (p.telepon ? esc(p.telepon) : '-') + '</td>' +
        '<td><span class="badge badge-info">' + p.jumlah_buku + '</span></td>' +
        '<td>' + statusBadge(p.status) + '</td>' +
        '<td>' +
          '<div class="action-group">' +
            '<button class="action-btn" data-action="edit" data-id="' + p.id + '" title="Edit"><i data-lucide="edit-2"></i></button>' +
            '<button class="action-btn danger" data-action="delete" data-id="' + p.id + '" data-nama="' + esc(p.nama) + '" title="Hapus"><i data-lucide="trash-2"></i></button>' +
          '</div>' +
        '</td>' +
        '</tr>';
    });
    tableBody.innerHTML = html;
    if (typeof lucide !== 'undefined') lucide.createIcons();
  }

  function renderPagination() {
    if (state.total === 0) {
      paginationInfo.textContent = 'Tidak ada data';
      paginationCtr.innerHTML = '';
      return;
    }
    const from = (state.page - 1) * PER_PAGE + 1;
    const to   = Math.min(state.page * PER_PAGE, state.total);
    paginationInfo.textContent = 'Menampilkan ' + from + '-' + to + ' dari ' + state.total + ' penerbit';

    let html = '<button class="pagination-btn" data-page="' + (state.page - 1) + '" ' + (state.page <= 1 ? 'disabled' : '') + '><i data-lucide="chevron-left" style="width:14px;height:14px;"></i></button>';

    let start = Math.max(1, state.page - 2);
    let end   = Math.min(state.total_pages, state.page + 2);

    if (start > 1) {
      html += '<button class="pagination-btn" data-page="1">1</button>';
      if (start > 2) html += '<span style="padding:0 4px;color:var(--text-muted);">...</span>';
    }
    for (let i = start; i <= end; i++) {
      html += '<button class="pagination-btn ' + (i === state.page ? 'active' : '') + '" data-page="' + i + '">' + i + '</button>';
    }
    if (end < state.total_pages) {
      if (end < state.total_pages - 1) html += '<span style="padding:0 4px;color:var(--text-muted);">...</span>';
      html += '<button class="pagination-btn" data-page="' + state.total_pages + '">' + state.total_pages + '</button>';
    }
    html += '<button class="pagination-btn" data-page="' + (state.page + 1) + '" ' + (state.page >= state.total_pages ? 'disabled' : '') + '><i data-lucide="chevron-right" style="width:14px;height:14px;"></i></button>';

    paginationCtr.innerHTML = html;
    if (typeof lucide !== 'undefined') lucide.createIcons();

    paginationCtr.querySelectorAll('[data-page]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const p = parseInt(btn.getAttribute('data-page'));
        if (p >= 1 && p <= state.total_pages && p !== state.page) {
          state.page = p; loadData();
        }
      });
    });
  }

  async function loadData() {
    showSkeleton();
    const params = new URLSearchParams();
    params.append('page', state.page);
    params.append('per_page', PER_PAGE);
    if (state.search) params.append('search', state.search);
    if (state.status) params.append('status', state.status);

    try {
      const res = await fetch(API + '/list.php?' + params.toString(), { credentials: 'include' });
      const data = await res.json();
      if (!data.success) { showToast(data.message, 'error'); return; }

      state.total = data.data.total;
      state.total_pages = data.data.total_pages;

      renderTable(data.data.items);
      renderPagination();
      totalInfo.textContent = '(' + state.total + ')';
    } catch (e) {
      console.error(e);
      showToast('Tidak dapat terhubung ke server', 'error');
    }
  }

  formPenerbit.addEventListener('submit', async function (e) {
    e.preventDefault();

    const id = pubIdEl.value;
    const payload = {
      nama: document.getElementById('nama').value.trim(),
      alamat: document.getElementById('alamat').value.trim(),
      email: document.getElementById('email').value.trim(),
      telepon: document.getElementById('telepon').value.trim(),
      website: document.getElementById('website').value.trim(),
      status: document.getElementById('status').value
    };
    if (id) payload.id = id;

    document.querySelectorAll('.error-text').forEach(function (el) { el.textContent = ''; });
    document.querySelectorAll('.form-control').forEach(function (el) { el.classList.remove('is-invalid'); });

    btnSimpan.disabled = true;

    try {
      const url = id ? API + '/update.php' : API + '/create.php';
      const res = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'include',
        body: JSON.stringify(payload)
      });
      const data = await res.json();

      if (data.success) {
        showToast(data.message, 'success');
        closeModal('modalForm');
        loadData();
      } else {
        if (data.data && data.data.errors) {
          Object.keys(data.data.errors).forEach(function (f) {
            const input = document.getElementById(f);
            const err = document.getElementById('err-' + f);
            if (input) input.classList.add('is-invalid');
            if (err) err.textContent = data.data.errors[f];
          });
        }
        showToast(data.message || 'Gagal menyimpan', 'error');
      }
    } catch (err) {
      console.error(err);
      showToast('Tidak dapat terhubung ke server', 'error');
    } finally {
      btnSimpan.disabled = false;
    }
  });

  tableBody.addEventListener('click', function (e) {
    const btn = e.target.closest('[data-action]');
    if (!btn) return;
    const action = btn.getAttribute('data-action');
    const id = btn.getAttribute('data-id');

    if (action === 'edit') openEdit(id);
    if (action === 'delete') openDelete(id, btn.getAttribute('data-nama'));
  });

  async function openEdit(id) {
    try {
      const res = await fetch(API + '/detail.php?id=' + id, { credentials: 'include' });
      const data = await res.json();
      if (!data.success) { showToast(data.message, 'error'); return; }

      const p = data.data;
      pubIdEl.value = p.id;
      document.getElementById('nama').value = p.nama || '';
      document.getElementById('alamat').value = p.alamat || '';
      document.getElementById('email').value = p.email || '';
      document.getElementById('telepon').value = p.telepon || '';
      document.getElementById('website').value = p.website || '';
      document.getElementById('status').value = p.status || 'aktif';

      modalTitle.textContent = 'Edit Penerbit';
      document.querySelectorAll('.error-text').forEach(function (el) { el.textContent = ''; });
      document.querySelectorAll('.form-control').forEach(function (el) { el.classList.remove('is-invalid'); });

      openModal('modalForm');
    } catch (e) {
      showToast('Gagal memuat data', 'error');
    }
  }

  btnTambah.addEventListener('click', function () {
    formPenerbit.reset();
    pubIdEl.value = '';
    document.getElementById('status').value = 'aktif';
    modalTitle.textContent = 'Tambah Penerbit';

    document.querySelectorAll('.error-text').forEach(function (el) { el.textContent = ''; });
    document.querySelectorAll('.form-control').forEach(function (el) { el.classList.remove('is-invalid'); });

    openModal('modalForm');
  });

  function openDelete(id, nama) {
    deleteTargetId = id;
    deleteName.textContent = nama;
    openModal('modalDelete');
  }

  btnConfirmDel.addEventListener('click', async function () {
    if (!deleteTargetId) return;
    btnConfirmDel.disabled = true;

    try {
      const res = await fetch(API + '/delete.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'include',
        body: JSON.stringify({ id: deleteTargetId })
      });
      const data = await res.json();

      if (data.success) {
        showToast(data.message, 'success');
        closeModal('modalDelete');
        loadData();
      } else {
        showToast(data.message || 'Gagal menghapus', 'error');
      }
    } catch (e) {
      showToast('Tidak dapat terhubung ke server', 'error');
    } finally {
      btnConfirmDel.disabled = false;
      deleteTargetId = null;
    }
  });

  let searchTimer;
  searchInput.addEventListener('input', function () {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(function () {
      state.search = searchInput.value.trim();
      state.page = 1;
      loadData();
    }, 400);
  });

  filterStatus.addEventListener('change', function () {
    state.status = filterStatus.value;
    state.page = 1;
    loadData();
  });

  btnReset.addEventListener('click', function () {
    searchInput.value = '';
    filterStatus.value = '';
    state.search = '';
    state.status = '';
    state.page = 1;
    loadData();
  });

  loadData();

})();
</script>

</body>
</html>