<?php
// Uji hanya menggunakan database fixture acak; tidak menjalankan bootstrap aplikasi.
if (PHP_SAPI !== 'cli') exit('Hanya CLI');
define('BASEPATH', __DIR__.'/../system/');
define('APPPATH', __DIR__.'/../application/');
define('ENVIRONMENT', 'production');
function log_message($level, $message) {}
function is_php($version) { return version_compare(PHP_VERSION, $version, '>='); }
function is_cli() { return true; }
function &get_instance() { global $phase1Container; return $phase1Container; }
require APPPATH.'config/database.php';
$connectionSettings=$db['default'];
require BASEPATH.'database/DB.php';
require BASEPATH.'core/Model.php';
require APPPATH.'models/Api/M_PoSync.php';
require APPPATH.'models/M_Logistik.php';

class Phase1Config
{
    public $values=[];
    public function load($name) {}
    public function item($name) { return $this->values[$name]??null; }
}
class Phase1FixtureSync extends M_PoSync
{
    public $documents=[];
    protected function fetchPage($cursor, $upper)
    {
        return ['data'=>$this->documents,'next_cursor'=>10000,'upper_id'=>10000,'has_more'=>false];
    }
}

mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$server=new mysqli($connectionSettings['hostname'],$connectionSettings['username'],$connectionSettings['password']);
$fixture='karisma_po_phase1_test_'.date('YmdHis').'_'.bin2hex(random_bytes(4));
$created=false;
$checks=0;
function check($condition, $message)
{
    global $checks;
    if (!$condition) throw new RuntimeException('GAGAL: '.$message);
    $checks++;
    echo 'LULUS: '.$message.PHP_EOL;
}
function rejects($callback, $message)
{
    $rejected=false;
    try { $callback(); } catch (RuntimeException $error) { $rejected=true; }
    check($rejected, $message);
}
function executeSql($server, $sql)
{
    $server->multi_query($sql);
    do { if ($result=$server->store_result()) $result->free(); } while ($server->more_results() && $server->next_result());
}
function seedRow($database, $table, array $values=[])
{
    $row=[];
    foreach ($database->query('SHOW COLUMNS FROM `'.$table.'`')->result_array() as $column) {
        if (strpos($column['Extra'],'auto_increment')!==false || $column['Default']!==null || $column['Null']==='YES') continue;
        $type=$column['Type'];
        $row[$column['Field']]=preg_match('/int|decimal|double|float/',$type)?0:(preg_match('/^date/',$type)?'2026-12-30':'');
    }
    return array_replace($row,$values);
}
function tableSnapshot($database, $table)
{
    return json_encode($database->get($table)->result_array());
}

