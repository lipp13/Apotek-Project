<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/functions.php';

require_login();

$page_title = 'Dashboard';
$active = 'dashboard';

// KPI counts
$total_obat = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM obat"))['c'] ?? 0);
$total_pelanggan = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM pelanggan"))['c'] ?? 0);
$total_transaksi = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM transaksi"))['c'] ?? 0);

// Chart last 7 days sales
$chart_labels = [];
$chart_values = [];
$res = mysqli_query(
    $conn,
    "SELECT DATE(tanggal) AS tgl, COALESCE(SUM(total),0) AS total
     FROM transaksi
     WHERE tanggal >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
     GROUP BY DATE(tanggal)
     ORDER BY DATE(tanggal) ASC"
);
$map = [];
if ($res) {
    while ($r = mysqli_fetch_assoc($res)) {
        $map[$r['tgl']] = (float)$r['total'];
    }
}
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i day"));
    $chart_labels[] = $d;
    $chart_values[] = $map[$d] ?? 0;
}

$flash = flash_get();

include __DIR__ . '/includes/header.php';
?>
<div class="app-shell">
  <?php include __DIR__ . '/includes/sidebar.php'; ?>
  <main class="app-main">
    <?php include __DIR__ . '/includes/navbar.php'; ?>
    <div class="app-content">
      <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> border-0" data-autodismiss="true">
          <?= e($flash['message']) ?>
        </div>
      <?php endif; ?>

      <div class="row g-3 mb-3">
        <div class="col-12 col-md-4">
          <div class="card card-soft p-3">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <div class="text-muted small">Total Obat</div>
                <div class="h3 mb-0"><?= $total_obat ?></div>
              </div>
              <div class="stat-icon"><i class="bi bi-capsule"></i></div>
            </div>
          </div>
        </div>
        <div class="col-12 col-md-4">
          <div class="card card-soft p-3">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <div class="text-muted small">Total Pelanggan</div>
                <div class="h3 mb-0"><?= $total_pelanggan ?></div>
              </div>
              <div class="stat-icon" style="background:#ecfdf5;color:#10b981"><i class="bi bi-people"></i></div>
            </div>
          </div>
        </div>
        <div class="col-12 col-md-4">
          <div class="card card-soft p-3">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <div class="text-muted small">Total Transaksi</div>
                <div class="h3 mb-0"><?= $total_transaksi ?></div>
              </div>
              <div class="stat-icon" style="background:#f0f9ff;color:#0284c7"><i class="bi bi-receipt"></i></div>
            </div>
          </div>
        </div>
      </div>

      <div class="row g-3">
        <div class="col-12 col-lg-8">
          <div class="card card-soft p-3">
            <div class="d-flex align-items-center justify-content-between mb-2">
              <div>
                <div class="fw-semibold">Ringkasan Penjualan (7 Hari)</div>
                <div class="text-muted small">Total penjualan per hari</div>
              </div>
              <span class="badge text-bg-light border"><i class="bi bi-graph-up me-1"></i>Chart</span>
            </div>
            <canvas id="salesChart" height="110"></canvas>
          </div>
        </div>
        <div class="col-12 col-lg-4">
          <div class="card card-soft p-3">
            <div class="fw-semibold mb-2">Quick Actions</div>
            <div class="d-grid gap-2">
              <a class="btn btn-primary" href="obat.php"><i class="bi bi-plus-circle me-1"></i> Kelola Obat</a>
              <a class="btn btn-success" href="pelanggan.php"><i class="bi bi-person-plus me-1"></i> Kelola Pelanggan</a>
              <a class="btn btn-outline-primary" href="transaksi.php"><i class="bi bi-cart-check me-1"></i> Buat Transaksi</a>
            </div>
            <hr>
            <div class="text-muted small">
              Tips: setelah instal, jalankan <code>setup.php</code> untuk membuat akun default, lalu hapus file tersebut.
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>
</div>

<script>
  const labels = <?= json_encode($chart_labels) ?>;
  const values = <?= json_encode($chart_values) ?>;
  const ctx = document.getElementById('salesChart');
  if (ctx) {
    new Chart(ctx, {
      type: 'line',
      data: {
        labels,
        datasets: [{
          label: 'Total Penjualan',
          data: values,
          borderColor: '#0b5ed7',
          backgroundColor: 'rgba(11, 94, 215, .12)',
          fill: true,
          tension: 0.35,
          pointRadius: 3
        }]
      },
      options: {
        plugins: { legend: { display: false } },
        scales: {
          y: {
            ticks: {
              callback: (v) => new Intl.NumberFormat('id-ID').format(v)
            }
          }
        }
      }
    });
  }
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>

