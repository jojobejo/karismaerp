<?php
defined('BASEPATH') or exit('No direct script access allowed');
require_once APPPATH . 'models/Api/M_Api.php';
require_once APPPATH . 'libraries/Po_sync_policy.php';

class M_PoSync extends M_Api
{
    private $source;
    private $runId;
    private $actor;
    private $fieldCache = [];
    private $statistics;
    private $policy;
    private $columnTypes = [];
    private $observer;

    private function heartbeat($event)
    {
        if (is_callable($this->observer)) call_user_func($this->observer,$this->runId,$event,$this->statistics);
    }

    private function resultRows($query, $context)
    {
        if (!$query || !is_object($query) || !method_exists($query,'result_array')) {
            $error=$this->db->error();
            $message=trim((string)($error['message']??''));
            throw new RuntimeException($context.' gagal'.($message!==''?': '.$message:'.'));
        }
        return $query->result_array();
    }

    public function checkReadiness()
    {
        $required = [
            'tbpo_sync_runs'=>['summary','status','source_system'],
            'tbpo_sync_records'=>['source_id','last_seen_run','applied_payload'],
            'tbpo_sync_changes'=>['record_id','run_id','changed_fields'],
            'tbpo_po'=>['source_system','source_po_id','id_suplier'],
            'tbpo_detail_po'=>['source_system','source_detail_id'],
            'tb_pre_po'=>['source_system','source_detail_id'],
            'tb_pre_po_diskon_history'=>[], 'tb_pre_po_invoice_adjustment'=>[],
            'tbpo_sync_managed_po'=>['source_system','source_po_id','kd_po','scope_signature','created_at'],
            'tbpo_sync_supplier_map'=>['source_system','source_supplier_id','source_supplier_code','local_supplier_id','is_active'],
            'tbpo_supplier_code_resolution'=>['kd_suplier','supplier_id'],
            'tbpo_barang'=>['kode_barang'],'tbpo_suplier'=>['id','id_suplier','kd_suplier'],
            'tb_lpb'=>['kd_po'],'tb_lpb_detail'=>[],'tb_tmp_po_received'=>['kd_po']
        ];
        $missing = [];
        foreach ($required as $table=>$columns) {
            if (!$this->db->table_exists($table)) { $missing[]=$table; continue; }
            foreach ($columns as $column) {
                if (!$this->db->field_exists($column,$table)) $missing[]=$table.'.'.$column;
            }
            $engine = $this->db->query('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?', [$table])->row_array();
            if (strtoupper($engine['ENGINE'] ?? '') !== 'INNODB') $missing[]=$table.' (harus InnoDB)';
        }
        foreach (['tbpo_po'=>[['source_system','source_po_id'],['kd_po']],
            'tbpo_detail_po'=>[['source_system','source_detail_id']], 'tb_pre_po'=>[['source_system','source_detail_id']],
            'tbpo_sync_managed_po'=>[['source_system','source_po_id'],['kd_po']],
            'tbpo_sync_supplier_map'=>[['source_system','source_supplier_id']],
            'tbpo_sync_records'=>[['source_system','entity','source_id']],
            'tbpo_supplier_code_resolution'=>[['kd_suplier']]] as $table=>$keys) {
            if (!$this->db->table_exists($table)) continue;
            $indexes=[];
            foreach ($this->resultRows($this->db->query('SHOW INDEX FROM `'.$table.'`'),'Pemeriksaan indeks '.$table) as $index) {
                if ((int)$index['Non_unique']===0 && empty($index['Sub_part'])) $indexes[$index['Key_name']][(int)$index['Seq_in_index']]=$index['Column_name'];
            }
            foreach ($indexes as &$columns) { ksort($columns); $columns=array_values($columns); } unset($columns);
            foreach ($keys as $key) if (!in_array($key,$indexes,true)) $missing[]=$table.' UNIQUE('.implode(',',$key).')';
        }
        if (!$this->db->table_exists('vw_tbpo_supplier_by_code')) $missing[]='vw_tbpo_supplier_by_code';
        return $missing;
    }

    private function preparePolicy($validateSourceUrl = true)
    {
        $this->config->load('po_integration');
        if ($this->config->item('po_sync_enabled') !== true) throw new RuntimeException('Sinkronisasi PO belum diaktifkan. Isi cakupan sumber dan mapping sebelum aktivasi.');
        $this->source = (string) $this->config->item('po_source_system');
        $this->policy = new Po_sync_policy($this->source, $this->config->item('po_sync_min_source_id'));
        if ($validateSourceUrl) Po_sync_policy::requestUrl($this->config->item('po_source_url'), ['format'=>'sync']);
    }

    public function beginEventRun($actor = 'scheduler/event')
    {
        $this->config->load('po_integration');
        $this->source=(string)$this->config->item('po_source_system');
        $this->actor=substr((string)$actor,0,100);
        $this->preparePolicy(false);
        $missing=$this->checkReadiness();
        if ($missing) throw new RuntimeException('Skema importer belum siap: '.implode(', ',$missing));
        $this->statistics=['inserted'=>0,'updated'=>0,'skipped'=>0,'conflicts'=>0,'blocked'=>0,'failed'=>0,'total_fetched'=>0,'detail_count'=>0];
        $this->runId=null;
        $this->observer=null;
        $this->must($this->db->insert('tbpo_sync_runs',['source_system'=>$this->source,'actor'=>$this->actor,'status'=>'RUNNING',
            'started_at'=>date('Y-m-d H:i:s'),'summary'=>$this->encode(['mode'=>'events','scope_signature'=>$this->policy->signature()])]));
        $this->runId=(int)$this->db->insert_id();
        return $this->runId;
    }

