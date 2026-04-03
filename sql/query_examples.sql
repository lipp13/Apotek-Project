-- Example queries for reporting & checks
USE si_penjualan_obat;

-- Total transaksi per hari (ringkasan)
SELECT DATE(tanggal) AS tgl, SUM(total) AS total_penjualan
FROM transaksi
GROUP BY DATE(tanggal)
ORDER BY DATE(tanggal) DESC;

-- Detail transaksi lengkap
SELECT
  t.id_transaksi,
  t.tanggal,
  p.nama AS pelanggan,
  o.nama_obat,
  d.jumlah,
  d.subtotal,
  t.total
FROM transaksi t
JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
JOIN detail_transaksi d ON d.id_transaksi = t.id_transaksi
JOIN obat o ON o.id_obat = d.id_obat
ORDER BY t.id_transaksi DESC;

-- Laporan range tanggal
SELECT t.id_transaksi, t.tanggal, p.nama AS pelanggan, t.total
FROM transaksi t
JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
WHERE DATE(t.tanggal) BETWEEN '2026-01-01' AND '2026-12-31'
ORDER BY t.id_transaksi DESC;

