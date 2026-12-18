<?php
/**
 * Halaman Login Admin/Petugas
 * E-Library MIKHB
 */
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/core/Session.php';

Session::start();

// Kalau sudah login admin, redirect ke dashboard
if (Session::isLoggedIn()) {
    header('Location: pages/dashboard.php');
    exit;
}

// Ambil pesan dari query string
$expired = isset($_GET['expired']) ? true : false;
$error   = isset($_GET['error']) ? htmlspecialchars($_GET['error']) : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Login Admin - E-Library MIKHB</title>

  <link rel="icon" type="image/png" href="assets/img/mikhb.png">
  <link rel="apple-touch-icon" href="assets/img/mikhb.png">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="assets/css/login.css?v=4">
</head>
<body>
  <div class="login-wrapper">

    <!-- ============================================
         Panel Kiri: Branding
         ============================================ -->
    <div class="login-brand">
      <div class="brand-content">

        <div class="brand-logo">
          <img src="assets/img/mikhb.png" alt="Logo MIKHB">
        </div>

        <h1>E-Library MIKHB</h1>
        <p>Sistem Informasi Perpustakaan Digital Sekolah</p>

        <ul class="brand-features">
          <li>Kelola koleksi buku &amp; e-book</li>
          <li>Peminjaman &amp; pengembalian cepat</li>
          <li>Laporan otomatis &amp; real-time</li>
        </ul>
      </div>

      <div class="brand-footer">
        &copy; <?= date('Y') ?> Perpustakaan MIKHB. All rights reserved.
      </div>
    </div>

    <!-- ============================================
         Panel Kanan: Form Login
         ============================================ -->
    <div class="login-form-panel">
      <div class="form-container">

        <!-- Header Form -->
        <div class="form-header">
          <div class="form-badge">
            <i data-lucide="shield-check"></i> Login Admin / Petugas
          </div>
          <h2>Selamat Datang</h2>
          <p>Silakan login untuk melanjutkan ke panel admin</p>
        </div>

        <!-- Form -->
        <form id="loginForm" novalidate autocomplete="on">

          <!-- Username -->
          <div class="form-group">
            <label for="username">Username atau Email</label>
            <div class="input-wrapper">
              <svg class="input-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                   viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                   stroke-linecap="round" stroke-linejoin="round">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                <circle cx="12" cy="7" r="4"/>
              </svg>
              <input type="text" id="username" name="username"
                     placeholder="Masukkan username atau email"
                     autocomplete="username" required>
            </div>
            <span class="error-text" id="err-username"></span>
          </div>

          <!-- Password -->
          <div class="form-group">
            <label for="password">Password</label>
            <div class="input-wrapper">
              <svg class="input-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18"
                   viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                   stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
              </svg>
              <input type="password" id="password" name="password"
                     placeholder="Masukkan password"
                     autocomplete="current-password" required>
              <button type="button" class="toggle-password" id="togglePassword"
                      aria-label="Tampilkan password">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24"
                     fill="none" stroke="currentColor" stroke-width="2"
                     stroke-linecap="round" stroke-linejoin="round">
                  <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                  <circle cx="12" cy="12" r="3"/>
                </svg>
              </button>
            </div>
            <span class="error-text" id="err-password"></span>
          </div>

          <!-- Remember & Forgot -->
          <div class="form-row">
            <label class="checkbox-label">
              <input type="checkbox" id="remember">
              <span>Ingat saya</span>
            </label>
            <a href="#" class="link-forgot">Lupa password?</a>
          </div>

          <!-- Tombol Login -->
          <button type="submit" class="btn-login" id="btnLogin">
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

        <!-- Alert -->
        <div class="alert" id="alertBox" hidden></div>

        <!-- ============================================
             Switch ke Login Anggota
             ============================================ -->
        <div class="login-divider">
          <span>atau</span>
        </div>

        <div class="login-switch">
          <a href="member/login.php" class="login-switch-link">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24"
                 fill="none" stroke="currentColor" stroke-width="2"
                 stroke-linecap="round" stroke-linejoin="round">
              <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
              <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
            </svg>
            Login sebagai Anggota
          </a>
        </div>

      </div>
    </div>
  </div>

  <!-- Toast -->
  <div class="toast" id="toast" hidden></div>

  <script>
    window.__SERVER_MSG__ = {
      expired: <?= $expired ? 'true' : 'false' ?>,
      error: <?= json_encode($error) ?>
    };
  </script>

  <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
  <script>if (typeof lucide !== 'undefined') lucide.createIcons();</script>
  <script src="assets/js/auth.js?v=4"></script>
</body>
</html>