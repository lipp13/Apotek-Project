-- Sistem Informasi Penjualan Obat Berbasis Web
-- Database: si_penjualan_obat

CREATE DATABASE IF NOT EXISTS si_penjualan_obat
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE si_penjualan_obat;

-- users (authentication)
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','kasir') NOT NULL DEFAULT 'kasir'
) ENGINE=InnoDB;

-- master obat
CREATE TABLE IF NOT EXISTS obat (
  id_obat INT AUTO_INCREMENT PRIMARY KEY,
  nama_obat VARCHAR(120) NOT NULL,
  kategori VARCHAR(80) NOT NULL,
  harga DECIMAL(12,2) NOT NULL,
  stok INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- master pelanggan
CREATE TABLE IF NOT EXISTS pelanggan (
  id_pelanggan INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(120) NOT NULL,
  alamat TEXT NOT NULL,
  no_hp VARCHAR(30) NOT NULL
) ENGINE=InnoDB;

-- transaksi header
CREATE TABLE IF NOT EXISTS transaksi (
  id_transaksi INT AUTO_INCREMENT PRIMARY KEY,
  id_pelanggan INT NOT NULL,
  tanggal DATETIME NOT NULL,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  CONSTRAINT fk_transaksi_pelanggan
    FOREIGN KEY (id_pelanggan) REFERENCES pelanggan(id_pelanggan)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB;

-- transaksi detail
CREATE TABLE IF NOT EXISTS detail_transaksi (
  id_detail INT AUTO_INCREMENT PRIMARY KEY,
  id_transaksi INT NOT NULL,
  id_obat INT NOT NULL,
  jumlah INT NOT NULL,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  CONSTRAINT fk_detail_transaksi
    FOREIGN KEY (id_transaksi) REFERENCES transaksi(id_transaksi)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT fk_detail_obat
    FOREIGN KEY (id_obat) REFERENCES obat(id_obat)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Indexes (optional)
CREATE INDEX idx_transaksi_tanggal ON transaksi(tanggal);
CREATE INDEX idx_obat_nama ON obat(nama_obat);

