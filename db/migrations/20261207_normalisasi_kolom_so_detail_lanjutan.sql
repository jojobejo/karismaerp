-- Migrasi lanjutan: hapus kolom detail SO yang tidak dipakai aplikasi aktif
-- Tanggal: 2026-12-07
-- Jalankan setelah backup database. Menyimpan seluruh nilai kolom sebelum dihapus.

CREATE TABLE IF NOT EXISTS `z_mig_20261207_so_detail_lanjutan_backup` (
  `id` INT NOT NULL PRIMARY KEY,
  `approve_by` VARCHAR(100) NULL,
  `is_nego` TINYINT(1) NULL,
  `no_faktur` VARCHAR(30) NULL,
  `qty_outstanding` INT NULL,
  `disalin_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `z_mig_20261207_so_detail_lanjutan_backup`
  (`id`, `approve_by`, `is_nego`, `no_faktur`, `qty_outstanding`)
SELECT `id`, `approve_by`, `is_nego`, `no_faktur`, `qty_outstanding`
FROM `tbso_sales_order_detail`
ON DUPLICATE KEY UPDATE
  `approve_by` = VALUES(`approve_by`),
  `is_nego` = VALUES(`is_nego`),
  `no_faktur` = VALUES(`no_faktur`),
  `qty_outstanding` = VALUES(`qty_outstanding`),
  `disalin_pada` = CURRENT_TIMESTAMP;

ALTER TABLE `tbso_sales_order_detail`
  DROP COLUMN `approve_by`,
  DROP COLUMN `is_nego`,
  DROP COLUMN `no_faktur`,
  DROP COLUMN `qty_outstanding`;

-- Rollback manual:
-- ALTER TABLE `tbso_sales_order_detail`
--   ADD COLUMN `approve_by` VARCHAR(100) NULL,
--   ADD COLUMN `is_nego` TINYINT(1) NOT NULL DEFAULT 0,
--   ADD COLUMN `no_faktur` VARCHAR(30) NULL,
--   ADD COLUMN `qty_outstanding` INT NULL DEFAULT 0;
-- UPDATE `tbso_sales_order_detail` d
-- JOIN `z_mig_20261207_so_detail_lanjutan_backup` b ON b.id = d.id
-- SET d.approve_by = b.approve_by, d.is_nego = COALESCE(b.is_nego, 0),
--     d.no_faktur = b.no_faktur, d.qty_outstanding = b.qty_outstanding;
