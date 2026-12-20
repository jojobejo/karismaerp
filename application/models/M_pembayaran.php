<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class M_pembayaran extends CI_Model
{
    private $payment_table = 'tbkeu_pembayaran_faktur';

    public function __construct()
    {
        parent::__construct();
        $this->_rename_legacy_payment_table();
        $this->_ensure_payment_table();
        // Dimuat sebelum transaksi pembayaran agar inisialisasi skema tracking
        // Test Market tidak menjalankan DDL di tengah transaksi.
        $this->load->model('M_TestMarket');
        $this->db->query("ALTER TABLE tbkeu_pembayaran_faktur MODIFY COLUMN metode_pembayaran VARCHAR(100) NULL");
    }

    private function _rename_legacy_payment_table()
    {
        if (!$this->db->table_exists('tbkeu_pembayaran_faktur') && $this->db->table_exists('tbso_pembayaran_faktur')) {
            $this->db->query('RENAME TABLE tbso_pembayaran_faktur TO tbkeu_pembayaran_faktur');
        }
    }

    private function _ensure_payment_table()
    {
        $this->load->dbforge();

        if ($this->db->table_exists($this->payment_table)) {
            foreach ([
                'jumlah_diskon' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '16,2',
                    'default'    => 0,
                    'after'      => 'jumlah_pembayaran',
                ],
                'qty_konsinyasi' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,3',
                    'null'       => true,
                    'after'      => 'jumlah_diskon',
                ],
                'kd_barang' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'null'       => true,
                    'after'      => 'qty_konsinyasi',
                ],
                'id_settlement' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'null'       => true,
                    'after'      => 'kd_barang',
                ],
                'id_faktur_detail' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'null'       => true,
                    'after'      => 'id_settlement',
                ],
                'qty_realisasi' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,3',
                    'null'       => true,
                    'after'      => 'id_faktur_detail',
                ],
                'tanggal_bg_cair' => [
                    'type'  => 'DATE',
                    'null'  => true,
                    'after' => 'metode_pembayaran',
                ],
                'no_bg' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'null'       => true,
                    'after'      => 'tanggal_bg_cair',
                ],
                'nama_bank' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                    'after'      => 'no_bg',
                ],
                'cara_pembayaran' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'null'       => true,
                    'after'      => 'nama_bank',
                ],
                'status_bg' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'default'    => 'not_bg',
                    'null'       => false,
                    'after'      => 'tanggal_bg_cair',
                ],
                'bg_cair_by' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                    'after'      => 'status_bg',
                ],
                'bg_cair_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                    'after' => 'bg_cair_by',
                ],
                'status_kasir' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'default'    => 'valid',
                    'null'       => false,
                    'after'      => 'status_bg',
                ],
                'kasir_approved_by' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                    'after'      => 'status_kasir',
                ],
                'kasir_approved_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                    'after' => 'kasir_approved_by',
                ],
                'status' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'default'    => 'POSTED',
                    'null'       => false,
                    'after'      => 'kasir_approved_at',
                ],
                'unpost_by' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                    'after'      => 'status',
                ],
                'unpost_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                    'after' => 'unpost_by',
                ],
                'no_faktur_konsinyasi' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'null'       => true,
                    'after'      => 'no_faktur',
                ],
                'skema_potongan_z' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'default'    => 0,
                    'null'       => false,
                    'after'      => 'jumlah_diskon',
                ],
                'unpost_reason' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'unpost_at',
                ],
            ] as $field => $definition) {
                if (!$this->db->field_exists($field, $this->payment_table)) {
                    $this->dbforge->add_column($this->payment_table, [$field => $definition]);
                }
            }
            $this->db
                ->where("LOWER(COALESCE(metode_pembayaran, '')) = 'bg'", null, false)
                ->where('status_bg', 'not_bg')
                ->update($this->payment_table, ['status_bg' => 'pending']);
            return;
        }

        $this->dbforge->add_field([
            'id_pembayaran' => [
                'type'           => 'INT',
                'constraint'     => 10,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'id_faktur' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'no_faktur' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
            ],
            'no_faktur_konsinyasi' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],
            'tanggal_pembayaran' => [
                'type' => 'DATE',
            ],
            'jumlah_pembayaran' => [
                'type'       => 'DECIMAL',
                'constraint' => '16,2',
                'default'    => 0,
            ],
            'jumlah_diskon' => [
                'type'       => 'DECIMAL',
                'constraint' => '16,2',
                'default'    => 0,
            ],
            'skema_potongan_z' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 0,
            ],
            'metode_pembayaran' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'cara_pembayaran' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],
            'tanggal_bg_cair' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'status_bg' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'not_bg',
            ],
            'bg_cair_by' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'bg_cair_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'status_kasir' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'valid',
            ],
            'kasir_approved_by' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'kasir_approved_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'POSTED',
            ],
            'unpost_by' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'unpost_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'unpost_reason' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'keterangan' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'create_by' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'create_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->dbforge->add_key('id_pembayaran', true);
        $this->dbforge->add_key('id_faktur');
        $this->dbforge->add_key('no_faktur');
        $this->dbforge->create_table($this->payment_table, true);
    }

    private function _total_tagihan_sql()
    {
        return "
            SELECT
                id_faktur,
                COALESCE(SUM(total_harga), 0) AS total_tagihan
            FROM tbso_faktur_detail
            GROUP BY id_faktur
        ";
    }

    private function _total_pembayaran_sql()
    {
        return "
            SELECT
                id_faktur,
                COALESCE(SUM(
                    CASE
                        WHEN COALESCE(status, 'POSTED') IN ('UNPOST', 'DRAFT') THEN 0
                        WHEN COALESCE(status_bg, 'not_bg') = 'pending' THEN 0
                        WHEN COALESCE(status_kasir, 'valid') = 'pending_kasir' THEN 0
                        ELSE (jumlah_pembayaran + jumlah_diskon)
                    END
                ), 0) AS total_pembayaran,
                COALESCE(SUM(
                    CASE
                        WHEN COALESCE(status, 'POSTED') IN ('UNPOST', 'DRAFT') THEN 0
                        WHEN COALESCE(status_bg, 'not_bg') = 'pending' THEN (jumlah_pembayaran + jumlah_diskon)
                        ELSE 0
                    END
                ), 0) AS total_bg_pending,
                MIN(
                    CASE
                        WHEN COALESCE(status, 'POSTED') IN ('UNPOST', 'DRAFT') THEN NULL
                        WHEN COALESCE(status_bg, 'not_bg') = 'pending' THEN id_pembayaran
                        ELSE NULL
                    END
                ) AS id_pembayaran_bg_pending
            FROM {$this->payment_table}
            GROUP BY id_faktur
        ";
    }

    private function _nama_barang_sql()
    {
        return "
            SELECT
                id_faktur,
                GROUP_CONCAT(DISTINCT nama_barang ORDER BY nama_barang ASC SEPARATOR ', ') AS nama_barang
            FROM tbso_faktur_detail
            GROUP BY id_faktur
        ";
    }

    private function _tanggal_selesai_do_expr()
    {
        if ($this->db->field_exists('tanggal_selesai_do', 'tbso_faktur_penjualan')) {
            return 'COALESCE(f.tanggal_selesai_do, f.update_at, f.tanggal_faktur)';
        }
        if ($this->db->field_exists('selesai_do_at', 'tbso_faktur_penjualan')) {
            return 'COALESCE(f.selesai_do_at, f.update_at, f.tanggal_faktur)';
        }
        if ($this->db->field_exists('update_at', 'tbso_faktur_penjualan')) {
            return 'COALESCE(f.update_at, f.tanggal_faktur)';
        }
        return 'f.tanggal_faktur';
    }

    private function _select_invoice_summary()
    {
        $tanggal_selesai_do = $this->_tanggal_selesai_do_expr();
        $cara_pembayaran_select = $this->db->field_exists('cara_pembayaran', 'tbso_faktur_penjualan')
            ? "COALESCE(f.cara_pembayaran, '') AS cara_pembayaran"
            : "'' AS cara_pembayaran";
        $is_test_market_select = $this->db->field_exists('is_test_market', 'tbso_faktur_penjualan')
            ? 'f.is_test_market'
            : '(0) AS is_test_market';
        $is_split_parent_select = $this->db->field_exists('is_split_parent', 'tbso_faktur_penjualan')
            ? 'COALESCE(f.is_split_parent, 0) AS is_split_parent'
            : '(0) AS is_split_parent';
        // Hitung jumlah faktur pecahan H untuk faktur Z induk
        $total_pecahan_h_select = $this->db->table_exists('tbso_faktur_z_pecah')
            ? "(SELECT COUNT(*) FROM tbso_faktur_z_pecah pzh WHERE pzh.parent_id_faktur = f.id_faktur AND pzh.status != 'cancelled') AS total_pecahan_h"
            : '(0) AS total_pecahan_h';
        $has_pengajuan_od = $this->db->table_exists('tb_pengajuan_od_faktur') && $this->db->table_exists('tb_pengajuan_od');
        $tempo_lama_select = $has_pengajuan_od
            ? "(
                SELECT po_f.tempo_lama
                FROM tb_pengajuan_od_faktur po_f
                JOIN tb_pengajuan_od po ON po.id = po_f.id_pengajuan
                WHERE po.status = 'approved' AND po_f.id_faktur = f.id_faktur
                ORDER BY po.id DESC
                LIMIT 1
            ) AS tempo_lama"
            : "(NULL) AS tempo_lama";

        $this->db->select("
            f.id_faktur,
            f.no_faktur,
            f.id_so,
            f.no_so,
            f.gudang_id,
            {$is_test_market_select},
            {$is_split_parent_select},
            {$total_pecahan_h_select},
            f.kd_customer,
            COALESCE(NULLIF(f.customer_name, ''), c.nama_customer, '-') AS nama_customer,
            c.nama_kios,
            c.regional,
            c.kd_rute,
            f.tanggal_faktur,
            f.tanggal_jatuh_tempo,
            f.tempo,
            f.jtempo,
            {$tempo_lama_select},
            {$cara_pembayaran_select},
            {$tanggal_selesai_do} AS tanggal_selesai_do,
            f.status,
            COALESCE(ft.total_tagihan, 0) AS total_tagihan,
            COALESCE(fp.total_pembayaran, 0) AS total_pembayaran,
            COALESCE(fp.total_bg_pending, 0) AS total_bg_pending,
            fp.id_pembayaran_bg_pending,
            GREATEST(COALESCE(ft.total_tagihan, 0) - COALESCE(fp.total_pembayaran, 0), 0) AS sisa_tagihan,
            CASE
                WHEN COALESCE(fp.total_pembayaran, 0) >= COALESCE(ft.total_tagihan, 0)
                    AND COALESCE(ft.total_tagihan, 0) > 0 THEN 'lunas'
                WHEN COALESCE(fp.total_pembayaran, 0) > 0 THEN 'sebagian'
                ELSE 'belum_lunas'
            END AS status_pembayaran,
            DATEDIFF(CURDATE(), DATE(f.tanggal_faktur)) AS hari_overdue,
            DATEDIFF(DATE(f.tanggal_jatuh_tempo), CURDATE()) AS sisa_hari,
            CASE
                WHEN COALESCE(f.jtempo, 0) >= 85 AND COALESCE(f.jtempo, 0) <= 95 THEN 'Overdue 90'
                WHEN COALESCE(f.jtempo, 0) >= 55 AND COALESCE(f.jtempo, 0) <= 65 THEN 'Overdue 60'
                WHEN COALESCE(f.jtempo, 0) >= 25 AND COALESCE(f.jtempo, 0) <= 35 THEN 'Overdue 30'
                WHEN COALESCE(f.jtempo, 0) > 0 THEN CONCAT('Overdue ', COALESCE(f.jtempo, 0))
                ELSE 'Belum overdue'
            END AS status_overdue,
            COALESCE(fnb.nama_barang, '-') AS nama_barang
        ", false);
        $this->db->from('tbso_faktur_penjualan f');
        $this->db->join(
            'tb_customer c',
            'c.kd_customer COLLATE utf8mb4_unicode_ci = f.kd_customer COLLATE utf8mb4_unicode_ci',
            'left',
            false
        );
        $this->db->join('(' . $this->_total_tagihan_sql() . ') ft', 'ft.id_faktur = f.id_faktur', 'left');
        $this->db->join('(' . $this->_total_pembayaran_sql() . ') fp', 'fp.id_faktur = f.id_faktur', 'left');
        $this->db->join('(' . $this->_nama_barang_sql() . ') fnb', 'fnb.id_faktur = f.id_faktur', 'left');
        $this->db->where_in('f.status', ['selesai', 'selesai_do']);

        // Hanya tampilkan Faktur Induk (faktur pecahan/turunan yang memiliki parent_id_faktur tidak ditampilkan di pembayaran)
        if ($this->db->field_exists('parent_id_faktur', 'tbso_faktur_penjualan')) {
            $this->db->where('f.parent_id_faktur IS NULL', null, false);
        }
    }

    public function get_customers_with_unpaid_faktur($keyword = '')
    {
        $invoice_summary_sql = $this->_invoice_summary_sql($keyword);

        $this->db->select("
            x.kd_customer,
            x.nama_customer,
            x.nama_kios,
            COUNT(*) AS total_faktur,
            SUM(x.total_tagihan) AS total_tagihan,
            SUM(x.total_pembayaran) AS total_pembayaran,
            SUM(x.total_bg_pending) AS total_bg_pending,
            SUM(x.sisa_tagihan) AS sisa_tagihan
        ", false);
        $this->db->from('(' . $invoice_summary_sql . ') x');
        $this->db->where('x.sisa_tagihan >', 0);
        $this->db->group_by('x.kd_customer, x.nama_customer, x.nama_kios');
        $this->db->order_by('x.nama_customer', 'ASC');

        $query = $this->db->get();
        if ($query === false) {
            log_message('error', 'Gagal memuat daftar customer dengan faktur belum lunas karena query database tidak berhasil.');
            return [];
        }

        return $query->result_array();
    }

    private function _invoice_summary_sql($keyword = '')
    {
        $this->_select_invoice_summary();
        if ($keyword !== '') {
            $this->db->group_start();
            $this->db->like('f.customer_name', $keyword);
            $this->db->or_like('c.nama_customer', $keyword);
            $this->db->or_like('c.nama_kios', $keyword);
            $this->db->or_like('f.kd_customer', $keyword);
            $this->db->group_end();
        }

        return $this->db->get_compiled_select();
    }

    public function get_unpaid_customer_kd_map(array $kdList = [])
    {
        if (empty($kdList)) {
            return [];
        }

        $kdFilter = array_flip($kdList);

        // Jika filter customer relatif sedikit (<= 200), gunakan filter SQL langsung
        $whereCust = '';
        if (count($kdList) <= 200) {
            $escaped = array_map(function($kd) {
                return $this->db->escape($kd);
            }, $kdList);
            $whereCust = " AND f.kd_customer IN (" . implode(',', $escaped) . ")";
        }

        $sql = "
            SELECT DISTINCT f.kd_customer
            FROM tbso_faktur_penjualan f
            JOIN (" . $this->_total_tagihan_sql() . ") ft ON ft.id_faktur = f.id_faktur
            LEFT JOIN (" . $this->_total_pembayaran_sql() . ") fp ON fp.id_faktur = f.id_faktur
            WHERE f.status IN ('selesai', 'selesai_do')
              AND f.parent_id_faktur IS NULL
              {$whereCust}
              AND (COALESCE(ft.total_tagihan, 0) - COALESCE(fp.total_pembayaran, 0)) > 0
        ";

        $rows = $this->db->query($sql)->result_array();

        $map = [];
        foreach ($rows as $r) {
            $kd = $r['kd_customer'] ?? '';
            if ($kd !== '' && isset($kdFilter[$kd])) {
                $map[$kd] = true;
            }
        }
        return $map;
    }

    public function get_unpaid_faktur_by_customer($kd_customer)
    {
        $this->_select_invoice_summary();
        $this->db->where('f.kd_customer', $kd_customer);
        $this->db->having('sisa_tagihan >', 0);
        $this->db->order_by('tanggal_selesai_do', 'ASC');
        $this->db->order_by('f.tanggal_faktur', 'ASC');

        return $this->db->get()->result_array();
    }

    public function get_faktur_with_payment_history_by_customer($kd_customer)
    {
        $this->_select_invoice_summary();
        $this->db->where('f.kd_customer', $kd_customer);
        $this->db->having("(sisa_tagihan > 0 OR EXISTS (SELECT 1 FROM {$this->payment_table} ph WHERE ph.id_faktur = f.id_faktur))", null, false);
        $this->db->order_by('sisa_tagihan > 0', 'DESC', false);
        $this->db->order_by('tanggal_selesai_do', 'DESC');
        $this->db->order_by('f.tanggal_faktur', 'DESC');

        return $this->db->get()->result_array();
    }

    public function get_all_unpaid_fakturs_kasir($keyword = '')
    {
        $this->_select_invoice_summary();

        if (!empty($keyword)) {
            $this->db->group_start();
            $this->db->like('f.no_faktur', $keyword);
            $this->db->or_like('f.no_so', $keyword);
            $this->db->or_like('c.nama_customer', $keyword);
            $this->db->or_like('c.kd_customer', $keyword);
            $this->db->group_end();
        }

        $this->db->having('sisa_tagihan >', 0);
        $this->db->order_by('tanggal_selesai_do', 'ASC');
        $this->db->order_by('f.tanggal_faktur', 'ASC');

        return $this->db->get()->result_array();
    }

    public function get_all_unpaid_fakturs()
    {
        $this->_select_invoice_summary();
        
        $this->db->group_start();
        $this->db->where('f.jtempo >', 0);
        $this->db->or_where('f.tempo >', 0);
        $this->db->group_end();

        $this->db->having('sisa_tagihan >', 0);
        $this->db->order_by('tanggal_selesai_do', 'ASC');
        $this->db->order_by('f.tanggal_faktur', 'ASC');

        return $this->db->get()->result_array();
    }

    public function get_faktur_summary($identifier)
    {
        $this->_select_invoice_summary();
        if (is_numeric($identifier) && (int)$identifier == $identifier) {
            $this->db->where('f.id_faktur', (int)$identifier);
        } else {
            $this->db->where('f.no_faktur', $identifier);
        }

        return $this->db->get()->row_array();
    }

    public function get_payment_history($id_faktur, $only_posted = false)
    {
        if ($this->db->table_exists('tbkeu_jurnal')) {
            $this->db
                ->select('p.*, MAX(j.id_jurnal) AS id_jurnal, MAX(j.nomor_jurnal) AS nomor_jurnal, MAX(j.status) AS status_jurnal')
                ->from($this->payment_table . ' p')
                ->join('tbkeu_jurnal j', 'j.source_module = "KEUANGAN" AND (j.source_id = CAST(p.id_pembayaran AS CHAR) OR CAST(j.source_id AS UNSIGNED) = p.id_pembayaran)', 'left')
                ->where('p.id_faktur', (int)$id_faktur);

            if ($only_posted && $this->db->field_exists('status', $this->payment_table)) {
                $this->db->where("COALESCE(p.status, 'POSTED') = 'POSTED'");
            }

            return $this->db
                ->group_by('p.id_pembayaran')
                ->order_by('p.tanggal_pembayaran', 'DESC')
                ->order_by('p.id_pembayaran', 'DESC')
                ->get()
                ->result_array();
        }

        $this->db->where('id_faktur', (int)$id_faktur);
        if ($only_posted && $this->db->field_exists('status', $this->payment_table)) {
            $this->db->where("COALESCE(status, 'POSTED') = 'POSTED'");
        }

        return $this->db
            ->order_by('tanggal_pembayaran', 'DESC')
            ->order_by('id_pembayaran', 'DESC')
            ->get($this->payment_table)
            ->result_array();
    }

    public function get_pending_bg_payment($id_faktur)
    {
        return $this->db
            ->where('id_faktur', (int)$id_faktur)
            ->where('status_bg', 'pending')
            ->order_by('tanggal_pembayaran', 'ASC')
            ->order_by('id_pembayaran', 'ASC')
            ->limit(1)
            ->get($this->payment_table)
            ->row_array();
    }

    private function _filter_payment_columns(array $data)
    {
        if (!$this->db->table_exists($this->payment_table)) {
            return $data;
        }
        $valid_fields = array_flip($this->db->list_fields($this->payment_table));
        return array_intersect_key($data, $valid_fields);
    }

    public function insert_payment($data)
    {
        $this->_ensure_payment_table();
        $insert_data = $this->_filter_payment_columns($data);

        $this->db->trans_start();
        $this->db->insert($this->payment_table, $insert_data);
        $id_pembayaran = $this->db->insert_id();

        $is_pending_bg = (($data['status_bg'] ?? '') === 'pending');
        $is_pending_kasir = (($data['status_kasir'] ?? 'valid') === 'pending_kasir');

        if (!$is_pending_bg && !$is_pending_kasir && $this->db->table_exists('tbkeu_jurnal') && $this->db->table_exists('tbkeu_jurnal_detail')) {
            if (!$this->_realize_test_market_payment($id_pembayaran, $data)) {
                $this->db->trans_rollback();
                return false;
            }
            $this->load->model('M_Journal');
            $this->M_Journal->post_jurnal_penjualan_konsinyasi($id_pembayaran, $data);
            if (!$this->M_Journal->post_jurnal_pembayaran($id_pembayaran, $data)) {
                $this->db->trans_rollback();
                return false;
            }
        }

        $this->db->trans_complete();
        return $this->db->trans_status();
    }

    public function get_payment($id_pembayaran)
    {
        return $this->db
            ->where('id_pembayaran', (int)$id_pembayaran)
            ->get($this->payment_table)
            ->row_array();
    }

    public function mark_bg_cair($id_pembayaran, $user, $update_data = [])
    {
        $this->db->trans_start();
        $this->db->where('id_pembayaran', (int)$id_pembayaran);
        $payload = array_merge($update_data, [
            'status_bg'  => 'cair',
            'bg_cair_by' => $user,
            'bg_cair_at' => date('Y-m-d H:i:s'),
        ]);
        $success = $this->db->update($this->payment_table, $payload);

        if ($success) {
            $payment = $this->get_payment($id_pembayaran);
            if ($payment && $this->db->table_exists('tbkeu_jurnal') && $this->db->table_exists('tbkeu_jurnal_detail')) {
                if (!$this->_realize_test_market_payment($id_pembayaran, $payment)) {
                    $this->db->trans_rollback();
                    return false;
                }
                $this->load->model('M_Journal');
                $this->M_Journal->post_jurnal_penjualan_konsinyasi($id_pembayaran, $payment);
                if (!$this->M_Journal->post_jurnal_pembayaran($id_pembayaran, $payment)) {
                    $this->db->trans_rollback();
                    return false;
                }
            }
        }
        $this->db->trans_complete();
        return $success && $this->db->trans_status();
    }

    /**
     * Get available return balance (saldo retur) for a customer
     */
    public function get_customer_saldo_retur($kd_customer)
    {
        // 1. Get total completed / active returns after Dirut approval (only for tipe 'biasa')
        $this->db->select('SUM(d.qty_retur * d.harga_satuan) AS total_retur');
        $this->db->from('tbrp_retur_penjualan_header h');
        $this->db->join('tbrp_retur_penjualan_detail d', 'd.id_retur = h.id_retur');
        $this->db->where('h.kd_customer', $kd_customer);
        $this->db->where_in('h.status_retur', ['menunggu_collection', 'menunggu_kasir', 'selesai']);
        $this->db->where('h.tipe_retur', 'biasa');
        $total_retur = (float)$this->db->get()->row()->total_retur;

        // 2. Get total return used in payments
        $this->db->select('SUM(p.jumlah_pembayaran) AS total_used');
        $this->db->from($this->payment_table . ' p');
        $this->db->join('tbso_faktur_penjualan f', 'f.id_faktur = p.id_faktur');
        $this->db->where('f.kd_customer', $kd_customer);
        if ($this->db->field_exists('status', $this->payment_table)) {
            $this->db->where("COALESCE(p.status, 'POSTED') NOT IN ('UNPOST', 'DRAFT')");
        }
        $this->db->group_start();
        $this->db->where('p.metode_pembayaran', 'retur');
        $this->db->or_where('p.metode_pembayaran', 'Q Hutang Non Dagang');
        $this->db->or_where('p.metode_pembayaran', 'Q Hutang Non Dagang (Retur Penjualan yg blm dipot)');
        $this->db->or_like('p.metode_pembayaran', 'Retur Penjualan yg blm dipot');
        $this->db->group_end();
        $total_used = (float)$this->db->get()->row()->total_used;

        return max(0.0, $total_retur - $total_used);
    }

    public function update_cara_pembayaran($id_faktur, $cara_pembayaran)
    {
        if ($this->db->field_exists('cara_pembayaran', 'tbso_faktur_penjualan')) {
            $this->db->where('id_faktur', (int)$id_faktur);
            return $this->db->update('tbso_faktur_penjualan', ['cara_pembayaran' => $cara_pembayaran]);
        }
        return false;
    }

    public function get_recent_payments($keyword = '', $limit = 50)
    {
        $this->db->select("p.*, c.nama_customer, c.kd_customer,
            j.id_jurnal, j.nomor_jurnal, j.status AS status_jurnal,
            CASE
                WHEN COALESCE(p.status, 'POSTED') = 'POSTED'
                 AND p.id_pembayaran = (
                    SELECT MAX(px.id_pembayaran)
                    FROM {$this->payment_table} px
                    WHERE COALESCE(px.status, 'POSTED') = 'POSTED'
                 ) THEN 1 ELSE 0
            END AS can_unpost", false);
        $this->db->from($this->payment_table . ' p');
        $this->db->join('tbso_faktur_penjualan f', 'f.id_faktur = p.id_faktur', 'left');
        $this->db->join(
            'tb_customer c',
            'c.kd_customer COLLATE utf8mb4_unicode_ci = f.kd_customer COLLATE utf8mb4_unicode_ci',
            'left',
            false
        );
        $this->db->join('(SELECT source_id, MAX(id_jurnal) AS id_jurnal FROM tbkeu_jurnal WHERE source_module = "KEUANGAN" AND source_type = "PEMBAYARAN_FAKTUR" GROUP BY source_id) jm', 'CAST(jm.source_id AS UNSIGNED) = p.id_pembayaran', 'left', false);
        $this->db->join('tbkeu_jurnal j', 'j.id_jurnal = jm.id_jurnal', 'left');
        
        if ($keyword !== '') {
            $this->db->group_start();
            $this->db->like('p.no_faktur', $keyword);
            $this->db->or_like('c.nama_customer', $keyword);
            $this->db->or_like('p.metode_pembayaran', $keyword);
            $this->db->group_end();
        }
        
        $this->db->order_by('p.tanggal_pembayaran', 'DESC');
        $this->db->order_by('p.id_pembayaran', 'DESC');
        $this->db->limit($limit);
        
        return $this->db->get()->result_array();
    }

    public function get_due_pending_payments()
    {
        return $this->db
            ->select('p.*, c.nama_customer, c.kd_customer')
            ->from($this->payment_table . ' p')
            ->join('tbso_faktur_penjualan f', 'f.id_faktur = p.id_faktur', 'left')
            ->join(
                'tb_customer c',
                'c.kd_customer COLLATE utf8mb4_unicode_ci = f.kd_customer COLLATE utf8mb4_unicode_ci',
                'left',
                false
            )
            ->where('p.status_bg', 'pending')
            ->where('p.tanggal_bg_cair <=', date('Y-m-d'))
            ->order_by('p.tanggal_bg_cair', 'ASC')
            ->get()
            ->result_array();
    }

    public function get_pending_kasir_payments()
    {
        return $this->db
            ->select('p.*, c.nama_customer, c.kd_customer')
            ->from($this->payment_table . ' p')
            ->join('tbso_faktur_penjualan f', 'f.id_faktur = p.id_faktur', 'left')
            ->join(
                'tb_customer c',
                'c.kd_customer COLLATE utf8mb4_unicode_ci = f.kd_customer COLLATE utf8mb4_unicode_ci',
                'left',
                false
            )
            ->where('p.status_kasir', 'pending_kasir')
            ->order_by('p.tanggal_pembayaran', 'ASC')
            ->get()
            ->result_array();
    }

    public function approve_kasir_payment($id_pembayaran, $user)
    {
        $this->db->trans_start();
        $this->db->where('id_pembayaran', (int)$id_pembayaran);
        $success = $this->db->update($this->payment_table, [
            'status_kasir' => 'valid',
            'kasir_approved_by' => $user,
            'kasir_approved_at' => date('Y-m-d H:i:s'),
        ]);

        if ($success) {
            $payment = $this->get_payment($id_pembayaran);
            if ($payment && $this->db->table_exists('tbkeu_jurnal') && $this->db->table_exists('tbkeu_jurnal_detail')) {
                if (!$this->_realize_test_market_payment($id_pembayaran, $payment)) {
                    $this->db->trans_rollback();
                    return false;
                }
                $this->load->model('M_Journal');
                $this->M_Journal->post_jurnal_penjualan_konsinyasi($id_pembayaran, $payment);
                if (!$this->M_Journal->post_jurnal_pembayaran($id_pembayaran, $payment)) {
                    $this->db->trans_rollback();
                    return false;
                }
            }
        }
        $this->db->trans_complete();
        return $success && $this->db->trans_status();
    }

    /**
     * Mengambil semua akun aktif dengan tipe klasifikasi Harta (Asset)
     * dan bertipe kontrol KAS atau BANK untuk opsi Metode Pembayaran
     *
     * @return array
     */
    public function get_harta_accounts()
    {
        if (!$this->db->table_exists('tbkeu_akun')) {
            return [];
        }

        $this->db->select('a.id_akun, a.kode_akun, a.nama_akun, a.tipe_kontrol');
        $this->db->from('tbkeu_akun a');
        if ($this->db->table_exists('tbkeu_klasifikasi_akun')) {
            $this->db->join('tbkeu_klasifikasi_akun k', 'k.id_klasifikasi = a.id_klasifikasi', 'left');
            $this->db->where("(a.id_klasifikasi = 1 OR LOWER(COALESCE(k.nama_klasifikasi, '')) = 'harta' OR k.kode_klasifikasi = '1')", null, false);
        } else {
            $this->db->where('a.id_klasifikasi', 1);
        }

        if ($this->db->field_exists('tipe_kontrol', 'tbkeu_akun')) {
            $this->db->where_in('a.tipe_kontrol', ['KAS', 'BANK', 'kas', 'bank']);
        }

        if ($this->db->field_exists('is_active', 'tbkeu_akun')) {
            $this->db->where('a.is_active', 1);
        }
        if ($this->db->field_exists('tipe_akun', 'tbkeu_akun')) {
            $this->db->where("(a.tipe_akun != 'HEADER' OR a.tipe_akun IS NULL)", null, false);
        }

        $this->db->order_by('a.nama_akun', 'ASC');
        return $this->db->get()->result_array();
    }

    /**
     * Unpost pembayaran faktur dan batalkan jurnal terkait
     *
     * @param int $id_pembayaran
     * @param string $user
     * @param string $reason
     * @return array
     */
    public function unpost_payment($id_pembayaran, $user, $reason = '')
    {
        $id_pembayaran = (int)$id_pembayaran;
        $payment = $this->get_payment($id_pembayaran);

        if (!$payment) {
            return ['success' => false, 'message' => 'Data pembayaran tidak ditemukan.'];
        }

        if (in_array(($payment['status'] ?? 'POSTED'), ['DRAFT', 'UNPOST'], true)) {
            return ['success' => false, 'message' => 'Pembayaran ini sudah berstatus DRAFT.'];
        }

        $latestPostedId = (int)($this->db
            ->select_max('id_pembayaran', 'id_pembayaran')
            ->where("COALESCE(status, 'POSTED') = 'POSTED'", null, false)
            ->get($this->payment_table)
            ->row_array()['id_pembayaran'] ?? 0);
        if ($latestPostedId !== $id_pembayaran) {
            return ['success' => false, 'message' => 'Hanya pembayaran POSTED paling terakhir yang dapat di-unpost.'];
        }

        $this->db->trans_start();

        // 1. Update status pembayaran menjadi UNPOST
        $update_payload = [
            'status'        => 'DRAFT',
            'unpost_by'     => $user,
            'unpost_at'     => date('Y-m-d H:i:s'),
            'unpost_reason' => $reason !== '' ? $reason : null,
        ];
        $this->db->where('id_pembayaran', $id_pembayaran)->update($this->payment_table, $update_payload);

        // 2. Kembalikan status jurnal umum terkait ke DRAFT
        if ($this->db->table_exists('tbkeu_jurnal')) {
            $user_id = (int)($this->session->userdata('id_karyawan') 
                ?: $this->session->userdata('id') 
                ?: $this->session->userdata('id_user') 
                ?: 0);

            $this->db->where('source_module', 'KEUANGAN')
                ->where('source_type', 'PEMBAYARAN_FAKTUR')
                ->group_start()
                    ->where('source_id', (string)$id_pembayaran)
                    ->or_where('source_id', $id_pembayaran)
                ->group_end()
                ->update('tbkeu_jurnal', [
                    'status'      => 'DRAFT',
                    'updated_at'  => date('Y-m-d H:i:s'),
                    'reversed_by' => $user_id > 0 ? $user_id : null,
                    'reversed_at' => date('Y-m-d H:i:s'),
                ]);

            // Pembayaran konsinyasi dapat sekaligus menerbitkan jurnal realisasi
            // penjualan. Jurnal tersebut ikut dibatalkan bersama pembayarannya.
            $this->db->where('source_module', 'SALES')
                ->where_in('source_type', ['FAKTUR_PENJUALAN_KONSINYASI', 'FAKTUR_PENJUALAN_TEST_MARKET'])
                ->group_start()
                    ->where('source_id', ($payment['no_faktur'] ?? '') . '-' . $id_pembayaran)
                    ->or_where('idempotency_key', 'SALES_INVOICE-KONSINYASI-' . ($payment['no_faktur'] ?? '') . '-' . $id_pembayaran)
                    ->or_where('idempotency_key', 'SALES_INVOICE-TESTMARKET-' . ($payment['no_faktur'] ?? '') . '-' . $id_pembayaran)
                ->group_end()
                ->update('tbkeu_jurnal', [
                    'status'      => 'DRAFT',
                    'updated_at'  => date('Y-m-d H:i:s'),
                    'reversed_by' => $user_id > 0 ? $user_id : null,
                    'reversed_at' => date('Y-m-d H:i:s'),
                ]);

            // Sinkronisasi ulang status bayar Faktur Pecahan H jika Faktur Z Induk di-unpost
            if (!empty($payment['id_faktur'])) {
                $this->load->model('M_Journal');
                $this->M_Journal->sync_status_bayar_faktur_h_by_induk((int)$payment['id_faktur']);
            }
        }

        // 3. Reversal Plafon Customer (kurangi kembali plafon yang bertambah saat pembayaran)
        $is_pending_bg = (($payment['status_bg'] ?? '') === 'pending');
        $is_pending_kasir = (($payment['status_kasir'] ?? '') === 'pending_kasir');

        if (!$is_pending_bg && !$is_pending_kasir) {
            $total_bayar = (float)$payment['jumlah_pembayaran'] + (float)($payment['jumlah_diskon'] ?? 0);
            if ($total_bayar > 0) {
                $faktur = $this->db->select('kd_customer')->get_where('tbso_faktur_penjualan', ['id_faktur' => $payment['id_faktur']])->row_array();
                if ($faktur && !empty($faktur['kd_customer'])) {
                    $kd_customer = $faktur['kd_customer'];
                    $customer_check = $this->db->get_where('tb_customer', ['kd_customer' => $kd_customer])->row_array();
                    if ($customer_check && isset($customer_check['plafon_aktif']) && (float)$customer_check['plafon_aktif'] != 1000) {
                        $this->db->set('plafon_aktif', 'plafon_aktif - ' . $total_bayar, false);
                        $this->db->where('kd_customer', $kd_customer);
                        $this->db->update('tb_customer');
                    }
                }
            }
        }
        // 4. Reversal Konsinyasi Settlement. Jika pembayaran parsial sebelumnya
        // memecah settlement, gabungkan kembali qty ke baris sisa di kios.
        if ($this->db->table_exists('tb_konsinyasi_settlement')) {
            $linkedSettlements = $this->db->get_where('tb_konsinyasi_settlement', ['id_pembayaran' => $id_pembayaran])->result_array();
            foreach ($linkedSettlements as $st) {
                if ($st['status'] === 'LAKU' || $st['status'] === 'BILLED') {
                    // Coba kembalikan no_faktur ke nomor asli tanpa suffix -X
                    $origNoFaktur = $st['no_faktur'];
                    if (preg_match('/^(.*?)-\d+$/', (string)$st['no_faktur'], $matches)) {
                        $origNoFaktur = $matches[1];
                    }

                    $this->db
                        ->where('id_settlement !=', (int)$st['id_settlement'])
                        ->where('id_faktur', (int)$st['id_faktur'])
                        ->where('kd_barang', $st['kd_barang'])
                        ->where('no_lot', $st['no_lot'])
                        ->where_in('status', ['DI_KIOS', 'PENDING'])
                        ->where('id_pembayaran IS NULL', null, false)
                        ->like('catatan', 'Sisa titipan di kios setelah pelunasan', 'after')
                        ->order_by('id_settlement', 'DESC');
                    $remainingSettlement = $this->db->get('tb_konsinyasi_settlement')->row_array();

                    if ($remainingSettlement) {
                        $restoredQty = (float)$remainingSettlement['qty_net'] + (float)$st['qty_net'];
                        $sellingPrice = (float)$remainingSettlement['hrg_jual'];
                        $this->db->where('id_settlement', (int)$remainingSettlement['id_settlement'])
                            ->update('tb_konsinyasi_settlement', [
                                'qty_terjual' => $restoredQty,
                                'qty_net' => $restoredQty,
                                'subtotal_jual' => round($restoredQty * $sellingPrice, 2),
                                'no_faktur' => $origNoFaktur,
                                'status' => 'DI_KIOS',
                                'settled_at' => null,
                                'settled_by' => null,
                                'catatan' => 'Qty titipan dipulihkan setelah pembayaran dibatalkan/di-unpost.'
                            ]);

                        // Baris ini merupakan pecahan qty yang sempat dibayar.
                        // Setelah qty dipulihkan ke baris sisa, pecahan harus dihapus.
                        $this->db->where('id_settlement', (int)$st['id_settlement'])
                            ->delete('tb_konsinyasi_settlement');
                    } else {
                        // Pembayaran penuh tidak menghasilkan baris sisa, sehingga
                        // settlement yang sama cukup dikembalikan menjadi titipan.
                        $this->db->where('id_settlement', $st['id_settlement'])->update('tb_konsinyasi_settlement', [
                            'status' => 'DI_KIOS',
                            'id_pembayaran' => null,
                            'no_faktur' => $origNoFaktur,
                            'settled_at' => null,
                            'settled_by' => null,
                            'catatan' => 'Pembayaran dibatalkan/di-unpost, barang kembali berstatus titipan di kios.'
                        ]);
                    }
                }
            }
        }

        // Juga batalkan (CANCELLED) faktur konsinyasi yang terbentuk dari pembayaran ini
        if ($this->db->table_exists('tb_konsinyasi_faktur')) {
            $this->db->where('id_pembayaran', $id_pembayaran)->update('tb_konsinyasi_faktur', [
                'status' => 'CANCELLED'
            ]);
        }

        // Kembalikan alokasi kuantitas batch LPB konsinyasi (FIFO)
        if ($this->db->table_exists('tb_konsinyasi_cogs_allocation')) {
            $this->load->model('M_Konsinyasi');
            $this->M_Konsinyasi->revert_fifo_consignment_cogs($id_pembayaran);
        }

        // Kembalikan barang Test Market ke posisi titipan kios.
        if (!$this->_reverse_test_market_payment($id_pembayaran)) {
            $this->db->trans_rollback();
            return ['success' => false, 'message' => 'Gagal mengembalikan posisi barang Test Market.'];
        }

        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            return ['success' => false, 'message' => 'Gagal melakukan unpost pembayaran pada database.'];
        }

        return [
            'success' => true,
            'message' => 'Pembayaran faktur berhasil di-unpost (status DRAFT). Status jurnal telah dikembalikan ke DRAFT.',
            'id_faktur' => (int)$payment['id_faktur']
        ];
    }

    /**
     * Posting kembali pembayaran faktur yang sebelumnya berstatus UNPOST
     *
     * @param int $id_pembayaran
     * @param string $user
     * @return array
     */
    public function post_payment($id_pembayaran, $user)
    {
        $id_pembayaran = (int)$id_pembayaran;
        $payment = $this->get_payment($id_pembayaran);

        if (!$payment) {
            return ['success' => false, 'message' => 'Data pembayaran tidak ditemukan.'];
        }

        if (($payment['status'] ?? 'POSTED') === 'POSTED') {
            return ['success' => false, 'message' => 'Pembayaran ini sudah berstatus POSTED.'];
        }

        $this->db->trans_start();

        // 1. Update status pembayaran menjadi POSTED
        $this->db->where('id_pembayaran', $id_pembayaran)->update($this->payment_table, [
            'status'        => 'POSTED',
            'unpost_by'     => null,
            'unpost_at'     => null,
            'unpost_reason' => null,
        ]);

        // 2. Update status jurnal menjadi POSTED jika sudah ada, atau generate jika belum
        $is_pending_bg = (($payment['status_bg'] ?? '') === 'pending');
        $is_pending_kasir = (($payment['status_kasir'] ?? '') === 'pending_kasir');

        if (!$is_pending_bg && !$is_pending_kasir && $this->db->table_exists('tbkeu_jurnal')) {
            if (!$this->_realize_test_market_payment($id_pembayaran, $payment)) {
                $this->db->trans_rollback();
                return ['success' => false, 'message' => 'Qty Test Market tidak valid atau melebihi sisa barang di kios.'];
            }
            $user_id = (int)($this->session->userdata('id_karyawan') 
                ?: $this->session->userdata('id') 
                ?: $this->session->userdata('id_user') 
                ?: 0);

            $existing_journal = $this->db->where('source_module', 'KEUANGAN')
                ->group_start()
                    ->where('source_id', (string)$id_pembayaran)
                    ->or_where('source_id', $id_pembayaran)
                ->group_end()
                ->get('tbkeu_jurnal')
                ->row_array();

            if ($existing_journal) {
                // Update seluruh jurnal terkait (Jurnal Asli, Jurnal Q Acak, dan Jurnal A)
                $this->db->where('source_module', 'KEUANGAN')
                    ->where('source_type', 'PEMBAYARAN_FAKTUR')
                    ->group_start()
                        ->where('source_id', (string)$id_pembayaran)
                        ->or_where('source_id', $id_pembayaran)
                    ->group_end()
                    ->update('tbkeu_jurnal', [
                        'status'     => 'POSTED',
                        'posted_by'  => $user_id > 0 ? $user_id : null,
                        'posted_at'  => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);

                if (!empty($payment['id_faktur'])) {
                    $this->load->model('M_Journal');
                    $this->M_Journal->sync_status_bayar_faktur_h_by_induk((int)$payment['id_faktur']);
                }
            } else {
                $this->load->model('M_Journal');
                $this->M_Journal->post_jurnal_penjualan_konsinyasi($id_pembayaran, $payment);
                if (!$this->M_Journal->post_jurnal_pembayaran($id_pembayaran, $payment)) {
                    $this->db->trans_rollback();
                    return false;
                }
            }

            $this->db->where('source_module', 'SALES')
                ->where_in('source_type', ['FAKTUR_PENJUALAN_KONSINYASI', 'FAKTUR_PENJUALAN_TEST_MARKET'])
                ->where('source_id', ($payment['no_faktur'] ?? '') . '-' . $id_pembayaran)
                ->update('tbkeu_jurnal', [
                    'status'     => 'POSTED',
                    'posted_by'  => $user_id > 0 ? $user_id : null,
                    'posted_at'  => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
        }

        // 3. Restore Plafon Customer
        if (!$is_pending_bg && !$is_pending_kasir) {
            $total_bayar = (float)$payment['jumlah_pembayaran'] + (float)($payment['jumlah_diskon'] ?? 0);
            if ($total_bayar > 0) {
                $faktur = $this->db->select('kd_customer')->get_where('tbso_faktur_penjualan', ['id_faktur' => $payment['id_faktur']])->row_array();
                if ($faktur && !empty($faktur['kd_customer'])) {
                    $kd_customer = $faktur['kd_customer'];
                    $customer_check = $this->db->get_where('tb_customer', ['kd_customer' => $kd_customer])->row_array();
                    if ($customer_check && isset($customer_check['plafon_aktif']) && (float)$customer_check['plafon_aktif'] != 1000) {
                        $this->db->set('plafon_aktif', 'plafon_aktif + ' . $total_bayar, false);
                        $this->db->where('kd_customer', $kd_customer);
                        $this->db->update('tb_customer');
                    }
                }
            }
        }

        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            return ['success' => false, 'message' => 'Gagal memposting kembali pembayaran pada database.'];
        }

        return [
            'success' => true,
            'message' => 'Pembayaran faktur berhasil diposting kembali.',
            'id_faktur' => (int)$payment['id_faktur']
        ];
    }

    /**
     * Mengambil detail lengkap pembayaran untuk cetak voucher / bukti kas bank
     *
     * @param int $id_pembayaran
     * @return array|null
     */
    public function get_payment_detail_for_print($id_pembayaran)
    {
        $id_pembayaran = (int)$id_pembayaran;
        $this->db->select('
            p.*,
            f.no_faktur,
            f.tanggal_faktur,
            f.tanggal_jatuh_tempo,
            f.no_so,
            c.kd_customer,
            c.nama_customer,
            c.alamat_kios AS alamat_customer,
            c.telp1 AS no_telp,
            j.nomor_jurnal,
            j.status AS status_jurnal
        ');
        $this->db->from($this->payment_table . ' p');
        $this->db->join('tbso_faktur_penjualan f', 'f.id_faktur = p.id_faktur', 'left');
        $this->db->join(
            'tb_customer c',
            'c.kd_customer COLLATE utf8mb4_unicode_ci = f.kd_customer COLLATE utf8mb4_unicode_ci',
            'left',
            false
        );
        $this->db->join('tbkeu_jurnal j', 'j.source_module = "KEUANGAN" AND (j.source_id = CAST(p.id_pembayaran AS CHAR) OR CAST(j.source_id AS UNSIGNED) = p.id_pembayaran)', 'left');
        $this->db->where('p.id_pembayaran', $id_pembayaran);
        $data = $this->db->get()->row_array();

        if ($data && !empty($data['id_faktur'])) {
            $faktur_summary = $this->get_faktur_summary($data['id_faktur']);
            $data['total_tagihan'] = $faktur_summary['total_tagihan'] ?? 0;
            $data['total_pembayaran_kumulatif'] = $faktur_summary['total_pembayaran'] ?? 0;
            $data['sisa_tagihan'] = $faktur_summary['sisa_tagihan'] ?? 0;
            $data['status_pembayaran_faktur'] = $faktur_summary['status_pembayaran'] ?? '';
        }

        return $data;
    }

    /**
     * Helper rekursif penyebut angka Bahasa Indonesia
     *
     * @param float|int $nilai
     * @return string
     */
    private function _penyebut($nilai)
    {
        $nilai = abs((float)$nilai);
        $huruf = array("", "satu", "dua", "tiga", "empat", "lima", "enam", "tujuh", "delapan", "sembilan", "sepuluh", "sebelas");
        $temp = "";
        if ($nilai < 12) {
            $temp = " " . $huruf[(int)$nilai];
        } else if ($nilai < 20) {
            $temp = $this->_penyebut($nilai - 10) . " belas";
        } else if ($nilai < 100) {
            $temp = $this->_penyebut((int)($nilai / 10)) . " puluh" . $this->_penyebut($nilai % 10);
        } else if ($nilai < 200) {
            $temp = " seratus" . $this->_penyebut($nilai - 100);
        } else if ($nilai < 1000) {
            $temp = $this->_penyebut((int)($nilai / 100)) . " ratus" . $this->_penyebut($nilai % 100);
        } else if ($nilai < 2000) {
            $temp = " seribu" . $this->_penyebut($nilai - 1000);
        } else if ($nilai < 1000000) {
            $temp = $this->_penyebut((int)($nilai / 1000)) . " ribu" . $this->_penyebut(fmod($nilai, 1000));
        } else if ($nilai < 1000000000) {
            $temp = $this->_penyebut((int)($nilai / 1000000)) . " juta" . $this->_penyebut(fmod($nilai, 1000000));
        } else if ($nilai < 1000000000000) {
            $temp = $this->_penyebut((int)($nilai / 1000000000)) . " milyar" . $this->_penyebut(fmod($nilai, 1000000000));
        } else if ($nilai < 1000000000000000) {
            $temp = $this->_penyebut((int)($nilai / 1000000000000)) . " trilyun" . $this->_penyebut(fmod($nilai, 1000000000000));
        }
        return $temp;
    }

    /**
     * Konversi angka nominal uang menjadi teks terbilang Bahasa Indonesia
     *
     * @param float|int $nilai
     * @return string
     */
    public function terbilang($nilai)
    {
        $penyebut = trim($this->_penyebut($nilai));
        return empty($penyebut) ? 'Nol Rupiah' : ucwords(strtolower($penyebut)) . ' Rupiah';
    }

    /**
     * Update data draft pembayaran dan langsung posting ke POSTED
     *
     * @param int $id_pembayaran
     * @param array $data
     * @return bool
     */
    public function update_and_post_draft($id_pembayaran, $data)
    {
        $id_pembayaran = (int)$id_pembayaran;
        $existing = $this->get_payment($id_pembayaran);
        if (!$existing) {
            return false;
        }

        $this->db->trans_start();

        $data['status'] = 'POSTED';
        $data['unpost_by'] = null;
        $data['unpost_at'] = null;
        $data['unpost_reason'] = null;

        $update_data = $this->_filter_payment_columns($data);
        $this->db->where('id_pembayaran', $id_pembayaran)->update($this->payment_table, $update_data);

        $is_pending_bg = (($data['status_bg'] ?? '') === 'pending');
        $is_pending_kasir = (($data['status_kasir'] ?? 'valid') === 'pending_kasir');

        if (!$is_pending_bg && !$is_pending_kasir && $this->db->table_exists('tbkeu_jurnal') && $this->db->table_exists('tbkeu_jurnal_detail')) {
            if (!$this->_realize_test_market_payment($id_pembayaran, $data)) {
                $this->db->trans_rollback();
                return false;
            }
            $this->load->model('M_Journal');
            // Hapus seluruh jurnal lama milik id_pembayaran ini (Jurnal Z, Q, dan A) jika pernah ada agar tidak duplikat
            $old_journals = $this->db->select('id_jurnal')
                ->where('source_module', 'KEUANGAN')
                ->where('source_type', 'PEMBAYARAN_FAKTUR')
                ->group_start()
                    ->where('source_id', (string)$id_pembayaran)
                    ->or_where('source_id', $id_pembayaran)
                ->group_end()
                ->get('tbkeu_jurnal')
                ->result_array();

            if (!empty($old_journals)) {
                $old_j_ids = array_column($old_journals, 'id_jurnal');
                $this->db->where_in('id_jurnal', $old_j_ids)->delete('tbkeu_jurnal_detail');
                $this->db->where_in('id_jurnal', $old_j_ids)->delete('tbkeu_jurnal');
            }
            $this->M_Journal->post_jurnal_penjualan_konsinyasi($id_pembayaran, $data);
            if (!$this->M_Journal->post_jurnal_pembayaran($id_pembayaran, $data)) {
                $this->db->trans_rollback();
                return false;
            }
        }

        $this->db->trans_complete();
        return $this->db->trans_status();
    }

    private function _realize_test_market_payment($id_pembayaran, array $payment)
    {
        return $this->M_TestMarket->realize_payment((int)$id_pembayaran, $payment);
    }

    private function _reverse_test_market_payment($id_pembayaran)
    {
        return $this->M_TestMarket->reverse_payment((int)$id_pembayaran);
    }

    /**
     * Hapus data draft pembayaran secara permanen beserta jurnalnya jika ada
     *
     * @param int $id_pembayaran
     * @return array
     */
    public function delete_draft_payment($id_pembayaran)
    {
        $id_pembayaran = (int)$id_pembayaran;
        $payment = $this->get_payment($id_pembayaran);
        if (!$payment) {
            return ['success' => false, 'message' => 'Data pembayaran tidak ditemukan.'];
        }

        $status = strtoupper((string)($payment['status'] ?? 'POSTED'));
        if (!in_array($status, ['DRAFT', 'UNPOST'], true)) {
            return ['success' => false, 'message' => 'Hanya pembayaran berstatus DRAFT yang dapat dihapus. Silakan unpost terlebih dahulu jika ingin menghapus.'];
        }

        $this->db->trans_start();

        // 1. Hapus jurnal terkait jika ada
        if ($this->db->table_exists('tbkeu_jurnal')) {
            $salesSourceId = ($payment['no_faktur'] ?? '') . '-' . $id_pembayaran;
            $journals = $this->db
                ->group_start()
                    ->group_start()
                        ->where('source_module', 'KEUANGAN')
                        ->where('source_type', 'PEMBAYARAN_FAKTUR')
                        ->group_start()
                            ->where('source_id', (string)$id_pembayaran)
                            ->or_where('source_id', $id_pembayaran)
                        ->group_end()
                    ->group_end()
                    ->or_group_start()
                        ->where('source_module', 'SALES')
                        ->where_in('source_type', ['FAKTUR_PENJUALAN_KONSINYASI', 'FAKTUR_PENJUALAN_TEST_MARKET'])
                        ->where('source_id', $salesSourceId)
                    ->group_end()
                ->group_end()
                ->get('tbkeu_jurnal')
                ->result_array();

            foreach ($journals as $j) {
                if ($this->db->table_exists('tbkeu_jurnal_detail')) {
                    $this->db->where('id_jurnal', $j['id_jurnal'])->delete('tbkeu_jurnal_detail');
                }
                $this->db->where('id_jurnal', $j['id_jurnal'])->delete('tbkeu_jurnal');
            }
        }

        // 2. Hapus record pembayaran
        $this->db->where('id_pembayaran', $id_pembayaran)->delete($this->payment_table);

        // 3. Sinkronisasi ulang status bayar Faktur Pecahan H jika Faktur Z Induk terkait
        if (!empty($payment['id_faktur'])) {
            $this->load->model('M_Journal');
            $this->M_Journal->sync_status_bayar_faktur_h_by_induk((int)$payment['id_faktur']);
        }

        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            return ['success' => false, 'message' => 'Gagal menghapus pembayaran dari database.'];
        }

        return [
            'success' => true,
            'message' => 'Draft pembayaran faktur berhasil dihapus secara permanen.',
            'id_faktur' => (int)$payment['id_faktur']
        ];
    }

}