try {
    check($fixture!==$connectionSettings['database'] && strpos($fixture,'karisma_po_phase1_test_')===0,'Tujuan pengujian terpisah dari database aplikasi');
    $server->query('CREATE DATABASE `'.$fixture.'` CHARACTER SET utf8mb4');
    $created=true;
    $server->select_db($fixture);
    executeSql($server,file_get_contents(__DIR__.'/fixtures/po_sync_phase1_schema.sql'));
    $testSettings=$connectionSettings;
    $testSettings['database']=$fixture;
    $testSettings['db_debug']=false;
    $testSettings['pconnect']=false;
    $testSettings['save_queries']=false;
    $phase1Container=new stdClass();
    $phase1Container->db=DB($testSettings,true);
    $database=$phase1Container->db;
    $phase1Container->config=new Phase1Config();
    $config=$phase1Container->config;
    $config->values=['po_sync_enabled'=>true,'po_sync_min_source_id'=>'100','po_source_system'=>'fixture',
        'po_source_url'=>'http://fixture/get_data_pre_po_erp','po_sync_interval'=>300,'po_web_batch_seconds'=>8];
    $database->insert('tbpo_po',seedRow($database,'tbpo_po',['kd_po'=>'LEGACY','no_po'=>'OLD','source_system'=>'fixture','source_po_id'=>'5','status'=>'DONE']));
    $database->insert('tbpo_detail_po',seedRow($database,'tbpo_detail_po',['kd_po'=>'LEGACY','source_system'=>'fixture','source_detail_id'=>'99']));
    $database->insert('tb_pre_po',seedRow($database,'tb_pre_po',['kd_po'=>'LEGACY','source_system'=>'fixture','source_detail_id'=>'99']));
    $database->insert('tbpo_sync_runs',['source_system'=>'fixture','actor'=>'legacy','status'=>'RUNNING','started_at'=>'2026-01-01 00:00:00','summary'=>'{}']);
    $legacyRun=$database->insert_id();
    $legacyBefore=[];
    foreach (['tbpo_po','tbpo_detail_po','tb_pre_po','tbpo_sync_runs'] as $table) $legacyBefore[$table]=tableSnapshot($database,$table);
    $migration=file_get_contents(__DIR__.'/../db/migrations/20261229_po_sync_phase1.sql');
    executeSql($server,$migration);
    executeSql($server,$migration);
    foreach ($legacyBefore as $table=>$before) check(tableSnapshot($database,$table)===$before,'Migrasi berulang mempertahankan data existing '.$table);
    check($server->query("SHOW TABLES LIKE 'tbpo_sync_managed_po'")->num_rows===1,'Tabel kepemilikan memakai prefix tbpo_');
    check($server->query('SELECT * FROM vw_tbpo_supplier_by_code')->num_rows===0,'Migrasi tidak mengisi resolusi supplier otomatis');
    $model=new Phase1FixtureSync();
    check($model->checkReadiness()===[],'Kontrak kolom, unique dan engine siap setelah migrasi');
    $server->query('ALTER TABLE tbpo_sync_managed_po DROP INDEX uq_tbpo_managed_code');
    check(count($model->checkReadiness())>0,'Readiness menolak unique identitas yang hilang');
    $server->query('ALTER TABLE tbpo_sync_managed_po ADD UNIQUE KEY uq_tbpo_managed_code (kd_po)');
    check(Po_sync_policy::decimal('9007199254740993.12345',4)==='9007199254740993.1235','Pembulatan string mempertahankan angka di atas batas presisi float');
    check(Po_sync_policy::decimal('-0.00001',4)==='0.0000' && Po_sync_policy::decimal('9.99995',4)==='10.0000','Pembulatan nol dan carry sesuai skala');
    rejects(function(){ new Po_sync_policy('fixture',''); },'Cakupan kosong ditolak');
    rejects(function(){ Po_sync_policy::requestUrl('http://fixture/api/v1/purchase-orders',['format'=>'sync']); },'Endpoint terfilter DONE ditolak');
    check(Po_sync_policy::requestUrl('http://fixture/get_po?format=old&cursor=99',['format'=>'sync','cursor'=>0])==='http://fixture/get_po?format=sync&cursor=0','Parameter request tidak berulang atau melanjutkan cursor URL lama');
    rejects(function(){ Po_sync_policy::validatePagination(['data'=>[],'next_cursor'=>10,'upper_id'=>99,'has_more'=>false],0,100); },'Batas snapshot berubah ditolak sebelum penandaan sumber hilang');
    rejects(function(){ Po_sync_policy::validatePagination(['data'=>[],'next_cursor'=>10,'upper_id'=>100,'has_more'=>'false'],0,null); },'Tipe pagination ambigu ditolak');
    $beforeRuns=$database->count_all('tbpo_sync_runs');
    $config->values['po_sync_enabled']=false;
    check($model->run(false)['status']===false && $database->count_all('tbpo_sync_runs')===$beforeRuns,'Worker nonaktif menolak sebelum menulis run');
    $config->values['po_sync_enabled']=true;
    $config->values['po_sync_min_source_id']='';
    check($model->run(false)['status']===false && $database->count_all('tbpo_sync_runs')===$beforeRuns,'Cakupan belum diisi menolak sebelum menulis run');
    $config->values['po_sync_min_source_id']='100';
    $supplier=seedRow($database,'tbpo_suplier',['id'=>37,'id_suplier'=>777,'kd_suplier'=>'ERP001','nama_suplier'=>'Master ERP']);
    $database->insert('tbpo_suplier',$supplier);
    $database->insert('tbpo_barang',seedRow($database,'tbpo_barang',['kode_barang'=>'P001','nama_barang'=>'Master tetap','satuan'=>'pcs']));
    $masters=['supplier'=>tableSnapshot($database,'tbpo_suplier'),'product'=>tableSnapshot($database,'tbpo_barang')];
    $header=seedRow($database,'tbpo_po',['id_po'=>101,'kd_po'=>'NEW101','no_po'=>'PO101','status'=>'DONE','acc_with'=>'DIRECTOR','tax'=>0,
        'id_suplier'=>501,'kd_suplier'=>'SRC001','tgl_transaksi'=>'2026-12-30']);
    unset($header['source_system'],$header['source_po_id']);
    $detail=seedRow($database,'tbpo_detail_po',['id_det_po'=>1001,'kd_po'=>'NEW101','no_po'=>'PO101','kd_barang'=>'P001','nama_barang'=>'Nama di PO',
        'kd_suplier'=>'SRC001','satuan'=>'pcs','qty'=>'2','qty_kecil'=>'2','hrg_satuan'=>'1.23456','hrg_total'=>'2.46912','hrg_total_diskon'=>'0','tgl_transaksi'=>'2026-12-30']);
    unset($detail['source_system'],$detail['source_detail_id']);
    $document=['header'=>$header,'details'=>[$detail],'discounts'=>[],'supplier'=>['id_suplier'=>501,'kd_suplier'=>'SRC001','nama_suplier'=>'Nama sumber'],
        'products'=>[['id_barang'=>999,'kode_barang'=>'P001','nama_barang'=>'Jangan menimpa master']]];
    $run=function(array $documents) use ($model) { $model->documents=$documents; return $model->run(false,'test/phase1'); };
    $result=$run([$document]);
    check($result['blocked']===1 && !$database->where('kd_po','NEW101')->count_all_results('tbpo_po'),'Tanpa mapping eksplisit PO ditahan dan header tidak dibuat');
    $database->insert('tbpo_sync_supplier_map',['source_system'=>'fixture','source_supplier_id'=>'501','source_supplier_code'=>'SRC001',
        'local_supplier_id'=>37,'is_active'=>1,'created_by'=>'test','created_at'=>'2026-12-30 00:00:00']);
    $database->insert('tbpo_supplier_code_resolution',['kd_suplier'=>'ERP001','supplier_id'=>37]);
    $withoutApproval=$document;$withoutApproval['header']['acc_with']='0';
    check($run([$withoutApproval])['skipped']===1 && !$database->where('kd_po','NEW101')->count_all_results('tbpo_po'),'DONE tanpa ACC tidak diimpor');
    $old=$document;$old['header']['id_po']=5;
    check($run([$old])['skipped']===1,'ID sumber di bawah batas dilewati');
    $bad=$document;$bad['supplier']=null;
    check($run([$bad])['blocked']===1,'Supplier sumber ambigu ditahan');
    $bad=$document;$bad['supplier']['id_suplier']=502;
    check($run([$bad])['blocked']===1,'ID supplier tidak cocok dengan header ditahan');
    $bad=$document;$bad['details'][0]['kd_barang']='UNKNOWN';
    check($run([$bad])['blocked']===1 && !$database->where('kode_barang','UNKNOWN')->count_all_results('tbpo_barang'),'Barang tidak dikenal tidak dibuat otomatis');
    $bad=$document;$bad['details'][]=$bad['details'][0];
    check($run([$bad])['blocked']===1,'ID detail ganda ditahan');
    $bad=$document;$bad['details'][0]['qty']='not-a-number';
    check($run([$bad])['blocked']===1,'Angka detail tidak valid ditahan');
    $bad=$document;$bad['header']['kd_po']='LEGACY';$bad['details'][0]['kd_po']='LEGACY';
    check($run([$bad])['blocked']===1,'Benturan kode legacy tidak diadopsi');
    $bad=$document;$bad['details'][0]['id_det_po']=99;
    check($run([$bad])['blocked']===1,'Benturan ID detail legacy tidak diadopsi');
    $result=$run([$document]);
    check($result['inserted']===1 && $result['status'],'PO baru valid berhasil diimpor');
    $cross=$document;$cross['details'][0]['id_det_po']=99;
    check($run([$cross])['blocked']===1 && $database->get_where('tbpo_detail_po',['source_detail_id'=>'99'])->row()->kd_po==='LEGACY','Pembaruan PO kelolaan tidak dapat mengambil detail legacy');
    check($database->get_where('tbpo_sync_records',['entity'=>'po','source_id'=>'101'])->row()->state==='BLOCKED','Validasi gagal pada PO kelolaan menahan penerimaan melalui state BLOCKED');
    $run([$document]);
    check($database->get_where('tbpo_sync_records',['entity'=>'po','source_id'=>'101'])->row()->state==='APPLIED','Retry setelah validasi diperbaiki memulihkan state PO kelolaan');
    $local=$database->get_where('tbpo_po',['kd_po'=>'NEW101'])->row_array();
    check($local['id_suplier']==777 && $local['kd_suplier']==='ERP001','Mapping membedakan PK supplier dan ID transaksi');
    check($database->get_where('tb_pre_po',['kd_po'=>'NEW101'])->row()->hrg_satuan==='1.2346','Harga proyeksi dibulatkan sesuai DECIMAL tujuan');
    check((int)$database->get_where('tb_pre_po_invoice_adjustment',['kd_po'=>'NEW101'])->row()->tax_percent===0,'Pajak nol tetap nol pada proyeksi');
    $logistics=new M_Logistik();
    $receivedView=$logistics->detail_po_received('PO101','ERP001');
    check(count($receivedView)===1 && (float)$receivedView[0]['harga_satuan_include']===(float)$receivedView[0]['harga_satuan_exclude'],'Query penerimaan aktual mempertahankan harga tanpa PPN saat pajak nol');
    $changeCount=$database->count_all('tbpo_sync_changes');
    check($run([$document])['skipped']===1 && $database->count_all('tbpo_sync_changes')===$changeCount,'Retry identik tidak menambah PO atau audit perubahan');
    $beforePreUpdates=$database->query("SELECT COUNT(*) n FROM tbpo_sync_changes c JOIN tbpo_sync_records r ON r.id=c.record_id WHERE r.entity='pre_po' AND c.action='LOCAL_UPDATE'")->row()->n;
    $changed=$document;$changed['products'][0]['nama_barang']='Snapshot berubah tanpa perubahan nominal';
    $run([$changed]);
    check($database->query("SELECT COUNT(*) n FROM tbpo_sync_changes c JOIN tbpo_sync_records r ON r.id=c.record_id WHERE r.entity='pre_po' AND c.action='LOCAL_UPDATE'")->row()->n===$beforePreUpdates,'Jalur pembaruan tidak menulis ulang harga karena beda presisi input');
    $receipt=seedRow($database,'tb_lpb',['kd_po'=>'NEW101','no_po'=>'PO101']);$database->insert('tb_lpb',$receipt);
    $changed['details'][0]['qty']='3';
    check($run([$changed])['conflicts']===1 && (float)$database->get_where('tbpo_detail_po',['kd_po'=>'NEW101'])->row()->qty===2.0,'Perubahan PO dengan LPB menjadi konflik tanpa menimpa detail');
    $database->delete('tb_lpb',['kd_po'=>'NEW101']);
    $cancel=$document;$cancel['header']['status']='CANCEL';$cancel['supplier']=null;
    check($run([$cancel])['updated']===1 && $database->get_where('tbpo_po',['kd_po'=>'NEW101'])->row()->status==='CANCEL','Pembatalan kelolaan menonaktifkan PO tanpa memerlukan mapping baru');
    $run([$document]);
    $revoked=$document;$revoked['header']['acc_with']='';
    $run([$revoked]);
    check($database->get_where('tbpo_po',['kd_po'=>'NEW101'])->row()->status==='UNAPPROVED','ACC dicabut tidak menyisakan status DONE');
    $server->query("CREATE TRIGGER tbpo_test_fail BEFORE INSERT ON tb_pre_po FOR EACH ROW BEGIN IF NEW.kd_po='FAILPO' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='fixture failure'; END IF; END");
    $fail=$document;$fail['header']['id_po']=102;$fail['header']['kd_po']='FAILPO';$fail['details'][0]['id_det_po']=1002;$fail['details'][0]['kd_po']='FAILPO';
    $next=$document;$next['header']['id_po']=103;$next['header']['kd_po']='NEW103';$next['details'][0]['id_det_po']=1003;$next['details'][0]['kd_po']='NEW103';
    $result=$run([$fail,$next]);
    check($result['failed']===1 && $result['inserted']===1,'Satu kegagalan transaksi tidak merusak PO berikutnya');
    check(!$database->where('kd_po','FAILPO')->count_all_results('tbpo_po') && !$database->where('kd_po','FAILPO')->count_all_results('tbpo_detail_po')
        && !$database->where('kd_po','FAILPO')->count_all_results('tbpo_sync_managed_po'),'Rollback mencakup kepemilikan, header, detail dan proyeksi');
    check(tableSnapshot($database,'tbpo_suplier')===$masters['supplier'] && tableSnapshot($database,'tbpo_barang')===$masters['product'],'Seluruh isi master supplier/barang tetap identik');
    check($database->get_where('tbpo_sync_runs',['id'=>$legacyRun])->row()->status==='RUNNING','Run legacy tidak ditutup atau dilanjutkan');
    check($database->get_where('tbpo_po',['kd_po'=>'LEGACY'])->row()->no_po==='OLD','Header legacy tetap utuh sesudah semua skenario');
    $config->values['po_sync_min_source_id']='150';
    check($run([])['status'] && $database->get_where('tbpo_sync_records',['entity'=>'po','source_id'=>'103'])->row()->state==='APPLIED','Rekonsiliasi cakupan baru tidak menandai PO di luar cakupan sebagai hilang');
    check($model->reconcile('5','Alasan fixture panjang','test')['status']===false,'Rekonsiliasi manual tidak dapat mengadopsi PO legacy');
    $config->values['po_sync_min_source_id']='100';
    $lockName='ics_po_sync_'.sha1($fixture);
    $server->query("SELECT GET_LOCK('$lockName',0)");
    check($run([])['http_code']===409,'Dua koneksi worker tidak menjalankan scan bersamaan');
    $server->query("SELECT RELEASE_LOCK('$lockName')");
    echo 'SELESAI: '.$checks.' pemeriksaan; database aplikasi tidak ditulis.'.PHP_EOL;
} finally {
    if (isset($database)) $database->close();
    if ($created && preg_match('/^karisma_po_phase1_test_[0-9]+_[a-f0-9]{8}$/D',$fixture) && $fixture!==$connectionSettings['database']) {
        $server->query('DROP DATABASE `'.$fixture.'`');
    }
}