    // Dipanggil di dalam transaksi inbox agar penerapan PO, audit, dan applied version atomik.
    public function applyEventDocument(array $document, $eventType)
    {
        if (!$this->runId || !$this->policy) throw new RuntimeException('Run importer event belum dimulai.');
        $eventType=strtoupper(trim((string)$eventType));
        $header=$document['header']??[];
        $sid=(string)($header['id_po']??'');
        $code=trim((string)($header['kd_po']??''));
        if ($sid==='' || $code==='' || !isset($document['details'],$document['discounts'])) throw new Po_sync_blocked('Snapshot event PO tidak lengkap.');
        if (!$this->policy->includes($sid)) throw new Po_sync_blocked('Event PO berada di luar pagar ID sumber.');
        if (!in_array($eventType,['PO_READY','PO_CHANGED','PO_REVOKED','PO_DELETED'],true)) throw new Po_sync_blocked('Jenis event PO tidak didukung.');
        $managed=$this->managed($sid,$code,false);
        if (in_array($eventType,['PO_REVOKED','PO_DELETED'],true) && !$managed) throw new Po_sync_blocked('Event pencabutan/penghapusan tidak memiliki PO kelolaan ERP.');
        $status=$this->policy->status($header);
        if (in_array($eventType,['PO_READY','PO_CHANGED'],true) && $status!=='DONE') throw new Po_sync_blocked('Event siap/ubah wajib membawa PO DONE dengan persetujuan valid.');
        if ($eventType==='PO_DELETED') {
            $document['source_deleted']=true;
            $document['header']['status']='DELETED';
        } elseif ($eventType==='PO_REVOKED' && $status==='DONE') {
            throw new Po_sync_blocked('Event pencabutan masih membawa status DONE yang disetujui.');
        }
        $result=$this->syncDocument($document);
        if ($result!=='conflicts') $this->recordVisibleResult($document);
        $this->statistics['total_fetched']++;
        if (!isset($this->statistics[$result])) $result='failed';
        $this->statistics[$result]++;
        return $result;
    }

    public function finishEventRun(array $summary, $status = 'SUCCESS')
    {
        if (!$this->runId) return null;
        $summary=array_merge($this->statistics,$summary,['mode'=>'events']);
        if (!isset($summary['message'])) $summary['message']=$status==='SUCCESS'?'Konsumsi event PO selesai.':'Konsumsi event PO memerlukan pemeriksaan.';
        $this->finish($status,$summary);
        return $this->runId;
    }

