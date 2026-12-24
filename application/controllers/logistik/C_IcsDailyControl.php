<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Controller C_IcsDailyControl
 * Menangani modul Inventory Control System (ICS) Daily Control pada route `ics/dailycontrol`.
 * Akses diperuntukkan bagi user role Admin dan Logistik.
 */
class C_IcsDailyControl extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');

        $this->load->model('M_IcsDailyControl');

        $method = (string) $this->router->fetch_method();
        $isAjax = strpos($method, 'ajax_') === 0;
        $this->require_access($isAjax);
    }

    /**
     * Halaman utama ICS Daily Control.
     */
    public function index()
    {
        $this->M_IcsDailyControl->ensure_schema();

        $gudangList = $this->M_IcsDailyControl->get_gudang_list();
        $activeMode = $this->M_IcsDailyControl->get_active_compare_mode();

        $data = [
            'page_title' => 'KARISMA - ICS Daily Control',
            'gudang_list' => $gudangList,
            'default_tanggal' => date('Y-m-d'),
            'default_gudang_id' => 0,
            'default_compare_mode' => $activeMode,
            'can_approve' => $this->is_supervisor_or_admin(),
            'current_actor' => $this->get_actor_name(),
        ];

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/ics/daily_control.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    /**
     * Memuat (atau membuat) sesi harian per tanggal + gudang + mode compare beserta item dan ringkasan KPI.
     */
    public function ajax_load_session()
    {
        $tanggal = $this->input->get_post('tanggal', true) ?: date('Y-m-d');
        $gudangRaw = $this->input->get_post('gudang_id', true);
        $gudang_id = ($gudangRaw === null || $gudangRaw === '') ? 0 : (int) $gudangRaw;
        $compareModeRaw = $this->input->get_post('compare_mode', true);
        $compareMode = ($compareModeRaw !== null && $compareModeRaw !== '')
            ? $this->M_IcsDailyControl->normalize_compare_mode($compareModeRaw)
            : $this->M_IcsDailyControl->get_active_compare_mode();

        $actor = $this->get_actor_name();
        $session = $this->M_IcsDailyControl->get_or_create_session($tanggal, $gudang_id, $actor, $compareMode);
        if (!$session || (int) $session['id'] <= 0) {
            $this->json_response([
                'status' => false,
                'message' => 'Sesi ICS tidak valid atau gagal dibuat. Periksa struktur ID tabel ICS (PRIMARY KEY dan AUTO_INCREMENT).',
            ]);
            return;
        }

        // Jika auto_sync aktif dan sesi masih OPEN, tarik otomatis transaksi ERP sesuai mode compare
        $autoSync = $this->input->get_post('auto_sync', true);
        $syncInfo = null;
        if ($autoSync === '1' && $session && $session['status'] === 'OPEN') {
            $syncInfo = $this->M_IcsDailyControl->sync_system_transactions(
                $session['id'],
                $session['tanggal'],
                $session['gudang_id'],
                $actor
            );
        } elseif ($session && $session['status'] === 'OPEN' && $this->M_IcsDailyControl->session_needs_kategori_sync($session['id'])) {
            // Sinkronkan ulang ringkasan stok bila ada kategori_logistik yang belum terisi pada sesi OPEN
            $this->M_IcsDailyControl->rebuild_stock_summary($session['id']);
        }

        $filters = [
            'scope' => $this->input->get_post('scope', true) ?: 'ALL',
            'status' => $this->input->get_post('status', true) ?: 'ALL',
            'kategori_logistik' => $this->input->get_post('kategori_logistik', true) ?: 'ALL',
            'search' => $this->input->get_post('search', true) ?: '',
        ];

        $items = $this->M_IcsDailyControl->get_stock_items($session['id'], $filters);
        $summary = $this->M_IcsDailyControl->get_session_summary($session['id'], $filters['kategori_logistik']);

        $this->json_response([
            'status' => true,
            'session' => $session,
            'active_compare_mode' => $compareMode,
            'summary' => $summary,
            'items' => $items,
            'sync_info' => $syncInfo,
            'can_approve' => $this->is_supervisor_or_admin(),
        ]);
    }

    /**
     * Mengubah mode compare aktif (switch antara mode H-1 jam 08:00-16:00 dan mode Hari Ini dengan jam setting).
     */
    public function ajax_switch_mode()
    {
        $compareMode = (string) $this->input->post('compare_mode', true);
        $res = $this->M_IcsDailyControl->set_active_compare_mode($compareMode, $this->get_actor_name());
        $this->json_response($res);
    }

    /**
     * Menarik ulang transaksi harian dari ERP (LPB, DO, Retur, Mutasi) ke dalam sesi aktif.
     */
    public function ajax_sync_transactions()
    {
        $session_id = (int) $this->input->post('session_id', true);
        $session = $this->M_IcsDailyControl->get_session_by_id($session_id);
        if (!$session) {
            $this->json_response(['status' => false, 'message' => 'Sesi harian tidak ditemukan.']);
            return;
        }

        if ($session['status'] === 'CLOSED') {
            $this->json_response(['status' => false, 'message' => 'Sesi sudah CLOSED, tidak bisa sinkronisasi ulang.']);
            return;
        }

        $res = $this->M_IcsDailyControl->sync_system_transactions(
            $session['id'],
            $session['tanggal'],
            $session['gudang_id'],
            $this->get_actor_name()
        );

        $this->json_response([
            'status' => true,
            'message' => "Sinkronisasi selesai: {$res['inserted']} transaksi baru ditambahkan ({$res['skipped']} sudah ada).",
            'inserted' => $res['inserted'],
            'skipped' => $res['skipped'],
        ]);
    }

    /**
     * Menyimpan hasil pengecekan fisik (qty fisik + catatan) untuk satu item.
     */
    public function ajax_save_check()
    {
        $item_id = (int) $this->input->post('item_id', true);
        $qty_raw = $this->input->post('qty_fisik', true);
        $catatan = (string) $this->input->post('catatan', true);

        if ($item_id <= 0 || $qty_raw === null || $qty_raw === '' || !is_numeric($qty_raw)) {
            $this->json_response(['status' => false, 'message' => 'Qty fisik wajib diisi dengan angka yang valid.']);
            return;
        }

        $res = $this->M_IcsDailyControl->save_physical_check(
            $item_id,
            (float) $qty_raw,
            $catatan,
            $this->get_actor_name()
        );

        $this->json_response($res);
    }

    /**
     * Aksi cepat 1-klik menandai item stock KLOP (Stock Fisik = Target Fisik).
     */
    public function ajax_quick_klop()
    {
        $stock_id = (int) $this->input->post('item_id', true);
        $catatan = (string) ($this->input->post('catatan', true) ?: 'Stock fisik gudang klop dengan Stock Qty + Qty Transaksi');

        $stock = $this->db->get_where('tb_ics_daily_stock', ['id' => $stock_id])->row_array();
        if (!$stock) {
            $this->json_response(['status' => false, 'message' => 'Data barang tidak ditemukan.']);
            return;
        }

        $res = $this->M_IcsDailyControl->save_physical_check(
            $stock_id,
            (float) $stock['qty_stock'],
            $catatan,
            $this->get_actor_name()
        );

        $this->json_response($res);
    }

    /**
     * Mengubah pengaturan rentang jam transaksi (jam mulai & jam selesai) pada sesi aktif.
     */
    public function ajax_update_time_window()
    {
        $session_id = (int) $this->input->post('session_id', true);
        $jam_mulai = (string) $this->input->post('jam_mulai', true);
        $jam_selesai = (string) $this->input->post('jam_selesai', true);

        $res = $this->M_IcsDailyControl->update_session_time_window(
            $session_id,
            $jam_mulai,
            $jam_selesai,
            $this->get_actor_name()
        );
        $this->json_response($res);
    }

    /**
     * Mengambil detail transaksi (No. Referensi, Jenis, Sumber, Waktu, Qty) untuk modal detail.
     */
    public function ajax_detail_transactions()
    {
        $session_id = (int) $this->input->get('session_id', true);
        $stock_id = (int) $this->input->get('stock_id', true);

        $data = $this->M_IcsDailyControl->get_stock_detail_transactions($session_id, $stock_id);
        if (!$data) {
            $this->json_response(['status' => false, 'message' => 'Detail transaksi tidak ditemukan.']);
            return;
        }

        $this->json_response([
            'status' => true,
            'session' => $data['session'],
            'stock' => $data['stock'],
            'transactions' => $data['transactions'],
        ]);
    }

    /**
     * Menambahkan transaksi manual di luar sistem ERP ke sesi aktif.
     */
    public function ajax_add_manual()
    {
        $session_id = (int) $this->input->post('session_id', true);
        $payload = [
            'jenis_transaksi' => $this->input->post('jenis_transaksi', true),
            'no_referensi' => $this->input->post('no_referensi', true),
            'jam_transaksi' => $this->input->post('jam_transaksi', true),
            'kd_barang' => $this->input->post('kd_barang', true),
            'nama_barang' => $this->input->post('nama_barang', true),
            'satuan' => $this->input->post('satuan', true),
            'no_lot' => $this->input->post('no_lot', true),
            'expired_date' => $this->input->post('expired_date', true),
            'qty_sistem' => $this->input->post('qty_sistem', true),
            'catatan' => $this->input->post('catatan', true),
        ];

        $res = $this->M_IcsDailyControl->add_manual_item($session_id, $payload, $this->get_actor_name());
        $this->json_response($res);
    }

    /**
     * Menghapus item input manual dari sesi aktif.
     */
    public function ajax_delete_manual()
    {
        $item_id = (int) $this->input->post('item_id', true);
        $res = $this->M_IcsDailyControl->delete_manual_item($item_id, $this->get_actor_name());
        $this->json_response($res);
    }

    /**
     * Approval supervisor/admin untuk item yang berstatus SELISIH.
     */
    public function ajax_approve_selisih()
    {
        if (!$this->is_supervisor_or_admin()) {
            $this->json_response(['status' => false, 'message' => 'Hanya Supervisor/Admin yang dapat menyetujui selisih.']);
            return;
        }

        $item_id = (int) $this->input->post('item_id', true);
        $supervisor_note = (string) $this->input->post('supervisor_note', true);

        $res = $this->M_IcsDailyControl->approve_discrepancy($item_id, $supervisor_note, $this->get_actor_name());
        $this->json_response($res);
    }

    /**
     * Melakukan closing sesi harian setelah semua item dicek dan selisih disetujui.
     */
    public function ajax_close_session()
    {
        $session_id = (int) $this->input->post('session_id', true);
        $catatan_closing = (string) $this->input->post('catatan_closing', true);

        $res = $this->M_IcsDailyControl->close_session($session_id, $catatan_closing, $this->get_actor_name());
        $this->json_response($res);
    }

    /**
     * Membuka kembali sesi yang sudah CLOSED (khusus Supervisor/Admin).
     */
    public function ajax_reopen_session()
    {
        if (!$this->is_supervisor_or_admin()) {
            $this->json_response(['status' => false, 'message' => 'Hanya Supervisor/Admin yang dapat membuka kembali sesi.']);
            return;
        }

        $session_id = (int) $this->input->post('session_id', true);
        $res = $this->M_IcsDailyControl->reopen_session($session_id, $this->get_actor_name());
        $this->json_response($res);
    }

    /**
     * Membuat transaksi ERP nyata (Barang Masuk/LPB, Penjualan/DO, Mutasi, Retur Jual/Beli)
     * untuk testing fungsional ICS, sekaligus opsional langsung sync ke sesi aktif.
     */
    public function ajax_create_erp_transaction()
    {
        $session_id = (int) $this->input->post('session_id', true);
        $autoSync = $this->input->post('auto_sync', true);
        $type = $this->input->post('trx_type', true);

        $payload = [
            'tanggal' => $this->input->post('tanggal', true),
            'jam_transaksi' => $this->input->post('jam_transaksi', true),
            'gudang_id' => $this->input->post('gudang_id', true),
            'gudang_tujuan' => $this->input->post('gudang_tujuan', true),
            'no_referensi' => $this->input->post('no_referensi', true),
            'kd_barang' => $this->input->post('kd_barang', true),
            'nama_barang' => $this->input->post('nama_barang', true),
            'satuan' => $this->input->post('satuan', true),
            'no_lot' => $this->input->post('no_lot', true),
            'expired_date' => $this->input->post('expired_date', true),
            'qty' => $this->input->post('qty', true),
            'keterangan' => $this->input->post('keterangan', true),
        ];

        $actor = $this->get_actor_name();
        $res = $this->M_IcsDailyControl->create_erp_test_transaction($type, $payload, $actor);

        if (!empty($res['status']) && $autoSync === '1' && $session_id > 0) {
            $session = $this->M_IcsDailyControl->get_session_by_id($session_id);
            if ($session && $session['status'] === 'OPEN') {
                $syncRes = $this->M_IcsDailyControl->sync_system_transactions(
                    $session['id'],
                    $session['tanggal'],
                    $session['gudang_id'],
                    $actor
                );
                $res['sync_inserted'] = $syncRes['inserted'];
                $res['message'] .= " ({$syncRes['inserted']} item langsung ditarik ke ICS).";
            }
        }

        $this->json_response($res);
    }

    /**
     * Membuat 5 transaksi sample ERP sekaligus sesuai mode compare aktif (H-1 atau Hari Ini)
     * dan langsung menariknya ke sesi ICS aktif.
     */
    public function ajax_seed_erp_sample()
    {
        $session_id = (int) $this->input->post('session_id', true);
        $tanggal = $this->input->post('tanggal', true) ?: date('Y-m-d');
        $gudang_id = (int) ($this->input->post('gudang_id', true) ?: 0);
        $compareModeRaw = $this->input->post('compare_mode', true);

        $session = $session_id > 0 ? $this->M_IcsDailyControl->get_session_by_id($session_id) : null;
        $compareMode = $session
            ? $this->M_IcsDailyControl->normalize_compare_mode($session['compare_mode'] ?? null)
            : ($compareModeRaw !== null && $compareModeRaw !== ''
                ? $this->M_IcsDailyControl->normalize_compare_mode($compareModeRaw)
                : $this->M_IcsDailyControl->get_active_compare_mode());
        $jamMulai = $session['jam_mulai'] ?? '08:00:00';
        $jamSelesai = $session['jam_selesai'] ?? '16:00:00';

        $actor = $this->get_actor_name();
        $res = $this->M_IcsDailyControl->seed_sample_erp_transactions(
            $tanggal,
            $gudang_id,
            $actor,
            $compareMode,
            $jamMulai,
            $jamSelesai
        );

        if (!empty($res['status']) && $session && $session['status'] === 'OPEN') {
            $syncRes = $this->M_IcsDailyControl->sync_system_transactions(
                $session['id'],
                $session['tanggal'],
                $session['gudang_id'],
                $actor
            );
            $res['sync_inserted'] = $syncRes['inserted'];
            $res['message'] .= " {$syncRes['inserted']} item langsung ditarik ke tabel ICS.";
        }

        $this->json_response($res);
    }

    /**
     * Menghapus seluruh data sample ERP (prefiks TEST-%) beserta item sample pada sesi OPEN.
     */
    public function ajax_clear_erp_sample()
    {
        $res = $this->M_IcsDailyControl->clear_sample_erp_transactions($this->get_actor_name());
        $this->json_response($res);
    }

    /**
     * Mengambil log audit sesi atau item tertentu.
     */
    public function ajax_logs()
    {
        $session_id = (int) $this->input->get('session_id', true);
        $item_id = $this->input->get('item_id', true);
        $item_id = ($item_id !== null && $item_id !== '') ? (int) $item_id : null;

        $logs = $this->M_IcsDailyControl->get_logs($session_id, $item_id);
        $this->json_response(['status' => true, 'logs' => $logs]);
    }

    /**
     * Mengambil daftar riwayat sesi kontrol harian.
     */
    public function ajax_history()
    {
        $gudang_id = $this->input->get('gudang_id', true);
        $gudang_id = ($gudang_id !== null && $gudang_id !== '' && (int) $gudang_id > 0) ? (int) $gudang_id : null;

        $sessions = $this->M_IcsDailyControl->get_history_sessions($gudang_id, 40);
        $this->json_response(['status' => true, 'sessions' => $sessions]);
    }

    /**
     * Pencarian master barang untuk modal input manual.
     */
    public function ajax_search_barang()
    {
        $q = (string) ($this->input->get('q', true) ?: '');
        $items = $this->M_IcsDailyControl->search_master_barang($q, 20);
        $this->json_response(['status' => true, 'items' => $items]);
    }

    /**
     * Memvalidasi autentikasi dan otorisasi akses (Admin & Logistik).
     */
    private function require_access($isJson = false)
    {
        if (!$this->session->userdata('logged_in')) {
            if ($isJson) {
                $this->json_response(['status' => false, 'message' => 'Sesi login tidak ditemukan.']);
                exit;
            }
            redirect('Auth');
            exit;
        }

        if ($this->has_ics_daily_access()) {
            return;
        }

        if ($isJson) {
            $this->json_response(['status' => false, 'message' => 'Anda tidak memiliki akses ke modul ICS Daily Control.']);
            exit;
        }

        show_error('Anda tidak memiliki akses ke modul ICS Daily Control (khusus Admin & Logistik).', 403, 'Akses Ditolak');
    }

    /**
     * Mengecek apakah user termasuk role Admin atau Logistik/ICS/Gudang.
     */
    private function has_ics_daily_access()
    {
        $username = strtolower(trim((string) $this->session->userdata('username')));
        $departemen = strtoupper(trim((string) ($this->session->userdata('departemen') ?: $this->session->userdata('departement'))));
        $jobdesk = strtoupper(trim((string) $this->session->userdata('jobdesk')));

        if ($username === 'admin' || (bool) $this->session->userdata('is_admin_dashboard')) {
            return true;
        }

        $allowedDepartemen = ['LOGISTIK', 'WAREHOUSE', 'IT', 'ADMIN'];
        foreach ($allowedDepartemen as $allowed) {
            if ($departemen === $allowed || strpos($departemen, $allowed) !== false) {
                return true;
            }
        }

        $allowedJobdesk = [
            'ADMIN',
            'LOGISTIK',
            'MT KADEP LOGISTIK',
            'MT ADMIN LOGISTIK',
            'MT MANAGER DISTRIBUSI',
            'ADMIN DISTRIBUSI & MANAGER WAREHOUSE',
            'MT MANAGER WAREHOUSE',
            'ADMINICS',
            'ADMIN GUDANG',
            'ADMINLPB',
            'ADMINLOGLPB',
            'ADMLPB2',
            'ADMIN LPB & GUDANG BENIH',
            'ADMLOG',
            'CHECKER',
            'IT',
            'ADMINIT',
            'ADMIN IT',
            'PROGRAMMER',
            'DEVELOPMENT',
        ];

        return in_array($jobdesk, $allowedJobdesk, true)
            || strpos($jobdesk, 'LOGISTIK') !== false
            || strpos($jobdesk, 'ICS') !== false
            || strpos($jobdesk, 'GUDANG') !== false;
    }

    /**
     * Mengecek apakah user memiliki kewenangan Supervisor/Admin untuk approval selisih dan reopen sesi.
     */
    private function is_supervisor_or_admin()
    {
        $username = strtolower(trim((string) $this->session->userdata('username')));
        $jobdesk = strtoupper(trim((string) $this->session->userdata('jobdesk')));
        $lv = (int) ($this->session->userdata('lv') ?? 0);

        if ($username === 'admin' || (bool) $this->session->userdata('is_admin_dashboard') || $lv >= 2) {
            return true;
        }

        $supervisorKeywords = ['SUPERVISOR', 'MANAGER', 'KADEP', 'DIREKTUR', 'IT', 'ADMIN'];
        foreach ($supervisorKeywords as $kw) {
            if (strpos($jobdesk, $kw) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Mengambil identitas nama/username aktor yang sedang login.
     */
    private function get_actor_name()
    {
        $nama = trim((string) $this->session->userdata('nama'));
        $username = trim((string) $this->session->userdata('username'));
        if ($nama !== '' && $username !== '') {
            return "{$nama} ({$username})";
        }
        return $nama ?: ($username ?: 'system');
    }

    /**
     * Mengirim respons JSON standar.
     */
    private function json_response(array $payload)
    {
        $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($payload));
    }
}
