<?php
/**
 * Laporan Peminjaman
 * E-Library MIKHB
 */
require_once __DIR__ . '/../../../app/config/database.php';
require_once __DIR__ . '/../../../app/core/Session.php';
require_once __DIR__ . '/../../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$user = Session::user();

$page_title  = 'Laporan Peminjaman';
$breadcrumb  = array('Laporan' => '#', 'Laporan Peminjaman' => '#');
$active_menu = 'laporan-peminjaman';
$base_url    = '../../';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Laporan Peminjaman - E-Library MIKHB</title>
  <link rel="icon" type="image/png" href="<?= $base_url ?>assets/img/mikhb.png">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= $base_url ?>assets/css/main.css">
  <link rel="stylesheet" href="<?= $base_url ?>assets/css/sidebar.css">
  <link rel="stylesheet" href="<?= $base_url ?>assets/css/topbar.css">
  <link rel="stylesheet" href="<?= $base_url ?>assets/css/table.css">

  <style>
    .summary-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
      gap: 12px;
      margin-bottom: 20px;
    }
    .summary-card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius-md);
      padding: 16px;
      display: flex; align-items: center; gap: 12px;
      box-shadow: var(--shadow);
    }
    .summary-icon {
      width: 42px; height: 42px;
      border-radius: var(--radius-md);
      display: grid; place-items: center;
      flex-shrink: 0;
    }
    .summary-icon svg { width: 20px; height: 20px; }
    .summary-icon.blue   { background: var(--primary-light); color: var(--primary); }
    .summary-icon.green  { background: var(--success-bg);    color: var(--success); }
    .summary-icon.orange { background: var(--warning-bg);    color: var(--warning); }
    .summary-icon.red    { background: var(--danger-bg);     color: var(--danger); }
    .summary-icon.gray   { background: var(--surface-hover); color: var(--text-muted); }
    .summary-info { flex: 1; min-width: 0; }
    .summary-label { font-size: 11px; color: var(--text-muted); margin-bottom: 2px; }
    .summary-value { font-size: 20px; font-weight: 700; color: var(--text); line-height: 1; }

    .chart-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 16px;
      margin-bottom: 20px;
    }
    @media (max-width: 900px) { .chart-grid { grid-template-columns: 1fr; } }

    .chart-card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius-md);
      padding: 16px;
      box-shadow: var(--shadow);
    }
    .chart-card h3 {
      font-size: 14px;
      font-weight: 600;
      margin-bottom: 12px;
      color: var(--text);
    }

    .bar-chart {
      display: flex;
      flex-direction: column;
      gap: 8px;
    }
    .bar-row {
      display: flex;
      align-items: center;
      gap: 8px;
      font-size: 12px;
    }
    .bar-label {
      width: 70px;
      text-align: right;
      color: var(--text-muted);
      font-size: 12px;
      white-space: nowrap;
    }
    .bar-label-wide {
      width: 160px;
      text-align: right;
      color: var(--text-muted);
      font-size: 12px;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .bar-track {
      flex: 1;
      height: 20px;
      background: var(--surface-hover);
      border-radius: 4px;
      overflow: hidden;
    }
    .bar-fill {
      height: 100%;
      background: linear-gradient(90deg, var(--primary), #60A5FA);
      border-radius: 4px;
      display: flex;
      align-items: center;
      justify-content: flex-end;
      padding-right: 6px;
      color: #fff;
      font-size: 10px;
      font-weight: 700;
      min-width: 24px;
      transition: width 0.4s ease;
    }
    .bar-fill.orange {
      background: linear-gradient(90deg, #D97706, #FBBF24);
    }
    .bar-value {
      width: 40px;
      text-align: right;
      font-weight: 600;
      color: var(--text);
      font-size: 12px;
    }

    .report-actions {
      display: flex;
      gap: 8px;
      margin-bottom: 16px;
      flex-wrap: wrap;
    }

    @media print {
      .app-sidebar, .app-topbar, .toolbar, .report-actions, footer { display: none !important; }
      .app-main { margin-left: 0 !important; }
      .app-content { padding: 0 !important; }
      .summary-card, .chart-card, .table-container { box-shadow: none; border: 1px solid #ddd; }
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
          <h1>Laporan Peminjaman</h1>
          <p>Rekap transaksi peminjaman buku</p>
        </div>
      </div>

      <!-- Toolbar Filter -->
      <div class="toolbar">
        <div class="toolbar-filter">
          <select class="filter-select" id="filterKategori">
            <option value="">Semua Kategori</option>
          </select>
          <select class="filter-select" id="filterStatus">
            <option value="">Semua Status</option>
            <option value="dipinjam">Dipinjam</option>
            <option value="selesai">Selesai</option>
            <option value="terlambat">Terlambat</option>
            <option value="dibatalkan">Dibatalkan</option>
          </select>
          <input type="date" class="filter-select" id="filterDari" title="Dari tanggal pinjam">
          <input type="date" class="filter-select" id="filterSampai" title="Sampai tanggal pinjam">
          <button class="btn btn-primary btn-sm" id="btnTampilkan">
            <i data-lucide="filter"></i> Tampilkan
          </button>
          <button class="btn btn-outline btn-sm" id="btnReset">
            <i data-lucide="rotate-ccw"></i> Reset
          </button>
        </div>
      </div>

      <!-- Export Actions -->
      <div class="report-actions">
        <button class="btn btn-outline btn-sm" id="btnExcel">
          <i data-lucide="file-spreadsheet"></i> Export Excel
        </button>
        <button class="btn btn-outline btn-sm" id="btnPrint">
          <i data-lucide="printer"></i> Print / PDF
        </button>
      </div>

      <!-- Summary -->
      <div class="summary-grid">
        <div class="summary-card">
          <div class="summary-icon blue"><i data-lucide="book-marked"></i></div>
          <div class="summary-info">
            <div class="summary-label">Total Peminjaman</div>
            <div class="summary-value" id="sumTotal">0</div>
          </div>
        </div>
        <div class="summary-card">
          <div class="summary-icon orange"><i data-lucide="clock"></i></div>
          <div class="summary-info">
            <div class="summary-label">Sedang Dipinjam</div>
            <div class="summary-value" id="sumDipinjam">0</div>
          </div>
        </div>
        <div class="summary-card">
          <div class="summary-icon green"><i data-lucide="check-circle"></i></div>
          <div class="summary-info">
            <div class="summary-label">Selesai</div>
            <div class="summary-value" id="sumSelesai">0</div>
          </div>
        </div>
        <div class="summary-card">
          <div class="summary-icon red"><i data-lucide="alert-triangle"></i></div>
          <div class="summary-info">
            <div class="summary-label">Terlambat</div>
            <div class="summary-value" id="sumTerlambat">0</div>
          </div>
        </div>
        <div class="summary-card">
          <div class="summary-icon gray"><i data-lucide="x-circle"></i></div>
          <div class="summary-info">
            <div class="summary-label">Dibatalkan</div>
            <div class="summary-value" id="sumDibatalkan">0</div>
          </div>
        </div>
        <div class="summary-card">
          <div class="summary-icon blue"><i data-lucide="layers"></i></div>
          <div class="summary-info">
            <div class="summary-label">Total Buku Dipinjam</div>
            <div class="summary-value" id="sumBuku">0</div>
          </div>
        </div>
      </div>

      <!-- Charts -->
      <div class="chart-grid">
        <div class="chart-card">
          <h3>Tren Peminjaman (12 Bulan Terakhir)</h3>
          <div class="bar-chart" id="chartTren">
            <p class="text-muted" style="font-size:12px;text-align:center;padding:20px;">Memuat...</p>
          </div>
        </div>
        <div class="chart-card">
          <h3>Top 10 Buku Paling Sering Dipinjam</h3>
          <div class="bar-chart" id="chartTop">
            <p class="text-muted" style="font-size:12px;text-align:center;padding:20px;">Memuat...</p>
          </div>
        </div>
      </div>

      <!-- Table -->
      <div class="table-container">
        <div class="table-header">
          <div class="table-title">Data Peminjaman <span id="totalInfo">-</span></div>
        </div>
        <div class="table-scroll">
          <table class="data-table">
            <thead>
              <tr>
                <th style="width:50px;">No</th>
                <th>Kode</th>
                <th>Anggota</th>
                <th>Buku</th>
                <th style="width:100px;">Tgl Pinjam</th>
                <th style="width:100px;">Jatuh Tempo</th>
                <th style="width:100px;">Tgl Kembali</th>
                <th style="width:100px;">Status</th>
              </tr>
            </thead>
            <tbody id="tableBody">
              <tr><td colspan="8"><div class="empty-state" style="padding:20px;"><p class="text-muted">Memuat...</p></div></td></tr>
            </tbody>
          </table>
        </div>
      </div>

    </div>

    <?php include __DIR__ . '/../components/footer.php'; ?>

  </div>
</div>

<div class="toast-container" id="toastContainer"></div>

<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script>if (typeof lucide !== 'undefined') lucide.createIcons();</script>
<script src="<?= $base_url ?>assets/js/sidebar.js"></script>
<script src="<?= $base_url ?>assets/js/topbar.js"></script>
<script src="<?= $base_url ?>assets/js/reports-common.js"></script>
<script>
(function () {
  'use strict';

  var API = '/api/reports';
  var tableBody = document.getElementById('tableBody');
  var totalInfo = document.getElementById('totalInfo');
  var toastContainer = document.getElementById('toastContainer');
  var currentData = [];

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

  function formatTanggal(d) {
    if (!d) return '-';
    var dt = new Date(d.replace(' ', 'T'));
    var bulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    return dt.getDate() + ' ' + bulan[dt.getMonth()] + ' ' + dt.getFullYear();
  }

  function statusBadge(s) {
    var map = {
      'menunggu':    { cls: 'badge-muted',   label: 'Menunggu' },
      'dipinjam':    { cls: 'badge-warning', label: 'Dipinjam' },
      'selesai':     { cls: 'badge-success', label: 'Selesai' },
      'terlambat':   { cls: 'badge-danger',  label: 'Terlambat' },
      'dibatalkan':  { cls: 'badge-muted',   label: 'Dibatalkan' }
    };
    var m = map[s] || map['dipinjam'];
    return '<span class="badge ' + m.cls + '">' + m.label + '</span>';
  }

  function renderBars(containerId, data, labelKey, valueKey, isWide, colorClass) {
    var el = document.getElementById(containerId);
    if (!data.length) {
      el.innerHTML = '<p class="text-muted" style="font-size:12px;text-align:center;padding:20px;">Tidak ada data</p>';
      return;
    }
    var max = Math.max.apply(null, data.map(function (x) { return parseInt(x[valueKey]) || 0; }));
    if (max === 0) max = 1;

    var html = '';
    data.forEach(function (d) {
      var val = parseInt(d[valueKey]) || 0;
      var pct = (val / max * 100).toFixed(0);
      var label = d[labelKey] || '-';
      if (isWide && label.length > 25) label = label.substring(0, 25) + '...';

      html += '<div class="bar-row">' +
        '<div class="' + (isWide ? 'bar-label-wide' : 'bar-label') + '" title="' + esc(d[labelKey]) + '">' + esc(label) + '</div>' +
        '<div class="bar-track"><div class="bar-fill' + (colorClass ? ' ' + colorClass : '') + '" style="width:' + pct + '%;">' + val + '</div></div>' +
        '<div class="bar-value">' + val + '</div>' +
        '</div>';
    });
    el.innerHTML = html;
  }

  function renderTable(items) {
    if (!items.length) {
      tableBody.innerHTML = '<tr><td colspan="8"><div class="empty-state"><i data-lucide="inbox"></i><h3>Tidak ada data</h3><p>Ubah filter atau buat peminjaman dulu</p></div></td></tr>';
      if (typeof lucide !== 'undefined') lucide.createIcons();
      return;
    }

    var html = '';
    items.forEach(function (l, i) {
      var bukuText = l.judul_buku || '-';
      if (bukuText.length > 40) bukuText = bukuText.substring(0, 40) + '...';

      html += '<tr>' +
        '<td>' + (i + 1) + '</td>' +
        '<td style="font-family:monospace;font-size:12px;font-weight:600;color:var(--primary);">' + esc(l.kode_transaksi) + '</td>' +
        '<td><div style="font-weight:600;">' + esc(l.member_nama || '-') + '</div>' +
          '<div class="text-muted" style="font-size:11px;">' + esc(l.nomor_anggota || '') + '</div></td>' +
        '<td style="font-size:12px;">' + esc(bukuText) + '</td>' +
        '<td class="text-muted">' + formatTanggal(l.tanggal_pinjam) + '</td>' +
        '<td class="text-muted">' + formatTanggal(l.tanggal_jatuh_tempo) + '</td>' +
        '<td class="text-muted">' + formatTanggal(l.tanggal_kembali) + '</td>' +
        '<td>' + statusBadge(l.status) + '</td>' +
        '</tr>';
    });
    tableBody.innerHTML = html;
  }

  async function loadData() {
    tableBody.innerHTML = '<tr><td colspan="8"><div class="empty-state" style="padding:20px;"><p class="text-muted">Memuat data...</p></div></td></tr>';

    var params = new URLSearchParams();
    var fk = document.getElementById('filterKategori');
    var fs = document.getElementById('filterStatus');
    var fd = document.getElementById('filterDari');
    var fsa = document.getElementById('filterSampai');

    if (fk.value)  params.append('kategori_id', fk.value);
    if (fs.value)  params.append('status', fs.value);
    if (fd.value)  params.append('tgl_dari', fd.value);
    if (fsa.value) params.append('tgl_sampai', fsa.value);

    try {
      var res = await fetch(API + '/loans.php?' + params.toString(), { credentials: 'include' });
      var data = await res.json();
      if (!data.success) { showToast(data.message, 'error'); return; }

      // Summary
      document.getElementById('sumTotal').textContent = data.data.summary.total;
      document.getElementById('sumDipinjam').textContent = data.data.summary.dipinjam;
      document.getElementById('sumSelesai').textContent = data.data.summary.selesai;
      document.getElementById('sumTerlambat').textContent = data.data.summary.terlambat;
      document.getElementById('sumDibatalkan').textContent = data.data.summary.dibatalkan;
      document.getElementById('sumBuku').textContent = data.data.summary.total_buku;

      // Charts
      renderBars('chartTren', data.data.chart_tren, 'label', 'jumlah', false);
      renderBars('chartTop', data.data.chart_top, 'judul', 'jumlah', true, 'orange');

      // Table
      currentData = data.data.items;
      renderTable(currentData);
      totalInfo.textContent = '(' + currentData.length + ' transaksi)';
    } catch (e) {
      console.error(e);
      showToast('Tidak dapat terhubung ke server', 'error');
    }
  }

  // Load kategori options
  async function loadKategori() {
    try {
      var res = await fetch('/perpus_mikhb/api/books/options.php', { credentials: 'include' });
      var data = await res.json();
      if (!data.success) return;
      var fk = document.getElementById('filterKategori');
      (data.data.categories || []).forEach(function (x) {
        fk.insertAdjacentHTML('beforeend', '<option value="' + x.id + '">' + esc(x.nama) + '</option>');
      });
    } catch (e) { console.error(e); }
  }

  // Event handlers
  document.getElementById('btnTampilkan').addEventListener('click', loadData);

  document.getElementById('btnReset').addEventListener('click', function () {
    document.getElementById('filterKategori').value = '';
    document.getElementById('filterStatus').value = '';
    document.getElementById('filterDari').value = '';
    document.getElementById('filterSampai').value = '';
    loadData();
  });

  document.getElementById('btnPrint').addEventListener('click', function () {
    window.print();
  });

  document.getElementById('btnExcel').addEventListener('click', function () {
    ReportExport.toExcel(
      ['No', 'Kode Transaksi', 'Anggota', 'No. Anggota', 'Buku', 'Tgl Pinjam', 'Jatuh Tempo', 'Tgl Kembali', 'Status'],
      currentData.map(function (l, i) {
        return [
          i + 1,
          l.kode_transaksi || '-',
          l.member_nama || '-',
          l.nomor_anggota || '-',
          l.judul_buku || '-',
          l.tanggal_pinjam || '-',
          l.tanggal_jatuh_tempo || '-',
          l.tanggal_kembali || '-',
          l.status || '-'
        ];
      }),
      'laporan-peminjaman-' + new Date().toISOString().slice(0, 10)
    );
  });

  // Init
  loadKategori().then(loadData);

})();
</script>

</body>
</html>