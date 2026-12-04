<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Library Api_auth_service
 * Menangani CORS, pembacaan header HTTP, parsing JSON request body,
 * autentikasi API Key + Scope, serta pembentukan konteks aktor untuk audit log.
 */
class Api_auth_service
{
    private $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->load->model('M_ApiClient');
        date_default_timezone_set('Asia/Jakarta');
    }

    /**
     * Mengatur header CORS dan menghentikan preflight OPTIONS secara langsung.
     */
    public function apply_cors()
    {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-Key, X-Actor-Name, X-Actor-Id, X-HTTP-Method-Override, X-Requested-With');

        if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'OPTIONS') {
            http_response_code(204);
            exit;
        }
    }

    /**
     * Mengambil seluruh header HTTP dalam format lowercase key secara defensif.
     */
    public function get_request_headers()
    {
        $headers = [];

        if (function_exists('getallheaders')) {
            foreach ((array)getallheaders() as $key => $val) {
                $headers[strtolower((string)$key)] = trim((string)$val);
            }
        } elseif (function_exists('apache_request_headers')) {
            foreach ((array)apache_request_headers() as $key => $val) {
                $headers[strtolower((string)$key)] = trim((string)$val);
            }
        }

        foreach ($_SERVER as $key => $val) {
            if (strpos($key, 'HTTP_') === 0) {
                $headerName = strtolower(str_replace('_', '-', substr($key, 5)));
                if (!isset($headers[$headerName])) {
                    $headers[$headerName] = trim((string)$val);
                }
            }
        }

        if (empty($headers['authorization'])) {
            $authRaw = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
            if ($authRaw !== '') {
                $headers['authorization'] = trim((string)$authRaw);
            }
        }

        return $headers;
    }

    /**
     * Mengekstrak API Key dari X-API-Key, Authorization: Bearer <key>, atau query ?api_key=.
     */
    public function extract_api_key()
    {
        $headers = $this->get_request_headers();

        if (!empty($headers['x-api-key'])) {
            return $headers['x-api-key'];
        }

        if (!empty($headers['authorization'])) {
            if (preg_match('/^Bearer\s+(.+)$/i', $headers['authorization'], $matches)) {
                return trim($matches[1]);
            }
        }

        $queryKey = $this->CI->input->get('api_key', true);
        if (!empty($queryKey)) {
            return trim((string)$queryKey);
        }

        return '';
    }

    /**
     * Mendeteksi HTTP method aktual dengan dukungan X-HTTP-Method-Override / _method.
     */
    public function get_http_method()
    {
        $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $headers = $this->get_request_headers();

        if ($method === 'POST') {
            if (!empty($headers['x-http-method-override'])) {
                $override = strtoupper(trim($headers['x-http-method-override']));
                if (in_array($override, ['PUT', 'PATCH', 'DELETE'], true)) {
                    return $override;
                }
            }
            $postOverride = $this->CI->input->post('_method', true);
            if (!empty($postOverride)) {
                $override = strtoupper(trim((string)$postOverride));
                if (in_array($override, ['PUT', 'PATCH', 'DELETE'], true)) {
                    return $override;
                }
            }
        }

        return $method;
    }

    /**
     * Membaca dan mem-parsing body request JSON atau form-urlencoded.
     * Mengembalikan array ['ok' => bool, 'data' => array, 'error' => string].
     */
    public function get_request_payload()
    {
        $rawBody = file_get_contents('php://input');
        $rawTrim = trim((string)$rawBody);

        if ($rawTrim !== '') {
            $contentType = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
            $looksJson = strpos($contentType, 'application/json') !== false
                || substr($rawTrim, 0, 1) === '{'
                || substr($rawTrim, 0, 1) === '[';

            if ($looksJson) {
                $decoded = json_decode($rawTrim, true);
                if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
                    return [
                        'ok'    => false,
                        'data'  => [],
                        'error' => 'Format JSON pada request body tidak valid: ' . json_last_error_msg(),
                    ];
                }
                return ['ok' => true, 'data' => $decoded, 'error' => ''];
            }

            if (!empty($_POST)) {
                return ['ok' => true, 'data' => $_POST, 'error' => ''];
            }

            $parsed = [];
            parse_str($rawTrim, $parsed);
            if (is_array($parsed) && !empty($parsed)) {
                return ['ok' => true, 'data' => $parsed, 'error' => ''];
            }
        }

        if (!empty($_POST)) {
            return ['ok' => true, 'data' => $_POST, 'error' => ''];
        }

        return ['ok' => true, 'data' => [], 'error' => ''];
    }

    public function get_client_ip()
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

        return $this->CI->input->ip_address() ?: '127.0.0.1';
    }

    /**
     * Mengautentikasi request API dan mengembalikan konteks aktor terstruktur.
     * Jika gagal, fungsi langsung mengembalikan null setelah menulis response JSON error.
     */
    public function authenticate($requiredScope = '')
    {
        $apiKey = $this->extract_api_key();
        if ($apiKey === '') {
            $this->json_response([
                'status'     => false,
                'error_code' => 'MISSING_API_KEY',
                'message'    => 'API Key wajib disertakan pada header X-API-Key atau Authorization: Bearer <api_key>.',
            ], 401);
            return null;
        }

        $clientIp = $this->get_client_ip();
        $authResult = $this->CI->M_ApiClient->authenticate($apiKey, $clientIp);

        if (empty($authResult['valid'])) {
            $statusCode = (int)($authResult['code'] ?? 401);
            $this->json_response([
                'status'     => false,
                'error_code' => $statusCode === 403 ? 'FORBIDDEN_API_KEY' : 'INVALID_API_KEY',
                'message'    => $authResult['message'] ?? 'Autentikasi API gagal.',
            ], $statusCode);
            return null;
        }

        $client = $authResult['client'];
        if ($requiredScope !== '' && !$this->CI->M_ApiClient->has_scope($client, $requiredScope)) {
            $this->json_response([
                'status'     => false,
                'error_code' => 'INSUFFICIENT_SCOPE',
                'message'    => 'API Key tidak memiliki izin scope (' . $requiredScope . ') untuk endpoint ini.',
            ], 403);
            return null;
        }

        $headers = $this->get_request_headers();
        $externalActorName = trim((string)($headers['x-actor-name'] ?? ''));
        $externalActorId = trim((string)($headers['x-actor-id'] ?? ''));

        $actorName = $externalActorName !== ''
            ? $externalActorName . ' [API: ' . $client['client_name'] . ']'
            : 'API Client: ' . $client['client_name'];

        return [
            'source'          => 'API',
            'actor_type'      => 'API_CLIENT',
            'actor_id'        => $externalActorId !== '' ? $externalActorId : (string)$client['id'],
            'actor_name'      => $actorName,
            'api_client_id'   => (int)$client['id'],
            'api_client_name' => $client['client_name'],
            'ip_address'      => $clientIp,
            'user_agent'      => (string)$this->CI->input->user_agent(),
            'client'          => $client,
        ];
    }

    /**
     * Mengirim response JSON standar UTF-8 dan menutup output CodeIgniter.
     */
    public function json_response(array $payload, $httpCode = 200)
    {
        return $this->CI->output
            ->set_status_header((int)$httpCode)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
