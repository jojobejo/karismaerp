<?php
if(PHP_SAPI!=='cli') exit;
define('BASEPATH',str_replace('\\','/',dirname(__DIR__)).'/system/');
define('APPPATH',str_replace('\\','/',dirname(__DIR__)).'/application/');
define('ENVIRONMENT','development');
function log_message($level,$message){}
function show_error($message){throw new RuntimeException($message);}
function is_php($version){return version_compare(PHP_VERSION,$version,'>=');}
class CI_Model {public $db; public function __construct(){}}
require APPPATH.'config/database.php';
require BASEPATH.'database/DB.php';
$config=$db['default']; $config['db_debug']=false;
$connection=DB($config,true);
require APPPATH.'models/Api/M_PoSync.php';
$model=new M_PoSync(); $model->db=$connection;
$reflection=new ReflectionClass($model);
foreach(['runId'=>(int)$connection->query('SELECT MAX(id) n FROM tbpo_sync_runs')->row_array()['n'],'actor'=>'validasi-supplier-rollback','statistics'=>['detail_count'=>0]] as $name=>$value){$property=$reflection->getProperty($name);$property->setAccessible(true);$property->setValue($model,$value);}
$method=$reflection->getMethod('syncDocument');$method->setAccessible(true);
$records=$connection->query("SELECT r.* FROM tbpo_sync_records r WHERE r.entity='po' AND r.kd_po IN ('NKPO060225SUBUR010002','NKPO041125CHAMP010001') UNION ALL SELECT r.* FROM tbpo_sync_records r WHERE r.entity='po' AND r.id=(SELECT MIN(id) FROM tbpo_sync_records WHERE entity='po')")->result_array();
$connection->trans_begin();
try {
 foreach($records as $record){$property=$reflection->getProperty('source');$property->setAccessible(true);$property->setValue($model,$record['source_system']);$document=json_decode($record['payload'],true);$document['_validation']='paksa jalur pemetaan tanpa melewati lewat cache';$result=$method->invoke($model,$document);echo $record['kd_po'].': '.$result.PHP_EOL;}
 $state=$connection->query("SELECT COUNT(*) total,SUM(kd_suplier LIKE 'KIU-%') legacy FROM tbpo_suplier")->row_array();
 if((int)$state['total']!==313 || (int)$state['legacy']!==0) throw new RuntimeException('Master berubah setelah sinkronisasi.');
 foreach($connection->query("SELECT kd_po,kd_suplier,id_suplier FROM tbpo_po WHERE kd_po IN ('NKPO060225SUBUR010002','NKPO041125CHAMP010001')")->result_array() as $row){if((int)$row['id_suplier']!==($row['kd_suplier']==='SUBUR01'?408:426))throw new RuntimeException('Pemetaan pilihan pengguna berubah.');}
 echo 'LULUS: master tetap 313 dan pemetaan kedua PO tetap benar. Seluruh perubahan pengujian dibatalkan.'.PHP_EOL;
}finally{$connection->trans_rollback();}
