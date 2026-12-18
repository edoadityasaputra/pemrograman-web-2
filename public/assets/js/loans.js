/**
 * Loans Module
 * E-Library MIKHB
 */
(function () {
  'use strict';

  var API = '/api/loans';
  var PER_PAGE = 10;

  var state = {
    page: 1,
    search: '',
    status: '',
    tgl_dari: '',
    tgl_sampai: '',
    total_pages: 1,
    total: 0
  };

  var selectedBooks = [];
  var allBooks = [];
  var confirmAction = null;

  // Elemen
  var tableBody          = document.getElementById('tableBody');
  var totalInfo          = document.getElementById('totalInfo');
  var paginationInfo     = document.getElementById('paginationInfo');
  var paginationControls = document.getElementById('paginationControls');
  var searchInput        = document.getElementById('searchInput');
  var filterStatus       = document.getElementById('filterStatus');
  var filterDari         = document.getElementById('filterDari');
  var filterSampai       = document.getElementById('filterSampai');
  var btnReset           = document.getElementById('btnReset');
  var btnTambah          = document.getElementById('btnTambah');
  var formLoan           = document.getElementById('formLoan');
  var modalFormTitle     = document.getElementById('modalFormTitle');
  var detailContent      = document.getElementById('detailContent');
  var btnSimpan          = document.getElementById('btnSimpan');
  var toastContainer     = document.getElementById('toastContainer');
  var bookPickerList     = document.getElementById('bookPickerList');
  var bookSearch         = document.getElementById('bookSearch');
  var selectedBooksEl    = document.getElementById('selectedBooks');
  var confirmTitle       = document.getElementById('confirmTitle');
  var confirmMessage     = document.getElementById('confirmMessage');
  var btnConfirmAction   = document.getElementById('btnConfirmAction');

  // ===== Helper =====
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

  // Format: "06 Okt 2026, 14:06"
  function formatTanggalJam(d) {
    if (!d) return '-';
    var dt = new Date(d.replace(' ', 'T'));
    var bulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    var jam = String(dt.getHours()).padStart(2, '0');
    var menit = String(dt.getMinutes()).padStart(2, '0');
    return dt.getDate() + ' ' + bulan[dt.getMonth()] + ' ' + dt.getFullYear() + ', ' + jam + ':' + menit;
  }

  // Format durasi: "1 hari 19 jam" atau "5 jam 30 menit" atau "45 menit"
  function formatDurasi(detik) {
    if (!detik || detik < 0) return '-';
    var hari  = Math.floor(detik / 86400);
    var jam   = Math.floor((detik % 86400) / 3600);
    var menit = Math.floor((detik % 3600) / 60);

    var parts = [];
    if (hari > 0)  parts.push(hari + ' hari');
    if (jam > 0)   parts.push(jam + ' jam');
    if (menit > 0 && hari === 0) parts.push(menit + ' menit');

    if (parts.length === 0) return '< 1 menit';
    return parts.join(' ');
  }

  function formatRupiah(n) {
    return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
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
  document.querySelectorAll('.modal-overlay').forEach(function (overlay) {
    overlay.addEventListener('click', function (e) {
      if (e.target === overlay) closeModal(overlay.id);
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
      'menunggu':    { cls: 'badge-muted',   label: 'Menunggu' },
      'dipinjam':    { cls: 'badge-warning', label: 'Dipinjam' },
      'selesai':     { cls: 'badge-success', label: 'Selesai' },
      'terlambat':   { cls: 'badge-danger',  label: 'Terlambat' },
      'dibatalkan':  { cls: 'badge-muted',   label: 'Dibatalkan' }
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

      document.getElementById('sumTotal').textContent = data.data.total;
      document.getElementById('sumDipinjam').textContent = data.data.dipinjam;
      document.getElementById('sumSelesai').textContent = data.data.selesai;
      document.getElementById('sumTerlambat').textContent = data.data.terlambat;
    } catch (e) { console.error(e); }
  }

  // ===== Load Data =====
  async function loadData() {
    tableBody.innerHTML = '<tr><td colspan="8"><div class="empty-state" style="padding:20px;"><p class="text-muted">Memuat...</p></div></td></tr>';

    var params = new URLSearchParams();
    params.append('page', state.page);
    params.append('per_page', PER_PAGE);
    if (state.search) params.append('search', state.search);
    if (state.status) params.append('status', state.status);
    if (state.tgl_dari) params.append('tgl_dari', state.tgl_dari);
    if (state.tgl_sampai) params.append('tgl_sampai', state.tgl_sampai);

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
      tableBody.innerHTML = '<tr><td colspan="8"><div class="empty-state"><i data-lucide="inbox"></i><h3>Belum ada peminjaman</h3><p>Klik "Transaksi Peminjaman" untuk memulai</p></div></td></tr>';
      if (typeof lucide !== 'undefined') lucide.createIcons();
      return;
    }

    var html = '';
    items.forEach(function (l) {
      var bukuText = l.judul_buku || '-';
      if (bukuText.length > 40) bukuText = bukuText.substring(0, 40) + '...';

      // Tampilkan jam pinjam di bawah tanggal
      var tanggalPinjamHtml = formatTanggal(l.tanggal_pinjam);
      if (l.waktu_pinjam) {
        var jamPinjam = l.waktu_pinjam.substring(11, 16); // "HH:MM"
        tanggalPinjamHtml += '<div style="font-size:11px;color:var(--text-light);">' + jamPinjam + ' WIB</div>';
      }

      // Tampilkan durasi kalau sudah selesai
      var durasiHtml = '';
      if (l.waktu_pinjam && l.waktu_kembali) {
        var detik = Math.floor((new Date(l.waktu_kembali.replace(' ', 'T')) - new Date(l.waktu_pinjam.replace(' ', 'T'))) / 1000);
        durasiHtml = '<div style="font-size:11px;color:var(--success);">' + formatDurasi(detik) + '</div>';
      }

      html += '<tr>' +
        '<td><strong style="font-family:monospace;font-size:12px;">' + esc(l.kode_transaksi) + '</strong></td>' +
        '<td><div style="font-weight:600;">' + esc(l.member_nama || '-') + '</div>' +
          '<div class="text-muted" style="font-size:11px;">' + esc(l.nomor_anggota || '') + '</div></td>' +
        '<td><div style="font-size:13px;">' + esc(bukuText) + '</div>' +
          '<div class="text-muted" style="font-size:11px;">' + (l.jumlah_buku || 0) + ' buku</div></td>' +
        '<td class="text-muted">' + tanggalPinjamHtml + '</td>' +
        '<td class="text-muted">' + formatTanggal(l.tanggal_jatuh_tempo) + '</td>' +
        '<td>' + statusBadge(l.status) + durasiHtml + '</td>' +
        '<td class="text-muted">' + esc(l.petugas_nama || '-') + '</td>' +
        '<td><div class="action-group">' +
          '<button class="action-btn" title="Detail" data-action="detail" data-id="' + l.id + '"><i data-lucide="eye"></i></button>' +
          (l.status === 'dipinjam' || l.status === 'menunggu'
            ? '<button class="action-btn danger" title="Batalkan" data-action="cancel" data-id="' + l.id + '" data-kode="' + esc(l.kode_transaksi) + '"><i data-lucide="x-circle"></i></button>'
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

  // ===== Load Options =====
  async function loadMemberOptions() {
    try {
      var res = await fetch(API + '/options.php', { credentials: 'include' });
      var data = await res.json();
      if (!data.success) return;

      var sel = document.getElementById('member_id');
      while (sel.options.length > 1) sel.remove(1);

      (data.data.members || []).forEach(function (m) {
        sel.insertAdjacentHTML('beforeend',
          '<option value="' + m.id + '">' + esc(m.nama) + ' (' + esc(m.nomor_anggota) + ')</option>');
      });

      allBooks = data.data.books || [];
      renderBookPicker();
    } catch (e) { console.error(e); }
  }

  function renderBookPicker(filter) {
    filter = (filter || '').toLowerCase();
    var books = allBooks;
    if (filter) {
      books = allBooks.filter(function (b) {
        return (b.judul || '').toLowerCase().indexOf(filter) !== -1 ||
               (b.isbn || '').toLowerCase().indexOf(filter) !== -1;
      });
    }

    if (!books.length) {
      bookPickerList.innerHTML = '<div class="empty-state" style="padding:20px;"><p class="text-muted">Tidak ada buku tersedia</p></div>';
      return;
    }

    var html = '';
    books.forEach(function (b) {
      var checked = selectedBooks.indexOf(b.id) !== -1 ? 'checked' : '';
      html += '<label class="book-picker-item">' +
        '<input type="checkbox" data-book-id="' + b.id + '" ' + checked + '>' +
        '<div style="flex:1;min-width:0;">' +
          '<div class="book-picker-item-title">' + esc(b.judul) + '</div>' +
          '<div class="book-picker-item-sub">' + esc(b.isbn || 'Tanpa ISBN') + ' — Stok: ' + b.stok_tersedia + '</div>' +
        '</div>' +
        '</label>';
    });
    bookPickerList.innerHTML = html;

    bookPickerList.querySelectorAll('input[type="checkbox"]').forEach(function (cb) {
      cb.addEventListener('change', function () {
        var bid = parseInt(cb.getAttribute('data-book-id'));
        toggleBook(bid, cb.checked);
      });
    });
  }

  function toggleBook(id, checked) {
    if (checked) {
      if (selectedBooks.indexOf(id) === -1) selectedBooks.push(id);
    } else {
      var idx = selectedBooks.indexOf(id);
      if (idx !== -1) selectedBooks.splice(idx, 1);
    }
    renderSelectedBooks();
  }

  function renderSelectedBooks() {
    if (!selectedBooks.length) {
      selectedBooksEl.innerHTML = '';
      return;
    }
    var html = '';
    selectedBooks.forEach(function (id) {
      var b = allBooks.filter(function (x) { return x.id === id; })[0];
      var title = b ? b.judul : 'Buku #' + id;
      html += '<div class="selected-book-chip">' +
        '<span>' + esc(title) + '</span>' +
        '<button type="button" data-remove-book="' + id + '"><i data-lucide="x" style="width:14px;height:14px;"></i></button>' +
        '</div>';
    });
    selectedBooksEl.innerHTML = html;

    selectedBooksEl.querySelectorAll('[data-remove-book]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var bid = parseInt(btn.getAttribute('data-remove-book'));
        var idx = selectedBooks.indexOf(bid);
        if (idx !== -1) selectedBooks.splice(idx, 1);
        renderBookPicker(bookSearch.value);
        renderSelectedBooks();
      });
    });

    if (typeof lucide !== 'undefined') lucide.createIcons();
  }

  bookSearch.addEventListener('input', function () {
    renderBookPicker(bookSearch.value);
  });

  // ===== Form Submit =====
  formLoan.addEventListener('submit', async function (e) {
    e.preventDefault();

    var payload = {
      member_id: document.getElementById('member_id').value,
      book_ids: selectedBooks,
      tanggal_pinjam: document.getElementById('tanggal_pinjam').value,
      tanggal_jatuh_tempo: document.getElementById('tanggal_jatuh_tempo').value,
      catatan: document.getElementById('catatan').value.trim()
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
        showToast('Peminjaman berhasil: ' + data.data.kode_transaksi, 'success');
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

  // ===== Tambah =====
  btnTambah.addEventListener('click', async function () {
    formLoan.reset();
    document.getElementById('tanggal_pinjam').value = new Date().toISOString().slice(0, 10);
    var jt = new Date(); jt.setDate(jt.getDate() + 7);
    document.getElementById('tanggal_jatuh_tempo').value = jt.toISOString().slice(0, 10);
    selectedBooks = [];
    renderSelectedBooks();

    await loadMemberOptions();
    openModal('modalForm');
  });

  // ===== Aksi Tabel =====
  tableBody.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-action]');
    if (!btn) return;
    var action = btn.getAttribute('data-action');
    var id = btn.getAttribute('data-id');

    if (action === 'detail') showDetail(id);
    if (action === 'cancel') showCancelConfirm(id, btn.getAttribute('data-kode'));
  });

  async function showDetail(id) {
    detailContent.innerHTML = '<div class="skeleton skeleton-line" style="height:200px;"></div>';
    openModal('modalDetail');

    try {
      var res = await fetch(API + '/detail.php?id=' + id, { credentials: 'include' });
      var data = await res.json();
      if (!data.success) { showToast(data.message, 'error'); return; }

      var l = data.data;
      var itemsHtml = '';
      (l.items || []).forEach(function (it) {
        itemsHtml += '<div style="display:flex;gap:10px;padding:8px 0;border-bottom:1px solid var(--border);">' +
          (it.cover_url
            ? '<img src="' + esc(it.cover_url) + '" style="width:36px;height:50px;object-fit:cover;border-radius:4px;">'
            : '<div style="width:36px;height:50px;background:var(--surface-hover);border-radius:4px;"></div>') +
          '<div style="flex:1;">' +
            '<div style="font-weight:600;font-size:13px;">' + esc(it.judul) + '</div>' +
            '<div class="text-muted" style="font-size:11px;">' + esc(it.isbn || '') + '</div>' +
          '</div>' +
        '</div>';
      });

      // ===== Waktu & Durasi =====
      var waktuPinjamHtml = l.waktu_pinjam
        ? formatTanggalJam(l.waktu_pinjam)
        : formatTanggal(l.tanggal_pinjam);

      var waktuKembaliHtml = l.waktu_kembali
        ? formatTanggalJam(l.waktu_kembali)
        : (l.tanggal_kembali ? formatTanggal(l.tanggal_kembali) : '-');

      // Hitung durasi dari waktu_kembali - waktu_pinjam
      var durasiBoxHtml = '';
      if (l.waktu_pinjam && l.waktu_kembali) {
        var detik = Math.floor((new Date(l.waktu_kembali.replace(' ', 'T')) - new Date(l.waktu_pinjam.replace(' ', 'T'))) / 1000);
        durasiBoxHtml =
          '<div style="margin-top:12px;padding:12px;background:var(--primary-light);border-radius:var(--radius);font-size:13px;color:var(--primary);">' +
            '<strong>Durasi Peminjaman:</strong> ' + formatDurasi(detik) +
          '</div>';
      }

      detailContent.innerHTML =
        '<div style="margin-bottom:16px;padding-bottom:16px;border-bottom:1px solid var(--border);">' +
          '<div style="font-family:monospace;font-size:12px;color:var(--text-muted);">' + esc(l.kode_transaksi) + '</div>' +
          '<div style="font-size:16px;font-weight:700;margin-top:4px;">' + esc(l.member_nama || '-') + '</div>' +
          '<div class="text-muted" style="font-size:12px;">' + esc(l.nomor_anggota || '') + '</div>' +
          '<div style="margin-top:8px;">' + statusBadge(l.status) + '</div>' +
        '</div>' +
        '<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;font-size:13px;margin-bottom:16px;">' +
          '<div><span class="text-muted">Waktu Pinjam:</span><br><strong>' + waktuPinjamHtml + '</strong></div>' +
          '<div><span class="text-muted">Jatuh Tempo:</span><br><strong>' + formatTanggal(l.tanggal_jatuh_tempo) + '</strong></div>' +
          '<div><span class="text-muted">Waktu Kembali:</span><br><strong>' + waktuKembaliHtml + '</strong></div>' +
          '<div><span class="text-muted">Petugas:</span><br><strong>' + esc(l.petugas_nama || '-') + '</strong></div>' +
        '</div>' +
        durasiBoxHtml +
        '<div style="font-size:12px;font-weight:600;color:var(--text-muted);text-transform:uppercase;margin:16px 0 8px;">Daftar Buku</div>' +
        itemsHtml +
        (l.catatan ? '<div style="margin-top:16px;padding-top:16px;border-top:1px solid var(--border);"><div class="text-muted" style="font-size:12px;margin-bottom:4px;">Catatan</div><p style="font-size:13px;">' + esc(l.catatan) + '</p></div>' : '');

      if (typeof lucide !== 'undefined') lucide.createIcons();
    } catch (e) {
      showToast('Gagal memuat detail', 'error');
    }
  }

  function showCancelConfirm(id, kode) {
    confirmTitle.textContent = 'Batalkan Peminjaman';
    confirmMessage.textContent = 'Yakin ingin membatalkan peminjaman ' + kode + '? Stok buku akan dikembalikan.';
    confirmAction = async function () {
      try {
        var res = await fetch(API + '/cancel.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          credentials: 'include',
          body: JSON.stringify({ id: id })
        });
        var data = await res.json();
        if (data.success) {
          showToast(data.message, 'success');
          closeModal('modalConfirm');
          loadData();
          loadSummary();
        } else {
          showToast(data.message || 'Gagal', 'error');
        }
      } catch (e) {
        showToast('Tidak dapat terhubung ke server', 'error');
      }
    };
    openModal('modalConfirm');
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

  filterDari.addEventListener('change', function () {
    state.tgl_dari = filterDari.value;
    state.page = 1;
    loadData();
  });

  filterSampai.addEventListener('change', function () {
    state.tgl_sampai = filterSampai.value;
    state.page = 1;
    loadData();
  });

  btnReset.addEventListener('click', function () {
    searchInput.value = '';
    filterStatus.value = '';
    filterDari.value = '';
    filterSampai.value = '';
    state.search = '';
    state.status = '';
    state.tgl_dari = '';
    state.tgl_sampai = '';
    state.page = 1;
    loadData();
  });

  // ===== Init =====
  loadSummary();
  loadData();

})();