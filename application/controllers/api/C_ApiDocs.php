<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Controller C_ApiDocs
 * Modul Dokumentasi API Interaktif, Panduan Integrasi, Audit Log Viewer,
 * Manajemen API Key, dan Generator Postman Collection v2.1.
 */
class C_ApiDocs extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('M_ApiClient', 'apiClientModel');
        $this->load->model('M_MasterChangeLog', 'changeLogModel');
        $this->load->helper(['url', 'form']);

        $this->guard();
    }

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

        // Batasi akses modul API & Dokumentasi hanya untuk Strict Admin
        $this->load->model('M_Dashboard');
        if (!$this->M_Dashboard->is_strict_admin()) {
            $acceptHeader = strtolower((string)$this->input->get_request_header('Accept', true));
            $isAjax = $this->input->is_ajax_request() || strpos($acceptHeader, 'application/json') !== false;
            if ($isAjax) {
                while (ob_get_level()) {
                    ob_end_clean();
                }
                $this->output
                    ->set_status_header(403)
                    ->set_content_type('application/json', 'utf-8')
                    ->set_output(json_encode([
                        'status'  => false,
                        'message' => 'Akses ditolak. Modul API & Dokumentasi hanya dapat diakses oleh Admin.',
                    ]))
                    ->_display();
                exit;
            }

            $this->render_admin_only_forbidden();
            exit;
        }
    }

    /**
     * Menampilkan halaman 403 Forbidden jika user non-admin mengakses /api_docs langsung.
     */
    private function render_admin_only_forbidden()
    {
        $dashboardUrl = base_url('dashboard');
        http_response_code(403);
        echo '<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Akses Khusus Admin - KARISMA ERP</title>
    <style>
        body { margin: 0; font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif; background: #f1f5f9; color: #1e293b; display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 20px; }
        .lock-card { max-width: 480px; width: 100%; background: #fff; border-radius: 16px; padding: 36px 32px; text-align: center; box-shadow: 0 20px 45px rgba(15, 23, 42, .12); border: 1px solid #e2e8f0; }
        .lock-icon { width: 82px; height: 82px; margin: 0 auto 20px; border-radius: 50%; background: #fee2e2; color: #dc2626; display: flex; align-items: center; justify-content: center; font-size: 36px; }
        h1 { margin: 0 0 10px; font-size: 24px; color: #0f172a; }
        p { margin: 0 0 24px; color: #475569; line-height: 1.6; font-size: 15px; }
        .btn-back { display: inline-block; background: #127fad; color: #fff; text-decoration: none; font-weight: 700; padding: 12px 24px; border-radius: 10px; transition: background .2s ease; }
        .btn-back:hover { background: #0d668c; }
    </style>
</head>
<body>
    <div class="lock-card">
        <div class="lock-icon">&#128274;</div>
        <h1>Akses Khusus Admin</h1>
        <p>Maaf, modul <strong>API &amp; Dokumentasi</strong> hanya dapat diakses oleh akun <strong>Administrator</strong>.</p>
        <a href="' . htmlspecialchars($dashboardUrl, ENT_QUOTES, 'UTF-8') . '" class="btn-back">Kembali ke Dashboard</a>
    </div>
</body>
</html>';
    }

    /**
     * Hanya Strict Admin yang diperbolehkan mengakses & mengelola API Key.
     */
    private function can_manage_api_keys()
    {
        return $this->M_Dashboard->is_strict_admin();
    }

    private function json_response(array $payload, $httpCode = 200)
    {
        return $this->output
            ->set_status_header((int)$httpCode)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /**
     * Daftar profil environment API yang tersedia (Lokal & Production).
     */
    private function get_environment_profiles()
    {
        $localBaseUrl = rtrim(base_url('api/v1'), '/');
        $prodBaseUrl  = 'https://kiuaccdev.karismaerp.com/api/v1';

        return [
            'local' => [
                'key'         => 'local',
                'label'       => 'Lokal (Development)',
                'short_label' => 'Lokal',
                'base_url'    => $localBaseUrl,
                'badge_class' => 'badge-info',
                'description' => 'Server lokal / development saat ini untuk pengujian internal.',
            ],
            'production' => [
                'key'         => 'production',
                'label'       => 'Production (kiuaccdev.karismaerp.com)',
                'short_label' => 'Production',
                'base_url'    => $prodBaseUrl,
                'badge_class' => 'badge-danger',
                'description' => 'Server live production pada subdomain https://kiuaccdev.karismaerp.com.',
            ],
        ];
    }

    /**
     * Menentukan environment aktif berdasarkan input, session, atau host saat ini.
     */
    private function resolve_active_environment($requestedEnv = null)
    {
        $profiles = $this->get_environment_profiles();
        $requested = strtolower(trim((string)$requestedEnv));
        if ($requested !== '' && isset($profiles[$requested])) {
            return $requested;
        }

        $sessionEnv = strtolower(trim((string)$this->session->userdata('api_docs_env')));
        if ($sessionEnv !== '' && isset($profiles[$sessionEnv])) {
            return $sessionEnv;
        }

        $httpHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
        if (strpos($httpHost, 'kiuaccdev.karismaerp.com') !== false || (defined('ENVIRONMENT') && ENVIRONMENT === 'production')) {
            return 'production';
        }

        return 'local';
    }

    /**
     * Halaman utama Portal Dokumentasi API.
     */
    public function index()
    {
        $this->apiClientModel->ensure_schema();
        $this->changeLogModel->ensure_schema();

        $canManageKeys = $this->can_manage_api_keys();
        $clients = $this->apiClientModel->get_all();
        $defaultTestKey = '';
        foreach ($clients as $c) {
            if ((int)$c['is_active'] === 1) {
                $defaultTestKey = $c['api_key'];
                break;
            }
        }

        $envProfiles = $this->get_environment_profiles();
        $activeEnv   = $this->resolve_active_environment($this->input->get('env', true));

        $data['page_title'] = 'KARISMA - Dokumentasi API & Log Perubahan';
        $data['gudangid'] = 0;
        $data['env_profiles'] = $envProfiles;
        $data['active_env'] = $activeEnv;
        $data['api_base_url'] = $envProfiles[$activeEnv]['base_url'];
        $data['can_manage_keys'] = $canManageKeys;
        $data['clients'] = $canManageKeys ? $clients : [];
        $data['default_test_key'] = $canManageKeys ? $defaultTestKey : '';
        $data['log_summary'] = $this->changeLogModel->get_summary_stats();
        $data['endpoint_groups'] = $this->build_endpoint_catalog();
        $data['actor_default_name'] = trim((string)($this->session->userdata('nama') ?: $this->session->userdata('username') ?: 'Developer'));

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/api/docs/index.php', $data);
        $this->load->view('partial/main/footergdg.php', $data);
        $this->load->view('content/api/docs/ajax_docs.php', $data);
    }

    /** Halaman monitoring konfigurasi integrasi PO komersil; hanya membaca status dan skema. */
    public function po_integration()
    {
        $connectionTest = null;
        if (strtoupper($this->input->method()) === 'POST' && $this->input->post('action') === 'test_source_connection') {
            $connectionTest = $this->test_po_source_connection();
        }
        $this->config->load('po_integration');
        $this->load->model('Api/M_PoSync');
        $this->load->model('Api/M_PoSyncEvent');
        $this->load->model('Api/M_PoSyncJob');
        $debug = $this->db->db_debug;
        $this->db->db_debug = false;
        $scanMissing = $eventMissing = [];
        $worker = ['status' => false, 'job_state' => 'UNAVAILABLE', 'message' => 'Monitoring belum dapat dibaca.'];
        try {
            $scanMissing = $this->M_PoSync->checkReadiness();
            $eventMissing = $this->M_PoSyncEvent->checkReadiness();
            $worker = $this->M_PoSyncJob->health();
        } catch (Throwable $error) {
            log_message('error', 'Halaman API Integrasi PO: ' . $error->getMessage());
        } finally {
            $this->db->db_debug = $debug;
        }
        $data = [
            'page_title' => 'API Integrasi PO - KARISMA ERP',
            'source_system' => (string)$this->config->item('po_source_system'),
            'source_url' => (string)$this->config->item('po_source_url'),
            'event_url' => (string)$this->config->item('po_event_api_url'),
            'sync_mode' => (string)$this->config->item('po_sync_mode'),
            'sync_enabled' => $this->config->item('po_sync_enabled') === true,
            'min_source_id' => (string)$this->config->item('po_sync_min_source_id'),
            'api_key_configured' => trim((string)$this->config->item('po_api_key')) !== '',
            'scan_missing' => $scanMissing,
            'event_missing' => $eventMissing,
            'worker' => $worker,
            'connection_test' => $connectionTest,
        ];
        $this->output->set_header('Cache-Control: no-store');
        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/api/docs/po_integration.php', $data);
        $this->load->view('partial/main/footergdg.php', $data);
    }

    /** Memeriksa GET status di sumber KIUPO tanpa mengambil atau mengubah event antrean. */
    private function test_po_source_connection()
    {
        $this->config->load('po_integration');
        $base = rtrim(trim((string)$this->config->item('po_event_api_url')), '/');
        $key = trim((string)$this->config->item('po_api_key'));
        $parts = parse_url($base);
        $path = rtrim((string)($parts['path'] ?? ''), '/');
        $local = in_array(strtolower((string)($parts['host'] ?? '')), ['localhost', '127.0.0.1', '::1'], true);
        if (!$parts || empty($parts['scheme']) || empty($parts['host']) || !in_array(strtolower($parts['scheme']), ['http', 'https'], true)
            || (strtolower($parts['scheme']) === 'http' && !$local) || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['query']) || isset($parts['fragment']) || !preg_match('~/api/v1/po-change-queue$~', $path)) {
            return ['ok' => false, 'message' => 'Endpoint antrean sumber belum valid atau belum dikonfigurasi.'];
        }
        if ($key === '') return ['ok' => false, 'message' => 'API key consumer belum dikonfigurasi.'];
        if (!function_exists('curl_init')) return ['ok' => false, 'message' => 'Ekstensi cURL PHP belum aktif.'];
        $url = $base . '/status';
        $handle = curl_init($url);
        $started = microtime(true);
        curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 10, CURLOPT_HTTPHEADER => ['Accept: application/json', 'X-API-Key: ' . $key]]);
        $body = curl_exec($handle);
        $status = (int)curl_getinfo($handle, CURLINFO_HTTP_CODE);
        $networkError = curl_error($handle);
        curl_close($handle);
        $payload = is_string($body) ? json_decode($body, true) : null;
        $ok = $status >= 200 && $status < 300 && is_array($payload) && !empty($payload['status']);
        return ['ok' => $ok, 'http_status' => $status, 'elapsed_ms' => (int)round((microtime(true) - $started) * 1000),
            'message' => $ok ? 'API status KIUPO merespons; antrean terbaca tanpa melakukan claim.'
                : ($networkError !== '' ? 'Koneksi ke API antrean KIUPO gagal.' : 'API antrean merespons HTTP ' . $status . '; periksa key, consumer, dan flag antrean.')];
    }

    /**
     * Menyimpan pilihan environment aktif (local / production) ke session via AJAX.
     */
    public function ajax_set_environment()
    {
        $env = strtolower(trim((string)$this->input->post('env', true)));
        $profiles = $this->get_environment_profiles();

        if (!isset($profiles[$env])) {
            return $this->json_response([
                'status'  => false,
                'message' => 'Environment tidak valid. Pilih "local" atau "production".',
            ], 422);
        }

        $this->session->set_userdata('api_docs_env', $env);

        return $this->json_response([
            'status'  => true,
            'env'     => $env,
            'profile' => $profiles[$env],
            'message' => 'Environment API berhasil dialihkan ke ' . $profiles[$env]['label'] . '.',
        ]);
    }

    public function ajax_clients()
    {
        if (!$this->can_manage_api_keys()) {
            return $this->json_response(['status' => false, 'message' => 'Akses ditolak.'], 403);
        }

        return $this->json_response([
            'status' => true,
            'data'   => $this->apiClientModel->get_all(),
        ]);
    }

    public function ajax_client_store()
    {
        if ($this->input->method(true) !== 'POST') {
            $this->output->set_header('Allow: POST');
            return $this->json_response(['status' => false, 'message' => 'Gunakan POST untuk membuat API Key.'], 405);
        }

        if (!$this->can_manage_api_keys()) {
            return $this->json_response(['status' => false, 'message' => 'Hanya Admin/IT yang dapat membuat API Key.'], 403);
        }

        $clientName = trim((string)$this->input->post('client_name', true));
        $clientCode = strtolower(trim((string)$this->input->post('client_code', true)));
        $clientCode = preg_replace('/[^a-z0-9_\-]/', '_', $clientCode);
        $scopes = $this->input->post('scopes', true);
        $allowedIps = trim((string)$this->input->post('allowed_ips', true));

        if ($clientName === '' || $clientCode === '') {
            return $this->json_response(['status' => false, 'message' => 'Nama client dan kode client wajib diisi.'], 422);
        }

        if (mb_strlen($clientName) > 120 || strlen($clientCode) > 60) {
            return $this->json_response(['status' => false, 'message' => 'Nama client maksimal 120 karakter dan kode client maksimal 60 karakter.'], 422);
        }

        if (!$this->apiClientModel->is_key_schema_ready()) {
            return $this->json_response(['status' => false, 'message' => 'Struktur tabel API client belum siap. Jalankan migrasi 2026_12_25_repair_api_clients_keys.sql pada database aplikasi.'], 503);
        }

        if ($this->apiClientModel->get_by_code($clientCode)) {
            return $this->json_response(['status' => false, 'message' => 'Kode client "' . $clientCode . '" sudah digunakan.'], 409);
        }

        $newId = $this->apiClientModel->create_client([
            'client_name' => $clientName,
            'client_code' => $clientCode,
            'scopes'      => $scopes,
            'allowed_ips' => $allowedIps,
            'created_by'  => (string)($this->session->userdata('username') ?: 'admin'),
        ]);

        if ($newId <= 0) {
            return $this->json_response(['status' => false, 'message' => 'Gagal membuat API client.'], 500);
        }

        return $this->json_response([
            'status'  => true,
            'message' => 'API Client dan API Key baru berhasil dibuat.',
            'data'    => $this->apiClientModel->get_by_id($newId),
        ], 201);
    }

    public function ajax_client_toggle()
    {
        if (!$this->can_manage_api_keys()) {
            return $this->json_response(['status' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $id = (int)$this->input->post('id', true);
        $nextStatus = $this->apiClientModel->toggle_status($id);
        if ($nextStatus === null) {
            return $this->json_response(['status' => false, 'message' => 'API Client tidak ditemukan.'], 404);
        }

        return $this->json_response([
            'status'    => true,
            'is_active' => $nextStatus,
            'message'   => $nextStatus === 1 ? 'API Key berhasil diaktifkan.' : 'API Key dinonaktifkan.',
        ]);
    }

    public function ajax_client_regenerate()
    {
        if (!$this->can_manage_api_keys()) {
            return $this->json_response(['status' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $id = (int)$this->input->post('id', true);
        $newKey = $this->apiClientModel->regenerate_key($id);
        if (!$newKey) {
            return $this->json_response(['status' => false, 'message' => 'Gagal memperbarui API Key.'], 500);
        }

        return $this->json_response([
            'status'  => true,
            'api_key' => $newKey,
            'message' => 'API Key baru berhasil dibuat. Harap perbarui konfigurasi aplikasi klien Anda.',
        ]);
    }

    public function ajax_client_delete()
    {
        if (!$this->can_manage_api_keys()) {
            return $this->json_response(['status' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $id = (int)$this->input->post('id', true);
        $client = $this->apiClientModel->get_by_id($id);
        if (!$client) {
            return $this->json_response(['status' => false, 'message' => 'API Client tidak ditemukan.'], 404);
        }

        $ok = $this->apiClientModel->delete_client($id);
        return $this->json_response([
            'status'  => (bool)$ok,
            'message' => $ok ? 'API Client berhasil dihapus.' : 'Gagal menghapus API Client.',
        ], $ok ? 200 : 500);
    }

    public function ajax_logs()
    {
        $page = max(1, (int)$this->input->get('page', true));
        $perPage = (int)$this->input->get('per_page', true);
        if ($perPage <= 0 || $perPage > 100) {
            $perPage = 20;
        }
        $offset = ($page - 1) * $perPage;

        $filters = [
            'module'    => $this->input->get('module', true),
            'action'    => $this->input->get('action', true),
            'source'    => $this->input->get('source', true),
            'date_from' => $this->input->get('date_from', true),
            'date_to'   => $this->input->get('date_to', true),
            'q'         => $this->input->get('q', true),
        ];

        $rows = $this->changeLogModel->get_logs($filters, $perPage, $offset, false);
        $total = $this->changeLogModel->count_logs($filters);

        return $this->json_response([
            'status'  => true,
            'summary' => $this->changeLogModel->get_summary_stats((string)($filters['module'] ?? '')),
            'meta'    => [
                'page'        => $page,
                'per_page'    => $perPage,
                'total'       => $total,
                'total_pages' => max(1, (int)ceil($total / $perPage)),
            ],
            'data'    => $rows,
        ]);
    }

    public function ajax_log_detail($id = 0)
    {
        $id = (int)$id;
        if ($id <= 0) {
            return $this->json_response(['status' => false, 'message' => 'ID log tidak valid.'], 422);
        }

        $detail = $this->changeLogModel->get_by_id($id);
        if (!$detail) {
            return $this->json_response(['status' => false, 'message' => 'Data log tidak ditemukan.'], 404);
        }

        return $this->json_response([
            'status' => true,
            'data'   => $detail,
        ]);
    }

    /**
     * Menghasilkan dan mengunduh file Postman Collection v2.1 siap import sesuai environment aktif.
     */
    public function download_postman_collection()
    {
        $profiles  = $this->get_environment_profiles();
        $activeEnv = $this->resolve_active_environment($this->input->get('env', true));
        $baseUrl   = $profiles[$activeEnv]['base_url'];
        $groups    = $this->build_endpoint_catalog();
        $folders   = [];

        foreach ($groups as $group) {
            $items = [];
            foreach ($group['endpoints'] as $ep) {
                $pathClean = ltrim($ep['path'], '/');
                $samplePath = $ep['sample_path'] ?? $pathClean;
                $rawUrl = '{{base_url}}/' . ltrim($samplePath, '/');
                if (!empty($ep['sample_query'])) {
                    $rawUrl .= '?' . $ep['sample_query'];
                }

                $headers = [
                    ['key' => 'X-API-Key', 'value' => '{{api_key}}', 'type' => 'text'],
                    ['key' => 'X-Actor-Name', 'value' => '{{actor_name}}', 'type' => 'text'],
                    ['key' => 'Accept', 'value' => 'application/json', 'type' => 'text'],
                ];

                if (in_array($ep['method'], ['POST', 'PUT', 'PATCH', 'DELETE'], true) && !empty($ep['sample_body'])) {
                    $headers[] = ['key' => 'Content-Type', 'value' => 'application/json', 'type' => 'text'];
                }

                $request = [
                    'method'      => $ep['method'] === 'PUT / PATCH' ? 'PATCH' : $ep['method'],
                    'header'      => $ep['auth'] === 'Publik' ? [] : $headers,
                    'url'         => [
                        'raw'  => $rawUrl,
                        'host' => ['{{base_url}}'],
                        'path' => explode('/', ltrim($samplePath, '/')),
                    ],
                    'description' => $ep['description'],
                ];

                if (!empty($ep['sample_body'])) {
                    $request['body'] = [
                        'mode'    => 'raw',
                        'raw'     => json_encode($ep['sample_body'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'options' => ['raw' => ['language' => 'json']],
                    ];
                }

                $items[] = [
                    'name'    => $ep['title'],
                    'request' => $request,
                ];
            }

            $folders[] = [
                'name' => $group['group_title'],
                'item' => $items,
            ];
        }

        $envLabel = $profiles[$activeEnv]['short_label'];
        $collection = [
            'info' => [
                '_postman_id' => 'karisma-erp-master-api-v1-' . $activeEnv,
                'name'        => 'KARISMA ERP Master API v1 [' . $envLabel . '] (Barang, Supplier & Audit Log)',
                'description' => 'Koleksi endpoint resmi untuk integrasi CRUD Master Barang, Master Supplier, dan Audit Log Perubahan. Environment aktif: ' . $profiles[$activeEnv]['label'] . '.',
                'schema'      => 'https://schema.getpostman.com/json/collection/v2.1.0/collection.json',
            ],
            'variable' => [
                ['key' => 'base_url', 'value' => $baseUrl, 'type' => 'string'],
                ['key' => 'base_url_local', 'value' => $profiles['local']['base_url'], 'type' => 'string'],
                ['key' => 'base_url_production', 'value' => $profiles['production']['base_url'], 'type' => 'string'],
                ['key' => 'api_key', 'value' => 'MASUKKAN_API_KEY_ANDA', 'type' => 'string'],
                ['key' => 'actor_name', 'value' => 'Integrasi Sistem', 'type' => 'string'],
            ],
            'item' => $folders,
        ];

        $json = json_encode($collection, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $fileName = 'KARISMA_ERP_Master_API_v1_' . $activeEnv . '.postman_collection.json';

        return $this->output
            ->set_header('Content-Disposition: attachment; filename="' . $fileName . '"')
            ->set_content_type('application/json', 'utf-8')
            ->set_output($json);
    }

    /**
     * Katalog lengkap seluruh endpoint API v1 beserta parameter, sample payload, dan contoh response.
     */
    private function build_endpoint_catalog()
    {
        return [
            [
                'group_key'   => 'health',
                'group_title' => 'System Health',
                'group_desc'  => 'Pemeriksaan konektivitas dan informasi versi layanan API.',
                'endpoints'   => [
                    [
                        'id'           => 'health_check',
                        'method'       => 'GET',
                        'path'         => '/health',
                        'sample_path'  => '/health',
                        'title'        => 'Cek Status Layanan API',
                        'scope'        => 'Publik (Tanpa API Key)',
                        'auth'         => 'Publik',
                        'description'  => 'Memastikan server API aktif, mengetahui zona waktu server, dan daftar resource utama.',
                        'params'       => [],
                        'sample_body'  => null,
                        'sample_response' => [
                            'status'      => true,
                            'service'     => 'KARISMA ERP Master API',
                            'version'     => 'v1',
                            'timezone'    => 'Asia/Jakarta',
                            'server_time' => '2026-12-02 20:15:00',
                        ],
                    ],
                ],
            ],
            [
                'group_key'   => 'master_barang',
                'group_title' => 'Master Barang (tbpo_barang)',
                'group_desc'  => 'Endpoint CRUD lengkap untuk pengelolaan data barang & riwayat perubahannya.',
                'endpoints'   => [
                    [
                        'id'           => 'barang_list',
                        'method'       => 'GET',
                        'path'         => '/master-barang',
                        'sample_path'  => '/master-barang',
                        'sample_query' => 'page=1&per_page=10',
                        'title'        => 'Daftar Master Barang (Paginasi & Filter)',
                        'scope'        => 'master_barang:read',
                        'auth'         => 'API Key',
                        'description'  => 'Mengambil daftar master barang dengan dukungan pencarian kata kunci, filter supplier, kelompok dagang, status aktif, lot, serta pengurutan.',
                        'params'       => [
                            ['name' => 'q', 'in' => 'query', 'type' => 'string', 'req' => false, 'desc' => 'Kata kunci pencarian (kode, nama, supplier, merk, kategori).'],
                            ['name' => 'kd_suplier', 'in' => 'query', 'type' => 'string', 'req' => false, 'desc' => 'Filter berdasarkan kode supplier.'],
                            ['name' => 'kelompok_dagang', 'in' => 'query', 'type' => 'string', 'req' => false, 'desc' => 'Filter berdasarkan kode NOINDEX kelompok dagang.'],
                            ['name' => 'is_active', 'in' => 'query', 'type' => 'enum(T,F)', 'req' => false, 'desc' => 'Filter status aktif barang (T = Aktif, F = Nonaktif).'],
                            ['name' => 'is_lot', 'in' => 'query', 'type' => 'enum(T,F)', 'req' => false, 'desc' => 'Filter barang dengan tracking nomor lot (T/F).'],
                            ['name' => 'page', 'in' => 'query', 'type' => 'integer', 'req' => false, 'desc' => 'Nomor halaman (default: 1).'],
                            ['name' => 'per_page', 'in' => 'query', 'type' => 'integer', 'req' => false, 'desc' => 'Jumlah data per halaman (default: 20, maks: 200).'],
                            ['name' => 'sort_by', 'in' => 'query', 'type' => 'string', 'req' => false, 'desc' => 'Kolom urut: id_barang, kode_barang, nama_barang, kd_suplier, stock_minimum.'],
                            ['name' => 'sort_dir', 'in' => 'query', 'type' => 'enum(ASC,DESC)', 'req' => false, 'desc' => 'Arah pengurutan (default: ASC).'],
                        ],
                        'sample_body' => null,
                        'sample_response' => [
                            'status' => true,
                            'meta'   => ['page' => 1, 'per_page' => 10, 'total' => 7966, 'total_pages' => 797],
                            'data'   => [
                                [
                                    'id_barang'    => 1,
                                    'kode_barang'  => 'BRG001',
                                    'kd_suplier'   => 'SAPRO01',
                                    'nama_barang'  => 'PUPUK CONTOH 1 KG',
                                    'nama_suplier' => 'CV .Saprotan Utama',
                                    'satuan'       => 'PCS',
                                    'is_active'    => 'T',
                                ],
                            ],
                        ],
                    ],
                    [
                        'id'           => 'barang_detail',
                        'method'       => 'GET',
                        'path'         => '/master-barang/{id}',
                        'sample_path'  => '/master-barang/1',
                        'title'        => 'Detail Master Barang by ID',
                        'scope'        => 'master_barang:read',
                        'auth'         => 'API Key',
                        'description'  => 'Mengambil informasi detail satu barang berdasarkan `id_barang`.',
                        'params'       => [
                            ['name' => 'id', 'in' => 'path', 'type' => 'integer', 'req' => true, 'desc' => 'ID unik barang (`id_barang`).'],
                        ],
                        'sample_body' => null,
                        'sample_response' => [
                            'status' => true,
                            'data'   => [
                                'id_barang'   => 1,
                                'kode_barang' => 'BRG001',
                                'kd_suplier'  => 'SAPRO01',
                                'nama_barang' => 'PUPUK CONTOH 1 KG',
                                'satuan'      => 'PCS',
                            ],
                        ],
                    ],
                    [
                        'id'           => 'barang_by_kode',
                        'method'       => 'GET',
                        'path'         => '/master-barang/kode/{kode_barang}',
                        'sample_path'  => '/master-barang/kode/BRG001',
                        'title'        => 'Detail Master Barang by Kode Barang',
                        'scope'        => 'master_barang:read',
                        'auth'         => 'API Key',
                        'description'  => 'Mengambil informasi detail barang berdasarkan `kode_barang`.',
                        'params'       => [
                            ['name' => 'kode_barang', 'in' => 'path', 'type' => 'string', 'req' => true, 'desc' => 'Kode barang yang terdaftar.'],
                        ],
                        'sample_body' => null,
                        'sample_response' => [
                            'status' => true,
                            'data'   => ['id_barang' => 1, 'kode_barang' => 'BRG001', 'nama_barang' => 'PUPUK CONTOH 1 KG'],
                        ],
                    ],
                    [
                        'id'           => 'barang_create',
                        'method'       => 'POST',
                        'path'         => '/master-barang',
                        'sample_path'  => '/master-barang',
                        'title'        => 'Tambah Master Barang Baru',
                        'scope'        => 'master_barang:write',
                        'auth'         => 'API Key',
                        'description'  => 'Menambahkan barang baru ke `tbpo_barang` dan mencatat log `CREATE` secara otomatis.',
                        'params'       => [
                            ['name' => 'kode_barang', 'in' => 'body', 'type' => 'string (max 25)', 'req' => true, 'desc' => 'Kode unik barang.'],
                            ['name' => 'nama_barang', 'in' => 'body', 'type' => 'string', 'req' => true, 'desc' => 'Nama lengkap barang.'],
                            ['name' => 'kd_suplier', 'in' => 'body', 'type' => 'string (max 25)', 'req' => true, 'desc' => 'Kode supplier utama.'],
                            ['name' => 'satuan', 'in' => 'body', 'type' => 'string', 'req' => false, 'desc' => 'Satuan dasar (misal: PCS, DUS, KG, LTR).'],
                            ['name' => 'merk_barang', 'in' => 'body', 'type' => 'string', 'req' => false, 'desc' => 'Merk barang.'],
                            ['name' => 'stock_minimum', 'in' => 'body', 'type' => 'integer', 'req' => false, 'desc' => 'Batas minimum stok buffer.'],
                            ['name' => 'kotak / pcs / dus', 'in' => 'body', 'type' => 'integer', 'req' => false, 'desc' => 'Konversi kemasan (default 0).'],
                            ['name' => 'berat / isi / kemasan', 'in' => 'body', 'type' => 'decimal', 'req' => false, 'desc' => 'Berat/isi/kemasan barang.'],
                            ['name' => 'is_active / is_lot', 'in' => 'body', 'type' => 'enum(T,F)', 'req' => false, 'desc' => 'Status aktif (default T) dan pelacakan lot (default F).'],
                            ['name' => 'hpp_average / hpp_fifo / hpp_lifo', 'in' => 'body', 'type' => 'enum(T,F)', 'req' => false, 'desc' => 'Pilih tepat satu bernilai T (default: hpp_average = T).'],
                            ['name' => 'note', 'in' => 'body', 'type' => 'string', 'req' => false, 'desc' => 'Catatan opsional untuk audit log.'],
                        ],
                        'sample_body' => [
                            'kode_barang'   => 'API-BRG-001',
                            'kd_suplier'    => 'SAPRO01',
                            'nama_barang'   => 'PUPUK ORGANIK CAIR 1 LITER',
                            'satuan'        => 'BTL',
                            'merk_barang'   => 'SAPROTAN',
                            'stock_minimum' => 25,
                            'pcs'           => 12,
                            'dus'           => 1,
                            'berat'         => 1.25,
                            'is_active'     => 'T',
                            'is_lot'        => 'T',
                            'hpp_average'   => 'T',
                            'note'          => 'Input awal via integrasi API',
                        ],
                        'sample_response' => [
                            'status'  => true,
                            'message' => 'Data master barang berhasil dibuat.',
                            'log_id'  => 101,
                            'data'    => ['id_barang' => 7967, 'kode_barang' => 'API-BRG-001', 'nama_barang' => 'PUPUK ORGANIK CAIR 1 LITER'],
                        ],
                    ],
                    [
                        'id'           => 'barang_update',
                        'method'       => 'PUT / PATCH',
                        'path'         => '/master-barang/{id}',
                        'sample_path'  => '/master-barang/1',
                        'title'        => 'Update Master Barang (Full PUT / Partial PATCH)',
                        'scope'        => 'master_barang:write',
                        'auth'         => 'API Key',
                        'description'  => 'Memperbarui data master barang. Gunakan `PATCH` untuk mengirim kolom yang berubah saja (partial update), atau `PUT` untuk pembaruan penuh. Semua perubahan kolom dicatat ke `tb_master_change_logs`.',
                        'params'       => [
                            ['name' => 'id', 'in' => 'path', 'type' => 'integer', 'req' => true, 'desc' => 'ID barang (`id_barang`).'],
                            ['name' => 'nama_barang / dll', 'in' => 'body', 'type' => 'mixed', 'req' => false, 'desc' => 'Kolom yang ingin diubah pada mode PATCH.'],
                            ['name' => 'note', 'in' => 'body', 'type' => 'string', 'req' => false, 'desc' => 'Alasan/catatan perubahan untuk log.'],
                        ],
                        'sample_body' => [
                            'nama_barang'   => 'PUPUK ORGANIK CAIR 1 LITER (REVISI)',
                            'stock_minimum' => 50,
                            'note'          => 'Penyesuaian stok minimum dari sistem eksternal',
                        ],
                        'sample_response' => [
                            'status'         => true,
                            'message'        => 'Data master barang berhasil diperbarui.',
                            'log_id'         => 102,
                            'changed_fields' => ['nama_barang', 'stock_minimum'],
                            'data'           => ['id_barang' => 7967, 'stock_minimum' => 50],
                        ],
                    ],
                    [
                        'id'           => 'barang_delete',
                        'method'       => 'DELETE',
                        'path'         => '/master-barang/{id}',
                        'sample_path'  => '/master-barang/1',
                        'title'        => 'Hapus Master Barang',
                        'scope'        => 'master_barang:write',
                        'auth'         => 'API Key',
                        'description'  => 'Menghapus barang dari `tbpo_barang` dan menyimpan snapshot lengkap sebelum dihapus ke `tb_master_change_logs` beserta waktu & aktor penghapus.',
                        'params'       => [
                            ['name' => 'id', 'in' => 'path', 'type' => 'integer', 'req' => true, 'desc' => 'ID barang (`id_barang`) yang akan dihapus.'],
                            ['name' => 'reason / note', 'in' => 'body/query', 'type' => 'string', 'req' => false, 'desc' => 'Alasan penghapusan data (opsional).'],
                        ],
                        'sample_body' => [
                            'reason' => 'Item duplikat sudah tidak digunakan',
                        ],
                        'sample_response' => [
                            'status'  => true,
                            'message' => 'Data master barang berhasil dihapus.',
                            'log_id'  => 103,
                        ],
                    ],
                    [
                        'id'           => 'barang_logs',
                        'method'       => 'GET',
                        'path'         => '/master-barang/logs',
                        'sample_path'  => '/master-barang/logs',
                        'sample_query' => 'page=1&per_page=10',
                        'title'        => 'Riwayat Perubahan Master Barang',
                        'scope'        => 'master_barang:read',
                        'auth'         => 'API Key',
                        'description'  => 'Mengambil log perubahan (CREATE, UPDATE, DELETE) pada Master Barang. Bisa juga memanggil `/master-barang/{id}/logs` untuk satu barang spesifik.',
                        'params'       => [
                            ['name' => 'action', 'in' => 'query', 'type' => 'enum(CREATE,UPDATE,DELETE)', 'req' => false, 'desc' => 'Filter jenis aksi.'],
                            ['name' => 'source', 'in' => 'query', 'type' => 'enum(API,WEB)', 'req' => false, 'desc' => 'Filter sumber perubahan.'],
                            ['name' => 'kode_barang', 'in' => 'query', 'type' => 'string', 'req' => false, 'desc' => 'Filter kode barang.'],
                            ['name' => 'date_from / date_to', 'in' => 'query', 'type' => 'YYYY-MM-DD', 'req' => false, 'desc' => 'Rentang tanggal perubahan.'],
                        ],
                        'sample_body' => null,
                        'sample_response' => [
                            'status' => true,
                            'meta'   => ['page' => 1, 'per_page' => 10, 'total' => 3],
                            'data'   => [['id' => 102, 'action' => 'UPDATE', 'actor_name' => 'Budi [API: KARISMA Internal Integration]', 'changed_fields' => ['nama_barang', 'stock_minimum']]],
                        ],
                    ],
                ],
            ],
            [
                'group_key'   => 'master_supplier',
                'group_title' => 'Master Supplier (tbpo_suplier)',
                'group_desc'  => 'Endpoint CRUD lengkap untuk pengelolaan data supplier pada tabel tbpo_suplier beserta log perubahannya.',
                'endpoints'   => [
                    [
                        'id'           => 'supplier_list',
                        'method'       => 'GET',
                        'path'         => '/master-supplier',
                        'sample_path'  => '/master-supplier',
                        'sample_query' => 'page=1&per_page=10',
                        'title'        => 'Daftar Master Supplier',
                        'scope'        => 'master_supplier:read',
                        'auth'         => 'API Key',
                        'description'  => 'Mengambil daftar supplier dari `tbpo_suplier` lengkap dengan jumlah barang yang terhubung pada masing-masing supplier.',
                        'params'       => [
                            ['name' => 'q', 'in' => 'query', 'type' => 'string', 'req' => false, 'desc' => 'Cari kode, nama supplier, alamat, no telepon, atau email.'],
                            ['name' => 'pengakuan_konsinyasi', 'in' => 'query', 'type' => 'enum(SAAT_LPB,SAAT_TERJUAL)', 'req' => false, 'desc' => 'Filter mode pengakuan konsinyasi.'],
                            ['name' => 'page / per_page', 'in' => 'query', 'type' => 'integer', 'req' => false, 'desc' => 'Paginasi (per_page maksimal 200).'],
                            ['name' => 'sort_by / sort_dir', 'in' => 'query', 'type' => 'string', 'req' => false, 'desc' => 'Urutkan menurut id, id_suplier, kd_suplier, nama_suplier, jumlah_barang.'],
                        ],
                        'sample_body' => null,
                        'sample_response' => [
                            'status' => true,
                            'meta'   => ['page' => 1, 'per_page' => 10, 'total' => 310],
                            'data'   => [
                                [
                                    'id'                   => 308,
                                    'id_suplier'           => 1,
                                    'kd_suplier'           => 'SAPRO01',
                                    'nama_suplier'         => 'CV .Saprotan Utama',
                                    'pengakuan_konsinyasi' => 'SAAT_LPB',
                                    'jumlah_barang'        => 45,
                                ],
                            ],
                        ],
                    ],
                    [
                        'id'           => 'supplier_detail',
                        'method'       => 'GET',
                        'path'         => '/master-supplier/{id}',
                        'sample_path'  => '/master-supplier/308',
                        'title'        => 'Detail Master Supplier by ID',
                        'scope'        => 'master_supplier:read',
                        'auth'         => 'API Key',
                        'description'  => 'Mengambil detail supplier berdasarkan primary key `id` beserta informasi dependensi barang dan PO.',
                        'params'       => [
                            ['name' => 'id', 'in' => 'path', 'type' => 'integer', 'req' => true, 'desc' => 'Primary key `id` pada tabel `tbpo_suplier`.'],
                        ],
                        'sample_body' => null,
                        'sample_response' => [
                            'status'       => true,
                            'data'         => ['id' => 308, 'id_suplier' => 1, 'kd_suplier' => 'SAPRO01', 'nama_suplier' => 'CV .Saprotan Utama'],
                            'dependencies' => ['barang_count' => 45, 'po_count' => 12, 'has_relation' => true],
                        ],
                    ],
                    [
                        'id'           => 'supplier_by_kode',
                        'method'       => 'GET',
                        'path'         => '/master-supplier/kode/{kd_suplier}',
                        'sample_path'  => '/master-supplier/kode/SAPRO01',
                        'title'        => 'Detail Master Supplier by Kode Supplier',
                        'scope'        => 'master_supplier:read',
                        'auth'         => 'API Key',
                        'description'  => 'Mencari detail supplier berdasarkan `kd_suplier`.',
                        'params'       => [
                            ['name' => 'kd_suplier', 'in' => 'path', 'type' => 'string', 'req' => true, 'desc' => 'Kode supplier (contoh: SAPRO01).'],
                        ],
                        'sample_body' => null,
                        'sample_response' => [
                            'status' => true,
                            'data'   => ['id' => 308, 'kd_suplier' => 'SAPRO01', 'nama_suplier' => 'CV .Saprotan Utama'],
                        ],
                    ],
                    [
                        'id'           => 'supplier_create',
                        'method'       => 'POST',
                        'path'         => '/master-supplier',
                        'sample_path'  => '/master-supplier',
                        'title'        => 'Tambah Master Supplier Baru',
                        'scope'        => 'master_supplier:write',
                        'auth'         => 'API Key',
                        'description'  => 'Menambahkan supplier baru ke `tbpo_suplier` dengan auto-increment `id` dan auto-assign `id_suplier`, serta mencatat log `CREATE`.',
                        'params'       => [
                            ['name' => 'kd_suplier', 'in' => 'body', 'type' => 'string (max 50)', 'req' => true, 'desc' => 'Kode unik supplier (otomatis huruf kapital).'],
                            ['name' => 'nama_suplier', 'in' => 'body', 'type' => 'string', 'req' => true, 'desc' => 'Nama perusahaan / supplier.'],
                            ['name' => 'alamat_suplier', 'in' => 'body', 'type' => 'string', 'req' => false, 'desc' => 'Alamat lengkap supplier.'],
                            ['name' => 'no_telpon', 'in' => 'body', 'type' => 'string', 'req' => false, 'desc' => 'Nomor telepon.'],
                            ['name' => 'no_fax', 'in' => 'body', 'type' => 'string', 'req' => false, 'desc' => 'Nomor fax.'],
                            ['name' => 'email', 'in' => 'body', 'type' => 'email', 'req' => false, 'desc' => 'Alamat email resmi supplier.'],
                            ['name' => 'pengakuan_konsinyasi', 'in' => 'body', 'type' => 'enum(SAAT_LPB,SAAT_TERJUAL)', 'req' => false, 'desc' => 'Mode pengakuan konsinyasi (default: SAAT_LPB).'],
                            ['name' => 'note', 'in' => 'body', 'type' => 'string', 'req' => false, 'desc' => 'Catatan opsional untuk audit log.'],
                        ],
                        'sample_body' => [
                            'kd_suplier'           => 'APISUP01',
                            'nama_suplier'         => 'PT. Mitra Agro Nusantara',
                            'alamat_suplier'       => 'Jl. Raya Industri No. 88, Surabaya',
                            'no_telpon'            => '031-8899001',
                            'email'                => 'procurement@mitraagro.co.id',
                            'pengakuan_konsinyasi' => 'SAAT_LPB',
                            'note'                 => 'Registrasi supplier baru via API',
                        ],
                        'sample_response' => [
                            'status'  => true,
                            'message' => 'Data supplier berhasil dibuat.',
                            'log_id'  => 201,
                            'data'    => ['id' => 618, 'id_suplier' => 311, 'kd_suplier' => 'APISUP01'],
                        ],
                    ],
                    [
                        'id'           => 'supplier_update',
                        'method'       => 'PUT / PATCH',
                        'path'         => '/master-supplier/{id}',
                        'sample_path'  => '/master-supplier/308',
                        'title'        => 'Update Master Supplier (Full PUT / Partial PATCH)',
                        'scope'        => 'master_supplier:write',
                        'auth'         => 'API Key',
                        'description'  => 'Mengubah data supplier berdasarkan `id` dan mencatat kolom yang berubah ke audit log.',
                        'params'       => [
                            ['name' => 'id', 'in' => 'path', 'type' => 'integer', 'req' => true, 'desc' => 'Primary key `id` pada `tbpo_suplier`.'],
                            ['name' => 'nama_suplier / email / dll', 'in' => 'body', 'type' => 'mixed', 'req' => false, 'desc' => 'Kolom yang diubah pada mode PATCH.'],
                            ['name' => 'note', 'in' => 'body', 'type' => 'string', 'req' => false, 'desc' => 'Catatan perubahan untuk audit log.'],
                        ],
                        'sample_body' => [
                            'no_telpon' => '031-8899999',
                            'email'     => 'sales@mitraagro.co.id',
                            'note'      => 'Pembaruan nomor telepon dan email supplier',
                        ],
                        'sample_response' => [
                            'status'         => true,
                            'message'        => 'Data supplier berhasil diperbarui.',
                            'log_id'         => 202,
                            'changed_fields' => ['no_telpon', 'email'],
                        ],
                    ],
                    [
                        'id'           => 'supplier_delete',
                        'method'       => 'DELETE',
                        'path'         => '/master-supplier/{id}',
                        'sample_path'  => '/master-supplier/618',
                        'title'        => 'Hapus Master Supplier',
                        'scope'        => 'master_supplier:write',
                        'auth'         => 'API Key',
                        'description'  => 'Menghapus supplier dari `tbpo_suplier`. Jika supplier masih terhubung dengan barang atau PO, sistem mengembalikan HTTP `409 Conflict` kecuali dikirim `?force=1` atau `{"force":true}`.',
                        'params'       => [
                            ['name' => 'id', 'in' => 'path', 'type' => 'integer', 'req' => true, 'desc' => 'Primary key `id` supplier.'],
                            ['name' => 'force', 'in' => 'body/query', 'type' => 'boolean/1', 'req' => false, 'desc' => 'Set `true` atau `1` untuk menghapus paksa meski masih memiliki relasi.'],
                            ['name' => 'reason / note', 'in' => 'body/query', 'type' => 'string', 'req' => false, 'desc' => 'Alasan penghapusan data.'],
                        ],
                        'sample_body' => [
                            'force'  => false,
                            'reason' => 'Supplier sudah tidak aktif bekerja sama',
                        ],
                        'sample_response' => [
                            'status'  => true,
                            'message' => 'Data supplier berhasil dihapus.',
                            'log_id'  => 203,
                        ],
                    ],
                    [
                        'id'           => 'supplier_logs',
                        'method'       => 'GET',
                        'path'         => '/master-supplier/logs',
                        'sample_path'  => '/master-supplier/logs',
                        'sample_query' => 'page=1&per_page=10',
                        'title'        => 'Riwayat Perubahan Master Supplier',
                        'scope'        => 'master_supplier:read',
                        'auth'         => 'API Key',
                        'description'  => 'Mengambil riwayat perubahan (CREATE, UPDATE, DELETE) pada Master Supplier. Gunakan `/master-supplier/{id}/logs` untuk satu supplier tertentu.',
                        'params'       => [
                            ['name' => 'action', 'in' => 'query', 'type' => 'enum(CREATE,UPDATE,DELETE)', 'req' => false, 'desc' => 'Filter jenis aksi.'],
                            ['name' => 'source', 'in' => 'query', 'type' => 'enum(API,WEB)', 'req' => false, 'desc' => 'Filter sumber perubahan.'],
                            ['name' => 'kd_suplier', 'in' => 'query', 'type' => 'string', 'req' => false, 'desc' => 'Filter berdasarkan kode supplier.'],
                        ],
                        'sample_body' => null,
                        'sample_response' => [
                            'status' => true,
                            'data'   => [['id' => 202, 'action' => 'UPDATE', 'actor_name' => 'Admin [API: KARISMA Internal Integration]']],
                        ],
                    ],
                ],
            ],
            [
                'group_key'   => 'audit_logs',
                'group_title' => 'Audit Log Gabungan',
                'group_desc'  => 'Melihat seluruh jejak perubahan lintas modul Master Barang dan Master Supplier.',
                'endpoints'   => [
                    [
                        'id'           => 'change_logs_all',
                        'method'       => 'GET',
                        'path'         => '/change-logs',
                        'sample_path'  => '/change-logs',
                        'sample_query' => 'page=1&per_page=20',
                        'title'        => 'Semua Log Perubahan Master (Barang & Supplier)',
                        'scope'        => 'master_barang:read | master_supplier:read',
                        'auth'         => 'API Key',
                        'description'  => 'Mengambil log gabungan beserta ringkasan statistik aksi CREATE, UPDATE, DELETE, kapan terjadi, sumber WEB/API, dan siapa pelakunya.',
                        'params'       => [
                            ['name' => 'module', 'in' => 'query', 'type' => 'enum(master_barang,master_supplier)', 'req' => false, 'desc' => 'Filter modul.'],
                            ['name' => 'action', 'in' => 'query', 'type' => 'enum(CREATE,UPDATE,DELETE)', 'req' => false, 'desc' => 'Filter aksi.'],
                            ['name' => 'source', 'in' => 'query', 'type' => 'enum(API,WEB)', 'req' => false, 'desc' => 'Filter sumber eksekusi.'],
                            ['name' => 'q', 'in' => 'query', 'type' => 'string', 'req' => false, 'desc' => 'Cari kode, nama data, aktor, atau catatan.'],
                            ['name' => 'date_from / date_to', 'in' => 'query', 'type' => 'YYYY-MM-DD', 'req' => false, 'desc' => 'Filter rentang tanggal.'],
                        ],
                        'sample_body' => null,
                        'sample_response' => [
                            'status'  => true,
                            'summary' => ['total_logs' => 12, 'total_create' => 4, 'total_update' => 6, 'total_delete' => 2],
                            'data'    => [],
                        ],
                    ],
                ],
            ],
        ];
    }
}
