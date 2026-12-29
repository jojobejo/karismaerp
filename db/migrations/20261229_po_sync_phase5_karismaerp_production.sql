-- Persiapan struktur ERP untuk pilot tahap 5.
-- Jalankan pada database KarismaERP yang sudah dipilih secara eksplisit.
-- Hanya DDL aditif tahap 1, 2, dan 4; tidak mengubah/backfill data PO atau audit lama.
-- Struktur outbox tahap 3 berada pada database aplikasi PO dan memakai file migrasi terpisah.
-- Tahap 5 sendiri tidak menambah tabel baru: pilot memakai inbox dan applied-version tahap 4.

SELECT DATABASE() AS target_database;

-- Tahap 1: kepemilikan PO sumber dan mapping supplier eksplisit.
CREATE TABLE IF NOT EXISTS tbpo_sync_managed_po (
 source_system VARCHAR(32) NOT NULL,
 source_po_id VARCHAR(100) NOT NULL,
 kd_po VARCHAR(255) NOT NULL,
 scope_signature CHAR(64) NOT NULL,
 created_at DATETIME NOT NULL,
 PRIMARY KEY (source_system, source_po_id),
 UNIQUE KEY uq_tbpo_managed_code (kd_po),
 KEY idx_tbpo_managed_scope (source_system, scope_signature)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tbpo_sync_supplier_map (
 source_system VARCHAR(32) NOT NULL,
 source_supplier_id VARCHAR(100) NOT NULL,
 source_supplier_code VARCHAR(255) NOT NULL,
 local_supplier_id INT NOT NULL,
 is_active TINYINT NOT NULL DEFAULT 1,
 created_by VARCHAR(100) NOT NULL,
 created_at DATETIME NOT NULL,
 PRIMARY KEY (source_system, source_supplier_id),
 KEY idx_tbpo_supplier_local (local_supplier_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tbpo_supplier_code_resolution (
 kd_suplier VARCHAR(255) NOT NULL,
 supplier_id INT NOT NULL,
 PRIMARY KEY (kd_suplier),
 KEY idx_tbpo_resolution_supplier (supplier_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Pertahankan definisi view supplier yang sudah ada bila ditemukan.
SET @tbpo_phase5_view_sql = IF(
 (SELECT COUNT(*) FROM information_schema.TABLES
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='vw_tbpo_supplier_by_code')=0,
 'CREATE SQL SECURITY INVOKER VIEW vw_tbpo_supplier_by_code AS SELECT s.* FROM tbpo_suplier s JOIN tbpo_supplier_code_resolution r ON r.supplier_id=s.id AND r.kd_suplier=s.kd_suplier',
 'SELECT ''View supplier existing dipertahankan'' AS migration_info'
);
PREPARE tbpo_phase5_view_statement FROM @tbpo_phase5_view_sql;
EXECUTE tbpo_phase5_view_statement;
DEALLOCATE PREPARE tbpo_phase5_view_statement;

-- Tahap 2: state worker backend. Tidak membuat heartbeat atau run awal.
CREATE TABLE IF NOT EXISTS tbpo_sync_job_state (
 source_system VARCHAR(32) NOT NULL,
 job_name VARCHAR(64) NOT NULL,
 configuration_signature CHAR(64) NOT NULL,
 state VARCHAR(24) NOT NULL DEFAULT 'IDLE',
 worker_token VARCHAR(64) NULL,
 lease_expires_at DATETIME NULL,
 heartbeat_at DATETIME NULL,
 last_started_at DATETIME NULL,
 last_finished_at DATETIME NULL,
 last_completed_at DATETIME NULL,
 last_success_at DATETIME NULL,
 next_run_at DATETIME NULL,
 consecutive_failures INT UNSIGNED NOT NULL DEFAULT 0,
 last_run_id BIGINT UNSIGNED NULL,
 last_error_code VARCHAR(64) NULL,
 last_error VARCHAR(255) NULL,
 last_result LONGTEXT NULL,
 updated_at DATETIME NOT NULL,
 PRIMARY KEY (source_system, job_name),
 KEY idx_tbpo_job_due (state, next_run_at),
 KEY idx_tbpo_job_lease (state, lease_expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tahap 4: deduplikasi inbox dan applied version. Tidak mengisi state versi PO lama.
CREATE TABLE IF NOT EXISTS tbpo_sync_inbox (
 event_id CHAR(32) NOT NULL,
 source_system VARCHAR(32) NOT NULL,
 source_po_id BIGINT UNSIGNED NOT NULL,
 po_version BIGINT UNSIGNED NOT NULL,
 event_type VARCHAR(24) NOT NULL,
 schema_version INT UNSIGNED NOT NULL,
 payload_hash CHAR(64) NOT NULL,
 state VARCHAR(20) NOT NULL DEFAULT 'RECEIVED',
 run_id BIGINT UNSIGNED NULL,
 received_at DATETIME NOT NULL,
 applied_at DATETIME NULL,
 acked_at DATETIME NULL,
 attempt_count INT UNSIGNED NOT NULL DEFAULT 0,
 last_error_code VARCHAR(48) NULL,
 last_error VARCHAR(255) NULL,
 updated_at DATETIME NOT NULL,
 PRIMARY KEY (event_id),
 UNIQUE KEY uq_tbpo_inbox_po_version (source_system, source_po_id, po_version),
 KEY idx_tbpo_inbox_state (state, updated_at),
 KEY idx_tbpo_inbox_po (source_system, source_po_id, po_version)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tbpo_sync_event_state (
 source_system VARCHAR(32) NOT NULL,
 source_po_id BIGINT UNSIGNED NOT NULL,
 applied_version BIGINT UNSIGNED NOT NULL DEFAULT 0,
 last_event_id CHAR(32) NULL,
 updated_at DATETIME NOT NULL,
 PRIMARY KEY (source_system, source_po_id),
 KEY idx_tbpo_event_state_version (source_system, applied_version)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Verifikasi struktur ERP. Bila hasil menyatakan MISSING/ENGINE_MISMATCH, jangan aktivasi worker.
SELECT expected.table_name,
       t.ENGINE AS engine,
       CASE
         WHEN t.TABLE_NAME IS NULL THEN 'MISSING'
         WHEN UPPER(t.ENGINE) <> 'INNODB' THEN 'ENGINE_MISMATCH'
         ELSE 'READY'
       END AS readiness
FROM (
 SELECT 'tbpo_sync_runs' AS table_name UNION ALL
 SELECT 'tbpo_sync_records' UNION ALL
 SELECT 'tbpo_sync_changes' UNION ALL
 SELECT 'tbpo_sync_managed_po' UNION ALL
 SELECT 'tbpo_sync_supplier_map' UNION ALL
 SELECT 'tbpo_supplier_code_resolution' UNION ALL
 SELECT 'tbpo_sync_job_state' UNION ALL
 SELECT 'tbpo_sync_inbox' UNION ALL
 SELECT 'tbpo_sync_event_state'
) expected
LEFT JOIN information_schema.TABLES t
 ON t.TABLE_SCHEMA=DATABASE() AND t.TABLE_NAME=expected.table_name
ORDER BY expected.table_name;

SELECT CASE
         WHEN COUNT(*)=1 THEN 'READY'
         ELSE 'MISSING'
       END AS supplier_view_readiness
FROM information_schema.VIEWS
WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='vw_tbpo_supplier_by_code';
