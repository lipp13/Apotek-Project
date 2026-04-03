<?php
// includes/navbar.php
$page_title = $page_title ?? 'Dashboard';
?>
<header class="app-navbar">
  <div class="d-flex align-items-center gap-2">
    <div class="navbar-title">
      <div class="h5 mb-0"><?= e($page_title) ?></div>
      <div class="text-muted small">Sistem Informasi Penjualan Obat Berbasis Web</div>
    </div>
  </div>
  <div class="d-flex align-items-center gap-3">
    <span class="badge rounded-pill text-bg-light border">
      <i class="bi bi-shield-check me-1"></i><?= e(current_user()['role'] ?? '-') ?>
    </span>
  </div>
</header>

