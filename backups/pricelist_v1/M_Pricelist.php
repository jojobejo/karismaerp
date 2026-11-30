<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * M_Pricelist Model
 *
 * Mengelola seluruh logika Modul Pricelist Barang yang terintegrasi dengan
 * Master Barang ERP (tbpo_barang), Master Supplier (tbpo_suplier),
 * HPP Moving Average LPB, serta data impor & rekonsiliasi Excel.
 */
class M_Pricelist extends CI_Model
{
    /**
     * Penanda agar ensure_schema hanya berjalan sekali per request
     *
     * @var bool
     */
    private $schemaEnsured = false;

    public function __construct()
    {
        parent::__construct();
        $this->ensure_schema();
    }

    /**
     * Memastikan seluruh tabel pendukung Modul Pricelist tersedia di database
     * dan sesuai dengan struktur kolom terbaru.
     */
    public function ensure_schema()
    {
        if ($this->schemaEnsured) {
            return;
        }
        $this->schemaEnsured = true;

        // 1. Tabel Summary HPP Average per Barang dari LPB
        $this->db->query("CREATE TABLE IF NOT EXISTS `tb_barang_hpp_average` (
            `id_hpp` INT(11) NOT NULL AUTO_INCREMENT,
            `kd_barang` VARCHAR(100) NOT NULL,
            `total_qty_lpb` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `total_nilai_lpb` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
            `hpp_avg_dpp` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
            `hpp_avg_inc_ppn` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
            `last_lpb_id` INT(11) DEFAULT NULL,
            `last_lpb_date` DATE DEFAULT NULL,
            `last_updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id_hpp`),
            UNIQUE KEY `uk_kd_barang` (`kd_barang`),
            KEY `idx_last_updated` (`last_updated_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // 2. Tabel Master Pricelist Barang (berbasis kode_barang unik dari tbpo_barang)
        $this->db->query("CREATE TABLE IF NOT EXISTS `tb_pricelist_barang` (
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

        // 3. Tabel Staging Hasil Ekstraksi & Auto-Matching Excel
        $this->db->query("CREATE TABLE IF NOT EXISTS `tb_pricelist_excel_staging` (
            `id_staging` INT(11) NOT NULL AUTO_INCREMENT,
            `sheet_name` VARCHAR(100) NOT NULL,
            `sheet_title` VARCHAR(255) DEFAULT NULL,
            `row_number` INT(11) NOT NULL,
            `raw_nama_barang` VARCHAR(255) NOT NULL,
            `raw_bahan_aktif` VARCHAR(255) DEFAULT NULL,
            `raw_packing_str` VARCHAR(100) DEFAULT NULL,
            `volume_per_box` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `kemasan_qty` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            `kemasan_satuan` VARCHAR(50) DEFAULT NULL,
            `ukuran_kemasan` VARCHAR(100) DEFAULT NULL,
            `hpp_lama` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `hpp_baru` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `hpp_prog` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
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
            `matched_kd_suplier` VARCHAR(50) DEFAULT NULL,
            `matched_kd_barang` VARCHAR(50) DEFAULT NULL,
            `match_score` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
            `match_status` ENUM('MATCHED', 'SUGGESTED', 'UNMATCHED') NOT NULL DEFAULT 'UNMATCHED',
            `is_applied` TINYINT(1) NOT NULL DEFAULT 0,
            `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id_staging`),
            KEY `idx_sheet_name` (`sheet_name`),
            KEY `idx_match_status` (`match_status`),
            KEY `idx_matched_kd_barang` (`matched_kd_barang`),
            KEY `idx_matched_kd_suplier` (`matched_kd_suplier`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // 4. Tabel Audit Trail Histori Perubahan Pricelist
        $this->db->query("CREATE TABLE IF NOT EXISTS `tb_pricelist_barang_history` (
            `id_history` INT(11) NOT NULL AUTO_INCREMENT,
            `id_pricelist` INT(11) NOT NULL DEFAULT 0,
            `kd_barang` VARCHAR(50) NOT NULL,
            `hpp_lama_before` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `hpp_baru_before` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `hpp_baru_after` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `harga_r1_before` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `harga_r1_after` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `harga_r2_before` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `harga_r2_after` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `net_price_after` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `laba_rugi_pct_after` DECIMAL(8,2) NOT NULL DEFAULT 0.00,
            `kategori_margin_after` VARCHAR(5) NOT NULL DEFAULT '0',
            `alasan_perubahan` TEXT DEFAULT NULL,
            `changed_by` VARCHAR(100) DEFAULT NULL,
            `changed_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id_history`),
            KEY `idx_kd_barang` (`kd_barang`),
            KEY `idx_changed_at` (`changed_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    }

    /**
     * Menghitung seluruh metrik harga dan margin sesuai rumus file Excel KARISMA.
     *
     * @param array $input
     * @return array
     */
    public function compute_pricing_metrics(array $input)
    {
        $hppLama = (float)($input['hpp_lama'] ?? 0);
        $hppBaru = (float)($input['hpp_baru'] ?? 0);
        $hppProg = (float)($input['hpp_prog'] ?? 0);
        $hppAvgLpb = (float)($input['hpp_avg_lpb'] ?? 0);

        $hargaPartai = (float)($input['harga_partai'] ?? 0);
        $hargaR1 = (float)($input['harga_r1'] ?? 0);
        $hargaR2 = (float)($input['harga_r2'] ?? 0);

        $salesValuePct = (float)($input['sales_value_pct'] ?? 0);
        $salesValueRpInput = (float)($input['sales_value_rp'] ?? 0);
        $prog1Pct = (float)($input['prog1_pct'] ?? 0);
        $prog1RpInput = (float)($input['prog1_rp'] ?? 0);
        $prog2Rp = (float)($input['prog2_rp'] ?? 0);

        // Prioritas HPP Aktif: HPP Prog -> HPP Baru -> HPP Lama -> HPP Avg LPB
        if ($hppProg > 0) {
            $hppAktif = $hppProg;
        } elseif ($hppBaru > 0) {
            $hppAktif = $hppBaru;
        } elseif ($hppLama > 0) {
            $hppAktif = $hppLama;
        } else {
            $hppAktif = $hppAvgLpb;
        }

        // Basis Harga Jual Utama: R1 (Quantity) -> R2 (Kios) -> Harga Partai
        if ($hargaR1 > 0) {
            $baseSellPrice = $hargaR1;
        } elseif ($hargaR2 > 0) {
            $baseSellPrice = $hargaR2;
        } else {
            $baseSellPrice = $hargaPartai;
        }

        // Hitung nominal potongan Sales Value & Program 1 sesuai rumus Excel
        $salesValueRp = $salesValuePct > 0
            ? round($baseSellPrice * ($salesValuePct / 100), 2)
            : $salesValueRpInput;

        $prog1Rp = $prog1Pct > 0
            ? round($baseSellPrice * ($prog1Pct / 100), 2)
            : $prog1RpInput;

        // Net Price, Laba/Rugi Rp, dan Persentase Margin
        $netPrice = $baseSellPrice > 0
            ? max(0.0, round($baseSellPrice - $salesValueRp - $prog1Rp - $prog2Rp, 2))
            : 0.0;

        $labaRugiRp = ($baseSellPrice > 0 && $hppAktif > 0)
            ? round($netPrice - $hppAktif, 2)
            : 0.0;

        $labaRugiPct = ($hppAktif > 0 && $labaRugiRp > 0 && $netPrice > 0)
            ? round(($labaRugiRp / $netPrice) * 100, 2)
            : 0.0;

        // Grade Kategori Margin identik dengan Excel:
        // A (>= 21%), B (16% - <21%), C (11% - <16%), 0 (< 11%)
        if ($labaRugiPct >= 21) {
            $kategoriMargin = 'A';
        } elseif ($labaRugiPct >= 16) {
            $kategoriMargin = 'B';
        } elseif ($labaRugiPct >= 11) {
            $kategoriMargin = 'C';
        } else {
            $kategoriMargin = '0';
        }

        // Flag Promo untuk ringkasan katalog sales
        $flagPromo = ($salesValueRp > 0 || $prog1Rp > 0 || $prog2Rp > 0) ? 'P' : '0';

        return [
            'hpp_aktif' => $hppAktif,
            'base_sell_price' => $baseSellPrice,
            'sales_value_rp' => $salesValueRp,
            'prog1_rp' => $prog1Rp,
            'net_price' => $netPrice,
            'laba_rugi_rp' => $labaRugiRp,
            'laba_rugi_pct' => $labaRugiPct,
            'kategori_margin' => $kategoriMargin,
            'flag_promo' => $flagPromo,
        ];
    }

    /**
     * Mengambil ringkasan KPI untuk header dashboard Pricelist.
     *
     * @return array
     */
    public function get_summary_kpi()
    {
        $this->ensure_schema();

        $masterRow = $this->db->query("
            SELECT
                COUNT(*) AS total_master_barang,
                COUNT(DISTINCT CASE WHEN COALESCE(kd_suplier, '') != '' THEN kd_suplier END) AS total_supplier_aktif
            FROM tbpo_barang
            WHERE is_active = 'T'
        ")->row_array();

        $plRow = $this->db->query("
            SELECT
                COUNT(CASE WHEN COALESCE(harga_r1, 0) > 0 OR COALESCE(harga_r2, 0) > 0 OR COALESCE(harga_partai, 0) > 0 THEN 1 END) AS total_terharga,
                COUNT(CASE WHEN kategori_margin = 'A' THEN 1 END) AS total_grade_a,
                COUNT(CASE WHEN kategori_margin = 'B' THEN 1 END) AS total_grade_b,
                COUNT(CASE WHEN kategori_margin = 'C' THEN 1 END) AS total_grade_c,
                COUNT(CASE WHEN (COALESCE(harga_r1, 0) > 0 OR COALESCE(harga_r2, 0) > 0 OR COALESCE(harga_partai, 0) > 0) AND kategori_margin = '0' THEN 1 END) AS total_grade_low,
                COUNT(CASE WHEN flag_promo = 'P' THEN 1 END) AS total_promo
            FROM tb_pricelist_barang
            WHERE status = 'ACTIVE'
        ")->row_array();

        $stagingRow = $this->db->query("
            SELECT
                COUNT(*) AS total_excel_rows,
                COUNT(DISTINCT sheet_name) AS total_excel_sheets,
                COUNT(CASE WHEN match_status = 'MATCHED' THEN 1 END) AS total_matched,
                COUNT(CASE WHEN match_status = 'SUGGESTED' THEN 1 END) AS total_suggested,
                COUNT(CASE WHEN match_status = 'UNMATCHED' THEN 1 END) AS total_unmatched
            FROM tb_pricelist_excel_staging
        ")->row_array();

        $totalMaster = (int)($masterRow['total_master_barang'] ?? 0);
        $totalTerharga = (int)($plRow['total_terharga'] ?? 0);
        $pctCoverage = $totalMaster > 0 ? round(($totalTerharga / $totalMaster) * 100, 1) : 0;

        return [
            'total_master_barang' => $totalMaster,
            'total_supplier_aktif' => (int)($masterRow['total_supplier_aktif'] ?? 0),
            'total_terharga' => $totalTerharga,
            'pct_coverage' => $pctCoverage,
            'total_grade_a' => (int)($plRow['total_grade_a'] ?? 0),
            'total_grade_b' => (int)($plRow['total_grade_b'] ?? 0),
            'total_grade_c' => (int)($plRow['total_grade_c'] ?? 0),
            'total_grade_low' => (int)($plRow['total_grade_low'] ?? 0),
            'total_promo' => (int)($plRow['total_promo'] ?? 0),
            'total_excel_rows' => (int)($stagingRow['total_excel_rows'] ?? 0),
            'total_excel_sheets' => (int)($stagingRow['total_excel_sheets'] ?? 0),
            'total_matched' => (int)($stagingRow['total_matched'] ?? 0),
            'total_suggested' => (int)($stagingRow['total_suggested'] ?? 0),
            'total_unmatched' => (int)($stagingRow['total_unmatched'] ?? 0),
        ];
    }

    /**
     * Mengambil daftar filter master (supplier, kelompok barang, kategori barang, sheet Excel).
     *
     * @return array
     */
    public function get_filter_options()
    {
        $suppliers = $this->db->query("
            SELECT b.kd_suplier,
                   COALESCE(s.nama_suplier, b.kd_suplier) AS nama_suplier,
                   COUNT(*) AS total_barang
            FROM tbpo_barang b
            LEFT JOIN (
                SELECT kd_suplier, MAX(NULLIF(TRIM(nama_suplier), '')) AS nama_suplier
                FROM tbpo_suplier
                WHERE COALESCE(kd_suplier, '') != ''
                GROUP BY kd_suplier
            ) s ON s.kd_suplier = b.kd_suplier
            WHERE b.is_active = 'T'
              AND COALESCE(b.kd_suplier, '') != ''
            GROUP BY b.kd_suplier, s.nama_suplier
            ORDER BY nama_suplier ASC
        ")->result_array();

        $kelompokBarang = $this->db->query("
            SELECT DISTINCT kelompok_barang
            FROM tbpo_barang
            WHERE is_active = 'T' AND COALESCE(kelompok_barang, '') != ''
            ORDER BY kelompok_barang ASC
        ")->result_array();

        $kategoriBarang = $this->db->query("
            SELECT DISTINCT kategori_barang
            FROM tbpo_barang
            WHERE is_active = 'T' AND COALESCE(kategori_barang, '') != ''
            ORDER BY kategori_barang ASC
        ")->result_array();

        $excelSheets = $this->db->query("
            SELECT sheet_name, MAX(sheet_title) AS sheet_title, COUNT(*) AS total_rows
            FROM tb_pricelist_excel_staging
            GROUP BY sheet_name
            ORDER BY sheet_name ASC
        ")->result_array();

        return [
            'suppliers' => $suppliers,
            'kelompok_barang' => array_column($kelompokBarang, 'kelompok_barang'),
            'kategori_barang' => array_column($kategoriBarang, 'kategori_barang'),
            'excel_sheets' => $excelSheets,
        ];
    }

    /**
     * Mengambil data Direktori Kartu Supplier (adaptasi modern sheet 'menu' Excel).
     *
     * @param string $search
     * @param string $kelompokBarang
     * @param string $onlyWithPrice
     * @return array
     */
    public function get_supplier_directory($search = '', $kelompokBarang = '', $onlyWithPrice = '')
    {
        $this->ensure_schema();

        $where = "WHERE b.is_active = 'T' AND COALESCE(b.kd_suplier, '') != ''";
        $params = [];

        if (trim($search) !== '') {
            $like = '%' . trim($search) . '%';
            $where .= " AND (b.kd_suplier LIKE ? OR s.nama_suplier LIKE ?)";
            $params[] = $like;
            $params[] = $like;
        }

        if (trim($kelompokBarang) !== '') {
            $where .= " AND b.kelompok_barang = ?";
            $params[] = trim($kelompokBarang);
        }

        $having = '';
        if ($onlyWithPrice === 'WITH_PRICE') {
            $having = 'HAVING priced_items > 0';
        } elseif ($onlyWithPrice === 'NO_PRICE') {
            $having = 'HAVING priced_items = 0';
        }

        $sql = "
            SELECT
                b.kd_suplier,
                COALESCE(s.nama_suplier, b.kd_suplier) AS nama_suplier,
                GROUP_CONCAT(DISTINCT NULLIF(b.kelompok_barang, '') ORDER BY b.kelompok_barang SEPARATOR ', ') AS kelompok_list,
                COUNT(*) AS total_items,
                COUNT(CASE WHEN COALESCE(p.harga_r1, 0) > 0 OR COALESCE(p.harga_r2, 0) > 0 OR COALESCE(p.harga_partai, 0) > 0 THEN 1 END) AS priced_items,
                COUNT(CASE WHEN p.kategori_margin = 'A' THEN 1 END) AS grade_a,
                COUNT(CASE WHEN p.kategori_margin = 'B' THEN 1 END) AS grade_b,
                COUNT(CASE WHEN p.kategori_margin = 'C' THEN 1 END) AS grade_c,
                COUNT(CASE WHEN p.flag_promo = 'P' THEN 1 END) AS promo_items,
                ROUND(AVG(CASE WHEN COALESCE(p.laba_rugi_pct, 0) > 0 THEN p.laba_rugi_pct END), 2) AS avg_margin_pct
            FROM tbpo_barang b
            LEFT JOIN (
                SELECT kd_suplier, MAX(NULLIF(TRIM(nama_suplier), '')) AS nama_suplier
                FROM tbpo_suplier
                WHERE COALESCE(kd_suplier, '') != ''
                GROUP BY kd_suplier
            ) s ON s.kd_suplier = b.kd_suplier
            LEFT JOIN tb_pricelist_barang p ON p.kd_barang = b.kode_barang
            {$where}
            GROUP BY b.kd_suplier, s.nama_suplier
            {$having}
            ORDER BY priced_items DESC, total_items DESC, nama_suplier ASC
        ";

        return $this->db->query($sql, $params)->result_array();
    }

    /**
     * Query DataTables server-side untuk Workspace Pricelist & Katalog Sales.
     * Sumber utama selalu dari Master Barang ERP (tbpo_barang).
     *
     * @param array $filters
     * @param int $limit
     * @param int $offset
     * @param int $orderColIdx
     * @param string $orderDir
     * @return array
     */
    public function get_pricelist_rows(array $filters, $limit = 25, $offset = 0, $orderColIdx = 1, $orderDir = 'asc')
    {
        $this->ensure_schema();

        $where = "WHERE b.is_active = 'T'";
        $params = [];

        $search = trim((string)($filters['search'] ?? ''));
        $kdSuplier = trim((string)($filters['kd_suplier'] ?? ''));
        $kelompokBarang = trim((string)($filters['kelompok_barang'] ?? ''));
        $kategoriBarang = trim((string)($filters['kategori_barang'] ?? ''));
        $kategoriMargin = trim((string)($filters['kategori_margin'] ?? ''));
        $priceStatus = trim((string)($filters['price_status'] ?? ''));

        if ($search !== '') {
            $like = '%' . $search . '%';
            $where .= " AND (b.kode_barang LIKE ? OR b.nama_barang LIKE ? OR b.bhn_aktif LIKE ? OR s.nama_suplier LIKE ?)";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        if ($kdSuplier !== '') {
            $where .= " AND b.kd_suplier = ?";
            $params[] = $kdSuplier;
        }

        if ($kelompokBarang !== '') {
            $where .= " AND b.kelompok_barang = ?";
            $params[] = $kelompokBarang;
        }

        if ($kategoriBarang !== '') {
            $where .= " AND b.kategori_barang = ?";
            $params[] = $kategoriBarang;
        }

        if ($kategoriMargin !== '') {
            if ($kategoriMargin === 'LOW') {
                $where .= " AND (COALESCE(p.harga_r1, 0) > 0 OR COALESCE(p.harga_r2, 0) > 0 OR COALESCE(p.harga_partai, 0) > 0) AND COALESCE(p.kategori_margin, '0') = '0'";
            } else {
                $where .= " AND COALESCE(p.kategori_margin, '0') = ?";
                $params[] = $kategoriMargin;
            }
        }

        if ($priceStatus === 'WITH_PRICE') {
            $where .= " AND (COALESCE(p.harga_r1, 0) > 0 OR COALESCE(p.harga_r2, 0) > 0 OR COALESCE(p.harga_partai, 0) > 0)";
        } elseif ($priceStatus === 'NO_PRICE') {
            $where .= " AND (COALESCE(p.harga_r1, 0) <= 0 AND COALESCE(p.harga_r2, 0) <= 0 AND COALESCE(p.harga_partai, 0) <= 0)";
        } elseif ($priceStatus === 'PROMO') {
            $where .= " AND COALESCE(p.flag_promo, '0') = 'P'";
        }

        $orderDirSafe = strtolower($orderDir) === 'desc' ? 'DESC' : 'ASC';
        $orderMap = [
            1 => 'b.nama_barang',
            2 => 's.nama_suplier',
            3 => 'COALESCE(p.hpp_aktif, 0)',
            4 => 'COALESCE(p.harga_r1, 0)',
            5 => 'COALESCE(p.net_price, 0)',
            6 => 'COALESCE(p.laba_rugi_pct, 0)',
        ];
        $orderCol = $orderMap[(int)$orderColIdx] ?? 'b.nama_barang';

        $sqlCountTotal = "SELECT COUNT(*) AS total FROM tbpo_barang b WHERE b.is_active = 'T'";
        $totalAll = (int)($this->db->query($sqlCountTotal)->row_array()['total'] ?? 0);

        $supSubquery = "
            LEFT JOIN (
                SELECT kd_suplier, MAX(NULLIF(TRIM(nama_suplier), '')) AS nama_suplier
                FROM tbpo_suplier
                WHERE COALESCE(kd_suplier, '') != ''
                GROUP BY kd_suplier
            ) s ON s.kd_suplier = b.kd_suplier
        ";

        $sqlCountFiltered = "
            SELECT COUNT(*) AS total
            FROM tbpo_barang b
            {$supSubquery}
            LEFT JOIN tb_pricelist_barang p ON p.kd_barang = b.kode_barang
            {$where}
        ";
        $totalFiltered = (int)($this->db->query($sqlCountFiltered, $params)->row_array()['total'] ?? 0);

        $sqlRows = "
            SELECT
                b.kode_barang AS kd_barang,
                b.nama_barang,
                b.kd_suplier,
                COALESCE(s.nama_suplier, b.kd_suplier, '-') AS nama_suplier,
                COALESCE(NULLIF(TRIM(b.bhn_aktif), ''), p.bahan_aktif, '') AS bahan_aktif,
                b.satuan,
                b.isi,
                b.kemasan,
                b.kelompok_barang,
                b.kategori_barang,
                b.kelompok_dagang,
                COALESCE(p.id_pricelist, 0) AS id_pricelist,
                COALESCE(NULLIF(p.volume_per_box, 0), b.isi, 0) AS volume_per_box,
                COALESCE(NULLIF(p.ukuran_kemasan, ''), CASE WHEN COALESCE(b.kemasan, 0) > 0 THEN CONCAT(TRIM(TRAILING '.00' FROM CAST(b.kemasan AS CHAR)), ' ', COALESCE(b.satuan, '')) ELSE b.satuan END) AS ukuran_kemasan,
                COALESCE(p.hpp_lama, 0) AS hpp_lama,
                COALESCE(p.hpp_baru, 0) AS hpp_baru,
                COALESCE(p.hpp_prog, 0) AS hpp_prog,
                COALESCE(NULLIF(p.hpp_avg_lpb, 0), h.hpp_avg_dpp, 0) AS hpp_avg_lpb,
                COALESCE(p.hpp_aktif, 0) AS hpp_aktif,
                COALESCE(p.tgl_berlaku_text, '') AS tgl_berlaku_text,
                COALESCE(p.keterangan, '') AS keterangan,
                COALESCE(p.harga_partai, 0) AS harga_partai,
                COALESCE(p.harga_r1, 0) AS harga_r1,
                COALESCE(p.harga_r2, 0) AS harga_r2,
                COALESCE(p.sales_value_pct, 0) AS sales_value_pct,
                COALESCE(p.sales_value_rp, 0) AS sales_value_rp,
                COALESCE(p.prog1_pct, 0) AS prog1_pct,
                COALESCE(p.prog1_rp, 0) AS prog1_rp,
                COALESCE(p.prog2_rp, 0) AS prog2_rp,
                COALESCE(p.net_price, 0) AS net_price,
                COALESCE(p.laba_rugi_rp, 0) AS laba_rugi_rp,
                COALESCE(p.laba_rugi_pct, 0) AS laba_rugi_pct,
                COALESCE(p.kategori_margin, '0') AS kategori_margin,
                COALESCE(p.flag_promo, '0') AS flag_promo,
                COALESCE(p.excel_sheet_source, '') AS excel_sheet_source,
                p.updated_by,
                p.updated_at
            FROM tbpo_barang b
            {$supSubquery}
            LEFT JOIN tb_pricelist_barang p ON p.kd_barang = b.kode_barang
            LEFT JOIN tb_barang_hpp_average h ON h.kd_barang = b.kode_barang
            {$where}
            ORDER BY (COALESCE(p.harga_r1, 0) > 0 OR COALESCE(p.harga_r2, 0) > 0 OR COALESCE(p.harga_partai, 0) > 0) DESC, {$orderCol} {$orderDirSafe}
            LIMIT ? OFFSET ?
        ";

        $queryParams = array_merge($params, [(int)$limit, (int)$offset]);
        $rows = $this->db->query($sqlRows, $queryParams)->result_array();

        return [
            'rows' => $rows,
            'total_all' => $totalAll,
            'total_filtered' => $totalFiltered,
        ];
    }

    /**
     * Menyimpan / memperbarui data pricelist satu barang (dari Modal Calculator Admin atau Mapping Excel)
     * sekaligus mencatat audit log ke tb_pricelist_barang_history.
     *
     * @param string $kdBarang
     * @param array $payloadInput
     * @param string $user
     * @param string $reason
     * @return array
     */
    public function save_pricelist_item($kdBarang, array $payloadInput, $user = 'admin', $reason = 'Manual Update Admin')
    {
        $this->ensure_schema();
        $kdBarang = trim((string)$kdBarang);
        if ($kdBarang === '') {
            return ['success' => false, 'message' => 'Kode barang wajib diisi.'];
        }

        $barang = $this->db->where('kode_barang', $kdBarang)->get('tbpo_barang')->row_array();
        if (!$barang) {
            return ['success' => false, 'message' => 'Kode barang tidak ditemukan di Master Barang ERP (tbpo_barang).'];
        }

        $existing = $this->db->where('kd_barang', $kdBarang)->get('tb_pricelist_barang')->row_array();
        $hppAvgRow = $this->db->where('kd_barang', $kdBarang)->get('tb_barang_hpp_average')->row_array();
        $hppAvgLpb = isset($payloadInput['hpp_avg_lpb'])
            ? (float)$payloadInput['hpp_avg_lpb']
            : (float)($hppAvgRow['hpp_avg_dpp'] ?? ($existing['hpp_avg_lpb'] ?? 0));

        $calcInput = [
            'hpp_lama' => $payloadInput['hpp_lama'] ?? ($existing['hpp_lama'] ?? 0),
            'hpp_baru' => $payloadInput['hpp_baru'] ?? ($existing['hpp_baru'] ?? 0),
            'hpp_prog' => $payloadInput['hpp_prog'] ?? ($existing['hpp_prog'] ?? 0),
            'hpp_avg_lpb' => $hppAvgLpb,
            'harga_partai' => $payloadInput['harga_partai'] ?? ($existing['harga_partai'] ?? 0),
            'harga_r1' => $payloadInput['harga_r1'] ?? ($existing['harga_r1'] ?? 0),
            'harga_r2' => $payloadInput['harga_r2'] ?? ($existing['harga_r2'] ?? 0),
            'sales_value_pct' => $payloadInput['sales_value_pct'] ?? ($existing['sales_value_pct'] ?? 0),
            'sales_value_rp' => $payloadInput['sales_value_rp'] ?? ($existing['sales_value_rp'] ?? 0),
            'prog1_pct' => $payloadInput['prog1_pct'] ?? ($existing['prog1_pct'] ?? 0),
            'prog1_rp' => $payloadInput['prog1_rp'] ?? ($existing['prog1_rp'] ?? 0),
            'prog2_rp' => $payloadInput['prog2_rp'] ?? ($existing['prog2_rp'] ?? 0),
        ];

        $metrics = $this->compute_pricing_metrics($calcInput);

        $volumePerBox = isset($payloadInput['volume_per_box']) && (float)$payloadInput['volume_per_box'] > 0
            ? (float)$payloadInput['volume_per_box']
            : (float)($existing['volume_per_box'] ?? $barang['isi'] ?? 0);

        $ukuranKemasan = isset($payloadInput['ukuran_kemasan']) && trim((string)$payloadInput['ukuran_kemasan']) !== ''
            ? trim((string)$payloadInput['ukuran_kemasan'])
            : ($existing['ukuran_kemasan'] ?? ($barang['kemasan'] > 0 ? rtrim(rtrim((string)$barang['kemasan'], '0'), '.') . ' ' . $barang['satuan'] : $barang['satuan']));

        $dataRow = [
            'kd_barang' => $kdBarang,
            'kd_suplier' => $barang['kd_suplier'] ?? null,
            'nama_barang' => $barang['nama_barang'] ?? $kdBarang,
            'bahan_aktif' => trim((string)($payloadInput['bahan_aktif'] ?? ($barang['bhn_aktif'] ?: ($existing['bahan_aktif'] ?? '')))),
            'satuan' => $barang['satuan'] ?? 'Pcs',
            'volume_per_box' => number_format($volumePerBox, 2, '.', ''),
            'ukuran_kemasan' => $ukuranKemasan,
            'hpp_lama' => number_format((float)$calcInput['hpp_lama'], 2, '.', ''),
            'hpp_baru' => number_format((float)$calcInput['hpp_baru'], 2, '.', ''),
            'hpp_prog' => number_format((float)$calcInput['hpp_prog'], 2, '.', ''),
            'hpp_avg_lpb' => number_format($hppAvgLpb, 2, '.', ''),
            'hpp_aktif' => number_format($metrics['hpp_aktif'], 2, '.', ''),
            'tgl_berlaku_text' => trim((string)($payloadInput['tgl_berlaku_text'] ?? ($existing['tgl_berlaku_text'] ?? ''))),
            'keterangan' => trim((string)($payloadInput['keterangan'] ?? ($existing['keterangan'] ?? ''))),
            'harga_partai' => number_format((float)$calcInput['harga_partai'], 2, '.', ''),
            'harga_r1' => number_format((float)$calcInput['harga_r1'], 2, '.', ''),
            'harga_r2' => number_format((float)$calcInput['harga_r2'], 2, '.', ''),
            'sales_value_pct' => number_format((float)$calcInput['sales_value_pct'], 4, '.', ''),
            'sales_value_rp' => number_format($metrics['sales_value_rp'], 2, '.', ''),
            'prog1_pct' => number_format((float)$calcInput['prog1_pct'], 4, '.', ''),
            'prog1_rp' => number_format($metrics['prog1_rp'], 2, '.', ''),
            'prog2_rp' => number_format((float)$calcInput['prog2_rp'], 2, '.', ''),
            'net_price' => number_format($metrics['net_price'], 2, '.', ''),
            'laba_rugi_rp' => number_format($metrics['laba_rugi_rp'], 2, '.', ''),
            'laba_rugi_pct' => number_format($metrics['laba_rugi_pct'], 2, '.', ''),
            'kategori_margin' => $metrics['kategori_margin'],
            'flag_promo' => $metrics['flag_promo'],
            'excel_sheet_source' => $payloadInput['excel_sheet_source'] ?? ($existing['excel_sheet_source'] ?? null),
            'excel_staging_id' => $payloadInput['excel_staging_id'] ?? ($existing['excel_staging_id'] ?? null),
            'status' => 'ACTIVE',
            'updated_by' => $user,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($existing) {
            $idPricelist = (int)$existing['id_pricelist'];
            $this->db->where('id_pricelist', $idPricelist)->update('tb_pricelist_barang', $dataRow);
        } else {
            $this->db->insert('tb_pricelist_barang', $dataRow);
            $idPricelist = (int)$this->db->insert_id();
        }

        // Catat audit log perubahan harga
        $this->db->insert('tb_pricelist_barang_history', [
            'id_pricelist' => $idPricelist,
            'kd_barang' => $kdBarang,
            'hpp_lama_before' => (float)($existing['hpp_lama'] ?? 0),
            'hpp_baru_before' => (float)($existing['hpp_baru'] ?? 0),
            'hpp_baru_after' => (float)$calcInput['hpp_baru'],
            'harga_r1_before' => (float)($existing['harga_r1'] ?? 0),
            'harga_r1_after' => (float)$calcInput['harga_r1'],
            'harga_r2_before' => (float)($existing['harga_r2'] ?? 0),
            'harga_r2_after' => (float)$calcInput['harga_r2'],
            'net_price_after' => $metrics['net_price'],
            'laba_rugi_pct_after' => $metrics['laba_rugi_pct'],
            'kategori_margin_after' => $metrics['kategori_margin'],
            'alasan_perubahan' => $reason,
            'changed_by' => $user,
            'changed_at' => date('Y-m-d H:i:s'),
        ]);

        return [
            'success' => true,
            'message' => 'Pricelist barang berhasil disimpan dan dikalkulasi.',
            'data' => array_merge($dataRow, ['id_pricelist' => $idPricelist]),
        ];
    }

    /**
     * Menghitung ulang Moving Weighted Average Beli dari LPB untuk satu barang
     * dan memperbarui hpp_avg_lpb pada tb_pricelist_barang.
     *
     * @param string $kdBarang
     * @param string $user
     * @return array
     */
    public function recalculate_hpp_average($kdBarang, $user = 'SYSTEM')
    {
        $this->ensure_schema();
        $kdBarang = trim((string)$kdBarang);
        if ($kdBarang === '') {
            return ['success' => false, 'message' => 'Kode barang kosong.'];
        }

        $sqlLPB = "SELECT
                    SUM(COALESCE(d.qty_diterima, 0)) AS total_qty,
                    SUM(
                        COALESCE(
                            NULLIF(d.dpp, 0),
                            d.qty_diterima * COALESCE(NULLIF(d.harga_satuan, 0), 0),
                            0
                        )
                    ) AS total_nilai_dpp,
                    MAX(l.id_lpb) AS last_lpb_id,
                    MAX(COALESCE(l.tanggal_invoice, l.tgl_sj, l.input_at)) AS last_lpb_date
                FROM tb_lpb_detail d
                INNER JOIN tb_lpb l ON l.id_lpb = d.id_lpb
                WHERE d.kd_barang = ?
                  AND COALESCE(l.status_lpb, 1) != 0";

        $rowLPB = $this->db->query($sqlLPB, [$kdBarang])->row_array();

        $rowAdj = ['total_adj_dpp' => 0];
        if ($this->db->table_exists('tb_lpb_price_adjustment_detail')) {
            $rowAdj = $this->db->query(
                "SELECT SUM(total_benar - total_salah) AS total_adj_dpp FROM tb_lpb_price_adjustment_detail WHERE kd_barang = ?",
                [$kdBarang]
            )->row_array();
        }

        $totalQty = (float)($rowLPB['total_qty'] ?? 0);
        $totalNilaiDpp = (float)($rowLPB['total_nilai_dpp'] ?? 0) + (float)($rowAdj['total_adj_dpp'] ?? 0);

        if ($totalQty > 0 && $totalNilaiDpp > 0) {
            $hppAvgDpp = $totalNilaiDpp / $totalQty;
        } else {
            $poRow = $this->db->query(
                "SELECT harga_satuan_exclude, harga_satuan_kecil_exclude FROM tbpo_detail_po WHERE kd_barang = ? ORDER BY id_detail_po DESC LIMIT 1",
                [$kdBarang]
            )->row_array();
            $hppAvgDpp = (float)($poRow['harga_satuan_kecil_exclude'] ?? $poRow['harga_satuan_exclude'] ?? 0);
        }

        $hppAvgIncPpn = $hppAvgDpp * 1.11;

        $existingHpp = $this->db->where('kd_barang', $kdBarang)->get('tb_barang_hpp_average')->row_array();
        $payloadHpp = [
            'kd_barang' => $kdBarang,
            'total_qty_lpb' => $totalQty,
            'total_nilai_lpb' => $totalNilaiDpp,
            'hpp_avg_dpp' => number_format($hppAvgDpp, 4, '.', ''),
            'hpp_avg_inc_ppn' => number_format($hppAvgIncPpn, 4, '.', ''),
            'last_lpb_id' => (int)($rowLPB['last_lpb_id'] ?? 0) ?: null,
            'last_lpb_date' => !empty($rowLPB['last_lpb_date']) ? date('Y-m-d', strtotime($rowLPB['last_lpb_date'])) : null,
            'last_updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($existingHpp) {
            $this->db->where('kd_barang', $kdBarang)->update('tb_barang_hpp_average', $payloadHpp);
        } else {
            $this->db->insert('tb_barang_hpp_average', $payloadHpp);
        }

        // Jika sudah ada di tb_pricelist_barang, perbarui hpp_avg_lpb & hitung ulang metrik
        $existingPl = $this->db->where('kd_barang', $kdBarang)->get('tb_pricelist_barang')->row_array();
        if ($existingPl) {
            $this->save_pricelist_item($kdBarang, ['hpp_avg_lpb' => $hppAvgDpp], $user, 'Sinkronisasi HPP Average LPB/PO');
        }

        return [
            'success' => true,
            'kd_barang' => $kdBarang,
            'hpp_avg_dpp' => $hppAvgDpp,
        ];
    }

    /**
     * Menghitung ulang seluruh barang yang ada di LPB dan PO.
     *
     * @param string $user
     * @return array
     */
    public function recalculate_all_items($user = 'SYSTEM')
    {
        $this->ensure_schema();
        $items = $this->db->query("
            SELECT DISTINCT kd_barang FROM (
                SELECT kd_barang FROM tb_lpb_detail WHERE COALESCE(kd_barang, '') != ''
                UNION
                SELECT kd_barang FROM tbpo_detail_po WHERE COALESCE(kd_barang, '') != ''
            ) t
        ")->result_array();

        $processed = 0;
        foreach ($items as $row) {
            $this->recalculate_hpp_average($row['kd_barang'], $user);
            $processed++;
        }

        return ['success' => true, 'processed_count' => $processed];
    }

    /**
     * Mengambil data DataTables server-side untuk Tab Rekonsiliasi & Mapping Excel.
     *
     * @param array $filters
     * @param int $limit
     * @param int $offset
     * @return array
     */
    public function get_staging_rows(array $filters, $limit = 25, $offset = 0)
    {
        $this->ensure_schema();

        $where = "WHERE 1=1";
        $params = [];

        $sheetName = trim((string)($filters['sheet_name'] ?? ''));
        $matchStatus = trim((string)($filters['match_status'] ?? ''));
        $search = trim((string)($filters['search'] ?? ''));

        if ($sheetName !== '') {
            $where .= " AND st.sheet_name = ?";
            $params[] = $sheetName;
        }
        if ($matchStatus !== '' && in_array($matchStatus, ['MATCHED', 'SUGGESTED', 'UNMATCHED'], true)) {
            $where .= " AND st.match_status = ?";
            $params[] = $matchStatus;
        }
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where .= " AND (st.raw_nama_barang LIKE ? OR st.raw_bahan_aktif LIKE ? OR st.sheet_name LIKE ? OR st.matched_kd_barang LIKE ? OR b.nama_barang LIKE ?)";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $totalAll = (int)($this->db->query("SELECT COUNT(*) AS total FROM tb_pricelist_excel_staging")->row_array()['total'] ?? 0);
        $totalFiltered = (int)($this->db->query(
            "SELECT COUNT(*) AS total FROM tb_pricelist_excel_staging st LEFT JOIN tbpo_barang b ON b.kode_barang = st.matched_kd_barang {$where}",
            $params
        )->row_array()['total'] ?? 0);

        $sql = "
            SELECT
                st.*,
                b.nama_barang AS erp_nama_barang,
                b.kd_suplier AS erp_kd_suplier,
                b.satuan AS erp_satuan,
                b.isi AS erp_isi,
                b.kemasan AS erp_kemasan,
                COALESCE(NULLIF(TRIM(s.nama_suplier), ''), b.kd_suplier, '') AS erp_nama_suplier
            FROM tb_pricelist_excel_staging st
            LEFT JOIN tbpo_barang b ON b.kode_barang = st.matched_kd_barang
            LEFT JOIN tbpo_suplier s ON s.kd_suplier = b.kd_suplier
            {$where}
            ORDER BY FIELD(st.match_status, 'SUGGESTED', 'UNMATCHED', 'MATCHED'), st.sheet_name ASC, st.row_number ASC
            LIMIT ? OFFSET ?
        ";

        $queryParams = array_merge($params, [(int)$limit, (int)$offset]);
        $rows = $this->db->query($sql, $queryParams)->result_array();

        return [
            'rows' => $rows,
            'total_all' => $totalAll,
            'total_filtered' => $totalFiltered,
        ];
    }

    /**
     * Menautkan satu baris staging Excel ke kode_barang ERP dan menerapkan harganya
     * langsung ke tb_pricelist_barang.
     *
     * @param int $idStaging
     * @param string $kdBarang
     * @param string $user
     * @return array
     */
    public function apply_staging_mapping($idStaging, $kdBarang, $user = 'admin')
    {
        $this->ensure_schema();
        $idStaging = (int)$idStaging;
        $kdBarang = trim((string)$kdBarang);

        $staging = $this->db->where('id_staging', $idStaging)->get('tb_pricelist_excel_staging')->row_array();
        if (!$staging) {
            return ['success' => false, 'message' => 'Data staging Excel tidak ditemukan.'];
        }

        $barang = $this->db->where('kode_barang', $kdBarang)->get('tbpo_barang')->row_array();
        if (!$barang) {
            return ['success' => false, 'message' => 'Kode barang ERP tidak ditemukan.'];
        }

        $payload = [
            'bahan_aktif' => $staging['raw_bahan_aktif'],
            'volume_per_box' => $staging['volume_per_box'],
            'ukuran_kemasan' => $staging['ukuran_kemasan'],
            'hpp_lama' => $staging['hpp_lama'],
            'hpp_baru' => $staging['hpp_baru'],
            'hpp_prog' => $staging['hpp_prog'],
            'tgl_berlaku_text' => $staging['tgl_berlaku_text'],
            'keterangan' => $staging['keterangan'],
            'harga_partai' => $staging['harga_partai'],
            'harga_r1' => $staging['harga_r1'],
            'harga_r2' => $staging['harga_r2'],
            'sales_value_pct' => $staging['sales_value_pct'],
            'sales_value_rp' => $staging['sales_value_rp'],
            'prog1_pct' => $staging['prog1_pct'],
            'prog1_rp' => $staging['prog1_rp'],
            'prog2_rp' => $staging['prog2_rp'],
            'excel_sheet_source' => $staging['sheet_name'],
            'excel_staging_id' => $idStaging,
        ];

        $reason = 'Mapping & Impor Excel (Sheet: ' . $staging['sheet_name'] . ', Baris: ' . $staging['row_number'] . ')';
        $saveRes = $this->save_pricelist_item($kdBarang, $payload, $user, $reason);
        if (empty($saveRes['success'])) {
            return $saveRes;
        }

        $this->db->where('id_staging', $idStaging)->update('tb_pricelist_excel_staging', [
            'matched_kd_barang' => $kdBarang,
            'matched_kd_suplier' => $barang['kd_suplier'] ?? null,
            'match_score' => 100.00,
            'match_status' => 'MATCHED',
            'is_applied' => 1,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return [
            'success' => true,
            'message' => 'Baris Excel berhasil ditautkan ke ' . $kdBarang . ' dan harga diterapkan.',
        ];
    }

    /**
     * Menyetujui dan menerapkan semua baris staging berstatus SUGGESTED secara massal.
     *
     * @param string $sheetName
     * @param string $user
     * @return array
     */
    public function apply_all_suggested($sheetName = '', $user = 'admin')
    {
        $this->ensure_schema();
        $this->db->where('match_status', 'SUGGESTED');
        $this->db->where("COALESCE(matched_kd_barang, '') !=", '', false);
        if (trim($sheetName) !== '') {
            $this->db->where('sheet_name', trim($sheetName));
        }
        $rows = $this->db->get('tb_pricelist_excel_staging')->result_array();

        $applied = 0;
        foreach ($rows as $row) {
            $res = $this->apply_staging_mapping((int)$row['id_staging'], $row['matched_kd_barang'], $user);
            if (!empty($res['success'])) {
                $applied++;
            }
        }

        return ['success' => true, 'applied_count' => $applied];
    }

    /**
     * Pencarian Master Barang ERP untuk Select2 AJAX di Tab Rekonsiliasi.
     *
     * @param string $term
     * @param string $kdSuplier
     * @return array
     */
    public function search_master_barang($term = '', $kdSuplier = '')
    {
        $term = trim((string)$term);
        $where = "WHERE b.is_active = 'T'";
        $params = [];

        if ($kdSuplier !== '') {
            $where .= " AND b.kd_suplier = ?";
            $params[] = $kdSuplier;
        }
        if ($term !== '') {
            $like = '%' . $term . '%';
            $where .= " AND (b.kode_barang LIKE ? OR b.nama_barang LIKE ? OR b.bhn_aktif LIKE ?)";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql = "
            SELECT b.kode_barang, b.nama_barang, b.kd_suplier, b.satuan, b.isi, b.kemasan,
                   COALESCE(NULLIF(TRIM(s.nama_suplier), ''), b.kd_suplier, '') AS nama_suplier
            FROM tbpo_barang b
            LEFT JOIN tbpo_suplier s ON s.kd_suplier = b.kd_suplier
            {$where}
            ORDER BY b.nama_barang ASC
            LIMIT 40
        ";

        return $this->db->query($sql, $params)->result_array();
    }

    /**
     * Mengambil data lengkap untuk cetak katalog atau ekspor CSV.
     *
     * @param array $filters
     * @return array
     */
    public function get_export_catalog_rows(array $filters)
    {
        $res = $this->get_pricelist_rows($filters, 5000, 0, 1, 'asc');
        return $res['rows'];
    }
}
