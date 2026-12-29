<?php
defined('BASEPATH') or exit('No direct script access allowed');
require_once APPPATH.'libraries/Po_sync_policy.php';

class M_PoSyncJob extends CI_Model
{
    private $jobName='commercial_po';
    private $source;
    private $token;

    protected function now() { return time(); }
    private function timestamp($value = null) { return gmdate('Y-m-d H:i:s',$value===null?$this->now():$value); }
    private function epoch($value) { return $value ? strtotime($value.' UTC') : 0; }
    private function option($key, $default, $minimum = 1, $maximum = 3600)
    {
        $value=$this->config->item($key);
        return max($minimum,min($maximum,is_numeric($value)?(int)$value:$default));
    }
    protected function createSync()
    {
        $this->load->model('Api/M_PoSync','backendPoSync');
        return $this->backendPoSync;
    }
    protected function createEventSync()
    {
        $this->load->model('Api/M_PoSyncEvent','backendPoSyncEvent');
        return $this->backendPoSyncEvent;
    }
    private function ready()
    {
        if (!$this->db->table_exists('tbpo_sync_job_state')) return false;
        $fields=['source_system','job_name','configuration_signature','state','worker_token','lease_expires_at','heartbeat_at',
            'last_started_at','last_finished_at','last_completed_at','last_success_at','next_run_at','consecutive_failures',
            'last_run_id','last_error_code','last_error','last_result','updated_at'];
        foreach ($fields as $field) if (!$this->db->field_exists($field,'tbpo_sync_job_state')) return false;
        $engine=$this->db->query("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='tbpo_sync_job_state'")->row_array();
        $primary=[];
        foreach ($this->db->query('SHOW INDEX FROM tbpo_sync_job_state')->result_array() as $index) {
            if ($index['Key_name']==='PRIMARY') $primary[(int)$index['Seq_in_index']]=$index['Column_name'];
        }
        ksort($primary);
        return strtoupper($engine['ENGINE']??'')==='INNODB' && array_values($primary)===['source_system','job_name'];
    }
    public function checkReadiness() { return $this->ready(); }
    private function row()
    {
        return $this->db->get_where('tbpo_sync_job_state',['source_system'=>$this->source,'job_name'=>$this->jobName])->row_array();
    }
    private function save(array $values, $owned = false)
    {
        $this->db->where('source_system',$this->source)->where('job_name',$this->jobName);
        if ($owned) $this->db->where('worker_token',$this->token);
        if (!$this->db->update('tbpo_sync_job_state',$values)) throw new RuntimeException('State worker tidak dapat disimpan.');
        // affected_rows boleh nol bila dua heartbeat berada pada detik yang sama.
        if ($owned) {
            $row=$this->row();
            $expected=array_key_exists('worker_token',$values)?$values['worker_token']:$this->token;
            if (!$row || $row['worker_token']!==$expected) throw new RuntimeException('Kepemilikan worker sudah berubah.');
        }
    }
    private function beat($runId, $event, array $statistics)
    {
        $lease=max($this->option('po_worker_lease_seconds',120,30),
            $this->option('po_api_timeout',30)+$this->option('po_worker_batch_seconds',20)+30);
        $this->save(['heartbeat_at'=>$this->timestamp(),'lease_expires_at'=>$this->timestamp($this->now()+$lease),
            'last_run_id'=>$runId,'updated_at'=>$this->timestamp(),
            'last_result'=>json_encode(['event'=>$event,'statistics'=>$statistics])],true);
    }

