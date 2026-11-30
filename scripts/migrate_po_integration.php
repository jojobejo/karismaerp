<?php
// Memperbaiki indeks yang hilang pada hasil impor dump, tanpa mengubah ID/data.
if (PHP_SAPI !== 'cli') {
    exit('Hanya CLI');
}
define('BASEPATH', __DIR__ . '/../system/');
define('ENVIRONMENT', 'production');
require __DIR__ . '/../application/config/database.php';
$connection = $db['default'];
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$database = new mysqli($connection['hostname'], $connection['username'], $connection['password'], $connection['database']);
$apply = in_array('--apply', $argv, true);
$tables = ['tbpo_po' => 'id_po', 'tbpo_detail_po' => 'id_det_po', 'tbpo_suplier' => 'id',
    'tb_pre_po' => 'id_pre_po', 'tb_pre_po_diskon_history' => 'id', 'tb_pre_po_invoice_adjustment' => 'id',
    'tb_tmp_po_received' => 'id_tmp_recieved', 'tb_lpb' => 'id_lpb', 'tb_lpb_detail' => 'id_detail_lpb'];
$statements = [];
foreach ($tables as $table => $id) {
    $check = $database->query("SELECT COUNT(*) n, COUNT(DISTINCT `$id`) uniq FROM `$table`")->fetch_assoc();
    if ($check['n'] !== $check['uniq']) {
        throw new RuntimeException("ID ganda pada $table; perbaiki manual sebelum migrasi.");
    }
    $indexes = $database->query("SHOW INDEX FROM `$table`")->fetch_all(MYSQLI_ASSOC);
    $primary = array_filter($indexes, function ($index) { return $index['Key_name'] === 'PRIMARY'; });
    if (!$primary) {
        $statements[] = "ALTER TABLE `$table` ADD PRIMARY KEY (`$id`)";
    }
    $column = $database->query("SHOW COLUMNS FROM `$table` LIKE '$id'")->fetch_assoc();
    if (strpos($column['Extra'], 'auto_increment') === false) {
        $statements[] = "ALTER TABLE `$table` MODIFY `$id` " . $column['Type'] . ' NOT NULL AUTO_INCREMENT';
    }
    if ($table === 'tb_pre_po_invoice_adjustment') {
        $unique = array_filter($indexes, function ($index) { return $index['Key_name'] === 'uniq_kd_po_barang'; });
        if (!$unique) {
            $duplicates = $database->query("SELECT kd_po, kd_barang FROM `$table` GROUP BY kd_po, kd_barang HAVING COUNT(*) > 1 LIMIT 1");
            if ($duplicates->num_rows) {
                throw new RuntimeException('Penyesuaian invoice ganda; perbaiki manual sebelum migrasi.');
            }
            $statements[] = "ALTER TABLE `$table` ADD UNIQUE KEY uniq_kd_po_barang (kd_po, kd_barang)";
        }
    }
}
// Nilai PO sumber melebihi INT dan kuantitas dapat berupa pecahan.
foreach (['qty' => 'decimal(18,4)', 'hrg_satuan' => 'decimal(24,4)', 'harga_total' => 'decimal(24,4)'] as $field => $type) {
    $column = $database->query("SHOW COLUMNS FROM tb_pre_po LIKE '$field'")->fetch_assoc();
    if (strtolower($column['Type']) !== $type) {
        $statements[] = "ALTER TABLE tb_pre_po MODIFY `$field` $type NOT NULL";
    }
}
foreach ($statements as $sql) {
    echo ($apply ? 'TERAPKAN: ' : 'RENCANA: ') . $sql . PHP_EOL;
    if ($apply) {
        $database->query($sql);
    }
}
echo count($statements) . ' perubahan skema.' . PHP_EOL;
