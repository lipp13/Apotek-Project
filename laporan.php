<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/functions.php';

require_role(['admin']);

$page_title = 'Laporan Transaksi';
$active = 'laporan';

$from = trim((string)($_GET['from'] ?? ''));
$to = trim((string)($_GET['to'] ?? ''));

$where = [];
$types = '';
$bind = [];

if ($from !== '') {
    $where[] = "DATE(t.tanggal) >= ?";
    $types .= 's';
    $bind[] = $from;
}
if ($to !== '') {
    $where[] = "DATE(t.tanggal) <= ?";
    $types .= 's';
    $bind[] = $to;
}

$sql =
    "SELECT t.id_transaksi, t.tanggal, p.nama AS pelanggan, t.total
     FROM transaksi t
     JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan";
if ($where) $sql .= " WHERE " . implode(' AND ', $where);
$sql .= " ORDER BY t.id_transaksi DESC";

$rows = [];
if ($where) {
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$bind);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
} else {
    $res = mysqli_query($conn, $sql);
}
if ($res) while ($r = mysqli_fetch_assoc($res)) $rows[] = $r;

$sum = 0.0;
foreach ($rows as $r) $sum += (float)$r['total'];

include __DIR__ . '/includes/header.php';
?>
<div class="app-shell">
  <?php include __DIR__ . '/includes/sidebar.php'; ?>
  <main class="app-main">
    <?php include __DIR__ . '/includes/navbar.php'; ?>
    <div class="app-content">
      <div class="card card-soft p-3 mb-3">
        <div class="d-flex flex-wrap gap-2 align-items-end justify-content-between">
          <form class="row g-2 align-items-end" method="get">
            <div class="col-12 col-md-4">
              <label class="form-label mb-1">Dari tanggal</label>
              <input type="date" class="form-control" name="from" value="<?= e($from) ?>">
            </div>
            <div class="col-12 col-md-4">
              <label class="form-label mb-1">Sampai tanggal</label>
              <input type="date" class="form-control" name="to" value="<?= e($to) ?>">
            </div>
            <div class="col-12 col-md-4 d-flex gap-2">
              <button class="btn btn-primary w-100" type="submit"><i class="bi bi-funnel me-1"></i>Filter</button>
              <a class="btn btn-outline-secondary w-100" href="laporan.php">Reset</a>
            </div>
          </form>

          <div class="d-flex gap-2">
            <a class="btn btn-outline-danger"
               href="laporan_pdf.php?from=<?= urlencode($from) ?>&to=<?= urlencode($to) ?>"
               target="_blank" rel="noopener">
              <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF
            </a>
          </div>
        </div>
      </div>

      <div class="card card-soft">
        <div class="p-3 border-bottom d-flex align-items-center justify-content-between">
          <div>
            <div class="fw-semibold">Tabel Laporan</div>
            <div class="text-muted small">Total transaksi: <b><?= count($rows) ?></b></div>
          </div>
          <div class="text-end">
            <div class="text-muted small">Grand Total</div>
            <div class="h5 mb-0"><?= money_id($sum) ?></div>
          </div>
        </div>
        <div class="table-responsive">
          <table class="table table-striped table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>id_transaksi</th>
                <th>tanggal</th>
                <th>pelanggan</th>
                <th class="text-end">total</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!$rows): ?>
                <tr><td colspan="4" class="text-center text-muted py-4">Tidak ada data pada filter ini.</td></tr>
              <?php endif; ?>
              <?php foreach ($rows as $r): ?>
                <tr>
                  <td><?= (int)$r['id_transaksi'] ?></td>
                  <td><?= e((string)$r['tanggal']) ?></td>
                  <td><?= e((string)$r['pelanggan']) ?></td>
                  <td class="text-end"><?= money_id((float)$r['total']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </main>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

