<?php
// Migrasi hanya dijalankan melalui CLI; backup dibuat sebelum perubahan pertama.
if (PHP_SAPI !== 'cli') exit('Hanya CLI');
define('BASEPATH', __DIR__ . '/../system/');
define('ENVIRONMENT', 'production');
require __DIR__ . '/../application/config/database.php';
$connection = $db['default'];
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$database = new mysqli($connection['hostname'], $connection['username'], $connection['password'], $connection['database']);
$lockName='ics_po_sync_'.sha1($connection['database']);
$lock=$database->prepare('SELECT GET_LOCK(?,30) acquired');
$lock->bind_param('s',$lockName); $lock->execute();
if (empty($lock->get_result()->fetch_assoc()['acquired'])) throw new RuntimeException('Sinkronisasi/penerimaan masih berjalan. Ulangi migrasi setelah selesai.');
try {
foreach (['tb_po_sync_runs','tb_po_sync_records','tb_po_sync_changes'] as $legacyTable) {
    $legacy=$database->prepare('SELECT COUNT(*) n FROM information_schema.TABLES WHERE TABLE_SCHEMA=? AND TABLE_NAME=?');
    $legacy->bind_param('ss',$connection['database'],$legacyTable);$legacy->execute();
    if ($legacy->get_result()->fetch_assoc()['n']) throw new RuntimeException('Jalankan migrate_po_sync_table_prefix.php --apply sebelum migrasi audit agar histori lama tetap dipakai.');
}
$apply = in_array('--apply', $argv, true);
$statements = [];
// Dump hasil impor lama dapat kehilangan primary key/AUTO_INCREMENT yang dibutuhkan importer.
foreach (['tbpo_po'=>'id_po','tbpo_detail_po'=>'id_det_po','tbpo_barang'=>'id_barang',
          'tbpo_suplier'=>'id','tb_pre_po'=>'id_pre_po','tb_pre_po_diskon_history'=>'id',
          'tb_pre_po_invoice_adjustment'=>'id'] as $table=>$identity) {
    $check=$database->query("SELECT COUNT(*) n, COUNT(DISTINCT `$identity`) uniq FROM `$table`")->fetch_assoc();
    if ($check['n'] !== $check['uniq']) throw new RuntimeException("ID ganda pada $table; rekonsiliasi manual diperlukan.");
    $indexes=$database->query("SHOW INDEX FROM `$table`")->fetch_all(MYSQLI_ASSOC);
    $primary=array_values(array_filter($indexes,function($index){return $index['Key_name']==='PRIMARY';}));
    if ($primary && (count($primary)!==1 || $primary[0]['Column_name']!==$identity)) throw new RuntimeException("Primary key $table berbeda dari kontrak integrasi; periksa manual.");
    if (!$primary) $statements[]="ALTER TABLE `$table` ADD PRIMARY KEY (`$identity`)";
    $column=$database->query("SHOW COLUMNS FROM `$table` LIKE '$identity'")->fetch_assoc();
    if (strpos($column['Extra'],'auto_increment')===false) $statements[]="ALTER TABLE `$table` MODIFY `$identity` ".$column['Type'].' NOT NULL AUTO_INCREMENT';
}
// Master lama dapat memiliki kode ganda; integrasi memakai ID sumber dan supplier KIU-S.
foreach (['tbpo_po'=>'kd_po','tbpo_barang'=>'kode_barang','tbpo_suplier'=>'kd_suplier'] as $table=>$key) {
    $unique=$table==='tbpo_po';
    if ($unique && $database->query("SELECT `$key` FROM `$table` GROUP BY `$key` HAVING COUNT(*)>1 LIMIT 1")->num_rows) throw new RuntimeException("Kode PO ganda pada $table.");
    $index=$unique?'uq_po_sync_identity':'idx_po_sync_identity';
    $indexes=$database->query("SHOW INDEX FROM `$table`")->fetch_all(MYSQLI_ASSOC);
    if (!array_filter($indexes,function($row)use($index){return $row['Key_name']===$index;})) $statements[]="ALTER TABLE `$table` ADD ".($unique?'UNIQUE ':'')."KEY `$index` (`$key`)";
}
$columns = [
 'tbpo_po' => ['source_system' => 'VARCHAR(32) NULL', 'source_po_id' => 'VARCHAR(100) NULL', 'id_suplier' => 'INT NULL'],
 'tbpo_detail_po' => ['source_system' => 'VARCHAR(32) NULL', 'source_detail_id' => 'VARCHAR(100) NULL', 'no_urut' => 'INT NULL'],
 'tb_pre_po' => ['source_system' => 'VARCHAR(32) NULL', 'source_detail_id' => 'VARCHAR(100) NULL'],
];
foreach ($columns as $table => $fields) {
    foreach ($fields as $field => $type) {
        if (!$database->query("SHOW COLUMNS FROM `$table` LIKE '$field'")->num_rows) $statements[] = "ALTER TABLE `$table` ADD `$field` $type";
    }
    $indexes = $database->query("SHOW INDEX FROM `$table`")->fetch_all(MYSQLI_ASSOC);
    if (!array_filter($indexes, function ($index) { return $index['Key_name'] === 'uq_po_sync_source'; })) {
        $identity = $table === 'tbpo_po' ? 'source_po_id' : 'source_detail_id';
        $statements[] = "ALTER TABLE `$table` ADD UNIQUE KEY uq_po_sync_source (source_system, `$identity`)";
    }
}
foreach (['tbpo_detail_po','tb_pre_po'] as $table) {
    $indexes=$database->query("SHOW INDEX FROM `$table`")->fetch_all(MYSQLI_ASSOC);
    if (!array_filter($indexes,function($index){return $index['Key_name']==='idx_po_sync_po';})) $statements[]="ALTER TABLE `$table` ADD KEY idx_po_sync_po (kd_po,source_system)";
}
$preCode=$database->query("SHOW COLUMNS FROM tb_pre_po LIKE 'kd_po'")->fetch_assoc();
if (strtolower($preCode['Type'])!=='varchar(255)') $statements[]='ALTER TABLE tb_pre_po MODIFY kd_po VARCHAR(255) NOT NULL';
foreach (['tbpo_po', 'tbpo_detail_po'] as $table) {
    $field = $database->query("SHOW COLUMNS FROM `$table` LIKE 'tgl_transaksi'")->fetch_assoc();
    if ($field['Null'] !== 'YES') $statements[] = "ALTER TABLE `$table` MODIFY tgl_transaksi DATE NULL";
}
// Prasyarat penerimaan dan nilai pecahan diperiksa bersama migrasi audit.
$draftIndexes=$database->query('SHOW INDEX FROM tb_tmp_po_received')->fetch_all(MYSQLI_ASSOC);
if (!array_filter($draftIndexes,function($index){return $index['Key_name']==='PRIMARY';})) {
    $duplicates=$database->query('SELECT id_tmp_recieved FROM tb_tmp_po_received GROUP BY id_tmp_recieved HAVING COUNT(*)>1 LIMIT 1');
    if ($duplicates->num_rows) throw new RuntimeException('ID draft penerimaan ganda; migrasi dihentikan.');
    $statements[]='ALTER TABLE tb_tmp_po_received ADD PRIMARY KEY (id_tmp_recieved)';
}
$draftId=$database->query("SHOW COLUMNS FROM tb_tmp_po_received LIKE 'id_tmp_recieved'")->fetch_assoc();
if (strpos($draftId['Extra'],'auto_increment')===false) $statements[]='ALTER TABLE tb_tmp_po_received MODIFY id_tmp_recieved INT NOT NULL AUTO_INCREMENT';
foreach (['qty'=>'decimal(18,4)','hrg_satuan'=>'decimal(24,4)','harga_total'=>'decimal(24,4)'] as $field=>$type) {
    $column=$database->query("SHOW COLUMNS FROM tb_pre_po LIKE '$field'")->fetch_assoc();
    if (strtolower($column['Type'])!==$type) $statements[]="ALTER TABLE tb_pre_po MODIFY `$field` $type NOT NULL";
}
$ddl = file_get_contents(__DIR__ . '/../db/migrations/20261219_po_sync_audit.sql');
foreach (explode(';', $ddl) as $sql) if (trim($sql) !== '') $statements[] = trim($sql);
if ($apply) {
    $directory = __DIR__ . '/../backups/po_sync_' . date('Ymd_His');
    if (!is_dir($directory)) mkdir($directory, 0700, true);
    $dumpBinary = getenv('MYSQLDUMP_BINARY') ?: (PHP_OS_FAMILY === 'Windows' ? 'C:/xampp/mysql/bin/mysqldump.exe' : 'mysqldump');
    $args = [$dumpBinary, '--host=' . $connection['hostname'], '--user=' . $connection['username'],
        '--single-transaction', '--result-file=' . $directory . '/before.sql', $connection['database'],
        'tbpo_po', 'tbpo_detail_po', 'tbpo_barang', 'tbpo_suplier', 'tb_pre_po', 'tb_pre_po_diskon_history',
        'tb_pre_po_invoice_adjustment', 'tb_tmp_po_received', 'tb_lpb', 'tb_lpb_detail'];
    $environment = getenv();
    $environment['MYSQL_PWD'] = $connection['password'];
    $process = proc_open(implode(' ', array_map('escapeshellarg', $args)), [0 => ['pipe','r'], 1 => ['pipe','w'], 2 => ['pipe','w']], $pipes, null, $environment);
    if (!is_resource($process)) throw new RuntimeException('Backup tidak dapat dijalankan.');
    fclose($pipes[0]); $output = stream_get_contents($pipes[1]); $error = stream_get_contents($pipes[2]);
    fclose($pipes[1]); fclose($pipes[2]);
    if (proc_close($process) !== 0) throw new RuntimeException('Backup gagal: ' . $error);
    echo 'Backup: ' . realpath($directory) . PHP_EOL;
    file_put_contents($directory.'/migration.sql',implode(";\n\n",$statements).";\n");
}
foreach ($statements as $sql) {
    echo ($apply ? 'TERAPKAN: ' : 'RENCANA: ') . strtok($sql, "\n") . PHP_EOL;
    if ($apply) $database->query($sql);
}
echo 'Migrasi audit ' . ($apply ? 'selesai.' : 'belum diterapkan.') . PHP_EOL;
} finally {
    $release=$database->prepare('SELECT RELEASE_LOCK(?)');
    $release->bind_param('s',$lockName); $release->execute();
}
