-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Waktu pembuatan: 03 Des 2026 pada 03.18
-- Versi server: 8.0.30
-- Versi PHP: 7.4.33

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Basis data: `kiucoid_karismaerp_admkeu`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `tberp_stock_batch`
--

CREATE TABLE `tberp_stock_batch` (
  `id` bigint NOT NULL,
  `kd_barang` varchar(50) DEFAULT NULL,
  `gudang_id` varchar(30) DEFAULT NULL,
  `no_lot` varchar(50) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `qty_on_hand` decimal(15,3) DEFAULT '0.000',
  `qty_reserved` decimal(15,3) DEFAULT '0.000',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `update_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_akun`
--

CREATE TABLE `tbkeu_akun` (
  `id_akun` bigint UNSIGNED NOT NULL,
  `kode_akun` varchar(30) NOT NULL,
  `nama_akun` varchar(150) NOT NULL,
  `id_klasifikasi` tinyint UNSIGNED NOT NULL,
  `parent_id` bigint UNSIGNED DEFAULT NULL,
  `level_akun` tinyint UNSIGNED NOT NULL DEFAULT '1',
  `saldo_normal` varchar(20) NOT NULL,
  `tipe_akun` enum('HEADER','POSTING') NOT NULL DEFAULT 'POSTING',
  `tipe_kontrol` varchar(50) NOT NULL DEFAULT 'NONE',
  `allow_manual_journal` tinyint(1) NOT NULL DEFAULT '1',
  `is_transaction_eligible` tinyint(1) NOT NULL DEFAULT '1',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_by` bigint DEFAULT NULL,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_jenis_jurnal`
--

CREATE TABLE `tbkeu_jenis_jurnal` (
  `id_jenis_jurnal` smallint UNSIGNED NOT NULL,
  `kode_jenis_jurnal` varchar(20) NOT NULL,
  `nama_jenis_jurnal` varchar(100) NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `is_manual` tinyint(1) NOT NULL DEFAULT '1',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_jurnal`
--

CREATE TABLE `tbkeu_jurnal` (
  `id_jurnal` bigint UNSIGNED NOT NULL,
  `nomor_jurnal` varchar(50) NOT NULL,
  `id_jenis_jurnal` smallint UNSIGNED DEFAULT NULL,
  `tanggal_transaksi` date NOT NULL,
  `id_periode` bigint UNSIGNED DEFAULT NULL,
  `keterangan` varchar(500) DEFAULT NULL,
  `source_module` varchar(50) DEFAULT NULL,
  `source_type` varchar(50) DEFAULT NULL,
  `source_id` varchar(100) DEFAULT NULL,
  `source_no` varchar(100) DEFAULT NULL,
  `posting_event` varchar(50) DEFAULT NULL,
  `status` enum('DRAFT','POSTED','REVERSED','VOID') NOT NULL DEFAULT 'DRAFT',
  `total_debit` decimal(19,4) NOT NULL DEFAULT '0.0000',
  `total_kredit` decimal(19,4) NOT NULL DEFAULT '0.0000',
  `reversal_of_journal_id` bigint UNSIGNED DEFAULT NULL,
  `idempotency_key` varchar(255) DEFAULT NULL,
  `created_by` bigint DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_by` bigint DEFAULT NULL,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `posted_by` bigint DEFAULT NULL,
  `posted_at` datetime DEFAULT NULL,
  `reversed_by` bigint DEFAULT NULL,
  `reversed_at` datetime DEFAULT NULL,
  `voided_by` bigint DEFAULT NULL,
  `voided_at` datetime DEFAULT NULL,
  `void_reason` varchar(500) DEFAULT NULL,
  `lock_version` int UNSIGNED NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_jurnal_detail`
--

CREATE TABLE `tbkeu_jurnal_detail` (
  `id_jurnal_detail` bigint UNSIGNED NOT NULL,
  `id_jurnal` bigint UNSIGNED NOT NULL,
  `nomor_baris` smallint UNSIGNED NOT NULL,
  `id_akun` bigint UNSIGNED NOT NULL,
  `keterangan` varchar(500) DEFAULT NULL,
  `debit` decimal(19,4) NOT NULL DEFAULT '0.0000',
  `kredit` decimal(19,4) NOT NULL DEFAULT '0.0000',
  `id_customer` bigint DEFAULT NULL,
  `id_supplier` bigint DEFAULT NULL,
  `id_barang` bigint DEFAULT NULL,
  `id_gudang` bigint DEFAULT NULL,
  `id_departemen` bigint DEFAULT NULL,
  `tanggal_jatuh_tempo` date DEFAULT NULL,
  `nomor_dokumen` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_kelompok_dagang`
--

CREATE TABLE `tbkeu_kelompok_dagang` (
  `NOINDEX` int NOT NULL,
  `DESKRIPSI` varchar(150) DEFAULT NULL,
  `KODESALES` varchar(20) DEFAULT NULL,
  `KODEINVENTORI` varchar(20) DEFAULT NULL,
  `KODEHARGAPOKOK` varchar(20) DEFAULT NULL,
  `KODEKONSINYASI` varchar(20) DEFAULT NULL,
  `DEPT` varchar(20) DEFAULT NULL,
  `KODERETUR` varchar(20) DEFAULT NULL,
  `GUDANG` varchar(50) DEFAULT NULL,
  `INVENTORI` char(1) DEFAULT NULL,
  `BELI` char(1) DEFAULT NULL,
  `JUAL` char(1) DEFAULT NULL,
  `SISTEM` tinyint(1) NOT NULL DEFAULT '0',
  `TANGGALEDIT` datetime DEFAULT NULL,
  `IMAGE` varchar(255) DEFAULT NULL,
  `KODEPENGIRIMANBELI` varchar(20) DEFAULT NULL,
  `KODEPENGIRIMANJUAL` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_klasifikasi_akun`
--

CREATE TABLE `tbkeu_klasifikasi_akun` (
  `id_klasifikasi` tinyint UNSIGNED NOT NULL,
  `kode_klasifikasi` varchar(10) NOT NULL,
  `nama_klasifikasi` varchar(100) NOT NULL,
  `alias_klasifikasi` varchar(100) DEFAULT NULL,
  `jenis_laporan` enum('NERACA','LABA_RUGI') NOT NULL,
  `saldo_normal` varchar(20) NOT NULL,
  `urutan` smallint UNSIGNED NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_nomor_dokumen`
--

CREATE TABLE `tbkeu_nomor_dokumen` (
  `id_nomor` bigint UNSIGNED NOT NULL,
  `kode_jenis_jurnal` varchar(20) NOT NULL,
  `periode_yyyymm` char(6) NOT NULL,
  `last_number` int UNSIGNED NOT NULL DEFAULT '0',
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_pembayaran_faktur`
--

CREATE TABLE `tbkeu_pembayaran_faktur` (
  `id_pembayaran` int UNSIGNED NOT NULL,
  `id_faktur` int UNSIGNED NOT NULL,
  `no_faktur` varchar(30) NOT NULL,
  `tanggal_pembayaran` date NOT NULL,
  `jumlah_pembayaran` decimal(16,2) NOT NULL DEFAULT '0.00',
  `jumlah_diskon` decimal(16,2) NOT NULL DEFAULT '0.00',
  `qty_konsinyasi` decimal(15,3) DEFAULT NULL,
  `kd_barang` varchar(50) DEFAULT NULL,
  `id_settlement` int DEFAULT NULL,
  `id_faktur_detail` int DEFAULT NULL,
  `qty_realisasi` decimal(15,3) DEFAULT NULL,
  `metode_pembayaran` varchar(100) DEFAULT NULL,
  `cara_pembayaran` varchar(50) DEFAULT NULL,
  `tanggal_bg_cair` date DEFAULT NULL,
  `no_bg` varchar(50) DEFAULT NULL,
  `nama_bank` varchar(100) DEFAULT NULL,
  `status_bg` varchar(20) NOT NULL DEFAULT 'not_bg',
  `bg_cair_by` varchar(100) DEFAULT NULL,
  `bg_cair_at` datetime DEFAULT NULL,
  `status_kasir` varchar(20) NOT NULL DEFAULT 'valid',
  `kasir_approved_by` varchar(100) DEFAULT NULL,
  `kasir_approved_at` datetime DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'POSTED',
  `unpost_by` varchar(100) DEFAULT NULL,
  `unpost_at` datetime DEFAULT NULL,
  `unpost_reason` varchar(255) DEFAULT NULL,
  `keterangan` text,
  `create_by` varchar(100) DEFAULT NULL,
  `create_at` datetime DEFAULT NULL,
  `skema_potongan_z` int NOT NULL DEFAULT '0',
  `no_faktur_konsinyasi` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_sub_klasifikasi_akun`
--

CREATE TABLE `tbkeu_sub_klasifikasi_akun` (
  `id_sub_klasifikasi` bigint UNSIGNED NOT NULL,
  `id_batch` bigint UNSIGNED DEFAULT NULL,
  `kode_sub_klasifikasi` varchar(30) NOT NULL,
  `id_klasifikasi` tinyint UNSIGNED NOT NULL,
  `nama_sub_klasifikasi` varchar(150) NOT NULL,
  `alias_sub_klasifikasi` varchar(150) DEFAULT NULL,
  `nama_temp_karismaerp` varchar(150) DEFAULT NULL,
  `cashflow_id` varchar(30) DEFAULT NULL,
  `tanggal_edit_source` varchar(50) DEFAULT NULL,
  `id_akun_header` bigint UNSIGNED DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_barang`
--

CREATE TABLE `tbpo_barang` (
  `id_barang` int NOT NULL,
  `kode_barang` varchar(25) NOT NULL,
  `kd_suplier` varchar(25) NOT NULL,
  `nama_barang` text NOT NULL,
  `produsen` varchar(150) DEFAULT NULL,
  `spesifikasi_merk` varchar(255) DEFAULT NULL,
  `golongan` varchar(100) DEFAULT NULL,
  `kelompok` varchar(100) DEFAULT NULL,
  `komposisi` text,
  `grup` varchar(100) DEFAULT NULL,
  `satuan` varchar(50) DEFAULT NULL,
  `panjang` int NOT NULL DEFAULT '0',
  `lebar` int NOT NULL DEFAULT '0',
  `tinggi` int NOT NULL DEFAULT '0',
  `berat` decimal(15,2) NOT NULL DEFAULT '0.00',
  `kubikasi` decimal(12,6) NOT NULL DEFAULT '0.000000',
  `isi` decimal(15,2) NOT NULL DEFAULT '0.00',
  `kemasan` decimal(15,2) NOT NULL DEFAULT '0.00',
  `stock_minimum` int NOT NULL DEFAULT '0',
  `merk_barang` text NOT NULL,
  `kelompok_dagang` text,
  `kelompok_barang` text,
  `kategori_barang` text,
  `bhn_aktif` text,
  `produk_fokus` text,
  `is_active` enum('T','F') NOT NULL DEFAULT 'T',
  `is_lot` enum('T','F') NOT NULL DEFAULT 'F',
  `is_inventori` enum('T','F') NOT NULL DEFAULT 'T',
  `is_beli` enum('T','F') NOT NULL DEFAULT 'T',
  `is_jual` enum('T','F') NOT NULL DEFAULT 'T',
  `hpp_average` enum('T','F') NOT NULL DEFAULT 'T',
  `hpp_fifo` enum('T','F') NOT NULL DEFAULT 'F',
  `hpp_lifo` enum('T','F') NOT NULL DEFAULT 'F',
  `kode_akun_harga_pokok` varchar(30) DEFAULT '51030',
  `kode_akun_penjualan` varchar(30) DEFAULT '41032',
  `kode_akun_persediaan` varchar(30) DEFAULT '14030',
  `kode_akun_pengiriman_beli` varchar(30) DEFAULT '51032',
  `kode_akun_pengiriman_jual` varchar(30) DEFAULT '64030',
  `kode_akun_retur_penjualan` varchar(30) DEFAULT '41034'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbrp_activity_log`
--

CREATE TABLE `tbrp_activity_log` (
  `id_log` int UNSIGNED NOT NULL,
  `no_referensi` varchar(50) NOT NULL,
  `tipe_referensi` enum('spr','retur') NOT NULL,
  `aksi` varchar(50) NOT NULL,
  `status_awal` varchar(50) DEFAULT NULL,
  `status_akhir` varchar(50) DEFAULT NULL,
  `catatan` text,
  `user_by` varchar(150) NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbrp_retur_penjualan_detail`
--

CREATE TABLE `tbrp_retur_penjualan_detail` (
  `id_retur_detail` int UNSIGNED NOT NULL,
  `id_retur` int UNSIGNED NOT NULL,
  `id_spr_detail` int UNSIGNED DEFAULT NULL,
  `no_urut` tinyint UNSIGNED NOT NULL DEFAULT '1',
  `nama_barang` varchar(250) DEFAULT NULL,
  `satuan` varchar(50) DEFAULT NULL,
  `no_faktur` varchar(80) DEFAULT NULL,
  `no_batch` varchar(80) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `qty_retur` decimal(12,3) NOT NULL DEFAULT '0.000',
  `harga_satuan` decimal(15,2) NOT NULL DEFAULT '0.00'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbrp_retur_penjualan_header`
--

CREATE TABLE `tbrp_retur_penjualan_header` (
  `id_retur` int UNSIGNED NOT NULL,
  `no_retur` varchar(40) NOT NULL,
  `tipe_retur` enum('biasa','replace','service','konsinyasi') NOT NULL DEFAULT 'biasa',
  `total_nilai_retur` decimal(15,2) NOT NULL DEFAULT '0.00',
  `sisa_saldo_retur` decimal(15,2) NOT NULL DEFAULT '0.00',
  `id_spr` int UNSIGNED NOT NULL,
  `no_spr` varchar(30) NOT NULL,
  `tanggal_retur` date NOT NULL,
  `kd_customer` varchar(30) DEFAULT NULL,
  `nama_customer` varchar(200) DEFAULT NULL,
  `alamat` varchar(300) DEFAULT NULL,
  `nama_sales` varchar(150) DEFAULT NULL,
  `catatan_logistik` text,
  `status_retur` enum('draft','menunggu_verifikasi','retur_menunggu_kadepub','retur_menunggu_mngacc','retur_menunggu_mngsc','retur_menunggu_mngse','retur_menunggu_kadepsc','retur_menunggu_dirop','retur_menunggu_dirut','menunggu_collection','menunggu_kasir','selesai','ditolak') NOT NULL DEFAULT 'menunggu_verifikasi',
  `admretur_by_retur` varchar(150) DEFAULT NULL,
  `admretur_at_retur` datetime DEFAULT NULL,
  `catatan_admretur` text,
  `kadepub_by_retur` varchar(150) DEFAULT NULL,
  `kadepub_at_retur` datetime DEFAULT NULL,
  `catatan_kadepub_retur` text,
  `mngacc_by_retur` varchar(150) DEFAULT NULL,
  `mngacc_at_retur` datetime DEFAULT NULL,
  `catatan_mngacc_retur` text,
  `mngsc_by_retur` varchar(150) DEFAULT NULL,
  `mngsc_at_retur` datetime DEFAULT NULL,
  `catatan_mngsc_retur` text,
  `mngse_by_retur` varchar(150) DEFAULT NULL,
  `mngse_at_retur` datetime DEFAULT NULL,
  `catatan_mngse_retur` text,
  `kadepsc_by_retur` varchar(150) DEFAULT NULL,
  `kadepsc_at_retur` datetime DEFAULT NULL,
  `catatan_kadepsc_retur` text,
  `dirop_by_retur` varchar(150) DEFAULT NULL,
  `dirop_at_retur` datetime DEFAULT NULL,
  `catatan_dirop_retur` text,
  `dirut_by_retur` varchar(150) DEFAULT NULL,
  `dirut_at_retur` datetime DEFAULT NULL,
  `catatan_dirut_retur` text,
  `collection_by` varchar(150) DEFAULT NULL,
  `collection_at` datetime DEFAULT NULL,
  `catatan_collection` text,
  `no_faktur_potong` varchar(500) DEFAULT NULL,
  `kasir_by` varchar(150) DEFAULT NULL,
  `kasir_at` datetime DEFAULT NULL,
  `catatan_kasir` text,
  `create_by_retur` varchar(150) DEFAULT NULL,
  `create_at_retur` datetime DEFAULT CURRENT_TIMESTAMP,
  `update_by_retur` varchar(150) DEFAULT NULL,
  `update_at_retur` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbrp_spr_detail`
--

CREATE TABLE `tbrp_spr_detail` (
  `id_spr_detail` int UNSIGNED NOT NULL,
  `id_spr` int UNSIGNED NOT NULL,
  `no_urut` tinyint UNSIGNED NOT NULL DEFAULT '1',
  `nama_barang` varchar(250) DEFAULT NULL,
  `no_faktur` varchar(80) DEFAULT NULL,
  `no_batch` varchar(80) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `harga` decimal(15,2) NOT NULL DEFAULT '0.00',
  `qty` decimal(12,3) DEFAULT '0.000',
  `alasan_brg_bermasalah` tinyint(1) NOT NULL DEFAULT '0',
  `alasan_brg_bermasalah_opt` enum('','replace','not_replace') NOT NULL DEFAULT '',
  `alasan_expired` tinyint(1) NOT NULL DEFAULT '0',
  `alasan_expired_opt` enum('','replace','not_replace') NOT NULL DEFAULT '',
  `alasan_tidak_laku` tinyint(1) NOT NULL DEFAULT '0',
  `alasan_tes_market` tinyint(1) NOT NULL DEFAULT '0',
  `alasan_bad_debt` tinyint(1) NOT NULL DEFAULT '0',
  `alasan_harga_tidak_sesuai` tinyint(1) NOT NULL DEFAULT '0',
  `alasan_spr_intern` tinyint(1) NOT NULL DEFAULT '0',
  `alasan_lainlain` varchar(300) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbrp_spr_header`
--

CREATE TABLE `tbrp_spr_header` (
  `id_spr` int UNSIGNED NOT NULL,
  `no_spr` varchar(30) NOT NULL,
  `tipe_retur` enum('biasa','replace','service','konsinyasi') NOT NULL DEFAULT 'biasa',
  `is_jagung` tinyint(1) NOT NULL DEFAULT '0',
  `tanggal` date NOT NULL,
  `kd_customer` varchar(30) DEFAULT NULL,
  `nama_customer` varchar(200) DEFAULT NULL,
  `alamat` varchar(300) DEFAULT NULL,
  `nama_sales` varchar(150) DEFAULT NULL,
  `catatan` text,
  `status` enum('draft','diajukan','menunggu_kadepub','diverifikasi_koor','dicek_admretur','disetujui_kadep','selesai','ditolak') NOT NULL DEFAULT 'draft',
  `mngsc_by` varchar(150) DEFAULT NULL,
  `mngsc_at` datetime DEFAULT NULL,
  `mngsc_catatan` text,
  `kadepub_by` varchar(150) DEFAULT NULL,
  `kadepub_at` datetime DEFAULT NULL,
  `kadepub_catatan` text,
  `admretur_by` varchar(150) DEFAULT NULL,
  `admretur_at` datetime DEFAULT NULL,
  `admretur_catatan` text,
  `kadep_sc_by` varchar(150) DEFAULT NULL,
  `kadep_sc_at` datetime DEFAULT NULL,
  `kadep_sc_catatan` text,
  `logistik_by` varchar(150) DEFAULT NULL,
  `logistik_at` datetime DEFAULT NULL,
  `logistik_catatan` text,
  `create_by` varchar(150) DEFAULT NULL,
  `create_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `update_by` varchar(150) DEFAULT NULL,
  `update_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbso_activity_log`
--

CREATE TABLE `tbso_activity_log` (
  `id` int NOT NULL,
  `no_so` varchar(50) DEFAULT NULL,
  `no_faktur` varchar(30) DEFAULT NULL,
  `aksi` varchar(50) NOT NULL,
  `keterangan` text,
  `detail_produk` text,
  `dilakukan_oleh` varchar(100) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbso_approval_harga`
--

CREATE TABLE `tbso_approval_harga` (
  `id` int NOT NULL,
  `id_so` int NOT NULL,
  `id_so_detail` int NOT NULL,
  `harga_lama` decimal(15,2) NOT NULL,
  `harga_baru` decimal(15,2) NOT NULL,
  `requested_by` varchar(100) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `approved_by` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbso_cancel_partial_request`
--

CREATE TABLE `tbso_cancel_partial_request` (
  `id` int NOT NULL,
  `id_so` int NOT NULL,
  `id_so_detail` int NOT NULL,
  `qty_cancel` decimal(15,3) NOT NULL,
  `status` enum('pending','approved','rejected') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'pending',
  `request_by` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `request_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `approve_by` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `approve_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbso_faktur_detail`
--

CREATE TABLE `tbso_faktur_detail` (
  `id` int NOT NULL,
  `id_faktur` int NOT NULL COMMENT 'FK ke tbso_faktur_penjualan',
  `no_faktur` varchar(30) NOT NULL,
  `id_so` int NOT NULL COMMENT 'FK ke tbso_sales_order',
  `id_so_detail` int NOT NULL COMMENT 'FK ke tbso_sales_order_detail.id',
  `kd_barang` varchar(50) NOT NULL,
  `nama_barang` varchar(200) DEFAULT NULL,
  `no_lot` varchar(50) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `qty` decimal(15,3) NOT NULL COMMENT 'Qty yg difakturkan (pcs)',
  `qty_box` decimal(15,3) NOT NULL DEFAULT '0.000',
  `qty_satuan` decimal(15,3) NOT NULL DEFAULT '0.000',
  `isi_per_box` int NOT NULL DEFAULT '1',
  `satuan` varchar(20) DEFAULT NULL,
  `hrg_satuan` decimal(18,2) NOT NULL DEFAULT '0.00',
  `hrg_pokok` decimal(18,2) NOT NULL DEFAULT '0.00',
  `disc` decimal(5,2) NOT NULL DEFAULT '0.00',
  `pajak` decimal(5,2) NOT NULL DEFAULT '0.00',
  `subtotal_before_disc` decimal(15,2) NOT NULL DEFAULT '0.00',
  `subtotal_after_disc` decimal(15,2) NOT NULL DEFAULT '0.00',
  `total_harga` decimal(18,2) NOT NULL DEFAULT '0.00',
  `berat_gram` decimal(12,4) NOT NULL DEFAULT '0.0000',
  `kubikasi_m3` decimal(12,6) NOT NULL DEFAULT '0.000000',
  `gudang_id` varchar(30) DEFAULT NULL,
  `create_by` varchar(50) DEFAULT NULL,
  `create_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Detail Baris Faktur Penjualan';

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbso_faktur_h_import`
--

CREATE TABLE `tbso_faktur_h_import` (
  `id_import_h` int NOT NULL,
  `no_faktur` varchar(50) NOT NULL COMMENT 'Nomor Faktur H',
  `parent_no_faktur` varchar(255) DEFAULT NULL COMMENT 'No Faktur Z Induk jika ada',
  `no_so` varchar(50) DEFAULT NULL COMMENT 'Nomor SO jika ada',
  `kd_customer` varchar(50) DEFAULT NULL COMMENT 'Kode Customer',
  `customer_name` varchar(255) NOT NULL COMMENT 'Nama Customer / Toko',
  `kontak_person` varchar(255) DEFAULT NULL COMMENT 'Kontak Person',
  `nama_toko` varchar(255) DEFAULT NULL COMMENT 'Nama Toko',
  `alamat` text COMMENT 'Alamat Pengantaran',
  `kota` varchar(100) DEFAULT NULL COMMENT 'Kota / Regional',
  `kd_rute` varchar(50) DEFAULT 'SBY' COMMENT 'Kode Rute / Jabatan',
  `tanggal_faktur` date NOT NULL COMMENT 'Tanggal Faktur',
  `tanggal_jatuh_tempo` date DEFAULT NULL COMMENT 'Tanggal Jatuh Tempo',
  `tempo` int DEFAULT '30' COMMENT 'Tempo Pembayaran (Hari)',
  `salesman` varchar(100) DEFAULT NULL COMMENT 'Nama Salesman',
  `catatan` text COMMENT 'Catatan / Keterangan Faktur',
  `total_item` int DEFAULT '0',
  `total_qty` decimal(15,3) DEFAULT '0.000',
  `total_tonase` decimal(12,4) DEFAULT '0.0000',
  `total_kubikasi` decimal(12,6) DEFAULT '0.000000',
  `grand_total` decimal(18,2) DEFAULT '0.00',
  `total_bayar` decimal(18,2) NOT NULL DEFAULT '0.00',
  `sisa_tagihan` decimal(18,2) NOT NULL DEFAULT '0.00',
  `status_bayar` varchar(20) NOT NULL DEFAULT 'belum_lunas' COMMENT 'belum_lunas, sebagian, lunas',
  `tanggal_bayar` date DEFAULT NULL,
  `metode_pembayaran` varchar(100) DEFAULT NULL,
  `skema_potongan` int NOT NULL DEFAULT '20' COMMENT '0, 20, 40',
  `nominal_bruto` decimal(18,2) NOT NULL DEFAULT '0.00',
  `nominal_potongan` decimal(18,2) NOT NULL DEFAULT '0.00',
  `id_jurnal_q` int DEFAULT NULL,
  `nomor_jurnal_q` varchar(50) DEFAULT NULL,
  `id_jurnal_a` int DEFAULT NULL,
  `nomor_jurnal_a` varchar(50) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'imported',
  `import_batch` varchar(50) DEFAULT NULL,
  `create_by` varchar(100) NOT NULL,
  `create_at` datetime NOT NULL,
  `update_by` varchar(100) DEFAULT NULL,
  `update_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbso_faktur_h_import_detail`
--

CREATE TABLE `tbso_faktur_h_import_detail` (
  `id` int NOT NULL,
  `id_import_h` int NOT NULL COMMENT 'Relasi ke tbso_faktur_h_import.id_import_h',
  `no_faktur` varchar(50) NOT NULL COMMENT 'Nomor Faktur H',
  `kd_barang` varchar(50) DEFAULT NULL COMMENT 'Kode Barang',
  `nama_barang` varchar(255) NOT NULL COMMENT 'Nama Barang',
  `no_lot` varchar(50) DEFAULT NULL COMMENT 'Nomor Lot / Batch',
  `expired_date` date DEFAULT NULL COMMENT 'Tanggal Expired',
  `qty` decimal(15,3) NOT NULL DEFAULT '0.000',
  `qty_box` decimal(15,3) DEFAULT '0.000',
  `qty_pcs` decimal(15,3) DEFAULT '0.000',
  `isi_per_box` int DEFAULT '1',
  `satuan` varchar(20) DEFAULT 'PCS',
  `hrg_satuan` decimal(18,2) DEFAULT '0.00',
  `disc` decimal(5,2) DEFAULT '0.00',
  `pajak` decimal(5,2) DEFAULT '0.00',
  `subtotal_before_disc` decimal(15,2) DEFAULT '0.00',
  `subtotal_after_disc` decimal(15,2) DEFAULT '0.00',
  `total_harga` decimal(18,2) DEFAULT '0.00',
  `berat_gram` decimal(12,4) DEFAULT '0.0000',
  `create_by` varchar(100) NOT NULL,
  `create_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbso_faktur_h_import_pembayaran`
--

CREATE TABLE `tbso_faktur_h_import_pembayaran` (
  `id_pembayaran_h` int NOT NULL,
  `id_import_h` int NOT NULL COMMENT 'Relasi ke tbso_faktur_h_import.id_import_h',
  `no_faktur` varchar(50) NOT NULL COMMENT 'Nomor Faktur H',
  `parent_no_faktur` varchar(50) DEFAULT NULL COMMENT 'No Faktur Z Induk jika ada',
  `tanggal_pembayaran` date NOT NULL COMMENT 'Tanggal Pelunasan',
  `jumlah_bayar` decimal(18,2) NOT NULL DEFAULT '0.00' COMMENT 'Nominal Netto Faktur H yang dilunasi',
  `nominal_bruto` decimal(18,2) NOT NULL DEFAULT '0.00' COMMENT 'Nominal Bruto sebelum potongan',
  `nominal_potongan` decimal(18,2) NOT NULL DEFAULT '0.00' COMMENT 'Nominal Potongan (Tax / Fee)',
  `skema_potongan` int NOT NULL DEFAULT '20' COMMENT '0, 20, atau 40',
  `metode_pembayaran` varchar(100) NOT NULL DEFAULT 'Q Mandiri' COMMENT 'Nama akun Kas/Bank (Q Mandiri, Q Kas Ayat Silang, Q Kas, dll)',
  `keterangan` text,
  `id_jurnal_q` int DEFAULT NULL COMMENT 'ID Jurnal Pembayaran Acak (Q)',
  `nomor_jurnal_q` varchar(50) DEFAULT NULL COMMENT 'Nomor Jurnal Pembayaran Acak (Q)',
  `id_jurnal_a` int DEFAULT NULL COMMENT 'ID Jurnal Kas Masuk (A)',
  `nomor_jurnal_a` varchar(50) DEFAULT NULL COMMENT 'Nomor Jurnal Kas Masuk (A)',
  `import_batch` varchar(50) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'POSTED',
  `create_by` varchar(100) NOT NULL,
  `create_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbso_faktur_jurnal`
--

CREATE TABLE `tbso_faktur_jurnal` (
  `id` int NOT NULL,
  `id_faktur` int NOT NULL,
  `no_faktur` varchar(30) NOT NULL,
  `piutang_dagang` decimal(15,2) NOT NULL DEFAULT '0.00',
  `penjualan` decimal(15,2) NOT NULL DEFAULT '0.00',
  `ppn_keluar` decimal(15,2) NOT NULL DEFAULT '0.00',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbso_faktur_log`
--

CREATE TABLE `tbso_faktur_log` (
  `id` int NOT NULL,
  `no_so` varchar(50) DEFAULT NULL,
  `no_faktur` varchar(50) DEFAULT NULL,
  `id_faktur` int DEFAULT NULL,
  `aksi` varchar(50) NOT NULL,
  `keterangan` text,
  `detail_produk` text,
  `dilakukan_oleh` varchar(100) NOT NULL DEFAULT 'system',
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbso_faktur_penjualan`
--

CREATE TABLE `tbso_faktur_penjualan` (
  `id_faktur` int NOT NULL,
  `no_faktur` varchar(30) NOT NULL COMMENT 'e.g. INV/202506/0001',
  `id_so` int NOT NULL COMMENT 'FK ke tbso_sales_order.id_so',
  `id_trip` int DEFAULT NULL,
  `is_additional_load` tinyint(1) NOT NULL DEFAULT '0',
  `no_so` varchar(30) NOT NULL,
  `kd_customer` varchar(50) NOT NULL,
  `customer_name` varchar(150) DEFAULT NULL,
  `gudang_id` varchar(30) DEFAULT NULL,
  `tanggal_faktur` date NOT NULL,
  `tanggal_selesai_do` date DEFAULT NULL,
  `total_tonase` decimal(15,3) NOT NULL DEFAULT '0.000',
  `total_kubikasi` decimal(15,5) NOT NULL DEFAULT '0.00000',
  `catatan` text,
  `status` enum('draft','confirmed','proses_do','selesai','selesai_do','cancelled') NOT NULL DEFAULT 'confirmed' COMMENT 'draft | confirmed | proses_do | selesai | cancelled',
  `so_source` varchar(20) NOT NULL DEFAULT 'SALES',
  `create_by` varchar(50) DEFAULT NULL,
  `create_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `update_by` varchar(50) DEFAULT NULL,
  `update_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `tanggal_jatuh_tempo` date DEFAULT NULL,
  `salesman` varchar(100) DEFAULT NULL,
  `cara_pembayaran` varchar(20) DEFAULT 'cash',
  `is_test_market` tinyint(1) NOT NULL DEFAULT '0',
  `jtempo` tinyint UNSIGNED NOT NULL DEFAULT '0',
  `tempo` int NOT NULL DEFAULT '0',
  `parent_id_faktur` int DEFAULT NULL,
  `is_split_parent` tinyint(1) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Header Faktur Penjualan dari Sales Order';

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbso_faktur_z_pecah`
--

CREATE TABLE `tbso_faktur_z_pecah` (
  `id_pecah` int NOT NULL,
  `no_faktur` varchar(50) NOT NULL COMMENT 'Kode Faktur pecahan diawali H',
  `parent_id_faktur` int NOT NULL COMMENT 'ID Faktur Z Induk',
  `parent_no_faktur` varchar(50) NOT NULL COMMENT 'No Faktur Z Induk',
  `skema_potongan` int DEFAULT '20',
  `id_so` int NOT NULL,
  `no_so` varchar(50) NOT NULL,
  `kd_customer` varchar(50) NOT NULL COMMENT 'Customer Penerima Pecahan',
  `customer_name` varchar(255) NOT NULL,
  `gudang_id` varchar(50) DEFAULT NULL,
  `tanggal_faktur` date NOT NULL,
  `tanggal_jatuh_tempo` date DEFAULT NULL,
  `salesman` varchar(100) DEFAULT NULL,
  `cara_pembayaran` varchar(20) DEFAULT NULL,
  `jtempo` int DEFAULT '0',
  `tempo` int DEFAULT '0',
  `catatan` text,
  `status` varchar(20) NOT NULL DEFAULT 'confirmed',
  `total_bayar` decimal(18,2) DEFAULT '0.00',
  `sisa_tagihan` decimal(18,2) DEFAULT '0.00',
  `status_bayar` varchar(20) DEFAULT 'belum_lunas',
  `tanggal_bayar` date DEFAULT NULL,
  `metode_pembayaran` varchar(100) DEFAULT NULL,
  `nominal_bruto` decimal(18,2) DEFAULT '0.00',
  `nominal_potongan` decimal(18,2) DEFAULT '0.00',
  `id_jurnal_q` int DEFAULT NULL,
  `nomor_jurnal_q` varchar(50) DEFAULT NULL,
  `id_jurnal_a` int DEFAULT NULL,
  `nomor_jurnal_a` varchar(50) DEFAULT NULL,
  `id_jurnal_penjualan` bigint UNSIGNED DEFAULT NULL,
  `nomor_jurnal_penjualan` varchar(50) DEFAULT NULL,
  `id_jurnal_hpp` bigint UNSIGNED DEFAULT NULL,
  `nomor_jurnal_hpp` varchar(50) DEFAULT NULL,
  `total_tonase` decimal(12,4) DEFAULT '0.0000',
  `total_kubikasi` decimal(12,6) DEFAULT '0.000000',
  `create_by` varchar(100) NOT NULL,
  `create_at` datetime NOT NULL,
  `update_by` varchar(100) DEFAULT NULL,
  `update_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbso_faktur_z_pecah_detail`
--

CREATE TABLE `tbso_faktur_z_pecah_detail` (
  `id` int NOT NULL,
  `id_pecah` int NOT NULL COMMENT 'Relasi ke tbso_faktur_z_pecah.id_pecah',
  `no_faktur` varchar(50) NOT NULL COMMENT 'Kode Faktur pecahan H',
  `parent_id_faktur` int NOT NULL,
  `parent_no_faktur` varchar(50) NOT NULL,
  `id_faktur_detail_parent` int DEFAULT NULL COMMENT 'ID baris tbso_faktur_detail induk',
  `id_so` int NOT NULL,
  `id_so_detail` int NOT NULL,
  `kd_barang` varchar(50) NOT NULL,
  `nama_barang` varchar(255) NOT NULL,
  `no_lot` varchar(50) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `qty` decimal(15,3) NOT NULL DEFAULT '0.000',
  `qty_box` decimal(15,3) DEFAULT '0.000',
  `qty_satuan` decimal(15,3) DEFAULT '0.000',
  `isi_per_box` int DEFAULT '1',
  `satuan` varchar(20) DEFAULT NULL,
  `hrg_satuan` decimal(18,2) DEFAULT '0.00',
  `hrg_pokok` decimal(18,2) DEFAULT '0.00',
  `disc` decimal(5,2) DEFAULT '0.00',
  `pajak` decimal(5,2) DEFAULT '0.00',
  `subtotal_before_disc` decimal(15,2) DEFAULT '0.00',
  `subtotal_after_disc` decimal(15,2) DEFAULT '0.00',
  `total_harga` decimal(18,2) DEFAULT '0.00',
  `berat_gram` decimal(12,4) DEFAULT '0.0000',
  `kubikasi_m3` decimal(12,6) DEFAULT '0.000000',
  `gudang_id` varchar(50) DEFAULT NULL,
  `create_by` varchar(100) NOT NULL,
  `create_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbso_sales_order`
--

CREATE TABLE `tbso_sales_order` (
  `id_so` int NOT NULL,
  `no_so` varchar(30) DEFAULT NULL,
  `tanggal_transaksi` date NOT NULL,
  `kd_customer` varchar(50) DEFAULT NULL,
  `kd_rute` varchar(50) DEFAULT NULL,
  `id_trip` int DEFAULT NULL,
  `is_additional_load` tinyint(1) NOT NULL DEFAULT '0',
  `loading_tgl_pengiriman` date DEFAULT NULL,
  `loading_jenis_pengiriman` varchar(30) NOT NULL DEFAULT 'expedisi_kantor',
  `loading_driver` varchar(100) DEFAULT NULL,
  `loading_nolambung` varchar(100) DEFAULT NULL,
  `loading_urutan` int NOT NULL DEFAULT '0',
  `customer_name` varchar(150) NOT NULL,
  `gudang_id` varchar(30) NOT NULL,
  `jumlah_item` int NOT NULL DEFAULT '0',
  `total_tonase` decimal(15,3) NOT NULL DEFAULT '0.000',
  `total_kubikasi` decimal(15,5) NOT NULL DEFAULT '0.00000',
  `batas_tonase` decimal(15,3) DEFAULT NULL,
  `batas_kubikasi` decimal(15,5) DEFAULT NULL,
  `status` enum('draft','waiting_approval','approved','open','sedang_verifikasi','siap_faktur','partial','partial_delivered','in_delivery','completed','cancelled') NOT NULL DEFAULT 'draft',
  `so_source` varchar(20) NOT NULL DEFAULT 'SALES',
  `catatan` text,
  `cara_pembayaran` varchar(20) DEFAULT 'cash',
  `is_faktur_z` tinyint(1) NOT NULL DEFAULT '0',
  `is_test_market` tinyint(1) NOT NULL DEFAULT '0',
  `create_by` varchar(50) NOT NULL,
  `create_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `update_by` varchar(50) DEFAULT NULL,
  `update_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `approve_by` varchar(100) DEFAULT NULL,
  `no_faktur` varchar(30) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbso_sales_order_detail`
--

CREATE TABLE `tbso_sales_order_detail` (
  `id` int NOT NULL,
  `id_so` int DEFAULT NULL COMMENT 'FK ke tbso_sales_order.id_so',
  `no_so` varchar(30) NOT NULL,
  `produk_id` varchar(50) NOT NULL,
  `kd_barang` varchar(50) NOT NULL,
  `nama_barang` varchar(200) NOT NULL,
  `qty` decimal(15,3) NOT NULL,
  `qty_box` decimal(15,3) NOT NULL DEFAULT '0.000',
  `qty_satuan` decimal(15,3) NOT NULL DEFAULT '0.000',
  `isi_per_box` int NOT NULL DEFAULT '1',
  `satuan` varchar(20) NOT NULL,
  `expired_date` date NOT NULL,
  `no_lot` varchar(50) DEFAULT NULL,
  `pajak` decimal(5,2) NOT NULL DEFAULT '0.00',
  `disc` decimal(5,2) NOT NULL DEFAULT '0.00',
  `subtotal_before_disc` decimal(15,2) NOT NULL DEFAULT '0.00',
  `subtotal_after_disc` decimal(15,2) NOT NULL DEFAULT '0.00',
  `hrg_satuan` decimal(18,2) NOT NULL,
  `hrg_pokok` decimal(18,2) NOT NULL DEFAULT '0.00',
  `total_harga` decimal(18,2) NOT NULL,
  `berat_gram` decimal(12,4) NOT NULL DEFAULT '0.0000',
  `kubikasi_m3` decimal(12,6) NOT NULL DEFAULT '0.000000',
  `kode_akun` varchar(20) DEFAULT NULL,
  `create_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `create_by` varchar(50) NOT NULL,
  `qty_faktur` int DEFAULT '0',
  `qty_siap_faktur` decimal(12,3) DEFAULT NULL,
  `qty_tidak_terkirim` decimal(12,3) NOT NULL DEFAULT '0.000',
  `verifikasi_loading_status` varchar(20) NOT NULL DEFAULT 'pending',
  `verifikasi_loading_note` text,
  `verifikasi_loading_by` varchar(50) DEFAULT NULL,
  `verifikasi_loading_at` datetime DEFAULT NULL,
  `checker_loaded` tinyint(1) NOT NULL DEFAULT '0',
  `qty_checker_loaded` decimal(15,3) DEFAULT NULL,
  `qty_outstanding` int DEFAULT '0',
  `approve_by` varchar(100) DEFAULT NULL,
  `is_nego` tinyint(1) NOT NULL DEFAULT '0',
  `no_faktur` varchar(30) DEFAULT NULL,
  `qty_delivered` decimal(15,3) NOT NULL DEFAULT '0.000',
  `ref_no` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_access_log`
--

CREATE TABLE `tb_access_log` (
  `id` bigint UNSIGNED NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `device_type` varchar(50) NOT NULL DEFAULT 'Desktop',
  `device_brand` varchar(100) DEFAULT NULL,
  `os` varchar(100) DEFAULT NULL,
  `browser` varchar(100) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `district` varchar(150) DEFAULT NULL,
  `region` varchar(100) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `country_code` varchar(10) DEFAULT NULL,
  `isp` varchar(150) DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `accuracy` int DEFAULT NULL,
  `location_source` varchar(20) NOT NULL DEFAULT 'IP',
  `user_agent` text,
  `url_accessed` text NOT NULL,
  `http_method` varchar(10) NOT NULL DEFAULT 'GET',
  `is_ajax` tinyint(1) NOT NULL DEFAULT '0',
  `username` varchar(100) DEFAULT 'Guest',
  `nama_user` varchar(150) DEFAULT NULL,
  `id_karyawan` int DEFAULT NULL,
  `referrer` text,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_akses_menu`
--

CREATE TABLE `tb_akses_menu` (
  `id` bigint NOT NULL,
  `akses_lv_id` int DEFAULT NULL,
  `id_menu` int NOT NULL DEFAULT '0',
  `menu_id` int DEFAULT NULL,
  `can_view` tinyint(1) DEFAULT '0',
  `can_add` tinyint(1) DEFAULT '0',
  `can_edit` tinyint(1) DEFAULT '0',
  `can_delete` tinyint(1) DEFAULT '0',
  `can_approve` tinyint(1) DEFAULT '0',
  `can_print` tinyint(1) DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_customer`
--

CREATE TABLE `tb_customer` (
  `id` int NOT NULL,
  `kd_customer` varchar(25) NOT NULL,
  `nama_customer` text,
  `nama_sales` varchar(100) DEFAULT NULL,
  `nama_kios` text,
  `plafon_aktif` decimal(16,2) DEFAULT NULL,
  `plafon_updated_at` datetime DEFAULT NULL,
  `alamat_kios` text,
  `telp1` text,
  `telp2` text,
  `regional` text,
  `kd_rute` varchar(100) DEFAULT NULL,
  `jam_buka_tutup` text NOT NULL,
  `karakteristik_kios` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_customer_acak`
--

CREATE TABLE `tb_customer_acak` (
  `id` int NOT NULL,
  `kd_customer` varchar(50) NOT NULL,
  `nama_toko` varchar(255) NOT NULL,
  `kd_customer_induk` varchar(50) DEFAULT NULL,
  `kontak_person` varchar(255) NOT NULL,
  `alamat` text,
  `kota` varchar(100) DEFAULT NULL,
  `nik` varchar(50) DEFAULT NULL,
  `npwp` varchar(50) DEFAULT NULL,
  `nominal_terpakai_awal` decimal(18,2) NOT NULL DEFAULT '0.00',
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_customer_acak_bck`
--

CREATE TABLE `tb_customer_acak_bck` (
  `id` int NOT NULL,
  `kd_customer` varchar(50) NOT NULL,
  `nama_toko` varchar(255) NOT NULL,
  `kd_customer_induk` varchar(50) DEFAULT NULL,
  `kontak_person` varchar(255) NOT NULL,
  `alamat` text,
  `kota` varchar(100) DEFAULT NULL,
  `nik` varchar(50) DEFAULT NULL,
  `npwp` varchar(50) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_gudang`
--

CREATE TABLE `tb_gudang` (
  `id_gudang` int NOT NULL,
  `nama_gudang` varchar(100) NOT NULL,
  `tipe` enum('INDUK','ECERAN','EXPIRED') NOT NULL,
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_gudang_wilayah`
--

CREATE TABLE `tb_gudang_wilayah` (
  `id_wilayah` int NOT NULL,
  `id_gudang` int NOT NULL,
  `nama_wilayah` varchar(100) NOT NULL,
  `is_active` tinyint(1) DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_karyawan`
--

CREATE TABLE `tb_karyawan` (
  `id` int NOT NULL,
  `nik` varchar(25) DEFAULT NULL,
  `nm_karyawan` text,
  `departemen` varchar(20) DEFAULT NULL,
  `jobdesk` text,
  `username` varchar(255) DEFAULT NULL,
  `faktur_prefix` varchar(4) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `tim` int NOT NULL,
  `wilayah` int NOT NULL,
  `akses_lv` int DEFAULT NULL,
  `akses_lv_id` int DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `departemen_id` int DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `jobdesk_id` int DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `status_karyawan` enum('AKTIF','NONAKTIF') DEFAULT 'AKTIF',
  `tim_id` int DEFAULT NULL,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `wilayah_id` varchar(225) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_login_log`
--

CREATE TABLE `tb_login_log` (
  `id` bigint NOT NULL,
  `id_karyawan` int DEFAULT NULL,
  `username` varchar(255) DEFAULT NULL,
  `ip_address` varchar(100) DEFAULT NULL,
  `browser` text,
  `platform` varchar(100) DEFAULT NULL,
  `status_login` enum('SUCCESS','FAILED') DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_lpb_revision_request`
--

CREATE TABLE `tb_lpb_revision_request` (
  `id_request` int NOT NULL,
  `no_request` varchar(50) NOT NULL,
  `id_lpb` int NOT NULL,
  `nomor_lpb` varchar(50) DEFAULT NULL,
  `kd_po` varchar(100) DEFAULT NULL,
  `no_po` varchar(100) DEFAULT NULL,
  `kd_supplier` varchar(100) DEFAULT NULL,
  `nama_supplier` varchar(255) DEFAULT NULL,
  `gudang_id` varchar(30) DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'REQUESTED',
  `alasan_revisi` text,
  `total_faktur` int NOT NULL DEFAULT '0',
  `total_item` int NOT NULL DEFAULT '0',
  `total_qty_terjual` decimal(18,2) NOT NULL DEFAULT '0.00',
  `requested_by` varchar(100) DEFAULT NULL,
  `requested_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `accounting_by` varchar(100) DEFAULT NULL,
  `accounting_at` datetime DEFAULT NULL,
  `purchasing_by` varchar(100) DEFAULT NULL,
  `purchasing_at` datetime DEFAULT NULL,
  `completed_by` varchar(100) DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_lpb_revision_request_detail`
--

CREATE TABLE `tb_lpb_revision_request_detail` (
  `id_detail` int NOT NULL,
  `id_request` int NOT NULL,
  `id_lpb` int NOT NULL,
  `id_detail_lpb` int DEFAULT NULL,
  `source_table` varchar(50) NOT NULL,
  `source_pk` varchar(50) DEFAULT NULL,
  `id_faktur` int DEFAULT NULL,
  `id_faktur_detail` int DEFAULT NULL,
  `no_faktur` varchar(50) NOT NULL,
  `tanggal_faktur` date DEFAULT NULL,
  `status_faktur_before` varchar(30) DEFAULT NULL,
  `kd_barang` varchar(100) NOT NULL,
  `nama_barang` varchar(255) DEFAULT NULL,
  `no_lot` varchar(100) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `qty_lpb` decimal(18,2) NOT NULL DEFAULT '0.00',
  `qty_terjual` decimal(18,2) NOT NULL DEFAULT '0.00',
  `status` varchar(30) NOT NULL DEFAULT 'REQUESTED',
  `unpost_by` varchar(100) DEFAULT NULL,
  `unpost_at` datetime DEFAULT NULL,
  `catatan_accounting` text,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_lpb_revision_request_log`
--

CREATE TABLE `tb_lpb_revision_request_log` (
  `id_log` int NOT NULL,
  `id_request` int NOT NULL,
  `action_type` varchar(50) NOT NULL,
  `status_before` varchar(30) DEFAULT NULL,
  `status_after` varchar(30) DEFAULT NULL,
  `keterangan` text,
  `data_before` longtext,
  `data_after` longtext,
  `dilakukan_oleh` varchar(100) DEFAULT NULL,
  `dilakukan_pada` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_menu`
--

CREATE TABLE `tb_menu` (
  `id` int NOT NULL,
  `nama_menu` varchar(100) DEFAULT NULL,
  `url_menu` varchar(255) DEFAULT NULL,
  `icon_menu` varchar(100) DEFAULT NULL,
  `urutan` int DEFAULT '0',
  `is_active` tinyint(1) DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_pengajuan_od`
--

CREATE TABLE `tb_pengajuan_od` (
  `id` int NOT NULL,
  `id_customer` varchar(50) DEFAULT NULL,
  `customer_name` varchar(150) DEFAULT NULL,
  `tanggal_pengajuan` date NOT NULL,
  `target_tanggal_jatuh_tempo` date DEFAULT NULL,
  `progres_penyelesaian` varchar(255) DEFAULT NULL,
  `sisa_nota` varchar(255) DEFAULT NULL,
  `komitmen_penyelesaian` text,
  `catatan` text,
  `lampiran_sc` varchar(255) DEFAULT NULL,
  `lampiran_mngtc` varchar(255) DEFAULT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'pending_mngsc',
  `approval_mngsc_by` varchar(100) DEFAULT NULL,
  `approval_mngsc_at` datetime DEFAULT NULL,
  `catatan_mngsc` text,
  `approval_mngtc_by` varchar(100) DEFAULT NULL,
  `approval_mngtc_at` datetime DEFAULT NULL,
  `catatan_mngtc` text,
  `approval_kadepsc_by` varchar(100) DEFAULT NULL,
  `approval_kadepsc_at` datetime DEFAULT NULL,
  `catatan_kadepsc` text,
  `create_by` varchar(100) NOT NULL,
  `create_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `update_by` varchar(100) DEFAULT NULL,
  `update_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_pengajuan_od_faktur`
--

CREATE TABLE `tb_pengajuan_od_faktur` (
  `id` int NOT NULL,
  `id_pengajuan` int NOT NULL,
  `id_faktur` int NOT NULL,
  `no_faktur` varchar(30) NOT NULL,
  `tempo_lama` int NOT NULL,
  `tempo_baru` int NOT NULL,
  `tanggal_jatuh_tempo_baru` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_rutecs`
--

CREATE TABLE `tb_rutecs` (
  `id_rute` int NOT NULL,
  `kd_rute` text NOT NULL,
  `keterangan` text NOT NULL,
  `jenis_rute` enum('LK','KK') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_test_market_position`
--

CREATE TABLE `tb_test_market_position` (
  `id_position` bigint UNSIGNED NOT NULL,
  `id_faktur` int NOT NULL,
  `id_faktur_detail` int NOT NULL,
  `id_so` int DEFAULT NULL,
  `no_faktur` varchar(30) NOT NULL,
  `no_so` varchar(30) DEFAULT NULL,
  `kd_customer` varchar(50) NOT NULL,
  `customer_name` varchar(150) DEFAULT NULL,
  `kd_barang` varchar(50) NOT NULL,
  `nama_barang` varchar(200) DEFAULT NULL,
  `no_lot` varchar(50) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `satuan` varchar(20) DEFAULT NULL,
  `gudang_asal_id` varchar(30) DEFAULT NULL,
  `gudang_test_market_id` int NOT NULL,
  `qty_titip` decimal(15,3) NOT NULL DEFAULT '0.000',
  `qty_terjual` decimal(15,3) NOT NULL DEFAULT '0.000',
  `qty_sisa` decimal(15,3) NOT NULL DEFAULT '0.000',
  `harga_jual` decimal(18,2) NOT NULL DEFAULT '0.00',
  `harga_pokok` decimal(18,2) NOT NULL DEFAULT '0.00',
  `status` enum('DI_KIOS','SEBAGIAN','HABIS','DIBATALKAN') NOT NULL DEFAULT 'DI_KIOS',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_test_market_realisasi`
--

CREATE TABLE `tb_test_market_realisasi` (
  `id_realisasi` bigint UNSIGNED NOT NULL,
  `id_position` bigint UNSIGNED NOT NULL,
  `id_pembayaran` int UNSIGNED NOT NULL,
  `id_faktur` int NOT NULL,
  `id_faktur_detail` int NOT NULL,
  `no_faktur` varchar(30) NOT NULL,
  `no_faktur_realisasi` varchar(50) DEFAULT NULL,
  `kd_customer` varchar(50) NOT NULL,
  `kd_barang` varchar(50) NOT NULL,
  `qty` decimal(15,3) NOT NULL,
  `harga_satuan` decimal(18,2) NOT NULL DEFAULT '0.00',
  `subtotal` decimal(18,2) NOT NULL DEFAULT '0.00',
  `tanggal_realisasi` date NOT NULL,
  `status` enum('POSTED','DIBATALKAN') NOT NULL DEFAULT 'POSTED',
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_wilayah`
--

CREATE TABLE `tb_wilayah` (
  `id` int NOT NULL,
  `nama_wilayah` varchar(100) NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indeks untuk tabel yang dibuang
--

--
-- Indeks untuk tabel `tberp_stock_batch`
--
ALTER TABLE `tberp_stock_batch`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_batch` (`kd_barang`,`gudang_id`,`no_lot`,`expired_date`);

--
-- Indeks untuk tabel `tbkeu_akun`
--
ALTER TABLE `tbkeu_akun`
  ADD PRIMARY KEY (`id_akun`),
  ADD UNIQUE KEY `uk_tbkeu_akun_kode` (`kode_akun`),
  ADD KEY `idx_tbkeu_akun_klasifikasi` (`id_klasifikasi`),
  ADD KEY `idx_tbkeu_akun_parent` (`parent_id`),
  ADD KEY `idx_tbkeu_akun_tipe_status` (`tipe_akun`,`is_active`);

--
-- Indeks untuk tabel `tbkeu_jenis_jurnal`
--
ALTER TABLE `tbkeu_jenis_jurnal`
  ADD PRIMARY KEY (`id_jenis_jurnal`),
  ADD UNIQUE KEY `uk_tbkeu_jenis_jurnal_kode` (`kode_jenis_jurnal`),
  ADD KEY `idx_tbkeu_jenis_jurnal_active` (`is_active`);

--
-- Indeks untuk tabel `tbkeu_jurnal`
--
ALTER TABLE `tbkeu_jurnal`
  ADD PRIMARY KEY (`id_jurnal`),
  ADD UNIQUE KEY `uk_tbkeu_jurnal_nomor` (`nomor_jurnal`),
  ADD UNIQUE KEY `uk_tbkeu_jurnal_idempotency` (`idempotency_key`),
  ADD UNIQUE KEY `uk_tbkeu_jurnal_source_event` (`source_module`,`source_type`,`source_id`,`posting_event`),
  ADD KEY `idx_tbkeu_jurnal_tanggal` (`tanggal_transaksi`),
  ADD KEY `idx_tbkeu_jurnal_periode` (`id_periode`),
  ADD KEY `idx_tbkeu_jurnal_jenis` (`id_jenis_jurnal`),
  ADD KEY `idx_tbkeu_jurnal_status` (`status`),
  ADD KEY `idx_tbkeu_jurnal_source` (`source_module`,`source_type`,`source_id`,`source_no`),
  ADD KEY `idx_tbkeu_jurnal_reversal` (`reversal_of_journal_id`);

--
-- Indeks untuk tabel `tbkeu_jurnal_detail`
--
ALTER TABLE `tbkeu_jurnal_detail`
  ADD PRIMARY KEY (`id_jurnal_detail`),
  ADD UNIQUE KEY `uk_tbkeu_jurnal_detail_baris` (`id_jurnal`,`nomor_baris`),
  ADD KEY `idx_tbkeu_jurnal_detail_akun` (`id_akun`),
  ADD KEY `idx_tbkeu_jurnal_detail_dokumen` (`nomor_dokumen`);

--
-- Indeks untuk tabel `tbkeu_kelompok_dagang`
--
ALTER TABLE `tbkeu_kelompok_dagang`
  ADD PRIMARY KEY (`NOINDEX`);

--
-- Indeks untuk tabel `tbkeu_klasifikasi_akun`
--
ALTER TABLE `tbkeu_klasifikasi_akun`
  ADD PRIMARY KEY (`id_klasifikasi`),
  ADD UNIQUE KEY `uk_tbkeu_klasifikasi_kode` (`kode_klasifikasi`);

--
-- Indeks untuk tabel `tbkeu_nomor_dokumen`
--
ALTER TABLE `tbkeu_nomor_dokumen`
  ADD PRIMARY KEY (`id_nomor`),
  ADD UNIQUE KEY `uk_tbkeu_nomor_dokumen` (`kode_jenis_jurnal`,`periode_yyyymm`);

--
-- Indeks untuk tabel `tbkeu_pembayaran_faktur`
--
ALTER TABLE `tbkeu_pembayaran_faktur`
  ADD PRIMARY KEY (`id_pembayaran`),
  ADD KEY `id_faktur` (`id_faktur`),
  ADD KEY `no_faktur` (`no_faktur`);

--
-- Indeks untuk tabel `tbkeu_sub_klasifikasi_akun`
--
ALTER TABLE `tbkeu_sub_klasifikasi_akun`
  ADD PRIMARY KEY (`id_sub_klasifikasi`),
  ADD UNIQUE KEY `uk_tbkeu_sub_klasifikasi_kode` (`kode_sub_klasifikasi`),
  ADD KEY `idx_tbkeu_sub_klasifikasi_klasifikasi` (`id_klasifikasi`),
  ADD KEY `idx_tbkeu_sub_klasifikasi_header` (`id_akun_header`),
  ADD KEY `idx_tbkeu_sub_klasifikasi_batch` (`id_batch`);

--
-- Indeks untuk tabel `tbpo_barang`
--
ALTER TABLE `tbpo_barang`
  ADD PRIMARY KEY (`id_barang`),
  ADD KEY `idx_kode_barang` (`kode_barang`),
  ADD KEY `idx_kd_suplier` (`kd_suplier`);

--
-- Indeks untuk tabel `tbrp_activity_log`
--
ALTER TABLE `tbrp_activity_log`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `idx_no_referensi` (`no_referensi`),
  ADD KEY `idx_tipe_referensi` (`tipe_referensi`),
  ADD KEY `idx_aksi` (`aksi`),
  ADD KEY `idx_user_by` (`user_by`);

--
-- Indeks untuk tabel `tbrp_retur_penjualan_detail`
--
ALTER TABLE `tbrp_retur_penjualan_detail`
  ADD PRIMARY KEY (`id_retur_detail`),
  ADD KEY `idx_id_retur` (`id_retur`);

--
-- Indeks untuk tabel `tbrp_retur_penjualan_header`
--
ALTER TABLE `tbrp_retur_penjualan_header`
  ADD PRIMARY KEY (`id_retur`),
  ADD UNIQUE KEY `uq_no_retur` (`no_retur`),
  ADD KEY `idx_id_spr_retur` (`id_spr`),
  ADD KEY `idx_status_retur` (`status_retur`);

--
-- Indeks untuk tabel `tbrp_spr_detail`
--
ALTER TABLE `tbrp_spr_detail`
  ADD PRIMARY KEY (`id_spr_detail`),
  ADD KEY `idx_id_spr` (`id_spr`);

--
-- Indeks untuk tabel `tbrp_spr_header`
--
ALTER TABLE `tbrp_spr_header`
  ADD PRIMARY KEY (`id_spr`),
  ADD UNIQUE KEY `uq_no_spr` (`no_spr`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_create_by` (`create_by`);

--
-- Indeks untuk tabel `tbso_activity_log`
--
ALTER TABLE `tbso_activity_log`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tbso_approval_harga`
--
ALTER TABLE `tbso_approval_harga`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_so` (`id_so`),
  ADD KEY `id_so_detail` (`id_so_detail`),
  ADD KEY `status` (`status`);

--
-- Indeks untuk tabel `tbso_cancel_partial_request`
--
ALTER TABLE `tbso_cancel_partial_request`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_cpreq_id_so` (`id_so`),
  ADD KEY `fk_cpreq_id_so_detail` (`id_so_detail`);

--
-- Indeks untuk tabel `tbso_faktur_detail`
--
ALTER TABLE `tbso_faktur_detail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_id_faktur` (`id_faktur`),
  ADD KEY `idx_no_faktur` (`no_faktur`),
  ADD KEY `idx_id_so` (`id_so`),
  ADD KEY `idx_id_so_detail` (`id_so_detail`),
  ADD KEY `idx_kd_barang` (`kd_barang`);

--
-- Indeks untuk tabel `tbso_faktur_h_import`
--
ALTER TABLE `tbso_faktur_h_import`
  ADD PRIMARY KEY (`id_import_h`),
  ADD KEY `idx_no_faktur` (`no_faktur`),
  ADD KEY `idx_tanggal_faktur` (`tanggal_faktur`),
  ADD KEY `idx_tgl_id` (`tanggal_faktur`,`id_import_h`),
  ADD KEY `idx_status_bayar` (`status_bayar`),
  ADD KEY `idx_kd_customer` (`kd_customer`);

--
-- Indeks untuk tabel `tbso_faktur_h_import_detail`
--
ALTER TABLE `tbso_faktur_h_import_detail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_id_import_h` (`id_import_h`),
  ADD KEY `idx_no_faktur` (`no_faktur`),
  ADD KEY `idx_kd_barang` (`kd_barang`);

--
-- Indeks untuk tabel `tbso_faktur_h_import_pembayaran`
--
ALTER TABLE `tbso_faktur_h_import_pembayaran`
  ADD PRIMARY KEY (`id_pembayaran_h`),
  ADD KEY `idx_id_import_h` (`id_import_h`),
  ADD KEY `idx_no_faktur` (`no_faktur`),
  ADD KEY `idx_tanggal_pembayaran` (`tanggal_pembayaran`),
  ADD KEY `idx_id_jurnal_q` (`id_jurnal_q`),
  ADD KEY `idx_id_jurnal_a` (`id_jurnal_a`);

--
-- Indeks untuk tabel `tbso_faktur_jurnal`
--
ALTER TABLE `tbso_faktur_jurnal`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_faktur_jurnal_id` (`id_faktur`);

--
-- Indeks untuk tabel `tbso_faktur_log`
--
ALTER TABLE `tbso_faktur_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_no_so` (`no_so`),
  ADD KEY `idx_no_faktur` (`no_faktur`),
  ADD KEY `idx_id_faktur` (`id_faktur`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indeks untuk tabel `tbso_faktur_penjualan`
--
ALTER TABLE `tbso_faktur_penjualan`
  ADD PRIMARY KEY (`id_faktur`),
  ADD UNIQUE KEY `no_faktur` (`no_faktur`),
  ADD KEY `idx_id_so` (`id_so`),
  ADD KEY `idx_no_so` (`no_so`),
  ADD KEY `idx_kd_cust` (`kd_customer`),
  ADD KEY `idx_faktur_trip` (`id_trip`);

--
-- Indeks untuk tabel `tbso_faktur_z_pecah`
--
ALTER TABLE `tbso_faktur_z_pecah`
  ADD PRIMARY KEY (`id_pecah`),
  ADD KEY `idx_no_faktur` (`no_faktur`),
  ADD KEY `idx_parent_id_faktur` (`parent_id_faktur`),
  ADD KEY `idx_id_so` (`id_so`),
  ADD KEY `idx_kd_customer` (`kd_customer`);

--
-- Indeks untuk tabel `tbso_faktur_z_pecah_detail`
--
ALTER TABLE `tbso_faktur_z_pecah_detail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_id_pecah` (`id_pecah`),
  ADD KEY `idx_no_faktur` (`no_faktur`),
  ADD KEY `idx_parent_id_faktur` (`parent_id_faktur`),
  ADD KEY `idx_kd_barang` (`kd_barang`);

--
-- Indeks untuk tabel `tbso_sales_order`
--
ALTER TABLE `tbso_sales_order`
  ADD PRIMARY KEY (`id_so`),
  ADD UNIQUE KEY `uk_tbso_sales_order_no_faktur` (`no_faktur`),
  ADD KEY `idx_so_status` (`status`),
  ADD KEY `idx_so_tanggal` (`tanggal_transaksi`),
  ADD KEY `idx_so_no_so` (`no_so`),
  ADD KEY `idx_so_trip` (`id_trip`);

--
-- Indeks untuk tabel `tbso_sales_order_detail`
--
ALTER TABLE `tbso_sales_order_detail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sod_idso` (`no_so`),
  ADD KEY `idx_sod_barang` (`kd_barang`),
  ADD KEY `idx_sod_no_faktur` (`no_faktur`);

--
-- Indeks untuk tabel `tb_access_log`
--
ALTER TABLE `tb_access_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_ip_address` (`ip_address`),
  ADD KEY `idx_username` (`username`),
  ADD KEY `idx_device_type` (`device_type`),
  ADD KEY `idx_city` (`city`),
  ADD KEY `idx_district` (`district`),
  ADD KEY `idx_country` (`country`),
  ADD KEY `idx_location_source` (`location_source`);

--
-- Indeks untuk tabel `tb_akses_menu`
--
ALTER TABLE `tb_akses_menu`
  ADD PRIMARY KEY (`id`),
  ADD KEY `akses_lv_id` (`akses_lv_id`),
  ADD KEY `menu_id` (`menu_id`);

--
-- Indeks untuk tabel `tb_customer`
--
ALTER TABLE `tb_customer`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_customer` (`kd_customer`),
  ADD KEY `idx_customer` (`kd_customer`);

--
-- Indeks untuk tabel `tb_customer_acak`
--
ALTER TABLE `tb_customer_acak`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_kd_customer` (`kd_customer`),
  ADD KEY `idx_nama_toko` (`nama_toko`),
  ADD KEY `idx_kd_customer_induk` (`kd_customer_induk`);

--
-- Indeks untuk tabel `tb_customer_acak_bck`
--
ALTER TABLE `tb_customer_acak_bck`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_kd_customer` (`kd_customer`),
  ADD KEY `idx_nama_toko` (`nama_toko`),
  ADD KEY `idx_kd_customer_induk` (`kd_customer_induk`);

--
-- Indeks untuk tabel `tb_gudang`
--
ALTER TABLE `tb_gudang`
  ADD PRIMARY KEY (`id_gudang`);

--
-- Indeks untuk tabel `tb_gudang_wilayah`
--
ALTER TABLE `tb_gudang_wilayah`
  ADD PRIMARY KEY (`id_wilayah`),
  ADD KEY `id_gudang` (`id_gudang`);

--
-- Indeks untuk tabel `tb_karyawan`
--
ALTER TABLE `tb_karyawan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_nik` (`nik`);

--
-- Indeks untuk tabel `tb_login_log`
--
ALTER TABLE `tb_login_log`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_lpb_revision_request`
--
ALTER TABLE `tb_lpb_revision_request`
  ADD PRIMARY KEY (`id_request`),
  ADD UNIQUE KEY `uk_no_request` (`no_request`),
  ADD KEY `idx_lpb_revision_lpb` (`id_lpb`),
  ADD KEY `idx_lpb_revision_status` (`status`),
  ADD KEY `idx_lpb_revision_requested_at` (`requested_at`);

--
-- Indeks untuk tabel `tb_lpb_revision_request_detail`
--
ALTER TABLE `tb_lpb_revision_request_detail`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `idx_lpb_revision_detail_request` (`id_request`),
  ADD KEY `idx_lpb_revision_detail_faktur` (`no_faktur`),
  ADD KEY `idx_lpb_revision_detail_source` (`source_table`,`source_pk`),
  ADD KEY `idx_lpb_revision_detail_status` (`status`);

--
-- Indeks untuk tabel `tb_lpb_revision_request_log`
--
ALTER TABLE `tb_lpb_revision_request_log`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `idx_lpb_revision_log_request` (`id_request`),
  ADD KEY `idx_lpb_revision_log_action` (`action_type`);

--
-- Indeks untuk tabel `tb_menu`
--
ALTER TABLE `tb_menu`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_pengajuan_od`
--
ALTER TABLE `tb_pengajuan_od`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_pengajuan_od_faktur`
--
ALTER TABLE `tb_pengajuan_od_faktur`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_pengajuan` (`id_pengajuan`);

--
-- Indeks untuk tabel `tb_rutecs`
--
ALTER TABLE `tb_rutecs`
  ADD PRIMARY KEY (`id_rute`),
  ADD KEY `idx_rute` (`kd_rute`(768));

--
-- Indeks untuk tabel `tb_test_market_position`
--
ALTER TABLE `tb_test_market_position`
  ADD PRIMARY KEY (`id_position`),
  ADD UNIQUE KEY `uk_test_market_faktur_detail` (`id_faktur_detail`),
  ADD KEY `idx_test_market_customer` (`kd_customer`,`status`),
  ADD KEY `idx_test_market_barang` (`kd_barang`,`status`),
  ADD KEY `idx_test_market_faktur` (`id_faktur`,`no_faktur`);

--
-- Indeks untuk tabel `tb_test_market_realisasi`
--
ALTER TABLE `tb_test_market_realisasi`
  ADD PRIMARY KEY (`id_realisasi`),
  ADD UNIQUE KEY `uk_test_market_pembayaran` (`id_pembayaran`),
  ADD KEY `idx_test_market_realisasi_position` (`id_position`,`status`),
  ADD KEY `idx_test_market_realisasi_tanggal` (`tanggal_realisasi`),
  ADD KEY `idx_no_faktur_realisasi` (`no_faktur_realisasi`);

--
-- Indeks untuk tabel `tb_wilayah`
--
ALTER TABLE `tb_wilayah`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `tberp_stock_batch`
--
ALTER TABLE `tberp_stock_batch`
  MODIFY `id` bigint NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_akun`
--
ALTER TABLE `tbkeu_akun`
  MODIFY `id_akun` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_jenis_jurnal`
--
ALTER TABLE `tbkeu_jenis_jurnal`
  MODIFY `id_jenis_jurnal` smallint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_jurnal`
--
ALTER TABLE `tbkeu_jurnal`
  MODIFY `id_jurnal` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_jurnal_detail`
--
ALTER TABLE `tbkeu_jurnal_detail`
  MODIFY `id_jurnal_detail` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_nomor_dokumen`
--
ALTER TABLE `tbkeu_nomor_dokumen`
  MODIFY `id_nomor` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_pembayaran_faktur`
--
ALTER TABLE `tbkeu_pembayaran_faktur`
  MODIFY `id_pembayaran` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_sub_klasifikasi_akun`
--
ALTER TABLE `tbkeu_sub_klasifikasi_akun`
  MODIFY `id_sub_klasifikasi` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_barang`
--
ALTER TABLE `tbpo_barang`
  MODIFY `id_barang` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbrp_activity_log`
--
ALTER TABLE `tbrp_activity_log`
  MODIFY `id_log` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbrp_retur_penjualan_detail`
--
ALTER TABLE `tbrp_retur_penjualan_detail`
  MODIFY `id_retur_detail` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbrp_retur_penjualan_header`
--
ALTER TABLE `tbrp_retur_penjualan_header`
  MODIFY `id_retur` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbrp_spr_detail`
--
ALTER TABLE `tbrp_spr_detail`
  MODIFY `id_spr_detail` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbrp_spr_header`
--
ALTER TABLE `tbrp_spr_header`
  MODIFY `id_spr` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbso_activity_log`
--
ALTER TABLE `tbso_activity_log`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbso_approval_harga`
--
ALTER TABLE `tbso_approval_harga`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbso_cancel_partial_request`
--
ALTER TABLE `tbso_cancel_partial_request`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbso_faktur_detail`
--
ALTER TABLE `tbso_faktur_detail`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbso_faktur_h_import`
--
ALTER TABLE `tbso_faktur_h_import`
  MODIFY `id_import_h` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbso_faktur_h_import_detail`
--
ALTER TABLE `tbso_faktur_h_import_detail`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbso_faktur_h_import_pembayaran`
--
ALTER TABLE `tbso_faktur_h_import_pembayaran`
  MODIFY `id_pembayaran_h` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbso_faktur_jurnal`
--
ALTER TABLE `tbso_faktur_jurnal`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbso_faktur_log`
--
ALTER TABLE `tbso_faktur_log`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbso_faktur_penjualan`
--
ALTER TABLE `tbso_faktur_penjualan`
  MODIFY `id_faktur` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbso_faktur_z_pecah`
--
ALTER TABLE `tbso_faktur_z_pecah`
  MODIFY `id_pecah` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbso_faktur_z_pecah_detail`
--
ALTER TABLE `tbso_faktur_z_pecah_detail`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbso_sales_order`
--
ALTER TABLE `tbso_sales_order`
  MODIFY `id_so` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbso_sales_order_detail`
--
ALTER TABLE `tbso_sales_order_detail`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_access_log`
--
ALTER TABLE `tb_access_log`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_akses_menu`
--
ALTER TABLE `tb_akses_menu`
  MODIFY `id` bigint NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_customer`
--
ALTER TABLE `tb_customer`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_customer_acak`
--
ALTER TABLE `tb_customer_acak`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_customer_acak_bck`
--
ALTER TABLE `tb_customer_acak_bck`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_gudang`
--
ALTER TABLE `tb_gudang`
  MODIFY `id_gudang` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_gudang_wilayah`
--
ALTER TABLE `tb_gudang_wilayah`
  MODIFY `id_wilayah` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_karyawan`
--
ALTER TABLE `tb_karyawan`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_login_log`
--
ALTER TABLE `tb_login_log`
  MODIFY `id` bigint NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_lpb_revision_request`
--
ALTER TABLE `tb_lpb_revision_request`
  MODIFY `id_request` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_lpb_revision_request_detail`
--
ALTER TABLE `tb_lpb_revision_request_detail`
  MODIFY `id_detail` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_lpb_revision_request_log`
--
ALTER TABLE `tb_lpb_revision_request_log`
  MODIFY `id_log` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_menu`
--
ALTER TABLE `tb_menu`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_pengajuan_od`
--
ALTER TABLE `tb_pengajuan_od`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_pengajuan_od_faktur`
--
ALTER TABLE `tb_pengajuan_od_faktur`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_rutecs`
--
ALTER TABLE `tb_rutecs`
  MODIFY `id_rute` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_test_market_position`
--
ALTER TABLE `tb_test_market_position`
  MODIFY `id_position` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_test_market_realisasi`
--
ALTER TABLE `tb_test_market_realisasi`
  MODIFY `id_realisasi` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_wilayah`
--
ALTER TABLE `tb_wilayah`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `tbso_cancel_partial_request`
--
ALTER TABLE `tbso_cancel_partial_request`
  ADD CONSTRAINT `fk_cpreq_id_so` FOREIGN KEY (`id_so`) REFERENCES `tbso_sales_order` (`id_so`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_cpreq_id_so_detail` FOREIGN KEY (`id_so_detail`) REFERENCES `tbso_sales_order_detail` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tb_pengajuan_od_faktur`
--
ALTER TABLE `tb_pengajuan_od_faktur`
  ADD CONSTRAINT `tb_pengajuan_od_faktur_ibfk_1` FOREIGN KEY (`id_pengajuan`) REFERENCES `tb_pengajuan_od` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
