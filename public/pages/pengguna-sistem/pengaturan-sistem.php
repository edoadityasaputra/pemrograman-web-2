<?php
/**
 * Pengaturan Sistem
 * E-Library MIKHB
 */
require_once __DIR__ . '/../../../app/config/database.php';
require_once __DIR__ . '/../../../app/core/Session.php';
require_once __DIR__ . '/../../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$user = Session::user();

$page_title  = 'Pengaturan Sistem';
$breadcrumb  = array('Pengguna & Sistem' => '#', 'Pengaturan Sistem' => '#');
$active_menu = 'pengaturan-sistem';
$base_url    = '../../';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pengaturan Sistem - E-Library MIKHB</title>
  <link rel="icon" type="image/png" href="<?= $base_url ?>assets/img/mikhb.png">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= $base_url ?>assets/css/main.css">
  <link rel="stylesheet" href="<?= $base_url ?>assets/css/sidebar.css">
  <link rel="stylesheet" href="<?= $base_url ?>assets/css/topbar.css">
  <link rel="stylesheet" href="<?= $base_url ?>assets/css/table.css">

  <style>
    .settings-layout {
      display: grid;
      grid-template-columns: 220px 1fr;
      gap: 20px;
      align-items: flex-start;
    }
    @media (max-width: 900px) { .settings-layout { grid-template-columns: 1fr; } }

    .settings-tabs {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius-md);
      box-shadow: var(--shadow);
      padding: 8px;
      position: sticky;
      top: 88px;
    }
    .settings-tab {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 10px 14px;
      border-radius: var(--radius);
      color: var(--text-muted);
      font-size: 13px;
      font-weight: 500;
      cursor: pointer;
      transition: all 0.15s;
      border: none;
      background: transparent;
      width: 100%;
      text-align: left;
      font-family: inherit;
      margin-bottom: 2px;
    }
    .settings-tab:hover {
      background: var(--surface-hover);
      color: var(--text);
    }
    .settings-tab.active {
      background: var(--primary);
      color: #fff;
      box-shadow: 0 2px 8px rgba(37,99,235,0.3);
    }
    .settings-tab svg { width: 16px; height: 16px; flex-shrink: 0; }

    .settings-panel {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius-md);
      box-shadow: var(--shadow);
      padding: 24px;
    }
    .settings-panel h2 {
      font-size: 17px;
      font-weight: 600;
      margin-bottom: 6px;
      color: var(--text);
    }
    .settings-panel .desc {
      font-size: 13px;
      color: var(--text-muted);
      margin-bottom: 20px;
    }

    .tab-content { display: none; }
    .tab-content.active { display: block; }

    .form-row {
      display: grid;
      grid-template-columns: 220px 1fr;
      gap: 12px;
      align-items: center;
      padding: 12px 0;
      border-bottom: 1px solid var(--border);
    }
    .form-row:last-child { border-bottom: none; }
    @media (max-width: 600px) { .form-row { grid-template-columns: 1fr; } }

    .form-row-label {
      font-size: 13px;
      font-weight: 600;
      color: var(--text);
    }
    .form-row-hint {
      font-size: 11px;
      color: var(--text-muted);
      margin-top: 2px;
      font-weight: 400;
    }

    .toggle-switch {
      position: relative;
      display: inline-block;
      width: 42px;
      height: 24px;
    }
    .toggle-switch input { opacity: 0; width: 0; height: 0; }
    .toggle-slider {
      position: absolute;
      cursor: pointer;
      inset: 0;
      background: #CBD5E1;
      transition: .3s;
      border-radius: 24px;
    }
    .toggle-slider:before {
      content: "";
      position: absolute;
      height: 18px; width: 18px;
      left: 3px; bottom: 3px;
      background: white;
      transition: .3s;
      border-radius: 50%;
      box-shadow: 0 1px 3px rgba(0,0,0,0.2);
    }
    .toggle-switch input:checked + .toggle-slider { background: var(--primary); }
    .toggle-switch input:checked + .toggle-slider:before { transform: translateX(18px); }

    .settings-actions {
      display: flex;
      justify-content: flex-end;
      gap: 8px;
      margin-top: 20px;
      padding-top: 16px;
      border-top: 1px solid var(--border);
    }

    .input-icon-wrap {
      position: relative;
    }
    .input-icon-wrap svg {
      position: absolute;
      left: 12px;
      top: 50%;
      transform: translateY(-50%);
      width: 16px; height: 16px;
      color: var(--text-light);
      pointer-events: none;
    }
    .input-icon-wrap .form-control {
      padding-left: 38px;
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
          <h1>Pengaturan Sistem</h1>
          <p>Konfigurasi aplikasi perpustakaan</p>
        </div>
      </div>

      <div class="settings-layout">

        <!-- ============================================
             TABS (sidebar kiri)
             ============================================ -->
        <div class="settings-tabs">
          <button class="settings-tab active" data-tab="umum">
            <i data-lucide="settings"></i> Umum
          </button>
          <button class="settings-tab" data-tab="peminjaman">
            <i data-lucide="book-marked"></i> Peminjaman
          </button>

          <!-- ============================================
               TAB DISEMBUNYIKAN SEMENTARA
               Fitur belum diimplementasikan.
               Untuk mengaktifkan kembali, hapus style="display:none;"
               ============================================ -->
          <button class="settings-tab" data-tab="notifikasi" style="display:none;">
            <i data-lucide="bell"></i> Notifikasi
          </button>
          <button class="settings-tab" data-tab="tampilan" style="display:none;">
            <i data-lucide="palette"></i> Tampilan
          </button>
          <button class="settings-tab" data-tab="keamanan" style="display:none;">
            <i data-lucide="shield"></i> Keamanan
          </button>
        </div>
        <!-- ⬆️ PENTING: </div> di atas menutup .settings-tabs -->

        <!-- ============================================
             PANELS (konten kanan)
             ============================================ -->
        <div class="settings-panel">

          <!-- UMUM -->
          <div class="tab-content active" id="tab-umum">
            <h2>Pengaturan Umum</h2>
            <p class="desc">Informasi dasar aplikasi</p>

            <div class="form-row">
              <div class="form-row-label">Nama Aplikasi</div>
              <div class="input-icon-wrap">
                <i data-lucide="app-window"></i>
                <input type="text" class="form-control" data-kategori="umum" data-key="nama_aplikasi" placeholder="E-Library MIKHB">
              </div>
            </div>

            <div class="form-row">
              <div class="form-row-label">Nama Perpustakaan</div>
              <div class="input-icon-wrap">
                <i data-lucide="library"></i>
                <input type="text" class="form-control" data-kategori="umum" data-key="nama_perpustakaan" placeholder="Perpustakaan Sekolah">
              </div>
            </div>

            <div class="form-row">
              <div class="form-row-label">Zona Waktu</div>
              <select class="form-control" data-kategori="umum" data-key="zona_waktu">
                <option value="Asia/Jakarta">Asia/Jakarta (WIB)</option>
                <option value="Asia/Makassar">Asia/Makassar (WITA)</option>
                <option value="Asia/Jayapura">Asia/Jayapura (WIT)</option>
              </select>
            </div>

            <div class="form-row">
              <div class="form-row-label">Bahasa</div>
              <select class="form-control" data-kategori="umum" data-key="bahasa">
                <option value="id">Bahasa Indonesia</option>
                <option value="en">English</option>
              </select>
            </div>

            <div class="settings-actions">
              <button class="btn btn-primary" data-save="umum">
                <i data-lucide="save"></i> Simpan Umum
              </button>
            </div>
          </div>

          <!-- PEMINJAMAN -->
          <div class="tab-content" id="tab-peminjaman">
            <h2>Pengaturan Peminjaman</h2>
            <p class="desc">Aturan peminjaman & pengembalian buku</p>

            <div class="form-row">
              <div class="form-row-label">
                Maksimal Buku
                <div class="form-row-hint">Jumlah buku maksimal per transaksi</div>
              </div>
              <input type="number" class="form-control" data-kategori="peminjaman" data-key="max_buku" min="1" max="20" style="max-width:120px;">
            </div>

            <div class="form-row">
              <div class="form-row-label">
                Lama Peminjaman (hari)
                <div class="form-row-hint">Durasi pinjam default</div>
              </div>
              <input type="number" class="form-control" data-kategori="peminjaman" data-key="lama_pinjam" min="1" max="90" style="max-width:120px;">
            </div>

            <div class="form-row">
              <div class="form-row-label">
                Batas Perpanjangan
                <div class="form-row-hint">Maksimal perpanjangan per transaksi</div>
              </div>
              <input type="number" class="form-control" data-kategori="peminjaman" data-key="max_perpanjangan" min="0" max="5" style="max-width:120px;">
            </div>

            <div class="form-row">
              <div class="form-row-label">
                Denda per Hari (Rp)
                <div class="form-row-hint">Denda keterlambatan per hari</div>
              </div>
              <input type="number" class="form-control" data-kategori="peminjaman" data-key="denda_per_hari" min="0" style="max-width:180px;">
            </div>

            <div class="form-row">
              <div class="form-row-label">
                Maksimal Reservasi
                <div class="form-row-hint">Jumlah reservasi aktif per anggota</div>
              </div>
              <input type="number" class="form-control" data-kategori="peminjaman" data-key="max_reservasi" min="1" max="10" style="max-width:120px;">
            </div>

            <div class="settings-actions">
              <button class="btn btn-primary" data-save="peminjaman">
                <i data-lucide="save"></i> Simpan Peminjaman
              </button>
            </div>
          </div>

          <!-- ============================================
               PANEL DISEMBUNYIKAN SEMENTARA
               Tidak dihapus, hanya tidak bisa diakses
               karena tombol tab-nya display:none
               ============================================ -->

          <!-- NOTIFIKASI -->
          <div class="tab-content" id="tab-notifikasi">
            <h2>Pengaturan Notifikasi</h2>
            <p class="desc">Aktifkan/nonaktifkan notifikasi otomatis</p>

            <div class="form-row">
              <div class="form-row-label">
                Notifikasi Peminjaman
                <div class="form-row-hint">Saat buku berhasil dipinjam</div>
              </div>
              <label class="toggle-switch">
                <input type="checkbox" data-kategori="notifikasi" data-key="notif_pinjam" data-type="bool">
                <span class="toggle-slider"></span>
              </label>
            </div>

            <div class="form-row">
              <div class="form-row-label">
                Notifikasi Jatuh Tempo
                <div class="form-row-hint">Reminder H-1 sebelum jatuh tempo</div>
              </div>
              <label class="toggle-switch">
                <input type="checkbox" data-kategori="notifikasi" data-key="notif_jatuh_tempo" data-type="bool">
                <span class="toggle-slider"></span>
              </label>
            </div>

            <div class="form-row">
              <div class="form-row-label">
                Notifikasi Keterlambatan
                <div class="form-row-hint">Saat buku terlambat dikembalikan</div>
              </div>
              <label class="toggle-switch">
                <input type="checkbox" data-kategori="notifikasi" data-key="notif_terlambat" data-type="bool">
                <span class="toggle-slider"></span>
              </label>
            </div>

            <div class="form-row">
              <div class="form-row-label">
                Notifikasi Reservasi
                <div class="form-row-hint">Saat reservasi disetujui/ditolak</div>
              </div>
              <label class="toggle-switch">
                <input type="checkbox" data-kategori="notifikasi" data-key="notif_reservasi" data-type="bool">
                <span class="toggle-slider"></span>
              </label>
            </div>

            <div class="settings-actions">
              <button class="btn btn-primary" data-save="notifikasi">
                <i data-lucide="save"></i> Simpan Notifikasi
              </button>
            </div>
          </div>

          <!-- TAMPILAN -->
          <div class="tab-content" id="tab-tampilan">
            <h2>Pengaturan Tampilan</h2>
            <p class="desc">Kustomisasi tampilan aplikasi</p>

            <div class="form-row">
              <div class="form-row-label">Tema Default</div>
              <select class="form-control" data-kategori="tampilan" data-key="tema">
                <option value="light">Terang</option>
                <option value="dark">Gelap</option>
                <option value="auto">Otomatis</option>
              </select>
            </div>

            <div class="form-row">
              <div class="form-row-label">
                Sidebar Compact
                <div class="form-row-hint">Sidebar tampil lebih ringkas</div>
              </div>
              <label class="toggle-switch">
                <input type="checkbox" data-kategori="tampilan" data-key="sidebar_compact" data-type="bool">
                <span class="toggle-slider"></span>
              </label>
            </div>

            <div class="form-row">
              <div class="form-row-label">
                Dark Mode
                <div class="form-row-hint">Aktifkan mode gelap</div>
              </div>
              <label class="toggle-switch">
                <input type="checkbox" data-kategori="tampilan" data-key="dark_mode" data-type="bool">
                <span class="toggle-slider"></span>
              </label>
            </div>

            <div class="form-row">
              <div class="form-row-label">Ukuran Tampilan</div>
              <select class="form-control" data-kategori="tampilan" data-key="ukuran_tampilan">
                <option value="normal">Normal</option>
                <option value="compact">Compact</option>
                <option value="comfortable">Comfortable</option>
              </select>
            </div>

            <div class="settings-actions">
              <button class="btn btn-primary" data-save="tampilan">
                <i data-lucide="save"></i> Simpan Tampilan
              </button>
            </div>
          </div>

          <!-- KEAMANAN -->
          <div class="tab-content" id="tab-keamanan">
            <h2>Pengaturan Keamanan</h2>
            <p class="desc">Konfigurasi keamanan aplikasi</p>

            <div class="form-row">
              <div class="form-row-label">
                Session Timeout (menit)
                <div class="form-row-hint">Otomatis logout setelah idle</div>
              </div>
              <input type="number" class="form-control" data-kategori="keamanan" data-key="session_timeout" min="5" max="480" style="max-width:120px;">
            </div>

            <div class="form-row">
              <div class="form-row-label">
                Password Minimum
                <div class="form-row-hint">Jumlah karakter minimal password</div>
              </div>
              <input type="number" class="form-control" data-kategori="keamanan" data-key="password_min" min="4" max="32" style="max-width:120px;">
            </div>

            <div class="form-row">
              <div class="form-row-label">
                Login Protection
                <div class="form-row-hint">Blokir setelah 5 kali gagal login</div>
              </div>
              <label class="toggle-switch">
                <input type="checkbox" data-kategori="keamanan" data-key="login_protection" data-type="bool">
                <span class="toggle-slider"></span>
              </label>
            </div>

            <div class="form-row">
              <div class="form-row-label">
                Two-Factor Authentication
                <div class="form-row-hint">Verifikasi tambahan saat login</div>
              </div>
              <label class="toggle-switch">
                <input type="checkbox" data-kategori="keamanan" data-key="two_factor" data-type="bool">
                <span class="toggle-slider"></span>
              </label>
            </div>

            <div class="settings-actions">
              <button class="btn btn-primary" data-save="keamanan">
                <i data-lucide="save"></i> Simpan Keamanan
              </button>
            </div>
          </div>

        </div>
        <!-- ⬆️ Penutup .settings-panel -->

      </div>
      <!-- ⬆️ Penutup .settings-layout -->

    </div>

    <?php include __DIR__ . '/../components/footer.php'; ?>

  </div>
</div>

<div class="toast-container" id="toastContainer"></div>

<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script>if (typeof lucide !== 'undefined') lucide.createIcons();</script>
<script src="<?= $base_url ?>assets/js/sidebar.js"></script>
<script src="<?= $base_url ?>assets/js/topbar.js"></script>
<script>
(function () {
  'use strict';

  var API = '/api/settings';
  var toastContainer = document.getElementById('toastContainer');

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

  // ===== Tab Switching =====
  document.querySelectorAll('.settings-tab').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var tab = btn.getAttribute('data-tab');

      document.querySelectorAll('.settings-tab').forEach(function (b) { b.classList.remove('active'); });
      btn.classList.add('active');

      document.querySelectorAll('.tab-content').forEach(function (c) { c.classList.remove('active'); });
      document.getElementById('tab-' + tab).classList.add('active');
    });
  });

  // ===== Load Data =====
  async function loadData() {
    try {
      var res = await fetch(API + '/system-list.php', { credentials: 'include' });
      var data = await res.json();
      if (!data.success) { showToast(data.message, 'error'); return; }

      var all = data.data;

      Object.keys(all).forEach(function (kategori) {
        var settings = all[kategori];
        Object.keys(settings).forEach(function (key) {
          var item = settings[key];
          var val = item.value;

          var el = document.querySelector('[data-kategori="' + kategori + '"][data-key="' + key + '"]');
          if (!el) return;

          if (el.type === 'checkbox') {
            el.checked = (val === '1' || val === 'true' || val === true);
          } else {
            el.value = val !== null && val !== undefined ? val : '';
          }
        });
      });
    } catch (e) {
      console.error(e);
      showToast('Gagal memuat pengaturan', 'error');
    }
  }

  // ===== Save per Kategori =====
  document.querySelectorAll('[data-save]').forEach(function (btn) {
    btn.addEventListener('click', async function () {
      var kategori = btn.getAttribute('data-save');
      var inputs = document.querySelectorAll('[data-kategori="' + kategori + '"]');
      var settings = {};

      inputs.forEach(function (el) {
        var key = el.getAttribute('data-key');
        if (!key) return;

        if (el.type === 'checkbox') {
          settings[key] = el.checked ? '1' : '0';
        } else {
          settings[key] = el.value;
        }
      });

      btn.disabled = true;

      try {
        var res = await fetch(API + '/system-update.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          credentials: 'include',
          body: JSON.stringify({ kategori: kategori, settings: settings })
        });
        var data = await res.json();

        if (data.success) {
          showToast('Pengaturan ' + kategori + ' disimpan', 'success');
        } else {
          showToast(data.message || 'Gagal menyimpan', 'error');
        }
      } catch (e) {
        console.error(e);
        showToast('Tidak dapat terhubung ke server', 'error');
      } finally {
        btn.disabled = false;
      }
    });
  });

  // ===== Init =====
  loadData();

})();
</script>

</body>
</html>