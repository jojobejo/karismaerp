-- Inbox event dan versi terapan. Hanya menambah struktur; tidak mengubah data PO lama.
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
 UNIQUE KEY uq_tbpo_inbox_po_version (source_system,source_po_id,po_version),
 KEY idx_tbpo_inbox_state (state,updated_at),
 KEY idx_tbpo_inbox_po (source_system,source_po_id,po_version)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tbpo_sync_event_state (
 source_system VARCHAR(32) NOT NULL,
 source_po_id BIGINT UNSIGNED NOT NULL,
 applied_version BIGINT UNSIGNED NOT NULL DEFAULT 0,
 last_event_id CHAR(32) NULL,
 updated_at DATETIME NOT NULL,
 PRIMARY KEY (source_system,source_po_id),
 KEY idx_tbpo_event_state_version (source_system,applied_version)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
