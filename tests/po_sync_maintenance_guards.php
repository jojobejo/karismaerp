<?php
// Fixture terisolasi; tidak memuat bootstrap atau database aplikasi.
define('BASEPATH',__DIR__); define('APPPATH',dirname(__DIR__).'/application/');
class CI_Model { public $db; public $config; public $load; public $M_PoSync; }
require APPPATH.'models/Api/M_PoSyncMaintenance.php';
class MaintenanceRows { private $rows; public function __construct($rows){$this->rows=$rows;} public function result_array(){return $this->rows;} }
class MaintenanceDb {
    public $database='fixture'; public $db_debug=true; public $writes=[]; public $tables=[]; private $filters=[];
    public function query($sql,$args){return new MaintenanceRows(strpos($sql,'ENGINE')!==false?[['ENGINE'=>'InnoDB']]:[['acquired'=>1]]);}
    public function order_by($x){return $this;}
    public function where($k,$v){$this->filters[$k]=$v;return $this;}
    public function get_where($table,$where){return new MaintenanceRows(array_values(array_filter($this->tables[$table]??[],function($row)use($where){foreach($where as $k=>$v)if((string)($row[$k]??'')!==(string)$v)return false;return true;})));}
    public function count_all_results($table){$r=$this->get_where($table,$this->filters)->result_array();$this->filters=[];return count($r);}
    public function insert($t,$data){$this->writes[]=[$t,$data];return true;}
    public function update($t,$data,$where){$this->writes[]=[$t,$data,$where];return true;}
    public function trans_begin(){} public function trans_commit(){return true;} public function trans_rollback(){} public function trans_status(){return true;}
}
class MaintenanceConfig { public $values=['po_source_system'=>'fixture','po_sync_min_source_id'=>1,'po_source_url'=>'https://example.org/get_data_pre_po_erp']; public function load($x){} public function item($k){return $this->values[$k]??null;} }
class MaintenanceLoad {public function model($x){} }
class MaintenanceSource { public $docs=[]; public function inspectSourceDocuments(){return $this->docs;} }
function fixture(){
    $m=new M_PoSyncMaintenance; $m->db=new MaintenanceDb; $m->config=new MaintenanceConfig; $m->load=new MaintenanceLoad; $m->M_PoSync=new MaintenanceSource;
    $m->M_PoSync->docs=[['header'=>['id_po'=>55,'kd_po'=>'PO55','status'=>'PO REVISI'],'supplier'=>['id_suplier'=>267,'kd_suplier'=>'ALFAB01']]];
    $m->db->tables=['tbpo_suplier'=>[['id'=>24,'id_suplier'=>470,'kd_suplier'=>'ALFAB01']],
        'tbpo_sync_managed_po'=>[['source_system'=>'fixture','source_po_id'=>'55','kd_po'=>'PO55','scope_signature'=>str_repeat('a',64),'created_at'=>'2026-12-30']],
        'tbpo_po'=>[['source_system'=>'fixture','source_po_id'=>'55','kd_po'=>'PO55','id_po'=>900]],
        'tbpo_sync_records'=>[['source_system'=>'fixture','source_id'=>'55','entity'=>'po','kd_po'=>'PO55','local_table'=>'tbpo_po','local_id'=>900]]];
    return $m;
}
function check($ok,$message){if(!$ok)throw new RuntimeException($message);}
function rejected($m,$plan,$text){try{$m->execute($plan);throw new LogicException('Seharusnya ditolak');}catch(RuntimeException $e){check(strpos($e->getMessage(),$text)!==false,$e->getMessage());}check(!$m->db->writes,'Penolakan harus tanpa penulisan');}
$plan=['source_system'=>'fixture','reason'=>'Pemeriksaan identitas fixture','mappings'=>[['source_supplier_id'=>'267','source_supplier_code'=>'ALFAB01','local_supplier_id'=>24,'expected_local_transaction_id'=>470,'expected_local_code'=>'ALFAB01']], 'scopes'=>[['source_po_id'=>'55','kd_po'=>'PO55','expected_old_signature'=>str_repeat('a',64)]]];
$m=fixture();$preview=$m->execute($plan);check(!$m->db->writes,'Preview tidak boleh menulis');
check(count($preview['report']['changes'])===2,'Mapping dan cakupan wajib terlihat');
check(count($preview['report']['issues_before'])===2,'Mapping hilang dan scope berubah wajib dilaporkan');
$result=$m->execute($plan,$preview['approval_digest'],'operator');check($result['applied']&&count($m->db->writes)===5,'Dua metadata, satu resolusi dan dua audit');
foreach($m->db->writes as $write)check(in_array($write[0],['tbpo_sync_supplier_map','tbpo_supplier_code_resolution','tbpo_sync_managed_po','tbpo_sync_maintenance_audit'],true),'Tidak boleh menulis PO operasional');
$m=fixture();$m->db->tables['tb_lpb']=[['kd_po'=>'PO55']];rejected($m,$plan,'penerimaan');
$m=fixture();$m->db->tables['tbpo_sync_managed_po'][0]['kd_po']='OTHER';rejected($m,$plan,'Identitas PO berbeda');
$m=fixture();$m->db->tables['tbpo_supplier_code_resolution']=[['kd_suplier'=>'ALFAB01','supplier_id'=>99]];rejected($m,$plan,'supplier lain');
$m=fixture();$m->db->tables['tbpo_suplier'][]=['id'=>99,'id_suplier'=>470,'kd_suplier'=>'OTHER'];rejected($m,$plan,'ambigu');
$m=fixture();$preview=$m->execute($plan);$m->M_PoSync->docs[0]['header']['status']='DONE';
try{$m->execute($plan,$preview['approval_digest'],'operator');throw new LogicException('Preview berubah wajib ditolak');}catch(RuntimeException $e){check(strpos($e->getMessage(),'kedaluwarsa')!==false,$e->getMessage());}
check(!$m->db->writes,'Preview berubah tidak boleh menulis');
echo "PASS: preview, mapping, scope, audit, penerimaan, identitas, duplikasi, resolusi, snapshot berubah.\n";

