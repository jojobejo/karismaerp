<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * C_ReturPenjualan.php
 *
 * Controller untuk modul Surat Perintah Retur (SPR) / Surat Pengajuan Retur Barang.
 *
 * Alur approval:
 *   SC (buat & submit SPR)
 *     → Manager SC (verifikasi / tolak)
 *       → Admin Retur (cek fisik / tolak)
 *         → Kadep SC (setuju / tolak)
 *           → Logistik (proses / selesai)
 */
class C_ReturPenjualan extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('M_ReturPenjualan');
        $this->load->library(['form_validation', 'session']);
        $this->load->helper(['url', 'form']);

        // Pastikan user sudah login
        if (!$this->session->userdata('username') && !$this->session->userdata('nm_karyawan')) {
            redirect('Auth');
        }

        // Method get_pending_notifications dipanggil secara global oleh footer.php untuk polling notifikasi
        $method = $this->router->fetch_method();
        if ($method === 'get_pending_notifications') {
            return;
        }

        // Batasi akses hanya ke jobdesk yang diperbolehkan di DB
        $jobdesk = strtoupper((string)($this->session->userdata('jobdesk') ?? ''));
        $allowed_jobdesks = [
            'SC', 'SALESCOUNTER', 'SALES COUNTER', 'MT SALES COUNTER',
            'ADMINSC', 'ADMSC', 'ADMIN SALES COUNTER', 'MT ADMIN SALES COUNTER',
            'MANAGERSC', 'MNGSC', 'MANAGER SC', 'MANAGER SALES COUNTER',
            'ADMRETUR', 'ADMSTOCK', 'ADMIN STOCK', 'ADMPNJ', 'ADMIN PRICELIST & RETUR PENJUALAN',
            'KADEPSC', 'KADEPKS', 'MT KADEP KEUANGAN & SALES',
            'KADEPUB', 'KEPALA UNIT BISNIS', 'MT ABM SEED JATIM TIMUR',
            'ADMLPB', 'ADMINLOGLPB', 'ADMIN LPB & GUDANG BENIH',
            'LOGISTIC', 'LOGISTIK', 'MT KADEP LOGISTIK', 'ADMIN GUDANG', 'MT ADMIN LOGISTIK',
            'COLLECTION', 'KOLEKTOR', 'TEAM COLLECTION', 'MT TEAM COLLECTION',
            'KASIR', 'ADMIN', 'SUPER ADMIN', 'SUPERADMIN',
            'MANAGERACC', 'MT MANAGER ACCOUNTING & TAX', 'MT MANAGER KEUANGAN', 'MANAGERTC', 'MNGTC',
            'MANAGERSE', 'MANAGER SALES EXECUTIVE',
            'DIREKTUROP', 'MT DIREKTUR OPERASIONAL',
            'DIREKTURUTAMA', 'DIREKSI', 'DIREKTUR', 'DIREKTUR UTAMA',
            'KIUKEU', 'KEUANGAN', 'ADMIN JURNAL PAJAK', 'ADMIN KEUANGAN',
            'SUPER SALES', 'SUPERSALES'
        ];
        $hasDynamicApproval = $this->M_ReturPenjualan->user_has_any_approval_setting(
            $this->session->userdata('id') ?? $this->session->userdata('id_karyawan') ?? 0,
            $this->session->userdata('username') ?? ''
        );
        $isDirectorAccount = in_array(strtolower(trim((string)$this->session->userdata('username'))), ['direktur1', 'direktur2', 'direktur3'], true);
        if (!in_array($jobdesk, $allowed_jobdesks) && (int)$this->session->userdata('lv') < 99 && !$hasDynamicApproval && !$isDirectorAccount) {
            show_error('Akses ditolak. Anda tidak memiliki izin untuk mengakses modul Retur Penjualan.', 403);
        }
    }

    // ================================================================
    // HELPER — SESSION
    // ================================================================

    private function _getUser()
    {
        $nama = $this->session->userdata('nm_karyawan')
             ?? $this->session->userdata('nama')
             ?? $this->session->userdata('name')
             ?? $this->session->userdata('username')
             ?? 'system';

        $jobdesk = strtoupper((string) ($this->session->userdata('jobdesk') ?? ''));

        return [
            'nama'     => $nama,
            'jobdesk'  => $jobdesk,
            'username' => $this->session->userdata('username') ?? $nama,
            'role'     => $this->session->userdata('role'),
            'lv'       => $this->session->userdata('lv'),
            'is_admin_dashboard' => $this->session->userdata('is_admin_dashboard'),
        ];
    }

    private function _isJobdesk(array $allowed)
    {
        $jobdesk = strtoupper((string) ($this->session->userdata('jobdesk') ?? ''));
        $allowed = array_map('strtoupper', $allowed);
        if (in_array('ADMIN', $allowed, true) && ((int)$this->session->userdata('lv') >= 99 || strtolower((string)$this->session->userdata('username')) === 'admin')) {
            return true;
        }
        return in_array($jobdesk, $allowed, true);
    }

    private function _isAdminUser()
    {
        $jobdesk  = strtoupper(trim((string)($this->session->userdata('jobdesk') ?? '')));
        $username = strtolower(trim((string)($this->session->userdata('username') ?? '')));
        $lv       = (int)$this->session->userdata('lv');
        $role = strtoupper(trim((string)($this->session->userdata('role') ?? '')));
        return $lv >= 99 || $username === 'admin' || !empty($this->session->userdata('is_admin_dashboard'))
            || in_array($jobdesk, ['ADMIN', 'SUPER ADMIN', 'SUPERADMIN'], true)
            || in_array($role, ['ADMIN', 'SUPER ADMIN', 'SUPERADMIN'], true);
    }

    /** Ahmad (MT Manager Accounting & Tax) atau Admin — pemberi approval adjustment retur SPR */
    private function _isManagerAccountingTax()
    {
        if ($this->_isAdminUser()) {
            return true;
        }
        $username = strtolower(trim((string)($this->session->userdata('username') ?? '')));
        $nik      = strtoupper(trim((string)($this->session->userdata('nik') ?? '')));
        $jobdesk  = strtoupper(trim((string)($this->session->userdata('jobdesk') ?? '')));
        return ($username === 'ahmad' || $nik === 'QIU2108265' || in_array($jobdesk, ['MT MANAGER ACCOUNTING & TAX', 'MANAGERACC'], true));
    }

    /** Siapa saja yang berhak mengubah Setting Approval Retur Penjualan */
    private function _canManageApprovalSetting()
    {
        if ($this->_isAdminUser()) {
            return true;
        }
        $jobdesk = strtoupper(trim((string)($this->session->userdata('jobdesk') ?? '')));
        return in_array($jobdesk, [
            'SUPER SALES', 'SUPERSALES',
            'KADEPSC', 'KADEPKS', 'MT KADEP KEUANGAN & SALES',
            'DIREKSI', 'DIREKTUR', 'DIREKTUR UTAMA', 'MT DIREKTUR OPERASIONAL'
        ], true);
    }

    /**
     * Cek peran approval secara dinamis:
     * 1. Admin selalu memiliki akses.
     * 2. Jika role_key sudah di-setting di tb_retur_approval_setting, HANYA user yang terdaftar di sana yang berhak.
     * 3. Jika role_key belum di-setting (kosong), otomatis fallback ke jobdesk/username default.
     */
    private function _hasApprovalRole($roleKey, array $fallbackJobdesks, array $fallbackUsernames = [])
    {
        if ($this->_isAdminUser()) {
            return true;
        }

        $settingsMap = $this->M_ReturPenjualan->get_approval_settings_map();
        $roleKey = strtolower(trim((string)$roleKey));

        // Akun direktur di tb_users dapat menyetujui kedua tahap direktur.
        if (in_array($roleKey, ['dirop', 'dirut'], true)) {
            $username = strtolower(trim((string)($this->session->userdata('username') ?? '')));
            if (in_array($username, ['direktur1', 'direktur2', 'direktur3'], true)) {
                return true;
            }
        }

        if (!empty($settingsMap[$roleKey])) {
            $currentId = (int)($this->session->userdata('id') ?? $this->session->userdata('id_karyawan') ?? 0);
            $currentUsername = strtolower(trim((string)($this->session->userdata('username') ?? '')));

            foreach ($settingsMap[$roleKey] as $entry) {
                if ($currentId > 0 && (int)($entry['user_id'] ?? 0) === $currentId) {
                    return true;
                }
                if ($currentUsername !== '' && strtolower(trim((string)($entry['username'] ?? ''))) === $currentUsername) {
                    return true;
                }
            }
            return false;
        }

        // Fallback default jika belum ada settingan khusus untuk tahap ini
        if (!empty($fallbackUsernames)) {
            $currentUsername = strtolower(trim((string)($this->session->userdata('username') ?? '')));
            if ($currentUsername !== '' && in_array($currentUsername, array_map('strtolower', $fallbackUsernames), true)) {
                return true;
            }
        }
        return $this->_isJobdesk($fallbackJobdesks);
    }

    /** SC / Sales Counter — pembuat SPR */
    private function _isSC()
    {
        return $this->_hasApprovalRole('sc', ['SC', 'SALESCOUNTER', 'SALES COUNTER', 'MT SALES COUNTER', 'ADMIN']);
    }

    /** Koordinator / Manager SC */
    private function _isKoorSC()
    {
        return $this->_hasApprovalRole('koor_sc', ['MANAGERSC', 'MNGSC', 'MANAGER SC', 'MANAGER SALES COUNTER', 'ADMIN']);
    }

    /** Admin Retur (Verifikasi Retur setelah Admin LPB) */
    private function _isAdminStock()
    {
        return $this->_hasApprovalRole('admretur', ['ADMRETUR', 'ADMIN PRICELIST & RETUR PENJUALAN', 'ADMIN']);
    }

    /** Admin Penjualan (Cek SPR setelah Manager SC) */
    private function _isAdmpnj()
    {
        return $this->_hasApprovalRole(
            'admpnj',
            ['ADMPNJ', 'ADMIN PENJUALAN', 'ADMIN PRICELIST & RETUR PENJUALAN', 'ADMIN'],
            ['quri']
        );
    }

    /** Kepala Departemen SC / Keuangan & Sales */
    private function _isKadepSC()
    {
        return $this->_hasApprovalRole('kadep_sc', ['KADEPSC', 'KADEPKS', 'MT KADEP KEUANGAN & SALES', 'KADEPUB', 'KEPALA UNIT BISNIS', 'ADMIN']);
    }

    /** Kadep Unit Bisnis */
    private function _isKadepub()
    {
        return $this->_hasApprovalRole('kadepub', ['KADEPUB', 'KEPALA UNIT BISNIS', 'MT ABM SEED JATIM TIMUR', 'ADMIN']);
    }

    /** Logistik */
    private function _isLogistik()
    {
        $settingsMap = $this->M_ReturPenjualan->get_approval_settings_map();
        if (!empty($settingsMap['logistik'])) {
            return $this->_hasApprovalRole('logistik', []);
        }
        return $this->_isAdmlpb()
            || $this->_hasApprovalRole('logistik', ['LOGISTIC', 'LOGISTIK', 'MT KADEP LOGISTIK', 'ADMIN GUDANG', 'ADMIN'], ['sprlog', 'kurniawan']);
    }

    /** Cek apakah boleh lihat semua SPR (bukan SC biasa) */
    private function _canSeeAll()
    {
        return !$this->_isSC() || $this->_isJobdesk(['ADMIN']);
    }

    private function _denyAccess($msg = 'Anda tidak memiliki akses ke halaman ini.')
    {
        $this->session->set_flashdata('error', $msg);
        $jobdesk = strtoupper((string)($this->session->userdata('jobdesk') ?? ''));
        if ($jobdesk === 'ADMRETUR') {
            redirect('retur_penjualan/retur');
        } else {
            redirect('retur_penjualan');
        }
    }

    private function _normalizeReturnType($type)
    {
        $type = strtolower(trim((string)$type));
        return in_array($type, ['biasa', 'replace', 'service', 'konsinyasi'], true) ? $type : 'biasa';
    }

    private function _getConsignmentWarehouse()
    {
        $warehouse = $this->db
            ->where('id_gudang', 13)
            ->or_like('nama_gudang', 'Konsi')
            ->order_by('id_gudang', 'ASC')
            ->limit(1)
            ->get('tb_gudang')
            ->row_array();

        return $warehouse ?: ['id_gudang' => 13, 'nama_gudang' => 'Gdg. Konsiyasi'];
    }

    // ================================================================
    // INDEX — LIST SPR (SC melihat milik sendiri)
    // ================================================================

    public function index()
    {
        $user   = $this->_getUser();
        
        // ADMRETUR murni tidak melihat daftar SPR (tetapi akun gabungan ADMIN PRICELIST & RETUR PENJUALAN boleh melihat keduanya)
        if ($this->_isJobdesk(['ADMRETUR']) && !$this->_isAdmpnj() && !$this->_isJobdesk(['ADMIN'])) {
            redirect('retur_penjualan/retur');
            return;
        }

        $filter = [
            'date1'       => $this->input->get('date1', true) ?: $this->input->post('date1'),
            'date2'       => $this->input->get('date2', true) ?: $this->input->post('date2'),
            'status'      => $this->input->get('status', true) ?: $this->input->post('status'),
            'kd_customer' => $this->input->get('kd_customer', true) ?: $this->input->post('kd_customer'),
        ];

        // Filter based on active queue for each role (except Admin)
        if ($this->_isAdminUser()) {
            // Admin sistem dapat melihat seluruh antrean approval SPR.
        } elseif ($this->_isSC()) {
            // SC only sees their own
            $filter['create_by'] = $user['nama'];
        } else {
            // Restrict statuses based on role active queues
            $allowed_statuses = [];
            if ($this->_isKoorSC()) {
                $allowed_statuses[] = 'diajukan';
            }
            if ($this->_isKadepub()) {
                $allowed_statuses[] = 'menunggu_kadepub';
            }
            if ($this->_isAdmpnj()) {
                $allowed_statuses[] = 'diverifikasi_koor';
            }
            if ($this->_isKadepSC() || $this->_isKadepub()) {
                $allowed_statuses[] = 'dicek_admretur';
            }
            if ($this->_isLogistik()) {
                $allowed_statuses[] = 'disetujui_kadep';
            }

            if (!empty($allowed_statuses)) {
                if (!empty($filter['status'])) {
                    if (is_array($filter['status'])) {
                        $filter['status'] = array_intersect($filter['status'], $allowed_statuses);
                    } elseif (!in_array($filter['status'], $allowed_statuses)) {
                        $filter['status'] = $allowed_statuses;
                    }
                } else {
                    $filter['status'] = $allowed_statuses;
                }
            } else {
                // Not in any allowed role, show nothing
                $filter['status'] = ['none'];
            }
        }

        $data['page_title']  = 'KARISMA — Retur Penjualan (SPR)';
        $data['spr_list']    = $this->M_ReturPenjualan->get_all_spr($filter);
        $data['customers']   = $this->M_ReturPenjualan->get_customers();
        $data['filter']      = $filter;
        $data['user']        = $user;
        $data['role_flags']  = [
            'is_admin'                => $this->_isAdminUser(),
            'can_manage_setting'      => $this->_canManageApprovalSetting(),
            'is_sc'                   => $this->_isSC(),
            'is_koor'                 => $this->_isKoorSC(),
            'is_admpnj'               => $this->_isAdmpnj(),
            'is_admretur'             => $this->_isAdminStock(),
            'is_kadep'                => $this->_isKadepSC(),
            'is_kadepub'              => $this->_isKadepub(),
            'is_logistik'             => $this->_isLogistik(),
            'is_admlpb'               => $this->_isAdmlpb(),
            'is_collection'           => $this->_isCollection(),
            'is_kasir'                => $this->_isKasir(),
            'is_mngacc'               => $this->_isMngacc(),
            'is_mngse'                => $this->_isMngse(),
            'is_dirop'                => $this->_isDirop(),
            'is_dirut'                => $this->_isDirut(),
        ];

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/retur/spr_list.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    // ================================================================
    // CREATE — Form buat SPR baru (SC)
    // ================================================================

    public function create()
    {
        $user = $this->_getUser();

        // Cek akses: SC atau admin
        if (!$this->_isSC() && !$this->_isKoorSC() && !$this->_isJobdesk(['ADMIN', 'ADMINSC', 'ADMSC', 'ADMIN SALES COUNTER', 'MT ADMIN SALES COUNTER'])) {
            $this->_denyAccess('Hanya SC yang dapat membuat SPR.');
            return;
        }

        $data['page_title']  = 'KARISMA — Buat SPR Baru';
        $jobdesk_raw         = strtoupper((string) ($this->session->userdata('jobdesk') ?? ''));
        $nama_sales_filter   = in_array($jobdesk_raw, ['SC', 'SALESCOUNTER', 'SALES COUNTER', 'MT SALES COUNTER'], true) ? $user['nama'] : null;
        $customers           = $this->M_ReturPenjualan->get_customers($nama_sales_filter);
        // Jika SC ini belum ada customer ter-assign atau user adalah Admin, tampilkan semua customer
        if (empty($customers)) {
            $customers = $this->M_ReturPenjualan->get_customers(null);
        }
        $data['customers']   = $customers;
        $data['user']        = $user;
        $data['no_spr']      = $this->M_ReturPenjualan->generate_no_spr();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/retur/spr_form.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    // ================================================================
    // STORE — Simpan SPR baru
    // ================================================================

    public function store()
    {
        if ($this->input->server('REQUEST_METHOD') !== 'POST') {
            redirect('retur_penjualan/create');
            return;
        }

        $user = $this->_getUser();

        $tanggal      = $this->input->post('tanggal');
        $kd_customer  = $this->input->post('kd_customer');
        $nama_customer= $this->input->post('nama_customer');
        $alamat       = $this->input->post('alamat');
        $nama_sales   = $this->input->post('nama_sales');
        $catatan      = $this->input->post('catatan');
        $as_draft     = $this->input->post('as_draft'); // simpan sbg draft

        // Validasi minimal
        if (empty($tanggal)) {
            $this->session->set_flashdata('error', 'Tanggal wajib diisi.');
            redirect('retur_penjualan/create');
            return;
        }

        // ---- Header SPR ----
        $no_spr  = $this->M_ReturPenjualan->generate_no_spr();
        $status  = $as_draft ? 'draft' : 'diajukan';
        $tipe_retur = $this->_normalizeReturnType($this->input->post('tipe_retur'));
        $is_jagung  = $this->input->post('is_jagung') ? 1 : 0;

        $header = [
            'no_spr'        => $no_spr,
            'tipe_retur'    => $tipe_retur,
            'is_jagung'     => $is_jagung,
            'tanggal'       => $tanggal,
            'kd_customer'   => $kd_customer,
            'nama_customer' => $nama_customer,
            'alamat'        => $alamat,
            'nama_sales'    => $nama_sales,
            'catatan'       => $catatan,
            'status'        => $status,
            'create_by'     => $user['nama'],
            'create_at'     => date('Y-m-d H:i:s'),
        ];

        $id_spr = $this->M_ReturPenjualan->save_spr($header);

        if (!$id_spr) {
            $this->session->set_flashdata('error', 'Gagal menyimpan SPR. Silakan coba lagi.');
            redirect('retur_penjualan/create');
            return;
        }

        // ---- Detail Barang ----
        $this->_saveDetail($id_spr);

        // Record Log
        $this->M_ReturPenjualan->record_log($no_spr, 'spr', $as_draft ? 'create_draft' : 'create_submit', null, $status, $catatan, $user['nama']);

        $msg = $as_draft
            ? "SPR <strong>{$no_spr}</strong> berhasil disimpan sebagai Draft."
            : "SPR <strong>{$no_spr}</strong> berhasil diajukan dan menunggu verifikasi Manager SC.";

        $this->session->set_flashdata('success', $msg);
        redirect('retur_penjualan/detail/' . $id_spr);
    }

    // ================================================================
    // EDIT & UPDATE (Admin Retur)
    // ================================================================

    public function edit($id_spr)
    {
        $spr = $this->M_ReturPenjualan->get_spr($id_spr);
        if (!$spr) {
            $this->session->set_flashdata('error', 'SPR tidak ditemukan.');
            redirect('retur_penjualan');
            return;
        }

        $user       = $this->_getUser();
        $is_creator = ($spr['create_by'] === $user['nama']);
        $can_edit   = false;

        if (in_array($spr['status'], ['draft', 'diajukan'], true)) {
            if ($is_creator || $this->_isSC() || $this->_isKoorSC() || $this->_isAdmpnj() || $user['jobdesk'] === 'ADMIN') {
                $can_edit = true;
            }
        } elseif ($spr['status'] === 'diverifikasi_koor') {
            if ($this->_isAdmpnj() || $user['jobdesk'] === 'ADMIN') {
                $can_edit = true;
            }
        }

        if (!$can_edit) {
            $this->session->set_flashdata('error', 'SPR tidak dapat diedit pada status saat ini.');
            redirect('retur_penjualan');
            return;
        }

        $data['page_title']  = 'KARISMA — Edit SPR ' . $spr['no_spr'];
        $data['spr']         = $spr;
        $data['no_spr']      = $spr['no_spr'];
        $data['spr_detail']  = $this->M_ReturPenjualan->get_spr_detail($id_spr);
        $data['user']        = $user;
        $data['customers']   = $this->M_ReturPenjualan->get_customers();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/retur/spr_form.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function update($id_spr)
    {
        if ($this->input->server('REQUEST_METHOD') !== 'POST') {
            redirect('retur_penjualan');
            return;
        }

        $user = $this->_getUser();
        $spr  = $this->M_ReturPenjualan->get_spr($id_spr);

        if (!$spr) {
            $this->session->set_flashdata('error', 'SPR tidak ditemukan.');
            redirect('retur_penjualan');
            return;
        }

        $is_creator = ($spr['create_by'] === $user['nama']);
        $can_edit   = false;

        if (in_array($spr['status'], ['draft', 'diajukan'], true)) {
            if ($is_creator || $this->_isSC() || $this->_isKoorSC() || $this->_isAdmpnj() || $user['jobdesk'] === 'ADMIN') {
                $can_edit = true;
            }
        } elseif ($spr['status'] === 'diverifikasi_koor') {
            if ($this->_isAdmpnj() || $user['jobdesk'] === 'ADMIN') {
                $can_edit = true;
            }
        }

        if (!$can_edit) {
            $this->session->set_flashdata('error', 'SPR tidak dapat diperbarui pada status saat ini.');
            redirect('retur_penjualan');
            return;
        }

        $header = [
            'tanggal'       => $this->input->post('tanggal'),
            'tipe_retur'    => $this->_normalizeReturnType($this->input->post('tipe_retur')),
            'is_jagung'     => $this->input->post('is_jagung') ? 1 : 0,
            'kd_customer'   => $this->input->post('kd_customer'),
            'nama_customer' => $this->input->post('nama_customer'),
            'alamat'        => $this->input->post('alamat'),
            'nama_sales'    => $this->input->post('nama_sales'),
            'catatan'       => $this->input->post('catatan'),
            'update_by'     => $user['nama'],
        ];

        // Update header tanpa merubah status
        $this->M_ReturPenjualan->update_spr_status($id_spr, $spr['status'], $header);

        // Hapus detail lama dan ganti dengan yang baru
        $this->M_ReturPenjualan->delete_spr_detail($id_spr);
        $this->_saveDetail($id_spr);

        // Record Log
        $this->M_ReturPenjualan->record_log($spr['no_spr'], 'spr', 'edit', $spr['status'], $spr['status'], $header['catatan'], $user['nama']);

        $this->session->set_flashdata('success', "Data SPR <strong>{$spr['no_spr']}</strong> berhasil diperbarui.");
        
        if ($spr['status'] === 'diverifikasi_koor') {
            redirect('retur_penjualan/admretur_cek/' . $id_spr);
        } else {
            redirect('retur_penjualan/detail/' . $id_spr);
        }
    }

    public function delete($id_spr)
    {
        $user = $this->_getUser();
        $spr  = $this->M_ReturPenjualan->get_spr($id_spr);

        if (!$spr) {
            $this->session->set_flashdata('error', 'SPR tidak ditemukan.');
            redirect('retur_penjualan');
            return;
        }

        $is_creator = ($spr['create_by'] === $user['nama']);
        $can_delete = false;

        // Hanya bisa hapus jika masih draft atau diajukan (belum di-approve/diverifikasi)
        if (in_array($spr['status'], ['draft', 'diajukan'], true)) {
            if ($is_creator || $this->_isSC() || $this->_isKoorSC() || $this->_isAdmpnj() || $user['jobdesk'] === 'ADMIN') {
                $can_delete = true;
            }
        }

        if (!$can_delete) {
            $this->session->set_flashdata('error', 'SPR tidak dapat dihapus karena sudah masuk proses persetujuan.');
            redirect('retur_penjualan');
            return;
        }

        $ok = $this->M_ReturPenjualan->delete_spr($id_spr);

        if ($ok) {
            $this->M_ReturPenjualan->record_log($spr['no_spr'], 'spr', 'delete', $spr['status'], 'deleted', 'SPR dihapus oleh user', $user['nama']);
            $this->session->set_flashdata('success', "SPR <strong>{$spr['no_spr']}</strong> berhasil dihapus.");
        } else {
            $this->session->set_flashdata('error', "Gagal menghapus SPR <strong>{$spr['no_spr']}</strong>.");
        }

        redirect('retur_penjualan');
    }

    /**
     * Simpan detail item dari POST array.
     * POST keys: nama_barang[], no_faktur[], no_batch[], expired_date[], harga[], qty[],
     *            alasan_brg_bermasalah[], alasan_brg_bermasalah_opt[], dst.
     */
    private function _saveDetail($id_spr)
    {
        $nama_barang    = $this->input->post('nama_barang')    ?: [];
        $no_faktur      = $this->input->post('no_faktur')      ?: [];
        $no_batch       = $this->input->post('no_batch')       ?: [];
        $expired_date   = $this->input->post('expired_date')   ?: [];
        $harga          = $this->input->post('harga')          ?: [];
        $qty            = $this->input->post('qty')            ?: [];

        // Data alasan retur sekarang dikirim sebagai input tunggal (global untuk 1 SPR)
        $alasan_brg         = $this->input->post('alasan_brg_bermasalah') ? 1 : 0;
        $alasan_brg_opt     = $this->input->post('alasan_brg_bermasalah_opt') ?: '';
        $alasan_exp         = $this->input->post('alasan_expired') ? 1 : 0;
        $alasan_exp_opt     = $this->input->post('alasan_expired_opt') ?: '';
        $alasan_tidak_laku  = $this->input->post('alasan_tidak_laku') ? 1 : 0;
        $alasan_tes         = $this->input->post('alasan_tes_market') ? 1 : 0;
        $alasan_bad_debt    = $this->input->post('alasan_bad_debt') ? 1 : 0;
        $alasan_harga       = $this->input->post('alasan_harga_tidak_sesuai') ? 1 : 0;
        $alasan_spr_intern  = $this->input->post('alasan_spr_intern') ? 1 : 0;
        $alasan_lainlain    = $this->input->post('alasan_lainlain') ?: '';

        $rows = [];
        $kd_barang_post = $this->input->post('kd_barang') ?: [];
        foreach ($nama_barang as $i => $nb) {
            if (empty($nb)) continue;
            $exp_val = !empty($expired_date[$i]) ? $expired_date[$i] : null;
            $kb = !empty($kd_barang_post[$i]) ? $kd_barang_post[$i] : '';
            if (empty($kb)) {
                $mb = $this->db->get_where('tbpo_barang', ['nama_barang' => $nb])->row_array();
                $kb = $mb ? $mb['kode_barang'] : '';
            }

            $rows[] = [
                'id_spr'                    => $id_spr,
                'no_urut'                   => $i + 1,
                'kd_barang'                 => $kb,
                'nama_barang'               => $nb,
                'no_faktur'                 => $no_faktur[$i] ?? '',
                'no_batch'                  => $no_batch[$i]  ?? '',
                'expired_date'              => $exp_val,
                'harga'                     => (float) str_replace(',', '.', str_replace(['Rp', 'rp', ' ', '.'], '', (string)($harga[$i] ?? 0))),
                'qty'                       => $this->_parseQty($qty[$i] ?? 0),
                'alasan_brg_bermasalah'     => $alasan_brg,
                'alasan_brg_bermasalah_opt' => $alasan_brg_opt,
                'alasan_expired'            => $alasan_exp,
                'alasan_expired_opt'        => $alasan_exp_opt,
                'alasan_tidak_laku'         => $alasan_tidak_laku,
                'alasan_tes_market'         => $alasan_tes,
                'alasan_bad_debt'           => $alasan_bad_debt,
                'alasan_harga_tidak_sesuai' => $alasan_harga,
                'alasan_spr_intern'         => $alasan_spr_intern,
                'alasan_lainlain'           => $alasan_lainlain,
            ];
        }

        if (!empty($rows)) {
            $this->M_ReturPenjualan->save_spr_detail($rows);
        }
    }

    private function _parseQty($val)
    {
        if (is_numeric($val)) {
            return (float)$val;
        }
        $raw = trim((string)$val);
        if ($raw === '') return 0.0;
        $raw = preg_replace('/[^\d,.\-]/', '', $raw);
        if ($raw === '' || $raw === '-') return 0.0;

        if (strpos($raw, '.') !== false && strpos($raw, ',') !== false) {
            if (strrpos($raw, ',') > strrpos($raw, '.')) {
                $raw = str_replace('.', '', $raw);
                $raw = str_replace(',', '.', $raw);
            } else {
                $raw = str_replace(',', '', $raw);
            }
        } elseif (strpos($raw, ',') !== false) {
            $raw = str_replace(',', '.', $raw);
        } elseif (strpos($raw, '.') !== false) {
            if (substr_count($raw, '.') > 1) {
                $raw = str_replace('.', '', $raw);
            } elseif (is_numeric($raw)) {
                return (float)$raw;
            }
        }
        return (float) $raw;
    }

    private function _parseHarga($val)
    {
        if (empty($val) && $val !== '0' && $val !== 0) return 0.0;
        $raw = (string)$val;
        $clean = str_replace(['Rp', 'rp', ' ', '.'], '', $raw);
        $clean = str_replace(',', '.', $clean);
        return (float)$clean;
    }

    // ================================================================
    // AJAX — Search Barang untuk Modal & Select2
    // ================================================================

    public function ajax_search_barang()
    {
        header('Content-Type: application/json');
        $q = trim((string) $this->input->get('q', true));
        
        $this->db->select('kode_barang AS kd_barang, nama_barang, satuan, 0 AS hpp');
        $this->db->from('tbpo_barang');
        $this->db->where('is_active', 'T');
        
        if ($q !== '') {
            $this->db->group_start();
            $this->db->like('nama_barang', $q);
            $this->db->or_like('kode_barang', $q);
            $this->db->group_end();
        }
        
        $this->db->order_by('nama_barang', 'ASC');
        $this->db->limit(50);
        $rows = $this->db->get()->result_array();

        $results = array_map(function($r) {
            return [
                'id'          => $r['nama_barang'],
                'kd_barang'   => $r['kd_barang'],
                'nama_barang' => $r['nama_barang'],
                'text'        => '[' . $r['kd_barang'] . '] ' . $r['nama_barang'],
                'satuan'      => $r['satuan'] ?? '-',
                'harga'       => (float) $r['hpp'],
            ];
        }, $rows);

        echo json_encode(['results' => $results]);
    }

    // ================================================================
    // AJAX — Search Customer untuk Modal Lookup
    // ================================================================

    public function ajax_search_customer()
    {
        header('Content-Type: application/json');
        $q    = trim((string) $this->input->get('q', true));
        $user = $this->_getUser();
        $jobdesk_raw = strtoupper((string) ($this->session->userdata('jobdesk') ?? ''));

        $this->db->select('kd_customer, nama_customer, nama_kios, alamat_kios, nama_sales');
        $this->db->from('tb_customer');

        if ($q !== '') {
            $this->db->group_start();
            $this->db->like('nama_customer', $q);
            $this->db->or_like('kd_customer', $q);
            $this->db->or_like('nama_kios', $q);
            $this->db->or_like('alamat_kios', $q);
            $this->db->or_like('nama_sales', $q);
            $this->db->group_end();
        }

        $this->db->order_by('nama_customer', 'ASC');
        $this->db->limit(100);
        $rows = $this->db->get()->result_array();

        // Sanitize string UTF-8 agar json_encode selalu sukses
        $results = [];
        foreach ($rows as $c) {
            $results[] = [
                'kd_customer'   => (string) ($c['kd_customer'] ?? ''),
                'nama_customer' => is_string($c['nama_customer'] ?? null) ? mb_convert_encoding($c['nama_customer'], 'UTF-8', 'UTF-8') : '',
                'nama_kios'     => is_string($c['nama_kios'] ?? null) ? mb_convert_encoding($c['nama_kios'], 'UTF-8', 'UTF-8') : '',
                'alamat_kios'   => is_string($c['alamat_kios'] ?? null) ? mb_convert_encoding($c['alamat_kios'], 'UTF-8', 'UTF-8') : '',
                'nama_sales'    => is_string($c['nama_sales'] ?? null) ? mb_convert_encoding($c['nama_sales'], 'UTF-8', 'UTF-8') : '',
            ];
        }

        echo json_encode(['results' => $results]);
    }

    // ================================================================
    // AJAX — Search Faktur Penjualan untuk Modal Lookup
    // ================================================================

    public function ajax_search_faktur()
    {
        header('Content-Type: application/json');
        $q          = trim((string) $this->input->get('q', true));
        $kdCustomer = trim((string) $this->input->get('kd_customer', true));
        $kdBarang   = trim((string) $this->input->get('kd_barang', true));

        $whereParts = ['1=1'];
        $params     = [];

        if ($kdCustomer !== '') {
            $whereParts[] = 'u.kd_customer = ?';
            $params[]     = $kdCustomer;
        }
        if ($kdBarang !== '') {
            $whereParts[] = 'u.kd_barang = ?';
            $params[]     = $kdBarang;
        }
        if ($q !== '') {
            $whereParts[] = '(u.no_faktur LIKE ? OR u.customer_name LIKE ? OR u.kd_barang LIKE ? OR u.nama_barang LIKE ? OR u.no_lot LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like, $like, $like);
        }

        $whereSql = implode(' AND ', $whereParts);

        $sql = "
            SELECT * FROM (
                SELECT
                    f.no_faktur,
                    f.tanggal_faktur,
                    COALESCE(f.kd_customer, '') AS kd_customer,
                    COALESCE(f.customer_name, '') AS customer_name,
                    COALESCE(d.kd_barang, '') AS kd_barang,
                    COALESCE(d.nama_barang, '') AS nama_barang,
                    COALESCE(d.no_lot, '') AS no_lot,
                    COALESCE(d.expired_date, '') AS expired_date,
                    COALESCE(d.hrg_satuan, 0) AS hrg_satuan,
                    COALESCE(d.qty, 0) AS qty,
                    'Reguler' AS sumber
                FROM tbso_faktur_penjualan f
                INNER JOIN tbso_faktur_detail d ON d.id_faktur = f.id_faktur
                WHERE f.status <> 'cancelled'

                UNION ALL

                SELECT
                    fh.no_faktur,
                    fh.tanggal_faktur,
                    COALESCE(fh.kd_customer, '') AS kd_customer,
                    COALESCE(fh.customer_name, '') AS customer_name,
                    COALESCE(dh.kd_barang, '') AS kd_barang,
                    COALESCE(dh.nama_barang, '') AS nama_barang,
                    COALESCE(dh.no_lot, '') AS no_lot,
                    COALESCE(dh.expired_date, '') AS expired_date,
                    COALESCE(dh.hrg_satuan, 0) AS hrg_satuan,
                    COALESCE(dh.qty, 0) AS qty,
                    'Faktur H' AS sumber
                FROM tbso_faktur_h_import fh
                INNER JOIN tbso_faktur_h_import_detail dh ON dh.id_import_h = fh.id_import_h

                UNION ALL

                SELECT
                    fz.no_faktur,
                    fz.tanggal_faktur,
                    COALESCE(fz.kd_customer, '') AS kd_customer,
                    COALESCE(fz.customer_name, '') AS customer_name,
                    COALESCE(dz.kd_barang, '') AS kd_barang,
                    COALESCE(dz.nama_barang, '') AS nama_barang,
                    COALESCE(dz.no_lot, '') AS no_lot,
                    COALESCE(dz.expired_date, '') AS expired_date,
                    COALESCE(dz.hrg_satuan, 0) AS hrg_satuan,
                    COALESCE(dz.qty, 0) AS qty,
                    'Faktur Z' AS sumber
                FROM tbso_faktur_z_pecah fz
                INNER JOIN tbso_faktur_z_pecah_detail dz ON dz.id_pecah = fz.id_pecah
            ) u
            WHERE {$whereSql}
            ORDER BY u.tanggal_faktur DESC, u.no_faktur DESC
            LIMIT 60
        ";

        $rows = $this->db->query($sql, $params)->result_array();
        $results = [];
        foreach ($rows as $r) {
            $exp = trim((string) ($r['expired_date'] ?? ''));
            if ($exp === '0000-00-00') {
                $exp = '';
            }
            $results[] = [
                'no_faktur'      => (string) ($r['no_faktur'] ?? ''),
                'tanggal_faktur' => (string) ($r['tanggal_faktur'] ?? ''),
                'kd_customer'    => (string) ($r['kd_customer'] ?? ''),
                'customer_name'  => is_string($r['customer_name'] ?? null) ? mb_convert_encoding($r['customer_name'], 'UTF-8', 'UTF-8') : '',
                'kd_barang'      => (string) ($r['kd_barang'] ?? ''),
                'nama_barang'    => is_string($r['nama_barang'] ?? null) ? mb_convert_encoding($r['nama_barang'], 'UTF-8', 'UTF-8') : '',
                'no_lot'         => (string) ($r['no_lot'] ?? ''),
                'expired_date'   => $exp,
                'hrg_satuan'     => (float) ($r['hrg_satuan'] ?? 0),
                'qty'            => (float) ($r['qty'] ?? 0),
                'sumber'         => (string) ($r['sumber'] ?? ''),
            ];
        }

        echo json_encode(['results' => $results]);
    }

    // ================================================================
    // DETAIL — Lihat detail SPR
    // ================================================================

    public function detail($id_spr)
    {
        $spr = $this->M_ReturPenjualan->get_spr($id_spr);
        if (!$spr) {
            $this->session->set_flashdata('error', 'SPR tidak ditemukan.');
            redirect('retur_penjualan');
            return;
        }

        $user = $this->_getUser();

        $data['page_title']  = 'KARISMA — Detail SPR ' . $spr['no_spr'];
        $data['spr']         = $spr;
        $data['spr_detail']  = $this->M_ReturPenjualan->get_spr_detail($id_spr);
        $data['user']        = $user;

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/retur/spr_detail.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    // ================================================================
    // SUBMIT — SC submit SPR dari draft → diajukan
    // ================================================================

    public function submit($id_spr)
    {
        $spr = $this->M_ReturPenjualan->get_spr($id_spr);
        if (!$spr || $spr['status'] !== 'draft') {
            $this->session->set_flashdata('error', 'SPR tidak valid atau sudah diajukan.');
            redirect('retur_penjualan');
            return;
        }

        $user = $this->_getUser();
        $this->M_ReturPenjualan->update_spr_status($id_spr, 'diajukan', [
            'update_by' => $user['nama'],
        ]);

        // Record Log
        $this->M_ReturPenjualan->record_log($spr['no_spr'], 'spr', 'submit', $spr['status'], 'diajukan', null, $user['nama']);

        $this->session->set_flashdata('success', "SPR <strong>{$spr['no_spr']}</strong> berhasil diajukan ke Manager SC.");
        redirect('retur_penjualan/detail/' . $id_spr);
    }

    // ================================================================
    // KOOR SC — Antrian verifikasi
    // ================================================================

    public function mngsc_verifikasi($id_spr)
    {
        if (!$this->_isKoorSC() && !$this->_isAdminUser()) {
            $this->_denyAccess();
            return;
        }

        $spr = $this->M_ReturPenjualan->get_spr($id_spr);
        if (!$spr || $spr['status'] !== 'diajukan') {
            $this->session->set_flashdata('error', 'SPR tidak valid atau sudah diproses.');
            redirect('retur_penjualan');
            return;
        }

        $data['page_title'] = 'KARISMA — Manager SC: Verifikasi ' . $spr['no_spr'];
        $data['spr']        = $spr;
        $data['spr_detail'] = $this->M_ReturPenjualan->get_spr_detail($id_spr);
        $data['user']       = $this->_getUser();
        $data['role']       = 'mngsc';
        $data['back_url']   = base_url('retur_penjualan');
        $data['action_url'] = base_url('retur_penjualan/mngsc/simpan/' . $id_spr);

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/retur/spr_approval.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function mngsc_simpan($id_spr)
    {
        if ((!$this->_isKoorSC() && !$this->_isAdminUser()) || $this->input->server('REQUEST_METHOD') !== 'POST') {
            redirect('retur_penjualan');
            return;
        }

        $aksi    = $this->input->post('aksi'); // 'setuju' | 'tolak'
        $catatan = $this->input->post('catatan');
        $user    = $this->_getUser();
        $spr     = $this->M_ReturPenjualan->get_spr($id_spr);

        if (!$spr || $spr['status'] !== 'diajukan') {
            $this->session->set_flashdata('error', 'SPR tidak valid.');
            redirect('retur_penjualan');
            return;
        }

        if ($aksi === 'setuju') {
            $new_status = !empty($spr['is_jagung']) ? 'menunggu_kadepub' : 'diverifikasi_koor';
        } else {
            $new_status = 'ditolak';
        }

        $this->M_ReturPenjualan->update_spr_status($id_spr, $new_status, [
            'mngsc_by'      => $user['nama'],
            'mngsc_at'      => date('Y-m-d H:i:s'),
            'mngsc_catatan' => $catatan,
            'update_by'       => $user['nama'],
        ]);

        // Record Log
        $this->M_ReturPenjualan->record_log($spr['no_spr'], 'spr', $aksi === 'setuju' ? 'koor_verify' : 'koor_reject', $spr['status'], $new_status, $catatan, $user['nama']);

        $msg = ($aksi === 'setuju')
            ? (!empty($spr['is_jagung'])
                ? "SPR <strong>{$spr['no_spr']}</strong> disetujui Manager SC, lanjut ke Kadep Unit Bisnis (KADEPUB)."
                : "SPR <strong>{$spr['no_spr']}</strong> disetujui Manager SC, lanjut ke Admin Penjualan.")
            : "SPR <strong>{$spr['no_spr']}</strong> ditolak.";

        $this->session->set_flashdata('success', $msg);
        redirect('retur_penjualan');
    }

    // ================================================================
    // KADEPUB — Verifikasi SPR Jagung
    // ================================================================

    public function kadepub_verifikasi($id_spr)
    {
        if (!$this->_isKadepub() && !$this->_isAdminUser()) {
            $this->_denyAccess();
            return;
        }

        $spr = $this->M_ReturPenjualan->get_spr($id_spr);
        if (!$spr || $spr['status'] !== 'menunggu_kadepub') {
            $this->session->set_flashdata('error', 'SPR tidak valid atau sudah diproses.');
            redirect('retur_penjualan');
            return;
        }

        $data['page_title'] = 'KARISMA — Kadep Unit Bisnis: Verifikasi ' . $spr['no_spr'];
        $data['spr']        = $spr;
        $data['spr_detail'] = $this->M_ReturPenjualan->get_spr_detail($id_spr);
        $data['user']       = $this->_getUser();
        $data['role']       = 'kadepub';
        $data['back_url']   = base_url('retur_penjualan');
        $data['action_url'] = base_url('retur_penjualan/kadepub/simpan/' . $id_spr);

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/retur/spr_approval.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function kadepub_simpan($id_spr)
    {
        if ((!$this->_isKadepub() && !$this->_isAdminUser()) || $this->input->server('REQUEST_METHOD') !== 'POST') {
            redirect('retur_penjualan');
            return;
        }

        $aksi    = $this->input->post('aksi'); // 'setuju' | 'tolak'
        $catatan = $this->input->post('catatan');
        $user    = $this->_getUser();
        $spr     = $this->M_ReturPenjualan->get_spr($id_spr);

        if (!$spr || $spr['status'] !== 'menunggu_kadepub') {
            $this->session->set_flashdata('error', 'SPR tidak valid.');
            redirect('retur_penjualan');
            return;
        }

        $new_status = ($aksi === 'setuju') ? 'diverifikasi_koor' : 'ditolak';

        $this->M_ReturPenjualan->update_spr_status($id_spr, $new_status, [
            'kadepub_by'      => $user['nama'],
            'kadepub_at'      => date('Y-m-d H:i:s'),
            'kadepub_catatan' => $catatan,
            'update_by'       => $user['nama'],
        ]);

        // Record Log
        $this->M_ReturPenjualan->record_log($spr['no_spr'], 'spr', $aksi === 'setuju' ? 'kadepub_verify' : 'kadepub_reject', $spr['status'], $new_status, $catatan, $user['nama']);

        $msg = ($aksi === 'setuju')
            ? "SPR <strong>{$spr['no_spr']}</strong> disetujui Kadep Unit Bisnis, lanjut ke Admin Penjualan."
            : "SPR <strong>{$spr['no_spr']}</strong> ditolak oleh Kadep Unit Bisnis.";

        $this->session->set_flashdata('success', $msg);
        redirect('retur_penjualan');
    }

    // ================================================================
    // ADMIN PENJUALAN — Antrian cek SPR
    // ================================================================

    public function admretur_cek($id_spr)
    {
        if (!$this->_isAdmpnj() && !$this->_isAdminUser()) {
            $this->_denyAccess();
            return;
        }

        $spr = $this->M_ReturPenjualan->get_spr($id_spr);
        if (!$spr || $spr['status'] !== 'diverifikasi_koor') {
            $this->session->set_flashdata('error', 'SPR tidak valid atau sudah diproses.');
            redirect('retur_penjualan');
            return;
        }

        $data['page_title'] = 'KARISMA — Admin Penjualan: Cek ' . $spr['no_spr'];
        $data['spr']        = $spr;
        $data['spr_detail'] = $this->M_ReturPenjualan->get_spr_detail($id_spr);
        $data['user']       = $this->_getUser();
        $data['role']       = 'admretur'; // keep as admretur for view logic compatibility
        $data['back_url']   = base_url('retur_penjualan');
        $data['action_url'] = base_url('retur_penjualan/admretur/simpan/' . $id_spr);

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/retur/spr_approval.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function admretur_simpan($id_spr)
    {
        if ((!$this->_isAdmpnj() && !$this->_isAdminUser()) || $this->input->server('REQUEST_METHOD') !== 'POST') {
            redirect('retur_penjualan');
            return;
        }

        $aksi    = $this->input->post('aksi');
        $catatan = $this->input->post('catatan');
        $user    = $this->_getUser();
        $spr     = $this->M_ReturPenjualan->get_spr($id_spr);

        if (!$spr || $spr['status'] !== 'diverifikasi_koor') {
            $this->session->set_flashdata('error', 'SPR tidak valid.');
            redirect('retur_penjualan');
            return;
        }

        $new_status = ($aksi === 'setuju') ? 'dicek_admretur' : 'ditolak';

        $this->M_ReturPenjualan->update_spr_status($id_spr, $new_status, [
            'admretur_by'      => $user['nama'],
            'admretur_at'      => date('Y-m-d H:i:s'),
            'admretur_catatan' => $catatan,
            'update_by'           => $user['nama'],
        ]);

        // Record Log
        $this->M_ReturPenjualan->record_log($spr['no_spr'], 'spr', $aksi === 'setuju' ? 'admretur_check' : 'admretur_reject', $spr['status'], $new_status, $catatan, $user['nama']);

        $msg = ($aksi === 'setuju')
            ? "SPR <strong>{$spr['no_spr']}</strong> dicek Admin Penjualan, lanjut ke Kadep SC."
            : "SPR <strong>{$spr['no_spr']}</strong> ditolak oleh Admin Penjualan.";

        $this->session->set_flashdata('success', $msg);
        redirect('retur_penjualan');
    }

    // ================================================================
    // KADEP SC — Antrian persetujuan Kepala Departemen
    // ================================================================

    public function kadep_sc_approve($id_spr)
    {
        if (!$this->_isKadepSC() && !$this->_isAdminUser()) {
            $this->_denyAccess();
            return;
        }

        $spr = $this->M_ReturPenjualan->get_spr($id_spr);
        if (!$spr || $spr['status'] !== 'dicek_admretur') {
            $this->session->set_flashdata('error', 'SPR tidak valid atau sudah diproses.');
            redirect('retur_penjualan');
            return;
        }

        $data['page_title'] = 'KARISMA — Kadep SC: Approve ' . $spr['no_spr'];
        $data['spr']        = $spr;
        $data['spr_detail'] = $this->M_ReturPenjualan->get_spr_detail($id_spr);
        $data['user']       = $this->_getUser();
        $data['role']       = 'kadep_sc';
        $data['back_url']   = base_url('retur_penjualan');
        $data['action_url'] = base_url('retur_penjualan/kadep_sc/simpan/' . $id_spr);

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/retur/spr_approval.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function kadep_sc_simpan($id_spr)
    {
        if ((!$this->_isKadepSC() && !$this->_isAdminUser()) || $this->input->server('REQUEST_METHOD') !== 'POST') {
            redirect('retur_penjualan/kadep_sc');
            return;
        }

        $aksi    = $this->input->post('aksi');
        $catatan = $this->input->post('catatan');
        $user    = $this->_getUser();
        $spr     = $this->M_ReturPenjualan->get_spr($id_spr);

        if (!$spr || $spr['status'] !== 'dicek_admretur') {
            $this->session->set_flashdata('error', 'SPR tidak valid.');
            redirect('retur_penjualan/kadep_sc');
            return;
        }

        $new_status = ($aksi === 'setuju') ? 'disetujui_kadep' : 'ditolak';

        $this->M_ReturPenjualan->update_spr_status($id_spr, $new_status, [
            'kadep_sc_by'      => $user['nama'],
            'kadep_sc_at'      => date('Y-m-d H:i:s'),
            'kadep_sc_catatan' => $catatan,
            'update_by'        => $user['nama'],
        ]);

        // Record Log
        $this->M_ReturPenjualan->record_log($spr['no_spr'], 'spr', $aksi === 'setuju' ? 'kadep_approve' : 'kadep_reject', $spr['status'], $new_status, $catatan, $user['nama']);

        $msg = ($aksi === 'setuju')
            ? "SPR <strong>{$spr['no_spr']}</strong> disetujui, lanjut ke Logistik."
            : "SPR <strong>{$spr['no_spr']}</strong> ditolak oleh Kadep SC.";

        $this->session->set_flashdata('success', $msg);
        redirect('retur_penjualan');
    }

    // ================================================================
    // PRINT SPR
    // ================================================================

    public function print_spr($id_spr)
    {
        // Restrict print to Logistik or Admin
        if (!$this->_isLogistik()) {
            $this->_denyAccess('Akses ditolak. Cetak SPR hanya diperbolehkan untuk Logistik.');
            return;
        }

        $spr = $this->M_ReturPenjualan->get_spr($id_spr);
        if (!$spr) {
            $this->session->set_flashdata('error', 'SPR tidak ditemukan.');
            redirect('retur_penjualan');
            return;
        }

        $data['spr']        = $spr;
        $data['spr_detail'] = $this->M_ReturPenjualan->get_spr_detail($id_spr);
        $data['user']       = $this->_getUser();

        // Load print view tanpa header/footer sidebar
        $this->load->view('content/sales/retur/spr_print.php', $data);
    }

    public function retur_print($id_retur)
    {
        $retur = $this->M_ReturPenjualan->get_retur_penjualan($id_retur);
        if (!$retur) {
            $this->session->set_flashdata('error', 'Retur Penjualan tidak ditemukan.');
            redirect('retur_penjualan/retur');
            return;
        }

        $data['retur']        = $retur;
        $data['retur_detail'] = $this->M_ReturPenjualan->get_retur_penjualan_detail($id_retur);
        $data['user']         = $this->_getUser();

        // Load print view tanpa header/footer sidebar
        $this->load->view('content/sales/retur/retur_print.php', $data);
    }

    // ================================================================
    // APPROVAL HISTORY
    // ================================================================

    public function history()
    {
        $user = $this->_getUser();
        $role = '';

        if ($this->_isAdminUser()) {
            $role = 'admin';
            $role_label = 'Admin';
        } elseif ($this->_isKoorSC()) {
            $role = 'mngsc';
            $role_label = 'Manager SC';
        } elseif ($this->_isAdminStock() || $this->_isAdmpnj()) {
            $role = 'admretur';
            $role_label = 'Admin Retur / Penjualan';
        } elseif ($this->_isKadepub()) {
            $role = 'kadepub';
            $role_label = 'Kadep UB';
        } elseif ($this->_isKadepSC()) {
            $role = 'kadep_sc';
            $role_label = 'Kadep SC';
        } elseif ($this->_isLogistik()) {
            $role = 'logistik';
            $role_label = 'Logistik';
        } elseif ($this->_isCollection()) {
            $role = 'collection';
            $role_label = 'Collection';
        } elseif ($this->_isKasir()) {
            $role = 'kasir';
            $role_label = 'Kasir';
        } else {
            $this->_denyAccess('Hanya user approval, collection, atau kasir yang dapat melihat riwayat.');
            return;
        }

        $filter = [
            'date1'   => $this->input->get('date1', true),
            'date2'   => $this->input->get('date2', true),
            'status'  => $this->input->get('status', true),
        ];

        $data['page_title'] = 'KARISMA — Riwayat Persetujuan SPR ' . $role_label;
        $data['spr_list']   = $this->M_ReturPenjualan->get_approval_history($user['nama'], $role, $filter);
        $data['filter']     = $filter;
        $data['user']       = $user;
        $data['role_label'] = $role_label;
        $data['role']       = $role;

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/retur/spr_history.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function retur_history()
    {
        $user = $this->_getUser();
        $role = strtolower((string)$this->session->userdata('role'));
        
        $jobdesk = strtoupper((string)($this->session->userdata('jobdesk') ?? ''));
        $role_label = 'Riwayat';
        
        if ($this->_isAdminStock() || $this->_isAdmpnj()) {
            $role_label = 'Admin Retur';
            $role = 'admretur';
        } elseif ($this->_isMngacc()) {
            $role_label = 'Manager Account';
            $role = 'mngacc';
        } elseif ($this->_isKoorSC() || $this->_isJobdesk(['ADMINSC', 'ADMSC', 'ADMIN SALES COUNTER', 'MT ADMIN SALES COUNTER'])) {
            $role_label = 'Manager SC';
            $role = 'mngsc';
        } elseif ($this->_isKadepub()) {
            $role_label = 'Kadep UB';
            $role = 'kadepub';
        } elseif ($this->_isMngse()) {
            $role_label = 'Manager SE';
            $role = 'mngse';
        } elseif ($this->_isKadepSC()) {
            $role_label = 'Kadep SC';
            $role = 'kadep_sc';
        } elseif ($this->_isDirop()) {
            $role_label = 'Direktur Operasional';
            $role = 'dirop';
        } elseif ($this->_isDirut()) {
            $role_label = 'Direktur Utama';
            $role = 'dirut';
        } elseif ($this->_isCollection()) {
            $role_label = 'Collection';
            $role = 'collection';
        } elseif ($this->_isKasir()) {
            $role_label = 'Kasir';
            $role = 'kasir';
        }

        if ($this->_isAdminUser()) {
            $role = 'admin';
            $role_label = 'Admin';
        }

        $filter = [
            'date1'  => $this->input->get('date1', true),
            'date2'  => $this->input->get('date2', true),
            'status' => $this->input->get('status', true),
        ];

        $data['page_title'] = 'KARISMA — Riwayat Persetujuan Retur';
        $data['role_label'] = $role_label;
        $data['role']       = $role;
        $data['filter']     = $filter;
        
        $this->load->model('M_ReturPenjualan');
        $data['retur_list'] = $this->M_ReturPenjualan->get_retur_approval_history($user['nama'], $role, $filter);

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/retur/retur_history.php', $data);
        $this->load->view('partial/main/footer.php');
    }
    // ================================================================
    // ADMLPB — Daftar SPR yang disetujui Kadep (buat Retur)
    // ================================================================

    private function _isAdmlpb()
    {
        return $this->_hasApprovalRole('admlpb', ['ADMLPB', 'ADMINLOGLPB', 'ADMIN LPB & GUDANG BENIH', 'ADMIN'], ['admlpb', 'yunika']);
    }

    private function _isCollection()
    {
        return $this->_hasApprovalRole('collection', ['COLLECTION', 'KOLEKTOR', 'TEAM COLLECTION', 'MT TEAM COLLECTION', 'ADMIN']);
    }

    private function _isKasir()
    {
        return $this->_hasApprovalRole('kasir', ['KASIR', 'ADMIN']);
    }

    private function _isMngacc()
    {
        return $this->_hasApprovalRole('mngacc', ['MANAGERACC', 'MT MANAGER ACCOUNTING & TAX', 'MT MANAGER KEUANGAN', 'MANAGERTC', 'MNGTC', 'ADMIN']);
    }

    private function _isMngse()
    {
        return $this->_hasApprovalRole('mngse', ['MANAGERSE', 'MANAGER SALES EXECUTIVE', 'ADMIN']);
    }

    private function _isDirop()
    {
        return $this->_hasApprovalRole('dirop', ['DIREKTUROP', 'MT DIREKTUR OPERASIONAL', 'ADMIN'], ['direktur1', 'direktur2', 'direktur3']);
    }

    private function _isDirut()
    {
        return $this->_hasApprovalRole('dirut', ['DIREKTURUTAMA', 'DIREKSI', 'DIREKTUR', 'DIREKTUR UTAMA', 'ADMIN'], ['direktur1', 'direktur2', 'direktur3']);
    }

    /** ADMLPB: daftar SPR disetujui Kadep yang siap dibuat retur. */
    public function admlpb2_index()
    {
        if (!$this->_isAdmlpb()) {
            $this->_denyAccess('Akses ditolak.');
            return;
        }

        $user   = $this->_getUser();
        $filter = [
            'date1'  => $this->input->get('date1', true),
            'date2'  => $this->input->get('date2', true),
            'status' => $this->input->get('status', true) ?: 'disetujui_kadep',
        ];

        $data['page_title'] = 'KARISMA — ADMLPB: SPR Siap Retur';
        $data['spr_list']   = $this->M_ReturPenjualan->get_all_spr($filter);
        $data['filter']     = $filter;
        $data['user']       = $user;

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/retur/admlpb2_spr_list.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    // ================================================================
    // RETUR PENJUALAN — Dibuat oleh ADMLPB dari SPR disetujui Kadep
    // ================================================================

    public function retur_list()
    {
        $user    = $this->_getUser();
        
        // Admin Retur murni hanya melihat daftar dokumen retur, bukan daftar SPR.
        if ($this->_isJobdesk(['ADMRETUR']) && !$this->_isAdmpnj() && !$this->_isJobdesk(['ADMIN'])) {
            redirect('retur_penjualan');
            return;
        }

        $jobdesk = $user['jobdesk'];

        $filter  = [
            'date1'  => $this->input->get('date1', true),
            'date2'  => $this->input->get('date2', true),
            'status' => $this->input->get('status', true),
        ];

        // Default status per role
        if ($this->_isAdminUser()) {
            // Admin lihat semua
        } elseif ($this->_isAdminStock() && !$this->_isCollection()) {
            if (empty($filter['status'])) $filter['status'] = 'menunggu_verifikasi';
        } elseif ($this->_isKadepub()) {
            if (empty($filter['status'])) $filter['status'] = 'retur_menunggu_kadepub';
        } elseif ($this->_isMngacc()) {
            if (empty($filter['status'])) $filter['status'] = 'retur_menunggu_mngacc';
        } elseif ($this->_isKoorSC()) {
            if (empty($filter['status'])) $filter['status'] = 'retur_menunggu_mngsc';
        } elseif ($this->_isMngse()) {
            if (empty($filter['status'])) $filter['status'] = 'retur_menunggu_mngse';
        } elseif ($this->_isKadepSC()) {
            if (empty($filter['status'])) $filter['status'] = 'retur_menunggu_kadepsc';
        } elseif ($this->_isDirop()) {
            if (empty($filter['status'])) $filter['status'] = 'retur_menunggu_dirop';
        } elseif ($this->_isDirut()) {
            if (empty($filter['status'])) $filter['status'] = 'retur_menunggu_dirut';
        } elseif ($this->_isCollection()) {
            if (empty($filter['status'])) $filter['status'] = 'collection_active';
        }

        $data['page_title']  = 'KARISMA - Retur Penjualan';
        $data['retur_list']  = $this->M_ReturPenjualan->get_all_retur_penjualan($filter);
        $data['filter']      = $filter;
        $data['user']        = $user;

        $this->load->view('partial/main/header.php', $data);
        if (in_array(strtoupper((string)($user['jobdesk'] ?? '')), ['COLLECTION', 'KOLEKTOR', 'TEAM COLLECTION', 'MT TEAM COLLECTION'], true)) {
            $this->load->view('content/sales/retur/retur_list_collection.php', $data);
        } else {
            $this->load->view('content/sales/retur/retur_list.php', $data);
        }
        $this->load->view('partial/main/footer.php');
    }
    
    /** Halaman khusus Collection untuk melihat daftar retur by Customer */
    public function collection_list()
    {
        $user    = $this->_getUser();
        $jobdesk = $user['jobdesk'];

        $filter  = [
            'date1'  => $this->input->get('date1', true),
            'date2'  => $this->input->get('date2', true),
            'status' => $this->input->get('status', true) ?: 'collection_active',
        ];

        $data['page_title']  = 'KARISMA - Retur Penjualan (Collection)';
        $data['retur_list']  = $this->M_ReturPenjualan->get_all_retur_penjualan($filter);
        $data['filter']      = $filter;
        $data['user']        = $user;

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/retur/retur_list_collection.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    /** ADMLPB: form buat Retur Penjualan dari SPR. */
    public function retur_buat($id_spr)
    {
        if (!$this->_isAdmlpb()) {
            $this->_denyAccess('Hanya ADMLPB yang dapat membuat Retur Penjualan.');
            return;
        }

        $spr = $this->M_ReturPenjualan->get_spr($id_spr);
        if (!$spr || $spr['status'] !== 'disetujui_kadep') {
            $this->session->set_flashdata('error', 'SPR harus berstatus Disetujui Kadep untuk membuat Retur Penjualan.');
            redirect('retur_penjualan/admlpb');
            return;
        }

        // Cek apakah sudah ada retur dari SPR ini
        $existing = $this->M_ReturPenjualan->get_retur_by_spr($id_spr);
        if ($existing) {
            $this->session->set_flashdata('error', 'Retur Penjualan untuk SPR ini sudah dibuat (No. Retur: ' . $existing['no_retur'] . ').');
            redirect('retur_penjualan/admlpb');
            return;
        }

        $this->load->model('M_SalesOrder');
        $data['page_title'] = 'KARISMA — Buat Retur Penjualan dari ' . $spr['no_spr'];
        $data['spr']        = $spr;
        $data['spr_detail'] = $this->M_ReturPenjualan->get_spr_detail($id_spr);
        $data['user']       = $this->_getUser();
        $data['no_retur']   = $this->M_ReturPenjualan->generate_no_retur($spr['tipe_retur'] ?? 'biasa');
        $data['is_consignment_return'] = (($spr['tipe_retur'] ?? '') === 'konsinyasi');
        $data['consignment_warehouse'] = $this->_getConsignmentWarehouse();
        $data['gudang_list'] = $data['is_consignment_return']
            ? [$data['consignment_warehouse']]
            : $this->db->where('is_active', 1)->order_by('nama_gudang', 'ASC')->get('tb_gudang')->result_array();
        $data['adjustment_req'] = $this->M_ReturPenjualan->get_latest_spr_adjustment($id_spr);

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/retur/retur_form.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    /** ADMLPB: simpan Retur Penjualan baru. */
    public function retur_simpan($id_spr)
    {
        if (!$this->_isAdmlpb() || $this->input->server('REQUEST_METHOD') !== 'POST') {
            redirect('retur_penjualan/admlpb');
            return;
        }

        $spr = $this->M_ReturPenjualan->get_spr($id_spr);
        if (!$spr || $spr['status'] !== 'disetujui_kadep') {
            $this->session->set_flashdata('error', 'SPR tidak valid atau statusnya bukan Disetujui Kadep.');
            redirect('retur_penjualan/admlpb');
            return;
        }

        $existing = $this->M_ReturPenjualan->get_retur_by_spr($id_spr);
        if ($existing) {
            $this->session->set_flashdata('error', 'Retur Penjualan untuk SPR ini sudah ada.');
            redirect('retur_penjualan/admlpb');
            return;
        }

        $user        = $this->_getUser();
        $no_retur    = $this->M_ReturPenjualan->generate_no_retur($spr['tipe_retur'] ?? 'biasa');
        $tanggal     = $this->input->post('tanggal_retur');
        $catatan_log = $this->input->post('catatan_admlpb');
        $isConsignmentReturn = (($spr['tipe_retur'] ?? '') === 'konsinyasi');
        $gudang_id   = $isConsignmentReturn
            ? (int)$this->_getConsignmentWarehouse()['id_gudang']
            : (int)$this->input->post('gudang_id');

        if ($gudang_id <= 0) {
            $this->session->set_flashdata('error', 'Gudang tujuan retur wajib dipilih.');
            redirect('retur_penjualan/retur/buat/' . $id_spr);
            return;
        }

        // Validasi: jika ada item yang di-adjust (berbeda dari SPR), wajib ada approval dari Ahmad (MT Manager Accounting & Tax)
        $sprDetails = $this->M_ReturPenjualan->get_spr_detail($id_spr);
        $sprMap = [];
        foreach ($sprDetails as $sd) {
            $sprMap[(int)$sd['id_spr_detail']] = $sd;
        }
        $postIds   = $this->input->post('id_spr_detail') ?: [];
        $postQtys  = $this->input->post('qty_retur') ?: [];
        $postBatch = $this->input->post('no_batch') ?: [];
        $postExp   = $this->input->post('expired_date') ?: [];
        $hasDiffFromSpr = false;
        foreach ($postIds as $idx => $sid) {
            $sd = $sprMap[(int)$sid] ?? null;
            if (!$sd) continue;
            $qPost = $this->_parseQty($postQtys[$idx] ?? 0);
            $qSpr  = (float)($sd['qty'] ?? 0);
            $bPost = trim((string)($postBatch[$idx] ?? ''));
            $bSpr  = trim((string)($sd['no_batch'] ?? ''));
            $ePost = !empty($postExp[$idx]) ? date('Y-m-d', strtotime($postExp[$idx])) : '';
            $eSpr  = !empty($sd['expired_date']) ? date('Y-m-d', strtotime($sd['expired_date'])) : '';
            if (abs($qPost - $qSpr) > 0.0001 || $bPost !== $bSpr || $ePost !== $eSpr) {
                $hasDiffFromSpr = true;
                break;
            }
        }
        $approvedAdj = $this->M_ReturPenjualan->get_latest_spr_adjustment($id_spr);
        if ($hasDiffFromSpr && (!$approvedAdj || $approvedAdj['status'] !== 'APPROVED')) {
            $this->session->set_flashdata('error', 'Adjustment retur yang tidak sesuai SPR wajib mendapat persetujuan Ahmad (MT Manager Accounting & Tax) terlebih dahulu.');
            redirect('retur_penjualan/retur/buat/' . $id_spr);
            return;
        }

        $this->db->trans_begin();

        $header = [
            'no_retur'          => $no_retur,
            'tipe_retur'        => $spr['tipe_retur'] ?? 'biasa',
            'id_spr'            => (int)$id_spr,
            'no_spr'            => $spr['no_spr'],
            'tanggal_retur'     => $tanggal ?: date('Y-m-d'),
            'kd_customer'       => $spr['kd_customer'],
            'nama_customer'     => $spr['nama_customer'] ?: ($spr['nama_customer_master'] ?? ''),
            'alamat'            => $spr['alamat'] ?: ($spr['alamat_master'] ?? ''),
            'nama_sales'        => $spr['nama_sales'],
            'catatan_logistik'  => $catatan_log,
            'status_retur'      => 'menunggu_verifikasi',
            'create_by_retur'   => $user['nama'],
            'create_at_retur'   => date('Y-m-d H:i:s'),
        ];

        // simpan gudang_id ke header jika kolomnya ada, tambahkan jika belum ada.
        if ($this->db->field_exists('gudang_id', 'tbrp_retur_penjualan_header')) {
            $header['gudang_id'] = $gudang_id;
        } else {
            $this->db->query("ALTER TABLE `tbrp_retur_penjualan_header` ADD COLUMN `gudang_id` INT DEFAULT NULL AFTER `no_spr`");
            $header['gudang_id'] = $gudang_id;
        }

        $id_retur = $this->M_ReturPenjualan->save_retur_penjualan($header);
        if (!$id_retur) {
            $this->db->trans_rollback();
            $this->session->set_flashdata('error', 'Gagal menyimpan Retur Penjualan.');
            redirect('retur_penjualan/retur/buat/' . $id_spr);
            return;
        }

        // Simpan detail dari SPR
        $nama_barang   = $this->input->post('nama_barang') ?: [];
        $kd_barang_arr = $this->input->post('kd_barang') ?: [];
        $satuan_arr    = $this->input->post('satuan') ?: [];
        $no_faktur_arr = $this->input->post('no_faktur') ?: [];
        $no_batch_arr  = $this->input->post('no_batch') ?: [];
        $expired_arr   = $this->input->post('expired_date') ?: [];
        $id_spr_detail = $this->input->post('id_spr_detail') ?: [];
        $qty_retur     = $this->input->post('qty_retur') ?: [];
        $harga_satuan  = $this->input->post('harga_satuan') ?: [];

        $rows = [];
        foreach ($nama_barang as $i => $nb) {
            if (empty($nb)) continue;

            $kb = !empty($kd_barang_arr[$i]) ? $kd_barang_arr[$i] : '';
            if (empty($kb) && !empty($id_spr_detail[$i])) {
                $sprDet = $this->db->get_where('tbrp_spr_detail', ['id_spr_detail' => (int)$id_spr_detail[$i]])->row_array();
                if ($sprDet && !empty($sprDet['kd_barang'])) {
                    $kb = $sprDet['kd_barang'];
                }
            }
            if (empty($kb)) {
                // cari kd_barang dari db jika inputnya kosong
                $mb = $this->db->get_where('tbpo_barang', ['nama_barang' => $nb])->row_array();
                $kb = $mb ? $mb['kode_barang'] : '';
            }

            $rows[] = [
                'id_retur'      => $id_retur,
                'id_spr_detail' => (int)($id_spr_detail[$i] ?? 0),
                'no_urut'       => $i + 1,
                'kd_barang'     => trim($kb),
                'nama_barang'   => trim($nb),
                'satuan'        => trim($satuan_arr[$i] ?? ''),
                'no_faktur'     => trim($no_faktur_arr[$i] ?? ''),
                'no_batch'      => trim($no_batch_arr[$i] ?? ''),
                'expired_date'  => !empty($expired_arr[$i]) ? $expired_arr[$i] : null,
                'qty_retur'     => $this->_parseQty($qty_retur[$i] ?? 0),
                'harga_satuan'  => $this->_parseHarga($harga_satuan[$i] ?? 0),
            ];

            // Insert / update ke tberp_stock_batch & tberp_stock_ledger
            $stockQty = $this->_parseQty($qty_retur[$i] ?? 0);
            $stockNoLot = trim((string)($no_batch_arr[$i] ?? ''));
            $normalizedExpired = !empty($expired_arr[$i]) ? date('Y-m-d', strtotime($expired_arr[$i])) : null;

            if (!$isConsignmentReturn && $stockQty > 0 && !empty($kb)) {
                if ($this->db->table_exists('tberp_stock_batch')) {
                    $this->db->where('kd_barang', $kb);
                    $this->db->where('gudang_id', $gudang_id);
                    $this->db->where('no_lot', $stockNoLot);
                    if ($normalizedExpired !== null) {
                        $this->db->where('expired_date', $normalizedExpired);
                    } else {
                        $this->db->where('expired_date', null);
                    }
                    $existingStockBatch = $this->db->get('tberp_stock_batch')->row_array();

                    if ($existingStockBatch) {
                        $this->db->where('id', $existingStockBatch['id']);
                        $this->db->set('qty_on_hand', 'qty_on_hand + ' . $stockQty, FALSE);
                        $this->db->set('update_at', date('Y-m-d H:i:s'));
                        $this->db->update('tberp_stock_batch');
                    } else {
                        $this->db->insert('tberp_stock_batch', [
                            'kd_barang'    => $kb,
                            'gudang_id'    => $gudang_id,
                            'no_lot'       => $stockNoLot,
                            'expired_date' => $normalizedExpired,
                            'qty_on_hand'  => $stockQty,
                            'qty_reserved' => 0,
                        ]);
                    }
                }

                if ($this->db->table_exists('tberp_stock_ledger')) {
                    $this->db->insert('tberp_stock_ledger', [
                        'kd_barang'    => $kb,
                        'gudang_id'    => $gudang_id,
                        'no_lot'       => $stockNoLot,
                        'expired_date' => $normalizedExpired,
                        'qty'          => $stockQty,
                        'tipe'         => 'RJUAL',
                        'ref_no'       => $no_retur,
                        'ref_type'     => 'RETUR_PENJUALAN',
                        'created_at'   => date('Y-m-d H:i:s'),
                    ]);
                }
            }
        }
        $this->M_ReturPenjualan->save_retur_penjualan_detail($rows);

        if ($isConsignmentReturn) {
            $stockResult = $this->M_ReturPenjualan->process_consignment_return($no_retur, $gudang_id, $rows);
            if (!$stockResult['success']) {
                $this->db->trans_rollback();
                $this->session->set_flashdata('error', $stockResult['message']);
                redirect('retur_penjualan/retur/buat/' . $id_spr);
                return;
            }
        }

        // Update SPR status jadi selesai
        $this->M_ReturPenjualan->update_spr_status($id_spr, 'selesai', [
            'logistik_by'      => $user['nama'],
            'logistik_at'      => date('Y-m-d H:i:s'),
            'logistik_catatan' => 'Retur Penjualan dibuat: ' . $no_retur,
            'update_by'        => $user['nama'],
        ]);

        // Record Log for SPR completed and Retur created
        $this->M_ReturPenjualan->record_log($spr['no_spr'], 'spr', 'logistik_process', $spr['status'], 'selesai', 'Retur Penjualan dibuat: ' . $no_retur, $user['nama']);
        $this->M_ReturPenjualan->record_log($no_retur, 'retur', 'retur_create', null, 'menunggu_verifikasi', $catatan_log, $user['nama']);

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            $this->session->set_flashdata('error', 'Gagal menyimpan retur dan mutasi stok. Seluruh perubahan dibatalkan.');
            redirect('retur_penjualan/retur/buat/' . $id_spr);
            return;
        }
        $this->db->trans_commit();

        if (!empty($approvedAdj) && ($approvedAdj['status'] ?? '') === 'APPROVED') {
            $this->M_ReturPenjualan->update_spr_adjustment_status((int)$approvedAdj['id_request'], [
                'status'   => 'USED',
                'id_retur' => (int)$id_retur,
            ]);
        }

        $this->session->set_flashdata('success', "Retur Penjualan <strong>{$no_retur}</strong> berhasil dibuat dan menunggu verifikasi Admin Retur.");
        redirect('retur_penjualan/retur/detail/' . $id_retur);
    }

    /** ADMLPB (Yunika): mengajukan permohonan adjustment SPR sebelum membuat Retur Penjualan */
    public function retur_request_adjustment($id_spr)
    {
        if (!$this->_isAdmlpb() || $this->input->server('REQUEST_METHOD') !== 'POST') {
            redirect('retur_penjualan/admlpb');
            return;
        }

        $spr = $this->M_ReturPenjualan->get_spr($id_spr);
        if (!$spr || $spr['status'] !== 'disetujui_kadep') {
            $this->session->set_flashdata('error', 'SPR tidak valid atau belum berstatus Disetujui Kadep.');
            redirect('retur_penjualan/admlpb');
            return;
        }

        $latest = $this->M_ReturPenjualan->get_latest_spr_adjustment($id_spr);
        if ($latest && $latest['status'] === 'PENDING') {
            $this->session->set_flashdata('error', 'Pengajuan adjustment (' . $latest['no_request'] . ') masih menunggu persetujuan Ahmad.');
            redirect('retur_penjualan/retur/buat/' . $id_spr);
            return;
        }

        $alasan = trim((string)$this->input->post('alasan_adjustment', true));
        if ($alasan === '') {
            $this->session->set_flashdata('error', 'Alasan adjustment wajib diisi.');
            redirect('retur_penjualan/retur/buat/' . $id_spr);
            return;
        }

        $sprDetails = $this->M_ReturPenjualan->get_spr_detail($id_spr);
        $adjQtys   = $this->input->post('adj_qty') ?: [];
        $adjBatch  = $this->input->post('adj_no_batch') ?: [];
        $adjExp    = $this->input->post('adj_expired_date') ?: [];

        $items = [];
        foreach ($sprDetails as $sd) {
            $sid = (int)$sd['id_spr_detail'];
            $items[] = [
                'id_spr_detail'    => $sid,
                'kd_barang'        => $sd['kd_barang'] ?? '',
                'nama_barang'      => $sd['nama_barang'] ?? '',
                'satuan'           => $sd['satuan'] ?? '',
                'no_faktur'        => $sd['no_faktur'] ?? '',
                'qty_spr'          => (float)($sd['qty'] ?? 0),
                'no_batch_spr'     => trim((string)($sd['no_batch'] ?? '')),
                'expired_date_spr' => !empty($sd['expired_date']) ? date('Y-m-d', strtotime($sd['expired_date'])) : '',
                'qty_adj'          => isset($adjQtys[$sid]) ? $this->_parseQty($adjQtys[$sid]) : (float)($sd['qty'] ?? 0),
                'no_batch_adj'     => isset($adjBatch[$sid]) ? trim((string)$adjBatch[$sid]) : trim((string)($sd['no_batch'] ?? '')),
                'expired_date_adj' => !empty($adjExp[$sid]) ? date('Y-m-d', strtotime($adjExp[$sid])) : (!empty($sd['expired_date']) ? date('Y-m-d', strtotime($sd['expired_date'])) : ''),
                'harga_satuan'     => (float)($sd['harga'] ?? 0),
            ];
        }

        $user = $this->_getUser();
        $noReq = $this->M_ReturPenjualan->generate_no_adj_request();
        $this->M_ReturPenjualan->create_spr_adjustment_request([
            'no_request'         => $noReq,
            'id_spr'             => (int)$id_spr,
            'no_spr'             => $spr['no_spr'],
            'status'             => 'PENDING',
            'alasan'             => $alasan,
            'items_json'         => json_encode($items, JSON_UNESCAPED_UNICODE),
            'requested_by'       => $user['nama'],
            'requested_username' => $user['username'],
            'requested_at'       => date('Y-m-d H:i:s'),
        ]);

        $this->session->set_flashdata('success', "Pengajuan adjustment <strong>{$noReq}</strong> berhasil dikirim ke Ahmad (MT Manager Accounting &amp; Tax) untuk persetujuan.");
        redirect('retur_penjualan/retur/buat/' . $id_spr);
    }

    /** Halaman review & approval adjustment retur SPR (Ahmad / MT Manager Accounting & Tax) */
    public function retur_adjustment_review($id_request)
    {
        $req = $this->M_ReturPenjualan->get_spr_adjustment_by_id($id_request);
        if (!$req) {
            show_404();
            return;
        }
        $spr = $this->M_ReturPenjualan->get_spr((int)$req['id_spr']);
        $data['page_title']  = 'KARISMA — Approval Adjustment Retur ' . $req['no_request'];
        $data['req']         = $req;
        $data['spr']         = $spr;
        $data['items']       = json_decode($req['items_json'] ?? '[]', true) ?: [];
        $data['can_approve'] = $this->_isManagerAccountingTax();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/retur/retur_adjustment_review.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    /** Ahmad (MT Manager Accounting & Tax): setujui pengajuan adjustment */
    public function retur_adjustment_approve($id_request)
    {
        if (!$this->_isManagerAccountingTax() || $this->input->server('REQUEST_METHOD') !== 'POST') {
            $this->_denyAccess('Hanya Ahmad (MT Manager Accounting & Tax) atau Admin yang dapat menyetujui adjustment retur.');
            return;
        }
        $req = $this->M_ReturPenjualan->get_spr_adjustment_by_id($id_request);
        if (!$req || $req['status'] !== 'PENDING') {
            $this->session->set_flashdata('error', 'Pengajuan adjustment tidak ditemukan atau sudah diproses.');
            redirect('dashboard');
            return;
        }

        $user = $this->_getUser();
        $note = trim((string)$this->input->post('approval_note', true));
        $this->M_ReturPenjualan->update_spr_adjustment_status($id_request, [
            'status'            => 'APPROVED',
            'approved_by'       => $user['nama'],
            'approved_username' => $user['username'],
            'approved_at'       => date('Y-m-d H:i:s'),
            'approval_note'     => $note,
        ]);

        $this->session->set_flashdata('success', "Adjustment Retur <strong>{$req['no_request']}</strong> disetujui. Admin LPB dapat melanjutkan proses retur.");
        redirect('retur_penjualan/retur/adjustment/' . $id_request);
    }

    /** Ahmad (MT Manager Accounting & Tax): tolak pengajuan adjustment */
    public function retur_adjustment_reject($id_request)
    {
        if (!$this->_isManagerAccountingTax() || $this->input->server('REQUEST_METHOD') !== 'POST') {
            $this->_denyAccess('Hanya Ahmad (MT Manager Accounting & Tax) atau Admin yang dapat menolak adjustment retur.');
            return;
        }
        $req = $this->M_ReturPenjualan->get_spr_adjustment_by_id($id_request);
        if (!$req || $req['status'] !== 'PENDING') {
            $this->session->set_flashdata('error', 'Pengajuan adjustment tidak ditemukan atau sudah diproses.');
            redirect('dashboard');
            return;
        }

        $note = trim((string)$this->input->post('approval_note', true));
        if ($note === '') {
            $this->session->set_flashdata('error', 'Catatan alasan penolakan wajib diisi.');
            redirect('retur_penjualan/retur/adjustment/' . $id_request);
            return;
        }

        $user = $this->_getUser();
        $this->M_ReturPenjualan->update_spr_adjustment_status($id_request, [
            'status'            => 'REJECTED',
            'approved_by'       => $user['nama'],
            'approved_username' => $user['username'],
            'approved_at'       => date('Y-m-d H:i:s'),
            'approval_note'     => $note,
        ]);

        $this->session->set_flashdata('success', "Adjustment Retur <strong>{$req['no_request']}</strong> telah ditolak.");
        redirect('retur_penjualan/retur/adjustment/' . $id_request);
    }

    /** Detail Retur Penjualan */
    public function retur_detail($id_retur)
    {
        $retur = $this->M_ReturPenjualan->get_retur_penjualan($id_retur);
        if (!$retur) {
            $this->session->set_flashdata('error', 'Retur Penjualan tidak ditemukan.');
            redirect('retur_penjualan/retur');
            return;
        }

        $user    = $this->_getUser();
        $jobdesk = $user['jobdesk'];

        $data['page_title']   = 'KARISMA — Detail Retur ' . $retur['no_retur'];
        $data['retur']        = $retur;
        $data['retur_detail'] = $this->M_ReturPenjualan->get_retur_penjualan_detail($id_retur);
        $data['user']         = $user;

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/retur/retur_detail.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    /** Persetujuan/Approval Retur Penjualan */
    public function retur_approve($id_retur)
    {
        $retur = $this->M_ReturPenjualan->get_retur_penjualan($id_retur);
        if (!$retur) {
            $this->session->set_flashdata('error', 'Retur Penjualan tidak ditemukan.');
            redirect('retur_penjualan/retur');
            return;
        }

        $user    = $this->_getUser();
        $jobdesk = strtoupper((string)$user['jobdesk']);

        // Check if this retur is waiting for the logged in user's role approval
        $st = $retur['status_retur'];
        $allowed = false;
        if ($this->_isAdminUser() && in_array($st, ['retur_menunggu_mngacc', 'retur_menunggu_mngsc', 'retur_menunggu_kadepub', 'retur_menunggu_mngse', 'retur_menunggu_kadepsc', 'retur_menunggu_dirop', 'retur_menunggu_dirut'], true)) {
            $allowed = true;
        } elseif ($st === 'retur_menunggu_mngacc' && $this->_isMngacc()) {
            $allowed = true;
        } elseif ($st === 'retur_menunggu_mngsc' && $this->_isKoorSC()) {
            $allowed = true;
        } elseif ($st === 'retur_menunggu_kadepub' && $this->_isKadepub()) {
            $allowed = true;
        } elseif ($st === 'retur_menunggu_mngse' && $this->_isMngse()) {
            $allowed = true;
        } elseif ($st === 'retur_menunggu_kadepsc' && $this->_isKadepSC()) {
            $allowed = true;
        } elseif ($st === 'retur_menunggu_dirop' && $this->_isDirop()) {
            $allowed = true;
        } elseif ($st === 'retur_menunggu_dirut' && $this->_isDirut()) {
            $allowed = true;
        }

        if (!$allowed) {
            $this->session->set_flashdata('error', 'Anda tidak memiliki hak akses untuk memberikan persetujuan pada tahap ini.');
            redirect('retur_penjualan/retur/detail/' . $id_retur);
            return;
        }

        $data['page_title']   = 'KARISMA — Persetujuan Retur ' . $retur['no_retur'];
        $data['retur']        = $retur;
        $data['retur_detail'] = $this->M_ReturPenjualan->get_retur_penjualan_detail($id_retur);
        $data['user']         = $user;

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/retur/retur_approval.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    // ================================================================
    // ADMIN STOCK — Verifikasi Retur Penjualan
    // ================================================================

    /** Admin Retur: Form verifikasi Retur */
    public function retur_verifikasi($id_retur)
    {
        if (!$this->_isAdminStock()) {
            $this->_denyAccess('Hanya Admin Retur yang dapat memverifikasi Retur Penjualan.');
            return;
        }

        $retur = $this->M_ReturPenjualan->get_retur_penjualan($id_retur);
        if (!$retur || $retur['status_retur'] !== 'menunggu_verifikasi') {
            $this->session->set_flashdata('error', 'Retur tidak valid atau sudah diproses.');
            redirect('retur_penjualan/retur');
            return;
        }

        $data['page_title']   = 'KARISMA — Verifikasi Retur ' . $retur['no_retur'];
        $data['retur']        = $retur;
        $data['retur_detail'] = $this->M_ReturPenjualan->get_retur_penjualan_detail($id_retur);
        $data['user']         = $this->_getUser();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/retur/retur_verifikasi.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    /** Admin Retur: Simpan keputusan verifikasi Retur */
    public function retur_verifikasi_simpan($id_retur)
    {
        if (!$this->_isAdminStock() || $this->input->server('REQUEST_METHOD') !== 'POST') {
            redirect('retur_penjualan/retur');
            return;
        }

        $retur = $this->M_ReturPenjualan->get_retur_penjualan($id_retur);
        if (!$retur || $retur['status_retur'] !== 'menunggu_verifikasi') {
            $this->session->set_flashdata('error', 'Retur tidak valid.');
            redirect('retur_penjualan/retur');
            return;
        }

        $aksi         = $this->input->post('aksi');
        $catatan      = $this->input->post('catatan_admretur');
        $is_revisi    = (int)$this->input->post('is_revisi') ?: 0;
        $user         = $this->_getUser();
        $id_retur_det = $this->input->post('id_retur_detail') ?: [];
        $qty_retur    = $this->input->post('qty_retur') ?: [];
        $harga_satuan = $this->input->post('harga_satuan') ?: [];
        
        $nama_barang_arr = $this->input->post('nama_barang') ?: [];
        $no_faktur_arr   = $this->input->post('no_faktur') ?: [];
        $no_batch_arr    = $this->input->post('no_batch') ?: [];
        $expired_date_arr= $this->input->post('expired_date') ?: [];

        foreach ($id_retur_det as $i => $idd) {
            $update_data = [
                'qty_retur'    => $this->_parseQty($qty_retur[$i] ?? 0),
                'harga_satuan' => $this->_parseHarga($harga_satuan[$i] ?? 0),
            ];

            if (isset($nama_barang_arr[$i])) {
                $update_data['nama_barang'] = $nama_barang_arr[$i];
            }
            if (isset($no_faktur_arr[$i])) {
                $update_data['no_faktur'] = $no_faktur_arr[$i];
            }
            if (isset($no_batch_arr[$i])) {
                $update_data['no_batch'] = $no_batch_arr[$i];
            }
            if (!empty($expired_date_arr[$i])) {
                $update_data['expired_date'] = $expired_date_arr[$i];
            } else {
                $update_data['expired_date'] = null;
            }

            $this->M_ReturPenjualan->update_retur_penjualan_detail_row((int)$idd, $update_data);
        }

        if ($aksi === 'setuju') {
            $new_status = 'retur_menunggu_mngacc';
            $next_label = 'Manager Account';
        } else {
            $new_status = 'ditolak';
        }

        $this->M_ReturPenjualan->update_retur_penjualan_status($id_retur, $new_status, [
            'is_revisi'         => $is_revisi,
            'admretur_by_retur' => $user['nama'],
            'admretur_at_retur' => date('Y-m-d H:i:s'),
            'catatan_admretur'  => $catatan,
            'update_by_retur'   => $user['nama'],
        ]);

        // Record Log
        $this->M_ReturPenjualan->record_log($retur['no_retur'], 'retur', $aksi === 'setuju' ? 'retur_verify' : 'retur_reject', $retur['status_retur'], $new_status, $catatan, $user['nama']);

        $msg = ($aksi === 'setuju')
            ? "Retur <strong>{$retur['no_retur']}</strong> diverifikasi, lanjut ke {$next_label}."
            : "Retur <strong>{$retur['no_retur']}</strong> ditolak oleh Admin Retur.";

        $this->session->set_flashdata('success', $msg);
        redirect('retur_penjualan/retur');
    }

    // ================================================================
    // COLLECTION — Proses Retur Penjualan
    // ================================================================

    /** Collection: Form proses Retur */
    public function retur_collection($id_retur)
    {
        if (!$this->_isCollection()) {
            $this->_denyAccess('Hanya Team Collection yang dapat memproses tahap ini.');
            return;
        }

        $retur = $this->M_ReturPenjualan->get_retur_penjualan($id_retur);
        if (!$retur || !in_array($retur['status_retur'], ['menunggu_collection', 'selesai'])) {
            $this->session->set_flashdata('error', 'Retur tidak valid atau belum diverifikasi Admin Retur.');
            redirect('retur_penjualan/retur');
            return;
        }

        if ($retur['status_retur'] === 'selesai' && (float)$retur['sisa_saldo_retur'] <= 0 && $retur['tipe_retur'] === 'biasa') {
            $this->session->set_flashdata('error', 'Saldo retur ini sudah habis terpakai (0).');
            redirect('retur_penjualan/retur');
            return;
        }

        $retur_detail = $this->M_ReturPenjualan->get_retur_penjualan_detail($id_retur);
        $total_retur  = 0;
        foreach ($retur_detail as $d) $total_retur += (float)$d['qty_retur'] * (float)$d['harga_satuan'];
        
        $this->load->model('M_pembayaran');
        $faktur_belum_lunas = $this->M_pembayaran->get_unpaid_faktur_by_customer($retur['kd_customer']);

        $data['page_title']   = 'KARISMA — Collection: Proses Retur ' . $retur['no_retur'];
        $data['retur']        = $retur;
        $data['retur_detail'] = $retur_detail;
        $data['total_retur']  = $total_retur;
        $data['faktur_belum_lunas'] = $faktur_belum_lunas;
        $data['all_returns']        = $this->M_ReturPenjualan->get_available_returns_for_customer($retur['kd_customer'], null);
        $data['user']         = $this->_getUser();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/retur/retur_collection.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    /** Collection: Simpan keputusan */
    public function retur_collection_simpan($id_retur)
    {
        if (!$this->_isCollection() || $this->input->server('REQUEST_METHOD') !== 'POST') {
            redirect('retur_penjualan/retur');
            return;
        }

        $retur = $this->M_ReturPenjualan->get_retur_penjualan($id_retur);
        if (!$retur || !in_array($retur['status_retur'], ['menunggu_collection', 'selesai'])) {
            $this->session->set_flashdata('error', 'Retur tidak valid.');
            redirect('retur_penjualan/retur');
            return;
        }

        $id_faktur_potong    = $this->input->post('id_faktur_potong');
        $raw_potongan        = (string)$this->input->post('nominal_potongan');
        $clean_potongan      = str_replace(['Rp', 'rp', ' ', '.'], '', $raw_potongan);
        $clean_potongan      = str_replace(',', '.', $clean_potongan);
        $nominal_potongan    = (float)$clean_potongan;
        $catatan_collection  = $this->input->post('catatan_collection');
        $user                = $this->_getUser();

        $this->load->model('M_pembayaran');
        $faktur = $this->M_pembayaran->get_faktur_summary($id_faktur_potong);
        
        if (!$faktur) {
            $this->session->set_flashdata('error', 'Faktur tidak ditemukan.');
            redirect('retur_penjualan/retur/collection/' . $id_retur);
            return;
        }
        
        if ($nominal_potongan > (float)$faktur['sisa_tagihan']) {
            $this->session->set_flashdata('error', 'Nominal potongan melebihi sisa tagihan faktur.');
            redirect('retur_penjualan/retur/collection/' . $id_retur);
            return;
        }
        
        if ($retur['tipe_retur'] === 'biasa') {
            $selected_returs = $this->input->post('selected_returs') ?: [];
            if (empty($selected_returs)) {
                $this->session->set_flashdata('error', 'Tidak ada retur yang dipilih untuk pemotongan.');
                redirect('retur_penjualan/retur/collection/' . $id_retur);
                return;
            }

            $max_potong = 0;
            $valid_returs = [];
            foreach ($selected_returs as $sel_id) {
                $sel_retur = $this->M_ReturPenjualan->get_retur_penjualan($sel_id);
                if ($sel_retur && $sel_retur['kd_customer'] === $retur['kd_customer'] && (float)$sel_retur['sisa_saldo_retur'] > 0 && in_array($sel_retur['status_retur'], ['menunggu_collection', 'selesai'])) {
                    $max_potong += (float)$sel_retur['sisa_saldo_retur'];
                    $valid_returs[] = $sel_retur;
                }
            }

            if ($nominal_potongan > $max_potong) {
                $this->session->set_flashdata('error', 'Nominal potongan melebihi sisa saldo retur gabungan terpilih.');
                redirect('retur_penjualan/retur/collection/' . $id_retur);
                return;
            }
            
            // Distribusikan potongan ke retur yang terpilih
            $sisa_nominal_yg_harus_dipotong = $nominal_potongan;
            
            $this->db->trans_start();

            foreach ($valid_returs as $r) {
                if ($sisa_nominal_yg_harus_dipotong <= 0) break;
                
                $saldo_r = (float)$r['sisa_saldo_retur'];
                if ($saldo_r <= 0) continue;

                $potong_di_sini = min($saldo_r, $sisa_nominal_yg_harus_dipotong);
                $sisa_nominal_yg_harus_dipotong -= $potong_di_sini;
                $new_sisa = $saldo_r - $potong_di_sini;

                $instruksi_nominal = "Instruksi Potong Faktur {$faktur['no_faktur']} senilai Rp " . number_format($potong_di_sini, 0, ',', '.') . ". ";
                $catatan_khusus = $instruksi_nominal . ($r['id_retur'] == $id_retur ? $catatan_collection : '');

                $this->db->where('id_retur', $r['id_retur']);
                $this->db->update('tbrp_retur_penjualan_header', [
                    'sisa_saldo_retur'   => $new_sisa,
                    'collection_by'      => $user['nama'],
                    'collection_at'      => date('Y-m-d H:i:s'),
                    'catatan_collection' => $catatan_khusus,
                    'no_faktur_potong'   => $faktur['no_faktur'],
                    'update_by_retur'    => $user['nama'],
                    'status_retur'       => 'menunggu_kasir'
                ]);

                $notif_msg = "Rekomendasi potong faktur {$faktur['no_faktur']} sejumlah Rp " . number_format($potong_di_sini, 0, ',', '.') . ". Menunggu eksekusi pembayaran oleh Keuangan.";
                $this->M_ReturPenjualan->record_log($r['no_retur'], 'retur', 'retur_collection_potong', $r['status_retur'], 'menunggu_kasir', $notif_msg, $user['nama']);
            }
            
            $this->db->trans_complete();

            if ($this->db->trans_status() === FALSE) {
                $this->session->set_flashdata('error', 'Gagal memproses pemotongan faktur.');
            } else {
                $this->session->set_flashdata('success', "Instruksi pemotongan faktur berhasil disimpan untuk " . count($semua_retur) . " retur. Menunggu eksekusi Keuangan.");
            }
            redirect('retur_penjualan/retur');
            return;
        } else {
            $this->M_ReturPenjualan->update_retur_penjualan_status($id_retur, 'menunggu_kasir', [
                'collection_by'      => $user['nama'],
                'collection_at'      => date('Y-m-d H:i:s'),
                'catatan_collection' => $catatan_collection,
                'no_faktur_potong'   => $faktur['no_faktur'],
                'update_by_retur'    => $user['nama'],
            ]);

            $this->M_ReturPenjualan->record_log($retur['no_retur'], 'retur', 'retur_collection', $retur['status_retur'], 'menunggu_kasir', $catatan_collection, $user['nama']);

            $this->session->set_flashdata('success', "Retur <strong>{$retur['no_retur']}</strong> selesai diproses Collection, lanjut ke Kasir.");
            redirect('retur_penjualan/retur/detail/' . $id_retur);
        }
    }

    // ================================================================
    // KASIR — Selesaikan Retur Penjualan
    // ================================================================



    /** ADMLPB: form edit Retur Penjualan yang ditolak. */
    public function retur_edit($id_retur)
    {
        if (!$this->_isAdmlpb()) {
            $this->_denyAccess('Hanya ADMLPB yang dapat mengedit Retur Penjualan.');
            return;
        }

        $retur = $this->M_ReturPenjualan->get_retur_penjualan($id_retur);
        if (!$retur || $retur['status_retur'] !== 'ditolak') {
            $this->session->set_flashdata('error', 'Retur Penjualan tidak valid atau statusnya bukan Ditolak.');
            redirect('retur_penjualan/retur');
            return;
        }

        $this->load->model('M_SalesOrder');
        $data['page_title']  = 'KARISMA — Edit Retur Penjualan ' . $retur['no_retur'];
        $data['retur']       = $retur;
        $data['retur_detail'] = $this->M_ReturPenjualan->get_retur_penjualan_detail($id_retur);
        $data['user']        = $this->_getUser();
        $data['no_retur']    = $retur['no_retur'];
        $data['is_consignment_return'] = (($retur['tipe_retur'] ?? '') === 'konsinyasi');
        $data['consignment_warehouse'] = $this->_getConsignmentWarehouse();
        $data['gudang_list'] = $data['is_consignment_return']
            ? [$data['consignment_warehouse']]
            : $this->db->where('is_active', 1)->order_by('nama_gudang', 'ASC')->get('tb_gudang')->result_array();

        // Agar retur_form.php reuseable, kita mapping $spr ke info dasar
        $data['spr'] = [
            'id_spr'        => $retur['id_spr'],
            'no_spr'        => $retur['no_spr'],
            'nama_customer' => $retur['nama_customer'],
            'alamat'        => $retur['alamat'],
            'nama_sales'    => $retur['nama_sales'],
            'tipe_retur'    => $retur['tipe_retur'],
        ];

        // Mapping $retur_detail ke bentuk yang mirip dengan $spr_detail agar foreach di retur_form.php jalan
        $data['spr_detail'] = [];
        foreach ($data['retur_detail'] as $rd) {
            $data['spr_detail'][] = [
                'id_spr_detail' => $rd['id_spr_detail'],
                'kd_barang'     => $rd['kd_barang'] ?? '',
                'nama_barang'   => $rd['nama_barang'],
                'satuan'        => $rd['satuan'],
                'no_faktur'     => $rd['no_faktur'],
                'no_batch'      => $rd['no_batch'],
                'expired_date'  => $rd['expired_date'],
                'qty'           => $rd['qty_retur'],
                'harga'         => $rd['harga_satuan'],
            ];
        }

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/retur/retur_form.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    /** ADMLPB: update Retur Penjualan yang ditolak. */
    public function retur_update($id_retur)
    {
        if (!$this->_isAdmlpb() || $this->input->server('REQUEST_METHOD') !== 'POST') {
            redirect('retur_penjualan/retur');
            return;
        }

        $retur = $this->M_ReturPenjualan->get_retur_penjualan($id_retur);
        if (!$retur || $retur['status_retur'] !== 'ditolak') {
            $this->session->set_flashdata('error', 'Retur tidak valid atau statusnya bukan Ditolak.');
            redirect('retur_penjualan/retur');
            return;
        }

        $user        = $this->_getUser();
        $tanggal     = $this->input->post('tanggal_retur');
        $catatan_log = $this->input->post('catatan_admlpb');
        $gudang_id   = (($retur['tipe_retur'] ?? '') === 'konsinyasi')
            ? (int)$this->_getConsignmentWarehouse()['id_gudang']
            : $this->input->post('gudang_id');
        $submit_action = $this->input->post('submit_action');

        $header = [
            'tanggal_retur'     => $tanggal ?: date('Y-m-d'),
            'catatan_logistik'  => $catatan_log,
            'gudang_id'         => $gudang_id,
            'update_by_retur'   => $user['nama'],
            'update_at_retur'   => date('Y-m-d H:i:s'),
        ];

        if ($submit_action === 'resubmit') {
            $header['status_retur'] = 'menunggu_verifikasi';
            $header['admretur_by_retur'] = null;
            $header['admretur_at_retur'] = null;
            $header['catatan_admretur'] = null;
        }

        $this->db->where('id_retur', $id_retur);
        $this->db->update('tbrp_retur_penjualan_header', $header);

        // Record Log
        $this->M_ReturPenjualan->record_log($retur['no_retur'], 'retur', $submit_action === 'resubmit' ? 'retur_edit_submit' : 'retur_edit', $retur['status_retur'], $submit_action === 'resubmit' ? 'menunggu_verifikasi' : $retur['status_retur'], $catatan_log, $user['nama']);

        $msg = ($submit_action === 'resubmit')
            ? "Retur Penjualan <strong>{$retur['no_retur']}</strong> berhasil diupdate dan diajukan kembali."
            : "Retur Penjualan <strong>{$retur['no_retur']}</strong> berhasil diupdate.";

        $this->session->set_flashdata('success', $msg);
        redirect('retur_penjualan/retur/detail/' . $id_retur);
    }

    /** ADMLPB: ajukan kembali Retur Penjualan yang ditolak. */
    public function retur_submit($id_retur)
    {
        if (!$this->_isAdmlpb()) {
            $this->_denyAccess('Hanya ADMLPB yang dapat mengajukan Retur Penjualan.');
            return;
        }

        $retur = $this->M_ReturPenjualan->get_retur_penjualan($id_retur);
        if (!$retur || $retur['status_retur'] !== 'ditolak') {
            $this->session->set_flashdata('error', 'Retur tidak valid atau statusnya bukan Ditolak.');
            redirect('retur_penjualan/retur');
            return;
        }

        $user = $this->_getUser();

        $this->M_ReturPenjualan->update_retur_penjualan_status($id_retur, 'menunggu_verifikasi', [
            'update_by_retur' => $user['nama'],
            // Reset rejection info
            'admretur_by_retur' => null,
            'admretur_at_retur' => null,
            'catatan_admretur' => null,
        ]);

        // Record Log
        $this->M_ReturPenjualan->record_log($retur['no_retur'], 'retur', 'retur_submit', $retur['status_retur'], 'menunggu_verifikasi', null, $user['nama']);

        $this->session->set_flashdata('success', "Retur Penjualan <strong>{$retur['no_retur']}</strong> berhasil diajukan kembali ke Admin Retur.");
        redirect('retur_penjualan/retur');
    }

    /** View activity logs */
    public function activity_log()
    {
        $data['page_title']    = 'KARISMA — Activity Log Modul Retur';
        $data['logs']          = $this->M_ReturPenjualan->get_activity_logs();
        $data['user']          = $this->_getUser();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/retur/activity_log.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    /** Real-time pending approval notifications */
    public function get_pending_notifications()
    {
        // Pertahankan flashdata agar request polling background tidak menghapus notifikasi redirect
        if (isset($this->session) && method_exists($this->session, 'get_flash_keys')) {
            $flashKeys = $this->session->get_flash_keys();
            if (!empty($flashKeys)) {
                $this->session->keep_flashdata($flashKeys);
            }
        }
        $jobdesk = strtoupper((string)($this->session->userdata('jobdesk') ?? ''));
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        $pending_items = [];
        
        // 1. Manager SC
        if ($this->_isKoorSC()) {
            $sprs = $this->db->get_where('tbrp_spr_header', ['status' => 'diajukan'])->result_array();
            foreach ($sprs as $s) {
                $pending_items[] = [
                    'id' => 'spr_' . $s['id_spr'] . '_' . $s['status'],
                    'title' => 'Persetujuan SPR Baru',
                    'body' => 'SPR ' . $s['no_spr'] . ' menunggu verifikasi Anda.',
                    'url' => base_url('retur_penjualan/mngsc/verifikasi/' . $s['id_spr'])
                ];
            }
        }

        // 1.5. KADEPUB
        if ($this->_isKadepub()) {
            $sprs = $this->db->get_where('tbrp_spr_header', ['status' => 'menunggu_kadepub'])->result_array();
            foreach ($sprs as $s) {
                $pending_items[] = [
                    'id' => 'spr_' . $s['id_spr'] . '_' . $s['status'],
                    'title' => 'Persetujuan SPR Jagung',
                    'body' => 'SPR ' . $s['no_spr'] . ' menunggu persetujuan Kadep Unit Bisnis.',
                    'url' => base_url('retur_penjualan/kadepub/verifikasi/' . $s['id_spr'])
                ];
            }
        }
        
        // 2. Admin Penjualan — Cek SPR setelah Manager SC
        if ($this->_isAdmpnj()) {
            $sprs = $this->db->get_where('tbrp_spr_header', ['status' => 'diverifikasi_koor'])->result_array();
            foreach ($sprs as $s) {
                $pending_items[] = [
                    'id' => 'spr_' . $s['id_spr'] . '_' . $s['status'],
                    'title' => 'Pengecekan SPR (Admin Penjualan)',
                    'body' => 'SPR ' . $s['no_spr'] . ' menunggu pengecekan Anda.',
                    'url' => base_url('retur_penjualan/admretur/cek/' . $s['id_spr'])
                ];
            }
        }

        // 2.5. Admin Retur (Dewi) — Verifikasi Retur setelah Admin LPB
        if ($this->_isAdminStock()) {
            $returs = $this->db->get_where('tbrp_retur_penjualan_header', ['status_retur' => 'menunggu_verifikasi'])->result_array();
            foreach ($returs as $r) {
                $pending_items[] = [
                    'id' => 'retur_' . $r['id_retur'] . '_' . $r['status_retur'],
                    'title' => 'Verifikasi Retur (Admin Retur)',
                    'body' => 'Retur ' . $r['no_retur'] . ' menunggu verifikasi Anda.',
                    'url' => base_url('retur_penjualan/retur/verifikasi/' . $r['id_retur'])
                ];
            }
        }
        
        // 3. Kadep SC
        if ($this->_isKadepSC()) {
            $sprs = $this->db->get_where('tbrp_spr_header', ['status' => 'dicek_admretur'])->result_array();
            foreach ($sprs as $s) {
                $pending_items[] = [
                    'id' => 'spr_' . $s['id_spr'] . '_' . $s['status'],
                    'title' => 'Persetujuan SPR (Kadep SC)',
                    'body' => 'SPR ' . $s['no_spr'] . ' menunggu persetujuan Anda.',
                    'url' => base_url('retur_penjualan/kadep_sc/approve/' . $s['id_spr'])
                ];
            }
        }
        
        // 5. Collection: Dinonaktifkan agar retur yang sudah sampai di bagian Collection tidak memunculkan notifikasi
        
        // 6. Kasir
        if ($this->_isKasir()) {
            $returs = $this->db->get_where('tbrp_retur_penjualan_header', ['status_retur' => 'menunggu_kasir'])->result_array();
            foreach ($returs as $r) {
                $pending_items[] = [
                    'id' => 'retur_' . $r['id_retur'] . '_' . $r['status_retur'],
                    'title' => 'Penyelesaian Retur (Kasir)',
                    'body' => 'Retur ' . $r['no_retur'] . ' siap diselesaikan oleh Kasir.',
                    'url' => base_url('retur_penjualan/retur/kasir/' . $r['id_retur'])
                ];
            }
        }
        
        // 6.5. Kadep UB (Retur Jagung)
        if ($this->_isKadepub()) {
            $returs = $this->db->get_where('tbrp_retur_penjualan_header', ['status_retur' => 'retur_menunggu_kadepub'])->result_array();
            foreach ($returs as $r) {
                $pending_items[] = [
                    'id' => 'retur_' . $r['id_retur'] . '_' . $r['status_retur'],
                    'title' => 'Persetujuan Retur (Kadep UB)',
                    'body' => 'Retur ' . $r['no_retur'] . ' menunggu persetujuan Anda.',
                    'url' => base_url('retur_penjualan/retur/detail/' . $r['id_retur'])
                ];
            }
        }

        // 6.6. Manager Account (Retur)
        if ($this->_isMngacc()) {
            $returs = $this->db->get_where('tbrp_retur_penjualan_header', ['status_retur' => 'retur_menunggu_mngacc'])->result_array();
            foreach ($returs as $r) {
                $pending_items[] = [
                    'id' => 'retur_' . $r['id_retur'] . '_' . $r['status_retur'],
                    'title' => 'Persetujuan Retur (Manager Account)',
                    'body' => 'Retur ' . $r['no_retur'] . ' menunggu persetujuan Anda.',
                    'url' => base_url('retur_penjualan/retur/detail/' . $r['id_retur'])
                ];
            }
        }

        // 6.7. Manager SC (Retur)
        if ($this->_isKoorSC()) {
            $returs = $this->db->get_where('tbrp_retur_penjualan_header', ['status_retur' => 'retur_menunggu_mngsc'])->result_array();
            foreach ($returs as $r) {
                $pending_items[] = [
                    'id' => 'retur_' . $r['id_retur'] . '_' . $r['status_retur'],
                    'title' => 'Persetujuan Retur (Manager SC)',
                    'body' => 'Retur ' . $r['no_retur'] . ' menunggu persetujuan Anda.',
                    'url' => base_url('retur_penjualan/retur/detail/' . $r['id_retur'])
                ];
            }
        }

        // 6.8. Manager SE (Retur)
        if ($this->_isMngse()) {
            $returs = $this->db->get_where('tbrp_retur_penjualan_header', ['status_retur' => 'retur_menunggu_mngse'])->result_array();
            foreach ($returs as $r) {
                $pending_items[] = [
                    'id' => 'retur_' . $r['id_retur'] . '_' . $r['status_retur'],
                    'title' => 'Persetujuan Retur (Manager SE)',
                    'body' => 'Retur ' . $r['no_retur'] . ' menunggu persetujuan Anda.',
                    'url' => base_url('retur_penjualan/retur/detail/' . $r['id_retur'])
                ];
            }
        }

        // 6.9. Kadep SC (Retur)
        if ($this->_isKadepSC()) {
            $returs = $this->db->get_where('tbrp_retur_penjualan_header', ['status_retur' => 'retur_menunggu_kadepsc'])->result_array();
            foreach ($returs as $r) {
                $pending_items[] = [
                    'id' => 'retur_' . $r['id_retur'] . '_' . $r['status_retur'],
                    'title' => 'Persetujuan Retur (Kadep SC)',
                    'body' => 'Retur ' . $r['no_retur'] . ' menunggu persetujuan Anda.',
                    'url' => base_url('retur_penjualan/retur/detail/' . $r['id_retur'])
                ];
            }
        }

        // 6.10. Direktur Operasional (Retur)
        if ($this->_isDirop()) {
            $returs = $this->db->get_where('tbrp_retur_penjualan_header', ['status_retur' => 'retur_menunggu_dirop'])->result_array();
            foreach ($returs as $r) {
                $pending_items[] = [
                    'id' => 'retur_' . $r['id_retur'] . '_' . $r['status_retur'],
                    'title' => 'Persetujuan Retur (Direktur Operasional)',
                    'body' => 'Retur ' . $r['no_retur'] . ' menunggu persetujuan Anda.',
                    'url' => base_url('retur_penjualan/retur/detail/' . $r['id_retur'])
                ];
            }
        }

        // 6.11. Direktur Utama (Retur)
        if ($this->_isDirut()) {
            $returs = $this->db->get_where('tbrp_retur_penjualan_header', ['status_retur' => 'retur_menunggu_dirut'])->result_array();
            foreach ($returs as $r) {
                $pending_items[] = [
                    'id' => 'retur_' . $r['id_retur'] . '_' . $r['status_retur'],
                    'title' => 'Persetujuan Retur (Direktur Utama)',
                    'body' => 'Retur ' . $r['no_retur'] . ' menunggu persetujuan Anda.',
                    'url' => base_url('retur_penjualan/retur/detail/' . $r['id_retur'])
                ];
            }
        }
        
        header('Content-Type: application/json');
        echo json_encode(['status' => true, 'data' => $pending_items]);
        exit;
    }

    /** Simpan persetujuan / penolakan Retur Penjualan oleh Manager/Direktur */
    public function retur_approve_simpan($id_retur)
    {
        if ($this->input->server('REQUEST_METHOD') !== 'POST') {
            redirect('retur_penjualan/retur');
            return;
        }

        $retur = $this->M_ReturPenjualan->get_retur_penjualan($id_retur);
        if (!$retur) {
            $this->session->set_flashdata('error', 'Retur Penjualan tidak ditemukan.');
            redirect('retur_penjualan/retur');
            return;
        }

        $st = $retur['status_retur'];
        $user = $this->_getUser();
        $jobdesk = $user['jobdesk'];

        // Map status to required role check and database column prefix
        $status_map = [
            'retur_menunggu_mngacc'   => ['check' => $this->_isMngacc() || $this->_isAdminUser(),  'prefix' => 'mngacc',   'label' => 'Manager Account'],
            'retur_menunggu_mngsc'    => ['check' => $this->_isKoorSC() || $this->_isAdminUser(),  'prefix' => 'mngsc',    'label' => 'Manager SC'],
            'retur_menunggu_kadepub'  => ['check' => $this->_isKadepub() || $this->_isAdminUser(), 'prefix' => 'kadepub',  'label' => 'Kadep UB'],
            'retur_menunggu_mngse'    => ['check' => $this->_isMngse() || $this->_isAdminUser(),   'prefix' => 'mngse',    'label' => 'Manager SE'],
            'retur_menunggu_kadepsc'  => ['check' => $this->_isKadepSC() || $this->_isAdminUser(), 'prefix' => 'kadepsc',  'label' => 'Kadep SC'],
            'retur_menunggu_dirop'    => ['check' => $this->_isDirop() || $this->_isAdminUser(),   'prefix' => 'dirop',    'label' => 'Direktur'],
            'retur_menunggu_dirut'    => ['check' => $this->_isDirut() || $this->_isAdminUser(),   'prefix' => 'dirut',    'label' => 'Direktur'],
        ];

        if (!isset($status_map[$st])) {
            $this->session->set_flashdata('error', 'Retur Penjualan tidak sedang menunggu persetujuan Anda.');
            redirect('retur_penjualan/retur/detail/' . $id_retur);
            return;
        }

        $cfg = $status_map[$st];

        // Check permission
        if (empty($cfg['check'])) {
            $this->session->set_flashdata('error', 'Anda tidak memiliki hak akses untuk menyetujui tahap ini.');
            redirect('retur_penjualan/retur/detail/' . $id_retur);
            return;
        }

        $tipeRetur = strtolower(trim($retur['tipe_retur'] ?? 'biasa'));
        $returTanpaJurnal = in_array($tipeRetur, ['replace', 'service', 'konsinyasi'], true)
            || (!empty($retur['is_revisi']) && (int)$retur['is_revisi'] === 1);
        if ($st === 'retur_menunggu_dirut' && !$returTanpaJurnal) {
            $this->load->model('M_Journal');
            if (!$this->M_Journal->periode_fiskal_terbuka($retur['tanggal_retur'] ?: date('Y-m-d'))) {
                $this->session->set_flashdata('error', 'Persetujuan ditolak: tanggal retur berada di luar periode fiskal yang sedang OPEN.');
                redirect('retur_penjualan/retur/detail/' . $id_retur);
                return;
            }
        }

        $aksi    = $this->input->post('aksi');
        $catatan = $this->input->post('catatan');

        if ($aksi === 'setuju') {
            $is_jagung = !empty($retur['is_jagung']);
            if ($st === 'retur_menunggu_mngacc') {
                $new_status = 'retur_menunggu_mngsc';
            } elseif ($st === 'retur_menunggu_mngsc') {
                $new_status = $is_jagung ? 'retur_menunggu_kadepub' : 'retur_menunggu_mngse';
            } elseif ($st === 'retur_menunggu_kadepub') {
                $new_status = 'retur_menunggu_mngse';
            } elseif ($st === 'retur_menunggu_mngse') {
                $new_status = 'retur_menunggu_kadepsc';
            } elseif ($st === 'retur_menunggu_kadepsc') {
                $new_status = 'retur_menunggu_dirop';
            } elseif ($st === 'retur_menunggu_dirop') {
                $new_status = 'selesai';
            } elseif ($st === 'retur_menunggu_dirut') {
                $new_status = 'selesai';
            } else {
                $new_status = 'selesai';
            }
            $log_action = 'retur_approve_' . $cfg['prefix'];
            $msg = $new_status === 'selesai'
                ? "Retur {$retur['no_retur']} berhasil disetujui direktur dan proses approval selesai."
                : "Retur {$retur['no_retur']} berhasil disetujui, lanjut ke tahap berikutnya.";
        } else {
            $new_status = 'ditolak';
            $log_action = 'retur_reject_' . $cfg['prefix'];
            $msg = "Retur {$retur['no_retur']} ditolak.";
        }

        // Update database header
        $update_fields = [
            $cfg['prefix'] . '_by_retur' => $user['nama'],
            $cfg['prefix'] . '_at_retur' => date('Y-m-d H:i:s'),
            'catatan_' . $cfg['prefix'] . '_retur' => $catatan,
            'update_by_retur' => $user['nama'],
        ];

        $this->M_ReturPenjualan->update_retur_penjualan_status($id_retur, $new_status, $update_fields);

        // Jika seluruh approval selesai, update saldo & posting jurnal retur.
        if ($new_status === 'selesai') {
            $retur_detail = $this->M_ReturPenjualan->get_retur_penjualan_detail($id_retur);
            $total_retur = 0;
            foreach ($retur_detail as $d) {
                $total_retur += (float)$d['qty_retur'] * (float)$d['harga_satuan'];
            }
            
            $tipe_retur = strtolower(trim($retur['tipe_retur'] ?? 'biasa'));
            $is_non_journal = in_array($tipe_retur, ['replace', 'service', 'konsinyasi'], true);

            $sisa_saldo = $total_retur;
            if ((isset($retur['is_revisi']) && $retur['is_revisi'] == 1) || $is_non_journal) {
                $sisa_saldo = 0; // Retur revisi, replace, service, dan konsinyasi tidak membentuk saldo refund.
            }

            $this->db->where('id_retur', $id_retur);
            $this->db->update('tbrp_retur_penjualan_header', [
                'total_nilai_retur' => $total_retur,
                'sisa_saldo_retur'  => $sisa_saldo
            ]);

            $is_refund = ($tipe_retur === 'biasa' || $tipe_retur === 'refund');
            
            if ($is_non_journal) {
                // Tipe replace, service, dan konsinyasi tidak menghasilkan jurnal akuntansi.
                $this->load->model('M_Journal');
                $this->M_Journal->post_jurnal_retur_penjualan($id_retur); // Memastikan jika ada jurnal lama akan dibersihkan
                $msg = "Retur {$retur['no_retur']} (tipe " . ucfirst($tipe_retur) . ") berhasil disetujui tanpa jurnal akuntansi.";
            } else if (!isset($retur['is_revisi']) || $retur['is_revisi'] == 0) {
                $this->load->model('M_Journal');
                $this->M_Journal->post_jurnal_retur_penjualan($id_retur);
                $msg = "Retur {$retur['no_retur']} berhasil disetujui, jurnal otomatis diposting" . ($is_refund ? " dan masuk antrian Collection." : ".");
            } else {
                $msg = "Retur {$retur['no_retur']} berhasil disetujui sebagai Retur Revisi tanpa posting jurnal saldo.";
            }
        }

        // Record Activity Log
        $this->M_ReturPenjualan->record_log(
            $retur['no_retur'],
            'retur',
            $log_action,
            $st,
            $new_status,
            $catatan,
            $user['nama']
        );

        $this->session->set_flashdata('success', $msg);
        redirect('retur_penjualan/retur/detail/' . $id_retur);
    }

    // ================================================================
    // SETTING APPROVAL DINAMIS RETUR PENJUALAN
    // ================================================================

    public function setting_approval()
    {
        if (!$this->_canManageApprovalSetting()) {
            $this->_denyAccess('Hanya Admin, Kadep Keuangan & Sales, atau Super Sales yang dapat mengubah Setting Approval.');
            return;
        }

        $data['page_title']       = 'KARISMA — Setting Approval Retur Penjualan';
        $data['role_definitions'] = $this->M_ReturPenjualan->get_approval_role_definitions();
        $data['settings_map']     = $this->M_ReturPenjualan->get_approval_settings_map(true);
        $data['active_users']     = $this->M_ReturPenjualan->get_active_users_for_approval();
        $data['user']             = $this->_getUser();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/sales/retur/setting_approval.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function setting_approval_save()
    {
        if ($this->input->method() !== 'post') {
            show_404();
            return;
        }
        if (!$this->_canManageApprovalSetting()) {
            $this->_denyAccess('Akses ditolak.');
            return;
        }

        $user     = $this->_getUser();
        $rolesRaw = $this->input->post('roles');
        if (!is_array($rolesRaw)) {
            $rolesRaw = [];
        }

        $ok = $this->M_ReturPenjualan->save_approval_settings($rolesRaw, $user['nama']);
        if ($ok) {
            $this->M_ReturPenjualan->record_log(
                'SETTING-APPROVAL',
                'setting',
                'UPDATE_APPROVAL_SETTING',
                '',
                'updated',
                'Pengaturan approver Retur Penjualan diperbarui oleh ' . $user['nama'],
                $user['nama']
            );
            $this->session->set_flashdata('success', 'Pengaturan approval Retur Penjualan berhasil disimpan dan langsung berlaku.');
        } else {
            $this->session->set_flashdata('error', 'Gagal menyimpan pengaturan approval Retur Penjualan.');
        }

        $redirectTo = trim((string)$this->input->post('redirect_to', true));
        if ($redirectTo !== '' && strpos($redirectTo, 'master/user-management') === 0) {
            redirect($redirectTo);
            return;
        }
        redirect('retur_penjualan/setting_approval');
    }
}


