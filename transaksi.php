<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/functions.php';

require_role(['admin', 'kasir']);

$page_title = 'Transaksi Penjualan';
$active = 'transaksi';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_pelanggan = (int)($_POST['id_pelanggan'] ?? 0);
    $id_obat = (int)($_POST['id_obat'] ?? 0);
    $jumlah = (int)($_POST['jumlah'] ?? 0);

    if ($id_pelanggan <= 0 || $id_obat <= 0 || $jumlah <= 0) {
        flash_set('danger', 'Validasi gagal. Pastikan pelanggan, obat, dan jumlah terisi.');
        redirect('transaksi.php');
    }

    mysqli_begin_transaction($conn);
    try {
        // Lock selected obat row
        $stmt = mysqli_prepare($conn, "SELECT harga, stok FROM obat WHERE id_obat=? FOR UPDATE");
        mysqli_stmt_bind_param($stmt, 'i', $id_obat);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $obat = $res ? mysqli_fetch_assoc($res) : null;
        if (!$obat) {
            throw new Exception('Obat tidak ditemukan.');
        }

        $harga = (float)$obat['harga'];
        $stok = (int)$obat['stok'];
        if ($jumlah > $stok) {
            throw new Exception('Stok tidak cukup.');
        }

        $subtotal = $harga * $jumlah;
        $total = $subtotal;

        // Insert transaksi
        $stmtT = mysqli_prepare($conn, "INSERT INTO transaksi (id_pelanggan, tanggal, total) VALUES (?, NOW(), ?)");
        mysqli_stmt_bind_param($stmtT, 'id', $id_pelanggan, $total);
        mysqli_stmt_execute($stmtT);
        $id_transaksi = (int)mysqli_insert_id($conn);

        // Insert detail
        $stmtD = mysqli_prepare(
            $conn,
            "INSERT INTO detail_transaksi (id_transaksi, id_obat, jumlah, subtotal) VALUES (?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmtD, 'iiid', $id_transaksi, $id_obat, $jumlah, $subtotal);
        mysqli_stmt_execute($stmtD);

        // Reduce stock
        $stmtU = mysqli_prepare($conn, "UPDATE obat SET stok = stok - ? WHERE id_obat=?");
        mysqli_stmt_bind_param($stmtU, 'ii', $jumlah, $id_obat);
        mysqli_stmt_execute($stmtU);

        mysqli_commit($conn);
        flash_set('success', 'Transaksi berhasil disimpan.');
        redirect('transaksi.php');
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        flash_set('danger', 'Gagal menyimpan transaksi: ' . $e->getMessage());
        redirect('transaksi.php');
    }
}

// Dropdowns
$pelanggan = [];
$resP = mysqli_query($conn, "SELECT id_pelanggan, nama FROM pelanggan ORDER BY nama ASC");
if ($resP) while ($r = mysqli_fetch_assoc($resP)) $pelanggan[] = $r;

$obat = [];
$resO = mysqli_query($conn, "SELECT id_obat, nama_obat, harga, stok FROM obat WHERE stok > 0 ORDER BY nama_obat ASC");
if ($resO) while ($r = mysqli_fetch_assoc($resO)) $obat[] = $r;

// History
$history = [];
$resH = mysqli_query(
    $conn,
    "SELECT t.id_transaksi, t.tanggal, p.nama AS pelanggan, t.total
     FROM transaksi t
     JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
     ORDER BY t.id_transaksi DESC
     LIMIT 50"
);
if ($resH) while ($r = mysqli_fetch_assoc($resH)) $history[] = $r;

$flash = flash_get();

include __DIR__ . '/includes/header.php';
?>
<div class="app-shell">
  <?php include __DIR__ . '/includes/sidebar.php'; ?>
  <main class="app-main">
    <?php include __DIR__ . '/includes/navbar.php'; ?>
    <div class="app-content">
      <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> border-0" data-autodismiss="true"><?= e($flash['message']) ?></div>
      <?php endif; ?>

      <div class="row g-3">
        <div class="col-12 col-lg-5">
          <div class="card card-soft p-3">
            <div class="fw-semibold mb-2">Form Transaksi</div>
            <form method="post" class="needs-validation" novalidate>
              <div class="mb-3">
                <label class="form-label">Pilih pelanggan</label>
                <select class="form-select" name="id_pelanggan" required>
                  <option value="">-- pilih --</option>
                  <?php foreach ($pelanggan as $p): ?>
                    <option value="<?= (int)$p['id_pelanggan'] ?>"><?= e((string)$p['nama']) ?></option>
                  <?php endforeach; ?>
                </select>
                <div class="invalid-feedback">Wajib dipilih.</div>
              </div>

              <div class="mb-3">
                <label class="form-label">Pilih obat</label>
                <select class="form-select" name="id_obat" id="id_obat" onchange="SIPObat.calcTransaksi()" required>
                  <option value="">-- pilih --</option>
                  <?php foreach ($obat as $o): ?>
                    <option value="<?= (int)$o['id_obat'] ?>"
                            data-harga="<?= (float)$o['harga'] ?>">
                      <?= e((string)$o['nama_obat']) ?> (stok: <?= (int)$o['stok'] ?>)
                    </option>
                  <?php endforeach; ?>
                </select>
                <div class="invalid-feedback">Wajib dipilih.</div>
              </div>

              <div class="row g-2">
                <div class="col-6">
                  <label class="form-label">Jumlah beli</label>
                  <input type="number" class="form-control" name="jumlah" id="jumlah" min="1" step="1"
                         oninput="SIPObat.calcTransaksi()" required>
                  <div class="invalid-feedback">Minimal 1.</div>
                </div>
                <div class="col-6">
                  <label class="form-label">Harga (auto)</label>
                  <input type="number" class="form-control" id="harga" readonly>
                </div>
              </div>

              <div class="mt-3 p-3 rounded-3 border bg-light">
                <div class="d-flex align-items-center justify-content-between">
                  <div class="text-muted small">Total</div>
                  <div class="h5 mb-0" id="subtotal_label">Rp 0</div>
                </div>
                <input type="hidden" id="subtotal" value="0">
              </div>

              <div class="d-grid mt-3">
                <button class="btn btn-primary" type="submit">
                  <i class="bi bi-save me-1"></i> Simpan Transaksi
                </button>
              </div>
            </form>
          </div>
        </div>

        <div class="col-12 col-lg-7">
          <div class="card card-soft">
            <div class="p-3 border-bottom">
              <div class="fw-semibold">Riwayat Transaksi</div>
              <div class="text-muted small">Menampilkan 50 transaksi terakhir</div>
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
                  <?php if (!$history): ?>
                    <tr><td colspan="4" class="text-center text-muted py-4">Belum ada transaksi.</td></tr>
                  <?php endif; ?>
                  <?php foreach ($history as $h): ?>
                    <tr>
                      <td><?= (int)$h['id_transaksi'] ?></td>
                      <td><?= e((string)$h['tanggal']) ?></td>
                      <td><?= e((string)$h['pelanggan']) ?></td>
                      <td class="text-end"><?= money_id((float)$h['total']) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>
</div>

<script>
  (() => {
    const forms = document.querySelectorAll('.needs-validation');
    Array.from(forms).forEach(form => {
      form.addEventListener('submit', event => {
        if (!form.checkValidity()) {
          event.preventDefault();
          event.stopPropagation();
        }
        form.classList.add('was-validated');
      }, false);
    });
  })();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>

