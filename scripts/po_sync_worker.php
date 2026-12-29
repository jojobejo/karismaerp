<?php
// Pemeriksaan konfigurasi dilakukan sebelum bootstrap agar scheduler nonaktif tidak membuka database.
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
date_default_timezone_set('Asia/Jakarta');
$workerRoot=dirname(__DIR__).DIRECTORY_SEPARATOR;
define('BASEPATH',$workerRoot.'system/');
define('APPPATH',$workerRoot.'application/');
define('ENVIRONMENT',getenv('CI_ENV') ?: 'production');
$config=[];
require APPPATH.'config/po_integration.php';
if (is_file(APPPATH.'config/'.ENVIRONMENT.'/po_integration.php')) require APPPATH.'config/'.ENVIRONMENT.'/po_integration.php';
$workerStatus=($argv[1]??'')==='status';
$workerPreflight=($argv[1]??'')==='preflight';
if (!in_array($argv[1]??'run',['run','status','preflight','resume'],true)
    || (isset($argv[2]) && (!$workerPreflight || $argv[2]!=='remote')) || isset($argv[3])) {
    fwrite(STDERR,"Gunakan: php scripts/po_sync_worker.php [run|status|preflight [remote]|resume]\n"); exit(64);
}
if (!$workerPreflight && $config['po_sync_enabled']!==true) {
    echo json_encode(['status'=>true,'job_state'=>'DISABLED','skipped_tick'=>true,'checked_at'=>gmdate('c'),
        'message'=>'Sinkronisasi backend dinonaktifkan; database tidak dibuka.'],JSON_UNESCAPED_UNICODE).PHP_EOL;
    exit(0);
}
require_once APPPATH.'libraries/Po_sync_policy.php';
try {
    if (!$workerPreflight) {
        new Po_sync_policy($config['po_source_system'],$config['po_sync_min_source_id']);
        $workerMode=strtolower(trim((string)($config['po_sync_mode']??'scan')));
        if (!in_array($workerMode,['scan','events'],true)) throw new RuntimeException('Mode sinkronisasi tidak valid.');
        if ($workerMode==='scan') Po_sync_policy::requestUrl($config['po_source_url'],['format'=>'sync']);
        else {
            $eventParts=parse_url((string)($config['po_event_api_url']??''));
            $eventPath=rtrim($eventParts['path']??'','/');
            $eventLocal=in_array(strtolower($eventParts['host']??''),['localhost','127.0.0.1','::1'],true);
            if (!$eventParts || !isset($eventParts['scheme'],$eventParts['host']) || !in_array($eventParts['scheme'],['http','https'],true)
                || ($eventParts['scheme']==='http'&&!$eventLocal) || isset($eventParts['user']) || isset($eventParts['pass'])
                || isset($eventParts['query']) || isset($eventParts['fragment']) || !preg_match('~/api/v1/po-change-queue$~',$eventPath)
                || trim((string)($config['po_api_key']??''))==='') throw new RuntimeException('URL atau API key antrean event belum valid.');
        }
    }
    $workerDatabaseFile=APPPATH.'config/'.ENVIRONMENT.'/database.php';
    require is_file($workerDatabaseFile)?$workerDatabaseFile:APPPATH.'config/database.php';
    $workerSettings=$db['default'];
    mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
    $workerConnection=new mysqli($workerSettings['hostname'],$workerSettings['username'],$workerSettings['password'],$workerSettings['database'],
        (int)($workerSettings['port']??3306),$workerSettings['socket']??null);
    $workerConnection->close();
} catch (Throwable $error) {
    echo json_encode(['status'=>false,'job_state'=>'UNCONFIGURED','error_code'=>'PREFLIGHT_FAILED','checked_at'=>gmdate('c'),
        'message'=>'Periksa konfigurasi sumber, cakupan dan database runtime.'],JSON_UNESCAPED_UNICODE).PHP_EOL;
    exit(78);
}
// index.php mendefinisikan BASEPATH/APPPATH sendiri; bootstrap dijalankan dalam proses PHP terpisah.
$workerRoute=$workerPreflight?'po-sync/preflight':($workerStatus?'po-sync/status':'po-sync/run');
if (($argv[1]??'')==='resume') $workerRoute='po-sync/resume';
$workerCommand=escapeshellarg(PHP_BINARY).' '.escapeshellarg($workerRoot.'index.php').' '.escapeshellarg($workerRoute);
if ($workerPreflight && ($argv[2]??'')==='remote') $workerCommand.=' remote';
$workerProcess=proc_open($workerCommand,[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$workerPipes,$workerRoot);
if (!is_resource($workerProcess)) exit(1);
fclose($workerPipes[0]);
exit(proc_close($workerProcess));
