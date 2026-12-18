<?php
/**
 * Sidebar Component — Accordion (Versi Benar)
 * E-Library MIKHB
 */

$active_menu = isset($active_menu) ? $active_menu : '';
$base_url    = isset($base_url) ? $base_url : '../';

function menuActive($slug, $active) {
    return $slug === $active ? 'active' : '';
}
function sectionActive($slugs, $active) {
    return in_array($active, $slugs) ? 'is-open' : '';
}
?>

<aside class="app-sidebar" id="appSidebar">

  <div class="sidebar-header">
    <div class="sidebar-logo">
      <img src="<?= $base_url ?>assets/img/mikhb.png" alt="Logo MIKHB">
    </div>
    <div class="sidebar-brand">
      <span class="sidebar-brand-name">E-Library</span>
      <span class="sidebar-brand-sub">MIKHB</span>
    </div>
  </div>

  <nav class="sidebar-nav">

    <!-- Dashboard (single link) -->
    <div class="sidebar-section">
      <a href="<?= $base_url ?>pages/dashboard.php"
         class="sidebar-link <?= menuActive('dashboard', $active_menu) ?>">
        <i data-lucide="layout-dashboard"></i>
        <span class="sidebar-link-text">Dashboard</span>
      </a>
    </div>

    <!-- Data Master -->
    <div class="sidebar-section <?= sectionActive(['buku','kategori','penulis','penerbit','anggota'], $active_menu) ?>">
      <button type="button" class="sidebar-section-toggle">
        <i data-lucide="database"></i>
        <span class="sidebar-section-label">Data Master</span>
        <i data-lucide="chevron-right" class="sidebar-section-arrow"></i>
      </button>
      <ul class="sidebar-submenu">
        <li><a href="<?= $base_url ?>pages/data-master/buku.php"     class="sidebar-link <?= menuActive('buku', $active_menu) ?>"><span class="sidebar-link-text">Data Buku</span></a></li>
        <li><a href="<?= $base_url ?>pages/data-master/kategori.php" class="sidebar-link <?= menuActive('kategori', $active_menu) ?>"><span class="sidebar-link-text">Data Kategori</span></a></li>
        <li><a href="<?= $base_url ?>pages/data-master/penulis.php"  class="sidebar-link <?= menuActive('penulis', $active_menu) ?>"><span class="sidebar-link-text">Data Penulis</span></a></li>
        <li><a href="<?= $base_url ?>pages/data-master/penerbit.php" class="sidebar-link <?= menuActive('penerbit', $active_menu) ?>"><span class="sidebar-link-text">Data Penerbit</span></a></li>
        <li><a href="<?= $base_url ?>pages/data-master/anggota.php"  class="sidebar-link <?= menuActive('anggota', $active_menu) ?>"><span class="sidebar-link-text">Data Anggota</span></a></li>
      </ul>
    </div>

    <!-- Transaksi -->
    <div class="sidebar-section <?= sectionActive(['peminjaman','pengembalian','reservasi'], $active_menu) ?>">
      <button type="button" class="sidebar-section-toggle">
        <i data-lucide="repeat"></i>
        <span class="sidebar-section-label">Transaksi</span>
        <i data-lucide="chevron-right" class="sidebar-section-arrow"></i>
      </button>
      <ul class="sidebar-submenu">
        <li><a href="<?= $base_url ?>pages/transaksi/peminjaman.php"   class="sidebar-link <?= menuActive('peminjaman', $active_menu) ?>"><span class="sidebar-link-text">Peminjaman</span></a></li>
        <li><a href="<?= $base_url ?>pages/transaksi/pengembalian.php" class="sidebar-link <?= menuActive('pengembalian', $active_menu) ?>"><span class="sidebar-link-text">Pengembalian</span></a></li>
        <li><a href="<?= $base_url ?>pages/transaksi/reservasi.php"    class="sidebar-link <?= menuActive('reservasi', $active_menu) ?>"><span class="sidebar-link-text">Reservasi</span></a></li>
      </ul>
    </div>

    <!-- Koleksi Digital -->
    <div class="sidebar-section <?= sectionActive(['file-ebook','akses-ebook'], $active_menu) ?>">
      <button type="button" class="sidebar-section-toggle">
        <i data-lucide="monitor-smartphone"></i>
        <span class="sidebar-section-label">Koleksi Digital</span>
        <i data-lucide="chevron-right" class="sidebar-section-arrow"></i>
      </button>
      <ul class="sidebar-submenu">
        <li><a href="<?= $base_url ?>pages/koleksi-digital/file-ebook.php"  class="sidebar-link <?= menuActive('file-ebook', $active_menu) ?>"><span class="sidebar-link-text">File E-Book</span></a></li>
        <li><a href="<?= $base_url ?>pages/koleksi-digital/akses-ebook.php" class="sidebar-link <?= menuActive('akses-ebook', $active_menu) ?>"><span class="sidebar-link-text">Akses E-Book</span></a></li>
      </ul>
    </div>

    <!-- Laporan -->
    <div class="sidebar-section <?= sectionActive(['laporan-buku','laporan-anggota','laporan-peminjaman','laporan-pengembalian'], $active_menu) ?>">
      <button type="button" class="sidebar-section-toggle">
        <i data-lucide="bar-chart-3"></i>
        <span class="sidebar-section-label">Laporan</span>
        <i data-lucide="chevron-right" class="sidebar-section-arrow"></i>
      </button>
      <ul class="sidebar-submenu">
        <li><a href="<?= $base_url ?>pages/laporan/laporan-buku.php"         class="sidebar-link <?= menuActive('laporan-buku', $active_menu) ?>"><span class="sidebar-link-text">Laporan Buku</span></a></li>
        <li><a href="<?= $base_url ?>pages/laporan/laporan-anggota.php"      class="sidebar-link <?= menuActive('laporan-anggota', $active_menu) ?>"><span class="sidebar-link-text">Laporan Anggota</span></a></li>
        <li><a href="<?= $base_url ?>pages/laporan/laporan-peminjaman.php"   class="sidebar-link <?= menuActive('laporan-peminjaman', $active_menu) ?>"><span class="sidebar-link-text">Laporan Peminjaman</span></a></li>
        <li><a href="<?= $base_url ?>pages/laporan/laporan-pengembalian.php" class="sidebar-link <?= menuActive('laporan-pengembalian', $active_menu) ?>"><span class="sidebar-link-text">Laporan Pengembalian</span></a></li>
      </ul>
    </div>

    <!-- Pengguna & Sistem -->
    <div class="sidebar-section <?= sectionActive(['data-user','hak-akses','profil-perpustakaan','pengaturan-sistem'], $active_menu) ?>">
      <button type="button" class="sidebar-section-toggle">
        <i data-lucide="settings-2"></i>
        <span class="sidebar-section-label">Pengguna &amp; Sistem</span>
        <i data-lucide="chevron-right" class="sidebar-section-arrow"></i>
      </button>
      <ul class="sidebar-submenu">
        <li><a href="<?= $base_url ?>pages/pengguna-sistem/data-user.php"           class="sidebar-link <?= menuActive('data-user', $active_menu) ?>"><span class="sidebar-link-text">Data User</span></a></li>
        <li><a href="<?= $base_url ?>pages/pengguna-sistem/hak-akses.php"           class="sidebar-link <?= menuActive('hak-akses', $active_menu) ?>"><span class="sidebar-link-text">Hak Akses</span></a></li>
        <li><a href="<?= $base_url ?>pages/pengguna-sistem/profil-perpustakaan.php" class="sidebar-link <?= menuActive('profil-perpustakaan', $active_menu) ?>"><span class="sidebar-link-text">Profil Perpustakaan</span></a></li>
        <li><a href="<?= $base_url ?>pages/pengguna-sistem/pengaturan-sistem.php"   class="sidebar-link <?= menuActive('pengaturan-sistem', $active_menu) ?>"><span class="sidebar-link-text">Pengaturan Sistem</span></a></li>
      </ul>
    </div>

  </nav>
</aside>

<div class="sidebar-overlay" id="sidebarOverlay"></div>