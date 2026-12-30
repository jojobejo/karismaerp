<?php
defined('BASEPATH') or exit('No direct script access allowed');

// Snapshot yang tertahan hanya disajikan; tidak menjadi header/detail transaksi ERP.
class M_PoSyncPending extends CI_Model
{
    public function latest($code, $source)
    {
        return $this->db->query('SELECT c.* FROM tbpo_sync_changes c JOIN tbpo_sync_runs r ON r.id=c.run_id
            WHERE r.source_system=? AND c.kd_po=? ORDER BY c.id DESC LIMIT 1',[$source,$code])->row_array();
    }

    public function pending($code=null)
    {
        if (!$this->db->table_exists('tbpo_sync_changes')) return [];
        $this->config->load('po_integration');
        $source=(string)$this->config->item('po_source_system');
        $sql='SELECT c.* FROM tbpo_sync_changes c JOIN (
            SELECT MAX(c2.id) id FROM tbpo_sync_changes c2 JOIN tbpo_sync_runs r ON r.id=c2.run_id
            WHERE r.source_system=? GROUP BY c2.kd_po
        ) last_change ON last_change.id=c.id WHERE c.action IN (\'BLOCKED\',\'ERROR\',\'CONFLICT\')';
        $args=[$source];
        if ($code!==null) { $sql.=' AND c.kd_po=?'; $args[]=$code; }
        $rows=$this->db->query($sql.' ORDER BY c.id DESC',$args)->result_array();
        $result=[];
        foreach ($rows as $row) {
            $document=json_decode($row['after_data']??'',true);
            if (!isset($document['header']['id_po'])) {
                $record=$this->db->get_where('tbpo_sync_records',['source_system'=>$source,'entity'=>'po','kd_po'=>$row['kd_po']])->row_array();
                $document=json_decode($record['payload']??'',true);
            }
            if (!isset($document['header']['id_po'])) continue;
            $error=json_decode($row['changed_fields']??'',true);
            $row['document']=$document;
            $row['reason']=(string)($error['error']??'PO memiliki konflik atau validasi yang belum selesai.');
            $row['label']=preg_match('/supplier|mapping|maping/i',$row['reason'])?'Perlu mapping':'Perlu perbaikan';
            $result[]=$row;
        }
        return $result;
    }

    public function recordResult(array $document, $error, $source, $runId, $actor)
    {
        $code=(string)($document['header']['kd_po']??'');
        if ($code==='' || !$runId) return;
        if ($error===null) {
            $last=$this->latest($code,$source);
            if (!$last || !in_array($last['action'],['BLOCKED','ERROR','CONFLICT'],true)) return;
        }
        if (!$this->db->insert('tbpo_sync_changes',['record_id'=>0,'run_id'=>$runId,'kd_po'=>$code,
            'action'=>$error===null?'VALIDATED':'BLOCKED','before_data'=>null,'after_data'=>json_encode($document),
            'changed_fields'=>json_encode(['error'=>$error]),'actor'=>$actor,'created_at'=>date('Y-m-d H:i:s')])) throw new RuntimeException('Audit status PO tertahan gagal.');
    }
}
