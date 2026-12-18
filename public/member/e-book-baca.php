<?php
/**
 * Baca E-Book — Member Area
 * E-Library MIKHB
 */
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/core/Session.php';

Session::start();

$isLoggedIn = Session::has('member_id');
$member = array(
    'nama' => Session::get('member_nama', 'Tamu'),
    'nomor_anggota' => Session::get('member_nomor', '-')
);

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$isDownload = isset($_GET['download']) ? true : false;

if ($id <= 0) {
    header('Location: e-book.php');
    exit;
}

$db = getDB();

$stmt = $db->prepare("
    SELECT
        ef.id, ef.file_url, ef.format, ef.ukuran_file, ef.deskripsi,
        b.id AS book_id, b.judul, b.isbn, b.cover_url, b.tahun_terbit, b.bahasa,
        a.nama AS penulis_nama,
        p.nama AS penerbit_nama,
        ea.jenis_akses, ea.can_read_online, ea.can_download, ea.status AS access_status,
        ea.tanggal_mulai, ea.tanggal_berakhir
    FROM ebook_files ef
    JOIN books b ON b.id = ef.book_id
    LEFT JOIN authors a ON a.id = b.penulis_id
    LEFT JOIN publishers p ON p.id = b.penerbit_id
    LEFT JOIN ebook_access ea ON ea.ebook_id = ef.id
    WHERE ef.id = ? AND ef.status = 'aktif' AND b.deleted_at IS NULL
    LIMIT 1
");
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    header('Location: e-book.php');
    exit;
}
$ebook = $res->fetch_assoc();

// ============================================
// Normalisasi URL file (jaga-jaga data lama)
// ============================================
// Buang prefix /perpus_mikhb/public kalau ada
$clean_url = str_replace('/perpus_mikhb/public', '', $ebook['file_url']);
$ebook['file_url'] = '/' . ltrim($clean_url, '/');

// Path fisik untuk download
$file_path = __DIR__ . '/../../public' . $ebook['file_url'];

// ============================================
// Cek akses
// ============================================
$jenis = $ebook['jenis_akses'] ?: 'anggota';
$error_msg = '';

if (!$isLoggedIn && $jenis !== 'publik') {
    $error_msg = 'Login dulu untuk membaca e-book ini.';
}

if (empty($error_msg) && $isLoggedIn && $jenis === 'admin') {
    $error_msg = 'E-book ini hanya untuk admin.';
}

if (empty($error_msg) && !empty($ebook['tanggal_mulai']) && strtotime($ebook['tanggal_mulai']) > time()) {
    $error_msg = 'Akses e-book belum dimulai.';
}
if (empty($error_msg) && !empty($ebook['tanggal_berakhir']) && strtotime($ebook['tanggal_berakhir']) < time()) {
    $error_msg = 'Akses e-book sudah berakhir.';
}

$canRead = (int)($ebook['can_read_online'] ?? 0) === 1;
$canDownload = (int)($ebook['can_download'] ?? 0) === 1;

if (empty($error_msg) && !$canRead) {
    $error_msg = 'E-book ini tidak dapat dibaca online.';
}

// ============================================
// Handle download
// ============================================
if ($isDownload) {
    if (!empty($error_msg)) {
        header('Location: e-book.php');
        exit;
    }
    if (!$canDownload) {
        header('Location: e-book-baca.php?id=' . $id);
        exit;
    }
    if (file_exists($file_path)) {
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($file_path) . '"');
        header('Content-Length: ' . filesize($file_path));
        readfile($file_path);
        exit;
    } else {
        header('Location: e-book.php');
        exit;
    }
}

