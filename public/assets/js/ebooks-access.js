/**
 * Ebooks Access Module
 * E-Library MIKHB
 */
(function () {
  'use strict';

  var API = '/api/ebooks';
  var PER_PAGE = 10;

  var state = {
    page: 1,
    search: '',
    jenis_akses: '',
    status: '',
    total_pages: 1,
    total: 0
  };

  var deleteTargetEbookId = null;

  var tableBody          = document.getElementById('tableBody');
  var totalInfo          = document.getElementById('totalInfo');
  var paginationInfo     = document.getElementById('paginationInfo');
  var paginationControls = document.getElementById('paginationControls');
  var searchInput        = document.getElementById('searchInput');
  var filterJenis        = document.getElementById('filterJenis');
  var filterStatus       = document.getElementById('filterStatus');
  var btnReset           = document.getElementById('btnReset');
  var formAccess         = document.getElementById('formAccess');
  var modalTitle         = document.getElementById('modalTitle');
  var ebookIdEl          = document.getElementById('ebook_id');
  var roleGroup          = document.getElementById('roleGroup');
  var jenisSelect        = document.getElementById('jenis_akses');
  var btnSimpan          = document.getElementById('btnSimpan');
  var deleteTitleEl      = document.getElementById('deleteTitle');
  var btnConfirmDelete   = document.getElementById('btnConfirmDelete');
  var toastContainer     = document.getElementById('toastContainer');

  function esc(s) {
    if (s === null || s === undefined) return '';
    return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }

  function formatTanggal(d) {
    if (!d) return '-';
    var dt = new Date(d.replace(' ', 'T'));
    var bulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    return dt.getDate() + ' ' + bulan[dt.getMonth()] + ' ' + dt.getFullYear();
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

  function jenisBadge(jenis) {
    if (!jenis) return '<span class="jenis-badge jenis-none">Belum diatur</span>';
    var map = {
      'publik':   { cls: 'jenis-publik',   label: 'Publik' },
      'anggota':  { cls: 'jenis-anggota',  label: 'Anggota' },
      'admin':    { cls: 'jenis-admin',    label: 'Admin' },
      'terbatas': { cls: 'jenis-terbatas', label: 'Terbatas' }
    };
    var m = map[jenis] || map['anggota'];
    return '<span class="jenis-badge ' + m.cls + '">' + m.label + '</span>';
  }

  function statusBadge(s) {
    if (!s) return '<span class="badge badge-muted">-</span>';
    return s === 'aktif'
      ? '<span class="badge badge-success">Aktif</span>'
      : '<span class="badge badge-muted">Nonaktif</span>';
  }

  // ===== Summary =====
  async function loadSummary() {
    try {
      var res = await fetch(API + '/access-summary.php', { credentials: 'include' });
      var data = await res.json();
      if (!data.success) return;
      document.getElementById('sumTotal').textContent = data.data.total_ebook;
      document.getElementById('sumPublik').textContent = data.data.publik;
      document.getElementById('sumAnggota').textContent = data.data.anggota;
      document.getElementById('sumTerbatas').textContent = data.data.terbatas;
      document.getElementById('sumTanpa').textContent = data.data.tanpa_akses;
    } catch (e) { console.error(e); }
  }

  // ===== Load Data =====
  async function loadData() {
    tableBody.innerHTML = '<tr><td colspan="8"><div class="empty-state" style="padding:20px;"><p class="text-muted">Memuat...</p></div></td></tr>';

    var params = new URLSearchParams();
    params.append('page', state.page);
    params.append('per_page', PER_PAGE);
    if (state.search) params.append('search', state.search);
    if (state.jenis_akses) params.append('jenis_akses', state.jenis_akses);
    if (state.status) params.append('status', state.status);

    try {
      var res = await fetch(API + '/access-list.php?' + params.toString(), { credentials: 'include' });
      var data = await res.json();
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

  function renderTable(items) {
    if (!items.length) {
      tableBody.innerHTML = '<tr><td colspan="8"><div class="empty-state"><i data-lucide="inbox"></i><h3>Belum ada e-book</h3><p>Upload e-book dulu di menu File E-Book</p></div></td></tr>';
      if (typeof lucide !== 'undefined') lucide.createIcons();
      return;
    }

    var html = '';
    items.forEach(function (it) {
      var cover = it.cover_url
        ? '<img src="' + esc(it.cover_url) + '" class="book-cover" alt="cover">'
        : '<div class="book-cover" style="display:grid;place-items:center;color:var(--text-light);"><i data-lucide="file-text" style="width:16px;height:16px;"></i></div>';

      var bacaOnline = it.access_id
        ? (it.can_read_online == 1
            ? '<span class="badge badge-success">Ya</span>'
            : '<span class="badge badge-muted">Tidak</span>')
        : '<span class="text-muted">-</span>';

      var download = it.access_id
        ? (it.can_download == 1
            ? '<span class="badge badge-success">Ya</span>'
            : '<span class="badge badge-muted">Tidak</span>')
        : '<span class="text-muted">-</span>';

      html += '<tr>' +
        '<td>' + cover + '</td>' +
        '<td><div class="book-title">' + esc(it.judul || '-') + '</div>' +
          '<div class="book-isbn">' + esc(it.isbn || '-') + '</div></td>' +
        '<td>' + jenisBadge(it.jenis_akses) + '</td>' +
        '<td>' + bacaOnline + '</td>' +
        '<td>' + download + '</td>' +
        '<td>' + statusBadge(it.access_status) + '</td>' +
        '<td class="text-muted" style="font-size:12px;">' + (it.access_updated_at ? formatTanggal(it.access_updated_at) : '-') + '</td>' +
        '<td><div class="action-group" style="justify-content:center;">' +
          '<button class="action-btn" title="' + (it.access_id ? 'Edit Akses' : 'Atur Akses') + '" data-action="edit" data-ebook-id="' + it.ebook_id + '"><i data-lucide="' + (it.access_id ? 'settings' : 'plus') + '"></i></button>' +
          (it.access_id
            ? '<button class="action-btn danger" title="Hapus Akses" data-action="delete" data-ebook-id="' + it.ebook_id + '" data-title="' + esc(it.judul || '') + '"><i data-lucide="trash-2"></i></button>'
            : '') +
        '</div></td>' +
        '</tr>';
    });
    tableBody.innerHTML = html;
    if (typeof lucide !== 'undefined') lucide.createIcons();
  }

  function renderPagination() {
    if (state.total === 0) {
      paginationInfo.textContent = 'Tidak ada data';
      paginationControls.innerHTML = '';
      return;
    }
    var from = (state.page - 1) * PER_PAGE + 1;
    var to = Math.min(state.page * PER_PAGE, state.total);
    paginationInfo.textContent = 'Menampilkan ' + from + '-' + to + ' dari ' + state.total;

    var html = '<button class="pagination-btn" data-page="' + (state.page - 1) + '" ' + (state.page <= 1 ? 'disabled' : '') + '><i data-lucide="chevron-left" style="width:14px;height:14px;"></i></button>';
    for (var i = 1; i <= state.total_pages; i++) {
      if (i === 1 || i === state.total_pages || (i >= state.page - 1 && i <= state.page + 1)) {
        html += '<button class="pagination-btn ' + (i === state.page ? 'active' : '') + '" data-page="' + i + '">' + i + '</button>';
      } else if (i === state.page - 2 || i === state.page + 2) {
        html += '<span style="padding:0 4px;color:var(--text-muted);">...</span>';
      }
    }
    html += '<button class="pagination-btn" data-page="' + (state.page + 1) + '" ' + (state.page >= state.total_pages ? 'disabled' : '') + '><i data-lucide="chevron-right" style="width:14px;height:14px;"></i></button>';

    paginationControls.innerHTML = html;
    if (typeof lucide !== 'undefined') lucide.createIcons();

    paginationControls.querySelectorAll('[data-page]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var p = parseInt(btn.getAttribute('data-page'));
        if (p >= 1 && p <= state.total_pages && p !== state.page) {
          state.page = p; loadData();
        }
      });
    });
  }

  // ===== Aksi =====
  tableBody.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-action]');
    if (!btn) return;
    var action = btn.getAttribute('data-action');
    var ebookId = btn.getAttribute('data-ebook-id');

    if (action === 'edit') openForm(ebookId);
    if (action === 'delete') openDelete(ebookId, btn.getAttribute('data-title'));
  });

  // ===== Form =====
  jenisSelect.addEventListener('change', function () {
    roleGroup.style.display = jenisSelect.value === 'terbatas' ? 'block' : 'none';
  });

  async function openForm(ebookId) {
    try {
      var res = await fetch(API + '/access-detail.php?ebook_id=' + ebookId, { credentials: 'include' });
      var data = await res.json();
      if (!data.success) { showToast(data.message, 'error'); return; }

      var ef = data.data.ebook;
      var ac = data.data.access;

      ebookIdEl.value = ef.id;

      // Preview
      var preview = document.getElementById('ebookPreview');
      preview.innerHTML =
        (ef.cover_url
          ? '<img src="' + esc(ef.cover_url) + '" alt="cover">'
          : '<div class="no-cover"><i data-lucide="file-text"></i></div>') +
        '<div style="flex:1;min-width:0;">' +
          '<div style="font-weight:600;font-size:14px;">' + esc(ef.judul || '-') + '</div>' +
          '<div class="text-muted" style="font-size:11px;">' + esc(ef.isbn || '-') + '</div>' +
        '</div>';

      // Form values
      if (ac) {
        modalTitle.textContent = 'Edit Akses E-Book';
        jenisSelect.value = ac.jenis_akses || 'anggota';
        document.getElementById('role_allowed').value = ac.role_allowed || '';
        document.getElementById('can_read_online').checked = ac.can_read_online == 1;
        document.getElementById('can_download').checked = ac.can_download == 1;
        document.getElementById('tanggal_mulai').value = ac.tanggal_mulai || '';
        document.getElementById('tanggal_berakhir').value = ac.tanggal_berakhir || '';
        document.getElementById('status').value = ac.status || 'aktif';
      } else {
        modalTitle.textContent = 'Atur Akses E-Book';
        formAccess.reset();
        ebookIdEl.value = ef.id;
        jenisSelect.value = 'anggota';
        document.getElementById('can_read_online').checked = true;
        document.getElementById('can_download').checked = false;
        document.getElementById('status').value = 'aktif';
      }

      roleGroup.style.display = jenisSelect.value === 'terbatas' ? 'block' : 'none';

      if (typeof lucide !== 'undefined') lucide.createIcons();
      openModal('modalForm');
    } catch (e) {
      showToast('Gagal memuat data', 'error');
    }
  }

  formAccess.addEventListener('submit', async function (e) {
    e.preventDefault();

    var payload = {
      ebook_id: ebookIdEl.value,
      jenis_akses: jenisSelect.value,
      role_allowed: document.getElementById('role_allowed').value.trim(),
      can_read_online: document.getElementById('can_read_online').checked ? 1 : 0,
      can_download: document.getElementById('can_download').checked ? 1 : 0,
      tanggal_mulai: document.getElementById('tanggal_mulai').value,
      tanggal_berakhir: document.getElementById('tanggal_berakhir').value,
      status: document.getElementById('status').value
    };

    btnSimpan.disabled = true;

    try {
      var res = await fetch(API + '/access-update.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'include',
        body: JSON.stringify(payload)
      });
      var data = await res.json();

      if (data.success) {
        showToast(data.message, 'success');
        closeModal('modalForm');
        loadData();
        loadSummary();
      } else {
        showToast(data.message || 'Gagal menyimpan', 'error');
      }
    } catch (err) {
      console.error(err);
      showToast('Tidak dapat terhubung ke server', 'error');
    } finally {
      btnSimpan.disabled = false;
    }
  });

  // ===== Delete =====
  function openDelete(ebookId, title) {
    deleteTargetEbookId = ebookId;
    deleteTitleEl.textContent = title;
    openModal('modalDelete');
  }

  btnConfirmDelete.addEventListener('click', async function () {
    if (!deleteTargetEbookId) return;
    btnConfirmDelete.disabled = true;

    try {
      var res = await fetch(API + '/access-delete.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'include',
        body: JSON.stringify({ ebook_id: deleteTargetEbookId })
      });
      var data = await res.json();
      if (data.success) {
        showToast(data.message, 'success');
        closeModal('modalDelete');
        loadData();
        loadSummary();
      } else {
        showToast(data.message || 'Gagal menghapus', 'error');
      }
    } catch (e) {
      showToast('Tidak dapat terhubung ke server', 'error');
    } finally {
      btnConfirmDelete.disabled = false;
      deleteTargetEbookId = null;
    }
  });

  // ===== Filter =====
  var searchTimer;
  searchInput.addEventListener('input', function () {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(function () {
      state.search = searchInput.value.trim();
      state.page = 1;
      loadData();
    }, 400);
  });

  filterJenis.addEventListener('change', function () {
    state.jenis_akses = filterJenis.value;
    state.page = 1;
    loadData();
  });

  filterStatus.addEventListener('change', function () {
    state.status = filterStatus.value;
    state.page = 1;
    loadData();
  });

  btnReset.addEventListener('click', function () {
    searchInput.value = '';
    filterJenis.value = '';
    filterStatus.value = '';
    state.search = '';
    state.jenis_akses = '';
    state.status = '';
    state.page = 1;
    loadData();
  });

  // ===== Init =====
  loadSummary();
  loadData();

})();