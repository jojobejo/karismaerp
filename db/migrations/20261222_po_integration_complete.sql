-- Migrasi lengkap integrasi PO KARISMA ERP untuk MySQL 5.7+/MariaDB 10.4+.
-- Pilih database ERP tujuan terlebih dahulu di phpMyAdmin; cadangkan database.
-- Hentikan scheduler sinkronisasi dan akses penerimaan selama pemasangan.
-- DDL melakukan implicit commit. Bila gagal, periksa pesan lalu ulangi setelah diperbaiki.
-- Tidak menghapus PO/detail dan tidak memilih atau mengganti supplier transaksi.
-- Memerlukan hak CREATE/ALTER/INDEX/CREATE ROUTINE/ALTER ROUTINE/EXECUTE.

DELIMITER $$

DROP PROCEDURE IF EXISTS karisma_po_20261222_exec$$
CREATE PROCEDURE karisma_po_20261222_exec(IN statementText LONGTEXT)
BEGIN
    SET @karisma_po_ddl = statementText;
    PREPARE karisma_po_statement FROM @karisma_po_ddl;
    EXECUTE karisma_po_statement;
    DEALLOCATE PREPARE karisma_po_statement;
END$$

DROP PROCEDURE IF EXISTS karisma_po_20261222_column$$
CREATE PROCEDURE karisma_po_20261222_column(
    IN tableName VARCHAR(64), IN columnName VARCHAR(64), IN definitionText VARCHAR(255)
)
BEGIN
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tableName AND COLUMN_NAME = columnName) THEN
        CALL karisma_po_20261222_exec(CONCAT('ALTER TABLE `', tableName,
            '` ADD COLUMN `', columnName, '` ', definitionText));
    END IF;
END$$

DROP PROCEDURE IF EXISTS karisma_po_20261222_index$$
CREATE PROCEDURE karisma_po_20261222_index(
    IN tableName VARCHAR(64), IN indexName VARCHAR(64), IN columnNames VARCHAR(255),
    IN uniqueIndex BOOLEAN, IN filterText VARCHAR(255)
)
BEGIN
    DECLARE actualColumns VARCHAR(255);
    DECLARE actualNonUnique INT;
    DECLARE prefixCount INT;
    DECLARE errorText VARCHAR(128);
    SELECT GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX SEPARATOR ','),
        MIN(NON_UNIQUE), COUNT(SUB_PART)
        INTO actualColumns, actualNonUnique, prefixCount
        FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tableName AND INDEX_NAME = indexName;
    IF actualColumns IS NOT NULL THEN
        IF actualColumns <> columnNames OR actualNonUnique <> IF(uniqueIndex, 0, 1) OR prefixCount <> 0 THEN
            SET errorText = CONCAT('Definisi indeks tidak sesuai: ', tableName, '.', indexName);
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = errorText;
        END IF;
    ELSE
        IF uniqueIndex THEN
            CALL karisma_po_20261222_exec(CONCAT(
                'SELECT COUNT(*) INTO @karisma_po_duplicates FROM (SELECT 1 FROM `', tableName,
                '` ', filterText, ' GROUP BY `', REPLACE(columnNames, ',', '`,`'),
                '` HAVING COUNT(*) > 1) duplicate_rows'));
            IF @karisma_po_duplicates > 0 THEN
                SET errorText = CONCAT('Data ganda pada ', tableName, ' (', columnNames, '); rekonsiliasi dahulu.');
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = errorText;
            END IF;
        END IF;
        CALL karisma_po_20261222_exec(CONCAT('ALTER TABLE `', tableName, '` ADD ',
            IF(uniqueIndex, 'UNIQUE ', ''), 'KEY `', indexName, '` (`',
            REPLACE(columnNames, ',', '`,`'), '`)'));
    END IF;
END$$

