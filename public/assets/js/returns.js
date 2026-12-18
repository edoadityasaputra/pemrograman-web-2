/**
 * Returns Module
 * E-Library MIKHB
 */
(function () {
  'use strict';

  var API = '/api/returns';
  var API_LOANS = '/api/loans';
  var PER_PAGE = 10;

  var state = {
    page: 1,
    search: '',
    kondisi: '',
    tgl_dari: '',
    tgl_sampai: '',
    total_pages: 1,
    total: 0
  };

  var selectedLoan = null;
  var searchTimer = null;
  var loansCache = [];

  var tableBody          = document.getElementById('tableBody');
  var totalInfo          = document.getElementById('totalInfo');
  var paginationInfo     = document.getElementById('paginationInfo');
  var paginationControls = document.getElementById('paginationControls');
  var searchInput        = document.getElementById('searchInput');
  var filterKondisi      = document.getElementById('filterKondisi');
  var filterDari         = document.getElementById('filterDari');
  var filterSampai       = document.getElementById('filterSampai');
  var btnReset           = document.getElementById('btnReset');
  var btnProses          = document.getElementById('btnProses');
  var detailContent      = document.getElementById('detailContent');
  var toastContainer     = document.getElementById('toastContainer');
  var loanSearchEl       = document.getElementById('loanSearch');
  var loanSearchResult   = document.getElementById('loanSearchResult');
  var stepCari           = document.getElementById('stepCari');
  var stepDetail         = document.getElementById('stepDetail');
  var modalFooter        = document.getElementById('modalFooter');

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

  function formatTanggalJam(d) {
    if (!d) return '-';
    var dt = new Date(d.replace(' ', 'T'));
    var bulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    var jam = String(dt.getHours()).padStart(2, '0');
    var menit = String(dt.getMinutes()).padStart(2, '0');
    return dt.getDate() + ' ' + bulan[dt.getMonth()] + ' ' + dt.getFullYear() + ', ' + jam + ':' + menit;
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

  function kondisiBadge(k) {
    var map = {
      'baik':   { cls: 'badge-success', label: 'Baik' },
      'rusak':  { cls: 'badge-warning', label: 'Rusak' },
      'hilang': { cls: 'badge-danger',  label: 'Hilang' }
    };
    var s = map[k] || map['baik'];
    return '<span class="badge ' + s.cls + '">' + s.label + '</span>';
  }

  async function loadSummary() {
    try {
      var res = await fetch(API + '/summary.php', { credentials: 'include' });
      var data = await res.json();
      if (!data.success) return;
      document.getElementById('sumHariIni').textContent = data.data.hari_ini;
      document.getElementById('sumTerlambat').textContent = data.data.terlambat;
      document.getElementById('sumDenda').textContent = formatRupiah(data.data.total_denda);
      document.getElementById('sumRusak').textContent = data.data.rusak + data.data.hilang;
    } catch (e) { console.error(e); }
  }

  async function loadData() {
    tableBody.innerHTML = '<tr><td colspan="8"><div class="empty-state" style="padding:20px;"><p class="text-muted">Memuat...</p></div></td></tr>';

    var params = new URLSearchParams();
    params.append('page', state.page);
    params.append('per_page', PER_PAGE);
    if (state.search) params.append('search', state.search);
    if (state.kondisi) params.append('kondisi', state.kondisi);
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
      tableBody.innerHTML = '<tr><td colspan="8"><div class="empty-state"><i data-lucide="inbox"></i><h3>Belum ada pengembalian</h3><p>Riwayat pengembalian akan muncul di sini</p></div></td></tr>';
      if (typeof lucide !== 'undefined') lucide.createIcons();
      return;
    }

    var html = '';
    items.forEach(function (r) {
      var bukuText = r.judul_buku || '-';
      if (bukuText.length > 35) bukuText = bukuText.substring(0, 35) + '...';

      var tanggalKembaliHtml = formatTanggal(r.tanggal_kembali);
      if (r.waktu_kembali) {
        var jamKembali = r.waktu_kembali.substring(11, 16);
        tanggalKembaliHtml += '<div style="font-size:11px;color:var(--text-light);">' + jamKembali + ' WIB</div>';
      }

      var durasiHtml = '';
      if (r.durasi_text) {
        durasiHtml = '<div style="font-size:11px;color:var(--primary);">' + r.durasi_text + '</div>';
      }

      html += '<tr>' +
        '<td><strong style="font-family:monospace;font-size:12px;">' + esc(r.kode_transaksi) + '</strong></td>' +
        '<td><div style="font-weight:600;">' + esc(r.member_nama || '-') + '</div>' +
          '<div class="text-muted" style="font-size:11px;">' + esc(r.nomor_anggota || '') + '</div></td>' +
        '<td style="font-size:12px;">' + esc(bukuText) + durasiHtml + '</td>' +
        '<td class="text-muted">' + tanggalKembaliHtml + '</td>' +
        '<td>' + (r.keterlambatan_hari > 0
          ? '<span class="badge badge-danger">' + r.keterlambatan_hari + ' hari</span>'
          : '<span class="badge badge-success">Tepat waktu</span>') + '</td>' +
        '<td style="font-weight:600;color:' + (r.denda > 0 ? 'var(--danger)' : 'var(--text-muted)') + ';">' +
          (r.denda > 0 ? formatRupiah(r.denda) : '-') + '</td>' +
        '<td>' + kondisiBadge(r.kondisi_buku) + '</td>' +
        '<td><div class="action-group">' +
          '<button class="action-btn" title="Detail" data-action="detail" data-id="' + r.id + '"><i data-lucide="eye"></i></button>' +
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

  // ============================================
  // Proses Pengembalian
  // ============================================
  btnProses.addEventListener('click', function () {
    selectedLoan = null;
    loansCache = [];
    window.__loansCache = [];

    loanSearchEl.value = '';
    stepCari.style.display = 'block';
    stepDetail.style.display = 'none';
    modalFooter.style.display = 'none';

    loanSearchEl.oninput = function () {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(function () {
        searchLoans(loanSearchEl.value.trim());
      }, 400);
    };

    openModal('modalProses');
    setTimeout(function () { loanSearchEl.focus(); }, 100);

    searchLoans('');
  });

  async function searchLoans(q) {
    loanSearchResult.innerHTML = '<div class="empty-state" style="padding:24px;"><p class="text-muted">Memuat...</p></div>';

    try {
      var url = API + '/search-loan.php';
      if (q) url += '?q=' + encodeURIComponent(q);

      var res = await fetch(url, { credentials: 'include' });
      var data = await res.json();
      if (!data.success) {
        loanSearchResult.innerHTML = '<div class="empty-state" style="padding:24px;"><p class="text-muted">Gagal memuat</p></div>';
        return;
      }

      if (!data.data.length) {
        var msg = q
          ? 'Tidak ada transaksi yang cocok dengan "' + esc(q) + '"'
          : 'Tidak ada transaksi yang belum dikembalikan';
        loanSearchResult.innerHTML = '<div class="empty-state" style="padding:24px;"><p class="text-muted">' + msg + '</p></div>';
        return;
      }

      loansCache = data.data;
      window.__loansCache = data.data; // untuk debugging

      var headerInfo = '<div style="padding:8px 14px;background:var(--surface-hover);font-size:11px;color:var(--text-muted);font-weight:600;border-bottom:1px solid var(--border);">' +
        data.data.length + ' transaksi belum dikembalikan' +
        (q ? ' — hasil pencarian "' + esc(q) + '"' : '') +
        '</div>';

      var html = headerInfo;
      data.data.forEach(function (l) {
        var dendaInfo = '';
        if (l.hari_terlambat > 0) {
          dendaInfo = '<div class="loan-item-denda">Terlambat ' + l.hari_terlambat + ' hari — Denda: ' + formatRupiah(l.denda_estimasi) + '</div>';
        }
        var durasiInfo = l.durasi_berjalan
          ? '<div style="font-size:11px;color:var(--primary);margin-top:4px;">Durasi berjalan: ' + l.durasi_berjalan + '</div>'
          : '';

        html += '<div class="loan-item" data-loan-id="' + l.id + '">' +
          '<div class="loan-item-kode">' + esc(l.kode_transaksi) + '</div>' +
          '<div class="loan-item-nama">' + esc(l.member_nama) + '</div>' +
          '<div class="loan-item-info">' +
            '<span>' + esc(l.nomor_anggota) + '</span>' +
            '<span>• ' + l.jumlah_buku + ' buku</span>' +
            '<span>• JT: ' + formatTanggal(l.tanggal_jatuh_tempo) + '</span>' +
          '</div>' +
          dendaInfo +
          durasiInfo +
        '</div>';
      });
      loanSearchResult.innerHTML = html;
    } catch (e) {
      console.error(e);
      loanSearchResult.innerHTML = '<div class="empty-state" style="padding:24px;"><p class="text-muted">Error koneksi</p></div>';
    }
  }

  // ============================================
  // 🔥 EVENT DELEGATION — pakai document
  // ⚠️ PENTING: id dari API bertipe STRING, jadi pakai parseInt() untuk compare
  // ============================================
  document.addEventListener('click', function (e) {
    var item = e.target.closest('.loan-item');
    if (!item) return;
    if (!item.closest('#modalProses')) return;

    var lid = parseInt(item.getAttribute('data-loan-id'));
    if (!lid) return;

    var cache = window.__loansCache || loansCache || [];

    // ⚠️ Cast x.id ke number sebelum compare (id dari API = string)
    var loan = cache.filter(function (x) { return parseInt(x.id) === lid; })[0];

    if (loan) {
      selectLoan(loan);
    } else {
      console.warn('❌ Loan ID ' + lid + ' tidak ditemukan di cache. Cache:', cache);
    }
  });

  async function selectLoan(loan) {
    selectedLoan = loan;

    document.getElementById('dtKode').textContent = loan.kode_transaksi;
    document.getElementById('dtNama').textContent = loan.member_nama;

    var waktuPinjamText = loan.waktu_pinjam
      ? formatTanggalJam(loan.waktu_pinjam)
      : formatTanggal(loan.tanggal_pinjam);
    document.getElementById('dtTglPinjam').textContent = waktuPinjamText;

    document.getElementById('dtJatuhTempo').textContent = formatTanggal(loan.tanggal_jatuh_tempo);
    document.getElementById('dtHariTerlambat').value = loan.hari_terlambat > 0 ? loan.hari_terlambat + ' hari' : 'Tepat waktu';
    document.getElementById('dtDenda').value = formatRupiah(loan.denda_estimasi || 0);
    document.getElementById('dtKondisi').value = 'baik';

    try {
      var res = await fetch(API_LOANS + '/detail.php?id=' + loan.id, { credentials: 'include' });
      var data = await res.json();
      if (data.success) {
        var items = data.data.items || [];
        var html = '';
        items.forEach(function (it) {
          html += '<div style="display:flex;gap:10px;padding:8px;border-bottom:1px solid var(--border);align-items:center;">' +
            (it.cover_url
              ? '<img src="' + esc(it.cover_url) + '" style="width:36px;height:50px;object-fit:cover;border-radius:4px;">'
              : '<div style="width:36px;height:50px;background:var(--surface-hover);border-radius:4px;"></div>') +
            '<div style="flex:1;">' +
              '<div style="font-weight:600;font-size:13px;">' + esc(it.judul) + '</div>' +
              '<div class="text-muted" style="font-size:11px;">' + esc(it.isbn || '') + '</div>' +
            '</div>' +
          '</div>';
        });
        document.getElementById('dtItems').innerHTML = html;
      }
    } catch (e) { console.error(e); }

    stepCari.style.display = 'none';
    stepDetail.style.display = 'block';
    modalFooter.style.display = 'flex';

    if (typeof lucide !== 'undefined') lucide.createIcons();
  }

  document.addEventListener('click', function (e) {
    if (e.target.closest('#btnGantiTransaksi')) {
      stepCari.style.display = 'block';
      stepDetail.style.display = 'none';
      modalFooter.style.display = 'none';
      searchLoans(loanSearchEl ? loanSearchEl.value.trim() : '');
    }
  });

  document.addEventListener('click', async function (e) {
    if (!e.target.closest('#btnProsesFinal')) return;
    if (!selectedLoan) return;

    var btn = document.getElementById('btnProsesFinal');
    btn.disabled = true;

    try {
      var res = await fetch(API_LOANS + '/return.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'include',
        body: JSON.stringify({
          loan_id: selectedLoan.id,
          kondisi_buku: document.getElementById('dtKondisi').value
        })
      });
      var data = await res.json();

      if (data.success) {
        var msg = 'Pengembalian berhasil';
        if (data.data.denda > 0) {
          msg += ' — Denda: ' + formatRupiah(data.data.denda);
        }
        if (data.data.durasi_jam !== undefined && data.data.durasi_jam !== null) {
          msg += ' — Durasi: ' + data.data.durasi_jam + ' jam';
        }
        showToast(msg, 'success');
        closeModal('modalProses');
        loadData();
        loadSummary();
      } else {
        showToast(data.message || 'Gagal memproses', 'error');
      }
    } catch (err) {
      console.error(err);
      showToast('Tidak dapat terhubung ke server', 'error');
    } finally {
      btn.disabled = false;
    }
  });

  // ===== Detail Pengembalian =====
  tableBody.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-action]');
    if (!btn) return;
    if (btn.getAttribute('data-action') === 'detail') {
      showDetail(btn.getAttribute('data-id'));
    }
  });

  async function showDetail(id) {
    detailContent.innerHTML = '<div class="skeleton skeleton-line" style="height:200px;"></div>';
    openModal('modalDetail');

    try {
      var res = await fetch(API + '/detail.php?id=' + id, { credentials: 'include' });
      var data = await res.json();
      if (!data.success) { showToast(data.message, 'error'); return; }

      var r = data.data;
      var itemsHtml = '';
      (r.items || []).forEach(function (it) {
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

      var waktuPinjamHtml = r.waktu_pinjam ? formatTanggalJam(r.waktu_pinjam) : formatTanggal(r.tanggal_pinjam);
      var waktuKembaliHtml = r.waktu_kembali ? formatTanggalJam(r.waktu_kembali) : formatTanggal(r.tanggal_kembali);

      var durasiBoxHtml = '';
      if (r.durasi_text) {
        durasiBoxHtml = '<div style="margin-top:12px;padding:12px;background:var(--primary-light);border-radius:var(--radius);font-size:13px;color:var(--primary);">' +
          '<strong>Durasi Peminjaman:</strong> ' + r.durasi_text +
        '</div>';
      }

      detailContent.innerHTML =
        '<div style="margin-bottom:16px;padding-bottom:16px;border-bottom:1px solid var(--border);">' +
          '<div style="font-family:monospace;font-size:12px;color:var(--text-muted);">' + esc(r.kode_transaksi) + '</div>' +
          '<div style="font-size:16px;font-weight:700;margin-top:4px;">' + esc(r.member_nama || '-') + '</div>' +
          '<div class="text-muted" style="font-size:12px;">' + esc(r.nomor_anggota || '') + '</div>' +
        '</div>' +
        '<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;font-size:13px;margin-bottom:16px;">' +
          '<div><span class="text-muted">Waktu Pinjam:</span><br><strong>' + waktuPinjamHtml + '</strong></div>' +
          '<div><span class="text-muted">Jatuh Tempo:</span><br><strong>' + formatTanggal(r.tanggal_jatuh_tempo) + '</strong></div>' +
          '<div><span class="text-muted">Waktu Kembali:</span><br><strong>' + waktuKembaliHtml + '</strong></div>' +
          '<div><span class="text-muted">Terlambat:</span><br><strong>' + (r.keterlambatan_hari > 0 ? r.keterlambatan_hari + ' hari' : 'Tepat waktu') + '</strong></div>' +
          '<div><span class="text-muted">Denda:</span><br><strong style="color:' + (r.denda > 0 ? 'var(--danger)' : 'var(--text)') + ';">' + formatRupiah(r.denda) + '</strong></div>' +
          '<div><span class="text-muted">Kondisi:</span><br>' + kondisiBadge(r.kondisi_buku) + '</div>' +
          '<div><span class="text-muted">Petugas:</span><br><strong>' + esc(r.petugas_nama || '-') + '</strong></div>' +
        '</div>' +
        durasiBoxHtml +
        '<div style="font-size:12px;font-weight:600;color:var(--text-muted);text-transform:uppercase;margin:16px 0 8px;">Daftar Buku</div>' +
        itemsHtml;

      if (typeof lucide !== 'undefined') lucide.createIcons();
    } catch (e) {
      showToast('Gagal memuat detail', 'error');
    }
  }

  // ===== Filter =====
  searchInput.addEventListener('input', function () {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(function () {
      state.search = searchInput.value.trim();
      state.page = 1;
      loadData();
    }, 400);
  });

  filterKondisi.addEventListener('change', function () {
    state.kondisi = filterKondisi.value;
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
    filterKondisi.value = '';
    filterDari.value = '';
    filterSampai.value = '';
    state.search = '';
    state.kondisi = '';
    state.tgl_dari = '';
    state.tgl_sampai = '';
    state.page = 1;
    loadData();
  });

  loadSummary();
  loadData();

})();