<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/functions.php';

require_role(['admin', 'kasir']);

$page_title = 'Data Pelanggan';
$active = 'pelanggan';
$user = current_user();
$is_admin = ($user['role'] ?? '') === 'admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Admin can CRUD; Kasir allowed add/edit (commonly needed) but not delete
    $role = $user['role'] ?? '';
    $action = (string)($_POST['action'] ?? '');
    if ($role !== 'admin' && $action === 'delete') {
        flash_set('danger', 'Akses ditolak. Hanya admin yang boleh menghapus data.');
        redirect('pelanggan.php');
    }

    if ($action === 'save') {
        $nama = trim((string)($_POST['nama'] ?? ''));
        $alamat = trim((string)($_POST['alamat'] ?? ''));
        $no_hp = trim((string)($_POST['no_hp'] ?? ''));

        if ($nama === '' || $alamat === '' || $no_hp === '') {
            flash_set('danger', 'Validasi gagal. Pastikan semua field terisi.');
            redirect('pelanggan.php');
        }

        $stmt = mysqli_prepare($conn, "INSERT INTO pelanggan (nama, alamat, no_hp) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'sss', $nama, $alamat, $no_hp);
        mysqli_stmt_execute($stmt);
        flash_set('success', 'Data pelanggan berhasil ditambahkan.');
        redirect('pelanggan.php');
    }

    if ($action === 'update') {
        $id_pelanggan = (int)($_POST['id_pelanggan'] ?? 0);
        $nama = trim((string)($_POST['nama'] ?? ''));
        $alamat = trim((string)($_POST['alamat'] ?? ''));
        $no_hp = trim((string)($_POST['no_hp'] ?? ''));

        if ($id_pelanggan <= 0 || $nama === '' || $alamat === '' || $no_hp === '') {
            flash_set('danger', 'Validasi gagal. Pastikan semua field terisi.');
            redirect('pelanggan.php');
        }

        $stmt = mysqli_prepare($conn, "UPDATE pelanggan SET nama=?, alamat=?, no_hp=? WHERE id_pelanggan=?");
        mysqli_stmt_bind_param($stmt, 'sssi', $nama, $alamat, $no_hp, $id_pelanggan);
        mysqli_stmt_execute($stmt);
        flash_set('success', 'Data pelanggan berhasil diperbarui.');
        redirect('pelanggan.php');
    }

    if ($action === 'delete') {
        $id_pelanggan = (int)($_POST['id_pelanggan'] ?? 0);
        if ($id_pelanggan > 0) {
            $stmt = mysqli_prepare($conn, "DELETE FROM pelanggan WHERE id_pelanggan=?");
            mysqli_stmt_bind_param($stmt, 'i', $id_pelanggan);
            mysqli_stmt_execute($stmt);
            flash_set('success', 'Data pelanggan berhasil dihapus.');
        }
        redirect('pelanggan.php');
    }
}

$rows = [];
$res = mysqli_query($conn, "SELECT id_pelanggan, nama, alamat, no_hp FROM pelanggan ORDER BY id_pelanggan DESC");
if ($res) while ($r = mysqli_fetch_assoc($res)) $rows[] = $r;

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

      <div class="d-flex align-items-center justify-content-between mb-3">
        <div class="text-muted small">Kelola master data pelanggan (CRUD).</div>
        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalPelanggan"
                onclick="openCreatePelanggan()">
          <i class="bi bi-plus-circle me-1"></i> Tambah Pelanggan
        </button>
      </div>

      <div class="card card-soft">
        <div class="table-responsive">
          <table class="table table-striped table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>id_pelanggan</th>
                <th>nama</th>
                <th>alamat</th>
                <th>no_hp</th>
                <th class="text-end" style="width:160px;">aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!$rows): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada data.</td></tr>
              <?php endif; ?>
              <?php foreach ($rows as $r): ?>
                <tr>
                  <td><?= (int)$r['id_pelanggan'] ?></td>
                  <td><?= e((string)$r['nama']) ?></td>
                  <td><?= e((string)$r['alamat']) ?></td>
                  <td><?= e((string)$r['no_hp']) ?></td>
                  <td class="text-end">
                    <div class="btn-group btn-group-sm">
                      <button class="btn btn-outline-primary"
                        data-bs-toggle="modal" data-bs-target="#modalPelanggan"
                        onclick='openEditPelanggan(<?= json_encode($r, JSON_UNESCAPED_UNICODE) ?>)'>
                        <i class="bi bi-pencil-square"></i>
                      </button>
                      <form method="post" onsubmit="return confirm('Hapus data pelanggan ini?')">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id_pelanggan" value="<?= (int)$r['id_pelanggan'] ?>">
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

<div class="modal fade" id="modalPelanggan" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" class="needs-validation" novalidate>
        <div class="modal-header">
          <h5 class="modal-title" id="modalTitle">Tambah Pelanggan</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body vstack gap-3">
          <input type="hidden" name="action" id="formAction" value="save">
          <input type="hidden" name="id_pelanggan" id="id_pelanggan" value="">

          <div>
            <label class="form-label">nama</label>
            <input type="text" class="form-control" name="nama" id="nama" required>
            <div class="invalid-feedback">Wajib diisi.</div>
          </div>
          <div>
            <label class="form-label">alamat</label>
            <textarea class="form-control" name="alamat" id="alamat" rows="3" required></textarea>
            <div class="invalid-feedback">Wajib diisi.</div>
          </div>
          <div>
            <label class="form-label">no_hp</label>
            <input type="text" class="form-control" name="no_hp" id="no_hp" required>
            <div class="invalid-feedback">Wajib diisi.</div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-success">Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
  function openCreatePelanggan(){
    document.getElementById('modalTitle').textContent = 'Tambah Pelanggan';
    document.getElementById('formAction').value = 'save';
    document.getElementById('id_pelanggan').value = '';
    document.getElementById('nama').value = '';
    document.getElementById('alamat').value = '';
    document.getElementById('no_hp').value = '';
  }
  function openEditPelanggan(row){
    document.getElementById('modalTitle').textContent = 'Edit Pelanggan';
    document.getElementById('formAction').value = 'update';
    document.getElementById('id_pelanggan').value = row.id_pelanggan;
    document.getElementById('nama').value = row.nama;
    document.getElementById('alamat').value = row.alamat;
    document.getElementById('no_hp').value = row.no_hp;
  }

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

