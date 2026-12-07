-- Migrasi: hapus kode_akun lama dari detail Sales Order
-- Tanggal: 2026-12-07
-- Nilai kolom disalin sebelum penghapusan untuk memungkinkan pemulihan.

CREATE TABLE IF NOT EXISTS `z_mig_20261207_so_detail_kode_akun_backup` (
  `id` INT NOT NULL PRIMARY KEY,
  `kode_akun` VARCHAR(20) NULL,
  `disalin_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `z_mig_20261207_so_detail_kode_akun_backup` (`id`, `kode_akun`)
SELECT `id`, `kode_akun`
FROM `tbso_sales_order_detail`
ON DUPLICATE KEY UPDATE
  `kode_akun` = VALUES(`kode_akun`),
  `disalin_pada` = CURRENT_TIMESTAMP;

ALTER TABLE `tbso_sales_order_detail` DROP COLUMN `kode_akun`;

-- Rollback manual:
-- ALTER TABLE `tbso_sales_order_detail` ADD COLUMN `kode_akun` VARCHAR(20) NULL;
-- UPDATE `tbso_sales_order_detail` d
-- JOIN `z_mig_20261207_so_detail_kode_akun_backup` b ON b.id = d.id
-- SET d.kode_akun = b.kode_akun;
