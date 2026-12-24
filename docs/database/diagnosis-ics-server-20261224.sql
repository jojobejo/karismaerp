-- Pemeriksaan database server ICS Daily Control, 24 Desember 2026.
-- Pilih database u676129830_kiuaccdev di phpMyAdmin sebelum menjalankan.
-- Bagian aktif hanya membaca data; tidak mengubah struktur atau isi tabel.
SELECT DATABASE() AS selected_database;

SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, COLUMN_KEY, EXTRA
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = 'u676129830_kiuaccdev'
  AND TABLE_NAME IN ('tb_ics_daily_session', 'tb_ics_daily_item',
                     'tb_ics_daily_stock', 'tb_ics_daily_log', 'tb_ics_daily_setting')
  AND COLUMN_NAME IN ('id', 'setting_key')
ORDER BY TABLE_NAME, ORDINAL_POSITION;

SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE,
       GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS indexed_columns
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = 'u676129830_kiuaccdev'
  AND TABLE_NAME IN ('tb_ics_daily_session', 'tb_ics_daily_item',
                     'tb_ics_daily_stock', 'tb_ics_daily_log', 'tb_ics_daily_setting')
GROUP BY TABLE_NAME, INDEX_NAME, NON_UNIQUE
ORDER BY TABLE_NAME, INDEX_NAME;

SELECT setting_key, COUNT(*) AS duplicate_count
FROM u676129830_kiuaccdev.tb_ics_daily_setting
GROUP BY setting_key
HAVING COUNT(*) > 1;

SELECT id, tanggal, gudang_id, compare_mode, status
FROM u676129830_kiuaccdev.tb_ics_daily_session
ORDER BY tanggal DESC, id DESC
LIMIT 20;

SELECT session_id, COUNT(*) AS stock_rows,
       COUNT(DISTINCT id) AS unique_ids,
       SUM(CASE WHEN qty_fisik IS NOT NULL THEN 1 ELSE 0 END) AS checked_rows
FROM u676129830_kiuaccdev.tb_ics_daily_stock
GROUP BY session_id;

-- PERBAIKAN STRUKTUR OPSIONAL, bukan syarat menampilkan stok yang sudah berhasil.
-- Backup struktur dan data tb_ics_daily_setting terlebih dahulu.
-- Jalankan hanya jika query duplikat di atas kosong, setting_key tidak NULL,
-- dan SHOW INDEX memastikan tabel belum memiliki PRIMARY KEY.
-- Jangan menghapus pengaturan duplikat tanpa memeriksa nilainya.
-- ALTER TABLE u676129830_kiuaccdev.tb_ics_daily_setting
--   ADD PRIMARY KEY (setting_key);
