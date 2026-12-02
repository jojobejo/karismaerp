<?php
/**
 * Uji akses buffer stock tanpa koneksi atau perubahan database.
 * Jalankan: php scripts/test_stock_buffer_read_only.php
 */
define('BASEPATH', __DIR__);
class CI_Controller {}

class BufferTestSession
{
    private $data;

    public function __construct($data) { $this->data = $data; }
    public function userdata($key) { return $this->data[$key] ?? null; }
}

class BufferTestLoader
{
    public function view($name) {}
}

function base_url($path = '') { return '/'.$path; }

require __DIR__.'/../application/helpers/stock_buffer_auth_helper.php';
require __DIR__.'/../application/controllers/stock/C_Stock.php';

function verifyBuffer($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$controllerClass = new ReflectionClass('C_Stock');
$notePermission = $controllerClass->getMethod('_canEditPurchasingNote');
$notePermission->setAccessible(true);
$salesRoles = [
    'SALES', 'SALESCK', 'SALESONLINE', 'SC', 'KIUSCC', 'SALESCOUNTER',
    'SALES COUNTER', 'MT SALES COUNTER', 'ADMINSC', 'ADMSC', 'MANAGERSC',
    'MNGSC', 'KADEPSC', 'KADEPKS', 'LOBY', 'ADMINLOBY', 'MANAGERSE',
    'SUPER SALES', 'SUPERSALES', 'MANAGER SALES EXECUTIVE', ' sc ',
];

foreach ($salesRoles as $role) {
    // Hak baca sales tetap berlaku walaupun terdapat atribut izin tambahan.
    $session = new BufferTestSession([
        'jobdesk' => $role, 'departemen' => 'PURCHASING',
        'lv' => 99, 'is_admin_dashboard' => true,
    ]);
    verifyBuffer(stock_buffer_is_read_only($session), 'Peran harus hanya lihat: '.$role);
    $controller = $controllerClass->newInstanceWithoutConstructor();
    $controller->session = $session;
    verifyBuffer(!$notePermission->invoke($controller), 'Note harus terkunci: '.$role);
    foreach (['buffer_update_min', 'buffer_update_note', 'buffer_export'] as $method) {
        // _json menutup satu buffer; buffer luar menangkap respons endpoint.
        ob_start();
        ob_start();
        $controller->$method();
        $response = json_decode(ob_get_clean(), true);
        verifyBuffer(http_response_code() === 403, $method.' harus menolak '.$role);
        verifyBuffer(($response['status'] ?? '') === 'error', 'Respons penolakan harus JSON.');
    }
}

foreach (['departemen', 'departement'] as $departmentKey) {
    verifyBuffer(stock_buffer_is_read_only(new BufferTestSession([$departmentKey => 'SALES'])), 'Departemen sales harus hanya lihat.');
}

foreach (['ADMIN', 'ADMINPURCHASING', 'MT KADEP PURCHASING', 'ADMLOG'] as $role) {
    $session = new BufferTestSession(['jobdesk' => $role]);
    verifyBuffer(!stock_buffer_is_read_only($session), 'Izin peran lain harus tetap: '.$role);
    $controller->session = $session;
    verifyBuffer($notePermission->invoke($controller) === ($role !== 'ADMLOG'), 'Izin note tidak sesuai: '.$role);
}

$renderer = function ($readOnly, $editNote) {
    $buffer_read_only = $readOnly;
    $can_edit_note = $editNote;
    $gudang_summary = [];
    ob_start();
    require __DIR__.'/../application/views/content/stock/stock_buffer.php';
    return ob_get_clean();
};
$viewContext = new stdClass();
$viewContext->load = new BufferTestLoader();
$renderer = $renderer->bindTo($viewContext);

foreach ([[true, false], [false, false], [false, true]] as $permissions) {
    list($readOnly, $editNote) = $permissions;
    $html = $renderer($readOnly, $editNote);
    foreach (['filter-gudang', 'filter-status', 'filter-search', 'filter-note-barang', 'filter-notepo', 'btn-reset-filter', 'btn-refresh', 'btn-prev-page', 'btn-next-page'] as $id) {
        verifyBuffer(strpos($html, 'id="'.$id.'"') !== false, 'Kontrol pembacaan harus tersedia: '.$id);
    }
    foreach (['id="btn-export-csv"', 'id="modal-edit-min"', '/master_barang', '/stock/detail/', '/stock/buffer/update-minimum', '>Aksi</th>'] as $marker) {
        verifyBuffer((strpos($html, $marker) !== false) === !$readOnly, 'Tampilan izin tidak sesuai: '.$marker);
    }
    verifyBuffer((strpos($html, 'id="modal-edit-note"') !== false) === $editNote, 'Modal note harus sesuai izin.');
    verifyBuffer(strpos($html, 'colspan="'.($readOnly ? 16 : 17).'"') !== false, 'Jumlah kolom tabel tidak sesuai.');
    if ($readOnly) {
        verifyBuffer(strpos($html, 'href="/dashboard"') === false && strpos($html, 'href="/stock"') === false, 'Tautan keluar modul harus disembunyikan.');
    }
    // Simpan JavaScript hasil render untuk pemeriksaan sintaks opsional.
    if (getenv('BUFFER_TEST_JS_DIR')) {
        preg_match('~<script>(.*?)</script>~s', $html, $matches);
        file_put_contents(getenv('BUFFER_TEST_JS_DIR').'/buffer-'.(int)$readOnly.'-'.(int)$editNote.'.js', $matches[1]);
    }
}

echo "LULUS: matriks peran, penolakan endpoint, dan render halaman buffer stock.\n";
