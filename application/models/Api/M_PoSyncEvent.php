<?php
defined('BASEPATH') or exit('No direct script access allowed');
require_once APPPATH.'libraries/Po_sync_policy.php';

class Po_sync_event_error extends RuntimeException
{
    public $retryable;
    public $reason;

    public function __construct($message, $code = 0, $retryable = true, $reason = 'TRANSIENT')
    {
        parent::__construct($message,(int)$code);
        $this->retryable=(bool)$retryable;
        $this->reason=$reason;
    }
}

class M_PoSyncEvent extends CI_Model
{
    private $source;
    private $baseUrl;
    private $apiKey;
    private $sync;
    private $observer;
    private $statistics;

    protected function createImporter()
    {
        $this->load->model('Api/M_PoSync','eventImporter');
        return $this->eventImporter;
    }

    public function checkReadiness()
    {
        $required=['tbpo_sync_inbox'=>['event_id','source_system','source_po_id','po_version','payload_hash','state'],
            'tbpo_sync_event_state'=>['source_system','source_po_id','applied_version','last_event_id']];
        $missing=[];
        foreach ($required as $table=>$columns) {
            if (!$this->db->table_exists($table)) { $missing[]=$table; continue; }
            foreach ($columns as $column) if (!$this->db->field_exists($column,$table)) $missing[]=$table.'.'.$column;
            $engine=$this->db->query('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?',[$table])->row_array();
            if (strtoupper($engine['ENGINE']??'')!=='INNODB') $missing[]=$table.' (harus InnoDB)';
        }
        foreach (['tbpo_sync_inbox'=>[['event_id'],['source_system','source_po_id','po_version']],
            'tbpo_sync_event_state'=>[['source_system','source_po_id']]] as $table=>$keys) {
            if (!$this->db->table_exists($table)) continue;
            $indexes=[];
            foreach ($this->db->query('SHOW INDEX FROM `'.$table.'`')->result_array() as $index) {
                if ((int)$index['Non_unique']===0 && empty($index['Sub_part'])) $indexes[$index['Key_name']][(int)$index['Seq_in_index']]=$index['Column_name'];
            }
            foreach ($indexes as &$columns) { ksort($columns); $columns=array_values($columns); } unset($columns);
            foreach ($keys as $key) if (!in_array($key,$indexes,true)) $missing[]=$table.' UNIQUE('.implode(',',$key).')';
        }
        return $missing;
    }

