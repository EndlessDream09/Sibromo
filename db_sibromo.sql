-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 02, 2026 at 11:07 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_sibromo`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `id_admin` varchar(15) NOT NULL,
  `id_role` varchar(10) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id_admin`, `id_role`, `nama_lengkap`, `email`, `password_hash`, `is_active`) VALUES
('ADM260924202050', 'ROL02', 'Aditya Muhammad Fauzan', 'super@bromo.com', '$2y$10$mPmjXPyLFbQjNMv8wpQjp.r11MEq2iMFhiwddjz3tUsSuWLkJAduG', 1),
('ADM260924202636', 'ROL02', 'Sobari T.M Yahya', 'super2@bromo.com', '$2y$10$kTK3LPRC/zVjs.iU5IaAqOFYgj1UjgUPCybLQkyCuzI70uKgfgSdm', 1),
('ADM260924202711', 'ROL02', 'Fikri Rahmansyah', 'admin@bromo.com', '$2y$10$zWcguzRNf/Ez1j3yMc3hHea0hOdJ0FOACR0tmj4vmw411AsV/yYXm', 1),
('ADM260924202755', 'ROL02', 'Muhammad Rayvaldy', 'admin2@gmail.com', '$2y$10$wg5anTa/hZJmvsVneG.8Iu1evu7Q8qmQvPQUv31yIMAiOtOoVW8nW', 1),
('ADM260924211653', 'ROL02', 'CSS Check', 'css-check@kopibromo.com', '$2y$10$ZXRYXPk8Q7aRyimpZDyPke7jOOcoN09IimBlHBC9rr0BOnr1mBAT.', 1);

-- --------------------------------------------------------

--
-- Table structure for table `alamat_pelanggan`
--

