<?php
/**
 * Data Anggota
 * E-Library MIKHB
 */
require_once __DIR__ . '/../../../app/config/database.php';
require_once __DIR__ . '/../../../app/core/Session.php';
require_once __DIR__ . '/../../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$user = Session::user();

$page_title  = 'Data Anggota';
$breadcrumb  = array('Data Master' => '#', 'Data Anggota' => '#');
$active_menu = 'anggota';
$base_url    = '../../';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Data Anggota - E-Library MIKHB</title>
  <link rel="icon" type="image/png" href="<?= $base_url ?>assets/img/mikhb.png">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= $base_url ?>assets/css/main.css">
  <link rel="stylesheet" href="<?= $base_url ?>assets/css/sidebar.css">
  <link rel="stylesheet" href="<?= $base_url ?>assets/css/topbar.css">
  <link rel="stylesheet" href="<?= $base_url ?>assets/css/table.css">

  <style>
    .member-cell {
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .member-avatar {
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
    .member-avatar img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
    .member-name { font-weight: 600; }
    .member-no {
      font-size: 11px;
      color: var(--text-muted);
      font-family: 'Courier New', monospace;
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
          <h1>Data Anggota</h1>
          <p>Kelola data anggota perpustakaan</p>
        </div>
        <button class="btn btn-primary" id="btnTambah">
          <i data-lucide="plus"></i>
          Tambah Anggota
        </button>
      </div>

      <div class="toolbar">
        <div class="toolbar-search">
          <i data-lucide="search"></i>
          <input type="text" id="searchInput" placeholder="Cari nama, nomor anggota, email...">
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
            Daftar Anggota
            <span id="totalInfo">-</span>
          </div>
        </div>

        <div class="table-scroll">
          <table class="data-table">
            <thead>
              <tr>
                <th style="width:60px;">No</th>
                <th>Anggota</th>
                <th>Email</th>
                <th>Telepon</th>
                <th style="width:110px;">Tgl Daftar</th>
                <th style="width:80px;">Pinjam</th>
                <th style="width:100px;">Status</th>
                <th style="width:150px;text-align:center;">Aksi</th>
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
      <h3 class="modal-title" id="modalTitle">Tambah Anggota</h3>
      <button class="modal-close" data-close="modalForm">
        <i data-lucide="x"></i>
      </button>
    </div>
    <form id="formAnggota">
      <div class="modal-body">
        <input type="hidden" id="memberId">

        <div class="form-group" id="nomorGroup" style="display:none;">
          <label class="form-label">Nomor Anggota</label>
          <input type="text" class="form-control" id="nomor_anggota" readonly style="background:var(--surface-hover);font-family:monospace;">
        </div>

        <div class="form-grid">
          <div class="form-group full">
            <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="nama" required>
            <span class="error-text" id="err-nama"></span>
          </div>

          <div class="form-group">
            <label class="form-label">Email</label>
            <input type="email" class="form-control" id="email" placeholder="email@contoh.com">
            <span class="error-text" id="err-email"></span>
          </div>

          <div class="form-group">
            <label class="form-label">No. Telepon</label>
            <input type="text" class="form-control" id="telepon" placeholder="08xx-xxxx-xxxx">
          </div>

          <div class="form-group full">
            <label class="form-label">Alamat</label>
            <textarea class="form-control" id="alamat" rows="2"></textarea>
          </div>

          <div class="form-group">
            <label class="form-label">Tanggal Lahir</label>
            <input type="date" class="form-control" id="tanggal_lahir">
            <span class="error-text" id="err-tanggal_lahir"></span>
          </div>

          <div class="form-group">
            <label class="form-label">Tanggal Daftar</label>
            <input type="date" class="form-control" id="tanggal_daftar">
          </div>

          <div class="form-group">
            <label class="form-label">Status</label>
            <select class="form-control" id="status">
              <option value="aktif">Aktif</option>
              <option value="nonaktif">Nonaktif</option>
            </select>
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
          Yakin ingin menghapus anggota ini?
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

<!-- Modal Preview Kartu -->
<div class="modal-overlay" id="modalCard">
  <div class="modal modal-md">
    <div class="modal-header">
      <h3 class="modal-title">Cetak Kartu Anggota</h3>
      <button class="modal-close" data-close="modalCard">
        <i data-lucide="x"></i>
      </button>
    </div>
    <div class="modal-body">
      <p style="font-size:13px;color:var(--text-muted);margin-bottom:12px;">
        Kartu anggota akan dibuka di tab baru dengan format A4 siap cetak, lengkap dengan
        <strong>username (email)</strong> dan <strong>password (tanggal lahir ddmmyyyy)</strong>.
      </p>
      <div id="cardPreviewInfo" style="padding:12px 14px;background:var(--surface-hover);border-radius:8px;font-size:13px;">
        -
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-outline" data-close="modalCard">Batal</button>
      <button type="button" class="btn btn-primary" id="btnOpenCard">
        <i data-lucide="printer"></i> Buka & Cetak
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
 * Anggota Module
 */
(function () {
  'use strict';

  const API = '/api/members';
  const PER_PAGE = 10;
  const PRINT_URL = '../../print/cetak_kartu.php';

  let state = { page: 1, search: '', status: '', total_pages: 1, total: 0 };
  let deleteTargetId = null;
  let printTargetId  = null;

  const tableBody      = document.getElementById('tableBody');
  const totalInfo      = document.getElementById('totalInfo');
  const paginationInfo = document.getElementById('paginationInfo');
  const paginationCtr  = document.getElementById('paginationControls');
  const searchInput    = document.getElementById('searchInput');
  const filterStatus   = document.getElementById('filterStatus');
  const btnReset       = document.getElementById('btnReset');
  const btnTambah      = document.getElementById('btnTambah');
  const formAnggota    = document.getElementById('formAnggota');
  const modalTitle     = document.getElementById('modalTitle');
  const memberIdEl     = document.getElementById('memberId');
  const btnSimpan      = document.getElementById('btnSimpan');
  const btnConfirmDel  = document.getElementById('btnConfirmDelete');
  const deleteName     = document.getElementById('deleteName');
  const toastContainer = document.getElementById('toastContainer');
  const nomorGroup     = document.getElementById('nomorGroup');
  const cardPreviewInfo= document.getElementById('cardPreviewInfo');
  const btnOpenCard    = document.getElementById('btnOpenCard');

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

  function formatDate(d) {
    if (!d) return '-';
    const dt = new Date(d.replace(' ', 'T'));
    const bulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    return dt.getDate() + ' ' + bulan[dt.getMonth()] + ' ' + dt.getFullYear();
  }

  function getInitial(name) {
    if (!name) return '?';
    const parts = name.trim().split(/\s+/);
    if (parts.length === 1) return parts[0].charAt(0).toUpperCase();
    return (parts[0].charAt(0) + parts[parts.length - 1].charAt(0)).toUpperCase();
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
        '<td><div class="skeleton skeleton-line" style="width:80%;"></div></td>' +
        '<td><div class="skeleton skeleton-line" style="width:80%;"></div></td>' +
        '<td><div class="skeleton skeleton-line" style="width:70%;"></div></td>' +
        '<td><div class="skeleton skeleton-line" style="width:80px;"></div></td>' +
        '<td><div class="skeleton skeleton-line" style="width:30px;"></div></td>' +
        '<td><div class="skeleton skeleton-line" style="width:60px;"></div></td>' +
        '<td><div class="skeleton skeleton-line" style="width:100px;"></div></td>' +
        '</tr>';
    }
    tableBody.innerHTML = html;
  }

  function renderTable(items) {
    if (!items.length) {
      tableBody.innerHTML = '<tr><td colspan="8">' +
        '<div class="empty-state">' +
        '<i data-lucide="inbox"></i>' +
        '<h3>Belum ada anggota</h3>' +
        '<p>Klik "Tambah Anggota" untuk memulai</p>' +
        '</div></td></tr>';
      if (typeof lucide !== 'undefined') lucide.createIcons();
      return;
    }

    let html = '';
    items.forEach(function (m, i) {
      const no = (state.page - 1) * PER_PAGE + i + 1;
      const avatar = m.foto_url
        ? '<img src="' + esc(m.foto_url) + '" alt="foto">'
        : getInitial(m.nama);

      html += '<tr>' +
        '<td>' + no + '</td>' +
        '<td>' +
          '<div class="member-cell">' +
            '<div class="member-avatar">' + avatar + '</div>' +
            '<div>' +
              '<div class="member-name">' + esc(m.nama) + '</div>' +
              '<div class="member-no">' + esc(m.nomor_anggota) + '</div>' +
            '</div>' +
          '</div>' +
        '</td>' +
        '<td class="text-muted">' + (m.email ? esc(m.email) : '-') + '</td>' +
        '<td class="text-muted">' + (m.telepon ? esc(m.telepon) : '-') + '</td>' +
        '<td class="text-muted">' + formatDate(m.tanggal_daftar) + '</td>' +
        '<td><span class="badge badge-info">' + m.sedang_pinjam + '</span></td>' +
        '<td>' + statusBadge(m.status) + '</td>' +
        '<td>' +
          '<div class="action-group">' +
            '<button class="action-btn" data-action="print" data-id="' + m.id + '" data-nama="' + esc(m.nama) + '" data-email="' + esc(m.email || '') + '" data-lahir="' + esc(m.tanggal_lahir || '') + '" title="Cetak Kartu"><i data-lucide="printer"></i></button>' +
            '<button class="action-btn" data-action="edit" data-id="' + m.id + '" title="Edit"><i data-lucide="edit-2"></i></button>' +
            '<button class="action-btn danger" data-action="delete" data-id="' + m.id + '" data-nama="' + esc(m.nama) + '" title="Hapus"><i data-lucide="trash-2"></i></button>' +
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
    paginationInfo.textContent = 'Menampilkan ' + from + '-' + to + ' dari ' + state.total + ' anggota';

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

  formAnggota.addEventListener('submit', async function (e) {
    e.preventDefault();

    const id = memberIdEl.value;
    const payload = {
      nama: document.getElementById('nama').value.trim(),
      email: document.getElementById('email').value.trim(),
      telepon: document.getElementById('telepon').value.trim(),
      alamat: document.getElementById('alamat').value.trim(),
      tanggal_lahir: document.getElementById('tanggal_lahir').value,
      tanggal_daftar: document.getElementById('tanggal_daftar').value,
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
        let msg = data.message;
        if (!id && data.data) {
          if (data.data.nomor_anggota) {
            msg += ' — No: ' + data.data.nomor_anggota;
          }
          if (data.data.password_default) {
            msg += ' — Password: ' + data.data.password_default;
          }
        }
        showToast(msg, 'success');
        closeModal('modalForm');
        loadData();
      }
       else {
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
    if (action === 'print') openPrintCard(id, btn.getAttribute('data-nama'), btn.getAttribute('data-email'), btn.getAttribute('data-lahir'));
  });

  async function openEdit(id) {
    try {
      const res = await fetch(API + '/detail.php?id=' + id, { credentials: 'include' });
      const data = await res.json();
      if (!data.success) { showToast(data.message, 'error'); return; }

      const m = data.data;
      memberIdEl.value = m.id;
      document.getElementById('nomor_anggota').value = m.nomor_anggota || '';
      document.getElementById('nama').value = m.nama || '';
      document.getElementById('email').value = m.email || '';
      document.getElementById('telepon').value = m.telepon || '';
      document.getElementById('alamat').value = m.alamat || '';
      document.getElementById('tanggal_lahir').value = m.tanggal_lahir || '';
      document.getElementById('tanggal_daftar').value = m.tanggal_daftar || '';
      document.getElementById('status').value = m.status || 'aktif';

      nomorGroup.style.display = 'block';
      modalTitle.textContent = 'Edit Anggota';

      document.querySelectorAll('.error-text').forEach(function (el) { el.textContent = ''; });
      document.querySelectorAll('.form-control').forEach(function (el) { el.classList.remove('is-invalid'); });

      openModal('modalForm');
    } catch (e) {
      showToast('Gagal memuat data', 'error');
    }
  }

  btnTambah.addEventListener('click', function () {
    formAnggota.reset();
    memberIdEl.value = '';
    nomorGroup.style.display = 'none';
    document.getElementById('status').value = 'aktif';
    document.getElementById('tanggal_daftar').value = new Date().toISOString().slice(0, 10);
    modalTitle.textContent = 'Tambah Anggota';

    document.querySelectorAll('.error-text').forEach(function (el) { el.textContent = ''; });
    document.querySelectorAll('.form-control').forEach(function (el) { el.classList.remove('is-invalid'); });

    openModal('modalForm');
  });

  function openDelete(id, nama) {
    deleteTargetId = id;
    deleteName.textContent = nama;
    openModal('modalDelete');
  }

  /* ---------- CETAK KARTU ---------- */
  function openPrintCard(id, nama, email, tglLahir) {
    printTargetId = id;

    // Hitung password default: ddmmyyyy
    let password = '-';
    if (tglLahir) {
      const parts = tglLahir.split('-'); // YYYY-MM-DD
      if (parts.length === 3) {
        password = parts[2] + parts[1] + parts[0]; // dd + mm + yyyy
      }
    }

    cardPreviewInfo.innerHTML =
      '<div style="display:grid;grid-template-columns:1fr 1fr;gap:8px 16px;">' +
        '<div><div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.5px;">Nama</div><div style="font-weight:600;">' + esc(nama) + '</div></div>' +
        '<div><div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.5px;">Username</div><div style="font-family:monospace;font-weight:600;">' + esc(email || '-') + '</div></div>' +
        '<div><div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.5px;">Password</div><div style="font-family:monospace;font-weight:600;">' + esc(password) + '</div></div>' +
        '<div><div style="font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.5px;">Tgl Lahir</div><div style="font-weight:600;">' + esc(tglLahir || '-') + '</div></div>' +
      '</div>';

    openModal('modalCard');
  }

  btnOpenCard.addEventListener('click', function () {
    if (!printTargetId) return;
    const url = PRINT_URL + '?id=' + encodeURIComponent(printTargetId) + '&auto=1';
    window.open(url, '_blank');
    closeModal('modalCard');
    printTargetId = null;
  });
  /* -------------------------------- */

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