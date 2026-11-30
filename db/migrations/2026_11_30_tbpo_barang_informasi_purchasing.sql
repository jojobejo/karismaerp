-- Migrasi: Informasi Purchasing pada tbpo_barang
-- Tanggal : 2026-11-30
-- Catatan : Kolom juga dibuat otomatis oleh M_LaporanPurchasing::ensure_schema()

ALTER TABLE `tbpo_barang`
    ADD COLUMN IF NOT EXISTS `note_barang` VARCHAR(30) NULL DEFAULT '' COMMENT 'DEAD_STOCK / SLOW_MOVING' AFTER `kemasan`,
    ADD COLUMN IF NOT EXISTS `notepo` VARCHAR(10) NULL DEFAULT '' COMMENT 'SP (Sesuai PO) / TP (Tidak PO)' AFTER `note_barang`;

-- Rollback:
-- ALTER TABLE `tbpo_barang` DROP COLUMN `note_barang`, DROP COLUMN `notepo`;
