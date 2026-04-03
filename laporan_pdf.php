<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/functions.php';

require_role(['admin']);

// Composer autoload (Dompdf)
require __DIR__ . '/vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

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

$title = 'Laporan Transaksi';
$rangeLabel = 'Semua tanggal';
if ($from !== '' && $to !== '') {
    $rangeLabel = e($from) . ' s/d ' . e($to);
} elseif ($from !== '') {
    $rangeLabel = 'Mulai ' . e($from);
} elseif ($to !== '') {
    $rangeLabel = 'Sampai ' . e($to);
}

ob_start();
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title><?= e($title) ?></title>
  <style>
    * { font-family: DejaVu Sans, Arial, sans-serif; }
    body { font-size: 12px; color: #111827; }
    .header { margin-bottom: 12px; }
    .h1 { font-size: 18px; font-weight: 700; margin: 0; }
    .meta { margin-top: 4px; color: #374151; }
    .meta b { color: #111827; }
    .kpi { margin: 10px 0 14px; padding: 10px; border: 1px solid #E5E7EB; border-radius: 8px; background: #F9FAFB; }
    .kpi-row { width: 100%; }
    .kpi-label { color: #6B7280; font-size: 11px; }
    .kpi-value { font-size: 14px; font-weight: 700; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #E5E7EB; padding: 6px 8px; }
    th { background: #F3F4F6; text-align: left; }
    td.num, th.num { text-align: right; }
    .muted { color: #6B7280; }
  </style>
</head>
<body>
  <div class="header">
    <p class="h1"><?= e($title) ?></p>
    <div class="meta">
      <span>Periode: <b><?= $rangeLabel ?></b></span>
      <span class="muted"> | Dicetak: <b><?= e(date('Y-m-d H:i')) ?></b></span>
    </div>
  </div>

  <div class="kpi">
    <table class="kpi-row">
      <tr>
        <td style="border:0; padding:0;">
          <div class="kpi-label">Total transaksi</div>
          <div class="kpi-value"><?= (int)count($rows) ?></div>
        </td>
        <td style="border:0; padding:0; text-align:right;">
          <div class="kpi-label">Grand total</div>
          <div class="kpi-value"><?= e(money_id($sum)) ?></div>
        </td>
      </tr>
    </table>
  </div>

  <table>
    <thead>
      <tr>
        <th style="width: 90px;">ID</th>
        <th style="width: 140px;">Tanggal</th>
        <th>Pelanggan</th>
        <th class="num" style="width: 140px;">Total</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!$rows): ?>
        <tr>
          <td colspan="4" class="muted" style="text-align:center; padding: 18px;">Tidak ada data pada filter ini.</td>
        </tr>
      <?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= (int)$r['id_transaksi'] ?></td>
          <td><?= e((string)$r['tanggal']) ?></td>
          <td><?= e((string)$r['pelanggan']) ?></td>
          <td class="num"><?= e(money_id((float)$r['total'])) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</body>
</html>
<?php
$html = (string)ob_get_clean();

$options = new Options();
$options->set('isRemoteEnabled', true);
$options->set('isHtml5ParserEnabled', true);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$suffix = date('Ymd_His');
$fileRange = 'all';
if ($from !== '' || $to !== '') {
    $fileRange = ($from !== '' ? $from : 'start') . '-' . ($to !== '' ? $to : 'end');
}
$filename = "laporan_transaksi_{$fileRange}_{$suffix}.pdf";

// Stream to browser as a real PDF
$dompdf->stream($filename, ['Attachment' => true]);
exit;