DROP PROCEDURE IF EXISTS karisma_po_20261222_identity$$
CREATE PROCEDURE karisma_po_20261222_identity(
    IN tableName VARCHAR(64), IN columnName VARCHAR(64), IN applyChange BOOLEAN
)
BEGIN
    DECLARE columnType VARCHAR(255);
    DECLARE columnExtra VARCHAR(255);
    DECLARE primaryColumns VARCHAR(255);
    DECLARE errorText VARCHAR(128);
    SELECT COLUMN_TYPE, EXTRA INTO columnType, columnExtra FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = tableName AND COLUMN_NAME = columnName;
    IF columnType IS NULL OR columnType NOT REGEXP '^(tinyint|smallint|mediumint|int|bigint)' THEN
        SET errorText = CONCAT('Kolom ID integer wajib tersedia: ', tableName, '.', columnName);
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = errorText;
    END IF;
    CALL karisma_po_20261222_exec(CONCAT('SELECT COUNT(*) - COUNT(DISTINCT `', columnName,
        '`), COALESCE(SUM(`', columnName, '` <= 0), 0) INTO @karisma_po_duplicates, @karisma_po_invalid_ids FROM `', tableName, '`'));
    IF @karisma_po_duplicates > 0 OR @karisma_po_invalid_ids > 0 THEN
        SET errorText = CONCAT('ID ganda/NULL/nonpositif pada ', tableName, '; rekonsiliasi dahulu.');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = errorText;
    END IF;
    SELECT GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX SEPARATOR ',') INTO primaryColumns
        FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_NAME = tableName AND INDEX_NAME = 'PRIMARY';
    IF primaryColumns IS NOT NULL AND primaryColumns <> columnName THEN
        SET errorText = CONCAT('Primary key tidak sesuai pada ', tableName);
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = errorText;
    END IF;
    IF applyChange THEN
        IF primaryColumns IS NULL THEN
            CALL karisma_po_20261222_exec(CONCAT('ALTER TABLE `', tableName, '` ADD PRIMARY KEY (`', columnName, '`)'));
        END IF;
        IF LOCATE('auto_increment', columnExtra) = 0 THEN
            CALL karisma_po_20261222_exec(CONCAT('ALTER TABLE `', tableName, '` MODIFY `', columnName,
                '` ', columnType, ' NOT NULL AUTO_INCREMENT'));
        END IF;
    END IF;
END$$

