<?php
// Uji integrasi lokal; semua perubahan data pengujian dibatalkan dengan rollback.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
chdir(dirname(__DIR__));
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['SCRIPT_NAME'] = '/karismaerp/index.php';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['argv'] = [__FILE__, 'api/v1/health'];
ob_start();
require 'index.php';
ob_end_clean();
$CI =& get_instance();
// CI melewati header HTTP pada CLI; catat status dari layanan output untuk pengujian.
class ApiDocsTestOutput extends CI_Output
{
    public $statusCode = 200;
    public function set_status_header($code = 200, $text = '')
    {
        $this->statusCode = (int)$code;
        return parent::set_status_header($code, $text);
    }
}
$CI->output = new ApiDocsTestOutput();
$CI->session->set_userdata(['logged_in' => true, 'username' => 'admin']);
require_once APPPATH . 'controllers/api/C_ApiDocs.php';
$CI->load->model('M_ApiClient', 'apiClientModel');
$CI->load->model('M_Dashboard');
// Gunakan layanan CI aktif karena satu proses CI hanya mendukung satu konstruktor controller.
$docs = (new ReflectionClass('C_ApiDocs'))->newInstanceWithoutConstructor();
foreach (get_object_vars($CI) as $property => $service) {
    $docs->$property = $service;
}
$CI->apiClientModel->ensure_schema();
$before = $CI->db->count_all('tb_api_clients');
$CI->db->trans_begin();
try {
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST = [
        'client_name' => 'Uji API Docs sementara',
        'client_code' => 'test_docs_' . bin2hex(random_bytes(8)),
        'scopes' => ['master_barang:read'],
    ];
    $docs->ajax_client_store();
    $result = json_decode($CI->output->get_output(), true);
    if ($CI->output->statusCode !== 201 || empty($result['status']) || empty($result['data']['id'])) {
        throw new RuntimeException('Pembuatan key melalui controller gagal: HTTP ' . $CI->output->statusCode . '; ' . ($result['message'] ?? 'respons tidak valid'));
    }
    $client = $result['data'];
    $auth = $CI->apiClientModel->authenticate($client['api_key'], '127.0.0.1');
    if (empty($auth['valid']) || !$CI->apiClientModel->has_scope($auth['client'], 'master_barang:read')
        || $CI->apiClientModel->has_scope($auth['client'], 'master_barang:write')) {
        throw new RuntimeException('Autentikasi atau pembatasan scope gagal.');
    }
    $docs->ajax_client_store();
    if ($CI->output->statusCode !== 409) {
        throw new RuntimeException('Kode client ganda tidak ditolak.');
    }
    $_POST['client_name'] = str_repeat('a', 121);
    $docs->ajax_client_store();
    if ($CI->output->statusCode !== 422) {
        throw new RuntimeException('Nama client terlalu panjang tidak ditolak.');
    }
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $docs->ajax_client_store();
    if ($CI->output->statusCode !== 405) {
        throw new RuntimeException('Metode GET tidak ditolak.');
    }
    $CI->db->trans_rollback();
    if ($CI->db->count_all('tb_api_clients') !== $before) {
        throw new RuntimeException('Jumlah client setelah rollback berubah.');
    }
    echo "LULUS: pembuatan key HTTP 201, autentikasi, scope baca, duplikasi 409, validasi 422, metode 405, dan rollback.\n";
} catch (Throwable $error) {
    $CI->db->trans_rollback();
    fwrite(STDERR, 'GAGAL: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
