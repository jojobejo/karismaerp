<?php
// Pengujian migrasi hanya pada database sementara; database aplikasi hanya dibaca.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('BASEPATH', __DIR__ . '/../system/');
define('ENVIRONMENT', 'production');
require __DIR__ . '/../application/config/database.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$settings = $db['default'];
$connection = new mysqli($settings['hostname'], $settings['username'], $settings['password']);
$testName = 'karisma_po_migration_test_' . date('YmdHis') . '_' . bin2hex(random_bytes(3));
$sourceName = $settings['database'];
$sqlFile = __DIR__ . '/../db/migrations/20261222_po_integration_complete.sql';
$mysqlBinary = getenv('MYSQL_BINARY') ?: (PHP_OS_FAMILY === 'Windows' ? 'C:/xampp/mysql/bin/mysql.exe' : 'mysql');
$tables = ['tbpo_po' => 'id_po', 'tbpo_detail_po' => 'id_det_po', 'tbpo_barang' => 'id_barang',
    'tbpo_suplier' => 'id', 'tb_pre_po' => 'id_pre_po', 'tb_pre_po_diskon_history' => 'id',
    'tb_pre_po_invoice_adjustment' => 'id', 'tb_tmp_po_received' => 'id_tmp_recieved'];
$quote = function ($name) { return '`' . str_replace('`', '``', $name) . '`'; };
$check = function ($condition, $message) {
    if (!$condition) throw new RuntimeException('GAGAL: ' . $message);
    echo 'LULUS: ' . $message . PHP_EOL;
};
$migrate = function ($success = true, $expectedError = '', $inputFile = null) use ($settings, $testName, $mysqlBinary, $sqlFile) {
    $process = proc_open([$mysqlBinary, '--host=' . $settings['hostname'], '--user=' . $settings['username'],
        '--database=' . $testName, '--batch', '--default-character-set=utf8mb4'],
        [0 => ['file', $inputFile ?: $sqlFile, 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null,
        array_merge(getenv(), ['MYSQL_PWD' => $settings['password']]));
    if (!is_resource($process)) throw new RuntimeException('Klien SQL gagal dimulai.');
    $output = stream_get_contents($pipes[1]);
    $error = stream_get_contents($pipes[2]);
    fclose($pipes[1]); fclose($pipes[2]);
    $code = proc_close($process);
    if (($success && $code !== 0) || (!$success && ($code === 0 || strpos($error, $expectedError) === false))) {
        throw new RuntimeException('Hasil migrasi tidak sesuai: ' . $output . $error);
    }
    return $output;
};
$created = false;
try {
    $connection->query('CREATE DATABASE ' . $quote($testName) . ' CHARACTER SET utf8mb4');
    $created = true;
    $connection->select_db($testName);
    foreach ($tables as $table => $identity) {
        $connection->query('CREATE TABLE ' . $quote($table) . ' LIKE ' . $quote($sourceName) . '.' . $quote($table));
        $connection->query('INSERT INTO ' . $quote($table) . ' SELECT * FROM ' . $quote($sourceName) . '.' . $quote($table) . ' LIMIT 1');
        $indexes = $connection->query('SHOW INDEX FROM ' . $quote($table))->fetch_all(MYSQLI_ASSOC);
        $names = array_unique(array_column($indexes, 'Key_name'));
        foreach ($names as $index) {
            if ($index !== 'PRIMARY') $connection->query('ALTER TABLE ' . $quote($table) . ' DROP INDEX ' . $quote($index));
        }
        $column = $connection->query('SHOW COLUMNS FROM ' . $quote($table) . " LIKE '$identity'")->fetch_assoc();
        $connection->query('ALTER TABLE ' . $quote($table) . ' MODIFY ' . $quote($identity) . ' ' . $column['Type'] . ' NOT NULL');
        if (in_array('PRIMARY', $names, true)) $connection->query('ALTER TABLE ' . $quote($table) . ' DROP PRIMARY KEY');
    }
    foreach (['tbpo_po' => ['source_system', 'source_po_id', 'id_suplier'],
              'tbpo_detail_po' => ['source_system', 'source_detail_id', 'no_urut'],
              'tb_pre_po' => ['source_system', 'source_detail_id']] as $table => $fields) {
        foreach ($fields as $field) {
            if ($connection->query('SHOW COLUMNS FROM ' . $quote($table) . " LIKE '$field'")->num_rows) {
                $connection->query('ALTER TABLE ' . $quote($table) . ' DROP COLUMN ' . $quote($field));
            }
        }
    }
    $connection->query('UPDATE tb_pre_po SET qty=1.25, hrg_satuan=2500.50, harga_total=3125.625');
    $connection->query('ALTER TABLE tb_pre_po MODIFY qty DECIMAL(18,3) NOT NULL, MODIFY hrg_satuan DECIMAL(24,3) NOT NULL, MODIFY harga_total DECIMAL(24,3) NOT NULL, MODIFY kd_po VARCHAR(100) NOT NULL');
    $original = [];
    foreach ($tables as $table => $identity) {
        $original[$table] = $connection->query('SELECT * FROM ' . $quote($table))->fetch_all(MYSQLI_ASSOC);
    }
    $migrate();
    $check($connection->query("SHOW TABLES LIKE 'tbpo_sync_%'")->num_rows === 3, 'Tiga tabel audit berhasil dibuat dari skema tanpa integrasi.');
    foreach ($tables as $table => $identity) {
        $column = $connection->query('SHOW COLUMNS FROM ' . $quote($table) . " LIKE '$identity'")->fetch_assoc();
        $check(strpos($column['Extra'], 'auto_increment') !== false && $column['Key'] === 'PRI', 'Primary key/AUTO_INCREMENT: ' . $table);
        $actual = $connection->query('SELECT * FROM ' . $quote($table))->fetch_all(MYSQLI_ASSOC);
        $check(count($actual) === count($original[$table]), 'Jumlah baris lama tetap: ' . $table);
        foreach ($original[$table] as $index => $row) {
            foreach ($row as $field => $value) {
                $same = is_numeric($value) && is_numeric($actual[$index][$field])
                    ? abs((float) $value - (float) $actual[$index][$field]) < 0.00001
                    : $value === $actual[$index][$field];
                if (!$same) throw new RuntimeException('Data berubah: ' . $table . '.' . $field);
            }
        }
    }
    $check(true, 'Seluruh nilai baris lama, termasuk pecahan qty/harga, tetap sama.');
    $report = $migrate(true, '', __DIR__ . '/../db/migrations/20261222_po_integration_verify.sql');
    $check(strpos($report, 'BELUM SIAP') === false && substr_count($report, "\tSIAP") === 18,
        'SQL verifikasi: seluruh 18 kolom prasyarat tersedia.');
    $schema = function () use ($connection, $tables, $quote) {
        $result = [];
        foreach (array_merge(array_keys($tables), ['tbpo_sync_runs', 'tbpo_sync_records', 'tbpo_sync_changes']) as $table) {
            $result[$table] = $connection->query('SHOW CREATE TABLE ' . $quote($table))->fetch_row()[1];
        }
        return $result;
    };
    $before = $schema(); $migrate();
    $check($schema() === $before, 'Impor SQL kedua tidak mengubah struktur yang sudah sesuai.');
    $connection->query("INSERT INTO tbpo_sync_runs (source_system,actor,status,started_at,message) VALUES ('test','fixture','SUCCESS',NOW(),'histori dipertahankan')");
    $connection->query('RENAME TABLE tbpo_sync_runs TO tb_po_sync_runs, tbpo_sync_records TO tb_po_sync_records, tbpo_sync_changes TO tb_po_sync_changes');
    $migrate();
    $check($connection->query("SELECT * FROM tbpo_sync_runs WHERE message='histori dipertahankan'")->num_rows === 1, 'Rename audit lama mempertahankan histori dan ID.');
    $connection->query('ALTER TABLE tbpo_po DROP INDEX uq_po_sync_identity');
    $fields = array_values(array_filter(array_column($connection->query('SHOW COLUMNS FROM tbpo_po')->fetch_all(MYSQLI_ASSOC), 'Field'), function ($field) { return $field !== 'id_po'; }));
    $list = implode(',', array_map($quote, $fields));
    $connection->query('INSERT INTO tbpo_po (' . $list . ') SELECT ' . $list . ' FROM tbpo_po LIMIT 1');
    $duplicateId = $connection->insert_id;
    $migrate(false, 'Kode PO ganda');
    $check($connection->query('SELECT * FROM tbpo_po')->num_rows === 2, 'Data PO ganda ditolak dan tidak dihapus otomatis.');
    $connection->query('DELETE FROM tbpo_po WHERE id_po=' . (int) $duplicateId);
    $connection->query('CREATE TABLE tb_po_sync_runs LIKE tbpo_sync_runs');
    $migrate(false, 'Tabel lama dan baru sama-sama ada');
    $check(true, 'Benturan nama tabel audit lama/baru ditolak.');
    $connection->query('DROP TABLE tb_po_sync_runs');
    $migrate();
    $check(true, 'Migrasi dapat diulang setelah masalah data/nama diselesaikan.');
    $connection->query('ALTER TABLE tb_pre_po MODIFY qty DECIMAL(18,5) NOT NULL');
    $connection->query('UPDATE tb_pre_po SET qty=1.12345');
    $migrate(false, 'Nilai tb_pre_po di luar kontrak');
    $check((string) $connection->query('SELECT qty FROM tb_pre_po LIMIT 1')->fetch_row()[0] === '1.12345',
        'Pecahan di luar presisi kontrak ditolak tanpa membulatkan data.');
    echo 'SELESAI: database aplikasi tidak diubah.' . PHP_EOL;
} finally {
    // Hanya database sementara milik pengujian ini yang boleh dihapus.
    if ($created && strpos($testName, 'karisma_po_migration_test_') === 0 && $testName !== $sourceName) {
        $connection->query('DROP DATABASE ' . $quote($testName));
    }
}
