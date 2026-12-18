<?php
/**
 * Footer + Scripts Global
 * E-Library MIKHB
 */
?>
<footer style="padding:16px 24px;border-top:1px solid var(--border);font-size:12px;color:var(--text-muted);text-align:center;">
  &copy; <?= date('Y') ?> Perpustakaan MIKHB. Sistem Informasi Perpustakaan Digital.
</footer>

<!-- Lucide Icons -->
<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script>
  if (typeof lucide !== 'undefined') lucide.createIcons();
</script>

<!-- App Scripts -->
<script src="<?= $base_url ?? '../' ?>assets/js/sidebar.js"></script>
<script src="<?= $base_url ?? '../' ?>assets/js/topbar.js"></script>