    public function run($automatic = false, $actor = 'system', $batchSeconds = null, $observer = null)
    {
        set_time_limit(0);
        $this->config->load('po_integration');
        $this->source = (string) $this->config->item('po_source_system');
        $this->actor = substr($actor, 0, 100);
        $lockName = 'ics_po_sync_' . sha1($this->db->database);
        $debug = $this->db->db_debug;
        $strict = $this->db->trans_strict;
        $this->db->db_debug = false;
        $this->statistics = ['inserted'=>0,'updated'=>0,'skipped'=>0,'conflicts'=>0,'blocked'=>0,'failed'=>0,'total_fetched'=>0,'detail_count'=>0];
        $this->runId = null;
        $this->observer = $observer;
        try {
            $this->preparePolicy();
            $lockResult=$this->db->query('SELECT GET_LOCK(?, 0) acquired', [$lockName]);
            $this->must($lockResult);
            $lock=$lockResult->row_array();
            if (empty($lock['acquired'])) return ['status'=>false,'message'=>'Sinkronisasi sedang berjalan.','http_code'=>409,'skipped'=>0];
            $missing=$this->checkReadiness();
            if ($missing) throw new RuntimeException('Skema integrasi belum siap: '.implode(', ',$missing).'. Terapkan migrasi audit/prefix sesuai panduan upload.');
            $active=$this->db->where('source_system',$this->source)->where('status','RUNNING')->order_by('id','DESC')->get('tbpo_sync_runs',1)->row_array();
            $progress=$active ? json_decode($active['summary'] ?: '{}',true) : null;
            // Run lama bukan milik cakupan baru dan tidak boleh ditutup atau dilanjutkan.
            if (($progress['scope_signature'] ?? '') !== $this->policy->signature()) { $active=null; $progress=null; }
            // Checkpoint dari endpoint berbeda wajib dipindai ulang sejak awal.
            $resumable=$active && isset($progress['next_cursor'],$progress['statistics']) && array_key_exists('upper_id',$progress)
                && ($progress['source_url'] ?? null) === $this->config->item('po_source_url');
            if ($automatic && !$resumable) {
                $last = $this->db->where('source_system',$this->source)->where('status','SUCCESS')->order_by('id','DESC')->get('tbpo_sync_runs',1)->row_array();
                $lastSummary=$last ? json_decode($last['summary'] ?: '{}',true) : [];
                if ($last && ($lastSummary['scope_signature'] ?? '') === $this->policy->signature()
                    && time()-strtotime($last['finished_at']) < (int)$this->config->item('po_sync_interval')) {
                    $summary=json_decode($last['summary'] ?: '{}',true) ?: [];
                    return array_merge($this->statistics,$summary,['status'=>true,'pending'=>false,'run_id'=>(int)$last['id'],
                        'message'=>'Data PO sudah diperiksa. Pemeriksaan berikutnya mengikuti interval lima menit.','http_code'=>200,'sync_time'=>$last['finished_at']]);
                }
            }
            $cursor = 0; $upper = null;
            if ($resumable) {
                $this->runId=(int)$active['id'];
                $this->actor=$active['actor'];
                $this->statistics=array_merge($this->statistics,$progress['statistics']);
                $cursor=(int)$progress['next_cursor']; $upper=$progress['upper_id'];
            } else {
                if ($active) {
                    $this->must($this->db->where('id',$active['id'])->update('tbpo_sync_runs',[
                        'status'=>'FAILED','finished_at'=>date('Y-m-d H:i:s'),'message'=>'Checkpoint lama tidak sesuai atau sumber berubah; pemindaian dimulai ulang.'
                    ]));
                }
                $this->must($this->db->insert('tbpo_sync_runs',['source_system'=>$this->source,'actor'=>$this->actor,'status'=>'RUNNING','started_at'=>date('Y-m-d H:i:s'),
                    'summary'=>$this->encode(['scope_signature'=>$this->policy->signature()])]));
                $this->runId = $this->db->insert_id();
            }
            $started=microtime(true);
            $this->heartbeat('started');
            $timeBudget=$batchSeconds === null ? (is_cli() ? 0 : max(1,(int)$this->config->item('po_web_batch_seconds'))) : (float)$batchSeconds;
            do {
                $this->heartbeat('before_fetch');
                $page = $this->fetchPage($cursor, $upper);
                Po_sync_policy::validatePagination($page,$cursor,$upper);
                $this->heartbeat('page_received');
                foreach ($page['data'] as $document) {
                    $this->statistics['total_fetched']++;
                    try {
                        $this->db->trans_begin();
                        $result = $this->syncDocument($document);
                        if ($result!=='conflicts') $this->recordVisibleResult($document);
                        if (!$this->db->trans_status()) throw new RuntimeException('Transaksi PO gagal.');
                        $this->must($this->db->trans_commit());
                        $this->statistics[$result]++;
                    } catch (Throwable $e) {
                        $this->db->trans_rollback();
                        // Reset status transaksi CI3 agar satu PO gagal tidak merusak PO berikutnya.
                        $this->db->trans_strict(false);
                        $blocked=$e instanceof Po_sync_blocked;
                        $this->statistics[$blocked?'blocked':'failed']++;
                        $code = $document['header']['kd_po'] ?? '?';
                        $this->db->trans_begin();
                        $sourceId=$document['header']['id_po']??'';
                        if ($blocked && Po_sync_policy::positiveId($sourceId)!==null && $this->managed($sourceId,$code,false)) {
                            $existing=$this->findRecord('po',$sourceId);
                            if ($existing) $this->record('po',$sourceId,$code,$document,'tbpo_po',$existing['local_id'],'BLOCKED');
                        }
                        $this->must($this->db->insert('tbpo_sync_changes',[
                            'record_id'=>0,'run_id'=>$this->runId,'kd_po'=>$code,'action'=>$blocked?'BLOCKED':'ERROR',
                            'before_data'=>null,'after_data'=>$this->encode($document),'changed_fields'=>$this->encode(['error'=>$e->getMessage()]),
                            'actor'=>$this->actor,'created_at'=>date('Y-m-d H:i:s')
                        ]));
                        if (!$this->db->trans_status()) throw new RuntimeException('Audit kegagalan PO tidak dapat disimpan.');
                        $this->must($this->db->trans_commit());
                    }
                    $this->heartbeat('document_finished');
                }
                $next = (int)$page['next_cursor'];
                if ($page['has_more'] && $next <= $cursor) throw new RuntimeException('Cursor API tidak bergerak.');
                $cursor = $next; $upper = (int)$page['upper_id'];
                // Checkpoint hanya setelah satu halaman selesai; scan belum lengkap tidak menandai sumber hilang.
                $checkpoint=['next_cursor'=>$cursor,'upper_id'=>$upper,'statistics'=>$this->statistics,
                    'source_url'=>$this->config->item('po_source_url'),'scope_signature'=>$this->policy->signature()];
                $this->must($this->db->where('id',$this->runId)->update('tbpo_sync_runs',[
                    'summary'=>$this->encode($checkpoint),'message'=>'Pemindaian berjalan; cursor '.$cursor
                ]));
                $this->heartbeat('checkpoint');
                if ($timeBudget != 0 && $page['has_more'] && microtime(true)-$started >= $timeBudget) {
                    return array_merge($this->statistics,['status'=>true,'pending'=>true,'run_id'=>$this->runId,
                        'http_code'=>200,'sync_time'=>date('Y-m-d H:i:s'),'message'=>'PO sedang disinkronkan bertahap. Pemindaian akan dilanjutkan otomatis.']);
                }
            } while ($page['has_more']);
            // Ketidakhadiran pada satu halaman tidak dianggap penghapusan; tunggu pemindaian penuh.
            $missing = $this->resultRows($this->db->query('SELECT r.* FROM tbpo_sync_records r JOIN tbpo_sync_managed_po m
                ON BINARY m.source_system=BINARY r.source_system AND BINARY m.source_po_id=BINARY r.source_id AND BINARY m.kd_po=BINARY r.kd_po
                WHERE r.source_system=? AND r.entity=? AND r.last_seen_run<>? AND m.scope_signature=?',
                [$this->source,'po',$this->runId,$this->policy->signature()]),'Pemeriksaan record PO sumber yang hilang');
            foreach (($this->statistics['failed'] || $this->statistics['blocked']) ? [] : $missing as $record) {
                if (!$this->policy->includes($record['source_id']) || !$this->managed($record['source_id'], $record['kd_po'], false)) continue;
                $this->db->trans_begin();
                $this->record('po',$record['source_id'],$record['kd_po'],['source_missing'=>true],$record['local_table'],$record['local_id'],'SOURCE_MISSING');
                if (!$this->db->trans_status()) throw new RuntimeException('Transaksi sumber hilang gagal.');
                $this->must($this->db->trans_commit());
                $this->heartbeat('missing_checked');
            }
            $this->statistics['needs_mapping']=$this->scopeStateCount('NEEDS_MAPPING','supplier_issue');
            $this->statistics['source_missing']=$this->scopeStateCount('SOURCE_MISSING','po');
            $ok = $this->statistics['failed'] === 0 && $this->statistics['blocked'] === 0;
            $result = array_merge($this->statistics,['status'=>$ok,'run_id'=>$this->runId,'http_code'=>$ok?200:207,
                'message'=>$ok?'Sinkronisasi selesai.':'Sinkronisasi selesai sebagian; periksa log BLOCKED/ERROR.', 'sync_time'=>date('Y-m-d H:i:s')]);
            if ($result['needs_mapping']) $result['message'].=' '.$result['needs_mapping'].' PO perlu verifikasi supplier.';
            $this->finish($ok?'SUCCESS':'PARTIAL',$result);
            return $result;
        } catch (Throwable $e) {
            $this->db->trans_rollback();
            $result = array_merge($this->statistics,['status'=>false,'http_code'=>502,'message'=>$e->getMessage(),'run_id'=>$this->runId]);
            if ($e instanceof Po_sync_transport_error) {
                $result['error_code']='SOURCE_HTTP_'.$e->getCode();
                $result['retryable']=$e->retryable();
            }
            if ($this->runId) {
                try { $this->finish('FAILED',$result); }
                catch (Throwable $logError) { log_message('error','Audit sinkronisasi PO gagal: '.$logError->getMessage()); }
            }
            return $result;
        } finally {
            $this->db->db_debug = $debug;
            $this->db->trans_strict($strict);
            $this->observer = null;
            $this->db->query('SELECT RELEASE_LOCK(?)',[$lockName]);
        }
    }

    public function recordVisibleResult(array $document, $error=null)
    {
        if ($error===null && !$this->policy->includes($document['header']['id_po']??null)) return;
        $this->load->model('Api/M_PoSyncPending');
        $this->M_PoSyncPending->recordResult($document,$error,$this->source,$this->runId,$this->actor);
    }