    public function tick($actor = 'scheduler/cli', $force = false)
    {
        $this->config->load('po_integration');
        if ($this->config->item('po_sync_enabled')!==true) return $this->skip('DISABLED','Sinkronisasi backend dinonaktifkan.');
        $this->source=(string)$this->config->item('po_source_system');
        $mode=strtolower(trim((string)$this->config->item('po_sync_mode')));
        try {
            $policy=new Po_sync_policy($this->source,$this->config->item('po_sync_min_source_id'));
            if (!in_array($mode,['scan','events'],true)) throw new RuntimeException('Mode sinkronisasi PO tidak valid.');
            if ($mode==='scan') Po_sync_policy::requestUrl($this->config->item('po_source_url'),['format'=>'sync']);
            else {
                $eventParts=parse_url((string)$this->config->item('po_event_api_url'));
                $eventPath=rtrim($eventParts['path']??'','/');
                $eventLocal=in_array(strtolower($eventParts['host']??''),['localhost','127.0.0.1','::1'],true);
                if (!$eventParts || !isset($eventParts['scheme'],$eventParts['host']) || !in_array($eventParts['scheme'],['http','https'],true)
                    || ($eventParts['scheme']==='http'&&!$eventLocal) || isset($eventParts['user']) || isset($eventParts['pass'])
                    || isset($eventParts['query']) || isset($eventParts['fragment']) || !preg_match('~/api/v1/po-change-queue$~',$eventPath)
                    || trim((string)$this->config->item('po_api_key'))==='') throw new RuntimeException('URL atau API key antrean event belum valid.');
            }
            if (!$this->ready()) throw new RuntimeException('Migrasi state job tahap 2 belum siap.');
        } catch (Throwable $error) {
            return ['status'=>false,'http_code'=>503,'error_code'=>'CONFIGURATION','job_state'=>'UNCONFIGURED','message'=>$error->getMessage()];
        }
        $signature=hash('sha256',$policy->signature().'|'.$mode.'|'.$this->config->item('po_source_url').'|'.$this->config->item('po_event_api_url'));
        $lockName='ics_po_job_'.sha1($this->db->database.'|'.$this->source);
        $locked=false;
        $claimed=false;
        $this->token=bin2hex(random_bytes(16));
        $debug=$this->db->db_debug;
        $this->db->db_debug=false;
        try {
            $lock=$this->db->query('SELECT GET_LOCK(?,0) acquired',[$lockName]);
            if (!$lock || empty($lock->row_array()['acquired'])) return $this->skip('BUSY','Worker lain sedang berjalan.');
            $locked=true;
            $row=$this->row();
            $same=$row && $row['configuration_signature']===$signature;
            if ($same && $row['state']==='RUNNING' && $this->epoch($row['lease_expires_at'])>$this->now()) {
                return $this->skip('RUNNING','Menunggu lease worker sebelumnya selesai.',$row['lease_expires_at']);
            }
            if (!$force && $same && $row['state']==='PAUSED') return $this->skip('PAUSED','Worker memerlukan pemeriksaan operator.');
            if (!$force && $same && $this->epoch($row['next_run_at'])>$this->now()) return $this->skip($row['state'],'Belum waktunya menjalankan batch berikutnya.',$row['next_run_at']);
            if (!$row) {
                if (!$this->db->insert('tbpo_sync_job_state',['source_system'=>$this->source,'job_name'=>$this->jobName,
                    'configuration_signature'=>$signature,'state'=>'IDLE','updated_at'=>$this->timestamp()])) throw new RuntimeException('Job tidak dapat dibuat.');
                $row=$this->row();
            }
            $failures=$same?(int)$row['consecutive_failures']:0;
            if (!$same) { $row['last_completed_at']=null; $row['last_success_at']=null; }
            $this->save(['configuration_signature'=>$signature,'state'=>'RUNNING','worker_token'=>$this->token,
                'last_started_at'=>$this->timestamp(),'last_finished_at'=>null,'next_run_at'=>null,
                'last_completed_at'=>$row['last_completed_at'],'last_success_at'=>$row['last_success_at'],
                'consecutive_failures'=>$failures,'last_error_code'=>null,'last_error'=>null,'updated_at'=>$this->timestamp()]);
            $claimed=true;
            $this->beat(null,'claimed',[]);
            $sync=$mode==='events'?$this->createEventSync():$this->createSync();
            if ($sync->checkReadiness()) {
                $result=['status'=>false,'http_code'=>503,'retryable'=>false,'error_code'=>'SCHEMA_NOT_READY','message'=>'Struktur integrasi belum lengkap.'];
            } elseif ($mode==='events') {
                $result=$sync->run($actor,function($runId,$event,$statistics) {
                    $this->beat($runId,$event,$statistics);
                });
            } else {
                $result=$sync->run(false,$actor,$this->option('po_worker_batch_seconds',20),function($runId,$event,$statistics) {
                    $this->beat($runId,$event,$statistics);
                });
            }
            return $this->complete($row,$failures,$result);
        } catch (Throwable $error) {
            if ($claimed) {
                try { return $this->complete($row,$failures,['status'=>false,'http_code'=>502,'retryable'=>true,'error_code'=>'WORKER_ERROR','message'=>'Worker mengalami gangguan.']); }
                catch (Throwable $stateError) { /* Lease yang tertinggal akan terlihat sebagai STALLED. */ }
            }
            return ['status'=>false,'http_code'=>503,'job_state'=>'ERROR','error_code'=>'JOB_STORAGE','message'=>'State worker tidak dapat diakses.'];
        } finally {
            if ($locked) $this->db->query('SELECT RELEASE_LOCK(?)',[$lockName]);
            $this->db->db_debug=$debug;
        }
    }

