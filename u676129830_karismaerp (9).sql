-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Waktu pembuatan: 16 Des 2026 pada 02.17
-- Versi server: 12.3.4-MariaDB-log
-- Versi PHP: 7.2.34

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `u676129830_karismaerp`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `cctv_tracking`
--

CREATE TABLE `cctv_tracking` (
  `id` int(10) UNSIGNED NOT NULL,
  `tgl` date NOT NULL,
  `lokasi` varchar(100) NOT NULL,
  `nama_kamera` varchar(100) NOT NULL,
  `ip_kamera` varchar(45) NOT NULL,
  `status` enum('Online','Offline') NOT NULL DEFAULT 'Offline',
  `status_rekaman` enum('Terekam','Tidak') NOT NULL DEFAULT 'Tidak',
  `keterangan` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `hrdga_checklist_kendaraan`
--

CREATE TABLE `hrdga_checklist_kendaraan` (
  `id` int(11) NOT NULL,
  `tanggal_check` date NOT NULL,
  `driver` varchar(100) DEFAULT NULL,
  `nopol` varchar(20) DEFAULT NULL,
  `no_lambung` varchar(50) DEFAULT NULL,
  `kilometer` int(11) DEFAULT NULL,
  `inputer` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `hrdga_checklist_kendaraan_detail`
--

CREATE TABLE `hrdga_checklist_kendaraan_detail` (
  `id` int(11) NOT NULL,
  `checklist_id` int(11) NOT NULL,
  `nama_part` varchar(100) DEFAULT NULL,
  `kondisi` enum('BAIK','TIDAK BAIK') DEFAULT 'BAIK',
  `keterangan` varchar(255) DEFAULT NULL,
  `kategori` varchar(50) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `hrdga_checkup_mekanik`
--

CREATE TABLE `hrdga_checkup_mekanik` (
  `id_ckup` int(11) NOT NULL,
  `nopol` varchar(25) NOT NULL,
  `tanggal` date NOT NULL,
  `jam` text NOT NULL,
  `kilometer` int(11) NOT NULL,
  `input_by` varchar(25) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `hrdga_checkup_mekanik_detail`
--

CREATE TABLE `hrdga_checkup_mekanik_detail` (
  `id_detail` int(11) NOT NULL,
  `id_ckup` int(11) NOT NULL,
  `id_kategori` int(11) NOT NULL,
  `id_detail_kat` int(11) NOT NULL,
  `status` text NOT NULL,
  `keterangan` text NOT NULL,
  `evident` text NOT NULL,
  `input_by` text NOT NULL,
  `input_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `hrdga_checkup_mekanik_kategori`
--

CREATE TABLE `hrdga_checkup_mekanik_kategori` (
  `id_kategori` int(11) NOT NULL,
  `nm_kategori` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `hrdga_checkup_mekanik_kategori_detail`
--

CREATE TABLE `hrdga_checkup_mekanik_kategori_detail` (
  `id_detail_kat` int(11) NOT NULL,
  `id_kategori` int(11) NOT NULL,
  `nm_detail` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `hrdga_checkup_mekanik_kategori_foto`
--

CREATE TABLE `hrdga_checkup_mekanik_kategori_foto` (
  `id` int(11) NOT NULL,
  `id_ckup` int(11) NOT NULL,
  `id_kategori` int(11) NOT NULL,
  `foto` varchar(255) NOT NULL,
  `input_by` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `hrdga_det_tracking_driver`
--

CREATE TABLE `hrdga_det_tracking_driver` (
  `id` int(11) NOT NULL,
  `norut` int(11) NOT NULL,
  `kd_deliveri` varchar(25) NOT NULL,
  `tgl_jalan` text NOT NULL,
  `kd_driver` varchar(25) NOT NULL,
  `kd_helper` varchar(25) NOT NULL,
  `kd_truk` varchar(25) NOT NULL,
  `destinasi` text NOT NULL,
  `jml_kios` int(11) NOT NULL,
  `tonase` double NOT NULL,
  `kubikasi` double NOT NULL,
  `sts_driver` varchar(25) NOT NULL,
  `keterangan` text NOT NULL,
  `nm_toko` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `hrdga_docsdig_access`
--

CREATE TABLE `hrdga_docsdig_access` (
  `username` varchar(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `user_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `hrdga_docsdig_audit`
--

CREATE TABLE `hrdga_docsdig_audit` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `document_id` int(10) UNSIGNED NOT NULL,
  `actor_id` int(11) NOT NULL,
  `action` varchar(24) NOT NULL,
  `previous_expiry` date DEFAULT NULL,
  `new_expiry` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `hrdga_docsdig_documents`
--

CREATE TABLE `hrdga_docsdig_documents` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(200) NOT NULL,
  `category` varchar(100) NOT NULL,
  `document_number` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `issued_on` date DEFAULT NULL,
  `expires_on` date DEFAULT NULL,
  `recurrence` enum('none','daily','weekly','monthly','yearly') NOT NULL DEFAULT 'none',
  `reminder_days` smallint(5) UNSIGNED NOT NULL DEFAULT 30,
  `reminder_frequency` enum('daily','weekly','monthly') NOT NULL DEFAULT 'daily',
  `original_name` varchar(255) NOT NULL,
  `storage_name` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `mime_type` varchar(100) NOT NULL,
  `version` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `hrdga_docsdig_reminder_reads`
--

CREATE TABLE `hrdga_docsdig_reminder_reads` (
  `document_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(11) NOT NULL,
  `occurrence` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `hrdga_driver_pending`
--

CREATE TABLE `hrdga_driver_pending` (
  `id` int(12) NOT NULL,
  `kd_deliveri` varchar(25) NOT NULL,
  `tgl_jalan` text NOT NULL,
  `kd_driver` varchar(25) NOT NULL,
  `kd_truk` varchar(25) NOT NULL,
  `destinasi` text NOT NULL,
  `nm_toko` text NOT NULL,
  `note_pending` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `hrdga_expedisi`
--

CREATE TABLE `hrdga_expedisi` (
  `id` int(11) NOT NULL,
  `tanggal` text NOT NULL,
  `jammasuk` varchar(255) NOT NULL,
  `jamkeluar` varchar(255) NOT NULL,
  `nopol` varchar(255) NOT NULL,
  `namadriver` varchar(255) NOT NULL,
  `notlpndriver` varchar(255) NOT NULL,
  `perusahaanpengirim` varchar(255) NOT NULL,
  `namabarang` varchar(255) NOT NULL,
  `jumlahbarang` varchar(255) NOT NULL,
  `keterangan` varchar(255) NOT NULL,
  `nm_inputer` text NOT NULL,
  `penerima_berkas_id` int(11) DEFAULT NULL,
  `status_berkas` enum('BELUM_DITERIMA','SUDAH_DITERIMA') NOT NULL DEFAULT 'BELUM_DITERIMA',
  `diterima_oleh_id` int(11) DEFAULT NULL,
  `diterima_pada` datetime DEFAULT NULL,
  `catatan_penerimaan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `hrdga_expedisi_penerimaan_riwayat`
--

CREATE TABLE `hrdga_expedisi_penerimaan_riwayat` (
  `id` int(11) NOT NULL,
  `expedisi_id` int(11) NOT NULL,
  `penerima_id` int(11) NOT NULL,
  `status_berkas` enum('BELUM_DITERIMA','SUDAH_DITERIMA') NOT NULL,
  `catatan` text DEFAULT NULL,
  `diterima_pada` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `hrdga_gbrupload_cheklist`
--

CREATE TABLE `hrdga_gbrupload_cheklist` (
  `id_upload` int(11) NOT NULL,
  `id_cheklist` int(11) NOT NULL,
  `name_file` text NOT NULL,
  `path` text NOT NULL,
  `tgl_create` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `hrdga_issue`
--

CREATE TABLE `hrdga_issue` (
  `id` int(11) NOT NULL,
  `tanggal` text NOT NULL,
  `issue` varchar(255) NOT NULL,
  `lokasi` varchar(255) NOT NULL,
  `nama` varchar(255) NOT NULL,
  `status` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `hrdga_karyawan_keluarmasuk`
--

CREATE TABLE `hrdga_karyawan_keluarmasuk` (
  `id` int(11) NOT NULL,
  `tanggal` text NOT NULL,
  `nama` varchar(255) NOT NULL,
  `departemen` varchar(255) NOT NULL,
  `status` varchar(255) NOT NULL,
  `jamkeluar` varchar(255) NOT NULL,
  `jammasuk` varchar(255) NOT NULL,
  `nopol` text NOT NULL,
  `keterangan` varchar(255) NOT NULL,
  `nm_inputer` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `hrdga_lap_distribusi`
--

CREATE TABLE `hrdga_lap_distribusi` (
  `id` int(11) NOT NULL,
  `nopol` varchar(255) NOT NULL,
  `nolambung` varchar(255) NOT NULL,
  `namadriver` varchar(255) NOT NULL,
  `namahelper` varchar(255) NOT NULL,
  `tujuan` text NOT NULL,
  `tglkeluar` text NOT NULL,
  `jamkeluar` varchar(255) NOT NULL,
  `kmkeluar` text NOT NULL,
  `tglmasuk` text NOT NULL,
  `jammasuk` varchar(255) NOT NULL,
  `kmmasuk` varchar(255) NOT NULL,
  `keterangan` varchar(255) NOT NULL,
  `inputer` varchar(255) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `hrdga_login_log`
--

CREATE TABLE `hrdga_login_log` (
  `id` bigint(20) NOT NULL,
  `id_karyawan` int(11) DEFAULT NULL,
  `username` varchar(255) DEFAULT NULL,
  `ip_address` varchar(100) DEFAULT NULL,
  `browser` text DEFAULT NULL,
  `platform` varchar(100) DEFAULT NULL,
  `status_login` enum('SUCCESS','FAILED') DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `hrdga_op_driver`
--

CREATE TABLE `hrdga_op_driver` (
  `id` int(11) NOT NULL,
  `kd_driver` varchar(25) NOT NULL,
  `no_urut_hr_i` int(12) NOT NULL DEFAULT 0,
  `nama_driver` text NOT NULL,
  `status` varchar(25) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `hrdga_op_helper`
--

CREATE TABLE `hrdga_op_helper` (
  `id` int(11) NOT NULL,
  `kd_helper` varchar(25) NOT NULL,
  `nama_helper` text NOT NULL,
  `status` varchar(25) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `hrdga_op_plat`
--

CREATE TABLE `hrdga_op_plat` (
  `id` int(11) NOT NULL,
  `noplat` varchar(25) NOT NULL,
  `nm_truk` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `hrdga_order_tracking_driver`
--

CREATE TABLE `hrdga_order_tracking_driver` (
  `id` int(11) NOT NULL,
  `kd_order` varchar(25) NOT NULL,
  `tgl_jalan` text NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `hrdga_service_truk`
--

CREATE TABLE `hrdga_service_truk` (
  `id` int(11) NOT NULL,
  `kd_truk` varchar(50) NOT NULL,
  `no_pol` varchar(50) NOT NULL,
  `thn_kendaran` int(11) NOT NULL,
  `png_jawab` text NOT NULL,
  `km_sekarang` int(11) NOT NULL,
  `km_sebelum` int(11) NOT NULL,
  `update_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `update_sblm` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `hrdga_sso_identity`
--

CREATE TABLE `hrdga_sso_identity` (
  `id` int(11) NOT NULL,
  `provider` varchar(190) NOT NULL DEFAULT 'https://portal.karismaerp.com',
  `auth_source` varchar(32) NOT NULL COMMENT 'Sumber identitas Portal: tb_users atau tb_karyawan',
  `external_sub` varchar(64) NOT NULL COMMENT 'Subject stabil Portal, contoh: tb_users:123',
  `local_auth_table` varchar(32) NOT NULL DEFAULT 'tb_users' COMMENT 'Tabel akun lokal: tb_users atau tb_karyawan',
  `local_user_id` int(11) NOT NULL COMMENT 'Primary key akun lokal',
  `local_username` varchar(190) NOT NULL COMMENT 'Snapshot username akun lokal yang ditetapkan',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `hrdga_tamu`
--

CREATE TABLE `hrdga_tamu` (
  `id` int(11) NOT NULL,
  `tanggal` text NOT NULL,
  `nama` varchar(255) NOT NULL,
  `perusahaan` varchar(255) NOT NULL,
  `alamat` varchar(255) NOT NULL,
  `jumlahpersonil` varchar(255) NOT NULL,
  `tujuan` varchar(255) NOT NULL,
  `jammasuk` text NOT NULL,
  `jamkeluar` varchar(255) NOT NULL,
  `keterangan` varchar(255) NOT NULL,
  `nm_inputer` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `hrdga_tamu_lby`
--

CREATE TABLE `hrdga_tamu_lby` (
  `id` int(11) NOT NULL,
  `tanggal` text NOT NULL,
  `nama` text NOT NULL,
  `perusahaan` varchar(255) NOT NULL,
  `alamat` varchar(255) NOT NULL,
  `jumlahpersonil` int(11) NOT NULL,
  `tujuan` varchar(255) NOT NULL,
  `jammasuk` text NOT NULL,
  `jamkeluar` text NOT NULL,
  `keterangan` varchar(255) NOT NULL,
  `nm_inputer` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `hrdga_terima_paket`
--

CREATE TABLE `hrdga_terima_paket` (
  `id` int(11) NOT NULL,
  `tanggal` text NOT NULL,
  `kd_penerima` varchar(25) NOT NULL,
  `keterangan_1` text NOT NULL,
  `keterangan_2` text NOT NULL,
  `tanggal_terima_1` text NOT NULL,
  `tanggal_terima_2` text NOT NULL,
  `jam_terima_1` text NOT NULL,
  `jam_terima_2` text NOT NULL,
  `status` int(11) NOT NULL,
  `inputer` text NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `hrdga_tmp_lap_distribusi`
--

CREATE TABLE `hrdga_tmp_lap_distribusi` (
  `id_lap_dis` int(11) NOT NULL,
  `kd_deliveri` varchar(25) NOT NULL,
  `tgl_jalan` text NOT NULL,
  `kd_driver` varchar(25) NOT NULL,
  `kd_helper` varchar(25) NOT NULL,
  `kd_truk` varchar(25) NOT NULL,
  `destinasi` text NOT NULL,
  `tgl_masuk` text NOT NULL,
  `jm_masuk` text NOT NULL,
  `km_masuk` int(11) NOT NULL,
  `tgl_keluar` text NOT NULL,
  `jm_keluar` text NOT NULL,
  `km_keluar` int(11) NOT NULL,
  `status` text NOT NULL,
  `keterangan` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Stand-in struktur untuk tampilan `hrdga_user`
-- (Lihat di bawah untuk tampilan aktual)
--
CREATE TABLE `hrdga_user` (
`id` int(11)
,`nik` varchar(30)
,`kode_user` varchar(25)
,`nama_user` text
,`nama_lengkap` text
,`departemen` text
,`jobdesk` text
,`alamat` text
,`tgl_lahir` text
,`username` varchar(255)
,`password` varchar(255)
,`akses_lv` int(2)
,`last_login` datetime
,`create_at` timestamp
);

-- --------------------------------------------------------

--
-- Struktur dari tabel `hrdga_users`
--

CREATE TABLE `hrdga_users` (
  `id` int(11) NOT NULL,
  `nik` varchar(30) NOT NULL,
  `kode_user` varchar(25) NOT NULL,
  `nama_user` text NOT NULL,
  `nama_lengkap` text NOT NULL,
  `departemen` text NOT NULL,
  `jobdesk` text NOT NULL,
  `alamat` text NOT NULL,
  `tgl_lahir` text NOT NULL,
  `username` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `akses_lv` int(2) NOT NULL,
  `last_login` datetime NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `plafon_approvals`
--

CREATE TABLE `plafon_approvals` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `submission_id` bigint(20) UNSIGNED NOT NULL,
  `approver_id` bigint(20) UNSIGNED NOT NULL,
  `level` int(11) NOT NULL,
  `status` enum('approved','rejected','revision') NOT NULL,
  `note` text DEFAULT NULL,
  `target_status` varchar(50) DEFAULT NULL,
  `piutang` decimal(15,2) DEFAULT NULL,
  `jml_over` decimal(15,2) DEFAULT NULL,
  `jml_od_30` decimal(15,2) DEFAULT NULL,
  `jml_od_60` decimal(15,2) DEFAULT NULL,
  `jml_od_90` decimal(15,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `plafon_customers`
--

CREATE TABLE `plafon_customers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `sales_id` bigint(20) UNSIGNED NOT NULL,
  `nama_sales` varchar(255) DEFAULT NULL,
  `kode_customer` varchar(255) NOT NULL,
  `nama` varchar(255) NOT NULL,
  `nama_kios` varchar(255) NOT NULL,
  `alamat` text NOT NULL,
  `kota` varchar(255) DEFAULT NULL,
  `plafon_aktif` decimal(15,2) NOT NULL DEFAULT 0.00,
  `piutang` decimal(15,2) NOT NULL DEFAULT 0.00,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `plafon_submissions`
--

CREATE TABLE `plafon_submissions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `kode` varchar(255) NOT NULL,
  `nama` varchar(255) NOT NULL,
  `nama_kios` varchar(255) NOT NULL,
  `alamat` text NOT NULL,
  `plafon` decimal(15,2) NOT NULL,
  `plafon_sebelumnya` decimal(15,2) DEFAULT NULL,
  `plafon_type` enum('open','rubah') NOT NULL DEFAULT 'open',
  `plafon_direction` enum('naik','turun') DEFAULT NULL COMMENT 'naik/turun',
  `previous_submission_id` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'ID submission sebelumnya (untuk rubah plafon)',
  `jumlah_buka_faktur` bigint(11) DEFAULT NULL,
  `komitmen_pembayaran` text NOT NULL,
  `komitmen_pembayaran_history` longtext DEFAULT NULL,
  `lampiran_path` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`lampiran_path`)),
  `payment_type` enum('od','over') DEFAULT NULL,
  `payment_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`payment_data`)),
  `sales_id` bigint(20) UNSIGNED NOT NULL,
  `customer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `status` enum('pending','approved_1','approved_2','approved_3','approved_4','approved_5','approved_6','pending_viewer','rejected','revision','done') NOT NULL DEFAULT 'pending',
  `current_level` int(11) DEFAULT NULL,
  `rejection_note` text DEFAULT NULL,
  `target_status` varchar(50) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `plafon_users`
--

CREATE TABLE `plafon_users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('sales','sales_executive','approver1','approver2','approver3','approver4','approver5','approver6','viewer','piutang_manager','direktur') NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `stockopname_manual_input`
--

CREATE TABLE `stockopname_manual_input` (
  `id` int(11) NOT NULL,
  `manual_master_id` int(11) NOT NULL,
  `source_id` int(11) NOT NULL,
  `kode_barang` varchar(50) NOT NULL,
  `nama_barang` text NOT NULL,
  `expired_date` date NOT NULL,
  `no_lot` varchar(100) NOT NULL,
  `qty` int(12) NOT NULL DEFAULT 0,
  `qty_pcs` int(12) NOT NULL DEFAULT 0,
  `qty_box` int(12) NOT NULL DEFAULT 0,
  `input_by` varchar(100) NOT NULL,
  `input_at` datetime NOT NULL,
  `wilayah` int(2) NOT NULL DEFAULT 0,
  `tim_opname` int(2) NOT NULL DEFAULT 0,
  `input_source` varchar(30) NOT NULL DEFAULT 'manual_input',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `stockopname_master`
--

CREATE TABLE `stockopname_master` (
  `id` int(11) NOT NULL,
  `kode_barang` varchar(30) NOT NULL,
  `nama_barang` text NOT NULL,
  `qty` int(11) NOT NULL,
  `qty_pcs` int(11) NOT NULL,
  `qty_box` int(11) NOT NULL,
  `expired_date` text NOT NULL,
  `no_lot` text NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `stockopname_master_box`
--

CREATE TABLE `stockopname_master_box` (
  `id` int(11) NOT NULL,
  `kode_barang` varchar(30) NOT NULL,
  `nama_barang` text NOT NULL,
  `qty` int(11) NOT NULL,
  `qty_pcs` int(11) NOT NULL,
  `qty_box` int(11) NOT NULL,
  `expired_date` text NOT NULL,
  `no_lot` text NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `stockopname_master_item`
--

CREATE TABLE `stockopname_master_item` (
  `id` int(11) NOT NULL,
  `kode_barang` varchar(50) NOT NULL,
  `nama_barang` text NOT NULL,
  `qty` int(20) NOT NULL DEFAULT 0,
  `qty_box` int(12) NOT NULL DEFAULT 0,
  `qty_pcs` int(12) NOT NULL DEFAULT 0,
  `pending_qty` int(12) NOT NULL DEFAULT 0,
  `pending_qty_pcs` int(12) NOT NULL DEFAULT 0,
  `pending_qty_box` int(12) NOT NULL DEFAULT 0,
  `dimensi` int(12) NOT NULL DEFAULT 0,
  `expired_date` date NOT NULL,
  `no_lot` varchar(100) NOT NULL,
  `qrcode` varchar(255) DEFAULT NULL,
  `barcode` varchar(255) DEFAULT NULL,
  `input_source` varchar(50) DEFAULT NULL,
  `request_status` varchar(20) DEFAULT NULL,
  `qrcode_value` varchar(255) DEFAULT NULL,
  `qrcode_file` varchar(255) DEFAULT NULL,
  `qrcode_status` enum('PENDING','PROCESS','DONE','FAILED') NOT NULL DEFAULT 'PENDING',
  `qrcode_retry_flag` tinyint(1) NOT NULL DEFAULT 0,
  `qrcode_attempt_count` int(11) NOT NULL DEFAULT 0,
  `qrcode_error_message` text DEFAULT NULL,
  `qrcode_generated_at` datetime DEFAULT NULL,
  `qrcode_updated_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `stockopname_master_manual_item`
--

CREATE TABLE `stockopname_master_manual_item` (
  `id` int(11) NOT NULL,
  `source_id` int(11) NOT NULL,
  `kode_barang` varchar(50) NOT NULL,
  `nama_barang` text NOT NULL,
  `expired_date` date NOT NULL,
  `no_lot` varchar(100) NOT NULL,
  `dimensi` int(12) NOT NULL DEFAULT 0,
  `qty` int(12) NOT NULL DEFAULT 0,
  `qty_pcs` int(12) NOT NULL DEFAULT 0,
  `qty_box` int(12) NOT NULL DEFAULT 0,
  `status` enum('PENDING','APPROVED','REJECTED','ADDED','DONE','Manual Input','Request Master Item') NOT NULL DEFAULT 'PENDING',
  `requested_by` varchar(100) NOT NULL,
  `requested_at` datetime NOT NULL,
  `wilayah` int(2) NOT NULL DEFAULT 0,
  `tim_opname` int(2) NOT NULL DEFAULT 0,
  `reviewed_by` varchar(100) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `review_note` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `stockopname_opname`
--

CREATE TABLE `stockopname_opname` (
  `id` int(11) NOT NULL,
  `source_id` int(11) NOT NULL,
  `kode_barang` varchar(50) NOT NULL,
  `nama_barang` text NOT NULL,
  `expired_date` date NOT NULL,
  `no_lot` varchar(100) NOT NULL,
  `qty` int(12) NOT NULL DEFAULT 0,
  `qty_pcs` int(12) NOT NULL DEFAULT 0,
  `qty_box` int(12) NOT NULL DEFAULT 0,
  `input_by` varchar(100) NOT NULL,
  `input_at` datetime NOT NULL,
  `wilayah` int(2) NOT NULL,
  `tim_opname` int(2) NOT NULL,
  `scan_code` varchar(255) DEFAULT NULL,
  `input_source` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `nolot` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `stockopname_opname_log`
--

CREATE TABLE `stockopname_opname_log` (
  `id` int(11) NOT NULL,
  `opname_id` int(11) NOT NULL,
  `kode_barang` varchar(50) NOT NULL,
  `nama_barang` text DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `no_lot` varchar(100) DEFAULT NULL,
  `action_type` varchar(30) NOT NULL DEFAULT 'EDIT_QTY',
  `action` varchar(30) NOT NULL DEFAULT 'UPDATE',
  `changed_fields` text DEFAULT NULL,
  `old_data` longtext DEFAULT NULL,
  `new_data` longtext DEFAULT NULL,
  `old_value` longtext DEFAULT NULL,
  `new_value` longtext DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_by` varchar(100) NOT NULL DEFAULT 'system',
  `created_at` datetime DEFAULT NULL,
  `before_qty` int(12) DEFAULT NULL,
  `after_qty` int(12) DEFAULT NULL,
  `before_qty_box` int(12) DEFAULT NULL,
  `after_qty_box` int(12) DEFAULT NULL,
  `before_qty_pcs` int(12) DEFAULT NULL,
  `after_qty_pcs` int(12) DEFAULT NULL,
  `changed_by` varchar(100) NOT NULL,
  `changed_at` datetime NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `stockopname_opname_manual`
--

CREATE TABLE `stockopname_opname_manual` (
  `id` int(11) NOT NULL,
  `manual_master_id` int(11) NOT NULL,
  `source_id` int(11) NOT NULL,
  `kode_barang` varchar(50) NOT NULL,
  `nama_barang` text NOT NULL,
  `expired_date` date NOT NULL,
  `no_lot` varchar(100) NOT NULL,
  `qty` int(12) NOT NULL DEFAULT 0,
  `qty_pcs` int(12) NOT NULL DEFAULT 0,
  `qty_box` int(12) NOT NULL DEFAULT 0,
  `input_by` varchar(100) NOT NULL,
  `input_at` datetime NOT NULL,
  `wilayah` int(2) NOT NULL DEFAULT 0,
  `tim_opname` int(2) NOT NULL DEFAULT 0,
  `input_source` varchar(30) NOT NULL DEFAULT 'manual',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `stockopname_pending`
--

CREATE TABLE `stockopname_pending` (
  `id` int(11) NOT NULL,
  `kd_do` text NOT NULL,
  `kode_barang` varchar(50) NOT NULL DEFAULT '',
  `kd_faktur` varchar(25) NOT NULL,
  `tgl_transaksi` text NOT NULL,
  `nama_barang` text NOT NULL,
  `expired_date` date DEFAULT NULL,
  `qty` int(11) NOT NULL,
  `qty_pcs` int(12) NOT NULL DEFAULT 0,
  `qty_box` int(12) NOT NULL DEFAULT 0,
  `created_by` varchar(100) DEFAULT NULL,
  `updated_by` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `no_lot` text NOT NULL,
  `exp_date` text NOT NULL,
  `input_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `stockopname_recyclebin_input`
--

CREATE TABLE `stockopname_recyclebin_input` (
  `id` int(11) NOT NULL,
  `source_id` int(11) NOT NULL COMMENT 'ID record stockopname_opname yang dihapus',
  `original_source_id` int(11) DEFAULT NULL COMMENT 'Relasi source_id ke master barang',
  `kode_barang` varchar(50) NOT NULL,
  `nama_barang` text NOT NULL,
  `expired_date` date NOT NULL,
  `no_lot` varchar(100) NOT NULL,
  `qty` int(12) NOT NULL DEFAULT 0,
  `qty_box` int(12) NOT NULL DEFAULT 0,
  `qty_pcs` int(12) NOT NULL DEFAULT 0,
  `input_by` varchar(100) NOT NULL,
  `input_at` datetime DEFAULT NULL,
  `wilayah` int(2) NOT NULL DEFAULT 0,
  `tim_opname` int(2) NOT NULL DEFAULT 0,
  `scan_code` varchar(255) DEFAULT NULL,
  `original_created_at` datetime DEFAULT NULL,
  `original_updated_at` datetime DEFAULT NULL,
  `deleted_by` varchar(100) NOT NULL,
  `deleted_at` datetime NOT NULL,
  `delete_reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbar_archive`
--

CREATE TABLE `tbar_archive` (
  `id_archive` int(11) NOT NULL,
  `bulan` varchar(255) NOT NULL,
  `id_user` int(11) NOT NULL,
  `status` tinyint(1) DEFAULT 1,
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `nilai_asli` decimal(10,2) DEFAULT 0.00,
  `nilai_akhir` decimal(10,2) DEFAULT 0.00,
  `sp_id` int(11) DEFAULT NULL,
  `sp_jenis` varchar(10) DEFAULT NULL,
  `sp_pengurangan` decimal(10,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbar_bobotkpi`
--

CREATE TABLE `tbar_bobotkpi` (
  `idbobotkpi` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_arcv` int(11) NOT NULL,
  `bobotwhat` int(11) NOT NULL,
  `bobothow` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbar_hows`
--

CREATE TABLE `tbar_hows` (
  `id_how` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_kpi` int(11) NOT NULL,
  `tipe_how` enum('A','B') DEFAULT 'A',
  `p_how` text NOT NULL,
  `bobot` double NOT NULL,
  `target_omset` decimal(15,2) DEFAULT 0.00,
  `hasil` text NOT NULL,
  `nilai` double NOT NULL,
  `total` double NOT NULL,
  `edited_by` int(11) DEFAULT NULL,
  `edited_at` timestamp NULL DEFAULT NULL,
  `is_edited` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbar_indikator_hows`
--

CREATE TABLE `tbar_indikator_hows` (
  `id_indikator` int(11) NOT NULL,
  `id_how` int(11) NOT NULL,
  `keterangan` text NOT NULL,
  `nilai` decimal(5,2) NOT NULL,
  `urutan` int(11) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `edited_by` int(11) DEFAULT NULL,
  `edited_at` timestamp NULL DEFAULT NULL,
  `is_edited` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbar_indikator_whats`
--

CREATE TABLE `tbar_indikator_whats` (
  `id_indikator` int(11) NOT NULL,
  `id_what` int(11) NOT NULL,
  `keterangan` text NOT NULL,
  `nilai` decimal(5,2) NOT NULL,
  `urutan` int(11) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `edited_by` int(11) DEFAULT NULL,
  `edited_at` timestamp NULL DEFAULT NULL,
  `is_edited` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbar_kpi`
--

CREATE TABLE `tbar_kpi` (
  `id` int(11) NOT NULL,
  `id_arcv` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `poin` text NOT NULL,
  `bobot` double NOT NULL,
  `poin2` text NOT NULL,
  `bobot2` double NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbar_sp_archive`
--

CREATE TABLE `tbar_sp_archive` (
  `id_sp_archive` int(11) NOT NULL,
  `id_archive` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `jenis_sp` varchar(10) NOT NULL,
  `nomor_sp` varchar(100) NOT NULL,
  `tanggal_sp` date NOT NULL,
  `alasan` text NOT NULL,
  `keterangan` text DEFAULT NULL,
  `masa_berlaku_mulai` date NOT NULL,
  `masa_berlaku_selesai` date NOT NULL,
  `file_sp` varchar(255) DEFAULT NULL,
  `nilai_asli` decimal(10,2) NOT NULL,
  `nilai_akhir` decimal(10,2) NOT NULL,
  `pengurangan` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbar_ss`
--

CREATE TABLE `tbar_ss` (
  `id` int(11) NOT NULL,
  `id_ss_archive` int(11) NOT NULL COMMENT 'Relasi ke tbar_ss_archive.id_ss_archive',
  `id_user` int(11) NOT NULL COMMENT 'ID Karyawan',
  `id_poinss_ref` int(11) DEFAULT NULL COMMENT 'ID referensi dari tb_ss.id_poinss',
  `poin_ss` varchar(255) NOT NULL COMMENT 'Nama Kategori SS',
  `tipe_ss` enum('umum','teknis') NOT NULL DEFAULT 'umum' COMMENT 'Tipe Kategori'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbar_sspoin`
--

CREATE TABLE `tbar_sspoin` (
  `id` int(11) NOT NULL,
  `id_tbar_ss` int(11) NOT NULL COMMENT 'Relasi ke tbar_ss.id',
  `id_user` int(11) NOT NULL COMMENT 'ID Karyawan',
  `id_sspoin_ref` int(11) DEFAULT NULL COMMENT 'ID referensi dari tb_sspoin.id_sspoin',
  `poinss` text NOT NULL COMMENT 'Pernyataan / Indikator SS',
  `nilai1` text DEFAULT NULL COMMENT 'Deskripsi Rubrik Level 1',
  `nilai2` text DEFAULT NULL COMMENT 'Deskripsi Rubrik Level 2',
  `nilai3` text DEFAULT NULL COMMENT 'Deskripsi Rubrik Level 3',
  `nilai4` text DEFAULT NULL COMMENT 'Deskripsi Rubrik Level 4',
  `nilaiss` decimal(5,2) NOT NULL DEFAULT 0.00 COMMENT 'Nilai yang diperoleh (skala 1-4)',
  `deskripsi` text DEFAULT NULL COMMENT 'Deskripsi / Catatan Penilaian'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbar_ss_archive`
--

CREATE TABLE `tbar_ss_archive` (
  `id_ss_archive` int(11) NOT NULL,
  `bulan` varchar(10) NOT NULL COMMENT 'Periode arsip format MM/YYYY, contoh: 08/2026',
  `id_user` int(11) NOT NULL COMMENT 'ID Karyawan yang dinilai (tb_users.id)',
  `rata_rata_umum` decimal(5,2) DEFAULT 0.00 COMMENT 'Rata-rata kategori Umum',
  `rata_rata_teknis` decimal(5,2) DEFAULT 0.00 COMMENT 'Rata-rata kategori Teknis',
  `rata_rata_total` decimal(5,2) DEFAULT 0.00 COMMENT 'Rata-rata keseluruhan',
  `status` tinyint(1) DEFAULT 1 COMMENT '1 = Terverifikasi, 0 = Belum Terverifikasi',
  `verified_by` int(11) DEFAULT NULL COMMENT 'ID Atasan yang memverifikasi (tb_users.id)',
  `verified_at` datetime DEFAULT current_timestamp() COMMENT 'Waktu verifikasi',
  `keterangan` text DEFAULT NULL COMMENT 'Catatan / komentar verifikasi'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbar_whats`
--

CREATE TABLE `tbar_whats` (
  `id_what` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_kpi` int(11) NOT NULL,
  `tipe_what` enum('A','B') DEFAULT 'A',
  `p_what` text NOT NULL,
  `bobot` double NOT NULL,
  `target_omset` decimal(15,2) DEFAULT 0.00,
  `hasil` text NOT NULL,
  `nilai` double NOT NULL,
  `total` double NOT NULL,
  `edited_by` int(11) DEFAULT NULL,
  `edited_at` timestamp NULL DEFAULT NULL,
  `is_edited` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tberp_bundling_assembly`
--

CREATE TABLE `tberp_bundling_assembly` (
  `id_assembly` int(11) NOT NULL,
  `no_assembly` varchar(50) NOT NULL,
  `id_request` int(11) DEFAULT NULL,
  `id_gudang_asal` int(11) DEFAULT 2,
  `no_request` varchar(50) DEFAULT NULL,
  `tanggal` date NOT NULL,
  `kode_paket` varchar(25) NOT NULL,
  `nama_paket` varchar(255) NOT NULL,
  `id_gudang` int(11) NOT NULL,
  `id_penyesuaian` bigint(20) DEFAULT NULL,
  `no_penyesuaian` varchar(50) DEFAULT NULL,
  `qty_assembly` decimal(15,3) NOT NULL,
  `satuan` varchar(50) DEFAULT 'Box',
  `no_lot_paket` varchar(100) DEFAULT '-',
  `expired_date_paket` date DEFAULT NULL,
  `total_nilai_hpp` decimal(18,2) DEFAULT 0.00,
  `hpp_per_paket` decimal(18,2) DEFAULT 0.00,
  `user_input` varchar(50) NOT NULL,
  `keterangan` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tberp_bundling_assembly_detail`
--

CREATE TABLE `tberp_bundling_assembly_detail` (
  `id_asm_detail` int(11) NOT NULL,
  `id_assembly` int(11) NOT NULL,
  `kode_barang_komponen` varchar(25) NOT NULL,
  `nama_barang_komponen` varchar(255) DEFAULT NULL,
  `no_lot` varchar(100) DEFAULT '-',
  `expired_date` date DEFAULT NULL,
  `qty_digunakan` decimal(15,3) NOT NULL,
  `satuan` varchar(50) DEFAULT 'Pcs',
  `is_innerbox` tinyint(1) NOT NULL DEFAULT 0,
  `qty_innerbox` decimal(15,3) NOT NULL DEFAULT 0.000,
  `isi_per_innerbox` decimal(15,3) NOT NULL DEFAULT 0.000,
  `hpp_satuan` decimal(18,2) DEFAULT 0.00,
  `total_hpp` decimal(18,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tberp_bundling_disassembly`
--

CREATE TABLE `tberp_bundling_disassembly` (
  `id_disassembly` int(11) NOT NULL,
  `no_disassembly` varchar(50) NOT NULL,
  `tanggal` date NOT NULL,
  `kode_paket` varchar(25) NOT NULL,
  `nama_paket` varchar(255) NOT NULL,
  `id_gudang` int(11) NOT NULL,
  `qty_disassembly` decimal(15,3) NOT NULL,
  `satuan` varchar(50) DEFAULT 'Box',
  `no_lot_paket` varchar(100) DEFAULT '-',
  `expired_date_paket` date DEFAULT NULL,
  `total_nilai_hpp` decimal(18,2) DEFAULT 0.00,
  `alasan` text NOT NULL,
  `user_input` varchar(50) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tberp_bundling_disassembly_detail`
--

CREATE TABLE `tberp_bundling_disassembly_detail` (
  `id_dsb_detail` int(11) NOT NULL,
  `id_disassembly` int(11) NOT NULL,
  `kode_barang_komponen` varchar(25) NOT NULL,
  `nama_barang_komponen` varchar(255) DEFAULT NULL,
  `no_lot` varchar(100) DEFAULT '-',
  `expired_date` date DEFAULT NULL,
  `qty_kembali` decimal(15,3) NOT NULL,
  `satuan` varchar(50) DEFAULT 'Pcs',
  `hpp_satuan` decimal(18,2) DEFAULT 0.00,
  `total_hpp` decimal(18,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tberp_bundling_formula`
--

CREATE TABLE `tberp_bundling_formula` (
  `id_formula` int(11) NOT NULL,
  `kode_paket` varchar(25) NOT NULL,
  `nama_paket` varchar(255) NOT NULL,
  `satuan_paket` varchar(50) DEFAULT 'Box',
  `is_innerbox` tinyint(1) NOT NULL DEFAULT 0,
  `jumlah_innerbox` decimal(15,3) NOT NULL DEFAULT 0.000,
  `satuan_innerbox` varchar(50) DEFAULT 'Innerbox',
  `biaya_innerbox` decimal(18,2) NOT NULL DEFAULT 0.00,
  `biaya_outerbox` decimal(18,2) NOT NULL DEFAULT 0.00,
  `biaya_kemasan_lain` decimal(18,2) NOT NULL DEFAULT 0.00,
  `keterangan_biaya_kemasan` varchar(255) DEFAULT NULL,
  `rincian_biaya_kemasan` text DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tberp_bundling_formula_detail`
--

CREATE TABLE `tberp_bundling_formula_detail` (
  `id_detail` int(11) NOT NULL,
  `id_formula` int(11) NOT NULL,
  `kode_barang_komponen` varchar(25) NOT NULL,
  `nama_barang_komponen` varchar(255) DEFAULT NULL,
  `qty_komponen` decimal(15,3) NOT NULL DEFAULT 1.000,
  `satuan` varchar(50) DEFAULT 'Pcs',
  `is_innerbox` tinyint(1) NOT NULL DEFAULT 0,
  `qty_innerbox` decimal(15,3) NOT NULL DEFAULT 0.000,
  `isi_per_innerbox` decimal(15,3) NOT NULL DEFAULT 0.000,
  `satuan_innerbox` varchar(30) DEFAULT 'Innerbox'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tberp_bundling_request`
--

CREATE TABLE `tberp_bundling_request` (
  `id_request` int(11) NOT NULL,
  `no_request` varchar(50) NOT NULL,
  `tanggal_request` date NOT NULL,
  `kode_paket` varchar(25) NOT NULL,
  `nama_paket` varchar(255) NOT NULL,
  `id_gudang_tujuan` int(11) NOT NULL,
  `id_gudang_asal` int(11) NOT NULL DEFAULT 2,
  `qty_request` decimal(15,3) NOT NULL,
  `qty_realisasi` decimal(15,3) NOT NULL DEFAULT 0.000,
  `satuan` varchar(50) DEFAULT 'Box',
  `is_innerbox` tinyint(1) NOT NULL DEFAULT 0,
  `jumlah_innerbox` decimal(15,3) NOT NULL DEFAULT 0.000,
  `total_innerbox` decimal(15,3) NOT NULL DEFAULT 0.000,
  `satuan_innerbox` varchar(50) DEFAULT 'Innerbox',
  `biaya_innerbox` decimal(18,2) NOT NULL DEFAULT 0.00,
  `biaya_outerbox` decimal(18,2) NOT NULL DEFAULT 0.00,
  `biaya_kemasan_lain` decimal(18,2) NOT NULL DEFAULT 0.00,
  `keterangan_biaya_kemasan` varchar(255) DEFAULT NULL,
  `rincian_biaya_kemasan` text DEFAULT NULL,
  `total_biaya_kemasan_per_paket` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_biaya_kemasan_keseluruhan` decimal(18,2) NOT NULL DEFAULT 0.00,
  `estimasi_hpp_bahan_per_paket` decimal(18,2) NOT NULL DEFAULT 0.00,
  `estimasi_hpp_per_paket` decimal(18,2) DEFAULT 0.00,
  `estimasi_total_modal` decimal(18,2) DEFAULT 0.00,
  `status` enum('MENUNGGU_PROSES','PROSES_SEBAGIAN','SELESAI','BATAL') NOT NULL DEFAULT 'MENUNGGU_PROSES',
  `user_request` varchar(50) NOT NULL,
  `keterangan` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tberp_bundling_request_detail`
--

CREATE TABLE `tberp_bundling_request_detail` (
  `id_req_detail` int(11) NOT NULL,
  `id_request` int(11) NOT NULL,
  `kode_barang_komponen` varchar(25) NOT NULL,
  `nama_barang_komponen` varchar(255) DEFAULT NULL,
  `qty_per_paket` decimal(15,3) NOT NULL DEFAULT 1.000,
  `qty_total_kebutuhan` decimal(15,3) NOT NULL,
  `qty_terpenuhi` decimal(15,3) NOT NULL DEFAULT 0.000,
  `hpp_satuan` decimal(18,2) DEFAULT 0.00,
  `subtotal_hpp` decimal(18,2) DEFAULT 0.00,
  `satuan` varchar(50) DEFAULT 'Pcs',
  `is_innerbox` tinyint(1) NOT NULL DEFAULT 0,
  `qty_innerbox` decimal(15,3) NOT NULL DEFAULT 0.000,
  `isi_per_innerbox` decimal(15,3) NOT NULL DEFAULT 0.000,
  `satuan_innerbox` varchar(30) DEFAULT 'Innerbox',
  `total_innerbox_kebutuhan` decimal(15,3) NOT NULL DEFAULT 0.000
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tberp_stock_batch`
--

CREATE TABLE `tberp_stock_batch` (
  `id` bigint(20) NOT NULL,
  `kd_barang` varchar(50) DEFAULT NULL,
  `gudang_id` varchar(30) DEFAULT NULL,
  `no_lot` varchar(50) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `qty_on_hand` decimal(15,3) DEFAULT 0.000,
  `qty_reserved` decimal(15,3) DEFAULT 0.000,
  `created_at` datetime DEFAULT current_timestamp(),
  `update_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tberp_stock_ledger`
--

CREATE TABLE `tberp_stock_ledger` (
  `id` bigint(20) NOT NULL,
  `kd_barang` varchar(50) DEFAULT NULL,
  `gudang_id` varchar(30) DEFAULT NULL,
  `no_lot` varchar(50) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `qty` decimal(15,3) DEFAULT NULL,
  `tipe` enum('SALDO_AWAL','IN','RESERVE','RELEASE','OUT','RBELI','RJUAL','MUTASI','ADJIN','ADJOUT') DEFAULT NULL,
  `ref_no` varchar(50) DEFAULT NULL,
  `ref_type` varchar(30) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbhrd_environment_issues`
--

CREATE TABLE `tbhrd_environment_issues` (
  `id` bigint(20) NOT NULL,
  `location_id` int(11) NOT NULL,
  `rating_id` int(11) NOT NULL,
  `star_rating` tinyint(1) NOT NULL DEFAULT 0,
  `description` text DEFAULT NULL,
  `report_datetime` datetime NOT NULL,
  `due_date` date DEFAULT NULL,
  `status_id` int(11) DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbhrd_issue_evidences`
--

CREATE TABLE `tbhrd_issue_evidences` (
  `id` bigint(20) NOT NULL,
  `issue_id` bigint(20) DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  `uploaded_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbhrd_issue_logs`
--

CREATE TABLE `tbhrd_issue_logs` (
  `id` bigint(20) NOT NULL,
  `issue_id` bigint(20) DEFAULT NULL,
  `status_id` int(11) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `changed_by` int(11) DEFAULT NULL,
  `changed_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbhrd_issue_rating`
--

CREATE TABLE `tbhrd_issue_rating` (
  `id` int(11) NOT NULL,
  `name` varchar(50) DEFAULT NULL,
  `score` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbhrd_issue_status`
--

CREATE TABLE `tbhrd_issue_status` (
  `id` int(11) NOT NULL,
  `name` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbhrd_lokasi`
--

CREATE TABLE `tbhrd_lokasi` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(50) DEFAULT NULL,
  `is_active` tinyint(4) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbhrd_nilai_lingkungan`
--

CREATE TABLE `tbhrd_nilai_lingkungan` (
  `id` bigint(20) NOT NULL,
  `location_id` int(11) NOT NULL,
  `rating_id` int(11) NOT NULL,
  `star_rating` tinyint(1) NOT NULL DEFAULT 0,
  `description` text DEFAULT NULL,
  `report_datetime` datetime NOT NULL,
  `due_date` date DEFAULT NULL,
  `status_id` int(11) DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_akun`
--

CREATE TABLE `tbkeu_akun` (
  `id_akun` bigint(20) UNSIGNED NOT NULL,
  `kode_akun` varchar(30) NOT NULL,
  `nama_akun` varchar(150) NOT NULL,
  `id_klasifikasi` tinyint(3) UNSIGNED NOT NULL,
  `parent_id` bigint(20) UNSIGNED DEFAULT NULL,
  `level_akun` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `saldo_normal` varchar(20) NOT NULL,
  `tipe_akun` enum('HEADER','POSTING') NOT NULL DEFAULT 'POSTING',
  `tipe_kontrol` varchar(50) NOT NULL DEFAULT 'NONE',
  `allow_manual_journal` tinyint(1) NOT NULL DEFAULT 1,
  `is_transaction_eligible` tinyint(1) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_by` bigint(20) DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_akun_karismaerp_ref`
--

CREATE TABLE `tbkeu_akun_karismaerp_ref` (
  `id_ref` bigint(20) UNSIGNED NOT NULL,
  `id_batch` bigint(20) UNSIGNED DEFAULT NULL,
  `id_akun` bigint(20) UNSIGNED DEFAULT NULL,
  `id_sub_klasifikasi` bigint(20) UNSIGNED DEFAULT NULL,
  `kode_kiraan` varchar(30) NOT NULL,
  `kode_rekening_display` varchar(30) DEFAULT NULL,
  `nama_karismaerp` varchar(150) DEFAULT NULL,
  `alias_karismaerp` varchar(150) DEFAULT NULL,
  `temp_nama_karismaerp` varchar(150) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_closing_balance_account`
--

CREATE TABLE `tbkeu_closing_balance_account` (
  `id_closing_balance` bigint(20) UNSIGNED NOT NULL,
  `id_closing` bigint(20) UNSIGNED NOT NULL,
  `id_akun` bigint(20) UNSIGNED NOT NULL,
  `opening_balance` decimal(19,4) NOT NULL DEFAULT 0.0000,
  `period_debit` decimal(19,4) NOT NULL DEFAULT 0.0000,
  `period_credit` decimal(19,4) NOT NULL DEFAULT 0.0000,
  `ending_balance` decimal(19,4) NOT NULL DEFAULT 0.0000,
  `normal_balance` enum('DEBIT','KREDIT') NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_closing_config`
--

CREATE TABLE `tbkeu_closing_config` (
  `id_config` bigint(20) UNSIGNED NOT NULL,
  `config_key` varchar(80) NOT NULL,
  `config_value` varchar(255) DEFAULT NULL,
  `id_akun` bigint(20) UNSIGNED DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `updated_by` bigint(20) DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_closing_period`
--

CREATE TABLE `tbkeu_closing_period` (
  `id_closing` bigint(20) UNSIGNED NOT NULL,
  `id_periode` bigint(20) UNSIGNED NOT NULL,
  `closing_version` int(10) UNSIGNED NOT NULL,
  `closing_type` enum('MONTH_END','YEAR_END') NOT NULL DEFAULT 'MONTH_END',
  `status` enum('DRAFT','VALIDATING','READY_TO_APPROVE','APPROVED','EXECUTING','COMPLETED','REOPENED','SUPERSEDED','FAILED') NOT NULL DEFAULT 'DRAFT',
  `cutoff_at` datetime NOT NULL,
  `source_watermark` datetime DEFAULT NULL,
  `requested_by` bigint(20) NOT NULL,
  `requested_at` datetime NOT NULL DEFAULT current_timestamp(),
  `approved_by` bigint(20) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `executed_by` bigint(20) DEFAULT NULL,
  `executed_at` datetime DEFAULT NULL,
  `id_jurnal_penutup` bigint(20) UNSIGNED DEFAULT NULL,
  `net_income` decimal(19,4) NOT NULL DEFAULT 0.0000,
  `snapshot_checksum` char(64) DEFAULT NULL,
  `failure_message` varchar(1000) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_closing_validation_detail`
--

CREATE TABLE `tbkeu_closing_validation_detail` (
  `id_validation_detail` bigint(20) UNSIGNED NOT NULL,
  `id_validation_run` bigint(20) UNSIGNED NOT NULL,
  `rule_code` varchar(80) NOT NULL,
  `rule_version` varchar(20) NOT NULL DEFAULT '1.0',
  `severity` enum('BLOCKING','WARNING','INFO') NOT NULL,
  `status` enum('PASSED','FAILED') NOT NULL,
  `expected_amount` decimal(19,4) DEFAULT NULL,
  `actual_amount` decimal(19,4) DEFAULT NULL,
  `difference_amount` decimal(19,4) DEFAULT NULL,
  `anomaly_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `message` varchar(1000) NOT NULL,
  `reference_json` longtext DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_closing_validation_run`
--

CREATE TABLE `tbkeu_closing_validation_run` (
  `id_validation_run` bigint(20) UNSIGNED NOT NULL,
  `id_closing` bigint(20) UNSIGNED NOT NULL,
  `run_number` int(10) UNSIGNED NOT NULL,
  `status` enum('RUNNING','PASSED','FAILED') NOT NULL DEFAULT 'RUNNING',
  `blocking_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `warning_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `started_by` bigint(20) NOT NULL,
  `started_at` datetime NOT NULL DEFAULT current_timestamp(),
  `finished_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_dummy_source`
--

CREATE TABLE `tbkeu_dummy_source` (
  `id_dummy` bigint(20) UNSIGNED NOT NULL,
  `posting_event` varchar(50) NOT NULL,
  `source_no` varchar(100) NOT NULL,
  `tanggal_transaksi` date NOT NULL,
  `partner_name` varchar(150) DEFAULT NULL,
  `product_name` varchar(150) DEFAULT NULL,
  `qty` decimal(18,2) NOT NULL DEFAULT 0.00,
  `unit_name` varchar(30) DEFAULT NULL,
  `unit_price` decimal(19,4) NOT NULL DEFAULT 0.0000,
  `warehouse_name` varchar(100) DEFAULT NULL,
  `amount` decimal(19,4) NOT NULL DEFAULT 0.0000,
  `tax` decimal(19,4) NOT NULL DEFAULT 0.0000,
  `cogs` decimal(19,4) NOT NULL DEFAULT 0.0000,
  `keterangan` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_jenis_jurnal`
--

CREATE TABLE `tbkeu_jenis_jurnal` (
  `id_jenis_jurnal` smallint(5) UNSIGNED NOT NULL,
  `kode_jenis_jurnal` varchar(20) NOT NULL,
  `nama_jenis_jurnal` varchar(100) NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `is_manual` tinyint(1) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_jurnal`
--

CREATE TABLE `tbkeu_jurnal` (
  `id_jurnal` bigint(20) UNSIGNED NOT NULL,
  `nomor_jurnal` varchar(50) NOT NULL,
  `id_jenis_jurnal` smallint(5) UNSIGNED DEFAULT NULL,
  `tanggal_transaksi` date NOT NULL,
  `id_periode` bigint(20) UNSIGNED DEFAULT NULL,
  `keterangan` varchar(500) DEFAULT NULL,
  `source_module` varchar(50) DEFAULT NULL,
  `source_type` varchar(50) DEFAULT NULL,
  `source_id` varchar(100) DEFAULT NULL,
  `source_no` varchar(100) DEFAULT NULL,
  `posting_event` varchar(50) DEFAULT NULL,
  `status` enum('DRAFT','POSTED','REVERSED','VOID') NOT NULL DEFAULT 'DRAFT',
  `total_debit` decimal(19,4) NOT NULL DEFAULT 0.0000,
  `total_kredit` decimal(19,4) NOT NULL DEFAULT 0.0000,
  `reversal_of_journal_id` bigint(20) UNSIGNED DEFAULT NULL,
  `idempotency_key` varchar(255) DEFAULT NULL,
  `created_by` bigint(20) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_by` bigint(20) DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `posted_by` bigint(20) DEFAULT NULL,
  `posted_at` datetime DEFAULT NULL,
  `reversed_by` bigint(20) DEFAULT NULL,
  `reversed_at` datetime DEFAULT NULL,
  `voided_by` bigint(20) DEFAULT NULL,
  `voided_at` datetime DEFAULT NULL,
  `void_reason` varchar(500) DEFAULT NULL,
  `lock_version` int(10) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_jurnal_detail`
--

CREATE TABLE `tbkeu_jurnal_detail` (
  `id_jurnal_detail` bigint(20) UNSIGNED NOT NULL,
  `id_jurnal` bigint(20) UNSIGNED NOT NULL,
  `nomor_baris` smallint(5) UNSIGNED NOT NULL,
  `id_akun` bigint(20) UNSIGNED NOT NULL,
  `keterangan` varchar(500) DEFAULT NULL,
  `debit` decimal(19,4) NOT NULL DEFAULT 0.0000,
  `kredit` decimal(19,4) NOT NULL DEFAULT 0.0000,
  `id_customer` bigint(20) DEFAULT NULL,
  `id_supplier` bigint(20) DEFAULT NULL,
  `id_barang` bigint(20) DEFAULT NULL,
  `id_gudang` bigint(20) DEFAULT NULL,
  `id_departemen` bigint(20) DEFAULT NULL,
  `tanggal_jatuh_tempo` date DEFAULT NULL,
  `nomor_dokumen` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_jurnal_log`
--

CREATE TABLE `tbkeu_jurnal_log` (
  `id_log` bigint(20) UNSIGNED NOT NULL,
  `id_jurnal` bigint(20) UNSIGNED NOT NULL,
  `action` varchar(50) NOT NULL,
  `message` varchar(500) DEFAULT NULL,
  `created_by` bigint(20) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_karismaerp_import_batch`
--

CREATE TABLE `tbkeu_karismaerp_import_batch` (
  `id_batch` bigint(20) UNSIGNED NOT NULL,
  `batch_code` varchar(50) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_hash` varchar(64) DEFAULT NULL,
  `status` enum('DRAFT','VALIDATED','APPLIED','FAILED','CANCELLED') NOT NULL DEFAULT 'APPLIED',
  `total_kelompok` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `total_klasifikasi` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `total_sub_class` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `total_kiraan` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `total_rule_laba_rugi` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `total_rule_neraca` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `validation_message` text DEFAULT NULL,
  `created_by` bigint(20) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `applied_by` bigint(20) DEFAULT NULL,
  `applied_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_karismaerp_kelompok_jurnal`
--

CREATE TABLE `tbkeu_karismaerp_kelompok_jurnal` (
  `id_kelompok_karismaerp` bigint(20) UNSIGNED NOT NULL,
  `id_batch` bigint(20) UNSIGNED DEFAULT NULL,
  `no_kelompok` int(10) UNSIGNED NOT NULL,
  `kode_kelompok` varchar(20) NOT NULL,
  `nama_kelompok` varchar(150) NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `is_auto_source` tinyint(1) NOT NULL DEFAULT 0,
  `simbol` varchar(20) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_kasir_pilihan`
--

CREATE TABLE `tbkeu_kasir_pilihan` (
  `id` int(11) NOT NULL,
  `nama_pilihan` varchar(255) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_kasir_saldo`
--

CREATE TABLE `tbkeu_kasir_saldo` (
  `id` int(11) NOT NULL,
  `id_akun` int(11) NOT NULL,
  `kode_akun` varchar(50) DEFAULT NULL,
  `nama_akun` varchar(150) DEFAULT NULL,
  `is_aktif` tinyint(1) NOT NULL DEFAULT 1,
  `status` varchar(20) NOT NULL DEFAULT 'APPROVED',
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_kas_keluar`
--

CREATE TABLE `tbkeu_kas_keluar` (
  `id_kas_keluar` bigint(20) UNSIGNED NOT NULL,
  `no_referensi` varchar(50) NOT NULL,
  `id_akun_kas` bigint(20) UNSIGNED NOT NULL,
  `penerima` varchar(255) NOT NULL,
  `tanggal` date NOT NULL,
  `memo` varchar(500) DEFAULT NULL,
  `is_inclusive_tax` tinyint(1) DEFAULT 0,
  `is_giro` tinyint(1) DEFAULT 0,
  `total_amount` decimal(19,4) NOT NULL DEFAULT 0.0000,
  `status` enum('DRAFT','POSTED') NOT NULL DEFAULT 'DRAFT',
  `id_jurnal` bigint(20) UNSIGNED DEFAULT NULL,
  `created_by` bigint(20) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_kas_keluar_detail`
--

CREATE TABLE `tbkeu_kas_keluar_detail` (
  `id_kas_keluar_detail` bigint(20) UNSIGNED NOT NULL,
  `id_kas_keluar` bigint(20) UNSIGNED NOT NULL,
  `id_akun` bigint(20) UNSIGNED NOT NULL,
  `nilai` decimal(19,4) NOT NULL DEFAULT 0.0000,
  `nomor_baris` smallint(5) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_kas_masuk`
--

CREATE TABLE `tbkeu_kas_masuk` (
  `id_kas_masuk` bigint(20) UNSIGNED NOT NULL,
  `no_referensi` varchar(50) NOT NULL,
  `id_akun_kas` bigint(20) UNSIGNED NOT NULL,
  `diterima_dari` varchar(255) NOT NULL,
  `tanggal` date NOT NULL,
  `memo` varchar(500) DEFAULT NULL,
  `is_inclusive_tax` tinyint(1) DEFAULT 0,
  `is_giro` tinyint(1) DEFAULT 0,
  `total_amount` decimal(19,4) NOT NULL DEFAULT 0.0000,
  `status` enum('DRAFT','POSTED') NOT NULL DEFAULT 'DRAFT',
  `id_jurnal` bigint(20) UNSIGNED DEFAULT NULL,
  `created_by` bigint(20) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_kas_masuk_detail`
--

CREATE TABLE `tbkeu_kas_masuk_detail` (
  `id_kas_masuk_detail` bigint(20) UNSIGNED NOT NULL,
  `id_kas_masuk` bigint(20) UNSIGNED NOT NULL,
  `id_akun` bigint(20) UNSIGNED NOT NULL,
  `nilai` decimal(19,4) NOT NULL DEFAULT 0.0000,
  `nomor_baris` smallint(5) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_kelompok_dagang`
--

CREATE TABLE `tbkeu_kelompok_dagang` (
  `NOINDEX` int(11) NOT NULL,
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
  `SISTEM` tinyint(1) NOT NULL DEFAULT 0,
  `TANGGALEDIT` datetime DEFAULT NULL,
  `IMAGE` varchar(255) DEFAULT NULL,
  `KODEPENGIRIMANBELI` varchar(20) DEFAULT NULL,
  `KODEPENGIRIMANJUAL` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_klasifikasi_akun`
--

CREATE TABLE `tbkeu_klasifikasi_akun` (
  `id_klasifikasi` tinyint(3) UNSIGNED NOT NULL,
  `kode_klasifikasi` varchar(10) NOT NULL,
  `nama_klasifikasi` varchar(100) NOT NULL,
  `alias_klasifikasi` varchar(100) DEFAULT NULL,
  `jenis_laporan` enum('NERACA','LABA_RUGI') NOT NULL,
  `saldo_normal` varchar(20) NOT NULL,
  `urutan` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_mapping_akun`
--

CREATE TABLE `tbkeu_mapping_akun` (
  `id_mapping` bigint(20) UNSIGNED NOT NULL,
  `source_module` varchar(50) NOT NULL DEFAULT '*',
  `source_type` varchar(50) NOT NULL DEFAULT '*',
  `scope_type` varchar(30) NOT NULL DEFAULT 'GLOBAL',
  `scope_key` varchar(100) NOT NULL DEFAULT '*',
  `posting_event` varchar(50) NOT NULL,
  `account_role` varchar(80) NOT NULL,
  `entry_side` enum('DEBIT','KREDIT','ANY') NOT NULL DEFAULT 'ANY',
  `id_akun` bigint(20) UNSIGNED NOT NULL,
  `priority` smallint(5) UNSIGNED NOT NULL DEFAULT 100,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `keterangan` varchar(255) DEFAULT NULL,
  `created_by` bigint(20) DEFAULT NULL,
  `updated_by` bigint(20) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_nomor_dokumen`
--

CREATE TABLE `tbkeu_nomor_dokumen` (
  `id_nomor` bigint(20) UNSIGNED NOT NULL,
  `kode_jenis_jurnal` varchar(20) NOT NULL,
  `periode_yyyymm` char(6) NOT NULL,
  `last_number` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_pembayaran`
--

CREATE TABLE `tbkeu_pembayaran` (
  `id_pembayaran` bigint(20) UNSIGNED NOT NULL,
  `payment_type` enum('CUSTOMER_PAYMENT','SUPPLIER_PAYMENT') NOT NULL,
  `nomor_pembayaran` varchar(100) NOT NULL,
  `tanggal_pembayaran` date NOT NULL,
  `source_module` varchar(50) DEFAULT NULL,
  `source_type` varchar(50) DEFAULT NULL,
  `source_id` varchar(100) DEFAULT NULL,
  `source_no` varchar(100) DEFAULT NULL,
  `id_customer` bigint(20) DEFAULT NULL,
  `id_supplier` bigint(20) DEFAULT NULL,
  `amount` decimal(19,4) NOT NULL DEFAULT 0.0000,
  `allocated_amount` decimal(19,4) NOT NULL DEFAULT 0.0000,
  `unapplied_amount` decimal(19,4) NOT NULL DEFAULT 0.0000,
  `status` enum('DRAFT','POSTED','VOID') NOT NULL DEFAULT 'DRAFT',
  `id_jurnal` bigint(20) UNSIGNED DEFAULT NULL,
  `keterangan` varchar(500) DEFAULT NULL,
  `created_by` bigint(20) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_by` bigint(20) DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_pembayaran_alokasi`
--

CREATE TABLE `tbkeu_pembayaran_alokasi` (
  `id_alokasi` bigint(20) UNSIGNED NOT NULL,
  `id_pembayaran` bigint(20) UNSIGNED NOT NULL,
  `nomor_baris` smallint(5) UNSIGNED NOT NULL,
  `invoice_source_module` varchar(50) DEFAULT NULL,
  `invoice_source_type` varchar(50) DEFAULT NULL,
  `invoice_source_id` varchar(100) DEFAULT NULL,
  `invoice_no` varchar(100) DEFAULT NULL,
  `amount_allocated` decimal(19,4) NOT NULL DEFAULT 0.0000,
  `keterangan` varchar(500) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_pembayaran_faktur`
--

CREATE TABLE `tbkeu_pembayaran_faktur` (
  `id_pembayaran` int(10) UNSIGNED NOT NULL,
  `id_faktur` int(10) UNSIGNED NOT NULL,
  `no_faktur` varchar(30) NOT NULL,
  `no_faktur_konsinyasi` varchar(50) DEFAULT NULL,
  `tanggal_pembayaran` date NOT NULL,
  `jumlah_pembayaran` decimal(16,2) NOT NULL DEFAULT 0.00,
  `jumlah_diskon` decimal(16,2) DEFAULT 0.00,
  `skema_potongan_z` int(11) NOT NULL DEFAULT 0,
  `qty_konsinyasi` decimal(15,3) DEFAULT NULL,
  `kd_barang` varchar(50) DEFAULT NULL,
  `id_settlement` int(11) DEFAULT NULL,
  `id_faktur_detail` int(11) DEFAULT NULL,
  `qty_realisasi` decimal(15,3) DEFAULT NULL,
  `metode_pembayaran` varchar(100) DEFAULT NULL,
  `cara_pembayaran` varchar(50) DEFAULT NULL,
  `tanggal_bg_cair` date DEFAULT NULL,
  `no_bg` varchar(50) DEFAULT NULL,
  `nama_bank` varchar(100) DEFAULT NULL,
  `status_bg` varchar(20) NOT NULL DEFAULT 'not_bg',
  `status_kasir` varchar(20) NOT NULL DEFAULT 'valid',
  `kasir_approved_by` varchar(100) DEFAULT NULL,
  `kasir_approved_at` datetime DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'POSTED',
  `unpost_by` varchar(100) DEFAULT NULL,
  `unpost_at` datetime DEFAULT NULL,
  `unpost_reason` varchar(255) DEFAULT NULL,
  `bg_cair_by` varchar(100) DEFAULT NULL,
  `bg_cair_at` datetime DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `create_by` varchar(100) DEFAULT NULL,
  `create_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_penyesuaian_barang`
--

CREATE TABLE `tbkeu_penyesuaian_barang` (
  `id_penyesuaian` bigint(20) UNSIGNED NOT NULL,
  `no_referensi` varchar(50) NOT NULL,
  `tanggal` date NOT NULL,
  `keterangan` varchar(255) DEFAULT 'Penyesuaian Persediaan',
  `id_gudang_dari` int(11) DEFAULT NULL,
  `id_gudang_ke` int(11) DEFAULT NULL,
  `total_nilai` decimal(18,2) DEFAULT 0.00,
  `status` enum('DRAFT','POSTED') DEFAULT 'DRAFT',
  `id_jurnal` bigint(20) DEFAULT NULL,
  `created_by` bigint(20) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_penyesuaian_barang_detail`
--

CREATE TABLE `tbkeu_penyesuaian_barang_detail` (
  `id_detail` bigint(20) UNSIGNED NOT NULL,
  `id_penyesuaian` bigint(20) UNSIGNED NOT NULL,
  `kd_barang` varchar(50) NOT NULL,
  `nm_barang` varchar(255) DEFAULT '',
  `jumlah` decimal(15,3) NOT NULL DEFAULT 0.000,
  `satuan` varchar(50) DEFAULT '',
  `no_lot` varchar(50) DEFAULT '',
  `expired_date` date DEFAULT NULL,
  `lot_data` text DEFAULT NULL,
  `id_akun` bigint(20) UNSIGNED DEFAULT NULL,
  `nomor_baris` int(11) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_periode_fiskal`
--

CREATE TABLE `tbkeu_periode_fiskal` (
  `id_periode` bigint(20) UNSIGNED NOT NULL,
  `kode_periode` varchar(20) NOT NULL,
  `nama_periode` varchar(100) NOT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date NOT NULL,
  `status` enum('OPEN','CLOSED') NOT NULL DEFAULT 'OPEN',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `closed_by` bigint(20) DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  `reopened_by` bigint(20) DEFAULT NULL,
  `reopened_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_periode_fiskal_log`
--

CREATE TABLE `tbkeu_periode_fiskal_log` (
  `id_log` bigint(20) UNSIGNED NOT NULL,
  `id_periode` bigint(20) UNSIGNED NOT NULL,
  `action` enum('OPEN','CLOSE','REOPEN') NOT NULL,
  `reason` varchar(500) NOT NULL,
  `approval_by` bigint(20) DEFAULT NULL,
  `approval_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_posting_exception`
--

CREATE TABLE `tbkeu_posting_exception` (
  `id_exception` bigint(20) UNSIGNED NOT NULL,
  `source_module` varchar(50) DEFAULT NULL,
  `source_type` varchar(50) DEFAULT NULL,
  `source_id` varchar(100) DEFAULT NULL,
  `source_no` varchar(100) DEFAULT NULL,
  `posting_event` varchar(50) DEFAULT NULL,
  `error_code` varchar(80) NOT NULL,
  `error_message` varchar(1000) NOT NULL,
  `payload_json` longtext DEFAULT NULL,
  `status` enum('OPEN','RESOLVED','IGNORED') NOT NULL DEFAULT 'OPEN',
  `retry_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `occurrence_count` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `last_occurred_at` datetime DEFAULT NULL,
  `last_retry_at` datetime DEFAULT NULL,
  `id_jurnal` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `resolved_by` bigint(20) DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `resolution_note` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_reopen_approval_log`
--

CREATE TABLE `tbkeu_reopen_approval_log` (
  `id_approval_log` bigint(20) UNSIGNED NOT NULL,
  `id_reopen` bigint(20) UNSIGNED NOT NULL,
  `approval_level` enum('MANAGER','DIRECTOR') NOT NULL,
  `decision` enum('APPROVED','REJECTED') NOT NULL,
  `decision_by` bigint(20) NOT NULL,
  `decision_at` datetime NOT NULL DEFAULT current_timestamp(),
  `note` varchar(1000) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_reopen_request`
--

CREATE TABLE `tbkeu_reopen_request` (
  `id_reopen` bigint(20) UNSIGNED NOT NULL,
  `id_periode` bigint(20) UNSIGNED NOT NULL,
  `id_closing` bigint(20) UNSIGNED NOT NULL,
  `reason` text NOT NULL,
  `correction_plan` text NOT NULL,
  `status` enum('PENDING_MANAGER','PENDING_DIRECTOR','APPROVED','REJECTED','EXPIRED','COMPLETED') NOT NULL DEFAULT 'PENDING_MANAGER',
  `requested_by` bigint(20) NOT NULL,
  `requested_at` datetime NOT NULL DEFAULT current_timestamp(),
  `manager_approved_by` bigint(20) DEFAULT NULL,
  `manager_approved_at` datetime DEFAULT NULL,
  `director_approved_by` bigint(20) DEFAULT NULL,
  `director_approved_at` datetime DEFAULT NULL,
  `reopen_until` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `rejection_note` varchar(1000) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_report_rule_akun`
--

CREATE TABLE `tbkeu_report_rule_akun` (
  `id_rule` bigint(20) UNSIGNED NOT NULL,
  `id_batch` bigint(20) UNSIGNED DEFAULT NULL,
  `statement_type` enum('LABA_RUGI','NERACA') NOT NULL,
  `id_akun` bigint(20) UNSIGNED DEFAULT NULL,
  `kode_rekening_source` varchar(30) NOT NULL,
  `kode_rekening_normalized` varchar(30) NOT NULL,
  `nama_rekening_source` varchar(150) DEFAULT NULL,
  `klasifikasi_source` varchar(100) DEFAULT NULL,
  `group_source` varchar(150) DEFAULT NULL,
  `bertambah_side` enum('DEBIT','KREDIT') NOT NULL,
  `berkurang_side` enum('DEBIT','KREDIT') NOT NULL,
  `urutan` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_saldo_awal_akun`
--

CREATE TABLE `tbkeu_saldo_awal_akun` (
  `id_saldo_awal` bigint(20) UNSIGNED NOT NULL,
  `id_akun` bigint(20) UNSIGNED NOT NULL,
  `tanggal_saldo` date NOT NULL,
  `debit` decimal(19,4) NOT NULL DEFAULT 0.0000,
  `kredit` decimal(19,4) NOT NULL DEFAULT 0.0000,
  `keterangan` varchar(255) DEFAULT NULL,
  `is_migrated` tinyint(1) NOT NULL DEFAULT 0,
  `id_jurnal` bigint(20) UNSIGNED DEFAULT NULL,
  `created_by` bigint(20) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_by` bigint(20) DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `migrated_by` bigint(20) DEFAULT NULL,
  `migrated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_saldo_normal`
--

CREATE TABLE `tbkeu_saldo_normal` (
  `kode_saldo` varchar(20) NOT NULL,
  `nama_saldo` varchar(50) NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `urutan` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_sub_klasifikasi_akun`
--

CREATE TABLE `tbkeu_sub_klasifikasi_akun` (
  `id_sub_klasifikasi` bigint(20) UNSIGNED NOT NULL,
  `id_batch` bigint(20) UNSIGNED DEFAULT NULL,
  `kode_sub_klasifikasi` varchar(30) NOT NULL,
  `id_klasifikasi` tinyint(3) UNSIGNED NOT NULL,
  `nama_sub_klasifikasi` varchar(150) NOT NULL,
  `alias_sub_klasifikasi` varchar(150) DEFAULT NULL,
  `nama_temp_karismaerp` varchar(150) DEFAULT NULL,
  `cashflow_id` varchar(30) DEFAULT NULL,
  `tanggal_edit_source` varchar(50) DEFAULT NULL,
  `id_akun_header` bigint(20) UNSIGNED DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_tipe_kontrol`
--

CREATE TABLE `tbkeu_tipe_kontrol` (
  `kode_tipe_kontrol` varchar(50) NOT NULL,
  `nama_tipe_kontrol` varchar(100) NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `urutan` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkeu_transaksi_kasir`
--

CREATE TABLE `tbkeu_transaksi_kasir` (
  `id` int(11) NOT NULL,
  `no_transaksi` varchar(50) NOT NULL,
  `tanggal` date NOT NULL,
  `jenis_transaksi` enum('kas_masuk','kas_keluar') NOT NULL,
  `pilihan` varchar(255) NOT NULL,
  `nominal` decimal(18,2) NOT NULL DEFAULT 0.00,
  `nominal_kembali` decimal(15,2) NOT NULL DEFAULT 0.00,
  `keterangan` text DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `nama_user` varchar(150) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `id_saldo_kasir` int(11) DEFAULT NULL,
  `id_ref` int(11) DEFAULT NULL,
  `is_settled` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkmt_dca`
--

CREATE TABLE `tbkmt_dca` (
  `id` int(11) NOT NULL,
  `tanggal_dca` date NOT NULL,
  `bulan` tinyint(2) NOT NULL,
  `tahun` year(4) NOT NULL,
  `id_wilayah` int(11) NOT NULL,
  `nama_mdo` varchar(100) DEFAULT NULL,
  `abm` varchar(100) DEFAULT NULL,
  `uraian` varchar(255) DEFAULT NULL,
  `um` decimal(15,2) DEFAULT 0.00,
  `refund` decimal(15,2) DEFAULT 0.00,
  `real_biaya` decimal(15,2) DEFAULT 0.00,
  `total_biaya` decimal(15,2) DEFAULT 0.00,
  `status_verifikasi` tinyint(1) NOT NULL DEFAULT 0,
  `verified_by` int(11) DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `verified_notes` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkmt_dca_detail`
--

CREATE TABLE `tbkmt_dca_detail` (
  `id` int(11) NOT NULL,
  `id_dca` int(11) NOT NULL,
  `id_kegiatan` int(11) DEFAULT NULL,
  `nama_kegiatan` varchar(150) NOT NULL,
  `tgl_kegiatan` date DEFAULT NULL,
  `tgl_kasbon` date DEFAULT NULL,
  `jml_peserta` int(11) DEFAULT 0,
  `qty_bisi` decimal(10,2) DEFAULT 0.00,
  `qty_q235` decimal(10,2) DEFAULT 0.00,
  `qty_cp` decimal(12,2) NOT NULL DEFAULT 0.00,
  `um` decimal(15,2) DEFAULT 0.00,
  `refund` decimal(15,2) DEFAULT 0.00,
  `real_biaya` decimal(15,2) DEFAULT 0.00,
  `total_biaya` decimal(15,2) DEFAULT 0.00,
  `keterangan` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkmt_dca_kegiatan`
--

CREATE TABLE `tbkmt_dca_kegiatan` (
  `id` int(11) NOT NULL,
  `nama_kegiatan` varchar(150) NOT NULL,
  `is_custom` tinyint(1) DEFAULT 0 COMMENT '0=master bawaan, 1=tambahan user',
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkmt_dca_verifikasi_log`
--

CREATE TABLE `tbkmt_dca_verifikasi_log` (
  `id` int(11) NOT NULL,
  `id_dca` int(11) NOT NULL,
  `aksi` varchar(50) NOT NULL COMMENT 'verifikasi / batal_verifikasi',
  `id_user` int(11) NOT NULL,
  `nama_user` varchar(100) DEFAULT NULL,
  `catatan` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Log riwayat verifikasi DCA KMT CORN';

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkmt_gaji`
--

CREATE TABLE `tbkmt_gaji` (
  `id` int(11) NOT NULL,
  `id_wilayah` int(11) NOT NULL,
  `nama` varchar(150) NOT NULL,
  `posisi` varchar(100) DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  `tgl_mulai` date DEFAULT NULL,
  `tgl_resign` date DEFAULT NULL,
  `gaji_jan` decimal(15,2) DEFAULT 0.00,
  `gaji_feb` decimal(15,2) DEFAULT 0.00,
  `gaji_mar` decimal(15,2) DEFAULT 0.00,
  `gaji_apr` decimal(15,2) DEFAULT 0.00,
  `gaji_mei` decimal(15,2) DEFAULT 0.00,
  `gaji_jun` decimal(15,2) DEFAULT 0.00,
  `gaji_jul` decimal(15,2) DEFAULT 0.00,
  `gaji_agu` decimal(15,2) DEFAULT 0.00,
  `gaji_sep` decimal(15,2) DEFAULT 0.00,
  `gaji_okt` decimal(15,2) DEFAULT 0.00,
  `gaji_nov` decimal(15,2) DEFAULT 0.00,
  `gaji_des` decimal(15,2) DEFAULT 0.00,
  `tahun` year(4) NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkmt_omset`
--

CREATE TABLE `tbkmt_omset` (
  `id` int(11) NOT NULL,
  `no_urut` varchar(20) DEFAULT NULL,
  `kode` varchar(20) DEFAULT NULL,
  `bulan` tinyint(2) NOT NULL,
  `tahun` year(4) NOT NULL,
  `tanggal` date DEFAULT NULL,
  `nomor` varchar(50) DEFAULT NULL,
  `inputer` varchar(100) DEFAULT NULL,
  `no_retur` varchar(50) DEFAULT NULL,
  `tgl_retur` date DEFAULT NULL,
  `sales_so` varchar(100) DEFAULT NULL,
  `sc` varchar(100) DEFAULT NULL,
  `se` varchar(100) DEFAULT NULL,
  `wilayah_se` varchar(100) DEFAULT NULL,
  `kontak_person` varchar(150) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `id_wilayah` int(11) NOT NULL,
  `nama_toko` varchar(200) DEFAULT NULL,
  `kota` varchar(100) DEFAULT NULL,
  `merk` varchar(100) DEFAULT NULL,
  `jenis` varchar(100) DEFAULT NULL,
  `golongan` varchar(100) DEFAULT NULL,
  `point` decimal(10,2) DEFAULT 0.00,
  `fokus` varchar(100) DEFAULT NULL,
  `kode_produk` varchar(50) DEFAULT NULL,
  `produk` varchar(200) DEFAULT NULL,
  `quantity` decimal(10,2) DEFAULT 0.00,
  `unit` varchar(20) DEFAULT NULL,
  `box` decimal(10,2) DEFAULT 0.00,
  `ltr_kg` decimal(10,2) DEFAULT 0.00,
  `harga_inc_ppn` decimal(15,2) DEFAULT 0.00,
  `penj_dpp_neto` decimal(15,2) DEFAULT 0.00,
  `penj_inc_ppn_neto` decimal(15,2) DEFAULT 0.00,
  `keterangan` text DEFAULT NULL,
  `tgl_kirim` date DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkmt_operasional`
--

CREATE TABLE `tbkmt_operasional` (
  `id` int(11) NOT NULL,
  `id_wilayah` int(11) NOT NULL,
  `nama_mdo` varchar(100) DEFAULT NULL,
  `um` decimal(15,2) DEFAULT 0.00,
  `refund` decimal(15,2) DEFAULT 0.00,
  `bulan` tinyint(2) NOT NULL,
  `tahun` year(4) NOT NULL,
  `tanggal` date NOT NULL,
  `nama` varchar(100) NOT NULL,
  `hotel` decimal(15,2) DEFAULT 0.00,
  `per_diem` decimal(15,2) DEFAULT 0.00,
  `entertainment` decimal(15,2) DEFAULT 0.00,
  `communication` decimal(15,2) DEFAULT 0.00,
  `atk` decimal(15,2) DEFAULT 0.00,
  `gasoline` decimal(15,2) DEFAULT 0.00,
  `sparepart_service` decimal(15,2) DEFAULT 0.00,
  `retribusi_toll_parkir` decimal(15,2) DEFAULT 0.00,
  `transportasi` decimal(15,2) DEFAULT 0.00,
  `pos_paket` decimal(15,2) DEFAULT 0.00,
  `tambah_angin` decimal(15,2) DEFAULT 0.00,
  `tambal_ban` decimal(15,2) DEFAULT 0.00,
  `indekost` decimal(15,2) DEFAULT 0.00,
  `sewa_kendaraan` decimal(15,2) DEFAULT 0.00,
  `lain_lain` decimal(15,2) DEFAULT 0.00,
  `total_biaya` decimal(15,2) GENERATED ALWAYS AS (ifnull(`hotel`,0) + ifnull(`per_diem`,0) + ifnull(`entertainment`,0) + ifnull(`communication`,0) + ifnull(`atk`,0) + ifnull(`gasoline`,0) + ifnull(`sparepart_service`,0) + ifnull(`retribusi_toll_parkir`,0) + ifnull(`transportasi`,0) + ifnull(`pos_paket`,0) + ifnull(`tambah_angin`,0) + ifnull(`tambal_ban`,0) + ifnull(`indekost`,0) + ifnull(`sewa_kendaraan`,0) + ifnull(`lain_lain`,0)) STORED,
  `status_verifikasi` tinyint(1) NOT NULL DEFAULT 0 COMMENT '0=Belum, 1=Sudah Diverifikasi',
  `verified_by` int(11) DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `verified_notes` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkmt_operasional_verifikasi_log`
--

CREATE TABLE `tbkmt_operasional_verifikasi_log` (
  `id` int(11) NOT NULL,
  `id_operasional` int(11) NOT NULL,
  `aksi` varchar(50) NOT NULL COMMENT 'verifikasi / batal_verifikasi',
  `id_user` int(11) NOT NULL,
  `nama_user` varchar(100) DEFAULT NULL,
  `catatan` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Log riwayat verifikasi Operasional KMT CORN';

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkmt_others`
--

CREATE TABLE `tbkmt_others` (
  `id` int(11) NOT NULL,
  `id_wilayah` int(11) NOT NULL,
  `bulan` tinyint(2) NOT NULL,
  `tahun` year(4) NOT NULL,
  `tanggal` date NOT NULL,
  `uraian` varchar(255) NOT NULL,
  `total_biaya` decimal(15,2) DEFAULT 0.00,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkmt_promo_material`
--

CREATE TABLE `tbkmt_promo_material` (
  `id` int(11) NOT NULL,
  `id_wilayah` int(11) NOT NULL,
  `bulan` tinyint(2) NOT NULL,
  `tahun` year(4) NOT NULL,
  `tanggal` date NOT NULL,
  `supplier` varchar(200) DEFAULT NULL,
  `nama_item` varchar(200) NOT NULL,
  `kategori` varchar(100) DEFAULT NULL,
  `qty` int(11) DEFAULT 1,
  `satuan` varchar(50) DEFAULT NULL,
  `harga_satuan` decimal(15,2) DEFAULT 0.00,
  `total_biaya` decimal(15,2) DEFAULT 0.00,
  `promo_material` decimal(15,2) DEFAULT 0.00,
  `peralatan` decimal(15,2) DEFAULT 0.00,
  `keterangan` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkmt_retur`
--

CREATE TABLE `tbkmt_retur` (
  `id` int(11) NOT NULL,
  `id_omset` int(11) DEFAULT NULL,
  `id_wilayah` int(11) NOT NULL,
  `no_lpb` varchar(50) DEFAULT NULL,
  `bulan` tinyint(2) NOT NULL,
  `tahun` year(4) NOT NULL,
  `tanggal_retur` date NOT NULL,
  `no_retur` varchar(50) DEFAULT NULL,
  `tgl_fak_retur` date DEFAULT NULL,
  `no_faktur` varchar(50) DEFAULT NULL,
  `nama_toko` varchar(200) DEFAULT NULL,
  `kontak_person` varchar(150) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `produk` varchar(200) DEFAULT NULL,
  `sc` varchar(100) DEFAULT NULL,
  `kode_toko` varchar(20) DEFAULT NULL,
  `kota` varchar(100) DEFAULT NULL,
  `merk` varchar(100) DEFAULT NULL,
  `jenis` varchar(100) DEFAULT NULL,
  `golongan` varchar(50) DEFAULT NULL,
  `prod` varchar(100) DEFAULT NULL,
  `point` decimal(10,2) DEFAULT 0.00,
  `fokus` varchar(50) DEFAULT NULL,
  `kode_produk` varchar(20) DEFAULT NULL,
  `harga_dpp` decimal(15,2) DEFAULT 0.00,
  `quantity` decimal(10,2) DEFAULT 0.00,
  `unit` varchar(50) DEFAULT NULL,
  `nilai_retur` decimal(15,2) DEFAULT 0.00,
  `kurangi_target` tinyint(1) DEFAULT 0 COMMENT '1=kurangi target ABM, 0=tidak',
  `keterangan` text DEFAULT NULL,
  `keterangan_detail` text DEFAULT NULL,
  `kategori` varchar(100) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbkmt_wilayah`
--

CREATE TABLE `tbkmt_wilayah` (
  `id` int(11) NOT NULL,
  `kode_wilayah` varchar(10) NOT NULL,
  `nama_wilayah` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tblpb_faktur_pajak`
--

CREATE TABLE `tblpb_faktur_pajak` (
  `id_faktur_pajak` int(11) NOT NULL,
  `id_lpb` int(11) NOT NULL,
  `no_seri_fp` varchar(50) DEFAULT NULL,
  `tgl_fp` date DEFAULT NULL,
  `tgl_terima_fp` date DEFAULT NULL,
  `tgl_input_fp` datetime DEFAULT current_timestamp(),
  `lapor_spt_masa` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_akun_tr`
--

CREATE TABLE `tbpo_akun_tr` (
  `id_akun` int(11) NOT NULL,
  `kd_akun` varchar(25) NOT NULL,
  `ket_akun` text NOT NULL,
  `input_by` varchar(25) NOT NULL,
  `create_at` datetime NOT NULL,
  `update_by` varchar(25) NOT NULL,
  `update_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_barang`
--

CREATE TABLE `tbpo_barang` (
  `id_barang` int(11) NOT NULL,
  `kode_barang` varchar(25) NOT NULL,
  `kd_suplier` varchar(25) NOT NULL,
  `nama_barang` text NOT NULL,
  `produsen` varchar(150) DEFAULT NULL,
  `spesifikasi_merk` varchar(255) DEFAULT NULL,
  `golongan` varchar(100) DEFAULT NULL,
  `kelompok` varchar(100) DEFAULT NULL,
  `komposisi` text DEFAULT NULL,
  `grup` varchar(100) DEFAULT NULL,
  `satuan` varchar(50) DEFAULT NULL,
  `kotak` int(11) NOT NULL DEFAULT 0,
  `pcs` int(11) NOT NULL DEFAULT 0,
  `dus` int(11) NOT NULL DEFAULT 0,
  `berat` decimal(15,2) NOT NULL DEFAULT 0.00,
  `kubikasi` decimal(12,6) NOT NULL DEFAULT 0.000000,
  `isi` decimal(15,2) NOT NULL DEFAULT 0.00,
  `kemasan` decimal(15,2) NOT NULL DEFAULT 0.00,
  `note_barang` varchar(30) DEFAULT '' COMMENT 'DEAD_STOCK / SLOW_MOVING',
  `notepo` varchar(10) DEFAULT '' COMMENT 'SP (Sesuai PO) / TP (Tidak PO)',
  `kategori_logistik` varchar(30) DEFAULT '' COMMENT 'BENIH / OBAT_TANPA_LOT / OBAT_DENGAN_LOT',
  `stock_minimum` int(11) NOT NULL DEFAULT 0,
  `merk_barang` text NOT NULL,
  `kelompok_dagang` text DEFAULT NULL,
  `kelompok_barang` text DEFAULT NULL,
  `kategori_barang` text DEFAULT NULL,
  `bhn_aktif` text DEFAULT NULL,
  `produk_fokus` text DEFAULT NULL,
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
  `kode_akun_retur_penjualan` varchar(30) DEFAULT '41034',
  `min_margin_percent` decimal(5,2) DEFAULT 10.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_barang_akun`
--

CREATE TABLE `tbpo_barang_akun` (
  `kode_barang` varchar(30) NOT NULL,
  `kode_akun_penjualan` varchar(30) DEFAULT NULL,
  `kode_akun_persediaan` varchar(30) DEFAULT NULL,
  `kode_akun_harga_pokok` varchar(30) DEFAULT NULL,
  `kode_akun_retur_penjualan` varchar(30) DEFAULT NULL,
  `kode_akun_pengiriman_beli` varchar(30) DEFAULT NULL,
  `kode_akun_pengiriman_jual` varchar(30) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_barang_nk`
--

CREATE TABLE `tbpo_barang_nk` (
  `id_brg_nk` int(11) NOT NULL,
  `kd_barang` varchar(25) NOT NULL,
  `kd_br_adm` varchar(25) NOT NULL,
  `kat_barang` varchar(25) NOT NULL,
  `nama_barang` text NOT NULL,
  `descnk` text NOT NULL,
  `satuan` int(11) NOT NULL,
  `minimum_stock` decimal(18,2) NOT NULL DEFAULT 0.00,
  `gbr_barang` text NOT NULL,
  `qrcode_path` text NOT NULL,
  `qrcode_data` varchar(50) NOT NULL,
  `inputer` varchar(25) NOT NULL,
  `create_at` datetime NOT NULL,
  `last_updated` varchar(25) NOT NULL,
  `update_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `kd_lokasi` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_barang_nk_lokasi`
--

CREATE TABLE `tbpo_barang_nk_lokasi` (
  `id_lokasi` int(11) NOT NULL,
  `nama_lokasi` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_barang_packaging`
--

CREATE TABLE `tbpo_barang_packaging` (
  `id_packaging` int(11) NOT NULL,
  `id_barang` int(11) NOT NULL,
  `isi_kemasan` decimal(20,6) DEFAULT NULL,
  `satuan_kemasan` varchar(20) DEFAULT NULL,
  `isi_per_dos` decimal(20,6) DEFAULT NULL,
  `isi_per_inner` decimal(20,6) DEFAULT NULL,
  `inner_per_dos` decimal(20,6) DEFAULT NULL,
  `satuan_dasar` varchar(20) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_detail_po`
--

CREATE TABLE `tbpo_detail_po` (
  `id_det_po` int(11) NOT NULL,
  `kd_po` varchar(255) NOT NULL,
  `no_po` varchar(255) NOT NULL,
  `tgl_transaksi` date NOT NULL,
  `kd_suplier` varchar(25) NOT NULL,
  `kd_barang` varchar(25) NOT NULL,
  `nama_barang` text NOT NULL,
  `satuan` text NOT NULL,
  `qty` double NOT NULL,
  `isi` decimal(15,2) DEFAULT 0.00,
  `kemasan` decimal(15,2) DEFAULT 0.00,
  `qty_kecil` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `hrg_satuan` double NOT NULL,
  `harga_satuan_exclude` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `harga_satuan_kecil` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `harga_satuan_kecil_exclude` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `hrg_diskon` double NOT NULL DEFAULT 0,
  `hrg_total` double NOT NULL,
  `hrg_total_diskon` double NOT NULL DEFAULT 0,
  `id_diskon_merk` int(11) DEFAULT NULL,
  `satuan_diskon` varchar(10) DEFAULT NULL,
  `nominal_diskon` decimal(15,2) NOT NULL DEFAULT 0.00,
  `diskon_satuan_kecil` decimal(15,2) NOT NULL DEFAULT 0.00,
  `harga_satuan_kecil_setelah_diskon` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_harga_setelah_diskon` decimal(15,2) NOT NULL DEFAULT 0.00,
  `is_bonus` tinyint(1) NOT NULL DEFAULT 0,
  `keterangan_bonus` varchar(255) NOT NULL DEFAULT '',
  `keterangan_harga_ppn` varchar(20) NOT NULL DEFAULT '',
  `kd_user` varchar(25) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_detail_po_nk`
--

CREATE TABLE `tbpo_detail_po_nk` (
  `id_det_po_nk` int(11) NOT NULL,
  `kd_po_nk` varchar(25) NOT NULL,
  `kd_po_req` varchar(25) NOT NULL,
  `kd_user` varchar(25) NOT NULL,
  `tgl_transaksi` text NOT NULL,
  `kd_bsys` varchar(25) NOT NULL,
  `kd_barang` varchar(25) NOT NULL,
  `nama_barang` text NOT NULL,
  `deskripsi` text NOT NULL,
  `keterangan` text NOT NULL,
  `qty` int(11) NOT NULL,
  `satuan` int(11) NOT NULL,
  `kat_barang` varchar(25) NOT NULL,
  `hrg_satuan` int(11) NOT NULL,
  `hrg_nyata` int(11) NOT NULL,
  `total_harga` int(11) NOT NULL,
  `total_nyata` int(11) NOT NULL,
  `gbr_produk` varchar(255) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_detail_req`
--

CREATE TABLE `tbpo_detail_req` (
  `id_det_po_nk` int(11) NOT NULL,
  `kd_po_nk` varchar(25) NOT NULL,
  `kd_user` varchar(25) NOT NULL,
  `tgl_transaksi` text NOT NULL,
  `kd_bsys` varchar(25) NOT NULL,
  `kd_barang` varchar(25) NOT NULL,
  `nama_barang` text NOT NULL,
  `deskripsi` text NOT NULL,
  `keterangan` text NOT NULL,
  `qty` int(11) NOT NULL,
  `satuan` int(11) NOT NULL,
  `kat_barang` varchar(25) NOT NULL,
  `status` int(11) NOT NULL,
  `sts_done` int(11) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_diskon`
--

CREATE TABLE `tbpo_diskon` (
  `id_diskon` int(11) NOT NULL,
  `kd_po` varchar(255) NOT NULL,
  `kd_suplier` varchar(25) NOT NULL,
  `keterangan` varchar(255) NOT NULL,
  `nominal` double NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_diskon_merk`
--

CREATE TABLE `tbpo_diskon_merk` (
  `id_diskon` int(11) NOT NULL,
  `no_po` varchar(50) DEFAULT NULL,
  `merk_barang` varchar(255) NOT NULL,
  `satuan_diskon` enum('BOX','PCS','LTR','KG') NOT NULL,
  `nominal_diskon` decimal(15,2) NOT NULL DEFAULT 0.00,
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_file_bukti_beli`
--

CREATE TABLE `tbpo_file_bukti_beli` (
  `id_fk_bukti` int(11) NOT NULL,
  `kd_po_nk` varchar(255) NOT NULL,
  `keterangan` text NOT NULL,
  `user_upload` varchar(255) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_uploaded` varchar(255) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_file_nk`
--

CREATE TABLE `tbpo_file_nk` (
  `id_file_nk` int(11) NOT NULL,
  `kd_po_nk` varchar(255) NOT NULL,
  `keterangan` text NOT NULL,
  `user_upload` varchar(25) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_uploaded` varchar(255) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_formula`
--

CREATE TABLE `tbpo_formula` (
  `id_formula` int(11) NOT NULL,
  `kode_formula` varchar(50) NOT NULL,
  `nama_formula` varchar(150) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `formula_expression` text NOT NULL,
  `output_label` varchar(100) NOT NULL,
  `output_unit` varchar(50) DEFAULT NULL,
  `rounding_mode` enum('none','round','ceil','floor') DEFAULT 'none',
  `decimal_place` int(11) DEFAULT 2,
  `status` tinyint(4) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_formula_result`
--

CREATE TABLE `tbpo_formula_result` (
  `id_result` int(11) NOT NULL,
  `id_po_detail` int(11) DEFAULT NULL,
  `id_formula` int(11) NOT NULL,
  `input_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `formula_expression` text NOT NULL,
  `result_value` decimal(20,6) NOT NULL,
  `result_label` varchar(100) DEFAULT NULL,
  `result_unit` varchar(50) DEFAULT NULL,
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_formula_variable`
--

CREATE TABLE `tbpo_formula_variable` (
  `id_variable` int(11) NOT NULL,
  `id_formula` int(11) NOT NULL,
  `variable_key` varchar(100) NOT NULL,
  `variable_label` varchar(150) NOT NULL,
  `input_type` enum('number','decimal','currency') DEFAULT 'decimal',
  `unit` varchar(50) DEFAULT NULL,
  `default_value` decimal(20,6) DEFAULT NULL,
  `is_required` tinyint(4) DEFAULT 1,
  `sort_order` int(11) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_generateqrcode`
--

CREATE TABLE `tbpo_generateqrcode` (
  `id_gqrcode` int(11) NOT NULL,
  `kd_qrcode` varchar(25) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_generate_kd`
--

CREATE TABLE `tbpo_generate_kd` (
  `id` int(11) NOT NULL,
  `kd_barang` varchar(25) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_generate_kd_ponk`
--

CREATE TABLE `tbpo_generate_kd_ponk` (
  `id` int(11) NOT NULL,
  `kd_barang` varchar(25) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_kat_br`
--

CREATE TABLE `tbpo_kat_br` (
  `id_kat_br` int(11) NOT NULL,
  `kd_kat` varchar(25) NOT NULL,
  `nama_kategori` text NOT NULL,
  `keterangan` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_notetemplate`
--

CREATE TABLE `tbpo_notetemplate` (
  `id_nt_template` int(11) NOT NULL,
  `kd_nt_template` varchar(255) NOT NULL,
  `nama_note` text NOT NULL,
  `shipment_to` text NOT NULL,
  `alamat_ship` text NOT NULL,
  `cp_shipment` text NOT NULL,
  `no_cp` text NOT NULL,
  `ket_1` text NOT NULL,
  `ket_2` text NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_note_barang`
--

CREATE TABLE `tbpo_note_barang` (
  `id_nt_barang` int(11) NOT NULL,
  `kd_po` varchar(25) NOT NULL,
  `kd_suplier` varchar(25) NOT NULL,
  `isi_note` text NOT NULL,
  `color_box` text NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_note_direktur`
--

CREATE TABLE `tbpo_note_direktur` (
  `id_note` int(11) NOT NULL,
  `kd_po` varchar(25) NOT NULL,
  `isi_note` text NOT NULL,
  `kd_user` varchar(25) NOT NULL,
  `nama_user` text NOT NULL,
  `note_for` int(11) NOT NULL,
  `update_status` int(11) NOT NULL,
  `create_at` text NOT NULL,
  `log_create` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_note_pembelian`
--

CREATE TABLE `tbpo_note_pembelian` (
  `id_nt_pembelian` int(11) NOT NULL,
  `kd_po` varchar(25) NOT NULL,
  `keterangan` text NOT NULL,
  `kd_user` varchar(25) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_nt_tmp_pembelian`
--

CREATE TABLE `tbpo_nt_tmp_pembelian` (
  `id_tmp_nt_pembelian` int(11) NOT NULL,
  `keterangan` text NOT NULL,
  `kd_user` varchar(25) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_po`
--

CREATE TABLE `tbpo_po` (
  `id_po` int(11) NOT NULL,
  `kd_po` varchar(255) NOT NULL,
  `no_po` varchar(255) NOT NULL,
  `tgl_transaksi` date NOT NULL,
  `kd_suplier` varchar(25) NOT NULL,
  `jml_item` int(11) NOT NULL,
  `total_harga` double NOT NULL,
  `total_harga_diskon` double NOT NULL DEFAULT 0,
  `keterangan_harga_ppn` varchar(20) NOT NULL DEFAULT '',
  `total_harga_include` double NOT NULL DEFAULT 0,
  `total_harga_exlude` double NOT NULL DEFAULT 0,
  `total_harga_diskon_include` double NOT NULL DEFAULT 0,
  `total_harga_diskon_exlude` double NOT NULL DEFAULT 0,
  `status` varchar(255) NOT NULL,
  `tax` int(11) NOT NULL,
  `hrg_pajak` double NOT NULL,
  `tmpo_pembayaran` int(11) NOT NULL,
  `gdg_pengiriman` varchar(255) NOT NULL,
  `acc_with` varchar(25) NOT NULL,
  `kd_printout_note` varchar(25) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `tgl_perubahan_po` date DEFAULT NULL,
  `top` int(11) DEFAULT 0 COMMENT 'Term of Payment dalam hari'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_po_nk`
--

CREATE TABLE `tbpo_po_nk` (
  `id_po_nk` int(11) NOT NULL,
  `jns_po` int(11) NOT NULL,
  `kd_po_nk` varchar(25) NOT NULL,
  `kd_po_req` varchar(25) NOT NULL,
  `nopo` text NOT NULL,
  `kd_user` varchar(25) NOT NULL,
  `nm_user` text NOT NULL,
  `tgl_transaksi` text NOT NULL,
  `jml_item` int(11) NOT NULL,
  `total_harga` int(11) NOT NULL,
  `status` varchar(25) NOT NULL,
  `departemen` text NOT NULL,
  `tj_pembelian` text NOT NULL,
  `tax` int(11) NOT NULL,
  `hrg_pajak` int(11) NOT NULL,
  `hrg_nyata` int(11) NOT NULL,
  `status_hrg_nyata` int(11) NOT NULL,
  `acc_with` varchar(25) NOT NULL,
  `acc_with_kadep` varchar(255) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_ratings`
--

CREATE TABLE `tbpo_ratings` (
  `id_rating` int(11) NOT NULL,
  `kd_user` varchar(25) NOT NULL,
  `kdq_rate` varchar(25) NOT NULL,
  `u_rate` int(11) NOT NULL,
  `inpt_by` varchar(25) NOT NULL,
  `create_at` datetime NOT NULL,
  `update_by` varchar(25) NOT NULL,
  `update_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_realisasi_detail_po_nk`
--

CREATE TABLE `tbpo_realisasi_detail_po_nk` (
  `id_realisasi_detail` int(11) NOT NULL,
  `kd_po_nk` varchar(25) NOT NULL,
  `id_det_po_nk` int(11) NOT NULL,
  `qty_pengajuan` decimal(15,2) NOT NULL DEFAULT 0.00,
  `harga_pengajuan` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_pengajuan` decimal(18,2) NOT NULL DEFAULT 0.00,
  `qty_nyata` decimal(15,2) NOT NULL DEFAULT 0.00,
  `harga_nyata` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_nyata` decimal(18,2) NOT NULL DEFAULT 0.00,
  `selisih_harga` decimal(18,2) NOT NULL DEFAULT 0.00,
  `status_approval_harga` varchar(30) NOT NULL DEFAULT 'BELUM_INPUT',
  `alasan_realisasi` text DEFAULT NULL,
  `created_by` varchar(25) NOT NULL DEFAULT '',
  `updated_by` varchar(25) NOT NULL DEFAULT '',
  `approved_by` varchar(25) NOT NULL DEFAULT '',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_realisasi_harganyata_log`
--

CREATE TABLE `tbpo_realisasi_harganyata_log` (
  `id_log` int(11) NOT NULL,
  `kd_po_nk` varchar(25) NOT NULL,
  `id_det_po_nk` int(11) NOT NULL DEFAULT 0,
  `aksi` varchar(40) NOT NULL,
  `keterangan` text DEFAULT NULL,
  `kd_user` varchar(25) NOT NULL DEFAULT '',
  `nama_user` varchar(100) NOT NULL DEFAULT '',
  `created_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_realisasi_po_nk`
--

CREATE TABLE `tbpo_realisasi_po_nk` (
  `id_realisasi_po` int(11) NOT NULL,
  `kd_po_nk` varchar(25) NOT NULL,
  `status_realisasi` varchar(30) NOT NULL DEFAULT 'DRAFT',
  `created_by` varchar(25) NOT NULL DEFAULT '',
  `updated_by` varchar(25) NOT NULL DEFAULT '',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_req_masterbarang`
--

CREATE TABLE `tbpo_req_masterbarang` (
  `id_reqmbarang` int(11) NOT NULL,
  `nama_barang` text NOT NULL,
  `deskripsi` text NOT NULL,
  `satuan` int(11) NOT NULL,
  `req_by` varchar(25) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_req_nk`
--

CREATE TABLE `tbpo_req_nk` (
  `id_po_nk` int(11) NOT NULL,
  `jns_po` int(11) NOT NULL,
  `kd_po_nk` varchar(25) NOT NULL,
  `kd_user` varchar(25) NOT NULL,
  `nm_user` text NOT NULL,
  `tgl_transaksi` text NOT NULL,
  `tgl_ambil` text NOT NULL,
  `jml_item` int(11) NOT NULL,
  `status` varchar(25) NOT NULL,
  `departemen` text NOT NULL,
  `tj_pembelian` text NOT NULL,
  `acc_with` varchar(25) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_satuan`
--

CREATE TABLE `tbpo_satuan` (
  `id_satuan` int(11) NOT NULL,
  `nm_satuan` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_set_note`
--

CREATE TABLE `tbpo_set_note` (
  `id_set_note` int(11) NOT NULL,
  `note` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_set_tax`
--

CREATE TABLE `tbpo_set_tax` (
  `id_tax` int(11) NOT NULL,
  `nm_tax` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_sosialisasi`
--

CREATE TABLE `tbpo_sosialisasi` (
  `id` int(11) NOT NULL,
  `module` int(11) NOT NULL,
  `kd_user` varchar(25) NOT NULL,
  `status_nkomersil` int(11) NOT NULL,
  `create_at` datetime NOT NULL,
  `done_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_suplier`
--

CREATE TABLE `tbpo_suplier` (
  `id` int(11) NOT NULL,
  `id_suplier` int(11) DEFAULT NULL,
  `kd_suplier` varchar(255) DEFAULT NULL,
  `nama_suplier` varchar(255) DEFAULT NULL,
  `alamat_suplier` varchar(255) DEFAULT NULL,
  `no_telpon` varchar(255) DEFAULT NULL,
  `no_fax` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `gbr_logo` varchar(255) DEFAULT NULL,
  `pengakuan_konsinyasi` enum('SAAT_LPB','SAAT_TERJUAL') NOT NULL DEFAULT 'SAAT_LPB' COMMENT 'Mode pengakuan pembelian barang konsinyasi: SAAT_LPB (jurnal di awal) atau SAAT_TERJUAL (jurnal saat settlement)'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_suplier_bck`
--

CREATE TABLE `tbpo_suplier_bck` (
  `id_suplier` int(11) NOT NULL,
  `kd_suplier` varchar(25) NOT NULL,
  `nama_suplier` text NOT NULL,
  `alamat_suplier` text NOT NULL,
  `no_telpon` text NOT NULL,
  `no_fax` text NOT NULL,
  `email` varchar(255) NOT NULL,
  `gbr_logo` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_tmp_diskon`
--

CREATE TABLE `tbpo_tmp_diskon` (
  `id_tmp_diskon` int(11) NOT NULL,
  `kd_suplier` varchar(25) NOT NULL,
  `nama_diskon` text NOT NULL,
  `nominal` double NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_tmp_item`
--

CREATE TABLE `tbpo_tmp_item` (
  `id_tmp` int(11) NOT NULL,
  `kode_barang` varchar(255) NOT NULL,
  `kd_user` varchar(25) NOT NULL,
  `nama_barang` text NOT NULL,
  `kode_suplier` varchar(255) NOT NULL,
  `satuan` varchar(255) NOT NULL,
  `qty` double NOT NULL,
  `isi` decimal(15,2) DEFAULT 0.00,
  `kemasan` decimal(15,2) DEFAULT 0.00,
  `qty_kecil` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `harga_satuan` double NOT NULL,
  `harga_satuan_exclude` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `harga_satuan_kecil` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `harga_satuan_kecil_exclude` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `total_harga` double NOT NULL,
  `is_bonus` varchar(50) NOT NULL DEFAULT '0',
  `keterangan_bonus` varchar(255) NOT NULL DEFAULT '',
  `keterangan_harga_ppn` varchar(20) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_tmp_item_nk`
--

CREATE TABLE `tbpo_tmp_item_nk` (
  `id_tmp_nk` int(11) NOT NULL,
  `jnis_po` int(11) NOT NULL,
  `nama_barang` text NOT NULL,
  `deskripsi` text NOT NULL,
  `keterangan` text NOT NULL,
  `qty` int(11) NOT NULL,
  `satuan` int(11) NOT NULL,
  `hrg_satuan` int(11) NOT NULL,
  `total_harga` int(11) NOT NULL,
  `kd_bsys` varchar(25) NOT NULL,
  `kd_barang` varchar(25) NOT NULL,
  `kat_barang` varchar(25) NOT NULL,
  `kd_user` varchar(25) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_tmp_note_barang`
--

CREATE TABLE `tbpo_tmp_note_barang` (
  `id_nt_tmp_barang` int(11) NOT NULL,
  `kd_suplier` varchar(25) NOT NULL,
  `isi_note` text NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_tmp_tax`
--

CREATE TABLE `tbpo_tmp_tax` (
  `id_tmp_tax` int(11) NOT NULL,
  `kd_suplier` varchar(25) NOT NULL,
  `tax` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_tracking_po`
--

CREATE TABLE `tbpo_tracking_po` (
  `id_po_tracking` int(11) NOT NULL,
  `kd_po` varchar(255) NOT NULL,
  `status` text NOT NULL,
  `createat` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_transaksi`
--

CREATE TABLE `tbpo_transaksi` (
  `id_transnk` int(11) NOT NULL,
  `kd_akun` varchar(25) NOT NULL,
  `kd_po_nk` varchar(25) NOT NULL,
  `kd_barang` varchar(25) NOT NULL,
  `kd_barangsys` varchar(25) NOT NULL,
  `keterangan` text NOT NULL,
  `kat_barang` varchar(25) NOT NULL,
  `tr_qty` double NOT NULL,
  `satuan` int(11) NOT NULL,
  `inputer` varchar(25) NOT NULL,
  `req_by` varchar(25) NOT NULL,
  `tgl_transaksi` text NOT NULL,
  `create_at` date NOT NULL,
  `last_updated_by` varchar(25) NOT NULL,
  `update_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_transaksi_tmp`
--

CREATE TABLE `tbpo_transaksi_tmp` (
  `id_transnk` int(11) NOT NULL,
  `kd_akun` varchar(25) NOT NULL,
  `kd_po_nk` varchar(25) NOT NULL,
  `kd_barang` varchar(25) NOT NULL,
  `kd_barangsys` varchar(25) NOT NULL,
  `kat_barang` varchar(25) NOT NULL,
  `tr_qty` double NOT NULL,
  `satuan` int(11) NOT NULL,
  `hrg_satuan` int(11) NOT NULL,
  `status` varchar(255) NOT NULL,
  `keterangan` text NOT NULL,
  `inputer` varchar(25) NOT NULL,
  `create_at` datetime NOT NULL,
  `last_updated_by` varchar(25) NOT NULL,
  `update_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_transaksi_trashbin`
--

CREATE TABLE `tbpo_transaksi_trashbin` (
  `id_trashbin` int(11) NOT NULL,
  `kd_akun` varchar(25) NOT NULL,
  `kd_po_nk` varchar(25) NOT NULL,
  `kd_barang` varchar(25) NOT NULL,
  `kd_barangsys` varchar(25) NOT NULL,
  `keterangan` text NOT NULL,
  `kat_barang` varchar(25) NOT NULL,
  `tr_qty` double NOT NULL,
  `satuan` int(11) NOT NULL,
  `inputer` varchar(25) NOT NULL,
  `req_by` varchar(25) NOT NULL,
  `tgl_transaksi` text NOT NULL,
  `create_at` date NOT NULL,
  `last_updated_by` varchar(25) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbpo_user`
--

CREATE TABLE `tbpo_user` (
  `id_user` int(11) NOT NULL,
  `kode_user` varchar(25) NOT NULL,
  `nama_user` text NOT NULL,
  `username` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `aksess_lv` int(11) NOT NULL,
  `departement` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbq_module`
--

CREATE TABLE `tbq_module` (
  `id_qmodule` int(11) NOT NULL,
  `kd_module` varchar(25) NOT NULL,
  `type_m` int(11) NOT NULL,
  `nm_module` text NOT NULL,
  `m_status` int(11) NOT NULL,
  `create_at` datetime NOT NULL,
  `update_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `lastupdated` varchar(25) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbq_nilaim`
--

CREATE TABLE `tbq_nilaim` (
  `id` int(11) NOT NULL,
  `kd_reviewq` varchar(25) NOT NULL,
  `kd_module` varchar(25) NOT NULL,
  `nilai` int(11) NOT NULL,
  `inputer` varchar(25) NOT NULL,
  `create_at` datetime NOT NULL,
  `update_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbq_review_pic`
--

CREATE TABLE `tbq_review_pic` (
  `id_review` int(11) NOT NULL,
  `kd_module` varchar(25) NOT NULL,
  `kd_reviewq` varchar(25) NOT NULL,
  `isi_review` text NOT NULL,
  `nilai` int(11) NOT NULL,
  `inputer` varchar(25) NOT NULL,
  `create_at` datetime NOT NULL,
  `update_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbq_review_q`
--

CREATE TABLE `tbq_review_q` (
  `id_reviewq` int(11) NOT NULL,
  `kd_reviewq` varchar(25) NOT NULL,
  `kd_module` varchar(25) NOT NULL,
  `question` text NOT NULL,
  `inputer` varchar(25) NOT NULL,
  `create_at` datetime NOT NULL,
  `update_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbrp_activity_log`
--

CREATE TABLE `tbrp_activity_log` (
  `id_log` int(10) UNSIGNED NOT NULL,
  `no_referensi` varchar(50) NOT NULL,
  `tipe_referensi` enum('spr','retur') NOT NULL,
  `aksi` varchar(50) NOT NULL,
  `status_awal` varchar(50) DEFAULT NULL,
  `status_akhir` varchar(50) DEFAULT NULL,
  `catatan` text DEFAULT NULL,
  `user_by` varchar(150) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbrp_retur_penjualan_detail`
--

CREATE TABLE `tbrp_retur_penjualan_detail` (
  `id_retur_detail` int(10) UNSIGNED NOT NULL,
  `id_retur` int(10) UNSIGNED NOT NULL,
  `id_spr_detail` int(10) UNSIGNED DEFAULT NULL,
  `no_urut` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `kd_barang` varchar(50) DEFAULT NULL,
  `nama_barang` varchar(250) DEFAULT NULL,
  `satuan` varchar(50) DEFAULT NULL,
  `no_faktur` varchar(80) DEFAULT NULL,
  `no_batch` varchar(80) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `qty_retur` decimal(12,3) NOT NULL DEFAULT 0.000,
  `harga_satuan` decimal(15,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbrp_retur_penjualan_header`
--

CREATE TABLE `tbrp_retur_penjualan_header` (
  `id_retur` int(10) UNSIGNED NOT NULL,
  `no_retur` varchar(40) NOT NULL,
  `tipe_retur` enum('biasa','replace','service','konsinyasi') NOT NULL DEFAULT 'biasa',
  `total_nilai_retur` decimal(15,2) NOT NULL DEFAULT 0.00,
  `sisa_saldo_retur` decimal(15,2) NOT NULL DEFAULT 0.00,
  `id_spr` int(10) UNSIGNED NOT NULL,
  `no_spr` varchar(30) NOT NULL,
  `gudang_id` int(11) DEFAULT NULL,
  `tanggal_retur` date NOT NULL,
  `kd_customer` varchar(30) DEFAULT NULL,
  `nama_customer` varchar(200) DEFAULT NULL,
  `alamat` varchar(300) DEFAULT NULL,
  `nama_sales` varchar(150) DEFAULT NULL,
  `catatan_logistik` text DEFAULT NULL,
  `status_retur` enum('draft','menunggu_verifikasi','retur_menunggu_kadepub','retur_menunggu_mngacc','retur_menunggu_mngsc','retur_menunggu_mngse','retur_menunggu_kadepsc','retur_menunggu_dirop','retur_menunggu_dirut','menunggu_collection','menunggu_kasir','selesai','ditolak') NOT NULL DEFAULT 'menunggu_verifikasi',
  `is_revisi` tinyint(1) NOT NULL DEFAULT 0,
  `admretur_by_retur` varchar(150) DEFAULT NULL,
  `admretur_at_retur` datetime DEFAULT NULL,
  `catatan_admretur` text DEFAULT NULL,
  `collection_by` varchar(150) DEFAULT NULL,
  `collection_at` datetime DEFAULT NULL,
  `catatan_collection` text DEFAULT NULL,
  `no_faktur_potong` varchar(500) DEFAULT NULL,
  `create_by_retur` varchar(150) DEFAULT NULL,
  `create_at_retur` datetime DEFAULT current_timestamp(),
  `update_by_retur` varchar(150) DEFAULT NULL,
  `update_at_retur` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `kasir_by` varchar(150) DEFAULT NULL,
  `kasir_at` datetime DEFAULT NULL,
  `catatan_kasir` text DEFAULT NULL,
  `kadepub_by_retur` varchar(150) DEFAULT NULL,
  `kadepub_at_retur` datetime DEFAULT NULL,
  `catatan_kadepub_retur` text DEFAULT NULL,
  `mngacc_by_retur` varchar(150) DEFAULT NULL,
  `mngacc_at_retur` datetime DEFAULT NULL,
  `catatan_mngacc_retur` text DEFAULT NULL,
  `koorsc_by_retur` varchar(150) DEFAULT NULL,
  `koorsc_at_retur` datetime DEFAULT NULL,
  `catatan_koorsc_retur` text DEFAULT NULL,
  `mngse_by_retur` varchar(150) DEFAULT NULL,
  `mngse_at_retur` datetime DEFAULT NULL,
  `catatan_mngse_retur` text DEFAULT NULL,
  `kadepsc_by_retur` varchar(150) DEFAULT NULL,
  `kadepsc_at_retur` datetime DEFAULT NULL,
  `catatan_kadepsc_retur` text DEFAULT NULL,
  `dirop_by_retur` varchar(150) DEFAULT NULL,
  `dirop_at_retur` datetime DEFAULT NULL,
  `catatan_dirop_retur` text DEFAULT NULL,
  `dirut_by_retur` varchar(150) DEFAULT NULL,
  `dirut_at_retur` datetime DEFAULT NULL,
  `catatan_dirut_retur` text DEFAULT NULL,
  `mngsc_by_retur` varchar(150) DEFAULT NULL,
  `mngsc_at_retur` datetime DEFAULT NULL,
  `catatan_mngsc_retur` text DEFAULT NULL,
  `admin_stock_at_retur` datetime DEFAULT NULL,
  `admin_stock_by_retur` varchar(150) DEFAULT NULL,
  `catatan_admin_stock` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbrp_spr_detail`
--

CREATE TABLE `tbrp_spr_detail` (
  `id_spr_detail` int(10) UNSIGNED NOT NULL,
  `id_spr` int(10) UNSIGNED NOT NULL,
  `no_urut` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `kd_barang` varchar(50) DEFAULT NULL,
  `nama_barang` varchar(250) DEFAULT NULL,
  `no_faktur` varchar(80) DEFAULT NULL,
  `no_batch` varchar(80) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `harga` decimal(15,2) NOT NULL DEFAULT 0.00,
  `qty` decimal(12,3) DEFAULT 0.000,
  `alasan_brg_bermasalah` tinyint(1) NOT NULL DEFAULT 0,
  `alasan_brg_bermasalah_opt` enum('','replace','not_replace') NOT NULL DEFAULT '',
  `alasan_expired` tinyint(1) NOT NULL DEFAULT 0,
  `alasan_expired_opt` enum('','replace','not_replace') NOT NULL DEFAULT '',
  `alasan_tidak_laku` tinyint(1) NOT NULL DEFAULT 0,
  `alasan_tes_market` tinyint(1) NOT NULL DEFAULT 0,
  `alasan_bad_debt` tinyint(1) NOT NULL DEFAULT 0,
  `alasan_harga_tidak_sesuai` tinyint(1) NOT NULL DEFAULT 0,
  `alasan_spr_intern` tinyint(1) NOT NULL DEFAULT 0,
  `alasan_lainlain` varchar(300) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbrp_spr_header`
--

CREATE TABLE `tbrp_spr_header` (
  `id_spr` int(10) UNSIGNED NOT NULL,
  `no_spr` varchar(30) NOT NULL,
  `tipe_retur` enum('biasa','replace','service','konsinyasi') NOT NULL DEFAULT 'biasa',
  `is_jagung` tinyint(1) NOT NULL DEFAULT 0,
  `tanggal` date NOT NULL,
  `kd_customer` varchar(30) DEFAULT NULL,
  `nama_customer` varchar(200) DEFAULT NULL,
  `alamat` varchar(300) DEFAULT NULL,
  `nama_sales` varchar(150) DEFAULT NULL,
  `catatan` text DEFAULT NULL,
  `status` enum('draft','diajukan','menunggu_kadepub','diverifikasi_koor','dicek_admretur','disetujui_kadep','selesai','ditolak') NOT NULL DEFAULT 'draft',
  `mngsc_by` varchar(150) DEFAULT NULL,
  `mngsc_at` datetime DEFAULT NULL,
  `mngsc_catatan` text DEFAULT NULL,
  `kadepub_by` varchar(150) DEFAULT NULL,
  `kadepub_at` datetime DEFAULT NULL,
  `kadepub_catatan` text DEFAULT NULL,
  `admretur_by` varchar(150) DEFAULT NULL,
  `admretur_at` datetime DEFAULT NULL,
  `admretur_catatan` text DEFAULT NULL,
  `kadep_sc_by` varchar(150) DEFAULT NULL,
  `kadep_sc_at` datetime DEFAULT NULL,
  `kadep_sc_catatan` text DEFAULT NULL,
  `logistik_by` varchar(150) DEFAULT NULL,
  `logistik_at` datetime DEFAULT NULL,
  `logistik_catatan` text DEFAULT NULL,
  `create_by` varchar(150) DEFAULT NULL,
  `create_at` datetime DEFAULT current_timestamp(),
  `update_by` varchar(150) DEFAULT NULL,
  `update_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `admin_stock_at` datetime DEFAULT NULL,
  `admin_stock_by` varchar(150) DEFAULT NULL,
  `admin_stock_catatan` text DEFAULT NULL,
  `koor_sc_at` datetime DEFAULT NULL,
  `koor_sc_by` varchar(150) DEFAULT NULL,
  `koor_sc_catatan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbsim_bobotkpi`
--

CREATE TABLE `tbsim_bobotkpi` (
  `idbobotkpi` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `bobotwhat` int(11) NOT NULL,
  `bobothow` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbsim_hows`
--

CREATE TABLE `tbsim_hows` (
  `id_how` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_kpi` int(11) NOT NULL,
  `tipe_how` enum('A','B') DEFAULT 'A',
  `p_how` text NOT NULL,
  `bobot` double NOT NULL,
  `target_omset` decimal(15,2) DEFAULT 0.00,
  `hasil` text NOT NULL,
  `nilai` double NOT NULL,
  `total` double NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbsim_indikator_hows`
--

CREATE TABLE `tbsim_indikator_hows` (
  `id_indikator` int(11) NOT NULL,
  `id_how` int(11) NOT NULL,
  `keterangan` text NOT NULL,
  `nilai` decimal(5,2) NOT NULL,
  `urutan` int(11) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbsim_indikator_whats`
--

CREATE TABLE `tbsim_indikator_whats` (
  `id_indikator` int(11) NOT NULL,
  `id_what` int(11) NOT NULL,
  `keterangan` text NOT NULL,
  `nilai` decimal(5,2) NOT NULL,
  `urutan` int(11) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbsim_kpi`
--

CREATE TABLE `tbsim_kpi` (
  `id` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `poin` text NOT NULL,
  `bobot` double NOT NULL,
  `poin2` text NOT NULL,
  `bobot2` double NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbsim_whats`
--

CREATE TABLE `tbsim_whats` (
  `id_what` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_kpi` int(11) NOT NULL,
  `tipe_what` enum('A','B') DEFAULT 'A',
  `p_what` text NOT NULL,
  `bobot` double NOT NULL,
  `target_omset` decimal(15,2) DEFAULT 0.00,
  `hasil` text NOT NULL,
  `nilai` double NOT NULL,
  `total` double NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbso_activity_log`
--

CREATE TABLE `tbso_activity_log` (
  `id` int(11) NOT NULL,
  `no_so` varchar(50) DEFAULT NULL,
  `no_faktur` varchar(30) DEFAULT NULL,
  `aksi` varchar(50) NOT NULL,
  `keterangan` text DEFAULT NULL,
  `detail_produk` text DEFAULT NULL,
  `dilakukan_oleh` varchar(100) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbso_approval_harga`
--

CREATE TABLE `tbso_approval_harga` (
  `id` int(11) NOT NULL,
  `id_so` int(11) NOT NULL,
  `id_so_detail` int(11) NOT NULL,
  `harga_lama` decimal(15,2) NOT NULL,
  `harga_baru` decimal(15,2) NOT NULL,
  `requested_by` varchar(100) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `approved_by` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbso_cancel_partial_request`
--

CREATE TABLE `tbso_cancel_partial_request` (
  `id` int(11) NOT NULL,
  `id_so` int(11) NOT NULL,
  `id_so_detail` int(11) NOT NULL,
  `qty_cancel` decimal(15,3) NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `request_by` varchar(50) NOT NULL,
  `request_at` datetime NOT NULL DEFAULT current_timestamp(),
  `approve_by` varchar(50) DEFAULT NULL,
  `approve_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbso_cancel_so_request`
--

CREATE TABLE `tbso_cancel_so_request` (
  `id` int(11) NOT NULL,
  `id_so` int(11) NOT NULL,
  `no_so` varchar(30) NOT NULL,
  `alasan` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `request_by` varchar(50) NOT NULL,
  `request_at` datetime NOT NULL DEFAULT current_timestamp(),
  `approve_by` varchar(50) DEFAULT NULL,
  `approve_at` datetime DEFAULT NULL,
  `catatan_approval` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbso_faktur_detail`
--

CREATE TABLE `tbso_faktur_detail` (
  `id` int(11) NOT NULL,
  `id_faktur` int(11) NOT NULL COMMENT 'FK ke tbso_faktur_penjualan',
  `no_faktur` varchar(30) NOT NULL,
  `id_so` int(11) NOT NULL COMMENT 'FK ke tbso_sales_order',
  `id_so_detail` int(11) NOT NULL COMMENT 'FK ke tbso_sales_order_detail.id',
  `kd_barang` varchar(50) NOT NULL,
  `nama_barang` varchar(200) DEFAULT NULL,
  `no_lot` varchar(50) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `qty` decimal(15,3) NOT NULL COMMENT 'Qty yg difakturkan (pcs)',
  `qty_box` decimal(15,3) NOT NULL DEFAULT 0.000,
  `qty_satuan` decimal(15,3) NOT NULL DEFAULT 0.000,
  `isi_per_box` int(11) NOT NULL DEFAULT 1,
  `satuan` varchar(20) DEFAULT NULL,
  `hrg_satuan` decimal(18,2) NOT NULL DEFAULT 0.00,
  `hrg_pokok` decimal(18,2) NOT NULL DEFAULT 0.00,
  `harga_pricelist` decimal(18,2) DEFAULT NULL,
  `is_below_pricelist` tinyint(1) NOT NULL DEFAULT 0,
  `disc` decimal(5,2) NOT NULL DEFAULT 0.00,
  `pajak` decimal(5,2) NOT NULL DEFAULT 0.00,
  `subtotal_before_disc` decimal(15,2) NOT NULL DEFAULT 0.00,
  `subtotal_after_disc` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_harga` decimal(18,2) NOT NULL DEFAULT 0.00,
  `berat_gram` decimal(12,4) NOT NULL DEFAULT 0.0000,
  `kubikasi_m3` decimal(12,6) NOT NULL DEFAULT 0.000000,
  `gudang_id` varchar(30) DEFAULT NULL,
  `create_by` varchar(50) DEFAULT NULL,
  `create_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Detail Baris Faktur Penjualan';

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbso_faktur_h_import`
--

CREATE TABLE `tbso_faktur_h_import` (
  `id_import_h` int(11) NOT NULL,
  `no_faktur` varchar(50) NOT NULL COMMENT 'Nomor Faktur H',
  `parent_no_faktur` varchar(50) DEFAULT NULL COMMENT 'No Faktur Z Induk jika ada',
  `no_so` varchar(50) DEFAULT NULL COMMENT 'Nomor SO jika ada',
  `kd_customer` varchar(50) DEFAULT NULL COMMENT 'Kode Customer',
  `customer_name` varchar(255) NOT NULL COMMENT 'Nama Customer / Toko',
  `kontak_person` varchar(255) DEFAULT NULL COMMENT 'Kontak Person',
  `nama_toko` varchar(255) DEFAULT NULL COMMENT 'Nama Toko',
  `alamat` text DEFAULT NULL COMMENT 'Alamat Pengantaran',
  `kota` varchar(100) DEFAULT NULL COMMENT 'Kota / Regional',
  `kd_rute` varchar(50) DEFAULT 'SBY' COMMENT 'Kode Rute / Jabatan',
  `tanggal_faktur` date NOT NULL COMMENT 'Tanggal Faktur',
  `tanggal_jatuh_tempo` date DEFAULT NULL COMMENT 'Tanggal Jatuh Tempo',
  `tempo` int(11) DEFAULT 30 COMMENT 'Tempo Pembayaran (Hari)',
  `salesman` varchar(100) DEFAULT NULL COMMENT 'Nama Salesman',
  `catatan` text DEFAULT NULL COMMENT 'Catatan / Keterangan Faktur',
  `total_item` int(11) DEFAULT 0,
  `total_qty` decimal(15,3) DEFAULT 0.000,
  `total_tonase` decimal(12,4) DEFAULT 0.0000,
  `total_kubikasi` decimal(12,6) DEFAULT 0.000000,
  `grand_total` decimal(18,2) DEFAULT 0.00,
  `total_bayar` decimal(18,2) NOT NULL DEFAULT 0.00,
  `sisa_tagihan` decimal(18,2) NOT NULL DEFAULT 0.00,
  `status_bayar` varchar(20) NOT NULL DEFAULT 'belum_lunas' COMMENT 'belum_lunas, sebagian, lunas',
  `tanggal_bayar` date DEFAULT NULL,
  `metode_pembayaran` varchar(100) DEFAULT NULL,
  `skema_potongan` int(11) NOT NULL DEFAULT 20 COMMENT '0, 20, 40',
  `nominal_bruto` decimal(18,2) NOT NULL DEFAULT 0.00,
  `nominal_potongan` decimal(18,2) NOT NULL DEFAULT 0.00,
  `id_jurnal_q` int(11) DEFAULT NULL,
  `nomor_jurnal_q` varchar(50) DEFAULT NULL,
  `id_jurnal_a` int(11) DEFAULT NULL,
  `nomor_jurnal_a` varchar(50) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'imported',
  `import_batch` varchar(50) DEFAULT NULL,
  `create_by` varchar(100) NOT NULL,
  `create_at` datetime NOT NULL,
  `update_by` varchar(100) DEFAULT NULL,
  `update_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbso_faktur_h_import_detail`
--

CREATE TABLE `tbso_faktur_h_import_detail` (
  `id` int(11) NOT NULL,
  `id_import_h` int(11) NOT NULL COMMENT 'Relasi ke tbso_faktur_h_import.id_import_h',
  `no_faktur` varchar(50) NOT NULL COMMENT 'Nomor Faktur H',
  `kd_barang` varchar(50) DEFAULT NULL COMMENT 'Kode Barang',
  `nama_barang` varchar(255) NOT NULL COMMENT 'Nama Barang',
  `no_lot` varchar(50) DEFAULT NULL COMMENT 'Nomor Lot / Batch',
  `expired_date` date DEFAULT NULL COMMENT 'Tanggal Expired',
  `qty` decimal(15,3) NOT NULL DEFAULT 0.000,
  `qty_box` decimal(15,3) DEFAULT 0.000,
  `qty_pcs` decimal(15,3) DEFAULT 0.000,
  `isi_per_box` int(11) DEFAULT 1,
  `satuan` varchar(20) DEFAULT 'PCS',
  `hrg_satuan` decimal(18,2) DEFAULT 0.00,
  `disc` decimal(5,2) DEFAULT 0.00,
  `pajak` decimal(5,2) DEFAULT 0.00,
  `subtotal_before_disc` decimal(15,2) DEFAULT 0.00,
  `subtotal_after_disc` decimal(15,2) DEFAULT 0.00,
  `total_harga` decimal(18,2) DEFAULT 0.00,
  `berat_gram` decimal(12,4) DEFAULT 0.0000,
  `create_by` varchar(100) NOT NULL,
  `create_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbso_faktur_h_import_pembayaran`
--

CREATE TABLE `tbso_faktur_h_import_pembayaran` (
  `id_pembayaran_h` int(11) NOT NULL,
  `id_import_h` int(11) NOT NULL COMMENT 'Relasi ke tbso_faktur_h_import.id_import_h',
  `no_faktur` varchar(50) NOT NULL COMMENT 'Nomor Faktur H',
  `parent_no_faktur` varchar(50) DEFAULT NULL COMMENT 'No Faktur Z Induk jika ada',
  `tanggal_pembayaran` date NOT NULL COMMENT 'Tanggal Pelunasan',
  `jumlah_bayar` decimal(18,2) NOT NULL DEFAULT 0.00 COMMENT 'Nominal Netto Faktur H yang dilunasi',
  `nominal_bruto` decimal(18,2) NOT NULL DEFAULT 0.00 COMMENT 'Nominal Bruto sebelum potongan',
  `nominal_potongan` decimal(18,2) NOT NULL DEFAULT 0.00 COMMENT 'Nominal Potongan (Tax / Fee)',
  `skema_potongan` int(11) NOT NULL DEFAULT 20 COMMENT '0, 20, atau 40',
  `metode_pembayaran` varchar(100) NOT NULL DEFAULT 'Q Mandiri' COMMENT 'Nama akun Kas/Bank (Q Mandiri, Q Kas Ayat Silang, Q Kas, dll)',
  `keterangan` text DEFAULT NULL,
  `id_jurnal_q` int(11) DEFAULT NULL COMMENT 'ID Jurnal Pembayaran Acak (Q)',
  `nomor_jurnal_q` varchar(50) DEFAULT NULL COMMENT 'Nomor Jurnal Pembayaran Acak (Q)',
  `id_jurnal_a` int(11) DEFAULT NULL COMMENT 'ID Jurnal Kas Masuk (A)',
  `nomor_jurnal_a` varchar(50) DEFAULT NULL COMMENT 'Nomor Jurnal Kas Masuk (A)',
  `import_batch` varchar(50) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'POSTED',
  `create_by` varchar(100) NOT NULL,
  `create_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbso_faktur_jurnal`
--

CREATE TABLE `tbso_faktur_jurnal` (
  `id` int(11) NOT NULL,
  `id_faktur` int(11) NOT NULL,
  `no_faktur` varchar(30) NOT NULL,
  `piutang_dagang` decimal(15,2) NOT NULL DEFAULT 0.00,
  `penjualan` decimal(15,2) NOT NULL DEFAULT 0.00,
  `ppn_keluar` decimal(15,2) NOT NULL DEFAULT 0.00,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbso_faktur_log`
--

CREATE TABLE `tbso_faktur_log` (
  `id` int(11) NOT NULL,
  `no_so` varchar(50) DEFAULT NULL,
  `no_faktur` varchar(50) DEFAULT NULL,
  `id_faktur` int(11) DEFAULT NULL,
  `aksi` varchar(50) NOT NULL,
  `keterangan` text DEFAULT NULL,
  `detail_produk` text DEFAULT NULL,
  `dilakukan_oleh` varchar(100) NOT NULL DEFAULT 'system',
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbso_faktur_penjualan`
--

CREATE TABLE `tbso_faktur_penjualan` (
  `id_faktur` int(11) NOT NULL,
  `no_faktur` varchar(30) NOT NULL COMMENT 'e.g. INV/202506/0001',
  `id_so` int(11) NOT NULL COMMENT 'FK ke tbso_sales_order.id_so',
  `id_trip` int(11) DEFAULT NULL,
  `is_additional_load` tinyint(1) NOT NULL DEFAULT 0,
  `no_so` varchar(30) NOT NULL,
  `kd_customer` varchar(50) NOT NULL,
  `customer_name` varchar(150) DEFAULT NULL,
  `gudang_id` varchar(30) DEFAULT NULL,
  `tanggal_faktur` date NOT NULL,
  `tanggal_selesai_do` date DEFAULT NULL,
  `total_tonase` decimal(15,3) NOT NULL DEFAULT 0.000,
  `total_kubikasi` decimal(15,5) NOT NULL DEFAULT 0.00000,
  `catatan` text DEFAULT NULL,
  `status` enum('draft','confirmed','proses_do','selesai','selesai_do','cancelled') NOT NULL DEFAULT 'confirmed' COMMENT 'draft | confirmed | proses_do | selesai | cancelled',
  `so_source` varchar(20) NOT NULL DEFAULT 'SALES',
  `create_by` varchar(50) DEFAULT NULL,
  `create_at` datetime NOT NULL DEFAULT current_timestamp(),
  `update_by` varchar(50) DEFAULT NULL,
  `update_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `tanggal_jatuh_tempo` date DEFAULT NULL,
  `salesman` varchar(100) DEFAULT NULL,
  `cara_pembayaran` varchar(20) DEFAULT 'cash',
  `is_test_market` tinyint(1) NOT NULL DEFAULT 0,
  `jtempo` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `tempo` int(11) NOT NULL DEFAULT 0,
  `parent_id_faktur` int(11) DEFAULT NULL,
  `is_split_parent` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Header Faktur Penjualan dari Sales Order';

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbso_faktur_z_pecah`
--

CREATE TABLE `tbso_faktur_z_pecah` (
  `id_pecah` int(11) NOT NULL,
  `no_faktur` varchar(50) NOT NULL COMMENT 'Kode Faktur pecahan diawali H',
  `parent_id_faktur` int(11) NOT NULL COMMENT 'ID Faktur Z Induk',
  `parent_no_faktur` varchar(50) NOT NULL COMMENT 'No Faktur Z Induk',
  `skema_potongan` int(11) NOT NULL DEFAULT 20,
  `id_so` int(11) NOT NULL,
  `no_so` varchar(50) NOT NULL,
  `kd_customer` varchar(50) NOT NULL COMMENT 'Customer Penerima Pecahan',
  `customer_name` varchar(255) NOT NULL,
  `gudang_id` varchar(50) DEFAULT NULL,
  `tanggal_faktur` date NOT NULL,
  `tanggal_jatuh_tempo` date DEFAULT NULL,
  `salesman` varchar(100) DEFAULT NULL,
  `cara_pembayaran` varchar(20) DEFAULT NULL,
  `jtempo` int(11) DEFAULT 0,
  `tempo` int(11) DEFAULT 0,
  `catatan` text DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'confirmed',
  `total_bayar` decimal(18,2) DEFAULT 0.00,
  `sisa_tagihan` decimal(18,2) DEFAULT 0.00,
  `status_bayar` varchar(20) DEFAULT 'belum_lunas',
  `tanggal_bayar` date DEFAULT NULL,
  `metode_pembayaran` varchar(100) DEFAULT NULL,
  `nominal_bruto` decimal(18,2) DEFAULT 0.00,
  `nominal_potongan` decimal(18,2) DEFAULT 0.00,
  `id_jurnal_q` int(11) DEFAULT NULL,
  `nomor_jurnal_q` varchar(50) DEFAULT NULL,
  `id_jurnal_a` int(11) DEFAULT NULL,
  `nomor_jurnal_a` varchar(50) DEFAULT NULL,
  `id_jurnal_penjualan` bigint(20) UNSIGNED DEFAULT NULL,
  `nomor_jurnal_penjualan` varchar(50) DEFAULT NULL,
  `id_jurnal_hpp` bigint(20) UNSIGNED DEFAULT NULL,
  `nomor_jurnal_hpp` varchar(50) DEFAULT NULL,
  `total_tonase` decimal(12,4) DEFAULT 0.0000,
  `total_kubikasi` decimal(12,6) DEFAULT 0.000000,
  `create_by` varchar(100) NOT NULL,
  `create_at` datetime NOT NULL,
  `update_by` varchar(100) DEFAULT NULL,
  `update_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbso_faktur_z_pecah_detail`
--

CREATE TABLE `tbso_faktur_z_pecah_detail` (
  `id` int(11) NOT NULL,
  `id_pecah` int(11) NOT NULL COMMENT 'Relasi ke tbso_faktur_z_pecah.id_pecah',
  `no_faktur` varchar(50) NOT NULL COMMENT 'Kode Faktur pecahan H',
  `parent_id_faktur` int(11) NOT NULL,
  `parent_no_faktur` varchar(50) NOT NULL,
  `id_faktur_detail_parent` int(11) DEFAULT NULL COMMENT 'ID baris tbso_faktur_detail induk',
  `id_so` int(11) NOT NULL,
  `id_so_detail` int(11) NOT NULL,
  `kd_barang` varchar(50) NOT NULL,
  `nama_barang` varchar(255) NOT NULL,
  `no_lot` varchar(50) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `qty` decimal(15,3) NOT NULL DEFAULT 0.000,
  `qty_box` decimal(15,3) DEFAULT 0.000,
  `qty_satuan` decimal(15,3) DEFAULT 0.000,
  `isi_per_box` int(11) DEFAULT 1,
  `satuan` varchar(20) DEFAULT NULL,
  `hrg_satuan` decimal(18,2) DEFAULT 0.00,
  `hrg_pokok` decimal(18,2) DEFAULT 0.00,
  `disc` decimal(5,2) DEFAULT 0.00,
  `pajak` decimal(5,2) DEFAULT 0.00,
  `subtotal_before_disc` decimal(15,2) DEFAULT 0.00,
  `subtotal_after_disc` decimal(15,2) DEFAULT 0.00,
  `total_harga` decimal(18,2) DEFAULT 0.00,
  `berat_gram` decimal(12,4) DEFAULT 0.0000,
  `kubikasi_m3` decimal(12,6) DEFAULT 0.000000,
  `gudang_id` varchar(50) DEFAULT NULL,
  `create_by` varchar(100) NOT NULL,
  `create_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbso_return_to_sales_request`
--

CREATE TABLE `tbso_return_to_sales_request` (
  `id` int(11) NOT NULL,
  `id_so` int(11) NOT NULL,
  `no_so` varchar(30) NOT NULL,
  `sales_username` varchar(100) NOT NULL,
  `alasan` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `request_by` varchar(100) NOT NULL,
  `request_at` datetime NOT NULL DEFAULT current_timestamp(),
  `approve_by` varchar(100) DEFAULT NULL,
  `approve_at` datetime DEFAULT NULL,
  `catatan_approval` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbso_sales_order`
--

CREATE TABLE `tbso_sales_order` (
  `id_so` int(11) NOT NULL,
  `no_so` varchar(30) DEFAULT NULL,
  `tanggal_transaksi` date NOT NULL,
  `kd_customer` varchar(50) DEFAULT NULL,
  `kd_rute` varchar(50) DEFAULT NULL,
  `id_trip` int(11) DEFAULT NULL,
  `is_additional_load` tinyint(1) NOT NULL DEFAULT 0,
  `loading_tgl_pengiriman` date DEFAULT NULL,
  `loading_jenis_pengiriman` varchar(30) NOT NULL DEFAULT 'expedisi_kantor',
  `loading_driver` varchar(100) DEFAULT NULL,
  `loading_nolambung` varchar(100) DEFAULT NULL,
  `loading_urutan` int(11) NOT NULL DEFAULT 0,
  `customer_name` varchar(150) NOT NULL,
  `gudang_id` varchar(30) NOT NULL,
  `jumlah_item` int(11) NOT NULL DEFAULT 0,
  `total_tonase` decimal(15,3) NOT NULL DEFAULT 0.000,
  `total_kubikasi` decimal(15,5) NOT NULL DEFAULT 0.00000,
  `batas_tonase` decimal(15,3) DEFAULT NULL,
  `batas_kubikasi` decimal(15,5) DEFAULT NULL,
  `status` enum('draft','waiting_approval','approved','open','sedang_verifikasi','siap_faktur','partial','partial_delivered','in_delivery','completed','cancelled') NOT NULL DEFAULT 'draft',
  `so_source` varchar(20) NOT NULL DEFAULT 'SALES',
  `catatan` text DEFAULT NULL,
  `cara_pembayaran` varchar(20) DEFAULT 'cash',
  `is_faktur_z` tinyint(1) NOT NULL DEFAULT 0,
  `is_test_market` tinyint(1) NOT NULL DEFAULT 0,
  `create_by` varchar(50) NOT NULL,
  `create_at` datetime NOT NULL DEFAULT current_timestamp(),
  `update_by` varchar(50) DEFAULT NULL,
  `update_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `approve_by` varchar(100) DEFAULT NULL,
  `no_faktur` varchar(30) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbso_sales_order_detail`
--

CREATE TABLE `tbso_sales_order_detail` (
  `id` int(11) NOT NULL,
  `id_so` int(11) DEFAULT NULL COMMENT 'FK ke tbso_sales_order.id_so',
  `no_so` varchar(30) NOT NULL,
  `kd_barang` varchar(50) NOT NULL,
  `nama_barang` varchar(200) NOT NULL,
  `qty` decimal(15,3) NOT NULL,
  `qty_box` decimal(15,3) NOT NULL DEFAULT 0.000,
  `qty_satuan` decimal(15,3) NOT NULL DEFAULT 0.000,
  `isi_per_box` int(11) NOT NULL DEFAULT 1,
  `satuan` varchar(20) NOT NULL,
  `expired_date` date NOT NULL,
  `no_lot` varchar(50) DEFAULT NULL,
  `pajak` decimal(5,2) NOT NULL DEFAULT 0.00,
  `disc` decimal(5,2) NOT NULL DEFAULT 0.00,
  `subtotal_before_disc` decimal(15,2) NOT NULL DEFAULT 0.00,
  `subtotal_after_disc` decimal(15,2) NOT NULL DEFAULT 0.00,
  `hrg_satuan` decimal(18,2) NOT NULL,
  `hrg_pokok` decimal(18,2) NOT NULL DEFAULT 0.00,
  `harga_pricelist` decimal(18,2) DEFAULT NULL,
  `is_below_pricelist` tinyint(1) NOT NULL DEFAULT 0,
  `total_harga` decimal(18,2) NOT NULL,
  `berat_gram` decimal(12,4) NOT NULL DEFAULT 0.0000,
  `kubikasi_m3` decimal(12,6) NOT NULL DEFAULT 0.000000,
  `create_at` datetime NOT NULL DEFAULT current_timestamp(),
  `create_by` varchar(50) NOT NULL,
  `qty_faktur` int(11) DEFAULT 0,
  `qty_siap_faktur` decimal(12,3) DEFAULT NULL,
  `qty_tidak_terkirim` decimal(12,3) NOT NULL DEFAULT 0.000,
  `verifikasi_loading_status` varchar(20) NOT NULL DEFAULT 'pending',
  `verifikasi_loading_note` text DEFAULT NULL,
  `verifikasi_loading_by` varchar(50) DEFAULT NULL,
  `verifikasi_loading_at` datetime DEFAULT NULL,
  `checker_loaded` tinyint(1) NOT NULL DEFAULT 0,
  `qty_checker_loaded` decimal(15,3) DEFAULT NULL,
  `tempo_hari` int(11) DEFAULT NULL,
  `approve_by` varchar(100) DEFAULT NULL,
  `is_nego` tinyint(1) NOT NULL DEFAULT 0,
  `kode_akun` varchar(20) DEFAULT NULL,
  `no_faktur` varchar(30) DEFAULT NULL,
  `produk_id` varchar(50) NOT NULL,
  `qty_delivered` decimal(15,3) NOT NULL DEFAULT 0.000,
  `qty_outstanding` int(11) DEFAULT 0,
  `ref_no` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbso_so_approval`
--

CREATE TABLE `tbso_so_approval` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `no_faktur` varchar(30) NOT NULL,
  `no_so` varchar(30) DEFAULT NULL,
  `tipe` varchar(30) NOT NULL DEFAULT 'harga',
  `keterangan` varchar(500) DEFAULT NULL,
  `req_by` varchar(100) DEFAULT NULL,
  `approve_by` varchar(100) DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `req_at` datetime NOT NULL DEFAULT current_timestamp(),
  `note` varchar(500) DEFAULT NULL,
  `act_by` varchar(100) DEFAULT NULL,
  `act_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbso_stock_reservation`
--

CREATE TABLE `tbso_stock_reservation` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `no_faktur` varchar(30) NOT NULL,
  `no_so` varchar(30) DEFAULT NULL,
  `id_so_detail` int(11) DEFAULT NULL,
  `kd_barang` varchar(50) NOT NULL,
  `exp_date` varchar(10) DEFAULT NULL,
  `no_lot` varchar(50) DEFAULT NULL,
  `gudang_id` varchar(30) NOT NULL,
  `qty_reserved` decimal(15,3) NOT NULL DEFAULT 0.000,
  `status` enum('active','released') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_access_log`
--

CREATE TABLE `tb_access_log` (
  `id` bigint(20) UNSIGNED NOT NULL,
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
  `accuracy` int(11) DEFAULT NULL,
  `location_source` varchar(20) NOT NULL DEFAULT 'IP',
  `user_agent` text DEFAULT NULL,
  `url_accessed` text NOT NULL,
  `http_method` varchar(10) NOT NULL DEFAULT 'GET',
  `is_ajax` tinyint(1) NOT NULL DEFAULT 0,
  `username` varchar(100) DEFAULT 'Guest',
  `nama_user` varchar(150) DEFAULT NULL,
  `id_karyawan` int(11) DEFAULT NULL,
  `referrer` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_akses_level`
--

CREATE TABLE `tb_akses_level` (
  `id` int(11) NOT NULL,
  `nama_level` varchar(100) NOT NULL,
  `kode_level` varchar(50) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_akses_menu`
--

CREATE TABLE `tb_akses_menu` (
  `id` bigint(20) NOT NULL,
  `akses_lv_id` int(11) DEFAULT NULL,
  `id_menu` int(11) NOT NULL DEFAULT 0,
  `menu_id` int(11) DEFAULT NULL,
  `can_view` tinyint(1) DEFAULT 0,
  `can_add` tinyint(1) DEFAULT 0,
  `can_edit` tinyint(1) DEFAULT 0,
  `can_delete` tinyint(1) DEFAULT 0,
  `can_approve` tinyint(1) DEFAULT 0,
  `can_print` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_api_clients`
--

CREATE TABLE `tb_api_clients` (
  `id` int(10) UNSIGNED NOT NULL,
  `client_name` varchar(120) NOT NULL,
  `client_code` varchar(60) NOT NULL,
  `api_key` varchar(128) NOT NULL,
  `scopes` varchar(255) NOT NULL DEFAULT 'master_barang:read,master_barang:write,master_supplier:read,master_supplier:write',
  `allowed_ips` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_used_at` datetime DEFAULT NULL,
  `last_used_ip` varchar(45) DEFAULT NULL,
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_auth`
--

CREATE TABLE `tb_auth` (
  `id_auth` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `password` varchar(255) NOT NULL,
  `level` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_auth_backup_20260610_072706`
--

CREATE TABLE `tb_auth_backup_20260610_072706` (
  `id_auth` int(11) NOT NULL DEFAULT 0,
  `id_user` int(11) NOT NULL,
  `password` varchar(255) NOT NULL,
  `level` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_auth_backup_20260611_054049`
--

CREATE TABLE `tb_auth_backup_20260611_054049` (
  `id_auth` int(11) NOT NULL DEFAULT 0,
  `id_user` int(11) NOT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `level` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_barangv2`
--

CREATE TABLE `tb_barangv2` (
  `id_barang` int(11) NOT NULL,
  `kode_barang` varchar(30) NOT NULL,
  `nama_barang` text NOT NULL,
  `nama_suplier` text NOT NULL,
  `produk_fokus` varchar(5) NOT NULL,
  `kelompok` text NOT NULL,
  `bahan_aktif` text NOT NULL,
  `gbr_produk` varchar(255) NOT NULL,
  `gbr_promo1` varchar(255) NOT NULL,
  `gbr_promo2` varchar(255) NOT NULL,
  `gbr_promo3` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_barang_hpp_average`
--

CREATE TABLE `tb_barang_hpp_average` (
  `id_hpp` int(11) NOT NULL,
  `kd_barang` varchar(100) NOT NULL,
  `total_qty_lpb` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_nilai_lpb` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `hpp_avg_dpp` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `hpp_avg_inc_ppn` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `last_lpb_id` int(11) DEFAULT NULL,
  `last_lpb_date` date DEFAULT NULL,
  `last_updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_bobotkpi`
--

CREATE TABLE `tb_bobotkpi` (
  `idbobotkpi` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `bobotwhat` int(11) NOT NULL,
  `bobothow` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_bongkaran`
--

CREATE TABLE `tb_bongkaran` (
  `id` int(11) NOT NULL,
  `kode_bongkar` varchar(50) NOT NULL COMMENT 'Kode unik bongkaran',
  `keterangan` text DEFAULT NULL COMMENT 'Deskripsi / info bongkaran',
  `pintu` tinyint(1) DEFAULT NULL,
  `status` enum('MENUNGGU','PROSES','PENYIAPAN_BARANG','CETAK_DO','DONE') NOT NULL DEFAULT 'MENUNGGU',
  `is_archived` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = sudah diarsipkan',
  `archived_at` datetime DEFAULT NULL,
  `archived_by` varchar(100) DEFAULT NULL,
  `created_by` varchar(100) NOT NULL COMMENT 'NIK atau nama Manager WH yang membuat',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Data bongkaran utama';

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_bongkaran_checker`
--

CREATE TABLE `tb_bongkaran_checker` (
  `id` int(11) NOT NULL,
  `id_bongkaran` int(11) NOT NULL,
  `nik_checker` varchar(25) NOT NULL,
  `nm_checker` varchar(150) NOT NULL,
  `waktu_mulai` datetime DEFAULT NULL,
  `waktu_selesai` datetime DEFAULT NULL,
  `progres` int(3) NOT NULL DEFAULT 0 COMMENT 'Persentase 0-100',
  `status_checker` enum('PROSES','DONE') NOT NULL DEFAULT 'PROSES',
  `is_paused` tinyint(1) NOT NULL DEFAULT 0,
  `total_pause_secs` int(11) NOT NULL DEFAULT 0,
  `paused_at` datetime DEFAULT NULL,
  `pernah_pause` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Progres checker per bongkaran';

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_checker_master`
--

CREATE TABLE `tb_checker_master` (
  `id` int(11) NOT NULL,
  `nik` varchar(50) NOT NULL,
  `username` varchar(100) NOT NULL DEFAULT '',
  `nama_lngkp` varchar(255) NOT NULL,
  `departement` varchar(100) NOT NULL DEFAULT 'LOGISTIC',
  `bagian` varchar(100) NOT NULL DEFAULT '',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_checklist_kendaraan`
--

CREATE TABLE `tb_checklist_kendaraan` (
  `id` int(11) NOT NULL,
  `tanggal_check` date NOT NULL,
  `driver` varchar(100) DEFAULT NULL,
  `nopol` varchar(20) DEFAULT NULL,
  `no_lambung` varchar(50) DEFAULT NULL,
  `kilometer` int(11) DEFAULT NULL,
  `inputer` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_checklist_kendaraan_detail`
--

CREATE TABLE `tb_checklist_kendaraan_detail` (
  `id` int(11) NOT NULL,
  `checklist_id` int(11) NOT NULL,
  `nama_part` varchar(100) DEFAULT NULL,
  `kondisi` enum('BAIK','TIDAK BAIK') DEFAULT 'BAIK',
  `keterangan` varchar(255) DEFAULT NULL,
  `kategori` varchar(50) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_checkup_mekanik_kategori`
--

CREATE TABLE `tb_checkup_mekanik_kategori` (
  `id_kategori` int(11) NOT NULL,
  `nm_kategori` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_checkup_mekanik_kategori_detail`
--

CREATE TABLE `tb_checkup_mekanik_kategori_detail` (
  `id_detail_kat` int(11) NOT NULL,
  `id_kategori` int(11) NOT NULL,
  `nm_detail` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_checkup_mekanik_kategori_foto`
--

CREATE TABLE `tb_checkup_mekanik_kategori_foto` (
  `id` int(11) NOT NULL,
  `id_ckup` int(11) NOT NULL,
  `id_kategori` int(11) NOT NULL,
  `foto` varchar(255) NOT NULL,
  `input_by` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_customer`
--

CREATE TABLE `tb_customer` (
  `id` int(11) NOT NULL,
  `kd_customer` varchar(25) NOT NULL,
  `nama_customer` text DEFAULT NULL,
  `nama_kios` text DEFAULT NULL,
  `alamat_kios` text DEFAULT NULL,
  `telp1` text DEFAULT NULL,
  `telp2` text DEFAULT NULL,
  `regional` text DEFAULT NULL,
  `jam_buka_tutup` text NOT NULL,
  `karakteristik_kios` text NOT NULL,
  `kd_rute` varchar(100) DEFAULT NULL,
  `nama_collection` varchar(100) DEFAULT NULL,
  `nama_sales` varchar(100) DEFAULT NULL,
  `plafon_aktif` decimal(16,2) DEFAULT NULL,
  `plafon_updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_customer_acak`
--

CREATE TABLE `tb_customer_acak` (
  `id` int(11) NOT NULL,
  `kd_customer` varchar(50) NOT NULL,
  `nama_toko` varchar(255) NOT NULL,
  `kd_customer_induk` varchar(50) DEFAULT NULL,
  `kontak_person` varchar(255) NOT NULL,
  `alamat` text DEFAULT NULL,
  `kota` varchar(100) DEFAULT NULL,
  `nik` varchar(50) DEFAULT NULL,
  `npwp` varchar(50) DEFAULT NULL,
  `nominal_terpakai_awal` decimal(18,2) NOT NULL DEFAULT 0.00,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_customer_list_undian`
--

CREATE TABLE `tb_customer_list_undian` (
  `id` int(11) NOT NULL,
  `kat_undi` text NOT NULL,
  `noundi` int(12) NOT NULL,
  `nama_customer` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_dashboard_section_menus`
--

CREATE TABLE `tb_dashboard_section_menus` (
  `id` int(10) UNSIGNED NOT NULL,
  `section_key` varchar(60) NOT NULL,
  `menu_key` varchar(120) NOT NULL,
  `is_visible` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1 = Ditampilkan, 0 = Disembunyikan',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `updated_by` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_delivery_trip`
--

CREATE TABLE `tb_delivery_trip` (
  `id_trip` int(11) NOT NULL,
  `kode_trip` varchar(40) NOT NULL,
  `kd_rute` varchar(50) NOT NULL,
  `tgl_pengiriman` date NOT NULL,
  `nolambung` varchar(100) DEFAULT NULL,
  `driver` varchar(100) DEFAULT NULL,
  `kapasitas_tonase` decimal(15,3) NOT NULL DEFAULT 7.000,
  `kapasitas_kubikasi` decimal(15,5) NOT NULL DEFAULT 9.00000,
  `status` enum('DRAFT','VERIFIKASI','SIAP_LOADING','PROSES_LOADING','PROSES_FAKTUR','SIAP_BERANGKAT','MENUNGGU_TAMBAHAN','PROSES_TAMBAHAN','DITUTUP','BERANGKAT','SELESAI') NOT NULL DEFAULT 'DRAFT',
  `additional_load_deadline` datetime DEFAULT NULL,
  `opened_additional_by` varchar(100) DEFAULT NULL,
  `opened_additional_at` datetime DEFAULT NULL,
  `closed_by` varchar(100) DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  `created_by` varchar(100) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_departemen`
--

CREATE TABLE `tb_departemen` (
  `id` int(11) NOT NULL,
  `nama_departemen` varchar(100) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_detail_do`
--

CREATE TABLE `tb_detail_do` (
  `id` int(11) NOT NULL,
  `id_pre_do` int(5) NOT NULL,
  `kd_do` varchar(25) NOT NULL,
  `kd_faktur` varchar(25) NOT NULL,
  `tgl_transaksi` text NOT NULL,
  `kd_rute` text NOT NULL,
  `kd_customer` varchar(25) NOT NULL,
  `kd_barang` varchar(25) NOT NULL,
  `nama_barang` text NOT NULL,
  `qty` int(11) NOT NULL,
  `satuan` text NOT NULL,
  `no_lot` text NOT NULL,
  `tgl_exp` text NOT NULL,
  `norut` int(2) NOT NULL,
  `nominal_p` double NOT NULL,
  `jtempo` int(11) NOT NULL,
  `note_faktur` text NOT NULL,
  `dt_status` int(2) NOT NULL,
  `status` int(2) NOT NULL,
  `input_at` text NOT NULL,
  `create_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_detail_mutasi`
--

CREATE TABLE `tb_detail_mutasi` (
  `id` int(11) NOT NULL,
  `noreff` varchar(255) NOT NULL,
  `tgl_transaksi` text NOT NULL,
  `gdg_asal` int(11) NOT NULL,
  `gdg_mutasi` int(11) NOT NULL,
  `kode_barang` varchar(255) NOT NULL,
  `kode_barang_zahir` varchar(50) NOT NULL,
  `nama_barang` text NOT NULL,
  `exp_date` text NOT NULL,
  `qty` int(11) NOT NULL,
  `satuan` int(11) NOT NULL,
  `input_by` text NOT NULL,
  `create_at` text NOT NULL,
  `last_action` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `no_lot` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_detail_retur_barang`
--

CREATE TABLE `tb_detail_retur_barang` (
  `id` int(11) NOT NULL,
  `kd_retur` varchar(50) NOT NULL,
  `retur_type` int(2) NOT NULL,
  `kd_faktur` varchar(50) NOT NULL,
  `kd_barang` varchar(30) NOT NULL,
  `no_lot` text NOT NULL,
  `tgl_expired` text NOT NULL,
  `qty` int(12) NOT NULL,
  `status_data` int(2) NOT NULL,
  `tgl_input` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_det_tracking_driver`
--

CREATE TABLE `tb_det_tracking_driver` (
  `id` int(11) NOT NULL,
  `norut` int(11) NOT NULL,
  `kd_deliveri` varchar(25) NOT NULL,
  `tgl_jalan` text NOT NULL,
  `kd_driver` varchar(25) NOT NULL,
  `kd_helper` varchar(25) NOT NULL,
  `kd_truk` varchar(25) NOT NULL,
  `destinasi` text NOT NULL,
  `jml_kios` int(11) NOT NULL,
  `tonase` double NOT NULL,
  `kubikasi` double NOT NULL,
  `sts_driver` varchar(25) NOT NULL,
  `keterangan` text NOT NULL,
  `nm_toko` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_do`
--

CREATE TABLE `tb_do` (
  `id` int(11) NOT NULL,
  `kd_do` varchar(25) NOT NULL,
  `nolambung` text NOT NULL,
  `regional` text NOT NULL,
  `driver` text NOT NULL,
  `tgl_pengiriman` date NOT NULL,
  `tgl_create` datetime NOT NULL,
  `status` int(2) NOT NULL,
  `sales_confirm_status` enum('pending','siap','belum_siap') DEFAULT NULL,
  `sales_confirm_by` varchar(100) DEFAULT NULL,
  `sales_confirm_at` datetime DEFAULT NULL,
  `sales_confirm_note` text DEFAULT NULL,
  `id_trip` int(11) DEFAULT NULL,
  `is_additional_do` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_editlog_faktur`
--

CREATE TABLE `tb_editlog_faktur` (
  `id` int(11) NOT NULL,
  `kd_faktur` varchar(25) NOT NULL,
  `kd_customer` varchar(25) NOT NULL,
  `kd_barang` varchar(25) NOT NULL,
  `keterangan` text NOT NULL,
  `edit_by` text NOT NULL,
  `edit_at` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_eviden`
--

CREATE TABLE `tb_eviden` (
  `id` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `nama_eviden` varchar(255) NOT NULL,
  `namafoto` varchar(200) NOT NULL,
  `keterangan` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_eviden_backup`
--

CREATE TABLE `tb_eviden_backup` (
  `id` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `nama_eviden` varchar(255) NOT NULL,
  `namafoto` varchar(200) NOT NULL,
  `keterangan` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_expedisi`
--

CREATE TABLE `tb_expedisi` (
  `id` int(11) NOT NULL,
  `tanggal` text NOT NULL,
  `jammasuk` varchar(255) NOT NULL,
  `jamkeluar` varchar(255) NOT NULL,
  `nopol` varchar(255) NOT NULL,
  `namadriver` varchar(255) NOT NULL,
  `notlpndriver` varchar(255) NOT NULL,
  `perusahaanpengirim` varchar(255) NOT NULL,
  `namabarang` varchar(255) NOT NULL,
  `jumlahbarang` varchar(255) NOT NULL,
  `keterangan` varchar(255) NOT NULL,
  `nm_inputer` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_faktur_print_template`
--

CREATE TABLE `tb_faktur_print_template` (
  `id_template` int(11) NOT NULL,
  `kode_template` varchar(64) NOT NULL,
  `nama_template` varchar(120) NOT NULL,
  `paper_width_mm` decimal(8,2) NOT NULL DEFAULT 210.00,
  `paper_height_mm` decimal(8,2) NOT NULL DEFAULT 140.00,
  `margin_top_mm` decimal(8,2) NOT NULL DEFAULT 12.00,
  `margin_right_mm` decimal(8,2) NOT NULL DEFAULT 1.00,
  `margin_bottom_mm` decimal(8,2) NOT NULL DEFAULT 0.00,
  `margin_left_mm` decimal(8,2) NOT NULL DEFAULT 0.00,
  `bands_json` text NOT NULL,
  `layout_json` longtext NOT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_feedback`
--

CREATE TABLE `tb_feedback` (
  `id_feedback` int(11) NOT NULL,
  `id_user_pemberi` int(11) NOT NULL,
  `id_user_penerima` int(11) NOT NULL,
  `feedback` text NOT NULL,
  `bulan` varchar(10) NOT NULL,
  `tanggal_buat` datetime NOT NULL,
  `tanggal_update` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_gbrupload_cheklist`
--

CREATE TABLE `tb_gbrupload_cheklist` (
  `id_upload` int(11) NOT NULL,
  `id_cheklist` int(11) NOT NULL,
  `name_file` text NOT NULL,
  `path` text NOT NULL,
  `tgl_create` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_gudang`
--

CREATE TABLE `tb_gudang` (
  `id_gudang` int(11) NOT NULL,
  `nama_gudang` varchar(100) NOT NULL,
  `tipe` enum('INDUK','ECERAN','EXPIRED') NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_gudang_wilayah`
--

CREATE TABLE `tb_gudang_wilayah` (
  `id_wilayah` int(11) NOT NULL,
  `id_gudang` int(11) NOT NULL,
  `nama_wilayah` varchar(100) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_hows`
--

CREATE TABLE `tb_hows` (
  `id_how` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_kpi` int(11) NOT NULL,
  `tipe_how` enum('A','B') DEFAULT 'A',
  `p_how` text NOT NULL,
  `bobot` double NOT NULL,
  `target_omset` decimal(15,2) DEFAULT 0.00,
  `hasil` text DEFAULT NULL,
  `nilai` double NOT NULL,
  `total` double NOT NULL,
  `is_edited` tinyint(1) DEFAULT 0,
  `edited_by` int(11) DEFAULT NULL,
  `edited_at` timestamp NULL DEFAULT NULL,
  `original_p_how` text DEFAULT NULL,
  `original_bobot` double DEFAULT NULL,
  `original_hasil` text DEFAULT NULL,
  `original_nilai` double DEFAULT NULL,
  `original_total` double DEFAULT NULL,
  `original_target_omset` decimal(15,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_ics`
--

CREATE TABLE `tb_ics` (
  `id` int(11) NOT NULL,
  `kd_system` varchar(35) NOT NULL,
  `nama_barang` text NOT NULL,
  `exp_date` text NOT NULL,
  `qty` int(11) NOT NULL,
  `qty_box` int(11) NOT NULL,
  `qty_pcs` int(11) NOT NULL,
  `pic` varchar(2) NOT NULL,
  `input_at` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_ics_daily_item`
--

CREATE TABLE `tb_ics_daily_item` (
  `id` int(11) NOT NULL,
  `session_id` int(11) NOT NULL,
  `source_type` enum('SYSTEM','MANUAL') NOT NULL DEFAULT 'SYSTEM',
  `jenis_transaksi` enum('MASUK','KELUAR','RETUR_BELI','RETUR_JUAL','MUTASI_MASUK','MUTASI_KELUAR') NOT NULL,
  `source_table` varchar(60) DEFAULT NULL,
  `source_id` varchar(60) DEFAULT NULL,
  `no_referensi` varchar(100) NOT NULL,
  `waktu_transaksi` datetime DEFAULT NULL,
  `kd_barang` varchar(100) NOT NULL,
  `nama_barang` varchar(255) NOT NULL,
  `satuan` varchar(50) DEFAULT NULL,
  `no_lot` varchar(100) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `qty_sistem` decimal(18,2) NOT NULL DEFAULT 0.00,
  `qty_fisik` decimal(18,2) DEFAULT NULL,
  `selisih` decimal(18,2) NOT NULL DEFAULT 0.00,
  `status_cek` enum('BELUM_DICEK','KLOP','SELISIH') NOT NULL DEFAULT 'BELUM_DICEK',
  `catatan` text DEFAULT NULL,
  `checked_by` varchar(100) DEFAULT NULL,
  `checked_at` datetime DEFAULT NULL,
  `supervisor_status` enum('NONE','PENDING','APPROVED') NOT NULL DEFAULT 'NONE',
  `supervisor_note` text DEFAULT NULL,
  `approved_by` varchar(100) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_ics_daily_log`
--

CREATE TABLE `tb_ics_daily_log` (
  `id` int(11) NOT NULL,
  `session_id` int(11) NOT NULL,
  `item_id` int(11) DEFAULT NULL,
  `action` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `actor` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_ics_daily_session`
--

CREATE TABLE `tb_ics_daily_session` (
  `id` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `gudang_id` int(11) NOT NULL,
  `nama_gudang` varchar(100) DEFAULT NULL,
  `compare_mode` enum('H_MINUS_1','SAME_DAY') NOT NULL DEFAULT 'H_MINUS_1',
  `source_tanggal` date DEFAULT NULL,
  `jam_mulai` time NOT NULL DEFAULT '08:00:00',
  `jam_selesai` time NOT NULL DEFAULT '16:00:00',
  `status` enum('OPEN','CLOSED') NOT NULL DEFAULT 'OPEN',
  `catatan_closing` text DEFAULT NULL,
  `closed_by` varchar(100) DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_ics_daily_setting`
--

CREATE TABLE `tb_ics_daily_setting` (
  `setting_key` varchar(60) NOT NULL,
  `setting_value` varchar(100) NOT NULL,
  `updated_by` varchar(100) DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_ics_daily_stock`
--

CREATE TABLE `tb_ics_daily_stock` (
  `id` int(11) NOT NULL,
  `session_id` int(11) NOT NULL,
  `item_key` varchar(220) NOT NULL,
  `kd_barang` varchar(100) NOT NULL,
  `nama_barang` varchar(255) NOT NULL,
  `satuan` varchar(50) DEFAULT NULL,
  `kategori_logistik` varchar(30) DEFAULT '' COMMENT 'BENIH / OBAT_TANPA_LOT / OBAT_DENGAN_LOT',
  `no_lot` varchar(100) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `qty_stock` decimal(18,2) NOT NULL DEFAULT 0.00,
  `qty_masuk` decimal(18,2) NOT NULL DEFAULT 0.00,
  `qty_keluar` decimal(18,2) NOT NULL DEFAULT 0.00,
  `qty_transaksi` decimal(18,2) NOT NULL DEFAULT 0.00,
  `qty_target_fisik` decimal(18,2) NOT NULL DEFAULT 0.00,
  `qty_fisik` decimal(18,2) DEFAULT NULL,
  `selisih` decimal(18,2) NOT NULL DEFAULT 0.00,
  `trx_count` int(11) NOT NULL DEFAULT 0,
  `status_cek` enum('BELUM_DICEK','KLOP','SELISIH') NOT NULL DEFAULT 'BELUM_DICEK',
  `catatan` text DEFAULT NULL,
  `checked_by` varchar(100) DEFAULT NULL,
  `checked_at` datetime DEFAULT NULL,
  `supervisor_status` enum('NONE','PENDING','APPROVED') NOT NULL DEFAULT 'NONE',
  `supervisor_note` text DEFAULT NULL,
  `approved_by` varchar(100) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_ics_do`
--

CREATE TABLE `tb_ics_do` (
  `id` int(11) NOT NULL,
  `kd_do` text NOT NULL,
  `kd_faktur` varchar(25) NOT NULL,
  `tgl_transaksi` text NOT NULL,
  `kd_barang` varchar(30) NOT NULL,
  `nama_barang` text NOT NULL,
  `qty` int(11) NOT NULL,
  `no_lot` text NOT NULL,
  `exp_date` text NOT NULL,
  `input_at` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_ics_opname`
--

CREATE TABLE `tb_ics_opname` (
  `id` int(11) NOT NULL,
  `kd_system` varchar(25) NOT NULL,
  `nama_barang` text NOT NULL,
  `exp_date` text NOT NULL,
  `qty` int(11) NOT NULL,
  `qty_box` int(11) NOT NULL,
  `qty_pcs` int(11) NOT NULL,
  `inputer` text NOT NULL,
  `tim` text NOT NULL,
  `wilayah` text NOT NULL,
  `input_at` text NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_ics_po`
--

CREATE TABLE `tb_ics_po` (
  `id` int(11) NOT NULL,
  `tgl_transaksi` text NOT NULL,
  `kd_faktur_lpb` varchar(30) NOT NULL,
  `kd_barang` varchar(50) NOT NULL,
  `nama_barang` text NOT NULL,
  `exp_date` text NOT NULL,
  `qty` int(11) NOT NULL,
  `lpb_note` text NOT NULL,
  `input_at` text NOT NULL,
  `lpb_status` int(2) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_ics_supp`
--

CREATE TABLE `tb_ics_supp` (
  `id` int(11) NOT NULL,
  `nama_barang` text NOT NULL,
  `qty` int(11) NOT NULL,
  `no_lot` text NOT NULL,
  `exp_date` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_indikator_hows`
--

CREATE TABLE `tb_indikator_hows` (
  `id_indikator` int(11) NOT NULL,
  `id_how` int(11) NOT NULL,
  `keterangan` text NOT NULL,
  `nilai` decimal(5,2) NOT NULL,
  `urutan` int(11) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `is_edited` tinyint(1) DEFAULT 0,
  `edited_by` int(11) DEFAULT NULL,
  `edited_at` timestamp NULL DEFAULT NULL,
  `original_keterangan` text DEFAULT NULL,
  `original_nilai` decimal(5,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_indikator_whats`
--

CREATE TABLE `tb_indikator_whats` (
  `id_indikator` int(11) NOT NULL,
  `id_what` int(11) NOT NULL,
  `keterangan` text NOT NULL,
  `nilai` decimal(5,2) NOT NULL,
  `urutan` int(11) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `is_edited` tinyint(1) DEFAULT 0,
  `edited_by` int(11) DEFAULT NULL,
  `edited_at` timestamp NULL DEFAULT NULL,
  `original_keterangan` text DEFAULT NULL,
  `original_nilai` decimal(5,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_ipkp`
--

CREATE TABLE `tb_ipkp` (
  `id` int(11) NOT NULL,
  `nilai_kp` int(2) NOT NULL,
  `tgl_input` varchar(255) NOT NULL,
  `jam_input` text NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_issue`
--

CREATE TABLE `tb_issue` (
  `id` int(11) NOT NULL,
  `tanggal` text NOT NULL,
  `issue` varchar(255) NOT NULL,
  `lokasi` varchar(255) NOT NULL,
  `nama` varchar(255) NOT NULL,
  `status` int(2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_jobdesk`
--

CREATE TABLE `tb_jobdesk` (
  `id` int(11) NOT NULL,
  `nama_jobdesk` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_karyawan`
--

CREATE TABLE `tb_karyawan` (
  `id` int(11) NOT NULL,
  `nik` varchar(25) DEFAULT NULL,
  `nm_karyawan` text DEFAULT NULL,
  `departemen` varchar(20) DEFAULT NULL,
  `jobdesk` text DEFAULT NULL,
  `username` varchar(255) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `tim` int(11) NOT NULL,
  `wilayah` int(11) NOT NULL,
  `departemen_id` int(11) DEFAULT NULL,
  `jobdesk_id` int(11) DEFAULT NULL,
  `akses_lv_id` int(11) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `foto` varchar(255) DEFAULT NULL,
  `tim_id` int(11) DEFAULT NULL,
  `wilayah_id` varchar(225) DEFAULT NULL,
  `status_karyawan` enum('AKTIF','NONAKTIF') DEFAULT 'AKTIF',
  `last_login` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `akses_lv` int(2) DEFAULT NULL,
  `faktur_prefix` varchar(4) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_karyawan_keluarmasuk`
--

CREATE TABLE `tb_karyawan_keluarmasuk` (
  `id` int(11) NOT NULL,
  `tanggal` text NOT NULL,
  `nama` varchar(255) NOT NULL,
  `departemen` varchar(255) NOT NULL,
  `status` varchar(255) NOT NULL,
  `jamkeluar` varchar(255) NOT NULL,
  `jammasuk` varchar(255) NOT NULL,
  `nopol` text NOT NULL,
  `keterangan` varchar(255) NOT NULL,
  `nm_inputer` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_kasbon`
--

CREATE TABLE `tb_kasbon` (
  `id` int(11) NOT NULL,
  `no_kasbon` varchar(50) NOT NULL,
  `id_user` int(11) NOT NULL,
  `nama_pemohon` varchar(100) NOT NULL,
  `nominal` decimal(15,2) NOT NULL,
  `keterangan` text NOT NULL,
  `lampiran` varchar(255) DEFAULT NULL,
  `tanggal_pengajuan` date NOT NULL,
  `workflow_type` varchar(50) DEFAULT NULL,
  `approver_1` varchar(100) DEFAULT NULL,
  `approver_2` varchar(100) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'pending',
  `approved_atasan_by` varchar(100) DEFAULT NULL,
  `approved_atasan_at` datetime DEFAULT NULL,
  `approved_penilai_by` varchar(100) DEFAULT NULL,
  `approved_penilai_at` datetime DEFAULT NULL,
  `rejected_by` varchar(100) DEFAULT NULL,
  `rejected_at` datetime DEFAULT NULL,
  `rejected_reason` text DEFAULT NULL,
  `cair_by` varchar(100) DEFAULT NULL,
  `cair_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_kd_system_stock`
--

CREATE TABLE `tb_kd_system_stock` (
  `id` int(11) NOT NULL,
  `kd_system` varchar(25) NOT NULL,
  `nama_barang` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_konsinyasi_cogs_allocation`
--

CREATE TABLE `tb_konsinyasi_cogs_allocation` (
  `id_cogs_alloc` bigint(20) UNSIGNED NOT NULL,
  `id_pembayaran` int(11) NOT NULL,
  `id_faktur` int(11) NOT NULL,
  `no_faktur_konsinyasi` varchar(50) NOT NULL,
  `id_batch_stock` int(10) UNSIGNED NOT NULL,
  `id_lpb` int(11) NOT NULL,
  `nomor_lpb` varchar(50) NOT NULL,
  `kd_barang` varchar(50) NOT NULL,
  `no_lot` varchar(100) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `qty_allocated` decimal(15,3) NOT NULL,
  `harga_pokok_satuan` decimal(18,4) NOT NULL,
  `subtotal_cogs` decimal(18,4) NOT NULL,
  `id_jurnal_gi` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_konsinyasi_faktur`
--

CREATE TABLE `tb_konsinyasi_faktur` (
  `id_faktur_konsinyasi` int(11) NOT NULL,
  `no_faktur_konsinyasi` varchar(50) NOT NULL,
  `id_faktur_induk` int(11) NOT NULL COMMENT 'Relasi ke tbso_faktur_penjualan.id_faktur',
  `no_faktur_induk` varchar(50) NOT NULL COMMENT 'Nomor faktur titip jual asal',
  `id_pembayaran` int(11) NOT NULL COMMENT 'Relasi ke tbkeu_pembayaran_faktur.id_pembayaran',
  `id_settlement` int(11) DEFAULT NULL COMMENT 'Relasi ke tb_konsinyasi_settlement.id_settlement',
  `id_so` int(11) DEFAULT NULL COMMENT 'Relasi ke tbso_sales_order.id_so',
  `no_so` varchar(50) DEFAULT NULL COMMENT 'Nomor SO asal titip jual',
  `termin_ke` int(11) NOT NULL DEFAULT 1 COMMENT 'Urutan termin pelunasan kios',
  `tanggal_faktur` date NOT NULL COMMENT 'Tanggal penerbitan faktur pelunasan',
  `kd_customer` varchar(50) DEFAULT NULL,
  `nama_customer` varchar(150) DEFAULT NULL,
  `kd_suplier` varchar(50) DEFAULT NULL,
  `nama_suplier` varchar(150) DEFAULT NULL,
  `gudang_id` int(11) DEFAULT 13 COMMENT 'ID Gudang Konsinyasi',
  `kd_barang` varchar(50) NOT NULL,
  `nama_barang` varchar(200) NOT NULL,
  `no_lot` varchar(100) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `qty` decimal(15,3) NOT NULL DEFAULT 0.000 COMMENT 'Qty barang yang dibeli kios pada termin ini',
  `satuan` varchar(30) DEFAULT 'PCS',
  `hrg_satuan` decimal(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Harga jual satuan ke kios',
  `subtotal` decimal(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Total nominal realisasi (qty * hrg_satuan)',
  `jumlah_bayar` decimal(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Nominal pembayaran kasir/bank',
  `metode_pembayaran` varchar(50) DEFAULT NULL COMMENT 'Metode bayar / akun kas/bank',
  `status` enum('LAKU','BILLED','CANCELLED') NOT NULL DEFAULT 'LAKU',
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_konsinyasi_lpb_batch_stock`
--

CREATE TABLE `tb_konsinyasi_lpb_batch_stock` (
  `id_batch_stock` int(10) UNSIGNED NOT NULL,
  `id_lpb` int(11) NOT NULL,
  `id_detail_lpb` int(11) NOT NULL,
  `nomor_lpb` varchar(50) NOT NULL,
  `tgl_lpb` date NOT NULL,
  `kd_suplier` varchar(50) DEFAULT NULL,
  `nama_suplier` varchar(150) DEFAULT NULL,
  `gudang_id` int(11) NOT NULL DEFAULT 13,
  `kd_barang` varchar(50) NOT NULL,
  `nama_barang` varchar(200) NOT NULL,
  `no_lot` varchar(100) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `qty_masuk` decimal(15,3) NOT NULL DEFAULT 0.000,
  `qty_terjual` decimal(15,3) NOT NULL DEFAULT 0.000,
  `qty_sisa` decimal(15,3) NOT NULL DEFAULT 0.000,
  `satuan` varchar(30) DEFAULT 'PCS',
  `harga_beli_satuan` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `status` enum('AVAILABLE','PARTIAL','EXHAUSTED') NOT NULL DEFAULT 'AVAILABLE',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_konsinyasi_masuk`
--

CREATE TABLE `tb_konsinyasi_masuk` (
  `id_masuk` int(11) NOT NULL,
  `nomor_masuk` varchar(50) NOT NULL,
  `tanggal_masuk` date NOT NULL,
  `kd_suplier` varchar(50) NOT NULL,
  `nama_suplier` varchar(150) NOT NULL,
  `gudang_id` int(11) NOT NULL DEFAULT 13,
  `no_surat_jalan` varchar(100) DEFAULT NULL,
  `tgl_surat_jalan` date DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `status` enum('RECEIVED','CANCELLED') NOT NULL DEFAULT 'RECEIVED',
  `created_by` varchar(50) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_konsinyasi_masuk_detail`
--

CREATE TABLE `tb_konsinyasi_masuk_detail` (
  `id_detail` int(11) NOT NULL,
  `id_masuk` int(11) NOT NULL,
  `kd_barang` varchar(50) NOT NULL,
  `nama_barang` varchar(200) NOT NULL,
  `satuan` varchar(30) DEFAULT NULL,
  `qty` decimal(15,3) NOT NULL DEFAULT 0.000,
  `no_lot` varchar(100) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `keterangan` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_konsinyasi_settlement`
--

CREATE TABLE `tb_konsinyasi_settlement` (
  `id_settlement` int(11) NOT NULL,
  `no_settlement` varchar(50) NOT NULL,
  `tanggal_settlement` date NOT NULL,
  `kd_suplier` varchar(50) NOT NULL,
  `nama_suplier` varchar(150) NOT NULL,
  `gudang_id` int(11) NOT NULL DEFAULT 13,
  `id_so` int(11) DEFAULT NULL,
  `no_so` varchar(50) DEFAULT NULL,
  `id_faktur` int(11) DEFAULT NULL,
  `id_pembayaran` int(11) DEFAULT NULL,
  `no_faktur` varchar(50) DEFAULT NULL,
  `customer_name` varchar(150) DEFAULT NULL,
  `id_lpb_asal` int(11) DEFAULT NULL,
  `nomor_lpb_asal` varchar(50) DEFAULT NULL,
  `kd_barang` varchar(50) NOT NULL,
  `nama_barang` varchar(200) NOT NULL,
  `no_lot` varchar(100) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `qty_terjual` decimal(15,3) NOT NULL DEFAULT 0.000,
  `qty_retur` decimal(15,3) NOT NULL DEFAULT 0.000,
  `qty_net` decimal(15,3) NOT NULL DEFAULT 0.000,
  `satuan` varchar(30) DEFAULT NULL,
  `hrg_jual` decimal(15,2) NOT NULL DEFAULT 0.00,
  `tipe_pajak` enum('EXCLUDE','INCLUDE','NON_PPN') NOT NULL DEFAULT 'EXCLUDE',
  `hrg_satuan_input` decimal(15,2) NOT NULL DEFAULT 0.00,
  `subtotal_jual` decimal(15,2) NOT NULL DEFAULT 0.00,
  `hrg_beli_satuan` decimal(15,2) NOT NULL DEFAULT 0.00,
  `subtotal_beli` decimal(15,2) NOT NULL DEFAULT 0.00,
  `ppn_persen` decimal(5,2) NOT NULL DEFAULT 0.00,
  `nilai_ppn` decimal(15,2) NOT NULL DEFAULT 0.00,
  `total_tagihan_beli` decimal(15,2) NOT NULL DEFAULT 0.00,
  `no_invoice_supplier` varchar(100) DEFAULT NULL,
  `tgl_invoice_supplier` date DEFAULT NULL,
  `no_faktur_pajak` varchar(100) DEFAULT NULL,
  `tgl_faktur_pajak` date DEFAULT NULL,
  `status` enum('DI_KIOS','PENDING','LAKU','BILLED','CANCELLED') NOT NULL DEFAULT 'DI_KIOS',
  `id_jurnal_pembelian` bigint(20) UNSIGNED DEFAULT NULL,
  `settled_at` datetime DEFAULT NULL,
  `settled_by` varchar(50) DEFAULT NULL,
  `catatan` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_kpi`
--

CREATE TABLE `tb_kpi` (
  `id` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `poin` text NOT NULL,
  `bobot` double NOT NULL,
  `poin2` text NOT NULL,
  `bobot2` double NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_kpi_history`
--

CREATE TABLE `tb_kpi_history` (
  `id` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_kpi` int(11) DEFAULT NULL,
  `bulan` varchar(7) NOT NULL,
  `poin_what` text DEFAULT NULL,
  `poin_how` text DEFAULT NULL,
  `bobot_what` decimal(5,2) DEFAULT 0.00,
  `bobot_how` decimal(5,2) DEFAULT 0.00,
  `total_what_raw` decimal(10,2) DEFAULT 0.00,
  `total_how_raw` decimal(10,2) DEFAULT 0.00,
  `nilai_what` decimal(10,2) DEFAULT 0.00,
  `nilai_how` decimal(10,2) DEFAULT 0.00,
  `is_summary` tinyint(1) DEFAULT 0,
  `total_kpi_real` decimal(10,2) DEFAULT 0.00,
  `total_kpi_target` decimal(10,2) DEFAULT 0.00,
  `total_what` decimal(10,2) DEFAULT 0.00,
  `total_how` decimal(10,2) DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_kpi_history_backup_202605`
--

CREATE TABLE `tb_kpi_history_backup_202605` (
  `id` int(11) NOT NULL DEFAULT 0,
  `id_user` int(11) NOT NULL,
  `id_kpi` int(11) DEFAULT NULL,
  `bulan` varchar(7) CHARACTER SET utf8mb4 COLLATE utf8mb4_uca1400_ai_ci NOT NULL,
  `poin_what` text CHARACTER SET utf8mb4 COLLATE utf8mb4_uca1400_ai_ci DEFAULT NULL,
  `poin_how` text CHARACTER SET utf8mb4 COLLATE utf8mb4_uca1400_ai_ci DEFAULT NULL,
  `bobot_what` decimal(5,2) DEFAULT 0.00,
  `bobot_how` decimal(5,2) DEFAULT 0.00,
  `total_what_raw` decimal(10,2) DEFAULT 0.00,
  `total_how_raw` decimal(10,2) DEFAULT 0.00,
  `nilai_what` decimal(10,2) DEFAULT 0.00,
  `nilai_how` decimal(10,2) DEFAULT 0.00,
  `is_summary` tinyint(1) DEFAULT 0,
  `total_kpi_real` decimal(10,2) DEFAULT 0.00,
  `total_kpi_target` decimal(10,2) DEFAULT 0.00,
  `total_what` decimal(10,2) DEFAULT 0.00,
  `total_how` decimal(10,2) DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_kpi_lock_settings`
--

CREATE TABLE `tb_kpi_lock_settings` (
  `id_lock` int(11) NOT NULL,
  `nama_periode` varchar(100) NOT NULL,
  `tipe_periode` enum('sekali','bulanan','tahunan') DEFAULT 'sekali',
  `tanggal_mulai` date DEFAULT NULL,
  `tanggal_selesai` date DEFAULT NULL,
  `is_recurring` tinyint(1) DEFAULT 0,
  `recurring_day_start` int(11) DEFAULT NULL,
  `recurring_day_end` int(11) DEFAULT NULL,
  `level_akses` varchar(50) NOT NULL COMMENT 'Format: 1,2,3,4 atau kosong jika semua ditutup',
  `izin_akses` text NOT NULL COMMENT 'Format JSON: {"view":true,"add":true,"edit":true,"delete":true}',
  `keterangan` text DEFAULT NULL,
  `status` enum('aktif','nonaktif') DEFAULT 'aktif',
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_kpi_reset_log`
--

CREATE TABLE `tb_kpi_reset_log` (
  `id` int(11) NOT NULL,
  `bulan` tinyint(2) NOT NULL COMMENT '1-12',
  `tahun` smallint(4) NOT NULL,
  `reset_by` int(11) NOT NULL COMMENT 'id_user Admin HRD yang melakukan reset',
  `catatan` text DEFAULT NULL COMMENT 'Alasan/catatan reset',
  `jumlah_tereset` int(11) DEFAULT 0 COMMENT 'Jumlah row yang direset',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Log riwayat reset KPI oleh Admin HRD';

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_kpi_verified`
--

CREATE TABLE `tb_kpi_verified` (
  `id` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `bulan` varchar(10) NOT NULL,
  `verified_by` int(11) NOT NULL,
  `verified_at` datetime DEFAULT current_timestamp(),
  `keterangan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_lap_distribusi`
--

CREATE TABLE `tb_lap_distribusi` (
  `id` int(255) NOT NULL,
  `nopol` varchar(255) NOT NULL,
  `nolambung` varchar(255) NOT NULL,
  `namadriver` varchar(255) NOT NULL,
  `namahelper` varchar(255) NOT NULL,
  `tujuan` text NOT NULL,
  `tglkeluar` text NOT NULL,
  `jamkeluar` varchar(255) NOT NULL,
  `kmkeluar` text NOT NULL,
  `tglmasuk` text NOT NULL,
  `jammasuk` varchar(255) NOT NULL,
  `kmmasuk` varchar(255) NOT NULL,
  `keterangan` varchar(255) NOT NULL,
  `inputer` varchar(255) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_loading_kk`
--

CREATE TABLE `tb_loading_kk` (
  `id` int(11) NOT NULL,
  `kode` varchar(20) DEFAULT NULL,
  `tgl` date NOT NULL DEFAULT curdate(),
  `waktu_siap_loading` datetime DEFAULT NULL,
  `keterangan` varchar(200) NOT NULL COMMENT 'Contoh: JBR, JEMBER, dsb',
  `pintu` tinyint(1) DEFAULT NULL,
  `waktu_do_selesai` datetime DEFAULT NULL,
  `waktu_cetak_do` datetime DEFAULT NULL,
  `waktu_mulai_siapkan` datetime DEFAULT NULL,
  `waktu_selesai_siapkan` datetime DEFAULT NULL,
  `nik_checker` varchar(50) DEFAULT NULL,
  `nm_checker` varchar(100) DEFAULT NULL,
  `waktu_mulai` datetime DEFAULT NULL,
  `waktu_selesai` datetime DEFAULT NULL,
  `progres` int(3) NOT NULL DEFAULT 0,
  `progres_siapkan` int(11) DEFAULT 0,
  `status` enum('MENUNGGU','SIAP_LOADING','CETAK_DO','DO_SELESAI','PENYIAPAN_BARANG','BARANG_SIAP','PROSES_LOADING','DONE') NOT NULL DEFAULT 'MENUNGGU',
  `is_paused` tinyint(1) NOT NULL DEFAULT 0,
  `total_pause_secs` int(11) NOT NULL DEFAULT 0,
  `is_paused_siapkan` tinyint(1) DEFAULT 0,
  `paused_at_siapkan` datetime DEFAULT NULL,
  `total_pause_secs_siapkan` int(11) DEFAULT 0,
  `pernah_pause_siapkan` tinyint(1) DEFAULT 0,
  `paused_at` datetime DEFAULT NULL,
  `pernah_pause` tinyint(1) NOT NULL DEFAULT 0,
  `is_archived` tinyint(1) NOT NULL DEFAULT 0,
  `archived_at` datetime DEFAULT NULL,
  `archived_by` varchar(100) DEFAULT NULL,
  `created_by` varchar(100) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `id_trip` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Data loading jalur KK';

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_loading_lk`
--

CREATE TABLE `tb_loading_lk` (
  `id` int(11) NOT NULL,
  `kode` varchar(20) DEFAULT NULL,
  `tgl` date NOT NULL DEFAULT curdate(),
  `waktu_siap_loading` datetime DEFAULT NULL,
  `keterangan` varchar(200) NOT NULL COMMENT 'Contoh: P-2, dsb',
  `pintu` tinyint(1) DEFAULT NULL,
  `waktu_do_selesai` datetime DEFAULT NULL,
  `waktu_cetak_do` datetime DEFAULT NULL,
  `waktu_mulai_siapkan` datetime DEFAULT NULL,
  `waktu_selesai_siapkan` datetime DEFAULT NULL,
  `nik_checker` varchar(50) DEFAULT NULL,
  `nm_checker` varchar(100) DEFAULT NULL,
  `waktu_mulai` datetime DEFAULT NULL,
  `waktu_selesai` datetime DEFAULT NULL,
  `progres` int(3) NOT NULL DEFAULT 0,
  `progres_siapkan` int(11) DEFAULT 0,
  `status` enum('MENUNGGU','SIAP_LOADING','CETAK_DO','DO_SELESAI','PENYIAPAN_BARANG','BARANG_SIAP','PROSES_LOADING','DONE') NOT NULL DEFAULT 'MENUNGGU',
  `is_paused` tinyint(1) NOT NULL DEFAULT 0,
  `is_paused_siapkan` tinyint(1) DEFAULT 0,
  `paused_at_siapkan` datetime DEFAULT NULL,
  `total_pause_secs_siapkan` int(11) DEFAULT 0,
  `pernah_pause_siapkan` tinyint(1) DEFAULT 0,
  `total_pause_secs` int(11) NOT NULL DEFAULT 0,
  `paused_at` datetime DEFAULT NULL,
  `pernah_pause` tinyint(1) NOT NULL DEFAULT 0,
  `is_archived` tinyint(1) NOT NULL DEFAULT 0,
  `archived_at` datetime DEFAULT NULL,
  `archived_by` varchar(100) DEFAULT NULL,
  `created_by` varchar(100) NOT NULL,
  `created_role` varchar(20) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `id_trip` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Data loading jalur LK';

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_login_log`
--

CREATE TABLE `tb_login_log` (
  `id` bigint(20) NOT NULL,
  `id_karyawan` int(11) DEFAULT NULL,
  `username` varchar(255) DEFAULT NULL,
  `ip_address` varchar(100) DEFAULT NULL,
  `browser` text DEFAULT NULL,
  `platform` varchar(100) DEFAULT NULL,
  `status_login` enum('SUCCESS','FAILED') DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_log_confirm_sales`
--

CREATE TABLE `tb_log_confirm_sales` (
  `id` int(11) NOT NULL,
  `kd_do` varchar(25) NOT NULL,
  `action` enum('siap','belum_siap') NOT NULL,
  `note` text DEFAULT NULL,
  `confirm_by` varchar(100) DEFAULT NULL,
  `confirm_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_log_do`
--

CREATE TABLE `tb_log_do` (
  `id_log` int(11) NOT NULL,
  `kd_do` text NOT NULL,
  `tgl_input` text NOT NULL,
  `keterangan` text NOT NULL,
  `inputer` text NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_log_ics`
--

CREATE TABLE `tb_log_ics` (
  `id` int(11) NOT NULL,
  `nama_user` text NOT NULL,
  `nama_barang` text NOT NULL,
  `qty` int(11) NOT NULL,
  `qty_box` int(11) NOT NULL,
  `qty_pcs` int(11) NOT NULL,
  `no_lot` text NOT NULL,
  `exp_date` text NOT NULL,
  `keterangan` text NOT NULL,
  `inputer` varchar(25) NOT NULL,
  `tgl_input` text NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_log_mutasi`
--

CREATE TABLE `tb_log_mutasi` (
  `id` bigint(20) NOT NULL,
  `noreff` varchar(50) DEFAULT NULL,
  `aksi` varchar(50) DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `user` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_lpb`
--

CREATE TABLE `tb_lpb` (
  `id_lpb` int(11) NOT NULL,
  `kd_po` varchar(100) DEFAULT NULL,
  `nosj` text NOT NULL,
  `tgl_sj` date NOT NULL,
  `no_po` varchar(100) DEFAULT NULL,
  `no_invoice` varchar(50) DEFAULT NULL,
  `gudang_id` int(11) DEFAULT NULL,
  `kd_suplier` varchar(50) DEFAULT NULL,
  `nama_suplier` varchar(255) DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `input_at` datetime DEFAULT current_timestamp(),
  `checker_at` datetime DEFAULT NULL,
  `checker_by` varchar(50) DEFAULT NULL,
  `checker_name` varchar(100) DEFAULT NULL,
  `jenis_lpb` varchar(80) DEFAULT NULL,
  `kode_faktur_pajak` varchar(100) DEFAULT NULL,
  `nomor_lpb` varchar(30) DEFAULT NULL,
  `status_lpb` tinyint(1) NOT NULL DEFAULT 1,
  `tanggal_faktur_pajak` date DEFAULT NULL,
  `is_faktur_pajak_sederhana` tinyint(1) NOT NULL DEFAULT 0,
  `is_tanpa_faktur_pajak` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Penanda supplier tidak menerbitkan faktur pajak',
  `tanggal_invoice` date DEFAULT NULL,
  `tgl_perubahan_invoice` date DEFAULT NULL,
  `tgl_riil_invoice` date DEFAULT NULL,
  `source_type` varchar(20) NOT NULL DEFAULT 'PO',
  `manual_ref_no` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_lpb_batch`
--

CREATE TABLE `tb_lpb_batch` (
  `id_batch` int(11) NOT NULL,
  `id_detail_lpb` int(11) DEFAULT NULL,
  `no_lot` varchar(50) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `qty` decimal(18,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_lpb_detail`
--

CREATE TABLE `tb_lpb_detail` (
  `id_detail_lpb` int(11) NOT NULL,
  `id_lpb` int(11) DEFAULT NULL,
  `kd_barang` varchar(100) DEFAULT NULL,
  `qty_diterima` decimal(18,2) DEFAULT NULL,
  `no_lot` varchar(50) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `input_at` datetime DEFAULT current_timestamp(),
  `harga_satuan` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `harga_satuan_sebelumnya` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `harga_update_at` datetime DEFAULT NULL,
  `harga_update_by` varchar(100) DEFAULT NULL,
  `harga_verified_at` datetime DEFAULT NULL,
  `harga_verified_by` varchar(100) DEFAULT NULL,
  `total_harga` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `total_harga_sebelumnya` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `sales_disc` decimal(15,2) DEFAULT 0.00,
  `cbd` decimal(15,2) DEFAULT 0.00,
  `foc` decimal(15,2) DEFAULT 0.00,
  `insentif_cn` decimal(15,2) DEFAULT 0.00,
  `dpp` decimal(15,2) DEFAULT 0.00,
  `ppn_11` decimal(15,2) DEFAULT 0.00,
  `ppn_12` decimal(15,2) DEFAULT 0.00,
  `dpp_nilai_lain` decimal(15,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_lpb_invoice`
--

CREATE TABLE `tb_lpb_invoice` (
  `id_lpb_invoice` int(11) NOT NULL,
  `id_lpb` int(11) NOT NULL,
  `urutan` int(11) NOT NULL DEFAULT 1,
  `no_invoice` varchar(100) NOT NULL,
  `tanggal_invoice` date NOT NULL,
  `kode_faktur_pajak` varchar(100) DEFAULT NULL,
  `tanggal_faktur_pajak` date DEFAULT NULL,
  `total_qty` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_lpb_invoice_detail`
--

CREATE TABLE `tb_lpb_invoice_detail` (
  `id_lpb_invoice_detail` int(11) NOT NULL,
  `id_lpb_invoice` int(11) NOT NULL,
  `id_lpb` int(11) NOT NULL,
  `id_detail_lpb` int(11) NOT NULL,
  `kd_barang` varchar(100) DEFAULT NULL,
  `qty_alokasi` decimal(18,4) NOT NULL DEFAULT 0.0000
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_lpb_log`
--

CREATE TABLE `tb_lpb_log` (
  `id_log` int(11) NOT NULL,
  `kd_po` varchar(50) NOT NULL,
  `no_invoice` varchar(100) DEFAULT NULL,
  `action_type` varchar(50) NOT NULL,
  `keterangan` text DEFAULT NULL,
  `dilakukan_oleh` varchar(100) NOT NULL,
  `dilakukan_pada` datetime DEFAULT current_timestamp(),
  `checker_by` varchar(50) DEFAULT NULL,
  `checker_name` varchar(100) DEFAULT NULL,
  `data_after` text DEFAULT NULL,
  `data_before` text DEFAULT NULL,
  `id_lpb` int(11) DEFAULT NULL,
  `status_after` varchar(20) DEFAULT NULL,
  `status_before` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_lpb_manual_log`
--

CREATE TABLE `tb_lpb_manual_log` (
  `id_log` int(11) NOT NULL,
  `id_lpb` int(11) DEFAULT NULL,
  `manual_ref_no` varchar(50) DEFAULT NULL,
  `action_type` varchar(50) NOT NULL,
  `status` varchar(20) NOT NULL,
  `message` text DEFAULT NULL,
  `payload` longtext DEFAULT NULL,
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_lpb_price_adjustment`
--

CREATE TABLE `tb_lpb_price_adjustment` (
  `id_adjustment` int(11) NOT NULL,
  `no_adjustment` varchar(50) NOT NULL,
  `id_lpb_salah` int(11) NOT NULL,
  `id_lpb_adjustment` int(11) DEFAULT NULL,
  `id_retur_pembelian` int(11) DEFAULT NULL,
  `nomor_lpb_salah` varchar(50) DEFAULT NULL,
  `nomor_lpb_adjustment` varchar(50) DEFAULT NULL,
  `tanggal_adjustment` date NOT NULL,
  `kd_po` varchar(100) DEFAULT NULL,
  `no_po` varchar(100) DEFAULT NULL,
  `kd_supplier` varchar(100) DEFAULT NULL,
  `gudang_id` varchar(30) DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'DRAFT',
  `alasan_adjustment` text DEFAULT NULL,
  `total_qty` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_lpb_salah` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `total_lpb_benar` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `selisih_dpp` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `selisih_ppn` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `selisih_total` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `id_jurnal_lpb_adjustment` int(11) DEFAULT NULL,
  `id_jurnal_prpp` int(11) DEFAULT NULL,
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `posted_by` varchar(100) DEFAULT NULL,
  `posted_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_lpb_price_adjustment_detail`
--

CREATE TABLE `tb_lpb_price_adjustment_detail` (
  `id_adjustment_detail` int(11) NOT NULL,
  `id_adjustment` int(11) NOT NULL,
  `id_detail_lpb_salah` int(11) NOT NULL,
  `id_detail_lpb_adjustment` int(11) DEFAULT NULL,
  `kd_barang` varchar(100) NOT NULL,
  `nama_barang` varchar(255) DEFAULT NULL,
  `qty` decimal(18,2) NOT NULL DEFAULT 0.00,
  `no_lot_adjustment` varchar(50) DEFAULT NULL,
  `expired_date_adjustment` date DEFAULT NULL,
  `harga_salah` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `harga_benar` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `dpp_salah` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `dpp_benar` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `ppn_salah` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `ppn_benar` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `total_salah` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `total_benar` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `kelompok_dagang` varchar(10) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_lpb_revision_request`
--

CREATE TABLE `tb_lpb_revision_request` (
  `id_request` int(11) NOT NULL,
  `no_request` varchar(50) NOT NULL,
  `id_lpb` int(11) NOT NULL,
  `nomor_lpb` varchar(50) DEFAULT NULL,
  `kd_po` varchar(100) DEFAULT NULL,
  `no_po` varchar(100) DEFAULT NULL,
  `kd_supplier` varchar(100) DEFAULT NULL,
  `nama_supplier` varchar(255) DEFAULT NULL,
  `gudang_id` varchar(30) DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'REQUESTED',
  `alasan_revisi` text DEFAULT NULL,
  `total_faktur` int(11) NOT NULL DEFAULT 0,
  `total_item` int(11) NOT NULL DEFAULT 0,
  `total_qty_terjual` decimal(18,2) NOT NULL DEFAULT 0.00,
  `requested_by` varchar(100) DEFAULT NULL,
  `requested_at` datetime DEFAULT current_timestamp(),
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
  `id_detail` int(11) NOT NULL,
  `id_request` int(11) NOT NULL,
  `id_lpb` int(11) NOT NULL,
  `id_detail_lpb` int(11) DEFAULT NULL,
  `source_table` varchar(50) NOT NULL,
  `source_pk` varchar(50) DEFAULT NULL,
  `id_faktur` int(11) DEFAULT NULL,
  `id_faktur_detail` int(11) DEFAULT NULL,
  `no_faktur` varchar(50) NOT NULL,
  `tanggal_faktur` date DEFAULT NULL,
  `status_faktur_before` varchar(30) DEFAULT NULL,
  `kd_barang` varchar(100) NOT NULL,
  `nama_barang` varchar(255) DEFAULT NULL,
  `no_lot` varchar(100) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `qty_lpb` decimal(18,2) NOT NULL DEFAULT 0.00,
  `qty_terjual` decimal(18,2) NOT NULL DEFAULT 0.00,
  `status` varchar(30) NOT NULL DEFAULT 'REQUESTED',
  `unpost_by` varchar(100) DEFAULT NULL,
  `unpost_at` datetime DEFAULT NULL,
  `catatan_accounting` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_lpb_revision_request_log`
--

CREATE TABLE `tb_lpb_revision_request_log` (
  `id_log` int(11) NOT NULL,
  `id_request` int(11) NOT NULL,
  `action_type` varchar(50) NOT NULL,
  `status_before` varchar(30) DEFAULT NULL,
  `status_after` varchar(30) DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `data_before` longtext DEFAULT NULL,
  `data_after` longtext DEFAULT NULL,
  `dilakukan_oleh` varchar(100) DEFAULT NULL,
  `dilakukan_pada` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_master_barang`
--

CREATE TABLE `tb_master_barang` (
  `id` int(11) NOT NULL,
  `kd_system` varchar(25) NOT NULL,
  `kode_barang` varchar(25) NOT NULL,
  `kd_suplier` varchar(25) NOT NULL,
  `nm_barang` varchar(255) NOT NULL,
  `bhn_aktif` text NOT NULL,
  `satuan` text NOT NULL,
  `p` int(5) NOT NULL,
  `l` int(5) NOT NULL,
  `t` int(5) NOT NULL,
  `berat` double NOT NULL,
  `kubikasi` double NOT NULL,
  `qty_min` int(12) NOT NULL,
  `status` int(3) NOT NULL,
  `kordinat` text NOT NULL,
  `akses_lv` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_master_barang_all`
--

CREATE TABLE `tb_master_barang_all` (
  `id` int(11) NOT NULL,
  `kd_barang` varchar(25) NOT NULL,
  `kode_barang_system` varchar(50) NOT NULL,
  `barcode` varchar(100) DEFAULT NULL,
  `qrcode` varchar(255) DEFAULT NULL,
  `nama_barang` text NOT NULL,
  `kd_supplier` varchar(25) NOT NULL,
  `bhn_aktif` text NOT NULL,
  `satuan` text NOT NULL,
  `p` int(3) NOT NULL,
  `l` int(3) NOT NULL,
  `t` int(3) NOT NULL,
  `dimensi` int(12) NOT NULL,
  `berat` int(11) NOT NULL,
  `kubikasi` text NOT NULL,
  `qty_min` int(11) NOT NULL,
  `id_gudang` int(11) DEFAULT NULL,
  `id_wilayah` int(11) DEFAULT NULL,
  `hpp` decimal(15,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_master_change_logs`
--

CREATE TABLE `tb_master_change_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `module` enum('master_barang','master_supplier') NOT NULL,
  `action` enum('CREATE','UPDATE','DELETE') NOT NULL,
  `record_id` int(11) NOT NULL,
  `record_code` varchar(100) DEFAULT NULL,
  `record_name` varchar(255) DEFAULT NULL,
  `source` enum('API','WEB') NOT NULL DEFAULT 'API',
  `http_method` varchar(10) DEFAULT NULL,
  `endpoint` varchar(255) DEFAULT NULL,
  `actor_type` enum('USER','API_CLIENT','SYSTEM') NOT NULL DEFAULT 'USER',
  `actor_id` varchar(60) DEFAULT NULL,
  `actor_name` varchar(150) NOT NULL,
  `api_client_id` int(10) UNSIGNED DEFAULT NULL,
  `api_client_name` varchar(120) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `changed_fields` longtext DEFAULT NULL,
  `before_data` longtext DEFAULT NULL,
  `after_data` longtext DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_mbarang`
--

CREATE TABLE `tb_mbarang` (
  `id` int(11) NOT NULL,
  `kd_barang` varchar(25) NOT NULL,
  `nm_barang` varchar(255) NOT NULL,
  `dimensi` int(11) NOT NULL,
  `status` int(3) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_menu`
--

CREATE TABLE `tb_menu` (
  `id` int(11) NOT NULL,
  `nama_menu` varchar(100) DEFAULT NULL,
  `url_menu` varchar(255) DEFAULT NULL,
  `icon_menu` varchar(100) DEFAULT NULL,
  `urutan` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_mutasi`
--

CREATE TABLE `tb_mutasi` (
  `id` int(11) NOT NULL,
  `noreff` varchar(255) NOT NULL,
  `tgl_transaksi` text NOT NULL,
  `gudang_asal` int(11) NOT NULL,
  `gudang_mutasi` int(11) NOT NULL,
  `keterangan` text NOT NULL,
  `inputer` varchar(255) NOT NULL,
  `status` enum('POSTED','UNPOST','ROLLBACK','HOLD') NOT NULL,
  `input_at` text NOT NULL,
  `last_action` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_notifikasi`
--

CREATE TABLE `tb_notifikasi` (
  `id` int(11) NOT NULL,
  `type` varchar(20) NOT NULL,
  `keterangan` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_op_driver`
--

CREATE TABLE `tb_op_driver` (
  `id` int(11) NOT NULL,
  `kd_driver` varchar(25) NOT NULL,
  `nama_driver` text NOT NULL,
  `status` varchar(25) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_op_helper`
--

CREATE TABLE `tb_op_helper` (
  `id` int(11) NOT NULL,
  `kd_helper` varchar(25) NOT NULL,
  `nama_helper` text NOT NULL,
  `status` varchar(25) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_op_plat`
--

CREATE TABLE `tb_op_plat` (
  `id` int(11) NOT NULL,
  `noplat` varchar(25) NOT NULL,
  `nm_truk` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_order_tracking_driver`
--

CREATE TABLE `tb_order_tracking_driver` (
  `id` int(11) NOT NULL,
  `kd_order` varchar(25) NOT NULL,
  `tgl_jalan` text NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_pengajuan_od`
--

CREATE TABLE `tb_pengajuan_od` (
  `id` int(11) NOT NULL,
  `id_customer` varchar(50) DEFAULT NULL,
  `customer_name` varchar(150) DEFAULT NULL,
  `tanggal_pengajuan` date NOT NULL,
  `target_tanggal_jatuh_tempo` date DEFAULT NULL,
  `progres_penyelesaian` varchar(255) DEFAULT NULL,
  `sisa_nota` varchar(255) DEFAULT NULL,
  `komitmen_penyelesaian` text DEFAULT NULL,
  `catatan` text DEFAULT NULL,
  `lampiran_sc` varchar(255) DEFAULT NULL,
  `lampiran_mngtc` varchar(255) DEFAULT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'pending_mngsc',
  `approval_mngsc_by` varchar(100) DEFAULT NULL,
  `approval_mngsc_at` datetime DEFAULT NULL,
  `catatan_mngsc` text DEFAULT NULL,
  `approval_mngtc_by` varchar(100) DEFAULT NULL,
  `approval_mngtc_at` datetime DEFAULT NULL,
  `catatan_mngtc` text DEFAULT NULL,
  `approval_kadepsc_by` varchar(100) DEFAULT NULL,
  `approval_kadepsc_at` datetime DEFAULT NULL,
  `catatan_kadepsc` text DEFAULT NULL,
  `create_by` varchar(100) NOT NULL,
  `create_at` datetime NOT NULL DEFAULT current_timestamp(),
  `update_by` varchar(100) DEFAULT NULL,
  `update_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_pengajuan_od_faktur`
--

CREATE TABLE `tb_pengajuan_od_faktur` (
  `id` int(11) NOT NULL,
  `id_pengajuan` int(11) NOT NULL,
  `id_faktur` int(11) NOT NULL,
  `no_faktur` varchar(30) NOT NULL,
  `tempo_lama` int(11) NOT NULL,
  `tempo_baru` int(11) NOT NULL,
  `tanggal_jatuh_tempo_baru` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_penilaian_karakter_assignment`
--

CREATE TABLE `tb_penilaian_karakter_assignment` (
  `id_assignment` int(11) NOT NULL,
  `id_user_dinilai` int(11) NOT NULL,
  `id_penilai` int(11) NOT NULL,
  `id_atasan` int(11) NOT NULL,
  `bulan` varchar(7) NOT NULL DEFAULT '2026-07',
  `tipe_penilai` enum('tetap','sementara') NOT NULL DEFAULT 'sementara',
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_penilaian_karakter_response`
--

CREATE TABLE `tb_penilaian_karakter_response` (
  `id_response` int(11) NOT NULL,
  `id_assignment` int(11) NOT NULL,
  `bulan` varchar(7) NOT NULL,
  `q1_jawaban` enum('Ya','Tidak') DEFAULT NULL,
  `q1_fakta` text DEFAULT NULL,
  `q2_jawaban` enum('Ya','Tidak') DEFAULT NULL,
  `q2_fakta` text DEFAULT NULL,
  `q3_jawaban` enum('Ya','Tidak') DEFAULT NULL,
  `q3_fakta` text DEFAULT NULL,
  `q4_jawaban` enum('Ya','Tidak') DEFAULT NULL,
  `q4_fakta` text DEFAULT NULL,
  `q5_jawaban` enum('Ya','Tidak') DEFAULT NULL,
  `q5_fakta` text DEFAULT NULL,
  `q6_jawaban` enum('Ya','Tidak') DEFAULT NULL,
  `q6_fakta` text DEFAULT NULL,
  `q7_jawaban` enum('Ya','Tidak') DEFAULT NULL,
  `q7_fakta` text DEFAULT NULL,
  `q8_jawaban` enum('Ya','Tidak') DEFAULT NULL,
  `q8_fakta` text DEFAULT NULL,
  `q9_jawaban` enum('Ya','Tidak') DEFAULT NULL,
  `q9_fakta` text DEFAULT NULL,
  `q10_jawaban` enum('Ya','Tidak') DEFAULT NULL,
  `q10_fakta` text DEFAULT NULL,
  `q11_jawaban` enum('Ya','Tidak') DEFAULT NULL,
  `q11_fakta` text DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_penilaian_karakter_tetap`
--

CREATE TABLE `tb_penilaian_karakter_tetap` (
  `id_tetap` int(11) NOT NULL,
  `id_user_dinilai` int(11) NOT NULL,
  `id_penilai` int(11) NOT NULL,
  `id_atasan` int(11) NOT NULL,
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_portal_app_directory`
--

CREATE TABLE `tb_portal_app_directory` (
  `app_code` varchar(80) NOT NULL,
  `app_name` varchar(150) NOT NULL,
  `app_url` varchar(500) NOT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(63) NOT NULL,
  `accent` char(7) NOT NULL DEFAULT '#2563eb',
  `is_hidden` tinyint(1) NOT NULL DEFAULT 0,
  `updated_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_portal_sso_client`
--

CREATE TABLE `tb_portal_sso_client` (
  `app_code` varchar(50) NOT NULL,
  `redirect_uri` varchar(500) NOT NULL,
  `launch_uri` varchar(500) DEFAULT NULL,
  `client_secret_hash` char(64) NOT NULL,
  `client_secret_encrypted` text DEFAULT NULL,
  `is_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_portal_sso_code`
--

CREATE TABLE `tb_portal_sso_code` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code_hash` char(64) NOT NULL,
  `app_code` varchar(50) NOT NULL,
  `auth_source` varchar(20) NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `redirect_uri` varchar(500) NOT NULL,
  `state` varchar(512) NOT NULL,
  `code_challenge` char(43) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_po_pending`
--

CREATE TABLE `tb_po_pending` (
  `id` int(11) NOT NULL,
  `nopo` text NOT NULL,
  `tanggal` text NOT NULL,
  `kd_sup` varchar(25) NOT NULL,
  `kd_barang` varchar(25) NOT NULL,
  `qty_order` int(11) NOT NULL,
  `qty_order_success` int(11) NOT NULL,
  `qty_kurang` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_po_received`
--

CREATE TABLE `tb_po_received` (
  `id_detail_lpb` int(11) NOT NULL,
  `no_po` varchar(100) NOT NULL,
  `kd_po` varchar(100) DEFAULT NULL,
  `kd_barang` varchar(35) NOT NULL,
  `qty_diterima` int(11) NOT NULL DEFAULT 0,
  `satuan` varchar(50) DEFAULT NULL,
  `no_lot` varchar(100) DEFAULT NULL,
  `exp_date` date DEFAULT NULL,
  `create_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_pre_do`
--

CREATE TABLE `tb_pre_do` (
  `id` int(11) NOT NULL,
  `kdupdate` varchar(25) NOT NULL,
  `tgl_inputer` text NOT NULL,
  `kd_faktur` varchar(25) NOT NULL,
  `kd_rute` text NOT NULL,
  `salesman` text NOT NULL,
  `kd_customer` varchar(25) NOT NULL,
  `kd_barang` varchar(25) NOT NULL,
  `nama_barang` text NOT NULL,
  `qty` int(11) NOT NULL,
  `satuan` text NOT NULL,
  `no_lot` text NOT NULL,
  `tgl_exp` text NOT NULL,
  `nominal_p` double NOT NULL,
  `jtempo` int(11) NOT NULL,
  `upload_sts` text NOT NULL,
  `data_sts` int(2) NOT NULL,
  `barang_sts` int(2) NOT NULL,
  `delivery_at` date NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_pre_po_adjustment_log`
--

CREATE TABLE `tb_pre_po_adjustment_log` (
  `id_log` int(11) NOT NULL,
  `kd_po` varchar(50) NOT NULL,
  `kd_barang` varchar(35) NOT NULL,
  `harga_satuan_lama` decimal(15,2) NOT NULL,
  `harga_satuan_baru` decimal(15,2) NOT NULL,
  `harga_total_lama` decimal(15,2) NOT NULL,
  `harga_total_baru` decimal(15,2) NOT NULL,
  `alasan` text DEFAULT NULL,
  `dilakukan_oleh` varchar(100) NOT NULL,
  `dilakukan_pada` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_pre_po_diskon_history`
--

CREATE TABLE `tb_pre_po_diskon_history` (
  `id` int(11) NOT NULL,
  `kd_po` varchar(255) NOT NULL,
  `id_diskon_source` int(11) DEFAULT NULL,
  `kd_suplier` varchar(35) DEFAULT NULL,
  `no_po` varchar(255) DEFAULT NULL,
  `tgl_transaksi` varchar(25) DEFAULT NULL,
  `nama_suplier` varchar(255) DEFAULT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `nominal` double NOT NULL DEFAULT 0,
  `source_payload` text DEFAULT NULL,
  `synced_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_pre_po_invoice_adjustment`
--

CREATE TABLE `tb_pre_po_invoice_adjustment` (
  `id` int(11) NOT NULL,
  `no_po` varchar(255) DEFAULT NULL,
  `kd_po` varchar(255) NOT NULL,
  `tgl_transaksi` varchar(25) DEFAULT NULL,
  `kd_suplier` varchar(35) DEFAULT NULL,
  `kd_barang` varchar(35) NOT NULL,
  `satuan` varchar(50) DEFAULT NULL,
  `qty` double NOT NULL DEFAULT 0,
  `harga_satuan` double NOT NULL DEFAULT 0,
  `harga` double NOT NULL DEFAULT 0,
  `harga_diskon` double NOT NULL DEFAULT 0,
  `total_harga` double NOT NULL DEFAULT 0,
  `total_harga_diskon` double NOT NULL DEFAULT 0,
  `tax_percent` double NOT NULL DEFAULT 0,
  `tax` double NOT NULL DEFAULT 0,
  `tax_diskon` double NOT NULL DEFAULT 0,
  `grand_total` double NOT NULL DEFAULT 0,
  `grand_total_diskon` double NOT NULL DEFAULT 0,
  `source_payload` text DEFAULT NULL,
  `synced_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_pricelist_barang`
--

CREATE TABLE `tb_pricelist_barang` (
  `id_pricelist` int(11) NOT NULL,
  `kd_barang` varchar(50) DEFAULT NULL,
  `kd_suplier` varchar(50) DEFAULT NULL,
  `nama_barang` varchar(255) NOT NULL,
  `satuan` varchar(50) NOT NULL DEFAULT 'Pcs',
  `hpp_avg_base` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `margin_persen` decimal(7,2) NOT NULL DEFAULT 20.00,
  `margin_nominal` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `harga_jual_dpp` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `ppn_persen` decimal(5,2) NOT NULL DEFAULT 11.00,
  `ppn_nominal` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `harga_jual_inc_ppn` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `harga_minimum_jual` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `tier_customer` varchar(50) NOT NULL DEFAULT 'REGULAR',
  `status` enum('ACTIVE','INACTIVE') NOT NULL DEFAULT 'ACTIVE',
  `updated_by` varchar(100) DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `effective_date` date NOT NULL,
  `rasio_konversi` decimal(15,2) NOT NULL DEFAULT 1.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_pricelist_barang_history`
--

CREATE TABLE `tb_pricelist_barang_history` (
  `id_history` int(11) NOT NULL,
  `id_pricelist` int(11) NOT NULL DEFAULT 0,
  `kd_barang` varchar(50) NOT NULL DEFAULT '',
  `hpp_avg_lama` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `hpp_avg_baru` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `harga_jual_lama` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `harga_jual_baru` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `alasan_perubahan` text DEFAULT NULL,
  `changed_by` varchar(100) DEFAULT NULL,
  `changed_at` datetime DEFAULT current_timestamp(),
  `ref_lpb_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_pricelist_change_logs`
--

CREATE TABLE `tb_pricelist_change_logs` (
  `id_log` int(11) NOT NULL,
  `id_item` int(11) NOT NULL DEFAULT 0,
  `sheet_type` varchar(30) NOT NULL DEFAULT 'UTAMA',
  `kode_barang` varchar(50) DEFAULT NULL,
  `deskripsi` varchar(255) DEFAULT NULL,
  `field_name` varchar(100) NOT NULL,
  `old_value` text DEFAULT NULL,
  `new_value` text DEFAULT NULL,
  `tgl_info` varchar(150) DEFAULT NULL,
  `asal_info` text DEFAULT NULL,
  `changed_by` varchar(100) DEFAULT NULL,
  `changed_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_pricelist_qty_headers`
--

CREATE TABLE `tb_pricelist_qty_headers` (
  `id_header` int(11) NOT NULL,
  `sheet_type` enum('UTAMA','MULSA','PRODUK_ABC') NOT NULL DEFAULT 'UTAMA',
  `excel_col_key` varchar(15) DEFAULT NULL,
  `header_label` varchar(100) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_pricelist_qty_values`
--

CREATE TABLE `tb_pricelist_qty_values` (
  `id_value` int(11) NOT NULL,
  `id_item` int(11) NOT NULL,
  `id_header` int(11) NOT NULL,
  `raw_value` varchar(255) DEFAULT NULL,
  `harga_nominal` decimal(18,2) NOT NULL DEFAULT 0.00,
  `satuan_basis` varchar(20) NOT NULL DEFAULT 'BOX',
  `catatan_promo` text DEFAULT NULL,
  `updated_by` varchar(100) DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_pricelist_sheet_items`
--

CREATE TABLE `tb_pricelist_sheet_items` (
  `id_item` int(11) NOT NULL,
  `sheet_type` enum('UTAMA','MULSA','PRODUK_ABC') NOT NULL DEFAULT 'UTAMA',
  `sub_group_periode` varchar(150) DEFAULT NULL,
  `row_order` int(11) NOT NULL DEFAULT 0,
  `kode_barang` varchar(50) DEFAULT NULL,
  `is_master_linked` tinyint(1) NOT NULL DEFAULT 0,
  `deskripsi` varchar(255) NOT NULL,
  `kategori` varchar(20) DEFAULT NULL,
  `suplier` varchar(255) DEFAULT NULL,
  `kd_suplier` varchar(50) DEFAULT NULL,
  `satuan_basis` varchar(20) NOT NULL DEFAULT 'PCS',
  `berat_roll_kg` decimal(10,2) NOT NULL DEFAULT 0.00,
  `harga_r1_raw` varchar(255) DEFAULT NULL,
  `harga_r1_nominal` decimal(18,2) NOT NULL DEFAULT 0.00,
  `harga_r1_catatan` text DEFAULT NULL,
  `harga_r2_raw` varchar(255) DEFAULT NULL,
  `harga_r2_nominal` decimal(18,2) NOT NULL DEFAULT 0.00,
  `harga_r2_catatan` text DEFAULT NULL,
  `harga_program_raw` varchar(255) DEFAULT NULL,
  `harga_program_nominal` decimal(18,2) NOT NULL DEFAULT 0.00,
  `harga_program_catatan` text DEFAULT NULL,
  `catatan_promo` text DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `tgl_info_date` date DEFAULT NULL,
  `tgl_info_text` varchar(255) DEFAULT NULL,
  `asal_info` text DEFAULT NULL,
  `status_kode_catatan` varchar(100) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `updated_by` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_pricelist_view_config`
--

CREATE TABLE `tb_pricelist_view_config` (
  `id_config` int(11) NOT NULL,
  `target_type` enum('GLOBAL','ROLE','USER') NOT NULL DEFAULT 'GLOBAL',
  `target_value` varchar(150) NOT NULL DEFAULT 'DEFAULT',
  `allow_access` tinyint(1) NOT NULL DEFAULT 0,
  `allowed_tabs_json` text DEFAULT NULL,
  `allowed_columns_json` text DEFAULT NULL,
  `allowed_actions_json` text DEFAULT NULL,
  `default_display_mode` enum('BADGE','SPREADSHEET') NOT NULL DEFAULT 'BADGE',
  `updated_by` varchar(100) DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_req_opname`
--

CREATE TABLE `tb_req_opname` (
  `id` int(11) NOT NULL,
  `nama_barang` text NOT NULL,
  `exp_date` text NOT NULL,
  `qty` int(11) NOT NULL,
  `qty_box` int(11) NOT NULL,
  `qty_pcs` int(11) NOT NULL,
  `inputer` text NOT NULL,
  `tim` int(11) NOT NULL,
  `wilayah` int(11) NOT NULL,
  `status` int(2) NOT NULL,
  `acc_with` text NOT NULL,
  `input_at` text NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_retur_approval_setting`
--

CREATE TABLE `tb_retur_approval_setting` (
  `id` int(10) UNSIGNED NOT NULL,
  `role_key` varchar(50) NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `username` varchar(100) NOT NULL,
  `nama_user` varchar(150) NOT NULL,
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_retur_barang`
--

CREATE TABLE `tb_retur_barang` (
  `id` int(11) NOT NULL,
  `type_retur` int(2) NOT NULL,
  `kd_retur` varchar(50) NOT NULL,
  `keterangan` text NOT NULL,
  `status` int(2) NOT NULL,
  `input_by` text NOT NULL,
  `input_at` datetime NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_retur_pembelian`
--

CREATE TABLE `tb_retur_pembelian` (
  `id_retur_pembelian` int(11) NOT NULL,
  `no_retur_pembelian` varchar(50) NOT NULL,
  `id_lpb` int(11) NOT NULL,
  `kd_po` varchar(100) DEFAULT NULL,
  `no_po` varchar(100) DEFAULT NULL,
  `kd_supplier` varchar(100) DEFAULT NULL,
  `tanggal_retur` date NOT NULL,
  `gudang_id` varchar(30) DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'DRAFT',
  `status_persiapan` varchar(30) NOT NULL DEFAULT 'BELUM_DISIAPKAN',
  `jenis_penyelesaian` varchar(40) NOT NULL DEFAULT 'POTONG_HUTANG',
  `alasan_retur` text DEFAULT NULL,
  `catatan_purchasing` text DEFAULT NULL,
  `catatan_accounting` text DEFAULT NULL,
  `catatan_persiapan` text DEFAULT NULL,
  `total_dpp` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `total_ppn` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `grand_total` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `id_jurnal` int(11) DEFAULT NULL,
  `id_jurnal_reversal` int(11) DEFAULT NULL,
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_by` varchar(100) DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `submitted_by` varchar(100) DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `purchasing_verified_by` varchar(100) DEFAULT NULL,
  `purchasing_verified_at` datetime DEFAULT NULL,
  `accounting_verified_by` varchar(100) DEFAULT NULL,
  `accounting_verified_at` datetime DEFAULT NULL,
  `posted_by` varchar(100) DEFAULT NULL,
  `posted_at` datetime DEFAULT NULL,
  `reversed_by` varchar(100) DEFAULT NULL,
  `reversed_at` datetime DEFAULT NULL,
  `disiapkan_oleh` varchar(100) DEFAULT NULL,
  `disiapkan_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_retur_pembelian_detail`
--

CREATE TABLE `tb_retur_pembelian_detail` (
  `id_detail_retur_pembelian` int(11) NOT NULL,
  `id_retur_pembelian` int(11) NOT NULL,
  `id_detail_lpb` int(11) NOT NULL,
  `kd_barang` varchar(100) NOT NULL,
  `no_lot` varchar(50) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `qty_retur` decimal(18,2) NOT NULL DEFAULT 0.00,
  `harga_satuan` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `dpp` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `ppn` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `total` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `kelompok_dagang` varchar(10) DEFAULT NULL,
  `alasan_retur` text DEFAULT NULL,
  `is_disiapkan` tinyint(1) NOT NULL DEFAULT 0,
  `disiapkan_at` datetime DEFAULT NULL,
  `disiapkan_oleh` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_retur_pembelian_log`
--

CREATE TABLE `tb_retur_pembelian_log` (
  `id_log` bigint(20) NOT NULL,
  `id_retur_pembelian` int(11) DEFAULT NULL,
  `no_retur_pembelian` varchar(50) DEFAULT NULL,
  `action_type` varchar(40) NOT NULL,
  `status_before` varchar(30) DEFAULT NULL,
  `status_after` varchar(30) DEFAULT NULL,
  `data_before` longtext DEFAULT NULL,
  `data_after` longtext DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `dilakukan_oleh` varchar(100) DEFAULT NULL,
  `dilakukan_pada` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_rutecs`
--

CREATE TABLE `tb_rutecs` (
  `id_rute` int(11) NOT NULL,
  `kd_rute` text NOT NULL,
  `keterangan` text NOT NULL,
  `jenis_rute` enum('LK','KK') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_saldo_awal`
--

CREATE TABLE `tb_saldo_awal` (
  `id` int(11) NOT NULL,
  `kode_barang_system` varchar(30) DEFAULT NULL,
  `kode_barang_zahir` varchar(30) NOT NULL,
  `nama_barang` text NOT NULL,
  `wilayah_id` int(11) NOT NULL,
  `koordinat_id` int(11) NOT NULL,
  `barang_pic` varchar(11) NOT NULL,
  `qty` decimal(10,0) NOT NULL,
  `nolot` text NOT NULL,
  `exp_date` text NOT NULL,
  `noreff` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_satuan`
--

CREATE TABLE `tb_satuan` (
  `id_satuan` int(11) NOT NULL,
  `nm_satuan` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_service_truk`
--

CREATE TABLE `tb_service_truk` (
  `id` int(11) NOT NULL,
  `kd_truk` varchar(50) NOT NULL,
  `no_pol` varchar(50) NOT NULL,
  `thn_kendaran` int(11) NOT NULL,
  `png_jawab` text NOT NULL,
  `km_sekarang` int(11) NOT NULL,
  `km_sebelum` int(11) NOT NULL,
  `update_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `update_sblm` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_set_tax`
--

CREATE TABLE `tb_set_tax` (
  `id_tax` int(11) NOT NULL,
  `nm_tax` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_sop`
--

CREATE TABLE `tb_sop` (
  `id_sop` int(11) NOT NULL,
  `nama_sop` varchar(255) NOT NULL,
  `kode_sop` varchar(50) NOT NULL,
  `tipe_sop` varchar(50) NOT NULL,
  `namafile_sop` varchar(255) NOT NULL,
  `is_karisma` int(11) NOT NULL,
  `is_prioritas` int(11) NOT NULL,
  `created_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_sop_approval`
--

CREATE TABLE `tb_sop_approval` (
  `id` int(11) NOT NULL,
  `id_sop` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `read_at` datetime NOT NULL,
  `approved_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_sop_approval_scope`
--

CREATE TABLE `tb_sop_approval_scope` (
  `id_sop` int(11) NOT NULL,
  `scope_type` enum('department','all') NOT NULL DEFAULT 'department',
  `department` varchar(100) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_spr_detail`
--

CREATE TABLE `tb_spr_detail` (
  `id_spr_detail` int(10) UNSIGNED NOT NULL,
  `id_spr` int(10) UNSIGNED NOT NULL,
  `no_urut` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `nama_barang` varchar(250) DEFAULT NULL,
  `no_faktur` varchar(80) DEFAULT NULL,
  `no_batch` varchar(80) DEFAULT NULL,
  `qty` decimal(12,3) DEFAULT 0.000,
  `alasan_brg_bermasalah` tinyint(1) NOT NULL DEFAULT 0,
  `alasan_brg_bermasalah_opt` enum('','replace','not_replace') NOT NULL DEFAULT '',
  `alasan_expired` tinyint(1) NOT NULL DEFAULT 0,
  `alasan_expired_opt` enum('','replace','not_replace') NOT NULL DEFAULT '',
  `alasan_tidak_laku` tinyint(1) NOT NULL DEFAULT 0,
  `alasan_tes_market` tinyint(1) NOT NULL DEFAULT 0,
  `alasan_bad_debt` tinyint(1) NOT NULL DEFAULT 0,
  `alasan_harga_tidak_sesuai` tinyint(1) NOT NULL DEFAULT 0,
  `alasan_spr_intern` tinyint(1) NOT NULL DEFAULT 0,
  `alasan_lainlain` varchar(300) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_spr_header`
--

CREATE TABLE `tb_spr_header` (
  `id_spr` int(10) UNSIGNED NOT NULL,
  `no_spr` varchar(30) NOT NULL,
  `tanggal` date NOT NULL,
  `kd_customer` varchar(30) DEFAULT NULL,
  `nama_customer` varchar(200) DEFAULT NULL,
  `alamat` varchar(300) DEFAULT NULL,
  `nama_sales` varchar(150) DEFAULT NULL,
  `catatan` text DEFAULT NULL,
  `status` enum('draft','diajukan','diverifikasi_koor','dicek_admin_stock','disetujui_kadep','selesai','ditolak') NOT NULL DEFAULT 'draft',
  `koor_sc_by` varchar(150) DEFAULT NULL,
  `koor_sc_at` datetime DEFAULT NULL,
  `koor_sc_catatan` text DEFAULT NULL,
  `admin_stock_by` varchar(150) DEFAULT NULL,
  `admin_stock_at` datetime DEFAULT NULL,
  `admin_stock_catatan` text DEFAULT NULL,
  `kadep_sc_by` varchar(150) DEFAULT NULL,
  `kadep_sc_at` datetime DEFAULT NULL,
  `kadep_sc_catatan` text DEFAULT NULL,
  `logistik_by` varchar(150) DEFAULT NULL,
  `logistik_at` datetime DEFAULT NULL,
  `logistik_catatan` text DEFAULT NULL,
  `create_by` varchar(150) DEFAULT NULL,
  `create_at` datetime DEFAULT current_timestamp(),
  `update_by` varchar(150) DEFAULT NULL,
  `update_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_ss`
--

CREATE TABLE `tb_ss` (
  `id_poinss` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `poin_ss` varchar(255) NOT NULL,
  `tipe_ss` enum('umum','teknis') NOT NULL DEFAULT 'umum',
  `original_poin_ss` varchar(255) DEFAULT NULL,
  `is_edited` tinyint(1) NOT NULL DEFAULT 0,
  `edited_by` int(11) DEFAULT NULL,
  `edited_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_sso_identity`
--

CREATE TABLE `tb_sso_identity` (
  `id` int(11) NOT NULL,
  `provider` varchar(190) NOT NULL DEFAULT 'https://portal.karismaerp.com',
  `auth_source` varchar(32) NOT NULL COMMENT 'Sumber identitas Portal: tb_users atau tb_karyawan',
  `external_sub` varchar(64) NOT NULL COMMENT 'Subject stabil Portal, contoh: tb_users:123',
  `local_auth_table` varchar(32) NOT NULL DEFAULT 'tb_users' COMMENT 'Tabel akun lokal: tb_users atau tb_karyawan',
  `local_user_id` int(11) NOT NULL COMMENT 'Primary key akun lokal',
  `local_username` varchar(190) NOT NULL COMMENT 'Snapshot username akun lokal yang ditetapkan',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_sspoin`
--

CREATE TABLE `tb_sspoin` (
  `id_sspoin` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_ss` int(11) NOT NULL,
  `poinss` varchar(255) NOT NULL,
  `nilai1` varchar(255) DEFAULT NULL,
  `nilai2` varchar(255) DEFAULT NULL,
  `nilai3` varchar(255) DEFAULT NULL,
  `nilai4` varchar(255) DEFAULT NULL,
  `nilaiss` double NOT NULL DEFAULT 0,
  `deskripsi` text NOT NULL,
  `original_poinss` text DEFAULT NULL,
  `original_nilaiss` decimal(10,2) DEFAULT NULL,
  `original_deskripsi` text DEFAULT NULL,
  `is_edited` tinyint(1) NOT NULL DEFAULT 0,
  `edited_by` int(11) DEFAULT NULL,
  `edited_at` datetime DEFAULT NULL,
  `original_nilai1` text DEFAULT NULL,
  `original_nilai2` text DEFAULT NULL,
  `original_nilai3` text DEFAULT NULL,
  `original_nilai4` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_ss_history`
--

CREATE TABLE `tb_ss_history` (
  `id` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_ss` int(11) NOT NULL,
  `id_sspoin` int(11) NOT NULL,
  `bulan` varchar(7) NOT NULL,
  `kategori_ss` varchar(255) DEFAULT NULL,
  `poinss` text DEFAULT NULL,
  `nilaiss` decimal(10,2) NOT NULL DEFAULT 0.00,
  `deskripsi` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_ss_simulasi`
--

CREATE TABLE `tb_ss_simulasi` (
  `id` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_ss` int(11) NOT NULL,
  `id_sspoin` int(11) NOT NULL,
  `nilaiss` decimal(10,2) NOT NULL DEFAULT 0.00,
  `deskripsi` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_ss_verified`
--

CREATE TABLE `tb_ss_verified` (
  `id_ss_verified` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `bulan` varchar(10) NOT NULL,
  `verified_by` int(11) NOT NULL,
  `verified_at` datetime DEFAULT current_timestamp(),
  `keterangan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_stock_hold`
--

CREATE TABLE `tb_stock_hold` (
  `id` bigint(20) NOT NULL,
  `noref` varchar(50) DEFAULT NULL,
  `kode_barang` varchar(50) DEFAULT NULL,
  `nama_barang` varchar(150) DEFAULT NULL,
  `gudang_asal` int(11) DEFAULT NULL,
  `gudang_tujuan` int(11) DEFAULT NULL,
  `exp_date` text DEFAULT NULL,
  `qty` int(11) DEFAULT NULL,
  `satuan` int(11) NOT NULL,
  `sumber` enum('MUTASI','SO','ORDER') DEFAULT NULL,
  `status` enum('HOLD','RELEASE','CANCEL') DEFAULT 'HOLD',
  `input_by` varchar(20) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `released_at` datetime DEFAULT NULL,
  `no_lot` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_stock_status`
--

CREATE TABLE `tb_stock_status` (
  `id` int(11) NOT NULL,
  `kd_update` text NOT NULL,
  `gudangid` int(2) NOT NULL,
  `gudang` text NOT NULL,
  `last_update` datetime NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_suplier`
--

CREATE TABLE `tb_suplier` (
  `id` int(11) NOT NULL,
  `kd_suplier` varchar(25) NOT NULL,
  `nama_suplier` text NOT NULL,
  `alamat_suplier` text NOT NULL,
  `no_telpon` text NOT NULL,
  `no_fax` text NOT NULL,
  `email` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_surat_peringatan`
--

CREATE TABLE `tb_surat_peringatan` (
  `id_sp` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `jenis_sp` enum('SP1','SP2','SP3') NOT NULL,
  `nomor_sp` varchar(100) NOT NULL,
  `tanggal_sp` date NOT NULL,
  `masa_berlaku_mulai` date NOT NULL,
  `masa_berlaku_selesai` date NOT NULL,
  `alasan` text NOT NULL,
  `alasan_2` text DEFAULT NULL,
  `aturan_dilanggar` text DEFAULT NULL,
  `tanggal_kejadian` date DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `penandatangan` varchar(255) DEFAULT NULL,
  `jabatan_penandatangan` varchar(255) DEFAULT NULL,
  `tembusan` text DEFAULT NULL,
  `file_sp` varchar(255) DEFAULT NULL,
  `status` enum('aktif','selesai','dihapus') DEFAULT 'aktif',
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_tamu`
--

CREATE TABLE `tb_tamu` (
  `id` int(11) NOT NULL,
  `tanggal` text NOT NULL,
  `nama` varchar(255) NOT NULL,
  `perusahaan` varchar(255) NOT NULL,
  `alamat` varchar(255) NOT NULL,
  `jumlahpersonil` varchar(255) NOT NULL,
  `tujuan` varchar(255) NOT NULL,
  `jammasuk` text NOT NULL,
  `jamkeluar` varchar(255) NOT NULL,
  `keterangan` varchar(255) NOT NULL,
  `nm_inputer` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_tamu_lby`
--

CREATE TABLE `tb_tamu_lby` (
  `id` int(11) NOT NULL,
  `tanggal` text NOT NULL,
  `nama` text NOT NULL,
  `perusahaan` varchar(255) NOT NULL,
  `alamat` varchar(255) NOT NULL,
  `jumlahpersonil` int(11) NOT NULL,
  `tujuan` varchar(255) NOT NULL,
  `jammasuk` text NOT NULL,
  `jamkeluar` text NOT NULL,
  `keterangan` varchar(255) NOT NULL,
  `nm_inputer` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_terima_paket`
--

CREATE TABLE `tb_terima_paket` (
  `id` int(11) NOT NULL,
  `tanggal` text NOT NULL,
  `kd_penerima` varchar(25) NOT NULL,
  `keterangan_1` text NOT NULL,
  `keterangan_2` text NOT NULL,
  `tanggal_terima_1` text NOT NULL,
  `tanggal_terima_2` text NOT NULL,
  `jam_terima_1` text NOT NULL,
  `jam_terima_2` text NOT NULL,
  `status` int(11) NOT NULL,
  `inputer` text NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_test_market_position`
--

CREATE TABLE `tb_test_market_position` (
  `id_position` bigint(20) UNSIGNED NOT NULL,
  `id_faktur` int(11) NOT NULL,
  `id_faktur_detail` int(11) NOT NULL,
  `id_so` int(11) DEFAULT NULL,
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
  `gudang_test_market_id` int(11) NOT NULL,
  `qty_titip` decimal(15,3) NOT NULL DEFAULT 0.000,
  `qty_terjual` decimal(15,3) NOT NULL DEFAULT 0.000,
  `qty_sisa` decimal(15,3) NOT NULL DEFAULT 0.000,
  `harga_jual` decimal(18,2) NOT NULL DEFAULT 0.00,
  `harga_pokok` decimal(18,2) NOT NULL DEFAULT 0.00,
  `status` enum('DI_KIOS','SEBAGIAN','HABIS','DIBATALKAN') NOT NULL DEFAULT 'DI_KIOS',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_test_market_realisasi`
--

CREATE TABLE `tb_test_market_realisasi` (
  `id_realisasi` bigint(20) UNSIGNED NOT NULL,
  `id_position` bigint(20) UNSIGNED NOT NULL,
  `id_pembayaran` int(10) UNSIGNED NOT NULL,
  `id_faktur` int(11) NOT NULL,
  `id_faktur_detail` int(11) NOT NULL,
  `no_faktur` varchar(30) NOT NULL,
  `no_faktur_realisasi` varchar(50) DEFAULT NULL,
  `kd_customer` varchar(50) NOT NULL,
  `kd_barang` varchar(50) NOT NULL,
  `qty` decimal(15,3) NOT NULL,
  `harga_satuan` decimal(18,2) NOT NULL DEFAULT 0.00,
  `subtotal` decimal(18,2) NOT NULL DEFAULT 0.00,
  `tanggal_realisasi` date NOT NULL,
  `status` enum('POSTED','DIBATALKAN') NOT NULL DEFAULT 'POSTED',
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_tim`
--

CREATE TABLE `tb_tim` (
  `id` int(11) NOT NULL,
  `nama_tim` varchar(100) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_tmp_detaildo`
--

CREATE TABLE `tb_tmp_detaildo` (
  `id` int(11) NOT NULL,
  `id_pre_do` int(5) NOT NULL,
  `kd_do` varchar(25) NOT NULL,
  `kd_faktur` varchar(25) NOT NULL,
  `tgl_transaksi` text NOT NULL,
  `kd_rute` text NOT NULL,
  `kd_customer` varchar(25) NOT NULL,
  `kd_barang` varchar(25) NOT NULL,
  `nm_barang` text NOT NULL,
  `qty` int(11) NOT NULL,
  `satuan` text NOT NULL,
  `no_lot` text NOT NULL,
  `tgl_exp` text NOT NULL,
  `nominal_p` double NOT NULL,
  `jtempo` int(11) NOT NULL,
  `barang_sts` int(2) NOT NULL,
  `create_at` datetime NOT NULL,
  `note_faktur` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_tmp_do`
--

CREATE TABLE `tb_tmp_do` (
  `id` int(11) NOT NULL,
  `norut_do` int(3) NOT NULL,
  `kd_do` varchar(25) NOT NULL,
  `kd_faktur` varchar(25) DEFAULT NULL,
  `input_at` datetime NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_tmp_lap_distribusi`
--

CREATE TABLE `tb_tmp_lap_distribusi` (
  `id_lap_dis` int(11) NOT NULL,
  `kd_deliveri` varchar(25) NOT NULL,
  `tgl_jalan` text NOT NULL,
  `kd_driver` varchar(25) NOT NULL,
  `kd_helper` varchar(25) NOT NULL,
  `kd_truk` varchar(25) NOT NULL,
  `destinasi` text NOT NULL,
  `tgl_masuk` text NOT NULL,
  `jm_masuk` text NOT NULL,
  `km_masuk` int(11) NOT NULL,
  `tgl_keluar` text NOT NULL,
  `jm_keluar` text NOT NULL,
  `km_keluar` int(11) NOT NULL,
  `status` text NOT NULL,
  `keterangan` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_tmp_mutasi`
--

CREATE TABLE `tb_tmp_mutasi` (
  `id` int(11) NOT NULL,
  `nama_barang` text NOT NULL,
  `exp_date` text NOT NULL,
  `qty` int(11) NOT NULL,
  `satuan_id` int(11) NOT NULL,
  `user_inputer` varchar(25) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `gudang_asal` int(11) DEFAULT NULL,
  `kode_barang` varchar(50) DEFAULT NULL,
  `kode_barang_system` varchar(50) DEFAULT NULL,
  `no_lot` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_tmp_po_received`
--

CREATE TABLE `tb_tmp_po_received` (
  `id_tmp_recieved` int(11) NOT NULL,
  `kd_po` varchar(100) NOT NULL,
  `kd_suplier` varchar(100) NOT NULL,
  `kd_barang` varchar(100) NOT NULL,
  `qty_diterima` decimal(18,2) NOT NULL DEFAULT 0.00,
  `satuan` varchar(100) NOT NULL,
  `no_lot` varchar(100) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `crete_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `harga_satuan` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `harga_satuan_kecil` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `total_harga` decimal(18,4) NOT NULL DEFAULT 0.0000
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_tmp_retur_pembelian`
--

CREATE TABLE `tb_tmp_retur_pembelian` (
  `id` int(11) NOT NULL,
  `kd_supplier` varchar(100) NOT NULL,
  `nama_supplier` varchar(255) DEFAULT NULL,
  `gudang_id` varchar(30) NOT NULL,
  `kd_barang` varchar(100) NOT NULL,
  `nama_barang` varchar(255) DEFAULT NULL,
  `satuan` varchar(50) DEFAULT 'PCS',
  `no_lot` varchar(50) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `qty_retur` decimal(18,2) NOT NULL DEFAULT 0.00,
  `user_inputer` varchar(100) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_truck`
--

CREATE TABLE `tb_truck` (
  `id` int(11) NOT NULL,
  `nm_plat` varchar(25) NOT NULL,
  `no_plat` varchar(25) NOT NULL,
  `kd_driver` varchar(25) NOT NULL,
  `nm_driver` text NOT NULL,
  `status` varchar(25) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_truk`
--

CREATE TABLE `tb_truk` (
  `id` int(11) NOT NULL,
  `nolambung` varchar(25) DEFAULT NULL,
  `noplat` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_user`
--

CREATE TABLE `tb_user` (
  `id` int(11) NOT NULL,
  `nik` varchar(30) NOT NULL,
  `kode_user` varchar(25) NOT NULL,
  `nama_user` text NOT NULL,
  `nama_lengkap` text NOT NULL,
  `departemen` text NOT NULL,
  `jobdesk` text NOT NULL,
  `alamat` text NOT NULL,
  `tgl_lahir` text NOT NULL,
  `username` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `akses_lv` int(2) NOT NULL,
  `last_login` datetime NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_users`
--

CREATE TABLE `tb_users` (
  `id` int(11) NOT NULL,
  `username` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `level` int(11) NOT NULL DEFAULT 1,
  `jobdesk_hrd` varchar(100) NOT NULL DEFAULT 'inputer_laporan',
  `nama_lngkp` varchar(255) NOT NULL,
  `nik` varchar(255) NOT NULL,
  `bagian` varchar(255) NOT NULL,
  `departement` varchar(255) NOT NULL,
  `jabatan` varchar(255) NOT NULL,
  `atasan` varchar(255) NOT NULL,
  `penilai` varchar(255) NOT NULL,
  `status_karyawan` enum('AKTIF','NONAKTIF') DEFAULT 'AKTIF',
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `user_kpi` tinyint(1) NOT NULL DEFAULT 0,
  `user_karismaerp` tinyint(1) NOT NULL DEFAULT 0,
  `default_redirect` varchar(180) DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `departemen_id` int(11) DEFAULT NULL,
  `faktur_prefix` varchar(4) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `jobdesk_id` int(11) DEFAULT NULL,
  `tim` int(11) DEFAULT 0,
  `wilayah` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_user_dashboard_access`
--

CREATE TABLE `tb_user_dashboard_access` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `menu_key` varchar(120) NOT NULL,
  `is_allowed` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1 = Diizinkan (Terbuka), 0 = Tidak Diizinkan (Terkunci / Gembok)',
  `can_view` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1 = Boleh melihat halaman/data',
  `can_create` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1 = Boleh membuat/menambah data',
  `can_edit` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1 = Boleh mengubah data',
  `can_delete` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1 = Boleh menghapus data',
  `updated_by` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_user_facility`
--

CREATE TABLE `tb_user_facility` (
  `id_user_facility` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `facility_key` varchar(120) NOT NULL,
  `facility_label` varchar(180) NOT NULL,
  `module_key` varchar(80) NOT NULL DEFAULT 'general',
  `facility_group` varchar(80) NOT NULL DEFAULT 'Umum',
  `is_allowed` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_user_level_mapping`
--

CREATE TABLE `tb_user_level_mapping` (
  `id_mapping` int(11) NOT NULL,
  `jabatan` varchar(50) NOT NULL,
  `level` int(11) NOT NULL COMMENT '1=Karyawan, 2=Koordinator, 3=Manager, 4=Kadep',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_whats`
--

CREATE TABLE `tb_whats` (
  `id_what` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_kpi` int(11) NOT NULL,
  `tipe_what` enum('A','B') DEFAULT 'A',
  `p_what` text NOT NULL,
  `bobot` double NOT NULL,
  `target_omset` decimal(15,2) DEFAULT 0.00,
  `hasil` text DEFAULT NULL,
  `nilai` double NOT NULL,
  `total` double NOT NULL,
  `is_edited` tinyint(1) DEFAULT 0,
  `edited_by` int(11) DEFAULT NULL,
  `edited_at` timestamp NULL DEFAULT NULL,
  `original_p_what` text DEFAULT NULL,
  `original_bobot` double DEFAULT NULL,
  `original_hasil` text DEFAULT NULL,
  `original_nilai` double DEFAULT NULL,
  `original_total` double DEFAULT NULL,
  `original_target_omset` decimal(15,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_wilayah`
--

CREATE TABLE `tb_wilayah` (
  `id` int(11) NOT NULL,
  `nama_wilayah` varchar(100) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('sales','sales_executive','approver1','approver2','approver3','approver4','approver5','approver6','viewer','piutang_manager') NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `cctv_tracking`
--
ALTER TABLE `cctv_tracking`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tgl` (`tgl`),
  ADD KEY `idx_lokasi` (`lokasi`),
  ADD KEY `idx_status` (`status`);

--
-- Indeks untuk tabel `hrdga_checklist_kendaraan`
--
ALTER TABLE `hrdga_checklist_kendaraan`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `hrdga_checklist_kendaraan_detail`
--
ALTER TABLE `hrdga_checklist_kendaraan_detail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `checklist_id` (`checklist_id`);

--
-- Indeks untuk tabel `hrdga_checkup_mekanik`
--
ALTER TABLE `hrdga_checkup_mekanik`
  ADD PRIMARY KEY (`id_ckup`);

--
-- Indeks untuk tabel `hrdga_checkup_mekanik_detail`
--
ALTER TABLE `hrdga_checkup_mekanik_detail`
  ADD PRIMARY KEY (`id_detail`);

--
-- Indeks untuk tabel `hrdga_checkup_mekanik_kategori`
--
ALTER TABLE `hrdga_checkup_mekanik_kategori`
  ADD PRIMARY KEY (`id_kategori`);

--
-- Indeks untuk tabel `hrdga_checkup_mekanik_kategori_detail`
--
ALTER TABLE `hrdga_checkup_mekanik_kategori_detail`
  ADD PRIMARY KEY (`id_detail_kat`);

--
-- Indeks untuk tabel `hrdga_checkup_mekanik_kategori_foto`
--
ALTER TABLE `hrdga_checkup_mekanik_kategori_foto`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ckup` (`id_ckup`),
  ADD KEY `idx_kategori` (`id_kategori`);

--
-- Indeks untuk tabel `hrdga_det_tracking_driver`
--
ALTER TABLE `hrdga_det_tracking_driver`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `hrdga_docsdig_access`
--
ALTER TABLE `hrdga_docsdig_access`
  ADD PRIMARY KEY (`username`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `hrdga_docsdig_audit`
--
ALTER TABLE `hrdga_docsdig_audit`
  ADD PRIMARY KEY (`id`),
  ADD KEY `hrdga_docsdig_audit_document` (`document_id`,`action`,`id`);

--
-- Indeks untuk tabel `hrdga_docsdig_documents`
--
ALTER TABLE `hrdga_docsdig_documents`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `storage_name` (`storage_name`),
  ADD KEY `hrdga_docsdig_category` (`category`),
  ADD KEY `hrdga_docsdig_expiry` (`expires_on`);

--
-- Indeks untuk tabel `hrdga_docsdig_reminder_reads`
--
ALTER TABLE `hrdga_docsdig_reminder_reads`
  ADD PRIMARY KEY (`document_id`,`user_id`),
  ADD KEY `hrdga_docsdig_read_user` (`user_id`);

--
-- Indeks untuk tabel `hrdga_driver_pending`
--
ALTER TABLE `hrdga_driver_pending`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `hrdga_expedisi`
--
ALTER TABLE `hrdga_expedisi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_expedisi_penerima` (`penerima_berkas_id`);

--
-- Indeks untuk tabel `hrdga_expedisi_penerimaan_riwayat`
--
ALTER TABLE `hrdga_expedisi_penerimaan_riwayat`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_riwayat_expedisi` (`expedisi_id`,`diterima_pada`);

--
-- Indeks untuk tabel `hrdga_gbrupload_cheklist`
--
ALTER TABLE `hrdga_gbrupload_cheklist`
  ADD PRIMARY KEY (`id_upload`);

--
-- Indeks untuk tabel `hrdga_issue`
--
ALTER TABLE `hrdga_issue`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `hrdga_karyawan_keluarmasuk`
--
ALTER TABLE `hrdga_karyawan_keluarmasuk`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `hrdga_lap_distribusi`
--
ALTER TABLE `hrdga_lap_distribusi`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `hrdga_login_log`
--
ALTER TABLE `hrdga_login_log`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `hrdga_op_driver`
--
ALTER TABLE `hrdga_op_driver`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `hrdga_op_helper`
--
ALTER TABLE `hrdga_op_helper`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `hrdga_op_plat`
--
ALTER TABLE `hrdga_op_plat`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `hrdga_order_tracking_driver`
--
ALTER TABLE `hrdga_order_tracking_driver`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `hrdga_service_truk`
--
ALTER TABLE `hrdga_service_truk`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `hrdga_sso_identity`
--
ALTER TABLE `hrdga_sso_identity`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_tb_sso_identity_provider_sub` (`provider`,`external_sub`),
  ADD UNIQUE KEY `uk_tb_sso_identity_provider_local` (`provider`,`local_auth_table`,`local_user_id`),
  ADD KEY `idx_tb_sso_identity_local_user` (`local_user_id`),
  ADD KEY `idx_tb_sso_identity_local_username` (`local_username`);

--
-- Indeks untuk tabel `hrdga_tamu`
--
ALTER TABLE `hrdga_tamu`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `hrdga_tamu_lby`
--
ALTER TABLE `hrdga_tamu_lby`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `hrdga_terima_paket`
--
ALTER TABLE `hrdga_terima_paket`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `hrdga_tmp_lap_distribusi`
--
ALTER TABLE `hrdga_tmp_lap_distribusi`
  ADD PRIMARY KEY (`id_lap_dis`);

--
-- Indeks untuk tabel `hrdga_users`
--
ALTER TABLE `hrdga_users`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `plafon_approvals`
--
ALTER TABLE `plafon_approvals`
  ADD PRIMARY KEY (`id`),
  ADD KEY `approvals_submission_id_foreign` (`submission_id`),
  ADD KEY `approvals_approver_id_foreign` (`approver_id`);

--
-- Indeks untuk tabel `plafon_customers`
--
ALTER TABLE `plafon_customers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `customers_kode_customer_unique` (`kode_customer`),
  ADD KEY `customers_sales_id_index` (`sales_id`),
  ADD KEY `customers_nama_sales_index` (`nama_sales`),
  ADD KEY `customers_nama_index` (`nama`),
  ADD KEY `customers_nama_kios_index` (`nama_kios`),
  ADD KEY `customers_status_index` (`status`),
  ADD KEY `customers_sales_id_status_index` (`sales_id`,`status`);

--
-- Indeks untuk tabel `plafon_submissions`
--
ALTER TABLE `plafon_submissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `submissions_kode_unique` (`kode`),
  ADD KEY `submissions_previous_submission_id_foreign` (`previous_submission_id`),
  ADD KEY `submissions_sales_id_index` (`sales_id`),
  ADD KEY `submissions_status_index` (`status`),
  ADD KEY `submissions_plafon_type_index` (`plafon_type`),
  ADD KEY `submissions_created_at_index` (`created_at`),
  ADD KEY `submissions_customer_id_index` (`customer_id`);

--
-- Indeks untuk tabel `plafon_users`
--
ALTER TABLE `plafon_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`);

--
-- Indeks untuk tabel `stockopname_manual_input`
--
ALTER TABLE `stockopname_manual_input`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_manual_opname_master` (`manual_master_id`),
  ADD KEY `idx_manual_opname_source` (`source_id`),
  ADD KEY `idx_manual_opname_barang` (`kode_barang`),
  ADD KEY `idx_manual_opname_source_type` (`input_source`);

--
-- Indeks untuk tabel `stockopname_master`
--
ALTER TABLE `stockopname_master`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_kdbarang` (`kode_barang`),
  ADD KEY `fk_nmbarang` (`nama_barang`(768)),
  ADD KEY `fk_expired_date` (`expired_date`(768)),
  ADD KEY `fk_lotbr` (`no_lot`(768));

--
-- Indeks untuk tabel `stockopname_master_box`
--
ALTER TABLE `stockopname_master_box`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_kdbarang` (`kode_barang`),
  ADD KEY `fk_nmbarang` (`nama_barang`(768)),
  ADD KEY `fk_expired_date` (`expired_date`(768)),
  ADD KEY `fk_lotbr` (`no_lot`(768));

--
-- Indeks untuk tabel `stockopname_master_item`
--
ALTER TABLE `stockopname_master_item`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_qrcode` (`qrcode`),
  ADD KEY `idx_kode_barang` (`kode_barang`),
  ADD KEY `idx_expired_lot` (`expired_date`,`no_lot`),
  ADD KEY `idx_stockopname_master_item_barcode` (`barcode`),
  ADD KEY `idx_stockopname_qrcode_status` (`qrcode_status`),
  ADD KEY `idx_stockopname_qrcode_retry` (`qrcode_status`,`qrcode_retry_flag`);

--
-- Indeks untuk tabel `stockopname_master_manual_item`
--
ALTER TABLE `stockopname_master_manual_item`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_manual_master_source` (`source_id`),
  ADD KEY `idx_manual_master_barang` (`kode_barang`),
  ADD KEY `idx_manual_master_status` (`status`);

--
-- Indeks untuk tabel `stockopname_opname`
--
ALTER TABLE `stockopname_opname`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_kode_barang` (`kode_barang`),
  ADD KEY `idx_expired_lot` (`expired_date`,`no_lot`),
  ADD KEY `idx_wilayah` (`wilayah`),
  ADD KEY `idx_input_by` (`input_by`);

--
-- Indeks untuk tabel `stockopname_opname_log`
--
ALTER TABLE `stockopname_opname_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_stockopname_opname_log_barang` (`kode_barang`),
  ADD KEY `idx_stockopname_opname_log_opname` (`opname_id`);

--
-- Indeks untuk tabel `stockopname_opname_manual`
--
ALTER TABLE `stockopname_opname_manual`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_manual_opname_master` (`manual_master_id`),
  ADD KEY `idx_manual_opname_source` (`source_id`),
  ADD KEY `idx_manual_opname_barang` (`kode_barang`);

--
-- Indeks untuk tabel `stockopname_pending`
--
ALTER TABLE `stockopname_pending`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pending_kd_do` (`kd_do`(100));

--
-- Indeks untuk tabel `stockopname_recyclebin_input`
--
ALTER TABLE `stockopname_recyclebin_input`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_recycle_source` (`source_id`),
  ADD KEY `idx_recycle_barang` (`kode_barang`),
  ADD KEY `idx_recycle_deleted_at` (`deleted_at`);

--
-- Indeks untuk tabel `tbar_archive`
--
ALTER TABLE `tbar_archive`
  ADD PRIMARY KEY (`id_archive`),
  ADD UNIQUE KEY `unique_archive` (`bulan`,`id_user`),
  ADD KEY `idx_user_status` (`id_user`);

--
-- Indeks untuk tabel `tbar_bobotkpi`
--
ALTER TABLE `tbar_bobotkpi`
  ADD PRIMARY KEY (`idbobotkpi`);

--
-- Indeks untuk tabel `tbar_hows`
--
ALTER TABLE `tbar_hows`
  ADD PRIMARY KEY (`id_how`),
  ADD KEY `wdbi_id_user_id_kpi_total_947d2744da97` (`id_user`,`id_kpi`,`total`);

--
-- Indeks untuk tabel `tbar_indikator_hows`
--
ALTER TABLE `tbar_indikator_hows`
  ADD PRIMARY KEY (`id_indikator`),
  ADD KEY `idx_id_how` (`id_how`),
  ADD KEY `idx_urutan` (`urutan`);

--
-- Indeks untuk tabel `tbar_indikator_whats`
--
ALTER TABLE `tbar_indikator_whats`
  ADD PRIMARY KEY (`id_indikator`),
  ADD KEY `id_what` (`id_what`);

--
-- Indeks untuk tabel `tbar_kpi`
--
ALTER TABLE `tbar_kpi`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tbar_sp_archive`
--
ALTER TABLE `tbar_sp_archive`
  ADD PRIMARY KEY (`id_sp_archive`),
  ADD KEY `id_archive` (`id_archive`),
  ADD KEY `id_user` (`id_user`);

--
-- Indeks untuk tabel `tbar_ss`
--
ALTER TABLE `tbar_ss`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tbar_ss_archive` (`id_ss_archive`),
  ADD KEY `idx_tbar_ss_user` (`id_user`);

--
-- Indeks untuk tabel `tbar_sspoin`
--
ALTER TABLE `tbar_sspoin`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tbar_sspoin_ss` (`id_tbar_ss`),
  ADD KEY `idx_tbar_sspoin_user` (`id_user`);

--
-- Indeks untuk tabel `tbar_ss_archive`
--
ALTER TABLE `tbar_ss_archive`
  ADD PRIMARY KEY (`id_ss_archive`),
  ADD UNIQUE KEY `unique_user_bulan_ss` (`id_user`,`bulan`),
  ADD KEY `idx_ss_archive_user` (`id_user`),
  ADD KEY `idx_ss_archive_bulan` (`bulan`);

--
-- Indeks untuk tabel `tbar_whats`
--
ALTER TABLE `tbar_whats`
  ADD PRIMARY KEY (`id_what`),
  ADD KEY `wdbi_id_user_id_kpi_total_947d2744da97` (`id_user`,`id_kpi`,`total`);

--
-- Indeks untuk tabel `tberp_bundling_assembly`
--
ALTER TABLE `tberp_bundling_assembly`
  ADD PRIMARY KEY (`id_assembly`),
  ADD UNIQUE KEY `idx_no_assembly` (`no_assembly`),
  ADD KEY `idx_assembly_request` (`id_request`),
  ADD KEY `idx_assembly_paket` (`kode_paket`);

--
-- Indeks untuk tabel `tberp_bundling_assembly_detail`
--
ALTER TABLE `tberp_bundling_assembly_detail`
  ADD PRIMARY KEY (`id_asm_detail`),
  ADD KEY `idx_asm_parent` (`id_assembly`),
  ADD KEY `idx_asm_komponen` (`kode_barang_komponen`);

--
-- Indeks untuk tabel `tberp_bundling_disassembly`
--
ALTER TABLE `tberp_bundling_disassembly`
  ADD PRIMARY KEY (`id_disassembly`),
  ADD UNIQUE KEY `idx_no_disassembly` (`no_disassembly`),
  ADD KEY `idx_dsb_paket` (`kode_paket`);

--
-- Indeks untuk tabel `tberp_bundling_disassembly_detail`
--
ALTER TABLE `tberp_bundling_disassembly_detail`
  ADD PRIMARY KEY (`id_dsb_detail`),
  ADD KEY `idx_dsb_parent` (`id_disassembly`),
  ADD KEY `idx_dsb_komponen` (`kode_barang_komponen`);

--
-- Indeks untuk tabel `tberp_bundling_formula`
--
ALTER TABLE `tberp_bundling_formula`
  ADD PRIMARY KEY (`id_formula`),
  ADD UNIQUE KEY `idx_kode_paket` (`kode_paket`);

--
-- Indeks untuk tabel `tberp_bundling_formula_detail`
--
ALTER TABLE `tberp_bundling_formula_detail`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `idx_formula_id` (`id_formula`),
  ADD KEY `idx_komponen` (`kode_barang_komponen`);

--
-- Indeks untuk tabel `tberp_bundling_request`
--
ALTER TABLE `tberp_bundling_request`
  ADD PRIMARY KEY (`id_request`),
  ADD UNIQUE KEY `idx_no_request` (`no_request`),
  ADD KEY `idx_kode_paket_req` (`kode_paket`),
  ADD KEY `idx_status_req` (`status`);

--
-- Indeks untuk tabel `tberp_bundling_request_detail`
--
ALTER TABLE `tberp_bundling_request_detail`
  ADD PRIMARY KEY (`id_req_detail`),
  ADD KEY `idx_request_id` (`id_request`),
  ADD KEY `idx_req_komponen` (`kode_barang_komponen`);

--
-- Indeks untuk tabel `tberp_stock_batch`
--
ALTER TABLE `tberp_stock_batch`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_batch` (`kd_barang`,`gudang_id`,`no_lot`,`expired_date`),
  ADD KEY `idx_sb_gudang_kd_lot_exp` (`gudang_id`,`kd_barang`,`no_lot`,`expired_date`),
  ADD KEY `idx_sb_kd_barang` (`kd_barang`);

--
-- Indeks untuk tabel `tberp_stock_ledger`
--
ALTER TABLE `tberp_stock_ledger`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tbhrd_environment_issues`
--
ALTER TABLE `tbhrd_environment_issues`
  ADD PRIMARY KEY (`id`),
  ADD KEY `location_id` (`location_id`),
  ADD KEY `rating_id` (`rating_id`),
  ADD KEY `status_id` (`status_id`),
  ADD KEY `idx_tbhrd_environment_issues_star_rating` (`star_rating`);

--
-- Indeks untuk tabel `tbhrd_issue_evidences`
--
ALTER TABLE `tbhrd_issue_evidences`
  ADD PRIMARY KEY (`id`),
  ADD KEY `issue_id` (`issue_id`);

--
-- Indeks untuk tabel `tbhrd_issue_logs`
--
ALTER TABLE `tbhrd_issue_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `issue_id` (`issue_id`),
  ADD KEY `status_id` (`status_id`);

--
-- Indeks untuk tabel `tbhrd_issue_rating`
--
ALTER TABLE `tbhrd_issue_rating`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tbhrd_issue_status`
--
ALTER TABLE `tbhrd_issue_status`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tbhrd_lokasi`
--
ALTER TABLE `tbhrd_lokasi`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indeks untuk tabel `tbhrd_nilai_lingkungan`
--
ALTER TABLE `tbhrd_nilai_lingkungan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tbhrd_nilai_lingkungan_location` (`location_id`),
  ADD KEY `idx_tbhrd_nilai_lingkungan_rating` (`rating_id`),
  ADD KEY `idx_tbhrd_nilai_lingkungan_status` (`status_id`),
  ADD KEY `idx_tbhrd_nilai_lingkungan_star` (`star_rating`),
  ADD KEY `idx_tbhrd_nilai_lingkungan_report_datetime` (`report_datetime`);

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
-- Indeks untuk tabel `tbkeu_akun_karismaerp_ref`
--
ALTER TABLE `tbkeu_akun_karismaerp_ref`
  ADD PRIMARY KEY (`id_ref`),
  ADD UNIQUE KEY `uk_tbkeu_akun_karismaerp_kiraan` (`kode_kiraan`),
  ADD KEY `idx_tbkeu_akun_karismaerp_akun` (`id_akun`),
  ADD KEY `idx_tbkeu_akun_karismaerp_sub` (`id_sub_klasifikasi`),
  ADD KEY `idx_tbkeu_akun_karismaerp_batch` (`id_batch`);

--
-- Indeks untuk tabel `tbkeu_closing_balance_account`
--
ALTER TABLE `tbkeu_closing_balance_account`
  ADD PRIMARY KEY (`id_closing_balance`),
  ADD UNIQUE KEY `uk_closing_account` (`id_closing`,`id_akun`),
  ADD KEY `idx_closing_balance_akun` (`id_akun`);

--
-- Indeks untuk tabel `tbkeu_closing_config`
--
ALTER TABLE `tbkeu_closing_config`
  ADD PRIMARY KEY (`id_config`),
  ADD UNIQUE KEY `uk_closing_config_key` (`config_key`),
  ADD KEY `idx_closing_config_akun` (`id_akun`);

--
-- Indeks untuk tabel `tbkeu_closing_period`
--
ALTER TABLE `tbkeu_closing_period`
  ADD PRIMARY KEY (`id_closing`),
  ADD UNIQUE KEY `uk_closing_version` (`id_periode`,`closing_type`,`closing_version`),
  ADD KEY `idx_closing_status` (`status`),
  ADD KEY `idx_closing_jurnal` (`id_jurnal_penutup`);

--
-- Indeks untuk tabel `tbkeu_closing_validation_detail`
--
ALTER TABLE `tbkeu_closing_validation_detail`
  ADD PRIMARY KEY (`id_validation_detail`),
  ADD UNIQUE KEY `uk_validation_rule` (`id_validation_run`,`rule_code`);

--
-- Indeks untuk tabel `tbkeu_closing_validation_run`
--
ALTER TABLE `tbkeu_closing_validation_run`
  ADD PRIMARY KEY (`id_validation_run`),
  ADD UNIQUE KEY `uk_validation_run` (`id_closing`,`run_number`);

--
-- Indeks untuk tabel `tbkeu_dummy_source`
--
ALTER TABLE `tbkeu_dummy_source`
  ADD PRIMARY KEY (`id_dummy`),
  ADD UNIQUE KEY `uk_tbkeu_dummy_source_no` (`source_no`);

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
-- Indeks untuk tabel `tbkeu_jurnal_log`
--
ALTER TABLE `tbkeu_jurnal_log`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `idx_tbkeu_jurnal_log_jurnal` (`id_jurnal`),
  ADD KEY `idx_tbkeu_jurnal_log_action` (`action`);

--
-- Indeks untuk tabel `tbkeu_karismaerp_import_batch`
--
ALTER TABLE `tbkeu_karismaerp_import_batch`
  ADD PRIMARY KEY (`id_batch`),
  ADD UNIQUE KEY `uk_tbkeu_karismaerp_batch_code` (`batch_code`);

--
-- Indeks untuk tabel `tbkeu_karismaerp_kelompok_jurnal`
--
ALTER TABLE `tbkeu_karismaerp_kelompok_jurnal`
  ADD PRIMARY KEY (`id_kelompok_karismaerp`),
  ADD UNIQUE KEY `uk_tbkeu_karismaerp_kelompok_no` (`no_kelompok`),
  ADD KEY `idx_tbkeu_karismaerp_kelompok_kode` (`kode_kelompok`),
  ADD KEY `idx_tbkeu_karismaerp_kelompok_batch` (`id_batch`);

--
-- Indeks untuk tabel `tbkeu_kasir_pilihan`
--
ALTER TABLE `tbkeu_kasir_pilihan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nama_pilihan` (`nama_pilihan`);

--
-- Indeks untuk tabel `tbkeu_kasir_saldo`
--
ALTER TABLE `tbkeu_kasir_saldo`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tbkeu_kas_keluar`
--
ALTER TABLE `tbkeu_kas_keluar`
  ADD PRIMARY KEY (`id_kas_keluar`),
  ADD UNIQUE KEY `no_referensi` (`no_referensi`);

--
-- Indeks untuk tabel `tbkeu_kas_keluar_detail`
--
ALTER TABLE `tbkeu_kas_keluar_detail`
  ADD PRIMARY KEY (`id_kas_keluar_detail`),
  ADD KEY `id_kas_keluar` (`id_kas_keluar`);

--
-- Indeks untuk tabel `tbkeu_kas_masuk`
--
ALTER TABLE `tbkeu_kas_masuk`
  ADD PRIMARY KEY (`id_kas_masuk`),
  ADD UNIQUE KEY `no_referensi` (`no_referensi`);

--
-- Indeks untuk tabel `tbkeu_kas_masuk_detail`
--
ALTER TABLE `tbkeu_kas_masuk_detail`
  ADD PRIMARY KEY (`id_kas_masuk_detail`),
  ADD KEY `id_kas_masuk` (`id_kas_masuk`);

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
-- Indeks untuk tabel `tbkeu_mapping_akun`
--
ALTER TABLE `tbkeu_mapping_akun`
  ADD PRIMARY KEY (`id_mapping`),
  ADD UNIQUE KEY `uk_tbkeu_mapping_rule_scope` (`source_module`,`source_type`,`scope_type`,`scope_key`,`posting_event`,`account_role`,`entry_side`),
  ADD KEY `idx_tbkeu_mapping_lookup` (`posting_event`,`account_role`,`entry_side`,`is_active`),
  ADD KEY `idx_tbkeu_mapping_akun` (`id_akun`),
  ADD KEY `idx_tbkeu_mapping_scope` (`scope_type`,`scope_key`,`posting_event`,`is_active`);

--
-- Indeks untuk tabel `tbkeu_nomor_dokumen`
--
ALTER TABLE `tbkeu_nomor_dokumen`
  ADD PRIMARY KEY (`id_nomor`),
  ADD UNIQUE KEY `uk_tbkeu_nomor_dokumen` (`kode_jenis_jurnal`,`periode_yyyymm`);

--
-- Indeks untuk tabel `tbkeu_pembayaran`
--
ALTER TABLE `tbkeu_pembayaran`
  ADD PRIMARY KEY (`id_pembayaran`),
  ADD UNIQUE KEY `uk_tbkeu_pembayaran_nomor` (`nomor_pembayaran`),
  ADD KEY `idx_tbkeu_pembayaran_type_status` (`payment_type`,`status`,`tanggal_pembayaran`),
  ADD KEY `idx_tbkeu_pembayaran_source` (`source_module`,`source_type`,`source_id`),
  ADD KEY `idx_tbkeu_pembayaran_jurnal` (`id_jurnal`);

--
-- Indeks untuk tabel `tbkeu_pembayaran_alokasi`
--
ALTER TABLE `tbkeu_pembayaran_alokasi`
  ADD PRIMARY KEY (`id_alokasi`),
  ADD UNIQUE KEY `uk_tbkeu_payment_alloc_line` (`id_pembayaran`,`nomor_baris`),
  ADD KEY `idx_tbkeu_payment_alloc_invoice` (`invoice_source_module`,`invoice_source_type`,`invoice_source_id`,`invoice_no`);

--
-- Indeks untuk tabel `tbkeu_pembayaran_faktur`
--
ALTER TABLE `tbkeu_pembayaran_faktur`
  ADD PRIMARY KEY (`id_pembayaran`),
  ADD KEY `id_faktur` (`id_faktur`),
  ADD KEY `no_faktur` (`no_faktur`),
  ADD KEY `idx_no_faktur_konsinyasi` (`no_faktur_konsinyasi`);

--
-- Indeks untuk tabel `tbkeu_penyesuaian_barang`
--
ALTER TABLE `tbkeu_penyesuaian_barang`
  ADD PRIMARY KEY (`id_penyesuaian`),
  ADD KEY `idx_tanggal` (`tanggal`),
  ADD KEY `idx_status` (`status`);

--
-- Indeks untuk tabel `tbkeu_penyesuaian_barang_detail`
--
ALTER TABLE `tbkeu_penyesuaian_barang_detail`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `idx_penyesuaian` (`id_penyesuaian`);

--
-- Indeks untuk tabel `tbkeu_periode_fiskal`
--
ALTER TABLE `tbkeu_periode_fiskal`
  ADD PRIMARY KEY (`id_periode`),
  ADD UNIQUE KEY `uk_tbkeu_periode_kode` (`kode_periode`),
  ADD KEY `idx_tbkeu_periode_tanggal` (`tanggal_mulai`,`tanggal_selesai`),
  ADD KEY `idx_tbkeu_periode_status` (`status`,`is_active`);

--
-- Indeks untuk tabel `tbkeu_periode_fiskal_log`
--
ALTER TABLE `tbkeu_periode_fiskal_log`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `idx_tbkeu_periode_log_periode` (`id_periode`),
  ADD KEY `idx_tbkeu_periode_log_action` (`action`,`approval_at`);

--
-- Indeks untuk tabel `tbkeu_posting_exception`
--
ALTER TABLE `tbkeu_posting_exception`
  ADD PRIMARY KEY (`id_exception`),
  ADD KEY `idx_tbkeu_exception_status` (`status`,`created_at`),
  ADD KEY `idx_tbkeu_exception_source` (`source_module`,`source_type`,`source_id`,`posting_event`),
  ADD KEY `idx_tbkeu_exception_jurnal` (`id_jurnal`);

--
-- Indeks untuk tabel `tbkeu_reopen_approval_log`
--
ALTER TABLE `tbkeu_reopen_approval_log`
  ADD PRIMARY KEY (`id_approval_log`),
  ADD KEY `idx_reopen_approval` (`id_reopen`,`decision_at`);

--
-- Indeks untuk tabel `tbkeu_reopen_request`
--
ALTER TABLE `tbkeu_reopen_request`
  ADD PRIMARY KEY (`id_reopen`),
  ADD KEY `idx_reopen_period_status` (`id_periode`,`status`),
  ADD KEY `fk_reopen_closing` (`id_closing`);

--
-- Indeks untuk tabel `tbkeu_report_rule_akun`
--
ALTER TABLE `tbkeu_report_rule_akun`
  ADD PRIMARY KEY (`id_rule`),
  ADD UNIQUE KEY `uk_tbkeu_report_rule_statement_code` (`statement_type`,`kode_rekening_normalized`),
  ADD KEY `idx_tbkeu_report_rule_code` (`kode_rekening_normalized`),
  ADD KEY `idx_tbkeu_report_rule_statement_order` (`statement_type`,`urutan`),
  ADD KEY `idx_tbkeu_report_rule_batch` (`id_batch`),
  ADD KEY `fk_tbkeu_report_rule_akun` (`id_akun`);

--
-- Indeks untuk tabel `tbkeu_saldo_awal_akun`
--
ALTER TABLE `tbkeu_saldo_awal_akun`
  ADD PRIMARY KEY (`id_saldo_awal`),
  ADD UNIQUE KEY `uk_tbkeu_saldo_awal` (`id_akun`,`tanggal_saldo`);

--
-- Indeks untuk tabel `tbkeu_saldo_normal`
--
ALTER TABLE `tbkeu_saldo_normal`
  ADD PRIMARY KEY (`kode_saldo`);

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
-- Indeks untuk tabel `tbkeu_tipe_kontrol`
--
ALTER TABLE `tbkeu_tipe_kontrol`
  ADD PRIMARY KEY (`kode_tipe_kontrol`);

--
-- Indeks untuk tabel `tbkeu_transaksi_kasir`
--
ALTER TABLE `tbkeu_transaksi_kasir`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tanggal` (`tanggal`),
  ADD KEY `jenis_transaksi` (`jenis_transaksi`),
  ADD KEY `id_user` (`id_user`);

--
-- Indeks untuk tabel `tbkmt_dca`
--
ALTER TABLE `tbkmt_dca`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_dca_status_verifikasi` (`status_verifikasi`);

--
-- Indeks untuk tabel `tbkmt_dca_detail`
--
ALTER TABLE `tbkmt_dca_detail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_detail_dca` (`id_dca`);

--
-- Indeks untuk tabel `tbkmt_dca_kegiatan`
--
ALTER TABLE `tbkmt_dca_kegiatan`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tbkmt_dca_verifikasi_log`
--
ALTER TABLE `tbkmt_dca_verifikasi_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_log_id_dca` (`id_dca`);

--
-- Indeks untuk tabel `tbkmt_gaji`
--
ALTER TABLE `tbkmt_gaji`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tbkmt_omset`
--
ALTER TABLE `tbkmt_omset`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_omset_wilayah` (`id_wilayah`);

--
-- Indeks untuk tabel `tbkmt_operasional`
--
ALTER TABLE `tbkmt_operasional`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_operasional_status` (`status_verifikasi`);

--
-- Indeks untuk tabel `tbkmt_operasional_verifikasi_log`
--
ALTER TABLE `tbkmt_operasional_verifikasi_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_log_id_op` (`id_operasional`);

--
-- Indeks untuk tabel `tbkmt_others`
--
ALTER TABLE `tbkmt_others`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tbkmt_promo_material`
--
ALTER TABLE `tbkmt_promo_material`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tbkmt_retur`
--
ALTER TABLE `tbkmt_retur`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tbkmt_wilayah`
--
ALTER TABLE `tbkmt_wilayah`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tblpb_faktur_pajak`
--
ALTER TABLE `tblpb_faktur_pajak`
  ADD PRIMARY KEY (`id_faktur_pajak`),
  ADD KEY `idx_fp_lpb` (`id_lpb`);

--
-- Indeks untuk tabel `tbpo_akun_tr`
--
ALTER TABLE `tbpo_akun_tr`
  ADD PRIMARY KEY (`id_akun`);

--
-- Indeks untuk tabel `tbpo_barang`
--
ALTER TABLE `tbpo_barang`
  ADD PRIMARY KEY (`id_barang`),
  ADD KEY `idx_kode_barang` (`kode_barang`),
  ADD KEY `idx_kd_suplier` (`kd_suplier`),
  ADD KEY `idx_tbpo_barang_kode` (`kode_barang`),
  ADD KEY `idx_tbpo_barang_nama` (`nama_barang`(100));

--
-- Indeks untuk tabel `tbpo_barang_akun`
--
ALTER TABLE `tbpo_barang_akun`
  ADD PRIMARY KEY (`kode_barang`);

--
-- Indeks untuk tabel `tbpo_barang_nk`
--
ALTER TABLE `tbpo_barang_nk`
  ADD PRIMARY KEY (`id_brg_nk`),
  ADD KEY `idx_barang_nk_kd_barang` (`kd_barang`),
  ADD KEY `idx_barang_nk_kd_lokasi` (`kd_lokasi`);

--
-- Indeks untuk tabel `tbpo_barang_nk_lokasi`
--
ALTER TABLE `tbpo_barang_nk_lokasi`
  ADD PRIMARY KEY (`id_lokasi`);

--
-- Indeks untuk tabel `tbpo_barang_packaging`
--
ALTER TABLE `tbpo_barang_packaging`
  ADD PRIMARY KEY (`id_packaging`);

--
-- Indeks untuk tabel `tbpo_detail_po`
--
ALTER TABLE `tbpo_detail_po`
  ADD PRIMARY KEY (`id_det_po`);

--
-- Indeks untuk tabel `tbpo_detail_po_nk`
--
ALTER TABLE `tbpo_detail_po_nk`
  ADD PRIMARY KEY (`id_det_po_nk`);

--
-- Indeks untuk tabel `tbpo_detail_req`
--
ALTER TABLE `tbpo_detail_req`
  ADD PRIMARY KEY (`id_det_po_nk`);

--
-- Indeks untuk tabel `tbpo_diskon`
--
ALTER TABLE `tbpo_diskon`
  ADD PRIMARY KEY (`id_diskon`);

--
-- Indeks untuk tabel `tbpo_diskon_merk`
--
ALTER TABLE `tbpo_diskon_merk`
  ADD PRIMARY KEY (`id_diskon`),
  ADD KEY `idx_merk_barang` (`merk_barang`),
  ADD KEY `idx_no_po` (`no_po`);

--
-- Indeks untuk tabel `tbpo_file_bukti_beli`
--
ALTER TABLE `tbpo_file_bukti_beli`
  ADD PRIMARY KEY (`id_fk_bukti`);

--
-- Indeks untuk tabel `tbpo_file_nk`
--
ALTER TABLE `tbpo_file_nk`
  ADD PRIMARY KEY (`id_file_nk`);

--
-- Indeks untuk tabel `tbpo_formula`
--
ALTER TABLE `tbpo_formula`
  ADD PRIMARY KEY (`id_formula`),
  ADD UNIQUE KEY `kode_formula` (`kode_formula`);

--
-- Indeks untuk tabel `tbpo_formula_result`
--
ALTER TABLE `tbpo_formula_result`
  ADD PRIMARY KEY (`id_result`),
  ADD KEY `id_formula` (`id_formula`);

--
-- Indeks untuk tabel `tbpo_formula_variable`
--
ALTER TABLE `tbpo_formula_variable`
  ADD PRIMARY KEY (`id_variable`),
  ADD KEY `id_formula` (`id_formula`);

--
-- Indeks untuk tabel `tbpo_generateqrcode`
--
ALTER TABLE `tbpo_generateqrcode`
  ADD PRIMARY KEY (`id_gqrcode`);

--
-- Indeks untuk tabel `tbpo_generate_kd`
--
ALTER TABLE `tbpo_generate_kd`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tbpo_generate_kd_ponk`
--
ALTER TABLE `tbpo_generate_kd_ponk`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tbpo_kat_br`
--
ALTER TABLE `tbpo_kat_br`
  ADD PRIMARY KEY (`id_kat_br`);

--
-- Indeks untuk tabel `tbpo_notetemplate`
--
ALTER TABLE `tbpo_notetemplate`
  ADD PRIMARY KEY (`id_nt_template`);

--
-- Indeks untuk tabel `tbpo_note_barang`
--
ALTER TABLE `tbpo_note_barang`
  ADD PRIMARY KEY (`id_nt_barang`);

--
-- Indeks untuk tabel `tbpo_note_direktur`
--
ALTER TABLE `tbpo_note_direktur`
  ADD PRIMARY KEY (`id_note`);

--
-- Indeks untuk tabel `tbpo_note_pembelian`
--
ALTER TABLE `tbpo_note_pembelian`
  ADD PRIMARY KEY (`id_nt_pembelian`);

--
-- Indeks untuk tabel `tbpo_nt_tmp_pembelian`
--
ALTER TABLE `tbpo_nt_tmp_pembelian`
  ADD PRIMARY KEY (`id_tmp_nt_pembelian`);

--
-- Indeks untuk tabel `tbpo_po`
--
ALTER TABLE `tbpo_po`
  ADD PRIMARY KEY (`id_po`);

--
-- Indeks untuk tabel `tbpo_po_nk`
--
ALTER TABLE `tbpo_po_nk`
  ADD PRIMARY KEY (`id_po_nk`);

--
-- Indeks untuk tabel `tbpo_ratings`
--
ALTER TABLE `tbpo_ratings`
  ADD PRIMARY KEY (`id_rating`);

--
-- Indeks untuk tabel `tbpo_realisasi_detail_po_nk`
--
ALTER TABLE `tbpo_realisasi_detail_po_nk`
  ADD PRIMARY KEY (`id_realisasi_detail`),
  ADD UNIQUE KEY `uq_realisasi_detail_po_nk` (`id_det_po_nk`),
  ADD KEY `idx_realisasi_detail_kd_po_nk` (`kd_po_nk`),
  ADD KEY `idx_realisasi_detail_status_approval` (`status_approval_harga`);

--
-- Indeks untuk tabel `tbpo_realisasi_harganyata_log`
--
ALTER TABLE `tbpo_realisasi_harganyata_log`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `idx_log_realisasi_po_nk` (`kd_po_nk`),
  ADD KEY `idx_log_realisasi_detail` (`id_det_po_nk`);

--
-- Indeks untuk tabel `tbpo_realisasi_po_nk`
--
ALTER TABLE `tbpo_realisasi_po_nk`
  ADD PRIMARY KEY (`id_realisasi_po`),
  ADD UNIQUE KEY `uq_realisasi_po_nk` (`kd_po_nk`);

--
-- Indeks untuk tabel `tbpo_req_masterbarang`
--
ALTER TABLE `tbpo_req_masterbarang`
  ADD PRIMARY KEY (`id_reqmbarang`);

--
-- Indeks untuk tabel `tbpo_req_nk`
--
ALTER TABLE `tbpo_req_nk`
  ADD PRIMARY KEY (`id_po_nk`);

--
-- Indeks untuk tabel `tbpo_satuan`
--
ALTER TABLE `tbpo_satuan`
  ADD PRIMARY KEY (`id_satuan`);

--
-- Indeks untuk tabel `tbpo_set_note`
--
ALTER TABLE `tbpo_set_note`
  ADD PRIMARY KEY (`id_set_note`);

--
-- Indeks untuk tabel `tbpo_set_tax`
--
ALTER TABLE `tbpo_set_tax`
  ADD PRIMARY KEY (`id_tax`);

--
-- Indeks untuk tabel `tbpo_sosialisasi`
--
ALTER TABLE `tbpo_sosialisasi`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tbpo_suplier`
--
ALTER TABLE `tbpo_suplier`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tbpo_suplier_bck`
--
ALTER TABLE `tbpo_suplier_bck`
  ADD PRIMARY KEY (`id_suplier`);

--
-- Indeks untuk tabel `tbpo_tmp_diskon`
--
ALTER TABLE `tbpo_tmp_diskon`
  ADD PRIMARY KEY (`id_tmp_diskon`);

--
-- Indeks untuk tabel `tbpo_tmp_item`
--
ALTER TABLE `tbpo_tmp_item`
  ADD PRIMARY KEY (`id_tmp`);

--
-- Indeks untuk tabel `tbpo_tmp_item_nk`
--
ALTER TABLE `tbpo_tmp_item_nk`
  ADD PRIMARY KEY (`id_tmp_nk`);

--
-- Indeks untuk tabel `tbpo_tmp_note_barang`
--
ALTER TABLE `tbpo_tmp_note_barang`
  ADD PRIMARY KEY (`id_nt_tmp_barang`);

--
-- Indeks untuk tabel `tbpo_tmp_tax`
--
ALTER TABLE `tbpo_tmp_tax`
  ADD PRIMARY KEY (`id_tmp_tax`);

--
-- Indeks untuk tabel `tbpo_tracking_po`
--
ALTER TABLE `tbpo_tracking_po`
  ADD PRIMARY KEY (`id_po_tracking`);

--
-- Indeks untuk tabel `tbpo_transaksi`
--
ALTER TABLE `tbpo_transaksi`
  ADD PRIMARY KEY (`id_transnk`),
  ADD KEY `idx_transaksi_barang_akun` (`kd_barang`,`kd_akun`),
  ADD KEY `idx_transaksi_barang_tanggal` (`kd_barang`,`tgl_transaksi`(10));

--
-- Indeks untuk tabel `tbpo_transaksi_tmp`
--
ALTER TABLE `tbpo_transaksi_tmp`
  ADD PRIMARY KEY (`id_transnk`);

--
-- Indeks untuk tabel `tbpo_transaksi_trashbin`
--
ALTER TABLE `tbpo_transaksi_trashbin`
  ADD PRIMARY KEY (`id_trashbin`);

--
-- Indeks untuk tabel `tbpo_user`
--
ALTER TABLE `tbpo_user`
  ADD PRIMARY KEY (`id_user`);

--
-- Indeks untuk tabel `tbq_module`
--
ALTER TABLE `tbq_module`
  ADD PRIMARY KEY (`id_qmodule`);

--
-- Indeks untuk tabel `tbq_nilaim`
--
ALTER TABLE `tbq_nilaim`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tbq_review_pic`
--
ALTER TABLE `tbq_review_pic`
  ADD PRIMARY KEY (`id_review`);

--
-- Indeks untuk tabel `tbq_review_q`
--
ALTER TABLE `tbq_review_q`
  ADD PRIMARY KEY (`id_reviewq`);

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
-- Indeks untuk tabel `tbsim_bobotkpi`
--
ALTER TABLE `tbsim_bobotkpi`
  ADD PRIMARY KEY (`idbobotkpi`);

--
-- Indeks untuk tabel `tbsim_hows`
--
ALTER TABLE `tbsim_hows`
  ADD PRIMARY KEY (`id_how`),
  ADD KEY `wdbi_id_user_id_kpi_total_947d2744da97` (`id_user`,`id_kpi`,`total`);

--
-- Indeks untuk tabel `tbsim_indikator_hows`
--
ALTER TABLE `tbsim_indikator_hows`
  ADD PRIMARY KEY (`id_indikator`),
  ADD KEY `idx_id_how` (`id_how`),
  ADD KEY `idx_urutan` (`urutan`);

--
-- Indeks untuk tabel `tbsim_indikator_whats`
--
ALTER TABLE `tbsim_indikator_whats`
  ADD PRIMARY KEY (`id_indikator`),
  ADD KEY `fk_indikator_whats` (`id_what`);

--
-- Indeks untuk tabel `tbsim_kpi`
--
ALTER TABLE `tbsim_kpi`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tbsim_whats`
--
ALTER TABLE `tbsim_whats`
  ADD PRIMARY KEY (`id_what`),
  ADD KEY `wdbi_id_user_id_kpi_total_947d2744da97` (`id_user`,`id_kpi`,`total`);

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
-- Indeks untuk tabel `tbso_cancel_so_request`
--
ALTER TABLE `tbso_cancel_so_request`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_id_so` (`id_so`),
  ADD KEY `idx_status` (`status`);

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
-- Indeks untuk tabel `tbso_return_to_sales_request`
--
ALTER TABLE `tbso_return_to_sales_request`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_return_so` (`id_so`),
  ADD KEY `idx_return_status` (`status`),
  ADD KEY `idx_return_sales` (`sales_username`);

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
  ADD KEY `idx_sod_barang` (`kd_barang`);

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
-- Indeks untuk tabel `tb_akses_level`
--
ALTER TABLE `tb_akses_level`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_akses_menu`
--
ALTER TABLE `tb_akses_menu`
  ADD PRIMARY KEY (`id`),
  ADD KEY `akses_lv_id` (`akses_lv_id`),
  ADD KEY `menu_id` (`menu_id`);

--
-- Indeks untuk tabel `tb_auth`
--
ALTER TABLE `tb_auth`
  ADD PRIMARY KEY (`id_auth`);

--
-- Indeks untuk tabel `tb_barangv2`
--
ALTER TABLE `tb_barangv2`
  ADD PRIMARY KEY (`id_barang`),
  ADD KEY `kode_barang` (`kode_barang`),
  ADD KEY `nama_barang` (`nama_barang`(768)),
  ADD KEY `nama_suplier` (`nama_suplier`(768)),
  ADD KEY `produk_fokus` (`produk_fokus`);

--
-- Indeks untuk tabel `tb_barang_hpp_average`
--
ALTER TABLE `tb_barang_hpp_average`
  ADD PRIMARY KEY (`id_hpp`),
  ADD UNIQUE KEY `uk_kd_barang` (`kd_barang`),
  ADD KEY `idx_last_updated` (`last_updated_at`);

--
-- Indeks untuk tabel `tb_bobotkpi`
--
ALTER TABLE `tb_bobotkpi`
  ADD PRIMARY KEY (`idbobotkpi`);

--
-- Indeks untuk tabel `tb_bongkaran`
--
ALTER TABLE `tb_bongkaran`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_kode_bongkar` (`kode_bongkar`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_is_archived` (`is_archived`);

--
-- Indeks untuk tabel `tb_bongkaran_checker`
--
ALTER TABLE `tb_bongkaran_checker`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_id_bongkaran` (`id_bongkaran`),
  ADD KEY `idx_nik_checker` (`nik_checker`);

--
-- Indeks untuk tabel `tb_checker_master`
--
ALTER TABLE `tb_checker_master`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nik` (`nik`);

--
-- Indeks untuk tabel `tb_checklist_kendaraan`
--
ALTER TABLE `tb_checklist_kendaraan`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_checklist_kendaraan_detail`
--
ALTER TABLE `tb_checklist_kendaraan_detail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `checklist_id` (`checklist_id`);

--
-- Indeks untuk tabel `tb_checkup_mekanik_kategori`
--
ALTER TABLE `tb_checkup_mekanik_kategori`
  ADD PRIMARY KEY (`id_kategori`);

--
-- Indeks untuk tabel `tb_checkup_mekanik_kategori_detail`
--
ALTER TABLE `tb_checkup_mekanik_kategori_detail`
  ADD PRIMARY KEY (`id_detail_kat`);

--
-- Indeks untuk tabel `tb_checkup_mekanik_kategori_foto`
--
ALTER TABLE `tb_checkup_mekanik_kategori_foto`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ckup` (`id_ckup`),
  ADD KEY `idx_kategori` (`id_kategori`);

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
-- Indeks untuk tabel `tb_customer_list_undian`
--
ALTER TABLE `tb_customer_list_undian`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_dashboard_section_menus`
--
ALTER TABLE `tb_dashboard_section_menus`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_section_menu` (`section_key`,`menu_key`),
  ADD KEY `idx_section_key` (`section_key`);

--
-- Indeks untuk tabel `tb_delivery_trip`
--
ALTER TABLE `tb_delivery_trip`
  ADD PRIMARY KEY (`id_trip`),
  ADD UNIQUE KEY `uk_delivery_trip_code` (`kode_trip`),
  ADD KEY `idx_delivery_trip_route_status` (`kd_rute`,`status`),
  ADD KEY `idx_delivery_trip_date` (`tgl_pengiriman`);

--
-- Indeks untuk tabel `tb_departemen`
--
ALTER TABLE `tb_departemen`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_detail_do`
--
ALTER TABLE `tb_detail_do`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_customer` (`kd_customer`),
  ADD KEY `fk_faktur` (`kd_faktur`),
  ADD KEY `kd_barang` (`kd_barang`),
  ADD KEY `fk_do` (`kd_do`),
  ADD KEY `idx_detail_faktur` (`kd_faktur`);

--
-- Indeks untuk tabel `tb_detail_mutasi`
--
ALTER TABLE `tb_detail_mutasi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_mutasi_out` (`gdg_asal`,`kode_barang`,`exp_date`(30)),
  ADD KEY `idx_mutasi_in` (`gdg_mutasi`,`kode_barang`,`exp_date`(30),`kode_barang_zahir`) USING BTREE;

--
-- Indeks untuk tabel `tb_detail_retur_barang`
--
ALTER TABLE `tb_detail_retur_barang`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_det_tracking_driver`
--
ALTER TABLE `tb_det_tracking_driver`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_do`
--
ALTER TABLE `tb_do`
  ADD PRIMARY KEY (`id`),
  ADD KEY `kd_do` (`kd_do`);

--
-- Indeks untuk tabel `tb_editlog_faktur`
--
ALTER TABLE `tb_editlog_faktur`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_eviden`
--
ALTER TABLE `tb_eviden`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_eviden_backup`
--
ALTER TABLE `tb_eviden_backup`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_expedisi`
--
ALTER TABLE `tb_expedisi`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_faktur_print_template`
--
ALTER TABLE `tb_faktur_print_template`
  ADD PRIMARY KEY (`id_template`),
  ADD UNIQUE KEY `uniq_kode_template` (`kode_template`);

--
-- Indeks untuk tabel `tb_feedback`
--
ALTER TABLE `tb_feedback`
  ADD PRIMARY KEY (`id_feedback`),
  ADD KEY `id_user_pemberi` (`id_user_pemberi`),
  ADD KEY `id_user_penerima` (`id_user_penerima`),
  ADD KEY `bulan` (`bulan`);

--
-- Indeks untuk tabel `tb_gbrupload_cheklist`
--
ALTER TABLE `tb_gbrupload_cheklist`
  ADD PRIMARY KEY (`id_upload`);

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
-- Indeks untuk tabel `tb_hows`
--
ALTER TABLE `tb_hows`
  ADD PRIMARY KEY (`id_how`),
  ADD KEY `wdbi_id_user_id_kpi_total_947d2744da97` (`id_user`,`id_kpi`,`total`);

--
-- Indeks untuk tabel `tb_ics`
--
ALTER TABLE `tb_ics`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_nmbarang` (`nama_barang`(255)),
  ADD KEY `kd_system` (`kd_system`);

--
-- Indeks untuk tabel `tb_ics_do`
--
ALTER TABLE `tb_ics_do`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_kd_faktur_do` (`kd_faktur`),
  ADD KEY `fk_nama_barang_do` (`nama_barang`(255)),
  ADD KEY `fk_exp_date_do` (`exp_date`(255));

--
-- Indeks untuk tabel `tb_ics_opname`
--
ALTER TABLE `tb_ics_opname`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_expired_date` (`exp_date`(255)),
  ADD KEY `fk_nmbarang` (`nama_barang`(255)) USING BTREE,
  ADD KEY `fk_kdsystem` (`kd_system`) USING BTREE;

--
-- Indeks untuk tabel `tb_ics_po`
--
ALTER TABLE `tb_ics_po`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_nama_barang_po` (`nama_barang`(255)),
  ADD KEY `fk_exp_date` (`exp_date`(255)),
  ADD KEY `fk_kd_lpb` (`kd_faktur_lpb`);

--
-- Indeks untuk tabel `tb_ics_supp`
--
ALTER TABLE `tb_ics_supp`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_indikator_hows`
--
ALTER TABLE `tb_indikator_hows`
  ADD PRIMARY KEY (`id_indikator`),
  ADD KEY `idx_id_how` (`id_how`),
  ADD KEY `idx_urutan` (`urutan`);

--
-- Indeks untuk tabel `tb_indikator_whats`
--
ALTER TABLE `tb_indikator_whats`
  ADD PRIMARY KEY (`id_indikator`),
  ADD KEY `id_what` (`id_what`);

--
-- Indeks untuk tabel `tb_ipkp`
--
ALTER TABLE `tb_ipkp`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_issue`
--
ALTER TABLE `tb_issue`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_jobdesk`
--
ALTER TABLE `tb_jobdesk`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_karyawan`
--
ALTER TABLE `tb_karyawan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_nik` (`nik`);

--
-- Indeks untuk tabel `tb_karyawan_keluarmasuk`
--
ALTER TABLE `tb_karyawan_keluarmasuk`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_kasbon`
--
ALTER TABLE `tb_kasbon`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_kd_system_stock`
--
ALTER TABLE `tb_kd_system_stock`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_kdsystem` (`kd_system`);

--
-- Indeks untuk tabel `tb_konsinyasi_cogs_allocation`
--
ALTER TABLE `tb_konsinyasi_cogs_allocation`
  ADD PRIMARY KEY (`id_cogs_alloc`),
  ADD KEY `idx_alloc_pembayaran` (`id_pembayaran`),
  ADD KEY `idx_alloc_faktur` (`id_faktur`),
  ADD KEY `idx_alloc_batch_stock` (`id_batch_stock`),
  ADD KEY `idx_alloc_jurnal_gi` (`id_jurnal_gi`);

--
-- Indeks untuk tabel `tb_konsinyasi_faktur`
--
ALTER TABLE `tb_konsinyasi_faktur`
  ADD PRIMARY KEY (`id_faktur_konsinyasi`),
  ADD UNIQUE KEY `idx_no_faktur_konsinyasi` (`no_faktur_konsinyasi`),
  ADD KEY `idx_faktur_induk` (`id_faktur_induk`),
  ADD KEY `idx_pembayaran` (`id_pembayaran`),
  ADD KEY `idx_settlement` (`id_settlement`);

--
-- Indeks untuk tabel `tb_konsinyasi_lpb_batch_stock`
--
ALTER TABLE `tb_konsinyasi_lpb_batch_stock`
  ADD PRIMARY KEY (`id_batch_stock`),
  ADD UNIQUE KEY `uk_lpb_detail` (`id_lpb`,`id_detail_lpb`),
  ADD KEY `idx_kd_barang_sisa` (`kd_barang`,`qty_sisa`,`tgl_lpb`,`id_lpb`),
  ADD KEY `idx_lpb_batch` (`id_lpb`,`nomor_lpb`);

--
-- Indeks untuk tabel `tb_konsinyasi_masuk`
--
ALTER TABLE `tb_konsinyasi_masuk`
  ADD PRIMARY KEY (`id_masuk`),
  ADD UNIQUE KEY `idx_nomor_masuk` (`nomor_masuk`),
  ADD KEY `idx_suplier` (`kd_suplier`),
  ADD KEY `idx_tgl` (`tanggal_masuk`);

--
-- Indeks untuk tabel `tb_konsinyasi_masuk_detail`
--
ALTER TABLE `tb_konsinyasi_masuk_detail`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `idx_id_masuk` (`id_masuk`),
  ADD KEY `idx_kd_barang` (`kd_barang`),
  ADD KEY `idx_no_lot` (`no_lot`);

--
-- Indeks untuk tabel `tb_konsinyasi_settlement`
--
ALTER TABLE `tb_konsinyasi_settlement`
  ADD PRIMARY KEY (`id_settlement`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_suplier` (`kd_suplier`),
  ADD KEY `idx_so` (`no_so`),
  ADD KEY `idx_faktur` (`no_faktur`),
  ADD KEY `idx_pembayaran` (`id_pembayaran`);

--
-- Indeks untuk tabel `tb_kpi`
--
ALTER TABLE `tb_kpi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `wdbi_id_user_5bfe2ae446be` (`id_user`);

--
-- Indeks untuk tabel `tb_kpi_history`
--
ALTER TABLE `tb_kpi_history`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_kpi_month` (`id_user`,`id_kpi`,`bulan`),
  ADD KEY `idx_summary` (`id_user`,`bulan`,`is_summary`);

--
-- Indeks untuk tabel `tb_kpi_lock_settings`
--
ALTER TABLE `tb_kpi_lock_settings`
  ADD PRIMARY KEY (`id_lock`),
  ADD KEY `idx_tanggal` (`tanggal_mulai`,`tanggal_selesai`),
  ADD KEY `idx_status` (`status`);

--
-- Indeks untuk tabel `tb_kpi_reset_log`
--
ALTER TABLE `tb_kpi_reset_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `bulan` (`bulan`,`tahun`),
  ADD KEY `reset_by` (`reset_by`);

--
-- Indeks untuk tabel `tb_kpi_verified`
--
ALTER TABLE `tb_kpi_verified`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_verified` (`id_user`,`bulan`),
  ADD KEY `verified_by` (`verified_by`);

--
-- Indeks untuk tabel `tb_lap_distribusi`
--
ALTER TABLE `tb_lap_distribusi`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_loading_kk`
--
ALTER TABLE `tb_loading_kk`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tgl` (`tgl`),
  ADD KEY `idx_is_archived` (`is_archived`);

--
-- Indeks untuk tabel `tb_loading_lk`
--
ALTER TABLE `tb_loading_lk`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tgl` (`tgl`),
  ADD KEY `idx_is_archived` (`is_archived`);

--
-- Indeks untuk tabel `tb_login_log`
--
ALTER TABLE `tb_login_log`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_log_confirm_sales`
--
ALTER TABLE `tb_log_confirm_sales`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_log_confirm_sales_kd_do_confirm_at` (`kd_do`,`confirm_at`,`id`);

--
-- Indeks untuk tabel `tb_log_do`
--
ALTER TABLE `tb_log_do`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `fk_do` (`kd_do`(255)),
  ADD KEY `fk_inputer` (`inputer`(255)),
  ADD KEY `fk_tglinputer` (`tgl_input`(255));

--
-- Indeks untuk tabel `tb_log_ics`
--
ALTER TABLE `tb_log_ics`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_kdbarang` (`nama_barang`(768));

--
-- Indeks untuk tabel `tb_log_mutasi`
--
ALTER TABLE `tb_log_mutasi`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_lpb`
--
ALTER TABLE `tb_lpb`
  ADD PRIMARY KEY (`id_lpb`);

--
-- Indeks untuk tabel `tb_lpb_batch`
--
ALTER TABLE `tb_lpb_batch`
  ADD PRIMARY KEY (`id_batch`);

--
-- Indeks untuk tabel `tb_lpb_detail`
--
ALTER TABLE `tb_lpb_detail`
  ADD PRIMARY KEY (`id_detail_lpb`),
  ADD KEY `idx_lpb_detail_lpb_barang` (`id_lpb`,`kd_barang`);

--
-- Indeks untuk tabel `tb_lpb_invoice`
--
ALTER TABLE `tb_lpb_invoice`
  ADD PRIMARY KEY (`id_lpb_invoice`),
  ADD KEY `idx_lpb` (`id_lpb`);

--
-- Indeks untuk tabel `tb_lpb_invoice_detail`
--
ALTER TABLE `tb_lpb_invoice_detail`
  ADD PRIMARY KEY (`id_lpb_invoice_detail`),
  ADD KEY `idx_lpb_inv` (`id_lpb_invoice`),
  ADD KEY `idx_lpb` (`id_lpb`),
  ADD KEY `idx_detail_lpb` (`id_detail_lpb`);

--
-- Indeks untuk tabel `tb_lpb_log`
--
ALTER TABLE `tb_lpb_log`
  ADD PRIMARY KEY (`id_log`);

--
-- Indeks untuk tabel `tb_lpb_manual_log`
--
ALTER TABLE `tb_lpb_manual_log`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `idx_lpb_manual_log_ref` (`manual_ref_no`),
  ADD KEY `idx_lpb_manual_log_lpb` (`id_lpb`),
  ADD KEY `idx_lpb_manual_log_status` (`status`),
  ADD KEY `idx_lpb_manual_log_created` (`created_at`);

--
-- Indeks untuk tabel `tb_lpb_price_adjustment`
--
ALTER TABLE `tb_lpb_price_adjustment`
  ADD PRIMARY KEY (`id_adjustment`),
  ADD UNIQUE KEY `uk_no_adjustment` (`no_adjustment`),
  ADD KEY `idx_lpb_salah` (`id_lpb_salah`),
  ADD KEY `idx_lpb_adjustment` (`id_lpb_adjustment`),
  ADD KEY `idx_retur` (`id_retur_pembelian`),
  ADD KEY `idx_status` (`status`);

--
-- Indeks untuk tabel `tb_lpb_price_adjustment_detail`
--
ALTER TABLE `tb_lpb_price_adjustment_detail`
  ADD PRIMARY KEY (`id_adjustment_detail`),
  ADD KEY `idx_adjustment` (`id_adjustment`),
  ADD KEY `idx_detail_salah` (`id_detail_lpb_salah`),
  ADD KEY `idx_detail_adjustment` (`id_detail_lpb_adjustment`),
  ADD KEY `idx_barang_batch` (`kd_barang`,`no_lot_adjustment`,`expired_date_adjustment`);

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
-- Indeks untuk tabel `tb_master_barang`
--
ALTER TABLE `tb_master_barang`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_barang` (`kode_barang`),
  ADD KEY `fk_suplier` (`kd_suplier`),
  ADD KEY `fk_nmbarang` (`nm_barang`),
  ADD KEY `fk_kdsystem` (`kd_system`);

--
-- Indeks untuk tabel `tb_master_barang_all`
--
ALTER TABLE `tb_master_barang_all`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_barang` (`kd_barang`),
  ADD KEY `fk_nmbarang` (`nama_barang`(768)),
  ADD KEY `fk_suplier` (`kd_supplier`),
  ADD KEY `idx_gudang_wilayah` (`id_gudang`,`id_wilayah`),
  ADD KEY `idx_barang_kd_barang` (`kd_barang`),
  ADD KEY `idx_barang` (`kd_barang`),
  ADD KEY `idx_barcode` (`barcode`),
  ADD KEY `idx_qrcode` (`qrcode`);

--
-- Indeks untuk tabel `tb_master_change_logs`
--
ALTER TABLE `tb_master_change_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_mcl_module_action` (`module`,`action`),
  ADD KEY `idx_mcl_record` (`module`,`record_id`),
  ADD KEY `idx_mcl_record_code` (`record_code`),
  ADD KEY `idx_mcl_source` (`source`),
  ADD KEY `idx_mcl_created_at` (`created_at`);

--
-- Indeks untuk tabel `tb_mbarang`
--
ALTER TABLE `tb_mbarang`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_nmbarang` (`nm_barang`),
  ADD KEY `fk_kdbarang` (`kd_barang`);

--
-- Indeks untuk tabel `tb_menu`
--
ALTER TABLE `tb_menu`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_mutasi`
--
ALTER TABLE `tb_mutasi`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_notifikasi`
--
ALTER TABLE `tb_notifikasi`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_op_driver`
--
ALTER TABLE `tb_op_driver`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_op_helper`
--
ALTER TABLE `tb_op_helper`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_op_plat`
--
ALTER TABLE `tb_op_plat`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_order_tracking_driver`
--
ALTER TABLE `tb_order_tracking_driver`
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
-- Indeks untuk tabel `tb_penilaian_karakter_assignment`
--
ALTER TABLE `tb_penilaian_karakter_assignment`
  ADD PRIMARY KEY (`id_assignment`),
  ADD UNIQUE KEY `unique_karakter_assignment` (`id_user_dinilai`,`id_penilai`,`bulan`),
  ADD KEY `idx_karakter_assignment_penilai` (`id_penilai`,`status`,`bulan`),
  ADD KEY `idx_karakter_assignment_atasan` (`id_atasan`,`status`,`bulan`),
  ADD KEY `idx_karakter_assignment_tipe` (`tipe_penilai`);

--
-- Indeks untuk tabel `tb_penilaian_karakter_response`
--
ALTER TABLE `tb_penilaian_karakter_response`
  ADD PRIMARY KEY (`id_response`),
  ADD UNIQUE KEY `unique_karakter_response_month` (`id_assignment`,`bulan`),
  ADD KEY `idx_karakter_response_bulan` (`bulan`,`submitted_at`);

--
-- Indeks untuk tabel `tb_penilaian_karakter_tetap`
--
ALTER TABLE `tb_penilaian_karakter_tetap`
  ADD PRIMARY KEY (`id_tetap`),
  ADD UNIQUE KEY `unique_penilai_tetap` (`id_user_dinilai`,`id_penilai`),
  ADD KEY `idx_penilai_tetap_atasan` (`id_atasan`,`status`),
  ADD KEY `idx_penilai_tetap_penilai` (`id_penilai`,`status`);

--
-- Indeks untuk tabel `tb_portal_app_directory`
--
ALTER TABLE `tb_portal_app_directory`
  ADD PRIMARY KEY (`app_code`),
  ADD KEY `idx_portal_app_directory_hidden` (`is_hidden`);

--
-- Indeks untuk tabel `tb_portal_sso_client`
--
ALTER TABLE `tb_portal_sso_client`
  ADD PRIMARY KEY (`app_code`),
  ADD KEY `idx_portal_sso_client_enabled` (`is_enabled`);

--
-- Indeks untuk tabel `tb_portal_sso_code`
--
ALTER TABLE `tb_portal_sso_code`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_portal_sso_code_hash` (`code_hash`),
  ADD KEY `idx_portal_sso_code_expiry` (`expires_at`),
  ADD KEY `idx_portal_sso_code_user` (`auth_source`,`user_id`,`created_at`),
  ADD KEY `idx_portal_sso_code_app` (`app_code`,`used_at`,`expires_at`);

--
-- Indeks untuk tabel `tb_po_pending`
--
ALTER TABLE `tb_po_pending`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_sup` (`kd_sup`),
  ADD KEY `fk_barang` (`kd_barang`);

--
-- Indeks untuk tabel `tb_po_received`
--
ALTER TABLE `tb_po_received`
  ADD PRIMARY KEY (`id_detail_lpb`),
  ADD KEY `idx_no_po` (`no_po`),
  ADD KEY `idx_kd_barang` (`kd_barang`);

--
-- Indeks untuk tabel `tb_pre_do`
--
ALTER TABLE `tb_pre_do`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_customer` (`kd_customer`),
  ADD KEY `fk_faktur` (`kd_faktur`),
  ADD KEY `kd_barang` (`kd_barang`),
  ADD KEY `fk_nmbarang` (`nama_barang`(255)),
  ADD KEY `idx_pre_do_kd_rute` (`kd_rute`(768)),
  ADD KEY `idx_pre_do_kd_barang` (`kd_barang`),
  ADD KEY `idx_pre_do_data_sts` (`data_sts`),
  ADD KEY `idx_pre_do_delivery_faktur` (`delivery_at`,`kd_faktur`),
  ADD KEY `idx_pre_do_sts_faktur` (`data_sts`,`kd_faktur`),
  ADD KEY `idx_pre_do_barang` (`kd_barang`),
  ADD KEY `idx_pre_do_customer` (`kd_customer`),
  ADD KEY `idx_pre_do_rute` (`kd_rute`(768));

--
-- Indeks untuk tabel `tb_pre_po_adjustment_log`
--
ALTER TABLE `tb_pre_po_adjustment_log`
  ADD PRIMARY KEY (`id_log`);

--
-- Indeks untuk tabel `tb_pre_po_diskon_history`
--
ALTER TABLE `tb_pre_po_diskon_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_kd_po` (`kd_po`),
  ADD KEY `idx_id_diskon_source` (`id_diskon_source`);

--
-- Indeks untuk tabel `tb_pre_po_invoice_adjustment`
--
ALTER TABLE `tb_pre_po_invoice_adjustment`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_kd_po_barang` (`kd_po`,`kd_barang`),
  ADD KEY `idx_kd_po` (`kd_po`);

--
-- Indeks untuk tabel `tb_pricelist_barang`
--
ALTER TABLE `tb_pricelist_barang`
  ADD PRIMARY KEY (`id_pricelist`),
  ADD KEY `idx_kd_barang` (`kd_barang`);

--
-- Indeks untuk tabel `tb_pricelist_barang_history`
--
ALTER TABLE `tb_pricelist_barang_history`
  ADD PRIMARY KEY (`id_history`),
  ADD KEY `idx_kd_barang` (`kd_barang`);

--
-- Indeks untuk tabel `tb_pricelist_change_logs`
--
ALTER TABLE `tb_pricelist_change_logs`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `idx_id_item` (`id_item`),
  ADD KEY `idx_kode_barang` (`kode_barang`),
  ADD KEY `idx_changed_at` (`changed_at`);

--
-- Indeks untuk tabel `tb_pricelist_qty_headers`
--
ALTER TABLE `tb_pricelist_qty_headers`
  ADD PRIMARY KEY (`id_header`),
  ADD KEY `idx_sheet_active_sort` (`sheet_type`,`is_active`,`sort_order`);

--
-- Indeks untuk tabel `tb_pricelist_qty_values`
--
ALTER TABLE `tb_pricelist_qty_values`
  ADD PRIMARY KEY (`id_value`),
  ADD UNIQUE KEY `uk_item_header` (`id_item`,`id_header`),
  ADD KEY `idx_header` (`id_header`);

--
-- Indeks untuk tabel `tb_pricelist_sheet_items`
--
ALTER TABLE `tb_pricelist_sheet_items`
  ADD PRIMARY KEY (`id_item`),
  ADD KEY `idx_sheet_type` (`sheet_type`),
  ADD KEY `idx_kode_barang` (`kode_barang`),
  ADD KEY `idx_master_linked` (`is_master_linked`),
  ADD KEY `idx_kategori` (`kategori`),
  ADD KEY `idx_sub_group` (`sub_group_periode`),
  ADD KEY `idx_row_order` (`sheet_type`,`row_order`);

--
-- Indeks untuk tabel `tb_pricelist_view_config`
--
ALTER TABLE `tb_pricelist_view_config`
  ADD PRIMARY KEY (`id_config`),
  ADD UNIQUE KEY `uk_target` (`target_type`,`target_value`);

--
-- Indeks untuk tabel `tb_req_opname`
--
ALTER TABLE `tb_req_opname`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_retur_approval_setting`
--
ALTER TABLE `tb_retur_approval_setting`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_role_user` (`role_key`,`user_id`),
  ADD KEY `idx_role_key` (`role_key`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_username` (`username`);

--
-- Indeks untuk tabel `tb_retur_barang`
--
ALTER TABLE `tb_retur_barang`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_retur_pembelian`
--
ALTER TABLE `tb_retur_pembelian`
  ADD PRIMARY KEY (`id_retur_pembelian`),
  ADD UNIQUE KEY `uk_no_retur_pembelian` (`no_retur_pembelian`),
  ADD KEY `idx_lpb` (`id_lpb`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_jurnal` (`id_jurnal`),
  ADD KEY `idx_status_persiapan` (`status_persiapan`);

--
-- Indeks untuk tabel `tb_retur_pembelian_detail`
--
ALTER TABLE `tb_retur_pembelian_detail`
  ADD PRIMARY KEY (`id_detail_retur_pembelian`),
  ADD KEY `idx_retur` (`id_retur_pembelian`),
  ADD KEY `idx_detail_lpb` (`id_detail_lpb`),
  ADD KEY `idx_barang_batch` (`kd_barang`,`no_lot`,`expired_date`),
  ADD KEY `idx_detail_is_disiapkan` (`is_disiapkan`);

--
-- Indeks untuk tabel `tb_retur_pembelian_log`
--
ALTER TABLE `tb_retur_pembelian_log`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `idx_retur_log` (`id_retur_pembelian`),
  ADD KEY `idx_action` (`action_type`);

--
-- Indeks untuk tabel `tb_rutecs`
--
ALTER TABLE `tb_rutecs`
  ADD PRIMARY KEY (`id_rute`),
  ADD KEY `idx_rute` (`kd_rute`(768));

--
-- Indeks untuk tabel `tb_saldo_awal`
--
ALTER TABLE `tb_saldo_awal`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_saldo_awal_barang` (`wilayah_id`,`kode_barang_system`,`exp_date`(30));

--
-- Indeks untuk tabel `tb_satuan`
--
ALTER TABLE `tb_satuan`
  ADD PRIMARY KEY (`id_satuan`);

--
-- Indeks untuk tabel `tb_service_truk`
--
ALTER TABLE `tb_service_truk`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_set_tax`
--
ALTER TABLE `tb_set_tax`
  ADD PRIMARY KEY (`id_tax`);

--
-- Indeks untuk tabel `tb_sop`
--
ALTER TABLE `tb_sop`
  ADD PRIMARY KEY (`id_sop`);

--
-- Indeks untuk tabel `tb_sop_approval`
--
ALTER TABLE `tb_sop_approval`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_sop_approval` (`id_sop`,`id_user`),
  ADD KEY `idx_sop_approval_user` (`id_user`);

--
-- Indeks untuk tabel `tb_sop_approval_scope`
--
ALTER TABLE `tb_sop_approval_scope`
  ADD PRIMARY KEY (`id_sop`,`scope_type`,`department`),
  ADD KEY `idx_sop_scope_type` (`scope_type`);

--
-- Indeks untuk tabel `tb_ss`
--
ALTER TABLE `tb_ss`
  ADD PRIMARY KEY (`id_poinss`);

--
-- Indeks untuk tabel `tb_sso_identity`
--
ALTER TABLE `tb_sso_identity`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_tb_sso_identity_provider_sub` (`provider`,`external_sub`),
  ADD UNIQUE KEY `uk_tb_sso_identity_provider_local` (`provider`,`local_auth_table`,`local_user_id`),
  ADD KEY `idx_tb_sso_identity_local_user` (`local_user_id`),
  ADD KEY `idx_tb_sso_identity_local_username` (`local_username`);

--
-- Indeks untuk tabel `tb_sspoin`
--
ALTER TABLE `tb_sspoin`
  ADD PRIMARY KEY (`id_sspoin`),
  ADD KEY `wdbi_id_user_id_ss_12cc194137f2` (`id_user`,`id_ss`);

--
-- Indeks untuk tabel `tb_ss_history`
--
ALTER TABLE `tb_ss_history`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_ss_history_month` (`id_user`,`id_sspoin`,`bulan`),
  ADD KEY `idx_ss_history_user_month` (`id_user`,`bulan`),
  ADD KEY `idx_ss_history_category` (`id_user`,`id_ss`,`bulan`);

--
-- Indeks untuk tabel `tb_ss_simulasi`
--
ALTER TABLE `tb_ss_simulasi`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_simulasi_user_sspoin` (`id_user`,`id_sspoin`),
  ADD KEY `idx_simulasi_user_category` (`id_user`,`id_ss`);

--
-- Indeks untuk tabel `tb_ss_verified`
--
ALTER TABLE `tb_ss_verified`
  ADD PRIMARY KEY (`id_ss_verified`),
  ADD UNIQUE KEY `unique_ss_user_bulan` (`id_user`,`bulan`);

--
-- Indeks untuk tabel `tb_stock_hold`
--
ALTER TABLE `tb_stock_hold`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_stock_status`
--
ALTER TABLE `tb_stock_status`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_suplier`
--
ALTER TABLE `tb_suplier`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_suplier` (`kd_suplier`);

--
-- Indeks untuk tabel `tb_surat_peringatan`
--
ALTER TABLE `tb_surat_peringatan`
  ADD PRIMARY KEY (`id_sp`),
  ADD KEY `id_user` (`id_user`),
  ADD KEY `status` (`status`);

--
-- Indeks untuk tabel `tb_tamu`
--
ALTER TABLE `tb_tamu`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_tamu_lby`
--
ALTER TABLE `tb_tamu_lby`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_terima_paket`
--
ALTER TABLE `tb_terima_paket`
  ADD PRIMARY KEY (`id`);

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
-- Indeks untuk tabel `tb_tim`
--
ALTER TABLE `tb_tim`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_tmp_detaildo`
--
ALTER TABLE `tb_tmp_detaildo`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_customer` (`kd_customer`),
  ADD KEY `fk_faktur` (`kd_faktur`),
  ADD KEY `kd_barang` (`kd_barang`),
  ADD KEY `fk_do` (`kd_do`);

--
-- Indeks untuk tabel `tb_tmp_do`
--
ALTER TABLE `tb_tmp_do`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_faktur` (`kd_faktur`);

--
-- Indeks untuk tabel `tb_tmp_lap_distribusi`
--
ALTER TABLE `tb_tmp_lap_distribusi`
  ADD PRIMARY KEY (`id_lap_dis`);

--
-- Indeks untuk tabel `tb_tmp_mutasi`
--
ALTER TABLE `tb_tmp_mutasi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_inputer`),
  ADD KEY `idx_barang_exp` (`nama_barang`(255),`exp_date`(255)) USING BTREE,
  ADD KEY `idx_tmp_mutasi_user` (`user_inputer`),
  ADD KEY `idx_tmp_mutasi_kode` (`kode_barang`);

--
-- Indeks untuk tabel `tb_tmp_retur_pembelian`
--
ALTER TABLE `tb_tmp_retur_pembelian`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tmp_user` (`user_inputer`),
  ADD KEY `idx_tmp_supplier` (`kd_supplier`);

--
-- Indeks untuk tabel `tb_truck`
--
ALTER TABLE `tb_truck`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_truk`
--
ALTER TABLE `tb_truk`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_user`
--
ALTER TABLE `tb_user`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_users`
--
ALTER TABLE `tb_users`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tb_users_username` (`username`),
  ADD KEY `idx_tb_users_jobdesk_hrd` (`jobdesk_hrd`),
  ADD KEY `idx_tb_users_status` (`status`);

--
-- Indeks untuk tabel `tb_user_dashboard_access`
--
ALTER TABLE `tb_user_dashboard_access`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_user_menu` (`user_id`,`menu_key`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_menu_key` (`menu_key`);

--
-- Indeks untuk tabel `tb_user_facility`
--
ALTER TABLE `tb_user_facility`
  ADD PRIMARY KEY (`id_user_facility`),
  ADD UNIQUE KEY `uniq_user_facility` (`user_id`,`facility_key`),
  ADD KEY `idx_facility_key` (`facility_key`),
  ADD KEY `idx_module_key` (`module_key`);

--
-- Indeks untuk tabel `tb_user_level_mapping`
--
ALTER TABLE `tb_user_level_mapping`
  ADD PRIMARY KEY (`id_mapping`),
  ADD UNIQUE KEY `jabatan` (`jabatan`);

--
-- Indeks untuk tabel `tb_whats`
--
ALTER TABLE `tb_whats`
  ADD PRIMARY KEY (`id_what`),
  ADD KEY `wdbi_id_user_id_kpi_total_947d2744da97` (`id_user`,`id_kpi`,`total`);

--
-- Indeks untuk tabel `tb_wilayah`
--
ALTER TABLE `tb_wilayah`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `cctv_tracking`
--
ALTER TABLE `cctv_tracking`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `hrdga_checklist_kendaraan`
--
ALTER TABLE `hrdga_checklist_kendaraan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `hrdga_checklist_kendaraan_detail`
--
ALTER TABLE `hrdga_checklist_kendaraan_detail`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `hrdga_checkup_mekanik`
--
ALTER TABLE `hrdga_checkup_mekanik`
  MODIFY `id_ckup` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `hrdga_checkup_mekanik_detail`
--
ALTER TABLE `hrdga_checkup_mekanik_detail`
  MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `hrdga_checkup_mekanik_kategori`
--
ALTER TABLE `hrdga_checkup_mekanik_kategori`
  MODIFY `id_kategori` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `hrdga_checkup_mekanik_kategori_detail`
--
ALTER TABLE `hrdga_checkup_mekanik_kategori_detail`
  MODIFY `id_detail_kat` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `hrdga_checkup_mekanik_kategori_foto`
--
ALTER TABLE `hrdga_checkup_mekanik_kategori_foto`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `hrdga_det_tracking_driver`
--
ALTER TABLE `hrdga_det_tracking_driver`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `hrdga_docsdig_audit`
--
ALTER TABLE `hrdga_docsdig_audit`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `hrdga_docsdig_documents`
--
ALTER TABLE `hrdga_docsdig_documents`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `hrdga_driver_pending`
--
ALTER TABLE `hrdga_driver_pending`
  MODIFY `id` int(12) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `hrdga_expedisi`
--
ALTER TABLE `hrdga_expedisi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `hrdga_expedisi_penerimaan_riwayat`
--
ALTER TABLE `hrdga_expedisi_penerimaan_riwayat`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `hrdga_gbrupload_cheklist`
--
ALTER TABLE `hrdga_gbrupload_cheklist`
  MODIFY `id_upload` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `hrdga_issue`
--
ALTER TABLE `hrdga_issue`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `hrdga_karyawan_keluarmasuk`
--
ALTER TABLE `hrdga_karyawan_keluarmasuk`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `hrdga_lap_distribusi`
--
ALTER TABLE `hrdga_lap_distribusi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `hrdga_login_log`
--
ALTER TABLE `hrdga_login_log`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `hrdga_op_driver`
--
ALTER TABLE `hrdga_op_driver`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `hrdga_op_helper`
--
ALTER TABLE `hrdga_op_helper`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `hrdga_op_plat`
--
ALTER TABLE `hrdga_op_plat`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `hrdga_order_tracking_driver`
--
ALTER TABLE `hrdga_order_tracking_driver`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `hrdga_service_truk`
--
ALTER TABLE `hrdga_service_truk`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `hrdga_sso_identity`
--
ALTER TABLE `hrdga_sso_identity`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `hrdga_tamu`
--
ALTER TABLE `hrdga_tamu`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `hrdga_tamu_lby`
--
ALTER TABLE `hrdga_tamu_lby`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `hrdga_terima_paket`
--
ALTER TABLE `hrdga_terima_paket`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `hrdga_tmp_lap_distribusi`
--
ALTER TABLE `hrdga_tmp_lap_distribusi`
  MODIFY `id_lap_dis` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `hrdga_users`
--
ALTER TABLE `hrdga_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `plafon_approvals`
--
ALTER TABLE `plafon_approvals`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `plafon_customers`
--
ALTER TABLE `plafon_customers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `plafon_submissions`
--
ALTER TABLE `plafon_submissions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `plafon_users`
--
ALTER TABLE `plafon_users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `stockopname_manual_input`
--
ALTER TABLE `stockopname_manual_input`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `stockopname_master`
--
ALTER TABLE `stockopname_master`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `stockopname_master_box`
--
ALTER TABLE `stockopname_master_box`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `stockopname_master_item`
--
ALTER TABLE `stockopname_master_item`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `stockopname_master_manual_item`
--
ALTER TABLE `stockopname_master_manual_item`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `stockopname_opname`
--
ALTER TABLE `stockopname_opname`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `stockopname_opname_log`
--
ALTER TABLE `stockopname_opname_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `stockopname_opname_manual`
--
ALTER TABLE `stockopname_opname_manual`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `stockopname_pending`
--
ALTER TABLE `stockopname_pending`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `stockopname_recyclebin_input`
--
ALTER TABLE `stockopname_recyclebin_input`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbar_archive`
--
ALTER TABLE `tbar_archive`
  MODIFY `id_archive` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbar_bobotkpi`
--
ALTER TABLE `tbar_bobotkpi`
  MODIFY `idbobotkpi` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbar_hows`
--
ALTER TABLE `tbar_hows`
  MODIFY `id_how` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbar_indikator_hows`
--
ALTER TABLE `tbar_indikator_hows`
  MODIFY `id_indikator` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbar_indikator_whats`
--
ALTER TABLE `tbar_indikator_whats`
  MODIFY `id_indikator` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbar_kpi`
--
ALTER TABLE `tbar_kpi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbar_sp_archive`
--
ALTER TABLE `tbar_sp_archive`
  MODIFY `id_sp_archive` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbar_ss`
--
ALTER TABLE `tbar_ss`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbar_sspoin`
--
ALTER TABLE `tbar_sspoin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbar_ss_archive`
--
ALTER TABLE `tbar_ss_archive`
  MODIFY `id_ss_archive` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbar_whats`
--
ALTER TABLE `tbar_whats`
  MODIFY `id_what` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tberp_bundling_assembly`
--
ALTER TABLE `tberp_bundling_assembly`
  MODIFY `id_assembly` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tberp_bundling_assembly_detail`
--
ALTER TABLE `tberp_bundling_assembly_detail`
  MODIFY `id_asm_detail` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tberp_bundling_disassembly`
--
ALTER TABLE `tberp_bundling_disassembly`
  MODIFY `id_disassembly` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tberp_bundling_disassembly_detail`
--
ALTER TABLE `tberp_bundling_disassembly_detail`
  MODIFY `id_dsb_detail` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tberp_bundling_formula`
--
ALTER TABLE `tberp_bundling_formula`
  MODIFY `id_formula` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tberp_bundling_formula_detail`
--
ALTER TABLE `tberp_bundling_formula_detail`
  MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tberp_bundling_request`
--
ALTER TABLE `tberp_bundling_request`
  MODIFY `id_request` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tberp_bundling_request_detail`
--
ALTER TABLE `tberp_bundling_request_detail`
  MODIFY `id_req_detail` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tberp_stock_batch`
--
ALTER TABLE `tberp_stock_batch`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tberp_stock_ledger`
--
ALTER TABLE `tberp_stock_ledger`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbhrd_environment_issues`
--
ALTER TABLE `tbhrd_environment_issues`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbhrd_issue_evidences`
--
ALTER TABLE `tbhrd_issue_evidences`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbhrd_issue_logs`
--
ALTER TABLE `tbhrd_issue_logs`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbhrd_issue_rating`
--
ALTER TABLE `tbhrd_issue_rating`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbhrd_issue_status`
--
ALTER TABLE `tbhrd_issue_status`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbhrd_lokasi`
--
ALTER TABLE `tbhrd_lokasi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbhrd_nilai_lingkungan`
--
ALTER TABLE `tbhrd_nilai_lingkungan`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_akun`
--
ALTER TABLE `tbkeu_akun`
  MODIFY `id_akun` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_akun_karismaerp_ref`
--
ALTER TABLE `tbkeu_akun_karismaerp_ref`
  MODIFY `id_ref` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_closing_balance_account`
--
ALTER TABLE `tbkeu_closing_balance_account`
  MODIFY `id_closing_balance` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_closing_config`
--
ALTER TABLE `tbkeu_closing_config`
  MODIFY `id_config` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_closing_period`
--
ALTER TABLE `tbkeu_closing_period`
  MODIFY `id_closing` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_closing_validation_detail`
--
ALTER TABLE `tbkeu_closing_validation_detail`
  MODIFY `id_validation_detail` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_closing_validation_run`
--
ALTER TABLE `tbkeu_closing_validation_run`
  MODIFY `id_validation_run` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_dummy_source`
--
ALTER TABLE `tbkeu_dummy_source`
  MODIFY `id_dummy` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_jenis_jurnal`
--
ALTER TABLE `tbkeu_jenis_jurnal`
  MODIFY `id_jenis_jurnal` smallint(5) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_jurnal`
--
ALTER TABLE `tbkeu_jurnal`
  MODIFY `id_jurnal` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_jurnal_detail`
--
ALTER TABLE `tbkeu_jurnal_detail`
  MODIFY `id_jurnal_detail` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_jurnal_log`
--
ALTER TABLE `tbkeu_jurnal_log`
  MODIFY `id_log` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_karismaerp_import_batch`
--
ALTER TABLE `tbkeu_karismaerp_import_batch`
  MODIFY `id_batch` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_karismaerp_kelompok_jurnal`
--
ALTER TABLE `tbkeu_karismaerp_kelompok_jurnal`
  MODIFY `id_kelompok_karismaerp` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_kasir_pilihan`
--
ALTER TABLE `tbkeu_kasir_pilihan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_kasir_saldo`
--
ALTER TABLE `tbkeu_kasir_saldo`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_kas_keluar`
--
ALTER TABLE `tbkeu_kas_keluar`
  MODIFY `id_kas_keluar` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_kas_keluar_detail`
--
ALTER TABLE `tbkeu_kas_keluar_detail`
  MODIFY `id_kas_keluar_detail` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_kas_masuk`
--
ALTER TABLE `tbkeu_kas_masuk`
  MODIFY `id_kas_masuk` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_kas_masuk_detail`
--
ALTER TABLE `tbkeu_kas_masuk_detail`
  MODIFY `id_kas_masuk_detail` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_mapping_akun`
--
ALTER TABLE `tbkeu_mapping_akun`
  MODIFY `id_mapping` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_nomor_dokumen`
--
ALTER TABLE `tbkeu_nomor_dokumen`
  MODIFY `id_nomor` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_pembayaran`
--
ALTER TABLE `tbkeu_pembayaran`
  MODIFY `id_pembayaran` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_pembayaran_alokasi`
--
ALTER TABLE `tbkeu_pembayaran_alokasi`
  MODIFY `id_alokasi` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_pembayaran_faktur`
--
ALTER TABLE `tbkeu_pembayaran_faktur`
  MODIFY `id_pembayaran` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_penyesuaian_barang`
--
ALTER TABLE `tbkeu_penyesuaian_barang`
  MODIFY `id_penyesuaian` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_penyesuaian_barang_detail`
--
ALTER TABLE `tbkeu_penyesuaian_barang_detail`
  MODIFY `id_detail` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_periode_fiskal`
--
ALTER TABLE `tbkeu_periode_fiskal`
  MODIFY `id_periode` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_periode_fiskal_log`
--
ALTER TABLE `tbkeu_periode_fiskal_log`
  MODIFY `id_log` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_posting_exception`
--
ALTER TABLE `tbkeu_posting_exception`
  MODIFY `id_exception` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_reopen_approval_log`
--
ALTER TABLE `tbkeu_reopen_approval_log`
  MODIFY `id_approval_log` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_reopen_request`
--
ALTER TABLE `tbkeu_reopen_request`
  MODIFY `id_reopen` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_report_rule_akun`
--
ALTER TABLE `tbkeu_report_rule_akun`
  MODIFY `id_rule` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_saldo_awal_akun`
--
ALTER TABLE `tbkeu_saldo_awal_akun`
  MODIFY `id_saldo_awal` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_sub_klasifikasi_akun`
--
ALTER TABLE `tbkeu_sub_klasifikasi_akun`
  MODIFY `id_sub_klasifikasi` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkeu_transaksi_kasir`
--
ALTER TABLE `tbkeu_transaksi_kasir`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkmt_dca`
--
ALTER TABLE `tbkmt_dca`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkmt_dca_detail`
--
ALTER TABLE `tbkmt_dca_detail`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkmt_dca_kegiatan`
--
ALTER TABLE `tbkmt_dca_kegiatan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkmt_dca_verifikasi_log`
--
ALTER TABLE `tbkmt_dca_verifikasi_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkmt_gaji`
--
ALTER TABLE `tbkmt_gaji`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkmt_omset`
--
ALTER TABLE `tbkmt_omset`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkmt_operasional`
--
ALTER TABLE `tbkmt_operasional`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkmt_operasional_verifikasi_log`
--
ALTER TABLE `tbkmt_operasional_verifikasi_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkmt_others`
--
ALTER TABLE `tbkmt_others`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkmt_promo_material`
--
ALTER TABLE `tbkmt_promo_material`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkmt_retur`
--
ALTER TABLE `tbkmt_retur`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbkmt_wilayah`
--
ALTER TABLE `tbkmt_wilayah`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tblpb_faktur_pajak`
--
ALTER TABLE `tblpb_faktur_pajak`
  MODIFY `id_faktur_pajak` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_akun_tr`
--
ALTER TABLE `tbpo_akun_tr`
  MODIFY `id_akun` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_barang`
--
ALTER TABLE `tbpo_barang`
  MODIFY `id_barang` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_barang_nk`
--
ALTER TABLE `tbpo_barang_nk`
  MODIFY `id_brg_nk` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_barang_nk_lokasi`
--
ALTER TABLE `tbpo_barang_nk_lokasi`
  MODIFY `id_lokasi` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_barang_packaging`
--
ALTER TABLE `tbpo_barang_packaging`
  MODIFY `id_packaging` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_detail_po`
--
ALTER TABLE `tbpo_detail_po`
  MODIFY `id_det_po` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_detail_po_nk`
--
ALTER TABLE `tbpo_detail_po_nk`
  MODIFY `id_det_po_nk` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_detail_req`
--
ALTER TABLE `tbpo_detail_req`
  MODIFY `id_det_po_nk` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_diskon`
--
ALTER TABLE `tbpo_diskon`
  MODIFY `id_diskon` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_diskon_merk`
--
ALTER TABLE `tbpo_diskon_merk`
  MODIFY `id_diskon` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_file_bukti_beli`
--
ALTER TABLE `tbpo_file_bukti_beli`
  MODIFY `id_fk_bukti` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_file_nk`
--
ALTER TABLE `tbpo_file_nk`
  MODIFY `id_file_nk` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_formula`
--
ALTER TABLE `tbpo_formula`
  MODIFY `id_formula` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_formula_result`
--
ALTER TABLE `tbpo_formula_result`
  MODIFY `id_result` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_formula_variable`
--
ALTER TABLE `tbpo_formula_variable`
  MODIFY `id_variable` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_generateqrcode`
--
ALTER TABLE `tbpo_generateqrcode`
  MODIFY `id_gqrcode` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_generate_kd`
--
ALTER TABLE `tbpo_generate_kd`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_generate_kd_ponk`
--
ALTER TABLE `tbpo_generate_kd_ponk`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_kat_br`
--
ALTER TABLE `tbpo_kat_br`
  MODIFY `id_kat_br` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_notetemplate`
--
ALTER TABLE `tbpo_notetemplate`
  MODIFY `id_nt_template` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_note_barang`
--
ALTER TABLE `tbpo_note_barang`
  MODIFY `id_nt_barang` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_note_direktur`
--
ALTER TABLE `tbpo_note_direktur`
  MODIFY `id_note` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_note_pembelian`
--
ALTER TABLE `tbpo_note_pembelian`
  MODIFY `id_nt_pembelian` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_nt_tmp_pembelian`
--
ALTER TABLE `tbpo_nt_tmp_pembelian`
  MODIFY `id_tmp_nt_pembelian` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_po`
--
ALTER TABLE `tbpo_po`
  MODIFY `id_po` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_po_nk`
--
ALTER TABLE `tbpo_po_nk`
  MODIFY `id_po_nk` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_ratings`
--
ALTER TABLE `tbpo_ratings`
  MODIFY `id_rating` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_realisasi_detail_po_nk`
--
ALTER TABLE `tbpo_realisasi_detail_po_nk`
  MODIFY `id_realisasi_detail` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_realisasi_harganyata_log`
--
ALTER TABLE `tbpo_realisasi_harganyata_log`
  MODIFY `id_log` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_realisasi_po_nk`
--
ALTER TABLE `tbpo_realisasi_po_nk`
  MODIFY `id_realisasi_po` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_req_masterbarang`
--
ALTER TABLE `tbpo_req_masterbarang`
  MODIFY `id_reqmbarang` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_req_nk`
--
ALTER TABLE `tbpo_req_nk`
  MODIFY `id_po_nk` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_satuan`
--
ALTER TABLE `tbpo_satuan`
  MODIFY `id_satuan` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_set_note`
--
ALTER TABLE `tbpo_set_note`
  MODIFY `id_set_note` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_set_tax`
--
ALTER TABLE `tbpo_set_tax`
  MODIFY `id_tax` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_sosialisasi`
--
ALTER TABLE `tbpo_sosialisasi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_suplier`
--
ALTER TABLE `tbpo_suplier`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_suplier_bck`
--
ALTER TABLE `tbpo_suplier_bck`
  MODIFY `id_suplier` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_tmp_diskon`
--
ALTER TABLE `tbpo_tmp_diskon`
  MODIFY `id_tmp_diskon` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_tmp_item`
--
ALTER TABLE `tbpo_tmp_item`
  MODIFY `id_tmp` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_tmp_item_nk`
--
ALTER TABLE `tbpo_tmp_item_nk`
  MODIFY `id_tmp_nk` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_tmp_note_barang`
--
ALTER TABLE `tbpo_tmp_note_barang`
  MODIFY `id_nt_tmp_barang` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_tmp_tax`
--
ALTER TABLE `tbpo_tmp_tax`
  MODIFY `id_tmp_tax` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_tracking_po`
--
ALTER TABLE `tbpo_tracking_po`
  MODIFY `id_po_tracking` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_transaksi`
--
ALTER TABLE `tbpo_transaksi`
  MODIFY `id_transnk` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_transaksi_tmp`
--
ALTER TABLE `tbpo_transaksi_tmp`
  MODIFY `id_transnk` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_transaksi_trashbin`
--
ALTER TABLE `tbpo_transaksi_trashbin`
  MODIFY `id_trashbin` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbpo_user`
--
ALTER TABLE `tbpo_user`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbq_module`
--
ALTER TABLE `tbq_module`
  MODIFY `id_qmodule` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbq_nilaim`
--
ALTER TABLE `tbq_nilaim`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbq_review_pic`
--
ALTER TABLE `tbq_review_pic`
  MODIFY `id_review` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbq_review_q`
--
ALTER TABLE `tbq_review_q`
  MODIFY `id_reviewq` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbrp_activity_log`
--
ALTER TABLE `tbrp_activity_log`
  MODIFY `id_log` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbrp_retur_penjualan_detail`
--
ALTER TABLE `tbrp_retur_penjualan_detail`
  MODIFY `id_retur_detail` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbrp_retur_penjualan_header`
--
ALTER TABLE `tbrp_retur_penjualan_header`
  MODIFY `id_retur` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbrp_spr_detail`
--
ALTER TABLE `tbrp_spr_detail`
  MODIFY `id_spr_detail` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbrp_spr_header`
--
ALTER TABLE `tbrp_spr_header`
  MODIFY `id_spr` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbsim_bobotkpi`
--
ALTER TABLE `tbsim_bobotkpi`
  MODIFY `idbobotkpi` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbsim_hows`
--
ALTER TABLE `tbsim_hows`
  MODIFY `id_how` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbsim_indikator_hows`
--
ALTER TABLE `tbsim_indikator_hows`
  MODIFY `id_indikator` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbsim_indikator_whats`
--
ALTER TABLE `tbsim_indikator_whats`
  MODIFY `id_indikator` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbsim_kpi`
--
ALTER TABLE `tbsim_kpi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbsim_whats`
--
ALTER TABLE `tbsim_whats`
  MODIFY `id_what` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbso_activity_log`
--
ALTER TABLE `tbso_activity_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbso_approval_harga`
--
ALTER TABLE `tbso_approval_harga`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbso_cancel_partial_request`
--
ALTER TABLE `tbso_cancel_partial_request`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbso_cancel_so_request`
--
ALTER TABLE `tbso_cancel_so_request`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbso_faktur_detail`
--
ALTER TABLE `tbso_faktur_detail`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbso_faktur_h_import`
--
ALTER TABLE `tbso_faktur_h_import`
  MODIFY `id_import_h` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbso_faktur_h_import_detail`
--
ALTER TABLE `tbso_faktur_h_import_detail`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbso_faktur_h_import_pembayaran`
--
ALTER TABLE `tbso_faktur_h_import_pembayaran`
  MODIFY `id_pembayaran_h` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbso_faktur_jurnal`
--
ALTER TABLE `tbso_faktur_jurnal`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbso_faktur_log`
--
ALTER TABLE `tbso_faktur_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbso_faktur_penjualan`
--
ALTER TABLE `tbso_faktur_penjualan`
  MODIFY `id_faktur` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbso_faktur_z_pecah`
--
ALTER TABLE `tbso_faktur_z_pecah`
  MODIFY `id_pecah` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbso_faktur_z_pecah_detail`
--
ALTER TABLE `tbso_faktur_z_pecah_detail`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbso_return_to_sales_request`
--
ALTER TABLE `tbso_return_to_sales_request`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbso_sales_order`
--
ALTER TABLE `tbso_sales_order`
  MODIFY `id_so` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tbso_sales_order_detail`
--
ALTER TABLE `tbso_sales_order_detail`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_access_log`
--
ALTER TABLE `tb_access_log`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_akses_level`
--
ALTER TABLE `tb_akses_level`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_akses_menu`
--
ALTER TABLE `tb_akses_menu`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_auth`
--
ALTER TABLE `tb_auth`
  MODIFY `id_auth` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_barangv2`
--
ALTER TABLE `tb_barangv2`
  MODIFY `id_barang` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_barang_hpp_average`
--
ALTER TABLE `tb_barang_hpp_average`
  MODIFY `id_hpp` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_bobotkpi`
--
ALTER TABLE `tb_bobotkpi`
  MODIFY `idbobotkpi` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_bongkaran`
--
ALTER TABLE `tb_bongkaran`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_bongkaran_checker`
--
ALTER TABLE `tb_bongkaran_checker`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_checker_master`
--
ALTER TABLE `tb_checker_master`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_checklist_kendaraan`
--
ALTER TABLE `tb_checklist_kendaraan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_checklist_kendaraan_detail`
--
ALTER TABLE `tb_checklist_kendaraan_detail`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_checkup_mekanik_kategori`
--
ALTER TABLE `tb_checkup_mekanik_kategori`
  MODIFY `id_kategori` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_checkup_mekanik_kategori_detail`
--
ALTER TABLE `tb_checkup_mekanik_kategori_detail`
  MODIFY `id_detail_kat` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_checkup_mekanik_kategori_foto`
--
ALTER TABLE `tb_checkup_mekanik_kategori_foto`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_customer`
--
ALTER TABLE `tb_customer`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_customer_acak`
--
ALTER TABLE `tb_customer_acak`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_customer_list_undian`
--
ALTER TABLE `tb_customer_list_undian`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_dashboard_section_menus`
--
ALTER TABLE `tb_dashboard_section_menus`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_delivery_trip`
--
ALTER TABLE `tb_delivery_trip`
  MODIFY `id_trip` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_departemen`
--
ALTER TABLE `tb_departemen`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_detail_do`
--
ALTER TABLE `tb_detail_do`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_detail_mutasi`
--
ALTER TABLE `tb_detail_mutasi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_detail_retur_barang`
--
ALTER TABLE `tb_detail_retur_barang`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_det_tracking_driver`
--
ALTER TABLE `tb_det_tracking_driver`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_do`
--
ALTER TABLE `tb_do`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_editlog_faktur`
--
ALTER TABLE `tb_editlog_faktur`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_eviden`
--
ALTER TABLE `tb_eviden`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_eviden_backup`
--
ALTER TABLE `tb_eviden_backup`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_expedisi`
--
ALTER TABLE `tb_expedisi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_faktur_print_template`
--
ALTER TABLE `tb_faktur_print_template`
  MODIFY `id_template` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_feedback`
--
ALTER TABLE `tb_feedback`
  MODIFY `id_feedback` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_gbrupload_cheklist`
--
ALTER TABLE `tb_gbrupload_cheklist`
  MODIFY `id_upload` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_gudang`
--
ALTER TABLE `tb_gudang`
  MODIFY `id_gudang` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_gudang_wilayah`
--
ALTER TABLE `tb_gudang_wilayah`
  MODIFY `id_wilayah` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_hows`
--
ALTER TABLE `tb_hows`
  MODIFY `id_how` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_ics`
--
ALTER TABLE `tb_ics`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_ics_do`
--
ALTER TABLE `tb_ics_do`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_ics_opname`
--
ALTER TABLE `tb_ics_opname`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_ics_po`
--
ALTER TABLE `tb_ics_po`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_ics_supp`
--
ALTER TABLE `tb_ics_supp`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_indikator_hows`
--
ALTER TABLE `tb_indikator_hows`
  MODIFY `id_indikator` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_indikator_whats`
--
ALTER TABLE `tb_indikator_whats`
  MODIFY `id_indikator` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_ipkp`
--
ALTER TABLE `tb_ipkp`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_issue`
--
ALTER TABLE `tb_issue`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_jobdesk`
--
ALTER TABLE `tb_jobdesk`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_karyawan`
--
ALTER TABLE `tb_karyawan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_karyawan_keluarmasuk`
--
ALTER TABLE `tb_karyawan_keluarmasuk`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_kasbon`
--
ALTER TABLE `tb_kasbon`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_kd_system_stock`
--
ALTER TABLE `tb_kd_system_stock`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_konsinyasi_cogs_allocation`
--
ALTER TABLE `tb_konsinyasi_cogs_allocation`
  MODIFY `id_cogs_alloc` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_konsinyasi_faktur`
--
ALTER TABLE `tb_konsinyasi_faktur`
  MODIFY `id_faktur_konsinyasi` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_konsinyasi_lpb_batch_stock`
--
ALTER TABLE `tb_konsinyasi_lpb_batch_stock`
  MODIFY `id_batch_stock` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_konsinyasi_masuk`
--
ALTER TABLE `tb_konsinyasi_masuk`
  MODIFY `id_masuk` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_konsinyasi_masuk_detail`
--
ALTER TABLE `tb_konsinyasi_masuk_detail`
  MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_konsinyasi_settlement`
--
ALTER TABLE `tb_konsinyasi_settlement`
  MODIFY `id_settlement` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_kpi`
--
ALTER TABLE `tb_kpi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_kpi_history`
--
ALTER TABLE `tb_kpi_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_kpi_lock_settings`
--
ALTER TABLE `tb_kpi_lock_settings`
  MODIFY `id_lock` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_kpi_reset_log`
--
ALTER TABLE `tb_kpi_reset_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_kpi_verified`
--
ALTER TABLE `tb_kpi_verified`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_lap_distribusi`
--
ALTER TABLE `tb_lap_distribusi`
  MODIFY `id` int(255) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_loading_kk`
--
ALTER TABLE `tb_loading_kk`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_loading_lk`
--
ALTER TABLE `tb_loading_lk`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_login_log`
--
ALTER TABLE `tb_login_log`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_log_confirm_sales`
--
ALTER TABLE `tb_log_confirm_sales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_log_do`
--
ALTER TABLE `tb_log_do`
  MODIFY `id_log` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_log_ics`
--
ALTER TABLE `tb_log_ics`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_log_mutasi`
--
ALTER TABLE `tb_log_mutasi`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_lpb`
--
ALTER TABLE `tb_lpb`
  MODIFY `id_lpb` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_lpb_batch`
--
ALTER TABLE `tb_lpb_batch`
  MODIFY `id_batch` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_lpb_detail`
--
ALTER TABLE `tb_lpb_detail`
  MODIFY `id_detail_lpb` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_lpb_invoice`
--
ALTER TABLE `tb_lpb_invoice`
  MODIFY `id_lpb_invoice` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_lpb_invoice_detail`
--
ALTER TABLE `tb_lpb_invoice_detail`
  MODIFY `id_lpb_invoice_detail` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_lpb_log`
--
ALTER TABLE `tb_lpb_log`
  MODIFY `id_log` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_lpb_manual_log`
--
ALTER TABLE `tb_lpb_manual_log`
  MODIFY `id_log` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_lpb_price_adjustment`
--
ALTER TABLE `tb_lpb_price_adjustment`
  MODIFY `id_adjustment` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_lpb_price_adjustment_detail`
--
ALTER TABLE `tb_lpb_price_adjustment_detail`
  MODIFY `id_adjustment_detail` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_lpb_revision_request`
--
ALTER TABLE `tb_lpb_revision_request`
  MODIFY `id_request` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_lpb_revision_request_detail`
--
ALTER TABLE `tb_lpb_revision_request_detail`
  MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_lpb_revision_request_log`
--
ALTER TABLE `tb_lpb_revision_request_log`
  MODIFY `id_log` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_master_barang`
--
ALTER TABLE `tb_master_barang`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_master_barang_all`
--
ALTER TABLE `tb_master_barang_all`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_master_change_logs`
--
ALTER TABLE `tb_master_change_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_mbarang`
--
ALTER TABLE `tb_mbarang`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_menu`
--
ALTER TABLE `tb_menu`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_mutasi`
--
ALTER TABLE `tb_mutasi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_notifikasi`
--
ALTER TABLE `tb_notifikasi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_op_driver`
--
ALTER TABLE `tb_op_driver`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_op_helper`
--
ALTER TABLE `tb_op_helper`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_op_plat`
--
ALTER TABLE `tb_op_plat`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_order_tracking_driver`
--
ALTER TABLE `tb_order_tracking_driver`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_pengajuan_od`
--
ALTER TABLE `tb_pengajuan_od`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_pengajuan_od_faktur`
--
ALTER TABLE `tb_pengajuan_od_faktur`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_penilaian_karakter_assignment`
--
ALTER TABLE `tb_penilaian_karakter_assignment`
  MODIFY `id_assignment` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_penilaian_karakter_response`
--
ALTER TABLE `tb_penilaian_karakter_response`
  MODIFY `id_response` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_penilaian_karakter_tetap`
--
ALTER TABLE `tb_penilaian_karakter_tetap`
  MODIFY `id_tetap` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_portal_sso_code`
--
ALTER TABLE `tb_portal_sso_code`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_po_pending`
--
ALTER TABLE `tb_po_pending`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_po_received`
--
ALTER TABLE `tb_po_received`
  MODIFY `id_detail_lpb` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_pre_do`
--
ALTER TABLE `tb_pre_do`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_pre_po_adjustment_log`
--
ALTER TABLE `tb_pre_po_adjustment_log`
  MODIFY `id_log` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_pre_po_diskon_history`
--
ALTER TABLE `tb_pre_po_diskon_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_pre_po_invoice_adjustment`
--
ALTER TABLE `tb_pre_po_invoice_adjustment`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_pricelist_barang`
--
ALTER TABLE `tb_pricelist_barang`
  MODIFY `id_pricelist` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_pricelist_barang_history`
--
ALTER TABLE `tb_pricelist_barang_history`
  MODIFY `id_history` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_pricelist_change_logs`
--
ALTER TABLE `tb_pricelist_change_logs`
  MODIFY `id_log` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_pricelist_qty_headers`
--
ALTER TABLE `tb_pricelist_qty_headers`
  MODIFY `id_header` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_pricelist_qty_values`
--
ALTER TABLE `tb_pricelist_qty_values`
  MODIFY `id_value` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_pricelist_sheet_items`
--
ALTER TABLE `tb_pricelist_sheet_items`
  MODIFY `id_item` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_pricelist_view_config`
--
ALTER TABLE `tb_pricelist_view_config`
  MODIFY `id_config` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_req_opname`
--
ALTER TABLE `tb_req_opname`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_retur_approval_setting`
--
ALTER TABLE `tb_retur_approval_setting`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_retur_barang`
--
ALTER TABLE `tb_retur_barang`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_retur_pembelian`
--
ALTER TABLE `tb_retur_pembelian`
  MODIFY `id_retur_pembelian` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_retur_pembelian_detail`
--
ALTER TABLE `tb_retur_pembelian_detail`
  MODIFY `id_detail_retur_pembelian` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_retur_pembelian_log`
--
ALTER TABLE `tb_retur_pembelian_log`
  MODIFY `id_log` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_rutecs`
--
ALTER TABLE `tb_rutecs`
  MODIFY `id_rute` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_saldo_awal`
--
ALTER TABLE `tb_saldo_awal`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_satuan`
--
ALTER TABLE `tb_satuan`
  MODIFY `id_satuan` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_service_truk`
--
ALTER TABLE `tb_service_truk`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_set_tax`
--
ALTER TABLE `tb_set_tax`
  MODIFY `id_tax` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_sop`
--
ALTER TABLE `tb_sop`
  MODIFY `id_sop` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_sop_approval`
--
ALTER TABLE `tb_sop_approval`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_ss`
--
ALTER TABLE `tb_ss`
  MODIFY `id_poinss` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_sso_identity`
--
ALTER TABLE `tb_sso_identity`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_sspoin`
--
ALTER TABLE `tb_sspoin`
  MODIFY `id_sspoin` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_ss_history`
--
ALTER TABLE `tb_ss_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_ss_simulasi`
--
ALTER TABLE `tb_ss_simulasi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_ss_verified`
--
ALTER TABLE `tb_ss_verified`
  MODIFY `id_ss_verified` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_stock_hold`
--
ALTER TABLE `tb_stock_hold`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_stock_status`
--
ALTER TABLE `tb_stock_status`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_suplier`
--
ALTER TABLE `tb_suplier`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_surat_peringatan`
--
ALTER TABLE `tb_surat_peringatan`
  MODIFY `id_sp` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_tamu`
--
ALTER TABLE `tb_tamu`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_tamu_lby`
--
ALTER TABLE `tb_tamu_lby`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_terima_paket`
--
ALTER TABLE `tb_terima_paket`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_test_market_position`
--
ALTER TABLE `tb_test_market_position`
  MODIFY `id_position` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_test_market_realisasi`
--
ALTER TABLE `tb_test_market_realisasi`
  MODIFY `id_realisasi` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_tim`
--
ALTER TABLE `tb_tim`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_tmp_detaildo`
--
ALTER TABLE `tb_tmp_detaildo`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_tmp_do`
--
ALTER TABLE `tb_tmp_do`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_tmp_lap_distribusi`
--
ALTER TABLE `tb_tmp_lap_distribusi`
  MODIFY `id_lap_dis` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_tmp_mutasi`
--
ALTER TABLE `tb_tmp_mutasi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_tmp_retur_pembelian`
--
ALTER TABLE `tb_tmp_retur_pembelian`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_truck`
--
ALTER TABLE `tb_truck`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_truk`
--
ALTER TABLE `tb_truk`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_user`
--
ALTER TABLE `tb_user`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_users`
--
ALTER TABLE `tb_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_user_dashboard_access`
--
ALTER TABLE `tb_user_dashboard_access`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_user_facility`
--
ALTER TABLE `tb_user_facility`
  MODIFY `id_user_facility` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_user_level_mapping`
--
ALTER TABLE `tb_user_level_mapping`
  MODIFY `id_mapping` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_whats`
--
ALTER TABLE `tb_whats`
  MODIFY `id_what` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_wilayah`
--
ALTER TABLE `tb_wilayah`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

-- --------------------------------------------------------

--
-- Struktur untuk view `hrdga_user`
--
DROP TABLE IF EXISTS `hrdga_user`;

CREATE ALGORITHM=MERGE DEFINER=`u676129830_karismaerp`@`127.0.0.1` SQL SECURITY DEFINER VIEW `hrdga_user`  AS SELECT `hrdga_users`.`id` AS `id`, `hrdga_users`.`nik` AS `nik`, `hrdga_users`.`kode_user` AS `kode_user`, `hrdga_users`.`nama_user` AS `nama_user`, `hrdga_users`.`nama_lengkap` AS `nama_lengkap`, `hrdga_users`.`departemen` AS `departemen`, `hrdga_users`.`jobdesk` AS `jobdesk`, `hrdga_users`.`alamat` AS `alamat`, `hrdga_users`.`tgl_lahir` AS `tgl_lahir`, `hrdga_users`.`username` AS `username`, `hrdga_users`.`password` AS `password`, `hrdga_users`.`akses_lv` AS `akses_lv`, `hrdga_users`.`last_login` AS `last_login`, `hrdga_users`.`create_at` AS `create_at` FROM `hrdga_users` ;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `hrdga_docsdig_access`
--
ALTER TABLE `hrdga_docsdig_access`
  ADD CONSTRAINT `hrdga_docsdig_access_user` FOREIGN KEY (`user_id`) REFERENCES `hrdga_users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `hrdga_docsdig_reminder_reads`
--
ALTER TABLE `hrdga_docsdig_reminder_reads`
  ADD CONSTRAINT `hrdga_docsdig_read_document` FOREIGN KEY (`document_id`) REFERENCES `hrdga_docsdig_documents` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `hrdga_docsdig_read_user` FOREIGN KEY (`user_id`) REFERENCES `hrdga_users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tbhrd_issue_evidences`
--
ALTER TABLE `tbhrd_issue_evidences`
  ADD CONSTRAINT `tbhrd_issue_evidences_ibfk_1` FOREIGN KEY (`issue_id`) REFERENCES `tbhrd_environment_issues` (`id`);

--
-- Ketidakleluasaan untuk tabel `tbhrd_nilai_lingkungan`
--
ALTER TABLE `tbhrd_nilai_lingkungan`
  ADD CONSTRAINT `tbhrd_nilai_lingkungan_fk_location` FOREIGN KEY (`location_id`) REFERENCES `tbhrd_lokasi` (`id`),
  ADD CONSTRAINT `tbhrd_nilai_lingkungan_fk_rating` FOREIGN KEY (`rating_id`) REFERENCES `tbhrd_issue_rating` (`id`),
  ADD CONSTRAINT `tbhrd_nilai_lingkungan_fk_status` FOREIGN KEY (`status_id`) REFERENCES `tbhrd_issue_status` (`id`);

--
-- Ketidakleluasaan untuk tabel `tbkeu_akun`
--
ALTER TABLE `tbkeu_akun`
  ADD CONSTRAINT `fk_tbkeu_akun_klasifikasi` FOREIGN KEY (`id_klasifikasi`) REFERENCES `tbkeu_klasifikasi_akun` (`id_klasifikasi`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tbkeu_akun_parent` FOREIGN KEY (`parent_id`) REFERENCES `tbkeu_akun` (`id_akun`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tbkeu_akun_karismaerp_ref`
--
ALTER TABLE `tbkeu_akun_karismaerp_ref`
  ADD CONSTRAINT `fk_tbkeu_akun_karismaerp_akun` FOREIGN KEY (`id_akun`) REFERENCES `tbkeu_akun` (`id_akun`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tbkeu_akun_karismaerp_batch` FOREIGN KEY (`id_batch`) REFERENCES `tbkeu_karismaerp_import_batch` (`id_batch`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tbkeu_akun_karismaerp_sub` FOREIGN KEY (`id_sub_klasifikasi`) REFERENCES `tbkeu_sub_klasifikasi_akun` (`id_sub_klasifikasi`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tbkeu_closing_balance_account`
--
ALTER TABLE `tbkeu_closing_balance_account`
  ADD CONSTRAINT `fk_closing_balance_akun` FOREIGN KEY (`id_akun`) REFERENCES `tbkeu_akun` (`id_akun`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_closing_balance_header` FOREIGN KEY (`id_closing`) REFERENCES `tbkeu_closing_period` (`id_closing`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tbkeu_closing_config`
--
ALTER TABLE `tbkeu_closing_config`
  ADD CONSTRAINT `fk_closing_config_akun` FOREIGN KEY (`id_akun`) REFERENCES `tbkeu_akun` (`id_akun`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tbkeu_closing_period`
--
ALTER TABLE `tbkeu_closing_period`
  ADD CONSTRAINT `fk_closing_jurnal` FOREIGN KEY (`id_jurnal_penutup`) REFERENCES `tbkeu_jurnal` (`id_jurnal`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_closing_periode` FOREIGN KEY (`id_periode`) REFERENCES `tbkeu_periode_fiskal` (`id_periode`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tbkeu_closing_validation_detail`
--
ALTER TABLE `tbkeu_closing_validation_detail`
  ADD CONSTRAINT `fk_validation_detail_run` FOREIGN KEY (`id_validation_run`) REFERENCES `tbkeu_closing_validation_run` (`id_validation_run`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tbkeu_closing_validation_run`
--
ALTER TABLE `tbkeu_closing_validation_run`
  ADD CONSTRAINT `fk_validation_closing` FOREIGN KEY (`id_closing`) REFERENCES `tbkeu_closing_period` (`id_closing`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tbkeu_jurnal`
--
ALTER TABLE `tbkeu_jurnal`
  ADD CONSTRAINT `fk_tbkeu_jurnal_jenis` FOREIGN KEY (`id_jenis_jurnal`) REFERENCES `tbkeu_jenis_jurnal` (`id_jenis_jurnal`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tbkeu_jurnal_periode` FOREIGN KEY (`id_periode`) REFERENCES `tbkeu_periode_fiskal` (`id_periode`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tbkeu_jurnal_reversal` FOREIGN KEY (`reversal_of_journal_id`) REFERENCES `tbkeu_jurnal` (`id_jurnal`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tbkeu_jurnal_detail`
--
ALTER TABLE `tbkeu_jurnal_detail`
  ADD CONSTRAINT `fk_tbkeu_jurnal_detail_akun` FOREIGN KEY (`id_akun`) REFERENCES `tbkeu_akun` (`id_akun`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tbkeu_jurnal_detail_jurnal` FOREIGN KEY (`id_jurnal`) REFERENCES `tbkeu_jurnal` (`id_jurnal`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tbkeu_jurnal_log`
--
ALTER TABLE `tbkeu_jurnal_log`
  ADD CONSTRAINT `fk_tbkeu_jurnal_log_jurnal` FOREIGN KEY (`id_jurnal`) REFERENCES `tbkeu_jurnal` (`id_jurnal`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tbkeu_karismaerp_kelompok_jurnal`
--
ALTER TABLE `tbkeu_karismaerp_kelompok_jurnal`
  ADD CONSTRAINT `fk_tbkeu_karismaerp_kelompok_batch` FOREIGN KEY (`id_batch`) REFERENCES `tbkeu_karismaerp_import_batch` (`id_batch`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tbkeu_kas_keluar_detail`
--
ALTER TABLE `tbkeu_kas_keluar_detail`
  ADD CONSTRAINT `tbkeu_kas_keluar_detail_ibfk_1` FOREIGN KEY (`id_kas_keluar`) REFERENCES `tbkeu_kas_keluar` (`id_kas_keluar`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tbkeu_kas_masuk_detail`
--
ALTER TABLE `tbkeu_kas_masuk_detail`
  ADD CONSTRAINT `tbkeu_kas_masuk_detail_ibfk_1` FOREIGN KEY (`id_kas_masuk`) REFERENCES `tbkeu_kas_masuk` (`id_kas_masuk`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tbkeu_mapping_akun`
--
ALTER TABLE `tbkeu_mapping_akun`
  ADD CONSTRAINT `fk_tbkeu_mapping_akun` FOREIGN KEY (`id_akun`) REFERENCES `tbkeu_akun` (`id_akun`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tbkeu_pembayaran`
--
ALTER TABLE `tbkeu_pembayaran`
  ADD CONSTRAINT `fk_tbkeu_pembayaran_jurnal` FOREIGN KEY (`id_jurnal`) REFERENCES `tbkeu_jurnal` (`id_jurnal`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tbkeu_pembayaran_alokasi`
--
ALTER TABLE `tbkeu_pembayaran_alokasi`
  ADD CONSTRAINT `fk_tbkeu_payment_alloc_payment` FOREIGN KEY (`id_pembayaran`) REFERENCES `tbkeu_pembayaran` (`id_pembayaran`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tbkeu_penyesuaian_barang_detail`
--
ALTER TABLE `tbkeu_penyesuaian_barang_detail`
  ADD CONSTRAINT `tbkeu_penyesuaian_barang_detail_ibfk_1` FOREIGN KEY (`id_penyesuaian`) REFERENCES `tbkeu_penyesuaian_barang` (`id_penyesuaian`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tbkeu_periode_fiskal_log`
--
ALTER TABLE `tbkeu_periode_fiskal_log`
  ADD CONSTRAINT `fk_tbkeu_periode_log_periode` FOREIGN KEY (`id_periode`) REFERENCES `tbkeu_periode_fiskal` (`id_periode`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tbkeu_posting_exception`
--
ALTER TABLE `tbkeu_posting_exception`
  ADD CONSTRAINT `fk_tbkeu_exception_jurnal` FOREIGN KEY (`id_jurnal`) REFERENCES `tbkeu_jurnal` (`id_jurnal`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tbkeu_reopen_approval_log`
--
ALTER TABLE `tbkeu_reopen_approval_log`
  ADD CONSTRAINT `fk_reopen_approval_request` FOREIGN KEY (`id_reopen`) REFERENCES `tbkeu_reopen_request` (`id_reopen`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tbkeu_reopen_request`
--
ALTER TABLE `tbkeu_reopen_request`
  ADD CONSTRAINT `fk_reopen_closing` FOREIGN KEY (`id_closing`) REFERENCES `tbkeu_closing_period` (`id_closing`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reopen_period` FOREIGN KEY (`id_periode`) REFERENCES `tbkeu_periode_fiskal` (`id_periode`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tbkeu_report_rule_akun`
--
ALTER TABLE `tbkeu_report_rule_akun`
  ADD CONSTRAINT `fk_tbkeu_report_rule_akun` FOREIGN KEY (`id_akun`) REFERENCES `tbkeu_akun` (`id_akun`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tbkeu_report_rule_batch` FOREIGN KEY (`id_batch`) REFERENCES `tbkeu_karismaerp_import_batch` (`id_batch`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tbkeu_saldo_awal_akun`
--
ALTER TABLE `tbkeu_saldo_awal_akun`
  ADD CONSTRAINT `fk_tbkeu_saldo_awal_akun` FOREIGN KEY (`id_akun`) REFERENCES `tbkeu_akun` (`id_akun`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tbkeu_sub_klasifikasi_akun`
--
ALTER TABLE `tbkeu_sub_klasifikasi_akun`
  ADD CONSTRAINT `fk_tbkeu_sub_klasifikasi_batch` FOREIGN KEY (`id_batch`) REFERENCES `tbkeu_karismaerp_import_batch` (`id_batch`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tbkeu_sub_klasifikasi_header` FOREIGN KEY (`id_akun_header`) REFERENCES `tbkeu_akun` (`id_akun`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tbkeu_sub_klasifikasi_klasifikasi` FOREIGN KEY (`id_klasifikasi`) REFERENCES `tbkeu_klasifikasi_akun` (`id_klasifikasi`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tbpo_formula_result`
--
ALTER TABLE `tbpo_formula_result`
  ADD CONSTRAINT `tbpo_formula_result_ibfk_1` FOREIGN KEY (`id_formula`) REFERENCES `tbpo_formula` (`id_formula`);

--
-- Ketidakleluasaan untuk tabel `tbpo_formula_variable`
--
ALTER TABLE `tbpo_formula_variable`
  ADD CONSTRAINT `tbpo_formula_variable_ibfk_1` FOREIGN KEY (`id_formula`) REFERENCES `tbpo_formula` (`id_formula`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tbso_cancel_partial_request`
--
ALTER TABLE `tbso_cancel_partial_request`
  ADD CONSTRAINT `fk_cpreq_id_so` FOREIGN KEY (`id_so`) REFERENCES `tbso_sales_order` (`id_so`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_cpreq_id_so_detail` FOREIGN KEY (`id_so_detail`) REFERENCES `tbso_sales_order_detail` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tbso_faktur_jurnal`
--
ALTER TABLE `tbso_faktur_jurnal`
  ADD CONSTRAINT `fk_faktur_jurnal_id` FOREIGN KEY (`id_faktur`) REFERENCES `tbso_faktur_penjualan` (`id_faktur`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tb_checklist_kendaraan_detail`
--
ALTER TABLE `tb_checklist_kendaraan_detail`
  ADD CONSTRAINT `tb_checklist_kendaraan_detail_ibfk_1` FOREIGN KEY (`checklist_id`) REFERENCES `tb_checklist_kendaraan` (`id`);

--
-- Ketidakleluasaan untuk tabel `tb_pengajuan_od_faktur`
--
ALTER TABLE `tb_pengajuan_od_faktur`
  ADD CONSTRAINT `tb_pengajuan_od_faktur_ibfk_1` FOREIGN KEY (`id_pengajuan`) REFERENCES `tb_pengajuan_od` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
