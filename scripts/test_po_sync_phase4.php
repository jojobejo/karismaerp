<?php
// Pengujian inbox/event hanya memakai database acak; transport queue disimulasikan tanpa jaringan.
if (PHP_SAPI!=='cli') exit('Hanya CLI');
define('BASEPATH',__DIR__.'/../system/');
define('APPPATH',__DIR__.'/../application/');
define('ENVIRONMENT','production');
function log_message($level,$message) {}
function is_php($version) { return version_compare(PHP_VERSION,$version,'>='); }
function is_cli() { return true; }
function &get_instance() { global $phase4Container; return $phase4Container; }
require APPPATH.'config/database.php'; $settings=$db['default'];
require BASEPATH.'database/DB.php';
require BASEPATH.'core/Model.php';
require APPPATH.'models/Api/M_Api.php';
require APPPATH.'models/Api/M_PoSync.php';
require APPPATH.'models/Api/M_PoSyncEvent.php';
require APPPATH.'models/Api/M_PoSyncJob.php';

class Phase4Config {
    public $values=[];
    public function load($name) {}
    public function item($name) { return $this->values[$name]??null; }
}
class Phase4Importer extends M_PoSync {}
class Phase4Consumer extends M_PoSyncEvent {
    public $importer;
    public $events=[];
    public $calls=[];
    public $failAck=false;
    protected function createImporter() { return $this->importer; }
    protected function request($action,array $body) {
        $this->calls[]=[$action,$body];
        if ($action==='claim') return ['status'=>true,'data'=>$this->events];
        if ($action==='ack' && $this->failAck) { $this->failAck=false; throw new Po_sync_event_error('ACK fixture gagal.',503,true); }
        return ['status'=>true,'state'=>$action==='ack'?'ACKED':'RETRY'];
    }
}
class Phase4Job extends M_PoSyncJob {
    public $eventBackend;
    public $scanBackend;
    protected function createEventSync() { return $this->eventBackend; }
    protected function createSync() { return $this->scanBackend; }
}
class Phase4JobBackend {
    public $calls=0;
    public function checkReadiness() { return []; }
    public function run($first,$second=null,$third=null,$fourth=null) {
        $this->calls++;$observer=is_callable($fourth)?$fourth:(is_callable($second)?$second:null);
        if($observer)$observer(70,'event_fixture',['claimed'=>0]);
        return ['status'=>true,'http_code'=>200,'run_id'=>70,'claimed'=>0];
    }
}
$checks=0;
function check4($condition,$message) { global $checks; if(!$condition)throw new RuntimeException('GAGAL: '.$message);$checks++;echo 'LULUS: '.$message.PHP_EOL; }
function sql4($connection,$sql) {
    $connection->multi_query($sql);
    do { if($result=$connection->store_result())$result->free(); } while($connection->more_results()&&$connection->next_result());
}
function seed4($database,$table,$values=[]) {
    $row=[];
    foreach($database->query('SHOW COLUMNS FROM `'.$table.'`')->result_array() as $column) {
        if(strpos($column['Extra'],'auto_increment')!==false||$column['Default']!==null||$column['Null']==='YES')continue;
        $row[$column['Field']]=preg_match('/int|decimal|double|float/',$column['Type'])?0:(preg_match('/^date/',$column['Type'])?'2026-12-30':'');
    }
    return array_replace($row,$values);
}
function event4($version,$type,$document,$eventId=null) {
    return ['event_id'=>$eventId?:bin2hex(random_bytes(16)),'source_system'=>'fixture','source_po_id'=>101,'po_version'=>$version,
        'event_type'=>$type,'schema_version'=>3,'occurred_at'=>'2026-12-29 01:02:03','document'=>$document,'lease_token'=>bin2hex(random_bytes(16)),
        'lease_expires_at'=>'2026-12-29 01:04:03'];
}
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$server=new mysqli($settings['hostname'],$settings['username'],$settings['password']);
$fixture='karisma_po_phase4_test_'.date('YmdHis').'_'.bin2hex(random_bytes(4));$created=false;
try {
    check4($fixture!==$settings['database'],'Fixture terpisah dari database aplikasi');
    $server->query('CREATE DATABASE `'.$fixture.'` CHARACTER SET utf8mb4');$created=true;$server->select_db($fixture);
    sql4($server,file_get_contents(__DIR__.'/fixtures/po_sync_phase1_schema.sql'));
    sql4($server,file_get_contents(__DIR__.'/../db/migrations/20261229_po_sync_phase1.sql'));
    sql4($server,file_get_contents(__DIR__.'/../db/migrations/20261229_po_sync_phase2.sql'));
    $settings['database']=$fixture;$settings['db_debug']=false;$settings['pconnect']=false;$settings['save_queries']=false;
    $phase4Container=new stdClass();$phase4Container->db=DB($settings,true);$phase4Container->config=new Phase4Config();$database=$phase4Container->db;
    $phase4Container->config->values=['po_sync_enabled'=>true,'po_sync_min_source_id'=>'100','po_source_system'=>'fixture',
        'po_source_url'=>'http://fixture/get_data_pre_po_erp','po_event_api_url'=>'http://localhost/api/v1/po-change-queue','po_api_key'=>'fixture-key',
        'po_api_timeout'=>5,'po_event_batch_size'=>10];
    $database->insert('tbpo_po',seed4($database,'tbpo_po',['kd_po'=>'LEGACY','no_po'=>'OLD','status'=>'DONE','source_system'=>'fixture','source_po_id'=>'5']));
    $legacy=json_encode($database->get_where('tbpo_po',['kd_po'=>'LEGACY'])->row_array());
    $migration=file_get_contents(__DIR__.'/../db/migrations/20261229_po_sync_phase4.sql');
    sql4($server,$migration);sql4($server,$migration);
    check4($database->count_all('tbpo_sync_inbox')===0&&$database->count_all('tbpo_sync_event_state')===0,'Migrasi berulang tidak mengisi inbox atau versi legacy');
    check4(json_encode($database->get_where('tbpo_po',['kd_po'=>'LEGACY'])->row_array())===$legacy,'Migrasi mempertahankan PO legacy byte-for-byte');

    $database->insert('tbpo_suplier',seed4($database,'tbpo_suplier',['id'=>37,'id_suplier'=>777,'kd_suplier'=>'ERP001','nama_suplier'=>'Fixture supplier']));
    $database->insert('tbpo_barang',seed4($database,'tbpo_barang',['kode_barang'=>'P001','satuan'=>'pcs','nama_barang'=>'Fixture barang']));
    $database->insert('tbpo_sync_supplier_map',['source_system'=>'fixture','source_supplier_id'=>'501','source_supplier_code'=>'SRC001','local_supplier_id'=>37,'is_active'=>1,'created_by'=>'test','created_at'=>'2026-12-30 00:00:00']);
    $database->insert('tbpo_supplier_code_resolution',['kd_suplier'=>'ERP001','supplier_id'=>37]);
    $header=seed4($database,'tbpo_po',['id_po'=>101,'kd_po'=>'EVT101','no_po'=>'PO101','status'=>'DONE','acc_with'=>'DIRECTOR','tax'=>0,
        'id_suplier'=>501,'kd_suplier'=>'SRC001','tgl_transaksi'=>'2026-12-30']);
    $detail=seed4($database,'tbpo_detail_po',['id_det_po'=>1101,'kd_po'=>'EVT101','no_po'=>'PO101','kd_barang'=>'P001','kd_suplier'=>'SRC001',
        'satuan'=>'pcs','qty'=>2,'hrg_satuan'=>10,'hrg_total'=>20,'tgl_transaksi'=>'2026-12-30']);
    $document=['header'=>$header,'details'=>[$detail],'supplier'=>['id_suplier'=>501,'kd_suplier'=>'SRC001'],'supplier_candidates'=>[],
        'products'=>[],'discounts'=>[]];
    $first=event4(1,'PO_READY',$document,str_repeat('a',32));
    $consumer=new Phase4Consumer();$consumer->importer=new Phase4Importer();$consumer->events=[$first];$consumer->failAck=true;
    $result=$consumer->run();
    check4($result['applied']===1&&$result['ack_pending']===1&&$result['status']===false,'PO commit tersimpan walau ACK pertama gagal');
    check4($database->where('source_system','fixture')->where('source_po_id','101')->count_all_results('tbpo_po')===1
        &&(int)$database->get_where('tbpo_sync_event_state',['source_system'=>'fixture','source_po_id'=>101])->row()->applied_version===1,
        'PO dan applied version commit bersama tanpa duplikasi');
    check4($database->get_where('tbpo_sync_inbox',['event_id'=>str_repeat('a',32)])->row()->state==='APPLIED_PENDING_ACK','Inbox menandai commit yang menunggu ACK');
    $consumer=new Phase4Consumer();$consumer->importer=new Phase4Importer();$consumer->events=[$first];
    $result=$consumer->run();
    check4($result['duplicates']===1&&$result['acked']===1&&$database->where('source_system','fixture')->where('source_po_id','101')->count_all_results('tbpo_po')===1,
        'Redelivery hanya mengulang ACK tanpa mengulang insert PO');

    $changed=$document;$changed['details'][0]['qty']=3;$changed['details'][0]['hrg_total']=30;
    $consumer=new Phase4Consumer();$consumer->importer=new Phase4Importer();$consumer->events=[event4(2,'PO_CHANGED',$changed)];
    $result=$consumer->run();
    check4($result['applied']===1&&$result['acked']===1&&(int)$database->get_where('tbpo_sync_event_state',['source_system'=>'fixture','source_po_id'=>101])->row()->applied_version===2,
        'PO_CHANGED memakai importer existing dan memajukan versi setelah commit');
    check4((float)$database->get_where('tbpo_detail_po',['source_system'=>'fixture','source_detail_id'=>'1101'])->row()->qty===3.0,'Snapshot versi baru memperbarui detail PO kelolaan');

    $deleted=$changed;$deleted['source_deleted']=true;$deleted['header']['status']='DELETED';
    $consumer=new Phase4Consumer();$consumer->importer=new Phase4Importer();$consumer->events=[event4(3,'PO_DELETED',$deleted)];
    $result=$consumer->run();
    check4($result['applied']===1&&$database->get_where('tbpo_po',['source_system'=>'fixture','source_po_id'=>'101'])->row()->status==='DELETED',
        'PO_DELETED menjadi tombstone ERP tanpa menghapus header');

    $revoke=$changed;$revoke['header']['status']='CANCEL';
    $consumer=new Phase4Consumer();$consumer->importer=new Phase4Importer();$consumer->events=[event4(4,'PO_REVOKED',$revoke)];
    $result=$consumer->run();
    check4($result['applied']===1&&$database->get_where('tbpo_po',['source_system'=>'fixture','source_po_id'=>'101'])->row()->status==='CANCEL',
        'PO_REVOKED memperbarui status PO kelolaan dengan importer existing');

    $database->insert('tb_lpb',seed4($database,'tb_lpb',['kd_po'=>'EVT101']));
    $receivedChange=$changed;$receivedChange['details'][0]['qty']=4;$receivedChange['details'][0]['hrg_total']=40;
    $blocked=event4(5,'PO_CHANGED',$receivedChange);
    $consumer=new Phase4Consumer();$consumer->importer=new Phase4Importer();$consumer->events=[$blocked];
    $result=$consumer->run();
    check4($result['blocked']===1&&end($consumer->calls)[1]['reason']==='CONFLICT'
        &&(int)$database->get_where('tbpo_sync_event_state',['source_system'=>'fixture','source_po_id'=>101])->row()->applied_version===4,
        'Perubahan yang bentrok dengan penerimaan diblokir dan tidak memajukan versi');
    check4((float)$database->get_where('tbpo_detail_po',['source_system'=>'fixture','source_detail_id'=>'1101'])->row()->qty===3.0,
        'Konflik penerimaan mempertahankan detail ERP yang sudah digunakan');

    $consumer=new Phase4Consumer();$consumer->importer=new Phase4Importer();$consumer->events=[event4(6,'PO_CHANGED',$changed)];
    $result=$consumer->run();
    check4($result['failed']===1&&end($consumer->calls)[0]==='nack'&&end($consumer->calls)[1]['reason']==='TRANSIENT'
        &&(int)$database->get_where('tbpo_sync_event_state',['source_system'=>'fixture','source_po_id'=>101])->row()->applied_version===4,
        'Gap versi di-NACK transient tanpa menurunkan atau melompati applied version');

    $bad=event4(5,'PO_CHANGED',$changed);$bad['document']['header']['id_po']=999;
    $consumer=new Phase4Consumer();$consumer->importer=new Phase4Importer();$consumer->events=[$bad];
    $result=$consumer->run();
    check4($result['failed']===1&&end($consumer->calls)[1]['reason']==='INVALID_PAYLOAD','Identitas payload tidak cocok ditahan sebagai invalid payload');
    check4($database->count_all('tbpo_sync_event_state')===1&&$database->count_all('tbpo_sync_inbox')===5,'Inbox/event state hanya mencatat versi yang diterima atau diblokir');

    $phase4Container->config->values['po_sync_mode']='events';
    $phase4Container->config->values['po_event_api_url']='http://localhost/api/v1/po-change-queue';
    $phase4Container->config->values['po_api_key']='fixture-key';
    $job=new Phase4Job();$job->eventBackend=new Phase4JobBackend();$job->scanBackend=new Phase4JobBackend();
    $result=$job->tick('scheduler/event',true);
    check4($result['job_state']==='IDLE'&&$job->eventBackend->calls===1&&$job->scanBackend->calls===0,
        'Mode events memakai job lock dan heartbeat yang sama tanpa menjalankan scan');
    $phase4Container->config->values['po_sync_mode']='scan';
    $result=$job->tick('scheduler/scan',true);
    check4($result['job_state']==='IDLE'&&$job->scanBackend->calls===1,'Mode scan tetap memilih importer tahap 1 secara eksplisit');
    echo 'SELESAI: '.$checks.' pemeriksaan tahap 4; database aplikasi tidak ditulis.'.PHP_EOL;
} finally {
    if(isset($database))$database->close();
    if($created&&preg_match('/^karisma_po_phase4_test_[0-9]+_[a-f0-9]{8}$/D',$fixture))$server->query('DROP DATABASE `'.$fixture.'`');
}
