<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Controller C_ApiMasterSupplier
 * Menyediakan endpoint REST API v1 untuk CRUD Master Supplier (tbpo_suplier),
 * audit log supplier, serta endpoint gabungan /api/v1/change-logs.
 */
class C_ApiMasterSupplier extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->library('Api_auth_service');
        $this->load->model('M_MasterSupplier', 'supplierModel');
        $this->load->model('M_MasterChangeLog', 'changeLogModel');

        $this->api_auth_service->apply_cors();
    }

    /**
     * Dispatcher untuk /api/v1/master-supplier (GET daftar, POST tambah baru).
     */
    public function index()
    {
        $method = $this->api_auth_service->get_http_method();

        if ($method === 'GET') {
            $actor = $this->api_auth_service->authenticate('master_supplier:read');
            if (!$actor) {
                return;
            }
            return $this->handle_list();
        }

        if ($method === 'POST') {
            $actor = $this->api_auth_service->authenticate('master_supplier:write');
            if (!$actor) {
                return;
            }
            return $this->handle_create($actor);
        }

        return $this->api_auth_service->json_response([
            'status'  => false,
            'message' => 'Metode HTTP "' . $method . '" tidak didukung pada endpoint ini. Gunakan GET atau POST.',
        ], 405);
    }

    /**
     * Dispatcher untuk /api/v1/master-supplier/{id} (GET detail, PUT/PATCH ubah, DELETE hapus).
     */
    public function item($id = null)
    {
        $id = (int)$id;
        if ($id <= 0) {
            return $this->api_auth_service->json_response([
                'status'  => false,
                'message' => 'Parameter ID supplier harus berupa bilangan bulat positif.',
            ], 400);
        }

        $method = $this->api_auth_service->get_http_method();

        if ($method === 'GET') {
            $actor = $this->api_auth_service->authenticate('master_supplier:read');
            if (!$actor) {
                return;
            }
            return $this->handle_detail($id);
        }

        if ($method === 'PUT' || $method === 'PATCH') {
            $actor = $this->api_auth_service->authenticate('master_supplier:write');
            if (!$actor) {
                return;
            }
            return $this->handle_update($id, $actor, $method === 'PATCH');
        }

        if ($method === 'DELETE') {
            $actor = $this->api_auth_service->authenticate('master_supplier:write');
            if (!$actor) {
                return;
            }
            return $this->handle_delete($id, $actor);
        }

        return $this->api_auth_service->json_response([
            'status'  => false,
            'message' => 'Metode HTTP "' . $method . '" tidak didukung. Gunakan GET, PUT, PATCH, atau DELETE.',
        ], 405);
    }

    /**
     * GET /api/v1/master-supplier/kode/{kd_suplier}
     */
    public function by_kode($kdSuplier = null)
    {
        if ($this->api_auth_service->get_http_method() !== 'GET') {
            return $this->api_auth_service->json_response([
                'status'  => false,
                'message' => 'Metode HTTP tidak diizinkan. Gunakan GET.',
            ], 405);
        }

        $actor = $this->api_auth_service->authenticate('master_supplier:read');
        if (!$actor) {
            return;
        }

        $kode = trim(rawurldecode((string)$kdSuplier));
        if ($kode === '') {
            return $this->api_auth_service->json_response([
                'status'  => false,
                'message' => 'Parameter kd_suplier wajib diisi.',
            ], 400);
        }

        $row = $this->supplierModel->get_by_kode($kode);
        if (!$row) {
            return $this->api_auth_service->json_response([
                'status'  => false,
                'message' => 'Supplier dengan kode "' . $kode . '" tidak ditemukan.',
            ], 404);
        }

        $detail = $this->supplierModel->get_by_id((int)$row['id']);
        return $this->api_auth_service->json_response([
            'status' => true,
            'data'   => $detail,
        ]);
    }

    /**
     * GET /api/v1/master-supplier/logs dan /api/v1/master-supplier/{id}/logs
     */
    public function logs($id = null)
    {
        if ($this->api_auth_service->get_http_method() !== 'GET') {
            return $this->api_auth_service->json_response([
                'status'  => false,
                'message' => 'Metode HTTP tidak diizinkan. Gunakan GET.',
            ], 405);
        }

        $actor = $this->api_auth_service->authenticate('master_supplier:read');
        if (!$actor) {
            return;
        }

        $page = max(1, (int)$this->input->get('page', true));
        $perPage = (int)$this->input->get('per_page', true);
        if ($perPage <= 0) {
            $perPage = 25;
        }
        $perPage = min(200, $perPage);
        $offset = ($page - 1) * $perPage;

        $filters = [
            'module'      => 'master_supplier',
            'action'      => $this->input->get('action', true),
            'source'      => $this->input->get('source', true),
            'record_code' => $this->input->get('kd_suplier', true),
            'date_from'   => $this->input->get('date_from', true),
            'date_to'     => $this->input->get('date_to', true),
            'q'           => $this->input->get('q', true),
        ];

        if ($id !== null && (int)$id > 0) {
            $filters['record_id'] = (int)$id;
        }

        $rows = $this->changeLogModel->get_logs($filters, $perPage, $offset, true);
        $total = $this->changeLogModel->count_logs($filters);

        return $this->api_auth_service->json_response([
            'status' => true,
            'meta'   => [
                'page'        => $page,
                'per_page'    => $perPage,
                'total'       => $total,
                'total_pages' => $perPage > 0 ? (int)ceil($total / $perPage) : 1,
            ],
            'data'   => $rows,
        ]);
    }

    /**
     * GET /api/v1/change-logs
     * Audit log gabungan untuk modul Master Barang dan Master Supplier.
     */
    public function all_change_logs()
    {
        if ($this->api_auth_service->get_http_method() !== 'GET') {
            return $this->api_auth_service->json_response([
                'status'  => false,
                'message' => 'Metode HTTP tidak diizinkan. Gunakan GET.',
            ], 405);
        }

        $actor = $this->api_auth_service->authenticate('master_barang:read|master_supplier:read');
        if (!$actor) {
            return;
        }

        $page = max(1, (int)$this->input->get('page', true));
        $perPage = (int)$this->input->get('per_page', true);
        if ($perPage <= 0) {
            $perPage = 25;
        }
        $perPage = min(200, $perPage);
        $offset = ($page - 1) * $perPage;

        $filters = [
            'module'      => $this->input->get('module', true),
            'action'      => $this->input->get('action', true),
            'source'      => $this->input->get('source', true),
            'record_id'   => $this->input->get('record_id', true),
            'record_code' => $this->input->get('record_code', true),
            'date_from'   => $this->input->get('date_from', true),
            'date_to'     => $this->input->get('date_to', true),
            'q'           => $this->input->get('q', true),
        ];

        $rows = $this->changeLogModel->get_logs($filters, $perPage, $offset, true);
        $total = $this->changeLogModel->count_logs($filters);

        return $this->api_auth_service->json_response([
            'status'  => true,
            'summary' => $this->changeLogModel->get_summary_stats((string)($filters['module'] ?? '')),
            'meta'    => [
                'page'        => $page,
                'per_page'    => $perPage,
                'total'       => $total,
                'total_pages' => $perPage > 0 ? (int)ceil($total / $perPage) : 1,
            ],
            'data'    => $rows,
        ]);
    }

    private function handle_list()
    {
        $search = trim((string)($this->input->get('q', true) ?: $this->input->get('search', true)));
        $pengakuan = strtoupper(trim((string)$this->input->get('pengakuan_konsinyasi', true)));
        $sortBy = trim((string)($this->input->get('sort_by', true) ?: 'nama_suplier'));
        $sortDir = strtoupper(trim((string)($this->input->get('sort_dir', true) ?: 'ASC'))) === 'DESC' ? 'DESC' : 'ASC';

        $page = max(1, (int)$this->input->get('page', true));
        $perPage = (int)$this->input->get('per_page', true);
        if ($perPage <= 0) {
            $perPage = 20;
        }
        $perPage = min(200, $perPage);
        $offset = ($page - 1) * $perPage;

        $rows = $this->supplierModel->get_all($search, $pengakuan, $perPage, $offset, $sortBy, $sortDir);
        $total = $this->supplierModel->count_filtered($search, $pengakuan);

        return $this->api_auth_service->json_response([
            'status' => true,
            'meta'   => [
                'page'        => $page,
                'per_page'    => $perPage,
                'total'       => $total,
                'total_all'   => $this->supplierModel->count_all(),
                'total_pages' => $perPage > 0 ? (int)ceil($total / $perPage) : 1,
            ],
            'data'   => $rows,
        ]);
    }

    private function handle_detail($id)
    {
        $detail = $this->supplierModel->get_by_id($id);
        if (!$detail) {
            return $this->api_auth_service->json_response([
                'status'  => false,
                'message' => 'Data supplier dengan ID ' . $id . ' tidak ditemukan.',
            ], 404);
        }

        return $this->api_auth_service->json_response([
            'status'       => true,
            'data'         => $detail,
            'dependencies' => $this->supplierModel->check_dependencies($detail),
        ]);
    }

    private function handle_create(array $actor)
    {
        $parsed = $this->api_auth_service->get_request_payload();
        if (empty($parsed['ok'])) {
            return $this->api_auth_service->json_response([
                'status'  => false,
                'message' => $parsed['error'],
            ], 400);
        }

        $body = $parsed['data'];
        $payload = $this->build_payload($body, null);
        $validation = $this->validate_payload($payload, 0);
        if ($validation !== null) {
            return $this->api_auth_service->json_response([
                'status'  => false,
                'message' => $validation['message'],
            ], $validation['code']);
        }

        $newId = $this->supplierModel->store($payload);
        if ($newId <= 0) {
            return $this->api_auth_service->json_response([
                'status'  => false,
                'message' => 'Gagal menyimpan data supplier ke database.',
            ], 500);
        }

        $afterData = $this->supplierModel->get_raw_by_id($newId);
        $note = trim((string)($body['note'] ?? ($body['_note'] ?? '')));

        $logId = $this->changeLogModel->record([
            'module'          => 'master_supplier',
            'action'          => 'CREATE',
            'record_id'       => $newId,
            'record_code'     => $afterData['kd_suplier'] ?? $payload['kd_suplier'],
            'record_name'     => $afterData['nama_suplier'] ?? $payload['nama_suplier'],
            'source'          => 'API',
            'http_method'     => 'POST',
            'endpoint'        => uri_string(),
            'actor_type'      => $actor['actor_type'],
            'actor_id'        => $actor['actor_id'],
            'actor_name'      => $actor['actor_name'],
            'api_client_id'   => $actor['api_client_id'],
            'api_client_name' => $actor['api_client_name'],
            'ip_address'      => $actor['ip_address'],
            'user_agent'      => $actor['user_agent'],
            'before_data'     => null,
            'after_data'      => $afterData,
            'note'            => $note !== '' ? $note : 'Tambah master supplier via REST API',
        ]);

        return $this->api_auth_service->json_response([
            'status'  => true,
            'message' => 'Data supplier berhasil dibuat.',
            'log_id'  => $logId,
            'data'    => $this->supplierModel->get_by_id($newId),
        ], 201);
    }

    private function handle_update($id, array $actor, $isPatch = false)
    {
        $beforeData = $this->supplierModel->get_raw_by_id($id);
        if (!$beforeData) {
            return $this->api_auth_service->json_response([
                'status'  => false,
                'message' => 'Data supplier dengan ID ' . $id . ' tidak ditemukan.',
            ], 404);
        }

        $parsed = $this->api_auth_service->get_request_payload();
        if (empty($parsed['ok'])) {
            return $this->api_auth_service->json_response([
                'status'  => false,
                'message' => $parsed['error'],
            ], 400);
        }

        $body = $parsed['data'];
        if (empty($body)) {
            return $this->api_auth_service->json_response([
                'status'  => false,
                'message' => 'Request body tidak boleh kosong.',
            ], 422);
        }

        $payload = $this->build_payload($body, $isPatch ? $beforeData : null);
        $validation = $this->validate_payload($payload, $id);
        if ($validation !== null) {
            return $this->api_auth_service->json_response([
                'status'  => false,
                'message' => $validation['message'],
            ], $validation['code']);
        }

        $ok = $this->supplierModel->update($id, $payload);
        if (!$ok) {
            return $this->api_auth_service->json_response([
                'status'  => false,
                'message' => 'Gagal memperbarui data supplier.',
            ], 500);
        }

        $afterData = $this->supplierModel->get_raw_by_id($id);
        $note = trim((string)($body['note'] ?? ($body['_note'] ?? '')));

        $logId = $this->changeLogModel->record([
            'module'          => 'master_supplier',
            'action'          => 'UPDATE',
            'record_id'       => $id,
            'record_code'     => $afterData['kd_suplier'] ?? $payload['kd_suplier'],
            'record_name'     => $afterData['nama_suplier'] ?? $payload['nama_suplier'],
            'source'          => 'API',
            'http_method'     => $isPatch ? 'PATCH' : 'PUT',
            'endpoint'        => uri_string(),
            'actor_type'      => $actor['actor_type'],
            'actor_id'        => $actor['actor_id'],
            'actor_name'      => $actor['actor_name'],
            'api_client_id'   => $actor['api_client_id'],
            'api_client_name' => $actor['api_client_name'],
            'ip_address'      => $actor['ip_address'],
            'user_agent'      => $actor['user_agent'],
            'before_data'     => $beforeData,
            'after_data'      => $afterData,
            'note'            => $note !== '' ? $note : 'Update master supplier via REST API (' . ($isPatch ? 'PATCH' : 'PUT') . ')',
        ]);

        $logRow = $this->changeLogModel->get_by_id($logId);

        return $this->api_auth_service->json_response([
            'status'         => true,
            'message'        => 'Data supplier berhasil diperbarui.',
            'log_id'         => $logId,
            'changed_fields' => $logRow ? $logRow['changed_fields'] : [],
            'data'           => $this->supplierModel->get_by_id($id),
        ]);
    }

    private function handle_delete($id, array $actor)
    {
        $beforeData = $this->supplierModel->get_raw_by_id($id);
        if (!$beforeData) {
            return $this->api_auth_service->json_response([
                'status'  => false,
                'message' => 'Data supplier dengan ID ' . $id . ' tidak ditemukan.',
            ], 404);
        }

        $parsed = $this->api_auth_service->get_request_payload();
        $body = !empty($parsed['ok']) ? $parsed['data'] : [];
        $forceParam = $body['force'] ?? $this->input->get('force', true);
        $force = in_array(strtolower(trim((string)$forceParam)), ['1', 'true', 'yes'], true);
        $note = trim((string)($body['reason'] ?? ($body['note'] ?? ($this->input->get('reason', true) ?: $this->input->get('note', true)))));

        $deps = $this->supplierModel->check_dependencies($beforeData);
        if (!empty($deps['has_relation']) && !$force) {
            return $this->api_auth_service->json_response([
                'status'         => false,
                'error_code'     => 'SUPPLIER_HAS_DEPENDENCIES',
                'requires_force' => true,
                'dependencies'   => $deps,
                'message'        => 'Supplier masih terhubung dengan ' . $deps['barang_count'] . ' barang dan ' . $deps['po_count'] . ' PO. Tambahkan ?force=1 atau {"force":true} jika tetap ingin menghapus.',
            ], 409);
        }

        $ok = $this->supplierModel->delete($id);
        if (!$ok) {
            return $this->api_auth_service->json_response([
                'status'  => false,
                'message' => 'Gagal menghapus data supplier.',
            ], 500);
        }

        $logId = $this->changeLogModel->record([
            'module'          => 'master_supplier',
            'action'          => 'DELETE',
            'record_id'       => $id,
            'record_code'     => $beforeData['kd_suplier'] ?? '',
            'record_name'     => $beforeData['nama_suplier'] ?? '',
            'source'          => 'API',
            'http_method'     => 'DELETE',
            'endpoint'        => uri_string(),
            'actor_type'      => $actor['actor_type'],
            'actor_id'        => $actor['actor_id'],
            'actor_name'      => $actor['actor_name'],
            'api_client_id'   => $actor['api_client_id'],
            'api_client_name' => $actor['api_client_name'],
            'ip_address'      => $actor['ip_address'],
            'user_agent'      => $actor['user_agent'],
            'before_data'     => $beforeData,
            'after_data'      => null,
            'note'            => $note !== '' ? $note : ($force ? 'Hapus paksa master supplier via REST API' : 'Hapus master supplier via REST API'),
        ]);

        return $this->api_auth_service->json_response([
            'status'       => true,
            'message'      => 'Data supplier berhasil dihapus.',
            'log_id'       => $logId,
            'deleted_data' => $beforeData,
        ]);
    }

    private function build_payload(array $body, $existing = null)
    {
        $base = is_array($existing) ? $existing : [];
        $pick = function ($key, $default = '') use ($body, $base) {
            if (array_key_exists($key, $body)) {
                return $body[$key];
            }
            if (array_key_exists($key, $base)) {
                return $base[$key];
            }
            return $default;
        };

        $pengakuan = strtoupper(trim((string)$pick('pengakuan_konsinyasi', 'SAAT_LPB')));
        if ($pengakuan === '') {
            $pengakuan = 'SAAT_LPB';
        }

        return [
            'id_suplier'           => (int)$pick('id_suplier', 0),
            'kd_suplier'           => strtoupper(trim((string)$pick('kd_suplier', ''))),
            'nama_suplier'         => trim((string)$pick('nama_suplier', '')),
            'alamat_suplier'       => trim((string)$pick('alamat_suplier', '')),
            'no_telpon'            => trim((string)$pick('no_telpon', '')),
            'no_fax'               => trim((string)$pick('no_fax', '')),
            'email'                => trim((string)$pick('email', '')),
            'gbr_logo'             => trim((string)$pick('gbr_logo', '')),
            'pengakuan_konsinyasi' => $pengakuan,
        ];
    }

    private function validate_payload(array $payload, $excludeId = 0)
    {
        if ($payload['kd_suplier'] === '' || $payload['nama_suplier'] === '') {
            return ['code' => 422, 'message' => 'Field kd_suplier dan nama_suplier wajib diisi.'];
        }

        if (mb_strlen($payload['kd_suplier']) > 50) {
            return ['code' => 422, 'message' => 'kd_suplier maksimal 50 karakter.'];
        }

        if (!in_array($payload['pengakuan_konsinyasi'], ['SAAT_LPB', 'SAAT_TERJUAL'], true)) {
            return ['code' => 422, 'message' => 'pengakuan_konsinyasi harus bernilai SAAT_LPB atau SAAT_TERJUAL.'];
        }

        if ($payload['email'] !== '' && $payload['email'] !== '-' && !filter_var($payload['email'], FILTER_VALIDATE_EMAIL)) {
            return ['code' => 422, 'message' => 'Format alamat email tidak valid.'];
        }

        if ($this->supplierModel->get_by_kode($payload['kd_suplier'], $excludeId)) {
            return ['code' => 409, 'message' => 'Kode supplier "' . $payload['kd_suplier'] . '" sudah terdaftar pada supplier lain.'];
        }

        return null;
    }
}
