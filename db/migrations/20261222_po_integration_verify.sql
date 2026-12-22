-- Jalankan pada database ERP yang sama setelah migrasi lengkap.
-- Seluruh baris pemeriksaan pertama harus SIAP; query duplikasi harus kosong.

SELECT expected.table_name AS tabel, expected.column_name AS kolom,
    CASE WHEN actual.COLUMN_NAME IS NULL THEN 'BELUM SIAP' ELSE 'SIAP' END AS hasil
FROM (
    SELECT 'tbpo_sync_runs' AS table_name, 'summary' AS column_name UNION ALL
    SELECT 'tbpo_sync_runs', 'status' UNION ALL
    SELECT 'tbpo_sync_runs', 'source_system' UNION ALL
    SELECT 'tbpo_sync_records', 'source_id' UNION ALL
    SELECT 'tbpo_sync_records', 'last_seen_run' UNION ALL
    SELECT 'tbpo_sync_records', 'applied_payload' UNION ALL
    SELECT 'tbpo_sync_changes', 'record_id' UNION ALL
    SELECT 'tbpo_sync_changes', 'run_id' UNION ALL
    SELECT 'tbpo_sync_changes', 'changed_fields' UNION ALL
    SELECT 'tbpo_po', 'source_system' UNION ALL
    SELECT 'tbpo_po', 'source_po_id' UNION ALL
    SELECT 'tbpo_po', 'id_suplier' UNION ALL
    SELECT 'tbpo_detail_po', 'source_system' UNION ALL
    SELECT 'tbpo_detail_po', 'source_detail_id' UNION ALL
    SELECT 'tb_pre_po', 'source_system' UNION ALL
    SELECT 'tb_pre_po', 'source_detail_id' UNION ALL
    SELECT 'tb_pre_po_diskon_history', 'id' UNION ALL
    SELECT 'tb_pre_po_invoice_adjustment', 'id'
) expected
LEFT JOIN information_schema.COLUMNS actual
    ON actual.TABLE_SCHEMA = DATABASE() AND actual.TABLE_NAME = expected.table_name
    AND actual.COLUMN_NAME = expected.column_name
ORDER BY expected.table_name, expected.column_name;

SELECT kd_po, COUNT(*) AS jumlah FROM tbpo_po GROUP BY kd_po HAVING COUNT(*) > 1;
SELECT source_system, source_po_id, COUNT(*) AS jumlah FROM tbpo_po
WHERE source_system IS NOT NULL AND source_po_id IS NOT NULL
GROUP BY source_system, source_po_id HAVING COUNT(*) > 1;
SELECT source_system, source_detail_id, COUNT(*) AS jumlah FROM tbpo_detail_po
WHERE source_system IS NOT NULL AND source_detail_id IS NOT NULL
GROUP BY source_system, source_detail_id HAVING COUNT(*) > 1;
SELECT source_system, source_detail_id, COUNT(*) AS jumlah FROM tb_pre_po
WHERE source_system IS NOT NULL AND source_detail_id IS NOT NULL
GROUP BY source_system, source_detail_id HAVING COUNT(*) > 1;

SELECT TABLE_NAME AS tabel, INDEX_NAME AS indeks, NON_UNIQUE AS bukan_unik,
    GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS kolom
FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME IN ('tbpo_po', 'tbpo_detail_po', 'tb_pre_po')
    AND INDEX_NAME IN ('uq_po_sync_source', 'uq_po_sync_identity')
GROUP BY TABLE_NAME, INDEX_NAME, NON_UNIQUE ORDER BY TABLE_NAME, INDEX_NAME;
