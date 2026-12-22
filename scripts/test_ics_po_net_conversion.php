<?php
// Pengujian SQL model dengan tabel sementara; tabel dan transaksi aplikasi tidak diubah.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('BASEPATH', __DIR__ . '/../system/');
define('ENVIRONMENT', 'production');
class CI_Model {}
require __DIR__ . '/../application/models/M_Logistik.php';
require __DIR__ . '/../application/config/database.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$settings = $db['default'];
$connection = new mysqli($settings['hostname'], $settings['username'], $settings['password'], $settings['database']);

class NetPoTestDb
{
    public $connection;
    public function __construct($connection) { $this->connection = $connection; }
    public function field_exists($field, $table)
    {
        return $this->connection->query("SHOW COLUMNS FROM `$table` LIKE '" . $this->connection->real_escape_string($field) . "'")->num_rows > 0;
    }
    public function query($sql, $parameters = [])
    {
        $statement = $this->connection->prepare($sql);
        if ($parameters) $statement->bind_param(str_repeat('s', count($parameters)), ...$parameters);
        $statement->execute();
        return new class($statement->get_result()) {
            private $result;
            public function __construct($result) { $this->result = $result; }
            public function row_array() { return $this->result->fetch_assoc(); }
            public function result_array() { return $this->result->fetch_all(MYSQLI_ASSOC); }
        };
    }
}
class NetPoTestModel extends M_Logistik
{
    // IDs pengujian ditentukan eksplisit pada tabel sementara.
    public function normalize_tmp_po_received_ids(array $filters) {}
}
function checkPoNet($condition, $message)
{
    if (!$condition) throw new RuntimeException('GAGAL: ' . $message);
    echo 'LULUS: ' . $message . PHP_EOL;
}

