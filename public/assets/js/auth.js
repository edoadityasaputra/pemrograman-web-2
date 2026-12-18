/**
 * Auth Logic — Login Page
 * E-Library MIKHB
 */

(function () {
  'use strict';

  // ===== Konfigurasi =====
const BASE_URL  = window.location.pathname.replace(/\/[^\/]*$/, '');
const API_BASE  = BASE_URL + '/api/auth';
const DASHBOARD = BASE_URL + '/pages/dashboard.php';

  // ===== Elemen =====
  const form       = document.getElementById('loginForm');
  const usernameEl = document.getElementById('username');
  const passwordEl = document.getElementById('password');
  const btnLogin   = document.getElementById('btnLogin');
  const btnText    = btnLogin.querySelector('.btn-text');
  const btnLoader  = btnLogin.querySelector('.btn-loader');
  const alertBox   = document.getElementById('alertBox');
  const toast      = document.getElementById('toast');
  const togglePass = document.getElementById('togglePassword');

  // ===== State =====
  let isSubmitting = false;

  // ===== Reset UI saat halaman dibuka =====
  function resetButton() {
    isSubmitting = false;
    btnLogin.disabled = false;
    btnText.hidden    = false;
    btnLoader.hidden  = true;
  }

  // Paksa reset saat halaman ditampilkan (termasuk dari bfcache browser)
  window.addEventListener('pageshow', function (e) {
    resetButton();
  });

  // Reset saat halaman di-load
  window.addEventListener('load', function () {
    resetButton();
  });

  // ===== Toggle Show/Hide Password =====
  togglePass.addEventListener('click', function () {
    const isPass = passwordEl.type === 'password';
    passwordEl.type = isPass ? 'text' : 'password';
    togglePass.setAttribute('aria-label', isPass ? 'Sembunyikan password' : 'Tampilkan password');
  });

  // ===== Helper: Set Error =====
  function setError(input, errId, message) {
    const errEl = document.getElementById(errId);
    if (message) {
      input.classList.add('is-invalid');
      errEl.textContent = message;
    } else {
      input.classList.remove('is-invalid');
      errEl.textContent = '';
    }
  }

  // ===== Helper: Toast =====
  function showToast(message, type) {
    type = type || 'success';
    toast.textContent = message;
    toast.className = 'toast ' + type;
    toast.hidden = false;
    clearTimeout(toast._timer);
    toast._timer = setTimeout(function () {
      toast.hidden = true;
    }, 3000);
  }

  // ===== Helper: Alert =====
  function showAlert(message, type) {
    type = type || 'error';
    alertBox.textContent = message;
    alertBox.className = 'alert ' + type;
    alertBox.hidden = false;
    clearTimeout(alertBox._timer);
    alertBox._timer = setTimeout(function () {
      alertBox.hidden = true;
    }, 5000);
  }

  // ===== Helper: Loading State =====
  function setLoading(state) {
    isSubmitting = state;
    btnLogin.disabled = state;
    btnText.hidden    = state;
    btnLoader.hidden  = !state;
  }

  // ===== Pesan dari Server =====
  if (window.__SERVER_MSG__) {
    if (window.__SERVER_MSG__.expired) {
      showAlert('Session Anda telah berakhir. Silakan login kembali.', 'warning');
    }
    if (window.__SERVER_MSG__.error) {
      showAlert(window.__SERVER_MSG__.error, 'error');
    }
  }

  // ===== Hapus error saat user mengetik =====
  usernameEl.addEventListener('input', function () {
    setError(usernameEl, 'err-username', '');
  });
  passwordEl.addEventListener('input', function () {
    setError(passwordEl, 'err-password', '');
  });

  // ===== Submit Form =====
  form.addEventListener('submit', async function (e) {
    e.preventDefault();

    // Cegah submit ganda
    if (isSubmitting) return;

    const username = usernameEl.value.trim();
    const password = passwordEl.value.trim();

    // Reset error
    setError(usernameEl, 'err-username', '');
    setError(passwordEl, 'err-password', '');

    // Validasi client
    let valid = true;
    if (!username) {
      setError(usernameEl, 'err-username', 'Username wajib diisi');
      valid = false;
    }
    if (!password) {
      setError(passwordEl, 'err-password', 'Password wajib diisi');
      valid = false;
    }
    if (!valid) return;

    setLoading(true);

    // Timeout pengaman: kalau 15 detik tidak selesai, reset tombol
    const safetyTimer = setTimeout(function () {
      if (isSubmitting) {
        setLoading(false);
        showAlert('Server tidak merespons. Coba lagi.', 'error');
      }
    }, 15000);

    try {
      const res = await fetch(API_BASE + '/login.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'include',
        body: JSON.stringify({ username: username, password: password })
      });

      clearTimeout(safetyTimer);

      // Kalau response bukan JSON (misal error 500 HTML)
      let data;
      try {
        data = await res.json();
      } catch (parseErr) {
        console.error('Response bukan JSON:', parseErr);
        setLoading(false);
        showAlert('Server error. Cek koneksi atau hubungi admin.', 'error');
        return;
      }

      if (data.success) {
        showAlert('Login berhasil! Mengalihkan...', 'success');
        showToast('Selamat datang, ' + data.data.user.nama, 'success');

        // Simpan preferensi "ingat saya"
        try {
          if (document.getElementById('remember').checked) {
            localStorage.setItem('elibrary_last_user', username);
          } else {
            localStorage.removeItem('elibrary_last_user');
          }
        } catch (e) {}

        // Redirect — tombol TETAP loading sampai pindah halaman
        const target = data.data.redirect || DASHBOARD;
        setTimeout(function () {
          window.location.href = target;
        }, 800);

        // Fallback: kalau 3 detik belum pindah, paksa redirect
        setTimeout(function () {
          if (window.location.pathname.indexOf('login.php') !== -1) {
            window.location.href = target;
          }
        }, 3000);

      } else {
        // Login gagal — reset tombol
        if (data.data && data.data.errors) {
          Object.keys(data.data.errors).forEach(function (field) {
            const input = document.getElementById(field);
            if (input) setError(input, 'err-' + field, data.data.errors[field]);
          });
        }
        showAlert(data.message || 'Login gagal', 'error');
        showToast(data.message || 'Login gagal', 'error');
        setLoading(false);
      }

    } catch (err) {
      clearTimeout(safetyTimer);
      console.error(err);
      showAlert('Tidak dapat terhubung ke server. Cek koneksi Anda.', 'error');
      setLoading(false);
    }
  });

  // ===== Auto-fill username dari "ingat saya" =====
  try {
    const lastUser = localStorage.getItem('elibrary_last_user');
    if (lastUser) {
      usernameEl.value = lastUser;
      document.getElementById('remember').checked = true;
      passwordEl.focus();
    } else {
      usernameEl.focus();
    }
  } catch (e) {
    usernameEl.focus();
  }

})();