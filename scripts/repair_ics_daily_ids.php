<?php
// Pemulihan khusus ICS lokal; jalankan dry-run dahulu dan sertakan backup terverifikasi.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
date_default_timezone_set('Asia/Jakarta');
define('BASEPATH', __DIR__ . '/../system/');
define('ENVIRONMENT', 'production');
require __DIR__ . '/../application/config/database.php';
$options = getopt('', ['backup:', 'apply']);
$backupDir = $options['backup'] ?? '';
$manifest = json_decode(@file_get_contents($backupDir . '/manifest.json'), true);
$snapshot = json_decode(@file_get_contents($backupDir . '/before.json'), true);
if (!$manifest || !$snapshot || empty($manifest['verified'])
    || !hash_equals($manifest['sql_sha256'], hash_file('sha256', $backupDir . '/before.sql'))
    || !hash_equals($manifest['json_sha256'], hash_file('sha256', $backupDir . '/before.json'))) {
    throw new RuntimeException('Backup SQL, JSON, dan manifest terverifikasi wajib tersedia.');
}
$settings = $db['default'];
if ($settings['database'] !== 'kiucoid_karismaerp_local' || $manifest['database'] !== $settings['database']) {
    throw new RuntimeException('Pemulihan dibatasi pada database lokal yang sudah diperiksa.');
}
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$connection = new mysqli($settings['hostname'], $settings['username'], $settings['password'], $settings['database']);
$connection->set_charset('utf8mb4');
$quote = function ($value) use ($connection) {
    return $value === null ? 'NULL' : "'" . $connection->real_escape_string((string) $value) . "'";
};
foreach ($snapshot as $table => $data) {
    if (!preg_match('/^tb_ics_daily_(session|item|stock|log|setting)$/', $table)) {
        throw new RuntimeException('Tabel backup tidak sesuai ruang lingkup.');
    }
    $current = $connection->query("SELECT * FROM `$table`")->fetch_all(MYSQLI_ASSOC);
    $schema = $connection->query("SHOW CREATE TABLE `$table`")->fetch_assoc()['Create Table'];
    if ($current !== $data['rows'] || $schema !== $data['schema']) {
        throw new RuntimeException('Data/struktur berubah sejak backup: ' . $table . '. Buat backup baru.');
    }
}
// Relasi anak dengan sesi nol tidak boleh ditebak jika sudah berisi transaksi atau pemeriksaan fisik.
if ($snapshot['tb_ics_daily_item']['rows'] || $snapshot['tb_ics_daily_stock']['rows']) {
    throw new RuntimeException('Pemulihan ini mensyaratkan item dan stok ICS kosong; data berisi harus dipetakan khusus.');
}
$foreignKeys = $connection->query("SELECT TABLE_NAME FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_NAME LIKE 'tb_ics_daily_%'")->num_rows;
if ($foreignKeys) { throw new RuntimeException('Ada foreign key yang memerlukan penanganan khusus.'); }
$sessions = $snapshot['tb_ics_daily_session']['rows'];
$logs = $snapshot['tb_ics_daily_log']['rows'];
$plan = [];
$sessionMap = [];
$maxId = 0;
foreach ($sessions as $session) { $maxId = max($maxId, (int) $session['id']); }
$sqlInsert = function ($table, $row) use ($quote) {
    return "INSERT INTO `$table` (`" . implode('`, `', array_keys($row)) . '`) VALUES ('
        . implode(', ', array_map($quote, array_values($row))) . ')';
};
foreach ($sessions as $session) {
    $key = $session['tanggal'] . '|' . $session['gudang_id'] . '|' . $session['compare_mode'];
    if (isset($sessionMap[$key])) { throw new RuntimeException('Identitas alami sesi duplikat.'); }
    if ((int) $session['id'] <= 0) {
        $session['id'] = ++$maxId;
        $plan[] = 'UPDATE `tb_ics_daily_session` SET `id`=' . $session['id']
            . ' WHERE `id`=0 AND `tanggal`=' . $quote($session['tanggal'])
            . ' AND `gudang_id`=' . (int) $session['gudang_id']
            . ' AND `compare_mode`=' . $quote($session['compare_mode']);
    }
    $sessionMap[$key] = $session;
}
$maxLogId = 0;
foreach ($logs as $log) { $maxLogId = max($maxLogId, (int) $log['id']); }
$logIdentities = [];
foreach ($logs as $log) {
    $newSessionId = (int) $log['session_id'];
    if ($newSessionId <= 0) {
        if ($log['action'] !== 'CREATE_SESSION' || $log['item_id'] !== null
            || !preg_match('/\[(Hari Ini|H-1)\] tanggal (\d{4}-\d{2}-\d{2}) \(sumber transaksi (\d{4}-\d{2}-\d{2}), jam (\d{2}:\d{2}) - (\d{2}:\d{2})\) untuk (.+)\.$/u', $log['description'], $match)
            || $match[6] !== 'All Gudang') {
            throw new RuntimeException('Log sesi nol tidak dapat dipetakan dengan pasti.');
        }
        $mode = $match[1] === 'Hari Ini' ? 'SAME_DAY' : 'H_MINUS_1';
        $key = $match[2] . '|0|' . $mode;
        if (!isset($sessionMap[$key])) {
            // Pulihkan hanya fakta yang tersimpan pada log CREATE_SESSION, tanpa membuat transaksi ERP.
            $sessionMap[$key] = [
                'id' => ++$maxId, 'tanggal' => $match[2], 'gudang_id' => 0,
                'nama_gudang' => $match[6], 'compare_mode' => $mode,
                'source_tanggal' => $match[3], 'jam_mulai' => $match[4] . ':00',
                'jam_selesai' => $match[5] . ':00', 'status' => 'OPEN',
                'created_by' => $log['actor'], 'created_at' => $log['created_at'],
            ];
            $plan[] = $sqlInsert('tb_ics_daily_session', $sessionMap[$key]);
        }
        $newSessionId = (int) $sessionMap[$key]['id'];
    }
    $identity = json_encode($log);
    if (isset($logIdentities[$identity])) { throw new RuntimeException('Log identik ganda; pemetaan perlu diperiksa.'); }
    $logIdentities[$identity] = true;
    $newLogId = (int) $log['id'] > 0 ? (int) $log['id'] : ++$maxLogId;
    $conditions = [];
    foreach ($log as $column => $value) { $conditions[] = "`$column` <=> " . $quote($value); }
    $plan[] = "UPDATE `tb_ics_daily_log` SET `id`=$newLogId, `session_id`=$newSessionId WHERE " . implode(' AND ', $conditions);
}
// Pulihkan indeks yang didefinisikan oleh model tanpa menambahkan indeks yang sudah ada.
$indexes = [
    'session' => ['PRIMARY' => ['id'], 'uq_ics_daily_session' => ['tanggal', 'gudang_id', 'compare_mode'],
        'idx_ics_daily_tanggal' => ['tanggal'], 'idx_ics_daily_gudang' => ['gudang_id']],
    'item' => ['PRIMARY' => ['id'], 'idx_ics_daily_item_session' => ['session_id'],
        'idx_ics_daily_item_source' => ['session_id', 'source_table', 'source_id', 'jenis_transaksi'],
        'idx_ics_daily_item_status' => ['status_cek'], 'idx_ics_daily_item_barang' => ['kd_barang']],
    'stock' => ['PRIMARY' => ['id'], 'uq_ics_daily_stock_key' => ['session_id', 'item_key'],
        'idx_ics_daily_stock_session' => ['session_id'], 'idx_ics_daily_stock_barang' => ['kd_barang'],
        'idx_ics_daily_stock_status' => ['status_cek'], 'idx_ics_daily_stock_katlog' => ['kategori_logistik']],
    'log' => ['PRIMARY' => ['id'], 'idx_ics_daily_log_session' => ['session_id'], 'idx_ics_daily_log_item' => ['item_id']],
    'setting' => ['PRIMARY' => ['setting_key']],
];
foreach ($indexes as $suffix => $definitions) {
    $table = 'tb_ics_daily_' . $suffix;
    $existing = [];
    foreach ($connection->query("SHOW INDEX FROM `$table`")->fetch_all(MYSQLI_ASSOC) as $index) {
        $existing[$index['Key_name']][] = $index['Column_name'];
    }
    $clauses = [];
    foreach ($definitions as $name => $columns) {
        if (isset($existing[$name])) {
            if ($existing[$name] !== $columns) { throw new RuntimeException('Indeks berbeda: ' . $table . '.' . $name); }
            continue;
        }
        $kind = $name === 'PRIMARY' ? 'PRIMARY KEY' : ((strpos($name, 'uq_') === 0 ? 'UNIQUE KEY ' : 'KEY ') . "`$name`");
        $clauses[] = 'ADD ' . $kind . ' (`' . implode('`, `', $columns) . '`)';
    }
    if ($suffix !== 'setting') { $clauses[] = 'MODIFY `id` INT(11) NOT NULL AUTO_INCREMENT'; }
    if ($clauses) { $plan[] = "ALTER TABLE `$table` " . implode(', ', $clauses); }
}
$sql = "-- Pemulihan ICS lokal setelah backup; DDL menjalankan implicit commit.\n" . implode(";\n", $plan) . ";\n";
file_put_contents($backupDir . '/repair.sql', $sql);
echo $sql;
if (!isset($options['apply'])) { echo "DRY-RUN: belum ada perubahan database.\n"; exit; }
foreach ($plan as $index => $statement) {
    $connection->query($statement);
    file_put_contents($backupDir . '/repair-progress.log', date('c') . ' langkah ' . ($index + 1) . " berhasil\n", FILE_APPEND);
}
$after = [];
foreach (array_keys($snapshot) as $table) {
    $after[$table] = ['schema' => $connection->query("SHOW CREATE TABLE `$table`")->fetch_assoc()['Create Table'],
        'rows' => $connection->query("SELECT * FROM `$table`")->fetch_all(MYSQLI_ASSOC)];
}
file_put_contents($backupDir . '/after-repair.json', json_encode($after, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
echo "SELESAI: struktur ID dan relasi log sesi dipulihkan.\n";
