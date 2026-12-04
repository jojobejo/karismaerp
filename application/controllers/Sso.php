<?php
defined('BASEPATH') or exit('No direct script access allowed');

/** Portal SSO client using Authorization Code + PKCE (S256). */
class Sso extends CI_Controller
{
    private $portal_base;
    private $client_id;
    private $client_secret;
    private $callback_url;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('M_Auth');
        $this->config->load('sso');
        $sso_config = $this->config->item('portal_sso');
        $this->portal_base = $sso_config['portal_base'];
        $this->client_id = $sso_config['client_id'];
        $this->client_secret = $sso_config['client_secret'];
        $this->callback_url = $sso_config['callback_url'];
    }

    public function start()
    {
        if ($this->session->userdata('logged_in')) {
            // A Portal launch should authenticate the current Portal identity,
            // even when this browser still has a session for another local user.
            $this->session->unset_userdata(array(
                'logged_in', 'id', 'id_user', 'username', 'nik', 'departemen',
                'lv', 'jobdesk', 'nama', 'tim', 'wilayah', 'last_activity',
                'auth_source', 'sso_sub', 'login_method'
            ));
        }
        if (!$this->configuration_is_valid()) {
            $this->fail('SSO belum dikonfigurasi. Hubungi administrator aplikasi.');
            return;
        }

        try {
            $state = $this->base64url_encode(random_bytes(32));
            $verifier = $this->base64url_encode(random_bytes(64));
        } catch (Exception $e) {
            log_message('error', 'SSO: secure random generator unavailable.');
            $this->fail('SSO tidak dapat dimulai. Silakan coba kembali.');
            return;
        }

        $challenge = $this->base64url_encode(hash('sha256', $verifier, true));
        $this->session->set_userdata(array(
            'sso_state' => $state,
            'sso_verifier' => $verifier,
            'sso_started_at' => time()
        ));

        $query = http_build_query(array(
            'client_id' => $this->client_id,
            'redirect_uri' => $this->callback_url,
            'state' => $state,
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256'
        ), '', '&', PHP_QUERY_RFC3986);
        redirect($this->portal_base . '/sso/authorize?' . $query);
    }

    public function callback()
    {
        $expected_state = (string) $this->session->userdata('sso_state');
        $verifier = (string) $this->session->userdata('sso_verifier');
        $started_at = (int) $this->session->userdata('sso_started_at');
        $state = (string) $this->input->get('state', false);
        $code = (string) $this->input->get('code', false);
        $portal_error = (string) $this->input->get('error', false);

        // Consume the transaction before doing any network request: callbacks are one-use.
        $this->clear_transaction();
        if ($expected_state === '' || $verifier === '' || !$started_at || time() - $started_at > 600 ||
            $state === '' || !hash_equals($expected_state, $state)) {
            $this->fail('Permintaan login SSO tidak valid atau sudah kedaluwarsa. Silakan mulai lagi.');
            return;
        }
        if ($portal_error !== '' || $code === '') {
            log_message('info', 'SSO authorization was not completed.');
            $this->fail('Login Portal tidak berhasil atau akses aplikasi belum diberikan.');
            return;
        }
        if (!$this->configuration_is_valid()) {
            $this->fail('SSO belum dikonfigurasi. Hubungi administrator aplikasi.');
            return;
        }

        $response = $this->exchange_code($code, $verifier);
        if ($response === false) {
            $this->fail('Portal tidak dapat memvalidasi login. Silakan coba lagi.');
            return;
        }
        $data = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();
        $user = isset($data['user']) && is_array($data['user']) ? $data['user'] : array();
        if (empty($response['success']) || !isset($data['app_code']) ||
            !hash_equals($this->client_id, (string) $data['app_code']) ||
            !isset($data['state']) || !hash_equals($expected_state, (string) $data['state'])) {
            log_message('error', 'SSO token response failed client or state validation.');
            $this->fail('Respons login Portal tidak valid. Silakan coba lagi.');
            return;
        }

        $auth_source = isset($user['auth_source']) ? trim((string) $user['auth_source']) : '';
        $sub = isset($user['sub']) ? trim((string) $user['sub']) : '';
        $portal_username = isset($user['username']) ? trim((string) $user['username']) : '';
        $assigned_username = isset($user['client_account_username'])
            ? trim((string) $user['client_account_username']) : '';
        if ($sub === '' || $auth_source === '') {
            $this->fail('Identitas Portal tidak lengkap. Hubungi administrator.');
            return;
        }

        $account = null;
        // An account explicitly assigned to this Portal user takes precedence.
        // Use the stable identity mapping when no client account was assigned.
        if ($assigned_username !== '') {
            $account = $this->M_Auth->find_active_account_by_username($assigned_username);
        } else {
            $account = $this->M_Auth->find_sso_account($auth_source, $sub);
        }
        if (!$account) {
            if ($assigned_username !== '') {
                log_message('warning', 'SSO account assignment did not match a local account.');
                $this->fail('Akun lokal yang ditetapkan Portal tidak ditemukan. Pastikan client_account_username cocok dengan username aktif di aplikasi.');
            } else {
                log_message('warning', 'SSO identity has no local account mapping.');
                $this->fail('Akses Portal sudah lolos, tetapi akun Portal belum ditautkan ke akun lokal. Tetapkan client_account_username di Portal atau buat pemetaan identitas ke akun lokal.');
            }
            return;
        }

        if (!$this->M_Auth->save_sso_mapping(
            $account->id,
            $auth_source,
            $sub,
            $assigned_username !== ''
        )) {
            log_message('error', 'SSO identity mapping could not be stored.');
            $this->fail('Pemetaan akun gagal divalidasi. Hubungi administrator.');
            return;
        }

        $this->session->sess_regenerate(true);
        $this->session->set_userdata('logged_in', true);
        $this->session->set_userdata(array(
            'id' => $account->id,
            'id_user' => $account->id,
            'username' => $account->username,
            'nik' => $account->nik,
            'departemen' => $account->departemen,
            'lv' => $account->akses_lv,
            'jobdesk' => $account->jobdesk,
            'nama' => $account->nm_karyawan,
            'tim' => $account->tim,
            'wilayah' => $account->wilayah,
            'last_activity' => time(),
            'auth_source' => $auth_source,
            'sso_sub' => $sub,
            'login_method' => 'portal_sso'
        ));
        $this->redirect_after_login($account);
    }

    private function redirect_after_login($account)
    {
        $username = strtolower(trim((string) $account->username));
        $nik = trim((string) $account->nik);
        $jobdesk = strtoupper(trim((string) $account->jobdesk));

        if (in_array($username, array('direktur2', 'kiudir'), true) ||
            $nik === 'QIUK00010001' || $jobdesk === 'DIREKTURCK') {
            redirect('checker/dashboard');
        } elseif (in_array($jobdesk, array('ADMLOG', 'CHECKER', 'MANAGERWH', 'SALESCK', 'MANAGERCK'), true)) {
            redirect('checker');
        } elseif ($jobdesk === 'LOGISTIK') {
            redirect('logistik');
        } elseif ($jobdesk === 'ADMINICS') {
            redirect('ics/ics_diffrent');
        } elseif (in_array($jobdesk, array('ADMINKEU', 'ADMINPURCHASING', 'ADMINKEUTC'), true)) {
            redirect('keuangan');
        } elseif ($jobdesk === 'ADMINGA') {
            redirect('schedule_direktur');
        } elseif ($jobdesk === 'STOCKOPNAME') {
            redirect('stockopname');
        } elseif ($jobdesk === 'ADMIN') {
            redirect('extravaganza');
        } elseif ($jobdesk === 'SALESONLINE') {
            redirect('stock');
        } elseif ($jobdesk === 'SALESCOUNTER') {
            redirect('sales_report');
        } elseif ($jobdesk === 'SALES') {
            redirect('kiu_katalog');
        } elseif ($jobdesk === 'DISTRIBUSI') {
            redirect('logistik/distibusi');
        } elseif ($jobdesk === 'ADMINLOGLPB') {
            redirect('ics/icspo');
        } elseif ($jobdesk === 'SC') {
            redirect('sales_order');
        }

        redirect('dashboard');
    }

    private function exchange_code($code, $verifier)
    {
        if (!function_exists('curl_init')) {
            log_message('error', 'SSO: PHP cURL extension is unavailable.');
            return false;
        }
        $curl = curl_init($this->portal_base . '/api/sso/token');
        curl_setopt_array($curl, array(
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query(array(
                'client_id' => $this->client_id,
                'client_secret' => $this->client_secret,
                'code' => $code,
                'redirect_uri' => $this->callback_url,
                'code_verifier' => $verifier
            ), '', '&', PHP_QUERY_RFC3986),
            CURLOPT_HTTPHEADER => array('Content-Type: application/x-www-form-urlencoded'),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2
        ));
        $body = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($curl);
        curl_close($curl);
        if ($body === false || $status < 200 || $status >= 300) {
            log_message('error', 'SSO token request failed; HTTP ' . $status . ($curl_error ? ', transport error.' : '.'));
            return false;
        }
        $decoded = json_decode($body, true);
        return is_array($decoded) ? $decoded : false;
    }

    private function configuration_is_valid()
    {
        return $this->portal_base !== '' && $this->client_id !== '' && $this->client_secret !== '' &&
            $this->callback_url !== '' && stripos($this->portal_base, 'https://') === 0 &&
            stripos($this->callback_url, 'https://') === 0;
    }

    private function clear_transaction()
    {
        $this->session->unset_userdata(array('sso_state', 'sso_verifier', 'sso_started_at'));
    }

    private function fail($message)
    {
        $this->clear_transaction();
        $this->session->set_flashdata('gagal', $message);
        redirect('Auth');
    }

    private function base64url_encode($value)
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
