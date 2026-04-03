# Sistem Informasi Penjualan Obat Berbasis Web

Tech stack:
- Frontend: HTML5, CSS3, JavaScript, Bootstrap 5
- Backend: Native PHP (procedural) + mysqli
- Database: MySQL

## Struktur File

```
.
├─ assets/
│  ├─ css/app.css
│  └─ js/app.js
├─ auth/
│  └─ logout.php
├─ includes/
│  ├─ auth.php
│  ├─ functions.php
│  ├─ footer.php
│  ├─ header.php
│  ├─ navbar.php
│  └─ sidebar.php
├─ sql/
│  ├─ schema.sql
│  └─ query_examples.sql
├─ config.php
├─ index.php
├─ dashboard.php
├─ obat.php
├─ pelanggan.php
├─ transaksi.php
├─ laporan.php
└─ setup.php
```

## Cara Menjalankan

1) Buat DB + tabel:
- Jalankan `sql/schema.sql` di MySQL.

2) Atur koneksi database:
- Edit `config.php` (host/user/pass/db).

3) Buat user default (sekali saja):
- Buka `setup.php` via browser untuk membuat:
  - `admin / admin123`
  - `kasir / kasir123`
- Setelah sukses, **hapus file `setup.php`**.

4) Login:
- Buka `index.php`.

## Role & Akses

- **admin**: akses semua menu + CRUD obat + hapus pelanggan + laporan.
- **kasir**: akses dashboard, obat (read-only), pelanggan (tambah/edit), transaksi.

## Catatan UI/UX (gaya “Figma layout”)

- Layout dashboard: **Sidebar fixed kiri (280px)** + **Top navbar** + **Content area**.
- Warna tema medis: **blue/green/white** dengan background lembut.
- Komponen utama:
  - Cards KPI (Total Obat, Pelanggan, Transaksi)
  - Chart ringkasan penjualan 7 hari (Chart.js)
  - Table Bootstrap + modal CRUD
  - Alerts (flash message) auto-dismiss

