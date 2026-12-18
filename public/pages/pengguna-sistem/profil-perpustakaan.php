<?php
/**
 * Profil Perpustakaan
 * E-Library MIKHB
 */
require_once __DIR__ . '/../../../app/config/database.php';
require_once __DIR__ . '/../../../app/core/Session.php';
require_once __DIR__ . '/../../../app/middleware/AuthMiddleware.php';

AuthMiddleware::requireLogin();

$user = Session::user();

$page_title  = 'Profil Perpustakaan';
$breadcrumb  = array('Pengguna & Sistem' => '#', 'Profil Perpustakaan' => '#');
$active_menu = 'profil-perpustakaan';
$base_url    = '../../';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Profil Perpustakaan - E-Library MIKHB</title>
  <link rel="icon" type="image/png" href="<?= $base_url ?>assets/img/mikhb.png">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= $base_url ?>assets/css/main.css">
  <link rel="stylesheet" href="<?= $base_url ?>assets/css/sidebar.css">
  <link rel="stylesheet" href="<?= $base_url ?>assets/css/topbar.css">
  <link rel="stylesheet" href="<?= $base_url ?>assets/css/table.css">

  <style>
    .form-section {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius-md);
      box-shadow: var(--shadow);
      margin-bottom: 20px;
      overflow: hidden;
    }
    .form-section-header {
      padding: 16px 20px;
      border-bottom: 1px solid var(--border);
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .form-section-header svg { width: 18px; height: 18px; color: var(--primary); }
    .form-section-header h3 {
      font-size: 15px;
      font-weight: 600;
      color: var(--text);
    }
    .form-section-body { padding: 20px; }

    .logo-upload-row {
      display: flex;
      gap: 20px;
      align-items: flex-start;
      padding: 16px;
      background: var(--surface-hover);
      border-radius: var(--radius);
      margin-bottom: 16px;
    }
    .logo-preview {
      width: 100px;
      height: 100px;
      border: 2px dashed var(--border);
      border-radius: var(--radius);
      display: grid; place-items: center;
      background: var(--surface);
      overflow: hidden;
      flex-shrink: 0;
      position: relative;
    }
    .logo-preview img {
      width: 100%; height: 100%; object-fit: contain;
      padding: 8px;
    }
    .logo-preview svg { width: 32px; height: 32px; color: var(--text-light); }
    .logo-upload-info {
      display: flex;
      flex-direction: column;
      gap: 8px;
      flex: 1;
    }
    .logo-upload-info p {
      font-size: 11px;
      color: var(--text-muted);
      line-height: 1.5;
    }

    .form-actions {
      display: flex;
      justify-content: flex-end;
      gap: 8px;
      padding-top: 8px;
    }

    @media print {
      .app-sidebar, .app-topbar, .form-actions { display: none !important; }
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
          <h1>Profil Perpustakaan</h1>
          <p>Kelola identitas perpustakaan</p>
        </div>
      </div>

      <form id="formProfil">
        <input type="hidden" id="profileId">
        <input type="hidden" id="logo_url">

        <!-- Identitas -->
        <div class="form-section">
          <div class="form-section-header">
            <i data-lucide="library"></i>
            <h3>Identitas Perpustakaan</h3>
          </div>
          <div class="form-section-body">

            <!-- Logo -->
            <div class="logo-upload-row">
              <div class="logo-preview" id="logoPreview">
                <i data-lucide="image"></i>
              </div>
              <div class="logo-upload-info">
                <input type="file" id="logoFile" accept="image/jpeg,image/png,image/webp,image/svg+xml" hidden>
                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                  <label for="logoFile" class="btn btn-outline btn-sm" style="cursor:pointer;">
                    <i data-lucide="upload"></i> Pilih Logo
                  </label>
                  <button type="button" class="btn btn-ghost btn-sm" id="btnHapusLogo" style="display:none;">
                    <i data-lucide="trash-2"></i> Hapus
                  </button>
                </div>
                <p>
                  Format: <strong>JPG, PNG, WEBP, SVG</strong><br>
                  Ukuran maksimal: <strong>2MB</strong><br>
                  Rekomendasi: <strong>200×200 px</strong>
                </p>
              </div>
            </div>

            <div class="form-grid">
              <div class="form-group">
                <label class="form-label">Nama Perpustakaan <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="nama" required>
                <span class="error-text" id="err-nama"></span>
              </div>

              <div class="form-group">
                <label class="form-label">Nama Kepala / Pimpinan</label>
                <input type="text" class="form-control" id="kepala">
              </div>

              <div class="form-group full">
                <label class="form-label">Deskripsi</label>
                <textarea class="form-control" id="deskripsi" rows="2"></textarea>
              </div>

              <div class="form-group full">
                <label class="form-label">Visi</label>
                <textarea class="form-control" id="visi" rows="2"></textarea>
              </div>

              <div class="form-group full">
                <label class="form-label">Misi</label>
                <textarea class="form-control" id="misi" rows="3"></textarea>
              </div>
            </div>
          </div>
        </div>

        <!-- Kontak -->
        <div class="form-section">
          <div class="form-section-header">
            <i data-lucide="contact"></i>
            <h3>Informasi Kontak</h3>
          </div>
          <div class="form-section-body">
            <div class="form-grid">
              <div class="form-group full">
                <label class="form-label">Alamat</label>
                <textarea class="form-control" id="alamat" rows="2"></textarea>
              </div>

              <div class="form-group">
                <label class="form-label">No. Telepon</label>
                <input type="text" class="form-control" id="telepon" placeholder="021-1234567">
              </div>

              <div class="form-group">
                <label class="form-label">Email</label>
                <input type="email" class="form-control" id="email" placeholder="email@contoh.com">
                <span class="error-text" id="err-email"></span>
              </div>

              <div class="form-group full">
                <label class="form-label">Website</label>
                <input type="url" class="form-control" id="website" placeholder="https://contoh.com">
                <span class="error-text" id="err-website"></span>
              </div>
            </div>
          </div>
        </div>

        <div class="form-actions">
          <button type="button" class="btn btn-outline" id="btnReset">
            <i data-lucide="rotate-ccw"></i> Reset
          </button>
          <button type="submit" class="btn btn-primary" id="btnSimpan">
            <i data-lucide="save"></i> Simpan Perubahan
          </button>
        </div>
      </form>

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
  var formProfil = document.getElementById('formProfil');
  var logoFile   = document.getElementById('logoFile');
  var logoUrl    = document.getElementById('logo_url');
  var logoPreview= document.getElementById('logoPreview');
  var btnHapusLogo = document.getElementById('btnHapusLogo');
  var btnSimpan  = document.getElementById('btnSimpan');
  var currentData = null;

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

  function setLogoPreview(url) {
    if (url) {
      logoPreview.innerHTML = '<img src="' + esc(url) + '" alt="logo">';
      btnHapusLogo.style.display = 'inline-flex';
    } else {
      logoPreview.innerHTML = '<i data-lucide="image"></i>';
      btnHapusLogo.style.display = 'none';
    }
    if (typeof lucide !== 'undefined') lucide.createIcons();
  }

  // ===== Load Profil =====
  async function loadProfil() {
    try {
      var res = await fetch(API + '/library-profile.php', { credentials: 'include' });
      var data = await res.json();
      if (!data.success) { showToast(data.message, 'error'); return; }

      currentData = data.data;

      document.getElementById('profileId').value = data.data.id || '';
      document.getElementById('nama').value = data.data.nama || '';
      document.getElementById('kepala').value = data.data.kepala || '';
      document.getElementById('alamat').value = data.data.alamat || '';
      document.getElementById('telepon').value = data.data.telepon || '';
      document.getElementById('email').value = data.data.email || '';
      document.getElementById('website').value = data.data.website || '';
      document.getElementById('deskripsi').value = data.data.deskripsi || '';
      document.getElementById('visi').value = data.data.visi || '';
      document.getElementById('misi').value = data.data.misi || '';

      logoUrl.value = data.data.logo_url || '';
      setLogoPreview(data.data.logo_url || '');
    } catch (e) {
      console.error(e);
      showToast('Gagal memuat profil', 'error');
    }
  }

  // ===== Upload Logo =====
  logoFile.addEventListener('change', async function () {
    if (!logoFile.files.length) return;
    var file = logoFile.files[0];

    if (file.size > 2 * 1024 * 1024) {
      showToast('Ukuran file maksimal 2MB', 'error');
      logoFile.value = '';
      return;
    }

    var reader = new FileReader();
    reader.onload = function (e) {
      logoPreview.innerHTML = '<img src="' + e.target.result + '" alt="preview">';
    };
    reader.readAsDataURL(file);

    try {
      var fd = new FormData();
      fd.append('logo', file);

      var res = await fetch(API + '/upload-logo.php', {
        method: 'POST',
        credentials: 'include',
        body: fd
      });
      var data = await res.json();

      if (data.success) {
        logoUrl.value = data.data.logo_url;
        setLogoPreview(data.data.logo_url);
        showToast('Logo berhasil di-upload', 'success');
      } else {
        showToast(data.message || 'Upload gagal', 'error');
        setLogoPreview(logoUrl.value);
      }
    } catch (e) {
      console.error(e);
      showToast('Tidak dapat terhubung ke server', 'error');
      setLogoPreview(logoUrl.value);
    } finally {
      logoFile.value = '';
    }
  });

  btnHapusLogo.addEventListener('click', function () {
    if (confirm('Hapus logo?')) {
      logoUrl.value = '';
      setLogoPreview('');
    }
  });

  // ===== Submit =====
  formProfil.addEventListener('submit', async function (e) {
    e.preventDefault();

    var payload = {
      id: document.getElementById('profileId').value,
      nama: document.getElementById('nama').value.trim(),
      kepala: document.getElementById('kepala').value.trim(),
      alamat: document.getElementById('alamat').value.trim(),
      telepon: document.getElementById('telepon').value.trim(),
      email: document.getElementById('email').value.trim(),
      website: document.getElementById('website').value.trim(),
      deskripsi: document.getElementById('deskripsi').value.trim(),
      visi: document.getElementById('visi').value.trim(),
      misi: document.getElementById('misi').value.trim(),
      logo_url: logoUrl.value
    };

    document.querySelectorAll('.error-text').forEach(function (el) { el.textContent = ''; });
    document.querySelectorAll('.form-control').forEach(function (el) { el.classList.remove('is-invalid'); });

    btnSimpan.disabled = true;

    try {
      var res = await fetch(API + '/library-profile.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'include',
        body: JSON.stringify(payload)
      });
      var data = await res.json();

      if (data.success) {
        showToast(data.message, 'success');
        loadProfil();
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

  // ===== Reset =====
  document.getElementById('btnReset').addEventListener('click', function () {
    if (confirm('Reset form ke data tersimpan?')) {
      loadProfil();
    }
  });

  // ===== Init =====
  loadProfil();

})();
</script>

</body>
</html>