    public function inspectSourceDocuments()
    {
        $this->config->load('po_integration');
        $this->source=(string)$this->config->item('po_source_system');
        $policy=new Po_sync_policy($this->source,$this->config->item('po_sync_min_source_id'));
        $cursor=0; $upper=null; $documents=[];
        do {
            $page=$this->fetchPage($cursor,$upper);
            Po_sync_policy::validatePagination($page,$cursor,$upper);
            $upper=$page['upper_id'];
            foreach ($page['data'] as $document) {
                if ($policy->includes($document['header']['id_po']??null)) $documents[]=$document;
            }
            $cursor=(int)$page['next_cursor'];
            if (count($documents)>100000) throw new RuntimeException('Snapshot terlalu besar; persempit cakupan.');
        } while ($page['has_more']);
        return $documents;
    }

    protected function fetchPage($cursor, $upper)
    {
        $url = $this->config->item('po_source_url');
        $query = ['format'=>'sync','cursor'=>$cursor,'limit'=>(int)$this->config->item('po_page_size')];
        if (!is_cli()) $query['limit']=max(1,(int)$this->config->item('po_web_page_size'));
        if ($upper !== null) $query['upper_id']=$upper;
        $url = Po_sync_policy::requestUrl($url, $query);
        $token = (string)$this->config->item('po_sync_token');
        $key=(string)$this->config->item('po_api_key');
        if ($key==='' && $token==='') throw new RuntimeException('Token integrasi belum dikonfigurasi.');
        $ch=curl_init($url);
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,
            CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>(int)$this->config->item('po_api_timeout'),
            CURLOPT_HTTPHEADER=>['Accept: application/json',($key!=='' ? 'X-API-Key: '.$key : 'X-Integration-Token: '.$token)]]);
        $body=curl_exec($ch); $code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE); $error=curl_error($ch); curl_close($ch);
        $page=json_decode((string)$body,true);
        if ($error || $code!==200 || !is_array($page) || empty($page['status']) || ($page['version']??0)!==2
            || ($page['source_system']??'')!==$this->source || !isset($page['data'],$page['next_cursor'],$page['upper_id'],$page['has_more']) || !is_array($page['data'])) {
            throw new Po_sync_transport_error('API sumber tidak valid (HTTP '.$code.').', $error?0:$code);
        }
        return $page;
    }

    private function syncDocument(array $document, $reconcile = false)
    {
        $header=$document['header']??[];
        $sid=(string)($header['id_po']??''); $code=trim((string)($header['kd_po']??''));
        if ($sid==='' || $code==='' || !isset($document['details'],$document['discounts'])) throw new Po_sync_blocked('Identitas/dokumen PO tidak lengkap.');
        if (!$this->policy->includes($sid)) return 'skipped';
        $ownership=$this->managed($sid, $code);
        if (!$ownership) $this->assertNoLegacyCollision($sid, $code, $document['details']);
        $prior=$this->findRecord('po',$sid);
        $status=$this->policy->status($header);
        $document['header']['status']=$header['status']=$status;
        if ($reconcile && $status!=='DONE') throw new Po_sync_blocked('Rekonsiliasi memerlukan DONE dan approval valid.');
        if ($status!=='DONE') return $ownership ? $this->invalidateDocument($document, $sid, $code) : 'skipped';
        $this->policy->validateDetails($document);
        $seen=[];
        foreach ($document['details'] as $detail) {
            $id=(string)($detail['id_det_po']??'');
            if ($id==='' || isset($seen[$id]) || $detail['kd_po']!==$code || empty($detail['kd_barang'])) throw new RuntimeException('Identitas detail PO tidak valid/ganda.');
            $seen[$id]=true;
        }
        $this->statistics['detail_count']+=count($seen);
        $local=$this->db->query('SELECT * FROM tbpo_po WHERE source_system=? AND source_po_id=? FOR UPDATE',[$this->source,$sid])->row_array();
        if (!$local) {
            $local=$this->db->query('SELECT * FROM tbpo_po WHERE kd_po=? FOR UPDATE',[$code])->row_array();
            if ($local && (($local['source_system']??null)!==$this->source || (string)($local['source_po_id']??'')!==$sid)) throw new RuntimeException('Kode PO bertabrakan dengan PO lokal; perlu pemetaan manual.');
        }
        if ($ownership && (!$local || !$prior)) throw new Po_sync_blocked('PO kelolaan kehilangan header/audit; pemulihan otomatis ditahan.');
        $supplierLocal=$this->resolveSupplier($document);
        foreach ($document['details'] as $detail) {
            foreach (['tbpo_detail_po','tb_pre_po'] as $table) {
                $bound=$this->db->get_where($table,['source_system'=>$this->source,'source_detail_id'=>(string)$detail['id_det_po']])->row_array();
                if ($bound && $bound['kd_po']!==$code) throw new Po_sync_blocked('Detail sumber sudah terikat ke PO lain.');
            }
            foreach (['detail','pre_po'] as $entity) {
                $bound=$this->findRecord($entity,(string)$detail['id_det_po']);
                if ($bound && $bound['kd_po']!==$code) throw new Po_sync_blocked('Audit detail sumber sudah terikat ke PO lain.');
            }
            if ($this->db->where('kode_barang',$detail['kd_barang'])->count_all_results('tbpo_barang') !== 1) {
                throw new Po_sync_blocked('Barang harus memiliki satu mapping master ERP: '.$detail['kd_barang']);
            }
        }
        $mappingChanged=$local && ((string)$local['id_suplier']!==(string)$supplierLocal['id_suplier'] || $local['kd_suplier']!==$supplierLocal['kd_suplier']);
        $oldCode=$local['kd_po']??$code;
        if ($prior && $local && !$mappingChanged && $prior['state']==='APPLIED'
            && $prior['payload_hash']===hash('sha256',$this->encode($document))
            && $this->db->where('kd_po',$code)->where('source_system',$this->source)->count_all_results('tbpo_detail_po')===count($seen)
            && $this->db->where('kd_po',$code)->where('source_system',$this->source)->count_all_results('tb_pre_po')===count($seen)) {
            $this->must($this->db->where('id',$prior['id'])->update('tbpo_sync_records',['last_seen_run'=>$this->runId]));
            return 'skipped';
        }
        $hasReceipt=$this->db->where('kd_po',$oldCode)->count_all_results('tb_lpb')>0
            || $this->db->where('kd_po',$oldCode)->count_all_results('tb_tmp_po_received')>0;
        $applied=$prior && $prior['applied_payload'] ? json_decode($prior['applied_payload'],true):null;
        $changed=$mappingChanged || ($applied && $this->operationalHash($applied)!==$this->operationalHash($document));
        if ($hasReceipt && $changed && !$reconcile) {
            $this->record('po',$sid,$code,$document,'tbpo_po',$local['id_po'],'CONFLICT');
            $this->record('header',$sid,$code,$header,'tbpo_po',$local['id_po'],'CONFLICT');
            foreach ($document['details'] as $detail) {
                $r=$this->findRecord('detail',(string)$detail['id_det_po']);
                $this->record('detail',(string)$detail['id_det_po'],$code,$detail,'tbpo_detail_po',$r['local_id']??null,'CONFLICT');
            }
            return 'conflicts';
        }
        if ($reconcile) $this->validateReconciliation($document,$local,$document['supplier']??null);
        $supplierCode=$supplierLocal['kd_suplier'];
        if (!$ownership) $this->must($this->db->insert('tbpo_sync_managed_po',[
            'source_system'=>$this->source,'source_po_id'=>$sid,'kd_po'=>$code,
            'scope_signature'=>$this->policy->signature(),'created_at'=>date('Y-m-d H:i:s')
        ]));
        $headerData=$this->filter('tbpo_po',$header,['id_po','id_suplier','create_at']);
        $headerData['status']=$status; $headerData['kd_suplier']=$supplierCode; $headerData['id_suplier']=$supplierLocal['id_suplier'];
        $headerData['source_system']=$this->source; $headerData['source_po_id']=$sid;
        $headerId=$this->write('header',$sid,$code,'tbpo_po','id_po',$headerData,$header,$local);
        if ($oldCode !== $code) {
            foreach (['tb_pre_po_invoice_adjustment','tb_pre_po_diskon_history'] as $table) {
                $this->must($this->db->where('kd_po',$oldCode)->update($table,['kd_po'=>$code]));
            }
        }
        foreach ($document['details'] as $detail) {
            $detailSid=(string)$detail['id_det_po'];
            $native=$this->db->get_where('tbpo_detail_po',['source_system'=>$this->source,'source_detail_id'=>$detailSid])->row_array();
            $mapped=$this->filter('tbpo_detail_po',$detail,['id_det_po','create_at','id_diskon_merk']);
            $mapped['kd_suplier']=$supplierCode; $mapped['source_system']=$this->source; $mapped['source_detail_id']=$detailSid;
            $this->write('detail',$detailSid,$code,'tbpo_detail_po','id_det_po',$mapped,$detail,$native);
            $pre=$this->db->get_where('tb_pre_po',['source_system'=>$this->source,'source_detail_id'=>$detailSid])->row_array();
            $flat=$detail; $flat['kd_suplier']=$supplierCode; $flat['status']=$pre?(int)$pre['status']:1;
            $flat['tgl_transaksi']=$this->validDate($detail['tgl_transaksi']??null)?:($this->validDate($header['tgl_transaksi']??null)?:'');
            $preData=$this->normalize_pre_po_row($flat);
            if (!$preData) throw new RuntimeException('Detail tidak dapat dipetakan ke pre PO.');
            // Pertahankan string sumber sebelum pembulatan sesuai skala kolom tujuan.
            $preData['qty']=$detail['qty'];
            $preData['hrg_satuan']=$detail['hrg_satuan'];
            $preData['harga_total']=$detail['hrg_total'];
            $preData['source_system']=$this->source; $preData['source_detail_id']=$detailSid;
            if (!$pre) $preData['create_at']=date('Y-m-d H:i:s');
            $this->write('pre_po',$detailSid,$code,'tb_pre_po','id_pre_po',$preData,$detail,$pre);
        }
        // Detail yang dihapus sumber diarsipkan dalam audit sebelum dihapus dari operasional.
        foreach ($this->resultRows($this->db->get_where('tbpo_detail_po',['kd_po'=>$oldCode,'source_system'=>$this->source]),'Membaca detail PO lama') as $old) {
            if (!isset($seen[$old['source_detail_id']])) {
                $this->must($this->db->delete('tbpo_detail_po',['id_det_po'=>$old['id_det_po']]));
                $this->must($this->db->delete('tb_pre_po',['source_system'=>$this->source,'source_detail_id'=>$old['source_detail_id']]));
                $this->record('detail',$old['source_detail_id'],$code,['deleted'=>true],'tbpo_detail_po',$old['id_det_po'],'DELETED');
                $this->record('pre_po',$old['source_detail_id'],$code,['deleted'=>true],'tb_pre_po',null,'DELETED');
            }
        }
        $this->syncAdjustments($document,$supplierCode,$code,$sid);
        $this->record('po',$sid,$code,$document,'tbpo_po',$headerId,'APPLIED');
        if (!$prior) return 'inserted';
        return !$mappingChanged && $prior['payload_hash']===hash('sha256',$this->encode($document)) && $prior['state']==='APPLIED' ? 'skipped':'updated';
    }

    private function managed($sid, $code, $strict = true)
    {
        $row=$this->db->get_where('tbpo_sync_managed_po',['source_system'=>$this->source,'source_po_id'=>(string)$sid])->row_array();
        if ($row && ($row['kd_po']!==$code || $row['scope_signature']!==$this->policy->signature())) {
            if (!$strict) return null;
            throw new Po_sync_blocked($row['kd_po']!==$code ? 'PO_CODE_CHANGED: kode PO kelolaan berubah.' : 'PO_SCOPE_CHANGED: cakupan PO kelolaan berbeda; gunakan preview rekonsiliasi cakupan.');
        }
        return $row;
    }

    private function scopeStateCount($state, $entity)
    {
        return (int)$this->db->query('SELECT COUNT(*) n FROM tbpo_sync_records r JOIN tbpo_sync_managed_po m
            ON BINARY m.source_system=BINARY r.source_system AND BINARY m.source_po_id=BINARY r.source_id AND BINARY m.kd_po=BINARY r.kd_po
            WHERE r.source_system=? AND r.entity=? AND r.state=? AND m.scope_signature=?',
            [$this->source,$entity,$state,$this->policy->signature()])->row()->n;
    }

    private function assertNoLegacyCollision($sid, $code, $details)
    {
        if (!is_array($details)) throw new Po_sync_blocked('Format detail PO tidak valid.');
        if ($this->db->where('source_system',$this->source)->where('source_po_id',$sid)->count_all_results('tbpo_po')
            || $this->findRecord('po',$sid) || $this->findRecord('header',$sid)) {
            throw new Po_sync_blocked('Identitas sumber sudah dipakai data lama; adopsi otomatis dilarang.');
        }
        foreach (['tbpo_po','tbpo_detail_po','tb_pre_po','tb_pre_po_invoice_adjustment','tb_pre_po_diskon_history','tb_lpb','tb_tmp_po_received','tbpo_sync_records'] as $table) {
            if ($this->db->where('kd_po',$code)->count_all_results($table)) throw new Po_sync_blocked('Kode PO bertabrakan dengan data lama: '.$table);
        }
        foreach ($details as $detail) {
            if (!is_array($detail)) throw new Po_sync_blocked('Format detail PO tidak valid.');
            $id=(string)($detail['id_det_po']??'');
            foreach (['tbpo_detail_po','tb_pre_po'] as $table) {
                if ($this->db->where('source_system',$this->source)->where('source_detail_id',$id)->count_all_results($table)) {
                    throw new Po_sync_blocked('ID detail bertabrakan dengan data lama.');
                }
            }
            if ($this->findRecord('detail',$id) || $this->findRecord('pre_po',$id)) throw new Po_sync_blocked('ID detail sudah memiliki audit lama.');
        }
    }

    private function resolveSupplier(array $document)
    {
        $supplier=$document['supplier']??null;
        $header=$document['header'];
        if (!is_array($supplier) || Po_sync_policy::positiveId($supplier['id_suplier']??null) === null
            || empty($supplier['kd_suplier']) || $supplier['kd_suplier']!==($header['kd_suplier']??null)
            || (!empty($header['id_suplier']) && (string)$header['id_suplier']!==(string)$supplier['id_suplier'])) {
            throw new Po_sync_blocked('Identitas supplier sumber belum pasti atau tidak cocok dengan header.');
        }
        $mapping=$this->db->get_where('tbpo_sync_supplier_map',[
            'source_system'=>$this->source,'source_supplier_id'=>(string)$supplier['id_suplier'],'is_active'=>1
        ])->row_array();
        if (!$mapping) throw new Po_sync_blocked('SUPPLIER_MAPPING_MISSING: mapping aktif supplier sumber '.$supplier['id_suplier'].' / '.$supplier['kd_suplier'].' belum tersedia.');
        if ($mapping['source_supplier_code']!==$supplier['kd_suplier']) throw new Po_sync_blocked('SUPPLIER_CODE_CHANGED: kode supplier sumber berbeda dari mapping.');
        $local=$this->db->get_where('tbpo_suplier',['id'=>$mapping['local_supplier_id']])->row_array();
        if (!$local || trim((string)$local['kd_suplier'])==='' || empty($local['id_suplier'])
            || $this->db->where('id_suplier',$local['id_suplier'])->count_all_results('tbpo_suplier')!==1) {
            throw new Po_sync_blocked('Supplier tujuan mapping tidak valid atau ID transaksi ambigu.');
        }
        $resolution=$this->db->get_where('tbpo_supplier_code_resolution',['kd_suplier'=>$local['kd_suplier']])->row_array();
        if (!$resolution || (string)$resolution['supplier_id']!==(string)$local['id']) throw new Po_sync_blocked('Resolusi kode supplier ERP belum sesuai mapping.');
        return $local;
    }

    private function invalidateDocument(array $document, $sid, $code)
    {
        $local=$this->db->get_where('tbpo_po',['source_system'=>$this->source,'source_po_id'=>$sid])->row_array();
        if (!$local) throw new Po_sync_blocked('Header PO kelolaan tidak tersedia.');
        $hasReceipt=$this->db->where('kd_po',$code)->count_all_results('tb_lpb')
            || $this->db->where('kd_po',$code)->count_all_results('tb_tmp_po_received');
        if ($hasReceipt) {
            $this->record('po',$sid,$code,$document,'tbpo_po',$local['id_po'],'CONFLICT');
            return 'conflicts';
        }
        $this->write('header',$sid,$code,'tbpo_po','id_po',['status'=>$document['header']['status']],$document['header'],$local);
        $this->record('po',$sid,$code,$document,'tbpo_po',$local['id_po'],'APPLIED');
        return 'updated';
    }

    public function reconcile($sourceId, $reason, $actor)
    {
        $reason=trim((string)$reason);
        if (!ctype_digit((string)$sourceId) || strlen($reason)<10) return ['status'=>false,'message'=>'ID sumber dan alasan minimal 10 karakter wajib diisi.','http_code'=>422];
        try {
            $this->preparePolicy();
            $missing=$this->checkReadiness();
            if ($missing) throw new RuntimeException('Skema tahap 1 belum siap: '.implode(', ',$missing));
            if (!$this->policy->includes($sourceId)) throw new RuntimeException('PO di luar cakupan sinkronisasi baru.');
        } catch (Throwable $error) { return ['status'=>false,'message'=>$error->getMessage(),'http_code'=>409]; }
        $this->actor=substr($actor,0,100);
        $lockName='ics_po_sync_'.sha1($this->db->database);
        $lock=$this->db->query('SELECT GET_LOCK(?,0) acquired',[$lockName])->row_array();
        if (empty($lock['acquired'])) return ['status'=>false,'message'=>'Sinkronisasi/penerimaan sedang berjalan.','http_code'=>409];
        $debug=$this->db->db_debug; $this->db->db_debug=false; $this->runId=null;
        try {
            $prior=$this->findRecord('po',(string)$sourceId);
            if (!$prior || $prior['state']!=='CONFLICT') throw new RuntimeException('PO tidak memiliki konflik yang dapat direkonsiliasi.');
            if (!$this->managed($sourceId,$prior['kd_po'])) throw new RuntimeException('PO legacy tidak dapat diadopsi melalui rekonsiliasi.');
            $page=$this->fetchPage((int)$sourceId-1,(int)$sourceId);
            $document=$page['data'][0]??null;
            if (!$document || (string)$document['header']['id_po']!==(string)$sourceId) throw new RuntimeException('PO tidak ditemukan pada sumber terbaru.');
            $this->must($this->db->insert('tbpo_sync_runs',['source_system'=>$this->source,'actor'=>$this->actor,'status'=>'RUNNING','started_at'=>date('Y-m-d H:i:s')]));
            $this->runId=$this->db->insert_id(); $this->statistics=['detail_count'=>0];
            $this->db->trans_begin();
            $this->syncDocument($document,true);
            $this->must($this->db->insert('tbpo_sync_changes',[
                'record_id'=>$prior['id'],'run_id'=>$this->runId,'kd_po'=>$document['header']['kd_po'],'action'=>'RECONCILE',
                'before_data'=>$prior['applied_payload'],'after_data'=>$this->encode($document),'changed_fields'=>$this->encode(['reason'=>$reason]),
                'actor'=>$this->actor,'created_at'=>date('Y-m-d H:i:s')
            ]));
            if (!$this->db->trans_status()) throw new RuntimeException('Transaksi rekonsiliasi gagal.');
            $this->must($this->db->trans_commit());
            $result=['status'=>true,'message'=>'Perubahan PO diterapkan. Nilai LPB, stok, dan jurnal historis tetap mengikuti dokumen penerimaan.','run_id'=>$this->runId,'http_code'=>200];
            $this->finish('SUCCESS',$result); return $result;
        } catch (Throwable $e) {
            $this->db->trans_rollback();
            $result=['status'=>false,'message'=>$e->getMessage(),'http_code'=>409];
            if ($this->runId) $this->finish('FAILED',$result);
            return $result;
        } finally { $this->db->db_debug=$debug; $this->db->query('SELECT RELEASE_LOCK(?)',[$lockName]); }
    }

    private function validateReconciliation(array $document,$local,$supplier)
    {
        if (!$local || !$supplier) throw new RuntimeException('Identitas PO/supplier belum lengkap.');
        $header=$document['header']; $code=$local['kd_po'];
        if ($this->db->where('kd_po',$code)->count_all_results('tb_tmp_po_received')) throw new RuntimeException('Hapus atau rekonsiliasi draft penerimaan terlebih dahulu.');
        $mappedSupplier=$this->resolveSupplier($document);
        if (strtoupper(trim($header['status']))!=='DONE' || $header['kd_po']!==$code || $header['no_po']!==$local['no_po'] || !$mappedSupplier || (int)$mappedSupplier['id_suplier']!==(int)$local['id_suplier'] || $mappedSupplier['kd_suplier']!==$local['kd_suplier']) {
            throw new RuntimeException('Status, nomor, kode PO, atau supplier berubah. Gunakan alur revisi/unpost LPB dan rekonsiliasi dokumen terlebih dahulu.');
        }
        $quantities=[]; $units=[];
        foreach ($document['details'] as $detail) {
            $key=$detail['kd_barang']; $qty=(float)$detail['qty']; $small=(float)($detail['qty_kecil']??0);
            $quantities[$key]=($quantities[$key]??0)+($small>0?$small:$qty);
            $units[$key][] = strtolower(trim($detail['satuan'])).'|'.number_format($small>0&&$qty>0?$small/$qty:1,6,'.','');
        }
        $received=$this->resultRows($this->db->query('SELECT d.kd_barang,SUM(d.qty_diterima) qty FROM tb_lpb l JOIN tb_lpb_detail d ON d.id_lpb=l.id_lpb WHERE l.kd_po=? GROUP BY d.kd_barang',[$code]),'Validasi qty LPB PO '.$code);
        foreach ($received as $row) {
            $key=$row['kd_barang'];
            if ((float)$row['qty']>($quantities[$key]??0)+0.00001) throw new RuntimeException('Qty sumber lebih kecil dari penerimaan untuk barang '.$key);
            $oldUnits=[];
            foreach ($this->resultRows($this->db->get_where('tbpo_detail_po',['kd_po'=>$code,'kd_barang'=>$key]),'Validasi satuan LPB PO '.$code) as $old) {
                $qty=(float)$old['qty']; $small=(float)$old['qty_kecil'];
                $oldUnits[]=strtolower(trim($old['satuan'])).'|'.number_format($small>0&&$qty>0?$small/$qty:1,6,'.','');
            }
            $a=array_values(array_unique($oldUnits)); $b=array_values(array_unique($units[$key]??[])); sort($a);sort($b);
            if ($a!==$b) throw new RuntimeException('Satuan/konversi barang yang telah diterima berubah: '.$key);
        }
    }

    private function syncAdjustments(array $document, $supplierCode, $code, $sid)
    {
        $discounts=$document['discounts'];
        $prior=$this->findRecord('discounts',$sid);
        if (!$prior || $prior['payload_hash']!==hash('sha256',$this->encode($discounts))) {
            $this->must($this->db->delete('tb_pre_po_diskon_history',['kd_po'=>$code]));
            foreach ($discounts as $discount) {
                $row=$this->normalize_discount_history_row($code,$discount);
                if ($row) { $row['kd_suplier']=$supplierCode; $this->must($this->db->insert('tb_pre_po_diskon_history',$row)); }
            }
        }
        $this->record('discounts',$sid,$code,$discounts,'tb_pre_po_diskon_history',null,'APPLIED');
        $aggregates=[];
        foreach ($document['details'] as $detail) {
            $detail['tax']=$document['header']['tax']??0;
            $detail['kd_suplier']=$supplierCode;
            $row=$this->normalize_invoice_adjustment_row($detail);
            $key=$detail['kd_barang'];
            if (!isset($aggregates[$key])) { $row['source_payload']=''; $aggregates[$key]=$row; }
            else foreach (['qty','total_harga','total_harga_diskon','tax','tax_diskon','grand_total','grand_total_diskon'] as $field) $aggregates[$key][$field]+=$row[$field];
        }
        foreach ($aggregates as $key=>$row) {
            $raw=$row; unset($raw['synced_at'],$raw['source_payload']);
            $row['source_payload']=$this->encode($raw);
            $local=$this->db->get_where('tb_pre_po_invoice_adjustment',['kd_po'=>$code,'kd_barang'=>$key])->row_array();
            $this->write('invoice',$sid.':'.$key,$code,'tb_pre_po_invoice_adjustment','id',$row,$raw,$local);
        }
        foreach ($this->resultRows($this->db->get_where('tb_pre_po_invoice_adjustment',['kd_po'=>$code]),'Membaca adjustment invoice PO '.$code) as $old) {
            if (!isset($aggregates[$old['kd_barang']])) {
                $this->must($this->db->delete('tb_pre_po_invoice_adjustment',['id'=>$old['id']]));
                $this->record('invoice',$sid.':'.$old['kd_barang'],$code,['deleted'=>true],'tb_pre_po_invoice_adjustment',$old['id'],'DELETED');
            }
        }
    }

    private function write($entity,$sid,$code,$table,$primary,array $data,array $raw,$local)
    {
        $data=$this->normalizeStoredValues($table,$data);
        $comparison=$local ? $this->normalizeStoredValues($table,$local) : [];
        if ($local) {
            $delta=[];
            foreach ($data as $key=>$value) {
                if (in_array($key,['synced_at','create_at'],true)) continue;
                $old=$comparison[$key]??null;
                $type=$this->columnTypes[$table][$key]??'';
                $floating=preg_match('/^(double|float)/i',$type);
                $same=($old===null || $value===null)?$old===$value:($floating?(float)$old===(float)$value:(string)$old===(string)$value);
                if (!$same) $delta[$key]=$value;
            }
            if ($delta) $this->must($this->db->where($primary,$local[$primary])->update($table,$delta));
            $id=$local[$primary];
        } else {
            $this->must($this->db->insert($table,$data));
            $id=$this->db->insert_id();
        }
        $recordId=$this->record($entity,$sid,$code,$raw,$table,$id,'APPLIED');
        if ($local && !empty($delta)) {
            $this->must($this->db->insert('tbpo_sync_changes',[
                'record_id'=>$recordId,'run_id'=>$this->runId,'kd_po'=>$code,'action'=>'LOCAL_UPDATE',
                'before_data'=>$this->encode($local),'after_data'=>$this->encode(array_replace($local,$delta)),
                'changed_fields'=>$this->encode(array_keys($delta)),'actor'=>$this->actor,'created_at'=>date('Y-m-d H:i:s')
            ]));
        }
        return $id;
    }

    private function normalizeStoredValues($table, array $values)
    {
        if (!isset($this->columnTypes[$table])) {
            $this->columnTypes[$table]=[];
            foreach ($this->resultRows($this->db->query('SHOW COLUMNS FROM `'.$table.'`'),'Pemeriksaan kolom '.$table) as $column) $this->columnTypes[$table][$column['Field']]=$column['Type'];
        }
        foreach ($values as $field=>&$value) {
            if ($value !== null && preg_match('/^decimal\([0-9]+,([0-9]+)\)/i',$this->columnTypes[$table][$field]??'',$match)) {
                $value=Po_sync_policy::decimal($value,(int)$match[1]);
            }
        }
        unset($value);
        return $values;
    }

    private function findRecord($entity,$sid)
    {
        return $this->db->get_where('tbpo_sync_records',['source_system'=>$this->source,'entity'=>$entity,'source_id'=>(string)$sid])->row_array();
    }

    private function record($entity,$sid,$code,array $payload,$table,$localId,$state)
    {
        $old=$this->findRecord($entity,$sid); $json=$this->encode($payload); $hash=hash('sha256',$json);
        $row=['source_system'=>$this->source,'entity'=>$entity,'source_id'=>(string)$sid,'kd_po'=>$code,
            'local_table'=>$table,'local_id'=>$localId,'payload'=>$json,'payload_hash'=>$hash,'state'=>$state,
            'last_seen_run'=>$this->runId,'updated_at'=>date('Y-m-d H:i:s')];
        if ($state==='APPLIED') $row['applied_payload']=$json;
        $changed=!$old || $old['payload_hash']!==$hash || $old['state']!==$state;
        if ($old) { $this->must($this->db->where('id',$old['id'])->update('tbpo_sync_records',$row)); $id=$old['id']; }
        else { $this->must($this->db->insert('tbpo_sync_records',$row)); $id=$this->db->insert_id(); }
        if ($changed) {
            $action=$state==='APPLIED'?(!$old?'INSERT':($old['state']==='APPLIED'?'UPDATE':'RESOLVED')):$state;
            $before=$old?json_decode($old['payload'],true):[];
            $fields=$this->diffFields($before,$payload);
            $this->must($this->db->insert('tbpo_sync_changes',['record_id'=>$id,'run_id'=>$this->runId,'kd_po'=>$code,
                'action'=>$action,'before_data'=>$old['payload']??null,'after_data'=>$json,'changed_fields'=>$this->encode($fields),
                'actor'=>$this->actor,'created_at'=>date('Y-m-d H:i:s')]));
        }
        return $id;
    }

    private function diffFields(array $before,array $after,$prefix='')
    {
        $result=[];
        foreach (array_unique(array_merge(array_keys($before),array_keys($after))) as $key) {
            $path=$prefix.(string)$key; $a=$before[$key]??null; $b=$after[$key]??null;
            if (is_array($a)&&is_array($b)) $result=array_merge($result,$this->diffFields($a,$b,$path.'.'));
            elseif ($a!==$b) $result[]=$path;
        }
        return $result;
    }

    private function operationalHash(array $document)
    {
        $header=$document['header']; unset($header['create_at']);
        $details=$document['details']; foreach ($details as &$detail) unset($detail['create_at']); unset($detail);
        return hash('sha256',$this->encode([$header,$details,$document['discounts'],$document['supplier']['id_suplier']??null]));
    }

    private function filter($table,array $data,array $exclude=[])
    {
        if (!isset($this->fieldCache[$table])) $this->fieldCache[$table]=array_flip($this->db->list_fields($table));
        $data=array_intersect_key($data,$this->fieldCache[$table]);
        foreach ($exclude as $key) unset($data[$key]);
        if (array_key_exists('tgl_transaksi',$data)) $data['tgl_transaksi']=$this->validDate($data['tgl_transaksi']);
        return $data;
    }

    private function validDate($date)
    {
        if (!is_string($date)||!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/',$date,$match)) return null;
        return checkdate((int)$match[2],(int)$match[3],(int)$match[1])?$date:null;
    }

    private function encode($data)
    {
        $json=json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRESERVE_ZERO_FRACTION);
        if ($json===false) throw new RuntimeException('Data sumber tidak dapat dienkode.');
        return $json;
    }

    private function must($result)
    {
        if ($result===false) { $error=$this->db->error(); throw new RuntimeException('Database integrasi: '.($error['message']??'gagal')); }
    }

    private function finish($status,array $summary)
    {
        $summary['scope_signature']=$this->policy->signature();
        $this->must($this->db->where('id',$this->runId)->update('tbpo_sync_runs',[
            'status'=>$status,'finished_at'=>date('Y-m-d H:i:s'),'summary'=>$this->encode($summary),'message'=>$summary['message']
        ]));
    }
}
