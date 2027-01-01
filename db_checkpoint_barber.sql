-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 18 Des 2026 pada 10.23
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

CREATE DATABASE IF NOT EXISTS `db_checkpoint_barber` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `db_checkpoint_barber`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `transaksi_produk`, `transaksi`, `users`, `produk`, `layanan`, `kapster`, `migrations`;
SET FOREIGN_KEY_CHECKS = 1;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_checkpoint_barber`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `kapster`
--

CREATE TABLE `kapster` (
  `id` varchar(10) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `status` enum('Aktif','Libur','Nonaktif') NOT NULL DEFAULT 'Aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `kapster`
--

INSERT INTO `kapster` (`id`, `nama`, `status`) VALUES
('KPS-002', 'Fajar Nugraha', 'Libur'),
('KPS-003', 'Dimas Saputra', 'Aktif'),
('KPS-703', 'Ojon Surojon', 'Aktif');

-- --------------------------------------------------------

--
-- Struktur dari tabel `layanan`
--

CREATE TABLE `layanan` (
  `id` varchar(10) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `kategori` enum('Potong rambut','Paket grooming') NOT NULL,
  `badge` varchar(50) DEFAULT 'PILIHAN KLASIK',
  `durasi` int(11) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `harga` int(11) NOT NULL,
  `gambar` varchar(255) DEFAULT NULL,
  `status` enum('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `layanan`
--

INSERT INTO `layanan` (`id`, `nama`, `kategori`, `badge`, `durasi`, `deskripsi`, `harga`, `gambar`, `status`) VALUES
('LYN-071', 'Basic Haircut', 'Potong rambut', 'PILIHAN KLASIK', 30, 'Potongan rapi sesuai karaktermu, termasuk styling untuk sentuhan akhir.', 35000, 'https://images.unsplash.com/photo-1599351431202-1e0f0137899a?auto=format&fit=crop&w=800&q=80', 'Aktif'),
('LYN-072', 'Premium Haircut', 'Potong rambut', 'DETAIL PRESISI', 45, 'Potongan dengan gradasi skin fade yang halus dan detail presisi untuk tampilan lebih fresh.', 45000, 'https://images.unsplash.com/photo-1622286342621-4bd786c2447c?auto=format&fit=crop&w=800&q=80', 'Aktif'),
('LYN-073', 'Spesial Haircut', 'Paket grooming', 'PAKET LENGKAP', 60, 'Paket lengkap potong rambut dan rapikan janggut untuk penampilan yang menyeluruh.', 60000, 'https://images.unsplash.com/photo-1503951914875-452162b0f3f1?auto=format&fit=crop&w=800&q=80', 'Aktif');

-- --------------------------------------------------------

--
-- Struktur dari tabel `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(7, '2026_12_12_000002_create_kapster_table', 2),
(8, '2026_12_22_000001_tambah_status_nonaktif_kapster', 2),
(9, '2026_12_18_000001_create_users_table', 2),
(10, '2026_12_18_000003_create_layanan_table', 2),
(11, '2026_12_18_000004_create_produk_table', 2),
(12, '2026_12_18_000005_create_transaksi_table', 2),
(13, '2026_12_18_000006_create_transaksi_produk_table', 2),
(14, '2026_12_22_000002_layanan_nonaktif_dan_jaga_riwayat', 3),
(15, '2026_12_22_000003_hapus_spesialisasi_kapster', 4),
(16, '2026_12_22_000004_status_libur_untuk_akun', 4);

-- --------------------------------------------------------

--
-- Struktur dari tabel `produk`
--

CREATE TABLE `produk` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `harga` int(11) NOT NULL DEFAULT 0,
  `stok` int(11) NOT NULL DEFAULT 0,
  `gambar` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `produk`
--

INSERT INTO `produk` (`id`, `nama`, `harga`, `stok`, `gambar`) VALUES
(1, 'Pomade', 55000, 10, 'https://images.unsplash.com/photo-1621607512214-68297480165e?auto=format&fit=crop&w=600&q=80'),
(2, 'Hairtonic', 45000, 12, 'https://images.unsplash.com/photo-1608248597279-f99d160bfcbc?auto=format&fit=crop&w=600&q=80');

