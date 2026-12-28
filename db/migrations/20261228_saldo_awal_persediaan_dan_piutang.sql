-- Migrasi skema saldo awal persediaan/HPP dan piutang pembuka.
-- Jalankan pada database KARISMA yang dipakai aplikasi. Skrip ini aman dijalankan ulang.

SET @schema_karisma = DATABASE();

-- Kolom biaya dan nilai pada batch stok.
SET @ddl_karisma = IF(
    (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = @schema_karisma AND table_name = 'tberp_stock_batch' AND column_name = 'unit_cost') = 0,
    'ALTER TABLE `tberp_stock_batch` ADD COLUMN `unit_cost` DECIMAL(18,8) NOT NULL DEFAULT 0.00000000',
    'SELECT 1'
);
PREPARE stmt_karisma FROM @ddl_karisma;
EXECUTE stmt_karisma;
DEALLOCATE PREPARE stmt_karisma;

SET @ddl_karisma = IF(
    (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = @schema_karisma AND table_name = 'tberp_stock_batch' AND column_name = 'inventory_value') = 0,
    'ALTER TABLE `tberp_stock_batch` ADD COLUMN `inventory_value` DECIMAL(20,2) NOT NULL DEFAULT 0.00',
    'SELECT 1'
);
PREPARE stmt_karisma FROM @ddl_karisma;
EXECUTE stmt_karisma;
DEALLOCATE PREPARE stmt_karisma;

-- Kolom biaya, nilai, dan relasi detail sumber pada ledger stok.
SET @ddl_karisma = IF(
    (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = @schema_karisma AND table_name = 'tberp_stock_ledger' AND column_name = 'unit_cost') = 0,
    'ALTER TABLE `tberp_stock_ledger` ADD COLUMN `unit_cost` DECIMAL(18,8) NOT NULL DEFAULT 0.00000000',
    'SELECT 1'
);
PREPARE stmt_karisma FROM @ddl_karisma;
EXECUTE stmt_karisma;
DEALLOCATE PREPARE stmt_karisma;

SET @ddl_karisma = IF(
    (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = @schema_karisma AND table_name = 'tberp_stock_ledger' AND column_name = 'inventory_value') = 0,
    'ALTER TABLE `tberp_stock_ledger` ADD COLUMN `inventory_value` DECIMAL(20,2) NOT NULL DEFAULT 0.00',
    'SELECT 1'
);
PREPARE stmt_karisma FROM @ddl_karisma;
EXECUTE stmt_karisma;
DEALLOCATE PREPARE stmt_karisma;

SET @ddl_karisma = IF(
    (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = @schema_karisma AND table_name = 'tberp_stock_ledger' AND column_name = 'source_detail_id') = 0,
    'ALTER TABLE `tberp_stock_ledger` ADD COLUMN `source_detail_id` BIGINT NULL DEFAULT NULL',
    'SELECT 1'
);
PREPARE stmt_karisma FROM @ddl_karisma;
EXECUTE stmt_karisma;
DEALLOCATE PREPARE stmt_karisma;

-- Indeks untuk pencarian ledger berdasarkan detail sumber transaksi.
SET @ddl_karisma = IF(
    (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = @schema_karisma AND table_name = 'tberp_stock_ledger' AND index_name = 'idx_stock_ledger_source_detail') = 0,
    'ALTER TABLE `tberp_stock_ledger` ADD INDEX `idx_stock_ledger_source_detail` (`source_detail_id`)',
    'SELECT 1'
);
PREPARE stmt_karisma FROM @ddl_karisma;
EXECUTE stmt_karisma;
DEALLOCATE PREPARE stmt_karisma;

-- Subledger saldo piutang pembuka per faktur.
CREATE TABLE IF NOT EXISTS `tbkeu_piutang_saldo_awal` (
    `id_piutang_awal` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `no_faktur` VARCHAR(60) NOT NULL,
    `kd_customer` VARCHAR(50) NOT NULL,
    `tanggal_faktur` DATE NOT NULL,
    `tanggal_jatuh_tempo` DATE NOT NULL,
    `nilai_faktur` DECIMAL(16,2) NOT NULL DEFAULT 0.00,
    `pembayaran_cutoff` DECIMAL(16,2) NOT NULL DEFAULT 0.00,
    `kredit_cutoff` DECIMAL(16,2) NOT NULL DEFAULT 0.00,
    `saldo_awal` DECIMAL(16,2) NOT NULL DEFAULT 0.00,
    `tanggal_cutoff` DATE NOT NULL,
    `keterangan` VARCHAR(255) NULL,
    `created_by` VARCHAR(100) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_piutang_awal`),
    UNIQUE KEY `uq_piutang_awal_faktur` (`no_faktur`),
    KEY `idx_piutang_awal_customer_tempo` (`kd_customer`, `tanggal_jatuh_tempo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Riwayat penerimaan/pelunasan untuk faktur saldo awal.
CREATE TABLE IF NOT EXISTS `tbkeu_piutang_saldo_awal_pembayaran` (
    `id_pembayaran_awal` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_piutang_awal` BIGINT UNSIGNED NOT NULL,
    `tanggal_pembayaran` DATE NOT NULL,
    `jumlah_pembayaran` DECIMAL(16,2) NOT NULL DEFAULT 0.00,
    `jumlah_diskon` DECIMAL(16,2) NOT NULL DEFAULT 0.00,
    `metode_pembayaran` VARCHAR(100) NOT NULL,
    `keterangan` VARCHAR(255) NULL,
    `status` VARCHAR(20) NOT NULL DEFAULT 'POSTED',
    `id_jurnal` BIGINT UNSIGNED NULL,
    `created_by` VARCHAR(100) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_pembayaran_awal`),
    KEY `idx_piutang_awal_bayar` (`id_piutang_awal`, `status`, `tanggal_pembayaran`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Selaraskan tabel piutang yang mungkin sudah dibuat versi awal dengan master customer.
ALTER TABLE `tbkeu_piutang_saldo_awal` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE `tbkeu_piutang_saldo_awal_pembayaran` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
