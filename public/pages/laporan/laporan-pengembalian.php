<?php
/**
 * Laporan Pengembalian
 * E-Library MIKHB
 */
require_once __DIR__ . '/../../../app/config/database.php';
require_once __DIR__ . '/../../../app/core/Session.php';
require_once __DIR__ . '/../../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$user = Session::user();

$page_title  = 'Laporan Pengembalian';
$breadcrumb  = array('Laporan' => '#', 'Laporan Pengembalian' => '#');
$active_menu = 'laporan-pengembalian';
$base_url    = '../../';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Laporan Pengembalian - E-Library MIKHB</title>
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
    .summary-value.small { font-size: 15px; }

    .chart-grid {
      display: grid;
      grid-template-columns: 2fr 1fr;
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
      width: 80px;
      text-align: right;
      color: var(--text-muted);
      font-size: 12px;
    }
    .bar-track {
      flex: 1;
      height: 22px;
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
    .bar-fill.green  { background: linear-gradient(90deg, #16A34A, #4ADE80); }
    .bar-fill.orange { background: linear-gradient(90deg, #D97706, #FBBF24); }
    .bar-fill.red    { background: linear-gradient(90deg, #DC2626, #F87171); }
    .bar-value {
      width: 40px;
      text-align: right;
      font-weight: 600;
      color: var(--text);
      font-size: 12px;
    }

    .kondisi-list {
      display: flex;
      flex-direction: column;
      gap: 12px;
    }
    .kondisi-item {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 10px 12px;
      border-radius: var(--radius);
      background: var(--surface-hover);
    }
    .kondisi-item-label {
      display: flex;
      align-items: center;
      gap: 8px;
      font-size: 13px;
      font-weight: 600;
    }
    .kondisi-dot {
      width: 10px; height: 10px; border-radius: 50%;
    }
    .kondisi-dot.green  { background: var(--success); }
    .kondisi-dot.orange { background: var(--warning); }
    .kondisi-dot.red    { background: var(--danger); }
    .kondisi-item-value {
      font-size: 18px;
      font-weight: 700;
      color: var(--text);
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
          <h1>Laporan Pengembalian</h1>
          <p>Rekap transaksi pengembalian buku</p>
        </div>
      </div>

      <!-- Toolbar Filter -->
      <div class="toolbar">
        <div class="toolbar-filter">
          <select class="filter-select" id="filterKondisi">
            <option value="">Semua Kondisi</option>
            <option value="baik">Baik</option>
            <option value="rusak">Rusak</option>
            <option value="hilang">Hilang</option>
          </select>
          <select class="filter-select" id="filterKet">
            <option value="">Semua Keterlambatan</option>
            <option value="tepat">Tepat Waktu</option>
            <option value="terlambat">Terlambat</option>
          </select>
          <input type="date" class="filter-select" id="filterDari" title="Dari tanggal kembali">
          <input type="date" class="filter-select" id="filterSampai" title="Sampai tanggal kembali">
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
          <div class="summary-icon blue"><i data-lucide="undo-2"></i></div>
          <div class="summary-info">
            <div class="summary-label">Total Pengembalian</div>
            <div class="summary-value" id="sumTotal">0</div>
          </div>
        </div>
        <div class="summary-card">
          <div class="summary-icon green"><i data-lucide="check-circle"></i></div>
          <div class="summary-info">
            <div class="summary-label">Tepat Waktu</div>
            <div class="summary-value" id="sumTepat">0</div>
          </div>
        </div>
        <div class="summary-card">
          <div class="summary-icon orange"><i data-lucide="clock"></i></div>
          <div class="summary-info">
            <div class="summary-label">Terlambat</div>
            <div class="summary-value" id="sumTerlambat">0</div>
          </div>
        </div>
        <div class="summary-card">
          <div class="summary-icon red"><i data-lucide="wallet"></i></div>
          <div class="summary-info">
            <div class="summary-label">Total Denda</div>
            <div class="summary-value small" id="sumDenda">Rp 0</div>
          </div>
        </div>
        <div class="summary-card">
          <div class="summary-icon info"><i data-lucide="calendar"></i></div>
          <div class="summary-info">
            <div class="summary-label">Rata-rata Terlambat</div>
            <div class="summary-value" id="sumRata">0 hari</div>
          </div>
        </div>
      </div>

      <!-- Charts -->
      <div class="chart-grid">
        <div class="chart-card">
          <h3>Tren Pengembalian (12 Bulan Terakhir)</h3>
          <div class="bar-chart" id="chartTren">
            <p class="text-muted" style="font-size:12px;text-align:center;padding:20px;">Memuat...</p>
          </div>
        </div>

        <div class="chart-card">
          <h3>Distribusi Kondisi Buku</h3>
          <div class="kondisi-list" id="chartKondisi">
            <p class="text-muted" style="font-size:12px;text-align:center;padding:20px;">Memuat...</p>
          </div>
        </div>
      </div>

      <!-- Table -->
      <div class="table-container">
        <div class="table-header">
          <div class="table-title">Data Pengembalian <span id="totalInfo">-</span></div>
        </div>
        <div class="table-scroll">
          <table class="data-table">
            <thead>
              <tr>
                <th style="width:50px;">No</th>
                <th>Kode Pinjam</th>
                <th>Anggota</th>
                <th>Buku</th>
                <th style="width:100px;">Tgl Kembali</th>
                <th style="width:90px;">Terlambat</th>
                <th style="width:110px;">Denda</th>
                <th style="width:90px;">Kondisi</th>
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

  function formatRupiah(n) {
    return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
  }

  function kondisiBadge(k) {
    var map = {
      'baik':   { cls: 'badge-success', label: 'Baik' },
      'rusak':  { cls: 'badge-warning', label: 'Rusak' },
      'hilang': { cls: 'badge-danger',  label: 'Hilang' }
    };
    var m = map[k] || map['baik'];
    return '<span class="badge ' + m.cls + '">' + m.label + '</span>';
  }

  function renderBars(data) {
    var el = document.getElementById('chartTren');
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

  function renderKondisi(data) {
    var el = document.getElementById('chartKondisi');
    if (!data.length) {
      el.innerHTML = '<p class="text-muted" style="font-size:12px;text-align:center;padding:20px;">Tidak ada data</p>';
      return;
    }
    var total = data.reduce(function (s, d) { return s + parseInt(d.jumlah || 0); }, 0);
    if (total === 0) total = 1;

    var colors = { 'Baik': 'green', 'Rusak': 'orange', 'Hilang': 'red' };
    var html = '';
    data.forEach(function (d) {
      var val = parseInt(d.jumlah) || 0;
      var pct = ((val / total) * 100).toFixed(1);
      var color = colors[d.kondisi] || 'green';
      html += '<div class="kondisi-item">' +
        '<div class="kondisi-item-label">' +
          '<span class="kondisi-dot ' + color + '"></span>' +
          '<span>' + esc(d.kondisi) + '</span>' +
        '</div>' +
        '<div style="text-align:right;">' +
          '<div class="kondisi-item-value">' + val + '</div>' +
          '<div class="text-muted" style="font-size:11px;">' + pct + '%</div>' +
        '</div>' +
        '</div>';
    });
    el.innerHTML = html;
  }

  function renderTable(items) {
    if (!items.length) {
      tableBody.innerHTML = '<tr><td colspan="8"><div class="empty-state"><i data-lucide="inbox"></i><h3>Tidak ada data</h3><p>Ubah filter atau belum ada pengembalian</p></div></td></tr>';
      if (typeof lucide !== 'undefined') lucide.createIcons();
      return;
    }

    var html = '';
    items.forEach(function (r, i) {
      var bukuText = r.judul_buku || '-';
      if (bukuText.length > 40) bukuText = bukuText.substring(0, 40) + '...';

      var ketBadge = r.keterlambatan_hari > 0
        ? '<span class="badge badge-danger">' + r.keterlambatan_hari + ' hari</span>'
        : '<span class="badge badge-success">Tepat</span>';

      html += '<tr>' +
        '<td>' + (i + 1) + '</td>' +
        '<td style="font-family:monospace;font-size:12px;font-weight:600;color:var(--primary);">' + esc(r.kode_transaksi) + '</td>' +
        '<td><div style="font-weight:600;">' + esc(r.member_nama || '-') + '</div>' +
          '<div class="text-muted" style="font-size:11px;">' + esc(r.nomor_anggota || '') + '</div></td>' +
        '<td style="font-size:12px;">' + esc(bukuText) + '</td>' +
        '<td class="text-muted">' + formatTanggal(r.tanggal_kembali) + '</td>' +
        '<td>' + ketBadge + '</td>' +
        '<td style="font-weight:600;color:' + (r.denda > 0 ? 'var(--danger)' : 'var(--text-muted)') + ';">' +
          (r.denda > 0 ? formatRupiah(r.denda) : '-') + '</td>' +
        '<td>' + kondisiBadge(r.kondisi_buku) + '</td>' +
        '</tr>';
    });
    tableBody.innerHTML = html;
  }

  async function loadData() {
    tableBody.innerHTML = '<tr><td colspan="8"><div class="empty-state" style="padding:20px;"><p class="text-muted">Memuat data...</p></div></td></tr>';

    var params = new URLSearchParams();
    var fk = document.getElementById('filterKondisi');
    var fkt = document.getElementById('filterKet');
    var fd = document.getElementById('filterDari');
    var fsa = document.getElementById('filterSampai');

    if (fk.value)  params.append('kondisi', fk.value);
    if (fkt.value) params.append('ket_status', fkt.value);
    if (fd.value)  params.append('tgl_dari', fd.value);
    if (fsa.value) params.append('tgl_sampai', fsa.value);

    try {
      var res = await fetch(API + '/returns.php?' + params.toString(), { credentials: 'include' });
      var data = await res.json();
      if (!data.success) { showToast(data.message, 'error'); return; }

      // Summary
      document.getElementById('sumTotal').textContent = data.data.summary.total;
      document.getElementById('sumTepat').textContent = data.data.summary.tepat_waktu;
      document.getElementById('sumTerlambat').textContent = data.data.summary.terlambat;
      document.getElementById('sumDenda').textContent = formatRupiah(data.data.summary.total_denda);
      document.getElementById('sumRata').textContent = data.data.summary.rata_terlambat + ' hari';

      // Charts
      renderBars(data.data.chart_tren);
      renderKondisi(data.data.chart_kondisi);

      // Table
      currentData = data.data.items;
      renderTable(currentData);
      totalInfo.textContent = '(' + currentData.length + ' transaksi)';
    } catch (e) {
      console.error(e);
      showToast('Tidak dapat terhubung ke server', 'error');
    }
  }

  // Event handlers
  document.getElementById('btnTampilkan').addEventListener('click', loadData);

  document.getElementById('btnReset').addEventListener('click', function () {
    document.getElementById('filterKondisi').value = '';
    document.getElementById('filterKet').value = '';
    document.getElementById('filterDari').value = '';
    document.getElementById('filterSampai').value = '';
    loadData();
  });

  document.getElementById('btnPrint').addEventListener('click', function () {
    window.print();
  });

  document.getElementById('btnExcel').addEventListener('click', function () {
    ReportExport.toExcel(
      ['No', 'Kode Pinjam', 'Anggota', 'No. Anggota', 'Buku', 'Tgl Kembali', 'Keterlambatan (hari)', 'Denda', 'Kondisi'],
      currentData.map(function (r, i) {
        return [
          i + 1,
          r.kode_transaksi || '-',
          r.member_nama || '-',
          r.nomor_anggota || '-',
          r.judul_buku || '-',
          r.tanggal_kembali || '-',
          r.keterlambatan_hari || 0,
          r.denda || 0,
          r.kondisi_buku || '-'
        ];
      }),
      'laporan-pengembalian-' + new Date().toISOString().slice(0, 10)
    );
  });

  // Init
  loadData();

})();
</script>

</body>
</html>