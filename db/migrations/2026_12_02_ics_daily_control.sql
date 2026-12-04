-- Migrasi Modul ICS Daily Control (Inventory Control System Harian)
-- Tanggal: 2026-12-02

-- 1. Tabel sesi pengecekan harian per tanggal & gudang
CREATE TABLE IF NOT EXISTS `tb_ics_daily_session` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `tanggal` DATE NOT NULL,
    `gudang_id` INT(11) NOT NULL,
    `nama_gudang` VARCHAR(100) NULL DEFAULT NULL,
    `status` ENUM('OPEN','CLOSED') NOT NULL DEFAULT 'OPEN',
    `catatan_closing` TEXT NULL DEFAULT NULL,
    `closed_by` VARCHAR(100) NULL DEFAULT NULL,
    `closed_at` DATETIME NULL DEFAULT NULL,
    `created_by` VARCHAR(100) NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_ics_daily_session` (`tanggal`, `gudang_id`),
    KEY `idx_ics_daily_tanggal` (`tanggal`),
    KEY `idx_ics_daily_gudang` (`gudang_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel item transaksi & hasil pengecekan fisik harian
CREATE TABLE IF NOT EXISTS `tb_ics_daily_item` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `session_id` INT(11) NOT NULL,
    `source_type` ENUM('SYSTEM','MANUAL') NOT NULL DEFAULT 'SYSTEM',
    `jenis_transaksi` ENUM('MASUK','KELUAR','RETUR_BELI','RETUR_JUAL','MUTASI_MASUK','MUTASI_KELUAR') NOT NULL,
    `source_table` VARCHAR(60) NULL DEFAULT NULL,
    `source_id` VARCHAR(60) NULL DEFAULT NULL,
    `no_referensi` VARCHAR(100) NOT NULL,
    `kd_barang` VARCHAR(100) NOT NULL,
    `nama_barang` VARCHAR(255) NOT NULL,
    `satuan` VARCHAR(50) NULL DEFAULT NULL,
    `no_lot` VARCHAR(100) NULL DEFAULT NULL,
    `expired_date` DATE NULL DEFAULT NULL,
    `qty_sistem` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `qty_fisik` DECIMAL(18,2) NULL DEFAULT NULL,
    `selisih` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
    `status_cek` ENUM('BELUM_DICEK','KLOP','SELISIH') NOT NULL DEFAULT 'BELUM_DICEK',
    `catatan` TEXT NULL DEFAULT NULL,
    `checked_by` VARCHAR(100) NULL DEFAULT NULL,
    `checked_at` DATETIME NULL DEFAULT NULL,
    `supervisor_status` ENUM('NONE','PENDING','APPROVED') NOT NULL DEFAULT 'NONE',
    `supervisor_note` TEXT NULL DEFAULT NULL,
    `approved_by` VARCHAR(100) NULL DEFAULT NULL,
    `approved_at` DATETIME NULL DEFAULT NULL,
    `created_by` VARCHAR(100) NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_ics_daily_item_session` (`session_id`),
    KEY `idx_ics_daily_item_source` (`session_id`, `source_table`, `source_id`, `jenis_transaksi`),
    KEY `idx_ics_daily_item_status` (`status_cek`),
    KEY `idx_ics_daily_item_barang` (`kd_barang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel log audit aktivitas ICS Daily Control
CREATE TABLE IF NOT EXISTS `tb_ics_daily_log` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `session_id` INT(11) NOT NULL,
    `item_id` INT(11) NULL DEFAULT NULL,
    `action` VARCHAR(50) NOT NULL,
    `description` TEXT NULL DEFAULT NULL,
    `actor` VARCHAR(100) NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_ics_daily_log_session` (`session_id`),
    KEY `idx_ics_daily_log_item` (`item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Daftarkan menu card di tb_dashboard_section_menus untuk section logistik (Admin otomatis lihat semua)
INSERT INTO `tb_dashboard_section_menus` (`id`, `section_key`, `menu_key`, `is_visible`, `sort_order`, `updated_by`, `created_at`, `updated_at`)
SELECT (SELECT COALESCE(MAX(`id`), 0) + 1 FROM `tb_dashboard_section_menus`), 'logistik', 'ics_daily_control', 1, 25, 'system', NOW(), NOW()
FROM DUAL
WHERE EXISTS (
    SELECT 1 FROM information_schema.tables
    WHERE table_schema = DATABASE() AND table_name = 'tb_dashboard_section_menus'
)
AND NOT EXISTS (
    SELECT 1 FROM `tb_dashboard_section_menus`
    WHERE `section_key` = 'logistik' AND `menu_key` = 'ics_daily_control'
);
