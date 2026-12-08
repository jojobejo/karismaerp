-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Waktu pembuatan: 08 Des 2026 pada 08.39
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
  `id` int(11) UNSIGNED NOT NULL,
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
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbso_sales_order`
--

CREATE TABLE `tbso_sales_order` (
  `id_so` int(11) NOT NULL,
  `no_so` varchar(30) DEFAULT NULL,
  `no_faktur` varchar(30) DEFAULT NULL,
  `tanggal_transaksi` date NOT NULL,
  `kd_customer` varchar(50) DEFAULT NULL,
  `customer_name` varchar(150) NOT NULL,
  `gudang_id` varchar(30) NOT NULL,
  `jumlah_item` int(11) NOT NULL DEFAULT 0,
  `total_tonase` decimal(15,3) NOT NULL DEFAULT 0.000,
  `total_kubikasi` decimal(15,5) NOT NULL DEFAULT 0.00000,
  `batas_tonase` decimal(15,3) DEFAULT NULL,
  `batas_kubikasi` decimal(15,5) DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'draft',
  `catatan` text DEFAULT NULL,
  `create_by` varchar(50) NOT NULL,
  `create_at` datetime NOT NULL DEFAULT current_timestamp(),
  `update_by` varchar(50) DEFAULT NULL,
  `update_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbso_sales_order_detail`
--

CREATE TABLE `tbso_sales_order_detail` (
  `id` int(11) NOT NULL,
  `no_so` varchar(30) NOT NULL,
  `ref_no` varchar(50) DEFAULT NULL,
  `no_faktur` varchar(30) DEFAULT NULL,
  `produk_id` varchar(50) NOT NULL,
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
  `total_harga` decimal(18,2) NOT NULL,
  `berat_gram` decimal(12,4) NOT NULL DEFAULT 0.0000,
  `kubikasi_m3` decimal(12,6) NOT NULL DEFAULT 0.000000,
  `kode_akun` varchar(20) DEFAULT NULL,
  `approve_by` varchar(255) DEFAULT NULL,
  `create_at` datetime NOT NULL DEFAULT current_timestamp(),
  `create_by` varchar(50) NOT NULL,
  `qty_delivered` decimal(15,3) DEFAULT 0.000
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tbso_stock_reservation`
--

