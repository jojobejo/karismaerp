-- Tahap 1: hanya struktur aditif; tidak mengisi mapping atau mengadopsi PO lama.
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

-- View yang sudah tersedia dipertahankan; tidak mengganti definisi pemasangan lain.
SET @tbpo_phase1_view_sql = IF(
 (SELECT COUNT(*) FROM information_schema.TABLES
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='vw_tbpo_supplier_by_code')=0,
 'CREATE SQL SECURITY INVOKER VIEW vw_tbpo_supplier_by_code AS SELECT s.* FROM tbpo_suplier s JOIN tbpo_supplier_code_resolution r ON r.supplier_id=s.id AND r.kd_suplier=s.kd_suplier',
 'SELECT ''View supplier existing dipertahankan'' AS migration_info'
);
PREPARE tbpo_phase1_statement FROM @tbpo_phase1_view_sql;
EXECUTE tbpo_phase1_statement;
DEALLOCATE PREPARE tbpo_phase1_statement;