// Resolusi bentrok hanya boleh diganti lewat pilihan eksplisit dan preview terkini.
$replacement=$plan;$replacement['mappings'][0]['replace_resolution']=true;
$m=fixture();$m->db->tables['tbpo_supplier_code_resolution']=[['kd_suplier'=>'ALFAB01','supplier_id'=>99]];
$m->db->tables['tbpo_sync_supplier_map']=[['source_system'=>'other','source_supplier_id'=>8,'local_supplier_id'=>99,'is_active'=>1]];
$preview=$m->execute($replacement);
$resolution=$preview['report']['changes'][0];
check($resolution['kind']==='resolution'&&$resolution['before']['supplier_id']===99&&$resolution['after']['supplier_id']===24,'Preview harus menampilkan resolusi lama dan baru');
check(count($resolution['affected_mappings'])===1&&!$m->db->writes,'Dampak lintas namespace terlihat tanpa penulisan');
$result=$m->execute($replacement,$preview['approval_digest'],'admin');
check($result['applied'],'Perubahan resolusi eksplisit harus berhasil');
$updates=array_values(array_filter($m->db->writes,function($w){return $w[0]==='tbpo_supplier_code_resolution';}));
check(count($updates)===1&&$updates[0][1]['supplier_id']===24&&$updates[0][2]['kd_suplier']==='ALFAB01','Resolusi lama harus diupdate tepat satu kali');
$audits=array_values(array_filter($m->db->writes,function($w){return $w[0]==='tbpo_sync_maintenance_audit'&&$w[1]['action']==='resolution';}));
check(count($audits)===1&&json_decode($audits[0][1]['before_data'],true)['supplier_id']===99,'Audit resolusi wajib menyimpan nilai sebelumnya');
$m=fixture();$m->db->tables['tbpo_supplier_code_resolution']=[['kd_suplier'=>'ALFAB01','supplier_id'=>99]];
$preview=$m->execute($replacement);$m->db->tables['tbpo_supplier_code_resolution'][0]['supplier_id']=98;
try{$m->execute($replacement,$preview['approval_digest'],'admin');throw new LogicException('Resolusi berubah harus ditolak');}catch(RuntimeException $e){check(strpos($e->getMessage(),'kedaluwarsa')!==false,$e->getMessage());}
check(!$m->db->writes,'Resolusi berubah setelah preview tidak boleh ditulis');
echo "PASS: persetujuan eksplisit resolusi, dampak mapping, audit sebelum/sesudah, dan preview kedaluwarsa.\n";
