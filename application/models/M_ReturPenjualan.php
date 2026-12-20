<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * M_ReturPenjualan.php
 *
 * Model untuk modul Surat Perintah Retur (SPR) / Surat Pengajuan Retur Barang.
 *
 * Alur:
 *   SC (buat SPR) → Manager SC (verifikasi) → Admin Retur (cek) → Kadep SC (setuju) → Logistik (proses)
 *
 * Tabel:
 *   - tbrp_spr_header : header SPR
 *   - tbrp_spr_detail : detail item barang per SPR
 */
class M_ReturPenjualan extends CI_Model
{
    private $approvalSettingsCache = null;

    public function __construct()
    {
        parent::__construct();
        $this->_ensureTables();
    }

    // ================================================================
    // AUTO-CREATE TABLES
    // ================================================================

    private function _ensureTables()
    {
        $this->_ensureHeaderTable();
        $this->_ensureDetailTable();
        $this->ensure_retur_penjualan_tables();
        $this->_ensureActivityLogTable();
        $this->ensure_approval_setting_table();
        $this->_alterTablesIfNeeded();
    }

    private function _ensureHeaderTable()
    {
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `tbrp_spr_header` (
                `id_spr`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `no_spr`               VARCHAR(30)  NOT NULL,
                `tipe_retur`           ENUM('biasa','replace','service','konsinyasi') NOT NULL DEFAULT 'biasa',
                `tanggal`              DATE         NOT NULL,
                `kd_customer`          VARCHAR(30)  DEFAULT NULL,
                `nama_customer`        VARCHAR(200) DEFAULT NULL,
                `alamat`               VARCHAR(300) DEFAULT NULL,
                `nama_sales`           VARCHAR(150) DEFAULT NULL,
                `catatan`              TEXT         DEFAULT NULL,
                `status`               ENUM('draft','diajukan','menunggu_kadepub','diverifikasi_koor','dicek_admretur','disetujui_kadep','selesai','ditolak')
                                       NOT NULL DEFAULT 'draft',
                -- Manager SC
                `mngsc_by`           VARCHAR(150) DEFAULT NULL,
                `mngsc_at`           DATETIME     DEFAULT NULL,
                `mngsc_catatan`      TEXT         DEFAULT NULL,
                -- Kadep UB
                `kadepub_by`           VARCHAR(150) DEFAULT NULL,
                `kadepub_at`           DATETIME     DEFAULT NULL,
                `kadepub_catatan`      TEXT         DEFAULT NULL,
                -- Admin Retur
                `admretur_by`       VARCHAR(150) DEFAULT NULL,
                `admretur_at`       DATETIME     DEFAULT NULL,
                `admretur_catatan`  TEXT         DEFAULT NULL,
                -- Kadep SC
                `kadep_sc_by`          VARCHAR(150) DEFAULT NULL,
                `kadep_sc_at`          DATETIME     DEFAULT NULL,
                `kadep_sc_catatan`     TEXT         DEFAULT NULL,
                -- Logistik
                `logistik_by`          VARCHAR(150) DEFAULT NULL,
                `logistik_at`          DATETIME     DEFAULT NULL,
                `logistik_catatan`     TEXT         DEFAULT NULL,
                -- Audit
                `create_by`            VARCHAR(150) DEFAULT NULL,
                `create_at`            DATETIME     DEFAULT CURRENT_TIMESTAMP,
                `update_by`            VARCHAR(150) DEFAULT NULL,
                `update_at`            DATETIME     DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id_spr`),
                UNIQUE KEY `uq_no_spr` (`no_spr`),
                KEY `idx_status` (`status`),
                KEY `idx_create_by` (`create_by`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");
    }

    private function _ensureDetailTable()
    {
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `tbrp_spr_detail` (
                `id_spr_detail`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_spr`                      INT UNSIGNED NOT NULL,
                `no_urut`                     TINYINT UNSIGNED NOT NULL DEFAULT 1,
                `nama_barang`                 VARCHAR(250) DEFAULT NULL,
                `no_faktur`                   VARCHAR(80)  DEFAULT NULL,
                `no_batch`                    VARCHAR(80)  DEFAULT NULL,
                `expired_date`                DATE         DEFAULT NULL,
                `harga`                       DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `qty`                         DECIMAL(12,3) DEFAULT 0,
                -- Alasan / Keterangan (sesuai form SPR)
                `alasan_brg_bermasalah`       TINYINT(1) NOT NULL DEFAULT 0,
                `alasan_brg_bermasalah_opt`   ENUM('','replace','not_replace') NOT NULL DEFAULT '',
                `alasan_expired`              TINYINT(1) NOT NULL DEFAULT 0,
                `alasan_expired_opt`          ENUM('','replace','not_replace') NOT NULL DEFAULT '',
                `alasan_tidak_laku`           TINYINT(1) NOT NULL DEFAULT 0,
                `alasan_tes_market`           TINYINT(1) NOT NULL DEFAULT 0,
                `alasan_bad_debt`             TINYINT(1) NOT NULL DEFAULT 0,
                `alasan_harga_tidak_sesuai`   TINYINT(1) NOT NULL DEFAULT 0,
                `alasan_spr_intern`           TINYINT(1) NOT NULL DEFAULT 0,
                `alasan_lainlain`             VARCHAR(300) DEFAULT NULL,
                PRIMARY KEY (`id_spr_detail`),
                KEY `idx_id_spr` (`id_spr`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");
    }

    /**
     * Tambahkan kolom baru secara aman jika belum ada (ALTER TABLE IF NOT EXISTS kolom).
     */
    private function _alterTablesIfNeeded()
    {
        // Tambah expired_date ke tbrp_spr_detail jika belum ada
        if (!$this->db->field_exists('expired_date', 'tbrp_spr_detail')) {
            $this->db->query("ALTER TABLE `tbrp_spr_detail` ADD COLUMN `expired_date` DATE DEFAULT NULL AFTER `no_batch`");
        }
        // Tambah harga ke tbrp_spr_detail jika belum ada
        if (!$this->db->field_exists('harga', 'tbrp_spr_detail')) {
            $this->db->query("ALTER TABLE `tbrp_spr_detail` ADD COLUMN `harga` DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `expired_date`");
        }
        // Tambah expired_date ke detail retur jika belum ada
        if (!$this->db->field_exists('expired_date', 'tbrp_retur_penjualan_detail')) {
            $this->db->query("ALTER TABLE `tbrp_retur_penjualan_detail` ADD COLUMN `expired_date` DATE DEFAULT NULL AFTER `no_batch`");
        }
        // Tambah satuan ke detail retur jika belum ada
        if (!$this->db->field_exists('satuan', 'tbrp_retur_penjualan_detail')) {
            $this->db->query("ALTER TABLE `tbrp_retur_penjualan_detail` ADD COLUMN `satuan` VARCHAR(50) DEFAULT NULL AFTER `nama_barang`");
        }
        // Tambah kasir fields ke header retur jika belum ada
        if (!$this->db->field_exists('kasir_by', 'tbrp_retur_penjualan_header')) {
            $this->db->query("ALTER TABLE `tbrp_retur_penjualan_header`
                ADD COLUMN `kasir_by`    VARCHAR(150) DEFAULT NULL AFTER `no_faktur_potong`,
                ADD COLUMN `kasir_at`    DATETIME     DEFAULT NULL AFTER `kasir_by`,
                ADD COLUMN `catatan_kasir` TEXT        DEFAULT NULL AFTER `kasir_at`
            ");
        }
        // Tambah tipe_retur ke tbrp_spr_header jika belum ada
        if (!$this->db->field_exists('tipe_retur', 'tbrp_spr_header')) {
            $this->db->query("ALTER TABLE `tbrp_spr_header` ADD COLUMN `tipe_retur` ENUM('biasa','replace','service','konsinyasi') NOT NULL DEFAULT 'biasa' AFTER `no_spr`");
        }
        // Tambah is_jagung ke tbrp_spr_header jika belum ada
        if (!$this->db->field_exists('is_jagung', 'tbrp_spr_header')) {
            $this->db->query("ALTER TABLE `tbrp_spr_header` ADD COLUMN `is_jagung` TINYINT(1) NOT NULL DEFAULT 0 AFTER `tipe_retur`");
        }
        // Update status enum of tbrp_spr_header to include menunggu_kadepub
        $this->db->query("ALTER TABLE `tbrp_spr_header` MODIFY COLUMN `status` ENUM('draft','diajukan','menunggu_kadepub','diverifikasi_koor','dicek_admretur','disetujui_kadep','selesai','ditolak') NOT NULL DEFAULT 'draft'");
        // Tambah kolom approval KADEPUB ke tbrp_spr_header jika belum ada
        if (!$this->db->field_exists('kadepub_by', 'tbrp_spr_header')) {
            $this->db->query("ALTER TABLE `tbrp_spr_header`
                ADD COLUMN `kadepub_by`      VARCHAR(150) DEFAULT NULL AFTER `mngsc_catatan`,
                ADD COLUMN `kadepub_at`      DATETIME     DEFAULT NULL AFTER `kadepub_by`,
                ADD COLUMN `kadepub_catatan` TEXT         DEFAULT NULL AFTER `kadepub_at`
            ");
        }
        // Tambah tipe_retur ke tbrp_retur_penjualan_header jika belum ada
        if (!$this->db->field_exists('tipe_retur', 'tbrp_retur_penjualan_header')) {
            $this->db->query("ALTER TABLE `tbrp_retur_penjualan_header` ADD COLUMN `tipe_retur` ENUM('biasa','replace','service','konsinyasi') NOT NULL DEFAULT 'biasa' AFTER `no_retur`");
        }

        // Pastikan enum tipe retur mendukung alur pengembalian barang konsinyasi.
        $this->db->query("ALTER TABLE `tbrp_spr_header` MODIFY COLUMN `tipe_retur` ENUM('biasa','replace','service','konsinyasi') NOT NULL DEFAULT 'biasa'");
        $this->db->query("ALTER TABLE `tbrp_retur_penjualan_header` MODIFY COLUMN `tipe_retur` ENUM('biasa','replace','service','konsinyasi') NOT NULL DEFAULT 'biasa'");
        
        // Tambah total_nilai_retur ke tbrp_retur_penjualan_header jika belum ada
        if (!$this->db->field_exists('total_nilai_retur', 'tbrp_retur_penjualan_header')) {
            $this->db->query("ALTER TABLE `tbrp_retur_penjualan_header` ADD COLUMN `total_nilai_retur` DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `tipe_retur`");
        }

        // Tambah sisa_saldo_retur ke tbrp_retur_penjualan_header jika belum ada
        if (!$this->db->field_exists('sisa_saldo_retur', 'tbrp_retur_penjualan_header')) {
            $this->db->query("ALTER TABLE `tbrp_retur_penjualan_header` ADD COLUMN `sisa_saldo_retur` DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `total_nilai_retur`");
        }

        // Modify status_retur enum to include new approval stages
        $this->db->query("ALTER TABLE `tbrp_retur_penjualan_header` MODIFY COLUMN `status_retur` ENUM(
            'draft',
            'menunggu_verifikasi',
            'retur_menunggu_kadepub',
            'retur_menunggu_mngacc',
            'retur_menunggu_mngsc',
            'retur_menunggu_mngse',
            'retur_menunggu_kadepsc',
            'retur_menunggu_dirop',
            'retur_menunggu_dirut',
            'menunggu_collection',
            'menunggu_kasir',
            'selesai',
            'ditolak'
        ) NOT NULL DEFAULT 'menunggu_verifikasi'");

        // Add kadepub_by_retur fields
        if (!$this->db->field_exists('kadepub_by_retur', 'tbrp_retur_penjualan_header')) {
            $this->db->query("ALTER TABLE `tbrp_retur_penjualan_header`
                ADD COLUMN `kadepub_by_retur`      VARCHAR(150) DEFAULT NULL,
                ADD COLUMN `kadepub_at_retur`      DATETIME     DEFAULT NULL,
                ADD COLUMN `catatan_kadepub_retur` TEXT         DEFAULT NULL
            ");
        }

        // Add mngacc_by_retur fields
        if (!$this->db->field_exists('mngacc_by_retur', 'tbrp_retur_penjualan_header')) {
            $this->db->query("ALTER TABLE `tbrp_retur_penjualan_header`
                ADD COLUMN `mngacc_by_retur`      VARCHAR(150) DEFAULT NULL,
                ADD COLUMN `mngacc_at_retur`      DATETIME     DEFAULT NULL,
                ADD COLUMN `catatan_mngacc_retur` TEXT         DEFAULT NULL
            ");
        }

        // Add mngsc_by_retur fields
        if (!$this->db->field_exists('mngsc_by_retur', 'tbrp_retur_penjualan_header')) {
            $this->db->query("ALTER TABLE `tbrp_retur_penjualan_header`
                ADD COLUMN `mngsc_by_retur`      VARCHAR(150) DEFAULT NULL,
                ADD COLUMN `mngsc_at_retur`      DATETIME     DEFAULT NULL,
                ADD COLUMN `catatan_mngsc_retur` TEXT         DEFAULT NULL
            ");
        }

        // Add mngse_by_retur fields
        if (!$this->db->field_exists('mngse_by_retur', 'tbrp_retur_penjualan_header')) {
            $this->db->query("ALTER TABLE `tbrp_retur_penjualan_header`
                ADD COLUMN `mngse_by_retur`      VARCHAR(150) DEFAULT NULL,
                ADD COLUMN `mngse_at_retur`      DATETIME     DEFAULT NULL,
                ADD COLUMN `catatan_mngse_retur` TEXT         DEFAULT NULL
            ");
        }

        // Add kadepsc_by_retur fields
        if (!$this->db->field_exists('kadepsc_by_retur', 'tbrp_retur_penjualan_header')) {
            $this->db->query("ALTER TABLE `tbrp_retur_penjualan_header`
                ADD COLUMN `kadepsc_by_retur`      VARCHAR(150) DEFAULT NULL,
                ADD COLUMN `kadepsc_at_retur`      DATETIME     DEFAULT NULL,
                ADD COLUMN `catatan_kadepsc_retur` TEXT         DEFAULT NULL
            ");
        }

        // Add dirop_by_retur fields
        if (!$this->db->field_exists('dirop_by_retur', 'tbrp_retur_penjualan_header')) {
            $this->db->query("ALTER TABLE `tbrp_retur_penjualan_header`
                ADD COLUMN `dirop_by_retur`      VARCHAR(150) DEFAULT NULL,
                ADD COLUMN `dirop_at_retur`      DATETIME     DEFAULT NULL,
                ADD COLUMN `catatan_dirop_retur` TEXT         DEFAULT NULL
            ");
        }

        // Add dirut_by_retur fields
        if (!$this->db->field_exists('dirut_by_retur', 'tbrp_retur_penjualan_header')) {
            $this->db->query("ALTER TABLE `tbrp_retur_penjualan_header`
                ADD COLUMN `dirut_by_retur`      VARCHAR(150) DEFAULT NULL,
                ADD COLUMN `dirut_at_retur`      DATETIME     DEFAULT NULL,
                ADD COLUMN `catatan_dirut_retur` TEXT         DEFAULT NULL
            ");
        }
        
        // RENAME koor_sc -> mngsc
        if ($this->db->field_exists('koor_sc_by', 'tbrp_spr_header')) {
            if (!$this->db->field_exists('mngsc_by', 'tbrp_spr_header')) {
                $this->db->query("ALTER TABLE tbrp_spr_header CHANGE koor_sc_by mngsc_by VARCHAR(150) DEFAULT NULL");
                $this->db->query("ALTER TABLE tbrp_spr_header CHANGE koor_sc_at mngsc_at DATETIME DEFAULT NULL");
                $this->db->query("ALTER TABLE tbrp_spr_header CHANGE koor_sc_catatan mngsc_catatan TEXT DEFAULT NULL");
            } else {
                $this->db->query("UPDATE tbrp_spr_header SET mngsc_by = koor_sc_by WHERE koor_sc_by IS NOT NULL AND mngsc_by IS NULL");
                $this->db->query("UPDATE tbrp_spr_header SET mngsc_at = koor_sc_at WHERE koor_sc_at IS NOT NULL AND mngsc_at IS NULL");
                $this->db->query("UPDATE tbrp_spr_header SET mngsc_catatan = koor_sc_catatan WHERE koor_sc_catatan IS NOT NULL AND mngsc_catatan IS NULL");
            }
        }
        if ($this->db->field_exists('koorsc_by_retur', 'tbrp_retur_penjualan_header')) {
            if (!$this->db->field_exists('mngsc_by_retur', 'tbrp_retur_penjualan_header')) {
                $this->db->query("ALTER TABLE tbrp_retur_penjualan_header CHANGE koorsc_by_retur mngsc_by_retur VARCHAR(150) DEFAULT NULL");
                $this->db->query("ALTER TABLE tbrp_retur_penjualan_header CHANGE koorsc_at_retur mngsc_at_retur DATETIME DEFAULT NULL");
                $this->db->query("ALTER TABLE tbrp_retur_penjualan_header CHANGE catatan_koorsc_retur catatan_mngsc_retur TEXT DEFAULT NULL");
            } else {
                $this->db->query("UPDATE tbrp_retur_penjualan_header SET mngsc_by_retur = koorsc_by_retur WHERE koorsc_by_retur IS NOT NULL AND mngsc_by_retur IS NULL");
                $this->db->query("UPDATE tbrp_retur_penjualan_header SET mngsc_at_retur = koorsc_at_retur WHERE koorsc_at_retur IS NOT NULL AND mngsc_at_retur IS NULL");
                $this->db->query("UPDATE tbrp_retur_penjualan_header SET catatan_mngsc_retur = catatan_koorsc_retur WHERE catatan_koorsc_retur IS NOT NULL AND catatan_mngsc_retur IS NULL");
            }
        }
        
        // RENAME admin_stock -> admretur
        if ($this->db->field_exists('admin_stock_by', 'tbrp_spr_header')) {
            if (!$this->db->field_exists('admretur_by', 'tbrp_spr_header')) {
                $this->db->query("ALTER TABLE tbrp_spr_header CHANGE admin_stock_by admretur_by VARCHAR(150) DEFAULT NULL");
                $this->db->query("ALTER TABLE tbrp_spr_header CHANGE admin_stock_at admretur_at DATETIME DEFAULT NULL");
                $this->db->query("ALTER TABLE tbrp_spr_header CHANGE admin_stock_catatan admretur_catatan TEXT DEFAULT NULL");
            } else {
                $this->db->query("UPDATE tbrp_spr_header SET admretur_by = admin_stock_by WHERE admin_stock_by IS NOT NULL AND admretur_by IS NULL");
                $this->db->query("UPDATE tbrp_spr_header SET admretur_at = admin_stock_at WHERE admin_stock_at IS NOT NULL AND admretur_at IS NULL");
                $this->db->query("UPDATE tbrp_spr_header SET admretur_catatan = admin_stock_catatan WHERE admin_stock_catatan IS NOT NULL AND admretur_catatan IS NULL");
            }
        }
        if ($this->db->field_exists('admin_stock_by_retur', 'tbrp_retur_penjualan_header')) {
            if (!$this->db->field_exists('admretur_by_retur', 'tbrp_retur_penjualan_header')) {
                $this->db->query("ALTER TABLE tbrp_retur_penjualan_header CHANGE admin_stock_by_retur admretur_by_retur VARCHAR(150) DEFAULT NULL");
                $this->db->query("ALTER TABLE tbrp_retur_penjualan_header CHANGE admin_stock_at_retur admretur_at_retur DATETIME DEFAULT NULL");
                $this->db->query("ALTER TABLE tbrp_retur_penjualan_header CHANGE catatan_admin_stock catatan_admretur TEXT DEFAULT NULL");
            } else {
                $this->db->query("UPDATE tbrp_retur_penjualan_header SET admretur_by_retur = admin_stock_by_retur WHERE admin_stock_by_retur IS NOT NULL AND admretur_by_retur IS NULL");
                $this->db->query("UPDATE tbrp_retur_penjualan_header SET admretur_at_retur = admin_stock_at_retur WHERE admin_stock_at_retur IS NOT NULL AND admretur_at_retur IS NULL");
                $this->db->query("UPDATE tbrp_retur_penjualan_header SET catatan_admretur = catatan_admin_stock WHERE catatan_admin_stock IS NOT NULL AND catatan_admretur IS NULL");
            }
        }
    }

    // ================================================================
    // GENERATE NOMOR SPR
    // Format: SPR/ddmmyy/0001
    // ================================================================

    public function generate_no_spr()
    {
        $prefix = 'SPR/' . date('dmy') . '/';

        $row = $this->db
            ->like('no_spr', $prefix, 'after')
            ->order_by('no_spr', 'DESC')
            ->limit(1)
            ->get('tbrp_spr_header')
            ->row();

        if ($row) {
            $last = (int) substr($row->no_spr, -4);
            return $prefix . str_pad($last + 1, 4, '0', STR_PAD_LEFT);
        }
        return $prefix . '0001';
    }

    // ================================================================
    // MASTER DATA
    // ================================================================

    public function get_customers($nama_sales = null)
    {
        $nama_sales = trim((string) $nama_sales);
        if ($nama_sales !== '' && $this->db->field_exists('nama_sales', 'tb_customer')) {
            $names = [strtolower($nama_sales)];
            $first = strtolower(trim(explode(' ', $nama_sales)[0] ?? ''));
            if ($first !== '') $names[] = $first;

            if ($this->db->table_exists('tb_users')) {
                $u = $this->db->select('nama_lngkp, username')
                    ->where('username', $nama_sales)
                    ->or_where('nama_lngkp', $nama_sales)
                    ->get('tb_users')
                    ->row();
                if ($u) {
                    if (!empty($u->nama_lngkp)) {
                        $full = strtolower(trim((string)$u->nama_lngkp));
                        $names[] = $full;
                        $firstU = strtolower(trim(explode(' ', $full)[0] ?? ''));
                        if ($firstU !== '') $names[] = $firstU;
                    }
                    if (!empty($u->username)) $names[] = strtolower(trim((string)$u->username));
                }
            }

            if ($this->db->table_exists('tb_karyawan')) {
                $karyawan = $this->db->select('nm_karyawan, username')
                    ->where('username', $nama_sales)
                    ->or_where('nm_karyawan', $nama_sales)
                    ->get('tb_karyawan')
                    ->row();

                if ($karyawan) {
                    if (!empty($karyawan->nm_karyawan)) $names[] = strtolower(trim((string)$karyawan->nm_karyawan));
                    if (!empty($karyawan->username))    $names[] = strtolower(trim((string)$karyawan->username));
                }
            }
            $names = array_values(array_unique(array_filter($names)));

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

    public function get_customer_by_kd($kd_customer)
    {
        return $this->db
            ->get_where('tb_customer', ['kd_customer' => $kd_customer])
            ->row_array();
    }

    // ================================================================
    // LIST / READ
    // ================================================================

    /**
     * Ambil semua SPR dengan filter opsional.
     *
     * Filter keys:
     *   status, date1, date2, create_by, kd_customer, id_spr
     */
    public function get_all_spr($filter = [])
    {
        $this->db->select('
            h.*,
            c.nama_customer AS nama_customer_master,
            c.alamat_kios   AS alamat_master,
            (SELECT COUNT(*) FROM tbrp_spr_detail d WHERE d.id_spr = h.id_spr) AS jumlah_item
        ');
        $this->db->from('tbrp_spr_header h');
        $this->db->join('tb_customer c', 'c.kd_customer = h.kd_customer', 'left');

        if (!empty($filter['status'])) {
            if (is_array($filter['status'])) {
                $this->db->where_in('h.status', $filter['status']);
            } else {
                $this->db->where('h.status', $filter['status']);
            }
        }

        // Batasan visibilitas berdasarkan role
        if (isset($filter['own_created_by']) && isset($filter['allowed_statuses'])) {
            $creator = $this->db->escape($filter['own_created_by']);
            $statuses = array_map([$this->db, 'escape'], $filter['allowed_statuses']);
            $status_list = implode(',', $statuses);
            
            $this->db->where("(h.create_by = {$creator} OR (h.create_by != {$creator} AND h.status IN ({$status_list})))");
        } else {
            if (!empty($filter['create_by']))   $this->db->where('h.create_by', $filter['create_by']);
        }

        if (!empty($filter['date1']))       $this->db->where('h.tanggal >=', $filter['date1']);
        if (!empty($filter['date2']))       $this->db->where('h.tanggal <=', $filter['date2']);
        if (!empty($filter['kd_customer'])) $this->db->where('h.kd_customer', $filter['kd_customer']);

        $this->db->order_by('h.tanggal', 'DESC');
        $this->db->order_by('h.id_spr',  'DESC');

        return $this->db->get()->result_array();
    }

    public function get_spr($id_spr)
    {
        $this->db->select('h.*, c.nama_customer AS nama_customer_master, c.alamat_kios AS alamat_master, c.nama_sales AS sales_master');
        $this->db->from('tbrp_spr_header h');
        $this->db->join('tb_customer c', 'c.kd_customer = h.kd_customer', 'left');
        $this->db->where('h.id_spr', (int) $id_spr);
        return $this->db->get()->row_array();
    }

    public function get_spr_detail($id_spr)
    {
        $this->db->select('
            d.*,
            COALESCE(NULLIF(d.kd_barang, ""), m.kode_barang, "") AS kd_barang,
            COALESCE(m.satuan, "") AS satuan
        ', false);
        $this->db->from('tbrp_spr_detail d');
        $this->db->join('tbpo_barang m', 'm.kode_barang = d.kd_barang', 'left');
        $this->db->where('d.id_spr', (int) $id_spr);
        $this->db->order_by('d.no_urut', 'ASC');
        return $this->db->get()->result_array();
    }

    // ================================================================
    // WRITE
    // ================================================================

    public function save_spr(array $data)
    {
        $this->db->insert('tbrp_spr_header', $data);
        return $this->db->insert_id();
    }

    public function save_spr_detail(array $rows)
    {
        if (empty($rows)) return;
        $this->db->insert_batch('tbrp_spr_detail', $rows);
    }

    public function delete_spr_detail($id_spr)
    {
        $this->db->delete('tbrp_spr_detail', ['id_spr' => (int) $id_spr]);
    }

    public function delete_spr($id_spr)
    {
        $id = (int)$id_spr;
        $this->db->delete('tbrp_spr_detail', ['id_spr' => $id]);
        $this->db->delete('tbrp_spr_header', ['id_spr' => $id]);
        return true;
    }

    /**
     * Update status SPR beserta field audit dari masing-masing tahap.
     *
     * @param int    $id_spr
     * @param string $status  Nilai ENUM baru
     * @param array  $extra   Field tambahan, misal: ['mngsc_by'=>...,'mngsc_at'=>..., ...]
     */
    public function update_spr_status($id_spr, $status, array $extra = [])
    {
        $data = array_merge(['status' => $status], $extra);
        $this->db->where('id_spr', (int) $id_spr);
        $this->db->update('tbrp_spr_header', $data);
        return $this->db->affected_rows() > 0;
    }

    public function update_spr($id_spr, array $data)
    {
        $this->db->where('id_spr', (int) $id_spr);
        $this->db->update('tbrp_spr_header', $data);
        return $this->db->affected_rows() > 0;
    }

    // ================================================================
    // STATISTIK BADGE (untuk dashboard / sidebar)
    // ================================================================

    /**
     * Hitung jumlah SPR menunggu tindakan per status.
     * Berguna untuk badge notifikasi di menu.
     */
    public function count_pending($status)
    {
        return $this->db
            ->where('status', $status)
            ->count_all_results('tbrp_spr_header');
    }

    // ================================================================
    // RETUR PENJUALAN — Tabel & CRUD
    // Alur: Logistik buat → Admin Retur verifikasi → Collection selesai
    // ================================================================

    /**
     * Buat tabel Retur Penjualan jika belum ada.
     * Dipanggil dari constructor via _ensureTables().
     */
    public function ensure_retur_penjualan_tables()
    {
        // Header
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `tbrp_retur_penjualan_header` (
                `id_retur`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `no_retur`              VARCHAR(40)  NOT NULL,
                `tipe_retur`           ENUM('biasa','replace','service','konsinyasi') NOT NULL DEFAULT 'biasa',
                `id_spr`                INT UNSIGNED NOT NULL,
                `no_spr`               VARCHAR(30)  NOT NULL,
                `tanggal_retur`        DATE         NOT NULL,
                `kd_customer`          VARCHAR(30)  DEFAULT NULL,
                `nama_customer`        VARCHAR(200) DEFAULT NULL,
                `alamat`               VARCHAR(300) DEFAULT NULL,
                `nama_sales`           VARCHAR(150) DEFAULT NULL,
                `catatan_logistik`     TEXT         DEFAULT NULL,
                `status_retur`         ENUM('draft','menunggu_verifikasi','retur_menunggu_kadepub','retur_menunggu_mngacc','retur_menunggu_mngsc','retur_menunggu_mngse','retur_menunggu_kadepsc','retur_menunggu_dirop','retur_menunggu_dirut','menunggu_collection','menunggu_kasir','selesai','ditolak')
                                       NOT NULL DEFAULT 'menunggu_verifikasi',
                -- Admin Retur
                `admretur_by_retur` VARCHAR(150) DEFAULT NULL,
                `admretur_at_retur` DATETIME     DEFAULT NULL,
                `catatan_admretur`  TEXT         DEFAULT NULL,
                -- Kadep UB
                `kadepub_by_retur`     VARCHAR(150) DEFAULT NULL,
                `kadepub_at_retur`     DATETIME     DEFAULT NULL,
                `catatan_kadepub_retur` TEXT        DEFAULT NULL,
                -- Manager Account
                `mngacc_by_retur`      VARCHAR(150) DEFAULT NULL,
                `mngacc_at_retur`      DATETIME     DEFAULT NULL,
                `catatan_mngacc_retur` TEXT         DEFAULT NULL,
                -- Manager SC
                `mngsc_by_retur`      VARCHAR(150) DEFAULT NULL,
                `mngsc_at_retur`      DATETIME     DEFAULT NULL,
                `catatan_mngsc_retur` TEXT         DEFAULT NULL,
                -- Manager SE
                `mngse_by_retur`       VARCHAR(150) DEFAULT NULL,
                `mngse_at_retur`       DATETIME     DEFAULT NULL,
                `catatan_mngse_retur`  TEXT         DEFAULT NULL,
                -- Kadep SC
                `kadepsc_by_retur`     VARCHAR(150) DEFAULT NULL,
                `kadepsc_at_retur`     DATETIME     DEFAULT NULL,
                `catatan_kadepsc_retur` TEXT        DEFAULT NULL,
                -- Direktur Operasional
                `dirop_by_retur`       VARCHAR(150) DEFAULT NULL,
                `dirop_at_retur`       DATETIME     DEFAULT NULL,
                `catatan_dirop_retur`  TEXT         DEFAULT NULL,
                -- Direktur Utama
                `dirut_by_retur`       VARCHAR(150) DEFAULT NULL,
                `dirut_at_retur`       DATETIME     DEFAULT NULL,
                `catatan_dirut_retur`  TEXT         DEFAULT NULL,
                -- Collection
                `collection_by`        VARCHAR(150) DEFAULT NULL,
                `collection_at`        DATETIME     DEFAULT NULL,
                `catatan_collection`   TEXT         DEFAULT NULL,
                `no_faktur_potong`     VARCHAR(500) DEFAULT NULL,
                -- Kasir
                `kasir_by`             VARCHAR(150) DEFAULT NULL,
                `kasir_at`             DATETIME     DEFAULT NULL,
                `catatan_kasir`        TEXT         DEFAULT NULL,
                -- Audit
                `create_by_retur`      VARCHAR(150) DEFAULT NULL,
                `create_at_retur`      DATETIME     DEFAULT CURRENT_TIMESTAMP,
                `update_by_retur`      VARCHAR(150) DEFAULT NULL,
                `update_at_retur`      DATETIME     DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id_retur`),
                UNIQUE KEY `uq_no_retur` (`no_retur`),
                KEY `idx_id_spr_retur` (`id_spr`),
                KEY `idx_status_retur` (`status_retur`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");

        // Detail
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `tbrp_retur_penjualan_detail` (
                `id_retur_detail`  INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_retur`         INT UNSIGNED NOT NULL,
                `id_spr_detail`    INT UNSIGNED DEFAULT NULL,
                `no_urut`          TINYINT UNSIGNED NOT NULL DEFAULT 1,
                `nama_barang`      VARCHAR(250) DEFAULT NULL,
                `satuan`           VARCHAR(50)  DEFAULT NULL,
                `no_faktur`        VARCHAR(80)  DEFAULT NULL,
                `no_batch`         VARCHAR(80)  DEFAULT NULL,
                `expired_date`     DATE         DEFAULT NULL,
                `qty_retur`        DECIMAL(12,3) NOT NULL DEFAULT 0,
                `harga_satuan`     DECIMAL(15,2) NOT NULL DEFAULT 0,
                PRIMARY KEY (`id_retur_detail`),
                KEY `idx_id_retur` (`id_retur`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");
    }

    private function _ensureActivityLogTable()
    {
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `tbrp_activity_log` (
                `id_log`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `no_referensi`    VARCHAR(50)  NOT NULL,
                `tipe_referensi`  ENUM('spr','retur') NOT NULL,
                `aksi`            VARCHAR(50)  NOT NULL,
                `status_awal`     VARCHAR(50)  DEFAULT NULL,
                `status_akhir`    VARCHAR(50)  DEFAULT NULL,
                `catatan`         TEXT         DEFAULT NULL,
                `user_by`         VARCHAR(150) NOT NULL,
                `created_at`      DATETIME     DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id_log`),
                KEY `idx_no_referensi` (`no_referensi`),
                KEY `idx_tipe_referensi` (`tipe_referensi`),
                KEY `idx_aksi` (`aksi`),
                KEY `idx_user_by` (`user_by`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");
    }

    /** Generate nomor Retur Penjualan: RP, RPR, RPS, atau RPK berdasarkan tipe retur. */
    public function generate_no_retur($tipe = 'biasa')
    {
        $prefix_code = 'RP';
        if ($tipe === 'replace') {
            $prefix_code = 'RPR';
        } elseif ($tipe === 'service') {
            $prefix_code = 'RPS';
        } elseif ($tipe === 'konsinyasi') {
            $prefix_code = 'RPK';
        }
        
        $prefix = $prefix_code . '/' . date('dmy') . '/';
        $row = $this->db
            ->like('no_retur', $prefix, 'after')
            ->order_by('no_retur', 'DESC')
            ->limit(1)
            ->get('tbrp_retur_penjualan_header')
            ->row();

        if ($row) {
            $last = (int) substr($row->no_retur, -4);
            return $prefix . str_pad($last + 1, 4, '0', STR_PAD_LEFT);
        }
        return $prefix . '0001';
    }

    // ================================================================
    // RETUR PENJUALAN — CRUD
    // Alur: ADMLPB buat → Admin Retur verifikasi → Collection → Kasir selesai
    // ================================================================

    /** Simpan header Retur Penjualan */
    public function save_retur_penjualan(array $data)
    {
        $this->db->insert('tbrp_retur_penjualan_header', $data);
        return $this->db->insert_id();
    }

    /** Simpan detail Retur Penjualan */
    public function save_retur_penjualan_detail(array $rows)
    {
        if (empty($rows)) return;
        $this->db->insert_batch('tbrp_retur_penjualan_detail', $rows);
    }

    /**
     * Memindahkan barang retur konsinyasi dari saldo titipan kios ke gudang konsinyasi.
     * Saldo kios bersumber dari settlement karena gudang titipan menggunakan stok virtual.
     */
    public function process_consignment_return($noRetur, $targetWarehouseId, array $items)
    {
        $sourceWarehouse = $this->db
            ->select('id_gudang')
            ->like('nama_gudang', 'Titipan di Kios')
            ->limit(1)
            ->get('tb_gudang')
            ->row_array();
        $sourceWarehouseId = (int)($sourceWarehouse['id_gudang'] ?? 14);

        $duplicate = $this->db
            ->where('ref_no', $noRetur)
            ->where('ref_type', 'RETUR_KONSINYASI_MASUK_GUDANG')
            ->count_all_results('tberp_stock_ledger');
        if ($duplicate > 0) {
            return ['success' => false, 'message' => 'Mutasi stok retur konsinyasi sudah pernah diproses.'];
        }

        foreach ($items as $item) {
            $kdBarang = trim((string)($item['kd_barang'] ?? ''));
            $noFaktur = trim((string)($item['no_faktur'] ?? ''));
            $noLot = trim((string)($item['no_batch'] ?? ''));
            $expiredDate = !empty($item['expired_date']) ? $item['expired_date'] : null;
            $qtyRetur = (float)($item['qty_retur'] ?? 0);

            if ($kdBarang === '' || $noFaktur === '' || $qtyRetur <= 0) {
                return ['success' => false, 'message' => 'Kode barang, nomor faktur, dan qty retur konsinyasi wajib diisi.'];
            }

            $this->db->from('tb_konsinyasi_settlement');
            $this->db->where('kd_barang', $kdBarang);
            $this->db->where_in('status', ['DI_KIOS', 'PENDING']);
            $this->db->where('qty_net >', 0);
            $this->db->group_start()
                ->where('no_faktur', $noFaktur)
                ->or_like('no_faktur', $noFaktur . '-', 'after')
                ->group_end();
            if ($noLot !== '') {
                $this->db->where('no_lot', $noLot);
            }
            $settlements = $this->db
                ->order_by('id_settlement', 'ASC')
                ->get()
                ->result_array();

            $available = 0.0;
            foreach ($settlements as $settlement) {
                $available += (float)$settlement['qty_net'];
            }
            if ($available + 0.0001 < $qtyRetur) {
                return [
                    'success' => false,
                    'message' => 'Qty titipan kios tidak mencukupi untuk ' . $kdBarang . ' lot ' . ($noLot ?: '-') . '. Tersedia: ' . $available . '.'
                ];
            }

            $remaining = $qtyRetur;
            foreach ($settlements as $settlement) {
                if ($remaining <= 0.0001) {
                    break;
                }
                $currentQty = (float)$settlement['qty_net'];
                $allocated = min($currentQty, $remaining);
                $newQty = round($currentQty - $allocated, 3);
                $newReturned = round((float)$settlement['qty_retur'] + $allocated, 3);
                $sellingPrice = (float)$settlement['hrg_jual'];
                $oldNote = trim((string)($settlement['catatan'] ?? ''));
                $returnNote = 'Retur konsinyasi ' . $noRetur . ': ' . $allocated . ' ' . ($settlement['satuan'] ?: 'PCS');

                $this->db->where('id_settlement', (int)$settlement['id_settlement'])->update('tb_konsinyasi_settlement', [
                    'qty_retur'     => $newReturned,
                    'qty_net'       => $newQty,
                    'subtotal_jual' => round($newQty * $sellingPrice, 2),
                    'status'        => $newQty > 0 ? $settlement['status'] : 'CANCELLED',
                    'catatan'       => $oldNote === '' ? $returnNote : $oldNote . ' | ' . $returnNote,
                ]);
                $remaining = round($remaining - $allocated, 3);
            }

            // Kurangi batch gudang titipan bila implementasi stok fisiknya tersedia.
            $sourceBatch = $this->db
                ->where('kd_barang', $kdBarang)
                ->where('gudang_id', (string)$sourceWarehouseId)
                ->where('no_lot', $noLot)
                ->get('tberp_stock_batch')
                ->row_array();
            if ($sourceBatch) {
                $sourceAvailable = (float)$sourceBatch['qty_on_hand'] - (float)$sourceBatch['qty_reserved'];
                if ($sourceAvailable + 0.0001 < $qtyRetur) {
                    return ['success' => false, 'message' => 'Batch fisik Titipan di Kios tidak mencukupi untuk ' . $kdBarang . '.'];
                }
                $this->db->where('id', (int)$sourceBatch['id'])->set('qty_on_hand', 'qty_on_hand - ' . $qtyRetur, false)->update('tberp_stock_batch');
            }

            $targetBatch = $this->db
                ->where('kd_barang', $kdBarang)
                ->where('gudang_id', (string)$targetWarehouseId)
                ->where('no_lot', $noLot)
                ->get('tberp_stock_batch')
                ->row_array();
            if ($targetBatch) {
                $this->db->where('id', (int)$targetBatch['id'])
                    ->set('qty_on_hand', 'qty_on_hand + ' . $qtyRetur, false)
                    ->set('update_at', date('Y-m-d H:i:s'))
                    ->update('tberp_stock_batch');
            } else {
                $this->db->insert('tberp_stock_batch', [
                    'kd_barang'    => $kdBarang,
                    'gudang_id'    => (string)$targetWarehouseId,
                    'no_lot'       => $noLot,
                    'expired_date' => $expiredDate,
                    'qty_on_hand'  => $qtyRetur,
                    'qty_reserved' => 0,
                    'created_at'   => date('Y-m-d H:i:s'),
                    'update_at'    => date('Y-m-d H:i:s'),
                ]);
            }

            $ledgerBase = [
                'kd_barang'    => $kdBarang,
                'no_lot'       => $noLot,
                'expired_date' => $expiredDate,
                'qty'          => $qtyRetur,
                'ref_no'       => $noRetur,
                'created_at'   => date('Y-m-d H:i:s'),
            ];
            $this->db->insert('tberp_stock_ledger', array_merge($ledgerBase, [
                'gudang_id' => (string)$sourceWarehouseId,
                'tipe'      => 'ADJOUT',
                'ref_type'  => 'RETUR_KONSINYASI_KELUAR_KIOS',
            ]));
            $this->db->insert('tberp_stock_ledger', array_merge($ledgerBase, [
                'gudang_id' => (string)$targetWarehouseId,
                'tipe'      => 'RJUAL',
                'ref_type'  => 'RETUR_KONSINYASI_MASUK_GUDANG',
            ]));
        }

        return ['success' => true];
    }

    /** Ambil semua Retur Penjualan dengan filter */
    public function get_all_retur_penjualan($filter = [])
    {
        $this->db->select('
            r.*,
            c.nama_customer AS nama_customer_master,
            c.alamat_kios   AS alamat_master,
            (SELECT SUM(d.qty_retur * d.harga_satuan)
             FROM tbrp_retur_penjualan_detail d
             WHERE d.id_retur = r.id_retur) AS total_nilai
        ');
        $this->db->from('tbrp_retur_penjualan_header r');
        $this->db->join('tb_customer c', 'c.kd_customer = r.kd_customer', 'left');

        if (!empty($filter['status'])) {
            if ($filter['status'] === 'collection_active') {
                $this->db->group_start();
                $this->db->where('r.status_retur', 'menunggu_collection');
                $this->db->or_group_start();
                $this->db->where('r.status_retur', 'selesai');
                $this->db->where('r.tipe_retur', 'biasa');
                $this->db->where('r.sisa_saldo_retur >', 0);
                $this->db->group_end();
                $this->db->group_end();
            } else {
                if (is_array($filter['status'])) {
                    $this->db->where_in('r.status_retur', $filter['status']);
                } else {
                    $this->db->where('r.status_retur', $filter['status']);
                }
            }
        }
        if (!empty($filter['date1'])) $this->db->where('r.tanggal_retur >=', $filter['date1']);
        if (!empty($filter['date2'])) $this->db->where('r.tanggal_retur <=', $filter['date2']);
        if (!empty($filter['id_spr'])) $this->db->where('r.id_spr', (int)$filter['id_spr']);

        $this->db->order_by('r.tanggal_retur', 'DESC');
        $this->db->order_by('r.id_retur', 'DESC');
        return $this->db->get()->result_array();
    }

    /** Ambil 1 Retur Penjualan by id */
    public function get_retur_penjualan($id_retur)
    {
        $this->db->select('r.*, c.nama_customer AS nama_customer_master, c.alamat_kios AS alamat_master, s.no_spr, s.is_jagung');
        $this->db->from('tbrp_retur_penjualan_header r');
        $this->db->join('tb_customer c', 'c.kd_customer = r.kd_customer', 'left');
        $this->db->join('tbrp_spr_header s', 's.id_spr = r.id_spr', 'left');
        $this->db->where('r.id_retur', (int)$id_retur);
        return $this->db->get()->row_array();
    }

    /** Ambil detail Retur Penjualan */
    public function get_retur_penjualan_detail($id_retur)
    {
        return $this->db
            ->where('id_retur', (int)$id_retur)
            ->order_by('no_urut', 'ASC')
            ->get('tbrp_retur_penjualan_detail')
            ->result_array();
    }

    /** Ambil retur lain yang saldonya > 0 untuk customer tertentu */
    public function get_available_returns_for_customer($kd_customer, $exclude_id_retur = null)
    {
        $this->db->where('kd_customer', $kd_customer)
                 ->where('sisa_saldo_retur >', 0)
                 ->where_in('status_retur', ['menunggu_collection', 'selesai']);
        
        if ($exclude_id_retur !== null) {
            $this->db->where('id_retur !=', (int)$exclude_id_retur);
        }
        
        return $this->db->order_by('tanggal_retur', 'ASC')
                        ->get('tbrp_retur_penjualan_header')
                        ->result_array();
    }

    /** Update status Retur Penjualan */
    public function update_retur_penjualan_status($id_retur, $status, array $extra = [])
    {
        $data = array_merge(['status_retur' => $status], $extra);
        $this->db->where('id_retur', (int)$id_retur);
        $this->db->update('tbrp_retur_penjualan_header', $data);
        return $this->db->affected_rows() > 0;
    }

    /** Update detail baris (Admin Retur koreksi qty/harga) */
    public function update_retur_penjualan_detail_row($id_retur_detail, array $data)
    {
        $this->db->where('id_retur_detail', (int)$id_retur_detail);
        $this->db->update('tbrp_retur_penjualan_detail', $data);
    }

    /** Cek apakah SPR sudah punya Retur Penjualan */
    public function get_retur_by_spr($id_spr)
    {
        return $this->db
            ->where('id_spr', (int)$id_spr)
            ->get('tbrp_retur_penjualan_header')
            ->row_array();
    }

    /** Pastikan tabel pengajuan adjustment retur SPR tersedia */
    public function ensure_spr_adjustment_table()
    {
        if ($this->db->table_exists('tbrp_spr_adjustment_request')) {
            return;
        }
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `tbrp_spr_adjustment_request` (
                `id_request` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `no_request` VARCHAR(40) NOT NULL,
                `id_spr` INT UNSIGNED NOT NULL,
                `no_spr` VARCHAR(40) NOT NULL,
                `status` ENUM('PENDING','APPROVED','REJECTED','USED') NOT NULL DEFAULT 'PENDING',
                `alasan` TEXT NOT NULL,
                `items_json` LONGTEXT NOT NULL,
                `requested_by` VARCHAR(150) NOT NULL,
                `requested_username` VARCHAR(100) NOT NULL,
                `requested_at` DATETIME NOT NULL,
                `approved_by` VARCHAR(150) DEFAULT NULL,
                `approved_username` VARCHAR(100) DEFAULT NULL,
                `approved_at` DATETIME DEFAULT NULL,
                `approval_note` TEXT DEFAULT NULL,
                `id_retur` INT UNSIGNED DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
                KEY `idx_spr` (`id_spr`),
                KEY `idx_status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    public function generate_no_adj_request()
    {
        $this->ensure_spr_adjustment_table();
        $prefix = 'ADJ-RET-' . date('dmy') . '-';
        $last = $this->db->like('no_request', $prefix, 'after')
            ->order_by('id_request', 'DESC')->limit(1)
            ->get('tbrp_spr_adjustment_request')->row_array();
        $next = 1;
        if ($last && !empty($last['no_request'])) {
            $next = (int)substr($last['no_request'], -4) + 1;
        }
        return $prefix . str_pad((string)$next, 4, '0', STR_PAD_LEFT);
    }

    public function get_latest_spr_adjustment($id_spr)
    {
        $this->ensure_spr_adjustment_table();
        return $this->db
            ->where('id_spr', (int)$id_spr)
            ->order_by('id_request', 'DESC')
            ->limit(1)
            ->get('tbrp_spr_adjustment_request')
            ->row_array();
    }

    public function get_spr_adjustment_by_id($id_request)
    {
        $this->ensure_spr_adjustment_table();
        return $this->db
            ->where('id_request', (int)$id_request)
            ->get('tbrp_spr_adjustment_request')
            ->row_array();
    }

    public function create_spr_adjustment_request(array $data)
    {
        $this->ensure_spr_adjustment_table();
        $this->db->insert('tbrp_spr_adjustment_request', $data);
        return $this->db->insert_id();
    }

    public function update_spr_adjustment_status($id_request, array $data)
    {
        $this->ensure_spr_adjustment_table();
        return $this->db
            ->where('id_request', (int)$id_request)
            ->update('tbrp_spr_adjustment_request', $data);
    }


    /**
     * Get history of SPR approvals and rejections processed by a specific user or role.
     */
    public function get_approval_history($username_or_name, $role, $filter = [])
    {
        if ($role === 'collection' || $role === 'kasir') {
            $this->db->select('
                r.id_retur AS id_spr,
                r.no_retur AS no_spr,
                r.tanggal_retur AS tanggal,
                r.nama_customer,
                r.nama_sales,
                r.status_retur AS status,
                r.catatan_collection,
                r.catatan_kasir,
                c.nama_customer AS nama_customer_master,
                c.alamat_kios   AS alamat_master,
                (SELECT COUNT(*) FROM tbrp_retur_penjualan_detail d WHERE d.id_retur = r.id_retur) AS jumlah_item
            ');
            $this->db->from('tbrp_retur_penjualan_header r');
            $this->db->join('tb_customer c', 'c.kd_customer = r.kd_customer', 'left');

            if ($role === 'collection') {
                $this->db->where('r.collection_by', $username_or_name);
            } else {
                $this->db->where('r.kasir_by', $username_or_name);
            }

            if (!empty($filter['date1']))       $this->db->where('r.tanggal_retur >=', $filter['date1']);
            if (!empty($filter['date2']))       $this->db->where('r.tanggal_retur <=', $filter['date2']);
            if (!empty($filter['status']))      $this->db->where('r.status_retur', $filter['status']);

            $this->db->order_by('r.tanggal_retur', 'DESC');
            $this->db->order_by('r.id_retur',  'DESC');

            return $this->db->get()->result_array();
        }

        $this->db->select('
            h.*,
            c.nama_customer AS nama_customer_master,
            c.alamat_kios   AS alamat_master,
            (SELECT COUNT(*) FROM tbrp_spr_detail d WHERE d.id_spr = h.id_spr) AS jumlah_item
        ');
        $this->db->from('tbrp_spr_header h');
        $this->db->join('tb_customer c', 'c.kd_customer = h.kd_customer', 'left');

        if ($role === 'admin') {
            // Admin sees all history (SPRs that are not draft/diajukan, meaning processed at least once)
            $this->db->where_in('h.status', ['diverifikasi_koor', 'dicek_admretur', 'disetujui_kadep', 'selesai', 'ditolak']);
        } else {
            $this->db->group_start();
            $this->db->where('h.mngsc_by', $username_or_name);
            $this->db->or_where('h.admretur_by', $username_or_name);
            $this->db->or_where('h.kadep_sc_by', $username_or_name);
            $this->db->or_where('h.logistik_by', $username_or_name);
            $this->db->group_end();
        }

        if (!empty($filter['date1']))       $this->db->where('h.tanggal >=', $filter['date1']);
        if (!empty($filter['date2']))       $this->db->where('h.tanggal <=', $filter['date2']);
        if (!empty($filter['status']))      $this->db->where('h.status', $filter['status']);

        $this->db->order_by('h.tanggal', 'DESC');
        $this->db->order_by('h.id_spr',  'DESC');

        return $this->db->get()->result_array();
    }

    public function record_log($no_ref, $tipe_ref, $aksi, $status_awal, $status_akhir, $catatan = null, $user_by = null)
    {
        if (empty($user_by)) {
            $user = $this->session->userdata('user') ?: $this->session->userdata('nama');
            if (is_array($user)) {
                $user_by = $user['nama'] ?? $user['username'] ?? 'System';
            } else {
                $user_by = is_string($user) ? $user : 'System';
            }
        }
        
        $log_data = [
            'no_referensi'   => $no_ref,
            'tipe_referensi' => $tipe_ref,
            'aksi'           => $aksi,
            'status_awal'    => $status_awal,
            'status_akhir'   => $status_akhir,
            'catatan'        => $catatan,
            'user_by'        => $user_by,
            'created_at'     => date('Y-m-d H:i:s'),
        ];
        
        $this->db->insert('tbrp_activity_log', $log_data);
    }

    public function get_activity_logs()
    {
        return $this->db
            ->order_by('created_at', 'DESC')
            ->order_by('id_log', 'DESC')
            ->get('tbrp_activity_log')
            ->result_array();
    }

    public function get_retur_approval_history($username_or_name, $role, $filter = [])
    {
        $this->db->select('
            r.*,
            r.id_retur AS id_spr,
            r.no_retur AS no_spr,
            r.tanggal_retur AS tanggal,
            r.status_retur AS status,
            c.nama_customer AS nama_customer_master,
            c.alamat_kios   AS alamat_master,
            (SELECT COUNT(*) FROM tbrp_retur_penjualan_detail d WHERE d.id_retur = r.id_retur) AS jumlah_item
        ');
        $this->db->from('tbrp_retur_penjualan_header r');
        $this->db->join('tb_customer c', 'c.kd_customer = r.kd_customer', 'left');

        if ($role === 'admin') {
            $this->db->where_in('r.status_retur', [
                'menunggu_verifikasi', 'retur_menunggu_kadepub', 'retur_menunggu_mngacc', 'retur_menunggu_mngsc',
                'retur_menunggu_mngse', 'retur_menunggu_kadepsc', 'retur_menunggu_dirop',
                'retur_menunggu_dirut', 'menunggu_collection', 'menunggu_kasir', 'selesai', 'ditolak'
            ]);
        } else {
            $this->db->group_start();
            if ($role === 'admretur') {
                $this->db->where('r.admretur_by_retur', $username_or_name);
            } elseif ($role === 'mngacc') {
                $this->db->where('r.mngacc_by_retur', $username_or_name);
            } elseif ($role === 'mngsc') {
                $this->db->where('r.mngsc_by_retur', $username_or_name);
            } elseif ($role === 'kadepub') {
                $this->db->where('r.kadepub_by_retur', $username_or_name);
            } elseif ($role === 'mngse') {
                $this->db->where('r.mngse_by_retur', $username_or_name);
            } elseif ($role === 'kadep_sc') {
                $this->db->where('r.kadepsc_by_retur', $username_or_name);
            } elseif ($role === 'dirop') {
                $this->db->where('r.dirop_by_retur', $username_or_name);
            } elseif ($role === 'dirut') {
                $this->db->where('r.dirut_by_retur', $username_or_name);
            } elseif ($role === 'collection') {
                $this->db->where('r.collection_by', $username_or_name);
            } elseif ($role === 'kasir') {
                $this->db->where('r.kasir_by', $username_or_name);
            } else {
                $this->db->where('r.create_by_retur', $username_or_name);
            }
            $this->db->group_end();
        }

        if (!empty($filter['date1']))       $this->db->where('r.tanggal_retur >=', $filter['date1']);
        if (!empty($filter['date2']))       $this->db->where('r.tanggal_retur <=', $filter['date2']);
        if (!empty($filter['status']))      $this->db->where('r.status_retur', $filter['status']);

        $this->db->order_by('r.tanggal_retur', 'DESC');
        $this->db->order_by('r.id_retur',  'DESC');

        return $this->db->get()->result_array();
    }

    // ================================================================
    // SETTING APPROVAL DINAMIS RETUR PENJUALAN
    // ================================================================

    public function ensure_approval_setting_table()
    {
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `tb_retur_approval_setting` (
                `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `role_key`   VARCHAR(50)  NOT NULL,
                `user_id`    INT UNSIGNED NOT NULL,
                `username`   VARCHAR(100) NOT NULL,
                `nama_user`  VARCHAR(150) NOT NULL,
                `created_by` VARCHAR(100) DEFAULT NULL,
                `created_at` DATETIME     DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_role_user` (`role_key`, `user_id`),
                KEY `idx_role_key` (`role_key`),
                KEY `idx_user_id` (`user_id`),
                KEY `idx_username` (`username`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");
    }

    /**
     * Daftar seluruh tahap/peran approval Retur Penjualan yang dapat dikonfigurasi.
     */
    public function get_approval_role_definitions()
    {
        return [
            // Tahap 1: Alur SPR (Surat Perintah Retur)
            'sc' => [
                'group'       => 'Alur SPR (Surat Perintah Retur)',
                'step'        => '1',
                'label'       => 'SC / Sales Counter (Pembuat SPR)',
                'description' => 'Membuat dan mengajukan SPR baru.',
                'default'     => 'Jobdesk: SC, SALES COUNTER, MT SALES COUNTER',
            ],
            'koor_sc' => [
                'group'       => 'Alur SPR (Surat Perintah Retur)',
                'step'        => '2',
                'label'       => 'Manager / Koordinator SC',
                'description' => 'Verifikasi awal SPR yang diajukan oleh SC.',
                'default'     => 'Jobdesk: MANAGERSC, MNGSC, MANAGER SC, MANAGER SALES COUNTER',
            ],
            'kadepub' => [
                'group'       => 'Alur SPR (Surat Perintah Retur)',
                'step'        => '2B',
                'label'       => 'Kadep Unit Bisnis (Benih / Jagung)',
                'description' => 'Verifikasi khusus SPR produk unit bisnis (jagung/benih).',
                'default'     => 'Jobdesk: KADEPUB, KEPALA UNIT BISNIS, MT ABM SEED JATIM TIMUR',
            ],
            'admpnj' => [
                'group'       => 'Alur SPR (Surat Perintah Retur)',
                'step'        => '3',
                'label'       => 'Admin Penjualan',
                'description' => 'Pengecekan SPR setelah diverifikasi Manager SC.',
                'default'     => 'Jobdesk: ADMPNJ, ADMIN PENJUALAN / Username: quri (Quri Arifatma Sari)',
            ],
            'kadep_sc' => [
                'group'       => 'Alur SPR (Surat Perintah Retur)',
                'step'        => '4',
                'label'       => 'Kadep Keuangan & Sales / Kadep SC',
                'description' => 'Approval final SPR sebelum diteruskan ke Logistik / Admin LPB.',
                'default'     => 'Jobdesk: KADEPSC, KADEPKS, MT KADEP KEUANGAN & SALES, KADEPUB',
            ],
            'logistik' => [
                'group'       => 'Alur SPR (Surat Perintah Retur)',
                'step'        => '5',
                'label'       => 'Logistik / Gudang',
                'description' => 'Cetak & proses SPR yang sudah disetujui Kadep.',
                'default'     => 'Jobdesk: LOGISTIC, LOGISTIK, MT KADEP LOGISTIK, ADMIN GUDANG / Username: sprlog, kurniawan',
            ],

            // Tahap 2: Alur Dokumen Retur Fisik & Keuangan
            'admlpb' => [
                'group'       => 'Alur Dokumen Retur & Keuangan',
                'step'        => '6',
                'label'       => 'Admin LPB (Pembuat Dokumen Retur)',
                'description' => 'Membuat dan submit dokumen retur barang masuk fisik dari SPR.',
                'default'     => 'Jobdesk: ADMLPB, ADMINLOGLPB, ADMIN LPB & GUDANG BENIH / Username: admlpb, yunika',
            ],
            'admretur' => [
                'group'       => 'Alur Dokumen Retur & Keuangan',
                'step'        => '7',
                'label'       => 'Admin Retur (Verifikasi Retur)',
                'description' => 'Verifikasi dokumen retur yang disubmit oleh Admin LPB.',
                'default'     => 'Jobdesk: ADMRETUR, ADMIN PRICELIST & RETUR PENJUALAN',
            ],
            'mngacc' => [
                'group'       => 'Alur Dokumen Retur & Keuangan',
                'step'        => '8',
                'label'       => 'Manager Accounting & Tax / Keuangan',
                'description' => 'Approval dokumen retur di tahap keuangan/accounting.',
                'default'     => 'Jobdesk: MANAGERACC, MT MANAGER ACCOUNTING & TAX, MT MANAGER KEUANGAN, MANAGERTC',
            ],
            'mngse' => [
                'group'       => 'Alur Dokumen Retur & Keuangan',
                'step'        => '9',
                'label'       => 'Manager Sales Executive',
                'description' => 'Approval dokumen retur di tahap Manager SE.',
                'default'     => 'Jobdesk: MANAGERSE, MANAGER SALES EXECUTIVE',
            ],
            'dirop' => [
                'group'       => 'Alur Dokumen Retur & Keuangan',
                'step'        => '10',
                'label'       => 'Direktur',
                'description' => 'Approval final dokumen retur. Cukup satu direktur yang menyetujui agar proses approval selesai.',
                'default'     => 'Jobdesk: DIREKTUROP, MT DIREKTUR OPERASIONAL / Username: direktur1, direktur2, direktur3',
            ],
            'dirut' => [
                'group'       => 'Alur Dokumen Retur & Keuangan',
                'step'        => '11 (alur lama)',
                'label'       => 'Direktur Utama (kompatibilitas data lama)',
                'description' => 'Kompatibilitas untuk retur lama yang masih menunggu status Direktur Utama; alur baru cukup satu approval direktur.',
                'default'     => 'Jobdesk: DIREKTURUTAMA, DIREKSI, DIREKTUR, DIREKTUR UTAMA / Username: direktur1, direktur2, direktur3',
            ],
            'collection' => [
                'group'       => 'Alur Dokumen Retur & Keuangan',
                'step'        => '12',
                'label'       => 'Team Collection',
                'description' => 'Proses potong piutang / penanganan collection atas retur.',
                'default'     => 'Jobdesk: COLLECTION, KOLEKTOR, TEAM COLLECTION, MT TEAM COLLECTION',
            ],
            'kasir' => [
                'group'       => 'Alur Dokumen Retur & Keuangan',
                'step'        => '13',
                'label'       => 'Kasir',
                'description' => 'Proses pembayaran / penyelesaian kasir atas retur.',
                'default'     => 'Jobdesk: KASIR',
            ],
        ];
    }

    /**
     * Ambil seluruh setting approval per role_key (di-cache per request).
     * Return: ['koor_sc' => [ ['user_id' => 1, 'username' => '...', 'nama_user' => '...'], ... ], ...]
     */
    public function get_approval_settings_map($forceRefresh = false)
    {
        if (!$forceRefresh && $this->approvalSettingsCache !== null) {
            return $this->approvalSettingsCache;
        }

        $this->ensure_approval_setting_table();
        $rows = $this->db->order_by('id', 'ASC')->get('tb_retur_approval_setting')->result_array();
        $map  = [];
        foreach ($rows as $row) {
            $key = strtolower(trim((string)($row['role_key'] ?? '')));
            if ($key === '') continue;
            $map[$key][] = $row;
        }

        $this->approvalSettingsCache = $map;
        return $map;
    }

    /**
     * Cek apakah user terdaftar pada salah satu role approval dinamis.
     */
    public function user_has_any_approval_setting($userId, $username)
    {
        $map = $this->get_approval_settings_map();
        $userId = (int)$userId;
        $username = strtolower(trim((string)$username));

        foreach ($map as $entries) {
            foreach ($entries as $entry) {
                if ($userId > 0 && (int)$entry['user_id'] === $userId) {
                    return true;
                }
                if ($username !== '' && strtolower(trim((string)$entry['username'])) === $username) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Ambil daftar seluruh user aktif di tb_users untuk dropdown setting approval.
     */
    public function get_active_users_for_approval()
    {
        if (!$this->db->table_exists('tb_users')) {
            return [];
        }
        return $this->db
            ->select('id, username, nama_lngkp, departement, bagian, level')
            ->where('status', 1)
            ->order_by('nama_lngkp', 'ASC')
            ->get('tb_users')
            ->result_array();
    }

    /**
     * Simpan konfigurasi approval dinamis (transaksional).
     * $roleUsersMap: ['koor_sc' => [12, 15], 'admpnj' => [41], ...]
     */
    public function save_approval_settings(array $roleUsersMap, $savedBy = 'ADMIN')
    {
        $this->ensure_approval_setting_table();
        $validRoles = array_keys($this->get_approval_role_definitions());

        // Kumpulkan semua user_id yang dipilih
        $allUserIds = [];
        foreach ($roleUsersMap as $roleKey => $ids) {
            if (!in_array($roleKey, $validRoles, true) || !is_array($ids)) {
                continue;
            }
            foreach ($ids as $uid) {
                $uid = (int)$uid;
                if ($uid > 0) {
                    $allUserIds[$uid] = $uid;
                }
            }
        }

        $userMap = [];
        if (!empty($allUserIds)) {
            $users = $this->db
                ->select('id, username, nama_lngkp')
                ->where_in('id', array_values($allUserIds))
                ->get('tb_users')
                ->result_array();
            foreach ($users as $u) {
                $userMap[(int)$u['id']] = $u;
            }
        }

        $this->db->trans_start();
        $this->db->empty_table('tb_retur_approval_setting');

        $now = date('Y-m-d H:i:s');
        foreach ($validRoles as $roleKey) {
            $ids = $roleUsersMap[$roleKey] ?? [];
            if (!is_array($ids)) continue;
            $seen = [];
            foreach ($ids as $uid) {
                $uid = (int)$uid;
                if ($uid <= 0 || isset($seen[$uid]) || !isset($userMap[$uid])) {
                    continue;
                }
                $seen[$uid] = true;
                $u = $userMap[$uid];
                $this->db->insert('tb_retur_approval_setting', [
                    'role_key'   => $roleKey,
                    'user_id'    => $uid,
                    'username'   => $u['username'],
                    'nama_user'  => $u['nama_lngkp'] ?: $u['username'],
                    'created_by' => $savedBy,
                    'created_at' => $now,
                ]);
            }
        }

        $this->db->trans_complete();
        $this->approvalSettingsCache = null;

        return $this->db->trans_status();
    }
}
