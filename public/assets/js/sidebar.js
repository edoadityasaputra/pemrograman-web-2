/**
 * Sidebar Logic — Accordion (Anti Double-Listener)
 * E-Library MIKHB
 */
(function () {
  'use strict';

  // ⚠️ Kalau script sudah jalan sebelumnya, jangan pasang listener lagi
  if (window.__SIDEBAR_INIT__) {
    console.warn('sidebar.js sudah pernah di-init, skip.');
    return;
  }
  window.__SIDEBAR_INIT__ = true;

  var sidebar   = document.getElementById('appSidebar');
  var overlay   = document.getElementById('sidebarOverlay');
  var toggleBtn = document.getElementById('sidebarToggle');

  if (!sidebar) return;

  // ===== Mobile toggle =====
  function openSidebar() {
    sidebar.classList.add('is-open');
    if (overlay) overlay.classList.add('is-visible');
    document.body.style.overflow = 'hidden';
  }
  function closeSidebar() {
    sidebar.classList.remove('is-open');
    if (overlay) overlay.classList.remove('is-visible');
    document.body.style.overflow = '';
  }

  if (toggleBtn) {
    toggleBtn.addEventListener('click', function () {
      if (sidebar.classList.contains('is-open')) closeSidebar();
      else openSidebar();
    });
  }
  if (overlay) overlay.addEventListener('click', closeSidebar);

  window.addEventListener('resize', function () {
    if (window.innerWidth > 900) closeSidebar();
  });

  // ============================================
  // Accordion
  // ============================================
  document.querySelectorAll('.sidebar-section-toggle').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      e.preventDefault();

      var currentSection = btn.closest('.sidebar-section');
      if (!currentSection) return;

      var isOpen = currentSection.classList.contains('is-open');

      // Tutup semua
      document.querySelectorAll('.sidebar-section.is-open').forEach(function (sec) {
        sec.classList.remove('is-open');
      });

      // Kalau tadi tertutup, buka sekarang
      if (!isOpen) {
        currentSection.classList.add('is-open');
      }
    });
  });

  // Auto-open section aktif
  var activeLink = document.querySelector('.sidebar-submenu .sidebar-link.active');
  if (activeLink) {
    var parentSection = activeLink.closest('.sidebar-section');
    if (parentSection && parentSection.querySelector('.sidebar-section-toggle')) {
      parentSection.classList.add('is-open');
    }
  }

  document.querySelectorAll('.sidebar-link').forEach(function (link) {
    link.addEventListener('click', function () {
      if (window.innerWidth <= 900) closeSidebar();
    });
  });

})();