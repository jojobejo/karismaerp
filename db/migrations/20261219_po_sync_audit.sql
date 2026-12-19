CREATE TABLE IF NOT EXISTS tbpo_sync_runs (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 source_system VARCHAR(32) NOT NULL,
 actor VARCHAR(100) NOT NULL,
 status VARCHAR(20) NOT NULL,
 started_at DATETIME NOT NULL,
 finished_at DATETIME NULL,
 summary LONGTEXT NULL,
 message TEXT NULL,
 KEY idx_source_time (source_system, started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tbpo_sync_records (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 source_system VARCHAR(32) NOT NULL,
 entity VARCHAR(24) NOT NULL,
 source_id VARCHAR(100) NOT NULL,
 kd_po VARCHAR(255) NOT NULL DEFAULT '',
 local_table VARCHAR(64) NULL,
 local_id BIGINT NULL,
 payload LONGTEXT NOT NULL,
 payload_hash CHAR(64) NOT NULL,
 applied_payload LONGTEXT NULL,
 state VARCHAR(24) NOT NULL,
 last_seen_run BIGINT UNSIGNED NOT NULL,
 updated_at DATETIME NOT NULL,
 UNIQUE KEY uq_source_record (source_system, entity, source_id),
 KEY idx_po (kd_po),
 KEY idx_state (source_system, state)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tbpo_sync_changes (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 record_id BIGINT UNSIGNED NOT NULL,
 run_id BIGINT UNSIGNED NOT NULL,
 kd_po VARCHAR(255) NOT NULL DEFAULT '',
 action VARCHAR(24) NOT NULL,
 before_data LONGTEXT NULL,
 after_data LONGTEXT NULL,
 changed_fields LONGTEXT NOT NULL,
 actor VARCHAR(100) NOT NULL,
 created_at DATETIME NOT NULL,
 KEY idx_record_history (record_id, id),
 KEY idx_po_history (kd_po, id),
 KEY idx_run (run_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
