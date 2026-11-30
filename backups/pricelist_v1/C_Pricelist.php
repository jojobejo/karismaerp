<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Controller C_Pricelist
 *
 * Modul Manajemen, Kalkulasi, & Rekonsiliasi Pricelist Barang ERP.
 * Terintegrasi dengan Master Barang (tbpo_barang), HPP Average LPB,
 * serta file Excel Pricelist. Akses dibatasi khusus untuk Super Admin.
 */
class C_Pricelist extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->load->model('M_Pricelist');

        if (!$this->session->userdata('logged_in')) {
            if ($this->input->is_ajax_request()) {
                $this->output
                    ->set_status_header(401)
                    ->set_content_type('application/json')
                    ->set_output(json_encode(['success' => false, 'message' => 'Sesi login berakhir. Silakan login kembali.']));
                exit;
            }
            redirect('Auth');
        }

        if (!$this->is_super_admin()) {
            if ($this->input->is_ajax_request()) {
                $this->output
                    ->set_status_header(403)
                    ->set_content_type('application/json')
                    ->set_output(json_encode(['success' => false, 'message' => 'Akses ditolak. Modul Pricelist saat ini khusus untuk Super Admin.']));
                exit;
            }
            $this->session->set_flashdata('error', 'Akses ditolak. Modul Pricelist saat ini hanya dapat dilihat oleh Super Admin.');
            redirect('dashboard');
        }
    }

    /**
     * Memeriksa apakah user yang sedang login adalah Super Admin.
     *
     * @return bool
     */
    private function is_super_admin()
    {
        $username = strtolower(trim((string)$this->session->userdata('username')));
        $lv = (int)$this->session->userdata('lv');
        $isAdminDash = (bool)$this->session->userdata('is_admin_dashboard');

        return ($username === 'admin' || $lv >= 99 || $isAdminDash);
    }

    /**
     * Helper respon JSON standar.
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
     * Halaman Utama Modul Pricelist Multi-View Interaktif.
     */
    public function index()
    {
        $data['page_title'] = 'ERP KARISMA - Pricelist Barang (Super Admin)';
        $data['kpi'] = $this->M_Pricelist->get_summary_kpi();
        $data['filters'] = $this->M_Pricelist->get_filter_options();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/pricelist/index.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    /**
     * Endpoint JSON KPI terbaru (untuk refresh dinamis setelah edit/mapping).
     */
    public function ajax_kpi()
    {
        $this->json_response([
            'success' => true,
            'kpi' => $this->M_Pricelist->get_summary_kpi(),
        ]);
    }

    /**
     * Endpoint JSON DataTables server-side untuk Workspace Pricelist & Katalog Sales.
     */
    public function ajax_data()
    {
        $searchArr = $this->input->post('search');
        $searchPost = is_array($searchArr) ? ($searchArr['value'] ?? '') : ($this->input->post('keyword') ?? $this->input->get('keyword') ?? '');

        $filters = [
            'search' => trim((string)$searchPost),
            'kd_suplier' => $this->input->post('kd_suplier') ?? $this->input->get('kd_suplier') ?? '',
            'kelompok_barang' => $this->input->post('kelompok_barang') ?? $this->input->get('kelompok_barang') ?? '',
            'kategori_barang' => $this->input->post('kategori_barang') ?? $this->input->get('kategori_barang') ?? '',
            'kategori_margin' => $this->input->post('kategori_margin') ?? $this->input->get('kategori_margin') ?? '',
            'price_status' => $this->input->post('price_status') ?? $this->input->get('price_status') ?? '',
        ];

        $start = max(0, (int)($this->input->post('start') ?? 0));
        $length = (int)($this->input->post('length') ?? 25);
        if ($length <= 0 || $length > 250) {
            $length = 25;
        }

        $orderArr = $this->input->post('order');
        $orderColIdx = is_array($orderArr) && isset($orderArr[0]['column']) ? (int)$orderArr[0]['column'] : 1;
        $orderDir = is_array($orderArr) && isset($orderArr[0]['dir']) ? (string)$orderArr[0]['dir'] : 'asc';

        $result = $this->M_Pricelist->get_pricelist_rows($filters, $length, $start, $orderColIdx, $orderDir);

        $this->json_response([
            'draw' => (int)($this->input->post('draw') ?? 1),
            'recordsTotal' => $result['total_all'],
            'recordsFiltered' => $result['total_filtered'],
            'data' => $result['rows'],
        ]);
    }

    /**
     * Endpoint JSON Direktori Kartu Supplier (adaptasi sheet 'menu' Excel).
     */
    public function ajax_supplier_directory()
    {
        $search = (string)($this->input->get('search') ?? $this->input->post('search') ?? '');
        $kelompok = (string)($this->input->get('kelompok_barang') ?? $this->input->post('kelompok_barang') ?? '');
        $priceFilter = (string)($this->input->get('price_filter') ?? $this->input->post('price_filter') ?? '');

        $rows = $this->M_Pricelist->get_supplier_directory($search, $kelompok, $priceFilter);
        $this->json_response([
            'success' => true,
            'data' => $rows,
        ]);
    }

    /**
     * Menyimpan perubahan harga, HPP, dan potongan program dari Live Calculator Modal.
     */
    public function save_item()
    {
        $kdBarang = trim((string)$this->input->post('kd_barang'));
        if ($kdBarang === '') {
            return $this->json_response(['success' => false, 'message' => 'Kode barang tidak valid.'], 400);
        }

        $payload = [
            'bahan_aktif' => $this->input->post('bahan_aktif'),
            'volume_per_box' => $this->input->post('volume_per_box'),
            'ukuran_kemasan' => $this->input->post('ukuran_kemasan'),
            'hpp_lama' => $this->input->post('hpp_lama'),
            'hpp_baru' => $this->input->post('hpp_baru'),
            'hpp_prog' => $this->input->post('hpp_prog'),
            'harga_partai' => $this->input->post('harga_partai'),
            'harga_r1' => $this->input->post('harga_r1'),
            'harga_r2' => $this->input->post('harga_r2'),
            'sales_value_pct' => $this->input->post('sales_value_pct'),
            'sales_value_rp' => $this->input->post('sales_value_rp'),
            'prog1_pct' => $this->input->post('prog1_pct'),
            'prog1_rp' => $this->input->post('prog1_rp'),
            'prog2_rp' => $this->input->post('prog2_rp'),
            'tgl_berlaku_text' => $this->input->post('tgl_berlaku_text'),
            'keterangan' => $this->input->post('keterangan'),
        ];

        $user = $this->session->userdata('username') ?: 'admin';
        $reason = trim((string)$this->input->post('alasan_perubahan')) ?: ('Update Pricelist Manual oleh ' . $user);

        $res = $this->M_Pricelist->save_pricelist_item($kdBarang, $payload, $user, $reason);
        $this->json_response($res, !empty($res['success']) ? 200 : 400);
    }

    /**
     * Merekalkulasi seluruh HPP Average dari LPB & PO untuk disinkronkan ke Pricelist.
     */
    public function recalculate_all()
    {
        $user = $this->session->userdata('username') ?: 'admin';
        $res = $this->M_Pricelist->recalculate_all_items($user);
        $this->json_response($res);
    }

    /**
     * Mengambil histori audit perubahan harga per kode barang.
     */
    public function history()
    {
        $kdBarang = trim((string)$this->input->get('kd_barang'));
        if ($kdBarang === '') {
            return $this->json_response(['success' => false, 'data' => []]);
        }

        $history = $this->db->where('kd_barang', $kdBarang)
            ->order_by('changed_at', 'DESC')
            ->limit(40)
            ->get('tb_pricelist_barang_history')
            ->result_array();

        $this->json_response(['success' => true, 'data' => $history]);
    }

    /**
     * Endpoint DataTables server-side untuk Tab Rekonsiliasi & Mapping Excel.
     */
    public function ajax_staging_data()
    {
        $searchArr = $this->input->post('search');
        $searchVal = is_array($searchArr) ? ($searchArr['value'] ?? '') : ($this->input->post('keyword') ?? '');

        $filters = [
            'sheet_name' => $this->input->post('sheet_name') ?? '',
            'match_status' => $this->input->post('match_status') ?? '',
            'search' => trim((string)$searchVal),
        ];

        $start = max(0, (int)($this->input->post('start') ?? 0));
        $length = (int)($this->input->post('length') ?? 25);
        if ($length <= 0 || $length > 100) {
            $length = 25;
        }

        $result = $this->M_Pricelist->get_staging_rows($filters, $length, $start);

        $this->json_response([
            'draw' => (int)($this->input->post('draw') ?? 1),
            'recordsTotal' => $result['total_all'],
            'recordsFiltered' => $result['total_filtered'],
            'data' => $result['rows'],
        ]);
    }

    /**
     * Pencarian Master Barang ERP (tbpo_barang) untuk dropdown Select2 pada Tab Rekonsiliasi.
     */
    public function search_master_barang()
    {
        $term = (string)($this->input->get('q') ?? $this->input->get('term') ?? '');
        $kdSuplier = (string)($this->input->get('kd_suplier') ?? '');
        $rows = $this->M_Pricelist->search_master_barang($term, $kdSuplier);

        $results = [];
        foreach ($rows as $r) {
            $packText = '';
            if ((float)$r['isi'] > 0 || (float)$r['kemasan'] > 0) {
                $isiStr = rtrim(rtrim((string)$r['isi'], '0'), '.');
                $kemStr = rtrim(rtrim((string)$r['kemasan'], '0'), '.');
                $packText = ' [' . ($isiStr ?: '1') . ' x ' . ($kemStr ?: '-') . ' ' . $r['satuan'] . ']';
            }
            $results[] = [
                'id' => $r['kode_barang'],
                'text' => $r['kode_barang'] . ' — ' . $r['nama_barang'] . $packText . ($r['nama_suplier'] ? ' (' . $r['nama_suplier'] . ')' : ''),
            ];
        }

        $this->json_response(['results' => $results]);
    }

    /**
     * Menautkan baris staging Excel ke kode_barang ERP & menerapkan harganya.
     */
    public function apply_mapping()
    {
        $idStaging = (int)$this->input->post('id_staging');
        $kdBarang = trim((string)$this->input->post('kd_barang'));
        $user = $this->session->userdata('username') ?: 'admin';

        if ($idStaging <= 0 || $kdBarang === '') {
            return $this->json_response(['success' => false, 'message' => 'Pilih Master Barang ERP terlebih dahulu.'], 400);
        }

        $res = $this->M_Pricelist->apply_staging_mapping($idStaging, $kdBarang, $user);
        $this->json_response($res, !empty($res['success']) ? 200 : 400);
    }

    /**
     * Menyetujui dan menerapkan semua baris berstatus SUGGESTED secara massal.
     */
    public function apply_all_suggested()
    {
        $sheetName = trim((string)$this->input->post('sheet_name'));
        $user = $this->session->userdata('username') ?: 'admin';
        $res = $this->M_Pricelist->apply_all_suggested($sheetName, $user);
        $this->json_response($res);
    }

    /**
     * Menjalankan ulang ekstraksi & auto-matching dari file Excel default atau file unggahan baru.
     */
    public function sync_excel()
    {
        require_once FCPATH . 'scripts/import_pricelist_excel.php';
        $user = $this->session->userdata('username') ?: 'admin';
        $excelPath = FCPATH . 'pricelistexcel.xls.xlsx';

        if (!empty($_FILES['excel_file']['tmp_name']) && is_uploaded_file($_FILES['excel_file']['tmp_name'])) {
            $ext = strtolower(pathinfo($_FILES['excel_file']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['xlsx', 'xlsm'], true)) {
                return $this->json_response(['success' => false, 'message' => 'Format file harus .xlsx'], 400);
            }
            $uploadDir = FCPATH . 'uploads/pricelist/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }
            $targetPath = $uploadDir . 'pricelist_upload_' . date('Ymd_His') . '.xlsx';
            if (move_uploaded_file($_FILES['excel_file']['tmp_name'], $targetPath)) {
                $excelPath = $targetPath;
            }
        }

        $res = run_pricelist_excel_sync($this->db, $excelPath, $user, false);
        $this->json_response($res, !empty($res['success']) ? 200 : 500);
    }

    /**
     * Halaman Cetak / Print-Ready & Ekspor CSV untuk Katalog Pricelist.
     */
    public function export_catalog()
    {
        $filters = [
            'search' => trim((string)($this->input->get('keyword') ?? '')),
            'kd_suplier' => trim((string)($this->input->get('kd_suplier') ?? '')),
            'kelompok_barang' => trim((string)($this->input->get('kelompok_barang') ?? '')),
            'kategori_margin' => trim((string)($this->input->get('kategori_margin') ?? '')),
            'price_status' => trim((string)($this->input->get('price_status') ?? 'WITH_PRICE')),
        ];
        $format = strtolower(trim((string)($this->input->get('format') ?? 'print')));
        $mode = strtolower(trim((string)($this->input->get('mode') ?? 'sales')));

        $rows = $this->M_Pricelist->get_export_catalog_rows($filters);

        if ($format === 'csv') {
            $filename = 'pricelist_' . $mode . '_' . date('Ymd_His') . '.csv';
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            $out = fopen('php://output', 'w');
            // UTF-8 BOM agar Excel langsung membaca karakter dengan benar
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

            if ($mode === 'admin') {
                fputcsv($out, [
                    'Kode Barang', 'Nama Barang', 'Bahan Aktif', 'Supplier', 'Per Box', 'Kemasan',
                    'HPP Lama', 'HPP Baru', 'HPP Prog', 'HPP Avg LPB', 'Harga Partai', 'Harga R1', 'Harga R2',
                    'Sales Value %', 'Sales Value Rp', 'Program 1 %', 'Program 1 Rp', 'Program 2 Rp',
                    'Net Price', 'Laba/Rugi Rp', 'Margin %', 'Kategori', 'Promo', 'Tanggal', 'Keterangan'
                ]);
                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r['kd_barang'], $r['nama_barang'], $r['bahan_aktif'], $r['nama_suplier'],
                        $r['volume_per_box'], $r['ukuran_kemasan'],
                        $r['hpp_lama'], $r['hpp_baru'], $r['hpp_prog'], $r['hpp_avg_lpb'],
                        $r['harga_partai'], $r['harga_r1'], $r['harga_r2'],
                        $r['sales_value_pct'], $r['sales_value_rp'], $r['prog1_pct'], $r['prog1_rp'], $r['prog2_rp'],
                        $r['net_price'], $r['laba_rugi_rp'], $r['laba_rugi_pct'], $r['kategori_margin'],
                        $r['flag_promo'], $r['tgl_berlaku_text'], $r['keterangan']
                    ]);
                }
            } else {
                fputcsv($out, [
                    'Kode Barang', 'Nama Barang', 'Bahan Aktif', 'Supplier', 'Isi Per Box', 'Kemasan',
                    'Harga Jual (R1)', 'Harga Kios (R2)', 'Promo', 'Keterangan'
                ]);
                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r['kd_barang'], $r['nama_barang'], $r['bahan_aktif'], $r['nama_suplier'],
                        $r['volume_per_box'], $r['ukuran_kemasan'],
                        $r['harga_r1'], $r['harga_r2'], $r['flag_promo'] === 'P' ? 'PROMO' : '-', $r['keterangan']
                    ]);
                }
            }
            fclose($out);
            return;
        }

        $data['rows'] = $rows;
        $data['filters'] = $filters;
        $data['mode'] = $mode;
        $data['generated_at'] = date('d/m/Y H:i');
        $this->load->view('content/pricelist/print_catalog.php', $data);
    }
}
