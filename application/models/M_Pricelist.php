<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * M_Pricelist Model — Modul Pricelist Barang Terpadu
 *
 * Mengelola:
 * 1. Skema 5 tabel utama pricelist terpadu + 3 tabel kalkulasi HPP Average LPB
 * 2. Parser Excel (.xlsx) native PHP (ZipArchive + SimpleXMLElement) untuk
 *    file db/Pricelist New sekali 1 ( Bram ).xlsx (Sheet UTAMA, MULSA, PRODUK_ABC)
 * 3. Struktur Tier QTY dinamis (tb_pricelist_qty_headers & tb_pricelist_qty_values)
 * 4. Parsing harga nominal, satuan basis (PCS/BOX/ROLL/KG/LTR), berat roll Kg,
 *    catatan promo, dan konversi Excel serial date
 * 5. Sinkronisasi dua arah dengan Master Barang (tbpo_barang)
 * 6. Audit trail perubahan harga (tb_pricelist_change_logs)
 * 7. Konfigurasi View & Hak Akses Dinamis (GLOBAL, ROLE, USER) + Server-side filtering
 */
class M_Pricelist extends CI_Model
{
    /**
     * Penanda agar ensure_schema hanya dieksekusi sekali per siklus request.
     *
     * @var bool
     */
    private $schemaEnsured = false;

    /**
     * Daftar konstanta tab, kolom, dan aksi standar untuk konfigurasi view.
     */
    const ALL_TABS = ['UTAMA', 'MULSA', 'PRODUK_ABC', 'HPP_LPB'];
    const ALL_COLUMNS = [
        'kode_barang', 'deskripsi', 'kategori', 'suplier', 'hpp_lpb',
        'harga_r1', 'harga_r2', 'harga_program', 'tier_qty',
        'keterangan', 'tgl_info', 'asal_info'
    ];
    const ALL_ACTIONS = [
        'inline_edit', 'modal_edit', 'add_item', 'manage_tier_headers',
        'import_excel', 'export_excel', 'view_history', 'sync_master', 'recalculate_hpp'
    ];

    public function __construct()
    {
        parent::__construct();
        $this->ensure_schema();
    }

