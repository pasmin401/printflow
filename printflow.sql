-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 17 Apr 2026 pada 11.29
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `printflow`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `customers`
--

CREATE TABLE `customers` (
  `id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `email` varchar(191) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `customers`
--

INSERT INTO `customers` (`id`, `name`, `email`, `phone`, `address`, `created_at`, `updated_at`) VALUES
(1, 'Binus', 'binus@example.com', '021-5353535', 'Jakarta Barat', '2026-04-17 11:04:36', '2026-04-17 11:04:36'),
(2, 'CV Maju Jaya', 'majujaya@example.com', '021-1234567', 'Bandung', '2026-04-17 11:04:36', '2026-04-17 11:04:36'),
(3, 'PT Sinar Terang', 'sinar@example.com', '022-9876543', 'Surabaya', '2026-04-17 11:04:36', '2026-04-17 11:04:36');

-- --------------------------------------------------------

--
-- Struktur dari tabel `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `order_number` varchar(20) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `status` enum('pending','plating','printing','finishing','packing','completed','cancelled') DEFAULT 'pending',
  `description` text DEFAULT NULL,
  `quantity` int(11) DEFAULT 1,
  `unit_price` decimal(12,2) DEFAULT 0.00,
  `total_price` decimal(12,2) DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `orders`
--

INSERT INTO `orders` (`id`, `order_number`, `customer_id`, `status`, `description`, `quantity`, `unit_price`, `total_price`, `notes`, `due_date`, `created_at`, `updated_at`) VALUES
(1, 'SPK0895', 1, 'completed', 'Cetak Brosur A4 Full Color', 1000, 0.00, 0.00, NULL, '2025-02-18', '2026-04-17 11:04:36', '2026-04-17 11:04:36');

-- --------------------------------------------------------

--
-- Struktur dari tabel `order_activity`
--

CREATE TABLE `order_activity` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `order_number` varchar(20) NOT NULL,
  `status` varchar(50) NOT NULL,
  `note` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `order_activity`
--

INSERT INTO `order_activity` (`id`, `order_id`, `order_number`, `status`, `note`, `created_at`) VALUES
(1, 1, 'SPK0895', 'pending', 'Order created', '2026-04-17 11:04:36'),
(2, 1, 'SPK0895', 'plating', NULL, '2026-04-17 11:04:36'),
(3, 1, 'SPK0895', 'printing', NULL, '2026-04-17 11:04:36'),
(4, 1, 'SPK0895', 'finishing', NULL, '2026-04-17 11:04:36'),
(5, 1, 'SPK0895', 'packing', NULL, '2026-04-17 11:04:36'),
(6, 1, 'SPK0895', 'completed', NULL, '2026-04-17 11:04:36');

-- --------------------------------------------------------

--
-- Struktur dari tabel `problems`
--

CREATE TABLE `problems` (
  `id` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `nomor_spk` varchar(100) DEFAULT NULL,
  `mesin` varchar(50) DEFAULT NULL,
  `jenis_problem` varchar(100) NOT NULL,
  `severity` enum('high','medium','low') NOT NULL,
  `dilaporkan_oleh` varchar(100) DEFAULT NULL,
  `deskripsi` text NOT NULL,
  `tindakan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `spk`
--

CREATE TABLE `spk` (
  `id` int(11) NOT NULL,
  `nomor_spk` varchar(100) NOT NULL,
  `tanggal_spk` date NOT NULL,
  `mesin_komori` varchar(255) NOT NULL,
  `customer` varchar(255) NOT NULL,
  `judul` varchar(255) NOT NULL,
  `quantity` int(11) NOT NULL,
  `insheet` int(11) NOT NULL,
  `tanggal_target` date NOT NULL,
  `proof` varchar(50) DEFAULT NULL,
  `plat_ctp` varchar(50) DEFAULT NULL,
  `jumlah_warna` int(11) DEFAULT NULL,
  `bahan` varchar(100) DEFAULT NULL,
  `ukuran` varchar(100) DEFAULT NULL,
  `jenis_bahan` varchar(100) DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `tanggal_jadi` date DEFAULT NULL,
  `jumlah_cetak` int(11) DEFAULT NULL,
  `jumlah_jadi` int(11) DEFAULT NULL,
  `keterangan_cetak` text DEFAULT NULL,
  `files` text DEFAULT NULL COMMENT 'Nama file yang diupload (json atau csv)',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `spk`
--

INSERT INTO `spk` (`id`, `nomor_spk`, `tanggal_spk`, `mesin_komori`, `customer`, `judul`, `quantity`, `insheet`, `tanggal_target`, `proof`, `plat_ctp`, `jumlah_warna`, `bahan`, `ukuran`, `jenis_bahan`, `keterangan`, `tanggal_jadi`, `jumlah_cetak`, `jumlah_jadi`, `keterangan_cetak`, `files`, `created_at`, `updated_at`) VALUES
(1, '12123', '2026-04-17', '428', '1231', '12313', 313, 131313, '0131-03-21', '', '', 0, '', '', '', '', '0000-00-00', 0, 0, '', '', '2026-04-17 05:53:46', '2026-04-17 05:53:46');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(191) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `created_at`) VALUES
(1, 'Admin', 'admin@printflow.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '2026-04-17 11:04:36'),
(2, 'lekardianist', 'lekardianist@gmail.com', '$2y$10$AzYxBpgiX4Q84UK.lrsxTeKvJaQy6PIQJFmvnk2g80UB/NFpjyiLu', '2026-04-17 16:28:10');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indeks untuk tabel `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_number` (`order_number`),
  ADD KEY `customer_id` (`customer_id`);

--
-- Indeks untuk tabel `order_activity`
--
ALTER TABLE `order_activity`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indeks untuk tabel `problems`
--
ALTER TABLE `problems`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `spk`
--
ALTER TABLE `spk`
  ADD PRIMARY KEY (`id`);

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
-- AUTO_INCREMENT untuk tabel `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `order_activity`
--
ALTER TABLE `order_activity`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `problems`
--
ALTER TABLE `problems`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `spk`
--
ALTER TABLE `spk`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `order_activity`
--
ALTER TABLE `order_activity`
  ADD CONSTRAINT `order_activity_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
