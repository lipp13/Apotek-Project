<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/functions.php';

require_role(['admin', 'kasir']);

$page_title = 'Data Obat';
$active = 'obat';
$user = current_user();
$is_admin = ($user['role'] ?? '') === 'admin';

// Actions (admin only)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$is_admin) {
        flash_set('danger', 'Akses ditolak. Hanya admin yang boleh mengubah data.');
        redirect('obat.php');
    }

    $action = (string)($_POST['action'] ?? '');
    if ($action === 'save') {
        $nama_obat = trim((string)($_POST['nama_obat'] ?? ''));
        $kategori = trim((string)($_POST['kategori'] ?? ''));
        $harga = (float)($_POST['harga'] ?? 0);
        $stok = (int)($_POST['stok'] ?? 0);

        if ($nama_obat === '' || $kategori === '' || $harga <= 0 || $stok < 0) {
            flash_set('danger', 'Validasi gagal. Pastikan semua field terisi benar.');
            redirect('obat.php');
        }

        $stmt = mysqli_prepare($conn, "INSERT INTO obat (nama_obat, kategori, harga, stok) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'ssdi', $nama_obat, $kategori, $harga, $stok);
        mysqli_stmt_execute($stmt);

        flash_set('success', 'Data obat berhasil ditambahkan.');
        redirect('obat.php');
    }

    if ($action === 'update') {
        $id_obat = (int)($_POST['id_obat'] ?? 0);
        $nama_obat = trim((string)($_POST['nama_obat'] ?? ''));
        $kategori = trim((string)($_POST['kategori'] ?? ''));
        $harga = (float)($_POST['harga'] ?? 0);
        $stok = (int)($_POST['stok'] ?? 0);

        if ($id_obat <= 0 || $nama_obat === '' || $kategori === '' || $harga <= 0 || $stok < 0) {
            flash_set('danger', 'Validasi gagal. Pastikan semua field terisi benar.');
            redirect('obat.php');
        }

        $stmt = mysqli_prepare($conn, "UPDATE obat SET nama_obat=?, kategori=?, harga=?, stok=? WHERE id_obat=?");
        mysqli_stmt_bind_param($stmt, 'ssdii', $nama_obat, $kategori, $harga, $stok, $id_obat);
        mysqli_stmt_execute($stmt);

        flash_set('success', 'Data obat berhasil diperbarui.');
        redirect('obat.php');
    }

    if ($action === 'delete') {
        $id_obat = (int)($_POST['id_obat'] ?? 0);
        if ($id_obat > 0) {
            $stmt = mysqli_prepare($conn, "DELETE FROM obat WHERE id_obat=?");
            mysqli_stmt_bind_param($stmt, 'i', $id_obat);
            mysqli_stmt_execute($stmt);
            flash_set('success', 'Data obat berhasil dihapus.');
        }
        redirect('obat.php');
    }
}

$q = trim((string)($_GET['q'] ?? ''));
$sql = "SELECT id_obat, nama_obat, kategori, harga, stok FROM obat";
$params = [];
if ($q !== '') {
    $sql .= " WHERE nama_obat LIKE ? OR kategori LIKE ?";
    $like = '%' . $q . '%';
    $params = [$like, $like];
}
$sql .= " ORDER BY id_obat DESC";

