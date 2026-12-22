<?php
// Jalankan melalui CLI; seluruh perubahan data pengujian memakai tabel sementara.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('BASEPATH', __DIR__ . '/../system/');
define('ENVIRONMENT', 'production');
class CI_Controller {}
class CI_Model {}
require __DIR__ . '/../application/controllers/keuangan/C_Keuangan.php';
require __DIR__ . '/../application/models/M_Keuangan.php';
require __DIR__ . '/../application/config/database.php';

function checkNet($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException('GAGAL: ' . $message);
    }
    echo 'LULUS: ' . $message . PHP_EOL;
}

function invokeNet($object, $method, ...$arguments)
{
    $reflection = new ReflectionMethod($object, $method);
    $reflection->setAccessible(true);
    return $reflection->invokeArgs($object, $arguments);
}

$controller = (new ReflectionClass('C_Keuangan'))->newInstanceWithoutConstructor();
$controller->input = new class {
    public $values = [];
    public function post($field, $filter = true) { return $this->values[$field] ?? null; }
};
$controller->session = new class {
    public $role = 'PURCHASING';
    public function userdata($field) { return $field === 'jobdesk' ? $this->role : null; }
};
$fields = ['net_gr_ml', 'net_pack_btl_kg', 'net_box', 'net_box_kg'];
foreach ($fields as $field) {
    foreach (['0', '', '0.000001', '999999999.999999', '1,234567'] as $value) {
        $controller->input->values = [$field => $value];
        checkNet(invokeNet($controller, 'validate_master_barang_net') === true, "$field menerima '$value'");
    }
    foreach (['-1', '1000000000', '0.0000001', '1e3', 'abc', ['1']] as $value) {
        $controller->input->values = [$field => $value];
        checkNet(invokeNet($controller, 'validate_master_barang_net') !== true, "$field menolak nilai tidak valid");
    }
}
$controller->input->values = ['net_gr_ml' => '250', 'net_pack_btl_kg' => '0,25', 'net_box' => '10000', 'net_box_kg' => '10'];
$payload = invokeNet($controller, 'master_barang_payload');
checkNet($payload['net_pack_btl_kg'] === '0.25', 'Normalisasi koma menjadi titik');
$model = new M_Keuangan();
$model->db = new class {
    public function field_exists($field, $table) { return true; }
};
$data = invokeNet($model, 'build_master_barang_payload', $payload);
checkNet(count(array_intersect_key($data, array_flip($fields))) === 4, 'Purchasing dapat menyimpan empat field net');
foreach (['ADMINKEU', 'LOGISTIK'] as $role) {
    $controller->session->role = $role;
    $restrictedPayload = invokeNet($controller, 'master_barang_payload');
    $restrictedData = invokeNet($model, 'build_master_barang_payload', $restrictedPayload);
    checkNet(!array_intersect_key($restrictedData, array_flip($fields)), "$role tidak dapat menimpa nilai net");
}
$controller->session->role = 'PURCHASING';
$controller->input->values = [];
$missingPayload = invokeNet($controller, 'master_barang_payload');
checkNet(!array_intersect_key(invokeNet($model, 'build_master_barang_payload', $missingPayload), array_flip($fields)), 'Permintaan lama tanpa field net mempertahankan nilai tersimpan');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$settings = $db['default'];
$connection = new mysqli($settings['hostname'], $settings['username'], $settings['password'], $settings['database']);
// Tabel sementara membayangi nama tabel asli hanya pada koneksi pengujian ini.
$connection->query('CREATE TEMPORARY TABLE tbpo_barang (id_barang INT PRIMARY KEY, kode_barang VARCHAR(25))');
$connection->query("INSERT INTO tbpo_barang VALUES (1, 'UJI-NET')");
$sql = file_get_contents(__DIR__ . '/../db/migrations/2026_12_22_tbpo_barang_net_purchasing.sql');
$sql = preg_replace('/^--.*$/m', '', $sql);
$migration = explode(';', $sql)[0];
$connection->query($migration);
$row = $connection->query('SELECT * FROM tbpo_barang')->fetch_assoc();
checkNet($row['kode_barang'] === 'UJI-NET' && $row['net_gr_ml'] === '0.000000', 'Migrasi mempertahankan data lama dan memberi nilai awal nol');
$assignments = [];
foreach ($fields as $field) {
    $assignments[] = '`' . $field . "`='" . $connection->real_escape_string($data[$field]) . "'";
}
$connection->query('UPDATE tbpo_barang SET ' . implode(',', $assignments) . ' WHERE id_barang=1');
$connection->query($migration);
$row = $connection->query('SELECT * FROM tbpo_barang WHERE id_barang=1')->fetch_assoc();
foreach ($fields as $field) {
    checkNet($row[$field] === number_format((float)$data[$field], 6, '.', ''), "$field terbaca kembali setelah migrasi ulang");
}
$connection->close();
echo 'Seluruh pengujian net master barang lulus.' . PHP_EOL;