DROP PROCEDURE IF EXISTS karisma_po_20261222_migrate$$
CREATE PROCEDURE karisma_po_20261222_migrate()
BEGIN
    DECLARE lockName VARCHAR(64);
    DECLARE lockAcquired INT DEFAULT 0;
    DECLARE finished INT DEFAULT 0;
    DECLARE oldTable VARCHAR(64);
    DECLARE newTable VARCHAR(64);
    DECLARE errorText VARCHAR(128);
    DECLARE currentType VARCHAR(255);
    DECLARE currentNullable VARCHAR(3);
    DECLARE auditTables CURSOR FOR
        SELECT 'tb_po_sync_runs', 'tbpo_sync_runs' UNION ALL
        SELECT 'tb_po_sync_records', 'tbpo_sync_records' UNION ALL
        SELECT 'tb_po_sync_changes', 'tbpo_sync_changes';
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET finished = 1;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        IF lockAcquired = 1 THEN
            DO RELEASE_LOCK(lockName);
        END IF;
        RESIGNAL;
    END;

    IF DATABASE() IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pilih database ERP tujuan sebelum impor SQL.';
    END IF;
    SET lockName = CONCAT('ics_po_sync_', SHA1(DATABASE()));
    SELECT GET_LOCK(lockName, 30) INTO lockAcquired;
    IF COALESCE(lockAcquired, 0) <> 1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Sinkronisasi/penerimaan masih berjalan; ulangi setelah selesai.';
    END IF;

    IF (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()
        AND TABLE_TYPE = 'BASE TABLE' AND TABLE_NAME IN (
        'tbpo_po', 'tbpo_detail_po', 'tbpo_barang', 'tbpo_suplier', 'tb_pre_po',
        'tb_pre_po_diskon_history', 'tb_pre_po_invoice_adjustment', 'tb_tmp_po_received')) <> 8 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tabel dasar ERP belum lengkap; impor skema project sebelum migrasi integrasi.';
    END IF;

    -- Tolak konversi yang akan memotong kode, pecahan, atau nominal data lama.
    IF EXISTS (SELECT 1 FROM tb_pre_po WHERE kd_po IS NULL OR CHAR_LENGTH(kd_po) > 255
        OR qty IS NULL OR hrg_satuan IS NULL OR harga_total IS NULL
        OR ABS(qty) >= 100000000000000 OR qty <> ROUND(qty, 4)
        OR ABS(hrg_satuan) >= 100000000000000000000 OR hrg_satuan <> ROUND(hrg_satuan, 4)
        OR ABS(harga_total) >= 100000000000000000000 OR harga_total <> ROUND(harga_total, 4)) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Nilai tb_pre_po di luar kontrak kode/DECIMAL; periksa sebelum konversi.';
    END IF;

    -- Pemeriksaan ID sebelum perubahan pada tabel transaksi.
    CALL karisma_po_20261222_identity('tbpo_po', 'id_po', FALSE);
    CALL karisma_po_20261222_identity('tbpo_detail_po', 'id_det_po', FALSE);
    CALL karisma_po_20261222_identity('tbpo_barang', 'id_barang', FALSE);
    CALL karisma_po_20261222_identity('tbpo_suplier', 'id', FALSE);
    CALL karisma_po_20261222_identity('tb_pre_po', 'id_pre_po', FALSE);
    CALL karisma_po_20261222_identity('tb_pre_po_diskon_history', 'id', FALSE);
    CALL karisma_po_20261222_identity('tb_pre_po_invoice_adjustment', 'id', FALSE);
    CALL karisma_po_20261222_identity('tb_tmp_po_received', 'id_tmp_recieved', FALSE);
    IF EXISTS (SELECT kd_po FROM tbpo_po GROUP BY kd_po HAVING COUNT(*) > 1) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kode PO ganda pada tbpo_po; rekonsiliasi dahulu, data tidak dihapus otomatis.';
    END IF;

    -- Jangan menimpa histori bila nama tabel audit lama dan baru sama-sama tersedia.
    OPEN auditTables;
    audit_check: LOOP
        FETCH auditTables INTO oldTable, newTable;
        IF finished THEN LEAVE audit_check; END IF;
        IF EXISTS (SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = oldTable)
            AND EXISTS (SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = newTable) THEN
            SET errorText = CONCAT('Tabel lama dan baru sama-sama ada: ', oldTable, '/', newTable);
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = errorText;
        END IF;
    END LOOP;
    CLOSE auditTables;
    SET finished = 0;
    OPEN auditTables;
    audit_rename: LOOP
        FETCH auditTables INTO oldTable, newTable;
        IF finished THEN LEAVE audit_rename; END IF;
        IF EXISTS (SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = oldTable) THEN
            CALL karisma_po_20261222_exec(CONCAT('RENAME TABLE `', oldTable, '` TO `', newTable, '`'));
        END IF;
    END LOOP;
    CLOSE auditTables;

    CREATE TABLE IF NOT EXISTS tbpo_sync_runs (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        source_system VARCHAR(32) NOT NULL, actor VARCHAR(100) NOT NULL, status VARCHAR(20) NOT NULL,
        started_at DATETIME NOT NULL, finished_at DATETIME NULL, summary LONGTEXT NULL, message TEXT NULL,
        KEY idx_source_time (source_system, started_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    CREATE TABLE IF NOT EXISTS tbpo_sync_records (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        source_system VARCHAR(32) NOT NULL, entity VARCHAR(24) NOT NULL, source_id VARCHAR(100) NOT NULL,
        kd_po VARCHAR(255) NOT NULL DEFAULT '', local_table VARCHAR(64) NULL, local_id BIGINT NULL,
        payload LONGTEXT NOT NULL, payload_hash CHAR(64) NOT NULL, applied_payload LONGTEXT NULL,
        state VARCHAR(24) NOT NULL, last_seen_run BIGINT UNSIGNED NOT NULL, updated_at DATETIME NOT NULL,
        UNIQUE KEY uq_source_record (source_system, entity, source_id),
        KEY idx_po (kd_po), KEY idx_state (source_system, state)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    CREATE TABLE IF NOT EXISTS tbpo_sync_changes (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        record_id BIGINT UNSIGNED NOT NULL, run_id BIGINT UNSIGNED NOT NULL,
        kd_po VARCHAR(255) NOT NULL DEFAULT '', action VARCHAR(24) NOT NULL,
        before_data LONGTEXT NULL, after_data LONGTEXT NULL, changed_fields LONGTEXT NOT NULL,
        actor VARCHAR(100) NOT NULL, created_at DATETIME NOT NULL,
        KEY idx_record_history (record_id, id), KEY idx_po_history (kd_po, id), KEY idx_run (run_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

    CALL karisma_po_20261222_column('tbpo_po', 'source_system', 'VARCHAR(32) NULL');
    CALL karisma_po_20261222_column('tbpo_po', 'source_po_id', 'VARCHAR(100) NULL');
    CALL karisma_po_20261222_column('tbpo_po', 'id_suplier', 'INT NULL');
    CALL karisma_po_20261222_column('tbpo_detail_po', 'source_system', 'VARCHAR(32) NULL');
    CALL karisma_po_20261222_column('tbpo_detail_po', 'source_detail_id', 'VARCHAR(100) NULL');
    CALL karisma_po_20261222_column('tbpo_detail_po', 'no_urut', 'INT NULL');
    CALL karisma_po_20261222_column('tb_pre_po', 'source_system', 'VARCHAR(32) NULL');
    CALL karisma_po_20261222_column('tb_pre_po', 'source_detail_id', 'VARCHAR(100) NULL');

    CALL karisma_po_20261222_identity('tbpo_po', 'id_po', TRUE);
    CALL karisma_po_20261222_identity('tbpo_detail_po', 'id_det_po', TRUE);
    CALL karisma_po_20261222_identity('tbpo_barang', 'id_barang', TRUE);
    CALL karisma_po_20261222_identity('tbpo_suplier', 'id', TRUE);
    CALL karisma_po_20261222_identity('tb_pre_po', 'id_pre_po', TRUE);
    CALL karisma_po_20261222_identity('tb_pre_po_diskon_history', 'id', TRUE);
    CALL karisma_po_20261222_identity('tb_pre_po_invoice_adjustment', 'id', TRUE);
    CALL karisma_po_20261222_identity('tb_tmp_po_received', 'id_tmp_recieved', TRUE);

    CALL karisma_po_20261222_index('tbpo_po', 'uq_po_sync_identity', 'kd_po', TRUE, 'WHERE kd_po IS NOT NULL');
    CALL karisma_po_20261222_index('tbpo_barang', 'idx_po_sync_identity', 'kode_barang', FALSE, '');
    CALL karisma_po_20261222_index('tbpo_suplier', 'idx_po_sync_identity', 'kd_suplier', FALSE, '');
    CALL karisma_po_20261222_index('tbpo_po', 'uq_po_sync_source', 'source_system,source_po_id', TRUE,
        'WHERE source_system IS NOT NULL AND source_po_id IS NOT NULL');
    CALL karisma_po_20261222_index('tbpo_detail_po', 'uq_po_sync_source', 'source_system,source_detail_id', TRUE,
        'WHERE source_system IS NOT NULL AND source_detail_id IS NOT NULL');
    CALL karisma_po_20261222_index('tb_pre_po', 'uq_po_sync_source', 'source_system,source_detail_id', TRUE,
        'WHERE source_system IS NOT NULL AND source_detail_id IS NOT NULL');
    CALL karisma_po_20261222_index('tbpo_detail_po', 'idx_po_sync_po', 'kd_po,source_system', FALSE, '');
    CALL karisma_po_20261222_index('tb_pre_po', 'idx_po_sync_po', 'kd_po,source_system', FALSE, '');

    -- Nilai pecahan dan nominal besar mengikuti kontrak integrasi yang sudah digunakan ERP.
    SELECT COLUMN_TYPE INTO currentType FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tb_pre_po' AND COLUMN_NAME = 'kd_po';
    IF LOWER(currentType) <> 'varchar(255)' THEN
        ALTER TABLE tb_pre_po MODIFY kd_po VARCHAR(255) NOT NULL;
    END IF;
    SELECT COLUMN_TYPE INTO currentType FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tb_pre_po' AND COLUMN_NAME = 'qty';
    IF LOWER(currentType) <> 'decimal(18,4)' THEN
        ALTER TABLE tb_pre_po MODIFY qty DECIMAL(18,4) NOT NULL;
    END IF;
    SELECT COLUMN_TYPE INTO currentType FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tb_pre_po' AND COLUMN_NAME = 'hrg_satuan';
    IF LOWER(currentType) <> 'decimal(24,4)' THEN
        ALTER TABLE tb_pre_po MODIFY hrg_satuan DECIMAL(24,4) NOT NULL;
    END IF;
    SELECT COLUMN_TYPE INTO currentType FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tb_pre_po' AND COLUMN_NAME = 'harga_total';
    IF LOWER(currentType) <> 'decimal(24,4)' THEN
        ALTER TABLE tb_pre_po MODIFY harga_total DECIMAL(24,4) NOT NULL;
    END IF;
    SELECT IS_NULLABLE INTO currentNullable FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbpo_po' AND COLUMN_NAME = 'tgl_transaksi';
    IF currentNullable <> 'YES' THEN ALTER TABLE tbpo_po MODIFY tgl_transaksi DATE NULL; END IF;
    SELECT IS_NULLABLE INTO currentNullable FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbpo_detail_po' AND COLUMN_NAME = 'tgl_transaksi';
    IF currentNullable <> 'YES' THEN ALTER TABLE tbpo_detail_po MODIFY tgl_transaksi DATE NULL; END IF;

    DO RELEASE_LOCK(lockName);
    SET lockAcquired = 0;
    SELECT DATABASE() AS database_tujuan, 'SELESAI: skema integrasi PO telah dilengkapi.' AS hasil;
END$$

CALL karisma_po_20261222_migrate()$$

DROP PROCEDURE IF EXISTS karisma_po_20261222_migrate$$
DROP PROCEDURE IF EXISTS karisma_po_20261222_identity$$
DROP PROCEDURE IF EXISTS karisma_po_20261222_index$$
DROP PROCEDURE IF EXISTS karisma_po_20261222_column$$
DROP PROCEDURE IF EXISTS karisma_po_20261222_exec$$

DELIMITER ;
