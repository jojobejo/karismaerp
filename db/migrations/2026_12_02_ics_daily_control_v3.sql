-- Migrasi v3 Modul ICS Daily Control:
-- Menambahkan tabel pengaturan global mode compare (switch H-1 vs Hari Ini),
-- kolom compare_mode & source_tanggal pada tb_ics_daily_session,
-- serta memperbarui unique key sesi menjadi (tanggal, gudang_id, compare_mode).

-- 1. Tabel pengaturan global ICS Daily Control
CREATE TABLE IF NOT EXISTS `tb_ics_daily_setting` (
    `setting_key` VARCHAR(60) NOT NULL,
    `setting_value` VARCHAR(100) NOT NULL,
    `updated_by` VARCHAR(100) NULL DEFAULT NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed default mode compare ke H_MINUS_1 (transaksi 1 hari sebelumnya jam 08:00 - 16:00)
INSERT IGNORE INTO `tb_ics_daily_setting` (`setting_key`, `setting_value`, `updated_by`, `updated_at`)
VALUES ('compare_mode', 'H_MINUS_1', 'system', NOW());

-- 2. Tambah kolom compare_mode dan source_tanggal pada tb_ics_daily_session
ALTER TABLE `tb_ics_daily_session`
    ADD COLUMN IF NOT EXISTS `compare_mode` ENUM('H_MINUS_1','SAME_DAY') NOT NULL DEFAULT 'H_MINUS_1' AFTER `nama_gudang`,
    ADD COLUMN IF NOT EXISTS `source_tanggal` DATE NULL DEFAULT NULL AFTER `compare_mode`;

-- 3. Ubah default jam_mulai pada skema tabel menjadi 08:00:00 (standar mode H-1)
ALTER TABLE `tb_ics_daily_session`
    MODIFY COLUMN `jam_mulai` TIME NOT NULL DEFAULT '08:00:00';

-- 4. Perbarui unique key uq_ics_daily_session agar sesi H_MINUS_1 dan SAME_DAY pada tanggal & gudang yang sama dapat dipisah
SET @has_old_uq := (
    SELECT COUNT(*)
    FROM information_schema.statistics
    WHERE table_schema = DATABASE()
      AND table_name = 'tb_ics_daily_session'
      AND index_name = 'uq_ics_daily_session'
);
SET @has_mode_in_uq := (
    SELECT COUNT(*)
    FROM information_schema.statistics
    WHERE table_schema = DATABASE()
      AND table_name = 'tb_ics_daily_session'
      AND index_name = 'uq_ics_daily_session'
      AND column_name = 'compare_mode'
);
SET @sql_uq := IF(
    @has_old_uq > 0 AND @has_mode_in_uq = 0,
    'ALTER TABLE `tb_ics_daily_session` DROP INDEX `uq_ics_daily_session`, ADD UNIQUE KEY `uq_ics_daily_session` (`tanggal`, `gudang_id`, `compare_mode`)',
    IF(
        @has_old_uq = 0,
        'ALTER TABLE `tb_ics_daily_session` ADD UNIQUE KEY `uq_ics_daily_session` (`tanggal`, `gudang_id`, `compare_mode`)',
        'SELECT 1'
    )
);
PREPARE stmt_uq FROM @sql_uq;
EXECUTE stmt_uq;
DEALLOCATE PREPARE stmt_uq;

-- 5. Backfill source_tanggal pada sesi lama yang belum memiliki nilai
UPDATE `tb_ics_daily_session`
SET `source_tanggal` = CASE
    WHEN `compare_mode` = 'SAME_DAY' THEN `tanggal`
    ELSE DATE_SUB(`tanggal`, INTERVAL 1 DAY)
END
WHERE `source_tanggal` IS NULL;
