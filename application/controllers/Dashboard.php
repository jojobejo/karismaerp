<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Dashboard extends CI_Controller
{

    function __construct()
    {
        parent::__construct();
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
        }

        $this->load->model('M_Dashboard');
    }

    public function index()
    {

        $context = $this->M_Dashboard->current_user_context();
        $data['page_title'] = 'Dashboard';
        $data['dashboard_context'] = $context;
        $data['dashboard_sections'] = $this->M_Dashboard->module_sections($context);
        $data['dashboard_active_key'] = $this->M_Dashboard->default_active_section($context, $data['dashboard_sections']);

        // Ambil notifikasi request revisi harga LPB khusus untuk ADMPNJ & Admin
        $jobdesk = strtoupper((string)($context['jobdesk'] ?? ''));
        $is_admpnj = !empty($context['is_admin']) || in_array($jobdesk, [
            'ADMPNJ',
            'ADMIN PRICELIST & RETUR PENJUALAN',
            'SC',
            'SALESCOUNTER',
            'SALES COUNTER',
            'MT SALES COUNTER',
            'MANAGERSC',
            'MANAGER SALES COUNTER',
            'KADEPSC',
            'MT KADEP KEUANGAN & SALES'
        ], true);
        $data['is_admpnj'] = $is_admpnj;
        $data['lpb_notifications'] = [];
        $data['lpb_notification_count'] = 0;

        if ($is_admpnj) {
            $this->load->model('M_LpbRevisionRequest');
            $data['lpb_notifications'] = $this->M_LpbRevisionRequest->get_active_notifications_for_admpnj();
            $data['lpb_notification_count'] = count($data['lpb_notifications']);
        }

        // Ambil seluruh notifikasi pending approval lintas modul untuk icon lonceng
        $this->load->model('M_ApprovalNotification');
        $notifUser = [
            'id'       => $this->session->userdata('id'),
            'nama'     => $this->session->userdata('nama'),
            'username' => $this->session->userdata('username'),
            'jobdesk'  => strtoupper((string)($context['jobdesk'] ?? $this->session->userdata('jobdesk'))),
            'lv'       => (int)($context['lv'] ?? $this->session->userdata('lv') ?? 1),
        ];
        $approvalNotif = $this->M_ApprovalNotification->get_pending_approvals_for_user($notifUser);
        $data['approval_notifications'] = $approvalNotif['items'];
        $data['approval_notification_count'] = $approvalNotif['total'];

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/dashboard/index.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    /**
     * Redirect SSO ke halaman dashboard/pengajuan aplikasi Laravel Plafon sesuai role user ERP.
     */
    public function plafon_sso()
    {
        $this->load->config('plafon_api');
        $base_url = rtrim((string)$this->config->item('plafon_api_base_url'), '/');
        $secret   = (string)$this->config->item('plafon_sso_secret');

        if ($base_url === '' || $secret === '') {
            $this->session->set_flashdata('error', 'Konfigurasi SSO aplikasi Plafon belum lengkap.');
            redirect('dashboard');
            return;
        }

        $context      = $this->M_Dashboard->current_user_context();
        $erp_username = trim((string)($context['username'] ?? $this->session->userdata('username')));
        $erp_name     = trim((string)($context['nama'] ?? $this->session->userdata('nama')));
        $erp_jobdesk  = strtoupper(trim((string)($context['jobdesk'] ?? $this->session->userdata('jobdesk'))));
        $ts           = time();

        $payload = $erp_username . '|' . $erp_name . '|' . $erp_jobdesk . '|' . $ts;
        $sig     = hash_hmac('sha256', $payload, $secret);

        $query = http_build_query([
            'erp_username' => $erp_username,
            'erp_name'     => $erp_name,
            'erp_jobdesk'  => $erp_jobdesk,
            'ts'           => $ts,
            'sig'          => $sig,
        ]);

        redirect($base_url . '/sso/dashboard?' . $query);
    }
}
