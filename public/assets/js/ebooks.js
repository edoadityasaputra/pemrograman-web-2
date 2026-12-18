/**
 * Ebooks Module
 * E-Library MIKHB
 */
(function () {
  'use strict';

  var API = '/api/ebooks';
  var PER_PAGE = 12;

  var state = {
    page: 1,
    search: '',
    format: '',
    status: '',
    total_pages: 1,
    total: 0,
    items: [],
    view: 'grid'
  };

  var deleteTargetId = null;
  var deleteTitle = '';
  var booksLoaded = false;
  var currentFileUrl = '';

  var tableContainer = document.getElementById('tableContainer');
  var gridContainer  = document.getElementById('gridContainer');
  var tableBody      = document.getElementById('tableBody');
  var ebookGrid      = document.getElementById('ebookGrid');
  var totalInfo      = document.getElementById('totalInfo');
  var totalInfoGrid  = document.getElementById('totalInfoGrid');
  var paginationInfo = document.getElementById('paginationInfo');
  var paginationControls = document.getElementById('paginationControls');
  var searchInput    = document.getElementById('searchInput');
  var filterFormat   = document.getElementById('filterFormat');
  var filterStatus   = document.getElementById('filterStatus');
  var btnReset       = document.getElementById('btnReset');
  var btnTambah      = document.getElementById('btnTambah');
  var viewTableBtn   = document.getElementById('viewTable');
  var viewGridBtn    = document.getElementById('viewGrid');
  var formEbook      = document.getElementById('formEbook');
  var modalTitle     = document.getElementById('modalTitle');
  var ebookIdEl      = document.getElementById('ebookId');
  var fileUrlEl      = document.getElementById('file_url');
  var ebookFile      = document.getElementById('ebookFile');
  var uploadZone     = document.getElementById('uploadZone');
  var fileInfo       = document.getElementById('fileInfo');
  var fileNameEl     = document.getElementById('fileName');
  var fileSizeEl     = document.getElementById('fileSize');
  var btnGantiFile   = document.getElementById('btnGantiFile');
  var btnSimpan      = document.getElementById('btnSimpan');
  var detailContent  = document.getElementById('detailContent');
  var deleteTitleEl  = document.getElementById('deleteTitle');
  var btnConfirmDelete = document.getElementById('btnConfirmDelete');
  var toastContainer = document.getElementById('toastContainer');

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

  function formatSize(kb) {
    if (!kb) return '-';
    if (kb < 1024) return kb + ' KB';
    return (kb / 1024).toFixed(2) + ' MB';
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

  function statusBadge(s) {
    return s === 'aktif'
      ? '<span class="badge badge-success">Aktif</span>'
      : '<span class="badge badge-muted">Nonaktif</span>';
  }

  function formatBadge(f) {
    return '<span class="badge badge-info" style="text-transform:uppercase;">' + esc(f || 'pdf') + '</span>';
  }

  // ===== View Toggle =====
  viewTableBtn.addEventListener('click', function () {
    state.view = 'table';
    viewTableBtn.classList.add('active');
    viewGridBtn.classList.remove('active');
    tableContainer.style.display = 'block';
    gridContainer.style.display = 'none';
    renderAll();
  });
  viewGridBtn.addEventListener('click', function () {
    state.view = 'grid';
    viewGridBtn.classList.add('active');
    viewTableBtn.classList.remove('active');
    tableContainer.style.display = 'none';
    gridContainer.style.display = 'block';
    renderAll();
  });

  // ===== Load Data =====
  async function loadData() {
    tableBody.innerHTML = '<tr><td colspan="7"><div class="empty-state" style="padding:20px;"><p class="text-muted">Memuat...</p></div></td></tr>';
    ebookGrid.innerHTML = '<div style="grid-column:1/-1;"><div class="empty-state" style="padding:20px;"><p class="text-muted">Memuat...</p></div></div>';

    var params = new URLSearchParams();
    params.append('page', state.page);
    params.append('per_page', PER_PAGE);
    if (state.search) params.append('search', state.search);
    if (state.format) params.append('format', state.format);
    if (state.status) params.append('status', state.status);

    try {
      var res = await fetch(API + '/files-list.php?' + params.toString(), { credentials: 'include' });
      var data = await res.json();
      if (!data.success) { showToast(data.message, 'error'); return; }

      state.items = data.data.items;
      state.total = data.data.total;
      state.total_pages = data.data.total_pages;

      renderAll();
      renderPagination();
    } catch (e) {
      console.error(e);
      showToast('Tidak dapat terhubung ke server', 'error');
    }
  }

  function renderAll() {
    totalInfo.textContent = '(' + state.total + ')';
    totalInfoGrid.textContent = '(' + state.total + ')';

    if (state.view === 'table') {
      renderTable(state.items);
    } else {
      renderGrid(state.items);
    }
  }

  function renderTable(items) {
    if (!items.length) {
      tableBody.innerHTML = '<tr><td colspan="7"><div class="empty-state"><i data-lucide="inbox"></i><h3>Belum ada e-book</h3><p>Klik "Upload E-Book" untuk memulai</p></div></td></tr>';
      if (typeof lucide !== 'undefined') lucide.createIcons();
      return;
    }

    var html = '';
    items.forEach(function (ef) {
      var cover = ef.cover_url
        ? '<img src="' + esc(ef.cover_url) + '" class="book-cover" alt="cover">'
        : '<div class="book-cover" style="display:grid;place-items:center;color:var(--text-light);"><i data-lucide="file-text" style="width:16px;height:16px;"></i></div>';

      html += '<tr>' +
        '<td>' + cover + '</td>' +
        '<td><div class="book-title">' + esc(ef.judul || '-') + '</div>' +
          '<div class="book-isbn">' + esc(ef.isbn || '-') + '</div></td>' +
        '<td>' + formatBadge(ef.format) + '</td>' +
        '<td class="text-muted">' + formatSize(ef.ukuran_file) + '</td>' +
        '<td class="text-muted">' + formatTanggal(ef.uploaded_at) + '</td>' +
        '<td>' + statusBadge(ef.status) + '</td>' +
        '<td><div class="action-group">' +
          '<button class="action-btn" title="Lihat" data-action="view" data-url="' + esc(ef.file_url) + '"><i data-lucide="eye"></i></button>' +
          '<button class="action-btn" title="Download" data-action="download" data-url="' + esc(ef.file_url) + '"><i data-lucide="download"></i></button>' +
          '<button class="action-btn" title="Edit" data-action="edit" data-id="' + ef.id + '"><i data-lucide="edit-2"></i></button>' +
          '<button class="action-btn danger" title="Hapus" data-action="delete" data-id="' + ef.id + '" data-title="' + esc(ef.judul || '') + '"><i data-lucide="trash-2"></i></button>' +
        '</div></td>' +
        '</tr>';
    });
    tableBody.innerHTML = html;
    if (typeof lucide !== 'undefined') lucide.createIcons();
  }

  function renderGrid(items) {
    if (!items.length) {
      ebookGrid.innerHTML = '<div style="grid-column:1/-1;"><div class="empty-state"><i data-lucide="inbox"></i><h3>Belum ada e-book</h3><p>Klik "Upload E-Book" untuk memulai</p></div></div>';
      if (typeof lucide !== 'undefined') lucide.createIcons();
      return;
    }

    var html = '';
    items.forEach(function (ef) {
      var cover = ef.cover_url
        ? '<img src="' + esc(ef.cover_url) + '" alt="cover">'
        : '<i data-lucide="file-text" style="width:32px;height:32px;color:var(--text-light);"></i>';

      html += '<div class="ebook-card">' +
        '<div class="ebook-cover">' +
          cover +
          '<div class="format-badge">' + esc(ef.format || 'pdf') + '</div>' +
        '</div>' +
        '<div class="ebook-body">' +
          '<div class="ebook-title">' + esc(ef.judul || '-') + '</div>' +
          '<div class="ebook-meta">' + formatSize(ef.ukuran_file) + ' • ' + formatTanggal(ef.uploaded_at) + '</div>' +
          '<div style="margin-bottom:8px;">' + statusBadge(ef.status) + '</div>' +
          '<div class="ebook-actions">' +
            '<button data-action="view" data-url="' + esc(ef.file_url) + '" title="Lihat"><i data-lucide="eye"></i></button>' +
            '<button data-action="download" data-url="' + esc(ef.file_url) + '" title="Download"><i data-lucide="download"></i></button>' +
            '<button data-action="edit" data-id="' + ef.id + '" title="Edit"><i data-lucide="edit-2"></i></button>' +
            '<button class="danger" data-action="delete" data-id="' + ef.id + '" data-title="' + esc(ef.judul || '') + '" title="Hapus"><i data-lucide="trash-2"></i></button>' +
          '</div>' +
        '</div>' +
        '</div>';
    });
    ebookGrid.innerHTML = html;
    if (typeof lucide !== 'undefined') lucide.createIcons();

    // Aksi di grid
    ebookGrid.querySelectorAll('[data-action]').forEach(function (btn) {
      btn.addEventListener('click', handleAction);
    });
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
  tableBody.addEventListener('click', handleAction);
  ebookGrid.addEventListener('click', handleAction);

  function handleAction(e) {
    var btn = e.target.closest('[data-action]');
    if (!btn) return;
    var action = btn.getAttribute('data-action');
    var id = btn.getAttribute('data-id');
    var url = btn.getAttribute('data-url');
    var title = btn.getAttribute('data-title');

    if (action === 'view') {
      window.open(url, '_blank');
    } else if (action === 'download') {
      var a = document.createElement('a');
      a.href = url;
      a.download = '';
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
    } else if (action === 'edit') {
      openEdit(id);
    } else if (action === 'delete') {
      openDelete(id, title);
    }
  }

  // ===== Load Buku Options =====
  async function loadBooks() {
    if (booksLoaded) return;
    try {
      var res = await fetch('/api/books/list.php?per_page=100', { credentials: 'include' });
      var data = await res.json();
      if (!data.success) return;

      var sel = document.getElementById('book_id');
      while (sel.options.length > 1) sel.remove(1);

      (data.data.items || []).forEach(function (b) {
        sel.insertAdjacentHTML('beforeend',
          '<option value="' + b.id + '">' + esc(b.judul) + ' (' + esc(b.isbn || '-') + ')</option>');
      });
      booksLoaded = true;
    } catch (e) { console.error(e); }
  }

  // ===== Upload File =====
  uploadZone.addEventListener('click', function () {
    ebookFile.click();
  });
  btnGantiFile.addEventListener('click', function () {
    ebookFile.click();
  });

  ebookFile.addEventListener('change', async function () {
    if (!ebookFile.files.length) return;
    var file = ebookFile.files[0];

    // Validasi client
    if (file.size > 50 * 1024 * 1024) {
      showToast('Ukuran file maksimal 50MB', 'error');
      ebookFile.value = '';
      return;
    }

    var allowed = ['pdf','epub','mobi'];
    var ext = file.name.split('.').pop().toLowerCase();
    if (allowed.indexOf(ext) === -1) {
      showToast('Format harus PDF, EPUB, atau MOBI', 'error');
      ebookFile.value = '';
      return;
    }

    // Tampilkan info file
    fileNameEl.textContent = file.name;
    fileSizeEl.textContent = (file.size / 1024 / 1024).toFixed(2) + ' MB';
    uploadZone.style.display = 'none';
    fileInfo.style.display = 'flex';

    // Upload
    try {
      var fd = new FormData();
      fd.append('ebook', file);

      var res = await fetch(API + '/upload.php', {
        method: 'POST',
        credentials: 'include',
        body: fd
      });
      var data = await res.json();

      if (data.success) {
        fileUrlEl.value = data.data.file_url;
        currentFileUrl = data.data.file_url;
        showToast('File berhasil di-upload', 'success');
      } else {
        showToast(data.message || 'Upload gagal', 'error');
        uploadZone.style.display = 'block';
        fileInfo.style.display = 'none';
        fileUrlEl.value = '';
      }
    } catch (e) {
      console.error(e);
      showToast('Tidak dapat terhubung ke server', 'error');
      uploadZone.style.display = 'block';
      fileInfo.style.display = 'none';
    } finally {
      ebookFile.value = '';
    }
  });

  // ===== Form Submit =====
  formEbook.addEventListener('submit', async function (e) {
    e.preventDefault();

    var id = ebookIdEl.value;
    var payload = {
      book_id: document.getElementById('book_id').value,
      file_url: fileUrlEl.value,
      deskripsi: document.getElementById('deskripsi').value.trim(),
      status: document.getElementById('status').value
    };

    if (id) payload.id = id;

    document.querySelectorAll('.error-text').forEach(function (el) { el.textContent = ''; });
    document.querySelectorAll('.form-control').forEach(function (el) { el.classList.remove('is-invalid'); });

    btnSimpan.disabled = true;

    try {
      var url = id ? API + '/files-update.php' : API + '/files-create.php';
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

  btnTambah.addEventListener('click', async function () {
    formEbook.reset();
    ebookIdEl.value = '';
    fileUrlEl.value = '';
    currentFileUrl = '';
    uploadZone.style.display = 'block';
    fileInfo.style.display = 'none';
    modalTitle.textContent = 'Upload E-Book';
    document.getElementById('status').value = 'aktif';

    document.querySelectorAll('.error-text').forEach(function (el) { el.textContent = ''; });
    document.querySelectorAll('.form-control').forEach(function (el) { el.classList.remove('is-invalid'); });

    await loadBooks();
    openModal('modalForm');
  });

  async function openEdit(id) {
    try {
      var res = await fetch(API + '/files-detail.php?id=' + id, { credentials: 'include' });
      var data = await res.json();
      if (!data.success) { showToast(data.message, 'error'); return; }

      var ef = data.data;
      ebookIdEl.value = ef.id;
      fileUrlEl.value = ef.file_url || '';
      currentFileUrl = ef.file_url || '';

      await loadBooks();
      document.getElementById('book_id').value = ef.book_id || '';
      document.getElementById('deskripsi').value = ef.deskripsi || '';
      document.getElementById('status').value = ef.status || 'aktif';

      // Tampilkan info file existing
      fileNameEl.textContent = ef.file_url.split('/').pop();
      fileSizeEl.textContent = formatSize(ef.ukuran_file);
      uploadZone.style.display = 'none';
      fileInfo.style.display = 'flex';

      modalTitle.textContent = 'Edit E-Book';
      openModal('modalForm');
    } catch (e) {
      showToast('Gagal memuat data', 'error');
    }
  }

  function openDelete(id, title) {
    deleteTargetId = id;
    deleteTitleEl.textContent = title;
    openModal('modalDelete');
  }

  btnConfirmDelete.addEventListener('click', async function () {
    if (!deleteTargetId) return;
    btnConfirmDelete.disabled = true;

    try {
      var res = await fetch(API + '/files-delete.php', {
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

  filterFormat.addEventListener('change', function () {
    state.format = filterFormat.value;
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
    filterFormat.value = '';
    filterStatus.value = '';
    state.search = '';
    state.format = '';
    state.status = '';
    state.page = 1;
    loadData();
  });

  // ===== Init =====
  loadData();

})();