$rows = [];
if ($params) {
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ss', $params[0], $params[1]);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
} else {
    $res = mysqli_query($conn, $sql);
}
if ($res) {
    while ($r = mysqli_fetch_assoc($res)) $rows[] = $r;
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
        <div class="alert alert-<?= e($flash['type']) ?> border-0" data-autodismiss="true"><?= e($flash['message']) ?></div>
      <?php endif; ?>

      <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
        <form class="d-flex gap-2" method="get">
          <input class="form-control" type="search" name="q" value="<?= e($q) ?>" placeholder="Search nama/kategori...">
          <button class="btn btn-outline-primary" type="submit"><i class="bi bi-search"></i></button>
          <a class="btn btn-outline-secondary" href="obat.php">Reset</a>
        </form>

        <?php if ($is_admin): ?>
          <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalObat"
                  onclick="openCreateObat()">
            <i class="bi bi-plus-circle me-1"></i> Tambah Obat
          </button>
        <?php endif; ?>
      </div>

      <div class="card card-soft">
        <div class="table-responsive">
          <table class="table table-striped table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>id_obat</th>
                <th>nama_obat</th>
                <th>kategori</th>
                <th class="text-end">harga</th>
                <th class="text-end">stok</th>
                <th class="text-end" style="width:160px;">aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!$rows): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data.</td></tr>
              <?php endif; ?>
              <?php foreach ($rows as $r): ?>
                <tr>
                  <td><?= (int)$r['id_obat'] ?></td>
                  <td><?= e((string)$r['nama_obat']) ?></td>
                  <td><?= e((string)$r['kategori']) ?></td>
                  <td class="text-end"><?= money_id((float)$r['harga']) ?></td>
                  <td class="text-end"><?= (int)$r['stok'] ?></td>
                  <td class="text-end">
                    <div class="btn-group btn-group-sm">
                      <button class="btn btn-outline-primary" <?= $is_admin ? '' : 'disabled' ?>
                        data-bs-toggle="modal" data-bs-target="#modalObat"
                        onclick='openEditObat(<?= json_encode($r, JSON_UNESCAPED_UNICODE) ?>)'>
                        <i class="bi bi-pencil-square"></i>
                      </button>
                      <form method="post" onsubmit="return confirm('Hapus data obat ini?')">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id_obat" value="<?= (int)$r['id_obat'] ?>">
                        <button class="btn btn-outline-danger" type="submit" <?= $is_admin ? '' : 'disabled' ?>>
                          <i class="bi bi-trash"></i>
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </main>
</div>

<!-- Modal Form -->
<div class="modal fade" id="modalObat" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" class="needs-validation" novalidate>
        <div class="modal-header">
          <h5 class="modal-title" id="modalTitle">Tambah Obat</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body vstack gap-3">
          <input type="hidden" name="action" id="formAction" value="save">
          <input type="hidden" name="id_obat" id="id_obat" value="">

          <div>
            <label class="form-label">nama_obat</label>
            <input type="text" class="form-control" name="nama_obat" id="nama_obat" required>
            <div class="invalid-feedback">Wajib diisi.</div>
          </div>
          <div>
            <label class="form-label">kategori</label>
            <input type="text" class="form-control" name="kategori" id="kategori" required>
            <div class="invalid-feedback">Wajib diisi.</div>
          </div>
          <div class="row g-2">
            <div class="col-6">
              <label class="form-label">harga</label>
              <input type="number" class="form-control" name="harga" id="harga" min="1" step="0.01" required>
              <div class="invalid-feedback">Harga minimal 1.</div>
            </div>
            <div class="col-6">
              <label class="form-label">stok</label>
              <input type="number" class="form-control" name="stok" id="stok" min="0" step="1" required>
              <div class="invalid-feedback">Stok minimal 0.</div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary" <?= $is_admin ? '' : 'disabled' ?>>Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
  function openCreateObat(){
    document.getElementById('modalTitle').textContent = 'Tambah Obat';
    document.getElementById('formAction').value = 'save';
    document.getElementById('id_obat').value = '';
    document.getElementById('nama_obat').value = '';
    document.getElementById('kategori').value = '';
    document.getElementById('harga').value = '';
    document.getElementById('stok').value = '';
  }
  function openEditObat(row){
    document.getElementById('modalTitle').textContent = 'Edit Obat';
    document.getElementById('formAction').value = 'update';
    document.getElementById('id_obat').value = row.id_obat;
    document.getElementById('nama_obat').value = row.nama_obat;
    document.getElementById('kategori').value = row.kategori;
    document.getElementById('harga').value = row.harga;
    document.getElementById('stok').value = row.stok;
  }

  // Bootstrap validation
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