    private function complete(array $previous, $failures, array $result)
    {
        $now=$this->now();
        $interval=strtolower((string)$this->config->item('po_sync_mode'))==='events'
            ? $this->option('po_event_poll_seconds',60,5,3600)
            : $this->option('po_sync_interval',300,1,86400);
        $error=null; $message=null; $state='IDLE'; $next=$now+$interval;
        $lastSuccess=$previous['last_success_at'];
        $lastCompleted=$previous['last_completed_at'];
        if (!empty($result['pending']) && !empty($result['status'])) {
            $state='PENDING'; $next=$now+$this->option('po_worker_continue_seconds',5); $failures=0;
        } elseif (($result['http_code']??0)===409) {
            $state='WAITING'; $next=$now+$this->option('po_retry_base_seconds',60);
            $result['status']=true; $result['skipped_tick']=true;
            $result['message']='Proses lain masih memakai PO; percobaan berikutnya sudah dijadwalkan.';
        } elseif (!empty($result['status']) || (($result['http_code']??0)===207 && empty($result['failed']) && empty($result['ack_pending']))) {
            $failures=0;
            $lastCompleted=$this->timestamp();
            if (!empty($result['status'])) $lastSuccess=$this->timestamp();
            if (!empty($result['blocked']) || !empty($result['conflicts']) || !empty($result['source_missing'])) {
                $state='DEGRADED'; $error='BUSINESS_REVIEW'; $message='Sebagian PO memerlukan pemeriksaan mapping atau konflik.';
            }
        } else {
            $failures=min(1000000,$failures+1);
            $error=substr((string)($result['error_code']??'SYNC_FAILED'),0,64);
            if (isset($result['retryable']) && $result['retryable']===false) {
                $state='PAUSED'; $next=null; $message='Periksa kredensial, kontrak API atau struktur sebelum mencoba kembali.';
            } else {
                $base=$this->option('po_retry_base_seconds',60);
                $maximum=max($base,$this->option('po_retry_max_seconds',900));
                $next=$now+min($maximum,$base*pow(2,min(16,$failures-1)));
                $state=$failures >= $this->option('po_retry_degraded_after',5,1,100)?'DEGRADED':'RETRY';
                $message='Gangguan sementara; percobaan ulang sudah dijadwalkan.';
            }
        }
        // Simpan hitungan operasional saja, tanpa payload transaksi atau pesan server sumber.
        $summary=array_intersect_key($result,array_flip(['status','pending','run_id','inserted','updated','skipped','blocked','failed','conflicts','source_missing','total_fetched','detail_count','claimed','applied','duplicates','acked','ack_pending','http_code']));
        $values=['state'=>$state,'heartbeat_at'=>$this->timestamp(),'lease_expires_at'=>null,'worker_token'=>null,
            'last_finished_at'=>$this->timestamp(),'last_completed_at'=>$lastCompleted,'last_success_at'=>$lastSuccess,
            'next_run_at'=>$next===null?null:$this->timestamp((int)$next),'consecutive_failures'=>$failures,
            'last_run_id'=>$result['run_id']??null,'last_error_code'=>$error,'last_error'=>$message,
            'last_result'=>json_encode($summary),'updated_at'=>$this->timestamp()];
        $this->save($values,true);
        return array_merge($result,['job_state'=>$state,'next_run_at'=>$values['next_run_at'],'consecutive_failures'=>$failures]);
    }