    /**
     * Memastikan seluruh tabel pendukung Modul Pricelist Terpadu tersedia di database
     * dengan collation utf8mb4_general_ci agar kompatibel saat JOIN dengan tbpo_barang.
     */
    public function ensure_schema()
    {
        if ($this->schemaEnsured) {
            return;
        }
        $this->schemaEnsured = true;

        // 1. Tabel Item Pricelist Lintas Sheet (UTAMA, MULSA, PRODUK_ABC)
        $this->db->query("CREATE TABLE IF NOT EXISTS `tb_pricelist_sheet_items` (
            `id_item` INT(11) NOT NULL AUTO_INCREMENT,
            `sheet_type` ENUM('UTAMA', 'MULSA', 'PRODUK_ABC') NOT NULL DEFAULT 'UTAMA',
            `sub_group_periode` VARCHAR(150) DEFAULT NULL,
            `row_order` INT(11) NOT NULL DEFAULT 0,
            `kode_barang` VARCHAR(50) DEFAULT NULL,
            `is_master_linked` TINYINT(1) NOT NULL DEFAULT 0,
            `deskripsi` VARCHAR(255) NOT NULL,
            `kategori` VARCHAR(20) DEFAULT NULL,
            `suplier` VARCHAR(255) DEFAULT NULL,
            `kd_suplier` VARCHAR(50) DEFAULT NULL,
            `satuan_basis` VARCHAR(20) NOT NULL DEFAULT 'PCS',
            `berat_roll_kg` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            `harga_r1_raw` VARCHAR(255) DEFAULT NULL,
            `harga_r1_nominal` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `harga_r1_catatan` TEXT DEFAULT NULL,
            `harga_r2_raw` VARCHAR(255) DEFAULT NULL,
            `harga_r2_nominal` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `harga_r2_catatan` TEXT DEFAULT NULL,
            `harga_program_raw` VARCHAR(255) DEFAULT NULL,
            `harga_program_nominal` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `harga_program_catatan` TEXT DEFAULT NULL,
            `catatan_promo` TEXT DEFAULT NULL,
            `keterangan` TEXT DEFAULT NULL,
            `tgl_info_date` DATE DEFAULT NULL,
            `tgl_info_text` VARCHAR(255) DEFAULT NULL,
            `asal_info` TEXT DEFAULT NULL,
            `status_kode_catatan` VARCHAR(100) DEFAULT NULL,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `updated_by` VARCHAR(100) DEFAULT NULL,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id_item`),
            KEY `idx_sheet_type` (`sheet_type`),
            KEY `idx_kode_barang` (`kode_barang`),
            KEY `idx_master_linked` (`is_master_linked`),
            KEY `idx_kategori` (`kategori`),
            KEY `idx_sub_group` (`sub_group_periode`),
            KEY `idx_row_order` (`sheet_type`, `row_order`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // 2. Tabel Header Rentang Tier QTY Dinamis
        $this->db->query("CREATE TABLE IF NOT EXISTS `tb_pricelist_qty_headers` (
            `id_header` INT(11) NOT NULL AUTO_INCREMENT,
            `sheet_type` ENUM('UTAMA', 'MULSA', 'PRODUK_ABC') NOT NULL DEFAULT 'UTAMA',
            `excel_col_key` VARCHAR(15) DEFAULT NULL,
            `header_label` VARCHAR(100) NOT NULL,
            `sort_order` INT(11) NOT NULL DEFAULT 1,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_by` VARCHAR(100) DEFAULT NULL,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id_header`),
            KEY `idx_sheet_active_sort` (`sheet_type`, `is_active`, `sort_order`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // 3. Tabel Nilai Harga Tier QTY per Item & Header
        $this->db->query("CREATE TABLE IF NOT EXISTS `tb_pricelist_qty_values` (
            `id_value` INT(11) NOT NULL AUTO_INCREMENT,
            `id_item` INT(11) NOT NULL,
            `id_header` INT(11) NOT NULL,
            `raw_value` VARCHAR(255) DEFAULT NULL,
            `harga_nominal` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            `satuan_basis` VARCHAR(20) NOT NULL DEFAULT 'BOX',
            `catatan_promo` TEXT DEFAULT NULL,
            `updated_by` VARCHAR(100) DEFAULT NULL,
            `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id_value`),
            UNIQUE KEY `uk_item_header` (`id_item`, `id_header`),
            KEY `idx_header` (`id_header`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // 4. Tabel Audit Trail & Log Perubahan Harga
        $this->db->query("CREATE TABLE IF NOT EXISTS `tb_pricelist_change_logs` (
            `id_log` INT(11) NOT NULL AUTO_INCREMENT,
            `id_item` INT(11) NOT NULL DEFAULT 0,
            `sheet_type` VARCHAR(30) NOT NULL DEFAULT 'UTAMA',
            `kode_barang` VARCHAR(50) DEFAULT NULL,
            `deskripsi` VARCHAR(255) DEFAULT NULL,
            `field_name` VARCHAR(100) NOT NULL,
            `old_value` TEXT DEFAULT NULL,
            `new_value` TEXT DEFAULT NULL,
            `tgl_info` VARCHAR(150) DEFAULT NULL,
            `asal_info` TEXT DEFAULT NULL,
            `changed_by` VARCHAR(100) DEFAULT NULL,
            `changed_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id_log`),
            KEY `idx_id_item` (`id_item`),
            KEY `idx_kode_barang` (`kode_barang`),
            KEY `idx_changed_at` (`changed_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // 5. Tabel Konfigurasi View & Hak Akses Dinamis (GLOBAL, ROLE, USER)
        $this->db->query("CREATE TABLE IF NOT EXISTS `tb_pricelist_view_config` (
            `id_config` INT(11) NOT NULL AUTO_INCREMENT,
            `target_type` ENUM('GLOBAL', 'ROLE', 'USER') NOT NULL DEFAULT 'GLOBAL',
            `target_value` VARCHAR(150) NOT NULL DEFAULT 'DEFAULT',
            `allow_access` TINYINT(1) NOT NULL DEFAULT 0,
            `allowed_tabs_json` TEXT DEFAULT NULL,
            `allowed_columns_json` TEXT DEFAULT NULL,
            `allowed_actions_json` TEXT DEFAULT NULL,
            `default_display_mode` ENUM('BADGE', 'SPREADSHEET') NOT NULL DEFAULT 'BADGE',
            `updated_by` VARCHAR(100) DEFAULT NULL,
            `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id_config`),
            UNIQUE KEY `uk_target` (`target_type`, `target_value`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // 6. Tabel Pendukung HPP Average LPB (Tab 4 HPP_LPB & Indikator Margin)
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

        $this->db->query("CREATE TABLE IF NOT EXISTS `tb_pricelist_barang` (
            `id_pricelist` INT(11) NOT NULL AUTO_INCREMENT,
            `kd_barang` VARCHAR(50) NULL DEFAULT NULL,
            `kd_suplier` VARCHAR(50) DEFAULT NULL,
            `nama_barang` VARCHAR(255) NOT NULL,
            `satuan` VARCHAR(50) NOT NULL DEFAULT 'Pcs',
            `hpp_avg_base` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
            `margin_persen` DECIMAL(7,2) NOT NULL DEFAULT 20.00,
            `margin_nominal` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
            `harga_jual_dpp` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
            `ppn_persen` DECIMAL(5,2) NOT NULL DEFAULT 11.00,
            `ppn_nominal` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
            `harga_jual_inc_ppn` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
            `harga_minimum_jual` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
            `tier_customer` VARCHAR(50) NOT NULL DEFAULT 'REGULAR',
            `status` ENUM('ACTIVE', 'INACTIVE') NOT NULL DEFAULT 'ACTIVE',
            `updated_by` VARCHAR(100) DEFAULT NULL,
            `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id_pricelist`),
            KEY `idx_kd_barang` (`kd_barang`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // Pastikan kolom-kolom kalkulasi HPP LPB pada tb_pricelist_barang tersedia
        if (!$this->db->field_exists('hpp_avg_base', 'tb_pricelist_barang')) {
            $this->db->query("ALTER TABLE `tb_pricelist_barang`
                ADD COLUMN `hpp_avg_base` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
                ADD COLUMN `margin_persen` DECIMAL(7,2) NOT NULL DEFAULT 20.00,
                ADD COLUMN `margin_nominal` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
                ADD COLUMN `harga_jual_dpp` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
                ADD COLUMN `ppn_persen` DECIMAL(5,2) NOT NULL DEFAULT 11.00,
                ADD COLUMN `ppn_nominal` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
                ADD COLUMN `harga_jual_inc_ppn` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
                ADD COLUMN `harga_minimum_jual` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
                ADD COLUMN `tier_customer` VARCHAR(50) NOT NULL DEFAULT 'REGULAR'");
        }

        $this->db->query("CREATE TABLE IF NOT EXISTS `tb_pricelist_barang_history` (
            `id_history` INT(11) NOT NULL AUTO_INCREMENT,
            `id_pricelist` INT(11) NOT NULL DEFAULT 0,
            `kd_barang` VARCHAR(50) NOT NULL DEFAULT '',
            `hpp_avg_lama` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
            `hpp_avg_baru` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
            `harga_jual_lama` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
            `harga_jual_baru` DECIMAL(18,4) NOT NULL DEFAULT 0.0000,
            `alasan_perubahan` TEXT DEFAULT NULL,
            `changed_by` VARCHAR(100) DEFAULT NULL,
            `changed_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id_history`),
            KEY `idx_kd_barang` (`kd_barang`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // Pastikan record GLOBAL DEFAULT di tb_pricelist_view_config tersedia (default allow_access = 0)
        $globalCfg = $this->db->where('target_type', 'GLOBAL')->where('target_value', 'DEFAULT')->get('tb_pricelist_view_config')->row_array();
        if (!$globalCfg) {
            $this->db->insert('tb_pricelist_view_config', [
                'target_type' => 'GLOBAL',
                'target_value' => 'DEFAULT',
                'allow_access' => 0,
                'allowed_tabs_json' => json_encode(['UTAMA', 'MULSA', 'PRODUK_ABC']),
                'allowed_columns_json' => json_encode(['kode_barang', 'deskripsi', 'kategori', 'suplier', 'harga_r1', 'harga_r2', 'harga_program', 'tier_qty', 'keterangan', 'tgl_info']),
                'allowed_actions_json' => json_encode(['export_excel']),
                'default_display_mode' => 'BADGE',
                'updated_by' => 'SYSTEM',
            ]);
        }
    }

    /**
     * Menjalankan seeding otomatis dari file Excel acuan apabila tabel masih kosong.
     */
    public function ensure_seeded()
    {
        $this->ensure_schema();
        $cnt = (int)($this->db->query("SELECT COUNT(*) AS c FROM tb_pricelist_sheet_items")->row_array()['c'] ?? 0);
        if ($cnt === 0) {
            $defaultExcel = FCPATH . 'db/Pricelist New sekali 1 ( Bram ).xlsx';
            if (file_exists($defaultExcel)) {
                $this->import_excel_file($defaultExcel, 'AUTO_SEED');
            }
        }
    }

    // =========================================================================
    // 1. PARSER HARGA, SATUAN BASIS, BERAT ROLL, PROMO & TANGGAL EXCEL
    // =========================================================================

    /**
     * Mengekstrak berat roll dalam Kg dari deskripsi barang (khususnya Mulsa).
     * Contoh: "Mulsa Hanoman 50 cm X 17 kg (Roll)*" -> 17.00
     *
     * @param string $deskripsi
     * @return float
     */
    public function extract_roll_weight_kg($deskripsi)
    {
        $desc = (string)$deskripsi;
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*kg\s*\(?\s*roll\s*\)?/i', $desc, $m)) {
            return (float)str_replace(',', '.', $m[1]);
        }
        if (stripos($desc, 'mulsa') !== false || stripos($desc, 'roll') !== false) {
            if (preg_match('/[x×]\s*(\d+(?:[.,]\d+)?)\s*kg\b/i', $desc, $m)) {
                return (float)str_replace(',', '.', $m[1]);
            }
        }
        return 0.0;
    }

    /**
     * Mendeteksi satuan basis default dari deskripsi produk.
     *
     * @param string $deskripsi
     * @param string $fallback
     * @return string
     */
    public function detect_default_unit($deskripsi, $fallback = 'PCS')
    {
        $d = strtolower((string)$deskripsi);
        if (strpos($d, '(roll)') !== false || strpos($d, 'mulsa') !== false) {
            return 'ROLL';
        }
        if (preg_match('/\b(ltr|liter)\b/', $d)) {
            return 'LTR';
        }
        if (preg_match('/\b(kg)\b/', $d)) {
            return 'KG';
        }
        return $fallback;
    }

    /**
     * Memisahkan nilai sel harga Excel menjadi nominal numerik, satuan basis,
     * berat roll (Kg), dan catatan promo/diskon.
     *
     * Contoh:
     * - "180.500 ( 1 ltr = 1 pcs kaos )" -> nominal: 180500, catatan: "1 ltr = 1 pcs kaos"
     * - "40.000/kg" pada "17 kg (Roll)" -> nominal: 40000, satuan: KG, berat: 17
     * - "135.000, ada harga Program 140.000 ( Mei - Juni 2026 )" -> nominal: 135000, catatan: "ada harga Program 140.000 ( Mei - Juni 2026 )"
     *
     * @param mixed $rawVal
     * @param string $deskripsi
     * @param string $defaultUnit
     * @return array
     */
    public function parse_price_cell($rawVal, $deskripsi = '', $defaultUnit = 'PCS')
    {
        $beratRoll = $this->extract_roll_weight_kg($deskripsi);
        $unit = $this->detect_default_unit($deskripsi, $defaultUnit);

        if ($rawVal === null || $rawVal === '') {
            return [
                'raw' => '',
                'harga_nominal' => 0.00,
                'satuan_basis' => $unit,
                'berat_roll_kg' => $beratRoll,
                'catatan_promo' => '',
            ];
        }

        if (is_int($rawVal) || is_float($rawVal)) {
            $nom = (float)$rawVal;
            return [
                'raw' => (string)$rawVal,
                'harga_nominal' => $nom > 0 ? round($nom, 2) : 0.00,
                'satuan_basis' => $unit,
                'berat_roll_kg' => $beratRoll,
                'catatan_promo' => '',
            ];
        }

        $rawStr = trim((string)$rawVal);
        if ($rawStr === '' || strpos($rawStr, '#') === 0) {
            return [
                'raw' => '',
                'harga_nominal' => 0.00,
                'satuan_basis' => $unit,
                'berat_roll_kg' => $beratRoll,
                'catatan_promo' => '',
            ];
        }

        // Jika murni angka dalam string
        if (is_numeric($rawStr)) {
            $nom = (float)$rawStr;
            return [
                'raw' => $rawStr,
                'harga_nominal' => $nom > 0 ? round($nom, 2) : 0.00,
                'satuan_basis' => $unit,
                'berat_roll_kg' => $beratRoll,
                'catatan_promo' => '',
            ];
        }

        // Deteksi satuan eksplisit seperti "/kg", "/roll", "/box", "/ltr", "/pcs"
        if (preg_match('/\/\s*(kg|roll|box|ltr|pcs)\b/i', $rawStr, $um)) {
            $unit = strtoupper($um[1]);
        }

        $nominal = 0.00;
        $note = '';

        // Pola 1: Angka ribuan di awal diikuti keterangan dalam kurung atau koma atau slash
        // Contoh: "180.500 ( 1 ltr = 1 pcs kaos )" atau "40.000/kg" atau "135.000, ada harga Program..."
        if (preg_match('/^\s*(?:Rp\.?\s*)?(\d{1,3}(?:\.\d{3})+|\d{4,})(.*)$/is', $rawStr, $m)) {
            $numClean = str_replace('.', '', $m[1]);
            $nominal = (float)$numClean;
            $rest = trim($m[2]);
            // Bersihkan "/kg" dari awal sisa catatan
            $rest = preg_replace('/^\/\s*(?:kg|roll|box|ltr|pcs)\b\s*/i', '', $rest);
            $rest = ltrim($rest, " ,;-");
            if (preg_match('/^\(\s*(.*?)\s*\)$/', $rest, $pm)) {
                $rest = trim($pm[1]);
            }
            $note = trim($rest);
        } else {
            // Tidak diawali harga nominal (misal teks "Program" atau "2 Roll = 1 Kaos")
            $note = $rawStr;
        }

        return [
            'raw' => $rawStr,
            'harga_nominal' => round($nominal, 2),
            'satuan_basis' => $unit,
            'berat_roll_kg' => $beratRoll,
            'catatan_promo' => $note,
        ];
    }

    /**
     * Mengonversi nilai tanggal Excel (serial number atau string) menjadi DATE (YYYY-MM-DD)
     * dan teks tanggal asli.
     *
     * @param mixed $rawVal
     * @return array ['date' => string|null, 'text' => string]
     */
    public function parse_excel_date($rawVal)
    {
        if ($rawVal === null || $rawVal === '') {
            return ['date' => null, 'text' => ''];
        }

        $rawStr = trim((string)$rawVal);
        if ($rawStr === '' || strpos($rawStr, '#') === 0) {
            return ['date' => null, 'text' => ''];
        }

        // Jika berupa Excel Serial Date (misal 44566 s/d 55000)
        if (is_numeric($rawStr)) {
            $serial = (float)$rawStr;
            if ($serial >= 25569 && $serial <= 70000) {
                $unix = (int)round(($serial - 25569) * 86400);
                return [
                    'date' => gmdate('Y-m-d', $unix),
                    'text' => gmdate('d/m/Y', $unix),
                ];
            }
        }

        // Jika string YYYY-MM-DD
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $rawStr, $m)) {
            return [
                'date' => "{$m[1]}-{$m[2]}-{$m[3]}",
                'text' => "{$m[3]}/{$m[2]}/{$m[1]}",
            ];
        }

        // Jika string mengandung d/m/yy atau d/m/yyyy (contoh: "4/10/24 (promoadv), 6/5/26 ( promo adv )")
        $extractedDate = null;
        if (preg_match_all('/\b(\d{1,2})\/(\d{1,2})\/(\d{2,4})\b/', $rawStr, $matches, PREG_SET_ORDER)) {
            $lastMatch = end($matches);
            $d = (int)$lastMatch[1];
            $mo = (int)$lastMatch[2];
            $y = (int)$lastMatch[3];
            if ($y < 100) {
                $y += 2000;
            }
            if (checkdate($mo, $d, $y)) {
                $extractedDate = sprintf('%04d-%02d-%02d', $y, $mo, $d);
            }
        }

        return [
            'date' => $extractedDate,
            'text' => $rawStr,
        ];
    }

    // =========================================================================
    // 2. NATIVE PHP XLSX PARSER (ZipArchive + SimpleXMLElement) & IMPORTER
    // =========================================================================

    /**
     * Membaca file .xlsx secara native menggunakan ZipArchive & SimpleXMLElement.
     * Mengembalikan array per nama sheet berisi baris dan kolom (dengan huruf kolom A, B, ..., AI).
     *
     * @param string $filePath
     * @return array
     */
    public function parse_xlsx_native($filePath)
    {
        if (!file_exists($filePath) || !class_exists('ZipArchive') || !class_exists('SimpleXMLElement')) {
            return [];
        }

        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            return [];
        }

        // 1. Baca Shared Strings
        $sharedStrings = [];
        $ssXmlRaw = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXmlRaw !== false) {
            $ssXml = @simplexml_load_string($ssXmlRaw);
            if ($ssXml && isset($ssXml->si)) {
                foreach ($ssXml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string)$si->t;
                    } elseif (isset($si->r)) {
                        $chunks = [];
                        foreach ($si->r as $run) {
                            $chunks[] = (string)$run->t;
                        }
                        $sharedStrings[] = implode('', $chunks);
                    } else {
                        $sharedStrings[] = '';
                    }
                }
            }
        }

        // 2. Baca Relationships workbook.xml.rels
        $relsMap = [];
        $relsRaw = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($relsRaw !== false) {
            $relsXml = @simplexml_load_string($relsRaw);
            if ($relsXml) {
                foreach ($relsXml->Relationship as $rel) {
                    $id = (string)$rel['Id'];
                    $target = (string)$rel['Target'];
                    $target = ltrim($target, '/');
                    if (strpos($target, 'xl/') !== 0) {
                        $target = 'xl/' . $target;
                    }
                    $relsMap[$id] = $target;
                }
            }
        }

        // 3. Baca daftar Sheet di workbook.xml
        $sheetsData = [];
        $wbRaw = $zip->getFromName('xl/workbook.xml');
        if ($wbRaw !== false) {
            $wbXml = @simplexml_load_string($wbRaw);
            if ($wbXml && isset($wbXml->sheets->sheet)) {
                foreach ($wbXml->sheets->sheet as $sh) {
                    $sheetName = (string)$sh['name'];
                    $rAttrs = $sh->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                    $rId = isset($rAttrs['id']) ? (string)$rAttrs['id'] : '';
                    $sheetPath = $relsMap[$rId] ?? '';
                    if ($sheetPath === '') {
                        continue;
                    }

                    $shRaw = $zip->getFromName($sheetPath);
                    if ($shRaw === false) {
                        continue;
                    }

                    $shXml = @simplexml_load_string($shRaw);
                    if (!$shXml || !isset($shXml->sheetData->row)) {
                        continue;
                    }

                    $rows = [];
                    foreach ($shXml->sheetData->row as $rowNode) {
                        $rowNum = (int)$rowNode['r'];
                        $rowCells = [];
                        foreach ($rowNode->c as $cNode) {
                            $cellRef = (string)$cNode['r'];
                            $colLetter = preg_replace('/[0-9]+/', '', $cellRef);
                            // Batasi hanya kolom A..AZ (maks 2 huruf dan <= AZ) agar tidak membaca kolom sampah XFD
                            if (strlen($colLetter) > 2 || (strlen($colLetter) === 2 && $colLetter[0] !== 'A')) {
                                continue;
                            }

                            $type = (string)$cNode['t'];
                            $val = null;
                            if ($type === 's') {
                                $idx = (int)((string)$cNode->v);
                                $val = $sharedStrings[$idx] ?? '';
                            } elseif ($type === 'inlineStr') {
                                $val = isset($cNode->is->t) ? (string)$cNode->is->t : '';
                            } elseif ($type === 'e') {
                                $val = '';
                            } else {
                                $val = isset($cNode->v) ? (string)$cNode->v : '';
                            }

                            if ($val !== null && trim((string)$val) !== '') {
                                $rowCells[$colLetter] = $val;
                            }
                        }
                        if (!empty($rowCells)) {
                            $rows[$rowNum] = $rowCells;
                        }
                    }

                    $sheetsData[$sheetName] = $rows;
                }
            }
        }

        $zip->close();
        return $sheetsData;
    }

    /**
     * Mengimpor seluruh data dari file Excel (.xlsx) ke dalam 3 tab/sheet:
     * UTAMA (Pricelist), MULSA (PL Java Carlos NEW), dan PRODUK_ABC (PL Produk ABC ( SE )),
     * lengkap dengan header Tier QTY dinamis, nilai tier, dan pencocokan tbpo_barang.
     *
     * @param string $filePath
     * @param string $user
     * @return array
     */
    public function import_excel_file($filePath, $user = 'admin')
    {
        $this->ensure_schema();
        $sheets = $this->parse_xlsx_native($filePath);
        if (empty($sheets)) {
            return ['success' => false, 'message' => 'Gagal membaca struktur file Excel (.xlsx).'];
        }

        // Ambil kamus kode_barang aktif/terdaftar di tbpo_barang
        $masterMap = [];
        $mRows = $this->db->query("SELECT kode_barang, kd_suplier FROM tbpo_barang")->result_array();
        foreach ($mRows as $mr) {
            $kb = strtoupper(trim((string)$mr['kode_barang']));
            if ($kb !== '') {
                $masterMap[$kb] = trim((string)$mr['kd_suplier']);
            }
        }

        // Bersihkan data item & nilai tier yang berasal dari impor sebelumnya
        $this->db->query("TRUNCATE TABLE `tb_pricelist_qty_values`");
        $this->db->query("TRUNCATE TABLE `tb_pricelist_sheet_items`");

        $stats = [
            'UTAMA' => 0,
            'MULSA' => 0,
            'PRODUK_ABC' => 0,
            'tier_headers' => 0,
            'tier_values' => 0,
            'master_linked' => 0,
        ];

        // ---------------------------------------------------------------------
        // A. PROSES SHEET 1: "Pricelist" -> UTAMA
        // ---------------------------------------------------------------------
        $sheetUtama = $sheets['Pricelist'] ?? (reset($sheets) ?: []);
        if (!empty($sheetUtama)) {
            // Kolom I..AE pada baris 3 adalah 23 Header Tier QTY
            $utamaTierColLetters = [
                'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U',
                'V', 'W', 'X', 'Y', 'Z', 'AA', 'AB', 'AC', 'AD', 'AE'
            ];
            $row3 = $sheetUtama[3] ?? [];
            $utamaHeaderIdByCol = [];
            $sortIdx = 1;

            foreach ($utamaTierColLetters as $colKey) {
                $lbl = trim((string)($row3[$colKey] ?? ''));
                if ($lbl === '') {
                    continue;
                }
                $idHdr = $this->upsert_tier_header('UTAMA', $colKey, $lbl, $sortIdx++, $user);
                $utamaHeaderIdByCol[$colKey] = $idHdr;
                $stats['tier_headers']++;
            }

            foreach ($sheetUtama as $rNum => $cells) {
                if ($rNum < 4) {
                    continue;
                }
                $kode = strtoupper(trim((string)($cells['B'] ?? '')));
                $desc = trim((string)($cells['C'] ?? ''));
                $kat = strtoupper(trim((string)($cells['D'] ?? '')));
                $sup = trim((string)($cells['E'] ?? ''));

                if ($kode === '' && $desc === '') {
                    continue;
                }

                $isLinked = ($kode !== '' && isset($masterMap[$kode])) ? 1 : 0;
                $kdSuplier = $isLinked ? ($masterMap[$kode] ?: null) : null;
                if ($isLinked) {
                    $stats['master_linked']++;
                }

                $pR1 = $this->parse_price_cell($cells['F'] ?? null, $desc, 'PCS');
                $pR2 = $this->parse_price_cell($cells['G'] ?? null, $desc, 'PCS');
                $pProg = $this->parse_price_cell($cells['H'] ?? null, $desc, 'PCS');

                $ket = trim((string)($cells['AF'] ?? '') . ' ' . (string)($cells['AG'] ?? ''));
                $tglParsed = $this->parse_excel_date($cells['AH'] ?? null);
                $asalInfo = trim((string)($cells['AI'] ?? ''));

                $promoNotes = array_filter([$pR1['catatan_promo'], $pR2['catatan_promo'], $pProg['catatan_promo']]);

                $this->db->insert('tb_pricelist_sheet_items', [
                    'sheet_type' => 'UTAMA',
                    'sub_group_periode' => null,
                    'row_order' => $rNum,
                    'kode_barang' => $kode !== '' ? $kode : null,
                    'is_master_linked' => $isLinked,
                    'deskripsi' => $desc !== '' ? $desc : $kode,
                    'kategori' => $kat !== '' ? substr($kat, 0, 10) : null,
                    'suplier' => $sup !== '' ? $sup : null,
                    'kd_suplier' => $kdSuplier,
                    'satuan_basis' => $pR1['satuan_basis'],
                    'berat_roll_kg' => $pR1['berat_roll_kg'],
                    'harga_r1_raw' => $pR1['raw'] ?: null,
                    'harga_r1_nominal' => $pR1['harga_nominal'],
                    'harga_r1_catatan' => $pR1['catatan_promo'] ?: null,
                    'harga_r2_raw' => $pR2['raw'] ?: null,
                    'harga_r2_nominal' => $pR2['harga_nominal'],
                    'harga_r2_catatan' => $pR2['catatan_promo'] ?: null,
                    'harga_program_raw' => $pProg['raw'] ?: null,
                    'harga_program_nominal' => $pProg['harga_nominal'],
                    'harga_program_catatan' => $pProg['catatan_promo'] ?: null,
                    'catatan_promo' => !empty($promoNotes) ? implode(' | ', $promoNotes) : null,
                    'keterangan' => $ket !== '' ? $ket : null,
                    'tgl_info_date' => $tglParsed['date'],
                    'tgl_info_text' => $tglParsed['text'] ?: null,
                    'asal_info' => $asalInfo !== '' ? $asalInfo : null,
                    'updated_by' => $user,
                ]);
                $idItem = (int)$this->db->insert_id();
                $stats['UTAMA']++;

                // Simpan nilai Tier QTY jika terisi pada kolom I..AE
                foreach ($utamaHeaderIdByCol as $colKey => $idHdr) {
                    if (!isset($cells[$colKey]) || trim((string)$cells[$colKey]) === '') {
                        continue;
                    }
                    $pTier = $this->parse_price_cell($cells[$colKey], $desc, 'BOX');
                    if ($pTier['harga_nominal'] <= 0 && $pTier['catatan_promo'] === '') {
                        continue;
                    }
                    $this->db->insert('tb_pricelist_qty_values', [
                        'id_item' => $idItem,
                        'id_header' => $idHdr,
                        'raw_value' => substr($pTier['raw'], 0, 250),
                        'harga_nominal' => $pTier['harga_nominal'],
                        'satuan_basis' => $pTier['satuan_basis'],
                        'catatan_promo' => $pTier['catatan_promo'] ?: null,
                        'updated_by' => $user,
                    ]);
                    $stats['tier_values']++;
                }
            }
        }

        // ---------------------------------------------------------------------
        // B. PROSES SHEET 2: "PL Java Carlos NEW" -> MULSA
        // ---------------------------------------------------------------------
        $sheetMulsa = $sheets['PL Java Carlos NEW'] ?? [];
        if (!empty($sheetMulsa)) {
            $currentPeriode = 'PER 20/5/2026';
            foreach ($sheetMulsa as $rNum => $cells) {
                $colA = trim((string)($cells['A'] ?? ''));
                $colB = trim((string)($cells['B'] ?? ''));
                $colC = $cells['C'] ?? null;
                $colD = trim((string)($cells['D'] ?? ''));

                // Deteksi baris judul sub-grup periode (misal "PRICE LIST MULSA JAVA KARLOS PER 20/5/2026")
                $combinedHeader = strtoupper($colA . ' ' . $colB);
                if (strpos($combinedHeader, 'PRICE LIST') !== false || strpos($combinedHeader, 'PER ') !== false) {
                    if (preg_match('/(PER\s+\d{1,2}\/\d{1,2}\/\d{2,4})/i', $combinedHeader, $pm)) {
                        $currentPeriode = strtoupper(trim($pm[1]));
                    } else {
                        $currentPeriode = trim($colA ?: $colB);
                    }
                    continue;
                }

                // Abaikan baris header tabel ("Kode", "Nama Barang")
                if (strtolower($colA) === 'kode' || strtolower($colB) === 'nama barang') {
                    continue;
                }

                if ($colA === '' && $colB === '') {
                    continue;
                }

                $kode = strtoupper($colA);
                $desc = $colB !== '' ? $colB : $kode;
                $isLinked = ($kode !== '' && isset($masterMap[$kode])) ? 1 : 0;
                $kdSuplier = $isLinked ? ($masterMap[$kode] ?: 'JAVAC01') : 'JAVAC01';
                if ($isLinked) {
                    $stats['master_linked']++;
                }

                $pHarga = $this->parse_price_cell($colC, $desc, 'ROLL');
                $promoMulsa = trim($colD . ($pHarga['catatan_promo'] ? ' ' . $pHarga['catatan_promo'] : ''));

                // Ekstrak tanggal dari currentPeriode jika ada (contoh PER 20/5/2026)
                $pDate = $this->parse_excel_date($currentPeriode);

                $this->db->insert('tb_pricelist_sheet_items', [
                    'sheet_type' => 'MULSA',
                    'sub_group_periode' => $currentPeriode,
                    'row_order' => $rNum,
                    'kode_barang' => $kode !== '' ? $kode : null,
                    'is_master_linked' => $isLinked,
                    'deskripsi' => $desc,
                    'kategori' => null,
                    'suplier' => 'Java Karlos Indonesia, PT',
                    'kd_suplier' => $kdSuplier,
                    'satuan_basis' => $pHarga['satuan_basis'],
                    'berat_roll_kg' => $pHarga['berat_roll_kg'],
                    'harga_r1_raw' => $pHarga['raw'] ?: null,
                    'harga_r1_nominal' => $pHarga['harga_nominal'],
                    'harga_r1_catatan' => $pHarga['catatan_promo'] ?: null,
                    'harga_program_raw' => $colD !== '' ? $colD : null,
                    'harga_program_nominal' => 0.00,
                    'harga_program_catatan' => $colD !== '' ? $colD : null,
                    'catatan_promo' => $promoMulsa !== '' ? $promoMulsa : null,
                    'keterangan' => $colD !== '' ? $colD : null,
                    'tgl_info_date' => $pDate['date'],
                    'tgl_info_text' => $currentPeriode,
                    'asal_info' => 'PL Mulsa Java Carlos',
                    'updated_by' => $user,
                ]);
                $stats['MULSA']++;
            }
        }

        // ---------------------------------------------------------------------
        // C. PROSES SHEET 3: "PL Produk ABC ( SE )" -> PRODUK_ABC
        // ---------------------------------------------------------------------
        $sheetAbc = $sheets['PL Produk ABC ( SE )'] ?? [];
        if (!empty($sheetAbc)) {
            $row4 = $sheetAbc[4] ?? [];
            $abcHeaderIdByCol = [];
            $abcSort = 1;
            foreach (['J' => '1-3 Box', 'K' => '4-6 Box'] as $colKey => $defaultLbl) {
                $lbl = trim((string)($row4[$colKey] ?? $defaultLbl));
                $idHdr = $this->upsert_tier_header('PRODUK_ABC', $colKey, $lbl, $abcSort++, $user);
                $abcHeaderIdByCol[$colKey] = $idHdr;
                $stats['tier_headers']++;
            }

            foreach ($sheetAbc as $rNum => $cells) {
                if ($rNum < 5) {
                    continue;
                }
                $kode = strtoupper(trim((string)($cells['C'] ?? '')));
                $statusKode = trim((string)($cells['D'] ?? ''));
                $sup = trim((string)($cells['E'] ?? ''));
                $desc = trim((string)($cells['F'] ?? ''));
                $kat = strtoupper(trim((string)($cells['G'] ?? '')));

                if ($kode === '' && $desc === '') {
                    continue;
                }

                $isLinked = ($kode !== '' && isset($masterMap[$kode])) ? 1 : 0;
                $kdSuplier = $isLinked ? ($masterMap[$kode] ?: null) : null;
                if ($isLinked) {
                    $stats['master_linked']++;
                }

                $tglParsed = $this->parse_excel_date($cells['B'] ?? null);
                $pHarga = $this->parse_price_cell($cells['H'] ?? null, $desc, 'PCS');
                $pProg = $this->parse_price_cell($cells['I'] ?? null, $desc, 'PCS');

                $promoNotes = array_filter([$pHarga['catatan_promo'], $pProg['catatan_promo']]);

                $this->db->insert('tb_pricelist_sheet_items', [
                    'sheet_type' => 'PRODUK_ABC',
                    'sub_group_periode' => null,
                    'row_order' => $rNum,
                    'kode_barang' => $kode !== '' ? $kode : null,
                    'is_master_linked' => $isLinked,
                    'deskripsi' => $desc !== '' ? $desc : $kode,
                    'kategori' => $kat !== '' ? substr($kat, 0, 10) : null,
                    'suplier' => $sup !== '' ? $sup : null,
                    'kd_suplier' => $kdSuplier,
                    'satuan_basis' => $pHarga['satuan_basis'],
                    'berat_roll_kg' => $pHarga['berat_roll_kg'],
                    'harga_r1_raw' => $pHarga['raw'] ?: null,
                    'harga_r1_nominal' => $pHarga['harga_nominal'],
                    'harga_r1_catatan' => $pHarga['catatan_promo'] ?: null,
                    'harga_program_raw' => $pProg['raw'] ?: null,
                    'harga_program_nominal' => $pProg['harga_nominal'],
                    'harga_program_catatan' => $pProg['catatan_promo'] ?: null,
                    'catatan_promo' => !empty($promoNotes) ? implode(' | ', $promoNotes) : null,
                    'status_kode_catatan' => $statusKode !== '' ? $statusKode : null,
                    'tgl_info_date' => $tglParsed['date'],
                    'tgl_info_text' => $tglParsed['text'] ?: null,
                    'asal_info' => 'PL Produk ABC (SE)',
                    'updated_by' => $user,
                ]);
                $idItem = (int)$this->db->insert_id();
                $stats['PRODUK_ABC']++;

                foreach ($abcHeaderIdByCol as $colKey => $idHdr) {
                    if (!isset($cells[$colKey]) || trim((string)$cells[$colKey]) === '') {
                        continue;
                    }
                    $pTier = $this->parse_price_cell($cells[$colKey], $desc, 'BOX');
                    if ($pTier['harga_nominal'] <= 0 && $pTier['catatan_promo'] === '') {
                        continue;
                    }
                    $this->db->insert('tb_pricelist_qty_values', [
                        'id_item' => $idItem,
                        'id_header' => $idHdr,
                        'raw_value' => substr($pTier['raw'], 0, 250),
                        'harga_nominal' => $pTier['harga_nominal'],
                        'satuan_basis' => $pTier['satuan_basis'],
                        'catatan_promo' => $pTier['catatan_promo'] ?: null,
                        'updated_by' => $user,
                    ]);
                    $stats['tier_values']++;
                }
            }
        }

        // Catat log import
        $this->log_change(0, 'UTAMA', null, 'IMPORT_EXCEL', 'import_excel', '', json_encode($stats), date('Y-m-d'), basename($filePath), $user);

        return [
            'success' => true,
            'message' => 'Impor Excel Pricelist Terpadu berhasil diproses.',
            'stats' => $stats,
        ];
    }

    /**
     * Upsert header Tier QTY berdasarkan sheet_type dan excel_col_key / header_label.
     */
    private function upsert_tier_header($sheetType, $colKey, $label, $sortOrder, $user)
    {
        $existing = $this->db->where('sheet_type', $sheetType)
            ->where('excel_col_key', $colKey)
            ->get('tb_pricelist_qty_headers')
            ->row_array();

        if ($existing) {
            $this->db->where('id_header', $existing['id_header'])->update('tb_pricelist_qty_headers', [
                'header_label' => $label,
                'sort_order' => $sortOrder,
                'is_active' => 1,
            ]);
            return (int)$existing['id_header'];
        }

        $this->db->insert('tb_pricelist_qty_headers', [
            'sheet_type' => $sheetType,
            'excel_col_key' => $colKey,
            'header_label' => $label,
            'sort_order' => $sortOrder,
            'is_active' => 1,
            'created_by' => $user,
        ]);
        return (int)$this->db->insert_id();
    }

    // =========================================================================
    // 3. KONFIGURASI VIEW & HAK AKSES DINAMIS (GLOBAL, ROLE, USER)
    // =========================================================================

    /**
     * Mengecek apakah user adalah Administrator sejati.
     *
     * @param array|null $context
     * @return bool
     */
    public function is_strict_admin($context = null)
    {
        $lv = (int)($context['lv'] ?? $this->session->userdata('lv') ?? 0);
        $jobdesk = strtoupper(trim((string)($context['jobdesk'] ?? $this->session->userdata('jobdesk') ?? '')));
        $username = strtolower(trim((string)($context['username'] ?? $this->session->userdata('username') ?? '')));
        $isAdminDash = (bool)($context['is_admin_dashboard'] ?? $this->session->userdata('is_admin_dashboard') ?? false);

        return $isAdminDash
            || $username === 'admin'
            || $lv >= 99
            || in_array($jobdesk, ['ADMIN', 'SUPER ADMIN', 'SUPERADMIN'], true);
    }

    /**
     * Menghasilkan konfigurasi view efektif untuk user yang sedang login
     * atau target simulasi Preview Admin.
     *
     * @param array|null $userContext
     * @param string|null $previewType
     * @param string|null $previewValue
     * @return array
     */
    public function resolve_effective_view_config($userContext = null, $previewType = null, $previewValue = null)
    {
        $this->ensure_schema();
        if (!function_exists('pricelist_has_default_role_access')) {
            $this->load->helper('stock_buffer_auth');
        }

        $isAdmin = $this->is_strict_admin($userContext);
        $username = strtolower(trim((string)($userContext['username'] ?? $this->session->userdata('username') ?? '')));
        $userId = (string)($userContext['id'] ?? $this->session->userdata('id') ?? '');
        $jobdesk = strtoupper(trim((string)($userContext['jobdesk'] ?? $this->session->userdata('jobdesk') ?? '')));
        $departemen = strtoupper(trim((string)($userContext['departemen'] ?? $userContext['departement'] ?? ($this->session->userdata('departemen') ?: $this->session->userdata('departement')) ?? '')));
        $lv = (int)($userContext['lv'] ?? $this->session->userdata('lv') ?? 0);
        $isAdminDash = (bool)($userContext['is_admin_dashboard'] ?? $this->session->userdata('is_admin_dashboard') ?? false);

        // Jika Admin tidak sedang mode Preview, berikan akses penuh
        if ($isAdmin && empty($previewType)) {
            return [
                'is_strict_admin' => true,
                'is_preview' => false,
                'matched_source' => 'STRICT_ADMIN',
                'allow_access' => 1,
                'allowed_tabs' => array_merge(self::ALL_TABS, ['CONFIG_VIEW']),
                'allowed_columns' => self::ALL_COLUMNS,
                'allowed_actions' => self::ALL_ACTIONS,
                'default_display_mode' => 'BADGE',
            ];
        }

        $row = null;
        $allowAccess = 0;
        $matchedSource = 'DEFAULT_LOCKED';
        $isDefaultSalesKeuangan = false;

        if ($isAdmin && !empty($previewType)) {
            $pType = strtoupper(trim((string)$previewType));
            $pVal = trim((string)$previewValue) ?: 'DEFAULT';
            $row = $this->db->where('target_type', $pType)->where('target_value', $pVal)->get('tb_pricelist_view_config')->row_array();
            if (!$row && $pType !== 'GLOBAL') {
                $row = $this->db->where('target_type', 'GLOBAL')->where('target_value', 'DEFAULT')->get('tb_pricelist_view_config')->row_array();
            }
            $allowAccess = (int)($row['allow_access'] ?? 0);
            $matchedSource = $row ? ($row['target_type'] . ':' . $row['target_value']) : 'DEFAULT_LOCKED';
        } else {
            $specificRow = null;
            // Prioritas 1: Per User Spesifik (username atau id)
            if ($username !== '') {
                $specificRow = $this->db->where('target_type', 'USER')
                    ->where_in('target_value', array_filter([$username, $userId]))
                    ->get('tb_pricelist_view_config')
                    ->row_array();
            }
            // Prioritas 2: Per Role / Jobdesk
            if (!$specificRow && $jobdesk !== '') {
                $specificRow = $this->db->where('target_type', 'ROLE')
                    ->where('UPPER(target_value)', $jobdesk)
                    ->get('tb_pricelist_view_config')
                    ->row_array();
            }

            if ($specificRow) {
                $row = $specificRow;
                $allowAccess = (int)($row['allow_access'] ?? 0);
                $matchedSource = $row['target_type'] . ':' . $row['target_value'];
            } else {
                // Prioritas 3: Gunakan dasar GLOBAL:DEFAULT lalu aktifkan akses otomatis bagi Sales & Keuangan
                $globalRow = $this->db->where('target_type', 'GLOBAL')
                    ->where('target_value', 'DEFAULT')
                    ->get('tb_pricelist_view_config')
                    ->row_array();
                $row = $globalRow;

                $roleContext = [
                    'username' => $username,
                    'jobdesk' => $jobdesk,
                    'departemen' => $departemen,
                    'lv' => $lv,
                    'is_admin_dashboard' => $isAdminDash,
                ];
                if (pricelist_has_default_role_access($roleContext)) {
                    $isDefaultSalesKeuangan = true;
                    $allowAccess = 1;
                    $matchedSource = 'DEFAULT_SALES_KEUANGAN';
                } else {
                    $allowAccess = (int)($globalRow['allow_access'] ?? 0);
                    $matchedSource = $globalRow ? 'GLOBAL:DEFAULT' : 'DEFAULT_LOCKED';
                }
            }
        }

        $tabs = json_decode((string)($row['allowed_tabs_json'] ?? '[]'), true);
        $cols = json_decode((string)($row['allowed_columns_json'] ?? '[]'), true);
        $acts = json_decode((string)($row['allowed_actions_json'] ?? '[]'), true);

        $defaultTabs = $isDefaultSalesKeuangan ? ['UTAMA', 'MULSA', 'PRODUK_ABC'] : ['UTAMA'];
        $defaultCols = $isDefaultSalesKeuangan
            ? ['kode_barang', 'deskripsi', 'kategori', 'suplier', 'harga_r1', 'harga_r2', 'harga_program', 'tier_qty', 'keterangan', 'tgl_info']
            : ['kode_barang', 'deskripsi', 'harga_r1'];
        $defaultActs = $isDefaultSalesKeuangan ? ['export_excel'] : [];

        return [
            'is_strict_admin' => $isAdmin,
            'is_preview' => ($isAdmin && !empty($previewType)),
            'matched_source' => $matchedSource,
            'allow_access' => $allowAccess,
            'allowed_tabs' => is_array($tabs) && !empty($tabs) ? array_values(array_intersect($tabs, self::ALL_TABS)) : $defaultTabs,
            'allowed_columns' => is_array($cols) && !empty($cols) ? array_values(array_intersect($cols, self::ALL_COLUMNS)) : $defaultCols,
            'allowed_actions' => is_array($acts) ? array_values(array_intersect($acts, self::ALL_ACTIONS)) : $defaultActs,
            'default_display_mode' => in_array($row['default_display_mode'] ?? 'BADGE', ['BADGE', 'SPREADSHEET'], true) ? $row['default_display_mode'] : 'BADGE',
        ];
    }

    /**
     * Mengambil seluruh daftar konfigurasi view beserta opsi Role dan User dari tb_users.
     */
    public function get_view_configs_and_targets()
    {
        $this->ensure_schema();
        $configs = $this->db->order_by("FIELD(target_type, 'GLOBAL', 'ROLE', 'USER')", '', false)
            ->order_by('target_value', 'ASC')
            ->get('tb_pricelist_view_config')
            ->result_array();

        $roles = [];
        $users = [];
        if ($this->db->table_exists('tb_users')) {
            $rRows = $this->db->query("SELECT DISTINCT UPPER(TRIM(bagian)) AS role_name FROM tb_users WHERE COALESCE(TRIM(bagian), '') != '' ORDER BY role_name ASC")->result_array();
            $roles = array_column($rRows, 'role_name');

            $uRows = $this->db->query("SELECT id, username, COALESCE(nama_lngkp, username) AS nama, bagian FROM tb_users WHERE COALESCE(status, 1) = 1 ORDER BY username ASC LIMIT 300")->result_array();
            $users = $uRows;
        }

        return [
            'configs' => $configs,
            'roles' => $roles,
            'users' => $users,
        ];
    }

    /**
     * Menyimpan konfigurasi view untuk target GLOBAL, ROLE, atau USER.
     */
    public function save_view_config(array $input, $user = 'admin')
    {
        $this->ensure_schema();
        $targetType = strtoupper(trim((string)($input['target_type'] ?? 'GLOBAL')));
        if (!in_array($targetType, ['GLOBAL', 'ROLE', 'USER'], true)) {
            $targetType = 'GLOBAL';
        }

        $targetValue = $targetType === 'GLOBAL'
            ? 'DEFAULT'
            : trim((string)($input['target_value'] ?? ''));

        if ($targetValue === '') {
            return ['success' => false, 'message' => 'Target Role atau User wajib dipilih.'];
        }

        if ($targetType === 'ROLE') {
            $targetValue = strtoupper($targetValue);
        } elseif ($targetType === 'USER') {
            $targetValue = strtolower($targetValue);
        }

        $tabs = isset($input['allowed_tabs']) && is_array($input['allowed_tabs'])
            ? array_values(array_intersect($input['allowed_tabs'], self::ALL_TABS))
            : ['UTAMA'];
        $cols = isset($input['allowed_columns']) && is_array($input['allowed_columns'])
            ? array_values(array_intersect($input['allowed_columns'], self::ALL_COLUMNS))
            : ['kode_barang', 'deskripsi', 'harga_r1'];
        $acts = isset($input['allowed_actions']) && is_array($input['allowed_actions'])
            ? array_values(array_intersect($input['allowed_actions'], self::ALL_ACTIONS))
            : [];

        $displayMode = strtoupper(trim((string)($input['default_display_mode'] ?? 'BADGE')));
        if (!in_array($displayMode, ['BADGE', 'SPREADSHEET'], true)) {
            $displayMode = 'BADGE';
        }

        $payload = [
            'target_type' => $targetType,
            'target_value' => $targetValue,
            'allow_access' => !empty($input['allow_access']) ? 1 : 0,
            'allowed_tabs_json' => json_encode($tabs),
            'allowed_columns_json' => json_encode($cols),
            'allowed_actions_json' => json_encode($acts),
            'default_display_mode' => $displayMode,
            'updated_by' => $user,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        $existing = $this->db->where('target_type', $targetType)->where('target_value', $targetValue)->get('tb_pricelist_view_config')->row_array();
        if ($existing) {
            $this->db->where('id_config', $existing['id_config'])->update('tb_pricelist_view_config', $payload);
        } else {
            $this->db->insert('tb_pricelist_view_config', $payload);
        }

        return ['success' => true, 'message' => "Konfigurasi View ({$targetType}: {$targetValue}) berhasil disimpan."];
    }

    /**
     * Menghapus konfigurasi view spesifik (ROLE / USER).
     */
    public function delete_view_config($idConfig)
    {
        $idConfig = (int)$idConfig;
        $row = $this->db->where('id_config', $idConfig)->get('tb_pricelist_view_config')->row_array();
        if (!$row) {
            return ['success' => false, 'message' => 'Konfigurasi tidak ditemukan.'];
        }
        if ($row['target_type'] === 'GLOBAL' && $row['target_value'] === 'DEFAULT') {
            return ['success' => false, 'message' => 'Konfigurasi GLOBAL DEFAULT tidak boleh dihapus.'];
        }
        $this->db->where('id_config', $idConfig)->delete('tb_pricelist_view_config');
        return ['success' => true, 'message' => 'Konfigurasi berhasil dihapus.'];
    }

    // =========================================================================
    // 4. KELOLA HEADER TIER QTY DINAMIS
    // =========================================================================

    /**
     * Mengambil daftar header Tier QTY untuk suatu sheet_type.
     */
    public function get_qty_headers($sheetType = 'UTAMA', $onlyActive = true)
    {
        $this->ensure_schema();
        $this->db->where('sheet_type', $sheetType);
        if ($onlyActive) {
            $this->db->where('is_active', 1);
        }
        return $this->db->order_by('sort_order', 'ASC')->order_by('id_header', 'ASC')->get('tb_pricelist_qty_headers')->result_array();
    }

    /**
     * Menambah atau mengedit header Tier QTY baru secara dinamis (contoh: "25-30 Box").
     */
    public function save_qty_header(array $input, $user = 'admin')
    {
        $this->ensure_schema();
        $idHeader = (int)($input['id_header'] ?? 0);
        $sheetType = strtoupper(trim((string)($input['sheet_type'] ?? 'UTAMA')));
        if (!in_array($sheetType, ['UTAMA', 'MULSA', 'PRODUK_ABC'], true)) {
            $sheetType = 'UTAMA';
        }
        $label = trim((string)($input['header_label'] ?? ''));
        if ($label === '') {
            return ['success' => false, 'message' => 'Label rentang QTY wajib diisi (misal: 25-30 Box).'];
        }

        $sortOrder = (int)($input['sort_order'] ?? 0);
        if ($sortOrder <= 0) {
            $maxRow = $this->db->select_max('sort_order')->where('sheet_type', $sheetType)->get('tb_pricelist_qty_headers')->row_array();
            $sortOrder = (int)($maxRow['sort_order'] ?? 0) + 1;
        }
        $isActive = isset($input['is_active']) ? ((int)$input['is_active'] ? 1 : 0) : 1;

        if ($idHeader > 0) {
            $this->db->where('id_header', $idHeader)->update('tb_pricelist_qty_headers', [
                'header_label' => $label,
                'sort_order' => $sortOrder,
                'is_active' => $isActive,
            ]);
            return ['success' => true, 'id_header' => $idHeader, 'header_label' => $label, 'message' => 'Header Tier QTY berhasil diperbarui.'];
        }

        $this->db->insert('tb_pricelist_qty_headers', [
            'sheet_type' => $sheetType,
            'excel_col_key' => 'CUSTOM',
            'header_label' => $label,
            'sort_order' => $sortOrder,
            'is_active' => $isActive,
            'created_by' => $user,
        ]);
        $newId = (int)$this->db->insert_id();

        $this->log_change(0, $sheetType, null, $label, 'add_tier_header', '', $label, date('Y-m-d'), 'Tambah Header Tier QTY', $user);

        return ['success' => true, 'id_header' => $newId, 'header_label' => $label, 'sort_order' => $sortOrder, 'message' => 'Rentang Tier QTY "' . $label . '" berhasil ditambahkan.'];
    }

    // =========================================================================
    // 5. QUERY DATA PRICELIST LINTAS TAB & FILTER 4 STATUS MASTER BARANG
    // =========================================================================

    /**
     * Ringkasan KPI untuk header Modul Pricelist Terpadu.
     */
    public function get_summary_kpi()
    {
        $this->ensure_seeded();

        $counts = $this->db->query("
            SELECT
                COUNT(CASE WHEN sheet_type = 'UTAMA' AND is_active = 1 THEN 1 END) AS total_utama,
                COUNT(CASE WHEN sheet_type = 'MULSA' AND is_active = 1 THEN 1 END) AS total_mulsa,
                COUNT(CASE WHEN sheet_type = 'PRODUK_ABC' AND is_active = 1 THEN 1 END) AS total_abc,
                COUNT(CASE WHEN sheet_type = 'UTAMA' AND is_active = 1 AND is_master_linked = 1 THEN 1 END) AS utama_linked,
                COUNT(CASE WHEN sheet_type = 'UTAMA' AND is_active = 1 AND is_master_linked = 0 THEN 1 END) AS utama_non_master,
                COUNT(CASE WHEN is_active = 1 AND COALESCE(catatan_promo, '') != '' THEN 1 END) AS total_promo
            FROM tb_pricelist_sheet_items
        ")->row_array();

        $masterTotal = (int)($this->db->query("SELECT COUNT(*) AS c FROM tbpo_barang WHERE is_active = 'T'")->row_array()['c'] ?? 0);
        $tierHeaders = (int)($this->db->query("SELECT COUNT(*) AS c FROM tb_pricelist_qty_headers WHERE is_active = 1")->row_array()['c'] ?? 0);
        $tierValues = (int)($this->db->query("SELECT COUNT(*) AS c FROM tb_pricelist_qty_values")->row_array()['c'] ?? 0);

        return [
            'total_utama' => (int)($counts['total_utama'] ?? 0),
            'total_mulsa' => (int)($counts['total_mulsa'] ?? 0),
            'total_abc' => (int)($counts['total_abc'] ?? 0),
            'utama_linked' => (int)($counts['utama_linked'] ?? 0),
            'utama_non_master' => (int)($counts['utama_non_master'] ?? 0),
            'total_promo' => (int)($counts['total_promo'] ?? 0),
            'total_master_barang' => $masterTotal,
            'total_tier_headers' => $tierHeaders,
            'total_tier_values' => $tierValues,
        ];
    }

    /**
     * Mengambil opsi dropdown filter (Supplier, Kategori, Sub-Grup Periode Mulsa).
     */
    public function get_filter_options()
    {
        $this->ensure_seeded();

        $suppliers = $this->db->query("
            SELECT DISTINCT suplier
            FROM tb_pricelist_sheet_items
            WHERE is_active = 1 AND COALESCE(TRIM(suplier), '') != ''
            ORDER BY suplier ASC
        ")->result_array();

        $categories = $this->db->query("
            SELECT DISTINCT kategori
            FROM tb_pricelist_sheet_items
            WHERE is_active = 1 AND COALESCE(TRIM(kategori), '') != ''
            ORDER BY kategori ASC
        ")->result_array();

        $mulsaPeriodes = $this->db->query("
            SELECT sub_group_periode
            FROM tb_pricelist_sheet_items
            WHERE sheet_type = 'MULSA' AND is_active = 1 AND COALESCE(TRIM(sub_group_periode), '') != ''
            GROUP BY sub_group_periode
            ORDER BY MIN(id_item) ASC
        ")->result_array();

        return [
            'suppliers' => array_column($suppliers, 'suplier'),
            'categories' => array_column($categories, 'kategori'),
            'mulsa_periodes' => array_column($mulsaPeriodes, 'sub_group_periode'),
        ];
    }

    /**
     * Mengambil baris data pricelist server-side untuk Tab UTAMA, MULSA, atau PRODUK_ABC,
     * lengkap dengan 4 mode filter Status Master & Harga, perbandingan HPP Avg LPB,
     * nilai Tier QTY per item, dan penyaringan kolom server-side (allowed_columns).
     *
     * @param array $filters
     * @param array $effectiveConfig
     * @param int $limit
     * @param int $offset
     * @return array
     */
    public function get_sheet_items_datatable(array $filters, array $effectiveConfig, $limit = 25, $offset = 0)
    {
        $this->ensure_seeded();

        $sheetType = strtoupper(trim((string)($filters['sheet_type'] ?? 'UTAMA')));
        if (!in_array($sheetType, ['UTAMA', 'MULSA', 'PRODUK_ABC'], true)) {
            $sheetType = 'UTAMA';
        }

        $masterStatus = strtoupper(trim((string)($filters['master_status'] ?? 'PRICELIST_ONLY')));
        $search = trim((string)($filters['search'] ?? ''));
        $suplier = trim((string)($filters['suplier'] ?? ''));
        $kategori = trim((string)($filters['kategori'] ?? ''));
        $periode = trim((string)($filters['sub_group_periode'] ?? ''));

        $supDedupJoin = "
            LEFT JOIN (
                SELECT kd_suplier, MAX(NULLIF(TRIM(nama_suplier), '')) AS nama_suplier
                FROM tbpo_suplier
                WHERE COALESCE(kd_suplier, '') != ''
                GROUP BY kd_suplier
            ) sup ON sup.kd_suplier = b.kd_suplier
        ";

        // Bangun base dataset sesuai filter Status Master & Harga pada Tab UTAMA
        if ($sheetType === 'UTAMA' && $masterStatus === 'MASTER_NO_PRICE') {
            $baseSql = "
                SELECT
                    0 AS id_item,
                    'UTAMA' AS sheet_type,
                    NULL AS sub_group_periode,
                    999999 AS row_order,
                    b.kode_barang AS kode_barang,
                    1 AS is_master_linked,
                    b.nama_barang AS deskripsi,
                    NULL AS kategori,
                    COALESCE(sup.nama_suplier, b.kd_suplier, '') AS suplier,
                    b.kd_suplier AS kd_suplier,
                    COALESCE(NULLIF(UPPER(b.satuan), ''), 'PCS') AS satuan_basis,
                    0.00 AS berat_roll_kg,
                    NULL AS harga_r1_raw,
                    0.00 AS harga_r1_nominal,
                    NULL AS harga_r1_catatan,
                    NULL AS harga_r2_raw,
                    0.00 AS harga_r2_nominal,
                    NULL AS harga_r2_catatan,
                    NULL AS harga_program_raw,
                    0.00 AS harga_program_nominal,
                    NULL AS harga_program_catatan,
                    NULL AS catatan_promo,
                    NULL AS keterangan,
                    NULL AS tgl_info_date,
                    NULL AS tgl_info_text,
                    NULL AS asal_info,
                    NULL AS status_kode_catatan,
                    COALESCE(h.hpp_avg_dpp, 0) AS hpp_avg_dpp,
                    COALESCE(h.hpp_avg_inc_ppn, 0) AS hpp_avg_inc_ppn
                FROM tbpo_barang b
                {$supDedupJoin}
                LEFT JOIN tb_barang_hpp_average h ON h.kd_barang = b.kode_barang
                LEFT JOIN (
                    SELECT DISTINCT kode_barang
                    FROM tb_pricelist_sheet_items
                    WHERE sheet_type = 'UTAMA' AND is_active = 1 AND COALESCE(kode_barang, '') != ''
                ) pl_exist ON pl_exist.kode_barang = b.kode_barang
                WHERE b.is_active = 'T' AND pl_exist.kode_barang IS NULL
            ";
        } elseif ($sheetType === 'UTAMA' && $masterStatus === 'ALL_MASTER_AND_PL') {
            $baseSql = "
                SELECT
                    p.id_item, p.sheet_type, p.sub_group_periode, p.row_order,
                    p.kode_barang, p.is_master_linked, p.deskripsi, p.kategori,
                    p.suplier, p.kd_suplier, p.satuan_basis, p.berat_roll_kg,
                    p.harga_r1_raw, p.harga_r1_nominal, p.harga_r1_catatan,
                    p.harga_r2_raw, p.harga_r2_nominal, p.harga_r2_catatan,
                    p.harga_program_raw, p.harga_program_nominal, p.harga_program_catatan,
                    p.catatan_promo, p.keterangan, p.tgl_info_date, p.tgl_info_text,
                    p.asal_info, p.status_kode_catatan,
                    COALESCE(h.hpp_avg_dpp, 0) AS hpp_avg_dpp,
                    COALESCE(h.hpp_avg_inc_ppn, 0) AS hpp_avg_inc_ppn
                FROM tb_pricelist_sheet_items p
                LEFT JOIN tb_barang_hpp_average h ON h.kd_barang = p.kode_barang AND COALESCE(p.kode_barang, '') != ''
                WHERE p.sheet_type = 'UTAMA' AND p.is_active = 1
                UNION ALL
                SELECT
                    0 AS id_item, 'UTAMA' AS sheet_type, NULL AS sub_group_periode, 999999 AS row_order,
                    b.kode_barang, 1 AS is_master_linked, b.nama_barang AS deskripsi, NULL AS kategori,
                    COALESCE(sup.nama_suplier, b.kd_suplier, '') AS suplier, b.kd_suplier,
                    COALESCE(NULLIF(UPPER(b.satuan), ''), 'PCS') AS satuan_basis, 0.00 AS berat_roll_kg,
                    NULL, 0.00, NULL, NULL, 0.00, NULL, NULL, 0.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL,
                    COALESCE(h2.hpp_avg_dpp, 0) AS hpp_avg_dpp,
                    COALESCE(h2.hpp_avg_inc_ppn, 0) AS hpp_avg_inc_ppn
                FROM tbpo_barang b
                {$supDedupJoin}
                LEFT JOIN tb_barang_hpp_average h2 ON h2.kd_barang = b.kode_barang
                LEFT JOIN (
                    SELECT DISTINCT kode_barang
                    FROM tb_pricelist_sheet_items
                    WHERE sheet_type = 'UTAMA' AND is_active = 1 AND COALESCE(kode_barang, '') != ''
                ) pl_exist ON pl_exist.kode_barang = b.kode_barang
                WHERE b.is_active = 'T' AND pl_exist.kode_barang IS NULL
            ";
        } else {
            $extraWhere = '';
            if ($sheetType === 'UTAMA' && $masterStatus === 'NON_MASTER') {
                $extraWhere = " AND p.is_master_linked = 0";
            } elseif ($sheetType === 'UTAMA' && $masterStatus === 'LINKED_MASTER') {
                $extraWhere = " AND p.is_master_linked = 1";
            }
            $baseSql = "
                SELECT
                    p.id_item, p.sheet_type, p.sub_group_periode, p.row_order,
                    p.kode_barang, p.is_master_linked, p.deskripsi, p.kategori,
                    p.suplier, p.kd_suplier, p.satuan_basis, p.berat_roll_kg,
                    p.harga_r1_raw, p.harga_r1_nominal, p.harga_r1_catatan,
                    p.harga_r2_raw, p.harga_r2_nominal, p.harga_r2_catatan,
                    p.harga_program_raw, p.harga_program_nominal, p.harga_program_catatan,
                    p.catatan_promo, p.keterangan, p.tgl_info_date, p.tgl_info_text,
                    p.asal_info, p.status_kode_catatan,
                    COALESCE(h.hpp_avg_dpp, 0) AS hpp_avg_dpp,
                    COALESCE(h.hpp_avg_inc_ppn, 0) AS hpp_avg_inc_ppn
                FROM tb_pricelist_sheet_items p
                LEFT JOIN tb_barang_hpp_average h ON h.kd_barang = p.kode_barang AND COALESCE(p.kode_barang, '') != ''
                WHERE p.sheet_type = " . $this->db->escape($sheetType) . " AND p.is_active = 1 {$extraWhere}
            ";
        }

        $whereClause = "WHERE 1=1";
        $params = [];

        if ($search !== '') {
            $like = '%' . $search . '%';
            $whereClause .= " AND (t.kode_barang LIKE ? OR t.deskripsi LIKE ? OR t.suplier LIKE ? OR t.catatan_promo LIKE ? OR t.keterangan LIKE ? OR t.asal_info LIKE ?)";
            $params = array_merge($params, [$like, $like, $like, $like, $like, $like]);
        }
        if ($suplier !== '') {
            $whereClause .= " AND t.suplier = ?";
            $params[] = $suplier;
        }
        if ($kategori !== '') {
            $whereClause .= " AND t.kategori = ?";
            $params[] = $kategori;
        }
        if ($periode !== '') {
            $whereClause .= " AND t.sub_group_periode = ?";
            $params[] = $periode;
        }

        $sqlCountTotal = "SELECT COUNT(*) AS c FROM ({$baseSql}) t";
        $totalAll = (int)($this->db->query($sqlCountTotal)->row_array()['c'] ?? 0);

        $sqlCountFiltered = "SELECT COUNT(*) AS c FROM ({$baseSql}) t {$whereClause}";
        $totalFiltered = (int)($this->db->query($sqlCountFiltered, $params)->row_array()['c'] ?? 0);

        $sqlData = "
            SELECT t.*
            FROM ({$baseSql}) t
            {$whereClause}
            ORDER BY t.row_order ASC, t.deskripsi ASC
            LIMIT ? OFFSET ?
        ";
        $rows = $this->db->query($sqlData, array_merge($params, [(int)$limit, (int)$offset]))->result_array();

        // Ambil nilai Tier QTY untuk item-item yang tampil pada halaman ini
        $itemIds = array_values(array_filter(array_map(function ($r) {
            return (int)$r['id_item'];
        }, $rows)));

        $tierMap = [];
        if (!empty($itemIds)) {
            $idList = implode(',', $itemIds);
            $tRows = $this->db->query("
                SELECT v.*, h.header_label, h.sort_order
                FROM tb_pricelist_qty_values v
                INNER JOIN tb_pricelist_qty_headers h ON h.id_header = v.id_header
                WHERE v.id_item IN ({$idList}) AND h.is_active = 1
                ORDER BY h.sort_order ASC
            ")->result_array();

            foreach ($tRows as $tr) {
                $iid = (int)$tr['id_item'];
                $hid = (int)$tr['id_header'];
                $tierMap[$iid][$hid] = [
                    'id_header' => $hid,
                    'header_label' => $tr['header_label'],
                    'raw_value' => $tr['raw_value'],
                    'harga_nominal' => (float)$tr['harga_nominal'],
                    'satuan_basis' => $tr['satuan_basis'],
                    'catatan_promo' => $tr['catatan_promo'],
                ];
            }
        }

        $allowedCols = $effectiveConfig['allowed_columns'] ?? self::ALL_COLUMNS;
        $allowHpp = in_array('hpp_lpb', $allowedCols, true);
        $allowR1 = in_array('harga_r1', $allowedCols, true);
        $allowR2 = in_array('harga_r2', $allowedCols, true);
        $allowProg = in_array('harga_program', $allowedCols, true);
        $allowTier = in_array('tier_qty', $allowedCols, true);
        $allowAsal = in_array('asal_info', $allowedCols, true);
        $allowTgl = in_array('tgl_info', $allowedCols, true);
        $allowKet = in_array('keterangan', $allowedCols, true);

        foreach ($rows as &$r) {
            $iid = (int)$r['id_item'];
            $r['tiers'] = ($allowTier && isset($tierMap[$iid])) ? $tierMap[$iid] : [];

            // Kalkulasi estimasi harga per Roll untuk Mulsa berbasis /KG
            $nomR1 = (float)$r['harga_r1_nominal'];
            $beratKg = (float)$r['berat_roll_kg'];
            $r['estimasi_harga_roll'] = ($r['satuan_basis'] === 'KG' && $nomR1 > 0 && $beratKg > 0)
                ? round($nomR1 * $beratKg, 2)
                : 0.00;

            // Kalkulasi indikator perbandingan HPP LPB & Margin
            $hppDpp = (float)$r['hpp_avg_dpp'];
            $hppInc = (float)$r['hpp_avg_inc_ppn'];
            $r['margin_vs_hpp_pct'] = ($hppDpp > 0 && $nomR1 > 0)
                ? round((($nomR1 - $hppDpp) / $nomR1) * 100, 2)
                : null;
            $r['is_below_hpp'] = ($hppDpp > 0 && $nomR1 > 0 && $nomR1 < $hppDpp);

            // Penyaringan Keamanan Server-Side untuk kolom sensitif yang tidak diizinkan
            if (!$allowHpp) {
                $r['hpp_avg_dpp'] = null;
                $r['hpp_avg_inc_ppn'] = null;
                $r['margin_vs_hpp_pct'] = null;
                $r['is_below_hpp'] = false;
            }
            if (!$allowR1) {
                $r['harga_r1_raw'] = null;
                $r['harga_r1_nominal'] = null;
                $r['harga_r1_catatan'] = null;
                $r['estimasi_harga_roll'] = null;
            }
            if (!$allowR2) {
                $r['harga_r2_raw'] = null;
                $r['harga_r2_nominal'] = null;
                $r['harga_r2_catatan'] = null;
            }
            if (!$allowProg) {
                $r['harga_program_raw'] = null;
                $r['harga_program_nominal'] = null;
                $r['harga_program_catatan'] = null;
            }
            if (!$allowAsal) {
                $r['asal_info'] = null;
            }
            if (!$allowTgl) {
                $r['tgl_info_date'] = null;
                $r['tgl_info_text'] = null;
            }
            if (!$allowKet) {
                $r['keterangan'] = null;
            }
        }
        unset($r);

        return [
            'rows' => $rows,
            'total_all' => $totalAll,
            'total_filtered' => $totalFiltered,
        ];
    }

    // =========================================================================
    // 6. INLINE EDIT, MODAL EDIT, TAMBAH ITEM & SINKRONISASI MASTER BARANG
    // =========================================================================

    /**
     * Memastikan item yang berasal dari baris "Master Barang Belum Ada Harga" (id_item = 0)
     * otomatis dibuatkan record-nya di tb_pricelist_sheet_items saat diedit.
     */
    private function ensure_item_record_exists($idItem, $kodeBarang, $sheetType = 'UTAMA', $user = 'admin')
    {
        $idItem = (int)$idItem;
        if ($idItem > 0) {
            return $this->db->where('id_item', $idItem)->get('tb_pricelist_sheet_items')->row_array();
        }

        $kodeBarang = strtoupper(trim((string)$kodeBarang));
        if ($kodeBarang === '') {
            return null;
        }

        $existing = $this->db->where('sheet_type', $sheetType)->where('kode_barang', $kodeBarang)->get('tb_pricelist_sheet_items')->row_array();
        if ($existing) {
            return $existing;
        }

        $barang = $this->db->where('kode_barang', $kodeBarang)->get('tbpo_barang')->row_array();
        if (!$barang) {
            return null;
        }

        $supRow = $this->db->where('kd_suplier', $barang['kd_suplier'])->get('tbpo_suplier')->row_array();
        $namaSuplier = trim((string)($supRow['nama_suplier'] ?? $barang['kd_suplier'] ?? ''));

        $this->db->insert('tb_pricelist_sheet_items', [
            'sheet_type' => $sheetType,
            'row_order' => 900000,
            'kode_barang' => $kodeBarang,
            'is_master_linked' => 1,
            'deskripsi' => $barang['nama_barang'] ?: $kodeBarang,
            'suplier' => $namaSuplier ?: null,
            'kd_suplier' => $barang['kd_suplier'] ?: null,
            'satuan_basis' => $this->detect_default_unit($barang['nama_barang'], strtoupper($barang['satuan'] ?: 'PCS')),
            'berat_roll_kg' => $this->extract_roll_weight_kg($barang['nama_barang']),
            'updated_by' => $user,
        ]);
        $newId = (int)$this->db->insert_id();
        return $this->db->where('id_item', $newId)->get('tb_pricelist_sheet_items')->row_array();
    }

    /**
     * Inline Quick-Edit untuk satu sel (termasuk sel Tier QTY pada mode Spreadsheet Lebar).
     */
    public function inline_update_cell(array $input, $user = 'admin')
    {
        $this->ensure_schema();
        $idItem = (int)($input['id_item'] ?? 0);
        $kodeBarang = trim((string)($input['kode_barang'] ?? ''));
        $sheetType = strtoupper(trim((string)($input['sheet_type'] ?? 'UTAMA')));
        $field = trim((string)($input['field'] ?? ''));
        $newValue = trim((string)($input['value'] ?? ''));
        $idHeader = (int)($input['id_header'] ?? 0);

        $item = $this->ensure_item_record_exists($idItem, $kodeBarang, $sheetType, $user);
        if (!$item) {
            return ['success' => false, 'message' => 'Item pricelist tidak ditemukan.'];
        }
        $idItem = (int)$item['id_item'];

        // 1. Jika yang diedit adalah sel Tier QTY
        if ($field === 'tier_qty' && $idHeader > 0) {
            $header = $this->db->where('id_header', $idHeader)->get('tb_pricelist_qty_headers')->row_array();
            if (!$header) {
                return ['success' => false, 'message' => 'Header Tier QTY tidak valid.'];
            }
            $existingVal = $this->db->where('id_item', $idItem)->where('id_header', $idHeader)->get('tb_pricelist_qty_values')->row_array();
            $oldStr = $existingVal ? ($existingVal['raw_value'] ?: (string)$existingVal['harga_nominal']) : '';

            if ($newValue === '' || $newValue === '0') {
                if ($existingVal) {
                    $this->db->where('id_value', $existingVal['id_value'])->delete('tb_pricelist_qty_values');
                }
            } else {
                $parsed = $this->parse_price_cell($newValue, $item['deskripsi'], 'BOX');
                $payloadTier = [
                    'id_item' => $idItem,
                    'id_header' => $idHeader,
                    'raw_value' => $parsed['raw'],
                    'harga_nominal' => $parsed['harga_nominal'],
                    'satuan_basis' => $parsed['satuan_basis'],
                    'catatan_promo' => $parsed['catatan_promo'] ?: null,
                    'updated_by' => $user,
                ];
                if ($existingVal) {
                    $this->db->where('id_value', $existingVal['id_value'])->update('tb_pricelist_qty_values', $payloadTier);
                } else {
                    $this->db->insert('tb_pricelist_qty_values', $payloadTier);
                }
            }

            $this->log_change($idItem, $item['sheet_type'], $item['kode_barang'], $item['deskripsi'], 'tier_qty:' . $header['header_label'], $oldStr, $newValue, $item['tgl_info_text'], 'Inline Edit Tier QTY', $user);
            return ['success' => true, 'id_item' => $idItem, 'message' => 'Harga Tier ' . $header['header_label'] . ' berhasil diperbarui.'];
        }

        // 2. Jika yang diedit adalah kolom utama
        $updateData = ['updated_by' => $user];
        $oldVal = '';

        if ($field === 'kategori') {
            $oldVal = (string)$item['kategori'];
            $updateData['kategori'] = $newValue !== '' ? strtoupper(substr($newValue, 0, 10)) : null;
        } elseif ($field === 'harga_r1') {
            $oldVal = (string)($item['harga_r1_raw'] ?: $item['harga_r1_nominal']);
            $p = $this->parse_price_cell($newValue, $item['deskripsi'], $item['satuan_basis']);
            $updateData['harga_r1_raw'] = $p['raw'] ?: null;
            $updateData['harga_r1_nominal'] = $p['harga_nominal'];
            $updateData['harga_r1_catatan'] = $p['catatan_promo'] ?: null;
            $updateData['satuan_basis'] = $p['satuan_basis'];
        } elseif ($field === 'harga_r2') {
            $oldVal = (string)($item['harga_r2_raw'] ?: $item['harga_r2_nominal']);
            $p = $this->parse_price_cell($newValue, $item['deskripsi'], $item['satuan_basis']);
            $updateData['harga_r2_raw'] = $p['raw'] ?: null;
            $updateData['harga_r2_nominal'] = $p['harga_nominal'];
            $updateData['harga_r2_catatan'] = $p['catatan_promo'] ?: null;
        } elseif ($field === 'harga_program') {
            $oldVal = (string)($item['harga_program_raw'] ?: $item['harga_program_nominal']);
            $p = $this->parse_price_cell($newValue, $item['deskripsi'], $item['satuan_basis']);
            $updateData['harga_program_raw'] = $p['raw'] ?: null;
            $updateData['harga_program_nominal'] = $p['harga_nominal'];
            $updateData['harga_program_catatan'] = $p['catatan_promo'] ?: null;
        } elseif ($field === 'keterangan') {
            $oldVal = (string)$item['keterangan'];
            $updateData['keterangan'] = $newValue !== '' ? $newValue : null;
        } elseif ($field === 'tgl_info') {
            $oldVal = (string)($item['tgl_info_text'] ?: $item['tgl_info_date']);
            $dt = $this->parse_excel_date($newValue);
            $updateData['tgl_info_date'] = $dt['date'];
            $updateData['tgl_info_text'] = $dt['text'] ?: null;
        } elseif ($field === 'asal_info') {
            $oldVal = (string)$item['asal_info'];
            $updateData['asal_info'] = $newValue !== '' ? $newValue : null;
        } else {
            return ['success' => false, 'message' => 'Kolom tidak mendukung inline edit.'];
        }

        $this->db->where('id_item', $idItem)->update('tb_pricelist_sheet_items', $updateData);
        $this->log_change($idItem, $item['sheet_type'], $item['kode_barang'], $item['deskripsi'], $field, $oldVal, $newValue, $updateData['tgl_info_text'] ?? $item['tgl_info_text'], $updateData['asal_info'] ?? $item['asal_info'] ?? 'Inline Quick-Edit', $user);

        return ['success' => true, 'id_item' => $idItem, 'message' => 'Perubahan berhasil disimpan.'];
    }

    /**
     * Menyimpan detail lengkap item Pricelist beserta seluruh nilai multi-tier QTY dari Modal Edit / Tambah Item.
     */
    public function save_item_modal(array $input, $user = 'admin')
    {
        $this->ensure_schema();
        $idItem = (int)($input['id_item'] ?? 0);
        $sheetType = strtoupper(trim((string)($input['sheet_type'] ?? 'UTAMA')));
        if (!in_array($sheetType, ['UTAMA', 'MULSA', 'PRODUK_ABC'], true)) {
            $sheetType = 'UTAMA';
        }

        $kodeBarang = strtoupper(trim((string)($input['kode_barang'] ?? '')));
        $deskripsi = trim((string)($input['deskripsi'] ?? ''));
        if ($deskripsi === '') {
            return ['success' => false, 'message' => 'Deskripsi / Nama Barang wajib diisi.'];
        }

        $existing = null;
        if ($idItem > 0) {
            $existing = $this->db->where('id_item', $idItem)->get('tb_pricelist_sheet_items')->row_array();
        } elseif ($kodeBarang !== '') {
            $existing = $this->ensure_item_record_exists(0, $kodeBarang, $sheetType, $user);
            if ($existing) {
                $idItem = (int)$existing['id_item'];
            }
        }

        $masterRow = $kodeBarang !== '' ? $this->db->where('kode_barang', $kodeBarang)->get('tbpo_barang')->row_array() : null;
        $isLinked = $masterRow ? 1 : 0;

        $satuanInput = strtoupper(trim((string)($input['satuan_basis'] ?? '')));
        $pR1 = $this->parse_price_cell($input['harga_r1'] ?? '', $deskripsi, $satuanInput ?: 'PCS');
        $pR2 = $this->parse_price_cell($input['harga_r2'] ?? '', $deskripsi, $satuanInput ?: 'PCS');
        $pProg = $this->parse_price_cell($input['harga_program'] ?? '', $deskripsi, $satuanInput ?: 'PCS');

        $beratRoll = isset($input['berat_roll_kg']) && (float)$input['berat_roll_kg'] > 0
            ? (float)$input['berat_roll_kg']
            : $pR1['berat_roll_kg'];

        $tglParsed = $this->parse_excel_date($input['tgl_info'] ?? '');
        $catatanPromo = trim((string)($input['catatan_promo'] ?? ''));
        if ($catatanPromo === '') {
            $notes = array_filter([$pR1['catatan_promo'], $pR2['catatan_promo'], $pProg['catatan_promo']]);
            $catatanPromo = implode(' | ', $notes);
        }

        $payload = [
            'sheet_type' => $sheetType,
            'sub_group_periode' => trim((string)($input['sub_group_periode'] ?? '')) ?: null,
            'kode_barang' => $kodeBarang !== '' ? $kodeBarang : null,
            'is_master_linked' => $isLinked,
            'deskripsi' => $deskripsi,
            'kategori' => trim((string)($input['kategori'] ?? '')) !== '' ? strtoupper(substr(trim($input['kategori']), 0, 10)) : null,
            'suplier' => trim((string)($input['suplier'] ?? '')) ?: null,
            'kd_suplier' => $masterRow['kd_suplier'] ?? ($existing['kd_suplier'] ?? null),
            'satuan_basis' => $satuanInput !== '' ? $satuanInput : $pR1['satuan_basis'],
            'berat_roll_kg' => $beratRoll,
            'harga_r1_raw' => $pR1['raw'] ?: null,
            'harga_r1_nominal' => $pR1['harga_nominal'],
            'harga_r1_catatan' => $pR1['catatan_promo'] ?: null,
            'harga_r2_raw' => $pR2['raw'] ?: null,
            'harga_r2_nominal' => $pR2['harga_nominal'],
            'harga_r2_catatan' => $pR2['catatan_promo'] ?: null,
            'harga_program_raw' => $pProg['raw'] ?: null,
            'harga_program_nominal' => $pProg['harga_nominal'],
            'harga_program_catatan' => $pProg['catatan_promo'] ?: null,
            'catatan_promo' => $catatanPromo !== '' ? $catatanPromo : null,
            'keterangan' => trim((string)($input['keterangan'] ?? '')) ?: null,
            'tgl_info_date' => $tglParsed['date'],
            'tgl_info_text' => $tglParsed['text'] ?: null,
            'asal_info' => trim((string)($input['asal_info'] ?? '')) ?: null,
            'updated_by' => $user,
        ];

        if ($existing) {
            $this->db->where('id_item', $idItem)->update('tb_pricelist_sheet_items', $payload);
            $this->log_change(
                $idItem,
                $sheetType,
                $kodeBarang,
                $deskripsi,
                'modal_edit',
                'R1:' . ($existing['harga_r1_raw'] ?: $existing['harga_r1_nominal']) . ' | R2:' . ($existing['harga_r2_raw'] ?: $existing['harga_r2_nominal']),
                'R1:' . ($payload['harga_r1_raw'] ?: $payload['harga_r1_nominal']) . ' | R2:' . ($payload['harga_r2_raw'] ?: $payload['harga_r2_nominal']),
                $payload['tgl_info_text'],
                $payload['asal_info'] ?: 'Modal Edit Detail',
                $user
            );
        } else {
            $payload['row_order'] = 900000;
            $this->db->insert('tb_pricelist_sheet_items', $payload);
            $idItem = (int)$this->db->insert_id();
            $this->log_change($idItem, $sheetType, $kodeBarang, $deskripsi, 'add_item', '', 'R1:' . $payload['harga_r1_nominal'], $payload['tgl_info_text'], $payload['asal_info'] ?: 'Tambah Item Baru', $user);
        }

        // Proses penyimpanan nilai Multi-Tier QTY jika dikirim dari modal
        if (isset($input['tiers']) && is_array($input['tiers'])) {
            foreach ($input['tiers'] as $idHdr => $tierVal) {
                $idHdr = (int)$idHdr;
                if ($idHdr <= 0) {
                    continue;
                }
                $rawTier = trim((string)$tierVal);
                $exTier = $this->db->where('id_item', $idItem)->where('id_header', $idHdr)->get('tb_pricelist_qty_values')->row_array();

                if ($rawTier === '' || $rawTier === '0') {
                    if ($exTier) {
                        $this->db->where('id_value', $exTier['id_value'])->delete('tb_pricelist_qty_values');
                    }
                    continue;
                }

                $pTier = $this->parse_price_cell($rawTier, $deskripsi, 'BOX');
                $tData = [
                    'id_item' => $idItem,
                    'id_header' => $idHdr,
                    'raw_value' => $pTier['raw'],
                    'harga_nominal' => $pTier['harga_nominal'],
                    'satuan_basis' => $pTier['satuan_basis'],
                    'catatan_promo' => $pTier['catatan_promo'] ?: null,
                    'updated_by' => $user,
                ];
                if ($exTier) {
                    $this->db->where('id_value', $exTier['id_value'])->update('tb_pricelist_qty_values', $tData);
                } else {
                    $this->db->insert('tb_pricelist_qty_values', $tData);
                }
            }
        }

        return ['success' => true, 'id_item' => $idItem, 'message' => 'Data pricelist "' . $deskripsi . '" berhasil disimpan.'];
    }

    /**
     * Menautkan item Excel Non-Master ke kode_barang existing di tbpo_barang
     * ATAU mendaftarkannya sebagai barang baru ke tbpo_barang.
     */
    public function sync_non_master_item(array $input, $user = 'admin')
    {
        $this->ensure_schema();
        $idItem = (int)($input['id_item'] ?? 0);
        $mode = strtoupper(trim((string)($input['sync_mode'] ?? 'LINK_EXISTING')));

        $item = $this->db->where('id_item', $idItem)->get('tb_pricelist_sheet_items')->row_array();
        if (!$item) {
            return ['success' => false, 'message' => 'Item pricelist tidak ditemukan.'];
        }

        if ($mode === 'LINK_EXISTING') {
            $targetKode = strtoupper(trim((string)($input['kode_barang'] ?? '')));
            $barang = $this->db->where('kode_barang', $targetKode)->get('tbpo_barang')->row_array();
            if (!$barang) {
                return ['success' => false, 'message' => 'Kode barang tidak ditemukan di Master Barang (tbpo_barang).'];
            }

            $this->db->where('id_item', $idItem)->update('tb_pricelist_sheet_items', [
                'kode_barang' => $targetKode,
                'is_master_linked' => 1,
                'kd_suplier' => $barang['kd_suplier'] ?: $item['kd_suplier'],
                'updated_by' => $user,
            ]);

            $this->log_change($idItem, $item['sheet_type'], $targetKode, $item['deskripsi'], 'link_master', (string)$item['kode_barang'], $targetKode, date('Y-m-d'), 'Tautkan ke Master Barang Existing', $user);
            return ['success' => true, 'kode_barang' => $targetKode, 'message' => 'Berhasil ditautkan ke Master Barang ' . $targetKode];
        }

        // Mode REGISTER_NEW: Daftarkan sebagai barang baru ke tbpo_barang
        $newKode = strtoupper(trim((string)($input['kode_barang'] ?? $item['kode_barang'] ?? '')));
        if ($newKode === '') {
            // Generate kode otomatis dari 4 huruf pertama deskripsi
            $prefix = 'Q' . strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $item['deskripsi']) . 'XXXX', 0, 4));
            $seq = 1;
            while ($this->db->where('kode_barang', sprintf('%s%02d', $prefix, $seq))->count_all_results('tbpo_barang') > 0) {
                $seq++;
            }
            $newKode = sprintf('%s%02d', $prefix, $seq);
        } else {
            $exists = $this->db->where('kode_barang', $newKode)->count_all_results('tbpo_barang') > 0;
            if ($exists) {
                return ['success' => false, 'message' => 'Kode barang ' . $newKode . ' sudah terdaftar di tbpo_barang. Gunakan opsi Tautkan ke Barang Existing.'];
            }
        }

        $namaBarangBaru = trim((string)($input['nama_barang'] ?? $item['deskripsi']));
        $satuanBaru = trim((string)($input['satuan'] ?? $item['satuan_basis'] ?? 'Pcs'));

        $this->db->insert('tbpo_barang', [
            'kode_barang' => $newKode,
            'kd_suplier' => $item['kd_suplier'] ?? '',
            'nama_barang' => $namaBarangBaru,
            'satuan' => $satuanBaru,
            'kelompok_barang' => trim((string)($input['kelompok_barang'] ?? 'Obat')),
            'kategori_barang' => trim((string)($input['kategori_barang'] ?? 'Umum')),
            'is_active' => 'T',
            'is_inventori' => 'T',
            'is_beli' => 'T',
            'is_jual' => 'T',
            'hpp_average' => 'T',
        ]);

        // Update seluruh item pricelist yang memakai kode_barang atau id_item tersebut
        $this->db->where('id_item', $idItem)->update('tb_pricelist_sheet_items', [
            'kode_barang' => $newKode,
            'is_master_linked' => 1,
            'updated_by' => $user,
        ]);

        $this->log_change($idItem, $item['sheet_type'], $newKode, $namaBarangBaru, 'register_master', (string)$item['kode_barang'], $newKode, date('Y-m-d'), 'Daftarkan Barang Baru ke tbpo_barang', $user);

        return ['success' => true, 'kode_barang' => $newKode, 'message' => 'Barang baru ' . $newKode . ' berhasil didaftarkan ke Master Barang (tbpo_barang) dan ditautkan.'];
    }

    /**
     * Pencarian Master Barang (tbpo_barang) untuk Select2 AJAX.
     */
    public function search_master_barang($term = '')
    {
        $term = trim((string)$term);
        $where = "WHERE b.is_active = 'T'";
        $params = [];
        if ($term !== '') {
            $like = '%' . $term . '%';
            $where .= " AND (b.kode_barang LIKE ? OR b.nama_barang LIKE ?)";
            $params = [$like, $like];
        }
        return $this->db->query("SELECT b.kode_barang, b.nama_barang, b.satuan FROM tbpo_barang b {$where} ORDER BY b.nama_barang ASC LIMIT 40", $params)->result_array();
    }

    // =========================================================================
    // 7. AUDIT TRAIL HISTORI & TAB 4 KALKULASI HPP AVERAGE LPB
    // =========================================================================

    /**
     * Mencatat perubahan ke tb_pricelist_change_logs.
     */
    public function log_change($idItem, $sheetType, $kodeBarang, $deskripsi, $fieldName, $oldVal, $newVal, $tglInfo, $asalInfo, $user)
    {
        $this->db->insert('tb_pricelist_change_logs', [
            'id_item' => (int)$idItem,
            'sheet_type' => (string)$sheetType,
            'kode_barang' => $kodeBarang ?: null,
            'deskripsi' => $deskripsi ?: null,
            'field_name' => (string)$fieldName,
            'old_value' => (string)$oldVal,
            'new_value' => (string)$newVal,
            'tgl_info' => $tglInfo ?: null,
            'asal_info' => $asalInfo ?: null,
            'changed_by' => $user,
            'changed_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Mengambil histori perubahan harga per item / kode_barang.
     */
    public function get_item_history($idItem = 0, $kodeBarang = '')
    {
        $this->ensure_schema();
        $idItem = (int)$idItem;
        $kodeBarang = trim((string)$kodeBarang);

        if ($idItem > 0 && $kodeBarang !== '') {
            $this->db->group_start()
                ->where('id_item', $idItem)
                ->or_where('kode_barang', $kodeBarang)
                ->group_end();
        } elseif ($idItem > 0) {
            $this->db->where('id_item', $idItem);
        } elseif ($kodeBarang !== '') {
            $this->db->where('kode_barang', $kodeBarang);
        } else {
            return [];
        }

        return $this->db->order_by('changed_at', 'DESC')->limit(50)->get('tb_pricelist_change_logs')->result_array();
    }

    /**
     * Menghitung ulang Moving Weighted Average Beli dari LPB (Tab 4 HPP_LPB).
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
                    SUM(COALESCE(NULLIF(d.dpp, 0), d.qty_diterima * COALESCE(NULLIF(d.harga_satuan, 0), 0), 0)) AS total_nilai_dpp,
                    MAX(l.id_lpb) AS last_lpb_id,
                    MAX(COALESCE(l.tanggal_invoice, l.tgl_sj, l.input_at)) AS last_lpb_date
                FROM tb_lpb_detail d
                INNER JOIN tb_lpb l ON l.id_lpb = d.id_lpb
                WHERE d.kd_barang = ? AND COALESCE(l.status_lpb, 1) != 0";
        $rowLPB = $this->db->query($sqlLPB, [$kdBarang])->row_array();

        $rowAdj = ['total_adj_dpp' => 0];
        if ($this->db->table_exists('tb_lpb_price_adjustment_detail')) {
            $rowAdj = $this->db->query("SELECT SUM(total_benar - total_salah) AS total_adj_dpp FROM tb_lpb_price_adjustment_detail WHERE kd_barang = ?", [$kdBarang])->row_array();
        }

        $totalQty = (float)($rowLPB['total_qty'] ?? 0);
        $totalNilaiDpp = (float)($rowLPB['total_nilai_dpp'] ?? 0) + (float)($rowAdj['total_adj_dpp'] ?? 0);

        if ($totalQty > 0 && $totalNilaiDpp > 0) {
            $hppAvgDpp = $totalNilaiDpp / $totalQty;
        } else {
            $poRow = $this->db->query("SELECT harga_satuan_exclude, harga_satuan_kecil_exclude, hrg_satuan FROM tbpo_detail_po WHERE kd_barang = ? ORDER BY id_det_po DESC LIMIT 1", [$kdBarang])->row_array();
            $hppAvgDpp = (float)($poRow['harga_satuan_kecil_exclude'] ?? $poRow['harga_satuan_exclude'] ?? $poRow['hrg_satuan'] ?? 0);
        }

        $hppAvgIncPpn = $hppAvgDpp * 1.11;
        $existing = $this->db->where('kd_barang', $kdBarang)->get('tb_barang_hpp_average')->row_array();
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

        if ($existing) {
            $this->db->where('kd_barang', $kdBarang)->update('tb_barang_hpp_average', $payloadHpp);
        } else {
            $this->db->insert('tb_barang_hpp_average', $payloadHpp);
        }

        return ['success' => true, 'kd_barang' => $kdBarang, 'hpp_avg_dpp' => $hppAvgDpp, 'hpp_avg_inc_ppn' => $hppAvgIncPpn];
    }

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
     * Mengambil baris data Tab 4 — Kalkulasi HPP Average LPB & Margin.
     */
    public function get_hpp_lpb_rows($search = '', $limit = 25, $offset = 0)
    {
        $this->ensure_schema();
        $where = "WHERE 1=1";
        $params = [];
        if (trim($search) !== '') {
            $like = '%' . trim($search) . '%';
            $where .= " AND (h.kd_barang LIKE ? OR b.nama_barang LIKE ?)";
            $params = [$like, $like];
        }

        $total = (int)($this->db->query("SELECT COUNT(*) AS c FROM tb_barang_hpp_average h LEFT JOIN tbpo_barang b ON b.kode_barang = h.kd_barang {$where}", $params)->row_array()['c'] ?? 0);

        $sql = "
            SELECT
                h.*,
                COALESCE(b.nama_barang, h.kd_barang) AS nama_barang,
                COALESCE(b.satuan, 'Pcs') AS satuan,
                COALESCE(pl.harga_r1_nominal, 0) AS harga_r1_pricelist
            FROM tb_barang_hpp_average h
            LEFT JOIN tbpo_barang b ON b.kode_barang = h.kd_barang
            LEFT JOIN (
                SELECT kode_barang, MAX(harga_r1_nominal) AS harga_r1_nominal
                FROM tb_pricelist_sheet_items
                WHERE sheet_type = 'UTAMA' AND is_active = 1 AND COALESCE(kode_barang, '') != ''
                GROUP BY kode_barang
            ) pl ON pl.kode_barang = h.kd_barang
            {$where}
            ORDER BY h.last_updated_at DESC
            LIMIT ? OFFSET ?
        ";
        $rows = $this->db->query($sql, array_merge($params, [(int)$limit, (int)$offset]))->result_array();

        return ['rows' => $rows, 'total' => $total];
    }
}
