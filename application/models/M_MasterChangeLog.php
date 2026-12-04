<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Model M_MasterChangeLog
 * Mengelola pencatatan dan pembacaan riwayat perubahan (audit trail)
 * pada modul Master Barang (tbpo_barang) dan Master Supplier (tbpo_suplier).
 */
class M_MasterChangeLog extends CI_Model
{
    private $table = 'tb_master_change_logs';

    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
    }

    /**
     * Memastikan tabel tb_master_change_logs tersedia di database.
     */
    public function ensure_schema()
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        if (!$this->db->table_exists($this->table)) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `{$this->table}` (
                `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                `module` ENUM('master_barang', 'master_supplier') NOT NULL,
                `action` ENUM('CREATE', 'UPDATE', 'DELETE') NOT NULL,
                `record_id` INT(11) NOT NULL,
                `record_code` VARCHAR(100) NULL DEFAULT NULL,
                `record_name` VARCHAR(255) NULL DEFAULT NULL,
                `source` ENUM('API', 'WEB') NOT NULL DEFAULT 'API',
                `http_method` VARCHAR(10) NULL DEFAULT NULL,
                `endpoint` VARCHAR(255) NULL DEFAULT NULL,
                `actor_type` ENUM('USER', 'API_CLIENT', 'SYSTEM') NOT NULL DEFAULT 'USER',
                `actor_id` VARCHAR(60) NULL DEFAULT NULL,
                `actor_name` VARCHAR(150) NOT NULL,
                `api_client_id` INT(10) UNSIGNED NULL DEFAULT NULL,
                `api_client_name` VARCHAR(120) NULL DEFAULT NULL,
                `ip_address` VARCHAR(45) NULL DEFAULT NULL,
                `user_agent` VARCHAR(255) NULL DEFAULT NULL,
                `changed_fields` LONGTEXT NULL DEFAULT NULL,
                `before_data` LONGTEXT NULL DEFAULT NULL,
                `after_data` LONGTEXT NULL DEFAULT NULL,
                `note` VARCHAR(255) NULL DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_mcl_module_action` (`module`, `action`),
                KEY `idx_mcl_record` (`module`, `record_id`),
                KEY `idx_mcl_record_code` (`record_code`),
                KEY `idx_mcl_source` (`source`),
                KEY `idx_mcl_created_at` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
    }

    /**
     * Mencatat satu aktivitas perubahan data (CREATE, UPDATE, atau DELETE).
     * Mengembalikan ID log yang tersimpan, atau 0 jika gagal.
     */
    public function record(array $params)
    {
        $this->ensure_schema();

        $module = isset($params['module']) && in_array($params['module'], ['master_barang', 'master_supplier'], true)
            ? $params['module']
            : 'master_barang';

        $action = isset($params['action']) ? strtoupper((string)$params['action']) : 'UPDATE';
        if (!in_array($action, ['CREATE', 'UPDATE', 'DELETE'], true)) {
            $action = 'UPDATE';
        }

        $source = isset($params['source']) ? strtoupper((string)$params['source']) : 'WEB';
        if (!in_array($source, ['API', 'WEB'], true)) {
            $source = 'WEB';
        }

        $actorType = isset($params['actor_type']) ? strtoupper((string)$params['actor_type']) : 'USER';
        if (!in_array($actorType, ['USER', 'API_CLIENT', 'SYSTEM'], true)) {
            $actorType = 'USER';
        }

        $beforeData = isset($params['before_data']) && is_array($params['before_data']) ? $params['before_data'] : null;
        $afterData = isset($params['after_data']) && is_array($params['after_data']) ? $params['after_data'] : null;

        // Hitung daftar kolom yang berubah secara otomatis untuk aksi UPDATE
        $changedFields = isset($params['changed_fields']) && is_array($params['changed_fields'])
            ? array_values($params['changed_fields'])
            : [];

        if ($action === 'UPDATE' && empty($changedFields) && is_array($beforeData) && is_array($afterData)) {
            $changedFields = $this->compute_changed_fields($beforeData, $afterData);
        } elseif ($action === 'CREATE' && empty($changedFields) && is_array($afterData)) {
            $changedFields = array_keys($afterData);
        } elseif ($action === 'DELETE' && empty($changedFields) && is_array($beforeData)) {
            $changedFields = array_keys($beforeData);
        }

        $actorName = trim((string)($params['actor_name'] ?? ''));
        if ($actorName === '') {
            $actorName = 'System';
        }

        $endpoint = trim((string)($params['endpoint'] ?? ''));
        if ($endpoint === '' && isset($this->uri)) {
            $endpoint = (string)$this->uri->uri_string();
        }

        $httpMethod = strtoupper(trim((string)($params['http_method'] ?? '')));
        if ($httpMethod === '' && isset($_SERVER['REQUEST_METHOD'])) {
            $httpMethod = strtoupper((string)$_SERVER['REQUEST_METHOD']);
        }

        $ipAddress = trim((string)($params['ip_address'] ?? ''));
        if ($ipAddress === '') {
            $ipAddress = $this->resolve_client_ip();
        }

        $userAgent = trim((string)($params['user_agent'] ?? ''));
        if ($userAgent === '' && isset($this->input)) {
            $userAgent = (string)$this->input->user_agent();
        }

        $row = [
            'module'          => $module,
            'action'          => $action,
            'record_id'       => (int)($params['record_id'] ?? 0),
            'record_code'     => $this->truncate_nullable($params['record_code'] ?? null, 100),
            'record_name'     => $this->truncate_nullable($params['record_name'] ?? null, 255),
            'source'          => $source,
            'http_method'     => $this->truncate_nullable($httpMethod, 10),
            'endpoint'        => $this->truncate_nullable($endpoint, 255),
            'actor_type'      => $actorType,
            'actor_id'        => $this->truncate_nullable($params['actor_id'] ?? null, 60),
            'actor_name'      => mb_substr($actorName, 0, 150),
            'api_client_id'   => !empty($params['api_client_id']) ? (int)$params['api_client_id'] : null,
            'api_client_name' => $this->truncate_nullable($params['api_client_name'] ?? null, 120),
            'ip_address'      => $this->truncate_nullable($ipAddress, 45),
            'user_agent'      => $this->truncate_nullable($userAgent, 255),
            'changed_fields'  => !empty($changedFields) ? json_encode($changedFields, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : json_encode([]),
            'before_data'     => $beforeData !== null ? json_encode($beforeData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'after_data'      => $afterData !== null ? json_encode($afterData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'note'            => $this->truncate_nullable($params['note'] ?? null, 255),
            'created_at'      => date('Y-m-d H:i:s'),
        ];

        $inserted = $this->db->insert($this->table, $row);
        if (!$inserted) {
            return 0;
        }

        return (int)$this->db->insert_id();
    }

    /**
     * Membangun konteks aktor dari sesi pengguna web ERP yang sedang login.
     */
    public function web_actor_context()
    {
        $userId = $this->session ? (string)$this->session->userdata('id') : '';
        $nama = $this->session ? trim((string)$this->session->userdata('nama')) : '';
        $username = $this->session ? trim((string)$this->session->userdata('username')) : '';
        $jobdesk = $this->session ? trim((string)$this->session->userdata('jobdesk')) : '';

        $displayName = $nama !== '' ? $nama : ($username !== '' ? $username : 'Web User');
        if ($username !== '' && strcasecmp($nama, $username) !== 0) {
            $displayName .= ' (' . $username . ')';
        }
        if ($jobdesk !== '') {
            $displayName .= ' [' . $jobdesk . ']';
        }

        return [
            'source'          => 'WEB',
            'actor_type'      => 'USER',
            'actor_id'        => $userId !== '' ? $userId : $username,
            'actor_name'      => $displayName,
            'api_client_id'   => null,
            'api_client_name' => null,
            'ip_address'      => $this->resolve_client_ip(),
            'user_agent'      => isset($this->input) ? (string)$this->input->user_agent() : '',
        ];
    }

    /**
     * Mengambil daftar log perubahan dengan filter dan paginasi.
     */
    public function get_logs(array $filters = [], $limit = 50, $offset = 0, $includeSnapshots = true)
    {
        $this->ensure_schema();
        $this->apply_filters($filters);

        $limit = max(1, min(200, (int)$limit));
        $offset = max(0, (int)$offset);

        $rows = $this->db
            ->order_by('id', 'DESC')
            ->limit($limit, $offset)
            ->get($this->table)
            ->result_array();

        $formatted = [];
        foreach ($rows as $row) {
            $formatted[] = $this->format_log_row($row, $includeSnapshots);
        }

        return $formatted;
    }

    /**
     * Menghitung total log sesuai filter.
     */
    public function count_logs(array $filters = [])
    {
        $this->ensure_schema();
        $this->apply_filters($filters);
        return (int)$this->db->count_all_results($this->table);
    }

    /**
     * Mengambil satu baris log beserta daftar diff per kolom.
     */
    public function get_by_id($id)
    {
        $this->ensure_schema();
        $row = $this->db->where('id', (int)$id)->get($this->table)->row_array();
        if (!$row) {
            return null;
        }

        $formatted = $this->format_log_row($row, true);
        $formatted['diff_items'] = $this->build_diff_items(
            $formatted['action'],
            $formatted['before_data'],
            $formatted['after_data'],
            $formatted['changed_fields']
        );

        return $formatted;
    }

    /**
     * Mengambil ringkasan statistik log perubahan.
     */
    public function get_summary_stats($module = '')
    {
        $this->ensure_schema();
        $today = date('Y-m-d');

        $whereModule = '';
        $bindings = [];
        if (in_array($module, ['master_barang', 'master_supplier'], true)) {
            $whereModule = ' AND module = ?';
            $bindings[] = $module;
        }

        $sql = "SELECT
            COUNT(*) AS total_logs,
            SUM(CASE WHEN action = 'CREATE' THEN 1 ELSE 0 END) AS total_create,
            SUM(CASE WHEN action = 'UPDATE' THEN 1 ELSE 0 END) AS total_update,
            SUM(CASE WHEN action = 'DELETE' THEN 1 ELSE 0 END) AS total_delete,
            SUM(CASE WHEN source = 'API' THEN 1 ELSE 0 END) AS total_api,
            SUM(CASE WHEN source = 'WEB' THEN 1 ELSE 0 END) AS total_web,
            SUM(CASE WHEN DATE(created_at) = ? THEN 1 ELSE 0 END) AS today_logs
            FROM `{$this->table}`
            WHERE 1=1 {$whereModule}";

        $row = $this->db->query($sql, array_merge([$today], $bindings))->row_array();

        return [
            'total_logs'   => (int)($row['total_logs'] ?? 0),
            'total_create' => (int)($row['total_create'] ?? 0),
            'total_update' => (int)($row['total_update'] ?? 0),
            'total_delete' => (int)($row['total_delete'] ?? 0),
            'total_api'    => (int)($row['total_api'] ?? 0),
            'total_web'    => (int)($row['total_web'] ?? 0),
            'today_logs'   => (int)($row['today_logs'] ?? 0),
        ];
    }

    private function apply_filters(array $filters)
    {
        if (!empty($filters['module']) && in_array($filters['module'], ['master_barang', 'master_supplier'], true)) {
            $this->db->where('module', $filters['module']);
        }

        if (!empty($filters['action'])) {
            $action = strtoupper(trim((string)$filters['action']));
            if (in_array($action, ['CREATE', 'UPDATE', 'DELETE'], true)) {
                $this->db->where('action', $action);
            }
        }

        if (!empty($filters['source'])) {
            $source = strtoupper(trim((string)$filters['source']));
            if (in_array($source, ['API', 'WEB'], true)) {
                $this->db->where('source', $source);
            }
        }

        if (!empty($filters['record_id'])) {
            $this->db->where('record_id', (int)$filters['record_id']);
        }

        if (!empty($filters['record_code'])) {
            $this->db->where('record_code', trim((string)$filters['record_code']));
        }

        if (!empty($filters['date_from'])) {
            $this->db->where('DATE(created_at) >=', trim((string)$filters['date_from']));
        }

        if (!empty($filters['date_to'])) {
            $this->db->where('DATE(created_at) <=', trim((string)$filters['date_to']));
        }

        $search = trim((string)($filters['q'] ?? ($filters['search'] ?? '')));
        if ($search !== '') {
            $this->db->group_start();
            $this->db->like('record_code', $search);
            $this->db->or_like('record_name', $search);
            $this->db->or_like('actor_name', $search);
            $this->db->or_like('api_client_name', $search);
            $this->db->or_like('endpoint', $search);
            $this->db->or_like('note', $search);
            $this->db->group_end();
        }
    }

    private function format_log_row(array $row, $includeSnapshots = true)
    {
        $changedFields = json_decode((string)$row['changed_fields'], true);
        if (!is_array($changedFields)) {
            $changedFields = [];
        }

        $item = [
            'id'              => (int)$row['id'],
            'module'          => $row['module'],
            'action'          => $row['action'],
            'record_id'       => (int)$row['record_id'],
            'record_code'     => $row['record_code'],
            'record_name'     => $row['record_name'],
            'source'          => $row['source'],
            'http_method'     => $row['http_method'],
            'endpoint'        => $row['endpoint'],
            'actor_type'      => $row['actor_type'],
            'actor_id'        => $row['actor_id'],
            'actor_name'      => $row['actor_name'],
            'api_client_id'   => $row['api_client_id'] !== null ? (int)$row['api_client_id'] : null,
            'api_client_name' => $row['api_client_name'],
            'ip_address'      => $row['ip_address'],
            'user_agent'      => $row['user_agent'],
            'changed_fields'  => $changedFields,
            'note'            => $row['note'],
            'created_at'      => $row['created_at'],
        ];

        if ($includeSnapshots) {
            $before = json_decode((string)$row['before_data'], true);
            $after = json_decode((string)$row['after_data'], true);
            $item['before_data'] = is_array($before) ? $before : null;
            $item['after_data'] = is_array($after) ? $after : null;
        }

        return $item;
    }

    /**
     * Membandingkan snapshot sebelum dan sesudah untuk mengetahui kolom mana saja yang berubah.
     */
    private function compute_changed_fields(array $beforeData, array $afterData)
    {
        $allKeys = array_unique(array_merge(array_keys($beforeData), array_keys($afterData)));
        $changed = [];

        foreach ($allKeys as $key) {
            $beforeVal = array_key_exists($key, $beforeData) ? $this->normalize_compare_value($beforeData[$key]) : null;
            $afterVal = array_key_exists($key, $afterData) ? $this->normalize_compare_value($afterData[$key]) : null;

            if ($beforeVal !== $afterVal) {
                $changed[] = $key;
            }
        }

        return $changed;
    }

    private function normalize_compare_value($value)
    {
        if ($value === null) {
            return '';
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_numeric($value)) {
            // Normalisasi angka desimal agar 0.00 dan 0 tidak terbaca sebagai perubahan palsu
            $numStr = (string)$value;
            if (strpos($numStr, '.') !== false) {
                $numStr = rtrim(rtrim($numStr, '0'), '.');
            }
            return $numStr === '-0' ? '0' : $numStr;
        }
        if (is_array($value) || is_object($value)) {
            return json_encode($value);
        }
        return trim((string)$value);
    }

    private function build_diff_items($action, $beforeData, $afterData, array $changedFields)
    {
        $before = is_array($beforeData) ? $beforeData : [];
        $after = is_array($afterData) ? $afterData : [];
        $keys = !empty($changedFields)
            ? $changedFields
            : array_unique(array_merge(array_keys($before), array_keys($after)));

        $items = [];
        foreach ($keys as $key) {
            $items[] = [
                'field'  => $key,
                'before' => array_key_exists($key, $before) ? $before[$key] : null,
                'after'  => array_key_exists($key, $after) ? $after[$key] : null,
                'is_changed' => ($action !== 'UPDATE') || in_array($key, $changedFields, true),
            ];
        }

        return $items;
    }

    private function truncate_nullable($value, $maxLen)
    {
        if ($value === null) {
            return null;
        }
        $str = trim((string)$value);
        if ($str === '') {
            return null;
        }
        return mb_substr($str, 0, (int)$maxLen);
    }

    private function resolve_client_ip()
    {
        $headers = [
            'HTTP_CF_CONNECTING_IP',
            'HTTP_X_FORWARDED_FOR',
            'HTTP_CLIENT_IP',
            'HTTP_X_REAL_IP',
        ];

        foreach ($headers as $header) {
            if (!empty($_SERVER[$header])) {
                $parts = explode(',', $_SERVER[$header]);
                $ip = trim($parts[0]);
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }

        return isset($this->input) ? ($this->input->ip_address() ?: '127.0.0.1') : '127.0.0.1';
    }
}
