<?php
/**
 * Laporan Anggota
 * E-Library MIKHB
 */
require_once __DIR__ . '/../../../app/config/database.php';
require_once __DIR__ . '/../../../app/core/Session.php';
require_once __DIR__ . '/../../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$user = Session::user();

$page_title  = 'Laporan Anggota';
$breadcrumb  = array('Laporan' => '#', 'Laporan Anggota' => '#');
$active_menu = 'laporan-anggota';
$base_url    = '../../';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Laporan Anggota - E-Library MIKHB</title>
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
    .summary-icon.info   { background: var(--info-bg);       color: var(--info); }
    .summary-info { flex: 1; min-width: 0; }
    .summary-label { font-size: 11px; color: var(--text-muted); margin-bottom: 2px; }
    .summary-value { font-size: 20px; font-weight: 700; color: var(--text); line-height: 1; }

    .chart-card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius-md);
      padding: 16px;
      box-shadow: var(--shadow);
      margin-bottom: 20px;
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

    .member-cell {
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .member-avatar {
      width: 34px;
      height: 34px;
      border-radius: 50%;
      background: var(--primary-light);
      color: var(--primary);
      display: grid;
      place-items: center;
      font-weight: 700;
      font-size: 12px;
      flex-shrink: 0;
      overflow: hidden;
    }
    .member-avatar img {
      width: 100%; height: 100%; object-fit: cover;
    }
    .member-name { font-weight: 600; }
    .member-no {
      font-size: 11px;
      color: var(--text-muted);
      font-family: monospace;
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
          <h1>Laporan Anggota</h1>
          <p>Rekap data anggota perpustakaan</p>
        </div>
      </div>

      <!-- Toolbar Filter -->
      <div class="toolbar">
        <div class="toolbar-filter">
          <select class="filter-select" id="filterStatus">
            <option value="">Semua Status</option>
            <option value="aktif">Aktif</option>
            <option value="nonaktif">Nonaktif</option>
          </select>
          <input type="date" class="filter-select" id="filterDari" title="Dari tanggal daftar">
          <input type="date" class="filter-select" id="filterSampai" title="Sampai tanggal daftar">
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
          <div class="summary-icon blue"><i data-lucide="users"></i></div>
          <div class="summary-info">
            <div class="summary-label">Total Anggota</div>
            <div class="summary-value" id="sumTotal">0</div>
          </div>
        </div>
        <div class="summary-card">
          <div class="summary-icon green"><i data-lucide="user-check"></i></div>
          <div class="summary-info">
            <div class="summary-label">Anggota Aktif</div>
            <div class="summary-value" id="sumAktif">0</div>
          </div>
        </div>
        <div class="summary-card">
          <div class="summary-icon red"><i data-lucide="user-x"></i></div>
          <div class="summary-info">
            <div class="summary-label">Tidak Aktif</div>
            <div class="summary-value" id="sumNonaktif">0</div>
          </div>
        </div>
        <div class="summary-card">
          <div class="summary-icon orange"><i data-lucide="user-plus"></i></div>
          <div class="summary-info">
            <div class="summary-label">Anggota Baru Bulan Ini</div>
            <div class="summary-value" id="sumBaru">0</div>
          </div>
        </div>
        <div class="summary-card">
          <div class="summary-icon info"><i data-lucide="book-marked"></i></div>
          <div class="summary-info">
            <div class="summary-label">Total Peminjaman</div>
            <div class="summary-value" id="sumPinjam">0</div>
          </div>
        </div>
      </div>

      <!-- Chart -->
      <div class="chart-card">
        <h3>Pertumbuhan Anggota (12 Bulan Terakhir)</h3>
        <div class="bar-chart" id="chartGrowth">
          <p class="text-muted" style="font-size:12px;text-align:center;padding:20px;">Memuat...</p>
        </div>
      </div>

      <!-- Table -->
      <div class="table-container">
        <div class="table-header">
          <div class="table-title">Data Anggota <span id="totalInfo">-</span></div>
        </div>
        <div class="table-scroll">
          <table class="data-table">
            <thead>
              <tr>
                <th style="width:50px;">No</th>
                <th>Anggota</th>
                <th>Email</th>
                <th>Telepon</th>
                <th style="width:110px;">Tgl Daftar</th>
                <th style="width:90px;">Pinjam</th>
                <th style="width:100px;">Status</th>
              </tr>
            </thead>
            <tbody id="tableBody">
              <tr><td colspan="7"><div class="empty-state" style="padding:20px;"><p class="text-muted">Memuat...</p></div></td></tr>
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

  function getInitial(name) {
    if (!name) return '?';
    var parts = name.trim().split(/\s+/);
    if (parts.length === 1) return parts[0].charAt(0).toUpperCase();
    return (parts[0].charAt(0) + parts[parts.length - 1].charAt(0)).toUpperCase();
  }

  function statusBadge(s) {
    return s === 'aktif'
      ? '<span class="badge badge-success">Aktif</span>'
      : '<span class="badge badge-muted">Nonaktif</span>';
  }

  function renderBars(data) {
    var el = document.getElementById('chartGrowth');
    if (!data.length) {
      el.innerHTML = '<p class="text-muted" style="font-size:12px;text-align:center;padding:20px;">Tidak ada data</p>';
      return;
    }
    var max = Math.max.apply(null, data.map(function (x) { return parseInt(x.jumlah) || 0; }));
    if (max === 0) max = 1;

    var html = '';
    data.forEach(function (d) {
      var val = parseInt(d.jumlah) || 0;
      var pct = (val / max * 100).toFixed(0);
      html += '<div class="bar-row">' +
        '<div class="bar-label">' + esc(d.label) + '</div>' +
        '<div class="bar-track"><div class="bar-fill" style="width:' + pct + '%;">' + val + '</div></div>' +
        '<div class="bar-value">' + val + '</div>' +
        '</div>';
    });
    el.innerHTML = html;
  }

  function renderTable(items) {
    if (!items.length) {
      tableBody.innerHTML = '<tr><td colspan="7"><div class="empty-state"><i data-lucide="inbox"></i><h3>Tidak ada data</h3><p>Ubah filter atau tambah anggota dulu</p></div></td></tr>';
      if (typeof lucide !== 'undefined') lucide.createIcons();
      return;
    }

    var html = '';
    items.forEach(function (m, i) {
      var avatar = m.foto_url
        ? '<img src="' + esc(m.foto_url) + '" alt="foto">'
        : getInitial(m.nama);

      html += '<tr>' +
        '<td>' + (i + 1) + '</td>' +
        '<td><div class="member-cell">' +
          '<div class="member-avatar">' + avatar + '</div>' +
          '<div>' +
            '<div class="member-name">' + esc(m.nama) + '</div>' +
            '<div class="member-no">' + esc(m.nomor_anggota) + '</div>' +
          '</div>' +
        '</div></td>' +
        '<td class="text-muted">' + esc(m.email || '-') + '</td>' +
        '<td class="text-muted">' + esc(m.telepon || '-') + '</td>' +
        '<td class="text-muted">' + formatTanggal(m.tanggal_daftar) + '</td>' +
        '<td><span class="badge badge-info">' + (m.total_pinjam || 0) + '</span></td>' +
        '<td>' + statusBadge(m.status) + '</td>' +
        '</tr>';
    });
    tableBody.innerHTML = html;
    if (typeof lucide !== 'undefined') lucide.createIcons();
  }

  async function loadData() {
    tableBody.innerHTML = '<tr><td colspan="7"><div class="empty-state" style="padding:20px;"><p class="text-muted">Memuat data...</p></div></td></tr>';

    var params = new URLSearchParams();
    var fs = document.getElementById('filterStatus');
    var fd = document.getElementById('filterDari');
    var fsa = document.getElementById('filterSampai');

    if (fs.value)  params.append('status', fs.value);
    if (fd.value)  params.append('tgl_dari', fd.value);
    if (fsa.value) params.append('tgl_sampai', fsa.value);

    try {
      var res = await fetch(API + '/members.php?' + params.toString(), { credentials: 'include' });
      var data = await res.json();
      if (!data.success) { showToast(data.message, 'error'); return; }

      // Summary
      document.getElementById('sumTotal').textContent = data.data.summary.total;
      document.getElementById('sumAktif').textContent = data.data.summary.aktif;
      document.getElementById('sumNonaktif').textContent = data.data.summary.nonaktif;
      document.getElementById('sumBaru').textContent = data.data.summary.baru_bulan;
      document.getElementById('sumPinjam').textContent = data.data.summary.total_pinjam;

      // Chart
      renderBars(data.data.chart_growth);

      // Table
      currentData = data.data.items;
      renderTable(currentData);
      totalInfo.textContent = '(' + currentData.length + ' anggota)';
    } catch (e) {
      console.error(e);
      showToast('Tidak dapat terhubung ke server', 'error');
    }
  }

  // Event handlers
  document.getElementById('btnTampilkan').addEventListener('click', loadData);

  document.getElementById('btnReset').addEventListener('click', function () {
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
      ['No', 'Nomor Anggota', 'Nama', 'Email', 'Telepon', 'Tgl Daftar', 'Total Pinjam', 'Status'],
      currentData.map(function (m, i) {
        return [
          i + 1,
          m.nomor_anggota || '-',
          m.nama || '-',
          m.email || '-',
          m.telepon || '-',
          m.tanggal_daftar || '-',
          m.total_pinjam || 0,
          m.status || '-'
        ];
      }),
      'laporan-anggota-' + new Date().toISOString().slice(0, 10)
    );
  });

  // Init
  loadData();

})();
</script>

</body>
</html>