    private function skip($state, $message, $next = null)
    {
        return ['status'=>true,'skipped_tick'=>true,'job_state'=>$state,'next_run_at'=>$next,'message'=>$message,'http_code'=>200,
            'inserted'=>0,'updated'=>0,'skipped'=>0,'blocked'=>0,'failed'=>0,'conflicts'=>0,'pending'=>false];
    }

    public function health()
    {
        $this->config->load('po_integration');
        $this->source=(string)$this->config->item('po_source_system');
        $enabled=$this->config->item('po_sync_enabled')===true;
        $base=['status'=>true,'enabled'=>$enabled,'job_state'=>$enabled?'UNINITIALIZED':'DISABLED','timezone'=>'UTC',
            'checked_at'=>$this->timestamp(),'message'=>$enabled?'Worker belum mencatat heartbeat.':'Sinkronisasi backend dinonaktifkan.'];
        $debug=$this->db->db_debug;
        $this->db->db_debug=false;
        try {
            if (!$this->ready()) return array_merge($base,['job_state'=>'SCHEMA_NOT_READY','message'=>'Struktur monitoring belum siap.']);
            $row=$this->row();
            if (!$row) return $base;
            $view=array_intersect_key($row,array_flip(['state','heartbeat_at','lease_expires_at','last_started_at','last_finished_at',
                'last_completed_at','last_success_at','next_run_at','consecutive_failures','last_run_id','last_error_code','last_error']));
            $state=$enabled?$row['state']:'DISABLED';
            if ($enabled && $row['state']==='RUNNING' && $this->epoch($row['lease_expires_at'])<=$this->now()) $state='STALLED';
            elseif ($enabled && $row['state']!=='PAUSED' && $row['state']!=='RUNNING'
                && $this->now()>max($this->epoch($row['next_run_at']),$this->epoch($row['heartbeat_at']))+$this->option('po_monitor_stale_seconds',180)) $state='STALE';
            $last=json_decode($row['last_result']??'',true);
            $eventStates=[];
            if ($this->config->item('po_sync_mode')==='events' && $this->db->table_exists('tbpo_sync_inbox')) {
                foreach ($this->db->query('SELECT state,COUNT(*) total,MIN(received_at) oldest_received_at FROM tbpo_sync_inbox WHERE source_system=? GROUP BY state',[$this->source])->result_array() as $eventState) {
                    $eventStates[$eventState['state']]=['total'=>(int)$eventState['total'],'oldest_received_at'=>$eventState['oldest_received_at']];
                }
                if ($enabled && $state==='IDLE' && !empty($eventStates['BLOCKED']['total'])) $state='DEGRADED';
                if ($enabled && $state==='IDLE' && !empty($eventStates['APPLIED_PENDING_ACK']['total'])) $state='DEGRADED';
            }
            $message=$row['last_error']?:'Status worker tersedia.';
            if (!$enabled) $message='Sinkronisasi backend dinonaktifkan.';
            elseif ($state==='STALE') $message='Jadwal worker terlambat; periksa scheduler.';
            elseif ($state==='STALLED') $message='Heartbeat worker berhenti; menunggu pemulihan lease.';
            elseif ($state==='DEGRADED' && !empty($eventStates['BLOCKED']['total'])) $message='Inbox masih memiliki event BLOCKED; perbaiki sebab lalu retry pada sumber.';
            elseif ($state==='DEGRADED' && !empty($eventStates['APPLIED_PENDING_ACK']['total'])) $message='Inbox masih menunggu kepastian ACK; periksa lease dan delivery sumber.';
            return array_merge($base,$view,['job_state'=>$state,'last_result'=>is_array($last)?$last:[],'event_states'=>$eventStates,
                'message'=>$message]);
        } catch (Throwable $error) {
            return array_merge($base,['status'=>false,'job_state'=>'UNAVAILABLE','message'=>'Monitoring database tidak tersedia.']);
        } finally { $this->db->db_debug=$debug; }
    }
}
