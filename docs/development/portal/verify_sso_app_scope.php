<?php
// Jalankan melalui CLI; seluruh data uji berada dalam tabel sementara koneksi ini.
if (PHP_SAPI !== 'cli') exit('Hanya CLI.');
define('BASEPATH', dirname(__DIR__, 3) . '/system/');
define('APPPATH', dirname(__DIR__, 3) . '/application/');
define('ENVIRONMENT', 'development');
function log_message($level, $message) {}
function is_php($version) { return version_compare(PHP_VERSION, $version, '>='); }
function config_item($name) { return null; }
function show_error($message, $status = 500) { throw new RuntimeException($message); }
function show_404() { throw new RuntimeException('Tidak ditemukan.'); }
function redirect($uri) { throw new SsoTestRedirect($uri); }
class SsoTestRedirect extends RuntimeException {}
class CI_Controller {}
class CI_Model { public $db; }
require APPPATH . 'config/database.php';
require BASEPATH . 'database/DB.php';
$connectionConfig = $db[$active_group];
$connectionConfig['db_debug'] = false;
$connectionConfig['pconnect'] = false;
$connection = DB($connectionConfig, true);
foreach (['tb_portal_sso_client_account', 'tb_portal_sso_client_account_assignment', 'tb_portal_sso_login_history'] as $table) {
    $definition = $connection->query('SHOW CREATE TABLE ' . $table)->row_array();
    $sql = preg_replace('/^CREATE TABLE/', 'CREATE TEMPORARY TABLE', $definition['Create Table']);
    if (!$connection->query($sql)) throw new RuntimeException('Tabel sementara gagal dibuat: ' . json_encode($connection->error()));
}
require APPPATH . 'models/M_PortalSsoClientAccounts.php';
require APPPATH . 'models/M_PortalSsoLoginHistory.php';
require APPPATH . 'controllers/admin/C_PortalSsoClients.php';
class SsoTestSession {
    public $values = [];
    public function userdata($key) { return $this->values[$key] ?? null; }
    public function set_userdata($key, $value) { $this->values[$key] = $value; }
    public function unset_userdata($key) { unset($this->values[$key]); }
    public function set_flashdata($key, $value) { $this->values[$key] = $value; }
}
class SsoTestInput {
    public $values = [];
    public function post($key, $clean = false) { return $this->values[$key] ?? null; }
    public function method($upper = false) { return 'POST'; }
}
class SsoTestConfig {
    public function item($name, $group = null) { return str_repeat('k', 64); }
}
class SsoTestClient {
    public function client_by_code($code) { return ['app_code' => $code]; }
}
class SsoTestAccounts extends M_PortalSsoClientAccounts {
    public $failOn = null;
    public function save_imported_account($appCode, $username, $encryptedPassword, $updatedBy) {
        if ($username === $this->failOn) return false;
        return parent::save_imported_account($appCode, $username, $encryptedPassword, $updatedBy);
    }
}
function check($condition, $message) {
    if (!$condition) throw new RuntimeException($message);
    echo 'LULUS: ' . $message . PHP_EOL;
}
$accounts = new SsoTestAccounts();
$accounts->db = $connection;
$controller = (new ReflectionClass('C_PortalSsoClients'))->newInstanceWithoutConstructor();
$controller->db = $connection;
$controller->session = new SsoTestSession();
$controller->input = new SsoTestInput();
$controller->config = new SsoTestConfig();
$controller->portalSso = new SsoTestClient();
$controller->clientAccounts = $accounts;
$controller->session->values['id'] = 1;
function runImport($controller, $code, $rows, $appColumn = '') {
    $path = tempnam(sys_get_temp_dir(), 'sso_scope_');
    $handle = fopen($path, 'wb');
    foreach ($rows as $row) fputcsv($handle, $row);
    fclose($handle);
    $controller->session->values['portal_sso_admin_csrf'] = 'test-token';
    $controller->session->values['portal_sso_pending_client_import'] = [
        'app_code' => $code, 'path' => $path, 'expires_at' => time() + 600,
        'token' => 'upload-token', 'headers' => $rows[0], 'delimiter' => ',',
    ];
    $controller->input->values = ['form_token' => 'test-token', 'upload_token' => 'upload-token',
        'username_column' => '0', 'password_column' => '1', 'app_code_column' => $appColumn];
    try { $controller->import_accounts($code); }
    catch (SsoTestRedirect $redirect) {}
    finally { if (is_file($path)) unlink($path); }
    return $controller->session->values['portal_sso_accounts_notice'];
}
function passwordFor($connection, $code, $username) {
    $row = $connection->get_where('tb_portal_sso_client_account', ['app_code' => $code, 'username' => $username])->row_array();
    if (!$row) return null;
    $payload = base64_decode($row['password_encrypted']);
    $key = getenv('PORTAL_SSO_ENCRYPTION_KEY');
    if ($key === false || $key === '') $key = str_repeat('k', 64);
    return openssl_decrypt(substr($payload, 28), 'aes-256-gcm', hash('sha256', $key, true), OPENSSL_RAW_DATA, substr($payload, 0, 12), substr($payload, 12, 16));
}
$header = ['username', 'password', 'app_code'];
runImport($controller, 'scope_a', [$header, ['admin', 'first'], ['ADMIN', 'last']]);
check(passwordFor($connection, 'scope_a', 'admin') === 'last', 'Username berulang mengikuti kolasi database dan memakai baris terakhir.');
runImport($controller, 'scope_b', [$header, ['admin', 'other']]);
check(passwordFor($connection, 'scope_a', 'admin') === 'last' && passwordFor($connection, 'scope_b', 'admin') === 'other', 'Username sama pada dua aplikasi tetap terpisah.');
$notice = runImport($controller, 'scope_a', [$header, ['admin', 'new-a', 'scope_a'], ['admin', 'wrong', 'scope_b']], '2');
check(passwordFor($connection, 'scope_a', 'admin') === 'new-a' && passwordFor($connection, 'scope_b', 'admin') === 'other', 'CSV gabungan hanya mengubah aplikasi tujuan.');
check(strpos($notice, '1 baris aplikasi lain') !== false, 'Ringkasan menampilkan baris aplikasi lain yang dilewati.');
$accounts->failOn = 'fail';
runImport($controller, 'scope_a', [$header, ['admin', 'rollback'], ['fail', 'failure']]);
check(passwordFor($connection, 'scope_a', 'admin') === 'new-a', 'Kegagalan model membatalkan seluruh transaksi impor.');
$accounts->failOn = null;
runImport($controller, 'scope_a', [$header, ['admin', 'invalid', '']], '2');
check(passwordFor($connection, 'scope_a', 'admin') === 'new-a', 'Kode aplikasi kosong pada CSV gabungan tidak mengubah akun.');
$history = new M_PortalSsoLoginHistory();
$history->db = $connection;
foreach (['scope_a', 'scope_b'] as $code) {
    $account = $connection->get_where('tb_portal_sso_client_account', ['app_code' => $code, 'username' => 'admin'])->row_array();
    $connection->insert('tb_portal_sso_client_account_assignment', ['app_code' => $code, 'account_id' => $account['id'], 'auth_source' => 'tb_users', 'user_id' => 1]);
}
$event = ['event_id' => str_repeat('a', 64), 'app_code' => 'scope_a', 'auth_source' => 'tb_users', 'user_id' => 1, 'account_username' => 'admin', 'source_ip' => null, 'user_agent' => null];
check($history->record_success($event), 'Log aplikasi pertama tersimpan.');
$event['app_code'] = 'scope_b';
check($history->record_success($event), 'Event ID dan username sama pada aplikasi lain tetap tersimpan.');
check($history->record_success($event) && $connection->count_all('tb_portal_sso_login_history') === 2, 'Pengiriman ulang log aplikasi yang sama tetap idempoten.');
$event['user_id'] = 2;
check(!$history->record_success($event), 'Log ditolak ketika pengguna tidak memiliki penugasan aplikasi.');
$event['user_id'] = 1;
$event['app_code'] = 'scope_a';
$event['event_id'] = str_repeat('b', 64);
$legacy = $connection->get_where('tb_portal_sso_login_history', ['app_code' => 'scope_a'])->row_array();
unset($legacy['id']);
$legacy['event_key_hash'] = hash('sha256', $event['event_id']);
$connection->insert('tb_portal_sso_login_history', $legacy);
check($history->record_success($event) && $connection->count_all('tb_portal_sso_login_history') === 3, 'Pengiriman ulang log format lama tetap dikenali.');
$event['app_code'] = 'scope_b';
check($history->record_success($event) && $connection->count_all('tb_portal_sso_login_history') === 4, 'Log lama aplikasi pertama tidak menghalangi aplikasi kedua.');
$connection->close();
echo 'Selesai; tabel sementara terhapus saat koneksi ditutup.' . PHP_EOL;
