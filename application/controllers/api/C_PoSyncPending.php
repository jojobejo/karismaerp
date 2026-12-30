<?php
defined('BASEPATH') or exit('No direct script access allowed');
class C_PoSyncPending extends CI_Controller
{
    private function admin()
    {
        return strtolower(trim((string)$this->session->userdata('username')))==='admin';
    }

    public function detail()
    {
        $this->load->library('permission');
        if (!$this->permission->guard_menu('data_po','view')) return;
        $this->load->model('Api/M_PoSyncPending');
        $code=trim((string)$this->input->get('kd_po'));
        $rows=$this->M_PoSyncPending->pending($code);
        if (!$rows) { show_404(); return; }
        $issue=$rows[0]; $isAdmin=$this->admin(); $preview=null; $notice=''; $error='';
        $this->config->load('po_integration');
        $source=(string)$this->config->item('po_source_system');
        $header=$issue['document']['header'];
        $supplier=$issue['document']['supplier']??[];
        $managed=$this->db->get_where('tbpo_sync_managed_po',['source_system'=>$source,'source_po_id'=>(string)$header['id_po']])->row_array();
        $suppliers=$isAdmin?$this->db->select('id,id_suplier,kd_suplier,nama_suplier')->order_by('kd_suplier')->get('tbpo_suplier')->result_array():[];
        if (!$this->session->userdata('po_repair_nonce')) $this->session->set_userdata('po_repair_nonce',bin2hex(random_bytes(32)));
        $nonce=$this->session->userdata('po_repair_nonce');
        if (strtoupper($this->input->method())==='POST') {
            if (!$isAdmin || !$this->permission->can_menu('data_po','edit') || !hash_equals($nonce,(string)$this->input->post('repair_nonce'))) { show_error('Perbaikan hanya untuk akun admin dengan izin edit dan sesi yang valid.',403); return; }
            try {
                $this->load->model('Api/M_PoSyncMaintenance');
                if ($this->input->post('action')==='apply') {
                    $pending=$this->session->userdata('po_repair_preview');
                    $this->session->unset_userdata('po_repair_preview');
                    if (!$pending || $pending['code']!==$code || $pending['expires']<time()) throw new RuntimeException('Preview tidak tersedia atau kedaluwarsa. Buat preview kembali.');
                    $this->M_PoSyncMaintenance->execute($pending['plan'],$pending['digest'],(string)$this->session->userdata('username'));
                    $notice='Perbaikan metadata tersimpan dan diaudit. PO tetap perlu divalidasi pada sinkronisasi berikutnya. Gunakan Refresh sinkronisasi; jika event tertahan, operator perlu menjalankan retry event.';
                    $this->session->set_userdata('po_repair_nonce',bin2hex(random_bytes(32)));
                    $nonce=$this->session->userdata('po_repair_nonce');
                } else {
                    $plan=['source_system'=>$source,'reason'=>trim((string)$this->input->post('reason')),'mappings'=>[],'scopes'=>[]];
                    if (strlen($plan['reason'])<3) throw new RuntimeException('Tuliskan alasan pemeriksaan minimal 3 karakter.');
                    if ($this->input->post('repair_mapping')) {
                        $local=$this->db->get_where('tbpo_suplier',['id'=>(int)$this->input->post('local_supplier_id')])->row_array();
                        if (!$local || empty($supplier['id_suplier'])) throw new RuntimeException('Supplier sumber/tujuan belum lengkap. Perbaiki identitas sumber melalui Digital PO.');
                        $plan['mappings'][]=['source_supplier_id'=>(string)$supplier['id_suplier'],'source_supplier_code'=>$supplier['kd_suplier'],
                            'local_supplier_id'=>(int)$local['id'],'expected_local_transaction_id'=>$local['id_suplier'],'expected_local_code'=>$local['kd_suplier'],'replace_resolution'=>$this->input->post('repair_resolution')==='1'];
                    }
                    if ($this->input->post('repair_resolution') && !$this->input->post('repair_mapping')) throw new RuntimeException('Pilih perbaikan mapping dan supplier tujuan untuk mengubah resolusi kode.');
                    if ($this->input->post('repair_scope')) {
                        if (!$managed) throw new RuntimeException('Rekam kelolaan tidak tersedia; adopsi otomatis ditolak.');
                        $plan['scopes'][]=['source_po_id'=>(string)$header['id_po'],'kd_po'=>$header['kd_po'],'expected_old_signature'=>$managed['scope_signature']];
                    }
                    if (!$plan['mappings'] && !$plan['scopes']) throw new RuntimeException('Pilih tindakan perbaikan yang telah diperiksa.');
                    $preview=$this->M_PoSyncMaintenance->execute($plan);
                    $this->session->set_userdata('po_repair_preview',['code'=>$code,'plan'=>$plan,'digest'=>$preview['approval_digest'],'expires'=>time()+600]);
                }
            } catch (Throwable $e) { $error=$e->getMessage(); }
        }
        $resolutions=[]; $selectedSupplierId='';
        if ($isAdmin) {
            foreach ($this->db->get('tbpo_supplier_code_resolution')->result_array() as $row) $resolutions[$row['kd_suplier']]=$row['supplier_id'];
            $mapping=$this->db->get_where('tbpo_sync_supplier_map',['source_system'=>$source,'source_supplier_id'=>(string)($supplier['id_suplier']??''),'is_active'=>1])->row_array();
            $selectedSupplierId=(string)($this->input->post('local_supplier_id')??$mapping['local_supplier_id']??'');
        }
        $this->load->view('partial/main/header',['page_title'=>'Detail PO perlu perbaikan']);
        $this->load->view('content/logistik/ics/po_sync_pending_detail',compact('issue','header','supplier','suppliers','managed','isAdmin','nonce','preview','notice','error','code','resolutions','selectedSupplierId'));
        $this->load->view('partial/main/footer');
    }
}
