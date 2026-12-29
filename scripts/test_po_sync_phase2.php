<?php
// Semua penulisan pengujian dibatasi pada database fixture acak, tanpa API jaringan.
if (PHP_SAPI!=='cli') exit('Hanya CLI');
define('BASEPATH',__DIR__.'/../system/');
define('APPPATH',__DIR__.'/../application/');
define('ENVIRONMENT','production');
function log_message($level,$message) {}
function is_php($version) { return version_compare(PHP_VERSION,$version,'>='); }
function is_cli() { return true; }
function &get_instance() { global $phase2Container; return $phase2Container; }
require APPPATH.'config/database.php'; $settings=$db['default'];
require BASEPATH.'database/DB.php';
require BASEPATH.'core/Model.php';
require APPPATH.'models/Api/M_PoSync.php';
require APPPATH.'models/Api/M_PoSyncJob.php';
class Phase2Config {
    public $values=[];
    public function load($name) {}
    public function item($name) { return $this->values[$name]??null; }
}
class Phase2Job extends M_PoSyncJob {
    public $clock=1800000000;
    public $backend;
    protected function now() { return $this->clock; }
    protected function createSync() { return $this->backend; }
}
class Phase2Backend {
    public $calls=0;
    public $result=['status'=>true,'http_code'=>200,'run_id'=>50,'inserted'=>0];
    public $heartbeats=[];
    public function checkReadiness() { return []; }
    public function run($automatic,$actor,$budget,$observer=null) {
        $this->calls++;
        foreach (['started','before_fetch','checkpoint'] as $event) {
            $observer(50,$event,['inserted'=>0]);
            $this->heartbeats[]=get_instance()->db->get('tbpo_sync_job_state')->row_array();
        }
        return $this->result;
    }
}
class Phase2PagedBackend extends M_PoSync {
    public $documents=[];
    public $cursors=[];
    protected function fetchPage($cursor,$upper) {
        $this->cursors[]=$cursor;
        if ($cursor===0) {
            usleep(1100000);
            return ['data'=>[$this->documents[0]],'next_cursor'=>101,'upper_id'=>102,'has_more'=>true];
        }
        return ['data'=>[$this->documents[1]],'next_cursor'=>102,'upper_id'=>102,'has_more'=>false];
    }
}
$checks=0;
function check2($condition,$message) {
    global $checks;
    if (!$condition) throw new RuntimeException('GAGAL: '.$message);
    $checks++; echo 'LULUS: '.$message.PHP_EOL;
}
function sql2($connection,$sql) {
    $connection->multi_query($sql);
    do { if ($result=$connection->store_result()) $result->free(); } while ($connection->more_results()&&$connection->next_result());
}
function seed2($database,$table,$values) {
    $row=[];
    foreach ($database->query('SHOW COLUMNS FROM `'.$table.'`')->result_array() as $column) {
        if (strpos($column['Extra'],'auto_increment')!==false || $column['Default']!==null || $column['Null']==='YES') continue;
        $row[$column['Field']]=preg_match('/int|decimal|double|float/',$column['Type'])?0:(preg_match('/^date/',$column['Type'])?'2026-12-30':'');
    }
    return array_replace($row,$values);
}
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$server=new mysqli($settings['hostname'],$settings['username'],$settings['password']);
$fixture='karisma_po_phase2_test_'.date('YmdHis').'_'.bin2hex(random_bytes(4));
$created=false;
try {
    check2($fixture!==$settings['database'],'Database pengujian berbeda dari database aplikasi');
    $server->query('CREATE DATABASE `'.$fixture.'` CHARACTER SET utf8mb4');$created=true;$server->select_db($fixture);
    sql2($server,file_get_contents(__DIR__.'/fixtures/po_sync_phase1_schema.sql'));
    sql2($server,file_get_contents(__DIR__.'/../db/migrations/20261229_po_sync_phase1.sql'));
    $settings['database']=$fixture;$settings['db_debug']=false;$settings['pconnect']=false;
    $phase2Container=new stdClass();$phase2Container->db=DB($settings,true);
    $database=$phase2Container->db;$phase2Container->config=new Phase2Config();$config=$phase2Container->config;
    $config->values=['po_sync_enabled'=>true,'po_sync_min_source_id'=>'100','po_source_system'=>'fixture','po_sync_mode'=>'scan',
        'po_event_api_url'=>'','po_source_url'=>'http://fixture/get_data_pre_po_erp','po_sync_interval'=>300,'po_worker_batch_seconds'=>1,
        'po_worker_lease_seconds'=>120,'po_worker_continue_seconds'=>5,'po_api_timeout'=>30,'po_retry_base_seconds'=>60,
        'po_retry_max_seconds'=>900,'po_retry_degraded_after'=>5,'po_monitor_stale_seconds'=>180];
    $database->insert('tbpo_po',seed2($database,'tbpo_po',['kd_po'=>'LEGACY','source_system'=>'fixture','source_po_id'=>'5','no_po'=>'OLD','status'=>'DONE']));
    $database->insert('tbpo_detail_po',seed2($database,'tbpo_detail_po',['kd_po'=>'LEGACY','source_system'=>'fixture','source_detail_id'=>'99']));
    $database->insert('tb_pre_po',seed2($database,'tb_pre_po',['kd_po'=>'LEGACY','source_system'=>'fixture','source_detail_id'=>'99']));
    $legacy=[];foreach(['tbpo_po','tbpo_detail_po','tb_pre_po'] as $table)$legacy[$table]=json_encode($database->get_where($table,['kd_po'=>'LEGACY'])->result_array());
    $backend=new Phase2Backend();$job=new Phase2Job();$job->backend=$backend;
    check2($job->tick()['error_code']==='CONFIGURATION' && $backend->calls===0,'Migrasi job yang belum tersedia menahan worker');
    $migration=file_get_contents(__DIR__.'/../db/migrations/20261229_po_sync_phase2.sql');
    sql2($server,$migration);sql2($server,$migration);
    $database->data_cache=[];
    foreach($legacy as $table=>$snapshot) check2(json_encode($database->get_where($table,['kd_po'=>'LEGACY'])->result_array())===$snapshot,'Migrasi berulang tidak mengubah legacy '.$table);
    check2($database->count_all('tbpo_sync_job_state')===0,'Migrasi tidak mengisi row job atau histori otomatis');
    $config->values['po_sync_enabled']=false;
    check2($job->tick()['job_state']==='DISABLED' && $database->count_all('tbpo_sync_job_state')===0,'Worker nonaktif tidak membuat heartbeat palsu');
    $config->values['po_sync_enabled']=true;$config->values['po_sync_min_source_id']='';
    check2($job->tick()['job_state']==='UNCONFIGURED' && $backend->calls===0,'Cakupan kosong tetap menahan proses otomatis');
    $config->values['po_sync_min_source_id']='100';
    $result=$job->tick();$row=$database->get('tbpo_sync_job_state')->row_array();
    check2($result['job_state']==='IDLE' && $backend->calls===1,'Tick pertama memproses job dan menjadwalkan interval bisnis');
    check2(strtotime($row['next_run_at'].' UTC')===$job->clock+300 && $row['last_success_at']!==null,'Waktu sukses dan jadwal berikutnya tersimpan UTC');
    check2(count($backend->heartbeats)===3 && $backend->heartbeats[1]['state']==='RUNNING'
        && $backend->heartbeats[1]['worker_token']!==null && $backend->heartbeats[1]['last_run_id']==50,'Heartbeat aktif mencatat run dan kepemilikan selama proses');
    check2($row['worker_token']===null && $row['lease_expires_at']===null,'Worker selesai melepas lease');
    $snapshot=json_encode($row);$job->health();$job->health();
    check2(json_encode($database->get('tbpo_sync_job_state')->row_array())===$snapshot,'Monitoring hanya membaca state tanpa memperbarui heartbeat');
    check2($job->tick()['skipped_tick'] && $backend->calls===1,'Tick scheduler tiap menit tidak mengabaikan interval bisnis');
    $backend->result=['status'=>false,'http_code'=>502,'retryable'=>true,'error_code'=>'SOURCE_HTTP_503','message'=>'SECRET_SOURCE_BODY','payload'=>'SENSITIVE'];
    $job->clock+=301;$result=$job->tick();
    check2($result['job_state']==='RETRY' && $result['consecutive_failures']===1 && strtotime($result['next_run_at'].' UTC')===$job->clock+60,'Kegagalan sementara pertama dijadwalkan ulang 60 detik');
    $calls=$backend->calls;$job->tick();check2($calls===$backend->calls,'Backoff mencegah retry sebelum jatuh tempo');
    $job->clock+=60;$result=$job->tick();
    check2($result['consecutive_failures']===2 && strtotime($result['next_run_at'].' UTC')===$job->clock+120,'Retry berikutnya memakai backoff eksponensial');
    for($i=0;$i<4;$i++){$job->clock=strtotime($result['next_run_at'].' UTC');$result=$job->tick();}
    check2($result['job_state']==='DEGRADED' && strtotime($result['next_run_at'].' UTC')===$job->clock+900,'Gangguan panjang tetap dicoba otomatis dengan jeda maksimum');
    $row=$database->get('tbpo_sync_job_state')->row_array();
    check2(strpos(json_encode($job->health()),'SECRET')===false && strpos($row['last_result'],'SENSITIVE')===false,'Monitoring dan state tidak menyimpan payload atau pesan sumber');
    $backend->result=['status'=>true,'http_code'=>200,'run_id'=>51];$job->clock+=901;$result=$job->tick();
    check2($result['job_state']==='IDLE' && $result['consecutive_failures']===0,'Pemulihan koneksi menghapus rangkaian kegagalan');
    $backend->result=['status'=>false,'http_code'=>207,'blocked'=>2,'failed'=>0,'run_id'=>52];$job->clock+=301;$result=$job->tick();
    check2($result['job_state']==='DEGRADED' && $result['consecutive_failures']===0 && strtotime($result['next_run_at'].' UTC')===$job->clock+300,'Masalah mapping tidak memicu retry agresif');
    $backend->result=['status'=>false,'http_code'=>502,'retryable'=>false,'error_code'=>'SOURCE_HTTP_401'];$job->clock+=301;$result=$job->tick();
    check2($result['job_state']==='PAUSED' && $result['next_run_at']===null,'Autentikasi gagal menghentikan retry otomatis');
    $calls=$backend->calls;check2($job->tick()['job_state']==='PAUSED' && $backend->calls===$calls,'Job paused tidak membanjiri API sumber');
    $backend->result=['status'=>true,'http_code'=>200,'run_id'=>53];
    check2($job->tick('manual/operator',true)['job_state']==='IDLE','Percobaan manual eksplisit dapat memulihkan job paused');
    $lockName='ics_po_job_'.sha1($fixture.'|fixture');$server->query("SELECT GET_LOCK('$lockName',0)");
    $calls=$backend->calls;check2($job->tick('manual/operator',true)['job_state']==='BUSY' && $backend->calls===$calls,'Dua koneksi job tidak mengeksekusi importer bersamaan');
    $server->query("SELECT RELEASE_LOCK('$lockName')");
    $backend->result=['status'=>false,'http_code'=>409];$result=$job->tick('manual/operator',true);
    check2($result['job_state']==='WAITING' && $result['consecutive_failures']===0,'Lock penerimaan sibuk dijadwalkan ulang tanpa dianggap kegagalan koneksi');
    $database->update('tbpo_sync_job_state',['state'=>'RUNNING','worker_token'=>'abandoned','lease_expires_at'=>gmdate('Y-m-d H:i:s',$job->clock-1),'next_run_at'=>null]);
    check2($job->health()['job_state']==='STALLED','Lease kadaluarsa terdeteksi pada monitoring');
    $backend->result=['status'=>true,'http_code'=>200,'run_id'=>54];
    check2($job->tick()['job_state']==='IDLE','Worker berikutnya memulihkan lease yang ditinggalkan proses mati');
    $database->update('tbpo_sync_job_state',['state'=>'RUNNING','worker_token'=>'active-owner','lease_expires_at'=>gmdate('Y-m-d H:i:s',$job->clock+120)]);
    check2($job->tick('manual/operator',true)['job_state']==='RUNNING','Manual retry tidak mencuri lease yang masih aktif');
    $database->update('tbpo_sync_job_state',['state'=>'IDLE','worker_token'=>null,'lease_expires_at'=>null,'next_run_at'=>gmdate('Y-m-d H:i:s',$job->clock-200),'heartbeat_at'=>gmdate('Y-m-d H:i:s',$job->clock-400)]);
    check2($job->health()['job_state']==='STALE','Scheduler terlambat dibedakan dari worker sedang berjalan');
    check2((new Po_sync_transport_error('test',429))->retryable() && !(new Po_sync_transport_error('test',401))->retryable()
        && !(new Po_sync_transport_error('test',200))->retryable(),'Klasifikasi retry membedakan rate limit, autentikasi dan kontrak invalid');
    $server->query('ALTER TABLE tbpo_sync_job_state ENGINE=MyISAM');
    check2($job->tick()['job_state']==='UNCONFIGURED','State job nontransaksional ditolak');
    $server->query('ALTER TABLE tbpo_sync_job_state ENGINE=InnoDB');
    $database->insert('tbpo_suplier',seed2($database,'tbpo_suplier',['id'=>37,'id_suplier'=>777,'kd_suplier'=>'ERP001','nama_suplier'=>'Fixture supplier']));
    $database->insert('tbpo_barang',seed2($database,'tbpo_barang',['kode_barang'=>'P001','satuan'=>'pcs','nama_barang'=>'Fixture barang']));
    $database->insert('tbpo_sync_supplier_map',['source_system'=>'fixture','source_supplier_id'=>'501','source_supplier_code'=>'SRC001','local_supplier_id'=>37,'is_active'=>1,'created_by'=>'test','created_at'=>'2026-12-30 00:00:00']);
    $database->insert('tbpo_supplier_code_resolution',['kd_suplier'=>'ERP001','supplier_id'=>37]);
    $paged=new Phase2PagedBackend();
    foreach([101,102] as $id){
        $code='NEW'.$id;
        $header=seed2($database,'tbpo_po',['id_po'=>$id,'kd_po'=>$code,'no_po'=>'PO'.$id,'status'=>'DONE','acc_with'=>'DIRECTOR','tax'=>0,'id_suplier'=>501,'kd_suplier'=>'SRC001','tgl_transaksi'=>'2026-12-30']);
        unset($header['source_system'],$header['source_po_id']);
        $detail=seed2($database,'tbpo_detail_po',['id_det_po'=>$id+1000,'kd_po'=>$code,'no_po'=>'PO'.$id,'kd_barang'=>'P001','kd_suplier'=>'SRC001','satuan'=>'pcs','qty'=>2,'hrg_satuan'=>10,'hrg_total'=>20,'tgl_transaksi'=>'2026-12-30']);
        unset($detail['source_system'],$detail['source_detail_id']);
        $paged->documents[]=['header'=>$header,'details'=>[$detail],'supplier'=>['id_suplier'=>501,'kd_suplier'=>'SRC001'],'products'=>[],'discounts'=>[]];
    }
    $job->backend=$paged;$result=$job->tick('scheduler/cli',true);$firstRun=$result['run_id'];
    check2($result['job_state']==='PENDING' && $database->where('source_system','fixture')->where('source_po_id','101')->count_all_results('tbpo_po')===1,'Batch importer nyata menyimpan halaman pertama dan checkpoint');
    $calls=count($paged->cursors);$job->tick();check2(count($paged->cursors)===$calls,'Kelanjutan scan menghormati jadwal pending');
    $job->clock+=6;$result=$job->tick();
    check2($result['job_state']==='IDLE' && $result['run_id']===$firstRun && $paged->cursors===[0,101],'Tick berikutnya melanjutkan run dan cursor yang sama');
    check2($database->count_all('tbpo_sync_managed_po')===2 && $database->count_all('tbpo_po')===3,'Resume tidak menggandakan PO dan tidak mengadopsi legacy');
    $row=$database->get('tbpo_sync_job_state')->row_array();
    check2($row['last_completed_at']!==null && $row['last_success_at']!==null && $row['last_run_id']==$firstRun,'Monitoring sukses terhubung dengan run importer nyata');
    foreach($legacy as $table=>$snapshot)check2(json_encode($database->get_where($table,['kd_po'=>'LEGACY'])->result_array())===$snapshot,'Seluruh skenario mempertahankan legacy '.$table);
    $routes=file_get_contents(APPPATH.'config/routes.php');
    check2(strpos($routes,"\$route['ics/po-sync-status']")<strpos($routes,"\$route['ics/(:any)']"),'Route monitoring berada sebelum wildcard ICS');
    echo 'SELESAI: '.$checks.' pemeriksaan tahap 2; tidak menulis database aplikasi.'.PHP_EOL;
} finally {
    if(isset($database))$database->close();
    if($created && preg_match('/^karisma_po_phase2_test_[0-9]+_[a-f0-9]{8}$/D',$fixture))$server->query('DROP DATABASE `'.$fixture.'`');
}
