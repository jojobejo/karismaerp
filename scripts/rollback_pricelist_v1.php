<?php
/**
 * Script & Library Rollback Modul Pricelist ke Versi V1 (Berbasis Kode Barang ERP)
 *
 * Dapat dijalankan langsung via CLI:
 *   php scripts/rollback_pricelist_v1.php
 * Atau dipanggil dari Controller C_Pricelist::rollback_to_v1().
 */

if (!function_exists('run_pricelist_rollback_v1')) {
    /**
     * Mengembalikan file dan tabel database Modul Pricelist ke snapshot V1.
     *
     * @param CI_DB_query_builder|mysqli $dbDriver
     * @param bool $isMysqli
     * @return array
     */
    function run_pricelist_rollback_v1($dbDriver, $isMysqli = false)
    {
        $rootDir = dirname(__DIR__);
        $backupDir = $rootDir . '/backups/pricelist_v1';

        if (!is_dir($backupDir)) {
            return ['success' => false, 'message' => 'Direktori backup V1 tidak ditemukan.'];
        }

        $fileMap = [
            $backupDir . '/M_Pricelist.php' => $rootDir . '/application/models/M_Pricelist.php',
            $backupDir . '/C_Pricelist.php' => $rootDir . '/application/controllers/C_Pricelist.php',
            $backupDir . '/index.php' => $rootDir . '/application/views/content/pricelist/index.php',
            $backupDir . '/print_catalog.php' => $rootDir . '/application/views/content/pricelist/print_catalog.php',
            $backupDir . '/import_pricelist_excel.php' => $rootDir . '/scripts/import_pricelist_excel.php',
        ];

        foreach ($fileMap as $src => $dst) {
            if (!file_exists($src)) {
                return ['success' => false, 'message' => 'File backup tidak lengkap: ' . basename($src)];
            }
        }

        $execSql = function ($sql) use ($dbDriver, $isMysqli) {
            return $dbDriver->query($sql);
        };

        // Cek apakah tabel backup V1 ada
        if ($isMysqli) {
            $chk = $dbDriver->query("SHOW TABLES LIKE 'tb_pricelist_barang_v1_backup'");
            $hasBackupTable = ($chk && $chk->num_rows > 0);
        } else {
            $hasBackupTable = $dbDriver->table_exists('tb_pricelist_barang_v1_backup');
        }

        if ($hasBackupTable) {
            $execSql("DROP TABLE IF EXISTS `tb_pricelist_barang`");
            $execSql("CREATE TABLE `tb_pricelist_barang` (
                `id_pricelist` INT(11) NOT NULL AUTO_INCREMENT,
                `kd_barang` VARCHAR(50) NOT NULL,
                `kd_suplier` VARCHAR(50) DEFAULT NULL,
                `nama_barang` VARCHAR(255) NOT NULL,
                `bahan_aktif` VARCHAR(255) DEFAULT NULL,
                `satuan` VARCHAR(50) NOT NULL DEFAULT 'Pcs',
                `volume_per_box` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `ukuran_kemasan` VARCHAR(100) DEFAULT NULL,
                `hpp_lama` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `hpp_baru` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `hpp_prog` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `hpp_avg_lpb` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `hpp_aktif` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `tgl_berlaku_text` VARCHAR(100) DEFAULT NULL,
                `keterangan` TEXT DEFAULT NULL,
                `harga_partai` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `harga_r1` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `harga_r2` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `sales_value_pct` DECIMAL(8,4) NOT NULL DEFAULT 0.0000,
                `sales_value_rp` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `prog1_pct` DECIMAL(8,4) NOT NULL DEFAULT 0.0000,
                `prog1_rp` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `prog2_rp` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `net_price` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `laba_rugi_rp` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `laba_rugi_pct` DECIMAL(8,2) NOT NULL DEFAULT 0.00,
                `kategori_margin` VARCHAR(5) NOT NULL DEFAULT '0',
                `flag_promo` VARCHAR(10) NOT NULL DEFAULT '0',
                `excel_sheet_source` VARCHAR(100) DEFAULT NULL,
                `excel_staging_id` INT(11) DEFAULT NULL,
                `status` ENUM('ACTIVE', 'INACTIVE') NOT NULL DEFAULT 'ACTIVE',
                `updated_by` VARCHAR(100) DEFAULT NULL,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id_pricelist`),
                UNIQUE KEY `uk_kd_barang` (`kd_barang`),
                KEY `idx_kd_suplier` (`kd_suplier`),
                KEY `idx_kategori_margin` (`kategori_margin`),
                KEY `idx_flag_promo` (`flag_promo`),
                KEY `idx_status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

            $execSql("INSERT INTO `tb_pricelist_barang` (
                id_pricelist, kd_barang, kd_suplier, nama_barang, bahan_aktif, satuan,
                volume_per_box, ukuran_kemasan, hpp_lama, hpp_baru, hpp_prog, hpp_avg_lpb, hpp_aktif,
                tgl_berlaku_text, keterangan, harga_partai, harga_r1, harga_r2,
                sales_value_pct, sales_value_rp, prog1_pct, prog1_rp, prog2_rp,
                net_price, laba_rugi_rp, laba_rugi_pct, kategori_margin, flag_promo,
                excel_sheet_source, excel_staging_id, status, updated_by, updated_at
            ) SELECT
                id_pricelist, kd_barang, kd_suplier, nama_barang, bahan_aktif, satuan,
                volume_per_box, ukuran_kemasan, hpp_lama, hpp_baru, hpp_prog, hpp_avg_lpb, hpp_aktif,
                tgl_berlaku_text, keterangan, harga_partai, harga_r1, harga_r2,
                sales_value_pct, sales_value_rp, prog1_pct, prog1_rp, prog2_rp,
                net_price, laba_rugi_rp, laba_rugi_pct, kategori_margin, flag_promo,
                excel_sheet_source, excel_staging_id, status, updated_by, updated_at
            FROM `tb_pricelist_barang_v1_backup`");
        }

        // Pulihkan seluruh file PHP V1
        foreach ($fileMap as $src => $dst) {
            if (!@copy($src, $dst)) {
                return ['success' => false, 'message' => 'Gagal menyalin kembali file: ' . basename($dst)];
            }
        }

        return [
            'success' => true,
            'message' => 'Modul Pricelist berhasil di-rollback ke Versi V1 (Mode Kode Barang ERP).',
        ];
    }
}

if (php_sapi_name() === 'cli' && realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME'])) {
    $mysqli = new mysqli('127.0.0.1', 'root', '', 'kiucoid_karismaerp_local');
    if ($mysqli->connect_error) {
        fwrite(STDERR, "Gagal koneksi database: " . $mysqli->connect_error . "\n");
        exit(1);
    }
    $mysqli->set_charset('utf8mb4');
    $res = run_pricelist_rollback_v1($mysqli, true);
    echo json_encode($res, JSON_PRETTY_PRINT) . "\n";
}
