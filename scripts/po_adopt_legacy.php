<?php
// Pemetaan satu kali PO impor lama pada salinan lokal, setelah backup migrasi.
function adoptLegacyPo($ci, $model)
{
    $db=$ci->db;
    if ($db->database!=='kiucoid_karismaerp_local') throw new RuntimeException('Hanya database lokal.');
    $ci->config->load('po_integration');
    $source=new ReflectionProperty($model,'source'); $source->setAccessible(true); $source->setValue($model,'kiupobaru_dev');
    $fetch=new ReflectionMethod($model,'fetchPage'); $fetch->setAccessible(true);
    $lockName='ics_po_sync_'.sha1($db->database);
    if (!$db->query('SELECT GET_LOCK(?,0) acquired',[$lockName])->row()->acquired) throw new RuntimeException('Sinkronisasi sedang berjalan.');
    $cursor=0;$upper=null;$adopted=0;$blocked=0;
    try {
        do {
            $page=$fetch->invoke($model,$cursor,$upper);
            foreach ($page['data'] as $doc) {
                $h=$doc['header'];
                if ($h['status']!=='DONE') continue;
                $old=$db->get_where('tbpo_po',['kd_po'=>$h['kd_po'],'source_system'=>null])->row_array();
                if (!$old) continue;
                if ($old['no_po']!==$h['no_po'] || $old['kd_suplier']!==$h['kd_suplier'] || $db->where('kd_po',$h['kd_po'])->count_all_results('tb_lpb') || $db->where('kd_po',$h['kd_po'])->count_all_results('tb_tmp_po_received')) { $blocked++;continue; }
                $db->trans_begin();
                $before=['header'=>$old];
                foreach (['tbpo_detail_po'=>'id_det_po','tb_pre_po'=>'id_pre_po'] as $table=>$id) {
                    $rows=$db->where('kd_po',$h['kd_po'])->order_by($id)->get($table)->result_array();
                    $before[$table]=$rows;
                    $available=$doc['details'];
                    foreach ($rows as $r) {
                        $sid='legacy:'.$r[$id];
                        foreach ($available as $key=>$detail) {
                            if ($r['kd_barang']===$detail['kd_barang'] && abs((float)$r['qty']-(float)$detail['qty'])<0.00001 && abs((float)$r['hrg_satuan']-(float)$detail['hrg_satuan'])<0.00001) {
                                $sid=(string)$detail['id_det_po']; unset($available[$key]);break;
                            }
                        }
                        $db->where($id,$r[$id])->update($table,['source_system'=>'kiupobaru_dev','source_detail_id'=>$sid]);
                    }
                }
                $db->where('id_po',$old['id_po'])->update('tbpo_po',['source_system'=>'kiupobaru_dev','source_po_id'=>$h['id_po']]);
                $db->insert('tbpo_sync_changes',['record_id'=>0,'run_id'=>0,'kd_po'=>$h['kd_po'],'action'=>'ADOPT_LEGACY','before_data'=>json_encode($before),'after_data'=>null,'changed_fields'=>'["source_identity"]','actor'=>'migration/local','created_at'=>date('Y-m-d H:i:s')]);
                if (!$db->trans_status()) { $db->trans_rollback();throw new RuntimeException('Pemetaan gagal.'); }
                $db->trans_commit();$adopted++;
            }
            $cursor=$page['next_cursor'];$upper=$page['upper_id'];
        } while ($page['has_more']);
        echo json_encode(['adopted'=>$adopted,'blocked'=>$blocked]).PHP_EOL;
    } finally { $db->query('SELECT RELEASE_LOCK(?)',[$lockName]); }
}
