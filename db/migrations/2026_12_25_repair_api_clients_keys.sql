-- Perbaikan struktur API client tanpa menghapus atau mengganti API key lama.
-- Jalankan pada database aplikasi yang benar setelah membuat cadangan tabel.
DELIMITER $$
DROP PROCEDURE IF EXISTS repair_api_clients_keys$$
CREATE PROCEDURE repair_api_clients_keys()
BEGIN
    DECLARE primaryColumns TEXT;
    DECLARE previousMode TEXT;
    IF EXISTS (SELECT id FROM tb_api_clients GROUP BY id HAVING COUNT(*) > 1)
       OR EXISTS (SELECT client_code FROM tb_api_clients GROUP BY client_code HAVING COUNT(*) > 1)
       OR EXISTS (SELECT api_key FROM tb_api_clients GROUP BY api_key HAVING COUNT(*) > 1) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Migrasi dihentikan: ada duplikasi ID, kode client, atau API key. Tinjau data dahulu.';
    END IF;

    SELECT GROUP_CONCAT(column_name ORDER BY seq_in_index) INTO primaryColumns
    FROM information_schema.statistics
    WHERE table_schema = DATABASE() AND table_name = 'tb_api_clients' AND index_name = 'PRIMARY';
    IF primaryColumns IS NOT NULL AND primaryColumns <> 'id' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Migrasi dihentikan: primary key tabel berbeda dari id.';
    END IF;
    IF primaryColumns IS NULL THEN
        ALTER TABLE tb_api_clients ADD PRIMARY KEY (id);
    END IF;
    IF NOT EXISTS (
        SELECT index_name FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = 'tb_api_clients' AND non_unique = 0
        GROUP BY index_name HAVING COUNT(*) = 1 AND MAX(column_name) = 'client_code'
    ) THEN
        ALTER TABLE tb_api_clients ADD UNIQUE KEY uniq_api_client_code (client_code);
    END IF;
    IF NOT EXISTS (
        SELECT index_name FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = 'tb_api_clients' AND non_unique = 0
        GROUP BY index_name HAVING COUNT(*) = 1 AND MAX(column_name) = 'api_key'
    ) THEN
        ALTER TABLE tb_api_clients ADD UNIQUE KEY uniq_api_client_key (api_key);
    END IF;

    -- Pertahankan ID nol lama agar referensi audit tidak berubah saat tabel dibangun ulang.
    SET previousMode = @@SESSION.sql_mode;
    SET SESSION sql_mode = CONCAT_WS(',', NULLIF(previousMode, ''), 'NO_AUTO_VALUE_ON_ZERO');
    ALTER TABLE tb_api_clients MODIFY id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT;
    SET SESSION sql_mode = previousMode;
END$$
CALL repair_api_clients_keys()$$
DROP PROCEDURE repair_api_clients_keys$$
DELIMITER ;
