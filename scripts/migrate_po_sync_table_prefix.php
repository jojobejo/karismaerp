<?php
// Ganti nama tabel secara atomik tanpa mengubah isi, ID, atau indeks audit.
if (PHP_SAPI !== 'cli') exit('Hanya CLI');
define('BASEPATH', __DIR__ . '/../system/');
define('ENVIRONMENT', 'production');
require __DIR__ . '/../application/config/database.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$connection=$db['default'];
$database=new mysqli($connection['hostname'],$connection['username'],$connection['password'],$connection['database']);
$apply=in_array('--apply',$argv,true);
$mapping=['tb_po_sync_runs'=>'tbpo_sync_runs','tb_po_sync_records'=>'tbpo_sync_records','tb_po_sync_changes'=>'tbpo_sync_changes'];
$lockName='ics_po_sync_'.sha1($connection['database']);
$lock=$database->prepare('SELECT GET_LOCK(?,30) acquired');$lock->bind_param('s',$lockName);$lock->execute();
if (!$lock->get_result()->fetch_assoc()['acquired']) throw new RuntimeException('Sinkronisasi/penerimaan masih berjalan. Ulangi migrasi setelah selesai.');
try {
    $exists=function($table)use($database,$connection){
        $query=$database->prepare('SELECT COUNT(*) n FROM information_schema.TABLES WHERE TABLE_SCHEMA=? AND TABLE_NAME=?');
        $query->bind_param('ss',$connection['database'],$table);$query->execute();return (int)$query->get_result()->fetch_assoc()['n']>0;
    };
    $snapshot=function($table)use($database){
        $result=$database->query("SELECT COUNT(*) records, COALESCE(MAX(id),0) max_id FROM `$table`")->fetch_assoc();
        $checksum=$database->query("CHECKSUM TABLE `$table`")->fetch_assoc();
        if ($checksum['Checksum']===null) throw new RuntimeException('Checksum tabel tidak tersedia: '.$table);
        $result['checksum']=(string)$checksum['Checksum'];return $result;
    };
    $oldCount=0;$newCount=0;
    foreach($mapping as $old=>$new){
        $oldExists=$exists($old);$newExists=$exists($new);
        if($oldExists && $newExists)throw new RuntimeException('Tabel lama dan baru sama-sama tersedia: '.$old.' / '.$new.'. Migrasi dihentikan agar data tidak tertimpa.');
        if(!$oldExists && !$newExists)throw new RuntimeException('Tabel sinkronisasi tidak ditemukan: '.$old.' / '.$new);
        $oldCount+=(int)$oldExists;$newCount+=(int)$newExists;
    }
    if($newCount===count($mapping)){echo 'SELESAI: seluruh tabel sudah memakai prefix tbpo_.'.PHP_EOL;exit(0);}
    if($oldCount!==count($mapping))throw new RuntimeException('Kondisi nama tabel tidak seragam; periksa migrasi manual sebelumnya.');
    $before=[];foreach($mapping as $old=>$new)$before[$new]=$snapshot($old);
    $sql=trim(file_get_contents(__DIR__.'/../db/migrations/20261219_po_sync_table_prefix.sql'));
    if(!$apply){echo "RENCANA:\n".$sql.PHP_EOL.json_encode($before,JSON_PRETTY_PRINT).PHP_EOL;exit(0);}
    $directory=__DIR__.'/../backups/po_sync_prefix_'.date('Ymd_His');
    if(!mkdir($directory,0700,true))throw new RuntimeException('Folder backup tidak dapat dibuat.');
    $dumpBinary=getenv('MYSQLDUMP_BINARY') ?: (PHP_OS_FAMILY === 'Windows' ? 'C:/xampp/mysql/bin/mysqldump.exe' : 'mysqldump');
    $args=[$dumpBinary,'--host='.$connection['hostname'],'--user='.$connection['username'],
        '--single-transaction','--result-file='.$directory.'/before.sql',$connection['database']];
    $args=array_merge($args,array_keys($mapping));
    $environment=getenv();$environment['MYSQL_PWD']=$connection['password'];
    $process=proc_open($args,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,null,$environment);
    if(!is_resource($process))throw new RuntimeException('Backup tidak dapat dijalankan.');
    fclose($pipes[0]);stream_get_contents($pipes[1]);$error=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
    if(proc_close($process)!==0)throw new RuntimeException('Backup gagal: '.$error);
    file_put_contents($directory.'/before.json',json_encode($before,JSON_PRETTY_PRINT));
    file_put_contents($directory.'/migration.sql',$sql.PHP_EOL);
    $database->query($sql);
    $after=[];
    foreach($mapping as $old=>$new){
        $after[$new]=$snapshot($new);
        if($before[$new]!==$after[$new])throw new RuntimeException('Verifikasi isi gagal pada '.$new.'; periksa backup sebelum melanjutkan.');
    }
    file_put_contents($directory.'/after.json',json_encode($after,JSON_PRETTY_PRINT));
    echo 'LULUS: isi, jumlah record, ID maksimum, dan checksum ketiga tabel tetap sama.'.PHP_EOL;
    echo 'Backup: '.realpath($directory).PHP_EOL;
    echo json_encode($after,JSON_PRETTY_PRINT).PHP_EOL;
} finally {
    $release=$database->prepare('SELECT RELEASE_LOCK(?)');$release->bind_param('s',$lockName);$release->execute();
}
