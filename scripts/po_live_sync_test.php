<?php
// Uji API nyata memakai PO sementara di sumber lokal, dibersihkan pada blok finally.
function verifyLivePoSync($ci,$model)
{
    if ($ci->db->database!=='kiucoid_karismaerp_local') throw new RuntimeException('Hanya ERP lokal.');
    $sourceRoot='/Applications/XAMPP/xamppfiles/htdocs/kiupobaru/';
    $sourceConfig=(function($path){require $path;return $db['default'];})($sourceRoot.'application/config/database.php');
    if ($sourceConfig['database']!=='kiupobaru_dev') throw new RuntimeException('Hanya sumber lokal.');
    mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
    $src=new mysqli($sourceConfig['hostname'],$sourceConfig['username'],$sourceConfig['password'],$sourceConfig['database']);
    $ci->config->load('po_integration');$ci->config->set_item('po_sync_interval',0);
    $reflect=new ReflectionClass($model);$prop=$reflect->getProperty('source');$prop->setAccessible(true);$prop->setValue($model,'kiupobaru_dev');
    $fetch=$reflect->getMethod('fetchPage');$fetch->setAccessible(true);
    $page=$fetch->invoke($model,0,null);$template=null;
    foreach ($page['data'] as $doc) if ($doc['header']['status']==='DONE' && $doc['supplier'] && $doc['details']) {$template=$doc;break;}
    if (!$template) throw new RuntimeException('Template uji tidak tersedia.');
    $tag='TEST-SYNC-'.bin2hex(random_bytes(4));$header=$template['header'];
    $sourceId=1+(int)$src->query('SELECT MAX(id_po) n FROM tbpo_po')->fetch_assoc()['n'];
    $detailId=1+(int)$src->query('SELECT MAX(id_det_po) n FROM tbpo_detail_po')->fetch_assoc()['n'];
    $header['id_po']=$sourceId;$header['kd_po']=$tag;$header['no_po']=$tag;$header['status']='ON PROGRESS';
    $approver=$header['acc_with'];$header['acc_with']='';
    $details=array_slice($template['details'],0,2);
    foreach ($details as $i=>&$d) {$d['id_det_po']=$detailId+$i;$d['kd_po']=$tag;$d['no_po']=$tag;} unset($d);
    $insert=function($table,$row)use($src){$keys=implode(',',array_map(function($k){return '`'.$k.'`';},array_keys($row)));$values=implode(',',array_map(function($v)use($src){return $v===null?'NULL':"'".$src->real_escape_string($v)."'";},array_values($row)));$src->query("INSERT INTO `$table` ($keys) VALUES ($values)");};
    $check=function($ok,$message){if (!$ok) throw new RuntimeException('GAGAL: '.$message);echo 'LULUS: '.$message.PHP_EOL;};
    $scan=function()use($model,$check){$r=$model->run(true,'test/live-auto');$check(!empty($r['status']) && !$r['failed'],'Pemindaian otomatis melalui API nyata berhasil.');};
    $db=$ci->db;
    try {
        $src->begin_transaction();$insert('tbpo_po',$header);foreach($details as $d)$insert('tbpo_detail_po',$d);$src->commit();
        $scan();$check(!$db->where('kd_po',$tag)->count_all_results('tbpo_po'),'ON PROGRESS tidak masuk ERP.');
        $src->query("UPDATE tbpo_po SET status='DONE' WHERE id_po=$sourceId");
        $scan();$check(!$db->where('kd_po',$tag)->count_all_results('tbpo_po'),'DONE tanpa ACC direktur tidak masuk ERP.');
        $stmt=$src->prepare('UPDATE tbpo_po SET acc_with=? WHERE id_po=?');$stmt->bind_param('si',$approver,$sourceId);$stmt->execute();
        $scan();$native=$db->get_where('tbpo_po',['kd_po'=>$tag])->row_array();
        $check($native && $db->where('kd_po',$tag)->count_all_results('tbpo_detail_po')===count($details),'DONE + ACC beserta seluruh detail masuk ERP.');
        $old=$db->get_where('tbpo_detail_po',['source_system'=>'kiupobaru_dev','source_detail_id'=>$detailId])->row_array();
        $newQty=(float)$details[0]['qty']+1.25;$newPrice=(float)$details[0]['hrg_satuan']+123;
        $src->query("UPDATE tbpo_detail_po SET qty=$newQty,hrg_satuan=$newPrice WHERE id_det_po=$detailId");
        $src->query("UPDATE tbpo_po SET gdg_pengiriman='Uji pembaruan otomatis' WHERE id_po=$sourceId");
        $scan();$updated=$db->get_where('tbpo_detail_po',['id_det_po'=>$old['id_det_po']])->row_array();
        $check(abs((float)$updated['qty']-$newQty)<0.0001 && abs((float)$updated['hrg_satuan']-$newPrice)<0.0001,'Perubahan qty dan harga otomatis memperbarui detail dengan ID tetap.');
        $check($db->get_where('tbpo_po',['id_po'=>$native['id_po']])->row()->gdg_pengiriman==='Uji pembaruan otomatis','Perubahan header otomatis diperbarui.');
        $count=$db->where('kd_po',$tag)->count_all_results('tbpo_sync_changes');$scan();
        $check($db->where('kd_po',$tag)->count_all_results('tbpo_sync_changes')===$count,'Sinkronisasi ulang identik tidak menggandakan data/log perubahan.');
    } finally {
        $src->query("DELETE FROM tbpo_detail_po WHERE kd_po='$tag'");$src->query("DELETE FROM tbpo_po WHERE kd_po='$tag'");
        foreach (['tbpo_detail_po','tbpo_po','tb_pre_po','tb_pre_po_invoice_adjustment','tb_pre_po_diskon_history','tbpo_sync_records','tbpo_sync_changes'] as $table) $db->delete($table,['kd_po'=>$tag]);
        echo 'Fixture sementara sumber dan klien dibersihkan.'.PHP_EOL;
    }
}
