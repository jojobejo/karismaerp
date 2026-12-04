-- ============================================================================
-- Migrasi: Modul Master Supplier, API Clients, dan Audit Log Perubahan Master
-- Tanggal: 2026-12-02
-- Catatan:
--   1. Memperbaiki kolom `id` dan `id_suplier` pada `tbpo_suplier` yang masih 0/NULL
--      lalu menetapkan `id` sebagai PRIMARY KEY AUTO_INCREMENT serta menambah index.
--   2. Membuat tabel `tb_api_clients` untuk autentikasi API Key & scope endpoint.
--   3. Membuat tabel `tb_master_change_logs` untuk mencatat riwayat CREATE/UPDATE/DELETE
--      pada Master Barang dan Master Supplier (via API maupun Web UI).
-- ============================================================================

SET @max_sup_id := (SELECT COALESCE(MAX(id), 0) FROM `tbpo_suplier`);
UPDATE `tbpo_suplier`
SET `id` = (@max_sup_id := @max_sup_id + 1)
WHERE `id` IS NULL OR `id` <= 0;

SET @max_sup_id_suplier := (SELECT COALESCE(MAX(id_suplier), 0) FROM `tbpo_suplier`);
UPDATE `tbpo_suplier`
SET `id_suplier` = (@max_sup_id_suplier := @max_sup_id_suplier + 1)
WHERE `id_suplier` IS NULL OR `id_suplier` <= 0;

-- Pastikan `id` menjadi PRIMARY KEY AUTO_INCREMENT jika belum
SET @has_pk := (
    SELECT COUNT(*)
    FROM information_schema.TABLE_CONSTRAINTS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'tbpo_suplier'
      AND CONSTRAINT_TYPE = 'PRIMARY KEY'
);
SET @sql_pk := IF(
    @has_pk = 0,
    'ALTER TABLE `tbpo_suplier` MODIFY COLUMN `id` INT(11) NOT NULL AUTO_INCREMENT, ADD PRIMARY KEY (`id`)',
    'ALTER TABLE `tbpo_suplier` MODIFY COLUMN `id` INT(11) NOT NULL AUTO_INCREMENT'
);
PREPARE stmt_pk FROM @sql_pk;
EXECUTE stmt_pk;
DEALLOCATE PREPARE stmt_pk;

-- Index non-unique pada id_suplier
SET @has_idx_id_sup := (
    SELECT COUNT(*)
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'tbpo_suplier'
      AND INDEX_NAME = 'idx_tbpo_suplier_id_suplier'
);
SET @sql_idx_id_sup := IF(
    @has_idx_id_sup = 0,
    'ALTER TABLE `tbpo_suplier` ADD INDEX `idx_tbpo_suplier_id_suplier` (`id_suplier`)',
    'SELECT 1'
);
PREPARE stmt_idx_id_sup FROM @sql_idx_id_sup;
EXECUTE stmt_idx_id_sup;
DEALLOCATE PREPARE stmt_idx_id_sup;

-- Index non-unique pada kd_suplier (tidak unique karena ada data legacy duplikat)
SET @has_idx_kd_sup := (
    SELECT COUNT(*)
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'tbpo_suplier'
      AND INDEX_NAME = 'idx_tbpo_suplier_kd_suplier'
);
SET @sql_idx_kd_sup := IF(
    @has_idx_kd_sup = 0,
    'ALTER TABLE `tbpo_suplier` ADD INDEX `idx_tbpo_suplier_kd_suplier` (`kd_suplier`(100))',
    'SELECT 1'
);
PREPARE stmt_idx_kd_sup FROM @sql_idx_kd_sup;
EXECUTE stmt_idx_kd_sup;
DEALLOCATE PREPARE stmt_idx_kd_sup;

-- ============================================================================
-- Tabel Manajemen Klien & API Key
-- ============================================================================
CREATE TABLE IF NOT EXISTS `tb_api_clients` (
    `id` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
    `client_name` VARCHAR(120) NOT NULL,
    `client_code` VARCHAR(60) NOT NULL,
    `api_key` VARCHAR(128) NOT NULL,
    `scopes` VARCHAR(255) NOT NULL DEFAULT 'master_barang:read,master_barang:write,master_supplier:read,master_supplier:write',
    `allowed_ips` TEXT NULL DEFAULT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `last_used_at` DATETIME NULL DEFAULT NULL,
    `last_used_ip` VARCHAR(45) NULL DEFAULT NULL,
    `created_by` VARCHAR(100) NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_api_client_code` (`client_code`),
    UNIQUE KEY `uniq_api_client_key` (`api_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed 1 API client bawaan jika tabel masih kosong
INSERT INTO `tb_api_clients` (`client_name`, `client_code`, `api_key`, `scopes`, `is_active`, `created_by`)
SELECT
    'KARISMA Internal Integration',
    'karisma_internal',
    CONCAT('kerp_', LOWER(SHA2(CONCAT(UUID(), RAND(), NOW(6)), 256))),
    'master_barang:read,master_barang:write,master_supplier:read,master_supplier:write',
    1,
    'system'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `tb_api_clients` LIMIT 1);

-- ============================================================================
-- Tabel Audit Log Perubahan Master Barang & Master Supplier
-- ============================================================================
CREATE TABLE IF NOT EXISTS `tb_master_change_logs` (
    `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    `module` ENUM('master_barang', 'master_supplier') NOT NULL,
    `action` ENUM('CREATE', 'UPDATE', 'DELETE') NOT NULL,
    `record_id` INT(11) NOT NULL,
    `record_code` VARCHAR(100) NULL DEFAULT NULL,
    `record_name` VARCHAR(255) NULL DEFAULT NULL,
    `source` ENUM('API', 'WEB') NOT NULL DEFAULT 'API',
    `http_method` VARCHAR(10) NULL DEFAULT NULL,
    `endpoint` VARCHAR(255) NULL DEFAULT NULL,
    `actor_type` ENUM('USER', 'API_CLIENT', 'SYSTEM') NOT NULL DEFAULT 'USER',
    `actor_id` VARCHAR(60) NULL DEFAULT NULL,
    `actor_name` VARCHAR(150) NOT NULL,
    `api_client_id` INT(10) UNSIGNED NULL DEFAULT NULL,
    `api_client_name` VARCHAR(120) NULL DEFAULT NULL,
    `ip_address` VARCHAR(45) NULL DEFAULT NULL,
    `user_agent` VARCHAR(255) NULL DEFAULT NULL,
    `changed_fields` LONGTEXT NULL DEFAULT NULL,
    `before_data` LONGTEXT NULL DEFAULT NULL,
    `after_data` LONGTEXT NULL DEFAULT NULL,
    `note` VARCHAR(255) NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_mcl_module_action` (`module`, `action`),
    KEY `idx_mcl_record` (`module`, `record_id`),
    KEY `idx_mcl_record_code` (`record_code`),
    KEY `idx_mcl_source` (`source`),
    KEY `idx_mcl_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
