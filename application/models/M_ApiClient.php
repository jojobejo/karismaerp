<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Model M_ApiClient
 * Mengelola daftar klien eksternal/internal serta autentikasi API Key dan Scope.
 */
class M_ApiClient extends CI_Model
{
    private $table = 'tb_api_clients';

    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
    }

    /**
     * Memastikan tabel tb_api_clients tersedia dan memiliki minimal 1 client default.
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
                `id` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
                `client_name` VARCHAR(120) NOT NULL,
                `client_code` VARCHAR(60) NOT NULL,
                `api_key` VARCHAR(128) NOT NULL,
                `scopes` VARCHAR(255) NOT NULL DEFAULT 'master_barang:read,master_barang:write,master_supplier:read,master_supplier:write',
                `allowed_ips` TEXT NULL DEFAULT NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `last_used_at` DATETIME NULL DEFAULT NULL,
                `last_used_ip` VARCHAR(45) NULL DEFAULT NULL,
                `created_by` VARCHAR(100) NULL DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_api_client_code` (`client_code`),
                UNIQUE KEY `uniq_api_client_key` (`api_key`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }

        if ($this->db->count_all($this->table) === 0) {
            $this->db->insert($this->table, [
                'client_name' => 'KARISMA Internal Integration',
                'client_code' => 'karisma_internal',
                'api_key'     => $this->generate_api_key(),
                'scopes'      => 'master_barang:read,master_barang:write,master_supplier:read,master_supplier:write',
                'is_active'   => 1,
                'created_by'  => 'system',
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
        }
    }

    /**
     * Menghasilkan API key acak dengan prefix kerp_.
     */
    public function generate_api_key()
    {
        if (function_exists('random_bytes')) {
            return 'kerp_' . bin2hex(random_bytes(24));
        }

        return 'kerp_' . sha1(uniqid('kerp', true) . mt_rand());
    }

    public function get_all()
    {
        $this->ensure_schema();
        return $this->db->order_by('id', 'DESC')->get($this->table)->result_array();
    }

    public function get_by_id($id)
    {
        $this->ensure_schema();
        return $this->db->where('id', (int)$id)->get($this->table)->row_array();
    }

    public function get_by_api_key($apiKey)
    {
        $this->ensure_schema();
        $apiKey = trim((string)$apiKey);
        if ($apiKey === '') {
            return null;
        }
        return $this->db->where('api_key', $apiKey)->get($this->table)->row_array();
    }

    public function get_by_code($clientCode, $excludeId = 0)
    {
        $this->ensure_schema();
        $this->db->where('client_code', trim((string)$clientCode));
        if ((int)$excludeId > 0) {
            $this->db->where('id !=', (int)$excludeId);
        }
        return $this->db->get($this->table)->row_array();
    }

    /**
     * Memvalidasi API Key, status aktif, dan whitelist IP (jika diisi).
     */
    public function authenticate($apiKey, $clientIp = '')
    {
        $client = $this->get_by_api_key($apiKey);
        if (!$client) {
            return ['valid' => false, 'code' => 401, 'message' => 'API Key tidak valid atau tidak terdaftar.'];
        }

        if ((int)$client['is_active'] !== 1) {
            return ['valid' => false, 'code' => 403, 'message' => 'API Key sedang dinonaktifkan oleh administrator.'];
        }

        $allowedIpsRaw = trim((string)($client['allowed_ips'] ?? ''));
        if ($allowedIpsRaw !== '' && $clientIp !== '') {
            $allowedIps = array_filter(array_map('trim', preg_split('/[\r\n,]+/', $allowedIpsRaw)));
            if (!empty($allowedIps) && !in_array($clientIp, $allowedIps, true)) {
                return ['valid' => false, 'code' => 403, 'message' => 'IP address (' . $clientIp . ') tidak diizinkan menggunakan API Key ini.'];
            }
        }

        $this->db->where('id', (int)$client['id'])->update($this->table, [
            'last_used_at' => date('Y-m-d H:i:s'),
            'last_used_ip' => $clientIp !== '' ? mb_substr($clientIp, 0, 45) : null,
        ]);

        return ['valid' => true, 'client' => $client];
    }

    /**
     * Memeriksa apakah API client memiliki scope yang diminta.
     */
    public function has_scope(array $client, $requiredScope)
    {
        $requiredScope = trim((string)$requiredScope);
        if ($requiredScope === '') {
            return true;
        }

        $scopesRaw = trim((string)($client['scopes'] ?? ''));
        if ($scopesRaw === '*') {
            return true;
        }

        $clientScopes = array_filter(array_map('trim', explode(',', $scopesRaw)));
        if (in_array('*', $clientScopes, true)) {
            return true;
        }

        // Dukungan pemeriksaan banyak scope (dipisah |) jika salah satu sudah mencukupi
        $candidates = array_filter(array_map('trim', explode('|', $requiredScope)));
        foreach ($candidates as $candidate) {
            if (in_array($candidate, $clientScopes, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Cegah insert tanpa ID otomatis pada tabel hasil impor yang belum lengkap.
     */
    public function is_key_schema_ready()
    {
        $this->ensure_schema();
        $columns = $this->db->query("SHOW COLUMNS FROM `{$this->table}` WHERE Field = 'id'")->row_array();
        $indexes = $this->db->query("SHOW INDEX FROM `{$this->table}`")->result_array();
        $uniqueColumns = [];
        foreach ($indexes as $index) {
            if ((int)$index['Non_unique'] === 0) {
                $uniqueColumns[$index['Key_name']][] = $index['Column_name'];
            }
        }
        return $columns && strpos($columns['Extra'], 'auto_increment') !== false
            && isset($uniqueColumns['PRIMARY']) && $uniqueColumns['PRIMARY'] === ['id']
            && in_array(['client_code'], $uniqueColumns, true)
            && in_array(['api_key'], $uniqueColumns, true);
    }

    public function create_client(array $input)
    {
        $this->ensure_schema();

        if (!$this->is_key_schema_ready()) {
            return 0;
        }

        $data = [
            'client_name' => trim((string)$input['client_name']),
            'client_code' => trim((string)$input['client_code']),
            'api_key'     => !empty($input['api_key']) ? trim((string)$input['api_key']) : $this->generate_api_key(),
            'scopes'      => $this->normalize_scopes($input['scopes'] ?? ''),
            'allowed_ips' => trim((string)($input['allowed_ips'] ?? '')) ?: null,
            'is_active'   => isset($input['is_active']) ? ((int)$input['is_active'] === 0 ? 0 : 1) : 1,
            'created_by'  => trim((string)($input['created_by'] ?? 'admin')),
            'created_at'  => date('Y-m-d H:i:s'),
        ];

        if (!$this->db->insert($this->table, $data)) {
            return 0;
        }

        return (int)$this->db->insert_id();
    }

    public function update_client($id, array $input)
    {
        $this->ensure_schema();
        $data = [
            'client_name' => trim((string)$input['client_name']),
            'scopes'      => $this->normalize_scopes($input['scopes'] ?? ''),
            'allowed_ips' => trim((string)($input['allowed_ips'] ?? '')) ?: null,
        ];
        return (bool)$this->db->where('id', (int)$id)->update($this->table, $data);
    }

    public function regenerate_key($id)
    {
        $this->ensure_schema();
        $newKey = $this->generate_api_key();
        $ok = $this->db->where('id', (int)$id)->update($this->table, ['api_key' => $newKey]);
        return $ok ? $newKey : false;
    }

    public function toggle_status($id)
    {
        $client = $this->get_by_id($id);
        if (!$client) {
            return null;
        }
        $nextStatus = ((int)$client['is_active'] === 1) ? 0 : 1;
        $ok = $this->db->where('id', (int)$id)->update($this->table, ['is_active' => $nextStatus]);
        return $ok ? $nextStatus : null;
    }

    public function delete_client($id)
    {
        $this->ensure_schema();
        return (bool)$this->db->where('id', (int)$id)->delete($this->table);
    }

    private function normalize_scopes($scopes)
    {
        $allowed = [
            '*',
            'master_barang:read',
            'master_barang:write',
            'master_supplier:read',
            'master_supplier:write',
        ];

        if (is_array($scopes)) {
            $list = $scopes;
        } else {
            $list = explode(',', (string)$scopes);
        }

        $clean = [];
        foreach ($list as $item) {
            $item = trim((string)$item);
            if ($item !== '' && in_array($item, $allowed, true) && !in_array($item, $clean, true)) {
                $clean[] = $item;
            }
        }

        if (empty($clean)) {
            return 'master_barang:read,master_barang:write,master_supplier:read,master_supplier:write';
        }

        return implode(',', $clean);
    }
}
