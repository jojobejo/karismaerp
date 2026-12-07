-- Migrasi: Normalisasi kolom lama yang tidak lagi digunakan pada detail Sales Order
-- Tanggal: 2026-12-07
-- Jalankan setelah backup database. Migrasi ini membuat salinan nilai sebelum penghapusan.
-- Tabel backup sengaja dipertahankan sampai masa verifikasi selesai.

CREATE TABLE IF NOT EXISTS `z_mig_20261207_so_detail_legacy_backup` (
  `id` INT NOT NULL PRIMARY KEY,
  `produk_id` VARCHAR(50) NULL,
  `qty_delivered` DECIMAL(15,3) NULL,
  `disalin_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `z_mig_20261207_so_detail_legacy_backup` (`id`, `produk_id`, `qty_delivered`)
SELECT `id`, `produk_id`, `qty_delivered`
FROM `tbso_sales_order_detail`
ON DUPLICATE KEY UPDATE
  `produk_id` = VALUES(`produk_id`),
  `qty_delivered` = VALUES(`qty_delivered`),
  `disalin_pada` = CURRENT_TIMESTAMP;

ALTER TABLE `tbso_sales_order_detail`
  DROP COLUMN `produk_id`,
  DROP COLUMN `qty_delivered`;

-- Rollback manual (jalankan hanya jika perlu memulihkan kedua kolom):
-- ALTER TABLE `tbso_sales_order_detail`
--   ADD COLUMN `produk_id` VARCHAR(50) NOT NULL DEFAULT '' AFTER `no_so`,
--   ADD COLUMN `qty_delivered` DECIMAL(15,3) NOT NULL DEFAULT 0.000 AFTER `no_faktur`;
-- UPDATE `tbso_sales_order_detail` d
-- JOIN `z_mig_20261207_so_detail_legacy_backup` b ON b.id = d.id
-- SET d.produk_id = COALESCE(b.produk_id, ''), d.qty_delivered = COALESCE(b.qty_delivered, 0);
