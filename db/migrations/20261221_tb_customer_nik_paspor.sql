-- Tambahkan kolom NIK/Paspor untuk data customer.
-- VARCHAR digunakan agar angka panjang dan angka nol di depan tetap tersimpan utuh.
SET @kolom_nik_paspor_ada := (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'tb_customer'
      AND COLUMN_NAME = 'nik_paspor'
);

SET @sql_tambah_nik_paspor := IF(
    @kolom_nik_paspor_ada = 0,
    IF(
        EXISTS (
            SELECT 1
            FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'tb_customer'
              AND COLUMN_NAME = 'npwp'
        ),
        'ALTER TABLE `tb_customer` ADD COLUMN `nik_paspor` VARCHAR(50) NULL DEFAULT NULL COMMENT ''Nomor NIK atau paspor customer'' AFTER `npwp`',
        'ALTER TABLE `tb_customer` ADD COLUMN `nik_paspor` VARCHAR(50) NULL DEFAULT NULL COMMENT ''Nomor NIK atau paspor customer'''
    ),
    'SELECT ''Kolom nik_paspor sudah tersedia'' AS pesan'
);

PREPARE stmt_tambah_nik_paspor FROM @sql_tambah_nik_paspor;
EXECUTE stmt_tambah_nik_paspor;
DEALLOCATE PREPARE stmt_tambah_nik_paspor;
