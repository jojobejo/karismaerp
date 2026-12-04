-- Migrasi: Informasi Logistik pada tbpo_barang & integrasi ICS Daily Control (tb_ics_daily_stock)
-- Tanggal : 2026-12-03
-- Catatan : Kolom juga dipastikan otomatis oleh M_LaporanPurchasing::ensure_schema() dan M_IcsDailyControl::ensure_schema()

ALTER TABLE `tbpo_barang`
    ADD COLUMN IF NOT EXISTS `kategori_logistik` VARCHAR(30) NULL DEFAULT '' COMMENT 'BENIH / OBAT_TANPA_LOT / OBAT_DENGAN_LOT' AFTER `notepo`;

ALTER TABLE `tb_ics_daily_stock`
    ADD COLUMN IF NOT EXISTS `kategori_logistik` VARCHAR(30) NULL DEFAULT '' COMMENT 'BENIH / OBAT_TANPA_LOT / OBAT_DENGAN_LOT' AFTER `satuan`;

-- Index untuk mempercepat filter kategori_logistik pada ICS Daily Control
-- (Jalankan hanya jika index belum ada)
-- ALTER TABLE `tb_ics_daily_stock` ADD KEY `idx_ics_daily_stock_katlog` (`kategori_logistik`);

-- Rollback:
-- ALTER TABLE `tbpo_barang` DROP COLUMN `kategori_logistik`;
-- ALTER TABLE `tb_ics_daily_stock` DROP COLUMN `kategori_logistik`;