CREATE TABLE `alamat_pelanggan` (
  `id_alamat` varchar(20) NOT NULL,
  `id_pelanggan` varchar(20) NOT NULL,
  `label_alamat` varchar(50) NOT NULL,
  `alamat_lengkap` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `alamat_pelanggan`
--

INSERT INTO `alamat_pelanggan` (`id_alamat`, `id_pelanggan`, `label_alamat`, `alamat_lengkap`) VALUES
('ADR260929080107C24D', 'PLG26092421543596', 'Rumah', 'sebelah kantor pusat transjakarta');

-- --------------------------------------------------------

--
-- Table structure for table `cerita_komentar`
--

CREATE TABLE `cerita_komentar` (
  `id_komentar` varchar(30) NOT NULL,
  `id_post` varchar(30) NOT NULL,
  `id_pelanggan` varchar(20) NOT NULL,
  `isi` varchar(1000) NOT NULL,
  `waktu_komentar` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cerita_komentar`
--

INSERT INTO `cerita_komentar` (`id_komentar`, `id_post`, `id_pelanggan`, `isi`, `waktu_komentar`) VALUES
('CMT26092820384666DFA8', 'POST260928203657992C7C', 'PLG26092421543596', 'enak euy', '2026-09-28 18:38:46'),
('CMT260928215853F29E9A', 'POST260928203657992C7C', 'PLG26092419090861', 'mantap', '2026-09-28 19:58:53');

-- --------------------------------------------------------

--
-- Table structure for table `cerita_like`
--

CREATE TABLE `cerita_like` (
  `id_post` varchar(30) NOT NULL,
  `id_pelanggan` varchar(20) NOT NULL,
  `waktu_like` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cerita_like`
--

INSERT INTO `cerita_like` (`id_post`, `id_pelanggan`, `waktu_like`) VALUES
('POST260928203657992C7C', 'PLG26092419090861', '2026-09-28 19:58:45'),
('POST260928203657992C7C', 'PLG26092421543596', '2026-09-28 18:38:58');

-- --------------------------------------------------------

--
-- Table structure for table `cerita_post`
--

CREATE TABLE `cerita_post` (
  `id_post` varchar(30) NOT NULL,
  `id_pelanggan` varchar(20) DEFAULT NULL,
  `id_admin` varchar(15) DEFAULT NULL,
  `judul` varchar(120) DEFAULT NULL,
  `kategori` varchar(40) NOT NULL DEFAULT 'Cerita Pelanggan',
  `isi` text NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `status` enum('tayang','disembunyikan') NOT NULL DEFAULT 'tayang',
  `waktu_post` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cerita_post`
--

INSERT INTO `cerita_post` (`id_post`, `id_pelanggan`, `id_admin`, `judul`, `kategori`, `isi`, `foto`, `status`, `waktu_post`) VALUES
('POST260928203617363541', 'PLG26092421543596', NULL, 'ngaso di kopi bromo', 'Cerita Pelanggan', 'ngopi dulu maseh dimari', NULL, 'tayang', '2026-09-28 18:36:17'),
('POST260928203657992C7C', 'PLG26092421543596', NULL, 'kopi pagi', 'Cerita Pelanggan', 'minum kopi pagi gini euy', 'assets/image/cerita/cerita-f6416c253deefdae3b2fc62d.jpg', 'tayang', '2026-09-28 18:36:57'),
('POST260928220256A56896', NULL, 'ADM260924202050', 'PAGI bARU MENU BARU', 'Kabar Kedai', 'Halo teman bromo kita akan punya menu baru spesial\r\nLimited ya gaess', 'assets/image/cerita/cerita-735b4015a1c1ee8a417445cb.jpg', 'tayang', '2026-09-28 20:02:56');

-- --------------------------------------------------------

--
-- Table structure for table `crm_interaksi`
--

CREATE TABLE `crm_interaksi` (
  `id_interaksi` varchar(25) NOT NULL,
  `id_pelanggan` varchar(20) NOT NULL,
  `id_admin` varchar(15) NOT NULL,
  `jenis_interaksi` enum('keluhan','pertanyaan','penawaran') NOT NULL,
  `catatan` text NOT NULL,
  `waktu_interaksi` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `crm_interaksi`
--

INSERT INTO `crm_interaksi` (`id_interaksi`, `id_pelanggan`, `id_admin`, `jenis_interaksi`, `catatan`, `waktu_interaksi`) VALUES
('CRM26092820214166', 'PLG26092421543596', 'ADM260924202050', 'penawaran', 'mau roti gratis?', '2026-09-28 18:21:41');

-- --------------------------------------------------------

--
-- Table structure for table `detail_pesanan`
--

CREATE TABLE `detail_pesanan` (
  `id_detail` varchar(30) NOT NULL,
  `id_pesanan` varchar(30) NOT NULL,
  `id_produk` varchar(20) NOT NULL,
  `nama_produk_snapshot` varchar(100) NOT NULL,
  `qty` int(11) NOT NULL,
  `harga_snapshot` decimal(10,2) NOT NULL,
  `catatan_item` text DEFAULT NULL,
  `catatan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `detail_pesanan`
--

INSERT INTO `detail_pesanan` (`id_detail`, `id_pesanan`, `id_produk`, `nama_produk_snapshot`, `qty`, `harga_snapshot`, `catatan_item`, `catatan`) VALUES
('DTL2609281426057AB13C', 'ORD26092814260544CC08', 'PRD26092809323413', 'Kopi Tubruk', 4, 24000.00, NULL, NULL),
('DTL260928142605964FE7', 'ORD26092814260544CC08', 'PRD007', 'French Fries (kentang)', 3, 10000.00, NULL, NULL),
('DTL26092814260596EFA4', 'ORD26092814260544CC08', 'PRD006', 'Kopi Tubruk (biji kopi asli)', 2, 8000.00, NULL, NULL),
('DTL260928142605B0BBC2', 'ORD26092814260544CC08', 'PRD002', 'Cappucinno', 4, 12000.00, NULL, NULL),
('DTL260928142605E60BAF', 'ORD26092814260544CC08', 'PRD001', 'Americano', 5, 10000.00, NULL, NULL),
('DTL2609281827200006C6', 'ORD2609281827209709B3', 'PRD001', 'Americano', 5, 10000.00, NULL, NULL),
('DTL260928182720480554', 'ORD2609281827209709B3', 'PRD002', 'Cappucinno', 3, 12000.00, NULL, NULL),
('DTL260928182720CEA95D', 'ORD2609281827209709B3', 'PRD003', 'Matcha Latte', 5, 12000.00, NULL, NULL),
('DTL2609281857401EEE37', 'ORD2609281857409BD88D', 'PRD001', 'Americano', 4, 10000.00, NULL, NULL),
('DTL2609281859439362F4', 'ORD26092818594372C178', 'PRD002', 'Cappucinno', 5, 12000.00, NULL, NULL),
('DTL260928190628436FF8', 'ORD260928190628A47544', 'PRD001', 'Americano', 2, 10000.00, NULL, NULL),
('DTL2609290750230A924F', 'ORD260929075023D21E33', 'PRD007', 'French Fries (kentang)', 7, 10000.00, NULL, NULL),
('DTL260929075023E81C45', 'ORD260929075023D21E33', 'PRD001', 'Americano', 5, 10000.00, NULL, NULL),
('DTL26093013551126715C', 'ORD260930135511EC5F34', 'PRD001', 'Americano', 2, 10000.00, '', NULL),
('DTL26093013551138A12A', 'ORD260930135511EC5F34', 'PRD002', 'Cappucinno', 1, 12000.00, 'pahit', NULL),
('DTL260930135511FB7345', 'ORD260930135511EC5F34', 'PRD006', 'Kopi Tubruk (biji kopi asli)', 1, 8000.00, '', NULL),
('DTL260930135653E2A0AA', 'ORD26093013565301F64F', 'PRD002', 'Cappucinno', 1, 12000.00, 'Tester', NULL),
('DTL260930135653EC6676', 'ORD26093013565301F64F', 'PRD007', 'French Fries (kentang)', 1, 10000.00, '', NULL),
('DTL2609301417282A722F', 'ORD260930141728D09556', 'PRD002', 'Cappucinno', 2, 12000.00, '', NULL),
('DTL260930141728E97CD9', 'ORD260930141728D09556', 'PRD002', 'Cappucinno', 2, 12000.00, 'Less Sugar', NULL),
('DTL260930141728FC54E1', 'ORD260930141728D09556', 'PRD002', 'Cappucinno', 1, 12000.00, 'tester', NULL),
('DTL26100221443906870B', 'ORD2610022144391A01A8', 'PRD004', 'Chocolate', 1, 12000.00, '', NULL),
('DTL261002214439299F1B', 'ORD2610022144391A01A8', 'PRD001', 'Americano', 1, 10000.00, '', NULL),
('DTL2610022144395D8CF6', 'ORD2610022144391A01A8', 'PRD006', 'Kopi Tubruk (biji kopi asli)', 1, 8000.00, '', NULL),
('DTL261002214439950F62', 'ORD2610022144391A01A8', 'PRD002', 'Cappucinno', 1, 12000.00, '', NULL),
('DTL2610022158161C3464', 'ORD2610022158169F69C4', 'PRD001', 'Americano', 1, 10000.00, '', NULL),
('DTL2610022158168FF30C', 'ORD2610022158169F69C4', 'PRD006', 'Kopi Tubruk (biji kopi asli)', 1, 8000.00, '', NULL),
('DTL261002215816D99E0A', 'ORD2610022158169F69C4', 'PRD002', 'Cappucinno', 1, 12000.00, '', NULL),
('DTL2610030317357B5076', 'ORD261003031735816325', 'PRD008', 'Nasi Telur Dadar', 1, 10000.00, '', NULL),
('DTL261003031735939224', 'ORD261003031735816325', 'PRD001', 'Americano', 1, 10000.00, '', NULL),
('DTL261003031735E653D8', 'ORD261003031735816325', 'PRD002', 'Cappucinno', 1, 12000.00, '', NULL),
('DTL2610030321302279FC', 'ORD26100303213065AA13', 'PRD006', 'Kopi Tubruk (biji kopi asli)', 1, 8000.00, '', NULL),
('DTL261003032130ADD616', 'ORD26100303213065AA13', 'PRD002', 'Cappucinno', 3, 12000.00, '', NULL),
('DTL261003032130D83821', 'ORD26100303213065AA13', 'PRD001', 'Americano', 1, 10000.00, '', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `gambar_produk`
--

CREATE TABLE `gambar_produk` (
  `id_gambar` varchar(20) NOT NULL,
  `id_produk` varchar(20) NOT NULL,
  `url_gambar` varchar(255) NOT NULL,
  `is_utama` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `gambar_produk`
--

INSERT INTO `gambar_produk` (`id_gambar`, `id_produk`, `url_gambar`, `is_utama`) VALUES
('IMG26092812522792', 'PRD001', 'assets/image/prd001-ce517a9ad5.jpg', 1),
('IMG26092906425116', 'PRD002', 'assets/image/prd002-45323a87d5.jpg', 1),
('IMG26092906453452', 'PRD004', 'assets/image/prd004-5c07dcac78.jpg', 1),
('IMG26092906454866', 'PRD007', 'assets/image/prd007-6f9f6a67ba.jpg', 1),
('IMG26092906455871', 'PRD010', 'assets/image/prd010-03d0ef32f1.jpg', 1),
('IMG26092906461064', 'PRD26092809323413', 'assets/image/prd26092809323413-4cb21030d8.jpg', 1),
('IMG26092906464312', 'PRD006', 'assets/image/prd006-c07a9e81ca.jpg', 1),
('IMG26092906490354', 'PRD003', 'assets/image/prd003-3a45e78a7b.jpg', 1),
('IMG26092906491435', 'PRD009', 'assets/image/prd009-0554f62133.jpg', 1),
('IMG26092906492593', 'PRD008', 'assets/image/prd008-d36888fd16.jpg', 1),
('IMG26092906493677', 'PRD005', 'assets/image/prd005-cf08f1b358.jpg', 1);

-- --------------------------------------------------------

--
-- Table structure for table `kasir`
--

CREATE TABLE `kasir` (
  `id_kasir` int(10) UNSIGNED NOT NULL,
  `id_role` varchar(10) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `no_telepon` varchar(20) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kasir`
--

INSERT INTO `kasir` (`id_kasir`, `id_role`, `nama_lengkap`, `email`, `password_hash`, `no_telepon`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'ROL03', 'Muhammad Rayvaldy', 'valdy@bromo.com', '$2y$10$is3CQu6bTG/fcFi5AiJypOaYJhAsyUsN6YmxI4j.DKf8TsGW5ew76', '0896325352', 1, '2026-10-02 19:07:47', '2026-10-02 19:07:47');

-- --------------------------------------------------------

--
-- Table structure for table `kategori_produk`
--

CREATE TABLE `kategori_produk` (
  `id_kategori` varchar(15) NOT NULL,
  `nama_kategori` varchar(50) NOT NULL,
  `gambar_kategori` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kategori_produk`
--

INSERT INTO `kategori_produk` (`id_kategori`, `nama_kategori`, `gambar_kategori`) VALUES
('CAT260929065114', 'Coffee', NULL),
('CAT260929065225', 'Snack', NULL),
('KAT01', 'Minuman', 'kategori-signature.jpg'),
('KAT02', 'Makanan', 'kategori-manual-brew.jpg'),
('KAT03', 'Non-Coffee & Tea', 'kategori-non-coffee.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `keranjang`
--

CREATE TABLE `keranjang` (
  `id` int(11) NOT NULL,
  `id_pelanggan` varchar(20) NOT NULL,
  `id_produk` varchar(20) NOT NULL,
  `qty` int(11) NOT NULL DEFAULT 1,
  `price_snapshot` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `metode_pembayaran`
--

CREATE TABLE `metode_pembayaran` (
  `id_pembayaran` varchar(15) NOT NULL,
  `nama_metode` varchar(100) NOT NULL,
  `kategori` enum('tunai','transfer_manual','gateway_otomatis') NOT NULL,
  `biaya_admin` decimal(10,2) DEFAULT 0.00,
  `instruksi` text DEFAULT NULL,
  `status_aktif` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `metode_pembayaran`
--

INSERT INTO `metode_pembayaran` (`id_pembayaran`, `nama_metode`, `kategori`, `biaya_admin`, `instruksi`, `status_aktif`) VALUES
('PAY01', 'Tunai', 'tunai', 0.00, 'Silakan lakukan pembayaran langsung di kasir kedai.', 1),
('PAY02', 'Transfer', 'transfer_manual', 0.00, 'Silakan transfer ke rekening Seabank QRIS  a.n Aditya Muhammad Fauzan', 1),
('PAY03', 'QRIS', 'gateway_otomatis', 0.00, 'Silakan scan QR Code menggunakan aplikasi e-wallet atau m-banking Anda.', 1);

-- --------------------------------------------------------

--
-- Table structure for table `metode_pengiriman`
--

CREATE TABLE `metode_pengiriman` (
  `id_pengiriman` varchar(15) NOT NULL,
  `nama_metode` varchar(100) NOT NULL,
  `jenis_layanan` enum('diantar','ambil_sendiri') NOT NULL,
  `tarif_per_km` decimal(10,2) DEFAULT 0.00,
  `status_aktif` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `metode_pengiriman`
--

INSERT INTO `metode_pengiriman` (`id_pengiriman`, `nama_metode`, `jenis_layanan`, `tarif_per_km`, `status_aktif`) VALUES
('SHP01', 'Ambil di Kedai', 'ambil_sendiri', 0.00, 1),
('SHP02', 'Reguler( 30 menit - 1,5 jam', 'diantar', 2000.00, 1),
('SHP03', 'Instant ( 15 - 30 menit )', 'diantar', 3500.00, 1);

-- --------------------------------------------------------

--
-- Table structure for table `mutasi_stok`
--

CREATE TABLE `mutasi_stok` (
  `id_mutasi` varchar(25) NOT NULL,
  `id_produk` varchar(20) NOT NULL,
  `tipe_mutasi` enum('masuk','keluar','penyesuaian') NOT NULL,
  `qty` int(11) NOT NULL,
  `id_referensi` varchar(30) DEFAULT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `waktu_mutasi` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `mutasi_stok`
--

INSERT INTO `mutasi_stok` (`id_mutasi`, `id_produk`, `tipe_mutasi`, `qty`, `id_referensi`, `keterangan`, `waktu_mutasi`) VALUES
('MUT2609281426052A3D49', 'PRD001', 'keluar', 5, 'ORD26092814260544CC08', 'Stok keluar untuk pesanan ORD26092814260544CC08', '2026-09-28 12:26:05'),
('MUT26092814260565456F', 'PRD006', 'keluar', 2, 'ORD26092814260544CC08', 'Stok keluar untuk pesanan ORD26092814260544CC08', '2026-09-28 12:26:05'),
('MUT2609281426057C3626', 'PRD002', 'keluar', 4, 'ORD26092814260544CC08', 'Stok keluar untuk pesanan ORD26092814260544CC08', '2026-09-28 12:26:05'),
('MUT2609281426057E66FC', 'PRD007', 'keluar', 3, 'ORD26092814260544CC08', 'Stok keluar untuk pesanan ORD26092814260544CC08', '2026-09-28 12:26:05'),
('MUT260928142605F8F577', 'PRD26092809323413', 'keluar', 4, 'ORD26092814260544CC08', 'Stok keluar untuk pesanan ORD26092814260544CC08', '2026-09-28 12:26:05'),
('MUT260928182720366ED8', 'PRD001', 'keluar', 5, 'ORD2609281827209709B3', 'Stok keluar untuk pesanan ORD2609281827209709B3', '2026-09-28 16:27:20'),
('MUT26092818272095CABA', 'PRD002', 'keluar', 3, 'ORD2609281827209709B3', 'Stok keluar untuk pesanan ORD2609281827209709B3', '2026-09-28 16:27:20'),
('MUT260928182720DCF75B', 'PRD003', 'keluar', 5, 'ORD2609281827209709B3', 'Stok keluar untuk pesanan ORD2609281827209709B3', '2026-09-28 16:27:20'),
('MUT260928185740577151', 'PRD001', 'keluar', 4, 'ORD2609281857409BD88D', 'Stok keluar untuk pesanan ORD2609281857409BD88D', '2026-09-28 16:57:40'),
('MUT2609281859430D5539', 'PRD002', 'keluar', 5, 'ORD26092818594372C178', 'Stok keluar untuk pesanan ORD26092818594372C178', '2026-09-28 16:59:43'),
('MUT260928190628EEC143', 'PRD001', 'keluar', 2, 'ORD260928190628A47544', 'Stok keluar untuk pesanan ORD260928190628A47544', '2026-09-28 17:06:28'),
('MUT2609290750232927FC', 'PRD007', 'keluar', 7, 'ORD260929075023D21E33', 'Stok keluar untuk pesanan ORD260929075023D21E33', '2026-09-29 05:50:23'),
('MUT2609290750234DBA34', 'PRD001', 'keluar', 5, 'ORD260929075023D21E33', 'Stok keluar untuk pesanan ORD260929075023D21E33', '2026-09-29 05:50:23'),
('MUT260930135511688F0C', 'PRD001', 'keluar', 2, 'ORD260930135511EC5F34', 'Stok keluar untuk pesanan ORD260930135511EC5F34', '2026-09-30 11:55:11'),
('MUT26093013551178FF62', 'PRD002', 'keluar', 1, 'ORD260930135511EC5F34', 'Stok keluar untuk pesanan ORD260930135511EC5F34', '2026-09-30 11:55:11'),
('MUT260930135511EE9E0A', 'PRD006', 'keluar', 1, 'ORD260930135511EC5F34', 'Stok keluar untuk pesanan ORD260930135511EC5F34', '2026-09-30 11:55:11'),
('MUT260930135653F70BF1', 'PRD002', 'keluar', 1, 'ORD26093013565301F64F', 'Stok keluar untuk pesanan ORD26093013565301F64F', '2026-09-30 11:56:53'),
('MUT260930135653F80A1F', 'PRD007', 'keluar', 1, 'ORD26093013565301F64F', 'Stok keluar untuk pesanan ORD26093013565301F64F', '2026-09-30 11:56:53'),
('MUT26093014172801FB36', 'PRD002', 'keluar', 1, 'ORD260930141728D09556', 'Stok keluar untuk pesanan ORD260930141728D09556', '2026-09-30 12:17:28'),
('MUT2609301417286E0603', 'PRD002', 'keluar', 2, 'ORD260930141728D09556', 'Stok keluar untuk pesanan ORD260930141728D09556', '2026-09-30 12:17:28'),
('MUT260930141728C7300F', 'PRD002', 'keluar', 2, 'ORD260930141728D09556', 'Stok keluar untuk pesanan ORD260930141728D09556', '2026-09-30 12:17:28'),
('MUT26100221443908E079', 'PRD002', 'keluar', 1, 'ORD2610022144391A01A8', 'Stok keluar untuk transaksi POS ORD2610022144391A01A8', '2026-10-02 19:44:39'),
('MUT261002214439190AC3', 'PRD004', 'keluar', 1, 'ORD2610022144391A01A8', 'Stok keluar untuk transaksi POS ORD2610022144391A01A8', '2026-10-02 19:44:39'),
('MUT2610022144396950EA', 'PRD006', 'keluar', 1, 'ORD2610022144391A01A8', 'Stok keluar untuk transaksi POS ORD2610022144391A01A8', '2026-10-02 19:44:39'),
('MUT261002214439D82915', 'PRD001', 'keluar', 1, 'ORD2610022144391A01A8', 'Stok keluar untuk transaksi POS ORD2610022144391A01A8', '2026-10-02 19:44:39'),
('MUT26100221581607CEAC', 'PRD006', 'keluar', 1, 'ORD2610022158169F69C4', 'Stok keluar untuk transaksi POS ORD2610022158169F69C4', '2026-10-02 19:58:16'),
('MUT261002215816864F30', 'PRD002', 'keluar', 1, 'ORD2610022158169F69C4', 'Stok keluar untuk transaksi POS ORD2610022158169F69C4', '2026-10-02 19:58:16'),
('MUT261002215816AAF7F0', 'PRD001', 'keluar', 1, 'ORD2610022158169F69C4', 'Stok keluar untuk transaksi POS ORD2610022158169F69C4', '2026-10-02 19:58:16'),
('MUT2610030317351D3859', 'PRD002', 'keluar', 1, 'ORD261003031735816325', 'Stok keluar untuk transaksi POS ORD261003031735816325', '2026-10-02 20:17:35'),
('MUT2610030317353B0B47', 'PRD008', 'keluar', 1, 'ORD261003031735816325', 'Stok keluar untuk transaksi POS ORD261003031735816325', '2026-10-02 20:17:35'),
('MUT2610030317356EDD35', 'PRD001', 'keluar', 1, 'ORD261003031735816325', 'Stok keluar untuk transaksi POS ORD261003031735816325', '2026-10-02 20:17:35'),
('MUT2610030321300F8466', 'PRD001', 'keluar', 1, 'ORD26100303213065AA13', 'Stok keluar untuk transaksi POS ORD26100303213065AA13', '2026-10-02 20:21:30'),
('MUT2610030321306899D7', 'PRD006', 'keluar', 1, 'ORD26100303213065AA13', 'Stok keluar untuk transaksi POS ORD26100303213065AA13', '2026-10-02 20:21:30'),
('MUT261003032130880C52', 'PRD002', 'keluar', 3, 'ORD26100303213065AA13', 'Stok keluar untuk transaksi POS ORD26100303213065AA13', '2026-10-02 20:21:30');

-- --------------------------------------------------------

--
-- Table structure for table `pelanggan`
--

CREATE TABLE `pelanggan` (
  `id_pelanggan` varchar(20) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `no_whatsapp` varchar(20) NOT NULL,
  `foto_profil` varchar(255) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `bromo_point` int(11) DEFAULT 0,
  `tipe_pelanggan` enum('lead','reguler','vip') DEFAULT 'reguler',
  `tanggal_daftar` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pelanggan`
--

INSERT INTO `pelanggan` (`id_pelanggan`, `nama_lengkap`, `email`, `no_whatsapp`, `foto_profil`, `password_hash`, `bromo_point`, `tipe_pelanggan`, `tanggal_daftar`) VALUES
('PLG26092419090861', 'Fauzan', 'rafasidik14@gmail.com', '08123453453', NULL, '$2y$10$r2YKPg2YIdmqd/YOoA6b4.ZCF9/o1yNv/pTMxBSpw3XU26FX5ZU56', 0, 'reguler', '2026-09-24 17:09:08'),
('PLG26092421543596', 'Aditya Muhammad Fauzan', 'adityafauzan903@gmail.com', '08123564645', 'assets/image/profil/pelanggan-197d01f7c2f7d2c3b7d54dcd.png', '$2y$10$WAb/wDea10omIHIcgBS18OAYkBJKkry3FDtmIRK39JJXt6AE2856W', 0, 'reguler', '2026-09-24 19:54:35');

-- --------------------------------------------------------

--
-- Table structure for table `pengaturan_web`
--

CREATE TABLE `pengaturan_web` (
  `id_pengaturan` varchar(10) NOT NULL,
  `nama_website` varchar(150) NOT NULL,
  `logo_url` varchar(255) DEFAULT NULL,
  `favicon_url` varchar(255) DEFAULT NULL,
  `informasi_kontak` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`informasi_kontak`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pengaturan_web`
--

INSERT INTO `pengaturan_web` (`id_pengaturan`, `nama_website`, `logo_url`, `favicon_url`, `informasi_kontak`) VALUES
('SET01', 'Kopi Bromo', NULL, 'assets/image/favicon-e65df5426d.png', '{\"telepon\":\"\",\"email\":\"\",\"alamat\":\"\"}');

-- --------------------------------------------------------

--
-- Table structure for table `pesanan`
--

CREATE TABLE `pesanan` (
  `id_pesanan` varchar(30) NOT NULL,
  `id_pelanggan` varchar(20) NOT NULL,
  `id_pengiriman` varchar(15) NOT NULL,
  `id_pembayaran` varchar(15) NOT NULL,
  `id_voucher` varchar(30) DEFAULT NULL,
  `snapshot_alamat` text NOT NULL,
  `jarak_pengiriman_km` decimal(6,2) DEFAULT 0.00,
  `total_produk` decimal(12,2) NOT NULL,
  `biaya_ongkir` decimal(10,2) NOT NULL,
  `biaya_admin` decimal(10,2) DEFAULT 0.00,
  `diskon_voucher` decimal(12,2) NOT NULL DEFAULT 0.00,
  `grand_total` decimal(12,2) NOT NULL,
  `struk_pembayaran` varchar(255) DEFAULT NULL,
  `status_pesanan` enum('pending','menunggu_verifikasi','dibayar','diproses','dikirim','selesai','dibatalkan') DEFAULT 'pending',
  `bukti_transfer` varchar(255) DEFAULT NULL,
  `id_transaksi_gateway` varchar(100) DEFAULT NULL,
  `waktu_pesanan` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pesanan`
--

INSERT INTO `pesanan` (`id_pesanan`, `id_pelanggan`, `id_pengiriman`, `id_pembayaran`, `id_voucher`, `snapshot_alamat`, `jarak_pengiriman_km`, `total_produk`, `biaya_ongkir`, `biaya_admin`, `diskon_voucher`, `grand_total`, `struk_pembayaran`, `status_pesanan`, `bukti_transfer`, `id_transaksi_gateway`, `waktu_pesanan`) VALUES
('ORD26092814260544CC08', 'PLG26092421543596', 'SHP01', 'PAY01', NULL, 'Ambil sendiri di kedai Kopi Bromo, Jatirangga, Bekasi.', 0.00, 240000.00, 0.00, 0.00, 0.00, 240000.00, NULL, 'selesai', NULL, NULL, '2026-09-28 12:26:05'),
('ORD2609281827209709B3', 'PLG26092421543596', 'SHP03', 'PAY03', NULL, 'jl permata', 4.00, 146000.00, 14000.00, 0.00, 0.00, 160000.00, NULL, 'selesai', NULL, NULL, '2026-09-28 16:27:20'),
('ORD2609281857409BD88D', 'PLG26092421543596', 'SHP02', 'PAY02', NULL, 'rwewfr', 20.00, 40000.00, 40000.00, 0.00, 0.00, 80000.00, NULL, 'selesai', NULL, NULL, '2026-09-28 16:57:40'),
('ORD26092818594372C178', 'PLG26092421543596', 'SHP01', 'PAY03', 'VCH26092813484367', 'Ambil sendiri di kedai Kopi Bromo, Jatirangga, Bekasi.', 0.00, 60000.00, 0.00, 0.00, 30000.00, 30000.00, NULL, 'selesai', NULL, NULL, '2026-09-28 16:59:43'),
('ORD260928190628A47544', 'PLG26092421543596', 'SHP01', 'PAY02', NULL, 'Ambil sendiri di kedai Kopi Bromo, Jatirangga, Bekasi.', 0.00, 20000.00, 0.00, 0.00, 0.00, 20000.00, NULL, 'selesai', NULL, NULL, '2026-09-28 17:06:28'),
('ORD260929075023D21E33', 'PLG26092419090861', 'SHP02', 'PAY02', NULL, 'permata', 20.00, 120000.00, 40000.00, 0.00, 0.00, 160000.00, NULL, 'selesai', NULL, NULL, '2026-09-29 05:50:23'),
('ORD260930135511EC5F34', 'PLG26092421543596', 'SHP01', 'PAY02', NULL, 'Ambil sendiri di kedai Kopi Bromo, Jatirangga, Bekasi.', 0.00, 40000.00, 0.00, 0.00, 0.00, 40000.00, NULL, 'selesai', NULL, NULL, '2026-09-30 11:55:11'),
('ORD26093013565301F64F', 'PLG26092421543596', 'SHP01', 'PAY03', NULL, 'Ambil sendiri di kedai Kopi Bromo, Jatirangga, Bekasi.', 0.00, 22000.00, 0.00, 0.00, 0.00, 22000.00, NULL, 'selesai', NULL, NULL, '2026-09-30 11:56:53'),
('ORD260930141728D09556', 'PLG26092421543596', 'SHP01', 'PAY02', NULL, 'Ambil sendiri di kedai Kopi Bromo, Jatirangga, Bekasi.', 0.00, 60000.00, 0.00, 0.00, 0.00, 60000.00, NULL, 'dikirim', NULL, NULL, '2026-09-30 12:17:28'),
('ORD2610022144391A01A8', 'PLG26092421543596', 'SHP01', 'PAY01', NULL, 'Transaksi POS Kasir | Muhammad Rayvaldy #1', 0.00, 42000.00, 0.00, 0.00, 0.00, 42000.00, NULL, 'selesai', NULL, NULL, '2026-10-02 19:44:39'),
('ORD2610022158169F69C4', 'PLG26092421543596', 'SHP01', 'PAY03', NULL, 'Transaksi POS Kasir | Muhammad Rayvaldy #1', 0.00, 30000.00, 0.00, 0.00, 0.00, 30000.00, NULL, 'selesai', NULL, NULL, '2026-10-02 19:58:16'),
('ORD261003031735816325', 'PLG26092421543596', 'SHP01', 'PAY01', NULL, 'Transaksi POS Kasir | Muhammad Rayvaldy #1', 0.00, 32000.00, 0.00, 0.00, 0.00, 32000.00, NULL, 'selesai', NULL, NULL, '2026-10-02 20:17:35'),
('ORD26100303213065AA13', 'PLG26092419090861', 'SHP01', 'PAY02', NULL, 'Transaksi POS Kasir | Muhammad Rayvaldy #1', 0.00, 54000.00, 0.00, 0.00, 0.00, 54000.00, NULL, 'selesai', NULL, NULL, '2026-10-02 20:21:30');

-- --------------------------------------------------------

--
-- Table structure for table `produk`
--

CREATE TABLE `produk` (
  `id_produk` varchar(20) NOT NULL,
  `id_kategori` varchar(15) NOT NULL,
  `nama_produk` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `harga_aktif` decimal(10,2) NOT NULL,
  `stok_terkini` int(11) DEFAULT 0,
  `batas_stok` int(11) DEFAULT 5,
  `is_deleted` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `produk`
--

INSERT INTO `produk` (`id_produk`, `id_kategori`, `nama_produk`, `deskripsi`, `harga_aktif`, `stok_terkini`, `batas_stok`, `is_deleted`) VALUES
('PRD001', 'CAT260929065114', 'Americano', 'Kopi Americano khas Kopi Bromo', 10000.00, 23, 5, 0),
('PRD002', 'CAT260929065114', 'Cappucinno', 'Kopi Cappucinno hangat / dingin', 12000.00, 25, 5, 0),
('PRD003', 'KAT03', 'Matcha Latte', 'Minuman perpaduan matcha dan susu', 12000.00, 45, 5, 0),
('PRD004', 'KAT03', 'Chocolate', 'Minuman cokelat lezat', 12000.00, 49, 5, 0),
('PRD005', 'KAT03', 'Strawbery Latte', 'Perpaduan rasa stroberi manis dan susu lembut', 12000.00, 50, 5, 0),
('PRD006', 'CAT260929065114', 'Kopi Tubruk (biji kopi asli)', 'Kopi tubruk tradisional dengan biji kopi asli', 8000.00, 44, 5, 0),
('PRD007', 'CAT260929065225', 'French Fries (kentang)', 'Kentang goreng renyah', 10000.00, 39, 5, 0),
('PRD008', 'KAT02', 'Nasi Telur Dadar', 'Nasi hangat disajikan dengan telur dadar', 10000.00, 49, 5, 0),
('PRD009', 'KAT02', 'Nasi Ayam Katsu', 'Nasi putih dengan potongan ayam katsu krispi', 10000.00, 50, 5, 0),
('PRD010', 'KAT02', 'Indomie', 'Indomie olahan spesial cafe', 12000.00, 50, 5, 0),
('PRD26092809323413', 'KAT01', 'Kopi Tubruk', '', 24000.00, 1106, 5, 1);

-- --------------------------------------------------------

--
-- Table structure for table `retur_pesanan`
--

CREATE TABLE `retur_pesanan` (
  `id_retur` varchar(30) NOT NULL,
  `id_pesanan` varchar(30) NOT NULL,
  `id_produk` varchar(20) NOT NULL,
  `qty` int(11) NOT NULL DEFAULT 1,
  `jenis_retur` enum('pengembalian_dana','penukaran_barang') NOT NULL,
  `alasan` text NOT NULL,
  `status_retur` enum('menunggu','diproses','selesai','ditolak') DEFAULT 'menunggu',
  `waktu_pengajuan` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `riwayat_lacak_pesanan`
--

CREATE TABLE `riwayat_lacak_pesanan` (
  `id_lacak` varchar(30) NOT NULL,
  `id_pesanan` varchar(30) NOT NULL,
  `status_update` varchar(255) NOT NULL,
  `waktu_update` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `riwayat_lacak_pesanan`
--

INSERT INTO `riwayat_lacak_pesanan` (`id_lacak`, `id_pesanan`, `status_update`, `waktu_update`) VALUES
('TRK260928142605E7CABE', 'ORD26092814260544CC08', 'Pesanan dibuat, menunggu konfirmasi pembayaran.', '2026-09-28 12:26:05'),
('TRK260928182720C467F2', 'ORD2609281827209709B3', 'Pesanan dibuat, menunggu konfirmasi pembayaran.', '2026-09-28 16:27:20'),
('TRK260928185740906B64', 'ORD2609281857409BD88D', 'Pesanan dibuat, menunggu konfirmasi pembayaran.', '2026-09-28 16:57:40'),
('TRK260928185943864FAF', 'ORD26092818594372C178', 'Pesanan dibuat, menunggu konfirmasi pembayaran.', '2026-09-28 16:59:43'),
('TRK2609281906287BEB2C', 'ORD260928190628A47544', 'Pesanan dibuat, menunggu konfirmasi pembayaran.', '2026-09-28 17:06:28'),
('TRK26092822000425', 'ORD260928190628A47544', 'Status diperbarui menjadi Selesai', '2026-09-28 20:00:04'),
('TRK26092822000945', 'ORD26092818594372C178', 'Status diperbarui menjadi Selesai', '2026-09-28 20:00:09'),
('TRK26092822001172', 'ORD2609281857409BD88D', 'Status diperbarui menjadi Selesai', '2026-09-28 20:00:11'),
('TRK26092822001479', 'ORD2609281827209709B3', 'Status diperbarui menjadi Selesai', '2026-09-28 20:00:14'),
('TRK26092822001770', 'ORD26092814260544CC08', 'Status diperbarui menjadi Selesai', '2026-09-28 20:00:17'),
('TRK2609290750238A4860', 'ORD260929075023D21E33', 'Pesanan dibuat, menunggu konfirmasi pembayaran.', '2026-09-29 05:50:23'),
('TRK2609301355118620C1', 'ORD260930135511EC5F34', 'Pesanan dibuat, menunggu konfirmasi pembayaran.', '2026-09-30 11:55:11'),
('TRK260930135653051AD7', 'ORD26093013565301F64F', 'Pesanan dibuat, menunggu konfirmasi pembayaran.', '2026-09-30 11:56:53'),
('TRK260930141728D9CA84', 'ORD260930141728D09556', 'Pesanan dibuat, menunggu konfirmasi pembayaran.', '2026-09-30 12:17:28'),
('TRK26093014473276', 'ORD260930141728D09556', 'Status diperbarui menjadi Menunggu verifikasi', '2026-09-30 12:47:32'),
('TRK26093014480148', 'ORD260930141728D09556', 'Status diperbarui menjadi Dikirim', '2026-09-30 12:48:01'),
('TRK26093014510440', 'ORD26093013565301F64F', 'Status diperbarui menjadi Selesai', '2026-09-30 12:51:04'),
('TRK26093014510653', 'ORD260930135511EC5F34', 'Status diperbarui menjadi Selesai', '2026-09-30 12:51:06'),
('TRK26093014510961', 'ORD260929075023D21E33', 'Status diperbarui menjadi Selesai', '2026-09-30 12:51:09'),
('TRK26100221443908EB34', 'ORD2610022144391A01A8', 'Transaksi kasir selesai dan pembayaran dicatat melalui Tunai.', '2026-10-02 19:44:39'),
('TRK261002215816C86D1A', 'ORD2610022158169F69C4', 'Transaksi kasir selesai dan pembayaran dicatat melalui QRIS.', '2026-10-02 19:58:16'),
('TRK261003031735A54529', 'ORD261003031735816325', 'Transaksi kasir selesai dan pembayaran dicatat melalui Tunai.', '2026-10-02 20:17:35'),
('TRK26100303213071E375', 'ORD26100303213065AA13', 'Transaksi kasir selesai dan pembayaran dicatat melalui Transfer.', '2026-10-02 20:21:30');

-- --------------------------------------------------------

--
-- Table structure for table `role_admin`
--

CREATE TABLE `role_admin` (
  `id_role` varchar(10) NOT NULL,
  `nama_role` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `role_admin`
--

INSERT INTO `role_admin` (`id_role`, `nama_role`) VALUES
('ROL01', 'Superadmin'),
('ROL02', 'Admin'),
('ROL03', 'Kasir');

-- --------------------------------------------------------

--
-- Table structure for table `ulasan_produk`
--

CREATE TABLE `ulasan_produk` (
  `id_ulasan` varchar(30) NOT NULL,
  `id_pelanggan` varchar(20) NOT NULL,
  `id_pesanan` varchar(30) NOT NULL,
  `id_produk` varchar(20) NOT NULL,
  `rating` tinyint(3) UNSIGNED NOT NULL,
  `komentar` varchar(1000) NOT NULL,
  `waktu_ulasan` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ulasan_produk`
--

INSERT INTO `ulasan_produk` (`id_ulasan`, `id_pelanggan`, `id_pesanan`, `id_produk`, `rating`, `komentar`, `waktu_ulasan`) VALUES
('RVW2609290901393EA2CB', 'PLG26092421543596', 'ORD260928190628A47544', 'PRD001', 5, 'cukup menyenangkan kopi yang saya pesan ini', '2026-09-29 07:01:42');

-- --------------------------------------------------------

--
-- Table structure for table `voucher`
--

CREATE TABLE `voucher` (
  `id_voucher` varchar(30) NOT NULL,
  `kode_voucher` varchar(30) NOT NULL,
  `nama_voucher` varchar(100) NOT NULL,
  `jenis_diskon` enum('persentase','nominal') NOT NULL,
  `nilai_diskon` decimal(12,2) NOT NULL,
  `minimal_belanja` decimal(12,2) NOT NULL DEFAULT 0.00,
  `maksimal_diskon` decimal(12,2) DEFAULT NULL,
  `kuota` int(11) DEFAULT NULL,
  `terpakai` int(11) NOT NULL DEFAULT 0,
  `tanggal_mulai` datetime NOT NULL,
  `tanggal_selesai` datetime NOT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `voucher`
--

INSERT INTO `voucher` (`id_voucher`, `kode_voucher`, `nama_voucher`, `jenis_diskon`, `nilai_diskon`, `minimal_belanja`, `maksimal_diskon`, `kuota`, `terpakai`, `tanggal_mulai`, `tanggal_selesai`, `status_aktif`) VALUES
('VCH26092813484367', 'NGOPIHEMAT50%', 'Promo 50%', 'persentase', 50.00, 25000.00, NULL, 100, 1, '2026-09-28 18:48:00', '2026-11-06 18:48:00', 1);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id_admin`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_admin_role` (`id_role`);

--
-- Indexes for table `alamat_pelanggan`
--
ALTER TABLE `alamat_pelanggan`
  ADD PRIMARY KEY (`id_alamat`),
  ADD KEY `idx_alamat_pelanggan` (`id_pelanggan`);

--
-- Indexes for table `cerita_komentar`
--
ALTER TABLE `cerita_komentar`
  ADD PRIMARY KEY (`id_komentar`),
  ADD KEY `idx_cerita_komentar_post` (`id_post`,`waktu_komentar`),
  ADD KEY `idx_cerita_komentar_pelanggan` (`id_pelanggan`);

--
-- Indexes for table `cerita_like`
--
ALTER TABLE `cerita_like`
  ADD PRIMARY KEY (`id_post`,`id_pelanggan`),
  ADD KEY `idx_cerita_like_pelanggan` (`id_pelanggan`);

--
-- Indexes for table `cerita_post`
--
ALTER TABLE `cerita_post`
  ADD PRIMARY KEY (`id_post`),
  ADD KEY `idx_cerita_status_waktu` (`status`,`waktu_post`),
  ADD KEY `idx_cerita_pelanggan` (`id_pelanggan`),
  ADD KEY `idx_cerita_admin` (`id_admin`);

--
-- Indexes for table `crm_interaksi`
--
ALTER TABLE `crm_interaksi`
  ADD PRIMARY KEY (`id_interaksi`),
  ADD KEY `idx_crm_pelanggan` (`id_pelanggan`),
  ADD KEY `idx_crm_admin` (`id_admin`),
  ADD KEY `idx_crm_waktu` (`waktu_interaksi`);

--
-- Indexes for table `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `idx_detail_pesanan` (`id_pesanan`),
  ADD KEY `idx_detail_produk` (`id_produk`),
  ADD KEY `idx_pesanan_produk` (`id_pesanan`,`id_produk`);

--
-- Indexes for table `gambar_produk`
--
ALTER TABLE `gambar_produk`
  ADD PRIMARY KEY (`id_gambar`),
  ADD KEY `idx_gambar_produk` (`id_produk`);

--
-- Indexes for table `kategori_produk`
--
ALTER TABLE `kategori_produk`
  ADD PRIMARY KEY (`id_kategori`);

--
-- Indexes for table `keranjang`
--
ALTER TABLE `keranjang`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_keranjang` (`id_pelanggan`,`id_produk`),
  ADD KEY `idx_keranjang_pelanggan` (`id_pelanggan`),
  ADD KEY `idx_keranjang_produk` (`id_produk`);

--
-- Indexes for table `metode_pembayaran`
--
ALTER TABLE `metode_pembayaran`
  ADD PRIMARY KEY (`id_pembayaran`);

--
-- Indexes for table `metode_pengiriman`
--
ALTER TABLE `metode_pengiriman`
  ADD PRIMARY KEY (`id_pengiriman`);

--
-- Indexes for table `mutasi_stok`
--
ALTER TABLE `mutasi_stok`
  ADD PRIMARY KEY (`id_mutasi`),
  ADD KEY `idx_mutasi_produk` (`id_produk`),
  ADD KEY `idx_mutasi_ref` (`id_referensi`);

--
-- Indexes for table `pelanggan`
--
ALTER TABLE `pelanggan`
  ADD PRIMARY KEY (`id_pelanggan`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `no_whatsapp` (`no_whatsapp`);

--
-- Indexes for table `pengaturan_web`
--
ALTER TABLE `pengaturan_web`
  ADD PRIMARY KEY (`id_pengaturan`);

--
-- Indexes for table `pesanan`
--
ALTER TABLE `pesanan`
  ADD PRIMARY KEY (`id_pesanan`),
  ADD KEY `idx_pesanan_pelanggan` (`id_pelanggan`),
  ADD KEY `idx_pesanan_pengiriman` (`id_pengiriman`),
  ADD KEY `idx_pesanan_pembayaran` (`id_pembayaran`),
  ADD KEY `idx_pesanan_status` (`status_pesanan`),
  ADD KEY `idx_pesanan_waktu` (`waktu_pesanan`);

--
-- Indexes for table `produk`
--
ALTER TABLE `produk`
  ADD PRIMARY KEY (`id_produk`),
  ADD KEY `idx_produk_kategori` (`id_kategori`),
  ADD KEY `idx_produk_nama` (`nama_produk`);

--
-- Indexes for table `retur_pesanan`
--
ALTER TABLE `retur_pesanan`
  ADD PRIMARY KEY (`id_retur`),
  ADD KEY `idx_retur_pesanan` (`id_pesanan`),
  ADD KEY `idx_retur_produk` (`id_produk`);

--
-- Indexes for table `riwayat_lacak_pesanan`
--
ALTER TABLE `riwayat_lacak_pesanan`
  ADD PRIMARY KEY (`id_lacak`),
  ADD KEY `idx_lacak_pesanan` (`id_pesanan`);

--
-- Indexes for table `role_admin`
--
ALTER TABLE `role_admin`
  ADD PRIMARY KEY (`id_role`);

--
-- Indexes for table `voucher`
--
ALTER TABLE `voucher`
  ADD PRIMARY KEY (`id_voucher`),
  ADD UNIQUE KEY `uq_voucher_kode` (`kode_voucher`),
  ADD KEY `idx_voucher_status_period` (`status_aktif`,`tanggal_mulai`,`tanggal_selesai`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
