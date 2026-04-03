<?php
declare(strict_types=1);

session_start();

require __DIR__ . '/config.php';
require __DIR__ . '/includes/functions.php';

if (!empty($_SESSION['user'])) {
    redirect('dashboard.php');
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id, username, password, role FROM users WHERE username = ? LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $username);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $user = $res ? mysqli_fetch_assoc($res) : null;

            if ($user && password_verify($password, (string)$user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id' => (int)$user['id'],
                    'username' => (string)$user['username'],
                    'role' => (string)$user['role'],
                ];
                flash_set('success', 'Login berhasil.');
                redirect('dashboard.php');
            }
        }
        $error = 'Username atau password salah.';
    }
}

$flash = flash_get();
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login - Sistem Informasi Penjualan Obat</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="assets/css/app.css" rel="stylesheet">
</head>
<body class="app-body">
  <div class="container py-5">
    <div class="row justify-content-center">
      <div class="col-12 col-md-7 col-lg-5">
        <div class="card card-soft p-4">
          <div class="d-flex align-items-center gap-3 mb-3">
            <div class="brand-mark"><i class="bi bi-capsule-pill"></i></div>
            <div>
              <div class="h5 mb-0">Sistem Informasi Penjualan Obat</div>
              <div class="text-muted small">Login untuk melanjutkan</div>
            </div>
          </div>

          <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?> border-0" data-autodismiss="true">
              <?= e($flash['message']) ?>
            </div>
          <?php endif; ?>

          <?php if ($error): ?>
            <div class="alert alert-danger border-0">
              <?= e($error) ?>
            </div>
          <?php endif; ?>

          <form method="post" class="vstack gap-3" novalidate>
            <div>
              <label class="form-label">Username</label>
              <div class="input-group">
                <span class="input-group-text"><i class="bi bi-person"></i></span>
                <input type="text" name="username" class="form-control" placeholder="contoh: admin" required>
              </div>
            </div>
            <div>
              <label class="form-label">Password</label>
              <div class="input-group">
                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                <input type="password" name="password" class="form-control" placeholder="********" required>
              </div>
            </div>
            <button class="btn btn-brand text-white w-100 py-2" type="submit">
              <i class="bi bi-box-arrow-in-right me-1"></i> Login
            </button>
            <div class="text-muted small">
              Jika baru setup: jalankan <code>sql/schema.sql</code>, lalu buka <code>setup.php</code> untuk membuat user default.
            </div>
          </form>
        </div>
        <div class="text-center text-muted small mt-3">
          © <?= date('Y') ?> - Dashboard Apotek (Admin/Kasir)
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="assets/js/app.js"></script>
</body>
</html>

