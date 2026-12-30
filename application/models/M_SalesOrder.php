<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * M_SalesOrder.php  — REVISI ALUR BARU
 *
 * PERUBAHAN UTAMA:
 *  - SO tidak lagi memiliki no_faktur. No_faktur ada di tbso_faktur_penjualan.
 *  - SO memiliki status: draft → open → completed | cancelled
 *  - Faktur Penjualan dibuat dari SO yang berstatus open (bisa >1 faktur per SO).
 *  - Pengiriman parsial: qty_order vs qty_faktur vs qty_outstanding.
 *  - Qty Reserved berjalan di tberp_stock_batch: saat draft SO dibuat -> RESERVE,
 *    saat difakturkan → OUT dan qty_reserved ikut berkurang.
 *  - SO dianggap Completed apabila seluruh sisa qty (qty - qty_faktur) = 0.
 *
 * TABEL BARU yang dibutuhkan:
 *  - tbso_faktur_penjualan  : header faktur (no_faktur, id_so, ...)
 *  - tbso_faktur_detail     : detail faktur (per baris barang per faktur)
 *  - tbso_sales_order       : HAPUS kolom no_faktur (sudah pindah ke tabel faktur)
 *  - tbso_sales_order_detail: qty_faktur menyimpan kuantitas yang difakturkan; sisa dihitung dari qty - qty_faktur
 *
 * DDL RINGKAS (jalankan sekali di DB):
 * -----------------------------------------------------------------------
 * ALTER TABLE tbso_sales_order
 *   DROP COLUMN IF EXISTS no_faktur,
 *   MODIFY COLUMN status ENUM('draft','open','completed','cancelled')
 *     NOT NULL DEFAULT 'draft';
 *
 * ALTER TABLE tbso_sales_order_detail
 *   ADD COLUMN qty_faktur    DECIMAL(12,3) NOT NULL DEFAULT 0
 *     COMMENT 'total qty yang sudah dibuat faktur',
 *   -- Sisa qty tidak disimpan sebagai kolom agar nilainya tidak usang.
 *
 * CREATE TABLE IF NOT EXISTS tbso_faktur_penjualan (
 *   id_faktur       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 *   no_faktur       VARCHAR(30) NOT NULL UNIQUE,
 *   id_so           INT UNSIGNED NOT NULL,
 *   no_so           VARCHAR(30) NOT NULL,
 *   kd_customer     VARCHAR(20) NOT NULL,
 *   customer_name   VARCHAR(100),
 *   gudang_id       VARCHAR(10),
 *   tanggal_faktur  DATE NOT NULL,
 *   total_tonase    DECIMAL(12,6) DEFAULT 0,
 *   total_kubikasi  DECIMAL(12,6) DEFAULT 0,
 *   catatan         TEXT,
 *   status          ENUM('draft','confirmed','proses_do','selesai_do','cancelled') DEFAULT 'draft',
 *   create_by       VARCHAR(50),
 *   create_at       DATETIME DEFAULT CURRENT_TIMESTAMP,
 *   update_by       VARCHAR(50),
 *   update_at       DATETIME ON UPDATE CURRENT_TIMESTAMP,
 *   INDEX idx_id_so (id_so),
 *   INDEX idx_no_faktur (no_faktur)
 * ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
 *
 * CREATE TABLE IF NOT EXISTS tbso_faktur_detail (
 *   id_faktur_detail INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 *   id_faktur        INT UNSIGNED NOT NULL,
 *   no_faktur        VARCHAR(30) NOT NULL,
 *   id_so            INT UNSIGNED NOT NULL,
 *   id_so_detail     INT UNSIGNED NOT NULL,
 *   kd_barang        VARCHAR(30) NOT NULL,
 *   nama_barang      VARCHAR(150),
 *   no_lot           VARCHAR(50),
 *   expired_date     DATE,
 *   qty              DECIMAL(12,3) NOT NULL,
 *   qty_box          DECIMAL(12,3) DEFAULT 0,
 *   qty_satuan       DECIMAL(12,3) DEFAULT 0,
 *   isi_per_box      INT DEFAULT 1,
 *   satuan           VARCHAR(20),
 *   hrg_satuan       DECIMAL(16,2) DEFAULT 0,
 *   hrg_pokok        DECIMAL(16,2) DEFAULT 0,
 *   disc             DECIMAL(5,2) DEFAULT 0,
 *   pajak            DECIMAL(5,2) DEFAULT 0,
 *   subtotal_before_disc DECIMAL(16,2) DEFAULT 0,
 *   subtotal_after_disc  DECIMAL(16,2) DEFAULT 0,
 *   total_harga      DECIMAL(16,2) DEFAULT 0,
 *   berat_gram       DECIMAL(12,4) DEFAULT 0,
 *   kubikasi_m3      DECIMAL(12,6) DEFAULT 0,
 *   tonase_satuan    DECIMAL(12,6) DEFAULT 0,
 *   kubikasi_satuan  DECIMAL(12,6) DEFAULT 0,
 *   gudang_id        VARCHAR(10),
 *   create_by        VARCHAR(50),
 *   INDEX idx_no_faktur (no_faktur),
 *   INDEX idx_id_so_detail (id_so_detail)
 * ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
 * -----------------------------------------------------------------------
 */

class M_SalesOrder extends CI_Model
{
    const BATAS_TONASE   = 7;
    const BATAS_KUBIKASI = 9;
    const LIMIT_KONTAK_PERSON_FAKTUR_H = 250000000; // Maksimal akumulasi nominal Faktur H per Kontak Person (Rp 250.000.000)
    private static $fakturHImportTablesEnsured = false;

    public function __construct()
    {
        parent::__construct();
        $this->load->library('Stock_cost_schema');
        $this->stock_cost_schema->ensure();
        $this->_ensure_columns();
    }

    /**
     * Memastikan kolom pembeda so_source dan tanggal_selesai_do tersedia di tabel SO dan Faktur.
     */
    private function _ensure_columns()
    {
        if ($this->db->table_exists('tbso_sales_order')) {
            if (!$this->db->field_exists('so_source', 'tbso_sales_order')) {
                $this->db->query("ALTER TABLE `tbso_sales_order` ADD COLUMN `so_source` VARCHAR(20) NOT NULL DEFAULT 'SALES' AFTER `status`");
            }
        }

        if ($this->db->table_exists('tbso_faktur_penjualan')) {
            if (!$this->db->field_exists('so_source', 'tbso_faktur_penjualan')) {
                $this->db->query("ALTER TABLE `tbso_faktur_penjualan` ADD COLUMN `so_source` VARCHAR(20) NOT NULL DEFAULT 'SALES' AFTER `status`");
            }
            if (!$this->db->field_exists('tanggal_selesai_do', 'tbso_faktur_penjualan')) {
                $this->db->query("ALTER TABLE `tbso_faktur_penjualan` ADD COLUMN `tanggal_selesai_do` DATE NULL DEFAULT NULL AFTER `tanggal_faktur`");
            }
        }

        $this->ensure_cancel_so_request_table();
    }

    // ================================================================
    // HELPER — TANGGAL
    // ================================================================

    private function _normalizeDate($raw)
    {
        $raw = trim((string)$raw);
        if (!$raw) return null;
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) return $raw;
        if (preg_match('/^(\d{2})[\/\-](\d{2})[\/\-](\d{4})$/', $raw, $m))
            return $m[3] . '-' . $m[2] . '-' . $m[1];
        return $raw;
    }

    // YYYY-MM-DD → DD/MM/YYYY
    private function _toViewDate($ymd)
    {
        $ymd = $this->_normalizeDate($ymd);
        if (!$ymd) return '';
        $p = explode('-', $ymd);
        return count($p) === 3 ? $p[2] . '/' . $p[1] . '/' . $p[0] : $ymd;
    }

    private function _stockQtyColumn()
    {
        return $this->db->field_exists('qty_on_hand', 'tberp_stock_batch') ? 'qty_on_hand' : 'qty';
    }

    private function _prepareSalesOrderDetailData(array $detail)
    {
        if (!$this->db->field_exists('produk_id', 'tbso_sales_order_detail')) {
            unset($detail['produk_id']);
        }
        if (!$this->db->field_exists('harga_approval_by', 'tbso_sales_order_detail')) {
            unset($detail['harga_approval_by']);
        }
        if (!$this->db->field_exists('harga_pricelist', 'tbso_sales_order_detail')) {
            unset($detail['harga_pricelist']);
        }
        if (!$this->db->field_exists('is_below_pricelist', 'tbso_sales_order_detail')) {
            unset($detail['is_below_pricelist']);
        }
        return $detail;
    }

    /**
     * Memastikan kolom integrasi pricelist tersedia pada detail SO dan faktur.
     */
    public function ensure_pricelist_columns()
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        $this->load->dbforge();
        foreach (['tbso_sales_order_detail', 'tbso_faktur_detail'] as $table) {
            if (!$this->db->table_exists($table)) {
                continue;
            }
            if (!$this->db->field_exists('harga_pricelist', $table)) {
                $this->dbforge->add_column($table, [
                    'harga_pricelist' => [
                        'type' => 'DECIMAL',
                        'constraint' => '18,2',
                        'null' => true,
                        'after' => 'hrg_pokok',
                    ],
                ]);
            }
            if (!$this->db->field_exists('is_below_pricelist', $table)) {
                $this->dbforge->add_column($table, [
                    'is_below_pricelist' => [
                        'type' => 'TINYINT',
                        'constraint' => 1,
                        'null' => false,
                        'default' => 0,
                        'after' => 'harga_pricelist',
                    ],
                ]);
            }
        }
    }

    /**
     * Mem-parsing label rentang Tier QTY (contoh: "1-3 Box", "30-dst", ">25 Box")
     * menjadi batas min_qty dan max_qty (null jika tanpa batas atas).
     *
     * @param string $label
     * @return array|null
     */
    private function _parseQtyTierRange($label)
    {
        $clean = strtolower(trim((string)$label));
        if ($clean === '') {
            return null;
        }

        if (preg_match('/(\d+)\s*[-–]\s*(\d+)/', $clean, $m)) {
            $min = (int)$m[1];
            $max = (int)$m[2];
            if ($max < $min) {
                $tmp = $min;
                $min = $max;
                $max = $tmp;
            }
            return ['min_qty' => $min, 'max_qty' => $max];
        }

        if (preg_match('/(\d+)\s*[-–]\s*(dst|up|\+)/i', $clean, $m)) {
            return ['min_qty' => (int)$m[1], 'max_qty' => null];
        }

        if (preg_match('/(>=|≥)\s*(\d+)/', $clean, $m)) {
            return ['min_qty' => (int)$m[2], 'max_qty' => null];
        }

        if (preg_match('/>\s*(\d+)/', $clean, $m)) {
            return ['min_qty' => (int)$m[1] + 1, 'max_qty' => null];
        }

        if (preg_match('/(<=|≤)\s*(\d+)/', $clean, $m)) {
            return ['min_qty' => 0, 'max_qty' => (int)$m[2]];
        }

        if (preg_match('/<\s*(\d+)/', $clean, $m)) {
            return ['min_qty' => 0, 'max_qty' => max(0, (int)$m[1] - 1)];
        }

        if (preg_match('/(\d+)/', $clean, $m)) {
            $val = (int)$m[1];
            return ['min_qty' => $val, 'max_qty' => $val];
        }

        return null;
    }

    /**
     * Mengambil peta harga acuan pricelist dan daftar Tier QTY berdasarkan daftar kode barang.
     * Prioritas sheet: UTAMA > PRODUK_ABC > MULSA, dan prioritas harga: R1 > R2 > Program.
     *
     * @param array $kodeList
     * @return array
     */
    public function get_pricelist_map_by_kode(array $kodeList)
    {
        $uniqueCodes = array_values(array_unique(array_filter(array_map(function ($kd) {
            return strtoupper(trim((string)$kd));
        }, $kodeList))));

        if (empty($uniqueCodes) || !$this->db->table_exists('tb_pricelist_sheet_items')) {
            return [];
        }

        $rows = $this->db->query("
            SELECT
                id_item,
                UPPER(TRIM(kode_barang)) AS kode_key,
                sheet_type,
                satuan_basis,
                harga_r1_nominal,
                harga_r2_nominal,
                harga_program_nominal
            FROM tb_pricelist_sheet_items
            WHERE is_active = 1
              AND kode_barang IS NOT NULL
              AND TRIM(kode_barang) != ''
              AND UPPER(TRIM(kode_barang)) IN ?
            ORDER BY
                FIELD(sheet_type, 'UTAMA', 'PRODUK_ABC', 'MULSA'),
                id_item ASC
        ", [$uniqueCodes])->result_array();

        $map = [];
        $itemIdToKode = [];
        foreach ($rows as $row) {
            $kodeKey = $row['kode_key'] ?? '';
            if ($kodeKey === '') {
                continue;
            }
            $r1 = (float)($row['harga_r1_nominal'] ?? 0);
            $r2 = (float)($row['harga_r2_nominal'] ?? 0);
            $prog = (float)($row['harga_program_nominal'] ?? 0);
            $hargaAcuan = $r1 > 0 ? $r1 : ($r2 > 0 ? $r2 : ($prog > 0 ? $prog : 0.0));

            if (!isset($map[$kodeKey]) || ((float)$map[$kodeKey]['harga_pricelist'] <= 0 && $hargaAcuan > 0)) {
                $map[$kodeKey] = [
                    'id_item' => (int)$row['id_item'],
                    'harga_pricelist' => $hargaAcuan,
                    'sheet_type' => $row['sheet_type'] ?? 'UTAMA',
                    'satuan_basis' => $row['satuan_basis'] ?? 'PCS',
                    'tiers' => [],
                ];
            }
            $itemIdToKode[(int)$row['id_item']] = $kodeKey;
        }

        // Ambil daftar harga bertingkat (Tier QTY) jika tabel tersedia
        if (!empty($itemIdToKode)
            && $this->db->table_exists('tb_pricelist_qty_values')
            && $this->db->table_exists('tb_pricelist_qty_headers')
        ) {
            $itemIds = array_keys($itemIdToKode);
            $tierRows = $this->db->query("
                SELECT
                    v.id_item,
                    h.header_label,
                    h.sort_order,
                    v.harga_nominal
                FROM tb_pricelist_qty_values v
                JOIN tb_pricelist_qty_headers h ON h.id_header = v.id_header
                WHERE v.id_item IN ?
                  AND h.is_active = 1
                  AND v.harga_nominal > 0
                ORDER BY h.sort_order ASC, v.id_value ASC
            ", [$itemIds])->result_array();

            foreach ($tierRows as $tr) {
                $itemId = (int)$tr['id_item'];
                $kodeKey = $itemIdToKode[$itemId] ?? '';
                if ($kodeKey === '' || !isset($map[$kodeKey])) {
                    continue;
                }
                // Hanya ambil tier dari id_item utama yang terpilih untuk kode barang ini
                if ((int)$map[$kodeKey]['id_item'] !== $itemId && !empty($map[$kodeKey]['tiers'])) {
                    continue;
                }
                $range = $this->_parseQtyTierRange($tr['header_label'] ?? '');
                if ($range === null) {
                    continue;
                }
                $map[$kodeKey]['tiers'][] = [
                    'label' => trim((string)($tr['header_label'] ?? '')),
                    'min_qty' => $range['min_qty'],
                    'max_qty' => $range['max_qty'],
                    'harga' => (float)$tr['harga_nominal'],
                ];
            }

            foreach ($map as &$entry) {
                if (!empty($entry['tiers'])) {
                    usort($entry['tiers'], function ($a, $b) {
                        return $a['min_qty'] <=> $b['min_qty'];
                    });
                    if ((float)$entry['harga_pricelist'] <= 0) {
                        $entry['harga_pricelist'] = (float)$entry['tiers'][0]['harga'];
                    }
                }
            }
            unset($entry);
        }

        return $map;
    }

    /**
     * Menghitung harga acuan pricelist (memperhitungkan Tier QTY jika qtyBox tersedia)
     * dan flag apakah harga jual berada di bawah pricelist.
     *
     * @param string $kdBarang
     * @param float $hargaJual
     * @param array $pricelistMap
     * @param float|null $qtyBox
     * @return array
     */
    public function resolve_pricelist_flags($kdBarang, $hargaJual, array $pricelistMap = [], $qtyBox = null)
    {
        $kodeKey = strtoupper(trim((string)$kdBarang));
        if ($kodeKey === '') {
            return ['harga_pricelist' => null, 'is_below_pricelist' => 0];
        }

        if (!isset($pricelistMap[$kodeKey])) {
            $fetched = $this->get_pricelist_map_by_kode([$kodeKey]);
            $pricelistMap = array_merge($pricelistMap, $fetched);
        }

        $entry = $pricelistMap[$kodeKey] ?? null;
        if (!$entry) {
            return ['harga_pricelist' => null, 'is_below_pricelist' => 0];
        }

        $hargaPricelist = (float)($entry['harga_pricelist'] ?? 0);
        $tiers = $entry['tiers'] ?? [];

        if (!empty($tiers) && $qtyBox !== null && (float)$qtyBox > 0) {
            $q = (float)$qtyBox;
            $matchedTier = null;
            foreach ($tiers as $tier) {
                $minOk = $q >= (float)$tier['min_qty'];
                $maxOk = ($tier['max_qty'] === null) || ($q <= (float)$tier['max_qty']);
                if ($minOk && $maxOk) {
                    $matchedTier = $tier;
                    break;
                }
            }
            if ($matchedTier !== null) {
                $hargaPricelist = (float)$matchedTier['harga'];
            } elseif ($hargaPricelist <= 0) {
                // Fallback ke tier terdekat bila di luar rentang dan tidak ada harga dasar
                $firstTier = $tiers[0];
                $lastTier = $tiers[count($tiers) - 1];
                $hargaPricelist = ($q < (float)$firstTier['min_qty'])
                    ? (float)$firstTier['harga']
                    : (float)$lastTier['harga'];
            }
        }

        if ($hargaPricelist <= 0) {
            return ['harga_pricelist' => null, 'is_below_pricelist' => 0];
        }

        $hargaJualFloat = (float)$hargaJual;
        $isBelow = ($hargaJualFloat > 0 && $hargaJualFloat + 0.0001 < $hargaPricelist) ? 1 : 0;

        return [
            'harga_pricelist' => $hargaPricelist,
            'is_below_pricelist' => $isBelow,
        ];
    }

    private function _stockBatchIdForMovement($kd_barang, $exp_date, $no_lot, $gudang_id, $qty, $mode)
    {
        $qty_col = $this->_stockQtyColumn();
        $exp_normalized = $this->_normalizeDate($exp_date);

        $this->db->select('id');
        $this->db->from('tberp_stock_batch');
        $this->db->where('kd_barang', $kd_barang);
        $this->db->where('gudang_id', $gudang_id);
        if (!empty($no_lot)) {
            $this->db->where('no_lot', $no_lot);
        }
        if (!empty($exp_normalized)) {
            $this->db->where('expired_date', $exp_normalized);
        }

        if ($mode === 'reserve') {
            $this->db->where('(' . $qty_col . ' - COALESCE(qty_reserved, 0)) >=', (float)$qty, false);
        } elseif ($mode === 'invoice') {
            $this->db->where($qty_col . ' >=', (float)$qty);
            $this->db->where('qty_reserved >=', (float)$qty);
        } elseif ($mode === 'release') {
            $this->db->where('qty_reserved >', 0);
        }

        $this->db->order_by('expired_date', 'ASC');
        $this->db->order_by('id', 'ASC');
        $this->db->limit(1);

        $row = $this->db->get()->row_array();
        return $row ? (int)$row['id'] : 0;
    }

    // ================================================================
    // GENERATE NOMOR
    // ================================================================

    /**
     * Generate No. SO — format: SO/YYYYMM/XXXX
     */
    public function generate_no_so()
    {
        $prefix = 'SO/' . date('dmy') . '/';

        $row = $this->db
            ->like('no_so', $prefix, 'after')
            ->order_by('no_so', 'DESC')
            ->limit(1)
            ->get('tbso_sales_order')
            ->row();

        if ($row) {
            $last = (int)substr($row->no_so, -4);
            return $prefix . str_pad($last + 1, 4, '0', STR_PAD_LEFT);
        }
        return $prefix . '0001';
    }

    /**
     * Memeriksa apakah gudang merupakan gudang konsinyasi.
     * Kriteria: ID gudang 13 atau nama gudang mengandung 'konsi' atau tipe 'KONSINYASI'.
     *
     * @param int|string|null $gudang_id
     * @return bool
     */
    public function is_gudang_konsinyasi($gudang_id)
    {
        if (empty($gudang_id)) {
            return false;
        }

        if ((int)$gudang_id === 13) {
            return true;
        }

        $row = $this->db->select('id_gudang, nama_gudang, tipe')
            ->where('id_gudang', (int)$gudang_id)
            ->get('tb_gudang')
            ->row_array();

        if (!$row) {
            return false;
        }

        $nama = strtolower((string)($row['nama_gudang'] ?? ''));
        $tipe = strtoupper((string)($row['tipe'] ?? ''));

        return (strpos($nama, 'konsi') !== false || $tipe === 'KONSINYASI');
    }

    /**
     * Generate No. Faktur — format:
     * - Faktur Pecahan H : H[YY][6 digit counter] (contoh: H26000001, H26000002)
     * - Faktur Umum/Lain : [prefix]INV[DDMMYY][4 digit counter]
     */
    public function generate_no_faktur($user_prefix = '')
    {
        $user_prefix = preg_replace('/[^A-Z]/', '', strtoupper((string)$user_prefix));

        if ($user_prefix === 'H') {
            // Format Faktur Pecahan H: H + 2 digit tahun + 6 digit nomor urut (e.g. H26000001, H26000002)
            $prefix  = 'H' . date('y');
            $pad_len = 6;
        } else {
            $prefix  = $user_prefix . 'INV' . date('dmy');
            $pad_len = 4;
        }

        // Bangun daftar tabel secara dinamis sesuai ketersediaan tabel di database aktif (misal admkeu)
        $unions = [
            "SELECT CAST(no_faktur AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_general_ci AS nomor
             FROM tbso_faktur_penjualan
             WHERE no_faktur LIKE ?"
        ];
        $params = [$prefix . '%'];

        if ($this->db->table_exists('tbso_faktur_z_pecah')) {
            $unions[] = "SELECT CAST(no_faktur AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_general_ci AS nomor
                         FROM tbso_faktur_z_pecah
                         WHERE no_faktur LIKE ?";
            $params[] = $prefix . '%';
        }

        if ($this->db->table_exists('tb_detail_do')) {
            $unions[] = "SELECT CAST(kd_faktur AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_general_ci AS nomor
                         FROM tb_detail_do
                         WHERE kd_faktur LIKE ?";
            $params[] = $prefix . '%';
        }

        if ($this->db->table_exists('tb_tmp_detaildo')) {
            $unions[] = "SELECT CAST(kd_faktur AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_general_ci AS nomor
                         FROM tb_tmp_detaildo
                         WHERE kd_faktur LIKE ?";
            $params[] = $prefix . '%';
        }

        $sql = "
            SELECT nomor
            FROM (
                " . implode("\n                UNION\n                ", $unions) . "
            ) faktur_terpakai
            ORDER BY nomor DESC
            LIMIT 1
        ";

        $query = $this->db->query($sql, $params);
        $row   = ($query && is_object($query)) ? $query->row() : null;

        if ($row && !empty($row->nomor)) {
            $last = (int)substr($row->nomor, -$pad_len);
            return $prefix . str_pad($last + 1, $pad_len, '0', STR_PAD_LEFT);
        }
        return $prefix . str_pad(1, $pad_len, '0', STR_PAD_LEFT);
    }

    public function is_no_faktur_used($no_faktur)
    {
        $unions = [
            "SELECT CAST(no_faktur AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_general_ci AS nomor
             FROM tbso_faktur_penjualan
             WHERE no_faktur = ?"
        ];
        $params = [$no_faktur];

        if ($this->db->table_exists('tbso_faktur_z_pecah')) {
            $unions[] = "SELECT CAST(no_faktur AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_general_ci AS nomor
                         FROM tbso_faktur_z_pecah
                         WHERE no_faktur = ?";
            $params[] = $no_faktur;
        }

        if ($this->db->table_exists('tb_detail_do')) {
            $unions[] = "SELECT CAST(kd_faktur AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_general_ci AS nomor
                         FROM tb_detail_do
                         WHERE kd_faktur = ?";
            $params[] = $no_faktur;
        }

        if ($this->db->table_exists('tb_tmp_detaildo')) {
            $unions[] = "SELECT CAST(kd_faktur AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_general_ci AS nomor
                         FROM tb_tmp_detaildo
                         WHERE kd_faktur = ?";
            $params[] = $no_faktur;
        }

        $sql = "
            SELECT nomor
            FROM (
                " . implode("\n                UNION\n                ", $unions) . "
            ) faktur_terpakai
            LIMIT 1
        ";

        $query = $this->db->query($sql, $params);
        $row   = ($query && is_object($query)) ? $query->row() : null;

        return !empty($row);
    }

    // ================================================================
    // MASTER DATA
    // ================================================================

    private function _resolveSalesNames($nama_sales)
    {
        $nama_sales = trim((string)$nama_sales);
        if ($nama_sales === '') return [];

        $names = [strtolower($nama_sales)];
        $first = strtolower(trim(explode(' ', $nama_sales)[0] ?? ''));
        if ($first !== '') $names[] = $first;

        if ($this->db->table_exists('tb_users')) {
            $uQuery = $this->db->query(
                "SELECT nama_lngkp, username FROM tb_users WHERE username = ? OR nama_lngkp = ? LIMIT 1",
                [$nama_sales, $nama_sales]
            );
            $u = ($uQuery && is_object($uQuery)) ? $uQuery->row() : null;
            if ($u) {
                if (!empty($u->nama_lngkp)) {
                    $full = strtolower(trim((string)$u->nama_lngkp));
                    $names[] = $full;
                    $firstU = strtolower(trim(explode(' ', $full)[0] ?? ''));
                    if ($firstU !== '') $names[] = $firstU;
                }
                if (!empty($u->username)) {
                    $names[] = strtolower(trim((string)$u->username));
                }
            }
        }

        if ($this->db->table_exists('tb_karyawan')) {
            $kQuery = $this->db->query(
                "SELECT nm_karyawan, username FROM tb_karyawan WHERE username = ? OR nm_karyawan = ? LIMIT 1",
                [$nama_sales, $nama_sales]
            );
            $karyawan = ($kQuery && is_object($kQuery)) ? $kQuery->row() : null;
            if ($karyawan) {
                if (!empty($karyawan->nm_karyawan)) $names[] = strtolower(trim((string)$karyawan->nm_karyawan));
                if (!empty($karyawan->username))    $names[] = strtolower(trim((string)$karyawan->username));
            }
        }

        // Mendukung variasi ejaan Sheilla pada akun dan Sheila pada master customer.
        foreach ($names as $name) {
            if (strpos($name, 'sheilla') !== false) {
                $names[] = str_replace('sheilla', 'sheila', $name);
            }
            if (strpos($name, 'sheila') !== false && strpos($name, 'sheilla') === false) {
                $names[] = str_replace('sheila', 'sheilla', $name);
            }
        }

        return array_values(array_unique(array_filter($names)));
    }

    public function get_salesman_list()
    {
        if (!$this->db->field_exists('nama_sales', 'tb_customer')) {
            return [];
        }

        $rows = $this->db->query("
            SELECT DISTINCT TRIM(nama_sales) AS nama_sales
            FROM tb_customer
            WHERE nama_sales IS NOT NULL AND TRIM(nama_sales) != ''
            ORDER BY TRIM(nama_sales) ASC
        ")->result_array();

        return array_values(array_filter(array_column($rows, 'nama_sales')));
    }

    public function get_customers($nama_sales = null)
    {
        $nama_sales = trim((string)$nama_sales);

        if ($nama_sales !== '' && $this->db->field_exists('nama_sales', 'tb_customer')) {
            $names = $this->_resolveSalesNames($nama_sales);

            $this->db->group_start();
            foreach ($names as $idx => $n) {
                if ($idx === 0) {
                    $this->db->where('LOWER(TRIM(nama_sales)) = ' . $this->db->escape($n), null, false);
                } else {
                    $this->db->or_where('LOWER(TRIM(nama_sales)) = ' . $this->db->escape($n), null, false);
                }
            }
            $this->db->group_end();
        }

        return $this->db
            ->order_by('nama_customer', 'ASC')
            ->get('tb_customer')
            ->result_array();
    }

    public function is_customer_for_sales($kd_customer, $nama_sales)
    {
        $kd_customer = trim((string)$kd_customer);
        $nama_sales  = trim((string)$nama_sales);

        if ($kd_customer === '' || $nama_sales === '') {
            return false;
        }

        if (!$this->db->field_exists('nama_sales', 'tb_customer')) {
            return true;
        }

        $names = $this->_resolveSalesNames($nama_sales);

        $this->db->where('kd_customer', $kd_customer);
        $this->db->group_start();
        foreach ($names as $idx => $n) {
            if ($idx === 0) {
                $this->db->where('LOWER(TRIM(nama_sales)) = ' . $this->db->escape($n), null, false);
            } else {
                $this->db->or_where('LOWER(TRIM(nama_sales)) = ' . $this->db->escape($n), null, false);
            }
        }
        $this->db->group_end();

        return $this->db->count_all_results('tb_customer') > 0;
    }

    public function get_customer($id)
    {
        return $this->db->get_where('tb_customer', ['id' => $id])->row_array();
    }

    public function get_gudang_list()
    {
        return $this->db
            ->where('is_active', 1)
            // Sales Order hanya menggunakan gudang induk utama dan gudang konsinyasi.
            ->where_in('id_gudang', [2, 13])
            ->order_by('nama_gudang', 'ASC')
            ->get('tb_gudang')
            ->result_array();
    }

    /**
     * Memeriksa apakah gudang boleh digunakan untuk membuat atau mengubah SO.
     */
    public function is_gudang_sales_order_allowed($gudang_id)
    {
        if (empty($gudang_id)) {
            return false;
        }

        foreach ($this->get_gudang_list() as $gudang) {
            if ((string)$gudang['id_gudang'] === (string)$gudang_id) {
                return true;
            }
        }

        return false;
    }

    public function get_tax_list()
    {
        if (!$this->db->table_exists('tb_set_tax')) {
            return [
                ['id_tax' => 1, 'nm_tax' => 'PPN 11%', 'nilai_tax' => 11]
            ];
        }
        $q = $this->db->order_by('nm_tax', 'ASC')->get('tb_set_tax');
        return ($q && is_object($q)) ? $q->result_array() : [];
    }

    // ================================================================
    // MASTER BARANG
    // ================================================================

    public function get_detail_barang($kd_barang)
    {
        $row = $this->db->get_where('tbpo_barang', ['kode_barang' => $kd_barang])->row_array();
        if (!$row) return null;
        return $this->_normalize_barang($row);
    }

    private function _get_master_bulk(array $kd_list)
    {
        if (empty($kd_list)) return [];
        $unique_kds = array_values(array_unique(array_filter($kd_list)));
        if (empty($unique_kds)) return [];

        $rows = $this->db->where_in('kode_barang', $unique_kds)
            ->get('tbpo_barang')
            ->result_array();

        $satuanMap = [];
        if ($this->db->field_exists('satuan_qty', 'tbpo_barang') && $this->db->table_exists('tbpo_satuan')) {
            $satuanRows = $this->db->select('b.kode_barang, s.nm_satuan')
                ->from('tbpo_barang b')
                ->join('tbpo_satuan s', 's.id_satuan = b.satuan_qty', 'left')
                ->where_in('b.kode_barang', $unique_kds)
                ->get()->result_array();
            foreach ($satuanRows as $satuanRow) {
                $satuanMap[$satuanRow['kode_barang']] = trim((string)($satuanRow['nm_satuan'] ?? ''));
            }
        }

        // Fetch HPP from tb_lpb_detail for these items jika tabel tersedia
        $hpp_map = [];
        if ($this->db->table_exists('tb_lpb_detail')) {
            $lpb_q = $this->db->query("
                SELECT d.kd_barang, d.harga_satuan
                FROM tb_lpb_detail d
                JOIN (
                    SELECT kd_barang, MAX(id_detail_lpb) AS max_id
                    FROM tb_lpb_detail
                    WHERE kd_barang IN ? AND COALESCE(harga_satuan, 0) > 0
                    GROUP BY kd_barang
                ) latest ON d.id_detail_lpb = latest.max_id
            ", [$unique_kds]);
            $lpb_rows = ($lpb_q && is_object($lpb_q)) ? $lpb_q->result_array() : [];

            foreach ($lpb_rows as $lr) {
                $hpp_map[$lr['kd_barang']] = (float)$lr['harga_satuan'];
            }
        }

        $map = [];
        foreach ($rows as $r) {
            $kd = $r['kode_barang'];
            $normalized = $this->_normalize_barang($r);
            $normalized['produk_fokus'] = trim((string)($r['produk_fokus'] ?? '-')) ?: '-';
            if (!empty($satuanMap[$kd])) {
                $normalized['satuan'] = $satuanMap[$kd];
            }
            if (isset($hpp_map[$kd]) && $hpp_map[$kd] > 0) {
                $normalized['hpp'] = $hpp_map[$kd];
            }
            $map[$kd] = $normalized;
        }
        return $map;
    }

    private function _normalize_barang(array $row)
    {
        $berat = 0;
        foreach (['berat', 'berat_gram', 'weight', 'berat_satuan', 'gr'] as $c) {
            if (array_key_exists($c, $row) && $row[$c] !== null && $row[$c] !== '') {
                $berat = (float)$row[$c];
                break;
            }
        }
        $kubikasi = (float)($row['kubikasi'] ?? 0);
        $hpp = 0;
        foreach (['hpp', 'harga_pokok', 'cost', 'cogs', 'h_pokok'] as $c) {
            if (array_key_exists($c, $row) && $row[$c] !== null && $row[$c] !== '') {
                $hpp = (float)$row[$c];
                break;
            }
        }

        $kotak = (int)($row['kotak'] ?? 0);
        $pcs = (int)($row['pcs'] ?? 0);
        $dus = (int)($row['dus'] ?? 0);

        $isi = 0;
        foreach (['isi_per_box', 'isi_box', 'qty_isi', 'isi', 'qty_per_box', 'jumlah_isi'] as $c) {
            if (array_key_exists($c, $row) && (int)$row[$c] > 0) {
                $isi = (int)$row[$c];
                break;
            }
        }
        if ($isi < 1 && $kotak > 0 && $pcs > 0 && $dus > 0) $isi = $kotak * $pcs * $dus;
        if ($isi < 1) $isi = 1;

        $satuan = '';
        foreach (['nm_satuan', 'satuan', 'unit', 'uom', 'satuan_kecil'] as $c) {
            if (!empty($row[$c])) {
                $satuan = (string)$row[$c];
                break;
            }
        }

        $row['berat_gram']  = $berat;
        $row['kubikasi_m3'] = $kubikasi;
        $row['hpp']         = $hpp;
        $row['kotak']       = $kotak;
        $row['pcs']         = $pcs;
        $row['dus']         = $dus;
        $row['isi_per_box'] = $isi;
        $row['satuan']      = $satuan;

        return $row;
    }

    // ================================================================
    // STOK
    // ================================================================

    public function get_available_stock_with_dimensi($gudang_id = null, $kd_barang = null, $exclude_id_so = null)
    {
        $gudang_id_str = !empty($gudang_id) ? (string)$gudang_id : null;
        $qty_col = $this->_stockQtyColumn();
        $exclude_so = $exclude_id_so
            ? $this->db->get_where('tbso_sales_order', ['id_so' => $exclude_id_so])->row_array()
            : null;

        $this->db->select('sb.id AS stock_batch_id, sb.kd_barang, sb.gudang_id, sb.no_lot, sb.expired_date,
                           sb.' . $qty_col . ' AS qty_on_hand,
                           COALESCE(sb.qty_reserved, 0) AS qty_reserved,
                           (sb.' . $qty_col . ' - COALESCE(sb.qty_reserved, 0)) AS available_stock,
                           mb.nama_barang AS nama_barang', false);
        $this->db->from('tberp_stock_batch sb');
        $this->db->join(
            'tbpo_barang mb',
            'CONVERT(mb.kode_barang USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(sb.kd_barang USING utf8mb4) COLLATE utf8mb4_general_ci',
            'left',
            false
        );

        if (!empty($kd_barang))     $this->db->where('sb.kd_barang', $kd_barang);
        if (!empty($gudang_id_str)) {
            $this->db->where(
                "CAST(sb.gudang_id AS CHAR) = CAST('" . $this->db->escape_str($gudang_id_str) . "' AS CHAR)"
            );
        }

        $this->db->order_by('sb.kd_barang', 'ASC');
        $this->db->order_by('sb.expired_date', 'ASC');
        $this->db->order_by('sb.no_lot', 'ASC');
        $this->db->order_by('sb.id', 'ASC');

        $stockQuery = $this->db->get();
        if ($stockQuery === false) return [];
        $stocks = $stockQuery->result_array();

        if (empty($stocks)) return [];

        $satuanMap = [];
        if ($this->db->field_exists('satuan_qty', 'tbpo_barang') && $this->db->table_exists('tbpo_satuan')) {
            $satuanRows = $this->db->select('b.kode_barang, s.nm_satuan')
                ->from('tbpo_barang b')
                ->join('tbpo_satuan s', 's.id_satuan = b.satuan_qty', 'left')
                ->where_in('b.kode_barang', array_values(array_unique(array_column($stocks, 'kd_barang'))))
                ->get()->result_array();
            foreach ($satuanRows as $satuanRow) {
                $satuanMap[$satuanRow['kode_barang']] = trim((string)($satuanRow['nm_satuan'] ?? ''));
            }
        }

        $master = $this->_get_master_bulk(array_column($stocks, 'kd_barang'));

        // Harga pokok yang ditampilkan/dibawa ke SO mengikuti moving average
        // Kartu Stok Gudang. Jangan memakai harga LPB terakhir dari master bulk.
        $this->load->model('M_PenyesuaianBarang');
        $average_hpp_map = [];
        foreach (array_unique(array_column($stocks, 'kd_barang')) as $stock_kd_barang) {
            $stock_kd_barang = trim((string)$stock_kd_barang);
            if ($stock_kd_barang === '') {
                continue;
            }
            $average_hpp_map[$stock_kd_barang] = (float)$this->M_PenyesuaianBarang->get_item_hpp(
                $stock_kd_barang,
                $gudang_id
            );
        }

        foreach ($stocks as &$row) {
            $kd = $row['kd_barang'];
            $m  = $master[$kd] ?? [];

            if (empty($row['nama_barang']) && !empty($m['nama_barang'])) {
                $row['nama_barang'] = $m['nama_barang'];
            }

            $row['berat_gram']  = $m['berat_gram']  ?? 0;
            $row['kubikasi_m3'] = $m['kubikasi_m3'] ?? 0;
            $uses_average_hpp   = strtoupper(trim((string)($m['hpp_average'] ?? 'T'))) === 'T';
            $row['hpp']         = $uses_average_hpp && !empty($average_hpp_map[$kd])
                ? $average_hpp_map[$kd]
                : ($m['hpp'] ?? 0);
            $row['kotak']       = $m['kotak']       ?? 0;
            $row['pcs']         = $m['pcs']         ?? 0;
            $row['dus']         = $m['dus']         ?? 0;
            $row['isi_per_box'] = $m['isi_per_box'] ?? 1;
            $row['satuan']      = $satuanMap[$kd] ?? ($m['satuan'] ?? ($row['satuan'] ?? ''));
            $produkFokus = strtoupper(trim((string)($m['produk_fokus'] ?? '-')));
            $row['produk_fokus'] = $produkFokus !== '' ? $produkFokus : '-';
            $row['tempo_hari'] = $this->is_gudang_konsinyasi($row['gudang_id'] ?? $gudang_id)
                ? 90
                : (in_array($row['produk_fokus'], ['A', 'B', 'C'], true) ? 60 : 30);

            if (isset($row['expired_date'])) {
                $row['exp_date'] = $this->_normalizeDate($row['expired_date']);
                $row['gudang']   = (string)($row['gudang_id'] ?? '');
            } else {
                $row['exp_date'] = $this->_normalizeDate($row['exp_date'] ?? '');
                $row['gudang']   = (string)($row['gudang'] ?? '');
            }

            $row['gudang_id'] = (string)($row['gudang_id'] ?? $row['gudang'] ?? '');

            $own_reserved = 0;
            if ($exclude_so && (string)($exclude_so['gudang_id'] ?? '') === (string)($row['gudang_id'] ?? '')) {
                $own_reserved = $this->_reserved_qty_for_so_batch(
                    $exclude_id_so,
                    $row['kd_barang'],
                    $row['exp_date'] ?? $row['expired_date'] ?? '',
                    $row['no_lot'] ?? null
                );
            }

            $av  = (float)($row['available_stock'] ?? 0) + $own_reserved;
            if ($av <= 0) {
                $row = null;
                continue;
            }

            $row['own_reserved_stock'] = $own_reserved;
            $row['available_stock']    = $av;
            $isi = max(1, (int)$row['isi_per_box']);

            $row['available_box']  = (int)floor($av / $isi);
            $row['available_ecer'] = (int)fmod($av, $isi);
        }
        unset($row);

        return array_values(array_filter($stocks));
    }

    /**
     * Cek stok satu item dari tberp_stock_batch.
     */
    public function cek_stock($kd_barang, $exp_date, $gudang_id, $no_lot = null)
    {
        $ymd = $this->_normalizeDate($exp_date);
        $qty_col = $this->_stockQtyColumn();

        $sql = "SELECT kd_barang,
                       MAX(gudang_id) AS gudang_id,
                       " . (!empty($no_lot) ? "MAX(no_lot)" : "NULL") . " AS no_lot,
                       expired_date,
                       SUM({$qty_col}) AS qty_on_hand,
                       SUM(COALESCE(qty_reserved, 0)) AS qty_reserved,
                       (SUM({$qty_col}) - SUM(COALESCE(qty_reserved, 0))) AS available_stock
                FROM tberp_stock_batch
                WHERE kd_barang = ? AND expired_date = ?";
        $params = [$kd_barang, $ymd];

        if (!empty($gudang_id)) {
            $sql .= " AND gudang_id = ?";
            $params[] = $gudang_id;
        }

        if (!empty($no_lot)) {
            $sql .= " AND no_lot = ?";
            $params[] = $no_lot;
        }

        $sql .= " GROUP BY kd_barang, expired_date
                LIMIT 1";
        return $this->db->query($sql, $params)->row_array();
    }

    // ================================================================
    // LIST SO
    // ================================================================

    public function get_all_so($filter = [])
    {
        if (!empty($filter['create_by'])) {
            $salesNames = $this->_resolveSalesNames($filter['create_by']);
        }
        $this->db->select('
            so.*,
            c.nama_customer,
            c.regional,
            c.kd_rute AS customer_kd_rute,
            COUNT(sd.id)                                                        AS jumlah_item,
            SUM(CASE WHEN (sd.qty - COALESCE(sd.qty_faktur, 0)) <= 0
                    THEN 1 ELSE 0 END)                                         AS jumlah_item_diterima,
            COALESCE(SUM(sd.qty), 0)                                            AS total_qty_order,
            COALESCE(SUM(sd.qty_faktur), 0)                                     AS total_qty_faktur,
            COALESCE(SUM(GREATEST(sd.qty - COALESCE(sd.qty_faktur, 0), 0)), 0)   AS total_qty_outstanding
        ');
        $this->db->from('tbso_sales_order so');
        $this->db->join(
            'tb_customer c',
            'c.kd_customer COLLATE utf8mb4_unicode_ci = so.kd_customer COLLATE utf8mb4_unicode_ci',
            'left',
            false
        );
        $this->db->join('tbso_sales_order_detail sd', 'sd.id_so = so.id_so', 'left');
        $this->db->where("(so.so_source IS NULL OR so.so_source != 'EXTERNAL_Z')", null, false);

        if (!empty($filter['status']))      $this->db->where('so.status', $filter['status']);
        if (!empty($filter['exclude_status'])) {
            $exclude_status = is_array($filter['exclude_status']) ? $filter['exclude_status'] : [$filter['exclude_status']];
            $this->db->where_not_in('so.status', array_filter($exclude_status));
        }
        if (!empty($filter['date1']))       $this->db->where('so.tanggal_transaksi >=', $filter['date1']);
        if (!empty($filter['date2']))       $this->db->where('so.tanggal_transaksi <=', $filter['date2']);
        if (!empty($filter['customer_id'])) $this->db->where('c.id', $filter['customer_id']);
        if (!empty($filter['create_by'])) {
            if (!empty($salesNames)) {
                $this->db->group_start();
                foreach ($salesNames as $idx => $sn) {
                    if ($idx === 0) {
                        $this->db->where('LOWER(TRIM(so.create_by)) = ' . $this->db->escape($sn), null, false);
                    } else {
                        $this->db->or_where('LOWER(TRIM(so.create_by)) = ' . $this->db->escape($sn), null, false);
                    }
                }
                $this->db->group_end();
            } else {
                $this->db->where('so.create_by', $filter['create_by']);
            }
        }

        $this->db->group_by(['so.id_so', 'c.nama_customer', 'c.regional', 'c.kd_rute']);
        $this->db->order_by('so.tanggal_transaksi', 'DESC');
        $this->db->order_by('so.id_so', 'DESC');

        $query = $this->db->get();
        if ($query === false) {
            log_message('error', 'Gagal memuat daftar Sales Order karena query database tidak berhasil.');
            return [];
        }

        return $query->result_array();
    }

    public function get_admin_sc_ready_so($filter = [])
    {
        if (!empty($filter['create_by'])) {
            $salesNames = $this->_resolveSalesNames($filter['create_by']);
        }
        $this->db->select('
            so.*,
            c.nama_customer,
            c.nama_kios,
            c.regional,
            c.kd_rute AS customer_kd_rute,
            COUNT(sd.id) AS jumlah_item,
            SUM(CASE WHEN GREATEST(COALESCE(sd.qty_siap_faktur, sd.qty) - COALESCE(sd.qty_faktur, 0), 0) > 0
                THEN 1 ELSE 0 END) AS jumlah_item_siap_faktur,
            SUM(CASE WHEN COALESCE(sd.checker_loaded, 0) = 2 THEN 1 ELSE 0 END) AS jumlah_item_ditolak,
            COALESCE(SUM(sd.qty), 0) AS total_qty_order,
            COALESCE(SUM(sd.qty_faktur), 0) AS total_qty_faktur,
            COALESCE(SUM(GREATEST(sd.qty - COALESCE(sd.qty_faktur, 0), 0)), 0) AS total_qty_outstanding,
            COALESCE(SUM(GREATEST(COALESCE(sd.qty_siap_faktur, sd.qty) - COALESCE(sd.qty_faktur, 0), 0)), 0) AS total_qty_siap_faktur,
            COALESCE(SUM(COALESCE(sd.qty_tidak_terkirim, 0)), 0) AS total_qty_tidak_terkirim,
            (
                SELECT COUNT(*)
                FROM tbso_faktur_penjualan fp
                WHERE fp.id_so = so.id_so
                AND fp.status <> \'cancelled\'
            ) AS jumlah_faktur,
            (
                SELECT fp.id_faktur
                FROM tbso_faktur_penjualan fp
                WHERE fp.id_so = so.id_so
                AND fp.status <> \'cancelled\'
                ORDER BY fp.create_at DESC, fp.id_faktur DESC
                LIMIT 1
            ) AS latest_id_faktur
        ');
        $this->db->from('tbso_sales_order so');
        $this->db->join(
            'tb_customer c',
            'c.kd_customer COLLATE utf8mb4_unicode_ci = so.kd_customer COLLATE utf8mb4_unicode_ci',
            'left',
            false
        );
        $this->db->join('tbso_sales_order_detail sd', 'sd.id_so = so.id_so', 'left');
        $this->db->group_start();
        $this->db->where('so.status', 'siap_faktur');
        if (!empty($filter['online_direct'])) {
            $this->db->or_group_start();
            $this->db->where('so.status', 'open');
            $this->db->where('so.so_source', 'ONLINE');
            $this->db->where("COALESCE(TRIM(so.kd_rute), '') = ''", null, false);
            $this->db->where("UPPER(TRIM(COALESCE(c.kd_rute, ''))) = 'OL SHOP'", null, false);
            $this->db->group_end();
        }
        $this->db->group_end();
        $this->db->where("(so.so_source IS NULL OR so.so_source != 'LOBY')", null, false);

        if (!empty($filter['date1']))       $this->db->where('so.tanggal_transaksi >=', $filter['date1']);
        if (!empty($filter['date2']))       $this->db->where('so.tanggal_transaksi <=', $filter['date2']);
        if (!empty($filter['customer_id'])) $this->db->where('c.id', $filter['customer_id']);
        if (!empty($filter['create_by'])) {
            if (!empty($salesNames)) {
                $this->db->group_start();
                foreach ($salesNames as $idx => $sn) {
                    if ($idx === 0) {
                        $this->db->where('LOWER(TRIM(so.create_by)) = ' . $this->db->escape($sn), null, false);
                    } else {
                        $this->db->or_where('LOWER(TRIM(so.create_by)) = ' . $this->db->escape($sn), null, false);
                    }
                }
                $this->db->group_end();
            } else {
                $this->db->where('so.create_by', $filter['create_by']);
            }
        }

        if (!empty($filter['kd_rute'])) {
            $this->db->where(
                "COALESCE(NULLIF(so.kd_rute, ''), c.kd_rute) = " . $this->db->escape($filter['kd_rute']),
                null,
                false
            );
        }

        $this->db->group_by(['so.id_so', 'c.nama_customer', 'c.nama_kios', 'c.regional', 'c.kd_rute']);
        $this->db->having('total_qty_siap_faktur >', 0);
        $this->db->order_by('so.update_at', 'DESC');
        $this->db->order_by('so.tanggal_transaksi', 'DESC');

        return $this->db->get()->result_array();
    }

    public function get_admin_sc_faktur_selesai($filter = [])
    {
        $detail_summary = "
            SELECT
                id_faktur,
                COUNT(*) AS total_barang,
                COALESCE(SUM(qty), 0) AS total_qty,
                COALESCE(SUM(total_harga / (1 + COALESCE(pajak, 0) / 100)), 0) AS total_nilai_faktur,
                COALESCE(SUM(total_harga - (total_harga / (1 + COALESCE(pajak, 0) / 100))), 0) AS total_pajak,
                COALESCE(SUM(total_harga), 0) AS grand_total
            FROM tbso_faktur_detail
            GROUP BY id_faktur
        ";

        // Subquery: hitung item ditolak (checker_loaded=2) per SO
        $ditolak_summary = "
            SELECT id_so,
                   SUM(CASE WHEN COALESCE(checker_loaded, 0) = 2 THEN 1 ELSE 0 END) AS jumlah_item_ditolak,
                   COALESCE(SUM(COALESCE(qty_tidak_terkirim, 0)), 0) AS total_qty_tidak_terkirim
            FROM tbso_sales_order_detail
            GROUP BY id_so
        ";

        if (!empty($filter['create_by'])) {
            $salesNames = $this->_resolveSalesNames($filter['create_by']);
        }
        $this->db->select('
            f.*,
            so.id_so,
            so.kd_rute AS so_kd_rute,
            c.nama_customer,
            c.nama_kios,
            c.regional,
            c.kd_rute AS customer_kd_rute,
            COALESCE(fs.total_barang, 0) AS total_barang,
            COALESCE(fs.total_qty, 0) AS total_qty,
            COALESCE(fs.total_nilai_faktur, 0) AS total_nilai_faktur,
            COALESCE(fs.total_pajak, 0) AS total_pajak,
            COALESCE(fs.grand_total, 0) AS grand_total,
            COALESCE(ds.jumlah_item_ditolak, 0) AS jumlah_item_ditolak,
            COALESCE(ds.total_qty_tidak_terkirim, 0) AS total_qty_tidak_terkirim
        ');
        $this->db->from('tbso_faktur_penjualan f');
        $this->db->join('tbso_sales_order so', 'so.id_so = f.id_so', 'left');
        $this->db->join('tb_customer c', 'c.kd_customer = f.kd_customer', 'left');
        $this->db->join('(' . $detail_summary . ') fs', 'fs.id_faktur = f.id_faktur', 'left');
        $this->db->join('(' . $ditolak_summary . ') ds', 'ds.id_so = f.id_so', 'left');
        $this->db->where_not_in('f.status', ['draft', 'cancelled']);

        if (!empty($filter['date1']))       $this->db->where('f.tanggal_faktur >=', $filter['date1']);
        if (!empty($filter['date2']))       $this->db->where('f.tanggal_faktur <=', $filter['date2']);
        if (!empty($filter['customer_id'])) $this->db->where('c.id', $filter['customer_id']);
        if (!empty($filter['create_by'])) {
            if (!empty($salesNames)) {
                $this->db->group_start();
                foreach ($salesNames as $idx => $sn) {
                    if ($idx === 0) {
                        $this->db->where('LOWER(TRIM(f.create_by)) = ' . $this->db->escape($sn), null, false);
                    } else {
                        $this->db->or_where('LOWER(TRIM(f.create_by)) = ' . $this->db->escape($sn), null, false);
                    }
                }
                $this->db->group_end();
            } else {
                $this->db->where('f.create_by', $filter['create_by']);
            }
        }
        if (!empty($filter['kd_rute'])) {
            $this->db->where(
                "COALESCE(NULLIF(so.kd_rute, ''), c.kd_rute) = " . $this->db->escape($filter['kd_rute']),
                null,
                false
            );
        }

        $this->db->order_by('f.tanggal_faktur', 'DESC');
        $this->db->order_by('f.create_at', 'DESC');
        $this->db->order_by('f.id_faktur', 'DESC');

        return $this->db->get()->result_array();
    }

    public function get_so_rute_summary($filter = [])
    {
        $where = "WHERE COALESCE(NULLIF(so.kd_rute COLLATE utf8mb4_unicode_ci, ''), '') <> '' AND LOWER(TRIM(so.kd_rute)) <> 'ol shop' AND so.status IN ('open', 'partial') AND (COALESCE(so.so_source, 'SALES') <> 'ONLINE' OR COALESCE(TRIM(c.nama_kios), '') <> '' OR COALESCE(so.id_trip, 0) > 0 OR COALESCE(NULLIF(so.kd_rute, ''), '') <> '')";
        $params = [];

        if (!empty($filter['create_by'])) {
            $salesNames = $this->_resolveSalesNames($filter['create_by']);
            if (!empty($salesNames)) {
                $escaped = array_map([$this->db, 'escape'], $salesNames);
                $where .= " AND LOWER(TRIM(so.create_by)) IN (" . implode(',', $escaped) . ")";
            } else {
                $where .= " AND so.create_by = ?";
                $params[] = $filter['create_by'];
            }
        }

        $sql = "
            SELECT
                r.kd_rute,
                COALESCE(NULLIF(r.keterangan, ''), r.kd_rute) AS nama_rute,
                COALESCE(p.total_so, 0) AS total_so,
                COALESCE(p.total_tonase, 0) AS total_tonase,
                COALESCE(p.total_kubikasi, 0) AS total_kubikasi,
                COALESCE(p.total_qty_order, 0) AS total_qty_order,
                COALESCE(p.total_qty_faktur, 0) AS total_qty_faktur,
                COALESCE(p.total_qty_outstanding, 0) AS total_qty_outstanding
            FROM tb_rutecs r
            LEFT JOIN (
                SELECT
                    x.kd_rute,
                    COUNT(*) AS total_so,
                    ROUND(COALESCE(SUM(x.total_tonase), 0), 3) AS total_tonase,
                    ROUND(COALESCE(SUM(x.total_kubikasi), 0), 4) AS total_kubikasi,
                    ROUND(COALESCE(SUM(x.total_qty_order), 0), 2) AS total_qty_order,
                    ROUND(COALESCE(SUM(x.total_qty_faktur), 0), 2) AS total_qty_faktur,
                    ROUND(COALESCE(SUM(x.total_qty_outstanding), 0), 2) AS total_qty_outstanding
                FROM (
                    SELECT
                        NULLIF(so.kd_rute COLLATE utf8mb4_unicode_ci, '') AS kd_rute,
                        so.id_so,
                        COALESCE(so.total_tonase, 0) AS total_tonase,
                        COALESCE(so.total_kubikasi, 0) AS total_kubikasi,
                        COALESCE(d.total_qty_order, 0) AS total_qty_order,
                        COALESCE(d.total_qty_faktur, 0) AS total_qty_faktur,
                        COALESCE(d.total_qty_outstanding, 0) AS total_qty_outstanding
                    FROM tbso_sales_order so
                    LEFT JOIN tb_customer c ON c.kd_customer COLLATE utf8mb4_unicode_ci = so.kd_customer COLLATE utf8mb4_unicode_ci
                    LEFT JOIN (
                        SELECT
                            id_so,
                            SUM(qty) AS total_qty_order,
                            SUM(COALESCE(qty_faktur, 0)) AS total_qty_faktur,
                            SUM(GREATEST(qty - COALESCE(qty_faktur, 0), 0)) AS total_qty_outstanding
                        FROM tbso_sales_order_detail
                        GROUP BY id_so
                    ) d ON d.id_so = so.id_so
                    {$where}
                ) x
                GROUP BY x.kd_rute
            ) p ON p.kd_rute COLLATE utf8mb4_unicode_ci = r.kd_rute COLLATE utf8mb4_unicode_ci
            ORDER BY
                COALESCE(p.total_so, 0) DESC,
                COALESCE(p.total_tonase, 0) DESC,
                COALESCE(p.total_kubikasi, 0) DESC,
                r.kd_rute ASC
        ";

        return $this->db->query($sql, $params)->result_array();
    }

    public function get_so_by_rute($kd_rute = '', $filter = [])
    {
        $kd_rute = trim((string)$kd_rute);
        if ($kd_rute === '') {
            return [];
        }

        $params = [$kd_rute];
        $where = "WHERE (so.so_source IS NULL OR so.so_source != 'LOBY') AND so.kd_rute = ? AND LOWER(TRIM(so.kd_rute)) <> 'ol shop' AND so.status IN ('open', 'partial') AND (COALESCE(so.so_source, 'SALES') <> 'ONLINE' OR COALESCE(TRIM(c.nama_kios), '') <> '' OR COALESCE(so.id_trip, 0) > 0 OR COALESCE(NULLIF(so.kd_rute, ''), '') <> '')";

        if (!empty($filter['create_by'])) {
            $salesNames = $this->_resolveSalesNames($filter['create_by']);
            if (!empty($salesNames)) {
                $escaped = array_map([$this->db, 'escape'], $salesNames);
                $where .= " AND LOWER(TRIM(so.create_by)) IN (" . implode(',', $escaped) . ")";
            } else {
                $where .= " AND so.create_by = ?";
                $params[] = $filter['create_by'];
            }
        }

        $sql = "
            SELECT
                so.id_so,
                so.no_so,
                so.tanggal_transaksi,
                so.status,
                so.customer_name,
                so.create_by,
                so.total_tonase,
                so.total_kubikasi,
                c.nama_customer,
                c.nama_kios,
                c.regional,
                so.kd_rute AS so_kd_rute,
                so.kd_rute AS kd_rute,
                c.kd_rute AS customer_kd_rute,
                COALESCE(r.keterangan, so.kd_rute) AS nama_rute,
                COALESCE(d.jumlah_item, 0) AS jumlah_item,
                COALESCE(d.jumlah_item_diterima, 0) AS jumlah_item_diterima,
                COALESCE(d.total_qty_order, 0) AS total_qty_order,
                COALESCE(d.total_qty_faktur, 0) AS total_qty_faktur,
                COALESCE(d.total_qty_outstanding, 0) AS total_qty_outstanding,
                COALESCE(d.total_qty_tidak_terkirim, 0) AS total_qty_tidak_terkirim,
                COALESCE(d.verifikasi_loading_notes, '') AS verifikasi_loading_notes
            FROM tbso_sales_order so
            LEFT JOIN tb_customer c ON c.kd_customer = so.kd_customer
            LEFT JOIN tb_rutecs r ON r.kd_rute COLLATE utf8mb4_general_ci = so.kd_rute COLLATE utf8mb4_general_ci
            LEFT JOIN (
                SELECT
                    id_so,
                    COUNT(id) AS jumlah_item,
                    SUM(CASE WHEN (qty - COALESCE(qty_faktur, 0)) <= 0 THEN 1 ELSE 0 END) AS jumlah_item_diterima,
                    SUM(qty) AS total_qty_order,
                    SUM(COALESCE(qty_faktur, 0)) AS total_qty_faktur,
                    SUM(GREATEST(qty - COALESCE(qty_faktur, 0), 0)) AS total_qty_outstanding,
                    SUM(COALESCE(qty_tidak_terkirim, 0)) AS total_qty_tidak_terkirim,
                    GROUP_CONCAT(
                        DISTINCT NULLIF(TRIM(verifikasi_loading_note), '')
                        ORDER BY id ASC
                        SEPARATOR '\n'
                    ) AS verifikasi_loading_notes
                FROM tbso_sales_order_detail
                GROUP BY id_so
            ) d ON d.id_so = so.id_so
            {$where}
            ORDER BY so.tanggal_transaksi DESC, so.no_so DESC
        ";

        return $this->db->query($sql, $params)->result_array();
    }

    public function get_open_so_for_routing($filter = [])
    {
        $where = "WHERE (so.so_source IS NULL OR so.so_source != 'LOBY') AND LOWER(TRIM(COALESCE(so.kd_rute, ''))) <> 'ol shop' AND (
            (so.status = 'open' AND COALESCE(so.kd_rute, '') = '')
            OR (so.status = 'partial' AND COALESCE(so.kd_rute, '') = '')
            OR (so.status IN ('siap_faktur', 'partial') AND COALESCE(d.total_qty_tidak_terkirim, 0) > 0)
        ) AND (COALESCE(so.so_source, 'SALES') <> 'ONLINE' OR (COALESCE(NULLIF(so.kd_rute, ''), '') <> '' AND LOWER(TRIM(so.kd_rute)) <> 'ol shop'))";
        $params = [];

        if (!empty($filter['create_by'])) {
            $salesNames = $this->_resolveSalesNames($filter['create_by']);
            if (!empty($salesNames)) {
                $escaped = array_map([$this->db, 'escape'], $salesNames);
                $where .= " AND LOWER(TRIM(so.create_by)) IN (" . implode(',', $escaped) . ")";
            } else {
                $where .= " AND so.create_by = ?";
                $params[] = $filter['create_by'];
            }
        }
        if (!empty($filter['customer_kd_rute'])) {
            $where .= " AND c.kd_rute = ?";
            $params[] = $filter['customer_kd_rute'];
        }

        $sql = "
            SELECT
                so.id_so,
                so.no_so,
                so.tanggal_transaksi,
                so.status,
                so.customer_name,
                so.create_by,
                so.total_tonase,
                so.total_kubikasi,
                c.nama_customer,
                c.nama_kios,
                c.regional,
                so.kd_rute AS so_kd_rute,
                so.kd_rute AS kd_rute,
                c.kd_rute AS customer_kd_rute,
                COALESCE(r.keterangan, so.kd_rute) AS nama_rute,
                COALESCE(d.jumlah_item, 0) AS jumlah_item,
                COALESCE(d.jumlah_item_diterima, 0) AS jumlah_item_diterima,
                COALESCE(d.total_qty_order, 0) AS total_qty_order,
                COALESCE(d.total_qty_faktur, 0) AS total_qty_faktur,
                COALESCE(d.total_qty_outstanding, 0) AS total_qty_outstanding,
                COALESCE(d.total_qty_tidak_terkirim, 0) AS total_qty_tidak_terkirim,
                COALESCE(d.verifikasi_loading_notes, '') AS verifikasi_loading_notes
            FROM tbso_sales_order so
            LEFT JOIN tb_customer c ON c.kd_customer = so.kd_customer
            LEFT JOIN tb_rutecs r ON r.kd_rute COLLATE utf8mb4_general_ci = so.kd_rute COLLATE utf8mb4_general_ci
            LEFT JOIN (
                SELECT
                    id_so,
                    COUNT(id) AS jumlah_item,
                    SUM(CASE WHEN (qty - COALESCE(qty_faktur, 0)) <= 0 THEN 1 ELSE 0 END) AS jumlah_item_diterima,
                    SUM(qty) AS total_qty_order,
                    SUM(COALESCE(qty_faktur, 0)) AS total_qty_faktur,
                    SUM(GREATEST(qty - COALESCE(qty_faktur, 0), 0)) AS total_qty_outstanding,
                    SUM(COALESCE(qty_tidak_terkirim, 0)) AS total_qty_tidak_terkirim,
                    GROUP_CONCAT(
                        DISTINCT NULLIF(TRIM(verifikasi_loading_note), '')
                        ORDER BY id ASC
                        SEPARATOR '\n'
                    ) AS verifikasi_loading_notes
                FROM tbso_sales_order_detail
                GROUP BY id_so
            ) d ON d.id_so = so.id_so
            {$where}
            ORDER BY
                CASE WHEN so.status = 'open' THEN 0 ELSE 1 END ASC,
                so.tanggal_transaksi DESC,
                so.no_so DESC
        ";

        return $this->db->query($sql, $params)->result_array();
    }

    public function count_open_so_for_routing($filter = [])
    {
        $where = "WHERE (so.so_source IS NULL OR so.so_source != 'LOBY') AND LOWER(TRIM(COALESCE(so.kd_rute, ''))) <> 'ol shop' AND (
            (so.status = 'open' AND COALESCE(so.kd_rute, '') = '')
            OR (so.status = 'partial' AND COALESCE(so.kd_rute, '') = '')
            OR (so.status IN ('siap_faktur', 'partial') AND COALESCE(d.total_qty_tidak_terkirim, 0) > 0)
        ) AND (COALESCE(so.so_source, 'SALES') <> 'ONLINE' OR (COALESCE(NULLIF(so.kd_rute, ''), '') <> '' AND LOWER(TRIM(so.kd_rute)) <> 'ol shop'))";
        $params = [];
        if (!empty($filter['create_by'])) {
            $salesNames = $this->_resolveSalesNames($filter['create_by']);
            if (!empty($salesNames)) {
                $escaped = array_map([$this->db, 'escape'], $salesNames);
                $where .= " AND LOWER(TRIM(so.create_by)) IN (" . implode(',', $escaped) . ")";
            } else {
                $where .= " AND so.create_by = ?";
                $params[] = $filter['create_by'];
            }
        }
        if (!empty($filter['customer_kd_rute'])) {
            $where .= " AND c.kd_rute = ?";
            $params[] = $filter['customer_kd_rute'];
        }

        $row = $this->db->query("
            SELECT COUNT(*) AS total
            FROM tbso_sales_order so
            LEFT JOIN tb_customer c ON c.kd_customer = so.kd_customer
            LEFT JOIN (
                SELECT id_so, SUM(COALESCE(qty_tidak_terkirim, 0)) AS total_qty_tidak_terkirim
                FROM tbso_sales_order_detail
                GROUP BY id_so
            ) d ON d.id_so = so.id_so
            {$where}
        ", $params)->row_array();

        return (int)($row['total'] ?? 0);
    }

    public function get_open_so_customer_route_options($filter = [])
    {
        $where = "WHERE (so.so_source IS NULL OR so.so_source != 'LOBY') AND LOWER(TRIM(COALESCE(so.kd_rute, ''))) <> 'ol shop' AND (
            (so.status = 'open' AND COALESCE(so.kd_rute, '') = '')
            OR (so.status = 'partial' AND COALESCE(so.kd_rute, '') = '')
            OR (so.status IN ('siap_faktur', 'partial') AND COALESCE(d.total_qty_tidak_terkirim, 0) > 0)
        ) AND (COALESCE(so.so_source, 'SALES') <> 'ONLINE' OR (COALESCE(NULLIF(so.kd_rute, ''), '') <> '' AND LOWER(TRIM(so.kd_rute)) <> 'ol shop'))";
        $params = [];

        if (!empty($filter['create_by'])) {
            $salesNames = $this->_resolveSalesNames($filter['create_by']);
            if (!empty($salesNames)) {
                $escaped = array_map([$this->db, 'escape'], $salesNames);
                $where .= " AND LOWER(TRIM(so.create_by)) IN (" . implode(',', $escaped) . ")";
            } else {
                $where .= " AND so.create_by = ?";
                $params[] = $filter['create_by'];
            }
        }

        $sql = "
            SELECT
                c.kd_rute,
                COALESCE(NULLIF(r.keterangan, ''), c.kd_rute) AS nama_rute,
                COUNT(*) AS total_so,
                ROUND(COALESCE(SUM(so.total_tonase), 0), 3) AS total_tonase,
                ROUND(COALESCE(SUM(so.total_kubikasi), 0), 4) AS total_kubikasi
            FROM tbso_sales_order so
            LEFT JOIN tb_customer c ON c.kd_customer = so.kd_customer
            LEFT JOIN tb_rutecs r ON r.kd_rute = c.kd_rute
            LEFT JOIN (
                SELECT id_so, SUM(COALESCE(qty_tidak_terkirim, 0)) AS total_qty_tidak_terkirim
                FROM tbso_sales_order_detail
                GROUP BY id_so
            ) d ON d.id_so = so.id_so
            {$where}
            GROUP BY c.kd_rute, r.keterangan
            ORDER BY c.kd_rute ASC
        ";

        return $this->db->query($sql, $params)->result_array();
    }

    public function update_so_rute($id_so, $kd_rute, $update_by)
    {
        $this->db->where('id_so', $id_so);
        return $this->db->update('tbso_sales_order', [
            'kd_rute'   => $kd_rute,
            'update_by' => $update_by,
            'update_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function get_plot_candidates_by_route($kd_rute, $filter = [])
    {
        $params = [trim((string)$kd_rute)];
        if (strtoupper($kd_rute) === 'OL SHOP') return [];
        $where = "WHERE so.status IN ('open', 'partial') AND COALESCE(so.so_source, 'SALES') = 'ONLINE' AND COALESCE(NULLIF(so.kd_rute, ''), NULLIF(c.kd_rute, '')) = ? AND COALESCE(so.id_trip, 0) = 0";
        if (!empty($filter['create_by'])) {
            $where .= " AND so.create_by = ?";
            $params[] = $filter['create_by'];
        }
        $query = $this->db->query("SELECT so.*, c.nama_customer, c.nama_kios, c.kd_rute AS customer_kd_rute, COALESCE(so.kd_rute, c.kd_rute) AS rute_tujuan FROM tbso_sales_order so LEFT JOIN tb_customer c ON c.kd_customer = so.kd_customer {$where} ORDER BY so.tanggal_transaksi DESC, so.id_so DESC", $params);
        return $query ? $query->result_array() : [];
    }

    public function assign_online_so_to_trip($id_so, $id_trip, $update_by, $is_additional = false)
    {
        $so = $this->db->select('so.id_so, so.kd_rute, so.status, so.so_source, so.id_trip, c.kd_rute AS customer_kd_rute, c.nama_kios')
            ->from('tbso_sales_order so')->join('tb_customer c', 'c.kd_customer = so.kd_customer', 'left')
            ->where('so.id_so', (int)$id_so)->limit(1)->get()->row_array();
        $trip = $this->db->where('id_trip', (int)$id_trip)->get('tb_delivery_trip')->row_array();
        $route = $trip ? $this->db->where('kd_rute', $trip['kd_rute'])->where_in('jenis_rute', ['LK', 'KK'])->get('tb_rutecs')->row_array() : null;
        $effectiveRoute = strtoupper(trim((string)($so['kd_rute'] ?: ($so['customer_kd_rute'] ?? ''))));
        if (!$so || !$trip || !in_array($so['status'], ['open', 'partial'], true)
            || strtoupper((string)$so['so_source']) !== 'ONLINE' || !$route || $effectiveRoute === 'OL SHOP'
            || !empty($so['id_trip'])) {
            return false;
        }
        return $this->db->where('id_so', (int)$id_so)->where_in('status', ['open', 'partial'])->where('id_trip IS NULL OR id_trip = 0', null, false)
            ->update('tbso_sales_order', ['kd_rute' => $trip['kd_rute'], 'id_trip' => (int)$id_trip, 'is_additional_load' => $is_additional ? 1 : 0, 'update_by' => $update_by, 'update_at' => date('Y-m-d H:i:s')]);
    }

    public function clear_so_rute($id_so, $update_by)
    {
        $this->db->where('id_so', $id_so);
        return $this->db->update('tbso_sales_order', [
            'kd_rute'   => null,
            'update_by' => $update_by,
            'update_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function update_so_detail_harga($id_so, $id_so_detail, $harga, $update_by = '')
    {
        $id_so = (int)$id_so;
        $id_so_detail = (int)$id_so_detail;
        $harga = (float)$harga;

        if ($id_so <= 0 || $id_so_detail <= 0 || $harga <= 0) {
            return false;
        }

        $detail = $this->db
            ->where('id', $id_so_detail)
            ->where('id_so', $id_so)
            ->limit(1)
            ->get('tbso_sales_order_detail')
            ->row_array();

        if (!$detail) {
            return false;
        }

        $this->ensure_pricelist_columns();
        $disc = (float)($detail['disc'] ?? 0);
        $pajak = (float)($detail['pajak'] ?? 0);

        // Gunakan harga_pricelist yang sudah tersimpan pada baris SO jika ada, atau ambil dari master pricelist
        $hargaPricelist = isset($detail['harga_pricelist']) && (float)$detail['harga_pricelist'] > 0
            ? (float)$detail['harga_pricelist']
            : null;
        if ($hargaPricelist === null) {
            $plInfo = $this->resolve_pricelist_flags($detail['kd_barang'] ?? '', $harga);
            $hargaPricelist = $plInfo['harga_pricelist'];
            $isBelowPricelist = $plInfo['is_below_pricelist'];
        } else {
            $isBelowPricelist = ($harga > 0 && $harga + 0.0001 < $hargaPricelist) ? 1 : 0;
        }

        $this->db->where('id', $id_so_detail);
        $this->db->where('id_so', $id_so);
        $this->db->set('hrg_satuan', $harga);
        $this->db->set('subtotal_before_disc', 'qty * ' . $harga, false);
        $this->db->set('subtotal_after_disc', '(qty * ' . $harga . ') * (1 - (' . $disc . ' / 100))', false);
        $this->db->set('total_harga', '((qty * ' . $harga . ') * (1 - (' . $disc . ' / 100)))', false);
        if ($this->db->field_exists('harga_pricelist', 'tbso_sales_order_detail')) {
            $this->db->set('harga_pricelist', $hargaPricelist);
        }
        if ($this->db->field_exists('is_below_pricelist', 'tbso_sales_order_detail')) {
            $this->db->set('is_below_pricelist', $isBelowPricelist);
        }
        if ($this->db->field_exists('update_by', 'tbso_sales_order_detail')) {
            $this->db->set('update_by', $update_by);
        }
        if ($this->db->field_exists('update_at', 'tbso_sales_order_detail')) {
            $this->db->set('update_at', date('Y-m-d H:i:s'));
        }
        return $this->db->update('tbso_sales_order_detail');
    }

    public function rute_exists($kd_rute)
    {
        return $this->db
            ->where('kd_rute', $kd_rute)
            ->limit(1)
            ->get('tb_rutecs')
            ->num_rows() > 0;
    }

    public function get_so($id_so)
    {
        $this->db->select('
            so.*,
            c.nama_customer,
            c.regional,
            c.kd_rute AS customer_kd_rute
        ');
        $this->db->from('tbso_sales_order so');
        $this->db->join(
            'tb_customer c',
            'c.kd_customer COLLATE utf8mb4_unicode_ci = so.kd_customer COLLATE utf8mb4_unicode_ci',
            'left',
            false
        );
        $this->db->where('so.id_so', $id_so);
        return $this->db->get()->row_array();
    }

    /**
     * Detail baris SO — termasuk qty_faktur & qty_outstanding.
     * PK tabel adalah `id`; di-alias menjadi `id_so_detail` agar
     * kode controller & view konsisten memakai nama id_so_detail.
     */
    public function get_so_detail($id_so)
    {
        // Alias id → id_so_detail agar tidak perlu ubah controller/view
        $rows = $this->db
            ->select('d.id AS id_so_detail, d.*, b.kelompok_dagang, b.produk_fokus AS master_produk_fokus, g.DESKRIPSI AS kelompok_dagang_deskripsi')
            ->from('tbso_sales_order_detail d')
            ->join('tbpo_barang b', 'd.kd_barang = b.kode_barang', 'left')
            ->join('tbkeu_kelompok_dagang g', 'b.kelompok_dagang = g.NOINDEX', 'left')
            ->where('d.id_so', $id_so)
            ->get()
            ->result_array();

        $soHeader = $this->db->select('gudang_id')->get_where('tbso_sales_order', ['id_so' => $id_so])->row_array();
        $pricelistMap = $this->get_pricelist_map_by_kode(array_column($rows, 'kd_barang'));
        foreach ($rows as &$row) {
            $kodeKey = strtoupper(trim((string)($row['kd_barang'] ?? '')));
            $storedPl = isset($row['harga_pricelist']) && $row['harga_pricelist'] !== null ? (float)$row['harga_pricelist'] : 0.0;
            $masterPl = isset($pricelistMap[$kodeKey]) ? (float)$pricelistMap[$kodeKey]['harga_pricelist'] : 0.0;
            $effectivePl = $storedPl > 0 ? $storedPl : $masterPl;
            $row['harga_pricelist'] = $effectivePl > 0 ? $effectivePl : null;
            $row['pricelist_tiers'] = $pricelistMap[$kodeKey]['tiers'] ?? [];
            if ($storedPl > 0 && array_key_exists('is_below_pricelist', $row)) {
                $row['is_below_pricelist'] = (int)$row['is_below_pricelist'];
            } else {
                $hrgJual = (float)($row['hrg_satuan'] ?? 0);
                $row['is_below_pricelist'] = ($effectivePl > 0 && $hrgJual > 0 && $hrgJual + 0.0001 < $effectivePl) ? 1 : 0;
            }
            $masterFokus = strtoupper(trim((string)($row['master_produk_fokus'] ?? ($row['produk_fokus'] ?? '-')))) ?: '-';
            $row['produk_fokus'] = $masterFokus;
            // Hitung tempo standar berdasarkan master barang dan gudang konsinyasi
            $tempoMaster = $this->is_gudang_konsinyasi($soHeader['gudang_id'] ?? null)
                ? 90
                : (in_array($masterFokus, ['A', 'B', 'C'], true) ? 60 : 30);
            $row['tempo_master_hari'] = $tempoMaster;
            $row['tempo_hari'] = (isset($row['tempo_hari']) && $row['tempo_hari'] !== '' && $row['tempo_hari'] !== null)
                ? (int)$row['tempo_hari']
                : $tempoMaster;
            $row['berat_gram']      = (float)($row['berat_gram']       ?? 0);
            $row['kubikasi_m3']     = (float)($row['kubikasi_m3']      ?? 0);
            $row['hrg_pokok']       = (float)($row['hrg_pokok']        ?? 0);
            $row['disc']            = (float)($row['disc']             ?? 0);
            $row['qty_faktur']      = (float)($row['qty_faktur']       ?? 0);
            $row['qty_outstanding'] = max(0, (float)$row['qty'] - (float)$row['qty_faktur']);
            $row['qty_siap_faktur'] = array_key_exists('qty_siap_faktur', $row) && $row['qty_siap_faktur'] !== null
                ? (float)$row['qty_siap_faktur']
                : (float)$row['qty'];
            $row['qty_tidak_terkirim'] = (float)($row['qty_tidak_terkirim']
                ?? max(0, $row['qty_outstanding'] - $row['qty_siap_faktur']));
            if ((int)($row['checker_loaded'] ?? 0) === 2) {
                $row['qty_available_faktur'] = 0;
            } else {
                $qty_lolos_checker = (int)($row['checker_loaded'] ?? 0) === 1
                    && isset($row['qty_checker_loaded'])
                    && $row['qty_checker_loaded'] !== null
                    ? (float)$row['qty_checker_loaded']
                    : $row['qty_siap_faktur'];
                $row['qty_available_faktur'] = max(0, min(
                    $row['qty_outstanding'],
                    $qty_lolos_checker - $row['qty_faktur']
                ));
            }

            if (!isset($row['qty_box']) || $row['qty_box'] === null) {
                $isi               = max(1, (int)($row['isi_per_box'] ?? 1));
                $row['qty_box']    = floor((float)$row['qty'] / $isi);
                $row['qty_satuan'] = fmod((float)$row['qty'], $isi);
            }
        }
        unset($row);

        return $rows;
    }

    // ================================================================
    // SIMPAN SO (BARU — tanpa no_faktur)
    // ================================================================

    /**
     * Simpan Sales Order baru.
     * Status awal: 'draft'.
     * no_faktur TIDAK ada di SO — faktur dibuat terpisah lewat buat_faktur().
     * Qty Reserved tetap berjalan saat SO dibuat agar stok ter-lock.
     */
    public function simpan_so($header, $details)
    {
        $this->ensure_pricelist_columns();
        $pricelistMap = $this->get_pricelist_map_by_kode(array_column($details, 'kd_barang'));

        $this->db->trans_start();

        // Header SO — pastikan tidak ada kolom no_faktur
        $so_data = [
            'no_so'             => $header['no_so'],
            'tanggal_transaksi' => $header['tanggal_transaksi'],
            'kd_customer'       => $header['kd_customer'],
            'customer_name'     => $header['customer_name'],
            'gudang_id'         => $header['gudang_id'],
            'batas_tonase'      => $header['batas_tonase'],
            'batas_kubikasi'    => $header['batas_kubikasi'],
            'total_tonase'      => $header['total_tonase'],
            'total_kubikasi'    => $header['total_kubikasi'],
            'status'            => 'draft',
            'catatan'           => $header['catatan'] ?? null,
            'cara_pembayaran'   => $header['cara_pembayaran'] ?? 'cash',
            'create_by'         => $header['create_by'],
            'create_at'         => date('Y-m-d H:i:s'),
        ];
        if ($this->db->field_exists('is_faktur_z', 'tbso_sales_order')) {
            $so_data['is_faktur_z'] = !empty($header['is_faktur_z']) ? 1 : 0;
        }
        if ($this->db->field_exists('is_test_market', 'tbso_sales_order')) {
            $so_data['is_test_market'] = !empty($header['is_test_market']) ? 1 : 0;
        }
        if ($this->db->field_exists('so_source', 'tbso_sales_order')) {
            $so_data['so_source'] = strtoupper(trim((string)($header['so_source'] ?? 'SALES'))) ?: 'SALES';
        }

        $this->db->insert('tbso_sales_order', $so_data);
        $id_so    = $this->db->insert_id();
        $no_so    = $header['no_so'];

        foreach ($details as $d) {
            $d['id_so']          = $id_so;
            $d['no_so']          = $no_so;
            $d['qty_faktur']     = 0;   // belum ada faktur
            $plFlags = $this->resolve_pricelist_flags($d['kd_barang'] ?? '', $d['hrg_satuan'] ?? 0, $pricelistMap, $d['qty_box'] ?? 0);
            $d['harga_pricelist']    = $plFlags['harga_pricelist'];
            $d['is_below_pricelist'] = $plFlags['is_below_pricelist'];
            $d = $this->_prepareSalesOrderDetailData($d);
            $this->db->insert('tbso_sales_order_detail', $d);

            $reserved = $this->_reservasi_stok(
                $no_so,
                $this->db->insert_id(),
                $d['kd_barang'],
                $d['expired_date'],
                $d['no_lot'] ?? null,
                $header['gudang_id'],
                $d['qty']
            );

            if (!$reserved) {
                $this->db->trans_rollback();
                return false;
            }
        }

        // Update jumlah_item
        $this->db->where('id_so', $id_so);
        $this->db->update('tbso_sales_order', ['jumlah_item' => count($details)]);

        $this->db->trans_complete();
        return $this->db->trans_status() ? $id_so : false;
    }

    // ================================================================
    // REKAM SO (Draft → Open)
    // ================================================================

    /**
     * Mengubah status SO dari 'draft' menjadi 'open'.
     * SO berstatus open sudah dapat dibuatkan Faktur Penjualan.
     */
    public function rekam_so($id_so, $update_by)
    {
        $so = $this->db->get_where('tbso_sales_order', ['id_so' => $id_so])->row_array();
        if (!$so || $so['status'] !== 'draft') return false;

        $this->db->trans_start();

        // Draft lama sebelum reservasi-at-create belum punya stok terkunci.
        $reservation = $this->db->query("
            SELECT COALESCE(SUM(
                CASE
                    WHEN tipe = 'RESERVE' THEN qty
                    WHEN tipe = 'RELEASE' THEN -qty
                    ELSE 0
                END
            ), 0) AS active_qty
            FROM tberp_stock_ledger
            WHERE ref_no = ?
            AND ref_type IN ('SALES_ORDER', 'SALES_ORDER_CANCEL')
        ", [$so['no_so']])->row_array();

        if ((float)($reservation['active_qty'] ?? 0) <= 0) {
            $details = $this->db->get_where('tbso_sales_order_detail', ['id_so' => $id_so])->result_array();
            foreach ($details as $d) {
                $reserved = $this->_reservasi_stok(
                    $so['no_so'],
                    $d['id'],
                    $d['kd_barang'],
                    $d['expired_date'],
                    $d['no_lot'] ?? null,
                    $so['gudang_id'],
                    $d['qty']
                );

                if (!$reserved) {
                    $this->db->trans_rollback();
                    return false;
                }
            }
        }

        $nextStatus = 'open';
        if (strtoupper((string)($so['so_source'] ?? '')) === 'ONLINE') {
            $customer = $this->db->select('nama_kios')->where('kd_customer', $so['kd_customer'])->get('tb_customer')->row_array();
            if (empty(trim((string)($customer['nama_kios'] ?? '')))) {
                $nextStatus = 'siap_faktur';
            }
        }

        $this->db->where('id_so', $id_so);
        $this->db->update('tbso_sales_order', [
            'status'    => $nextStatus,
            'update_by' => $update_by,
            'update_at' => date('Y-m-d H:i:s'),
        ]);

        // Jika SO adalah Test Market, mutasikan fisik barang dari Gudang Asal ke Gudang Test Market
        if (!empty($so['is_test_market'])) {
            $this->load->model('M_TestMarket');
            if (!$this->M_TestMarket->transfer_so_to_test_market($id_so, $update_by)) {
                $this->db->trans_rollback();
                return false;
            }
        }

        $this->db->trans_complete();
        return $this->db->trans_status();
    }

    // ================================================================
    // UPDATE SO
    // ================================================================

    public function update_so($id_so, $header, $details, $allowOpen = false)
    {
        $so = $this->db->get_where('tbso_sales_order', ['id_so' => $id_so])->row_array();
        if (!$so) return false;
        if ($so['status'] !== 'draft' && !($allowOpen && $so['status'] === 'open')) return false;
        if ($so['status'] === 'open'
            && $this->db->where('id_so', (int)$id_so)->count_all_results('tbso_faktur_penjualan') > 0) {
            return false;
        }

        $this->ensure_pricelist_columns();
        $pricelistMap = $this->get_pricelist_map_by_kode(array_column($details, 'kd_barang'));

        $this->db->trans_start();

        $no_so    = $so['no_so'];
        $gudang_id = $header['gudang_id'];

        // Update header
        $so_update = [
            'tanggal_transaksi' => $header['tanggal_transaksi'],
            'kd_customer'       => $header['kd_customer'],
            'customer_name'     => $header['customer_name'],
            'gudang_id'         => $gudang_id,
            'batas_tonase'      => $header['batas_tonase'],
            'batas_kubikasi'    => $header['batas_kubikasi'],
            'total_tonase'      => $header['total_tonase'],
            'total_kubikasi'    => $header['total_kubikasi'],
            'catatan'           => $header['catatan'] ?? null,
            'cara_pembayaran'   => $header['cara_pembayaran'] ?? 'cash',
            'update_by'         => $header['update_by'],
            'update_at'         => date('Y-m-d H:i:s'),
        ];
        if ($this->db->field_exists('is_faktur_z', 'tbso_sales_order')) {
            $so_update['is_faktur_z'] = !empty($header['is_faktur_z']) ? 1 : 0;
        }
        if ($this->db->field_exists('is_test_market', 'tbso_sales_order')) {
            $so_update['is_test_market'] = !empty($header['is_test_market']) ? 1 : 0;
        }
        $this->db->where('id_so', $id_so);
        $this->db->update('tbso_sales_order', $so_update);

        // Lepas reservasi draft lama sebelum mengganti detail SO.
        $old_details = $this->db->get_where('tbso_sales_order_detail', ['id_so' => $id_so])->result_array();
        foreach ($old_details as $old) {
            $outstanding = (float)$old['qty'] - (float)($old['qty_faktur'] ?? 0);
            if ($outstanding <= 0) continue;

            $this->_kurangi_reserved_batch(
                $no_so,
                $old['kd_barang'],
                $old['expired_date'],
                $old['no_lot'] ?? null,
                $so['gudang_id'],
                $outstanding
            );
        }

        // Hapus detail lama
        $this->db->delete('tbso_sales_order_detail', ['id_so' => $id_so]);

        // Insert detail baru dan reservasi ulang stok draft.
        foreach ($details as $d) {
            $d['id_so']      = $id_so;
            $d['no_so']      = $no_so;
            $d['qty_faktur'] = 0;
            $plFlags = $this->resolve_pricelist_flags($d['kd_barang'] ?? '', $d['hrg_satuan'] ?? 0, $pricelistMap, $d['qty_box'] ?? 0);
            $d['harga_pricelist']    = $plFlags['harga_pricelist'];
            $d['is_below_pricelist'] = $plFlags['is_below_pricelist'];
            $d = $this->_prepareSalesOrderDetailData($d);
            $this->db->insert('tbso_sales_order_detail', $d);

            $reserved = $this->_reservasi_stok(
                $no_so,
                $this->db->insert_id(),
                $d['kd_barang'],
                $d['expired_date'],
                $d['no_lot'] ?? null,
                $gudang_id,
                $d['qty']
            );

            if (!$reserved) {
                $this->db->trans_rollback();
                return false;
            }
        }

        $this->db->where('id_so', $id_so);
        $this->db->update('tbso_sales_order', ['jumlah_item' => count($details)]);

        $this->db->trans_complete();
        return $this->db->trans_status();
    }

    // ================================================================
    // FAKTUR PENJUALAN
    // ================================================================

    /**
     * Ambil daftar faktur milik sebuah SO.
     */
    public function get_faktur_by_so($id_so)
    {
        return $this->db
            ->where('id_so', $id_so)
            ->order_by('create_at', 'ASC')
            ->get('tbso_faktur_penjualan')
            ->result_array();
    }

    /**
     * Ambil header faktur berdasarkan id_faktur.
     */
    public function get_faktur($id_faktur)
    {
        $this->db->select('f.*, c.nama_customer, c.kd_rute AS customer_kd_rute');
        $this->db->from('tbso_faktur_penjualan f');
        $this->db->join('tb_customer c', 'c.kd_customer = f.kd_customer', 'left');
        // Support lookup by numeric id_faktur OR by no_faktur string (e.g. from buku besar drilldown)
        if (is_numeric($id_faktur)) {
            $this->db->where('f.id_faktur', (int)$id_faktur);
        } else {
            $this->db->where('f.no_faktur', $id_faktur);
        }
        return $this->db->get()->row_array();
    }

    /**
     * Ambil detail baris faktur.
     */
    public function get_faktur_detail($id_faktur)
    {
        $rows = $this->db
            ->select('fd.*, sod.checker_loaded, sod.qty_tidak_terkirim, sod.harga_pricelist AS so_harga_pricelist, sod.is_below_pricelist AS so_is_below_pricelist')
            ->from('tbso_faktur_detail fd')
            ->join('tbso_sales_order_detail sod', 'sod.id = fd.id_so_detail', 'left')
            ->where('fd.id_faktur', $id_faktur)
            ->get()
            ->result_array();

        $pricelistMap = $this->get_pricelist_map_by_kode(array_column($rows, 'kd_barang'));
        foreach ($rows as &$row) {
            $kodeKey = strtoupper(trim((string)($row['kd_barang'] ?? '')));
            $storedPl = isset($row['harga_pricelist']) && (float)$row['harga_pricelist'] > 0
                ? (float)$row['harga_pricelist']
                : (isset($row['so_harga_pricelist']) && (float)$row['so_harga_pricelist'] > 0 ? (float)$row['so_harga_pricelist'] : 0.0);
            $masterPl = isset($pricelistMap[$kodeKey]) ? (float)$pricelistMap[$kodeKey]['harga_pricelist'] : 0.0;
            $effectivePl = $storedPl > 0 ? $storedPl : $masterPl;
            $row['harga_pricelist'] = $effectivePl > 0 ? $effectivePl : null;
            $row['pricelist_tiers'] = $pricelistMap[$kodeKey]['tiers'] ?? [];

            $hrgJual = (float)($row['hrg_satuan'] ?? 0);
            if ($storedPl > 0 && isset($row['is_below_pricelist'])) {
                $row['is_below_pricelist'] = (int)$row['is_below_pricelist'];
            } else {
                $row['is_below_pricelist'] = ($effectivePl > 0 && $hrgJual > 0 && $hrgJual + 0.0001 < $effectivePl) ? 1 : 0;
            }
        }
        unset($row);

        return $rows;
    }

    private function _pending_faktur_rute_sql($routeFilter = false)
    {
        $whereRoute = $routeFilter ? " AND COALESCE(NULLIF(so.kd_rute, ''), NULLIF(c.kd_rute, ''), 'TANPA_RUTE') = ? " : "";

        return "
            SELECT
                f.id_faktur,
                f.no_faktur,
                f.no_so,
                f.kd_customer,
                COALESCE(f.customer_name, c.nama_customer) AS customer_name,
                f.tanggal_faktur,
                f.status,
                so.id_so,
                c.nama_kios,
                c.alamat_kios,
                c.regional,
                c.kd_rute AS kd_rute_customer,
                COALESCE(NULLIF(so.kd_rute, ''), NULLIF(c.kd_rute, ''), 'TANPA_RUTE') AS kd_rute,
                COALESCE(r.keterangan, NULLIF(so.kd_rute, ''), NULLIF(c.kd_rute, ''), 'Tanpa Rute') AS nama_rute,
                COUNT(DISTINCT fd.kd_barang) AS total_barang,
                SUM(fd.qty) AS total_qty,
                COALESCE(
                    NULLIF(f.total_tonase, 0),
                    ROUND(SUM(fd.qty * COALESCE(NULLIF(fd.berat_gram, 0), mb.berat, 0)) / 1000000, 6)
                ) AS total_tonase,
                COALESCE(
                    NULLIF(f.total_kubikasi, 0),
                    ROUND(SUM(fd.qty * COALESCE(NULLIF(fd.kubikasi_m3, 0), COALESCE(mb.kubikasi, 0))), 6)
                ) AS total_kubikasi
            FROM tbso_faktur_penjualan f
            JOIN tbso_faktur_detail fd ON fd.id_faktur = f.id_faktur
            LEFT JOIN tbso_sales_order so ON so.id_so = f.id_so
            LEFT JOIN tb_customer c ON c.kd_customer = f.kd_customer
            LEFT JOIN tb_rutecs r ON r.kd_rute = COALESCE(NULLIF(so.kd_rute, ''), c.kd_rute)
            LEFT JOIN tbpo_barang mb ON mb.kode_barang = fd.kd_barang
            WHERE f.status = 'confirmed'
            AND (f.so_source IS NULL OR f.so_source != 'LOBY')
            AND NOT EXISTS (
                SELECT 1 FROM tb_detail_do d
                WHERE d.kd_faktur = f.no_faktur
                AND d.kd_customer = f.kd_customer
            )
            AND NOT EXISTS (
                SELECT 1 FROM tb_tmp_detaildo t
                WHERE t.kd_faktur = f.no_faktur
                AND t.kd_customer = f.kd_customer
            )
            {$whereRoute}
            GROUP BY
                f.id_faktur, f.no_faktur, f.no_so, f.kd_customer,
                f.customer_name, f.tanggal_faktur, f.status,
                f.total_tonase, f.total_kubikasi, so.id_so,
                c.nama_customer, c.nama_kios, c.alamat_kios,
                c.regional, c.kd_rute, so.kd_rute, r.keterangan
        ";
    }

    public function get_pending_faktur_rute_summary()
    {
        $sql = "
            SELECT
                r.kd_rute,
                COALESCE(NULLIF(r.keterangan, ''), r.kd_rute) AS nama_rute,
                COALESCE(p.total_faktur, 0) AS total_faktur,
                COALESCE(p.total_tonase, 0) AS total_tonase,
                COALESCE(p.total_kubikasi, 0) AS total_kubikasi
            FROM tb_rutecs r
            LEFT JOIN (
                SELECT
                    x.kd_rute,
                    COUNT(*) AS total_faktur,
                    ROUND(COALESCE(SUM(x.total_tonase), 0), 3) AS total_tonase,
                    ROUND(COALESCE(SUM(x.total_kubikasi), 0), 4) AS total_kubikasi
                FROM (
                    " . $this->_pending_faktur_rute_sql(false) . "
                ) x
                GROUP BY x.kd_rute
            ) p ON p.kd_rute = r.kd_rute
            WHERE COALESCE(p.total_faktur, 0) > 0
            ORDER BY
                COALESCE(p.total_tonase, 0) DESC,
                COALESCE(p.total_kubikasi, 0) DESC,
                COALESCE(p.total_faktur, 0) DESC,
                r.kd_rute ASC
        ";

        return $this->db->query($sql)->result_array();
    }

    public function get_pending_faktur_by_rute($kd_rute = '')
    {
        $kd_rute = trim((string)$kd_rute);
        $params = [];
        $sql = $this->_pending_faktur_rute_sql($kd_rute !== '');

        if ($kd_rute !== '') {
            $params[] = $kd_rute;
        }

        $sql .= " ORDER BY tanggal_faktur DESC, no_faktur DESC";
        return $this->db->query($sql, $params)->result_array();
    }

    private function _today_delivery_faktur_rute_sql($routeFilter = false)
    {
        $whereRoute = $routeFilter ? " AND COALESCE(NULLIF(h.regional, ''), NULLIF(d.kd_rute, ''), NULLIF(so.kd_rute, ''), NULLIF(c.kd_rute, ''), 'TANPA_RUTE') = ? " : "";

        return "
            SELECT
                f.id_faktur,
                f.no_faktur,
                f.no_so,
                f.kd_customer,
                COALESCE(f.customer_name, c.nama_customer) AS customer_name,
                f.tanggal_faktur,
                f.status,
                h.kd_do,
                h.tgl_pengiriman,
                od_log.create_at AS tanggal_on_delivery,
                h.status AS status_do,
                so.id_so,
                c.nama_kios,
                c.alamat_kios,
                c.regional,
                c.kd_rute AS kd_rute_customer,
                COALESCE(NULLIF(h.regional, ''), NULLIF(d.kd_rute, ''), NULLIF(so.kd_rute, ''), NULLIF(c.kd_rute, ''), 'TANPA_RUTE') AS kd_rute,
                COALESCE(r.keterangan, NULLIF(h.regional, ''), NULLIF(d.kd_rute, ''), NULLIF(so.kd_rute, ''), NULLIF(c.kd_rute, ''), 'Tanpa Rute') AS nama_rute,
                COUNT(DISTINCT fd.kd_barang) AS total_barang,
                SUM(fd.qty) AS total_qty,
                COALESCE(
                    NULLIF(f.total_tonase, 0),
                    ROUND(SUM(fd.qty * COALESCE(NULLIF(fd.berat_gram, 0), mb.berat, 0)) / 1000000, 6)
                ) AS total_tonase,
                COALESCE(
                    NULLIF(f.total_kubikasi, 0),
                    ROUND(SUM(fd.qty * COALESCE(NULLIF(fd.kubikasi_m3, 0), COALESCE(mb.kubikasi, 0))), 6)
                ) AS total_kubikasi
            FROM tbso_faktur_penjualan f
            JOIN tbso_faktur_detail fd ON fd.id_faktur = f.id_faktur
            JOIN (
                SELECT DISTINCT kd_do, kd_faktur, kd_rute, kd_customer
                FROM tb_detail_do
            ) d ON d.kd_faktur = f.no_faktur
            JOIN tb_do h ON h.kd_do = d.kd_do
            JOIN (
                SELECT kd_do, MAX(create_at) AS create_at
                FROM tb_log_do
                WHERE keterangan = 'REKAM ORDER - ON DELIVERY'
                GROUP BY kd_do
            ) od_log ON od_log.kd_do = h.kd_do
            LEFT JOIN tbso_sales_order so ON so.id_so = f.id_so
            LEFT JOIN tb_customer c ON c.kd_customer = f.kd_customer
            LEFT JOIN tb_rutecs r ON r.kd_rute = COALESCE(NULLIF(h.regional, ''), NULLIF(d.kd_rute, ''), NULLIF(so.kd_rute, ''), c.kd_rute)
            LEFT JOIN tbpo_barang mb ON mb.kode_barang = fd.kd_barang
            WHERE f.status IN ('selesai', 'selesai_do')
            AND DATE(od_log.create_at) = CURDATE()
            AND h.status = 5
            {$whereRoute}
            GROUP BY
                f.id_faktur, f.no_faktur, f.no_so, f.kd_customer,
                f.customer_name, f.tanggal_faktur, f.status,
                h.kd_do, h.tgl_pengiriman, od_log.create_at, h.status, so.id_so,
                c.nama_customer, c.nama_kios, c.alamat_kios,
                c.regional, c.kd_rute, so.kd_rute, d.kd_rute, h.regional, r.keterangan
        ";
    }

    public function get_today_delivery_faktur_rute_summary()
    {
        $sql = "
            SELECT
                x.kd_rute,
                COALESCE(MAX(NULLIF(x.nama_rute, '')), x.kd_rute) AS nama_rute,
                COUNT(DISTINCT x.id_faktur) AS total_faktur,
                ROUND(COALESCE(SUM(x.total_tonase), 0), 3) AS total_tonase,
                ROUND(COALESCE(SUM(x.total_kubikasi), 0), 4) AS total_kubikasi
            FROM (
                " . $this->_today_delivery_faktur_rute_sql(false) . "
            ) x
            GROUP BY x.kd_rute
            ORDER BY
                COALESCE(SUM(x.total_tonase), 0) DESC,
                COALESCE(SUM(x.total_kubikasi), 0) DESC,
                COUNT(DISTINCT x.id_faktur) DESC,
                x.kd_rute ASC
        ";

        return $this->db->query($sql)->result_array();
    }

    public function get_today_delivery_faktur_by_rute($kd_rute = '')
    {
        $kd_rute = trim((string)$kd_rute);
        $params = [];
        $sql = $this->_today_delivery_faktur_rute_sql($kd_rute !== '');

        if ($kd_rute !== '') {
            $params[] = $kd_rute;
        }

        $sql .= " ORDER BY tanggal_on_delivery DESC, kd_do DESC, tanggal_faktur DESC, no_faktur DESC";
        return $this->db->query($sql, $params)->result_array();
    }

    /**
     * Buat Faktur Penjualan dari SO yang sudah berstatus 'siap_faktur' atau 'partial'.
     *
     * $faktur_header: array berisi no_faktur, tanggal_faktur, catatan, create_by, dsb.
     * $faktur_items : array baris item. Setiap item WAJIB punya:
     *                 id_so_detail, kd_barang, qty (≤ qty_outstanding), ...
     *
     * Alur stok:
     *  1. OUT stok sejumlah qty faktur (stok keluar fisik).
     *  2. Kurangi qty_reserved di tberp_stock_batch.
     *  3. Tambah qty_faktur di tbso_sales_order_detail.
     *  5. Cek apakah semua outstanding = 0 → ubah status SO ke 'completed'.
     */
    public function buat_faktur($id_so, $faktur_header, $faktur_items)
    {
        $so = $this->db->get_where('tbso_sales_order', ['id_so' => $id_so])->row_array();
        if (!$so) return false;
        $customer = $this->db->select('nama_kios, kd_rute')->where('kd_customer', $so['kd_customer'])->get('tb_customer')->row_array();
        $is_online_direct = strtoupper((string)($so['so_source'] ?? '')) === 'ONLINE'
            && empty(trim((string)($so['kd_rute'] ?? '')))
            && strtoupper(trim((string)($customer['kd_rute'] ?? ''))) === 'OL SHOP';
        if (!$so || (!in_array($so['status'], ['siap_faktur', 'partial'], true) && !($is_online_direct && $so['status'] === 'open'))) return false;

        // Validasi: qty faktur tidak boleh melebihi outstanding
        $errors = $this->_validasi_qty_faktur($id_so, $faktur_items);
        if (!empty($errors)) return ['errors' => $errors];

        // Muat pengelola skema sebelum transaksi dimulai agar operasi DDL
        // inisialisasi tidak memutus transaksi pembuatan faktur.
        $is_test_market_request = !empty($faktur_header['is_test_market'])
            || strtoupper(substr((string)($faktur_header['no_faktur'] ?? ''), 0, 1)) === 'T';
        if ($is_test_market_request) {
            $this->load->model('M_TestMarket');
        }

        $this->ensure_pricelist_columns();
        $pricelistMap = $this->get_pricelist_map_by_kode(array_column($faktur_items, 'kd_barang'));

        $this->db->trans_start();

        $no_faktur = $faktur_header['no_faktur'];
        $gudang_id = $so['gudang_id'];

        // ── Insert header faktur ────────────────────────────────────
        $fh = [
            'no_faktur'     => $no_faktur,
            'id_so'         => $id_so,
            'no_so'         => $so['no_so'],
            'kd_customer'   => $so['kd_customer'],
            'customer_name' => $so['customer_name'],
            'gudang_id'     => $gudang_id,
            'tanggal_faktur' => $faktur_header['tanggal_faktur'],
            'catatan'       => $faktur_header['catatan'] ?? null,
            'status'        => 'confirmed',
            'create_by'     => $faktur_header['create_by'],
            'create_at'     => date('Y-m-d H:i:s'),
        ];

        $optional_header_fields = [
            'tanggal_jatuh_tempo',
            'salesman',
            'cara_pembayaran',
            'jtempo',
            'tempo',
            'is_test_market',
        ];
        foreach ($optional_header_fields as $field) {
            if ($this->db->field_exists($field, 'tbso_faktur_penjualan')) {
                $fh[$field] = $faktur_header[$field] ?? null;
            }
        }
        if ($this->db->field_exists('so_source', 'tbso_faktur_penjualan')) {
            $fh['so_source'] = $so['so_source'] ?? 'SALES';
        }
        if ($this->db->field_exists('is_test_market', 'tbso_faktur_penjualan') && empty($fh['is_test_market'])) {
            $fh['is_test_market'] = (!empty($so['is_test_market']) || strtoupper(substr($no_faktur, 0, 1)) === 'T') ? 1 : 0;
        }

        // Hitung total tonase & kubikasi faktur ini
        $total_tonase   = 0;
        $total_kubikasi = 0;
        foreach ($faktur_items as $item) {
            $total_tonase   += (float)$item['qty'] * ((float)($item['berat_gram'] ?? 0) / 1000000);
            $total_kubikasi += (float)$item['qty'] * (float)($item['kubikasi_m3'] ?? 0);
        }
        $fh['total_tonase']   = round($total_tonase, 6);
        $fh['total_kubikasi'] = round($total_kubikasi, 6);

        $this->db->insert('tbso_faktur_penjualan', $fh);
        $id_faktur = $this->db->insert_id();

        // Faktur mengikuti trip SO agar DO tambahan tetap berada pada kendaraan yang sama.
        if ($this->db->field_exists('id_trip', 'tbso_faktur_penjualan') && !empty($so['id_trip'])) {
            $this->db->where('id_faktur', $id_faktur)->update('tbso_faktur_penjualan', [
                'id_trip' => (int)$so['id_trip'],
                'is_additional_load' => !empty($so['is_additional_load']) ? 1 : 0,
            ]);
        }

        // ── Insert detail faktur + update stok ─────────────────────
        foreach ($faktur_items as $item) {
            $qty_item = (float)$item['qty'];

            $fd = [
                'id_faktur'           => $id_faktur,
                'no_faktur'           => $no_faktur,
                'id_so'               => $id_so,
                'id_so_detail'        => $item['id_so_detail'],
                'kd_barang'           => $item['kd_barang'],
                'nama_barang'         => $item['nama_barang']    ?? '',
                'no_lot'              => $item['no_lot']         ?? null,
                'expired_date'        => $this->_normalizeDate($item['expired_date'] ?? ''),
                'qty'                 => $qty_item,
                'qty_box'             => $item['qty_box']        ?? 0,
                'qty_satuan'          => $item['qty_satuan']     ?? 0,
                'isi_per_box'         => $item['isi_per_box']    ?? 1,
                'satuan'              => $item['satuan']         ?? '',
                'hrg_satuan'          => $item['hrg_satuan']     ?? 0,
                'hrg_pokok'           => $item['hrg_pokok']      ?? 0,
                'disc'                => $item['disc']           ?? 0,
                'pajak'               => $item['pajak']          ?? 0,
                'subtotal_before_disc' => $item['subtotal_before_disc'] ?? 0,
                'subtotal_after_disc'  => $item['subtotal_after_disc']  ?? 0,
                'total_harga'         => $item['total_harga']    ?? 0,
                'berat_gram'          => $item['berat_gram']     ?? 0,
                'kubikasi_m3'         => $item['kubikasi_m3']    ?? 0,
                'gudang_id'           => $gudang_id,
                'create_by'           => $faktur_header['create_by'],
            ];
            $plFlags = $this->resolve_pricelist_flags($item['kd_barang'] ?? '', $item['hrg_satuan'] ?? 0, $pricelistMap);
            if ($this->db->field_exists('harga_pricelist', 'tbso_faktur_detail')) {
                $fd['harga_pricelist'] = $plFlags['harga_pricelist'];
            }
            if ($this->db->field_exists('is_below_pricelist', 'tbso_faktur_detail')) {
                $fd['is_below_pricelist'] = $plFlags['is_below_pricelist'];
            }
            $this->db->insert('tbso_faktur_detail', $fd);
            $invoiceDetailId = (int)$this->db->insert_id();

            $exp_normalized = $this->_normalizeDate($item['expired_date'] ?? '');

            // 1. Update tberp_stock_batch: kurangi qty fisik & qty_reserved
            try {
                $qty_col = $this->_stockQtyColumn();
                $stock_batch_id = $this->_stockBatchIdForMovement(
                    $item['kd_barang'],
                    $exp_normalized,
                    $item['no_lot'] ?? null,
                    $gudang_id,
                    $qty_item,
                    'invoice'
                );
                if ($stock_batch_id <= 0) {
                    $this->db->trans_rollback();
                    return false;
                }

                $this->db->where('id', $stock_batch_id);
                $this->db->set($qty_col, $qty_col . ' - ' . $qty_item, false);
                $this->db->set('qty_reserved', 'qty_reserved - ' . $qty_item, false);
                $this->db->set('update_at', date('Y-m-d H:i:s'));
                $this->db->update('tberp_stock_batch');

                if ($this->db->affected_rows() < 1) {
                    $this->db->trans_rollback();
                    return false;
                }

                $this->db->insert('tberp_stock_ledger', [
                    'kd_barang'    => $item['kd_barang'],
                    'gudang_id'    => $gudang_id,
                    'no_lot'       => $item['no_lot'] ?? null,
                    'expired_date' => $exp_normalized,
                    'qty'          => $qty_item,
                    'tipe'         => 'OUT',
                    'unit_cost'    => (float)($item['hrg_pokok'] ?? 0),
                    'inventory_value' => round($qty_item * (float)($item['hrg_pokok'] ?? 0), 2),
                    'source_detail_id' => $invoiceDetailId,
                    'ref_no'       => $no_faktur,
                    'ref_type'     => 'FAKTUR_PENJUALAN',
                    'created_at'   => date('Y-m-d H:i:s'),
                ]);
            } catch (Exception $e) {
                $this->db->trans_rollback();
                return false;
            }

            // 3. Tambah qty_faktur dan sinkronkan harga yang dipakai faktur ke detail SO.
            $this->db->where('id', $item['id_so_detail']);
            $this->db->set('qty_faktur', 'qty_faktur + ' . $qty_item, false);
            $this->db->set('hrg_satuan', (float)($item['hrg_satuan'] ?? 0));
            $this->db->set('disc', (float)($item['disc'] ?? 0));
            $this->db->set('pajak', (float)($item['pajak'] ?? 0));
            $this->db->set('subtotal_before_disc', 'qty * ' . (float)($item['hrg_satuan'] ?? 0), false);
            $this->db->set('subtotal_after_disc', '(qty * ' . (float)($item['hrg_satuan'] ?? 0) . ') * (1 - (' . (float)($item['disc'] ?? 0) . ' / 100))', false);
            $this->db->set('total_harga', '((qty * ' . (float)($item['hrg_satuan'] ?? 0) . ') * (1 - (' . (float)($item['disc'] ?? 0) . ' / 100)))', false);
            $this->db->update('tbso_sales_order_detail');
        }

        $is_test_market = !empty($fh['is_test_market']) || strtoupper(substr($no_faktur, 0, 1)) === 'T';
        if ($is_test_market) {
            // Pindahkan posisi persediaan ke gudang virtual Test Market di kios.
            // Penjualan dan HPP baru diakui ketika kios membeli barang tersebut.
            if (!$this->M_TestMarket->register_invoice($id_faktur)) {
                $this->db->trans_rollback();
                return false;
            }
        }

        // ── Perhitungan Jurnal & Simpan ke Database ────────────────
        $is_konsinyasi = $this->is_gudang_konsinyasi($gudang_id) || strtoupper(substr($no_faktur, 0, 1)) === 'K';
        $journal = null;

        if (!$is_konsinyasi && !$is_test_market) {
            $total_nilai_pesanan = 0;
            foreach ($faktur_items as $item) {
                $total_nilai_pesanan += (float)($item['subtotal_after_disc'] ?? 0);
            }
            $tax_rate = (float)($faktur_items[0]['pajak'] ?? 0);
            $div_factor = 1 + ($tax_rate / 100);
            
            $jurnal_piutang = round($total_nilai_pesanan);
            $jurnal_penjualan = round($jurnal_piutang / $div_factor);
            $jurnal_ppn_keluar = $jurnal_piutang - $jurnal_penjualan;

            $fj = [
                'id_faktur'      => $id_faktur,
                'no_faktur'      => $no_faktur,
                'piutang_dagang' => $jurnal_piutang,
                'penjualan'      => $jurnal_penjualan,
                'ppn_keluar'     => $jurnal_ppn_keluar,
                'created_at'     => date('Y-m-d H:i:s')
            ];
            if ($this->db->table_exists('tbso_faktur_jurnal')) {
                $this->db->insert('tbso_faktur_jurnal', $fj);
            }

            if ($this->db->table_exists('tbkeu_jurnal') && $this->db->table_exists('tbkeu_jurnal_detail')) {
                $this->load->library('Accounting_source_service');
                $journal = $this->accounting_source_service->post_sales_invoice(
                    $no_faktur,
                    '',
                    (int)($faktur_header['created_by_id'] ?? 0) ?: null,
                    true
                );

                if (empty($journal['success'])) {
                    $this->db->trans_rollback();
                    return [
                        'errors' => [
                            'Faktur batal disimpan karena jurnal otomatis gagal: '
                            . ($journal['message'] ?? 'Posting jurnal gagal.')
                        ],
                    ];
                }
            } else {
                $this->db->trans_rollback();
                return [
                    'errors' => [
                        'Faktur batal disimpan karena schema jurnal accounting belum tersedia.'
                    ],
                ];
            }
        } else {
            // Faktur barang dari gudang konsinyasi: tidak terjurnal saat faktur diterbitkan
            if (file_exists(APPPATH . 'models/M_Konsinyasi.php') || $this->load->is_loaded('M_Konsinyasi')) {
                $this->load->model('M_Konsinyasi');
                $this->M_Konsinyasi->sync_pending_consignment_sales();
            }
        }

        // ── Cek apakah semua outstanding = 0 → Completed ────────────
        $this->_cek_dan_complete_so($id_so);

        $this->db->trans_complete();
        if (!$this->db->trans_status()) {
            return false;
        }

        return [
            'id_faktur' => $id_faktur,
            'journal' => $journal['data'] ?? null,
        ];
    }

    /**
     * Validasi bahwa qty faktur tidak melebihi qty_outstanding masing-masing detail.
     */
    private function _validasi_qty_faktur($id_so, array $faktur_items)
    {
        $errors = [];
        foreach ($faktur_items as $item) {
            $sd = $this->db->get_where('tbso_sales_order_detail', [
                'id' => $item['id_so_detail'],
                'id_so'        => $id_so,
            ])->row_array();

            if (!$sd) {
                $errors[] = "Item SO (id: {$item['id_so_detail']}) tidak ditemukan.";
                continue;
            }

            $outstanding = max(0, (float)$sd['qty'] - (float)$sd['qty_faktur']);
            $qty_siap = array_key_exists('qty_siap_faktur', $sd) && $sd['qty_siap_faktur'] !== null
                ? (float)$sd['qty_siap_faktur']
                : (float)$sd['qty'];
            $qty_lolos_checker = (int)($sd['checker_loaded'] ?? 0) === 1
                && isset($sd['qty_checker_loaded'])
                && $sd['qty_checker_loaded'] !== null
                ? (float)$sd['qty_checker_loaded']
                : $qty_siap;
            $available_faktur = max(0, min($outstanding, $qty_lolos_checker - (float)$sd['qty_faktur']));
            $diminta     = (float)$item['qty'];

            if ($diminta <= 0) {
                $errors[] = "Qty faktur untuk <b>{$sd['nama_barang']}</b> harus lebih dari 0.";
            } elseif ($diminta > $available_faktur + 0.001) {
                $errors[] = "Qty faktur untuk <b>{$sd['nama_barang']}</b> melebihi qty yang lolos verifikasi. "
                    . "Siap faktur: {$available_faktur} pcs, Diminta: {$diminta} pcs.";
            }
        }
        return $errors;
    }

    /**
     * Periksa status pemenuhan SO setelah faktur dibuat.
     * Completed jika semua outstanding habis, partial jika sudah ada faktur namun masih ada sisa.
     */
    private function _cek_dan_complete_so($id_so)
    {
        $so = $this->db->get_where('tbso_sales_order', ['id_so' => $id_so])->row_array();
        $current_status = $so['status'] ?? '';
        $rows = $this->db->get_where('tbso_sales_order_detail', ['id_so' => $id_so])->result_array();
        $all_done   = true;
        $has_faktur = false;
        $has_outstanding_available = false;

        foreach ($rows as $r) {
            $qty_faktur  = (float)$r['qty_faktur'];
            $outstanding = (float)$r['qty'] - $qty_faktur;

            if ($qty_faktur > 0.001) {
                $has_faktur = true;
            }
            if ($outstanding > 0.001) {
                $all_done = false;
                // Cek apakah item ini masih bisa difakturkan (ada qty_available_faktur)
                $available = (float)($r['qty_available_faktur'] ?? $outstanding);
                if ($available > 0.001) {
                    $has_outstanding_available = true;
                }
            }
        }

        if ($all_done) {
            // Semua item sudah terfakturkan penuh → completed
            $this->db->where('id_so', $id_so);
            $this->db->update('tbso_sales_order', [
                'status'    => 'completed',
                'update_at' => date('Y-m-d H:i:s'),
            ]);
        } elseif ($has_faktur && $has_outstanding_available) {
            // Ada faktur tapi masih ada item yang belum/sebagian terfakturkan.
            // Jika SO asalnya siap_faktur, pertahankan statusnya agar tetap muncul
            // di Admin SC untuk faktur berikutnya (contoh: pisah pajak/non-pajak).
            $next_status = $current_status === 'siap_faktur' ? 'siap_faktur' : 'partial';

            $this->db->where('id_so', $id_so);
            $this->db->update('tbso_sales_order', [
                'status'    => $next_status,
                'update_at' => date('Y-m-d H:i:s'),
            ]);
        }
        // Jika has_faktur tapi !has_outstanding_available: semua item yang ada sudah
        // difakturkan (meski ada qty tidak terkirim), tidak perlu ubah status di sini
    }

    // ================================================================
    // HELPER STOK — reservasi
    // ================================================================

    /**
     * Reservasi stok: insert ke tberp_stock_ledger (RESERVE)
     *                 + update tberp_stock_batch.qty_reserved.
     */
    private function _reservasi_stok(
        $no_so, $id_so_detail,
        $kd_barang, $exp_date, $no_lot,
        $gudang_id, $qty
    ) {
        $exp_normalized = $this->_normalizeDate($exp_date);

        try {
            $stock_batch_id = $this->_stockBatchIdForMovement(
                $kd_barang,
                $exp_normalized,
                $no_lot,
                $gudang_id,
                $qty,
                'reserve'
            );
            if ($stock_batch_id <= 0) return false;

            $this->db->where('id', $stock_batch_id);
            $this->db->set('qty_reserved', 'qty_reserved + ' . (float)$qty, false);
            $this->db->set('update_at', date('Y-m-d H:i:s'));
            $this->db->update('tberp_stock_batch');
            if ($this->db->affected_rows() < 1) return false;

            $this->db->insert('tberp_stock_ledger', [
                'kd_barang'    => $kd_barang,
                'gudang_id'    => $gudang_id,
                'no_lot'       => $no_lot,
                'expired_date' => $exp_normalized,
                'qty'          => $qty,
                'tipe'         => 'RESERVE',
                'ref_no'       => $no_so,
                'ref_type'     => 'SALES_ORDER',
                'created_at'   => date('Y-m-d H:i:s'),
            ]);
        } catch (Exception $e) { return false; }

        return true;
    }

    /**
     * Kurangi qty_reserved batch tanpa mengubah stok fisik.
     */
    private function _kurangi_reserved_batch(
        $no_so, $kd_barang, $exp_date, $no_lot,
        $gudang_id, $qty
    ) {
        $exp_normalized = $this->_normalizeDate($exp_date);

        // tberp_stock_batch — JANGAN kurangi qty_on_hand di sini
        try {
            $stock_batch_id = $this->_stockBatchIdForMovement(
                $kd_barang,
                $exp_normalized,
                $no_lot,
                $gudang_id,
                $qty,
                'release'
            );
            if ($stock_batch_id > 0) {
                $this->db->where('id', $stock_batch_id);
            } else {
                $this->db->where('kd_barang', $kd_barang);
                $this->db->where('gudang_id', $gudang_id);
                if (!empty($no_lot))         $this->db->where('no_lot', $no_lot);
                if (!empty($exp_normalized)) $this->db->where('expired_date', $exp_normalized);
            }
            $this->db->set('qty_reserved', 'GREATEST(0, qty_reserved - ' . (float)$qty . ')', false);
            $this->db->set('update_at', date('Y-m-d H:i:s'));
            $this->db->update('tberp_stock_batch');

            $this->db->insert('tberp_stock_ledger', [
                'kd_barang'    => $kd_barang,
                'gudang_id'    => $gudang_id,
                'no_lot'       => $no_lot,
                'expired_date' => $exp_normalized,
                'qty'          => $qty,
                'tipe'         => 'RELEASE',
                'ref_no'       => $no_so,
                'ref_type'     => 'SALES_ORDER_CANCEL',
                'created_at'   => date('Y-m-d H:i:s'),
            ]);
        } catch (Exception $e) { /* ignore */ }
    }

    // ================================================================
    // VALIDASI STOK
    // ================================================================

    private function _reserved_qty_for_so_batch($id_so, $kd_barang, $exp_date, $no_lot)
    {
        $exp_normalized = $this->_normalizeDate($exp_date);
        $lot = trim((string)$no_lot);

        $this->db->select('COALESCE(SUM(qty - COALESCE(qty_faktur, 0)), 0) AS qty_reserved', false);
        $this->db->from('tbso_sales_order_detail');
        $this->db->where('id_so', $id_so);
        $this->db->where('kd_barang', $kd_barang);
        if (!empty($exp_normalized)) $this->db->where('expired_date', $exp_normalized);
        $this->db->where("COALESCE(no_lot, '') = " . $this->db->escape($lot), null, false);

        $row = $this->db->get()->row_array();
        return (float)($row['qty_reserved'] ?? 0);
    }

    /**
     * Validasi stok saat membuat/update SO.
     * $exclude_id_so: lewati reserved milik SO ini sendiri (saat edit).
     */
    public function validasi_stok($details, $gudang_id, $exclude_id_so = null)
    {
        $errors = [];
        $exclude_so = $exclude_id_so
            ? $this->db->get_where('tbso_sales_order', ['id_so' => $exclude_id_so])->row_array()
            : null;

        foreach ($details as $d) {
            $stock     = $this->cek_stock(
                $d['kd_barang'],
                $d['expired_date'],
                $gudang_id,
                $d['no_lot'] ?? null
            );
            $available = $stock ? (float)$stock['available_stock'] : 0;

            if ($exclude_so && (string)$exclude_so['gudang_id'] === (string)$gudang_id) {
                $available += $this->_reserved_qty_for_so_batch(
                    $exclude_id_so,
                    $d['kd_barang'],
                    $d['expired_date'],
                    $d['no_lot'] ?? null
                );
            }

            $available = round($available, 3);
            $diminta   = round((float)$d['qty'], 3);

            if ($diminta > $available) {
                $isi      = max(1, (int)($d['isi_per_box'] ?? 1));
                $av_box   = (int)floor($available / $isi);
                $av_ecer  = (int)fmod($available, $isi);
                $req_box  = (int)($d['qty_box']    ?? 0);
                $req_ecer = (int)($d['qty_satuan'] ?? 0);

                $errors[] = "Stok tidak cukup: <b>{$d['nama_barang']}</b> "
                    . "(Exp: {$d['expired_date']}) — "
                    . "Diminta: {$req_box} box + {$req_ecer} pcs = {$diminta} pcs, "
                    . "Tersedia: {$av_box} box + {$av_ecer} pcs = {$available} pcs";
            }
        }
        return $errors;
    }

    // ================================================================
    // VALIDASI TONASE + KUBIKASI
    // ================================================================

    public function validasi_tonase_kubikasi(
        $details,
        $batas_tonase   = self::BATAS_TONASE,
        $batas_kubikasi = self::BATAS_KUBIKASI
    ) {
        $batas_tonase   = ($batas_tonase   > 0) ? (float)$batas_tonase   : self::BATAS_TONASE;
        $batas_kubikasi = ($batas_kubikasi > 0) ? (float)$batas_kubikasi : self::BATAS_KUBIKASI;

        $total_tonase = 0; $total_kubikasi = 0;
        foreach ($details as $d) {
            $qty = (float)($d['qty'] ?? 0);
            $total_tonase   += $qty * ((float)($d['berat_gram']  ?? 0) / 1000000);
            $total_kubikasi += $qty *  (float)($d['kubikasi_m3'] ?? 0);
        }

        $total_tonase   = round($total_tonase,   6);
        $total_kubikasi = round($total_kubikasi, 6);
        $warnings = [];

        if ($total_tonase > $batas_tonase && $total_kubikasi <= $batas_kubikasi)
            $warnings[] = "Tonase melebihi batas (" . round($total_tonase, 3) . " ton &gt; {$batas_tonase} ton).";
        elseif ($total_kubikasi > $batas_kubikasi && $total_tonase <= $batas_tonase)
            $warnings[] = "Kubikasi melebihi batas (" . round($total_kubikasi, 4) . " m³ &gt; {$batas_kubikasi} m³).";
        elseif ($total_tonase > $batas_tonase && $total_kubikasi > $batas_kubikasi)
            $warnings[] = "Tonase (" . round($total_tonase, 3) . " ton) DAN kubikasi ("
                . round($total_kubikasi, 4) . " m³) melebihi batas!";

        return [
            'total_tonase'   => $total_tonase,
            'total_kubikasi' => $total_kubikasi,
            'batas_tonase'   => $batas_tonase,
            'batas_kubikasi' => $batas_kubikasi,
            'warnings'       => $warnings,
        ];
    }

    // ================================================================
    // UPDATE STATUS SO
    // ================================================================

    public function update_status($id_so, $status, $update_by)
    {
        $so = $this->db->get_where('tbso_sales_order', ['id_so' => $id_so])->row_array();
        if (!$so) return false;

        $this->db->where('id_so', $id_so);
        $this->db->update('tbso_sales_order', [
            'status'    => $status,
            'update_by' => $update_by,
            'update_at' => date('Y-m-d H:i:s'),
        ]);

        if ($status === 'cancelled') {
            // Jika SO Test Market yang sudah termutasi dibatalkan, kembalikan mutasi ke Gudang Induk
            if (!empty($so['is_test_market'])) {
                $this->load->model('M_TestMarket');
                $this->M_TestMarket->reverse_transfer_so_test_market($id_so, $update_by);
            }

            $gudang_id = $so['gudang_id'];
            $details  = $this->db->get_where('tbso_sales_order_detail', ['id_so' => $id_so])->result_array();

            foreach ($details as $d) {
                $outstanding = (float)$d['qty'] - (float)$d['qty_faktur'];
                if ($outstanding <= 0) continue;

                $this->_kurangi_reserved_batch(
                    $so['no_so'],
                    $d['kd_barang'], $d['expired_date'],
                    $d['no_lot'] ?? '', $gudang_id,
                    $outstanding
                );
            }
        }

        return true;
    }

    public function delete_cancelled_so($id_so, $deletedBy = '')
    {
        $id_so = (int)$id_so;
        $so = $this->db->get_where('tbso_sales_order', ['id_so' => $id_so])->row_array();
        if (!$so) {
            return ['success' => false, 'message' => 'Sales Order tidak ditemukan.'];
        }
        $status = strtolower(trim((string)($so['status'] ?? '')));
        if (!in_array($status, ['open', 'cancelled'], true)) {
            return ['success' => false, 'message' => 'Hanya Sales Order berstatus Open atau Cancelled yang dapat dihapus Admin.'];
        }

        $fakturCount = (int)$this->db->where('id_so', $id_so)->count_all_results('tbso_faktur_penjualan');
        if ($fakturCount > 0) {
            return ['success' => false, 'message' => 'Sales Order memiliki riwayat faktur dan tidak dapat dihapus.'];
        }

        $this->db->trans_begin();
        if ($status === 'open') {
            $this->update_status($id_so, 'cancelled', $deletedBy ?: 'admin');

            $paymentMethod = strtolower(trim((string)($so['cara_pembayaran'] ?? '')));
            if (in_array($paymentMethod, ['transfer', 'bg'], true)) {
                $customer = $this->db->get_where('tb_customer', ['kd_customer' => $so['kd_customer']])->row_array();
                if ($customer && isset($customer['plafon_aktif']) && (float)$customer['plafon_aktif'] != 1000) {
                    $details = $this->db->get_where('tbso_sales_order_detail', ['id_so' => $id_so])->result_array();
                    $total = 0.0;
                    foreach ($details as $detail) {
                        $total += (float)($detail['total_harga'] ?? 0);
                    }
                    if ($total > 0) {
                        $this->db->set('plafon_aktif', 'plafon_aktif + ' . $total, false);
                        $this->db->where('kd_customer', $so['kd_customer'])->update('tb_customer');
                    }
                }
            }
        }

        if ($this->db->table_exists('tbso_approval_harga')) {
            $this->db->delete('tbso_approval_harga', ['id_so' => $id_so]);
        }
        $this->db->delete('tbso_sales_order_detail', ['id_so' => $id_so]);
        $this->db->delete('tbso_sales_order', ['id_so' => $id_so]);

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['success' => false, 'message' => 'Sales Order gagal dihapus. Periksa relasi data terkait.'];
        }
        $this->db->trans_commit();

        return ['success' => true, 'message' => 'Sales Order ' . ($so['no_so'] ?? '') . ' berhasil dihapus oleh Admin.'];
    }

    // ================================================================
    // LIST DO (tidak berubah — DO tetap dari luar modul SO)
    // ================================================================

    public function get_do_for_sales()
    {
        return $this->db->query("
            SELECT
                a.kd_do                    AS kddo,
                a.tgl_create               AS createat,
                a.tgl_pengiriman           AS tglkirim,
                a.nolambung                AS nopol,
                a.regional                 AS rute,
                a.status,
                lcs.action                 AS sales_confirm_status,
                lcs.confirm_by             AS sales_confirm_by,
                lcs.confirm_at             AS sales_confirm_at,
                lcs.note                   AS sales_confirm_note,
                (SELECT COUNT(DISTINCT kd_barang) FROM tb_detail_do WHERE kd_do = a.kd_do) AS totalbarang,
                (SELECT COUNT(DISTINCT kd_faktur)  FROM tb_detail_do WHERE kd_do = a.kd_do) AS totalfaktur
            FROM tb_do a
            LEFT JOIN tb_log_confirm_sales lcs
                ON lcs.id = (
                    SELECT l2.id
                    FROM tb_log_confirm_sales l2
                    WHERE l2.kd_do = a.kd_do
                    ORDER BY l2.confirm_at DESC, l2.id DESC
                    LIMIT 1
                )
            WHERE a.status IN (2, 3)
              AND (SELECT COUNT(DISTINCT kd_faktur) FROM tb_detail_do WHERE kd_do = a.kd_do) > 0
            ORDER BY a.tgl_create DESC
        ")->result();
    }

    public function update_sales_confirm($kd_do, $action, $confirm_by, $note = '')
    {
        $now = date('Y-m-d H:i:s');
        $this->db->where('kd_do', $kd_do);
        $this->db->update('tb_do', [
            'status' => ($action === 'siap') ? 3 : 2,
        ]);
        $this->db->insert('tb_log_confirm_sales', [
            'kd_do'      => $kd_do,
            'action'     => $action,
            'note'       => $note,
            'confirm_by' => $confirm_by,
            'confirm_at' => $now,
        ]);
        return $this->db->affected_rows();
    }

    public function get_log_confirm_sales($kd_do)
    {
        return $this->db->query("
            SELECT * FROM tb_log_confirm_sales
            WHERE kd_do = ? ORDER BY confirm_at DESC
        ", [$kd_do])->result();
    }

    public function insertlog_do($data)
    {
        return $this->db->insert('tb_log_do', $data);
    }

    public function repost_item_faktur($id_faktur, array $id_fd_list, $repost_by)
    {
        if (empty($id_fd_list)) return ['errors' => ['Tidak ada item yang dipilih.']];

        $faktur = $this->db->get_where('tbso_faktur_penjualan', ['id_faktur' => $id_faktur])->row_array();
        if (!$faktur) return ['errors' => ['Faktur tidak ditemukan.']];
        if ($faktur['status'] === 'cancelled') return ['errors' => ['Faktur sudah dibatalkan.']];

        $so = $this->db->get_where('tbso_sales_order', ['id_so' => $faktur['id_so']])->row_array();
        if (!$so) return ['errors' => ['SO tidak ditemukan.']];

        // Ambil baris faktur detail yang dipilih
        $fd_rows = $this->db
            ->where('id_faktur', $id_faktur)
            ->where_in('id', $id_fd_list)
            ->get('tbso_faktur_detail')
            ->result_array();

        if (empty($fd_rows)) return ['errors' => ['Item faktur tidak ditemukan.']];

        $this->db->trans_start();
        $qty_col = $this->_stockQtyColumn();

        foreach ($fd_rows as $fd) {
            $qty          = (float)$fd['qty'];
            $exp          = $this->_normalizeDate($fd['expired_date'] ?? '');
            $gudang_id    = $fd['gudang_id'] ?: $so['gudang_id'];
            $kd_barang    = $fd['kd_barang'];
            $no_lot       = $fd['no_lot'] ?? null;
            $id_so_detail = (int)$fd['id_so_detail'];

            // 1. Hapus baris faktur detail
            $this->db->delete('tbso_faktur_detail', ['id' => $fd['id']]);

            // Hapus gerakan OUT lama yang tepat sebelum mencatat pembalikan.
            if ($this->db->field_exists('source_detail_id', 'tberp_stock_ledger')) {
                $this->db->where('source_detail_id', (int)$fd['id'])
                    ->where('tipe', 'OUT')
                    ->delete('tberp_stock_ledger');
            }

            // 2. Kembalikan stok fisik (IN) + tambah kembali qty_reserved
            $this->db->select('id');
            $this->db->from('tberp_stock_batch');
            $this->db->where('kd_barang', $kd_barang);
            $this->db->where('gudang_id', $gudang_id);
            if (!empty($exp))    $this->db->where('expired_date', $exp);
            if (!empty($no_lot)) $this->db->where('no_lot', $no_lot);
            $this->db->limit(1);
            $batch = $this->db->get()->row_array();

            if ($batch) {
                $this->db->where('id', $batch['id']);
                $this->db->set($qty_col,       $qty_col . ' + ' . $qty, false);
                $this->db->set('qty_reserved', 'qty_reserved + ' . $qty, false);
                $this->db->set('update_at',    date('Y-m-d H:i:s'));
                $this->db->update('tberp_stock_batch');
            }

            // Ledger: IN (stok kembali)
            $this->db->insert('tberp_stock_ledger', [
                'kd_barang'    => $kd_barang,
                'gudang_id'    => $gudang_id,
                'no_lot'       => $no_lot,
                'expired_date' => $exp,
                'qty'          => $qty,
                'tipe'         => 'IN',
                'unit_cost'    => (float)($fd['hrg_pokok'] ?? 0),
                'inventory_value' => round($qty * (float)($fd['hrg_pokok'] ?? 0), 2),
                'source_detail_id' => (int)$fd['id'],
                'ref_no'       => $so['no_so'],
                'ref_type'     => 'REPOST_FAKTUR',
                'created_at'   => date('Y-m-d H:i:s'),
            ]);

            // Ledger: RESERVE (lock kembali untuk SO)
            $this->db->insert('tberp_stock_ledger', [
                'kd_barang'    => $kd_barang,
                'gudang_id'    => $gudang_id,
                'no_lot'       => $no_lot,
                'expired_date' => $exp,
                'qty'          => $qty,
                'tipe'         => 'RESERVE',
                'ref_no'       => $so['no_so'],
                'ref_type'     => 'REPOST_FAKTUR_RESERVE',
                'created_at'   => date('Y-m-d H:i:s'),
            ]);

            // 3. Kurangi qty_faktur di SO detail
            $this->db->where('id', $id_so_detail);
            $this->db->set('qty_faktur', 'GREATEST(0, qty_faktur - ' . $qty . ')', false);
            $this->db->update('tbso_sales_order_detail');

            // 4. Reset checker_loaded ke 0 HANYA jika bukan 2 (tidak dimuat)
            // Jika checker_loaded = 2 (tidak dimuat), pertahankan untuk matching logic
            $current_detail = $this->db->get_where('tbso_sales_order_detail', ['id' => $id_so_detail])->row_array();
            if ($current_detail && (int)($current_detail['checker_loaded'] ?? 0) !== 2) {
                $this->db->where('id', $id_so_detail);
                $this->db->update('tbso_sales_order_detail', [
                    'checker_loaded' => 0,
                    'qty_checker_loaded' => null,
                ]);
            }
        }

        // A. Hapus jurnal lama terlebih dahulu (baik untuk cancel maupun recalculate)
        $no_faktur = $faktur['no_faktur'];
        $q1 = $this->db->select('id_jurnal')
            ->where_in('idempotency_key', [
                'SALES_INVOICE-FAKTUR-' . $no_faktur,
                'GOODS_ISSUE-FAKTUR-' . $no_faktur
            ])
            ->get('tbkeu_jurnal')
            ->result_array();
            
        $q2 = $this->db->select('id_jurnal')
            ->where('source_type', 'PROMOSI_PENJUALAN')
            ->where('source_id', $id_faktur)
            ->get('tbkeu_jurnal')
            ->result_array();
            
        $old_journals = array_merge($q1, $q2);

        if (!empty($old_journals)) {
            $old_ids = array_column($old_journals, 'id_jurnal');
            $this->db->where_in('id_jurnal', $old_ids)->delete('tbkeu_jurnal_detail');
            if ($this->db->table_exists('tbkeu_jurnal_log')) {
                $this->db->where_in('id_jurnal', $old_ids)->delete('tbkeu_jurnal_log');
            }
            $this->db->where_in('id_jurnal', $old_ids)->delete('tbkeu_jurnal');
        }
        $this->db->delete('tbso_faktur_jurnal', ['id_faktur' => $id_faktur]);

        // 5. Cek sisa detail faktur — jika kosong, cancel faktur
        $sisa_detail = $this->db->where('id_faktur', $id_faktur)->count_all_results('tbso_faktur_detail');
        if ($sisa_detail === 0) {
            $this->db->where('id_faktur', $id_faktur);
            $this->db->update('tbso_faktur_penjualan', [
                'status'    => 'cancelled',
                'update_by' => $repost_by,
                'update_at' => date('Y-m-d H:i:s'),
            ]);
        } else {
            // Recalculate total tonase/kubikasi faktur yang tersisa
            $this->db->select('SUM(qty * berat_gram / 1000000) AS t, SUM(qty * kubikasi_m3) AS k', false);
            $this->db->where('id_faktur', $id_faktur);
            $sums = $this->db->get('tbso_faktur_detail')->row_array();
            $this->db->where('id_faktur', $id_faktur);
            $this->db->update('tbso_faktur_penjualan', [
                'total_tonase'   => round((float)($sums['t'] ?? 0), 6),
                'total_kubikasi' => round((float)($sums['k'] ?? 0), 6),
                'update_by'      => $repost_by,
                'update_at'      => date('Y-m-d H:i:s'),
            ]);

            // B. Hitung ulang dan posting jurnal baru yang terupdate
            $this->db->select('SUM(subtotal_after_disc) AS total_after', false);
            $this->db->where('id_faktur', $id_faktur);
            $remaining_sums = $this->db->get('tbso_faktur_detail')->row_array();
            $total_nilai_pesanan = (float)($remaining_sums['total_after'] ?? 0);

            $tax_rate = 0.0;
            $first_item = $this->db->limit(1)->get_where('tbso_faktur_detail', ['id_faktur' => $id_faktur])->row_array();
            if ($first_item) {
                $tax_rate = (float)($first_item['pajak'] ?? 0);
            }
            $div_factor = 1 + ($tax_rate / 100);

            $is_konsinyasi = $this->is_gudang_konsinyasi($faktur['gudang_id'] ?? null) || strtoupper(substr($faktur['no_faktur'], 0, 1)) === 'K';
            if (!$is_konsinyasi) {
                $jurnal_piutang = round($total_nilai_pesanan);
                $jurnal_penjualan = round($jurnal_piutang / $div_factor);
                $jurnal_ppn_keluar = $jurnal_piutang - $jurnal_penjualan;

                $fj = [
                    'id_faktur'      => $id_faktur,
                    'no_faktur'      => $faktur['no_faktur'],
                    'piutang_dagang' => $jurnal_piutang,
                    'penjualan'      => $jurnal_penjualan,
                    'ppn_keluar'     => $jurnal_ppn_keluar,
                    'created_at'     => date('Y-m-d H:i:s')
                ];
                if ($this->db->table_exists('tbso_faktur_jurnal')) {
                    $this->db->insert('tbso_faktur_jurnal', $fj);
                }

                if ($this->db->table_exists('tbkeu_jurnal') && $this->db->table_exists('tbkeu_jurnal_detail')) {
                    $this->load->library('Accounting_source_service');
                    $current_user_id = (int)($this->session->userdata('id_karyawan') ?: $this->session->userdata('id') ?: 0);
                    
                    $journal = $this->accounting_source_service->post_sales_invoice(
                        $faktur['no_faktur'],
                        '',
                        $current_user_id ?: null,
                        true
                    );

                    if (empty($journal['success'])) {
                        $this->db->trans_rollback();
                        return [
                            'errors' => [
                                'Repost gagal karena posting jurnal baru tidak berhasil: '
                                . ($journal['message'] ?? 'Posting jurnal gagal.')
                            ],
                        ];
                    }
                }
            }
        }

        // 6. Update status SO
        $this->_cek_dan_repost_so($faktur['id_so']);

        $this->db->trans_complete();
        if (!$this->db->trans_status()) {
            return ['errors' => ['Terjadi kesalahan database saat repost.']];
        }
        return ['success' => true, 'sisa_detail' => $sisa_detail];
    }

    /**
     * Setelah repost, set status SO kembali ke siap_faktur
     * agar SO tetap muncul di halaman Admin SC untuk difakturkan ulang
     */
    private function _cek_dan_repost_so($id_so)
    {
        $so = $this->db->get_where('tbso_sales_order', ['id_so' => $id_so])->row_array();
        if (!$so) return;

        // Setelah repost, SO selalu kembali ke status siap_faktur
        // agar bisa difakturkan ulang di halaman Admin SC
        $new_status = 'siap_faktur';
        
        $this->db->where('id_so', $id_so);
        $this->db->update('tbso_sales_order', [
            'status'    => $new_status,
            'update_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Ambil seluruh faktur yang berawalan Z (atau SO is_faktur_z = 1)
     * untuk modul Pecah Faktur Z.
     */
    /**
     * Menghitung ringkasan jumlah Faktur Z (belum dipecah, sudah dipecah, dan turunan H) secara ringan
     */
    public function get_faktur_z_stats($filter = [])
    {
        $stat = [
            'total'         => 0,
            'belum_dipecah' => 0,
            'sudah_dipecah' => 0,
            'turunan'       => 0,
            'total_nilai'   => 0,
        ];

        // Hitung Faktur Z Induk (belum vs sudah dipecah)
        $this->db->select('
            SUM(CASE WHEN (f.is_split_parent = 0 OR f.is_split_parent IS NULL) THEN 1 ELSE 0 END) AS belum_dipecah,
            SUM(CASE WHEN f.is_split_parent = 1 THEN 1 ELSE 0 END) AS sudah_dipecah,
            COUNT(*) AS total
        ', false);
        $this->db->from('tbso_faktur_penjualan f');
        $this->db->join('tbso_sales_order so', 'so.id_so = f.id_so', 'left');
        $this->db->where('f.parent_id_faktur IS NULL', null, false);
        $this->db->group_start();
        $this->db->like('f.no_faktur', 'Z', 'after');
        $this->db->or_where('so.is_faktur_z', 1);
        $this->db->group_end();

        if (!empty($filter['date1'])) {
            $this->db->where('f.tanggal_faktur >=', $filter['date1']);
        }
        if (!empty($filter['date2'])) {
            $this->db->where('f.tanggal_faktur <=', $filter['date2']);
        }
        if (!empty($filter['create_by'])) {
            $this->db->where('f.create_by', $filter['create_by']);
        }

        $rowZ = $this->db->get()->row_array();
        if ($rowZ) {
            $stat['belum_dipecah'] = (int)($rowZ['belum_dipecah'] ?? 0);
            $stat['sudah_dipecah'] = (int)($rowZ['sudah_dipecah'] ?? 0);
            $stat['total']         = (int)($rowZ['total'] ?? 0);
        }

        // Hitung Faktur Pecahan H
        $this->db->from('tbso_faktur_z_pecah p');
        if (!empty($filter['date1'])) {
            $this->db->where('p.tanggal_faktur >=', $filter['date1']);
        }
        if (!empty($filter['date2'])) {
            $this->db->where('p.tanggal_faktur <=', $filter['date2']);
        }
        if (!empty($filter['create_by'])) {
            $this->db->where('p.create_by', $filter['create_by']);
        }
        $stat['turunan'] = (int)$this->db->count_all_results();

        return $stat;
    }

    public function get_faktur_z_list($filter = [])
    {
        $detail_summary = "
            SELECT
                id_faktur,
                COUNT(*) AS total_barang,
                COALESCE(SUM(qty), 0) AS total_qty,
                COALESCE(SUM(total_harga / (1 + COALESCE(pajak, 0) / 100)), 0) AS total_nilai_faktur,
                COALESCE(SUM(total_harga - (total_harga / (1 + COALESCE(pajak, 0) / 100))), 0) AS total_pajak,
                COALESCE(SUM(total_harga), 0) AS grand_total
            FROM tbso_faktur_detail
            GROUP BY id_faktur
        ";

        $this->db->select('
            f.*,
            so.id_so,
            so.is_faktur_z,
            so.kd_rute AS so_kd_rute,
            c.nama_customer,
            c.nama_kios,
            c.regional,
            c.kd_rute AS customer_kd_rute,
            COALESCE(f.customer_name, c.nama_customer) AS display_customer_name,
            p.no_faktur AS parent_no_faktur,
            COALESCE(p.customer_name, pc.nama_customer) AS parent_customer_name,
            COALESCE(fs.total_barang, 0) AS total_barang,
            COALESCE(fs.total_qty, 0) AS total_qty,
            COALESCE(fs.total_nilai_faktur, 0) AS total_nilai_faktur,
            COALESCE(fs.total_pajak, 0) AS total_pajak,
            COALESCE(fs.grand_total, 0) AS grand_total
        ');
        $this->db->from('tbso_faktur_penjualan f');
        $this->db->join('tbso_sales_order so', 'so.id_so = f.id_so', 'left');
        $this->db->join('tb_customer c', 'c.kd_customer = f.kd_customer', 'left');
        $this->db->join('tbso_faktur_penjualan p', 'p.id_faktur = f.parent_id_faktur', 'left');
        $this->db->join('tb_customer pc', 'pc.kd_customer = p.kd_customer', 'left');
        $this->db->join('(' . $detail_summary . ') fs', 'fs.id_faktur = f.id_faktur', 'left');

        // Kriteria utama: Faktur yang diawali Z atau SO merupakan Faktur Z
        $this->db->group_start();
        $this->db->like('f.no_faktur', 'Z', 'after');
        $this->db->or_where('so.is_faktur_z', 1);
        $this->db->group_end();

        if (!empty($filter['date1'])) {
            $this->db->where('f.tanggal_faktur >=', $filter['date1']);
        }
        if (!empty($filter['date2'])) {
            $this->db->where('f.tanggal_faktur <=', $filter['date2']);
        }
        if (!empty($filter['status_faktur']) && $filter['status_faktur'] !== 'all') {
            $this->db->where('f.status', $filter['status_faktur']);
        }
        if (!empty($filter['customer_id'])) {
            $this->db->where('c.id', $filter['customer_id']);
        }
        if (!empty($filter['create_by'])) {
            $this->db->where('f.create_by', $filter['create_by']);
        }
        if (!empty($filter['search'])) {
            $q = trim((string)$filter['search']);
            $this->db->group_start();
            $this->db->like('f.no_faktur', $q);
            $this->db->or_like('f.no_so', $q);
            $this->db->or_like('f.customer_name', $q);
            $this->db->or_like('c.nama_customer', $q);
            $this->db->group_end();
        }

        if (!empty($filter['status_pecah'])) {
            if ($filter['status_pecah'] === 'belum_dipecah') {
                $this->db->where('f.parent_id_faktur IS NULL', null, false);
                $this->db->group_start();
                $this->db->where('f.is_split_parent', 0);
                $this->db->or_where('f.is_split_parent IS NULL', null, false);
                $this->db->group_end();
            } elseif ($filter['status_pecah'] === 'sudah_dipecah') {
                $this->db->where('f.parent_id_faktur IS NULL', null, false);
                $this->db->where('f.is_split_parent', 1);
            } elseif ($filter['status_pecah'] === 'turunan') {
                $this->db->where('f.parent_id_faktur IS NOT NULL', null, false);
            }
        }

        $this->db->order_by('f.id_faktur', 'DESC');
        $rows = $this->db->get()->result_array();

        // Ambil data child faktur untuk semua parent faktur yang ada di list dari tabel terpisah tbso_faktur_z_pecah
        $parent_ids = [];
        foreach ($rows as $r) {
            if (empty($r['parent_id_faktur'])) {
                $parent_ids[] = (int)$r['id_faktur'];
            }
        }

        $child_map = [];
        $allocated_map = [];
        if (!empty($parent_ids)) {
            $children = $this->db->select('p.id_pecah, p.no_faktur, COALESCE(pd.parent_id_faktur, p.parent_id_faktur) AS parent_id_faktur, p.customer_name, p.status, p.tanggal_faktur, COALESCE(SUM(pd.total_harga), 0) AS grand_total')
                ->from('tbso_faktur_z_pecah p')
                ->join('tbso_faktur_z_pecah_detail pd', 'pd.id_pecah = p.id_pecah', 'left')
                ->where('(pd.parent_id_faktur IN (' . implode(',', $parent_ids) . ') OR p.parent_id_faktur IN (' . implode(',', $parent_ids) . '))', null, false)
                ->where('p.status !=', 'cancelled')
                ->group_by('p.id_pecah, p.no_faktur, COALESCE(pd.parent_id_faktur, p.parent_id_faktur), p.customer_name, p.status, p.tanggal_faktur')
                ->order_by('p.id_pecah', 'ASC')
                ->get()
                ->result_array();

            foreach ($children as $c) {
                $pid = (int)$c['parent_id_faktur'];
                if (!isset($child_map[$pid])) {
                    $child_map[$pid] = [];
                }
                $child_map[$pid][] = $c;
            }

            // Alokasi qty per parent dari tbso_faktur_z_pecah_detail
            $child_allocations = $this->db->select('parent_id_faktur, id_so_detail, kd_barang, no_lot, expired_date, SUM(qty) as qty_allocated')
                ->from('tbso_faktur_z_pecah_detail')
                ->where_in('parent_id_faktur', $parent_ids)
                ->group_by('parent_id_faktur, id_so_detail, kd_barang, no_lot, expired_date')
                ->get()
                ->result_array();

            foreach ($child_allocations as $ca) {
                $pid = (int)$ca['parent_id_faktur'];
                $key = implode('|', [
                    $ca['id_so_detail'],
                    $ca['kd_barang'],
                    (string)$ca['no_lot'],
                    $ca['expired_date']
                ]);
                $allocated_map[$pid][$key] = (float)$ca['qty_allocated'];
            }
        }

        foreach ($rows as &$r) {
            $fid = (int)$r['id_faktur'];
            $r['child_fakturs'] = $child_map[$fid] ?? [];
            $r['child_count']   = count($r['child_fakturs']);

            if (!empty($r['parent_id_faktur'])) {
                $r['tipe_faktur'] = 'turunan';
                $r['can_split']   = false;
                $r['remaining_split_qty'] = 0;
            } else {
                // Faktur Induk
                $is_external_import = strtoupper((string)($r['so_source'] ?? '')) === 'EXTERNAL_Z';
                $is_blocked_status = $r['status'] === 'cancelled' || ($r['status'] === 'draft' && !$is_external_import);
                if ($is_blocked_status) {
                    $r['tipe_faktur'] = empty($r['is_split_parent']) ? 'belum_dipecah' : 'sudah_dipecah';
                    $r['can_split']   = false;
                    $r['remaining_split_qty'] = 0;
                } else {
                    // Cek sisa kuantitas riil berdasarkan alokasi child pecahan yang sudah ada
                    $parent_alloc = $allocated_map[$fid] ?? [];
                    $has_existing_split = !empty($parent_alloc) || !empty($r['is_split_parent']) || !empty($r['child_fakturs']);

                    if ($has_existing_split) {
                        $details = $this->get_faktur_detail($fid);
                        $total_remaining = 0;
                        $has_any_allocation = false;
                        foreach ($details as $d) {
                            $key = implode('|', [
                                $d['id_so_detail'],
                                $d['kd_barang'],
                                (string)$d['no_lot'],
                                $d['expired_date']
                            ]);
                            $allocated = $parent_alloc[$key] ?? 0.0;
                            if ($allocated > 0) {
                                $has_any_allocation = true;
                            }
                            $remaining = max(0.0, (float)$d['qty'] - $allocated);
                            $total_remaining += $remaining;
                        }
                        $r['remaining_split_qty'] = $total_remaining;

                        if ($total_remaining <= 0.001) {
                            $r['tipe_faktur'] = 'sudah_dipecah';
                            $r['can_split']   = false;
                            // Sinkronkan flag is_split_parent di database jika belum 1
                            if (empty($r['is_split_parent'])) {
                                $this->db->where('id_faktur', $fid)->update('tbso_faktur_penjualan', ['is_split_parent' => 1]);
                            }
                        } elseif ($has_any_allocation) {
                            $r['tipe_faktur'] = 'dipecah_sebagian';
                            $r['can_split']   = true;
                        } else {
                            $r['tipe_faktur'] = 'belum_dipecah';
                            $r['can_split']   = true;
                            $r['remaining_split_qty'] = (float)$r['total_qty'];
                        }
                    } else {
                        $r['tipe_faktur'] = 'belum_dipecah';
                        $r['can_split']   = true;
                        $r['remaining_split_qty'] = (float)$r['total_qty'];
                    }
                }
            }
        }
        unset($r);

        return $rows;
    }

    public function proses_split_faktur($parent_faktur, $parent_details, $splits, $username, $skema_potongan = 20)
    {
        $this->ensure_faktur_z_pecah_tables();
        $skema_potongan = ((int)$skema_potongan === 40) ? 40 : (((int)$skema_potongan === 0) ? 0 : 20);
        $disc_factor = ($skema_potongan === 40) ? 0.6 : (($skema_potongan === 0) ? 1.0 : 0.8);
        $this->db->trans_start();

        // 1. Update parent faktur: tandai telah dipecah jika seluruh kuantitasnya telah teralokasi
        $parent_items_check = $this->db->get_where('tbso_faktur_detail', ['id_faktur' => $parent_faktur['id_faktur']])->result_array();
        $child_alloc_check  = $this->db->select('id_so_detail, kd_barang, no_lot, expired_date, SUM(qty) as allocated')
            ->from('tbso_faktur_z_pecah_detail')
            ->where('parent_id_faktur', $parent_faktur['id_faktur'])
            ->group_by('id_so_detail, kd_barang, no_lot, expired_date')
            ->get()->result_array();
        $alloc_map_single = [];
        foreach ($child_alloc_check as $ca) {
            $k = implode('|', [$ca['id_so_detail'], $ca['kd_barang'], (string)$ca['no_lot'], $ca['expired_date']]);
            $alloc_map_single[$k] = (float)$ca['allocated'];
        }
        $is_fully_split_single = true;
        foreach ($parent_items_check as $pi) {
            $k = implode('|', [$pi['id_so_detail'], $pi['kd_barang'], (string)$pi['no_lot'], $pi['expired_date']]);
            if (((float)$pi['qty'] - ($alloc_map_single[$k] ?? 0.0)) > 0.0001) {
                $is_fully_split_single = false;
                break;
            }
        }

        $this->db->where('id_faktur', $parent_faktur['id_faktur']);
        $this->db->update('tbso_faktur_penjualan', [
            'is_split_parent' => $is_fully_split_single ? 1 : 0,
            'update_by'       => $username,
            'update_at'       => date('Y-m-d H:i:s')
        ]);

        $this->load->model('M_ActivityLog');
        
        $this->M_ActivityLog->log(
            $parent_faktur['no_so'], 
            $parent_faktur['no_faktur'], 
            'SPLIT_FAKTUR',
            'Faktur Z ' . $parent_faktur['no_faktur'] . ' dipecah oleh ' . $username,
            $username,
            'Faktur dipecah menjadi ' . count($splits) . ' faktur pecahan (Kode H).'
        );

        $generated_numbers = [];

        // 2. Buat child faktur di tabel terpisah tbso_faktur_z_pecah (Kode Awalan H)
        foreach ($splits as $idx => $s) {
            $kd_cust = trim((string)($s['kd_customer'] ?? ''));
            $cust_acak = $this->db->get_where('tb_customer_acak', ['kd_customer' => $kd_cust])->row_array();
            if ($cust_acak) {
                $customer_name = $cust_acak['kontak_person'] . ' (' . $cust_acak['nama_toko'] . ')';
            } else {
                $cust = $this->db->get_where('tb_customer', ['kd_customer' => $kd_cust])->row_array();
                $customer_name = $cust ? $cust['nama_customer'] : 'Unknown Customer';
            }

            // Hasil pecahan menggunakan kode awalan H
            $no_faktur_child = $this->_generate_and_track_no_faktur('H', $generated_numbers);

            $tgl_faktur = !empty($parent_faktur['tanggal_faktur']) ? $parent_faktur['tanggal_faktur'] : date('Y-m-d');
            $tgl_tempo  = !empty($parent_faktur['tanggal_jatuh_tempo']) ? $parent_faktur['tanggal_jatuh_tempo'] : null;
            $tempo_calc = (int)($parent_faktur['tempo'] ?? ($parent_faktur['jtempo'] ?? 0));
            if ($tempo_calc <= 0 && !empty($tgl_faktur) && !empty($tgl_tempo)) {
                $diff = round((strtotime($tgl_tempo) - strtotime($tgl_faktur)) / 86400);
                if ($diff > 0) {
                    $tempo_calc = (int)$diff;
                }
            }
            if ($tempo_calc <= 0) {
                $tempo_calc = 30; // Default tempo distribusi Karisma ERP
            }
            if (empty($tgl_tempo)) {
                $tgl_tempo = date('Y-m-d', strtotime($tgl_faktur . " +{$tempo_calc} days"));
            }

            $fh = [
                'no_faktur'           => $no_faktur_child,
                'parent_id_faktur'    => $parent_faktur['id_faktur'],
                'parent_no_faktur'    => $parent_faktur['no_faktur'],
                'id_so'               => $parent_faktur['id_so'],
                'no_so'               => $parent_faktur['no_so'],
                'kd_customer'         => $kd_cust,
                'customer_name'       => $customer_name,
                'gudang_id'           => $parent_faktur['gudang_id'],
                'tanggal_faktur'      => $tgl_faktur,
                'tanggal_jatuh_tempo' => $tgl_tempo,
                'salesman'            => $parent_faktur['salesman'],
                'cara_pembayaran'     => 'tempo',
                'jtempo'              => $tempo_calc,
                'tempo'               => $tempo_calc,
                'catatan'             => 'Pecahan dari Faktur Z ' . $parent_faktur['no_faktur'] . "\n" . ($parent_faktur['catatan'] ?? ''),
                'status'              => 'confirmed',
                'skema_potongan'      => $skema_potongan,
                'create_by'           => $username,
                'create_at'           => date('Y-m-d H:i:s'),
                'total_tonase'        => 0,
                'total_kubikasi'      => 0
            ];

            $this->db->insert('tbso_faktur_z_pecah', $fh);
            $child_id_pecah = $this->db->insert_id();

            $items = $s['items'] ?? [];
            $child_details_logged = [];

            foreach ($parent_details as $pd) {
                $itemId = $pd['id'];
                $qty_allocated = isset($items[$itemId]) ? (float)$items[$itemId] : 0.0;

                if ($qty_allocated > 0) {
                    $isi = max(1, (int)($pd['isi_per_box'] ?? 1));
                    $qty_box = floor($qty_allocated / $isi);
                    $qty_satuan = fmod($qty_allocated, $isi);

                    // Harga satuan pada Faktur Pecahan H sesuai skema potongan yang dipilih
                    $hrg_satuan_pecah     = round((float)$pd['hrg_satuan'] * $disc_factor, 2);
                    $subtotal_before_disc = $qty_allocated * $hrg_satuan_pecah;
                    $subtotal_after_disc  = $subtotal_before_disc * (1 - ((float)($pd['disc'] ?? 0) / 100));
                    $tax_rate             = (float)($pd['pajak'] ?? 0);
                    $total_harga          = $subtotal_after_disc;

                    $fd = [
                        'id_pecah'                => $child_id_pecah,
                        'no_faktur'               => $no_faktur_child,
                        'parent_id_faktur'        => $parent_faktur['id_faktur'],
                        'parent_no_faktur'        => $parent_faktur['no_faktur'],
                        'id_faktur_detail_parent' => $pd['id'],
                        'id_so'                   => $pd['id_so'],
                        'id_so_detail'            => $pd['id_so_detail'],
                        'kd_barang'               => $pd['kd_barang'],
                        'nama_barang'             => $pd['nama_barang'],
                        'no_lot'                  => $pd['no_lot'],
                        'expired_date'            => $pd['expired_date'],
                        'qty'                     => $qty_allocated,
                        'qty_box'                 => $qty_box,
                        'qty_satuan'              => $qty_satuan,
                        'isi_per_box'             => $pd['isi_per_box'] ?? 1,
                        'satuan'                  => $pd['satuan'] ?? 'PCS',
                        'hrg_satuan'              => $hrg_satuan_pecah,
                        'hrg_pokok'               => $pd['hrg_pokok'] ?? 0,
                        'disc'                    => $pd['disc'] ?? 0,
                        'pajak'                   => $tax_rate,
                        'subtotal_before_disc'    => $subtotal_before_disc,
                        'subtotal_after_disc'     => $subtotal_after_disc,
                        'total_harga'             => $total_harga,
                        'berat_gram'              => $pd['berat_gram'] ?? 0,
                        'kubikasi_m3'             => $pd['kubikasi_m3'] ?? 0,
                        'gudang_id'               => $pd['gudang_id'] ?? $parent_faktur['gudang_id'],
                        'create_by'               => $username,
                        'create_at'               => date('Y-m-d H:i:s')
                    ];

                    $this->db->insert('tbso_faktur_z_pecah_detail', $fd);
                    $child_details_logged[] = $pd['nama_barang'] . " (" . $qty_allocated . " " . ($pd['satuan'] ?? 'PCS') . ")";
                }
            }

            $this->db->select('SUM(qty * berat_gram / 1000000) AS t, SUM(qty * kubikasi_m3) AS k', false);
            $this->db->where('id_pecah', $child_id_pecah);
            $sums = $this->db->get('tbso_faktur_z_pecah_detail')->row_array();

            $this->db->where('id_pecah', $child_id_pecah);
            $this->db->update('tbso_faktur_z_pecah', [
                'total_tonase'   => round((float)($sums['t'] ?? 0), 6),
                'total_kubikasi' => round((float)($sums['k'] ?? 0), 6)
            ]);

            // Terbitkan Jurnal Penjualan resmi untuk Faktur Pecahan H
            $this->load->model('M_Journal');
            $this->M_Journal->post_jurnal_penjualan_faktur_h($child_id_pecah);

            $this->M_ActivityLog->log(
                $parent_faktur['no_so'],
                $no_faktur_child,
                'BUAT_FAKTUR_PECAHAN_H',
                'Faktur pecahan ' . $no_faktur_child . ' dibuat untuk customer ' . $customer_name . ' (' . $kd_cust . ') dari induk ' . $parent_faktur['no_faktur'],
                $username,
                "Item:\n" . implode("\n", $child_details_logged)
            );
        }

        $this->db->trans_complete();
        return $this->db->trans_status();
    }

    /**
     * Memproses pemecahan beberapa Faktur Z sekaligus (Batch Split) menjadi N faktur pecahan (Kode H).
     *
     * @param array $parent_fakturs Array of Faktur Z induk yang dipilih (key by id_faktur)
     * @param array $parent_details Array of detail barang Faktur Z (key by tbso_faktur_detail.id)
     * @param array $splits Array of slot pecahan dari form
     * @param string $username Username pemroses
     * @return array Status proses [success => bool, total_created => int, message => string]
     */
    public function proses_split_faktur_batch($parent_fakturs, $parent_details, $splits, $username, $skema_potongan = 20)
    {
        $this->ensure_faktur_z_pecah_tables();
        $skema_potongan = ((int)$skema_potongan === 40) ? 40 : (((int)$skema_potongan === 0) ? 0 : 20);
        $disc_factor = ($skema_potongan === 40) ? 0.6 : (($skema_potongan === 0) ? 1.0 : 0.8);
        $this->db->trans_start();

        $this->load->model('M_ActivityLog');
        $generated_numbers = [];
        $created_fakturs = [];
        $affected_parent_ids = [];

        // Kumpulkan parent nomor faktur untuk catatan
        $parent_no_list = array_values(array_unique(array_column($parent_fakturs, 'no_faktur')));
        $parent_no_str = implode(', ', $parent_no_list);

        foreach ($splits as $split_idx => $s) {
            $kd_cust = trim((string)($s['kd_customer'] ?? ''));
            if (empty($kd_cust)) {
                continue; // Lewati jika customer belum dipilih
            }

            $items = $s['items'] ?? [];
            $has_qty = false;
            foreach ($items as $it) {
                if ((float)($it['qty'] ?? 0) > 0.0001) {
                    $has_qty = true;
                    break;
                }
            }
            if (!$has_qty) {
                continue; // Lewati jika tidak ada barang yang dialokasikan
            }

            $cust_acak = $this->db->get_where('tb_customer_acak', ['kd_customer' => $kd_cust])->row_array();
            if ($cust_acak) {
                $customer_name = $cust_acak['kontak_person'] . ' (' . $cust_acak['nama_toko'] . ')';
            } else {
                $cust = $this->db->get_where('tb_customer', ['kd_customer' => $kd_cust])->row_array();
                $customer_name = $cust ? $cust['nama_customer'] : ($s['customer_name'] ?? 'Unknown Customer');
            }

            // Nomor faktur pecahan berawalan kode H
            $no_faktur_child = $this->_generate_and_track_no_faktur('H', $generated_numbers);

            // Identifikasi parent faktur dari item-item yang dialokasikan pada slot ini
            $slot_parent_ids = [];
            foreach ($items as $detail_id => $it) {
                if ((float)($it['qty'] ?? 0) > 0.0001 && isset($parent_details[$detail_id])) {
                    $pid = (int)$parent_details[$detail_id]['id_faktur'];
                    $slot_parent_ids[$pid] = true;
                }
            }

            $primary_pid = !empty($slot_parent_ids) ? array_keys($slot_parent_ids)[0] : 0;
            $slot_parent = $parent_fakturs[$primary_pid] ?? reset($parent_fakturs);
            $parent_id_header = (int)($slot_parent['id_faktur'] ?? 0);

            // Jika item berasal dari Faktur Z tertentu, gunakan nomor Faktur Z tersebut
            $slot_parent_nos = [];
            foreach (array_keys($slot_parent_ids) as $pid_in_slot) {
                if (isset($parent_fakturs[$pid_in_slot]['no_faktur'])) {
                    $slot_parent_nos[] = $parent_fakturs[$pid_in_slot]['no_faktur'];
                }
            }
            $parent_no_full   = !empty($slot_parent_nos) ? implode(', ', array_unique($slot_parent_nos)) : (string)($slot_parent['no_faktur'] ?? '');
            $parent_no_header = substr($parent_no_full, 0, 50);

            // Tanggal faktur pecahan H harus mengikuti tanggal Faktur Z Induknya
            $tgl_faktur = !empty($slot_parent['tanggal_faktur']) ? $slot_parent['tanggal_faktur'] : (!empty($s['tanggal_faktur']) ? $s['tanggal_faktur'] : date('Y-m-d'));
            $tgl_tempo  = !empty($slot_parent['tanggal_jatuh_tempo']) ? $slot_parent['tanggal_jatuh_tempo'] : (!empty($s['tanggal_jatuh_tempo']) ? $s['tanggal_jatuh_tempo'] : null);

            $tempo_calc = (int)($slot_parent['tempo'] ?? ($slot_parent['jtempo'] ?? 0));
            if (!empty($tgl_faktur) && !empty($tgl_tempo)) {
                $diff = round((strtotime($tgl_tempo) - strtotime($tgl_faktur)) / 86400);
                if ($diff > 0) {
                    $tempo_calc = (int)$diff;
                }
            }
            if ($tempo_calc <= 0) {
                $tempo_calc = 30; // Default tempo distribusi Karisma ERP
            }
            if (empty($tgl_tempo)) {
                $tgl_tempo = date('Y-m-d', strtotime($tgl_faktur . " +{$tempo_calc} days"));
            }

            // Koreksi otomatis skema_potongan bila rasio harga satuan detail terhadap harga asli Faktur Z adalah 100% (tanpa potongan)
            $detected_slot_skema = $skema_potongan;
            $slot_sum_pecah = 0.0;
            $slot_sum_asli  = 0.0;
            foreach ($items as $detail_id => $it) {
                $q_chk = (float)($it['qty'] ?? 0);
                if ($q_chk > 0.0001 && isset($parent_details[$detail_id])) {
                    $pd_chk = $parent_details[$detail_id];
                    $hrg_asli_chk = (float)($pd_chk['hrg_satuan'] ?? 0);
                    $hrg_pecah_chk = (isset($it['hrg_satuan']) && is_numeric($it['hrg_satuan']))
                        ? (float)$it['hrg_satuan']
                        : round($hrg_asli_chk * $disc_factor, 2);
                    $slot_sum_asli  += ($q_chk * $hrg_asli_chk);
                    $slot_sum_pecah += ($q_chk * $hrg_pecah_chk);
                }
            }
            if ($slot_sum_asli > 0 && $slot_sum_pecah > 0) {
                $slot_ratio = $slot_sum_pecah / $slot_sum_asli;
                if ($slot_ratio >= 0.98) {
                    $detected_slot_skema = 0;
                } elseif ($slot_ratio <= 0.62) {
                    $detected_slot_skema = 40;
                } elseif ($slot_ratio >= 0.78 && $slot_ratio <= 0.82) {
                    $detected_slot_skema = 20;
                }
            }

            $fh = [
                'no_faktur'           => $no_faktur_child,
                'parent_id_faktur'    => $parent_id_header,
                'parent_no_faktur'    => $parent_no_header,
                'id_so'               => (int)($slot_parent['id_so'] ?? 0),
                'no_so'               => (string)($slot_parent['no_so'] ?? ''),
                'kd_customer'         => $kd_cust,
                'customer_name'       => $customer_name,
                'gudang_id'           => $slot_parent['gudang_id'] ?? null,
                'tanggal_faktur'      => $tgl_faktur,
                'tanggal_jatuh_tempo' => $tgl_tempo,
                'salesman'            => $slot_parent['salesman'] ?? null,
                'cara_pembayaran'     => 'tempo',
                'jtempo'              => $tempo_calc,
                'tempo'               => $tempo_calc,
                'catatan'             => 'Pecahan Massal dari Faktur Z: ' . $parent_no_full . "\n" . trim((string)($s['catatan'] ?? '')),
                'status'              => 'confirmed',
                'skema_potongan'      => $detected_slot_skema,
                'create_by'           => $username,
                'create_at'           => date('Y-m-d H:i:s'),
                'total_tonase'        => 0,
                'total_kubikasi'      => 0
            ];

            $this->db->insert('tbso_faktur_z_pecah', $fh);
            $child_id_pecah = $this->db->insert_id();

            $child_details_logged = [];

            foreach ($items as $detail_id => $it) {
                $qty_allocated = (float)($it['qty'] ?? 0);
                if ($qty_allocated <= 0.0001) {
                    continue;
                }

                if (!isset($parent_details[$detail_id])) {
                    continue;
                }

                $pd = $parent_details[$detail_id];
                $pid = (int)$pd['id_faktur'];
                $affected_parent_ids[$pid] = true;

                $isi = max(1, (int)($pd['isi_per_box'] ?? 1));
                $qty_box = floor($qty_allocated / $isi);
                $qty_satuan = fmod($qty_allocated, $isi);

                // Harga satuan pada faktur pecahan H sesuai skema potongan yang dipilih
                $hrg_satuan = isset($it['hrg_satuan']) && is_numeric($it['hrg_satuan'])
                    ? (float)$it['hrg_satuan']
                    : round((float)$pd['hrg_satuan'] * $disc_factor, 2);

                $disc = isset($it['disc']) && is_numeric($it['disc'])
                    ? (float)$it['disc']
                    : (float)($pd['disc'] ?? 0);

                $pajak = isset($it['pajak']) && is_numeric($it['pajak'])
                    ? (float)$it['pajak']
                    : (float)($pd['pajak'] ?? 0);

                $subtotal_before = $qty_allocated * $hrg_satuan;
                $subtotal_after  = $subtotal_before * (1 - ($disc / 100));
                $total_harga     = $subtotal_after;

                $parent_item_faktur_no = $parent_fakturs[$pid]['no_faktur'] ?? $pd['no_faktur'];

                $fd = [
                    'id_pecah'                => $child_id_pecah,
                    'no_faktur'               => $no_faktur_child,
                    'parent_id_faktur'        => $pid,
                    'parent_no_faktur'        => $parent_item_faktur_no,
                    'id_faktur_detail_parent' => $pd['id'],
                    'id_so'                   => $pd['id_so'],
                    'id_so_detail'            => $pd['id_so_detail'],
                    'kd_barang'               => $pd['kd_barang'],
                    'nama_barang'             => $pd['nama_barang'],
                    'no_lot'                  => $pd['no_lot'],
                    'expired_date'            => $pd['expired_date'],
                    'qty'                     => $qty_allocated,
                    'qty_box'                 => $qty_box,
                    'qty_satuan'              => $qty_satuan,
                    'isi_per_box'             => $isi,
                    'satuan'                  => $pd['satuan'] ?? 'PCS',
                    'hrg_satuan'              => $hrg_satuan,
                    'hrg_pokok'               => (float)($pd['hrg_pokok'] ?? 0),
                    'disc'                    => $disc,
                    'pajak'                   => $pajak,
                    'subtotal_before_disc'    => $subtotal_before,
                    'subtotal_after_disc'     => $subtotal_after,
                    'total_harga'             => $total_harga,
                    'berat_gram'              => (float)($pd['berat_gram'] ?? 0),
                    'kubikasi_m3'             => (float)($pd['kubikasi_m3'] ?? 0),
                    'gudang_id'               => $pd['gudang_id'] ?? ($slot_parent['gudang_id'] ?? null),
                    'create_by'               => $username,
                    'create_at'               => date('Y-m-d H:i:s')
                ];

                $this->db->insert('tbso_faktur_z_pecah_detail', $fd);
                $child_details_logged[] = $pd['nama_barang'] . " (" . $qty_allocated . " " . ($pd['satuan'] ?? 'PCS') . " @ Rp " . number_format($hrg_satuan, 0, ',', '.') . ")";
            }

            // Update total tonase dan kubikasi
            $this->db->select('SUM(qty * berat_gram / 1000000) AS t, SUM(qty * kubikasi_m3) AS k', false);
            $this->db->where('id_pecah', $child_id_pecah);
            $sums = $this->db->get('tbso_faktur_z_pecah_detail')->row_array();

            $this->db->where('id_pecah', $child_id_pecah);
            $this->db->update('tbso_faktur_z_pecah', [
                'total_tonase'   => round((float)($sums['t'] ?? 0), 6),
                'total_kubikasi' => round((float)($sums['k'] ?? 0), 6)
            ]);

            // Terbitkan Jurnal Penjualan resmi untuk Faktur Pecahan H
            $this->load->model('M_Journal');
            $this->M_Journal->post_jurnal_penjualan_faktur_h($child_id_pecah);

            $this->M_ActivityLog->log(
                $slot_parent['no_so'] ?? '-',
                $no_faktur_child,
                'BUAT_FAKTUR_PECAHAN_H_BATCH',
                'Faktur pecahan massal ' . $no_faktur_child . ' dibuat untuk customer ' . $customer_name . ' (' . $kd_cust . ') dari Faktur Z: ' . $parent_no_header,
                $username,
                "Item:\n" . implode("\n", $child_details_logged)
            );

            $created_fakturs[] = $no_faktur_child;
        }

        // Tandai parent faktur yang terpengaruh sebagai telah dipecah jika seluruh kuantitasnya telah teralokasi
        if (!empty($affected_parent_ids)) {
            foreach (array_keys($affected_parent_ids) as $pid) {
                $parent_items_b = $this->db->get_where('tbso_faktur_detail', ['id_faktur' => $pid])->result_array();
                $child_alloc_b  = $this->db->select('id_so_detail, kd_barang, no_lot, expired_date, SUM(qty) as allocated')
                    ->from('tbso_faktur_z_pecah_detail')
                    ->where('parent_id_faktur', $pid)
                    ->group_by('id_so_detail, kd_barang, no_lot, expired_date')
                    ->get()->result_array();
                $alloc_map_b = [];
                foreach ($child_alloc_b as $ca) {
                    $k = implode('|', [$ca['id_so_detail'], $ca['kd_barang'], (string)$ca['no_lot'], $ca['expired_date']]);
                    $alloc_map_b[$k] = (float)$ca['allocated'];
                }
                $is_fully_b = true;
                foreach ($parent_items_b as $pi) {
                    $k = implode('|', [$pi['id_so_detail'], $pi['kd_barang'], (string)$pi['no_lot'], $pi['expired_date']]);
                    if (((float)$pi['qty'] - ($alloc_map_b[$k] ?? 0.0)) > 0.0001) {
                        $is_fully_b = false;
                        break;
                    }
                }
                $this->db->where('id_faktur', $pid)->update('tbso_faktur_penjualan', [
                    'is_split_parent' => $is_fully_b ? 1 : 0,
                    'update_by'       => $username,
                    'update_at'       => date('Y-m-d H:i:s')
                ]);

                // Void jurnal Faktur Z Induk agar tidak dobel di laporan keuangan
                if (!empty($parent_fakturs[$pid]['no_faktur'])) {
                    $this->M_Journal->void_jurnal_faktur_z_induk($parent_fakturs[$pid]['no_faktur']);
                }
            }
        }

        $this->db->trans_complete();

        return [
            'success'       => $this->db->trans_status() && !empty($created_fakturs),
            'total_created' => count($created_fakturs),
            'created_list'  => $created_fakturs
        ];
    }

    /**
     * Memproses pemecahan otomatis seluruh Faktur Z milik satu kios sekaligus (Auto-Split per Kios).
     * Aturan:
     * 1. Maksimal nilai nominal per Faktur H adalah $max_nominal_per_faktur (default Rp 25.000.000).
     * 2. Faktur Z dengan nilai <= 25 juta hanya dipecah menjadi 1 Faktur H.
     * 3. Faktur Z dengan nilai > 25 juta dipecah proporsional menjadi multiple Faktur H.
     * 4. Setiap Faktur Z terisolasi (barang tidak bercampur antar Faktur Z).
     * 5. Customer acak dialokasikan secara merata dari master customer acak kios tersebut.
     *
     * @param string $kd_customer Kode customer induk / kios
     * @param float $max_nominal_per_faktur Batas maksimal nilai per Faktur H (default 25.000.000)
     * @param string $username Username pemroses
     * @return array Hasil pemrosesan
     */
    public function auto_split_faktur_kios($kd_customer, $max_nominal_per_faktur = 25000000, $username = 'system', $pakai_potongan_20 = 20)
    {
        $this->ensure_customer_acak_table();
        $this->ensure_faktur_z_pecah_tables();

        $max_nominal_per_faktur = (float)$max_nominal_per_faktur;
        if ($max_nominal_per_faktur <= 0) {
            $max_nominal_per_faktur = 25000000;
        }

        if ((string)$pakai_potongan_20 === '40' || (int)$pakai_potongan_20 === 40) {
            $skema_potongan = 40;
            $disc_factor = 0.6;
        } elseif ((string)$pakai_potongan_20 === '0' || $pakai_potongan_20 === false || (int)$pakai_potongan_20 === 0) {
            $skema_potongan = 0;
            $disc_factor = 1.0;
        } else {
            $skema_potongan = 20;
            $disc_factor = 0.8;
        }

        // 1. Ambil data customer induk
        $customer = $this->db->get_where('tb_customer', ['kd_customer' => $kd_customer])->row_array();
        $nama_kios = !empty($customer['nama_kios']) ? $customer['nama_kios'] : ($customer['nama_customer'] ?? '');

        // 2. Ambil kontak acak kios ini (hanya yang belum mencapai limit 250 juta)
        $all_contacts = $this->get_customers_acak_by_kios($nama_kios, $kd_customer);
        $contacts = [];
        if (!empty($all_contacts)) {
            foreach ($all_contacts as $c) {
                if (empty($c['is_limit_reached']) && (float)($c['total_nominal_pecah'] ?? 0) < self::LIMIT_KONTAK_PERSON_FAKTUR_H) {
                    $c['_running_sisa'] = isset($c['sisa_limit_h'])
                        ? (float)$c['sisa_limit_h']
                        : max(0.0, self::LIMIT_KONTAK_PERSON_FAKTUR_H - (float)($c['total_nominal_pecah'] ?? 0));
                    $contacts[] = $c;
                }
            }

            if (empty($contacts)) {
                return [
                    'success' => false,
                    'message' => 'Semua kontak person customer acak untuk kios <b>' . htmlspecialchars($nama_kios) . '</b> telah mencapai batas maksimal limit transaksi Rp 250.000.000. Silakan tambahkan kontak person baru.'
                ];
            }
        }

        // 3. Ambil seluruh Faktur Z milik kios ini yang belum dipecah
        $this->db->select('*');
        $this->db->from('tbso_faktur_penjualan');
        $this->db->where('kd_customer', $kd_customer);
        $this->db->like('no_faktur', 'Z', 'after');
        $this->db->where('is_split_parent', 0);
        $this->db->group_start();
        $this->db->where_in('status', ['confirmed', 'selesai', 'selesai_do', 'proses_do']);
        $this->db->or_group_start();
        $this->db->where('status', 'draft');
        $this->db->where('so_source', 'EXTERNAL_Z');
        $this->db->group_end();
        $this->db->group_end();
        $this->db->order_by('id_faktur', 'ASC');
        $fakturs = $this->db->get()->result_array();

        if (empty($fakturs)) {
            return [
                'success' => false,
                'message' => 'Tidak ada Faktur Z yang siap dipecah untuk kios ini (semua sudah dipecah atau belum confirmed).'
            ];
        }

        $this->db->trans_start();
        $this->load->model('M_ActivityLog');

        $generated_numbers        = [];
        $created_fakturs          = [];
        $processed_parent_fakturs = [];
        $contact_idx              = 0;

        // 4. Proses masing-masing Faktur Z secara TERISOLASI
        foreach ($fakturs as $parent_faktur) {
            $details = $this->get_faktur_detail($parent_faktur['id_faktur']);
            if (empty($details)) {
                continue;
            }

            // Kumpulkan bucket pecahan H HANYA untuk Faktur Z ini
            $h_buckets = [];
            $current_bucket = [
                'items'         => [],
                'total_nominal' => 0.0,
                'total_qty'     => 0.0
            ];

            foreach ($details as $pd) {
                $qty_remaining = (float)($pd['qty'] ?? 0);
                if ($qty_remaining <= 0.0001) {
                    continue;
                }

                // Harga satuan pada faktur pecahan H
                $hrg_satuan_pecah     = round((float)$pd['hrg_satuan'] * $disc_factor, 2);
                $disc                 = (float)($pd['disc'] ?? 0);
                $effective_unit_price = round($hrg_satuan_pecah * (1 - ($disc / 100)), 2);

                while ($qty_remaining > 0.0001) {
                    $remaining_budget = $max_nominal_per_faktur - $current_bucket['total_nominal'];

                    // Jika budget pada bucket berjalan sudah penuh / habis
                    if ($remaining_budget <= 0.01 && !empty($current_bucket['items'])) {
                        $h_buckets[] = $current_bucket;
                        $current_bucket = ['items' => [], 'total_nominal' => 0.0, 'total_qty' => 0.0];
                        $remaining_budget = $max_nominal_per_faktur;
                    }

                    // Hitung jumlah kuantitas yang muat dalam sisa plafon
                    if ($effective_unit_price <= 0.01) {
                        $fit_qty = $qty_remaining;
                    } else {
                        $fit_qty = floor($remaining_budget / $effective_unit_price);
                    }

                    if ($fit_qty >= $qty_remaining) {
                        // Seluruh sisa qty muat pada bucket saat ini
                        $alloc_qty = $qty_remaining;
                        $subtotal  = round($alloc_qty * $effective_unit_price, 2);

                        $current_bucket['items'][] = [
                            'detail'      => $pd,
                            'qty'         => $alloc_qty,
                            'hrg_satuan'  => $hrg_satuan_pecah,
                            'total_harga' => $subtotal
                        ];
                        $current_bucket['total_nominal'] += $subtotal;
                        $current_bucket['total_qty']     += $alloc_qty;
                        $qty_remaining = 0;
                    } elseif ($fit_qty > 0) {
                        // Sebagian qty muat pada bucket saat ini
                        $alloc_qty = $fit_qty;
                        $subtotal  = round($alloc_qty * $effective_unit_price, 2);

                        $current_bucket['items'][] = [
                            'detail'      => $pd,
                            'qty'         => $alloc_qty,
                            'hrg_satuan'  => $hrg_satuan_pecah,
                            'total_harga' => $subtotal
                        ];
                        $current_bucket['total_nominal'] += $subtotal;
                        $current_bucket['total_qty']     += $alloc_qty;
                        $qty_remaining -= $alloc_qty;

                        // Tutup bucket saat ini karena sudah penuh
                        $h_buckets[] = $current_bucket;
                        $current_bucket = ['items' => [], 'total_nominal' => 0.0, 'total_qty' => 0.0];
                    } else {
                        // fit_qty == 0: sisa plafon tidak cukup untuk 1 pcs
                        if (!empty($current_bucket['items'])) {
                            // Tutup bucket yang sedang berjalan dan buka bucket baru
                            $h_buckets[] = $current_bucket;
                            $current_bucket = ['items' => [], 'total_nominal' => 0.0, 'total_qty' => 0.0];
                        } else {
                            // Bucket kosong tetapi harga 1 pcs barang melebihi $max_nominal_per_faktur
                            $alloc_qty = min(1.0, $qty_remaining);
                            $subtotal  = round($alloc_qty * $effective_unit_price, 2);

                            $current_bucket['items'][] = [
                                'detail'      => $pd,
                                'qty'         => $alloc_qty,
                                'hrg_satuan'  => $hrg_satuan_pecah,
                                'total_harga' => $subtotal
                            ];
                            $current_bucket['total_nominal'] += $subtotal;
                            $current_bucket['total_qty']     += $alloc_qty;
                            $qty_remaining -= $alloc_qty;

                            $h_buckets[] = $current_bucket;
                            $current_bucket = ['items' => [], 'total_nominal' => 0.0, 'total_qty' => 0.0];
                        }
                    }
                }
            }

            // Simpan bucket terakhir jika masih ada item
            if (!empty($current_bucket['items'])) {
                $h_buckets[] = $current_bucket;
            }

            // 5. Buat Faktur H dari masing-masing bucket untuk Faktur Z ini
            foreach ($h_buckets as $bucket) {
                if (empty($bucket['items'])) {
                    continue;
                }

                // Tentukan kontak acak penerima yang sisa kuota limit 250 jutanya mencukupi nominal bucket ini
                if (!empty($contacts)) {
                    $bucket_nom = (float)($bucket['total_nominal'] ?? 0);
                    $n_contacts = count($contacts);
                    $chosen_idx = null;

                    for ($step = 0; $step < $n_contacts; $step++) {
                        $try_idx = ($contact_idx + $step) % $n_contacts;
                        if (($contacts[$try_idx]['_running_sisa'] ?? 0) + 0.01 >= $bucket_nom) {
                            $chosen_idx  = $try_idx;
                            $contact_idx = ($try_idx + 1) % $n_contacts;
                            break;
                        }
                    }

                    if ($chosen_idx === null) {
                        $this->db->trans_rollback();
                        return [
                            'success' => false,
                            'message' => 'Tidak ada kontak person pada kios <b>' . htmlspecialchars($nama_kios) . '</b> yang memiliki sisa kuota limit cukup untuk pecahan Faktur H sebesar Rp ' . number_format($bucket_nom, 0, ',', '.') . '. Silakan gunakan plafon maksimal yang lebih kecil atau tambahkan kontak person baru.'
                        ];
                    }

                    $contacts[$chosen_idx]['_running_sisa'] = max(0.0, $contacts[$chosen_idx]['_running_sisa'] - $bucket_nom);
                    $selected_contact = $contacts[$chosen_idx];
                    $kd_cust_h        = $selected_contact['kd_customer'];
                    $customer_name_h  = $selected_contact['kontak_person'] . ' (' . $selected_contact['nama_toko'] . ')';
                } else {
                    $kd_cust_h       = $parent_faktur['kd_customer'];
                    $customer_name_h = !empty($customer['nama_customer']) ? $customer['nama_customer'] : ($parent_faktur['nama_customer'] ?? 'Customer Induk');
                }

                $no_faktur_child = $this->_generate_and_track_no_faktur('H', $generated_numbers);

                $tgl_faktur = !empty($parent_faktur['tanggal_faktur']) ? $parent_faktur['tanggal_faktur'] : date('Y-m-d');
                $tgl_tempo  = !empty($parent_faktur['tanggal_jatuh_tempo']) ? $parent_faktur['tanggal_jatuh_tempo'] : null;
                $tempo_calc = (int)($parent_faktur['tempo'] ?? ($parent_faktur['jtempo'] ?? 0));
                if ($tempo_calc <= 0 && !empty($tgl_faktur) && !empty($tgl_tempo)) {
                    $diff = round((strtotime($tgl_tempo) - strtotime($tgl_faktur)) / 86400);
                    if ($diff > 0) {
                        $tempo_calc = (int)$diff;
                    }
                }
                if ($tempo_calc <= 0) {
                    $tempo_calc = 30; // Default tempo distribusi Karisma ERP
                }
                if (empty($tgl_tempo)) {
                    $tgl_tempo = date('Y-m-d', strtotime($tgl_faktur . " +{$tempo_calc} days"));
                }

                $fh = [
                    'no_faktur'           => $no_faktur_child,
                    'parent_id_faktur'    => $parent_faktur['id_faktur'],
                    'parent_no_faktur'    => $parent_faktur['no_faktur'],
                    'id_so'               => $parent_faktur['id_so'],
                    'no_so'               => $parent_faktur['no_so'],
                    'kd_customer'         => $kd_cust_h,
                    'customer_name'       => $customer_name_h,
                    'gudang_id'           => $parent_faktur['gudang_id'],
                    'tanggal_faktur'      => $tgl_faktur,
                    'tanggal_jatuh_tempo' => $tgl_tempo,
                    'salesman'            => $parent_faktur['salesman'],
                    'cara_pembayaran'     => 'tempo',
                    'jtempo'              => $tempo_calc,
                    'tempo'               => $tempo_calc,
                    'catatan'             => 'Pecahan Otomatis dari Faktur Z ' . $parent_faktur['no_faktur'] . "\n" . ($parent_faktur['catatan'] ?? ''),
                    'status'              => 'confirmed',
                    'skema_potongan'      => $skema_potongan,
                    'create_by'           => $username,
                    'create_at'           => date('Y-m-d H:i:s'),
                    'total_tonase'        => 0,
                    'total_kubikasi'      => 0
                ];

                $this->db->insert('tbso_faktur_z_pecah', $fh);
                $child_id_pecah = $this->db->insert_id();

                $child_details_logged = [];

                foreach ($bucket['items'] as $b_item) {
                    $pd        = $b_item['detail'];
                    $alloc_qty = (float)$b_item['qty'];
                    $isi       = max(1, (int)($pd['isi_per_box'] ?? 1));
                    $qty_box   = floor($alloc_qty / $isi);
                    $qty_satuan = fmod($alloc_qty, $isi);

                    $subtotal_before = round($alloc_qty * $b_item['hrg_satuan'], 2);
                    $subtotal_after  = round($subtotal_before * (1 - ((float)($pd['disc'] ?? 0) / 100)), 2);
                    $total_harga     = $subtotal_after;

                    $fd = [
                        'id_pecah'                => $child_id_pecah,
                        'no_faktur'               => $no_faktur_child,
                        'parent_id_faktur'        => $parent_faktur['id_faktur'],
                        'parent_no_faktur'        => $parent_faktur['no_faktur'],
                        'id_faktur_detail_parent' => $pd['id'],
                        'id_so'                   => $pd['id_so'],
                        'id_so_detail'            => $pd['id_so_detail'],
                        'kd_barang'               => $pd['kd_barang'],
                        'nama_barang'             => $pd['nama_barang'],
                        'no_lot'                  => $pd['no_lot'],
                        'expired_date'            => $pd['expired_date'],
                        'qty'                     => $alloc_qty,
                        'qty_box'                 => $qty_box,
                        'qty_satuan'              => $qty_satuan,
                        'isi_per_box'             => $isi,
                        'satuan'                  => $pd['satuan'] ?? 'PCS',
                        'hrg_satuan'              => $b_item['hrg_satuan'],
                        'hrg_pokok'               => $pd['hrg_pokok'] ?? 0,
                        'disc'                    => $pd['disc'] ?? 0,
                        'pajak'                   => $pd['pajak'] ?? 0,
                        'subtotal_before_disc'    => $subtotal_before,
                        'subtotal_after_disc'     => $subtotal_after,
                        'total_harga'             => $total_harga,
                        'berat_gram'              => $pd['berat_gram'] ?? 0,
                        'kubikasi_m3'             => $pd['kubikasi_m3'] ?? 0,
                        'gudang_id'               => $pd['gudang_id'] ?? $parent_faktur['gudang_id'],
                        'create_by'               => $username,
                        'create_at'               => date('Y-m-d H:i:s')
                    ];

                    $this->db->insert('tbso_faktur_z_pecah_detail', $fd);
                    $child_details_logged[] = $pd['nama_barang'] . " (" . $alloc_qty . " " . ($pd['satuan'] ?? 'PCS') . " @ Rp " . number_format($b_item['hrg_satuan'], 0, ',', '.') . ")";
                }

                // Update total tonase dan kubikasi
                $this->db->select('SUM(qty * berat_gram / 1000000) AS t, SUM(qty * kubikasi_m3) AS k', false);
                $this->db->where('id_pecah', $child_id_pecah);
                $sums = $this->db->get('tbso_faktur_z_pecah_detail')->row_array();

                $this->db->where('id_pecah', $child_id_pecah);
                $this->db->update('tbso_faktur_z_pecah', [
                    'total_tonase'   => round((float)($sums['t'] ?? 0), 6),
                    'total_kubikasi' => round((float)($sums['k'] ?? 0), 6)
                ]);

                // Catat log aktivitas
                $this->M_ActivityLog->log(
                    $parent_faktur['no_so'],
                    $no_faktur_child,
                    'AUTO_SPLIT_FAKTUR_H',
                    'Faktur pecahan otomatis ' . $no_faktur_child . ' dibuat untuk customer ' . $customer_name_h . ' dari Faktur Z: ' . $parent_faktur['no_faktur'] . ' (Total Netto: Rp ' . number_format($bucket['total_nominal'], 0, ',', '.') . ')',
                    $username,
                    "Item:\n" . implode("\n", $child_details_logged)
                );

                $created_fakturs[] = $no_faktur_child;
            }

            // Tandai Faktur Z induk ini sebagai telah dipecah
            $this->db->where('id_faktur', $parent_faktur['id_faktur']);
            $this->db->update('tbso_faktur_penjualan', [
                'is_split_parent' => 1,
                'update_by'       => $username,
                'update_at'       => date('Y-m-d H:i:s')
            ]);

            // Void jurnal Faktur Z Induk agar tidak dobel di laporan keuangan (digantikan oleh Faktur H)
            $this->M_Journal->void_jurnal_faktur_z_induk($parent_faktur['no_faktur']);

            $processed_parent_fakturs[] = $parent_faktur['no_faktur'];
        }

        $this->db->trans_complete();

        return [
            'success'                => $this->db->trans_status() && !empty($created_fakturs),
            'total_parent_processed' => count($processed_parent_fakturs),
            'total_created'          => count($created_fakturs),
            'created_list'           => $created_fakturs,
            'processed_parents'      => $processed_parent_fakturs
        ];
    }

    public function ensure_faktur_z_pecah_tables()
    {
        if (!$this->db->table_exists('tbso_faktur_z_pecah')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `tbso_faktur_z_pecah` (
                    `id_pecah` INT AUTO_INCREMENT PRIMARY KEY,
                    `no_faktur` VARCHAR(50) NOT NULL COMMENT 'Kode Faktur pecahan diawali H',
                    `parent_id_faktur` INT NOT NULL COMMENT 'ID Faktur Z Induk',
                    `parent_no_faktur` VARCHAR(50) NOT NULL COMMENT 'No Faktur Z Induk',
                    `id_so` INT NOT NULL,
                    `no_so` VARCHAR(50) NOT NULL,
                    `kd_customer` VARCHAR(50) NOT NULL COMMENT 'Customer Penerima Pecahan',
                    `customer_name` VARCHAR(255) NOT NULL,
                    `gudang_id` VARCHAR(50) DEFAULT NULL,
                    `tanggal_faktur` DATE NOT NULL,
                    `tanggal_jatuh_tempo` DATE DEFAULT NULL,
                    `salesman` VARCHAR(100) DEFAULT NULL,
                    `cara_pembayaran` VARCHAR(20) DEFAULT NULL,
                    `jtempo` INT DEFAULT 0,
                    `tempo` INT DEFAULT 0,
                    `catatan` TEXT DEFAULT NULL,
                    `status` VARCHAR(20) NOT NULL DEFAULT 'confirmed',
                    `total_tonase` DECIMAL(12,4) DEFAULT 0,
                    `total_kubikasi` DECIMAL(12,6) DEFAULT 0,
                    `create_by` VARCHAR(100) NOT NULL,
                    `create_at` DATETIME NOT NULL,
                    `update_by` VARCHAR(100) DEFAULT NULL,
                    `update_at` DATETIME DEFAULT NULL,
                    INDEX `idx_no_faktur` (`no_faktur`),
                    INDEX `idx_parent_id_faktur` (`parent_id_faktur`),
                    INDEX `idx_id_so` (`id_so`),
                    INDEX `idx_kd_customer` (`kd_customer`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8;
            ");
        }

        if (!$this->db->table_exists('tbso_faktur_z_pecah_detail')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `tbso_faktur_z_pecah_detail` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `id_pecah` INT NOT NULL COMMENT 'Relasi ke tbso_faktur_z_pecah.id_pecah',
                    `no_faktur` VARCHAR(50) NOT NULL COMMENT 'Kode Faktur pecahan H',
                    `parent_id_faktur` INT NOT NULL,
                    `parent_no_faktur` VARCHAR(50) NOT NULL,
                    `id_faktur_detail_parent` INT DEFAULT NULL COMMENT 'ID baris tbso_faktur_detail induk',
                    `id_so` INT NOT NULL,
                    `id_so_detail` INT NOT NULL,
                    `kd_barang` VARCHAR(50) NOT NULL,
                    `nama_barang` VARCHAR(255) NOT NULL,
                    `no_lot` VARCHAR(50) DEFAULT NULL,
                    `expired_date` DATE DEFAULT NULL,
                    `qty` DECIMAL(15,3) NOT NULL DEFAULT 0,
                    `qty_box` DECIMAL(15,3) DEFAULT 0,
                    `qty_satuan` DECIMAL(15,3) DEFAULT 0,
                    `isi_per_box` INT DEFAULT 1,
                    `satuan` VARCHAR(20) DEFAULT NULL,
                    `hrg_satuan` DECIMAL(18,2) DEFAULT 0,
                    `hrg_pokok` DECIMAL(18,2) DEFAULT 0,
                    `disc` DECIMAL(5,2) DEFAULT 0,
                    `pajak` DECIMAL(5,2) DEFAULT 0,
                    `subtotal_before_disc` DECIMAL(15,2) DEFAULT 0,
                    `subtotal_after_disc` DECIMAL(15,2) DEFAULT 0,
                    `total_harga` DECIMAL(18,2) DEFAULT 0,
                    `berat_gram` DECIMAL(12,4) DEFAULT 0,
                    `kubikasi_m3` DECIMAL(12,6) DEFAULT 0,
                    `gudang_id` VARCHAR(50) DEFAULT NULL,
                    `create_by` VARCHAR(100) NOT NULL,
                    `create_at` DATETIME NOT NULL,
                    INDEX `idx_id_pecah` (`id_pecah`),
                    INDEX `idx_no_faktur` (`no_faktur`),
                    INDEX `idx_parent_id_faktur` (`parent_id_faktur`),
                    INDEX `idx_kd_barang` (`kd_barang`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8;
            ");
        }

        if ($this->db->table_exists('tbso_faktur_z_pecah')) {
            $cols = [
                'skema_potongan'    => "ALTER TABLE `tbso_faktur_z_pecah` ADD COLUMN `skema_potongan` INT DEFAULT 20 AFTER `parent_no_faktur`",
                'total_bayar'       => "ALTER TABLE `tbso_faktur_z_pecah` ADD COLUMN `total_bayar` DECIMAL(18,2) DEFAULT 0 AFTER `status`",
                'sisa_tagihan'      => "ALTER TABLE `tbso_faktur_z_pecah` ADD COLUMN `sisa_tagihan` DECIMAL(18,2) DEFAULT 0 AFTER `total_bayar`",
                'status_bayar'      => "ALTER TABLE `tbso_faktur_z_pecah` ADD COLUMN `status_bayar` VARCHAR(20) DEFAULT 'belum_lunas' AFTER `sisa_tagihan`",
                'tanggal_bayar'     => "ALTER TABLE `tbso_faktur_z_pecah` ADD COLUMN `tanggal_bayar` DATE DEFAULT NULL AFTER `status_bayar`",
                'metode_pembayaran' => "ALTER TABLE `tbso_faktur_z_pecah` ADD COLUMN `metode_pembayaran` VARCHAR(100) DEFAULT NULL AFTER `tanggal_bayar`",
                'nominal_bruto'     => "ALTER TABLE `tbso_faktur_z_pecah` ADD COLUMN `nominal_bruto` DECIMAL(18,2) DEFAULT 0 AFTER `metode_pembayaran`",
                'nominal_potongan'  => "ALTER TABLE `tbso_faktur_z_pecah` ADD COLUMN `nominal_potongan` DECIMAL(18,2) DEFAULT 0 AFTER `nominal_bruto`",
                'id_jurnal_q'       => "ALTER TABLE `tbso_faktur_z_pecah` ADD COLUMN `id_jurnal_q` INT DEFAULT NULL AFTER `nominal_potongan`",
                'nomor_jurnal_q'    => "ALTER TABLE `tbso_faktur_z_pecah` ADD COLUMN `nomor_jurnal_q` VARCHAR(50) DEFAULT NULL AFTER `id_jurnal_q`",
                'id_jurnal_a'            => "ALTER TABLE `tbso_faktur_z_pecah` ADD COLUMN `id_jurnal_a` INT DEFAULT NULL AFTER `nomor_jurnal_q`",
                'nomor_jurnal_a'         => "ALTER TABLE `tbso_faktur_z_pecah` ADD COLUMN `nomor_jurnal_a` VARCHAR(50) DEFAULT NULL AFTER `id_jurnal_a`",
                'id_jurnal_penjualan'    => "ALTER TABLE `tbso_faktur_z_pecah` ADD COLUMN `id_jurnal_penjualan` BIGINT UNSIGNED DEFAULT NULL AFTER `nomor_jurnal_a`",
                'nomor_jurnal_penjualan' => "ALTER TABLE `tbso_faktur_z_pecah` ADD COLUMN `nomor_jurnal_penjualan` VARCHAR(50) DEFAULT NULL AFTER `id_jurnal_penjualan`",
                'id_jurnal_hpp'          => "ALTER TABLE `tbso_faktur_z_pecah` ADD COLUMN `id_jurnal_hpp` BIGINT UNSIGNED DEFAULT NULL AFTER `nomor_jurnal_penjualan`",
                'nomor_jurnal_hpp'       => "ALTER TABLE `tbso_faktur_z_pecah` ADD COLUMN `nomor_jurnal_hpp` VARCHAR(50) DEFAULT NULL AFTER `id_jurnal_hpp`",
            ];
            foreach ($cols as $colName => $sql) {
                if (!$this->db->field_exists($colName, 'tbso_faktur_z_pecah')) {
                    $this->db->query($sql);
                }
            }
        }
    }

    public function get_faktur_pecah_h($id_pecah)
    {
        $this->ensure_faktur_z_pecah_tables();
        $this->ensure_customer_acak_table();
        $this->db->select('p.*, 
            COALESCE(fp.tanggal_faktur, p.tanggal_faktur) AS tanggal_faktur,
            COALESCE(fp.tanggal_jatuh_tempo, p.tanggal_jatuh_tempo) AS tanggal_jatuh_tempo,
            COALESCE(ca.kontak_person, c.nama_customer) AS full_customer_name, 
            ca.nama_toko, ca.alamat AS ca_alamat, ca.kota AS ca_kota, ca.nik AS ca_nik, ca.npwp AS ca_npwp,
            COALESCE(NULLIF(c.kd_rute, ""), cp.kd_rute) AS customer_kd_rute, 
            COALESCE(NULLIF(c.alamat_kios, ""), cp.alamat_kios) AS alamat_kios, 
            COALESCE(NULLIF(c.regional, ""), cp.regional) AS regional, 
            COALESCE(NULLIF(c.nama_kios, ""), cp.nama_kios) AS nama_kios');
        $this->db->from('tbso_faktur_z_pecah p');
        $this->db->join('tbso_faktur_penjualan fp', 'fp.id_faktur = p.parent_id_faktur', 'left');
        $this->db->join('tb_customer_acak ca', 'ca.kd_customer = p.kd_customer', 'left');
        $this->db->join('tb_customer c', 'c.kd_customer = p.kd_customer OR c.kd_customer = ca.kd_customer_induk', 'left');
        $this->db->join('tb_customer cp', 'cp.kd_customer = fp.kd_customer', 'left');
        if (is_numeric($id_pecah)) {
            $this->db->where('p.id_pecah', (int)$id_pecah);
        } else {
            $this->db->where('p.no_faktur', $id_pecah);
        }
        return $this->db->get()->row_array();
    }

    public function get_faktur_pecah_h_detail($id_pecah)
    {
        $this->ensure_faktur_z_pecah_tables();
        return $this->db->get_where('tbso_faktur_z_pecah_detail', ['id_pecah' => $id_pecah])->result_array();
    }

    public function get_all_faktur_pecah_h($filter = [])
    {
        // Optimasi: hindari OR pada LEFT JOIN tb_customer agar index kd_customer terpakai
        $detail_sub = "
            SELECT
                id_pecah,
                COALESCE(SUM(qty), 0) AS total_qty,
                COALESCE(SUM(total_harga), 0) AS grand_total,
                COUNT(id) AS total_barang
            FROM tbso_faktur_z_pecah_detail
            GROUP BY id_pecah
        ";

        $this->db->select('p.*, 
            COALESCE(fp.tanggal_faktur, p.tanggal_faktur) AS tanggal_faktur,
            COALESCE(fp.tanggal_jatuh_tempo, p.tanggal_jatuh_tempo) AS tanggal_jatuh_tempo,
            COALESCE(ca.kontak_person, c1.nama_customer, c2.nama_customer) AS nama_customer, 
            COALESCE(ca.kontak_person, "") AS kontak_person,
            ca.nama_toko AS nama_toko, 
            ca.kota AS customer_kota,
            COALESCE(c1.kd_rute, c2.kd_rute) AS customer_kd_rute,
            COALESCE(pd.total_qty, 0) AS total_qty,
            COALESCE(pd.grand_total, 0) AS grand_total,
            COALESCE(pd.total_barang, 0) AS total_barang', false);
        $this->db->from('tbso_faktur_z_pecah p');
        $this->db->join('tbso_faktur_penjualan fp', 'fp.id_faktur = p.parent_id_faktur', 'left');
        $this->db->join('tb_customer_acak ca', 'ca.kd_customer = p.kd_customer', 'left');
        $this->db->join('tb_customer c1', 'c1.kd_customer = p.kd_customer', 'left');
        $this->db->join('tb_customer c2', 'c2.kd_customer = ca.kd_customer_induk', 'left');
        $this->db->join('(' . $detail_sub . ') pd', 'pd.id_pecah = p.id_pecah', 'left');
        if (!empty($filter['date1'])) {
            $this->db->group_start();
            $this->db->where('p.tanggal_faktur >=', $filter['date1']);
            $this->db->or_where('fp.tanggal_faktur >=', $filter['date1']);
            $this->db->group_end();
        }
        if (!empty($filter['date2'])) {
            $this->db->group_start();
            $this->db->where('p.tanggal_faktur <=', $filter['date2']);
            $this->db->or_where('fp.tanggal_faktur <=', $filter['date2']);
            $this->db->group_end();
        }
        if (!empty($filter['bulan']) && in_array((string)$filter['bulan'], ['10', '11'], true)) {
            $bulanPelunasan = (int)$filter['bulan'];
            $kondisiPelunasan = "MONTH(p.tanggal_bayar) = {$bulanPelunasan}";
            if ($this->db->table_exists('tbkeu_jurnal')) {
                $kondisiJurnal = "EXISTS (
                    SELECT 1
                    FROM tbkeu_jurnal jp
                    WHERE jp.source_module = 'KEUANGAN'
                      AND jp.status = 'POSTED'
                      AND jp.source_type = 'PEMBAYARAN_FAKTUR_PECAH'
                      AND CAST(jp.source_id AS UNSIGNED) = p.id_pecah
                      AND MONTH(jp.tanggal_transaksi) = {$bulanPelunasan}
                )";
                if ($this->db->table_exists('tbkeu_pembayaran_faktur')) {
                    $kondisiJurnal = "({$kondisiJurnal} OR EXISTS (
                        SELECT 1
                        FROM tbkeu_jurnal jp
                        INNER JOIN tbkeu_pembayaran_faktur pfb ON pfb.id_pembayaran = CAST(jp.source_id AS UNSIGNED)
                        WHERE jp.source_module = 'KEUANGAN'
                          AND jp.status = 'POSTED'
                          AND jp.source_type = 'PEMBAYARAN_FAKTUR'
                          AND jp.source_no = p.no_faktur
                          AND MONTH(jp.tanggal_transaksi) = {$bulanPelunasan}
                          AND pfb.id_faktur = p.parent_id_faktur
                          AND COALESCE(pfb.status, 'POSTED') = 'POSTED'
                    ))";
                }
                $kondisiPelunasan = $kondisiJurnal;
            }
            $this->db->where($kondisiPelunasan, null, false);
        }
        if (!empty($filter['status_bayar']) && $filter['status_bayar'] !== 'all') {
            if ($filter['status_bayar'] === 'lunas') {
                $this->db->where('p.status_bayar', 'lunas');
            } elseif ($filter['status_bayar'] === 'sebagian') {
                $this->db->where('p.status_bayar', 'sebagian');
            } elseif ($filter['status_bayar'] === 'belum_lunas') {
                $this->db->group_start();
                $this->db->where_in('p.status_bayar', ['belum_lunas', 'sebagian']);
                $this->db->or_where('p.status_bayar IS NULL', null, false);
                $this->db->group_end();
            }
        }
        if (!empty($filter['create_by'])) $this->db->where('p.create_by', $filter['create_by']);
        if (!empty($filter['search'])) {
            $q = trim((string)$filter['search']);
            $this->db->group_start();
            $this->db->like('p.no_faktur', $q);
            $this->db->or_like('p.parent_no_faktur', $q);
            $this->db->or_like('p.no_so', $q);
            $this->db->or_like('p.customer_name', $q);
            $this->db->or_like('ca.kontak_person', $q);
            $this->db->or_like('ca.nama_toko', $q);
            $this->db->or_like('c1.nama_customer', $q);
            $this->db->or_like('c2.nama_customer', $q);
            $this->db->or_like('p.nomor_jurnal_q', $q);
            $this->db->or_like('p.nomor_jurnal_a', $q);
            $this->db->group_end();
        }
        $this->db->order_by('p.id_pecah', 'DESC');
        return $this->db->get()->result_array();
    }

    /**
     * Memastikan tabel master customer acak tersedia
     */
    public function ensure_customer_acak_table()
    {
        if (!$this->db->table_exists('tb_customer_acak')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `tb_customer_acak` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `kd_customer` VARCHAR(50) NOT NULL,
                    `nama_toko` VARCHAR(255) NOT NULL,
                    `kd_customer_induk` VARCHAR(50) DEFAULT NULL,
                    `kontak_person` VARCHAR(255) NOT NULL,
                    `alamat` TEXT DEFAULT NULL,
                    `kota` VARCHAR(100) DEFAULT NULL,
                    `nik` VARCHAR(50) DEFAULT NULL,
                    `npwp` VARCHAR(50) DEFAULT NULL,
                    `nominal_terpakai_awal` DECIMAL(18,2) NOT NULL DEFAULT '0.00',
                    `created_at` DATETIME NOT NULL,
                    `updated_at` DATETIME DEFAULT NULL,
                    UNIQUE KEY `uk_kd_customer` (`kd_customer`),
                    INDEX `idx_nama_toko` (`nama_toko`),
                    INDEX `idx_kd_customer_induk` (`kd_customer_induk`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ");
        } else {
            if (!$this->db->field_exists('nominal_terpakai_awal', 'tb_customer_acak')) {
                $this->db->query("ALTER TABLE `tb_customer_acak` ADD COLUMN `nominal_terpakai_awal` DECIMAL(18,2) NOT NULL DEFAULT '0.00' AFTER `npwp`");
            }
        }
    }

    /**
     * Ambil data customer acak berdasarkan kode acak
     */
    public function get_customer_acak_by_kode($kd_customer)
    {
        $this->ensure_customer_acak_table();
        return $this->db->get_where('tb_customer_acak', ['kd_customer' => $kd_customer])->row_array();
    }

    /**
     * Ambil list customer acak berdasarkan kios induk / kode induk
     * Pastikan tidak tertukar dengan kios lain, dan diurutkan berdasarkan
     * beban transaksi historis terendah (yang paling kosong / belum pernah diprioritaskan di awal)
     */
    public function get_customers_acak_by_kios($nama_kios = '', $kd_customer_induk = '')
    {
        $this->ensure_customer_acak_table();
        $this->ensure_faktur_z_pecah_tables();

        $limit_nominal = self::LIMIT_KONTAK_PERSON_FAKTUR_H;

        $this->db->select("ca.*, 
            COALESCE(COUNT(DISTINCT p.id_pecah), 0) AS total_faktur_pecah,
            (COALESCE(SUM(pd.total_harga), 0) + MAX(COALESCE(ca.nominal_terpakai_awal, 0))) AS total_nominal_pecah,
            CASE WHEN (COALESCE(SUM(pd.total_harga), 0) + MAX(COALESCE(ca.nominal_terpakai_awal, 0))) >= {$limit_nominal} THEN 1 ELSE 0 END AS is_limit_reached,
            GREATEST(0, {$limit_nominal} - (COALESCE(SUM(pd.total_harga), 0) + MAX(COALESCE(ca.nominal_terpakai_awal, 0)))) AS sisa_limit_h");
        $this->db->from('tb_customer_acak ca');
        $this->db->join('tbso_faktur_z_pecah p', "p.kd_customer = ca.kd_customer AND p.status != 'cancelled'", 'left');
        $this->db->join('tbso_faktur_z_pecah_detail pd', 'pd.id_pecah = p.id_pecah', 'left');

        $has_condition = false;
        $this->db->group_start();

        if (!empty($kd_customer_induk)) {
            $this->db->where('ca.kd_customer_induk', $kd_customer_induk);
            $has_condition = true;
        }

        if (!empty($nama_kios)) {
            $nama_clean = trim($nama_kios);
            if ($has_condition) {
                $this->db->or_where('ca.nama_toko', $nama_clean);
                $this->db->or_like('ca.nama_toko', $nama_clean);
            } else {
                $this->db->where('ca.nama_toko', $nama_clean);
                $this->db->or_like('ca.nama_toko', $nama_clean);
                $has_condition = true;
            }
        }

        $this->db->group_end();

        // Jika tidak ada kriteria sama sekali, jangan kembalikan semua data untuk menjaga isolasi per kios
        if (!$has_condition) {
            return [];
        }

        $this->db->group_by('ca.id');
        // Prioritaskan: 
        // 1. Yang belum mencapai limit 250 juta di awal
        // 2. Yang akumulasi nominalnya paling sedikit / 0 (paling kosong)
        // 3. Yang jumlah fakturnya paling sedikit
        // 4. Urutkan berdasarkan kode customer acak
        $this->db->order_by('is_limit_reached', 'ASC');
        $this->db->order_by('total_nominal_pecah', 'ASC');
        $this->db->order_by('total_faktur_pecah', 'ASC');
        $this->db->order_by('ca.kd_customer', 'ASC');

        return $this->db->get()->result_array();
    }

    /**
     * Ambil list semua customer acak dengan filter fleksibel beserta akumulasi nominal Faktur H
     */
    public function get_all_customers_acak($filter = [])
    {
        $this->ensure_customer_acak_table();
        $this->ensure_faktur_z_pecah_tables();

        $limit_nominal = self::LIMIT_KONTAK_PERSON_FAKTUR_H;

        $subquery = "(
            SELECT p.kd_customer, 
                   COUNT(DISTINCT p.id_pecah) AS total_faktur_h,
                   SUM(pd.total_harga) AS total_nominal_h
            FROM tbso_faktur_z_pecah p
            JOIN tbso_faktur_z_pecah_detail pd ON pd.id_pecah = p.id_pecah
            WHERE p.status != 'cancelled'
            GROUP BY p.kd_customer
        ) sub";

        $this->db->select("ca.*, 
            c.nama_customer as induk_nama_customer, 
            c.nama_kios as induk_nama_kios,
            (COALESCE(sub.total_nominal_h, 0) + COALESCE(ca.nominal_terpakai_awal, 0)) AS total_nominal_h,
            COALESCE(sub.total_faktur_h, 0) AS total_faktur_h,
            CASE WHEN (COALESCE(sub.total_nominal_h, 0) + COALESCE(ca.nominal_terpakai_awal, 0)) >= {$limit_nominal} THEN 1 ELSE 0 END AS is_limit_reached,
            GREATEST(0, {$limit_nominal} - (COALESCE(sub.total_nominal_h, 0) + COALESCE(ca.nominal_terpakai_awal, 0))) AS sisa_limit_h");
        $this->db->from('tb_customer_acak ca');
        $this->db->join('tb_customer c', 'c.kd_customer = ca.kd_customer_induk', 'left');
        $this->db->join($subquery, 'sub.kd_customer = ca.kd_customer', 'left');

        if (!empty($filter['nama_toko'])) {
            $this->db->where('ca.nama_toko', $filter['nama_toko']);
        }
        if (!empty($filter['kd_customer_induk'])) {
            $this->db->where('ca.kd_customer_induk', $filter['kd_customer_induk']);
        }
        if (!empty($filter['search'])) {
            $s = trim($filter['search']);
            $this->db->group_start();
            $this->db->like('ca.kd_customer', $s);
            $this->db->or_like('ca.kontak_person', $s);
            $this->db->or_like('ca.nama_toko', $s);
            $this->db->or_like('ca.alamat', $s);
            $this->db->or_like('ca.kota', $s);
            $this->db->or_like('ca.nik', $s);
            $this->db->group_end();
        }

        $this->db->order_by('ca.nama_toko', 'ASC');
        $this->db->order_by('ca.kd_customer', 'ASC');
        return $this->db->get()->result_array();
    }

    /**
     * Cek apakah kontak person customer acak sudah mencapai limit atau penambahan nominal baru akan melebihi limit
     * 
     * @param string $kd_customer
     * @param float $nominal_tambahan
     * @return array
     */
    public function check_kontak_person_limit($kd_customer, $nominal_tambahan = 0)
    {
        $this->ensure_customer_acak_table();
        $this->ensure_faktur_z_pecah_tables();

        $cust = $this->db->get_where('tb_customer_acak', ['kd_customer' => $kd_customer])->row_array();
        if (!$cust) {
            return [
                'is_allowed'    => true,
                'current_total' => 0,
                'new_total'     => (float)$nominal_tambahan,
                'limit'         => self::LIMIT_KONTAK_PERSON_FAKTUR_H,
                'sisa'          => self::LIMIT_KONTAK_PERSON_FAKTUR_H,
                'kontak_person' => '',
                'nama_toko'     => '',
                'message'       => ''
            ];
        }

        $row = $this->db->select('COALESCE(SUM(pd.total_harga), 0) AS total')
            ->from('tbso_faktur_z_pecah p')
            ->join('tbso_faktur_z_pecah_detail pd', 'pd.id_pecah = p.id_pecah', 'inner')
            ->where('p.kd_customer', $kd_customer)
            ->where('p.status !=', 'cancelled')
            ->get()
            ->row_array();

        // Total = transaksi Faktur H di sistem + nominal terpakai awal (hasil import Excel)
        $current_total = (float)($row['total'] ?? 0) + (float)($cust['nominal_terpakai_awal'] ?? 0);
        $limit         = (float)self::LIMIT_KONTAK_PERSON_FAKTUR_H;
        $new_total     = $current_total + (float)$nominal_tambahan;
        $sisa          = max(0.0, $limit - $current_total);

        $is_allowed = ($current_total < $limit) && ($new_total <= ($limit + 0.01));

        $msg = '';
        if (!$is_allowed) {
            if ($current_total >= $limit) {
                $msg = "Kontak person <b>" . htmlspecialchars($cust['kontak_person']) . "</b> (" . htmlspecialchars($cust['kd_customer']) . " - " . htmlspecialchars($cust['nama_toko']) . ") telah mencapai batas maksimal transaksi Rp " . number_format($limit, 0, ',', '.') . " (Total akumulasi: Rp " . number_format($current_total, 0, ',', '.') . "). Kontak person ini tidak dapat digunakan lagi.";
            } else {
                $msg = "Alokasi Faktur H untuk kontak person <b>" . htmlspecialchars($cust['kontak_person']) . "</b> (" . htmlspecialchars($cust['kd_customer']) . ") sebesar Rp " . number_format($nominal_tambahan, 0, ',', '.') . " melebihi sisa kuota limit (Sisa Kuota: Rp " . number_format($sisa, 0, ',', '.') . " dari batas maksimal Rp " . number_format($limit, 0, ',', '.') . ").";
            }
        }

        return [
            'is_allowed'    => $is_allowed,
            'current_total' => $current_total,
            'new_total'     => $new_total,
            'limit'         => $limit,
            'sisa'          => $sisa,
            'kontak_person' => $cust['kontak_person'],
            'nama_toko'     => $cust['nama_toko'],
            'message'       => $msg
        ];
    }

    /**
     * Ambil daftar Kios / Customer Induk yang terdaftar di Master Customer Acak (Faktur Z)
     * Hanya kios yang memiliki kontak acak yang dapat menjadi tujuan pemindahan Faktur Z
     */
    public function get_customer_induk_faktur_z()
    {
        $this->ensure_customer_acak_table();
        return $this->db->select("
                ca.kd_customer_induk as kd_customer,
                ca.nama_toko,
                COALESCE(NULLIF(MAX(c.nama_kios), ''), ca.nama_toko) as nama_kios,
                COALESCE(NULLIF(MAX(c.nama_customer), ''), ca.nama_toko) as nama_customer,
                MAX(c.kd_rute) as kd_rute,
                COUNT(ca.id) as total_kontak_acak
            ")
            ->from('tb_customer_acak ca')
            ->join('tb_customer c', 'c.kd_customer = ca.kd_customer_induk', 'left')
            ->where('ca.kd_customer_induk IS NOT NULL', null, false)
            ->where("ca.kd_customer_induk != ''", null, false)
            ->group_by('ca.kd_customer_induk, ca.nama_toko')
            ->order_by('ca.nama_toko', 'ASC')
            ->get()
            ->result_array();
    }

    /**
     * Ambil daftar nama toko unik di master customer acak
     */
    public function get_unique_tokos_customer_acak()
    {
        $this->ensure_customer_acak_table();
        return $this->db->select('nama_toko, MAX(kd_customer_induk) as kd_customer_induk, COUNT(*) as total_kontak')
            ->from('tb_customer_acak')
            ->group_by('nama_toko')
            ->order_by('nama_toko', 'ASC')
            ->get()
            ->result_array();
    }

    private function _generate_and_track_no_faktur($prefix, &$generated_numbers)
    {
        $pad_len   = ($prefix === 'H') ? 6 : 4;
        $no_faktur = $this->generate_no_faktur($prefix);
        while (in_array($no_faktur, $generated_numbers, true)) {
            $base = substr($no_faktur, 0, -$pad_len);
            $last = (int)substr($no_faktur, -$pad_len);
            $no_faktur = $base . str_pad($last + 1, $pad_len, '0', STR_PAD_LEFT);
        }
        $generated_numbers[] = $no_faktur;
        return $no_faktur;
    }

    /** Memastikan tabel permintaan pengembalian SO ke Sales tersedia. */
    public function ensure_return_to_sales_request_table()
    {
        if (!$this->db->table_exists('tbso_return_to_sales_request')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `tbso_return_to_sales_request` (
                `id` INT AUTO_INCREMENT PRIMARY KEY, `id_so` INT NOT NULL, `no_so` VARCHAR(30) NOT NULL,
                `sales_username` VARCHAR(100) NOT NULL, `alasan` TEXT NULL,
                `status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
                `request_by` VARCHAR(100) NOT NULL, `request_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `approve_by` VARCHAR(100) NULL, `approve_at` DATETIME NULL, `catatan_approval` TEXT NULL,
                KEY `idx_return_so` (`id_so`), KEY `idx_return_status` (`status`), KEY `idx_return_sales` (`sales_username`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    }

    public function get_pending_return_to_sales_request($id_so)
    {
        $this->ensure_return_to_sales_request_table();
        return $this->db->where('id_so', (int)$id_so)->where('status', 'pending')
            ->order_by('id', 'DESC')->get('tbso_return_to_sales_request')->row_array();
    }

    public function submit_return_to_sales_request($id_so, $request_by, $alasan = '')
    {
        $this->ensure_return_to_sales_request_table();
        $so = $this->db->get_where('tbso_sales_order', ['id_so' => (int)$id_so])->row_array();
        if (!$so) return ['success' => false, 'message' => 'SO tidak ditemukan.'];
        if (!in_array($so['status'], ['siap_faktur', 'partial'], true)) return ['success' => false, 'message' => 'SO tidak dalam status yang bisa dikembalikan.'];
        if (empty(trim((string)($so['create_by'] ?? '')))) return ['success' => false, 'message' => 'Sales pemilik SO tidak ditemukan.'];
        if ($this->get_pending_return_to_sales_request($id_so)) return ['success' => false, 'message' => 'Permintaan pengembalian SO ini masih menunggu persetujuan Sales.'];
        $ok = $this->db->insert('tbso_return_to_sales_request', [
            'id_so' => (int)$id_so, 'no_so' => $so['no_so'], 'sales_username' => trim((string)$so['create_by']),
            'alasan' => trim((string)$alasan), 'status' => 'pending', 'request_by' => $request_by, 'request_at' => date('Y-m-d H:i:s')
        ]);
        return $ok ? ['success' => true, 'message' => 'Permintaan pengembalian SO sudah dikirim ke Sales untuk disetujui.'] : ['success' => false, 'message' => 'Gagal menyimpan permintaan pengembalian SO.'];
    }

    public function approve_return_to_sales_request($request_id, $sales_username, $catatan = '')
    {
        $this->ensure_return_to_sales_request_table();
        $req = $this->db->get_where('tbso_return_to_sales_request', ['id' => (int)$request_id, 'status' => 'pending'])->row_array();
        if (!$req || strcasecmp(trim((string)$req['sales_username']), trim((string)$sales_username)) !== 0) return ['success' => false, 'message' => 'Permintaan tidak ditemukan atau bukan milik Sales ini.'];
        $result = $this->kembalikan_so_ke_sales((int)$req['id_so'], $sales_username);
        if (!empty($result['errors'])) return ['success' => false, 'message' => implode('<br>', $result['errors'])];
        $this->db->where('id', (int)$request_id)->update('tbso_return_to_sales_request', ['status' => 'approved', 'approve_by' => $sales_username, 'approve_at' => date('Y-m-d H:i:s'), 'catatan_approval' => trim((string)$catatan)]);
        return ['success' => true, 'message' => 'Pengembalian SO disetujui.'];
    }

    public function reject_return_to_sales_request($request_id, $sales_username, $catatan = '')
    {
        $this->ensure_return_to_sales_request_table();
        $req = $this->db->get_where('tbso_return_to_sales_request', ['id' => (int)$request_id, 'status' => 'pending'])->row_array();
        if (!$req || strcasecmp(trim((string)$req['sales_username']), trim((string)$sales_username)) !== 0) return ['success' => false, 'message' => 'Permintaan tidak ditemukan atau bukan milik Sales ini.'];
        $ok = $this->db->where('id', (int)$request_id)->update('tbso_return_to_sales_request', ['status' => 'rejected', 'approve_by' => $sales_username, 'approve_at' => date('Y-m-d H:i:s'), 'catatan_approval' => trim((string)$catatan)]);
        return ['success' => (bool)$ok, 'message' => $ok ? 'Permintaan pengembalian SO ditolak.' : 'Gagal menolak permintaan.'];
    }

    public function kembalikan_so_ke_sales($id_so, $update_by)
    {
        $so = $this->db->get_where('tbso_sales_order', ['id_so' => $id_so])->row_array();
        if (!$so) return ['errors' => ['SO tidak ditemukan.']];
        if (!in_array($so['status'], ['siap_faktur', 'partial'], true)) {
            return ['errors' => ['SO tidak dalam status yang bisa dikembalikan (harus siap_faktur atau partial).']];
        }

        // Cek apakah SO sudah punya faktur aktif
        $jumlah_faktur = $this->db->query("
            SELECT COUNT(*) AS total
            FROM tbso_faktur_penjualan
            WHERE id_so = ? AND status NOT IN ('cancelled')
        ", [$id_so])->row_array();

        $has_faktur = (int)($jumlah_faktur['total'] ?? 0) > 0;

        // Hitung sisa barang yang belum terfaktur. Faktur dari pengiriman sebelumnya
        // tidak boleh menghalangi pengembalian sisa barang pada SO partial.
        $progress = $this->db->query("
            SELECT COALESCE(SUM(
                GREATEST(
                    COALESCE(qty_siap_faktur, qty) - COALESCE(qty_faktur, 0),
                    0
                )
            ), 0) AS total_outstanding,
            COALESCE(SUM(COALESCE(qty_faktur, 0)), 0) AS total_qty_faktur
            FROM tbso_sales_order_detail
            WHERE id_so = ?
        ", [$id_so])->row_array();

        $has_outstanding = (float)($progress['total_outstanding'] ?? 0) > 0.001;
        $has_progress    = $has_faktur || (float)($progress['total_qty_faktur'] ?? 0) > 0.001;

        // DO hanya memblokir jika seluruh barang SO sudah terfaktur. Jika masih ada
        // outstanding, yang dikembalikan ke Sales hanya sisa tersebut; histori faktur
        // dan DO untuk barang yang telah dikirim tetap dipertahankan.
        $in_do = $this->db->query("
            SELECT COUNT(*) AS total
            FROM tbso_faktur_penjualan fp
            JOIN tb_detail_do dd ON dd.kd_faktur = fp.no_faktur
            WHERE fp.id_so = ?
        ", [$id_so])->row_array();

        if ((int)($in_do['total'] ?? 0) > 0 && !$has_outstanding) {
            return ['errors' => ['SO tidak dapat dikembalikan karena fakturnya sudah masuk Delivery Order.']];
        }

        // ══════════════════════════════════════════════════════════════════
        // LOGIKA MATCHING: Barang Tidak Terfaktur vs Barang Tidak Dimuat
        // ══════════════════════════════════════════════════════════════════
        // Jika barang yang tidak terfaktur sama dengan barang yang tidak dimuat (checker_loaded=2),
        // maka DO bisa dibuat untuk barang yang sudah difakturkan dan dimuat (checker_loaded=1)
        
        $can_create_do = false;
        $kd_rute = trim((string)($so['kd_rute'] ?? ''));
        
        if ($has_faktur && $kd_rute !== '') {
            // Ambil barang yang tidak terfaktur (outstanding)
            $barang_tidak_terfaktur = $this->db->query("
                SELECT 
                    sd.id AS id_detail,
                    sd.kd_barang,
                    sd.no_lot,
                    sd.expired_date,
                    COALESCE(sd.qty_siap_faktur, sd.qty) AS qty_siap,
                    COALESCE(sd.qty_faktur, 0) AS qty_faktur,
                    GREATEST(COALESCE(sd.qty_siap_faktur, sd.qty) - COALESCE(sd.qty_faktur, 0), 0) AS qty_outstanding
                FROM tbso_sales_order_detail sd
                WHERE sd.id_so = ?
                AND GREATEST(COALESCE(sd.qty_siap_faktur, sd.qty) - COALESCE(sd.qty_faktur, 0), 0) > 0
                ORDER BY sd.kd_barang, sd.no_lot, sd.expired_date
            ", [$id_so])->result_array();

            // Ambil barang yang tidak dimuat (checker_loaded=2)
            $barang_tidak_dimuat = $this->db->query("
                SELECT 
                    sd.id AS id_detail,
                    sd.kd_barang,
                    sd.no_lot,
                    sd.expired_date,
                    COALESCE(sd.qty_siap_faktur, sd.qty) AS qty_siap
                FROM tbso_sales_order_detail sd
                WHERE sd.id_so = ?
                AND sd.checker_loaded = 2
                AND COALESCE(sd.qty_siap_faktur, sd.qty) > 0
                ORDER BY sd.kd_barang, sd.no_lot, sd.expired_date
            ", [$id_so])->result_array();

            // Bandingkan: apakah barang tidak terfaktur = barang tidak dimuat
            if (!empty($barang_tidak_terfaktur) && !empty($barang_tidak_dimuat)) {
                $match_count = 0;
                foreach ($barang_tidak_terfaktur as $btf) {
                    foreach ($barang_tidak_dimuat as $btd) {
                        if (
                            $btf['kd_barang'] === $btd['kd_barang'] &&
                            $btf['no_lot'] === $btd['no_lot'] &&
                            $btf['expired_date'] === $btd['expired_date'] &&
                            abs((float)$btf['qty_outstanding'] - (float)$btd['qty_siap']) < 0.01
                        ) {
                            $match_count++;
                            break;
                        }
                    }
                }

                // Jika semua barang tidak terfaktur cocok dengan barang tidak dimuat
                if ($match_count === count($barang_tidak_terfaktur) && $match_count === count($barang_tidak_dimuat)) {
                    $can_create_do = true;
                }
            }
        }

        // ══════════════════════════════════════════════════════════════════
        // AUTO CREATE DO jika matching (SEBELUM reset checker_loaded & update status)
        // ══════════════════════════════════════════════════════════════════
        $do_created = null;
        if ($can_create_do && $kd_rute !== '') {
            // Panggil check_and_auto_create_do dengan $bypass_checks=true karena
            // matching antara barang tidak terfaktur vs barang tidak dimuat sudah
            // terkonfirmasi di atas. Bypass diperlukan agar has_remaining_so_*
            // tidak memblokir pembuatan DO (item checker_loaded=2 masih ada di DB
            // dan akan menggagalkan pengecekan jika tidak di-bypass).
            $this->load->model('M_Logistik');
            $auto_do = $this->M_Logistik->check_and_auto_create_do($kd_rute, $update_by, true);
            if (!empty($auto_do['kd_do'])) {
                $do_created = $auto_do['kd_do'];
            }
        }

        // SO tanpa faktur/progres kembali menjadi open. Status partial hanya dipakai
        // jika sudah ada faktur aktif atau kuantitas yang pernah terfaktur.
        $new_status = $has_progress ? 'partial' : 'open';

        $this->db->trans_start();

        // Update status SO
        $this->db->where('id_so', $id_so);
        $this->db->update('tbso_sales_order', [
            'status'                    => $new_status,
            'loading_tgl_pengiriman'    => null,
            'loading_jenis_pengiriman'  => 'expedisi_kantor',
            'loading_driver'            => null,
            'loading_nolambung'         => null,
            'loading_urutan'            => 0,
            'update_by'                 => $update_by,
            'update_at'                 => date('Y-m-d H:i:s'),
        ]);

        // Reset checker_loaded ke 0 HANYA untuk item yang belum terfakturkan
        // (outstanding qty > 0, yaitu item yang dikembalikan ke SC untuk difakturkan ulang).
        // Item yang sudah terfakturkan penuh (qty_faktur >= qty_siap_faktur) TIDAK di-reset,
        // agar rute tidak muncul kembali di halaman so_loading setelah DO dibuat.
        $this->db->query("
            UPDATE tbso_sales_order_detail
            SET checker_loaded = 0,
                qty_checker_loaded = NULL
            WHERE id_so = ?
            AND GREATEST(COALESCE(qty_siap_faktur, qty) - COALESCE(qty_faktur, 0), 0) > 0.001
        ", [$id_so]);

        $this->db->trans_complete();

        if (!$this->db->trans_status()) {
            return ['errors' => ['Gagal mengembalikan SO ke Sales.']];
        }

        return [
            'success'      => true,
            'new_status'   => $new_status,
            'has_faktur'   => $has_faktur,
            'do_created'   => $do_created,
            'can_create_do' => $can_create_do,
        ];
    }

    /**
     * Memastikan tabel permintaan cancel partial SO tersedia.
     */
    public function ensure_cancel_partial_request_table()
    {
        if (!$this->db->table_exists('tbso_cancel_partial_request')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `tbso_cancel_partial_request` (
                `id` INT NOT NULL AUTO_INCREMENT,
                `id_so` INT NOT NULL,
                `id_so_detail` INT NOT NULL,
                `qty_cancel` DECIMAL(15,3) NOT NULL,
                `status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
                `request_by` VARCHAR(50) NOT NULL,
                `request_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `approve_by` VARCHAR(50) DEFAULT NULL,
                `approve_at` DATETIME DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `fk_cpreq_id_so` (`id_so`),
                KEY `fk_cpreq_id_so_detail` (`id_so_detail`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    }

    public function submit_cancel_partial_request($id_so, $details, $user)
    {
        $this->ensure_cancel_partial_request_table();
        $this->db->trans_start();
        foreach ($details as $detail) {
            $data = [
                'id_so'        => $id_so,
                'id_so_detail' => $detail['id_so_detail'],
                'qty_cancel'   => $detail['qty_cancel'],
                'status'       => 'pending',
                'request_by'   => $user,
                'request_at'   => date('Y-m-d H:i:s')
            ];
            $this->db->insert('tbso_cancel_partial_request', $data);
        }
        $this->db->trans_complete();
        return $this->db->trans_status();
    }

    public function get_pending_cancel_requests($id_so = null)
    {
        $this->ensure_cancel_partial_request_table();
        $this->db->select('cr.*, sd.kd_barang, sd.nama_barang, sd.hrg_satuan, so.no_so, so.tanggal_transaksi, c.nama_customer')
                 ->from('tbso_cancel_partial_request cr')
                 ->join('tbso_sales_order_detail sd', 'sd.id = cr.id_so_detail')
                 ->join('tbso_sales_order so', 'so.id_so = cr.id_so')
                 ->join(
                     'tb_customer c',
                     'c.kd_customer COLLATE utf8mb4_unicode_ci = so.kd_customer COLLATE utf8mb4_unicode_ci',
                     'left',
                     false
                 )
                 ->where('cr.status', 'pending');
        if ($id_so) {
            $this->db->where('cr.id_so', $id_so);
        }
        $query = $this->db->get();
        if ($query === false) {
            log_message('error', 'Gagal memuat permintaan pembatalan parsial Sales Order karena query database tidak berhasil.');
            return [];
        }

        return $query->result_array();
    }

    public function get_request_by_id($req_id)
    {
        $this->ensure_cancel_partial_request_table();
        return $this->db->get_where('tbso_cancel_partial_request', ['id' => $req_id])->row_array();
    }

    public function approve_cancel_partial($request_ids, $user)
    {
        $this->ensure_cancel_partial_request_table();
        $this->db->trans_start();

        foreach ($request_ids as $req_id) {
            $req = $this->db->get_where('tbso_cancel_partial_request', ['id' => $req_id, 'status' => 'pending'])->row_array();
            if ($req) {
                $so = $this->db->select('no_so, gudang_id')->get_where('tbso_sales_order', ['id_so' => $req['id_so']])->row_array();
                $sd = $this->db->select('kd_barang, expired_date, no_lot, hrg_satuan')
                               ->get_where('tbso_sales_order_detail', ['id' => $req['id_so_detail']])->row_array();

                $this->db->where('id', $req_id)
                         ->update('tbso_cancel_partial_request', [
                             'status'     => 'approved',
                             'approve_by' => $user,
                             'approve_at' => date('Y-m-d H:i:s')
                         ]);

                $this->db->set('qty', 'qty - ' . (float)$req['qty_cancel'], FALSE)
                         ->where('id', $req['id_so_detail'])
                         ->update('tbso_sales_order_detail');

                if ($so && $sd) {
                    // Update total_harga
                    $this->db->set('total_harga', 'qty * ' . (float)$sd['hrg_satuan'], FALSE)
                             ->where('id', $req['id_so_detail'])
                             ->update('tbso_sales_order_detail');

                    // Release reserved stock di tberp_stock_batch + catat di ledger
                    $this->_kurangi_reserved_batch(
                        $so['no_so'],
                        $sd['kd_barang'],
                        $sd['expired_date'],
                        $sd['no_lot'],
                        $so['gudang_id'],
                        (float)$req['qty_cancel']
                    );
                }
            }
        }
        $this->db->trans_complete();
        return $this->db->trans_status();
    }
    
    public function reject_cancel_partial($request_ids, $user)
    {
        $this->ensure_cancel_partial_request_table();
        $this->db->trans_start();
        $this->db->where_in('id', $request_ids)
                 ->where('status', 'pending')
                 ->update('tbso_cancel_partial_request', [
                     'status'     => 'rejected',
                     'approve_by' => $user,
                     'approve_at' => date('Y-m-d H:i:s')
                 ]);
        $this->db->trans_complete();
        return $this->db->trans_status();
    }
    
    public function check_and_update_completed_so($id_so)
    {
        $details = $this->db->get_where('tbso_sales_order_detail', ['id_so' => $id_so])->result_array();
        $all_completed = true;
        foreach ($details as $d) {
            if (round((float)$d['qty'] - (float)$d['qty_faktur'], 3) > 0) {
                $all_completed = false;
                break;
            }
        }
        
        if ($all_completed) {
            $this->db->where('id_so', $id_so)->update('tbso_sales_order', ['status' => 'completed']);
            return true;
        }
        return false;
    }

    /**
     * Memastikan tabel permintaan pembatalan SO tersedia.
     */
    public function ensure_cancel_so_request_table()
    {
        if (!$this->db->table_exists('tbso_cancel_so_request')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `tbso_cancel_so_request` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `id_so` INT NOT NULL,
                `no_so` VARCHAR(30) NOT NULL,
                `alasan` TEXT NULL,
                `status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
                `request_by` VARCHAR(50) NOT NULL,
                `request_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `approve_by` VARCHAR(50) NULL,
                `approve_at` DATETIME NULL,
                `catatan_approval` TEXT NULL,
                KEY `idx_id_so` (`id_so`),
                KEY `idx_status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    }

    /**
     * Mengambil permintaan pembatalan aktif/pending untuk SO tertentu.
     */
    public function get_pending_cancel_so_request($id_so)
    {
        $this->ensure_cancel_so_request_table();

        return $this->db
            ->where('id_so', (int) $id_so)
            ->where('status', 'pending')
            ->order_by('id', 'DESC')
            ->get('tbso_cancel_so_request')
            ->row_array();
    }

    /**
     * Mengambil seluruh permintaan pembatalan SO yang menunggu persetujuan.
     */
    public function get_pending_cancel_so_requests()
    {
        $this->ensure_cancel_so_request_table();

        return $this->db
            ->where('status', 'pending')
            ->order_by('request_at', 'DESC')
            ->get('tbso_cancel_so_request')
            ->result_array();
    }

    /**
     * Mengajukan permintaan pembatalan Sales Order ke atasan.
     */
    public function submit_cancel_so_request($id_so, $no_so, $alasan, $username)
    {
        $this->ensure_cancel_so_request_table();
        $existing = $this->get_pending_cancel_so_request($id_so);
        if ($existing) {
            return ['success' => false, 'message' => 'Permintaan pembatalan untuk SO ini sudah diajukan dan sedang menunggu persetujuan atasan.'];
        }

        // Pastikan kolom-kolom status pelunasan dan jurnal tersedia di tbso_faktur_h_import
        if ($this->db->table_exists('tbso_faktur_h_import')) {
            $paymentCols = [
                'total_bayar'       => "ALTER TABLE `tbso_faktur_h_import` ADD COLUMN `total_bayar` DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER `grand_total`",
                'sisa_tagihan'      => "ALTER TABLE `tbso_faktur_h_import` ADD COLUMN `sisa_tagihan` DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER `total_bayar`",
                'status_bayar'      => "ALTER TABLE `tbso_faktur_h_import` ADD COLUMN `status_bayar` VARCHAR(20) NOT NULL DEFAULT 'belum_lunas' COMMENT 'belum_lunas, sebagian, lunas' AFTER `sisa_tagihan`",
                'tanggal_bayar'     => "ALTER TABLE `tbso_faktur_h_import` ADD COLUMN `tanggal_bayar` DATE DEFAULT NULL AFTER `status_bayar`",
                'metode_pembayaran' => "ALTER TABLE `tbso_faktur_h_import` ADD COLUMN `metode_pembayaran` VARCHAR(100) DEFAULT NULL AFTER `tanggal_bayar`",
                'skema_potongan'    => "ALTER TABLE `tbso_faktur_h_import` ADD COLUMN `skema_potongan` INT NOT NULL DEFAULT 20 COMMENT '0, 20, 40' AFTER `metode_pembayaran`",
                'nominal_bruto'     => "ALTER TABLE `tbso_faktur_h_import` ADD COLUMN `nominal_bruto` DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER `skema_potongan`",
                'nominal_potongan'  => "ALTER TABLE `tbso_faktur_h_import` ADD COLUMN `nominal_potongan` DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER `nominal_bruto`",
                'id_jurnal_q'       => "ALTER TABLE `tbso_faktur_h_import` ADD COLUMN `id_jurnal_q` INT DEFAULT NULL AFTER `nominal_potongan`",
                'nomor_jurnal_q'    => "ALTER TABLE `tbso_faktur_h_import` ADD COLUMN `nomor_jurnal_q` VARCHAR(50) DEFAULT NULL AFTER `id_jurnal_q`",
                'id_jurnal_a'       => "ALTER TABLE `tbso_faktur_h_import` ADD COLUMN `id_jurnal_a` INT DEFAULT NULL AFTER `nomor_jurnal_q`",
                'nomor_jurnal_a'    => "ALTER TABLE `tbso_faktur_h_import` ADD COLUMN `nomor_jurnal_a` VARCHAR(50) DEFAULT NULL AFTER `id_jurnal_a`",
            ];
            foreach ($paymentCols as $col => $sql) {
                if (!$this->db->field_exists($col, 'tbso_faktur_h_import')) {
                    $this->db->query($sql);
                }
            }
        }

        // Tabel riwayat pelunasan Faktur H Import
        if (!$this->db->table_exists('tbso_faktur_h_import_pembayaran')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `tbso_faktur_h_import_pembayaran` (
                    `id_pembayaran_h` INT AUTO_INCREMENT PRIMARY KEY,
                    `id_import_h` INT NOT NULL COMMENT 'Relasi ke tbso_faktur_h_import.id_import_h',
                    `no_faktur` VARCHAR(50) NOT NULL COMMENT 'Nomor Faktur H',
                    `parent_no_faktur` VARCHAR(255) DEFAULT NULL COMMENT 'No Faktur Z Induk jika ada',
                    `tanggal_pembayaran` DATE NOT NULL COMMENT 'Tanggal Pelunasan',
                    `jumlah_bayar` DECIMAL(18,2) NOT NULL DEFAULT 0 COMMENT 'Nominal Netto Faktur H yang dilunasi',
                    `nominal_bruto` DECIMAL(18,2) NOT NULL DEFAULT 0 COMMENT 'Nominal Bruto sebelum potongan',
                    `nominal_potongan` DECIMAL(18,2) NOT NULL DEFAULT 0 COMMENT 'Nominal Potongan (Tax / Fee)',
                    `skema_potongan` INT NOT NULL DEFAULT 20 COMMENT '0, 20, atau 40',
                    `metode_pembayaran` VARCHAR(100) NOT NULL DEFAULT 'Q Mandiri' COMMENT 'Nama akun Kas/Bank (Q Mandiri, Q Kas Ayat Silang, Q Kas, dll)',
                    `keterangan` TEXT DEFAULT NULL,
                    `id_jurnal_q` INT DEFAULT NULL COMMENT 'ID Jurnal Pembayaran Acak (Q)',
                    `nomor_jurnal_q` VARCHAR(50) DEFAULT NULL COMMENT 'Nomor Jurnal Pembayaran Acak (Q)',
                    `id_jurnal_a` INT DEFAULT NULL COMMENT 'ID Jurnal Kas Masuk (A)',
                    `nomor_jurnal_a` VARCHAR(50) DEFAULT NULL COMMENT 'Nomor Jurnal Kas Masuk (A)',
                    `import_batch` VARCHAR(50) DEFAULT NULL,
                    `status` VARCHAR(20) NOT NULL DEFAULT 'POSTED',
                    `create_by` VARCHAR(100) NOT NULL,
                    `create_at` DATETIME NOT NULL,
                    INDEX `idx_id_import_h` (`id_import_h`),
                    INDEX `idx_no_faktur` (`no_faktur`),
                    INDEX `idx_tanggal_pembayaran` (`tanggal_pembayaran`),
                    INDEX `idx_id_jurnal_q` (`id_jurnal_q`),
                    INDEX `idx_id_jurnal_a` (`id_jurnal_a`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8;
            ");
        }

        self::$fakturHImportTablesEnsured = true;
    }

    /**
     * Menerapkan filter tanggal, status pelunasan, pembuat, dan pencarian pada query tbso_faktur_h_import.
     */
    private function _apply_faktur_h_import_filter($filter = [])
    {
        if (!empty($filter['date1'])) {
            $this->db->where('tanggal_faktur >=', $filter['date1']);
        }
        if (!empty($filter['date2'])) {
            $this->db->where('tanggal_faktur <=', $filter['date2']);
        }
        if (!empty($filter['create_by'])) {
            $this->db->where('create_by', $filter['create_by']);
        }
        if (!empty($filter['status_bayar'])) {
            $stBayar = strtolower(trim((string)$filter['status_bayar']));
            if ($stBayar === 'lunas') {
                $this->db->where('status_bayar', 'lunas');
            } elseif ($stBayar === 'belum_lunas') {
                $this->db->where("(status_bayar IS NULL OR status_bayar = '' OR status_bayar != 'lunas')", null, false);
            } elseif ($stBayar === 'sebagian') {
                $this->db->where('status_bayar', 'sebagian');
            }
        }
        if (!empty($filter['search'])) {
            $q = trim((string)$filter['search']);
            $this->db->group_start();
            $this->db->like('no_faktur', $q);
            $this->db->or_like('parent_no_faktur', $q);
            $this->db->or_like('customer_name', $q);
            $this->db->or_like('kontak_person', $q);
            $this->db->or_like('nama_toko', $q);
            $this->db->or_like('alamat', $q);
            $this->db->or_like('kota', $q);
            $this->db->or_like('salesman', $q);
            $this->db->or_like('nomor_jurnal_q', $q);
            $this->db->or_like('nomor_jurnal_a', $q);
            $this->db->group_end();
        }
    }

    /**
     * Mengambil ringkasan statistik Faktur H Import menggunakan agregasi SQL langsung.
     */
    public function get_faktur_h_import_summary($filter = [])
    {
        $this->ensure_faktur_h_import_tables();
        $this->db->select("
            COUNT(*) AS total_faktur,
            COALESCE(SUM(total_qty), 0) AS total_qty,
            COALESCE(SUM(total_item), 0) AS total_item,
            COALESCE(SUM(grand_total), 0) AS grand_total,
            COALESCE(SUM(CASE WHEN LOWER(TRIM(COALESCE(status_bayar, 'belum_lunas'))) = 'lunas' THEN 1 ELSE 0 END), 0) AS total_lunas,
            COALESCE(SUM(CASE WHEN LOWER(TRIM(COALESCE(status_bayar, 'belum_lunas'))) = 'lunas' THEN 0 ELSE 1 END), 0) AS total_belum,
            COALESCE(SUM(CASE WHEN LOWER(TRIM(COALESCE(status_bayar, 'belum_lunas'))) = 'lunas' THEN (CASE WHEN total_bayar > 0 THEN total_bayar ELSE grand_total END) ELSE COALESCE(total_bayar, 0) END), 0) AS nominal_lunas,
            COALESCE(SUM(CASE WHEN LOWER(TRIM(COALESCE(status_bayar, 'belum_lunas'))) = 'lunas' THEN 0 ELSE GREATEST(0, COALESCE(grand_total, 0) - COALESCE(total_bayar, 0)) END), 0) AS nominal_sisa
        ", false);
        $this->db->from('tbso_faktur_h_import');
        $this->_apply_faktur_h_import_filter($filter);
        $row = $this->db->get()->row_array();

        return [
            'total_faktur'  => (int)($row['total_faktur'] ?? 0),
            'total_qty'     => (float)($row['total_qty'] ?? 0),
            'total_item'    => (int)($row['total_item'] ?? 0),
            'grand_total'   => (float)($row['grand_total'] ?? 0),
            'total_lunas'   => (int)($row['total_lunas'] ?? 0),
            'total_belum'   => (int)($row['total_belum'] ?? 0),
            'nominal_lunas' => (float)($row['nominal_lunas'] ?? 0),
            'nominal_sisa'  => (float)($row['nominal_sisa'] ?? 0),
        ];
    }

    /**
     * Mengambil data Faktur H Import untuk DataTables server-side pagination.
     */
    public function get_faktur_h_import_datatable($filter = [], $dtSearch = '', $orderCol = 'tanggal_faktur', $orderDir = 'DESC', $start = 0, $length = 25)
    {
        $this->ensure_faktur_h_import_tables();

        $this->db->from('tbso_faktur_h_import');
        $this->_apply_faktur_h_import_filter($filter);
        $recordsTotal = (int)$this->db->count_all_results();

        $applyDtSearch = function($q) {
            $q = trim((string)$q);
            if ($q === '') return;
            $this->db->group_start();
            $this->db->like('no_faktur', $q);
            $this->db->or_like('parent_no_faktur', $q);
            $this->db->or_like('customer_name', $q);
            $this->db->or_like('kontak_person', $q);
            $this->db->or_like('nama_toko', $q);
            $this->db->or_like('kota', $q);
            $this->db->or_like('kd_rute', $q);
            $this->db->or_like('salesman', $q);
            $this->db->or_like('nomor_jurnal_q', $q);
            $this->db->or_like('nomor_jurnal_a', $q);
            $this->db->or_like('create_by', $q);
            $this->db->group_end();
        };

        $dtSearch = trim((string)$dtSearch);
        if ($dtSearch !== '') {
            $this->db->from('tbso_faktur_h_import');
            $this->_apply_faktur_h_import_filter($filter);
            $applyDtSearch($dtSearch);
            $recordsFiltered = (int)$this->db->count_all_results();
        } else {
            $recordsFiltered = $recordsTotal;
        }

        $allowedOrderCols = [
            'no_faktur', 'parent_no_faktur', 'tanggal_faktur', 'customer_name',
            'total_item', 'grand_total', 'status_bayar', 'nomor_jurnal_q', 'create_by', 'id_import_h'
        ];
        if (!in_array($orderCol, $allowedOrderCols, true)) {
            $orderCol = 'tanggal_faktur';
        }
        $orderDir = strtoupper((string)$orderDir) === 'ASC' ? 'ASC' : 'DESC';

        $this->db->select('id_import_h, no_faktur, parent_no_faktur, tanggal_faktur, customer_name, kontak_person, kota, kd_rute, total_item, total_qty, grand_total, total_bayar, nominal_bruto, skema_potongan, status_bayar, tanggal_bayar, metode_pembayaran, nomor_jurnal_q, nomor_jurnal_a, create_by, create_at');
        $this->db->from('tbso_faktur_h_import');
        $this->_apply_faktur_h_import_filter($filter);
        $applyDtSearch($dtSearch);
        $this->db->order_by($orderCol, $orderDir);
        if ($orderCol !== 'id_import_h') {
            $this->db->order_by('id_import_h', 'DESC');
        }
        if ($length > 0) {
            $this->db->limit((int)$length, max(0, (int)$start));
        }

        return [
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'rows'            => $this->db->get()->result_array(),
        ];
    }

    /**
     * Mengambil daftar Faktur H hasil import dengan filter tanggal, status pelunasan & pencarian
     */
    public function get_all_faktur_h_import($filter = [])
    {
        $this->ensure_faktur_h_import_tables();
        $this->db->select('*');
        $this->db->from('tbso_faktur_h_import');
        $this->_apply_faktur_h_import_filter($filter);

        $this->db->order_by('tanggal_faktur', 'DESC');
        $this->db->order_by('id_import_h', 'DESC');
        return $this->db->get()->result_array();
    }

    /**
     * Mengambil riwayat pembayaran/pelunasan dari satu Faktur H Import
     */
    public function get_faktur_h_import_pembayaran($id_import_h)
    {
        $this->ensure_faktur_h_import_tables();
        return $this->db
            ->where('id_import_h', (int)$id_import_h)
            ->order_by('id_pembayaran_h', 'DESC')
            ->get('tbso_faktur_h_import_pembayaran')
            ->result_array();
    }

    /**
     * Mengambil satu faktur H import berdasarkan ID atau Nomor Faktur
     */
    public function get_faktur_h_import($id_or_no)
    {
        $this->ensure_faktur_h_import_tables();
        $this->db->select('*');
        $this->db->from('tbso_faktur_h_import');
        if (is_numeric($id_or_no)) {
            $this->db->where('id_import_h', (int)$id_or_no);
        } else {
            $this->db->where('no_faktur', $id_or_no);
        }
        return $this->db->get()->row_array();
    }

    /**
     * Mengambil rincian detail barang dari satu faktur H import
     */
    public function get_faktur_h_import_detail($id_import_h)
    {
        $this->ensure_faktur_h_import_tables();
        $this->db->select('*');
        $this->db->from('tbso_faktur_h_import_detail');
        $this->db->where('id_import_h', (int)$id_import_h);
        $this->db->order_by('id', 'ASC');
        return $this->db->get()->result_array();
    }

    /**
     * Menghapus 1 faktur H import beserta detail barang dan jurnal pelunasannya
     */
    public function delete_faktur_h_import($id_import_h)
    {
        $this->ensure_faktur_h_import_tables();
        $this->db->trans_start();
        $this->unpost_pelunasan_faktur_h_import((int)$id_import_h);
        $this->db->delete('tbso_faktur_h_import_detail', ['id_import_h' => (int)$id_import_h]);
        $this->db->delete('tbso_faktur_h_import', ['id_import_h' => (int)$id_import_h]);
        $this->db->trans_complete();
        return $this->db->trans_status();
    }

    /**
     * Menghapus batch faktur H import sekaligus beserta jurnal pelunasannya
     */
    public function delete_faktur_h_import_batch($ids = [])
    {
        if (empty($ids)) return false;
        $this->ensure_faktur_h_import_tables();
        $ids = array_filter(array_map('intval', $ids));
        if (empty($ids)) return false;

        $this->db->trans_start();
        foreach ($ids as $id) {
            $this->unpost_pelunasan_faktur_h_import((int)$id);
        }
        $this->db->where_in('id_import_h', $ids)->delete('tbso_faktur_h_import_detail');
        $this->db->where_in('id_import_h', $ids)->delete('tbso_faktur_h_import');
        $this->db->trans_complete();
        return $this->db->trans_status();
    }

    /**
     * Membatalkan (Unpost) pelunasan Faktur H Import beserta Jurnal Acak (Q) dan Jurnal (A)
     */
    public function unpost_pelunasan_faktur_h_import($id_import_h)
    {
        $this->ensure_faktur_h_import_tables();
        $id_import_h = (int)$id_import_h;
        if ($id_import_h <= 0) {
            return false;
        }

        $faktur = $this->get_faktur_h_import($id_import_h);
        if (!$faktur) {
            return false;
        }

        $this->load->model('M_Journal');
        $this->db->trans_start();

        // Hapus jurnal melalui M_Journal
        $this->M_Journal->delete_jurnal_pelunasan_faktur_h_import(
            $id_import_h,
            $faktur['no_faktur'] ?? '',
            (int)($faktur['id_jurnal_q'] ?? 0),
            (int)($faktur['id_jurnal_a'] ?? 0)
        );

        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            return ['success' => false, 'message' => 'Terjadi kesalahan saat memproses pembatalan SO.'];
        }

        return ['success' => true, 'message' => 'Sales Order ' . htmlspecialchars($so['no_so']) . ' berhasil disetujui untuk dibatalkan.'];
    }

    /**
     * Penolakan permohonan pembatalan SO oleh atasan.
     */
    public function reject_cancel_so_request($id_request, $username, $catatan = '')
    {
        $this->ensure_cancel_so_request_table();
        $req = $this->db->get_where('tbso_cancel_so_request', ['id' => (int)$id_request, 'status' => 'pending'])->row_array();
        if (!$req) {
            return ['success' => false, 'message' => 'Permintaan pembatalan tidak ditemukan atau sudah diproses.'];
        }

        $this->db->where('id', (int)$id_request)->update('tbso_cancel_so_request', [
            'status'           => 'rejected',
            'approve_by'       => $username,
            'approve_at'       => date('Y-m-d H:i:s'),
            'catatan_approval' => $catatan,
        ]);

        // Jika grand_total di header masih 0, hitung dari detail barang
        if ($grand_total <= 0) {
            $details = $this->get_faktur_h_import_detail($id_import_h);
            foreach ($details as $d) {
                $grand_total += (float)($d['total_harga'] ?? 0);
            }
        }

        $incremental        = !empty($params['incremental']);
        $sudah_bayar_prev   = max(0.0, round((float)($faktur['total_bayar'] ?? 0), 2));
        $sisa_sebelumnya    = max(0.0, round($grand_total - $sudah_bayar_prev, 2));

        $bayar_kali_ini = isset($params['jumlah_bayar']) && (float)$params['jumlah_bayar'] > 0
            ? round((float)$params['jumlah_bayar'], 2)
            : ($incremental ? $sisa_sebelumnya : round($grand_total, 2));

        if ($incremental && $sisa_sebelumnya > 0) {
            $bayar_kali_ini = min($bayar_kali_ini, $sisa_sebelumnya);
        }

        if ($bayar_kali_ini <= 0) {
            return [
                'success' => false,
                'message' => "Nominal pelunasan untuk Faktur {$no_faktur} harus lebih dari 0."
            ];
        }

        $tanggal_pembayaran = !empty($params['tanggal_pembayaran']) ? $params['tanggal_pembayaran'] : ($faktur['tanggal_faktur'] ?: date('Y-m-d'));
        $metode_pembayaran  = !empty($params['metode_pembayaran']) ? trim((string)$params['metode_pembayaran']) : 'Q Mandiri';
        $skema_raw          = isset($params['skema_potongan']) && $params['skema_potongan'] !== '' ? (int)$params['skema_potongan'] : 20;
        $skema_potongan     = ($skema_raw === 40) ? 40 : (($skema_raw === 0) ? 0 : 20);
        $parent_no_faktur   = !empty($params['parent_no_faktur']) ? trim((string)$params['parent_no_faktur']) : trim((string)($faktur['parent_no_faktur'] ?? ''));
        $keterangan         = !empty($params['keterangan']) ? trim((string)$params['keterangan']) : ('Pelunasan Faktur H Import ' . $no_faktur);
        $import_batch       = !empty($params['import_batch']) ? $params['import_batch'] : null;
        $username           = !empty($params['create_by']) ? $params['create_by'] : ((string)$this->session->userdata('username') ?: 'system');

        // Hitung Bruto & Potongan untuk termin pembayaran ini sesuai skema potongan
        $pembagi_bruto = ($skema_potongan === 40) ? 0.6 : (($skema_potongan === 20) ? 0.8 : 1.0);
        $nominal_bruto_input    = isset($params['nominal_bruto']) ? (float)$params['nominal_bruto'] : 0;
        $nominal_potongan_input = isset($params['nominal_potongan']) ? (float)$params['nominal_potongan'] : -1;

        if ($nominal_bruto_input > 0 && $nominal_potongan_input >= 0) {
            $nominal_bruto_kali_ini    = round($nominal_bruto_input, 2);
            $nominal_potongan_kali_ini = round($nominal_potongan_input, 2);
        } elseif ($nominal_bruto_input > 0) {
            $nominal_bruto_kali_ini    = round($nominal_bruto_input, 2);
            $nominal_potongan_kali_ini = max(0, round($nominal_bruto_kali_ini - $bayar_kali_ini, 2));
        } else {
            $nominal_bruto_kali_ini    = ($pembagi_bruto > 0 && $pembagi_bruto < 1.0)
                ? round($bayar_kali_ini / $pembagi_bruto, 2)
                : round($bayar_kali_ini, 2);
            $nominal_potongan_kali_ini = max(0, round($nominal_bruto_kali_ini - $bayar_kali_ini, 2));
        }

        $this->load->model('M_Journal');
        $this->db->trans_start();

        // Pada mode non-incremental (lunasi ulang penuh) atau belum ada pembayaran sebelumnya, bersihkan riwayat & jurnal lama agar idempoten
        if (!$incremental || $sudah_bayar_prev <= 0.01) {
            $this->M_Journal->delete_jurnal_pelunasan_faktur_h_import(
                $id_import_h,
                $no_faktur,
                (int)($faktur['id_jurnal_q'] ?? 0),
                (int)($faktur['id_jurnal_a'] ?? 0)
            );
            $old_payments = $this->get_faktur_h_import_pembayaran($id_import_h);
            foreach ($old_payments as $op) {
                $this->M_Journal->delete_jurnal_pelunasan_faktur_h_import(
                    $id_import_h,
                    $op['no_faktur'] ?? '',
                    (int)($op['id_jurnal_q'] ?? 0),
                    (int)($op['id_jurnal_a'] ?? 0)
                );
            }
            $this->db->delete('tbso_faktur_h_import_pembayaran', ['id_import_h' => $id_import_h]);
            $sudah_bayar_prev = 0.0;
            $prev_bruto       = 0.0;
            $prev_potongan    = 0.0;
        } else {
            $prev_bruto    = max(0.0, round((float)($faktur['nominal_bruto'] ?? 0), 2));
            $prev_potongan = max(0.0, round((float)($faktur['nominal_potongan'] ?? 0), 2));
        }

        // Hitung total kumulatif setelah pembayaran termin ini
        $total_bayar_baru  = round($sudah_bayar_prev + $bayar_kali_ini, 2);
        $sisa_tagihan_baru = max(0.0, round($grand_total - $total_bayar_baru, 2));
        if ($sisa_tagihan_baru <= 0.01) {
            $total_bayar_baru  = round($grand_total, 2);
            $sisa_tagihan_baru = 0.0;
            $status_bayar      = 'lunas';
        } else {
            $status_bayar = ($total_bayar_baru > 0) ? 'sebagian' : 'belum_lunas';
        }

        // Update parent_no_faktur jika disuplai baru dari import pelunasan
        if (!empty($parent_no_faktur) && empty($faktur['parent_no_faktur'])) {
            $faktur['parent_no_faktur'] = $parent_no_faktur;
        }

        // Posting Jurnal Pembayaran Acak (Q) dan Jurnal Kas Masuk (A) sebesar termin bayar kali ini
        $jurnalRes = $this->M_Journal->post_jurnal_pelunasan_faktur_h_import($faktur, [
            'tanggal_pembayaran' => $tanggal_pembayaran,
            'jumlah_bayar'       => $bayar_kali_ini,
            'nominal_bruto'      => $nominal_bruto_kali_ini,
            'nominal_potongan'   => $nominal_potongan_kali_ini,
            'skema_potongan'     => $skema_potongan,
            'metode_pembayaran'  => $metode_pembayaran,
            'parent_no_faktur'   => $parent_no_faktur,
            'keterangan'         => $keterangan,
            'create_by'          => $username,
        ]);

        $id_jurnal_q    = $jurnalRes['id_jurnal_q'] ?? null;
        $nomor_jurnal_q = $jurnalRes['nomor_jurnal_q'] ?? null;
        $id_jurnal_a    = $jurnalRes['id_jurnal_a'] ?? null;
        $nomor_jurnal_a = $jurnalRes['nomor_jurnal_a'] ?? null;

        // Simpan record termin ini ke tbso_faktur_h_import_pembayaran
        $this->db->insert('tbso_faktur_h_import_pembayaran', [
            'id_import_h'        => $id_import_h,
            'no_faktur'          => $no_faktur,
            'parent_no_faktur'   => $parent_no_faktur ?: null,
            'tanggal_pembayaran' => $tanggal_pembayaran,
            'jumlah_bayar'       => $bayar_kali_ini,
            'nominal_bruto'      => $nominal_bruto_kali_ini,
            'nominal_potongan'   => $nominal_potongan_kali_ini,
            'skema_potongan'     => $skema_potongan,
            'metode_pembayaran'  => $metode_pembayaran,
            'keterangan'         => $keterangan,
            'id_jurnal_q'        => $id_jurnal_q,
            'nomor_jurnal_q'     => $nomor_jurnal_q,
            'id_jurnal_a'        => $id_jurnal_a,
            'nomor_jurnal_a'     => $nomor_jurnal_a,
            'import_batch'       => $import_batch,
            'status'             => 'POSTED',
            'create_by'          => $username,
            'create_at'          => date('Y-m-d H:i:s'),
        ]);
        $id_pembayaran_h = $this->db->insert_id();

        // Gabungkan label metode pembayaran jika merupakan cicilan / split metode agar tidak menimpa metode sebelumnya
        $mergedMetode = $metode_pembayaran;
        if ($incremental && $sudah_bayar_prev > 0.01 && !empty($faktur['metode_pembayaran'])) {
            $parts = [];
            foreach ([$faktur['metode_pembayaran'], $metode_pembayaran] as $rawM) {
                foreach (explode(' + ', (string)$rawM) as $itemM) {
                    $cleanM = trim($itemM);
                    if ($cleanM !== '' && !in_array($cleanM, $parts, true)) {
                        $parts[] = $cleanM;
                    }
                }
            }
            $mergedMetode = implode(' + ', $parts);
            if (strlen($mergedMetode) > 100) {
                $mergedMetode = substr($mergedMetode, 0, 100);
            }
        }

        $updateHeader = [
            'grand_total'       => $grand_total,
            'total_bayar'       => $total_bayar_baru,
            'sisa_tagihan'      => $sisa_tagihan_baru,
            'status_bayar'      => $status_bayar,
            'tanggal_bayar'     => $tanggal_pembayaran,
            'metode_pembayaran' => $mergedMetode,
            'skema_potongan'    => $skema_potongan,
            'nominal_bruto'     => round($prev_bruto + $nominal_bruto_kali_ini, 2),
            'nominal_potongan'  => round($prev_potongan + $nominal_potongan_kali_ini, 2),
            'id_jurnal_q'       => $id_jurnal_q,
            'nomor_jurnal_q'    => $nomor_jurnal_q,
            'id_jurnal_a'       => $id_jurnal_a,
            'nomor_jurnal_a'    => $nomor_jurnal_a,
            'update_by'         => $username,
            'update_at'         => date('Y-m-d H:i:s'),
        ];
        if (!empty($parent_no_faktur)) {
            $updateHeader['parent_no_faktur'] = $parent_no_faktur;
        }

        $this->db->where('id_import_h', $id_import_h)->update('tbso_faktur_h_import', $updateHeader);

        $this->db->trans_complete();

        if (!$this->db->trans_status()) {
            return [
                'success' => false,
                'message' => "Gagal menyimpan pelunasan Faktur {$no_faktur} ke database."
            ];
        }

        return [
            'success' => true,
            'message' => "Faktur {$no_faktur} berhasil dilunasi.",
            'data'    => [
                'id_pembayaran_h' => $id_pembayaran_h,
                'id_import_h'     => $id_import_h,
                'no_faktur'       => $no_faktur,
                'jumlah_bayar'    => $bayar_kali_ini,
                'total_bayar'     => $total_bayar_baru,
                'sisa_tagihan'    => $sisa_tagihan_baru,
                'nominal_bruto'   => $nominal_bruto_kali_ini,
                'nominal_potongan'=> $nominal_potongan_kali_ini,
                'status_bayar'    => $status_bayar,
                'id_jurnal_q'     => $id_jurnal_q,
                'nomor_jurnal_q'  => $nomor_jurnal_q,
                'id_jurnal_a'     => $id_jurnal_a,
                'nomor_jurnal_a'  => $nomor_jurnal_a,
            ]
        ];
    }

    /**
     * Mengambil data Faktur H Import yang dikelompokkan per Nomor Faktur Z Induk untuk template pelunasan.
     *
     * @param array $filter Filter opsional (create_by)
     * @return array
     */
    public function get_faktur_z_import_template_data($filter = [])
    {
        $this->ensure_faktur_h_import_tables();

        $this->db->select("
            h.id_import_h,
            h.no_faktur,
            TRIM(COALESCE(h.parent_no_faktur, '')) AS no_faktur_z,
            h.tanggal_faktur,
            h.customer_name,
            h.kontak_person,
            h.status_bayar,
            h.total_bayar,
            h.metode_pembayaran,
            h.skema_potongan,
            COALESCE(NULLIF(h.grand_total, 0), d.grand_total, 0) AS grand_total
        ", false);
        $this->db->from('tbso_faktur_h_import h');
        $this->db->join(
            '(SELECT id_import_h, COALESCE(SUM(total_harga), 0) AS grand_total FROM tbso_faktur_h_import_detail GROUP BY id_import_h) d',
            'd.id_import_h = h.id_import_h',
            'left'
        );
        $this->db->where("COALESCE(h.status, 'imported') !=", 'cancelled');
        $this->db->where("TRIM(COALESCE(h.parent_no_faktur, '')) !=", '');
        if (!empty($filter['create_by'])) {
            $this->db->where('h.create_by', $filter['create_by']);
        }
        $this->db->order_by('h.no_faktur', 'ASC');
        $this->db->order_by('h.id_import_h', 'ASC');

        $childRows = $this->db->get()->result_array();
        $groupedZ = [];

        foreach ($childRows as $row) {
            $rawNoZ = trim((string)($row['no_faktur_z'] ?? ''));
            if ($rawNoZ === '') {
                continue;
            }
            $zList = array_unique(array_filter(array_map('trim', preg_split('/[,;]+/', $rawNoZ))));
            foreach ($zList as $noZ) {
                if (!isset($groupedZ[$noZ])) {
                    $custLabel = trim((string)($row['customer_name'] ?? ''));
                    $kontak = trim((string)($row['kontak_person'] ?? ''));
                    if ($kontak !== '' && $kontak !== '-' && stripos($custLabel, $kontak) === false) {
                        $custLabel .= ' (' . $kontak . ')';
                    }
                    $groupedZ[$noZ] = [
                        'no_faktur_z'       => $noZ,
                        'tanggal_faktur'    => $row['tanggal_faktur'] ?: date('Y-m-d'),
                        'customer_name'     => $custLabel !== '' ? $custLabel : '-',
                        'metode_pembayaran' => $row['metode_pembayaran'] ?: '',
                        'skema_potongan'    => ($row['skema_potongan'] !== null && $row['skema_potongan'] !== '') ? (int)$row['skema_potongan'] : null,
                        'total_h'           => 0,
                        'belum_lunas_h'     => 0,
                        'total_tagihan_z'   => 0.0,
                        'sisa_belum_lunas'  => 0.0,
                    ];
                }

                $tagihanH    = (float)$row['grand_total'];
                $sudahBayarH = max(0.0, (float)($row['total_bayar'] ?? 0));
                $isLunasH    = strtolower(trim((string)($row['status_bayar'] ?? ''))) === 'lunas';
                $sisaH       = $isLunasH ? 0.0 : max(0.0, round($tagihanH - $sudahBayarH, 2));

                $groupedZ[$noZ]['total_h']++;
                $groupedZ[$noZ]['total_tagihan_z'] += $tagihanH;
                if (!$isLunasH && $sisaH > 0.01) {
                    $groupedZ[$noZ]['belum_lunas_h']++;
                    $groupedZ[$noZ]['sisa_belum_lunas'] += $sisaH;
                }
            }
        }

        return $groupedZ;
    }

    /**
     * Mengambil daftar child Faktur H Import berdasarkan Nomor Faktur Z Induk secara berurutan (FIFO).
     *
     * @param string $noFakturZ Nomor Faktur Z Induk
     * @param string $createBy Filter opsional username pembuat
     * @return array
     */
    public function get_child_faktur_h_import_by_z($noFakturZ, $createBy = '')
    {
        $this->ensure_faktur_h_import_tables();
        $noFakturZ = trim((string)$noFakturZ);
        if ($noFakturZ === '') {
            return [];
        }

        $this->db->select("
            h.*,
            COALESCE(NULLIF(h.grand_total, 0), d.grand_total, 0) AS grand_total
        ", false);
        $this->db->from('tbso_faktur_h_import h');
        $this->db->join(
            '(SELECT id_import_h, COALESCE(SUM(total_harga), 0) AS grand_total FROM tbso_faktur_h_import_detail GROUP BY id_import_h) d',
            'd.id_import_h = h.id_import_h',
            'left'
        );
        // Mendukung pencarian Faktur Z tunggal maupun gabungan beberapa Faktur Z yang dipisah koma
        $this->db->where("FIND_IN_SET(" . $this->db->escape(strtoupper($noFakturZ)) . ", REPLACE(REPLACE(UPPER(COALESCE(h.parent_no_faktur, '')), ' ', ''), ';', ',')) >", 0, false);
        $this->db->where("COALESCE(h.status, 'imported') !=", 'cancelled');
        if ($createBy !== '') {
            $this->db->where('h.create_by', $createBy);
        }
        $this->db->order_by('h.no_faktur', 'ASC');
        $this->db->order_by('h.id_import_h', 'ASC');

        return $this->db->get()->result_array();
    }
}
