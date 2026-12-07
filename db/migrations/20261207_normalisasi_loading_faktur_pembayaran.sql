-- Migrasi: normalisasi kolom yang tidak digunakan pada tabel loading/faktur/pembayaran
-- Tanggal: 2026-12-07
-- Audit menemukan satu kolom aman dihapus: tb_loading_lk.created_role.

CREATE TABLE IF NOT EXISTS `z_mig_20261207_loading_lk_created_role_backup` (
  `id` INT NOT NULL PRIMARY KEY,
  `created_role` VARCHAR(20) NULL,
  `disalin_pada` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `z_mig_20261207_loading_lk_created_role_backup` (`id`, `created_role`)
SELECT `id`, `created_role`
FROM `tb_loading_lk`
ON DUPLICATE KEY UPDATE
  `created_role` = VALUES(`created_role`),
  `disalin_pada` = CURRENT_TIMESTAMP;

ALTER TABLE `tb_loading_lk` DROP COLUMN `created_role`;

-- Rollback manual:
-- ALTER TABLE `tb_loading_lk` ADD COLUMN `created_role` VARCHAR(20) NULL;
-- UPDATE `tb_loading_lk` l
-- JOIN `z_mig_20261207_loading_lk_created_role_backup` b ON b.id = l.id
-- SET l.created_role = b.created_role;
