<?php
// includes/sidebar.php
$active = $active ?? '';
$u = current_user();
$role = $u['role'] ?? '';
?>
<aside class="app-sidebar">
  <div class="sidebar-brand">
    <div class="brand-mark">
      <i class="bi bi-capsule-pill"></i>
    </div>
    <div class="brand-text">
      <div class="brand-title">SIP Obat</div>
      <div class="brand-subtitle">Web Dashboard</div>
    </div>
  </div>

  <div class="sidebar-user">
    <div class="avatar">
      <i class="bi bi-person-circle"></i>
    </div>
    <div class="user-meta">
      <div class="user-name"><?= e($u['username'] ?? 'User') ?></div>
      <div class="user-role text-uppercase"><?= e($role ?: '-') ?></div>
    </div>
  </div>

  <nav class="sidebar-nav">
    <a class="nav-link <?= $active === 'dashboard' ? 'active' : '' ?>" href="dashboard.php">
      <i class="bi bi-grid-1x2"></i><span>Dashboard</span>
    </a>
    <a class="nav-link <?= $active === 'obat' ? 'active' : '' ?>" href="obat.php">
      <i class="bi bi-capsule"></i><span>Data Obat</span>
    </a>
    <a class="nav-link <?= $active === 'pelanggan' ? 'active' : '' ?>" href="pelanggan.php">
      <i class="bi bi-people"></i><span>Data Pelanggan</span>
    </a>
    <a class="nav-link <?= $active === 'transaksi' ? 'active' : '' ?>" href="transaksi.php">
      <i class="bi bi-receipt"></i><span>Transaksi</span>
    </a>
    <a class="nav-link <?= $active === 'laporan' ? 'active' : '' ?>" href="laporan.php">
      <i class="bi bi-file-earmark-text"></i><span>Laporan</span>
    </a>
    <a class="nav-link text-danger" href="auth/logout.php">
      <i class="bi bi-box-arrow-right"></i><span>Logout</span>
    </a>
  </nav>
</aside>

