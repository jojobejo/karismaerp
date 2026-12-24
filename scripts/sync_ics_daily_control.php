<?php
// Sinkronisasi terarah melalui model aplikasi; akses web dan database selain lokal ditolak.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('BASEPATH', __DIR__ . '/../system/');
define('APPPATH', __DIR__ . '/../application/');
define('FCPATH', __DIR__ . '/../');
define('ENVIRONMENT', 'production');
require BASEPATH . 'core/Common.php';
require BASEPATH . 'database/DB.php';
require BASEPATH . 'core/Model.php';
require APPPATH . 'config/database.php';
require APPPATH . 'models/M_IcsDailyControl.php';
if ($db['default']['database'] !== 'kiucoid_karismaerp_local') {
    throw new RuntimeException('Sinkronisasi CLI ini hanya untuk database lokal yang diperiksa.');
}
$connection = DB($db['default'], true);
$model = new M_IcsDailyControl();
$model->db = $connection;
$options = getopt('', ['sync', 'test']);
$testing = isset($options['test']);
if ($testing) {
    // Tabel sementara memakai nama yang sama sehingga semua perubahan pengujian terisolasi.
    $settingRows = $connection->get('tb_ics_daily_setting')->result_array();
    foreach (['session', 'item', 'stock', 'log', 'setting'] as $suffix) {
        $table = 'tb_ics_daily_' . $suffix;
        $schema = $connection->query("SHOW CREATE TABLE `$table`")->row_array()['Create Table'];
        if (!$connection->query(preg_replace('/^CREATE TABLE /', 'CREATE TEMPORARY TABLE ', $schema))) {
            throw new RuntimeException('Gagal membuat tabel sementara: ' . json_encode($connection->error()));
        }
        if ($connection->count_all($table) !== 0) { throw new RuntimeException('Tabel sementara tidak kosong: ' . $table); }
    }
    foreach ($settingRows as $row) { $connection->insert('tb_ics_daily_setting', $row); }
}
$model->ensure_schema();
$sessions = $connection->get('tb_ics_daily_session')->result_array();
if (isset($options['sync']) || $testing) {
    $mode = $model->get_active_compare_mode();
    $today = $model->get_or_create_session(date('Y-m-d'), 0, 'Pemulihan ICS lokal', $mode);
    if (!$today || (int) $today['id'] <= 0) { throw new RuntimeException('Sesi aktif tidak valid.'); }
    $sessions = $connection->get('tb_ics_daily_session')->result_array();
    foreach ($sessions as $session) {
        if ($session['status'] !== 'OPEN') { continue; }
        $connection->trans_begin();
        try {
            $result = $model->sync_system_transactions($session['id'], $session['tanggal'], $session['gudang_id'], 'Pemulihan ICS lokal');
            if (!$connection->trans_status()) { throw new RuntimeException('Transaksi sinkronisasi gagal.'); }
            $connection->trans_commit();
            echo json_encode(['session_id' => $session['id'], 'tanggal' => $session['tanggal'],
                'mode' => $session['compare_mode'], 'sync' => $result], JSON_UNESCAPED_UNICODE) . PHP_EOL;
        } catch (Throwable $error) {
            $connection->trans_rollback();
            throw $error;
        }
    }
}
$checks = [];
foreach ($sessions as $session) {
    $items = $model->get_stock_items($session['id'], ['scope' => 'ALL', 'status' => 'ALL', 'kategori_logistik' => 'ALL']);
    $summary = $model->get_session_summary($session['id']);
    $checks[] = ['session_id' => $session['id'], 'tanggal' => $session['tanggal'],
        'mode' => $session['compare_mode'], 'stock_rows' => count($items), 'summary_total' => $summary['total']];
    if (!$items || count($items) !== (int) $summary['total']) { throw new RuntimeException('Ringkasan stok kosong atau tidak konsisten.'); }
}
if ($testing) {
    // Pengulangan sinkronisasi tidak boleh menggandakan item, ringkasan, atau jumlah stok buku.
    $before = $connection->query('SELECT COUNT(*) total, SUM(qty_stock) qty FROM tb_ics_daily_stock')->row_array();
    $beforeItemCount = $connection->count_all('tb_ics_daily_item');
    $result = $model->sync_system_transactions($today['id'], $today['tanggal'], 0, 'Pengujian ICS');
    $after = $connection->query('SELECT COUNT(*) total, SUM(qty_stock) qty FROM tb_ics_daily_stock')->row_array();
    if ($before !== $after || $beforeItemCount !== $connection->count_all('tb_ics_daily_item') || (int) $result['inserted'] !== 0) {
        throw new RuntimeException('Sinkronisasi berulang menggandakan data.');
    }
    $batchQty = $connection->query('SELECT ROUND(SUM(qty_on_hand), 2) qty FROM tberp_stock_batch')->row_array();
    if (abs((float) $batchQty['qty'] - (float) $after['qty']) > 0.001) { throw new RuntimeException('Jumlah stock buku berbeda dari sumber batch: ' . json_encode([$batchQty, $after, $checks])); }
    if (!$model->search_master_barang('', 3)) { throw new RuntimeException('Pencarian master barang gagal.'); }
    // Jalur skema lama tetap bekerja, termasuk jika master mempunyai kode duplikat.
    $connection->query('CREATE TEMPORARY TABLE tb_master_barang (kode_barang VARCHAR(100), nm_barang VARCHAR(255), satuan VARCHAR(50))');
    $connection->query("INSERT INTO tb_master_barang VALUES ('UJI-ICS', 'Barang uji', 'Pcs'), ('UJI-ICS', 'Barang uji', 'Pcs')");
    // SHOW TABLES tidak mencantumkan tabel sementara; daftarkan fixture pada katalog CI untuk pengujian.
    $connection->data_cache['table_names'][] = 'tb_master_barang';
    $legacy = $model->search_master_barang('UJI-ICS', 3);
    if (count($legacy) !== 1 || $legacy[0]['nm_barang'] !== 'Barang uji') { throw new RuntimeException('Kompatibilitas master lama gagal.'); }
    $connection->query('DROP TEMPORARY TABLE tb_master_barang');
    $connection->data_cache['table_names'] = array_values(array_diff($connection->data_cache['table_names'], ['tb_master_barang']));
    // Sesi nol harus ditolak, bukan dikembalikan sebagai sesi valid dengan tabel kosong.
    $connection->query('ALTER TABLE tb_ics_daily_session MODIFY id INT(11) NOT NULL, DROP PRIMARY KEY');
    $connection->where('id', $today['id'])->update('tb_ics_daily_session', ['id' => 0]);
    if ($model->get_or_create_session($today['tanggal'], 0, 'Pengujian ICS', $today['compare_mode']) !== null) {
        throw new RuntimeException('Sesi nol tidak ditolak.');
    }
    echo "LULUS: sinkronisasi, stok buku, sumber master baru/lama, deduplikasi, dan penolakan sesi nol.\n";
}
echo json_encode(['testing' => $testing, 'sessions' => $checks], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