// Salin struktur dengan nama yang sama agar SQL produksi diuji tanpa menulis ke tabel asli.
foreach (['tbpo_barang', 'tbpo_detail_po', 'tbpo_po', 'tb_lpb', 'tb_lpb_detail', 'tb_tmp_po_received'] as $table) {
    if ($table === 'tb_lpb') {
        $connection->query('CREATE TEMPORARY TABLE tb_lpb (id_lpb INT PRIMARY KEY, no_po VARCHAR(255), kd_po VARCHAR(255))');
        continue;
    }
    if ($table === 'tb_lpb_detail') {
        $connection->query('CREATE TEMPORARY TABLE tb_lpb_detail (id_lpb INT, kd_barang VARCHAR(25), qty_diterima DECIMAL(18,2))');
        continue;
    }
    $structure = $connection->query("SHOW CREATE TABLE `$table`")->fetch_assoc()['Create Table'];
    $connection->query(preg_replace('/^CREATE TABLE/', 'CREATE TEMPORARY TABLE', $structure));
}
$model = new NetPoTestModel();
$model->db = new NetPoTestDb($connection);
$fixtures = [
    // Contoh rumus Konversi Net!C6:E6: 170 Kg/Ltr, net per pack 0,02, net per box 0,4.
    ['Convey', 'Kg', 170, 20, .02, 400, .4, 8500],
    ['Convey-Ltr', 'Ltr', 170, 20, .02, 400, .4, 8500],
    // Konversi Net!J6:K6: 1667 box Atonik dengan net 500 ml dan 7,5 per box.
    ['Atonik', 'Box', 1667, 500, .5, 7500, 7.5, 25005],
    ['Atonik-Zak', 'Zak', 2, 500, .5, 7500, 7.5, 30],
    ['Pack', 'Pack', 788300, 40, .04, 8000, 8, 788300],
    ['Pcs', 'Pcs', 12, 250, .25, 10000, 10, 12],
    // Penyebut nol tidak boleh menyebabkan pembagian nol; faktor lama tetap dipakai.
    ['Legacy', 'Kg', 100, 0, 0, 0, 0, 200],
    ['NetGrOnly', 'Kg', 10, 250, 0, 0, 0, 40],
    ['NetBoxOnly', 'Box', 3, 250, .25, 10000, 0, 120],
    ['Pecahan', 'Kg', .01, 300, .3, 6000, 6, .03],
    ['KgBaseKg', 'Kg', 170, 20, .02, 400, .4, 170, 'Kg'],
    ['BoxBaseKg', 'Box', 2, 500, .5, 7500, 7.5, 15, 'Kg'],
    ['PackBaseKg', 'Pack', 10, 500, .5, 7500, 7.5, 5, 'Kg'],
    ['BoxBaseBtl', 'Box', 2, 500, .5, 7500, 7.5, 30, 'Btl'],
    ['KgBaseZak', 'Kg', 15, 500, .5, 7500, 7.5, 2, 'Zak'],
    ['MlBaseLtr', 'ml', 1500, 500, .5, 7500, 7.5, 1.5, 'Ltr'],
    ['SameUnitNoNet', 'Kg', 7, 0, 0, 0, 0, 7, 'Kg'],
    ['MissingBase', 'Kg', 10, 500, .5, 7500, 7.5, 20, ''],
    ['MissingNetToKg', 'Box', 10, 0, 0, 0, 0, 20, 'Kg'],
];
$insertMaster = $connection->prepare("INSERT INTO tbpo_barang (kode_barang,kd_suplier,nama_barang,satuan,merk_barang,kelompok_barang,kategori_barang,bhn_aktif,produk_fokus,net_gr_ml,net_pack_btl_kg,net_box,net_box_kg) VALUES (?,'SUP-UJI',?,?,'','','','','',?,?,?,?)");
$insertPo = $connection->prepare("INSERT INTO tbpo_detail_po (kd_po,no_po,kd_suplier,kd_barang,nama_barang,satuan,qty,qty_kecil,isi,kemasan,hrg_satuan,hrg_total,kd_user) VALUES ('KD-UJI','PO-UJI','SUP-UJI',?,?,?,?,?,2,500,100,1000,'UJI')");
foreach ($fixtures as $index => $fixture) {
    [$code, $unit, $qty, $net, $pack, $box, $boxKg, $expected] = $fixture;
    $baseUnit = $fixture[8] ?? 'Pack';
    $insertMaster->bind_param('sssdddd', $code, $code, $baseUnit, $net, $pack, $box, $boxKg);
    $insertMaster->execute();
    // Faktor tersimpan sengaja salah untuk memastikan master net diprioritaskan.
    $storedSmall = $qty * 2;
    $insertPo->bind_param('sssdd', $code, $code, $unit, $qty, $storedSmall);
    $insertPo->execute();
    $item = $model->get_po_remaining_qty_by_item('KD-UJI', $code);
    checkPoNet(abs((float)$item['qty_order'] - $expected) < .00001, "$code menghasilkan Qty Kecil $expected");
    checkPoNet($item['conversion_source'] === (in_array($code, ['Legacy', 'MissingBase', 'MissingNetToKg'], true) ? 'legacy' : 'master_net'), "$code memilih sumber konversi yang benar");
    checkPoNet((bool)$item['conversion_ready'] === !in_array($code, ['MissingBase', 'MissingNetToKg'], true), "$code menentukan kesiapan konversi satuan dasar");
    checkPoNet($item['base_unit'] === $baseUnit && $item['po_unit'] === $unit, "$code membedakan satuan dasar dengan satuan PO");
    checkPoNet(abs(round($qty * (float)$item['dimensi_br'], 2) - $expected) < .00001, "$code konsisten dengan kalkulasi simpan server");
}
$detail = $model->detail_po_received('PO-UJI', 'SUP-UJI');
$remaining = $model->get_po_remaining_qty('PO-UJI', 'SUP-UJI');
checkPoNet(count($detail) === count($fixtures) && count($remaining) === count($fixtures), 'Jumlah baris daftar dan validasi final sesuai fixture');
foreach ($fixtures as $fixture) {
    $row = array_values(array_filter($detail, function ($row) use ($fixture) { return $row['kd_barang'] === $fixture[0]; }))[0];
    checkPoNet(abs((float)$row['qty_kecil_sisa'] - $fixture[7]) < .00001, $fixture[0] . ' memiliki sisa PO yang konsisten');
}
// Jumlah PCS setelah penerimaan lama tetap mengurangi sisa PO tanpa menulis ulang riwayat.
$connection->query("INSERT INTO tb_lpb VALUES (1, 'PO-UJI', 'KD-UJI')");
$connection->query("INSERT INTO tb_lpb_detail VALUES (1, 'Convey', 100)");
$item = $model->get_po_remaining_qty_by_item('KD-UJI', 'Convey');
checkPoNet(abs((float)$item['qty_kecil_sisa'] - 8400) < .00001, 'Penerimaan 100 PCS mengurangi sisa dari 8500 menjadi 8400');
$partialRows = $model->detail_po_received('PO-UJI', 'SUP-UJI');
$partial = array_values(array_filter($partialRows, function ($row) { return $row['kd_barang'] === 'Convey'; }))[0];
checkPoNet($partial['status_barang'] === 'PARTIAL' && (int)$partial['total_lpb_record'] === 1 && abs((float)$partial['qty_kecil_sisa'] - 8400) < .00001, 'Detail PO mempertahankan status partial, jumlah LPB, dan sisa setelah penerimaan');
$connection->query("INSERT INTO tb_tmp_po_received (kd_po,kd_suplier,kd_barang,qty_diterima,satuan) VALUES ('KD-UJI','SUP-UJI','Convey',8500,'Kg')");
$draft = $model->get_tmp_po_received_item('KD-UJI', 'Convey')[0];
checkPoNet($draft['satuan'] === 'Pack' && $draft['po_unit'] === 'Kg', 'Pembacaan draft menggunakan satuan dasar master, satuan PO tetap terpisah');
checkPoNet(abs((float)$draft['qty_diterima'] - 170) < .00001 && abs((float)$draft['qty_diterima_kecil'] - 8500) < .00001, 'Draft membedakan 170 Kg diterima dari 8500 Pack satuan dasar');
$summary = $model->get_tmp_po_received_summary('PO-UJI', 'SUP-UJI')[0];
checkPoNet($summary['satuan'] === 'Pack', 'Ringkasan draft menampilkan satuan dasar master');
$connection->close();
echo 'Seluruh pengujian konversi net PO lulus.' . PHP_EOL;
