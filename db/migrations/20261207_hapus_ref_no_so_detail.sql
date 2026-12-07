-- Migrasi: hapus ref_no lama dari detail Sales Order
-- Tanggal: 2026-12-07
-- Kolom ini berbeda dari ref_no pada ledger/reservasi stok yang tetap digunakan.

CREATE TABLE IF NOT EXISTS `z_mig_20261207_so_detail_ref_no_backup` (
  `id` INT NOT NULL PRIMARY KEY,
  `ref_no` VARCHAR(100) NULL,
  `disalin_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `z_mig_20261207_so_detail_ref_no_backup` (`id`, `ref_no`)
SELECT `id`, `ref_no`
FROM `tbso_sales_order_detail`
ON DUPLICATE KEY UPDATE
  `ref_no` = VALUES(`ref_no`),
  `disalin_pada` = CURRENT_TIMESTAMP;

ALTER TABLE `tbso_sales_order_detail` DROP COLUMN `ref_no`;

-- Rollback manual:
-- ALTER TABLE `tbso_sales_order_detail` ADD COLUMN `ref_no` VARCHAR(100) NULL;
-- UPDATE `tbso_sales_order_detail` d
-- JOIN `z_mig_20261207_so_detail_ref_no_backup` b ON b.id = d.id
-- SET d.ref_no = b.ref_no;
