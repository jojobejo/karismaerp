<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class C_SalesOrder extends CI_Controller
{
    private $plafon_fetch_completed = true;
    private $plafon_fetch_error = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->model('M_SalesOrder');
        $this->load->model('M_Stock');
        $this->load->model('M_Logistik');
        $this->load->model('M_ActivityLog');
        $this->load->model('M_FakturLog');
        $this->load->model('M_Checker');
        $this->load->library(['form_validation', 'session', 'pagination']);
        $this->load->helper(['url', 'form']);
        $this->config->load('plafon_api', false, true);
        $this->_initApprovalTable();

        // Pembatasan akses khusus user admkeu: hanya boleh mengakses fitur Pecah Faktur
        if (strtolower(trim((string)$this->session->userdata('username'))) === 'admkeu') {
            $allowedAdmkeuMethods = [
                'pecah_faktur',
                'import_faktur_z',
                'template_import_faktur_z',
                'export_customer_acak', // Export master customer acak
                'template_import_customer_acak',
                'import_customer_acak',
                'import_master_barang',
                'template_import_master_barang',
                'pecah_faktur_kios',
                'auto_split_kios',
                'split_faktur',
                'simpan_split_faktur',
                'split_faktur_batch',
                'simpan_split_faktur_batch',
                'detail_faktur',
                'detail_faktur_pecah',
                'cetak_faktur_pecah',
                'cetak_semua_faktur_pecah',
                'cetak_faktur',
                'hapus_faktur_z',
                'hapus_faktur_pecah',
                'unpost_faktur_pecah_batch',
                'ubah_customer_faktur_z',
                'reset_pecah_faktur_induk',
                'export_faktur_pecah',
                'export_faktur_z_belum',
                'export_faktur_z_selesai',
                'customer_acak',
                'sync_customer_acak',
                'simpan_customer_acak',
                'update_customer_acak',
                'hapus_customer_acak',
                'get_next_kode_acak',
                'ajax_search_kios',
                'admin_sc_activity_log',
                'get_faktur_activity_log_json',
                // Modul Faktur H Import (Cetak Nota & Pelunasan)
                'faktur_h_import',
                'faktur_h_import_datatable',
                'import_faktur_h',
                'template_import_faktur_h',
                'cetak_faktur_h_import',
                'cetak_semua_faktur_h_import',
                'detail_faktur_h_import_json',
                'hapus_faktur_h_import',
                'hapus_faktur_h_import_batch',
                'template_import_pelunasan_faktur_h',
                'import_pelunasan_faktur_h',
                'lunasi_faktur_h_import',
                'lunasi_faktur_h_import_batch',
                'unpost_pelunasan_faktur_h_import',
                'unpost_pelunasan_faktur_h_import_batch',
                'jurnal_pelunasan_faktur_h_import_json',
                'export_faktur_h_lunas',
                'template_import_pelunasan_faktur_z_pecah',
                'import_pelunasan_faktur_z_pecah',
                'lunasi_faktur_z_pecah',
                'lunasi_faktur_z_pecah_batch',
                'unpost_pelunasan_faktur_z_pecah',
                'unpost_pelunasan_faktur_z_pecah_batch',
                'jurnal_pelunasan_faktur_z_pecah_json',
                'jurnal_penjualan_faktur_z_pecah_json',
                'sinkronkan_jurnal_penjualan_faktur_h',
                'export_faktur_z_pecah_lunas',
            ];
            $currentMethod = strtolower((string)$this->router->fetch_method());
            if (!in_array($currentMethod, $allowedAdmkeuMethods, true)) {
                redirect('sales_order/pecah_faktur');
                return;
            }
        }
    }

    private function _initApprovalTable()
    {
        if (!$this->db->table_exists('tbso_approval_harga')) {
            $this->db->query("
                CREATE TABLE `tbso_approval_harga` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `id_so` INT NOT NULL,
                    `id_so_detail` INT NOT NULL,
                    `harga_lama` DECIMAL(15,2) NOT NULL,
                    `harga_baru` DECIMAL(15,2) NOT NULL,
                    `requested_by` VARCHAR(100) NOT NULL,
                    `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
                    `approved_by` VARCHAR(100) DEFAULT NULL,
                    `created_at` DATETIME NOT NULL,
                    `updated_at` DATETIME NOT NULL,
                    INDEX (`id_so`),
                    INDEX (`id_so_detail`),
                    INDEX (`status`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8;
            ");
        }
    }

    // ================================================================
    // HELPER — user session
    // ================================================================
    private function _getCurrentUser()
    {
        $id   = $this->session->userdata('id_karyawan')
             ?? $this->session->userdata('id')
             ?? $this->session->userdata('user_id')
             ?? null;

        $usn  = $this->session->userdata('username')
             ?? $this->session->userdata('user_name')
             ?? $this->session->userdata('login')
             ?? null;

        $nama = $this->session->userdata('nm_karyawan')
             ?? $this->session->userdata('nama')
             ?? $this->session->userdata('nama_user')
             ?? $this->session->userdata('name')
             ?? null;

        $wil  = $this->session->userdata('wilayah')
             ?? $this->session->userdata('wilayah_id')
             ?? $this->session->userdata('gudang_id')
             ?? null;

        if (!empty($nama) && !empty($wil)) {
            return ['nm_karyawan' => $nama, 'wilayah' => $wil, 'username' => $usn ?? $nama];
        }

        // Gunakan query terpisah agar kondisi Query Builder dari proses lain tidak ikut terbawa.
        $row = null;
        if (!empty($id)) {
            $query = $this->db->query('SELECT * FROM `tb_karyawan` WHERE `id` = ? LIMIT 1', [$id]);
            if ($query !== false) {
                $row = $query->row_array();
            }
        }
        if (!$row && !empty($usn)) {
            $query = $this->db->query('SELECT * FROM `tb_karyawan` WHERE `username` = ? LIMIT 1', [$usn]);
            if ($query !== false) {
                $row = $query->row_array();
            }
        }

        if ($row) {
            return [
                'nm_karyawan' => $row['nm_karyawan'] ?? ($nama ?? 'system'),
                'wilayah'     => $row['wilayah']     ?? ($wil ?? ''),
                'username'    => $row['username']    ?? ($usn ?? 'system'),
            ];
        }
        return ['nm_karyawan' => $nama ?? 'system', 'wilayah' => $wil ?? '', 'username' => $usn ?? 'system'];
    }

    private function _getUsername()  { return $this->_getCurrentUser()['nm_karyawan']; }

    private function _getCustomersForCurrentSales()
    {
        if (!$this->_isRestrictedSalesUser()) {
            return $this->_attachPlafonToCustomers($this->M_SalesOrder->get_customers());
        }

        return $this->_attachPlafonToCustomers($this->M_SalesOrder->get_customers($this->_getUsername()));
    }

    private function _attachPlafonToCustomers(array $customers)
    {
        if (empty($customers)) {
            return [];
        }

        $this->load->model('M_pembayaran');

        $kdCustomers1000 = [];
        foreach ($customers as $c) {
            if (isset($c['plafon_aktif']) && (float)$c['plafon_aktif'] == 1000 && !empty($c['kd_customer'])) {
                $kdCustomers1000[] = $c['kd_customer'];
            }
        }

        $unpaidKdMap = [];
        if (!empty($kdCustomers1000)) {
            $unpaidKdMap = $this->M_pembayaran->get_unpaid_customer_kd_map($kdCustomers1000);
        }

        // Ambil rekapitulasi customer yang memiliki piutang (faktur belum lunas)
        $unpaidSummaryList = $this->M_pembayaran->get_customers_with_unpaid_faktur();
        $unpaidSummaryMap  = [];
        foreach ($unpaidSummaryList as $row) {
            $kdCust = $row['kd_customer'] ?? '';
            if ($kdCust !== '') {
                $unpaidSummaryMap[$kdCust] = [
                    'total_piutang' => (float)($row['sisa_tagihan'] ?? 0),
                    'total_faktur'  => (int)($row['total_faktur'] ?? 0),
                ];
            }
        }

        foreach ($customers as &$customer) {
            $customer['plafon_aktif']      = $customer['plafon_aktif']      ?? null;
            $kd = $customer['kd_customer'] ?? '';

            if (isset($unpaidSummaryMap[$kd])) {
                $customer['has_piutang']          = true;
                $customer['total_piutang']        = $unpaidSummaryMap[$kd]['total_piutang'];
                $customer['total_faktur_piutang'] = $unpaidSummaryMap[$kd]['total_faktur'];
                $customer['piutang']              = $unpaidSummaryMap[$kd]['total_piutang'];
            } else {
                $customer['has_piutang']          = false;
                $customer['total_piutang']        = 0;
                $customer['total_faktur_piutang'] = 0;
                $customer['piutang']              = 0;
            }

            $customer['plafon_status']     = null;
            $customer['plafon_updated_at'] = $customer['plafon_updated_at'] ?? null;
            $customer['has_unpaid_1000']   = isset($unpaidKdMap[$kd]);
        }
        unset($customer);
        return $customers;
    }

    private function _getPlafonCustomerMap($force_refresh = false)
    {
        $this->plafon_fetch_completed = true;
        $this->plafon_fetch_error = '';

        $base_url = rtrim((string)$this->config->item('plafon_api_base_url'), '/');
        $api_key  = (string)$this->config->item('plafon_api_key');

        if ($base_url === '' || $api_key === '' || !function_exists('curl_init')) {
            $this->plafon_fetch_completed = false;
            if ($base_url === '') {
                $this->plafon_fetch_error = 'URL API plafon belum dikonfigurasi.';
            } elseif ($api_key === '') {
                $this->plafon_fetch_error = 'API key plafon belum dikonfigurasi.';
            } else {
                $this->plafon_fetch_error = 'Ekstensi PHP cURL belum aktif.';
            }
            return [];
        }

        $timeout   = 30;
        $max_pages = max(1, (int)($this->config->item('plafon_api_max_pages') ?: 100));

        // ── Langkah 1: fetch halaman pertama untuk tahu total halaman ──
        $first_url = $base_url . '/api/customers?per_page=100&page=1';
        $ch = curl_init($first_url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => [
                'Accept: application/json',
                'Authorization: Bearer ' . $api_key,
            ],
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT        => $timeout,
        ]);
        $body      = curl_exec($ch);
        $http_code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_err  = curl_error($ch);
        curl_close($ch);

        if ($body === false || $curl_err !== '' || $http_code < 200 || $http_code >= 300) {
            $this->plafon_fetch_completed = false;
            $this->plafon_fetch_error = $curl_err !== ''
                ? 'Koneksi ke API plafon gagal: ' . $curl_err
                : 'API plafon mengembalikan HTTP ' . $http_code . '.';
            log_message('error', 'Refresh plafon customer gagal. ' . $this->plafon_fetch_error);
            return [];
        }

        $first_payload = json_decode($body, true);
        if (!is_array($first_payload) || empty($first_payload['data'])) {
            $this->plafon_fetch_completed = false;
            $this->plafon_fetch_error = 'Respons API plafon tidak memiliki data customer.';
            log_message('error', 'Refresh plafon customer gagal. Respons JSON tidak valid atau data kosong.');
            return [];
        }

        $last_page = (int)($first_payload['meta']['last_page'] ?? 1);
        $last_page = min($last_page, $max_pages);

        // Kumpulkan data halaman pertama
        $map = [];
        foreach ($first_payload['data'] as $row) {
            $kode = strtoupper(trim((string)($row['kode_customer'] ?? '')));
            if ($kode === '') continue;
            $map[$kode] = ['plafon_aktif' => $row['plafon_aktif'] ?? null];
        }

        // ── Langkah 2: fetch halaman 2 dst secara paralel ──
        if ($last_page > 1) {
            $mh      = curl_multi_init();
            $handles = [];

            for ($page = 2; $page <= $last_page; $page++) {
                $url = $base_url . '/api/customers?per_page=100&page=' . $page;
                $ch  = curl_init($url);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_HTTPHEADER     => [
                        'Accept: application/json',
                        'Authorization: Bearer ' . $api_key,
                    ],
                    CURLOPT_CONNECTTIMEOUT => 15,
                    CURLOPT_TIMEOUT        => $timeout,
                ]);
                curl_multi_add_handle($mh, $ch);
                $handles[$page] = $ch;
            }

            // Jalankan semua request paralel
            $running = null;
            do {
                curl_multi_exec($mh, $running);
                curl_multi_select($mh);
            } while ($running > 0);

            // Ambil hasil semua halaman
            foreach ($handles as $page => $ch) {
                $page_body = curl_multi_getcontent($ch);
                $page_code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_multi_remove_handle($mh, $ch);
                curl_close($ch);

                if (!$page_body || $page_code < 200 || $page_code >= 300) continue;

                $page_payload = json_decode($page_body, true);
                if (!is_array($page_payload) || empty($page_payload['data'])) continue;

                foreach ($page_payload['data'] as $row) {
                    $kode = strtoupper(trim((string)($row['kode_customer'] ?? '')));
                    if ($kode === '') continue;
                    $map[$kode] = ['plafon_aktif' => $row['plafon_aktif'] ?? null];
                }
            }

            curl_multi_close($mh);
        }

        $this->plafon_fetch_completed = true;

        // ── Langkah 3: simpan ke DB dalam satu batch ──
        if (!empty($map)) {
            $this->_ensurePlafonColumns();
            $this->_savePlafonBatch($map);
        }

        return $map;
    }

    private function _savePlafonBatch(array $map)
    {
        if (empty($map)) return;

        $now        = date('Y-m-d H:i:s');
        $chunk_size = 200; // proses per 200 customer
        $chunks     = array_chunk($map, $chunk_size, true);

        foreach ($chunks as $chunk) {
            $case_plafon = '';
            $kode_list   = [];

            foreach ($chunk as $kode => $plafon) {
                $kode_esc     = $this->db->escape(strtoupper($kode));
                $plafon_val   = $plafon['plafon_aktif'] !== null
                    ? (float)$plafon['plafon_aktif']
                    : 'NULL';
                $case_plafon .= " WHEN UPPER(TRIM(kd_customer)) = {$kode_esc} THEN {$plafon_val}";
                $kode_list[]  = $kode_esc;
            }

            $in_clause = implode(',', $kode_list);

            $this->db->query("
                UPDATE tb_customer
                SET
                    plafon_aktif      = CASE {$case_plafon} ELSE plafon_aktif END,
                    plafon_updated_at = '{$now}'
                WHERE UPPER(TRIM(kd_customer)) IN ({$in_clause})
            ");
        }
    }

    public function refresh_plafon_customers()
    {
        if (ob_get_level()) ob_end_clean();
        header('Content-Type: application/json; charset=utf-8');

        if (function_exists('set_time_limit')) {
            @set_time_limit(180);
        }

        $map = $this->_getPlafonCustomerMap(true);

        if (empty($map) || !$this->plafon_fetch_completed) {
            http_response_code(500);
            echo json_encode([
                'status'  => 'error',
                'message' => $this->plafon_fetch_error !== ''
                    ? $this->plafon_fetch_error
                    : 'Gagal mengambil data plafon customer dari API.',
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        echo json_encode([
            'status'     => 'ok',
            'message'    => 'Data plafon customer berhasil diperbarui ke database.',
            'count'      => count($map),
            'updated_at' => date('Y-m-d H:i:s'),
        ], JSON_UNESCAPED_UNICODE);
    }

    public function ajax_customer_piutang()
    {
        if (ob_get_level()) ob_end_clean();
        header('Content-Type: application/json; charset=utf-8');

        $kd_customer = trim((string)($this->input->post('kd_customer') ?: $this->input->get('kd_customer')));
        if ($kd_customer === '') {
            echo json_encode([
                'status'        => 'error',
                'message'       => 'Kode customer tidak valid.',
                'has_piutang'   => false,
                'total_piutang' => 0,
                'total_faktur'  => 0,
                'faktur_list'   => [],
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $this->load->model('M_pembayaran');
        $fakturs = $this->M_pembayaran->get_unpaid_faktur_by_customer($kd_customer);

        $total_piutang = 0;
        $faktur_list   = [];
        foreach ($fakturs as $f) {
            $sisa = (float)($f['sisa_tagihan'] ?? 0);
            if ($sisa > 0) {
                $total_piutang += $sisa;
                $faktur_list[] = [
                    'no_faktur'           => $f['no_faktur'] ?? '-',
                    'tanggal_faktur'      => $f['tanggal_faktur'] ?? '-',
                    'tanggal_jatuh_tempo' => $f['tanggal_jatuh_tempo'] ?? '-',
                    'total_tagihan'       => (float)($f['total_tagihan'] ?? 0),
                    'total_pembayaran'    => (float)($f['total_pembayaran'] ?? 0),
                    'sisa_tagihan'        => $sisa,
                    'status_overdue'      => $f['status_overdue'] ?? '-',
                    'hari_overdue'        => (int)($f['hari_overdue'] ?? 0),
                    'sisa_hari'           => (int)($f['sisa_hari'] ?? 0),
                ];
            }
        }

        echo json_encode([
            'status'        => 'ok',
            'kd_customer'   => $kd_customer,
            'has_piutang'   => $total_piutang > 0,
            'total_piutang' => $total_piutang,
            'total_faktur'  => count($faktur_list),
            'faktur_list'   => $faktur_list,
        ], JSON_UNESCAPED_UNICODE);
    }

    private function _validateCustomerForCurrentSales($kd_customer, $redirect_url)
    {
        if (!$this->_isRestrictedSalesUser()) {
            return true;
        }

        if ($this->M_SalesOrder->is_customer_for_sales($kd_customer, $this->_getUsername())) {
            return true;
        }

        $this->session->set_flashdata('error', 'Customer tidak sesuai dengan nama sales Anda.');
        redirect($redirect_url);
        return false;
    }

    private function _isRestrictedSalesUser()
    {
        return strtoupper((string)$this->session->userdata('jobdesk')) === 'SC';
    }

    private function _canAccessAdminSc()
    {
        return in_array(strtoupper((string)$this->session->userdata('jobdesk')), ['ADMINSC', 'SC', 'SALESCOUNTER', 'ADMIN', 'MNGSC', 'MANAGER SC', 'MANAGERSC'], true);
    }

    private function _isAdminScOnlyUser()
    {
        return in_array(strtoupper((string)$this->session->userdata('jobdesk')), ['ADMINSC', 'SALESCOUNTER'], true);
    }

    private function _denyAdminScAccess()
    {
        $this->session->set_flashdata('error', 'Anda tidak memiliki akses ke halaman Admin SC.');
        redirect('sales_order');
    }

    private function _canAccessSo($so)
    {
        if (!$this->_isRestrictedSalesUser()) return true;
        if (empty($so)) return false;

        return (string)($so['create_by'] ?? '') === (string)$this->_getUsername();
    }

    private function _denySoAccess()
    {
        $this->session->set_flashdata('error', 'Anda tidak memiliki akses untuk membuka Sales Order milik SC lain.');
        redirect('sales_order');
    }

    private function _getFakturUserPrefix()
    {
        $this->_ensureFakturPrefixColumn();

        $current_id = $this->session->userdata('id_karyawan')
            ?? $this->session->userdata('id')
            ?? $this->session->userdata('user_id')
            ?? null;
        $current_username = $this->session->userdata('username')
            ?? $this->session->userdata('user_name')
            ?? $this->session->userdata('login')
            ?? null;
        $current_name = $this->session->userdata('nm_karyawan')
            ?? $this->session->userdata('nama')
            ?? $this->session->userdata('name')
            ?? null;

        $users = $this->db
            ->select('id, username, nm_karyawan, faktur_prefix')
            ->where_in('jobdesk', ['ADMINSC', 'SC', 'SALES', 'SALESCOUNTER', 'SALESONLINE'])
            ->order_by('id', 'ASC')
            ->get('tb_karyawan')
            ->result_array();
        $users = $this->_seedMissingFakturPrefixes($users);

        $index = $this->_findUserPrefixIndex($users, $current_id, $current_username, $current_name);
        $current_user = $index === null ? null : $users[$index];

        if ($index === null) {
            $users = $this->db
                ->select('id, username, nm_karyawan, faktur_prefix')
                ->order_by('id', 'ASC')
                ->get('tb_karyawan')
                ->result_array();
            $users = $this->_seedMissingFakturPrefixes($users);
            $index = $this->_findUserPrefixIndex($users, $current_id, $current_username, $current_name);
            $current_user = $index === null ? null : $users[$index];
        }

        if (!$current_user) {
            return 'X';
        }

        $saved_prefix = $this->_normalizeFakturPrefix($current_user['faktur_prefix'] ?? '');
        if ($saved_prefix !== '') {
            return $saved_prefix;
        }

        $legacy_prefix = $this->_numberToFakturPrefix($index + 1);
        $prefix = $this->_getAvailableFakturPrefix($legacy_prefix, $current_user['id']);

        $this->db
            ->where('id', $current_user['id'])
            ->update('tb_karyawan', ['faktur_prefix' => $prefix]);

        return $prefix;
    }

    private function _seedMissingFakturPrefixes(array $users)
    {
        foreach ($users as $index => &$user) {
            $saved_prefix = $this->_normalizeFakturPrefix($user['faktur_prefix'] ?? '');
            if ($saved_prefix !== '') {
                $user['faktur_prefix'] = $saved_prefix;
                continue;
            }

            $legacy_prefix = $this->_numberToFakturPrefix($index + 1);
            $prefix = $this->_getAvailableFakturPrefix($legacy_prefix, $user['id']);
            $this->db
                ->where('id', $user['id'])
                ->update('tb_karyawan', ['faktur_prefix' => $prefix]);

            $user['faktur_prefix'] = $prefix;
        }
        unset($user);

        return $users;
    }

    private function _ensureFakturPrefixColumn()
    {
        if ($this->db->field_exists('faktur_prefix', 'tb_karyawan')) {
            return;
        }

        $this->load->dbforge();
        $this->dbforge->add_column('tb_karyawan', [
            'faktur_prefix' => [
                'type'       => 'VARCHAR',
                'constraint' => 4,
                'null'       => true,
                'after'      => 'username',
            ],
        ]);
    }

    private function _ensurePlafonColumns()
    {
        if ($this->db->field_exists('plafon_aktif', 'tb_customer')) {
            return;
        }

        $this->load->dbforge();
        $this->dbforge->add_column('tb_customer', [
            'plafon_aktif' => [
                'type'       => 'DECIMAL',
                'constraint' => '16,2',
                'null'       => true,
                'after'      => 'nama_kios',
            ],
        ]);
        $this->dbforge->add_column('tb_customer', [
            'plafon_updated_at' => [
                'type'  => 'DATETIME',
                'null'  => true,
                'after' => 'plafon_aktif',
            ],
        ]);
    }

    private function _ensureSoFakturZColumn()
    {
        if ($this->db->field_exists('is_faktur_z', 'tbso_sales_order')) {
            return;
        }

        $this->load->dbforge();
        $this->dbforge->add_column('tbso_sales_order', [
            'is_faktur_z' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'null'       => false,
                'after'      => 'catatan',
            ],
        ]);
    }

    private function _ensureTestMarketColumns()
    {
        $this->load->dbforge();

        if (!$this->db->field_exists('is_test_market', 'tbso_sales_order')) {
            $this->dbforge->add_column('tbso_sales_order', [
                'is_test_market' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                    'null'       => false,
                    'after'      => 'is_faktur_z',
                ],
            ]);
        }

        if (!$this->db->field_exists('is_test_market', 'tbso_faktur_penjualan')) {
            $this->dbforge->add_column('tbso_faktur_penjualan', [
                'is_test_market' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                    'null'       => false,
                    'after'      => 'cara_pembayaran',
                ],
            ]);
        }
    }

    private function _ensureSoRouteColumn()
    {
        if ($this->db->field_exists('kd_rute', 'tbso_sales_order')) {
            return;
        }

        $this->load->dbforge();
        $this->dbforge->add_column('tbso_sales_order', [
            'kd_rute' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
                'after'      => 'kd_customer',
            ],
        ]);
    }

    private function _ensureSoCaraPembayaranColumn()
    {
        if ($this->db->field_exists('cara_pembayaran', 'tbso_sales_order')) {
            return;
        }

        $this->load->dbforge();
        $this->dbforge->add_column('tbso_sales_order', [
            'cara_pembayaran' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
                'default'    => 'cash',
                'after'      => 'catatan',
            ],
        ]);
    }

    private function _ensureFakturPaymentInfoColumns()
    {
        $this->load->dbforge();

        foreach ([
            'tanggal_jatuh_tempo' => [
                'type'  => 'DATE',
                'null'  => true,
                'after' => 'tanggal_faktur',
            ],
            'salesman' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'after'      => 'tanggal_jatuh_tempo',
            ],
            'cara_pembayaran' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
                'after'      => 'salesman',
            ],
            'jtempo' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 0,
                'null'       => false,
                'after'      => 'cara_pembayaran',
            ],
            'tempo' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 0,
                'null'       => false,
                'after'      => 'jtempo',
            ],
            'parent_id_faktur' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
                'after'      => 'tempo',
            ],
            'is_split_parent' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'null'       => false,
                'after'      => 'parent_id_faktur',
            ],
        ] as $field => $definition) {
            if (!$this->db->field_exists($field, 'tbso_faktur_penjualan')) {
                $this->dbforge->add_column('tbso_faktur_penjualan', [$field => $definition]);
            }
        }
    }

    private function _autoCreateDoFromFinishedFakturRoute(array $so, $create_by)
    {
        $kd_rute = trim((string)($so['kd_rute'] ?? ''));
        if ($kd_rute === '') {
            $kd_rute = trim((string)($so['customer_kd_rute'] ?? ''));
        }
        return $this->M_Logistik->check_and_auto_create_do($kd_rute, $create_by);
    }

    private function _ensureSoSedangVerifikasiStatus()
    {
        $column = $this->db->query("SHOW COLUMNS FROM tbso_sales_order LIKE 'status'")->row_array();
        $type = strtolower((string)($column['Type'] ?? ''));
        if (strpos($type, "'sedang_verifikasi'") !== false && strpos($type, "'siap_faktur'") !== false && strpos($type, "'partial'") !== false) {
            return;
        }

        $this->db->query("
            ALTER TABLE tbso_sales_order
            MODIFY COLUMN status ENUM('draft','open','sedang_verifikasi','siap_faktur','partial','completed','cancelled')
            NOT NULL DEFAULT 'draft'
        ");
    }

    private function _ensureFakturStatusEnum()
    {
        $column = $this->db->query("SHOW COLUMNS FROM tbso_faktur_penjualan LIKE 'status'")->row_array();
        $type = strtolower((string)($column['Type'] ?? ''));
        if (strpos($type, "'selesai'") !== false && strpos($type, "'draft'") !== false && strpos($type, "'proses_do'") !== false) {
            return;
        }

        $this->db->query("
            ALTER TABLE tbso_faktur_penjualan
            MODIFY COLUMN status ENUM('draft','confirmed','proses_do','selesai','selesai_do','cancelled')
            NOT NULL DEFAULT 'confirmed' COMMENT 'draft | confirmed | proses_do | selesai | cancelled'
        ");
    }

    private function _ensureSoLoadingVerificationColumns()
    {
        $this->load->dbforge();

        if (!$this->db->field_exists('qty_siap_faktur', 'tbso_sales_order_detail')) {
            $this->dbforge->add_column('tbso_sales_order_detail', [
                'qty_siap_faktur' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '12,3',
                    'null'       => true,
                    'after'      => 'qty_faktur',
                ],
            ]);
        }
        if (!$this->db->field_exists('qty_tidak_terkirim', 'tbso_sales_order_detail')) {
            $this->dbforge->add_column('tbso_sales_order_detail', [
                'qty_tidak_terkirim' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '12,3',
                    'default'    => 0,
                    'null'       => false,
                    'after'      => 'qty_siap_faktur',
                ],
            ]);
        }
        foreach ([
            'verifikasi_loading_status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending', 'null' => false],
            'verifikasi_loading_note' => ['type' => 'TEXT', 'null' => true],
            'verifikasi_loading_by' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'verifikasi_loading_at' => ['type' => 'DATETIME', 'null' => true],
            'checker_loaded' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'null' => false],
        ] as $field => $definition) {
            if (!$this->db->field_exists($field, 'tbso_sales_order_detail')) {
                $this->dbforge->add_column('tbso_sales_order_detail', [$field => $definition]);
            }
        }
    }

    private function _normalizeFakturPrefix($prefix)
    {
        return preg_replace('/[^A-Z]/', '', strtoupper((string)$prefix));
    }

    private function _getAvailableFakturPrefix($preferred_prefix, $current_user_id)
    {
        $preferred_prefix = $this->_normalizeFakturPrefix($preferred_prefix);
        if ($preferred_prefix === '') {
            $preferred_prefix = 'X';
        }

        if (!$this->_isFakturPrefixUsedByOtherUser($preferred_prefix, $current_user_id)) {
            return $preferred_prefix;
        }

        $number = 1;
        do {
            $candidate = $this->_numberToFakturPrefix($number++);
        } while ($this->_isFakturPrefixUsedByOtherUser($candidate, $current_user_id));

        return $candidate;
    }

    private function _isFakturPrefixUsedByOtherUser($prefix, $current_user_id)
    {
        $prefix = $this->_normalizeFakturPrefix($prefix);
        if ($prefix === '') {
            return false;
        }

        return $this->db
            ->where('faktur_prefix', $prefix)
            ->where('id !=', $current_user_id)
            ->count_all_results('tb_karyawan') > 0;
    }

    private function _findUserPrefixIndex(array $users, $current_id, $current_username, $current_name)
    {
        foreach ($users as $index => $user) {
            if ($current_id !== null && (string)($user['id'] ?? '') === (string)$current_id) {
                return $index;
            }
            if ($current_username !== null && (string)($user['username'] ?? '') === (string)$current_username) {
                return $index;
            }
            if ($current_name !== null && (string)($user['nm_karyawan'] ?? '') === (string)$current_name) {
                return $index;
            }
        }

        return null;
    }

    private function _numberToFakturPrefix($number)
    {
        $number = max(1, (int)$number);
        $prefix = '';

        while ($number > 0) {
            $number--;
            $prefix = chr(65 + ($number % 26)) . $prefix;
            $number = (int)floor($number / 26);
        }

        return $prefix;
    }

    private function _getGudangId($post = [])
    {
        if (!empty($post['gudang_id'])) return $post['gudang_id'];
        $wil = $this->_getCurrentUser()['wilayah'];
        return !empty($wil) ? $wil : '';
    }

    // ================================================================
    // LIST SO
    // ================================================================
    public function index()
    {
        if ($this->_isAdminScOnlyUser()) {
            redirect('sales_order/admin_sc');
            return;
        }

        $this->_ensureSoSedangVerifikasiStatus();
        $this->_ensureSoLoadingVerificationColumns();

        $show_completed = (string)($this->input->get('selesai', true) ?? $this->input->post('selesai', true) ?? '') === '1';

        $filter = [
            'date1'       => $this->input->post('date1') ?: $this->input->get('date1', true),
            'date2'       => $this->input->post('date2') ?: $this->input->get('date2', true),
            'status'      => $show_completed ? 'completed' : ($this->input->post('status') ?: $this->input->get('status', true)),
            'customer_id' => $this->input->post('customer_id') ?: $this->input->get('customer_id', true),
        ];
        if (!$show_completed && empty($filter['status'])) {
            $filter['exclude_status'] = ['completed'];
        }
        if ($this->_isRestrictedSalesUser()) {
            $filter['create_by'] = $this->_getUsername();
        }

        $data['page_title'] = 'KARISMA - Sales Order';
        $data['so_list']    = $this->M_SalesOrder->get_all_so($filter);
        $pending = $this->M_SalesOrder->get_pending_cancel_requests();
        $data['pending_cancels'] = !empty($pending) ? array_unique(array_column($pending, 'id_so')) : [];
        $data['customers']  = $this->M_SalesOrder->get_customers();
        $data['filter']     = array_diff_key($filter, ['exclude_status' => true]);
        $data['show_completed'] = $show_completed;

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/so_list.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function admin_sc()
    {
        if (!$this->_canAccessAdminSc()) {
            $this->_denyAdminScAccess();
            return;
        }

        $this->_ensureSoFakturZColumn();
        $this->_ensureSoSedangVerifikasiStatus();
        $this->_ensureSoLoadingVerificationColumns();
        $this->_ensureFakturStatusEnum();
        $this->M_Logistik->sync_faktur_selesai_do_for_on_delivery();

        $selected_rute = trim((string)(
            $this->input->get('rute', true)
            ?: $this->input->post('rute', true)
            ?: ''
        ));
        $filter = [
            'date1'       => $this->input->post('date1') ?: $this->input->get('date1', true),
            'date2'       => $this->input->post('date2') ?: $this->input->get('date2', true),
            'customer_id' => $this->input->post('customer_id') ?: $this->input->get('customer_id', true),
        ];
        if ($this->_isRestrictedSalesUser()) {
            $filter['create_by'] = $this->_getUsername();
        }

        $summary_filter = $filter;
        $all_ready_so = $this->M_SalesOrder->get_admin_sc_ready_so($summary_filter);
        $route_summary = [];
        foreach ($all_ready_so as $row) {
            $rute = trim((string)($row['kd_rute'] ?: ($row['customer_kd_rute'] ?? '')));
            if ($rute === '') $rute = '-';
            
            $tgl_transaksi = substr((string)($row['tanggal_transaksi'] ?? date('Y-m-d')), 0, 10);
            $group_key = $rute . '||' . $tgl_transaksi;

            if (!isset($route_summary[$group_key])) {
                $route_summary[$group_key] = [
                    'kd_rute'                    => $rute,
                    'tgl_transaksi'              => $tgl_transaksi,
                    'total_so'                   => 0,
                    'total_sudah_faktur'         => 0,
                    'total_belum_faktur'         => 0,
                    'total_qty_siap_faktur'      => 0,
                    'total_qty_tidak_terkirim'   => 0,
                    'total_item_ditolak'         => 0,
                    'latest_update_at'           => '',
                ];
            }

            $route_summary[$group_key]['total_so']++;
            if ((int)($row['jumlah_faktur'] ?? 0) > 0) {
                $route_summary[$group_key]['total_sudah_faktur']++;
            } else {
                $route_summary[$group_key]['total_belum_faktur']++;
            }
            $route_summary[$group_key]['total_qty_siap_faktur']    += (float)($row['total_qty_siap_faktur'] ?? 0);
            $route_summary[$group_key]['total_qty_tidak_terkirim'] += (float)($row['total_qty_tidak_terkirim'] ?? 0);
            $route_summary[$group_key]['total_item_ditolak']       += (int)($row['jumlah_item_ditolak'] ?? 0);
            $updated_at = (string)($row['update_at'] ?? $row['create_at'] ?? '');
            if ($updated_at > $route_summary[$group_key]['latest_update_at']) {
                $route_summary[$group_key]['latest_update_at'] = $updated_at;
            }
        }
        uasort($route_summary, function($a, $b) {
            return strcmp((string)$b['latest_update_at'], (string)$a['latest_update_at']);
        });

        $so_filter = $filter;
        if ($selected_rute !== '') {
            $so_filter['kd_rute'] = $selected_rute;
        }

        $data['page_title'] = 'KARISMA - Admin SC - SO Siap Faktur';
        $data['so_list']    = $selected_rute !== ''
            ? $this->M_SalesOrder->get_admin_sc_ready_so($so_filter)
            : [];
        $data['route_summary'] = array_values($route_summary);
        $data['selected_rute'] = $selected_rute;
        $data['customers']  = $this->M_SalesOrder->get_customers();
        $data['filter']     = $filter;

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/admin_sc_so_list.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function admin_sc_faktur()
    {
        if (!$this->_canAccessAdminSc()) {
            $this->_denyAdminScAccess();
            return;
        }

        $this->_ensureFakturStatusEnum();
        $this->_ensureFakturPaymentInfoColumns();
        $this->M_Logistik->sync_faktur_selesai_do_for_on_delivery();

        $selected_rute = trim((string)(
            $this->input->get('rute', true)
            ?: $this->input->post('rute', true)
            ?: ''
        ));
        $filter = [
            'date1'       => $this->input->post('date1') ?: $this->input->get('date1', true),
            'date2'       => $this->input->post('date2') ?: $this->input->get('date2', true),
            'customer_id' => $this->input->post('customer_id') ?: $this->input->get('customer_id', true),
        ];
        if ($this->_isRestrictedSalesUser()) {
            $filter['create_by'] = $this->_getUsername();
        }

        $all_fakturs = $this->M_SalesOrder->get_admin_sc_faktur_selesai($filter);
        $route_summary = [];
        foreach ($all_fakturs as $faktur) {
            $rute = trim((string)(($faktur['so_kd_rute'] ?? '') ?: ($faktur['customer_kd_rute'] ?? '')));
            if ($rute === '') $rute = '-';
            $tgl_faktur = substr((string)($faktur['tanggal_faktur'] ?? $faktur['create_at'] ?? date('Y-m-d')), 0, 10);
            $group_key  = $rute . '||' . $tgl_faktur;

            if (!isset($route_summary[$group_key])) {
                $route_summary[$group_key] = [
                    'kd_rute'          => $rute,
                    'tgl_faktur'       => $tgl_faktur,
                    'total_faktur'     => 0,
                    'total_qty'        => 0,
                    'total_pajak'      => 0,
                    'grand_total'      => 0,
                    'total_item_ditolak' => 0,
                    'latest_faktur_at' => '',
                ];
            }
            $route_summary[$group_key]['total_faktur']++;
            $route_summary[$group_key]['total_qty']   += (float)($faktur['total_qty']   ?? 0);
            $route_summary[$group_key]['total_pajak'] += (float)($faktur['total_pajak'] ?? 0);
            $route_summary[$group_key]['grand_total'] += (float)($faktur['grand_total'] ?? 0);
            // Accumulate max ditolak per SO per route group (avoid double-counting same SO's items)
            $route_summary[$group_key]['total_item_ditolak'] = max(
                (int)$route_summary[$group_key]['total_item_ditolak'],
                (int)($faktur['jumlah_item_ditolak'] ?? 0)
            );
            $latest = (string)($faktur['tanggal_faktur'] ?? $faktur['create_at'] ?? '');
            if ($latest > $route_summary[$group_key]['latest_faktur_at']) {
                $route_summary[$group_key]['latest_faktur_at'] = $latest;
            }
        }
        uasort($route_summary, function($a, $b) {
            return strcmp((string)$b['latest_faktur_at'], (string)$a['latest_faktur_at']);
        });

        $faktur_filter = $filter;
        if ($selected_rute !== '') {
            $faktur_filter['kd_rute'] = $selected_rute;
        }
        $fakturs = $selected_rute !== ''
            ? $this->M_SalesOrder->get_admin_sc_faktur_selesai($faktur_filter)
            : [];

        $total_nilai = 0;
        $total_pajak = 0;
        $grand_total = 0;
        $total_qty = 0;
        foreach ($fakturs as $faktur) {
            $total_nilai += (float)($faktur['total_nilai_faktur'] ?? 0);
            $total_pajak += (float)($faktur['total_pajak'] ?? 0);
            $grand_total += (float)($faktur['grand_total'] ?? 0);
            $total_qty += (float)($faktur['total_qty'] ?? 0);
        }

        $data['page_title']  = 'KARISMA - Admin SC - Faktur Selesai';
        $data['fakturs']     = $fakturs;
        $data['route_summary'] = array_values($route_summary);
        $data['selected_rute'] = $selected_rute;
        $data['customers']   = $this->M_SalesOrder->get_customers();
        $data['filter']      = $filter;
        $data['total_nilai'] = $total_nilai;
        $data['total_pajak'] = $total_pajak;
        $data['grand_total'] = $grand_total;
        $data['total_qty']   = $total_qty;

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/admin_sc_faktur_list.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function admin_sc_print_faktur_rute()
    {
        if (!$this->_canAccessAdminSc()) {
            $this->_denyAdminScAccess();
            return;
        }

        $this->_ensureFakturPaymentInfoColumns();

        $selected_rute = trim((string)$this->input->get('rute', true));
        if ($selected_rute === '') {
            $this->session->set_flashdata('error', 'Pilih rute terlebih dahulu untuk cetak semua faktur.');
            redirect('sales_order/admin_sc/faktur');
            return;
        }

        $filter = [
            'date1'       => $this->input->get('date1', true),
            'date2'       => $this->input->get('date2', true),
            'customer_id' => $this->input->get('customer_id', true),
            'kd_rute'     => $selected_rute,
        ];
        if ($this->_isRestrictedSalesUser()) {
            $filter['create_by'] = $this->_getUsername();
        }

        $fakturs = $this->M_SalesOrder->get_admin_sc_faktur_selesai($filter);
        if (empty($fakturs)) {
            $this->session->set_flashdata('warning', 'Tidak ada faktur selesai pada rute ini.');
            redirect('sales_order/admin_sc/faktur?rute=' . rawurlencode($selected_rute));
            return;
        }

        $print_items = [];
        foreach ($fakturs as $faktur) {
            $so = $this->M_SalesOrder->get_so($faktur['id_so']);
            if (!$this->_canAccessSo($so)) {
                continue;
            }
            $print_items[] = [
                'faktur'  => $faktur,
                'so'      => $so,
                'details' => $this->M_SalesOrder->get_faktur_detail($faktur['id_faktur']),
            ];
        }

        if (empty($print_items)) {
            $this->session->set_flashdata('error', 'Tidak ada faktur yang dapat dicetak.');
            redirect('sales_order/admin_sc/faktur?rute=' . rawurlencode($selected_rute));
            return;
        }

        $data['page_title']    = 'KARISMA - Cetak Faktur Rute ' . $selected_rute;
        $data['selected_rute'] = $selected_rute;
        $data['print_items']   = $print_items;

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/admin_sc_faktur_print_all.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function admin_sc_pilih_barang($id_so)
    {
        if (!$this->_canAccessAdminSc()) {
            $this->_denyAdminScAccess();
            return;
        }

        $this->_ensureSoFakturZColumn();
        $this->_ensureSoSedangVerifikasiStatus();
        $this->_ensureSoLoadingVerificationColumns();

        $so = $this->M_SalesOrder->get_so($id_so);
        if (!$so || !in_array(($so['status'] ?? ''), ['siap_faktur', 'partial'], true)) {
            $this->session->set_flashdata('error', 'SO belum siap difakturkan atau harus diverifikasi ulang oleh logistik.');
            redirect('sales_order/admin_sc');
            return;
        }
        if (!$this->_canAccessSo($so)) {
            $this->_denySoAccess();
            return;
        }

        $details = array_values(array_filter($this->M_SalesOrder->get_so_detail($id_so), function($item) {
            return (float)($item['qty_available_faktur'] ?? 0) > 0;
        }));

        if (empty($details)) {
            $this->session->set_flashdata('warning', 'Tidak ada barang terverifikasi yang masih bisa difakturkan.');
            redirect('sales_order/admin_sc');
            return;
        }

        $data['page_title'] = 'KARISMA - Pilih Barang Faktur ' . $so['no_so'];
        $data['so']         = $so;
        $data['details']    = $details;

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/admin_sc_pilih_barang.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function admin_sc_form_faktur($id_so)
    {
        if (!$this->_canAccessAdminSc()) {
            $this->_denyAdminScAccess();
            return;
        }

        return $this->form_faktur($id_so);
    }

    public function admin_sc_update_harga_faktur($id_so)
    {
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/json; charset=utf-8');

        if ($this->input->method() !== 'post') {
            echo json_encode(['msg' => 'error', 'message' => 'Method tidak valid.']);
            exit;
        }

        if (!$this->_canAccessAdminSc()) {
            echo json_encode(['msg' => 'error', 'message' => 'Anda tidak memiliki akses Admin SC.']);
            exit;
        }

        $so = $this->M_SalesOrder->get_so($id_so);
        if (!$so || !in_array(($so['status'] ?? ''), ['siap_faktur', 'partial'], true)) {
            echo json_encode(['msg' => 'error', 'message' => 'SO tidak valid atau belum siap difakturkan.']);
            exit;
        }
        if (!$this->_canAccessSo($so)) {
            echo json_encode(['msg' => 'error', 'message' => 'Anda tidak memiliki akses untuk mengubah SO ini.']);
            exit;
        }

        $id_so_detail = (int)$this->input->post('id_so_detail', true);
        $harga = (float)$this->input->post('harga', true);

        if ($id_so_detail <= 0 || $harga <= 0) {
            echo json_encode(['msg' => 'error', 'message' => 'Harga satuan tidak valid.']);
            exit;
        }

        // Enforce approval check for non-manager SC users (e.g. ADMINSC)
        $jobdesk = strtoupper((string)$this->session->userdata('jobdesk'));
        $can_bypass = in_array($jobdesk, ['MNGSC', 'MANAGER SC', 'MANAGERSC', 'ADMIN'], true);

        if (!$can_bypass) {
            $approved_request = $this->db->get_where('tbso_approval_harga', [
                'id_so_detail' => $id_so_detail,
                'harga_baru' => $harga,
                'status' => 'approved'
            ])->row_array();

            if (!$approved_request) {
                echo json_encode([
                    'msg' => 'error',
                    'message' => 'Perubahan harga memerlukan persetujuan Manager SC. Silakan ajukan permintaan persetujuan.',
                    'require_approval' => true
                ]);
                exit;
            }
        }

        $old_detail = $this->db->get_where('tbso_sales_order_detail', ['id' => $id_so_detail])->row_array();
        $updated = $this->M_SalesOrder->update_so_detail_harga($id_so, $id_so_detail, $harga, $this->_getUsername());
        if ($updated) {
            $this->M_FakturLog->log(
                $so['no_so'] ?? '',
                null,
                null,
                'UPDATE_HARGA',
                'Admin SC mengubah harga item ' . ($old_detail['nama_barang'] ?? '') . ' pada SO ' . ($so['no_so'] ?? '') . ' menjadi Rp ' . number_format($harga, 0, ',', '.'),
                $this->_getUsername()
            );
        }
        echo json_encode([
            'msg' => $updated ? 'success' : 'error',
            'message' => $updated ? 'Harga SO berhasil diperbarui.' : 'Gagal memperbarui harga SO.',
            'harga' => $harga,
        ]);
        exit;
    }

    // ================================================================
    // FORM CREATE SO
    // ================================================================
    public function create()
    {
        $this->_ensureSoCaraPembayaranColumn();
        $this->_ensureTestMarketColumns();

        $data['page_title']     = 'KARISMA - Buat Sales Order';
        $data['no_so']          = $this->M_SalesOrder->generate_no_so();
        $data['customers']      = $this->_getCustomersForCurrentSales();
        $data['tax_list']       = $this->M_SalesOrder->get_tax_list();
        $data['gudang_list']    = $this->M_SalesOrder->get_gudang_list();
        $data['gudang_id']      = $this->_getGudangId();
        $data['so']             = null;
        $data['details']        = [];
        $data['batas_tonase']   = M_SalesOrder::BATAS_TONASE;
        $data['batas_kubikasi'] = M_SalesOrder::BATAS_KUBIKASI;

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/so_form.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    // ================================================================
    // STORE SO (POST)
    // ================================================================
    public function store()
    {
        if ($this->input->method() !== 'post') show_404();
        $this->_ensureSoFakturZColumn();
        $this->_ensureSoCaraPembayaranColumn();
        $this->_ensureTestMarketColumns();

        $post      = $this->input->post(null, true);
        $details   = $this->_parse_detail_post($post);
        $gudang_id = $this->_getGudangId($post);

        if (!$this->_validateCustomerForCurrentSales($post['customer_id'] ?? '', 'sales_order/create')) {
            return;
        }

        if (!empty($post['customer_id'])) {
            $customer = $this->db->get_where('tb_customer', ['kd_customer' => $post['customer_id']])->row_array();
            if ($customer) {
                $plafon = isset($customer['plafon_aktif']) ? (float)$customer['plafon_aktif'] : null;
                $cp     = strtolower(trim((string)($post['cara_pembayaran'] ?? '')));
                if ($plafon !== null && (float)$plafon == 1000) {
                    if (!in_array($cp, ['cash', 'transfer'], true)) {
                        $this->session->set_flashdata('error', 'Customer dengan plafon 1.000 harus menggunakan pembayaran Cash atau Transfer.');
                        redirect('sales_order/create');
                        return;
                    }

                    $this->load->model('M_pembayaran');
                    $unpaid_invoices = $this->M_pembayaran->get_unpaid_faktur_by_customer($customer['kd_customer']);
                    if (!empty($unpaid_invoices)) {
                        $this->session->set_flashdata('error', 'Customer dengan plafon 1.000 tidak dapat membuat SO baru karena masih memiliki nota (Faktur) yang belum lunas.');
                        redirect('sales_order/create');
                        return;
                    }
                }

                $grand_total = 0;
                foreach ($details as $d) {
                    $grand_total += (float)$d['total_harga'];
                }
                // Pembayaran Cash dapat dilakukan oleh semua customer berapapun jumlah transaksinya tanpa memperdulikan plafon
                if ($cp !== 'cash' && $plafon !== null && (float)$plafon != 1000 && $grand_total > $plafon) {
                    $this->session->set_flashdata(
                        'error',
                        'Grand total SO (Rp ' . number_format($grand_total, 0, ',', '.') . ') melebihi plafon customer (Rp ' . number_format($plafon, 0, ',', '.') . ').'
                    );
                    redirect('sales_order/create');
                    return;
                }
            }
        }

        if (empty($details)) {
            $this->session->set_flashdata('error', 'Minimal 1 item barang harus diisi.');
            redirect('sales_order/create');
            return;
        }

        $approval_errors = $this->_validate_harga_approval($details);
        if (!empty($approval_errors)) {
            $this->session->set_flashdata('error', implode('<br>', $approval_errors));
            redirect('sales_order/create');
            return;
        }

        // Validasi stok
        $stock_errors = $this->M_SalesOrder->validasi_stok($details, $gudang_id);
        if (!empty($stock_errors)) {
            $this->session->set_flashdata('error', implode('<br>', $stock_errors));
            redirect('sales_order/create');
            return;
        }

        $tk      = $this->M_SalesOrder->validasi_tonase_kubikasi($details);
        if ((float)$tk['total_tonase'] > (float)$tk['batas_tonase']) {
            $this->session->set_flashdata(
                'error',
                'Tonase melebihi batas maksimal ' . $tk['batas_tonase'] . ' ton. '
                . 'Total tonase: ' . round($tk['total_tonase'], 3) . ' ton.'
            );
            redirect('sales_order/create');
            return;
        }

        $no_so = $post['no_so'] ?? $this->M_SalesOrder->generate_no_so();

        $cara_pembayaran_so = strtolower(trim($post['cara_pembayaran'] ?? 'cash'));
        if (!in_array($cara_pembayaran_so, ['cash', 'transfer', 'bg', 'tempo'], true)) {
            $cara_pembayaran_so = 'cash';
        }

        $header = [
            'no_so'             => $no_so,
            'tanggal_transaksi' => $post['tanggal'],
            'kd_customer'       => $post['customer_id'],
            'customer_name'     => $post['customer_name'],
            'gudang_id'         => $gudang_id,
            'batas_tonase'      => $tk['batas_tonase'],
            'batas_kubikasi'    => $tk['batas_kubikasi'],
            'total_tonase'      => $tk['total_tonase'],
            'total_kubikasi'    => $tk['total_kubikasi'],
            'catatan'           => $post['catatan'] ?? null,
            'cara_pembayaran'   => $cara_pembayaran_so,
            'is_faktur_z'       => !empty($post['is_faktur_z']) ? 1 : 0,
            'is_test_market'    => !empty($post['is_test_market']) ? 1 : 0,
            'create_by'         => $this->_getUsername(),
        ];

        $id_so = $this->M_SalesOrder->simpan_so($header, $details);

        if ($id_so) {
            // Deduct plafon customer
            if (!empty($post['customer_id'])) {
                $customer_check = $this->db->get_where('tb_customer', ['kd_customer' => $post['customer_id']])->row_array();
                if ($customer_check && isset($customer_check['plafon_aktif']) && (float)$customer_check['plafon_aktif'] != 1000) {
                    $so_total = 0;
                    foreach ($details as $d) {
                        $so_total += (float)$d['total_harga'];
                    }
                    if ($so_total > 0) {
                        $this->db->set('plafon_aktif', 'plafon_aktif - ' . $so_total, FALSE);
                        $this->db->where('kd_customer', $post['customer_id']);
                        $this->db->update('tb_customer');
                    }
                }
            }

            // Activity log
            $detail_str = $this->_format_detail_produk_log($details);

            $this->M_ActivityLog->log(
                $no_so, '', 'CREATE_SO',
                'SO baru dibuat. Customer: ' . $post['customer_name'] . '. Total item: ' . count($details),
                $this->_getUsername(),
                implode("\n", $detail_str)
            );

            if (!empty($tk['warnings'])) {
                $this->session->set_flashdata('warning',
                    'SO berhasil disimpan. <b>Peringatan:</b> ' . implode('<br>', $tk['warnings']));
            } else {
                $this->session->set_flashdata('success',
                    'Sales Order <b>' . $no_so . '</b> berhasil dibuat dengan status <b>Draft</b>.');
            }

            redirect('sales_order/detail/' . $id_so);
        } else {
            $this->session->set_flashdata('error', 'Gagal menyimpan SO.');
            redirect('sales_order/create');
        }
    }

    // ================================================================
    // DETAIL SO
    // ================================================================
    public function detail($id_so)
    {
        if ($this->_isAdminScOnlyUser()) {
            $this->session->set_flashdata('warning', 'Admin SC tidak menggunakan halaman Detail SO. Silakan gunakan halaman Admin SC atau Faktur Selesai.');
            redirect('sales_order/admin_sc');
            return;
        }

        $this->_ensureSoSedangVerifikasiStatus();
        $this->_ensureSoLoadingVerificationColumns();
        $this->_ensureFakturPaymentInfoColumns();

        $so = $this->M_SalesOrder->get_so($id_so);
        if (!$so) show_404();
        if (!$this->_canAccessSo($so)) {
            $this->_denySoAccess();
            return;
        }

        $details  = $this->M_SalesOrder->get_so_detail($id_so);
        $fakturs  = $this->M_SalesOrder->get_faktur_by_so($id_so);
        $faktur_details = [];
        foreach ($fakturs as $faktur) {
            $faktur_details[(int)$faktur['id_faktur']] = $this->M_SalesOrder->get_faktur_detail($faktur['id_faktur']);
        }

        // Hitung ringkasan qty per baris
        $total_order       = 0;
        $total_faktur      = 0;
        $total_outstanding = 0;
        $total_available_faktur = 0;
        foreach ($details as $d) {
            $total_order       += (float)$d['qty'];
            $total_faktur      += (float)$d['qty_faktur'];
            $total_outstanding += (float)($d['qty'] - $d['qty_faktur']);
            $total_available_faktur += (float)($d['qty_available_faktur'] ?? 0);
        }

        $data['page_title']        = 'KARISMA - Detail SO ' . ($so['no_so'] ?? $id_so);
        $data['so']                = $so;
        $data['details']           = $details;
        $data['fakturs']           = $fakturs;
        $data['faktur_details']    = $faktur_details;
        $data['total_order']       = $total_order;
        $data['total_faktur']      = $total_faktur;
        $data['total_outstanding'] = $total_outstanding;
        $data['total_available_faktur'] = $total_available_faktur;

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/so_detail.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    // ================================================================
    // FORM EDIT SO (hanya saat Draft)
    // ================================================================
    public function edit($id_so)
    {
        $this->_ensureSoCaraPembayaranColumn();
        $this->_ensureTestMarketColumns();

        $so = $this->M_SalesOrder->get_so($id_so);
        if ($so && !$this->_canAccessSo($so)) {
            $this->_denySoAccess();
            return;
        }
        if (!$so || $so['status'] !== 'draft') {
            $this->session->set_flashdata('error', 'SO tidak dapat diedit. Hanya SO berstatus Draft yang dapat diedit.');
            redirect('sales_order');
            return;
        }

        $data['page_title']     = 'KARISMA - Edit SO ' . $so['no_so'];
        $data['no_so']          = $so['no_so'] ?? '';
        $data['so']             = $so;
        $details                = $this->M_SalesOrder->get_so_detail($id_so);
        $stock_rows             = [];
        $kd_list                = array_values(array_unique(array_filter(array_column($details, 'kd_barang'))));
        foreach ($kd_list as $kd_barang) {
            $stock_rows = array_merge(
                $stock_rows,
                $this->M_SalesOrder->get_available_stock_with_dimensi($so['gudang_id'], $kd_barang, $id_so)
            );
        }
        $stock_map              = [];
        foreach ($stock_rows as $stock) {
            $stock_map[implode('|', [
                (string)($stock['kd_barang'] ?? ''),
                (string)($stock['exp_date'] ?? $stock['expired_date'] ?? ''),
                (string)($stock['no_lot'] ?? ''),
            ])] = $stock;
        }
        foreach ($details as &$detail) {
            $key = implode('|', [
                (string)($detail['kd_barang'] ?? ''),
                (string)($detail['expired_date'] ?? ''),
                (string)($detail['no_lot'] ?? ''),
            ]);
            if (!isset($stock_map[$key])) {
                $detail['available_stock'] = (float)($detail['qty'] ?? 0);
                continue;
            }

            $stock = $stock_map[$key];
            $detail['available_stock'] = (float)($stock['available_stock'] ?? 0);
            foreach (['nama_barang', 'satuan'] as $field) {
                if (empty($detail[$field]) && isset($stock[$field])) {
                    $detail[$field] = $stock[$field];
                }
            }
            foreach (['berat_gram', 'kubikasi_m3', 'isi_per_box'] as $field) {
                if ((float)($detail[$field] ?? 0) <= 0 && isset($stock[$field])) {
                    $detail[$field] = $stock[$field];
                }
            }
            if ((float)($detail['hrg_pokok'] ?? 0) <= 0 && isset($stock['hpp'])) {
                $detail['hrg_pokok'] = $stock['hpp'];
            }
        }
        unset($detail);
        $data['details']        = $details;
        $data['customers']      = $this->_getCustomersForCurrentSales();
        $data['tax_list']       = $this->M_SalesOrder->get_tax_list();
        $data['gudang_list']    = $this->M_SalesOrder->get_gudang_list();
        $data['gudang_id']      = $so['gudang_id'];
        $data['batas_tonase']   = M_SalesOrder::BATAS_TONASE;
        $data['batas_kubikasi'] = M_SalesOrder::BATAS_KUBIKASI;

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/so_form.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    // ================================================================
    // UPDATE SO (POST)
    // ================================================================
    public function update($id_so)
    {
        $this->_ensureSoFakturZColumn();
        $this->_ensureSoCaraPembayaranColumn();
        $this->_ensureTestMarketColumns();

        $so = $this->M_SalesOrder->get_so($id_so);
        if (!$so) show_404();
        if (!$this->_canAccessSo($so)) {
            $this->_denySoAccess();
            return;
        }

        $post      = $this->input->post(null, true);
        $details   = $this->_parse_detail_post($post);
        $gudang_id = $this->_getGudangId($post);

        if (!$this->_validateCustomerForCurrentSales($post['customer_id'] ?? '', 'sales_order/edit/' . $id_so)) {
            return;
        }

        if (!empty($post['customer_id'])) {
            $customer = $this->db->get_where('tb_customer', ['kd_customer' => $post['customer_id']])->row_array();
            if ($customer) {
                $plafon = isset($customer['plafon_aktif']) ? (float)$customer['plafon_aktif'] : null;
                $cp     = strtolower(trim((string)($post['cara_pembayaran'] ?? '')));
                if ($plafon !== null && (float)$plafon == 1000) {
                    if (!in_array($cp, ['cash', 'transfer'], true)) {
                        $this->session->set_flashdata('error', 'Customer dengan plafon 1.000 harus menggunakan pembayaran Cash atau Transfer.');
                        redirect('sales_order/edit/' . $id_so);
                        return;
                    }

                    $this->load->model('M_pembayaran');
                    $unpaid_invoices = $this->M_pembayaran->get_unpaid_faktur_by_customer($customer['kd_customer']);
                    if (!empty($unpaid_invoices)) {
                        $this->session->set_flashdata('error', 'Customer dengan plafon 1.000 tidak dapat melakukan pemesanan karena masih memiliki nota (Faktur) yang belum lunas.');
                        redirect('sales_order/edit/' . $id_so);
                        return;
                    }
                }

                $grand_total = 0;
                foreach ($details as $d) {
                    $grand_total += (float)$d['total_harga'];
                }
                // Pembayaran Cash dapat dilakukan oleh semua customer berapapun jumlah transaksinya tanpa memperdulikan plafon
                if ($cp !== 'cash' && $plafon !== null && (float)$plafon != 1000 && $grand_total > $plafon) {
                    $this->session->set_flashdata(
                        'error',
                        'Grand total SO (Rp ' . number_format($grand_total, 0, ',', '.') . ') melebihi plafon customer (Rp ' . number_format($plafon, 0, ',', '.') . ').'
                    );
                    redirect('sales_order/edit/' . $id_so);
                    return;
                }
            }
        }

        if (empty($details)) {
            $this->session->set_flashdata('error', 'Minimal 1 item barang harus diisi.');
            redirect('sales_order/edit/' . $id_so);
            return;
        }

        $approval_errors = $this->_validate_harga_approval($details);
        if (!empty($approval_errors)) {
            $this->session->set_flashdata('error', implode('<br>', $approval_errors));
            redirect('sales_order/edit/' . $id_so);
            return;
        }

        $stock_errors = $this->M_SalesOrder->validasi_stok($details, $gudang_id, $id_so);
        if (!empty($stock_errors)) {
            $this->session->set_flashdata('error', implode('<br>', $stock_errors));
            redirect('sales_order/edit/' . $id_so);
            return;
        }

        $tk      = $this->M_SalesOrder->validasi_tonase_kubikasi($details);
        if ((float)$tk['total_tonase'] > (float)$tk['batas_tonase']) {
            $this->session->set_flashdata(
                'error',
                'Tonase melebihi batas maksimal ' . $tk['batas_tonase'] . ' ton. '
                . 'Total tonase: ' . round($tk['total_tonase'], 3) . ' ton.'
            );
            redirect('sales_order/edit/' . $id_so);
            return;
        }

        $cara_pembayaran_so = strtolower(trim($post['cara_pembayaran'] ?? 'cash'));
        if (!in_array($cara_pembayaran_so, ['cash', 'transfer', 'bg', 'tempo', 'bonus'], true)) {
            $cara_pembayaran_so = 'cash';
        }

        $header = [
            'tanggal_transaksi' => $post['tanggal'],
            'kd_customer'       => $post['customer_id'],
            'customer_name'     => $post['customer_name'],
            'gudang_id'         => $gudang_id,
            'batas_tonase'      => $tk['batas_tonase'],
            'batas_kubikasi'    => $tk['batas_kubikasi'],
            'total_tonase'      => $tk['total_tonase'],
            'total_kubikasi'    => $tk['total_kubikasi'],
            'catatan'           => $post['catatan'] ?? null,
            'cara_pembayaran'   => $cara_pembayaran_so,
            'is_faktur_z'       => !empty($post['is_faktur_z']) ? 1 : 0,
            'is_test_market'    => !empty($post['is_test_market']) ? 1 : 0,
            'update_by'         => $this->_getUsername(),
        ];

        // Calculate old total for plafon refund
        $old_total = 0;
        $old_details = $this->M_SalesOrder->get_so_detail($id_so);
        foreach ($old_details as $d) {
            $old_total += (float)$d['total_harga'];
        }
        $old_customer = $so['kd_customer'];

        $result = $this->M_SalesOrder->update_so($id_so, $header, $details);

        if ($result) {
            // Plafon adjustments
            // 1. Refund old total to old customer
            if ($old_total > 0 && !empty($old_customer)) {
                $old_cust_check = $this->db->get_where('tb_customer', ['kd_customer' => $old_customer])->row_array();
                if ($old_cust_check && isset($old_cust_check['plafon_aktif']) && (float)$old_cust_check['plafon_aktif'] != 1000) {
                    $this->db->set('plafon_aktif', 'plafon_aktif + ' . $old_total, FALSE);
                    $this->db->where('kd_customer', $old_customer);
                    $this->db->update('tb_customer');
                }
            }
            
            // 2. Deduct new total from new customer
            if (!empty($post['customer_id'])) {
                $new_total = 0;
                foreach ($details as $d) {
                    $new_total += (float)$d['total_harga'];
                }
                if ($new_total > 0) {
                    $new_cust_check = $this->db->get_where('tb_customer', ['kd_customer' => $post['customer_id']])->row_array();
                    if ($new_cust_check && isset($new_cust_check['plafon_aktif']) && (float)$new_cust_check['plafon_aktif'] != 1000) {
                        $this->db->set('plafon_aktif', 'plafon_aktif - ' . $new_total, FALSE);
                        $this->db->where('kd_customer', $post['customer_id']);
                        $this->db->update('tb_customer');
                    }
                }
            }

            $so_fresh = $this->M_SalesOrder->get_so($id_so);
            $detail_str = $this->_format_detail_produk_log($details);

            $this->M_ActivityLog->log(
                $so_fresh['no_so'] ?? '', '', 'UPDATE_SO',
                'SO diupdate. Customer: ' . ($post['customer_name'] ?? '') . '. Total item: ' . count($details),
                $this->_getUsername(),
                implode("\n", $detail_str)
            );

            if (!empty($tk['warnings'])) {
                $this->session->set_flashdata('warning', implode('<br>', $tk['warnings']));
            } else {
                $this->session->set_flashdata('success', 'Sales Order <b>' . ($so_fresh['no_so'] ?? $id_so) . '</b> berhasil diupdate.');
            }
            redirect('sales_order/detail/' . $id_so);
        } else {
            $this->session->set_flashdata('error', 'Gagal update SO. Pastikan SO masih berstatus Draft.');
            redirect('sales_order/edit/' . $id_so);
        }
    }

    // ================================================================
    // REKAM SO — Draft → Open
    // ================================================================
    public function rekam($id_so)
    {
        $so = $this->M_SalesOrder->get_so($id_so);
        if ($so && !$this->_canAccessSo($so)) {
            $this->_denySoAccess();
            return;
        }
        if (!$so || $so['status'] !== 'draft') {
            $this->session->set_flashdata('error', 'SO tidak dapat direkam. Hanya SO berstatus Draft yang dapat direkam.');
            redirect('sales_order/detail/' . $id_so);
            return;
        }

        $details = $this->M_SalesOrder->get_so_detail($id_so);
        $detail_str = $this->_format_detail_produk_log($details);

        $result = $this->M_SalesOrder->rekam_so($id_so, $this->_getUsername());

        if ($result) {
            $this->M_ActivityLog->log(
                $so['no_so'] ?? '', '', 'REKAM_SO',
                'SO direkam. Status berubah dari Draft menjadi Open. SO siap dibuatkan Faktur Penjualan.',
                $this->_getUsername(),
                implode("\n", $detail_str)
            );
            $this->session->set_flashdata('success',
                'SO <b>' . htmlspecialchars($so['no_so']) . '</b> berhasil direkam. Status: <b>Open</b>. '
                . 'Faktur Penjualan dapat dibuat sekarang.');
        } else {
            $this->session->set_flashdata('error', 'Gagal merekam SO.');
        }

        redirect('sales_order/detail/' . $id_so);
    }

    // ================================================================
    // CANCEL SO
    // ================================================================
    public function cancel($id_so)
    {
        $so = $this->M_SalesOrder->get_so($id_so);
        if (!$so) show_404();
        if (!$this->_canAccessSo($so)) {
            $this->_denySoAccess();
            return;
        }

        if (in_array($so['status'], ['completed', 'cancelled'])) {
            $this->session->set_flashdata('error', 'SO tidak dapat dibatalkan.');
            redirect('sales_order/detail/' . $id_so);
            return;
        }

        // Cek apakah sudah ada faktur yang dibuat
        $fakturs = $this->M_SalesOrder->get_faktur_by_so($id_so);
        if (!empty($fakturs)) {
            $this->session->set_flashdata('error',
                'SO tidak dapat dibatalkan karena sudah memiliki <b>' . count($fakturs) . ' Faktur Penjualan</b>. '
                . 'Batalkan semua faktur terlebih dahulu.');
            redirect('sales_order/detail/' . $id_so);
            return;
        }

        $this->M_SalesOrder->update_status($id_so, 'cancelled', $this->_getUsername());

        // Restore plafon
        $customer_check = $this->db->get_where('tb_customer', ['kd_customer' => $so['kd_customer']])->row_array();
        if ($customer_check && isset($customer_check['plafon_aktif']) && (float)$customer_check['plafon_aktif'] != 1000) {
            $details = $this->M_SalesOrder->get_so_detail($id_so);
            $so_total = 0;
            foreach ($details as $d) {
                $so_total += (float)$d['total_harga'];
            }
            if ($so_total > 0) {
                $this->db->set('plafon_aktif', 'plafon_aktif + ' . $so_total, FALSE);
                $this->db->where('kd_customer', $so['kd_customer']);
                $this->db->update('tb_customer');
            }
        }

        $this->M_ActivityLog->log(
            $so['no_so'] ?? '', '', 'CANCEL_SO',
            'SO dibatalkan.',
            $this->_getUsername()
        );

        $this->session->set_flashdata('success', 'Sales Order <b>' . htmlspecialchars($so['no_so']) . '</b> berhasil dibatalkan.');
        redirect('sales_order');
    }

    // ================================================================
    // FAKTUR PENJUALAN — Form buat faktur dari SO
    // ================================================================
    public function form_faktur($id_so)
    {
        $this->_ensureSoFakturZColumn();
        $this->_ensureTestMarketColumns();
        $this->_ensureSoSedangVerifikasiStatus();
        $this->_ensureSoLoadingVerificationColumns();
        $this->_ensureFakturPaymentInfoColumns();

        $so = $this->M_SalesOrder->get_so($id_so);
        if ($so && !$this->_canAccessSo($so)) {
            $this->_denySoAccess();
            return;
        }
        if (!$so || !in_array(($so['status'] ?? ''), ['siap_faktur', 'partial'], true)) {
            $this->session->set_flashdata('error', 'Faktur hanya dapat dibuat dari SO yang sudah melewati verifikasi logistik.');
            redirect('sales_order/admin_sc');
            return;
        }

        $details = $this->M_SalesOrder->get_so_detail($id_so);
        $selected_items = $this->input->get('item', true);
        if (!is_array($selected_items)) {
            $selected_items = $selected_items !== null && $selected_items !== '' ? [$selected_items] : [];
        }
        $selected_items = array_filter(array_map('intval', $selected_items));

        $kelompok_filter = strtolower(trim($this->input->get('kelompok_filter', true) ?? 'bkp'));
        if (!in_array($kelompok_filter, ['promosi', 'dagangan', 'bkps', 'bkp'], true)) {
            $kelompok_filter = 'bkp';
        }

        $tax_mode = ($kelompok_filter === 'bkp') ? 'pajak' : 'non_pajak';
        $tax_rate = ($tax_mode === 'pajak') ? 11 : 0;

        // Filter hanya item yang sudah lolos verifikasi barang dan belum difakturkan.
        $items_outstanding = array_filter($details, function($d) {
            return (float)($d['qty_available_faktur'] ?? 0) > 0;
        });

        if (!empty($selected_items)) {
            $items_outstanding = array_filter($items_outstanding, function($d) use ($selected_items) {
                return in_array((int)$d['id_so_detail'], $selected_items, true);
            });
        }

        $items_outstanding = array_filter($items_outstanding, function($d) use ($kelompok_filter) {
            $kd_barang = trim((string)($d['kd_barang'] ?? ''));
            $first_char = strtoupper(substr($kd_barang, 0, 1));
            $desc = strtoupper(trim((string)($d['kelompok_dagang_deskripsi'] ?? '')));
            $is_bkps = (strpos($desc, 'BKPS') !== false);

            if ($kelompok_filter === 'promosi') {
                return $first_char === 'Z';
            } elseif ($kelompok_filter === 'dagangan') {
                return $first_char === 'A';
            } elseif ($kelompok_filter === 'bkps') {
                return $first_char === 'Q' && $is_bkps;
            } elseif ($kelompok_filter === 'bkp') {
                return $first_char === 'Q' && !$is_bkps;
            }
            return false;
        });

        if (empty($items_outstanding)) {
            $message = !empty($selected_items)
                ? 'Item yang dipilih tidak valid, sudah difakturkan seluruhnya, atau tidak sesuai jenis faktur ' . ($tax_mode === 'pajak' ? 'Pajak (kode Q)' : 'Non Pajak (kode bukan Q)') . '.'
                : 'Tidak ada barang ' . ($tax_mode === 'pajak' ? 'Pajak (kode Q)' : 'Non Pajak (kode bukan Q)') . ' dengan kategori kelompok dagang tersebut yang siap difakturkan.';
            $this->session->set_flashdata('error', $message);
            redirect('sales_order/admin_sc/pilih_barang/' . $id_so);
            return;
        }

        $data['page_title']        = 'KARISMA - Buat Faktur Penjualan dari SO ' . $so['no_so'];
        $data['so']                = $so;
        $is_faktur_z               = !empty($so['is_faktur_z']);
        $is_test_market            = !empty($so['is_test_market']);
        $is_konsinyasi             = $this->M_SalesOrder->is_gudang_konsinyasi($so['gudang_id'] ?? null);
        $data['is_faktur_z']       = $is_faktur_z;
        $data['is_test_market']    = $is_test_market;
        $data['is_konsinyasi']     = $is_konsinyasi;
        $data['details']           = array_map(function($item) use ($tax_rate) {
            $item['pajak'] = $tax_rate;
            // Faktur Z Induk nominal aslinya tetap utuh (potongan 20% baru diterapkan saat dipecah menjadi Faktur H)
            return $item;
        }, array_values($items_outstanding));
        $faktur_prefix             = $is_test_market ? 'T' : ($is_konsinyasi ? 'K' : ($is_faktur_z ? 'Z' : $this->_getFakturUserPrefix()));
        $data['no_faktur']         = $this->M_SalesOrder->generate_no_faktur($faktur_prefix);
        $data['tax_list']          = $this->M_SalesOrder->get_tax_list();
        $data['tax_mode']          = $tax_rate > 0 ? 'pajak' : 'non_pajak';
        $data['tax_rate']          = $tax_rate;
        $data['batas_tonase']      = M_SalesOrder::BATAS_TONASE;
        $data['batas_kubikasi']    = M_SalesOrder::BATAS_KUBIKASI;

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/faktur_form.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    // ================================================================
    // SIMPAN FAKTUR (POST)
    // ================================================================
    public function simpan_faktur($id_so)
    {
        if ($this->input->method() !== 'post') show_404();
        $this->_ensureSoFakturZColumn();
        $this->_ensureTestMarketColumns();
        $this->_ensureSoSedangVerifikasiStatus();
        $this->_ensureSoLoadingVerificationColumns();
        $this->_ensureFakturPaymentInfoColumns();

        $so = $this->M_SalesOrder->get_so($id_so);
        if (!$so || !in_array(($so['status'] ?? ''), ['siap_faktur', 'partial'], true)) {
            $this->session->set_flashdata('error', 'SO tidak valid atau harus diverifikasi ulang oleh logistik sebelum difakturkan.');
            redirect($this->_isAdminScOnlyUser() ? 'sales_order/admin_sc' : 'sales_order/detail/' . $id_so);
            return;
        }
        if (!$this->_canAccessSo($so)) {
            $this->_denySoAccess();
            return;
        }

        $post         = $this->input->post(null, true);
        $faktur_items = $this->_parse_faktur_items($post);

        if (empty($faktur_items)) {
            $this->session->set_flashdata('error', 'Minimal 1 item harus dimasukkan ke faktur.');
            redirect('sales_order/admin_sc/form_faktur/' . $id_so);
            return;
        }

        $details = $this->M_SalesOrder->get_so_detail($id_so);
        $details_map = [];
        foreach ($details as $d) {
            $details_map[(int)$d['id_so_detail']] = $d;
        }

        $first_category = null;
        foreach ($faktur_items as $item) {
            $so_det = $details_map[(int)$item['id_so_detail']] ?? null;
            if (!$so_det) {
                $this->session->set_flashdata('error', 'Item tidak valid.');
                redirect('sales_order/admin_sc/pilih_barang/' . $id_so);
                return;
            }
            $kd = trim((string)($so_det['kd_barang'] ?? ''));
            $c = strtoupper(substr($kd, 0, 1));
            $desc = strtoupper(trim((string)($so_det['kelompok_dagang_deskripsi'] ?? '')));
            $is_bkps = (strpos($desc, 'BKPS') !== false);
            
            $cat = 'other';
            if ($c === 'Z') {
                $cat = 'promosi';
            } elseif ($c === 'A') {
                $cat = 'dagangan';
            } elseif ($c === 'Q') {
                $cat = $is_bkps ? 'bkps' : 'bkp';
            }
            
            if ($first_category === null) {
                $first_category = $cat;
            } elseif ($first_category !== $cat) {
                $this->session->set_flashdata('error', 'Tidak boleh menggabungkan barang dengan kategori yang berbeda dalam satu faktur.');
                redirect('sales_order/admin_sc/pilih_barang/' . $id_so);
                return;
            }
        }

        // Validasi stok untuk qty yang akan difakturkan
        $gudang_id    = $so['gudang_id'];
        $stock_errors = [];
        foreach ($faktur_items as $item) {
            $stock = $this->M_SalesOrder->cek_stock(
                $item['kd_barang'],
                $item['expired_date'],
                $gudang_id,
                $item['no_lot'] ?? null
            );
            $available = $stock ? (float)$stock['available_stock'] : 0;
            if ((float)$item['qty'] > $available + (float)($stock['qty_reserved'] ?? 0)) {
                $stock_errors[] = "Stok fisik tidak mencukupi untuk <b>{$item['nama_barang']}</b>.";
            }
        }
        if (!empty($stock_errors)) {
            $this->session->set_flashdata('error', implode('<br>', $stock_errors));
            redirect('sales_order/admin_sc/form_faktur/' . $id_so);
            return;
        }

        $is_test_market = !empty($so['is_test_market']);
        $is_konsinyasi = $this->M_SalesOrder->is_gudang_konsinyasi($so['gudang_id'] ?? null);
        $faktur_prefix = $is_test_market ? 'T' : ($is_konsinyasi ? 'K' : (!empty($so['is_faktur_z']) ? 'Z' : $this->_getFakturUserPrefix()));
        $expected_prefix = $faktur_prefix . 'INV' . date('dmy');
        $posted_no_faktur = trim((string)($post['no_faktur'] ?? ''));
        $no_faktur = $posted_no_faktur;

        if (strpos($posted_no_faktur, $expected_prefix) !== 0 || $this->M_SalesOrder->is_no_faktur_used($posted_no_faktur)) {
            $no_faktur = $this->M_SalesOrder->generate_no_faktur($faktur_prefix);
        }
        $cara_pembayaran = strtolower(trim((string)($so['cara_pembayaran'] ?? 'cash')));
        if (!in_array($cara_pembayaran, ['cash', 'transfer', 'tempo', 'bg'], true)) {
            $cara_pembayaran = 'cash';
        }
        $jtempo = (int)($post['jtempo'] ?? 0);
        if (!in_array($jtempo, [0, 30, 60, 90], true)) {
            $jtempo = 0;
        }

        $salesman = trim((string)($so['create_by'] ?? ''));

        $faktur_header = [
            'no_faktur'             => $no_faktur,
            'tanggal_faktur'        => $post['tanggal_faktur'],
            'tanggal_jatuh_tempo'   => $post['tanggal_jatuh_tempo'] ?? null,
            'salesman'              => $salesman,
            'cara_pembayaran'       => $cara_pembayaran,
            'jtempo'                => $jtempo,
            'tempo'                 => $jtempo,
            'is_test_market'        => $is_test_market ? 1 : 0,
            'catatan'               => $post['catatan'] ?? null,
            'create_by'             => $this->_getUsername(),
            'created_by_id'         => (int)($this->session->userdata('id_karyawan') ?: $this->session->userdata('id') ?: 0),
        ];

        $result = $this->M_SalesOrder->buat_faktur($id_so, $faktur_header, $faktur_items);

        if (is_array($result) && isset($result['errors'])) {
            $this->session->set_flashdata('error', implode('<br>', $result['errors']));
            $tax_mode = $this->input->post('tax_mode', true) ?: 'non_pajak';
            $item_params = [];
            if (!empty($post['id_so_detail']) && is_array($post['id_so_detail'])) {
                foreach ($post['id_so_detail'] as $i => $id_so_detail) {
                    $isi_per_box = max(1, (int)($post['isi_per_box'][$i] ?? 1));
                    if (isset($post['qty_box_input'][$i]) || isset($post['qty_pcs_input'][$i])) {
                        $qty_box_input = (float)($post['qty_box_input'][$i] ?? 0);
                        $qty_pcs_input = (float)($post['qty_pcs_input'][$i] ?? 0);
                        $qty = ($qty_box_input * $isi_per_box) + $qty_pcs_input;
                    } else {
                        $qty_input   = isset($post['qty_input'][$i])
                            ? (float)$post['qty_input'][$i]
                            : (float)($post['qty_faktur'][$i] ?? 0);
                        $qty_mode    = strtolower(trim($post['qty_mode'][$i] ?? 'pcs'));
                        $qty         = $qty_mode === 'box' ? ($qty_input * $isi_per_box) : $qty_input;
                    }
                    if ($qty > 0) {
                        $item_params[] = 'item[]=' . $id_so_detail;
                    }
                }
            }
            $query_str = '?tax_mode=' . rawurlencode($tax_mode);
            if (!empty($item_params)) {
                $query_str .= '&' . implode('&', $item_params);
            }
            redirect('sales_order/admin_sc/form_faktur/' . $id_so . $query_str);
            return;
        }

        if ($result) {
            $so_fresh = $this->M_SalesOrder->get_so($id_so);
            $auto_do = $this->_autoCreateDoFromFinishedFakturRoute($so_fresh ?: $so, $this->_getUsername());

            $id_trip_so = !empty($so_fresh['id_trip']) ? (int)$so_fresh['id_trip'] : (!empty($so['id_trip']) ? (int)$so['id_trip'] : 0);
            if ($id_trip_so > 0) {
                $this->load->model('M_DeliveryTrip');
                $this->M_DeliveryTrip->sync_trip_status($id_trip_so);
            }

            $detail_str = array_map(function($item) {
                return $item['nama_barang'] . ' | Qty: ' . $item['qty'] . ' pcs';
            }, $faktur_items);

            $this->M_ActivityLog->log(
                $so['no_so'] ?? '', $no_faktur, 'BUAT_FAKTUR',
                'Faktur Penjualan ' . $no_faktur . ' dibuat dari SO ' . $so['no_so'] . '. Item: ' . count($faktur_items),
                $this->_getUsername(),
                implode("\n", $detail_str)
            );

            $this->M_FakturLog->log(
                $so['no_so'] ?? '',
                $no_faktur,
                is_array($result) ? ($result['id_faktur'] ?? null) : null,
                'BUAT_FAKTUR',
                'Admin SC membuat Faktur Penjualan ' . $no_faktur . ' dari SO ' . ($so['no_so'] ?? '') . ' (' . count($faktur_items) . ' item).',
                $this->_getUsername(),
                implode("\n", $detail_str)
            );

            // Cek apakah SO sudah completed
            $auto_do_message = '';
            if (!empty($auto_do['kd_do'])) {
                $auto_do_message = ' DO <b>' . htmlspecialchars($auto_do['kd_do']) . '</b> otomatis dibuat berisi <b>'
                    . (int)$auto_do['total_faktur'] . '</b> faktur rute terkait.';
            }

            $journal_message = '';
            if (is_array($result) && !empty($result['journal']['sales_invoice']['nomor_jurnal'])) {
                $journal_message = ' Jurnal <b>' . htmlspecialchars($result['journal']['sales_invoice']['nomor_jurnal']) . '</b> otomatis dibuat.';
            } elseif ($is_konsinyasi) {
                $journal_message = ' <span class="badge badge-warning text-dark">Faktur Konsinyasi (Kode Awalan K &bull; Tidak Terjurnal)</span>';
            }

            if (($so_fresh['status'] ?? '') === 'completed') {
                $this->session->set_flashdata('success',
                    'Faktur <b>' . $no_faktur . '</b> berhasil dibuat. '
                    . 'Seluruh item pada SO <b>' . $so['no_so'] . '</b> sudah terpenuhi. Status SO: <b>Completed</b>.'
                    . $auto_do_message . $journal_message);
            } else {
                $this->session->set_flashdata('success',
                    'Faktur <b>' . $no_faktur . '</b> berhasil dibuat. SO masih memiliki barang yang belum terkirim.'
                    . $auto_do_message . $journal_message);
            }

            if ($this->_isAdminScOnlyUser()) {
                $redirect_rute = trim((string)(($so_fresh['kd_rute'] ?? '') ?: ($so_fresh['customer_kd_rute'] ?? '') ?: ($so['kd_rute'] ?? '') ?: ($so['customer_kd_rute'] ?? '')));
                redirect('sales_order/admin_sc' . ($redirect_rute !== '' ? '?rute=' . rawurlencode($redirect_rute) : ''));
            }
            redirect('sales_order/detail/' . $id_so);
        } else {
            $this->session->set_flashdata('error', 'Gagal menyimpan Faktur Penjualan.');
            redirect('sales_order/admin_sc/form_faktur/' . $id_so);
        }
    }

    // ================================================================
    // DETAIL FAKTUR
    // ================================================================
    public function detail_faktur($id_faktur)
    {
        $this->_ensureFakturPaymentInfoColumns();

        $faktur  = $this->M_SalesOrder->get_faktur($id_faktur);
        if (!$faktur) show_404();

        // Resolve numeric id_faktur (supports lookup by no_faktur string from buku besar drilldown)
        $numeric_id_faktur = $faktur['id_faktur'];

        $details = $this->M_SalesOrder->get_faktur_detail($numeric_id_faktur);
        $so      = $this->M_SalesOrder->get_so($faktur['id_so']);
        if (!$this->_canAccessSo($so)) {
            $this->_denySoAccess();
            return;
        }

        $child_fakturs = [];
        if (!empty($faktur['is_split_parent'])) {
            $child_fakturs = $this->db->query("
                SELECT DISTINCT p.* 
                FROM tbso_faktur_z_pecah p
                LEFT JOIN tbso_faktur_z_pecah_detail pd ON pd.id_pecah = p.id_pecah
                WHERE (pd.parent_id_faktur = ? OR (pd.id_pecah IS NULL AND p.parent_id_faktur = ?))
                  AND p.status != 'cancelled'
                ORDER BY p.id_pecah ASC
            ", [(int)$numeric_id_faktur, (int)$numeric_id_faktur])->result_array();
        }

        $parent_faktur = null;
        if (!empty($faktur['parent_id_faktur'])) {
            $parent_faktur = $this->db->get_where('tbso_faktur_penjualan', ['id_faktur' => $faktur['parent_id_faktur']])->row_array();
        }

        $has_remaining_split_qty = false;
        if (!empty($so['is_faktur_z']) && empty($faktur['parent_id_faktur']) && $this->_canSplitFakturZStatus($faktur)) {
            $child_details = $this->db->select('fd.id_so_detail, fd.kd_barang, fd.no_lot, fd.expired_date, SUM(fd.qty) as qty_allocated')
                ->from('tbso_faktur_z_pecah_detail fd')
                ->where('fd.parent_id_faktur', $numeric_id_faktur)
                ->group_by('fd.id_so_detail, fd.kd_barang, fd.no_lot, fd.expired_date')
                ->get()
                ->result_array();

            $allocated_map = [];
            foreach ($child_details as $cd) {
                $key = implode('|', [
                    $cd['id_so_detail'],
                    $cd['kd_barang'],
                    (string)$cd['no_lot'],
                    $cd['expired_date']
                ]);
                $allocated_map[$key] = (float)$cd['qty_allocated'];
            }

            $total_remaining = 0;
            foreach ($details as $d) {
                $key = implode('|', [
                    $d['id_so_detail'],
                    $d['kd_barang'],
                    (string)$d['no_lot'],
                    $d['expired_date']
                ]);
                $allocated = $allocated_map[$key] ?? 0.0;
                $total_remaining += max(0.0, (float)$d['qty'] - $allocated);
            }
            if ($total_remaining > 0.001) {
                $has_remaining_split_qty = true;
            }
        }

        $data['page_title']    = 'KARISMA - Faktur ' . $faktur['no_faktur'];
        $data['faktur']        = $faktur;
        $data['details']       = $details;
        $data['so']            = $so;
        $data['child_fakturs'] = $child_fakturs;
        $data['parent_faktur'] = $parent_faktur;
        $data['has_remaining_split_qty'] = $has_remaining_split_qty;
        $data['all_customers'] = (!empty($so['is_faktur_z'])) ? $this->M_SalesOrder->get_customer_induk_faktur_z() : $this->M_SalesOrder->get_customers();

        if ($this->input->get('print') == '1') {
            $this->load->model('M_pembayaran');
            $grandTotal = (float)($faktur['total_tagihan'] ?? ($faktur['total_setelah_pajak'] ?? 0));
            $data['terbilang'] = $this->M_pembayaran->terbilang($grandTotal);
            $this->load->view('content/sales/faktur_print_zahir.php', $data);
            return;
        }

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/faktur_detail.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    // ================================================================
    // PECAH FAKTUR Z — MODUL UTAMA LIST FAKTUR Z
    // ================================================================
    public function pecah_faktur()
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        // Tentukan tab aktif agar hanya memuat 1 jenis data per request (optimasi kecepatan)
        $active_tab = $this->input->get('tab', true) ?: 'belum_dipecah';
        if (!in_array($active_tab, ['belum_dipecah', 'sudah_dipecah', 'hasil_pecah'], true)) {
            $active_tab = 'belum_dipecah';
        }

        $filter = [
            'date1'         => $this->input->post('date1') ?: $this->input->get('date1', true),
            'date2'         => $this->input->post('date2') ?: $this->input->get('date2', true),
            'status_pecah'  => $this->input->post('status_pecah') ?: $this->input->get('status_pecah', true) ?: 'all',
            'status_faktur' => $this->input->post('status_faktur') ?: $this->input->get('status_faktur', true) ?: 'all',
            'search'        => $this->input->post('search') ?: $this->input->get('search', true),
            'bulan'         => $this->input->get('bulan', true),
        ];
        if (!in_array($filter['bulan'], ['10', '11'], true)) {
            $filter['bulan'] = '';
        }

        if ($this->_isRestrictedSalesUser()) {
            $filter['create_by'] = $this->_getUsername();
        }

        // Hitung statistik ringkasan secara ringan tanpa menarik seluruh baris detail
        $stat = $this->M_SalesOrder->get_faktur_z_stats($filter);

        $fakturs = [];
        $fakturs_h = [];
        $fakturs_belum_dipecah = [];
        $fakturs_sudah_dipecah = [];
        $kios_grouped = [];
        $kios_grouped_belum = [];

        if ($active_tab === 'hasil_pecah') {
            $fakturs_h = $this->M_SalesOrder->get_all_faktur_pecah_h($filter);
            $stat['turunan'] = count($fakturs_h);
        } else {
            $query_filter = $filter;
            $query_filter['status_pecah'] = $active_tab;
            $fakturs = $this->M_SalesOrder->get_faktur_z_list($query_filter);

            foreach ($fakturs as $f) {
                if ($f['tipe_faktur'] === 'belum_dipecah') {
                    $fakturs_belum_dipecah[] = $f;
                } else {
                    $fakturs_sudah_dipecah[] = $f;
                }

                // Penentuan nama kios
                $kios_name = !empty($f['nama_kios']) ? trim($f['nama_kios']) : (!empty($f['display_customer_name']) ? trim($f['display_customer_name']) : (!empty($f['customer_name']) ? trim($f['customer_name']) : 'Tanpa Kios'));
                if (!isset($kios_grouped[$kios_name])) {
                    $kios_grouped[$kios_name] = [
                        'nama_kios'          => $kios_name,
                        'kd_customer'        => $f['kd_customer'] ?? '-',
                        'nama_customer'      => $f['display_customer_name'] ?? $f['customer_name'] ?? '-',
                        'kd_rute'            => $f['customer_kd_rute'] ?? $f['so_kd_rute'] ?? '',
                        'total_faktur'       => 0,
                        'total_nilai'        => 0,
                        'total_qty'          => 0,
                        'total_barang'       => 0,
                        'belum_dipecah'      => 0,
                        'sudah_dipecah'      => 0,
                        'total_nilai_belum'  => 0,
                        'total_qty_belum'    => 0,
                        'total_barang_belum' => 0,
                        'fakturs'            => []
                    ];
                }

                $kios_grouped[$kios_name]['total_faktur']++;
                $kios_grouped[$kios_name]['total_nilai'] += (float)($f['grand_total'] ?? 0);
                $kios_grouped[$kios_name]['total_qty']   += (float)($f['total_qty'] ?? 0);
                $kios_grouped[$kios_name]['total_barang']+= (int)($f['total_barang'] ?? 0);
                if ($f['tipe_faktur'] === 'belum_dipecah') {
                    $kios_grouped[$kios_name]['belum_dipecah']++;
                    $kios_grouped[$kios_name]['total_nilai_belum']  += (float)($f['grand_total'] ?? 0);
                    $kios_grouped[$kios_name]['total_qty_belum']    += (float)($f['total_qty'] ?? 0);
                    $kios_grouped[$kios_name]['total_barang_belum'] += (int)($f['total_barang'] ?? 0);
                } else {
                    $kios_grouped[$kios_name]['sudah_dipecah']++;
                }
                $kios_grouped[$kios_name]['fakturs'][] = $f;
            }

            if ($active_tab === 'belum_dipecah') {
                foreach ($kios_grouped as $kn => $kg) {
                    if ($kg['belum_dipecah'] > 0) {
                        $kios_grouped_belum[$kn] = $kg;
                    }
                }
                ksort($kios_grouped_belum, SORT_NATURAL | SORT_FLAG_CASE);
            }
            ksort($kios_grouped, SORT_NATURAL | SORT_FLAG_CASE);
        }

        $data['page_title']            = 'KARISMA - Modul Pecah Faktur Z';
        $data['active_tab']            = $active_tab;
        $data['fakturs']               = $fakturs;
        $data['fakturs_belum_dipecah'] = $fakturs_belum_dipecah;
        $data['fakturs_sudah_dipecah'] = $fakturs_sudah_dipecah;
        $data['fakturs_h']             = $fakturs_h;
        $data['kios_grouped']          = $kios_grouped;
        $data['kios_grouped_belum']    = $kios_grouped_belum;
        $data['stat']                  = $stat;
        $data['filter']                = $filter;

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/pecah_faktur_list.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    /**
     * Mengunduh template Excel untuk import Faktur Z dari sistem eksternal.
     * Hanya menyertakan 1 sheet (Data Faktur Z) untuk memastikan proses unduh sangat cepat.
     */
    public function template_import_faktur_z()
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        $this->_loadPhpSpreadsheetForFakturZ();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Faktur Z');

        $headers = [
            'no_faktur_z', 'tanggal_faktur', 'kd_customer', 'salesman',
            'tanggal_jatuh_tempo', 'kd_barang', 'qty_box', 'qty_pcs', 'satuan',
            'isi_per_box', 'harga_satuan_z', 'diskon_persen', 'pajak_persen', 'no_lot',
            'expired_date', 'catatan'
        ];
        $sheet->fromArray($headers, null, 'A1');

        // Ambil 1 sampel customer dan 1 sampel barang untuk baris contoh
        $sampleCustomer = $this->db->select('kd_customer')->from('tb_customer')->order_by('kd_customer', 'ASC')->limit(1)->get()->row_array();
        $sampleVolumeSelect = $this->db->field_exists('kubikasi', 'tbpo_barang') ? 'kubikasi' : '0 AS kubikasi';
        $sampleItem = $this->db->select('kode_barang, satuan, isi, berat, ' . $sampleVolumeSelect, false)->from('tbpo_barang')
            ->where('is_active', 'T')->where('isi >', 1)->order_by('kode_barang', 'ASC')->limit(1)->get()->row_array();
        if (empty($sampleItem)) {
            $sampleItem = $this->db->select('kode_barang, satuan, isi, berat, ' . $sampleVolumeSelect, false)->from('tbpo_barang')
                ->where('is_active', 'T')->order_by('kode_barang', 'ASC')->limit(1)->get()->row_array();
        }
        $samplePackSize = max(1, (int)round((float)($sampleItem['isi'] ?? 1)));
        $sampleExtraPcs = $samplePackSize > 2 ? 2 : 0;
        $sheet->fromArray([
            'ZEXT' . date('dmy') . '001', date('Y-m-d'), $sampleCustomer['kd_customer'] ?? 'CUST001', 'Nama Sales',
            date('Y-m-d', strtotime('+30 days')), $sampleItem['kode_barang'] ?? 'BRG001', 1, (string)$sampleExtraPcs,
            $sampleItem['satuan'] ?? 'PCS', $samplePackSize,
            125000, 0, 11, 'LOT-001', date('Y-m-d', strtotime('+2 years')),
            'Import dari sistem eksternal'
        ], null, 'A2');

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '198754']
            ],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER]
        ];
        $sheet->getStyle('A1:P1')->applyFromArray($headerStyle);
        $sheet->freezePane('A2');

        // Gunakan lebar kolom tetap untuk performa instan tanpa kalkulasi font metrics (setAutoSize)
        $columnWidths = [
            'A' => 20, // no_faktur_z
            'B' => 15, // tanggal_faktur
            'C' => 16, // kd_customer
            'D' => 18, // salesman
            'E' => 20, // tanggal_jatuh_tempo
            'F' => 16, // kd_barang
            'G' => 12, // qty_box
            'H' => 12, // qty_pcs
            'I' => 12, // satuan
            'J' => 14, // isi_per_box
            'K' => 16, // harga_satuan_z
            'L' => 14, // diskon_persen
            'M' => 14, // pajak_persen
            'N' => 14, // no_lot
            'O' => 15, // expired_date
            'P' => 30  // catatan
        ];
        foreach ($columnWidths as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        // Terapkan format hanya pada baris sampel contoh (A2:P2)
        $sheet->getStyle('B2')->getNumberFormat()->setFormatCode('yyyy-mm-dd');
        $sheet->getStyle('E2')->getNumberFormat()->setFormatCode('yyyy-mm-dd');
        $sheet->getStyle('O2')->getNumberFormat()->setFormatCode('yyyy-mm-dd');
        $sheet->getStyle('K2:M2')->getNumberFormat()->setFormatCode('#,##0.00');

        $spreadsheet->setActiveSheetIndex(0);
        $filename = 'template_import_faktur_z_' . date('Ymd') . '.xlsx';
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save('php://output');
        exit;
    }

    /**
     * Mengimpor Faktur Z eksternal sebagai sumber khusus pemecahan Faktur H.
     * Data tidak menjalankan proses stok maupun jurnal.
     */
    public function import_faktur_z()
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }
        if (strtoupper((string)$this->input->method()) !== 'POST') {
            show_error('Metode permintaan tidak diizinkan.', 405);
            return;
        }

        $file = $_FILES['file_faktur_z'] ?? null;
        if (!$file || (int)$file['error'] !== UPLOAD_ERR_OK) {
            $this->session->set_flashdata('error', 'File Excel Faktur Z belum dipilih atau gagal diunggah.');
            redirect('sales_order/pecah_faktur');
            return;
        }

        $extension = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, ['xlsx', 'xls'], true) || (int)$file['size'] > (5 * 1024 * 1024)) {
            $this->session->set_flashdata('error', 'File harus berformat .xlsx/.xls dan berukuran maksimal 5 MB.');
            redirect('sales_order/pecah_faktur');
            return;
        }

        try {
            $this->_loadPhpSpreadsheetForFakturZ();
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($file['tmp_name']);
            $reader->setReadDataOnly(true);
            $reader->setReadEmptyCells(false);

            // Optimasi: Hanya muat sheet 'Data Faktur Z' agar menghemat memori dan waktu eksekusi
            $worksheetNames = $reader->listWorksheetNames($file['tmp_name']);
            if (in_array('Data Faktur Z', $worksheetNames, true)) {
                $reader->setLoadSheetsOnly(['Data Faktur Z']);
            } elseif (!empty($worksheetNames)) {
                $reader->setLoadSheetsOnly([$worksheetNames[0]]);
            }

            $spreadsheet = $reader->load($file['tmp_name']);
            $sheet = $spreadsheet->getSheetByName('Data Faktur Z') ?: $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, false, false, false);

            // Lepas referensi spreadsheet untuk menghemat memori
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet, $sheet, $reader);

            if (count($rows) < 2) {
                throw new \RuntimeException('Sheet Data Faktur Z tidak memiliki data.');
            }
            if (count($rows) > 5001) {
                throw new \RuntimeException('Jumlah data melebihi batas 5.000 baris.');
            }

            $importFields = [
                'no_faktur_z', 'tanggal_faktur', 'kd_customer', 'salesman',
                'tanggal_jatuh_tempo', 'kd_barang', 'qty_box', 'qty_pcs', 'satuan',
                'isi_per_box', 'harga_satuan_z', 'diskon_persen', 'pajak_persen', 'no_lot',
                'expired_date', 'catatan',
                'gudang_id', 'cara_pembayaran', 'berat_gram', 'kubikasi_m3'
            ];
            $requiredHeaders = [
                'no_faktur_z', 'tanggal_faktur', 'kd_customer', 'kd_barang',
                'qty_box', 'qty_pcs', 'isi_per_box', 'harga_satuan_z'
            ];
            $headerAliases = [
                'nomor_faktur_z' => 'no_faktur_z',
                'kode_kios' => 'kd_customer',
                'kode_customer' => 'kd_customer',
                'kode_barang' => 'kd_barang',
                'jumlah_box' => 'qty_box',
                'jumlah_pcs' => 'qty_pcs',
                'harga_satuan' => 'harga_satuan_z',
                'diskon' => 'diskon_persen',
                'pajak' => 'pajak_persen',
                'nomor_lot' => 'no_lot',
                'kedaluwarsa' => 'expired_date',
                'jatuh_tempo' => 'tanggal_jatuh_tempo'
            ];
            $headerMap = [];
            foreach (($rows[0] ?? []) as $index => $header) {
                $normalized = strtolower(trim((string)$header));
                $normalized = preg_replace('/[^a-z0-9]+/', '_', $normalized);
                $normalized = trim($normalized, '_');
                $normalized = $headerAliases[$normalized] ?? $normalized;
                $headerMap[$normalized] = $index;
            }
            $missingHeaders = array_values(array_diff($requiredHeaders, array_keys($headerMap)));
            if (!empty($missingHeaders)) {
                throw new \RuntimeException(
                    'Kolom template tidak lengkap: ' . implode(', ', $missingHeaders) .
                    '. Silakan unduh dan gunakan template Faktur Z terbaru.'
                );
            }

            $rawData = [];
            $customerCodes = [];
            $itemCodes = [];
            $defaultWarehouse = trim((string)($this->_getCurrentUser()['wilayah'] ?? '')) ?: 'EXTERNAL';
            foreach (array_slice($rows, 1, null, true) as $rowIndex => $row) {
                $hasValue = false;
                foreach ($row as $cell) {
                    if (trim((string)$cell) !== '') {
                        $hasValue = true;
                        break;
                    }
                }
                if (!$hasValue) {
                    continue;
                }

                $line = $rowIndex + 1;
                foreach ($row as $cell) {
                    if (is_string($cell) && strpos(ltrim($cell), '=') === 0) {
                        throw new \RuntimeException('Baris ' . $line . ': formula Excel tidak diizinkan pada file import.');
                    }
                }
                $data = [];
                foreach ($importFields as $field) {
                    $data[$field] = isset($headerMap[$field]) ? ($row[$headerMap[$field]] ?? null) : null;
                }
                $data['_line'] = $line;
                $data['no_faktur_z'] = strtoupper(trim((string)$data['no_faktur_z']));
                $data['kd_customer'] = strtoupper(trim((string)$data['kd_customer']));
                $data['kd_barang'] = strtoupper(trim((string)$data['kd_barang']));
                $data['gudang_id'] = trim((string)$data['gudang_id']);
                if ($data['gudang_id'] === '') {
                    $data['gudang_id'] = $defaultWarehouse;
                }

                if ($data['no_faktur_z'] === '' || $data['kd_customer'] === '' || $data['kd_barang'] === '') {
                    throw new \RuntimeException('Baris ' . $line . ': no_faktur_z, kd_customer, dan kd_barang wajib diisi.');
                }
                if (strlen($data['no_faktur_z']) > 30 || strpos($data['no_faktur_z'], 'Z') !== 0) {
                    throw new \RuntimeException('Baris ' . $line . ': nomor Faktur Z wajib diawali Z dan maksimal 30 karakter.');
                }
                if (strlen($data['gudang_id']) > 30 || strlen(trim((string)$data['salesman'])) > 100 ||
                    strlen(trim((string)$data['satuan'])) > 20 || strlen(trim((string)$data['no_lot'])) > 50) {
                    throw new \RuntimeException('Baris ' . $line . ': panjang gudang, salesman, satuan, atau nomor lot melebihi batas database.');
                }

                $data['tanggal_faktur'] = $this->_parseExcelDateFakturZ($data['tanggal_faktur'], 'tanggal_faktur', $line, false);
                $data['tanggal_jatuh_tempo'] = $this->_parseExcelDateFakturZ($data['tanggal_jatuh_tempo'], 'tanggal_jatuh_tempo', $line, true);
                $data['expired_date'] = $this->_parseExcelDateFakturZ($data['expired_date'], 'expired_date', $line, true);
                $data['isi_per_box'] = (int)round($this->_parse_number_input($data['isi_per_box']));
                $data['qty_box'] = $this->_parse_number_input($data['qty_box']);
                $data['qty_pcs'] = $this->_parse_number_input($data['qty_pcs']);
                if ($data['isi_per_box'] <= 0) {
                    throw new \RuntimeException('Baris ' . $line . ': isi_per_box wajib lebih dari 0 untuk format qty_box/qty_pcs.');
                }
                if ($data['qty_box'] < 0 || floor($data['qty_box']) != $data['qty_box'] || $data['qty_pcs'] < 0) {
                    throw new \RuntimeException('Baris ' . $line . ': qty_box harus bilangan bulat dan kuantitas tidak boleh negatif.');
                }
                if ($data['qty_pcs'] >= $data['isi_per_box']) {
                    throw new \RuntimeException('Baris ' . $line . ': qty_pcs harus lebih kecil dari isi_per_box. Tambahkan ke qty_box bila sudah satu box.');
                }
                $data['qty'] = ($data['qty_box'] * $data['isi_per_box']) + $data['qty_pcs'];
                $data['harga_satuan_z'] = $this->_parse_number_input($data['harga_satuan_z']);
                $data['diskon_persen'] = $this->_parse_number_input($data['diskon_persen']);
                $data['pajak_persen'] = $this->_parse_number_input($data['pajak_persen']);
                $data['berat_gram'] = $this->_parse_number_input($data['berat_gram']);
                $data['kubikasi_m3'] = $this->_parse_number_input($data['kubikasi_m3']);
                if ($data['qty'] <= 0 || $data['harga_satuan_z'] < 0) {
                    throw new \RuntimeException('Baris ' . $line . ': total kuantitas harus lebih dari 0 dan harga tidak boleh negatif.');
                }
                if ($data['diskon_persen'] < 0 || $data['diskon_persen'] > 100 || $data['pajak_persen'] < 0 || $data['pajak_persen'] > 100) {
                    throw new \RuntimeException('Baris ' . $line . ': diskon dan pajak harus berada pada rentang 0 sampai 100.');
                }

                $rawData[] = $data;
                $customerCodes[$data['kd_customer']] = true;
                $itemCodes[$data['kd_barang']] = true;
            }
            if (empty($rawData)) {
                throw new \RuntimeException('Tidak ada baris data yang dapat diimpor.');
            }

            $customers = $this->db->select('kd_customer, nama_customer, nama_kios, kd_rute')
                ->from('tb_customer')->where_in('kd_customer', array_keys($customerCodes))->get()->result_array();
            $customerMap = [];
            foreach ($customers as $customer) {
                $customerMap[strtoupper($customer['kd_customer'])] = $customer;
            }
            $itemVolumeSelect = $this->db->field_exists('kubikasi', 'tbpo_barang') ? 'kubikasi' : '0 AS kubikasi';
            $items = $this->db->select('kode_barang, nama_barang, satuan, isi, berat, kode_akun_penjualan, ' . $itemVolumeSelect, false)
                ->from('tbpo_barang')->where_in('kode_barang', array_keys($itemCodes))->where('is_active', 'T')->get()->result_array();
            $itemMap = [];
            foreach ($items as $item) {
                $itemMap[strtoupper($item['kode_barang'])] = $item;
            }

            $invoiceGroups = [];
            foreach ($rawData as $data) {
                $line = $data['_line'];
                if (!isset($customerMap[$data['kd_customer']])) {
                    throw new \RuntimeException('Baris ' . $line . ': customer ' . $data['kd_customer'] . ' tidak ditemukan.');
                }
                if (!isset($itemMap[$data['kd_barang']])) {
                    throw new \RuntimeException('Baris ' . $line . ': barang aktif ' . $data['kd_barang'] . ' tidak ditemukan.');
                }

                $number = $data['no_faktur_z'];
                $paymentMethod = strtolower(trim((string)($data['cara_pembayaran'] ?? '')));
                if ($paymentMethod === '') {
                    if (!empty($data['tanggal_jatuh_tempo']) && !empty($data['tanggal_faktur']) && $data['tanggal_jatuh_tempo'] > $data['tanggal_faktur']) {
                        $paymentMethod = 'tempo';
                    } else {
                        $paymentMethod = 'cash';
                    }
                }
                if (strlen($paymentMethod) > 20) {
                    throw new \RuntimeException('Baris ' . $line . ': cara_pembayaran maksimal 20 karakter.');
                }
                $headerSignature = implode('|', [
                    $data['tanggal_faktur'], $data['kd_customer'], $data['gudang_id'],
                    trim((string)$data['salesman']), $paymentMethod, $data['tanggal_jatuh_tempo'] ?: ''
                ]);
                if (isset($invoiceGroups[$number]) && $invoiceGroups[$number]['signature'] !== $headerSignature) {
                    throw new \RuntimeException('Baris ' . $line . ': data header untuk faktur ' . $number . ' tidak konsisten.');
                }
                if (!isset($invoiceGroups[$number])) {
                    $invoiceGroups[$number] = [
                        'signature' => $headerSignature,
                        'header' => $data,
                        'items' => []
                    ];
                }
                $invoiceGroups[$number]['items'][] = $data;
            }

            $invoiceNumbers = array_keys($invoiceGroups);
            $duplicateInvoices = $this->db->select('no_faktur')->from('tbso_faktur_penjualan')
                ->where_in('no_faktur', $invoiceNumbers)->get()->result_array();
            $duplicateSalesOrders = $this->db->select('no_faktur')->from('tbso_sales_order')
                ->where_in('no_faktur', $invoiceNumbers)->get()->result_array();
            $duplicateInvoices = array_merge($duplicateInvoices, $duplicateSalesOrders);
            if (!empty($duplicateInvoices)) {
                $numbers = array_values(array_unique(array_column($duplicateInvoices, 'no_faktur')));
                throw new \RuntimeException('Nomor faktur sudah ada: ' . implode(', ', $numbers) . '.');
            }

            $username = $this->_getUsername();
            $now = date('Y-m-d H:i:s');
            $totalItems = 0;
            $this->db->trans_begin();

            $hasSoSourceInSo = $this->db->field_exists('so_source', 'tbso_sales_order');
            $hasSoSourceInFaktur = $this->db->field_exists('so_source', 'tbso_faktur_penjualan');

            foreach ($invoiceGroups as $invoiceNumber => $group) {
                $header = $group['header'];
                $customer = $customerMap[$header['kd_customer']];
                $noSo = 'IMPZ/' . date('ymdHis') . '/' . strtoupper(substr(md5($invoiceNumber), 0, 5));
                $totalTonase = 0.0;
                $totalVolume = 0.0;
                foreach ($group['items'] as $row) {
                    $masterItem = $itemMap[$row['kd_barang']];
                    $weight = $row['berat_gram'] > 0 ? $row['berat_gram'] : (float)$masterItem['berat'];
                    $volume = $row['kubikasi_m3'] > 0 ? $row['kubikasi_m3'] : (float)$masterItem['kubikasi'];
                    $totalTonase += ($row['qty'] * $weight) / 1000000;
                    $totalVolume += $row['qty'] * $volume;
                }

                $tempoDays = 0;
                if (!empty($header['tanggal_faktur']) && !empty($header['tanggal_jatuh_tempo'])) {
                    $tFaktur = strtotime($header['tanggal_faktur']);
                    $tTempo = strtotime($header['tanggal_jatuh_tempo']);
                    if ($tTempo > $tFaktur) {
                        $tempoDays = (int)round(($tTempo - $tFaktur) / 86400);
                    }
                }
                $paymentMethod = strtolower(trim((string)($header['cara_pembayaran'] ?? '')));
                if ($paymentMethod === '') {
                    $paymentMethod = $tempoDays > 0 ? 'tempo' : 'cash';
                }

                $soData = [
                    'no_so' => $noSo,
                    'no_faktur' => $invoiceNumber,
                    'tanggal_transaksi' => $header['tanggal_faktur'],
                    'kd_customer' => $header['kd_customer'],
                    'kd_rute' => $customer['kd_rute'] ?? null,
                    'customer_name' => $customer['nama_customer'],
                    'gudang_id' => $header['gudang_id'],
                    'jumlah_item' => count($group['items']),
                    'total_tonase' => round($totalTonase, 3),
                    'total_kubikasi' => round($totalVolume, 5),
                    'status' => 'completed',
                    'catatan' => '[IMPORT FAKTUR Z EKSTERNAL] ' . trim((string)$header['catatan']),
                    'cara_pembayaran' => $paymentMethod,
                    'is_faktur_z' => 1,
                    'create_by' => $username,
                    'create_at' => $now,
                    'approve_by' => $username
                ];
                if ($hasSoSourceInSo) {
                    $soData['so_source'] = 'EXTERNAL_Z';
                }
                $this->db->insert('tbso_sales_order', $soData);
                $idSo = (int)$this->db->insert_id();

                $invoiceData = [
                    'no_faktur' => $invoiceNumber,
                    'id_so' => $idSo,
                    'no_so' => $noSo,
                    'kd_customer' => $header['kd_customer'],
                    'customer_name' => $customer['nama_customer'],
                    'gudang_id' => $header['gudang_id'],
                    'tanggal_faktur' => $header['tanggal_faktur'],
                    'tanggal_jatuh_tempo' => $header['tanggal_jatuh_tempo'] ?: $header['tanggal_faktur'],
                    'salesman' => trim((string)$header['salesman']),
                    'cara_pembayaran' => $paymentMethod,
                    'tempo' => $tempoDays,
                    'jtempo' => $tempoDays,
                    'total_tonase' => round($totalTonase, 3),
                    'total_kubikasi' => round($totalVolume, 5),
                    'catatan' => '[IMPORT FAKTUR Z EKSTERNAL] ' . trim((string)$header['catatan']),
                    'status' => 'selesai',
                    'create_by' => $username,
                    'create_at' => $now
                ];
                if ($hasSoSourceInFaktur) {
                    $invoiceData['so_source'] = 'EXTERNAL_Z';
                }
                $this->db->insert('tbso_faktur_penjualan', $invoiceData);
                $idInvoice = (int)$this->db->insert_id();

                foreach ($group['items'] as $row) {
                    $masterItem = $itemMap[$row['kd_barang']];
                    $packSize = $row['isi_per_box'] > 0 ? $row['isi_per_box'] : max(1, (int)round((float)$masterItem['isi']));
                    $unit = trim((string)$row['satuan']) ?: ((string)$masterItem['satuan'] ?: 'PCS');
                    $expiry = $row['expired_date'] ?: '2099-12-31';
                    $weight = $row['berat_gram'] > 0 ? $row['berat_gram'] : (float)$masterItem['berat'];
                    $volume = $row['kubikasi_m3'] > 0 ? $row['kubikasi_m3'] : (float)$masterItem['kubikasi'];
                    $qtyBox = floor($row['qty'] / $packSize);
                    $qtyUnit = fmod($row['qty'], $packSize);
                    $beforeDiscount = round($row['qty'] * $row['harga_satuan_z'], 2);
                    $afterDiscount = round($beforeDiscount * (1 - ($row['diskon_persen'] / 100)), 2);
                    // Harga satuan KARISMA ERP sudah termasuk PPN.
                    // Nilai pajak hanya diekstrak saat tampilan/jurnal dan tidak ditambahkan lagi.
                    $totalPrice = $afterDiscount;

                    $soDetail = [
                        'id_so' => $idSo, 'no_so' => $noSo, 'no_faktur' => $invoiceNumber,
                        'produk_id' => $masterItem['kode_barang'], 'kd_barang' => $masterItem['kode_barang'],
                        'nama_barang' => $masterItem['nama_barang'], 'qty' => $row['qty'],
                        'qty_box' => $qtyBox, 'qty_satuan' => $qtyUnit, 'isi_per_box' => $packSize,
                        'satuan' => $unit, 'expired_date' => $expiry, 'no_lot' => trim((string)$row['no_lot']),
                        'pajak' => $row['pajak_persen'], 'disc' => $row['diskon_persen'],
                        'subtotal_before_disc' => $beforeDiscount, 'subtotal_after_disc' => $afterDiscount,
                        'hrg_satuan' => $row['harga_satuan_z'], 'hrg_pokok' => 0, 'total_harga' => $totalPrice,
                        'berat_gram' => $weight, 'kubikasi_m3' => $volume,
                        'kode_akun' => $masterItem['kode_akun_penjualan'], 'create_at' => $now,
                        'create_by' => $username, 'qty_siap_faktur' => 0, 'qty_delivered' => 0
                    ];
                    $this->db->insert('tbso_sales_order_detail', $soDetail);
                    $idSoDetail = (int)$this->db->insert_id();

                    $this->db->insert('tbso_faktur_detail', [
                        'id_faktur' => $idInvoice, 'no_faktur' => $invoiceNumber,
                        'id_so' => $idSo, 'id_so_detail' => $idSoDetail,
                        'kd_barang' => $masterItem['kode_barang'], 'nama_barang' => $masterItem['nama_barang'],
                        'no_lot' => trim((string)$row['no_lot']), 'expired_date' => $expiry,
                        'qty' => $row['qty'], 'qty_box' => $qtyBox, 'qty_satuan' => $qtyUnit,
                        'isi_per_box' => $packSize, 'satuan' => $unit, 'hrg_satuan' => $row['harga_satuan_z'],
                        'hrg_pokok' => 0, 'disc' => $row['diskon_persen'], 'pajak' => $row['pajak_persen'],
                        'subtotal_before_disc' => $beforeDiscount, 'subtotal_after_disc' => $afterDiscount,
                        'total_harga' => $totalPrice, 'berat_gram' => $weight, 'kubikasi_m3' => $volume,
                        'gudang_id' => $header['gudang_id'], 'create_by' => $username, 'create_at' => $now
                    ]);
                    $totalItems++;
                }

                $this->M_ActivityLog->log(
                    $noSo,
                    $invoiceNumber,
                    'IMPORT_FAKTUR_Z',
                    'Faktur Z eksternal ' . $invoiceNumber . ' diimpor untuk proses pemecahan.',
                    $username,
                    count($group['items']) . ' baris barang; tanpa mutasi stok dan jurnal.'
                );
            }

            if (!$this->db->trans_status()) {
                throw new \RuntimeException('Database menolak sebagian data import.');
            }
            $this->db->trans_commit();
            $this->session->set_flashdata('success', 'Berhasil mengimpor <b>' . count($invoiceGroups) . ' Faktur Z</b> dengan <b>' . $totalItems . ' baris barang</b>. Data siap dipecah menjadi Faktur H.');
        } catch (\Throwable $e) {
            if (method_exists($this->db, 'trans_rollback')) {
                $this->db->trans_rollback();
            }
            log_message('error', 'Import Faktur Z gagal: ' . $e->getMessage());
            $this->session->set_flashdata('error', 'Import Faktur Z gagal: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
        }

        redirect('sales_order/pecah_faktur');
    }

    /**
     * Mengunduh template Excel untuk import data Master Barang (tbpo_barang).
     * Hanya menyertakan 1 sheet (Data Master Barang) agar proses unduh cepat dan ringan.
     */
    public function template_import_master_barang()
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        $this->_loadPhpSpreadsheetForFakturZ();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Master Barang');

        $headers = [
            'kode_barang',
            'nama_barang',
            'satuan',
            'isi_per_box',
            'kemasan',
            'berat_gram',
            'kubikasi_m3',
            'panjang',
            'lebar',
            'tinggi',
            'kd_suplier',
            'merk_barang',
            'kelompok_dagang',
            'kelompok_barang',
            'kategori_barang',
            'bahan_aktif',
            'produk_fokus',
            'stock_minimum',
            'is_lot',
            'is_active',
        ];
        $sheet->fromArray($headers, null, 'A1');

        // Ambil 1 sampel barang aktif untuk baris contoh
        $sampleVolumeSelect = $this->db->field_exists('kubikasi', 'tbpo_barang') ? 'kubikasi' : '0 AS kubikasi';
        $sampleItem = $this->db->select(
            'kode_barang, nama_barang, satuan, isi, kemasan, berat, ' . $sampleVolumeSelect .
            ', panjang, lebar, tinggi, kd_suplier, merk_barang, kelompok_dagang, kelompok_barang, kategori_barang, bhn_aktif, produk_fokus, stock_minimum, is_lot, is_active',
            false
        )->from('tbpo_barang')->where('is_active', 'T')->order_by('kode_barang', 'ASC')->limit(1)->get()->row_array();

        $sheet->fromArray([
            $sampleItem['kode_barang'] ?? 'BRG001',
            $sampleItem['nama_barang'] ?? 'Contoh Barang 10 X 1 ltr',
            $sampleItem['satuan'] ?? 'Btl',
            (float)($sampleItem['isi'] ?? 10),
            (float)($sampleItem['kemasan'] ?? 1000),
            (float)($sampleItem['berat'] ?? 1000),
            (float)($sampleItem['kubikasi'] ?? 0.001),
            (int)($sampleItem['panjang'] ?? 10),
            (int)($sampleItem['lebar'] ?? 1),
            (int)($sampleItem['tinggi'] ?? 1),
            $sampleItem['kd_suplier'] ?? 'EXCEL01',
            $sampleItem['merk_barang'] ?? 'Contoh Merk',
            $sampleItem['kelompok_dagang'] ?? '4',
            $sampleItem['kelompok_barang'] ?? 'Obat',
            $sampleItem['kategori_barang'] ?? 'Insektisida',
            $sampleItem['bhn_aktif'] ?? '-',
            $sampleItem['produk_fokus'] ?? '-',
            (int)($sampleItem['stock_minimum'] ?? 0),
            $sampleItem['is_lot'] ?? 'T',
            $sampleItem['is_active'] ?? 'T',
        ], null, 'A2');

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '0D6EFD'],
            ],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
        ];
        $sheet->getStyle('A1:T1')->applyFromArray($headerStyle);
        $sheet->freezePane('A2');

        // Lebar kolom tetap agar performa unduh instan
        $columnWidths = [
            'A' => 16, // kode_barang
            'B' => 34, // nama_barang
            'C' => 12, // satuan
            'D' => 14, // isi_per_box
            'E' => 12, // kemasan
            'F' => 14, // berat_gram
            'G' => 14, // kubikasi_m3
            'H' => 10, // panjang
            'I' => 10, // lebar
            'J' => 10, // tinggi
            'K' => 14, // kd_suplier
            'L' => 20, // merk_barang
            'M' => 16, // kelompok_dagang
            'N' => 18, // kelompok_barang
            'O' => 18, // kategori_barang
            'P' => 22, // bahan_aktif
            'Q' => 14, // produk_fokus
            'R' => 14, // stock_minimum
            'S' => 10, // is_lot
            'T' => 10, // is_active
        ];
        foreach ($columnWidths as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        $spreadsheet->setActiveSheetIndex(0);
        $filename = 'template_import_master_barang_' . date('Ymd') . '.xlsx';
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save('php://output');
        exit;
    }

    /**
     * Mengimpor data Master Barang (tbpo_barang) dari file Excel (.xlsx, .xls) atau CSV (.csv).
     * Mendukung tambah barang baru maupun pembaruan data barang yang sudah terdaftar berdasarkan kode_barang.
     */
    public function import_master_barang()
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '512M');

        $isAjax = $this->input->is_ajax_request() || (string)$this->input->post('ajax') === '1';

        if (!$this->session->userdata('logged_in')) {
            if ($isAjax) {
                while (ob_get_level() > 0) {
                    @ob_end_clean();
                }
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['status' => false, 'message' => 'Sesi login telah berakhir. Silakan login kembali.']);
                exit;
            }
            redirect('Auth');
            return;
        }
        if (strtoupper((string)$this->input->method()) !== 'POST') {
            show_error('Metode permintaan tidak diizinkan.', 405);
            return;
        }

        $redirectTo = trim((string)$this->input->post('redirect_to', true));
        if (!in_array($redirectTo, ['sales_order/pecah_faktur', 'master_barang'], true)) {
            $redirectTo = 'sales_order/pecah_faktur';
        }

        $respondImport = function ($success, $htmlMessage, $plainMessage, array $extra = []) use ($redirectTo, $isAjax) {
            $this->session->set_flashdata($success ? 'success' : 'error', $htmlMessage);
            while (ob_get_level() > 0) {
                @ob_end_clean();
            }
            if ($isAjax) {
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(array_merge([
                    'status' => (bool)$success,
                    'message' => $plainMessage,
                    'html_message' => $htmlMessage,
                    'redirect_url' => base_url($redirectTo),
                ], $extra));
                exit;
            }
            redirect($redirectTo);
            exit;
        };

        $file = $_FILES['file_master_barang'] ?? null;
        if (!$file || (int)$file['error'] !== UPLOAD_ERR_OK) {
            $msg = 'File Excel/CSV Master Barang belum dipilih atau gagal diunggah.';
            $respondImport(false, $msg, $msg);
            return;
        }

        $extension = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, ['xlsx', 'xls', 'csv'], true) || (int)$file['size'] > (10 * 1024 * 1024)) {
            $msg = 'File harus berformat .xlsx, .xls, atau .csv dan berukuran maksimal 10 MB.';
            $respondImport(false, $msg, $msg);
            return;
        }

        $prevErrorReporting = error_reporting();
        $prevDbDebug = $this->db->db_debug ?? true;
        $prevSaveQueries = $this->db->save_queries ?? true;

        try {
            error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED & ~E_WARNING & ~E_USER_NOTICE & ~E_USER_DEPRECATED);
            ob_start();

            $rows = [];
            if ($extension === 'csv') {
                $fp = @fopen($file['tmp_name'], 'r');
                if (!$fp) {
                    throw new \RuntimeException('Gagal membuka file CSV yang diunggah.');
                }
                $firstLine = (string)fgets($fp);
                rewind($fp);
                $commaCount = substr_count($firstLine, ',');
                $semiCount = substr_count($firstLine, ';');
                $tabCount = substr_count($firstLine, "\t");
                $delimiter = ',';
                if ($semiCount > $commaCount && $semiCount >= $tabCount) {
                    $delimiter = ';';
                } elseif ($tabCount > $commaCount && $tabCount > $semiCount) {
                    $delimiter = "\t";
                }
                while (($csvRow = fgetcsv($fp, 0, $delimiter)) !== false) {
                    $rows[] = $csvRow;
                }
                fclose($fp);
            } else {
                $this->_loadPhpSpreadsheetForFakturZ();
                $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($file['tmp_name']);
                if (method_exists($reader, 'setReadDataOnly')) {
                    $reader->setReadDataOnly(true);
                }
                if (method_exists($reader, 'setReadEmptyCells')) {
                    $reader->setReadEmptyCells(false);
                }

                if (method_exists($reader, 'listWorksheetNames')) {
                    $worksheetNames = $reader->listWorksheetNames($file['tmp_name']);
                    if (in_array('Data Master Barang', $worksheetNames, true)) {
                        $reader->setLoadSheetsOnly(['Data Master Barang']);
                    } elseif (!empty($worksheetNames)) {
                        $reader->setLoadSheetsOnly([$worksheetNames[0]]);
                    }
                }

                $spreadsheet = $reader->load($file['tmp_name']);
                $sheet = $spreadsheet->getSheetByName('Data Master Barang') ?: $spreadsheet->getActiveSheet();
                $rows = $sheet->toArray(null, false, false, false);

                $spreadsheet->disconnectWorksheets();
                unset($spreadsheet, $sheet, $reader);
            }

            @ob_end_clean();
            error_reporting($prevErrorReporting);

            if (count($rows) < 2) {
                throw new \RuntimeException('File Master Barang tidak memiliki baris data.');
            }
            if (count($rows) > 50001) {
                throw new \RuntimeException('Jumlah data melebihi batas 50.000 baris.');
            }

            $headerAliases = [
                'kd_barang' => 'kode_barang',
                'kode' => 'kode_barang',
                'kode_item' => 'kode_barang',
                'nama' => 'nama_barang',
                'deskripsi' => 'nama_barang',
                'nama_item' => 'nama_barang',
                'satuan_dasar' => 'satuan',
                'unit' => 'satuan',
                'isi' => 'isi_per_box',
                'isi_box' => 'isi_per_box',
                'berat' => 'berat_gram',
                'tonase' => 'berat_gram',
                'kubikasi' => 'kubikasi_m3',
                'volume' => 'kubikasi_m3',
                'p' => 'panjang',
                'l' => 'lebar',
                't' => 'tinggi',
                'kode_supplier' => 'kd_suplier',
                'kd_supplier' => 'kd_suplier',
                'kodesup' => 'kd_suplier',
                'suplier' => 'kd_suplier',
                'merk' => 'merk_barang',
                'merkbarang' => 'merk_barang',
                'group1' => 'kelompok_barang',
                'group2' => 'kategori_barang',
                'kategori' => 'kategori_barang',
                'group3' => 'grup',
                'bhn_aktif' => 'bahan_aktif',
                'fokus' => 'produk_fokus',
                'classification' => 'kelompok_dagang',
                'stok_minimal' => 'stock_minimum',
                'stok_minimum' => 'stock_minimum',
                'stock_minimal' => 'stock_minimum',
                'qty_min' => 'stock_minimum',
                'pakai_lot' => 'is_lot',
                'lot' => 'is_lot',
                'aktif' => 'is_active',
                'status_aktif' => 'is_active',
                'status' => 'is_active',
                'kodesales' => 'kode_akun_penjualan',
                'kodeinventori' => 'kode_akun_persediaan',
                'kodehargapokok' => 'kode_akun_harga_pokok',
                'koderetur' => 'kode_akun_retur_penjualan',
                'kodepengirimanbeli' => 'kode_akun_pengiriman_beli',
                'kodepengirimanjual' => 'kode_akun_pengiriman_jual',
            ];

            $headerMap = [];
            foreach (($rows[0] ?? []) as $index => $header) {
                $cleanHeader = preg_replace('/^\xEF\xBB\xBF/', '', (string)$header);
                $normalized = strtolower(trim($cleanHeader));
                $normalized = preg_replace('/[^a-z0-9]+/', '_', $normalized);
                $normalized = trim($normalized, '_');
                $normalized = $headerAliases[$normalized] ?? $normalized;
                if ($normalized !== '' && !isset($headerMap[$normalized])) {
                    $headerMap[$normalized] = $index;
                }
            }

            $requiredHeaders = ['kode_barang', 'nama_barang'];
            $missingHeaders = array_values(array_diff($requiredHeaders, array_keys($headerMap)));
            if (!empty($missingHeaders)) {
                throw new \RuntimeException(
                    'Kolom wajib tidak ditemukan pada header: ' . implode(', ', $missingHeaders) .
                    '. Silakan gunakan template Import Master Barang.'
                );
            }

            $importFields = [
                'kode_barang', 'nama_barang', 'satuan', 'isi_per_box', 'kemasan',
                'berat_gram', 'kubikasi_m3', 'panjang', 'lebar', 'tinggi',
                'kd_suplier', 'merk_barang', 'kelompok_dagang', 'kelompok_barang',
                'kategori_barang', 'bahan_aktif', 'produk_fokus', 'stock_minimum',
                'is_lot', 'is_active', 'produsen', 'spesifikasi_merk', 'golongan',
                'kelompok', 'komposisi', 'grup',
                'kode_akun_harga_pokok', 'kode_akun_penjualan', 'kode_akun_persediaan',
                'kode_akun_pengiriman_beli', 'kode_akun_pengiriman_jual', 'kode_akun_retur_penjualan'
            ];

            $varcharMaxLengths = [
                'kode_barang' => 25,
                'kd_suplier' => 25,
                'satuan' => 50,
                'produsen' => 150,
                'spesifikasi_merk' => 255,
                'golongan' => 100,
                'kelompok' => 100,
                'grup' => 100,
                'kode_akun_harga_pokok' => 30,
                'kode_akun_penjualan' => 30,
                'kode_akun_persediaan' => 30,
                'kode_akun_pengiriman_beli' => 30,
                'kode_akun_pengiriman_jual' => 30,
                'kode_akun_retur_penjualan' => 30,
            ];

            $parsedItems = [];
            $skippedCount = 0;
            foreach (array_slice($rows, 1, null, true) as $rowIndex => $row) {
                $hasValue = false;
                foreach ($row as $cell) {
                    if (trim((string)$cell) !== '') {
                        $hasValue = true;
                        break;
                    }
                }
                if (!$hasValue) {
                    continue;
                }

                $line = $rowIndex + 1;
                $raw = [];
                foreach ($importFields as $field) {
                    $val = isset($headerMap[$field]) ? trim((string)($row[$headerMap[$field]] ?? '')) : '';
                    if (strtoupper($val) === 'NULL') {
                        $val = '';
                    }
                    if ($val !== '' && isset($varcharMaxLengths[$field]) && strlen($val) > $varcharMaxLengths[$field]) {
                        $val = substr($val, 0, $varcharMaxLengths[$field]);
                    }
                    $raw[$field] = $val;
                }

                $kodeBarang = strtoupper($raw['kode_barang']);
                $namaBarang = $raw['nama_barang'];

                // Lewati (skip) baris apabila kode_barang atau nama_barang kosong
                if ($kodeBarang === '' || $namaBarang === '') {
                    $skippedCount++;
                    continue;
                }

                $parsedItems[$kodeBarang] = [
                    '_line' => $line,
                    'kode_barang' => $kodeBarang,
                    'nama_barang' => $namaBarang,
                    'raw' => $raw,
                ];
            }
            unset($rows);

            if (empty($parsedItems)) {
                throw new \RuntimeException('Tidak ada baris data Master Barang yang valid untuk diimpor.');
            }

            $hasKubikasiCol = $this->db->field_exists('kubikasi', 'tbpo_barang');
            $hasKelompokDagangCol = $this->db->field_exists('kelompok_dagang', 'tbpo_barang');
            $hasIsInventoriCol = $this->db->field_exists('is_inventori', 'tbpo_barang');
            $hasKodeAkunCol = $this->db->field_exists('kode_akun_penjualan', 'tbpo_barang');
            $optionalNullCols = ['produsen', 'spesifikasi_merk', 'golongan', 'kelompok', 'komposisi', 'grup'];
            $existingOptionalCols = [];
            foreach ($optionalNullCols as $optCol) {
                if ($this->db->field_exists($optCol, 'tbpo_barang')) {
                    $existingOptionalCols[] = $optCol;
                }
            }

            $this->db->save_queries = false;
            $this->db->db_debug = false;

            // Ambil data barang yang sudah ada untuk menentukan insert vs update
            $existingRows = [];
            foreach (array_chunk(array_keys($parsedItems), 500) as $chunkCodes) {
                $found = $this->db->from('tbpo_barang')->where_in('kode_barang', $chunkCodes)->get()->result_array();
                foreach ($found as $fRow) {
                    $existingRows[strtoupper(trim((string)$fRow['kode_barang']))] = $fRow;
                }
            }

            $normalizeTF = function ($val, $default = 'T') {
                $v = strtoupper(trim((string)$val));
                if ($v === '') {
                    return $default;
                }
                if (in_array($v, ['T', '1', 'Y', 'YA', 'TRUE', 'AKTIF', 'ACTIVE'], true)) {
                    return 'T';
                }
                if (in_array($v, ['F', '0', 'N', 'TIDAK', 'NO', 'FALSE', 'NONAKTIF', 'NON AKTIF', 'NON-AKTIF', 'TIDAK AKTIF', 'INACTIVE'], true)) {
                    return 'F';
                }
                return $default;
            };

            $insertBatch = [];
            $updateBatch = [];

            foreach ($parsedItems as $kodeBarang => $itemInfo) {
                $raw = $itemInfo['raw'];
                $existing = $existingRows[$kodeBarang] ?? null;

                $isiVal = $raw['isi_per_box'] !== '' ? max(0, $this->_parse_number_input($raw['isi_per_box'])) : ($existing ? (float)$existing['isi'] : 0.0);
                $kemasanVal = $raw['kemasan'] !== '' ? max(0, $this->_parse_number_input($raw['kemasan'])) : ($existing ? (float)$existing['kemasan'] : 0.0);
                $beratVal = $raw['berat_gram'] !== '' ? max(0, $this->_parse_number_input($raw['berat_gram'])) : ($existing ? (float)$existing['berat'] : 0.0);
                $kubikasiVal = $raw['kubikasi_m3'] !== '' ? max(0, $this->_parse_number_input($raw['kubikasi_m3'])) : ($existing && isset($existing['kubikasi']) ? (float)$existing['kubikasi'] : 0.0);
                $panjangVal = $raw['panjang'] !== '' ? max(0, (int)round($this->_parse_number_input($raw['panjang']))) : ($existing ? (int)$existing['panjang'] : 0);
                $lebarVal = $raw['lebar'] !== '' ? max(0, (int)round($this->_parse_number_input($raw['lebar']))) : ($existing ? (int)$existing['lebar'] : 0);
                $tinggiVal = $raw['tinggi'] !== '' ? max(0, (int)round($this->_parse_number_input($raw['tinggi']))) : ($existing ? (int)$existing['tinggi'] : 0);
                $stockMinVal = $raw['stock_minimum'] !== '' ? max(0, (int)round($this->_parse_number_input($raw['stock_minimum']))) : ($existing ? (int)$existing['stock_minimum'] : 0);

                $kelompokDagangVal = $raw['kelompok_dagang'] !== '' ? $raw['kelompok_dagang'] : ($existing && isset($existing['kelompok_dagang']) ? $existing['kelompok_dagang'] : null);

                // Kolom yang boleh NULL diisi NULL bila kosong; kolom NOT NULL (kd_suplier, merk_barang) diisi string kosong ''
                $payload = [
                    'kode_barang' => $kodeBarang,
                    'nama_barang' => $itemInfo['nama_barang'],
                    'kd_suplier' => $raw['kd_suplier'] !== '' ? strtoupper($raw['kd_suplier']) : ($existing ? (string)$existing['kd_suplier'] : ''),
                    'satuan' => $raw['satuan'] !== '' ? $raw['satuan'] : ($existing ? $existing['satuan'] : null),
                    'panjang' => $panjangVal,
                    'lebar' => $lebarVal,
                    'tinggi' => $tinggiVal,
                    'berat' => round($beratVal, 2),
                    'isi' => round($isiVal, 2),
                    'kemasan' => round($kemasanVal, 2),
                    'stock_minimum' => $stockMinVal,
                    'merk_barang' => $raw['merk_barang'] !== '' ? $raw['merk_barang'] : ($existing ? (string)$existing['merk_barang'] : ''),
                    'kelompok_barang' => $raw['kelompok_barang'] !== '' ? $raw['kelompok_barang'] : ($existing ? $existing['kelompok_barang'] : null),
                    'kategori_barang' => $raw['kategori_barang'] !== '' ? $raw['kategori_barang'] : ($existing ? $existing['kategori_barang'] : null),
                    'bhn_aktif' => $raw['bahan_aktif'] !== '' ? $raw['bahan_aktif'] : ($existing ? $existing['bhn_aktif'] : null),
                    'produk_fokus' => $raw['produk_fokus'] !== '' ? $raw['produk_fokus'] : ($existing ? $existing['produk_fokus'] : null),
                    'is_lot' => $normalizeTF($raw['is_lot'], $existing ? (string)$existing['is_lot'] : 'T'),
                    'is_active' => $normalizeTF($raw['is_active'], $existing ? (string)$existing['is_active'] : 'T'),
                ];

                foreach ($existingOptionalCols as $optCol) {
                    $payload[$optCol] = $raw[$optCol] !== '' ? $raw[$optCol] : ($existing ? $existing[$optCol] : null);
                }

                if ($hasKubikasiCol) {
                    $payload['kubikasi'] = round($kubikasiVal, 6);
                }
                if ($hasKelompokDagangCol) {
                    $payload['kelompok_dagang'] = $kelompokDagangVal;
                }

                if ($hasIsInventoriCol) {
                    $payload['is_inventori'] = $existing && isset($existing['is_inventori']) ? $existing['is_inventori'] : 'T';
                    $payload['is_beli'] = $existing && isset($existing['is_beli']) ? $existing['is_beli'] : 'T';
                    $payload['is_jual'] = $existing && isset($existing['is_jual']) ? $existing['is_jual'] : 'T';
                    $payload['hpp_average'] = $existing && isset($existing['hpp_average']) ? $existing['hpp_average'] : 'T';
                    $payload['hpp_fifo'] = $existing && isset($existing['hpp_fifo']) ? $existing['hpp_fifo'] : 'F';
                    $payload['hpp_lifo'] = $existing && isset($existing['hpp_lifo']) ? $existing['hpp_lifo'] : 'F';
                }

                if ($hasKodeAkunCol) {
                    $isKelompok2 = ((string)$kelompokDagangVal === '2');
                    $payload['kode_akun_harga_pokok'] = $raw['kode_akun_harga_pokok'] !== '' ? $raw['kode_akun_harga_pokok'] : ($existing && !empty($existing['kode_akun_harga_pokok']) ? $existing['kode_akun_harga_pokok'] : ($isKelompok2 ? '51010' : '51030'));
                    $payload['kode_akun_penjualan'] = $raw['kode_akun_penjualan'] !== '' ? $raw['kode_akun_penjualan'] : ($existing && !empty($existing['kode_akun_penjualan']) ? $existing['kode_akun_penjualan'] : ($isKelompok2 ? '41011' : '41032'));
                    $payload['kode_akun_persediaan'] = $raw['kode_akun_persediaan'] !== '' ? $raw['kode_akun_persediaan'] : ($existing && !empty($existing['kode_akun_persediaan']) ? $existing['kode_akun_persediaan'] : ($isKelompok2 ? '14010' : '14030'));
                    $payload['kode_akun_pengiriman_beli'] = $raw['kode_akun_pengiriman_beli'] !== '' ? $raw['kode_akun_pengiriman_beli'] : ($existing && !empty($existing['kode_akun_pengiriman_beli']) ? $existing['kode_akun_pengiriman_beli'] : ($isKelompok2 ? '51013' : '51032'));
                    $payload['kode_akun_pengiriman_jual'] = $raw['kode_akun_pengiriman_jual'] !== '' ? $raw['kode_akun_pengiriman_jual'] : ($existing && !empty($existing['kode_akun_pengiriman_jual']) ? $existing['kode_akun_pengiriman_jual'] : ($isKelompok2 ? '64010' : '64030'));
                    $payload['kode_akun_retur_penjualan'] = $raw['kode_akun_retur_penjualan'] !== '' ? $raw['kode_akun_retur_penjualan'] : ($existing && !empty($existing['kode_akun_retur_penjualan']) ? $existing['kode_akun_retur_penjualan'] : ($isKelompok2 ? '41014' : '41034'));
                }

                if ($existing) {
                    $payload['id_barang'] = (int)$existing['id_barang'];
                    $updateBatch[] = $payload;
                } else {
                    $insertBatch[] = $payload;
                }
            }

            $insertedCount = count($insertBatch);
            $updatedCount = count($updateBatch);

            $this->db->trans_begin();

            foreach (array_chunk($insertBatch, 500) as $chunk) {
                $ok = $this->db->insert_batch('tbpo_barang', $chunk);
                if ($ok === false) {
                    $dbErr = $this->db->error();
                    throw new \RuntimeException('Gagal menyimpan barang baru: ' . ($dbErr['message'] ?? 'Database error'));
                }
            }

            foreach (array_chunk($updateBatch, 500) as $chunk) {
                $ok = $this->db->update_batch('tbpo_barang', $chunk, 'id_barang');
                if ($ok === false) {
                    $dbErr = $this->db->error();
                    throw new \RuntimeException('Gagal memperbarui data barang: ' . ($dbErr['message'] ?? 'Database error'));
                }
            }

            if (!$this->db->trans_status()) {
                $dbErr = $this->db->error();
                throw new \RuntimeException('Database menolak sebagian data import Master Barang: ' . ($dbErr['message'] ?? ''));
            }
            $this->db->trans_commit();

            $this->db->db_debug = $prevDbDebug;
            $this->db->save_queries = $prevSaveQueries;

            $username = $this->_getUsername();
            $this->M_ActivityLog->log(
                'MASTER_BARANG',
                'IMPORT_BARANG',
                'IMPORT_MASTER_BARANG',
                'Import Master Barang selesai.',
                $username,
                $insertedCount . ' barang baru ditambahkan, ' . $updatedCount . ' barang diperbarui, ' . $skippedCount . ' baris kosong dilewati.'
            );

            $totalProcessed = count($parsedItems);
            $skipHtml = $skippedCount > 0 ? ', <b>' . $skippedCount . '</b> baris tanpa kode/nama barang dilewati' : '';
            $skipPlain = $skippedCount > 0 ? ', ' . $skippedCount . ' baris tanpa kode/nama barang dilewati' : '';

            $htmlMsg = 'Berhasil mengimpor <b>' . $totalProcessed . ' Master Barang</b> (' .
                '<b>' . $insertedCount . '</b> barang baru ditambahkan, ' .
                '<b>' . $updatedCount . '</b> barang diperbarui' . $skipHtml . ').';
            $plainMsg = 'Berhasil mengimpor ' . $totalProcessed . ' Master Barang (' .
                $insertedCount . ' barang baru ditambahkan, ' .
                $updatedCount . ' barang diperbarui' . $skipPlain . ').';

            $respondImport(true, $htmlMsg, $plainMsg, [
                'total' => $totalProcessed,
                'inserted' => $insertedCount,
                'updated' => $updatedCount,
                'skipped' => $skippedCount,
            ]);
            return;
        } catch (\Throwable $e) {
            @ob_end_clean();
            error_reporting($prevErrorReporting);
            $this->db->db_debug = $prevDbDebug;
            $this->db->save_queries = $prevSaveQueries;

            if (method_exists($this->db, 'trans_rollback')) {
                @$this->db->trans_rollback();
            }
            log_message('error', 'Import Master Barang gagal: ' . $e->getMessage());
            $errPlain = 'Import Master Barang gagal: ' . $e->getMessage();
            $errHtml = 'Import Master Barang gagal: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            $respondImport(false, $errHtml, $errPlain);
            return;
        }
    }

    /**
     * Memuat PhpSpreadsheet dari Composer atau library kompatibilitas aplikasi.
     */
    private function _loadPhpSpreadsheetForFakturZ()
    {
        if (class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet')) {
            return;
        }
        if (file_exists(FCPATH . 'vendor/autoload.php')) {
            require_once FCPATH . 'vendor/autoload.php';
        } elseif (file_exists(APPPATH . 'libraries/PhpSpreadsheet.php')) {
            require_once APPPATH . 'libraries/PhpSpreadsheet.php';
        }
        if (!class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet')) {
            throw new \RuntimeException('Library PhpSpreadsheet tidak tersedia.');
        }
    }

    /**
     * Mengatur tampilan template Excel pelunasan Faktur Z.
     *
     * @param \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet
     * @param int $nextRow Baris kosong setelah data terakhir.
     * @param int $maxMetodeSlots Jumlah slot metode pembayaran.
     */
    private function _applyPelunasanTemplateStyling($sheet, $nextRow, $maxMetodeSlots)
    {
        $lastColumnIndex = 1 + ($maxMetodeSlots * 3) + 5;
        $lastColumn = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($lastColumnIndex);
        $lastDataRow = max(1, (int)$nextRow - 1);

        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:' . $lastColumn . $lastDataRow);
        $sheet->getRowDimension(1)->setRowHeight(32);
        $sheet->getStyle('A1:' . $lastColumn . '1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '157347'],
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    'color' => ['rgb' => 'B7C9BE'],
                ],
            ],
        ]);

        for ($columnIndex = 1; $columnIndex <= $lastColumnIndex; $columnIndex++) {
            $column = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columnIndex);
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
        $sheet->calculateColumnWidths();

        // Atur lebar tanggal, metode, dan nominal untuk setiap termin pembayaran.
        for ($slot = 1; $slot <= $maxMetodeSlots; $slot++) {
            $dateColumnIndex = 2 + (($slot - 1) * 3);
            $methodColumnIndex = $dateColumnIndex + 1;
            $amountColumnIndex = $dateColumnIndex + 2;
            $dateColumn = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($dateColumnIndex);
            $methodColumn = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($methodColumnIndex);
            $amountColumn = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($amountColumnIndex);
            $sheet->getColumnDimension($dateColumn)->setAutoSize(false)->setWidth(14);
            $sheet->getColumnDimension($methodColumn)->setAutoSize(false)->setWidth(24);
            $sheet->getColumnDimension($amountColumn)->setAutoSize(false)->setWidth(18);
            if ($lastDataRow >= 2) {
                $sheet->getStyle($dateColumn . '2:' . $dateColumn . $lastDataRow)
                    ->getNumberFormat()->setFormatCode('yyyy-mm-dd');
            }
        }
    }

    /**
     * Menentukan apakah faktur merupakan sumber pemecahan dari sistem eksternal.
     */
    private function _isImportedExternalFakturZ(array $faktur)
    {
        return strtoupper((string)($faktur['so_source'] ?? '')) === 'EXTERNAL_Z';
    }

    /**
     * Faktur batal selalu ditolak; status draft hanya diizinkan untuk import eksternal.
     */
    private function _canSplitFakturZStatus(array $faktur)
    {
        $status = strtolower((string)($faktur['status'] ?? ''));
        if ($status === 'cancelled') {
            return false;
        }
        return $status !== 'draft' || $this->_isImportedExternalFakturZ($faktur);
    }

    /**
     * Mengubah tanggal Excel atau teks menjadi format tanggal database.
     */
    private function _parseExcelDateFakturZ($value, $field, $line, $allowEmpty = false)
    {
        if ($value === null || trim((string)$value) === '') {
            if ($allowEmpty) {
                return null;
            }
            throw new \RuntimeException('Baris ' . $line . ': ' . $field . ' wajib diisi.');
        }

        try {
            if (is_numeric($value)) {
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float)$value)->format('Y-m-d');
            }
            $text = trim((string)$value);
            foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'm/d/Y'] as $format) {
                $date = \DateTime::createFromFormat('!' . $format, $text);
                $errors = \DateTime::getLastErrors();
                if ($date && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                    return $date->format('Y-m-d');
                }
            }
        } catch (\Throwable $e) {
            // Pesan validasi yang seragam ditampilkan di bawah.
        }
        throw new \RuntimeException('Baris ' . $line . ': format ' . $field . ' tidak valid. Gunakan YYYY-MM-DD.');
    }

    public function pecah_faktur_kios($kd_customer = null)
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        if (empty($kd_customer)) {
            redirect('sales_order/pecah_faktur');
            return;
        }

        $kd_customer = rawurldecode($kd_customer);
        $this->_ensureFakturStatusEnum();
        $this->_ensureFakturPaymentInfoColumns();

        // Ambil info customer / kios dari tb_customer
        $customer = $this->db->get_where('tb_customer', ['kd_customer' => $kd_customer])->row_array();
        if (!$customer) {
            $faktur_sample = $this->db->get_where('tbso_faktur_penjualan', ['kd_customer' => $kd_customer])->row_array();
            if ($faktur_sample) {
                $customer = [
                    'kd_customer'   => $kd_customer,
                    'nama_kios'     => $faktur_sample['customer_name'] ?? 'Kios ' . $kd_customer,
                    'nama_customer' => $faktur_sample['customer_name'] ?? '-',
                    'kd_rute'       => '-',
                    'alamat_kios'   => '-',
                    'regional'      => '-'
                ];
            } else {
                $this->session->set_flashdata('error', 'Kios dengan kode customer ' . htmlspecialchars($kd_customer) . ' tidak ditemukan.');
                redirect('sales_order/pecah_faktur');
                return;
            }
        }

        $filter = [
            'date1'         => $this->input->post('date1') ?: $this->input->get('date1', true),
            'date2'         => $this->input->post('date2') ?: $this->input->get('date2', true),
            'status_pecah'  => $this->input->post('status_pecah') ?: $this->input->get('status_pecah', true) ?: 'all',
            'status_faktur' => $this->input->post('status_faktur') ?: $this->input->get('status_faktur', true) ?: 'all',
            'search'        => $this->input->post('search') ?: $this->input->get('search', true),
        ];

        if ($this->_isRestrictedSalesUser()) {
            $filter['create_by'] = $this->_getUsername();
        }

        // Ambil data faktur Z
        $all_fakturs = $this->M_SalesOrder->get_faktur_z_list($filter);
        $kios_fakturs = [];
        $stat = [
            'total'          => 0,
            'belum_dipecah'  => 0,
            'sudah_dipecah'  => 0,
            'total_nilai'    => 0,
            'total_qty'      => 0,
            'total_barang'   => 0
        ];

        $kios_fakturs_belum = [];
        $kios_fakturs_sudah = [];

        foreach ($all_fakturs as $f) {
            if ($f['kd_customer'] === $kd_customer) {
                $kios_fakturs[] = $f;
                $stat['total']++;
                $stat['total_nilai']  += (float)($f['grand_total'] ?? 0);
                $stat['total_qty']    += (float)($f['total_qty'] ?? 0);
                $stat['total_barang'] += (int)($f['total_barang'] ?? 0);
                if ($f['tipe_faktur'] === 'belum_dipecah') {
                    $stat['belum_dipecah']++;
                    $kios_fakturs_belum[] = $f;
                } else {
                    $stat['sudah_dipecah']++;
                    $kios_fakturs_sudah[] = $f;
                }
            }
        }

        $nama_kios = !empty($customer['nama_kios']) ? $customer['nama_kios'] : (!empty($customer['nama_customer']) ? $customer['nama_customer'] : 'Kios ' . $kd_customer);
        $data['page_title']         = 'Faktur Z - ' . $nama_kios;
        $data['customer']           = $customer;
        $data['nama_kios']          = $nama_kios;
        $data['kd_customer']        = $kd_customer;
        $data['kios_fakturs']       = $kios_fakturs;
        $data['kios_fakturs_belum'] = $kios_fakturs_belum;
        $data['kios_fakturs_sudah'] = $kios_fakturs_sudah;
        $data['stat']               = $stat;
        $data['filter']             = $filter;
        $data['all_customers']      = $this->M_SalesOrder->get_customer_induk_faktur_z();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/pecah_faktur_kios_detail.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    /**
     * Memproses pemecahan otomatis seluruh Faktur Z pada kios yang dipilih (Auto-Split per Kios).
     * Maksimal nilai per faktur pecahan H dibatasi (default Rp 25.000.000).
     */
    public function auto_split_kios($kd_customer = null)
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        if (empty($kd_customer)) {
            $this->session->set_flashdata('error', 'Kode customer kios tidak valid.');
            redirect('sales_order/pecah_faktur');
            return;
        }

        $max_nominal = $this->input->post('max_nominal');
        if (!empty($max_nominal)) {
            $clean_max = preg_replace('/[^0-9]/', '', (string)$max_nominal);
            $max_nominal = (float)$clean_max;
        }
        if (empty($max_nominal) || $max_nominal <= 0) {
            $max_nominal = 25000000;
        }

        $username = $this->_getUsername();
        $raw_pot = $this->input->post('pakai_potongan_20');
        $skema_potongan = ((string)$raw_pot === '40') ? 40 : (((string)$raw_pot === '0') ? 0 : 20);
        $result = $this->M_SalesOrder->auto_split_faktur_kios($kd_customer, $max_nominal, $username, $skema_potongan);

        if (!empty($result['success'])) {
            $this->session->set_flashdata('success', 
                '<strong>Berhasil Melakukan Pemecahan Otomatis!</strong><br>' .
                $result['total_parent_processed'] . ' Faktur Z berhasil diproses menjadi ' . 
                $result['total_created'] . ' Faktur Pecahan (Kode H). Maksimal plafon: Rp ' . 
                number_format($max_nominal, 0, ',', '.') . ' per faktur.'
            );
        } else {
            $msg = !empty($result['message']) ? $result['message'] : 'Gagal memproses pemecahan otomatis Faktur Z.';
            $this->session->set_flashdata('error', $msg);
        }

        redirect('sales_order/pecah_faktur_kios/' . $kd_customer);
    }

    public function split_faktur($id_faktur)
    {
        $this->_ensureFakturPaymentInfoColumns();

        $faktur = $this->M_SalesOrder->get_faktur($id_faktur);
        if (!$faktur) show_404();

        $so = $this->M_SalesOrder->get_so($faktur['id_so']);
        if (!$this->_canAccessSo($so)) {
            $this->_denySoAccess();
            return;
        }

        if (empty($so['is_faktur_z'])) {
            $this->session->set_flashdata('error', 'Hanya Faktur Z yang dapat dipecah.');
            redirect('sales_order/pecah_faktur');
            return;
        }
        if (!empty($faktur['parent_id_faktur'])) {
            $this->session->set_flashdata('error', 'Faktur turunan tidak dapat dipecah lagi.');
            redirect('sales_order/pecah_faktur');
            return;
        }
        if (!$this->_canSplitFakturZStatus($faktur)) {
            $this->session->set_flashdata('error', 'Faktur dengan status Draft atau Cancelled tidak dapat dipecah.');
            redirect('sales_order/pecah_faktur');
            return;
        }

        // Calculate remaining quantities dari tbso_faktur_z_pecah_detail
        $child_details = $this->db->select('fd.id_so_detail, fd.kd_barang, fd.no_lot, fd.expired_date, SUM(fd.qty) as qty_allocated')
            ->from('tbso_faktur_z_pecah_detail fd')
            ->where('fd.parent_id_faktur', $id_faktur)
            ->group_by('fd.id_so_detail, fd.kd_barang, fd.no_lot, fd.expired_date')
            ->get()
            ->result_array();

        $allocated_map = [];
        foreach ($child_details as $cd) {
            $key = implode('|', [
                $cd['id_so_detail'],
                $cd['kd_barang'],
                (string)$cd['no_lot'],
                $cd['expired_date']
            ]);
            $allocated_map[$key] = (float)$cd['qty_allocated'];
        }

        $details = $this->M_SalesOrder->get_faktur_detail($id_faktur);
        $total_remaining = 0;
        foreach ($details as &$d) {
            $key = implode('|', [
                $d['id_so_detail'],
                $d['kd_barang'],
                (string)$d['no_lot'],
                $d['expired_date']
            ]);
            $allocated = $allocated_map[$key] ?? 0.0;
            $remaining = max(0.0, (float)$d['qty'] - $allocated);
            $d['qty'] = $remaining;
            $total_remaining += $remaining;
        }
        unset($d);

        if ($total_remaining <= 0) {
            $this->session->set_flashdata('error', 'Faktur induk ini sudah sepenuhnya dipecah.');
            redirect('sales_order/pecah_faktur');
            return;
        }

        $cust_induk = $this->db->get_where('tb_customer', ['kd_customer' => $faktur['kd_customer']])->row_array();
        $nama_kios = !empty($cust_induk['nama_kios']) ? $cust_induk['nama_kios'] : $faktur['customer_name'];
        $customers_acak = $this->M_SalesOrder->get_customers_acak_by_kios($nama_kios, $faktur['kd_customer']);

        $data['page_title']       = 'Pecah Faktur Z - ' . $faktur['no_faktur'];
        $data['faktur']           = $faktur;
        $data['so']               = $so;
        $data['details']          = $details;
        $data['customers']        = !empty($customers_acak) ? $customers_acak : $this->M_SalesOrder->get_customers();
        $data['is_customer_acak'] = !empty($customers_acak);
        $data['kios_induk_nama']  = $nama_kios;
        $data['back_url']         = base_url('sales_order/pecah_faktur');

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/faktur_split_form.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function simpan_split_faktur($id_faktur)
    {
        $this->_ensureFakturPaymentInfoColumns();

        $faktur = $this->M_SalesOrder->get_faktur($id_faktur);
        if (!$faktur) show_404();

        $so = $this->M_SalesOrder->get_so($faktur['id_so']);
        if (!$this->_canAccessSo($so)) {
            $this->_denySoAccess();
            return;
        }

        if (empty($so['is_faktur_z']) || !empty($faktur['parent_id_faktur']) || !$this->_canSplitFakturZStatus($faktur)) {
            $this->session->set_flashdata('error', 'Proses pemecahan faktur tidak valid.');
            redirect('sales_order/detail_faktur/' . $id_faktur);
            return;
        }

        $post = $this->input->post(null, true);
        $splits = $post['splits'] ?? [];

        // Ambil skema potongan yang dipilih (0, 20, atau 40)
        $raw_pot = $this->input->post('pakai_potongan_20');
        if ($raw_pot === null || $raw_pot === '') {
            $raw_pot = $this->input->get('pakai_potongan_20');
        }
        $skema_potongan = ((string)$raw_pot === '40') ? 40 : (((string)$raw_pot === '0') ? 0 : 20);
        $disc_factor = ($skema_potongan === 40) ? 0.6 : (($skema_potongan === 0) ? 1.0 : 0.8);

        if (empty($splits)) {
            $this->session->set_flashdata('error', 'Harap tambahkan minimal 1 customer penerima.');
            redirect('sales_order/split_faktur/' . $id_faktur);
            return;
        }

        // Calculate remaining quantities dari tbso_faktur_z_pecah_detail
        $child_details = $this->db->select('fd.id_so_detail, fd.kd_barang, fd.no_lot, fd.expired_date, SUM(fd.qty) as qty_allocated')
            ->from('tbso_faktur_z_pecah_detail fd')
            ->where('fd.parent_id_faktur', $id_faktur)
            ->group_by('fd.id_so_detail, fd.kd_barang, fd.no_lot, fd.expired_date')
            ->get()
            ->result_array();

        $allocated_map = [];
        foreach ($child_details as $cd) {
            $key = implode('|', [
                $cd['id_so_detail'],
                $cd['kd_barang'],
                (string)$cd['no_lot'],
                $cd['expired_date']
            ]);
            $allocated_map[$key] = (float)$cd['qty_allocated'];
        }

        $details = $this->M_SalesOrder->get_faktur_detail($id_faktur);
        $parent_qtys = [];
        $parent_details_by_id = [];
        $total_remaining = 0;
        foreach ($details as $d) {
            $parent_details_by_id[$d['id']] = $d;
            $key = implode('|', [
                $d['id_so_detail'],
                $d['kd_barang'],
                (string)$d['no_lot'],
                $d['expired_date']
            ]);
            $allocated = $allocated_map[$key] ?? 0.0;
            $remaining = max(0.0, (float)$d['qty'] - $allocated);
            $parent_qtys[$d['id']] = [
                'qty' => $remaining,
                'nama' => $d['nama_barang']
            ];
            $total_remaining += $remaining;
        }

        if ($total_remaining <= 0) {
            $this->session->set_flashdata('error', 'Faktur induk ini sudah sepenuhnya dipecah.');
            redirect('sales_order/detail_faktur/' . $id_faktur);
            return;
        }

        $allocated_qtys = [];
        $validation_errors = [];

        $cust_induk = $this->db->get_where('tb_customer', ['kd_customer' => $faktur['kd_customer']])->row_array();
        $nama_kios = !empty($cust_induk['nama_kios']) ? $cust_induk['nama_kios'] : $faktur['customer_name'];
        $allowed_acak = $this->M_SalesOrder->get_customers_acak_by_kios($nama_kios, $faktur['kd_customer']);
        $allowed_acak_map = [];
        foreach ($allowed_acak as $ca) {
            $allowed_acak_map[$ca['kd_customer']] = $ca;
        }

        foreach ($splits as $idx => $s) {
            $kd_cust = trim((string)($s['kd_customer'] ?? ''));
            if ($kd_cust === '') {
                $validation_errors[] = "Customer Penerima #" . $idx . " belum dipilih.";
                continue;
            }

            $customer_display_name = '';
            if (!empty($allowed_acak_map)) {
                if (!isset($allowed_acak_map[$kd_cust])) {
                    $validation_errors[] = "Customer Penerima #" . $idx . " (" . htmlspecialchars($kd_cust) . ") bukan kontak person milik kios " . htmlspecialchars($nama_kios) . ". Pastikan customer tidak tertukar!";
                    continue;
                }
                $customer_display_name = $allowed_acak_map[$kd_cust]['kontak_person'];
            } else {
                $cust = $this->db->get_where('tb_customer', ['kd_customer' => $kd_cust])->row_array();
                if (!$cust) {
                    $validation_errors[] = "Customer Penerima #" . $idx . " tidak valid.";
                    continue;
                }
                $customer_display_name = $cust['nama_customer'];
            }

            $items = $s['items'] ?? [];
            $has_qty = false;
            $slot_nominal = 0.0;
            foreach ($items as $itemId => $qty) {
                $qty = (float)$qty;
                if ($qty < 0) {
                    $validation_errors[] = "Kuantitas untuk customer " . htmlspecialchars($customer_display_name) . " tidak boleh negatif.";
                }
                if ($qty > 0) {
                    $has_qty = true;
                    if (!isset($allocated_qtys[$itemId])) {
                        $allocated_qtys[$itemId] = 0.0;
                    }
                    $allocated_qtys[$itemId] += $qty;

                    // Hitung estimasi nominal transaksi pecahan sesuai skema potongan yang dipilih
                    if (isset($parent_details_by_id[$itemId])) {
                        $pd_item = $parent_details_by_id[$itemId];
                        $hrg_pecah = round((float)$pd_item['hrg_satuan'] * $disc_factor, 2);
                        $disc_rate = (float)($pd_item['disc'] ?? 0);
                        $slot_nominal += round($qty * $hrg_pecah * (1 - ($disc_rate / 100)), 2);
                    }
                }
            }

            if (!$has_qty) {
                $validation_errors[] = "Harap masukkan kuantitas barang minimal 1 item untuk customer " . htmlspecialchars($customer_display_name) . ".";
            } else {
                // Cek validasi batas limit 250 Juta per kontak person
                $limit_check = $this->M_SalesOrder->check_kontak_person_limit($kd_cust, $slot_nominal);
                if (!$limit_check['is_allowed']) {
                    $validation_errors[] = $limit_check['message'];
                }
            }
        }

        foreach ($parent_qtys as $itemId => $data) {
            $allocated = $allocated_qtys[$itemId] ?? 0.0;
            if ($allocated > $data['qty']) {
                $validation_errors[] = "Total alokasi untuk barang <b>" . htmlspecialchars($data['nama']) . "</b> (" . $allocated . " pcs) melebihi kuantitas induk (" . $data['qty'] . " pcs).";
            }
        }

        if (!empty($validation_errors)) {
            $this->session->set_flashdata('error', implode('<br>', $validation_errors));
            redirect('sales_order/split_faktur/' . $id_faktur);
            return;
        }

        $username = $this->_getUsername();
        $result = $this->M_SalesOrder->proses_split_faktur($faktur, $details, $splits, $username, $skema_potongan);

        if ($result === true) {
            $this->M_FakturLog->log(
                $so['no_so'] ?? '',
                $faktur['no_faktur'] ?? '',
                $id_faktur,
                'SPLIT_FAKTUR',
                'Admin SC memecah Faktur Z ' . ($faktur['no_faktur'] ?? '') . ' menjadi ' . count($splits) . ' faktur turunan.',
                $username
            );
            $this->session->set_flashdata('success', 'Faktur Z <b>' . $faktur['no_faktur'] . '</b> berhasil dipecah menjadi faktur turunan.');
            redirect('sales_order/pecah_faktur');
        } else {
            $this->session->set_flashdata('error', 'Gagal memproses pemecahan: ' . (is_string($result) ? $result : 'Database error'));
            redirect('sales_order/split_faktur/' . $id_faktur);
        }
    }

    public function split_faktur_batch()
    {
        // Halaman batch dapat merender banyak item untuk setiap slot faktur.
        // Beri ruang memori lebih besar agar respons tidak gagal pada batas PHP bawaan 128 MB.
        @ini_set('memory_limit', '512M');

        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        $this->_ensureFakturPaymentInfoColumns();
        $this->M_SalesOrder->ensure_faktur_z_pecah_tables();

        $raw_ids = $this->input->post('id_faktur') ?: $this->input->get('id_faktur');
        $id_fakturs = [];
        if (is_array($raw_ids)) {
            $id_fakturs = array_filter(array_map('intval', $raw_ids));
        } elseif (is_string($raw_ids) && trim($raw_ids) !== '') {
            $id_fakturs = array_filter(array_map('intval', explode(',', $raw_ids)));
        }

        if (empty($id_fakturs)) {
            $this->session->set_flashdata('warning', 'Pilih minimal 1 Faktur Z untuk dipecah.');
            redirect('sales_order/pecah_faktur');
            return;
        }

        $jumlah_pecah_raw = $this->input->post('jumlah_pecah') ?: $this->input->get('jumlah_pecah');
        $jumlah_pecah = ($jumlah_pecah_raw !== null && $jumlah_pecah_raw !== '') ? (int)$jumlah_pecah_raw : 0;
        if ($jumlah_pecah > 50) $jumlah_pecah = 50;

        // Ambil data Faktur Z
        $parent_fakturs = [];
        $invalid_reasons = [];

        foreach ($id_fakturs as $fid) {
            $f = $this->M_SalesOrder->get_faktur($fid);
            if (!$f) {
                $invalid_reasons[] = "Faktur #$fid tidak ditemukan.";
                continue;
            }
            if (!empty($f['parent_id_faktur'])) {
                $invalid_reasons[] = "Faktur " . $f['no_faktur'] . " adalah faktur turunan dan tidak dapat dipecah lagi.";
                continue;
            }
            if (!$this->_canSplitFakturZStatus($f)) {
                $invalid_reasons[] = "Faktur " . $f['no_faktur'] . " berstatus " . $f['status'] . " sehingga tidak dapat dipecah.";
                continue;
            }
            $parent_fakturs[$fid] = $f;
        }

        if (empty($parent_fakturs)) {
            $this->session->set_flashdata('error', 'Tidak ada Faktur Z valid yang dapat diproses.<br>' . implode('<br>', $invalid_reasons));
            redirect('sales_order/pecah_faktur');
            return;
        }

        // Ambil alokasi yang sudah tersimpan di tbso_faktur_z_pecah_detail untuk parent-parent ini
        $child_allocations = $this->db->select('parent_id_faktur, id_so_detail, kd_barang, no_lot, expired_date, SUM(qty) as qty_allocated')
            ->from('tbso_faktur_z_pecah_detail')
            ->where_in('parent_id_faktur', array_keys($parent_fakturs))
            ->group_by('parent_id_faktur, id_so_detail, kd_barang, no_lot, expired_date')
            ->get()
            ->result_array();

        $allocated_map = [];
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

        // Ambil detail item dari masing-masing Faktur Z
        $pool_items = [];
        $total_pool_qty = 0;

        foreach ($parent_fakturs as $pid => $pf) {
            $details = $this->M_SalesOrder->get_faktur_detail($pid);
            foreach ($details as $d) {
                $key = implode('|', [
                    $d['id_so_detail'],
                    $d['kd_barang'],
                    (string)$d['no_lot'],
                    $d['expired_date']
                ]);
                $allocated = $allocated_map[$pid][$key] ?? 0.0;
                $remaining = max(0.0, (float)$d['qty'] - $allocated);

                // Sertakan item jika masih ada sisa stok yang bisa dipecah
                if ($remaining > 0.0001) {
                    $d['parent_id_faktur'] = $pid;
                    $d['parent_no_faktur'] = $pf['no_faktur'];
                    $d['remaining_qty']     = $remaining;
                    $pool_items[$d['id']]  = $d;
                    $total_pool_qty += $remaining;
                }
            }
        }

        if ($total_pool_qty <= 0) {
            $this->session->set_flashdata('warning', 'Semua barang pada Faktur Z yang dipilih sudah sepenuhnya dipecah.');
            redirect('sales_order/pecah_faktur');
            return;
        }

        // Ambil skema potongan yang dipilih (0, 20, atau 40)
        $raw_pot = $this->input->post('pakai_potongan_20');
        if ($raw_pot === null || $raw_pot === '') {
            $raw_pot = $this->input->get('pakai_potongan_20');
        }
        $skema_potongan = ((string)$raw_pot === '40') ? 40 : (((string)$raw_pot === '0') ? 0 : 20);
        $disc_factor = ($skema_potongan === 40) ? 0.6 : (($skema_potongan === 0) ? 1.0 : 0.8);

        // Hitung estimasi total nilai netto pool untuk menentukan rekomendasi jumlah pecahan (plafon 25jt)
        $total_pool_netto = 0.0;
        foreach ($pool_items as $pit) {
            $p_hrg = round((float)$pit['hrg_satuan'] * $disc_factor, 2);
            $p_disc = (float)($pit['disc'] ?? 0);
            if ($p_disc < 100) {
                $p_disc_rate = ($p_disc > 1) ? ($p_disc / 100) : $p_disc;
                $total_pool_netto += ((float)$pit['remaining_qty'] * $p_hrg) * (1 - $p_disc_rate);
            }
        }
        if ($jumlah_pecah <= 0) {
            $jumlah_pecah = max(1, (int)ceil($total_pool_netto / 25000000));
        }

        // Kumpulkan data kios induk dari Faktur Z yang dipilih
        $kios_induk_map = [];
        $kios_names = [];
        foreach ($parent_fakturs as $pf) {
            $kd = $pf['kd_customer'];
            $c_db = $this->db->get_where('tb_customer', ['kd_customer' => $kd])->row_array();
            $toko_name = !empty($c_db['nama_kios']) ? $c_db['nama_kios'] : $pf['customer_name'];
            $kios_induk_map[$kd] = $toko_name;
            $kios_names[$toko_name] = true;
        }

        // Ambil customer acak yang terikat pada kios-kios induk ini
        $customers_acak = [];
        foreach ($kios_induk_map as $kd => $toko) {
            $res = $this->M_SalesOrder->get_customers_acak_by_kios($toko, $kd);
            foreach ($res as $ca) {
                $customers_acak[$ca['kd_customer']] = $ca;
            }
        }

        if (!empty($customers_acak)) {
            $customers = array_values($customers_acak);
            $is_customer_acak = true;
        } else {
            $customers = $this->M_SalesOrder->get_customers();
            $is_customer_acak = false;
        }

        // Cek apakah mode auto-split aktif (misal dari tombol Pecahkan Semua Kios)
        $should_auto_prefill = $this->input->post('auto_split') || $this->input->get('auto_split') || $this->input->post('max_nominal') || $this->input->get('max_nominal');
        $pre_allocated_splits = [];
        $is_auto_prefilled = false;
        $max_plafon = (float)($this->input->post('max_nominal') ?: $this->input->get('max_nominal') ?: 25000000);
        if ($max_plafon <= 0) $max_plafon = 25000000;

        if ($should_auto_prefill) {
            $contact_idx = 0;
            // Generate bucket per Faktur Z induk secara TERISOLASI
            foreach ($parent_fakturs as $pid => $pf) {
                // Kumpulkan item milik faktur induk ini
                $pf_items = [];
                foreach ($pool_items as $d_id => $it) {
                    if ((int)$it['parent_id_faktur'] === (int)$pid) {
                        $pf_items[$d_id] = $it;
                    }
                }
                if (empty($pf_items)) continue;

                $current_bucket = [
                    'items'            => [],
                    'total_nominal'    => 0.0,
                    'total_qty'        => 0.0,
                    'parent_id_faktur'    => $pf['id_faktur'],
                    'parent_no_faktur'    => $pf['no_faktur'],
                    'tanggal_faktur'      => $pf['tanggal_faktur'] ?? null,
                    'tanggal_jatuh_tempo' => $pf['tanggal_jatuh_tempo'] ?? null
                ];

                foreach ($pf_items as $d_id => $it) {
                    $qty_remaining = (float)$it['remaining_qty'];
                    $hrg_satuan_pecah = round((float)$it['hrg_satuan'] * $disc_factor, 2);
                    $disc = (float)($it['disc'] ?? 0);
                    $effective_unit_price = round($hrg_satuan_pecah * (1 - ($disc / 100)), 2);

                    while ($qty_remaining > 0.0001) {
                        $remaining_budget = $max_plafon - $current_bucket['total_nominal'];
                        if ($remaining_budget <= 0.01 && !empty($current_bucket['items'])) {
                            $pre_allocated_splits[] = $current_bucket;
                            $current_bucket = [
                                'items'            => [],
                                'total_nominal'    => 0.0,
                                'total_qty'        => 0.0,
                                'parent_id_faktur'    => $pf['id_faktur'],
                    'parent_no_faktur'    => $pf['no_faktur'],
                    'tanggal_faktur'      => $pf['tanggal_faktur'] ?? null,
                    'tanggal_jatuh_tempo' => $pf['tanggal_jatuh_tempo'] ?? null
                            ];
                            $remaining_budget = $max_plafon;
                        }

                        $fit_qty = ($effective_unit_price <= 0.01) ? $qty_remaining : floor($remaining_budget / $effective_unit_price);

                        if ($fit_qty >= $qty_remaining) {
                            $alloc_qty = $qty_remaining;
                            $subtotal = round($alloc_qty * $effective_unit_price, 2);
                            $current_bucket['items'][$d_id] = [
                                'qty'         => $alloc_qty,
                                'hrg_satuan'  => $hrg_satuan_pecah,
                                'total_harga' => $subtotal
                            ];
                            $current_bucket['total_nominal'] += $subtotal;
                            $current_bucket['total_qty']     += $alloc_qty;
                            $qty_remaining = 0;
                        } elseif ($fit_qty > 0) {
                            $alloc_qty = $fit_qty;
                            $subtotal = round($alloc_qty * $effective_unit_price, 2);
                            $current_bucket['items'][$d_id] = [
                                'qty'         => $alloc_qty,
                                'hrg_satuan'  => $hrg_satuan_pecah,
                                'total_harga' => $subtotal
                            ];
                            $current_bucket['total_nominal'] += $subtotal;
                            $current_bucket['total_qty']     += $alloc_qty;
                            $qty_remaining -= $alloc_qty;

                            $pre_allocated_splits[] = $current_bucket;
                            $current_bucket = [
                                'items'            => [],
                                'total_nominal'    => 0.0,
                                'total_qty'        => 0.0,
                                'parent_id_faktur'    => $pf['id_faktur'],
                    'parent_no_faktur'    => $pf['no_faktur'],
                    'tanggal_faktur'      => $pf['tanggal_faktur'] ?? null,
                    'tanggal_jatuh_tempo' => $pf['tanggal_jatuh_tempo'] ?? null
                            ];
                        } else {
                            if (!empty($current_bucket['items'])) {
                                $pre_allocated_splits[] = $current_bucket;
                                $current_bucket = [
                                    'items'            => [],
                                    'total_nominal'    => 0.0,
                                    'total_qty'        => 0.0,
                                    'parent_id_faktur'    => $pf['id_faktur'],
                    'parent_no_faktur'    => $pf['no_faktur'],
                    'tanggal_faktur'      => $pf['tanggal_faktur'] ?? null,
                    'tanggal_jatuh_tempo' => $pf['tanggal_jatuh_tempo'] ?? null
                                ];
                            } else {
                                $alloc_qty = min(1.0, $qty_remaining);
                                $subtotal = round($alloc_qty * $effective_unit_price, 2);
                                $current_bucket['items'][$d_id] = [
                                    'qty'         => $alloc_qty,
                                    'hrg_satuan'  => $hrg_satuan_pecah,
                                    'total_harga' => $subtotal
                                ];
                                $current_bucket['total_nominal'] += $subtotal;
                                $current_bucket['total_qty']     += $alloc_qty;
                                $qty_remaining -= $alloc_qty;

                                $pre_allocated_splits[] = $current_bucket;
                                $current_bucket = [
                                    'items'            => [],
                                    'total_nominal'    => 0.0,
                                    'total_qty'        => 0.0,
                                    'parent_id_faktur'    => $pf['id_faktur'],
                    'parent_no_faktur'    => $pf['no_faktur'],
                    'tanggal_faktur'      => $pf['tanggal_faktur'] ?? null,
                    'tanggal_jatuh_tempo' => $pf['tanggal_jatuh_tempo'] ?? null
                                ];
                            }
                        }
                    }
                }

                if (!empty($current_bucket['items'])) {
                    $pre_allocated_splits[] = $current_bucket;
                }
            }

            if (!empty($pre_allocated_splits)) {
                $is_auto_prefilled = true;

                // Prioritaskan kontak person yang belum mencapai limit 250 juta untuk rotasi auto-fill
                $available_customers = array_values(array_filter($customers, function($c) {
                    return empty($c['is_limit_reached']) && (float)($c['total_nominal_pecah'] ?? 0) < M_SalesOrder::LIMIT_KONTAK_PERSON_FAKTUR_H;
                }));
                if (empty($available_customers)) {
                    $available_customers = $customers;
                }

                // Lacak sisa kuota berjalan tiap kontak selama alokasi
                $cust_sisa_pool = [];
                foreach ($available_customers as $c) {
                    $sisa_h = isset($c['sisa_limit_h'])
                        ? (float)$c['sisa_limit_h']
                        : max(0.0, M_SalesOrder::LIMIT_KONTAK_PERSON_FAKTUR_H - (float)($c['total_nominal_pecah'] ?? 0));
                    $cust_sisa_pool[$c['kd_customer']] = [
                        'customer' => $c,
                        'sisa'     => $sisa_h
                    ];
                }

                $buckets_queue = $pre_allocated_splits;
                $final_allocated_splits = [];

                // Lakukan Best-Fit Decreasing Allocation dengan Adaptive Sub-Bucket Fitting
                while (!empty($buckets_queue)) {
                    // Urutkan bucket dari nominal terbesar
                    usort($buckets_queue, function($a, $b) {
                        return ($b['total_nominal'] <=> $a['total_nominal']);
                    });

                    $bkt = array_shift($buckets_queue);
                    $nom = (float)($bkt['total_nominal'] ?? 0);

                    // Cari customer yang sisa kuotanya mencukupi dan saat ini paling besar
                    $best_kd = null;
                    $max_sisa = -1;
                    foreach ($cust_sisa_pool as $kd => $cp) {
                        if (($cp['sisa'] + 0.01) >= $nom) {
                            if ($cp['sisa'] > $max_sisa) {
                                $max_sisa = $cp['sisa'];
                                $best_kd = $kd;
                            }
                        }
                    }

                    if ($best_kd) {
                        // Pasangkan ke customer ini
                        $bkt['kd_customer'] = $best_kd;
                        $cust_sisa_pool[$best_kd]['sisa'] = max(0.0, $cust_sisa_pool[$best_kd]['sisa'] - $nom);
                        $final_allocated_splits[] = $bkt;
                    } else {
                        // Tidak ada customer yang sisa kuotanya cukup untuk nominal bucket ini utuh.
                        // Cari customer yang masih memiliki sisa kuota terbesar (> 0)
                        $avail_kd = null;
                        $highest_sisa = -1;
                        foreach ($cust_sisa_pool as $kd => $cp) {
                            if ($cp['sisa'] > $highest_sisa) {
                                $highest_sisa = $cp['sisa'];
                                $avail_kd = $kd;
                            }
                        }

                        // Jika masih ada customer dengan sisa kuota yang layak (minimal 500rb), pecah bucket ini menjadi 2
                        if ($avail_kd && $highest_sisa >= 500000 && count($bkt['items']) > 0) {
                            $sub_bkt1 = [
                                'items'               => [],
                                'total_nominal'       => 0.0,
                                'total_qty'           => 0.0,
                                'parent_id_faktur'    => $bkt['parent_id_faktur'] ?? null,
                                'parent_no_faktur'    => $bkt['parent_no_faktur'] ?? null,
                                'tanggal_faktur'      => $bkt['tanggal_faktur'] ?? null,
                                'tanggal_jatuh_tempo' => $bkt['tanggal_jatuh_tempo'] ?? null
                            ];
                            $sub_bkt2 = [
                                'items'               => [],
                                'total_nominal'       => 0.0,
                                'total_qty'           => 0.0,
                                'parent_id_faktur'    => $bkt['parent_id_faktur'] ?? null,
                                'parent_no_faktur'    => $bkt['parent_no_faktur'] ?? null,
                                'tanggal_faktur'      => $bkt['tanggal_faktur'] ?? null,
                                'tanggal_jatuh_tempo' => $bkt['tanggal_jatuh_tempo'] ?? null
                            ];

                            $budget1 = $highest_sisa;
                            foreach ($bkt['items'] as $did => $it) {
                                $q = (float)($it['qty'] ?? 0);
                                if ($q <= 0.0001) continue;
                                $u_price = (float)($it['total_harga'] ?? 0) / $q;
                                $rem_b1 = $budget1 - $sub_bkt1['total_nominal'];
                                $fit1 = ($u_price > 0.01) ? floor($rem_b1 / $u_price) : $q;

                                if ($fit1 >= $q) {
                                    $sub_bkt1['items'][$did] = $it;
                                    $sub_bkt1['total_nominal'] += (float)$it['total_harga'];
                                    $sub_bkt1['total_qty']     += $q;
                                } elseif ($fit1 > 0) {
                                    $sub1 = round($fit1 * $u_price, 2);
                                    $sub_bkt1['items'][$did] = [
                                        'qty'         => $fit1,
                                        'hrg_satuan'  => $it['hrg_satuan'],
                                        'total_harga' => $sub1
                                    ];
                                    $sub_bkt1['total_nominal'] += $sub1;
                                    $sub_bkt1['total_qty']     += $fit1;

                                    $rem_q = $q - $fit1;
                                    $sub2 = round($rem_q * $u_price, 2);
                                    $sub_bkt2['items'][$did] = [
                                        'qty'         => $rem_q,
                                        'hrg_satuan'  => $it['hrg_satuan'],
                                        'total_harga' => $sub2
                                    ];
                                    $sub_bkt2['total_nominal'] += $sub2;
                                    $sub_bkt2['total_qty']     += $rem_q;
                                } else {
                                    $sub_bkt2['items'][$did] = $it;
                                    $sub_bkt2['total_nominal'] += (float)$it['total_harga'];
                                    $sub_bkt2['total_qty']     += $q;
                                }
                            }

                            if (!empty($sub_bkt1['items'])) {
                                $sub_bkt1['kd_customer'] = $avail_kd;
                                $cust_sisa_pool[$avail_kd]['sisa'] = max(0.0, $cust_sisa_pool[$avail_kd]['sisa'] - $sub_bkt1['total_nominal']);
                                $final_allocated_splits[] = $sub_bkt1;
                            }
                            if (!empty($sub_bkt2['items'])) {
                                $buckets_queue[] = $sub_bkt2;
                            }
                        } else {
                            // Jika kuota seluruh customer sudah habis, tetap masukkan bucket ini dengan customer fallback
                            $fallback_cand = !empty($available_customers[0]['kd_customer']) ? $available_customers[0]['kd_customer'] : '';
                            $bkt['kd_customer'] = $fallback_cand;
                            $final_allocated_splits[] = $bkt;
                        }
                    }
                }

                $pre_allocated_splits = $final_allocated_splits;
                $jumlah_pecah = count($pre_allocated_splits);
            }
        }

        $kd_kios = $this->input->post('kd_kios') ?: $this->input->get('kd_kios');
        $back_url = !empty($kd_kios) ? base_url('sales_order/pecah_faktur_kios/' . $kd_kios) : base_url('sales_order/pecah_faktur');

        $data['page_title']           = 'KARISMA - Pecah Faktur Z Sekaligus (' . count($parent_fakturs) . ' Faktur)';
        $data['parent_fakturs']       = $parent_fakturs;
        $data['pool_items']           = $pool_items;
        $data['total_pool_qty']       = $total_pool_qty;
        $data['jumlah_pecah']         = $jumlah_pecah;
        $data['customers']            = $customers;
        $data['is_customer_acak']     = $is_customer_acak;
        $data['kios_induk_names']     = implode(', ', array_keys($kios_names));
        $data['back_url']             = $back_url;
        $data['pre_allocated_splits'] = $pre_allocated_splits;
        $data['is_auto_prefilled']     = $is_auto_prefilled;
        $data['max_plafon']           = $max_plafon;
        $data['pakai_potongan_20']    = $skema_potongan;

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/faktur_split_batch_form.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function simpan_split_faktur_batch()
    {
        // Pemrosesan batch membuat beberapa faktur dan jurnal dalam satu permintaan.
        // Samakan batas memori dengan halaman batch agar proses tidak berhenti di tengah.
        @ini_set('memory_limit', '512M');

        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        $this->_ensureFakturPaymentInfoColumns();
        $this->M_SalesOrder->ensure_faktur_z_pecah_tables();

        $post = $this->input->post(null, false);
        $parent_ids = $post['parent_ids'] ?? [];
        $splits     = $post['splits'] ?? [];

        if (empty($parent_ids) || empty($splits)) {
            $this->session->set_flashdata('error', 'Data pemecahan faktur tidak lengkap.');
            redirect('sales_order/pecah_faktur');
            return;
        }

        // Ambil data parent faktur
        $parent_fakturs = [];
        foreach ($parent_ids as $pid) {
            $f = $this->M_SalesOrder->get_faktur($pid);
            if ($f && empty($f['parent_id_faktur'])) {
                $parent_fakturs[$pid] = $f;
            }
        }

        if (empty($parent_fakturs)) {
            $this->session->set_flashdata('error', 'Faktur Z sumber tidak valid.');
            redirect('sales_order/pecah_faktur');
            return;
        }

        // Ambil data item detail
        $parent_details = [];
        $allocated_map = [];

        $child_allocations = $this->db->select('parent_id_faktur, id_so_detail, kd_barang, no_lot, expired_date, SUM(qty) as qty_allocated')
            ->from('tbso_faktur_z_pecah_detail')
            ->where_in('parent_id_faktur', array_keys($parent_fakturs))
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

        foreach ($parent_fakturs as $pid => $pf) {
            $details = $this->M_SalesOrder->get_faktur_detail($pid);
            foreach ($details as $d) {
                $key = implode('|', [
                    $d['id_so_detail'],
                    $d['kd_barang'],
                    (string)$d['no_lot'],
                    $d['expired_date']
                ]);
                $allocated = $allocated_map[$pid][$key] ?? 0.0;
                $remaining = max(0.0, (float)$d['qty'] - $allocated);
                $d['parent_no_faktur'] = $pf['no_faktur'];
                $d['remaining_qty']    = $remaining;
                $parent_details[$d['id']] = $d;
            }
        }

        $total_requested_per_item = [];
        $batch_allocated_nominal_per_cust = [];
        $validation_errors = [];

        // Kumpulkan customer acak yang valid untuk parent faktur terpilih
        $allowed_acak_map = [];
        $allowed_kios_names = [];
        foreach ($parent_fakturs as $pf) {
            $kd = $pf['kd_customer'];
            $c_db = $this->db->get_where('tb_customer', ['kd_customer' => $kd])->row_array();
            $toko_name = !empty($c_db['nama_kios']) ? $c_db['nama_kios'] : $pf['customer_name'];
            $allowed_kios_names[$toko_name] = true;
            $res = $this->M_SalesOrder->get_customers_acak_by_kios($toko_name, $kd);
            foreach ($res as $ca) {
                $allowed_acak_map[$ca['kd_customer']] = $ca;
            }
        }

        $raw_pot = $this->input->post('pakai_potongan_20');
        if ($raw_pot === null || $raw_pot === '') {
            $raw_pot = $this->input->get('pakai_potongan_20');
        }
        $skema_potongan = ((string)$raw_pot === '40') ? 40 : (((string)$raw_pot === '0') ? 0 : 20);
        $disc_factor = ($skema_potongan === 40) ? 0.6 : (($skema_potongan === 0) ? 1.0 : 0.8);

        foreach ($splits as $s_idx => $s) {
            $kd_cust = trim((string)($s['kd_customer'] ?? ''));
            $items = $s['items'] ?? [];

            $has_item = false;
            $slot_nominal = 0.0;
            foreach ($items as $detail_id => $it) {
                $qty = (float)($it['qty'] ?? 0);
                if ($qty > 0.0001) {
                    $has_item = true;
                    if (!isset($total_requested_per_item[$detail_id])) {
                        $total_requested_per_item[$detail_id] = 0.0;
                    }
                    $total_requested_per_item[$detail_id] += $qty;

                    if (isset($parent_details[$detail_id])) {
                        $pd = $parent_details[$detail_id];
                        $hrg_satuan_pecah = isset($it['hrg_satuan']) && is_numeric($it['hrg_satuan'])
                            ? (float)$it['hrg_satuan']
                            : round((float)$pd['hrg_satuan'] * $disc_factor, 2);
                        $disc = (float)($pd['disc'] ?? 0);
                        $effective_unit_price = round($hrg_satuan_pecah * (1 - ($disc / 100)), 2);
                        $slot_nominal += round($qty * $effective_unit_price, 2);
                    }
                }
            }

            if ($has_item) {
                if (empty($kd_cust)) {
                    $validation_errors[] = "Slot Pecahan #" . ($s_idx + 1) . " memiliki alokasi barang namun belum memilih Customer.";
                } elseif (!empty($allowed_acak_map) && !isset($allowed_acak_map[$kd_cust])) {
                    $validation_errors[] = "Slot Pecahan #" . ($s_idx + 1) . ": Customer Penerima (" . htmlspecialchars($kd_cust) . ") bukan kontak person milik kios (" . implode(', ', array_keys($allowed_kios_names)) . "). Pastikan customer tidak tertukar!";
                } else {
                    if (!isset($batch_allocated_nominal_per_cust[$kd_cust])) {
                        $batch_allocated_nominal_per_cust[$kd_cust] = 0.0;
                    }
                    $batch_allocated_nominal_per_cust[$kd_cust] += $slot_nominal;
                }
            }
        }

        // Cek validasi batas maksimal limit 250 Juta per kontak person
        foreach ($batch_allocated_nominal_per_cust as $kd_c => $nom_added) {
            $limit_check = $this->M_SalesOrder->check_kontak_person_limit($kd_c, $nom_added);
            if (!$limit_check['is_allowed']) {
                $validation_errors[] = $limit_check['message'];
            }
        }

        foreach ($total_requested_per_item as $detail_id => $req_qty) {
            if (isset($parent_details[$detail_id])) {
                $max_available = (float)$parent_details[$detail_id]['remaining_qty'];
                if ($req_qty > ($max_available + 0.001)) {
                    $validation_errors[] = "Total alokasi untuk <b>" . htmlspecialchars($parent_details[$detail_id]['nama_barang']) . "</b> (" . number_format($req_qty) . ") melebihi sisa stok yang tersedia (" . number_format($max_available) . ").";
                }
            }
        }

        if (!empty($validation_errors)) {
            $this->session->set_flashdata('error', 'Validasi gagal:<br>&bull; ' . implode('<br>&bull; ', $validation_errors));
            redirect('sales_order/split_faktur_batch?id_faktur=' . implode(',', array_keys($parent_fakturs)) . '&jumlah_pecah=' . count($splits) . '&pakai_potongan_20=' . $skema_potongan);
            return;
        }

        $username = $this->_getUsername();
        try {
            $result = $this->M_SalesOrder->proses_split_faktur_batch($parent_fakturs, $parent_details, $splits, $username, $skema_potongan);
        } catch (\Throwable $e) {
            $this->session->set_flashdata('error', 'Terjadi kesalahan saat memproses pemecahan faktur: ' . htmlspecialchars($e->getMessage()));
            redirect('sales_order/split_faktur_batch?id_faktur=' . implode(',', array_keys($parent_fakturs)) . '&jumlah_pecah=' . count($splits) . '&pakai_potongan_20=' . $skema_potongan);
            return;
        }

        if (!empty($result['success'])) {
            $this->session->set_flashdata('success', 'Berhasil membuat <b>' . $result['total_created'] . ' Faktur Pecahan (Kode H)</b> dari Faktur Z yang dipilih.');
            redirect('sales_order/pecah_faktur');
        } else {
            $this->session->set_flashdata('error', 'Gagal memproses pemecahan massal. Pastikan minimal 1 pecahan memiliki alokasi barang dan customer.');
            redirect('sales_order/split_faktur_batch?id_faktur=' . implode(',', array_keys($parent_fakturs)) . '&jumlah_pecah=' . count($splits) . '&pakai_potongan_20=' . $skema_potongan);
        }
    }

    public function detail_faktur_pecah($id_pecah)
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        if ($this->input->get('print') == '1') {
            return $this->cetak_faktur_pecah($id_pecah);
        }

        $faktur = $this->M_SalesOrder->get_faktur_pecah_h($id_pecah);
        if (!$faktur) show_404();

        $details = $this->M_SalesOrder->get_faktur_pecah_h_detail($faktur['id_pecah']);
        $parent_faktur = $this->M_SalesOrder->get_faktur($faktur['parent_id_faktur']);

        $data['page_title']    = 'KARISMA - Faktur Pecahan ' . $faktur['no_faktur'];
        $data['faktur']        = $faktur;
        $data['details']       = $details;
        $data['parent_faktur'] = $parent_faktur;
        $data['back_url']      = base_url('sales_order/pecah_faktur');

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/faktur_pecah_detail.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    /**
     * Cetak Faktur Pecahan Kode H khusus printer dot-matrix Epson LX-310 (1 Faktur)
     * Menggunakan ukuran kertas continuous form setengah A4 (21 cm x 14 cm)
     */
    public function cetak_faktur_pecah($id_pecah)
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        $faktur = $this->M_SalesOrder->get_faktur_pecah_h($id_pecah);
        if (!$faktur) show_404();

        $details = $this->M_SalesOrder->get_faktur_pecah_h_detail($faktur['id_pecah']);
        $parent_faktur = $this->M_SalesOrder->get_faktur($faktur['parent_id_faktur']);

        $grand_total = 0;
        foreach ($details as $d) {
            $grand_total += (float)($d['total_harga'] ?? 0);
        }

        $data['page_title']       = 'Cetak Faktur ' . $faktur['no_faktur'];
        $data['list_faktur']      = [
            [
                'faktur'        => $faktur,
                'details'       => $details,
                'parent_faktur' => $parent_faktur,
                'grand_total'   => $grand_total
            ]
        ];
        $data['total_all_grand']  = $grand_total;
        $data['is_batch_print']   = false;

        $this->load->view('content/sales/faktur_pecah_print_lx310.php', $data);
    }

    /**
     * Cetak Banyak Faktur Pecahan Sekaligus (Batch / Bulk Print) untuk Printer Dot-Matrix Epson LX-310
     * Mencetak halaman bersambung (continuous form) 21 cm x 14 cm per faktur.
     */
    public function cetak_semua_faktur_pecah()
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        $id_pecah_raw = $this->input->post('id_pecah') ?: $this->input->get('id_pecah');
        $parent_id    = $this->input->get('parent_id_faktur') ?: $this->input->post('parent_id_faktur');
        $kd_customer  = $this->input->get('kd_customer') ?: $this->input->post('kd_customer');
        $date1        = $this->input->get('date1') ?: $this->input->post('date1');
        $date2        = $this->input->get('date2') ?: $this->input->post('date2');
        $search       = $this->input->get('search') ?: $this->input->post('search');

        $ids = [];
        if (is_array($id_pecah_raw)) {
            $ids = array_filter(array_map('intval', $id_pecah_raw));
        } elseif (is_string($id_pecah_raw) && trim($id_pecah_raw) !== '') {
            $ids = array_filter(array_map('intval', explode(',', $id_pecah_raw)));
        }

        $this->M_SalesOrder->ensure_faktur_z_pecah_tables();
        $this->M_SalesOrder->ensure_customer_acak_table();

        $this->db->select('p.id_pecah')->from('tbso_faktur_z_pecah p');
        $this->db->join('tbso_faktur_penjualan fz', 'fz.id_faktur = p.parent_id_faktur', 'left');
        $this->db->join('tb_customer_acak ca', 'ca.kd_customer = p.kd_customer', 'left');
        $this->db->where('p.status !=', 'cancelled');

        if (!empty($ids)) {
            $this->db->where_in('p.id_pecah', $ids);
        } else {
            if (!empty($parent_id)) {
                $this->db->where('p.parent_id_faktur', (int)$parent_id);
            }
            if (!empty($kd_customer)) {
                $this->db->group_start();
                $this->db->where('fz.kd_customer', $kd_customer);
                $this->db->or_where('p.kd_customer', $kd_customer);
                $this->db->or_where('ca.kd_customer', $kd_customer);
                $this->db->or_where('ca.kd_customer_induk', $kd_customer);
                $this->db->group_end();
            }
            if (!empty($date1)) {
                $this->db->group_start();
                $this->db->where('p.tanggal_faktur >=', $date1);
                $this->db->or_where('fz.tanggal_faktur >=', $date1);
                $this->db->group_end();
            }
            if (!empty($date2)) {
                $this->db->group_start();
                $this->db->where('p.tanggal_faktur <=', $date2);
                $this->db->or_where('fz.tanggal_faktur <=', $date2);
                $this->db->group_end();
            }
            if (!empty($search)) {
                $s = trim($search);
                $this->db->group_start();
                $this->db->like('p.no_faktur', $s);
                $this->db->or_like('p.parent_no_faktur', $s);
                $this->db->or_like('p.customer_name', $s);
                $this->db->or_like('ca.kontak_person', $s);
                $this->db->or_like('ca.nama_toko', $s);
                $this->db->group_end();
            }
        }

        $this->db->group_by('p.id_pecah');
        $this->db->order_by('p.id_pecah', 'ASC');
        $faktur_rows = $this->db->get()->result_array();

        if (empty($faktur_rows)) {
            echo "<!DOCTYPE html><html><head><meta charset='utf-8'><title>Cetak Faktur</title><link rel='stylesheet' href='" . base_url('assets/plugins/bootstrap/css/bootstrap.min.css') . "'></head><body class='bg-light text-center p-5'>";
            echo "<div class='card shadow-sm p-4 mx-auto' style='max-width:550px;'>";
            echo "<h4 class='text-dark font-weight-bold mb-3'>Tidak Ada Faktur Pecahan (Kode H)</h4>";
            echo "<p class='text-muted mb-4'>Tidak ditemukan faktur pecahan Kode H yang sesuai dengan kriteria yang dipilih.</p>";
            echo "<div><a href='javascript:window.close()' class='btn btn-secondary btn-sm mr-2'>Tutup Jendela</a> ";
            echo "<a href='" . base_url('sales_order/pecah_faktur#content-faktur-h') . "' class='btn btn-primary btn-sm'>Buka Daftar Faktur H</a></div>";
            echo "</div></body></html>";
            return;
        }

        $list_faktur = [];
        $total_all_grand = 0;
        foreach ($faktur_rows as $row) {
            $f = $this->M_SalesOrder->get_faktur_pecah_h($row['id_pecah']);
            if (!$f) continue;

            $details = $this->M_SalesOrder->get_faktur_pecah_h_detail($f['id_pecah']);
            $parent_faktur = $this->M_SalesOrder->get_faktur($f['parent_id_faktur']);

            $grand_total = 0;
            foreach ($details as $d) {
                $grand_total += (float)($d['total_harga'] ?? 0);
            }
            $total_all_grand += $grand_total;

            $list_faktur[] = [
                'faktur'        => $f,
                'details'       => $details,
                'parent_faktur' => $parent_faktur,
                'grand_total'   => $grand_total
            ];
        }

        $data['page_title']      = 'Cetak ' . count($list_faktur) . ' Faktur Pecahan H (LX-310)';
        $data['list_faktur']     = $list_faktur;
        $data['total_all_grand'] = $total_all_grand;
        $data['is_batch_print']  = true;

        $this->load->view('content/sales/faktur_pecah_print_lx310.php', $data);
    }

    /**
     * Membatalkan / menghapus (unpost) 1 faktur pecahan (Kode H) dan mengembalikan kuantitas barang ke faktur induk.
     */
    public function hapus_faktur_pecah($id_pecah = null)
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        if (empty($id_pecah)) {
            redirect('sales_order/pecah_faktur#content-faktur-h');
            return;
        }

        $faktur_pecah = $this->M_SalesOrder->get_faktur_pecah_h($id_pecah);
        if (!$faktur_pecah) {
            $this->session->set_flashdata('error', 'Faktur pecahan tidak ditemukan.');
            redirect('sales_order/pecah_faktur#content-faktur-h');
            return;
        }

        $parent_id = (int)$faktur_pecah['parent_id_faktur'];
        $no_pecah  = $faktur_pecah['no_faktur'];
        $username  = $this->_getUsername();

        $this->load->model('M_Journal');
        $this->_deleteJurnalPelunasanFakturHPecah($faktur_pecah);
        $this->M_Journal->delete_jurnal_penjualan_faktur_h($id_pecah);

        $this->db->delete('tbso_faktur_z_pecah_detail', ['id_pecah' => $id_pecah]);
        $this->db->delete('tbso_faktur_z_pecah', ['id_pecah' => $id_pecah]);

        $remaining_child = $this->db->get_where('tbso_faktur_z_pecah', ['parent_id_faktur' => $parent_id])->num_rows();
        if ($remaining_child === 0) {
            $this->db->where('id_faktur', $parent_id)->update('tbso_faktur_penjualan', ['is_split_parent' => 0]);
            if (!empty($faktur_pecah['parent_no_faktur'])) {
                $this->M_Journal->restore_jurnal_faktur_z_induk($faktur_pecah['parent_no_faktur']);
            }
        }

        // Catat aktivitas unpost
        $this->load->model('M_ActivityLog');
        $this->M_ActivityLog->log(
            $faktur_pecah['no_so'] ?? '-',
            $no_pecah,
            'UNPOST_FAKTUR_PECAHAN_H',
            'Faktur pecahan ' . $no_pecah . ' di-unpost / dibatalkan oleh ' . $username . '. Kuantitas dikembalikan ke Faktur Z ' . ($faktur_pecah['parent_no_faktur'] ?? '-'),
            $username
        );

        $this->session->set_flashdata('success', "Faktur pecahan <strong>" . htmlspecialchars($no_pecah) . "</strong> berhasil di-unpost / dibatalkan. Kuantitas barang telah dikembalikan ke Faktur Z Induk.");

        $referer = $this->input->server('HTTP_REFERER');
        if (!empty($referer)) {
            redirect($referer);
            return;
        }

        redirect('sales_order/pecah_faktur#content-faktur-h');
    }

    /** Menghapus Faktur Z induk yang belum pernah dipecah. */
    public function hapus_faktur_z($id_faktur = null)
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        $kd_customer = trim((string)$this->input->post('kd_customer', true));
        if ($this->input->method(true) !== 'POST' || !ctype_digit((string)$id_faktur) || (int)$id_faktur <= 0) {
            $this->session->set_flashdata('error', 'Permintaan penghapusan Faktur Z tidak valid.');
            redirect('sales_order/pecah_faktur');
            return;
        }

        $faktur = $this->M_SalesOrder->get_faktur((int)$id_faktur);
        if (!$faktur) {
            $this->session->set_flashdata('error', 'Faktur Z tidak ditemukan.');
            redirect('sales_order/pecah_faktur');
            return;
        }

        $so = $this->M_SalesOrder->get_so($faktur['id_so']);
        $is_faktur_z = !empty($so['is_faktur_z']) || stripos((string)$faktur['no_faktur'], 'Z') === 0;
        $has_children = $this->db->where('parent_id_faktur', (int)$id_faktur)
            ->count_all_results('tbso_faktur_z_pecah') > 0;
        if (!$is_faktur_z || !empty($faktur['parent_id_faktur']) || !empty($faktur['is_split_parent']) || $has_children) {
            $this->session->set_flashdata('error', 'Hanya Faktur Z induk yang belum dipecah yang dapat dihapus.');
            redirect('sales_order/pecah_faktur_kios/' . rawurlencode($kd_customer ?: ($faktur['kd_customer'] ?? '')));
            return;
        }

        if (!$this->_canAccessSo($so)) {
            $this->_denySoAccess();
            return;
        }

        $this->db->trans_start();
        $this->db->delete('tbso_faktur_detail', ['id_faktur' => (int)$id_faktur]);
        $this->db->delete('tbso_faktur_penjualan', ['id_faktur' => (int)$id_faktur]);
        if (strtoupper((string)($faktur['so_source'] ?? '')) === 'EXTERNAL_Z'
            && strtoupper((string)($so['so_source'] ?? '')) === 'EXTERNAL_Z') {
            $this->db->delete('tbso_sales_order_detail', ['id_so' => (int)$faktur['id_so']]);
            $this->db->delete('tbso_sales_order', ['id_so' => (int)$faktur['id_so']]);
        }
        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            $this->session->set_flashdata('error', 'Faktur Z gagal dihapus. Periksa relasi data terkait terlebih dahulu.');
        } else {
            $this->session->set_flashdata('success', 'Faktur Z <strong>' . htmlspecialchars($faktur['no_faktur']) . '</strong> berhasil dihapus.');
        }

        $redirect_customer = $kd_customer ?: ($faktur['kd_customer'] ?? '');
        redirect($redirect_customer !== ''
            ? 'sales_order/pecah_faktur_kios/' . rawurlencode($redirect_customer)
            : 'sales_order/pecah_faktur');
    }

    /**
     * Membatalkan / menghapus (unpost) beberapa atau seluruh faktur pecahan (Kode H) sekaligus.
     */
    public function unpost_faktur_pecah_batch()
    {
        if (!$this->session->userdata('logged_in')) {
            if ($this->input->is_ajax_request()) {
                echo json_encode(['status' => false, 'message' => 'Sesi login telah berakhir.']);
                return;
            }
            redirect('Auth');
            return;
        }

        $id_pecah_raw = $this->input->post('id_pecah') ?: $this->input->post('id_pecah_list');
        $ids = [];
        if (is_array($id_pecah_raw)) {
            $ids = array_filter(array_map('intval', $id_pecah_raw), function($v) { return $v > 0; });
        } elseif (is_string($id_pecah_raw) && trim($id_pecah_raw) !== '') {
            $ids = array_filter(array_map('intval', explode(',', trim($id_pecah_raw))), function($v) { return $v > 0; });
        }

        if (empty($ids)) {
            $msg = 'Pilih minimal 1 faktur pecahan yang ingin di-unpost.';
            if ($this->input->is_ajax_request()) {
                echo json_encode(['status' => false, 'message' => $msg]);
                return;
            }
            $this->session->set_flashdata('error', $msg);
            redirect('sales_order/pecah_faktur#content-faktur-h');
            return;
        }

        // Ambil data faktur pecahan yang akan dibatalkan
        $this->db->select('p.id_pecah, p.no_faktur, p.parent_id_faktur, p.parent_no_faktur, p.no_so');
        $this->db->from('tbso_faktur_z_pecah p');
        $this->db->where_in('p.id_pecah', $ids);
        $fakturs = $this->db->get()->result_array();

        if (empty($fakturs)) {
            $msg = 'Faktur pecahan tidak ditemukan atau sudah dibatalkan sebelumnya.';
            if ($this->input->is_ajax_request()) {
                echo json_encode(['status' => false, 'message' => $msg]);
                return;
            }
            $this->session->set_flashdata('error', $msg);
            redirect('sales_order/pecah_faktur#content-faktur-h');
            return;
        }

        $username = $this->_getUsername();
        $this->load->model('M_ActivityLog');
        $this->load->model('M_Journal');

        $parent_ids = [];
        $unposted_numbers = [];

        $this->db->trans_start();

        foreach ($fakturs as $f) {
            $this->_deleteJurnalPelunasanFakturHPecah($f);
            $this->M_Journal->delete_jurnal_penjualan_faktur_h($f['id_pecah']);
        }

        $target_ids = array_column($fakturs, 'id_pecah');
        $this->db->where_in('id_pecah', $target_ids)->delete('tbso_faktur_z_pecah_detail');
        $this->db->where_in('id_pecah', $target_ids)->delete('tbso_faktur_z_pecah');

        foreach ($fakturs as $f) {
            $parent_ids[$f['parent_id_faktur']] = true;
            $unposted_numbers[] = $f['no_faktur'];

            $this->M_ActivityLog->log(
                $f['no_so'] ?? '-',
                $f['no_faktur'],
                'UNPOST_FAKTUR_PECAHAN_H',
                'Faktur pecahan ' . $f['no_faktur'] . ' di-unpost secara massal oleh ' . $username . '. Kuantitas dikembalikan ke Faktur Z ' . ($f['parent_no_faktur'] ?? '-'),
                $username
            );
        }

        foreach (array_keys($parent_ids) as $parentId) {
            if ($parentId > 0) {
                $remaining = $this->db->get_where('tbso_faktur_z_pecah', ['parent_id_faktur' => $parentId])->num_rows();
                if ($remaining === 0) {
                    $this->db->where('id_faktur', $parentId)->update('tbso_faktur_penjualan', ['is_split_parent' => 0]);
                    $pRow = $this->db->select('no_faktur')->where('id_faktur', $parentId)->get('tbso_faktur_penjualan')->row_array();
                    if ($pRow && !empty($pRow['no_faktur'])) {
                        $this->M_Journal->restore_jurnal_faktur_z_induk($pRow['no_faktur']);
                    }
                }
            }
        }

        $this->db->trans_complete();

        $count = count($fakturs);
        $successMsg = "Berhasil meng-unpost <strong>{$count}</strong> faktur pecahan (Kode H). Seluruh kuantitas barang telah dikembalikan ke Faktur Z Induk terkait.";

        if ($this->input->is_ajax_request()) {
            echo json_encode([
                'status'  => true,
                'message' => $successMsg,
                'count'   => $count
            ]);
            return;
        }

        $this->session->set_flashdata('success', $successMsg);
        redirect('sales_order/pecah_faktur#content-faktur-h');
    }

    /**
     * Mengubah kios / customer pada Faktur Z (koreksi salah input kd_customer saat import).
     * Dapat digunakan untuk 1 faktur maupun beberapa faktur sekaligus (batch).
     */
    public function ubah_customer_faktur_z()
    {
        if (!$this->session->userdata('logged_in')) {
            if ($this->input->is_ajax_request()) {
                echo json_encode(['status' => false, 'message' => 'Sesi login telah berakhir.']);
                return;
            }
            redirect('Auth');
            return;
        }

        $id_faktur_raw = $this->input->post('id_faktur') ?: $this->input->post('id_faktur_list');
        $kd_customer_baru = trim((string)$this->input->post('kd_customer_baru'));

        $ids = [];
        if (is_array($id_faktur_raw)) {
            $ids = array_filter(array_map('intval', $id_faktur_raw), function($v) { return $v > 0; });
        } elseif (is_string($id_faktur_raw) && trim($id_faktur_raw) !== '') {
            $ids = array_filter(array_map('intval', explode(',', trim($id_faktur_raw))), function($v) { return $v > 0; });
        }

        if (empty($ids)) {
            $msg = 'Pilih minimal 1 Faktur Z yang ingin diubah customernya.';
            if ($this->input->is_ajax_request()) {
                echo json_encode(['status' => false, 'message' => $msg]);
                return;
            }
            $this->session->set_flashdata('error', $msg);
            redirect($this->input->server('HTTP_REFERER') ?: 'sales_order/pecah_faktur');
            return;
        }

        if (empty($kd_customer_baru)) {
            $msg = 'Silakan pilih Kios / Customer tujuan yang baru.';
            if ($this->input->is_ajax_request()) {
                echo json_encode(['status' => false, 'message' => $msg]);
                return;
            }
            $this->session->set_flashdata('error', $msg);
            redirect($this->input->server('HTTP_REFERER') ?: 'sales_order/pecah_faktur');
            return;
        }

        // Cek customer baru di tb_customer atau tb_customer_acak
        $cust_baru = $this->db->get_where('tb_customer', ['kd_customer' => $kd_customer_baru])->row_array();
        if (!$cust_baru) {
            $ca_row = $this->db->get_where('tb_customer_acak', ['kd_customer_induk' => $kd_customer_baru])->row_array();
            if ($ca_row) {
                $cust_baru = [
                    'kd_customer'   => $kd_customer_baru,
                    'nama_customer' => $ca_row['nama_toko'],
                    'nama_kios'     => $ca_row['nama_toko'],
                    'kd_rute'       => null
                ];
            }
        }
        if (!$cust_baru) {
            $msg = 'Customer tujuan dengan kode ' . htmlspecialchars($kd_customer_baru) . ' tidak ditemukan di sistem.';
            if ($this->input->is_ajax_request()) {
                echo json_encode(['status' => false, 'message' => $msg]);
                return;
            }
            $this->session->set_flashdata('error', $msg);
            redirect($this->input->server('HTTP_REFERER') ?: 'sales_order/pecah_faktur');
            return;
        }

        // Ambil data faktur yang dituju
        $fakturs = $this->db->select('f.id_faktur, f.no_faktur, f.id_so, f.no_so, f.kd_customer, f.customer_name, f.is_split_parent')
            ->from('tbso_faktur_penjualan f')
            ->where_in('f.id_faktur', $ids)
            ->get()
            ->result_array();

        if (empty($fakturs)) {
            $msg = 'Data faktur tidak ditemukan.';
            if ($this->input->is_ajax_request()) {
                echo json_encode(['status' => false, 'message' => $msg]);
                return;
            }
            $this->session->set_flashdata('error', $msg);
            redirect($this->input->server('HTTP_REFERER') ?: 'sales_order/pecah_faktur');
            return;
        }

        // Validasi: pastikan belum dipecah
        $already_split = [];
        foreach ($fakturs as $f) {
            if (!empty($f['is_split_parent'])) {
                $already_split[] = $f['no_faktur'];
            }
        }
        if (!empty($already_split)) {
            $msg = 'Faktur Z berikut sudah pernah dipecah: ' . implode(', ', $already_split) . '. Harap unpost faktur pecahannya terlebih dahulu sebelum memindahkan customer.';
            if ($this->input->is_ajax_request()) {
                echo json_encode(['status' => false, 'message' => $msg]);
                return;
            }
            $this->session->set_flashdata('error', $msg);
            redirect($this->input->server('HTTP_REFERER') ?: 'sales_order/pecah_faktur');
            return;
        }

        $username = $this->_getUsername();
        $this->load->model('M_ActivityLog');

        $this->db->trans_start();

        $faktur_numbers = [];
        foreach ($fakturs as $f) {
            $old_kd = $f['kd_customer'];
            $old_name = $f['customer_name'];

            $this->db->where('id_faktur', $f['id_faktur'])->update('tbso_faktur_penjualan', [
                'kd_customer'   => $cust_baru['kd_customer'],
                'customer_name' => $cust_baru['nama_customer']
            ]);

            if (!empty($f['id_so'])) {
                $this->db->where('id_so', $f['id_so'])->update('tbso_sales_order', [
                    'kd_customer'   => $cust_baru['kd_customer'],
                    'customer_name' => $cust_baru['nama_customer'],
                    'kd_rute'       => $cust_baru['kd_rute'] ?? null
                ]);
            }

            $this->M_ActivityLog->log(
                $f['no_so'] ?? '-',
                $f['no_faktur'],
                'UBAH_CUSTOMER_FAKTUR_Z',
                'Faktur Z ' . $f['no_faktur'] . ' dipindahkan dari kios ' . $old_kd . ' (' . $old_name . ') ke kios ' . $cust_baru['kd_customer'] . ' (' . $cust_baru['nama_customer'] . ') oleh ' . $username,
                $username,
                'Koreksi salah input kd_customer saat import'
            );

            $faktur_numbers[] = $f['no_faktur'];
        }

        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            $msg = 'Gagal menyimpan perubahan customer faktur Z.';
            if ($this->input->is_ajax_request()) {
                echo json_encode(['status' => false, 'message' => $msg]);
                return;
            }
            $this->session->set_flashdata('error', $msg);
            redirect($this->input->server('HTTP_REFERER') ?: 'sales_order/pecah_faktur');
            return;
        }

        $nama_kios_tujuan = !empty($cust_baru['nama_kios']) ? $cust_baru['nama_kios'] : $cust_baru['nama_customer'];
        $success_msg = '<strong>Berhasil Memindahkan Customer / Kios!</strong><br>' .
            count($faktur_numbers) . ' Faktur Z (' . implode(', ', $faktur_numbers) . ') berhasil dialihkan ke kios <strong>' . 
            htmlspecialchars($nama_kios_tujuan) . ' (' . htmlspecialchars($cust_baru['kd_customer']) . ')</strong>.';

        if ($this->input->is_ajax_request()) {
            echo json_encode([
                'status' => true,
                'message' => $success_msg,
                'target_kd_customer' => $cust_baru['kd_customer'],
                'redirect' => base_url('sales_order/pecah_faktur_kios/' . rawurlencode($cust_baru['kd_customer']))
            ]);
            return;
        }

        $this->session->set_flashdata('success', $success_msg);

        // Redirect ke kios tujuan agar pengguna langsung melihat fakturnya di tempat yang benar
        $redirect_to = base_url('sales_order/pecah_faktur_kios/' . rawurlencode($cust_baru['kd_customer']));
        redirect($redirect_to);
    }

    /**
     * Mereset seluruh pemecahan pada Faktur Z induk sehingga kembali menjadi belum dipecah.
     */
    public function reset_pecah_faktur_induk($id_faktur = null)
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        if (empty($id_faktur)) {
            redirect('sales_order/pecah_faktur');
            return;
        }

        $faktur = $this->M_SalesOrder->get_faktur($id_faktur);
        if (!$faktur) {
            $this->session->set_flashdata('error', 'Faktur Z tidak ditemukan.');
            redirect('sales_order/pecah_faktur');
            return;
        }

        $this->load->model('M_Journal');
        $children = $this->db->get_where('tbso_faktur_z_pecah', ['parent_id_faktur' => $id_faktur])->result_array();
        foreach ($children as $c) {
            $this->_deleteJurnalPelunasanFakturHPecah($c);
            $this->M_Journal->delete_jurnal_penjualan_faktur_h($c['id_pecah']);
            $this->db->delete('tbso_faktur_z_pecah_detail', ['id_pecah' => $c['id_pecah']]);
            $this->db->delete('tbso_faktur_z_pecah', ['id_pecah' => $c['id_pecah']]);
        }

        $this->db->where('id_faktur', $id_faktur)->update('tbso_faktur_penjualan', ['is_split_parent' => 0]);
        if (!empty($faktur['no_faktur'])) {
            $this->M_Journal->restore_jurnal_faktur_z_induk($faktur['no_faktur']);
        }

        $this->session->set_flashdata('success', "Seluruh pecahan untuk Faktur Z <strong>" . htmlspecialchars($faktur['no_faktur']) . "</strong> berhasil di-reset. Faktur Z kembali berstatus Belum Dipecah.");
        if (!empty($faktur['kd_customer'])) {
            redirect('sales_order/pecah_faktur_kios/' . $faktur['kd_customer']);
        } else {
            redirect('sales_order/pecah_faktur');
        }
    }

    /**
     * Export Faktur Z Pecahan (Kode H) ke format Excel (.xlsx)
     * Mengikuti format dan rumus persis sesuai template format export.xlsx
     */
    public function export_faktur_pecah()
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        // Pastikan PhpSpreadsheet tersedia
        if (!class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet')) {
            if (file_exists(FCPATH . 'vendor/autoload.php')) {
                require_once FCPATH . 'vendor/autoload.php';
            } elseif (file_exists(APPPATH . 'libraries/PhpSpreadsheet.php')) {
                require_once APPPATH . 'libraries/PhpSpreadsheet.php';
            }
        }

        $id_pecah_raw = $this->input->post('id_pecah_list') 
            ?: $this->input->post('id_pecah') 
            ?: $this->input->get('id_pecah_list') 
            ?: $this->input->get('id_pecah');

        $ids = [];
        if (is_array($id_pecah_raw)) {
            $ids = array_filter(array_map('intval', $id_pecah_raw), function($v) { return $v > 0; });
        } elseif (is_string($id_pecah_raw) && trim($id_pecah_raw) !== '') {
            $trimmed = trim($id_pecah_raw);
            if (strpos($trimmed, '[') === 0) {
                $decoded = json_decode($trimmed, true);
                if (is_array($decoded)) {
                    $ids = array_filter(array_map('intval', $decoded), function($v) { return $v > 0; });
                }
            }
            if (empty($ids)) {
                $ids = array_filter(array_map('intval', explode(',', $trimmed)), function($v) { return $v > 0; });
            }
        }

        $kd_customer = trim((string)($this->input->post('kd_customer') ?: $this->input->get('kd_customer') ?: ''));
        $id_faktur   = $this->input->post('id_faktur') ?: $this->input->get('id_faktur');
        $date1       = $this->input->post('date1') ?: $this->input->get('date1');
        $date2       = $this->input->post('date2') ?: $this->input->get('date2');

        // Query data rincian faktur pecahan
        $this->db->select('
            d.id AS id_detail,
            d.id_pecah,
            d.no_faktur AS no_faktur_h,
            d.parent_no_faktur AS no_faktur_z,
            d.parent_id_faktur,
            d.kd_barang,
            d.nama_barang,
            d.qty,
            d.hrg_satuan,
            d.pajak,
            d.disc,
            d.total_harga,
            COALESCE(p.skema_potongan, 20) AS skema_potongan,
            p.tanggal_faktur,
            p.salesman,
            p.kd_customer,
            p.customer_name,
            p.catatan AS ket_faktur,
            ca.kd_customer AS ca_kd_customer,
            ca.nama_toko AS ca_nama_toko,
            ca.kontak_person AS ca_kontak_person,
            ca.alamat AS ca_alamat,
            ca.kota AS ca_kota,
            ca.nik AS ca_nik,
            ca.npwp AS ca_npwp,
            cust.nama_customer AS master_nama_customer,
            cust.alamat_kios AS master_alamat,
            cust.regional AS master_kota,
            b.kelompok_barang,
            b.kategori_barang,
            fd.hrg_satuan AS hrg_satuan_asli
        ');
        $this->db->from('tbso_faktur_z_pecah_detail d');
        $this->db->join('tbso_faktur_z_pecah p', 'p.id_pecah = d.id_pecah', 'inner');
        $this->db->join('tbso_faktur_penjualan fz', 'fz.id_faktur = p.parent_id_faktur', 'left');
        $this->db->join('tb_customer_acak ca', 'ca.kd_customer = p.kd_customer', 'left');
        $this->db->join('tb_customer cust', 'cust.kd_customer = fz.kd_customer', 'left');
        $this->db->join('tbpo_barang b', 'b.kode_barang = d.kd_barang', 'left');
        $this->db->join('tbso_faktur_detail fd', 'fd.id = d.id_faktur_detail_parent', 'left');
        $this->db->where('p.status !=', 'cancelled');

        if (!empty($ids)) {
            // Filter hanya faktur pecahan yang sedang dipilih/ditampilkan di tabel
            $this->db->where_in('p.id_pecah', $ids);
            $idListStr = implode(',', $ids);
            $this->db->order_by("FIELD(p.id_pecah, {$idListStr})", '', false);
            $this->db->order_by('d.id', 'ASC');
        } else {
            if (!empty($kd_customer)) {
                $this->db->group_start();
                $this->db->where('fz.kd_customer', $kd_customer);
                $this->db->or_where('p.kd_customer', $kd_customer);
                $this->db->or_where('ca.kd_customer', $kd_customer);
                $this->db->or_where('ca.kd_customer_induk', $kd_customer);
                $this->db->group_end();
            }
            if (!empty($id_faktur)) {
                $this->db->where('p.parent_id_faktur', (int)$id_faktur);
            }
            if (!empty($date1)) {
                $this->db->group_start();
                $this->db->where('p.tanggal_faktur >=', $date1);
                $this->db->or_where('fz.tanggal_faktur >=', $date1);
                $this->db->group_end();
            }
            if (!empty($date2)) {
                $this->db->group_start();
                $this->db->where('p.tanggal_faktur <=', $date2);
                $this->db->or_where('fz.tanggal_faktur <=', $date2);
                $this->db->group_end();
            }

            $this->db->order_by('p.tanggal_faktur', 'ASC');
            $this->db->order_by('p.id_pecah', 'ASC');
            $this->db->order_by('d.id', 'ASC');
        }

        $rows = $this->db->get()->result_array();

        if (empty($rows)) {
            $this->session->set_flashdata('error', 'Tidak ada data Faktur Pecahan (Kode H) yang ditemukan untuk di-export.');
            $back_url = !empty($kd_customer) 
                ? base_url('sales_order/pecah_faktur_kios/' . $kd_customer) 
                : ($this->input->server('HTTP_REFERER') ?: base_url('sales_order/pecah_faktur'));
            redirect($back_url);
            return;
        }

        // Buat Spreadsheet baru
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Penjualan Harian');

        // Font default
        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri');
        $spreadsheet->getDefaultStyle()->getFont()->setSize(10);

        // Header Dokumen Baris 1 - 4
        $sheet->setCellValue('A1', 'Laporan Penjualan Harian');
        $sheet->setCellValue('A2', 'PT. Karisma Indoagro Universal');

        $dates = array_filter(array_column($rows, 'tanggal_faktur'));
        $minDate = !empty($dates) ? min($dates) : (!empty($rows[0]['tanggal_faktur']) ? $rows[0]['tanggal_faktur'] : null);
        $maxDate = !empty($dates) ? max($dates) : (!empty(end($rows)['tanggal_faktur']) ? end($rows)['tanggal_faktur'] : null);
        $tglAwal = !empty($date1) ? date('d-M-Y', strtotime($date1)) : (!empty($minDate) ? date('d-M-Y', strtotime($minDate)) : date('01-M-Y'));
        $tglAkhir = !empty($date2) ? date('d-M-Y', strtotime($date2)) : (!empty($maxDate) ? date('d-M-Y', strtotime($maxDate)) : date('t-M-Y'));
        $periodeText = "Periode {$tglAwal} - {$tglAkhir}";
        $sheet->setCellValue('A3', $periodeText);

        $sheet->setCellValue('A4', '( Untuk Nota T tidak lapor pajak, ganti nama acak langsung di Nota I, penjualan diinfo ) Acc bu Diana 06/11/2022');

        // Merge Header Dokumen agar tidak melebarkan kolom A
        $sheet->mergeCells('A1:G1');
        $sheet->mergeCells('A2:G2');
        $sheet->mergeCells('A3:G3');
        $sheet->mergeCells('A4:G4');

        // Styling Baris Judul
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11);
        $sheet->getStyle('A3')->getFont()->setBold(true)->setSize(10);
        $sheet->getStyle('A4')->getFont()->setItalic(true)->setSize(9);

        // Header Kolom di Baris 7 (A7 - AB7)
        $headers = [
            'A' => 'No.',
            'B' => 'Tanggal',
            'C' => 'F.Acak',
            'D' => 'Faktur Z',
            'E' => 'Sales',
            'F' => 'Kode',
            'G' => 'Nama Customer',
            'H' => 'Kontak Person',
            'I' => 'Alamat',
            'J' => 'Kota',
            'K' => 'NIK',
            'L' => 'NPWP',
            'M' => 'Jenis',
            'N' => 'Kode',
            'O' => 'Nama Barang',
            'P' => 'Qty',
            'Q' => 'Harga Jual',
            'R' => 'Harga Inc PPN',
            'S' => 'Harga Normal',
            'T' => 'Disc',
            'U' => 'Jumlah Harga Jual',
            'V' => 'DPP Nilai Lain',
            'W' => 'Pajak %',
            'X' => 'Pajak ( Rp )',
            'Y' => 'Penj Icn PPN',
            'Z' => 'Per Faktur',
            'AA' => '',
            'AB' => 'keterangan'
        ];

        foreach ($headers as $col => $title) {
            $sheet->setCellValue($col . '7', $title);
        }

        // Style Header Baris 7
        $headerRange = 'A7:AB7';
        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 10,
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    'color' => ['rgb' => '000000']
                ]
            ],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'F2F2F2']
            ]
        ]);
        $sheet->getRowDimension(7)->setRowHeight(24);

        // Grouping items per Faktur H untuk perhitungan grand total Per Faktur (Kolom Z)
        $fakturGrouped = [];
        foreach ($rows as $item) {
            $fakturGrouped[$item['no_faktur_h']][] = $item;
        }

        $rowNum = 8;
        $no = 1;

        foreach ($fakturGrouped as $noFakturH => $items) {
            $skemaPotongan = isset($items[0]['skema_potongan']) ? (int)$items[0]['skema_potongan'] : 20;
            $faktorNetto = ($skemaPotongan === 40) ? 0.6 : (($skemaPotongan === 0) ? 1.0 : 0.8);

            // Hitung total include PPN untuk faktur pecahan ini
            // Catatan: Barang diskon 100% adalah barang bonus sehingga bernilai 0 (tidak menambah/mengurangi total faktur)
            $fakturTotalNetto = 0;
            foreach ($items as $it) {
                $q = (float)$it['qty'];
                $h = (float)$it['hrg_satuan'];
                $d = (float)$it['disc'];
                $dRate = ($d > 1) ? ($d / 100) : $d;

                if ($d >= 100 || $dRate >= 1.0) {
                    $itemNetto = 0.0;
                } else {
                    $itemNetto = ($q * $h) * (1 - $dRate);
                }
                $fakturTotalNetto += $itemNetto;
            }

            // Jika dalam satu faktur pecahan hanya berisi barang bonus/diskon 100% (netto = 0),
            // ambil nilai total dari Faktur Z induknya agar kolom Per Faktur tetap mengikuti nilai fakturnya
            if ($fakturTotalNetto <= 0.001 && !empty($items[0]['parent_id_faktur'])) {
                $pNet = $this->db->select('COALESCE(SUM(qty * hrg_satuan * (1 - (disc/100)) * ' . $faktorNetto . '), 0) AS tot', false)
                    ->from('tbso_faktur_detail')
                    ->where('id_faktur', (int)$items[0]['parent_id_faktur'])
                    ->get()->row_array();
                if (!empty($pNet['tot']) && (float)$pNet['tot'] > 0) {
                    $fakturTotalNetto = (float)$pNet['tot'];
                }
            }

            foreach ($items as $item) {
                $r = $rowNum;

                $tglFaktur = !empty($item['tanggal_faktur']) ? date('d-M-y', strtotime($item['tanggal_faktur'])) : '';
                $sales     = !empty($item['salesman']) ? $item['salesman'] : 'Sales';
                $kdCust    = !empty($item['ca_kd_customer']) ? $item['ca_kd_customer'] : $item['kd_customer'];
                $namaCust  = !empty($item['ca_nama_toko']) ? $item['ca_nama_toko'] : $item['customer_name'];
                $kontak    = !empty($item['ca_kontak_person']) ? $item['ca_kontak_person'] : '-';
                $alamat    = !empty($item['ca_alamat']) ? $item['ca_alamat'] : (!empty($item['master_alamat']) ? $item['master_alamat'] : '-');
                $kota      = !empty($item['ca_kota']) ? $item['ca_kota'] : (!empty($item['master_kota']) ? $item['master_kota'] : 'Jember');
                $nik       = !empty($item['ca_nik']) ? (string)$item['ca_nik'] : '';
                $npwp      = !empty($item['ca_npwp']) ? (string)$item['ca_npwp'] : '000000000000000';
                $jenis     = !empty($item['kelompok_barang']) ? $item['kelompok_barang'] : (!empty($item['kategori_barang']) ? $item['kategori_barang'] : 'Umum');

                $qty       = (float)$item['qty'];
                $hrgNormal = ((float)$item['hrg_satuan_asli'] > 0) ? (float)$item['hrg_satuan_asli'] : round((float)$item['hrg_satuan'] / $faktorNetto, 2);
                $disc      = (float)$item['disc'];
                // Normalisasi diskon desimal sesuai template acuan format export.xlsx (1.00 untuk diskon 100%)
                $discRate  = ($disc >= 100 || $disc == 1) ? 1.0 : (($disc > 1) ? round($disc / 100, 4) : (float)$disc);
                $pajakPct  = (float)$item['pajak'];

                // Isi Cell Data
                $sheet->setCellValue('A' . $r, $no++);
                $sheet->setCellValue('B' . $r, $tglFaktur);
                $sheet->setCellValue('C' . $r, $item['no_faktur_h']);
                $sheet->setCellValue('D' . $r, $item['no_faktur_z']);
                $sheet->setCellValue('E' . $r, $sales);
                $sheet->setCellValue('F' . $r, $kdCust);
                $sheet->setCellValue('G' . $r, $namaCust);
                $sheet->setCellValue('H' . $r, $kontak);
                $sheet->setCellValue('I' . $r, $alamat);
                $sheet->setCellValue('J' . $r, $kota);
                $sheet->setCellValueExplicit('K' . $r, $nik, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                $sheet->setCellValueExplicit('L' . $r, $npwp, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                $sheet->setCellValue('M' . $r, $jenis);
                $sheet->setCellValue('N' . $r, $item['kd_barang']);
                $sheet->setCellValue('O' . $r, $item['nama_barang']);
                $sheet->setCellValue('P' . $r, $qty);

                // Rumus Formula Persis Template format export.xlsx yang aman dari nilai minus pada diskon 100% (bonus)
                $sheet->setCellValue('Q' . $r, "=IF(W{$r}=0,R{$r},R{$r}/1.11)");
                $sheet->setCellValue('R' . $r, "=+S{$r}*{$faktorNetto}");
                $sheet->setCellValue('S' . $r, $hrgNormal);
                $sheet->setCellValue('T' . $r, $discRate);
                $sheet->setCellValue('U' . $r, "=IF(T{$r}>=1,0,(P{$r}*Q{$r})-(P{$r}*Q{$r}*IF(T{$r}>1,T{$r}/100,T{$r})))");
                $sheet->setCellValue('V' . $r, "=IF(U{$r}<=0,0,+U{$r}*0.916666666666667)");
                $sheet->setCellValue('W' . $r, $pajakPct);
                $sheet->setCellValue('X' . $r, "=IF(V{$r}<=0,0,+V{$r}*W{$r}/100)");
                $sheet->setCellValue('Y' . $r, "=IF(T{$r}>=1,0,(P{$r}*R{$r})-(P{$r}*R{$r}*IF(T{$r}>1,T{$r}/100,T{$r})))");
                // Kolom Z (Per Faktur): tetap mengikuti total nilai faktur, termasuk untuk barang bonus (diskon 100%)
                $perFakturVal = $fakturTotalNetto;
                $sheet->setCellValue('Z' . $r, $perFakturVal);
                $sheet->setCellValue('AA' . $r, "=IF(Y{$r}>0,Y{$r}/{$faktorNetto},Z{$r}/{$faktorNetto})");
                $sheet->setCellValue('AB' . $r, $item['ket_faktur'] ?? '');

                // Alignment Data
                $sheet->getStyle('A' . $r)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('B' . $r)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('C' . $r)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('D' . $r)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('F' . $r)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('K' . $r)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('L' . $r)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('N' . $r)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('W' . $r)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);

                // Number Formats
                $sheet->getStyle('P' . $r)->getNumberFormat()->setFormatCode('#,##0.00');
                $sheet->getStyle('Q' . $r)->getNumberFormat()->setFormatCode('#,##0.00');
                $sheet->getStyle('R' . $r)->getNumberFormat()->setFormatCode('#,##0.00');
                $sheet->getStyle('S' . $r)->getNumberFormat()->setFormatCode('#,##0.00');
                $sheet->getStyle('T' . $r)->getNumberFormat()->setFormatCode('_(* #,##0.00_);_(* \(#,##0.00\);_(* "-"??_);_(@_)');
                $sheet->getStyle('U' . $r)->getNumberFormat()->setFormatCode('#,##0.00');
                $sheet->getStyle('V' . $r)->getNumberFormat()->setFormatCode('#,##0.00');
                $sheet->getStyle('W' . $r)->getNumberFormat()->setFormatCode('0');
                $sheet->getStyle('X' . $r)->getNumberFormat()->setFormatCode('#,##0.00');
                $sheet->getStyle('Y' . $r)->getNumberFormat()->setFormatCode('#,##0.00');
                $sheet->getStyle('Z' . $r)->getNumberFormat()->setFormatCode('#,##0.00');
                $sheet->getStyle('AA' . $r)->getNumberFormat()->setFormatCode('#,##0.00');

                // Border per baris data
                $sheet->getStyle("A{$r}:AB{$r}")->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

                $rowNum++;
            }
        }

        // Set Lebar Kolom A secara spesifik dan pas untuk Nomor Urut (tidak melebar karena judul)
        $sheet->getColumnDimension('A')->setAutoSize(false);
        $sheet->getColumnDimension('A')->setWidth(6);

        // Set Auto Column Width untuk kolom B s/d AB
        foreach (range('B', 'Z') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet->getColumnDimension('AA')->setAutoSize(true);
        $sheet->getColumnDimension('AB')->setAutoSize(true);

        // Header Download Browser
        $slug = !empty($kd_customer) ? '_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $kd_customer) : '';
        $filename = 'Export_Faktur_Pecahan' . $slug . '_' . date('Ymd_His') . '.xlsx';

        // Bersihkan output buffer jika ada
        if (ob_get_length()) {
            ob_end_clean();
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        header('Cache-Control: max-age=1');
        header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
        header('Cache-Control: cache, must-revalidate');
        header('Pragma: public');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    /**
     * Export Excel (.xlsx) untuk Daftar Faktur Z Induk (Belum Dipecah) per Faktur.
     * Meskipun di halaman utama ditampilkan dikelompokkan per Kios, hasil export menampilkan rincian baris per Faktur Z.
     */
    public function export_faktur_z_belum()
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        $prevErrorReporting = error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED & ~E_WARNING & ~E_USER_NOTICE & ~E_USER_DEPRECATED);

        // Pastikan PhpSpreadsheet tersedia
        $this->_loadPhpSpreadsheetForFakturZ();

        $filter = [
            'date1'         => $this->input->get('date1', true),
            'date2'         => $this->input->get('date2', true),
            'status_pecah'  => 'belum_dipecah',
            'status_faktur' => $this->input->get('status_faktur', true) ?: 'all',
            'search'        => $this->input->get('search', true),
        ];

        if ($this->_isRestrictedSalesUser()) {
            $filter['create_by'] = $this->_getUsername();
        }

        $kd_customer = trim((string)($this->input->get('kd_customer') ?? ''));

        $fakturs = $this->M_SalesOrder->get_faktur_z_list($filter);
        $rows = [];
        foreach ($fakturs as $f) {
            if (($f['tipe_faktur'] ?? '') === 'belum_dipecah') {
                if (!empty($kd_customer) && ($f['kd_customer'] ?? '') !== $kd_customer) {
                    continue;
                }
                $rows[] = $f;
            }
        }

        if (empty($rows)) {
            error_reporting($prevErrorReporting);
            $this->session->set_flashdata('error', 'Tidak ada data Faktur Z Induk (Belum Dipecah) yang ditemukan untuk di-export.');
            $back_url = !empty($kd_customer)
                ? base_url('sales_order/pecah_faktur_kios/' . $kd_customer)
                : base_url('sales_order/pecah_faktur');
            redirect($back_url);
            return;
        }

        // Urutkan berdasarkan Nama Kios lalu Tanggal Faktur & No. Faktur Z
        usort($rows, function ($a, $b) {
            $kiosA = !empty($a['nama_kios']) ? trim($a['nama_kios']) : (!empty($a['display_customer_name']) ? trim($a['display_customer_name']) : trim((string)($a['customer_name'] ?? '')));
            $kiosB = !empty($b['nama_kios']) ? trim($b['nama_kios']) : (!empty($b['display_customer_name']) ? trim($b['display_customer_name']) : trim((string)($b['customer_name'] ?? '')));
            $cmpKios = strnatcasecmp($kiosA, $kiosB);
            if ($cmpKios !== 0) {
                return $cmpKios;
            }
            $tglA = (string)($a['tanggal_faktur'] ?? '');
            $tglB = (string)($b['tanggal_faktur'] ?? '');
            if ($tglA !== $tglB) {
                return strcmp($tglA, $tglB);
            }
            return strnatcasecmp((string)($a['no_faktur'] ?? ''), (string)($b['no_faktur'] ?? ''));
        });

        // Buat Dokumen Spreadsheet
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Faktur Z Belum Dipecah');

        // Font default Calibri 10
        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri');
        $spreadsheet->getDefaultStyle()->getFont()->setSize(10);

        // Header Dokumen
        $sheet->setCellValue('A1', 'DAFTAR FAKTUR Z INDUK (BELUM DIPECAH)');
        $sheet->setCellValue('A2', 'PT. Karisma Indoagro Universal');

        $tglAwal = !empty($filter['date1']) ? date('d-M-Y', strtotime($filter['date1'])) : '-';
        $tglAkhir = !empty($filter['date2']) ? date('d-M-Y', strtotime($filter['date2'])) : '-';
        $periodeText = ($tglAwal !== '-' || $tglAkhir !== '-') ? "Periode: {$tglAwal} s/d {$tglAkhir}" : "Semua Periode Data";
        if (!empty($kd_customer)) {
            $periodeText .= " | Filter Kios: {$kd_customer}";
        }
        $sheet->setCellValue('A3', $periodeText);

        // Merge Header Dokumen agar tidak melebarkan kolom A
        $sheet->mergeCells('A1:G1');
        $sheet->mergeCells('A2:G2');
        $sheet->mergeCells('A3:G3');

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11);
        $sheet->getStyle('A3')->getFont()->setItalic(true)->setSize(10);

        // Header Kolom di Baris 5 (A5 - M5)
        $headers = [
            'A' => 'No',
            'B' => 'No. Faktur Z',
            'C' => 'Tanggal Faktur',
            'D' => 'No. SO',
            'E' => 'Nama Kios',
            'F' => 'Kode Customer',
            'G' => 'Nama Customer / Pemilik',
            'H' => 'Rute',
            'I' => 'Total Item',
            'J' => 'Total Qty (Pcs)',
            'K' => 'Grand Total (Awal)',
            'L' => 'Potongan 20%',
            'M' => 'Setelah Potong 20% (Netto)',
            'N' => 'Status Faktur'
        ];

        foreach ($headers as $col => $title) {
            $sheet->setCellValue($col . '5', $title);
        }

        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => '212529']
            ],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'FFC107'] // Kuning Warning sesuai tema Belum Dipecah
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    'color' => ['rgb' => '000000']
                ]
            ]
        ];
        $sheet->getStyle('A5:N5')->applyFromArray($headerStyle);
        $sheet->getRowDimension('5')->setRowHeight(25);

        // Render Baris Data per Faktur Z
        $r = 6;
        $no = 1;
        $grandTotalAwalSum = 0;
        $potonganSum = 0;
        $nettoSum = 0;
        $qtySum = 0;

        foreach ($rows as $item) {
            $gt_asli = (float)($item['grand_total'] ?? 0);
            $potongan_20 = round($gt_asli * 0.2, 2);
            $netto_20 = round($gt_asli * 0.8, 2);
            $tot_qty = (float)($item['total_qty'] ?? 0);
            $tot_barang = (int)($item['total_barang'] ?? 0);

            $grandTotalAwalSum += $gt_asli;
            $potonganSum += $potongan_20;
            $nettoSum += $netto_20;
            $qtySum += $tot_qty;

            $nama_kios = !empty($item['nama_kios']) ? $item['nama_kios'] : ($item['display_customer_name'] ?? $item['customer_name'] ?? '-');
            $nama_customer = $item['display_customer_name'] ?? $item['customer_name'] ?? '-';
            $kd_rute = $item['customer_kd_rute'] ?? $item['so_kd_rute'] ?? '-';
            $tglFaktur = !empty($item['tanggal_faktur']) ? date('d/m/Y', strtotime($item['tanggal_faktur'])) : '-';

            $sheet->setCellValue('A' . $r, $no++);
            $sheet->setCellValue('B' . $r, $item['no_faktur'] ?? '-');
            $sheet->setCellValue('C' . $r, $tglFaktur);
            $sheet->setCellValue('D' . $r, $item['no_so'] ?? '-');
            $sheet->setCellValue('E' . $r, $nama_kios);
            $sheet->setCellValue('F' . $r, $item['kd_customer'] ?? '-');
            $sheet->setCellValue('G' . $r, $nama_customer);
            $sheet->setCellValue('H' . $r, $kd_rute !== '' ? $kd_rute : '-');
            $sheet->setCellValue('I' . $r, $tot_barang . ' item');
            $sheet->setCellValue('J' . $r, $tot_qty);
            $sheet->setCellValue('K' . $r, $gt_asli);
            $sheet->setCellValue('L' . $r, $potongan_20);
            $sheet->setCellValue('M' . $r, $netto_20);
            $sheet->setCellValue('N' . $r, strtoupper((string)($item['status'] ?? '-')));

            // Alignment
            $sheet->getStyle('A' . $r)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('B' . $r)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('C' . $r)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('D' . $r)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('F' . $r)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('H' . $r)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('I' . $r)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('N' . $r)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

            // Format Angka
            $sheet->getStyle('J' . $r)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle('K' . $r)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle('L' . $r)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle('M' . $r)->getNumberFormat()->setFormatCode('#,##0');

            // Border per baris
            $sheet->getStyle("A{$r}:N{$r}")->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

            $r++;
        }

        // Baris Total di paling bawah
        $sheet->setCellValue('A' . $r, 'TOTAL');
        $sheet->mergeCells("A{$r}:I{$r}");
        $sheet->setCellValue('J' . $r, $qtySum);
        $sheet->setCellValue('K' . $r, $grandTotalAwalSum);
        $sheet->setCellValue('L' . $r, $potonganSum);
        $sheet->setCellValue('M' . $r, $nettoSum);

        $sheet->getStyle("A{$r}:N{$r}")->getFont()->setBold(true);
        $sheet->getStyle("A{$r}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("J{$r}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("K{$r}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("L{$r}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("M{$r}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("A{$r}:N{$r}")->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->getStyle("A{$r}:N{$r}")->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('E9ECEF');

        // Lebar kolom
        $colWidths = [
            'A' => 6,
            'B' => 18,
            'C' => 15,
            'D' => 22,
            'E' => 26,
            'F' => 16,
            'G' => 26,
            'H' => 14,
            'I' => 12,
            'J' => 15,
            'K' => 18,
            'L' => 16,
            'M' => 22,
            'N' => 15,
        ];
        foreach ($colWidths as $col => $width) {
            $sheet->getColumnDimension($col)->setAutoSize(false);
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        // Header Download Browser
        $slug = !empty($kd_customer) ? '_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $kd_customer) : '';
        $filename = 'Export_Faktur_Z_Belum_Dipecah' . $slug . '_' . date('Ymd_His') . '.xlsx';

        while (ob_get_level() > 0) {
            @ob_end_clean();
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        header('Cache-Control: max-age=1');
        header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
        header('Cache-Control: cache, must-revalidate');
        header('Pragma: public');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        error_reporting($prevErrorReporting);
        exit;
    }

    /**
     * Export Excel (.xlsx) untuk Daftar Faktur Z yang Telah Selesai Dipecah.
     * Hasil export berisi kolom yang sesuai dengan yang ditampilkan di tabel tab Faktur Z Selesai Dipecah.
     */
    public function export_faktur_z_selesai()
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        // Pastikan PhpSpreadsheet tersedia
        if (!class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet')) {
            if (file_exists(FCPATH . 'vendor/autoload.php')) {
                require_once FCPATH . 'vendor/autoload.php';
            } elseif (file_exists(APPPATH . 'libraries/PhpSpreadsheet.php')) {
                require_once APPPATH . 'libraries/PhpSpreadsheet.php';
            }
        }

        $filter = [
            'date1'         => $this->input->get('date1', true),
            'date2'         => $this->input->get('date2', true),
            'status_pecah'  => 'sudah_dipecah',
            'status_faktur' => $this->input->get('status_faktur', true) ?: 'all',
            'search'        => $this->input->get('search', true),
        ];

        if ($this->_isRestrictedSalesUser()) {
            $filter['create_by'] = $this->_getUsername();
        }

        $kd_customer = trim((string)($this->input->get('kd_customer') ?? ''));

        $fakturs = $this->M_SalesOrder->get_faktur_z_list($filter);
        $rows = [];
        foreach ($fakturs as $f) {
            if ($f['tipe_faktur'] !== 'belum_dipecah') {
                if (!empty($kd_customer) && $f['kd_customer'] !== $kd_customer) {
                    continue;
                }
                $rows[] = $f;
            }
        }

        if (empty($rows)) {
            $this->session->set_flashdata('error', 'Tidak ada data Faktur Z Selesai Dipecah yang ditemukan untuk di-export.');
            $back_url = !empty($kd_customer) 
                ? base_url('sales_order/pecah_faktur_kios/' . $kd_customer) 
                : base_url('sales_order/pecah_faktur');
            redirect($back_url);
            return;
        }

        // Buat Dokumen Spreadsheet
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Faktur Z Selesai Dipecah');

        // Font default Calibri 10
        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri');
        $spreadsheet->getDefaultStyle()->getFont()->setSize(10);

        // Header Dokumen
        $sheet->setCellValue('A1', 'DAFTAR FAKTUR Z YANG TELAH SELESAI DIPECAS');
        $sheet->setCellValue('A2', 'PT. Karisma Indoagro Universal');

        $tglAwal = !empty($filter['date1']) ? date('d-M-Y', strtotime($filter['date1'])) : '-';
        $tglAkhir = !empty($filter['date2']) ? date('d-M-Y', strtotime($filter['date2'])) : '-';
        $periodeText = ($tglAwal !== '-' || $tglAkhir !== '-') ? "Periode: {$tglAwal} s/d {$tglAkhir}" : "Semua Periode Data";
        $sheet->setCellValue('A3', $periodeText);

        // Merge Header Dokumen agar tidak melebarkan kolom A
        $sheet->mergeCells('A1:G1');
        $sheet->mergeCells('A2:G2');
        $sheet->mergeCells('A3:G3');

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11);
        $sheet->getStyle('A3')->getFont()->setItalic(true)->setSize(10);

        // Header Kolom di Baris 5 (A5 - K5)
        $headers = [
            'A' => 'No',
            'B' => 'No. Faktur Z',
            'C' => 'Tanggal Faktur',
            'D' => 'No. SO',
            'E' => 'Kios / Customer',
            'F' => 'Kode Customer',
            'G' => 'Total Item',
            'H' => 'Total Qty (Pcs)',
            'I' => 'Grand Total (Awal)',
            'J' => 'Netto (-20%)',
            'K' => 'Status Faktur'
        ];

        foreach ($headers as $col => $title) {
            $sheet->setCellValue($col . '5', $title);
        }

        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF']
            ],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '28A745'] // Hijau Success
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    'color' => ['rgb' => '000000']
                ]
            ]
        ];
        $sheet->getStyle('A5:K5')->applyFromArray($headerStyle);
        $sheet->getRowDimension('5')->setRowHeight(25);

        // Render Baris Data
        $r = 6;
        $no = 1;
        $grandTotalAwalSum = 0;
        $nettoSum = 0;
        $qtySum = 0;

        foreach ($rows as $item) {
            $gt_asli = (float)($item['grand_total'] ?? 0);
            $netto_20 = round($gt_asli * 0.8, 2);
            $tot_qty = (float)($item['total_qty'] ?? 0);
            $tot_barang = (int)($item['total_barang'] ?? 0);

            $grandTotalAwalSum += $gt_asli;
            $nettoSum += $netto_20;
            $qtySum += $tot_qty;

            $nama_kios = !empty($item['nama_kios']) ? $item['nama_kios'] : ($item['display_customer_name'] ?? $item['customer_name'] ?? '-');
            $tglFaktur = !empty($item['tanggal_faktur']) ? date('d/m/Y', strtotime($item['tanggal_faktur'])) : '-';

            $sheet->setCellValue('A' . $r, $no++);
            $sheet->setCellValue('B' . $r, $item['no_faktur']);
            $sheet->setCellValue('C' . $r, $tglFaktur);
            $sheet->setCellValue('D' . $r, $item['no_so']);
            $sheet->setCellValue('E' . $r, $nama_kios);
            $sheet->setCellValue('F' . $r, $item['kd_customer'] ?? '-');
            $sheet->setCellValue('G' . $r, $tot_barang . ' item');
            $sheet->setCellValue('H' . $r, $tot_qty);
            $sheet->setCellValue('I' . $r, $gt_asli);
            $sheet->setCellValue('J' . $r, $netto_20);
            $sheet->setCellValue('K' . $r, strtoupper((string)$item['status']));

            // Alignment
            $sheet->getStyle('A' . $r)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('B' . $r)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('C' . $r)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('D' . $r)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('F' . $r)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('G' . $r)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('K' . $r)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

            // Format Angka
            $sheet->getStyle('H' . $r)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle('I' . $r)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle('J' . $r)->getNumberFormat()->setFormatCode('#,##0');

            // Border per baris
            $sheet->getStyle("A{$r}:K{$r}")->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

            $r++;
        }

        // Baris Total di paling bawah
        $sheet->setCellValue('A' . $r, 'TOTAL');
        $sheet->mergeCells("A{$r}:G{$r}");
        $sheet->setCellValue('H' . $r, $qtySum);
        $sheet->setCellValue('I' . $r, $grandTotalAwalSum);
        $sheet->setCellValue('J' . $r, $nettoSum);

        $sheet->getStyle("A{$r}:K{$r}")->getFont()->setBold(true);
        $sheet->getStyle("A{$r}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("H{$r}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("I{$r}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("J{$r}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("A{$r}:K{$r}")->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);
        $sheet->getStyle("A{$r}:K{$r}")->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('E9ECEF');

        // Set Lebar Kolom A secara spesifik dan pas untuk Nomor Urut (tidak melebar karena judul)
        $sheet->getColumnDimension('A')->setAutoSize(false);
        $sheet->getColumnDimension('A')->setWidth(6);

        // Auto width kolom B s/d K
        foreach (range('B', 'K') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Header Download Browser
        $slug = !empty($kd_customer) ? '_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $kd_customer) : '';
        $filename = 'Export_Faktur_Z_Selesai_Dipecah' . $slug . '_' . date('Ymd_His') . '.xlsx';

        if (ob_get_length()) {
            ob_end_clean();
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        header('Cache-Control: max-age=1');
        header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
        header('Cache-Control: cache, must-revalidate');
        header('Pragma: public');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    /**
     * Export master customer acak ke Excel (mengikuti filter nama_toko & q di halaman)
     */
    public function export_customer_acak()
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        $filter = [];
        $toko   = trim((string)($this->input->get('nama_toko') ?? ''));
        $search = trim((string)($this->input->get('q') ?? ''));
        if ($toko !== '')   $filter['nama_toko'] = $toko;
        if ($search !== '') $filter['search'] = $search;

        $rows = $this->M_SalesOrder->get_all_customers_acak($filter);

        $this->_loadPhpSpreadsheetForFakturZ();
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Customer Acak');

        $headers = ['No', 'Kode', 'Nama Toko', 'Kode Induk', 'Kontak Person', 'Alamat', 'Kota', 'NIK', 'NPWP',
            'Nominal Terpakai Awal', 'Jml Faktur H', 'Total Terpakai', 'Sisa Limit', 'Status'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:N1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F7A4D']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
        ]);

        $r = 2;
        foreach ($rows as $i => $ca) {
            $sheet->setCellValue('A' . $r, $i + 1);
            $sheet->setCellValue('B' . $r, $ca['kd_customer']);
            $sheet->setCellValue('C' . $r, $ca['nama_toko']);
            $sheet->setCellValue('D' . $r, $ca['kd_customer_induk']);
            $sheet->setCellValue('E' . $r, $ca['kontak_person']);
            $sheet->setCellValue('F' . $r, $ca['alamat']);
            $sheet->setCellValue('G' . $r, $ca['kota']);
            // NIK/NPWP sebagai teks agar angka 0 di depan tidak hilang
            $sheet->setCellValueExplicit('H' . $r, (string)$ca['nik'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('I' . $r, (string)$ca['npwp'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('J' . $r, (float)($ca['nominal_terpakai_awal'] ?? 0));
            $sheet->setCellValue('K' . $r, (int)$ca['total_faktur_h']);
            $sheet->setCellValue('L' . $r, (float)$ca['total_nominal_h']);
            $sheet->setCellValue('M' . $r, (float)$ca['sisa_limit_h']);
            $sheet->setCellValue('N' . $r, $ca['is_limit_reached'] ? 'LIMIT' : 'TERSEDIA');
            $r++;
        }
        if ($r > 2) {
            $sheet->getStyle('J2:M' . ($r - 1))->getNumberFormat()->setFormatCode('#,##0');
        }
        foreach (range('A', 'N') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet->freezePane('A2');

        $filename = 'Master_Customer_Acak_' . date('Ymd_His') . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save('php://output');
        exit;
    }

    /** Mengunduh template Excel untuk impor master customer acak. */
    public function template_import_customer_acak()
    {
        if (!$this->session->userdata('logged_in')) { redirect('Auth'); return; }
        $this->_loadPhpSpreadsheetForFakturZ();
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Customer Acak');
        $sheet->fromArray(['Kode Customer Acak', 'Nama Toko', 'Kode Customer Induk', 'Kontak Person', 'Alamat', 'Kota', 'NIK', 'NPWP'], null, 'A1');
        $sheet->fromArray(['CONTOH01AC', 'Nama Toko Contoh', 'CONTOH01', 'Nama Penerima', 'Alamat toko', 'Jakarta', '0123456789012345', '000000000000000'], null, 'A2');
        $sheet->getStyle('A1:H1')->getFont()->setBold(true);
        foreach (range('A', 'H') as $col) { $sheet->getColumnDimension($col)->setAutoSize(true); }
        $sheet->freezePane('A2');
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="Template_Import_Customer_Acak.xlsx"');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save('php://output');
        exit;
    }

    /** Mengimpor customer acak baru dari workbook Excel. */
    public function import_customer_acak()
    {
        if (!$this->session->userdata('logged_in')) { redirect('Auth'); return; }
        $this->M_SalesOrder->ensure_customer_acak_table();
        if (empty($_FILES['file_excel']['name'])) {
            $this->session->set_flashdata('error', 'Pilih file Excel yang akan diimpor.');
            redirect('sales_order/customer_acak'); return;
        }
        try {
            $this->_loadPhpSpreadsheetForFakturZ();
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($_FILES['file_excel']['tmp_name']);
            $reader->setReadDataOnly(true);
            $sheet = $reader->load($_FILES['file_excel']['tmp_name'])->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, false);
            if (count($rows) < 2) { throw new \RuntimeException('File tidak memiliki baris data.'); }
            $headers = array_map(function ($value) { return strtolower(trim((string)$value)); }, $rows[0]);
            $aliases = [
                'kd_customer' => ['kode customer acak', 'kd_customer', 'kode'],
                'nama_toko' => ['nama toko', 'nama_toko'],
                'kd_customer_induk' => ['kode customer induk', 'kd_customer_induk'],
                'kontak_person' => ['kontak person', 'kontak_person'],
                'alamat' => ['alamat'], 'kota' => ['kota'], 'nik' => ['nik'], 'npwp' => ['npwp']
            ];
            $map = [];
            foreach ($aliases as $field => $names) {
                foreach ($headers as $index => $header) { if (in_array($header, $names, true)) { $map[$field] = $index; break; } }
            }
            foreach (['kd_customer', 'nama_toko', 'kontak_person'] as $required) {
                if (!isset($map[$required])) { throw new \RuntimeException('Header wajib tidak lengkap. Gunakan template impor Customer Acak.'); }
            }
            $existingRows = $this->db->select('kd_customer')->get('tb_customer_acak')->result_array();
            $existing = [];
            foreach ($existingRows as $item) { $existing[strtoupper(trim($item['kd_customer']))] = true; }
            $seen = []; $inserts = []; $errors = [];
            foreach (array_slice($rows, 1, null, true) as $index => $row) {
                $line = $index + 1;
                $get = function ($field) use ($map, $row) { return isset($map[$field]) ? trim((string)($row[$map[$field]] ?? '')) : ''; };
                $code = strtoupper($get('kd_customer'));
                $store = $get('nama_toko'); $contact = $get('kontak_person');
                if ($code === '' && $store === '' && $contact === '') { continue; }
                if ($code === '' || $store === '' || $contact === '') { $errors[] = "Baris {$line}: kode, nama toko, dan kontak person wajib diisi."; continue; }
                if (isset($existing[$code]) || isset($seen[$code])) { $errors[] = "Baris {$line}: kode {$code} sudah terdaftar atau berulang dalam file."; continue; }
                $seen[$code] = true;
                $inserts[] = ['kd_customer'=>$code, 'nama_toko'=>$store, 'kd_customer_induk'=>($get('kd_customer_induk') !== '' ? strtoupper($get('kd_customer_induk')) : null), 'kontak_person'=>$contact, 'alamat'=>$get('alamat'), 'kota'=>$get('kota'), 'nik'=>$get('nik'), 'npwp'=>($get('npwp') !== '' ? $get('npwp') : '000000000000000'), 'created_at'=>date('Y-m-d H:i:s')];
            }
            if (!$inserts && !$errors) { throw new \RuntimeException('Tidak ada baris data yang dapat diimpor.'); }
            $this->db->trans_begin();
            foreach ($inserts as $data) { $this->db->insert('tb_customer_acak', $data); }
            if ($this->db->trans_status() === false) { $this->db->trans_rollback(); throw new \RuntimeException('Penyimpanan gagal. Tidak ada data yang ditambahkan.'); }
            $this->db->trans_commit();
            $message = count($inserts) . ' customer acak berhasil ditambahkan.';
            if ($errors) { $message .= ' ' . count($errors) . ' baris dilewati: ' . implode(' ', array_slice($errors, 0, 8)); if (count($errors) > 8) { $message .= ' dan ' . (count($errors)-8) . ' kesalahan lainnya.'; } }
            $this->session->set_flashdata($errors ? 'error' : 'success', $message);
        } catch (\Throwable $e) {
            $this->session->set_flashdata('error', 'Impor gagal: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
        }
        redirect('sales_order/customer_acak');
    }

    public function customer_acak()
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        $this->M_SalesOrder->ensure_customer_acak_table();

        $selected_toko = trim((string)($this->input->get('nama_toko') ?? ''));
        $search = trim((string)($this->input->get('q') ?? ''));

        $filter = [];
        if (!empty($selected_toko)) {
            $filter['nama_toko'] = $selected_toko;
        }
        if (!empty($search)) {
            $filter['search'] = $search;
        }

        $customers_acak   = $this->M_SalesOrder->get_all_customers_acak($filter);
        $unique_tokos     = $this->M_SalesOrder->get_unique_tokos_customer_acak();

        $data['page_title']       = 'Master Customer Acak (Pecah Faktur)';
        $data['customers_acak']   = $customers_acak;
        $data['unique_tokos']     = $unique_tokos;
        $data['selected_toko']    = $selected_toko;
        $data['search']           = $search;

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/customer_acak_list.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    /**
     * Simpan penambahan kontak Customer Acak baru
     */
    public function simpan_customer_acak()
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        $this->M_SalesOrder->ensure_customer_acak_table();

        $kd_customer       = strtoupper(trim((string)$this->input->post('kd_customer')));
        $nama_toko         = trim((string)$this->input->post('nama_toko'));
        $kd_customer_induk = strtoupper(trim((string)$this->input->post('kd_customer_induk')));
        $kontak_person     = trim((string)$this->input->post('kontak_person'));
        $alamat            = trim((string)$this->input->post('alamat'));
        $kota              = trim((string)$this->input->post('kota'));
        $nik               = trim((string)$this->input->post('nik'));
        $npwp              = trim((string)$this->input->post('npwp'));

        if (empty($kd_customer) || empty($kontak_person) || empty($nama_toko)) {
            $this->session->set_flashdata('error', 'Kode Customer Acak, Nama Kios / Toko Induk, dan Kontak Person wajib diisi.');
            redirect('sales_order/customer_acak');
            return;
        }

        if (empty($npwp)) {
            $npwp = '000000000000000';
        }

        // Cek duplikasi kode customer acak
        $existing = $this->db->get_where('tb_customer_acak', ['kd_customer' => $kd_customer])->row_array();
        if ($existing) {
            $this->session->set_flashdata('error', 'Kode Customer Acak <b>' . htmlspecialchars($kd_customer) . '</b> sudah digunakan oleh ' . htmlspecialchars($existing['kontak_person']) . ' (' . htmlspecialchars($existing['nama_toko']) . '). Silakan gunakan kode acak lain.');
            redirect('sales_order/customer_acak');
            return;
        }

        $insert_data = [
            'kd_customer'       => $kd_customer,
            'nama_toko'         => $nama_toko,
            'kd_customer_induk' => !empty($kd_customer_induk) ? $kd_customer_induk : null,
            'kontak_person'     => $kontak_person,
            'alamat'            => $alamat,
            'kota'              => $kota,
            'nik'               => $nik,
            'npwp'              => $npwp,
            'created_at'        => date('Y-m-d H:i:s')
        ];

        $insert = $this->db->insert('tb_customer_acak', $insert_data);
        if ($insert) {
            $this->session->set_flashdata('success', 'Kontak Customer Acak baru <b>' . htmlspecialchars($kontak_person) . ' (' . htmlspecialchars($kd_customer) . ')</b> berhasil ditambahkan untuk toko ' . htmlspecialchars($nama_toko) . '.');
        } else {
            $this->session->set_flashdata('error', 'Gagal menambahkan data customer acak.');
        }

        redirect('sales_order/customer_acak?nama_toko=' . rawurlencode($nama_toko));
    }

    /**
     * Update data kontak Customer Acak
     */
    public function update_customer_acak()
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        $this->M_SalesOrder->ensure_customer_acak_table();

        $id = (int)$this->input->post('id');
        if (!$id) {
            $this->session->set_flashdata('error', 'ID Customer Acak tidak valid.');
            redirect('sales_order/customer_acak');
            return;
        }

        $kd_customer       = strtoupper(trim((string)$this->input->post('kd_customer')));
        $nama_toko         = trim((string)$this->input->post('nama_toko'));
        $kd_customer_induk = strtoupper(trim((string)$this->input->post('kd_customer_induk')));
        $kontak_person     = trim((string)$this->input->post('kontak_person'));
        $alamat            = trim((string)$this->input->post('alamat'));
        $kota              = trim((string)$this->input->post('kota'));
        $nik               = trim((string)$this->input->post('nik'));
        $npwp              = trim((string)$this->input->post('npwp'));

        if (empty($kd_customer) || empty($kontak_person) || empty($nama_toko)) {
            $this->session->set_flashdata('error', 'Kode Customer Acak, Nama Kios / Toko Induk, dan Kontak Person wajib diisi.');
            redirect('sales_order/customer_acak');
            return;
        }

        // Cek duplikasi kode dengan ID lain
        $duplicate = $this->db->where('kd_customer', $kd_customer)->where('id !=', $id)->get('tb_customer_acak')->row_array();
        if ($duplicate) {
            $this->session->set_flashdata('error', 'Kode Customer Acak <b>' . htmlspecialchars($kd_customer) . '</b> sudah digunakan oleh kontak lain.');
            redirect('sales_order/customer_acak');
            return;
        }

        $update_data = [
            'kd_customer'       => $kd_customer,
            'nama_toko'         => $nama_toko,
            'kd_customer_induk' => !empty($kd_customer_induk) ? $kd_customer_induk : null,
            'kontak_person'     => $kontak_person,
            'alamat'            => $alamat,
            'kota'              => $kota,
            'nik'               => $nik,
            'npwp'              => !empty($npwp) ? $npwp : '000000000000000',
            'updated_at'        => date('Y-m-d H:i:s')
        ];

        $this->db->where('id', $id)->update('tb_customer_acak', $update_data);
        $this->session->set_flashdata('success', 'Data Customer Acak <b>' . htmlspecialchars($kontak_person) . ' (' . htmlspecialchars($kd_customer) . ')</b> berhasil diperbarui.');
        redirect('sales_order/customer_acak?nama_toko=' . rawurlencode($nama_toko));
    }

    /**
     * Hapus data kontak Customer Acak
     */
    public function hapus_customer_acak($id = null)
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        $this->M_SalesOrder->ensure_customer_acak_table();

        $id = (int)$id;
        $row = $this->db->get_where('tb_customer_acak', ['id' => $id])->row_array();
        if ($row) {
            $this->db->delete('tb_customer_acak', ['id' => $id]);
            $this->session->set_flashdata('success', 'Kontak Customer Acak <b>' . htmlspecialchars($row['kontak_person']) . ' (' . htmlspecialchars($row['kd_customer']) . ')</b> berhasil dihapus.');
        } else {
            $this->session->set_flashdata('error', 'Data Customer Acak tidak ditemukan.');
        }
        redirect('sales_order/customer_acak');
    }

    /**
     * AJAX Helper untuk mengusulkan kode acak berikutnya (misal: AGRO04AC)
     */
    public function get_next_kode_acak()
    {
        if (!$this->session->userdata('logged_in')) {
            echo json_encode(['status' => false, 'message' => 'Unauthorized']);
            return;
        }

        $kd_induk  = strtoupper(trim((string)$this->input->get('kd_induk')));
        $nama_toko = trim((string)$this->input->get('nama_toko'));

        // Cari prefix dari kode induk atau nama toko
        $prefix = '';
        if (!empty($kd_induk)) {
            // Ambil huruf depan dari kd_induk (misal AGRO dari AGRO76)
            preg_match('/^[A-Z]+/', $kd_induk, $matches);
            $prefix = !empty($matches[0]) ? substr($matches[0], 0, 4) : substr($kd_induk, 0, 4);
        } elseif (!empty($nama_toko)) {
            $clean = preg_replace('/[^A-Za-z0-9]/', '', strtoupper($nama_toko));
            $prefix = substr($clean, 0, 4);
        }

        if (empty($prefix)) {
            $prefix = 'CUST';
        }
        $prefix = strtoupper(str_pad($prefix, 4, 'X'));

        // Cari kode acak tertinggi yang berawalan prefix dan berakhiran AC
        $existing_codes = $this->db->select('kd_customer')
            ->from('tb_customer_acak')
            ->like('kd_customer', $prefix, 'after')
            ->get()
            ->result_array();

        $max_num = 0;
        foreach ($existing_codes as $ec) {
            $code = strtoupper(trim($ec['kd_customer']));
            // Pola: PREFIX + 2 digit angka + AC, contoh AGRO01AC
            if (preg_match('/^' . preg_quote($prefix, '/') . '(\d{2})AC$/i', $code, $m)) {
                $num = (int)$m[1];
                if ($num > $max_num) {
                    $max_num = $num;
                }
            }
        }

        $next_num = $max_num + 1;
        $suggested_code = sprintf('%s%02dAC', $prefix, $next_num);

        echo json_encode([
            'status' => true,
            'suggested_code' => $suggested_code
        ]);
    }

    /**
     * AJAX Search Kios dari tb_customer untuk Select2
     */
    public function ajax_search_kios()
    {
        if (!$this->session->userdata('logged_in')) {
            echo json_encode(['results' => []]);
            return;
        }

        $q = trim((string)$this->input->get('q'));
        $this->db->select('kd_customer, nama_kios, nama_customer, regional, alamat_kios');
        $this->db->from('tb_customer');
        if (!empty($q)) {
            $this->db->group_start();
            $this->db->like('nama_kios', $q);
            $this->db->or_like('kd_customer', $q);
            $this->db->or_like('nama_customer', $q);
            $this->db->group_end();
        }
        $this->db->order_by('nama_kios', 'ASC');
        $this->db->limit(30);
        $rows = $this->db->get()->result_array();

        $results = [];
        foreach ($rows as $r) {
            $results[] = [
                'id'          => $r['nama_kios'],
                'text'        => $r['nama_kios'] . ' (' . $r['kd_customer'] . ') - ' . ($r['regional'] ?: '-'),
                'nama_kios'   => $r['nama_kios'],
                'kd_customer' => $r['kd_customer'],
                'kota'        => $r['regional'] ?? '',
                'alamat'      => $r['alamat_kios'] ?? ''
            ];
        }

        echo json_encode(['results' => $results]);
    }

    public function sync_customer_acak()
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        $file_path = FCPATH . 'cust acak.xlsx';
        if (!file_exists($file_path)) {
            $this->session->set_flashdata('error', 'File cust acak.xlsx tidak ditemukan di root aplikasi.');
            redirect('sales_order/customer_acak');
            return;
        }

        try {
            require_once FCPATH . 'vendor/autoload.php';
            $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
            $spreadsheet = $reader->load($file_path);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray();

            $customers_db = $this->M_SalesOrder->get_customers();

            $total_processed = 0;
            $now = date('Y-m-d H:i:s');

            $this->db->trans_start();
            foreach ($rows as $idx => $r) {
                if ($idx == 0) continue;

                $kd_customer = trim((string)($r[1] ?? ''));
                $nama_toko   = trim((string)($r[2] ?? ''));
                $kontak      = trim((string)($r[3] ?? ''));
                $alamat      = trim((string)($r[4] ?? ''));
                $kota        = trim((string)($r[5] ?? ''));
                $nik         = trim((string)($r[6] ?? ''));
                $npwp        = trim((string)($r[7] ?? ''));

                if (empty($kd_customer) || empty($nama_toko)) continue;

                $kd_induk = null;
                foreach ($customers_db as $c) {
                    if (!empty($c['nama_kios']) && strcasecmp(trim($c['nama_kios']), $nama_toko) === 0) {
                        $kd_induk = $c['kd_customer'];
                        break;
                    }
                }
                if (!$kd_induk) {
                    foreach ($customers_db as $c) {
                        if (!empty($c['nama_customer']) && strcasecmp(trim($c['nama_customer']), $nama_toko) === 0) {
                            $kd_induk = $c['kd_customer'];
                            break;
                        }
                    }
                }

                $existing = $this->db->get_where('tb_customer_acak', ['kd_customer' => $kd_customer])->row_array();
                if ($existing) {
                    $this->db->where('kd_customer', $kd_customer)->update('tb_customer_acak', [
                        'nama_toko'         => $nama_toko,
                        'kd_customer_induk' => $kd_induk ?: $existing['kd_customer_induk'],
                        'kontak_person'     => $kontak,
                        'alamat'            => $alamat,
                        'kota'              => $kota,
                        'nik'               => $nik,
                        'npwp'              => $npwp,
                        'updated_at'        => $now
                    ]);
                } else {
                    $this->db->insert('tb_customer_acak', [
                        'kd_customer'       => $kd_customer,
                        'nama_toko'         => $nama_toko,
                        'kd_customer_induk' => $kd_induk,
                        'kontak_person'     => $kontak,
                        'alamat'            => $alamat,
                        'kota'              => $kota,
                        'nik'               => $nik,
                        'npwp'              => $npwp,
                        'created_at'        => $now
                    ]);
                }
                $total_processed++;
            }
            $this->db->trans_complete();

            if ($this->db->trans_status()) {
                $this->session->set_flashdata('success', 'Berhasil menyinkronkan <b>' . $total_processed . ' kontak customer acak</b> dari file Excel.');
            } else {
                $this->session->set_flashdata('error', 'Terjadi kesalahan saat menyimpan data customer acak.');
            }
        } catch (Exception $e) {
            $this->session->set_flashdata('error', 'Gagal membaca file Excel: ' . $e->getMessage());
        }

        redirect('sales_order/customer_acak');
    }

    // ================================================================
    // FAKTUR PER RUTE - faktur selesai DO dalam pengiriman hari ini
    // ================================================================
    public function faktur_rute()
    {
        $this->_ensureSoRouteColumn();
        $this->M_Logistik->sync_faktur_selesai_do_for_on_delivery();

        $selected_rute = trim((string)($this->input->get('rute', true) ?? ''));

        $routes = $this->M_SalesOrder->get_today_delivery_faktur_rute_summary();
        if ($selected_rute === '' && !empty($routes)) {
            $selected_rute = $routes[0]['kd_rute'];
        }

        $fakturs = $this->M_SalesOrder->get_today_delivery_faktur_by_rute($selected_rute);

        $total_tonase = 0;
        $total_kubikasi = 0;
        foreach ($fakturs as $f) {
            $total_tonase += (float)($f['total_tonase'] ?? 0);
            $total_kubikasi += (float)($f['total_kubikasi'] ?? 0);
        }

        $data['page_title']       = 'KARISMA - Faktur per Rute';
        $data['today']            = date('Y-m-d');
        $data['routes']           = $routes;
        $data['selected_rute']    = $selected_rute;
        $data['fakturs']          = $fakturs;
        $data['batas_tonase']     = M_SalesOrder::BATAS_TONASE;
        $data['batas_kubikasi']   = M_SalesOrder::BATAS_KUBIKASI;
        $data['total_tonase']     = round($total_tonase, 3);
        $data['total_kubikasi']   = round($total_kubikasi, 4);
        $data['sisa_tonase']      = round(M_SalesOrder::BATAS_TONASE - $total_tonase, 3);
        $data['sisa_kubikasi']    = round(M_SalesOrder::BATAS_KUBIKASI - $total_kubikasi, 4);

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/faktur_rute.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    // ================================================================
    // SO RUTE - daftar semua SO open untuk penentuan rute, lalu detail per rute
    // ================================================================
    public function so_rute()
    {
        $this->_ensureSoRouteColumn();
        $this->_ensureSoSedangVerifikasiStatus();
        $this->_ensureSoLoadingVerificationColumns();

        $selected_rute = trim((string)($this->input->get('rute', true) ?? ''));
        $selected_customer_rute = trim((string)($this->input->get('customer_rute', true) ?? ''));
        $filter = [];
        if ($this->_isRestrictedSalesUser()) {
            $filter['create_by'] = $this->_getUsername();
        }
        $base_filter = $filter;
        if ($selected_rute === '' && $selected_customer_rute !== '') {
            $filter['customer_kd_rute'] = $selected_customer_rute;
        }

        $routes = $this->M_SalesOrder->get_so_rute_summary($filter);
        $sales_orders = $selected_rute !== ''
            ? $this->M_SalesOrder->get_so_by_rute($selected_rute, $filter)
            : $this->M_SalesOrder->get_open_so_for_routing($filter);

        $total_tonase = 0;
        $total_kubikasi = 0;
        $total_qty_order = 0;
        $total_qty_faktur = 0;
        $total_qty_outstanding = 0;
        foreach ($sales_orders as $so) {
            $total_tonase += (float)($so['total_tonase'] ?? 0);
            $total_kubikasi += (float)($so['total_kubikasi'] ?? 0);
            $total_qty_order += (float)($so['total_qty_order'] ?? 0);
            $total_qty_faktur += (float)($so['total_qty_faktur'] ?? 0);
            $total_qty_outstanding += (float)($so['total_qty_outstanding'] ?? 0);
        }

        $data['page_title']            = 'KARISMA - SO per Rute';
        $data['routes']                = $routes;
        $data['selected_rute']         = $selected_rute;
        $data['selected_customer_rute'] = $selected_customer_rute;
        $data['customer_route_options'] = $this->M_SalesOrder->get_open_so_customer_route_options($base_filter);
        $data['is_all_so_mode']        = ($selected_rute === '');
        $data['all_so_count']          = $this->M_SalesOrder->count_open_so_for_routing($base_filter);
        $data['sales_orders']          = $sales_orders;
        $data['batas_tonase']          = M_SalesOrder::BATAS_TONASE;
        $data['batas_kubikasi']        = M_SalesOrder::BATAS_KUBIKASI;
        $data['total_tonase']          = round($total_tonase, 3);
        $data['total_kubikasi']        = round($total_kubikasi, 4);
        $data['sisa_tonase']           = round(M_SalesOrder::BATAS_TONASE - $total_tonase, 3);
        $data['sisa_kubikasi']         = round(M_SalesOrder::BATAS_KUBIKASI - $total_kubikasi, 4);
        $data['total_qty_order']       = round($total_qty_order, 2);
        $data['total_qty_faktur']      = round($total_qty_faktur, 2);
        $data['total_qty_outstanding'] = round($total_qty_outstanding, 2);
        $this->load->model('M_DeliveryTrip');
        $active_trip = $selected_rute !== '' ? $this->M_DeliveryTrip->get_active_by_route($selected_rute) : null;
        $data['active_trip'] = $active_trip ? $this->M_DeliveryTrip->capacity_summary($active_trip['id_trip']) : null;

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/so_rute.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function bulk_update_so_rute()
    {
        if ($this->input->method() !== 'post') show_404();
        $this->_ensureSoRouteColumn();

        $target_rute = trim((string)$this->input->post('kd_rute', true));
        $current_rute = trim((string)$this->input->post('current_rute', true));
        $ids = $this->input->post('id_so', true);
        $ids = is_array($ids) ? array_values(array_unique(array_filter(array_map('intval', $ids)))) : [];
        $redirect_rute = $target_rute !== '' ? $target_rute : $current_rute;

        if (empty($ids)) {
            $this->session->set_flashdata('error', 'Pilih minimal satu SO yang akan dipindahkan.');
            redirect('sales_order/so_rute' . ($redirect_rute !== '' ? '?rute=' . rawurlencode($redirect_rute) : ''));
            return;
        }
        if ($target_rute === '' || !$this->M_SalesOrder->rute_exists($target_rute)) {
            $this->session->set_flashdata('error', 'Rute tujuan tidak valid.');
            redirect('sales_order/so_rute' . ($current_rute !== '' ? '?rute=' . rawurlencode($current_rute) : ''));
            return;
        }

        $moved = 0;
        $skipped = 0;
        foreach ($ids as $id_so) {
            $so = $this->M_SalesOrder->get_so($id_so);
            if (!$so || !in_array(($so['status'] ?? ''), ['open', 'partial'], true)) {
                $skipped++;
                continue;
            }
            if (!$this->_canAccessSo($so)) {
                $this->_denySoAccess();
                return;
            }

            $old_rute = $so['kd_rute'] ?? $so['customer_kd_rute'] ?? '';
            if ($this->M_SalesOrder->update_so_rute($id_so, $target_rute, $this->_getUsername())) {
                $moved++;
                $this->M_ActivityLog->log(
                    $so['no_so'] ?? '', '', 'UPDATE_SO_RUTE',
                    'Rute SO diubah dari ' . ($old_rute ?: '-') . ' ke ' . $target_rute . ' melalui bulk update.',
                    $this->_getUsername()
                );
            } else {
                $skipped++;
            }
        }

        if ($moved > 0) {
            $message = '<b>' . $moved . ' SO</b> berhasil dipindahkan ke rute <b>' . htmlspecialchars($target_rute) . '</b>.';
            if ($skipped > 0) {
                $message .= ' <b>' . $skipped . ' SO</b> dilewati karena tidak valid atau bukan status Open/Partial.';
            }
            $this->session->set_flashdata('success', $message);
        } else {
            $this->session->set_flashdata('error', 'Tidak ada SO yang berhasil dipindahkan.');
        }

        redirect('sales_order/so_rute?rute=' . rawurlencode($target_rute));
    }

    public function reset_so_rute()
    {
        if ($this->input->method() !== 'post') show_404();
        $this->_ensureSoRouteColumn();

        $id_so = (int)$this->input->post('id_so', true);
        $current_rute = trim((string)$this->input->post('current_rute', true));
        $redirect = 'sales_order/so_rute' . ($current_rute !== '' ? '?rute=' . rawurlencode($current_rute) : '');

        if ($id_so <= 0) {
            $this->session->set_flashdata('error', 'SO tidak valid.');
            redirect($redirect);
            return;
        }

        $so = $this->M_SalesOrder->get_so($id_so);
        if (!$so || !in_array(($so['status'] ?? ''), ['open', 'partial'], true)) {
            $this->session->set_flashdata('error', 'SO tidak ditemukan atau bukan status Open/Partial.');
            redirect($redirect);
            return;
        }
        if (!$this->_canAccessSo($so)) {
            $this->_denySoAccess();
            return;
        }

        $old_rute = trim((string)($so['kd_rute'] ?? ''));
        if ($old_rute === '') {
            $this->session->set_flashdata('warning', 'SO tersebut belum memiliki rute loading.');
            redirect($redirect);
            return;
        }

        if ($this->M_SalesOrder->clear_so_rute($id_so, $this->_getUsername())) {
            $this->M_ActivityLog->log(
                $so['no_so'] ?? '', '', 'RESET_SO_RUTE',
                'Rute SO dikosongkan dari ' . $old_rute . ' agar kembali ke Semua SO Open/Partial.',
                $this->_getUsername()
            );
            $this->session->set_flashdata('success', 'SO <b>' . htmlspecialchars($so['no_so'] ?? '') . '</b> dikembalikan ke Semua SO Open/Partial.');
        } else {
            $this->session->set_flashdata('error', 'Gagal mengembalikan SO ke Semua SO Open/Partial.');
        }

        redirect($redirect);
    }

    public function confirm_so_rute_loading()
    {
        if ($this->input->method() !== 'post') show_404();
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/json; charset=utf-8');

        $this->_ensureSoRouteColumn();
        $this->_ensureSoSedangVerifikasiStatus();
        $this->_ensureSoLoadingVerificationColumns();

        $kd_rute = trim((string)$this->input->post('kd_rute', true));
        $note = trim((string)$this->input->post('note', true));
        if ($kd_rute === '' || !$this->M_SalesOrder->rute_exists($kd_rute)) {
            echo json_encode(['msg' => 'error', 'message' => 'Rute tidak valid.']);
            exit;
        }
        $rute_loading = $this->M_Logistik->get_rute_do($kd_rute);
        if (
            !$rute_loading
            || !in_array(strtoupper((string)($rute_loading->jenis_rute ?? '')), ['LK', 'KK'], true)
        ) {
            echo json_encode([
                'msg'     => 'error',
                'message' => 'Rute belum terdaftar sebagai rute LK atau KK.'
            ]);
            exit;
        }

        $filter = [];
        if ($this->_isRestrictedSalesUser()) {
            $filter['create_by'] = $this->_getUsername();
        }

        $sales_orders = $this->M_SalesOrder->get_so_by_rute($kd_rute, $filter);
        if (empty($sales_orders)) {
            echo json_encode(['msg' => 'error', 'message' => 'Tidak ada SO Open pada rute ini.']);
            exit;
        }

        $total_tonase_loading = 0;
        $total_kubikasi_loading = 0;
        foreach ($sales_orders as $so) {
            if (in_array(($so['status'] ?? ''), ['open', 'partial'], true)) {
                $total_tonase_loading += (float)($so['total_tonase'] ?? 0);
                $total_kubikasi_loading += (float)($so['total_kubikasi'] ?? 0);
            }
        }
        if ($total_tonase_loading > M_SalesOrder::BATAS_TONASE) {
            echo json_encode([
                'msg' => 'error',
                'message' => 'Tonase rute melebihi batas maksimal ' . M_SalesOrder::BATAS_TONASE
                    . ' ton. Total: ' . round($total_tonase_loading, 3) . ' ton.'
            ]);
            exit;
        }
        if ($total_kubikasi_loading > M_SalesOrder::BATAS_KUBIKASI) {
            echo json_encode([
                'msg' => 'error',
                'message' => 'Kubikasi rute melebihi batas maksimal ' . M_SalesOrder::BATAS_KUBIKASI
                    . ' m3. Total: ' . round($total_kubikasi_loading, 4) . ' m3.'
            ]);
            exit;
        }

        $confirm_by = $this->_getUsername();
        $this->load->model('M_DeliveryTrip');
        $existing_trip = $this->M_DeliveryTrip->get_active_by_route($kd_rute);
        $trip = $existing_trip ?: $this->M_DeliveryTrip->get_or_create(
            $kd_rute,
            date('Y-m-d'),
            $confirm_by
        );
        if (!$trip) {
            echo json_encode(['msg' => 'error', 'message' => 'Gagal membuat Trip Pengiriman untuk rute ini.']);
            exit;
        }
        $is_additional = in_array($trip['status'], ['MENUNGGU_TAMBAHAN', 'PROSES_TAMBAHAN'], true);
        $trip_has_do = $this->M_DeliveryTrip->check_has_do($trip['id_trip']);
        if ($existing_trip && $trip_has_do && !$is_additional) {
            echo json_encode([
                'msg' => 'error',
                'message' => 'Trip rute ini sudah memiliki DO. Checker atau Admin Logistik harus membuka Tambahan Muatan terlebih dahulu.'
            ]);
            exit;
        }
        if ($is_additional) {
            $current_capacity = $this->M_DeliveryTrip->capacity_summary($trip['id_trip']);
            if (
                !$current_capacity
                || ($current_capacity['loaded_tonase'] + $current_capacity['reserved_tonase'] + $total_tonase_loading) > (float)$current_capacity['kapasitas_tonase'] + 0.000001
                || ($current_capacity['loaded_kubikasi'] + $current_capacity['reserved_kubikasi'] + $total_kubikasi_loading) > (float)$current_capacity['kapasitas_kubikasi'] + 0.000001
            ) {
                echo json_encode(['msg' => 'error', 'message' => 'SO tambahan melebihi sisa kapasitas Trip Pengiriman.']);
                exit;
            }
        }
        $updated = 0;
        foreach ($sales_orders as $so) {
            if (!in_array(($so['status'] ?? ''), ['open', 'partial'], true)) {
                continue;
            }

            $this->M_DeliveryTrip->attach_so($trip['id_trip'], $so['id_so'], $is_additional);
            if ($this->M_SalesOrder->update_status($so['id_so'], 'sedang_verifikasi', $confirm_by)) {
                $updated++;
                $description = 'SO dikonfirmasi siap loading oleh Sales. Status berubah menjadi Verifikasi untuk rute ' . $kd_rute . '.';
                if ($note !== '') {
                    $description .= ' Catatan: ' . $note;
                }
                $this->M_ActivityLog->log(
                    $so['no_so'] ?? '', '', 'SO_SIAP_LOADING',
                    $description,
                    $confirm_by
                );
            }
        }

        if ($updated <= 0) {
            echo json_encode(['msg' => 'error', 'message' => 'Tidak ada SO yang berhasil dikonfirmasi.']);
            exit;
        }

        $this->db->insert('tb_log_confirm_sales', [
            'kd_do'      => $kd_rute,
            'action'     => 'siap',
            'note'       => $note,
            'confirm_by' => $confirm_by,
            'confirm_at' => date('Y-m-d H:i:s'),
        ]);

        // Catat rute ke aktivitas Checker sesuai jenis rute LK atau KK.
        $checker_synced = $this->M_Checker->sync_route_activity(
            $kd_rute,
            'siap_loading',
            $confirm_by
        );
        if (!$checker_synced) {
            echo json_encode([
                'msg'     => 'error',
                'message' => 'Status SO sudah diperbarui, tetapi rute gagal dicatat ke halaman Checker.'
            ]);
            exit;
        }

        $capacity = $this->M_DeliveryTrip->validate_capacity($trip['id_trip']);
        if (!$capacity['valid']) {
            echo json_encode(['msg' => 'error', 'message' => $capacity['message']]);
            exit;
        }
        if ($is_additional) {
            $this->M_DeliveryTrip->set_status($trip['id_trip'], 'PROSES_TAMBAHAN');
        }

        echo json_encode([
            'msg'     => 'success',
            'message' => $updated . ' SO rute ' . $kd_rute
                . ' berubah menjadi Verifikasi dan masuk ke Loading Checker.'
        ]);
        exit;
    }

    // ================================================================
    // ACTIVITY LOG
    // ================================================================
    public function activity_log()
    {
        $per_page = 20;
        $page     = (int)($this->input->get('page') ?? 1);
        $offset   = ($page - 1) * $per_page;

        $filter = [
            'no_so'        => $this->input->get('no_so',   true) ?? '',
            'aksi'         => $this->input->get('aksi',    true) ?? '',
            'tanggal'      => $this->input->get('tanggal', true) ?? '',
            'keyword'      => $this->input->get('keyword', true) ?? '',
            'exclude_aksi' => ['BUAT_FAKTUR'],
        ];

        $data['page_title'] = 'KARISMA - Activity Log SO';
        $data['logs']       = $this->_hydrate_missing_log_detail_produk(
            $this->M_ActivityLog->get_filtered($filter, $per_page, $offset)
        );
        $data['total']      = $this->M_ActivityLog->count_filtered($filter);
        $data['filter']     = array_diff_key($filter, ['exclude_aksi' => true]);
        $data['per_page']   = $per_page;
        $data['page']       = $page;

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/so_activity_log.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function activity_log_so($id_so)
    {
        $so   = $this->M_SalesOrder->get_so($id_so);
        if (!$this->_canAccessSo($so)) {
            if (ob_get_level()) ob_end_clean();
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['status' => 'error', 'message' => 'Akses ditolak'], JSON_UNESCAPED_UNICODE);
            return;
        }
        $logs = $this->_hydrate_missing_log_detail_produk(
            $this->M_ActivityLog->get_by_no_so($so['no_so'] ?? '')
        );
        $logs = array_values(array_filter($logs, function($log) {
            return strtoupper((string)($log['aksi'] ?? '')) !== 'BUAT_FAKTUR';
        }));

        if (ob_get_level()) ob_end_clean();
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'ok', 'data' => $logs], JSON_UNESCAPED_UNICODE);
    }

    // ================================================================
    // AJAX — get_stock
    // ================================================================
    public function get_stock()
    {
        if (ob_get_level()) ob_end_clean();
        try {
            $kd_barang = $this->input->get('kd_barang', true) ?: null;
            $gudang_id = $this->input->get('gudang_id', true);
            $gudang_id = ($gudang_id !== null && $gudang_id !== '') ? (string)$gudang_id : null;
            $exclude_id_so = (int)($this->input->get('exclude_id_so', true) ?: 0);
            if ($exclude_id_so > 0) {
                $exclude_so = $this->M_SalesOrder->get_so($exclude_id_so);
                if (!$exclude_so || !$this->_canAccessSo($exclude_so)) {
                    $exclude_id_so = 0;
                }
            }

            $stock = $this->M_SalesOrder->get_available_stock_with_dimensi(
                $gudang_id,
                $kd_barang,
                $exclude_id_so ?: null
            );

            foreach ($stock as &$row) {
                $row['available_stock'] = (float)($row['available_stock'] ?? 0);
                $row['available_box']   = (int)($row['available_box']    ?? 0);
                $row['available_ecer']  = (int)($row['available_ecer']   ?? 0);
                $row['berat_gram']      = (float)($row['berat_gram']     ?? 0);
                $row['kubikasi_m3']     = (float)($row['kubikasi_m3']    ?? 0);
                $row['hpp']             = (float)($row['hpp']            ?? 0);
                $row['isi_per_box']     = (int)($row['isi_per_box']      ?? 1);
                $row['gudang_id']       = (string)($row['gudang_id']     ?? '');
                $row['gudang']          = (string)($row['gudang']        ?? $row['gudang_id']);
                $row['stock_key']       = implode('|', [
                    $row['stock_batch_id'] ?? $row['id'] ?? '',
                    $row['kd_barang'] ?? '',
                    $row['gudang_id'] ?? '',
                    $row['no_lot'] ?? '',
                    $row['exp_date'] ?? $row['expired_date'] ?? '',
                ]);

                foreach (['kd_barang','nama_barang','satuan','exp_date','no_lot','gudang','gudang_id','stock_key'] as $f) {
                    if (isset($row[$f])) {
                        $row[$f] = mb_convert_encoding((string)$row[$f], 'UTF-8', 'UTF-8');
                    }
                }
            }
            unset($row);

            $json = json_encode(['status' => 'ok', 'data' => $stock], JSON_UNESCAPED_UNICODE);
            if ($json === false) throw new Exception('json_encode failed: ' . json_last_error_msg());

            header('Content-Type: application/json; charset=utf-8');
            echo $json;
        } catch (Exception $e) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    // ================================================================
    // AJAX — get_barang
    // ================================================================
    public function get_barang()
    {
        if (ob_get_level()) ob_end_clean();
        $kd_barang = $this->input->get('kd_barang', true);
        $barang    = $this->M_SalesOrder->get_detail_barang($kd_barang);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'ok', 'data' => $barang], JSON_UNESCAPED_UNICODE);
    }

    // ================================================================
    // PRIVATE — parse POST detail SO
    // ================================================================
    private function _parse_number_input($value)
    {
        if (is_int($value) || is_float($value)) {
            return (float)$value;
        }
        $value = trim((string)$value);
        if ($value === '') return 0.0;

        $value = preg_replace('/[^\d,.\-]/', '', $value);
        if ($value === '' || $value === '-') return 0.0;

        // Jika ada titik DAN koma (misal: "1.250.000,50" atau "1,250,000.50")
        if (strpos($value, '.') !== false && strpos($value, ',') !== false) {
            if (strrpos($value, ',') > strrpos($value, '.')) {
                // Format ID: 1.250.000,50 -> 1250000.50
                $value = str_replace('.', '', $value);
                $value = str_replace(',', '.', $value);
            } else {
                // Format EN: 1,250,000.50 -> 1250000.50
                $value = str_replace(',', '', $value);
            }
        } elseif (strpos($value, '.') !== false) {
            // Hanya ada titik (misal: "95.000", "1.250.000", atau "95.5")
            if (substr_count($value, '.') > 1) {
                // Ribuan multiple: "1.250.000" -> 1250000
                $value = str_replace('.', '', $value);
            } else {
                // 1 titik: cek apakah ribuan ("95.000") atau desimal ("95.5")
                $parts = explode('.', $value);
                if (isset($parts[1]) && strlen($parts[1]) === 3) {
                    // Tepat 3 digit di belakang titik -> ribuan (95.000, 5.000, 100.500)
                    $value = $parts[0] . $parts[1];
                } else {
                    // Desimal pecahan (misal 95.5, 95.25)
                }
            }
        } elseif (strpos($value, ',') !== false) {
            // Hanya ada koma (misal: "95,5" atau "1,250,000" atau "95,000")
            if (substr_count($value, ',') > 1) {
                $value = str_replace(',', '', $value);
            } else {
                $parts = explode(',', $value);
                if (isset($parts[1]) && strlen($parts[1]) === 3 && (int)$parts[1] === 0) {
                    // Format EN ribuan: 95,000 -> 95000
                    $value = $parts[0] . $parts[1];
                } else {
                    // Desimal format ID: 95,5 -> 95.5
                    $value = str_replace(',', '.', $value);
                }
            }
        }

        return (float)$value;
    }

    private function _parse_detail_post($post)
    {
        $details = [];
        if (empty($post['kd_barang']) || !is_array($post['kd_barang'])) return $details;
        $allowed_harga_approval = ['direksi', 'manager sc', 'kadep keu & sc'];

        foreach ($post['kd_barang'] as $i => $kd) {
            if (empty($kd)) continue;

            $hrg         = $this->_parse_number_input($post['hrg_satuan'][$i] ?? 0);
            $hrg_pk      = $this->_parse_number_input($post['hrg_pokok'][$i]   ?? 0);
            $is_ubah_harga = $hrg > 0 && $hrg_pk > 0 && abs($hrg - $hrg_pk) > 0.001;
            $harga_approval_by = strtolower(trim((string)($post['harga_approval_by'][$i] ?? '')));
            if (!$is_ubah_harga || !in_array($harga_approval_by, $allowed_harga_approval, true)) {
                $harga_approval_by = '';
            }
            $qty_box     = $this->_parse_number_input($post['qty_box'][$i]      ?? 0);
            $qty_satuan  = $this->_parse_number_input($post['qty_satuan'][$i]   ?? 0);
            $isi_per_box = max(1, (int)($post['isi_per_box'][$i] ?? 1));
            $pajak       = $this->_parse_number_input($post['pajak'][$i]        ?? 0);
            $disc        = $this->_parse_number_input($post['disc'][$i]         ?? 0);
            $qty_kecil   = ($qty_box * $isi_per_box) + $qty_satuan;

            $subtotal_before_disc = $hrg * $qty_kecil;
            $subtotal_after_disc  = $subtotal_before_disc * (1 - $disc / 100);
            $total_tax            = $subtotal_after_disc  * (1 + $pajak / 100);
            $details[] = [
                'kd_barang'            => $kd,
                'nama_barang'          => $post['nama_barang'][$i]  ?? '',
                'qty'                  => $qty_kecil,
                'qty_box'              => $qty_box,
                'qty_satuan'           => $qty_satuan,
                'isi_per_box'          => $isi_per_box,
                'satuan'               => $post['satuan'][$i]        ?? '',
                'expired_date'         => $post['expired_date'][$i]  ?? '',
                'no_lot'               => $post['no_lot'][$i]        ?? null,
                'pajak'                => $pajak,
                'disc'                 => $disc,
                'subtotal_before_disc' => $subtotal_before_disc,
                'subtotal_after_disc'  => $subtotal_after_disc,
                'hrg_satuan'           => $hrg,
                'hrg_pokok'            => $hrg_pk,
                'harga_approval_by'     => $harga_approval_by,
                'total_harga'          => $total_tax,
                'berat_gram'           => $this->_parse_number_input($post['berat_gram'][$i]  ?? 0),
                'kubikasi_m3'          => $this->_parse_number_input($post['kubikasi_m3'][$i] ?? 0),
                'create_by'            => $this->_getUsername(),
            ];
        }
        return $details;
    }

    private function _validate_harga_approval(array $details)
    {
        return [];
    }

    private function _format_detail_produk_log(array $details)
    {
        return array_map(function($d) {
            $nama = $d['nama_barang'] ?? '-';
            $box = $d['qty_box'] ?? 0;
            $ecer = $d['qty_satuan'] ?? 0;
            $total = $d['qty'] ?? 0;

            return $nama
                . ' | Box: ' . $box
                . ' | Ecer: ' . $ecer . ' pcs'
                . ' | Total: ' . $total . ' pcs';
        }, $details);
    }

    private function _hydrate_missing_log_detail_produk(array $logs)
    {
        $cache = [];
        foreach ($logs as &$log) {
            if (!empty($log['detail_produk']) || empty($log['no_so'])) {
                continue;
            }

            $aksi = strtoupper((string)($log['aksi'] ?? ''));
            if (!in_array($aksi, ['CREATE_SO', 'UPDATE_SO', 'REKAM_SO'], true)) {
                continue;
            }

            $no_so = (string)$log['no_so'];
            if (!array_key_exists($no_so, $cache)) {
                $so = $this->db
                    ->select('id_so')
                    ->get_where('tbso_sales_order', ['no_so' => $no_so])
                    ->row_array();

                $cache[$no_so] = '';
                if ($so) {
                    $detail_str = $this->_format_detail_produk_log(
                        $this->M_SalesOrder->get_so_detail($so['id_so'])
                    );
                    $cache[$no_so] = implode("\n", $detail_str);
                }
            }

            $log['detail_produk'] = $cache[$no_so];
        }
        unset($log);

        return $logs;
    }

    // ================================================================
    // PRIVATE — parse POST item faktur
    // ================================================================
    private function _parse_faktur_items($post)
    {
        $items = [];
        if (empty($post['id_so_detail']) || !is_array($post['id_so_detail'])) return $items;

        foreach ($post['id_so_detail'] as $i => $id_so_detail) {
            if (empty($id_so_detail)) continue;

            $hrg         = $this->_parse_number_input($post['hrg_satuan'][$i]  ?? 0);
            $hrg_pk      = $this->_parse_number_input($post['hrg_pokok'][$i]   ?? 0);
            $isi_per_box = max(1, (int)($post['isi_per_box'][$i] ?? 1));
            if (isset($post['qty_box_input'][$i]) || isset($post['qty_pcs_input'][$i])) {
                $qty_box_input = $this->_parse_number_input($post['qty_box_input'][$i] ?? 0);
                $qty_pcs_input = $this->_parse_number_input($post['qty_pcs_input'][$i] ?? 0);
                $qty = ($qty_box_input * $isi_per_box) + $qty_pcs_input;
            } else {
                $qty_input   = isset($post['qty_input'][$i])
                    ? $this->_parse_number_input($post['qty_input'][$i])
                    : $this->_parse_number_input($post['qty_faktur'][$i] ?? 0);
                $qty_mode    = strtolower(trim($post['qty_mode'][$i] ?? 'pcs'));
                $qty         = $qty_mode === 'box' ? ($qty_input * $isi_per_box) : $qty_input;
            }
            if ($qty <= 0) continue; // lewati item dengan qty 0

            $pajak       = $this->_parse_number_input($post['pajak'][$i]        ?? 0);
            $disc        = $this->_parse_number_input($post['disc'][$i]         ?? 0);

            $subtotal_before_disc = $hrg * $qty;
            $subtotal_after_disc  = $subtotal_before_disc * (1 - $disc / 100);
            $total_harga          = $subtotal_after_disc;

            $items[] = [
                'id_so_detail'         => $id_so_detail,
                'kd_barang'            => $post['kd_barang'][$i]      ?? '',
                'nama_barang'          => $post['nama_barang'][$i]     ?? '',
                'no_lot'               => $post['no_lot'][$i]          ?? null,
                'expired_date'         => $post['expired_date'][$i]    ?? '',
                'qty'                  => $qty,
                'qty_box'              => floor($qty / $isi_per_box),
                'qty_satuan'           => fmod($qty, $isi_per_box),
                'isi_per_box'          => $isi_per_box,
                'satuan'               => $post['satuan'][$i]          ?? '',
                'hrg_satuan'           => $hrg,
                'hrg_pokok'            => $hrg_pk,
                'disc'                 => $disc,
                'pajak'                => $pajak,
                'subtotal_before_disc' => $subtotal_before_disc,
                'subtotal_after_disc'  => $subtotal_after_disc,
                'total_harga'          => $total_harga,
                'berat_gram'           => (float)($post['berat_gram'][$i]  ?? 0),
                'kubikasi_m3'          => (float)($post['kubikasi_m3'][$i] ?? 0),
            ];
        }
        return $items;
    }

    // ================================================================
    // LIST DO (tidak berubah)
    // ================================================================
    public function list_do()
    {
        $data['page_title'] = 'KARISMA - SALES - LIST DO';
        $data['listdo']     = $this->M_Logistik->get_do_for_sales();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/list_do.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function detail_do($kd_do)
    {
        $query = $this->db->query("
            SELECT x.norut, d.nama_customer AS nama_kios, d.telp1, d.telp2,
                   x.kd_rute, d.regional, x.id, x.kd_faktur, x.tgl_transaksi,
                   x.note_faktur, c.kode_barang AS kd_system, c.nama_barang AS nm_barang,
                   x.no_lot, x.nominal_p, x.jtempo, x.tgl_exp, x.satuan,
                   x.status, x.kd_do, x.qty,
                   (c.panjang * c.lebar * c.tinggi) AS dimensi,
                   FLOOR(x.qty / NULLIF((c.panjang * c.lebar * c.tinggi), 0)) AS qty_box,
                   (x.qty % NULLIF((c.panjang * c.lebar * c.tinggi), 0)) AS qty_pcs
            FROM (
                SELECT a.id, a.norut, a.kd_do, a.kd_customer, a.kd_rute,
                       a.kd_faktur, a.tgl_transaksi, a.kd_barang, a.no_lot,
                       a.tgl_exp, a.nominal_p, a.jtempo, a.note_faktur,
                       a.satuan, a.status, SUM(a.qty) AS qty
                FROM tb_detail_do a
                JOIN tb_do b ON b.kd_do = a.kd_do
                WHERE b.kd_do = ?
                GROUP BY a.id, a.norut, a.kd_do, a.kd_customer, a.kd_rute,
                         a.kd_faktur, a.tgl_transaksi, a.kd_barang, a.no_lot,
                         a.tgl_exp, a.nominal_p, a.jtempo, a.satuan, a.status
            ) x
            JOIN tbpo_barang c ON c.kode_barang = x.kd_barang
            JOIN tb_customer d ON d.kd_customer = x.kd_customer
            ORDER BY d.nama_customer ASC, x.kd_faktur ASC, c.nama_barang ASC
        ", [$kd_do]);

        $query1 = $this->db->query("
            SELECT b.id, b.kd_do, b.regional, b.nolambung, b.driver, b.status,
                   lcs.action AS sales_confirm_status,
                   lcs.confirm_by AS sales_confirm_by,
                   lcs.confirm_at AS sales_confirm_at,
                   lcs.note AS sales_confirm_note,
                   COUNT(DISTINCT a.kd_barang) AS total_barang,
                   ROUND(SUM(a.qty * m.berat)/1000000, 2) AS total_tonase_faktur,
                   ROUND(SUM(a.qty * m.kubikasi), 2) AS total_kubikasi,
                   COUNT(DISTINCT a.kd_customer) AS totalfaktur
            FROM tb_detail_do a
            JOIN tb_do b ON b.kd_do = a.kd_do
            LEFT JOIN tb_log_confirm_sales lcs
                ON lcs.id = (
                    SELECT l2.id
                    FROM tb_log_confirm_sales l2
                    WHERE l2.kd_do = b.kd_do
                    ORDER BY l2.confirm_at DESC, l2.id DESC
                    LIMIT 1
                )
            JOIN tbpo_barang m ON m.kode_barang = a.kd_barang
            WHERE b.kd_do = ?
            GROUP BY b.id, b.kd_do, b.regional, b.nolambung, b.driver, b.status,
                     lcs.action, lcs.confirm_by, lcs.confirm_at, lcs.note
        ", [$kd_do]);

        $query2      = $this->db->where('kd_do', $kd_do)->get('tb_do');
        $log_confirm = $this->M_Logistik->get_log_confirm_sales($kd_do);

        $data['page_title']  = 'KARISMA - SALES - DETAIL DO';
        $data['kdo']         = $query1->result();
        $data['dostatus']    = $query2->result();
        $data['data_list']   = $query->result();
        $data['log_confirm'] = $log_confirm;
        $data['kd_do']       = $kd_do;

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/detail_do_sales.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function confirm_loading()
    {
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/json; charset=utf-8');

        $kd_do      = $this->input->post('kd_do');
        $action     = $this->input->post('action');
        $note       = $this->input->post('note') ?? '';
        $confirm_by = $this->session->userdata('nama');

        if (!$kd_do || !in_array($action, ['siap', 'belum_siap'])) {
            echo json_encode(['msg' => 'error', 'message' => 'Data tidak valid']);
            exit;
        }

        $do = $this->db->where('kd_do', $kd_do)->where('status', 2)->get('tb_do')->row();
        if (!$do) {
            echo json_encode(['msg' => 'error', 'message' => 'DO tidak ditemukan atau sudah dikonfirmasi']);
            exit;
        }

        $this->M_Logistik->update_sales_confirm($kd_do, $action, $confirm_by, $note);

        if ($action === 'siap') {
            $this->M_Logistik->insertlog_do([
                'kd_do'      => $kd_do,
                'tgl_input'  => date('d/m/Y'),
                'keterangan' => 'SALES CONFIRM - SIAP LOADING oleh ' . $confirm_by,
                'inputer'    => $confirm_by,
            ]);
            $this->M_Checker->sync_do_activity($kd_do, 'siap_loading', $confirm_by);
        }

        $msg = ($action === 'siap')
            ? 'Konfirmasi Siap Loading berhasil. DO sekarang On Delivery.'
            : 'DO ditandai Belum Siap Loading.';

        echo json_encode(['msg' => 'success', 'message' => $msg, 'action' => $action]);
        exit;
    }

    public function confirm_rute_loading()
    {
        $this->_ensureSoRouteColumn();

        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/json; charset=utf-8');

        $kd_rute = trim((string)$this->input->post('kd_rute', true));
        $note = trim((string)$this->input->post('note', true));
        if ($kd_rute === '' || strtoupper($kd_rute) === 'TANPA_RUTE') {
            echo json_encode(['msg' => 'error', 'message' => 'Rute tidak valid.']);
            exit;
        }

        if (!$this->M_Logistik->get_rute_do($kd_rute)) {
            echo json_encode([
                'msg'     => 'error',
                'message' => 'Rute belum terdaftar sebagai rute LK atau KK.'
            ]);
            exit;
        }

        $confirm_by = $this->_getUsername();
        $created = $this->M_Logistik->create_ready_do_from_faktur_rute($kd_rute, $note, $confirm_by);

        if (!$created) {
            echo json_encode([
                'msg'     => 'error',
                'message' => 'Tidak ada faktur confirmed yang dapat diproses untuk rute ini.'
            ]);
            exit;
        }

        $this->M_Logistik->insertlog_do([
            'kd_do'      => $created['kd_do'],
            'tgl_input'  => date('d/m/Y'),
            'keterangan' => 'SALES SIAP LOADING RUTE ' . $kd_rute . ' oleh ' . $confirm_by,
            'inputer'    => $confirm_by,
        ]);

        $this->M_Checker->sync_route_activity($kd_rute, 'siap_loading', $confirm_by);

        echo json_encode([
            'msg'     => 'success',
            'message' => 'DO ' . $created['kd_do'] . ' dibuat sebagai Proses DO dari '
                . $created['total_faktur'] . ' faktur rute ' . $kd_rute . '.'
        ]);
        exit;
    }

    public function repost_faktur_item()
    {
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/json; charset=utf-8');

        if ($this->input->method() !== 'post') {
            echo json_encode(['status' => false, 'message' => 'Method tidak valid']);
            exit;
        }

        $id_faktur  = (int)$this->input->post('id_faktur');
        $id_fd_list = $this->input->post('id_fd_list'); // array of int
        $repost_by  = $this->session->userdata('username') ?? 'system';

        if ($id_faktur <= 0 || empty($id_fd_list)) {
            echo json_encode(['status' => false, 'message' => 'Data tidak valid']);
            exit;
        }

        $id_fd_list = array_map('intval', (array)$id_fd_list);

        $this->load->model('M_SalesOrder');
        $result = $this->M_SalesOrder->repost_item_faktur($id_faktur, $id_fd_list, $repost_by);

        if (!empty($result['errors'])) {
            echo json_encode(['status' => false, 'message' => implode('<br>', $result['errors'])]);
            exit;
        }

        $faktur_info = $this->db->get_where('tbso_faktur_penjualan', ['id_faktur' => $id_faktur])->row_array();
        $this->M_FakturLog->log(
            $faktur_info['no_so'] ?? null,
            $faktur_info['no_faktur'] ?? null,
            $id_faktur,
            'REPOST_ITEM',
            'Admin SC merepost ' . count($id_fd_list) . ' item faktur kembali ke SO.',
            $repost_by
        );

        echo json_encode([
            'status'  => true,
            'message' => 'Item berhasil direpost ke SO.',
            'faktur_cancelled' => ($result['sisa_detail'] === 0),
        ]);
        exit;
    }

    public function get_faktur_detail_json()
    {
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/json; charset=utf-8');

        $id_faktur = (int)$this->input->get('id_faktur');
        if ($id_faktur <= 0) {
            echo json_encode(['status' => false, 'message' => 'ID tidak valid']);
            exit;
        }

        // Cek faktur
        $faktur = $this->db->get_where('tbso_faktur_penjualan', ['id_faktur' => $id_faktur])->row_array();
        if (!$faktur) {
            echo json_encode(['status' => false, 'message' => 'Faktur tidak ditemukan']);
            exit;
        }

        $this->load->model('M_SalesOrder');
        $items = $this->M_SalesOrder->get_faktur_detail($id_faktur);

        // Format expired_date untuk tampilan
        foreach ($items as &$item) {
            if (!empty($item['expired_date']) && $item['expired_date'] !== '0000-00-00') {
                $item['expired_date'] = date('d/m/Y', strtotime($item['expired_date']));
            } else {
                $item['expired_date'] = null;
            }
        }

        echo json_encode(['status' => true, 'items' => $items]);
        exit;
    }

    public function get_faktur_detail_info_json()
    {
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/json; charset=utf-8');

        $id_faktur = (int)$this->input->get('id_faktur');
        if ($id_faktur <= 0) {
            echo json_encode(['status' => false, 'message' => 'ID tidak valid']);
            exit;
        }

        $faktur = $this->db->get_where('tbso_faktur_penjualan', ['id_faktur' => $id_faktur])->row_array();
        if (!$faktur) {
            echo json_encode(['status' => false, 'message' => 'Faktur tidak ditemukan']);
            exit;
        }

        $this->load->model('M_SalesOrder');
        $items = $this->M_SalesOrder->get_faktur_detail($id_faktur);

        foreach ($items as &$item) {
            if (!empty($item['expired_date']) && $item['expired_date'] !== '0000-00-00') {
                $item['expired_date'] = date('d/m/Y', strtotime($item['expired_date']));
            } else {
                $item['expired_date'] = null;
            }
        }

        echo json_encode([
            'status' => true,
            'faktur' => $faktur,
            'items' => $items
        ]);
        exit;
    }

    public function kembalikan_so_ke_sales()
    {
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/json; charset=utf-8');

        if ($this->input->method() !== 'post') {
            echo json_encode(['status' => false, 'message' => 'Method tidak valid']);
            exit;
        }

        if (!$this->_canAccessAdminSc()) {
            echo json_encode(['status' => false, 'message' => 'Akses ditolak']);
            exit;
        }

        $id_so     = (int)$this->input->post('id_so');
        $update_by = $this->_getUsername();

        if ($id_so <= 0) {
            echo json_encode(['status' => false, 'message' => 'ID SO tidak valid']);
            exit;
        }

        $so = $this->M_SalesOrder->get_so($id_so);
        if (!$so || !$this->_canAccessSo($so)) {
            echo json_encode(['status' => false, 'message' => 'SO tidak ditemukan atau akses ditolak']);
            exit;
        }

        $result = $this->M_SalesOrder->kembalikan_so_ke_sales($id_so, $update_by);

        if (!empty($result['errors'])) {
            echo json_encode(['status' => false, 'message' => implode('<br>', $result['errors'])]);
            exit;
        }

        $this->M_ActivityLog->log(
            $so['no_so'] ?? '', '', 'KEMBALIKAN_SO_KE_SALES',
            'SO dikembalikan ke Sales oleh Admin SC. Status baru: ' . $result['new_status'],
            $update_by
        );

        $this->M_FakturLog->log(
            $so['no_so'] ?? '',
            null,
            null,
            'KEMBALIKAN_SO',
            'Admin SC mengembalikan SO ' . ($so['no_so'] ?? '') . ' ke Sales. Status baru: ' . $result['new_status'],
            $update_by
        );

        $message = 'SO berhasil dikembalikan ke Sales dengan status <b>' . $result['new_status'] . '</b>.';
        
        // Jika DO otomatis dibuat karena matching barang tidak terfaktur = tidak dimuat
        if (!empty($result['do_created'])) {
            $message .= '<br><br>🎉 <b>DO ' . htmlspecialchars($result['do_created']) . '</b> berhasil dibuat otomatis karena barang yang tidak terfaktur cocok dengan barang yang tidak dimuat (checker loading).';
        }

        echo json_encode([
            'status'     => true,
            'message'    => $message,
            'new_status' => $result['new_status'],
            'do_created' => $result['do_created'] ?? null,
        ]);
        exit;
    }

    public function get_faktur_activity_log_json()
    {
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/json; charset=utf-8');

        if (!$this->_canAccessAdminSc()) {
            echo json_encode(['status' => false, 'message' => 'Akses ditolak']);
            exit;
        }

        $id_faktur = $this->input->get('id_faktur', true);
        $no_faktur = $this->input->get('no_faktur', true);
        $no_so     = $this->input->get('no_so', true);
        $keyword   = $this->input->get('keyword', true);
        $limit     = (int)($this->input->get('limit', true) ?: 100);

        $logs = $this->M_FakturLog->get_filtered([
            'id_faktur' => $id_faktur,
            'no_faktur' => $no_faktur,
            'no_so'     => $no_so,
            'keyword'   => $keyword,
        ], $limit);

        foreach ($logs as &$log) {
            $log['formatted_date'] = !empty($log['created_at']) ? date('d/m/Y H:i:s', strtotime($log['created_at'])) : '-';
        }
        unset($log);

        echo json_encode(['status' => true, 'data' => $logs]);
        exit;
    }

    public function admin_sc_activity_log()
    {
        if (!$this->_canAccessAdminSc()) {
            $this->_denyAdminScAccess();
            return;
        }

        $per_page = 25;
        $page     = max(1, (int)($this->input->get('page') ?? 1));
        $offset   = ($page - 1) * $per_page;

        $filter = [
            'no_so'     => $this->input->get('no_so',   true) ?? '',
            'no_faktur' => $this->input->get('no_faktur', true) ?? '',
            'aksi'      => $this->input->get('aksi',    true) ?? '',
            'tanggal'   => $this->input->get('tanggal', true) ?? '',
            'keyword'   => $this->input->get('keyword', true) ?? '',
        ];

        $data['page_title'] = 'KARISMA - Activity Log Admin SC';
        $data['logs']       = $this->M_FakturLog->get_filtered($filter, $per_page, $offset);
        $data['total']      = $this->M_FakturLog->count_filtered($filter);
        $data['filter']     = $filter;
        $data['per_page']   = $per_page;
        $data['page']       = $page;
        $data['total_pages']= ceil($data['total'] / $per_page);

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/admin_sc_activity_log.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function admin_sc_minta_approval_harga($id_so)
    {
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/json; charset=utf-8');

        if ($this->input->method() !== 'post') {
            echo json_encode(['msg' => 'error', 'message' => 'Method tidak valid.']);
            exit;
        }

        if (!$this->_canAccessAdminSc()) {
            echo json_encode(['msg' => 'error', 'message' => 'Anda tidak memiliki akses.']);
            exit;
        }

        $id_so_detail = (int)$this->input->post('id_so_detail', true);
        $harga_baru = (float)$this->input->post('harga', true);

        if ($id_so_detail <= 0 || $harga_baru <= 0) {
            echo json_encode(['msg' => 'error', 'message' => 'Parameter tidak valid.']);
            exit;
        }

        $old_detail = $this->db->get_where('tbso_sales_order_detail', ['id' => $id_so_detail])->row_array();
        if (!$old_detail) {
            echo json_encode(['msg' => 'error', 'message' => 'Item SO tidak ditemukan.']);
            exit;
        }

        $harga_lama = (float)$old_detail['hrg_satuan'];
        if (abs($harga_lama - $harga_baru) < 0.01) {
            echo json_encode(['msg' => 'error', 'message' => 'Harga baru sama dengan harga saat ini.']);
            exit;
        }

        // Hapus request pending sebelumnya untuk item ini agar tidak menumpuk
        $this->db->where([
            'id_so_detail' => $id_so_detail,
            'status' => 'pending'
        ])->delete('tbso_approval_harga');

        $data_request = [
            'id_so' => $id_so,
            'id_so_detail' => $id_so_detail,
            'harga_lama' => $harga_lama,
            'harga_baru' => $harga_baru,
            'requested_by' => $this->_getUsername(),
            'status' => 'pending',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];

        $inserted = $this->db->insert('tbso_approval_harga', $data_request);

        echo json_encode([
            'msg' => $inserted ? 'success' : 'error',
            'message' => $inserted ? 'Permintaan persetujuan harga berhasil dikirim ke Manager SC.' : 'Gagal mengirim permintaan.',
        ]);
        exit;
    }

    public function admin_sc_get_approval_status($id_so)
    {
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/json; charset=utf-8');

        $approvals = $this->db->get_where('tbso_approval_harga', ['id_so' => $id_so])->result_array();
        echo json_encode([
            'msg' => 'success',
            'data' => $approvals
        ]);
        exit;
    }

    public function admin_sc_approve_harga()
    {
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/json; charset=utf-8');

        $jobdesk = strtoupper((string)$this->session->userdata('jobdesk'));
        if (!in_array($jobdesk, ['MNGSC', 'MANAGER SC', 'MANAGERSC', 'ADMIN'], true)) {
            echo json_encode(['msg' => 'error', 'message' => 'Hanya Manager SC yang dapat memberikan persetujuan.']);
            exit;
        }

        $id_approval = (int)$this->input->post('id', true);
        if ($id_approval <= 0) {
            echo json_encode(['msg' => 'error', 'message' => 'ID tidak valid.']);
            exit;
        }

        $approval = $this->db->get_where('tbso_approval_harga', ['id' => $id_approval])->row_array();
        if (!$approval) {
            echo json_encode(['msg' => 'error', 'message' => 'Data permintaan tidak ditemukan.']);
            exit;
        }

        $this->db->trans_begin();

        $this->db->where('id', $id_approval)->update('tbso_approval_harga', [
            'status' => 'approved',
            'approved_by' => $this->_getUsername(),
            'updated_at' => date('Y-m-d H:i:s')
        ]);

        $this->M_SalesOrder->update_so_detail_harga(
            $approval['id_so'],
            $approval['id_so_detail'],
            $approval['harga_baru'],
            $this->_getUsername()
        );

        $so = $this->M_SalesOrder->get_so($approval['id_so']);
        $old_detail = $this->db->get_where('tbso_sales_order_detail', ['id' => $approval['id_so_detail']])->row_array();

        $this->M_FakturLog->log(
            $so['no_so'] ?? '',
            null,
            null,
            'UPDATE_HARGA',
            'Manager SC menyetujui perubahan harga item ' . ($old_detail['nama_barang'] ?? '') . ' menjadi Rp ' . number_format($approval['harga_baru'], 0, ',', '.'),
            $this->_getUsername()
        );

        if ($this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            echo json_encode(['msg' => 'error', 'message' => 'Gagal memproses persetujuan.']);
        } else {
            $this->db->trans_commit();
            echo json_encode(['msg' => 'success', 'message' => 'Permintaan persetujuan harga disetujui.']);
        }
        exit;
    }

    public function admin_sc_reject_harga()
    {
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/json; charset=utf-8');

        $jobdesk = strtoupper((string)$this->session->userdata('jobdesk'));
        if (!in_array($jobdesk, ['MNGSC', 'MANAGER SC', 'MANAGERSC', 'ADMIN'], true)) {
            echo json_encode(['msg' => 'error', 'message' => 'Hanya Manager SC yang dapat menolak permintaan.']);
            exit;
        }

        $id_approval = (int)$this->input->post('id', true);
        if ($id_approval <= 0) {
            echo json_encode(['msg' => 'error', 'message' => 'ID tidak valid.']);
            exit;
        }

        $approval = $this->db->get_where('tbso_approval_harga', ['id' => $id_approval])->row_array();
        if (!$approval) {
            echo json_encode(['msg' => 'error', 'message' => 'Data permintaan tidak ditemukan.']);
            exit;
        }

        $updated = $this->db->where('id', $id_approval)->update('tbso_approval_harga', [
            'status' => 'rejected',
            'approved_by' => $this->_getUsername(),
            'updated_at' => date('Y-m-d H:i:s')
        ]);

        echo json_encode([
            'msg' => $updated ? 'success' : 'error',
            'message' => $updated ? 'Permintaan persetujuan harga ditolak.' : 'Gagal memproses penolakan.',
        ]);
        exit;
    }

    public function admin_sc_get_pending_approvals()
    {
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/json; charset=utf-8');

        $this->db->select('a.*, so.no_so, customer.nama_customer AS nm_customer, d.nama_barang');
        $this->db->from('tbso_approval_harga a');
        $this->db->join('tbso_sales_order so', 'so.id_so = a.id_so', 'left');
        $this->db->join('tbso_sales_order_detail d', 'd.id = a.id_so_detail', 'left');
        $this->db->join('tb_customer customer', 'customer.kd_customer = so.kd_customer', 'left');
        $this->db->where('a.status', 'pending');
        $this->db->order_by('a.created_at', 'DESC');
        $pending = $this->db->get()->result_array();

        echo json_encode([
            'msg' => 'success',
            'data' => $pending
        ]);
        exit;
    }

    public function get_partial_items($id_so)
    {
        while (ob_get_level()) ob_end_clean();
        $items = $this->db->select('id as id_so_detail, kd_barang, nama_barang, qty, COALESCE(qty_faktur, 0) as qty_faktur')
                          ->from('tbso_sales_order_detail')
                          ->where('id_so', $id_so)
                          ->where('(qty - COALESCE(qty_faktur, 0)) >', 0.001)
                          ->get()->result_array();
        echo json_encode(['msg' => 'success', 'data' => $items]);
    }

    public function request_cancel_partial()
    {
        while (ob_get_level()) ob_end_clean();
        $id_so = $this->input->post('id_so');
        $items = $this->input->post('items');
        
        if (empty($id_so) || empty($items)) {
            echo json_encode(['msg' => 'error', 'message' => 'Data tidak valid.']);
            return;
        }

        $inserted = $this->M_SalesOrder->submit_cancel_partial_request($id_so, $items, $this->_getUsername());
        
        echo json_encode([
            'msg' => $inserted ? 'success' : 'error',
            'message' => $inserted ? 'Permintaan pembatalan berhasil diajukan ke Manager SC.' : 'Gagal mengajukan permintaan.'
        ]);
    }

    public function admin_sc_get_pending_cancel_requests()
    {
        while (ob_get_level()) ob_end_clean();
        $requests = $this->M_SalesOrder->get_pending_cancel_requests();
        echo json_encode(['msg' => 'success', 'data' => $requests]);
    }

    public function admin_sc_approve_cancel_partial()
    {
        while (ob_get_level()) ob_end_clean();
        $jobdesk = strtoupper((string)$this->session->userdata('jobdesk'));
        if (!in_array($jobdesk, ['MNGSC', 'MANAGER SC', 'MANAGERSC', 'ADMIN'], true)) {
            echo json_encode(['msg' => 'error', 'message' => 'Akses ditolak.']);
            return;
        }

        $request_ids = $this->input->post('request_ids');
        if (empty($request_ids)) {
            echo json_encode(['msg' => 'error', 'message' => 'Tidak ada data yang dipilih.']);
            return;
        }

        $first_req = $this->M_SalesOrder->get_request_by_id($request_ids[0]);
        $id_so = $first_req ? $first_req['id_so'] : null;

        $approved = $this->M_SalesOrder->approve_cancel_partial($request_ids, $this->_getUsername());

        if ($approved && $id_so) {
            $this->M_SalesOrder->check_and_update_completed_so($id_so);
            $so = $this->M_SalesOrder->get_so($id_so);
            $this->M_ActivityLog->log(
                $so['no_so'] ?? '', null, 'CANCEL_PARTIAL',
                'Manager SC menyetujui pembatalan sisa barang partial.',
                $this->_getUsername()
            );
        }

        echo json_encode([
            'msg' => $approved ? 'success' : 'error',
            'message' => $approved ? 'Pembatalan disetujui.' : 'Gagal menyetujui.'
        ]);
    }

    public function admin_sc_reject_cancel_partial()
    {
        while (ob_get_level()) ob_end_clean();
        $jobdesk = strtoupper((string)$this->session->userdata('jobdesk'));
        if (!in_array($jobdesk, ['MNGSC', 'MANAGER SC', 'MANAGERSC', 'ADMIN'], true)) {
            echo json_encode(['msg' => 'error', 'message' => 'Akses ditolak.']);
            return;
        }

        $request_ids = $this->input->post('request_ids');
        if (empty($request_ids)) {
            echo json_encode(['msg' => 'error', 'message' => 'Tidak ada data yang dipilih.']);
            return;
        }

        $rejected = $this->M_SalesOrder->reject_cancel_partial($request_ids, $this->_getUsername());
        echo json_encode([
            'msg' => $rejected ? 'success' : 'error',
            'message' => $rejected ? 'Pembatalan ditolak.' : 'Gagal menolak.'
        ]);
    }

    // =========================================================================
    // MODUL IMPORT FAKTUR H (KHUSUS KEBUTUHAN PRINT NOTA LX-310)

    /**
     * Halaman khusus (dedicated page) Faktur H Import untuk kebutuhan cetak nota fisik LX-310.
     * Tabel menggunakan DataTables server-side agar tetap cepat meski memuat ribuan data.
     */
    public function faktur_h_import()
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        $filter = [
            'date1'        => $this->input->post('date1') ?: $this->input->get('date1', true),
            'date2'        => $this->input->post('date2') ?: $this->input->get('date2', true),
            'search'       => $this->input->post('search') ?: $this->input->get('search', true),
            'status_bayar' => $this->input->post('status_bayar') ?: $this->input->get('status_bayar', true),
        ];

        if ($this->_isRestrictedSalesUser()) {
            $filter['create_by'] = $this->_getUsername();
        }

        $data['page_title'] = 'KARISMA - Faktur H Import (Cetak Nota & Pelunasan)';
        $data['stat']       = $this->M_SalesOrder->get_faktur_h_import_summary($filter);
        $data['filter']     = $filter;

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/faktur_h_import_list.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    /**
     * Endpoint JSON DataTables server-side untuk halaman daftar Faktur H Import.
     */
    public function faktur_h_import_datatable()
    {
        while (ob_get_level()) ob_end_clean();
        if (!$this->session->userdata('logged_in')) {
            $this->output->set_status_header(401)->set_content_type('application/json')->set_output(json_encode([
                'draw' => 0, 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => []
            ]));
            return;
        }

        $draw   = (int)$this->input->post('draw');
        $start  = max(0, (int)$this->input->post('start'));
        $length = (int)$this->input->post('length');
        if ($length <= 0 || $length > 500) {
            $length = 25;
        }

        $filter = [
            'date1'        => $this->input->post('date1', true),
            'date2'        => $this->input->post('date2', true),
            'search'       => $this->input->post('filter_search', true),
            'status_bayar' => $this->input->post('status_bayar', true),
        ];
        if ($this->_isRestrictedSalesUser()) {
            $filter['create_by'] = $this->_getUsername();
        }

        $searchPost = $this->input->post('search');
        $dtSearch = is_array($searchPost) ? trim((string)($searchPost['value'] ?? '')) : '';

        $orderColMap = [
            2  => 'no_faktur',
            3  => 'parent_no_faktur',
            4  => 'tanggal_faktur',
            5  => 'customer_name',
            6  => 'total_item',
            7  => 'grand_total',
            8  => 'status_bayar',
            9  => 'nomor_jurnal_q',
            10 => 'create_by',
        ];
        $orderPost = $this->input->post('order');
        $orderColIdx = is_array($orderPost) && isset($orderPost[0]['column']) ? (int)$orderPost[0]['column'] : 4;
        $orderDir    = is_array($orderPost) && isset($orderPost[0]['dir']) ? strtoupper((string)$orderPost[0]['dir']) : 'DESC';
        $orderCol    = $orderColMap[$orderColIdx] ?? 'tanggal_faktur';

        $res = $this->M_SalesOrder->get_faktur_h_import_datatable($filter, $dtSearch, $orderCol, $orderDir, $start, $length);

        $this->output->set_content_type('application/json')->set_output(json_encode([
            'draw'            => $draw,
            'recordsTotal'    => $res['recordsTotal'],
            'recordsFiltered' => $res['recordsFiltered'],
            'data'            => $res['rows'],
        ]));
    }

    // Berada pada tabel terpisah, tidak menyentuh master customer acak, stok, ataupun jurnal.
    // =========================================================================

    /**
     * Mengunduh template Excel (.xlsx) untuk import Faktur H khusus kebutuhan cetak nota.
     */
    public function template_import_faktur_h()
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        $this->_loadPhpSpreadsheetForFakturZ();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Faktur H');

        $headers = [
            'no_faktur', 'tanggal_faktur', 'customer_name', 'kontak_person',
            'alamat', 'kota', 'salesman', 'kd_rute', 'kd_customer',
            'parent_no_faktur', 'no_so', 'tempo', 'tanggal_jatuh_tempo', 'catatan',
            'kd_barang', 'nama_barang', 'qty', 'satuan', 'qty_box', 'qty_pcs',
            'isi_per_box', 'hrg_satuan', 'disc', 'pajak', 'no_lot', 'expired_date', 'berat_gram',
            'metode_pembayaran', 'skema_potongan', 'status_bayar', 'tanggal_bayar'
        ];
        $sheet->fromArray($headers, null, 'A1');

        // Contoh Data Realistis (2 Faktur, salah satunya multi-item barang)
        $sampleData = [
            [
                'H2601001', '2026-01-15', 'TOKO MAKMUR JAYA', 'BAPAK BUDI',
                'Jl. Raya Sukorejo No. 45', 'PASURUAN', 'AGUS', 'SBY', 'CUST001',
                'ZINV2601001', 'SO2601001', 30, '2026-02-14', 'Pengiriman via truk Karisma',
                'BRG001', 'ROUNDUP 486 SL 1 LITER', 10, 'BTL', 1, 0,
                10, 85000, 0, 11, 'LOT-2601', '2027-12-31', 1000,
                'Q Mandiri', 20, 'lunas', '2026-01-15'
            ],
            [
                'H2601001', '2026-01-15', 'TOKO MAKMUR JAYA', 'BAPAK BUDI',
                'Jl. Raya Sukorejo No. 45', 'PASURUAN', 'AGUS', 'SBY', 'CUST001',
                'ZINV2601001', 'SO2601001', 30, '2026-02-14', 'Pengiriman via truk Karisma',
                'BRG002', 'GRAMOXONE 276 SL 1 LITER', 5, 'BTL', 0, 5,
                10, 75000, 0, 11, 'LOT-2602', '2027-10-31', 1000,
                'Q Mandiri', 20, 'lunas', '2026-01-15'
            ],
            [
                'H2601002', '2026-01-16', 'UD TANI SEJAHTERA', 'H. AHMAD',
                'Jl. Raya Gempol No. 12', 'PASURUAN', 'HERI', 'PSR', 'CUST002',
                'ZINV2601002', 'SO2601002', 30, '2026-02-15', 'Pengiriman ekspedisi',
                'BRG003', 'DECIS 25 EC 500 ML', 20, 'BTL', 1, 0,
                20, 65000, 2.5, 11, 'LOT-2603', '2028-01-31', 600,
                'Q Kas Ayat Silang', 20, 'belum_lunas', ''
            ]
        ];
        $sheet->fromArray($sampleData, null, 'A2');

        // Styling Header Hijau Modern
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '0d6efd'] // Biru bootstrap modern
            ],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER]
        ];
        $sheet->getStyle('A1:AE1')->applyFromArray($headerStyle);
        $sheet->freezePane('A2');

        // Atur lebar kolom yang nyaman dibaca
        $columnWidths = [
            'A' => 16, 'B' => 14, 'C' => 26, 'D' => 20,
            'E' => 30, 'F' => 16, 'G' => 16, 'H' => 12, 'I' => 14,
            'J' => 18, 'K' => 16, 'L' => 10, 'M' => 18, 'N' => 28,
            'O' => 14, 'P' => 32, 'Q' => 10, 'R' => 12, 'S' => 10, 'T' => 10,
            'U' => 12, 'V' => 16, 'W' => 10, 'X' => 10, 'Y' => 14, 'Z' => 14, 'AA' => 12,
            'AB' => 20, 'AC' => 16, 'AD' => 14, 'AE' => 16
        ];
        foreach ($columnWidths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }

        $sheet->getStyle('B2:B4')->getNumberFormat()->setFormatCode('yyyy-mm-dd');
        $sheet->getStyle('M2:M4')->getNumberFormat()->setFormatCode('yyyy-mm-dd');
        $sheet->getStyle('Z2:Z4')->getNumberFormat()->setFormatCode('yyyy-mm-dd');
        $sheet->getStyle('V2:V4')->getNumberFormat()->setFormatCode('#,##0');

        $spreadsheet->setActiveSheetIndex(0);
        $filename = 'template_import_faktur_h_' . date('Ymd') . '.xlsx';
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save('php://output');
        exit;
    }

    /**
     * Memproses import file Excel Faktur H khusus untuk kebutuhan cetak nota LX-310.
     * Tidak berdampak pada stok barang, master customer acak, piutang, maupun jurnal.
     */
    public function import_faktur_h()
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }
        if (strtoupper((string)$this->input->method()) !== 'POST') {
            show_error('Metode permintaan tidak diizinkan.', 405);
            return;
        }

        $file = $_FILES['file_faktur_h'] ?? null;
        if (!$file || (int)$file['error'] !== UPLOAD_ERR_OK) {
            $this->session->set_flashdata('error', 'File Excel Faktur H belum dipilih atau gagal diunggah.');
            $redirectTo = $this->input->post('redirect_to') ?: ($this->input->server('HTTP_REFERER') ?: 'sales_order/faktur_h_import');
        redirect($redirectTo);
            return;
        }

        $extension = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, ['xlsx', 'xls'], true) || (int)$file['size'] > (10 * 1024 * 1024)) {
            $this->session->set_flashdata('error', 'File harus berformat .xlsx/.xls dan berukuran maksimal 10 MB.');
            $redirectTo = $this->input->post('redirect_to') ?: ($this->input->server('HTTP_REFERER') ?: 'sales_order/faktur_h_import');
        redirect($redirectTo);
            return;
        }

        try {
            @set_time_limit(0);
            // Naikkan batas memori dan matikan save_queries sementara agar import ribuan baris tidak kehabisan memori (OOM)
            @ini_set('memory_limit', '1024M');
            $prevSaveQueries = $this->db->save_queries ?? true;
            $this->db->save_queries = false;
            $this->_loadPhpSpreadsheetForFakturZ();
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($file['tmp_name']);
            $reader->setReadDataOnly(true);
            $reader->setReadEmptyCells(false);

            $worksheetNames = $reader->listWorksheetNames($file['tmp_name']);
            if (in_array('Data Faktur H', $worksheetNames, true)) {
                $reader->setLoadSheetsOnly(['Data Faktur H']);
            } elseif (!empty($worksheetNames)) {
                $reader->setLoadSheetsOnly([$worksheetNames[0]]);
            }

            $spreadsheet = $reader->load($file['tmp_name']);
            $sheet = $spreadsheet->getSheetByName('Data Faktur H') ?: $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, false, false, false);

            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet, $sheet, $reader);

            if (count($rows) < 2) {
                throw new \RuntimeException('File Excel tidak memiliki baris data Faktur H.');
            }

            // Pemetaan alias header yang fleksibel (mendukung format template Faktur H maupun template Faktur Z)
            $headerAliases = [
                'nomor_faktur' => 'no_faktur',
                'no_faktur_h' => 'no_faktur',
                'faktur_h' => 'no_faktur',
                'f_acak' => 'no_faktur',
                'faktur_acak' => 'no_faktur',
                'no_nota' => 'no_faktur',
                'faktur' => 'no_faktur',
                'tanggal' => 'tanggal_faktur',
                'tgl_faktur' => 'tanggal_faktur',
                'tgl' => 'tanggal_faktur',
                'tanggal_nota' => 'tanggal_faktur',
                'customer' => 'customer_name',
                'nama_customer' => 'customer_name',
                'pelanggan' => 'customer_name',
                'nama_pelanggan' => 'customer_name',
                'nama_toko' => 'customer_name',
                'toko' => 'customer_name',
                'kontak' => 'kontak_person',
                'pemilik' => 'kontak_person',
                'nama_pemilik' => 'kontak_person',
                'pic' => 'kontak_person',
                'alamat_customer' => 'alamat',
                'alamat_toko' => 'alamat',
                'alamat_pengantaran' => 'alamat',
                'alamat_kirim' => 'alamat',
                'kota_customer' => 'kota',
                'regional' => 'kota',
                'wilayah' => 'kota',
                'sales' => 'salesman',
                'nama_sales' => 'salesman',
                'rute' => 'kd_rute',
                'kode_rute' => 'kd_rute',
                'jabatan' => 'kd_rute',
                'kode_customer' => 'kd_customer',
                'kode_pelanggan' => 'kd_customer',
                'kode_kios' => 'kd_customer',
                'kd_cust' => 'kd_customer',
                'faktur_z' => 'parent_no_faktur',
                'no_faktur_z' => 'parent_no_faktur',
                'nomor_faktur_z' => 'parent_no_faktur',
                'faktur_induk' => 'parent_no_faktur',
                'parent_faktur' => 'parent_no_faktur',
                'nomor_so' => 'no_so',
                'so' => 'no_so',
                'jatuh_tempo_hari' => 'tempo',
                'hari_tempo' => 'tempo',
                'term' => 'tempo',
                'jatuh_tempo' => 'tanggal_jatuh_tempo',
                'tgl_jatuh_tempo' => 'tanggal_jatuh_tempo',
                'keterangan' => 'catatan',
                'note' => 'catatan',
                'ket' => 'catatan',
                'kode_barang' => 'kd_barang',
                'kode_produk' => 'kd_barang',
                'kode' => 'kd_barang',
                'barang' => 'nama_barang',
                'produk' => 'nama_barang',
                'nama_produk' => 'nama_barang',
                'item' => 'nama_barang',
                'jumlah' => 'qty',
                'kuantiti' => 'qty',
                'volume' => 'qty',
                'unit' => 'satuan',
                'satuan_barang' => 'satuan',
                'jumlah_box' => 'qty_box',
                'dus' => 'qty_box',
                'karton' => 'qty_box',
                'box' => 'qty_box',
                'jumlah_pcs' => 'qty_pcs',
                'pcs' => 'qty_pcs',
                'sisa_pcs' => 'qty_pcs',
                'isi' => 'isi_per_box',
                'isi_box' => 'isi_per_box',
                'pack_size' => 'isi_per_box',
                'harga_satuan' => 'hrg_satuan',
                'harga_satuan_z' => 'hrg_satuan',
                'hrg_satuan_z' => 'hrg_satuan',
                'harga_z' => 'hrg_satuan',
                'harga' => 'hrg_satuan',
                'harga_jual' => 'hrg_satuan',
                'hrg_jual' => 'hrg_satuan',
                'diskon' => 'disc',
                'disc_persen' => 'disc',
                'diskon_persen' => 'disc',
                'pajak_persen' => 'pajak',
                'ppn' => 'pajak',
                'nomor_lot' => 'no_lot',
                'lot' => 'no_lot',
                'batch' => 'no_lot',
                'no_batch' => 'no_lot',
                'expired' => 'expired_date',
                'kedaluwarsa' => 'expired_date',
                'tgl_exp' => 'expired_date',
                'berat' => 'berat_gram',
                'berat_barang' => 'berat_gram',
                'metode_pembayaran' => 'metode_pembayaran',
                'metode_bayar' => 'metode_pembayaran',
                'metode' => 'metode_pembayaran',
                'akun_kas' => 'metode_pembayaran',
                'kas_bank' => 'metode_pembayaran',
                'skema_potongan' => 'skema_potongan',
                'skema' => 'skema_potongan',
                'status_bayar' => 'status_bayar',
                'status_pelunasan' => 'status_bayar',
                'status_lunas' => 'status_bayar',
                'tanggal_bayar' => 'tanggal_bayar',
                'tgl_bayar' => 'tanggal_bayar',
                'tanggal_pelunasan' => 'tanggal_bayar',
                'tgl_pelunasan' => 'tanggal_bayar'
            ];

            $headerMap = [];
            foreach (($rows[0] ?? []) as $colIdx => $colHeader) {
                $norm = strtolower(trim((string)$colHeader));
                $norm = preg_replace('/[^a-z0-9]+/', '_', $norm);
                $norm = trim($norm, '_');
                $norm = $headerAliases[$norm] ?? $norm;
                if ($norm !== '') {
                    $headerMap[$norm] = $colIdx;
                }
            }

            // Jika file menggunakan template Faktur Z (kolom no_faktur_z tanpa no_faktur), gunakan sebagai nomor faktur H
            if (!isset($headerMap['no_faktur']) && isset($headerMap['parent_no_faktur'])) {
                $headerMap['no_faktur'] = $headerMap['parent_no_faktur'];
                unset($headerMap['parent_no_faktur']);
            }

            if (!isset($headerMap['no_faktur']) || (!isset($headerMap['nama_barang']) && !isset($headerMap['kd_barang']))) {
                throw new \RuntimeException('Kolom minimal file Excel harus memuat nomor faktur (no_faktur / no_faktur_z) dan nama atau kode barang (nama_barang / kd_barang).');
            }

            // Pra-kumpulkan kode barang & kode customer untuk batch lookup master data (menghemat query)
            $itemCodesSet = [];
            $custCodesSet = [];
            $kdBarangCol = $headerMap['kd_barang'] ?? null;
            $kdCustCol   = $headerMap['kd_customer'] ?? null;

            foreach (array_slice($rows, 1, null, true) as $row) {
                if ($kdBarangCol !== null && isset($row[$kdBarangCol])) {
                    $codeB = strtoupper(trim((string)$row[$kdBarangCol]));
                    if ($codeB !== '') $itemCodesSet[$codeB] = true;
                }
                if ($kdCustCol !== null && isset($row[$kdCustCol])) {
                    $codeC = strtoupper(trim((string)$row[$kdCustCol]));
                    if ($codeC !== '') $custCodesSet[$codeC] = true;
                }
            }

            $itemMap = [];
            if (!empty($itemCodesSet)) {
                foreach (array_chunk(array_keys($itemCodesSet), 500) as $chunkCodes) {
                    $foundItems = $this->db->select('kode_barang, nama_barang, satuan, isi, berat')
                        ->from('tbpo_barang')
                        ->where_in('kode_barang', $chunkCodes)
                        ->get()->result_array();
                    foreach ($foundItems as $it) {
                        $itemMap[strtoupper(trim((string)$it['kode_barang']))] = $it;
                    }
                }
            }

            $custAcakMap = [];
            $indukCodesSet = [];
            if (!empty($custCodesSet) && $this->db->table_exists('tb_customer_acak')) {
                foreach (array_chunk(array_keys($custCodesSet), 500) as $chunkCust) {
                    $foundAcak = $this->db->select('kd_customer, nama_toko, kd_customer_induk, kontak_person, alamat, kota')
                        ->from('tb_customer_acak')
                        ->where_in('kd_customer', $chunkCust)
                        ->get()->result_array();
                    foreach ($foundAcak as $ca) {
                        $cKey = strtoupper(trim((string)$ca['kd_customer']));
                        $custAcakMap[$cKey] = $ca;
                        $indukKey = strtoupper(trim((string)($ca['kd_customer_induk'] ?? '')));
                        if ($indukKey !== '') {
                            $indukCodesSet[$indukKey] = true;
                        }
                    }
                }
            }

            $custMasterMap = [];
            $allCustMasterKeys = array_values(array_unique(array_merge(array_keys($custCodesSet), array_keys($indukCodesSet))));
            if (!empty($allCustMasterKeys)) {
                foreach (array_chunk($allCustMasterKeys, 500) as $chunkCust) {
                    $foundMaster = $this->db->select('kd_customer, nama_customer, nama_kios, alamat_kios, regional, kd_rute')
                        ->from('tb_customer')
                        ->where_in('kd_customer', $chunkCust)
                        ->get()->result_array();
                    foreach ($foundMaster as $cm) {
                        $custMasterMap[strtoupper(trim((string)$cm['kd_customer']))] = $cm;
                    }
                }
            }

            // Helper lokal untuk parsing tanggal Excel maupun teks tanggal
            $parseExcelDateFlexible = function($rawVal, $default = null) {
                $rawStr = trim((string)$rawVal);
                if ($rawStr === '') return $default;
                if (is_numeric($rawStr) && (float)$rawStr > 1000) {
                    try {
                        $dt = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float)$rawStr);
                        if ((int)$dt->format('Y') > 1990) {
                            return $dt->format('Y-m-d');
                        }
                    } catch (\Throwable $eDate) {
                        return $default;
                    }
                } else {
                    $ts = strtotime(str_replace('/', '-', $rawStr));
                    if ($ts && (int)date('Y', $ts) > 1990) {
                        return date('Y-m-d', $ts);
                    }
                }
                return $default;
            };

            $currentUsername = $this->_getUsername() ?: 'Admin';
            $importBatchId = 'IMP-H-' . date('YmdHis');
            $now = date('Y-m-d H:i:s');

            // Pengelompokan baris data per Nomor Faktur
            $groupedFakturs = [];
            $lastNoFaktur = '';

            foreach (array_slice($rows, 1, null, true) as $rIdx => $row) {
                // Cek apakah baris kosong
                $hasVal = false;
                foreach ($row as $cell) {
                    if (trim((string)$cell) !== '') {
                        $hasVal = true;
                        break;
                    }
                }
                if (!$hasVal) continue;

                $getVal = function($key, $default = '') use ($headerMap, $row) {
                    if (isset($headerMap[$key]) && isset($row[$headerMap[$key]])) {
                        return trim((string)$row[$headerMap[$key]]);
                    }
                    return $default;
                };

                $noFakturRaw = $getVal('no_faktur');
                if ($noFakturRaw === '') {
                    $noFakturRaw = $lastNoFaktur;
                }
                if ($noFakturRaw === '') continue;

                $noFaktur = strtoupper(trim($noFakturRaw));
                $lastNoFaktur = $noFaktur;

                $kdBarang = strtoupper(trim($getVal('kd_barang')));
                $itemMaster = ($kdBarang !== '' && isset($itemMap[$kdBarang])) ? $itemMap[$kdBarang] : null;

                $namaBarang = $getVal('nama_barang');
                if ($namaBarang === '' && $itemMaster) {
                    $namaBarang = trim((string)($itemMaster['nama_barang'] ?? ''));
                }
                if ($namaBarang === '') {
                    $namaBarang = $kdBarang;
                }
                if ($namaBarang === '') continue;

                // Parsing Qty, Box, Pcs, Isi, Harga, Diskon, Pajak menggunakan parser angka ribuan/desimal
                $isiPerBoxRaw = (int)round($this->_parse_number_input($getVal('isi_per_box', '0')));
                $masterIsi    = $itemMaster ? (int)round((float)($itemMaster['isi'] ?? 0)) : 0;
                $isiPerBox    = $isiPerBoxRaw > 0 ? $isiPerBoxRaw : max(1, $masterIsi);

                $qtyBox = max(0.0, (float)$this->_parse_number_input($getVal('qty_box', '0')));
                $qtyPcs = max(0.0, (float)$this->_parse_number_input($getVal('qty_pcs', '0')));

                $qtyCellRaw = $getVal('qty', '');
                if (isset($headerMap['qty']) && $qtyCellRaw !== '') {
                    $qty = max(0.001, round((float)$this->_parse_number_input($qtyCellRaw), 3));
                } else {
                    $qtyFromPack = round(($qtyBox * $isiPerBox) + $qtyPcs, 3);
                    $qty = $qtyFromPack > 0 ? $qtyFromPack : 1.0;
                }

                $hrgSatuan = max(0.0, round((float)$this->_parse_number_input($getVal('hrg_satuan', '0')), 2));
                $disc = max(0.0, min(100.0, round((float)$this->_parse_number_input($getVal('disc', '0')), 2)));
                $pajak = max(0.0, round((float)$this->_parse_number_input($getVal('pajak', '0')), 2));

                $subtotalBefore = round($qty * $hrgSatuan, 2);
                $subtotalAfter  = round($subtotalBefore - ($subtotalBefore * ($disc / 100)), 2);
                $totalHarga     = $subtotalAfter;

                // Parsing Tanggal Faktur, Jatuh Tempo, Expired Date, dan Tanggal Bayar
                $tglFaktur = $parseExcelDateFlexible($getVal('tanggal_faktur'), date('Y-m-d'));
                $tempoHari = max(0, (int)round($this->_parse_number_input($getVal('tempo', '30'))));
                $tglJatuhTempo = $parseExcelDateFlexible($getVal('tanggal_jatuh_tempo'), null);
                if (empty($tglJatuhTempo)) {
                    $tglJatuhTempo = date('Y-m-d', strtotime("+{$tempoHari} days", strtotime($tglFaktur)));
                } else {
                    $tempoHari = max(0, (int)round((strtotime($tglJatuhTempo) - strtotime($tglFaktur)) / 86400));
                }
                $expiredDate = $parseExcelDateFlexible($getVal('expired_date'), null);
                $tglBayarParsed = $parseExcelDateFlexible($getVal('tanggal_bayar'), null);

                // Lookup customer acak / master customer jika kolom detail customer tidak tersedia di Excel
                $kdCustomer = strtoupper(trim($getVal('kd_customer')));
                $custAcak   = ($kdCustomer !== '' && isset($custAcakMap[$kdCustomer])) ? $custAcakMap[$kdCustomer] : null;
                $indukKey   = $custAcak ? strtoupper(trim((string)($custAcak['kd_customer_induk'] ?? ''))) : '';
                $custMaster = ($kdCustomer !== '' && isset($custMasterMap[$kdCustomer]))
                    ? $custMasterMap[$kdCustomer]
                    : ($indukKey !== '' && isset($custMasterMap[$indukKey]) ? $custMasterMap[$indukKey] : null);

                $customerName = $getVal('customer_name')
                    ?: ($custAcak['nama_toko'] ?? '')
                    ?: ($custMaster['nama_customer'] ?? '')
                    ?: ($custMaster['nama_kios'] ?? '')
                    ?: ($getVal('kontak_person') ?: ($kdCustomer ?: 'Customer Umum'));
                $kontakPerson = $getVal('kontak_person')
                    ?: ($custAcak['kontak_person'] ?? '')
                    ?: $customerName;
                $alamat = $getVal('alamat')
                    ?: ($custAcak['alamat'] ?? '')
                    ?: ($custMaster['alamat_kios'] ?? '');
                $kota = $getVal('kota')
                    ?: ($custAcak['kota'] ?? '')
                    ?: ($custMaster['regional'] ?? '');
                $salesman = $getVal('salesman') ?: 'SALES';
                $kdRute = strtoupper(trim($getVal('kd_rute') ?: ($custMaster['kd_rute'] ?? '') ?: 'SBY')) ?: 'SBY';

                $parentNoFaktur = strtoupper(trim($getVal('parent_no_faktur')));
                $noSo = $getVal('no_so');
                $catatan = $getVal('catatan');
                $satuan = strtoupper($getVal('satuan') ?: ($itemMaster['satuan'] ?? '') ?: 'PCS') ?: 'PCS';
                $noLot = $getVal('no_lot');
                if ($noLot === '0') $noLot = '';

                $beratGram = max(0.0, (float)$this->_parse_number_input($getVal('berat_gram', '0')));
                if ($beratGram <= 0 && $itemMaster && (float)($itemMaster['berat'] ?? 0) > 0) {
                    $beratGram = (float)$itemMaster['berat'];
                }

                $metodePembayaran = $getVal('metode_pembayaran', '');
                $skemaPotonganVal = $getVal('skema_potongan', '');
                $statusBayarVal   = strtolower(trim($getVal('status_bayar', '')));

                if (!isset($groupedFakturs[$noFaktur])) {
                    $groupedFakturs[$noFaktur] = [
                        'header' => [
                            'no_faktur'           => $noFaktur,
                            'parent_no_faktur'    => $parentNoFaktur,
                            'no_so'               => $noSo,
                            'kd_customer'         => $kdCustomer,
                            'customer_name'       => $customerName,
                            'kontak_person'       => $kontakPerson,
                            'nama_toko'           => $customerName,
                            'alamat'              => $alamat,
                            'kota'                => $kota,
                            'kd_rute'             => $kdRute,
                            'tanggal_faktur'      => $tglFaktur,
                            'tanggal_jatuh_tempo' => $tglJatuhTempo,
                            'tempo'               => $tempoHari,
                            'salesman'            => $salesman,
                            'catatan'             => $catatan,
                            'metode_pembayaran'   => $metodePembayaran ?: null,
                            'skema_potongan'      => ($skemaPotonganVal !== '') ? (int)$skemaPotonganVal : 20,
                            // Status awal selalu belum_lunas; status lunas hanya diset setelah Jurnal Q & A berhasil dibuat
                            'status_bayar'        => 'belum_lunas',
                            'total_bayar'         => 0,
                            'sisa_tagihan'        => 0,
                            'tanggal_bayar'       => $tglBayarParsed,
                            'total_item'          => 0,
                            'total_qty'           => 0,
                            'total_tonase'        => 0,
                            'total_kubikasi'      => 0,
                            'grand_total'         => 0,
                            'status'              => 'imported',
                            'import_batch'        => $importBatchId,
                            'create_by'           => $currentUsername,
                            'create_at'           => $now
                        ],
                        'auto_lunas' => ($statusBayarVal === 'lunas'),
                        'items'      => []
                    ];
                } else {
                    // Gabungkan semua No Faktur Z unik jika 1 Faktur H memuat beberapa Faktur Z (misal Z26000012, B26000715)
                    if ($parentNoFaktur !== '') {
                        $existingZ = (string)$groupedFakturs[$noFaktur]['header']['parent_no_faktur'];
                        if ($existingZ === '') {
                            $groupedFakturs[$noFaktur]['header']['parent_no_faktur'] = $parentNoFaktur;
                        } else {
                            $zParts = array_map('trim', explode(',', $existingZ));
                            if (!in_array($parentNoFaktur, $zParts, true)) {
                                $combinedZ = $existingZ . ', ' . $parentNoFaktur;
                                if (strlen($combinedZ) <= 255) {
                                    $groupedFakturs[$noFaktur]['header']['parent_no_faktur'] = $combinedZ;
                                }
                            }
                        }
                    }
                    // Jika baris sebelumnya kosong informasi customernya, perbarui jika baris ini ada isinya
                    if (empty($groupedFakturs[$noFaktur]['header']['alamat']) && !empty($alamat)) {
                        $groupedFakturs[$noFaktur]['header']['alamat'] = $alamat;
                    }
                    if (empty($groupedFakturs[$noFaktur]['header']['kota']) && !empty($kota)) {
                        $groupedFakturs[$noFaktur]['header']['kota'] = $kota;
                    }
                    if (empty($groupedFakturs[$noFaktur]['header']['catatan']) && !empty($catatan)) {
                        $groupedFakturs[$noFaktur]['header']['catatan'] = $catatan;
                    }
                    if (empty($groupedFakturs[$noFaktur]['header']['metode_pembayaran']) && !empty($metodePembayaran)) {
                        $groupedFakturs[$noFaktur]['header']['metode_pembayaran'] = $metodePembayaran;
                    }
                    if ($skemaPotonganVal !== '') {
                        $groupedFakturs[$noFaktur]['header']['skema_potongan'] = (int)$skemaPotonganVal;
                    }
                    if ($statusBayarVal === 'lunas') {
                        $groupedFakturs[$noFaktur]['auto_lunas'] = true;
                    }
                    if (empty($groupedFakturs[$noFaktur]['header']['tanggal_bayar']) && !empty($tglBayarParsed)) {
                        $groupedFakturs[$noFaktur]['header']['tanggal_bayar'] = $tglBayarParsed;
                    }
                }

                $groupedFakturs[$noFaktur]['header']['total_item']++;
                $groupedFakturs[$noFaktur]['header']['total_qty'] += $qty;
                $groupedFakturs[$noFaktur]['header']['grand_total'] += $totalHarga;
                $groupedFakturs[$noFaktur]['header']['sisa_tagihan'] = $groupedFakturs[$noFaktur]['header']['grand_total'];
                if ($beratGram > 0) {
                    $groupedFakturs[$noFaktur]['header']['total_tonase'] += (($beratGram * $qty) / 1000000);
                }

                $groupedFakturs[$noFaktur]['items'][] = [
                    'no_faktur'            => $noFaktur,
                    'kd_barang'            => $kdBarang,
                    'nama_barang'          => $namaBarang,
                    'no_lot'               => $noLot,
                    'expired_date'         => $expiredDate,
                    'qty'                  => $qty,
                    'qty_box'              => $qtyBox,
                    'qty_pcs'              => $qtyPcs,
                    'isi_per_box'          => $isiPerBox,
                    'satuan'               => $satuan,
                    'hrg_satuan'           => $hrgSatuan,
                    'disc'                 => $disc,
                    'pajak'                => $pajak,
                    'subtotal_before_disc' => $subtotalBefore,
                    'subtotal_after_disc'  => $subtotalAfter,
                    'total_harga'          => $totalHarga,
                    'berat_gram'           => $beratGram,
                    'create_by'            => $currentUsername,
                    'create_at'            => $now
                ];
            }

            // Bebaskan memori array mentah Excel dan lookup master sebelum masuk ke transaksi database
            unset($rows, $itemMap, $custAcakMap, $custMasterMap);

            if (empty($groupedFakturs)) {
                throw new \RuntimeException('Tidak ada data faktur yang valid untuk diimpor.');
            }

            // Pastikan kolom-kolom status pelunasan dan jurnal tersedia di tbso_faktur_h_import
            $this->M_SalesOrder->ensure_faktur_h_import_tables();
            // Perlebar kolom parent_no_faktur agar muat menampung beberapa No Faktur Z sekaligus
            $colParentZ = $this->db->query("SHOW COLUMNS FROM `tbso_faktur_h_import` LIKE 'parent_no_faktur'")->row_array();
            if ($colParentZ && stripos((string)($colParentZ['Type'] ?? ''), 'varchar(50)') !== false) {
                $this->db->query("ALTER TABLE `tbso_faktur_h_import` MODIFY COLUMN `parent_no_faktur` VARCHAR(255) DEFAULT NULL COMMENT 'No Faktur Z Induk jika ada'");
            }
            $this->db->trans_start();

            $fakturNumbers = array_keys($groupedFakturs);
            // Hapus data faktur H import lama dengan nomor yang sama (di-chunk per 500 agar aman untuk ribuan faktur)
            if (!empty($fakturNumbers)) {
                foreach (array_chunk($fakturNumbers, 500) as $delChunk) {
                    $this->db->where_in('no_faktur', $delChunk)->delete('tbso_faktur_h_import_detail');
                    $this->db->where_in('no_faktur', $delChunk)->delete('tbso_faktur_h_import');
                }
            }
            unset($fakturNumbers);

            $headerBatch = [];
            foreach ($groupedFakturs as $fakData) {
                $headerBatch[] = $fakData['header'];
            }
            foreach (array_chunk($headerBatch, 500) as $hChunk) {
                $this->db->insert_batch('tbso_faktur_h_import', $hChunk);
            }
            unset($headerBatch);

            // Ambil pemetaan id_import_h untuk seluruh faktur pada batch ini
            $insertedHeaders = $this->db->select('id_import_h, no_faktur')
                ->from('tbso_faktur_h_import')
                ->where('import_batch', $importBatchId)
                ->get()->result_array();
            $idImportMap = [];
            foreach ($insertedHeaders as $ih) {
                $idImportMap[$ih['no_faktur']] = (int)$ih['id_import_h'];
            }
            unset($insertedHeaders);

            $totalImportedFaktur = count($idImportMap);
            $totalImportedItems = 0;
            $detailChunk = [];
            $autoLunasFakturs = [];
            // Sisipkan detail secara bertahap per 500 baris untuk menghemat memori
            foreach ($groupedFakturs as $noFak => &$fakData) {
                if (!empty($fakData['auto_lunas'])) {
                    $autoLunasFakturs[$noFak] = $fakData['header'];
                }
                $idImportH = $idImportMap[$noFak] ?? 0;
                if ($idImportH > 0 && !empty($fakData['items'])) {
                    foreach ($fakData['items'] as $item) {
                        $item['id_import_h'] = $idImportH;
                        $detailChunk[] = $item;
                        $totalImportedItems++;
                        if (count($detailChunk) >= 500) {
                            $this->db->insert_batch('tbso_faktur_h_import_detail', $detailChunk);
                            $detailChunk = [];
                        }
                    }
                }
                // Kosongkan item yang sudah diproses agar memori segera dilepas
                unset($fakData['items']);
            }
            unset($fakData, $groupedFakturs, $idImportMap);
            if (!empty($detailChunk)) {
                $this->db->insert_batch('tbso_faktur_h_import_detail', $detailChunk);
                $detailChunk = [];
            }
            unset($detailChunk);

            // Auto-lookup berat barang dari Faktur Z Induk atau Master Barang jika kolom berat di Excel tidak terisi
            $this->db->query("
                UPDATE tbso_faktur_h_import_detail d
                JOIN tbso_faktur_h_import h ON h.id_import_h = d.id_import_h
                JOIN tbso_faktur_penjualan fz ON fz.no_faktur = h.parent_no_faktur
                JOIN tbso_faktur_detail fzd ON (fzd.id_faktur = fz.id_faktur AND fzd.kd_barang = d.kd_barang)
                SET d.berat_gram = fzd.berat_gram
                WHERE h.import_batch = " . $this->db->escape($importBatchId) . "
                  AND (d.berat_gram = 0 OR d.berat_gram IS NULL) 
                  AND fzd.berat_gram > 0
            ");

            $this->db->query("
                UPDATE tbso_faktur_h_import_detail d
                JOIN tbso_faktur_h_import h ON h.id_import_h = d.id_import_h
                JOIN tbpo_barang b ON b.kode_barang = d.kd_barang
                SET d.berat_gram = b.berat
                WHERE h.import_batch = " . $this->db->escape($importBatchId) . "
                  AND (d.berat_gram = 0 OR d.berat_gram IS NULL) 
                  AND b.berat > 0
            ");

            $this->db->query("
                UPDATE tbso_faktur_h_import h
                JOIN (
                    SELECT id_import_h, SUM(qty * berat_gram) / 1000000 AS tonase
                    FROM tbso_faktur_h_import_detail
                    GROUP BY id_import_h
                ) calc ON calc.id_import_h = h.id_import_h
                SET h.total_tonase = calc.tonase
                WHERE h.import_batch = " . $this->db->escape($importBatchId) . "
            ");

            $this->db->trans_complete();

            if ($this->db->trans_status() === false) {
                throw new \RuntimeException('Terjadi kegagalan saat menyimpan data Faktur H import ke database.');
            }

            // Jika ada faktur yang di-set status_bayar = 'lunas' pada file Excel import Faktur H ini,
            // proses pelunasan otomatis & buat Jurnal Acak (Q) dan Jurnal (A)
            $autoLunasCount = 0;
            $autoLunasFail  = [];
            foreach ($autoLunasFakturs as $noFak => $fakHeader) {
                try {
                    $resLunas = $this->M_SalesOrder->proses_pelunasan_faktur_h_import($noFak, [
                        'tanggal_pembayaran' => $fakHeader['tanggal_bayar'] ?: $fakHeader['tanggal_faktur'],
                        'jumlah_bayar'       => (float)$fakHeader['grand_total'],
                        'metode_pembayaran'  => $fakHeader['metode_pembayaran'] ?: 'Q Mandiri',
                        'skema_potongan'     => (int)($fakHeader['skema_potongan'] ?? 20),
                        'parent_no_faktur'   => $fakHeader['parent_no_faktur'],
                        'keterangan'         => 'Pelunasan Faktur H ' . $noFak . ' (dari Import Excel)',
                        'import_batch'       => $importBatchId,
                        'create_by'          => $currentUsername,
                    ]);
                    if (!empty($resLunas['success'])) {
                        $autoLunasCount++;
                    } else {
                        $autoLunasFail[] = $noFak . ': ' . ($resLunas['message'] ?? 'gagal');
                    }
                } catch (\Throwable $ePay) {
                    $autoLunasFail[] = $noFak . ': ' . $ePay->getMessage();
                }
            }

            $successMsg = "Berhasil mengimpor {$totalImportedFaktur} Faktur H ({$totalImportedItems} rincian barang).";
            if ($autoLunasCount > 0) {
                $successMsg .= " <strong>{$autoLunasCount} Faktur</strong> langsung dilunasi beserta pembuatan <strong>Jurnal Pembayaran Acak (Q) & Jurnal Kas Masuk (A)</strong>.";
            }
            if (!empty($autoLunasFail)) {
                $this->session->set_flashdata('error', 'Pelunasan otomatis gagal pada beberapa faktur (status tetap Belum Lunas): ' . implode('; ', $autoLunasFail));
            }
            $this->session->set_flashdata('success', $successMsg);
        } catch (\Throwable $e) {
            log_message('error', 'Import Faktur H Error: ' . $e->getMessage());
            $this->session->set_flashdata('error', 'Gagal memproses import Faktur H: ' . $e->getMessage());
        } finally {
            if (isset($prevSaveQueries)) {
                $this->db->save_queries = $prevSaveQueries;
            }
        }

        $redirectTo = $this->input->post('redirect_to') ?: ($this->input->server('HTTP_REFERER') ?: 'sales_order/faktur_h_import');
        redirect($redirectTo);
    }

    /**
     * Cetak 1 Faktur H hasil import dengan format nota dot-matrix Epson LX-310 (21 cm x 14 cm)
     */
    public function cetak_faktur_h_import($id_import_h)
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        $faktur = $this->M_SalesOrder->get_faktur_h_import($id_import_h);
        if (!$faktur) {
            show_404();
            return;
        }

        $details = $this->M_SalesOrder->get_faktur_h_import_detail($faktur['id_import_h']);
        $grand_total = (float)($faktur['grand_total'] ?? 0);
        if ($grand_total <= 0 && !empty($details)) {
            foreach ($details as $d) {
                $grand_total += (float)($d['total_harga'] ?? 0);
            }
        }

        // Susun data agar kompatibel dengan template faktur_pecah_print_lx310.php
        $kontakNama = !empty($faktur['kontak_person']) ? $faktur['kontak_person'] : $faktur['customer_name'];
        if (!empty($faktur['customer_name']) && $faktur['customer_name'] !== $kontakNama) {
            $kontakNama = $faktur['customer_name'] . ' (' . $kontakNama . ')';
        }

        $fakturPrint = [
            'id_pecah'            => $faktur['id_import_h'],
            'no_faktur'           => $faktur['no_faktur'],
            'parent_no_faktur'    => $faktur['parent_no_faktur'],
            'tanggal_faktur'      => $faktur['tanggal_faktur'],
            'tanggal_jatuh_tempo' => $faktur['tanggal_jatuh_tempo'],
            'tempo'               => (int)($faktur['tempo'] ?: 30),
            'full_customer_name'  => $kontakNama,
            'customer_name'       => $faktur['customer_name'],
            'nama_toko'           => $faktur['nama_toko'] ?: $faktur['customer_name'],
            'ca_alamat'           => $faktur['alamat'],
            'ca_kota'             => $faktur['kota'],
            'customer_kd_rute'    => $faktur['kd_rute'] ?: 'SBY',
            'salesman'            => $faktur['salesman'] ?: 'SALES',
            'kd_customer'         => $faktur['kd_customer'] ?: '-',
            'catatan'             => $faktur['catatan'],
            'create_by'           => $faktur['create_by'],
            'create_at'           => $faktur['create_at'],
            'total_tonase'        => $faktur['total_tonase']
        ];

        $data['page_title']      = 'Cetak Faktur ' . $faktur['no_faktur'] . ' (Import)';
        $data['list_faktur']     = [
            [
                'faktur'        => $fakturPrint,
                'details'       => $details,
                'parent_faktur' => ['no_faktur' => $faktur['parent_no_faktur'] ?: '-'],
                'grand_total'   => $grand_total
            ]
        ];
        $data['total_all_grand'] = $grand_total;
        $data['is_batch_print']  = false;
        $data['back_url']        = base_url('sales_order/pecah_faktur#content-faktur-h-import');
        $data['back_label']      = 'Daftar Faktur H Import';

        $this->load->view('content/sales/faktur_pecah_print_lx310.php', $data);
    }

    /**
     * Cetak Semua atau Faktur H Import Terpilih secara batch ke Printer Dot-Matrix Epson LX-310
     */
    public function cetak_semua_faktur_h_import()
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        $id_raw = $this->input->post('id_import_h') ?: $this->input->get('id_import_h');
        $date1  = $this->input->get('date1') ?: $this->input->post('date1');
        $date2  = $this->input->get('date2') ?: $this->input->post('date2');
        $search = $this->input->get('search') ?: $this->input->post('search');

        $ids = [];
        if (is_array($id_raw)) {
            $ids = array_filter(array_map('intval', $id_raw));
        } elseif (is_string($id_raw) && trim($id_raw) !== '') {
            $ids = array_filter(array_map('intval', explode(',', $id_raw)));
        }

        $this->M_SalesOrder->ensure_faktur_h_import_tables();
        $this->db->select('*')->from('tbso_faktur_h_import');

        if (!empty($ids)) {
            $this->db->where_in('id_import_h', $ids);
        } else {
            if (!empty($date1)) {
                $this->db->where('tanggal_faktur >=', $date1);
            }
            if (!empty($date2)) {
                $this->db->where('tanggal_faktur <=', $date2);
            }
            if (!empty($search)) {
                $s = trim($search);
                $this->db->group_start();
                $this->db->like('no_faktur', $s);
                $this->db->or_like('parent_no_faktur', $s);
                $this->db->or_like('customer_name', $s);
                $this->db->or_like('kontak_person', $s);
                $this->db->or_like('alamat', $s);
                $this->db->or_like('kota', $s);
                $this->db->or_like('salesman', $s);
                $this->db->group_end();
            }
        }

        $this->db->order_by('tanggal_faktur', 'ASC');
        $this->db->order_by('id_import_h', 'ASC');
        $faktur_rows = $this->db->get()->result_array();

        if (empty($faktur_rows)) {
            echo "<!DOCTYPE html><html><head><meta charset='utf-8'><title>Cetak Faktur</title><link rel='stylesheet' href='" . base_url('assets/plugins/bootstrap/css/bootstrap.min.css') . "'></head><body class='bg-light text-center p-5'>";
            echo "<div class='card shadow-sm p-4 mx-auto' style='max-width:550px;'>";
            echo "<h4 class='text-dark font-weight-bold mb-3'>Tidak Ada Faktur H Import</h4>";
            echo "<p class='text-muted mb-4'>Tidak ditemukan faktur H hasil import yang sesuai dengan kriteria yang dipilih.</p>";
            echo "<div><a href='javascript:window.close()' class='btn btn-secondary btn-sm mr-2'>Tutup Jendela</a> ";
            echo "<a href='" . base_url('sales_order/pecah_faktur#content-faktur-h-import') . "' class='btn btn-primary btn-sm'>Buka Daftar Faktur H Import</a></div>";
            echo "</div></body></html>";
            return;
        }

        $list_faktur = [];
        $total_all_grand = 0;

        foreach ($faktur_rows as $faktur) {
            $details = $this->M_SalesOrder->get_faktur_h_import_detail($faktur['id_import_h']);
            $grand_total = (float)($faktur['grand_total'] ?? 0);
            if ($grand_total <= 0 && !empty($details)) {
                foreach ($details as $d) {
                    $grand_total += (float)($d['total_harga'] ?? 0);
                }
            }
            $total_all_grand += $grand_total;

            $kontakNama = !empty($faktur['kontak_person']) ? $faktur['kontak_person'] : $faktur['customer_name'];
            if (!empty($faktur['customer_name']) && $faktur['customer_name'] !== $kontakNama) {
                $kontakNama = $faktur['customer_name'] . ' (' . $kontakNama . ')';
            }

            $fakturPrint = [
                'id_pecah'            => $faktur['id_import_h'],
                'no_faktur'           => $faktur['no_faktur'],
                'parent_no_faktur'    => $faktur['parent_no_faktur'],
                'tanggal_faktur'      => $faktur['tanggal_faktur'],
                'tanggal_jatuh_tempo' => $faktur['tanggal_jatuh_tempo'],
                'tempo'               => (int)($faktur['tempo'] ?: 30),
                'full_customer_name'  => $kontakNama,
                'customer_name'       => $faktur['customer_name'],
                'nama_toko'           => $faktur['nama_toko'] ?: $faktur['customer_name'],
                'ca_alamat'           => $faktur['alamat'],
                'ca_kota'             => $faktur['kota'],
                'customer_kd_rute'    => $faktur['kd_rute'] ?: 'SBY',
                'salesman'            => $faktur['salesman'] ?: 'SALES',
                'kd_customer'         => $faktur['kd_customer'] ?: '-',
                'catatan'             => $faktur['catatan'],
                'create_by'           => $faktur['create_by'],
                'create_at'           => $faktur['create_at'],
                'total_tonase'        => $faktur['total_tonase']
            ];

            $list_faktur[] = [
                'faktur'        => $fakturPrint,
                'details'       => $details,
                'parent_faktur' => ['no_faktur' => $faktur['parent_no_faktur'] ?: '-'],
                'grand_total'   => $grand_total
            ];
        }

        $data['page_title']      = 'Cetak ' . count($list_faktur) . ' Faktur H Import (LX-310)';
        $data['list_faktur']     = $list_faktur;
        $data['total_all_grand'] = $total_all_grand;
        $data['is_batch_print']  = true;
        $data['back_url']        = base_url('sales_order/pecah_faktur#content-faktur-h-import');
        $data['back_label']      = 'Daftar Faktur H Import';

        $this->load->view('content/sales/faktur_pecah_print_lx310.php', $data);
    }

    /**
     * Mengambil data rincian faktur H import via AJAX JSON untuk modal detail.
     */
    public function detail_faktur_h_import_json($id_import_h)
    {
        if (!$this->session->userdata('logged_in')) {
            echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
            return;
        }

        $faktur = $this->M_SalesOrder->get_faktur_h_import($id_import_h);
        if (!$faktur) {
            echo json_encode(['status' => 'error', 'message' => 'Data faktur tidak ditemukan.']);
            return;
        }

        $details     = $this->M_SalesOrder->get_faktur_h_import_detail($id_import_h);
        $pembayarans = $this->M_SalesOrder->get_faktur_h_import_pembayaran($id_import_h);

        $this->load->model('M_Journal');
        $jurnal_q = null;
        $jurnal_a = null;
        if (!empty($faktur['id_jurnal_q'])) {
            $jurnal_q = $this->M_Journal->accounting_journal_detail_with_accounts((int)$faktur['id_jurnal_q']);
        }
        if (!empty($faktur['id_jurnal_a'])) {
            $jurnal_a = $this->M_Journal->accounting_journal_detail_with_accounts((int)$faktur['id_jurnal_a']);
        }

        echo json_encode([
            'status'      => 'success',
            'faktur'      => $faktur,
            'details'     => $details,
            'pembayarans' => $pembayarans,
            'jurnal_q'    => $jurnal_q,
            'jurnal_a'    => $jurnal_a,
        ]);
    }

    /**
     * Mengambil detail Jurnal Pembayaran Acak (Q) dan Jurnal Kas Masuk (A) untuk Faktur H Import via AJAX JSON.
     */
    public function jurnal_pelunasan_faktur_h_import_json($id_import_h)
    {
        if (!$this->session->userdata('logged_in')) {
            echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
            return;
        }

        $faktur = $this->M_SalesOrder->get_faktur_h_import($id_import_h);
        if (!$faktur) {
            echo json_encode(['status' => 'error', 'message' => 'Faktur H Import tidak ditemukan.']);
            return;
        }

        $this->load->model('M_Journal');
        $jurnal_q = !empty($faktur['id_jurnal_q'])
            ? $this->M_Journal->accounting_journal_detail_with_accounts((int)$faktur['id_jurnal_q'])
            : null;
        $jurnal_a = !empty($faktur['id_jurnal_a'])
            ? $this->M_Journal->accounting_journal_detail_with_accounts((int)$faktur['id_jurnal_a'])
            : null;

        $pembayarans = $this->M_SalesOrder->get_faktur_h_import_pembayaran($id_import_h);

        echo json_encode([
            'status'      => 'success',
            'faktur'      => $faktur,
            'pembayarans' => $pembayarans,
            'jurnal_q'    => $jurnal_q,
            'jurnal_a'    => $jurnal_a,
        ]);
    }

    /**
     * Mengunduh template Excel (.xlsx) untuk Import Pelunasan Faktur H Import.
     * Mendukung mode kosong/contoh (?mode=sample) atau langsung terisi daftar Faktur H Import yang belum lunas (?mode=unpaid / ?mode=all).
     */
    /**
     * Mengunduh template Excel (.xlsx) untuk Import Pelunasan berdasarkan Faktur Z Induk pada Faktur H Import.
     * Kolom jumlah_pembayaran dikosongkan agar pengguna mengisi total pembayaran Faktur Z.
     */
    public function template_import_pelunasan_faktur_h()
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        $this->_loadPhpSpreadsheetForFakturZ();
        $this->M_SalesOrder->ensure_faktur_h_import_tables();

        $mode          = strtolower(trim((string)($this->input->get('mode', true) ?: 'unpaid')));
        $defaultMetode = trim((string)($this->input->get('metode', true) ?: 'Q Mandiri'));
        $defaultSkema  = (int)($this->input->get('skema', true) !== null && $this->input->get('skema', true) !== '' ? $this->input->get('skema', true) : 20);
        $defaultSkema  = ($defaultSkema === 40) ? 40 : (($defaultSkema === 0) ? 0 : 20);

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Pelunasan Faktur Z');

        $maxMetodeSlots = 7;
        $headers = ['no_faktur_z'];
        for ($slot = 1; $slot <= $maxMetodeSlots; $slot++) {
            $suffix = $slot === 1 ? '1' : '_' . $slot;
            $headers[] = 'tanggal_pembayaran' . $suffix;
            $headers[] = 'metode_pembayaran' . $suffix;
            $headers[] = 'jumlah_pembayaran' . $suffix;
        }
        $headers = array_merge($headers, [
            'skema_potongan',
            'customer_name',
            'jumlah_pecahan_h',
            'total_tagihan_z',
            'sisa_belum_lunas',
        ]);
        $sheet->fromArray($headers, null, 'A1');

        $filter = [];
        if ($this->_isRestrictedSalesUser()) {
            $filter['create_by'] = $this->_getUsername();
        }
        $groupedZ = $this->M_SalesOrder->get_faktur_z_import_template_data($filter);

        $rowIdx  = 2;
        $written = 0;
        if ($mode !== 'sample') {
            foreach ($groupedZ as $z) {
                if ($mode === 'unpaid' && (int)$z['belum_lunas_h'] <= 0) {
                    continue;
                }
                if ($written >= 1000) {
                    break;
                }

                $infoPecahan = $z['total_h'] . ' Faktur H (' . $z['belum_lunas_h'] . ' Belum Lunas)';
                $rowValues = [$z['no_faktur_z']];
                for ($slot = 1; $slot <= $maxMetodeSlots; $slot++) {
                    $rowValues[] = ''; // Isi tanggal transaksi pada setiap termin pembayaran.
                    $rowValues[] = $slot === 1
                        ? (!empty($z['metode_pembayaran']) ? $z['metode_pembayaran'] : $defaultMetode)
                        : '';
                    $rowValues[] = ''; // Isi nominal untuk termin pembayaran ini.
                }
                $rowValues = array_merge($rowValues, [
                    $z['skema_potongan'] !== null ? (int)$z['skema_potongan'] : $defaultSkema,
                    $z['customer_name'],
                    $infoPecahan,
                    round($z['total_tagihan_z'], 2),
                    round($z['sisa_belum_lunas'], 2),
                ]);
                $sheet->fromArray($rowValues, null, 'A' . $rowIdx);

                $rowIdx++;
                $written++;
            }
        } else {
            // Mode contoh manual (?mode=sample)
            $sampleRows = [
                array_merge(
                    ['ZINV2601001', date('Y-m-d'), 'Q Mandiri', 1500000, date('Y-m-d'), 'Q BRI', 500000],
                    array_fill(0, ($maxMetodeSlots - 2) * 3, ''),
                    [20, 'TOKO MAKMUR JAYA (BAPAK BUDI)', '2 Faktur H (2 Belum Lunas)', 2000000, 2000000]
                ),
                array_merge(
                    ['ZINV2601002', date('Y-m-d'), 'Q Kas Ayat Silang', 1500000, '', '', ''],
                    array_fill(0, ($maxMetodeSlots - 2) * 3, ''),
                    [20, 'UD TANI SEJAHTERA (H. AHMAD)', '1 Faktur H (1 Belum Lunas)', 1500000, 1500000]
                ),
            ];
            $sheet->fromArray($sampleRows, null, 'A2');
            $rowIdx = 4;
        }

        $this->_applyPelunasanTemplateStyling($sheet, $rowIdx, $maxMetodeSlots);

        $spreadsheet->setActiveSheetIndex(0);
        $filename = 'template_pelunasan_faktur_z_import_' . date('Ymd_His') . '.xlsx';
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save('php://output');
        exit;
    }

    /**
     * Memproses Import Excel Pelunasan berdasarkan Faktur Z Induk pada Faktur H Import.
     * Nominal pembayaran Faktur Z dialokasikan ke child Faktur H di tbso_faktur_h_import secara berurutan (FIFO);
     * Jurnal Pembayaran Acak (Q) dan Jurnal Kas Masuk (A) dibuat sesuai porsi Faktur H yang terbayar.
     */
    public function import_pelunasan_faktur_h()
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }
        if (strtoupper((string)$this->input->method()) !== 'POST') {
            show_error('Metode permintaan tidak diizinkan.', 405);
            return;
        }

        $redirectTo = $this->input->post('redirect_to') ?: ($this->input->server('HTTP_REFERER') ?: 'sales_order/faktur_h_import');
        $file = $_FILES['file_pelunasan_h'] ?? null;
        if (!$file || (int)$file['error'] !== UPLOAD_ERR_OK) {
            $this->session->set_flashdata('error', 'File Excel Pelunasan Faktur Z belum dipilih atau gagal diunggah.');
            redirect($redirectTo);
            return;
        }

        $extension = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, ['xlsx', 'xls', 'csv'], true) || (int)$file['size'] > (10 * 1024 * 1024)) {
            $this->session->set_flashdata('error', 'File pelunasan harus berformat .xlsx, .xls, atau .csv dan berukuran maksimal 10 MB.');
            redirect($redirectTo);
            return;
        }

        $defaultMetode  = trim((string)($this->input->post('default_metode_pembayaran', true) ?: 'Q Mandiri'));
        $defaultSkema   = $this->input->post('default_skema_potongan', true);
        $defaultSkema   = ($defaultSkema !== null && $defaultSkema !== '') ? (int)$defaultSkema : 20;
        $defaultSkema   = ($defaultSkema === 40) ? 40 : (($defaultSkema === 0) ? 0 : 20);
        $defaultTanggal = trim((string)($this->input->post('default_tanggal_pembayaran', true) ?: ''));

        try {
            $this->_loadPhpSpreadsheetForFakturZ();

            if ($extension === 'csv') {
                $reader = new \PhpOffice\PhpSpreadsheet\Reader\Csv();
                $reader->setInputEncoding('UTF-8');
                // Deteksi pemisah CSV (koma atau titik koma) secara aman tanpa memanggil private setAutoDetect()
                $firstLine = '';
                $fpCsv = @fopen($file['tmp_name'], 'r');
                if ($fpCsv) {
                    $firstLine = (string)fgets($fpCsv);
                    fclose($fpCsv);
                }
                if (substr_count($firstLine, ';') > substr_count($firstLine, ',')) {
                    $reader->setDelimiter(';');
                } else {
                    $reader->setDelimiter(',');
                }
                $spreadsheet = $reader->load($file['tmp_name']);
                $sheet = $spreadsheet->getActiveSheet();
            } else {
                $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($file['tmp_name']);
                $reader->setReadDataOnly(true);
                $reader->setReadEmptyCells(false);

                $worksheetNames = $reader->listWorksheetNames($file['tmp_name']);
                if (in_array('Pelunasan Faktur Z', $worksheetNames, true)) {
                    $reader->setLoadSheetsOnly(['Pelunasan Faktur Z']);
                } elseif (in_array('Pelunasan Faktur H', $worksheetNames, true)) {
                    $reader->setLoadSheetsOnly(['Pelunasan Faktur H']);
                } elseif (!empty($worksheetNames)) {
                    $reader->setLoadSheetsOnly([$worksheetNames[0]]);
                }

                $spreadsheet = $reader->load($file['tmp_name']);
                $sheet = $spreadsheet->getSheetByName('Pelunasan Faktur Z')
                    ?: ($spreadsheet->getSheetByName('Pelunasan Faktur H') ?: $spreadsheet->getActiveSheet());
            }

            $rows = $sheet->toArray(null, false, false, false);
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet, $sheet, $reader);

            if (count($rows) < 2) {
                throw new \RuntimeException('File tidak memiliki baris data pelunasan Faktur Z.');
            }

            // Prioritaskan kolom no_faktur_z eksplisit agar tetap akurat walau file memiliki kolom tambahan
            $headerAliases = $this->_buildPelunasanImportHeaderAliases(20, true);

            $headerMap = [];
            $headerRowIndex = 0;
            $maxScanRows = min(10, count($rows));

            for ($r = 0; $r < $maxScanRows; $r++) {
                $candidateRow = (array)$rows[$r];
                $tempMap = [];
                foreach ($candidateRow as $colIdx => $colVal) {
                    $cleanedHeader = $this->_normalizeImportHeader($colVal);
                    if ($cleanedHeader !== '' && isset($headerAliases[$cleanedHeader])) {
                        $canonical = $headerAliases[$cleanedHeader];
                        if (!isset($tempMap[$canonical])) {
                            $tempMap[$canonical] = $colIdx;
                        }
                    }
                }
                if (isset($tempMap['no_faktur_z'])) {
                    $headerMap = $tempMap;
                    $headerRowIndex = $r;
                    break;
                } elseif (isset($tempMap['parent_no_faktur'])) {
                    $tempMap['no_faktur_z'] = $tempMap['parent_no_faktur'];
                    $headerMap = $tempMap;
                    $headerRowIndex = $r;
                    break;
                } elseif (isset($tempMap['no_faktur_fallback'])) {
                    $tempMap['no_faktur_z'] = $tempMap['no_faktur_fallback'];
                    $headerMap = $tempMap;
                    $headerRowIndex = $r;
                    break;
                }
            }

            if (!isset($headerMap['no_faktur_z'])) {
                throw new \RuntimeException('Header kolom wajib "no_faktur_z" (No. Faktur Z Induk) tidak ditemukan pada file Excel.');
            }

            $username         = $this->_getUsername();
            $restrictedCreate = $this->_isRestrictedSalesUser() ? $username : '';
            $importBatch      = 'PELUNASAN-FZ-' . date('YmdHis');
            $successZCount    = 0;
            $successHCount    = 0;
            $lunasHCount      = 0;
            $partialHCount    = 0;
            $skippedCount     = 0;
            $alreadyPaidList  = [];
            $leftoverInfoList = [];
            $partialInfoList  = [];
            $notFoundList     = [];
            $failedList       = [];

            $this->M_SalesOrder->ensure_faktur_h_import_tables();

            for ($r = $headerRowIndex + 1; $r < count($rows); $r++) {
                $row = (array)$rows[$r];
                $noFakturZ = trim((string)($row[$headerMap['no_faktur_z']] ?? ''));
                if ($noFakturZ === '') {
                    continue;
                }

                $getVal = function ($key, $default = '') use ($row, $headerMap) {
                    if (!isset($headerMap[$key])) return $default;
                    $v = $row[$headerMap[$key]] ?? null;
                    return ($v !== null && trim((string)$v) !== '') ? trim((string)$v) : $default;
                };

                $rawTgl = $getVal('tanggal_pembayaran', '');
                $tglBayar = $rawTgl !== ''
                    ? $this->_parseImportExcelDate($rawTgl, $defaultTanggal ?: date('Y-m-d'))
                    : ($defaultTanggal ?: date('Y-m-d'));

                // Periksa seluruh termin/metode pembayaran (mendukung hingga 20 metode pembayaran per baris Faktur Z)
                $paymentSplits = $this->_extractPelunasanPaymentSplits($getVal, $defaultMetode, $tglBayar, 20);

                if (empty($paymentSplits)) {
                    $skippedCount++;
                    continue;
                }

                $skemaRaw = $getVal('skema_potongan', '');
                $hasExplicitSkema = ($skemaRaw !== '');
                if ($hasExplicitSkema) {
                    $skemaParsed = (int)$this->_parseImportNumber($skemaRaw);
                    $skemaExplicit = ($skemaParsed === 40) ? 40 : (($skemaParsed === 0) ? 0 : 20);
                } else {
                    $skemaExplicit = null;
                }
                $ketCustom = $getVal('keterangan', '');

                $paidChildForThisZ = 0;
                $zFoundAnyChild    = false;
                $zHasUnpaid        = false;
                $sisaDanaTotalZ    = 0.0;

                // Proses setiap metode pembayaran secara berurutan (FIFO)
                foreach ($paymentSplits as $splitItem) {
                    $metode         = $splitItem['metode'];
                    $jmlBayar       = $splitItem['jumlah'];
                    $tglBayarTermin = !empty($splitItem['tanggal']) ? $splitItem['tanggal'] : $tglBayar;

                    // Ambil seluruh child Faktur H Import di bawah Faktur Z Induk secara FIFO
                    $childFakturs = $this->M_SalesOrder->get_child_faktur_h_import_by_z($noFakturZ, $restrictedCreate);
                    if (empty($childFakturs)) {
                        continue;
                    }
                    $zFoundAnyChild = true;

                    // Saring child Faktur H yang belum lunas (termasuk status 'sebagian' yang masih memiliki sisa tagihan)
                    $unpaidChildren = [];
                    foreach ($childFakturs as $child) {
                        $tagihanH     = round((float)($child['grand_total'] ?? 0), 2);
                        $sudahBayarH  = round((float)($child['total_bayar'] ?? 0), 2);
                        $sisaTagihanH = max(0.0, round($tagihanH - $sudahBayarH, 2));
                        $statusChild  = strtolower(trim((string)($child['status_bayar'] ?? '')));
                        if ($statusChild !== 'lunas' && $sisaTagihanH > 0.01) {
                            $child['_tagihan_h']      = $tagihanH;
                            $child['_sudah_bayar_h']  = $sudahBayarH;
                            $child['_sisa_tagihan_h'] = $sisaTagihanH;
                            $unpaidChildren[]         = $child;
                        }
                    }

                    if (empty($unpaidChildren)) {
                        $sisaDanaTotalZ += round($jmlBayar, 2);
                        continue;
                    }
                    $zHasUnpaid = true;

                    // Alokasikan dana pembayaran Faktur Z ke masing-masing child Faktur H secara berurutan (FIFO)
                    $sisaDanaBayar = round($jmlBayar, 2);

                    foreach ($unpaidChildren as $child) {
                        if ($sisaDanaBayar <= 0.01) {
                            break;
                        }

                        $tagihanH     = (float)$child['_tagihan_h'];
                        $sisaTagihanH = (float)$child['_sisa_tagihan_h'];
                        if ($tagihanH <= 0 || $sisaTagihanH <= 0.01) {
                            continue;
                        }

                        $bayarChild = round(min($sisaDanaBayar, $sisaTagihanH), 2);
                        if ($bayarChild <= 0.01) {
                            break;
                        }

                        $isFullPayChild = ($sisaTagihanH - $bayarChild) <= 0.01;
                        $ketChild = $ketCustom !== ''
                            ? $ketCustom
                            : (($isFullPayChild ? 'Pelunasan ' : 'Pembayaran Sebagian ') . $child['no_faktur'] . ' (Faktur Z ' . $noFakturZ . ')');

                        $childSkemaDb = (isset($child['skema_potongan']) && $child['skema_potongan'] !== null && $child['skema_potongan'] !== '')
                            ? (int)$child['skema_potongan']
                            : $defaultSkema;
                        $skemaChild = $hasExplicitSkema ? $skemaExplicit : (($childSkemaDb === 40) ? 40 : (($childSkemaDb === 0) ? 0 : 20));

                        $res = $this->M_SalesOrder->proses_pelunasan_faktur_h_import((int)$child['id_import_h'], [
                            'incremental'        => true,
                            'tanggal_pembayaran' => $tglBayarTermin,
                            'jumlah_bayar'       => $bayarChild,
                            'metode_pembayaran'  => $metode,
                            'skema_potongan'     => $skemaChild,
                            'parent_no_faktur'   => $noFakturZ,
                            'keterangan'         => $ketChild,
                            'import_batch'       => $importBatch,
                            'create_by'          => $username,
                        ]);

                        if (!empty($res['success'])) {
                            $paidChildForThisZ++;
                            $successHCount++;
                            $resData = $res['data'] ?? [];
                            if (($resData['status_bayar'] ?? '') === 'lunas') {
                                $lunasHCount++;
                            } else {
                                $partialHCount++;
                                $sisaBaru = (float)($resData['sisa_tagihan'] ?? max(0, $sisaTagihanH - $bayarChild));
                                $partialInfoList[] = "{$child['no_faktur']} (bayar Rp " . number_format($bayarChild, 0, ',', '.') . ", sisa Rp " . number_format($sisaBaru, 0, ',', '.') . ")";
                            }
                            $sisaDanaBayar = max(0, round($sisaDanaBayar - $bayarChild, 2));
                        } else {
                            $failedList[] = $child['no_faktur'] . ' (' . ($res['message'] ?? 'Gagal') . ')';
                        }
                    }

                    if ($sisaDanaBayar > 0.01) {
                        $sisaDanaTotalZ += $sisaDanaBayar;
                    }
                }

                if (!$zFoundAnyChild) {
                    $notFoundList[] = $noFakturZ;
                } elseif (!$zHasUnpaid && $paidChildForThisZ === 0) {
                    $alreadyPaidList[] = $noFakturZ;
                } elseif ($paidChildForThisZ > 0) {
                    $successZCount++;
                    if ($sisaDanaTotalZ > 0.01) {
                        $leftoverInfoList[] = "{$noFakturZ} ({$paidChildForThisZ} termin/Faktur H terbayar, kelebihan dana Rp " . number_format($sisaDanaTotalZ, 0, ',', '.') . " setelah seluruh Faktur H lunas)";
                    }
                }
            }

            if ($successHCount === 0 && empty($notFoundList) && empty($failedList) && empty($alreadyPaidList)) {
                if ($skippedCount > 0) {
                    $this->session->set_flashdata('info', "Tidak ada faktur yang dilunasi. Sebanyak {$skippedCount} baris Faktur Z dilewati karena kolom jumlah pembayaran dikosongkan (belum dibayar).");
                    redirect($redirectTo);
                    return;
                }
                throw new \RuntimeException('Tidak ada baris data nomor Faktur Z yang valid pada file Excel.');
            }

            if ($successHCount > 0) {
                $msg = "Import Pelunasan berdasarkan Faktur Z berhasil! Sebanyak <strong>{$successZCount} Faktur Z</strong>.";
                if (!empty($failedList)) {
                    $msg .= "<br><span class='text-danger'><i class='fas fa-times-circle'></i> Faktur gagal diproses: " . implode(', ', $failedList) . "</span>";
                }
                $this->session->set_flashdata('success', $msg);
            } else {
                $detailReasons = [];
                if (!empty($alreadyPaidList)) {
                    $detailReasons[] = 'Seluruh Faktur H pada Faktur Z tersebut sudah berstatus lunas (' . implode(', ', array_slice($alreadyPaidList, 0, 5)) . ')';
                }
                if (!empty($notFoundList)) {
                    $detailReasons[] = 'Faktur Z tidak ditemukan / belum memiliki Faktur H: ' . implode(', ', array_slice($notFoundList, 0, 8));
                }
                if (!empty($failedList)) {
                    $detailReasons[] = 'Detail: ' . implode('; ', array_slice($failedList, 0, 5));
                }
                $reasonText = !empty($detailReasons) ? implode(' | ', $detailReasons) : 'Tidak ditemukan Faktur Z yang cocok atau terjadi kegagalan database.';
                $this->session->set_flashdata('error', 'Belum ada Faktur H yang dilunasi. ' . $reasonText);
            }
        } catch (\Throwable $e) {
            $this->session->set_flashdata('error', 'Gagal mengimpor pelunasan Faktur Z: ' . $e->getMessage());
        }

        redirect($redirectTo);
    }

    /**
     * Melunasi 1 Faktur H Import secara langsung dari form modal di halaman Faktur H Import.
     */
    public function lunasi_faktur_h_import()
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        $id_import_h         = (int)$this->input->post('id_import_h');
        $tanggal_pembayaran  = trim((string)($this->input->post('tanggal_pembayaran', true) ?: date('Y-m-d')));
        $jumlah_bayar        = $this->_parseImportNumber($this->input->post('jumlah_bayar', true));
        $metode_pembayaran   = trim((string)($this->input->post('metode_pembayaran', true) ?: 'Q Mandiri'));
        $jumlah_bayar_2      = $this->_parseImportNumber($this->input->post('jumlah_bayar_2', true));
        $metode_pembayaran_2 = trim((string)($this->input->post('metode_pembayaran_2', true) ?: ''));
        $skema_potongan      = (int)$this->input->post('skema_potongan', true);
        $parent_no_faktur    = trim((string)$this->input->post('parent_no_faktur', true));
        $keterangan          = trim((string)$this->input->post('keterangan', true));
        $redirectTo          = $this->input->post('redirect_to') ?: 'sales_order/faktur_h_import';

        $fhExisting = $this->M_SalesOrder->get_faktur_h_import($id_import_h);
        $isIncremental = $fhExisting && strtolower(trim((string)($fhExisting['status_bayar'] ?? ''))) === 'sebagian';

        $splits = [];
        if ($jumlah_bayar > 0 || $jumlah_bayar_2 <= 0) {
            $splits[] = ['metode' => $metode_pembayaran, 'jumlah' => $jumlah_bayar];
        }
        if ($jumlah_bayar_2 > 0) {
            $splits[] = ['metode' => ($metode_pembayaran_2 !== '' ? $metode_pembayaran_2 : $metode_pembayaran), 'jumlah' => $jumlah_bayar_2];
        }

        $res = ['success' => false, 'message' => 'Gagal melunasi Faktur H.'];
        $jurnalQList = [];
        $jurnalAList = [];
        foreach ($splits as $idx => $sp) {
            $useIncremental = $isIncremental || ($idx > 0);
            $res = $this->M_SalesOrder->proses_pelunasan_faktur_h_import($id_import_h, [
                'incremental'        => $useIncremental,
                'tanggal_pembayaran' => $tanggal_pembayaran,
                'jumlah_bayar'       => $sp['jumlah'],
                'metode_pembayaran'  => $sp['metode'],
                'skema_potongan'     => $skema_potongan,
                'parent_no_faktur'   => $parent_no_faktur,
                'keterangan'         => $keterangan,
                'create_by'          => $this->_getUsername(),
            ]);
            if (empty($res['success'])) {
                break;
            }
            $d = $res['data'] ?? [];
            if (!empty($d['nomor_jurnal_q'])) $jurnalQList[] = $d['nomor_jurnal_q'];
            if (!empty($d['nomor_jurnal_a'])) $jurnalAList[] = $d['nomor_jurnal_a'];
        }

        if (!empty($res['success'])) {
            $jurnalInfo = "Jurnal Q: <strong>" . (!empty($jurnalQList) ? implode(', ', $jurnalQList) : '-') . "</strong>";
            if (!empty($jurnalAList)) {
                $jurnalInfo .= " | Jurnal A: <strong>" . implode(', ', $jurnalAList) . "</strong>";
            }
            $this->session->set_flashdata('success', $res['message'] . " ({$jurnalInfo})");
        } else {
            $this->session->set_flashdata('error', $res['message'] ?? 'Gagal melunasi Faktur H.');
        }

        redirect($redirectTo);
    }

    /**
     * Melunasi banyak Faktur H Import sekaligus (Batch Pelunasan via Checkbox).
     */
    public function lunasi_faktur_h_import_batch()
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        $ids = $this->input->post('ids');
        if (is_string($ids)) {
            $ids = explode(',', $ids);
        }
        $ids = array_values(array_filter(array_map('intval', (array)$ids)));
        $redirectTo = $this->input->post('redirect_to') ?: 'sales_order/faktur_h_import';

        if (empty($ids)) {
            $this->session->set_flashdata('error', 'Tidak ada Faktur H Import yang dipilih untuk dilunasi.');
            redirect($redirectTo);
            return;
        }

        $tanggal_pembayaran = trim((string)($this->input->post('tanggal_pembayaran', true) ?: ''));
        $metode_pembayaran  = trim((string)($this->input->post('metode_pembayaran', true) ?: 'Q Mandiri'));
        $skema_potongan     = (int)($this->input->post('skema_potongan', true) !== null && $this->input->post('skema_potongan', true) !== '' ? $this->input->post('skema_potongan', true) : 20);
        $keterangan         = trim((string)$this->input->post('keterangan', true));
        $username           = $this->_getUsername();
        $batchCode          = 'BATCH-LUNAS-FH-' . date('YmdHis');

        $successCount = 0;
        foreach ($ids as $id) {
            $fh = $this->M_SalesOrder->get_faktur_h_import($id);
            if (!$fh) continue;

            $tgl = $tanggal_pembayaran !== '' ? $tanggal_pembayaran : ($fh['tanggal_faktur'] ?: date('Y-m-d'));
            $res = $this->M_SalesOrder->proses_pelunasan_faktur_h_import($id, [
                'tanggal_pembayaran' => $tgl,
                'jumlah_bayar'       => (float)($fh['grand_total'] ?? 0),
                'metode_pembayaran'  => $metode_pembayaran,
                'skema_potongan'     => $skema_potongan,
                'keterangan'         => $keterangan ?: ('Pelunasan Batch Faktur H ' . $fh['no_faktur']),
                'import_batch'       => $batchCode,
                'create_by'          => $username,
            ]);
            if (!empty($res['success'])) {
                $successCount++;
            }
        }

        if ($successCount > 0) {
            $this->session->set_flashdata('success', "Berhasil melunasi <strong>{$successCount} Faktur H Import</strong> sekaligus beserta pembuatan <strong>Jurnal Pembayaran Acak (Q)</strong> dan <strong>Jurnal Kas Masuk (A)</strong>.");
        } else {
            $this->session->set_flashdata('error', 'Gagal memproses pelunasan batch Faktur H Import.');
        }

        redirect($redirectTo);
    }

    /**
     * Membatalkan (Unpost) pelunasan 1 Faktur H Import beserta Jurnal Acak (Q) dan Jurnal (A)-nya.
     */
    public function unpost_pelunasan_faktur_h_import($id_import_h)
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        $faktur = $this->M_SalesOrder->get_faktur_h_import($id_import_h);
        if ($faktur) {
            $this->M_SalesOrder->unpost_pelunasan_faktur_h_import((int)$id_import_h);
            $this->session->set_flashdata('success', "Pelunasan serta Jurnal Acak (Q) & Jurnal (A) untuk Faktur {$faktur['no_faktur']} berhasil di-unpost/dibatalkan.");
        } else {
            $this->session->set_flashdata('error', 'Faktur H Import tidak ditemukan.');
        }

        $redirectTo = $this->input->get('from') === 'page' ? 'sales_order/faktur_h_import' : 'sales_order/faktur_h_import';
        redirect($redirectTo);
    }

    /**
     * Membatalkan (Unpost) pelunasan banyak Faktur H Import sekaligus.
     */
    public function unpost_pelunasan_faktur_h_import_batch()
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        $ids = $this->input->post('ids');
        if (is_string($ids)) {
            $ids = explode(',', $ids);
        }
        $ids = array_values(array_filter(array_map('intval', (array)$ids)));
        $redirectTo = $this->input->post('redirect_to') ?: 'sales_order/faktur_h_import';

        if (empty($ids)) {
            $this->session->set_flashdata('error', 'Tidak ada Faktur H Import yang dipilih untuk di-unpost.');
            redirect($redirectTo);
            return;
        }

        $count = 0;
        foreach ($ids as $id) {
            if ($this->M_SalesOrder->unpost_pelunasan_faktur_h_import($id)) {
                $count++;
            }
        }

        $this->session->set_flashdata('success', "Berhasil membatalkan (unpost) pelunasan & jurnal pada {$count} Faktur H Import.");
        redirect($redirectTo);
    }

    /**
     * Menghapus 1 data Faktur H import beserta item rinciannya.
     */
    public function hapus_faktur_h_import($id_import_h)
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        $faktur = $this->M_SalesOrder->get_faktur_h_import($id_import_h);
        if ($faktur) {
            $this->M_SalesOrder->delete_faktur_h_import($id_import_h);
            $this->session->set_flashdata('success', "Faktur H Import {$faktur['no_faktur']} berhasil dihapus.");
        } else {
            $this->session->set_flashdata('error', 'Faktur H Import tidak ditemukan.');
        }

        $redirectTo = $this->input->get('from') === 'page' ? 'sales_order/faktur_h_import' : 'sales_order/pecah_faktur#content-faktur-h-import';
        redirect($redirectTo);
    }

    /**
     * Menghapus batch Faktur H import yang dipilih via checkbox.
     */
    public function hapus_faktur_h_import_batch()
    {
        if (!$this->session->userdata('logged_in')) {
            echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
            return;
        }

        $ids = $this->input->post('ids');
        if (is_string($ids)) {
            $ids = explode(',', $ids);
        }
        $ids = array_filter(array_map('intval', (array)$ids));

        if (empty($ids)) {
            $this->session->set_flashdata('error', 'Tidak ada Faktur H import yang dipilih untuk dihapus.');
            $redirectTo = $this->input->post('redirect_to') ?: 'sales_order/faktur_h_import';
        redirect($redirectTo);
            return;
        }

        $this->M_SalesOrder->delete_faktur_h_import_batch($ids);
        $count = count($ids);
        $this->session->set_flashdata('success', "Berhasil menghapus {$count} Faktur H hasil import.");
        $redirectTo = $this->input->post('redirect_to') ?: ($this->input->server('HTTP_REFERER') ?: 'sales_order/faktur_h_import');
        redirect($redirectTo);
    }

    /**
     * Mengekspor Faktur H Import yang sudah menerima pembayaran, termasuk pembayaran sebagian, beserta jurnal Q dan A ke Excel (.xlsx).
     * Format Sheet 1 persis Report Jurnal Keuangan (C_ReportJurnal::export_excel) dan Sheet 2 Rekap Faktur H Lunas.
     */
    public function export_faktur_h_lunas()
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        $this->_loadPhpSpreadsheetForFakturZ();

        $this->load->model('M_Journal');
        $this->M_Journal->sync_status_bayar_faktur_h_by_induk();

        $rawIds = $this->input->post('ids') ?: $this->input->get('ids');
        $ids = [];
        if (is_array($rawIds)) {
            $ids = array_filter(array_map('intval', $rawIds));
        } elseif (is_string($rawIds) && trim($rawIds) !== '') {
            $ids = array_filter(array_map('intval', explode(',', trim($rawIds))));
        }

        $filter = [
            'date1'        => $this->input->get('date1', true),
            'date2'        => $this->input->get('date2', true),
            'search'       => $this->input->get('search', true),
            'status_bayar' => 'terbayar',
        ];
        if ($this->_isRestrictedSalesUser()) {
            $filter['create_by'] = $this->_getUsername();
        }

        $this->db->select('fh.*');
        $this->db->from('tbso_faktur_h_import fh');
        $this->db->where_in('fh.status_bayar', ['lunas', 'sebagian']);
        $this->db->where('fh.total_bayar >', 0);

        if (!empty($ids)) {
            $this->db->where_in('fh.id_import_h', $ids);
        } else {
            if (!empty($filter['date1'])) {
                $this->db->where('fh.tanggal_faktur >=', $filter['date1']);
            }
            if (!empty($filter['date2'])) {
                $this->db->where('fh.tanggal_faktur <=', $filter['date2']);
            }
            if (!empty($filter['create_by'])) {
                $this->db->where('fh.create_by', $filter['create_by']);
            }
            if (!empty($filter['search'])) {
                $q = trim((string)$filter['search']);
                $this->db->group_start();
                $this->db->like('fh.no_faktur', $q);
                $this->db->or_like('fh.parent_no_faktur', $q);
                $this->db->or_like('fh.customer_name', $q);
                $this->db->or_like('fh.kontak_person', $q);
                $this->db->or_like('fh.nomor_jurnal_q', $q);
                $this->db->or_like('fh.nomor_jurnal_a', $q);
                $this->db->group_end();
            }
        }
        $this->db->order_by('fh.id_import_h', 'DESC');
        $faktursLunas = $this->db->get()->result_array();

        if (empty($faktursLunas)) {
            $this->session->set_flashdata('error', 'Tidak ada Faktur H Import yang memiliki pembayaran untuk diekspor.');
            redirect('sales_order/faktur_h_import');
            return;
        }

        $jurnalIds = [];
        foreach ($faktursLunas as $f) {
            if (!empty($f['id_jurnal_q'])) $jurnalIds[] = (int)$f['id_jurnal_q'];
            if (!empty($f['id_jurnal_a'])) $jurnalIds[] = (int)$f['id_jurnal_a'];
        }
        $jurnalIds = array_unique(array_filter($jurnalIds));

        // Sertakan seluruh jurnal Q/A dari setiap termin pembayaran milik Faktur H Import ini, bukan hanya ID terakhir di header faktur.
        $importIds = array_values(array_unique(array_filter(array_map(function ($f) {
            return (string)(int)($f['id_import_h'] ?? 0);
        }, $faktursLunas))));
        $hNos = array_values(array_unique(array_filter(array_map(function ($f) {
            return trim((string)($f['no_faktur'] ?? ''));
        }, $faktursLunas))));
        if (!empty($importIds) && !empty($hNos) && $this->db->table_exists('tbkeu_jurnal')) {
            $extraJurnals = $this->db->select('id_jurnal')
                ->from('tbkeu_jurnal')
                ->where('source_module', 'KEUANGAN')
                ->where('source_type', 'PEMBAYARAN_FAKTUR')
                ->where('status', 'POSTED')
                ->where_in('source_id', $importIds)
                ->where_in('source_no', $hNos)
                ->like('idempotency_key', 'PAYMENT_FH_IMPORT_', 'after')
                ->get()->result_array();
            foreach ($extraJurnals as $extraJurnal) {
                $jurnalIds[] = (int)$extraJurnal['id_jurnal'];
            }
        }
        $jurnalIds = array_values(array_unique(array_filter($jurnalIds)));

        $journalRows = [];
        if (!empty($jurnalIds)) {
            $this->db->select('
                j.id_jurnal,
                j.nomor_jurnal,
                j.tanggal_transaksi,
                j.keterangan AS keterangan_jurnal,
                j.source_module,
                j.source_type,
                j.source_id,
                j.source_no,
                j.status,
                jj.kode_jenis_jurnal,
                jj.nama_jenis_jurnal,
                d.id_jurnal_detail,
                d.nomor_baris,
                d.id_akun,
                d.keterangan AS keterangan_detail,
                d.debit,
                d.kredit,
                a.kode_akun,
                a.nama_akun
            ');
            $this->db->from('tbkeu_jurnal j');
            $this->db->join('tbkeu_jenis_jurnal jj', 'jj.id_jenis_jurnal = j.id_jenis_jurnal', 'left');
            $this->db->join('tbkeu_jurnal_detail d', 'd.id_jurnal = j.id_jurnal', 'inner');
            $this->db->join('tbkeu_akun a', 'a.id_akun = d.id_akun', 'left');
            $this->db->where_in('j.id_jurnal', $jurnalIds);
            $this->db->order_by('j.tanggal_transaksi', 'ASC');
            $this->db->order_by('j.id_jurnal', 'ASC');
            $this->db->order_by('d.nomor_baris', 'ASC');
            $journalRows = $this->db->get()->result_array();
        }

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();

        // SHEET 1: REPORT JURNAL
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Report Jurnal');

        $sheet->setCellValue('A1', 'KARISMA ERP - REPORT JURNAL TRANSAKSI');
        $periodeStr = (!empty($filter['date1']) || !empty($filter['date2']))
            ? 'Periode: ' . (!empty($filter['date1']) ? date('d/m/Y', strtotime($filter['date1'])) : 'Awal') . ' s/d ' . (!empty($filter['date2']) ? date('d/m/Y', strtotime($filter['date2'])) : 'Akhir')
            : 'Periode: Pembayaran Faktur H (Lunas/Sebagian) (' . date('d/m/Y') . ')';
        $sheet->setCellValue('A2', $periodeStr);
        $sheet->mergeCells('A1:L1');
        $sheet->mergeCells('A2:L2');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10);

        $sheet->setCellValue('A3', 'PANDUAN WARNA:');
        $sheet->mergeCells('A3:B3');
        $sheet->getStyle('A3')->getFont()->setBold(true)->setSize(9);
        $sheet->getStyle('A3')->getAlignment()->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);

        $sheet->setCellValue('C3', '■ Jurnal Asli (Z - Faktur Induk)');
        $sheet->mergeCells('C3:E3');
        $sheet->getStyle('C3:E3')->getFont()->setBold(true)->setSize(9)->getColor()->setRGB('1B4F72');
        $sheet->getStyle('C3:E3')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('E8F4F8');
        $sheet->getStyle('C3:E3')->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)->getColor()->setRGB('A9CCE3');
        $sheet->getStyle('C3')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $sheet->setCellValue('F3', '■ Jurnal Acak (Q - Faktur Pecahan H)');
        $sheet->mergeCells('F3:G3');
        $sheet->getStyle('F3:G3')->getFont()->setBold(true)->setSize(9)->getColor()->setRGB('7D6608');
        $sheet->getStyle('F3:G3')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('FFFDE7');
        $sheet->getStyle('F3:G3')->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)->getColor()->setRGB('F9E79F');
        $sheet->getStyle('F3')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $sheet->setCellValue('H3', '■ Jurnal (A) Kas Masuk (Potongan KIU / Tax)');
        $sheet->mergeCells('H3:J3');
        $sheet->getStyle('H3:J3')->getFont()->setBold(true)->setSize(9)->getColor()->setRGB('78281F');
        $sheet->getStyle('H3:J3')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('FFEBEE');
        $sheet->getStyle('H3:J3')->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)->getColor()->setRGB('F5B7B1');
        $sheet->getStyle('H3')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $sheet->getRowDimension(3)->setRowHeight(22);

        $headers = [
            'A5' => 'No.',
            'B5' => 'Ref.',
            'C5' => 'Date',
            'D5' => 'No. Bukti',
            'E5' => 'No. Bukti',
            'F5' => 'Kategori Jurnal',
            'G5' => 'Ref Faktur',
            'H5' => 'No. Perk',
            'I5' => 'Descriptions AKUN',
            'J5' => 'Descriptions',
            'K5' => 'Debit',
            'L5' => 'Credit'
        ];
        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
        }

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => '000000']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D6DBDF']],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'A6ACAF']]]
        ];
        $sheet->getStyle('A5:L5')->applyFromArray($headerStyle);
        $sheet->getRowDimension(5)->setRowHeight(26);

        $rowIdx = 6;
        $no = 1;
        $total_debit = 0.0;
        $total_kredit = 0.0;

        foreach ($journalRows as $r) {
            $deb = (float)$r['debit'];
            $kre = (float)$r['kredit'];
            $total_debit  += $deb;
            $total_kredit += $kre;

            $kode_jenis = strtoupper(trim((string)$r['kode_jenis_jurnal']));
            $ref = 'CR';
            if ($kode_jenis === 'KK' || $kode_jenis === 'CD' || $kode_jenis === 'BK') {
                $ref = 'CD';
            } elseif ($kode_jenis === 'JU' || $kode_jenis === 'GL') {
                $ref = 'JU';
            } elseif ($kode_jenis === 'MR' || $kode_jenis === 'KM' || $kode_jenis === 'BC' || $kode_jenis === 'BR') {
                $ref = 'CR';
            } else {
                $ref = !empty($kode_jenis) ? $kode_jenis : 'CR';
            }

            $no_perk = $this->_format_no_perk($r['kode_akun']);
            $dateStr = !empty($r['tanggal_transaksi']) ? date('d/m/Y', strtotime($r['tanggal_transaksi'])) : '-';
            $prefix = !empty($kode_jenis) ? $kode_jenis : substr((string)$r['nomor_jurnal'], 0, 2);
            $raw_desc = $r['keterangan_detail'] ?: ($r['keterangan_jurnal'] ?: '-');

            $kat_info = $this->_detect_kategori_jurnal($r);
            $formatted_desc = $raw_desc;

            $refFaktur = trim((string)($r['source_no'] ?? ''));
            if (isset($jurnalToFakturH[(int)$r['id_jurnal']]) && stripos($refFaktur, 'H') !== 0) {
                $refFaktur = $jurnalToFakturH[(int)$r['id_jurnal']];
            }

            $sheet->setCellValue('A' . $rowIdx, $no++);
            $sheet->setCellValue('B' . $rowIdx, $ref);
            $sheet->setCellValue('C' . $rowIdx, $dateStr);
            $sheet->setCellValue('D' . $rowIdx, $prefix);
            $sheet->setCellValue('E' . $rowIdx, $r['nomor_jurnal']);
            $sheet->setCellValue('F' . $rowIdx, $kat_info['kategori']);
            $sheet->setCellValue('G' . $rowIdx, $refFaktur ?: '-');
            $sheet->setCellValueExplicit('H' . $rowIdx, $no_perk, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('I' . $rowIdx, $r['nama_akun'] ?: '-');
            $sheet->setCellValue('J' . $rowIdx, $formatted_desc);
            $sheet->setCellValue('K' . $rowIdx, $deb);
            $sheet->setCellValue('L' . $rowIdx, $kre);

            $bgColor = $kat_info['excel_color'] ?? 'FFFFFF';
            if ($bgColor !== 'FFFFFF') {
                $sheet->getStyle('A' . $rowIdx . ':L' . $rowIdx)->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setRGB($bgColor);
            }

            $sheet->getStyle('F' . $rowIdx)->getFont()->setBold(true)->getColor()->setRGB($kat_info['excel_text_color']);

            $sheet->getStyle('A' . $rowIdx)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('B' . $rowIdx)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('C' . $rowIdx)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('D' . $rowIdx)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('F' . $rowIdx)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('G' . $rowIdx)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('H' . $rowIdx)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('K' . $rowIdx)->getNumberFormat()->setFormatCode('#,##0.00');
            $sheet->getStyle('L' . $rowIdx)->getNumberFormat()->setFormatCode('#,##0.00');

            $rowIdx++;
        }

        if (empty($journalRows)) {
            $sheet->setCellValue('A' . $rowIdx, 'Tidak ada data Jurnal Pelunasan (Q / A) berstatus POSTED yang terhubung ke Faktur Pecahan H Lunas.');
            $sheet->mergeCells('A' . $rowIdx . ':L' . $rowIdx);
            $sheet->getStyle('A' . $rowIdx)->getFont()->setItalic(true)->getColor()->setRGB('7F8C8D');
            $sheet->getStyle('A' . $rowIdx)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $rowIdx++;
        }

        if (empty($journalRows)) {
            $sheet->setCellValue('A' . $rowIdx, 'Tidak ada data Jurnal Pelunasan (Q / A) berstatus POSTED yang terhubung ke Faktur Pecahan H Lunas.');
            $sheet->mergeCells('A' . $rowIdx . ':L' . $rowIdx);
            $sheet->getStyle('A' . $rowIdx)->getFont()->setItalic(true)->getColor()->setRGB('7F8C8D');
            $sheet->getStyle('A' . $rowIdx)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $rowIdx++;
        }

        // Baris Total
        $sheet->setCellValue('A' . $rowIdx, 'TOTAL KESELURUHAN');
        $sheet->mergeCells('A' . $rowIdx . ':J' . $rowIdx);
        $sheet->setCellValue('K' . $rowIdx, $total_debit);
        $sheet->setCellValue('L' . $rowIdx, $total_kredit);

        $sheet->getStyle('A' . $rowIdx . ':L' . $rowIdx)->getFont()->setBold(true);
        $sheet->getStyle('A' . $rowIdx)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('K' . $rowIdx)->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle('L' . $rowIdx)->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle('A' . $rowIdx . ':L' . $rowIdx)->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setRGB('EAEDED');

        $contentRange = 'A5:L' . $rowIdx;
        $sheet->getStyle($contentRange)->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)->getColor()->setRGB('BDC3C7');
        $sheet->setAutoFilter('A5:L' . ($rowIdx - 1));

        $this->_applyReportJurnalColumnWidths($sheet);

        // SHEET 2: REKAP FAKTUR H LUNAS
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Rekap Pembayaran Faktur H');

        $sheet2->setCellValue('A1', 'LAPORAN REKAP FAKTUR H LUNAS & JURNAL PELUNASAN');
        $sheet2->setCellValue('A2', 'PT. Karisma Indoagro Universal');
        $sheet2->setCellValue('A3', $periodeStr . ' | Total: ' . count($faktursLunas) . ' Faktur');

        $sheet2->mergeCells('A1:R1');
        $sheet2->mergeCells('A2:R2');
        $sheet2->mergeCells('A3:R3');
        $sheet2->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sheet2->getStyle('A2')->getFont()->setBold(true)->setSize(11);
        $sheet2->getStyle('A3')->getFont()->setItalic(true)->setSize(10)->getColor()->setRGB('555555');

        $headers2 = [
            'No',
            'No. Faktur H',
            'Faktur Z Induk',
            'Tgl Faktur',
            'Customer (Toko)',
            'Kontak Person',
            'Kota / Rute',
            'Salesman',
            'Total Netto (Rp)',
            'Nominal Bruto (Rp)',
            'Potongan (Rp)',
            'Skema (%)',
            'Metode Pembayaran',
            'Tgl Pelunasan',
            'No. Jurnal Acak (Q)',
            'Keterangan Jurnal Q',
            'No. Jurnal Kas (A)',
            'Keterangan Jurnal A'
        ];
        $sheet2->fromArray($headers2, null, 'A5');

        $row2 = 6;
        $totalNetto = 0;
        $totalBruto = 0;
        $totalPot   = 0;

        $fakturByNo = [];
        foreach ($faktursLunas as $f) {
            $fakturByNo[(string)$f['no_faktur']] = $f;
        }
        $qGroups = [];
        $aGroups = [];
        foreach ($journalRows as $journalRow) {
            $noH = (string)($journalRow['source_no'] ?? '');
            $idJurnal = (int)($journalRow['id_jurnal'] ?? 0);
            if ($idJurnal <= 0 || !isset($fakturByNo[$noH])) continue;
            $ketJurnal = (string)($journalRow['keterangan_jurnal'] ?? '');
            $ketDetail = (string)($journalRow['keterangan_detail'] ?? '');
            if (stripos($ketJurnal . ' ' . $ketDetail, 'PND u/Pot') !== false) {
                $aGroups[$idJurnal]['rows'][] = $journalRow;
            } elseif (stripos($ketJurnal . ' ' . $ketDetail, 'Penerimaan dari') !== false) {
                $qGroups[$idJurnal]['rows'][] = $journalRow;
            }
        }

        $rekapRows = [];
        $usedAGroups = [];
        foreach ($qGroups as $qGroup) {
            $qRows = $qGroup['rows'];
            $noH = (string)($qRows[0]['source_no'] ?? '');
            $f = $fakturByNo[$noH];
            $nettoTermin = 0.0;
            $brutoTermin = 0.0;
            $metodeTermin = '';
            foreach ($qRows as $qRow) {
                $kodeAkun = (string)($qRow['kode_akun'] ?? '');
                if ($kodeAkun === '13099') {
                    $nettoTermin += (float)($qRow['kredit'] ?? 0);
                } elseif ((float)($qRow['debit'] ?? 0) > 0) {
                    $brutoTermin += (float)$qRow['debit'];
                    $metodeTermin = (string)($qRow['nama_akun'] ?? '');
                }
            }
            $potTermin = max(0, round($brutoTermin - $nettoTermin, 2));
            $aNo = '-';
            $aKet = '-';
            if ($potTermin > 0) {
                foreach ($aGroups as $aId => $aGroup) {
                    if (isset($usedAGroups[$aId])) continue;
                    $aRows = $aGroup['rows'];
                    if ((string)($aRows[0]['source_no'] ?? '') !== $noH) continue;
                    $aDebit = 0.0;
                    foreach ($aRows as $aRow) $aDebit += (float)($aRow['debit'] ?? 0);
                    if (abs($aDebit - $potTermin) > 0.01) continue;
                    $usedAGroups[$aId] = true;
                    $aNo = $aRows[0]['nomor_jurnal'] ?? '-';
                    $aKet = $aRows[0]['keterangan_jurnal'] ?? '-';
                    break;
                }
            }
            $rekapRows[] = [
                'faktur' => $f,
                'netto' => $nettoTermin,
                'bruto' => $brutoTermin,
                'potongan' => $potTermin,
                'metode' => $metodeTermin ?: ($f['metode_pembayaran'] ?: 'Q Mandiri'),
                'tanggal' => $qRows[0]['tanggal_transaksi'] ?? ($f['tanggal_bayar'] ?: $f['tanggal_faktur']),
                'nomor_q' => $qRows[0]['nomor_jurnal'] ?? '-',
                'ket_q' => $qRows[0]['keterangan_jurnal'] ?? '-',
                'nomor_a' => $aNo,
                'ket_a' => $aKet,
            ];
        }
        if (empty($rekapRows)) {
            foreach ($faktursLunas as $f) {
                $netto = (float)($f['total_bayar'] ?: $f['grand_total'] ?: 0);
                $bruto = (float)($f['nominal_bruto'] ?: 0);
                $pot = (float)($f['nominal_potongan'] ?: 0);
                $rekapRows[] = ['faktur' => $f, 'netto' => $netto, 'bruto' => $bruto, 'potongan' => $pot,
                    'metode' => $f['metode_pembayaran'] ?: 'Q Mandiri', 'tanggal' => $f['tanggal_bayar'] ?: $f['tanggal_faktur'],
                    'nomor_q' => $f['nomor_jurnal_q'] ?: '-', 'ket_q' => !empty($f['kontak_person']) ? 'Penerimaan dari ' . $f['kontak_person'] : '-',
                    'nomor_a' => $f['nomor_jurnal_a'] ?: '-', 'ket_a' => !empty($f['nomor_jurnal_a']) ? 'PND u/Pot Penjualan (Tax)' : '-'];
            }
        }

        foreach ($rekapRows as $idx => $rekap) {
            $f = $rekap['faktur'];
            $netto = (float)$rekap['netto'];
            $bruto = (float)$rekap['bruto'];
            $pot   = (float)$rekap['potongan'];
            $skema = isset($f['skema_potongan']) ? (int)$f['skema_potongan'] : 20;

            if ($bruto <= 0 && $netto > 0) {
                $pembagi = ($skema === 40) ? 0.6 : (($skema === 20) ? 0.8 : 1.0);
                $bruto = round($netto / $pembagi, 2);
                $pot   = max(0, round($bruto - $netto, 2));
            }

            $totalNetto += $netto;
            $totalBruto += $bruto;
            $totalPot   += $pot;

            $ketJurnalQ = $rekap['ket_q'];
            $ketJurnalA = $rekap['ket_a'];

            $rowData = [
                $idx + 1,
                $f['no_faktur'],
                $f['parent_no_faktur'] ?: '-',
                $f['tanggal_faktur'],
                $f['customer_name'],
                $f['kontak_person'] ?: '-',
                ($f['kota'] ?: '-') . (!empty($f['kd_rute']) ? ' (' . $f['kd_rute'] . ')' : ''),
                $f['salesman'] ?: '-',
                $netto,
                $bruto,
                $pot,
                $skema . '%',
                $rekap['metode'],
                $rekap['tanggal'],
                $rekap['nomor_q'],
                $ketJurnalQ,
                $rekap['nomor_a'],
                $ketJurnalA
            ];
            $sheet2->fromArray($rowData, null, 'A' . $row2);
            $row2++;
        }

        $sheet2->setCellValue('A' . $row2, 'TOTAL KESELURUHAN');
        $sheet2->mergeCells('A' . $row2 . ':H' . $row2);
        $sheet2->setCellValue('I' . $row2, $totalNetto);
        $sheet2->setCellValue('J' . $row2, $totalBruto);
        $sheet2->setCellValue('K' . $row2, $totalPot);
        $sheet2->getStyle('A' . $row2 . ':R' . $row2)->getFont()->setBold(true);
        $sheet2->getStyle('A' . $row2 . ':H' . $row2)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $sheet2->getStyle('A' . $row2 . ':R' . $row2)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('E9ECEF');

        $headerStyle2 = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '157347']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER]
        ];
        $sheet2->getStyle('A5:R5')->applyFromArray($headerStyle2);
        $sheet2->getRowDimension(5)->setRowHeight(25);
        $sheet2->freezePane('A6');

        $sheet2->getStyle('I6:K' . $row2)->getNumberFormat()->setFormatCode('#,##0');
        $sheet2->getStyle('D6:D' . ($row2 - 1))->getNumberFormat()->setFormatCode('yyyy-mm-dd');
        $sheet2->getStyle('N6:N' . ($row2 - 1))->getNumberFormat()->setFormatCode('yyyy-mm-dd');
        $sheet2->getStyle('A6:A' . ($row2 - 1))->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        $sheet2->getStyle('B6:D' . ($row2 - 1))->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        $sheet2->getStyle('L6:N' . ($row2 - 1))->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        foreach (range('A', 'R') as $col) {
            $sheet2->getColumnDimension($col)->setAutoSize(true);
        }

        // Hapus kolom No. Bukti kedua yang duplikat; nomor jurnal tetap dipertahankan.
        $sheet->removeColumn('E');

        $spreadsheet->setActiveSheetIndex(0);

        $filename = 'Report_Jurnal_Faktur_H_' . date('Ymd_His') . '.xlsx';
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save('php://output');
        exit;
    }

    /**
     * Mengunduh file template Excel (.xlsx) untuk Import Pelunasan Faktur Pecahan Kode H dari Sistem.
    /**
     * Mengunduh template Excel (.xlsx) untuk Import Pelunasan berdasarkan Faktur Z Induk.
     * Kolom jumlah_pembayaran dikosongkan agar pengguna mengisi total pembayaran Faktur Z.
     */
    public function template_import_pelunasan_faktur_z_pecah()
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        $this->_loadPhpSpreadsheetForFakturZ();
        $this->M_SalesOrder->ensure_faktur_z_pecah_tables();

        $mode          = strtolower(trim((string)($this->input->get('mode', true) ?: 'unpaid')));
        $bulan         = $this->input->get('bulan', true);
        if (!in_array((string)$bulan, ['10', '11'], true)) {
            $bulan = '';
        }
        $defaultMetode = trim((string)($this->input->get('metode', true) ?: 'Q Mandiri'));
        $defaultSkema  = (int)($this->input->get('skema', true) !== null && $this->input->get('skema', true) !== '' ? $this->input->get('skema', true) : 20);
        $defaultSkema  = ($defaultSkema === 40) ? 40 : (($defaultSkema === 0) ? 0 : 20);

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Pelunasan Faktur Z');

        $maxMetodeSlots = 7;
        $headers = ['no_faktur_z'];
        for ($slot = 1; $slot <= $maxMetodeSlots; $slot++) {
            $suffix = $slot === 1 ? '1' : '_' . $slot;
            $headers[] = 'tanggal_pembayaran' . $suffix;
            $headers[] = 'metode_pembayaran' . $suffix;
            $headers[] = 'jumlah_pembayaran' . $suffix;
        }
        $headers = array_merge($headers, [
            'skema_potongan',
            'customer_name',
            'jumlah_pecahan_h',
            'total_tagihan_z',
            'sisa_belum_lunas',
        ]);
        $sheet->fromArray($headers, null, 'A1');

        $hasSkemaCol = $this->db->field_exists('skema_potongan', 'tbso_faktur_z_pecah');
        $skemaSelect = $hasSkemaCol ? 'p.skema_potongan' : ($defaultSkema . ' AS skema_potongan');

        // Ambil seluruh child Faktur Pecahan H beserta nominalnya dan total Faktur Z Induk untuk deteksi akurat skema potongan
        $childRows = $this->db->select('
                p.id_pecah,
                p.parent_id_faktur,
                COALESCE(NULLIF(TRIM(p.parent_no_faktur), ""), fp.no_faktur) AS no_faktur_z,
                COALESCE(fp.tanggal_faktur, p.tanggal_faktur) AS tanggal_faktur,
                COALESCE(NULLIF(TRIM(fp.customer_name), ""), p.customer_name) AS customer_name,
                p.status_bayar,
                p.total_bayar,
                p.metode_pembayaran,
                ' . $skemaSelect . ',
                COALESCE(d.grand_total, 0) AS grand_total,
                COALESCE(fz_tot.total_faktur_z, 0) AS total_faktur_z
            ', false)
            ->from('tbso_faktur_z_pecah p')
            ->join('tbso_faktur_penjualan fp', 'fp.id_faktur = p.parent_id_faktur', 'left')
            ->join('(SELECT id_pecah, COALESCE(SUM(total_harga), 0) AS grand_total FROM tbso_faktur_z_pecah_detail GROUP BY id_pecah) d', 'd.id_pecah = p.id_pecah', 'left')
            ->join('(SELECT id_faktur, COALESCE(SUM(total_harga), 0) AS total_faktur_z FROM tbso_faktur_detail GROUP BY id_faktur) fz_tot', 'fz_tot.id_faktur = p.parent_id_faktur', 'left')
            ->where('p.status !=', 'cancelled');
        if ($bulan !== '') {
            $this->db->where('MONTH(COALESCE(fp.tanggal_faktur, p.tanggal_faktur)) =', (int)$bulan, false);
        }
        $childRows = $this->db
            ->order_by('p.no_faktur', 'ASC')
            ->order_by('p.id_pecah', 'ASC')
            ->get()->result_array();

        // Kelompokkan data berdasarkan Nomor Faktur Z Induk
        $groupedZ = [];
        foreach ($childRows as $row) {
            $noZ = trim((string)($row['no_faktur_z'] ?? ''));
            if ($noZ === '') {
                continue;
            }
            if (!isset($groupedZ[$noZ])) {
                $groupedZ[$noZ] = [
                    'no_faktur_z'       => $noZ,
                    'tanggal_faktur'    => $row['tanggal_faktur'] ?: date('Y-m-d'),
                    'customer_name'     => $row['customer_name'] ?: '-',
                    'metode_pembayaran' => $row['metode_pembayaran'] ?: $defaultMetode,
                    'skema_potongan'    => ($row['skema_potongan'] !== null && $row['skema_potongan'] !== '') ? (int)$row['skema_potongan'] : $defaultSkema,
                    'total_h'            => 0,
                    'belum_lunas_h'      => 0,
                    'total_tagihan_h'    => 0.0,
                    'total_faktur_z'     => (float)($row['total_faktur_z'] ?? 0),
                    'sisa_belum_lunas_h' => 0.0,
                ];
            } elseif ($groupedZ[$noZ]['total_faktur_z'] <= 0 && (float)($row['total_faktur_z'] ?? 0) > 0) {
                $groupedZ[$noZ]['total_faktur_z'] = (float)$row['total_faktur_z'];
            }

            $tagihanH    = (float)$row['grand_total'];
            $sudahBayarH = max(0.0, (float)($row['total_bayar'] ?? 0));
            $isLunasH    = strtolower(trim((string)($row['status_bayar'] ?? ''))) === 'lunas';
            $sisaH       = $isLunasH ? 0.0 : max(0.0, round($tagihanH - $sudahBayarH, 2));

            $groupedZ[$noZ]['total_h']++;
            $groupedZ[$noZ]['total_tagihan_h'] += $tagihanH;
            if (!$isLunasH && $sisaH > 0.01) {
                $groupedZ[$noZ]['belum_lunas_h']++;
                $groupedZ[$noZ]['sisa_belum_lunas_h'] += $sisaH;
            }
        }

        // Koreksi otomatis skema_potongan pada template berdasarkan rasio aktual total Faktur H terhadap Faktur Z Induk
        foreach ($groupedZ as $noZKey => &$zItem) {
            if ($zItem['total_faktur_z'] > 0 && $zItem['total_tagihan_h'] > 0) {
                $ratioHZ = $zItem['total_tagihan_h'] / $zItem['total_faktur_z'];
                if ($ratioHZ >= 0.98) {
                    $zItem['skema_potongan'] = 0;
                } elseif ($ratioHZ <= 0.62) {
                    $zItem['skema_potongan'] = 40;
                }
            }

            // Hitung total tagihan dan sisa belum lunas berdasarkan nominal Faktur Z Induk
            $zItem['total_tagihan_z'] = $zItem['total_faktur_z'] > 0
                ? $zItem['total_faktur_z']
                : $zItem['total_tagihan_h'];

            if ($zItem['total_faktur_z'] > 0 && $zItem['total_tagihan_h'] > 0) {
                $zItem['sisa_belum_lunas'] = $zItem['total_faktur_z'] * ($zItem['sisa_belum_lunas_h'] / $zItem['total_tagihan_h']);
            } else {
                $zItem['sisa_belum_lunas'] = $zItem['sisa_belum_lunas_h'];
            }
        }
        unset($zItem);

        $rowIdx = 2;
        $written = 0;
        foreach ($groupedZ as $z) {
            if ($mode === 'unpaid' && (int)$z['belum_lunas_h'] <= 0) {
                continue;
            }
            if ($written >= 1000) {
                break;
            }

            $infoPecahan = $z['total_h'] . ' Faktur H (' . $z['belum_lunas_h'] . ' Belum Lunas)';
            $rowValues = [$z['no_faktur_z']];
            for ($slot = 1; $slot <= $maxMetodeSlots; $slot++) {
                $rowValues[] = ''; // Isi tanggal transaksi pada setiap termin pembayaran.
                $rowValues[] = $slot === 1 ? $z['metode_pembayaran'] : '';
                $rowValues[] = ''; // Isi nominal untuk termin pembayaran ini.
            }
            $rowValues = array_merge($rowValues, [
                $z['skema_potongan'],
                $z['customer_name'],
                $infoPecahan,
                round($z['total_tagihan_z'], 2),
                round($z['sisa_belum_lunas'], 2),
            ]);
            $sheet->fromArray($rowValues, null, 'A' . $rowIdx);

            $rowIdx++;
            $written++;
        }

        $this->_applyPelunasanTemplateStyling($sheet, $rowIdx, $maxMetodeSlots);

        $spreadsheet->setActiveSheetIndex(0);
        $filename = 'template_pelunasan_faktur_z_' . date('Ymd_His') . '.xlsx';
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save('php://output');
        exit;
    }

    /**
     * Memproses Import Excel Pelunasan berdasarkan Faktur Z Induk.
     * Nominal pembayaran Faktur Z dialokasikan ke child Faktur Pecahan H yang belum lunas;
     * Jurnal Pembayaran Acak (Q) dan Jurnal Kas Masuk (A) hanya dibuat untuk Faktur H yang terlunasi.
     */
    public function import_pelunasan_faktur_z_pecah()
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }
        if (strtoupper((string)$this->input->method()) !== 'POST') {
            show_error('Metode permintaan tidak diizinkan.', 405);
            return;
        }

        $redirectTo = $this->input->post('redirect_to') ?: ($this->input->server('HTTP_REFERER') ?: 'sales_order/pecah_faktur#content-faktur-h');
        $file = $_FILES['file_pelunasan_h'] ?? null;
        if (!$file || (int)$file['error'] !== UPLOAD_ERR_OK) {
            $this->session->set_flashdata('error', 'File Excel Pelunasan Faktur Z belum dipilih atau gagal diunggah.');
            redirect($redirectTo);
            return;
        }

        $extension = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, ['xlsx', 'xls', 'csv'], true) || (int)$file['size'] > (10 * 1024 * 1024)) {
            $this->session->set_flashdata('error', 'File pelunasan harus berformat .xlsx, .xls, atau .csv dan berukuran maksimal 10 MB.');
            redirect($redirectTo);
            return;
        }

        $defaultMetode  = trim((string)($this->input->post('default_metode_pembayaran', true) ?: 'Q Mandiri'));
        $defaultSkema   = $this->input->post('default_skema_potongan', true);
        $defaultSkema   = ($defaultSkema !== null && $defaultSkema !== '') ? (int)$defaultSkema : 20;
        $defaultSkema   = ($defaultSkema === 40) ? 40 : (($defaultSkema === 0) ? 0 : 20);
        $defaultTanggal = trim((string)($this->input->post('default_tanggal_pembayaran', true) ?: ''));

        try {
            $this->_loadPhpSpreadsheetForFakturZ();

            if ($extension === 'csv') {
                $reader = new \PhpOffice\PhpSpreadsheet\Reader\Csv();
                $reader->setInputEncoding('UTF-8');
                // Deteksi pemisah CSV (koma atau titik koma) secara aman tanpa memanggil private setAutoDetect()
                $firstLine = '';
                $fpCsv = @fopen($file['tmp_name'], 'r');
                if ($fpCsv) {
                    $firstLine = (string)fgets($fpCsv);
                    fclose($fpCsv);
                }
                if (substr_count($firstLine, ';') > substr_count($firstLine, ',')) {
                    $reader->setDelimiter(';');
                } else {
                    $reader->setDelimiter(',');
                }
                $spreadsheet = $reader->load($file['tmp_name']);
                $sheet = $spreadsheet->getActiveSheet();
            } else {
                $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($file['tmp_name']);
                $reader->setReadDataOnly(true);
                $reader->setReadEmptyCells(false);

                $worksheetNames = $reader->listWorksheetNames($file['tmp_name']);
                if (in_array('Pelunasan Faktur Z', $worksheetNames, true)) {
                    $reader->setLoadSheetsOnly(['Pelunasan Faktur Z']);
                } elseif (in_array('Pelunasan Faktur H', $worksheetNames, true)) {
                    $reader->setLoadSheetsOnly(['Pelunasan Faktur H']);
                } elseif (!empty($worksheetNames)) {
                    $reader->setLoadSheetsOnly([$worksheetNames[0]]);
                }

                $spreadsheet = $reader->load($file['tmp_name']);
                $sheet = $spreadsheet->getSheetByName('Pelunasan Faktur Z')
                    ?: ($spreadsheet->getSheetByName('Pelunasan Faktur H') ?: $spreadsheet->getActiveSheet());
            }

            $rows = $sheet->toArray(null, false, false, false);
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet, $sheet, $reader);

            if (count($rows) < 2) {
                throw new \RuntimeException('File tidak memiliki baris data pelunasan Faktur Z.');
            }

            $headerAliases = $this->_buildPelunasanImportHeaderAliases(20, false);

            $headerMap = [];
            $headerRowIndex = 0;
            $maxScanRows = min(10, count($rows));

            for ($r = 0; $r < $maxScanRows; $r++) {
                $candidateRow = (array)$rows[$r];
                $tempMap = [];
                foreach ($candidateRow as $colIdx => $colVal) {
                    $cleanedHeader = $this->_normalizeImportHeader($colVal);
                    if ($cleanedHeader !== '' && isset($headerAliases[$cleanedHeader])) {
                        $canonical = $headerAliases[$cleanedHeader];
                        if (!isset($tempMap[$canonical])) {
                            $tempMap[$canonical] = $colIdx;
                        }
                    }
                }
                if (isset($tempMap['no_faktur_z'])) {
                    $headerMap = $tempMap;
                    $headerRowIndex = $r;
                    break;
                }
            }

            if (!isset($headerMap['no_faktur_z'])) {
                throw new \RuntimeException('Header kolom wajib "no_faktur_z" (No. Faktur Z Induk) tidak ditemukan pada file Excel.');
            }

            $successZCount     = 0;
            $successHCount     = 0;
            $lunasHCount       = 0;
            $partialHCount     = 0;
            $skippedCount      = 0;
            $alreadyPaidList   = [];
            $insufficientList  = [];
            $leftoverInfoList  = [];
            $partialInfoList   = [];
            $notFoundList      = [];
            $failedList        = [];
            $username          = $this->_getUsername();

            $this->load->model('M_Journal');
            $this->M_SalesOrder->ensure_faktur_z_pecah_tables();

            for ($r = $headerRowIndex + 1; $r < count($rows); $r++) {
                $row = (array)$rows[$r];
                $noFakturZ = trim((string)($row[$headerMap['no_faktur_z']] ?? ''));
                if ($noFakturZ === '') {
                    continue;
                }

                $getVal = function ($canonicalKey, $default = '') use ($headerMap, $row) {
                    if (!isset($headerMap[$canonicalKey])) return $default;
                    $idx = $headerMap[$canonicalKey];
                    $v = $row[$idx] ?? null;
                    return ($v !== null && trim((string)$v) !== '') ? trim((string)$v) : $default;
                };

                $rawTgl = $getVal('tanggal_pembayaran', '');
                $tglBayar = $rawTgl !== ''
                    ? $this->_parseImportExcelDate($rawTgl, $defaultTanggal ?: date('Y-m-d'))
                    : ($defaultTanggal ?: date('Y-m-d'));

                // Periksa seluruh termin/metode pembayaran (mendukung hingga 20 metode pembayaran per baris Faktur Z)
                $paymentSplits = $this->_extractPelunasanPaymentSplits($getVal, $defaultMetode, $tglBayar, 20);

                if (empty($paymentSplits)) {
                    $skippedCount++;
                    continue;
                }

                $skemaRaw = $getVal('skema_potongan', '');
                $hasExplicitSkema = ($skemaRaw !== '');
                if ($hasExplicitSkema) {
                    $skemaParsed = (int)$this->_parseImportNumber($skemaRaw);
                    $skemaExplicit = ($skemaParsed === 40) ? 40 : (($skemaParsed === 0) ? 0 : 20);
                } else {
                    $skemaExplicit = null;
                }

                // Cari ID Faktur Z Induk beserta total nilai asli Faktur Z di tbso_faktur_penjualan
                $parentRow = $this->db->select('fp.id_faktur, fp.no_faktur, COALESCE(SUM(fd.total_harga), 0) AS total_faktur_z', false)
                    ->from('tbso_faktur_penjualan fp')
                    ->join('tbso_faktur_detail fd', 'fd.id_faktur = fp.id_faktur', 'left')
                    ->where('fp.no_faktur', $noFakturZ)
                    ->group_by('fp.id_faktur, fp.no_faktur')
                    ->limit(1)
                    ->get()->row_array();
                $parentIdFaktur = $parentRow ? (int)$parentRow['id_faktur'] : 0;
                $totalNilaiZAsli = $parentRow ? round((float)($parentRow['total_faktur_z'] ?? 0), 2) : 0.0;

                $paidChildForThisZ = 0;
                $zFoundAnyChild    = false;
                $zHasUnpaid        = false;
                $sisaDanaTotalZ    = 0.0;

                // Deteksi otomatis skema tanpa potongan (0%) bila total nilai seluruh Faktur Pecahan H sama dengan 100% Faktur Z Induk
                // (mencegah potongan ganda 20% saat kolom skema_potongan di template/database lama masih berisi angka default 20)
                $detectedRatioSkema = null;
                $existingChildrenForSkema = $this->db->select('p.*, COALESCE(d.grand_total, 0) AS grand_total', false)
                    ->from('tbso_faktur_z_pecah p')
                    ->join('(SELECT id_pecah, COALESCE(SUM(total_harga), 0) AS grand_total FROM tbso_faktur_z_pecah_detail GROUP BY id_pecah) d', 'd.id_pecah = p.id_pecah', 'left')
                    ->group_start()
                    ->where('p.parent_no_faktur', $noFakturZ)
                    ->or_where('p.parent_id_faktur', $parentIdFaktur > 0 ? $parentIdFaktur : -1)
                    ->group_end()
                    ->where('p.status !=', 'cancelled')
                    ->get()->result_array();

                if (!empty($existingChildrenForSkema) && $totalNilaiZAsli > 0) {
                    $sumAllChildH = 0.0;
                    foreach ($existingChildrenForSkema as $chkChild) {
                        $sumAllChildH += (float)($chkChild['grand_total'] ?? 0);
                    }
                    if ($sumAllChildH > 0) {
                        $ratioAllHZ = $sumAllChildH / $totalNilaiZAsli;
                        if ($ratioAllHZ >= 0.98) {
                            // Faktur Z dipecah 100% utuh tanpa potongan -> wajib skema 0% (tidak boleh dikenai potongan 20% di atas 100%)
                            $detectedRatioSkema = 0;
                        } elseif (!$hasExplicitSkema && $ratioAllHZ <= 0.62) {
                            $detectedRatioSkema = 40;
                        }
                    }
                }

                // Pertahankan pembayaran dan jurnal sebelumnya agar impor baru melanjutkan sisa tagihan.
                // Proses setiap metode pembayaran secara berurutan supaya setiap termin ditambahkan ke saldo terdahulu.
                foreach ($paymentSplits as $splitItem) {
                    $metode         = $splitItem['metode'];
                    $jmlBayar       = $splitItem['jumlah'];
                    $tglBayarTermin = !empty($splitItem['tanggal']) ? $splitItem['tanggal'] : $tglBayar;

                    // Ambil seluruh child Faktur Pecahan H di bawah Faktur Z ini berurutan dari yang terawal
                    $this->db->select('
                        p.*,
                        COALESCE(fp.tanggal_faktur, p.tanggal_faktur) AS tanggal_faktur,
                        COALESCE(MAX(ca.kontak_person), "") AS kontak_person,
                        MAX(ca.nama_toko) AS nama_toko,
                        COALESCE(d.grand_total, 0) AS grand_total
                    ', false);
                    $this->db->from('tbso_faktur_z_pecah p');
                    $this->db->join('tbso_faktur_penjualan fp', 'fp.id_faktur = p.parent_id_faktur', 'left');
                    $this->db->join('tb_customer_acak ca', 'ca.kd_customer = p.kd_customer', 'left');
                    $this->db->join('(SELECT id_pecah, COALESCE(SUM(total_harga), 0) AS grand_total FROM tbso_faktur_z_pecah_detail GROUP BY id_pecah) d', 'd.id_pecah = p.id_pecah', 'left');
                    $this->db->group_start();
                    $this->db->where('p.parent_no_faktur', $noFakturZ);
                    if ($parentIdFaktur > 0) {
                        $this->db->or_where('p.parent_id_faktur', $parentIdFaktur);
                    }
                    $this->db->group_end();
                    $this->db->where('p.status !=', 'cancelled');
                    $this->db->group_by('p.id_pecah');
                    $this->db->order_by('p.no_faktur', 'ASC');
                    $this->db->order_by('p.id_pecah', 'ASC');
                    $childFakturs = $this->db->get()->result_array();

                    if (empty($childFakturs)) {
                        continue;
                    }
                    $zFoundAnyChild = true;

                    // Saring child Faktur H yang belum lunas (termasuk status 'sebagian' yang masih punya sisa tagihan)
                    $unpaidChildren = [];
                    foreach ($childFakturs as $child) {
                        $tagihanH     = round((float)$child['grand_total'], 2);
                        $sudahBayarH  = round((float)($child['total_bayar'] ?? 0), 2);
                        $sisaTagihanH = max(0.0, round($tagihanH - $sudahBayarH, 2));
                        $statusChild  = strtolower(trim((string)($child['status_bayar'] ?? '')));
                        if ($statusChild !== 'lunas' && $sisaTagihanH > 0.01) {
                            $child['_tagihan_h']      = $tagihanH;
                            $child['_sudah_bayar_h']  = $sudahBayarH;
                            $child['_sisa_tagihan_h'] = $sisaTagihanH;
                            $unpaidChildren[]         = $child;
                        }
                    }

                    if (empty($unpaidChildren)) {
                        $sisaDanaTotalZ += round($jmlBayar, 2);
                        continue;
                    }
                    $zHasUnpaid = true;

                    // Alokasikan dana pembayaran Faktur Z (nominal bruto) ke masing-masing child Faktur H secara berurutan (FIFO berdasarkan no_faktur ASC)
                    $sisaDanaBruto = round($jmlBayar, 2);

                    foreach ($unpaidChildren as $child) {
                        if ($sisaDanaBruto <= 0.01) {
                            break;
                        }

                        $tagihanH     = (float)$child['_tagihan_h'];
                        $sudahBayarH  = (float)$child['_sudah_bayar_h'];
                        $sisaTagihanH = (float)$child['_sisa_tagihan_h'];
                        if ($tagihanH <= 0 || $sisaTagihanH <= 0.01) {
                            continue;
                        }

                        // Gunakan deteksi rasio aktual 100% (tanpa potongan), atau skema eksplisit Excel, atau skema bawaan Faktur H
                        $childSkemaDb = (isset($child['skema_potongan']) && $child['skema_potongan'] !== null && $child['skema_potongan'] !== '')
                            ? (int)$child['skema_potongan']
                            : $defaultSkema;
                        if ($detectedRatioSkema === 0 || $childSkemaDb === 0) {
                            $skemaChild = 0;
                        } elseif ($hasExplicitSkema) {
                            $skemaChild = $skemaExplicit;
                        } elseif ($detectedRatioSkema !== null) {
                            $skemaChild = $detectedRatioSkema;
                        } else {
                            $skemaChild = ($childSkemaDb === 40) ? 40 : 20;
                        }
                        $pembagiChild = ($skemaChild === 40) ? 0.6 : (($skemaChild === 20) ? 0.8 : 1.0);

                        // Konversi sisa tagihan Faktur H (netto) ke ekuivalen Faktur Z (bruto) karena nominal input Excel adalah pembayaran Faktur Z
                        $sisaTagihanBruto = ($pembagiChild > 0 && $pembagiChild < 1.0)
                            ? round($sisaTagihanH / $pembagiChild, 2)
                            : $sisaTagihanH;

                        if ($sisaDanaBruto >= ($sisaTagihanBruto - 0.01)) {
                            $brutoChild = min($sisaDanaBruto, $sisaTagihanBruto);
                            $bayarChild = $sisaTagihanH;
                        } else {
                            $brutoChild = $sisaDanaBruto;
                            $bayarChild = ($pembagiChild > 0 && $pembagiChild < 1.0)
                                ? round($brutoChild * $pembagiChild, 2)
                                : $brutoChild;
                            $bayarChild = min($bayarChild, $sisaTagihanH);
                        }
                        $brutoChild = round($brutoChild, 2);
                        $bayarChild = round($bayarChild, 2);
                        if ($brutoChild <= 0.01 || $bayarChild <= 0.01) {
                            break;
                        }
                        $potChild = max(0, round($brutoChild - $bayarChild, 2));

                        $totalBayarBaru  = round($sudahBayarH + $bayarChild, 2);
                        $sisaTagihanBaru = max(0.0, round($tagihanH - $totalBayarBaru, 2));
                        if ($sisaTagihanBaru <= 0.01) {
                            $totalBayarBaru  = $tagihanH;
                            $sisaTagihanBaru = 0.0;
                            $statusBayarBaru = 'lunas';
                        } else {
                            $statusBayarBaru = 'sebagian';
                        }

                        $prevBruto = round((float)($child['nominal_bruto'] ?? 0), 2);
                        $prevPot   = round((float)($child['nominal_potongan'] ?? 0), 2);

                        $paymentData = [
                            'tanggal_pembayaran' => $tglBayarTermin,
                            'metode_pembayaran'  => $metode,
                            'jumlah_bayar'       => $bayarChild,
                            'skema_potongan'     => $skemaChild,
                            'nominal_bruto'      => $brutoChild,
                            'nominal_potongan'   => $potChild,
                            'parent_no_faktur'   => $child['parent_no_faktur'] ?: $noFakturZ,
                            'keterangan'         => ($statusBayarBaru === 'lunas' ? 'Pelunasan ' : 'Pembayaran Sebagian ') . $child['no_faktur'],
                        ];

                        $this->db->trans_start();

                        // Jangan hapus jurnal pembayaran sebelumnya bila ini cicilan lanjutan; hanya bersihkan bila belum ada riwayat bayar
                        if ($sudahBayarH <= 0.01) {
                            if (!empty($child['id_jurnal_q'])) {
                                $this->M_Journal->delete_journal((int)$child['id_jurnal_q']);
                            }
                            if (!empty($child['id_jurnal_a'])) {
                                $this->M_Journal->delete_journal((int)$child['id_jurnal_a']);
                            }
                        }

                        $jurnalRes = $this->M_Journal->post_jurnal_pelunasan_faktur_z_pecah($child, $paymentData);

                        $mergedMetode = ($sudahBayarH > 0.01)
                            ? $this->_mergePaymentLabels($child['metode_pembayaran'] ?? '', $metode, ' + ', 100)
                            : $metode;

                        $updateData = [
                            'status_bayar'      => $statusBayarBaru,
                            'total_bayar'       => $totalBayarBaru,
                            'sisa_tagihan'      => $sisaTagihanBaru,
                            'tanggal_bayar'     => $tglBayarTermin,
                            'metode_pembayaran' => $mergedMetode,
                            'skema_potongan'    => $skemaChild,
                            'nominal_bruto'     => round($prevBruto + $brutoChild, 2),
                            'nominal_potongan'  => round($prevPot + $potChild, 2),
                            'id_jurnal_q'       => $jurnalRes['id_jurnal_q'],
                            'nomor_jurnal_q'    => $jurnalRes['nomor_jurnal_q'],
                            'id_jurnal_a'       => $jurnalRes['id_jurnal_a'],
                            'nomor_jurnal_a'    => $jurnalRes['nomor_jurnal_a'],
                            'update_by'         => $username,
                            'update_at'         => date('Y-m-d H:i:s'),
                        ];
                        $this->db->where('id_pecah', (int)$child['id_pecah'])->update('tbso_faktur_z_pecah', $updateData);

                        $this->db->trans_complete();

                        if ($this->db->trans_status() === false) {
                            $failedList[] = $child['no_faktur'] . ' (' . $noFakturZ . ')';
                        } else {
                            $paidChildForThisZ++;
                            $successHCount++;
                            if ($statusBayarBaru === 'lunas') {
                                $lunasHCount++;
                            } else {
                                $partialHCount++;
                                $partialInfoList[] = "{$child['no_faktur']} (bayar Rp " . number_format($bayarChild, 0, ',', '.') . ", sisa Rp " . number_format($sisaTagihanBaru, 0, ',', '.') . ")";
                            }
                            $sisaDanaBruto = max(0, round($sisaDanaBruto - $brutoChild, 2));
                        }
                    }

                    if ($sisaDanaBruto > 0.01) {
                        $sisaDanaTotalZ += $sisaDanaBruto;
                    }
                }

                if (!$zFoundAnyChild) {
                    $notFoundList[] = $noFakturZ;
                } elseif (!$zHasUnpaid && $paidChildForThisZ === 0) {
                    $alreadyPaidList[] = $noFakturZ;
                } elseif ($paidChildForThisZ > 0) {
                    $successZCount++;
                    if ($sisaDanaTotalZ > 0.01) {
                        $leftoverInfoList[] = "{$noFakturZ} ({$paidChildForThisZ} termin/Faktur H terbayar, kelebihan dana Rp " . number_format($sisaDanaTotalZ, 0, ',', '.') . " setelah seluruh Faktur H lunas)";
                    }
                }
            }

            if ($successHCount === 0 && empty($notFoundList) && empty($failedList) && empty($insufficientList) && empty($alreadyPaidList)) {
                if ($skippedCount > 0) {
                    $this->session->set_flashdata('info', "Tidak ada faktur yang dilunasi. Sebanyak {$skippedCount} baris Faktur Z dilewati karena kolom jumlah pembayaran dikosongkan (belum dibayar).");
                    redirect($redirectTo);
                    return;
                }
                throw new \RuntimeException('Tidak ada baris data nomor Faktur Z yang valid pada file Excel.');
            }

            if ($successHCount > 0) {
                $msg = "Import Pelunasan berdasarkan Faktur Z berhasil! Sebanyak <strong>{$successZCount} Faktur Z</strong>.";
                if (!empty($failedList)) {
                    $msg .= "<br><span class='text-danger'><i class='fas fa-times-circle'></i> Faktur gagal diproses: " . implode(', ', $failedList) . "</span>";
                }
                $this->session->set_flashdata('success', $msg);
            } else {
                $detailReasons = [];
                if (!empty($insufficientList)) {
                    $detailReasons[] = 'Nominal pembayaran belum cukup untuk melunasi 1 Faktur H pun: ' . implode('; ', array_slice($insufficientList, 0, 5));
                }
                if (!empty($alreadyPaidList)) {
                    $detailReasons[] = 'Seluruh Faktur Pecahan H pada Faktur Z tersebut sudah berstatus lunas (' . implode(', ', array_slice($alreadyPaidList, 0, 5)) . ')';
                }
                if (!empty($notFoundList)) {
                    $detailReasons[] = 'Faktur Z tidak ditemukan / belum memiliki pecahan H: ' . implode(', ', array_slice($notFoundList, 0, 8));
                }
                $reasonText = !empty($detailReasons) ? implode(' | ', $detailReasons) : 'Tidak ditemukan Faktur Z yang cocok atau terjadi kegagalan database.';
                $this->session->set_flashdata('error', 'Belum ada Faktur H yang dilunasi. ' . $reasonText);
            }

        } catch (\Throwable $e) {
            $this->session->set_flashdata('error', 'Gagal mengimpor pelunasan Faktur Z: ' . $e->getMessage());
        }

        redirect($redirectTo);
    }

    /**
     * Melunasi 1 Faktur Pecahan H (Sistem) secara manual beserta pembuatan Jurnal Acak Q dan Jurnal A.
     */
    public function lunasi_faktur_z_pecah()
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        $id_pecah            = (int)$this->input->post('id_pecah');
        $tanggal_pembayaran  = trim((string)($this->input->post('tanggal_pembayaran', true) ?: date('Y-m-d')));
        $jumlah_bayar        = $this->_parseImportNumber($this->input->post('jumlah_bayar', true));
        $metode_pembayaran   = trim((string)($this->input->post('metode_pembayaran', true) ?: 'Q Mandiri'));
        $jumlah_bayar_2      = $this->_parseImportNumber($this->input->post('jumlah_bayar_2', true));
        $metode_pembayaran_2 = trim((string)($this->input->post('metode_pembayaran_2', true) ?: ''));
        $skema_potongan      = (int)($this->input->post('skema_potongan', true) !== null && $this->input->post('skema_potongan', true) !== '' ? $this->input->post('skema_potongan', true) : 20);
        $skema_potongan      = ($skema_potongan === 40) ? 40 : (($skema_potongan === 0) ? 0 : 20);
        $parent_no_faktur    = trim((string)$this->input->post('parent_no_faktur', true));
        $keterangan          = trim((string)$this->input->post('keterangan', true));
        $redirectTo          = $this->input->post('redirect_to') ?: 'sales_order/pecah_faktur#content-faktur-h';

        // Ambil data faktur pecahan H
        $faktur = $this->db->select('
            p.*,
            COALESCE(fp.tanggal_faktur, p.tanggal_faktur) AS tanggal_faktur,
            COALESCE(MAX(ca.kontak_person), "") AS kontak_person,
            MAX(ca.nama_toko) AS nama_toko,
            COALESCE(SUM(pd.total_harga), 0) AS grand_total
        ')
        ->from('tbso_faktur_z_pecah p')
        ->join('tbso_faktur_penjualan fp', 'fp.id_faktur = p.parent_id_faktur', 'left')
        ->join('tb_customer_acak ca', 'ca.kd_customer = p.kd_customer', 'left')
        ->join('tbso_faktur_z_pecah_detail pd', 'pd.id_pecah = p.id_pecah', 'left')
        ->where('p.id_pecah', $id_pecah)
        ->group_by('p.id_pecah')
        ->get()->row_array();

        if (!$faktur) {
            $this->session->set_flashdata('error', 'Faktur Pecahan H tidak ditemukan.');
            redirect($redirectTo);
            return;
        }

        $grand_total = round((float)$faktur['grand_total'], 2);
        $sudah_bayar = round((float)($faktur['total_bayar'] ?? 0), 2);
        $sisa_awal   = max(0.0, round($grand_total - $sudah_bayar, 2));

        // Pastikan faktur yang dipecah tanpa potongan (skema 0 atau rasio 100% terhadap Faktur Z Induk) tetap memakai skema 0%
        $parentIdChk = (int)($faktur['parent_id_faktur'] ?? 0);
        if ((int)($faktur['skema_potongan'] ?? 20) === 0) {
            $skema_potongan = 0;
        } elseif ($parentIdChk > 0) {
            $totZChk = (float)($this->db->select('COALESCE(SUM(total_harga), 0) AS tot', false)->where('id_faktur', $parentIdChk)->get('tbso_faktur_detail')->row()->tot ?? 0);
            $totHChk = (float)($this->db->select('COALESCE(SUM(pd.total_harga), 0) AS tot', false)
                ->from('tbso_faktur_z_pecah p')
                ->join('tbso_faktur_z_pecah_detail pd', 'pd.id_pecah = p.id_pecah', 'inner')
                ->where('p.parent_id_faktur', $parentIdChk)
                ->where('p.status !=', 'cancelled')
                ->get()->row()->tot ?? 0);
            if ($totZChk > 0 && $totHChk > 0 && ($totHChk / $totZChk) >= 0.98) {
                $skema_potongan = 0;
            }
        }

        if ($jumlah_bayar <= 0 && $jumlah_bayar_2 <= 0) {
            $jumlah_bayar = ($sisa_awal > 0.01) ? $sisa_awal : $grand_total;
        }

        $splits = [];
        if ($jumlah_bayar > 0) {
            $splits[] = ['metode' => $metode_pembayaran, 'jumlah' => $jumlah_bayar];
        }
        if ($jumlah_bayar_2 > 0) {
            $splits[] = ['metode' => ($metode_pembayaran_2 !== '' ? $metode_pembayaran_2 : $metode_pembayaran), 'jumlah' => $jumlah_bayar_2];
        }

        if (empty($splits)) {
            $this->session->set_flashdata('error', 'Nominal pelunasan untuk Faktur ' . $faktur['no_faktur'] . ' harus lebih dari 0.');
            redirect($redirectTo);
            return;
        }

        $pembagi = ($skema_potongan === 40) ? 0.6 : (($skema_potongan === 20) ? 0.8 : 1.0);
        $this->load->model('M_Journal');
        $this->db->trans_start();

        // Hanya hapus jurnal bila belum ada riwayat pembayaran sebelumnya; bila cicilan lanjutan pertahankan jurnal termin lama
        if ($sudah_bayar <= 0.01) {
            if (!empty($faktur['id_jurnal_q'])) {
                $this->M_Journal->delete_journal((int)$faktur['id_jurnal_q']);
            }
            if (!empty($faktur['id_jurnal_a'])) {
                $this->M_Journal->delete_journal((int)$faktur['id_jurnal_a']);
            }
        }

        $runningBayar     = $sudah_bayar;
        $runningBruto     = round((float)($faktur['nominal_bruto'] ?? 0), 2);
        $runningPot       = round((float)($faktur['nominal_potongan'] ?? 0), 2);
        $runningMetode    = ($sudah_bayar > 0.01) ? (string)($faktur['metode_pembayaran'] ?? '') : '';
        $jurnalQList      = [];
        $jurnalAList      = [];
        $lastJurnalRes    = ['id_jurnal_q' => null, 'nomor_jurnal_q' => null, 'id_jurnal_a' => null, 'nomor_jurnal_a' => null];
        $status_baru      = 'belum_lunas';
        $sisa_baru        = max(0.0, round($grand_total - $runningBayar, 2));
        $total_dibayar_ok = 0.0;

        foreach ($splits as $sp) {
            $sisa_saat_ini = max(0.0, round($grand_total - $runningBayar, 2));
            $nominal_sp    = round((float)$sp['jumlah'], 2);
            if ($sisa_saat_ini > 0.01 && $nominal_sp > $sisa_saat_ini) {
                $nominal_sp = $sisa_saat_ini;
            }
            if ($nominal_sp <= 0.01) {
                continue;
            }

            $bruto_sp         = round($nominal_sp / $pembagi, 2);
            $pot_sp           = max(0, round($bruto_sp - $nominal_sp, 2));
            $runningBayar     = round($runningBayar + $nominal_sp, 2);
            $runningBruto     = round($runningBruto + $bruto_sp, 2);
            $runningPot       = round($runningPot + $pot_sp, 2);
            $total_dibayar_ok = round($total_dibayar_ok + $nominal_sp, 2);

            $sisa_baru = max(0.0, round($grand_total - $runningBayar, 2));
            if ($sisa_baru <= 0.01) {
                $runningBayar = $grand_total;
                $sisa_baru    = 0.0;
                $status_baru  = 'lunas';
            } else {
                $status_baru  = 'sebagian';
            }

            $paymentData = [
                'tanggal_pembayaran' => $tanggal_pembayaran,
                'metode_pembayaran'  => $sp['metode'],
                'jumlah_bayar'       => $nominal_sp,
                'skema_potongan'     => $skema_potongan,
                'nominal_bruto'      => $bruto_sp,
                'nominal_potongan'   => $pot_sp,
                'parent_no_faktur'   => $parent_no_faktur ?: ($faktur['parent_no_faktur'] ?: ''),
                'keterangan'         => $keterangan ?: (($status_baru === 'lunas' ? 'Pelunasan ' : 'Pembayaran Sebagian ') . 'Faktur Pecahan ' . $faktur['no_faktur']),
            ];

            $lastJurnalRes = $this->M_Journal->post_jurnal_pelunasan_faktur_z_pecah($faktur, $paymentData);
            if (!empty($lastJurnalRes['nomor_jurnal_q'])) {
                $jurnalQList[] = $lastJurnalRes['nomor_jurnal_q'];
            }
            if (!empty($lastJurnalRes['nomor_jurnal_a'])) {
                $jurnalAList[] = $lastJurnalRes['nomor_jurnal_a'];
            }
            $runningMetode = $this->_mergePaymentLabels($runningMetode, $sp['metode'], ' + ', 100);
        }

        $updateData = [
            'status_bayar'      => $status_baru,
            'total_bayar'       => $runningBayar,
            'sisa_tagihan'      => $sisa_baru,
            'tanggal_bayar'     => $tanggal_pembayaran,
            'metode_pembayaran' => $runningMetode ?: $metode_pembayaran,
            'skema_potongan'    => $skema_potongan,
            'nominal_bruto'     => $runningBruto,
            'nominal_potongan'  => $runningPot,
            'id_jurnal_q'       => $lastJurnalRes['id_jurnal_q'],
            'nomor_jurnal_q'    => $lastJurnalRes['nomor_jurnal_q'],
            'id_jurnal_a'       => $lastJurnalRes['id_jurnal_a'],
            'nomor_jurnal_a'    => $lastJurnalRes['nomor_jurnal_a'],
            'update_by'         => $this->_getUsername(),
            'update_at'         => date('Y-m-d H:i:s'),
        ];
        if (!empty($parent_no_faktur)) {
            $updateData['parent_no_faktur'] = $parent_no_faktur;
        }

        $this->db->where('id_pecah', $id_pecah)->update('tbso_faktur_z_pecah', $updateData);

        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            $this->session->set_flashdata('error', 'Gagal melunasi Faktur Pecahan ' . $faktur['no_faktur']);
        } else {
            $jurnalInfo = "Jurnal Q: <strong>" . (!empty($jurnalQList) ? implode(', ', $jurnalQList) : '-') . "</strong>";
            if (!empty($jurnalAList)) {
                $jurnalInfo .= " | Jurnal A: <strong>" . implode(', ', $jurnalAList) . "</strong>";
            }
            if ($status_baru === 'lunas') {
                $this->session->set_flashdata('success', "Faktur Pecahan <strong>{$faktur['no_faktur']}</strong> berhasil dilunasi. ({$jurnalInfo})");
            } else {
                $this->session->set_flashdata('success', "Faktur Pecahan <strong>{$faktur['no_faktur']}</strong> berhasil dibayar sebagian sebesar <strong>Rp " . number_format($total_dibayar_ok, 0, ',', '.') . "</strong> (sisa tagihan Rp " . number_format($sisa_baru, 0, ',', '.') . "). ({$jurnalInfo})");
            }
        }

        redirect($redirectTo);
    }

    /**
     * Melunasi banyak Faktur Pecahan H (Sistem) sekaligus (Batch Pelunasan via Checkbox).
     */
    public function lunasi_faktur_z_pecah_batch()
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        $rawIds = $this->input->post('ids');
        $ids = [];
        if (is_array($rawIds)) {
            $ids = array_filter(array_map('intval', $rawIds));
        } elseif (is_string($rawIds) && trim($rawIds) !== '') {
            $ids = array_filter(array_map('intval', explode(',', trim($rawIds))));
        }
        $redirectTo = $this->input->post('redirect_to') ?: 'sales_order/pecah_faktur#content-faktur-h';

        if (empty($ids)) {
            $this->session->set_flashdata('error', 'Tidak ada Faktur Pecahan H yang dipilih untuk dilunasi.');
            redirect($redirectTo);
            return;
        }

        $tanggal_pembayaran = trim((string)($this->input->post('tanggal_pembayaran', true) ?: ''));
        $metode_pembayaran  = trim((string)($this->input->post('metode_pembayaran', true) ?: 'Q Mandiri'));
        $raw_skema_batch    = $this->input->post('skema_potongan', true);
        $useAutoSkema       = ($raw_skema_batch === null || $raw_skema_batch === '' || $raw_skema_batch === 'auto');
        $skema_potongan     = $useAutoSkema ? null : (((int)$raw_skema_batch === 40) ? 40 : (((int)$raw_skema_batch === 0) ? 0 : 20));
        $keterangan         = trim((string)$this->input->post('keterangan', true));
        $username           = $this->_getUsername();

        $this->load->model('M_Journal');
        $successCount = 0;

        foreach ($ids as $idPecah) {
            $faktur = $this->db->select('
                p.*,
                COALESCE(fp.tanggal_faktur, p.tanggal_faktur) AS tanggal_faktur,
                COALESCE(MAX(ca.kontak_person), "") AS kontak_person,
                MAX(ca.nama_toko) AS nama_toko,
                COALESCE(SUM(pd.total_harga), 0) AS grand_total
            ')
            ->from('tbso_faktur_z_pecah p')
            ->join('tbso_faktur_penjualan fp', 'fp.id_faktur = p.parent_id_faktur', 'left')
            ->join('tb_customer_acak ca', 'ca.kd_customer = p.kd_customer', 'left')
            ->join('tbso_faktur_z_pecah_detail pd', 'pd.id_pecah = p.id_pecah', 'left')
            ->where('p.id_pecah', (int)$idPecah)
            ->group_by('p.id_pecah')
            ->get()->row_array();

            if (!$faktur) continue;

            $grandTotal = round((float)$faktur['grand_total'], 2);
            $sudahBayar = round((float)($faktur['total_bayar'] ?? 0), 2);
            $jmlBayar   = max(0.0, round($grandTotal - $sudahBayar, 2));
            if ($jmlBayar <= 0.01) continue;

            $fakturSkemaDb = (isset($faktur['skema_potongan']) && $faktur['skema_potongan'] !== null && $faktur['skema_potongan'] !== '')
                ? (int)$faktur['skema_potongan']
                : 20;
            $skemaFaktur = $useAutoSkema ? (($fakturSkemaDb === 40) ? 40 : (($fakturSkemaDb === 0) ? 0 : 20)) : $skema_potongan;
            $parentIdChkB = (int)($faktur['parent_id_faktur'] ?? 0);
            if ($fakturSkemaDb === 0) {
                $skemaFaktur = 0;
            } elseif ($parentIdChkB > 0) {
                $totZChkB = (float)($this->db->select('COALESCE(SUM(total_harga), 0) AS tot', false)->where('id_faktur', $parentIdChkB)->get('tbso_faktur_detail')->row()->tot ?? 0);
                $totHChkB = (float)($this->db->select('COALESCE(SUM(pd.total_harga), 0) AS tot', false)
                    ->from('tbso_faktur_z_pecah p')
                    ->join('tbso_faktur_z_pecah_detail pd', 'pd.id_pecah = p.id_pecah', 'inner')
                    ->where('p.parent_id_faktur', $parentIdChkB)
                    ->where('p.status !=', 'cancelled')
                    ->get()->row()->tot ?? 0);
                if ($totZChkB > 0 && $totHChkB > 0 && ($totHChkB / $totZChkB) >= 0.98) {
                    $skemaFaktur = 0;
                }
            }
            $pembagi     = ($skemaFaktur === 40) ? 0.6 : (($skemaFaktur === 20) ? 0.8 : 1.0);

            $tgl = $tanggal_pembayaran !== '' ? $tanggal_pembayaran : (!empty($faktur['tanggal_faktur']) ? $faktur['tanggal_faktur'] : date('Y-m-d'));
            $bruto = ($pembagi > 0 && $pembagi < 1.0) ? round($jmlBayar / $pembagi, 2) : $jmlBayar;
            $pot   = max(0, round($bruto - $jmlBayar, 2));

            $prevBruto = round((float)($faktur['nominal_bruto'] ?? 0), 2);
            $prevPot   = round((float)($faktur['nominal_potongan'] ?? 0), 2);

            $paymentData = [
                'tanggal_pembayaran' => $tgl,
                'metode_pembayaran'  => $metode_pembayaran,
                'jumlah_bayar'       => $jmlBayar,
                'skema_potongan'     => $skemaFaktur,
                'nominal_bruto'      => $bruto,
                'nominal_potongan'   => $pot,
                'parent_no_faktur'   => $faktur['parent_no_faktur'] ?: '',
                'keterangan'         => $keterangan ?: ('Pelunasan Faktur Pecahan ' . $faktur['no_faktur']),
            ];

            $this->db->trans_start();

            if ($sudahBayar <= 0.01) {
                if (!empty($faktur['id_jurnal_q'])) {
                    $this->M_Journal->delete_journal((int)$faktur['id_jurnal_q']);
                }
                if (!empty($faktur['id_jurnal_a'])) {
                    $this->M_Journal->delete_journal((int)$faktur['id_jurnal_a']);
                }
            }

            $jurnalRes = $this->M_Journal->post_jurnal_pelunasan_faktur_z_pecah($faktur, $paymentData);

            $updateData = [
                'status_bayar'      => 'lunas',
                'total_bayar'       => $grandTotal,
                'sisa_tagihan'      => 0,
                'tanggal_bayar'     => $tgl,
                'metode_pembayaran' => $metode_pembayaran,
                'skema_potongan'    => $skemaFaktur,
                'nominal_bruto'     => round($prevBruto + $bruto, 2),
                'nominal_potongan'  => round($prevPot + $pot, 2),
                'id_jurnal_q'       => $jurnalRes['id_jurnal_q'],
                'nomor_jurnal_q'    => $jurnalRes['nomor_jurnal_q'],
                'id_jurnal_a'       => $jurnalRes['id_jurnal_a'],
                'nomor_jurnal_a'    => $jurnalRes['nomor_jurnal_a'],
                'update_by'         => $username,
                'update_at'         => date('Y-m-d H:i:s'),
            ];
            $this->db->where('id_pecah', (int)$faktur['id_pecah'])->update('tbso_faktur_z_pecah', $updateData);

            $this->db->trans_complete();

            if ($this->db->trans_status() !== false) {
                $successCount++;
            }
        }

        if ($successCount > 0) {
            $this->session->set_flashdata('success', "Berhasil melunasi <strong>{$successCount} Faktur Pecahan H</strong> sekaligus beserta pembuatan <strong>Jurnal Pembayaran Acak (Q)</strong> dan <strong>Jurnal Kas Masuk (A)</strong>.");
        } else {
            $this->session->set_flashdata('error', 'Gagal memproses pelunasan batch Faktur Pecahan H.');
        }

        redirect($redirectTo);
    }

    /**
     * Membatalkan (Unpost) Pelunasan Faktur Pecahan H (Sistem) dan menghapus Jurnal Q & A terkait.
     */
    public function unpost_pelunasan_faktur_z_pecah($id_pecah)
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        $redirectTo = $this->input->server('HTTP_REFERER') ?: 'sales_order/pecah_faktur#content-faktur-h';
        $faktur = $this->db->get_where('tbso_faktur_z_pecah', ['id_pecah' => (int)$id_pecah])->row_array();
        if (!$faktur) {
            $this->session->set_flashdata('error', 'Faktur Pecahan H tidak ditemukan.');
            redirect($redirectTo);
            return;
        }

        $grandTotal = (float)($this->db->query(
            'SELECT COALESCE(SUM(`total_harga`), 0) AS `total` FROM `tbso_faktur_z_pecah_detail` WHERE `id_pecah` = ?',
            [(int)$id_pecah]
        )->row()->total ?? 0);

        $this->load->model('M_Journal');
        $this->db->trans_start();

        $this->_deleteJurnalPelunasanFakturHPecah($faktur);

        $this->db->where('id_pecah', (int)$id_pecah)->update('tbso_faktur_z_pecah', [
            'status_bayar'      => 'belum_lunas',
            'total_bayar'       => 0,
            'sisa_tagihan'      => $grandTotal,
            'tanggal_bayar'     => null,
            'metode_pembayaran' => null,
            'nominal_bruto'     => 0,
            'nominal_potongan'  => 0,
            'id_jurnal_q'       => null,
            'nomor_jurnal_q'    => null,
            'id_jurnal_a'       => null,
            'nomor_jurnal_a'    => null,
            'update_by'         => $this->_getUsername(),
            'update_at'         => date('Y-m-d H:i:s'),
        ]);

        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            $this->session->set_flashdata('error', 'Gagal membatalkan pelunasan Faktur Pecahan ' . $faktur['no_faktur']);
        } else {
            $this->session->set_flashdata('success', 'Pelunasan Faktur Pecahan <strong>' . $faktur['no_faktur'] . '</strong> berhasil dibatalkan (Unpost). Jurnal pelunasan terkait telah dihapus.');
        }

        redirect($redirectTo);
    }

    /**
     * Membatalkan (Unpost) Pelunasan Beberapa Faktur Pecahan H Sekaligus (Batch).
     */
    public function unpost_pelunasan_faktur_z_pecah_batch()
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        $redirectTo = $this->input->post('redirect_to') ?: ($this->input->server('HTTP_REFERER') ?: 'sales_order/pecah_faktur#content-faktur-h');
        $rawIds = $this->input->post('ids');
        $ids = [];
        if (is_array($rawIds)) {
            $ids = array_filter(array_map('intval', $rawIds));
        } elseif (is_string($rawIds) && trim($rawIds) !== '') {
            $ids = array_filter(array_map('intval', explode(',', trim($rawIds))));
        }

        if (empty($ids)) {
            $this->session->set_flashdata('error', 'Pilih minimal satu Faktur Pecahan H untuk dibatalkan pelunasannya.');
            redirect($redirectTo);
            return;
        }

        $fakturs = $this->db->where_in('id_pecah', $ids)->get('tbso_faktur_z_pecah')->result_array();
        if (empty($fakturs)) {
            $this->session->set_flashdata('error', 'Data Faktur Pecahan H tidak ditemukan.');
            redirect($redirectTo);
            return;
        }

        $this->load->model('M_Journal');
        $success = 0;
        $username = $this->_getUsername();

        foreach ($fakturs as $f) {
            $grandTotal = (float)($this->db->query(
                'SELECT COALESCE(SUM(`total_harga`), 0) AS `total` FROM `tbso_faktur_z_pecah_detail` WHERE `id_pecah` = ?',
                [(int)$f['id_pecah']]
            )->row()->total ?? 0);

            $this->db->trans_start();

            $this->_deleteJurnalPelunasanFakturHPecah($f);

            $this->db->where('id_pecah', (int)$f['id_pecah'])->update('tbso_faktur_z_pecah', [
                'status_bayar'      => 'belum_lunas',
                'total_bayar'       => 0,
                'sisa_tagihan'      => $grandTotal,
                'tanggal_bayar'     => null,
                'metode_pembayaran' => null,
                'nominal_bruto'     => 0,
                'nominal_potongan'  => 0,
                'id_jurnal_q'       => null,
                'nomor_jurnal_q'    => null,
                'id_jurnal_a'       => null,
                'nomor_jurnal_a'    => null,
                'update_by'         => $username,
                'update_at'         => date('Y-m-d H:i:s'),
            ]);

            $this->db->trans_complete();
            if ($this->db->trans_status() !== false) {
                $success++;
            }
        }

        $this->session->set_flashdata('success', "Sebanyak <strong>{$success} Faktur Pecahan H</strong> berhasil dibatalkan pelunasannya (Unpost).");
        redirect($redirectTo);
    }

    /**
     * Menghapus seluruh jurnal pelunasan/cicilan (Jurnal Q & A) yang terhubung ke satu Faktur Pecahan H.
     */
    private function _deleteJurnalPelunasanFakturHPecah(array $faktur)
    {
        $idPecah = (int)($faktur['id_pecah'] ?? 0);
        $noFakturH = trim((string)($faktur['no_faktur'] ?? ''));
        $jurnalIds = [];

        if (!empty($faktur['id_jurnal_q'])) {
            $jurnalIds[] = (int)$faktur['id_jurnal_q'];
        }
        if (!empty($faktur['id_jurnal_a'])) {
            $jurnalIds[] = (int)$faktur['id_jurnal_a'];
        }

        if ($idPecah > 0) {
            $rows = $this->db->select('id_jurnal')
                ->from('tbkeu_jurnal')
                ->where('source_module', 'KEUANGAN')
                ->where('source_type', 'PEMBAYARAN_FAKTUR_PECAH')
                ->where('source_id', (string)$idPecah)
                ->get()->result_array();
            foreach ($rows as $row) {
                $jurnalIds[] = (int)$row['id_jurnal'];
            }
        }

        if ($noFakturH !== '') {
            $rowsByNo = $this->db->select('id_jurnal')
                ->from('tbkeu_jurnal')
                ->where('source_module', 'KEUANGAN')
                ->where_in('source_type', ['PEMBAYARAN_FAKTUR_PECAH', 'PEMBAYARAN_FAKTUR'])
                ->where('source_no', $noFakturH)
                ->get()->result_array();
            foreach ($rowsByNo as $rowNo) {
                $jurnalIds[] = (int)$rowNo['id_jurnal'];
            }
        }

        $jurnalIds = array_values(array_unique(array_filter($jurnalIds)));
        foreach ($jurnalIds as $jid) {
            $this->M_Journal->delete_journal($jid);
        }
    }

    /**
     * Mengambil data rincian ayat jurnal pelunasan (Jurnal Q & Jurnal A) Faktur Pecahan H dalam format JSON untuk modal pop-up.
     */
    public function jurnal_pelunasan_faktur_z_pecah_json($id_pecah)
    {
        $this->output->set_content_type('application/json');

        if (!$this->session->userdata('logged_in')) {
            echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
            return;
        }

        try {
            $faktur = $this->db->select('p.*, ca.kontak_person, ca.nama_toko')
                ->from('tbso_faktur_z_pecah p')
                ->join('tb_customer_acak ca', 'ca.kd_customer = p.kd_customer', 'left')
                ->where('p.id_pecah', (int)$id_pecah)
                ->get()->row_array();

            if (!$faktur) {
                echo json_encode(['status' => 'error', 'message' => 'Faktur Pecahan H tidak ditemukan.']);
                return;
            }

            $this->load->model('M_Journal');

            // Ambil seluruh jurnal termin pelunasan/cicilan yang tercatat untuk Faktur Pecahan H ini
            $jurnalRows = $this->db->select('id_jurnal, keterangan')
                ->from('tbkeu_jurnal')
                ->where('source_module', 'KEUANGAN')
                ->where('source_type', 'PEMBAYARAN_FAKTUR_PECAH')
                ->where('source_id', (string)(int)$id_pecah)
                ->order_by('id_jurnal', 'ASC')
                ->get()->result_array();

            $jurnals_q = [];
            $jurnals_a = [];
            $seenIds   = [];

            foreach ($jurnalRows as $jr) {
                $jid = (int)$jr['id_jurnal'];
                if ($jid <= 0 || isset($seenIds[$jid])) continue;
                $seenIds[$jid] = true;

                $detail = $this->M_Journal->accounting_journal_detail_with_accounts($jid);
                if (!$detail) continue;

                if (stripos((string)($jr['keterangan'] ?? ''), 'PND u/Pot') !== false) {
                    $jurnals_a[] = $detail;
                } else {
                    $jurnals_q[] = $detail;
                }
            }

            $jurnal_q = !empty($jurnals_q) ? end($jurnals_q) : (!empty($faktur['id_jurnal_q'])
                ? $this->M_Journal->accounting_journal_detail_with_accounts((int)$faktur['id_jurnal_q'])
                : null);
            $jurnal_a = !empty($jurnals_a) ? end($jurnals_a) : (!empty($faktur['id_jurnal_a'])
                ? $this->M_Journal->accounting_journal_detail_with_accounts((int)$faktur['id_jurnal_a'])
                : null);

            if (empty($jurnals_q) && $jurnal_q) {
                $jurnals_q[] = $jurnal_q;
            }
            if (empty($jurnals_a) && $jurnal_a) {
                $jurnals_a[] = $jurnal_a;
            }

            echo json_encode([
                'status'    => 'success',
                'faktur'    => $faktur,
                'jurnal_q'  => $jurnal_q,
                'jurnal_a'  => $jurnal_a,
                'jurnals_q' => $jurnals_q,
                'jurnals_a' => $jurnals_a,
            ]);
        } catch (\Throwable $e) {
            echo json_encode([
                'status'  => 'error',
                'message' => 'Gagal memuat jurnal pelunasan: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Mengambil detail Jurnal Penjualan (SJ) dan Jurnal HPP (Goods Issue) milik Faktur Pecahan H dalam format JSON.
     */
    public function jurnal_penjualan_faktur_z_pecah_json($id_pecah)
    {
        $this->output->set_content_type('application/json');

        if (!$this->session->userdata('logged_in')) {
            echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
            return;
        }

        try {
            $faktur = $this->db->select('p.*, ca.kontak_person, ca.nama_toko')
                ->from('tbso_faktur_z_pecah p')
                ->join('tb_customer_acak ca', 'ca.kd_customer = p.kd_customer', 'left')
                ->where('p.id_pecah', (int)$id_pecah)
                ->get()->row_array();

            if (!$faktur) {
                echo json_encode(['status' => 'error', 'message' => 'Faktur Pecahan H tidak ditemukan.']);
                return;
            }

            $this->load->model('M_Journal');
            // Jika belum punya id_jurnal_penjualan, generate otomatis
            if (empty($faktur['id_jurnal_penjualan'])) {
                $this->M_Journal->post_jurnal_penjualan_faktur_h((int)$id_pecah);
                if (!empty($faktur['parent_no_faktur'])) {
                    $this->M_Journal->void_jurnal_faktur_z_induk($faktur['parent_no_faktur']);
                }
                $faktur = $this->db->select('p.*, ca.kontak_person, ca.nama_toko')
                    ->from('tbso_faktur_z_pecah p')
                    ->join('tb_customer_acak ca', 'ca.kd_customer = p.kd_customer', 'left')
                    ->where('p.id_pecah', (int)$id_pecah)
                    ->get()->row_array();
            }

            $jurnal_penjualan = !empty($faktur['id_jurnal_penjualan'])
                ? $this->M_Journal->accounting_journal_detail_with_accounts((int)$faktur['id_jurnal_penjualan'])
                : null;
            $jurnal_hpp = !empty($faktur['id_jurnal_hpp'])
                ? $this->M_Journal->accounting_journal_detail_with_accounts((int)$faktur['id_jurnal_hpp'])
                : null;

            echo json_encode([
                'status'           => 'success',
                'faktur'           => $faktur,
                'jurnal_penjualan' => $jurnal_penjualan,
                'jurnal_hpp'       => $jurnal_hpp,
            ]);
        } catch (\Throwable $e) {
            echo json_encode([
                'status'  => 'error',
                'message' => 'Gagal memuat jurnal penjualan: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Menjalankan sinkronisasi massal Jurnal Penjualan untuk seluruh Faktur Pecahan H
     * dan memastikan seluruh Faktur Z Induk terkait status jurnalnya di-void (digantikan oleh H).
     */
    public function sinkronkan_jurnal_penjualan_faktur_h()
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        $this->load->model('M_Journal');
        $this->load->model('M_SalesOrder');
        $this->M_SalesOrder->ensure_faktur_z_pecah_tables();

        $fakturs = $this->db->select('id_pecah, no_faktur, parent_no_faktur')
            ->from('tbso_faktur_z_pecah')
            ->where('status !=', 'cancelled')
            ->get()->result_array();

        $count = 0;
        $parentsVoided = [];
        foreach ($fakturs as $fh) {
            $this->M_Journal->post_jurnal_penjualan_faktur_h((int)$fh['id_pecah']);
            $count++;
            if (!empty($fh['parent_no_faktur']) && !isset($parentsVoided[$fh['parent_no_faktur']])) {
                $this->M_Journal->void_jurnal_faktur_z_induk($fh['parent_no_faktur']);
                $parentsVoided[$fh['parent_no_faktur']] = true;
            }
        }

        $this->session->set_flashdata('success', "Berhasil mensinkronkan Jurnal Penjualan untuk <strong>{$count}</strong> Faktur Pecahan H. Seluruh jurnal penjualan resmi telah diakui dan siap masuk ke Laporan Neraca & Laba Rugi.");

        $redirect = $this->input->server('HTTP_REFERER') ?: 'sales_order/pecah_faktur#content-faktur-h';
        redirect($redirect);
    }

    /**
     * Mengekspor Faktur Pecahan Kode H (Sistem) yang sudah menerima pembayaran, termasuk pembayaran sebagian, beserta jurnal Q dan A ke Excel (.xlsx).
     * Format kolom, warna legend, dan struktur persis Report Jurnal Keuangan (C_ReportJurnal::export_excel).
     */
    public function export_faktur_z_pecah_lunas()
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
            return;
        }

        $this->_loadPhpSpreadsheetForFakturZ();

        $this->load->model('M_Journal');
        $this->M_Journal->sync_status_bayar_faktur_h_by_induk();

        $rawIds = $this->input->post('ids') ?: $this->input->get('ids');
        $ids = [];
        if (is_array($rawIds)) {
            $ids = array_filter(array_map('intval', $rawIds));
        } elseif (is_string($rawIds) && trim($rawIds) !== '') {
            $ids = array_filter(array_map('intval', explode(',', trim($rawIds))));
        }

        $filter = [
            'date1'        => $this->input->get('date1', true),
            'date2'        => $this->input->get('date2', true),
            'bulan'        => $this->input->get('bulan', true),
            'search'       => $this->input->get('search', true),
            'status_bayar' => 'terbayar',
        ];
        if ($this->_isRestrictedSalesUser()) {
            $filter['create_by'] = $this->_getUsername();
        }

        $this->db->select('
            p.*,
            COALESCE(fp.tanggal_faktur, p.tanggal_faktur) AS tanggal_faktur,
            COALESCE(MAX(ca.kontak_person), "") AS kontak_person,
            MAX(ca.nama_toko) AS nama_toko,
            MAX(ca.kota) AS kota,
            MAX(c.kd_rute) AS kd_rute,
            COALESCE(SUM(pd.total_harga), 0) AS grand_total
        ');
        $this->db->from('tbso_faktur_z_pecah p');
        $this->db->join('tbso_faktur_penjualan fp', 'fp.id_faktur = p.parent_id_faktur', 'left');
        $this->db->join('tb_customer_acak ca', 'ca.kd_customer = p.kd_customer', 'left');
        $this->db->join('tb_customer c', 'c.kd_customer = p.kd_customer OR c.kd_customer = ca.kd_customer_induk', 'left');
        $this->db->join('tbso_faktur_z_pecah_detail pd', 'pd.id_pecah = p.id_pecah', 'left');
        $this->db->where_in('p.status_bayar', ['lunas', 'sebagian']);
        $this->db->where('p.total_bayar >', 0);
        if (in_array((string)$filter['bulan'], ['10', '11'], true)) {
            $bulanPelunasan = (int)$filter['bulan'];
            $kondisiPelunasan = "EXISTS (
                SELECT 1
                FROM tbkeu_jurnal jp
                WHERE jp.source_module = 'KEUANGAN'
                  AND jp.status = 'POSTED'
                  AND MONTH(jp.tanggal_transaksi) = {$bulanPelunasan}
                  AND jp.source_type = 'PEMBAYARAN_FAKTUR_PECAH'
                  AND CAST(jp.source_id AS UNSIGNED) = p.id_pecah
            )";
            if ($this->db->table_exists('tbkeu_pembayaran_faktur')) {
                $kondisiPelunasan = "({$kondisiPelunasan} OR EXISTS (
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
            $this->db->where($kondisiPelunasan, null, false);
        }

        if (!empty($ids)) {
            $this->db->where_in('p.id_pecah', $ids);
        } else {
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
            if (!empty($filter['create_by'])) {
                $this->db->where('p.create_by', $filter['create_by']);
            }
            if (!empty($filter['search'])) {
                $q = trim((string)$filter['search']);
                $this->db->group_start();
                $this->db->like('p.no_faktur', $q);
                $this->db->or_like('p.parent_no_faktur', $q);
                $this->db->or_like('p.customer_name', $q);
                $this->db->or_like('ca.kontak_person', $q);
                $this->db->or_like('p.nomor_jurnal_q', $q);
                $this->db->or_like('p.nomor_jurnal_a', $q);
                $this->db->group_end();
            }
        }
        $this->db->group_by('p.id_pecah');
        $this->db->order_by('p.id_pecah', 'DESC');
        $faktursLunas = $this->db->get()->result_array();

        if (empty($faktursLunas)) {
            $this->session->set_flashdata('error', 'Tidak ada Faktur Pecahan H yang memiliki pembayaran untuk diekspor.');
            redirect('sales_order/pecah_faktur#content-faktur-h');
            return;
        }

        // Kumpulkan ID Jurnal pelunasan khusus Faktur Pecahan H (Q & A), terisolasi berdasarkan id_pecah
        // agar tidak menarik jurnal yatim atau jurnal modul lain yang kebetulan memiliki nomor faktur sama
        $jurnalIds = [];
        $pecahIds  = [];
        $pecahIdToNoH = [];
        $fakturHasDirectPecah = [];
        $jurnalToFakturH = [];

        foreach ($faktursLunas as $f) {
            $idPecah   = (int)($f['id_pecah'] ?? 0);
            $noFakturH = trim((string)($f['no_faktur'] ?? ''));
            if ($idPecah > 0) {
                $pecahIds[] = (string)$idPecah;
                if ($noFakturH !== '') {
                    $pecahIdToNoH[$idPecah] = $noFakturH;
                }
            }
            if (!empty($f['id_jurnal_q'])) {
                $idJq = (int)$f['id_jurnal_q'];
                $jurnalIds[] = $idJq;
                if ($noFakturH !== '') {
                    $jurnalToFakturH[$idJq] = $noFakturH;
                }
            }
            if (!empty($f['id_jurnal_a'])) {
                $idJa = (int)$f['id_jurnal_a'];
                $jurnalIds[] = $idJa;
                if ($noFakturH !== '') {
                    $jurnalToFakturH[$idJa] = $noFakturH;
                }
            }
        }
        $pecahIds = array_values(array_unique(array_filter($pecahIds)));

        // 1. Ambil seluruh termin Jurnal Pembayaran Pecah (Q & A) berstatus POSTED yang source_id = id_pecah
        if ($this->db->table_exists('tbkeu_jurnal') && !empty($pecahIds)) {
            $directJurnals = $this->db->select('id_jurnal, source_id, source_no')
                ->from('tbkeu_jurnal')
                ->where('source_module', 'KEUANGAN')
                ->where('source_type', 'PEMBAYARAN_FAKTUR_PECAH')
                ->where('status', 'POSTED')
                ->where_in('source_id', $pecahIds)
                ->get()->result_array();
            foreach ($directJurnals as $dj) {
                $jid = (int)$dj['id_jurnal'];
                $sid = (int)$dj['source_id'];
                $jurnalIds[] = $jid;
                $fakturHasDirectPecah[$sid] = true;
                if (isset($pecahIdToNoH[$sid])) {
                    $jurnalToFakturH[$jid] = $pecahIdToNoH[$sid];
                }
            }
        }

        // 2. Hanya untuk Faktur H yang belum memiliki jurnal PEMBAYARAN_FAKTUR_PECAH langsung,
        // cek pembayaran dari modul Keuangan Induk (PEMBAYARAN_FAKTUR yang terhubung valid ke tbkeu_pembayaran_faktur milik parent_id_faktur)
        if ($this->db->table_exists('tbkeu_jurnal') && $this->db->table_exists('tbkeu_pembayaran_faktur')) {
            $fallbackHMap = [];
            foreach ($faktursLunas as $f) {
                $idPecah = (int)($f['id_pecah'] ?? 0);
                $parentId = (int)($f['parent_id_faktur'] ?? 0);
                $noH = trim((string)($f['no_faktur'] ?? ''));
                if ($idPecah > 0 && empty($fakturHasDirectPecah[$idPecah]) && $parentId > 0 && $noH !== '') {
                    $fallbackHMap[$noH] = $parentId;
                }
            }
            if (!empty($fallbackHMap)) {
                $parentJurnals = $this->db->select('j.id_jurnal, j.source_no, pf.id_faktur')
                    ->from('tbkeu_jurnal j')
                    ->join('tbkeu_pembayaran_faktur pf', 'pf.id_pembayaran = CAST(j.source_id AS UNSIGNED)', 'inner')
                    ->where('j.source_module', 'KEUANGAN')
                    ->where('j.source_type', 'PEMBAYARAN_FAKTUR')
                    ->where('j.status', 'POSTED')
                    ->where("COALESCE(pf.status, 'POSTED') = 'POSTED'", null, false)
                    ->where_in('j.source_no', array_keys($fallbackHMap))
                    ->group_start()
                        ->where('j.idempotency_key IS NULL', null, false)
                        ->or_not_like('j.idempotency_key', 'PAYMENT_FH_IMPORT_', 'after')
                    ->group_end()
                    ->get()->result_array();
                foreach ($parentJurnals as $pj) {
                    $sNo = trim((string)$pj['source_no']);
                    if (isset($fallbackHMap[$sNo]) && (int)$pj['id_faktur'] === $fallbackHMap[$sNo]) {
                        $jid = (int)$pj['id_jurnal'];
                        $jurnalIds[] = $jid;
                        $jurnalToFakturH[$jid] = $sNo;
                    }
                }
            }
        }
        $jurnalIds = array_values(array_unique(array_filter($jurnalIds)));

        $journalRows = [];
        if (!empty($jurnalIds)) {
            $this->db->select('
                j.id_jurnal,
                j.nomor_jurnal,
                j.tanggal_transaksi,
                j.keterangan AS keterangan_jurnal,
                j.source_module,
                j.source_type,
                j.source_id,
                j.source_no,
                j.status,
                jj.kode_jenis_jurnal,
                jj.nama_jenis_jurnal,
                d.id_jurnal_detail,
                d.nomor_baris,
                d.id_akun,
                d.keterangan AS keterangan_detail,
                d.debit,
                d.kredit,
                a.kode_akun,
                a.nama_akun
            ');
            $this->db->from('tbkeu_jurnal j');
            $this->db->join('tbkeu_jenis_jurnal jj', 'jj.id_jenis_jurnal = j.id_jenis_jurnal', 'left');
            $this->db->join('tbkeu_jurnal_detail d', 'd.id_jurnal = j.id_jurnal', 'inner');
            $this->db->join('tbkeu_akun a', 'a.id_akun = d.id_akun', 'left');
            $this->db->where_in('j.id_jurnal', $jurnalIds);
            if (in_array((string)$filter['bulan'], ['10', '11'], true)) {
                $this->db->where('MONTH(j.tanggal_transaksi) =', (int)$filter['bulan'], false);
            }
            $this->db->order_by('j.tanggal_transaksi', 'ASC');
            $this->db->order_by('j.id_jurnal', 'ASC');
            $this->db->order_by('d.nomor_baris', 'ASC');
            $journalRows = $this->db->get()->result_array();
        }

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();

        // SHEET 1: REPORT JURNAL
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Report Jurnal');

        $sheet->setCellValue('A1', 'KARISMA ERP - REPORT JURNAL TRANSAKSI');
        $periodeStr = in_array((string)$filter['bulan'], ['10', '11'], true)
            ? 'Periode pelunasan: Bulan ' . ((int)$filter['bulan'] === 10 ? 'Oktober' : 'November')
            : ((!empty($filter['date1']) || !empty($filter['date2']))
            ? 'Periode: ' . (!empty($filter['date1']) ? date('d/m/Y', strtotime($filter['date1'])) : 'Awal') . ' s/d ' . (!empty($filter['date2']) ? date('d/m/Y', strtotime($filter['date2'])) : 'Akhir')
            : 'Periode: Pembayaran Faktur Pecahan H (' . date('d/m/Y') . ')');
        $sheet->setCellValue('A2', $periodeStr);
        $sheet->mergeCells('A1:L1');
        $sheet->mergeCells('A2:L2');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10);

        $sheet->setCellValue('A3', 'PANDUAN WARNA:');
        $sheet->mergeCells('A3:B3');
        $sheet->getStyle('A3')->getFont()->setBold(true)->setSize(9);
        $sheet->getStyle('A3')->getAlignment()->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);

        $sheet->setCellValue('C3', '■ Jurnal Asli (Z - Faktur Induk)');
        $sheet->mergeCells('C3:E3');
        $sheet->getStyle('C3:E3')->getFont()->setBold(true)->setSize(9)->getColor()->setRGB('1B4F72');
        $sheet->getStyle('C3:E3')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('E8F4F8');
        $sheet->getStyle('C3:E3')->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)->getColor()->setRGB('A9CCE3');
        $sheet->getStyle('C3')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $sheet->setCellValue('F3', '■ Jurnal Acak (Q - Faktur Pecahan H)');
        $sheet->mergeCells('F3:G3');
        $sheet->getStyle('F3:G3')->getFont()->setBold(true)->setSize(9)->getColor()->setRGB('7D6608');
        $sheet->getStyle('F3:G3')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('FFFDE7');
        $sheet->getStyle('F3:G3')->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)->getColor()->setRGB('F9E79F');
        $sheet->getStyle('F3')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $sheet->setCellValue('H3', '■ Jurnal (A) Kas Masuk (Potongan KIU / Tax)');
        $sheet->mergeCells('H3:J3');
        $sheet->getStyle('H3:J3')->getFont()->setBold(true)->setSize(9)->getColor()->setRGB('78281F');
        $sheet->getStyle('H3:J3')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('FFEBEE');
        $sheet->getStyle('H3:J3')->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)->getColor()->setRGB('F5B7B1');
        $sheet->getStyle('H3')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $sheet->getRowDimension(3)->setRowHeight(22);

        $headers = [
            'A5' => 'No.',
            'B5' => 'Ref.',
            'C5' => 'Date',
            'D5' => 'No. Bukti',
            'E5' => 'No. Bukti',
            'F5' => 'Kategori Jurnal',
            'G5' => 'Ref Faktur',
            'H5' => 'No. Perk',
            'I5' => 'Descriptions AKUN',
            'J5' => 'Descriptions',
            'K5' => 'Debit',
            'L5' => 'Credit'
        ];
        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
        }

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => '000000']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D6DBDF']],
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'A6ACAF']]]
        ];
        $sheet->getStyle('A5:L5')->applyFromArray($headerStyle);
        $sheet->getRowDimension(5)->setRowHeight(26);

        $rowIdx = 6;
        $no = 1;
        $total_debit = 0.0;
        $total_kredit = 0.0;

        foreach ($journalRows as $r) {
            $deb = (float)$r['debit'];
            $kre = (float)$r['kredit'];
            $total_debit  += $deb;
            $total_kredit += $kre;

            $kode_jenis = strtoupper(trim((string)$r['kode_jenis_jurnal']));
            $ref = 'CR';
            if ($kode_jenis === 'KK' || $kode_jenis === 'CD' || $kode_jenis === 'BK') {
                $ref = 'CD';
            } elseif ($kode_jenis === 'JU' || $kode_jenis === 'GL') {
                $ref = 'JU';
            } elseif ($kode_jenis === 'MR' || $kode_jenis === 'KM' || $kode_jenis === 'BC' || $kode_jenis === 'BR') {
                $ref = 'CR';
            } else {
                $ref = !empty($kode_jenis) ? $kode_jenis : 'CR';
            }

            $no_perk = $this->_format_no_perk($r['kode_akun']);
            $dateStr = !empty($r['tanggal_transaksi']) ? date('d/m/Y', strtotime($r['tanggal_transaksi'])) : '-';
            $prefix = !empty($kode_jenis) ? $kode_jenis : substr((string)$r['nomor_jurnal'], 0, 2);
            $raw_desc = $r['keterangan_detail'] ?: ($r['keterangan_jurnal'] ?: '-');

            $kat_info = $this->_detect_kategori_jurnal($r);
            $formatted_desc = $raw_desc;

            $refFaktur = trim((string)($r['source_no'] ?? ''));
            if (isset($jurnalToFakturH[(int)$r['id_jurnal']]) && stripos($refFaktur, 'H') !== 0) {
                $refFaktur = $jurnalToFakturH[(int)$r['id_jurnal']];
            }

            $sheet->setCellValue('A' . $rowIdx, $no++);
            $sheet->setCellValue('B' . $rowIdx, $ref);
            $sheet->setCellValue('C' . $rowIdx, $dateStr);
            $sheet->setCellValue('D' . $rowIdx, $prefix);
            $sheet->setCellValue('E' . $rowIdx, $r['nomor_jurnal']);
            $sheet->setCellValue('F' . $rowIdx, $kat_info['kategori']);
            $sheet->setCellValue('G' . $rowIdx, $refFaktur ?: '-');
            $sheet->setCellValueExplicit('H' . $rowIdx, $no_perk, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('I' . $rowIdx, $r['nama_akun'] ?: '-');
            $sheet->setCellValue('J' . $rowIdx, $formatted_desc);
            $sheet->setCellValue('K' . $rowIdx, $deb);
            $sheet->setCellValue('L' . $rowIdx, $kre);

            $bgColor = $kat_info['excel_color'] ?? 'FFFFFF';
            if ($bgColor !== 'FFFFFF') {
                $sheet->getStyle('A' . $rowIdx . ':L' . $rowIdx)->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setRGB($bgColor);
            }

            $sheet->getStyle('F' . $rowIdx)->getFont()->setBold(true)->getColor()->setRGB($kat_info['excel_text_color']);

            $sheet->getStyle('A' . $rowIdx)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('B' . $rowIdx)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('C' . $rowIdx)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('D' . $rowIdx)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('F' . $rowIdx)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('G' . $rowIdx)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('H' . $rowIdx)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('K' . $rowIdx)->getNumberFormat()->setFormatCode('#,##0.00');
            $sheet->getStyle('L' . $rowIdx)->getNumberFormat()->setFormatCode('#,##0.00');

            $rowIdx++;
        }

        // Baris Total
        $sheet->setCellValue('A' . $rowIdx, 'TOTAL KESELURUHAN');
        $sheet->mergeCells('A' . $rowIdx . ':J' . $rowIdx);
        $sheet->setCellValue('K' . $rowIdx, $total_debit);
        $sheet->setCellValue('L' . $rowIdx, $total_kredit);

        $sheet->getStyle('A' . $rowIdx . ':L' . $rowIdx)->getFont()->setBold(true);
        $sheet->getStyle('A' . $rowIdx)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('K' . $rowIdx)->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle('L' . $rowIdx)->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle('A' . $rowIdx . ':L' . $rowIdx)->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setRGB('EAEDED');

        $contentRange = 'A5:L' . $rowIdx;
        $sheet->getStyle($contentRange)->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)->getColor()->setRGB('BDC3C7');
        $sheet->setAutoFilter('A5:L' . ($rowIdx - 1));

        $this->_applyReportJurnalColumnWidths($sheet);

        // SHEET 2: REKAP FAKTUR H LUNAS
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Rekap Pembayaran H');

        $sheet2->setCellValue('A1', 'LAPORAN REKAP PEMBAYARAN FAKTUR H & JURNAL');
        $sheet2->setCellValue('A2', 'PT. Karisma Indoagro Universal');
        $sheet2->setCellValue('A3', $periodeStr . ' | Total: ' . count($faktursLunas) . ' Faktur');

        $sheet2->mergeCells('A1:R1');
        $sheet2->mergeCells('A2:R2');
        $sheet2->mergeCells('A3:R3');
        $sheet2->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sheet2->getStyle('A2')->getFont()->setBold(true)->setSize(11);
        $sheet2->getStyle('A3')->getFont()->setItalic(true)->setSize(10)->getColor()->setRGB('555555');

        $headers2 = [
            'No',
            'No. Faktur H',
            'Faktur Z Induk',
            'Tgl Faktur',
            'Customer Penerima',
            'Kontak Person',
            'Kota / Rute',
            'Salesman',
            'Total Netto (Rp)',
            'Nominal Bruto (Rp)',
            'Potongan (Rp)',
            'Skema (%)',
            'Metode Pembayaran',
            'Tgl Pelunasan',
            'No. Jurnal Acak (Q)',
            'Keterangan Jurnal Q',
            'No. Jurnal Kas (A)',
            'Keterangan Jurnal A'
        ];
        $sheet2->fromArray($headers2, null, 'A5');

        $row2 = 6;
        $totalNetto = 0;
        $totalBruto = 0;
        $totalPot   = 0;

        foreach ($faktursLunas as $idx => $f) {
            $netto = (float)($f['total_bayar'] ?: $f['grand_total'] ?: 0);
            $bruto = (float)($f['nominal_bruto'] ?: 0);
            $pot   = (float)($f['nominal_potongan'] ?: 0);
            $skema = isset($f['skema_potongan']) ? (int)$f['skema_potongan'] : 20;

            if ($bruto <= 0 && $netto > 0) {
                $pembagi = ($skema === 40) ? 0.6 : (($skema === 20) ? 0.8 : 1.0);
                $bruto = round($netto / $pembagi, 2);
                $pot   = max(0, round($bruto - $netto, 2));
            }

            $totalNetto += $netto;
            $totalBruto += $bruto;
            $totalPot   += $pot;

            $ketJurnalQ = !empty($f['kontak_person']) ? 'Penerimaan dari ' . $f['kontak_person'] : '-';
            $ketJurnalA = !empty($f['nomor_jurnal_a']) ? 'PND u/Pot Penjualan (Tax)' : '-';

            $rowData = [
                $idx + 1,
                $f['no_faktur'],
                $f['parent_no_faktur'] ?: '-',
                $f['tanggal_faktur'],
                $f['customer_name'],
                $f['kontak_person'] ?: '-',
                ($f['kota'] ?: '-') . (!empty($f['kd_rute']) ? ' (' . $f['kd_rute'] . ')' : ''),
                $f['salesman'] ?: '-',
                $netto,
                $bruto,
                $pot,
                $skema . '%',
                $f['metode_pembayaran'] ?: 'Q Mandiri',
                $f['tanggal_bayar'] ?: $f['tanggal_faktur'],
                $f['nomor_jurnal_q'] ?: '-',
                $ketJurnalQ,
                $f['nomor_jurnal_a'] ?: '-',
                $ketJurnalA
            ];
            $sheet2->fromArray($rowData, null, 'A' . $row2);
            $row2++;
        }

        $sheet2->setCellValue('A' . $row2, 'TOTAL KESELURUHAN');
        $sheet2->mergeCells('A' . $row2 . ':H' . $row2);
        $sheet2->setCellValue('I' . $row2, $totalNetto);
        $sheet2->setCellValue('J' . $row2, $totalBruto);
        $sheet2->setCellValue('K' . $row2, $totalPot);
        $sheet2->getStyle('A' . $row2 . ':R' . $row2)->getFont()->setBold(true);
        $sheet2->getStyle('A' . $row2 . ':H' . $row2)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $sheet2->getStyle('A' . $row2 . ':R' . $row2)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('E9ECEF');

        $headerStyle2 = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '157347']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER, 'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER]
        ];
        $sheet2->getStyle('A5:R5')->applyFromArray($headerStyle2);
        $sheet2->getRowDimension(5)->setRowHeight(25);
        $sheet2->freezePane('A6');

        $sheet2->getStyle('I6:K' . $row2)->getNumberFormat()->setFormatCode('#,##0');
        $sheet2->getStyle('D6:D' . ($row2 - 1))->getNumberFormat()->setFormatCode('yyyy-mm-dd');
        $sheet2->getStyle('N6:N' . ($row2 - 1))->getNumberFormat()->setFormatCode('yyyy-mm-dd');
        $sheet2->getStyle('A6:A' . ($row2 - 1))->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        $sheet2->getStyle('B6:D' . ($row2 - 1))->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        $sheet2->getStyle('L6:N' . ($row2 - 1))->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        foreach ($rangeCols2 = range('A', 'R') as $col) {
            $sheet2->getColumnDimension($col)->setAutoSize(true);
        }

        // Hapus kolom No. Bukti prefix kedua agar konsisten dengan Report Jurnal standar
        $sheet->removeColumn('E');

        $spreadsheet->setActiveSheetIndex(0);

        $filename = 'Report_Jurnal_Faktur_H_Sistem_' . date('Ymd_His') . '.xlsx';
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save('php://output');
        exit;
    }

    /**
     * Menambahkan baris kredit Q Kas yang belum ada pada jurnal Q selain pembayaran Q Kas langsung.
     */
    private function _appendMissingQKasOffsetRows(array $journalRows, array $faktursLunas)
    {
        $fakturByNo = [];
        foreach ($faktursLunas as $faktur) {
            $metode = strtolower(trim((string)($faktur['metode_pembayaran'] ?? '')));
            if ($metode !== 'q kas') {
                $fakturByNo[(string)$faktur['no_faktur']] = $faktur;
            }
        }

        $groups = [];
        foreach ($journalRows as $index => $row) {
            $noFaktur = (string)($row['source_no'] ?? '');
            $ket = (string)($row['keterangan_jurnal'] ?? '');
            $ketDetail = (string)($row['keterangan_detail'] ?? '');
            if (!isset($fakturByNo[$noFaktur]) || stripos($ket . ' ' . $ketDetail, 'Penerimaan dari') === false) {
                continue;
            }
            $idJurnal = (int)($row['id_jurnal'] ?? 0);
            if ($idJurnal <= 0) continue;
            $groups[$idJurnal]['no_faktur'] = $noFaktur;
            $groups[$idJurnal]['indices'][] = $index;
            if (($row['kode_akun'] ?? '') === '11010' && (float)($row['kredit'] ?? 0) > 0) {
                $groups[$idJurnal]['has_qkas_offset'] = true;
            }
        }

        $akunQKas = 'Q Kas';
        if ($this->db->table_exists('tbkeu_akun')) {
            $akun = $this->db->get_where('tbkeu_akun', ['kode_akun' => '11010'])->row_array();
            if (!empty($akun['nama_akun'])) $akunQKas = $akun['nama_akun'];
        }

        foreach ($groups as $idJurnal => $group) {
            if (!empty($group['has_qkas_offset'])) continue;
            $debit = 0.0;
            $kreditPiutang = 0.0;
            $representative = $journalRows[$group['indices'][0]];
            foreach ($group['indices'] as $index) {
                $row = $journalRows[$index];
                if (($row['kode_akun'] ?? '') === '13099') {
                    $kreditPiutang += (float)($row['kredit'] ?? 0);
                } else {
                    $debit += (float)($row['debit'] ?? 0);
                }
            }
            $potongan = round(max(0, $debit - $kreditPiutang), 2);
            if ($potongan <= 0) continue;

            $journalRows[] = [
                'id_jurnal' => $idJurnal,
                'nomor_jurnal' => $representative['nomor_jurnal'] ?? '',
                'tanggal_transaksi' => $representative['tanggal_transaksi'] ?? '',
                'keterangan_jurnal' => $representative['keterangan_jurnal'] ?? '',
                'source_no' => $group['no_faktur'],
                'source_type' => $representative['source_type'] ?? '',
                'kode_jenis_jurnal' => $representative['kode_jenis_jurnal'] ?? 'KM',
                'keterangan_detail' => $representative['keterangan_jurnal'] ?? '',
                'debit' => 0,
                'kredit' => $potongan,
                'kode_akun' => '11010',
                'nama_akun' => $akunQKas,
            ];
        }
        return $journalRows;
    }

    /**
     * Menyusun baris jurnal Q dan A dari data faktur jika jurnal tersimpan belum ditemukan.
     */
    private function _buildFallbackJournalRowsFromFakturs(array $faktursLunas)
    {
        $akunMap = [
            '11010' => 'Q Kas', '11030' => 'A Kas', '12011' => 'Q BCA',
            '12013' => 'Q Danamon', '12014' => 'Q Mandiri', '12016' => 'Q BRI',
            '12121' => 'Q BNI', '12123' => 'Q CIMB', '13036' => 'A PND atas Pendapatan Pot Penj KIU (Tax)',
            '13041' => 'A PND atas Pendapatan Pot Penj KIU (Fee Petugas)', '13099' => 'Piutang Usaha',
        ];
        if ($this->db->table_exists('tbkeu_akun')) {
            $akunRows = $this->db->select('kode_akun, nama_akun')
                ->where_in('kode_akun', array_keys($akunMap))->get('tbkeu_akun')->result_array();
            foreach ($akunRows as $akun) {
                $akunMap[$akun['kode_akun']] = $akun['nama_akun'];
            }
        }

        $rows = [];
        $journalId = 1;
        foreach ($faktursLunas as $faktur) {
            $netto = round((float)($faktur['total_bayar'] ?: $faktur['grand_total'] ?: 0), 2);
            if ($netto <= 0) continue;

            $skema = isset($faktur['skema_potongan']) ? (int)$faktur['skema_potongan'] : 20;
            $faktorNetto = ($skema === 40) ? 0.6 : (($skema === 0) ? 1.0 : 0.8);
            $bruto = round((float)($faktur['nominal_bruto'] ?: ($netto / $faktorNetto)), 2);
            $potongan = round((float)($faktur['nominal_potongan'] ?? max(0, $bruto - $netto)), 2);
            $metode = strtolower((string)($faktur['metode_pembayaran'] ?? ''));
            $isQKasOnly = ($metode === 'q kas');
            $kodeKas = strpos($metode, 'bca') !== false ? '12011' : (strpos($metode, 'bri') !== false ? '12016' : (strpos($metode, 'bni') !== false ? '12121' : (strpos($metode, 'cimb') !== false ? '12123' : (strpos($metode, 'danamon') !== false ? '12013' : (strpos($metode, 'mandiri') !== false ? '12014' : '11010')))));
            $tanggal = $faktur['tanggal_bayar'] ?: $faktur['tanggal_faktur'];
            $namaQ = trim((string)($faktur['kontak_person'] ?? '')) ?: 'Pelanggan';
            $ketQ = 'Penerimaan dari ' . $namaQ;
            $noH = (string)$faktur['no_faktur'];
            $noQ = $faktur['nomor_jurnal_q'] ?: ('Q-' . $noH);

            $debitKas = $isQKasOnly ? $netto : $bruto;
            foreach ([[$kodeKas, $akunMap[$kodeKas], $ketQ, $debitKas, 0], ['13099', $akunMap['13099'], $ketQ, 0, $netto]] as $line) {
                $rows[] = ['id_jurnal' => $journalId, 'nomor_jurnal' => $noQ, 'tanggal_transaksi' => $tanggal, 'keterangan_jurnal' => $ketQ, 'source_no' => $noH, 'kode_jenis_jurnal' => 'KM', 'keterangan_detail' => $line[2], 'debit' => $line[3], 'kredit' => $line[4], 'kode_akun' => $line[0], 'nama_akun' => $line[1]];
            }
            if (!$isQKasOnly && $potongan > 0) {
                $rows[] = ['id_jurnal' => $journalId, 'nomor_jurnal' => $noQ, 'tanggal_transaksi' => $tanggal, 'keterangan_jurnal' => $ketQ, 'source_no' => $noH, 'kode_jenis_jurnal' => 'KM', 'keterangan_detail' => $ketQ, 'debit' => 0, 'kredit' => $potongan, 'kode_akun' => '11010', 'nama_akun' => $akunMap['11010']];
            }
            $journalId++;

            if ($potongan > 0 && $skema > 0) {
                $namaA = trim((string)($faktur['customer_name'] ?? '')) ?: 'Pelanggan';
                $parentNo = trim((string)($faktur['parent_no_faktur'] ?? ''));
                if ($parentNo !== '') {
                    $parent = $this->db->select('f.customer_name, c.nama_kios, c.nama_customer')
                        ->from('tbso_faktur_penjualan f')
                        ->join('tb_customer c', 'c.kd_customer = f.kd_customer', 'left')
                        ->where('f.no_faktur', $parentNo)->get()->row_array();
                    if ($parent) $namaA = trim((string)($parent['nama_kios'] ?: $parent['nama_customer'] ?: $parent['customer_name']));
                }
                $ketA = 'PND u/Pot ' . $namaA . ' F.' . ($parentNo ?: $noH) . ($skema === 40 ? ' (Tax & Fee Petugas)' : ' (Tax)');
                $noA = $faktur['nomor_jurnal_a'] ?: ('KM-A-' . $noH);
                $rows[] = ['id_jurnal' => $journalId, 'nomor_jurnal' => $noA, 'tanggal_transaksi' => $tanggal, 'keterangan_jurnal' => $ketA, 'source_no' => $noH, 'kode_jenis_jurnal' => 'KM', 'keterangan_detail' => $ketA, 'debit' => $potongan, 'kredit' => 0, 'kode_akun' => '11030', 'nama_akun' => $akunMap['11030']];
                $tax = ($skema === 40) ? round($potongan / 2, 2) : $potongan;
                $rows[] = ['id_jurnal' => $journalId, 'nomor_jurnal' => $noA, 'tanggal_transaksi' => $tanggal, 'keterangan_jurnal' => $ketA, 'source_no' => $noH, 'kode_jenis_jurnal' => 'KM', 'keterangan_detail' => $ketA, 'debit' => 0, 'kredit' => $tax, 'kode_akun' => '13036', 'nama_akun' => $akunMap['13036']];
                if ($skema === 40) {
                    $rows[] = ['id_jurnal' => $journalId, 'nomor_jurnal' => $noA, 'tanggal_transaksi' => $tanggal, 'keterangan_jurnal' => $ketA, 'source_no' => $noH, 'kode_jenis_jurnal' => 'KM', 'keterangan_detail' => $ketA, 'debit' => 0, 'kredit' => $potongan - $tax, 'kode_akun' => '13041', 'nama_akun' => $akunMap['13041']];
                }
                $journalId++;
            }
        }
        return $rows;
    }

    /**
     * Mengatur lebar kolom Report Jurnal agar kolom No. tetap ringkas dan header dengan AutoFilter tidak terpotong
     *
     * @param \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet
     */
    private function _applyReportJurnalColumnWidths($sheet)
    {
        foreach (range('B', 'L') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet->calculateColumnWidths();

        // Kunci lebar kolom No. agar tidak melebar mengikuti teks judul/periode
        $sheet->getColumnDimension('A')->setAutoSize(false)->setWidth(8);

        // Pastikan kolom sempit yang memiliki panah AutoFilter tidak terpotong
        $minWidths = [
            'B' => 9,
            'C' => 13,
            'D' => 14,
            'G' => 14,
            'H' => 13,
        ];
        foreach ($minWidths as $col => $minW) {
            $dim = $sheet->getColumnDimension($col);
            if ($dim->getWidth() < $minW) {
                $dim->setAutoSize(false)->setWidth($minW);
            }
        }
    }

    /**
     * Format Kode Akun 5 Digit menjadi Standar 3-2 (misal 11010 -> 110-10)
     */
    private function _format_no_perk($kode)
    {
        $clean = trim((string)$kode);
        if (strpos($clean, '-') !== false) {
            return $clean;
        }
        if (strlen($clean) === 5) {
            return substr($clean, 0, 3) . '-' . substr($clean, 3, 2);
        }
        return $clean ?: '-';
    }

    /**
     * Deteksi Kategori Jurnal (Jurnal Asli Z, Jurnal Acak Q, Jurnal A Kas Masuk, Jurnal Umum)
     */
    private function _detect_kategori_jurnal($r)
    {
        $src_no = strtoupper(trim((string)($r['source_no'] ?? '')));
        $ket    = (string)($r['keterangan_jurnal'] ?? '');
        $ket_d  = (string)($r['keterangan_detail'] ?? '');
        $prefix = strtoupper(trim((string)($r['kode_jenis_jurnal'] ?? '')));

        if (stripos($ket, 'PND u/Pot') !== false || stripos($ket_d, 'PND u/Pot') !== false || ($prefix === 'KM' && (stripos($ket, 'Tax') !== false || stripos($ket, 'Pot') !== false))) {
            return [
                'code'             => 'a_pot',
                'kategori'         => 'Jurnal (A) Kas Masuk',
                'short_label'      => '[JURNAL A]',
                'badge_class'      => 'badge-danger',
                'excel_color'      => 'FFEBEE',
                'excel_text_color' => '78281F'
            ];
        }

        if (substr($src_no, 0, 1) === 'H' || stripos($ket, 'Pecahan') !== false || stripos($ket, 'Penerimaan dari') !== false) {
            return [
                'code'             => 'q_acak',
                'kategori'         => 'Jurnal Acak (Q) Pecahan',
                'short_label'      => '[JURNAL Q ACAK]',
                'badge_class'      => 'badge-warning text-dark',
                'excel_color'      => 'FFFDE7',
                'excel_text_color' => '7D6608'
            ];
        }

        if (substr($src_no, 0, 1) === 'Z') {
            return [
                'code'             => 'z_asli',
                'kategori'         => 'Jurnal Asli (Z)',
                'short_label'      => '[JURNAL ASLI Z]',
                'badge_class'      => 'badge-primary',
                'excel_color'      => 'E8F4F8',
                'excel_text_color' => '1B4F72'
            ];
        }

        return [
            'code'             => 'umum',
            'kategori'         => 'Jurnal ' . ($prefix ?: 'Umum'),
            'short_label'      => '[JURNAL ' . ($prefix ?: 'UMUM') . ']',
            'badge_class'      => 'badge-secondary',
            'excel_color'      => 'FFFFFF',
            'excel_text_color' => '000000'
        ];
    }

    /**
     * Menggabungkan label metode pembayaran (mis. cicilan / split 2 bank) tanpa duplikasi dan aman dari batas panjang kolom.
     */
    private function _mergePaymentLabels($existing, $newLabel, $separator = ' + ', $maxLength = 100)
    {
        $parts = [];
        foreach ([$existing, $newLabel] as $raw) {
            foreach (explode($separator, (string)$raw) as $item) {
                $clean = trim($item);
                if ($clean !== '' && !in_array($clean, $parts, true)) {
                    $parts[] = $clean;
                }
            }
        }
        $merged = implode($separator, $parts);
        return strlen($merged) > $maxLength ? substr($merged, 0, $maxLength) : $merged;
    }

    /**
     * Membuat peta alias header Excel/CSV untuk import pelunasan Faktur Z.
     *
     * @param int $maxPaymentSlots Jumlah maksimal termin pembayaran dalam satu baris.
     * @param bool $allowFakturFallback Izinkan header umum no_faktur dipakai sebagai nomor Faktur Z.
     * @return array
     */
    private function _buildPelunasanImportHeaderAliases($maxPaymentSlots = 20, $allowFakturFallback = false)
    {
        $aliases = [
            'no_faktur_z'          => 'no_faktur_z',
            'nomor_faktur_z'       => 'no_faktur_z',
            'faktur_z'             => 'no_faktur_z',
            'no_faktur_induk'      => 'no_faktur_z',
            'nomor_faktur_induk'   => 'no_faktur_z',
            'parent_no_faktur'     => 'parent_no_faktur',
            'no_faktur_parent'     => 'parent_no_faktur',
            'tanggal_pembayaran'   => 'tanggal_pembayaran',
            'tgl_pembayaran'       => 'tanggal_pembayaran',
            'tanggal_bayar'        => 'tanggal_pembayaran',
            'tgl_bayar'            => 'tanggal_pembayaran',
            'skema_potongan'       => 'skema_potongan',
            'skema_potongan_z'     => 'skema_potongan',
            'potongan'             => 'skema_potongan',
            'keterangan'           => 'keterangan',
            'catatan'              => 'keterangan',
        ];

        if ($allowFakturFallback) {
            $aliases['no_faktur'] = 'no_faktur_fallback';
            $aliases['nomor_faktur'] = 'no_faktur_fallback';
        } else {
            // Terima juga format lama yang hanya memiliki kolom nomor faktur.
            $aliases['no_faktur'] = 'no_faktur_z';
            $aliases['nomor_faktur'] = 'no_faktur_z';
        }

        $maxPaymentSlots = max(1, min(20, (int)$maxPaymentSlots));
        for ($slot = 1; $slot <= $maxPaymentSlots; $slot++) {
            $suffix = (string)$slot;
            $methodKey = 'metode_pembayaran_' . $slot;
            $amountKey = 'jumlah_pembayaran_' . $slot;
            $dateKey = 'tanggal_pembayaran_' . $slot;

            if ($slot === 1) {
                $aliases['metode_pembayaran'] = $methodKey;
                $aliases['jumlah_pembayaran'] = $amountKey;
                $aliases['nominal_pembayaran'] = $amountKey;
                $aliases['tanggal_pembayaran_1'] = $dateKey;
                $aliases['tanggal_bayar_1'] = $dateKey;
                $aliases['metode_pembayaran1'] = $methodKey;
                $aliases['jumlah_pembayaran1'] = $amountKey;
            }

            foreach (['metode_pembayaran', 'metode_bayar', 'cara_pembayaran'] as $prefix) {
                $aliases[$prefix . '_' . $suffix] = $methodKey;
                $aliases[$prefix . $suffix] = $methodKey;
            }
            foreach (['jumlah_pembayaran', 'nominal_pembayaran', 'jumlah_bayar', 'nominal_bayar'] as $prefix) {
                $aliases[$prefix . '_' . $suffix] = $amountKey;
                $aliases[$prefix . $suffix] = $amountKey;
            }
            foreach (['tanggal_pembayaran', 'tanggal_bayar', 'tgl_pembayaran', 'tgl_bayar'] as $prefix) {
                $aliases[$prefix . '_' . $suffix] = $dateKey;
                $aliases[$prefix . $suffix] = $dateKey;
            }
        }

        return $aliases;
    }

    /**
     * Mengambil daftar termin pembayaran dari baris import.
     *
     * @param callable $getVal Pembaca nilai berdasarkan nama kolom kanonis.
     * @param string $defaultMetode Metode pembayaran bawaan.
     * @param string $defaultTanggal Tanggal pembayaran bawaan.
     * @param int $maxPaymentSlots Jumlah maksimal termin yang dibaca.
     * @return array
     */
    private function _extractPelunasanPaymentSplits($getVal, $defaultMetode, $defaultTanggal, $maxPaymentSlots = 20)
    {
        $splits = [];
        $maxPaymentSlots = max(1, min(20, (int)$maxPaymentSlots));

        for ($slot = 1; $slot <= $maxPaymentSlots; $slot++) {
            $methodKey = 'metode_pembayaran_' . $slot;
            $amountKey = 'jumlah_pembayaran_' . $slot;
            $dateKey = 'tanggal_pembayaran_' . $slot;

            $amountRaw = $getVal($amountKey, '');
            $amount = $this->_parseImportNumber($amountRaw);
            if ($amount <= 0) {
                continue;
            }

            $method = trim((string)$getVal($methodKey, ''));
            if ($method === '') {
                $method = trim((string)$defaultMetode);
            }
            if ($method === '') {
                $method = 'Q Mandiri';
            }

            $paymentDate = trim((string)$getVal($dateKey, ''));
            $paymentDate = $paymentDate !== ''
                ? $this->_parseImportExcelDate($paymentDate, $defaultTanggal)
                : trim((string)$defaultTanggal);

            $splits[] = [
                'metode'  => $method,
                'jumlah'  => round($amount, 2),
                'tanggal' => $paymentDate,
            ];
        }

        return $splits;
    }

    /**
     * Menormalisasi header kolom import Excel/CSV agar konsisten dan toleran terhadap spasi, simbol, dan UTF-8 BOM.
     */
    private function _normalizeImportHeader($header)
    {
        $header = (string)$header;
        $header = preg_replace('/^\xEF\xBB\xBF/', '', $header);
        $normalized = strtolower(trim($header));
        $normalized = preg_replace('/[^a-z0-9]+/', '_', $normalized);
        return trim($normalized, '_');
    }

    /**
     * Parsing nilai numerik import dari Excel/CSV menjadi float murni.
     */
    private function _parseImportNumber($value)
    {
        return $this->_parse_number_input($value);
    }

    /**
     * Parsing nilai tanggal import dari Excel/CSV menjadi format Y-m-d standar.
     */
    private function _parseImportExcelDate($value, $default = '')
    {
        if ($value === null || trim((string)$value) === '') {
            return $default ?: date('Y-m-d');
        }

        try {
            if (is_numeric($value)) {
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float)$value)->format('Y-m-d');
            }
            $text = trim((string)$value);
            foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'm/d/Y', 'Y/m/d'] as $format) {
                $date = \DateTime::createFromFormat('!' . $format, $text);
                $errors = \DateTime::getLastErrors();
                if ($date && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                    return $date->format('Y-m-d');
                }
            }
            $ts = strtotime($text);
            if ($ts !== false && $ts > 0) {
                return date('Y-m-d', $ts);
            }
        } catch (\Throwable $e) {
            // fallback
        }

        return $default ?: date('Y-m-d');
    }
}
