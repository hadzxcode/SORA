-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 16 Des 2026 pada 12.18
-- Versi server: 10.11.16-MariaDB
-- Versi PHP: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Basis data: `db_sora`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `apbd_data`
--

CREATE TABLE `apbd_data` (
  `id_apbd` int(10) UNSIGNED NOT NULL,
  `tahun` smallint(5) UNSIGNED NOT NULL,
  `kategori` enum('pendapatan','belanja') NOT NULL,
  `urutan` tinyint(3) UNSIGNED NOT NULL,
  `label` varchar(80) NOT NULL,
  `target` decimal(14,2) NOT NULL DEFAULT 0.00,
  `realisasi` decimal(14,2) NOT NULL DEFAULT 0.00,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `apbd_data`
--

INSERT INTO `apbd_data` (`id_apbd`, `tahun`, `kategori`, `urutan`, `label`, `target`, `realisasi`, `updated_at`) VALUES
(1, 2024, 'pendapatan', 1, 'Jan', 2100.00, 900.00, '2026-12-16 08:30:36'),
(2, 2024, 'pendapatan', 2, 'Feb', 1900.00, 400.00, '2026-12-16 08:30:36'),
(3, 2024, 'pendapatan', 3, 'Mar', 2600.00, 700.00, '2026-12-16 08:30:36'),
(4, 2024, 'pendapatan', 4, 'Apr', 2200.00, 650.00, '2026-12-16 08:30:36'),
(5, 2024, 'pendapatan', 5, 'Mei', 2700.00, 1400.00, '2026-12-16 08:30:36'),
(6, 2024, 'pendapatan', 6, 'Jun', 2000.00, 700.00, '2026-12-16 08:30:36'),
(7, 2024, 'pendapatan', 7, 'Jul', 2800.00, 900.00, '2026-12-16 08:30:36'),
(8, 2025, 'pendapatan', 1, 'Jan', 2300.00, 1000.00, '2026-12-16 08:30:36'),
(9, 2025, 'pendapatan', 2, 'Feb', 2000.00, 430.00, '2026-12-16 08:30:36'),
(10, 2025, 'pendapatan', 3, 'Mar', 2800.00, 720.00, '2026-12-16 08:30:36'),
(11, 2025, 'pendapatan', 4, 'Apr', 2400.00, 700.00, '2026-12-16 08:30:36'),
(12, 2025, 'pendapatan', 5, 'Mei', 2850.00, 1500.00, '2026-12-16 08:30:37'),
(13, 2025, 'pendapatan', 6, 'Jun', 2100.00, 760.00, '2026-12-16 08:30:37'),
(14, 2025, 'pendapatan', 7, 'Jul', 3000.00, 950.00, '2026-12-16 08:30:37'),
(15, 2026, 'pendapatan', 1, 'Jan', 2494.00, 1125.00, '2026-12-16 08:30:37'),
(16, 2026, 'pendapatan', 2, 'Feb', 2156.00, 469.00, '2026-12-16 08:49:44'),
(17, 2026, 'pendapatan', 3, 'Mar', 3037.00, 769.00, '2026-12-16 08:49:44'),
(18, 2026, 'pendapatan', 4, 'Apr', 2625.00, 769.00, '2026-12-16 08:49:44'),
(19, 2026, 'pendapatan', 5, 'Mei', 3056.00, 1575.00, '2026-12-16 08:49:44'),
(20, 2026, 'pendapatan', 6, 'Jun', 2250.00, 825.00, '2026-12-16 08:49:44'),
(21, 2026, 'pendapatan', 7, 'Jul', 3262.00, 1012.00, '2026-12-16 08:49:45'),
(22, 2024, 'belanja', 1, 'Pendidikan', 380.00, 150.00, '2026-12-16 08:30:37'),
(23, 2024, 'belanja', 2, 'Kesehatan', 440.00, 260.00, '2026-12-16 08:30:37'),
(24, 2024, 'belanja', 3, 'Pekerjaan Umum', 360.00, 120.00, '2026-12-16 08:30:37'),
(25, 2024, 'belanja', 4, 'Perumahan', 340.00, 95.00, '2026-12-16 08:30:37'),
(26, 2024, 'belanja', 5, 'Sosial', 370.00, 195.00, '2026-12-16 08:30:37'),
(27, 2024, 'belanja', 6, 'Perhubungan', 450.00, 260.00, '2026-12-16 08:30:37'),
(28, 2024, 'belanja', 7, 'Pertanian', 310.00, 115.00, '2026-12-16 08:30:37'),
(29, 2024, 'belanja', 8, 'Pariwisata', 290.00, 50.00, '2026-12-16 08:30:37'),
(30, 2025, 'belanja', 1, 'Pendidikan', 400.00, 160.00, '2026-12-16 08:30:37'),
(31, 2025, 'belanja', 2, 'Kesehatan', 465.00, 275.00, '2026-12-16 08:30:37'),
(32, 2025, 'belanja', 3, 'Pekerjaan Umum', 385.00, 130.00, '2026-12-16 08:30:37'),
(33, 2025, 'belanja', 4, 'Perumahan', 360.00, 100.00, '2026-12-16 08:30:37'),
(34, 2025, 'belanja', 5, 'Sosial', 390.00, 205.00, '2026-12-16 08:30:37'),
(35, 2025, 'belanja', 6, 'Perhubungan', 475.00, 275.00, '2026-12-16 08:30:37'),
(36, 2025, 'belanja', 7, 'Pertanian', 330.00, 125.00, '2026-12-16 08:30:37'),
(37, 2025, 'belanja', 8, 'Pariwisata', 305.00, 55.00, '2026-12-16 08:30:37'),
(38, 2026, 'belanja', 1, 'Pendidikan', 426.00, 170.00, '2026-12-16 08:49:45'),
(39, 2026, 'belanja', 2, 'Kesehatan', 489.00, 292.00, '2026-12-16 08:49:45'),
(40, 2026, 'belanja', 3, 'Pekerjaan Umum', 408.00, 143.00, '2026-12-16 08:49:45'),
(41, 2026, 'belanja', 4, 'Perumahan', 382.00, 109.00, '2026-12-16 08:49:45'),
(42, 2026, 'belanja', 5, 'Sosial', 415.00, 219.00, '2026-12-16 08:49:45'),
(43, 2026, 'belanja', 6, 'Perhubungan', 498.00, 292.00, '2026-12-16 08:49:45'),
(44, 2026, 'belanja', 7, 'Pertanian', 352.00, 132.00, '2026-12-16 08:49:45'),
(45, 2026, 'belanja', 8, 'Pariwisata', 324.00, 59.00, '2026-12-16 08:49:45');

-- --------------------------------------------------------

--
-- Struktur dari tabel `bukti_bayar`
--

CREATE TABLE `bukti_bayar` (
  `id_bukti` int(10) UNSIGNED NOT NULL,
  `id_pembayaran` int(10) UNSIGNED NOT NULL,
  `nomor_bukti` varchar(30) NOT NULL,
  `kode_verifikasi` varchar(20) NOT NULL,
  `tanggal_terbit` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `bukti_bayar`
--

INSERT INTO `bukti_bayar` (`id_bukti`, `id_pembayaran`, `nomor_bukti`, `kode_verifikasi`, `tanggal_terbit`) VALUES
(1, 1, 'SORA-BKT-000001', 'D06C-7A3E-C6C8', '2026-12-14 04:21:32'),
(2, 2, 'SORA-BKT-000002', 'CEB8-C601-47C9', '2026-12-14 11:34:28'),
(3, 3, 'SORA-BKT-000003', '460A-C8FE-FB1B', '2026-12-15 08:46:19'),
(4, 4, 'SORA-BKT-000004', 'F04B-2E9D-B1A6', '2026-12-15 09:57:01'),
(7, 30, 'SORA-BKT-000030', '64BC-6E95-3F10', '2026-12-15 19:48:51'),
(8, 31, 'SORA-BKT-000031', '8B92-1E44-BC6D', '2026-12-15 19:48:51'),
(9, 32, 'SORA-BKT-000032', '38DD-04AE-85F8', '2026-12-15 19:48:51'),
(10, 33, 'SORA-BKT-000033', '2CB3-0626-3E90', '2026-12-15 19:48:51'),
(11, 39, 'SORA-BKT-000039', '82EB-E509-8DB9', '2026-12-15 19:48:52'),
(12, 43, 'SORA-BKT-000043', '26F9-1B59-FC3B', '2026-12-15 20:07:26'),
(13, 46, 'SORA-BKT-000046', '0621-8FF8-D9A3', '2026-12-15 20:09:59'),
(14, 47, 'SORA-BKT-000047', '8F87-7E81-44CB', '2026-12-15 21:30:43'),
(15, 48, 'SORA-BKT-000048', 'E216-3E1A-1C10', '2026-12-15 21:32:12'),
(16, 49, 'SORA-BKT-000049', 'C766-19BF-5423', '2026-12-16 15:00:34');

-- --------------------------------------------------------

--
-- Struktur dari tabel `jenis_berkas`
--

CREATE TABLE `jenis_berkas` (
  `id_jenis` int(10) UNSIGNED NOT NULL,
  `kode_jenis` varchar(30) NOT NULL,
  `nama_berkas` varchar(120) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `persyaratan` text DEFAULT NULL,
  `estimasi_hari` tinyint(3) UNSIGNED NOT NULL DEFAULT 3,
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `jenis_berkas`
--

INSERT INTO `jenis_berkas` (`id_jenis`, `kode_jenis`, `nama_berkas`, `deskripsi`, `persyaratan`, `estimasi_hari`, `status_aktif`) VALUES
(1, 'SK_DOMISILI', 'Surat Keterangan Domisili', 'Surat keterangan tempat tinggal untuk keperluan administrasi.', 'KTP, Kartu Keluarga', 3, 1),
(2, 'SKTM', 'Surat Keterangan Tidak Mampu', 'Surat keterangan untuk keperluan pendidikan, kesehatan, atau bantuan lainnya. Diterbitkan oleh kelurahan atau desa setelah berkas diverifikasi.', 'KTP, Kartu Keluarga KK', 3, 1),
(3, 'UMKM', 'Pemberkasan UMKM', 'Pengumpulan data usaha untuk penerbitan surat keterangan NIB simulasi.', 'KTP Pemilik, Bukti Usaha, NPWP (jika ada)', 3, 1),
(4, 'PENGANTAR_NIKAH', 'Surat Pengantar Nikah', 'Surat pengantar keperluan pernikahan di KUA.', 'KTP, KK, N1 dari desa', 3, 1),
(5, 'PENGANTAR_KEMATIAN', 'Surat Pengantar Kematian', 'Surat pengantar pengurusan akta kematian.', 'KTP almarhum, KK, KTP pelapor', 3, 1);

-- --------------------------------------------------------

--
-- Struktur dari tabel `komponen_tagihan`
--

CREATE TABLE `komponen_tagihan` (
  `id_komponen` int(10) UNSIGNED NOT NULL,
  `id_tagihan` int(10) UNSIGNED NOT NULL,
  `nama` varchar(80) NOT NULL,
  `jumlah` decimal(14,2) NOT NULL,
  `penerima` varchar(80) NOT NULL,
  `tingkat_pemerintahan` enum('kabupaten','provinsi','pusat') NOT NULL,
  `urutan` tinyint(3) UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `komponen_tagihan`
--

INSERT INTO `komponen_tagihan` (`id_komponen`, `id_tagihan`, `nama`, `jumlah`, `penerima`, `tingkat_pemerintahan`, `urutan`) VALUES
(1, 1, 'PKB pokok (provinsi)', 180000.00, 'Pemerintah Provinsi', 'provinsi', 1),
(2, 1, 'Opsen PKB (kabupaten/kota)', 118800.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(3, 1, 'SWDKLLJ', 35000.00, 'PT Jasa Raharja', 'pusat', 3),
(4, 2, 'PKB pokok (provinsi)', 250000.00, 'Pemerintah Provinsi', 'provinsi', 1),
(5, 2, 'Opsen PKB (kabupaten/kota)', 165000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(6, 2, 'SWDKLLJ', 143000.00, 'PT Jasa Raharja', 'pusat', 3),
(7, 2, 'Denda', 20000.00, 'Pemerintah Provinsi', 'provinsi', 4),
(8, 3, 'Denda tilang', 250000.00, 'Kas Negara (PNBP)', 'pusat', 1),
(9, 3, 'Biaya perkara', 30000.00, 'Kas Negara (PNBP)', 'pusat', 2),
(10, 4, 'Denda tilang', 500000.00, 'Kas Negara (PNBP)', 'pusat', 1),
(11, 5, 'Iuran Oktober 2026 (3 x Rp 100.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 1),
(12, 5, 'Iuran November 2026 (3 x Rp 100.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 2),
(13, 5, 'Iuran Desember 2026 (3 x Rp 100.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 3),
(14, 6, 'Iuran Desember 2026 (1 x Rp 150.000)', 150000.00, 'BPJS Kesehatan', 'pusat', 1),
(15, 7, 'PBJT makanan dan minuman (10% dari omzet Rp 25.000.000)', 2500000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(16, 8, 'PBJT makanan dan minuman (10% dari omzet Rp 12.000.000)', 1200000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(17, 8, 'Denda', 24000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(18, 9, 'PKB pokok (provinsi)', 185000.00, 'Pemerintah Provinsi', 'provinsi', 1),
(19, 9, 'Opsen PKB (kabupaten/kota)', 122100.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(20, 9, 'SWDKLLJ', 35000.00, 'PT Jasa Raharja', 'pusat', 3),
(21, 10, 'PKB pokok (provinsi)', 220000.00, 'Pemerintah Provinsi', 'provinsi', 1),
(22, 10, 'Opsen PKB (kabupaten/kota)', 145200.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(23, 10, 'SWDKLLJ', 35000.00, 'PT Jasa Raharja', 'pusat', 3),
(24, 11, 'PKB pokok (provinsi)', 255000.00, 'Pemerintah Provinsi', 'provinsi', 1),
(25, 11, 'Opsen PKB (kabupaten/kota)', 168300.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(26, 11, 'SWDKLLJ', 35000.00, 'PT Jasa Raharja', 'pusat', 3),
(27, 11, 'Denda keterlambatan', 25000.00, 'Pemerintah Provinsi', 'provinsi', 4),
(28, 12, 'PKB pokok (provinsi)', 290000.00, 'Pemerintah Provinsi', 'provinsi', 1),
(29, 12, 'Opsen PKB (kabupaten/kota)', 191400.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(30, 12, 'SWDKLLJ', 35000.00, 'PT Jasa Raharja', 'pusat', 3),
(31, 13, 'PKB pokok (provinsi)', 325000.00, 'Pemerintah Provinsi', 'provinsi', 1),
(32, 13, 'Opsen PKB (kabupaten/kota)', 214500.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(33, 13, 'SWDKLLJ', 35000.00, 'PT Jasa Raharja', 'pusat', 3),
(34, 14, 'PKB pokok (provinsi)', 150000.00, 'Pemerintah Provinsi', 'provinsi', 1),
(35, 14, 'Opsen PKB (kabupaten/kota)', 99000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(36, 14, 'SWDKLLJ', 35000.00, 'PT Jasa Raharja', 'pusat', 3),
(37, 14, 'Denda keterlambatan', 25000.00, 'Pemerintah Provinsi', 'provinsi', 4),
(38, 15, 'PKB pokok (provinsi)', 185000.00, 'Pemerintah Provinsi', 'provinsi', 1),
(39, 15, 'Opsen PKB (kabupaten/kota)', 122100.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(40, 15, 'SWDKLLJ', 35000.00, 'PT Jasa Raharja', 'pusat', 3),
(41, 16, 'PKB pokok (provinsi)', 220000.00, 'Pemerintah Provinsi', 'provinsi', 1),
(42, 16, 'Opsen PKB (kabupaten/kota)', 145200.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(43, 16, 'SWDKLLJ', 35000.00, 'PT Jasa Raharja', 'pusat', 3),
(44, 17, 'PKB pokok (provinsi)', 255000.00, 'Pemerintah Provinsi', 'provinsi', 1),
(45, 17, 'Opsen PKB (kabupaten/kota)', 168300.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(46, 17, 'SWDKLLJ', 35000.00, 'PT Jasa Raharja', 'pusat', 3),
(47, 17, 'Denda keterlambatan', 25000.00, 'Pemerintah Provinsi', 'provinsi', 4),
(48, 18, 'PKB pokok (provinsi)', 290000.00, 'Pemerintah Provinsi', 'provinsi', 1),
(49, 18, 'Opsen PKB (kabupaten/kota)', 191400.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(50, 18, 'SWDKLLJ', 35000.00, 'PT Jasa Raharja', 'pusat', 3),
(51, 19, 'PKB pokok (provinsi)', 325000.00, 'Pemerintah Provinsi', 'provinsi', 1),
(52, 19, 'Opsen PKB (kabupaten/kota)', 214500.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(53, 19, 'SWDKLLJ', 35000.00, 'PT Jasa Raharja', 'pusat', 3),
(54, 20, 'PKB pokok (provinsi)', 150000.00, 'Pemerintah Provinsi', 'provinsi', 1),
(55, 20, 'Opsen PKB (kabupaten/kota)', 99000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(56, 20, 'SWDKLLJ', 35000.00, 'PT Jasa Raharja', 'pusat', 3),
(57, 20, 'Denda keterlambatan', 25000.00, 'Pemerintah Provinsi', 'provinsi', 4),
(58, 21, 'Denda tilang', 200000.00, 'Kas Negara (PNBP)', 'pusat', 1),
(59, 21, 'Biaya perkara', 30000.00, 'Kas Negara (PNBP)', 'pusat', 2),
(60, 22, 'Denda tilang', 250000.00, 'Kas Negara (PNBP)', 'pusat', 1),
(61, 23, 'Denda tilang', 300000.00, 'Kas Negara (PNBP)', 'pusat', 1),
(62, 23, 'Biaya perkara', 30000.00, 'Kas Negara (PNBP)', 'pusat', 2),
(63, 24, 'Denda tilang', 350000.00, 'Kas Negara (PNBP)', 'pusat', 1),
(64, 25, 'Denda tilang', 400000.00, 'Kas Negara (PNBP)', 'pusat', 1),
(65, 25, 'Biaya perkara', 30000.00, 'Kas Negara (PNBP)', 'pusat', 2),
(66, 26, 'Denda tilang', 450000.00, 'Kas Negara (PNBP)', 'pusat', 1),
(67, 27, 'Denda tilang', 150000.00, 'Kas Negara (PNBP)', 'pusat', 1),
(68, 27, 'Biaya perkara', 30000.00, 'Kas Negara (PNBP)', 'pusat', 2),
(69, 28, 'Denda tilang', 200000.00, 'Kas Negara (PNBP)', 'pusat', 1),
(70, 29, 'Denda tilang', 250000.00, 'Kas Negara (PNBP)', 'pusat', 1),
(71, 29, 'Biaya perkara', 30000.00, 'Kas Negara (PNBP)', 'pusat', 2),
(72, 30, 'Denda tilang', 300000.00, 'Kas Negara (PNBP)', 'pusat', 1),
(73, 31, 'Denda tilang', 350000.00, 'Kas Negara (PNBP)', 'pusat', 1),
(74, 31, 'Biaya perkara', 30000.00, 'Kas Negara (PNBP)', 'pusat', 2),
(75, 32, 'Denda tilang', 400000.00, 'Kas Negara (PNBP)', 'pusat', 1),
(76, 33, 'Iuran Oktober 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 1),
(77, 33, 'Iuran November 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 2),
(78, 33, 'Iuran Desember 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 3),
(79, 34, 'Iuran Oktober 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 1),
(80, 34, 'Iuran November 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 2),
(81, 34, 'Iuran Desember 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 3),
(82, 35, 'Iuran Oktober 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 1),
(83, 35, 'Iuran November 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 2),
(84, 35, 'Iuran Desember 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 3),
(85, 36, 'Iuran Oktober 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 1),
(86, 36, 'Iuran November 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 2),
(87, 36, 'Iuran Desember 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 3),
(88, 37, 'Iuran Oktober 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 1),
(89, 37, 'Iuran November 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 2),
(90, 37, 'Iuran Desember 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 3),
(91, 38, 'Iuran Oktober 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 1),
(92, 38, 'Iuran November 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 2),
(93, 38, 'Iuran Desember 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 3),
(94, 39, 'Iuran Oktober 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 1),
(95, 39, 'Iuran November 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 2),
(96, 39, 'Iuran Desember 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 3),
(97, 40, 'Iuran Oktober 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 1),
(98, 40, 'Iuran November 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 2),
(99, 40, 'Iuran Desember 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 3),
(100, 41, 'Iuran Oktober 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 1),
(101, 41, 'Iuran November 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 2),
(102, 41, 'Iuran Desember 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 3),
(103, 42, 'Iuran Oktober 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 1),
(104, 42, 'Iuran November 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 2),
(105, 42, 'Iuran Desember 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 3),
(106, 43, 'Iuran Oktober 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 1),
(107, 43, 'Iuran November 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 2),
(108, 43, 'Iuran Desember 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 3),
(109, 44, 'Iuran Oktober 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 1),
(110, 44, 'Iuran November 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 2),
(111, 44, 'Iuran Desember 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 3),
(112, 45, 'PBJT makanan dan minuman (10% dari omzet Rp 10.000.000)', 1000000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(113, 46, 'PBJT makanan dan minuman (10% dari omzet Rp 12.000.000)', 1200000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(114, 47, 'PBJT makanan dan minuman (10% dari omzet Rp 14.000.000)', 1400000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(115, 48, 'PBJT makanan dan minuman (10% dari omzet Rp 16.000.000)', 1600000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(116, 48, 'Denda', 32000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(117, 49, 'PBJT makanan dan minuman (10% dari omzet Rp 18.000.000)', 1800000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(118, 50, 'PBJT makanan dan minuman (10% dari omzet Rp 20.000.000)', 2000000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(119, 51, 'PBJT makanan dan minuman (10% dari omzet Rp 22.000.000)', 2200000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(120, 52, 'PBJT makanan dan minuman (10% dari omzet Rp 8.000.000)', 800000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(121, 52, 'Denda', 16000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(122, 53, 'PBJT makanan dan minuman (10% dari omzet Rp 10.000.000)', 1000000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(123, 54, 'PBJT makanan dan minuman (10% dari omzet Rp 12.000.000)', 1200000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(124, 55, 'PBJT makanan dan minuman (10% dari omzet Rp 14.000.000)', 1400000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(125, 56, 'PBJT makanan dan minuman (10% dari omzet Rp 16.000.000)', 1600000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(126, 56, 'Denda', 32000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(127, 57, 'PKB pokok (provinsi)', 185000.00, 'Pemerintah Provinsi', 'provinsi', 1),
(128, 57, 'Opsen PKB (kabupaten/kota)', 122100.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(129, 57, 'SWDKLLJ', 35000.00, 'PT Jasa Raharja', 'pusat', 3),
(130, 58, 'PKB pokok (provinsi)', 220000.00, 'Pemerintah Provinsi', 'provinsi', 1),
(131, 58, 'Opsen PKB (kabupaten/kota)', 145200.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(132, 58, 'SWDKLLJ', 35000.00, 'PT Jasa Raharja', 'pusat', 3),
(133, 59, 'PKB pokok (provinsi)', 255000.00, 'Pemerintah Provinsi', 'provinsi', 1),
(134, 59, 'Opsen PKB (kabupaten/kota)', 168300.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(135, 59, 'SWDKLLJ', 35000.00, 'PT Jasa Raharja', 'pusat', 3),
(136, 59, 'Denda keterlambatan', 25000.00, 'Pemerintah Provinsi', 'provinsi', 4),
(137, 60, 'PKB pokok (provinsi)', 290000.00, 'Pemerintah Provinsi', 'provinsi', 1),
(138, 60, 'Opsen PKB (kabupaten/kota)', 191400.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(139, 60, 'SWDKLLJ', 35000.00, 'PT Jasa Raharja', 'pusat', 3),
(140, 61, 'PKB pokok (provinsi)', 325000.00, 'Pemerintah Provinsi', 'provinsi', 1),
(141, 61, 'Opsen PKB (kabupaten/kota)', 214500.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(142, 61, 'SWDKLLJ', 35000.00, 'PT Jasa Raharja', 'pusat', 3),
(143, 62, 'PKB pokok (provinsi)', 150000.00, 'Pemerintah Provinsi', 'provinsi', 1),
(144, 62, 'Opsen PKB (kabupaten/kota)', 99000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(145, 62, 'SWDKLLJ', 35000.00, 'PT Jasa Raharja', 'pusat', 3),
(146, 62, 'Denda keterlambatan', 25000.00, 'Pemerintah Provinsi', 'provinsi', 4),
(147, 63, 'PKB pokok (provinsi)', 185000.00, 'Pemerintah Provinsi', 'provinsi', 1),
(148, 63, 'Opsen PKB (kabupaten/kota)', 122100.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(149, 63, 'SWDKLLJ', 35000.00, 'PT Jasa Raharja', 'pusat', 3),
(150, 64, 'PKB pokok (provinsi)', 220000.00, 'Pemerintah Provinsi', 'provinsi', 1),
(151, 64, 'Opsen PKB (kabupaten/kota)', 145200.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(152, 64, 'SWDKLLJ', 35000.00, 'PT Jasa Raharja', 'pusat', 3),
(153, 65, 'PKB pokok (provinsi)', 255000.00, 'Pemerintah Provinsi', 'provinsi', 1),
(154, 65, 'Opsen PKB (kabupaten/kota)', 168300.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(155, 65, 'SWDKLLJ', 35000.00, 'PT Jasa Raharja', 'pusat', 3),
(156, 65, 'Denda keterlambatan', 25000.00, 'Pemerintah Provinsi', 'provinsi', 4),
(157, 66, 'PKB pokok (provinsi)', 290000.00, 'Pemerintah Provinsi', 'provinsi', 1),
(158, 66, 'Opsen PKB (kabupaten/kota)', 191400.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(159, 66, 'SWDKLLJ', 35000.00, 'PT Jasa Raharja', 'pusat', 3),
(160, 67, 'PKB pokok (provinsi)', 325000.00, 'Pemerintah Provinsi', 'provinsi', 1),
(161, 67, 'Opsen PKB (kabupaten/kota)', 214500.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(162, 67, 'SWDKLLJ', 35000.00, 'PT Jasa Raharja', 'pusat', 3),
(163, 68, 'PKB pokok (provinsi)', 150000.00, 'Pemerintah Provinsi', 'provinsi', 1),
(164, 68, 'Opsen PKB (kabupaten/kota)', 99000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(165, 68, 'SWDKLLJ', 35000.00, 'PT Jasa Raharja', 'pusat', 3),
(166, 68, 'Denda keterlambatan', 25000.00, 'Pemerintah Provinsi', 'provinsi', 4),
(167, 69, 'Denda tilang', 200000.00, 'Kas Negara (PNBP)', 'pusat', 1),
(168, 69, 'Biaya perkara', 30000.00, 'Kas Negara (PNBP)', 'pusat', 2),
(169, 70, 'Denda tilang', 250000.00, 'Kas Negara (PNBP)', 'pusat', 1),
(170, 71, 'Denda tilang', 300000.00, 'Kas Negara (PNBP)', 'pusat', 1),
(171, 71, 'Biaya perkara', 30000.00, 'Kas Negara (PNBP)', 'pusat', 2),
(172, 72, 'Denda tilang', 350000.00, 'Kas Negara (PNBP)', 'pusat', 1),
(173, 73, 'Denda tilang', 400000.00, 'Kas Negara (PNBP)', 'pusat', 1),
(174, 73, 'Biaya perkara', 30000.00, 'Kas Negara (PNBP)', 'pusat', 2),
(175, 74, 'Denda tilang', 450000.00, 'Kas Negara (PNBP)', 'pusat', 1),
(176, 75, 'Denda tilang', 150000.00, 'Kas Negara (PNBP)', 'pusat', 1),
(177, 75, 'Biaya perkara', 30000.00, 'Kas Negara (PNBP)', 'pusat', 2),
(178, 76, 'Denda tilang', 200000.00, 'Kas Negara (PNBP)', 'pusat', 1),
(179, 77, 'Denda tilang', 250000.00, 'Kas Negara (PNBP)', 'pusat', 1),
(180, 77, 'Biaya perkara', 30000.00, 'Kas Negara (PNBP)', 'pusat', 2),
(181, 78, 'Denda tilang', 300000.00, 'Kas Negara (PNBP)', 'pusat', 1),
(182, 79, 'Denda tilang', 350000.00, 'Kas Negara (PNBP)', 'pusat', 1),
(183, 79, 'Biaya perkara', 30000.00, 'Kas Negara (PNBP)', 'pusat', 2),
(184, 80, 'Denda tilang', 400000.00, 'Kas Negara (PNBP)', 'pusat', 1),
(185, 81, 'Iuran Oktober 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 1),
(186, 81, 'Iuran November 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 2),
(187, 81, 'Iuran Desember 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 3),
(188, 82, 'Iuran Oktober 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 1),
(189, 82, 'Iuran November 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 2),
(190, 82, 'Iuran Desember 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 3),
(191, 83, 'Iuran Oktober 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 1),
(192, 83, 'Iuran November 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 2),
(193, 83, 'Iuran Desember 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 3),
(194, 84, 'Iuran Oktober 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 1),
(195, 84, 'Iuran November 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 2),
(196, 84, 'Iuran Desember 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 3),
(197, 85, 'Iuran Oktober 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 1),
(198, 85, 'Iuran November 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 2),
(199, 85, 'Iuran Desember 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 3),
(200, 86, 'Iuran Oktober 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 1),
(201, 86, 'Iuran November 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 2),
(202, 86, 'Iuran Desember 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 3),
(203, 87, 'Iuran Oktober 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 1),
(204, 87, 'Iuran November 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 2),
(205, 87, 'Iuran Desember 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 3),
(206, 88, 'Iuran Oktober 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 1),
(207, 88, 'Iuran November 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 2),
(208, 88, 'Iuran Desember 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 3),
(209, 89, 'Iuran Oktober 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 1),
(210, 89, 'Iuran November 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 2),
(211, 89, 'Iuran Desember 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 3),
(212, 90, 'Iuran Oktober 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 1),
(213, 90, 'Iuran November 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 2),
(214, 90, 'Iuran Desember 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 3),
(215, 91, 'Iuran Oktober 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 1),
(216, 91, 'Iuran November 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 2),
(217, 91, 'Iuran Desember 2026 (2 x Rp 100.000)', 200000.00, 'BPJS Kesehatan', 'pusat', 3),
(218, 92, 'Iuran Oktober 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 1),
(219, 92, 'Iuran November 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 2),
(220, 92, 'Iuran Desember 2026 (2 x Rp 150.000)', 300000.00, 'BPJS Kesehatan', 'pusat', 3),
(221, 93, 'PBJT makanan dan minuman (10% dari omzet Rp 10.000.000)', 1000000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(222, 94, 'PBJT makanan dan minuman (10% dari omzet Rp 12.000.000)', 1200000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(223, 95, 'PBJT makanan dan minuman (10% dari omzet Rp 14.000.000)', 1400000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(224, 96, 'PBJT makanan dan minuman (10% dari omzet Rp 16.000.000)', 1600000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(225, 96, 'Denda', 32000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(226, 97, 'PBJT makanan dan minuman (10% dari omzet Rp 18.000.000)', 1800000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(227, 98, 'PBJT makanan dan minuman (10% dari omzet Rp 20.000.000)', 2000000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(228, 99, 'PBJT makanan dan minuman (10% dari omzet Rp 22.000.000)', 2200000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(229, 100, 'PBJT makanan dan minuman (10% dari omzet Rp 8.000.000)', 800000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(230, 100, 'Denda', 16000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(231, 101, 'PBJT makanan dan minuman (10% dari omzet Rp 10.000.000)', 1000000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(232, 102, 'PBJT makanan dan minuman (10% dari omzet Rp 12.000.000)', 1200000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(233, 103, 'PBJT makanan dan minuman (10% dari omzet Rp 14.000.000)', 1400000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(234, 104, 'PBJT makanan dan minuman (10% dari omzet Rp 16.000.000)', 1600000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(235, 104, 'Denda', 32000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(236, 105, 'Pajak reklame (10% dari nilai sewa Rp 45.000.000)', 4500000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(237, 105, 'Denda', 90000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(238, 106, 'Pajak reklame (10% dari nilai sewa Rp 30.000.000)', 3000000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(239, 106, 'Denda', 60000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(240, 107, 'Pajak reklame (10% dari nilai sewa Rp 60.000.000)', 6000000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(241, 108, 'Pajak reklame (10% dari nilai sewa Rp 12.000.000)', 1200000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(242, 109, 'Pajak reklame (10% dari nilai sewa Rp 18.000.000)', 1800000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(243, 110, 'Pajak reklame (10% dari nilai sewa Rp 9.000.000)', 900000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(244, 112, 'Pajak reklame (10% dari nilai sewa Rp 6.000.000)', 600000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(245, 113, 'Pajak reklame (10% dari nilai sewa Rp 4.500.000)', 450000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(246, 114, 'Pajak reklame (10% dari nilai sewa Rp 7.500.000)', 750000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(247, 115, 'Pajak reklame (10% dari nilai sewa Rp 10.000.000)', 1000000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(248, 116, 'Pajak reklame (10% dari nilai sewa Rp 15.000.000)', 1500000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(249, 117, 'Pajak reklame (10% dari nilai sewa Rp 40.000.000)', 4000000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(250, 118, 'Pajak reklame (10% dari nilai sewa Rp 45.000.000)', 4500000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(251, 118, 'Denda', 90000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(252, 119, 'Pajak reklame (10% dari nilai sewa Rp 30.000.000)', 3000000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(253, 119, 'Denda', 60000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 2),
(254, 120, 'Pajak reklame (10% dari nilai sewa Rp 60.000.000)', 6000000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(255, 121, 'Pajak reklame (10% dari nilai sewa Rp 12.000.000)', 1200000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(256, 122, 'Pajak reklame (10% dari nilai sewa Rp 18.000.000)', 1800000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(257, 123, 'Pajak reklame (10% dari nilai sewa Rp 9.000.000)', 900000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(258, 124, 'Pajak reklame (10% dari nilai sewa Rp 55.000.000)', 5500000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(259, 125, 'Pajak reklame (10% dari nilai sewa Rp 6.000.000)', 600000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(260, 126, 'Pajak reklame (10% dari nilai sewa Rp 4.500.000)', 450000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(261, 127, 'Pajak reklame (10% dari nilai sewa Rp 7.500.000)', 750000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(262, 128, 'Pajak reklame (10% dari nilai sewa Rp 10.000.000)', 1000000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(263, 129, 'Pajak reklame (10% dari nilai sewa Rp 15.000.000)', 1500000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(264, 130, 'Pajak reklame (10% dari nilai sewa Rp 40.000.000)', 4000000.00, 'Pemerintah Kabupaten/Kota', 'kabupaten', 1),
(265, 131, 'Pajak Reklame (Billboard)', 1200000.00, 'Kas Daerah', 'kabupaten', 1),
(266, 131, 'Biaya pendaftaran', 300000.00, 'Kas Daerah', 'kabupaten', 2),
(267, 132, 'Pajak Reklame (Baliho)', 720000.00, 'Kas Daerah', 'kabupaten', 1),
(268, 132, 'Biaya pendaftaran', 180000.00, 'Kas Daerah', 'kabupaten', 2),
(269, 133, 'Pajak Reklame (Neon Box)', 280000.00, 'Kas Daerah', 'kabupaten', 1),
(270, 133, 'Biaya pendaftaran', 70000.00, 'Kas Daerah', 'kabupaten', 2),
(271, 134, 'Pajak Reklame (Billboard)', 1200000.00, 'Kas Daerah', 'kabupaten', 1),
(272, 134, 'Biaya pendaftaran', 300000.00, 'Kas Daerah', 'kabupaten', 2),
(273, 135, 'Pajak Reklame (Baliho)', 720000.00, 'Kas Daerah', 'kabupaten', 1),
(274, 135, 'Biaya pendaftaran', 180000.00, 'Kas Daerah', 'kabupaten', 2),
(275, 136, 'Pajak Reklame (Neon Box)', 280000.00, 'Kas Daerah', 'kabupaten', 1),
(276, 136, 'Biaya pendaftaran', 70000.00, 'Kas Daerah', 'kabupaten', 2),
(277, 137, 'Pajak Reklame (Billboard)', 1200000.00, 'Kas Daerah', 'kabupaten', 1),
(278, 137, 'Biaya pendaftaran', 300000.00, 'Kas Daerah', 'kabupaten', 2),
(279, 138, 'Pajak Reklame (Baliho)', 720000.00, 'Kas Daerah', 'kabupaten', 1),
(280, 138, 'Biaya pendaftaran', 180000.00, 'Kas Daerah', 'kabupaten', 2),
(281, 139, 'Pajak Reklame (Neon Box)', 280000.00, 'Kas Daerah', 'kabupaten', 1),
(282, 139, 'Biaya pendaftaran', 70000.00, 'Kas Daerah', 'kabupaten', 2),
(286, 143, 'Tagihan simulasi', 5000000.00, 'Kas daerah', 'kabupaten', 1);

-- --------------------------------------------------------

--
-- Struktur dari tabel `laporan`
--

CREATE TABLE `laporan` (
  `id_laporan` int(10) UNSIGNED NOT NULL,
  `nomor_laporan` varchar(30) NOT NULL,
  `id_pengguna` int(10) UNSIGNED NOT NULL,
  `kategori` enum('pengaduan','aspirasi','pertanyaan','lainnya') NOT NULL DEFAULT 'pengaduan',
  `judul` varchar(150) NOT NULL,
  `isi` text NOT NULL,
  `status` enum('diterima','diverifikasi','diproses','selesai','ditolak') NOT NULL DEFAULT 'diterima',
  `catatan_admin` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `laporan`
--

INSERT INTO `laporan` (`id_laporan`, `nomor_laporan`, `id_pengguna`, `kategori`, `judul`, `isi`, `status`, `catatan_admin`, `created_at`, `updated_at`) VALUES
(1, 'SORA-LAP-0001', 2, 'pengaduan', 'Lampu jalan mati di RT 02', 'Lampu di Jalan Merdeka depan balai desa sudah mati selama tiga hari. Mohon diperiksa.', 'diverifikasi', NULL, '2026-12-16 08:30:37', '2026-12-16 08:30:37'),
(2, 'SORA-LAP-0002', 2, 'aspirasi', 'Penambahan tempat sampah', 'Mohon penambahan tempat sampah di dekat pasar tradisional agar lingkungan lebih bersih.', 'diproses', 'Sudah diteruskan ke dinas terkait.', '2026-12-16 08:30:37', '2026-12-16 08:30:37'),
(3, 'SORA-LAP-0003', 20, 'pertanyaan', 'Cara pengajuan SKTM', 'Saya ingin bertanya dokumen apa saja yang disiapkan untuk pengajuan SKTM.', 'selesai', 'Silakan buka menu Pemberkasan, lalu pilih SKTM.', '2026-12-16 08:30:37', '2026-12-16 08:30:37'),
(4, 'SORA-LAP-0004', 20, 'lainnya', 'Perbaikan data kontak', 'Nomor telepon saya berubah, bagaimana cara memperbaruinya?', 'diterima', NULL, '2026-12-16 08:30:37', '2026-12-16 08:30:37'),
(8, 'SORA-LAP-0008', 2, 'aspirasi', 'lampu nya mati wokk', 'tolong sayaa', 'diproses', 'sabar yahh azrill', '2026-12-16 15:06:27', '2026-12-16 15:07:44');

-- --------------------------------------------------------

--
-- Struktur dari tabel `login_rate_limits`
--

CREATE TABLE `login_rate_limits` (
  `ip_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `identity_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `window_started` datetime NOT NULL,
  `attempts` smallint(5) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `modul_tagihan`
--

CREATE TABLE `modul_tagihan` (
  `id_modul` int(10) UNSIGNED NOT NULL,
  `kode_modul` varchar(20) NOT NULL,
  `nama_modul` varchar(80) NOT NULL,
  `kelompok` enum('bpjs','pajak','etilang') NOT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `modul_tagihan`
--

INSERT INTO `modul_tagihan` (`id_modul`, `kode_modul`, `nama_modul`, `kelompok`, `status_aktif`) VALUES
(1, 'BPJS', 'BPJS Kesehatan', 'bpjs', 1),
(2, 'PAJAK_USAHA', 'Pajak Usaha (PBJT makanan dan minuman)', 'pajak', 1),
(3, 'PAJAK_REKLAME', 'Pajak Reklame', 'pajak', 1),
(4, 'PKB', 'Pajak Kendaraan Bermotor', 'pajak', 1),
(5, 'PBB', 'PBB-P2', 'pajak', 1),
(6, 'ETILANG', 'e-Tilang', 'etilang', 1);

-- --------------------------------------------------------

--
-- Struktur dari tabel `pembayaran`
--

CREATE TABLE `pembayaran` (
  `id_pembayaran` int(10) UNSIGNED NOT NULL,
  `id_tagihan` int(10) UNSIGNED NOT NULL,
  `id_pengguna` int(10) UNSIGNED NOT NULL,
  `kode_transaksi` varchar(30) NOT NULL,
  `metode_bayar` enum('virtual_account','qris','transfer_bank','ewallet','credit_card','midtrans') NOT NULL,
  `jumlah_bayar` decimal(14,2) NOT NULL,
  `status` enum('pending','berhasil','gagal','kedaluwarsa','dibatalkan') NOT NULL,
  `waktu_bayar` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `pembayaran`
--

INSERT INTO `pembayaran` (`id_pembayaran`, `id_tagihan`, `id_pengguna`, `kode_transaksi`, `metode_bayar`, `jumlah_bayar`, `status`, `waktu_bayar`, `created_at`) VALUES
(1, 1, 2, 'TRX-261214-365263BD', 'qris', 333800.00, 'berhasil', '2026-12-14 04:21:32', '2026-12-14 04:21:32'),
(2, 4, 2, 'TRX-261214-3BD00E7B', 'qris', 500000.00, 'berhasil', '2026-12-14 11:34:28', '2026-12-14 11:34:28'),
(3, 5, 2, 'TRX-261215-3278927B', 'qris', 900000.00, 'berhasil', '2026-12-15 08:46:19', '2026-12-15 08:46:19'),
(4, 7, 2, 'TRX-261215-9604038F', 'qris', 2500000.00, 'berhasil', '2026-12-15 09:57:01', '2026-12-15 09:57:01'),
(6, 3, 2, 'TRX-261215-A8F24353', 'qris', 280000.00, 'dibatalkan', NULL, '2026-12-15 10:55:29'),
(9, 3, 2, 'TRX-261215-DE7A8A89', 'qris', 280000.00, 'dibatalkan', NULL, '2026-12-15 11:10:04'),
(10, 3, 2, 'TRX-261215-A25B8A42', 'qris', 280000.00, 'dibatalkan', NULL, '2026-12-15 11:10:43'),
(11, 3, 2, 'TRX-261215-A2DCE04F', 'qris', 280000.00, 'dibatalkan', NULL, '2026-12-15 11:13:06'),
(12, 3, 2, 'TRX-261215-6B8C4AC4', 'ewallet', 280000.00, 'dibatalkan', NULL, '2026-12-15 11:14:45'),
(13, 3, 2, 'TRX-261215-C46A7543', 'qris', 280000.00, 'dibatalkan', NULL, '2026-12-15 11:17:44'),
(14, 3, 2, 'TRX-261215-1B630698', 'transfer_bank', 280000.00, 'dibatalkan', NULL, '2026-12-15 11:18:17'),
(15, 3, 2, 'TRX-261215-849D6403', 'ewallet', 280000.00, 'dibatalkan', NULL, '2026-12-15 11:18:32'),
(16, 3, 2, 'TRX-261215-739D4C8C', 'qris', 280000.00, 'dibatalkan', NULL, '2026-12-15 11:19:29'),
(17, 3, 2, 'TRX-261215-B8F72894', 'qris', 280000.00, 'dibatalkan', NULL, '2026-12-15 11:22:34'),
(18, 3, 2, 'TRX-261215-F4639D64', 'ewallet', 280000.00, 'dibatalkan', NULL, '2026-12-15 11:23:00'),
(19, 3, 2, 'TRX-261215-A14A7BAF', 'qris', 280000.00, 'dibatalkan', NULL, '2026-12-15 11:23:17'),
(21, 3, 2, 'TRX-261215-F8A33727', 'midtrans', 280000.00, 'dibatalkan', NULL, '2026-12-15 11:29:32'),
(22, 3, 2, 'TRX-261215-A209D377', 'midtrans', 280000.00, 'dibatalkan', NULL, '2026-12-15 11:30:01'),
(23, 3, 2, 'TRX-261215-DC0F71F8', 'midtrans', 280000.00, 'dibatalkan', NULL, '2026-12-15 11:30:28'),
(24, 3, 2, 'TRX-261215-E7894340', 'midtrans', 280000.00, 'dibatalkan', NULL, '2026-12-15 11:34:12'),
(25, 3, 2, 'TRX-261215-4654C5A5', 'midtrans', 280000.00, 'dibatalkan', NULL, '2026-12-15 11:35:05'),
(27, 3, 2, 'TRX-261215-4FB7B955', 'midtrans', 280000.00, 'dibatalkan', NULL, '2026-12-15 11:39:26'),
(29, 3, 2, 'TRX-261215-1B8BA2DE', 'midtrans', 280000.00, 'dibatalkan', NULL, '2026-12-15 11:45:10'),
(30, 3, 2, 'TRX-261215-3D78199C', 'midtrans', 280000.00, 'berhasil', '2026-12-15 11:57:44', '2026-12-15 11:56:33'),
(31, 1, 2, 'TRX-261215-8F103607', 'midtrans', 333800.00, 'berhasil', '2026-12-15 11:59:37', '2026-12-15 11:59:31'),
(32, 44, 2, 'TRX-261215-DD16718E', 'midtrans', 900000.00, 'berhasil', '2026-12-15 12:59:47', '2026-12-15 12:59:34'),
(33, 20, 2, 'TRX-261215-511B10BC', 'midtrans', 309000.00, 'berhasil', '2026-12-15 13:17:27', '2026-12-15 13:17:19'),
(34, 48, 2, 'TRX-261215-C2A57B9B', 'midtrans', 1632000.00, 'gagal', NULL, '2026-12-15 13:18:55'),
(35, 48, 2, 'TRX-261215-29027045', 'midtrans', 1632000.00, 'gagal', NULL, '2026-12-15 13:19:02'),
(36, 48, 2, 'TRX-261215-32B83965', 'midtrans', 1632000.00, 'gagal', NULL, '2026-12-15 13:19:04'),
(37, 48, 2, 'TRX-261215-604AE317', 'midtrans', 1632000.00, 'gagal', NULL, '2026-12-15 13:19:07'),
(38, 35, 2, 'TRX-261215-4F6158DF', 'midtrans', 600000.00, 'dibatalkan', NULL, '2026-12-15 13:19:23'),
(39, 35, 2, 'TRX-261215-9B39CE09', 'midtrans', 600000.00, 'berhasil', '2026-12-15 13:24:49', '2026-12-15 13:24:44'),
(40, 50, 2, 'TRX-261215-339CB6F7', 'midtrans', 2000000.00, 'gagal', NULL, '2026-12-15 13:25:29'),
(41, 38, 2, 'TRX-261215-C8E0F4B3', 'midtrans', 900000.00, 'dibatalkan', NULL, '2026-12-15 20:02:56'),
(42, 56, 2, 'TRX-261215-23831AAA', 'midtrans', 1632000.00, 'gagal', NULL, '2026-12-15 20:05:35'),
(43, 41, 2, 'TRX-261215-1D5B1C78', 'midtrans', 600000.00, 'berhasil', '2026-12-15 20:06:50', '2026-12-15 20:06:44'),
(44, 56, 2, 'TRX-261215-0CC61E1F', 'midtrans', 1632000.00, 'gagal', NULL, '2026-12-15 20:07:31'),
(46, 56, 2, 'TRX-261215-AE8AAA04', 'midtrans', 1632000.00, 'berhasil', '2026-12-15 20:09:28', '2026-12-15 20:09:22'),
(47, 11, 2, 'TRX-261215-F1E6DBF0', 'midtrans', 483300.00, 'berhasil', '2026-12-15 21:30:28', '2026-12-15 21:30:24'),
(48, 105, 2, 'TRX-261215-4A47916A', 'midtrans', 4590000.00, 'berhasil', '2026-12-15 21:32:01', '2026-12-15 21:31:56'),
(49, 14, 2, 'TRX-261216-BF554A9F', 'midtrans', 309000.00, 'berhasil', '2026-12-16 15:00:01', '2026-12-16 14:59:54');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengajuan_berkas`
--

CREATE TABLE `pengajuan_berkas` (
  `id_pengajuan` int(10) UNSIGNED NOT NULL,
  `id_pengguna` int(10) UNSIGNED NOT NULL,
  `id_jenis` int(10) UNSIGNED NOT NULL,
  `nomor_pengajuan` varchar(30) NOT NULL,
  `status` enum('diajukan','diverifikasi','revisi','disetujui','ditolak') NOT NULL DEFAULT 'diajukan',
  `catatan` text DEFAULT NULL,
  `nomor_surat` varchar(60) DEFAULT NULL,
  `file_hasil_path` varchar(255) DEFAULT NULL,
  `data_form` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`data_form`)),
  `tanggal_pengajuan` datetime NOT NULL DEFAULT current_timestamp(),
  `tanggal_selesai` datetime DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `pengajuan_berkas`
--

INSERT INTO `pengajuan_berkas` (`id_pengajuan`, `id_pengguna`, `id_jenis`, `nomor_pengajuan`, `status`, `catatan`, `nomor_surat`, `file_hasil_path`, `data_form`, `tanggal_pengajuan`, `tanggal_selesai`, `updated_at`) VALUES
(1, 2, 2, 'SORA-BRK-0001', 'diajukan', NULL, NULL, NULL, '{\"tempat_lahir\":\"Kota Kudus\",\"tanggal_lahir\":\"2000-01-01\",\"jenis_kelamin\":\"Laki-laki\",\"agama\":\"Islam\",\"pekerjaan\":\"Petani\",\"no_kk\":\"3319020202950002\",\"status_perkawinan\":\"Belum Kawin\",\"kewarganegaraan\":\"WNI\",\"jalan\":\"Jalan Merdeka No. 10\",\"rt\":\"001\",\"rw\":\"002\",\"keperluan_sktm\":\"Pendidikan (beasiswa \\/ bantuan sekolah)\",\"instansi_tujuan\":\"Universitas Muria Kudus\",\"penghasilan_bulanan\":\"1500000\",\"jumlah_tanggungan\":\"3\",\"nama\":\"Budi Santoso\",\"nik\":\"3319020202950002\",\"desa\":\"Sora\",\"kecamatan\":\"Kota\",\"kabupaten\":\"XYZ\"}', '2026-12-15 22:34:46', NULL, '2026-12-16 09:19:35'),
(2, 2, 2, 'SORA-BRK-0002', 'disetujui', NULL, 'SORA-SKTM-2026-00002', 'dokumen_hasil/hasil-2-bdf9311f491a.pdf', '{\"tempat_lahir\":\"Magelang\",\"tanggal_lahir\":\"2020-01-01\",\"jenis_kelamin\":\"Laki-laki\",\"agama\":\"Islam\",\"pekerjaan\":\"pelajar\",\"no_kk\":\"1234567812345678\",\"status_perkawinan\":\"Belum Kawin\",\"kewarganegaraan\":\"WNI\",\"jalan\":\"Jl Sendirian\",\"rt\":\"001\",\"rw\":\"002\",\"keperluan_sktm\":\"Pendidikan (beasiswa \\/ bantuan sekolah)\",\"instansi_tujuan\":\"SD Lupa Diri\",\"penghasilan_bulanan\":\"0\",\"jumlah_tanggungan\":\"0\",\"nama\":\"Budi Santoso\",\"nik\":\"3319020202950002\",\"desa\":\"Sora\",\"kecamatan\":\"Kota\",\"kabupaten\":\"XYZ\"}', '2026-12-16 08:21:59', '2026-12-16 09:06:40', '2026-12-16 11:24:19'),
(3, 20, 1, 'SORA-BRK-0003', 'disetujui', NULL, 'SORA-DOM-2026-00003', 'dokumen_hasil/hasil-3-260cff4700da.pdf', '{\"tempat_lahir\":\"kota kudus\",\"tanggal_lahir\":\"1000-01-10\",\"jenis_kelamin\":\"Laki-laki\",\"agama\":\"Islam\",\"pekerjaan\":\"mahasiswa\",\"no_kk\":\"1234567812345678\",\"status_perkawinan\":\"Belum Kawin\",\"kewarganegaraan\":\"WNI\",\"jalan\":\"jl. maju jaya\",\"rt\":\"001\",\"rw\":\"002\",\"keperluan_sktm\":\"Administrasi kependudukan\",\"instansi_tujuan\":\"Apalah\",\"penghasilan_bulanan\":\"0\",\"jumlah_tanggungan\":\"\",\"nama\":\"Siti Aminah\",\"nik\":\"3319036005980003\",\"desa\":\"Sora\",\"kecamatan\":\"Kota\",\"kabupaten\":\"XYZ\"}', '2026-12-16 13:43:49', '2026-12-16 15:12:41', '2026-12-16 15:12:41'),
(4, 29, 2, 'SORA-BRK-0004', 'disetujui', NULL, 'SORA-SKTM-2026-00004', 'dokumen_hasil/hasil-4-88aefe480702.pdf', '{\"tempat_lahir\":\"Kudus\",\"tanggal_lahir\":\"2009-10-10\",\"jenis_kelamin\":\"Laki-laki\",\"agama\":\"Islam\",\"pekerjaan\":\"Mahasiswa\",\"no_kk\":\"1234567891234567\",\"status_perkawinan\":\"Belum Kawin\",\"kewarganegaraan\":\"WNI\",\"jalan\":\"jl. sini\",\"rt\":\"001\",\"rw\":\"002\",\"keperluan_sktm\":\"Pendidikan (beasiswa \\/ bantuan sekolah)\",\"instansi_tujuan\":\"Universitas Sebelas maret\",\"penghasilan_bulanan\":\"1500000\",\"jumlah_tanggungan\":\"3\",\"nama\":\"njan\",\"nik\":\"1122334455667788\",\"desa\":\"Sora\",\"kecamatan\":\"Kota\",\"kabupaten\":\"XYZ\"}', '2026-12-16 15:57:02', '2026-12-16 16:22:56', '2026-12-16 16:22:56');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengajuan_lampiran`
--

CREATE TABLE `pengajuan_lampiran` (
  `id_lampiran` int(10) UNSIGNED NOT NULL,
  `id_pengajuan` int(10) UNSIGNED NOT NULL,
  `nama_dokumen` varchar(60) NOT NULL,
  `nama_file` varchar(255) NOT NULL,
  `path` varchar(255) NOT NULL,
  `tipe_file` varchar(80) NOT NULL,
  `ukuran` int(10) UNSIGNED NOT NULL,
  `waktu_unggah` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `pengajuan_lampiran`
--

INSERT INTO `pengajuan_lampiran` (`id_lampiran`, `id_pengajuan`, `nama_dokumen`, `nama_file`, `path`, `tipe_file`, `ukuran`, `waktu_unggah`) VALUES
(1, 1, 'ktp', 'ktp.png', 'uploads/berkas/pengajuan/1/ktp-add9845747c17eef.png', 'image/png', 69, '2026-12-15 22:35:31'),
(2, 1, 'kk', 'kk.png', 'uploads/berkas/pengajuan/1/kk-7fd39bc3c373ca5a.png', 'image/png', 69, '2026-12-15 22:34:46'),
(3, 2, 'ktp', 'Property 1=Variant2.png', 'uploads/berkas/pengajuan/2/ktp-fe7afce548a99bce.png', 'image/png', 1033365, '2026-12-16 08:21:59'),
(4, 2, 'kk', 'Property 1=Default.png', 'uploads/berkas/pengajuan/2/kk-dd5ebe837daab454.png', 'image/png', 1560008, '2026-12-16 08:21:59'),
(5, 3, 'ktp', 'quality_restoration_20250806143958249.png', 'uploads/berkas/pengajuan/3/ktp-e1c4435e1606f068.png', 'image/png', 332348, '2026-12-16 13:43:49'),
(6, 3, 'kk', 'quality_restoration_20250806143958249.png', 'uploads/berkas/pengajuan/3/kk-43c624057ca2961f.png', 'image/png', 332348, '2026-12-16 13:43:49'),
(7, 4, 'ktp', 'quality_restoration_20250806143958249.png', 'uploads/berkas/pengajuan/4/ktp-64f4db7d5e2791c5.png', 'image/png', 332348, '2026-12-16 16:20:17'),
(8, 4, 'kk', 'quality_restoration_20250806143958249.png', 'uploads/berkas/pengajuan/4/kk-9af2ce999237c93f.png', 'image/png', 332348, '2026-12-16 16:20:17');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengguna`
--

CREATE TABLE `pengguna` (
  `id_pengguna` int(10) UNSIGNED NOT NULL,
  `nik` char(16) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `no_hp` varchar(15) NOT NULL,
  `alamat` text NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','masyarakat') NOT NULL DEFAULT 'masyarakat',
  `status_akun` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `pengguna`
--

INSERT INTO `pengguna` (`id_pengguna`, `nik`, `nama_lengkap`, `email`, `no_hp`, `alamat`, `password_hash`, `role`, `status_akun`, `created_at`) VALUES
(1, '3319010101900001', 'Admin SORA', 'admin@sora.test', '081234567801', 'Kantor Pemerintah Daerah (data simulasi)', '$2y$12$289bNJuLEYY1qv/3R39SkuzzGpG0ajclSP9TmL93M0iUm42hgNocO', 'admin', 'aktif', '2026-12-14 03:39:27'),
(2, '3319020202950002', 'Budi Santoso', 'budi@sora.test', '081234567802', 'Jl. Melati No. 10, Kudus (data simulasi)', '$2y$12$CvDoKYIzcEJ703iOEEriY.yvFcJZfk/EY8PO8NCtXxmNo8kxFzgue', 'masyarakat', 'aktif', '2026-12-14 03:39:27'),
(13, '1234567812345678', 'jihad al qudsi', NULL, '08123456789', 'jl sendirian', '$2y$12$feqQ0FQtxMFAh/LFZrWBKe8h0wnDbvbW1nMastiFrMOzFGhZnWM12', 'masyarakat', 'aktif', '2026-12-14 15:46:17'),
(20, '3319036005980003', 'Siti Aminah', NULL, '081234567803', 'Jl. Kenanga No. 5, Kudus (data simulasi)', '$2y$12$Oc96gUmMaSYDiol5kdNXyu7HeNwwOoyJLzMe/mt/vq9l3yJ2e7/7u', 'masyarakat', 'aktif', '2026-12-14 16:42:48'),
(29, '1122334455667788', 'njan', NULL, '087657676575', 'jl disini', '$2y$12$sp2NuX.JAnA5YECfylLoMOLURczybBLcXuEREm3JUgaV4SeYyrEka', 'masyarakat', 'aktif', '2026-12-16 15:53:27');

-- --------------------------------------------------------

--
-- Struktur dari tabel `persetujuan_berkas`
--

CREATE TABLE `persetujuan_berkas` (
  `id_persetujuan` int(10) UNSIGNED NOT NULL,
  `id_pengajuan` int(10) UNSIGNED NOT NULL,
  `id_admin` int(10) UNSIGNED NOT NULL,
  `keputusan` enum('verifikasi','setuju','tolak','revisi') NOT NULL,
  `catatan` text DEFAULT NULL,
  `tanggal_keputusan` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `persetujuan_berkas`
--

INSERT INTO `persetujuan_berkas` (`id_persetujuan`, `id_pengajuan`, `id_admin`, `keputusan`, `catatan`, `tanggal_keputusan`) VALUES
(7, 2, 1, 'setuju', NULL, '2026-12-16 09:06:12'),
(8, 2, 1, 'setuju', NULL, '2026-12-16 09:06:26'),
(9, 2, 1, 'setuju', NULL, '2026-12-16 09:06:34'),
(10, 2, 1, 'setuju', NULL, '2026-12-16 09:06:40'),
(12, 3, 1, 'setuju', NULL, '2026-12-16 15:12:41'),
(13, 4, 1, 'revisi', 'alamat tidak cocok', '2026-12-16 16:06:57'),
(14, 4, 1, 'verifikasi', NULL, '2026-12-16 16:22:51'),
(15, 4, 1, 'setuju', NULL, '2026-12-16 16:22:56');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tagihan`
--

CREATE TABLE `tagihan` (
  `id_tagihan` int(10) UNSIGNED NOT NULL,
  `id_pengguna` int(10) UNSIGNED DEFAULT NULL,
  `id_modul` int(10) UNSIGNED NOT NULL,
  `dibuat_oleh` int(10) UNSIGNED NOT NULL,
  `nomor_tagihan` varchar(30) NOT NULL,
  `pengenal` varchar(40) NOT NULL,
  `periode` varchar(20) NOT NULL,
  `total_tagihan` decimal(14,2) NOT NULL,
  `jatuh_tempo` date NOT NULL,
  `status` enum('belum_bayar','menunggu','lunas','kedaluwarsa','dibatalkan') NOT NULL DEFAULT 'belum_bayar',
  `data_rinci` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`data_rinci`)),
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `tagihan`
--

INSERT INTO `tagihan` (`id_tagihan`, `id_pengguna`, `id_modul`, `dibuat_oleh`, `nomor_tagihan`, `pengenal`, `periode`, `total_tagihan`, `jatuh_tempo`, `status`, `data_rinci`, `created_at`, `updated_at`) VALUES
(1, 2, 4, 1, 'SORA-TGH-000001', 'K1234AB', '2027', 333800.00, '2027-02-15', 'lunas', '{\"nomor_polisi\":\"K 1234 AB\",\"nama_pemilik\":\"Budi Santoso\",\"merek_tipe\":\"Honda Beat\",\"jenis_kendaraan\":\"Sepeda motor\",\"tahun_pembuatan\":2019,\"nomor_rangka\":\"MH1JM0000KK000001\",\"nomor_mesin\":\"JM00E0000001\",\"tgl_berlaku_stnk\":\"2027-02-15\",\"masa_pajak_mulai\":\"2027-02-15\",\"masa_pajak_akhir\":\"2028-02-15\"}', '2026-12-14 04:19:18', '2026-12-15 19:48:51'),
(2, 20, 4, 1, 'SORA-TGH-000002', 'K5678CD', '2026', 578000.00, '2026-11-30', 'belum_bayar', '{\"nomor_polisi\":\"K 5678 CD\",\"nama_pemilik\":\"Siti Aminah\",\"merek_tipe\":\"Toyota Avanza\",\"jenis_kendaraan\":\"Mobil penumpang\",\"tahun_pembuatan\":2017,\"nomor_rangka\":\"MHKM1BA3JHK000002\",\"nomor_mesin\":\"3SZ0000002\",\"tgl_berlaku_stnk\":\"2026-11-30\",\"masa_pajak_mulai\":\"2026-11-30\",\"masa_pajak_akhir\":\"2027-11-30\"}', '2026-12-14 04:19:18', '2026-12-14 16:42:48'),
(3, 2, 6, 1, 'SORA-TGH-000003', 'TLG20260001', '2026', 280000.00, '2026-12-20', 'lunas', '{\"jenis_tilang\":\"di_tempat\",\"nomor_tilang\":\"TLG-2026-0001\",\"nama_pelanggar\":\"Budi Santoso\",\"nomor_polisi\":\"K 1234 AB\",\"jenis_pelanggaran\":\"Tidak memakai helm standar nasional\",\"pasal\":\"Pasal 291 ayat (1) UU 22\\/2009\",\"lokasi_kejadian\":\"Jl. Jenderal Sudirman, Kudus\",\"tanggal_pelanggaran\":\"2026-12-05\",\"barang_bukti\":\"SIM C\",\"kejaksaan_negeri\":\"Kejaksaan Negeri Kudus\",\"pengambilan\":{\"cara\":\"di_kejaksaan\",\"tanggal\":\"2026-12-15\",\"kejaksaan\":\"Kejaksaan Negeri Kudus\"}}', '2026-12-14 10:59:20', '2026-12-15 19:48:51'),
(4, 20, 6, 1, 'SORA-TGH-000004', 'ETLE20260002', '2026', 500000.00, '2026-12-25', 'lunas', '{\"jenis_tilang\":\"etle\",\"nomor_tilang\":\"ETLE-2026-0002\",\"nama_pelanggar\":\"Siti Aminah\",\"nomor_polisi\":\"K 5678 CD\",\"jenis_pelanggaran\":\"Menerobos lampu lalu lintas merah\",\"pasal\":\"Pasal 287 ayat (2) UU 22\\/2009\",\"lokasi_kejadian\":\"Simpang Tujuh, Kudus\",\"tanggal_pelanggaran\":\"2026-12-10\",\"barang_bukti\":\"STNK\",\"kejaksaan_negeri\":\"Kejaksaan Negeri Kudus\",\"pengambilan\":{\"cara\":\"di_kejaksaan\",\"tanggal\":\"2026-12-14\",\"kejaksaan\":\"Kejaksaan Negeri Kudus\"}}', '2026-12-14 10:59:20', '2026-12-14 16:42:48'),
(5, 2, 1, 1, 'SORA-TGH-000005', '0001234567890', 'Okt-Des 2026', 900000.00, '2026-10-10', 'lunas', '{\"no_kartu\":\"0001234567890\",\"nama_peserta\":\"Budi Santoso\",\"nik_peserta\":\"3319020202950002\",\"kelas_rawat\":\"Kelas II\",\"jumlah_anggota\":3,\"anggota\":[{\"nama\":\"Budi Santoso\",\"hubungan\":\"Kepala keluarga\",\"iuran\":300000},{\"nama\":\"Ani Lestari\",\"hubungan\":\"Istri\\/suami\",\"iuran\":300000},{\"nama\":\"Dimas Santoso\",\"hubungan\":\"Anak\",\"iuran\":300000}]}', '2026-12-14 15:57:50', '2026-12-15 08:46:19'),
(6, 20, 1, 1, 'SORA-TGH-000006', '0009876543210', 'Des 2026', 150000.00, '2026-12-10', 'belum_bayar', '{\"no_kartu\":\"0009876543210\",\"nama_peserta\":\"Siti Aminah\",\"nik_peserta\":\"3319036005980003\",\"kelas_rawat\":\"Kelas I\",\"jumlah_anggota\":1,\"anggota\":[{\"nama\":\"Siti Aminah\",\"hubungan\":\"Kepala keluarga\",\"iuran\":150000}]}', '2026-12-14 15:57:50', '2026-12-14 17:47:36'),
(7, 2, 2, 1, 'SORA-TGH-000020', 'P1001234519001', 'November 2026', 2500000.00, '2026-12-15', 'lunas', '{\"npwpd\":\"P.1.0012345.19.001\",\"nama_usaha\":\"Warung Makan Sederhana\",\"jenis_usaha\":\"Rumah makan\",\"alamat_usaha\":\"Jl. Sunan Kudus No. 12, Kudus\",\"masa_pajak\":\"November 2026\"}', '2026-12-15 09:51:33', '2026-12-15 09:57:01'),
(8, 20, 2, 1, 'SORA-TGH-000021', 'P1002345619002', 'Oktober 2026', 1224000.00, '2026-11-15', 'belum_bayar', '{\"npwpd\":\"P.1.0023456.19.002\",\"nama_usaha\":\"Kedai Kopi Aminah\",\"jenis_usaha\":\"Kafe\",\"alamat_usaha\":\"Jl. Menara No. 5, Kudus\",\"masa_pajak\":\"Oktober 2026\"}', '2026-12-15 09:51:33', '2026-12-15 09:51:33'),
(9, 2, 4, 1, 'SORA-TGH-100001', 'K3001AA', '2027', 342100.00, '2027-02-13', 'belum_bayar', '{\"nomor_polisi\":\"K 3001 AA\",\"nama_pemilik\":\"Budi Santoso\",\"merek_tipe\":\"Honda Beat\",\"jenis_kendaraan\":\"Sepeda motor\",\"tahun_pembuatan\":2016,\"nomor_rangka\":\"MHK0000000100001\",\"nomor_mesin\":\"MES0000100001\",\"tgl_berlaku_stnk\":\"2027-04-14\",\"masa_pajak_mulai\":\"2026-10-16\",\"masa_pajak_akhir\":\"2027-10-11\"}', '2026-12-15 11:51:04', '2026-12-15 11:51:04'),
(10, 2, 4, 1, 'SORA-TGH-100002', 'K3002AB', '2026', 400200.00, '2027-03-15', 'belum_bayar', '{\"nomor_polisi\":\"K 3002 AB\",\"nama_pemilik\":\"Budi Santoso\",\"merek_tipe\":\"Yamaha NMAX\",\"jenis_kendaraan\":\"Mobil penumpang\",\"tahun_pembuatan\":2017,\"nomor_rangka\":\"MHK0000000100002\",\"nomor_mesin\":\"MES0000100002\",\"tgl_berlaku_stnk\":\"2027-04-14\",\"masa_pajak_mulai\":\"2026-10-16\",\"masa_pajak_akhir\":\"2027-10-11\"}', '2026-12-15 11:51:04', '2026-12-15 11:51:04'),
(11, 2, 4, 1, 'SORA-TGH-100003', 'K3003AC', '2027', 483300.00, '2026-08-17', 'lunas', '{\"nomor_polisi\":\"K 3003 AC\",\"nama_pemilik\":\"Budi Santoso\",\"merek_tipe\":\"Toyota Avanza\",\"jenis_kendaraan\":\"Sepeda motor\",\"tahun_pembuatan\":2018,\"nomor_rangka\":\"MHK0000000100003\",\"nomor_mesin\":\"MES0000100003\",\"tgl_berlaku_stnk\":\"2027-04-14\",\"masa_pajak_mulai\":\"2026-10-16\",\"masa_pajak_akhir\":\"2027-10-11\"}', '2026-12-15 11:51:04', '2026-12-15 21:30:43'),
(12, 2, 4, 1, 'SORA-TGH-100004', 'K3004AD', '2026', 516400.00, '2027-05-14', 'belum_bayar', '{\"nomor_polisi\":\"K 3004 AD\",\"nama_pemilik\":\"Budi Santoso\",\"merek_tipe\":\"Daihatsu Xenia\",\"jenis_kendaraan\":\"Mobil penumpang\",\"tahun_pembuatan\":2019,\"nomor_rangka\":\"MHK0000000100004\",\"nomor_mesin\":\"MES0000100004\",\"tgl_berlaku_stnk\":\"2027-04-14\",\"masa_pajak_mulai\":\"2026-10-16\",\"masa_pajak_akhir\":\"2027-10-11\"}', '2026-12-15 11:51:04', '2026-12-15 11:51:04'),
(13, 2, 4, 1, 'SORA-TGH-100005', 'K3005AE', '2027', 574500.00, '2027-01-14', 'belum_bayar', '{\"nomor_polisi\":\"K 3005 AE\",\"nama_pemilik\":\"Budi Santoso\",\"merek_tipe\":\"Suzuki Nex II\",\"jenis_kendaraan\":\"Sepeda motor\",\"tahun_pembuatan\":2020,\"nomor_rangka\":\"MHK0000000100005\",\"nomor_mesin\":\"MES0000100005\",\"tgl_berlaku_stnk\":\"2027-04-14\",\"masa_pajak_mulai\":\"2026-10-16\",\"masa_pajak_akhir\":\"2027-10-11\"}', '2026-12-15 11:51:04', '2026-12-15 11:51:04'),
(14, 2, 4, 1, 'SORA-TGH-100006', 'K3006AF', '2026', 309000.00, '2026-09-16', 'lunas', '{\"nomor_polisi\":\"K 3006 AF\",\"nama_pemilik\":\"Budi Santoso\",\"merek_tipe\":\"Honda Vario\",\"jenis_kendaraan\":\"Mobil penumpang\",\"tahun_pembuatan\":2021,\"nomor_rangka\":\"MHK0000000100006\",\"nomor_mesin\":\"MES0000100006\",\"tgl_berlaku_stnk\":\"2027-04-14\",\"masa_pajak_mulai\":\"2026-10-16\",\"masa_pajak_akhir\":\"2027-10-11\"}', '2026-12-15 11:51:04', '2026-12-16 15:00:34'),
(15, 2, 4, 1, 'SORA-TGH-100007', 'K3007AG', '2027', 342100.00, '2027-03-15', 'belum_bayar', '{\"nomor_polisi\":\"K 3007 AG\",\"nama_pemilik\":\"Budi Santoso\",\"merek_tipe\":\"Honda Beat\",\"jenis_kendaraan\":\"Sepeda motor\",\"tahun_pembuatan\":2022,\"nomor_rangka\":\"MHK0000000100007\",\"nomor_mesin\":\"MES0000100007\",\"tgl_berlaku_stnk\":\"2027-04-14\",\"masa_pajak_mulai\":\"2026-10-16\",\"masa_pajak_akhir\":\"2027-10-11\"}', '2026-12-15 11:51:04', '2026-12-15 11:51:04'),
(16, 2, 4, 1, 'SORA-TGH-100008', 'K3008AH', '2026', 400200.00, '2027-04-14', 'belum_bayar', '{\"nomor_polisi\":\"K 3008 AH\",\"nama_pemilik\":\"Budi Santoso\",\"merek_tipe\":\"Yamaha NMAX\",\"jenis_kendaraan\":\"Mobil penumpang\",\"tahun_pembuatan\":2023,\"nomor_rangka\":\"MHK0000000100008\",\"nomor_mesin\":\"MES0000100008\",\"tgl_berlaku_stnk\":\"2027-04-14\",\"masa_pajak_mulai\":\"2026-10-16\",\"masa_pajak_akhir\":\"2027-10-11\"}', '2026-12-15 11:51:04', '2026-12-15 11:51:04'),
(17, 2, 4, 1, 'SORA-TGH-100009', 'K3009AI', '2027', 483300.00, '2026-10-16', 'belum_bayar', '{\"nomor_polisi\":\"K 3009 AI\",\"nama_pemilik\":\"Budi Santoso\",\"merek_tipe\":\"Toyota Avanza\",\"jenis_kendaraan\":\"Sepeda motor\",\"tahun_pembuatan\":2015,\"nomor_rangka\":\"MHK0000000100009\",\"nomor_mesin\":\"MES0000100009\",\"tgl_berlaku_stnk\":\"2027-04-14\",\"masa_pajak_mulai\":\"2026-10-16\",\"masa_pajak_akhir\":\"2027-10-11\"}', '2026-12-15 11:51:04', '2026-12-15 11:51:04'),
(18, 2, 4, 1, 'SORA-TGH-100010', 'K3010AJ', '2026', 516400.00, '2027-01-14', 'belum_bayar', '{\"nomor_polisi\":\"K 3010 AJ\",\"nama_pemilik\":\"Budi Santoso\",\"merek_tipe\":\"Daihatsu Xenia\",\"jenis_kendaraan\":\"Mobil penumpang\",\"tahun_pembuatan\":2016,\"nomor_rangka\":\"MHK0000000100010\",\"nomor_mesin\":\"MES0000100010\",\"tgl_berlaku_stnk\":\"2027-04-14\",\"masa_pajak_mulai\":\"2026-10-16\",\"masa_pajak_akhir\":\"2027-10-11\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(19, 2, 4, 1, 'SORA-TGH-100011', 'K3011AK', '2027', 574500.00, '2027-02-13', 'belum_bayar', '{\"nomor_polisi\":\"K 3011 AK\",\"nama_pemilik\":\"Budi Santoso\",\"merek_tipe\":\"Suzuki Nex II\",\"jenis_kendaraan\":\"Sepeda motor\",\"tahun_pembuatan\":2017,\"nomor_rangka\":\"MHK0000000100011\",\"nomor_mesin\":\"MES0000100011\",\"tgl_berlaku_stnk\":\"2027-04-14\",\"masa_pajak_mulai\":\"2026-10-16\",\"masa_pajak_akhir\":\"2027-10-11\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(20, 2, 4, 1, 'SORA-TGH-100012', 'K3012AL', '2026', 309000.00, '2026-11-15', 'lunas', '{\"nomor_polisi\":\"K 3012 AL\",\"nama_pemilik\":\"Budi Santoso\",\"merek_tipe\":\"Honda Vario\",\"jenis_kendaraan\":\"Mobil penumpang\",\"tahun_pembuatan\":2018,\"nomor_rangka\":\"MHK0000000100012\",\"nomor_mesin\":\"MES0000100012\",\"tgl_berlaku_stnk\":\"2027-04-14\",\"masa_pajak_mulai\":\"2026-10-16\",\"masa_pajak_akhir\":\"2027-10-11\"}', '2026-12-15 11:51:05', '2026-12-15 19:48:51'),
(21, 2, 6, 1, 'SORA-TGH-100013', 'TLG202600501', '2026', 230000.00, '2027-01-04', 'belum_bayar', '{\"jenis_tilang\":\"di_tempat\",\"nomor_tilang\":\"TLG-2026-00501\",\"nama_pelanggar\":\"Budi Santoso\",\"nomor_polisi\":\"K 4001 BC\",\"jenis_pelanggaran\":\"Tidak memakai helm standar nasional\",\"pasal\":\"Pasal 291 ayat (1) UU 22\\/2009\",\"lokasi_kejadian\":\"Jl. Jenderal Sudirman No. 1, Kudus\",\"tanggal_pelanggaran\":\"2026-12-13\",\"barang_bukti\":\"SIM C\",\"kejaksaan_negeri\":\"Kejaksaan Negeri Kudus\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(22, 2, 6, 1, 'SORA-TGH-100014', 'ETLE202600502', '2026', 250000.00, '2027-01-04', 'belum_bayar', '{\"jenis_tilang\":\"etle\",\"nomor_tilang\":\"ETLE-2026-00502\",\"nama_pelanggar\":\"Budi Santoso\",\"nomor_polisi\":\"K 4002 CD\",\"jenis_pelanggaran\":\"Menerobos lampu lalu lintas merah\",\"pasal\":\"Pasal 287 ayat (2) UU 22\\/2009\",\"lokasi_kejadian\":\"Jl. Jenderal Sudirman No. 2, Kudus\",\"tanggal_pelanggaran\":\"2026-12-12\",\"barang_bukti\":\"STNK\",\"kejaksaan_negeri\":\"Kejaksaan Negeri Kudus\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(23, 2, 6, 1, 'SORA-TGH-100015', 'TLG202600503', '2026', 330000.00, '2027-01-04', 'belum_bayar', '{\"jenis_tilang\":\"di_tempat\",\"nomor_tilang\":\"TLG-2026-00503\",\"nama_pelanggar\":\"Budi Santoso\",\"nomor_polisi\":\"K 4003 DE\",\"jenis_pelanggaran\":\"Tidak memakai helm standar nasional\",\"pasal\":\"Pasal 291 ayat (1) UU 22\\/2009\",\"lokasi_kejadian\":\"Jl. Jenderal Sudirman No. 3, Kudus\",\"tanggal_pelanggaran\":\"2026-12-11\",\"barang_bukti\":\"SIM C\",\"kejaksaan_negeri\":\"Kejaksaan Negeri Kudus\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(24, 2, 6, 1, 'SORA-TGH-100016', 'ETLE202600504', '2026', 350000.00, '2026-12-05', 'belum_bayar', '{\"jenis_tilang\":\"etle\",\"nomor_tilang\":\"ETLE-2026-00504\",\"nama_pelanggar\":\"Budi Santoso\",\"nomor_polisi\":\"K 4004 EF\",\"jenis_pelanggaran\":\"Menerobos lampu lalu lintas merah\",\"pasal\":\"Pasal 287 ayat (2) UU 22\\/2009\",\"lokasi_kejadian\":\"Jl. Jenderal Sudirman No. 4, Kudus\",\"tanggal_pelanggaran\":\"2026-12-10\",\"barang_bukti\":\"STNK\",\"kejaksaan_negeri\":\"Kejaksaan Negeri Kudus\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(25, 2, 6, 1, 'SORA-TGH-100017', 'TLG202600505', '2026', 430000.00, '2027-01-04', 'belum_bayar', '{\"jenis_tilang\":\"di_tempat\",\"nomor_tilang\":\"TLG-2026-00505\",\"nama_pelanggar\":\"Budi Santoso\",\"nomor_polisi\":\"K 4005 FG\",\"jenis_pelanggaran\":\"Tidak memakai helm standar nasional\",\"pasal\":\"Pasal 291 ayat (1) UU 22\\/2009\",\"lokasi_kejadian\":\"Jl. Jenderal Sudirman No. 5, Kudus\",\"tanggal_pelanggaran\":\"2026-12-09\",\"barang_bukti\":\"SIM C\",\"kejaksaan_negeri\":\"Kejaksaan Negeri Kudus\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(26, 2, 6, 1, 'SORA-TGH-100018', 'ETLE202600506', '2026', 450000.00, '2027-01-04', 'belum_bayar', '{\"jenis_tilang\":\"etle\",\"nomor_tilang\":\"ETLE-2026-00506\",\"nama_pelanggar\":\"Budi Santoso\",\"nomor_polisi\":\"K 4006 GH\",\"jenis_pelanggaran\":\"Menerobos lampu lalu lintas merah\",\"pasal\":\"Pasal 287 ayat (2) UU 22\\/2009\",\"lokasi_kejadian\":\"Jl. Jenderal Sudirman No. 6, Kudus\",\"tanggal_pelanggaran\":\"2026-12-08\",\"barang_bukti\":\"STNK\",\"kejaksaan_negeri\":\"Kejaksaan Negeri Kudus\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(27, 2, 6, 1, 'SORA-TGH-100019', 'TLG202600507', '2026', 180000.00, '2027-01-04', 'belum_bayar', '{\"jenis_tilang\":\"di_tempat\",\"nomor_tilang\":\"TLG-2026-00507\",\"nama_pelanggar\":\"Budi Santoso\",\"nomor_polisi\":\"K 4007 HI\",\"jenis_pelanggaran\":\"Tidak memakai helm standar nasional\",\"pasal\":\"Pasal 291 ayat (1) UU 22\\/2009\",\"lokasi_kejadian\":\"Jl. Jenderal Sudirman No. 7, Kudus\",\"tanggal_pelanggaran\":\"2026-12-07\",\"barang_bukti\":\"SIM C\",\"kejaksaan_negeri\":\"Kejaksaan Negeri Kudus\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(28, 2, 6, 1, 'SORA-TGH-100020', 'ETLE202600508', '2026', 200000.00, '2026-12-05', 'belum_bayar', '{\"jenis_tilang\":\"etle\",\"nomor_tilang\":\"ETLE-2026-00508\",\"nama_pelanggar\":\"Budi Santoso\",\"nomor_polisi\":\"K 4008 IJ\",\"jenis_pelanggaran\":\"Menerobos lampu lalu lintas merah\",\"pasal\":\"Pasal 287 ayat (2) UU 22\\/2009\",\"lokasi_kejadian\":\"Jl. Jenderal Sudirman No. 8, Kudus\",\"tanggal_pelanggaran\":\"2026-12-06\",\"barang_bukti\":\"STNK\",\"kejaksaan_negeri\":\"Kejaksaan Negeri Kudus\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(29, 2, 6, 1, 'SORA-TGH-100021', 'TLG202600509', '2026', 280000.00, '2027-01-04', 'belum_bayar', '{\"jenis_tilang\":\"di_tempat\",\"nomor_tilang\":\"TLG-2026-00509\",\"nama_pelanggar\":\"Budi Santoso\",\"nomor_polisi\":\"K 4009 JK\",\"jenis_pelanggaran\":\"Tidak memakai helm standar nasional\",\"pasal\":\"Pasal 291 ayat (1) UU 22\\/2009\",\"lokasi_kejadian\":\"Jl. Jenderal Sudirman No. 9, Kudus\",\"tanggal_pelanggaran\":\"2026-12-05\",\"barang_bukti\":\"SIM C\",\"kejaksaan_negeri\":\"Kejaksaan Negeri Kudus\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(30, 2, 6, 1, 'SORA-TGH-100022', 'ETLE202600510', '2026', 300000.00, '2027-01-04', 'belum_bayar', '{\"jenis_tilang\":\"etle\",\"nomor_tilang\":\"ETLE-2026-00510\",\"nama_pelanggar\":\"Budi Santoso\",\"nomor_polisi\":\"K 4010 KL\",\"jenis_pelanggaran\":\"Menerobos lampu lalu lintas merah\",\"pasal\":\"Pasal 287 ayat (2) UU 22\\/2009\",\"lokasi_kejadian\":\"Jl. Jenderal Sudirman No. 10, Kudus\",\"tanggal_pelanggaran\":\"2026-12-04\",\"barang_bukti\":\"STNK\",\"kejaksaan_negeri\":\"Kejaksaan Negeri Kudus\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(31, 2, 6, 1, 'SORA-TGH-100023', 'TLG202600511', '2026', 380000.00, '2027-01-04', 'belum_bayar', '{\"jenis_tilang\":\"di_tempat\",\"nomor_tilang\":\"TLG-2026-00511\",\"nama_pelanggar\":\"Budi Santoso\",\"nomor_polisi\":\"K 4011 LM\",\"jenis_pelanggaran\":\"Tidak memakai helm standar nasional\",\"pasal\":\"Pasal 291 ayat (1) UU 22\\/2009\",\"lokasi_kejadian\":\"Jl. Jenderal Sudirman No. 11, Kudus\",\"tanggal_pelanggaran\":\"2026-12-03\",\"barang_bukti\":\"SIM C\",\"kejaksaan_negeri\":\"Kejaksaan Negeri Kudus\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(32, 2, 6, 1, 'SORA-TGH-100024', 'ETLE202600512', '2026', 400000.00, '2026-12-05', 'belum_bayar', '{\"jenis_tilang\":\"etle\",\"nomor_tilang\":\"ETLE-2026-00512\",\"nama_pelanggar\":\"Budi Santoso\",\"nomor_polisi\":\"K 4012 MN\",\"jenis_pelanggaran\":\"Menerobos lampu lalu lintas merah\",\"pasal\":\"Pasal 287 ayat (2) UU 22\\/2009\",\"lokasi_kejadian\":\"Jl. Jenderal Sudirman No. 12, Kudus\",\"tanggal_pelanggaran\":\"2026-12-02\",\"barang_bukti\":\"STNK\",\"kejaksaan_negeri\":\"Kejaksaan Negeri Kudus\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(33, 2, 1, 1, 'SORA-TGH-100025', '0002100000001', 'Okt-Des 2026', 600000.00, '2027-01-09', 'belum_bayar', '{\"no_kartu\":\"0002100000001\",\"nama_peserta\":\"Budi Santoso\",\"nik_peserta\":\"3319020202950002\",\"kelas_rawat\":\"Kelas II\",\"jumlah_anggota\":2,\"anggota\":[{\"nama\":\"Budi Santoso\",\"hubungan\":\"Kepala keluarga\",\"iuran\":300000},{\"nama\":\"Budi Keluarga\",\"hubungan\":\"Istri\\/suami\",\"iuran\":300000}]}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(34, 2, 1, 1, 'SORA-TGH-100026', '0002100000002', 'Okt-Des 2026', 900000.00, '2027-01-09', 'belum_bayar', '{\"no_kartu\":\"0002100000002\",\"nama_peserta\":\"Budi Santoso\",\"nik_peserta\":\"3319020202950002\",\"kelas_rawat\":\"Kelas I\",\"jumlah_anggota\":2,\"anggota\":[{\"nama\":\"Budi Santoso\",\"hubungan\":\"Kepala keluarga\",\"iuran\":450000},{\"nama\":\"Budi Keluarga\",\"hubungan\":\"Istri\\/suami\",\"iuran\":450000}]}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(35, 2, 1, 1, 'SORA-TGH-100027', '0002100000003', 'Okt-Des 2026', 600000.00, '2026-11-25', 'lunas', '{\"no_kartu\":\"0002100000003\",\"nama_peserta\":\"Budi Santoso\",\"nik_peserta\":\"3319020202950002\",\"kelas_rawat\":\"Kelas II\",\"jumlah_anggota\":2,\"anggota\":[{\"nama\":\"Budi Santoso\",\"hubungan\":\"Kepala keluarga\",\"iuran\":300000},{\"nama\":\"Budi Keluarga\",\"hubungan\":\"Istri\\/suami\",\"iuran\":300000}]}', '2026-12-15 11:51:05', '2026-12-15 19:48:52'),
(36, 2, 1, 1, 'SORA-TGH-100028', '0002100000004', 'Okt-Des 2026', 900000.00, '2027-01-09', 'belum_bayar', '{\"no_kartu\":\"0002100000004\",\"nama_peserta\":\"Budi Santoso\",\"nik_peserta\":\"3319020202950002\",\"kelas_rawat\":\"Kelas I\",\"jumlah_anggota\":2,\"anggota\":[{\"nama\":\"Budi Santoso\",\"hubungan\":\"Kepala keluarga\",\"iuran\":450000},{\"nama\":\"Budi Keluarga\",\"hubungan\":\"Istri\\/suami\",\"iuran\":450000}]}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(37, 2, 1, 1, 'SORA-TGH-100029', '0002100000005', 'Okt-Des 2026', 600000.00, '2027-01-09', 'belum_bayar', '{\"no_kartu\":\"0002100000005\",\"nama_peserta\":\"Budi Santoso\",\"nik_peserta\":\"3319020202950002\",\"kelas_rawat\":\"Kelas II\",\"jumlah_anggota\":2,\"anggota\":[{\"nama\":\"Budi Santoso\",\"hubungan\":\"Kepala keluarga\",\"iuran\":300000},{\"nama\":\"Budi Keluarga\",\"hubungan\":\"Istri\\/suami\",\"iuran\":300000}]}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(38, 2, 1, 1, 'SORA-TGH-100030', '0002100000006', 'Okt-Des 2026', 900000.00, '2026-11-25', 'belum_bayar', '{\"no_kartu\":\"0002100000006\",\"nama_peserta\":\"Budi Santoso\",\"nik_peserta\":\"3319020202950002\",\"kelas_rawat\":\"Kelas I\",\"jumlah_anggota\":2,\"anggota\":[{\"nama\":\"Budi Santoso\",\"hubungan\":\"Kepala keluarga\",\"iuran\":450000},{\"nama\":\"Budi Keluarga\",\"hubungan\":\"Istri\\/suami\",\"iuran\":450000}]}', '2026-12-15 11:51:05', '2026-12-15 20:08:35'),
(39, 2, 1, 1, 'SORA-TGH-100031', '0002100000007', 'Okt-Des 2026', 600000.00, '2027-01-09', 'belum_bayar', '{\"no_kartu\":\"0002100000007\",\"nama_peserta\":\"Budi Santoso\",\"nik_peserta\":\"3319020202950002\",\"kelas_rawat\":\"Kelas II\",\"jumlah_anggota\":2,\"anggota\":[{\"nama\":\"Budi Santoso\",\"hubungan\":\"Kepala keluarga\",\"iuran\":300000},{\"nama\":\"Budi Keluarga\",\"hubungan\":\"Istri\\/suami\",\"iuran\":300000}]}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(40, 2, 1, 1, 'SORA-TGH-100032', '0002100000008', 'Okt-Des 2026', 900000.00, '2027-01-09', 'belum_bayar', '{\"no_kartu\":\"0002100000008\",\"nama_peserta\":\"Budi Santoso\",\"nik_peserta\":\"3319020202950002\",\"kelas_rawat\":\"Kelas I\",\"jumlah_anggota\":2,\"anggota\":[{\"nama\":\"Budi Santoso\",\"hubungan\":\"Kepala keluarga\",\"iuran\":450000},{\"nama\":\"Budi Keluarga\",\"hubungan\":\"Istri\\/suami\",\"iuran\":450000}]}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(41, 2, 1, 1, 'SORA-TGH-100033', '0002100000009', 'Okt-Des 2026', 600000.00, '2026-11-25', 'lunas', '{\"no_kartu\":\"0002100000009\",\"nama_peserta\":\"Budi Santoso\",\"nik_peserta\":\"3319020202950002\",\"kelas_rawat\":\"Kelas II\",\"jumlah_anggota\":2,\"anggota\":[{\"nama\":\"Budi Santoso\",\"hubungan\":\"Kepala keluarga\",\"iuran\":300000},{\"nama\":\"Budi Keluarga\",\"hubungan\":\"Istri\\/suami\",\"iuran\":300000}]}', '2026-12-15 11:51:05', '2026-12-15 20:07:26'),
(42, 2, 1, 1, 'SORA-TGH-100034', '0002100000010', 'Okt-Des 2026', 900000.00, '2027-01-09', 'belum_bayar', '{\"no_kartu\":\"0002100000010\",\"nama_peserta\":\"Budi Santoso\",\"nik_peserta\":\"3319020202950002\",\"kelas_rawat\":\"Kelas I\",\"jumlah_anggota\":2,\"anggota\":[{\"nama\":\"Budi Santoso\",\"hubungan\":\"Kepala keluarga\",\"iuran\":450000},{\"nama\":\"Budi Keluarga\",\"hubungan\":\"Istri\\/suami\",\"iuran\":450000}]}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(43, 2, 1, 1, 'SORA-TGH-100035', '0002100000011', 'Okt-Des 2026', 600000.00, '2027-01-09', 'belum_bayar', '{\"no_kartu\":\"0002100000011\",\"nama_peserta\":\"Budi Santoso\",\"nik_peserta\":\"3319020202950002\",\"kelas_rawat\":\"Kelas II\",\"jumlah_anggota\":2,\"anggota\":[{\"nama\":\"Budi Santoso\",\"hubungan\":\"Kepala keluarga\",\"iuran\":300000},{\"nama\":\"Budi Keluarga\",\"hubungan\":\"Istri\\/suami\",\"iuran\":300000}]}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(44, 2, 1, 1, 'SORA-TGH-100036', '0002100000012', 'Okt-Des 2026', 900000.00, '2026-11-25', 'lunas', '{\"no_kartu\":\"0002100000012\",\"nama_peserta\":\"Budi Santoso\",\"nik_peserta\":\"3319020202950002\",\"kelas_rawat\":\"Kelas I\",\"jumlah_anggota\":2,\"anggota\":[{\"nama\":\"Budi Santoso\",\"hubungan\":\"Kepala keluarga\",\"iuran\":450000},{\"nama\":\"Budi Keluarga\",\"hubungan\":\"Istri\\/suami\",\"iuran\":450000}]}', '2026-12-15 11:51:05', '2026-12-15 19:48:51'),
(45, 2, 2, 1, 'SORA-TGH-100037', 'P1700000119001', 'November 2026', 1000000.00, '2027-01-14', 'belum_bayar', '{\"npwpd\":\"P.1.7000001.19.001\",\"nama_usaha\":\"Warung Makan Bu Sari Budi\",\"jenis_usaha\":\"Rumah makan\",\"alamat_usaha\":\"Jl. Pajak No. 1, Kudus\",\"masa_pajak\":\"November 2026\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(46, 2, 2, 1, 'SORA-TGH-100038', 'P1700000219002', 'November 2026', 1200000.00, '2027-01-14', 'belum_bayar', '{\"npwpd\":\"P.1.7000002.19.002\",\"nama_usaha\":\"Kedai Kopi Pagi Budi\",\"jenis_usaha\":\"Kafe\",\"alamat_usaha\":\"Jl. Pajak No. 2, Kudus\",\"masa_pajak\":\"November 2026\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(47, 2, 2, 1, 'SORA-TGH-100039', 'P1700000319003', 'November 2026', 1400000.00, '2027-01-14', 'belum_bayar', '{\"npwpd\":\"P.1.7000003.19.003\",\"nama_usaha\":\"Rumah Makan Padang Sederhana Budi\",\"jenis_usaha\":\"Rumah makan\",\"alamat_usaha\":\"Jl. Pajak No. 3, Kudus\",\"masa_pajak\":\"November 2026\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(48, 2, 2, 1, 'SORA-TGH-100040', 'P1700000419004', 'November 2026', 1632000.00, '2026-11-30', 'belum_bayar', '{\"npwpd\":\"P.1.7000004.19.004\",\"nama_usaha\":\"Bakso & Mie Ayam Budi\",\"jenis_usaha\":\"Kafe\",\"alamat_usaha\":\"Jl. Pajak No. 4, Kudus\",\"masa_pajak\":\"November 2026\"}', '2026-12-15 11:51:05', '2026-12-15 13:19:07'),
(49, 2, 2, 1, 'SORA-TGH-100041', 'P1700000519005', 'November 2026', 1800000.00, '2027-01-14', 'belum_bayar', '{\"npwpd\":\"P.1.7000005.19.005\",\"nama_usaha\":\"Katering Rumahan Budi\",\"jenis_usaha\":\"Rumah makan\",\"alamat_usaha\":\"Jl. Pajak No. 5, Kudus\",\"masa_pajak\":\"November 2026\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(50, 2, 2, 1, 'SORA-TGH-100042', 'P1700000619006', 'November 2026', 2000000.00, '2027-01-14', 'belum_bayar', '{\"npwpd\":\"P.1.7000006.19.006\",\"nama_usaha\":\"Toko Oleh-Oleh Budi\",\"jenis_usaha\":\"Kafe\",\"alamat_usaha\":\"Jl. Pajak No. 6, Kudus\",\"masa_pajak\":\"November 2026\"}', '2026-12-15 11:51:05', '2026-12-15 13:25:30'),
(51, 2, 2, 1, 'SORA-TGH-100043', 'P1700000719007', 'November 2026', 2200000.00, '2027-01-14', 'belum_bayar', '{\"npwpd\":\"P.1.7000007.19.007\",\"nama_usaha\":\"Warung Makan Bu Sari Budi\",\"jenis_usaha\":\"Rumah makan\",\"alamat_usaha\":\"Jl. Pajak No. 7, Kudus\",\"masa_pajak\":\"November 2026\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(52, 2, 2, 1, 'SORA-TGH-100044', 'P1700000819008', 'November 2026', 816000.00, '2026-11-30', 'belum_bayar', '{\"npwpd\":\"P.1.7000008.19.008\",\"nama_usaha\":\"Kedai Kopi Pagi Budi\",\"jenis_usaha\":\"Kafe\",\"alamat_usaha\":\"Jl. Pajak No. 8, Kudus\",\"masa_pajak\":\"November 2026\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(53, 2, 2, 1, 'SORA-TGH-100045', 'P1700000919009', 'November 2026', 1000000.00, '2027-01-14', 'belum_bayar', '{\"npwpd\":\"P.1.7000009.19.009\",\"nama_usaha\":\"Rumah Makan Padang Sederhana Budi\",\"jenis_usaha\":\"Rumah makan\",\"alamat_usaha\":\"Jl. Pajak No. 9, Kudus\",\"masa_pajak\":\"November 2026\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(54, 2, 2, 1, 'SORA-TGH-100046', 'P1700001019010', 'November 2026', 1200000.00, '2027-01-14', 'belum_bayar', '{\"npwpd\":\"P.1.7000010.19.010\",\"nama_usaha\":\"Bakso & Mie Ayam Budi\",\"jenis_usaha\":\"Kafe\",\"alamat_usaha\":\"Jl. Pajak No. 10, Kudus\",\"masa_pajak\":\"November 2026\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(55, 2, 2, 1, 'SORA-TGH-100047', 'P1700001119011', 'November 2026', 1400000.00, '2027-01-14', 'belum_bayar', '{\"npwpd\":\"P.1.7000011.19.011\",\"nama_usaha\":\"Katering Rumahan Budi\",\"jenis_usaha\":\"Rumah makan\",\"alamat_usaha\":\"Jl. Pajak No. 11, Kudus\",\"masa_pajak\":\"November 2026\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(56, 2, 2, 1, 'SORA-TGH-100048', 'P1700001219012', 'November 2026', 1632000.00, '2026-11-30', 'lunas', '{\"npwpd\":\"P.1.7000012.19.012\",\"nama_usaha\":\"Toko Oleh-Oleh Budi\",\"jenis_usaha\":\"Kafe\",\"alamat_usaha\":\"Jl. Pajak No. 12, Kudus\",\"masa_pajak\":\"November 2026\"}', '2026-12-15 11:51:05', '2026-12-15 20:09:59'),
(57, 20, 4, 1, 'SORA-TGH-100049', 'K3001AA', '2027', 342100.00, '2027-02-13', 'belum_bayar', '{\"nomor_polisi\":\"K 3001 AA\",\"nama_pemilik\":\"Siti Aminah\",\"merek_tipe\":\"Honda Beat\",\"jenis_kendaraan\":\"Sepeda motor\",\"tahun_pembuatan\":2016,\"nomor_rangka\":\"MHK0000000100049\",\"nomor_mesin\":\"MES0000100049\",\"tgl_berlaku_stnk\":\"2027-04-14\",\"masa_pajak_mulai\":\"2026-10-16\",\"masa_pajak_akhir\":\"2027-10-11\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(58, 20, 4, 1, 'SORA-TGH-100050', 'K3002AB', '2026', 400200.00, '2027-03-15', 'belum_bayar', '{\"nomor_polisi\":\"K 3002 AB\",\"nama_pemilik\":\"Siti Aminah\",\"merek_tipe\":\"Yamaha NMAX\",\"jenis_kendaraan\":\"Mobil penumpang\",\"tahun_pembuatan\":2017,\"nomor_rangka\":\"MHK0000000100050\",\"nomor_mesin\":\"MES0000100050\",\"tgl_berlaku_stnk\":\"2027-04-14\",\"masa_pajak_mulai\":\"2026-10-16\",\"masa_pajak_akhir\":\"2027-10-11\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(59, 20, 4, 1, 'SORA-TGH-100051', 'K3003AC', '2027', 483300.00, '2026-08-17', 'belum_bayar', '{\"nomor_polisi\":\"K 3003 AC\",\"nama_pemilik\":\"Siti Aminah\",\"merek_tipe\":\"Toyota Avanza\",\"jenis_kendaraan\":\"Sepeda motor\",\"tahun_pembuatan\":2018,\"nomor_rangka\":\"MHK0000000100051\",\"nomor_mesin\":\"MES0000100051\",\"tgl_berlaku_stnk\":\"2027-04-14\",\"masa_pajak_mulai\":\"2026-10-16\",\"masa_pajak_akhir\":\"2027-10-11\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(60, 20, 4, 1, 'SORA-TGH-100052', 'K3004AD', '2026', 516400.00, '2027-05-14', 'belum_bayar', '{\"nomor_polisi\":\"K 3004 AD\",\"nama_pemilik\":\"Siti Aminah\",\"merek_tipe\":\"Daihatsu Xenia\",\"jenis_kendaraan\":\"Mobil penumpang\",\"tahun_pembuatan\":2019,\"nomor_rangka\":\"MHK0000000100052\",\"nomor_mesin\":\"MES0000100052\",\"tgl_berlaku_stnk\":\"2027-04-14\",\"masa_pajak_mulai\":\"2026-10-16\",\"masa_pajak_akhir\":\"2027-10-11\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(61, 20, 4, 1, 'SORA-TGH-100053', 'K3005AE', '2027', 574500.00, '2027-01-14', 'belum_bayar', '{\"nomor_polisi\":\"K 3005 AE\",\"nama_pemilik\":\"Siti Aminah\",\"merek_tipe\":\"Suzuki Nex II\",\"jenis_kendaraan\":\"Sepeda motor\",\"tahun_pembuatan\":2020,\"nomor_rangka\":\"MHK0000000100053\",\"nomor_mesin\":\"MES0000100053\",\"tgl_berlaku_stnk\":\"2027-04-14\",\"masa_pajak_mulai\":\"2026-10-16\",\"masa_pajak_akhir\":\"2027-10-11\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(62, 20, 4, 1, 'SORA-TGH-100054', 'K3006AF', '2026', 309000.00, '2026-09-16', 'belum_bayar', '{\"nomor_polisi\":\"K 3006 AF\",\"nama_pemilik\":\"Siti Aminah\",\"merek_tipe\":\"Honda Vario\",\"jenis_kendaraan\":\"Mobil penumpang\",\"tahun_pembuatan\":2021,\"nomor_rangka\":\"MHK0000000100054\",\"nomor_mesin\":\"MES0000100054\",\"tgl_berlaku_stnk\":\"2027-04-14\",\"masa_pajak_mulai\":\"2026-10-16\",\"masa_pajak_akhir\":\"2027-10-11\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(63, 20, 4, 1, 'SORA-TGH-100055', 'K3007AG', '2027', 342100.00, '2027-03-15', 'belum_bayar', '{\"nomor_polisi\":\"K 3007 AG\",\"nama_pemilik\":\"Siti Aminah\",\"merek_tipe\":\"Honda Beat\",\"jenis_kendaraan\":\"Sepeda motor\",\"tahun_pembuatan\":2022,\"nomor_rangka\":\"MHK0000000100055\",\"nomor_mesin\":\"MES0000100055\",\"tgl_berlaku_stnk\":\"2027-04-14\",\"masa_pajak_mulai\":\"2026-10-16\",\"masa_pajak_akhir\":\"2027-10-11\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(64, 20, 4, 1, 'SORA-TGH-100056', 'K3008AH', '2026', 400200.00, '2027-04-14', 'belum_bayar', '{\"nomor_polisi\":\"K 3008 AH\",\"nama_pemilik\":\"Siti Aminah\",\"merek_tipe\":\"Yamaha NMAX\",\"jenis_kendaraan\":\"Mobil penumpang\",\"tahun_pembuatan\":2023,\"nomor_rangka\":\"MHK0000000100056\",\"nomor_mesin\":\"MES0000100056\",\"tgl_berlaku_stnk\":\"2027-04-14\",\"masa_pajak_mulai\":\"2026-10-16\",\"masa_pajak_akhir\":\"2027-10-11\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(65, 20, 4, 1, 'SORA-TGH-100057', 'K3009AI', '2027', 483300.00, '2026-10-16', 'belum_bayar', '{\"nomor_polisi\":\"K 3009 AI\",\"nama_pemilik\":\"Siti Aminah\",\"merek_tipe\":\"Toyota Avanza\",\"jenis_kendaraan\":\"Sepeda motor\",\"tahun_pembuatan\":2015,\"nomor_rangka\":\"MHK0000000100057\",\"nomor_mesin\":\"MES0000100057\",\"tgl_berlaku_stnk\":\"2027-04-14\",\"masa_pajak_mulai\":\"2026-10-16\",\"masa_pajak_akhir\":\"2027-10-11\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(66, 20, 4, 1, 'SORA-TGH-100058', 'K3010AJ', '2026', 516400.00, '2027-01-14', 'belum_bayar', '{\"nomor_polisi\":\"K 3010 AJ\",\"nama_pemilik\":\"Siti Aminah\",\"merek_tipe\":\"Daihatsu Xenia\",\"jenis_kendaraan\":\"Mobil penumpang\",\"tahun_pembuatan\":2016,\"nomor_rangka\":\"MHK0000000100058\",\"nomor_mesin\":\"MES0000100058\",\"tgl_berlaku_stnk\":\"2027-04-14\",\"masa_pajak_mulai\":\"2026-10-16\",\"masa_pajak_akhir\":\"2027-10-11\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(67, 20, 4, 1, 'SORA-TGH-100059', 'K3011AK', '2027', 574500.00, '2027-02-13', 'belum_bayar', '{\"nomor_polisi\":\"K 3011 AK\",\"nama_pemilik\":\"Siti Aminah\",\"merek_tipe\":\"Suzuki Nex II\",\"jenis_kendaraan\":\"Sepeda motor\",\"tahun_pembuatan\":2017,\"nomor_rangka\":\"MHK0000000100059\",\"nomor_mesin\":\"MES0000100059\",\"tgl_berlaku_stnk\":\"2027-04-14\",\"masa_pajak_mulai\":\"2026-10-16\",\"masa_pajak_akhir\":\"2027-10-11\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(68, 20, 4, 1, 'SORA-TGH-100060', 'K3012AL', '2026', 309000.00, '2026-11-15', 'belum_bayar', '{\"nomor_polisi\":\"K 3012 AL\",\"nama_pemilik\":\"Siti Aminah\",\"merek_tipe\":\"Honda Vario\",\"jenis_kendaraan\":\"Mobil penumpang\",\"tahun_pembuatan\":2018,\"nomor_rangka\":\"MHK0000000100060\",\"nomor_mesin\":\"MES0000100060\",\"tgl_berlaku_stnk\":\"2027-04-14\",\"masa_pajak_mulai\":\"2026-10-16\",\"masa_pajak_akhir\":\"2027-10-11\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(69, 20, 6, 1, 'SORA-TGH-100061', 'TLG202600501', '2026', 230000.00, '2027-01-04', 'belum_bayar', '{\"jenis_tilang\":\"di_tempat\",\"nomor_tilang\":\"TLG-2026-00501\",\"nama_pelanggar\":\"Siti Aminah\",\"nomor_polisi\":\"K 4001 BC\",\"jenis_pelanggaran\":\"Tidak memakai helm standar nasional\",\"pasal\":\"Pasal 291 ayat (1) UU 22\\/2009\",\"lokasi_kejadian\":\"Jl. Jenderal Sudirman No. 1, Kudus\",\"tanggal_pelanggaran\":\"2026-12-13\",\"barang_bukti\":\"SIM C\",\"kejaksaan_negeri\":\"Kejaksaan Negeri Kudus\"}', '2026-12-15 11:51:05', '2026-12-15 11:51:05'),
(70, 20, 6, 1, 'SORA-TGH-100062', 'ETLE202600502', '2026', 250000.00, '2027-01-04', 'belum_bayar', '{\"jenis_tilang\":\"etle\",\"nomor_tilang\":\"ETLE-2026-00502\",\"nama_pelanggar\":\"Siti Aminah\",\"nomor_polisi\":\"K 4002 CD\",\"jenis_pelanggaran\":\"Menerobos lampu lalu lintas merah\",\"pasal\":\"Pasal 287 ayat (2) UU 22\\/2009\",\"lokasi_kejadian\":\"Jl. Jenderal Sudirman No. 2, Kudus\",\"tanggal_pelanggaran\":\"2026-12-12\",\"barang_bukti\":\"STNK\",\"kejaksaan_negeri\":\"Kejaksaan Negeri Kudus\"}', '2026-12-15 11:51:06', '2026-12-15 11:51:06'),
(71, 20, 6, 1, 'SORA-TGH-100063', 'TLG202600503', '2026', 330000.00, '2027-01-04', 'belum_bayar', '{\"jenis_tilang\":\"di_tempat\",\"nomor_tilang\":\"TLG-2026-00503\",\"nama_pelanggar\":\"Siti Aminah\",\"nomor_polisi\":\"K 4003 DE\",\"jenis_pelanggaran\":\"Tidak memakai helm standar nasional\",\"pasal\":\"Pasal 291 ayat (1) UU 22\\/2009\",\"lokasi_kejadian\":\"Jl. Jenderal Sudirman No. 3, Kudus\",\"tanggal_pelanggaran\":\"2026-12-11\",\"barang_bukti\":\"SIM C\",\"kejaksaan_negeri\":\"Kejaksaan Negeri Kudus\"}', '2026-12-15 11:51:06', '2026-12-15 11:51:06'),
(72, 20, 6, 1, 'SORA-TGH-100064', 'ETLE202600504', '2026', 350000.00, '2026-12-05', 'belum_bayar', '{\"jenis_tilang\":\"etle\",\"nomor_tilang\":\"ETLE-2026-00504\",\"nama_pelanggar\":\"Siti Aminah\",\"nomor_polisi\":\"K 4004 EF\",\"jenis_pelanggaran\":\"Menerobos lampu lalu lintas merah\",\"pasal\":\"Pasal 287 ayat (2) UU 22\\/2009\",\"lokasi_kejadian\":\"Jl. Jenderal Sudirman No. 4, Kudus\",\"tanggal_pelanggaran\":\"2026-12-10\",\"barang_bukti\":\"STNK\",\"kejaksaan_negeri\":\"Kejaksaan Negeri Kudus\"}', '2026-12-15 11:51:06', '2026-12-15 11:51:06'),
(73, 20, 6, 1, 'SORA-TGH-100065', 'TLG202600505', '2026', 430000.00, '2027-01-04', 'belum_bayar', '{\"jenis_tilang\":\"di_tempat\",\"nomor_tilang\":\"TLG-2026-00505\",\"nama_pelanggar\":\"Siti Aminah\",\"nomor_polisi\":\"K 4005 FG\",\"jenis_pelanggaran\":\"Tidak memakai helm standar nasional\",\"pasal\":\"Pasal 291 ayat (1) UU 22\\/2009\",\"lokasi_kejadian\":\"Jl. Jenderal Sudirman No. 5, Kudus\",\"tanggal_pelanggaran\":\"2026-12-09\",\"barang_bukti\":\"SIM C\",\"kejaksaan_negeri\":\"Kejaksaan Negeri Kudus\"}', '2026-12-15 11:51:06', '2026-12-15 11:51:06'),
(74, 20, 6, 1, 'SORA-TGH-100066', 'ETLE202600506', '2026', 450000.00, '2027-01-04', 'belum_bayar', '{\"jenis_tilang\":\"etle\",\"nomor_tilang\":\"ETLE-2026-00506\",\"nama_pelanggar\":\"Siti Aminah\",\"nomor_polisi\":\"K 4006 GH\",\"jenis_pelanggaran\":\"Menerobos lampu lalu lintas merah\",\"pasal\":\"Pasal 287 ayat (2) UU 22\\/2009\",\"lokasi_kejadian\":\"Jl. Jenderal Sudirman No. 6, Kudus\",\"tanggal_pelanggaran\":\"2026-12-08\",\"barang_bukti\":\"STNK\",\"kejaksaan_negeri\":\"Kejaksaan Negeri Kudus\"}', '2026-12-15 11:51:06', '2026-12-15 11:51:06'),
(75, 20, 6, 1, 'SORA-TGH-100067', 'TLG202600507', '2026', 180000.00, '2027-01-04', 'belum_bayar', '{\"jenis_tilang\":\"di_tempat\",\"nomor_tilang\":\"TLG-2026-00507\",\"nama_pelanggar\":\"Siti Aminah\",\"nomor_polisi\":\"K 4007 HI\",\"jenis_pelanggaran\":\"Tidak memakai helm standar nasional\",\"pasal\":\"Pasal 291 ayat (1) UU 22\\/2009\",\"lokasi_kejadian\":\"Jl. Jenderal Sudirman No. 7, Kudus\",\"tanggal_pelanggaran\":\"2026-12-07\",\"barang_bukti\":\"SIM C\",\"kejaksaan_negeri\":\"Kejaksaan Negeri Kudus\"}', '2026-12-15 11:51:06', '2026-12-15 11:51:06'),
(76, 20, 6, 1, 'SORA-TGH-100068', 'ETLE202600508', '2026', 200000.00, '2026-12-05', 'belum_bayar', '{\"jenis_tilang\":\"etle\",\"nomor_tilang\":\"ETLE-2026-00508\",\"nama_pelanggar\":\"Siti Aminah\",\"nomor_polisi\":\"K 4008 IJ\",\"jenis_pelanggaran\":\"Menerobos lampu lalu lintas merah\",\"pasal\":\"Pasal 287 ayat (2) UU 22\\/2009\",\"lokasi_kejadian\":\"Jl. Jenderal Sudirman No. 8, Kudus\",\"tanggal_pelanggaran\":\"2026-12-06\",\"barang_bukti\":\"STNK\",\"kejaksaan_negeri\":\"Kejaksaan Negeri Kudus\"}', '2026-12-15 11:51:06', '2026-12-15 11:51:06'),
(77, 20, 6, 1, 'SORA-TGH-100069', 'TLG202600509', '2026', 280000.00, '2027-01-04', 'belum_bayar', '{\"jenis_tilang\":\"di_tempat\",\"nomor_tilang\":\"TLG-2026-00509\",\"nama_pelanggar\":\"Siti Aminah\",\"nomor_polisi\":\"K 4009 JK\",\"jenis_pelanggaran\":\"Tidak memakai helm standar nasional\",\"pasal\":\"Pasal 291 ayat (1) UU 22\\/2009\",\"lokasi_kejadian\":\"Jl. Jenderal Sudirman No. 9, Kudus\",\"tanggal_pelanggaran\":\"2026-12-05\",\"barang_bukti\":\"SIM C\",\"kejaksaan_negeri\":\"Kejaksaan Negeri Kudus\"}', '2026-12-15 11:51:06', '2026-12-15 11:51:06'),
(78, 20, 6, 1, 'SORA-TGH-100070', 'ETLE202600510', '2026', 300000.00, '2027-01-04', 'belum_bayar', '{\"jenis_tilang\":\"etle\",\"nomor_tilang\":\"ETLE-2026-00510\",\"nama_pelanggar\":\"Siti Aminah\",\"nomor_polisi\":\"K 4010 KL\",\"jenis_pelanggaran\":\"Menerobos lampu lalu lintas merah\",\"pasal\":\"Pasal 287 ayat (2) UU 22\\/2009\",\"lokasi_kejadian\":\"Jl. Jenderal Sudirman No. 10, Kudus\",\"tanggal_pelanggaran\":\"2026-12-04\",\"barang_bukti\":\"STNK\",\"kejaksaan_negeri\":\"Kejaksaan Negeri Kudus\"}', '2026-12-15 11:51:06', '2026-12-15 11:51:06'),
(79, 20, 6, 1, 'SORA-TGH-100071', 'TLG202600511', '2026', 380000.00, '2027-01-04', 'belum_bayar', '{\"jenis_tilang\":\"di_tempat\",\"nomor_tilang\":\"TLG-2026-00511\",\"nama_pelanggar\":\"Siti Aminah\",\"nomor_polisi\":\"K 4011 LM\",\"jenis_pelanggaran\":\"Tidak memakai helm standar nasional\",\"pasal\":\"Pasal 291 ayat (1) UU 22\\/2009\",\"lokasi_kejadian\":\"Jl. Jenderal Sudirman No. 11, Kudus\",\"tanggal_pelanggaran\":\"2026-12-03\",\"barang_bukti\":\"SIM C\",\"kejaksaan_negeri\":\"Kejaksaan Negeri Kudus\"}', '2026-12-15 11:51:06', '2026-12-15 11:51:06'),
(80, 20, 6, 1, 'SORA-TGH-100072', 'ETLE202600512', '2026', 400000.00, '2026-12-05', 'belum_bayar', '{\"jenis_tilang\":\"etle\",\"nomor_tilang\":\"ETLE-2026-00512\",\"nama_pelanggar\":\"Siti Aminah\",\"nomor_polisi\":\"K 4012 MN\",\"jenis_pelanggaran\":\"Menerobos lampu lalu lintas merah\",\"pasal\":\"Pasal 287 ayat (2) UU 22\\/2009\",\"lokasi_kejadian\":\"Jl. Jenderal Sudirman No. 12, Kudus\",\"tanggal_pelanggaran\":\"2026-12-02\",\"barang_bukti\":\"STNK\",\"kejaksaan_negeri\":\"Kejaksaan Negeri Kudus\"}', '2026-12-15 11:51:06', '2026-12-15 11:51:06'),
(81, 20, 1, 1, 'SORA-TGH-100073', '0002100000001', 'Okt-Des 2026', 600000.00, '2027-01-09', 'belum_bayar', '{\"no_kartu\":\"0002100000001\",\"nama_peserta\":\"Siti Aminah\",\"nik_peserta\":\"3319036005980003\",\"kelas_rawat\":\"Kelas II\",\"jumlah_anggota\":2,\"anggota\":[{\"nama\":\"Siti Aminah\",\"hubungan\":\"Kepala keluarga\",\"iuran\":300000},{\"nama\":\"Siti Keluarga\",\"hubungan\":\"Istri\\/suami\",\"iuran\":300000}]}', '2026-12-15 11:51:06', '2026-12-15 11:51:06'),
(82, 20, 1, 1, 'SORA-TGH-100074', '0002100000002', 'Okt-Des 2026', 900000.00, '2027-01-09', 'belum_bayar', '{\"no_kartu\":\"0002100000002\",\"nama_peserta\":\"Siti Aminah\",\"nik_peserta\":\"3319036005980003\",\"kelas_rawat\":\"Kelas I\",\"jumlah_anggota\":2,\"anggota\":[{\"nama\":\"Siti Aminah\",\"hubungan\":\"Kepala keluarga\",\"iuran\":450000},{\"nama\":\"Siti Keluarga\",\"hubungan\":\"Istri\\/suami\",\"iuran\":450000}]}', '2026-12-15 11:51:06', '2026-12-15 11:51:06'),
(83, 20, 1, 1, 'SORA-TGH-100075', '0002100000003', 'Okt-Des 2026', 600000.00, '2026-11-25', 'belum_bayar', '{\"no_kartu\":\"0002100000003\",\"nama_peserta\":\"Siti Aminah\",\"nik_peserta\":\"3319036005980003\",\"kelas_rawat\":\"Kelas II\",\"jumlah_anggota\":2,\"anggota\":[{\"nama\":\"Siti Aminah\",\"hubungan\":\"Kepala keluarga\",\"iuran\":300000},{\"nama\":\"Siti Keluarga\",\"hubungan\":\"Istri\\/suami\",\"iuran\":300000}]}', '2026-12-15 11:51:06', '2026-12-15 11:51:06'),
(84, 20, 1, 1, 'SORA-TGH-100076', '0002100000004', 'Okt-Des 2026', 900000.00, '2027-01-09', 'belum_bayar', '{\"no_kartu\":\"0002100000004\",\"nama_peserta\":\"Siti Aminah\",\"nik_peserta\":\"3319036005980003\",\"kelas_rawat\":\"Kelas I\",\"jumlah_anggota\":2,\"anggota\":[{\"nama\":\"Siti Aminah\",\"hubungan\":\"Kepala keluarga\",\"iuran\":450000},{\"nama\":\"Siti Keluarga\",\"hubungan\":\"Istri\\/suami\",\"iuran\":450000}]}', '2026-12-15 11:51:06', '2026-12-15 11:51:06'),
(85, 20, 1, 1, 'SORA-TGH-100077', '0002100000005', 'Okt-Des 2026', 600000.00, '2027-01-09', 'belum_bayar', '{\"no_kartu\":\"0002100000005\",\"nama_peserta\":\"Siti Aminah\",\"nik_peserta\":\"3319036005980003\",\"kelas_rawat\":\"Kelas II\",\"jumlah_anggota\":2,\"anggota\":[{\"nama\":\"Siti Aminah\",\"hubungan\":\"Kepala keluarga\",\"iuran\":300000},{\"nama\":\"Siti Keluarga\",\"hubungan\":\"Istri\\/suami\",\"iuran\":300000}]}', '2026-12-15 11:51:06', '2026-12-15 11:51:06'),
(86, 20, 1, 1, 'SORA-TGH-100078', '0002100000006', 'Okt-Des 2026', 900000.00, '2026-11-25', 'belum_bayar', '{\"no_kartu\":\"0002100000006\",\"nama_peserta\":\"Siti Aminah\",\"nik_peserta\":\"3319036005980003\",\"kelas_rawat\":\"Kelas I\",\"jumlah_anggota\":2,\"anggota\":[{\"nama\":\"Siti Aminah\",\"hubungan\":\"Kepala keluarga\",\"iuran\":450000},{\"nama\":\"Siti Keluarga\",\"hubungan\":\"Istri\\/suami\",\"iuran\":450000}]}', '2026-12-15 11:51:06', '2026-12-15 11:51:06'),
(87, 20, 1, 1, 'SORA-TGH-100079', '0002100000007', 'Okt-Des 2026', 600000.00, '2027-01-09', 'belum_bayar', '{\"no_kartu\":\"0002100000007\",\"nama_peserta\":\"Siti Aminah\",\"nik_peserta\":\"3319036005980003\",\"kelas_rawat\":\"Kelas II\",\"jumlah_anggota\":2,\"anggota\":[{\"nama\":\"Siti Aminah\",\"hubungan\":\"Kepala keluarga\",\"iuran\":300000},{\"nama\":\"Siti Keluarga\",\"hubungan\":\"Istri\\/suami\",\"iuran\":300000}]}', '2026-12-15 11:51:06', '2026-12-15 11:51:06'),
(88, 20, 1, 1, 'SORA-TGH-100080', '0002100000008', 'Okt-Des 2026', 900000.00, '2027-01-09', 'belum_bayar', '{\"no_kartu\":\"0002100000008\",\"nama_peserta\":\"Siti Aminah\",\"nik_peserta\":\"3319036005980003\",\"kelas_rawat\":\"Kelas I\",\"jumlah_anggota\":2,\"anggota\":[{\"nama\":\"Siti Aminah\",\"hubungan\":\"Kepala keluarga\",\"iuran\":450000},{\"nama\":\"Siti Keluarga\",\"hubungan\":\"Istri\\/suami\",\"iuran\":450000}]}', '2026-12-15 11:51:06', '2026-12-15 11:51:06'),
(89, 20, 1, 1, 'SORA-TGH-100081', '0002100000009', 'Okt-Des 2026', 600000.00, '2026-11-25', 'belum_bayar', '{\"no_kartu\":\"0002100000009\",\"nama_peserta\":\"Siti Aminah\",\"nik_peserta\":\"3319036005980003\",\"kelas_rawat\":\"Kelas II\",\"jumlah_anggota\":2,\"anggota\":[{\"nama\":\"Siti Aminah\",\"hubungan\":\"Kepala keluarga\",\"iuran\":300000},{\"nama\":\"Siti Keluarga\",\"hubungan\":\"Istri\\/suami\",\"iuran\":300000}]}', '2026-12-15 11:51:06', '2026-12-15 11:51:06'),
(90, 20, 1, 1, 'SORA-TGH-100082', '0002100000010', 'Okt-Des 2026', 900000.00, '2027-01-09', 'belum_bayar', '{\"no_kartu\":\"0002100000010\",\"nama_peserta\":\"Siti Aminah\",\"nik_peserta\":\"3319036005980003\",\"kelas_rawat\":\"Kelas I\",\"jumlah_anggota\":2,\"anggota\":[{\"nama\":\"Siti Aminah\",\"hubungan\":\"Kepala keluarga\",\"iuran\":450000},{\"nama\":\"Siti Keluarga\",\"hubungan\":\"Istri\\/suami\",\"iuran\":450000}]}', '2026-12-15 11:51:06', '2026-12-15 11:51:06'),
(91, 20, 1, 1, 'SORA-TGH-100083', '0002100000011', 'Okt-Des 2026', 600000.00, '2027-01-09', 'belum_bayar', '{\"no_kartu\":\"0002100000011\",\"nama_peserta\":\"Siti Aminah\",\"nik_peserta\":\"3319036005980003\",\"kelas_rawat\":\"Kelas II\",\"jumlah_anggota\":2,\"anggota\":[{\"nama\":\"Siti Aminah\",\"hubungan\":\"Kepala keluarga\",\"iuran\":300000},{\"nama\":\"Siti Keluarga\",\"hubungan\":\"Istri\\/suami\",\"iuran\":300000}]}', '2026-12-15 11:51:06', '2026-12-15 11:51:06'),
(92, 20, 1, 1, 'SORA-TGH-100084', '0002100000012', 'Okt-Des 2026', 900000.00, '2026-11-25', 'belum_bayar', '{\"no_kartu\":\"0002100000012\",\"nama_peserta\":\"Siti Aminah\",\"nik_peserta\":\"3319036005980003\",\"kelas_rawat\":\"Kelas I\",\"jumlah_anggota\":2,\"anggota\":[{\"nama\":\"Siti Aminah\",\"hubungan\":\"Kepala keluarga\",\"iuran\":450000},{\"nama\":\"Siti Keluarga\",\"hubungan\":\"Istri\\/suami\",\"iuran\":450000}]}', '2026-12-15 11:51:06', '2026-12-15 11:51:06'),
(93, 20, 2, 1, 'SORA-TGH-100085', 'P1700000119001', 'November 2026', 1000000.00, '2027-01-14', 'belum_bayar', '{\"npwpd\":\"P.1.7000001.19.001\",\"nama_usaha\":\"Warung Makan Bu Sari Siti\",\"jenis_usaha\":\"Rumah makan\",\"alamat_usaha\":\"Jl. Pajak No. 1, Kudus\",\"masa_pajak\":\"November 2026\"}', '2026-12-15 11:51:06', '2026-12-15 11:51:06'),
(94, 20, 2, 1, 'SORA-TGH-100086', 'P1700000219002', 'November 2026', 1200000.00, '2027-01-14', 'belum_bayar', '{\"npwpd\":\"P.1.7000002.19.002\",\"nama_usaha\":\"Kedai Kopi Pagi Siti\",\"jenis_usaha\":\"Kafe\",\"alamat_usaha\":\"Jl. Pajak No. 2, Kudus\",\"masa_pajak\":\"November 2026\"}', '2026-12-15 11:51:06', '2026-12-15 11:51:06'),
(95, 20, 2, 1, 'SORA-TGH-100087', 'P1700000319003', 'November 2026', 1400000.00, '2027-01-14', 'belum_bayar', '{\"npwpd\":\"P.1.7000003.19.003\",\"nama_usaha\":\"Rumah Makan Padang Sederhana Siti\",\"jenis_usaha\":\"Rumah makan\",\"alamat_usaha\":\"Jl. Pajak No. 3, Kudus\",\"masa_pajak\":\"November 2026\"}', '2026-12-15 11:51:06', '2026-12-15 11:51:06'),
(96, 20, 2, 1, 'SORA-TGH-100088', 'P1700000419004', 'November 2026', 1632000.00, '2026-11-30', 'belum_bayar', '{\"npwpd\":\"P.1.7000004.19.004\",\"nama_usaha\":\"Bakso & Mie Ayam Siti\",\"jenis_usaha\":\"Kafe\",\"alamat_usaha\":\"Jl. Pajak No. 4, Kudus\",\"masa_pajak\":\"November 2026\"}', '2026-12-15 11:51:06', '2026-12-15 11:51:06'),
(97, 20, 2, 1, 'SORA-TGH-100089', 'P1700000519005', 'November 2026', 1800000.00, '2027-01-14', 'belum_bayar', '{\"npwpd\":\"P.1.7000005.19.005\",\"nama_usaha\":\"Katering Rumahan Siti\",\"jenis_usaha\":\"Rumah makan\",\"alamat_usaha\":\"Jl. Pajak No. 5, Kudus\",\"masa_pajak\":\"November 2026\"}', '2026-12-15 11:51:06', '2026-12-15 11:51:06'),
(98, 20, 2, 1, 'SORA-TGH-100090', 'P1700000619006', 'November 2026', 2000000.00, '2027-01-14', 'belum_bayar', '{\"npwpd\":\"P.1.7000006.19.006\",\"nama_usaha\":\"Toko Oleh-Oleh Siti\",\"jenis_usaha\":\"Kafe\",\"alamat_usaha\":\"Jl. Pajak No. 6, Kudus\",\"masa_pajak\":\"November 2026\"}', '2026-12-15 11:51:06', '2026-12-15 11:51:06'),
(99, 20, 2, 1, 'SORA-TGH-100091', 'P1700000719007', 'November 2026', 2200000.00, '2027-01-14', 'belum_bayar', '{\"npwpd\":\"P.1.7000007.19.007\",\"nama_usaha\":\"Warung Makan Bu Sari Siti\",\"jenis_usaha\":\"Rumah makan\",\"alamat_usaha\":\"Jl. Pajak No. 7, Kudus\",\"masa_pajak\":\"November 2026\"}', '2026-12-15 11:51:06', '2026-12-15 11:51:06'),
(100, 20, 2, 1, 'SORA-TGH-100092', 'P1700000819008', 'November 2026', 816000.00, '2026-11-30', 'belum_bayar', '{\"npwpd\":\"P.1.7000008.19.008\",\"nama_usaha\":\"Kedai Kopi Pagi Siti\",\"jenis_usaha\":\"Kafe\",\"alamat_usaha\":\"Jl. Pajak No. 8, Kudus\",\"masa_pajak\":\"November 2026\"}', '2026-12-15 11:51:06', '2026-12-15 11:51:06'),
(101, 20, 2, 1, 'SORA-TGH-100093', 'P1700000919009', 'November 2026', 1000000.00, '2027-01-14', 'belum_bayar', '{\"npwpd\":\"P.1.7000009.19.009\",\"nama_usaha\":\"Rumah Makan Padang Sederhana Siti\",\"jenis_usaha\":\"Rumah makan\",\"alamat_usaha\":\"Jl. Pajak No. 9, Kudus\",\"masa_pajak\":\"November 2026\"}', '2026-12-15 11:51:06', '2026-12-15 11:51:06'),
(102, 20, 2, 1, 'SORA-TGH-100094', 'P1700001019010', 'November 2026', 1200000.00, '2027-01-14', 'belum_bayar', '{\"npwpd\":\"P.1.7000010.19.010\",\"nama_usaha\":\"Bakso & Mie Ayam Siti\",\"jenis_usaha\":\"Kafe\",\"alamat_usaha\":\"Jl. Pajak No. 10, Kudus\",\"masa_pajak\":\"November 2026\"}', '2026-12-15 11:51:06', '2026-12-15 11:51:06'),
(103, 20, 2, 1, 'SORA-TGH-100095', 'P1700001119011', 'November 2026', 1400000.00, '2027-01-14', 'belum_bayar', '{\"npwpd\":\"P.1.7000011.19.011\",\"nama_usaha\":\"Katering Rumahan Siti\",\"jenis_usaha\":\"Rumah makan\",\"alamat_usaha\":\"Jl. Pajak No. 11, Kudus\",\"masa_pajak\":\"November 2026\"}', '2026-12-15 11:51:06', '2026-12-15 11:51:06'),
(104, 20, 2, 1, 'SORA-TGH-100096', 'P1700001219012', 'November 2026', 1632000.00, '2026-11-30', 'belum_bayar', '{\"npwpd\":\"P.1.7000012.19.012\",\"nama_usaha\":\"Toko Oleh-Oleh Siti\",\"jenis_usaha\":\"Kafe\",\"alamat_usaha\":\"Jl. Pajak No. 12, Kudus\",\"masa_pajak\":\"November 2026\"}', '2026-12-15 11:51:06', '2026-12-15 11:51:06'),
(105, 2, 3, 1, 'SORA-TGH-000030', 'RKL20260001', 'Tahun 2026', 4590000.00, '2026-11-30', 'lunas', '{\"nomor_izin\":\"RKL-2026-0001\",\"nama_pemilik\":\"Budi Santoso\",\"jenis_reklame\":\"Billboard\",\"lokasi\":\"Jl. Jenderal Sudirman No. 12, Kudus (data simulasi)\",\"ukuran\":\"4 m x 8 m\",\"masa_berlaku_mulai\":\"2026-01-01\",\"masa_berlaku_akhir\":\"2026-12-31\"}', '2026-12-15 21:03:41', '2026-12-15 21:32:12'),
(106, 2, 3, 1, 'SORA-TGH-000031', 'RKL20260002', 'Tahun 2026', 3060000.00, '2026-12-10', 'belum_bayar', '{\"nomor_izin\":\"RKL-2026-0002\",\"nama_pemilik\":\"Budi Santoso\",\"jenis_reklame\":\"Baliho\",\"lokasi\":\"Jl. Ahmad Yani No. 8, Kudus (data simulasi)\",\"ukuran\":\"3 m x 6 m\",\"masa_berlaku_mulai\":\"2026-01-01\",\"masa_berlaku_akhir\":\"2026-12-31\"}', '2026-12-15 21:03:41', '2026-12-15 21:03:41'),
(107, 2, 3, 1, 'SORA-TGH-000032', 'RKL20260003', 'Tahun 2026', 6000000.00, '2026-12-20', 'belum_bayar', '{\"nomor_izin\":\"RKL-2026-0003\",\"nama_pemilik\":\"Budi Santoso\",\"jenis_reklame\":\"Megatron\",\"lokasi\":\"Jl. Sunan Kudus No. 21, Kudus (data simulasi)\",\"ukuran\":\"3 m x 5 m\",\"masa_berlaku_mulai\":\"2026-01-01\",\"masa_berlaku_akhir\":\"2026-12-31\"}', '2026-12-15 21:03:41', '2026-12-15 21:03:41');
INSERT INTO `tagihan` (`id_tagihan`, `id_pengguna`, `id_modul`, `dibuat_oleh`, `nomor_tagihan`, `pengenal`, `periode`, `total_tagihan`, `jatuh_tempo`, `status`, `data_rinci`, `created_at`, `updated_at`) VALUES
(108, 2, 3, 1, 'SORA-TGH-000033', 'RKL20260004', 'Tahun 2026', 1200000.00, '2026-12-31', 'belum_bayar', '{\"nomor_izin\":\"RKL-2026-0004\",\"nama_pemilik\":\"Budi Santoso\",\"jenis_reklame\":\"Neon Box\",\"lokasi\":\"Jl. Pemuda No. 5, Kudus (data simulasi)\",\"ukuran\":\"1 m x 2 m\",\"masa_berlaku_mulai\":\"2026-01-01\",\"masa_berlaku_akhir\":\"2026-12-31\"}', '2026-12-15 21:03:41', '2026-12-15 21:03:41'),
(109, 2, 3, 1, 'SORA-TGH-000034', 'RKL20260005', 'Tahun 2026', 1800000.00, '2027-01-10', 'belum_bayar', '{\"nomor_izin\":\"RKL-2026-0005\",\"nama_pemilik\":\"Budi Santoso\",\"jenis_reklame\":\"Wall Sign\",\"lokasi\":\"Jl. Sosrokartono No. 17, Kudus (data simulasi)\",\"ukuran\":\"2 m x 3 m\",\"masa_berlaku_mulai\":\"2026-01-01\",\"masa_berlaku_akhir\":\"2026-12-31\"}', '2026-12-15 21:03:41', '2026-12-15 21:03:41'),
(110, 2, 3, 1, 'SORA-TGH-000035', 'RKL20260006', 'Tahun 2026', 900000.00, '2027-01-25', 'belum_bayar', '{\"nomor_izin\":\"RKL-2026-0006\",\"nama_pemilik\":\"Budi Santoso\",\"jenis_reklame\":\"Standing Sign\",\"lokasi\":\"Jl. Kudus-Pati KM 4, Kudus (data simulasi)\",\"ukuran\":\"1 m x 1,5 m\",\"masa_berlaku_mulai\":\"2026-01-01\",\"masa_berlaku_akhir\":\"2026-12-31\"}', '2026-12-15 21:03:41', '2026-12-15 21:03:41'),
(111, 2, 3, 1, 'SORA-TGH-000036', 'RKL20260007', 'Tahun 2026', 5500000.00, '2027-02-05', 'belum_bayar', '{\"nomor_izin\":\"RKL-2026-0007\",\"nama_pemilik\":\"Budi Santoso\",\"jenis_reklame\":\"Videotron\",\"lokasi\":\"Jl. Lingkar Utara, Kudus (data simulasi)\",\"ukuran\":\"2 m x 4 m\",\"masa_berlaku_mulai\":\"2026-01-01\",\"masa_berlaku_akhir\":\"2026-12-31\"}', '2026-12-15 21:03:42', '2026-12-15 21:03:42'),
(112, 2, 3, 1, 'SORA-TGH-000037', 'RKL20260008', 'Tahun 2026', 600000.00, '2027-02-20', 'belum_bayar', '{\"nomor_izin\":\"RKL-2026-0008\",\"nama_pemilik\":\"Budi Santoso\",\"jenis_reklame\":\"Spanduk\",\"lokasi\":\"Alun-alun Simpang Tujuh, Kudus (data simulasi)\",\"ukuran\":\"1 m x 4 m\",\"masa_berlaku_mulai\":\"2026-01-01\",\"masa_berlaku_akhir\":\"2026-12-31\"}', '2026-12-15 21:03:42', '2026-12-15 21:03:42'),
(113, 2, 3, 1, 'SORA-TGH-000038', 'RKL20260009', 'Tahun 2026', 450000.00, '2027-03-05', 'belum_bayar', '{\"nomor_izin\":\"RKL-2026-0009\",\"nama_pemilik\":\"Budi Santoso\",\"jenis_reklame\":\"Umbul-umbul\",\"lokasi\":\"Jl. Menara No. 3, Kudus (data simulasi)\",\"ukuran\":\"0,6 m x 3 m\",\"masa_berlaku_mulai\":\"2026-01-01\",\"masa_berlaku_akhir\":\"2026-12-31\"}', '2026-12-15 21:03:42', '2026-12-15 21:03:42'),
(114, 2, 3, 1, 'SORA-TGH-000039', 'RKL20260010', 'Tahun 2026', 750000.00, '2027-03-20', 'belum_bayar', '{\"nomor_izin\":\"RKL-2026-0010\",\"nama_pemilik\":\"Budi Santoso\",\"jenis_reklame\":\"Kain Rentang\",\"lokasi\":\"Jl. Mlr. Ariwibowo No. 9, Kudus (data simulasi)\",\"ukuran\":\"1 m x 5 m\",\"masa_berlaku_mulai\":\"2026-01-01\",\"masa_berlaku_akhir\":\"2026-12-31\"}', '2026-12-15 21:03:42', '2026-12-15 21:03:42'),
(115, 2, 3, 1, 'SORA-TGH-000040', 'RKL20260011', 'Tahun 2026', 1000000.00, '2027-04-05', 'belum_bayar', '{\"nomor_izin\":\"RKL-2026-0011\",\"nama_pemilik\":\"Budi Santoso\",\"jenis_reklame\":\"Reklame Kendaraan\",\"lokasi\":\"Jl. Jenderal Sudirman No. 12, Kudus (data simulasi)\",\"ukuran\":\"1 m x 2 m\",\"masa_berlaku_mulai\":\"2026-01-01\",\"masa_berlaku_akhir\":\"2026-12-31\"}', '2026-12-15 21:03:42', '2026-12-15 21:03:42'),
(116, 2, 3, 1, 'SORA-TGH-000041', 'RKL20260012', 'Tahun 2026', 1500000.00, '2027-04-20', 'belum_bayar', '{\"nomor_izin\":\"RKL-2026-0012\",\"nama_pemilik\":\"Budi Santoso\",\"jenis_reklame\":\"Balon Udara\",\"lokasi\":\"Jl. Ahmad Yani No. 8, Kudus (data simulasi)\",\"ukuran\":\"Diameter 2 m\",\"masa_berlaku_mulai\":\"2026-01-01\",\"masa_berlaku_akhir\":\"2026-12-31\"}', '2026-12-15 21:03:42', '2026-12-15 21:03:42'),
(117, 2, 3, 1, 'SORA-TGH-000042', 'RKL20260013', 'Tahun 2026', 4000000.00, '2027-05-05', 'belum_bayar', '{\"nomor_izin\":\"RKL-2026-0013\",\"nama_pemilik\":\"Budi Santoso\",\"jenis_reklame\":\"Layar LED\",\"lokasi\":\"Jl. Sunan Kudus No. 21, Kudus (data simulasi)\",\"ukuran\":\"2 m x 3 m\",\"masa_berlaku_mulai\":\"2026-01-01\",\"masa_berlaku_akhir\":\"2026-12-31\"}', '2026-12-15 21:03:42', '2026-12-15 21:03:42'),
(118, 20, 3, 1, 'SORA-TGH-000043', 'RKL20260014', 'Tahun 2026', 4590000.00, '2026-11-30', 'belum_bayar', '{\"nomor_izin\":\"RKL-2026-0014\",\"nama_pemilik\":\"Siti Aminah\",\"jenis_reklame\":\"Billboard\",\"lokasi\":\"Jl. Jenderal Sudirman No. 12, Kudus (data simulasi)\",\"ukuran\":\"4 m x 8 m\",\"masa_berlaku_mulai\":\"2026-01-01\",\"masa_berlaku_akhir\":\"2026-12-31\"}', '2026-12-15 21:03:42', '2026-12-15 21:03:42'),
(119, 20, 3, 1, 'SORA-TGH-000044', 'RKL20260015', 'Tahun 2026', 3060000.00, '2026-12-10', 'belum_bayar', '{\"nomor_izin\":\"RKL-2026-0015\",\"nama_pemilik\":\"Siti Aminah\",\"jenis_reklame\":\"Baliho\",\"lokasi\":\"Jl. Ahmad Yani No. 8, Kudus (data simulasi)\",\"ukuran\":\"3 m x 6 m\",\"masa_berlaku_mulai\":\"2026-01-01\",\"masa_berlaku_akhir\":\"2026-12-31\"}', '2026-12-15 21:03:42', '2026-12-15 21:03:42'),
(120, 20, 3, 1, 'SORA-TGH-000045', 'RKL20260016', 'Tahun 2026', 6000000.00, '2026-12-20', 'belum_bayar', '{\"nomor_izin\":\"RKL-2026-0016\",\"nama_pemilik\":\"Siti Aminah\",\"jenis_reklame\":\"Megatron\",\"lokasi\":\"Jl. Sunan Kudus No. 21, Kudus (data simulasi)\",\"ukuran\":\"3 m x 5 m\",\"masa_berlaku_mulai\":\"2026-01-01\",\"masa_berlaku_akhir\":\"2026-12-31\"}', '2026-12-15 21:03:42', '2026-12-15 21:03:42'),
(121, 20, 3, 1, 'SORA-TGH-000046', 'RKL20260017', 'Tahun 2026', 1200000.00, '2026-12-31', 'belum_bayar', '{\"nomor_izin\":\"RKL-2026-0017\",\"nama_pemilik\":\"Siti Aminah\",\"jenis_reklame\":\"Neon Box\",\"lokasi\":\"Jl. Pemuda No. 5, Kudus (data simulasi)\",\"ukuran\":\"1 m x 2 m\",\"masa_berlaku_mulai\":\"2026-01-01\",\"masa_berlaku_akhir\":\"2026-12-31\"}', '2026-12-15 21:03:42', '2026-12-15 21:03:42'),
(122, 20, 3, 1, 'SORA-TGH-000047', 'RKL20260018', 'Tahun 2026', 1800000.00, '2027-01-10', 'belum_bayar', '{\"nomor_izin\":\"RKL-2026-0018\",\"nama_pemilik\":\"Siti Aminah\",\"jenis_reklame\":\"Wall Sign\",\"lokasi\":\"Jl. Sosrokartono No. 17, Kudus (data simulasi)\",\"ukuran\":\"2 m x 3 m\",\"masa_berlaku_mulai\":\"2026-01-01\",\"masa_berlaku_akhir\":\"2026-12-31\"}', '2026-12-15 21:03:42', '2026-12-15 21:03:42'),
(123, 20, 3, 1, 'SORA-TGH-000048', 'RKL20260019', 'Tahun 2026', 900000.00, '2027-01-25', 'belum_bayar', '{\"nomor_izin\":\"RKL-2026-0019\",\"nama_pemilik\":\"Siti Aminah\",\"jenis_reklame\":\"Standing Sign\",\"lokasi\":\"Jl. Kudus-Pati KM 4, Kudus (data simulasi)\",\"ukuran\":\"1 m x 1,5 m\",\"masa_berlaku_mulai\":\"2026-01-01\",\"masa_berlaku_akhir\":\"2026-12-31\"}', '2026-12-15 21:03:42', '2026-12-15 21:03:42'),
(124, 20, 3, 1, 'SORA-TGH-000049', 'RKL20260020', 'Tahun 2026', 5500000.00, '2027-02-05', 'belum_bayar', '{\"nomor_izin\":\"RKL-2026-0020\",\"nama_pemilik\":\"Siti Aminah\",\"jenis_reklame\":\"Videotron\",\"lokasi\":\"Jl. Lingkar Utara, Kudus (data simulasi)\",\"ukuran\":\"2 m x 4 m\",\"masa_berlaku_mulai\":\"2026-01-01\",\"masa_berlaku_akhir\":\"2026-12-31\"}', '2026-12-15 21:03:42', '2026-12-15 21:03:42'),
(125, 20, 3, 1, 'SORA-TGH-000050', 'RKL20260021', 'Tahun 2026', 600000.00, '2027-02-20', 'belum_bayar', '{\"nomor_izin\":\"RKL-2026-0021\",\"nama_pemilik\":\"Siti Aminah\",\"jenis_reklame\":\"Spanduk\",\"lokasi\":\"Alun-alun Simpang Tujuh, Kudus (data simulasi)\",\"ukuran\":\"1 m x 4 m\",\"masa_berlaku_mulai\":\"2026-01-01\",\"masa_berlaku_akhir\":\"2026-12-31\"}', '2026-12-15 21:03:42', '2026-12-15 21:03:42'),
(126, 20, 3, 1, 'SORA-TGH-000051', 'RKL20260022', 'Tahun 2026', 450000.00, '2027-03-05', 'belum_bayar', '{\"nomor_izin\":\"RKL-2026-0022\",\"nama_pemilik\":\"Siti Aminah\",\"jenis_reklame\":\"Umbul-umbul\",\"lokasi\":\"Jl. Menara No. 3, Kudus (data simulasi)\",\"ukuran\":\"0,6 m x 3 m\",\"masa_berlaku_mulai\":\"2026-01-01\",\"masa_berlaku_akhir\":\"2026-12-31\"}', '2026-12-15 21:03:42', '2026-12-15 21:03:42'),
(127, 20, 3, 1, 'SORA-TGH-000052', 'RKL20260023', 'Tahun 2026', 750000.00, '2027-03-20', 'belum_bayar', '{\"nomor_izin\":\"RKL-2026-0023\",\"nama_pemilik\":\"Siti Aminah\",\"jenis_reklame\":\"Kain Rentang\",\"lokasi\":\"Jl. Mlr. Ariwibowo No. 9, Kudus (data simulasi)\",\"ukuran\":\"1 m x 5 m\",\"masa_berlaku_mulai\":\"2026-01-01\",\"masa_berlaku_akhir\":\"2026-12-31\"}', '2026-12-15 21:03:42', '2026-12-15 21:03:42'),
(128, 20, 3, 1, 'SORA-TGH-000053', 'RKL20260024', 'Tahun 2026', 1000000.00, '2027-04-05', 'belum_bayar', '{\"nomor_izin\":\"RKL-2026-0024\",\"nama_pemilik\":\"Siti Aminah\",\"jenis_reklame\":\"Reklame Kendaraan\",\"lokasi\":\"Jl. Jenderal Sudirman No. 12, Kudus (data simulasi)\",\"ukuran\":\"1 m x 2 m\",\"masa_berlaku_mulai\":\"2026-01-01\",\"masa_berlaku_akhir\":\"2026-12-31\"}', '2026-12-15 21:03:42', '2026-12-15 21:03:42'),
(129, 20, 3, 1, 'SORA-TGH-000054', 'RKL20260025', 'Tahun 2026', 1500000.00, '2027-04-20', 'belum_bayar', '{\"nomor_izin\":\"RKL-2026-0025\",\"nama_pemilik\":\"Siti Aminah\",\"jenis_reklame\":\"Balon Udara\",\"lokasi\":\"Jl. Ahmad Yani No. 8, Kudus (data simulasi)\",\"ukuran\":\"Diameter 2 m\",\"masa_berlaku_mulai\":\"2026-01-01\",\"masa_berlaku_akhir\":\"2026-12-31\"}', '2026-12-15 21:03:42', '2026-12-15 21:03:42'),
(130, 20, 3, 1, 'SORA-TGH-000055', 'RKL20260026', 'Tahun 2026', 4000000.00, '2027-05-05', 'belum_bayar', '{\"nomor_izin\":\"RKL-2026-0026\",\"nama_pemilik\":\"Siti Aminah\",\"jenis_reklame\":\"Layar LED\",\"lokasi\":\"Jl. Sunan Kudus No. 21, Kudus (data simulasi)\",\"ukuran\":\"2 m x 3 m\",\"masa_berlaku_mulai\":\"2026-01-01\",\"masa_berlaku_akhir\":\"2026-12-31\"}', '2026-12-15 21:03:42', '2026-12-15 21:03:42'),
(131, 2, 3, 1, 'TAG-RKL20260021', 'RKL20260021', '2026', 1500000.00, '2026-12-31', 'belum_bayar', '{\"nomor_izin\":\"RKL-2026-0021\",\"nama_pemilik\":\"Budi Santoso\",\"jenis_reklame\":\"Billboard\",\"lokasi\":\"Jl. Ahmad Yani\",\"ukuran\":\"4m x 8m\",\"masa_berlaku_mulai\":\"2026-01-01\",\"masa_berlaku_akhir\":\"2026-12-31\"}', '2026-12-15 21:28:47', '2026-12-15 21:28:47'),
(132, 2, 3, 1, 'TAG-RKL20260022', 'RKL20260022', '2026', 900000.00, '2026-12-31', 'belum_bayar', '{\"nomor_izin\":\"RKL-2026-0022\",\"nama_pemilik\":\"Budi Santoso\",\"jenis_reklame\":\"Baliho\",\"lokasi\":\"Jl. Sunan Muria\",\"ukuran\":\"3m x 5m\",\"masa_berlaku_mulai\":\"2026-01-01\",\"masa_berlaku_akhir\":\"2026-12-31\"}', '2026-12-15 21:28:47', '2026-12-15 21:28:47'),
(133, 2, 3, 1, 'TAG-RKL20260023', 'RKL20260023', '2026', 350000.00, '2026-12-31', 'belum_bayar', '{\"nomor_izin\":\"RKL-2026-0023\",\"nama_pemilik\":\"Budi Santoso\",\"jenis_reklame\":\"Neon Box\",\"lokasi\":\"Jl. Kudus-Pati\",\"ukuran\":\"1m x 2m\",\"masa_berlaku_mulai\":\"2026-01-01\",\"masa_berlaku_akhir\":\"2026-12-31\"}', '2026-12-15 21:28:47', '2026-12-15 21:28:47'),
(134, 13, 3, 1, 'TAG-RKL20260131', 'RKL20260131', '2026', 1500000.00, '2026-12-31', 'belum_bayar', '{\"nomor_izin\":\"RKL-2026-0131\",\"nama_pemilik\":\"jihad al qudsi\",\"jenis_reklame\":\"Billboard\",\"lokasi\":\"Jl. Ahmad Yani\",\"ukuran\":\"4m x 8m\",\"masa_berlaku_mulai\":\"2026-01-01\",\"masa_berlaku_akhir\":\"2026-12-31\"}', '2026-12-15 21:28:47', '2026-12-15 21:28:47'),
(135, 13, 3, 1, 'TAG-RKL20260132', 'RKL20260132', '2026', 900000.00, '2026-12-31', 'belum_bayar', '{\"nomor_izin\":\"RKL-2026-0132\",\"nama_pemilik\":\"jihad al qudsi\",\"jenis_reklame\":\"Baliho\",\"lokasi\":\"Jl. Sunan Muria\",\"ukuran\":\"3m x 5m\",\"masa_berlaku_mulai\":\"2026-01-01\",\"masa_berlaku_akhir\":\"2026-12-31\"}', '2026-12-15 21:28:47', '2026-12-15 21:28:47'),
(136, 13, 3, 1, 'TAG-RKL20260133', 'RKL20260133', '2026', 350000.00, '2026-12-31', 'belum_bayar', '{\"nomor_izin\":\"RKL-2026-0133\",\"nama_pemilik\":\"jihad al qudsi\",\"jenis_reklame\":\"Neon Box\",\"lokasi\":\"Jl. Kudus-Pati\",\"ukuran\":\"1m x 2m\",\"masa_berlaku_mulai\":\"2026-01-01\",\"masa_berlaku_akhir\":\"2026-12-31\"}', '2026-12-15 21:28:47', '2026-12-15 21:28:47'),
(137, 20, 3, 1, 'TAG-RKL20260201', 'RKL20260201', '2026', 1500000.00, '2026-12-31', 'belum_bayar', '{\"nomor_izin\":\"RKL-2026-0201\",\"nama_pemilik\":\"Siti Aminah\",\"jenis_reklame\":\"Billboard\",\"lokasi\":\"Jl. Ahmad Yani\",\"ukuran\":\"4m x 8m\",\"masa_berlaku_mulai\":\"2026-01-01\",\"masa_berlaku_akhir\":\"2026-12-31\"}', '2026-12-15 21:28:47', '2026-12-15 21:28:47'),
(138, 20, 3, 1, 'TAG-RKL20260202', 'RKL20260202', '2026', 900000.00, '2026-12-31', 'belum_bayar', '{\"nomor_izin\":\"RKL-2026-0202\",\"nama_pemilik\":\"Siti Aminah\",\"jenis_reklame\":\"Baliho\",\"lokasi\":\"Jl. Sunan Muria\",\"ukuran\":\"3m x 5m\",\"masa_berlaku_mulai\":\"2026-01-01\",\"masa_berlaku_akhir\":\"2026-12-31\"}', '2026-12-15 21:28:47', '2026-12-15 21:28:47'),
(139, 20, 3, 1, 'TAG-RKL20260203', 'RKL20260203', '2026', 350000.00, '2026-12-31', 'belum_bayar', '{\"nomor_izin\":\"RKL-2026-0203\",\"nama_pemilik\":\"Siti Aminah\",\"jenis_reklame\":\"Neon Box\",\"lokasi\":\"Jl. Kudus-Pati\",\"ukuran\":\"1m x 2m\",\"masa_berlaku_mulai\":\"2026-01-01\",\"masa_berlaku_akhir\":\"2026-12-31\"}', '2026-12-15 21:28:47', '2026-12-15 21:28:47'),
(143, 29, 2, 1, 'SORA-TGH-000140', 'KEREN-123456-BANGET', '2026-12', 5000000.00, '2027-01-15', 'belum_bayar', NULL, '2026-12-16 16:08:00', '2026-12-16 16:08:00');

--
-- Indeks untuk tabel yang dibuang
--

--
-- Indeks untuk tabel `apbd_data`
--
ALTER TABLE `apbd_data`
  ADD PRIMARY KEY (`id_apbd`),
  ADD UNIQUE KEY `uk_apbd_baris` (`tahun`,`kategori`,`urutan`);

--
-- Indeks untuk tabel `bukti_bayar`
--
ALTER TABLE `bukti_bayar`
  ADD PRIMARY KEY (`id_bukti`),
  ADD UNIQUE KEY `uk_bukti_pembayaran` (`id_pembayaran`),
  ADD UNIQUE KEY `uk_bukti_nomor` (`nomor_bukti`),
  ADD UNIQUE KEY `uk_bukti_verifikasi` (`kode_verifikasi`);

--
-- Indeks untuk tabel `jenis_berkas`
--
ALTER TABLE `jenis_berkas`
  ADD PRIMARY KEY (`id_jenis`),
  ADD UNIQUE KEY `uk_jenis_kode` (`kode_jenis`);

--
-- Indeks untuk tabel `komponen_tagihan`
--
ALTER TABLE `komponen_tagihan`
  ADD PRIMARY KEY (`id_komponen`),
  ADD KEY `ik_komponen_tagihan` (`id_tagihan`);

--
-- Indeks untuk tabel `laporan`
--
ALTER TABLE `laporan`
  ADD PRIMARY KEY (`id_laporan`),
  ADD UNIQUE KEY `uk_laporan_nomor` (`nomor_laporan`),
  ADD KEY `ik_laporan_pengguna` (`id_pengguna`),
  ADD KEY `ik_laporan_status` (`status`);

--
-- Indeks untuk tabel `login_rate_limits`
--
ALTER TABLE `login_rate_limits`
  ADD PRIMARY KEY (`ip_hash`,`identity_hash`),
  ADD KEY `ik_login_rate_window` (`window_started`),
  ADD KEY `ik_login_rate_ip` (`ip_hash`,`window_started`);

--
-- Indeks untuk tabel `modul_tagihan`
--
ALTER TABLE `modul_tagihan`
  ADD PRIMARY KEY (`id_modul`),
  ADD UNIQUE KEY `uk_modul_kode` (`kode_modul`);

--
-- Indeks untuk tabel `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`id_pembayaran`),
  ADD UNIQUE KEY `uk_pembayaran_kode` (`kode_transaksi`),
  ADD KEY `ik_pembayaran_pengguna` (`id_pengguna`),
  ADD KEY `fk_pembayaran_tagihan` (`id_tagihan`);

--
-- Indeks untuk tabel `pengajuan_berkas`
--
ALTER TABLE `pengajuan_berkas`
  ADD PRIMARY KEY (`id_pengajuan`),
  ADD UNIQUE KEY `uk_pengajuan_nomor` (`nomor_pengajuan`),
  ADD KEY `ik_pengajuan_pengguna` (`id_pengguna`),
  ADD KEY `ik_pengajuan_status` (`status`),
  ADD KEY `fk_pengajuan_jenis` (`id_jenis`);

--
-- Indeks untuk tabel `pengajuan_lampiran`
--
ALTER TABLE `pengajuan_lampiran`
  ADD PRIMARY KEY (`id_lampiran`),
  ADD KEY `ik_lampiran_pengajuan` (`id_pengajuan`);

--
-- Indeks untuk tabel `pengguna`
--
ALTER TABLE `pengguna`
  ADD PRIMARY KEY (`id_pengguna`),
  ADD UNIQUE KEY `uk_pengguna_nik` (`nik`);

--
-- Indeks untuk tabel `persetujuan_berkas`
--
ALTER TABLE `persetujuan_berkas`
  ADD PRIMARY KEY (`id_persetujuan`),
  ADD KEY `ik_persetujuan_pengajuan` (`id_pengajuan`),
  ADD KEY `fk_persetujuan_admin` (`id_admin`);

--
-- Indeks untuk tabel `tagihan`
--
ALTER TABLE `tagihan`
  ADD PRIMARY KEY (`id_tagihan`),
  ADD UNIQUE KEY `uk_tagihan_nomor` (`nomor_tagihan`),
  ADD KEY `ik_tagihan_cari` (`id_modul`,`pengenal`),
  ADD KEY `ik_tagihan_pemilik` (`id_pengguna`),
  ADD KEY `fk_tagihan_admin` (`dibuat_oleh`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `apbd_data`
--
ALTER TABLE `apbd_data`
  MODIFY `id_apbd` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=106;

--
-- AUTO_INCREMENT untuk tabel `bukti_bayar`
--
ALTER TABLE `bukti_bayar`
  MODIFY `id_bukti` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT untuk tabel `jenis_berkas`
--
ALTER TABLE `jenis_berkas`
  MODIFY `id_jenis` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `komponen_tagihan`
--
ALTER TABLE `komponen_tagihan`
  MODIFY `id_komponen` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=287;

--
-- AUTO_INCREMENT untuk tabel `laporan`
--
ALTER TABLE `laporan`
  MODIFY `id_laporan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT untuk tabel `modul_tagihan`
--
ALTER TABLE `modul_tagihan`
  MODIFY `id_modul` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=69;

--
-- AUTO_INCREMENT untuk tabel `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `id_pembayaran` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=50;

--
-- AUTO_INCREMENT untuk tabel `pengajuan_berkas`
--
ALTER TABLE `pengajuan_berkas`
  MODIFY `id_pengajuan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `pengajuan_lampiran`
--
ALTER TABLE `pengajuan_lampiran`
  MODIFY `id_lampiran` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT untuk tabel `pengguna`
--
ALTER TABLE `pengguna`
  MODIFY `id_pengguna` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT untuk tabel `persetujuan_berkas`
--
ALTER TABLE `persetujuan_berkas`
  MODIFY `id_persetujuan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT untuk tabel `tagihan`
--
ALTER TABLE `tagihan`
  MODIFY `id_tagihan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=144;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `bukti_bayar`
--
ALTER TABLE `bukti_bayar`
  ADD CONSTRAINT `fk_bukti_pembayaran` FOREIGN KEY (`id_pembayaran`) REFERENCES `pembayaran` (`id_pembayaran`);

--
-- Ketidakleluasaan untuk tabel `komponen_tagihan`
--
ALTER TABLE `komponen_tagihan`
  ADD CONSTRAINT `fk_komponen_tagihan` FOREIGN KEY (`id_tagihan`) REFERENCES `tagihan` (`id_tagihan`);

--
-- Ketidakleluasaan untuk tabel `laporan`
--
ALTER TABLE `laporan`
  ADD CONSTRAINT `fk_laporan_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`);

--
-- Ketidakleluasaan untuk tabel `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `fk_pembayaran_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`),
  ADD CONSTRAINT `fk_pembayaran_tagihan` FOREIGN KEY (`id_tagihan`) REFERENCES `tagihan` (`id_tagihan`);

--
-- Ketidakleluasaan untuk tabel `pengajuan_berkas`
--
ALTER TABLE `pengajuan_berkas`
  ADD CONSTRAINT `fk_pengajuan_jenis` FOREIGN KEY (`id_jenis`) REFERENCES `jenis_berkas` (`id_jenis`),
  ADD CONSTRAINT `fk_pengajuan_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`);

--
-- Ketidakleluasaan untuk tabel `pengajuan_lampiran`
--
ALTER TABLE `pengajuan_lampiran`
  ADD CONSTRAINT `fk_lampiran_pengajuan` FOREIGN KEY (`id_pengajuan`) REFERENCES `pengajuan_berkas` (`id_pengajuan`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `persetujuan_berkas`
--
ALTER TABLE `persetujuan_berkas`
  ADD CONSTRAINT `fk_persetujuan_admin` FOREIGN KEY (`id_admin`) REFERENCES `pengguna` (`id_pengguna`),
  ADD CONSTRAINT `fk_persetujuan_pengajuan` FOREIGN KEY (`id_pengajuan`) REFERENCES `pengajuan_berkas` (`id_pengajuan`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tagihan`
--
ALTER TABLE `tagihan`
  ADD CONSTRAINT `fk_tagihan_admin` FOREIGN KEY (`dibuat_oleh`) REFERENCES `pengguna` (`id_pengguna`),
  ADD CONSTRAINT `fk_tagihan_modul` FOREIGN KEY (`id_modul`) REFERENCES `modul_tagihan` (`id_modul`),
  ADD CONSTRAINT `fk_tagihan_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
