-- Tahap 2 hanya menambahkan state job baru, tanpa mengubah tabel atau data existing.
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
