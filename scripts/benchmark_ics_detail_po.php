<?php
// Pengukuran baca-saja untuk query Detail PO dan pembandingan hasil sebelum/sesudah optimasi.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('BASEPATH', __DIR__ . '/../system/');
define('ENVIRONMENT', 'production');
class CI_Model {}
require __DIR__ . '/../application/models/M_Logistik.php';
require __DIR__ . '/../application/config/database.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$settings = $db['default'];
$connection = new mysqli($settings['hostname'], $settings['username'], $settings['password'], $settings['database']);
$connection->query('SET SESSION max_statement_time=25');
class PoReadBenchmarkDb
{
    public $connection;
    public $metrics = [];
    public function __construct($connection) { $this->connection = $connection; }
    public function field_exists($field, $table)
    {
        return $this->connection->query("SHOW COLUMNS FROM `$table` LIKE '" . $this->connection->real_escape_string($field) . "'")->num_rows > 0;
    }
    public function query($sql, $parameters = [])
    {
        $start = microtime(true);
        $statement = $this->connection->prepare($sql);
        if ($parameters) $statement->bind_param(str_repeat('s', count($parameters)), ...$parameters);
        $statement->execute();
        $rows = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
        $this->metrics[] = ['sql_bytes' => strlen($sql), 'ms' => round((microtime(true) - $start) * 1000, 3), 'rows' => count($rows)];
        return new class($rows) {
            private $rows;
            public function __construct($rows) { $this->rows = $rows; }
            public function row_array() { return $this->rows[0] ?? null; }
            public function result_array() { return $this->rows; }
        };
    }
}
$adapter = new PoReadBenchmarkDb($connection);
$model = new M_Logistik();
$model->db = $adapter;
$options = getopt('', ['capture:', 'compare:']);
$baseline = isset($options['compare']) ? json_decode(file_get_contents($options['compare']), true) : null;
$cases = $baseline ? $baseline['cases'] : $connection->query('SELECT no_po,kd_suplier,COUNT(*) AS item_count FROM tbpo_detail_po GROUP BY no_po,kd_suplier ORDER BY item_count DESC LIMIT 3')->fetch_all(MYSQLI_ASSOC);
$snapshots = [];
$totalMs = 0;
foreach ($cases as $index => $case) {
    $adapter->metrics = [];
    $start = microtime(true);
    $rows = $model->detail_po_received($case['no_po'], $case['kd_suplier']);
    $elapsed = (microtime(true) - $start) * 1000;
    $totalMs += $elapsed;
    usort($rows, function ($a, $b) { return (int)$a['id'] <=> (int)$b['id']; });
    $snapshots[] = $rows;
    if ($baseline) {
        $expected = $baseline['snapshots'][$index];
        if (count($rows) !== count($expected)) throw new RuntimeException('Jumlah baris berubah');
        foreach ($rows as $rowIndex => $row) {
            if (array_diff_key($row, $expected[$rowIndex]) || array_diff_key($expected[$rowIndex], $row)) {
                throw new RuntimeException('Daftar kolom respons berubah');
            }
            foreach ($expected[$rowIndex] as $field => $value) {
                $actual = $row[$field] ?? null;
                $same = is_numeric($value) && is_numeric($actual) ? abs((float)$actual - (float)$value) <= max(.00001, abs((float)$value) * 1e-10) : $actual === $value;
                if (!$same) throw new RuntimeException('Hasil berubah pada kasus ' . $index . ', baris ' . $rowIndex . ', kolom ' . $field . ': ' . json_encode([$value, $actual]));
            }
        }
    }
    echo json_encode(['case' => $index + 1, 'rows' => count($rows), 'elapsed_ms' => round($elapsed, 3), 'queries' => $adapter->metrics], JSON_UNESCAPED_SLASHES), PHP_EOL;
}
if (isset($options['capture'])) file_put_contents($options['capture'], json_encode(['cases' => $cases, 'snapshots' => $snapshots, 'total_ms' => $totalMs]));
echo json_encode(['total_ms' => round($totalMs, 3), 'equivalent_to_baseline' => (bool)$baseline]), PHP_EOL;
