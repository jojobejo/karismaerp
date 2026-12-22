-- Penambahan informasi net barang untuk tab Informasi Purchasing.
-- Dapat dijalankan ulang pada MariaDB; data barang lama bernilai awal 0.
ALTER TABLE `tbpo_barang`
    ADD COLUMN IF NOT EXISTS `net_gr_ml` DECIMAL(15,6) NOT NULL DEFAULT 0 COMMENT 'Net (gr/ml)',
    ADD COLUMN IF NOT EXISTS `net_pack_btl_kg` DECIMAL(15,6) NOT NULL DEFAULT 0 COMMENT 'Net /Pack -Btl (Kg)',
    ADD COLUMN IF NOT EXISTS `net_box` DECIMAL(15,6) NOT NULL DEFAULT 0 COMMENT 'Net /Box',
    ADD COLUMN IF NOT EXISTS `net_box_kg` DECIMAL(15,6) NOT NULL DEFAULT 0 COMMENT 'Net /Box (Kg)';

-- Verifikasi sesudah migrasi:
SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbpo_barang'
  AND COLUMN_NAME IN ('net_gr_ml', 'net_pack_btl_kg', 'net_box', 'net_box_kg');

-- Pembatalan hanya jika diperlukan; menghapus seluruh nilai net yang sudah diisi:
-- ALTER TABLE `tbpo_barang` DROP COLUMN `net_gr_ml`, DROP COLUMN `net_pack_btl_kg`,
--     DROP COLUMN `net_box`, DROP COLUMN `net_box_kg`;
