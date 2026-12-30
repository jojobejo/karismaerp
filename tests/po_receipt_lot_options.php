<?php
// Uji query lot memakai tabel sementara; data aplikasi tidak berubah.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('BASEPATH', __DIR__ . '/../system/');
define('ENVIRONMENT', 'production');
#[AllowDynamicProperties]
class CI_Model {}
require __DIR__ . '/../application/models/M_Logistik.php';
require __DIR__ . '/../application/config/database.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$settings = $db['default'];
$connection = new mysqli($settings['hostname'], $settings['username'], $settings['password'], $settings['database']);
class ReceiptLotTestDb
{
    public $tables = ['tberp_stock_ledger', 'tberp_stock_batch'];
    public function __construct(public $connection) {}
    public function table_exists($table) { return in_array($table, $this->tables, true); }
    public function query($sql, $parameters) {
        $statement = $this->connection->prepare($sql);
        $statement->bind_param(str_repeat('s', count($parameters)), ...$parameters);
        $statement->execute();
        return new class($statement->get_result()) {
            public function __construct(private $result) {}
            public function result_array() { return $this->result->fetch_all(MYSQLI_ASSOC); }
        };
    }
}
function checkReceiptLot($condition, $message) {
    if (!$condition) throw new RuntimeException('GAGAL: ' . $message);
    echo 'LULUS: ' . $message . PHP_EOL;
}
foreach (['tberp_stock_ledger', 'tberp_stock_batch'] as $table) {
    $connection->query("CREATE TEMPORARY TABLE $table (kd_barang VARCHAR(50), gudang_id VARCHAR(30), no_lot VARCHAR(50), expired_date DATE)");
    $connection->query("INSERT INTO $table VALUES ('A','1',' LOT-1 ','2028-01-01'),('A','1','LOT-1','2028-01-01'),('A','2','LOT-1','2028-01-01'),('A','1','LOT-1','2029-01-01'),('B','1','BARANG-LAIN','2028-01-01'),('A','1','   ',NULL),('A','1','NO-DATE',NULL)");
}
$connection->query('CREATE TEMPORARY TABLE tb_gudang (id_gudang VARCHAR(30), nama_gudang VARCHAR(100))');
$connection->query("INSERT INTO tb_gudang VALUES ('1','Gudang A'),('2','Gudang B')");
$connection->query("INSERT INTO tberp_stock_ledger VALUES ('A','1','LEDGER-ONLY','2030-01-01')");
$connection->query("INSERT INTO tberp_stock_batch VALUES ('A','2','BATCH-ONLY','2031-01-01')");
$model = new M_Logistik;
$model->db = new ReceiptLotTestDb($connection);
$rows = $model->get_po_receipt_lot_options('A');
checkReceiptLot(count($rows) === 5, 'Duplikasi transaksi dan sumber digabung; barang lain dan lot kosong dikecualikan.');
checkReceiptLot($rows[0]['warehouses'] === 'Gudang A, Gudang B', 'Lot lintas gudang menjadi satu pilihan dengan daftar gudang unik.');
checkReceiptLot($rows[0]['sources'] === 'Ledger, Stok gudang', 'Sumber ledger dan stok gudang tetap terlihat.');
checkReceiptLot($rows[1]['expired_date'] === '2029-01-01', 'Lot sama dengan expired date berbeda tetap menjadi pilihan terpisah.');
checkReceiptLot($rows[4]['expired_date'] === null, 'Lot tanpa tanggal disajikan terakhir tanpa tanggal rekaan.');
$filtered = $model->get_po_receipt_lot_options('A', '1');
checkReceiptLot(count($filtered) === 4 && $filtered[0]['warehouses'] === 'Gudang A', 'Filter gudang berlaku untuk kedua sumber.');
checkReceiptLot($model->get_po_receipt_lot_options("A' OR 1=1 --") === [], 'Kode barang dibatasi menggunakan parameter query.');
checkReceiptLot($model->get_po_receipt_lot_options('A', '999') === [], 'Gudang tanpa lot mengembalikan daftar kosong.');
$model->db->tables = ['tberp_stock_batch'];
checkReceiptLot(count($model->get_po_receipt_lot_options('A')) === 4, 'Satu sumber tetap dapat digunakan bila tabel lainnya belum tersedia.');
$model->db->tables = [];
checkReceiptLot($model->get_po_receipt_lot_options('A') === [], 'Tanpa sumber mengembalikan daftar kosong.');