function esc($s) {
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= esc($ebook['judul']) ?> — Baca E-Book</title>
  <link rel="icon" type="image/png" href="../assets/img/mikhb.png">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="assets/css/member.css">
  <link rel="stylesheet" href="assets/css/member-app.css">

  <style>
    .reader-header {
      background: var(--surface);
      border-bottom: 1px solid var(--border);
      padding: 12px 24px;
      display: flex;
      align-items: center;
      gap: 16px;
      position: sticky;
      top: 0;
      z-index: 50;
    }
    .reader-back {
      display: flex;
      align-items: center;
      gap: 6px;
      color: var(--text-muted);
      text-decoration: none;
      font-size: 13px;
      font-weight: 500;
      padding: 8px 12px;
      border-radius: var(--radius);
      transition: all 0.15s;
    }
    .reader-back:hover {
      background: var(--surface-hover);
      color: var(--primary);
    }
    .reader-back svg { width: 16px; height: 16px; }

    .reader-title {
      flex: 1;
      min-width: 0;
    }
    .reader-title h1 {
      font-size: 14px;
      font-weight: 600;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
      color: var(--text);
    }
    .reader-title .meta {
      font-size: 11px;
      color: var(--text-muted);
    }

    .reader-actions {
      display: flex;
      gap: 8px;
    }
    .reader-btn {
      display: flex;
      align-items: center;
      gap: 6px;
      padding: 8px 14px;
      background: var(--surface-hover);
      border: none;
      border-radius: var(--radius);
      font-family: inherit;
      font-size: 12px;
      font-weight: 600;
      color: var(--text);
      cursor: pointer;
      text-decoration: none;
      transition: all 0.15s;
    }
    .reader-btn:hover {
      background: var(--primary-light);
      color: var(--primary);
    }
    .reader-btn.primary {
      background: var(--primary);
      color: #fff;
    }
    .reader-btn.primary:hover {
      background: var(--primary-dark);
      color: #fff;
    }
    .reader-btn svg { width: 14px; height: 14px; }

    .reader-body {
      background: #334155;
      min-height: calc(100vh - 120px);
      padding: 20px;
    }

    .reader-pdf {
      width: 100%;
      height: calc(100vh - 120px);
      border: none;
      border-radius: var(--radius);
      background: #fff;
    }

    .reader-unsupported {
      max-width: 600px;
      margin: 60px auto;
      background: #fff;
      padding: 40px;
      border-radius: var(--radius-lg);
      text-align: center;
      box-shadow: var(--shadow-lg);
    }
    .reader-unsupported svg {
      width: 64px;
      height: 64px;
      color: var(--warning);
      margin-bottom: 16px;
    }
    .reader-unsupported h2 {
      font-size: 18px;
      margin-bottom: 8px;
    }
    .reader-unsupported p {
      color: var(--text-muted);
      font-size: 13px;
      margin-bottom: 20px;
    }

    .reader-error {
      max-width: 500px;
      margin: 60px auto;
      background: #fff;
      padding: 32px;
      border-radius: var(--radius-lg);
      text-align: center;
      box-shadow: var(--shadow-lg);
    }
    .reader-error svg {
      width: 56px;
      height: 56px;
      color: var(--danger);
      margin-bottom: 16px;
    }
    .reader-error h2 {
      font-size: 18px;
      margin-bottom: 8px;
    }
    .reader-error p {
      color: var(--text-muted);
      font-size: 13px;
      margin-bottom: 20px;
    }

    @media (max-width: 600px) {
      .reader-header { padding: 10px 16px; gap: 10px; }
      .reader-title h1 { font-size: 13px; }
      .reader-btn span { display: none; }
      .reader-body { padding: 10px; }
    }
  </style>
</head>
<body>

<?php if (!empty($error_msg)): ?>
  <!-- Error state -->
  <main style="min-height: 100vh; display: grid; place-items: center; background: var(--bg); padding: 20px;">
    <div class="reader-error">
      <i data-lucide="lock"></i>
      <h2>Akses Ditolak</h2>
      <p><?= esc($error_msg) ?></p>
      <a href="e-book.php" class="reader-btn primary" style="display: inline-flex;">
        <i data-lucide="arrow-left"></i> <span>Kembali ke Daftar</span>
      </a>
    </div>
  </main>
<?php else: ?>
  <!-- Header -->
  <header class="reader-header">
    <a href="e-book.php" class="reader-back">
      <i data-lucide="arrow-left"></i> <span>Kembali</span>
    </a>
    <div class="reader-title">
      <h1><?= esc($ebook['judul']) ?></h1>
      <div class="meta">
        <?= esc($ebook['penulis_nama'] ?: '-') ?> · <?= strtoupper($ebook['format']) ?> · <?= round($ebook['ukuran_file']) ?> KB
      </div>
    </div>
    <div class="reader-actions">
      <?php if ($canDownload): ?>
        <a href="e-book-baca.php?id=<?= $ebook['id'] ?>&download=1" class="reader-btn">
          <i data-lucide="download"></i> <span>Unduh</span>
        </a>
      <?php endif; ?>
      <!--<a href="<?= esc($ebook['file_url']) ?>" target="_blank" class="reader-btn primary">
        <i data-lucide="external-link"></i> <span>Buka Tab Baru</span>
      </a>-->
    </div>
  </header>

  <!-- Body -->
  <div class="reader-body">
    <?php if (strtolower($ebook['format']) === 'pdf'): ?>
      <iframe src="<?= esc($ebook['file_url']) ?>#toolbar=0&navpanes=0&scrollbar=0" class="reader-pdf" title="E-Book"></iframe>
    <?php else: ?>
      <div class="reader-unsupported">
        <i data-lucide="file-text"></i>
        <h2>Format <?= strtoupper($ebook['format']) ?></h2>
        <p>Format ini tidak bisa ditampilkan langsung di browser. Silakan unduh file untuk membacanya di aplikasi khusus (EPUB Reader / MOBI Reader).</p>
        <?php if ($canDownload): ?>
          <a href="e-book-baca.php?id=<?= $ebook['id'] ?>&download=1" class="reader-btn primary" style="display: inline-flex;">
            <i data-lucide="download"></i> <span>Unduh Sekarang</span>
          </a>
        <?php else: ?>
          <p style="color: var(--danger);">Maaf, e-book ini tidak bisa diunduh.</p>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script>if (typeof lucide !== 'undefined') lucide.createIcons();</script>

</body>
</html>