-- Migrasi v2 Modul ICS Daily Control:
-- Menambahkan pengaturan rentang jam transaksi (default 07:00 - 16:00),
-- waktu_transaksi pada item transaksi, dan tabel rekonsiliasi stock harian tb_ics_daily_stock.

ALTER TABLE `tb_ics_daily_session`
    ADD COLUMN IF NOT EXISTS `jam_mulai` TIME NOT NULL DEFAULT '07:00:00' AFTER `nama_gudang`,
    ADD COLUMN IF NOT EXISTS `jam_selesai` TIME NOT NULL DEFAULT '16:00:00' AFTER `jam_mulai`;

ALTER TABLE `tb_ics_daily_item`
    ADD COLUMN IF NOT EXISTS `waktu_transaksi` DATETIME NULL DEFAULT NULL AFTER `no_referensi`;

CREATE TABLE IF NOT EXISTS `tb_ics_daily_stock` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `session_id` INT(11) NOT NULL,
    `item_key` VARCHAR(220) NOT NULL,
    `kd_barang` VARCHAR(100) NOT NULL,
    `nama_barang` VARCHAR(255) NOT NULL,
    `satuan` VARCHAR(50) NULL DEFAULT NULL,
    `no_lot` VARCHAR(100) NULL DEFAULT NULL,
    `expired_date` DATE NULL DEFAULT NULL,
    `qty_stock` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `qty_masuk` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `qty_keluar` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `qty_transaksi` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `qty_target_fisik` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `qty_fisik` DECIMAL(18,2) NULL DEFAULT NULL,
    `selisih` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `trx_count` INT(11) NOT NULL DEFAULT 0,
    `status_cek` ENUM('BELUM_DICEK','KLOP','SELISIH') NOT NULL DEFAULT 'BELUM_DICEK',
    `catatan` TEXT NULL DEFAULT NULL,
    `checked_by` VARCHAR(100) NULL DEFAULT NULL,
    `checked_at` DATETIME NULL DEFAULT NULL,
    `supervisor_status` ENUM('NONE','PENDING','APPROVED') NOT NULL DEFAULT 'NONE',
    `supervisor_note` TEXT NULL DEFAULT NULL,
    `approved_by` VARCHAR(100) NULL DEFAULT NULL,
    `approved_at` DATETIME NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_ics_daily_stock_key` (`session_id`, `item_key`),
    KEY `idx_ics_daily_stock_session` (`session_id`),
    KEY `idx_ics_daily_stock_barang` (`kd_barang`),
    KEY `idx_ics_daily_stock_status` (`status_cek`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
