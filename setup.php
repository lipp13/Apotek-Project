<?php
// setup.php - run once to create default users, then delete this file
declare(strict_types=1);

require __DIR__ . '/config.php';

// Create default accounts if users table exists + empty
$res = mysqli_query($conn, "SELECT COUNT(*) AS c FROM users");
if (!$res) {
    die('Pastikan database + tabel sudah dibuat. Jalankan sql/schema.sql terlebih dahulu.');
}
$row = mysqli_fetch_assoc($res);
$count = (int)($row['c'] ?? 0);

if ($count > 0) {
    echo "Users table sudah terisi. Hapus file setup.php untuk keamanan.";
    exit;
}

$adminPass = password_hash('admin123', PASSWORD_DEFAULT);
$kasirPass = password_hash('kasir123', PASSWORD_DEFAULT);

$stmt = mysqli_prepare($conn, "INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
if (!$stmt) die('Prepare gagal.');

$u1 = 'admin'; $r1 = 'admin';
mysqli_stmt_bind_param($stmt, 'sss', $u1, $adminPass, $r1);
mysqli_stmt_execute($stmt);

$u2 = 'kasir'; $r2 = 'kasir';
mysqli_stmt_bind_param($stmt, 'sss', $u2, $kasirPass, $r2);
mysqli_stmt_execute($stmt);

echo "Sukses membuat user default:\n- admin / admin123\n- kasir / kasir123\n\nHapus file setup.php setelah ini.";