    public function run($actor='scheduler/event', $observer=null)
    {
        $this->config->load('po_integration');
        $this->source=(string)$this->config->item('po_source_system');
        $this->baseUrl=rtrim(trim((string)$this->config->item('po_event_api_url')),'/');
        $this->apiKey=trim((string)$this->config->item('po_api_key'));
        $this->observer=$observer;
        $this->statistics=['claimed'=>0,'applied'=>0,'duplicates'=>0,'blocked'=>0,'failed'=>0,'acked'=>0,'ack_pending'=>0];
        if ($this->config->item('po_sync_enabled')!==true) return $this->result(false,503,'DISABLED','Sinkronisasi event belum diaktifkan.',false);
        try {
            $policy=new Po_sync_policy($this->source,$this->config->item('po_sync_min_source_id'));
            $this->validateBaseUrl($this->baseUrl);
            if ($this->apiKey==='') throw new Po_sync_event_error('Kunci API consumer belum dikonfigurasi.',0,false,'INVALID_PAYLOAD');
            if ($missing=$this->checkReadiness()) throw new Po_sync_event_error('Struktur inbox belum siap: '.implode(', ',$missing),0,false,'INVALID_PAYLOAD');
            $this->sync=$this->createImporter();
            if ($missing=$this->sync->checkReadiness()) throw new Po_sync_event_error('Struktur importer belum siap: '.implode(', ',$missing),0,false,'INVALID_PAYLOAD');
            unset($policy);
        } catch (Po_sync_event_error $error) {
            return $this->result(false,503,'EVENT_CONFIGURATION',$error->getMessage(),$error->retryable);
        } catch (Throwable $error) {
            return $this->result(false,503,'EVENT_CONFIGURATION','Konfigurasi API antrean tidak valid.',false);
        }

        $lockName='ics_po_sync_'.sha1($this->db->database);
        $lock=$this->db->query('SELECT GET_LOCK(?,0) acquired',[$lockName])->row_array();
        if (empty($lock['acquired'])) return $this->result(false,409,'IMPORTER_BUSY','Importer PO atau penerimaan sedang berjalan.',true);
        $debug=$this->db->db_debug;
        $this->db->db_debug=false;
        $runId=null;
        try {
            // Claim berlangsung tanpa transaksi PO; jaringan tidak menahan lock row operasional.
            // Claim satu per satu agar lease tidak habis saat menunggu event sebelumnya.
            $maximum=max(1,min(100,(int)$this->config->item('po_event_max_per_run')?:1));
            $deadline=microtime(true)+max(1,min(60,(int)$this->config->item('po_worker_batch_seconds')?:20));
            $full=false;
            while ($this->statistics['claimed']<$maximum) {
                $claim=$this->request('claim',['limit'=>1]);
                $events=$claim['data']??null;
                if (!is_array($events) || count($events)>1) throw new Po_sync_event_error('Respons claim tidak sesuai kontrak.',0,false,'INVALID_PAYLOAD');
                if (!$events) { $full=false; break; }
                $this->statistics['claimed']++;
                if (!$runId) $runId=$this->sync->beginEventRun($actor);
                $event=reset($events);
                $this->observe($runId,'event_received');
                $settlement=$this->processEvent($event,$runId);
                $this->statistics[$settlement]++;
                $this->observe($runId,'event_finished');
                $full=true;
                if ($this->statistics['failed'] || $this->statistics['ack_pending'] || microtime(true)>=$deadline) break;
            }
            if (!$runId) return $this->result(true,200,null,'Tidak ada event PO yang siap diproses.',false);
            $runStatus=($this->statistics['blocked']||$this->statistics['failed']||$this->statistics['ack_pending'])?'PARTIAL':'SUCCESS';
            $this->sync->finishEventRun($this->statistics,$runStatus);
            $status=$this->statistics['failed']===0 && $this->statistics['ack_pending']===0;
            return array_merge($this->statistics,['status'=>$status,'http_code'=>$status?200:207,'run_id'=>$runId,'pending'=>$full,
                'retryable'=>!$status,'error_code'=>$status?null:'EVENT_PARTIAL','message'=>$status?'Batch event PO selesai.':'Sebagian event perlu retry atau pemeriksaan.']);
        } catch (Po_sync_event_error $error) {
            if ($runId) { try { $this->sync->finishEventRun($this->statistics,'FAILED'); } catch (Throwable $ignored) {} }
            return $this->result(false,$error->getCode()?:502,'EVENT_TRANSPORT',$error->getMessage(),$error->retryable);
        } catch (Throwable $error) {
            log_message('error','Worker event PO: '.$error->getMessage());
            if ($runId) { try { $this->sync->finishEventRun($this->statistics,'PARTIAL'); } catch (Throwable $ignored) {} }
            return array_merge($this->statistics,['status'=>false,'http_code'=>502,'run_id'=>$runId,'pending'=>false,
                'error_code'=>'EVENT_WORKER','retryable'=>true,'message'=>'Worker event PO mengalami gangguan.']);
        } finally {
            $this->db->db_debug=$debug;
            $this->db->query('SELECT RELEASE_LOCK(?)',[$lockName]);
        }
    }

