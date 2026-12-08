-- Pembaruan aditif struktur lokal berdasarkan db/u676129830_apikarisma.sql
-- Database sasaran: kiucoid_karismaerp_local_dev
-- Dibuat 2026-12-08. Tidak memuat INSERT/UPDATE/DELETE/DROP.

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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

CREATE TABLE `tb_ics_daily_log` (
  `id` int(11) NOT NULL,
  `session_id` int(11) NOT NULL,
  `item_id` int(11) DEFAULT NULL,
  `action` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `actor` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE `tb_ics_daily_setting` (
  `setting_key` varchar(60) NOT NULL,
  `setting_value` varchar(100) NOT NULL,
  `updated_by` varchar(100) DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `tb_lpb_invoice_detail` (
  `id_lpb_invoice_detail` int(11) NOT NULL,
  `id_lpb_invoice` int(11) NOT NULL,
  `id_lpb` int(11) NOT NULL,
  `id_detail_lpb` int(11) NOT NULL,
  `kd_barang` varchar(100) DEFAULT NULL,
  `qty_alokasi` decimal(18,4) NOT NULL DEFAULT 0.0000
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `tb_master_barang_all_salah` (
  `id` int(11) NOT NULL,
  `kd_barang` varchar(25) NOT NULL,
  `kode_barang_system` varchar(50) NOT NULL,
  `nama_barang` text NOT NULL,
  `kd_supplier` varchar(25) NOT NULL,
  `bhn_aktif` text NOT NULL,
  `satuan` text NOT NULL,
  `p` int(11) NOT NULL,
  `l` int(11) NOT NULL,
  `t` int(11) NOT NULL,
  `berat` int(11) NOT NULL,
  `kubikasi` text NOT NULL,
  `qty_min` int(11) NOT NULL,
  `id_gudang` int(11) DEFAULT NULL,
  `id_wilayah` int(11) DEFAULT NULL,
  `hpp` decimal(15,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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

CREATE TABLE `tb_pricelist_barang` (
  `id_pricelist` int(11) NOT NULL,
  `kd_barang` varchar(100) NOT NULL,
  `nama_barang` varchar(255) NOT NULL,
  `satuan` varchar(50) NOT NULL,
  `rasio_konversi` decimal(15,2) NOT NULL DEFAULT 1.00,
  `hpp_avg_base` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `margin_persen` decimal(7,2) NOT NULL DEFAULT 0.00,
  `margin_nominal` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `harga_jual_dpp` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `ppn_persen` decimal(5,2) NOT NULL DEFAULT 11.00,
  `ppn_nominal` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `harga_jual_inc_ppn` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `harga_minimum_jual` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `tier_customer` varchar(50) NOT NULL DEFAULT 'REGULAR',
  `status` enum('ACTIVE','INACTIVE','PENDING_APPROVAL') NOT NULL DEFAULT 'ACTIVE',
  `effective_date` date NOT NULL,
  `updated_by` varchar(100) DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `tb_pricelist_barang_history` (
  `id_history` int(11) NOT NULL,
  `id_pricelist` int(11) NOT NULL,
  `kd_barang` varchar(100) NOT NULL,
  `hpp_avg_lama` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `hpp_avg_baru` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `harga_jual_lama` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `harga_jual_baru` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `alasan_perubahan` text DEFAULT NULL,
  `ref_lpb_id` int(11) DEFAULT NULL,
  `changed_by` varchar(100) DEFAULT NULL,
  `changed_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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

ALTER TABLE `tb_api_clients`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_api_client_code` (`client_code`),
  ADD UNIQUE KEY `uniq_api_client_key` (`api_key`);

ALTER TABLE `tb_api_clients`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `tb_barang_hpp_average`
  ADD PRIMARY KEY (`id_hpp`),
  ADD UNIQUE KEY `uk_kd_barang` (`kd_barang`),
  ADD KEY `idx_last_updated` (`last_updated_at`);

ALTER TABLE `tb_barang_hpp_average`
  MODIFY `id_hpp` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `tb_faktur_print_template`
  ADD PRIMARY KEY (`id_template`),
  ADD UNIQUE KEY `uniq_kode_template` (`kode_template`);

ALTER TABLE `tb_faktur_print_template`
  MODIFY `id_template` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `tb_ics_daily_item`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ics_daily_item_session` (`session_id`),
  ADD KEY `idx_ics_daily_item_source` (`session_id`,`source_table`,`source_id`,`jenis_transaksi`),
  ADD KEY `idx_ics_daily_item_status` (`status_cek`),
  ADD KEY `idx_ics_daily_item_barang` (`kd_barang`);

ALTER TABLE `tb_ics_daily_item`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `tb_ics_daily_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ics_daily_log_session` (`session_id`),
  ADD KEY `idx_ics_daily_log_item` (`item_id`);

ALTER TABLE `tb_ics_daily_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `tb_ics_daily_session`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_ics_daily_session` (`tanggal`,`gudang_id`,`compare_mode`),
  ADD KEY `idx_ics_daily_tanggal` (`tanggal`),
  ADD KEY `idx_ics_daily_gudang` (`gudang_id`);

ALTER TABLE `tb_ics_daily_session`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `tb_ics_daily_setting`
  ADD PRIMARY KEY (`setting_key`);

ALTER TABLE `tb_ics_daily_stock`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_ics_daily_stock_key` (`session_id`,`item_key`),
  ADD KEY `idx_ics_daily_stock_session` (`session_id`),
  ADD KEY `idx_ics_daily_stock_barang` (`kd_barang`),
  ADD KEY `idx_ics_daily_stock_status` (`status_cek`),
  ADD KEY `idx_ics_daily_stock_katlog` (`kategori_logistik`);

ALTER TABLE `tb_ics_daily_stock`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `tb_lpb_invoice`
  ADD PRIMARY KEY (`id_lpb_invoice`),
  ADD KEY `idx_lpb` (`id_lpb`);

ALTER TABLE `tb_lpb_invoice`
  MODIFY `id_lpb_invoice` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `tb_lpb_invoice_detail`
  ADD PRIMARY KEY (`id_lpb_invoice_detail`),
  ADD KEY `idx_lpb_inv` (`id_lpb_invoice`),
  ADD KEY `idx_lpb` (`id_lpb`),
  ADD KEY `idx_detail_lpb` (`id_detail_lpb`);

ALTER TABLE `tb_lpb_invoice_detail`
  MODIFY `id_lpb_invoice_detail` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `tb_master_barang_all_salah`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_barang` (`kd_barang`),
  ADD KEY `fk_nmbarang` (`nama_barang`(768)),
  ADD KEY `fk_suplier` (`kd_supplier`),
  ADD KEY `idx_gudang_wilayah` (`id_gudang`,`id_wilayah`),
  ADD KEY `idx_barang_kd_barang` (`kd_barang`),
  ADD KEY `idx_barang` (`kd_barang`);

ALTER TABLE `tb_master_barang_all_salah`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `tb_master_change_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_mcl_module_action` (`module`,`action`),
  ADD KEY `idx_mcl_record` (`module`,`record_id`),
  ADD KEY `idx_mcl_record_code` (`record_code`),
  ADD KEY `idx_mcl_source` (`source`),
  ADD KEY `idx_mcl_created_at` (`created_at`);

ALTER TABLE `tb_master_change_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `tb_pricelist_barang`
  ADD PRIMARY KEY (`id_pricelist`),
  ADD UNIQUE KEY `uk_barang_satuan_tier` (`kd_barang`,`satuan`,`tier_customer`),
  ADD KEY `idx_status_active` (`status`,`effective_date`),
  ADD KEY `idx_kd_barang` (`kd_barang`);

ALTER TABLE `tb_pricelist_barang`
  MODIFY `id_pricelist` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `tb_pricelist_barang_history`
  ADD PRIMARY KEY (`id_history`),
  ADD KEY `idx_kd_barang` (`kd_barang`),
  ADD KEY `idx_changed_at` (`changed_at`);

ALTER TABLE `tb_pricelist_barang_history`
  MODIFY `id_history` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `tb_pricelist_change_logs`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `idx_id_item` (`id_item`),
  ADD KEY `idx_kode_barang` (`kode_barang`),
  ADD KEY `idx_changed_at` (`changed_at`);

ALTER TABLE `tb_pricelist_change_logs`
  MODIFY `id_log` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `tb_pricelist_qty_headers`
  ADD PRIMARY KEY (`id_header`),
  ADD KEY `idx_sheet_active_sort` (`sheet_type`,`is_active`,`sort_order`);

ALTER TABLE `tb_pricelist_qty_headers`
  MODIFY `id_header` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `tb_pricelist_qty_values`
  ADD PRIMARY KEY (`id_value`),
  ADD UNIQUE KEY `uk_item_header` (`id_item`,`id_header`),
  ADD KEY `idx_header` (`id_header`);

ALTER TABLE `tb_pricelist_qty_values`
  MODIFY `id_value` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `tb_pricelist_sheet_items`
  ADD PRIMARY KEY (`id_item`),
  ADD KEY `idx_sheet_type` (`sheet_type`),
  ADD KEY `idx_kode_barang` (`kode_barang`),
  ADD KEY `idx_master_linked` (`is_master_linked`),
  ADD KEY `idx_kategori` (`kategori`),
  ADD KEY `idx_sub_group` (`sub_group_periode`),
  ADD KEY `idx_row_order` (`sheet_type`,`row_order`);

ALTER TABLE `tb_pricelist_sheet_items`
  MODIFY `id_item` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `tb_pricelist_view_config`
  ADD PRIMARY KEY (`id_config`),
  ADD UNIQUE KEY `uk_target` (`target_type`,`target_value`);

ALTER TABLE `tb_pricelist_view_config`
  MODIFY `id_config` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `tbpo_barang` ADD COLUMN `min_margin_percent` decimal(5,2) DEFAULT 10.00;
ALTER TABLE `tbpo_suplier` ADD COLUMN `pengakuan_konsinyasi` enum('SAAT_LPB','SAAT_TERJUAL') NOT NULL DEFAULT 'SAAT_LPB' COMMENT 'Mode pengakuan pembelian barang konsinyasi: SAAT_LPB (jurnal di awal) atau SAAT_TERJUAL (jurnal saat settlement)';
ALTER TABLE `tb_customer` ADD COLUMN `nama_collection` varchar(100) DEFAULT NULL;
ALTER TABLE `tb_konsinyasi_settlement` ADD COLUMN `no_faktur_pajak` varchar(100) DEFAULT NULL;
ALTER TABLE `tb_konsinyasi_settlement` ADD COLUMN `tgl_faktur_pajak` date DEFAULT NULL;

-- Selesai. Tabel/kolom tambahan lokal sengaja dipertahankan.
