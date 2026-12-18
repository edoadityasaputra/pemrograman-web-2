/**
 * Users Module
 * E-Library MIKHB
 */
(function () {
  'use strict';

  var API = '/api/users';
  var PER_PAGE = 10;

  var state = {
    page: 1,
    search: '',
    role: '',
    status: '',
    total_pages: 1,
    total: 0
  };

  var deleteTargetId = null;
  var currentUser = null;

  var tableBody          = document.getElementById('tableBody');
  var totalInfo          = document.getElementById('totalInfo');
  var paginationInfo     = document.getElementById('paginationInfo');
  var paginationControls = document.getElementById('paginationControls');
  var searchInput        = document.getElementById('searchInput');
  var filterRole         = document.getElementById('filterRole');
  var filterStatus       = document.getElementById('filterStatus');
  var btnReset           = document.getElementById('btnReset');
  var btnTambah          = document.getElementById('btnTambah');
  var formUser           = document.getElementById('formUser');
  var modalTitle         = document.getElementById('modalTitle');
  var userIdEl           = document.getElementById('userId');
  var btnSimpan          = document.getElementById('btnSimpan');
  var btnConfirmDelete   = document.getElementById('btnConfirmDelete');
  var deleteTitle        = document.getElementById('deleteTitle');
  var toastContainer     = document.getElementById('toastContainer');
  var formReset          = document.getElementById('formReset');
  var resetUserIdEl      = document.getElementById('resetUserId');
  var resetUserName      = document.getElementById('resetUserName');
  var btnResetPw         = document.getElementById('btnResetPw');
  var pwReq              = document.getElementById('pwReq');
  var pwHint             = document.getElementById('pwHint');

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

  function getInitial(name) {
    if (!name) return '?';
    var parts = name.trim().split(/\s+/);
    if (parts.length === 1) return parts[0].charAt(0).toUpperCase();
    return (parts[0].charAt(0) + parts[parts.length - 1].charAt(0)).toUpperCase();
  }

  function roleBadge(role) {
    var map = {
      'admin':    { cls: 'role-admin',    label: 'Admin' },
      'petugas':  { cls: 'role-petugas',  label: 'Petugas' },
      'pimpinan': { cls: 'role-pimpinan', label: 'Pimpinan' }
    };
    var m = map[role] || map['petugas'];
    return '<span class="role-badge ' + m.cls + '">' + m.label + '</span>';
  }

  function statusBadge(s) {
    return s === 'aktif'
      ? '<span class="badge badge-success">Aktif</span>'
      : '<span class="badge badge-muted">Nonaktif</span>';
  }

  function formatTanggal(d) {
    if (!d) return '-';
    var dt = new Date(d.replace(' ', 'T'));
    var bulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    return dt.getDate() + ' ' + bulan[dt.getMonth()] + ' ' + dt.getFullYear() + ' ' + 
           String(dt.getHours()).padStart(2, '0') + ':' + String(dt.getMinutes()).padStart(2, '0');
  }

  // ===== Load Data =====
  async function loadData() {
    tableBody.innerHTML = '<tr><td colspan="7"><div class="empty-state" style="padding:20px;"><p class="text-muted">Memuat...</p></div></td></tr>';

    var params = new URLSearchParams();
    params.append('page', state.page);
    params.append('per_page', PER_PAGE);
    if (state.search) params.append('search', state.search);
    if (state.role) params.append('role', state.role);
    if (state.status) params.append('status', state.status);

    try {
      var res = await fetch(API + '/list.php?' + params.toString(), { credentials: 'include' });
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
      tableBody.innerHTML = '<tr><td colspan="7"><div class="empty-state"><i data-lucide="inbox"></i><h3>Tidak ada user</h3><p>Klik "Tambah User" untuk memulai</p></div></td></tr>';
      if (typeof lucide !== 'undefined') lucide.createIcons();
      return;
    }

    var html = '';
    items.forEach(function (u, i) {
      var avatar = u.foto_url
        ? '<img src="' + esc(u.foto_url) + '" alt="foto">'
        : getInitial(u.nama);

      html += '<tr>' +
        '<td>' + ((state.page - 1) * PER_PAGE + i + 1) + '</td>' +
        '<td><div class="user-cell">' +
          '<div class="user-avatar">' + avatar + '</div>' +
          '<div>' +
            '<div class="user-name">' + esc(u.nama) + '</div>' +
            '<div class="user-username">@' + esc(u.username) + '</div>' +
          '</div>' +
        '</div></td>' +
        '<td class="text-muted" style="font-size:12px;">' + esc(u.email) + '</td>' +
        '<td>' + roleBadge(u.role) + '</td>' +
        '<td>' + statusBadge(u.status) + '</td>' +
        '<td class="text-muted" style="font-size:11px;">' + (u.last_login ? formatTanggal(u.last_login) : 'Belum pernah') + '</td>' +
        '<td><div class="action-group" style="justify-content:center;">' +
          '<button class="action-btn" title="Edit" data-action="edit" data-id="' + u.id + '"><i data-lucide="edit-2"></i></button>' +
          '<button class="action-btn" title="Reset Password" data-action="reset" data-id="' + u.id + '" data-nama="' + esc(u.nama) + '"><i data-lucide="key"></i></button>' +
          '<button class="action-btn" title="' + (u.status === 'aktif' ? 'Nonaktifkan' : 'Aktifkan') + '" data-action="toggle" data-id="' + u.id + '"><i data-lucide="' + (u.status === 'aktif' ? 'user-x' : 'user-check') + '"></i></button>' +
          '<button class="action-btn danger" title="Hapus" data-action="delete" data-id="' + u.id + '" data-nama="' + esc(u.nama) + '"><i data-lucide="trash-2"></i></button>' +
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

  // ===== Aksi Tabel =====
  tableBody.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-action]');
    if (!btn) return;
    var action = btn.getAttribute('data-action');
    var id = btn.getAttribute('data-id');

    if (action === 'edit')   openEdit(id);
    if (action === 'delete') openDelete(id, btn.getAttribute('data-nama'));
    if (action === 'reset')  openReset(id, btn.getAttribute('data-nama'));
    if (action === 'toggle') doToggle(id);
  });

  // ===== Form =====
  formUser.addEventListener('submit', async function (e) {
    e.preventDefault();

    var id = userIdEl.value;
    var payload = {
      nama: document.getElementById('nama').value.trim(),
      username: document.getElementById('username').value.trim(),
      email: document.getElementById('email').value.trim(),
      role: document.getElementById('role').value,
      status: document.getElementById('status').value
    };

    var pw = document.getElementById('password').value;
    if (pw || !id) payload.password = pw;

    if (id) payload.id = id;

    document.querySelectorAll('.error-text').forEach(function (el) { el.textContent = ''; });
    document.querySelectorAll('.form-control').forEach(function (el) { el.classList.remove('is-invalid'); });

    btnSimpan.disabled = true;

    try {
      var url = id ? API + '/update.php' : API + '/create.php';
      var res = await fetch(url, {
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
      } else {
        if (data.data && data.data.errors) {
          Object.keys(data.data.errors).forEach(function (f) {
            var input = document.getElementById(f);
            var err = document.getElementById('err-' + f);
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

  btnTambah.addEventListener('click', function () {
    formUser.reset();
    userIdEl.value = '';
    document.getElementById('role').value = 'petugas';
    document.getElementById('status').value = 'aktif';
    modalTitle.textContent = 'Tambah User';
    pwReq.style.display = 'inline';
    pwHint.textContent = 'Wajib diisi untuk user baru';

    document.querySelectorAll('.error-text').forEach(function (el) { el.textContent = ''; });
    document.querySelectorAll('.form-control').forEach(function (el) { el.classList.remove('is-invalid'); });

    openModal('modalForm');
  });

  async function openEdit(id) {
    try {
      var res = await fetch(API + '/detail.php?id=' + id, { credentials: 'include' });
      var data = await res.json();
      if (!data.success) { showToast(data.message, 'error'); return; }

      var u = data.data;
      userIdEl.value = u.id;
      document.getElementById('nama').value = u.nama || '';
      document.getElementById('username').value = u.username || '';
      document.getElementById('email').value = u.email || '';
      document.getElementById('role').value = u.role || 'petugas';
      document.getElementById('status').value = u.status || 'aktif';
      document.getElementById('password').value = '';

      modalTitle.textContent = 'Edit User';
      pwReq.style.display = 'none';
      pwHint.textContent = 'Kosongkan jika tidak ingin mengubah password';

      document.querySelectorAll('.error-text').forEach(function (el) { el.textContent = ''; });
      document.querySelectorAll('.form-control').forEach(function (el) { el.classList.remove('is-invalid'); });

      openModal('modalForm');
    } catch (e) {
      showToast('Gagal memuat data', 'error');
    }
  }

  // ===== Delete =====
  function openDelete(id, nama) {
    deleteTargetId = id;
    deleteTitle.textContent = nama;
    openModal('modalDelete');
  }

  btnConfirmDelete.addEventListener('click', async function () {
    if (!deleteTargetId) return;
    btnConfirmDelete.disabled = true;

    try {
      var res = await fetch(API + '/delete.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'include',
        body: JSON.stringify({ id: deleteTargetId })
      });
      var data = await res.json();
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
      btnConfirmDelete.disabled = false;
      deleteTargetId = null;
    }
  });

  // ===== Reset Password =====
  function openReset(id, nama) {
    resetUserIdEl.value = id;
    resetUserName.textContent = nama;
    document.getElementById('new_password').value = '';
    document.getElementById('err-new_password').textContent = '';
    openModal('modalReset');
  }

  formReset.addEventListener('submit', async function (e) {
    e.preventDefault();
    btnResetPw.disabled = true;

    var payload = {
      id: resetUserIdEl.value,
      new_password: document.getElementById('new_password').value
    };

    try {
      var res = await fetch(API + '/reset-password.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'include',
        body: JSON.stringify(payload)
      });
      var data = await res.json();
      if (data.success) {
        showToast('Password berhasil direset', 'success');
        closeModal('modalReset');
      } else {
        if (data.data && data.data.errors && data.data.errors.new_password) {
          document.getElementById('err-new_password').textContent = data.data.errors.new_password;
        }
        showToast(data.message || 'Gagal reset', 'error');
      }
    } catch (err) {
      showToast('Tidak dapat terhubung ke server', 'error');
    } finally {
      btnResetPw.disabled = false;
    }
  });

  // ===== Toggle Status =====
  async function doToggle(id) {
    try {
      var res = await fetch(API + '/toggle-status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'include',
        body: JSON.stringify({ id: id })
      });
      var data = await res.json();
      if (data.success) {
        showToast(data.message, 'success');
        loadData();
      } else {
        showToast(data.message || 'Gagal', 'error');
      }
    } catch (e) {
      showToast('Tidak dapat terhubung ke server', 'error');
    }
  }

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

  filterRole.addEventListener('change', function () {
    state.role = filterRole.value;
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
    filterRole.value = '';
    filterStatus.value = '';
    state.search = '';
    state.role = '';
    state.status = '';
    state.page = 1;
    loadData();
  });

  // ===== Init =====
  loadData();

})();