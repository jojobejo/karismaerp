<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Controller C_MasterSupplier
 * Modul Web ERP untuk mengelola Master Supplier (tabel tbpo_suplier)
 * lengkap dengan validasi, pengecekan relasi, dan audit log perubahan.
 */
class C_MasterSupplier extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('M_MasterSupplier', 'supplierModel');
        $this->load->model('M_MasterChangeLog', 'changeLogModel');
        $this->load->helper(['url', 'form']);
        date_default_timezone_set('Asia/Jakarta');

        $this->guard();
    }

    /**
     * Memastikan pengguna sudah login ke sistem ERP.
     */
    private function guard()
    {
        if (!$this->session->userdata('logged_in')) {
            if ($this->input->is_ajax_request()) {
                while (ob_get_level()) {
                    ob_end_clean();
                }
                $this->output
                    ->set_status_header(401)
                    ->set_content_type('application/json', 'utf-8')
                    ->set_output(json_encode([
                        'status'  => false,
                        'message' => 'Sesi login telah berakhir. Silakan login kembali.',
                    ]))
                    ->_display();
                exit;
            }
            redirect('Auth');
            exit;
        }
    }

    /**
     * Memeriksa hak akses penuh pengelolaan Master Supplier
     * (Admin, Keuangan, Purchasing).
     */
    private function can_manage_supplier()
    {
        $jobdesk = strtoupper(trim((string)$this->session->userdata('jobdesk')));
        $departemen = strtoupper(trim((string)($this->session->userdata('departemen') ?: $this->session->userdata('departement'))));
        $username = strtolower(trim((string)$this->session->userdata('username')));
        $level = (int)$this->session->userdata('lv');

        return in_array($jobdesk, [
            'ADMINKEU', 'ADMINKEUTC', 'KIUKEU', 'ADMIN JURNAL PAJAK',
            'MT MANAGER ACCOUNTING & TAX', 'MT MANAGER KEUANGAN', 'MT KADEP KEUANGAN & SALES',
            'ADMINPURCHASING', 'ADMIN PURCHASING', 'MT KADEP PURCHASING', 'PURCHASING',
            'ADMKEU', 'ADMIN', 'SUPER ADMIN', 'SUPERADMIN', 'ADMINICS',
        ], true)
            || strpos($departemen, 'KEUANGAN') !== false
            || strpos($departemen, 'PURCHASING') !== false
            || strpos($departemen, 'IT') !== false
            || in_array($username, ['admin', 'admkeu'], true)
            || $level >= 99
            || (bool)$this->session->userdata('is_admin_dashboard');
    }

    private function json_response(array $payload, $httpCode = 200)
    {
        return $this->output
            ->set_status_header((int)$httpCode)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /**
     * Halaman utama modul Master Supplier.
     */
    public function index()
    {
        $this->supplierModel->ensure_schema();
        $this->changeLogModel->ensure_schema();

        $data['page_title'] = 'KARISMA - Master Supplier';
        $data['gudangid'] = 0;
        $data['can_manage'] = $this->can_manage_supplier();
        $data['summary'] = $this->supplierModel->summary_stats();
        $data['log_summary'] = $this->changeLogModel->get_summary_stats('master_supplier');

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/master/supplier/index.php', $data);
        $this->load->view('partial/main/footergdg.php', $data);
        $this->load->view('content/master/supplier/ajax_supplier.php', $data);
    }

    /**
     * Endpoint AJAX DataTables server-side untuk daftar Master Supplier.
     */
    public function ajax_list()
    {
        $draw = (int)$this->input->post('draw', true);
        $start = max(0, (int)$this->input->post('start', true));
        $length = (int)$this->input->post('length', true);
        if ($length <= 0 || $length > 200) {
            $length = 25;
        }

        $searchInput = $this->input->post('search', true);
        $search = '';
        if (is_array($searchInput) && isset($searchInput['value'])) {
            $search = trim((string)$searchInput['value']);
        } elseif (is_string($searchInput)) {
            $search = trim($searchInput);
        }
        $customSearch = trim((string)$this->input->post('q', true));
        if ($customSearch !== '') {
            $search = $customSearch;
        }

        $pengakuan = strtoupper(trim((string)$this->input->post('pengakuan_konsinyasi', true)));

        $columns = ['id_suplier', 'kd_suplier', 'nama_suplier', 'alamat_suplier', 'no_telpon', 'email', 'pengakuan_konsinyasi', 'jumlah_barang'];
        $orderInput = $this->input->post('order', true);
        $sortBy = 'nama_suplier';
        $sortDir = 'ASC';
        if (is_array($orderInput) && isset($orderInput[0])) {
            $colIdx = (int)($orderInput[0]['column'] ?? 2);
            $dir = strtoupper((string)($orderInput[0]['dir'] ?? 'ASC'));
            if (isset($columns[$colIdx]) && in_array($columns[$colIdx], ['id_suplier', 'kd_suplier', 'nama_suplier', 'email', 'pengakuan_konsinyasi', 'jumlah_barang'], true)) {
                $sortBy = $columns[$colIdx];
            }
            $sortDir = $dir === 'DESC' ? 'DESC' : 'ASC';
        }

        $rows = $this->supplierModel->get_all($search, $pengakuan, $length, $start, $sortBy, $sortDir);
        $total = $this->supplierModel->count_all();
        $filtered = $this->supplierModel->count_filtered($search, $pengakuan);

        return $this->json_response([
            'status'          => true,
            'draw'            => $draw,
            'recordsTotal'    => $total,
            'recordsFiltered' => $filtered,
            'data'            => $rows,
            'summary'         => $this->supplierModel->summary_stats(),
            'log_summary'     => $this->changeLogModel->get_summary_stats('master_supplier'),
        ]);
    }

    /**
     * Mengambil detail satu supplier beserta contoh barang terkait dan log perubahan terakhir.
     */
    public function ajax_detail($id = 0)
    {
        $id = (int)($id ?: $this->input->get_post('id', true));
        if ($id <= 0) {
            return $this->json_response([
                'status'  => false,
                'message' => 'ID supplier tidak valid.',
            ], 422);
        }

        $supplier = $this->supplierModel->get_by_id($id);
        if (!$supplier) {
            return $this->json_response([
                'status'  => false,
                'message' => 'Data supplier tidak ditemukan.',
            ], 404);
        }

        $deps = $this->supplierModel->check_dependencies($supplier);
        $sampleItems = $this->supplierModel->get_sample_items_by_kode($supplier['kd_suplier'], 8);
        $logs = $this->changeLogModel->get_logs([
            'module'    => 'master_supplier',
            'record_id' => $id,
        ], 15, 0, true);

        return $this->json_response([
            'status'       => true,
            'data'         => $supplier,
            'dependencies' => $deps,
            'sample_items' => $sampleItems,
            'logs'         => $logs,
        ]);
    }

    /**
     * Menyimpan supplier baru dan mencatat log perubahan CREATE.
     */
    public function ajax_store()
    {
        if (!$this->can_manage_supplier()) {
            return $this->json_response([
                'status'  => false,
                'message' => 'Akses Anda tidak diizinkan untuk menambah Master Supplier.',
            ], 403);
        }

        $payload = $this->collect_payload();
        $validationError = $this->validate_payload($payload, 0);
        if ($validationError !== null) {
            return $this->json_response([
                'status'  => false,
                'message' => $validationError,
            ], 422);
        }

        $newId = $this->supplierModel->store($payload);
        if ($newId <= 0) {
            return $this->json_response([
                'status'  => false,
                'message' => 'Gagal menyimpan data supplier ke database.',
            ], 500);
        }

        $afterData = $this->supplierModel->get_raw_by_id($newId);
        $actor = $this->changeLogModel->web_actor_context();
        $note = trim((string)$this->input->post('note', true));
        $this->changeLogModel->record(array_merge($actor, [
            'module'      => 'master_supplier',
            'action'      => 'CREATE',
            'record_id'   => $newId,
            'record_code' => $afterData['kd_suplier'] ?? $payload['kd_suplier'],
            'record_name' => $afterData['nama_suplier'] ?? $payload['nama_suplier'],
            'before_data' => null,
            'after_data'  => $afterData,
            'note'        => $note !== '' ? $note : 'Tambah master supplier melalui web ERP',
        ]));

        return $this->json_response([
            'status'  => true,
            'message' => 'Data supplier berhasil disimpan.',
            'data'    => $this->supplierModel->get_by_id($newId),
        ], 201);
    }

    /**
     * Memperbarui data supplier dan mencatat log perubahan UPDATE.
     */
    public function ajax_update()
    {
        if (!$this->can_manage_supplier()) {
            return $this->json_response([
                'status'  => false,
                'message' => 'Akses Anda tidak diizinkan untuk mengubah Master Supplier.',
            ], 403);
        }

        $id = (int)$this->input->post('id', true);
        if ($id <= 0) {
            return $this->json_response([
                'status'  => false,
                'message' => 'ID supplier tidak valid.',
            ], 422);
        }

        $beforeData = $this->supplierModel->get_raw_by_id($id);
        if (!$beforeData) {
            return $this->json_response([
                'status'  => false,
                'message' => 'Data supplier tidak ditemukan.',
            ], 404);
        }

        $payload = $this->collect_payload();
        $validationError = $this->validate_payload($payload, $id);
        if ($validationError !== null) {
            return $this->json_response([
                'status'  => false,
                'message' => $validationError,
            ], 422);
        }

        $ok = $this->supplierModel->update($id, $payload);
        if (!$ok) {
            return $this->json_response([
                'status'  => false,
                'message' => 'Gagal memperbarui data supplier.',
            ], 500);
        }

        $afterData = $this->supplierModel->get_raw_by_id($id);
        $actor = $this->changeLogModel->web_actor_context();
        $note = trim((string)$this->input->post('note', true));
        $this->changeLogModel->record(array_merge($actor, [
            'module'      => 'master_supplier',
            'action'      => 'UPDATE',
            'record_id'   => $id,
            'record_code' => $afterData['kd_suplier'] ?? $payload['kd_suplier'],
            'record_name' => $afterData['nama_suplier'] ?? $payload['nama_suplier'],
            'before_data' => $beforeData,
            'after_data'  => $afterData,
            'note'        => $note !== '' ? $note : 'Perubahan master supplier melalui web ERP',
        ]));

        return $this->json_response([
            'status'  => true,
            'message' => 'Data supplier berhasil diperbarui.',
            'data'    => $this->supplierModel->get_by_id($id),
        ]);
    }

    /**
     * Menghapus data supplier dengan pengecekan relasi serta pencatatan log DELETE.
     */
    public function ajax_delete()
    {
        if (!$this->can_manage_supplier()) {
            return $this->json_response([
                'status'  => false,
                'message' => 'Akses Anda tidak diizinkan untuk menghapus Master Supplier.',
            ], 403);
        }

        $id = (int)$this->input->post('id', true);
        $force = (int)$this->input->post('force', true) === 1;
        $note = trim((string)$this->input->post('note', true));

        if ($id <= 0) {
            return $this->json_response([
                'status'  => false,
                'message' => 'ID supplier tidak valid.',
            ], 422);
        }

        $beforeData = $this->supplierModel->get_raw_by_id($id);
        if (!$beforeData) {
            return $this->json_response([
                'status'  => false,
                'message' => 'Data supplier tidak ditemukan.',
            ], 404);
        }

        $deps = $this->supplierModel->check_dependencies($beforeData);
        if (!empty($deps['has_relation']) && !$force) {
            return $this->json_response([
                'status'         => false,
                'requires_force' => true,
                'dependencies'   => $deps,
                'message'        => 'Supplier ini masih terhubung dengan ' . $deps['barang_count'] . ' data barang dan ' . $deps['po_count'] . ' data PO. Konfirmasi penghapusan paksa jika tetap ingin menghapus.',
            ], 409);
        }

        $ok = $this->supplierModel->delete($id);
        if (!$ok) {
            return $this->json_response([
                'status'  => false,
                'message' => 'Gagal menghapus data supplier.',
            ], 500);
        }

        $actor = $this->changeLogModel->web_actor_context();
        $this->changeLogModel->record(array_merge($actor, [
            'module'      => 'master_supplier',
            'action'      => 'DELETE',
            'record_id'   => $id,
            'record_code' => $beforeData['kd_suplier'] ?? '',
            'record_name' => $beforeData['nama_suplier'] ?? '',
            'before_data' => $beforeData,
            'after_data'  => null,
            'note'        => $note !== '' ? $note : ($force ? 'Hapus paksa master supplier melalui web ERP' : 'Hapus master supplier melalui web ERP'),
        ]));

        return $this->json_response([
            'status'  => true,
            'message' => 'Data supplier berhasil dihapus dan dicatat ke log perubahan.',
        ]);
    }

    /**
     * Mengambil log perubahan modul Master Supplier.
     */
    public function ajax_logs()
    {
        $recordId = (int)$this->input->get('record_id', true);
        $limit = (int)$this->input->get('limit', true);
        if ($limit <= 0 || $limit > 100) {
            $limit = 30;
        }

        $filters = ['module' => 'master_supplier'];
        if ($recordId > 0) {
            $filters['record_id'] = $recordId;
        }

        $logs = $this->changeLogModel->get_logs($filters, $limit, 0, true);
        return $this->json_response([
            'status' => true,
            'total'  => $this->changeLogModel->count_logs($filters),
            'data'   => $logs,
        ]);
    }

    private function collect_payload()
    {
        $pengakuan = strtoupper(trim((string)$this->input->post('pengakuan_konsinyasi', true)));
        if (!in_array($pengakuan, ['SAAT_LPB', 'SAAT_TERJUAL'], true)) {
            $pengakuan = 'SAAT_LPB';
        }

        return [
            'kd_suplier'           => strtoupper(trim((string)$this->input->post('kd_suplier', true))),
            'nama_suplier'         => trim((string)$this->input->post('nama_suplier', true)),
            'alamat_suplier'       => trim((string)$this->input->post('alamat_suplier', true)),
            'no_telpon'            => trim((string)$this->input->post('no_telpon', true)),
            'no_fax'               => trim((string)$this->input->post('no_fax', true)),
            'email'                => trim((string)$this->input->post('email', true)),
            'gbr_logo'             => trim((string)$this->input->post('gbr_logo', true)),
            'pengakuan_konsinyasi' => $pengakuan,
        ];
    }

    private function validate_payload(array $payload, $excludeId = 0)
    {
        if ($payload['kd_suplier'] === '') {
            return 'Kode supplier wajib diisi.';
        }
        if (mb_strlen($payload['kd_suplier']) > 50) {
            return 'Kode supplier maksimal 50 karakter.';
        }
        if ($payload['nama_suplier'] === '') {
            return 'Nama supplier wajib diisi.';
        }
        if ($payload['email'] !== '' && $payload['email'] !== '-' && !filter_var($payload['email'], FILTER_VALIDATE_EMAIL)) {
            return 'Format alamat email tidak valid.';
        }
        if ($this->supplierModel->get_by_kode($payload['kd_suplier'], $excludeId)) {
            return 'Kode supplier "' . $payload['kd_suplier'] . '" sudah terdaftar pada supplier lain.';
        }

        return null;
    }
}
