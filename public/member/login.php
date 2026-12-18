<?php
/**
 * Login Anggota
 * E-Library MIKHB — Member Area
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/core/Session.php';

Session::start();

// Kalau sudah login, redirect ke dashboard member
if (Session::has('member_id')) {
    header('Location: index.php');
    exit;
}

$expired = isset($_GET['expired']) ? true : false;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Login Anggota - E-Library MIKHB</title>

  <link rel="icon" type="image/png" href="../assets/img/mikhb.png">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="assets/css/member.css">
</head>
<body>

<div class="member-login-wrapper">

  <!-- Panel Kiri: Branding -->
  <div class="member-brand">
    <div class="brand-content">
      <div class="brand-logo">
        <img src="../assets/img/mikhb.png" alt="Logo MIKHB">
      </div>

      <h1>Perpustakaan Digital</h1>
      <p class="brand-sub">MIKHB — Sistem Informasi Perpustakaan</p>

      <div class="brand-features">
        <div class="brand-feature">
          <div class="feature-icon"><i data-lucide="book-open"></i></div>
          <div>
            <strong>Katalog Lengkap</strong>
            <span>Ribuan buku siap dipinjam</span>
          </div>
        </div>
        <div class="brand-feature">
          <div class="feature-icon"><i data-lucide="bookmark"></i></div>
          <div>
            <strong>Reservasi Online</strong>
            <span>Pesan buku dari mana saja</span>
          </div>
        </div>
        <div class="brand-feature">
          <div class="feature-icon"><i data-lucide="file-text"></i></div>
          <div>
            <strong>E-Book Digital</strong>
            <span>Baca & unduh koleksi digital</span>
          </div>
        </div>
      </div>
    </div>

    <div class="brand-footer">
      © <?= date('Y') ?> Perpustakaan MIKHB. All rights reserved.
    </div>
  </div>

  <!-- Panel Kanan: Form -->
  <div class="member-form-panel">
    <div class="member-form-container">

      <div class="member-form-header">
        <h2>Selamat Datang 👋</h2>
        <p>Login untuk mengakses perpustakaan digital</p>
      </div>

      <form id="memberLoginForm" novalidate>

        <div class="member-form-group">
          <label for="email">Email</label>
          <div class="member-input-wrapper">
            <svg class="member-input-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                 viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                 stroke-linecap="round" stroke-linejoin="round">
              <rect x="2" y="4" width="20" height="16" rx="2"/>
              <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>
            </svg>
            <input type="email" id="email" name="email"
                   placeholder="nama@email.com"
                   autocomplete="email" required>
          </div>
          <span class="member-error" id="err-email"></span>
        </div>

        <div class="member-form-group">
          <label for="password">Password</label>
          <div class="member-input-wrapper">
            <svg class="member-input-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                 viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                 stroke-linecap="round" stroke-linejoin="round">
              <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
              <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
            </svg>
            <input type="password" id="password" name="password"
                   placeholder="Masukkan password"
                   autocomplete="current-password" required>
            <button type="button" class="member-toggle-password" id="togglePassword" aria-label="Tampilkan password">
              <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24"
                   fill="none" stroke="currentColor" stroke-width="2"
                   stroke-linecap="round" stroke-linejoin="round">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                <circle cx="12" cy="12" r="3"/>
              </svg>
            </button>
          </div>
          <span class="member-error" id="err-password"></span>
        </div>

        <div class="member-form-row">
          <label class="member-checkbox">
            <input type="checkbox" id="remember">
            <span>Ingat saya</span>
          </label>
          <a href="#" class="member-link-forgot">Lupa password?</a>
        </div>

        <button type="submit" class="member-btn-login" id="btnLogin">
          <span class="btn-text">Login</span>
          <span class="btn-loader" hidden>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="12" cy="12" r="10" opacity="0.25"/>
              <path d="M12 2a10 10 0 0 1 10 10" stroke-linecap="round">
                <animateTransform attributeName="transform" type="rotate"
                  from="0 12 12" to="360 12 12" dur="0.8s" repeatCount="indefinite"/>
              </path>
            </svg>
            Memproses...
          </span>
        </button>
      </form>

      <div class="member-alert" id="alertBox" hidden></div>

      <div class="member-info-box">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24"
             fill="none" stroke="currentColor" stroke-width="2"
             stroke-linecap="round" stroke-linejoin="round">
          <circle cx="12" cy="12" r="10"/>
          <path d="M12 16v-4"/>
          <path d="M12 8h.01"/>
        </svg>
        <div>
          <strong>Password awal:</strong> tanggal lahir Anda (DDMMYYYY).<br>
          Contoh: lahir 5 Januari 2005 → password <code>05012005</code>.
          <br>Hubungi petugas jika lupa password.
        </div>
      </div>

      <div class="member-login-footer">
        <a href="../login.php">← Login Admin / Petugas</a>
      </div>

    </div>
  </div>

</div>

<div class="member-toast" id="toast" hidden></div>

<script>
  window.__SERVER_MSG__ = {
    expired: <?= $expired ? 'true' : 'false' ?>
  };
</script>

<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script>if (typeof lucide !== 'undefined') lucide.createIcons();</script>
<script>
(function () {
  'use strict';

  var API = '/api/auth';

  var form       = document.getElementById('memberLoginForm');
  var emailEl    = document.getElementById('email');
  var passwordEl = document.getElementById('password');
  var btnLogin   = document.getElementById('btnLogin');
  var btnText    = btnLogin.querySelector('.btn-text');
  var btnLoader  = btnLogin.querySelector('.btn-loader');
  var alertBox   = document.getElementById('alertBox');
  var toast      = document.getElementById('toast');
  var togglePass = document.getElementById('togglePassword');

  // Toggle password
  togglePass.addEventListener('click', function () {
    var isPass = passwordEl.type === 'password';
    passwordEl.type = isPass ? 'text' : 'password';
  });

  function setError(input, errId, msg) {
    var errEl = document.getElementById(errId);
    if (msg) {
      input.classList.add('is-invalid');
      errEl.textContent = msg;
    } else {
      input.classList.remove('is-invalid');
      errEl.textContent = '';
    }
  }

  function showToast(message, type) {
    type = type || 'success';
    toast.textContent = message;
    toast.className = 'member-toast ' + type;
    toast.hidden = false;
    clearTimeout(toast._timer);
    toast._timer = setTimeout(function () { toast.hidden = true; }, 3000);
  }

  function showAlert(message, type) {
    type = type || 'error';
    alertBox.textContent = message;
    alertBox.className = 'member-alert ' + type;
    alertBox.hidden = false;
    clearTimeout(alertBox._timer);
    alertBox._timer = setTimeout(function () { alertBox.hidden = true; }, 5000);
  }

  function setLoading(state) {
    btnLogin.disabled = state;
    btnText.hidden    = state;
    btnLoader.hidden  = !state;
  }

  if (window.__SERVER_MSG__ && window.__SERVER_MSG__.expired) {
    showAlert('Session Anda telah berakhir. Silakan login kembali.', 'warning');
  }

  emailEl.addEventListener('input', function () { setError(emailEl, 'err-email', ''); });
  passwordEl.addEventListener('input', function () { setError(passwordEl, 'err-password', ''); });

  form.addEventListener('submit', async function (e) {
    e.preventDefault();

    var email = emailEl.value.trim();
    var password = passwordEl.value;

    setError(emailEl, 'err-email', '');
    setError(passwordEl, 'err-password', '');

    var valid = true;
    if (!email) { setError(emailEl, 'err-email', 'Email wajib diisi'); valid = false; }
    else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      setError(emailEl, 'err-email', 'Format email tidak valid'); valid = false;
    }
    if (!password) { setError(passwordEl, 'err-password', 'Password wajib diisi'); valid = false; }
    if (!valid) return;

    setLoading(true);

    try {
      var res = await fetch(API + '/member-login.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'include',
        body: JSON.stringify({ email: email, password: password })
      });
      var data = await res.json();

      if (data.success) {
        showAlert('Login berhasil! Mengalihkan...', 'success');
        showToast('Selamat datang, ' + data.data.member.nama, 'success');

        setTimeout(function () {
          window.location.href = data.data.redirect || 'index.php';
        }, 1000);
      } else {
        if (data.data && data.data.errors) {
          Object.keys(data.data.errors).forEach(function (f) {
            var input = document.getElementById(f);
            if (input) setError(input, 'err-' + f, data.data.errors[f]);
          });
        }
        showAlert(data.message || 'Login gagal', 'error');
        showToast(data.message || 'Login gagal', 'error');
        setLoading(false);
      }
    } catch (err) {
      console.error(err);
      showAlert('Tidak dapat terhubung ke server', 'error');
      setLoading(false);
    }
  });

})();
</script>

</body>
</html>