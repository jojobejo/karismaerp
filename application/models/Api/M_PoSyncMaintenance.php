<?php
defined('BASEPATH') or exit('No direct script access allowed');
require_once APPPATH.'libraries/Po_sync_policy.php';

// Alat operator CLI: membaca snapshot, memvalidasi rencana, lalu mencatat perubahan metadata.
class M_PoSyncMaintenance extends CI_Model
{
    private function rows($query)
    {
        if (!$query) throw new RuntimeException('Query pemeliharaan gagal; periksa skema database.');
        return $query->result_array();
    }

    private function write($result)
    {
        if (!$result) throw new RuntimeException('Perubahan metadata gagal.');
    }

    public function execute(array $plan, $approval = '', $actor = '')
    {
        $this->config->load('po_integration');
        $source=(string)$this->config->item('po_source_system');
        $minimum=$this->config->item('po_sync_min_source_id');
        $policy=new Po_sync_policy($source,$minimum);
        if (($plan['source_system']??'')!==$source) throw new RuntimeException('Namespace rencana berbeda dari runtime.');
        if (!isset($plan['mappings'],$plan['scopes']) || !is_array($plan['mappings']) || !is_array($plan['scopes'])) throw new RuntimeException('Rencana wajib memuat mappings dan scopes.');
        $apply=$approval!=='';
        if (strlen($actor)>100) throw new RuntimeException('Actor maksimal 100 karakter.');
        if ($apply && (strlen(trim($actor))<3 || strlen(trim($plan['reason']??''))<3)) throw new RuntimeException('Actor dan alasan minimal 3 karakter wajib diisi.');
        $lock='ics_po_sync_'.sha1($this->db->database);
        $debug=$this->db->db_debug; $this->db->db_debug=false;
        $locked=false; $transaction=false;
        try {
            $row=$this->rows($this->db->query('SELECT GET_LOCK(?,0) acquired',[$lock]));
            $locked=!empty($row[0]['acquired']);
            if (!$locked) throw new RuntimeException('Importer sedang berjalan. Ulangi setelah selesai.');
            foreach (['tbpo_sync_supplier_map','tbpo_supplier_code_resolution','tbpo_sync_managed_po','tbpo_sync_maintenance_audit'] as $table) {
                $engine=$this->rows($this->db->query('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?',[$table]));
                if (strtoupper($engine[0]['ENGINE']??'')!=='INNODB') throw new RuntimeException('Migrasi/skema InnoDB belum siap: '.$table);
            }
            $this->load->model('Api/M_PoSync');
            $documents=$this->M_PoSync->inspectSourceDocuments();
            usort($documents,function($a,$b){ return (int)$a['header']['id_po'] <=> (int)$b['header']['id_po']; });
            $byId=[]; $suppliers=[];
            foreach ($documents as $document) {
                $byId[(string)$document['header']['id_po']]=$document;
                $supplier=$document['supplier']??[];
                if (isset($supplier['id_suplier'])) {
                    $id=(string)$supplier['id_suplier'];
                    if (isset($suppliers[$id]) && $suppliers[$id]['kd_suplier']!==$supplier['kd_suplier']) throw new RuntimeException('Identitas supplier sumber ambigu.');
                    $suppliers[$id]=$supplier;
                }
            }
            $changes=[]; $seen=[];
            foreach ($plan['mappings'] as $mapping) {
                $id=(string)($mapping['source_supplier_id']??'');
                if (isset($seen['m'.$id])) throw new RuntimeException('Mapping duplikat dalam rencana.');
                $seen['m'.$id]=true;
                $supplier=$suppliers[$id]??null;
                if (!$supplier || ($supplier['kd_suplier']??'')!==($mapping['source_supplier_code']??'')) throw new RuntimeException('ID/kode supplier tidak sesuai snapshot sumber.');
                $locals=$this->rows($this->db->get_where('tbpo_suplier',['id'=>$mapping['local_supplier_id']??0]));
                $local=$locals[0]??null;
                if (!$local || (string)$local['id_suplier']!==(string)($mapping['expected_local_transaction_id']??'') || $local['kd_suplier']!==($mapping['expected_local_code']??'')) throw new RuntimeException('Identitas supplier ERP berubah/tidak valid.');
                if (!$local['id_suplier'] || $this->db->where('id_suplier',$local['id_suplier'])->count_all_results('tbpo_suplier')!==1) throw new RuntimeException('ID transaksi supplier ERP ambigu.');
                $key=['source_system'=>$source,'source_supplier_id'=>$id];
                $old=$this->rows($this->db->get_where('tbpo_sync_supplier_map',$key));
                $resolution=$this->rows($this->db->get_where('tbpo_supplier_code_resolution',['kd_suplier'=>$local['kd_suplier']]));
                $code=$local['kd_suplier'];
                if (isset($seen['r'.$code]) && $seen['r'.$code] !== (int)$local['id']) throw new RuntimeException('Satu kode supplier tidak dapat diarahkan ke dua master dalam satu rencana.');
                $resolutionConflict=$resolution && (string)$resolution[0]['supplier_id']!==(string)$local['id'];
                if ($resolutionConflict && ($mapping['replace_resolution']??false)!==true) throw new RuntimeException('Resolusi kode sudah menunjuk supplier lain. Periksa kolom resolusi kode dan centang perubahan resolusi untuk melanjutkan.');
                if ($resolutionConflict && !isset($seen['r'.$code])) {
                    $affected=$this->rows($this->db->get_where('tbpo_sync_supplier_map',['local_supplier_id'=>$resolution[0]['supplier_id'],'is_active'=>1]));
                    $changes[]=['kind'=>'resolution','key'=>['kd_suplier'=>$code],'before'=>$resolution[0],
                        'after'=>['kd_suplier'=>$code,'supplier_id'=>(int)$local['id']], 'affected_mappings'=>$affected];
                }
                $seen['r'.$code]=(int)$local['id'];
                $changes[]=['kind'=>'mapping','key'=>$key,'before'=>$old[0]??null,'resolution_before'=>$resolution[0]??null,
                    'after'=>array_merge($key,['source_supplier_code'=>$supplier['kd_suplier'],'local_supplier_id'=>(int)$local['id'],'is_active'=>1]),
                    'resolution'=>['kd_suplier'=>$local['kd_suplier'],'supplier_id'=>(int)$local['id']]];
            }
            foreach ($plan['scopes'] as $scope) {
                $id=(string)($scope['source_po_id']??'');
                if (isset($seen['s'.$id])) throw new RuntimeException('PO cakupan duplikat dalam rencana.');
                $seen['s'.$id]=true;
                $document=$byId[$id]??null;
                $key=['source_system'=>$source,'source_po_id'=>$id];
                $managed=$this->rows($this->db->get_where('tbpo_sync_managed_po',$key));
                $old=$managed[0]??null;
                if (!$old || !$document || $old['kd_po']!==($scope['kd_po']??'') || $old['kd_po']!==$document['header']['kd_po']) throw new RuntimeException('Identitas PO berbeda; perubahan kode/adopsi otomatis ditolak.');
                if ($old['scope_signature']!==($scope['expected_old_signature']??'')) throw new RuntimeException('Signature lama tidak cocok; ambil nilai lengkap dari laporan audit.');
                $headers=$this->rows($this->db->get_where('tbpo_po',$key));
                $records=$this->rows($this->db->get_where('tbpo_sync_records',['source_system'=>$source,'source_id'=>$id,'entity'=>'po']));
                if (count($headers)!==1 || count($records)!==1 || $headers[0]['kd_po']!==$old['kd_po'] || $records[0]['kd_po']!==$old['kd_po'] || ($records[0]['local_table']??'')!=='tbpo_po' || (string)($records[0]['local_id']??'')!==(string)($headers[0]['id_po']??'')) throw new RuntimeException('Kepemilikan header/audit PO tidak utuh.');
                foreach (['tb_lpb','tb_tmp_po_received'] as $table) {
                    if ($this->db->where('kd_po',$old['kd_po'])->count_all_results($table)) throw new RuntimeException('PO memiliki penerimaan/draft; rekonsiliasi cakupan ditahan.');
                }
                $changes[]=['kind'=>'scope','key'=>$key,'before'=>$old,'after'=>array_merge($old,['scope_signature'=>$policy->signature()]),'source_status'=>$document['header']['status']??''];
            }
            $issues=[];
            foreach ($suppliers as $id=>$supplier) {
                $mapping=$this->rows($this->db->get_where('tbpo_sync_supplier_map',['source_system'=>$source,'source_supplier_id'=>(string)$id,'is_active'=>1]));
                $problem=null;
                if (!$mapping) $problem='SUPPLIER_MAPPING_MISSING';
                elseif ($mapping[0]['source_supplier_code']!==$supplier['kd_suplier']) $problem='SUPPLIER_CODE_CHANGED';
                else {
                    $locals=$this->rows($this->db->get_where('tbpo_suplier',['id'=>$mapping[0]['local_supplier_id']]));
                    $local=$locals[0]??null;
                    if (!$local || !$local['id_suplier'] || $this->db->where('id_suplier',$local['id_suplier'])->count_all_results('tbpo_suplier')!==1) $problem='SUPPLIER_TARGET_INVALID';
                    else {
                        $resolution=$this->rows($this->db->get_where('tbpo_supplier_code_resolution',['kd_suplier'=>$local['kd_suplier']]));
                        if (!$resolution || (string)$resolution[0]['supplier_id']!==(string)$local['id']) $problem='SUPPLIER_RESOLUTION_REQUIRED';
                    }
                }
                if ($problem) {
                    $affected=[];
                    foreach ($documents as $document) if ((string)($document['supplier']['id_suplier']??'')===(string)$id) $affected[]=$document['header']['kd_po'];
                    $issues[]=['code'=>$problem,'source_supplier_id'=>$id,'source_supplier_code'=>$supplier['kd_suplier'],'affected_po'=>$affected];
                }
            }
            $managedRows=$this->rows($this->db->order_by('source_po_id')->get_where('tbpo_sync_managed_po',['source_system'=>$source]));
            foreach ($managedRows as $row) if ($row['scope_signature']!==$policy->signature()) $issues[]=['code'=>'PO_SCOPE_CHANGED','managed'=>$row,'eligible'=>$policy->includes($row['source_po_id'])];
            $report=['database'=>$this->db->database,'source_system'=>$source,'minimum_id'=>(string)$minimum,'scope_signature'=>$policy->signature(),
                'source_url'=>$this->config->item('po_source_url'),'snapshot_hash'=>hash('sha256',json_encode($documents)),
                'plan'=>$plan,'changes'=>$changes,'issues_before'=>$issues];
            $digest=hash('sha256',json_encode($report));
            if (!$apply) return ['status'=>true,'applied'=>false,'approval_digest'=>$digest,'report'=>$report];
            if (!hash_equals($digest,$approval)) throw new RuntimeException('Preview kedaluwarsa/berubah; tinjau preview baru.');
            $this->db->trans_begin(); $transaction=true;
            foreach ($changes as $change) {
                if ($change['kind']==='mapping') {
                    if ($change['before']) $this->write($this->db->update('tbpo_sync_supplier_map',$change['after'],$change['key']));
                    else $this->write($this->db->insert('tbpo_sync_supplier_map',array_merge($change['after'],['created_by'=>$actor,'created_at'=>date('Y-m-d H:i:s')])));
                    if (!$change['resolution_before']) $this->write($this->db->insert('tbpo_supplier_code_resolution',$change['resolution']));
                } elseif ($change['kind']==='resolution') $this->write($this->db->update('tbpo_supplier_code_resolution',$change['after'],$change['key']));
                else $this->write($this->db->update('tbpo_sync_managed_po',['scope_signature'=>$policy->signature()],$change['key']));
                $this->write($this->db->insert('tbpo_sync_maintenance_audit',['source_system'=>$source,'action'=>$change['kind'],'actor'=>$actor,'reason'=>$plan['reason'],
                    'approval_digest'=>$digest,'before_data'=>json_encode($change['before']),'after_data'=>json_encode(['change'=>$change,'policy'=>['source_system'=>$source,'minimum_id'=>(string)$minimum,'phase'=>1]]),'created_at'=>date('Y-m-d H:i:s')]));
            }
            if (!$this->db->trans_status()) throw new RuntimeException('Transaksi metadata gagal.');
            $this->write($this->db->trans_commit()); $transaction=false;
            return ['status'=>true,'applied'=>true,'changed'=>count($changes),'approval_digest'=>$digest,'operational_po_changed'=>false];
        } finally {
            if ($transaction) $this->db->trans_rollback();
            if ($locked) $this->db->query('SELECT RELEASE_LOCK(?)',[$lock]);
            $this->db->db_debug=$debug;
        }
    }
}
