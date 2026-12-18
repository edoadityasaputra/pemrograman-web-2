/**
 * Books Module
 * E-Library MIKHB
 */
(function () {
  'use strict';

 var API = '/api/books';
  var PER_PAGE = 10;

  var state = {
    page: 1,
    search: '',
    kategori_id: '',
    penulis_id: '',
    penerbit_id: '',
    status: '',
    sort_by: 'created_at',
    sort_dir: 'desc',
    total_pages: 1,
    total: 0,
    items: []
  };

  var deleteTargetId = null;
  var optionsLoaded = false;

  var tableBody          = document.getElementById('tableBody');
  var totalInfo          = document.getElementById('totalInfo');
  var paginationInfo     = document.getElementById('paginationInfo');
  var paginationControls = document.getElementById('paginationControls');
  var searchInput        = document.getElementById('searchInput');
  var filterKategori     = document.getElementById('filterKategori');
  var filterPenulis      = document.getElementById('filterPenulis');
  var filterPenerbit     = document.getElementById('filterPenerbit');
  var filterStatus       = document.getElementById('filterStatus');
  var btnReset           = document.getElementById('btnReset');
  var btnTambahBuku      = document.getElementById('btnTambahBuku');
  var formBuku           = document.getElementById('formBuku');
  var modalFormTitle     = document.getElementById('modalFormTitle');
  var bookIdEl           = document.getElementById('bookId');
  var detailContent      = document.getElementById('detailContent');
  var deleteBookTitle    = document.getElementById('deleteBookTitle');
  var btnConfirmDelete   = document.getElementById('btnConfirmDelete');
  var btnSimpan          = document.getElementById('btnSimpan');
  var toastContainer     = document.getElementById('toastContainer');

  var coverFile     = document.getElementById('coverFile');
  var coverUrl      = document.getElementById('cover_url');
  var coverPreview  = document.getElementById('coverPreview');
  var btnPilihCover = document.getElementById('btnPilihCover');
  var btnHapusCover = document.getElementById('btnHapusCover');

  // ===== Toast =====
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

  // ===== Modal =====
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

  // ===== Escape =====
  function esc(str) {
    if (str === null || str === undefined) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  // ===== Badge =====
  function statusBadge(status) {
    var map = {
      'tersedia':       { cls: 'badge-success', label: 'Tersedia' },
      'dipinjam':       { cls: 'badge-warning', label: 'Dipinjam' },
      'tidak_tersedia': { cls: 'badge-danger',  label: 'Tidak Tersedia' }
    };
    var s = map[status] || map['tidak_tersedia'];
    return '<span class="badge ' + s.cls + '">' + s.label + '</span>';
  }

  // ===== Cover Preview =====
  function setCoverPreview(url) {
    if (url) {
      coverPreview.innerHTML = '<img src="' + esc(url) + '" alt="cover">';
      btnHapusCover.style.display = 'inline-flex';
    } else {
      coverPreview.innerHTML = '<i data-lucide="image"></i><span>Belum ada cover</span>';
      btnHapusCover.style.display = 'none';
    }
    if (typeof lucide !== 'undefined') lucide.createIcons();
  }

  function resetCover() {
    if (coverUrl) coverUrl.value = '';
    if (coverFile) coverFile.value = '';
    setCoverPreview('');
  }

  // ===== Pilih Cover =====
  if (btnPilihCover && coverFile) {
    btnPilihCover.addEventListener('click', function () {
      coverFile.click();
    });
  }

  if (coverFile) {
    coverFile.addEventListener('change', async function () {
      if (!coverFile.files.length) return;
      var file = coverFile.files[0];

      if (file.size > 2 * 1024 * 1024) {
        showToast('Ukuran file maksimal 2MB', 'error');
        coverFile.value = '';
        return;
      }
      var allowed = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
      if (allowed.indexOf(file.type) === -1) {
        showToast('Format harus JPG, PNG, atau WEBP', 'error');
        coverFile.value = '';
        return;
      }

      // Preview
      var reader = new FileReader();
      reader.onload = function (e) {
        coverPreview.innerHTML = '<img src="' + e.target.result + '" alt="preview">' +
          '<div class="cover-loading"><i data-lucide="loader-2"></i></div>';
        if (typeof lucide !== 'undefined') lucide.createIcons();
      };
      reader.readAsDataURL(file);

      // Upload
      btnPilihCover.disabled = true;
      var oldHtml = btnPilihCover.innerHTML;
      btnPilihCover.innerHTML = '<i data-lucide="loader-2"></i> Upload...';
      if (typeof lucide !== 'undefined') lucide.createIcons();

      try {
        var fd = new FormData();
        fd.append('cover', file);

        var res = await fetch(API + '/upload-cover.php', {
          method: 'POST',
          credentials: 'include',
          body: fd
        });
        var data = await res.json();

        if (data.success) {
          coverUrl.value = data.data.cover_url;
          setCoverPreview(data.data.cover_url);
          showToast('Cover berhasil di-upload', 'success');
        } else {
          showToast(data.message || 'Upload gagal', 'error');
          setCoverPreview(coverUrl.value);
        }
      } catch (e) {
        console.error(e);
        showToast('Tidak dapat terhubung ke server', 'error');
        setCoverPreview(coverUrl.value);
      } finally {
        btnPilihCover.disabled = false;
        btnPilihCover.innerHTML = oldHtml;
        if (typeof lucide !== 'undefined') lucide.createIcons();
        coverFile.value = '';
      }
    });
  }

  if (btnHapusCover) {
    btnHapusCover.addEventListener('click', function () {
      if (confirm('Hapus cover ini?')) resetCover();
    });
  }

  // ===== Skeleton =====
  function showSkeleton() {
    var html = '';
    for (var i = 0; i < 5; i++) {
      html += '<tr class="skeleton-row">' +
        '<td><div class="skeleton" style="width:40px;height:56px;"></div></td>' +
        '<td><div class="skeleton skeleton-line" style="width:80%;"></div></td>' +
        '<td><div class="skeleton skeleton-line" style="width:60%;"></div></td>' +
        '<td><div class="skeleton skeleton-line" style="width:70%;"></div></td>' +
        '<td><div class="skeleton skeleton-line" style="width:70%;"></div></td>' +
        '<td><div class="skeleton skeleton-line" style="width:40px;"></div></td>' +
        '<td><div class="skeleton skeleton-line" style="width:30px;"></div></td>' +
        '<td><div class="skeleton skeleton-line" style="width:60px;height:20px;"></div></td>' +
        '<td><div class="skeleton skeleton-line" style="width:80px;"></div></td>' +
        '</tr>';
    }
    tableBody.innerHTML = html;
  }

  function showEmpty() {
    tableBody.innerHTML =
      '<tr><td colspan="9"><div class="empty-state">' +
      '<i data-lucide="inbox"></i>' +
      '<h3>Belum ada buku</h3>' +
      '<p>Klik "Tambah Buku" untuk menambahkan koleksi</p>' +
      '</div></td></tr>';
    if (typeof lucide !== 'undefined') lucide.createIcons();
  }

  // ===== Render =====
  function renderTable(items) {
    if (!items.length) { showEmpty(); return; }

    var html = '';
    items.forEach(function (b) {
      var cover = b.cover_url
        ? '<img src="' + esc(b.cover_url) + '" class="book-cover" alt="cover">'
        : '<div class="book-cover" style="display:grid;place-items:center;color:var(--text-light);"><i data-lucide="image" style="width:16px;height:16px;"></i></div>';

      html += '<tr>' +
        '<td>' + cover + '</td>' +
        '<td><div class="book-title" title="' + esc(b.judul) + '">' + esc(b.judul) + '</div>' +
          '<div class="book-isbn">' + esc(b.isbn || '-') + '</div></td>' +
        '<td>' + esc(b.kategori_nama || '-') + '</td>' +
        '<td>' + esc(b.penulis_nama || '-') + '</td>' +
        '<td>' + esc(b.penerbit_nama || '-') + '</td>' +
        '<td>' + esc(b.tahun_terbit || '-') + '</td>' +
        '<td>' + esc(b.stok) + ' <span class="text-muted">(' + esc(b.stok_tersedia) + ')</span></td>' +
        '<td>' + statusBadge(b.status) + '</td>' +
        '<td><div class="action-group">' +
          '<button class="action-btn" title="Detail" data-action="detail" data-id="' + b.id + '"><i data-lucide="eye"></i></button>' +
          '<button class="action-btn" title="Edit" data-action="edit" data-id="' + b.id + '"><i data-lucide="edit-2"></i></button>' +
          '<button class="action-btn danger" title="Hapus" data-action="delete" data-id="' + b.id + '" data-title="' + esc(b.judul) + '"><i data-lucide="trash-2"></i></button>' +
        '</div></td>' +
        '</tr>';
    });
    tableBody.innerHTML = html;
    if (typeof lucide !== 'undefined') lucide.createIcons();
  }

  function renderPagination() {
    var totalPages = state.total_pages;
    var current = state.page;

    if (state.total === 0) {
      paginationInfo.textContent = 'Tidak ada data';
      paginationControls.innerHTML = '';
      return;
    }

    var from = (current - 1) * PER_PAGE + 1;
    var to = Math.min(current * PER_PAGE, state.total);
    paginationInfo.textContent = 'Menampilkan ' + from + '-' + to + ' dari ' + state.total + ' buku';

    var html = '<button class="pagination-btn" data-page="' + (current - 1) + '" ' + (current <= 1 ? 'disabled' : '') + '><i data-lucide="chevron-left" style="width:14px;height:14px;"></i></button>';

    var start = Math.max(1, current - 2);
    var end = Math.min(totalPages, current + 2);

    if (start > 1) {
      html += '<button class="pagination-btn" data-page="1">1</button>';
      if (start > 2) html += '<span style="padding:0 4px;color:var(--text-muted);">...</span>';
    }
    for (var i = start; i <= end; i++) {
      html += '<button class="pagination-btn ' + (i === current ? 'active' : '') + '" data-page="' + i + '">' + i + '</button>';
    }
    if (end < totalPages) {
      if (end < totalPages - 1) html += '<span style="padding:0 4px;color:var(--text-muted);">...</span>';
      html += '<button class="pagination-btn" data-page="' + totalPages + '">' + totalPages + '</button>';
    }
    html += '<button class="pagination-btn" data-page="' + (current + 1) + '" ' + (current >= totalPages ? 'disabled' : '') + '><i data-lucide="chevron-right" style="width:14px;height:14px;"></i></button>';

    paginationControls.innerHTML = html;
    if (typeof lucide !== 'undefined') lucide.createIcons();

    paginationControls.querySelectorAll('[data-page]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var p = parseInt(btn.getAttribute('data-page'));
        if (p >= 1 && p <= totalPages && p !== current) {
          state.page = p;
          loadData();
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

      var c = data.data.categories || [];
      var a = data.data.authors || [];
      var p = data.data.publishers || [];

      c.forEach(function (x) {
        filterKategori.insertAdjacentHTML('beforeend', '<option value="' + x.id + '">' + esc(x.nama) + '</option>');
      });
      a.forEach(function (x) {
        filterPenulis.insertAdjacentHTML('beforeend', '<option value="' + x.id + '">' + esc(x.nama) + '</option>');
      });
      p.forEach(function (x) {
        filterPenerbit.insertAdjacentHTML('beforeend', '<option value="' + x.id + '">' + esc(x.nama) + '</option>');
      });

      var katForm = document.getElementById('kategori_id');
      var penForm = document.getElementById('penulis_id');
      var penbForm = document.getElementById('penerbit_id');

      c.forEach(function (x) {
        katForm.insertAdjacentHTML('beforeend', '<option value="' + x.id + '">' + esc(x.nama) + '</option>');
      });
      a.forEach(function (x) {
        penForm.insertAdjacentHTML('beforeend', '<option value="' + x.id + '">' + esc(x.nama) + '</option>');
      });
      p.forEach(function (x) {
        penbForm.insertAdjacentHTML('beforeend', '<option value="' + x.id + '">' + esc(x.nama) + '</option>');
      });

      optionsLoaded = true;
    } catch (e) {
      console.error('Load options gagal:', e);
    }
  }

  // ===== Load Data =====
  async function loadData() {
    showSkeleton();

    var params = new URLSearchParams();
    params.append('page', state.page);
    params.append('per_page', PER_PAGE);
    if (state.search)      params.append('search', state.search);
    if (state.kategori_id) params.append('kategori_id', state.kategori_id);
    if (state.penulis_id)  params.append('penulis_id', state.penulis_id);
    if (state.penerbit_id) params.append('penerbit_id', state.penerbit_id);
    if (state.status)      params.append('status', state.status);
    params.append('sort_by', state.sort_by);
    params.append('sort_dir', state.sort_dir);

    try {
      var res = await fetch(API + '/list.php?' + params.toString(), { credentials: 'include' });
      var data = await res.json();

      if (!data.success) {
        showToast(data.message || 'Gagal memuat data', 'error');
        return;
      }

      state.items = data.data.items;
      state.total = data.data.total;
      state.total_pages = data.data.total_pages;

      renderTable(state.items);
      renderPagination();
      totalInfo.textContent = '(' + state.total + ' buku)';
    } catch (e) {
      console.error(e);
      showToast('Tidak dapat terhubung ke server', 'error');
    }
  }

  // ===== Form Submit =====
  formBuku.addEventListener('submit', async function (e) {
    e.preventDefault();

    var id = bookIdEl.value;

    // Ambil nilai dari form
    var payload = {
      judul: document.getElementById('judul').value.trim(),
      isbn: document.getElementById('isbn').value.trim(),
      kategori_id: document.getElementById('kategori_id').value,
      penulis_id: document.getElementById('penulis_id').value,
      penerbit_id: document.getElementById('penerbit_id').value,
      tahun_terbit: document.getElementById('tahun_terbit').value,
      bahasa: document.getElementById('bahasa').value.trim() || 'Indonesia',
      jumlah_halaman: document.getElementById('jumlah_halaman').value || 0,
      deskripsi: document.getElementById('deskripsi').value.trim(),
      cover_url: coverUrl ? coverUrl.value : '',
      stok: document.getElementById('stok').value || 0,
      status: document.getElementById('status').value || 'tersedia'
    };

    if (id) payload.id = id;

    // Debug log
    console.log('PAYLOAD:', JSON.stringify(payload));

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
          Object.keys(data.data.errors).forEach(function (field) {
            var input = document.getElementById(field);
            var err = document.getElementById('err-' + field);
            if (input) input.classList.add('is-invalid');
            if (err) err.textContent = data.data.errors[field];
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

  // ===== Aksi Tabel =====
  tableBody.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-action]');
    if (!btn) return;
    var action = btn.getAttribute('data-action');
    var id = btn.getAttribute('data-id');
    if (action === 'detail') showDetail(id);
    if (action === 'edit')   openEdit(id);
    if (action === 'delete') openDelete(id, btn.getAttribute('data-title'));
  });

  // ===== Detail =====
  async function showDetail(id) {
    detailContent.innerHTML = '<div class="skeleton skeleton-line" style="height:200px;"></div>';
    openModal('modalDetail');

    try {
      var res = await fetch(API + '/detail.php?id=' + id, { credentials: 'include' });
      var data = await res.json();
      if (!data.success) { showToast(data.message, 'error'); return; }

      var b = data.data;
      detailContent.innerHTML =
        '<div style="display:flex;gap:20px;margin-bottom:16px;">' +
          '<div style="flex-shrink:0;">' +
            (b.cover_url
              ? '<img src="' + esc(b.cover_url) + '" style="width:110px;height:150px;object-fit:cover;border-radius:8px;">'
              : '<div style="width:110px;height:150px;background:var(--surface-hover);border-radius:8px;display:grid;place-items:center;color:var(--text-light);"><i data-lucide="image" style="width:24px;height:24px;"></i></div>') +
          '</div>' +
          '<div style="flex:1;">' +
            '<h2 style="font-size:18px;font-weight:700;margin-bottom:4px;">' + esc(b.judul) + '</h2>' +
            '<p class="text-muted" style="font-size:13px;margin-bottom:12px;">' + esc(b.isbn || 'Tanpa ISBN') + '</p>' +
            statusBadge(b.status) +
          '</div>' +
        '</div>' +
        '<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;font-size:13px;">' +
          '<div><span class="text-muted">Kategori:</span> <strong>' + esc(b.kategori_nama || '-') + '</strong></div>' +
          '<div><span class="text-muted">Penulis:</span> <strong>' + esc(b.penulis_nama || '-') + '</strong></div>' +
          '<div><span class="text-muted">Penerbit:</span> <strong>' + esc(b.penerbit_nama || '-') + '</strong></div>' +
          '<div><span class="text-muted">Tahun:</span> <strong>' + esc(b.tahun_terbit || '-') + '</strong></div>' +
          '<div><span class="text-muted">Bahasa:</span> <strong>' + esc(b.bahasa || '-') + '</strong></div>' +
          '<div><span class="text-muted">Halaman:</span> <strong>' + esc(b.jumlah_halaman || 0) + '</strong></div>' +
          '<div><span class="text-muted">Stok:</span> <strong>' + esc(b.stok) + ' (' + esc(b.stok_tersedia) + ' tersedia)</strong></div>' +
        '</div>' +
        (b.deskripsi
          ? '<div style="margin-top:16px;padding-top:16px;border-top:1px solid var(--border);"><div class="text-muted" style="font-size:12px;margin-bottom:6px;">Deskripsi</div><p style="font-size:13px;line-height:1.6;">' + esc(b.deskripsi) + '</p></div>'
          : '');

      if (typeof lucide !== 'undefined') lucide.createIcons();
    } catch (e) {
      showToast('Gagal memuat detail', 'error');
    }
  }

  // ===== Edit =====
  async function openEdit(id) {
    await loadOptions();
    try {
      var res = await fetch(API + '/detail.php?id=' + id, { credentials: 'include' });
      var data = await res.json();
      if (!data.success) { showToast(data.message, 'error'); return; }

      var b = data.data;
      bookIdEl.value = b.id;
      document.getElementById('judul').value = b.judul || '';
      document.getElementById('isbn').value = b.isbn || '';
      document.getElementById('kategori_id').value = b.kategori_id || '';
      document.getElementById('penulis_id').value = b.penulis_id || '';
      document.getElementById('penerbit_id').value = b.penerbit_id || '';
      document.getElementById('tahun_terbit').value = b.tahun_terbit || '';
      document.getElementById('bahasa').value = b.bahasa || 'Indonesia';
      document.getElementById('jumlah_halaman').value = b.jumlah_halaman || 0;
      document.getElementById('deskripsi').value = b.deskripsi || '';
      document.getElementById('stok').value = b.stok || 0;
      document.getElementById('status').value = b.status || 'tersedia';

      if (coverFile) coverFile.value = '';
      if (coverUrl) coverUrl.value = b.cover_url || '';
      setCoverPreview(b.cover_url || '');

      modalFormTitle.textContent = 'Edit Buku';
      openModal('modalForm');
    } catch (e) {
      showToast('Gagal memuat data', 'error');
    }
  }

  // ===== Tambah =====
  btnTambahBuku.addEventListener('click', async function () {
    await loadOptions();
    formBuku.reset();
    bookIdEl.value = '';
    document.getElementById('bahasa').value = 'Indonesia';
    document.getElementById('tahun_terbit').value = new Date().getFullYear();
    document.getElementById('stok').value = 1;
    document.getElementById('status').value = 'tersedia';
    modalFormTitle.textContent = 'Tambah Buku';

    resetCover();

    document.querySelectorAll('.error-text').forEach(function (el) { el.textContent = ''; });
    document.querySelectorAll('.form-control').forEach(function (el) { el.classList.remove('is-invalid'); });

    openModal('modalForm');
  });

  // ===== Delete =====
  function openDelete(id, title) {
    deleteTargetId = id;
    deleteBookTitle.textContent = title;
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

  filterKategori.addEventListener('change', function () {
    state.kategori_id = filterKategori.value;
    state.page = 1;
    loadData();
  });
  filterPenulis.addEventListener('change', function () {
    state.penulis_id = filterPenulis.value;
    state.page = 1;
    loadData();
  });
  filterPenerbit.addEventListener('change', function () {
    state.penerbit_id = filterPenerbit.value;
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
    filterKategori.value = '';
    filterPenulis.value = '';
    filterPenerbit.value = '';
    filterStatus.value = '';
    state.search = '';
    state.kategori_id = '';
    state.penulis_id = '';
    state.penerbit_id = '';
    state.status = '';
    state.page = 1;
    loadData();
  });

  // ===== Init =====
  loadOptions().then(loadData);

})();