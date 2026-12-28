<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class M_Checker extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->database();
        date_default_timezone_set('Asia/Jakarta'); // WIB UTC+7
        $this->ensure_partial_loading_column();
    }

    private function ensure_partial_loading_column()
    {
        if (!$this->db->field_exists('qty_checker_loaded', 'tbso_sales_order_detail')) {
            $this->load->dbforge();
            $this->dbforge->add_column('tbso_sales_order_detail', [
                'qty_checker_loaded' => [
                    'type' => 'DECIMAL',
                    'constraint' => '15,3',
                    'null' => true,
                    'after' => 'checker_loaded',
                ],
            ]);
        }
    }

    // ================================================================
    // BONGKARAN
    // ================================================================
    public function get_list()
    {
        $this->db->select('
            b.*,
            bc.nik_checker,
            bc.nm_checker,
            bc.waktu_mulai,
            bc.waktu_selesai,
            bc.progres,
            bc.status_checker,
            bc.is_paused,
            bc.paused_at,
            bc.total_pause_secs,
            bc.pernah_pause
        ');
        $this->db->from('tb_bongkaran b');
        $this->db->join('tb_bongkaran_checker bc', 'bc.id_bongkaran = b.id', 'left');
        $this->db->where('b.is_archived', 0);
        $this->db->order_by('b.id', 'ASC');
        return $this->db->get()->result_array();
    }

    public function get_arsip_bongkaran()
    {
        $this->db->select('
            b.*,
            bc.nm_checker,
            bc.waktu_mulai,
            bc.waktu_selesai,
            bc.progres,
            bc.pernah_pause,
            bc.total_pause_secs
        ');
        $this->db->from('tb_bongkaran b');
        $this->db->join('tb_bongkaran_checker bc', 'bc.id_bongkaran = b.id', 'left');
        $this->db->where('b.is_archived', 1);
        $this->db->order_by('b.archived_at', 'DESC');
        return $this->db->get()->result_array();
    }

    public function get_by_id($id)
    {
        return $this->db->get_where('tb_bongkaran', ['id' => $id])->row_array();
    }

    // Pastikan tabel daftar checker aktif tersedia dan terisi seed awal
    public function ensure_checker_master_table()
    {
        if (!$this->db->table_exists('tb_checker_master')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `tb_checker_master` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `nik` VARCHAR(50) NOT NULL UNIQUE,
                    `username` VARCHAR(100) NOT NULL DEFAULT '',
                    `nama_lngkp` VARCHAR(255) NOT NULL,
                    `departement` VARCHAR(100) NOT NULL DEFAULT 'LOGISTIC',
                    `bagian` VARCHAR(100) NOT NULL DEFAULT '',
                    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                    `created_by` VARCHAR(100) DEFAULT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` DATETIME NULL ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }

        $count = (int)$this->db->count_all('tb_checker_master');
        if ($count === 0) {
            $defaultNiks = ['QIU2511309', 'QIU0703034', 'QIU2505275'];
            $users = $this->db
                ->select('nik, username, nama_lngkp, departement, bagian')
                ->where_in('nik', $defaultNiks)
                ->get('tb_users')->result_array();

            if (!empty($users)) {
                foreach ($users as $u) {
                    $this->db->insert('tb_checker_master', [
                        'nik'         => $u['nik'],
                        'username'    => $u['username'],
                        'nama_lngkp'  => $u['nama_lngkp'],
                        'departement' => $u['departement'] ?: 'LOGISTIC',
                        'bagian'      => $u['bagian'] ?: '',
                        'is_active'   => 1,
                        'created_by'  => 'SYSTEM_INIT',
                    ]);
                }
            } else {
                // Fallback jika data belum ada di tb_users
                $fallback = [
                    ['nik' => 'QIU2511309', 'username' => 'nando',  'nama_lngkp' => 'Fernando Ihza Aprianto',  'departement' => 'LOGISTIC', 'bagian' => 'MT ADMIN LOGISTIK'],
                    ['nik' => 'QIU0703034', 'username' => 'sholeh', 'nama_lngkp' => 'Muhammad Sholeh',         'departement' => 'LOGISTIC', 'bagian' => 'CHECKER'],
                    ['nik' => 'QIU2505275', 'username' => 'iqbal',  'nama_lngkp' => 'Moh. Iqbal Fajar Ismail', 'departement' => 'LOGISTIC', 'bagian' => 'MT ADMIN LOGISTIK'],
                ];
                foreach ($fallback as $row) {
                    $this->db->insert('tb_checker_master', $row + ['is_active' => 1, 'created_by' => 'SYSTEM_INIT']);
                }
            }
        }
    }

    // Daftar checker aktif yang dikelola oleh koordinator (Ahmad Fauzan)
    public function get_list_checker()
    {
        $this->ensure_checker_master_table();
        return $this->db
            ->select('nik, username, nama_lngkp AS nm_karyawan, departement, bagian')
            ->where('is_active', 1)
            ->order_by('nama_lngkp', 'ASC')
            ->get('tb_checker_master')->result_array();
    }

    // Cek apakah NIK terdaftar sebagai checker aktif
    public function is_registered_checker($nik)
    {
        $nik = trim((string)$nik);
        if ($nik === '') return false;
        $this->ensure_checker_master_table();
        return $this->db
            ->where('nik', $nik)
            ->where('is_active', 1)
            ->count_all_results('tb_checker_master') > 0;
    }

    // Ambil data checker aktif berdasarkan NIK
    public function get_registered_checker($nik)
    {
        $nik = trim((string)$nik);
        if ($nik === '') return null;
        $this->ensure_checker_master_table();
        return $this->db
            ->where('nik', $nik)
            ->where('is_active', 1)
            ->get('tb_checker_master')->row_array();
    }

    // Ambil kandidat user aktif dari departemen LOGISTIC yang belum masuk daftar checker
    public function get_logistic_candidates()
    {
        $this->ensure_checker_master_table();
        $activeNiks = array_column($this->get_list_checker(), 'nik');
        $this->db->select('nik, username, nama_lngkp, departement, bagian')
            ->from('tb_users')
            ->where('status', 1)
            ->where('UPPER(TRIM(departement)) =', 'LOGISTIC')
            ->where("TRIM(COALESCE(nik, '')) !=", '');
        if (!empty($activeNiks)) {
            $this->db->where_not_in('nik', $activeNiks);
        }
        return $this->db->order_by('nama_lngkp', 'ASC')->get()->result_array();
    }

    // Tambah checker baru ke daftar checker aktif (hanya departemen LOGISTIC)
    public function add_checker_master($nik, $createdBy = '')
    {
        $this->ensure_checker_master_table();
        $nik = trim((string)$nik);
        if ($nik === '') return ['status' => false, 'msg' => 'Pilih user terlebih dahulu.'];

        $user = $this->db
            ->where('nik', $nik)
            ->where('status', 1)
            ->get('tb_users')->row_array();
        if (!$user) {
            return ['status' => false, 'msg' => 'User tidak ditemukan atau tidak aktif.'];
        }
        if (strtoupper(trim((string)$user['departement'])) !== 'LOGISTIC') {
            return ['status' => false, 'msg' => 'Checker pengganti/tambahan harus berasal dari departemen LOGISTIC.'];
        }

        $existing = $this->db->where('nik', $nik)->get('tb_checker_master')->row_array();
        if ($existing) {
            $ok = $this->db->where('id', (int)$existing['id'])->update('tb_checker_master', [
                'username'    => $user['username'],
                'nama_lngkp'  => $user['nama_lngkp'],
                'departement' => $user['departement'],
                'bagian'      => $user['bagian'],
                'is_active'   => 1,
            ]);
            return ['status' => (bool)$ok, 'msg' => $ok ? 'Checker berhasil diaktifkan kembali.' : 'Gagal menyimpan checker.'];
        }

        $ok = $this->db->insert('tb_checker_master', [
            'nik'         => $user['nik'],
            'username'    => $user['username'],
            'nama_lngkp'  => $user['nama_lngkp'],
            'departement' => $user['departement'],
            'bagian'      => $user['bagian'],
            'is_active'   => 1,
            'created_by'  => $createdBy,
        ]);
        return ['status' => (bool)$ok, 'msg' => $ok ? 'Checker berhasil ditambahkan.' : 'Gagal menambahkan checker.'];
    }

    // Nonaktifkan/hapus checker dari daftar aktif
    public function remove_checker_master($nik)
    {
        $this->ensure_checker_master_table();
        $nik = trim((string)$nik);
        if ($nik === '') return false;
        return $this->db->where('nik', $nik)->update('tb_checker_master', ['is_active' => 0]);
    }

    // Tetapkan checker untuk rute KK/LK sebelum proses loading dimulai
    public function assign_checker_kk($id, $nik_ck, $nama_ck)
    {
        return $this->db->where('id', (int)$id)->update('tb_loading_kk', [
            'nik_checker' => $nik_ck,
            'nm_checker'  => $nama_ck,
        ]);
    }

    public function assign_checker_lk($id, $nik_ck, $nama_ck)
    {
        return $this->db->where('id', (int)$id)->update('tb_loading_lk', [
            'nik_checker' => $nik_ck,
            'nm_checker'  => $nama_ck,
        ]);
    }

    // Ambil id_bongkaran yang sedang aktif (PROSES) milik checker ini
    public function get_active_id_by_checker($nik)
    {
        $row = $this->db
            ->select('b.id')
            ->from('tb_bongkaran b')
            ->join('tb_bongkaran_checker bc', 'bc.id_bongkaran = b.id')
            ->where('bc.nik_checker', $nik)
            ->where('bc.status_checker', 'PROSES')
            ->where('b.status !=', 'DONE')
            ->limit(1)
            ->get()->row();
        return $row ? (int)$row->id : null;
    }

    public function is_taken($id)
    {
        return $this->db->get_where('tb_bongkaran_checker', ['id_bongkaran' => $id])->num_rows() > 0;
    }

    public function get_checker($id)
    {
        return $this->db->get_where('tb_bongkaran_checker', ['id_bongkaran' => $id])->row_array();
    }

    public function generate_kode()
    {
        $prefix = 'BNG' . date('dmy');
        $last   = $this->db->like('kode_bongkar', $prefix, 'after')
                            ->order_by('id', 'DESC')->limit(1)
                            ->get('tb_bongkaran')->row();
        $urut = $last ? ((int) substr($last->kode_bongkar, -4)) + 1 : 1;
        return $prefix . str_pad($urut, 4, '0', STR_PAD_LEFT);
    }

    public function create($data)           { return $this->db->insert('tb_bongkaran', $data); }

    public function get_rute_by_type($jenis_rute = null)
    {
        $this->db->select('kd_rute, keterangan, jenis_rute');
        $this->db->from('tb_rutecs');
        if ($jenis_rute) {
            $this->db->where('jenis_rute', strtoupper($jenis_rute));
        } else {
            $this->db->where_in('jenis_rute', ['LK', 'KK']);
        }
        $this->db->order_by('kd_rute', 'ASC');
        return $this->db->get()->result_array();
    }

    public function start($id, $nik, $nama, $pintu = null)
    {
        $this->db->where('id', $id)->update('tb_bongkaran', [
            'status' => 'PROSES',
            'pintu'  => $pintu,
        ]);
        return $this->db->insert('tb_bongkaran_checker', [
            'id_bongkaran'   => $id,
            'nik_checker'    => $nik,
            'nm_checker'     => $nama,
            'waktu_mulai'    => date('Y-m-d H:i:s'),
            'progres'        => 0,
            'status_checker' => 'PROSES',
        ]);
    }

    public function update_progres($id, $progres)
    {
        return $this->db->where('id_bongkaran', $id)->update('tb_bongkaran_checker', ['progres' => $progres]);
    }

    public function checker_done($id)
    {
        $this->db->where('id_bongkaran', $id)->update('tb_bongkaran_checker', [
            'progres' => 100, 'waktu_selesai' => date('Y-m-d H:i:s'), 'status_checker' => 'DONE',
        ]);
        return $this->db->where('id', $id)->update('tb_bongkaran', ['status' => 'DONE']);
    }

    public function update_status($id, $status)
    {
        return $this->db->where('id', $id)->update('tb_bongkaran', ['status' => $status]);
    }

    public function archive($id, $by)
    {
        return $this->db->where('id', $id)->update('tb_bongkaran', [
            'is_archived' => 1, 'archived_at' => date('Y-m-d H:i:s'), 'archived_by' => $by,
        ]);
    }

    // ================================================================
    // LOADING KK
    // ================================================================
    public function generate_kode_kk()
    {
        $prefix = 'KK' . date('dmy');
        $last   = $this->db->like('kode', $prefix, 'after')
                            ->order_by('id', 'DESC')->limit(1)
                            ->get('tb_loading_kk')->row();
        $urut = $last ? ((int) substr($last->kode, -4)) + 1 : 1;
        return $prefix . str_pad($urut, 4, '0', STR_PAD_LEFT);
    }

    public function generate_kode_lk()
    {
        $prefix = 'LK' . date('dmy');
        $last   = $this->db->like('kode', $prefix, 'after')
                            ->order_by('id', 'DESC')->limit(1)
                            ->get('tb_loading_lk')->row();
        $urut = $last ? ((int) substr($last->kode, -4)) + 1 : 1;
        return $prefix . str_pad($urut, 4, '0', STR_PAD_LEFT);
    }

    public function get_list_kk()
    {
        return $this->db->select('l.*, t.status AS trip_status')
            ->from('tb_loading_kk l')->join('tb_delivery_trip t', 't.id_trip = l.id_trip', 'left')
            ->where('l.is_archived', 0)->order_by('l.id', 'ASC')->get()->result_array();
    }

    public function get_arsip_kk()
    {
        return $this->db->where('is_archived', 1)->order_by('archived_at', 'DESC')->get('tb_loading_kk')->result_array();
    }

    public function get_kk_by_id($id)
    {
        return $this->db->get_where('tb_loading_kk', ['id' => $id])->row_array();
    }

    public function create_kk($data)      { return $this->db->insert('tb_loading_kk', $data); }

    public function update_kk($id, $data)
    {
        // Logika waktu_do_selesai sudah dipindah ke controller
        return $this->db->where('id', $id)->update('tb_loading_kk', $data);
    }

    public function set_siap_loading_kk($id)
    {
        return $this->db->where('id', $id)->update('tb_loading_kk', [
            'status'              => 'SIAP_LOADING',
            'waktu_siap_loading'  => date('Y-m-d H:i:s'),
        ]);
    }

    public function start_kk($id, $nik, $nama, $pintu = null)
    {
        $data = [
            'status'  => 'PROSES_LOADING',
            'progres' => 0,
        ];
        if ($pintu) $data['pintu'] = $pintu;
        return $this->db->where('id', $id)->update('tb_loading_kk', $data);
    }

    public function update_progres_kk($id, $progres)
    {
        return $this->db->where('id', $id)->update('tb_loading_kk', ['progres' => $progres]);
    }

    public function done_kk($id)
    {
        return $this->db->where('id', $id)->update('tb_loading_kk', [
            'status'        => 'DONE',
            'progres'       => 100,
            'waktu_selesai' => date('Y-m-d H:i:s'),
        ]);
    }

    public function archive_kk($id, $by)
    {
        return $this->db->where('id', $id)->update('tb_loading_kk', [
            'is_archived' => 1, 'archived_at' => date('Y-m-d H:i:s'), 'archived_by' => $by,
        ]);
    }

    // ================================================================
    // LOADING LK
    // ================================================================
    public function get_list_lk()
    {
        return $this->db->select('l.*, t.status AS trip_status')
            ->from('tb_loading_lk l')->join('tb_delivery_trip t', 't.id_trip = l.id_trip', 'left')
            ->where('l.is_archived', 0)->order_by('l.id', 'ASC')->get()->result_array();
    }

    public function get_arsip_lk()
    {
        return $this->db->where('is_archived', 1)->order_by('archived_at', 'DESC')->get('tb_loading_lk')->result_array();
    }

    public function get_lk_by_id($id)
    {
        return $this->db->get_where('tb_loading_lk', ['id' => $id])->row_array();
    }

    public function create_lk($data)      { return $this->db->insert('tb_loading_lk', $data); }
    
    public function update_lk($id, $data)
    {
        // Logika waktu_do_selesai sudah dipindah ke controller
        return $this->db->where('id', $id)->update('tb_loading_lk', $data);
    }

    public function set_siap_loading_lk($id)
    {
        return $this->db->where('id', $id)->update('tb_loading_lk', [
            'status'              => 'SIAP_LOADING',
            'waktu_siap_loading'  => date('Y-m-d H:i:s'),
        ]);
    }

    public function sync_do_activity($kd_do, $event, $by = null)
    {
        $do = $this->db
            ->select('kd_do, regional')
            ->where('kd_do', $kd_do)
            ->limit(1)
            ->get('tb_do')
            ->row_array();

        if (!$do || empty($do['regional'])) {
            return false;
        }

        $rute = trim((string)$do['regional']);
        return $this->sync_route_activity($rute, $event, $by);
    }

    public function sync_route_activity($rute, $event, $by = null, $id_trip = null)
    {
        $rute = trim((string)$rute);
        if ($rute === '' || strtoupper($rute) === 'TANPA_RUTE') return false;

        $type = $this->detect_loading_type_by_rute($rute);
        if (!$type) return false;

        $table = $type === 'kk' ? 'tb_loading_kk' : 'tb_loading_lk';
        $trip = null;
        if ($id_trip && $this->db->table_exists('tb_delivery_trip')) {
            $trip = $this->db->where('id_trip', (int)$id_trip)
                ->where('kd_rute', strtoupper($rute))
                ->limit(1)->get('tb_delivery_trip')->row_array();
        }
        if (!$trip && $this->db->table_exists('tb_delivery_trip')) {
            $trip = $this->db->where('kd_rute', strtoupper($rute))
                ->where_in('status', ['DRAFT','VERIFIKASI','SIAP_LOADING','PROSES_LOADING','MENUNGGU_TAMBAHAN','PROSES_TAMBAHAN'])
                ->order_by('id_trip', 'DESC')->limit(1)->get('tb_delivery_trip')->row_array();
        }

        $this->db->where('is_archived', 0);
        if ($trip && $this->db->field_exists('id_trip', $table)) {
            // Satu trip selalu memakai satu baris Activity Warehouse yang sama.
            $this->db->where('id_trip', (int)$trip['id_trip'])->order_by('id', 'ASC');
        } else {
            $this->db->where('keterangan', $rute)->order_by('id', 'DESC');
        }
        $row = $this->db->limit(1)->get($table)->row_array();

        if (!$row) {
            $insert = [
                'kode' => $type === 'kk' ? $this->generate_kode_kk() : $this->generate_kode_lk(),
                'tgl' => date('Y-m-d'), 'keterangan' => $rute, 'status' => 'MENUNGGU',
                'created_by' => $by ?: 'system',
            ];
            if ($trip && $this->db->field_exists('id_trip', $table)) $insert['id_trip'] = (int)$trip['id_trip'];
            $this->db->insert($table, $insert);
            $row = $this->db->where('id', $this->db->insert_id())->get($table)->row_array();
        }

        $now = date('Y-m-d H:i:s');
        $data = [];
        if ($event === 'siap_loading') {
            if (!in_array($row['status'] ?? '', ['CETAK_DO','DO_SELESAI','PENYIAPAN_BARANG','BARANG_SIAP','PROSES_LOADING'], true)) $data['status'] = 'SIAP_LOADING';
            $data['waktu_siap_loading'] = !empty($row['waktu_siap_loading']) ? $row['waktu_siap_loading'] : $now;
            if (($row['status'] ?? '') === 'DONE' && $trip && in_array($trip['status'], ['MENUNGGU_TAMBAHAN','PROSES_TAMBAHAN'], true)) {
                // Mulai siklus tambahan pada baris yang sama, tanpa menduplikasi rute.
                $data['waktu_mulai'] = null;
                $data['waktu_selesai'] = null;
                $data['progres'] = 0;
                $data['is_paused'] = 0;
                $data['paused_at'] = null;
                $data['total_pause_secs'] = 0;
            }
        } elseif ($event === 'cetak_do') {
            $data['status'] = 'CETAK_DO';
            if (empty($row['waktu_siap_loading'])) $data['waktu_siap_loading'] = $now;
            $data['waktu_cetak_do'] = !empty($row['waktu_cetak_do']) ? $row['waktu_cetak_do'] : $now;
        } else {
            return false;
        }
        if ($trip && $this->db->field_exists('id_trip', $table)) $data['id_trip'] = (int)$trip['id_trip'];
        return $this->db->where('id', $row['id'])->update($table, $data);
    }

    private function detect_loading_type_by_rute($rute)
    {
        $rute = strtoupper(trim((string)$rute));
        $row = $this->db
            ->select('jenis_rute')
            ->where('kd_rute', $rute)
            ->limit(1)
            ->get('tb_rutecs')
            ->row_array();

        if (!empty($row['jenis_rute']) && in_array(strtoupper($row['jenis_rute']), ['LK', 'KK'], true)) {
            return strtolower($row['jenis_rute']);
        }

        return null;
    }

    public function get_route_loading_activity($rute, $id_trip = null)
    {
        $type = $this->detect_loading_type_by_rute($rute);
        if (!$type) {
            return null;
        }

        $table = $type === 'kk' ? 'tb_loading_kk' : 'tb_loading_lk';
        $this->db->where('keterangan', strtoupper(trim((string)$rute)))
            ->where('is_archived', 0);
        if ($id_trip && $this->db->field_exists('id_trip', $table)) {
            $row = $this->db->where('id_trip', (int)$id_trip)->order_by('id', 'DESC')
                ->limit(1)->get($table)->row_array();
        } else {
            $row = $this->db->order_by('id', 'DESC')->limit(1)->get($table)->row_array();
        }

        if ($row) {
            $row['loading_type'] = $type;
        }
        return $row ?: null;
    }

    /**
     * Menyiapkan aktivitas loading untuk rute yang sudah terdaftar sebagai LK atau KK.
     * Dipakai sebagai pemulihan jika sinkronisasi aktivitas sebelumnya terlewat.
     */
    public function ensure_route_loading_activity($rute, $by = null, $id_trip = null)
    {
        $activity = $this->get_route_loading_activity($rute, $id_trip);
        if ($activity) {
            return $activity;
        }

        if (!$this->sync_route_activity($rute, 'siap_loading', $by, $id_trip)) {
            return null;
        }

        return $this->get_route_loading_activity($rute, $id_trip);
    }

    public function start_route_loading($rute, $nik, $nama, $id_trip = null, $pintu = null)
    {
        $activity = $this->ensure_route_loading_activity($rute, $nama, $id_trip);
        if (!$activity) {
            return false;
        }

        if ($activity['status'] === 'DONE') {
            return false;
        }

        $table = $activity['loading_type'] === 'kk' ? 'tb_loading_kk' : 'tb_loading_lk';
        $data = [
            'status'      => 'PROSES_LOADING',
            'nik_checker' => $nik,
            'nm_checker'  => $nama,
            'progres'     => 0,
            'is_paused'   => 0,
            'paused_at'   => null,
        ];
        if ($pintu !== null && (int)$pintu > 0) {
            $data['pintu'] = (int)$pintu;
        }
        if (empty($activity['waktu_mulai'])) {
            $data['waktu_mulai'] = date('Y-m-d H:i:s');
        }

        return $this->db->where('id', $activity['id'])->update($table, $data);
    }

    /**
     * Membatalkan proses start loading rute dan mengembalikan status ke SIAP_LOADING.
     */
    public function cancel_route_loading($rute)
    {
        $activity = $this->get_route_loading_activity($rute);
        if (!$activity) {
            return false;
        }

        if ($activity['status'] === 'DONE') {
            return false;
        }

        $table = $activity['loading_type'] === 'kk' ? 'tb_loading_kk' : 'tb_loading_lk';
        $data = [
            'status'                   => 'SIAP_LOADING',
            'waktu_mulai'              => null,
            'nik_checker'              => null,
            'nm_checker'               => null,
            'progres'                  => 0,
            'is_paused'                => 0,
            'paused_at'                => null,
            'total_pause_secs'         => 0,
            'pernah_pause'             => 0,
            'waktu_mulai_siapkan'      => null,
            'waktu_selesai_siapkan'    => null,
            'is_paused_siapkan'        => 0,
            'paused_at_siapkan'        => null,
            'total_pause_secs_siapkan' => 0,
            'pernah_pause_siapkan'     => 0,
            'progres_siapkan'          => 0
        ];

        $ok = $this->db->where('id', $activity['id'])->update($table, $data);

        // Reset status trip jika saat ini PROSES_LOADING
        if ($ok && !empty($activity['id_trip'])) {
            $trip = $this->db->get_where('tb_delivery_trip', ['id_trip' => (int)$activity['id_trip']])->row_array();
            if ($trip && $trip['status'] === 'PROSES_LOADING') {
                $this->db->where('id_trip', (int)$activity['id_trip'])->update('tb_delivery_trip', [
                    'status' => 'SIAP_LOADING'
                ]);
            }
        }

        // Reset item detail yang sempat diverifikasi tapi belum terbit DO
        $rute_clean = strtoupper(trim((string)$rute));
        $this->db->query("
            UPDATE tbso_sales_order_detail sod
            JOIN tbso_sales_order so ON so.id_so = sod.id_so
            LEFT JOIN tb_customer c ON c.kd_customer = so.kd_customer
            SET sod.checker_loaded = 0, sod.qty_checker_loaded = NULL, sod.qty_tidak_terkirim = 0
            WHERE COALESCE(NULLIF(so.kd_rute, ''), c.kd_rute, 'TANPA_RUTE') = ?
              AND NOT EXISTS (
                  SELECT 1
                  FROM tbso_faktur_detail fd
                  JOIN tb_detail_do dd ON dd.kd_faktur = fd.no_faktur
                  WHERE fd.id_so_detail = sod.id
              )
        ", [$rute_clean]);

        return $ok;
    }

    public function update_route_loading_progress($rute, $tgl_transaksi = null, $id_trip = null)
    {
        $activity = $this->get_route_loading_activity($rute, $id_trip);
        if (!$activity || $activity['status'] !== 'PROSES_LOADING') {
            return false;
        }

        $params = [$rute];
        $date_filter = '';
        $trip_filter = '';
        if (!empty($id_trip)) {
            $trip_filter = 'AND so.id_trip = ?';
            $params[] = (int)$id_trip;
        }
        if (!empty($tgl_transaksi)) {
            $date_filter = 'AND DATE(so.tanggal_transaksi) = ?';
            $params[] = $tgl_transaksi;
        }

        $summary = $this->db->query("
            SELECT
                COUNT(*) AS total_item,
                SUM(CASE WHEN sod.checker_loaded IN (1, 2) THEN 1 ELSE 0 END) AS item_diproses
            FROM tbso_sales_order_detail sod
            JOIN tbso_sales_order so ON so.id_so = sod.id_so
            LEFT JOIN tb_customer c ON c.kd_customer = so.kd_customer
            WHERE so.status IN ('siap_faktur', 'partial', 'completed')
              AND COALESCE(NULLIF(so.kd_rute, ''), c.kd_rute, 'TANPA_RUTE') = ?
              {$trip_filter}
              {$date_filter}
              AND COALESCE(sod.qty_siap_faktur, sod.qty) > 0
              AND NOT EXISTS (
                  SELECT 1
                  FROM tbso_faktur_detail fd
                  JOIN tb_detail_do dd ON dd.kd_faktur = fd.no_faktur
                  WHERE fd.id_so_detail = sod.id
              )
        ", $params)->row_array();

        $total = (int)($summary['total_item'] ?? 0);
        $done = (int)($summary['item_diproses'] ?? 0);
        $progress = $total > 0 ? min(99, (int)floor(($done / $total) * 100)) : 0;
        $table = $activity['loading_type'] === 'kk' ? 'tb_loading_kk' : 'tb_loading_lk';

        return $this->db->where('id', $activity['id'])->update($table, ['progres' => $progress])
            ? $progress
            : false;
    }

    public function finish_route_loading($rute, $id_trip = null)
    {
        $activity = $this->get_route_loading_activity($rute, $id_trip);
        if (!$activity || $activity['status'] !== 'PROSES_LOADING' || empty($activity['waktu_mulai'])) {
            return false;
        }

        $table = $activity['loading_type'] === 'kk' ? 'tb_loading_kk' : 'tb_loading_lk';
        $this->db->trans_begin();
        $this->db->where('id', $activity['id'])->update($table, [
            'status'        => 'DONE',
            'progres'       => 100,
            'waktu_selesai' => date('Y-m-d H:i:s'),
            'is_paused'     => 0,
            'paused_at'     => null,
        ]);

        if (!empty($activity['id_trip'])) {
            $this->db
                ->where('id_trip', (int)$activity['id_trip'])
                ->where_in('status', ['SIAP_LOADING', 'PROSES_LOADING', 'PROSES_TAMBAHAN'])
                ->update('tb_delivery_trip', ['status' => 'PROSES_FAKTUR']);
        }

        if (!$this->db->trans_status()) {
            $this->db->trans_rollback();
            return false;
        }

        $this->db->trans_commit();
        return true;
    }

    public function set_route_loading_pause($rute, $pause)
    {
        $activity = $this->get_route_loading_activity($rute);
        if (!$activity || $activity['status'] !== 'PROSES_LOADING') {
            return false;
        }

        if ($pause) {
            if (!empty($activity['is_paused'])) {
                return true;
            }
            return $activity['loading_type'] === 'kk'
                ? $this->pause_kk($activity['id'])
                : $this->pause_lk($activity['id']);
        }

        if (empty($activity['is_paused'])) {
            return true;
        }
        return $activity['loading_type'] === 'kk'
            ? $this->resume_kk($activity['id'])
            : $this->resume_lk($activity['id']);
    }

    public function set_route_loading_preparation($rute, $start)
    {
        $activity = $this->get_route_loading_activity($rute);
        if (!$activity) {
            return false;
        }

        $table = $activity['loading_type'] === 'kk' ? 'tb_loading_kk' : 'tb_loading_lk';
        if ($start) {
            if (
                $activity['status'] !== 'PROSES_LOADING'
                || !empty($activity['is_paused'])
                || !empty($activity['waktu_selesai_siapkan'])
            ) {
                return false;
            }
            return $this->db->where('id', $activity['id'])->update($table, [
                'status'                 => 'PENYIAPAN_BARANG',
                'progres_siapkan'        => 0,
                'waktu_mulai_siapkan'    => date('Y-m-d H:i:s'),
                'waktu_selesai_siapkan'  => null,
                'is_paused_siapkan'      => 0,
                'paused_at_siapkan'      => null,
            ]);
        }

        if ($activity['status'] !== 'PENYIAPAN_BARANG') {
            return false;
        }
        return $this->db->where('id', $activity['id'])->update($table, [
            'status'                  => 'PROSES_LOADING',
            'progres_siapkan'         => 100,
            'waktu_selesai_siapkan'   => date('Y-m-d H:i:s'),
            'is_paused_siapkan'       => 0,
            'paused_at_siapkan'       => null,
        ]);
    }
    public function start_lk($id, $nik, $nama, $pintu = null)
    {
        $data = [
            'status'  => 'PROSES_LOADING',
            'progres' => 0,
        ];
        if ($pintu) $data['pintu'] = $pintu;
        return $this->db->where('id', $id)->update('tb_loading_lk', $data);
    }

    public function update_progres_lk($id, $progres)
    {
        return $this->db->where('id', $id)->update('tb_loading_lk', ['progres' => $progres]);
    }

    public function done_lk($id)
    {
        return $this->db->where('id', $id)->update('tb_loading_lk', [
            'status'        => 'DONE',
            'progres'       => 100,
            'waktu_selesai' => date('Y-m-d H:i:s'),
        ]);
    }

    public function archive_lk($id, $by)
    {
        return $this->db->where('id', $id)->update('tb_loading_lk', [
            'is_archived' => 1, 'archived_at' => date('Y-m-d H:i:s'), 'archived_by' => $by,
        ]);
    }

    // ================================================================
    // ARCHIVE SEMUA YANG SUDAH DONE (tidak terbatas hari ini)
    // ================================================================
    public function archive_all_done($by)
    {
        $now      = date('Y-m-d H:i:s');
        $data_arc = ['is_archived' => 1, 'archived_at' => $now, 'archived_by' => $by];

        // Bongkaran: semua status DONE belum diarsipkan
        $this->db->where('is_archived', 0)
                 ->where('status', 'DONE')
                 ->update('tb_bongkaran', $data_arc);
        $b = $this->db->affected_rows();

        // Loading KK: semua status DONE belum diarsipkan
        $this->db->where('is_archived', 0)
                 ->where('status', 'DONE')
                 ->update('tb_loading_kk', $data_arc);
        $k = $this->db->affected_rows();

        // Loading LK: semua status DONE belum diarsipkan
        $this->db->where('is_archived', 0)
                 ->where('status', 'DONE')
                 ->update('tb_loading_lk', $data_arc);
        $l = $this->db->affected_rows();

        return ['bongkaran' => $b, 'kk' => $k, 'lk' => $l];
    }

    // Cek apakah checker ini punya job aktif di KK atau LK (PROSES_LOADING)
    public function get_active_loading_by_checker($nik)
    {
        $kk = $this->db->where('nik_checker', $nik)
                    ->where_in('status', ['PROSES_LOADING', 'PENYIAPAN_BARANG'])
                    ->where('is_archived', 0)
                    ->get('tb_loading_kk')->row();
        if ($kk) return 'KK';

        $lk = $this->db->where('nik_checker', $nik)
                    ->where_in('status', ['PROSES_LOADING', 'PENYIAPAN_BARANG'])
                    ->where('is_archived', 0)
                    ->get('tb_loading_lk')->row();
        if ($lk) return 'LK';

        return null;
    }

    // ── BONGKARAN ──────────────────────────────────────────────
    public function edit_bongkaran($id, $keterangan)
    {
        return $this->db->where('id', $id)
                        ->update('tb_bongkaran', ['keterangan' => $keterangan]);
    }
 
    public function hapus_bongkaran($id)
    {
        return $this->db->where('id', $id)
                        ->delete('tb_bongkaran');
    }
 
    // ── LOADING KK ─────────────────────────────────────────────
    public function edit_kk($id, $keterangan)
    {
        return $this->db->where('id', $id)
                        ->update('tb_loading_kk', ['keterangan' => $keterangan]);
    }
 
    public function hapus_kk($id)
    {
        return $this->db->where('id', $id)
                        ->delete('tb_loading_kk');
    }
 
    // ── LOADING LK ─────────────────────────────────────────────
    public function edit_lk($id, $keterangan)
    {
        return $this->db->where('id', $id)
                        ->update('tb_loading_lk', ['keterangan' => $keterangan]);
    }
 
    public function hapus_lk($id)
    {
        return $this->db->where('id', $id)
                        ->delete('tb_loading_lk');
    }

    // ================================================================
    // PAUSE / RESUME — BONGKARAN
    // ================================================================

    public function pause_bongkaran($id)
    {
        $row = $this->db->get_where('tb_bongkaran_checker', [
            'id_bongkaran'   => $id,
            'status_checker' => 'PROSES',
            'is_paused'      => 0,
        ])->row_array();
 
        if (!$row) return false;
 
        return $this->db->where('id_bongkaran', $id)
                        ->update('tb_bongkaran_checker', [
                            'is_paused'    => 1,
                            'paused_at'    => date('Y-m-d H:i:s'),
                            'pernah_pause' => 1,
                        ]);
    }

    public function resume_bongkaran($id)
    {
        $row = $this->db->get_where('tb_bongkaran_checker', ['id_bongkaran' => $id])->row_array();
        if (!$row || !$row['is_paused'] || empty($row['paused_at'])) return false;
 
        $tambah = time() - strtotime($row['paused_at']);
        $total  = (int)$row['total_pause_secs'] + max(0, $tambah);
 
        return $this->db->where('id_bongkaran', $id)
                        ->update('tb_bongkaran_checker', [
                            'is_paused'        => 0,
                            'paused_at'        => null,
                            'total_pause_secs' => $total,
                        ]);
    }
 
    public function pause_kk($id)
    {
        return $this->db->where('id', $id)
                        ->where('status', 'PROSES_LOADING')
                        ->where('is_paused', 0)
                        ->update('tb_loading_kk', [
                            'is_paused'    => 1,
                            'paused_at'    => date('Y-m-d H:i:s'),
                            'pernah_pause' => 1,
                        ]);
    }
 
    public function resume_kk($id)
    {
        $row = $this->db->get_where('tb_loading_kk', ['id' => $id])->row_array();
        if (!$row || !$row['is_paused'] || empty($row['paused_at'])) return false;
 
        $tambah = time() - strtotime($row['paused_at']);
        $total  = (int)$row['total_pause_secs'] + max(0, $tambah);
 
        return $this->db->where('id', $id)
                        ->update('tb_loading_kk', [
                            'is_paused'        => 0,
                            'paused_at'        => null,
                            'total_pause_secs' => $total,
                        ]);
    }
 
    public function pause_lk($id)
    {
        return $this->db->where('id', $id)
                        ->where('status', 'PROSES_LOADING')
                        ->where('is_paused', 0)
                        ->update('tb_loading_lk', [
                            'is_paused'    => 1,
                            'paused_at'    => date('Y-m-d H:i:s'),
                            'pernah_pause' => 1,
                        ]);
    }
 
    public function resume_lk($id)
    {
        $row = $this->db->get_where('tb_loading_lk', ['id' => $id])->row_array();
        if (!$row || !$row['is_paused'] || empty($row['paused_at'])) return false;
 
        $tambah = time() - strtotime($row['paused_at']);
        $total  = (int)$row['total_pause_secs'] + max(0, $tambah);
 
        return $this->db->where('id', $id)
                        ->update('tb_loading_lk', [
                            'is_paused'        => 0,
                            'paused_at'        => null,
                            'total_pause_secs' => $total,
                        ]);
    }

    // ================================================================
    // PENYIAPAN BARANG — LOADING KK
    // ================================================================

    public function start_siapkan_kk($id, $nik, $nama, $pintu = null)
    {
        $data = [
            'status'              => 'PENYIAPAN_BARANG',
            'nik_checker'         => $nik,
            'nm_checker'          => $nama,
            'progres_siapkan'     => 0,
            'waktu_mulai_siapkan' => date('Y-m-d H:i:s'),
            'waktu_mulai'         => date('Y-m-d H:i:s'), // ← waktu mulai dihitung dari sini
        ];
        if ($pintu) $data['pintu'] = $pintu;
        return $this->db->where('id', $id)->update('tb_loading_kk', $data);
    }

    public function update_progres_siapkan_kk($id, $progres)
    {
        return $this->db->where('id', $id)
                        ->update('tb_loading_kk', ['progres_siapkan' => $progres]);
    }

    public function done_siapkan_kk($id)
    {
        return $this->db->where('id', $id)->update('tb_loading_kk', [
            'status'               => 'BARANG_SIAP',
            'progres_siapkan'      => 100,
            'waktu_selesai_siapkan'=> date('Y-m-d H:i:s'),
            'is_paused_siapkan'    => 0,
            'paused_at_siapkan'    => null,
        ]);
    }

    public function pause_siapkan_kk($id)
    {
        return $this->db->where('id', $id)
                        ->where('status', 'PENYIAPAN_BARANG')
                        ->where('is_paused_siapkan', 0)
                        ->update('tb_loading_kk', [
                            'is_paused_siapkan'    => 1,
                            'paused_at_siapkan'    => date('Y-m-d H:i:s'),
                            'pernah_pause_siapkan' => 1,
                        ]);
    }

    public function resume_siapkan_kk($id)
    {
        $row = $this->db->get_where('tb_loading_kk', ['id' => $id])->row_array();
        if (!$row || !$row['is_paused_siapkan'] || empty($row['paused_at_siapkan'])) return false;

        $tambah = time() - strtotime($row['paused_at_siapkan']);
        $total  = (int)$row['total_pause_secs_siapkan'] + max(0, $tambah);

        return $this->db->where('id', $id)->update('tb_loading_kk', [
            'is_paused_siapkan'        => 0,
            'paused_at_siapkan'        => null,
            'total_pause_secs_siapkan' => $total,
        ]);
    }

    // ================================================================
    // PENYIAPAN BARANG — LOADING LK
    // ================================================================

    public function start_siapkan_lk($id, $nik, $nama, $pintu = null)
    {
        $data = [
            'status'              => 'PENYIAPAN_BARANG',
            'nik_checker'         => $nik,
            'nm_checker'          => $nama,
            'progres_siapkan'     => 0,
            'waktu_mulai_siapkan' => date('Y-m-d H:i:s'),
            'waktu_mulai'         => date('Y-m-d H:i:s'), // ← waktu mulai dihitung dari sini
        ];
        if ($pintu) $data['pintu'] = $pintu;
        return $this->db->where('id', $id)->update('tb_loading_lk', $data);
    }

    public function update_progres_siapkan_lk($id, $progres)
    {
        return $this->db->where('id', $id)
                        ->update('tb_loading_lk', ['progres_siapkan' => $progres]);
    }

    public function done_siapkan_lk($id)
    {
        return $this->db->where('id', $id)->update('tb_loading_lk', [
            'status'               => 'BARANG_SIAP',
            'progres_siapkan'      => 100,
            'waktu_selesai_siapkan'=> date('Y-m-d H:i:s'),
            'is_paused_siapkan'    => 0,
            'paused_at_siapkan'    => null,
        ]);
    }

    public function pause_siapkan_lk($id)
    {
        return $this->db->where('id', $id)
                        ->where('status', 'PENYIAPAN_BARANG')
                        ->where('is_paused_siapkan', 0)
                        ->update('tb_loading_lk', [
                            'is_paused_siapkan'    => 1,
                            'paused_at_siapkan'    => date('Y-m-d H:i:s'),
                            'pernah_pause_siapkan' => 1,
                        ]);
    }

    public function resume_siapkan_lk($id)
    {
        $row = $this->db->get_where('tb_loading_lk', ['id' => $id])->row_array();
        if (!$row || !$row['is_paused_siapkan'] || empty($row['paused_at_siapkan'])) return false;

        $tambah = time() - strtotime($row['paused_at_siapkan']);
        $total  = (int)$row['total_pause_secs_siapkan'] + max(0, $tambah);

        return $this->db->where('id', $id)->update('tb_loading_lk', [
            'is_paused_siapkan'        => 0,
            'paused_at_siapkan'        => null,
            'total_pause_secs_siapkan' => $total,
        ]);
    }

    public function ganti_checker_bongkaran($id, $nik_ck, $nama_ck)
    {
        return $this->db->where('id_bongkaran', $id)
                        ->update('tb_bongkaran_checker', [
                            'nik_checker' => $nik_ck,
                            'nm_checker'  => $nama_ck,
                        ]);
    }

    public function ganti_checker_kk($id, $nik_ck, $nama_ck)
    {
        return $this->db->where('id', $id)
                        ->update('tb_loading_kk', [
                            'nik_checker' => $nik_ck,
                            'nm_checker'  => $nama_ck,
                        ]);
    }

    public function ganti_checker_lk($id, $nik_ck, $nama_ck)
    {
        return $this->db->where('id', $id)
                        ->update('tb_loading_lk', [
                            'nik_checker' => $nik_ck,
                            'nm_checker'  => $nama_ck,
                        ]);
    }

    // ================================================================
    // NOTIFIKASI
    // ================================================================
    public function push_notif($type, $keterangan)
    {
        return $this->db->insert('tb_notifikasi', [
            'type'       => $type,
            'keterangan' => $keterangan,
            'created_at' => date('Y-m-d H:i:s'),
            'is_read'    => 0,
        ]);
    }

    public function get_unread_notif()
    {
        return $this->db
            ->where('is_read', 0)
            ->order_by('id', 'ASC')
            ->get('tb_notifikasi')->result_array();
    }

    public function mark_notif_read()
    {
        return $this->db->where('is_read', 0)->update('tb_notifikasi', ['is_read' => 1]);
    }
}
