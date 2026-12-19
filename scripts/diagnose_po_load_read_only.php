<?php
// Pemeriksaan hanya membaca database dan API; akses web ditolak.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('BASEPATH', __DIR__.'/../system/');
define('APPPATH', __DIR__.'/../application/');
define('ENVIRONMENT','production');
require APPPATH.'config/database.php';
require APPPATH.'config/po_integration.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$c=$db['default'];
$d=new mysqli($c['hostname'],$c['username'],$c['password'],$c['database']);
$d->query('SET TRANSACTION READ ONLY');
$d->begin_transaction();
foreach ([
'status_po'=>"SELECT status, COUNT(*) total FROM tbpo_po GROUP BY status",
'contoh_po'=>"SELECT kd_po,no_po,status,source_system,source_po_id FROM tbpo_po WHERE kd_po IN ('KPOREV2509260002','KPOREV2509260001','NKPO240926KENSO010005')",
'run_terakhir'=>"SELECT id,status,started_at,finished_at,message FROM tbpo_sync_runs ORDER BY id DESC LIMIT 3",
'audit'=>"SELECT state,COUNT(*) total FROM tbpo_sync_records GROUP BY state"
] as $label=>$sql) {
try { echo $label.': '.json_encode($d->query($sql)->fetch_all(MYSQLI_ASSOC),JSON_UNESCAPED_UNICODE).PHP_EOL; }
catch(Throwable $e) { echo $label.': GAGAL '. $e->getMessage().PHP_EOL; }
}
$d->rollback();
foreach ([
'lokal'=>$config['po_source_url'],
'hosting'=>'https://kiupodev.karismaerp.com/get_data_pre_po_erp'
] as $label=>$url) {
$ch=curl_init($url.'?format=sync&cursor=4189&limit=10');
curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>30,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_HTTPHEADER=>['Accept: application/json','X-Integration-Token: '.$config['po_sync_token']]]);
$body=curl_exec($ch);$http=curl_getinfo($ch,CURLINFO_HTTP_CODE);$err=curl_error($ch);curl_close($ch);
$p=json_decode((string)$body,true);
echo 'api_'.$label.': '.json_encode(['http'=>$http,'error'=>$err,'json'=>is_array($p),'status'=>$p['status']??null,'version'=>$p['version']??null,'source_system'=>$p['source_system']??null,'rows'=>isset($p['data'])&&is_array($p['data'])?count($p['data']):null,'upper_id'=>$p['upper_id']??null],JSON_UNESCAPED_UNICODE).PHP_EOL;
foreach (($p['data']??[]) as $document) {
    $header=$document['header']??[];
    if (in_array($header['kd_po']??'', ['KPOREV2509260002','KPOREV2509260001','NKPO240926KENSO010005'],true)) {
        echo 'contoh_api_'.$label.': '.json_encode(['kd_po'=>$header['kd_po'],'no_po'=>$header['no_po']??null,'status'=>$header['status']??null,'details'=>count($document['details']??[])],JSON_UNESCAPED_UNICODE).PHP_EOL;
    }
}
}

