<?php
/**
 * Dashboard
 * E-Library MIKHB
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/core/Session.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

// Wajib login
AuthMiddleware::requireLogin();

$user = Session::user();
$db   = getDB();

// ===== Ambil data summary =====
$summary = array(
    'total_buku'      => 0,
    'total_anggota'   => 0,
    'sedang_dipinjam' => 0,
    'terlambat'       => 0,
);

$res = $db->query("SELECT COUNT(*) AS t FROM books WHERE deleted_at IS NULL");
if ($res) $summary['total_buku'] = (int) $res->fetch_assoc()['t'];

$res = $db->query("SELECT COUNT(*) AS t FROM members WHERE deleted_at IS NULL");
if ($res) $summary['total_anggota'] = (int) $res->fetch_assoc()['t'];

$res = $db->query("SELECT COUNT(*) AS t FROM loans WHERE status IN ('dipinjam','terlambat')");
if ($res) $summary['sedang_dipinjam'] = (int) $res->fetch_assoc()['t'];

$res = $db->query("SELECT COUNT(*) AS t FROM loans WHERE status = 'terlambat' OR (status = 'dipinjam' AND tanggal_jatuh_tempo < CURDATE())");
if ($res) $summary['terlambat'] = (int) $res->fetch_assoc()['t'];

// ===== Aktivitas terbaru =====
$activities = array();
$res = $db->query("
    SELECT al.*, u.nama
    FROM activity_logs al
    LEFT JOIN users u ON u.id = al.user_id
    ORDER BY al.created_at DESC
    LIMIT 8
");
if ($res) {
    while ($row = $res->fetch_assoc()) $activities[] = $row;
}

// ===== Set variabel untuk layout =====
$page_title  = 'Dashboard';
$breadcrumb  = array('Dashboard' => '#');
$active_menu = 'dashboard';
$base_url    = '../';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard - E-Library MIKHB</title>
  <link rel="icon" type="image/png" href="<?= $base_url ?>assets/img/mikhb.png">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= $base_url ?>assets/css/main.css">
  <link rel="stylesheet" href="<?= $base_url ?>assets/css/sidebar.css">
  <link rel="stylesheet" href="<?= $base_url ?>assets/css/topbar.css">

  <style>
    .summary-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 16px;
      margin-bottom: 24px;
    }

    .summary-card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius-md);
      padding: 20px;
      display: flex;
      align-items: center;
      gap: 16px;
      box-shadow: var(--shadow);
      transition: all var(--transition);
    }

    .summary-card:hover {
      transform: translateY(-2px);
      box-shadow: var(--shadow-md);
    }

    .summary-icon {
      width: 48px;
      height: 48px;
      border-radius: var(--radius-md);
      display: grid;
      place-items: center;
      flex-shrink: 0;
    }

    .summary-icon svg { width: 22px; height: 22px; }

    .summary-icon.blue   { background: var(--primary-light); color: var(--primary); }
    .summary-icon.green  { background: var(--success-bg);    color: var(--success); }
    .summary-icon.orange { background: var(--warning-bg);    color: var(--warning); }
    .summary-icon.red    { background: var(--danger-bg);     color: var(--danger); }

    .summary-info { flex: 1; min-width: 0; }
    .summary-label {
      font-size: 12px;
      color: var(--text-muted);
      margin-bottom: 4px;
    }
    .summary-value {
      font-size: 24px;
      font-weight: 700;
      color: var(--text);
      line-height: 1;
    }

    .dashboard-grid {
      display: grid;
      grid-template-columns: 1.5fr 1fr;
      gap: 16px;
    }

    @media (max-width: 900px) {
      .dashboard-grid { grid-template-columns: 1fr; }
    }

    .activity-list {
      list-style: none;
    }

    .activity-item {
      display: flex;
      gap: 12px;
      padding: 12px 0;
      border-bottom: 1px solid var(--border);
    }

    .activity-item:last-child { border-bottom: none; }

    .activity-avatar {
      width: 36px;
      height: 36px;
      border-radius: 50%;
      background: var(--primary-light);
      color: var(--primary);
      display: grid;
      place-items: center;
      font-weight: 600;
      font-size: 13px;
      flex-shrink: 0;
    }

    .activity-content { flex: 1; min-width: 0; }

    .activity-text {
      font-size: 13px;
      color: var(--text);
      margin-bottom: 2px;
    }

    .activity-text strong { font-weight: 600; }

    .activity-time {
      font-size: 11px;
      color: var(--text-muted);
    }
  </style>
</head>
<body>

<div class="app-layout">

  <!-- Sidebar -->
  <?php include __DIR__ . '/components/sidebar.php'; ?>

  <!-- Main -->
  <div class="app-main">

    <!-- Topbar -->
    <?php include __DIR__ . '/components/topbar.php'; ?>

    <!-- Content -->
    <div class="app-content">

      <!-- Page Header -->
      <div class="page-header">
        <div>
          <h1>Dashboard</h1>
          <p>Selamat datang kembali, <?= htmlspecialchars($user['nama']) ?> 👋</p>
        </div>
      </div>

      <!-- Summary Cards -->
      <div class="summary-grid">

        <div class="summary-card">
          <div class="summary-icon blue">
            <i data-lucide="book-open"></i>
          </div>
          <div class="summary-info">
            <div class="summary-label">Total Buku</div>
            <div class="summary-value"><?= number_format($summary['total_buku'], 0, ',', '.') ?></div>
          </div>
        </div>

        <div class="summary-card">
          <div class="summary-icon green">
            <i data-lucide="users"></i>
          </div>
          <div class="summary-info">
            <div class="summary-label">Total Anggota</div>
            <div class="summary-value"><?= number_format($summary['total_anggota'], 0, ',', '.') ?></div>
          </div>
        </div>

        <div class="summary-card">
          <div class="summary-icon orange">
            <i data-lucide="book-marked"></i>
          </div>
          <div class="summary-info">
            <div class="summary-label">Sedang Dipinjam</div>
            <div class="summary-value"><?= number_format($summary['sedang_dipinjam'], 0, ',', '.') ?></div>
          </div>
        </div>

        <div class="summary-card">
          <div class="summary-icon red">
            <i data-lucide="alert-triangle"></i>
          </div>
          <div class="summary-info">
            <div class="summary-label">Terlambat</div>
            <div class="summary-value"><?= number_format($summary['terlambat'], 0, ',', '.') ?></div>
          </div>
        </div>

      </div>

      <!-- Dashboard Grid -->
      <div class="dashboard-grid">

        <!-- Aktivitas Terbaru -->
        <div class="card">
          <div class="card-header">
            <h3 class="card-title">Aktivitas Terbaru</h3>
          </div>
          <div class="card-body">
            <?php if (empty($activities)): ?>
              <div class="empty-state">
                <i data-lucide="inbox"></i>
                <h3>Belum ada aktivitas</h3>
                <p>Aktivitas user akan muncul di sini</p>
              </div>
            <?php else: ?>
              <ul class="activity-list">
                <?php foreach ($activities as $act): ?>
                  <li class="activity-item">
                    <div class="activity-avatar">
                      <?= strtoupper(substr($act['nama'] ?: 'S', 0, 1)) ?>
                    </div>
                    <div class="activity-content">
                      <div class="activity-text">
                        <strong><?= htmlspecialchars($act['nama'] ?: 'System') ?></strong>
                        — <?= htmlspecialchars($act['keterangan'] ?: $act['aksi']) ?>
                      </div>
                      <div class="activity-time">
                        <?= date('d M Y, H:i', strtotime($act['created_at'])) ?>
                      </div>
                    </div>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </div>
        </div>

        <!-- Info Card -->
        <div class="card">
          <div class="card-header">
            <h3 class="card-title">Info Sistem</h3>
          </div>
          <div class="card-body">
            <div style="display:flex;flex-direction:column;gap:14px;">
              <div class="flex-between">
                <span class="text-muted">Login sebagai</span>
                <strong><?= htmlspecialchars($user['nama']) ?></strong>
              </div>
              <div class="flex-between">
                <span class="text-muted">Role</span>
                <span class="badge badge-info"><?= htmlspecialchars($user['role']) ?></span>
              </div>
              <div class="flex-between">
                <span class="text-muted">Tanggal</span>
                <strong><?= date('d M Y') ?></strong>
              </div>
              <div class="flex-between">
                <span class="text-muted">Waktu</span>
                <strong><?= date('H:i') ?> WIB</strong>
              </div>
            </div>
          </div>
        </div>

      </div>

    </div>

    <!-- Footer -->
    <?php include __DIR__ . '/components/footer.php'; ?>

  </div>

</div>

</body>
</html>