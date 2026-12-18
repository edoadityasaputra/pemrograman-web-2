/**
 * Reservations Module
 * E-Library MIKHB
 */
(function () {
  'use strict';

  var API = '/api/reservations';
  var PER_PAGE = 10;

  var state = {
    page: 1,
    search: '',
    status: '',
    total_pages: 1,
    total: 0
  };

  var confirmAction = null;
  var optionsLoaded = false;

  var tableBody          = document.getElementById('tableBody');
  var totalInfo          = document.getElementById('totalInfo');
  var paginationInfo     = document.getElementById('paginationInfo');
  var paginationControls = document.getElementById('paginationControls');
  var searchInput        = document.getElementById('searchInput');
  var filterStatus       = document.getElementById('filterStatus');
  var btnReset           = document.getElementById('btnReset');
  var btnTambah          = document.getElementById('btnTambah');
  var formReservasi      = document.getElementById('formReservasi');
  var detailContent      = document.getElementById('detailContent');
  var btnSimpan          = document.getElementById('btnSimpan');
  var toastContainer     = document.getElementById('toastContainer');
  var confirmTitle       = document.getElementById('confirmTitle');
  var confirmMessage     = document.getElementById('confirmMessage');
  var btnConfirmAction   = document.getElementById('btnConfirmAction');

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

  function statusBadge(status) {
    var map = {
      'menunggu':   { cls: 'badge-warning', label: 'Menunggu' },
      'disetujui':  { cls: 'badge-success', label: 'Disetujui' },
      'ditolak':    { cls: 'badge-danger',  label: 'Ditolak' },
      'selesai':    { cls: 'badge-info',    label: 'Selesai' },
      'kadaluarsa': { cls: 'badge-muted',   label: 'Kadaluarsa' }
    };
    var s = map[status] || map['menunggu'];
    return '<span class="badge ' + s.cls + '">' + s.label + '</span>';
  }

  // ===== Summary =====
  async function loadSummary() {
    try {
      var res = await fetch(API + '/summary.php', { credentials: 'include' });
      var data = await res.json();
      if (!data.success) return;
      document.getElementById('sumMenunggu').textContent = data.data.menunggu;
      document.getElementById('sumDisetujui').textContent = data.data.disetujui;
      document.getElementById('sumDitolak').textContent = data.data.ditolak;
      document.getElementById('sumSelesai').textContent = data.data.selesai;
      document.getElementById('sumKadaluarsa').textContent = data.data.kadaluarsa;
    } catch (e) { console.error(e); }
  }

  // ===== Load Data =====
  async function loadData() {
    tableBody.innerHTML = '<tr><td colspan="7"><div class="empty-state" style="padding:20px;"><p class="text-muted">Memuat...</p></div></td></tr>';

    var params = new URLSearchParams();
    params.append('page', state.page);
    params.append('per_page', PER_PAGE);
    if (state.search) params.append('search', state.search);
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
      tableBody.innerHTML = '<tr><td colspan="7"><div class="empty-state"><i data-lucide="inbox"></i><h3>Belum ada reservasi</h3><p>Klik "Reservasi Baru" untuk memulai</p></div></td></tr>';
      if (typeof lucide !== 'undefined') lucide.createIcons();
      return;
    }

    var html = '';
    items.forEach(function (r) {
      var aksi = '';
      if (r.status === 'menunggu') {
        aksi += '<button class="action-btn" title="Detail" data-action="detail" data-id="' + r.id + '"><i data-lucide="eye"></i></button>';
        aksi += '<button class="action-btn" title="Setujui" data-action="approve" data-id="' + r.id + '" data-kode="' + esc(r.kode_reservasi) + '" style="color:var(--success);"><i data-lucide="check"></i></button>';
        aksi += '<button class="action-btn danger" title="Tolak" data-action="reject" data-id="' + r.id + '" data-kode="' + esc(r.kode_reservasi) + '"><i data-lucide="x"></i></button>';
      } else if (r.status === 'disetujui') {
        aksi += '<button class="action-btn" title="Detail" data-action="detail" data-id="' + r.id + '"><i data-lucide="eye"></i></button>';
        aksi += '<button class="action-btn danger" title="Batalkan" data-action="cancel" data-id="' + r.id + '" data-kode="' + esc(r.kode_reservasi) + '"><i data-lucide="x-circle"></i></button>';
      } else {
        aksi += '<button class="action-btn" title="Detail" data-action="detail" data-id="' + r.id + '"><i data-lucide="eye"></i></button>';
      }

      html += '<tr>' +
        '<td><strong style="font-family:monospace;font-size:12px;">' + esc(r.kode_reservasi) + '</strong></td>' +
        '<td><div style="font-weight:600;">' + esc(r.member_nama || '-') + '</div>' +
          '<div class="text-muted" style="font-size:11px;">' + esc(r.nomor_anggota || '') + '</div></td>' +
        '<td style="font-size:12px;">' + esc(r.book_judul || '-') + '</td>' +
        '<td class="text-muted">' + formatTanggal(r.tanggal_reservasi) + '</td>' +
        '<td class="text-muted">' + formatTanggal(r.batas_pengambilan) + '</td>' +
        '<td>' + statusBadge(r.status) + '</td>' +
        '<td><div class="action-group" style="justify-content:center;">' + aksi + '</div></td>' +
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

  // ===== Load Options =====
  async function loadOptions() {
    if (optionsLoaded) return;
    try {
      var res = await fetch(API + '/options.php', { credentials: 'include' });
      var data = await res.json();
      if (!data.success) return;

      var selM = document.getElementById('member_id');
      while (selM.options.length > 1) selM.remove(1);
      (data.data.members || []).forEach(function (m) {
        selM.insertAdjacentHTML('beforeend',
          '<option value="' + m.id + '">' + esc(m.nama) + ' (' + esc(m.nomor_anggota) + ')</option>');
      });

      var selB = document.getElementById('book_id');
      while (selB.options.length > 1) selB.remove(1);
      (data.data.books || []).forEach(function (b) {
        selB.insertAdjacentHTML('beforeend',
          '<option value="' + b.id + '">' + esc(b.judul) + ' (' + esc(b.isbn || '-') + ')</option>');
      });

      optionsLoaded = true;
    } catch (e) { console.error(e); }
  }

  // ===== Form Submit =====
  formReservasi.addEventListener('submit', async function (e) {
    e.preventDefault();

    var payload = {
      member_id: document.getElementById('member_id').value,
      book_id: document.getElementById('book_id').value,
      tanggal_reservasi: document.getElementById('tanggal_reservasi').value,
      batas_pengambilan: document.getElementById('batas_pengambilan').value
    };

    document.querySelectorAll('.error-text').forEach(function (el) { el.textContent = ''; });
    document.querySelectorAll('.form-control').forEach(function (el) { el.classList.remove('is-invalid'); });

    btnSimpan.disabled = true;

    try {
      var res = await fetch(API + '/create.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'include',
        body: JSON.stringify(payload)
      });
      var data = await res.json();

      if (data.success) {
        showToast('Reservasi berhasil: ' + data.data.kode_reservasi, 'success');
        closeModal('modalForm');
        loadData();
        loadSummary();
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

  btnTambah.addEventListener('click', async function () {
    formReservasi.reset();
    document.getElementById('tanggal_reservasi').value = new Date().toISOString().slice(0, 10);
    var bp = new Date(); bp.setDate(bp.getDate() + 3);
    document.getElementById('batas_pengambilan').value = bp.toISOString().slice(0, 10);
    await loadOptions();
    openModal('modalForm');
  });

  // ===== Aksi Tabel =====
  tableBody.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-action]');
    if (!btn) return;
    var action = btn.getAttribute('data-action');
    var id = btn.getAttribute('data-id');
    var kode = btn.getAttribute('data-kode');

    if (action === 'detail') showDetail(id);
    if (action === 'approve') showApproveConfirm(id, kode);
    if (action === 'reject') showRejectConfirm(id, kode);
    if (action === 'cancel') showCancelConfirm(id, kode);
  });

  async function showDetail(id) {
    detailContent.innerHTML = '<div class="skeleton skeleton-line" style="height:200px;"></div>';
    openModal('modalDetail');

    try {
      var res = await fetch(API + '/detail.php?id=' + id, { credentials: 'include' });
      var data = await res.json();
      if (!data.success) { showToast(data.message, 'error'); return; }

      var r = data.data;
      detailContent.innerHTML =
        '<div style="margin-bottom:16px;padding-bottom:16px;border-bottom:1px solid var(--border);">' +
          '<div style="font-family:monospace;font-size:12px;color:var(--text-muted);">' + esc(r.kode_reservasi) + '</div>' +
          '<div style="margin-top:8px;">' + statusBadge(r.status) + '</div>' +
        '</div>' +
        '<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;font-size:13px;margin-bottom:16px;">' +
          '<div><span class="text-muted">Anggota:</span> <strong>' + esc(r.member_nama || '-') + '</strong></div>' +
          '<div><span class="text-muted">No. Anggota:</span> <strong>' + esc(r.nomor_anggota || '-') + '</strong></div>' +
          '<div><span class="text-muted">Email:</span> <strong>' + esc(r.member_email || '-') + '</strong></div>' +
          '<div><span class="text-muted">Telepon:</span> <strong>' + esc(r.member_telepon || '-') + '</strong></div>' +
          '<div><span class="text-muted">Tgl Reservasi:</span> <strong>' + formatTanggal(r.tanggal_reservasi) + '</strong></div>' +
          '<div><span class="text-muted">Batas Ambil:</span> <strong>' + formatTanggal(r.batas_pengambilan) + '</strong></div>' +
        '</div>' +
        '<div style="font-size:12px;font-weight:600;color:var(--text-muted);text-transform:uppercase;margin-bottom:8px;">Buku</div>' +
        '<div style="display:flex;gap:12px;align-items:center;">' +
          (r.cover_url
            ? '<img src="' + esc(r.cover_url) + '" style="width:60px;height:80px;object-fit:cover;border-radius:6px;">'
            : '<div style="width:60px;height:80px;background:var(--surface-hover);border-radius:6px;"></div>') +
          '<div>' +
            '<div style="font-weight:600;">' + esc(r.book_judul || '-') + '</div>' +
            '<div class="text-muted" style="font-size:12px;">' + esc(r.isbn || '') + '</div>' +
            '<div class="text-muted" style="font-size:12px;">Stok tersedia: ' + (r.stok_tersedia || 0) + '</div>' +
          '</div>' +
        '</div>';

      if (typeof lucide !== 'undefined') lucide.createIcons();
    } catch (e) {
      showToast('Gagal memuat detail', 'error');
    }
  }

  function showApproveConfirm(id, kode) {
    confirmTitle.textContent = 'Setujui Reservasi';
    confirmMessage.textContent = 'Setujui reservasi ' + kode + '?';
    confirmAction = function () { doAction('approve.php', id, 'Reservasi disetujui'); };
    openModal('modalConfirm');
  }

  function showRejectConfirm(id, kode) {
    confirmTitle.textContent = 'Tolak Reservasi';
    confirmMessage.textContent = 'Tolak reservasi ' + kode + '?';
    confirmAction = function () { doAction('reject.php', id, 'Reservasi ditolak'); };
    openModal('modalConfirm');
  }

  function showCancelConfirm(id, kode) {
    confirmTitle.textContent = 'Batalkan Reservasi';
    confirmMessage.textContent = 'Batalkan reservasi ' + kode + '?';
    confirmAction = function () { doAction('cancel.php', id, 'Reservasi dibatalkan'); };
    openModal('modalConfirm');
  }

  async function doAction(endpoint, id, successMsg) {
    try {
      var res = await fetch(API + '/' + endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'include',
        body: JSON.stringify({ id: id })
      });
      var data = await res.json();
      if (data.success) {
        showToast(successMsg, 'success');
        closeModal('modalConfirm');
        loadData();
        loadSummary();
      } else {
        showToast(data.message || 'Gagal', 'error');
      }
    } catch (e) {
      showToast('Tidak dapat terhubung ke server', 'error');
    }
  }

  btnConfirmAction.addEventListener('click', function () {
    if (typeof confirmAction === 'function') confirmAction();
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

  // ===== Init =====
  loadSummary();
  loadData();

})();