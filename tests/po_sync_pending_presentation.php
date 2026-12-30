<?php
// Pemeriksaan presentasi terisolasi tanpa database dan browser production.
define('BASEPATH',__DIR__);
class CI_Model {public $db;public $config;}
require dirname(__DIR__).'/application/models/Api/M_PoSyncPending.php';
class PendingRows {private $rows;public function __construct($rows){$this->rows=$rows;}public function result_array(){return $this->rows;}public function row_array(){return $this->rows[0]??null;}}
class PendingDb {
 public $rows=[];
 public function table_exists($t){return true;}
 public function query($sql,$args){if(strpos($sql,'GROUP BY')===false||$args[0]!=='fixture')throw new RuntimeException('Query wajib membatasi namespace dan mengambil status terakhir');return new PendingRows($this->rows);}
 public function get_where($table,$where){return new PendingRows([['payload'=>json_encode(['header'=>['id_po'=>3,'kd_po'=>'PO3']])]]);}
}
class PendingConfig {public function load($x){}public function item($x){return 'fixture';}}
$m=new M_PoSyncPending;$m->db=new PendingDb;$m->config=new PendingConfig;
foreach (['Mapping eksplisit supplier belum tersedia','PO_SCOPE_CHANGED: cakupan berubah','Gangguan teknis'] as $i=>$reason) {
 $m->db->rows[]=['kd_po'=>'PO'.($i+1),'action'=>'BLOCKED','changed_fields'=>json_encode(['error'=>$reason]),'after_data'=>json_encode(['header'=>['id_po'=>$i+1,'kd_po'=>'PO'.($i+1)]])];
}
$rows=$m->pending();if(count($rows)!==3||$rows[0]['label']!=='Perlu mapping'||$rows[1]['label']!=='Perlu perbaikan')throw new RuntimeException('Semua jenis blocker harus tersaji dengan label sesuai.');
function html_escape($x){return htmlspecialchars((string)$x,ENT_QUOTES,'UTF-8');}
function base_url($x){return '/'.$x;}
class PendingView {public $load;public $security;public function __construct(){$this->load=$this;$this->security=$this;}public function view($name){}public function get_csrf_token_name(){return 'csrf_fixture';}public function get_csrf_hash(){return 'fixture';}public function render($isAdmin){$issue=['label'=>'Perlu mapping','reason'=>'KENDALA_RAHASIA_ADMIN','document'=>['details'=>[]]];$header=['kd_po'=>'<script>','id_po'=>1];$supplier=[];$suppliers=[];$managed=null;$preview=null;$notice='';$error='';$nonce='fixture';$code='PO1';ob_start();include dirname(__DIR__).'/application/views/content/logistik/ics/po_sync_pending_detail.php';return ob_get_clean();}}
$html=(new PendingView)->render(false);
if(strpos($html,'KENDALA_RAHASIA_ADMIN')!==false||strpos($html,'repair_mapping')!==false||strpos($html,'repair_resolution')!==false||strpos($html,'<script>')!==false||strpos($html,'&lt;script&gt;')===false)throw new RuntimeException('Detail nonadmin wajib tanpa kendali perbaikan dan aman dari HTML sumber.');
$admin=(new PendingView)->render(true);
if(strpos($admin,'KENDALA_RAHASIA_ADMIN')===false||strpos($admin,'name="repair_mapping"')===false||strpos($admin,'name="repair_nonce"')===false)throw new RuntimeException('Form admin dan token wajib tetap tersedia.');
echo "PASS: seluruh blocker tersaji, namespace dibatasi, label jelas, nonadmin tanpa kendali perbaikan, escaping HTML.\n";

if(strpos($admin,'name="repair_resolution"')===false||strpos($admin,'id="repair-resolution-current"')===false)throw new RuntimeException('Admin harus dapat melihat dan memilih perubahan resolusi.');
