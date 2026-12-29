-- Audit aditif saja; tidak mengisi mapping atau mengubah cakupan PO otomatis.
CREATE TABLE IF NOT EXISTS tbpo_sync_maintenance_audit (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 source_system VARCHAR(32) NOT NULL,
 action VARCHAR(32) NOT NULL,
 actor VARCHAR(100) NOT NULL,
 reason TEXT NOT NULL,
 approval_digest CHAR(64) NOT NULL,
 before_data LONGTEXT NULL,
 after_data LONGTEXT NOT NULL,
 created_at DATETIME NOT NULL,
 KEY idx_source_created (source_system,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
