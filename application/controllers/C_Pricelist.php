<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Controller C_Pricelist — Modul Pricelist Barang Terpadu
 *
 * Mengelola seluruh endpoint halaman, AJAX DataTables, Inline Quick-Edit,
 * Modal Edit Multi-Tier QTY, Kelola Header QTY Dinamis, Sinkronisasi Master Barang,
 * Import/Export Excel, Kalkulasi HPP Average LPB, Audit Trail, dan Konfigurasi View.
 */
class C_Pricelist extends CI_Controller
{
    /**
     * Konfigurasi view efektif untuk request saat ini.
     *
     * @var array
     */
    private $effectiveConfig = [];

    public function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->load->model('M_Pricelist');

        if (!$this->session->userdata('logged_in')) {
            if ($this->input->is_ajax_request()) {
                $this->json_response(['success' => false, 'message' => 'Sesi login berakhir. Silakan login kembali.'], 401);
                exit;
            }
            redirect('Auth');
        }

        $previewType = $this->input->get_post('preview_type');
        $previewValue = $this->input->get_post('preview_value');
        $this->effectiveConfig = $this->M_Pricelist->resolve_effective_view_config(null, $previewType, $previewValue);

        // Jika bukan strict admin dan allow_access == 0, tolak akses
        if (empty($this->effectiveConfig['is_strict_admin']) && empty($this->effectiveConfig['allow_access'])) {
            if ($this->input->is_ajax_request()) {
                $this->json_response(['success' => false, 'message' => 'Akses ditolak. Modul Pricelist dikunci untuk akun/role Anda.'], 403);
                exit;
            }
            $this->session->set_flashdata('error', 'Akses ditolak. Modul Pricelist saat ini belum diaktifkan untuk akun/role Anda.');
            redirect('dashboard');
        }
    }

    /**
     * Helper pengirim JSON response standar.
     *
     * @param array $payload
     * @param int $statusCode
     */
    private function json_response(array $payload, $statusCode = 200)
    {
        $this->output
            ->set_status_header($statusCode)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($payload, JSON_UNESCAPED_UNICODE));
    }

    /**
     * Memeriksa apakah aksi tertentu diizinkan pada konfigurasi efektif saat ini.
     *
     * @param string $actionKey
     * @return bool
     */
    private function require_action_permission($actionKey)
    {
        $allowed = $this->effectiveConfig['allowed_actions'] ?? [];
        if (!in_array($actionKey, $allowed, true)) {
            $this->json_response([
                'success' => false,
                'message' => 'Aksi "' . $actionKey . '" tidak diizinkan pada konfigurasi hak akses saat ini.',
            ], 403);
            return false;
        }
        return true;
    }

    /**
     * Halaman Utama Modul Pricelist Barang Terpadu (5 Tab).
     */
    public function index()
    {
        $data['page_title'] = 'ERP KARISMA - Modul Pricelist Barang Terpadu';
        $data['kpi'] = $this->M_Pricelist->get_summary_kpi();
        $data['filters'] = $this->M_Pricelist->get_filter_options();
        $data['view_config'] = $this->effectiveConfig;
        $data['headers_utama'] = $this->M_Pricelist->get_qty_headers('UTAMA', true);
        $data['headers_abc'] = $this->M_Pricelist->get_qty_headers('PRODUK_ABC', true);
        $data['all_headers_utama'] = $this->M_Pricelist->get_qty_headers('UTAMA', false);
        $data['all_headers_abc'] = $this->M_Pricelist->get_qty_headers('PRODUK_ABC', false);

        if (!empty($this->effectiveConfig['is_strict_admin'])) {
            $data['config_panel'] = $this->M_Pricelist->get_view_configs_and_targets();
        } else {
            $data['config_panel'] = ['configs' => [], 'roles' => [], 'users' => []];
        }

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/pricelist/index.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    /**
     * Endpoint JSON untuk memperbarui kartu KPI secara dinamis.
     */
    public function ajax_kpi()
    {
        $this->json_response([
            'success' => true,
            'kpi' => $this->M_Pricelist->get_summary_kpi(),
        ]);
    }

    /**
     * Endpoint DataTables server-side untuk Tab 1 (UTAMA), Tab 2 (MULSA), dan Tab 3 (PRODUK_ABC).
     * Menyaring tab dan kolom sensitif langsung di sisi backend.
     */
    public function ajax_data()
    {
        $sheetType = strtoupper(trim((string)($this->input->post('sheet_type') ?? $this->input->get('sheet_type') ?? 'UTAMA')));
        if (!in_array($sheetType, $this->effectiveConfig['allowed_tabs'] ?? [], true)) {
            return $this->json_response([
                'draw' => (int)($this->input->post('draw') ?? 1),
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => [],
                'error' => 'Tab tidak diizinkan untuk dilihat.',
            ]);
        }

        $searchArr = $this->input->post('search');
        $keyword = is_array($searchArr) && !empty($searchArr['value'])
            ? $searchArr['value']
            : ($this->input->post('keyword') ?? $this->input->get('keyword') ?? '');

        $filters = [
            'sheet_type' => $sheetType,
            'master_status' => $this->input->post('master_status') ?? $this->input->get('master_status') ?? 'PRICELIST_ONLY',
            'suplier' => $this->input->post('suplier') ?? $this->input->get('suplier') ?? '',
            'kategori' => $this->input->post('kategori') ?? $this->input->get('kategori') ?? '',
            'sub_group_periode' => $this->input->post('sub_group_periode') ?? $this->input->get('sub_group_periode') ?? '',
            'search' => trim((string)$keyword),
        ];

        $start = max(0, (int)($this->input->post('start') ?? 0));
        $length = (int)($this->input->post('length') ?? 25);
        if ($length <= 0 || $length > 250) {
            $length = 25;
        }

        $res = $this->M_Pricelist->get_sheet_items_datatable($filters, $this->effectiveConfig, $length, $start);

        $this->json_response([
            'draw' => (int)($this->input->post('draw') ?? 1),
            'recordsTotal' => $res['total_all'],
            'recordsFiltered' => $res['total_filtered'],
            'data' => $res['rows'],
        ]);
    }

    /**
     * Endpoint DataTables server-side untuk Tab 4 — Kalkulasi HPP Average LPB.
     */
    public function ajax_hpp_data()
    {
        if (!in_array('HPP_LPB', $this->effectiveConfig['allowed_tabs'] ?? [], true)) {
            return $this->json_response(['draw' => 1, 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => []]);
        }

        $searchArr = $this->input->post('search');
        $keyword = is_array($searchArr) && !empty($searchArr['value'])
            ? $searchArr['value']
            : ($this->input->post('keyword') ?? '');

        $start = max(0, (int)($this->input->post('start') ?? 0));
        $length = (int)($this->input->post('length') ?? 25);
        if ($length <= 0 || $length > 200) {
            $length = 25;
        }

        $res = $this->M_Pricelist->get_hpp_lpb_rows($keyword, $length, $start);
        $this->json_response([
            'draw' => (int)($this->input->post('draw') ?? 1),
            'recordsTotal' => $res['total'],
            'recordsFiltered' => $res['total'],
            'data' => $res['rows'],
        ]);
    }

    /**
     * Endpoint Inline Quick-Edit untuk sel tabel dan sel Tier QTY.
     */
    public function inline_edit()
    {
        if (!$this->require_action_permission('inline_edit')) {
            return;
        }
        $user = $this->session->userdata('username') ?: 'admin';
        $res = $this->M_Pricelist->inline_update_cell($this->input->post(), $user);
        $this->json_response($res, !empty($res['success']) ? 200 : 400);
    }

    /**
     * Endpoint simpan detail lengkap item Pricelist + Multi-Tier QTY dari Modal Edit / Tambah Item.
     */
    public function save_item()
    {
        $idItem = (int)$this->input->post('id_item');
        $reqAction = $idItem > 0 ? 'modal_edit' : 'add_item';
        if (!in_array($reqAction, $this->effectiveConfig['allowed_actions'] ?? [], true)
            && !in_array('modal_edit', $this->effectiveConfig['allowed_actions'] ?? [], true)) {
            $this->require_action_permission($reqAction);
            return;
        }

        $user = $this->session->userdata('username') ?: 'admin';
        $res = $this->M_Pricelist->save_item_modal($this->input->post(), $user);
        $this->json_response($res, !empty($res['success']) ? 200 : 400);
    }

    /**
     * Endpoint ambil daftar header Tier QTY per sheet_type.
     */
    public function ajax_qty_headers()
    {
        $sheetType = strtoupper(trim((string)($this->input->get('sheet_type') ?? 'UTAMA')));
        $onlyActive = (int)($this->input->get('only_active') ?? 0) === 1;
        $headers = $this->M_Pricelist->get_qty_headers($sheetType, $onlyActive);
        $this->json_response(['success' => true, 'data' => $headers]);
    }

    /**
     * Endpoint tambah/edit/toggle header Tier QTY dinamis (contoh: "25-30 Box").
     */
    public function save_qty_header()
    {
        if (!$this->require_action_permission('manage_tier_headers')) {
            return;
        }
        $user = $this->session->userdata('username') ?: 'admin';
        $res = $this->M_Pricelist->save_qty_header($this->input->post(), $user);
        $this->json_response($res, !empty($res['success']) ? 200 : 400);
    }

    /**
     * Endpoint sinkronisasi item Excel Non-Master ke Master Barang (tbpo_barang):
     * Tautkan ke barang existing atau Daftarkan sebagai barang baru.
     */
    public function sync_master()
    {
        if (!$this->require_action_permission('sync_master')) {
            return;
        }
        $user = $this->session->userdata('username') ?: 'admin';
        $res = $this->M_Pricelist->sync_non_master_item($this->input->post(), $user);
        $this->json_response($res, !empty($res['success']) ? 200 : 400);
    }

    /**
     * Endpoint Select2 AJAX pencarian Master Barang (tbpo_barang).
     */
    public function search_master_barang()
    {
        $term = (string)($this->input->get('q') ?? $this->input->get('term') ?? '');
        $rows = $this->M_Pricelist->search_master_barang($term);
        $results = [];
        foreach ($rows as $r) {
            $results[] = [
                'id' => $r['kode_barang'],
                'text' => $r['kode_barang'] . ' — ' . $r['nama_barang'] . ' (' . $r['satuan'] . ')',
            ];
        }
        $this->json_response(['results' => $results]);
    }

    /**
     * Endpoint Import / Sinkronisasi Ulang dari file Excel default atau file upload baru (.xlsx).
     */
    public function import_excel()
    {
        if (!$this->require_action_permission('import_excel')) {
            return;
        }

        $user = $this->session->userdata('username') ?: 'admin';
        $excelPath = FCPATH . 'db/Pricelist New sekali 1 ( Bram ).xlsx';

        if (!empty($_FILES['excel_file']['tmp_name']) && is_uploaded_file($_FILES['excel_file']['tmp_name'])) {
            $ext = strtolower(pathinfo($_FILES['excel_file']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['xlsx', 'xlsm'], true)) {
                return $this->json_response(['success' => false, 'message' => 'Format file harus .xlsx'], 400);
            }
            $uploadDir = FCPATH . 'uploads/pricelist/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }
            $targetPath = $uploadDir . 'pricelist_import_' . date('Ymd_His') . '.xlsx';
            if (move_uploaded_file($_FILES['excel_file']['tmp_name'], $targetPath)) {
                $excelPath = $targetPath;
            }
        }

        $res = $this->M_Pricelist->import_excel_file($excelPath, $user);
        $this->json_response($res, !empty($res['success']) ? 200 : 500);
    }

    /**
     * Endpoint Export Excel / CSV yang mematuhi tab, filter, dan penyaringan kolom server-side.
     */
    public function export_excel()
    {
        if (!in_array('export_excel', $this->effectiveConfig['allowed_actions'] ?? [], true)) {
            show_error('Aksi Export Excel tidak diizinkan untuk akun/role Anda.', 403, 'Akses Ditolak');
            return;
        }

        $sheetType = strtoupper(trim((string)($this->input->get('sheet_type') ?? 'UTAMA')));
        if (!in_array($sheetType, $this->effectiveConfig['allowed_tabs'] ?? [], true)) {
            show_error('Tab tidak diizinkan untuk diekspor.', 403, 'Akses Ditolak');
            return;
        }

        $filters = [
            'sheet_type' => $sheetType,
            'master_status' => $this->input->get('master_status') ?? 'PRICELIST_ONLY',
            'suplier' => $this->input->get('suplier') ?? '',
            'kategori' => $this->input->get('kategori') ?? '',
            'sub_group_periode' => $this->input->get('sub_group_periode') ?? '',
            'search' => trim((string)($this->input->get('keyword') ?? '')),
        ];

        $res = $this->M_Pricelist->get_sheet_items_datatable($filters, $this->effectiveConfig, 10000, 0);
        $rows = $res['rows'];
        $allowedCols = $this->effectiveConfig['allowed_columns'] ?? [];
        $activeHeaders = in_array('tier_qty', $allowedCols, true)
            ? $this->M_Pricelist->get_qty_headers($sheetType, true)
            : [];

        $filename = 'Pricelist_' . $sheetType . '_' . date('Ymd_His') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

        // Susun header CSV berdasarkan kolom yang diizinkan (Server-Side Security)
        $csvHeader = ['No'];
        if ($sheetType === 'MULSA') {
            $csvHeader[] = 'Periode';
        }
        if (in_array('kode_barang', $allowedCols, true)) $csvHeader[] = 'Kode Barang';
        if (in_array('deskripsi', $allowedCols, true)) $csvHeader[] = 'Deskripsi';
        if (in_array('kategori', $allowedCols, true)) $csvHeader[] = 'Kategori';
        if (in_array('suplier', $allowedCols, true)) $csvHeader[] = 'Suplier';
        if (in_array('hpp_lpb', $allowedCols, true)) {
            $csvHeader[] = 'HPP Avg LPB (DPP)';
            $csvHeader[] = 'Margin vs HPP (%)';
        }
        if (in_array('harga_r1', $allowedCols, true)) {
            $csvHeader[] = 'Harga R1 / Partai';
            $csvHeader[] = 'Satuan Basis';
            if ($sheetType === 'MULSA') $csvHeader[] = 'Estimasi / Roll';
        }
        if (in_array('harga_r2', $allowedCols, true) && $sheetType === 'UTAMA') $csvHeader[] = 'Harga Ecer / Kios / R2';
        if (in_array('harga_program', $allowedCols, true)) $csvHeader[] = 'Harga Program / Promo';
        foreach ($activeHeaders as $hdr) {
            $csvHeader[] = 'QTY: ' . $hdr['header_label'];
        }
        if (in_array('keterangan', $allowedCols, true)) $csvHeader[] = 'Keterangan';
        if (in_array('tgl_info', $allowedCols, true)) $csvHeader[] = 'Tgl Info';
        if (in_array('asal_info', $allowedCols, true)) $csvHeader[] = 'Asal Info Perubahan';

        fputcsv($out, $csvHeader);

        $no = 1;
        foreach ($rows as $r) {
            $line = [$no++];
            if ($sheetType === 'MULSA') {
                $line[] = $r['sub_group_periode'];
            }
            if (in_array('kode_barang', $allowedCols, true)) $line[] = $r['kode_barang'] ?: 'NON-MASTER';
            if (in_array('deskripsi', $allowedCols, true)) $line[] = $r['deskripsi'];
            if (in_array('kategori', $allowedCols, true)) $line[] = $r['kategori'];
            if (in_array('suplier', $allowedCols, true)) $line[] = $r['suplier'];
            if (in_array('hpp_lpb', $allowedCols, true)) {
                $line[] = $r['hpp_avg_dpp'];
                $line[] = $r['margin_vs_hpp_pct'] !== null ? ($r['margin_vs_hpp_pct'] . '%') : '-';
            }
            if (in_array('harga_r1', $allowedCols, true)) {
                $line[] = $r['harga_r1_raw'] ?: $r['harga_r1_nominal'];
                $line[] = $r['satuan_basis'];
                if ($sheetType === 'MULSA') {
                    $line[] = $r['estimasi_harga_roll'] > 0 ? $r['estimasi_harga_roll'] : $r['harga_r1_nominal'];
                }
            }
            if (in_array('harga_r2', $allowedCols, true) && $sheetType === 'UTAMA') {
                $line[] = $r['harga_r2_raw'] ?: $r['harga_r2_nominal'];
            }
            if (in_array('harga_program', $allowedCols, true)) {
                $line[] = $r['harga_program_raw'] ?: ($r['harga_program_nominal'] ?: $r['catatan_promo']);
            }
            foreach ($activeHeaders as $hdr) {
                $hid = (int)$hdr['id_header'];
                $tCell = $r['tiers'][$hid] ?? null;
                $line[] = $tCell ? ($tCell['raw_value'] ?: $tCell['harga_nominal']) : '';
            }
            if (in_array('keterangan', $allowedCols, true)) $line[] = $r['keterangan'] ?: $r['catatan_promo'];
            if (in_array('tgl_info', $allowedCols, true)) $line[] = $r['tgl_info_text'] ?: $r['tgl_info_date'];
            if (in_array('asal_info', $allowedCols, true)) $line[] = $r['asal_info'];

            fputcsv($out, $line);
        }

        fclose($out);
    }

    /**
     * Endpoint Rekalkulasi HPP Average LPB.
     */
    public function recalculate_all()
    {
        if (!$this->require_action_permission('recalculate_hpp')) {
            return;
        }
        $user = $this->session->userdata('username') ?: 'admin';
        $res = $this->M_Pricelist->recalculate_all_items($user);
        $this->json_response($res);
    }

    /**
     * Endpoint ambil histori perubahan harga per item / kode_barang.
     */
    public function history()
    {
        if (!$this->require_action_permission('view_history')) {
            return;
        }
        $idItem = (int)$this->input->get('id_item');
        $kodeBarang = trim((string)$this->input->get('kode_barang'));
        $rows = $this->M_Pricelist->get_item_history($idItem, $kodeBarang);
        $this->json_response(['success' => true, 'data' => $rows]);
    }

    /**
     * Endpoint simpan konfigurasi View & Hak Akses Dinamis (Khusus Strict Admin).
     */
    public function save_view_config()
    {
        if (!$this->M_Pricelist->is_strict_admin()) {
            return $this->json_response(['success' => false, 'message' => 'Hanya Administrator sejati yang dapat mengubah konfigurasi akses.'], 403);
        }
        $user = $this->session->userdata('username') ?: 'admin';
        $res = $this->M_Pricelist->save_view_config($this->input->post(), $user);
        $this->json_response($res, !empty($res['success']) ? 200 : 400);
    }

    /**
     * Endpoint hapus konfigurasi View & Hak Akses spesifik (Khusus Strict Admin).
     */
    public function delete_view_config()
    {
        if (!$this->M_Pricelist->is_strict_admin()) {
            return $this->json_response(['success' => false, 'message' => 'Hanya Administrator sejati yang dapat menghapus konfigurasi akses.'], 403);
        }
        $idConfig = (int)$this->input->post('id_config');
        $res = $this->M_Pricelist->delete_view_config($idConfig);
        $this->json_response($res, !empty($res['success']) ? 200 : 400);
    }
}
