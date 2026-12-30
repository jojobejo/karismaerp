<?php
// Fixture mandiri: tidak menjalankan importer atau database production.
define('BASEPATH',__DIR__);
class CI_Controller {public $load,$permission,$input,$output,$session,$security,$M_PoSync,$M_PoSyncPending;}
require dirname(__DIR__).'/application/controllers/api/C_PoSync.php';
function log_message($level,$text){}
function checkRefresh($ok,$message){if(!$ok)throw new RuntimeException($message);}
class RefreshLoad {public function library($name){}public function model($name){}}
class RefreshPermission {public $allowed=true;public function guard_menu($menu,$action){checkRefresh($menu==='data_po'&&$action==='view','Refresh pengguna harus memerlukan akses Data PO');return $this->allowed;}}
class RefreshInput {public $verb='POST';public function method(){return $this->verb;}}
class RefreshOutput {public $code,$body;public function set_status_header($code){$this->code=$code;return $this;}public function set_content_type($type){return $this;}public function set_output($body){$this->body=json_decode($body,true);return $this;}}
class RefreshSession {public function userdata($key){return 'admlpb';}}
class RefreshSecurity {public function get_csrf_token_name(){return 'csrf';}public function get_csrf_hash(){return 'new-token';}}
class RefreshImporter {public $calls=0,$error=false,$result=['status'=>true];public function run($auto,$actor){$this->calls++;checkRefresh($auto===false&&$actor==='admlpb','Refresh harus menjalankan importer manual dengan actor sesi');if($this->error)throw new RuntimeException('RAHASIA_TOKEN_DATABASE');return $this->result;}}
class RefreshPending {public $rows=[];public function pending(){return $this->rows;}}
function refreshFixture(){$c=new C_PoSync;$c->load=new RefreshLoad;$c->permission=new RefreshPermission;$c->input=new RefreshInput;$c->output=new RefreshOutput;$c->session=new RefreshSession;$c->security=new RefreshSecurity;$c->M_PoSync=new RefreshImporter;$c->M_PoSyncPending=new RefreshPending;return $c;}
$c=refreshFixture();$c->permission->allowed=false;$c->refresh_data();checkRefresh($c->M_PoSync->calls===0,'Akses ditolak tidak boleh menjalankan importer');
$c=refreshFixture();$c->input->verb='GET';$c->refresh_data();checkRefresh($c->output->code===405&&$c->M_PoSync->calls===0,'GET tidak boleh sinkronisasi');
foreach([['status'=>true],['status'=>true,'pending'=>true],['status'=>false,'message'=>'RAHASIA_TOKEN_DATABASE'],['status'=>true,'conflicts'=>1],['status'=>true,'source_missing'=>1]] as $i=>$result){$c=refreshFixture();$c->M_PoSync->result=$result;$c->refresh_data();checkRefresh($c->M_PoSync->calls===1,'Tombol harus menjalankan importer');checkRefresh($c->output->body['status']===($i<2),'Hasil harus mencerminkan kegagalan/konflik');checkRefresh(strpos(json_encode($c->output->body),'RAHASIA')===false,'Pesan teknis tidak boleh bocor');checkRefresh($c->output->body['csrf_hash']==='new-token','Token CSRF terbaru harus tersedia');}
$c=refreshFixture();$c->M_PoSyncPending->rows=[['reason'=>'RAHASIA']];$c->refresh_data();checkRefresh(!$c->output->body['status']&&strpos($c->output->body['message'],'hubungi admin')!==false,'Pending harus meminta bantuan admin');
$c=refreshFixture();$c->M_PoSync->error=true;$c->refresh_data();checkRefresh($c->output->code===500&&strpos(json_encode($c->output->body),'RAHASIA')===false,'Exception wajib menjadi catatan umum');
echo "PASS: izin Data PO, POST, importer nyata dipanggil, checkpoint, konflik, pending, CSRF, dan pesan kegagalan umum.\n";
