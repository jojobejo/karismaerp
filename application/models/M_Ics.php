<?php

use JetBrains\PhpStorm\Internal\ReturnTypeContract;

class M_Ics extends CI_Model
{
    private $mutasiStockCodeCache = [];
    private static $mutasiSchemaVerified = false;
    private $tableExistsCache = [];
    private $fieldExistsCache = [];

    private function has_table_cached($table)
    {
        if (!array_key_exists($table, $this->tableExistsCache)) {
            $this->tableExistsCache[$table] = (bool) $this->db->table_exists($table);
        }
        return $this->tableExistsCache[$table];
    }

    private function has_field_cached($field, $table)
    {
        $key = $table . '.' . $field;
        if (!array_key_exists($key, $this->fieldExistsCache)) {
            $this->fieldExistsCache[$key] = (bool) $this->db->field_exists($field, $table);
        }
        return $this->fieldExistsCache[$key];
    }

    private function karyawan_nik_match_sql($karyawanColumn = 'd.nik', $inputerColumn = 'a.inputer')
    {
        return "{$karyawanColumn} COLLATE utf8mb4_unicode_ci = {$inputerColumn} COLLATE utf8mb4_unicode_ci";
    }

    private function pick_value(array $row, array $keys)
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $row) && $row[$key] !== null && $row[$key] !== '') {
                return $row[$key];
            }
        }
        return null;
    }

    private function normalize_date_dmy($value)
    {
        if ($value === null || $value === '') {
            return null;
        }

        $value = trim((string) $value);

        if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $value)) {
            $dt = DateTime::createFromFormat('d/m/Y', $value);
            return $dt ? $dt->format('d/m/Y') : null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $value)) {
            $ts = strtotime($value);
            return $ts ? date('d/m/Y', $ts) : null;
        }

        if (preg_match('/^\d{1,2}-\d{1,2}-\d{4}$/', $value)) {
            $dt = DateTime::createFromFormat('d-m-Y', $value);
            return $dt ? $dt->format('d/m/Y') : null;
        }

        if (is_numeric($value)) {
            $ts = (int) $value;
            if ($ts > 0) {
                return date('d/m/Y', $ts);
            }
        }

        return null;
    }

    private function build_pre_do_payload(array $row, array $columns)
    {
        $has = array_flip($columns);
        $data = [];

        $tgl_inputer = $this->normalize_date_dmy($this->pick_value($row, [
            'tgl_inputer',
            'tgl_transaksi',
            'tanggal',
            'tgl',
            'tgl_po'
        ])) ?: date('d/m/Y');

        $tgl_exp = $this->normalize_date_dmy($this->pick_value($row, [
            'tgl_exp',
            'exp_date',
            'expired',
            'tgl_expired',
            'expired_date'
        ]));

        $kd_faktur = $this->pick_value($row, [
            'kd_po',
            'kd_faktur',
            'kode_faktur',
            'no_faktur',
            'no_po',
            'kode_po'
        ]);

        $kd_barang = $this->pick_value($row, [
            'kd_barang',
            'kode_barang',
            'kode_barang_system',
            'kd_barang_system'
        ]);

        $kd_customer = $this->pick_value($row, [
            'kd_customer',
            'kode_customer',
            'customer_code'
        ]);

        $kd_rute = $this->pick_value($row, [
            'kd_rute',
            'kode_rute',
            'rute'
        ]);

        $kdupdate = $this->pick_value($row, [
            'kdupdate',
            'kd_update',
            'kode_update'
        ]);

        $nama_barang = $this->pick_value($row, [
            'nama_barang',
            'nm_barang',
            'barang'
        ]);

        $qty = $this->pick_value($row, [
            'qty',
            'qty_order',
            'jumlah',
            'qty_po'
        ]);

        $satuan = $this->pick_value($row, [
            'satuan',
            'unit'
        ]);

        $no_lot = $this->pick_value($row, [
            'no_lot',
            'lot_no',
            'nolot'
        ]);

        $nominal_p = $this->pick_value($row, [
            'nominal_p',
            'nominal',
            'harga',
            'hrg_total',
            'hrg_satuan'
        ]);

        $jtempo = $this->pick_value($row, [
            'jtempo',
            'jatuh_tempo',
            'due_date'
        ]);

        if (isset($has['tgl_inputer'])) $data['tgl_inputer'] = $tgl_inputer;
        if (isset($has['kd_faktur'])) $data['kd_faktur'] = $kd_faktur;
        if (isset($has['kode_faktur'])) $data['kode_faktur'] = $kd_faktur;
        if (isset($has['kd_rute'])) $data['kd_rute'] = $kd_rute;
        if (isset($has['kdupdate'])) $data['kdupdate'] = $kdupdate;
        if (isset($has['kd_customer'])) $data['kd_customer'] = $kd_customer;
        if (isset($has['kd_barang'])) $data['kd_barang'] = $kd_barang;
        if (isset($has['kode_barang'])) $data['kode_barang'] = $kd_barang;
        if (isset($has['nama_barang'])) $data['nama_barang'] = $nama_barang;
        if (isset($has['qty'])) $data['qty'] = (int) $qty;
        if (isset($has['satuan'])) $data['satuan'] = $satuan;
        if (isset($has['no_lot'])) $data['no_lot'] = $no_lot ?: '-';
        if (isset($has['tgl_exp'])) $data['tgl_exp'] = $tgl_exp;
        if (isset($has['nominal_p'])) $data['nominal_p'] = $nominal_p;
        if (isset($has['jtempo'])) $data['jtempo'] = $jtempo;

        if (isset($has['upload_sts'])) $data['upload_sts'] = 1;
        if (isset($has['data_sts'])) $data['data_sts'] = 1;
        if (isset($has['barang_sts'])) $data['barang_sts'] = 1;
        if (isset($has['create_at'])) $data['create_at'] = date('Y-m-d H:i:s');

        return $data;
    }

    public function get_pre_do_by_faktur_barang($kd_faktur, $kd_barang, $qty, $no_lot, $tgl_exp)
    {
        return $this->db
            ->where('kd_faktur', $kd_faktur)
            ->where('kd_barang', $kd_barang)
            ->where('qty', $qty)
            ->where('no_lot', $no_lot)
            ->where('tgl_exp', $tgl_exp)
            ->order_by('id', 'DESC')
            ->limit(1)
            ->get('tb_pre_do')
            ->row();
    }

    public function update_pre_do_by_faktur($kd_faktur, $kd_barang, $data)
    {
        return $this->db
            ->where('kd_faktur', $kd_faktur)
            ->where('kd_barang', $kd_barang)
            ->update('tb_pre_do', $data);
    }

    public function sync_pre_do_from_api(array $items)
    {
        $columns = $this->db->list_fields('tb_pre_do');
        $insert_batch = [];
        $inserted = 0;
        $updated = 0;
        $skipped = 0;
        $error = null;

        foreach ($items as $row) {
            if (!is_array($row)) {
                $skipped++;
                continue;
            }

            $data = $this->build_pre_do_payload($row, $columns);

            $kd_faktur = $data['kd_faktur'] ?? null;
            $kd_barang = $data['kd_barang'] ?? null;

            if (!$kd_faktur || !$kd_barang) {
                $skipped++;
                continue;
            }

            $qty = $data['qty'] ?? null;
            $no_lot = $data['no_lot'] ?? null;
            $tgl_exp = $data['tgl_exp'] ?? null;

            $existing = $this->get_pre_do_by_faktur_barang($kd_faktur, $kd_barang, $qty, $no_lot, $tgl_exp);
            if ($existing) {
                $existing_arr = (array) $existing;
                $compare = array_intersect_key($existing_arr, $data);
                $diff = array_diff_assoc($data, $compare);
                if (!empty($diff)) {
                    if (in_array('upload_sts', $columns, true)) {
                        $data['upload_sts'] = 2;
                    }
                    if (in_array('barang_sts', $columns, true)) {
                        $data['barang_sts'] = 1;
                    }
                    $this->update_pre_do_by_faktur($kd_faktur, $kd_barang, $data);
                    $updated++;
                } else {
                    $skipped++;
                }
                continue;
            }

            $insert_batch[] = $data;
        }

        if (!empty($insert_batch)) {
            $ok = $this->db->insert_batch('tb_pre_do', $insert_batch);
            if ($ok === false) {
                $error = $this->db->error();
            } else {
                $inserted = count($insert_batch);
            }
        }

        return [
            'inserted' => $inserted,
            'updated' => $updated,
            'skipped' => $skipped,
            'error' => $error
        ];
    }

    private function normalize_date_ymd($value)
    {
        if ($value === null || $value === '') {
            return null;
        }

        $value = trim((string) $value);
        if ($value === '0000-00-00') {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $value;
        }

        $ts = strtotime($value);
        return $ts ? date('Y-m-d', $ts) : null;
    }

    private function build_pre_po_payload(array $row, array $columns)
    {
        $has = array_flip($columns);
        $data = [];

        $no_po = $this->pick_value($row, ['no_po', 'no_faktur', 'kode_faktur']);
        $kd_po = $this->pick_value($row, ['kd_po', 'kode_po', 'kd_faktur']);
        $tgl_transaksi = $this->normalize_date_ymd($this->pick_value($row, ['tgl_transaksi', 'tanggal', 'tgl']));
        $kd_suplier = $this->pick_value($row, ['kd_suplier', 'kd_supplier', 'suplier']);
        $kd_barang = $this->pick_value($row, ['kd_barang', 'kode_barang', 'kd_barang_system']);
        $satuan = $this->pick_value($row, ['satuan', 'unit']);
        $qty = $this->pick_value($row, ['qty', 'qty_order', 'jumlah']);
        $hrg_satuan = $this->pick_value($row, ['hrg_satuan', 'harga_satuan', 'harga']);
        $harga_total = $this->pick_value($row, ['harga_total', 'hrg_total', 'total']);
        $status = $this->pick_value($row, ['status']);

        if (isset($has['no_po'])) $data['no_po'] = $no_po;
        if (isset($has['kd_po'])) $data['kd_po'] = $kd_po;
        if (isset($has['tgl_transaksi'])) $data['tgl_transaksi'] = $tgl_transaksi;
        if (isset($has['kd_suplier'])) $data['kd_suplier'] = $kd_suplier;
        if (isset($has['kd_barang'])) $data['kd_barang'] = $kd_barang;
        if (isset($has['satuan'])) $data['satuan'] = $satuan;
        if (isset($has['qty'])) $data['qty'] = (int) $qty;
        if (isset($has['hrg_satuan'])) $data['hrg_satuan'] = $hrg_satuan;
        if (isset($has['harga_total'])) $data['harga_total'] = $harga_total;
        if (isset($has['status'])) $data['status'] = $status !== null ? $status : 1;
        if (isset($has['create_at'])) $data['create_at'] = date('Y-m-d H:i:s');

        return $data;
    }

    public function get_pre_po_by_kd_po_barang($kd_po, $kd_barang)
    {
        return $this->db
            ->where('kd_po', $kd_po)
            ->where('kd_barang', $kd_barang)
            ->order_by('id_pre_po', 'DESC')
            ->limit(1)
            ->get('tb_pre_po')
            ->row();
    }

    public function update_pre_po_by_kd_po($kd_po, $kd_barang, $data)
    {
        return $this->db
            ->where('kd_po', $kd_po)
            ->where('kd_barang', $kd_barang)
            ->update('tb_pre_po', $data);
    }

    public function sync_pre_po_from_api(array $items)
    {
        $columns = $this->db->list_fields('tb_pre_po');
        $insert_batch = [];
        $inserted = 0;
        $updated = 0;
        $skipped = 0;
        $error = null;

        foreach ($items as $row) {
            if (!is_array($row)) {
                $skipped++;
                continue;
            }

            $data = $this->build_pre_po_payload($row, $columns);

            $kd_po = $data['kd_po'] ?? null;
            $kd_barang = $data['kd_barang'] ?? null;

            if (!$kd_po || !$kd_barang) {
                $skipped++;
                continue;
            }

            $existing = $this->get_pre_po_by_kd_po_barang($kd_po, $kd_barang);
            if ($existing) {
                $existing_arr = (array) $existing;
                $compare = array_intersect_key($existing_arr, $data);
                $diff = array_diff_assoc($data, $compare);
                if (!empty($diff)) {
                    $this->update_pre_po_by_kd_po($kd_po, $kd_barang, $data);
                    $updated++;
                } else {
                    $skipped++;
                }
                continue;
            }

            $insert_batch[] = $data;
        }

        if (!empty($insert_batch)) {
            $ok = $this->db->insert_batch('tb_pre_po', $insert_batch);
            if ($ok === false) {
                $error = $this->db->error();
            } else {
                $inserted = count($insert_batch);
            }
        }

        return [
            'inserted' => $inserted,
            'updated' => $updated,
            'skipped' => $skipped,
            'error' => $error
        ];
    }

    public function getAllICS()
    {
        return $this->db->get('tb_ics')->result();
    }

    public function insertOpname($data)
    {
        $this->db->insert('tb_ics_opname', $data);
    }

    public function logInput($log)
    {
        $this->db->insert('tb_ics_log', $log);
    }

    public function compareOpname()
    {
        $sql = "SELECT 
                    o.nama_barang, o.exp_date, o.qty AS qty_fisik,
                    i.qty AS qty_saldo,
                    IF(o.qty = i.qty, 'MATCH', 'NOT MATCH') AS status
                FROM tb_ics_opname o
                LEFT JOIN tb_ics i ON o.nama_barang = i.nama_barang AND o.exp_date = i.exp_date";
        return $this->db->query($sql)->result();
    }

    public function getBarangByNama($nama)
    {
        return $this->db->get_where('tb_mbarang', ['nm_barang' => $nama])->row();
    }

    public function getDimensi($nama)
    {
        $barang = $this->getBarangByNama($nama);
        return $barang->p * $barang->l * $barang->t;
    }

    public function getBarangByKode($kd)
    {
        return $this->db->get_where('tbpo_barang', ['kode_barang' => $kd])->row();
    }

    public function updateWilayahByOpname($id, $id_wilayah)
    {
        return $this->db
            ->where('id', $id)
            ->update('tb_saldo_awal', [
                'koordinat_id' => $id_wilayah
            ]);
    }

    public function updateGudangByOpname($opname_id, $id_gudang)
    {
        return $this->db
            ->where('id', $opname_id)
            ->update('tb_saldo_awal', [
                'wilayah_id' => $id_gudang
            ]);
    }



    public function getnmbarang($kd)
    {
        $kd = $this->getBarangByKode($kd);
        return $kd->kd_barang;
    }

    public function list_barang_ics_expdate($pic)
    {
        $where = "";
        if ($pic != "E") {
            $where = "WHERE x.barang_pic = '$pic'";
        }

        return $this->db->query("SELECT		
		mb.kd,
        x.id,
        x.nama_barang,
        x.exp_date,
        COALESCE(x.saldo_awal_qty, 0) AS saldo_awal_qty,
        FLOOR(COALESCE(x.saldo_awal_qty, 0) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS saldo_awal_box,
        MOD(COALESCE(x.saldo_awal_qty, 0), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS saldo_awal_pcs,
        COALESCE(p.qty_in, 0) AS qty_in,
        FLOOR(COALESCE(p.qty_in, 0) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS in_box,
        MOD(COALESCE(p.qty_in, 0), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS in_pcs,
        COALESCE(d.qty_out, 0) AS qty_out,
        FLOOR(COALESCE(d.qty_out, 0) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS out_box,
        MOD(COALESCE(d.qty_out, 0), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS out_pcs,
        COALESCE(rjual.qty_rjual, 0) AS qty_rjual,
        COALESCE(rbeli.qty_rbeli, 0) AS qty_rbeli,
        (
            COALESCE(x.saldo_awal_qty, 0) +
            COALESCE(p.qty_in, 0) -
            COALESCE(d.qty_out, 0) +
            COALESCE(rjual.qty_rjual, 0) -
            COALESCE(rbeli.qty_rbeli, 0)
        ) AS saldo_akhir_qty,
        FLOOR((
            COALESCE(x.saldo_awal_qty, 0) +
            COALESCE(p.qty_in, 0) -
            COALESCE(d.qty_out, 0) +
            COALESCE(rjual.qty_rjual, 0) -
            COALESCE(rbeli.qty_rbeli, 0)
        ) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS saldo_akhir_box,
        MOD((
            COALESCE(x.saldo_awal_qty, 0) +
            COALESCE(p.qty_in, 0) -
            COALESCE(d.qty_out, 0) +
            COALESCE(rjual.qty_rjual, 0) -
            COALESCE(rbeli.qty_rbeli, 0)
        ), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS saldo_akhir_pcs,
        COALESCE(o.qty_opname, 0) AS fisik_ics,
        FLOOR(COALESCE(o.qty_opname, 0) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS fisik_box,
        MOD(COALESCE(o.qty_opname, 0), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS fisik_pcs,
        (
            COALESCE(o.qty_opname, 0) -
            (
                COALESCE(x.saldo_awal_qty, 0) +
                COALESCE(p.qty_in, 0) -
                COALESCE(d.qty_out, 0) +
            COALESCE(rjual.qty_rjual, 0) -
            COALESCE(rbeli.qty_rbeli, 0)
            )
        ) AS qty_selisih,
        FLOOR((
            COALESCE(o.qty_opname, 0) -
            (
                COALESCE(x.saldo_awal_qty, 0) +
                COALESCE(p.qty_in, 0) -
                COALESCE(d.qty_out, 0) +
            COALESCE(rjual.qty_rjual, 0) -
            COALESCE(rbeli.qty_rbeli, 0)
            )
        ) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS selisih_box,
        MOD((
            COALESCE(o.qty_opname, 0) -
            (
                COALESCE(x.saldo_awal_qty, 0) +
                COALESCE(p.qty_in, 0) -
                COALESCE(d.qty_out, 0) +
            COALESCE(rjual.qty_rjual, 0) -
            COALESCE(rbeli.qty_rbeli, 0)
            )
        ), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS selisih_pcs,
        CASE
            WHEN (
                COALESCE(x.saldo_awal_qty, 0) +
                COALESCE(p.qty_in, 0) -
                COALESCE(d.qty_out, 0) +
            COALESCE(rjual.qty_rjual, 0) -
            COALESCE(rbeli.qty_rbeli, 0)
            ) = COALESCE(o.qty_opname, 0)
            THEN 'KLOP'
            ELSE 'TIDAK'
        END AS status_kesesuaian
        FROM (
            SELECT id,nama_barang, exp_date, SUM(qty) AS saldo_awal_qty , barang_pic,kode_barang_zahir
            FROM tb_saldo_awal
            GROUP BY exp_date , kode_barang_zahir
        ) x
        LEFT JOIN (
            SELECT nama_barang, exp_date, SUM(qty) AS qty_in , kd_barang
            FROM tb_ics_po
            GROUP BY exp_date , kd_barang
        ) p ON p.kd_barang = x.kode_barang_zahir AND p.exp_date = x.exp_date
        LEFT JOIN (
            SELECT nama_barang, exp_date, SUM(qty) AS qty_out , kd_barang
            FROM tb_ics_do
            GROUP BY exp_date,kd_barang
        ) d ON d.kd_barang = x.kode_barang_zahir AND d.exp_date = x.exp_date
        LEFT JOIN (
            SELECT nama_barang, exp_date, SUM(qty) AS qty_opname,kd_system
            FROM tb_ics
            GROUP BY exp_date , kd_system
        ) o ON o.kd_system = x.kode_barang_zahir AND o.exp_date = x.exp_date
        LEFT JOIN (
            SELECT nama_barang, MAX(kotak) AS kotak, MAX(pcs) AS pcs, MAX(dus) AS dus , kode_barang as kd
            FROM tbpo_barang
            GROUP BY kode_barang
        ) mb ON mb.kd = x.kode_barang_zahir
        LEFT JOIN (
            SELECT kd_faktur , kd_barang , tgl_expired , SUM(qty) as qty_rjual 
            FROM tb_detail_retur_barang
            WHERE retur_type = '2' AND status_data = '1'
            GROUP BY kd_barang , tgl_expired
        ) rjual ON rjual.kd_barang = x.kode_barang_zahir AND rjual.tgl_expired = x.exp_date
        LEFT JOIN (
            SELECT kd_faktur , kd_barang , tgl_expired , SUM(qty) as qty_rbeli 
            FROM tb_detail_retur_barang
            WHERE retur_type = '1' AND status_data = '1'
            GROUP BY kd_barang , tgl_expired
        ) rbeli ON rbeli.kd_barang = x.kode_barang_zahir AND rbeli.tgl_expired = x.exp_date
        $where
        ORDER BY x.nama_barang, x.exp_date")->result();
    }

    public function list_barang_ics_allbarang($pic)
    {
        $where = "";
        if ($pic != "E") {
            $where = "WHERE x.barang_pic = '$pic'";
        }

        return $this->db->query("SELECT
        x.id,
        x.nama_barang,
        COALESCE(x.saldo_awal_qty, 0) AS saldo_awal_qty,
        FLOOR(COALESCE(x.saldo_awal_qty, 0) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS saldo_awal_box,
        MOD(COALESCE(x.saldo_awal_qty, 0), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS saldo_awal_pcs,
        COALESCE(p.qty_in, 0) AS qty_in,
        FLOOR(COALESCE(p.qty_in, 0) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS in_box,
        MOD(COALESCE(p.qty_in, 0), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS in_pcs,
        COALESCE(d.qty_out, 0) AS qty_out,
        FLOOR(COALESCE(d.qty_out, 0) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS out_box,
        MOD(COALESCE(d.qty_out, 0), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS out_pcs,
        (
            COALESCE(x.saldo_awal_qty, 0) +
            COALESCE(p.qty_in, 0) -
            COALESCE(d.qty_out, 0)
        ) AS saldo_akhir_qty,
        FLOOR((
            COALESCE(x.saldo_awal_qty, 0) +
            COALESCE(p.qty_in, 0) -
            COALESCE(d.qty_out, 0)
        ) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS saldo_akhir_box,
        MOD((
            COALESCE(x.saldo_awal_qty, 0) +
            COALESCE(p.qty_in, 0) -
            COALESCE(d.qty_out, 0)
        ), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS saldo_akhir_pcs,
        COALESCE(o.qty_opname, 0) AS fisik_ics,
        FLOOR(COALESCE(o.qty_opname, 0) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS fisik_box,
        MOD(COALESCE(o.qty_opname, 0), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS fisik_pcs,
        (
            COALESCE(o.qty_opname, 0) -
            (
                COALESCE(x.saldo_awal_qty, 0) +
                COALESCE(p.qty_in, 0) -
                COALESCE(d.qty_out, 0)
            )
        ) AS qty_selisih,
        FLOOR((
            COALESCE(o.qty_opname, 0) -
            (
                COALESCE(x.saldo_awal_qty, 0) +
                COALESCE(p.qty_in, 0) -
                COALESCE(d.qty_out, 0)
            )
        ) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS selisih_box,
        MOD((
            COALESCE(o.qty_opname, 0) -
            (
                COALESCE(x.saldo_awal_qty, 0) +
                COALESCE(p.qty_in, 0) -
                COALESCE(d.qty_out, 0)
            )
        ), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS selisih_pcs,
        CASE
            WHEN (
                COALESCE(x.saldo_awal_qty, 0) +
                COALESCE(p.qty_in, 0) -
                COALESCE(d.qty_out, 0)
            ) = COALESCE(o.qty_opname, 0)
            THEN 'KLOP'
            ELSE 'TIDAK'
        END AS status_kesesuaian
        FROM (
            SELECT id,nama_barang,SUM(qty) AS saldo_awal_qty,barang_pic,kode_barang_zahir
            FROM tb_saldo_awal
            GROUP BY kode_barang_zahir
        ) x
        LEFT JOIN (
            SELECT nama_barang,SUM(qty) AS qty_in , kd_barang 
            FROM tb_ics_po
            GROUP BY kd_barang
        ) p ON p.kd_barang = x.kode_barang_zahir
        LEFT JOIN (
            SELECT nama_barang,SUM(qty) AS qty_out,kd_barang
            FROM tb_ics_do
            GROUP BY kd_barang
        ) d ON d.kd_barang = x.kode_barang_zahir
        LEFT JOIN (
            SELECT nama_barang,SUM(qty) AS qty_opname, kd_system
            FROM tb_ics
            GROUP BY kd_system, nama_barang
        ) o ON o.kd_system = x.kode_barang_zahir
        LEFT JOIN (
            SELECT nama_barang, MAX(kotak) AS kotak, MAX(pcs) AS pcs, MAX(dus) AS dus , kode_barang as kd_barang
            FROM tbpo_barang
            GROUP BY kode_barang,nama_barang
        ) mb ON mb.kd_barang = x.kode_barang_zahir
        $where
        ORDER BY x.nama_barang;")->result();
    }

    public function get_master_barang_ics()
    {
        return $this->db->query("SELECT 
            a.*,
            IFNULL(s.jumlah_barang, 0) AS jumlah_barang,
            IFNULL(s.pic, '-') AS pic,
            IFNULL(s.kordinat, '-') AS kordinat,
            IFNULL(s.kordinat1, '-') AS kordinat1
            FROM tbpo_barang a
            LEFT JOIN (
            SELECT 
                nama_barang,
                COUNT(*) AS jumlah_barang,
                MAX(barang_pic) AS pic,
                MAX(koordinat_id) AS kordinat
            FROM tb_saldo_awal
            GROUP BY nama_barang
        ) s ON s.nama_barang = a.nama_barang
        ORDER BY a.kd_barang ASC;")->result();
    }

    public function get_barang_detail_by_kd($kd)
    {
        return $this->db->query("SELECT
        a.nm_barang,
        a.kode_barang,
        b.exp_date,
        b.qty,
        b.barang_pic as PIC,
        b.koordinat_id
        FROM tbpo_barang a 
        JOIN tb_saldo_awal b ON b.nama_barang = a.nama_barang
        WHERE a.kode_barang = '$kd'
        ")->result();
    }

    public function edit_mbarang_ics($id, $data)
    {
        $this->db->where('id', $id);
        return $this->db->update('tbpo_barang', $data);
    }

    public function get_master_barang_log()
    {
        return $this->db->query("SELECT
        a.id_barang as id,
        a.nama_barang AS nama_barang,
        b.nama_suplier as nama_suplier,
        a.bhn_aktif as bahan_aktif,
        a.satuan as satuan,
        (a.kotak * a.pcs * a.dus) as dimensi,
        a.berat as berat,
        a.kubikasi as kubikasi
        FROM tbpo_barang a
        LEFT JOIN tb_suplier b ON b.kd_suplier = a.kd_suplier
        ")->result();
    }

    public function get_detail_barang($br)
    {
        return $this->db->query("SELECT
        a.*
        FROM tbpo_barang a
        WHERE a.kode_barang = '$br'
        ")->result();
    }

    public function get_exp_by_kdsys($kd)
    {
        return $this->db->query("SELECT
        a.exp_date
        FROM tb_saldo_awal a
        LEFT JOIN tbpo_barang b ON b.nama_barang = a.nama_barang
        WHERE b.kode_barang = '$kd'
        GROUP BY a.exp_date
        ")->result();
    }

    public function tracking_br_diffrent_by_expdate($kdbarang)
    {
        return $this->db->query("SELECT
            a.id,
            opname.id AS opname_id,
            b.kode_barang as kd_barang,
            (b.kotak * b.pcs * b.dus) AS dimensi,
            a.nama_barang,
            a.exp_date AS expired,
            (COALESCE(sum(a.qty),0) - COALESCE(mutasi.qty_mutasi,0)) AS qty,
            COALESCE(deliv.qty_out, 0) AS do,
            COALESCE(purchase.qty_po, 0) AS po,
            COALESCE(rjual.qty_rjual, 0) AS qty_rjual,
            COALESCE(rbeli.qty_rbeli, 0) AS qty_rbeli,
            ((COALESCE(sum(a.qty),0)-COALESCE(mutasi.qty_mutasi,0)) - COALESCE(deliv.qty_out, 0)) + COALESCE(purchase.qty_po, 0) +
            COALESCE(rjual.qty_rjual, 0) - COALESCE(rbeli.qty_rbeli, 0) AS qty_all,
            COALESCE(opname.qty_opname, 0) - (((a.qty-COALESCE(mutasi.qty_mutasi,0)) - COALESCE(deliv.qty_out, 0)) + COALESCE(purchase.qty_po, 0)) +
            COALESCE(rjual.qty_rjual, 0) - COALESCE(rbeli.qty_rbeli, 0) AS selisih,
            COALESCE(opname.qty_opname, 0) AS ics,
            COALESCE(opname.qty_box,0)AS qty_box,
            COALESCE(opname.qty_pcs,0)AS qty_pcs,
            a.barang_pic as PIC,
            a.wilayah_id as id_gudang,  
			gdg.nama_gudang as nama_gudang,
            kr.nama_wilayah as nama_wilayah,
            IF(
                ((COALESCE(sum(a.qty),0) - COALESCE(mutasi.qty_mutasi,0) - COALESCE(deliv.qty_out, 0)) + COALESCE(purchase.qty_po, 0)) = COALESCE(opname.qty_opname, 0),
                1, 0
            ) AS status
		
        FROM tb_saldo_awal a
        
        JOIN tbpo_barang b ON b.kode_barang = a.kode_barang_zahir                
        LEFT JOIN tb_gudang gdg ON gdg.id_gudang = a.wilayah_id
        LEFT JOIN tb_gudang_wilayah kr ON kr.id_wilayah = a.koordinat_id
        
        LEFT JOIN (
            SELECT kd_barang, nama_barang, exp_date, sum(qty) AS qty_po 
            FROM tb_ics_po
            GROUP BY kd_barang, exp_date
        ) purchase ON purchase.kd_barang = a.kode_barang_zahir AND purchase.exp_date = a.exp_date
        
        LEFT JOIN (
        SELECT kd_barang,nama_barang,exp_date,sum(qty) as qty_out
        FROM tb_ics_do 
        GROUP BY kd_barang,exp_date
    	) deliv ON deliv.kd_barang = a.kode_barang_zahir AND deliv.exp_date = a.exp_date
        
        LEFT JOIN (
        SELECT id,kd_system,nama_barang,exp_date,sum(qty) as qty_opname,qty_box,qty_pcs
        FROM tb_ics
	 	GROUP BY kd_system,exp_date
        ) opname ON opname.kd_system = a.kode_barang_zahir AND opname.exp_date = a.exp_date
        
        LEFT JOIN (
            SELECT kode_barang_zahir,exp_date,sum(qty) as qty_mutasi
            FROM tb_detail_mutasi
            WHERE gdg_mutasi != '2'
            GROUP BY kode_barang_zahir,exp_date
        ) mutasi ON mutasi.kode_barang_zahir = a.kode_barang_zahir AND mutasi.exp_date = a.exp_date
        LEFT JOIN (
        	SELECT kd_retur , kd_barang , SUM(qty) AS qty_rjual , tgl_expired
            FROM tb_detail_retur_barang
            WHERE retur_type = '2' AND status_data = '1'
            GROUP BY kd_barang , tgl_expired
        ) rjual ON rjual.kd_barang = a.kode_barang_zahir AND rjual.tgl_expired = a.exp_date
		LEFT JOIN (
        	SELECT kd_retur , kd_barang , SUM(qty) AS qty_rbeli , tgl_expired
            FROM tb_detail_retur_barang
            WHERE retur_type = '1' AND status_data = '1'
            GROUP BY kd_barang , tgl_expired
        ) rbeli ON rbeli.kd_barang = a.kode_barang_zahir AND rbeli.tgl_expired = a.exp_date
        WHERE a.kode_barang_zahir = '$kdbarang'
        GROUP BY a.kode_barang_zahir, a.exp_date")->result();
    }

    public function get_exp_detail($nama_barang, $exp_date)
    {
        $sql = "SELECT
                a.id,
                a.nama_barang,
                a.exp_date as expired,
                COALESCE(b.dimensi, 0) AS dimensi,
                SUM(a.qty) AS qty,
                COALESCE(pending.qty_pending, 0) AS do,
                COALESCE(purchase.qty_po, 0) AS po,
                COALESCE(opname.qty_opname, 0) AS ics,
                (SUM(a.qty) - COALESCE(pending.qty_pending, 0)) + COALESCE(purchase.qty_po, 0) AS qty_all,
                COALESCE(opname.qty_opname, 0) - ((SUM(a.qty) - COALESCE(pending.qty_pending, 0)) + COALESCE(purchase.qty_po, 0)) AS selisih,
                IF(((SUM(a.qty) - COALESCE(pending.qty_pending, 0)) + COALESCE(purchase.qty_po, 0)) = COALESCE(opname.qty_opname, 0), 1, 0) AS status
            FROM tb_saldo_awal a
            JOIN tb_mbarang b ON b.nm_barang = a.nama_barang
            LEFT JOIN (
                SELECT nama_barang, exp_date, SUM(qty) AS qty_pending
                FROM tb_ics_do
                GROUP BY nama_barang, exp_date
            ) pending ON pending.nama_barang = a.nama_barang AND pending.exp_date = a.exp_date
            LEFT JOIN (
                SELECT nama_barang, exp_date, SUM(qty) AS qty_po
                FROM tb_ics_po
                GROUP BY nama_barang, exp_date
            ) purchase ON purchase.nama_barang = a.nama_barang AND purchase.exp_date = a.exp_date
            LEFT JOIN (
                SELECT nama_barang, exp_date, SUM(qty) AS qty_opname
                FROM tb_ics_opname
                GROUP BY nama_barang, exp_date
            ) opname ON opname.nama_barang = a.nama_barang AND opname.exp_date = a.exp_date
            WHERE a.nama_barang = ? AND a.exp_date = ?
            GROUP BY a.nama_barang, a.exp_date";

        return $this->db->query($sql, [$nama_barang, $exp_date])->result();
    }



    public function list_barang_ics_diffrent_a()
    {
        return $this->db->query("SELECT
        mb.kd,
        x.nama_barang,
        x.exp_date,
        x.kordinat,
        COALESCE(x.saldo_awal_qty, 0) AS saldo_awal_qty,
        FLOOR(COALESCE(x.saldo_awal_qty, 0) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS saldo_awal_box,
        MOD(COALESCE(x.saldo_awal_qty, 0), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS saldo_awal_pcs,
        COALESCE(mutasi.qty_mutasi,0) as qty_mutasi,       
        COALESCE(p.qty_in, 0) AS qty_in,
        FLOOR(COALESCE(p.qty_in, 0) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS in_box,
        MOD(COALESCE(p.qty_in, 0), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS in_pcs,
        COALESCE(rjual.qty_rjual,0) as qty_rjual,
        COALESCE(rbeli.qty_rbeli,0) as qty_rbeli,
        COALESCE(d.qty_out, 0) AS qty_out,
        FLOOR(COALESCE(d.qty_out, 0) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS out_box,
        MOD(COALESCE(d.qty_out, 0), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS out_pcs,
        (
            COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
            COALESCE(p.qty_in, 0) -
            COALESCE(d.qty_out, 0) + 
            COALESCE(rjual.qty_rjual,0) - 
            COALESCE(rbeli.qty_rbeli,0)
        ) AS saldo_akhir_qty,
        FLOOR((
            COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) + 
            COALESCE(p.qty_in, 0) -
            COALESCE(d.qty_out, 0) + 
            COALESCE(rjual.qty_rjual,0) - 
            COALESCE(rbeli.qty_rbeli,0)
        ) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS saldo_akhir_box,
        MOD((
            COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
            COALESCE(p.qty_in, 0) -
            COALESCE(d.qty_out, 0) + 
            COALESCE(rjual.qty_rjual,0) - 
            COALESCE(rbeli.qty_rbeli,0)
        ), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS saldo_akhir_pcs,
        COALESCE(o.qty_opname, 0) AS fisik_ics,
        COALESCE(o.qty_box, 0) AS fisik_box,
        COALESCE(o.qty_pcs, 0)AS fisik_pcs,     
        (
            COALESCE(o.qty_opname, 0) -
            (
                COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
                COALESCE(p.qty_in, 0) -
                COALESCE(d.qty_out, 0) + 
                COALESCE(rjual.qty_rjual,0) - 
                COALESCE(rbeli.qty_rbeli,0)
            )
        ) AS qty_selisih,
        FLOOR((
            COALESCE(o.qty_opname, 0) -
            (
                COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
                COALESCE(p.qty_in, 0) -
                COALESCE(d.qty_out, 0) + 
                COALESCE(rjual.qty_rjual,0) - 
                COALESCE(rbeli.qty_rbeli,0)
            )
        ) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS selisih_box,
        MOD((
            COALESCE(o.qty_opname, 0) -
            (
                COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
                COALESCE(p.qty_in, 0) -
                COALESCE(d.qty_out, 0) + 
                COALESCE(rjual.qty_rjual,0) - 
                COALESCE(rbeli.qty_rbeli,0)
            )
        ), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS selisih_pcs,
        CASE
            WHEN (
                COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
                COALESCE(p.qty_in, 0) -
                COALESCE(d.qty_out, 0) + 
                COALESCE(rjual.qty_rjual,0) - 
                COALESCE(rbeli.qty_rbeli,0)
            ) = COALESCE(o.qty_opname, 0)
            THEN 'KLOP'
            ELSE 'TIDAK'
        END AS status_kesesuaian
    FROM (
        SELECT id, nama_barang, exp_date, SUM(qty) AS saldo_awal_qty, MAX(barang_pic) AS lokasi , MAX(koordinat_id) AS kordinat , kode_barang_zahir
        FROM tb_saldo_awal
        WHERE barang_pic = 'A'
        GROUP BY kode_barang_zahir, exp_date
    ) x
    LEFT JOIN (
        SELECT kd_barang,nama_barang, exp_date, SUM(qty) AS qty_in , lpb_status
        FROM tb_ics_po
        WHERE lpb_status = '2'
        GROUP BY kd_barang, exp_date
    ) p ON p.kd_barang = x.kode_barang_zahir AND p.exp_date = x.exp_date
    LEFT JOIN (
        SELECT kd_barang, nama_barang, exp_date, SUM(qty) AS qty_out
        FROM tb_ics_do
        GROUP BY kd_barang, exp_date
    ) d ON d.kd_barang = x.kode_barang_zahir AND d.exp_date = x.exp_date
    LEFT JOIN (
        SELECT kd_system,nama_barang,exp_date,sum(qty) AS qty_opname,pic,qty_box,qty_pcs
        FROM tb_ics
        WHERE pic = 'A'
        GROUP BY kd_system , exp_date
    ) o ON o.kd_system = x.kode_barang_zahir AND o.exp_date = x.exp_date
    LEFT JOIN (
        SELECT nama_barang, MAX(kotak) AS kotak, MAX(pcs) AS pcs, MAX(dus) AS dus , MAX(kode_barang) AS kd
        FROM tbpo_barang
        GROUP BY kode_barang
    ) mb ON mb.kd = x.kode_barang_zahir
    LEFT JOIN(
    	SELECT nama_barang , kode_barang_zahir , exp_date , sum(qty) as qty_mutasi
        FROM tb_detail_mutasi
        WHERE gdg_mutasi != '2'
        GROUP BY kode_barang_zahir,exp_date
    ) mutasi on mutasi.kode_barang_zahir = x.kode_barang_zahir AND mutasi.exp_date = x.exp_date    
    LEFT JOIN(
        SELECT kd_faktur , kd_barang , no_lot , tgl_expired , sum(qty) as qty_rjual
        FROM tb_detail_retur_barang
        WHERE status_data = '1' AND retur_type = '2'
        GROUP BY kd_barang , tgl_expired
    ) rjual ON rjual.kd_barang = x.kode_barang_zahir AND rjual.tgl_expired = x.exp_date
    LEFT JOIN(
        SELECT kd_faktur , kd_barang , no_lot , tgl_expired , sum(qty) as qty_rbeli
        FROM tb_detail_retur_barang
        WHERE status_data = '1' AND retur_type = '1'
        GROUP BY kd_barang , tgl_expired
    ) rbeli ON rbeli.kd_barang = x.kode_barang_zahir AND rbeli.tgl_expired = x.exp_date
    WHERE (
        COALESCE(o.qty_opname, 0) - 
        ((COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0)) + COALESCE(p.qty_in, 0) - COALESCE(d.qty_out, 0))
    ) != 0
    ORDER BY x.nama_barang, x.exp_date")->result();
    }

    public function list_barang_ics_diffrent_b()
    {
        return $this->db->query("SELECT
        mb.kd,
        x.nama_barang,
        x.exp_date,
        x.kordinat,
        COALESCE(x.saldo_awal_qty, 0) AS saldo_awal_qty,
        FLOOR(COALESCE(x.saldo_awal_qty, 0) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS saldo_awal_box,
        MOD(COALESCE(x.saldo_awal_qty, 0), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS saldo_awal_pcs,
        COALESCE(mutasi.qty_mutasi,0) as qty_mutasi,       
        COALESCE(p.qty_in, 0) AS qty_in,
        FLOOR(COALESCE(p.qty_in, 0) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS in_box,
        MOD(COALESCE(p.qty_in, 0), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS in_pcs,
        COALESCE(rjual.qty_rjual,0) as qty_rjual,
        COALESCE(rbeli.qty_rbeli,0) as qty_rbeli,
        COALESCE(d.qty_out, 0) AS qty_out,
        FLOOR(COALESCE(d.qty_out, 0) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS out_box,
        MOD(COALESCE(d.qty_out, 0), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS out_pcs,
        (
            COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
            COALESCE(p.qty_in, 0) -
            COALESCE(d.qty_out, 0) + 
            COALESCE(rjual.qty_rjual,0) - 
            COALESCE(rbeli.qty_rbeli,0)
        ) AS saldo_akhir_qty,
        FLOOR((
            COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) + 
            COALESCE(p.qty_in, 0) -
            COALESCE(d.qty_out, 0) + 
            COALESCE(rjual.qty_rjual,0) - 
            COALESCE(rbeli.qty_rbeli,0)
        ) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS saldo_akhir_box,
        MOD((
            COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
            COALESCE(p.qty_in, 0) -
            COALESCE(d.qty_out, 0) + 
            COALESCE(rjual.qty_rjual,0) - 
            COALESCE(rbeli.qty_rbeli,0)
        ), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS saldo_akhir_pcs,
        COALESCE(o.qty_opname, 0) AS fisik_ics,
        COALESCE(o.qty_box, 0) AS fisik_box,
        COALESCE(o.qty_pcs, 0)AS fisik_pcs,     
        (
            COALESCE(o.qty_opname, 0) -
            (
                COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
                COALESCE(p.qty_in, 0) -
                COALESCE(d.qty_out, 0) + 
                COALESCE(rjual.qty_rjual,0) - 
                COALESCE(rbeli.qty_rbeli,0)
            )
        ) AS qty_selisih,
        FLOOR((
            COALESCE(o.qty_opname, 0) -
            (
                COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
                COALESCE(p.qty_in, 0) -
                COALESCE(d.qty_out, 0) + 
                COALESCE(rjual.qty_rjual,0) - 
                COALESCE(rbeli.qty_rbeli,0)
            )
        ) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS selisih_box,
        MOD((
            COALESCE(o.qty_opname, 0) -
            (
                COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
                COALESCE(p.qty_in, 0) -
                COALESCE(d.qty_out, 0) + 
                COALESCE(rjual.qty_rjual,0) - 
                COALESCE(rbeli.qty_rbeli,0)
            )
        ), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS selisih_pcs,
        CASE
            WHEN (
                COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
                COALESCE(p.qty_in, 0) -
                COALESCE(d.qty_out, 0) + 
                COALESCE(rjual.qty_rjual,0) - 
                COALESCE(rbeli.qty_rbeli,0)
            ) = COALESCE(o.qty_opname, 0)
            THEN 'KLOP'
            ELSE 'TIDAK'
        END AS status_kesesuaian
    FROM (
        SELECT id, nama_barang, exp_date, SUM(qty) AS saldo_awal_qty, MAX(barang_pic) AS lokasi , MAX(koordinat_id) AS kordinat , kode_barang_zahir
        FROM tb_saldo_awal
        WHERE barang_pic = 'B'
        GROUP BY kode_barang_zahir, exp_date
    ) x
    LEFT JOIN (
        SELECT kd_barang,nama_barang, exp_date, SUM(qty) AS qty_in , lpb_status
        FROM tb_ics_po
        WHERE lpb_status = '2'
        GROUP BY kd_barang, exp_date
    ) p ON p.kd_barang = x.kode_barang_zahir AND p.exp_date = x.exp_date
    LEFT JOIN (
        SELECT kd_barang, nama_barang, exp_date, SUM(qty) AS qty_out
        FROM tb_ics_do
        GROUP BY kd_barang, exp_date
    ) d ON d.kd_barang = x.kode_barang_zahir AND d.exp_date = x.exp_date
    LEFT JOIN (
        SELECT kd_system,nama_barang,exp_date,sum(qty) AS qty_opname,pic,qty_box,qty_pcs
        FROM tb_ics
        WHERE pic = 'B'
        GROUP BY kd_system , exp_date
    ) o ON o.kd_system = x.kode_barang_zahir AND o.exp_date = x.exp_date
    LEFT JOIN (
        SELECT nama_barang, MAX(kotak) AS kotak, MAX(pcs) AS pcs, MAX(dus) AS dus , MAX(kode_barang) AS kd
        FROM tbpo_barang
        GROUP BY kode_barang
    ) mb ON mb.kd = x.kode_barang_zahir
    LEFT JOIN(
    	SELECT nama_barang , kode_barang_zahir , exp_date , sum(qty) as qty_mutasi
        FROM tb_detail_mutasi
        WHERE gdg_mutasi != '2'
        GROUP BY kode_barang_zahir,exp_date
    ) mutasi on mutasi.kode_barang_zahir = x.kode_barang_zahir AND mutasi.exp_date = x.exp_date    
    LEFT JOIN(
        SELECT kd_faktur , kd_barang , no_lot , tgl_expired , sum(qty) as qty_rjual
        FROM tb_detail_retur_barang
        WHERE status_data = '1' AND retur_type = '2'
        GROUP BY kd_barang , tgl_expired
    ) rjual ON rjual.kd_barang = x.kode_barang_zahir AND rjual.tgl_expired = x.exp_date
    LEFT JOIN(
        SELECT kd_faktur , kd_barang , no_lot , tgl_expired , sum(qty) as qty_rbeli
        FROM tb_detail_retur_barang
        WHERE status_data = '1' AND retur_type = '1'
        GROUP BY kd_barang , tgl_expired
    ) rbeli ON rbeli.kd_barang = x.kode_barang_zahir AND rbeli.tgl_expired = x.exp_date
    WHERE (
        COALESCE(o.qty_opname, 0) - 
        ((COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0)) + COALESCE(p.qty_in, 0) - COALESCE(d.qty_out, 0))
    ) != 0
    ORDER BY x.nama_barang, x.exp_date")->result();
    }

    public function list_barang_ics_diffrent_c()
    {
        return $this->db->query("SELECT
        mb.kd,
        x.nama_barang,
        x.exp_date,
        x.kordinat,
        COALESCE(x.saldo_awal_qty, 0) AS saldo_awal_qty,
        FLOOR(COALESCE(x.saldo_awal_qty, 0) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS saldo_awal_box,
        MOD(COALESCE(x.saldo_awal_qty, 0), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS saldo_awal_pcs,
        COALESCE(mutasi.qty_mutasi,0) as qty_mutasi,       
        COALESCE(p.qty_in, 0) AS qty_in,
        FLOOR(COALESCE(p.qty_in, 0) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS in_box,
        MOD(COALESCE(p.qty_in, 0), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS in_pcs,
        COALESCE(rjual.qty_rjual,0) as qty_rjual,
        COALESCE(rbeli.qty_rbeli,0) as qty_rbeli,
        COALESCE(d.qty_out, 0) AS qty_out,
        FLOOR(COALESCE(d.qty_out, 0) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS out_box,
        MOD(COALESCE(d.qty_out, 0), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS out_pcs,
        (
            COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
            COALESCE(p.qty_in, 0) -
            COALESCE(d.qty_out, 0) + 
            COALESCE(rjual.qty_rjual,0) - 
            COALESCE(rbeli.qty_rbeli,0)
        ) AS saldo_akhir_qty,
        FLOOR((
            COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) + 
            COALESCE(p.qty_in, 0) -
            COALESCE(d.qty_out, 0) + 
            COALESCE(rjual.qty_rjual,0) - 
            COALESCE(rbeli.qty_rbeli,0)
        ) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS saldo_akhir_box,
        MOD((
            COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
            COALESCE(p.qty_in, 0) -
            COALESCE(d.qty_out, 0) + 
            COALESCE(rjual.qty_rjual,0) - 
            COALESCE(rbeli.qty_rbeli,0)
        ), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS saldo_akhir_pcs,
        COALESCE(o.qty_opname, 0) AS fisik_ics,
        COALESCE(o.qty_box, 0) AS fisik_box,
        COALESCE(o.qty_pcs, 0)AS fisik_pcs,     
        (
            COALESCE(o.qty_opname, 0) -
            (
                COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
                COALESCE(p.qty_in, 0) -
                COALESCE(d.qty_out, 0) + 
                COALESCE(rjual.qty_rjual,0) - 
                COALESCE(rbeli.qty_rbeli,0)
            )
        ) AS qty_selisih,
        FLOOR((
            COALESCE(o.qty_opname, 0) -
            (
                COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
                COALESCE(p.qty_in, 0) -
                COALESCE(d.qty_out, 0) + 
                COALESCE(rjual.qty_rjual,0) - 
                COALESCE(rbeli.qty_rbeli,0)
            )
        ) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS selisih_box,
        MOD((
            COALESCE(o.qty_opname, 0) -
            (
                COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
                COALESCE(p.qty_in, 0) -
                COALESCE(d.qty_out, 0) + 
                COALESCE(rjual.qty_rjual,0) - 
                COALESCE(rbeli.qty_rbeli,0)
            )
        ), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS selisih_pcs,
        CASE
            WHEN (
                COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
                COALESCE(p.qty_in, 0) -
                COALESCE(d.qty_out, 0) + 
                COALESCE(rjual.qty_rjual,0) - 
                COALESCE(rbeli.qty_rbeli,0)
            ) = COALESCE(o.qty_opname, 0)
            THEN 'KLOP'
            ELSE 'TIDAK'
        END AS status_kesesuaian
    FROM (
        SELECT id, nama_barang, exp_date, SUM(qty) AS saldo_awal_qty, MAX(barang_pic) AS lokasi , MAX(koordinat_id) AS kordinat , kode_barang_zahir
        FROM tb_saldo_awal
        WHERE barang_pic = 'C'
        GROUP BY kode_barang_zahir, exp_date
    ) x
    LEFT JOIN (
        SELECT kd_barang,nama_barang, exp_date, SUM(qty) AS qty_in , lpb_status
        FROM tb_ics_po
        WHERE lpb_status = '2'
        GROUP BY kd_barang, exp_date
    ) p ON p.kd_barang = x.kode_barang_zahir AND p.exp_date = x.exp_date
    LEFT JOIN (
        SELECT kd_barang, nama_barang, exp_date, SUM(qty) AS qty_out
        FROM tb_ics_do
        GROUP BY kd_barang, exp_date
    ) d ON d.kd_barang = x.kode_barang_zahir AND d.exp_date = x.exp_date
    LEFT JOIN (
        SELECT kd_system,nama_barang,exp_date,sum(qty) AS qty_opname,pic,qty_box,qty_pcs
        FROM tb_ics
        WHERE pic = 'C'
        GROUP BY kd_system , exp_date
    ) o ON o.kd_system = x.kode_barang_zahir AND o.exp_date = x.exp_date
    LEFT JOIN (
        SELECT nama_barang, MAX(kotak) AS kotak, MAX(pcs) AS pcs, MAX(dus) AS dus , MAX(kode_barang) AS kd
        FROM tbpo_barang
        GROUP BY kode_barang
    ) mb ON mb.kd = x.kode_barang_zahir
    LEFT JOIN(
    	SELECT nama_barang , kode_barang_zahir , exp_date , sum(qty) as qty_mutasi
        FROM tb_detail_mutasi
        WHERE gdg_mutasi != '2'
        GROUP BY kode_barang_zahir,exp_date
    ) mutasi on mutasi.kode_barang_zahir = x.kode_barang_zahir AND mutasi.exp_date = x.exp_date    
    LEFT JOIN(
        SELECT kd_faktur , kd_barang , no_lot , tgl_expired , sum(qty) as qty_rjual
        FROM tb_detail_retur_barang
        WHERE status_data = '1' AND retur_type = '2'
        GROUP BY kd_barang , tgl_expired
    ) rjual ON rjual.kd_barang = x.kode_barang_zahir AND rjual.tgl_expired = x.exp_date
    LEFT JOIN(
        SELECT kd_faktur , kd_barang , no_lot , tgl_expired , sum(qty) as qty_rbeli
        FROM tb_detail_retur_barang
        WHERE status_data = '1' AND retur_type = '1'
        GROUP BY kd_barang , tgl_expired
    ) rbeli ON rbeli.kd_barang = x.kode_barang_zahir AND rbeli.tgl_expired = x.exp_date
    WHERE (
        COALESCE(o.qty_opname, 0) - 
        ((COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0)) + COALESCE(p.qty_in, 0) - COALESCE(d.qty_out, 0))
    ) != 0
    ORDER BY x.nama_barang, x.exp_date")->result();
    }

    public function list_barang_ics_diffrent_d()
    {
        return $this->db->query("SELECT
        mb.kd,
        x.nama_barang,
        x.exp_date,
        x.kordinat,
        COALESCE(x.saldo_awal_qty, 0) AS saldo_awal_qty,
        FLOOR(COALESCE(x.saldo_awal_qty, 0) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS saldo_awal_box,
        MOD(COALESCE(x.saldo_awal_qty, 0), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS saldo_awal_pcs,
        COALESCE(mutasi.qty_mutasi,0) as qty_mutasi,       
        COALESCE(p.qty_in, 0) AS qty_in,
        FLOOR(COALESCE(p.qty_in, 0) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS in_box,
        MOD(COALESCE(p.qty_in, 0), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS in_pcs,
        COALESCE(rjual.qty_rjual,0) as qty_rjual,
        COALESCE(rbeli.qty_rbeli,0) as qty_rbeli,
        COALESCE(d.qty_out, 0) AS qty_out,
        FLOOR(COALESCE(d.qty_out, 0) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS out_box,
        MOD(COALESCE(d.qty_out, 0), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS out_pcs,
        (
            COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
            COALESCE(p.qty_in, 0) -
            COALESCE(d.qty_out, 0) + 
            COALESCE(rjual.qty_rjual,0) - 
            COALESCE(rbeli.qty_rbeli,0)
        ) AS saldo_akhir_qty,
        FLOOR((
            COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) + 
            COALESCE(p.qty_in, 0) -
            COALESCE(d.qty_out, 0) + 
            COALESCE(rjual.qty_rjual,0) - 
            COALESCE(rbeli.qty_rbeli,0)
        ) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS saldo_akhir_box,
        MOD((
            COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
            COALESCE(p.qty_in, 0) -
            COALESCE(d.qty_out, 0) + 
            COALESCE(rjual.qty_rjual,0) - 
            COALESCE(rbeli.qty_rbeli,0)
        ), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS saldo_akhir_pcs,
        COALESCE(o.qty_opname, 0) AS fisik_ics,
        COALESCE(o.qty_box, 0) AS fisik_box,
        COALESCE(o.qty_pcs, 0)AS fisik_pcs,     
        (
            COALESCE(o.qty_opname, 0) -
            (
                COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
                COALESCE(p.qty_in, 0) -
                COALESCE(d.qty_out, 0) + 
                COALESCE(rjual.qty_rjual,0) - 
                COALESCE(rbeli.qty_rbeli,0)
            )
        ) AS qty_selisih,
        FLOOR((
            COALESCE(o.qty_opname, 0) -
            (
                COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
                COALESCE(p.qty_in, 0) -
                COALESCE(d.qty_out, 0) + 
                COALESCE(rjual.qty_rjual,0) - 
                COALESCE(rbeli.qty_rbeli,0)
            )
        ) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS selisih_box,
        MOD((
            COALESCE(o.qty_opname, 0) -
            (
                COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
                COALESCE(p.qty_in, 0) -
                COALESCE(d.qty_out, 0) + 
                COALESCE(rjual.qty_rjual,0) - 
                COALESCE(rbeli.qty_rbeli,0)
            )
        ), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS selisih_pcs,
        CASE
            WHEN (
                COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
                COALESCE(p.qty_in, 0) -
                COALESCE(d.qty_out, 0) + 
                COALESCE(rjual.qty_rjual,0) - 
                COALESCE(rbeli.qty_rbeli,0)
            ) = COALESCE(o.qty_opname, 0)
            THEN 'KLOP'
            ELSE 'TIDAK'
        END AS status_kesesuaian
    FROM (
        SELECT id, nama_barang, exp_date, SUM(qty) AS saldo_awal_qty, MAX(barang_pic) AS lokasi , MAX(koordinat_id) AS kordinat , kode_barang_zahir
        FROM tb_saldo_awal
        WHERE barang_pic = 'D'
        GROUP BY kode_barang_zahir, exp_date
    ) x
    LEFT JOIN (
        SELECT kd_barang,nama_barang, exp_date, SUM(qty) AS qty_in , lpb_status
        FROM tb_ics_po
        WHERE lpb_status = '2'
        GROUP BY kd_barang, exp_date
    ) p ON p.kd_barang = x.kode_barang_zahir AND p.exp_date = x.exp_date
    LEFT JOIN (
        SELECT kd_barang, nama_barang, exp_date, SUM(qty) AS qty_out
        FROM tb_ics_do
        GROUP BY kd_barang, exp_date
    ) d ON d.kd_barang = x.kode_barang_zahir AND d.exp_date = x.exp_date
    LEFT JOIN (
        SELECT kd_system,nama_barang,exp_date,sum(qty) AS qty_opname,pic,qty_box,qty_pcs
        FROM tb_ics
        WHERE pic = 'D'
        GROUP BY kd_system , exp_date
    ) o ON o.kd_system = x.kode_barang_zahir AND o.exp_date = x.exp_date
    LEFT JOIN (
        SELECT nama_barang, MAX(kotak) AS kotak, MAX(pcs) AS pcs, MAX(dus) AS dus , MAX(kode_barang) AS kd
        FROM tbpo_barang
        GROUP BY kode_barang
    ) mb ON mb.kd = x.kode_barang_zahir
    LEFT JOIN(
    	SELECT nama_barang , kode_barang_zahir , exp_date , sum(qty) as qty_mutasi
        FROM tb_detail_mutasi
        WHERE gdg_mutasi != '2'
        GROUP BY kode_barang_zahir,exp_date
    ) mutasi on mutasi.kode_barang_zahir = x.kode_barang_zahir AND mutasi.exp_date = x.exp_date    
    LEFT JOIN(
        SELECT kd_faktur , kd_barang , no_lot , tgl_expired , sum(qty) as qty_rjual
        FROM tb_detail_retur_barang
        WHERE status_data = '1' AND retur_type = '2'
        GROUP BY kd_barang , tgl_expired
    ) rjual ON rjual.kd_barang = x.kode_barang_zahir AND rjual.tgl_expired = x.exp_date
    LEFT JOIN(
        SELECT kd_faktur , kd_barang , no_lot , tgl_expired , sum(qty) as qty_rbeli
        FROM tb_detail_retur_barang
        WHERE status_data = '1' AND retur_type = '1'
        GROUP BY kd_barang , tgl_expired
    ) rbeli ON rbeli.kd_barang = x.kode_barang_zahir AND rbeli.tgl_expired = x.exp_date
    WHERE (
        COALESCE(o.qty_opname, 0) - 
        ((COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0)) + COALESCE(p.qty_in, 0) - COALESCE(d.qty_out, 0))
    ) != 0
    ORDER BY x.nama_barang, x.exp_date")->result();
    }

    public function list_barang_ics_diffrent_e()
    {
        return $this->db->query("SELECT
        mb.kd,
        x.nama_barang,
        x.exp_date,
        x.kordinat,
        COALESCE(x.saldo_awal_qty, 0) AS saldo_awal_qty,
        FLOOR(COALESCE(x.saldo_awal_qty, 0) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS saldo_awal_box,
        MOD(COALESCE(x.saldo_awal_qty, 0), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS saldo_awal_pcs,
        COALESCE(mutasi.qty_mutasi,0) as qty_mutasi,       
        COALESCE(p.qty_in, 0) AS qty_in,
        FLOOR(COALESCE(p.qty_in, 0) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS in_box,
        MOD(COALESCE(p.qty_in, 0), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS in_pcs,
        COALESCE(rjual.qty_rjual,0) as qty_rjual,
        COALESCE(rbeli.qty_rbeli,0) as qty_rbeli,
        COALESCE(d.qty_out, 0) AS qty_out,
        FLOOR(COALESCE(d.qty_out, 0) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS out_box,
        MOD(COALESCE(d.qty_out, 0), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS out_pcs,
        (
            COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
            COALESCE(p.qty_in, 0) -
            COALESCE(d.qty_out, 0) + 
            COALESCE(rjual.qty_rjual,0) - 
            COALESCE(rbeli.qty_rbeli,0)
        ) AS saldo_akhir_qty,
        FLOOR((
            COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) + 
            COALESCE(p.qty_in, 0) -
            COALESCE(d.qty_out, 0) + 
            COALESCE(rjual.qty_rjual,0) - 
            COALESCE(rbeli.qty_rbeli,0)
        ) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS saldo_akhir_box,
        MOD((
            COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
            COALESCE(p.qty_in, 0) -
            COALESCE(d.qty_out, 0) + 
            COALESCE(rjual.qty_rjual,0) - 
            COALESCE(rbeli.qty_rbeli,0)
        ), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS saldo_akhir_pcs,
        COALESCE(o.qty_opname, 0) AS fisik_ics,
        COALESCE(o.qty_box, 0) AS fisik_box,
        COALESCE(o.qty_pcs, 0)AS fisik_pcs,     
        (
            COALESCE(o.qty_opname, 0) -
            (
                COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
                COALESCE(p.qty_in, 0) -
                COALESCE(d.qty_out, 0) + 
                COALESCE(rjual.qty_rjual,0) - 
                COALESCE(rbeli.qty_rbeli,0)
            )
        ) AS qty_selisih,
        FLOOR((
            COALESCE(o.qty_opname, 0) -
            (
                COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
                COALESCE(p.qty_in, 0) -
                COALESCE(d.qty_out, 0) + 
                COALESCE(rjual.qty_rjual,0) - 
                COALESCE(rbeli.qty_rbeli,0)
            )
        ) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS selisih_box,
        MOD((
            COALESCE(o.qty_opname, 0) -
            (
                COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
                COALESCE(p.qty_in, 0) -
                COALESCE(d.qty_out, 0) + 
                COALESCE(rjual.qty_rjual,0) - 
                COALESCE(rbeli.qty_rbeli,0)
            )
        ), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS selisih_pcs,
        CASE
            WHEN (
                COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
                COALESCE(p.qty_in, 0) -
                COALESCE(d.qty_out, 0) + 
                COALESCE(rjual.qty_rjual,0) - 
                COALESCE(rbeli.qty_rbeli,0)
            ) = COALESCE(o.qty_opname, 0)
            THEN 'KLOP'
            ELSE 'TIDAK'
        END AS status_kesesuaian
    FROM (
        SELECT id, nama_barang, exp_date, SUM(qty) AS saldo_awal_qty, MAX(barang_pic) AS lokasi , MAX(koordinat_id) AS kordinat , kode_barang_zahir
        FROM tb_saldo_awal
        WHERE barang_pic = 'E'
        GROUP BY kode_barang_zahir, exp_date
    ) x
    LEFT JOIN (
        SELECT kd_barang,nama_barang, exp_date, SUM(qty) AS qty_in , lpb_status
        FROM tb_ics_po
        WHERE lpb_status = '2'
        GROUP BY kd_barang, exp_date
    ) p ON p.kd_barang = x.kode_barang_zahir AND p.exp_date = x.exp_date
    LEFT JOIN (
        SELECT kd_barang, nama_barang, exp_date, SUM(qty) AS qty_out
        FROM tb_ics_do
        GROUP BY kd_barang, exp_date
    ) d ON d.kd_barang = x.kode_barang_zahir AND d.exp_date = x.exp_date
    LEFT JOIN (
        SELECT kd_system,nama_barang,exp_date,sum(qty) AS qty_opname,pic,qty_box,qty_pcs
        FROM tb_ics
        WHERE pic = 'E'
        GROUP BY kd_system , exp_date
    ) o ON o.kd_system = x.kode_barang_zahir AND o.exp_date = x.exp_date
    LEFT JOIN (
        SELECT nama_barang, MAX(kotak) AS kotak, MAX(pcs) AS pcs, MAX(dus) AS dus , MAX(kode_barang) AS kd
        FROM tbpo_barang
        GROUP BY kode_barang
    ) mb ON mb.kd = x.kode_barang_zahir
    LEFT JOIN(
    	SELECT nama_barang , kode_barang_zahir , exp_date , sum(qty) as qty_mutasi
        FROM tb_detail_mutasi
        WHERE gdg_mutasi != '2'
        GROUP BY kode_barang_zahir,exp_date
    ) mutasi on mutasi.kode_barang_zahir = x.kode_barang_zahir AND mutasi.exp_date = x.exp_date    
    LEFT JOIN(
        SELECT kd_faktur , kd_barang , no_lot , tgl_expired , sum(qty) as qty_rjual
        FROM tb_detail_retur_barang
        WHERE status_data = '1' AND retur_type = '2'
        GROUP BY kd_barang , tgl_expired
    ) rjual ON rjual.kd_barang = x.kode_barang_zahir AND rjual.tgl_expired = x.exp_date
    LEFT JOIN(
        SELECT kd_faktur , kd_barang , no_lot , tgl_expired , sum(qty) as qty_rbeli
        FROM tb_detail_retur_barang
        WHERE status_data = '1' AND retur_type = '1'
        GROUP BY kd_barang , tgl_expired
    ) rbeli ON rbeli.kd_barang = x.kode_barang_zahir AND rbeli.tgl_expired = x.exp_date
    WHERE (
        COALESCE(o.qty_opname, 0) - 
        ((COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0)) + COALESCE(p.qty_in, 0) - COALESCE(d.qty_out, 0))
    ) != 0
    ORDER BY x.nama_barang, x.exp_date")->result();
    }

    public function list_barang_ics_diffrent_0()
    {
        return $this->db->query("SELECT
        mb.kd,
        x.nama_barang,
        x.exp_date,
        x.kordinat,
        COALESCE(x.saldo_awal_qty, 0) AS saldo_awal_qty,
        FLOOR(COALESCE(x.saldo_awal_qty, 0) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS saldo_awal_box,
        MOD(COALESCE(x.saldo_awal_qty, 0), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS saldo_awal_pcs,
        COALESCE(mutasi.qty_mutasi,0) as qty_mutasi,       
        COALESCE(p.qty_in, 0) AS qty_in,
        FLOOR(COALESCE(p.qty_in, 0) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS in_box,
        MOD(COALESCE(p.qty_in, 0), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS in_pcs,
        COALESCE(rjual.qty_rjual,0) as qty_rjual,
        COALESCE(rbeli.qty_rbeli,0) as qty_rbeli,
        COALESCE(d.qty_out, 0) AS qty_out,
        FLOOR(COALESCE(d.qty_out, 0) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS out_box,
        MOD(COALESCE(d.qty_out, 0), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS out_pcs,
        (
            COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
            COALESCE(p.qty_in, 0) -
            COALESCE(d.qty_out, 0) + 
            COALESCE(rjual.qty_rjual,0) - 
            COALESCE(rbeli.qty_rbeli,0)
        ) AS saldo_akhir_qty,
        FLOOR((
            COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) + 
            COALESCE(p.qty_in, 0) -
            COALESCE(d.qty_out, 0) + 
            COALESCE(rjual.qty_rjual,0) - 
            COALESCE(rbeli.qty_rbeli,0)
        ) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS saldo_akhir_box,
        MOD((
            COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
            COALESCE(p.qty_in, 0) -
            COALESCE(d.qty_out, 0) + 
            COALESCE(rjual.qty_rjual,0) - 
            COALESCE(rbeli.qty_rbeli,0)
        ), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS saldo_akhir_pcs,
        COALESCE(o.qty_opname, 0) AS fisik_ics,
        COALESCE(o.qty_box, 0) AS fisik_box,
        COALESCE(o.qty_pcs, 0)AS fisik_pcs,     
        (
            COALESCE(o.qty_opname, 0) -
            (
                COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
                COALESCE(p.qty_in, 0) -
                COALESCE(d.qty_out, 0) + 
                COALESCE(rjual.qty_rjual,0) - 
                COALESCE(rbeli.qty_rbeli,0)
            )
        ) AS qty_selisih,
        FLOOR((
            COALESCE(o.qty_opname, 0) -
            (
                COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
                COALESCE(p.qty_in, 0) -
                COALESCE(d.qty_out, 0) + 
                COALESCE(rjual.qty_rjual,0) - 
                COALESCE(rbeli.qty_rbeli,0)
            )
        ) / NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS selisih_box,
        MOD((
            COALESCE(o.qty_opname, 0) -
            (
                COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
                COALESCE(p.qty_in, 0) -
                COALESCE(d.qty_out, 0) + 
                COALESCE(rjual.qty_rjual,0) - 
                COALESCE(rbeli.qty_rbeli,0)
            )
        ), NULLIF(mb.kotak * mb.pcs * mb.dus, 0)) AS selisih_pcs,
        CASE
            WHEN (
                COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0) +
                COALESCE(p.qty_in, 0) -
                COALESCE(d.qty_out, 0) + 
                COALESCE(rjual.qty_rjual,0) - 
                COALESCE(rbeli.qty_rbeli,0)
            ) = COALESCE(o.qty_opname, 0)
            THEN 'KLOP'
            ELSE 'TIDAK'
        END AS status_kesesuaian
    FROM (
        SELECT id, nama_barang, exp_date, SUM(qty) AS saldo_awal_qty, MAX(barang_pic) AS lokasi , MAX(koordinat_id) AS kordinat , kode_barang_zahir
        FROM tb_saldo_awal
        WHERE barang_pic = '0'
        GROUP BY kode_barang_zahir, exp_date
    ) x
    LEFT JOIN (
        SELECT kd_barang,nama_barang, exp_date, SUM(qty) AS qty_in , lpb_status
        FROM tb_ics_po
        WHERE lpb_status = '2'
        GROUP BY kd_barang, exp_date
    ) p ON p.kd_barang = x.kode_barang_zahir AND p.exp_date = x.exp_date
    LEFT JOIN (
        SELECT kd_barang, nama_barang, exp_date, SUM(qty) AS qty_out
        FROM tb_ics_do
        GROUP BY kd_barang, exp_date
    ) d ON d.kd_barang = x.kode_barang_zahir AND d.exp_date = x.exp_date
    LEFT JOIN (
        SELECT kd_system,nama_barang,exp_date,sum(qty) AS qty_opname,pic,qty_box,qty_pcs
        FROM tb_ics
        WHERE pic = '0'
        GROUP BY kd_system , exp_date
    ) o ON o.kd_system = x.kode_barang_zahir AND o.exp_date = x.exp_date
    LEFT JOIN (
        SELECT nama_barang, MAX(kotak) AS kotak, MAX(pcs) AS pcs, MAX(dus) AS dus , MAX(kode_barang) AS kd
        FROM tbpo_barang
        GROUP BY kode_barang
    ) mb ON mb.kd = x.kode_barang_zahir
    LEFT JOIN(
    	SELECT nama_barang , kode_barang_zahir , exp_date , sum(qty) as qty_mutasi
        FROM tb_detail_mutasi
        WHERE gdg_mutasi != '2'
        GROUP BY kode_barang_zahir,exp_date
    ) mutasi on mutasi.kode_barang_zahir = x.kode_barang_zahir AND mutasi.exp_date = x.exp_date    
    LEFT JOIN(
        SELECT kd_faktur , kd_barang , no_lot , tgl_expired , sum(qty) as qty_rjual
        FROM tb_detail_retur_barang
        WHERE status_data = '1' AND retur_type = '2'
        GROUP BY kd_barang , tgl_expired
    ) rjual ON rjual.kd_barang = x.kode_barang_zahir AND rjual.tgl_expired = x.exp_date
    LEFT JOIN(
        SELECT kd_faktur , kd_barang , no_lot , tgl_expired , sum(qty) as qty_rbeli
        FROM tb_detail_retur_barang
        WHERE status_data = '1' AND retur_type = '1'
        GROUP BY kd_barang , tgl_expired
    ) rbeli ON rbeli.kd_barang = x.kode_barang_zahir AND rbeli.tgl_expired = x.exp_date
    WHERE (
        COALESCE(o.qty_opname, 0) - 
        ((COALESCE(x.saldo_awal_qty, 0) - COALESCE(mutasi.qty_mutasi,0)) + COALESCE(p.qty_in, 0) - COALESCE(d.qty_out, 0))
    ) != 0
    ORDER BY x.nama_barang, x.exp_date")->result();
    }

    public function update_cell($id, $field, $value)
    {
        $allowed = ['kd_barang', 'nama_barang', 'qty', 'exp_date'];
        if (!in_array($field, $allowed)) return false;

        return $this->db->update('tb_stok', [$field => $value], ['id' => $id]);
    }

    public function compareFEFO()
    {
        $sql = "SELECT 
            o.nama_barang, 
            o.exp_date,
            SUM(o.qty) AS qty_fisik,
            IFNULL(SUM(i.qty), 0) AS qty_saldo,
            IF(SUM(o.qty) = IFNULL(SUM(i.qty), 0), 'MATCH', 'NOT MATCH') AS status
        FROM tb_ics_opname o
        LEFT JOIN tb_ics i 
            ON o.nama_barang = i.nama_barang AND o.exp_date = i.exp_date
        GROUP BY o.nama_barang, o.exp_date";
        return $this->db->query($sql)->result();
    }

    public function compareAllBarang()
    {
        $sql = "SELECT 
            o.nama_barang,
            SUM(o.qty) AS qty_fisik,
            IFNULL(SUM(i.qty), 0) AS qty_saldo,
            IF(SUM(o.qty) = IFNULL(SUM(i.qty), 0), 'MATCH', 'NOT MATCH') AS status
        FROM tb_ics_opname o
        LEFT JOIN tb_ics i 
            ON o.nama_barang = i.nama_barang
        GROUP BY o.nama_barang";
        return $this->db->query($sql)->result();
    }

    public function list_do_today($tgl)
    {
        return $this->db->query("SELECT
            MAX(a.id) AS id,
            MAX(a.tgl_transaksi) AS tgl_transaksi,
            a.kd_faktur,
            a.nama_barang,
            SUM(a.qty) AS qty,
            COALESCE(FLOOR(SUM(a.qty) / NULLIF((MAX(m.kotak) * MAX(m.pcs) * MAX(m.dus)), 0)), 0) AS qty_box,
            COALESCE(MOD(SUM(a.qty), NULLIF((MAX(m.kotak) * MAX(m.pcs) * MAX(m.dus)), 0)), SUM(a.qty))    AS qty_pcs,
            a.no_lot,
            a.exp_date,
            MAX(c.nama_kios) as nm_kios,
            MAX(b.kd_rute) as rute
        FROM tb_ics_do a
        LEFT JOIN tbpo_barang m ON m.nama_barang = a.nama_barang
        LEFT JOIN tb_detail_do b ON b.kd_faktur = a.kd_faktur
        LEFT JOIN tb_customer c ON c.kd_customer = b.kd_customer
        WHERE 
            a.input_at = '$tgl'
            GROUP BY a.kd_faktur, a.nama_barang, a.exp_date, a.no_lot
        ")->result();
    }

    public function list_all_do()
    {
        return $this->db->query("SELECT 
    x.tgl_transaksi,
    x.kd_faktur,
    x.nama_barang,
    x.qty,
    x.qty_box,
    x.qty_pcs,
    x.no_lot,
    x.exp_date,
    c.nama_kios AS nm_kios,
    d.kd_rute   AS rute
FROM (
    SELECT
        MAX(a.tgl_transaksi) AS tgl_transaksi,
        a.kd_faktur,
        a.kd_barang,
        a.nama_barang,
        SUM(a.qty) AS qty,
        COALESCE(FLOOR(SUM(a.qty) / NULLIF((MAX(m.kotak) * MAX(m.pcs) * MAX(m.dus)), 0)), 0) AS qty_box,
        COALESCE(MOD(SUM(a.qty), NULLIF((MAX(m.kotak) * MAX(m.pcs) * MAX(m.dus)), 0)), SUM(a.qty))    AS qty_pcs,
        a.no_lot,
        a.exp_date
    FROM tb_ics_do a
    LEFT JOIN tbpo_barang m 
        ON m.kode_barang = a.kd_barang
    GROUP BY a.kd_faktur, a.kd_barang, a.nama_barang, a.exp_date, a.no_lot
) x
LEFT JOIN (
    SELECT 
        kd_faktur,
        MAX(kd_customer) AS kd_customer,
        MAX(kd_rute)     AS kd_rute
    FROM tb_detail_do
    GROUP BY kd_faktur
) d ON d.kd_faktur = x.kd_faktur
LEFT JOIN tb_customer c 
    ON c.kd_customer = d.kd_customer;
")->result();
    }

    public function list_po_today($tgl)
    {
        return $this->db->query("SELECT
            a.id,
            a.kd_faktur_lpb as kd_faktur,
            a.tgl_transaksi,
            a.nama_barang,
            a.qty,
            a.exp_date,
            (m.kotak * m.pcs * m.dus) AS dimensi,
            COALESCE(FLOOR(a.qty / NULLIF((m.kotak * m.pcs * m.dus), 0)), 0) AS qty_box,
            COALESCE(MOD(a.qty, NULLIF((m.kotak * m.pcs * m.dus), 0)), a.qty)    AS qty_pcs,
            a.lpb_note as note
        FROM tb_ics_po a
        LEFT JOIN tbpo_barang m ON m.nama_barang = a.nama_barang
        WHERE DATE(a.tgl_transaksi) = '$tgl'
        AND (m.kotak * m.pcs * m.dus) > 0")->result();
    }

    public function list_po()
    {
        return $this->db->query("SELECT		
            a.id,
            a.kd_barang as kd_barang,
            a.kd_faktur_lpb as kd_faktur,
            a.tgl_transaksi,
            a.nama_barang,
            a.qty,
            a.exp_date,
            COALESCE((m.kotak * m.pcs * m.dus),0) AS dimensi,
            COALESCE(FLOOR(a.qty / NULLIF((m.kotak * m.pcs * m.dus), 0)), 0) AS qty_box,
            COALESCE(MOD(a.qty, NULLIF((m.kotak * m.pcs * m.dus), 0)), a.qty)    AS qty_pcs,
            a.lpb_note as note,
            a.lpb_status as status
        FROM tb_ics_po a
        LEFT JOIN tbpo_barang m ON m.kode_barang = a.kd_barang
        ")->result();
    }

    // public function list_po()
    // {
    //     return $this->db->query("SELECT		
    //         a.id,
    //         a.deskripsi as deskripsi,
    //         a.kd_faktur_lpb as kd_faktur,
    //         a.tgl_transaksi,          
    //         a.lpb_note as note,
    //         a.lpb_status as status
    //     FROM tb_ics_po a
    //     LEFT JOIN tbpo_barang m ON m.kode_barang = a.kd_barang
    //     GROUP BY a.kd_faktur_lpb
    //     ")->result();
    // }

    public function get_br_name($idbarang)
    {
        return $this->db->query("SELECT
        a.exp_date AS exp_date,
        b.nm_barang as nama_barang
        FROM tb_saldo_awal a
        JOIN tb_mbarang b ON b.nm_barang = a.nama_barang
        WHERE a.id = '$idbarang'
        LIMIT 1
        ")->result();
    }

    public function ics_log_input($nmbarang, $exp)
    {
        return $this->db->query("SELECT
        a.*
        FROM tb_log_ics a
        WHERE a.nama_barang = '$nmbarang' AND a.exp_date = '$exp'")->result();
    }

    public function compare_ics_allbarang($kdbarang)
    {
        return $this->db->query("SELECT
        a.nama_barang,
        b.kode_barang,
        SUM(a.qty) AS qty_awal,
        COALESCE(pending.qty_pending, 0) AS DO,
        COALESCE(purchase.qty_po, 0) AS PO,
        COALESCE(opname.qty_opname, 0) AS ICS,
        (SUM(a.qty) - COALESCE(pending.qty_pending, 0)) + COALESCE(purchase.qty_po, 0) AS qty_all,
        COALESCE(opname.qty_opname, 0) -((SUM(a.qty) - COALESCE(pending.qty_pending, 0)) + COALESCE(purchase.qty_po, 0)) AS selisih,
        IF(((SUM(a.qty) - COALESCE(pending.qty_pending, 0)) + COALESCE(purchase.qty_po, 0)) = COALESCE(opname.qty_opname, 0),1,0) AS status
        FROM tb_ics a
        JOIN tbpo_barang b ON b.nama_barang = a.nama_barang
        LEFT JOIN 
        (	SELECT nama_barang, SUM(qty) AS qty_pending
            FROM tb_ics_do
            GROUP BY nama_barang
        ) 	pending ON pending.nama_barang = a.nama_barang
        LEFT JOIN 
        (	SELECT nama_barang, SUM(qty) AS qty_po
            FROM tb_ics_po
            GROUP BY nama_barang
        ) 	purchase ON purchase.nama_barang = a.nama_barang
        LEFT JOIN 
        (	SELECT nama_barang, SUM(qty) AS qty_opname
            FROM tb_ics_opname
            GROUP BY nama_barang
        ) opname ON opname.nama_barang = a.nama_barang
        WHERE b.kode_barang = '$kdbarang'
        ")->result();
    }

    public function ics_get_all_qty_barang($nmbarang)
    {
        return $this->db->query("SELECT
            a.id,
            a.nama_barang,
            COALESCE(b.dimensi, 0) AS dimensi,
            SUM(a.qty) AS qty_awal,
            COALESCE(pending.qty_pending, 0) AS DO,
            COALESCE(purchase.qty_po, 0) AS PO,
            COALESCE(opname.qty_opname, 0) AS ICS,
            (SUM(a.qty) - COALESCE(pending.qty_pending, 0)) + COALESCE(purchase.qty_po, 0) AS qty_all,
            COALESCE(opname.qty_opname, 0) - ((SUM(a.qty) - COALESCE(pending.qty_pending, 0)) + COALESCE(purchase.qty_po, 0)) AS selisih,
            IF(((SUM(a.qty) - COALESCE(pending.qty_pending, 0)) + COALESCE(purchase.qty_po, 0)) = COALESCE(opname.qty_opname, 0), 1, 0) AS status
            FROM tb_saldo_awal a
            JOIN tb_mbarang b ON b.nm_barang = a.nama_barang
            LEFT JOIN (
                SELECT nama_barang,SUM(qty) AS qty_pending
                FROM tb_ics_do
                GROUP BY nama_barang
            ) pending ON pending.nama_barang = a.nama_barang
            LEFT JOIN (
                SELECT nama_barang,SUM(qty) AS qty_po
                FROM tb_ics_po
                GROUP BY nama_barang
            ) purchase ON purchase.nama_barang = a.nama_barang
            LEFT JOIN (
                SELECT nama_barang, SUM(qty) AS qty_opname
                FROM tb_ics_opname
                GROUP BY nama_barang
            ) opname ON opname.nama_barang = a.nama_barang
            WHERE a.nama_barang = '$nmbarang'
            GROUP BY a.nama_barang;")->result();
    }

    public function get_do_by_expdate($nmbarang, $expdate)
    {
        return $this->db->query("SELECT
        a.*
        FROM tb_ics_do a
        WHERE a.nama_barang = '$nmbarang' AND a.exp_date = '$expdate'
        ")->result();
    }

    public function get_po_by_expdate($nmbarang, $expdate)
    {
        return $this->db->query("SELECT
        a.*
        FROM tb_ics_po a
        WHERE a.nama_barang = '$nmbarang' AND a.exp_date = '$expdate'
        ")->result();
    }

    // public function get_list_barang_pic($lokasi = null)
    // {
    //     if ($lokasi !== null) {
    //         $this->db->where('lokasi', $lokasi);
    //     } else {
    //         $this->db->where('1=0');
    //     }
    //     return $this->db->get('tb_saldo_awal')->result();
    // }

    public function get_list_barang_pic($lokasi = null)
    {
        if ($lokasi !== null) {
            return $this->db->query("SELECT 
                GROUP_CONCAT(id) AS daftar_id,
                kode_barang_zahir as kd_barang,
                nama_barang,
                exp_date,
                barang_pic,
                COUNT(*) AS total
            FROM tb_saldo_awal
            WHERE barang_pic = '$lokasi'
            GROUP BY nama_barang, exp_date, barang_pic
            ORDER BY nama_barang, exp_date
        ")->result();
        }
        return [];
    }

    public function update_pic_saldo_awal($ids, $lokasi)
    {
        $this->db->where_in('id', $ids);
        return $this->db->update('tb_saldo_awal', [
            'barang_pic' => $lokasi
        ]);
    }

    public function update_pic_ics($kd_barang, $exp_date, $lokasi)
    {
        $this->db->where('kd_system', $kd_barang);
        $this->db->where('exp_date', $exp_date);
        return $this->db->update('tb_ics', [
            'pic' => $lokasi
        ]);
    }



    public function total_barang_pic()
    {
        return $this->db->query("SELECT
        barang_pic, COUNT(DISTINCT CONCAT(nama_barang, '-', exp_date)) AS total_barang
        FROM tb_saldo_awal
        GROUP BY barang_pic
        ORDER BY barang_pic
    ")->result();
    }

    public function getGudangServerSide()
    {
        $this->db->select('*')
            ->from('tb_gudang')
            ->where('is_active', 1);

        if (!empty($_POST['search']['value'])) {
            $this->db->like('nama_gudang', $_POST['search']['value']);
        }

        $total = $this->db->count_all_results('', false);

        if ($_POST['length'] != -1) {
            $this->db->limit($_POST['length'], $_POST['start']);
        }

        $data = $this->db->get()->result();

        return [
            "draw" => intval($_POST['draw']),
            "recordsTotal" => $total,
            "recordsFiltered" => $total,
            "data" => $data
        ];
    }

    public function insertGudang($data)
    {
        $this->db->insert('tb_gudang', $data);
    }

    public function getWilayahByGudang($id_gudang)
    {
        return $this->db->where('id_gudang', $id_gudang)
            ->where('is_active', 1)
            ->get('tb_gudang_wilayah')
            ->result();
    }

    public function getBarangByGudangWilayah()
    {
        $this->db->select('b.*, g.nama_gudang, w.nama_wilayah')
            ->from('tbpo_barang b')
            ->join('tb_gudang g', 'g.id_gudang=b.id_gudang', 'left')
            ->join('tb_gudang_wilayah w', 'w.id_wilayah=b.id_wilayah', 'left');

        if ($this->input->post('id_gudang')) {
            $this->db->where('b.id_gudang', $this->input->post('id_gudang'));
        }

        if ($this->input->post('id_wilayah')) {
            $this->db->where('b.id_wilayah', $this->input->post('id_wilayah'));
        }

        return $this->db->get()->result();
    }

    public function getGudangById($id_gudang)
    {
        return $this->db
            ->where('id_gudang', $id_gudang)
            ->get('tb_gudang')
            ->row();
    }

    public function barangper_gudang($id_gudang = null)
    {
        if (!$id_gudang) {
            return []; // stop eksekusi kalau kosong
        }

        return $this->db->query("
        SELECT
            a.*,
            (b.kotak * b.pcs * b.dus) AS dimensi,
            COALESCE(FLOOR(a.qty / NULLIF((b.kotak * b.pcs * b.dus), 0)), 0) AS qty_box,
            COALESCE(MOD(a.qty, NULLIF((b.kotak * b.pcs * b.dus), 0)), a.qty) AS qty_pcs
        FROM v_stock_per_gudang a
        JOIN tbpo_barang b
            ON b.kode_barang = a.kode_barang
        WHERE a.gudang = ?
        ORDER BY a.nama_barang ASC
    ", [$id_gudang])->result();
    }

    public function get_stock_per_gudang_view($gudang = null)
    {
        $sql = "
            SELECT
                a.kode_barang,
                a.nama_barang,
                a.exp_date,
                a.gudang,
                a.qty,
                (b.kotak * b.pcs * b.dus) AS dimensi,
                COALESCE(FLOOR(a.qty / NULLIF((b.kotak * b.pcs * b.dus), 0)), 0) AS qty_box,
                COALESCE(MOD(a.qty, NULLIF((b.kotak * b.pcs * b.dus), 0)), a.qty) AS qty_pcs
            FROM v_stock_per_gudang a
            JOIN tbpo_barang b
                ON b.kode_barang = a.kode_barang
        ";

        $params = [];
        if ($gudang !== null && $gudang !== '') {
            $sql .= " WHERE a.gudang = ? ";
            $params[] = $gudang;
        }

        $sql .= " ORDER BY a.nama_barang ASC, a.exp_date ASC ";

        return $this->db->query($sql, $params)->result();
    }



    public function get_gudang_induk()
    {
        return $this->db->query("SELECT id_gudang 
        FROM tb_gudang
        WHERE id_gudang = '2'
        LIMIT 1
    ")->row();
    }


    public function get_gudang()
    {
        return $this->db->query("SELECT * FROM tb_gudang
        ")->result();
    }

    public function get_barang_select2($search = '')
    {
        $this->db->select('nama_barang');
        $this->db->from('tbpo_barang');

        if ($search) {
            $this->db->like('nama_barang', $search);
        }

        $this->db->group_by('nama_barang');
        $this->db->order_by('nama_barang', 'ASC');
        $this->db->limit(20);

        return $this->db->get()->result();
    }


    public function get_expired_by_barang($nmbarang)
    {
        return $this->db->query("
        SELECT DISTINCT exp_date, id
        FROM tb_saldo_awal
        WHERE nama_barang = ?
        ORDER BY exp_date ASC
    ", [$nmbarang])->result();
    }

    public function get_retur_faktur_select2($search = '')
    {
        $this->db->select('kd_faktur');
        $this->db->from('tb_ics_do');

        if ($search) {
            $this->db->like('kd_faktur', $search);
        }

        $this->db->group_by('kd_faktur');
        $this->db->order_by('kd_faktur', 'ASC');
        $this->db->limit(20);

        return $this->db->get()->result();
    }

    public function get_retur_pembelian_faktur_select2($search = '')
    {
        $this->db->select('kd_faktur_lpb as kd_faktur');
        $this->db->from('tb_ics_po');

        if ($search) {
            $this->db->like('kd_faktur_lpb', $search);
        }

        $this->db->group_by('kd_faktur_lpb');
        $this->db->order_by('kd_faktur_lpb', 'ASC');
        $this->db->limit(20);

        return $this->db->get()->result();
    }

    public function get_retur_pembelian_barang_by_faktur_select2($kd_faktur, $search = '')
    {
        $this->db->select('kd_barang, nama_barang');
        $this->db->from('tb_ics_po');
        $this->db->where('kd_faktur_lpb', $kd_faktur);

        if ($search) {
            $this->db->like('nama_barang', $search);
        }

        $this->db->group_by(['kd_barang', 'nama_barang']);
        $this->db->order_by('nama_barang', 'ASC');
        $this->db->limit(20);

        return $this->db->get()->result();
    }

    public function get_retur_pembelian_exp_by_faktur_barang($kd_faktur, $kd_barang, $search = '')
    {
        $this->db->select('exp_date');
        $this->db->from('tb_ics_po');
        $this->db->where('kd_faktur_lpb', $kd_faktur);
        $this->db->where('kd_barang', $kd_barang);

        if ($search) {
            $this->db->like('exp_date', $search);
        }

        $this->db->group_by('exp_date');
        $this->db->order_by('exp_date', 'ASC');
        $this->db->limit(20);

        return $this->db->get()->result();
    }

    public function get_retur_barang_by_faktur_select2($kd_faktur, $search = '')
    {
        $this->db->select('kd_barang, nama_barang');
        $this->db->from('tb_ics_do');
        $this->db->where('kd_faktur', $kd_faktur);

        if ($search) {
            $this->db->like('nama_barang', $search);
        }

        $this->db->group_by(['kd_barang', 'nama_barang']);
        $this->db->order_by('nama_barang', 'ASC');
        $this->db->limit(20);

        return $this->db->get()->result();
    }

    public function get_retur_lot_by_faktur_barang($kd_faktur, $kd_barang, $search = '')
    {
        $this->db->select('no_lot');
        $this->db->from('tb_ics_do');
        $this->db->where('kd_faktur', $kd_faktur);
        $this->db->where('kd_barang', $kd_barang);

        if ($search) {
            $this->db->like('no_lot', $search);
        }

        $this->db->group_by('no_lot');
        $this->db->order_by('no_lot', 'ASC');
        $this->db->limit(20);

        return $this->db->get()->result();
    }

    public function get_retur_exp_by_faktur_barang_lot($kd_faktur, $kd_barang, $no_lot, $search = '')
    {
        $this->db->select('exp_date');
        $this->db->from('tb_ics_do');
        $this->db->where('kd_faktur', $kd_faktur);
        $this->db->where('kd_barang', $kd_barang);
        $this->db->where('no_lot', $no_lot);

        if ($search) {
            $this->db->like('exp_date', $search);
        }

        $this->db->group_by('exp_date');
        $this->db->order_by('exp_date', 'ASC');
        $this->db->limit(20);

        return $this->db->get()->result();
    }

    public function get_barang_by_gudang_select2($id_gudang, $search = '')
    {
        $rows = $this->get_barang_mutasi_by_gudang($id_gudang, $search, 20);
        return array_map(function ($row) {
            return (object) [
                'nama_barang' => $row->nama_barang
            ];
        }, $rows);
    }

    public function get_exp_by_gudang_barang($id_gudang, $nama_barang)
    {
        $data = $this->get_mutasi_lot_options($id_gudang, '', $nama_barang);
        $dates = [];
        foreach ($data as $row) {
            $dates[$row->exp_date] = (object) ['exp_date' => $row->exp_date];
        }

        return array_values($dates);
    }

    public function get_qty_by_gudang_barang_exp($id_gudang, $nama_barang, $expired_date)
    {
        $row = $this->db->query("
            SELECT COALESCE(SUM(sa.qty), 0) AS qtygudang
            FROM tb_saldo_awal sa
            LEFT JOIN tb_gudang_wilayah gw ON gw.id_wilayah = sa.wilayah_id
            WHERE (gw.id_gudang = ? OR sa.wilayah_id = ?)
                AND sa.nama_barang = ?
                AND sa.exp_date = ?
        ", [$id_gudang, $id_gudang, $nama_barang, $expired_date])->row();

        return $row ? (int) $row->qtygudang : 0;
    }

    public function ensure_mutasi_barang_schema()
    {
        if (self::$mutasiSchemaVerified) {
            return TRUE;
        }

        if (!$this->has_table_cached('tb_tmp_mutasi')) {
            $sql = "CREATE TABLE IF NOT EXISTS `tb_tmp_mutasi` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `nama_barang` text NOT NULL,
              `kode_barang` varchar(50) DEFAULT NULL,
              `kode_barang_system` varchar(50) DEFAULT NULL,
              `exp_date` text NOT NULL,
              `no_lot` varchar(100) DEFAULT NULL,
              `qty` int(11) NOT NULL,
              `satuan_id` int(11) NOT NULL,
              `gudang_asal` int(11) DEFAULT NULL,
              `user_inputer` varchar(25) NOT NULL,
              `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
            $this->db->query($sql);
            $this->tableExistsCache['tb_tmp_mutasi'] = (bool) $this->db->table_exists('tb_tmp_mutasi');
        }

        if (!$this->has_table_cached('tb_tmp_mutasi')) {
            return FALSE;
        }

        if (!$this->mutasi_add_column_if_missing('tb_tmp_mutasi', 'kode_barang', 'VARCHAR(50) NULL AFTER `nama_barang`')) {
            return FALSE;
        }
        if (!$this->mutasi_add_column_if_missing('tb_tmp_mutasi', 'kode_barang_system', 'VARCHAR(50) NULL AFTER `kode_barang`')) {
            return FALSE;
        }
        if (!$this->mutasi_add_column_if_missing('tb_tmp_mutasi', 'no_lot', 'VARCHAR(100) NULL AFTER `exp_date`')) {
            return FALSE;
        }
        if (!$this->mutasi_add_column_if_missing('tb_tmp_mutasi', 'gudang_asal', 'INT(11) NULL AFTER `satuan_id`')) {
            return FALSE;
        }

        if ($this->has_table_cached('tb_detail_mutasi')) {
            if (!$this->mutasi_add_column_if_missing('tb_detail_mutasi', 'no_lot', 'VARCHAR(100) NULL AFTER `nama_barang`')) {
                return FALSE;
            }
        }

        if ($this->has_table_cached('tb_stock_hold')) {
            if (!$this->mutasi_add_column_if_missing('tb_stock_hold', 'no_lot', 'VARCHAR(100) NULL AFTER `nama_barang`')) {
                return FALSE;
            }
        }

        $this->ensure_mutasi_barang_indexes();

        self::$mutasiSchemaVerified = true;
        return TRUE;
    }

    private function ensure_mutasi_barang_indexes()
    {
        $dbDebug = $this->db->db_debug;
        $this->db->db_debug = FALSE;

        // Pastikan primary key auto_increment pada tb_tmp_mutasi agar insert_id valid
        $colRow = $this->db->query("SHOW COLUMNS FROM `tb_tmp_mutasi` LIKE 'id'")->row_array();
        if ($colRow && stripos((string) ($colRow['Extra'] ?? ''), 'auto_increment') === false) {
            if (strtoupper((string) ($colRow['Key'] ?? '')) !== 'PRI') {
                $this->db->query("ALTER TABLE `tb_tmp_mutasi` MODIFY COLUMN `id` INT(11) NOT NULL AUTO_INCREMENT, ADD PRIMARY KEY (`id`)");
            } else {
                $this->db->query("ALTER TABLE `tb_tmp_mutasi` MODIFY COLUMN `id` INT(11) NOT NULL AUTO_INCREMENT");
            }
        }

        $this->mutasi_add_index_if_missing('tb_tmp_mutasi', 'idx_tmp_mutasi_user', '`user_inputer`');
        $this->mutasi_add_index_if_missing('tb_tmp_mutasi', 'idx_tmp_mutasi_kode', '`kode_barang`');

        if ($this->has_table_cached('tberp_stock_batch')) {
            $this->mutasi_add_index_if_missing('tberp_stock_batch', 'idx_sb_gudang_kd_lot_exp', '`gudang_id`, `kd_barang`, `no_lot`, `expired_date`');
            $this->mutasi_add_index_if_missing('tberp_stock_batch', 'idx_sb_kd_barang', '`kd_barang`');
        }

        if ($this->has_table_cached('tbpo_barang')) {
            $this->mutasi_add_index_if_missing('tbpo_barang', 'idx_tbpo_barang_kode', '`kode_barang`');
            $this->mutasi_add_index_if_missing('tbpo_barang', 'idx_tbpo_barang_nama', '`nama_barang`(100)');
        }

        $this->db->db_debug = $dbDebug;
    }

    private function mutasi_add_index_if_missing($table, $indexName, $columnsSql)
    {
        $exists = $this->db->query("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName])->row_array();
        if (!$exists) {
            $this->db->query("ALTER TABLE `{$table}` ADD INDEX `{$indexName}` ({$columnsSql})");
        }
    }

    private function mutasi_add_column_if_missing($table, $field, $definition)
    {
        if ($this->has_field_cached($field, $table)) {
            return TRUE;
        }

        $dbDebug = $this->db->db_debug;
        $this->db->db_debug = FALSE;
        $result = $this->db->query("ALTER TABLE `{$table}` ADD COLUMN `{$field}` {$definition}");
        $error = $this->db->error();
        $this->db->db_debug = $dbDebug;

        if (!$result && (int) ($error['code'] ?? 0) !== 1060) {
            return FALSE;
        }

        $this->fieldExistsCache[$table . '.' . $field] = true;
        return TRUE;
    }

    private function mutasi_row_value($row, $field, $default = '')
    {
        if (is_array($row) && array_key_exists($field, $row)) {
            return $row[$field];
        }

        if (is_object($row) && isset($row->$field)) {
            return $row->$field;
        }

        return $default;
    }

    private function normalize_mutasi_stock_date($value)
    {
        $value = trim((string) $value);
        if ($value === '' || $value === '0000-00-00') {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $value)) {
            return substr($value, 0, 10);
        }

        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $value, $m)) {
            return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }

        if (preg_match('/^(\d{1,2})-(\d{1,2})-(\d{4})$/', $value, $m)) {
            return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }

        $ts = strtotime($value);
        return $ts ? date('Y-m-d', $ts) : null;
    }

    private function resolve_mutasi_stock_code($row)
    {
        if (!$this->db->table_exists('tbpo_barang')) {
            return '';
        }

        $candidates = [
            trim((string) $this->mutasi_row_value($row, 'kode_barang_system')),
            trim((string) $this->mutasi_row_value($row, 'kode_barang')),
            trim((string) $this->mutasi_row_value($row, 'kd_barang')),
            trim((string) $this->mutasi_row_value($row, 'kode_barang_zahir')),
        ];

        foreach ($candidates as $candidate) {
            if ($candidate === '') {
                continue;
            }

            $cacheKey = 'code:' . $candidate;
            if (array_key_exists($cacheKey, $this->mutasiStockCodeCache)) {
                return $this->mutasiStockCodeCache[$cacheKey];
            }

            $rowBarang = $this->db
                ->select('kode_barang')
                ->from('tbpo_barang')
                ->where('kode_barang', $candidate)
                ->limit(1)
                ->get()
                ->row();

            $this->mutasiStockCodeCache[$cacheKey] = $rowBarang ? $rowBarang->kode_barang : '';
            if ($rowBarang) {
                return $rowBarang->kode_barang;
            }
        }

        $namaBarang = trim((string) $this->mutasi_row_value($row, 'nama_barang'));
        if ($namaBarang === '') {
            return '';
        }

        $cacheKey = 'name:' . $namaBarang;
        if (array_key_exists($cacheKey, $this->mutasiStockCodeCache)) {
            return $this->mutasiStockCodeCache[$cacheKey];
        }

        $rowBarang = $this->db
            ->select('kode_barang')
            ->from('tbpo_barang')
            ->where('nama_barang', $namaBarang)
            ->limit(1)
            ->get()
            ->row();

        $this->mutasiStockCodeCache[$cacheKey] = $rowBarang ? $rowBarang->kode_barang : '';
        return $this->mutasiStockCodeCache[$cacheKey];
    }

    private function build_mutasi_stock_groups($rows, $defaultGudangAsal = null, $defaultGudangTujuan = null)
    {
        $groups = [];

        if (empty($rows)) {
            return [
                'status' => false,
                'msg' => 'Detail mutasi tidak ditemukan'
            ];
        }

        foreach ($rows as $row) {
            $kdBarang = $this->resolve_mutasi_stock_code($row);
            if ($kdBarang === '') {
                return [
                    'status' => false,
                    'msg' => 'Kode barang ' . $this->mutasi_row_value($row, 'nama_barang', '-') . ' tidak ditemukan di tbpo_barang'
                ];
            }

            $qty = (float) $this->mutasi_row_value($row, 'qty', 0);
            if ($qty <= 0) {
                return [
                    'status' => false,
                    'msg' => 'Qty ' . $this->mutasi_row_value($row, 'nama_barang', $kdBarang) . ' tidak valid'
                ];
            }

            $noLot = trim((string) $this->mutasi_row_value($row, 'no_lot'));
            $noLot = $noLot === '' ? '-' : $noLot;
            $expiredDate = $this->normalize_mutasi_stock_date($this->mutasi_row_value($row, 'expired_date', $this->mutasi_row_value($row, 'exp_date')));
            $gudangAsal = $this->mutasi_row_value($row, 'gdg_asal', $this->mutasi_row_value($row, 'gudang_asal', $defaultGudangAsal));
            $gudangTujuan = $this->mutasi_row_value($row, 'gdg_mutasi', $this->mutasi_row_value($row, 'gudang_tujuan', $defaultGudangTujuan));

            if ($gudangAsal === null || $gudangAsal === '' || $gudangTujuan === null || $gudangTujuan === '') {
                return [
                    'status' => false,
                    'msg' => 'Gudang asal/tujuan mutasi tidak valid'
                ];
            }

            $key = implode('|', [$kdBarang, $gudangAsal, $gudangTujuan, $noLot, (string) $expiredDate]);
            if (!isset($groups[$key])) {
                $groups[$key] = [
                    'kd_barang' => $kdBarang,
                    'nama_barang' => $this->mutasi_row_value($row, 'nama_barang', $kdBarang),
                    'gudang_asal' => $gudangAsal,
                    'gudang_tujuan' => $gudangTujuan,
                    'no_lot' => $noLot,
                    'expired_date' => $expiredDate,
                    'qty' => 0,
                ];
            }

            $groups[$key]['qty'] += $qty;
        }

        return [
            'status' => true,
            'groups' => array_values($groups)
        ];
    }

    private function get_mutasi_stock_batch_row($kdBarang, $gudangId, $noLot, $expiredDate)
    {
        $this->db
            ->from('tberp_stock_batch')
            ->where('kd_barang', $kdBarang)
            ->where('gudang_id', $gudangId);

        if ($noLot === '-') {
            $this->db
                ->group_start()
                ->where('no_lot', '-')
                ->or_where('no_lot', '')
                ->or_where('no_lot IS NULL', null, false)
                ->group_end();
        } else {
            $this->db->where('no_lot', $noLot);
        }

        if ($expiredDate === null) {
            $this->db->where('expired_date IS NULL', null, false);
        } else {
            $this->db->where('expired_date', $expiredDate);
        }

        return $this->db->limit(1)->get()->row_array();
    }

    private function apply_mutasi_stock_batch_delta($group, $gudangId, $delta)
    {
        $batch = $this->get_mutasi_stock_batch_row($group['kd_barang'], $gudangId, $group['no_lot'], $group['expired_date']);
        $now = date('Y-m-d H:i:s');

        if ($batch) {
            $this->db->where('id', $batch['id']);

            if ((float) $delta < 0) {
                $this->db->where('(qty_on_hand - qty_reserved) >= ' . abs((float) $delta), null, false);
            }

            $this->db
                ->set('qty_on_hand', 'qty_on_hand + ' . (float) $delta, false)
                ->set('update_at', $now)
                ->update('tberp_stock_batch');

            return $this->db->affected_rows() > 0;
        }

        if ((float) $delta < 0) {
            return false;
        }

        return $this->db->insert('tberp_stock_batch', [
            'kd_barang' => $group['kd_barang'],
            'gudang_id' => $gudangId,
            'no_lot' => $group['no_lot'],
            'expired_date' => $group['expired_date'],
            'qty_on_hand' => (float) $delta,
            'qty_reserved' => 0,
            'created_at' => $now,
            'update_at' => $now
        ]);
    }

    private function insert_mutasi_stock_ledger($group, $gudangId, $tipe, $refNo, $refType)
    {
        return $this->db->insert('tberp_stock_ledger', [
            'kd_barang' => $group['kd_barang'],
            'gudang_id' => $gudangId,
            'no_lot' => $group['no_lot'],
            'expired_date' => $group['expired_date'],
            'qty' => $group['qty'],
            'tipe' => $tipe,
            'ref_no' => $refNo,
            'ref_type' => $refType,
            'created_at' => date('Y-m-d H:i:s')
        ]);
    }

    private function validate_mutasi_stock_groups_available($groups, $gudangField)
    {
        if (!$this->db->table_exists('tberp_stock_batch') || !$this->db->table_exists('tberp_stock_ledger')) {
            return [
                'status' => false,
                'msg' => 'Tabel tberp_stock_batch / tberp_stock_ledger belum tersedia'
            ];
        }

        foreach ($groups as $group) {
            $batch = $this->get_mutasi_stock_batch_row($group['kd_barang'], $group[$gudangField], $group['no_lot'], $group['expired_date']);
            $available = $batch
                ? ((float) $batch['qty_on_hand'] - (float) $batch['qty_reserved'])
                : 0;

            if ($available + 0.0001 < (float) $group['qty']) {
                return [
                    'status' => false,
                    'msg' => 'Qty ' . $group['nama_barang'] . ' lot ' . $group['no_lot'] . ' melebihi stok tersedia. Tersedia: ' . rtrim(rtrim(number_format($available, 3, '.', ''), '0'), '.')
                ];
            }
        }

        return ['status' => true];
    }

    public function validate_mutasi_stock_available($rows, $defaultGudangAsal, $defaultGudangTujuan = null)
    {
        $groups = $this->build_mutasi_stock_groups($rows, $defaultGudangAsal, $defaultGudangTujuan);
        if (!$groups['status']) {
            return $groups;
        }

        $valid = $this->validate_mutasi_stock_groups_available($groups['groups'], 'gudang_asal');
        if (!$valid['status']) {
            return $valid;
        }

        return [
            'status' => true,
            'groups' => $groups['groups']
        ];
    }

    public function post_mutasi_stock($rows, $defaultGudangAsal, $defaultGudangTujuan, $noreff)
    {
        $valid = $this->validate_mutasi_stock_available($rows, $defaultGudangAsal, $defaultGudangTujuan);
        if (!$valid['status']) {
            return $valid;
        }

        foreach ($valid['groups'] as $group) {
            if (!$this->apply_mutasi_stock_batch_delta($group, $group['gudang_asal'], -1 * (float) $group['qty'])) {
                return ['status' => false, 'msg' => 'Gagal mengurangi stok gudang asal'];
            }

            if (!$this->apply_mutasi_stock_batch_delta($group, $group['gudang_tujuan'], (float) $group['qty'])) {
                return ['status' => false, 'msg' => 'Gagal menambah stok gudang tujuan'];
            }

            if (!$this->insert_mutasi_stock_ledger($group, $group['gudang_asal'], 'OUT', $noreff, 'MUTASI_BARANG')) {
                return ['status' => false, 'msg' => 'Gagal membuat ledger OUT mutasi'];
            }

            if (!$this->insert_mutasi_stock_ledger($group, $group['gudang_tujuan'], 'IN', $noreff, 'MUTASI_BARANG')) {
                return ['status' => false, 'msg' => 'Gagal membuat ledger IN mutasi'];
            }
        }

        return ['status' => true];
    }

    public function reverse_mutasi_stock($noreff)
    {
        $details = $this->db
            ->where('noreff', $noreff)
            ->get('tb_detail_mutasi')
            ->result();

        if (!$details) {
            return ['status' => false, 'msg' => 'Detail mutasi tidak ditemukan'];
        }

        $groups = $this->build_mutasi_stock_groups($details);
        if (!$groups['status']) {
            return $groups;
        }

        $valid = $this->validate_mutasi_stock_groups_available($groups['groups'], 'gudang_tujuan');
        if (!$valid['status']) {
            return $valid;
        }

        foreach ($groups['groups'] as $group) {
            if (!$this->apply_mutasi_stock_batch_delta($group, $group['gudang_tujuan'], -1 * (float) $group['qty'])) {
                return ['status' => false, 'msg' => 'Gagal mengurangi stok gudang tujuan saat reversal'];
            }

            if (!$this->apply_mutasi_stock_batch_delta($group, $group['gudang_asal'], (float) $group['qty'])) {
                return ['status' => false, 'msg' => 'Gagal mengembalikan stok gudang asal saat reversal'];
            }

            if (!$this->insert_mutasi_stock_ledger($group, $group['gudang_tujuan'], 'OUT', $noreff, 'MUTASI_BARANG_REVERSAL')) {
                return ['status' => false, 'msg' => 'Gagal membuat ledger reversal OUT'];
            }

            if (!$this->insert_mutasi_stock_ledger($group, $group['gudang_asal'], 'IN', $noreff, 'MUTASI_BARANG_REVERSAL')) {
                return ['status' => false, 'msg' => 'Gagal membuat ledger reversal IN'];
            }
        }

        return ['status' => true];
    }

    private function barang_mutasi_search_sql($search, &$params)
    {
        if ($search === '') {
            return '';
        }

        $like = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;

        return " AND (stock.kd_barang LIKE ? OR b.nama_barang LIKE ?) ";
    }

    public function count_barang_mutasi_by_gudang($id_gudang, $search = '')
    {
        if (!$id_gudang || !$this->has_table_cached('tberp_stock_batch')) {
            return 0;
        }

        $params = [(string) $id_gudang];
        $whereSearch = $this->barang_mutasi_search_sql($search, $params);

        // Hitung barang per gudang dengan agregasi batch terlebih dahulu sebelum join ke master tbpo_barang
        $row = $this->db->query("
            SELECT COUNT(*) AS total_rows
            FROM (
                SELECT sb.kd_barang
                FROM tberp_stock_batch sb
                WHERE sb.gudang_id = ?
                GROUP BY sb.kd_barang
                HAVING COALESCE(SUM(sb.qty_on_hand - sb.qty_reserved), 0) > 0
            ) stock
            INNER JOIN (
                SELECT kode_barang, MAX(TRIM(nama_barang)) AS nama_barang
                FROM tbpo_barang
                WHERE TRIM(COALESCE(nama_barang, '')) <> ''
                GROUP BY kode_barang
            ) b ON b.kode_barang = stock.kd_barang
            WHERE 1=1
                {$whereSearch}
        ", $params)->row();

        return $row ? (int) $row->total_rows : 0;
    }

    public function get_barang_mutasi_by_gudang($id_gudang, $search = '', $limit = 100, $offset = 0)
    {
        if (!$id_gudang || !$this->has_table_cached('tberp_stock_batch')) {
            return [];
        }

        $limit = max(1, (int) $limit);
        $offset = max(0, (int) $offset);
        $params = [(string) $id_gudang];
        $whereSearch = $this->barang_mutasi_search_sql($search, $params);

        // Sajikan nama_barang dari master tbpo_barang dengan agregasi stok per kd_barang terlebih dahulu agar jauh lebih cepat
        return $this->db->query("
            SELECT
                stock.kd_barang AS kd_barang,
                stock.kd_barang AS kode_barang_system,
                b.nama_barang AS nama_barang,
                COALESCE(NULLIF(b.satuan, ''), 'Pcs') AS satuan_nama,
                COALESCE(s.id_satuan, 2) AS satuan_id,
                stock.qty
            FROM (
                SELECT
                    sb.kd_barang,
                    COALESCE(SUM(sb.qty_on_hand - sb.qty_reserved), 0) AS qty
                FROM tberp_stock_batch sb
                WHERE sb.gudang_id = ?
                GROUP BY sb.kd_barang
                HAVING qty > 0
            ) stock
            INNER JOIN (
                SELECT
                    kode_barang,
                    MAX(TRIM(nama_barang)) AS nama_barang,
                    MAX(satuan) AS satuan
                FROM tbpo_barang
                WHERE TRIM(COALESCE(nama_barang, '')) <> ''
                GROUP BY kode_barang
            ) b ON b.kode_barang = stock.kd_barang
            LEFT JOIN (
                SELECT LOWER(TRIM(nm_satuan)) AS nm_lower, MIN(id_satuan) AS id_satuan
                FROM tbpo_satuan
                GROUP BY LOWER(TRIM(nm_satuan))
            ) s ON s.nm_lower = LOWER(COALESCE(NULLIF(b.satuan, ''), 'Pcs'))
            WHERE 1=1
                {$whereSearch}
            ORDER BY b.nama_barang ASC
            LIMIT {$offset}, {$limit}
        ", $params)->result();
    }

    public function count_mutasi_lot_options($id_gudang, $kode_barang_system = '', $nama_barang = '', $search = '')
    {
        if (!$id_gudang || !$this->has_table_cached('tberp_stock_batch')) {
            return 0;
        }

        $params = [(string) $id_gudang];
        $joinBarang = '';
        $whereItem = '';
        if ($kode_barang_system !== '') {
            $whereItem = " AND sb.kd_barang = ? ";
            $params[] = $kode_barang_system;
        } elseif ($nama_barang !== '') {
            $joinBarang = " LEFT JOIN tbpo_barang b ON b.kode_barang = sb.kd_barang ";
            $whereItem = " AND b.nama_barang = ? ";
            $params[] = $nama_barang;
        } else {
            return 0;
        }

        $whereSearch = '';
        if ($search !== '') {
            $whereSearch = " AND (COALESCE(NULLIF(sb.no_lot, ''), '-') LIKE ? OR sb.expired_date LIKE ?) ";
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
        }

        $row = $this->db->query("
            SELECT COUNT(*) AS total_rows
            FROM (
                SELECT
                    COALESCE(NULLIF(sb.no_lot, ''), '-') AS no_lot,
                    sb.expired_date AS exp_date,
                    COALESCE(SUM(sb.qty_on_hand - sb.qty_reserved), 0) AS qty_gudang
                FROM tberp_stock_batch sb
                {$joinBarang}
                WHERE sb.gudang_id = ?
                    {$whereItem}
                    {$whereSearch}
                GROUP BY COALESCE(NULLIF(sb.no_lot, ''), '-'), sb.expired_date
                HAVING qty_gudang > 0
            ) lot_stock
        ", $params)->row();

        return $row ? (int) $row->total_rows : 0;
    }

    public function get_mutasi_lot_options($id_gudang, $kode_barang_system = '', $nama_barang = '', $search = '', $limit = 0, $offset = 0)
    {
        if (!$id_gudang || !$this->has_table_cached('tberp_stock_batch')) {
            return [];
        }

        $params = [(string) $id_gudang];
        $joinBarang = '';
        $whereItem = '';
        if ($kode_barang_system !== '') {
            $whereItem = " AND sb.kd_barang = ? ";
            $params[] = $kode_barang_system;
        } elseif ($nama_barang !== '') {
            $joinBarang = " LEFT JOIN tbpo_barang b ON b.kode_barang = sb.kd_barang ";
            $whereItem = " AND b.nama_barang = ? ";
            $params[] = $nama_barang;
        } else {
            return [];
        }

        $whereSearch = '';
        if ($search !== '') {
            $whereSearch = " AND (COALESCE(NULLIF(sb.no_lot, ''), '-') LIKE ? OR sb.expired_date LIKE ?) ";
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
        }

        $limitSql = '';
        if ((int) $limit > 0) {
            $limit = max(1, (int) $limit);
            $offset = max(0, (int) $offset);
            $limitSql = " LIMIT {$offset}, {$limit}";
        }

        return $this->db->query("
            SELECT
                COALESCE(NULLIF(sb.no_lot, ''), '-') AS no_lot,
                sb.expired_date AS exp_date,
                COALESCE(SUM(sb.qty_on_hand - sb.qty_reserved), 0) AS qty_gudang
            FROM tberp_stock_batch sb
            {$joinBarang}
            WHERE sb.gudang_id = ?
                {$whereItem}
                {$whereSearch}
            GROUP BY COALESCE(NULLIF(sb.no_lot, ''), '-'), sb.expired_date
            HAVING qty_gudang > 0
            ORDER BY sb.expired_date ASC, no_lot ASC
            {$limitSql}
        ", $params)->result();
    }

    public function get_mutasi_lot_select2($id_gudang, $kode_barang_system = '', $nama_barang = '', $search = '', $limit = 20)
    {
        if (!$id_gudang || !$this->has_table_cached('tberp_stock_batch')) {
            return [];
        }

        $params = [(string) $id_gudang];
        $joinBarang = '';
        $whereItem = '';
        if ($kode_barang_system !== '') {
            $whereItem = " AND sb.kd_barang = ? ";
            $params[] = $kode_barang_system;
        } elseif ($nama_barang !== '') {
            $joinBarang = " LEFT JOIN tbpo_barang b ON b.kode_barang = sb.kd_barang ";
            $whereItem = " AND b.nama_barang = ? ";
            $params[] = $nama_barang;
        } else {
            return [];
        }

        $whereSearch = '';
        if ($search !== '') {
            $whereSearch = " AND COALESCE(NULLIF(sb.no_lot, ''), '-') LIKE ? ";
            $params[] = '%' . $search . '%';
        }

        $limit = max(1, min(50, (int) $limit));

        return $this->db->query("
            SELECT
                COALESCE(NULLIF(sb.no_lot, ''), '-') AS no_lot,
                COALESCE(SUM(sb.qty_on_hand - sb.qty_reserved), 0) AS qty_gudang
            FROM tberp_stock_batch sb
            {$joinBarang}
            WHERE sb.gudang_id = ?
                {$whereItem}
                {$whereSearch}
            GROUP BY COALESCE(NULLIF(sb.no_lot, ''), '-')
            HAVING qty_gudang > 0
            ORDER BY no_lot ASC
            LIMIT {$limit}
        ", $params)->result();
    }

    public function get_mutasi_exp_select2($id_gudang, $kode_barang_system = '', $nama_barang = '', $no_lot = '', $search = '', $limit = 20)
    {
        if (!$id_gudang || $no_lot === '' || !$this->has_table_cached('tberp_stock_batch')) {
            return [];
        }

        $params = [(string) $id_gudang, $no_lot];
        $joinBarang = '';
        $whereItem = '';
        if ($kode_barang_system !== '') {
            $whereItem = " AND sb.kd_barang = ? ";
            $params[] = $kode_barang_system;
        } elseif ($nama_barang !== '') {
            $joinBarang = " LEFT JOIN tbpo_barang b ON b.kode_barang = sb.kd_barang ";
            $whereItem = " AND b.nama_barang = ? ";
            $params[] = $nama_barang;
        } else {
            return [];
        }

        $whereSearch = '';
        if ($search !== '') {
            $whereSearch = " AND sb.expired_date LIKE ? ";
            $params[] = '%' . $search . '%';
        }

        $limit = max(1, min(50, (int) $limit));

        return $this->db->query("
            SELECT
                sb.expired_date AS exp_date,
                COALESCE(SUM(sb.qty_on_hand - sb.qty_reserved), 0) AS qty_gudang
            FROM tberp_stock_batch sb
            {$joinBarang}
            WHERE sb.gudang_id = ?
                AND COALESCE(NULLIF(sb.no_lot, ''), '-') = ?
                {$whereItem}
                {$whereSearch}
            GROUP BY sb.expired_date
            HAVING qty_gudang > 0
            ORDER BY sb.expired_date ASC
            LIMIT {$limit}
        ", $params)->result();
    }

    public function get_mutasi_lot_qty($id_gudang, $kode_barang_system, $nama_barang, $no_lot, $exp_date)
    {
        if (!$this->has_table_cached('tberp_stock_batch')) {
            return 0;
        }

        $params = [(string) $id_gudang, $no_lot, $this->normalize_mutasi_stock_date($exp_date)];
        $joinBarang = '';
        $whereItem = '';

        if ($kode_barang_system !== '') {
            $whereItem = " AND sb.kd_barang = ? ";
            $params[] = $kode_barang_system;
        } elseif ($nama_barang !== '') {
            $joinBarang = " LEFT JOIN tbpo_barang b ON b.kode_barang = sb.kd_barang ";
            $whereItem = " AND b.nama_barang = ? ";
            $params[] = $nama_barang;
        } else {
            return 0;
        }

        $row = $this->db->query("
            SELECT COALESCE(SUM(sb.qty_on_hand - sb.qty_reserved), 0) AS qty_gudang
            FROM tberp_stock_batch sb
            {$joinBarang}
            WHERE sb.gudang_id = ?
                AND COALESCE(NULLIF(sb.no_lot, ''), '-') = ?
                AND sb.expired_date = ?
                {$whereItem}
        ", $params)->row();

        return $row ? (float) $row->qty_gudang : 0;
    }

    public function get_mutasi_item_total_qty($id_gudang, $kode_barang_system = '', $nama_barang = '')
    {
        if (!$id_gudang || !$this->has_table_cached('tberp_stock_batch')) {
            return 0;
        }

        $params = [(string) $id_gudang];
        $joinBarang = '';
        $whereItem = '';

        if ($kode_barang_system !== '') {
            $whereItem = " AND sb.kd_barang = ? ";
            $params[] = $kode_barang_system;
        } elseif ($nama_barang !== '') {
            $joinBarang = " LEFT JOIN tbpo_barang b ON b.kode_barang = sb.kd_barang ";
            $whereItem = " AND b.nama_barang = ? ";
            $params[] = $nama_barang;
        } else {
            return 0;
        }

        $row = $this->db->query("
            SELECT COALESCE(SUM(sb.qty_on_hand - sb.qty_reserved), 0) AS qty_gudang
            FROM tberp_stock_batch sb
            {$joinBarang}
            WHERE sb.gudang_id = ?
                {$whereItem}
        ", $params)->row();

        return $row ? (float) $row->qty_gudang : 0;
    }

    public function get_mutasi_satuan_options()
    {
        if (!$this->has_table_cached('tbpo_satuan')) {
            return [];
        }

        return $this->db
            ->select('id_satuan, nm_satuan')
            ->from('tbpo_satuan')
            ->order_by('nm_satuan', 'ASC')
            ->get()
            ->result();
    }

    public function is_mutasi_satuan_exists($id_satuan)
    {
        if (!$this->has_table_cached('tbpo_satuan')) {
            return FALSE;
        }

        return $this->db
            ->where('id_satuan', (int) $id_satuan)
            ->limit(1)
            ->count_all_results('tbpo_satuan') > 0;
    }

    public function insert_tmp_mutasi($data)
    {
        return $this->db->insert('tb_tmp_mutasi', $data);
    }

    public function insert_mutasi($data)
    {
        return $this->db->insert('tb_mutasi', $data);
    }

    public function insert_retur_detail($data)
    {
        return $this->db->insert('tb_detail_retur_barang', $data);
    }

    public function delete_retur_detail($id)
    {
        return $this->db->where('id', $id)->delete('tb_detail_retur_barang');
    }

    public function update_retur_detail_status_by_kd_retur($kd_retur, $retur_type = 2, $status = '1')
    {
        $this->db->where('kd_retur', $kd_retur)
            ->where('retur_type', $retur_type)
            ->where('status_data', 2)
            ->update('tb_detail_retur_barang', ['status_data' => $status]);

        return $this->db->affected_rows();
    }

    public function insert_retur_header($data)
    {
        return $this->db->insert('tb_retur_barang', $data);
    }

    public function get_latest_retur_header_by_type($type_retur)
    {
        return $this->db
            ->where('type_retur', $type_retur)
            ->order_by('input_at', 'DESC')
            ->limit(1)
            ->get('tb_retur_barang')
            ->row();
    }

    public function generate_kd_retur_by_type($type_retur)
    {
        $prefix = ($type_retur == 1) ? 'QRTUR01' : 'QRTUR02';
        $today = date('dmY');
        $base = $prefix . $today;

        $last = $this->db
            ->select('kd_retur')
            ->where('type_retur', $type_retur)
            ->like('kd_retur', $base, 'after')
            ->order_by('kd_retur', 'DESC')
            ->limit(1)
            ->get('tb_retur_barang')
            ->row();

        if ($last && !empty($last->kd_retur)) {
            $last_no = (int)substr($last->kd_retur, -3);
            $next_no = $last_no + 1;
            return $base . str_pad($next_no, 3, '0', STR_PAD_LEFT);
        }

        return $base . '001';
    }

    public function get_retur_detail($retur_type = 2, $status_data = 2)
    {
        return $this->db
            ->select('d.id, d.kd_faktur, d.kd_barang, m.nama_barang, d.tgl_expired, d.no_lot, d.qty')
            ->from('tb_detail_retur_barang d')
            ->join('tbpo_barang m', 'm.kode_barang = d.kd_barang', 'left')
            ->where('d.retur_type', $retur_type)
            ->where('d.status_data', $status_data)
            ->order_by('d.tgl_input', 'DESC')
            ->get()
            ->result();
    }

    public function get_retur_dashboard()
    {
        $rows = [];

        if ($this->db->table_exists('tb_retur_pembelian')) {
            $rows = array_merge($rows, $this->get_retur_pembelian_dashboard_rows());
        }

        if ($this->db->table_exists('tb_retur_barang')) {
            $rows = array_merge($rows, $this->get_retur_legacy_dashboard_rows());
        }

        usort($rows, function ($a, $b) {
            $timeA = strtotime($a['sort_at'] ?: $a['tanggal_retur']);
            $timeB = strtotime($b['sort_at'] ?: $b['tanggal_retur']);
            return $timeB <=> $timeA;
        });

        return array_map(function ($row) {
            return (object)$row;
        }, array_slice($rows, 0, 200));
    }

    private function get_retur_pembelian_dashboard_rows()
    {
        $sub = $this->db
            ->select('id_retur_pembelian, COUNT(id_detail_retur_pembelian) AS total_item')
            ->from('tb_retur_pembelian_detail')
            ->group_by('id_retur_pembelian')
            ->get_compiled_select();

        $rows = $this->db
            ->select("
                'purchase_return' AS source_type,
                r.id_retur_pembelian AS source_id,
                r.no_retur_pembelian AS no_retur,
                r.tanggal_retur,
                r.created_at AS sort_at,
                'Retur Pembelian' AS jenis_retur,
                COALESCE(NULLIF(TRIM(l.nomor_lpb), ''), '-') AS nomor_lpb,
                COALESCE(NULLIF(TRIM(r.no_po), ''), NULLIF(TRIM(r.kd_po), ''), '-') AS nomor_po,
                COALESCE(NULLIF(TRIM(s.nama_suplier), ''), NULLIF(TRIM(r.kd_supplier), ''), '-') AS partner,
                r.alasan_retur AS keterangan,
                COALESCE(d.total_item, 0) AS total_item,
                r.total_dpp,
                r.total_ppn,
                r.grand_total,
                r.status
            ", false)
            ->from('tb_retur_pembelian r')
            ->join('tb_lpb l', 'l.id_lpb = r.id_lpb', 'left')
            ->join('tbpo_suplier s', 's.kd_suplier = r.kd_supplier', 'left')
            ->join("($sub) d", 'd.id_retur_pembelian = r.id_retur_pembelian', 'left', false)
            ->order_by('r.created_at', 'DESC')
            ->limit(200)
            ->get()
            ->result_array();

        return $rows;
    }

    private function get_retur_penjualan_dashboard_rows()
    {
        $sub = $this->db
            ->select('id_retur, COUNT(id_retur_detail) AS total_item, SUM(qty_retur * harga_satuan) AS grand_total')
            ->from('tbrp_retur_penjualan_detail')
            ->group_by('id_retur')
            ->get_compiled_select();

        return $this->db
            ->select("
                'sales_return' AS source_type,
                r.id_retur AS source_id,
                r.no_retur,
                r.tanggal_retur,
                r.create_at_retur AS sort_at,
                'Retur Penjualan' AS jenis_retur,
                '-' AS nomor_lpb,
                COALESCE(NULLIF(TRIM(r.no_spr), ''), NULLIF(TRIM(r.no_faktur_potong), ''), '-') AS nomor_po,
                COALESCE(NULLIF(TRIM(r.nama_customer), ''), NULLIF(TRIM(c.nama_customer), ''), NULLIF(TRIM(r.kd_customer), ''), '-') AS partner,
                r.catatan_logistik AS keterangan,
                COALESCE(d.total_item, 0) AS total_item,
                0 AS total_dpp,
                0 AS total_ppn,
                COALESCE(d.grand_total, 0) AS grand_total,
                r.status_retur AS status
            ", false)
            ->from('tbrp_retur_penjualan_header r')
            ->join('tb_customer c', 'c.kd_customer = r.kd_customer', 'left')
            ->join("($sub) d", 'd.id_retur = r.id_retur', 'left', false)
            ->order_by('r.create_at_retur', 'DESC')
            ->limit(200)
            ->get()
            ->result_array();
    }

    private function get_retur_legacy_dashboard_rows()
    {
        $sub = $this->db
            ->select('kd_retur, COUNT(kd_barang) AS total_item')
            ->from('tb_detail_retur_barang')
            ->group_by('kd_retur')
            ->get_compiled_select();

        $rows = $this->db
            ->select("
                'legacy_ics' AS source_type,
                r.id AS source_id,
                r.kd_retur AS no_retur,
                DATE(r.input_at) AS tanggal_retur,
                r.input_at AS sort_at,
                CASE WHEN r.type_retur = 1 THEN 'Retur Pembelian Lama' WHEN r.type_retur = 2 THEN 'Retur Penjualan Lama' ELSE 'Retur Lama' END AS jenis_retur,
                '-' AS nomor_lpb,
                '-' AS nomor_po,
                '-' AS partner,
                r.keterangan,
                COALESCE(d.total_item, 0) AS total_item,
                NULL AS total_dpp,
                NULL AS total_ppn,
                NULL AS grand_total,
                r.status
            ", false)
            ->from('tb_retur_barang r')
            ->join("($sub) d", 'd.kd_retur = r.kd_retur', 'left', false)
            ->where('r.type_retur', 1)
            ->order_by('r.input_at', 'DESC')
            ->limit(200)
            ->get()
            ->result_array();

        return $rows;
    }

    public function get_retur_detail_by_kd($kd_retur)
    {
        return $this->db
            ->select('kd_faktur, kd_barang, no_lot, tgl_expired, qty')
            ->from('tb_detail_retur_barang')
            ->where('kd_retur', $kd_retur)
            ->order_by('tgl_input', 'DESC')
            ->get()
            ->result();
    }

    public function insert_log($data)
    {
        return $this->db->insert('tb_log_mutasi', $data);
    }

    public function clear_tmp($user)
    {
        return $this->db->where('user_inputer', $user)->delete('tb_tmp_mutasi');
    }

    public function get_tmp_mutasi_by_user($user_id, $id_filter = null)
    {
        $this->ensure_mutasi_barang_schema();

        if (!$this->has_table_cached('tb_tmp_mutasi')) {
            return [];
        }

        $hasBarangKode = $this->has_table_cached('tbpo_barang') && $this->has_field_cached('kode_barang', 'tbpo_barang');
        $hasBarangSystem = $this->has_table_cached('tbpo_barang') && $this->has_field_cached('kode_barang_system', 'tbpo_barang');

        $hasTmpKode = $this->has_field_cached('kode_barang', 'tb_tmp_mutasi');
        $hasTmpSystem = $this->has_field_cached('kode_barang_system', 'tb_tmp_mutasi');
        $hasTmpLot = $this->has_field_cached('no_lot', 'tb_tmp_mutasi');
        $hasTmpGudang = $this->has_field_cached('gudang_asal', 'tb_tmp_mutasi');

        $selectKodeBarang = $hasTmpKode
            ? "COALESCE(NULLIF(a.kode_barang, ''), " . ($hasBarangKode ? "b.kode_barang" : "''") . ")"
            : ($hasBarangKode ? "b.kode_barang" : "''");
        $selectKodeSystem = $hasTmpSystem
            ? "COALESCE(NULLIF(a.kode_barang_system, ''), " . ($hasBarangSystem ? "b.kode_barang_system" : ($hasBarangKode ? "b.kode_barang" : "''")) . ")"
            : ($hasBarangSystem ? "b.kode_barang_system" : ($hasBarangKode ? "b.kode_barang" : "''"));
        $selectNoLot = $hasTmpLot
            ? "COALESCE(a.no_lot, '')"
            : "''";
        $selectGudangAsal = $hasTmpGudang
            ? "a.gudang_asal"
            : "NULL";

        $joinConds = [];
        if ($hasTmpKode && $hasBarangKode) {
            $joinConds[] = "b.kode_barang = a.kode_barang";
        }
        if ($hasTmpSystem && $hasBarangSystem) {
            $joinConds[] = "b.kode_barang_system = a.kode_barang_system";
        }
        if (empty($joinConds)) {
            $joinConds[] = "b.nama_barang = a.nama_barang";
        } elseif ($hasTmpKode && $hasBarangKode) {
            $joinConds[] = "(COALESCE(a.kode_barang, '') = '' AND b.nama_barang = a.nama_barang)";
        }
        $joinSql = implode(' OR ', $joinConds);

        $params = [$user_id];
        $whereId = '';
        if ($id_filter !== null) {
            $whereId = " AND a.id = ? ";
            $params[] = (int) $id_filter;
        }

        $sql = "SELECT 
        a.id,
        {$selectKodeSystem} AS kode_barang_system,
        {$selectKodeBarang} AS kd_barang,
        a.nama_barang,
        {$selectNoLot} AS no_lot,
        a.exp_date,
        a.qty,
        a.satuan_id,
        {$selectGudangAsal} AS gudang_asal,
        COALESCE(s.nm_satuan, CASE WHEN a.satuan_id = 1 THEN 'Btl' WHEN a.satuan_id = 2 THEN 'Pcs' WHEN a.satuan_id = 3 THEN 'Box' ELSE 'Pcs' END) AS satuan_nama,
        a.user_inputer
        FROM tb_tmp_mutasi a
        LEFT JOIN tbpo_barang b ON ({$joinSql})
        LEFT JOIN tbpo_satuan s ON s.id_satuan = a.satuan_id
        WHERE a.user_inputer = ?
        {$whereId}
        GROUP BY a.id, a.nama_barang, a.exp_date, a.qty, a.satuan_id, a.user_inputer
        ORDER BY a.id ASC";
        return $this->db->query($sql, $params)->result();
    }

    public function get_tmp_mutasi_item($id, $user_id)
    {
        $rows = $this->get_tmp_mutasi_by_user($user_id, (int) $id);
        return !empty($rows) ? $rows[0] : null;
    }

    public function update_tmp_mutasi($id, $user_id, $data)
    {
        return $this->db->where([
            'id' => $id,
            'user_inputer' => $user_id
        ])->update('tb_tmp_mutasi', $data);
    }

    public function delete_tmp_mutasi($id, $user_id)
    {
        return $this->db->where([
            'id' => $id,
            'user_inputer' => $user_id
        ])->delete('tb_tmp_mutasi');
    }


    public function clear_tmp_mutasi($user_id)
    {
        return $this->db->where('user_inputer', $user_id)
            ->delete('tb_tmp_mutasi');
    }

    // LOGISTIK V2

    protected $view = 'v_saldo_stock';

    public function get_saldo($filter = [])
    {
        if (!empty($filter['kode_barang_system'])) {
            $this->db->where('kode_barang_system', $filter['kode_barang_system']);
        }

        if (!empty($filter['id_gudang'])) {
            $this->db->where('id_gudang', $filter['id_gudang']);
        }

        if (!empty($filter['no_lot'])) {
            $this->db->where('no_lot', $filter['no_lot']);
        }

        if (!empty($filter['exp_date'])) {
            $this->db->where('exp_date', $filter['exp_date']);
        }

        return $this->db->get($this->view)->result();
    }

    public function create_header_lpb($data)
    {
        return $this->db->insert('ics_lpb_header', $data);
    }

    public function create_detail_lpn($data)
    {
        return $this->db->insert_batch('ics_lpb_detail', $data);
    }

    public function post_lpb($kode_faktur)
    {
        $this->db->where('kode_faktur', $kode_faktur)
            ->update('ics_lpb_header', ['status' => 'POSTED']);
    }

    public function get_faktur_mutasi()
    {
        $sql = "SELECT 
        a.id,
        a.keterangan,
        a.noreff,
        a.tgl_transaksi,
        b.nama_gudang as gudang_a,
        c.nama_gudang as gudang_b,
        a.status,
        d.nm_karyawan
        FROM tb_mutasi a
        JOIN (
            SELECT noreff, MAX(id) AS id
            FROM tb_mutasi
            GROUP BY noreff
        ) latest_mutasi ON latest_mutasi.id = a.id
        JOIN tb_gudang b ON b.id_gudang = a.gudang_asal
        JOIN tb_gudang c ON c.id_gudang = a.gudang_mutasi
        LEFT JOIN (
            SELECT nik, MIN(nm_karyawan) AS nm_karyawan
            FROM (
                SELECT nik, nama_lngkp AS nm_karyawan FROM tb_users WHERE nik IS NOT NULL AND nik <> ''
                UNION ALL
                SELECT username AS nik, nama_lngkp AS nm_karyawan FROM tb_users WHERE username IS NOT NULL AND username <> ''
                UNION ALL
                SELECT nik, nm_karyawan FROM tb_karyawan WHERE nik IS NOT NULL AND nik <> ''
            ) u_all
            GROUP BY nik
        ) d ON " . $this->karyawan_nik_match_sql() . "
        ORDER BY a.tgl_transaksi DESC, a.id DESC
        ";
        return $this->db->query($sql)->result();
    }

    public function filter_mutasi($gudang, $daterange, $status)
    {
        $this->db->select("
        a.*, 
        b.nama_gudang gudang_a,
        c.nama_gudang gudang_b,
        d.nm_karyawan
    ");
        $this->db->from('tb_mutasi a');
        $this->db->join('(SELECT noreff, MAX(id) AS id FROM tb_mutasi GROUP BY noreff) latest_mutasi', 'latest_mutasi.id = a.id', 'inner', false);
        $this->db->join('tb_gudang b', 'b.id_gudang=a.gudang_asal');
        $this->db->join('tb_gudang c', 'c.id_gudang=a.gudang_mutasi');
        $this->db->join("(SELECT nik, MIN(nm_karyawan) AS nm_karyawan FROM (SELECT nik, nama_lngkp AS nm_karyawan FROM tb_users WHERE nik IS NOT NULL AND nik <> '' UNION ALL SELECT username AS nik, nama_lngkp AS nm_karyawan FROM tb_users WHERE username IS NOT NULL AND username <> '' UNION ALL SELECT nik, nm_karyawan FROM tb_karyawan WHERE nik IS NOT NULL AND nik <> '') u_all GROUP BY nik) d", $this->karyawan_nik_match_sql(), 'left', false);

        if ($gudang) $this->db->where('a.gudang_asal', $gudang);
        if ($status) $this->db->where('a.status', $status);

        if ($daterange) {
            [$start, $end] = explode(' - ', $daterange);
            $this->db->where('a.tgl_transaksi >=', date('Y-m-d', strtotime($start)));
            $this->db->where('a.tgl_transaksi <=', date('Y-m-d', strtotime($end)));
        }

        $this->db->order_by('a.tgl_transaksi', 'DESC');
        $this->db->order_by('a.id', 'DESC');

        return $this->db->get()->result();
    }

    public function generate_noreff()
    {
        $date = date('Ymd');

        $this->db->like('noreff', "KIUMTSI$date", 'after');
        $this->db->order_by('id', 'DESC');
        $last = $this->db->get('tb_mutasi')->row();

        $no = 1;
        if ($last) {
            $no = (int) substr($last->noreff, -4) + 1;
        }

        return "KIUMTSI$date" . str_pad($no, 4, '0', STR_PAD_LEFT);
    }

    public function get_mutasi_header($noreff)
    {
        return $this->db
            ->select('
            h.*,
            gdga.nama_gudang AS nama_gudang_asal,
            gdgb.nama_gudang AS nama_gudang_tujuan
        ')
            ->from('tb_mutasi h')
            ->join('tb_gudang gdga', 'gdga.id_gudang = h.gudang_asal', 'left')
            ->join('tb_gudang gdgb', 'gdgb.id_gudang = h.gudang_mutasi', 'left')
            ->where('h.noreff', $noreff)
            ->get()
            ->row();
    }


    public function get_mutasi_detail($noreff, $status)
    {
        if ($status === 'HOLD') {
            return $this->db
                ->where('noref', $noreff)
                ->get('tb_stock_hold')
                ->result();
        }

        return $this->db
            ->where('noreff', $noreff)
            ->get('tb_detail_mutasi')
            ->result();
    }


    public function query_view_saldo()
    {
        return $this->db->query("SELECT
            g.id_gudang,
            g.nama_gudang,
            mb.kd_barang_zahir,
            mb.kd_barang,
            sa.nama_barang,
            sa.exp_date,
            IFNULL(sa.qty, 0) AS saldo_awal,
            IFNULL(po.qty_in, 0) AS qty_in,
            IFNULL(do.qty_out, 0) AS qty_do,
            IFNULL(mu.qty_mutasi_out, 0) AS qty_mutasi,
            (
                IFNULL(sa.qty, 0)
                + IFNULL(po.qty_in, 0)
                - IFNULL(do.qty_out, 0)
                - IFNULL(mu.qty_mutasi_out, 0)
            ) AS saldo_realtime
        FROM tb_saldo_awal sa
        JOIN tbpo_barang mb
            ON mb.kode_barang = sa.kode_barang_system
        JOIN tb_gudang_wilayah gw
            ON gw.id_wilayah = sa.wilayah_id
        JOIN tb_gudang g
            ON g.id_gudang = gw.id_gudang
        LEFT JOIN (
            SELECT
                nama_barang,
                exp_date,
                SUM(qty) AS qty_in
            FROM tb_ics_po
            WHERE lpb_status = '1'
            GROUP BY nama_barang, exp_date
        ) po
            ON po.nama_barang = sa.nama_barang
            AND po.exp_date = sa.exp_date
        LEFT JOIN (
            SELECT
                nama_barang,
                tgl_exp,
                SUM(qty) AS qty_out
            FROM tb_detail_do
            WHERE status = '4'
            GROUP BY nama_barang, tgl_exp
        ) do
            ON do.nama_barang = sa.nama_barang
            AND do.tgl_exp = sa.exp_date
        LEFT JOIN (
            SELECT
                kode_barang,
                exp_date,
                gdg_asal,
                SUM(qty) AS qty_mutasi_out
            FROM tb_detail_mutasi
            GROUP BY kode_barang, exp_date, gdg_asal
        ) mu
            ON mu.kode_barang = sa.kode_barang_system
            AND mu.exp_date = sa.exp_date
            AND mu.gdg_asal = g.id_gudang
        ")->result();
    }

    public function get_stock($params = [])
    {
        $this->db->select('kode_barang,nama_barang,exp_date,nm_gudang,gudang,qty');
        $this->db->from('v_stock_per_gudang');

        if (!empty($params['gudang'])) {
            $this->db->where('gudang', $params['gudang']);
        }

        return $this->db->get()->result();
    }
}