    private function processEvent($event,$runId)
    {
        try { $event=$this->validateEvent($event); }
        catch (Po_sync_event_error $error) {
            if (is_array($event) && isset($event['event_id'],$event['lease_token'],$event['po_version'])) {
                $this->settleRemote($event,'nack',$error->reason);
            }
            return 'failed';
        }
        $eventId=$event['event_id'];
        $document=$event['document'];
        $hash=hash('sha256',json_encode($document,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRESERVE_ZERO_FRACTION));
        $duplicate=false;
        $blockedReason=null;
        $this->db->trans_begin();
        try {
            $inbox=$this->db->query('SELECT * FROM tbpo_sync_inbox WHERE event_id=? FOR UPDATE',[$eventId])->row_array();
            if ($inbox && ($inbox['payload_hash']!==$hash || $inbox['source_system']!==$event['source_system']
                || (string)$inbox['source_po_id']!==(string)$event['source_po_id'] || (string)$inbox['po_version']!==(string)$event['po_version'])) {
                throw new Po_sync_event_error('Event ID pernah tercatat dengan isi berbeda.',409,false,'CONFLICT');
            }
            $sameVersion=$this->db->query('SELECT event_id FROM tbpo_sync_inbox WHERE source_system=? AND source_po_id=? AND po_version=? FOR UPDATE',
                [$event['source_system'],$event['source_po_id'],$event['po_version']])->row_array();
            if ($sameVersion && $sameVersion['event_id']!==$eventId) throw new Po_sync_event_error('Versi sumber sudah memiliki event ID lain.',409,false,'CONFLICT');
            if ($inbox && in_array($inbox['state'],['APPLIED_PENDING_ACK','ACKED'],true)) {
                $duplicate=true;
            } else {
                if (!$inbox) {
                    $this->must($this->db->insert('tbpo_sync_inbox',['event_id'=>$eventId,'source_system'=>$event['source_system'],
                        'source_po_id'=>$event['source_po_id'],'po_version'=>$event['po_version'],'event_type'=>$event['event_type'],
                        'schema_version'=>$event['schema_version'],'payload_hash'=>$hash,'state'=>'RECEIVED','run_id'=>$runId,
                        'received_at'=>$this->stamp(),'attempt_count'=>1,'updated_at'=>$this->stamp()]));
                } else {
                    $this->must($this->db->query("UPDATE tbpo_sync_inbox SET state='RECEIVED',run_id=?,attempt_count=attempt_count+1,
                        last_error_code=NULL,last_error=NULL,updated_at=? WHERE event_id=?",[$runId,$this->stamp(),$eventId]));
                }
                $this->must($this->db->query('INSERT INTO tbpo_sync_event_state(source_system,source_po_id,applied_version,updated_at) VALUES(?,?,0,?) ON DUPLICATE KEY UPDATE source_po_id=VALUES(source_po_id)',
                    [$event['source_system'],$event['source_po_id'],$this->stamp()]));
                $state=$this->db->query('SELECT * FROM tbpo_sync_event_state WHERE source_system=? AND source_po_id=? FOR UPDATE',
                    [$event['source_system'],$event['source_po_id']])->row_array();
                $applied=(int)$state['applied_version'];
                if ((int)$event['po_version']<=$applied) {
                    throw new Po_sync_event_error('Versi event sudah dilampaui oleh state ERP.',409,false,'CONFLICT');
                }
                if ((int)$event['po_version']!==$applied+1) throw new Po_sync_event_error('Versi event belum berurutan; menunggu versi sebelumnya.',409,true,'TRANSIENT');
                $result=$this->sync->applyEventDocument($document,$event['event_type']);
                if ($result==='conflicts') {
                    $blockedReason='CONFLICT';
                    $this->must($this->db->where('event_id',$eventId)->update('tbpo_sync_inbox',['state'=>'BLOCKED','last_error_code'=>'ERP_CONFLICT',
                        'last_error'=>'PO memiliki penerimaan atau konflik operasional.','updated_at'=>$this->stamp()]));
                } else {
                    $this->must($this->db->where('source_system',$event['source_system'])->where('source_po_id',$event['source_po_id'])->update('tbpo_sync_event_state',
                        ['applied_version'=>$event['po_version'],'last_event_id'=>$eventId,'updated_at'=>$this->stamp()]));
                    $this->must($this->db->where('event_id',$eventId)->update('tbpo_sync_inbox',['state'=>'APPLIED_PENDING_ACK','applied_at'=>$this->stamp(),
                        'run_id'=>$runId,'last_error_code'=>null,'last_error'=>null,'updated_at'=>$this->stamp()]));
                }
            }
            if (!$this->db->trans_status()) throw new RuntimeException('Transaksi inbox PO gagal.');
            $this->must($this->db->trans_commit());
        } catch (Po_sync_event_error $error) {
            $this->db->trans_rollback();
            if (isset($document) && is_array($document)) $this->sync->recordVisibleResult($document,$error->getMessage());
            if ($error->reason==='CONFLICT') {
                $this->settleRemote($event,'nack','CONFLICT');
                return 'blocked';
            }
            if ($error->retryable) {
                $this->settleRemote($event,'nack','TRANSIENT');
                return 'failed';
            }
            $this->settleRemote($event,'nack',$error->reason);
            return 'failed';
        } catch (Po_sync_blocked $error) {
            $this->db->trans_rollback();
            $reason=preg_match('/supplier|mapping|barang|resolusi/i',$error->getMessage())?'MAPPING':'CONFLICT';
            $this->storeBlocked($event,$hash,$runId,'PO_BLOCKED',$error->getMessage());
            $this->sync->recordVisibleResult($document,$error->getMessage());
            $this->settleRemote($event,'nack',$reason);
            return 'blocked';
        } catch (Throwable $error) {
            $this->db->trans_rollback();
            log_message('error','Penerapan event PO gagal '.$eventId.': '.$error->getMessage());
            $this->settleRemote($event,'nack','TRANSIENT');
            return 'failed';
        }
        if ($blockedReason) {
            $this->settleRemote($event,'nack',$blockedReason);
            return 'blocked';
        }
        try {
            $this->settleRemote($event,'ack');
            $this->must($this->db->where('event_id',$eventId)->update('tbpo_sync_inbox',['state'=>'ACKED','acked_at'=>$this->stamp(),
                'last_error_code'=>null,'last_error'=>null,'updated_at'=>$this->stamp()]));
            $this->statistics['acked']++;
        } catch (Throwable $error) {
            log_message('error','ACK event PO tertunda '.$eventId.': '.$error->getMessage());
            $this->statistics['ack_pending']++;
        }
        return $duplicate?'duplicates':'applied';
    }

    private function validateEvent($event)
    {
        if (!is_array($event) || !preg_match('/^[a-f0-9]{32}$/D',(string)($event['event_id']??''))
            || !preg_match('/^[a-f0-9]{32}$/D',(string)($event['lease_token']??''))
            || ($event['source_system']??'')!==$this->source || Po_sync_policy::positiveId($event['source_po_id']??null)===null
            || Po_sync_policy::positiveId($event['po_version']??null)===null || (int)($event['schema_version']??0)!==3
            || !in_array($event['event_type']??'', ['PO_READY','PO_CHANGED','PO_REVOKED','PO_DELETED'],true)
            || !is_array($event['document']??null) || !is_array($event['document']['header']??null)
            || !is_array($event['document']['details']??null) || !is_array($event['document']['discounts']??null)
            || (string)($event['document']['header']['id_po']??'')!==(string)$event['source_po_id']) {
            throw new Po_sync_event_error('Payload event PO tidak valid.',422,false,'INVALID_PAYLOAD');
        }
        return $event;
    }

    private function storeBlocked(array $event,$hash,$runId,$code,$message)
    {
        $this->db->trans_begin();
        try {
            $existing=$this->db->query('SELECT event_id FROM tbpo_sync_inbox WHERE event_id=? FOR UPDATE',[$event['event_id']])->row_array();
            if ($existing) $this->must($this->db->where('event_id',$event['event_id'])->update('tbpo_sync_inbox',['state'=>'BLOCKED','run_id'=>$runId,
                'last_error_code'=>$code,'last_error'=>$message,'updated_at'=>$this->stamp()]));
            else $this->must($this->db->insert('tbpo_sync_inbox',['event_id'=>$event['event_id'],'source_system'=>$event['source_system'],
                'source_po_id'=>$event['source_po_id'],'po_version'=>$event['po_version'],'event_type'=>$event['event_type'],
                'schema_version'=>$event['schema_version'],'payload_hash'=>$hash,'state'=>'BLOCKED','run_id'=>$runId,
                'received_at'=>$this->stamp(),'attempt_count'=>1,'last_error_code'=>$code,'last_error'=>$message,'updated_at'=>$this->stamp()]));
            if (!$this->db->trans_status()) throw new RuntimeException('Inbox blocked gagal disimpan.');
            $this->must($this->db->trans_commit());
        } catch (Throwable $error) { $this->db->trans_rollback(); throw $error; }
    }

    private function settleRemote(array $event,$action,$reason=null)
    {
        $body=['event_id'=>$event['event_id'],'lease_token'=>$event['lease_token'],'po_version'=>$event['po_version']];
        if ($action==='nack') $body['reason']=$reason?:'TRANSIENT';
        return $this->request($action,$body);
    }

    protected function request($action,array $body)
    {
        $url=$this->baseUrl.'/'.$action;
        $handle=curl_init($url);
        curl_setopt_array($handle,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>5,
            CURLOPT_TIMEOUT=>max(5,min(60,(int)$this->config->item('po_api_timeout')?:30)),CURLOPT_POST=>true,
            CURLOPT_HTTPHEADER=>['Accept: application/json','Content-Type: application/json','X-API-Key: '.$this->apiKey],
            CURLOPT_POSTFIELDS=>json_encode($body,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)]);
        $response=curl_exec($handle);$status=(int)curl_getinfo($handle,CURLINFO_HTTP_CODE);$network=curl_error($handle);curl_close($handle);
        $data=json_decode((string)$response,true);
        if ($network || $status!==200 || !is_array($data) || empty($data['status'])) {
            $retryable=$network!=='' || in_array($status,[408,425,429],true) || $status>=500 || $status===0;
            throw new Po_sync_event_error('API antrean PO gagal (HTTP '.$status.').',$status,$retryable,$retryable?'TRANSIENT':'INVALID_PAYLOAD');
        }
        return $data;
    }

    private function validateBaseUrl($url)
    {
        $parts=parse_url($url);
        $path=rtrim($parts['path']??'','/');
        $local=in_array(strtolower($parts['host']??''),['localhost','127.0.0.1','::1'],true);
        if (!$parts || !isset($parts['scheme'],$parts['host']) || !in_array($parts['scheme'],['http','https'],true)
            || ($parts['scheme']==='http'&&!$local) || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])
            || !preg_match('~/api/v1/po-change-queue$~',$path)) throw new RuntimeException('URL API event PO tidak sesuai kontrak.');
    }

    private function observe($runId,$event)
    {
        if (is_callable($this->observer)) call_user_func($this->observer,$runId,$event,$this->statistics);
    }
    private function stamp() { return gmdate('Y-m-d H:i:s'); }
    private function must($result) { if ($result===false) throw new RuntimeException('Penyimpanan event PO gagal.'); }
    private function result($status,$code,$error,$message,$retryable)
    {
        return array_merge($this->statistics,['status'=>$status,'http_code'=>$code,'run_id'=>null,'pending'=>false,
            'error_code'=>$error,'retryable'=>$retryable,'message'=>$message]);
    }
}