CREATE TABLE `tbso_stock_reservation` (
  `id` int(11) NOT NULL,
  `no_so` varchar(30) NOT NULL,
  `no_faktur` varchar(30) DEFAULT NULL,
  `id_so_detail` int(11) NOT NULL,
  `kd_barang` varchar(50) NOT NULL,
  `exp_date` varchar(15) NOT NULL,
  `no_lot` varchar(50) DEFAULT NULL,
  `gudang_id` varchar(30) NOT NULL,
  `qty_reserved` decimal(15,3) NOT NULL,
  `status` enum('active','released') NOT NULL DEFAULT 'active',
  `create_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
  `karakteristik_kios` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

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
-- Struktur dari tabel `tb_dailystock`
--

CREATE TABLE `tb_dailystock` (
  `id` int(11) NOT NULL,
  `kd_suplier` varchar(25) NOT NULL,
  `kd_barang` varchar(25) NOT NULL,
  `gudang` text NOT NULL,
  `qty` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_dailystock_global`
--

CREATE TABLE `tb_dailystock_global` (
  `id` int(11) NOT NULL,
  `kd_suplier` varchar(25) NOT NULL,
  `kd_barang` varchar(25) NOT NULL,
  `gudang` text NOT NULL,
  `qty` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_departemen`
--

CREATE TABLE `tb_departemen` (
  `id` int(11) NOT NULL,
  `nama_departemen` varchar(100) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
  `last_action` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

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
  `sales_confirm_note` text DEFAULT NULL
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
  `akses_lv` int(2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_kd_system_stock`
--

CREATE TABLE `tb_kd_system_stock` (
  `id` int(11) NOT NULL,
  `kd_system` varchar(25) NOT NULL,
  `nama_barang` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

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
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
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
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci COMMENT='Data loading jalur LK';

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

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
  `keterangan` text DEFAULT NULL,
  `input_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
  `input_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_lpb_log`
--

CREATE TABLE `tb_lpb_log` (
  `id_log` int(11) NOT NULL,
  `kd_po` varchar(50) NOT NULL,
  `no_invoice` varchar(100) DEFAULT NULL,
  `action_type` enum('CREATE_INVOICE','UPDATE_INVOICE') NOT NULL,
  `keterangan` text DEFAULT NULL,
  `dilakukan_oleh` varchar(100) NOT NULL,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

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
-- Struktur dari tabel `tb_pemenang`
--

CREATE TABLE `tb_pemenang` (
  `id` int(10) NOT NULL,
  `kat_undi` varchar(25) NOT NULL,
  `noundi` int(12) NOT NULL,
  `nama_win` text NOT NULL,
  `ket_undi` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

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
-- Struktur dari tabel `tb_pnd_do`
--

CREATE TABLE `tb_pnd_do` (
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
  `create_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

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
  `qty_order` int(12) NOT NULL,
  `qty_order_success` int(12) NOT NULL,
  `qty_kurang` int(12) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
-- Struktur dari tabel `tb_pre_po`
--

CREATE TABLE `tb_pre_po` (
  `id_pre_po` int(11) NOT NULL,
  `no_po` text NOT NULL,
  `kd_po` varchar(50) NOT NULL,
  `tgl_transaksi` text NOT NULL,
  `kd_suplier` varchar(35) NOT NULL,
  `kd_barang` varchar(35) NOT NULL,
  `satuan` text NOT NULL,
  `qty` int(11) NOT NULL,
  `hrg_satuan` int(15) NOT NULL,
  `harga_total` int(15) NOT NULL,
  `status` int(2) NOT NULL,
  `create_at` datetime NOT NULL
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_qty_lot`
--

CREATE TABLE `tb_qty_lot` (
  `id` int(11) NOT NULL,
  `kd_barang` varchar(25) NOT NULL,
  `nm_barang` varchar(255) NOT NULL,
  `gudang` text NOT NULL,
  `qty` int(11) NOT NULL,
  `unit` text NOT NULL,
  `no_lot` text NOT NULL,
  `exp_date` text NOT NULL,
  `suplier` varchar(25) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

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
-- Struktur dari tabel `tb_rutecs`
--

CREATE TABLE `tb_rutecs` (
  `id_rute` int(11) NOT NULL,
  `kd_rute` text NOT NULL,
  `keterangan` text NOT NULL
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
  `id_satuan` int(5) NOT NULL,
  `nm_satuan` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tb_set_tax`
--

CREATE TABLE `tb_set_tax` (
  `id_tax` int(5) NOT NULL,
  `nm_tax` int(5) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
  `is_prioritas` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
  `satuan` int(2) NOT NULL,
  `sumber` enum('MUTASI','SO','ORDER') DEFAULT NULL,
  `status` enum('HOLD','RELEASE','CANCEL') DEFAULT 'HOLD',
  `input_by` varchar(20) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `released_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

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
-- Struktur dari tabel `tb_tim`
--

CREATE TABLE `tb_tim` (
  `id` int(11) NOT NULL,
  `nama_tim` varchar(100) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
  `create_at` datetime NOT NULL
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
-- Struktur dari tabel `tb_tmp_mutasi`
--

CREATE TABLE `tb_tmp_mutasi` (
  `id` int(11) NOT NULL,
  `nama_barang` text NOT NULL,
  `exp_date` text NOT NULL,
  `qty` int(11) NOT NULL,
  `satuan_id` int(11) NOT NULL,
  `user_inputer` varchar(25) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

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
  `crete_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
  `default_redirect` varchar(180) DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
-- Struktur dari tabel `trashbin_do`
--

CREATE TABLE `trashbin_do` (
  `id` int(11) NOT NULL,
  `tgl_inputer` text NOT NULL,
  `kd_faktur` varchar(25) NOT NULL,
  `kd_customer` varchar(25) NOT NULL,
  `kd_barang` varchar(25) NOT NULL,
  `qty` int(11) NOT NULL,
  `satuan` text NOT NULL,
  `no_lot` text NOT NULL,
  `tgl_exp` text NOT NULL,
  `upload_sts` text NOT NULL,
  `create_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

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
-- Indeks untuk tabel `tberp_stock_batch`
--
ALTER TABLE `tberp_stock_batch`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_batch` (`kd_barang`,`gudang_id`,`no_lot`,`expired_date`),
  ADD UNIQUE KEY `uniq_batch_1` (`kd_barang`,`gudang_id`,`no_lot`,`expired_date`);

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
-- Indeks untuk tabel `tbso_sales_order`
--
ALTER TABLE `tbso_sales_order`
  ADD PRIMARY KEY (`id_so`),
  ADD KEY `idx_so_status` (`status`),
  ADD KEY `idx_so_tanggal` (`tanggal_transaksi`),
  ADD KEY `idx_so_no_so` (`no_so`);

--
-- Indeks untuk tabel `tbso_sales_order_detail`
--
ALTER TABLE `tbso_sales_order_detail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sod_idso` (`no_so`),
  ADD KEY `idx_sod_barang` (`kd_barang`);

--
-- Indeks untuk tabel `tbso_stock_reservation`
--
ALTER TABLE `tbso_stock_reservation`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_res_so` (`no_so`),
  ADD KEY `idx_res_barang` (`kd_barang`,`exp_date`,`gudang_id`);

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
-- Indeks untuk tabel `tb_barangv2`
--
ALTER TABLE `tb_barangv2`
  ADD PRIMARY KEY (`id_barang`),
  ADD KEY `kode_barang` (`kode_barang`),
  ADD KEY `nama_barang` (`nama_barang`(768)),
  ADD KEY `nama_suplier` (`nama_suplier`(768)),
  ADD KEY `produk_fokus` (`produk_fokus`);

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
-- Indeks untuk tabel `tb_customer`
--
ALTER TABLE `tb_customer`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_customer` (`kd_customer`),
  ADD KEY `idx_customer` (`kd_customer`);

--
-- Indeks untuk tabel `tb_customer_list_undian`
--
ALTER TABLE `tb_customer_list_undian`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_dailystock`
--
ALTER TABLE `tb_dailystock`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_dailystock_global`
--
ALTER TABLE `tb_dailystock_global`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_suplier` (`kd_suplier`),
  ADD KEY `fk_barang` (`kd_barang`) USING BTREE;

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
-- Indeks untuk tabel `tb_feedback`
--
ALTER TABLE `tb_feedback`
  ADD PRIMARY KEY (`id_feedback`),
  ADD KEY `id_user_pemberi` (`id_user_pemberi`),
  ADD KEY `id_user_penerima` (`id_user_penerima`),
  ADD KEY `bulan` (`bulan`);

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
-- Indeks untuk tabel `tb_kd_system_stock`
--
ALTER TABLE `tb_kd_system_stock`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_kdsystem` (`kd_system`);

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
  ADD PRIMARY KEY (`id_detail_lpb`);

--
-- Indeks untuk tabel `tb_lpb_log`
--
ALTER TABLE `tb_lpb_log`
  ADD PRIMARY KEY (`id_log`);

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
-- Indeks untuk tabel `tb_pemenang`
--
ALTER TABLE `tb_pemenang`
  ADD PRIMARY KEY (`id`);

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
-- Indeks untuk tabel `tb_pnd_do`
--
ALTER TABLE `tb_pnd_do`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_customer` (`kd_customer`),
  ADD KEY `fk_faktur` (`kd_faktur`),
  ADD KEY `kd_barang` (`kd_barang`),
  ADD KEY `fk_do` (`kd_do`);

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
-- Indeks untuk tabel `tb_pre_po`
--
ALTER TABLE `tb_pre_po`
  ADD PRIMARY KEY (`id_pre_po`);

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
-- Indeks untuk tabel `tb_qty_lot`
--
ALTER TABLE `tb_qty_lot`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_barang` (`kd_barang`),
  ADD KEY `fk_nmbarang` (`nm_barang`),
  ADD KEY `fk_lot` (`no_lot`(768)),
  ADD KEY `fk_expdate` (`exp_date`(768)),
  ADD KEY `fk_suplier` (`suplier`);

--
-- Indeks untuk tabel `tb_req_opname`
--
ALTER TABLE `tb_req_opname`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tb_retur_barang`
--
ALTER TABLE `tb_retur_barang`
  ADD PRIMARY KEY (`id`);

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
-- Indeks untuk tabel `tb_tmp_mutasi`
--
ALTER TABLE `tb_tmp_mutasi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_inputer`),
  ADD KEY `idx_barang_exp` (`nama_barang`(255),`exp_date`(255)) USING BTREE;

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
-- Indeks untuk tabel `trashbin_do`
--
ALTER TABLE `trashbin_do`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_customer` (`kd_customer`),
  ADD KEY `fk_faktur` (`kd_faktur`),
  ADD KEY `kd_barang` (`kd_barang`);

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
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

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
-- AUTO_INCREMENT untuk tabel `tbso_stock_reservation`
--
ALTER TABLE `tbso_stock_reservation`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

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
-- AUTO_INCREMENT untuk tabel `tb_barangv2`
--
ALTER TABLE `tb_barangv2`
  MODIFY `id_barang` int(11) NOT NULL AUTO_INCREMENT;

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
-- AUTO_INCREMENT untuk tabel `tb_customer`
--
ALTER TABLE `tb_customer`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_customer_list_undian`
--
ALTER TABLE `tb_customer_list_undian`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_dailystock`
--
ALTER TABLE `tb_dailystock`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_dailystock_global`
--
ALTER TABLE `tb_dailystock_global`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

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
-- AUTO_INCREMENT untuk tabel `tb_feedback`
--
ALTER TABLE `tb_feedback`
  MODIFY `id_feedback` int(11) NOT NULL AUTO_INCREMENT;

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
-- AUTO_INCREMENT untuk tabel `tb_kd_system_stock`
--
ALTER TABLE `tb_kd_system_stock`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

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
-- AUTO_INCREMENT untuk tabel `tb_lpb_log`
--
ALTER TABLE `tb_lpb_log`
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
-- AUTO_INCREMENT untuk tabel `tb_pemenang`
--
ALTER TABLE `tb_pemenang`
  MODIFY `id` int(10) NOT NULL AUTO_INCREMENT;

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
-- AUTO_INCREMENT untuk tabel `tb_pnd_do`
--
ALTER TABLE `tb_pnd_do`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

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
-- AUTO_INCREMENT untuk tabel `tb_pre_po`
--
ALTER TABLE `tb_pre_po`
  MODIFY `id_pre_po` int(11) NOT NULL AUTO_INCREMENT;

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
-- AUTO_INCREMENT untuk tabel `tb_qty_lot`
--
ALTER TABLE `tb_qty_lot`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_req_opname`
--
ALTER TABLE `tb_req_opname`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_retur_barang`
--
ALTER TABLE `tb_retur_barang`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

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
  MODIFY `id_satuan` int(5) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_set_tax`
--
ALTER TABLE `tb_set_tax`
  MODIFY `id_tax` int(5) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tb_sop`
--
ALTER TABLE `tb_sop`
  MODIFY `id_sop` int(11) NOT NULL AUTO_INCREMENT;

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
-- AUTO_INCREMENT untuk tabel `tb_tmp_mutasi`
--
ALTER TABLE `tb_tmp_mutasi`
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
-- AUTO_INCREMENT untuk tabel `trashbin_do`
--
ALTER TABLE `trashbin_do`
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
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