-- --------------------------------------------------------

--
-- Struktur dari tabel `transaksi`
--

CREATE TABLE `transaksi` (
  `id` int(11) NOT NULL,
  `kode_trx` varchar(20) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `tipe_kunjungan` enum('Booking','Walk-in') NOT NULL DEFAULT 'Booking',
  `nama_pelanggan` varchar(100) NOT NULL,
  `no_wa` varchar(20) DEFAULT NULL,
  `layanan_id` varchar(10) DEFAULT NULL,
  `kapster_id` varchar(10) DEFAULT NULL,
  `tanggal` date NOT NULL,
  `jam_mulai` varchar(10) NOT NULL,
  `jam_selesai` varchar(10) NOT NULL,
  `catatan` text DEFAULT NULL,
  `total_bayar` int(11) NOT NULL,
  `metode_bayar` enum('Tunai') DEFAULT 'Tunai',
  `status_layanan` enum('Menunggu','Sedang Dilayani','Selesai','Dibatalkan') DEFAULT 'Menunggu',
  `status_bayar` enum('Menunggu','Lunas') DEFAULT 'Menunggu',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `transaksi`
--

INSERT INTO `transaksi` (`id`, `kode_trx`, `user_id`, `tipe_kunjungan`, `nama_pelanggan`, `no_wa`, `layanan_id`, `kapster_id`, `tanggal`, `jam_mulai`, `jam_selesai`, `catatan`, `total_bayar`, `metode_bayar`, `status_layanan`, `status_bayar`, `created_at`) VALUES
(1, '#TRX261215101', NULL, 'Walk-in', 'Andi Pratama', '081234567890', 'LYN-071', NULL, '2026-12-15', '10.00', '10.30', NULL, 35000, 'Tunai', 'Selesai', 'Lunas', '2026-12-14 17:47:14'),
(2, '#TRX261215102', 4, 'Booking', 'Pelanggan Demo', '081200000001', 'LYN-072', 'KPS-002', '2026-12-15', '11.00', '11.45', 'Fade tipis di samping', 100000, 'Tunai', 'Selesai', 'Lunas', '2026-12-14 17:47:14'),
(3, '#TRX261216103', NULL, 'Walk-in', 'Rafi Maulana', '081299887766', 'LYN-073', NULL, '2026-12-16', '13.00', '14.00', NULL, 60000, 'Tunai', 'Selesai', 'Lunas', '2026-12-15 17:47:14'),
(4, '#TRX261217104', NULL, 'Walk-in', 'Dimas Permana', '081344556677', 'LYN-071', 'KPS-003', '2026-12-17', '09.30', '10.00', NULL, 80000, 'Tunai', 'Selesai', 'Lunas', '2026-12-16 17:47:14'),
(5, '#TRX261218105', 4, 'Booking', 'Pelanggan Demo', '081200000001', 'LYN-073', 'KPS-002', '2026-12-18', '15.00', '16.00', NULL, 60000, 'Tunai', 'Selesai', 'Lunas', '2026-12-17 17:47:14'),
(6, '#TRX261218106', NULL, 'Walk-in', 'Ilham Saputra', '081566778899', 'LYN-072', NULL, '2026-12-18', '16.00', '16.45', NULL, 45000, 'Tunai', 'Selesai', 'Lunas', '2026-12-17 17:47:14'),
(7, '#TRX261219107', NULL, 'Walk-in', 'Bayu Firmansyah', '081311223344', 'LYN-071', 'KPS-002', '2026-12-19', '10.00', '10.30', NULL, 35000, 'Tunai', 'Selesai', 'Lunas', '2026-12-18 17:47:14'),
(8, '#TRX261219108', 4, 'Booking', 'Pelanggan Demo', '081200000001', 'LYN-071', 'KPS-003', '2026-12-19', '14.00', '14.30', NULL, 90000, 'Tunai', 'Selesai', 'Lunas', '2026-12-18 17:47:14'),
(9, '#TRX261220109', NULL, 'Walk-in', 'Rendi Hidayat', '081355667788', 'LYN-072', NULL, '2026-12-20', '11.00', '11.45', NULL, 45000, 'Tunai', 'Selesai', 'Lunas', '2026-12-19 17:47:14'),
(10, '#TRX261220110', NULL, 'Walk-in', 'Fikri Ramdani', '081377889900', 'LYN-073', 'KPS-003', '2026-12-20', '13.00', '14.00', NULL, 60000, 'Tunai', 'Selesai', 'Lunas', '2026-12-19 17:47:14'),
(11, '#TRX261220111', 4, 'Booking', 'Pelanggan Demo', '081200000001', 'LYN-071', 'KPS-002', '2026-12-20', '17.00', '17.30', 'Tidak jadi datang', 35000, 'Tunai', 'Dibatalkan', 'Menunggu', '2026-12-19 17:47:14'),
(12, '#TRX261221112', NULL, 'Walk-in', 'Galih Prasetyo', '081322334455', 'LYN-071', NULL, '2026-12-21', '09.00', '09.30', NULL, 35000, 'Tunai', 'Selesai', 'Lunas', '2026-12-20 17:47:14'),
(13, '#TRX261221113', 4, 'Booking', 'Pelanggan Demo', '081200000001', 'LYN-072', 'KPS-002', '2026-12-21', '20.00', '20.45', 'Mohon rapikan sisi samping', 45000, 'Tunai', 'Dibatalkan', 'Menunggu', '2026-12-20 17:47:14'),
(14, '#TRX261222114', 4, 'Booking', 'Pelanggan Demo', '081200000001', 'LYN-071', 'KPS-003', '2026-12-22', '10.00', '10.30', NULL, 35000, 'Tunai', 'Dibatalkan', 'Menunggu', '2026-12-20 17:47:14'),
(15, '#TRX261221916', 6, 'Booking', 'ujang', '63682468', 'LYN-071', NULL, '2026-12-21', '17.30', '18.00', '', 90000, 'Tunai', 'Selesai', 'Lunas', '2026-12-21 10:13:14'),
(16, '#TRX261221449', 7, 'Booking', 'fadli', '085444444444444', 'LYN-072', NULL, '2026-12-21', '18.00', '18.45', 'telat 2 menit a', 135000, 'Tunai', 'Selesai', 'Lunas', '2026-12-21 10:52:28'),
(17, '#TRX261221627', 8, 'Booking', 'riski', '08899999999999', 'LYN-072', NULL, '2026-12-21', '19.00', '19.45', '', 45000, 'Tunai', 'Dibatalkan', 'Menunggu', '2026-12-21 10:55:17'),
(18, '#TRX261221574', NULL, 'Walk-in', 'alyah', NULL, 'LYN-071', 'KPS-002', '2026-12-21', '18.00', '18.30', NULL, 35000, 'Tunai', 'Dibatalkan', 'Menunggu', '2026-12-21 10:59:38'),
(19, '#TRX261221108', 8, 'Booking', 'riski', '08899999999999', 'LYN-071', NULL, '2026-12-21', '20.00', '20.30', 'sdgdfg', 35000, 'Tunai', 'Dibatalkan', 'Menunggu', '2026-12-21 11:16:05'),
(20, '#TRX261228890', 6, 'Booking', 'ujang', '63682468', 'LYN-071', 'KPS-002', '2026-12-28', '10.00', '10.30', '', 35000, 'Tunai', 'Selesai', 'Lunas', '2026-12-27 20:25:03'),
(21, '#TRX261229128', 9, 'Booking', 'febie rifqi', '086435664456765', 'LYN-073', 'KPS-002', '2026-12-29', '11.30', '12.30', 'y', 170000, 'Tunai', 'Selesai', 'Lunas', '2026-12-29 04:06:01'),
(22, '#TRX261229844', 10, 'Booking', 'zanell', '087656465365576', 'LYN-073', 'KPS-003', '2026-12-29', '12.30', '13.30', '', 60000, 'Tunai', 'Selesai', 'Lunas', '2026-12-29 04:07:08'),
(23, '#TRX261229375', 9, 'Booking', 'febie rifqi', '086435664456765', 'LYN-071', 'KPS-002', '2026-12-29', '15.30', '16.00', '', 35000, 'Tunai', 'Selesai', 'Lunas', '2026-12-29 08:01:29'),
(24, '#TRX261229518', NULL, 'Walk-in', 'Walk-In', NULL, 'LYN-071', 'KPS-003', '2026-12-29', '15.00', '15.30', NULL, 35000, 'Tunai', 'Dibatalkan', 'Menunggu', '2026-12-29 08:02:58'),
(25, '#TRX261230798', 9, 'Booking', 'febie rifqi', '086435664456765', 'LYN-072', 'KPS-002', '2026-12-30', '17.00', '17.45', '', 45000, 'Tunai', 'Selesai', 'Lunas', '2026-12-30 09:56:12'),
(26, '#TRX261230136', 12, 'Booking', 'zaki', '088898989898', 'LYN-072', 'KPS-002', '2027-01-02', '10.00', '10.45', 'aa', 45000, 'Tunai', 'Menunggu', 'Menunggu', '2026-12-30 10:35:38');

-- --------------------------------------------------------

--
-- Struktur dari tabel `transaksi_produk`
--

CREATE TABLE `transaksi_produk` (
  `id` int(11) NOT NULL,
  `transaksi_id` int(11) NOT NULL,
  `produk_id` int(11) DEFAULT NULL,
  `nama_produk` varchar(100) NOT NULL,
  `qty` int(11) NOT NULL DEFAULT 1,
  `harga_satuan` int(11) NOT NULL DEFAULT 0,
  `subtotal` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `transaksi_produk`
--

INSERT INTO `transaksi_produk` (`id`, `transaksi_id`, `produk_id`, `nama_produk`, `qty`, `harga_satuan`, `subtotal`) VALUES
(1, 2, 1, 'Pomade', 1, 55000, 55000),
(2, 4, 2, 'Hairtonic', 1, 45000, 45000),
(3, 8, 1, 'Pomade', 1, 55000, 55000),
(4, 15, 1, 'Pomade', 1, 55000, 55000),
(5, 16, 2, 'Hairtonic', 2, 45000, 90000),
(6, 21, 1, 'Pomade', 2, 55000, 110000);

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('customer','kasir','admin','owner') DEFAULT 'customer',
  `status` enum('Aktif','Libur','Nonaktif') NOT NULL DEFAULT 'Aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `nama`, `email`, `no_hp`, `password`, `role`, `status`, `created_at`) VALUES
(1, 'Admin Checkpoint', 'admin@checkpoint.id', '081200000010', '$2y$12$csY/9q3cvTesD2ehdc3ZSOgOuZUsE3uIrwxtW1ZgFVTnh.PMxfap.', 'admin', 'Aktif', '2026-12-20 17:47:14'),
(2, 'Owner Checkpoint', 'owner@checkpoint.id', '081200000020', '$2y$12$ZngATdNoRbmBdHgV8ExhVesVsCoam5frL4N6OdMU3NiPkEnG3a32y', 'owner', 'Aktif', '2026-12-20 17:47:14'),
(3, 'Kasir Checkpoint', 'kasir@checkpoint.id', '081200000030', '$2y$12$EBrphwjdNwM.LvUHbUkcvutQdlg1PHAXKErle0Dsbtx/RNfCzxj3u', 'kasir', 'Aktif', '2026-12-20 17:47:14'),
(4, 'Pelanggan Demo', 'customer@example.com', '081200000001', '$2y$10$y7zcuoNdr9CWZ4i4f90fkuQJCoi2.iO1jw85RIE/C8DSt/RsXavpy', 'customer', 'Aktif', '2026-12-20 17:47:14'),
(6, 'ujang', 'ujang@gmail.com', '63682468', '$2y$12$Z9qbMyU7q702akqsLKqHhe/joiwEY0BvW0pRRz5SCs/q9mTgkGusq', 'customer', 'Aktif', '2026-12-21 10:00:53'),
(7, 'fadli', 'fadli1@gmail.com', '085444444444444', '$2y$10$z2fuSifpD15w9xAbDT4PD.9a4CymcdeSnXjIx4V9yM.cFhsWkbEXO', 'customer', 'Aktif', '2026-12-21 10:51:07'),
(8, 'riski', 'riski@gmail.com', '08899999999999', '$2y$10$.UuYs8B7f.tmFM38iZsKr.tsE8YagfPU.MNnJzaqebPMbR4O4Y/Qq', 'customer', 'Aktif', '2026-12-21 10:53:25'),
(9, 'febie rifqi', 'febie@gmail.com', '086435664456765', '$2y$12$72fUKkvauBb.I.e71roKt.mq0r6muzOQt.xY653sJIiWy.b7LIrFe', 'customer', 'Aktif', '2026-12-29 03:58:15'),
(10, 'zanell', 'zanell@yahoo.com', '087656465365576', '$2y$12$Fd04eqEemHB55rYe.9JJJefDZeDqa7jqyBua/LKqA0E90rI0PBI7y', 'customer', 'Aktif', '2026-12-29 04:01:38'),
(11, 'novi nell', 'novizanell@gmail.com', '098765433354655', '$2y$12$NBFpY2Iwo.fbbFUnce3aXOQ7uRxP83asDgzKJ6LjfNd4.9mUIWSa6', 'customer', 'Aktif', '2026-12-29 04:02:53'),
(12, 'zaki', 'zaki@gmail.com', '088898989898', '$2y$12$xQDTIbNupqMspvZbDeT/FuBfazqZ0k/KALEr2w0B3VZpwF6Fs82Fq', 'customer', 'Aktif', '2026-12-30 10:35:03'),
(13, 'ujing', 'ujing@gmail.com', '09875345', '$2y$12$Xj2MYgjho4.FYMiUqNUtOOxuA/2fvlIjzgzIFtojB/6zJ7eCXL.e.', 'customer', 'Aktif', '2026-12-30 10:36:27');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `kapster`
--
ALTER TABLE `kapster`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `layanan`
--
ALTER TABLE `layanan`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `produk`
--
ALTER TABLE `produk`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `transaksi`
--
ALTER TABLE `transaksi`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_trx` (`kode_trx`),
  ADD KEY `layanan_id` (`layanan_id`),
  ADD KEY `kapster_id` (`kapster_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_slot` (`kapster_id`,`tanggal`,`jam_mulai`),
  ADD KEY `idx_tanggal_status` (`tanggal`,`status_layanan`);

--
-- Indeks untuk tabel `transaksi_produk`
--
ALTER TABLE `transaksi_produk`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_trx_produk` (`transaksi_id`,`produk_id`),
  ADD KEY `produk_id` (`produk_id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT untuk tabel `produk`
--
ALTER TABLE `produk`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `transaksi`
--
ALTER TABLE `transaksi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT untuk tabel `transaksi_produk`
--
ALTER TABLE `transaksi_produk`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `transaksi`
--
ALTER TABLE `transaksi`
  ADD CONSTRAINT `transaksi_ibfk_1` FOREIGN KEY (`layanan_id`) REFERENCES `layanan` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `transaksi_ibfk_2` FOREIGN KEY (`kapster_id`) REFERENCES `kapster` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `transaksi_ibfk_3` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `transaksi_produk`
--
ALTER TABLE `transaksi_produk`
  ADD CONSTRAINT `transaksi_produk_ibfk_1` FOREIGN KEY (`transaksi_id`) REFERENCES `transaksi` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `transaksi_produk_ibfk_2` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
