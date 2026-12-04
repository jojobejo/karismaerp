<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Controller C_ApiMasterBarang
 * Menyediakan endpoint REST API v1 untuk CRUD Master Barang (tbpo_barang),
 * pengecekan kesehatan layanan (/health), dan pembacaan audit log perubahan.
 */
class C_ApiMasterBarang extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->library('Api_auth_service');
        $this->load->model('M_Keuangan');
        $this->load->model('M_MasterChangeLog');
        $this->load->model('M_LaporanPurchasing');

        // Terapkan header CORS dan tangani preflight OPTIONS
        $this->api_auth_service->apply_cors();
    }

    /**
     * GET /api/v1/health
     * Endpoint publik untuk memeriksa status server dan kesiapan API.
     */
    public function health()
    {
        if ($this->api_auth_service->get_http_method() !== 'GET') {
            return $this->api_auth_service->json_response([
                'status'  => false,
                'message' => 'Metode HTTP tidak diizinkan. Gunakan GET.',
            ], 405);
        }

        return $this->api_auth_service->json_response([
            'status'      => true,
            'service'     => 'KARISMA ERP Master API',
            'version'     => 'v1',
            'timezone'    => 'Asia/Jakarta',
            'server_time' => date('Y-m-d H:i:s'),
            'endpoints'   => [
                'health'          => base_url('api/v1/health'),
                'master_barang'   => base_url('api/v1/master-barang'),
                'master_supplier' => base_url('api/v1/master-supplier'),
                'change_logs'     => base_url('api/v1/change-logs'),
                'docs'            => base_url('api_docs'),
            ],
        ]);
    }

    /**
     * Dispatcher untuk /api/v1/master-barang (GET daftar, POST tambah baru).
     */
    public function index()
    {
        $method = $this->api_auth_service->get_http_method();

        if ($method === 'GET') {
            $actor = $this->api_auth_service->authenticate('master_barang:read');
            if (!$actor) {
                return;
            }
            return $this->handle_list();
        }

        if ($method === 'POST') {
            $actor = $this->api_auth_service->authenticate('master_barang:write');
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
     * Dispatcher untuk /api/v1/master-barang/{id} (GET detail, PUT/PATCH ubah, DELETE hapus).
     */
    public function item($id = null)
    {
        $id = (int)$id;
        if ($id <= 0) {
            return $this->api_auth_service->json_response([
                'status'  => false,
                'message' => 'Parameter ID barang harus berupa bilangan bulat positif.',
            ], 400);
        }

        $method = $this->api_auth_service->get_http_method();

        if ($method === 'GET') {
            $actor = $this->api_auth_service->authenticate('master_barang:read');
            if (!$actor) {
                return;
            }
            return $this->handle_detail($id);
        }

        if ($method === 'PUT' || $method === 'PATCH') {
            $actor = $this->api_auth_service->authenticate('master_barang:write');
            if (!$actor) {
                return;
            }
            return $this->handle_update($id, $actor, $method === 'PATCH');
        }

        if ($method === 'DELETE') {
            $actor = $this->api_auth_service->authenticate('master_barang:write');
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
     * GET /api/v1/master-barang/kode/{kode_barang}
     */
    public function by_kode($kodeBarang = null)
    {
        if ($this->api_auth_service->get_http_method() !== 'GET') {
            return $this->api_auth_service->json_response([
                'status'  => false,
                'message' => 'Metode HTTP tidak diizinkan. Gunakan GET.',
            ], 405);
        }

        $actor = $this->api_auth_service->authenticate('master_barang:read');
        if (!$actor) {
            return;
        }

        $kode = trim(rawurldecode((string)$kodeBarang));
        if ($kode === '') {
            return $this->api_auth_service->json_response([
                'status'  => false,
                'message' => 'Parameter kode_barang wajib diisi.',
            ], 400);
        }

        $row = $this->M_Keuangan->master_barang_by_kode($kode);
        if (!$row) {
            return $this->api_auth_service->json_response([
                'status'  => false,
                'message' => 'Barang dengan kode "' . $kode . '" tidak ditemukan.',
            ], 404);
        }

        $detail = $this->M_Keuangan->master_barang_by_id((int)$row->id_barang);
        return $this->api_auth_service->json_response([
            'status' => true,
            'data'   => $detail,
        ]);
    }

    /**
     * GET /api/v1/master-barang/logs dan /api/v1/master-barang/{id}/logs
     */
    public function logs($id = null)
    {
        if ($this->api_auth_service->get_http_method() !== 'GET') {
            return $this->api_auth_service->json_response([
                'status'  => false,
                'message' => 'Metode HTTP tidak diizinkan. Gunakan GET.',
            ], 405);
        }

        $actor = $this->api_auth_service->authenticate('master_barang:read');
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
            'module'      => 'master_barang',
            'action'      => $this->input->get('action', true),
            'source'      => $this->input->get('source', true),
            'record_code' => $this->input->get('kode_barang', true),
            'date_from'   => $this->input->get('date_from', true),
            'date_to'     => $this->input->get('date_to', true),
            'q'           => $this->input->get('q', true),
        ];

        if ($id !== null && (int)$id > 0) {
            $filters['record_id'] = (int)$id;
        }

        $rows = $this->M_MasterChangeLog->get_logs($filters, $perPage, $offset, true);
        $total = $this->M_MasterChangeLog->count_logs($filters);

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

    private function handle_list()
    {
        $search = trim((string)($this->input->get('q', true) ?: $this->input->get('search', true)));
        $kelompokDagang = trim((string)$this->input->get('kelompok_dagang', true));
        $kdSuplier = trim((string)$this->input->get('kd_suplier', true));
        $isActive = strtoupper(trim((string)$this->input->get('is_active', true)));
        $isLot = strtoupper(trim((string)$this->input->get('is_lot', true)));
        $sortBy = trim((string)($this->input->get('sort_by', true) ?: 'kode_barang'));
        $sortDir = strtoupper(trim((string)($this->input->get('sort_dir', true) ?: 'ASC'))) === 'DESC' ? 'DESC' : 'ASC';

        $page = max(1, (int)$this->input->get('page', true));
        $perPage = (int)$this->input->get('per_page', true);
        if ($perPage <= 0) {
            $perPage = 20;
        }
        $perPage = min(200, $perPage);
        $offset = ($page - 1) * $perPage;

        $this->build_api_list_query($search, $kelompokDagang, $kdSuplier, $isActive, $isLot);
        $totalFiltered = (int)$this->db->count_all_results();

        $allowedSort = [
            'id_barang'       => 'a.id_barang',
            'kode_barang'     => 'a.kode_barang',
            'nama_barang'     => 'a.nama_barang',
            'kd_suplier'      => 'a.kd_suplier',
            'kelompok_dagang' => 'a.kelompok_dagang',
            'stock_minimum'   => 'a.stock_minimum',
        ];
        $orderCol = isset($allowedSort[$sortBy]) ? $allowedSort[$sortBy] : 'a.kode_barang';

        $this->build_api_list_query($search, $kelompokDagang, $kdSuplier, $isActive, $isLot);
        $this->db->order_by($orderCol, $sortDir);
        if ($orderCol !== 'a.id_barang') {
            $this->db->order_by('a.id_barang', 'ASC');
        }
        $this->db->limit($perPage, $offset);
        $rows = $this->db->get()->result_array();

        return $this->api_auth_service->json_response([
            'status' => true,
            'meta'   => [
                'page'        => $page,
                'per_page'    => $perPage,
                'total'       => $totalFiltered,
                'total_all'   => (int)$this->M_Keuangan->master_barang_count_all(),
                'total_pages' => $perPage > 0 ? (int)ceil($totalFiltered / $perPage) : 1,
            ],
            'data'   => $rows,
        ]);
    }

    private function build_api_list_query($search, $kelompokDagang, $kdSuplier, $isActive, $isLot)
    {
        $hasKelompokDagang = $this->db->field_exists('kelompok_dagang', 'tbpo_barang');
        $hasKelompokMaster = $this->db->table_exists('tbkeu_kelompok_dagang');
        $hasSuplierTable = $this->db->table_exists('tbpo_suplier');

        $select = "
            a.*,
            COALESCE(a.bhn_aktif, '') AS bahan_aktif,
        ";
        $select .= ($hasKelompokDagang && $hasKelompokMaster)
            ? "COALESCE(kd.DESKRIPSI, a.kelompok_dagang, '') AS kelompok_dagang_label,"
            : "COALESCE(a.kelompok_dagang, '') AS kelompok_dagang_label,";
        $select .= $hasSuplierTable
            ? "COALESCE(s.nama_suplier, a.kd_suplier, '') AS nama_suplier"
            : "COALESCE(a.kd_suplier, '') AS nama_suplier";

        $this->db->select($select, false);
        $this->db->from('tbpo_barang a');

        if ($hasSuplierTable) {
            $supplierSubquery = '(SELECT kd_suplier, MIN(nama_suplier) AS nama_suplier FROM tbpo_suplier GROUP BY kd_suplier)';
            $this->db->join($supplierSubquery . ' s', 's.kd_suplier = a.kd_suplier', 'left', false);
        }
        if ($hasKelompokDagang && $hasKelompokMaster) {
            $this->db->join('tbkeu_kelompok_dagang kd', 'CAST(kd.NOINDEX AS CHAR) = a.kelompok_dagang', 'left', false);
        }

        if ($search !== '') {
            $this->db->group_start();
            $this->db->like('a.kode_barang', $search);
            $this->db->or_like('a.nama_barang', $search);
            $this->db->or_like('a.kd_suplier', $search);
            $this->db->or_like('a.merk_barang', $search);
            $this->db->or_like('a.kelompok_barang', $search);
            $this->db->or_like('a.kategori_barang', $search);
            if ($hasSuplierTable) {
                $this->db->or_like('s.nama_suplier', $search);
            }
            $this->db->group_end();
        }

        if ($kelompokDagang !== '' && $hasKelompokDagang) {
            $this->db->where('a.kelompok_dagang', $kelompokDagang);
        }
        if ($kdSuplier !== '') {
            $this->db->where('a.kd_suplier', $kdSuplier);
        }
        if (in_array($isActive, ['T', 'F'], true)) {
            $this->db->where('a.is_active', $isActive);
        }
        if (in_array($isLot, ['T', 'F'], true)) {
            $this->db->where('a.is_lot', $isLot);
        }
    }

    private function handle_detail($id)
    {
        $detail = $this->M_Keuangan->master_barang_by_id($id);
        if (!$detail) {
            return $this->api_auth_service->json_response([
                'status'  => false,
                'message' => 'Data master barang dengan ID ' . $id . ' tidak ditemukan.',
            ], 404);
        }

        return $this->api_auth_service->json_response([
            'status' => true,
            'data'   => $detail,
        ]);
    }

    private function handle_create(array $actor)
    {
        $this->M_LaporanPurchasing->ensure_schema();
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

        $newId = $this->M_Keuangan->master_barang_store_with_id($payload);
        if ($newId <= 0) {
            return $this->api_auth_service->json_response([
                'status'  => false,
                'message' => 'Gagal menyimpan data master barang ke database.',
            ], 500);
        }

        $afterData = $this->M_Keuangan->master_barang_raw_by_id($newId);
        $note = trim((string)($body['note'] ?? ($body['_note'] ?? '')));

        $logId = $this->M_MasterChangeLog->record([
            'module'          => 'master_barang',
            'action'          => 'CREATE',
            'record_id'       => $newId,
            'record_code'     => $afterData['kode_barang'] ?? $payload['kode_barang'],
            'record_name'     => $afterData['nama_barang'] ?? $payload['nama_barang'],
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
            'note'            => $note !== '' ? $note : 'Tambah master barang via REST API',
        ]);

        return $this->api_auth_service->json_response([
            'status'  => true,
            'message' => 'Data master barang berhasil dibuat.',
            'log_id'  => $logId,
            'data'    => $this->M_Keuangan->master_barang_by_id($newId),
        ], 201);
    }

    private function handle_update($id, array $actor, $isPatch = false)
    {
        $this->M_LaporanPurchasing->ensure_schema();
        $beforeData = $this->M_Keuangan->master_barang_raw_by_id($id);
        if (!$beforeData) {
            return $this->api_auth_service->json_response([
                'status'  => false,
                'message' => 'Data master barang dengan ID ' . $id . ' tidak ditemukan.',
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

        $ok = $this->M_Keuangan->master_barang_update($id, $payload);
        if (!$ok) {
            return $this->api_auth_service->json_response([
                'status'  => false,
                'message' => 'Gagal memperbarui data master barang.',
            ], 500);
        }

        $afterData = $this->M_Keuangan->master_barang_raw_by_id($id);
        $note = trim((string)($body['note'] ?? ($body['_note'] ?? '')));

        $logId = $this->M_MasterChangeLog->record([
            'module'          => 'master_barang',
            'action'          => 'UPDATE',
            'record_id'       => $id,
            'record_code'     => $afterData['kode_barang'] ?? ($beforeData['kode_barang'] ?? ''),
            'record_name'     => $afterData['nama_barang'] ?? ($beforeData['nama_barang'] ?? ''),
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
            'note'            => $note !== '' ? $note : 'Update master barang via REST API (' . ($isPatch ? 'PATCH' : 'PUT') . ')',
        ]);

        $logRow = $this->M_MasterChangeLog->get_by_id($logId);

        return $this->api_auth_service->json_response([
            'status'         => true,
            'message'        => 'Data master barang berhasil diperbarui.',
            'log_id'         => $logId,
            'changed_fields' => $logRow ? $logRow['changed_fields'] : [],
            'data'           => $this->M_Keuangan->master_barang_by_id($id),
        ]);
    }

    private function handle_delete($id, array $actor)
    {
        $beforeData = $this->M_Keuangan->master_barang_raw_by_id($id);
        if (!$beforeData) {
            return $this->api_auth_service->json_response([
                'status'  => false,
                'message' => 'Data master barang dengan ID ' . $id . ' tidak ditemukan.',
            ], 404);
        }

        $parsed = $this->api_auth_service->get_request_payload();
        $body = !empty($parsed['ok']) ? $parsed['data'] : [];
        $note = trim((string)($body['reason'] ?? ($body['note'] ?? ($this->input->get('reason', true) ?: $this->input->get('note', true)))));

        $ok = $this->M_Keuangan->master_barang_delete($id);
        if (!$ok) {
            return $this->api_auth_service->json_response([
                'status'  => false,
                'message' => 'Gagal menghapus data master barang.',
            ], 500);
        }

        $logId = $this->M_MasterChangeLog->record([
            'module'          => 'master_barang',
            'action'          => 'DELETE',
            'record_id'       => $id,
            'record_code'     => $beforeData['kode_barang'] ?? '',
            'record_name'     => $beforeData['nama_barang'] ?? '',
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
            'note'            => $note !== '' ? $note : 'Hapus master barang via REST API',
        ]);

        return $this->api_auth_service->json_response([
            'status'       => true,
            'message'      => 'Data master barang berhasil dihapus.',
            'log_id'       => $logId,
            'deleted_data' => $beforeData,
        ]);
    }

    /**
     * Membangun payload lengkap yang kompatibel dengan M_Keuangan::master_barang_store_with_id / update.
     * Jika $existing diberikan (mode PATCH), field yang tidak dikirim mempertahankan nilai sebelumnya.
     */
    private function build_payload(array $body, $existing = null)
    {
        $base = is_array($existing) ? $existing : [];

        $pick = function ($key, $default = '', $altKey = null) use ($body, $base) {
            if (array_key_exists($key, $body)) {
                return $body[$key];
            }
            if ($altKey !== null && array_key_exists($altKey, $body)) {
                return $body[$altKey];
            }
            if ($altKey !== null && array_key_exists($altKey, $base)) {
                return $base[$altKey];
            }
            if (array_key_exists($key, $base)) {
                return $base[$key];
            }
            return $default;
        };

        $tf = function ($val, $default = 'T') {
            if ($val === null || $val === '') {
                return $default;
            }
            $norm = strtoupper(trim((string)$val));
            return in_array($norm, ['T', '1', 'TRUE', 'Y', 'YES'], true) ? 'T' : 'F';
        };

        $rawNoteBarang = strtoupper(trim((string)$pick('note_barang', '')));
        $noteBarang = in_array($rawNoteBarang, ['DEAD_STOCK', 'SLOW_MOVING'], true) ? $rawNoteBarang : '';

        $rawNotepo = strtoupper(trim((string)$pick('notepo', '')));
        $notepo = in_array($rawNotepo, ['SP', 'TP'], true) ? $rawNotepo : '';

        // Jika HPP tidak dikirim saat POST, default ke hpp_average = T
        $hppAvg = $tf($pick('hpp_average', empty($base) ? 'T' : 'T'), 'T');
        $hppFifo = $tf($pick('hpp_fifo', 'F'), 'F');
        $hppLifo = $tf($pick('hpp_lifo', 'F'), 'F');

        // Jika pada PATCH user mengirim salah satu HPP sebagai 'T', otomatis set dua lainnya ke 'F'
        if (is_array($existing)) {
            $sentHpp = [];
            foreach (['hpp_average', 'hpp_fifo', 'hpp_lifo'] as $hk) {
                if (array_key_exists($hk, $body) && $tf($body[$hk], 'F') === 'T') {
                    $sentHpp[] = $hk;
                }
            }
            if (count($sentHpp) === 1) {
                $hppAvg = $sentHpp[0] === 'hpp_average' ? 'T' : 'F';
                $hppFifo = $sentHpp[0] === 'hpp_fifo' ? 'T' : 'F';
                $hppLifo = $sentHpp[0] === 'hpp_lifo' ? 'T' : 'F';
            }
        }

        return [
            'kode_barang'               => trim((string)$pick('kode_barang', '')),
            'kd_suplier'                => trim((string)$pick('kd_suplier', '')),
            'nama_barang'               => trim((string)$pick('nama_barang', '')),
            'bahan_aktif'               => trim((string)$pick('bahan_aktif', '', 'bhn_aktif')),
            'satuan'                    => trim((string)$pick('satuan', '')),
            'produsen'                  => trim((string)$pick('produsen', '')),
            'spesifikasi_merk'          => trim((string)$pick('spesifikasi_merk', '')),
            'golongan'                  => trim((string)$pick('golongan', '')),
            'kelompok'                  => trim((string)$pick('kelompok', '')),
            'komposisi'                 => trim((string)$pick('komposisi', '')),
            'grup'                      => trim((string)$pick('grup', '')),
            'stock_minimum'             => (int)$pick('stock_minimum', 0),
            'merk_barang'               => trim((string)$pick('merk_barang', '')),
            'kelompok_dagang'           => trim((string)$pick('kelompok_dagang', '')),
            'kelompok_barang'           => trim((string)$pick('kelompok_barang', '')),
            'kategori_barang'           => trim((string)$pick('kategori_barang', '')),
            'produk_fokus'              => trim((string)$pick('produk_fokus', '')),
            'kotak'                     => (int)$pick('kotak', 0),
            'pcs'                       => (int)$pick('pcs', 0),
            'dus'                       => (int)$pick('dus', 0),
            'berat'                     => (float)$pick('berat', 0),
            'isi'                       => (float)$pick('isi', 0),
            'kemasan'                   => (float)$pick('kemasan', 0),
            'is_active'                 => $tf($pick('is_active', 'T'), 'T'),
            'is_lot'                    => $tf($pick('is_lot', 'F'), 'F'),
            'is_inventori'              => $tf($pick('is_inventori', 'T'), 'T'),
            'is_beli'                   => $tf($pick('is_beli', 'T'), 'T'),
            'is_jual'                   => $tf($pick('is_jual', 'T'), 'T'),
            'hpp_average'               => $hppAvg,
            'hpp_fifo'                  => $hppFifo,
            'hpp_lifo'                  => $hppLifo,
            'kode_akun_harga_pokok'     => trim((string)$pick('kode_akun_harga_pokok', '51030')) ?: '51030',
            'kode_akun_penjualan'       => trim((string)$pick('kode_akun_penjualan', '41032')) ?: '41032',
            'kode_akun_persediaan'      => trim((string)$pick('kode_akun_persediaan', '14030')) ?: '14030',
            'kode_akun_pengiriman_beli' => trim((string)$pick('kode_akun_pengiriman_beli', '51032')) ?: '51032',
            'kode_akun_pengiriman_jual' => trim((string)$pick('kode_akun_pengiriman_jual', '64030')) ?: '64030',
            'kode_akun_retur_penjualan' => trim((string)$pick('kode_akun_retur_penjualan', '41034')) ?: '41034',
            'note_barang'               => $noteBarang,
            'notepo'                    => $notepo,
            '_include_purchasing_fields' => true,
        ];
    }

    private function validate_payload(array $payload, $excludeId = 0)
    {
        if ($payload['kode_barang'] === '' || $payload['nama_barang'] === '' || $payload['kd_suplier'] === '') {
            return ['code' => 422, 'message' => 'Field kode_barang, nama_barang, dan kd_suplier wajib diisi.'];
        }

        if (mb_strlen($payload['kode_barang']) > 25) {
            return ['code' => 422, 'message' => 'kode_barang maksimal 25 karakter.'];
        }

        if ($this->M_Keuangan->master_barang_by_kode($payload['kode_barang'], $excludeId)) {
            return ['code' => 409, 'message' => 'Kode barang "' . $payload['kode_barang'] . '" sudah terdaftar pada data lain.'];
        }

        if ($payload['kelompok_dagang'] !== '' && !$this->M_Keuangan->master_barang_kelompok_dagang_exists($payload['kelompok_dagang'])) {
            return ['code' => 422, 'message' => 'kelompok_dagang tidak valid atau tidak terdaftar di tbkeu_kelompok_dagang.'];
        }

        $hppChecked = 0;
        foreach (['hpp_average', 'hpp_fifo', 'hpp_lifo'] as $hppField) {
            if ($payload[$hppField] === 'T') {
                $hppChecked++;
            }
        }
        if ($hppChecked !== 1) {
            return ['code' => 422, 'message' => 'Metode HPP wajib memilih tepat satu bernilai "T": hpp_average, hpp_fifo, atau hpp_lifo.'];
        }

        $akunMap = [
            'kode_akun_harga_pokok'     => 'Harga Pokok',
            'kode_akun_penjualan'       => 'Penjualan',
            'kode_akun_persediaan'      => 'Persediaan',
            'kode_akun_pengiriman_beli' => 'Pengiriman Beli',
            'kode_akun_pengiriman_jual' => 'Pengiriman Jual',
            'kode_akun_retur_penjualan' => 'Retur Penjualan',
        ];
        foreach ($akunMap as $field => $label) {
            if (!$this->M_Keuangan->master_barang_akun_exists($payload[$field])) {
                return ['code' => 422, 'message' => 'Kode akun ' . $label . ' (' . $payload[$field] . ') tidak valid.'];
            }
        }

        return null;
    }
}
