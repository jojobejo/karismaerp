<?php
// Migrasi terkendali: buat rencana terlebih dahulu, jalankan dengan argumen --apply.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
define('BASEPATH', true);
define('ENVIRONMENT', 'development');
require dirname(__DIR__) . '/application/config/database.php';
$config = $db['default'];
$connection = new mysqli($config['hostname'], $config['username'], $config['password'], $config['database']);
$connection->set_charset('utf8mb4');
$root = dirname(__DIR__);
$quote = function ($value) use ($connection) { return "'" . $connection->real_escape_string($value) . "'"; };
$rows = $connection->query("SELECT o.id old_id,o.id_suplier old_supplier_id,o.kd_suplier old_code,JSON_UNQUOTE(JSON_EXTRACT(r.payload,'$.kd_suplier')) source_code FROM tbpo_suplier o JOIN tbpo_sync_records r ON r.local_table='tbpo_suplier' AND r.local_id=o.id AND r.entity='supplier' WHERE o.id<=135 ORDER BY o.id")->fetch_all(MYSQLI_ASSOC);
if (count($rows)!==135) throw new RuntimeException('Harus ada tepat 135 pemetaan supplier lama; migrasi mungkin sudah dijalankan.');
$values=[];
$manifest=[];
foreach ($rows as $row) {
    $candidates=$connection->query('SELECT * FROM tbpo_suplier WHERE id>135 AND BINARY kd_suplier=BINARY '.$quote($row['source_code']))->fetch_all(MYSQLI_ASSOC);
    if ($row['old_code']==='KIU-U1370') $candidates=array_values(array_filter($candidates,function($s){return (int)$s['id_suplier']===408;}));
    if ($row['old_code']==='KIU-U2759') $candidates=array_values(array_filter($candidates,function($s){return (int)$s['id_suplier']===426;}));
    if (count($candidates)!==1) throw new RuntimeException('Pemetaan ambigu: '.$row['old_code']);
    $target=$candidates[0];
    $values[]='('.implode(',',[$row['old_id'],$row['old_supplier_id'],$quote($row['old_code']),$target['id'],$target['id_suplier'],$quote($target['kd_suplier'])]).')';
    $manifest[]=array_merge($row,['new_id'=>$target['id'],'new_supplier_id'=>$target['id_suplier'],'new_code'=>$target['kd_suplier'],'new_name'=>$target['nama_suplier']]);
}
$columns=$connection->query("SELECT TABLE_NAME,COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND COLUMN_NAME IN ('kd_suplier','kd_supplier','kode_suplier','id_suplier','id_supplier') AND TABLE_NAME NOT IN ('tbpo_suplier','tbpo_suplier_bck') AND TABLE_NAME IN (SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE') ORDER BY TABLE_NAME,COLUMN_NAME")->fetch_all(MYSQLI_ASSOC);
$tables=[];
$sql="-- Penggantian supplier berdasarkan SQL pengguna; pilihan SUBUR01 dan CHAMP01 telah dikonfirmasi.\nSET NAMES utf8mb4;\nCREATE TABLE IF NOT EXISTS tbpo_supplier_code_resolution (kd_suplier varchar(255) NOT NULL PRIMARY KEY, supplier_id int NOT NULL, KEY (supplier_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;\nCREATE OR REPLACE SQL SECURITY INVOKER VIEW vw_tbpo_supplier_by_code AS SELECT s.* FROM tbpo_suplier s JOIN tbpo_supplier_code_resolution r ON r.supplier_id=s.id AND r.kd_suplier=s.kd_suplier;\nCREATE TEMPORARY TABLE supplier_replacement_map (old_id int PRIMARY KEY,old_supplier_id int,old_code varchar(255),new_id int,new_supplier_id int,new_code varchar(255)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;\nINSERT INTO supplier_replacement_map VALUES\n".implode(",\n",$values).";\nCREATE TEMPORARY TABLE supplier_migration_guard (ok int CHECK(ok=1));\nSTART TRANSACTION;\nINSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=448,1,0) FROM tbpo_suplier;\n";
foreach ($columns as $column) {
    $table=$column['TABLE_NAME']; $field=$column['COLUMN_NAME'];
    $tables[$table][]=$field;
    $numeric=in_array($field,['id_suplier','id_supplier'],true);
    $old=$numeric?'old_supplier_id':'old_code'; $new=$numeric?'new_supplier_id':'new_code';
    $keepTime='';
    foreach ($connection->query("SHOW COLUMNS FROM `$table`")->fetch_all(MYSQLI_ASSOC) as $meta) {
        if (stripos($meta['Extra'],'on update')!==false) $keepTime.=',t.`'.$meta['Field'].'`=t.`'.$meta['Field'].'`';
    }
    $sql.="UPDATE `$table` t JOIN supplier_replacement_map m ON t.`$field`=m.$old SET t.`$field`=m.$new$keepTime;\n";
}
$tables['tbpo_sync_records']=['local_id'];
$sql.="UPDATE tbpo_sync_records r JOIN supplier_replacement_map m ON r.local_id=m.old_id SET r.local_id=m.new_id WHERE r.local_table='tbpo_suplier';\nDELETE s FROM tbpo_suplier s JOIN supplier_replacement_map m ON s.id=m.old_id;\nDELETE FROM tbpo_supplier_code_resolution;\nINSERT INTO tbpo_supplier_code_resolution SELECT kd_suplier, CASE WHEN kd_suplier='SUBUR01' THEN 408 WHEN kd_suplier='CHAMP01' THEN 426 ELSE MIN(id) END FROM tbpo_suplier WHERE TRIM(kd_suplier)<>'' GROUP BY kd_suplier;\nINSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=313 AND SUM(pengakuan_konsinyasi='SAAT_LPB')=313,1,0) FROM tbpo_suplier;\n";
foreach ($columns as $column) {
    $table=$column['TABLE_NAME']; $field=$column['COLUMN_NAME'];
    $old=in_array($field,['id_suplier','id_supplier'],true)?'old_supplier_id':'old_code';
    $sql.="INSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=0,1,0) FROM `$table` t JOIN supplier_replacement_map m ON t.`$field`=m.$old;\n";
}
$sql.="INSERT INTO supplier_migration_guard SELECT IF(COUNT(*)=0,1,0) FROM tbpo_po p LEFT JOIN tbpo_suplier s ON s.id_suplier=p.id_suplier AND s.kd_suplier=p.kd_suplier WHERE p.id_suplier>0 AND s.id IS NULL;\nCOMMIT;\n";
file_put_contents($root.'/db/migrations/2026_12_23_replace_supplier_source_only.sql',$sql);
file_put_contents($root.'/docs/database/supplier-replacement-map-20261223.json',json_encode($manifest,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
// Bandingkan seluruh isi selain kolom relasi; nominal, status, dan nomor transaksi harus tetap identik.
$snapshot=function() use ($connection,$tables) {
    $result=[];
    foreach ($tables as $table=>$excluded) {
        $fields=[];
        foreach ($connection->query("SHOW COLUMNS FROM `$table`")->fetch_all(MYSQLI_ASSOC) as $field) if (!in_array($field['Field'],$excluded,true)) $fields[]='`'.$field['Field'].'`';
        $hashes=[];
        foreach ($connection->query('SELECT '.implode(',',$fields)." FROM `$table`",MYSQLI_USE_RESULT) as $row) $hashes[]=hash('sha256',json_encode($row));
        sort($hashes);
        $result[$table]=['rows'=>count($hashes),'unchanged_columns_hash'=>hash('sha256',implode('',$hashes))];
    }
    return $result;
};
if (!in_array('--apply',$argv,true)) { echo 'Rencana dibuat: '.count($manifest).' supplier, '.count($tables).' tabel terkait.'.PHP_EOL; exit; }
$before=$snapshot();
try {
    // COMMIT ditunda sampai pemeriksaan isi transaksi selesai.
    $pending=preg_replace('/COMMIT;\s*$/','',$sql);
    $connection->multi_query($pending);
    do { if ($result=$connection->store_result()) $result->free(); } while ($connection->more_results() && $connection->next_result());
    $after=$snapshot();
    if ($before!==$after) throw new RuntimeException('Isi di luar kolom relasi berubah; transaksi dibatalkan.');
    $connection->commit();
    file_put_contents($root.'/docs/database/supplier-replacement-validation-20261223.json',json_encode(['before'=>$before,'after'=>$after,'unchanged'=>true],JSON_PRETTY_PRINT));
    echo 'Berhasil: 135 supplier lama dihapus, 313 supplier sumber dipertahankan; isi nonrelasi identik pada '.count($tables).' tabel.'.PHP_EOL;
} catch (Throwable $error) { $connection->rollback(); throw $error; }
