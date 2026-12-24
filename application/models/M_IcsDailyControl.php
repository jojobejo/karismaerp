<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Model M_IcsDailyControl
 * Mengelola sesi rekonsiliasi Stock Qty vs Qty Transaksi (rentang jam kerja) vs Stock Fisik Gudang,
 * sinkronisasi transaksi ERP (Masuk/LPB, Keluar/DO, Retur, Mutasi), input manual,
 * validasi klop/selisih, approval supervisor, dan log audit.
 */
class M_IcsDailyControl extends CI_Model
{
    const MODE_H_MINUS_1 = 'H_MINUS_1';
    const MODE_SAME_DAY = 'SAME_DAY';

    const KAT_BENIH = 'BENIH';
    const KAT_OBAT_TANPA_LOT = 'OBAT_TANPA_LOT';
    const KAT_OBAT_DENGAN_LOT = 'OBAT_DENGAN_LOT';

    private static $schemaChecked = false;

    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
    }

    /**
     * Menyediakan nama dan satuan barang untuk skema lama maupun master tbpo_barang.
     * Agregasi memastikan satu kode tidak menggandakan jumlah stok atau transaksi.
     */
    private function get_master_barang_source()
    {
        if ($this->db->table_exists('tb_master_barang')) {
            return '(SELECT kode_barang, MIN(nm_barang) AS nm_barang, MIN(satuan) AS satuan'
                . ' FROM tb_master_barang GROUP BY kode_barang)';
        }
        if ($this->db->table_exists('tbpo_barang')) {
            return '(SELECT kode_barang, MIN(nama_barang) AS nm_barang, MIN(satuan) AS satuan'
                . ' FROM tbpo_barang GROUP BY kode_barang)';
        }
        return '(SELECT NULL AS kode_barang, NULL AS nm_barang, NULL AS satuan WHERE 1 = 0)';
    }

    /**
     * Menormalkan nilai kategori_logistik dari Master Barang.
     */
    public function normalize_kategori_logistik($value)
    {
        $val = strtoupper(trim((string) $value));
        if (in_array($val, [self::KAT_BENIH, self::KAT_OBAT_TANPA_LOT, self::KAT_OBAT_DENGAN_LOT], true)) {
            return $val;
        }
        return '';
    }

    /**
     * Mengembalikan true jika kategori barang mengabaikan perbedaan No. Lot (hanya mengelompokkan per Expired Date sama).
     * - BENIH & OBAT_DENGAN_LOT : hitung qty per Expired Date + No. Lot (return false)
     * - OBAT_TANPA_LOT          : hitung qty per Expired Date sama, abaikan No. Lot berbeda (return true)
     */
    public function is_ignore_lot_category($kategori_logistik)
    {
        return $this->normalize_kategori_logistik($kategori_logistik) === self::KAT_OBAT_TANPA_LOT;
    }

    /**
     * Mengambil peta kode_barang (uppercase) => kategori_logistik dari tabel tbpo_barang.
     */
    public function get_kategori_logistik_map()
    {
        $map = [];
        if (!$this->db->table_exists('tbpo_barang') || !$this->db->field_exists('kategori_logistik', 'tbpo_barang')) {
            return $map;
        }

        $rows = $this->db
            ->select('kode_barang, kategori_logistik')
            ->from('tbpo_barang')
            ->where('kategori_logistik IS NOT NULL', null, false)
            ->where("kategori_logistik != ''", null, false)
            ->get()
            ->result_array();

        foreach ($rows as $row) {
            $kd = strtoupper(trim((string) ($row['kode_barang'] ?? '')));
            $kat = $this->normalize_kategori_logistik($row['kategori_logistik'] ?? '');
            if ($kd !== '' && $kat !== '') {
                $map[$kd] = $kat;
            }
        }

        return $map;
    }

    /**
     * Memeriksa apakah sesi OPEN memiliki baris stock yang belum tersinkron kategori_logistik-nya
     * dengan data terbaru pada tbpo_barang.
     */
    public function session_needs_kategori_sync($session_id)
    {
        if (!$this->db->table_exists('tb_ics_daily_stock') || !$this->db->field_exists('kategori_logistik', 'tb_ics_daily_stock')) {
            return false;
        }
        $unsetCount = (int) $this->db
            ->from('tb_ics_daily_stock')
            ->where('session_id', (int) $session_id)
            ->group_start()
                ->where('kategori_logistik', '')
                ->or_where('kategori_logistik IS NULL', null, false)
            ->group_end()
            ->count_all_results();

        return $unsetCount > 0;
    }

    /**
     * Menormalkan nilai mode compare ICS (selalu menggunakan SAME_DAY / Real-Time Hari Ini dengan jam setting).
     */
    public function normalize_compare_mode($mode = null)
    {
        return self::MODE_SAME_DAY;
    }

    /**
     * Menentukan tanggal sumber transaksi ERP (selalu tanggal yang sama / real-time hari ini).
     */
    public function resolve_source_date($tanggal, $compare_mode = self::MODE_SAME_DAY)
    {
        return $this->normalize_date_ymd($tanggal) ?: date('Y-m-d');
    }

    /**
     * Mengembalikan rentang jam transaksi efektif [jam_mulai, jam_selesai] sesuai setting jam sesi.
     */
    public function get_effective_time_window(array $session)
    {
        $start = !empty($session['jam_mulai']) ? $session['jam_mulai'] : '07:00:00';
        $end = !empty($session['jam_selesai']) ? $session['jam_selesai'] : '16:00:00';
        return [$start, $end];
    }

    /**
     * Memastikan seluruh tabel dan kolom modul ICS Daily Control tersedia di database.
     */
    public function ensure_schema()
    {
        if (self::$schemaChecked) {
            return;
        }
        self::$schemaChecked = true;

        if (!$this->db->table_exists('tb_ics_daily_setting')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `tb_ics_daily_setting` (
                    `setting_key` VARCHAR(60) NOT NULL,
                    `setting_value` VARCHAR(100) NOT NULL,
                    `updated_by` VARCHAR(100) NULL DEFAULT NULL,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`setting_key`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        // Pastikan setting default compare_mode tersedia
        $hasModeSetting = $this->db
            ->get_where('tb_ics_daily_setting', ['setting_key' => 'compare_mode'])
            ->row_array();
        if (!$hasModeSetting) {
            $this->db->insert('tb_ics_daily_setting', [
                'setting_key' => 'compare_mode',
                'setting_value' => self::MODE_H_MINUS_1,
                'updated_by' => 'system',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }

        if (!$this->db->table_exists('tb_ics_daily_session')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `tb_ics_daily_session` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `tanggal` DATE NOT NULL,
                    `gudang_id` INT(11) NOT NULL,
                    `nama_gudang` VARCHAR(100) NULL DEFAULT NULL,
                    `compare_mode` ENUM('H_MINUS_1','SAME_DAY') NOT NULL DEFAULT 'H_MINUS_1',
                    `source_tanggal` DATE NULL DEFAULT NULL,
                    `jam_mulai` TIME NOT NULL DEFAULT '08:00:00',
                    `jam_selesai` TIME NOT NULL DEFAULT '16:00:00',
                    `status` ENUM('OPEN','CLOSED') NOT NULL DEFAULT 'OPEN',
                    `catatan_closing` TEXT NULL DEFAULT NULL,
                    `closed_by` VARCHAR(100) NULL DEFAULT NULL,
                    `closed_at` DATETIME NULL DEFAULT NULL,
                    `created_by` VARCHAR(100) NULL DEFAULT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uq_ics_daily_session` (`tanggal`, `gudang_id`, `compare_mode`),
                    KEY `idx_ics_daily_tanggal` (`tanggal`),
                    KEY `idx_ics_daily_gudang` (`gudang_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        } else {
            if (!$this->db->field_exists('compare_mode', 'tb_ics_daily_session')) {
                $this->db->query("ALTER TABLE `tb_ics_daily_session` ADD COLUMN `compare_mode` ENUM('H_MINUS_1','SAME_DAY') NOT NULL DEFAULT 'H_MINUS_1' AFTER `nama_gudang`");
            }
            if (!$this->db->field_exists('source_tanggal', 'tb_ics_daily_session')) {
                $this->db->query("ALTER TABLE `tb_ics_daily_session` ADD COLUMN `source_tanggal` DATE NULL DEFAULT NULL AFTER `compare_mode`");
            }
            if (!$this->db->field_exists('jam_mulai', 'tb_ics_daily_session')) {
                $this->db->query("ALTER TABLE `tb_ics_daily_session` ADD COLUMN `jam_mulai` TIME NOT NULL DEFAULT '08:00:00' AFTER `source_tanggal`");
            }
            if (!$this->db->field_exists('jam_selesai', 'tb_ics_daily_session')) {
                $this->db->query("ALTER TABLE `tb_ics_daily_session` ADD COLUMN `jam_selesai` TIME NOT NULL DEFAULT '16:00:00' AFTER `jam_mulai`");
            }

            // Pastikan unique key sesi sudah menyertakan compare_mode
            $indexes = $this->db->query("SHOW INDEX FROM `tb_ics_daily_session` WHERE Key_name = 'uq_ics_daily_session'")->result_array();
            $hasCompareModeInUq = false;
            foreach ($indexes as $idxRow) {
                if (($idxRow['Column_name'] ?? '') === 'compare_mode') {
                    $hasCompareModeInUq = true;
                    break;
                }
            }
            if (!$hasCompareModeInUq) {
                if (!empty($indexes)) {
                    $this->db->query("ALTER TABLE `tb_ics_daily_session` DROP INDEX `uq_ics_daily_session`, ADD UNIQUE KEY `uq_ics_daily_session` (`tanggal`, `gudang_id`, `compare_mode`)");
                } else {
                    $this->db->query("ALTER TABLE `tb_ics_daily_session` ADD UNIQUE KEY `uq_ics_daily_session` (`tanggal`, `gudang_id`, `compare_mode`)");
                }
            }
        }

        if (!$this->db->table_exists('tb_ics_daily_item')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `tb_ics_daily_item` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `session_id` INT(11) NOT NULL,
                    `source_type` ENUM('SYSTEM','MANUAL') NOT NULL DEFAULT 'SYSTEM',
                    `jenis_transaksi` ENUM('MASUK','KELUAR','RETUR_BELI','RETUR_JUAL','MUTASI_MASUK','MUTASI_KELUAR') NOT NULL,
                    `source_table` VARCHAR(60) NULL DEFAULT NULL,
                    `source_id` VARCHAR(60) NULL DEFAULT NULL,
                    `no_referensi` VARCHAR(100) NOT NULL,
                    `waktu_transaksi` DATETIME NULL DEFAULT NULL,
                    `kd_barang` VARCHAR(100) NOT NULL,
                    `nama_barang` VARCHAR(255) NOT NULL,
                    `satuan` VARCHAR(50) NULL DEFAULT NULL,
                    `no_lot` VARCHAR(100) NULL DEFAULT NULL,
                    `expired_date` DATE NULL DEFAULT NULL,
                    `qty_sistem` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                    `qty_fisik` DECIMAL(18,2) NULL DEFAULT NULL,
                    `selisih` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                    `status_cek` ENUM('BELUM_DICEK','KLOP','SELISIH') NOT NULL DEFAULT 'BELUM_DICEK',
                    `catatan` TEXT NULL DEFAULT NULL,
                    `checked_by` VARCHAR(100) NULL DEFAULT NULL,
                    `checked_at` DATETIME NULL DEFAULT NULL,
                    `supervisor_status` ENUM('NONE','PENDING','APPROVED') NOT NULL DEFAULT 'NONE',
                    `supervisor_note` TEXT NULL DEFAULT NULL,
                    `approved_by` VARCHAR(100) NULL DEFAULT NULL,
                    `approved_at` DATETIME NULL DEFAULT NULL,
                    `created_by` VARCHAR(100) NULL DEFAULT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_ics_daily_item_session` (`session_id`),
                    KEY `idx_ics_daily_item_source` (`session_id`, `source_table`, `source_id`, `jenis_transaksi`),
                    KEY `idx_ics_daily_item_status` (`status_cek`),
                    KEY `idx_ics_daily_item_barang` (`kd_barang`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        } elseif (!$this->db->field_exists('waktu_transaksi', 'tb_ics_daily_item')) {
            $this->db->query("ALTER TABLE `tb_ics_daily_item` ADD COLUMN `waktu_transaksi` DATETIME NULL DEFAULT NULL AFTER `no_referensi`");
        }

        if (!$this->db->table_exists('tb_ics_daily_stock')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `tb_ics_daily_stock` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `session_id` INT(11) NOT NULL,
                    `item_key` VARCHAR(220) NOT NULL,
                    `kd_barang` VARCHAR(100) NOT NULL,
                    `nama_barang` VARCHAR(255) NOT NULL,
                    `satuan` VARCHAR(50) NULL DEFAULT NULL,
                    `kategori_logistik` VARCHAR(30) NULL DEFAULT '' COMMENT 'BENIH / OBAT_TANPA_LOT / OBAT_DENGAN_LOT',
                    `no_lot` VARCHAR(100) NULL DEFAULT NULL,
                    `expired_date` DATE NULL DEFAULT NULL,
                    `qty_stock` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                    `qty_masuk` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                    `qty_keluar` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                    `qty_transaksi` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                    `qty_target_fisik` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                    `qty_fisik` DECIMAL(18,2) NULL DEFAULT NULL,
                    `selisih` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                    `trx_count` INT(11) NOT NULL DEFAULT 0,
                    `status_cek` ENUM('BELUM_DICEK','KLOP','SELISIH') NOT NULL DEFAULT 'BELUM_DICEK',
                    `catatan` TEXT NULL DEFAULT NULL,
                    `checked_by` VARCHAR(100) NULL DEFAULT NULL,
                    `checked_at` DATETIME NULL DEFAULT NULL,
                    `supervisor_status` ENUM('NONE','PENDING','APPROVED') NOT NULL DEFAULT 'NONE',
                    `supervisor_note` TEXT NULL DEFAULT NULL,
                    `approved_by` VARCHAR(100) NULL DEFAULT NULL,
                    `approved_at` DATETIME NULL DEFAULT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uq_ics_daily_stock_key` (`session_id`, `item_key`),
                    KEY `idx_ics_daily_stock_session` (`session_id`),
                    KEY `idx_ics_daily_stock_barang` (`kd_barang`),
                    KEY `idx_ics_daily_stock_status` (`status_cek`),
                    KEY `idx_ics_daily_stock_katlog` (`kategori_logistik`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        } elseif (!$this->db->field_exists('kategori_logistik', 'tb_ics_daily_stock')) {
            $this->db->query("ALTER TABLE `tb_ics_daily_stock` ADD COLUMN `kategori_logistik` VARCHAR(30) NULL DEFAULT '' COMMENT 'BENIH / OBAT_TANPA_LOT / OBAT_DENGAN_LOT' AFTER `satuan`");
        }

        // Pastikan kolom kategori_logistik juga tersedia di tbpo_barang
        if ($this->db->table_exists('tbpo_barang') && !$this->db->field_exists('kategori_logistik', 'tbpo_barang')) {
            @$this->db->query("ALTER TABLE `tbpo_barang` ADD COLUMN `kategori_logistik` VARCHAR(30) NULL DEFAULT '' COMMENT 'BENIH / OBAT_TANPA_LOT / OBAT_DENGAN_LOT' AFTER `notepo`");
        }

        if (!$this->db->table_exists('tb_ics_daily_log')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `tb_ics_daily_log` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `session_id` INT(11) NOT NULL,
                    `item_id` INT(11) NULL DEFAULT NULL,
                    `action` VARCHAR(50) NOT NULL,
                    `description` TEXT NULL DEFAULT NULL,
                    `actor` VARCHAR(100) NULL DEFAULT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_ics_daily_log_session` (`session_id`),
                    KEY `idx_ics_daily_log_item` (`item_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }
    }

    /**
     * Mengambil daftar gudang aktif dari master gudang.
     */
    public function get_gudang_list()
    {
        if (!$this->db->table_exists('tb_gudang')) {
            return [];
        }

        return $this->db
            ->select('id_gudang, nama_gudang, tipe')
            ->from('tb_gudang')
            ->where('is_active', 1)
            ->order_by('nama_gudang', 'ASC')
            ->get()
            ->result_array();
    }

    /**
     * Mengambil informasi gudang berdasarkan ID.
     */
    public function get_gudang_by_id($gudang_id)
    {
        if (!$this->db->table_exists('tb_gudang')) {
            return null;
        }

        return $this->db
            ->select('id_gudang, nama_gudang, tipe')
            ->from('tb_gudang')
            ->where('id_gudang', (int) $gudang_id)
            ->get()
            ->row_array();
    }

    /**
     * Mengambil sesi berdasarkan ID.
     */
    public function get_session_by_id($session_id)
    {
        return $this->db
            ->get_where('tb_ics_daily_session', ['id' => (int) $session_id])
            ->row_array();
    }

    /**
     * Mengambil mode compare aktif dari tabel pengaturan global.
     */
    public function get_active_compare_mode()
    {
        $this->ensure_schema();
        $row = $this->db
            ->get_where('tb_ics_daily_setting', ['setting_key' => 'compare_mode'])
            ->row_array();

        return $this->normalize_compare_mode($row['setting_value'] ?? self::MODE_H_MINUS_1);
    }

    /**
     * Mengubah mode compare aktif pada tabel pengaturan global (switch sistem dev/client).
     */
    public function set_active_compare_mode($mode, $actor)
    {
        $this->ensure_schema();
        $normalized = $this->normalize_compare_mode($mode);
        $now = date('Y-m-d H:i:s');

        $existing = $this->db
            ->get_where('tb_ics_daily_setting', ['setting_key' => 'compare_mode'])
            ->row_array();

        if ($existing) {
            $this->db->where('setting_key', 'compare_mode')->update('tb_ics_daily_setting', [
                'setting_value' => $normalized,
                'updated_by' => $actor,
                'updated_at' => $now,
            ]);
        } else {
            $this->db->insert('tb_ics_daily_setting', [
                'setting_key' => 'compare_mode',
                'setting_value' => $normalized,
                'updated_by' => $actor,
                'updated_at' => $now,
            ]);
        }

        $label = $normalized === self::MODE_H_MINUS_1
            ? 'Mode Compare H-1 (Transaksi 1 hari sebelumnya jam 08:00 - 16:00)'
            : 'Mode Compare Hari Ini (Jam transaksi dapat disetting)';

        return [
            'status' => true,
            'compare_mode' => $normalized,
            'message' => "Sistem compare dialihkan ke {$label}.",
        ];
    }

    /**
     * Mengambil atau membuat sesi harian baru berdasarkan tanggal, gudang, dan mode compare.
     * - Mode H_MINUS_1 : sumber transaksi 1 hari sebelumnya, jam baku 08:00:00 - 16:00:00
     * - Mode SAME_DAY  : sumber transaksi hari yang sama, jam default 07:00:00 - 16:00:00 (dapat disetting)
     */
    public function get_or_create_session($tanggal, $gudang_id, $actor, $compare_mode = null)
    {
        $this->ensure_schema();

        $tanggal = $this->normalize_date_ymd($tanggal) ?: date('Y-m-d');
        $gudang_id = (int) $gudang_id;
        $mode = ($compare_mode === null || $compare_mode === '')
            ? $this->get_active_compare_mode()
            : $this->normalize_compare_mode($compare_mode);
        $sourceTanggal = $this->resolve_source_date($tanggal, $mode);

        $existing = $this->db
            ->get_where('tb_ics_daily_session', [
                'tanggal' => $tanggal,
                'gudang_id' => $gudang_id,
                'compare_mode' => $mode,
            ])
            ->row_array();

        if ($existing) {
            if ((int) $existing['id'] <= 0) {
                log_message('error', 'ICS Daily Control: ID sesi tidak valid; pulihkan PRIMARY KEY dan AUTO_INCREMENT.');
                return null;
            }
            if (empty($existing['source_tanggal'])) {
                $this->db->where('id', (int) $existing['id'])->update('tb_ics_daily_session', [
                    'source_tanggal' => $sourceTanggal,
                ]);
                $existing['source_tanggal'] = $sourceTanggal;
            }
            return $existing;
        }

        if ($gudang_id === 0) {
            $nama_gudang = 'All Gudang';
        } else {
            $gudang = $this->get_gudang_by_id($gudang_id);
            $nama_gudang = $gudang ? $gudang['nama_gudang'] : ('Gudang #' . $gudang_id);
        }

        $jamMulaiDefault = ($mode === self::MODE_H_MINUS_1) ? '08:00:00' : '07:00:00';
        $jamSelesaiDefault = '16:00:00';

        $insert = [
            'tanggal' => $tanggal,
            'gudang_id' => $gudang_id,
            'nama_gudang' => $nama_gudang,
            'compare_mode' => $mode,
            'source_tanggal' => $sourceTanggal,
            'jam_mulai' => $jamMulaiDefault,
            'jam_selesai' => $jamSelesaiDefault,
            'status' => 'OPEN',
            'created_by' => $actor,
            'created_at' => date('Y-m-d H:i:s'),
        ];

        if (!$this->db->insert('tb_ics_daily_session', $insert)) {
            log_message('error', 'ICS Daily Control: gagal menyimpan sesi harian.');
            return null;
        }
        $session_id = (int) $this->db->insert_id();
        if ($session_id <= 0) {
            log_message('error', 'ICS Daily Control: insert sesi tidak menghasilkan ID positif.');
            return null;
        }

        $modeText = $mode === self::MODE_H_MINUS_1 ? 'H-1' : 'Hari Ini';
        $this->add_log(
            $session_id,
            null,
            'CREATE_SESSION',
            "Membuat sesi ICS Daily Control [{$modeText}] tanggal {$tanggal} (sumber transaksi {$sourceTanggal}, jam " . substr($jamMulaiDefault, 0, 5) . " - " . substr($jamSelesaiDefault, 0, 5) . ") untuk {$nama_gudang}.",
            $actor
        );

        return $this->get_session_by_id($session_id);
    }

    /**
     * Mengubah pengaturan rentang waktu transaksi (jam mulai & jam selesai) pada sesi aktif,
     * lalu menghitung ulang kolom Qty Transaksi dan Target Fisik.
     * Hanya berlaku untuk mode SAME_DAY; mode H_MINUS_1 memakai jam baku 08:00 - 16:00.
     */
    public function update_session_time_window($session_id, $jam_mulai, $jam_selesai, $actor)
    {
        $session = $this->get_session_by_id($session_id);
        if (!$session) {
            return ['status' => false, 'message' => 'Sesi tidak ditemukan.'];
        }
        if ($session['status'] === 'CLOSED') {
            return ['status' => false, 'message' => 'Sesi sudah CLOSED, pengaturan jam tidak dapat diubah.'];
        }

        $mode = $this->normalize_compare_mode($session['compare_mode'] ?? self::MODE_H_MINUS_1);
        if ($mode === self::MODE_H_MINUS_1) {
            return [
                'status' => false,
                'message' => 'Mode Compare H-1 menggunakan rentang jam baku 08:00 - 16:00. Switch ke mode Hari Ini jika ingin mengubah rentang jam.',
            ];
        }

        $start = $this->normalize_time_his($jam_mulai);
        $end = $this->normalize_time_his($jam_selesai);
        if (!$start || !$end) {
            return ['status' => false, 'message' => 'Format jam tidak valid (gunakan HH:MM).'];
        }
        if ($start > $end) {
            return ['status' => false, 'message' => 'Jam mulai tidak boleh lebih besar dari jam selesai.'];
        }

        $this->db->where('id', (int) $session_id)->update('tb_ics_daily_session', [
            'jam_mulai' => $start,
            'jam_selesai' => $end,
        ]);

        $this->rebuild_stock_summary((int) $session_id);

        $this->add_log(
            (int) $session_id,
            null,
            'SET_TIME_WINDOW',
            "Mengubah rentang jam transaksi menjadi " . substr($start, 0, 5) . " - " . substr($end, 0, 5) . ".",
            $actor
        );

        return [
            'status' => true,
            'message' => "Aturan waktu diperbarui ke " . substr($start, 0, 5) . " - " . substr($end, 0, 5) . " dan stok transaksi dihitung ulang.",
        ];
    }

    /**
     * Menarik transaksi harian dari modul ERP ke dalam tb_ics_daily_item (tanpa duplikasi)
     * menggunakan source_tanggal sesi (H-1 pada mode H_MINUS_1 atau tanggal sesi pada mode SAME_DAY),
     * lalu membangun ulang ringkasan Stock Qty vs Qty Transaksi.
     */
    public function sync_system_transactions($session_id, $tanggal, $gudang_id, $actor)
    {
        $session_id = (int) $session_id;
        $gudang_id = (int) $gudang_id;
        $tanggal = $this->normalize_date_ymd($tanggal);

        if (!$tanggal || $session_id <= 0) {
            return ['inserted' => 0, 'skipped' => 0];
        }

        $session = $this->get_session_by_id($session_id);
        if (!$session || $session['status'] === 'CLOSED') {
            return ['inserted' => 0, 'skipped' => 0, 'locked' => true];
        }

        $compareMode = $this->normalize_compare_mode($session['compare_mode'] ?? self::MODE_H_MINUS_1);
        $sourceTanggal = !empty($session['source_tanggal'])
            ? $this->normalize_date_ymd($session['source_tanggal'])
            : $this->resolve_source_date($tanggal, $compareMode);

        $candidates = [];
        $masterSource = $this->get_master_barang_source();

        // 1. Barang Masuk (LPB) berdasarkan sourceTanggal
        if ($this->db->table_exists('tb_lpb') && $this->db->table_exists('tb_lpb_detail')) {
            $whereGudangLpb = $gudang_id > 0 ? "AND l.gudang_id = ?" : "";
            $sqlLpb = "
                SELECT
                    d.id_detail_lpb AS source_id,
                    COALESCE(NULLIF(l.nomor_lpb, ''), NULLIF(l.nosj, ''), CONCAT('LPB-', l.id_lpb)) AS no_referensi,
                    COALESCE(d.input_at, l.input_at) AS waktu_transaksi,
                    d.kd_barang,
                    COALESCE(NULLIF(mb.nm_barang, ''), d.kd_barang) AS nama_barang,
                    mb.satuan,
                    d.no_lot,
                    d.expired_date,
                    d.qty_diterima AS qty_sistem
                FROM tb_lpb l
                INNER JOIN tb_lpb_detail d ON d.id_lpb = l.id_lpb
                LEFT JOIN {$masterSource} mb ON mb.kode_barang = d.kd_barang
                WHERE l.status_lpb = 1
                  {$whereGudangLpb}
                  AND (l.tgl_sj = ? OR DATE(l.input_at) = ?)
            ";
            $paramsLpb = $gudang_id > 0 ? [$gudang_id, $sourceTanggal, $sourceTanggal] : [$sourceTanggal, $sourceTanggal];
            $rows = $this->db->query($sqlLpb, $paramsLpb)->result_array();
            foreach ($rows as $r) {
                $candidates[] = [
                    'jenis_transaksi' => 'MASUK',
                    'source_table' => 'tb_lpb_detail',
                    'source_id' => (string) $r['source_id'],
                    'no_referensi' => (string) $r['no_referensi'],
                    'waktu_transaksi' => $this->normalize_datetime_ymdhis($r['waktu_transaksi'], $sourceTanggal),
                    'kd_barang' => (string) $r['kd_barang'],
                    'nama_barang' => (string) $r['nama_barang'],
                    'satuan' => $r['satuan'] ?: null,
                    'no_lot' => $r['no_lot'] ?: null,
                    'expired_date' => $this->normalize_date_ymd($r['expired_date']),
                    'qty_sistem' => (float) $r['qty_sistem'],
                ];
            }
        }

        // 2. Barang Keluar (Delivery Order) berdasarkan sourceTanggal
        if ($this->db->table_exists('tb_do') && $this->db->table_exists('tb_detail_do')) {
            $sqlDo = "
                SELECT
                    d.id AS source_id,
                    CONCAT(h.kd_do, IF(d.kd_faktur != '', CONCAT(' / ', d.kd_faktur), '')) AS no_referensi,
                    COALESCE(d.create_at, h.tgl_create) AS waktu_transaksi,
                    d.kd_barang,
                    COALESCE(NULLIF(d.nama_barang, ''), NULLIF(mb.nm_barang, ''), d.kd_barang) AS nama_barang,
                    COALESCE(NULLIF(d.satuan, ''), mb.satuan) AS satuan,
                    d.no_lot,
                    d.tgl_exp AS expired_date,
                    d.qty AS qty_sistem
                FROM tb_do h
                INNER JOIN tb_detail_do d ON d.kd_do = h.kd_do
                LEFT JOIN {$masterSource} mb ON mb.kode_barang = d.kd_barang
                WHERE h.tgl_pengiriman = ?
            ";
            $rows = $this->db->query($sqlDo, [$sourceTanggal])->result_array();
            foreach ($rows as $r) {
                $candidates[] = [
                    'jenis_transaksi' => 'KELUAR',
                    'source_table' => 'tb_detail_do',
                    'source_id' => (string) $r['source_id'],
                    'no_referensi' => (string) $r['no_referensi'],
                    'waktu_transaksi' => $this->normalize_datetime_ymdhis($r['waktu_transaksi'], $sourceTanggal),
                    'kd_barang' => (string) $r['kd_barang'],
                    'nama_barang' => (string) $r['nama_barang'],
                    'satuan' => $r['satuan'] ?: null,
                    'no_lot' => $r['no_lot'] ?: null,
                    'expired_date' => $this->normalize_date_ymd($r['expired_date']),
                    'qty_sistem' => (float) $r['qty_sistem'],
                ];
            }
        }

        // 3. Retur Pembelian (Barang Keluar ke Supplier) berdasarkan sourceTanggal
        if ($this->db->table_exists('tb_retur_pembelian') && $this->db->table_exists('tb_retur_pembelian_detail')) {
            $whereGudangRb = $gudang_id > 0 ? "AND CAST(h.gudang_id AS UNSIGNED) = ?" : "";
            $sqlReturBeli = "
                SELECT
                    d.id_detail_retur_pembelian AS source_id,
                    h.no_retur_pembelian AS no_referensi,
                    COALESCE(h.created_at, d.created_at) AS waktu_transaksi,
                    d.kd_barang,
                    COALESCE(NULLIF(mb.nm_barang, ''), d.kd_barang) AS nama_barang,
                    mb.satuan,
                    d.no_lot,
                    d.expired_date,
                    d.qty_retur AS qty_sistem
                FROM tb_retur_pembelian h
                INNER JOIN tb_retur_pembelian_detail d ON d.id_retur_pembelian = h.id_retur_pembelian
                LEFT JOIN {$masterSource} mb ON mb.kode_barang = d.kd_barang
                WHERE h.tanggal_retur = ?
                  {$whereGudangRb}
                  AND h.status != 'DRAFT'
            ";
            $paramsRb = $gudang_id > 0 ? [$sourceTanggal, $gudang_id] : [$sourceTanggal];
            $rows = $this->db->query($sqlReturBeli, $paramsRb)->result_array();
            foreach ($rows as $r) {
                $candidates[] = [
                    'jenis_transaksi' => 'RETUR_BELI',
                    'source_table' => 'tb_retur_pembelian_detail',
                    'source_id' => (string) $r['source_id'],
                    'no_referensi' => (string) $r['no_referensi'],
                    'waktu_transaksi' => $this->normalize_datetime_ymdhis($r['waktu_transaksi'], $sourceTanggal),
                    'kd_barang' => (string) $r['kd_barang'],
                    'nama_barang' => (string) $r['nama_barang'],
                    'satuan' => $r['satuan'] ?: null,
                    'no_lot' => $r['no_lot'] ?: null,
                    'expired_date' => $this->normalize_date_ymd($r['expired_date']),
                    'qty_sistem' => (float) $r['qty_sistem'],
                ];
            }
        }

        // 4. Retur Penjualan (Barang Masuk dari Customer) berdasarkan sourceTanggal
        if ($this->db->table_exists('tbrp_retur_penjualan_header') && $this->db->table_exists('tbrp_retur_penjualan_detail')) {
            $whereGudangRj = $gudang_id > 0 ? "AND h.gudang_id = ?" : "";
            $sqlReturJual = "
                SELECT
                    d.id_retur_detail AS source_id,
                    h.no_retur AS no_referensi,
                    h.create_at_retur AS waktu_transaksi,
                    COALESCE(d.kd_barang, '') AS kd_barang,
                    COALESCE(NULLIF(d.nama_barang, ''), NULLIF(mb.nm_barang, ''), d.kd_barang) AS nama_barang,
                    COALESCE(NULLIF(d.satuan, ''), mb.satuan) AS satuan,
                    d.no_batch AS no_lot,
                    d.expired_date,
                    d.qty_retur AS qty_sistem
                FROM tbrp_retur_penjualan_header h
                INNER JOIN tbrp_retur_penjualan_detail d ON d.id_retur = h.id_retur
                LEFT JOIN {$masterSource} mb ON mb.kode_barang = d.kd_barang
                WHERE h.tanggal_retur = ?
                  {$whereGudangRj}
                  AND h.status_retur != 'ditolak'
            ";
            $paramsRj = $gudang_id > 0 ? [$sourceTanggal, $gudang_id] : [$sourceTanggal];
            $rows = $this->db->query($sqlReturJual, $paramsRj)->result_array();
            foreach ($rows as $r) {
                $candidates[] = [
                    'jenis_transaksi' => 'RETUR_JUAL',
                    'source_table' => 'tbrp_retur_penjualan_detail',
                    'source_id' => (string) $r['source_id'],
                    'no_referensi' => (string) $r['no_referensi'],
                    'waktu_transaksi' => $this->normalize_datetime_ymdhis($r['waktu_transaksi'], $sourceTanggal),
                    'kd_barang' => (string) $r['kd_barang'],
                    'nama_barang' => (string) $r['nama_barang'],
                    'satuan' => $r['satuan'] ?: null,
                    'no_lot' => $r['no_lot'] ?: null,
                    'expired_date' => $this->normalize_date_ymd($r['expired_date']),
                    'qty_sistem' => (float) $r['qty_sistem'],
                ];
            }
        }

        // Catatan: Mutasi antar gudang tidak diikutkan dalam perhitungan Qty Transaksi harian ICS.

        // Ambil kunci deduplikasi yang sudah ada pada sesi ini
        $existingRows = $this->db
            ->select('id, source_table, source_id, jenis_transaksi, waktu_transaksi')
            ->from('tb_ics_daily_item')
            ->where('session_id', $session_id)
            ->where('source_type', 'SYSTEM')
            ->get()
            ->result_array();

        $existingMap = [];
        foreach ($existingRows as $ex) {
            $k = $ex['source_table'] . '|' . $ex['source_id'] . '|' . $ex['jenis_transaksi'];
            $existingMap[$k] = $ex;
        }

        $inserted = 0;
        $skipped = 0;
        $now = date('Y-m-d H:i:s');

        foreach ($candidates as $item) {
            $key = $item['source_table'] . '|' . $item['source_id'] . '|' . $item['jenis_transaksi'];
            if (isset($existingMap[$key])) {
                // Isi waktu_transaksi bila data lama masih null
                if (empty($existingMap[$key]['waktu_transaksi']) && !empty($item['waktu_transaksi'])) {
                    $this->db->where('id', (int) $existingMap[$key]['id'])
                        ->update('tb_ics_daily_item', ['waktu_transaksi' => $item['waktu_transaksi']]);
                }
                $skipped++;
                continue;
            }

            $existingMap[$key] = true;
            $this->db->insert('tb_ics_daily_item', [
                'session_id' => $session_id,
                'source_type' => 'SYSTEM',
                'jenis_transaksi' => $item['jenis_transaksi'],
                'source_table' => $item['source_table'],
                'source_id' => $item['source_id'],
                'no_referensi' => $item['no_referensi'],
                'waktu_transaksi' => $item['waktu_transaksi'],
                'kd_barang' => $item['kd_barang'],
                'nama_barang' => $item['nama_barang'],
                'satuan' => $item['satuan'],
                'no_lot' => $item['no_lot'],
                'expired_date' => $item['expired_date'],
                'qty_sistem' => round((float) $item['qty_sistem'], 2),
                'qty_fisik' => null,
                'selisih' => 0.00,
                'status_cek' => 'BELUM_DICEK',
                'supervisor_status' => 'NONE',
                'created_by' => $actor,
                'created_at' => $now,
            ]);
            $inserted++;
        }

        // Bangun ulang ringkasan Stock Qty + Qty Transaksi dalam rentang jam kerja
        $this->rebuild_stock_summary($session_id);

        if ($inserted > 0) {
            $modeLabel = $compareMode === self::MODE_H_MINUS_1 ? 'H-1' : 'Hari Ini';
            $this->add_log(
                $session_id,
                null,
                'SYNC_ERP',
                "Menarik {$inserted} transaksi baru dari ERP [{$modeLabel}, tgl sumber {$sourceTanggal}] (dilewati {$skipped} yang sudah ada) dan memperbarui Stock Qty.",
                $actor
            );
        }

        return ['inserted' => $inserted, 'skipped' => $skipped, 'source_tanggal' => $sourceTanggal];
    }

    /**
     * Membangun / memperbarui ringkasan keseluruhan Stock Qty gudang dan Qty Transaksi
     * berdasarkan rentang waktu efektif sesi ke tabel tb_ics_daily_stock.
     */
    public function rebuild_stock_summary($session_id)
    {
        $session = $this->get_session_by_id($session_id);
        if (!$session || $session['status'] === 'CLOSED') {
            return;
        }

        $gudang_id = (int) $session['gudang_id'];
        list($jamMulai, $jamSelesai) = $this->get_effective_time_window($session);
        $kategoriMap = $this->get_kategori_logistik_map();

        $aggregated = [];

        // 1. Tarik keseluruhan Stock Qty gudang dari tberp_stock_batch (atau semua gudang bila gudang_id = 0)
        if ($this->db->table_exists('tberp_stock_batch')) {
            $masterSource = $this->get_master_barang_source();
            $whereGudangBatch = $gudang_id > 0 ? "WHERE CAST(b.gudang_id AS UNSIGNED) = ?" : "";
            $hasTbpoBarang = $this->db->table_exists('tbpo_barang');
            $joinTbpo = $hasTbpoBarang
                ? "LEFT JOIN (SELECT kode_barang, MIN(nama_barang) AS nama_barang, MIN(satuan) AS satuan FROM tbpo_barang GROUP BY kode_barang) pb ON pb.kode_barang = b.kd_barang"
                : "";
            $selectNama = $hasTbpoBarang
                ? "COALESCE(NULLIF(mb.nm_barang, ''), NULLIF(pb.nama_barang, ''), b.kd_barang) AS nama_barang"
                : "COALESCE(NULLIF(mb.nm_barang, ''), b.kd_barang) AS nama_barang";
            $selectSatuan = $hasTbpoBarang
                ? "COALESCE(NULLIF(mb.satuan, ''), NULLIF(pb.satuan, '')) AS satuan"
                : "mb.satuan";
            $sqlBatch = "
                SELECT
                    b.kd_barang,
                    {$selectNama},
                    {$selectSatuan},
                    b.no_lot,
                    b.expired_date,
                    SUM(COALESCE(b.qty_on_hand, 0)) AS qty_stock
                FROM tberp_stock_batch b
                LEFT JOIN {$masterSource} mb ON mb.kode_barang = b.kd_barang
                {$joinTbpo}
                {$whereGudangBatch}
                GROUP BY b.kd_barang, b.no_lot, b.expired_date
            ";
            $batchRows = $gudang_id > 0
                ? $this->db->query($sqlBatch, [$gudang_id])->result_array()
                : $this->db->query($sqlBatch)->result_array();
            foreach ($batchRows as $br) {
                $kdUpper = strtoupper(trim((string) $br['kd_barang']));
                $katLog = $kategoriMap[$kdUpper] ?? '';
                $ignoreLot = $this->is_ignore_lot_category($katLog);
                $key = $this->build_item_key($br['kd_barang'], $br['no_lot'], $br['expired_date'], $katLog);
                if (!isset($aggregated[$key])) {
                    $aggregated[$key] = [
                        'item_key' => $key,
                        'kd_barang' => (string) $br['kd_barang'],
                        'nama_barang' => (string) $br['nama_barang'],
                        'satuan' => $br['satuan'] ?: null,
                        'kategori_logistik' => $katLog,
                        'no_lot' => $ignoreLot ? null : (trim((string) ($br['no_lot'] ?? '')) ?: null),
                        'expired_date' => $this->normalize_date_ymd($br['expired_date']),
                        'qty_stock' => round((float) $br['qty_stock'], 2),
                        'qty_masuk' => 0.00,
                        'qty_keluar' => 0.00,
                        'trx_count' => 0,
                    ];
                } else {
                    $aggregated[$key]['qty_stock'] = round($aggregated[$key]['qty_stock'] + (float) $br['qty_stock'], 2);
                }
            }
        }

        // 2. Hitung akumulasi transaksi masuk & keluar dalam rentang jam sesi (tanpa mutasi)
        $trxRows = $this->db
            ->from('tb_ics_daily_item')
            ->where('session_id', (int) $session_id)
            ->where_not_in('jenis_transaksi', ['MUTASI_MASUK', 'MUTASI_KELUAR'])
            ->group_start()
                ->where('waktu_transaksi IS NULL', null, false)
                ->or_where("(TIME(waktu_transaksi) >= " . $this->db->escape($jamMulai) . " AND TIME(waktu_transaksi) <= " . $this->db->escape($jamSelesai) . ")", null, false)
            ->group_end()
            ->get()
            ->result_array();

        $inTypes = ['MASUK', 'RETUR_JUAL'];
        foreach ($trxRows as $tr) {
            $kdUpper = strtoupper(trim((string) $tr['kd_barang']));
            $katLog = $kategoriMap[$kdUpper] ?? '';
            $ignoreLot = $this->is_ignore_lot_category($katLog);
            $key = $this->build_item_key($tr['kd_barang'], $tr['no_lot'], $tr['expired_date'], $katLog);
            if (!isset($aggregated[$key])) {
                $aggregated[$key] = [
                    'item_key' => $key,
                    'kd_barang' => (string) $tr['kd_barang'],
                    'nama_barang' => (string) $tr['nama_barang'],
                    'satuan' => $tr['satuan'] ?: null,
                    'kategori_logistik' => $katLog,
                    'no_lot' => $ignoreLot ? null : (trim((string) ($tr['no_lot'] ?? '')) ?: null),
                    'expired_date' => $this->normalize_date_ymd($tr['expired_date']),
                    'qty_stock' => 0.00,
                    'qty_masuk' => 0.00,
                    'qty_keluar' => 0.00,
                    'trx_count' => 0,
                ];
            }

            $qtyTrx = round((float) $tr['qty_sistem'], 2);
            if (in_array($tr['jenis_transaksi'], $inTypes, true)) {
                $aggregated[$key]['qty_masuk'] = round($aggregated[$key]['qty_masuk'] + $qtyTrx, 2);
            } else {
                $aggregated[$key]['qty_keluar'] = round($aggregated[$key]['qty_keluar'] + $qtyTrx, 2);
            }
            $aggregated[$key]['trx_count']++;
        }

        // 3. Upsert ke tb_ics_daily_stock tanpa menghapus hasil pengecekan fisik yang sudah diinput
        $existingStockRows = $this->db
            ->get_where('tb_ics_daily_stock', ['session_id' => (int) $session_id])
            ->result_array();

        $existingByKey = [];
        foreach ($existingStockRows as $er) {
            $existingByKey[$er['item_key']] = $er;
        }

        $now = date('Y-m-d H:i:s');
        foreach ($aggregated as $key => $row) {
            $qtyNetto = round($row['qty_masuk'] - $row['qty_keluar'], 2);
            $qtyTargetFisik = round($row['qty_stock'] + $qtyNetto, 2);

            if (isset($existingByKey[$key])) {
                $cur = $existingByKey[$key];
                $updateData = [
                    'nama_barang' => $row['nama_barang'],
                    'satuan' => $row['satuan'],
                    'kategori_logistik' => $row['kategori_logistik'],
                    'no_lot' => $row['no_lot'],
                    'qty_stock' => $row['qty_stock'],
                    'qty_masuk' => $row['qty_masuk'],
                    'qty_keluar' => $row['qty_keluar'],
                    'qty_transaksi' => $qtyNetto,
                    'qty_target_fisik' => $qtyTargetFisik,
                    'trx_count' => $row['trx_count'],
                ];

                if ($cur['qty_fisik'] !== null && $cur['qty_fisik'] !== '') {
                    $selisih = round((float) $cur['qty_fisik'] - $row['qty_stock'], 2);
                    $updateData['selisih'] = $selisih;
                    $updateData['status_cek'] = abs($selisih) <= 0.001 ? 'KLOP' : 'SELISIH';
                    if ($updateData['status_cek'] === 'KLOP') {
                        $updateData['supervisor_status'] = 'NONE';
                    } elseif ($cur['supervisor_status'] === 'NONE') {
                        $updateData['supervisor_status'] = 'PENDING';
                    }
                } else {
                    // Item belum dicek: tampilkan selisih dari Qty Transaksi (Target Fisik - Stock Buku)
                    $updateData['selisih'] = $qtyNetto;
                }

                $this->db->where('id', (int) $cur['id'])->update('tb_ics_daily_stock', $updateData);
            } else {
                $this->db->insert('tb_ics_daily_stock', [
                    'session_id' => (int) $session_id,
                    'item_key' => $key,
                    'kd_barang' => $row['kd_barang'],
                    'nama_barang' => $row['nama_barang'],
                    'satuan' => $row['satuan'],
                    'kategori_logistik' => $row['kategori_logistik'],
                    'no_lot' => $row['no_lot'],
                    'expired_date' => $row['expired_date'],
                    'qty_stock' => $row['qty_stock'],
                    'qty_masuk' => $row['qty_masuk'],
                    'qty_keluar' => $row['qty_keluar'],
                    'qty_transaksi' => $qtyNetto,
                    'qty_target_fisik' => $qtyTargetFisik,
                    'qty_fisik' => null,
                    'selisih' => $qtyNetto,
                    'trx_count' => $row['trx_count'],
                    'status_cek' => 'BELUM_DICEK',
                    'supervisor_status' => 'NONE',
                    'created_at' => $now,
                ]);
            }
        }

        // Tangani item lama yang tidak lagi muncul dalam agregasi (misalnya perubahan kategori logistik, hapus sample, atau perubahan jam)
        foreach ($existingByKey as $key => $cur) {
            if (isset($aggregated[$key])) {
                continue;
            }
            if ($cur['qty_fisik'] === null || $cur['qty_fisik'] === '') {
                $this->db->where('id', (int) $cur['id'])->delete('tb_ics_daily_stock');
            } else {
                $qtyStockCur = round((float) $cur['qty_stock'], 2);
                $staleUpdate = [
                    'qty_masuk' => 0.00,
                    'qty_keluar' => 0.00,
                    'qty_transaksi' => 0.00,
                    'qty_target_fisik' => $qtyStockCur,
                    'trx_count' => 0,
                ];
                $this->db->where('id', (int) $cur['id'])->update('tb_ics_daily_stock', $staleUpdate);
            }
        }
    }

    /**
     * Mengambil daftar keseluruhan Stock Qty & Qty Transaksi pada sesi aktif.
     */
    public function get_stock_items($session_id, array $filters = [])
    {
        $this->db->from('tb_ics_daily_stock');
        $this->db->where('session_id', (int) $session_id);

        $scope = strtoupper(trim((string) ($filters['scope'] ?? 'ALL')));
        if ($scope === 'WITH_TRX') {
            $this->db->where('trx_count >', 0);
        }

        $katLogFilter = strtoupper(trim((string) ($filters['kategori_logistik'] ?? 'ALL')));
        if (in_array($katLogFilter, [self::KAT_BENIH, self::KAT_OBAT_TANPA_LOT, self::KAT_OBAT_DENGAN_LOT], true)) {
            $this->db->where('kategori_logistik', $katLogFilter);
        } elseif ($katLogFilter === 'UNSET') {
            $this->db->group_start();
            $this->db->where('kategori_logistik', '');
            $this->db->or_where('kategori_logistik IS NULL', null, false);
            $this->db->group_end();
        }

        $status = strtoupper(trim((string) ($filters['status'] ?? 'ALL')));
        if ($status === 'TIDAK_KLOP' || $status === 'SELISIH') {
            // Menampilkan semua item tidak klop (baik yang sudah dicek maupun belum dicek)
            $this->db->where('ABS(selisih) >', 0.001);
        } elseif ($status === 'KLOP') {
            // Menampilkan semua item klop (baik yang sudah dicek maupun belum dicek)
            $this->db->where('ABS(selisih) <=', 0.001);
        } elseif ($status === 'SUDAH_DICEK') {
            $this->db->where_in('status_cek', ['KLOP', 'SELISIH']);
        } elseif ($status === 'BELUM_DICEK') {
            $this->db->where('status_cek', 'BELUM_DICEK');
        } elseif ($status === 'BELUM_DICEK_SELISIH') {
            $this->db->where('status_cek', 'BELUM_DICEK');
            $this->db->where('ABS(selisih) >', 0.001);
        } elseif ($status === 'SUDAH_DICEK_SELISIH') {
            $this->db->where('status_cek', 'SELISIH');
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $this->db->group_start();
            $this->db->like('kd_barang', $search);
            $this->db->or_like('nama_barang', $search);
            $this->db->or_like('no_lot', $search);
            $this->db->group_end();
        }

        // Prioritaskan item tidak klop (ada selisih) dan yang memiliki transaksi di paling atas
        $this->db->order_by('(ABS(selisih) > 0.001)', 'DESC', false);
        $this->db->order_by('(trx_count > 0)', 'DESC', false);
        $this->db->order_by("FIELD(status_cek, 'SELISIH', 'BELUM_DICEK', 'KLOP')", '', false);
        $this->db->order_by('nama_barang', 'ASC');

        return $this->db->get()->result_array();
    }

    /**
     * Mengambil rincian transaksi (No. Referensi, Jenis, Sumber, Waktu, Qty) untuk 1 item stock
     * dalam rentang jam kerja sesi.
     */
    public function get_stock_detail_transactions($session_id, $stock_id)
    {
        $session = $this->get_session_by_id($session_id);
        $stock = $this->db->get_where('tb_ics_daily_stock', [
            'id' => (int) $stock_id,
            'session_id' => (int) $session_id,
        ])->row_array();

        if (!$session || !$stock) {
            return null;
        }

        list($jamMulai, $jamSelesai) = $this->get_effective_time_window($session);

        $rows = $this->db
            ->from('tb_ics_daily_item')
            ->where('session_id', (int) $session_id)
            ->where('kd_barang', $stock['kd_barang'])
            ->where_not_in('jenis_transaksi', ['MUTASI_MASUK', 'MUTASI_KELUAR'])
            ->group_start()
                ->where('waktu_transaksi IS NULL', null, false)
                ->or_where("(TIME(waktu_transaksi) >= " . $this->db->escape($jamMulai) . " AND TIME(waktu_transaksi) <= " . $this->db->escape($jamSelesai) . ")", null, false)
            ->group_end()
            ->order_by('waktu_transaksi', 'ASC')
            ->order_by('id', 'ASC')
            ->get()
            ->result_array();

        $targetKey = $stock['item_key'];
        $katLog = $this->normalize_kategori_logistik($stock['kategori_logistik'] ?? '');
        if ($katLog === '') {
            $katMap = $this->get_kategori_logistik_map();
            $katLog = $katMap[strtoupper(trim((string) $stock['kd_barang']))] ?? '';
        }

        $matched = [];
        foreach ($rows as $r) {
            $k = $this->build_item_key($r['kd_barang'], $r['no_lot'], $r['expired_date'], $katLog);
            if ($k === $targetKey) {
                $matched[] = $r;
            }
        }

        return [
            'session' => $session,
            'stock' => $stock,
            'transactions' => $matched,
        ];
    }

    /**
     * Menghitung ringkasan KPI dan progress pengecekan fisik dari tabel tb_ics_daily_stock.
     */
    public function get_session_summary($session_id, $kategori_logistik = 'ALL')
    {
        $rows = $this->db
            ->select('trx_count, status_cek, supervisor_status, selisih, kategori_logistik')
            ->from('tb_ics_daily_stock')
            ->where('session_id', (int) $session_id)
            ->get()
            ->result_array();

        $katFilter = strtoupper(trim((string) $kategori_logistik));

        $summary = [
            'total' => 0,
            'total_all_kategori' => 0,
            'with_trx' => 0,
            'sudah_dicek' => 0,
            'belum_dicek' => 0,
            'klop' => 0,
            'selisih' => 0,
            'belum_dicek_klop' => 0,
            'belum_dicek_tidak_klop' => 0,
            'total_klop' => 0,
            'total_tidak_klop' => 0,
            'selisih_pending' => 0,
            'selisih_approved' => 0,
            'progress_pct' => 0,
            'klop_pct' => 0,
            'total_klop_pct' => 0,
            'cnt_benih' => 0,
            'cnt_obat_tanpa_lot' => 0,
            'cnt_obat_dengan_lot' => 0,
            'cnt_unset' => 0,
        ];

        foreach ($rows as $row) {
            $rowKat = $this->normalize_kategori_logistik($row['kategori_logistik'] ?? '');
            $summary['total_all_kategori']++;
            if ($rowKat === self::KAT_BENIH) {
                $summary['cnt_benih']++;
            } elseif ($rowKat === self::KAT_OBAT_TANPA_LOT) {
                $summary['cnt_obat_tanpa_lot']++;
            } elseif ($rowKat === self::KAT_OBAT_DENGAN_LOT) {
                $summary['cnt_obat_dengan_lot']++;
            } else {
                $summary['cnt_unset']++;
            }

            // Terapkan filter kategori logistik jika bukan ALL
            if ($katFilter === 'UNSET' && $rowKat !== '') {
                continue;
            } elseif (in_array($katFilter, [self::KAT_BENIH, self::KAT_OBAT_TANPA_LOT, self::KAT_OBAT_DENGAN_LOT], true) && $rowKat !== $katFilter) {
                continue;
            }

            $summary['total']++;
            if ((int) $row['trx_count'] > 0) {
                $summary['with_trx']++;
            }

            $isKlopCurrent = abs((float) ($row['selisih'] ?? 0)) <= 0.001;

            if ($row['status_cek'] === 'BELUM_DICEK') {
                $summary['belum_dicek']++;
                if ($isKlopCurrent) {
                    $summary['belum_dicek_klop']++;
                } else {
                    $summary['belum_dicek_tidak_klop']++;
                }
            } else {
                $summary['sudah_dicek']++;
                if ($row['status_cek'] === 'KLOP') {
                    $summary['klop']++;
                } elseif ($row['status_cek'] === 'SELISIH') {
                    $summary['selisih']++;
                    if ($row['supervisor_status'] === 'PENDING') {
                        $summary['selisih_pending']++;
                    } elseif ($row['supervisor_status'] === 'APPROVED') {
                        $summary['selisih_approved']++;
                    }
                }
            }
        }

        $summary['total_klop'] = $summary['klop'] + $summary['belum_dicek_klop'];
        $summary['total_tidak_klop'] = $summary['selisih'] + $summary['belum_dicek_tidak_klop'];

        if ($summary['total'] > 0) {
            $summary['progress_pct'] = round(($summary['sudah_dicek'] / $summary['total']) * 100, 1);
            $summary['klop_pct'] = round(($summary['klop'] / $summary['total']) * 100, 1);
            $summary['total_klop_pct'] = round(($summary['total_klop'] / $summary['total']) * 100, 1);
        }

        return $summary;
    }

    /**
     * Menyimpan hasil pengecekan Stock Fisik Gudang dan membandingkannya dengan Target Fisik (Stock + Qty Transaksi).
     */
    public function save_physical_check($stock_id, $qty_fisik, $catatan, $actor)
    {
        $stock = $this->db->get_where('tb_ics_daily_stock', ['id' => (int) $stock_id])->row_array();
        if (!$stock) {
            return ['status' => false, 'message' => 'Data stok barang tidak ditemukan.'];
        }

        $session = $this->get_session_by_id($stock['session_id']);
        if (!$session || $session['status'] === 'CLOSED') {
            return ['status' => false, 'message' => 'Sesi harian sudah CLOSED. Tidak dapat mengubah data pengecekan.'];
        }

        $qty_fisik = round((float) $qty_fisik, 2);
        $qty_buku = round((float) $stock['qty_stock'], 2);
        $selisih = round($qty_fisik - $qty_buku, 2);
        $catatan = trim((string) $catatan);

        if (abs($selisih) > 0.001 && $catatan === '') {
            return ['status' => false, 'message' => 'Inputan ICS tidak klop dengan Stock Buku. Catatan alasan selisih wajib diisi.'];
        }

        $status_cek = (abs($selisih) <= 0.001) ? 'KLOP' : 'SELISIH';
        $supervisor_status = ($status_cek === 'SELISIH') ? 'PENDING' : 'NONE';

        $update = [
            'qty_fisik' => $qty_fisik,
            'selisih' => $selisih,
            'status_cek' => $status_cek,
            'catatan' => $catatan !== '' ? $catatan : null,
            'checked_by' => $actor,
            'checked_at' => date('Y-m-d H:i:s'),
            'supervisor_status' => $supervisor_status,
        ];

        if ($status_cek === 'KLOP') {
            $update['supervisor_note'] = null;
            $update['approved_by'] = null;
            $update['approved_at'] = null;
        }

        $this->db->where('id', (int) $stock_id)->update('tb_ics_daily_stock', $update);

        $ketLog = $status_cek === 'KLOP'
            ? "Cek ICS {$stock['kd_barang']} (Lot: " . ($stock['no_lot'] ?: '-') . "): KLOP (ICS: {$qty_fisik}, Stock Buku: {$qty_buku})."
            : "Cek ICS {$stock['kd_barang']} (Lot: " . ($stock['no_lot'] ?: '-') . "): SELISIH {$selisih} (Stock Buku: {$qty_buku}, ICS: {$qty_fisik}). Catatan: {$catatan}";

        $this->add_log($stock['session_id'], (int) $stock_id, 'CHECK_PHYSICAL', $ketLog, $actor);

        return [
            'status' => true,
            'message' => $status_cek === 'KLOP' ? 'Stock fisik tersimpan (KLOP).' : 'Stock fisik tersimpan dengan status SELISIH (menunggu approval supervisor).',
            'item' => $this->db->get_where('tb_ics_daily_stock', ['id' => (int) $stock_id])->row_array(),
        ];
    }

    /**
     * Menambahkan item transaksi manual di luar sistem ERP ke sesi harian
     * dan langsung memperbarui ringkasan Stock Qty vs Qty Transaksi.
     */
    public function add_manual_item($session_id, array $payload, $actor)
    {
        $session = $this->get_session_by_id($session_id);
        if (!$session) {
            return ['status' => false, 'message' => 'Sesi harian tidak ditemukan.'];
        }
        if ($session['status'] === 'CLOSED') {
            return ['status' => false, 'message' => 'Sesi harian sudah CLOSED.'];
        }

        $allowedJenis = ['MASUK', 'KELUAR', 'RETUR_BELI', 'RETUR_JUAL', 'MUTASI_MASUK', 'MUTASI_KELUAR'];
        $jenis = strtoupper(trim((string) ($payload['jenis_transaksi'] ?? '')));
        if (!in_array($jenis, $allowedJenis, true)) {
            return ['status' => false, 'message' => 'Jenis transaksi tidak valid.'];
        }

        $no_referensi = trim((string) ($payload['no_referensi'] ?? ''));
        $kd_barang = trim((string) ($payload['kd_barang'] ?? ''));
        $nama_barang = trim((string) ($payload['nama_barang'] ?? ''));
        if ($no_referensi === '' || $kd_barang === '' || $nama_barang === '') {
            return ['status' => false, 'message' => 'Nomor referensi, kode barang, dan nama barang wajib diisi.'];
        }

        $qty_sistem = round((float) ($payload['qty_sistem'] ?? 0), 2);
        $jamTrx = $this->normalize_time_his($payload['jam_transaksi'] ?? date('H:i')) ?: date('H:i:s');
        $mode = $this->normalize_compare_mode($session['compare_mode'] ?? self::MODE_H_MINUS_1);
        $sourceTanggal = !empty($session['source_tanggal'])
            ? $this->normalize_date_ymd($session['source_tanggal'])
            : $this->resolve_source_date($session['tanggal'], $mode);
        $waktuTrx = $sourceTanggal . ' ' . $jamTrx;

        $insert = [
            'session_id' => (int) $session_id,
            'source_type' => 'MANUAL',
            'jenis_transaksi' => $jenis,
            'source_table' => 'manual_input',
            'source_id' => uniqid('MAN-'),
            'no_referensi' => $no_referensi,
            'waktu_transaksi' => $waktuTrx,
            'kd_barang' => $kd_barang,
            'nama_barang' => $nama_barang,
            'satuan' => trim((string) ($payload['satuan'] ?? '')) ?: null,
            'no_lot' => trim((string) ($payload['no_lot'] ?? '')) ?: null,
            'expired_date' => $this->normalize_date_ymd($payload['expired_date'] ?? null),
            'qty_sistem' => $qty_sistem,
            'qty_fisik' => null,
            'selisih' => 0.00,
            'status_cek' => 'BELUM_DICEK',
            'catatan' => trim((string) ($payload['catatan'] ?? '')) ?: null,
            'supervisor_status' => 'NONE',
            'created_by' => $actor,
            'created_at' => date('Y-m-d H:i:s'),
        ];

        $this->db->insert('tb_ics_daily_item', $insert);
        $item_id = (int) $this->db->insert_id();

        $this->rebuild_stock_summary((int) $session_id);

        $this->add_log(
            (int) $session_id,
            $item_id,
            'ADD_MANUAL',
            "Menambahkan transaksi manual [{$jenis}] {$kd_barang} ({$no_referensi}) Qty: {$qty_sistem} pada {$waktuTrx}.",
            $actor
        );

        return ['status' => true, 'message' => 'Transaksi manual berhasil ditambahkan dan Qty Transaksi diperbarui.', 'item_id' => $item_id];
    }

    /**
     * Menghapus item input manual dari detail transaksi dan menghitung ulang Qty Transaksi.
     */
    public function delete_manual_item($item_id, $actor)
    {
        $item = $this->db->get_where('tb_ics_daily_item', ['id' => (int) $item_id])->row_array();
        if (!$item) {
            return ['status' => false, 'message' => 'Item transaksi tidak ditemukan.'];
        }
        if ($item['source_type'] !== 'MANUAL') {
            return ['status' => false, 'message' => 'Transaksi yang ditarik dari sistem ERP tidak boleh dihapus.'];
        }

        $session = $this->get_session_by_id($item['session_id']);
        if (!$session || $session['status'] === 'CLOSED') {
            return ['status' => false, 'message' => 'Sesi harian sudah CLOSED.'];
        }

        $this->db->where('id', (int) $item_id)->delete('tb_ics_daily_item');
        $this->rebuild_stock_summary((int) $item['session_id']);

        $this->add_log(
            $item['session_id'],
            (int) $item_id,
            'DELETE_MANUAL',
            "Menghapus transaksi manual {$item['kd_barang']} ({$item['no_referensi']}).",
            $actor
        );

        return ['status' => true, 'message' => 'Transaksi manual berhasil dihapus dan Qty Transaksi diperbarui.'];
    }

    /**
     * Approval supervisor/admin atas item stock yang memiliki selisih pengecekan fisik.
     */
    public function approve_discrepancy($stock_id, $supervisor_note, $actor)
    {
        $stock = $this->db->get_where('tb_ics_daily_stock', ['id' => (int) $stock_id])->row_array();
        if (!$stock) {
            return ['status' => false, 'message' => 'Data barang tidak ditemukan.'];
        }
        if ($stock['status_cek'] !== 'SELISIH') {
            return ['status' => false, 'message' => 'Barang ini tidak dalam status SELISIH.'];
        }

        $session = $this->get_session_by_id($stock['session_id']);
        if (!$session || $session['status'] === 'CLOSED') {
            return ['status' => false, 'message' => 'Sesi harian sudah CLOSED.'];
        }

        $supervisor_note = trim((string) $supervisor_note);
        if ($supervisor_note === '') {
            return ['status' => false, 'message' => 'Catatan approval supervisor wajib diisi.'];
        }

        $this->db->where('id', (int) $stock_id)->update('tb_ics_daily_stock', [
            'supervisor_status' => 'APPROVED',
            'supervisor_note' => $supervisor_note,
            'approved_by' => $actor,
            'approved_at' => date('Y-m-d H:i:s'),
        ]);

        $this->add_log(
            $stock['session_id'],
            (int) $stock_id,
            'APPROVE_SELISIH',
            "Supervisor menyetujui selisih {$stock['kd_barang']} (Lot: " . ($stock['no_lot'] ?: '-') . "). Catatan: {$supervisor_note}",
            $actor
        );

        return ['status' => true, 'message' => 'Selisih berhasil di-approve supervisor.'];
    }

    /**
     * Melakukan closing sesi kontrol harian dengan validasi kelengkapan cek & approval selisih.
     */
    public function close_session($session_id, $catatan_closing, $actor)
    {
        $session = $this->get_session_by_id($session_id);
        if (!$session) {
            return ['status' => false, 'message' => 'Sesi tidak ditemukan.'];
        }
        if ($session['status'] === 'CLOSED') {
            return ['status' => false, 'message' => 'Sesi ini sudah berstatus CLOSED.'];
        }

        $summary = $this->get_session_summary($session_id);
        if ($summary['belum_dicek'] > 0) {
            return [
                'status' => false,
                'message' => "Closing ditolak: masih ada {$summary['belum_dicek']} item stok yang belum dicek fisiknya.",
            ];
        }
        if ($summary['selisih_pending'] > 0) {
            return [
                'status' => false,
                'message' => "Closing ditolak: masih ada {$summary['selisih_pending']} item SELISIH yang belum di-approve supervisor.",
            ];
        }

        $this->db->where('id', (int) $session_id)->update('tb_ics_daily_session', [
            'status' => 'CLOSED',
            'catatan_closing' => trim((string) $catatan_closing) ?: null,
            'closed_by' => $actor,
            'closed_at' => date('Y-m-d H:i:s'),
        ]);

        $this->add_log(
            (int) $session_id,
            null,
            'CLOSE_SESSION',
            "Closing sesi harian selesai. Total Stock: {$summary['total']}, Klop: {$summary['klop']}, Selisih Approved: {$summary['selisih_approved']}.",
            $actor
        );

        return ['status' => true, 'message' => 'Sesi kontrol harian berhasil di-CLOSING.'];
    }

    /**
     * Membuka kembali sesi yang sudah CLOSED (khusus Supervisor/Admin).
     */
    public function reopen_session($session_id, $actor)
    {
        $session = $this->get_session_by_id($session_id);
        if (!$session) {
            return ['status' => false, 'message' => 'Sesi tidak ditemukan.'];
        }
        if ($session['status'] === 'OPEN') {
            return ['status' => false, 'message' => 'Sesi sudah berstatus OPEN.'];
        }

        $this->db->where('id', (int) $session_id)->update('tb_ics_daily_session', [
            'status' => 'OPEN',
        ]);

        $this->add_log((int) $session_id, null, 'REOPEN_SESSION', 'Sesi dibuka kembali oleh supervisor/admin.', $actor);

        return ['status' => true, 'message' => 'Sesi berhasil dibuka kembali (OPEN).'];
    }

    /**
     * Mengambil log audit sesi atau item tertentu.
     */
    public function get_logs($session_id, $item_id = null)
    {
        $this->db->from('tb_ics_daily_log');
        $this->db->where('session_id', (int) $session_id);
        if ($item_id !== null && (int) $item_id > 0) {
            $this->db->where('item_id', (int) $item_id);
        }
        $this->db->order_by('id', 'DESC');
        $this->db->limit(150);

        return $this->db->get()->result_array();
    }

    /**
     * Mengambil riwayat sesi kontrol harian lintas tanggal/gudang beserta ringkasannya.
     */
    public function get_history_sessions($gudang_id = null, $limit = 30)
    {
        $this->db->select('s.*');
        $this->db->from('tb_ics_daily_session s');
        if ($gudang_id !== null && (int) $gudang_id > 0) {
            $this->db->where('s.gudang_id', (int) $gudang_id);
        }
        $this->db->order_by('s.tanggal', 'DESC');
        $this->db->order_by('s.id', 'DESC');
        $this->db->limit((int) $limit);

        $sessions = $this->db->get()->result_array();
        foreach ($sessions as &$ses) {
            $ses['summary'] = $this->get_session_summary($ses['id']);
        }
        unset($ses);

        return $sessions;
    }

    /**
     * Pencarian cepat master barang untuk form input manual & testing ERP.
     */
    public function search_master_barang($keyword, $limit = 20)
    {
        $keyword = trim((string) $keyword);
        $sql = 'SELECT kode_barang, nm_barang, satuan FROM ' . $this->get_master_barang_source() . ' mb';
        $parameters = [];
        if ($keyword !== '') {
            $sql .= " WHERE (kode_barang LIKE ? ESCAPE '!' OR nm_barang LIKE ? ESCAPE '!')";
            $pattern = '%' . $this->db->escape_like_str($keyword) . '%';
            $parameters = [$pattern, $pattern];
        }
        $sql .= ' ORDER BY nm_barang ASC LIMIT ' . max(1, (int) $limit);
        return $this->db->query($sql, $parameters)->result_array();
    }

    /**
     * Menghasilkan ID berikutnya secara aman untuk tabel yang tidak memakai AUTO_INCREMENT.
     */
    private function next_id($table, $pkColumn)
    {
        $row = $this->db
            ->select("COALESCE(MAX(`{$pkColumn}`), 0) + 1 AS next_id", false)
            ->from($table)
            ->get()
            ->row_array();

        return (int) ($row['next_id'] ?? 1);
    }

    /**
     * Membuat transaksi ERP nyata (Barang Masuk/LPB, Penjualan/DO, Mutasi,
     * Retur Penjualan, Retur Pembelian) untuk kebutuhan testing fungsional ICS.
     */
    public function create_erp_test_transaction($type, array $payload, $actor)
    {
        $type = strtoupper(trim((string) $type));
        $allowedTypes = ['MASUK', 'KELUAR', 'MUTASI', 'RETUR_JUAL', 'RETUR_BELI'];
        if (!in_array($type, $allowedTypes, true)) {
            return ['status' => false, 'message' => 'Jenis transaksi ERP tidak valid.'];
        }

        $tanggal = $this->normalize_date_ymd($payload['tanggal'] ?? null) ?: date('Y-m-d');
        $jamTrx = $this->normalize_time_his($payload['jam_transaksi'] ?? date('H:i')) ?: date('H:i:s');
        $waktuTrx = $tanggal . ' ' . $jamTrx;

        $gudang_id = (int) ($payload['gudang_id'] ?? 1);
        $gudang_tujuan = (int) ($payload['gudang_tujuan'] ?? $gudang_id);
        $kd_barang = trim((string) ($payload['kd_barang'] ?? ''));
        $nama_barang = trim((string) ($payload['nama_barang'] ?? ''));
        $satuan = trim((string) ($payload['satuan'] ?? '')) ?: 'PCS';
        $no_lot = trim((string) ($payload['no_lot'] ?? ''));
        $expired_date = $this->normalize_date_ymd($payload['expired_date'] ?? null);
        $qty = round((float) ($payload['qty'] ?? 0), 2);
        $keterangan = trim((string) ($payload['keterangan'] ?? ''));

        if ($kd_barang === '' || $nama_barang === '' || $qty <= 0) {
            return ['status' => false, 'message' => 'Kode barang, nama barang, dan qty (> 0) wajib diisi.'];
        }

        $prefixMap = [
            'MASUK' => 'TEST-LPB-',
            'KELUAR' => 'TEST-DO-',
            'MUTASI' => 'TEST-MUT-',
            'RETUR_JUAL' => 'TEST-RJ-',
            'RETUR_BELI' => 'TEST-RB-',
        ];
        $no_referensi = trim((string) ($payload['no_referensi'] ?? ''));
        if ($no_referensi === '') {
            // Format <= 25 karakter agar muat utuh pada tb_do.kd_do (VARCHAR 25)
            $no_referensi = $prefixMap[$type] . date('ymd-His') . '-' . mt_rand(10, 99);
        }

        $this->db->trans_begin();

        if ($type === 'MASUK') {
            $idLpb = $this->next_id('tb_lpb', 'id_lpb');
            $this->db->insert('tb_lpb', [
                'id_lpb' => $idLpb,
                'kd_po' => 'PO-TEST',
                'nosj' => $no_referensi,
                'tgl_sj' => $tanggal,
                'no_po' => 'PO-TEST',
                'gudang_id' => $gudang_id,
                'kd_suplier' => 'SUP-TEST',
                'nama_suplier' => 'Supplier Testing ICS',
                'keterangan' => $keterangan !== '' ? $keterangan : 'Simulasi Barang Masuk (Testing ICS)',
                'input_at' => $waktuTrx,
                'nomor_lpb' => $no_referensi,
                'status_lpb' => 1,
                'is_faktur_pajak_sederhana' => 0,
                'is_tanpa_faktur_pajak' => 0,
                'source_type' => 'MANUAL',
            ]);

            $idDetailLpb = $this->next_id('tb_lpb_detail', 'id_detail_lpb');
            $this->db->insert('tb_lpb_detail', [
                'id_detail_lpb' => $idDetailLpb,
                'id_lpb' => $idLpb,
                'kd_barang' => $kd_barang,
                'qty_diterima' => $qty,
                'no_lot' => $no_lot !== '' ? $no_lot : null,
                'expired_date' => $expired_date,
                'input_at' => $waktuTrx,
                'harga_satuan' => 0,
                'harga_satuan_sebelumnya' => 0,
                'total_harga' => 0,
                'total_harga_sebelumnya' => 0,
            ]);
        } elseif ($type === 'KELUAR') {
            $idDo = $this->next_id('tb_do', 'id');
            $this->db->insert('tb_do', [
                'id' => $idDo,
                'kd_do' => substr($no_referensi, 0, 25),
                'is_additional_do' => 0,
                'nolambung' => 'TEST-01',
                'regional' => 'TEST',
                'driver' => 'Driver Testing',
                'tgl_pengiriman' => $tanggal,
                'tgl_create' => $waktuTrx,
                'status' => 1,
            ]);

            $idDetailDo = $this->next_id('tb_detail_do', 'id');
            $this->db->insert('tb_detail_do', [
                'id' => $idDetailDo,
                'id_pre_do' => 0,
                'kd_do' => substr($no_referensi, 0, 25),
                'kd_faktur' => substr('FK-' . substr($no_referensi, 5), 0, 25),
                'tgl_transaksi' => $tanggal,
                'kd_rute' => 'RUTE-TEST',
                'kd_customer' => 'CUST-TEST',
                'kd_barang' => substr($kd_barang, 0, 25),
                'nama_barang' => $nama_barang,
                'qty' => (int) round($qty),
                'satuan' => $satuan,
                'no_lot' => $no_lot,
                'tgl_exp' => $expired_date ?: '',
                'norut' => 1,
                'nominal_p' => 0,
                'jtempo' => 0,
                'note_faktur' => $keterangan !== '' ? $keterangan : 'Simulasi Penjualan DO (Testing ICS)',
                'dt_status' => 1,
                'status' => 1,
                'input_at' => $waktuTrx,
                'create_at' => $waktuTrx,
            ]);
        } elseif ($type === 'MUTASI') {
            $idMutasi = $this->next_id('tb_mutasi', 'id');
            $this->db->insert('tb_mutasi', [
                'id' => $idMutasi,
                'noreff' => $no_referensi,
                'tgl_transaksi' => $tanggal,
                'gudang_asal' => $gudang_id,
                'gudang_mutasi' => $gudang_tujuan,
                'keterangan' => $keterangan !== '' ? $keterangan : 'Simulasi Mutasi Gudang (Testing ICS)',
                'inputer' => $actor,
                'status' => 'POSTED',
                'input_at' => $waktuTrx,
            ]);

            $idDetailMutasi = $this->next_id('tb_detail_mutasi', 'id');
            $this->db->insert('tb_detail_mutasi', [
                'id' => $idDetailMutasi,
                'noreff' => $no_referensi,
                'tgl_transaksi' => $tanggal,
                'gdg_asal' => $gudang_id,
                'gdg_mutasi' => $gudang_tujuan,
                'kode_barang' => $kd_barang,
                'kode_barang_zahir' => substr($kd_barang, 0, 50),
                'nama_barang' => $nama_barang,
                'exp_date' => $expired_date ?: '',
                'qty' => (int) round($qty),
                'satuan' => 1,
                'input_by' => $actor,
                'create_at' => $waktuTrx,
                'no_lot' => $no_lot !== '' ? $no_lot : null,
            ]);
        } elseif ($type === 'RETUR_JUAL') {
            $idReturJual = $this->next_id('tbrp_retur_penjualan_header', 'id_retur');
            $this->db->insert('tbrp_retur_penjualan_header', [
                'id_retur' => $idReturJual,
                'no_retur' => substr($no_referensi, 0, 40),
                'tipe_retur' => 'biasa',
                'total_nilai_retur' => 0,
                'sisa_saldo_retur' => 0,
                'id_spr' => 0,
                'no_spr' => 'SPR-TEST',
                'gudang_id' => $gudang_id,
                'tanggal_retur' => $tanggal,
                'kd_customer' => 'CUST-TEST',
                'nama_customer' => 'Customer Testing ICS',
                'catatan_logistik' => $keterangan !== '' ? $keterangan : 'Simulasi Retur Penjualan (Testing ICS)',
                'status_retur' => 'selesai',
                'is_revisi' => 0,
                'create_by_retur' => $actor,
                'create_at_retur' => $waktuTrx,
            ]);

            $idReturJualDetail = $this->next_id('tbrp_retur_penjualan_detail', 'id_retur_detail');
            $this->db->insert('tbrp_retur_penjualan_detail', [
                'id_retur_detail' => $idReturJualDetail,
                'id_retur' => $idReturJual,
                'no_urut' => 1,
                'kd_barang' => substr($kd_barang, 0, 50),
                'nama_barang' => $nama_barang,
                'satuan' => $satuan,
                'no_faktur' => 'FK-TEST',
                'no_batch' => $no_lot !== '' ? $no_lot : null,
                'expired_date' => $expired_date,
                'qty_retur' => $qty,
                'harga_satuan' => 0,
            ]);
        } elseif ($type === 'RETUR_BELI') {
            $idReturBeli = $this->next_id('tb_retur_pembelian', 'id_retur_pembelian');
            $this->db->insert('tb_retur_pembelian', [
                'id_retur_pembelian' => $idReturBeli,
                'no_retur_pembelian' => substr($no_referensi, 0, 50),
                'id_lpb' => 0,
                'kd_supplier' => 'SUP-TEST',
                'tanggal_retur' => $tanggal,
                'gudang_id' => (string) $gudang_id,
                'status' => 'POSTED',
                'status_persiapan' => 'SUDAH_DISIAPKAN',
                'jenis_penyelesaian' => 'POTONG_HUTANG',
                'alasan_retur' => $keterangan !== '' ? $keterangan : 'Simulasi Retur Pembelian (Testing ICS)',
                'created_by' => $actor,
                'created_at' => $waktuTrx,
            ]);

            $idReturBeliDetail = $this->next_id('tb_retur_pembelian_detail', 'id_detail_retur_pembelian');
            $this->db->insert('tb_retur_pembelian_detail', [
                'id_detail_retur_pembelian' => $idReturBeliDetail,
                'id_retur_pembelian' => $idReturBeli,
                'id_detail_lpb' => 0,
                'kd_barang' => $kd_barang,
                'no_lot' => $no_lot !== '' ? $no_lot : null,
                'expired_date' => $expired_date,
                'qty_retur' => $qty,
                'harga_satuan' => 0,
                'dpp' => 0,
                'ppn' => 0,
                'total' => 0,
                'alasan_retur' => $keterangan !== '' ? $keterangan : 'Simulasi Retur Pembelian',
                'is_disiapkan' => 1,
                'created_at' => $waktuTrx,
            ]);
        }

        if ($this->db->trans_status() === false) {
            $err = $this->db->error();
            $this->db->trans_rollback();
            return [
                'status' => false,
                'message' => 'Gagal menyimpan transaksi ERP: ' . ($err['message'] ?? 'Database error'),
            ];
        }

        $this->db->trans_commit();

        return [
            'status' => true,
            'message' => "Transaksi ERP [{$type}] ({$no_referensi}) berhasil disimpan.",
            'no_referensi' => $no_referensi,
            'type' => $type,
        ];
    }

    /**
     * Membuat 1 paket sample lengkap (5 transaksi ERP sekaligus).
     * - Mode H_MINUS_1 : transaksi dibuat pada tanggal 1 hari sebelum tanggal sesi (H-1) jam 08:30-15:00
     * - Mode SAME_DAY  : transaksi dibuat pada tanggal sesi, tersebar merata di antara jam_mulai s/d jam_selesai
     */
    public function seed_sample_erp_transactions($tanggal, $gudang_id, $actor, $compare_mode = self::MODE_H_MINUS_1, $jam_mulai = '08:00:00', $jam_selesai = '16:00:00')
    {
        $tanggal = $this->normalize_date_ymd($tanggal) ?: date('Y-m-d');
        $gudang_id = (int) $gudang_id;
        $compare_mode = $this->normalize_compare_mode($compare_mode);
        $trxTanggal = $this->resolve_source_date($tanggal, $compare_mode);

        $barangList = [];
        if ($this->db->table_exists('tberp_stock_batch')) {
            // Prioritaskan barang yang benar-benar memiliki qty_on_hand > 0
            $this->db
                ->select('b.kd_barang AS kode_barang, COALESCE(NULLIF(mb.nm_barang, ""), b.kd_barang) AS nm_barang, mb.satuan, b.no_lot, b.expired_date, b.qty_on_hand, CAST(b.gudang_id AS UNSIGNED) AS batch_gudang_id')
                ->from('tberp_stock_batch b')
                ->join($this->get_master_barang_source() . ' mb', 'mb.kode_barang = b.kd_barang', 'left')
                ->where('b.qty_on_hand >', 0);
            if ($gudang_id > 0) {
                $this->db->where('CAST(b.gudang_id AS UNSIGNED) =', $gudang_id);
            }
            $barangList = $this->db
                ->order_by('b.qty_on_hand', 'DESC')
                ->limit(5)
                ->get()
                ->result_array();
        }
        if (empty($barangList)) {
            $barangList = $this->search_master_barang('', 5);
        }
        if (empty($barangList)) {
            $barangList = [
                ['kode_barang' => 'BRG-TEST-01', 'nm_barang' => 'Barang Sample Testing 1', 'satuan' => 'PCS', 'no_lot' => 'LOT-01', 'expired_date' => date('Y-m-d', strtotime('+6 months')), 'qty_on_hand' => 25, 'batch_gudang_id' => 1],
            ];
        }

        $gudangList = $this->get_gudang_list();
        $fallbackGudangId = $gudang_id > 0 ? $gudang_id : (!empty($gudangList) ? (int) $gudangList[0]['id_gudang'] : 1);
        $gudangTujuan = $fallbackGudangId;
        foreach ($gudangList as $g) {
            if ((int) $g['id_gudang'] !== $fallbackGudangId) {
                $gudangTujuan = (int) $g['id_gudang'];
                break;
            }
        }

        $types = ['MASUK', 'MASUK', 'KELUAR', 'RETUR_JUAL', 'RETUR_BELI'];
        $jamSamples = ['08:30', '09:45', '11:15', '13:30', '15:00'];

        if ($compare_mode === self::MODE_SAME_DAY) {
            $startNorm = $this->normalize_time_his($jam_mulai) ?: '07:00:00';
            $endNorm = $this->normalize_time_his($jam_selesai) ?: '16:00:00';
            $startTs = strtotime($trxTanggal . ' ' . $startNorm);
            $endTs = strtotime($trxTanggal . ' ' . $endNorm);
            if ($startTs && $endTs && $endTs > $startTs) {
                $jamSamples = [];
                $span = $endTs - $startTs;
                $fractions = [0.10, 0.28, 0.50, 0.72, 0.90];
                foreach ($fractions as $frac) {
                    $jamSamples[] = date('H:i', (int) round($startTs + ($span * $frac)));
                }
            }
        }

        $created = [];

        foreach ($types as $idx => $type) {
            $b = $barangList[$idx % count($barangList)];
            $stockQty = (float) ($b['qty_on_hand'] ?? 20);
            $isOut = in_array($type, ['KELUAR', 'RETUR_BELI'], true);
            $trxGudangId = $gudang_id > 0 ? $gudang_id : ((int) ($b['batch_gudang_id'] ?? 0) ?: $fallbackGudangId);

            // Pastikan transaksi keluar tidak menghabiskan stok hingga <= 0 sehingga target fisik tetap > 0
            if ($isOut) {
                $sampleQty = $stockQty >= 4 ? min(5, floor($stockQty / 2)) : 1;
            } else {
                $sampleQty = 5 + ($idx * 2);
            }

            $res = $this->create_erp_test_transaction($type, [
                'tanggal' => $trxTanggal,
                'jam_transaksi' => $jamSamples[$idx],
                'gudang_id' => $trxGudangId,
                'gudang_tujuan' => $gudangTujuan,
                'kd_barang' => $b['kode_barang'],
                'nama_barang' => $b['nm_barang'],
                'satuan' => $b['satuan'] ?: 'PCS',
                'no_lot' => !empty($b['no_lot']) ? $b['no_lot'] : ('LOT-' . date('ymd', strtotime($trxTanggal)) . '-' . ($idx + 1)),
                'expired_date' => !empty($b['expired_date']) ? $b['expired_date'] : date('Y-m-d', strtotime('+' . (6 + $idx) . ' months')),
                'qty' => $sampleQty,
                'keterangan' => 'Sample otomatis testing ICS (' . $type . ', tgl ' . $trxTanggal . ')',
            ], $actor);

            if (!empty($res['status'])) {
                $created[] = $res['no_referensi'];
            }
        }

        $modeLabel = $compare_mode === self::MODE_H_MINUS_1 ? 'H-1' : 'Hari Ini';
        $rangeText = $jamSamples[0] . '–' . $jamSamples[count($jamSamples) - 1];

        return [
            'status' => count($created) > 0,
            'count' => count($created),
            'compare_mode' => $compare_mode,
            'source_tanggal' => $trxTanggal,
            'references' => $created,
            'message' => count($created) . " transaksi sample ERP [{$modeLabel}] tanggal {$trxTanggal} (jam {$rangeText}) berhasil dibuat.",
        ];
    }

    /**
     * Menghapus seluruh data sample testing (prefiks TEST-% / PO-TEST) di tabel ERP
     * dan membersihkan item sample terkait pada sesi ICS yang berstatus OPEN,
     * lalu menghitung ulang ringkasan Stock Qty sesi terdampak.
     */
    public function clear_sample_erp_transactions($actor, $resetOpenSessions = false)
    {
        $this->ensure_schema();
        $deletedErp = [
            'lpb' => 0,
            'do' => 0,
            'mutasi' => 0,
            'retur_jual' => 0,
            'retur_beli' => 0,
        ];

        $this->db->trans_begin();

        // 1. Hapus sample Barang Masuk (LPB)
        if ($this->db->table_exists('tb_lpb')) {
            $lpbIds = array_column(
                $this->db->select('id_lpb')
                    ->from('tb_lpb')
                    ->group_start()
                        ->like('nomor_lpb', 'TEST-', 'after')
                        ->or_like('nosj', 'TEST-', 'after')
                        ->or_where('kd_po', 'PO-TEST')
                    ->group_end()
                    ->get()
                    ->result_array(),
                'id_lpb'
            );
            if (!empty($lpbIds)) {
                if ($this->db->table_exists('tb_lpb_detail')) {
                    $this->db->where_in('id_lpb', $lpbIds)->delete('tb_lpb_detail');
                }
                $this->db->where_in('id_lpb', $lpbIds)->delete('tb_lpb');
                $deletedErp['lpb'] = count($lpbIds);
            }
        }

        // 2. Hapus sample Barang Keluar (DO)
        if ($this->db->table_exists('tb_do')) {
            $doRows = $this->db->select('id, kd_do')
                ->from('tb_do')
                ->like('kd_do', 'TEST-', 'after')
                ->get()
                ->result_array();
            if (!empty($doRows)) {
                $doIds = array_column($doRows, 'id');
                $kdDos = array_values(array_filter(array_column($doRows, 'kd_do')));
                if ($this->db->table_exists('tb_detail_do')) {
                    if (!empty($kdDos)) {
                        $this->db->group_start()
                            ->where_in('kd_do', $kdDos)
                            ->or_like('kd_do', 'TEST-', 'after')
                            ->group_end()
                            ->delete('tb_detail_do');
                    } else {
                        $this->db->like('kd_do', 'TEST-', 'after')->delete('tb_detail_do');
                    }
                }
                $this->db->where_in('id', $doIds)->delete('tb_do');
                $deletedErp['do'] = count($doIds);
            } elseif ($this->db->table_exists('tb_detail_do')) {
                $this->db->like('kd_do', 'TEST-', 'after')->delete('tb_detail_do');
            }
        }

        // 3. Hapus sample Mutasi Gudang
        if ($this->db->table_exists('tb_mutasi')) {
            $mutasiRows = $this->db->select('id, noreff')
                ->from('tb_mutasi')
                ->like('noreff', 'TEST-', 'after')
                ->get()
                ->result_array();
            if (!empty($mutasiRows)) {
                $mutIds = array_column($mutasiRows, 'id');
                $noreffs = array_values(array_filter(array_column($mutasiRows, 'noreff')));
                if ($this->db->table_exists('tb_detail_mutasi')) {
                    if (!empty($noreffs)) {
                        $this->db->where_in('noreff', $noreffs)->delete('tb_detail_mutasi');
                    } else {
                        $this->db->like('noreff', 'TEST-', 'after')->delete('tb_detail_mutasi');
                    }
                }
                $this->db->where_in('id', $mutIds)->delete('tb_mutasi');
                $deletedErp['mutasi'] = count($mutIds);
            }
        }

        // 4. Hapus sample Retur Penjualan
        if ($this->db->table_exists('tbrp_retur_penjualan_header')) {
            $rjIds = array_column(
                $this->db->select('id_retur')
                    ->from('tbrp_retur_penjualan_header')
                    ->like('no_retur', 'TEST-', 'after')
                    ->get()
                    ->result_array(),
                'id_retur'
            );
            if (!empty($rjIds)) {
                if ($this->db->table_exists('tbrp_retur_penjualan_detail')) {
                    $this->db->where_in('id_retur', $rjIds)->delete('tbrp_retur_penjualan_detail');
                }
                $this->db->where_in('id_retur', $rjIds)->delete('tbrp_retur_penjualan_header');
                $deletedErp['retur_jual'] = count($rjIds);
            }
        }

        // 5. Hapus sample Retur Pembelian
        if ($this->db->table_exists('tb_retur_pembelian')) {
            $rbIds = array_column(
                $this->db->select('id_retur_pembelian')
                    ->from('tb_retur_pembelian')
                    ->like('no_retur_pembelian', 'TEST-', 'after')
                    ->get()
                    ->result_array(),
                'id_retur_pembelian'
            );
            if (!empty($rbIds)) {
                if ($this->db->table_exists('tb_retur_pembelian_detail')) {
                    $this->db->where_in('id_retur_pembelian', $rbIds)->delete('tb_retur_pembelian_detail');
                }
                $this->db->where_in('id_retur_pembelian', $rbIds)->delete('tb_retur_pembelian');
                $deletedErp['retur_beli'] = count($rbIds);
            }
        }

        // 6. Hapus item sample TEST-* di tb_ics_daily_item untuk sesi yang masih OPEN (atau seluruh sesi jika resetOpenSessions = true)
        $openSessions = $this->db
            ->select('id')
            ->from('tb_ics_daily_session')
            ->where('status', 'OPEN')
            ->get()
            ->result_array();
        $openSessionIds = array_map('intval', array_column($openSessions, 'id'));

        $deletedIcsItems = 0;
        if ($resetOpenSessions) {
            $this->db->like('no_referensi', 'TEST-', 'after')->delete('tb_ics_daily_item');
            $deletedIcsItems = $this->db->affected_rows();
        } elseif (!empty($openSessionIds)) {
            $this->db
                ->where_in('session_id', $openSessionIds)
                ->like('no_referensi', 'TEST-', 'after')
                ->delete('tb_ics_daily_item');
            $deletedIcsItems = $this->db->affected_rows();
        }

        if ($this->db->trans_status() === false) {
            $err = $this->db->error();
            $this->db->trans_rollback();
            return [
                'status' => false,
                'message' => 'Gagal menghapus data sample: ' . ($err['message'] ?? 'Database error'),
            ];
        }

        $this->db->trans_commit();

        // Hitung ulang ringkasan stok untuk seluruh sesi OPEN agar Qty Transaksi kembali bersih
        foreach ($openSessionIds as $sid) {
            $this->rebuild_stock_summary($sid);
            $this->add_log(
                $sid,
                null,
                'CLEAR_SAMPLE_ERP',
                "Membersihkan data sample testing ERP (LPB: {$deletedErp['lpb']}, DO: {$deletedErp['do']}, Retur Jual: {$deletedErp['retur_jual']}, Retur Beli: {$deletedErp['retur_beli']}, Mutasi: {$deletedErp['mutasi']}) dan {$deletedIcsItems} item ICS.",
                $actor
            );
        }

        $totalErp = array_sum($deletedErp);
        return [
            'status' => true,
            'deleted_erp' => $deletedErp,
            'deleted_erp_total' => $totalErp,
            'deleted_ics_items' => $deletedIcsItems,
            'message' => "Data sample berhasil dihapus ({$totalErp} transaksi ERP dan {$deletedIcsItems} item ICS dibersihkan).",
        ];
    }

    /**
     * Membangun kunci unik barang berdasarkan aturan kategori logistik:
     * - BENIH & OBAT_DENGAN_LOT (default) : Kode Barang + No Lot + Expired Date
     * - OBAT_TANPA_LOT                    : Kode Barang + Expired Date (abaikan No Lot berbeda)
     */
    private function build_item_key($kd_barang, $no_lot, $expired_date, $kategori_logistik = '')
    {
        $kd = strtoupper(trim((string) $kd_barang));
        $exp = $this->normalize_date_ymd($expired_date) ?: '';
        if ($this->is_ignore_lot_category($kategori_logistik)) {
            return $kd . '|__NO_LOT__|' . $exp;
        }
        $lot = strtoupper(trim((string) $no_lot));
        return $kd . '|' . $lot . '|' . $exp;
    }

    /**
     * Mencatat aktivitas ke tabel log audit.
     */
    private function add_log($session_id, $item_id, $action, $description, $actor)
    {
        $this->db->insert('tb_ics_daily_log', [
            'session_id' => (int) $session_id,
            'item_id' => $item_id ? (int) $item_id : null,
            'action' => (string) $action,
            'description' => (string) $description,
            'actor' => (string) $actor,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Menormalkan string waktu ke format HH:MM:SS.
     */
    private function normalize_time_his($value)
    {
        if ($value === null) {
            return null;
        }
        $value = trim((string) $value);
        if (preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', $value, $m)) {
            $h = (int) $m[1];
            $i = (int) $m[2];
            $s = isset($m[3]) ? (int) $m[3] : 0;
            if ($h >= 0 && $h <= 23 && $i >= 0 && $i <= 59 && $s >= 0 && $s <= 59) {
                return sprintf('%02d:%02d:%02d', $h, $i, $s);
            }
        }
        return null;
    }

    /**
     * Menormalkan nilai datetime transaksi, menggunakan jam saat ini jika hanya tanggal.
     */
    private function normalize_datetime_ymdhis($value, $fallbackDate)
    {
        if ($value === null || trim((string) $value) === '') {
            return $fallbackDate . ' 12:00:00';
        }
        $ts = strtotime((string) $value);
        if (!$ts) {
            return $fallbackDate . ' 12:00:00';
        }
        return date('Y-m-d H:i:s', $ts);
    }

    /**
     * Menormalkan berbagai format tanggal menjadi YYYY-MM-DD.
     */
    private function normalize_date_ymd($value)
    {
        if ($value === null) {
            return null;
        }
        $value = trim((string) $value);
        if ($value === '' || $value === '0000-00-00' || $value === '-') {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $value)) {
            $sub = substr($value, 0, 10);
            $dt = DateTime::createFromFormat('Y-m-d', $sub);
            return $dt ? $dt->format('Y-m-d') : null;
        }

        if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $value)) {
            $dt = DateTime::createFromFormat('d/m/Y', $value);
            return $dt ? $dt->format('Y-m-d') : null;
        }

        if (preg_match('/^\d{1,2}-\d{1,2}-\d{4}$/', $value)) {
            $dt = DateTime::createFromFormat('d-m-Y', $value);
            return $dt ? $dt->format('Y-m-d') : null;
        }

        $ts = strtotime($value);
        return $ts ? date('Y-m-d', $ts) : null;
    }
}
