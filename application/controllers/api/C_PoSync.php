<?php
defined('BASEPATH') or exit('No direct script access allowed');

class C_PoSync extends CI_Controller
{
    public function preflight($remote = null)
    {
        if (!is_cli()) { show_404(); return; }
        $this->config->load('po_integration');
        $this->load->model('Api/M_PoSync');
        $this->load->model('Api/M_PoSyncEvent');
        $this->load->model('Api/M_PoSyncJob');
        require_once APPPATH.'libraries/Po_sync_readiness.php';
        $debug=$this->db->db_debug; $this->db->db_debug=false;
        try {
            $result=(new Po_sync_readiness())->inspect($this->db,$this->config->config,$this->M_PoSync,
                $this->M_PoSyncEvent,$this->M_PoSyncJob,$remote==='remote');
        } catch (Throwable $error) { $result=['status'=>false,'mutates_po'=>false,'errors'=>['PREFLIGHT_FAILED'],'warnings'=>[]]; }
        finally { $this->db->db_debug=$debug; }
        echo json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE).PHP_EOL;
        if (!$result['status']) exit(1);
    }

    public function poll()
    {
        $this->load->library('permission');
        if (!$this->permission->guard_menu('data_po','view')) return;
        if (strtoupper($this->input->method())!=='POST') {
            $this->output->set_status_header(405)->set_content_type('application/json')
                ->set_output(json_encode(['status'=>false,'message'=>'Gunakan POST.']));
            return;
        }
        $this->config->load('po_integration');
        if (!$this->config->item('po_auto_sync') || $this->config->item('po_sync_enabled') !== true) {
            $result=['status'=>true,'message'=>'Sinkronisasi otomatis dinonaktifkan.','http_code'=>200];
        } else {
            // Polling hanya membaca status; scheduler backend yang memproses antrean.
            $this->load->model('Api/M_PoSyncJob');
            $health=$this->M_PoSyncJob->health();
            $result=array_merge($health['last_result']??[],['status'=>$health['status'],'http_code'=>200,
                'message'=>$health['message'],'job_state'=>$health['job_state'],'run_id'=>$health['last_run_id']??null,
                'pending'=>false,'sync_time'=>$health['last_finished_at']??null]);
        }
        $result['csrf_name']=$this->security->get_csrf_token_name();
        $result['csrf_hash']=$this->security->get_csrf_hash();
        $this->output->set_status_header($result['http_code'])->set_content_type('application/json')
            ->set_output(json_encode($result,JSON_UNESCAPED_UNICODE));
    }

    public function verify()
    {
        if (!is_cli()) { show_404(); return; }
        set_time_limit(0);
        $this->load->model('Api/M_PoSync');
        require APPPATH . '../scripts/po_sync_test_suite.php';
        try { (new PoSyncTestSuite($this))->run($this->M_PoSync); }
        catch (Throwable $e) { fwrite(STDERR,$e->getMessage().PHP_EOL.$e->getTraceAsString().PHP_EOL); exit(1); }
    }

    public function verify_hosting()
    {
        if (!is_cli()) { show_404(); return; }
        $this->load->model('Api/M_PoSync');
        require APPPATH.'../scripts/po_hosting_test_suite.php';
        try { (new PoHostingTestSuite($this))->run($this->M_PoSync); }
        catch (Throwable $error) { fwrite(STDERR,$error->getMessage().PHP_EOL); exit(1); }
    }

    public function verify_live()
    {
        if (!is_cli()) { show_404(); return; }
        set_time_limit(0);
        $this->load->model('Api/M_PoSync');
        require APPPATH.'../scripts/po_live_sync_test.php';
        try { verifyLivePoSync($this,$this->M_PoSync); }
        catch(Throwable $e) { fwrite(STDERR,$e->getMessage().PHP_EOL); exit(1); }
    }

    public function adopt_legacy()
    {
        if (!is_cli()) { show_404(); return; }
        $this->load->model('Api/M_PoSync');
        require APPPATH.'../scripts/po_adopt_legacy.php';
        adoptLegacyPo($this,$this->M_PoSync);
    }

    public function run()
    {
        if (!is_cli()) { show_404(); return; }
        set_time_limit(0);
        $this->load->model('Api/M_PoSyncJob');
        $result=$this->M_PoSyncJob->tick('scheduler/cli');
        echo json_encode($result,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT).PHP_EOL;
        if (!$result['status']) exit(1);
    }

    public function refresh()
    {
        $this->load->library('permission');
        if (!$this->permission->guard_menu('data_po','edit')) return;
        if (strtoupper($this->input->method())!=='POST') {
            $this->output->set_status_header(405)->set_content_type('application/json')
                ->set_output(json_encode(['status'=>false,'message'=>'Gunakan POST.']));
            return;
        }
        $this->load->model('Api/M_PoSync');
        try {
            // Refresh penuh membaca API sumber dengan cursor dan importer idempoten yang tersedia.
            $result=$this->M_PoSync->run(false,(string)($this->session->userdata('username')?:'manual-refresh'));
        } catch (Throwable $error) {
            log_message('error','Refresh sinkronisasi PO: '.$error->getMessage());
            $result=['status'=>false,'http_code'=>500,'message'=>'Refresh PO gagal. Periksa riwayat sinkronisasi sebelum mengulang.'];
        }
        $result['csrf_name']=$this->security->get_csrf_token_name();
        $result['csrf_hash']=$this->security->get_csrf_hash();
        $this->output->set_status_header($result['http_code']??($result['status']?200:500))
            ->set_content_type('application/json')->set_output(json_encode($result,JSON_UNESCAPED_UNICODE));
    }

    // Pengguna Data PO dapat meminta importer berjalan tanpa mengakses rincian perbaikan admin.
    public function refresh_data()
    {
        $this->load->library('permission');
        if (!$this->permission->guard_menu('data_po','view')) return;
        if (strtoupper($this->input->method())!=='POST') {
            $this->output->set_status_header(405)->set_content_type('application/json')
                ->set_output(json_encode(['status'=>false,'message'=>'Gunakan POST.']));
            return;
        }
        $message='Sinkronisasi PO belum berhasil. Silakan hubungi admin.';
        $ok=false; $pending=false; $httpCode=200;
        try {
            $this->load->model('Api/M_PoSync');
            $result=$this->M_PoSync->run(false,(string)($this->session->userdata('username')?:'refresh-data'));
            $pending=!empty($result['status']) && !empty($result['pending']);
            $ok=!empty($result['status']);
            if (!$pending) {
                $this->load->model('Api/M_PoSyncPending');
                $ok=$ok && empty($result['blocked']) && empty($result['failed']) && empty($result['conflicts'])
                    && empty($result['needs_mapping']) && empty($result['source_missing']) && !$this->M_PoSyncPending->pending();
            }
            $httpCode=(int)($result['http_code']??200);
            if ($ok) $message=$pending?'Sinkronisasi PO sedang berjalan…':'Data PO berhasil diperbarui.';
        } catch (Throwable $error) {
            log_message('error','Refresh data PO: '.$error->getMessage());
            $httpCode=500;
        }
        $this->output->set_status_header($httpCode)->set_content_type('application/json')->set_output(json_encode([
            'status'=>$ok,'pending'=>$pending,'message'=>$message,
            'csrf_name'=>$this->security->get_csrf_token_name(),'csrf_hash'=>$this->security->get_csrf_hash()
        ],JSON_UNESCAPED_UNICODE));
    }

    public function resume()
    {
        if (!is_cli()) { show_404(); return; }
        $this->load->model('Api/M_PoSyncJob');
        $result=$this->M_PoSyncJob->tick('operator/cli-resume',true);
        echo json_encode($result,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT).PHP_EOL;
        if (!$result['status']) exit(1);
    }

    public function status()
    {
        if (!is_cli()) {
            $this->load->library('permission');
            if (!$this->permission->guard_menu('data_po','view')) return;
            if (strtoupper($this->input->method())!=='GET') { show_error('Gunakan GET.',405); return; }
        }
        $this->load->model('Api/M_PoSyncJob');
        $result=$this->M_PoSyncJob->health();
        if (is_cli()) { echo json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE).PHP_EOL; return; }
        $this->output->set_header('Cache-Control: no-store')->set_content_type('application/json')->set_output(json_encode($result,JSON_UNESCAPED_UNICODE));
    }

    public function history()
    {
        $this->load->library('permission');
        if (!$this->permission->guard_menu('data_po','view')) return;
        $recordId=max(0,(int)$this->input->get('record_id'));
        $code=trim((string)$this->input->get('kd_po'));
        $state=trim((string)$this->input->get('state'));
        $offset=max(0,(int)$this->input->get('offset'));
        $this->load->model('Api/M_PoSync');
        $this->config->load('po_integration');
        $this->load->model('Api/M_PoSyncJob');
        $workerHealth=$this->M_PoSyncJob->health();
        $po_auto_sync_enabled=(bool)$this->config->item('po_auto_sync') && $this->config->item('po_sync_enabled') === true;
        $syncError=''; $records=[]; $changes=[]; $runs=[]; $stateCounts=[];
        $debug=$this->db->db_debug;
        $this->db->db_debug=false;
        try {
        $missing=$this->M_PoSync->checkReadiness();
        if ($missing) throw new RuntimeException('Skema integrasi belum siap: '.implode(', ',$missing).'. Terapkan migrasi audit/prefix sesuai panduan upload.');
        $stateCounts=$this->db->select('state, COUNT(*) total',false)->group_start()->where('entity','po')->or_group_start()->where('entity','supplier_issue')->where('state','NEEDS_MAPPING')->group_end()->group_end()->group_by('state')->get('tbpo_sync_records')->result_array();
        $this->db->from('tbpo_sync_records');
        if (!$recordId) $this->db->where('entity',$state==='NEEDS_MAPPING'?'supplier_issue':'po');
        if ($recordId) $this->db->where('id',$recordId);
        if ($code!=='') $this->db->where('kd_po',$code);
        if ($state!=='') $this->db->where('state',$state);
        $records=$this->db->order_by('id','DESC')->limit(50,$recordId ? 0 : $offset)->get()->result_array();
        $changes=[];
        if ($recordId) $changes=$this->db->where('record_id',$recordId)->order_by('id','DESC')->limit(50,$offset)->get('tbpo_sync_changes')->result_array();
        $runs=$this->db->order_by('id','DESC')->limit(20)->get('tbpo_sync_runs')->result_array();
        } catch (Throwable $error) {
            log_message('error','Riwayat sinkronisasi PO: '.$error->getMessage());
            $syncError=isset($missing) && $missing ? $error->getMessage() : 'Riwayat PO belum dapat dimuat. Periksa log PHP dan kesiapan migrasi database integrasi.';
            $records=[]; $changes=[]; $runs=[];
        } finally { $this->db->db_debug=$debug; }
        $canSync=$this->permission->can_menu('data_po','edit');
        $canReconcile=$canSync && $this->canReconcile();
        if (!$this->canViewNominal()) {
            foreach ($records as &$record) {
                foreach (['payload','applied_payload'] as $key) $record[$key]=$this->maskJson($record[$key]);
            }
            unset($record);
            foreach ($changes as &$change) {
                foreach (['before_data','after_data'] as $key) $change[$key]=$this->maskJson($change[$key]);
            }
            unset($change);
        }
        $this->load->view('partial/main/header',['page_title'=>'Riwayat Sinkronisasi PO']);
        $this->load->view('content/logistik/ics/po_sync_history',compact('records','changes','runs','recordId','code','state','offset','canSync','canReconcile','syncError','po_auto_sync_enabled','stateCounts','workerHealth'));
        $this->load->view('partial/main/footer');
    }

    public function reconcile()
    {
        $this->load->library('permission');
        if (!$this->permission->guard_menu('data_po','edit')) return;
        if (strtoupper($this->input->method())!=='POST' || !$this->canReconcile()) {
            $this->output->set_status_header(403)->set_content_type('application/json')->set_output(json_encode(['status'=>false,'message'=>'Rekonsiliasi hanya untuk pengguna Purchasing, Keuangan, atau IT yang berwenang.'])); return;
        }
        $this->load->model('Api/M_PoSync');
        $result=$this->M_PoSync->reconcile((string)$this->input->post('source_id'),(string)$this->input->post('reason'),(string)$this->session->userdata('username'));
        $result['csrf_name']=$this->security->get_csrf_token_name();
        $result['csrf_hash']=$this->security->get_csrf_hash();
        $this->output->set_status_header($result['http_code'])->set_content_type('application/json')->set_output(json_encode($result,JSON_UNESCAPED_UNICODE));
    }

    private function canViewNominal()
    {
        $job=strtoupper(trim((string)$this->session->userdata('jobdesk')));
        $username=strtolower(trim((string)$this->session->userdata('username')));
        $restricted=in_array($job,['ADMLPB','ADMINLOGLPB','ADMLPB2'],true)||in_array($username,['admlpb','adminloglpb','admlpb2'],true);
        return $this->permission->facility('lpb.view_nominal',!$restricted);
    }

    private function canReconcile()
    {
        if (!$this->canViewNominal()) return false;
        $username=strtolower(trim((string)$this->session->userdata('username')));
        if ($username==='admin' || $this->session->userdata('is_admin_dashboard')) return true;
        $department=strtoupper((string)($this->session->userdata('departemen')?:$this->session->userdata('departement')));
        $job=strtoupper(trim((string)$this->session->userdata('jobdesk')));
        return preg_match('/PURCHASING|KEUANGAN|ACCOUNTING|FINANCE/',$department)
            || $department==='IT' || in_array($job,['ADMIN PO','ADMINPO','ADMIN PO ERP','ADMINPURCHASING','ADMINKEU','ADMINIT','IT','PROGRAMMER','DEVELOPMENT'],true);
    }

    private function maskJson($json)
    {
        $data=json_decode((string)$json,true);
        if (!is_array($data)) return $json;
        $mask=function(array $values) use (&$mask) {
            foreach ($values as $key=>&$value) {
                if (is_string($key) && preg_match('/harga|hrg|tax|pajak|diskon|nominal|hpp|margin|rekening|source_payload/i',$key)) $value='[Disembunyikan]';
                elseif (is_array($value)) $value=$mask($value);
            }
            unset($value); return $values;
        };
        return json_encode($mask($data),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    }
}
