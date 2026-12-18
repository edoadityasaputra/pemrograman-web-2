<?php
/**
 * Topbar Component
 * E-Library MIKHB
 */

$page_title = isset($page_title) ? $page_title : 'Dashboard';
$breadcrumb = isset($breadcrumb) ? $breadcrumb : array('Dashboard' => '#');
$user       = isset($user) ? $user : Session::user();

$initial = strtoupper(substr($user['nama'], 0, 1));
?>

<header class="app-topbar">

  <!-- Toggle (mobile) -->
  <button class="topbar-toggle" id="sidebarToggle" aria-label="Buka menu">
    <i data-lucide="menu"></i>
  </button>

  <!-- Breadcrumb + Title -->
  <div class="topbar-title">
    <nav class="topbar-breadcrumb">
      <?php
      $items = array_keys($breadcrumb);
      $last  = count($items) - 1;
      foreach ($breadcrumb as $label => $url):
      ?>
        <?php if ($url && $label !== $items[$last]): ?>
          <a href="<?= htmlspecialchars($url) ?>"><?= htmlspecialchars($label) ?></a>
          <i data-lucide="chevron-right" style="width:12px;height:12px;"></i>
        <?php else: ?>
          <span><?= htmlspecialchars($label) ?></span>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>
    <h1 class="topbar-page-title"><?= htmlspecialchars($page_title) ?></h1>
  </div>

  <!-- Actions -->
  <div class="topbar-actions">

    <!-- ===== Notifikasi ===== -->
    <div class="topbar-notif" id="topbarNotif">
      <button class="topbar-icon-btn" id="topbarNotifBtn" aria-label="Notifikasi" title="Notifikasi">
        <i data-lucide="bell"></i>
        <span class="topbar-badge" id="topbarNotifBadge" hidden>0</span>
      </button>

      <div class="topbar-dropdown topbar-notif-dropdown" id="topbarNotifDropdown">
        <div class="topbar-notif-header">
          <strong>Notifikasi</strong>
          <span class="text-muted" id="topbarNotifCount">0 baru</span>
        </div>
        <div class="topbar-notif-list" id="topbarNotifList">
          <div class="topbar-notif-loading">Memuat...</div>
        </div>
      </div>
    </div>

    <!-- ===== User Dropdown ===== -->
    <div class="topbar-user">
      <button class="topbar-user-btn" id="topbarUserBtn">
        <div class="topbar-avatar">
          <?php if (!empty($user['foto_url'])): ?>
            <img src="<?= htmlspecialchars($user['foto_url']) ?>" alt="Avatar">
          <?php else: ?>
            <?= $initial ?>
          <?php endif; ?>
        </div>
        <div class="topbar-user-info">
          <span class="topbar-user-name"><?= htmlspecialchars($user['nama']) ?></span>
          <span class="topbar-user-role"><?= htmlspecialchars($user['role']) ?></span>
        </div>
        <i data-lucide="chevron-down" style="width:14px;height:14px;color:var(--text-muted);"></i>
      </button>

      <div class="topbar-dropdown" id="topbarDropdown">
        <div class="topbar-dropdown-header">
          <strong><?= htmlspecialchars($user['nama']) ?></strong>
          <span><?= htmlspecialchars($user['email']) ?></span>
        </div>

        <a href="<?= $base_url ?? '../' ?>pages/pengguna-sistem/data-user.php" class="topbar-dropdown-item">
          <i data-lucide="user"></i>
          Profil Saya
        </a>

        <a href="<?= $base_url ?? '../' ?>pages/pengguna-sistem/pengaturan-sistem.php" class="topbar-dropdown-item">
          <i data-lucide="settings"></i>
          Pengaturan
        </a>

        <div class="topbar-dropdown-divider"></div>

        <button class="topbar-dropdown-item danger" id="topbarLogout">
          <i data-lucide="log-out"></i>
          Logout
        </button>
      </div>
    </div>
  </div>
</header>