/**
 * Topbar Logic — User Dropdown + Notifikasi
 * E-Library MIKHB
 */
(function () {
  'use strict';

  // ⚠️ Cegah listener ganda
  if (window.__TOPBAR_INIT__) return;
  window.__TOPBAR_INIT__ = true;

  const userBtn      = document.getElementById('topbarUserBtn');
  const dropdown     = document.getElementById('topbarDropdown');
  const notifBtn     = document.getElementById('topbarNotifBtn');
  const notifDropdown = document.getElementById('topbarNotifDropdown');
  const notifBadge   = document.getElementById('topbarNotifBadge');
  const notifCount   = document.getElementById('topbarNotifCount');
  const notifList    = document.getElementById('topbarNotifList');

  // ============================================
  // User Dropdown
  // ============================================
  if (userBtn && dropdown) {
    userBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      dropdown.classList.toggle('is-open');
      if (notifDropdown) notifDropdown.classList.remove('is-open');
    });
  }

  // ============================================
  // Notifikasi Dropdown
  // ============================================
  if (notifBtn && notifDropdown) {
    notifBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      notifDropdown.classList.toggle('is-open');
      if (dropdown) dropdown.classList.remove('is-open');

      if (notifDropdown.classList.contains('is-open')) {
        loadNotifications();
      }
    });
  }

  // ============================================
  // Klik di luar → tutup semua dropdown
  // ============================================
  document.addEventListener('click', function (e) {
    if (dropdown && !dropdown.contains(e.target) && userBtn && !userBtn.contains(e.target)) {
      dropdown.classList.remove('is-open');
    }
    if (notifDropdown && !notifDropdown.contains(e.target) && notifBtn && !notifBtn.contains(e.target)) {
      notifDropdown.classList.remove('is-open');
    }
  });

  // ESC → tutup semua
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      if (dropdown) dropdown.classList.remove('is-open');
      if (notifDropdown) notifDropdown.classList.remove('is-open');
    }
  });

  // ============================================
  // Load Notifikasi
  // ============================================
  function loadNotifications() {
    if (!notifList) return;

    notifList.innerHTML = '<div class="topbar-notif-loading">Memuat...</div>';

    fetch('/api/notifications/list.php', { credentials: 'include' })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        if (!data.success) {
          notifList.innerHTML = '<div class="topbar-notif-empty">Gagal memuat</div>';
          return;
        }

        const items = data.data.items || [];
        const total = data.data.total || 0;

        // Update badge
        if (notifBadge) {
          if (total > 0) {
            notifBadge.textContent = total > 99 ? '99+' : total;
            notifBadge.hidden = false;
          } else {
            notifBadge.hidden = true;
          }
        }

        // Update header
        if (notifCount) {
          notifCount.textContent = total + ' baru';
        }

        // Render list
        if (items.length === 0) {
          notifList.innerHTML = '<div class="topbar-notif-empty">Tidak ada notifikasi</div>';
          return;
        }

        let html = '';
        items.forEach(function (n) {
          const cls = n.type === 'terlambat' ? 'danger' : 'info';
          html += '<a href="' + n.url + '" class="topbar-notif-item ' + cls + '">' +
            '<div class="topbar-notif-icon"><i data-lucide="' + n.icon + '"></i></div>' +
            '<div class="topbar-notif-body">' +
              '<div class="topbar-notif-title">' + escapeHtml(n.title) + '</div>' +
              '<div class="topbar-notif-text">' + escapeHtml(n.text) + '</div>' +
              '<div class="topbar-notif-time">' + escapeHtml(n.time) + '</div>' +
            '</div>' +
          '</a>';
        });

        notifList.innerHTML = html;
        if (typeof lucide !== 'undefined') lucide.createIcons();
      })
      .catch(function (err) {
        console.error('Notif error:', err);
        notifList.innerHTML = '<div class="topbar-notif-empty">Gagal terhubung</div>';
      });
  }

  function escapeHtml(s) {
    if (s === null || s === undefined) return '';
    return String(s)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  // Load badge saat halaman dibuka (tanpa buka dropdown)
  loadNotificationBadgeOnly();

  function loadNotificationBadgeOnly() {
    fetch('/api/notifications/list.php', { credentials: 'include' })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        if (data.success && notifBadge) {
          const total = data.data.total || 0;
          if (total > 0) {
            notifBadge.textContent = total > 99 ? '99+' : total;
            notifBadge.hidden = false;
          } else {
            notifBadge.hidden = true;
          }
          if (notifCount) notifCount.textContent = total + ' baru';
        }
      })
      .catch(function () { /* silent */ });
  }

  // ============================================
  // Logout
  // ============================================
  const logoutBtn = document.getElementById('topbarLogout');
  if (logoutBtn) {
    logoutBtn.addEventListener('click', function (e) {
      e.preventDefault();
      if (confirm('Yakin ingin logout?')) {
        window.location.href = '../logout.php';
      }
    });
  }

})();