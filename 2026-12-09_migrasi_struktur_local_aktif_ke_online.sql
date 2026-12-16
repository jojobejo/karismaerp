-- Migrasi struktur lokal aktif ke database online berdasarkan dump online 2026-12-09.
-- Sumber lokal: database MySQL aktif kiucoid_karismaerp_local.
-- Target: u676129830_karismaerp.
-- Hanya membuat tabel yang belum ada dan menambah kolom yang belum ada.
-- Definisi kolom yang sudah ada tetapi berbeda tidak diubah untuk menjaga data.
-- Ambil backup penuh database online sebelum menjalankan migrasi.
-- Jalankan pada database online yang benar, idealnya saat aplikasi maintenance.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- A. Tabel lokal aktif yang belum ada di dump online
-- Tabel baru: `cctv_tracking`
CREATE TABLE IF NOT EXISTS `cctv_tracking` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tgl` date NOT NULL,
  `lokasi` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_kamera` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip_kamera` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('Online','Offline') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Offline',
  `status_rekaman` enum('Terekam','Tidak') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Tidak',
  `keterangan` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tgl` (`tgl`),
  KEY `idx_lokasi` (`lokasi`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `stockopname_master`
CREATE TABLE IF NOT EXISTS `stockopname_master` (
  `id` int NOT NULL AUTO_INCREMENT,
  `kode_barang` varchar(30) NOT NULL,
  `nama_barang` text NOT NULL,
  `qty` int NOT NULL,
  `qty_pcs` int NOT NULL,
  `qty_box` int NOT NULL,
  `expired_date` text NOT NULL,
  `no_lot` text NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_kdbarang` (`kode_barang`),
  KEY `fk_nmbarang` (`nama_barang`(768)),
  KEY `fk_expired_date` (`expired_date`(768)),
  KEY `fk_lotbr` (`no_lot`(768))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `stockopname_master_box`
CREATE TABLE IF NOT EXISTS `stockopname_master_box` (
  `id` int NOT NULL AUTO_INCREMENT,
  `kode_barang` varchar(30) NOT NULL,
  `nama_barang` text NOT NULL,
  `qty` int NOT NULL,
  `qty_pcs` int NOT NULL,
  `qty_box` int NOT NULL,
  `expired_date` text NOT NULL,
  `no_lot` text NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_kdbarang` (`kode_barang`),
  KEY `fk_nmbarang` (`nama_barang`(768)),
  KEY `fk_expired_date` (`expired_date`(768)),
  KEY `fk_lotbr` (`no_lot`(768))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_access_log`
CREATE TABLE IF NOT EXISTS `tb_access_log` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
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
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_created_at` (`created_at`),
  KEY `idx_ip_address` (`ip_address`),
  KEY `idx_username` (`username`),
  KEY `idx_device_type` (`device_type`),
  KEY `idx_city` (`city`),
  KEY `idx_district` (`district`),
  KEY `idx_country` (`country`),
  KEY `idx_location_source` (`location_source`)
) ENGINE=InnoDB AUTO_INCREMENT=53071 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_akses_level`
CREATE TABLE IF NOT EXISTS `tb_akses_level` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nama_level` varchar(100) NOT NULL,
  `kode_level` varchar(50) NOT NULL,
  `deskripsi` text,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_akses_menu`
CREATE TABLE IF NOT EXISTS `tb_akses_menu` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `akses_lv_id` int DEFAULT NULL,
  `id_menu` int NOT NULL DEFAULT '0',
  `menu_id` int DEFAULT NULL,
  `can_view` tinyint(1) DEFAULT '0',
  `can_add` tinyint(1) DEFAULT '0',
  `can_edit` tinyint(1) DEFAULT '0',
  `can_delete` tinyint(1) DEFAULT '0',
  `can_approve` tinyint(1) DEFAULT '0',
  `can_print` tinyint(1) DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `akses_lv_id` (`akses_lv_id`),
  KEY `menu_id` (`menu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_api_clients`
CREATE TABLE IF NOT EXISTS `tb_api_clients` (
  `id` int unsigned NOT NULL,
  `client_name` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `client_code` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `api_key` varchar(128) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `scopes` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'master_barang:read,master_barang:write,master_supplier:read,master_supplier:write',
  `allowed_ips` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `last_used_at` datetime DEFAULT NULL,
  `last_used_ip` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_auth`
CREATE TABLE IF NOT EXISTS `tb_auth` (
  `id_auth` int NOT NULL AUTO_INCREMENT,
  `id_user` int NOT NULL,
  `password` varchar(255) NOT NULL,
  `level` int NOT NULL,
  PRIMARY KEY (`id_auth`)
) ENGINE=InnoDB AUTO_INCREMENT=149 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_auth_backup_20260610_072706`
CREATE TABLE IF NOT EXISTS `tb_auth_backup_20260610_072706` (
  `id_auth` int NOT NULL DEFAULT '0',
  `id_user` int NOT NULL,
  `password` varchar(255) NOT NULL,
  `level` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_barang_hpp_average`
CREATE TABLE IF NOT EXISTS `tb_barang_hpp_average` (
  `id_hpp` int NOT NULL AUTO_INCREMENT,
  `kd_barang` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_qty_lpb` decimal(18,2) NOT NULL DEFAULT '0.00',
  `total_nilai_lpb` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `hpp_avg_dpp` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `hpp_avg_inc_ppn` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `last_lpb_id` int DEFAULT NULL,
  `last_lpb_date` date DEFAULT NULL,
  `last_updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_hpp`),
  UNIQUE KEY `uk_kd_barang` (`kd_barang`),
  KEY `idx_last_updated` (`last_updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_checker_master`
CREATE TABLE IF NOT EXISTS `tb_checker_master` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nik` varchar(50) NOT NULL,
  `username` varchar(100) NOT NULL DEFAULT '',
  `nama_lngkp` varchar(255) NOT NULL,
  `departement` varchar(100) NOT NULL DEFAULT 'LOGISTIC',
  `bagian` varchar(100) NOT NULL DEFAULT '',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nik` (`nik`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_checklist_kendaraan`
CREATE TABLE IF NOT EXISTS `tb_checklist_kendaraan` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tanggal_check` date NOT NULL,
  `driver` varchar(100) DEFAULT NULL,
  `nopol` varchar(20) DEFAULT NULL,
  `no_lambung` varchar(50) DEFAULT NULL,
  `kilometer` int DEFAULT NULL,
  `inputer` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=994 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_checklist_kendaraan_detail`
CREATE TABLE IF NOT EXISTS `tb_checklist_kendaraan_detail` (
  `id` int NOT NULL AUTO_INCREMENT,
  `checklist_id` int NOT NULL,
  `nama_part` varchar(100) DEFAULT NULL,
  `kondisi` enum('BAIK','TIDAK BAIK') DEFAULT 'BAIK',
  `keterangan` varchar(255) DEFAULT NULL,
  `kategori` varchar(50) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `checklist_id` (`checklist_id`),
  CONSTRAINT `tb_checklist_kendaraan_detail_ibfk_1` FOREIGN KEY (`checklist_id`) REFERENCES `tb_checklist_kendaraan` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=23833 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_checkup_mekanik_kategori`
CREATE TABLE IF NOT EXISTS `tb_checkup_mekanik_kategori` (
  `id_kategori` int NOT NULL AUTO_INCREMENT,
  `nm_kategori` text NOT NULL,
  PRIMARY KEY (`id_kategori`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_checkup_mekanik_kategori_detail`
CREATE TABLE IF NOT EXISTS `tb_checkup_mekanik_kategori_detail` (
  `id_detail_kat` int NOT NULL AUTO_INCREMENT,
  `id_kategori` int NOT NULL,
  `nm_detail` text NOT NULL,
  PRIMARY KEY (`id_detail_kat`)
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_checkup_mekanik_kategori_foto`
CREATE TABLE IF NOT EXISTS `tb_checkup_mekanik_kategori_foto` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_ckup` int NOT NULL,
  `id_kategori` int NOT NULL,
  `foto` varchar(255) NOT NULL,
  `input_by` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ckup` (`id_ckup`),
  KEY `idx_kategori` (`id_kategori`)
) ENGINE=InnoDB AUTO_INCREMENT=59 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_customer_acak`
CREATE TABLE IF NOT EXISTS `tb_customer_acak` (
  `id` int NOT NULL AUTO_INCREMENT,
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
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_kd_customer` (`kd_customer`),
  KEY `idx_nama_toko` (`nama_toko`),
  KEY `idx_kd_customer_induk` (`kd_customer_induk`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_dashboard_section_menus`
CREATE TABLE IF NOT EXISTS `tb_dashboard_section_menus` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `section_key` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `menu_key` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_visible` tinyint(1) NOT NULL DEFAULT '1' COMMENT '1 = Ditampilkan, 0 = Disembunyikan',
  `sort_order` int NOT NULL DEFAULT '0',
  `updated_by` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_section_menu` (`section_key`,`menu_key`),
  KEY `idx_section_key` (`section_key`)
) ENGINE=InnoDB AUTO_INCREMENT=160 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_delivery_trip`
CREATE TABLE IF NOT EXISTS `tb_delivery_trip` (
  `id_trip` int NOT NULL AUTO_INCREMENT,
  `kode_trip` varchar(40) NOT NULL,
  `kd_rute` varchar(50) NOT NULL,
  `tgl_pengiriman` date NOT NULL,
  `nolambung` varchar(100) DEFAULT NULL,
  `driver` varchar(100) DEFAULT NULL,
  `kapasitas_tonase` decimal(15,3) NOT NULL DEFAULT '7.000',
  `kapasitas_kubikasi` decimal(15,5) NOT NULL DEFAULT '9.00000',
  `status` enum('DRAFT','VERIFIKASI','SIAP_LOADING','PROSES_LOADING','PROSES_FAKTUR','SIAP_BERANGKAT','MENUNGGU_TAMBAHAN','PROSES_TAMBAHAN','DITUTUP','BERANGKAT','SELESAI') NOT NULL DEFAULT 'DRAFT',
  `additional_load_deadline` datetime DEFAULT NULL,
  `opened_additional_by` varchar(100) DEFAULT NULL,
  `opened_additional_at` datetime DEFAULT NULL,
  `closed_by` varchar(100) DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  `created_by` varchar(100) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_trip`),
  UNIQUE KEY `uk_delivery_trip_code` (`kode_trip`),
  KEY `idx_delivery_trip_route_status` (`kd_rute`,`status`),
  KEY `idx_delivery_trip_date` (`tgl_pengiriman`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_departemen`
CREATE TABLE IF NOT EXISTS `tb_departemen` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nama_departemen` varchar(100) NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_det_tracking_driver`
CREATE TABLE IF NOT EXISTS `tb_det_tracking_driver` (
  `id` int NOT NULL AUTO_INCREMENT,
  `norut` int NOT NULL,
  `kd_deliveri` varchar(25) NOT NULL,
  `tgl_jalan` text NOT NULL,
  `kd_driver` varchar(25) NOT NULL,
  `kd_helper` varchar(25) NOT NULL,
  `kd_truk` varchar(25) NOT NULL,
  `destinasi` text NOT NULL,
  `jml_kios` int NOT NULL,
  `tonase` double NOT NULL,
  `kubikasi` double NOT NULL,
  `sts_driver` varchar(25) NOT NULL,
  `keterangan` text NOT NULL,
  `nm_toko` text NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_detail_mutasi`
CREATE TABLE IF NOT EXISTS `tb_detail_mutasi` (
  `id` int NOT NULL AUTO_INCREMENT,
  `noreff` varchar(255) NOT NULL,
  `tgl_transaksi` text NOT NULL,
  `gdg_asal` int NOT NULL,
  `gdg_mutasi` int NOT NULL,
  `kode_barang` varchar(255) NOT NULL,
  `kode_barang_zahir` varchar(50) NOT NULL,
  `nama_barang` text NOT NULL,
  `exp_date` text NOT NULL,
  `qty` int NOT NULL,
  `satuan` int NOT NULL,
  `input_by` text NOT NULL,
  `create_at` text NOT NULL,
  `last_action` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `no_lot` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_mutasi_out` (`gdg_asal`,`kode_barang`,`exp_date`(30)),
  KEY `idx_mutasi_in` (`gdg_mutasi`,`kode_barang`,`exp_date`(30),`kode_barang_zahir`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_eviden_backup`
CREATE TABLE IF NOT EXISTS `tb_eviden_backup` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int NOT NULL,
  `nama_eviden` varchar(255) NOT NULL,
  `namafoto` varchar(200) NOT NULL,
  `keterangan` text NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_expedisi`
CREATE TABLE IF NOT EXISTS `tb_expedisi` (
  `id` int NOT NULL AUTO_INCREMENT,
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
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2028 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_faktur_print_template`
CREATE TABLE IF NOT EXISTS `tb_faktur_print_template` (
  `id_template` int NOT NULL AUTO_INCREMENT,
  `kode_template` varchar(64) NOT NULL,
  `nama_template` varchar(120) NOT NULL,
  `paper_width_mm` decimal(8,2) NOT NULL DEFAULT '210.00',
  `paper_height_mm` decimal(8,2) NOT NULL DEFAULT '140.00',
  `margin_top_mm` decimal(8,2) NOT NULL DEFAULT '12.00',
  `margin_right_mm` decimal(8,2) NOT NULL DEFAULT '1.00',
  `margin_bottom_mm` decimal(8,2) NOT NULL DEFAULT '0.00',
  `margin_left_mm` decimal(8,2) NOT NULL DEFAULT '0.00',
  `bands_json` text NOT NULL,
  `layout_json` longtext NOT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_template`),
  UNIQUE KEY `uniq_kode_template` (`kode_template`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_gbrupload_cheklist`
CREATE TABLE IF NOT EXISTS `tb_gbrupload_cheklist` (
  `id_upload` int NOT NULL AUTO_INCREMENT,
  `id_cheklist` int NOT NULL,
  `name_file` text NOT NULL,
  `path` text NOT NULL,
  `tgl_create` date NOT NULL,
  PRIMARY KEY (`id_upload`)
) ENGINE=InnoDB AUTO_INCREMENT=268 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_ics_daily_item`
CREATE TABLE IF NOT EXISTS `tb_ics_daily_item` (
  `id` int NOT NULL,
  `session_id` int NOT NULL,
  `source_type` enum('SYSTEM','MANUAL') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'SYSTEM',
  `jenis_transaksi` enum('MASUK','KELUAR','RETUR_BELI','RETUR_JUAL','MUTASI_MASUK','MUTASI_KELUAR') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_table` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_id` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `no_referensi` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `waktu_transaksi` datetime DEFAULT NULL,
  `kd_barang` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_barang` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `satuan` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `no_lot` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `qty_sistem` decimal(18,2) NOT NULL DEFAULT '0.00',
  `qty_fisik` decimal(18,2) DEFAULT NULL,
  `selisih` decimal(18,2) NOT NULL DEFAULT '0.00',
  `status_cek` enum('BELUM_DICEK','KLOP','SELISIH') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'BELUM_DICEK',
  `catatan` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `checked_by` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `checked_at` datetime DEFAULT NULL,
  `supervisor_status` enum('NONE','PENDING','APPROVED') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'NONE',
  `supervisor_note` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `approved_by` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_by` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_ics_daily_log`
CREATE TABLE IF NOT EXISTS `tb_ics_daily_log` (
  `id` int NOT NULL,
  `session_id` int NOT NULL,
  `item_id` int DEFAULT NULL,
  `action` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `actor` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_ics_daily_session`
CREATE TABLE IF NOT EXISTS `tb_ics_daily_session` (
  `id` int NOT NULL,
  `tanggal` date NOT NULL,
  `gudang_id` int NOT NULL,
  `nama_gudang` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `compare_mode` enum('H_MINUS_1','SAME_DAY') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'H_MINUS_1',
  `source_tanggal` date DEFAULT NULL,
  `jam_mulai` time NOT NULL DEFAULT '08:00:00',
  `jam_selesai` time NOT NULL DEFAULT '16:00:00',
  `status` enum('OPEN','CLOSED') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'OPEN',
  `catatan_closing` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `closed_by` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  `created_by` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_ics_daily_setting`
CREATE TABLE IF NOT EXISTS `tb_ics_daily_setting` (
  `setting_key` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `setting_value` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `updated_by` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_ics_daily_stock`
CREATE TABLE IF NOT EXISTS `tb_ics_daily_stock` (
  `id` int NOT NULL,
  `session_id` int NOT NULL,
  `item_key` varchar(220) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `kd_barang` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_barang` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `satuan` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kategori_logistik` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT 'BENIH / OBAT_TANPA_LOT / OBAT_DENGAN_LOT',
  `no_lot` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `qty_stock` decimal(18,2) NOT NULL DEFAULT '0.00',
  `qty_masuk` decimal(18,2) NOT NULL DEFAULT '0.00',
  `qty_keluar` decimal(18,2) NOT NULL DEFAULT '0.00',
  `qty_transaksi` decimal(18,2) NOT NULL DEFAULT '0.00',
  `qty_target_fisik` decimal(18,2) NOT NULL DEFAULT '0.00',
  `qty_fisik` decimal(18,2) DEFAULT NULL,
  `selisih` decimal(18,2) NOT NULL DEFAULT '0.00',
  `trx_count` int NOT NULL DEFAULT '0',
  `status_cek` enum('BELUM_DICEK','KLOP','SELISIH') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'BELUM_DICEK',
  `catatan` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `checked_by` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `checked_at` datetime DEFAULT NULL,
  `supervisor_status` enum('NONE','PENDING','APPROVED') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'NONE',
  `supervisor_note` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `approved_by` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_ics_opname`
CREATE TABLE IF NOT EXISTS `tb_ics_opname` (
  `id` int NOT NULL AUTO_INCREMENT,
  `kd_system` varchar(25) NOT NULL,
  `nama_barang` text NOT NULL,
  `exp_date` text NOT NULL,
  `qty` int NOT NULL,
  `qty_box` int NOT NULL,
  `qty_pcs` int NOT NULL,
  `inputer` text NOT NULL,
  `tim` text NOT NULL,
  `wilayah` text NOT NULL,
  `input_at` text NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_expired_date` (`exp_date`(255)),
  KEY `fk_nmbarang` (`nama_barang`(255)) USING BTREE,
  KEY `fk_kdsystem` (`kd_system`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_ics_supp`
CREATE TABLE IF NOT EXISTS `tb_ics_supp` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nama_barang` text NOT NULL,
  `qty` int NOT NULL,
  `no_lot` text NOT NULL,
  `exp_date` text NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_jobdesk`
CREATE TABLE IF NOT EXISTS `tb_jobdesk` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nama_jobdesk` varchar(100) NOT NULL,
  `deskripsi` text,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_karyawan_keluarmasuk`
CREATE TABLE IF NOT EXISTS `tb_karyawan_keluarmasuk` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tanggal` text NOT NULL,
  `nama` varchar(255) NOT NULL,
  `departemen` varchar(255) NOT NULL,
  `status` varchar(255) NOT NULL,
  `jamkeluar` varchar(255) NOT NULL,
  `jammasuk` varchar(255) NOT NULL,
  `nopol` text NOT NULL,
  `keterangan` varchar(255) NOT NULL,
  `nm_inputer` text NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2318 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_kasbon`
CREATE TABLE IF NOT EXISTS `tb_kasbon` (
  `id` int NOT NULL AUTO_INCREMENT,
  `no_kasbon` varchar(50) NOT NULL,
  `id_user` int NOT NULL,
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
  `rejected_reason` text,
  `cair_by` varchar(100) DEFAULT NULL,
  `cair_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_kd_system_stock`
CREATE TABLE IF NOT EXISTS `tb_kd_system_stock` (
  `id` int NOT NULL AUTO_INCREMENT,
  `kd_system` varchar(25) NOT NULL,
  `nama_barang` text NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_kdsystem` (`kd_system`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_konsinyasi_cogs_allocation`
CREATE TABLE IF NOT EXISTS `tb_konsinyasi_cogs_allocation` (
  `id_cogs_alloc` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_pembayaran` int NOT NULL,
  `id_faktur` int NOT NULL,
  `no_faktur_konsinyasi` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_batch_stock` int unsigned NOT NULL,
  `id_lpb` int NOT NULL,
  `nomor_lpb` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `kd_barang` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_lot` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `qty_allocated` decimal(15,3) NOT NULL,
  `harga_pokok_satuan` decimal(18,4) NOT NULL,
  `subtotal_cogs` decimal(18,4) NOT NULL,
  `id_jurnal_gi` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_cogs_alloc`),
  KEY `idx_alloc_pembayaran` (`id_pembayaran`),
  KEY `idx_alloc_faktur` (`id_faktur`),
  KEY `idx_alloc_batch_stock` (`id_batch_stock`),
  KEY `idx_alloc_jurnal_gi` (`id_jurnal_gi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_konsinyasi_faktur`
CREATE TABLE IF NOT EXISTS `tb_konsinyasi_faktur` (
  `id_faktur_konsinyasi` int NOT NULL AUTO_INCREMENT,
  `no_faktur_konsinyasi` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_faktur_induk` int NOT NULL COMMENT 'Relasi ke tbso_faktur_penjualan.id_faktur',
  `no_faktur_induk` varchar(50) NOT NULL COMMENT 'Nomor faktur titip jual asal',
  `id_pembayaran` int NOT NULL COMMENT 'Relasi ke tbkeu_pembayaran_faktur.id_pembayaran',
  `id_settlement` int DEFAULT NULL COMMENT 'Relasi ke tb_konsinyasi_settlement.id_settlement',
  `id_so` int DEFAULT NULL COMMENT 'Relasi ke tbso_sales_order.id_so',
  `no_so` varchar(50) DEFAULT NULL COMMENT 'Nomor SO asal titip jual',
  `termin_ke` int NOT NULL DEFAULT '1' COMMENT 'Urutan termin pelunasan kios',
  `tanggal_faktur` date NOT NULL COMMENT 'Tanggal penerbitan faktur pelunasan',
  `kd_customer` varchar(50) DEFAULT NULL,
  `nama_customer` varchar(150) DEFAULT NULL,
  `kd_suplier` varchar(50) DEFAULT NULL,
  `nama_suplier` varchar(150) DEFAULT NULL,
  `gudang_id` int DEFAULT '13' COMMENT 'ID Gudang Konsinyasi',
  `kd_barang` varchar(50) NOT NULL,
  `nama_barang` varchar(200) NOT NULL,
  `no_lot` varchar(100) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `qty` decimal(15,3) NOT NULL DEFAULT '0.000' COMMENT 'Qty barang yang dibeli kios pada termin ini',
  `satuan` varchar(30) DEFAULT 'PCS',
  `hrg_satuan` decimal(15,2) NOT NULL DEFAULT '0.00' COMMENT 'Harga jual satuan ke kios',
  `subtotal` decimal(15,2) NOT NULL DEFAULT '0.00' COMMENT 'Total nominal realisasi (qty * hrg_satuan)',
  `jumlah_bayar` decimal(15,2) NOT NULL DEFAULT '0.00' COMMENT 'Nominal pembayaran kasir/bank',
  `metode_pembayaran` varchar(50) DEFAULT NULL COMMENT 'Metode bayar / akun kas/bank',
  `status` enum('LAKU','BILLED','CANCELLED') NOT NULL DEFAULT 'LAKU',
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_faktur_konsinyasi`),
  UNIQUE KEY `idx_no_faktur_konsinyasi` (`no_faktur_konsinyasi`),
  KEY `idx_faktur_induk` (`id_faktur_induk`),
  KEY `idx_pembayaran` (`id_pembayaran`),
  KEY `idx_settlement` (`id_settlement`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_konsinyasi_lpb_batch_stock`
CREATE TABLE IF NOT EXISTS `tb_konsinyasi_lpb_batch_stock` (
  `id_batch_stock` int unsigned NOT NULL AUTO_INCREMENT,
  `id_lpb` int NOT NULL,
  `id_detail_lpb` int NOT NULL,
  `nomor_lpb` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tgl_lpb` date NOT NULL,
  `kd_suplier` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama_suplier` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gudang_id` int NOT NULL DEFAULT '13',
  `kd_barang` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_barang` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_lot` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `qty_masuk` decimal(15,3) NOT NULL DEFAULT '0.000',
  `qty_terjual` decimal(15,3) NOT NULL DEFAULT '0.000',
  `qty_sisa` decimal(15,3) NOT NULL DEFAULT '0.000',
  `satuan` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'PCS',
  `harga_beli_satuan` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `status` enum('AVAILABLE','PARTIAL','EXHAUSTED') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'AVAILABLE',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_batch_stock`),
  UNIQUE KEY `uk_lpb_detail` (`id_lpb`,`id_detail_lpb`),
  KEY `idx_kd_barang_sisa` (`kd_barang`,`qty_sisa`,`tgl_lpb`,`id_lpb`),
  KEY `idx_lpb_batch` (`id_lpb`,`nomor_lpb`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_konsinyasi_masuk`
CREATE TABLE IF NOT EXISTS `tb_konsinyasi_masuk` (
  `id_masuk` int NOT NULL AUTO_INCREMENT,
  `nomor_masuk` varchar(50) NOT NULL,
  `tanggal_masuk` date NOT NULL,
  `kd_suplier` varchar(50) NOT NULL,
  `nama_suplier` varchar(150) NOT NULL,
  `gudang_id` int NOT NULL DEFAULT '13',
  `no_surat_jalan` varchar(100) DEFAULT NULL,
  `tgl_surat_jalan` date DEFAULT NULL,
  `keterangan` text,
  `status` enum('RECEIVED','CANCELLED') NOT NULL DEFAULT 'RECEIVED',
  `created_by` varchar(50) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_masuk`),
  UNIQUE KEY `idx_nomor_masuk` (`nomor_masuk`),
  KEY `idx_suplier` (`kd_suplier`),
  KEY `idx_tgl` (`tanggal_masuk`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_konsinyasi_masuk_detail`
CREATE TABLE IF NOT EXISTS `tb_konsinyasi_masuk_detail` (
  `id_detail` int NOT NULL AUTO_INCREMENT,
  `id_masuk` int NOT NULL,
  `kd_barang` varchar(50) NOT NULL,
  `nama_barang` varchar(200) NOT NULL,
  `satuan` varchar(30) DEFAULT NULL,
  `qty` decimal(15,3) NOT NULL DEFAULT '0.000',
  `no_lot` varchar(100) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_detail`),
  KEY `idx_id_masuk` (`id_masuk`),
  KEY `idx_kd_barang` (`kd_barang`),
  KEY `idx_no_lot` (`no_lot`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_konsinyasi_settlement`
CREATE TABLE IF NOT EXISTS `tb_konsinyasi_settlement` (
  `id_settlement` int NOT NULL AUTO_INCREMENT,
  `no_settlement` varchar(50) NOT NULL,
  `tanggal_settlement` date NOT NULL,
  `kd_suplier` varchar(50) NOT NULL,
  `nama_suplier` varchar(150) NOT NULL,
  `gudang_id` int NOT NULL DEFAULT '13',
  `id_so` int DEFAULT NULL,
  `no_so` varchar(50) DEFAULT NULL,
  `id_faktur` int DEFAULT NULL,
  `id_pembayaran` int DEFAULT NULL,
  `no_faktur` varchar(50) DEFAULT NULL,
  `customer_name` varchar(150) DEFAULT NULL,
  `id_lpb_asal` int DEFAULT NULL,
  `nomor_lpb_asal` varchar(50) DEFAULT NULL,
  `kd_barang` varchar(50) NOT NULL,
  `nama_barang` varchar(200) NOT NULL,
  `no_lot` varchar(100) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `qty_terjual` decimal(15,3) NOT NULL DEFAULT '0.000',
  `qty_retur` decimal(15,3) NOT NULL DEFAULT '0.000',
  `qty_net` decimal(15,3) NOT NULL DEFAULT '0.000',
  `satuan` varchar(30) DEFAULT NULL,
  `hrg_jual` decimal(15,2) NOT NULL DEFAULT '0.00',
  `tipe_pajak` enum('EXCLUDE','INCLUDE','NON_PPN') NOT NULL DEFAULT 'EXCLUDE',
  `hrg_satuan_input` decimal(15,2) NOT NULL DEFAULT '0.00',
  `subtotal_jual` decimal(15,2) NOT NULL DEFAULT '0.00',
  `hrg_beli_satuan` decimal(15,2) NOT NULL DEFAULT '0.00',
  `subtotal_beli` decimal(15,2) NOT NULL DEFAULT '0.00',
  `ppn_persen` decimal(5,2) NOT NULL DEFAULT '0.00',
  `nilai_ppn` decimal(15,2) NOT NULL DEFAULT '0.00',
  `total_tagihan_beli` decimal(15,2) NOT NULL DEFAULT '0.00',
  `no_invoice_supplier` varchar(100) DEFAULT NULL,
  `tgl_invoice_supplier` date DEFAULT NULL,
  `no_faktur_pajak` varchar(100) DEFAULT NULL,
  `tgl_faktur_pajak` date DEFAULT NULL,
  `status` enum('DI_KIOS','PENDING','LAKU','BILLED','CANCELLED') NOT NULL DEFAULT 'DI_KIOS',
  `id_jurnal_pembelian` bigint unsigned DEFAULT NULL,
  `settled_at` datetime DEFAULT NULL,
  `settled_by` varchar(50) DEFAULT NULL,
  `catatan` text,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_settlement`),
  KEY `idx_status` (`status`),
  KEY `idx_suplier` (`kd_suplier`),
  KEY `idx_so` (`no_so`),
  KEY `idx_faktur` (`no_faktur`),
  KEY `idx_pembayaran` (`id_pembayaran`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_log_confirm_sales`
CREATE TABLE IF NOT EXISTS `tb_log_confirm_sales` (
  `id` int NOT NULL AUTO_INCREMENT,
  `kd_do` varchar(25) NOT NULL,
  `action` enum('siap','belum_siap') NOT NULL,
  `note` text,
  `confirm_by` varchar(100) DEFAULT NULL,
  `confirm_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_log_confirm_sales_kd_do_confirm_at` (`kd_do`,`confirm_at`,`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_log_mutasi`
CREATE TABLE IF NOT EXISTS `tb_log_mutasi` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `noreff` varchar(50) DEFAULT NULL,
  `aksi` varchar(50) DEFAULT NULL,
  `keterangan` text,
  `user` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_login_log`
CREATE TABLE IF NOT EXISTS `tb_login_log` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `id_karyawan` int DEFAULT NULL,
  `username` varchar(255) DEFAULT NULL,
  `ip_address` varchar(100) DEFAULT NULL,
  `browser` text,
  `platform` varchar(100) DEFAULT NULL,
  `status_login` enum('SUCCESS','FAILED') DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1356 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_lpb`
CREATE TABLE IF NOT EXISTS `tb_lpb` (
  `id_lpb` int NOT NULL AUTO_INCREMENT,
  `kd_po` varchar(100) DEFAULT NULL,
  `nosj` text NOT NULL,
  `tgl_sj` date NOT NULL,
  `no_po` varchar(100) DEFAULT NULL,
  `no_invoice` varchar(50) DEFAULT NULL,
  `gudang_id` int DEFAULT NULL,
  `kd_suplier` varchar(50) DEFAULT NULL,
  `nama_suplier` varchar(255) DEFAULT NULL,
  `keterangan` text,
  `input_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `checker_at` datetime DEFAULT NULL,
  `checker_by` varchar(50) DEFAULT NULL,
  `checker_name` varchar(100) DEFAULT NULL,
  `jenis_lpb` varchar(80) DEFAULT NULL,
  `kode_faktur_pajak` varchar(100) DEFAULT NULL,
  `nomor_lpb` varchar(30) DEFAULT NULL,
  `status_lpb` tinyint(1) NOT NULL DEFAULT '1',
  `tanggal_faktur_pajak` date DEFAULT NULL,
  `is_faktur_pajak_sederhana` tinyint(1) NOT NULL DEFAULT '0',
  `is_tanpa_faktur_pajak` tinyint(1) NOT NULL DEFAULT '0' COMMENT 'Penanda supplier tidak menerbitkan faktur pajak',
  `tanggal_invoice` date DEFAULT NULL,
  `tgl_perubahan_invoice` date DEFAULT NULL,
  `tgl_riil_invoice` date DEFAULT NULL,
  `source_type` varchar(20) NOT NULL DEFAULT 'PO',
  `manual_ref_no` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id_lpb`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_lpb_batch`
CREATE TABLE IF NOT EXISTS `tb_lpb_batch` (
  `id_batch` int NOT NULL AUTO_INCREMENT,
  `id_detail_lpb` int DEFAULT NULL,
  `no_lot` varchar(50) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `qty` decimal(18,2) DEFAULT NULL,
  PRIMARY KEY (`id_batch`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_lpb_detail`
CREATE TABLE IF NOT EXISTS `tb_lpb_detail` (
  `id_detail_lpb` int NOT NULL AUTO_INCREMENT,
  `id_lpb` int DEFAULT NULL,
  `kd_barang` varchar(100) DEFAULT NULL,
  `qty_diterima` decimal(18,2) DEFAULT NULL,
  `no_lot` varchar(50) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `input_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `harga_satuan` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `harga_satuan_sebelumnya` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `harga_update_at` datetime DEFAULT NULL,
  `harga_update_by` varchar(100) DEFAULT NULL,
  `harga_verified_at` datetime DEFAULT NULL,
  `harga_verified_by` varchar(100) DEFAULT NULL,
  `total_harga` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `total_harga_sebelumnya` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `sales_disc` decimal(15,2) DEFAULT '0.00',
  `cbd` decimal(15,2) DEFAULT '0.00',
  `foc` decimal(15,2) DEFAULT '0.00',
  `insentif_cn` decimal(15,2) DEFAULT '0.00',
  `dpp` decimal(15,2) DEFAULT '0.00',
  `ppn_11` decimal(15,2) DEFAULT '0.00',
  `ppn_12` decimal(15,2) DEFAULT '0.00',
  `dpp_nilai_lain` decimal(15,2) DEFAULT '0.00',
  PRIMARY KEY (`id_detail_lpb`),
  KEY `idx_lpb_detail_lpb_barang` (`id_lpb`,`kd_barang`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_lpb_invoice`
CREATE TABLE IF NOT EXISTS `tb_lpb_invoice` (
  `id_lpb_invoice` int NOT NULL AUTO_INCREMENT,
  `id_lpb` int NOT NULL,
  `urutan` int NOT NULL DEFAULT '1',
  `no_invoice` varchar(100) NOT NULL,
  `tanggal_invoice` date NOT NULL,
  `kode_faktur_pajak` varchar(100) DEFAULT NULL,
  `tanggal_faktur_pajak` date DEFAULT NULL,
  `total_qty` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_lpb_invoice`),
  KEY `idx_lpb` (`id_lpb`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_lpb_invoice_detail`
CREATE TABLE IF NOT EXISTS `tb_lpb_invoice_detail` (
  `id_lpb_invoice_detail` int NOT NULL AUTO_INCREMENT,
  `id_lpb_invoice` int NOT NULL,
  `id_lpb` int NOT NULL,
  `id_detail_lpb` int NOT NULL,
  `kd_barang` varchar(100) DEFAULT NULL,
  `qty_alokasi` decimal(18,4) NOT NULL DEFAULT '0.0000',
  PRIMARY KEY (`id_lpb_invoice_detail`),
  KEY `idx_lpb_inv` (`id_lpb_invoice`),
  KEY `idx_lpb` (`id_lpb`),
  KEY `idx_detail_lpb` (`id_detail_lpb`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_lpb_log`
CREATE TABLE IF NOT EXISTS `tb_lpb_log` (
  `id_log` int NOT NULL AUTO_INCREMENT,
  `kd_po` varchar(50) NOT NULL,
  `no_invoice` varchar(100) DEFAULT NULL,
  `action_type` varchar(50) NOT NULL,
  `keterangan` text,
  `dilakukan_oleh` varchar(100) NOT NULL,
  `dilakukan_pada` datetime DEFAULT CURRENT_TIMESTAMP,
  `checker_by` varchar(50) DEFAULT NULL,
  `checker_name` varchar(100) DEFAULT NULL,
  `data_after` text,
  `data_before` text,
  `id_lpb` int DEFAULT NULL,
  `status_after` varchar(20) DEFAULT NULL,
  `status_before` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id_log`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_lpb_manual_log`
CREATE TABLE IF NOT EXISTS `tb_lpb_manual_log` (
  `id_log` int NOT NULL AUTO_INCREMENT,
  `id_lpb` int DEFAULT NULL,
  `manual_ref_no` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `action_type` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id_log`),
  KEY `idx_lpb_manual_log_ref` (`manual_ref_no`),
  KEY `idx_lpb_manual_log_lpb` (`id_lpb`),
  KEY `idx_lpb_manual_log_status` (`status`),
  KEY `idx_lpb_manual_log_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_lpb_price_adjustment`
CREATE TABLE IF NOT EXISTS `tb_lpb_price_adjustment` (
  `id_adjustment` int NOT NULL AUTO_INCREMENT,
  `no_adjustment` varchar(50) NOT NULL,
  `id_lpb_salah` int NOT NULL,
  `id_lpb_adjustment` int DEFAULT NULL,
  `id_retur_pembelian` int DEFAULT NULL,
  `nomor_lpb_salah` varchar(50) DEFAULT NULL,
  `nomor_lpb_adjustment` varchar(50) DEFAULT NULL,
  `tanggal_adjustment` date NOT NULL,
  `kd_po` varchar(100) DEFAULT NULL,
  `no_po` varchar(100) DEFAULT NULL,
  `kd_supplier` varchar(100) DEFAULT NULL,
  `gudang_id` varchar(30) DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'DRAFT',
  `alasan_adjustment` text,
  `total_qty` decimal(18,2) NOT NULL DEFAULT '0.00',
  `total_lpb_salah` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `total_lpb_benar` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `selisih_dpp` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `selisih_ppn` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `selisih_total` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `id_jurnal_lpb_adjustment` int DEFAULT NULL,
  `id_jurnal_prpp` int DEFAULT NULL,
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `posted_by` varchar(100) DEFAULT NULL,
  `posted_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_adjustment`),
  UNIQUE KEY `uk_no_adjustment` (`no_adjustment`),
  KEY `idx_lpb_salah` (`id_lpb_salah`),
  KEY `idx_lpb_adjustment` (`id_lpb_adjustment`),
  KEY `idx_retur` (`id_retur_pembelian`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_lpb_price_adjustment_detail`
CREATE TABLE IF NOT EXISTS `tb_lpb_price_adjustment_detail` (
  `id_adjustment_detail` int NOT NULL AUTO_INCREMENT,
  `id_adjustment` int NOT NULL,
  `id_detail_lpb_salah` int NOT NULL,
  `id_detail_lpb_adjustment` int DEFAULT NULL,
  `kd_barang` varchar(100) NOT NULL,
  `nama_barang` varchar(255) DEFAULT NULL,
  `qty` decimal(18,2) NOT NULL DEFAULT '0.00',
  `no_lot_adjustment` varchar(50) DEFAULT NULL,
  `expired_date_adjustment` date DEFAULT NULL,
  `harga_salah` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `harga_benar` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `dpp_salah` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `dpp_benar` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `ppn_salah` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `ppn_benar` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `total_salah` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `total_benar` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `kelompok_dagang` varchar(10) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_adjustment_detail`),
  KEY `idx_adjustment` (`id_adjustment`),
  KEY `idx_detail_salah` (`id_detail_lpb_salah`),
  KEY `idx_detail_adjustment` (`id_detail_lpb_adjustment`),
  KEY `idx_barang_batch` (`kd_barang`,`no_lot_adjustment`,`expired_date_adjustment`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_lpb_revision_request`
CREATE TABLE IF NOT EXISTS `tb_lpb_revision_request` (
  `id_request` int NOT NULL AUTO_INCREMENT,
  `no_request` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_lpb` int NOT NULL,
  `nomor_lpb` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kd_po` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `no_po` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kd_supplier` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama_supplier` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gudang_id` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'REQUESTED',
  `alasan_revisi` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `total_faktur` int NOT NULL DEFAULT '0',
  `total_item` int NOT NULL DEFAULT '0',
  `total_qty_terjual` decimal(18,2) NOT NULL DEFAULT '0.00',
  `requested_by` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requested_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `accounting_by` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `accounting_at` datetime DEFAULT NULL,
  `purchasing_by` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `purchasing_at` datetime DEFAULT NULL,
  `completed_by` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_request`),
  UNIQUE KEY `uk_no_request` (`no_request`),
  KEY `idx_lpb_revision_lpb` (`id_lpb`),
  KEY `idx_lpb_revision_status` (`status`),
  KEY `idx_lpb_revision_requested_at` (`requested_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_lpb_revision_request_detail`
CREATE TABLE IF NOT EXISTS `tb_lpb_revision_request_detail` (
  `id_detail` int NOT NULL AUTO_INCREMENT,
  `id_request` int NOT NULL,
  `id_lpb` int NOT NULL,
  `id_detail_lpb` int DEFAULT NULL,
  `source_table` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_pk` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `id_faktur` int DEFAULT NULL,
  `id_faktur_detail` int DEFAULT NULL,
  `no_faktur` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tanggal_faktur` date DEFAULT NULL,
  `status_faktur_before` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kd_barang` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_barang` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `no_lot` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `qty_lpb` decimal(18,2) NOT NULL DEFAULT '0.00',
  `qty_terjual` decimal(18,2) NOT NULL DEFAULT '0.00',
  `status` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'REQUESTED',
  `unpost_by` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unpost_at` datetime DEFAULT NULL,
  `catatan_accounting` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_detail`),
  KEY `idx_lpb_revision_detail_request` (`id_request`),
  KEY `idx_lpb_revision_detail_faktur` (`no_faktur`),
  KEY `idx_lpb_revision_detail_source` (`source_table`,`source_pk`),
  KEY `idx_lpb_revision_detail_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_lpb_revision_request_log`
CREATE TABLE IF NOT EXISTS `tb_lpb_revision_request_log` (
  `id_log` int NOT NULL AUTO_INCREMENT,
  `id_request` int NOT NULL,
  `action_type` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_before` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_after` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `keterangan` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `data_before` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `data_after` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `dilakukan_oleh` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dilakukan_pada` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_log`),
  KEY `idx_lpb_revision_log_request` (`id_request`),
  KEY `idx_lpb_revision_log_action` (`action_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_menu`
CREATE TABLE IF NOT EXISTS `tb_menu` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nama_menu` varchar(100) DEFAULT NULL,
  `url_menu` varchar(255) DEFAULT NULL,
  `icon_menu` varchar(100) DEFAULT NULL,
  `urutan` int DEFAULT '0',
  `is_active` tinyint(1) DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_mutasi`
CREATE TABLE IF NOT EXISTS `tb_mutasi` (
  `id` int NOT NULL AUTO_INCREMENT,
  `noreff` varchar(255) NOT NULL,
  `tgl_transaksi` text NOT NULL,
  `gudang_asal` int NOT NULL,
  `gudang_mutasi` int NOT NULL,
  `keterangan` text NOT NULL,
  `inputer` varchar(255) NOT NULL,
  `status` enum('POSTED','UNPOST','ROLLBACK','HOLD') NOT NULL,
  `input_at` text NOT NULL,
  `last_action` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_op_driver`
CREATE TABLE IF NOT EXISTS `tb_op_driver` (
  `id` int NOT NULL AUTO_INCREMENT,
  `kd_driver` varchar(25) NOT NULL,
  `nama_driver` text NOT NULL,
  `status` varchar(25) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_op_helper`
CREATE TABLE IF NOT EXISTS `tb_op_helper` (
  `id` int NOT NULL AUTO_INCREMENT,
  `kd_helper` varchar(25) NOT NULL,
  `nama_helper` text NOT NULL,
  `status` varchar(25) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_op_plat`
CREATE TABLE IF NOT EXISTS `tb_op_plat` (
  `id` int NOT NULL AUTO_INCREMENT,
  `noplat` varchar(25) NOT NULL,
  `nm_truk` varchar(50) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_order_tracking_driver`
CREATE TABLE IF NOT EXISTS `tb_order_tracking_driver` (
  `id` int NOT NULL AUTO_INCREMENT,
  `kd_order` varchar(25) NOT NULL,
  `tgl_jalan` text NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_pengajuan_od`
CREATE TABLE IF NOT EXISTS `tb_pengajuan_od` (
  `id` int NOT NULL AUTO_INCREMENT,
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
  `update_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_pengajuan_od_faktur`
CREATE TABLE IF NOT EXISTS `tb_pengajuan_od_faktur` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_pengajuan` int NOT NULL,
  `id_faktur` int NOT NULL,
  `no_faktur` varchar(30) NOT NULL,
  `tempo_lama` int NOT NULL,
  `tempo_baru` int NOT NULL,
  `tanggal_jatuh_tempo_baru` date NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id_pengajuan` (`id_pengajuan`),
  CONSTRAINT `tb_pengajuan_od_faktur_ibfk_1` FOREIGN KEY (`id_pengajuan`) REFERENCES `tb_pengajuan_od` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_po_pending`
CREATE TABLE IF NOT EXISTS `tb_po_pending` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nopo` text NOT NULL,
  `tanggal` text NOT NULL,
  `kd_sup` varchar(25) NOT NULL,
  `kd_barang` varchar(25) NOT NULL,
  `qty_order` int NOT NULL,
  `qty_order_success` int NOT NULL,
  `qty_kurang` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_sup` (`kd_sup`),
  KEY `fk_barang` (`kd_barang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_po_received`
CREATE TABLE IF NOT EXISTS `tb_po_received` (
  `id_detail_lpb` int NOT NULL AUTO_INCREMENT,
  `no_po` varchar(100) NOT NULL,
  `kd_po` varchar(100) DEFAULT NULL,
  `kd_barang` varchar(35) NOT NULL,
  `qty_diterima` int NOT NULL DEFAULT '0',
  `satuan` varchar(50) DEFAULT NULL,
  `no_lot` varchar(100) DEFAULT NULL,
  `exp_date` date DEFAULT NULL,
  `create_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_detail_lpb`),
  KEY `idx_no_po` (`no_po`),
  KEY `idx_kd_barang` (`kd_barang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_pre_po_adjustment_log`
CREATE TABLE IF NOT EXISTS `tb_pre_po_adjustment_log` (
  `id_log` int NOT NULL AUTO_INCREMENT,
  `kd_po` varchar(50) NOT NULL,
  `kd_barang` varchar(35) NOT NULL,
  `harga_satuan_lama` decimal(15,2) NOT NULL,
  `harga_satuan_baru` decimal(15,2) NOT NULL,
  `harga_total_lama` decimal(15,2) NOT NULL,
  `harga_total_baru` decimal(15,2) NOT NULL,
  `alasan` text,
  `dilakukan_oleh` varchar(100) NOT NULL,
  `dilakukan_pada` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_log`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_pre_po_diskon_history`
CREATE TABLE IF NOT EXISTS `tb_pre_po_diskon_history` (
  `id` int NOT NULL AUTO_INCREMENT,
  `kd_po` varchar(255) NOT NULL,
  `id_diskon_source` int DEFAULT NULL,
  `kd_suplier` varchar(35) DEFAULT NULL,
  `no_po` varchar(255) DEFAULT NULL,
  `tgl_transaksi` varchar(25) DEFAULT NULL,
  `nama_suplier` varchar(255) DEFAULT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `nominal` double NOT NULL DEFAULT '0',
  `source_payload` text,
  `synced_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_kd_po` (`kd_po`),
  KEY `idx_id_diskon_source` (`id_diskon_source`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_pre_po_invoice_adjustment`
CREATE TABLE IF NOT EXISTS `tb_pre_po_invoice_adjustment` (
  `id` int NOT NULL AUTO_INCREMENT,
  `no_po` varchar(255) DEFAULT NULL,
  `kd_po` varchar(255) NOT NULL,
  `tgl_transaksi` varchar(25) DEFAULT NULL,
  `kd_suplier` varchar(35) DEFAULT NULL,
  `kd_barang` varchar(35) NOT NULL,
  `satuan` varchar(50) DEFAULT NULL,
  `qty` double NOT NULL DEFAULT '0',
  `harga_satuan` double NOT NULL DEFAULT '0',
  `harga` double NOT NULL DEFAULT '0',
  `harga_diskon` double NOT NULL DEFAULT '0',
  `total_harga` double NOT NULL DEFAULT '0',
  `total_harga_diskon` double NOT NULL DEFAULT '0',
  `tax_percent` double NOT NULL DEFAULT '0',
  `tax` double NOT NULL DEFAULT '0',
  `tax_diskon` double NOT NULL DEFAULT '0',
  `grand_total` double NOT NULL DEFAULT '0',
  `grand_total_diskon` double NOT NULL DEFAULT '0',
  `source_payload` text,
  `synced_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_kd_po_barang` (`kd_po`,`kd_barang`),
  KEY `idx_kd_po` (`kd_po`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_pricelist_barang`
CREATE TABLE IF NOT EXISTS `tb_pricelist_barang` (
  `id_pricelist` int NOT NULL AUTO_INCREMENT,
  `kd_barang` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kd_suplier` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama_barang` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `satuan` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pcs',
  `hpp_avg_base` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `margin_persen` decimal(7,2) NOT NULL DEFAULT '20.00',
  `margin_nominal` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `harga_jual_dpp` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `ppn_persen` decimal(5,2) NOT NULL DEFAULT '11.00',
  `ppn_nominal` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `harga_jual_inc_ppn` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `harga_minimum_jual` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `tier_customer` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'REGULAR',
  `status` enum('ACTIVE','INACTIVE') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ACTIVE',
  `updated_by` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `effective_date` date NOT NULL,
  `rasio_konversi` decimal(15,2) NOT NULL DEFAULT '1.00',
  PRIMARY KEY (`id_pricelist`),
  KEY `idx_kd_barang` (`kd_barang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_pricelist_barang_history`
CREATE TABLE IF NOT EXISTS `tb_pricelist_barang_history` (
  `id_history` int NOT NULL AUTO_INCREMENT,
  `id_pricelist` int NOT NULL DEFAULT '0',
  `kd_barang` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `hpp_avg_lama` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `hpp_avg_baru` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `harga_jual_lama` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `harga_jual_baru` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `alasan_perubahan` text COLLATE utf8mb4_unicode_ci,
  `changed_by` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `changed_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `ref_lpb_id` int DEFAULT NULL,
  PRIMARY KEY (`id_history`),
  KEY `idx_kd_barang` (`kd_barang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_pricelist_change_logs`
CREATE TABLE IF NOT EXISTS `tb_pricelist_change_logs` (
  `id_log` int NOT NULL AUTO_INCREMENT,
  `id_item` int NOT NULL DEFAULT '0',
  `sheet_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'UTAMA',
  `kode_barang` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `deskripsi` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `field_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `old_value` text COLLATE utf8mb4_unicode_ci,
  `new_value` text COLLATE utf8mb4_unicode_ci,
  `tgl_info` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `asal_info` text COLLATE utf8mb4_unicode_ci,
  `changed_by` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `changed_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_log`),
  KEY `idx_id_item` (`id_item`),
  KEY `idx_kode_barang` (`kode_barang`),
  KEY `idx_changed_at` (`changed_at`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_pricelist_qty_headers`
CREATE TABLE IF NOT EXISTS `tb_pricelist_qty_headers` (
  `id_header` int NOT NULL AUTO_INCREMENT,
  `sheet_type` enum('UTAMA','MULSA','PRODUK_ABC') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'UTAMA',
  `excel_col_key` varchar(15) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `header_label` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort_order` int NOT NULL DEFAULT '1',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_header`),
  KEY `idx_sheet_active_sort` (`sheet_type`,`is_active`,`sort_order`)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_pricelist_qty_values`
CREATE TABLE IF NOT EXISTS `tb_pricelist_qty_values` (
  `id_value` int NOT NULL AUTO_INCREMENT,
  `id_item` int NOT NULL,
  `id_header` int NOT NULL,
  `raw_value` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `harga_nominal` decimal(18,2) NOT NULL DEFAULT '0.00',
  `satuan_basis` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'BOX',
  `catatan_promo` text COLLATE utf8mb4_unicode_ci,
  `updated_by` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_value`),
  UNIQUE KEY `uk_item_header` (`id_item`,`id_header`),
  KEY `idx_header` (`id_header`)
) ENGINE=InnoDB AUTO_INCREMENT=226 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_pricelist_sheet_items`
CREATE TABLE IF NOT EXISTS `tb_pricelist_sheet_items` (
  `id_item` int NOT NULL AUTO_INCREMENT,
  `sheet_type` enum('UTAMA','MULSA','PRODUK_ABC') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'UTAMA',
  `sub_group_periode` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `row_order` int NOT NULL DEFAULT '0',
  `kode_barang` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_master_linked` tinyint(1) NOT NULL DEFAULT '0',
  `deskripsi` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kategori` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `suplier` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kd_suplier` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `satuan_basis` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'PCS',
  `berat_roll_kg` decimal(10,2) NOT NULL DEFAULT '0.00',
  `harga_r1_raw` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `harga_r1_nominal` decimal(18,2) NOT NULL DEFAULT '0.00',
  `harga_r1_catatan` text COLLATE utf8mb4_unicode_ci,
  `harga_r2_raw` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `harga_r2_nominal` decimal(18,2) NOT NULL DEFAULT '0.00',
  `harga_r2_catatan` text COLLATE utf8mb4_unicode_ci,
  `harga_program_raw` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `harga_program_nominal` decimal(18,2) NOT NULL DEFAULT '0.00',
  `harga_program_catatan` text COLLATE utf8mb4_unicode_ci,
  `catatan_promo` text COLLATE utf8mb4_unicode_ci,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `tgl_info_date` date DEFAULT NULL,
  `tgl_info_text` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `asal_info` text COLLATE utf8mb4_unicode_ci,
  `status_kode_catatan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `updated_by` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_item`),
  KEY `idx_sheet_type` (`sheet_type`),
  KEY `idx_kode_barang` (`kode_barang`),
  KEY `idx_master_linked` (`is_master_linked`),
  KEY `idx_kategori` (`kategori`),
  KEY `idx_sub_group` (`sub_group_periode`),
  KEY `idx_row_order` (`sheet_type`,`row_order`)
) ENGINE=InnoDB AUTO_INCREMENT=3401 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_pricelist_view_config`
CREATE TABLE IF NOT EXISTS `tb_pricelist_view_config` (
  `id_config` int NOT NULL AUTO_INCREMENT,
  `target_type` enum('GLOBAL','ROLE','USER') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'GLOBAL',
  `target_value` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'DEFAULT',
  `allow_access` tinyint(1) NOT NULL DEFAULT '0',
  `allowed_tabs_json` text COLLATE utf8mb4_unicode_ci,
  `allowed_columns_json` text COLLATE utf8mb4_unicode_ci,
  `allowed_actions_json` text COLLATE utf8mb4_unicode_ci,
  `default_display_mode` enum('BADGE','SPREADSHEET') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'BADGE',
  `updated_by` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_config`),
  UNIQUE KEY `uk_target` (`target_type`,`target_value`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_retur_approval_setting`
CREATE TABLE IF NOT EXISTS `tb_retur_approval_setting` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `role_key` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` int unsigned NOT NULL,
  `username` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_user` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_by` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_role_user` (`role_key`,`user_id`),
  KEY `idx_role_key` (`role_key`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_retur_pembelian`
CREATE TABLE IF NOT EXISTS `tb_retur_pembelian` (
  `id_retur_pembelian` int NOT NULL AUTO_INCREMENT,
  `no_retur_pembelian` varchar(50) NOT NULL,
  `id_lpb` int NOT NULL,
  `kd_po` varchar(100) DEFAULT NULL,
  `no_po` varchar(100) DEFAULT NULL,
  `kd_supplier` varchar(100) DEFAULT NULL,
  `tanggal_retur` date NOT NULL,
  `gudang_id` varchar(30) DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'DRAFT',
  `status_persiapan` varchar(30) NOT NULL DEFAULT 'BELUM_DISIAPKAN',
  `jenis_penyelesaian` varchar(40) NOT NULL DEFAULT 'POTONG_HUTANG',
  `alasan_retur` text,
  `catatan_purchasing` text,
  `catatan_accounting` text,
  `catatan_persiapan` text,
  `total_dpp` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `total_ppn` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `grand_total` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `id_jurnal` int DEFAULT NULL,
  `id_jurnal_reversal` int DEFAULT NULL,
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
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
  `disiapkan_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_retur_pembelian`),
  UNIQUE KEY `uk_no_retur_pembelian` (`no_retur_pembelian`),
  KEY `idx_lpb` (`id_lpb`),
  KEY `idx_status` (`status`),
  KEY `idx_jurnal` (`id_jurnal`),
  KEY `idx_status_persiapan` (`status_persiapan`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_retur_pembelian_detail`
CREATE TABLE IF NOT EXISTS `tb_retur_pembelian_detail` (
  `id_detail_retur_pembelian` int NOT NULL AUTO_INCREMENT,
  `id_retur_pembelian` int NOT NULL,
  `id_detail_lpb` int NOT NULL,
  `kd_barang` varchar(100) NOT NULL,
  `no_lot` varchar(50) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `qty_retur` decimal(18,2) NOT NULL DEFAULT '0.00',
  `harga_satuan` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `dpp` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `ppn` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `total` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `kelompok_dagang` varchar(10) DEFAULT NULL,
  `alasan_retur` text,
  `is_disiapkan` tinyint(1) NOT NULL DEFAULT '0',
  `disiapkan_at` datetime DEFAULT NULL,
  `disiapkan_oleh` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_detail_retur_pembelian`),
  KEY `idx_retur` (`id_retur_pembelian`),
  KEY `idx_detail_lpb` (`id_detail_lpb`),
  KEY `idx_barang_batch` (`kd_barang`,`no_lot`,`expired_date`),
  KEY `idx_detail_is_disiapkan` (`is_disiapkan`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_retur_pembelian_log`
CREATE TABLE IF NOT EXISTS `tb_retur_pembelian_log` (
  `id_log` bigint NOT NULL AUTO_INCREMENT,
  `id_retur_pembelian` int DEFAULT NULL,
  `no_retur_pembelian` varchar(50) DEFAULT NULL,
  `action_type` varchar(40) NOT NULL,
  `status_before` varchar(30) DEFAULT NULL,
  `status_after` varchar(30) DEFAULT NULL,
  `data_before` longtext,
  `data_after` longtext,
  `keterangan` text,
  `dilakukan_oleh` varchar(100) DEFAULT NULL,
  `dilakukan_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_log`),
  KEY `idx_retur_log` (`id_retur_pembelian`),
  KEY `idx_action` (`action_type`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_satuan`
CREATE TABLE IF NOT EXISTS `tb_satuan` (
  `id_satuan` int NOT NULL AUTO_INCREMENT,
  `nm_satuan` text NOT NULL,
  PRIMARY KEY (`id_satuan`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_service_truk`
CREATE TABLE IF NOT EXISTS `tb_service_truk` (
  `id` int NOT NULL AUTO_INCREMENT,
  `kd_truk` varchar(50) NOT NULL,
  `no_pol` varchar(50) NOT NULL,
  `thn_kendaran` int NOT NULL,
  `png_jawab` text NOT NULL,
  `km_sekarang` int NOT NULL,
  `km_sebelum` int NOT NULL,
  `update_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `update_sblm` text NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_set_tax`
CREATE TABLE IF NOT EXISTS `tb_set_tax` (
  `id_tax` int NOT NULL AUTO_INCREMENT,
  `nm_tax` int NOT NULL,
  PRIMARY KEY (`id_tax`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_spr_detail`
CREATE TABLE IF NOT EXISTS `tb_spr_detail` (
  `id_spr_detail` int unsigned NOT NULL,
  `id_spr` int unsigned NOT NULL,
  `no_urut` tinyint unsigned NOT NULL DEFAULT '1',
  `nama_barang` varchar(250) DEFAULT NULL,
  `no_faktur` varchar(80) DEFAULT NULL,
  `no_batch` varchar(80) DEFAULT NULL,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_spr_header`
CREATE TABLE IF NOT EXISTS `tb_spr_header` (
  `id_spr` int unsigned NOT NULL,
  `no_spr` varchar(30) NOT NULL,
  `tanggal` date NOT NULL,
  `kd_customer` varchar(30) DEFAULT NULL,
  `nama_customer` varchar(200) DEFAULT NULL,
  `alamat` varchar(300) DEFAULT NULL,
  `nama_sales` varchar(150) DEFAULT NULL,
  `catatan` text,
  `status` enum('draft','diajukan','diverifikasi_koor','dicek_admin_stock','disetujui_kadep','selesai','ditolak') NOT NULL DEFAULT 'draft',
  `koor_sc_by` varchar(150) DEFAULT NULL,
  `koor_sc_at` datetime DEFAULT NULL,
  `koor_sc_catatan` text,
  `admin_stock_by` varchar(150) DEFAULT NULL,
  `admin_stock_at` datetime DEFAULT NULL,
  `admin_stock_catatan` text,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_stock_hold`
CREATE TABLE IF NOT EXISTS `tb_stock_hold` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `noref` varchar(50) DEFAULT NULL,
  `kode_barang` varchar(50) DEFAULT NULL,
  `nama_barang` varchar(150) DEFAULT NULL,
  `gudang_asal` int DEFAULT NULL,
  `gudang_tujuan` int DEFAULT NULL,
  `exp_date` text,
  `qty` int DEFAULT NULL,
  `satuan` int NOT NULL,
  `sumber` enum('MUTASI','SO','ORDER') DEFAULT NULL,
  `status` enum('HOLD','RELEASE','CANCEL') DEFAULT 'HOLD',
  `input_by` varchar(20) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `released_at` datetime DEFAULT NULL,
  `no_lot` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_tamu`
CREATE TABLE IF NOT EXISTS `tb_tamu` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tanggal` text NOT NULL,
  `nama` varchar(255) NOT NULL,
  `perusahaan` varchar(255) NOT NULL,
  `alamat` varchar(255) NOT NULL,
  `jumlahpersonil` varchar(255) NOT NULL,
  `tujuan` varchar(255) NOT NULL,
  `jammasuk` text NOT NULL,
  `jamkeluar` varchar(255) NOT NULL,
  `keterangan` varchar(255) NOT NULL,
  `nm_inputer` text NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2280 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_tamu_lby`
CREATE TABLE IF NOT EXISTS `tb_tamu_lby` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tanggal` text NOT NULL,
  `nama` text NOT NULL,
  `perusahaan` varchar(255) NOT NULL,
  `alamat` varchar(255) NOT NULL,
  `jumlahpersonil` int NOT NULL,
  `tujuan` varchar(255) NOT NULL,
  `jammasuk` text NOT NULL,
  `jamkeluar` text NOT NULL,
  `keterangan` varchar(255) NOT NULL,
  `nm_inputer` text NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4227 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_terima_paket`
CREATE TABLE IF NOT EXISTS `tb_terima_paket` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tanggal` text NOT NULL,
  `kd_penerima` varchar(25) NOT NULL,
  `keterangan_1` text NOT NULL,
  `keterangan_2` text NOT NULL,
  `tanggal_terima_1` text NOT NULL,
  `tanggal_terima_2` text NOT NULL,
  `jam_terima_1` text NOT NULL,
  `jam_terima_2` text NOT NULL,
  `status` int NOT NULL,
  `inputer` text NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=386 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_test_market_position`
CREATE TABLE IF NOT EXISTS `tb_test_market_position` (
  `id_position` bigint unsigned NOT NULL AUTO_INCREMENT,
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
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_position`),
  UNIQUE KEY `uk_test_market_faktur_detail` (`id_faktur_detail`),
  KEY `idx_test_market_customer` (`kd_customer`,`status`),
  KEY `idx_test_market_barang` (`kd_barang`,`status`),
  KEY `idx_test_market_faktur` (`id_faktur`,`no_faktur`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_test_market_realisasi`
CREATE TABLE IF NOT EXISTS `tb_test_market_realisasi` (
  `id_realisasi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_position` bigint unsigned NOT NULL,
  `id_pembayaran` int unsigned NOT NULL,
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
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_realisasi`),
  UNIQUE KEY `uk_test_market_pembayaran` (`id_pembayaran`),
  KEY `idx_test_market_realisasi_position` (`id_position`,`status`),
  KEY `idx_test_market_realisasi_tanggal` (`tanggal_realisasi`),
  KEY `idx_no_faktur_realisasi` (`no_faktur_realisasi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_tim`
CREATE TABLE IF NOT EXISTS `tb_tim` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nama_tim` varchar(100) NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_tmp_lap_distribusi`
CREATE TABLE IF NOT EXISTS `tb_tmp_lap_distribusi` (
  `id_lap_dis` int NOT NULL AUTO_INCREMENT,
  `kd_deliveri` varchar(25) NOT NULL,
  `tgl_jalan` text NOT NULL,
  `kd_driver` varchar(25) NOT NULL,
  `kd_helper` varchar(25) NOT NULL,
  `kd_truk` varchar(25) NOT NULL,
  `destinasi` text NOT NULL,
  `tgl_masuk` text NOT NULL,
  `jm_masuk` text NOT NULL,
  `km_masuk` int NOT NULL,
  `tgl_keluar` text NOT NULL,
  `jm_keluar` text NOT NULL,
  `km_keluar` int NOT NULL,
  `status` text NOT NULL,
  `keterangan` text NOT NULL,
  PRIMARY KEY (`id_lap_dis`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_tmp_mutasi`
CREATE TABLE IF NOT EXISTS `tb_tmp_mutasi` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nama_barang` text NOT NULL,
  `exp_date` text NOT NULL,
  `qty` int NOT NULL,
  `satuan_id` int NOT NULL,
  `user_inputer` varchar(25) NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `gudang_asal` int DEFAULT NULL,
  `kode_barang` varchar(50) DEFAULT NULL,
  `kode_barang_system` varchar(50) DEFAULT NULL,
  `no_lot` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_inputer`),
  KEY `idx_barang_exp` (`nama_barang`(255),`exp_date`(255)) USING BTREE,
  KEY `idx_tmp_mutasi_user` (`user_inputer`),
  KEY `idx_tmp_mutasi_kode` (`kode_barang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_tmp_po_received`
CREATE TABLE IF NOT EXISTS `tb_tmp_po_received` (
  `id_tmp_recieved` int NOT NULL,
  `kd_po` varchar(100) NOT NULL,
  `kd_suplier` varchar(100) NOT NULL,
  `kd_barang` varchar(100) NOT NULL,
  `qty_diterima` decimal(18,2) NOT NULL DEFAULT '0.00',
  `satuan` varchar(100) NOT NULL,
  `no_lot` varchar(100) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `crete_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `harga_satuan` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `harga_satuan_kecil` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `total_harga` decimal(18,4) NOT NULL DEFAULT '0.0000'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_tmp_retur_pembelian`
CREATE TABLE IF NOT EXISTS `tb_tmp_retur_pembelian` (
  `id` int NOT NULL AUTO_INCREMENT,
  `kd_supplier` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_supplier` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gudang_id` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kd_barang` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_barang` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `satuan` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'PCS',
  `no_lot` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `qty_retur` decimal(18,2) NOT NULL DEFAULT '0.00',
  `user_inputer` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tmp_user` (`user_inputer`),
  KEY `idx_tmp_supplier` (`kd_supplier`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_truck`
CREATE TABLE IF NOT EXISTS `tb_truck` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nm_plat` varchar(25) NOT NULL,
  `no_plat` varchar(25) NOT NULL,
  `kd_driver` varchar(25) NOT NULL,
  `nm_driver` text NOT NULL,
  `status` varchar(25) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_truk`
CREATE TABLE IF NOT EXISTS `tb_truk` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nolambung` varchar(25) DEFAULT NULL,
  `noplat` text,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_user_dashboard_access`
CREATE TABLE IF NOT EXISTS `tb_user_dashboard_access` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `menu_key` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_allowed` tinyint(1) NOT NULL DEFAULT '1' COMMENT '1 = Diizinkan (Terbuka), 0 = Tidak Diizinkan (Terkunci / Gembok)',
  `can_view` tinyint(1) NOT NULL DEFAULT '1' COMMENT '1 = Boleh melihat halaman/data',
  `can_create` tinyint(1) NOT NULL DEFAULT '1' COMMENT '1 = Boleh membuat/menambah data',
  `can_edit` tinyint(1) NOT NULL DEFAULT '1' COMMENT '1 = Boleh mengubah data',
  `can_delete` tinyint(1) NOT NULL DEFAULT '1' COMMENT '1 = Boleh menghapus data',
  `updated_by` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_menu` (`user_id`,`menu_key`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_menu_key` (`menu_key`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tb_user_facility`
CREATE TABLE IF NOT EXISTS `tb_user_facility` (
  `id_user_facility` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `facility_key` varchar(120) NOT NULL,
  `facility_label` varchar(180) NOT NULL,
  `module_key` varchar(80) NOT NULL DEFAULT 'general',
  `facility_group` varchar(80) NOT NULL DEFAULT 'Umum',
  `is_allowed` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_user_facility`),
  UNIQUE KEY `uniq_user_facility` (`user_id`,`facility_key`),
  KEY `idx_facility_key` (`facility_key`),
  KEY `idx_module_key` (`module_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tberp_bundling_assembly`
CREATE TABLE IF NOT EXISTS `tberp_bundling_assembly` (
  `id_assembly` int NOT NULL AUTO_INCREMENT,
  `no_assembly` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_request` int DEFAULT NULL,
  `id_gudang_asal` int DEFAULT '2',
  `no_request` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tanggal` date NOT NULL,
  `kode_paket` varchar(25) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_paket` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_gudang` int NOT NULL,
  `id_penyesuaian` bigint DEFAULT NULL,
  `no_penyesuaian` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `qty_assembly` decimal(15,3) NOT NULL,
  `satuan` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'Box',
  `no_lot_paket` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '-',
  `expired_date_paket` date DEFAULT NULL,
  `total_nilai_hpp` decimal(18,2) DEFAULT '0.00',
  `hpp_per_paket` decimal(18,2) DEFAULT '0.00',
  `user_input` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_assembly`),
  UNIQUE KEY `idx_no_assembly` (`no_assembly`),
  KEY `idx_assembly_request` (`id_request`),
  KEY `idx_assembly_paket` (`kode_paket`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tberp_bundling_assembly_detail`
CREATE TABLE IF NOT EXISTS `tberp_bundling_assembly_detail` (
  `id_asm_detail` int NOT NULL AUTO_INCREMENT,
  `id_assembly` int NOT NULL,
  `kode_barang_komponen` varchar(25) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_barang_komponen` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `no_lot` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '-',
  `expired_date` date DEFAULT NULL,
  `qty_digunakan` decimal(15,3) NOT NULL,
  `satuan` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'Pcs',
  `is_innerbox` tinyint(1) NOT NULL DEFAULT '0',
  `qty_innerbox` decimal(15,3) NOT NULL DEFAULT '0.000',
  `isi_per_innerbox` decimal(15,3) NOT NULL DEFAULT '0.000',
  `hpp_satuan` decimal(18,2) DEFAULT '0.00',
  `total_hpp` decimal(18,2) DEFAULT '0.00',
  PRIMARY KEY (`id_asm_detail`),
  KEY `idx_asm_parent` (`id_assembly`),
  KEY `idx_asm_komponen` (`kode_barang_komponen`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tberp_bundling_disassembly`
CREATE TABLE IF NOT EXISTS `tberp_bundling_disassembly` (
  `id_disassembly` int NOT NULL AUTO_INCREMENT,
  `no_disassembly` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tanggal` date NOT NULL,
  `kode_paket` varchar(25) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_paket` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_gudang` int NOT NULL,
  `qty_disassembly` decimal(15,3) NOT NULL,
  `satuan` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'Box',
  `no_lot_paket` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '-',
  `expired_date_paket` date DEFAULT NULL,
  `total_nilai_hpp` decimal(18,2) DEFAULT '0.00',
  `alasan` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_input` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_disassembly`),
  UNIQUE KEY `idx_no_disassembly` (`no_disassembly`),
  KEY `idx_dsb_paket` (`kode_paket`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tberp_bundling_disassembly_detail`
CREATE TABLE IF NOT EXISTS `tberp_bundling_disassembly_detail` (
  `id_dsb_detail` int NOT NULL AUTO_INCREMENT,
  `id_disassembly` int NOT NULL,
  `kode_barang_komponen` varchar(25) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_barang_komponen` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `no_lot` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '-',
  `expired_date` date DEFAULT NULL,
  `qty_kembali` decimal(15,3) NOT NULL,
  `satuan` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'Pcs',
  `hpp_satuan` decimal(18,2) DEFAULT '0.00',
  `total_hpp` decimal(18,2) DEFAULT '0.00',
  PRIMARY KEY (`id_dsb_detail`),
  KEY `idx_dsb_parent` (`id_disassembly`),
  KEY `idx_dsb_komponen` (`kode_barang_komponen`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tberp_bundling_formula`
CREATE TABLE IF NOT EXISTS `tberp_bundling_formula` (
  `id_formula` int NOT NULL AUTO_INCREMENT,
  `kode_paket` varchar(25) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_paket` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `satuan_paket` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'Box',
  `is_innerbox` tinyint(1) NOT NULL DEFAULT '0',
  `jumlah_innerbox` decimal(15,3) NOT NULL DEFAULT '0.000',
  `satuan_innerbox` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'Innerbox',
  `biaya_innerbox` decimal(18,2) NOT NULL DEFAULT '0.00',
  `biaya_outerbox` decimal(18,2) NOT NULL DEFAULT '0.00',
  `biaya_kemasan_lain` decimal(18,2) NOT NULL DEFAULT '0.00',
  `keterangan_biaya_kemasan` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rincian_biaya_kemasan` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `keterangan` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_formula`),
  UNIQUE KEY `idx_kode_paket` (`kode_paket`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tberp_bundling_formula_detail`
CREATE TABLE IF NOT EXISTS `tberp_bundling_formula_detail` (
  `id_detail` int NOT NULL AUTO_INCREMENT,
  `id_formula` int NOT NULL,
  `kode_barang_komponen` varchar(25) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_barang_komponen` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `qty_komponen` decimal(15,3) NOT NULL DEFAULT '1.000',
  `satuan` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'Pcs',
  `is_innerbox` tinyint(1) NOT NULL DEFAULT '0',
  `qty_innerbox` decimal(15,3) NOT NULL DEFAULT '0.000',
  `isi_per_innerbox` decimal(15,3) NOT NULL DEFAULT '0.000',
  `satuan_innerbox` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'Innerbox',
  PRIMARY KEY (`id_detail`),
  KEY `idx_formula_id` (`id_formula`),
  KEY `idx_komponen` (`kode_barang_komponen`)
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tberp_bundling_request`
CREATE TABLE IF NOT EXISTS `tberp_bundling_request` (
  `id_request` int NOT NULL AUTO_INCREMENT,
  `no_request` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tanggal_request` date NOT NULL,
  `kode_paket` varchar(25) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_paket` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_gudang_tujuan` int NOT NULL,
  `id_gudang_asal` int NOT NULL DEFAULT '2',
  `qty_request` decimal(15,3) NOT NULL,
  `qty_realisasi` decimal(15,3) NOT NULL DEFAULT '0.000',
  `satuan` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'Box',
  `is_innerbox` tinyint(1) NOT NULL DEFAULT '0',
  `jumlah_innerbox` decimal(15,3) NOT NULL DEFAULT '0.000',
  `total_innerbox` decimal(15,3) NOT NULL DEFAULT '0.000',
  `satuan_innerbox` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'Innerbox',
  `biaya_innerbox` decimal(18,2) NOT NULL DEFAULT '0.00',
  `biaya_outerbox` decimal(18,2) NOT NULL DEFAULT '0.00',
  `biaya_kemasan_lain` decimal(18,2) NOT NULL DEFAULT '0.00',
  `keterangan_biaya_kemasan` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rincian_biaya_kemasan` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `total_biaya_kemasan_per_paket` decimal(18,2) NOT NULL DEFAULT '0.00',
  `total_biaya_kemasan_keseluruhan` decimal(18,2) NOT NULL DEFAULT '0.00',
  `estimasi_hpp_bahan_per_paket` decimal(18,2) NOT NULL DEFAULT '0.00',
  `estimasi_hpp_per_paket` decimal(18,2) DEFAULT '0.00',
  `estimasi_total_modal` decimal(18,2) DEFAULT '0.00',
  `status` enum('MENUNGGU_PROSES','PROSES_SEBAGIAN','SELESAI','BATAL') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'MENUNGGU_PROSES',
  `user_request` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_request`),
  UNIQUE KEY `idx_no_request` (`no_request`),
  KEY `idx_kode_paket_req` (`kode_paket`),
  KEY `idx_status_req` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tberp_bundling_request_detail`
CREATE TABLE IF NOT EXISTS `tberp_bundling_request_detail` (
  `id_req_detail` int NOT NULL AUTO_INCREMENT,
  `id_request` int NOT NULL,
  `kode_barang_komponen` varchar(25) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_barang_komponen` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `qty_per_paket` decimal(15,3) NOT NULL DEFAULT '1.000',
  `qty_total_kebutuhan` decimal(15,3) NOT NULL,
  `qty_terpenuhi` decimal(15,3) NOT NULL DEFAULT '0.000',
  `hpp_satuan` decimal(18,2) DEFAULT '0.00',
  `subtotal_hpp` decimal(18,2) DEFAULT '0.00',
  `satuan` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'Pcs',
  `is_innerbox` tinyint(1) NOT NULL DEFAULT '0',
  `qty_innerbox` decimal(15,3) NOT NULL DEFAULT '0.000',
  `isi_per_innerbox` decimal(15,3) NOT NULL DEFAULT '0.000',
  `satuan_innerbox` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'Innerbox',
  `total_innerbox_kebutuhan` decimal(15,3) NOT NULL DEFAULT '0.000',
  PRIMARY KEY (`id_req_detail`),
  KEY `idx_request_id` (`id_request`),
  KEY `idx_req_komponen` (`kode_barang_komponen`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tberp_stock_batch`
CREATE TABLE IF NOT EXISTS `tberp_stock_batch` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `kd_barang` varchar(50) DEFAULT NULL,
  `gudang_id` varchar(30) DEFAULT NULL,
  `no_lot` varchar(50) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `qty_on_hand` decimal(15,3) DEFAULT '0.000',
  `qty_reserved` decimal(15,3) DEFAULT '0.000',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `update_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_batch` (`kd_barang`,`gudang_id`,`no_lot`,`expired_date`),
  KEY `idx_sb_gudang_kd_lot_exp` (`gudang_id`,`kd_barang`,`no_lot`,`expired_date`),
  KEY `idx_sb_kd_barang` (`kd_barang`)
) ENGINE=InnoDB AUTO_INCREMENT=2445 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tberp_stock_ledger`
CREATE TABLE IF NOT EXISTS `tberp_stock_ledger` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `kd_barang` varchar(50) DEFAULT NULL,
  `gudang_id` varchar(30) DEFAULT NULL,
  `no_lot` varchar(50) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `qty` decimal(15,3) DEFAULT NULL,
  `tipe` enum('SALDO_AWAL','IN','RESERVE','RELEASE','OUT','RBELI','RJUAL','MUTASI','ADJIN','ADJOUT') DEFAULT NULL,
  `ref_no` varchar(50) DEFAULT NULL,
  `ref_type` varchar(30) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2484 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_akun`
CREATE TABLE IF NOT EXISTS `tbkeu_akun` (
  `id_akun` bigint unsigned NOT NULL AUTO_INCREMENT,
  `kode_akun` varchar(30) NOT NULL,
  `nama_akun` varchar(150) NOT NULL,
  `id_klasifikasi` tinyint unsigned NOT NULL,
  `parent_id` bigint unsigned DEFAULT NULL,
  `level_akun` tinyint unsigned NOT NULL DEFAULT '1',
  `saldo_normal` varchar(20) NOT NULL,
  `tipe_akun` enum('HEADER','POSTING') NOT NULL DEFAULT 'POSTING',
  `tipe_kontrol` varchar(50) NOT NULL DEFAULT 'NONE',
  `allow_manual_journal` tinyint(1) NOT NULL DEFAULT '1',
  `is_transaction_eligible` tinyint(1) NOT NULL DEFAULT '1',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_by` bigint DEFAULT NULL,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_akun`),
  UNIQUE KEY `uk_tbkeu_akun_kode` (`kode_akun`),
  KEY `idx_tbkeu_akun_klasifikasi` (`id_klasifikasi`),
  KEY `idx_tbkeu_akun_parent` (`parent_id`),
  KEY `idx_tbkeu_akun_tipe_status` (`tipe_akun`,`is_active`),
  CONSTRAINT `fk_tbkeu_akun_klasifikasi` FOREIGN KEY (`id_klasifikasi`) REFERENCES `tbkeu_klasifikasi_akun` (`id_klasifikasi`) ON UPDATE CASCADE,
  CONSTRAINT `fk_tbkeu_akun_parent` FOREIGN KEY (`parent_id`) REFERENCES `tbkeu_akun` (`id_akun`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=1093 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_akun_karismaerp_ref`
CREATE TABLE IF NOT EXISTS `tbkeu_akun_karismaerp_ref` (
  `id_ref` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_batch` bigint unsigned DEFAULT NULL,
  `id_akun` bigint unsigned DEFAULT NULL,
  `id_sub_klasifikasi` bigint unsigned DEFAULT NULL,
  `kode_kiraan` varchar(30) NOT NULL,
  `kode_rekening_display` varchar(30) DEFAULT NULL,
  `nama_karismaerp` varchar(150) DEFAULT NULL,
  `alias_karismaerp` varchar(150) DEFAULT NULL,
  `temp_nama_karismaerp` varchar(150) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_ref`),
  UNIQUE KEY `uk_tbkeu_akun_karismaerp_kiraan` (`kode_kiraan`),
  KEY `idx_tbkeu_akun_karismaerp_akun` (`id_akun`),
  KEY `idx_tbkeu_akun_karismaerp_sub` (`id_sub_klasifikasi`),
  KEY `idx_tbkeu_akun_karismaerp_batch` (`id_batch`),
  CONSTRAINT `fk_tbkeu_akun_karismaerp_akun` FOREIGN KEY (`id_akun`) REFERENCES `tbkeu_akun` (`id_akun`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_tbkeu_akun_karismaerp_batch` FOREIGN KEY (`id_batch`) REFERENCES `tbkeu_karismaerp_import_batch` (`id_batch`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_tbkeu_akun_karismaerp_sub` FOREIGN KEY (`id_sub_klasifikasi`) REFERENCES `tbkeu_sub_klasifikasi_akun` (`id_sub_klasifikasi`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=502 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_closing_balance_account`
CREATE TABLE IF NOT EXISTS `tbkeu_closing_balance_account` (
  `id_closing_balance` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_closing` bigint unsigned NOT NULL,
  `id_akun` bigint unsigned NOT NULL,
  `opening_balance` decimal(19,4) NOT NULL DEFAULT '0.0000',
  `period_debit` decimal(19,4) NOT NULL DEFAULT '0.0000',
  `period_credit` decimal(19,4) NOT NULL DEFAULT '0.0000',
  `ending_balance` decimal(19,4) NOT NULL DEFAULT '0.0000',
  `normal_balance` enum('DEBIT','KREDIT') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_closing_balance`),
  UNIQUE KEY `uk_closing_account` (`id_closing`,`id_akun`),
  KEY `idx_closing_balance_akun` (`id_akun`),
  CONSTRAINT `fk_closing_balance_akun` FOREIGN KEY (`id_akun`) REFERENCES `tbkeu_akun` (`id_akun`) ON UPDATE CASCADE,
  CONSTRAINT `fk_closing_balance_header` FOREIGN KEY (`id_closing`) REFERENCES `tbkeu_closing_period` (`id_closing`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_closing_config`
CREATE TABLE IF NOT EXISTS `tbkeu_closing_config` (
  `id_config` bigint unsigned NOT NULL AUTO_INCREMENT,
  `config_key` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `config_value` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `id_akun` bigint unsigned DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `updated_by` bigint DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_config`),
  UNIQUE KEY `uk_closing_config_key` (`config_key`),
  KEY `idx_closing_config_akun` (`id_akun`),
  CONSTRAINT `fk_closing_config_akun` FOREIGN KEY (`id_akun`) REFERENCES `tbkeu_akun` (`id_akun`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_closing_period`
CREATE TABLE IF NOT EXISTS `tbkeu_closing_period` (
  `id_closing` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_periode` bigint unsigned NOT NULL,
  `closing_version` int unsigned NOT NULL,
  `closing_type` enum('MONTH_END','YEAR_END') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'MONTH_END',
  `status` enum('DRAFT','VALIDATING','READY_TO_APPROVE','APPROVED','EXECUTING','COMPLETED','REOPENED','SUPERSEDED','FAILED') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'DRAFT',
  `cutoff_at` datetime NOT NULL,
  `source_watermark` datetime DEFAULT NULL,
  `requested_by` bigint NOT NULL,
  `requested_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `approved_by` bigint DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `executed_by` bigint DEFAULT NULL,
  `executed_at` datetime DEFAULT NULL,
  `id_jurnal_penutup` bigint unsigned DEFAULT NULL,
  `net_income` decimal(19,4) NOT NULL DEFAULT '0.0000',
  `snapshot_checksum` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `failure_message` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_closing`),
  UNIQUE KEY `uk_closing_version` (`id_periode`,`closing_type`,`closing_version`),
  KEY `idx_closing_status` (`status`),
  KEY `idx_closing_jurnal` (`id_jurnal_penutup`),
  CONSTRAINT `fk_closing_jurnal` FOREIGN KEY (`id_jurnal_penutup`) REFERENCES `tbkeu_jurnal` (`id_jurnal`) ON UPDATE CASCADE,
  CONSTRAINT `fk_closing_periode` FOREIGN KEY (`id_periode`) REFERENCES `tbkeu_periode_fiskal` (`id_periode`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_closing_validation_detail`
CREATE TABLE IF NOT EXISTS `tbkeu_closing_validation_detail` (
  `id_validation_detail` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_validation_run` bigint unsigned NOT NULL,
  `rule_code` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `rule_version` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '1.0',
  `severity` enum('BLOCKING','WARNING','INFO') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('PASSED','FAILED') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `expected_amount` decimal(19,4) DEFAULT NULL,
  `actual_amount` decimal(19,4) DEFAULT NULL,
  `difference_amount` decimal(19,4) DEFAULT NULL,
  `anomaly_count` int unsigned NOT NULL DEFAULT '0',
  `message` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_validation_detail`),
  UNIQUE KEY `uk_validation_rule` (`id_validation_run`,`rule_code`),
  CONSTRAINT `fk_validation_detail_run` FOREIGN KEY (`id_validation_run`) REFERENCES `tbkeu_closing_validation_run` (`id_validation_run`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_closing_validation_run`
CREATE TABLE IF NOT EXISTS `tbkeu_closing_validation_run` (
  `id_validation_run` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_closing` bigint unsigned NOT NULL,
  `run_number` int unsigned NOT NULL,
  `status` enum('RUNNING','PASSED','FAILED') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'RUNNING',
  `blocking_count` int unsigned NOT NULL DEFAULT '0',
  `warning_count` int unsigned NOT NULL DEFAULT '0',
  `started_by` bigint NOT NULL,
  `started_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `finished_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_validation_run`),
  UNIQUE KEY `uk_validation_run` (`id_closing`,`run_number`),
  CONSTRAINT `fk_validation_closing` FOREIGN KEY (`id_closing`) REFERENCES `tbkeu_closing_period` (`id_closing`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_dummy_source`
CREATE TABLE IF NOT EXISTS `tbkeu_dummy_source` (
  `id_dummy` bigint unsigned NOT NULL AUTO_INCREMENT,
  `posting_event` varchar(50) NOT NULL,
  `source_no` varchar(100) NOT NULL,
  `tanggal_transaksi` date NOT NULL,
  `partner_name` varchar(150) DEFAULT NULL,
  `product_name` varchar(150) DEFAULT NULL,
  `qty` decimal(18,2) NOT NULL DEFAULT '0.00',
  `unit_name` varchar(30) DEFAULT NULL,
  `unit_price` decimal(19,4) NOT NULL DEFAULT '0.0000',
  `warehouse_name` varchar(100) DEFAULT NULL,
  `amount` decimal(19,4) NOT NULL DEFAULT '0.0000',
  `tax` decimal(19,4) NOT NULL DEFAULT '0.0000',
  `cogs` decimal(19,4) NOT NULL DEFAULT '0.0000',
  `keterangan` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_dummy`),
  UNIQUE KEY `uk_tbkeu_dummy_source_no` (`source_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_jenis_jurnal`
CREATE TABLE IF NOT EXISTS `tbkeu_jenis_jurnal` (
  `id_jenis_jurnal` smallint unsigned NOT NULL AUTO_INCREMENT,
  `kode_jenis_jurnal` varchar(20) NOT NULL,
  `nama_jenis_jurnal` varchar(100) NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `is_manual` tinyint(1) NOT NULL DEFAULT '1',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_jenis_jurnal`),
  UNIQUE KEY `uk_tbkeu_jenis_jurnal_kode` (`kode_jenis_jurnal`),
  KEY `idx_tbkeu_jenis_jurnal_active` (`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_jurnal`
CREATE TABLE IF NOT EXISTS `tbkeu_jurnal` (
  `id_jurnal` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nomor_jurnal` varchar(50) NOT NULL,
  `id_jenis_jurnal` smallint unsigned DEFAULT NULL,
  `tanggal_transaksi` date NOT NULL,
  `id_periode` bigint unsigned DEFAULT NULL,
  `keterangan` varchar(500) DEFAULT NULL,
  `source_module` varchar(50) DEFAULT NULL,
  `source_type` varchar(50) DEFAULT NULL,
  `source_id` varchar(100) DEFAULT NULL,
  `source_no` varchar(100) DEFAULT NULL,
  `posting_event` varchar(50) DEFAULT NULL,
  `status` enum('DRAFT','POSTED','REVERSED','VOID') NOT NULL DEFAULT 'DRAFT',
  `total_debit` decimal(19,4) NOT NULL DEFAULT '0.0000',
  `total_kredit` decimal(19,4) NOT NULL DEFAULT '0.0000',
  `reversal_of_journal_id` bigint unsigned DEFAULT NULL,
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
  `lock_version` int unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id_jurnal`),
  UNIQUE KEY `uk_tbkeu_jurnal_nomor` (`nomor_jurnal`),
  UNIQUE KEY `uk_tbkeu_jurnal_idempotency` (`idempotency_key`),
  UNIQUE KEY `uk_tbkeu_jurnal_source_event` (`source_module`,`source_type`,`source_id`,`posting_event`),
  KEY `idx_tbkeu_jurnal_tanggal` (`tanggal_transaksi`),
  KEY `idx_tbkeu_jurnal_periode` (`id_periode`),
  KEY `idx_tbkeu_jurnal_jenis` (`id_jenis_jurnal`),
  KEY `idx_tbkeu_jurnal_status` (`status`),
  KEY `idx_tbkeu_jurnal_source` (`source_module`,`source_type`,`source_id`,`source_no`),
  KEY `idx_tbkeu_jurnal_reversal` (`reversal_of_journal_id`),
  CONSTRAINT `fk_tbkeu_jurnal_jenis` FOREIGN KEY (`id_jenis_jurnal`) REFERENCES `tbkeu_jenis_jurnal` (`id_jenis_jurnal`) ON UPDATE CASCADE,
  CONSTRAINT `fk_tbkeu_jurnal_periode` FOREIGN KEY (`id_periode`) REFERENCES `tbkeu_periode_fiskal` (`id_periode`) ON UPDATE CASCADE,
  CONSTRAINT `fk_tbkeu_jurnal_reversal` FOREIGN KEY (`reversal_of_journal_id`) REFERENCES `tbkeu_jurnal` (`id_jurnal`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_jurnal_detail`
CREATE TABLE IF NOT EXISTS `tbkeu_jurnal_detail` (
  `id_jurnal_detail` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_jurnal` bigint unsigned NOT NULL,
  `nomor_baris` smallint unsigned NOT NULL,
  `id_akun` bigint unsigned NOT NULL,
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
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_jurnal_detail`),
  UNIQUE KEY `uk_tbkeu_jurnal_detail_baris` (`id_jurnal`,`nomor_baris`),
  KEY `idx_tbkeu_jurnal_detail_akun` (`id_akun`),
  KEY `idx_tbkeu_jurnal_detail_dokumen` (`nomor_dokumen`),
  CONSTRAINT `fk_tbkeu_jurnal_detail_akun` FOREIGN KEY (`id_akun`) REFERENCES `tbkeu_akun` (`id_akun`) ON UPDATE CASCADE,
  CONSTRAINT `fk_tbkeu_jurnal_detail_jurnal` FOREIGN KEY (`id_jurnal`) REFERENCES `tbkeu_jurnal` (`id_jurnal`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=51 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_jurnal_log`
CREATE TABLE IF NOT EXISTS `tbkeu_jurnal_log` (
  `id_log` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_jurnal` bigint unsigned NOT NULL,
  `action` varchar(50) NOT NULL,
  `message` varchar(500) DEFAULT NULL,
  `created_by` bigint DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_log`),
  KEY `idx_tbkeu_jurnal_log_jurnal` (`id_jurnal`),
  KEY `idx_tbkeu_jurnal_log_action` (`action`),
  CONSTRAINT `fk_tbkeu_jurnal_log_jurnal` FOREIGN KEY (`id_jurnal`) REFERENCES `tbkeu_jurnal` (`id_jurnal`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_karismaerp_import_batch`
CREATE TABLE IF NOT EXISTS `tbkeu_karismaerp_import_batch` (
  `id_batch` bigint unsigned NOT NULL AUTO_INCREMENT,
  `batch_code` varchar(50) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_hash` varchar(64) DEFAULT NULL,
  `status` enum('DRAFT','VALIDATED','APPLIED','FAILED','CANCELLED') NOT NULL DEFAULT 'APPLIED',
  `total_kelompok` int unsigned NOT NULL DEFAULT '0',
  `total_klasifikasi` int unsigned NOT NULL DEFAULT '0',
  `total_sub_class` int unsigned NOT NULL DEFAULT '0',
  `total_kiraan` int unsigned NOT NULL DEFAULT '0',
  `total_rule_laba_rugi` int unsigned NOT NULL DEFAULT '0',
  `total_rule_neraca` int unsigned NOT NULL DEFAULT '0',
  `validation_message` text,
  `created_by` bigint DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `applied_by` bigint DEFAULT NULL,
  `applied_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_batch`),
  UNIQUE KEY `uk_tbkeu_karismaerp_batch_code` (`batch_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_karismaerp_kelompok_jurnal`
CREATE TABLE IF NOT EXISTS `tbkeu_karismaerp_kelompok_jurnal` (
  `id_kelompok_karismaerp` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_batch` bigint unsigned DEFAULT NULL,
  `no_kelompok` int unsigned NOT NULL,
  `kode_kelompok` varchar(20) NOT NULL,
  `nama_kelompok` varchar(150) NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `is_auto_source` tinyint(1) NOT NULL DEFAULT '0',
  `simbol` varchar(20) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_kelompok_karismaerp`),
  UNIQUE KEY `uk_tbkeu_karismaerp_kelompok_no` (`no_kelompok`),
  KEY `idx_tbkeu_karismaerp_kelompok_kode` (`kode_kelompok`),
  KEY `idx_tbkeu_karismaerp_kelompok_batch` (`id_batch`),
  CONSTRAINT `fk_tbkeu_karismaerp_kelompok_batch` FOREIGN KEY (`id_batch`) REFERENCES `tbkeu_karismaerp_import_batch` (`id_batch`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_kas_keluar`
CREATE TABLE IF NOT EXISTS `tbkeu_kas_keluar` (
  `id_kas_keluar` bigint unsigned NOT NULL AUTO_INCREMENT,
  `no_referensi` varchar(50) NOT NULL,
  `id_akun_kas` bigint unsigned NOT NULL,
  `penerima` varchar(255) NOT NULL,
  `tanggal` date NOT NULL,
  `memo` varchar(500) DEFAULT NULL,
  `is_inclusive_tax` tinyint(1) DEFAULT '0',
  `is_giro` tinyint(1) DEFAULT '0',
  `total_amount` decimal(19,4) NOT NULL DEFAULT '0.0000',
  `status` enum('DRAFT','POSTED') NOT NULL DEFAULT 'DRAFT',
  `id_jurnal` bigint unsigned DEFAULT NULL,
  `created_by` bigint DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_kas_keluar`),
  UNIQUE KEY `no_referensi` (`no_referensi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_kas_keluar_detail`
CREATE TABLE IF NOT EXISTS `tbkeu_kas_keluar_detail` (
  `id_kas_keluar_detail` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_kas_keluar` bigint unsigned NOT NULL,
  `id_akun` bigint unsigned NOT NULL,
  `nilai` decimal(19,4) NOT NULL DEFAULT '0.0000',
  `nomor_baris` smallint unsigned NOT NULL,
  PRIMARY KEY (`id_kas_keluar_detail`),
  KEY `id_kas_keluar` (`id_kas_keluar`),
  CONSTRAINT `tbkeu_kas_keluar_detail_ibfk_1` FOREIGN KEY (`id_kas_keluar`) REFERENCES `tbkeu_kas_keluar` (`id_kas_keluar`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_kas_masuk`
CREATE TABLE IF NOT EXISTS `tbkeu_kas_masuk` (
  `id_kas_masuk` bigint unsigned NOT NULL AUTO_INCREMENT,
  `no_referensi` varchar(50) NOT NULL,
  `id_akun_kas` bigint unsigned NOT NULL,
  `diterima_dari` varchar(255) NOT NULL,
  `tanggal` date NOT NULL,
  `memo` varchar(500) DEFAULT NULL,
  `is_inclusive_tax` tinyint(1) DEFAULT '0',
  `is_giro` tinyint(1) DEFAULT '0',
  `total_amount` decimal(19,4) NOT NULL DEFAULT '0.0000',
  `status` enum('DRAFT','POSTED') NOT NULL DEFAULT 'DRAFT',
  `id_jurnal` bigint unsigned DEFAULT NULL,
  `created_by` bigint DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_kas_masuk`),
  UNIQUE KEY `no_referensi` (`no_referensi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_kas_masuk_detail`
CREATE TABLE IF NOT EXISTS `tbkeu_kas_masuk_detail` (
  `id_kas_masuk_detail` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_kas_masuk` bigint unsigned NOT NULL,
  `id_akun` bigint unsigned NOT NULL,
  `nilai` decimal(19,4) NOT NULL DEFAULT '0.0000',
  `nomor_baris` smallint unsigned NOT NULL,
  PRIMARY KEY (`id_kas_masuk_detail`),
  KEY `id_kas_masuk` (`id_kas_masuk`),
  CONSTRAINT `tbkeu_kas_masuk_detail_ibfk_1` FOREIGN KEY (`id_kas_masuk`) REFERENCES `tbkeu_kas_masuk` (`id_kas_masuk`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_kasir_pilihan`
CREATE TABLE IF NOT EXISTS `tbkeu_kasir_pilihan` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nama_pilihan` varchar(255) NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nama_pilihan` (`nama_pilihan`)
) ENGINE=InnoDB AUTO_INCREMENT=45 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_kasir_saldo`
CREATE TABLE IF NOT EXISTS `tbkeu_kasir_saldo` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_akun` int NOT NULL,
  `kode_akun` varchar(50) DEFAULT NULL,
  `nama_akun` varchar(150) DEFAULT NULL,
  `is_aktif` tinyint(1) NOT NULL DEFAULT '1',
  `status` varchar(20) NOT NULL DEFAULT 'APPROVED',
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_kelompok_dagang`
CREATE TABLE IF NOT EXISTS `tbkeu_kelompok_dagang` (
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
  `KODEPENGIRIMANJUAL` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`NOINDEX`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_klasifikasi_akun`
CREATE TABLE IF NOT EXISTS `tbkeu_klasifikasi_akun` (
  `id_klasifikasi` tinyint unsigned NOT NULL,
  `kode_klasifikasi` varchar(10) NOT NULL,
  `nama_klasifikasi` varchar(100) NOT NULL,
  `alias_klasifikasi` varchar(100) DEFAULT NULL,
  `jenis_laporan` enum('NERACA','LABA_RUGI') NOT NULL,
  `saldo_normal` varchar(20) NOT NULL,
  `urutan` smallint unsigned NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_klasifikasi`),
  UNIQUE KEY `uk_tbkeu_klasifikasi_kode` (`kode_klasifikasi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_mapping_akun`
CREATE TABLE IF NOT EXISTS `tbkeu_mapping_akun` (
  `id_mapping` bigint unsigned NOT NULL AUTO_INCREMENT,
  `source_module` varchar(50) NOT NULL DEFAULT '*',
  `source_type` varchar(50) NOT NULL DEFAULT '*',
  `scope_type` varchar(30) NOT NULL DEFAULT 'GLOBAL',
  `scope_key` varchar(100) NOT NULL DEFAULT '*',
  `posting_event` varchar(50) NOT NULL,
  `account_role` varchar(80) NOT NULL,
  `entry_side` enum('DEBIT','KREDIT','ANY') NOT NULL DEFAULT 'ANY',
  `id_akun` bigint unsigned NOT NULL,
  `priority` smallint unsigned NOT NULL DEFAULT '100',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `keterangan` varchar(255) DEFAULT NULL,
  `created_by` bigint DEFAULT NULL,
  `updated_by` bigint DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_mapping`),
  UNIQUE KEY `uk_tbkeu_mapping_rule_scope` (`source_module`,`source_type`,`scope_type`,`scope_key`,`posting_event`,`account_role`,`entry_side`),
  KEY `idx_tbkeu_mapping_lookup` (`posting_event`,`account_role`,`entry_side`,`is_active`),
  KEY `idx_tbkeu_mapping_akun` (`id_akun`),
  KEY `idx_tbkeu_mapping_scope` (`scope_type`,`scope_key`,`posting_event`,`is_active`),
  CONSTRAINT `fk_tbkeu_mapping_akun` FOREIGN KEY (`id_akun`) REFERENCES `tbkeu_akun` (`id_akun`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=88 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_nomor_dokumen`
CREATE TABLE IF NOT EXISTS `tbkeu_nomor_dokumen` (
  `id_nomor` bigint unsigned NOT NULL AUTO_INCREMENT,
  `kode_jenis_jurnal` varchar(20) NOT NULL,
  `periode_yyyymm` char(6) NOT NULL,
  `last_number` int unsigned NOT NULL DEFAULT '0',
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_nomor`),
  UNIQUE KEY `uk_tbkeu_nomor_dokumen` (`kode_jenis_jurnal`,`periode_yyyymm`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_pembayaran`
CREATE TABLE IF NOT EXISTS `tbkeu_pembayaran` (
  `id_pembayaran` bigint unsigned NOT NULL AUTO_INCREMENT,
  `payment_type` enum('CUSTOMER_PAYMENT','SUPPLIER_PAYMENT') NOT NULL,
  `nomor_pembayaran` varchar(100) NOT NULL,
  `tanggal_pembayaran` date NOT NULL,
  `source_module` varchar(50) DEFAULT NULL,
  `source_type` varchar(50) DEFAULT NULL,
  `source_id` varchar(100) DEFAULT NULL,
  `source_no` varchar(100) DEFAULT NULL,
  `id_customer` bigint DEFAULT NULL,
  `id_supplier` bigint DEFAULT NULL,
  `amount` decimal(19,4) NOT NULL DEFAULT '0.0000',
  `allocated_amount` decimal(19,4) NOT NULL DEFAULT '0.0000',
  `unapplied_amount` decimal(19,4) NOT NULL DEFAULT '0.0000',
  `status` enum('DRAFT','POSTED','VOID') NOT NULL DEFAULT 'DRAFT',
  `id_jurnal` bigint unsigned DEFAULT NULL,
  `keterangan` varchar(500) DEFAULT NULL,
  `created_by` bigint DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_by` bigint DEFAULT NULL,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pembayaran`),
  UNIQUE KEY `uk_tbkeu_pembayaran_nomor` (`nomor_pembayaran`),
  KEY `idx_tbkeu_pembayaran_type_status` (`payment_type`,`status`,`tanggal_pembayaran`),
  KEY `idx_tbkeu_pembayaran_source` (`source_module`,`source_type`,`source_id`),
  KEY `idx_tbkeu_pembayaran_jurnal` (`id_jurnal`),
  CONSTRAINT `fk_tbkeu_pembayaran_jurnal` FOREIGN KEY (`id_jurnal`) REFERENCES `tbkeu_jurnal` (`id_jurnal`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_pembayaran_alokasi`
CREATE TABLE IF NOT EXISTS `tbkeu_pembayaran_alokasi` (
  `id_alokasi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_pembayaran` bigint unsigned NOT NULL,
  `nomor_baris` smallint unsigned NOT NULL,
  `invoice_source_module` varchar(50) DEFAULT NULL,
  `invoice_source_type` varchar(50) DEFAULT NULL,
  `invoice_source_id` varchar(100) DEFAULT NULL,
  `invoice_no` varchar(100) DEFAULT NULL,
  `amount_allocated` decimal(19,4) NOT NULL DEFAULT '0.0000',
  `keterangan` varchar(500) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_alokasi`),
  UNIQUE KEY `uk_tbkeu_payment_alloc_line` (`id_pembayaran`,`nomor_baris`),
  KEY `idx_tbkeu_payment_alloc_invoice` (`invoice_source_module`,`invoice_source_type`,`invoice_source_id`,`invoice_no`),
  CONSTRAINT `fk_tbkeu_payment_alloc_payment` FOREIGN KEY (`id_pembayaran`) REFERENCES `tbkeu_pembayaran` (`id_pembayaran`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_pembayaran_faktur`
CREATE TABLE IF NOT EXISTS `tbkeu_pembayaran_faktur` (
  `id_pembayaran` int unsigned NOT NULL AUTO_INCREMENT,
  `id_faktur` int unsigned NOT NULL,
  `no_faktur` varchar(30) NOT NULL,
  `no_faktur_konsinyasi` varchar(50) DEFAULT NULL,
  `tanggal_pembayaran` date NOT NULL,
  `jumlah_pembayaran` decimal(16,2) NOT NULL DEFAULT '0.00',
  `jumlah_diskon` decimal(16,2) DEFAULT '0.00',
  `skema_potongan_z` int NOT NULL DEFAULT '0',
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
  `status_kasir` varchar(20) NOT NULL DEFAULT 'valid',
  `kasir_approved_by` varchar(100) DEFAULT NULL,
  `kasir_approved_at` datetime DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'POSTED',
  `unpost_by` varchar(100) DEFAULT NULL,
  `unpost_at` datetime DEFAULT NULL,
  `unpost_reason` varchar(255) DEFAULT NULL,
  `bg_cair_by` varchar(100) DEFAULT NULL,
  `bg_cair_at` datetime DEFAULT NULL,
  `keterangan` text,
  `create_by` varchar(100) DEFAULT NULL,
  `create_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_pembayaran`),
  KEY `id_faktur` (`id_faktur`),
  KEY `no_faktur` (`no_faktur`),
  KEY `idx_no_faktur_konsinyasi` (`no_faktur_konsinyasi`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_penyesuaian_barang`
CREATE TABLE IF NOT EXISTS `tbkeu_penyesuaian_barang` (
  `id_penyesuaian` bigint unsigned NOT NULL AUTO_INCREMENT,
  `no_referensi` varchar(50) NOT NULL,
  `tanggal` date NOT NULL,
  `keterangan` varchar(255) DEFAULT 'Penyesuaian Persediaan',
  `id_gudang_dari` int DEFAULT NULL,
  `id_gudang_ke` int DEFAULT NULL,
  `total_nilai` decimal(18,2) DEFAULT '0.00',
  `status` enum('DRAFT','POSTED') DEFAULT 'DRAFT',
  `id_jurnal` bigint DEFAULT NULL,
  `created_by` bigint DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_penyesuaian`),
  KEY `idx_tanggal` (`tanggal`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_penyesuaian_barang_detail`
CREATE TABLE IF NOT EXISTS `tbkeu_penyesuaian_barang_detail` (
  `id_detail` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_penyesuaian` bigint unsigned NOT NULL,
  `kd_barang` varchar(50) NOT NULL,
  `nm_barang` varchar(255) DEFAULT '',
  `jumlah` decimal(15,3) NOT NULL DEFAULT '0.000',
  `satuan` varchar(50) DEFAULT '',
  `no_lot` varchar(50) DEFAULT '',
  `expired_date` date DEFAULT NULL,
  `lot_data` text,
  `id_akun` bigint unsigned DEFAULT NULL,
  `nomor_baris` int DEFAULT '1',
  PRIMARY KEY (`id_detail`),
  KEY `idx_penyesuaian` (`id_penyesuaian`),
  CONSTRAINT `tbkeu_penyesuaian_barang_detail_ibfk_1` FOREIGN KEY (`id_penyesuaian`) REFERENCES `tbkeu_penyesuaian_barang` (`id_penyesuaian`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_periode_fiskal`
CREATE TABLE IF NOT EXISTS `tbkeu_periode_fiskal` (
  `id_periode` bigint unsigned NOT NULL AUTO_INCREMENT,
  `kode_periode` varchar(20) NOT NULL,
  `nama_periode` varchar(100) NOT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date NOT NULL,
  `status` enum('OPEN','CLOSED') NOT NULL DEFAULT 'OPEN',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `closed_by` bigint DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  `reopened_by` bigint DEFAULT NULL,
  `reopened_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_periode`),
  UNIQUE KEY `uk_tbkeu_periode_kode` (`kode_periode`),
  KEY `idx_tbkeu_periode_tanggal` (`tanggal_mulai`,`tanggal_selesai`),
  KEY `idx_tbkeu_periode_status` (`status`,`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_periode_fiskal_log`
CREATE TABLE IF NOT EXISTS `tbkeu_periode_fiskal_log` (
  `id_log` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_periode` bigint unsigned NOT NULL,
  `action` enum('OPEN','CLOSE','REOPEN') NOT NULL,
  `reason` varchar(500) NOT NULL,
  `approval_by` bigint DEFAULT NULL,
  `approval_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_log`),
  KEY `idx_tbkeu_periode_log_periode` (`id_periode`),
  KEY `idx_tbkeu_periode_log_action` (`action`,`approval_at`),
  CONSTRAINT `fk_tbkeu_periode_log_periode` FOREIGN KEY (`id_periode`) REFERENCES `tbkeu_periode_fiskal` (`id_periode`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_posting_exception`
CREATE TABLE IF NOT EXISTS `tbkeu_posting_exception` (
  `id_exception` bigint unsigned NOT NULL AUTO_INCREMENT,
  `source_module` varchar(50) DEFAULT NULL,
  `source_type` varchar(50) DEFAULT NULL,
  `source_id` varchar(100) DEFAULT NULL,
  `source_no` varchar(100) DEFAULT NULL,
  `posting_event` varchar(50) DEFAULT NULL,
  `error_code` varchar(80) NOT NULL,
  `error_message` varchar(1000) NOT NULL,
  `payload_json` longtext,
  `status` enum('OPEN','RESOLVED','IGNORED') NOT NULL DEFAULT 'OPEN',
  `retry_count` int unsigned NOT NULL DEFAULT '0',
  `occurrence_count` int unsigned NOT NULL DEFAULT '1',
  `last_occurred_at` datetime DEFAULT NULL,
  `last_retry_at` datetime DEFAULT NULL,
  `id_jurnal` bigint unsigned DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `resolved_by` bigint DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `resolution_note` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id_exception`),
  KEY `idx_tbkeu_exception_status` (`status`,`created_at`),
  KEY `idx_tbkeu_exception_source` (`source_module`,`source_type`,`source_id`,`posting_event`),
  KEY `idx_tbkeu_exception_jurnal` (`id_jurnal`),
  CONSTRAINT `fk_tbkeu_exception_jurnal` FOREIGN KEY (`id_jurnal`) REFERENCES `tbkeu_jurnal` (`id_jurnal`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_reopen_approval_log`
CREATE TABLE IF NOT EXISTS `tbkeu_reopen_approval_log` (
  `id_approval_log` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_reopen` bigint unsigned NOT NULL,
  `approval_level` enum('MANAGER','DIRECTOR') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `decision` enum('APPROVED','REJECTED') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `decision_by` bigint NOT NULL,
  `decision_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `note` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id_approval_log`),
  KEY `idx_reopen_approval` (`id_reopen`,`decision_at`),
  CONSTRAINT `fk_reopen_approval_request` FOREIGN KEY (`id_reopen`) REFERENCES `tbkeu_reopen_request` (`id_reopen`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_reopen_request`
CREATE TABLE IF NOT EXISTS `tbkeu_reopen_request` (
  `id_reopen` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_periode` bigint unsigned NOT NULL,
  `id_closing` bigint unsigned NOT NULL,
  `reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `correction_plan` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('PENDING_MANAGER','PENDING_DIRECTOR','APPROVED','REJECTED','EXPIRED','COMPLETED') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'PENDING_MANAGER',
  `requested_by` bigint NOT NULL,
  `requested_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `manager_approved_by` bigint DEFAULT NULL,
  `manager_approved_at` datetime DEFAULT NULL,
  `director_approved_by` bigint DEFAULT NULL,
  `director_approved_at` datetime DEFAULT NULL,
  `reopen_until` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `rejection_note` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id_reopen`),
  KEY `idx_reopen_period_status` (`id_periode`,`status`),
  KEY `fk_reopen_closing` (`id_closing`),
  CONSTRAINT `fk_reopen_closing` FOREIGN KEY (`id_closing`) REFERENCES `tbkeu_closing_period` (`id_closing`) ON UPDATE CASCADE,
  CONSTRAINT `fk_reopen_period` FOREIGN KEY (`id_periode`) REFERENCES `tbkeu_periode_fiskal` (`id_periode`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_report_rule_akun`
CREATE TABLE IF NOT EXISTS `tbkeu_report_rule_akun` (
  `id_rule` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_batch` bigint unsigned DEFAULT NULL,
  `statement_type` enum('LABA_RUGI','NERACA') NOT NULL,
  `id_akun` bigint unsigned DEFAULT NULL,
  `kode_rekening_source` varchar(30) NOT NULL,
  `kode_rekening_normalized` varchar(30) NOT NULL,
  `nama_rekening_source` varchar(150) DEFAULT NULL,
  `klasifikasi_source` varchar(100) DEFAULT NULL,
  `group_source` varchar(150) DEFAULT NULL,
  `bertambah_side` enum('DEBIT','KREDIT') NOT NULL,
  `berkurang_side` enum('DEBIT','KREDIT') NOT NULL,
  `urutan` int unsigned NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_rule`),
  UNIQUE KEY `uk_tbkeu_report_rule_statement_code` (`statement_type`,`kode_rekening_normalized`),
  KEY `idx_tbkeu_report_rule_code` (`kode_rekening_normalized`),
  KEY `idx_tbkeu_report_rule_statement_order` (`statement_type`,`urutan`),
  KEY `idx_tbkeu_report_rule_batch` (`id_batch`),
  KEY `fk_tbkeu_report_rule_akun` (`id_akun`),
  CONSTRAINT `fk_tbkeu_report_rule_akun` FOREIGN KEY (`id_akun`) REFERENCES `tbkeu_akun` (`id_akun`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_tbkeu_report_rule_batch` FOREIGN KEY (`id_batch`) REFERENCES `tbkeu_karismaerp_import_batch` (`id_batch`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=498 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_saldo_awal_akun`
CREATE TABLE IF NOT EXISTS `tbkeu_saldo_awal_akun` (
  `id_saldo_awal` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_akun` bigint unsigned NOT NULL,
  `tanggal_saldo` date NOT NULL,
  `debit` decimal(19,4) NOT NULL DEFAULT '0.0000',
  `kredit` decimal(19,4) NOT NULL DEFAULT '0.0000',
  `keterangan` varchar(255) DEFAULT NULL,
  `is_migrated` tinyint(1) NOT NULL DEFAULT '0',
  `id_jurnal` bigint unsigned DEFAULT NULL,
  `created_by` bigint DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_by` bigint DEFAULT NULL,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `migrated_by` bigint DEFAULT NULL,
  `migrated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_saldo_awal`),
  UNIQUE KEY `uk_tbkeu_saldo_awal` (`id_akun`,`tanggal_saldo`),
  CONSTRAINT `fk_tbkeu_saldo_awal_akun` FOREIGN KEY (`id_akun`) REFERENCES `tbkeu_akun` (`id_akun`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_saldo_normal`
CREATE TABLE IF NOT EXISTS `tbkeu_saldo_normal` (
  `kode_saldo` varchar(20) NOT NULL,
  `nama_saldo` varchar(50) NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `urutan` smallint unsigned NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`kode_saldo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_sub_klasifikasi_akun`
CREATE TABLE IF NOT EXISTS `tbkeu_sub_klasifikasi_akun` (
  `id_sub_klasifikasi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_batch` bigint unsigned DEFAULT NULL,
  `kode_sub_klasifikasi` varchar(30) NOT NULL,
  `id_klasifikasi` tinyint unsigned NOT NULL,
  `nama_sub_klasifikasi` varchar(150) NOT NULL,
  `alias_sub_klasifikasi` varchar(150) DEFAULT NULL,
  `nama_temp_karismaerp` varchar(150) DEFAULT NULL,
  `cashflow_id` varchar(30) DEFAULT NULL,
  `tanggal_edit_source` varchar(50) DEFAULT NULL,
  `id_akun_header` bigint unsigned DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_sub_klasifikasi`),
  UNIQUE KEY `uk_tbkeu_sub_klasifikasi_kode` (`kode_sub_klasifikasi`),
  KEY `idx_tbkeu_sub_klasifikasi_klasifikasi` (`id_klasifikasi`),
  KEY `idx_tbkeu_sub_klasifikasi_header` (`id_akun_header`),
  KEY `idx_tbkeu_sub_klasifikasi_batch` (`id_batch`),
  CONSTRAINT `fk_tbkeu_sub_klasifikasi_batch` FOREIGN KEY (`id_batch`) REFERENCES `tbkeu_karismaerp_import_batch` (`id_batch`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_tbkeu_sub_klasifikasi_header` FOREIGN KEY (`id_akun_header`) REFERENCES `tbkeu_akun` (`id_akun`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_tbkeu_sub_klasifikasi_klasifikasi` FOREIGN KEY (`id_klasifikasi`) REFERENCES `tbkeu_klasifikasi_akun` (`id_klasifikasi`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_tipe_kontrol`
CREATE TABLE IF NOT EXISTS `tbkeu_tipe_kontrol` (
  `kode_tipe_kontrol` varchar(50) NOT NULL,
  `nama_tipe_kontrol` varchar(100) NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `urutan` smallint unsigned NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`kode_tipe_kontrol`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbkeu_transaksi_kasir`
CREATE TABLE IF NOT EXISTS `tbkeu_transaksi_kasir` (
  `id` int NOT NULL AUTO_INCREMENT,
  `no_transaksi` varchar(50) NOT NULL,
  `tanggal` date NOT NULL,
  `jenis_transaksi` enum('kas_masuk','kas_keluar') NOT NULL,
  `pilihan` varchar(255) NOT NULL,
  `nominal` decimal(18,2) NOT NULL DEFAULT '0.00',
  `nominal_kembali` decimal(15,2) NOT NULL DEFAULT '0.00',
  `keterangan` text,
  `id_user` int DEFAULT NULL,
  `nama_user` varchar(150) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `id_saldo_kasir` int DEFAULT NULL,
  `id_ref` int DEFAULT NULL,
  `is_settled` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `tanggal` (`tanggal`),
  KEY `jenis_transaksi` (`jenis_transaksi`),
  KEY `id_user` (`id_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tblpb_faktur_pajak`
CREATE TABLE IF NOT EXISTS `tblpb_faktur_pajak` (
  `id_faktur_pajak` int NOT NULL AUTO_INCREMENT,
  `id_lpb` int NOT NULL,
  `no_seri_fp` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tgl_fp` date DEFAULT NULL,
  `tgl_terima_fp` date DEFAULT NULL,
  `tgl_input_fp` datetime DEFAULT CURRENT_TIMESTAMP,
  `lapor_spt_masa` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id_faktur_pajak`),
  KEY `idx_fp_lpb` (`id_lpb`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_akun_tr`
CREATE TABLE IF NOT EXISTS `tbpo_akun_tr` (
  `id_akun` int NOT NULL AUTO_INCREMENT,
  `kd_akun` varchar(25) NOT NULL,
  `ket_akun` text NOT NULL,
  `input_by` varchar(25) NOT NULL,
  `create_at` datetime NOT NULL,
  `update_by` varchar(25) NOT NULL,
  `update_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_akun`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_barang`
CREATE TABLE IF NOT EXISTS `tbpo_barang` (
  `id_barang` int NOT NULL AUTO_INCREMENT,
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
  `kotak` int NOT NULL DEFAULT '0',
  `pcs` int NOT NULL DEFAULT '0',
  `dus` int NOT NULL DEFAULT '0',
  `berat` decimal(15,2) NOT NULL DEFAULT '0.00',
  `kubikasi` decimal(12,6) NOT NULL DEFAULT '0.000000',
  `isi` decimal(15,2) NOT NULL DEFAULT '0.00',
  `kemasan` decimal(15,2) NOT NULL DEFAULT '0.00',
  `note_barang` varchar(30) DEFAULT '' COMMENT 'DEAD_STOCK / SLOW_MOVING',
  `notepo` varchar(10) DEFAULT '' COMMENT 'SP (Sesuai PO) / TP (Tidak PO)',
  `kategori_logistik` varchar(30) DEFAULT '' COMMENT 'BENIH / OBAT_TANPA_LOT / OBAT_DENGAN_LOT',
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
  `kode_akun_retur_penjualan` varchar(30) DEFAULT '41034',
  `panjang` int NOT NULL DEFAULT '0',
  `lebar` int NOT NULL DEFAULT '0',
  `tinggi` int NOT NULL DEFAULT '0',
  `min_margin_percent` decimal(5,2) DEFAULT '10.00',
  PRIMARY KEY (`id_barang`),
  KEY `idx_kode_barang` (`kode_barang`),
  KEY `idx_kd_suplier` (`kd_suplier`),
  KEY `idx_tbpo_barang_kode` (`kode_barang`),
  KEY `idx_tbpo_barang_nama` (`nama_barang`(100))
) ENGINE=InnoDB AUTO_INCREMENT=7969 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_barang_akun`
CREATE TABLE IF NOT EXISTS `tbpo_barang_akun` (
  `kode_barang` varchar(30) NOT NULL,
  `kode_akun_penjualan` varchar(30) DEFAULT NULL,
  `kode_akun_persediaan` varchar(30) DEFAULT NULL,
  `kode_akun_harga_pokok` varchar(30) DEFAULT NULL,
  `kode_akun_retur_penjualan` varchar(30) DEFAULT NULL,
  `kode_akun_pengiriman_beli` varchar(30) DEFAULT NULL,
  `kode_akun_pengiriman_jual` varchar(30) DEFAULT NULL,
  PRIMARY KEY (`kode_barang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_barang_nk`
CREATE TABLE IF NOT EXISTS `tbpo_barang_nk` (
  `id_brg_nk` int NOT NULL AUTO_INCREMENT,
  `kd_barang` varchar(25) NOT NULL,
  `kd_br_adm` varchar(25) NOT NULL,
  `kat_barang` varchar(25) NOT NULL,
  `nama_barang` text NOT NULL,
  `descnk` text NOT NULL,
  `satuan` int NOT NULL,
  `minimum_stock` decimal(18,2) NOT NULL DEFAULT '0.00',
  `gbr_barang` text NOT NULL,
  `qrcode_path` text NOT NULL,
  `qrcode_data` varchar(50) NOT NULL,
  `inputer` varchar(25) NOT NULL,
  `create_at` datetime NOT NULL,
  `last_updated` varchar(25) NOT NULL,
  `update_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `kd_lokasi` int NOT NULL,
  PRIMARY KEY (`id_brg_nk`),
  KEY `idx_barang_nk_kd_barang` (`kd_barang`),
  KEY `idx_barang_nk_kd_lokasi` (`kd_lokasi`)
) ENGINE=InnoDB AUTO_INCREMENT=882 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_barang_nk_lokasi`
CREATE TABLE IF NOT EXISTS `tbpo_barang_nk_lokasi` (
  `id_lokasi` int NOT NULL AUTO_INCREMENT,
  `nama_lokasi` text NOT NULL,
  PRIMARY KEY (`id_lokasi`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_barang_packaging`
CREATE TABLE IF NOT EXISTS `tbpo_barang_packaging` (
  `id_packaging` int NOT NULL AUTO_INCREMENT,
  `id_barang` int NOT NULL,
  `isi_kemasan` decimal(20,6) DEFAULT NULL,
  `satuan_kemasan` varchar(20) DEFAULT NULL,
  `isi_per_dos` decimal(20,6) DEFAULT NULL,
  `isi_per_inner` decimal(20,6) DEFAULT NULL,
  `inner_per_dos` decimal(20,6) DEFAULT NULL,
  `satuan_dasar` varchar(20) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_packaging`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_detail_po`
CREATE TABLE IF NOT EXISTS `tbpo_detail_po` (
  `id_det_po` int NOT NULL AUTO_INCREMENT,
  `kd_po` varchar(255) NOT NULL,
  `no_po` varchar(255) NOT NULL,
  `tgl_transaksi` date NOT NULL,
  `kd_suplier` varchar(25) NOT NULL,
  `kd_barang` varchar(25) NOT NULL,
  `nama_barang` text NOT NULL,
  `satuan` text NOT NULL,
  `qty` double NOT NULL,
  `isi` decimal(15,2) DEFAULT '0.00',
  `kemasan` decimal(15,2) DEFAULT '0.00',
  `qty_kecil` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `hrg_satuan` double NOT NULL,
  `harga_satuan_exclude` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `harga_satuan_kecil` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `harga_satuan_kecil_exclude` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `hrg_diskon` double NOT NULL DEFAULT '0',
  `hrg_total` double NOT NULL,
  `hrg_total_diskon` double NOT NULL DEFAULT '0',
  `id_diskon_merk` int DEFAULT NULL,
  `satuan_diskon` varchar(10) DEFAULT NULL,
  `nominal_diskon` decimal(15,2) NOT NULL DEFAULT '0.00',
  `diskon_satuan_kecil` decimal(15,2) NOT NULL DEFAULT '0.00',
  `harga_satuan_kecil_setelah_diskon` decimal(15,2) NOT NULL DEFAULT '0.00',
  `total_harga_setelah_diskon` decimal(15,2) NOT NULL DEFAULT '0.00',
  `is_bonus` tinyint(1) NOT NULL DEFAULT '0',
  `keterangan_bonus` varchar(255) NOT NULL DEFAULT '',
  `keterangan_harga_ppn` varchar(20) NOT NULL DEFAULT '',
  `kd_user` varchar(25) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_det_po`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_detail_po_nk`
CREATE TABLE IF NOT EXISTS `tbpo_detail_po_nk` (
  `id_det_po_nk` int NOT NULL AUTO_INCREMENT,
  `kd_po_nk` varchar(25) NOT NULL,
  `kd_po_req` varchar(25) NOT NULL,
  `kd_user` varchar(25) NOT NULL,
  `tgl_transaksi` text NOT NULL,
  `kd_bsys` varchar(25) NOT NULL,
  `kd_barang` varchar(25) NOT NULL,
  `nama_barang` text NOT NULL,
  `deskripsi` text NOT NULL,
  `keterangan` text NOT NULL,
  `qty` int NOT NULL,
  `satuan` int NOT NULL,
  `kat_barang` varchar(25) NOT NULL,
  `hrg_satuan` int NOT NULL,
  `hrg_nyata` int NOT NULL,
  `total_harga` int NOT NULL,
  `total_nyata` int NOT NULL,
  `gbr_produk` varchar(255) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_det_po_nk`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_detail_req`
CREATE TABLE IF NOT EXISTS `tbpo_detail_req` (
  `id_det_po_nk` int NOT NULL AUTO_INCREMENT,
  `kd_po_nk` varchar(25) NOT NULL,
  `kd_user` varchar(25) NOT NULL,
  `tgl_transaksi` text NOT NULL,
  `kd_bsys` varchar(25) NOT NULL,
  `kd_barang` varchar(25) NOT NULL,
  `nama_barang` text NOT NULL,
  `deskripsi` text NOT NULL,
  `keterangan` text NOT NULL,
  `qty` int NOT NULL,
  `satuan` int NOT NULL,
  `kat_barang` varchar(25) NOT NULL,
  `status` int NOT NULL,
  `sts_done` int NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_det_po_nk`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_diskon`
CREATE TABLE IF NOT EXISTS `tbpo_diskon` (
  `id_diskon` int NOT NULL AUTO_INCREMENT,
  `kd_po` varchar(255) NOT NULL,
  `kd_suplier` varchar(25) NOT NULL,
  `keterangan` varchar(255) NOT NULL,
  `nominal` double NOT NULL,
  PRIMARY KEY (`id_diskon`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_diskon_merk`
CREATE TABLE IF NOT EXISTS `tbpo_diskon_merk` (
  `id_diskon` int NOT NULL AUTO_INCREMENT,
  `no_po` varchar(50) DEFAULT NULL,
  `merk_barang` varchar(255) NOT NULL,
  `satuan_diskon` enum('BOX','PCS','LTR','KG') NOT NULL,
  `nominal_diskon` decimal(15,2) NOT NULL DEFAULT '0.00',
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_diskon`),
  KEY `idx_merk_barang` (`merk_barang`),
  KEY `idx_no_po` (`no_po`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_file_bukti_beli`
CREATE TABLE IF NOT EXISTS `tbpo_file_bukti_beli` (
  `id_fk_bukti` int NOT NULL AUTO_INCREMENT,
  `kd_po_nk` varchar(255) NOT NULL,
  `keterangan` text NOT NULL,
  `user_upload` varchar(255) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_uploaded` varchar(255) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_fk_bukti`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_file_nk`
CREATE TABLE IF NOT EXISTS `tbpo_file_nk` (
  `id_file_nk` int NOT NULL AUTO_INCREMENT,
  `kd_po_nk` varchar(255) NOT NULL,
  `keterangan` text NOT NULL,
  `user_upload` varchar(25) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_uploaded` varchar(255) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_file_nk`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_formula`
CREATE TABLE IF NOT EXISTS `tbpo_formula` (
  `id_formula` int NOT NULL AUTO_INCREMENT,
  `kode_formula` varchar(50) NOT NULL,
  `nama_formula` varchar(150) NOT NULL,
  `deskripsi` text,
  `formula_expression` text NOT NULL,
  `output_label` varchar(100) NOT NULL,
  `output_unit` varchar(50) DEFAULT NULL,
  `rounding_mode` enum('none','round','ceil','floor') DEFAULT 'none',
  `decimal_place` int DEFAULT '2',
  `status` tinyint DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_formula`),
  UNIQUE KEY `kode_formula` (`kode_formula`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_formula_result`
CREATE TABLE IF NOT EXISTS `tbpo_formula_result` (
  `id_result` int NOT NULL AUTO_INCREMENT,
  `id_po_detail` int DEFAULT NULL,
  `id_formula` int NOT NULL,
  `input_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `formula_expression` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `result_value` decimal(20,6) NOT NULL,
  `result_label` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `result_unit` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_result`),
  KEY `id_formula` (`id_formula`),
  CONSTRAINT `tbpo_formula_result_ibfk_1` FOREIGN KEY (`id_formula`) REFERENCES `tbpo_formula` (`id_formula`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_formula_variable`
CREATE TABLE IF NOT EXISTS `tbpo_formula_variable` (
  `id_variable` int NOT NULL AUTO_INCREMENT,
  `id_formula` int NOT NULL,
  `variable_key` varchar(100) NOT NULL,
  `variable_label` varchar(150) NOT NULL,
  `input_type` enum('number','decimal','currency') DEFAULT 'decimal',
  `unit` varchar(50) DEFAULT NULL,
  `default_value` decimal(20,6) DEFAULT NULL,
  `is_required` tinyint DEFAULT '1',
  `sort_order` int DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_variable`),
  KEY `id_formula` (`id_formula`),
  CONSTRAINT `tbpo_formula_variable_ibfk_1` FOREIGN KEY (`id_formula`) REFERENCES `tbpo_formula` (`id_formula`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_generate_kd`
CREATE TABLE IF NOT EXISTS `tbpo_generate_kd` (
  `id` int NOT NULL AUTO_INCREMENT,
  `kd_barang` varchar(25) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_generate_kd_ponk`
CREATE TABLE IF NOT EXISTS `tbpo_generate_kd_ponk` (
  `id` int NOT NULL AUTO_INCREMENT,
  `kd_barang` varchar(25) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_generateqrcode`
CREATE TABLE IF NOT EXISTS `tbpo_generateqrcode` (
  `id_gqrcode` int NOT NULL AUTO_INCREMENT,
  `kd_qrcode` varchar(25) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_gqrcode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_kat_br`
CREATE TABLE IF NOT EXISTS `tbpo_kat_br` (
  `id_kat_br` int NOT NULL AUTO_INCREMENT,
  `kd_kat` varchar(25) NOT NULL,
  `nama_kategori` text NOT NULL,
  `keterangan` text NOT NULL,
  PRIMARY KEY (`id_kat_br`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_note_barang`
CREATE TABLE IF NOT EXISTS `tbpo_note_barang` (
  `id_nt_barang` int NOT NULL AUTO_INCREMENT,
  `kd_po` varchar(25) NOT NULL,
  `kd_suplier` varchar(25) NOT NULL,
  `isi_note` text NOT NULL,
  `color_box` text NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_nt_barang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_note_direktur`
CREATE TABLE IF NOT EXISTS `tbpo_note_direktur` (
  `id_note` int NOT NULL AUTO_INCREMENT,
  `kd_po` varchar(25) NOT NULL,
  `isi_note` text NOT NULL,
  `kd_user` varchar(25) NOT NULL,
  `nama_user` text NOT NULL,
  `note_for` int NOT NULL,
  `update_status` int NOT NULL,
  `create_at` text NOT NULL,
  `log_create` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_note`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_note_pembelian`
CREATE TABLE IF NOT EXISTS `tbpo_note_pembelian` (
  `id_nt_pembelian` int NOT NULL AUTO_INCREMENT,
  `kd_po` varchar(25) NOT NULL,
  `keterangan` text NOT NULL,
  `kd_user` varchar(25) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_nt_pembelian`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_notetemplate`
CREATE TABLE IF NOT EXISTS `tbpo_notetemplate` (
  `id_nt_template` int NOT NULL AUTO_INCREMENT,
  `kd_nt_template` varchar(255) NOT NULL,
  `nama_note` text NOT NULL,
  `shipment_to` text NOT NULL,
  `alamat_ship` text NOT NULL,
  `cp_shipment` text NOT NULL,
  `no_cp` text NOT NULL,
  `ket_1` text NOT NULL,
  `ket_2` text NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_nt_template`)
) ENGINE=InnoDB AUTO_INCREMENT=35 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_nt_tmp_pembelian`
CREATE TABLE IF NOT EXISTS `tbpo_nt_tmp_pembelian` (
  `id_tmp_nt_pembelian` int NOT NULL AUTO_INCREMENT,
  `keterangan` text NOT NULL,
  `kd_user` varchar(25) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_tmp_nt_pembelian`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_po`
CREATE TABLE IF NOT EXISTS `tbpo_po` (
  `id_po` int NOT NULL AUTO_INCREMENT,
  `kd_po` varchar(255) NOT NULL,
  `no_po` varchar(255) NOT NULL,
  `tgl_transaksi` date NOT NULL,
  `kd_suplier` varchar(25) NOT NULL,
  `jml_item` int NOT NULL,
  `total_harga` double NOT NULL,
  `total_harga_diskon` double NOT NULL DEFAULT '0',
  `keterangan_harga_ppn` varchar(20) NOT NULL DEFAULT '',
  `total_harga_include` double NOT NULL DEFAULT '0',
  `total_harga_exlude` double NOT NULL DEFAULT '0',
  `total_harga_diskon_include` double NOT NULL DEFAULT '0',
  `total_harga_diskon_exlude` double NOT NULL DEFAULT '0',
  `status` varchar(255) NOT NULL,
  `tax` int NOT NULL,
  `hrg_pajak` double NOT NULL,
  `tmpo_pembayaran` int NOT NULL,
  `gdg_pengiriman` varchar(255) NOT NULL,
  `acc_with` varchar(25) NOT NULL,
  `kd_printout_note` varchar(25) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `tgl_perubahan_po` date DEFAULT NULL,
  `top` int DEFAULT '0' COMMENT 'Term of Payment dalam hari',
  PRIMARY KEY (`id_po`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_po_nk`
CREATE TABLE IF NOT EXISTS `tbpo_po_nk` (
  `id_po_nk` int NOT NULL AUTO_INCREMENT,
  `jns_po` int NOT NULL,
  `kd_po_nk` varchar(25) NOT NULL,
  `kd_po_req` varchar(25) NOT NULL,
  `nopo` text NOT NULL,
  `kd_user` varchar(25) NOT NULL,
  `nm_user` text NOT NULL,
  `tgl_transaksi` text NOT NULL,
  `jml_item` int NOT NULL,
  `total_harga` int NOT NULL,
  `status` varchar(25) NOT NULL,
  `departemen` text NOT NULL,
  `tj_pembelian` text NOT NULL,
  `tax` int NOT NULL,
  `hrg_pajak` int NOT NULL,
  `hrg_nyata` int NOT NULL,
  `status_hrg_nyata` int NOT NULL,
  `acc_with` varchar(25) NOT NULL,
  `acc_with_kadep` varchar(255) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_po_nk`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_ratings`
CREATE TABLE IF NOT EXISTS `tbpo_ratings` (
  `id_rating` int NOT NULL AUTO_INCREMENT,
  `kd_user` varchar(25) NOT NULL,
  `kdq_rate` varchar(25) NOT NULL,
  `u_rate` int NOT NULL,
  `inpt_by` varchar(25) NOT NULL,
  `create_at` datetime NOT NULL,
  `update_by` varchar(25) NOT NULL,
  `update_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_rating`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_realisasi_detail_po_nk`
CREATE TABLE IF NOT EXISTS `tbpo_realisasi_detail_po_nk` (
  `id_realisasi_detail` int NOT NULL AUTO_INCREMENT,
  `kd_po_nk` varchar(25) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_det_po_nk` int NOT NULL,
  `qty_pengajuan` decimal(15,2) NOT NULL DEFAULT '0.00',
  `harga_pengajuan` decimal(18,2) NOT NULL DEFAULT '0.00',
  `total_pengajuan` decimal(18,2) NOT NULL DEFAULT '0.00',
  `qty_nyata` decimal(15,2) NOT NULL DEFAULT '0.00',
  `harga_nyata` decimal(18,2) NOT NULL DEFAULT '0.00',
  `total_nyata` decimal(18,2) NOT NULL DEFAULT '0.00',
  `selisih_harga` decimal(18,2) NOT NULL DEFAULT '0.00',
  `status_approval_harga` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'BELUM_INPUT',
  `alasan_realisasi` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` varchar(25) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `updated_by` varchar(25) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `approved_by` varchar(25) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_realisasi_detail`),
  UNIQUE KEY `uq_realisasi_detail_po_nk` (`id_det_po_nk`),
  KEY `idx_realisasi_detail_kd_po_nk` (`kd_po_nk`),
  KEY `idx_realisasi_detail_status_approval` (`status_approval_harga`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_realisasi_harganyata_log`
CREATE TABLE IF NOT EXISTS `tbpo_realisasi_harganyata_log` (
  `id_log` int NOT NULL AUTO_INCREMENT,
  `kd_po_nk` varchar(25) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_det_po_nk` int NOT NULL DEFAULT '0',
  `aksi` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `kd_user` varchar(25) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `nama_user` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_log`),
  KEY `idx_log_realisasi_po_nk` (`kd_po_nk`),
  KEY `idx_log_realisasi_detail` (`id_det_po_nk`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_realisasi_po_nk`
CREATE TABLE IF NOT EXISTS `tbpo_realisasi_po_nk` (
  `id_realisasi_po` int NOT NULL AUTO_INCREMENT,
  `kd_po_nk` varchar(25) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_realisasi` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'DRAFT',
  `created_by` varchar(25) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `updated_by` varchar(25) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_realisasi_po`),
  UNIQUE KEY `uq_realisasi_po_nk` (`kd_po_nk`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_req_masterbarang`
CREATE TABLE IF NOT EXISTS `tbpo_req_masterbarang` (
  `id_reqmbarang` int NOT NULL AUTO_INCREMENT,
  `nama_barang` text NOT NULL,
  `deskripsi` text NOT NULL,
  `satuan` int NOT NULL,
  `req_by` varchar(25) NOT NULL,
  PRIMARY KEY (`id_reqmbarang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_req_nk`
CREATE TABLE IF NOT EXISTS `tbpo_req_nk` (
  `id_po_nk` int NOT NULL AUTO_INCREMENT,
  `jns_po` int NOT NULL,
  `kd_po_nk` varchar(25) NOT NULL,
  `kd_user` varchar(25) NOT NULL,
  `nm_user` text NOT NULL,
  `tgl_transaksi` text NOT NULL,
  `tgl_ambil` text NOT NULL,
  `jml_item` int NOT NULL,
  `status` varchar(25) NOT NULL,
  `departemen` text NOT NULL,
  `tj_pembelian` text NOT NULL,
  `acc_with` varchar(25) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_po_nk`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_satuan`
CREATE TABLE IF NOT EXISTS `tbpo_satuan` (
  `id_satuan` int NOT NULL AUTO_INCREMENT,
  `nm_satuan` text NOT NULL,
  PRIMARY KEY (`id_satuan`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_set_note`
CREATE TABLE IF NOT EXISTS `tbpo_set_note` (
  `id_set_note` int NOT NULL AUTO_INCREMENT,
  `note` text NOT NULL,
  PRIMARY KEY (`id_set_note`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_set_tax`
CREATE TABLE IF NOT EXISTS `tbpo_set_tax` (
  `id_tax` int NOT NULL AUTO_INCREMENT,
  `nm_tax` int NOT NULL,
  PRIMARY KEY (`id_tax`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_sosialisasi`
CREATE TABLE IF NOT EXISTS `tbpo_sosialisasi` (
  `id` int NOT NULL AUTO_INCREMENT,
  `module` int NOT NULL,
  `kd_user` varchar(25) NOT NULL,
  `status_nkomersil` int NOT NULL,
  `create_at` datetime NOT NULL,
  `done_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_suplier`
CREATE TABLE IF NOT EXISTS `tbpo_suplier` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_suplier` int DEFAULT NULL,
  `kd_suplier` varchar(255) DEFAULT NULL,
  `nama_suplier` varchar(255) DEFAULT NULL,
  `alamat_suplier` varchar(255) DEFAULT NULL,
  `no_telpon` varchar(255) DEFAULT NULL,
  `no_fax` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `gbr_logo` varchar(255) DEFAULT NULL,
  `pengakuan_konsinyasi` enum('SAAT_LPB','SAAT_TERJUAL') NOT NULL DEFAULT 'SAAT_LPB' COMMENT 'Mode pengakuan pembelian barang konsinyasi: SAAT_LPB (jurnal di awal) atau SAAT_TERJUAL (jurnal saat settlement)',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=308 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_suplier_bck`
CREATE TABLE IF NOT EXISTS `tbpo_suplier_bck` (
  `id_suplier` int NOT NULL AUTO_INCREMENT,
  `kd_suplier` varchar(25) NOT NULL,
  `nama_suplier` text NOT NULL,
  `alamat_suplier` text NOT NULL,
  `no_telpon` text NOT NULL,
  `no_fax` text NOT NULL,
  `email` varchar(255) NOT NULL,
  `gbr_logo` varchar(255) NOT NULL,
  PRIMARY KEY (`id_suplier`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_tmp_diskon`
CREATE TABLE IF NOT EXISTS `tbpo_tmp_diskon` (
  `id_tmp_diskon` int NOT NULL AUTO_INCREMENT,
  `kd_suplier` varchar(25) NOT NULL,
  `nama_diskon` text NOT NULL,
  `nominal` double NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_tmp_diskon`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_tmp_item`
CREATE TABLE IF NOT EXISTS `tbpo_tmp_item` (
  `id_tmp` int NOT NULL AUTO_INCREMENT,
  `kode_barang` varchar(255) NOT NULL,
  `kd_user` varchar(25) NOT NULL,
  `nama_barang` text NOT NULL,
  `kode_suplier` varchar(255) NOT NULL,
  `satuan` varchar(255) NOT NULL,
  `qty` double NOT NULL,
  `isi` decimal(15,2) DEFAULT '0.00',
  `kemasan` decimal(15,2) DEFAULT '0.00',
  `qty_kecil` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `harga_satuan` double NOT NULL,
  `harga_satuan_exclude` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `harga_satuan_kecil` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `harga_satuan_kecil_exclude` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `total_harga` double NOT NULL,
  `is_bonus` varchar(50) NOT NULL DEFAULT '0',
  `keterangan_bonus` varchar(255) NOT NULL DEFAULT '',
  `keterangan_harga_ppn` varchar(20) NOT NULL DEFAULT '',
  PRIMARY KEY (`id_tmp`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_tmp_item_nk`
CREATE TABLE IF NOT EXISTS `tbpo_tmp_item_nk` (
  `id_tmp_nk` int NOT NULL AUTO_INCREMENT,
  `jnis_po` int NOT NULL,
  `nama_barang` text NOT NULL,
  `deskripsi` text NOT NULL,
  `keterangan` text NOT NULL,
  `qty` int NOT NULL,
  `satuan` int NOT NULL,
  `hrg_satuan` int NOT NULL,
  `total_harga` int NOT NULL,
  `kd_bsys` varchar(25) NOT NULL,
  `kd_barang` varchar(25) NOT NULL,
  `kat_barang` varchar(25) NOT NULL,
  `kd_user` varchar(25) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_tmp_nk`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_tmp_note_barang`
CREATE TABLE IF NOT EXISTS `tbpo_tmp_note_barang` (
  `id_nt_tmp_barang` int NOT NULL AUTO_INCREMENT,
  `kd_suplier` varchar(25) NOT NULL,
  `isi_note` text NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_nt_tmp_barang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_tmp_tax`
CREATE TABLE IF NOT EXISTS `tbpo_tmp_tax` (
  `id_tmp_tax` int NOT NULL AUTO_INCREMENT,
  `kd_suplier` varchar(25) NOT NULL,
  `tax` int NOT NULL,
  PRIMARY KEY (`id_tmp_tax`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_tracking_po`
CREATE TABLE IF NOT EXISTS `tbpo_tracking_po` (
  `id_po_tracking` int NOT NULL AUTO_INCREMENT,
  `kd_po` varchar(255) NOT NULL,
  `status` text NOT NULL,
  `createat` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_po_tracking`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_transaksi`
CREATE TABLE IF NOT EXISTS `tbpo_transaksi` (
  `id_transnk` int NOT NULL AUTO_INCREMENT,
  `kd_akun` varchar(25) NOT NULL,
  `kd_po_nk` varchar(25) NOT NULL,
  `kd_barang` varchar(25) NOT NULL,
  `kd_barangsys` varchar(25) NOT NULL,
  `keterangan` text NOT NULL,
  `kat_barang` varchar(25) NOT NULL,
  `tr_qty` double NOT NULL,
  `satuan` int NOT NULL,
  `inputer` varchar(25) NOT NULL,
  `req_by` varchar(25) NOT NULL,
  `tgl_transaksi` text NOT NULL,
  `create_at` date NOT NULL,
  `last_updated_by` varchar(25) NOT NULL,
  `update_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_transnk`),
  KEY `idx_transaksi_barang_akun` (`kd_barang`,`kd_akun`),
  KEY `idx_transaksi_barang_tanggal` (`kd_barang`,`tgl_transaksi`(10))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_transaksi_tmp`
CREATE TABLE IF NOT EXISTS `tbpo_transaksi_tmp` (
  `id_transnk` int NOT NULL AUTO_INCREMENT,
  `kd_akun` varchar(25) NOT NULL,
  `kd_po_nk` varchar(25) NOT NULL,
  `kd_barang` varchar(25) NOT NULL,
  `kd_barangsys` varchar(25) NOT NULL,
  `kat_barang` varchar(25) NOT NULL,
  `tr_qty` double NOT NULL,
  `satuan` int NOT NULL,
  `hrg_satuan` int NOT NULL,
  `status` varchar(255) NOT NULL,
  `keterangan` text NOT NULL,
  `inputer` varchar(25) NOT NULL,
  `create_at` datetime NOT NULL,
  `last_updated_by` varchar(25) NOT NULL,
  `update_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_transnk`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_transaksi_trashbin`
CREATE TABLE IF NOT EXISTS `tbpo_transaksi_trashbin` (
  `id_trashbin` int NOT NULL AUTO_INCREMENT,
  `kd_akun` varchar(25) NOT NULL,
  `kd_po_nk` varchar(25) NOT NULL,
  `kd_barang` varchar(25) NOT NULL,
  `kd_barangsys` varchar(25) NOT NULL,
  `keterangan` text NOT NULL,
  `kat_barang` varchar(25) NOT NULL,
  `tr_qty` double NOT NULL,
  `satuan` int NOT NULL,
  `inputer` varchar(25) NOT NULL,
  `req_by` varchar(25) NOT NULL,
  `tgl_transaksi` text NOT NULL,
  `create_at` date NOT NULL,
  `last_updated_by` varchar(25) NOT NULL,
  PRIMARY KEY (`id_trashbin`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbpo_user`
CREATE TABLE IF NOT EXISTS `tbpo_user` (
  `id_user` int NOT NULL AUTO_INCREMENT,
  `kode_user` varchar(25) NOT NULL,
  `nama_user` text NOT NULL,
  `username` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `aksess_lv` int NOT NULL,
  `departement` varchar(255) NOT NULL,
  PRIMARY KEY (`id_user`)
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbq_module`
CREATE TABLE IF NOT EXISTS `tbq_module` (
  `id_qmodule` int NOT NULL AUTO_INCREMENT,
  `kd_module` varchar(25) NOT NULL,
  `type_m` int NOT NULL,
  `nm_module` text NOT NULL,
  `m_status` int NOT NULL,
  `create_at` datetime NOT NULL,
  `update_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `lastupdated` varchar(25) NOT NULL,
  PRIMARY KEY (`id_qmodule`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbq_nilaim`
CREATE TABLE IF NOT EXISTS `tbq_nilaim` (
  `id` int NOT NULL AUTO_INCREMENT,
  `kd_reviewq` varchar(25) NOT NULL,
  `kd_module` varchar(25) NOT NULL,
  `nilai` int NOT NULL,
  `inputer` varchar(25) NOT NULL,
  `create_at` datetime NOT NULL,
  `update_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbq_review_pic`
CREATE TABLE IF NOT EXISTS `tbq_review_pic` (
  `id_review` int NOT NULL AUTO_INCREMENT,
  `kd_module` varchar(25) NOT NULL,
  `kd_reviewq` varchar(25) NOT NULL,
  `isi_review` text NOT NULL,
  `nilai` int NOT NULL,
  `inputer` varchar(25) NOT NULL,
  `create_at` datetime NOT NULL,
  `update_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_review`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbq_review_q`
CREATE TABLE IF NOT EXISTS `tbq_review_q` (
  `id_reviewq` int NOT NULL AUTO_INCREMENT,
  `kd_reviewq` varchar(25) NOT NULL,
  `kd_module` varchar(25) NOT NULL,
  `question` text NOT NULL,
  `inputer` varchar(25) NOT NULL,
  `create_at` datetime NOT NULL,
  `update_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_reviewq`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbrp_activity_log`
CREATE TABLE IF NOT EXISTS `tbrp_activity_log` (
  `id_log` int unsigned NOT NULL AUTO_INCREMENT,
  `no_referensi` varchar(50) NOT NULL,
  `tipe_referensi` enum('spr','retur') NOT NULL,
  `aksi` varchar(50) NOT NULL,
  `status_awal` varchar(50) DEFAULT NULL,
  `status_akhir` varchar(50) DEFAULT NULL,
  `catatan` text,
  `user_by` varchar(150) NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_log`),
  KEY `idx_no_referensi` (`no_referensi`),
  KEY `idx_tipe_referensi` (`tipe_referensi`),
  KEY `idx_aksi` (`aksi`),
  KEY `idx_user_by` (`user_by`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbrp_retur_penjualan_detail`
CREATE TABLE IF NOT EXISTS `tbrp_retur_penjualan_detail` (
  `id_retur_detail` int unsigned NOT NULL AUTO_INCREMENT,
  `id_retur` int unsigned NOT NULL,
  `id_spr_detail` int unsigned DEFAULT NULL,
  `no_urut` tinyint unsigned NOT NULL DEFAULT '1',
  `kd_barang` varchar(50) DEFAULT NULL,
  `nama_barang` varchar(250) DEFAULT NULL,
  `satuan` varchar(50) DEFAULT NULL,
  `no_faktur` varchar(80) DEFAULT NULL,
  `no_batch` varchar(80) DEFAULT NULL,
  `expired_date` date DEFAULT NULL,
  `qty_retur` decimal(12,3) NOT NULL DEFAULT '0.000',
  `harga_satuan` decimal(15,2) NOT NULL DEFAULT '0.00',
  PRIMARY KEY (`id_retur_detail`),
  KEY `idx_id_retur` (`id_retur`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbrp_retur_penjualan_header`
CREATE TABLE IF NOT EXISTS `tbrp_retur_penjualan_header` (
  `id_retur` int unsigned NOT NULL AUTO_INCREMENT,
  `no_retur` varchar(40) NOT NULL,
  `tipe_retur` enum('biasa','replace','service','konsinyasi') NOT NULL DEFAULT 'biasa',
  `total_nilai_retur` decimal(15,2) NOT NULL DEFAULT '0.00',
  `sisa_saldo_retur` decimal(15,2) NOT NULL DEFAULT '0.00',
  `id_spr` int unsigned NOT NULL,
  `no_spr` varchar(30) NOT NULL,
  `gudang_id` int DEFAULT NULL,
  `tanggal_retur` date NOT NULL,
  `kd_customer` varchar(30) DEFAULT NULL,
  `nama_customer` varchar(200) DEFAULT NULL,
  `alamat` varchar(300) DEFAULT NULL,
  `nama_sales` varchar(150) DEFAULT NULL,
  `catatan_logistik` text,
  `status_retur` enum('draft','menunggu_verifikasi','retur_menunggu_kadepub','retur_menunggu_mngacc','retur_menunggu_mngsc','retur_menunggu_mngse','retur_menunggu_kadepsc','retur_menunggu_dirop','retur_menunggu_dirut','menunggu_collection','menunggu_kasir','selesai','ditolak') NOT NULL DEFAULT 'menunggu_verifikasi',
  `is_revisi` tinyint(1) NOT NULL DEFAULT '0',
  `admretur_by_retur` varchar(150) DEFAULT NULL,
  `admretur_at_retur` datetime DEFAULT NULL,
  `catatan_admretur` text,
  `collection_by` varchar(150) DEFAULT NULL,
  `collection_at` datetime DEFAULT NULL,
  `catatan_collection` text,
  `no_faktur_potong` varchar(500) DEFAULT NULL,
  `create_by_retur` varchar(150) DEFAULT NULL,
  `create_at_retur` datetime DEFAULT CURRENT_TIMESTAMP,
  `update_by_retur` varchar(150) DEFAULT NULL,
  `update_at_retur` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `kasir_by` varchar(150) DEFAULT NULL,
  `kasir_at` datetime DEFAULT NULL,
  `catatan_kasir` text,
  `kadepub_by_retur` varchar(150) DEFAULT NULL,
  `kadepub_at_retur` datetime DEFAULT NULL,
  `catatan_kadepub_retur` text,
  `mngacc_by_retur` varchar(150) DEFAULT NULL,
  `mngacc_at_retur` datetime DEFAULT NULL,
  `catatan_mngacc_retur` text,
  `koorsc_by_retur` varchar(150) DEFAULT NULL,
  `koorsc_at_retur` datetime DEFAULT NULL,
  `catatan_koorsc_retur` text,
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
  `mngsc_by_retur` varchar(150) DEFAULT NULL,
  `mngsc_at_retur` datetime DEFAULT NULL,
  `catatan_mngsc_retur` text,
  `admin_stock_at_retur` datetime DEFAULT NULL,
  `admin_stock_by_retur` varchar(150) DEFAULT NULL,
  `catatan_admin_stock` text,
  PRIMARY KEY (`id_retur`),
  UNIQUE KEY `uq_no_retur` (`no_retur`),
  KEY `idx_id_spr_retur` (`id_spr`),
  KEY `idx_status_retur` (`status_retur`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbrp_spr_detail`
CREATE TABLE IF NOT EXISTS `tbrp_spr_detail` (
  `id_spr_detail` int unsigned NOT NULL AUTO_INCREMENT,
  `id_spr` int unsigned NOT NULL,
  `no_urut` tinyint unsigned NOT NULL DEFAULT '1',
  `kd_barang` varchar(50) DEFAULT NULL,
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
  `alasan_lainlain` varchar(300) DEFAULT NULL,
  PRIMARY KEY (`id_spr_detail`),
  KEY `idx_id_spr` (`id_spr`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbrp_spr_header`
CREATE TABLE IF NOT EXISTS `tbrp_spr_header` (
  `id_spr` int unsigned NOT NULL AUTO_INCREMENT,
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
  `update_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `admin_stock_at` datetime DEFAULT NULL,
  `admin_stock_by` varchar(150) DEFAULT NULL,
  `admin_stock_catatan` text,
  `koor_sc_at` datetime DEFAULT NULL,
  `koor_sc_by` varchar(150) DEFAULT NULL,
  `koor_sc_catatan` text,
  PRIMARY KEY (`id_spr`),
  UNIQUE KEY `uq_no_spr` (`no_spr`),
  KEY `idx_status` (`status`),
  KEY `idx_create_by` (`create_by`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbso_activity_log`
CREATE TABLE IF NOT EXISTS `tbso_activity_log` (
  `id` int NOT NULL AUTO_INCREMENT,
  `no_so` varchar(50) DEFAULT NULL,
  `no_faktur` varchar(30) DEFAULT NULL,
  `aksi` varchar(50) NOT NULL,
  `keterangan` text,
  `detail_produk` text,
  `dilakukan_oleh` varchar(100) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=56 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbso_approval_harga`
CREATE TABLE IF NOT EXISTS `tbso_approval_harga` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_so` int NOT NULL,
  `id_so_detail` int NOT NULL,
  `harga_lama` decimal(15,2) NOT NULL,
  `harga_baru` decimal(15,2) NOT NULL,
  `requested_by` varchar(100) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `approved_by` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id_so` (`id_so`),
  KEY `id_so_detail` (`id_so_detail`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbso_cancel_partial_request`
CREATE TABLE IF NOT EXISTS `tbso_cancel_partial_request` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_so` int NOT NULL,
  `id_so_detail` int NOT NULL,
  `qty_cancel` decimal(15,3) NOT NULL,
  `status` enum('pending','approved','rejected') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `request_by` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `request_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `approve_by` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `approve_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_cpreq_id_so` (`id_so`),
  KEY `fk_cpreq_id_so_detail` (`id_so_detail`),
  CONSTRAINT `fk_cpreq_id_so` FOREIGN KEY (`id_so`) REFERENCES `tbso_sales_order` (`id_so`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_cpreq_id_so_detail` FOREIGN KEY (`id_so_detail`) REFERENCES `tbso_sales_order_detail` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbso_cancel_so_request`
CREATE TABLE IF NOT EXISTS `tbso_cancel_so_request` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_so` int NOT NULL,
  `no_so` varchar(30) NOT NULL,
  `alasan` text,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `request_by` varchar(50) NOT NULL,
  `request_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `approve_by` varchar(50) DEFAULT NULL,
  `approve_at` datetime DEFAULT NULL,
  `catatan_approval` text,
  PRIMARY KEY (`id`),
  KEY `idx_id_so` (`id_so`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbso_faktur_detail`
CREATE TABLE IF NOT EXISTS `tbso_faktur_detail` (
  `id` int NOT NULL AUTO_INCREMENT,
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
  `harga_pricelist` decimal(18,2) DEFAULT NULL,
  `is_below_pricelist` tinyint(1) NOT NULL DEFAULT '0',
  `disc` decimal(5,2) NOT NULL DEFAULT '0.00',
  `pajak` decimal(5,2) NOT NULL DEFAULT '0.00',
  `subtotal_before_disc` decimal(15,2) NOT NULL DEFAULT '0.00',
  `subtotal_after_disc` decimal(15,2) NOT NULL DEFAULT '0.00',
  `total_harga` decimal(18,2) NOT NULL DEFAULT '0.00',
  `berat_gram` decimal(12,4) NOT NULL DEFAULT '0.0000',
  `kubikasi_m3` decimal(12,6) NOT NULL DEFAULT '0.000000',
  `gudang_id` varchar(30) DEFAULT NULL,
  `create_by` varchar(50) DEFAULT NULL,
  `create_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_id_faktur` (`id_faktur`),
  KEY `idx_no_faktur` (`no_faktur`),
  KEY `idx_id_so` (`id_so`),
  KEY `idx_id_so_detail` (`id_so_detail`),
  KEY `idx_kd_barang` (`kd_barang`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Detail Baris Faktur Penjualan';

-- Tabel baru: `tbso_faktur_h_import`
CREATE TABLE IF NOT EXISTS `tbso_faktur_h_import` (
  `id_import_h` int NOT NULL AUTO_INCREMENT,
  `no_faktur` varchar(50) NOT NULL COMMENT 'Nomor Faktur H',
  `parent_no_faktur` varchar(50) DEFAULT NULL COMMENT 'No Faktur Z Induk jika ada',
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
  `update_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_import_h`),
  KEY `idx_no_faktur` (`no_faktur`),
  KEY `idx_tanggal_faktur` (`tanggal_faktur`),
  KEY `idx_kd_customer` (`kd_customer`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbso_faktur_h_import_detail`
CREATE TABLE IF NOT EXISTS `tbso_faktur_h_import_detail` (
  `id` int NOT NULL AUTO_INCREMENT,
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
  `create_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_id_import_h` (`id_import_h`),
  KEY `idx_no_faktur` (`no_faktur`),
  KEY `idx_kd_barang` (`kd_barang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbso_faktur_h_import_pembayaran`
CREATE TABLE IF NOT EXISTS `tbso_faktur_h_import_pembayaran` (
  `id_pembayaran_h` int NOT NULL AUTO_INCREMENT,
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
  `create_at` datetime NOT NULL,
  PRIMARY KEY (`id_pembayaran_h`),
  KEY `idx_id_import_h` (`id_import_h`),
  KEY `idx_no_faktur` (`no_faktur`),
  KEY `idx_tanggal_pembayaran` (`tanggal_pembayaran`),
  KEY `idx_id_jurnal_q` (`id_jurnal_q`),
  KEY `idx_id_jurnal_a` (`id_jurnal_a`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbso_faktur_jurnal`
CREATE TABLE IF NOT EXISTS `tbso_faktur_jurnal` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_faktur` int NOT NULL,
  `no_faktur` varchar(30) NOT NULL,
  `piutang_dagang` decimal(15,2) NOT NULL DEFAULT '0.00',
  `penjualan` decimal(15,2) NOT NULL DEFAULT '0.00',
  `ppn_keluar` decimal(15,2) NOT NULL DEFAULT '0.00',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_faktur_jurnal_id` (`id_faktur`),
  CONSTRAINT `fk_faktur_jurnal_id` FOREIGN KEY (`id_faktur`) REFERENCES `tbso_faktur_penjualan` (`id_faktur`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbso_faktur_log`
CREATE TABLE IF NOT EXISTS `tbso_faktur_log` (
  `id` int NOT NULL AUTO_INCREMENT,
  `no_so` varchar(50) DEFAULT NULL,
  `no_faktur` varchar(50) DEFAULT NULL,
  `id_faktur` int DEFAULT NULL,
  `aksi` varchar(50) NOT NULL,
  `keterangan` text,
  `detail_produk` text,
  `dilakukan_oleh` varchar(100) NOT NULL DEFAULT 'system',
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_no_so` (`no_so`),
  KEY `idx_no_faktur` (`no_faktur`),
  KEY `idx_id_faktur` (`id_faktur`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbso_faktur_penjualan`
CREATE TABLE IF NOT EXISTS `tbso_faktur_penjualan` (
  `id_faktur` int NOT NULL AUTO_INCREMENT,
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
  `jtempo` tinyint unsigned NOT NULL DEFAULT '0',
  `tempo` int NOT NULL DEFAULT '0',
  `parent_id_faktur` int DEFAULT NULL,
  `is_split_parent` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id_faktur`),
  UNIQUE KEY `no_faktur` (`no_faktur`),
  KEY `idx_id_so` (`id_so`),
  KEY `idx_no_so` (`no_so`),
  KEY `idx_kd_cust` (`kd_customer`),
  KEY `idx_faktur_trip` (`id_trip`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Header Faktur Penjualan dari Sales Order';

-- Tabel baru: `tbso_faktur_z_pecah`
CREATE TABLE IF NOT EXISTS `tbso_faktur_z_pecah` (
  `id_pecah` int NOT NULL AUTO_INCREMENT,
  `no_faktur` varchar(50) NOT NULL COMMENT 'Kode Faktur pecahan diawali H',
  `parent_id_faktur` int NOT NULL COMMENT 'ID Faktur Z Induk',
  `parent_no_faktur` varchar(50) NOT NULL COMMENT 'No Faktur Z Induk',
  `skema_potongan` int NOT NULL DEFAULT '20',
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
  `id_jurnal_penjualan` bigint unsigned DEFAULT NULL,
  `nomor_jurnal_penjualan` varchar(50) DEFAULT NULL,
  `id_jurnal_hpp` bigint unsigned DEFAULT NULL,
  `nomor_jurnal_hpp` varchar(50) DEFAULT NULL,
  `total_tonase` decimal(12,4) DEFAULT '0.0000',
  `total_kubikasi` decimal(12,6) DEFAULT '0.000000',
  `create_by` varchar(100) NOT NULL,
  `create_at` datetime NOT NULL,
  `update_by` varchar(100) DEFAULT NULL,
  `update_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_pecah`),
  KEY `idx_no_faktur` (`no_faktur`),
  KEY `idx_parent_id_faktur` (`parent_id_faktur`),
  KEY `idx_id_so` (`id_so`),
  KEY `idx_kd_customer` (`kd_customer`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbso_faktur_z_pecah_detail`
CREATE TABLE IF NOT EXISTS `tbso_faktur_z_pecah_detail` (
  `id` int NOT NULL AUTO_INCREMENT,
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
  `create_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_id_pecah` (`id_pecah`),
  KEY `idx_no_faktur` (`no_faktur`),
  KEY `idx_parent_id_faktur` (`parent_id_faktur`),
  KEY `idx_kd_barang` (`kd_barang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbso_return_to_sales_request`
CREATE TABLE IF NOT EXISTS `tbso_return_to_sales_request` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_so` int NOT NULL,
  `no_so` varchar(30) NOT NULL,
  `sales_username` varchar(100) NOT NULL,
  `alasan` text,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `request_by` varchar(100) NOT NULL,
  `request_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `approve_by` varchar(100) DEFAULT NULL,
  `approve_at` datetime DEFAULT NULL,
  `catatan_approval` text,
  PRIMARY KEY (`id`),
  KEY `idx_return_so` (`id_so`),
  KEY `idx_return_status` (`status`),
  KEY `idx_return_sales` (`sales_username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbso_sales_order`
CREATE TABLE IF NOT EXISTS `tbso_sales_order` (
  `id_so` int NOT NULL AUTO_INCREMENT,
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
  `no_faktur` varchar(30) DEFAULT NULL,
  PRIMARY KEY (`id_so`),
  UNIQUE KEY `uk_tbso_sales_order_no_faktur` (`no_faktur`),
  KEY `idx_so_status` (`status`),
  KEY `idx_so_tanggal` (`tanggal_transaksi`),
  KEY `idx_so_no_so` (`no_so`),
  KEY `idx_so_trip` (`id_trip`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbso_sales_order_detail`
CREATE TABLE IF NOT EXISTS `tbso_sales_order_detail` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_so` int DEFAULT NULL COMMENT 'FK ke tbso_sales_order.id_so',
  `no_so` varchar(30) NOT NULL,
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
  `harga_pricelist` decimal(18,2) DEFAULT NULL,
  `is_below_pricelist` tinyint(1) NOT NULL DEFAULT '0',
  `total_harga` decimal(18,2) NOT NULL,
  `berat_gram` decimal(12,4) NOT NULL DEFAULT '0.0000',
  `kubikasi_m3` decimal(12,6) NOT NULL DEFAULT '0.000000',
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
  `tempo_hari` int DEFAULT NULL,
  `approve_by` varchar(100) DEFAULT NULL,
  `is_nego` tinyint(1) NOT NULL DEFAULT '0',
  `kode_akun` varchar(20) DEFAULT NULL,
  `no_faktur` varchar(30) DEFAULT NULL,
  `produk_id` varchar(50) NOT NULL,
  `qty_delivered` decimal(15,3) NOT NULL DEFAULT '0.000',
  `qty_outstanding` int DEFAULT '0',
  `ref_no` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sod_idso` (`no_so`),
  KEY `idx_sod_barang` (`kd_barang`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbso_so_approval`
CREATE TABLE IF NOT EXISTS `tbso_so_approval` (
  `id` bigint unsigned NOT NULL,
  `no_faktur` varchar(30) NOT NULL,
  `no_so` varchar(30) DEFAULT NULL,
  `tipe` varchar(30) NOT NULL DEFAULT 'harga',
  `keterangan` varchar(500) DEFAULT NULL,
  `req_by` varchar(100) DEFAULT NULL,
  `approve_by` varchar(100) DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `req_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `note` varchar(500) DEFAULT NULL,
  `act_by` varchar(100) DEFAULT NULL,
  `act_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel baru: `tbso_stock_reservation`
CREATE TABLE IF NOT EXISTS `tbso_stock_reservation` (
  `id` bigint unsigned NOT NULL,
  `no_faktur` varchar(30) NOT NULL,
  `no_so` varchar(30) DEFAULT NULL,
  `id_so_detail` int DEFAULT NULL,
  `kd_barang` varchar(50) NOT NULL,
  `exp_date` varchar(10) DEFAULT NULL,
  `no_lot` varchar(50) DEFAULT NULL,
  `gudang_id` varchar(30) NOT NULL,
  `qty_reserved` decimal(15,3) NOT NULL DEFAULT '0.000',
  `status` enum('active','released') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- B. Kolom lokal aktif yang belum ada di tabel online

ALTER TABLE `stockopname_opname`
  ADD COLUMN IF NOT EXISTS `create_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  ADD COLUMN IF NOT EXISTS `nolot` text NOT NULL;

ALTER TABLE `tb_customer`
  ADD COLUMN IF NOT EXISTS `kd_rute` varchar(100) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `nama_collection` varchar(100) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `nama_sales` varchar(100) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `plafon_aktif` decimal(16,2) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `plafon_updated_at` datetime DEFAULT NULL;

ALTER TABLE `tb_do`
  ADD COLUMN IF NOT EXISTS `id_trip` int DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `is_additional_do` tinyint(1) NOT NULL DEFAULT '0';

ALTER TABLE `tb_karyawan`
  ADD COLUMN IF NOT EXISTS `faktur_prefix` varchar(4) DEFAULT NULL;

ALTER TABLE `tb_loading_kk`
  ADD COLUMN IF NOT EXISTS `id_trip` int DEFAULT NULL;

ALTER TABLE `tb_loading_lk`
  ADD COLUMN IF NOT EXISTS `id_trip` int DEFAULT NULL;

ALTER TABLE `tb_rutecs`
  ADD COLUMN IF NOT EXISTS `jenis_rute` enum('LK','KK') DEFAULT NULL;

ALTER TABLE `tb_tmp_detaildo`
  ADD COLUMN IF NOT EXISTS `note_faktur` text;

ALTER TABLE `tb_users`
  ADD COLUMN IF NOT EXISTS `departemen_id` int DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `faktur_prefix` varchar(4) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `foto` varchar(255) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `jobdesk_id` int DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `tim` int DEFAULT '0',
  ADD COLUMN IF NOT EXISTS `wilayah` int DEFAULT '0';

SET FOREIGN_KEY_CHECKS = 1;
