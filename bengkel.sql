-- ============================================================
--  Bengkel AutoPro — Database Schema (Extended)
--  Dibuat ulang & diperluas dari versi sebelumnya
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `bengkel`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_general_ci;

USE `bengkel`;

-- ============================================================
-- TABLE: user
-- Menyimpan akun pelanggan, mekanik, dan admin
-- ============================================================
CREATE TABLE `user` (
  `id`         INT(15) NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(100) NOT NULL,
  `email`      VARCHAR(120) NOT NULL UNIQUE,
  `password`   VARCHAR(255) NOT NULL,
  `no_hp`      VARCHAR(20) DEFAULT NULL,
  `alamat`     TEXT DEFAULT NULL,
  `foto`       VARCHAR(255) DEFAULT NULL,
  `role`       ENUM('pelanggan','mekanik','admin') NOT NULL DEFAULT 'pelanggan',
  `is_active`  TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE: kategori
-- Kategori jenis service (Tune Up, Ganti Oli, dll.)
-- ============================================================
CREATE TABLE `kategori` (
  `id`           INT(11) NOT NULL AUTO_INCREMENT,
  `nama_kategori` VARCHAR(100) NOT NULL,
  `deskripsi`    TEXT DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE: service
-- Jenis-jenis service yang tersedia di bengkel
-- ============================================================
CREATE TABLE `service` (
  `id`           INT(11) NOT NULL AUTO_INCREMENT,
  `id_kategori`  INT(11) DEFAULT NULL,
  `name`         VARCHAR(255) NOT NULL,
  `deskripsi`    TEXT DEFAULT NULL,
  `price`        INT(11) NOT NULL,
  `durasi_menit` INT(11) DEFAULT 60 COMMENT 'estimasi durasi pengerjaan',
  `is_active`    TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`id_kategori`) REFERENCES `kategori`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE: barang
-- Stok suku cadang / barang yang digunakan saat service
-- ============================================================
CREATE TABLE `barang` (
  `id`         INT(11) NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(255) NOT NULL,
  `satuan`     VARCHAR(30) DEFAULT 'pcs',
  `stock`      INT(11) NOT NULL DEFAULT 0,
  `harga_beli` INT(11) DEFAULT 0,
  `harga_jual` INT(11) DEFAULT 0,
  `stok_min`   INT(11) DEFAULT 5 COMMENT 'alert jika stok di bawah nilai ini',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE: transaksi
-- Header transaksi / order servis dari pelanggan
-- ============================================================
CREATE TABLE `transaksi` (
  `id`            INT(11) NOT NULL AUTO_INCREMENT,
  `kode_trx`      VARCHAR(20) NOT NULL UNIQUE COMMENT 'e.g. TRX-20240001',
  `id_pelanggan`  INT(15) NOT NULL,
  `id_mekanik`    INT(15) DEFAULT NULL,
  `id_service`    INT(11) NOT NULL,
  `tanggal`       DATE NOT NULL,
  `jam_masuk`     TIME DEFAULT NULL,
  `jam_selesai`   TIME DEFAULT NULL,
  `total_harga`   INT(11) NOT NULL DEFAULT 0,
  `diskon`        INT(11) DEFAULT 0,
  `total_bayar`   INT(11) DEFAULT 0,
  `metode_bayar`  ENUM('tunai','transfer','qris') DEFAULT 'tunai',
  `status`        ENUM('antri','proses','selesai','batal') NOT NULL DEFAULT 'antri',
  `catatan`       TEXT DEFAULT NULL,
  `created_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`id_pelanggan`) REFERENCES `user`(`id`),
  FOREIGN KEY (`id_mekanik`)   REFERENCES `user`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`id_service`)   REFERENCES `service`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE: detail_transaksi
-- Item / barang yang digunakan per transaksi (many-to-many)
-- ============================================================
CREATE TABLE `detail_transaksi` (
  `id`            INT(11) NOT NULL AUTO_INCREMENT,
  `id_transaksi`  INT(11) NOT NULL,
  `id_barang`     INT(11) NOT NULL,
  `qty`           INT(11) NOT NULL DEFAULT 1,
  `harga_satuan`  INT(11) NOT NULL DEFAULT 0,
  `subtotal`      INT(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`id_barang`)    REFERENCES `barang`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLE: jadwal_mekanik
-- Jadwal kerja mekanik per hari
-- ============================================================
CREATE TABLE `jadwal_mekanik` (
  `id`          INT(11) NOT NULL AUTO_INCREMENT,
  `id_mekanik`  INT(15) NOT NULL,
  `hari`        ENUM('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu') NOT NULL,
  `jam_mulai`   TIME NOT NULL,
  `jam_selesai` TIME NOT NULL,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`id_mekanik`) REFERENCES `user`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- DATA AWAL
-- ============================================================

-- Users (password: "password123")
INSERT INTO `user` (`name`, `email`, `password`, `no_hp`, `alamat`, `role`) VALUES
('Admin Bengkel',  'admin@autopro.com',    '$2y$10$Zt9BCaFLGdsQs321zkeXk.3RArCVr.2eS0ya6kDSPG3J.bfM4QOQ6', '081234567890', 'Jl. Bengkel No. 1, Jakarta', 'admin'),
('Budi Santoso',   'budi@gmail.com',       '$2y$10$XrPzFg1UPAOsCYqEEZRI4ua1JCkHaP9J8s4r6N3wxWWrw2GqRpXMS', '082345678901', 'Jl. Merdeka No. 5, Jakarta', 'pelanggan'),
('Siti Rahayu',    'siti@gmail.com',       '$2y$10$XrPzFg1UPAOsCYqEEZRI4ua1JCkHaP9J8s4r6N3wxWWrw2GqRpXMS', '083456789012', 'Jl. Sudirman No. 10, Bandung', 'pelanggan'),
('Agus Mekanik',   'agus@autopro.com',     '$2y$10$XrPzFg1UPAOsCYqEEZRI4ua1JCkHaP9J8s4r6N3wxWWrw2GqRpXMS', '084567890123', 'Jl. Bengkel No. 3, Jakarta', 'mekanik'),
('Eko Wibowo',     'eko@autopro.com',      '$2y$10$XrPzFg1UPAOsCYqEEZRI4ua1JCkHaP9J8s4r6N3wxWWrw2GqRpXMS', '085678901234', 'Jl. Industri No. 7, Jakarta', 'mekanik');

-- Kategori service
INSERT INTO `kategori` (`nama_kategori`, `deskripsi`) VALUES
('Perawatan Rutin', 'Service berkala seperti ganti oli dan tune up'),
('Servis Mesin',    'Perbaikan dan perawatan komponen mesin'),
('Kelistrikan',     'Servis sistem kelistrikan kendaraan'),
('Ban & Velg',      'Ganti ban, tambal ban, balancing');

-- Service
INSERT INTO `service` (`id_kategori`, `name`, `deskripsi`, `price`, `durasi_menit`) VALUES
(1, 'Ganti Oli Mesin',     'Penggantian oli mesin beserta filter oli', 85000,  30),
(1, 'Tune Up Ringan',       'Pembersihan busi, filter udara, karburator', 150000, 60),
(1, 'Tune Up Lengkap',      'Tune up menyeluruh semua komponen', 300000, 120),
(2, 'Servis Karburator',    'Bongkar pasang dan bersihkan karburator', 120000, 90),
(2, 'Overhaul Mesin',       'Turun mesin dan perbaikan menyeluruh', 1500000, 480),
(3, 'Cek & Ganti Aki',      'Pemeriksaan dan penggantian aki kendaraan', 50000,  20),
(3, 'Servis Kelistrikan',   'Perbaikan sistem kelistrikan umum', 200000, 120),
(4, 'Tambal Ban Tubeless',  'Tambal ban tubeless dengan kualitas terjamin', 35000,  20),
(4, 'Ganti Ban',            'Penggantian satu ban beserta pemasangan', 200000, 30),
(4, 'Balancing & Spooring', 'Balancing dan spooring keempat roda', 150000, 60);

-- Barang
INSERT INTO `barang` (`name`, `satuan`, `stock`, `harga_beli`, `harga_jual`, `stok_min`) VALUES
('Oli Mesin Pertamina 1L',   'botol', 24, 35000,  50000, 5),
('Filter Oli Universal',     'pcs',   18, 15000,  25000, 5),
('Busi NGK CR8E',            'pcs',   30, 18000,  30000, 5),
('Filter Udara Honda Beat',  'pcs',    8, 25000,  40000, 5),
('Aki GS Astra 5Ah',         'pcs',    6, 180000, 250000,3),
('Ban Tubeless IRC 80/90-14','pcs',   12, 200000, 270000,3),
('Minyak Rem DOT3',          'botol',  4, 20000,  35000, 5),
('V-Belt Honda Vario',       'pcs',   10, 45000,  70000, 3),
('Kampas Rem Depan',         'pcs',   15, 35000,  55000, 5),
('Coolant Radiator 1L',      'botol',  9, 28000,  45000, 5);

-- Transaksi contoh
INSERT INTO `transaksi` (`kode_trx`,`id_pelanggan`,`id_mekanik`,`id_service`,`tanggal`,`total_harga`,`total_bayar`,`status`,`metode_bayar`) VALUES
('TRX-20260001', 2, 4, 1, '2026-06-01', 85000,  85000,  'selesai', 'tunai'),
('TRX-20260002', 3, 5, 2, '2026-06-03', 150000, 150000, 'selesai', 'transfer'),
('TRX-20260003', 2, 4, 8, '2026-06-05', 35000,  35000,  'selesai', 'tunai'),
('TRX-20260004', 3, 4, 3, '2026-06-08', 300000, 300000, 'proses',  'qris'),
('TRX-20260005', 2, 5, 9, '2026-06-10', 200000, 0,      'antri',   'tunai');

-- Detail transaksi
INSERT INTO `detail_transaksi` (`id_transaksi`,`id_barang`,`qty`,`harga_satuan`,`subtotal`) VALUES
(1, 1, 1, 50000, 50000),
(1, 2, 1, 25000, 25000),
(2, 3, 1, 30000, 30000),
(2, 4, 1, 40000, 40000),
(3, 7, 1, 35000, 35000);

COMMIT;
