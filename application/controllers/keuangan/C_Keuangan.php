<?php
defined('BASEPATH') or exit('No direct script access allowed');

class C_Keuangan extends CI_Controller
{

    function __construct()
    {
        parent::__construct();
        $this->load->model('M_Keuangan');
        $this->load->helper(array('form', 'url'));
        $this->load->library('Accounting_service');
        $this->load->library('Closing_service');
        $this->load->database();

        // Pembatasan akses khusus user admkeu pada C_Keuangan: hanya diizinkan mengakses Master Barang
        if (strtolower(trim((string)$this->session->userdata('username'))) === 'admkeu') {
            $allowedAdmkeuKeuanganMethods = [
                'master_barang',
                'master_barang_list',
                'master_barang_detail',
                'master_barang_store',
                'master_barang_update',
                'master_barang_delete',
                'master_barang_logs',
                'master_barang_document_upload',
                'master_barang_document_view',
            ];
            $currentMethod = strtolower((string)$this->router->fetch_method());
            if (!in_array($currentMethod, $allowedAdmkeuKeuanganMethods, true)) {
                redirect('sales_order/pecah_faktur');
                return;
            }
        }
    }

    public function preview_csv()
    {
        if (!isset($_FILES['file_csv']['name']) || $_FILES['file_csv']['size'] <= 0) {
            $this->session->set_flashdata('error', 'Pilih file CSV terlebih dahulu.');
            redirect('pre_do');
        }

        $file = fopen($_FILES['file_csv']['tmp_name'], 'r');
        $header = fgetcsv($file); // skip header

        $data_baru = [];
        $data_duplikat = [];

        while (($row = fgetcsv($file, 1000, ",")) !== FALSE) {
            $kd_faktur = trim($row[0]);
            $tgl_faktur = trim($row[1]);
            $nama_customer = trim($row[2]);
            $alamat = trim($row[3]);

            $row_data = [
                'kd_faktur' => $kd_faktur,
                'tgl_faktur' => $tgl_faktur,
                'nama_customer' => $nama_customer,
                'alamat' => $alamat
            ];

            if ($this->Pre_do_model->is_exist($kd_faktur)) {
                $data_duplikat[] = $row_data;
            } else {
                $data_baru[] = $row_data;
            }
        }
        fclose($file);

        $data['data_baru'] = $data_baru;
        $data['data_duplikat'] = $data_duplikat;

        // Simpan data_baru ke session untuk konfirmasi insert
        $this->session->set_userdata('data_baru_csv', $data_baru);

        $this->load->view('pre_do_preview', $data);
    }

    public function master_barang()
    {
        $this->load->model('M_LaporanPurchasing');
        $this->M_LaporanPurchasing->ensure_schema();

        $data['page_title']         = 'KARISMA';
        $data['gudangid']           = 0;
        $data['supplier_options']   = $this->M_Keuangan->master_barang_supplier_options();
        $data['kelompok_dagang_options'] = $this->M_Keuangan->master_barang_kelompok_dagang_options();
        $data['kelompok_barang_filter_options'] = $data['kelompok_dagang_options'];
        $data['akun_options']       = $this->M_Keuangan->master_barang_akun_options();
        $data['master_barang_access'] = [
            'jobdesk' => (string)$this->session->userdata('jobdesk'),
            'lv' => (int)$this->session->userdata('lv'),
            'can_full_edit' => $this->can_full_edit_master_barang(),
            'can_info_lain_edit' => $this->can_edit_info_lain_master_barang(),
            'can_purchasing_edit' => $this->can_edit_purchasing_master_barang(),
            'can_logistik_edit' => $this->can_edit_logistik_master_barang(),
        ];

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/keuangan/master_barang.php', $data);
        $this->load->view('partial/main/footergdg.php');
        $this->load->view('content/keuangan/ajax/ajax_master_barang.php', $data);
    }

    private function response_json($payload = [], $code = 200)
    {
        $this->output
            ->set_status_header($code)
            ->set_content_type('application/json')
            ->set_output(json_encode($payload));
    }

    private function master_barang_payload()
    {
        $rawNoteBarang = strtoupper(trim((string)$this->input->post('note_barang', true)));
        $noteBarang = in_array($rawNoteBarang, ['DEAD_STOCK', 'SLOW_MOVING'], true) ? $rawNoteBarang : '';

        $rawNotepo = strtoupper(trim((string)$this->input->post('notepo', true)));
        $notepo = in_array($rawNotepo, ['SP', 'TP'], true) ? $rawNotepo : '';

        $rawKategoriLogistik = strtoupper(trim((string)$this->input->post('kategori_logistik', true)));
        $kategoriLogistik = in_array($rawKategoriLogistik, ['BENIH', 'OBAT_TANPA_LOT', 'OBAT_DENGAN_LOT'], true) ? $rawKategoriLogistik : '';

        $payload = [
            'kode_barang' => trim((string)$this->input->post('kode_barang', true)),
            'kd_suplier'  => trim((string)$this->input->post('kd_suplier', true)),
            'nama_barang' => trim((string)$this->input->post('nama_barang', true)),
            'bahan_aktif' => trim((string)$this->input->post('bahan_aktif', true)),
            'satuan'      => trim((string)$this->input->post('satuan', true)),
            'produsen'    => trim((string)$this->input->post('produsen', true)),
            'spesifikasi_merk' => trim((string)$this->input->post('spesifikasi_merk', true)),
            'golongan'    => trim((string)$this->input->post('golongan', true)),
            'kelompok'    => trim((string)$this->input->post('kelompok', true)),
            'komposisi'   => trim((string)$this->input->post('komposisi', true)),
            'grup'        => trim((string)$this->input->post('grup', true)),
            'stock_minimum' => (int)$this->input->post('stock_minimum', true),
            'merk_barang' => trim((string)$this->input->post('merk_barang', true)),
            'kelompok_dagang' => trim((string)$this->input->post('kelompok_dagang', true)),
            'kelompok_barang' => trim((string)$this->input->post('kelompok_barang', true)),
            'kategori_barang' => trim((string)$this->input->post('kategori_barang', true)),
            'produk_fokus' => trim((string)$this->input->post('produk_fokus', true)),
            'kotak'     => (int)$this->input->post('kotak', true),
            'pcs'       => (int)$this->input->post('pcs', true),
            'dus'      => (int)$this->input->post('dus', true),
            'kubikasi'  => (float)$this->input->post('kubikasi', true),
            'berat'       => (float)$this->input->post('berat', true),
            'isi'         => (float)$this->input->post('isi', true),
            'kemasan'     => (float)$this->input->post('kemasan', true),
            'is_active'   => $this->input->post('is_active', true) === 'T' ? 'T' : 'F',
            'is_lot'      => $this->input->post('is_lot', true) === 'T' ? 'T' : 'F',
            'is_inventori' => $this->input->post('is_inventori', true) === 'F' ? 'F' : 'T',
            'is_beli'      => $this->input->post('is_beli', true) === 'F' ? 'F' : 'T',
            'is_jual'      => $this->input->post('is_jual', true) === 'F' ? 'F' : 'T',
            'hpp_average'  => $this->input->post('hpp_average', true) === 'T' ? 'T' : 'F',
            'hpp_fifo'     => $this->input->post('hpp_fifo', true) === 'T' ? 'T' : 'F',
            'hpp_lifo'     => $this->input->post('hpp_lifo', true) === 'T' ? 'T' : 'F',
            'kode_akun_harga_pokok' => trim((string)$this->input->post('kode_akun_harga_pokok', true)),
            'kode_akun_penjualan' => trim((string)$this->input->post('kode_akun_penjualan', true)),
            'kode_akun_persediaan' => trim((string)$this->input->post('kode_akun_persediaan', true)),
            'kode_akun_pengiriman_beli' => trim((string)$this->input->post('kode_akun_pengiriman_beli', true)),
            'kode_akun_pengiriman_jual' => trim((string)$this->input->post('kode_akun_pengiriman_jual', true)),
            'kode_akun_retur_penjualan' => trim((string)$this->input->post('kode_akun_retur_penjualan', true)),
            'note_barang' => $noteBarang,
            'notepo'      => $notepo,
            'kategori_logistik' => $kategoriLogistik,
            '_include_purchasing_fields' => $this->can_edit_purchasing_master_barang(),
            '_include_logistik_fields'   => $this->can_edit_logistik_master_barang(),
        ];

        if ($this->can_edit_purchasing_master_barang()) {
            foreach (['net_gr_ml', 'net_pack_btl_kg', 'net_box', 'net_box_kg'] as $field) {
                $value = $this->input->post($field, true);
                if ($value !== null && is_scalar($value)) {
                    $payload[$field] = trim((string)$value) === '' ? '0' : str_replace(',', '.', trim((string)$value));
                }
            }
        }

        return $payload;
    }

    private function validate_master_barang_net()
    {
        if (!$this->can_edit_purchasing_master_barang()) {
            return true;
        }

        foreach ([
            'net_gr_ml' => 'Net (gr/ml)',
            'net_pack_btl_kg' => 'Net /Pack -Btl (Kg)',
            'net_box' => 'Net /Box',
            'net_box_kg' => 'Net /Box (Kg)',
        ] as $field => $label) {
            $value = $this->input->post($field, true);
            if ($value === null || (is_scalar($value) && trim((string)$value) === '')) {
                continue;
            }
            if (!is_scalar($value) || !preg_match('/^\d{1,9}([.,]\d{1,6})?$/D', trim((string)$value))) {
                return $label . ' harus berupa angka 0–999999999.999999 dengan maksimal 6 angka desimal.';
            }
        }

        return true;
    }

    /**
     * Memeriksa apakah user berhak mengubah tab Informasi Logistik (khusus role Logistik dan Admin).
     */
    private function can_edit_logistik_master_barang()
    {
        $jobdesk = strtoupper(trim((string)$this->session->userdata('jobdesk')));
        $departemen = strtoupper(trim((string)($this->session->userdata('departemen') ?: $this->session->userdata('departement'))));
        $username = strtolower(trim((string)$this->session->userdata('username')));
        $level = (int)$this->session->userdata('lv');

        return in_array($jobdesk, [
            'LOGISTIK',
            'MT KADEP LOGISTIK',
            'MT ADMIN LOGISTIK',
            'MT MANAGER DISTRIBUSI',
            'ADMIN DISTRIBUSI & MANAGER WAREHOUSE',
            'MT MANAGER WAREHOUSE',
            'ADMIN GUDANG',
            'ADMIN LPB & GUDANG BENIH',
            'ADMINICS',
            'ICS',
            'CHECKER',
            'GUDANG',
            'ADMIN',
            'SUPER ADMIN',
            'SUPERADMIN',
        ], true)
            || strpos($jobdesk, 'LOGISTIK') !== false
            || strpos($jobdesk, 'GUDANG') !== false
            || strpos($jobdesk, 'ICS') !== false
            || strpos($departemen, 'LOGISTIK') !== false
            || strpos($departemen, 'GUDANG') !== false
            || strpos($departemen, 'WAREHOUSE') !== false
            || $username === 'admin'
            || $level >= 99
            || (bool)$this->session->userdata('is_admin_dashboard');
    }

    private function can_edit_purchasing_master_barang()
    {
        $jobdesk = strtoupper(trim((string)$this->session->userdata('jobdesk')));
        $departemen = strtoupper(trim((string)($this->session->userdata('departemen') ?: $this->session->userdata('departement'))));
        $username = strtolower(trim((string)$this->session->userdata('username')));
        $level = (int)$this->session->userdata('lv');

        return in_array($jobdesk, ['ADMINPURCHASING', 'ADMIN PURCHASING', 'MT KADEP PURCHASING', 'PURCHASING', 'ADMIN'], true)
            || strpos($departemen, 'PURCHASING') !== false
            || $username === 'admin'
            || $level >= 99
            || (bool)$this->session->userdata('is_admin_dashboard');
    }

    private function can_full_edit_master_barang()
    {
        $jobdesk = strtoupper(trim((string)$this->session->userdata('jobdesk')));
        $departemen = strtoupper(trim((string)($this->session->userdata('departemen') ?: $this->session->userdata('departement'))));
        $username = strtolower(trim((string)$this->session->userdata('username')));
        $level = (int)$this->session->userdata('lv');

        return in_array($jobdesk, ['ADMINKEU', 'ADMINKEUTC', 'KIUKEU', 'ADMIN JURNAL PAJAK', 'MT MANAGER ACCOUNTING & TAX', 'MT MANAGER KEUANGAN', 'MT KADEP KEUANGAN & SALES', 'ADMINPURCHASING', 'ADMIN PURCHASING', 'MT KADEP PURCHASING', 'PURCHASING', 'ADMKEU', 'ADMIN'], true)
            || strpos($departemen, 'KEUANGAN') !== false
            || strpos($departemen, 'PURCHASING') !== false
            || $username === 'admkeu'
            || $username === 'admin'
            || $level >= 99
            || (bool)$this->session->userdata('is_admin_dashboard');
    }

    private function can_edit_info_lain_master_barang()
    {
        $jobdesk = strtoupper(trim((string)$this->session->userdata('jobdesk')));
        $departemen = strtoupper(trim((string)($this->session->userdata('departemen') ?: $this->session->userdata('departement'))));
        return $this->can_full_edit_master_barang()
            || in_array($jobdesk, ['LOGISTIK', 'MT KADEP LOGISTIK', 'MT ADMIN LOGISTIK', 'MT MANAGER DISTRIBUSI', 'ADMIN DISTRIBUSI & MANAGER WAREHOUSE', 'MT MANAGER WAREHOUSE', 'ADMIN GUDANG', 'ADMIN LPB & GUDANG BENIH', 'ADMINICS'], true)
            || strpos($departemen, 'LOGISTIK') !== false;
    }

    private function validate_master_barang_kelompok_dagang($payload)
    {
        if ($payload['kelompok_dagang'] === '') {
            return true;
        }

        return $this->M_Keuangan->master_barang_kelompok_dagang_exists($payload['kelompok_dagang']);
    }

    private function validate_master_barang_hpp($payload)
    {
        $checked = 0;
        foreach (['hpp_average', 'hpp_fifo', 'hpp_lifo'] as $field) {
            if ($payload[$field] === 'T') {
                $checked++;
            }
        }

        return $checked === 1;
    }

    private function validate_master_barang_akun($payload)
    {
        foreach ([
            'kode_akun_harga_pokok' => 'Harga Pokok',
            'kode_akun_penjualan' => 'Penjualan',
            'kode_akun_persediaan' => 'Persediaan',
            'kode_akun_pengiriman_beli' => 'Pengiriman Beli',
            'kode_akun_pengiriman_jual' => 'Pengiriman Jual',
            'kode_akun_retur_penjualan' => 'Retur Penjualan',
        ] as $field => $label) {
            if (!$this->M_Keuangan->master_barang_akun_exists($payload[$field])) {
                return $label;
            }
        }

        return true;
    }

    public function master_barang_list()
    {
        $search = trim((string)$this->input->post('search', true));
        $kelompokDagang = trim((string)$this->input->post('kelompok_barang', true));
        $limit = (int)$this->input->post('limit', true);
        if ($limit <= 0) {
            $limit = 100;
        }

        $rows = $this->M_Keuangan->master_barang_all($search, $kelompokDagang, $limit, 0);
        $data = [];

        foreach ($rows as $row) {
            $data[] = [
                'id'          => (int)$row->id_barang,
                'kode_barang' => $row->kode_barang,
                'nama_barang' => $row->nama_barang,
                'nama_suplier' => $row->nama_suplier,
                'satuan'      => $row->satuan,
                'kelompok_dagang' => $row->kelompok_dagang,
                'kelompok_dagang_label' => $row->kelompok_dagang_label,
                'is_active'   => $row->is_active,
                'is_lot'      => $row->is_lot,
                'note_barang' => isset($row->note_barang) ? $row->note_barang : '',
                'notepo'      => isset($row->notepo) ? $row->notepo : '',
                'kategori_logistik' => isset($row->kategori_logistik) ? $row->kategori_logistik : '',
            ];
        }

        $this->response_json([
            'status'   => true,
            'total'    => $this->M_Keuangan->master_barang_count_all(),
            'filtered' => $this->M_Keuangan->master_barang_count_filtered($search, $kelompokDagang),
            'data'     => $data,
        ]);
    }

    public function master_barang_detail()
    {
        $id = (int)$this->input->post('id', true);
        if ($id <= 0) {
            return $this->response_json([
                'status' => false,
                'message' => 'ID tidak valid.',
            ], 422);
        }

        $detail = $this->M_Keuangan->master_barang_by_id($id);
        if (!$detail) {
            return $this->response_json([
                'status' => false,
                'message' => 'Data tidak ditemukan.',
            ], 404);
        }

        $this->load->model('admin/M_Stockopname', 'masterBarangDocumentModel');
        $this->masterBarangDocumentModel->ensure_master_barang_document_table();
        $document = $this->db->where('master_barang_id', $id)->limit(1)->get('tb_master_barang_legal_documents')->row_array();
        if (is_object($detail)) {
            $detail->legal_document = $document;
        } else {
            $detail['legal_document'] = $document;
        }
        $this->response_json([
            'status' => true,
            'data' => $detail,
        ]);
    }

    public function master_barang_document_upload()
    {
        if (!$this->can_full_edit_master_barang()) {
            return $this->response_json(['status' => false, 'message' => 'Anda tidak memiliki hak untuk mengunggah dokumen master barang.'], 403);
        }
        $this->load->model('admin/M_Stockopname', 'masterBarangDocumentModel');
        $this->masterBarangDocumentModel->ensure_master_barang_document_table();
        $id = (int)$this->input->post('master_barang_id');
        if ($id <= 0) {
            return $this->response_json(['status' => false, 'message' => 'Master barang tidak ditemukan.'], 404);
        }
        if (empty($_FILES['document']['name'])) {
            return $this->response_json(['status' => false, 'message' => 'Pilih dokumen legalisasi terlebih dahulu.'], 422);
        }

        $uploadPath = FCPATH . 'uploads/master_barang_legal/';
        if (!is_dir($uploadPath) && !mkdir($uploadPath, 0755, true) && !is_dir($uploadPath)) {
            return $this->response_json(['status' => false, 'message' => 'Folder penyimpanan dokumen tidak dapat dibuat.'], 500);
        }
        $this->load->library('upload');
        $this->upload->initialize([
            'upload_path' => $uploadPath,
            'allowed_types' => 'pdf|jpg|jpeg|png',
            'max_size' => 10240,
            'file_name' => 'legal_' . $id . '_' . bin2hex(random_bytes(8)),
            'encrypt_name' => false,
            'remove_spaces' => true,
            'detect_mime' => true,
            'mod_mime_fix' => true,
        ]);
        if (!$this->upload->do_upload('document')) {
            return $this->response_json(['status' => false, 'message' => strip_tags($this->upload->display_errors('', ''))], 422);
        }

        $file = $this->upload->data();
        $old = $this->db->where('master_barang_id', $id)->get('tb_master_barang_legal_documents')->row_array();
        $uploadedBy = $this->session->userdata('nama') ?: $this->session->userdata('username');
        if (!$this->masterBarangDocumentModel->save_master_barang_document($id, $_FILES['document']['name'], $file['file_name'], $uploadedBy)) {
            @unlink($file['full_path']);
            return $this->response_json(['status' => false, 'message' => 'Dokumen gagal ditautkan ke master barang.'], 500);
        }
        if ($old && !empty($old['stored_name']) && $old['stored_name'] !== $file['file_name']) {
            $oldPath = $uploadPath . basename($old['stored_name']);
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }
        return $this->response_json(['status' => true, 'message' => 'Dokumen legalisasi berhasil diunggah.']);
    }

    public function master_barang_document_view($documentId)
    {
        $this->load->model('admin/M_Stockopname', 'masterBarangDocumentModel');
        $document = $this->masterBarangDocumentModel->get_master_barang_document((int)$documentId);
        if (!$document) {
            show_404();
            return;
        }
        $path = FCPATH . 'uploads/master_barang_legal/' . basename($document['stored_name']);
        if (!is_file($path)) {
            show_404();
            return;
        }
        $mime = function_exists('mime_content_type') ? mime_content_type($path) : 'application/octet-stream';
        $this->output->set_content_type($mime)->set_header('Content-Disposition: inline; filename="' . rawurlencode($document['original_name']) . '"')->set_output(file_get_contents($path));
    }

    public function master_barang_store()
    {
        if (!$this->can_full_edit_master_barang()) {
            return $this->response_json([
                'status' => false,
                'message' => 'Akses anda tidak diizinkan menambah master barang.',
            ], 403);
        }

        $netValidation = $this->validate_master_barang_net();
        if ($netValidation !== true) {
            return $this->response_json(['status' => false, 'message' => $netValidation], 422);
        }
        $payload = $this->master_barang_payload();
        $requireSuplier = $this->db->table_exists('tbpo_suplier') && strtolower(trim((string)$this->session->userdata('username'))) !== 'admkeu';
        if ($payload['kode_barang'] === '' || $payload['nama_barang'] === '' || ($requireSuplier && $payload['kd_suplier'] === '')) {
            return $this->response_json([
                'status' => false,
                'message' => $requireSuplier
                    ? 'Kode barang, nama barang, dan supplier utama wajib diisi.'
                    : 'Kode barang dan nama barang wajib diisi.',
            ], 422);
        }

        if (!$this->validate_master_barang_kelompok_dagang($payload)) {
            return $this->response_json([
                'status' => false,
                'message' => 'Kelompok dagang tidak valid.',
            ], 422);
        }

        if (!$this->validate_master_barang_hpp($payload)) {
            return $this->response_json([
                'status' => false,
                'message' => 'Harga Pokok wajib memilih tepat satu metode: Average, FIFO, atau LIFO.',
            ], 422);
        }

        $invalidAkun = $this->validate_master_barang_akun($payload);
        if ($invalidAkun !== true) {
            return $this->response_json([
                'status' => false,
                'message' => 'Kode akun ' . $invalidAkun . ' tidak valid.',
            ], 422);
        }

        if ($this->M_Keuangan->master_barang_by_kode($payload['kode_barang'])) {
            return $this->response_json([
                'status' => false,
                'message' => 'Kode barang sudah terdaftar pada master barang komersil.',
            ], 422);
        }

        $newId = $this->M_Keuangan->master_barang_store_with_id($payload);
        $ok = $newId > 0;

        if ($ok) {
            $this->load->model('M_MasterChangeLog');
            $afterData = $this->M_Keuangan->master_barang_raw_by_id($newId);
            $actor = $this->M_MasterChangeLog->web_actor_context();
            $this->M_MasterChangeLog->record(array_merge($actor, [
                'module'      => 'master_barang',
                'action'      => 'CREATE',
                'record_id'   => $newId,
                'record_code' => $payload['kode_barang'],
                'record_name' => $payload['nama_barang'],
                'before_data' => null,
                'after_data'  => $afterData,
                'note'        => 'Tambah master barang melalui web ERP',
            ]));
        }

        $this->response_json([
            'status' => (bool)$ok,
            'id'     => $newId,
            'message' => $ok ? 'Data master barang berhasil disimpan.' : 'Gagal menyimpan data.',
        ], $ok ? 200 : 500);
    }

    public function master_barang_update()
    {
        $id = (int)$this->input->post('id', true);
        if ($id <= 0) {
            return $this->response_json([
                'status' => false,
                'message' => 'ID tidak valid.',
            ], 422);
        }

        if (!$this->can_edit_info_lain_master_barang() && !$this->can_edit_logistik_master_barang()) {
            return $this->response_json([
                'status' => false,
                'message' => 'Akses anda tidak diizinkan mengubah master barang.',
            ], 403);
        }

        $beforeData = $this->M_Keuangan->master_barang_raw_by_id($id);
        if (!$beforeData) {
            return $this->response_json([
                'status' => false,
                'message' => 'Data master barang tidak ditemukan.',
            ], 404);
        }

        $netValidation = $this->validate_master_barang_net();
        if ($netValidation !== true) {
            return $this->response_json(['status' => false, 'message' => $netValidation], 422);
        }
        $payload = $this->master_barang_payload();
        if ($this->can_full_edit_master_barang()) {
            $requireSuplier = $this->db->table_exists('tbpo_suplier') && strtolower(trim((string)$this->session->userdata('username'))) !== 'admkeu';
            if ($payload['kode_barang'] === '' || $payload['nama_barang'] === '' || ($requireSuplier && $payload['kd_suplier'] === '')) {
                return $this->response_json([
                    'status' => false,
                    'message' => $requireSuplier
                        ? 'Kode barang, nama barang, dan supplier utama wajib diisi.'
                        : 'Kode barang dan nama barang wajib diisi.',
                ], 422);
            }

            if (!$this->validate_master_barang_kelompok_dagang($payload)) {
                return $this->response_json([
                    'status' => false,
                    'message' => 'Kelompok dagang tidak valid.',
                ], 422);
            }

            if (!$this->validate_master_barang_hpp($payload)) {
                return $this->response_json([
                    'status' => false,
                    'message' => 'Harga Pokok wajib memilih tepat satu metode: Average, FIFO, atau LIFO.',
                ], 422);
            }

            $invalidAkun = $this->validate_master_barang_akun($payload);
            if ($invalidAkun !== true) {
                return $this->response_json([
                    'status' => false,
                    'message' => 'Kode akun ' . $invalidAkun . ' tidak valid.',
                ], 422);
            }

            if ($this->M_Keuangan->master_barang_by_kode($payload['kode_barang'], $id)) {
                return $this->response_json([
                    'status' => false,
                    'message' => 'Kode barang sudah digunakan pada data lain.',
                ], 422);
            }

            $ok = $this->M_Keuangan->master_barang_update($id, $payload);
        } else {
            $ok = $this->M_Keuangan->master_barang_update_info_lain($id, $payload);
        }

        if ($ok) {
            $this->load->model('M_MasterChangeLog');
            $afterData = $this->M_Keuangan->master_barang_raw_by_id($id);
            $actor = $this->M_MasterChangeLog->web_actor_context();
            $this->M_MasterChangeLog->record(array_merge($actor, [
                'module'      => 'master_barang',
                'action'      => 'UPDATE',
                'record_id'   => $id,
                'record_code' => $afterData['kode_barang'] ?? ($beforeData['kode_barang'] ?? ''),
                'record_name' => $afterData['nama_barang'] ?? ($beforeData['nama_barang'] ?? ''),
                'before_data' => $beforeData,
                'after_data'  => $afterData,
                'note'        => 'Perubahan master barang melalui web ERP',
            ]));
        }

        $this->response_json([
            'status' => (bool)$ok,
            'message' => $ok ? 'Data master barang berhasil diupdate.' : 'Gagal update data.',
        ], $ok ? 200 : 500);
    }

    public function master_barang_delete()
    {
        if (!$this->can_full_edit_master_barang()) {
            return $this->response_json([
                'status' => false,
                'message' => 'Akses anda tidak diizinkan menghapus master barang.',
            ], 403);
        }

        $id = (int)$this->input->post('id', true);
        if ($id <= 0) {
            return $this->response_json([
                'status' => false,
                'message' => 'ID tidak valid.',
            ], 422);
        }

        $beforeData = $this->M_Keuangan->master_barang_raw_by_id($id);
        if (!$beforeData) {
            return $this->response_json([
                'status' => false,
                'message' => 'Data master barang tidak ditemukan.',
            ], 404);
        }

        $ok = $this->M_Keuangan->master_barang_delete($id);

        if ($ok) {
            $this->load->model('M_MasterChangeLog');
            $actor = $this->M_MasterChangeLog->web_actor_context();
            $this->M_MasterChangeLog->record(array_merge($actor, [
                'module'      => 'master_barang',
                'action'      => 'DELETE',
                'record_id'   => $id,
                'record_code' => $beforeData['kode_barang'] ?? '',
                'record_name' => $beforeData['nama_barang'] ?? '',
                'before_data' => $beforeData,
                'after_data'  => null,
                'note'        => 'Hapus master barang melalui web ERP',
            ]));
        }

        $this->response_json([
            'status' => (bool)$ok,
            'message' => $ok ? 'Data master barang berhasil dihapus.' : 'Gagal menghapus data.',
        ], $ok ? 200 : 500);
    }

    /**
     * Mengambil riwayat perubahan (audit log) untuk modul Master Barang.
     */
    public function master_barang_logs()
    {
        $this->load->model('M_MasterChangeLog');
        $recordId = (int)$this->input->get('record_id', true);
        $limit = (int)$this->input->get('limit', true);
        if ($limit <= 0 || $limit > 100) {
            $limit = 30;
        }

        $filters = [
            'module' => 'master_barang',
        ];
        if ($recordId > 0) {
            $filters['record_id'] = $recordId;
        }

        $logs = $this->M_MasterChangeLog->get_logs($filters, $limit, 0, true);
        $this->response_json([
            'status' => true,
            'total'  => $this->M_MasterChangeLog->count_logs($filters),
            'data'   => $logs,
        ]);
    }

    /**
     * Daftar kolom standar untuk export dan template CSV Master Barang.
     */
    private function master_barang_io_columns()
    {
        return [
            'kode_barang'  => 'kode_barang',
            'nama_barang'  => 'nama_barang',
            'nama_suplier' => 'nama_suplier',
            'satuan'       => 'satuan',
            'kotak'        => 'kotak',
            'pcs'          => 'pcs',
            'dus'          => 'dus',
            'kubikasi'     => 'kubikasi',
            'berat'             => 'berat',
            'isi'               => 'isi',
            'kemasan'           => 'kemasan',
            'kategori_logistik' => 'kategori_logistik',
        ];
    }

    private function master_barang_detail_import_columns()
    {
        $columns = [];
        foreach ($this->M_Keuangan->master_barang_detail_fields() as $field) {
            if ($field === 'id_barang') {
                continue;
            }
            $header = $field === 'bhn_aktif' ? 'bahan_aktif' : $field;
            $columns[$header] = $header;
        }
        return $columns;
    }

    /**
     * Mengekspor data Master Barang ke file Excel (.xlsx jika PhpSpreadsheet tersedia, atau .xls HTML table).
     */
    public function master_barang_export_excel()
    {
        $search = trim((string)$this->input->get('search', true));
        $kelompokDagang = trim((string)$this->input->get('kelompok_barang', true));
        $isDetail = $this->input->get('detail', true) === '1';
        $rows = $isDetail
            ? $this->M_Keuangan->master_barang_detail_all($search, $kelompokDagang)
            : $this->M_Keuangan->master_barang_all($search, $kelompokDagang, 0, 0);
        $columns = $isDetail
            ? array_combine($this->M_Keuangan->master_barang_detail_fields(), $this->M_Keuangan->master_barang_detail_fields())
            : $this->master_barang_io_columns();

        if (file_exists(FCPATH . 'vendor/autoload.php')) {
            require_once FCPATH . 'vendor/autoload.php';
            if (class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet')) {
                $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
                $sheet = $spreadsheet->getActiveSheet();
                $sheet->setTitle($isDetail ? 'Master Barang Detail' : 'Master Barang');

                $colIdx = 1;
                foreach (array_values($columns) as $headerLabel) {
                    $cellCoord = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx) . '1';
                    $sheet->setCellValue($cellCoord, $headerLabel);
                    $colIdx++;
                }

                $rowNum = 2;
                $textFields = [
                    'kode_barang', 'kd_suplier', 'kelompok_dagang',
                    'kode_akun_harga_pokok', 'kode_akun_penjualan', 'kode_akun_persediaan',
                    'kode_akun_pengiriman_beli', 'kode_akun_pengiriman_jual', 'kode_akun_retur_penjualan'
                ];
                foreach ($rows as $row) {
                    $colIdx = 1;
                    foreach (array_keys($columns) as $field) {
                        $val = is_array($row)
                            ? (string)($row[$field] ?? '')
                            : (isset($row->$field) ? (string)$row->$field : '');
                        $cellCoord = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx) . $rowNum;
                        if (in_array($field, $textFields, true)) {
                            $sheet->setCellValueExplicit($cellCoord, $val, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                        } else {
                            $sheet->setCellValue($cellCoord, $val);
                        }
                        $colIdx++;
                    }
                    $rowNum++;
                }

                $filename = ($isDetail ? 'Master_Barang_Detail_' : 'Master_Barang_') . date('Ymd_His') . '.xlsx';
                while (ob_get_level() > 0) {
                    ob_end_clean();
                }
                header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
                header('Content-Disposition: attachment; filename="' . $filename . '"');
                header('Cache-Control: max-age=0');
                $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
                $writer->save('php://output');
                exit;
            }
        }

        // Fallback format .xls berbasis HTML Table agar tetap kompatibel di Excel tanpa vendor PhpSpreadsheet
        $filename = ($isDetail ? 'Master_Barang_Detail_' : 'Master_Barang_') . date('Ymd_His') . '.xls';
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $textFields = [
            'kode_barang', 'kd_suplier', 'kelompok_dagang',
            'kode_akun_harga_pokok', 'kode_akun_penjualan', 'kode_akun_persediaan',
            'kode_akun_pengiriman_beli', 'kode_akun_pengiriman_jual', 'kode_akun_retur_penjualan'
        ];

        echo "\xEF\xBB\xBF";
        echo '<html><head><meta charset="utf-8"><style>';
        echo 'table { border-collapse: collapse; font-family: Arial, sans-serif; font-size: 12px; }';
        echo 'th { background-color: #1788b8; color: #ffffff; font-weight: bold; border: 1px solid #999; padding: 6px 8px; }';
        echo 'td { border: 1px solid #ccc; padding: 4px 8px; }';
        echo '.text-col { mso-number-format:"\@"; }';
        echo '</style></head><body>';
        echo '<table><thead><tr>';
        foreach (array_values($columns) as $headerLabel) {
            echo '<th>' . htmlspecialchars($headerLabel, ENT_QUOTES, 'UTF-8') . '</th>';
        }
        echo '</tr></thead><tbody>';
        foreach ($rows as $row) {
            echo '<tr>';
            foreach (array_keys($columns) as $field) {
                $val = is_array($row)
                    ? (string)($row[$field] ?? '')
                    : (isset($row->$field) ? (string)$row->$field : '');
                $cls = in_array($field, $textFields, true) ? ' class="text-col"' : '';
                echo '<td' . $cls . '>' . htmlspecialchars($val, ENT_QUOTES, 'UTF-8') . '</td>';
            }
            echo '</tr>';
        }
        echo '</tbody></table></body></html>';
        exit;
    }

    /**
     * Mengekspor data Master Barang ke file CSV (UTF-8 BOM).
     */
    public function master_barang_export_csv()
    {
        $search = trim((string)$this->input->get('search', true));
        $kelompokDagang = trim((string)$this->input->get('kelompok_barang', true));
        $rows = $this->M_Keuangan->master_barang_all($search, $kelompokDagang, 0, 0);
        $columns = $this->master_barang_io_columns();

        $filename = 'Master_Barang_' . date('Ymd_His') . '.csv';
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
        fputcsv($out, array_values($columns));

        foreach ($rows as $row) {
            $line = [];
            foreach (array_keys($columns) as $field) {
                $line[] = isset($row->$field) ? (string)$row->$field : '';
            }
            fputcsv($out, $line);
        }

        fclose($out);
        exit;
    }

    /**
     * Mengunduh contoh template CSV untuk import update data Master Barang.
     */
    public function master_barang_template_csv()
    {
        $columns = $this->master_barang_io_columns();
        $sampleRows = $this->M_Keuangan->master_barang_all('', '', 2, 0);

        $filename = 'Template_Import_Master_Barang.csv';
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
        fputcsv($out, array_values($columns));

        $sampleKategoriLogistik = ['BENIH', 'OBAT_DENGAN_LOT', 'OBAT_TANPA_LOT'];

        if (!empty($sampleRows)) {
            foreach ($sampleRows as $idx => $row) {
                $line = [];
                foreach (array_keys($columns) as $field) {
                    $val = isset($row->$field) ? (string)$row->$field : '';
                    // Bila kategori_logistik pada data contoh masih kosong, isi dengan contoh nilai valid
                    if ($field === 'kategori_logistik' && trim($val) === '') {
                        $val = $sampleKategoriLogistik[$idx % count($sampleKategoriLogistik)];
                    }
                    $line[] = $val;
                }
                fputcsv($out, $line);
            }
        } else {
            $dummyRows = [
                [
                    'kode_barang'       => 'CONTOH-001',
                    'nama_barang'       => 'Benih Jagung Contoh 1 Kg',
                    'nama_suplier'      => 'PT SUPPLIER CONTOH',
                    'satuan'            => 'Box',
                    'kotak'             => '1',
                    'pcs'               => '10',
                    'dus'               => '1',
                    'kubikasi'          => '0.009000',
                    'berat'             => '10.00',
                    'isi'               => '10.00',
                    'kemasan'           => '1.00',
                    'kategori_logistik' => 'BENIH',
                ],
                [
                    'kode_barang'       => 'CONTOH-002',
                    'nama_barang'       => 'Fungisida Contoh 500 ml',
                    'nama_suplier'      => 'PT SUPPLIER CONTOH',
                    'satuan'            => 'Botol',
                    'kotak'             => '0',
                    'pcs'               => '20',
                    'dus'               => '1',
                    'kubikasi'          => '0.020000',
                    'berat'             => '12.50',
                    'isi'               => '20.00',
                    'kemasan'           => '0.50',
                    'kategori_logistik' => 'OBAT_DENGAN_LOT',
                ],
            ];
            foreach ($dummyRows as $dummyRow) {
                $line = [];
                foreach (array_keys($columns) as $field) {
                    $line[] = $dummyRow[$field] ?? '';
                }
                fputcsv($out, $line);
            }
        }

        fclose($out);
        exit;
    }

    public function master_barang_template_detail_csv()
    {
        $columns = $this->master_barang_detail_import_columns();
        $sampleRows = $this->M_Keuangan->master_barang_detail_all('', '', 2);
        $filename = 'Template_Import_Master_Barang_Detail.csv';
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
        fputcsv($out, array_values($columns));
        foreach ($sampleRows as $row) {
            $line = [];
            foreach (array_keys($columns) as $field) {
                $dbField = $field === 'bahan_aktif' ? 'bhn_aktif' : $field;
                $line[] = isset($row[$dbField]) ? (string)$row[$dbField] : '';
            }
            fputcsv($out, $line);
        }
        fclose($out);
        exit;
    }

    /**
     * Memproses import file CSV untuk melakukan update data Master Barang berdasarkan kode_barang.
     */
    public function master_barang_import_csv()
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }

        if (!$this->can_edit_info_lain_master_barang() && !$this->can_edit_logistik_master_barang()) {
            return $this->response_json([
                'status'  => false,
                'message' => 'Akses anda tidak diizinkan mengubah data master barang.',
            ], 403);
        }

        if (empty($_FILES['file_csv']['tmp_name']) || (int)($_FILES['file_csv']['size'] ?? 0) <= 0) {
            return $this->response_json([
                'status'  => false,
                'message' => 'Silakan pilih file CSV terlebih dahulu.',
            ], 422);
        }

        $ext = strtolower(pathinfo((string)($_FILES['file_csv']['name'] ?? ''), PATHINFO_EXTENSION));
        if ($ext !== 'csv') {
            return $this->response_json([
                'status'  => false,
                'message' => 'Format file harus .csv.',
            ], 422);
        }

        $tmpPath = $_FILES['file_csv']['tmp_name'];
        $handle = fopen($tmpPath, 'r');
        if (!$handle) {
            return $this->response_json([
                'status'  => false,
                'message' => 'Gagal membaca file CSV yang diunggah.',
            ], 500);
        }

        // Deteksi delimiter otomatis (koma atau titik koma) dari baris pertama
        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);
            return $this->response_json([
                'status'  => false,
                'message' => 'File CSV kosong.',
            ], 422);
        }
        $delimiter = (substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';
        rewind($handle);

        $rawHeader = fgetcsv($handle, 0, $delimiter);
        if (!is_array($rawHeader) || empty($rawHeader)) {
            fclose($handle);
            return $this->response_json([
                'status'  => false,
                'message' => 'Header CSV tidak valid.',
            ], 422);
        }

        // Bersihkan UTF-8 BOM dan normalisasi nama kolom header
        $headers = [];
        foreach ($rawHeader as $idx => $colName) {
            $clean = (string)$colName;
            if ($idx === 0) {
                $clean = preg_replace('/^\xEF\xBB\xBF/', '', $clean);
            }
            $header = strtolower(trim($clean));
            $headers[$idx] = $header === 'kd_supplier' ? 'kd_suplier' : $header;
        }

        $kodeIdx = array_search('kode_barang', $headers, true);
        if ($kodeIdx === false) {
            fclose($handle);
            return $this->response_json([
                'status'  => false,
                'message' => 'Kolom wajib "kode_barang" tidak ditemukan pada header CSV.',
            ], 422);
        }

        $canFullEdit = $this->can_full_edit_master_barang();
        $canInfoLainEdit = $this->can_edit_info_lain_master_barang();
        $canPurchasingEdit = $this->can_edit_purchasing_master_barang();
        $canLogistikEdit = $this->can_edit_logistik_master_barang();
        $importMode = strtolower(trim((string)$this->input->post('mode', true)));
        if (!in_array($importMode, ['update', 'create'], true)) {
            $importMode = 'update';
        }
        if ($importMode === 'create' && !$canFullEdit) {
            fclose($handle);
            return $this->response_json([
                'status' => false,
                'message' => 'Akses anda tidak diizinkan menambah master barang melalui import.',
            ], 403);
        }
        $ignoreEmpty = $this->input->post('ignore_empty', true) !== '0';

        // Daftar kolom yang diizinkan sesuai hak akses user
        $fullFields = [
            'nama_barang', 'kd_suplier', 'satuan', 'kelompok_dagang', 'kelompok_barang',
            'kategori_barang', 'bahan_aktif', 'merk_barang', 'produsen', 'spesifikasi_merk',
            'golongan', 'kelompok', 'komposisi', 'grup', 'produk_fokus', 'stock_minimum',
            'kotak', 'pcs', 'dus', 'kubikasi', 'berat', 'isi', 'kemasan',
            'is_active', 'is_lot', 'is_inventori', 'is_beli', 'is_jual',
            'hpp_average', 'hpp_fifo', 'hpp_lifo',
            'kode_akun_harga_pokok', 'kode_akun_penjualan', 'kode_akun_persediaan',
            'kode_akun_pengiriman_beli', 'kode_akun_pengiriman_jual', 'kode_akun_retur_penjualan',
            'min_margin_percent',
        ];
        $infoLainFields = ['kotak', 'pcs', 'dus', 'kubikasi', 'berat', 'isi', 'kemasan'];
        $purchasingFields = ['note_barang', 'notepo'];
        $logistikFields = ['kategori_logistik'];

        $allowedFields = [];
        if ($canFullEdit) {
            $allowedFields = array_merge($allowedFields, $fullFields);
        } elseif ($canInfoLainEdit) {
            $allowedFields = array_merge($allowedFields, $infoLainFields);
        }
        if ($canPurchasingEdit) {
            $allowedFields = array_merge($allowedFields, $purchasingFields);
        }
        if ($canLogistikEdit) {
            $allowedFields = array_merge($allowedFields, $logistikFields);
        }
        $allowedFields = array_values(array_unique($allowedFields));

        $intFields = ['stock_minimum', 'kotak', 'pcs', 'dus'];
        $floatFields = ['kubikasi', 'berat', 'isi', 'kemasan', 'min_margin_percent'];
        $tfFields = ['is_active', 'is_lot', 'is_inventori', 'is_beli', 'is_jual', 'hpp_average', 'hpp_fifo', 'hpp_lifo'];
        $akunFields = [
            'kode_akun_harga_pokok', 'kode_akun_penjualan', 'kode_akun_persediaan',
            'kode_akun_pengiriman_beli', 'kode_akun_pengiriman_jual', 'kode_akun_retur_penjualan',
        ];

        $this->load->model('M_MasterChangeLog');
        $actor = $this->M_MasterChangeLog->web_actor_context();

        $totalRows = 0;
        $updated = 0;
        $inserted = 0;
        $skipped = 0;
        $failed = 0;
        $errors = [];
        $lineNumber = 1;

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $lineNumber++;
            if (!is_array($row)) {
                continue;
            }
            // Lewati baris yang seluruh selnya kosong
            $nonEmptyCells = array_filter($row, function ($v) {
                return trim((string)$v) !== '';
            });
            if (empty($nonEmptyCells)) {
                continue;
            }

            $totalRows++;
            $kodeBarang = trim((string)($row[$kodeIdx] ?? ''));
            if ($kodeBarang === '') {
                $failed++;
                if (count($errors) < 50) {
                    $errors[] = "Baris {$lineNumber}: kode_barang kosong.";
                }
                continue;
            }

            $beforeData = $this->M_Keuangan->master_barang_raw_by_kode($kodeBarang);
            if ($importMode === 'update' && !$beforeData) {
                $failed++;
                if (count($errors) < 50) {
                    $errors[] = "Baris {$lineNumber}: kode_barang '{$kodeBarang}' tidak ditemukan di database.";
                }
                continue;
            }
            if ($importMode === 'create' && $beforeData) {
                $skipped++;
                continue;
            }
            $beforeData = $beforeData ?: [];

            $updateData = [];
            $rowError = null;

            foreach ($headers as $colIdx => $colKey) {
                if ($colKey === '' || $colKey === 'kode_barang') {
                    continue;
                }
                if (!in_array($colKey, $allowedFields, true)) {
                    continue;
                }

                $rawVal = isset($row[$colIdx]) ? trim((string)$row[$colIdx]) : '';
                if ($ignoreEmpty && $rawVal === '') {
                    continue;
                }

                $dbCol = ($colKey === 'bahan_aktif') ? 'bhn_aktif' : $colKey;

                if (in_array($colKey, $intFields, true)) {
                    $normalizedInt = str_replace(',', '.', $rawVal);
                    if ($normalizedInt !== '' && !is_numeric($normalizedInt)) {
                        $rowError = "kolom {$colKey} harus berupa angka";
                        break;
                    }
                    $updateData[$dbCol] = ($normalizedInt === '') ? 0 : (int)round((float)$normalizedInt, 0, PHP_ROUND_HALF_UP);
                } elseif (in_array($colKey, $floatFields, true)) {
                    $normalizedNum = str_replace(',', '.', $rawVal);
                    if ($normalizedNum !== '' && !is_numeric($normalizedNum)) {
                        $rowError = "kolom {$colKey} harus berupa angka desimal";
                        break;
                    }
                    $updateData[$dbCol] = ($normalizedNum === '') ? 0.0 : (float)$normalizedNum;
                } elseif (in_array($colKey, $tfFields, true)) {
                    $upperVal = strtoupper($rawVal);
                    if ($importMode === 'create' && in_array($upperVal, ['0', '1'], true)) {
                        $upperVal = $upperVal === '1' ? 'T' : 'F';
                    }
                    if (!in_array($upperVal, ['T', 'F'], true)) {
                        $rowError = "kolom {$colKey} harus bernilai T atau F";
                        break;
                    }
                    $updateData[$dbCol] = $upperVal;
                } elseif ($colKey === 'note_barang') {
                    $upperVal = strtoupper($rawVal);
                    if ($upperVal !== '' && !in_array($upperVal, ['DEAD_STOCK', 'SLOW_MOVING'], true)) {
                        $rowError = "kolom note_barang hanya boleh DEAD_STOCK, SLOW_MOVING, atau kosong";
                        break;
                    }
                    $updateData[$dbCol] = $upperVal;
                } elseif ($colKey === 'notepo') {
                    $upperVal = strtoupper($rawVal);
                    if ($upperVal !== '' && !in_array($upperVal, ['SP', 'TP'], true)) {
                        $rowError = "kolom notepo hanya boleh SP, TP, atau kosong";
                        break;
                    }
                    $updateData[$dbCol] = $upperVal;
                } elseif ($colKey === 'kategori_logistik') {
                    $upperVal = strtoupper($rawVal);
                    if ($upperVal !== '' && !in_array($upperVal, ['BENIH', 'OBAT_TANPA_LOT', 'OBAT_DENGAN_LOT'], true)) {
                        if ($importMode === 'create') {
                            continue;
                        }
                        $rowError = "kolom kategori_logistik hanya boleh BENIH, OBAT_TANPA_LOT, OBAT_DENGAN_LOT, atau kosong";
                        break;
                    }
                    $updateData[$dbCol] = $upperVal;
                } elseif ($colKey === 'kelompok_dagang') {
                    if ($rawVal !== '' && !$this->M_Keuangan->master_barang_kelompok_dagang_exists($rawVal)) {
                        $rowError = "kelompok_dagang '{$rawVal}' tidak valid";
                        break;
                    }
                    $updateData[$dbCol] = $rawVal;
                } elseif (in_array($colKey, $akunFields, true)) {
                    if ($rawVal !== '' && !$this->M_Keuangan->master_barang_akun_exists($rawVal)) {
                        $rowError = "{$colKey} '{$rawVal}' tidak ditemukan";
                        break;
                    }
                    $updateData[$dbCol] = $rawVal;
                } elseif ($colKey === 'nama_barang' && $rawVal === '') {
                    $rowError = "nama_barang tidak boleh kosong";
                    break;
                } else {
                    $updateData[$dbCol] = $rawVal;
                }
            }

            if ($rowError !== null) {
                $failed++;
                if (count($errors) < 50) {
                    $errors[] = "Baris {$lineNumber} ({$kodeBarang}): {$rowError}.";
                }
                continue;
            }

            // Validasi konsistensi metode HPP jika salah satu kolom HPP ikut diubah
            if (isset($updateData['hpp_average']) || isset($updateData['hpp_fifo']) || isset($updateData['hpp_lifo'])) {
                $hppAvg = $updateData['hpp_average'] ?? ($beforeData['hpp_average'] ?? 'T');
                $hppFifo = $updateData['hpp_fifo'] ?? ($beforeData['hpp_fifo'] ?? 'F');
                $hppLifo = $updateData['hpp_lifo'] ?? ($beforeData['hpp_lifo'] ?? 'F');
                $trueCount = ($hppAvg === 'T' ? 1 : 0) + ($hppFifo === 'T' ? 1 : 0) + ($hppLifo === 'T' ? 1 : 0);
                if ($trueCount !== 1) {
                    $failed++;
                    if (count($errors) < 50) {
                        $errors[] = "Baris {$lineNumber} ({$kodeBarang}): metode HPP (hpp_average/hpp_fifo/hpp_lifo) harus tepat satu yang bernilai T.";
                    }
                    continue;
                }
            }

            if (empty($updateData)) {
                $skipped++;
                continue;
            }

            if ($importMode === 'create') {
                $updateData['kode_barang'] = $kodeBarang;
                if (empty($updateData['nama_barang'])) {
                    $failed++;
                    if (count($errors) < 50) {
                        $errors[] = "Baris {$lineNumber} ({$kodeBarang}): nama_barang wajib diisi.";
                    }
                    continue;
                }
                $accountError = null;
                foreach ($akunFields as $accountField) {
                    if (!empty($updateData[$accountField]) && !$this->M_Keuangan->master_barang_akun_exists($updateData[$accountField])) {
                        $accountError = "{$accountField} '{$updateData[$accountField]}' tidak ditemukan";
                        break;
                    }
                }
                if ($accountError !== null) {
                    $failed++;
                    if (count($errors) < 50) {
                        $errors[] = "Baris {$lineNumber} ({$kodeBarang}): {$accountError}.";
                    }
                    continue;
                }
                $insertData = [];
                foreach ($updateData as $field => $value) {
                    if ($this->db->field_exists($field, 'tbpo_barang')) {
                        $insertData[$field] = $value;
                    }
                }
                if ($this->db->field_exists('kd_suplier', 'tbpo_barang') && !array_key_exists('kd_suplier', $insertData)) {
                    $insertData['kd_suplier'] = '';
                }
                if ($this->db->field_exists('merk_barang', 'tbpo_barang') && !array_key_exists('merk_barang', $insertData)) {
                    $insertData['merk_barang'] = '';
                }
                $dbDebug = $this->db->db_debug;
                $this->db->db_debug = false;
                $insertOk = $this->db->insert('tbpo_barang', $insertData);
                $insertError = $insertOk ? [] : $this->db->error();
                $this->db->db_debug = $dbDebug;

                if ($insertOk) {
                    $inserted++;
                    $newId = (int)$this->db->insert_id();
                    $afterData = $this->M_Keuangan->master_barang_raw_by_id($newId);
                    $this->M_MasterChangeLog->record(array_merge($actor, [
                        'module' => 'master_barang',
                        'action' => 'CREATE',
                        'record_id' => $newId,
                        'record_code' => $kodeBarang,
                        'record_name' => $afterData['nama_barang'] ?? '',
                        'before_data' => null,
                        'after_data' => $afterData,
                        'note' => 'Tambah massal master barang melalui import CSV',
                    ]));
                } else {
                    $failed++;
                    if (count($errors) < 50) {
                        $dbMessage = trim((string)($insertError['message'] ?? ''));
                        $errors[] = "Baris {$lineNumber} ({$kodeBarang}): gagal menyimpan data baru ke database." . ($dbMessage !== '' ? " {$dbMessage}" : '');
                    }
                }
                continue;
            }

            $idBarang = (int)$beforeData['id_barang'];
            $ok = $this->M_Keuangan->master_barang_update_partial($idBarang, $updateData);
            if ($ok) {
                $updated++;
                $afterData = $this->M_Keuangan->master_barang_raw_by_id($idBarang);
                $this->M_MasterChangeLog->record(array_merge($actor, [
                    'module'      => 'master_barang',
                    'action'      => 'UPDATE',
                    'record_id'   => $idBarang,
                    'record_code' => $afterData['kode_barang'] ?? $kodeBarang,
                    'record_name' => $afterData['nama_barang'] ?? ($beforeData['nama_barang'] ?? ''),
                    'before_data' => $beforeData,
                    'after_data'  => $afterData,
                    'note'        => 'Update massal master barang melalui import CSV',
                ]));
            } else {
                $failed++;
                if (count($errors) < 50) {
                    $errors[] = "Baris {$lineNumber} ({$kodeBarang}): gagal menyimpan perubahan ke database.";
                }
            }
        }

        fclose($handle);

        return $this->response_json([
            'status'  => true,
            'message' => $importMode === 'create'
                ? "Proses import CSV selesai. {$inserted} data baru ditambahkan, {$skipped} dilewati, {$failed} gagal."
                : "Proses import CSV selesai. {$updated} data diupdate, {$skipped} dilewati, {$failed} gagal.",
            'summary' => [
                'total_rows' => $totalRows,
                'updated'    => $updated,
                'inserted'   => $inserted,
                'skipped'    => $skipped,
                'failed'     => $failed,
            ],
            'errors'  => $errors,
        ]);
    }

    public function master_customer()
    {
        $data['page_title'] = 'KARISMA';

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/keuangan/master_customer.php', $data);
        $this->load->view('partial/main/footergdg.php');
        $this->load->view('content/keuangan/ajax/ajax_master_customer.php', $data);
    }

    private function master_customer_payload()
    {
        return [
            'kd_customer'         => trim((string)$this->input->post('kd_customer', true)),
            'nama_customer'       => trim((string)$this->input->post('nama_customer', true)),
            'nama_kios'           => trim((string)$this->input->post('nama_kios', true)),
            'alamat_kios'         => trim((string)$this->input->post('alamat_kios', true)),
            'telp1'               => trim((string)$this->input->post('telp1', true)),
            'telp2'               => trim((string)$this->input->post('telp2', true)),
            'regional'            => trim((string)$this->input->post('regional', true)),
            'jam_buka_tutup'      => trim((string)$this->input->post('jam_buka_tutup', true)),
            'karakteristik_kios'  => trim((string)$this->input->post('karakteristik_kios', true)),
        ];
    }

    public function master_customer_list()
    {
        $draw   = (int)$this->input->post('draw');
        $start  = (int)$this->input->post('start');
        $length = (int)$this->input->post('length');
        $searchInput = $this->input->post('search');
        $search = '';
        if (is_array($searchInput) && isset($searchInput['value'])) {
            $search = trim((string)$searchInput['value']);
        }

        if ($length <= 0) {
            $length = 10;
        }

        $rows = $this->M_Keuangan->master_customer_all($length, $start, $search);
        $data = [];

        foreach ($rows as $row) {
            $data[] = [
                'kd_customer'        => $row->kd_customer,
                'nama_customer'      => $row->nama_customer,
                'nama_kios'          => $row->nama_kios,
                'alamat_kios'        => $row->alamat_kios,
                'telp1'              => $row->telp1,
                'telp2'              => $row->telp2,
                'regional'           => $row->regional,
                'jam_buka_tutup'     => $row->jam_buka_tutup,
                'karakteristik_kios' => $row->karakteristik_kios,
                'aksi'               => '<button type="button" class="btn btn-sm btn-warning btn-edit-customer mr-1" data-id="' . (int)$row->id . '"><i class="fas fa-pen"></i></button>
                                          <button type="button" class="btn btn-sm btn-danger btn-delete-customer" data-id="' . (int)$row->id . '" data-nama="' . html_escape($row->nama_customer) . '"><i class="fas fa-trash"></i></button>',
            ];
        }

        $this->response_json([
            'draw'            => $draw,
            'recordsTotal'    => $this->M_Keuangan->master_customer_count_all(),
            'recordsFiltered' => $this->M_Keuangan->master_customer_count_filtered($search),
            'data'            => $data,
        ]);
    }

    public function master_customer_detail()
    {
        $id = (int)$this->input->post('id', true);
        if ($id <= 0) {
            return $this->response_json([
                'status' => false,
                'message' => 'ID tidak valid.',
            ], 422);
        }

        $detail = $this->M_Keuangan->master_customer_by_id($id);
        if (!$detail) {
            return $this->response_json([
                'status' => false,
                'message' => 'Data tidak ditemukan.',
            ], 404);
        }

        $this->response_json([
            'status' => true,
            'data' => $detail,
        ]);
    }

    public function master_customer_store()
    {
        $payload = $this->master_customer_payload();
        if ($payload['kd_customer'] === '' || $payload['nama_customer'] === '') {
            return $this->response_json([
                'status' => false,
                'message' => 'Kode customer dan nama customer wajib diisi.',
            ], 422);
        }

        $ok = $this->M_Keuangan->master_customer_store($payload);

        $this->response_json([
            'status' => (bool)$ok,
            'message' => $ok ? 'Data master customer berhasil disimpan.' : 'Gagal menyimpan data.',
        ], $ok ? 200 : 500);
    }

    public function master_customer_update()
    {
        $id = (int)$this->input->post('id', true);
        if ($id <= 0) {
            return $this->response_json([
                'status' => false,
                'message' => 'ID tidak valid.',
            ], 422);
        }

        $payload = $this->master_customer_payload();
        if ($payload['kd_customer'] === '' || $payload['nama_customer'] === '') {
            return $this->response_json([
                'status' => false,
                'message' => 'Kode customer dan nama customer wajib diisi.',
            ], 422);
        }

        $ok = $this->M_Keuangan->master_customer_update($id, $payload);

        $this->response_json([
            'status' => (bool)$ok,
            'message' => $ok ? 'Data master customer berhasil diupdate.' : 'Gagal update data.',
        ], $ok ? 200 : 500);
    }

    public function master_customer_delete()
    {
        $id = (int)$this->input->post('id', true);
        if ($id <= 0) {
            return $this->response_json([
                'status' => false,
                'message' => 'ID tidak valid.',
            ], 422);
        }

        $ok = $this->M_Keuangan->master_customer_delete($id);

        $this->response_json([
            'status' => (bool)$ok,
            'message' => $ok ? 'Data master customer berhasil dihapus.' : 'Gagal menghapus data.',
        ], $ok ? 200 : 500);
    }

    private function accounting_ajax_response($success, $message, $data = [], $errors = [], $code = 200)
    {
        return $this->response_json([
            'success' => (bool)$success,
            'message' => $message,
            'data' => $success ? $data : null,
            'errors' => $success ? (object)[] : $errors,
            'meta' => [
                'request_id' => uniqid('acct_', true),
                'timestamp' => date('c'),
            ],
        ], $code);
    }

    private function can_access_jurnal()
    {
        $jobdesk = strtoupper(trim((string)$this->session->userdata('jobdesk')));
        $departemen = strtoupper(trim((string)($this->session->userdata('departemen') ?: $this->session->userdata('departement'))));
        $username = strtolower(trim((string)$this->session->userdata('username')));
        $level = (int)$this->session->userdata('lv');

        return $username === 'admin'
            || (bool)$this->session->userdata('is_admin_dashboard')
            || $level >= 99
            || strpos($departemen, 'KEUANGAN') !== false
            || strpos($departemen, 'ACCOUNTING') !== false
            || strpos($departemen, 'FINANCE') !== false
            || in_array($jobdesk, ['ADMIN', 'ADMINKEU', 'ADMINKEUTC', 'KIUKEU', 'ADMIN JURNAL PAJAK', 'MT MANAGER ACCOUNTING & TAX', 'MT MANAGER KEUANGAN', 'MT KADEP KEUANGAN & SALES', 'ACCOUNTING', 'FINANCE'], true);
    }

    private function require_jurnal_access($json = false)
    {
        if ($this->can_access_jurnal()) {
            return true;
        }

        if ($json) {
            $this->accounting_ajax_response(false, 'Akses modul jurnal hanya untuk admin dan keuangan.', null, [
                'code' => 'FORBIDDEN',
                'details' => [],
            ], 403);
            return false;
        }

        show_error('Akses modul jurnal hanya untuk admin dan keuangan.', 403, 'Akses Ditolak');
        return false;
    }

    private function jurnal_payload()
    {
        return [
            'kode_akun' => trim((string)$this->input->post('kode_akun', true)),
            'nama_akun' => trim((string)$this->input->post('nama_akun', true)),
            'id_klasifikasi' => (int)$this->input->post('id_klasifikasi', true),
            'parent_id' => (int)$this->input->post('parent_id', true),
            'saldo_normal' => strtoupper(trim((string)$this->input->post('saldo_normal', true))),
            'tipe_akun' => strtoupper(trim((string)$this->input->post('tipe_akun', true))),
            'tipe_kontrol' => strtoupper(trim((string)$this->input->post('tipe_kontrol', true))),
            'allow_manual_journal' => (int)$this->input->post('allow_manual_journal', true) === 1 ? 1 : 0,
            'is_active' => (int)$this->input->post('is_active', true) === 0 ? 0 : 1,
        ];
    }

    private function validate_jurnal_payload($payload, $id = 0)
    {
        if (!$this->M_Keuangan->accounting_schema_ready()) {
            return 'Schema accounting belum tersedia. Jalankan SQL migration modul jurnal terlebih dahulu.';
        }

        if ($payload['kode_akun'] === '' || $payload['nama_akun'] === '') {
            return 'Kode akun dan nama akun wajib diisi.';
        }

        if ($payload['id_klasifikasi'] <= 0 || !$this->M_Keuangan->accounting_klasifikasi_by_id($payload['id_klasifikasi'])) {
            return 'Klasifikasi akun wajib dipilih.';
        }

        if (!$this->M_Keuangan->accounting_saldo_normal_by_code($payload['saldo_normal'])) {
            return 'Saldo normal tidak valid.';
        }

        if (!in_array($payload['tipe_akun'], ['HEADER', 'POSTING'], true)) {
            return 'Tipe akun tidak valid.';
        }

        if (!$this->M_Keuangan->accounting_tipe_kontrol_by_code($payload['tipe_kontrol'])) {
            return 'Tipe kontrol tidak valid.';
        }

        if ($this->M_Keuangan->accounting_account_by_code($payload['kode_akun'], $id)) {
            return 'Kode akun sudah digunakan.';
        }

        if ($payload['parent_id'] > 0) {
            if ((int)$payload['parent_id'] === (int)$id) {
                return 'Akun tidak boleh menjadi parent bagi dirinya sendiri.';
            }

            $parent = $this->M_Keuangan->accounting_account_by_id($payload['parent_id']);
            if (!$parent) {
                return 'Parent akun tidak ditemukan.';
            }

            if ($parent->tipe_akun !== 'HEADER') {
                return 'Parent akun harus bertipe HEADER.';
            }
        }

        if ($id > 0 && $payload['tipe_akun'] === 'POSTING' && $this->M_Keuangan->accounting_account_has_children($id)) {
            return 'Akun yang memiliki child account harus bertipe HEADER.';
        }

        return '';
    }

    private function accounting_support_cards()
    {
        return [
            [
                'key' => 'klasifikasi',
                'title' => 'Klasifikasi',
                'icon' => 'fas fa-layer-group',
                'description' => 'Kelola kelompok laporan dan saldo normal dasar akun.',
            ],
            [
                'key' => 'saldo-normal',
                'title' => 'Saldo Normal',
                'icon' => 'fas fa-balance-scale',
                'description' => 'Kelola master DEBIT/KREDIT yang dipakai akun.',
            ],
            [
                'key' => 'tipe-kontrol',
                'title' => 'Tipe Kontrol',
                'icon' => 'fas fa-sliders-h',
                'description' => 'Kelola fungsi bisnis akun seperti kas, bank, piutang, dan hutang.',
            ],
            [
                'key' => 'parent-subclass',
                'title' => 'Parent / Subclass',
                'icon' => 'fas fa-sitemap',
                'description' => 'Kelola akun HEADER sebagai parent/subclass.',
            ],
        ];
    }

    public function jurnal()
    {
        if (!$this->require_jurnal_access()) {
            return;
        }

        $data['page_title'] = 'KARISMA - JURNAL';
        $data['schema_ready'] = $this->M_Keuangan->accounting_schema_ready();
        $data['support_schema_ready'] = $this->M_Keuangan->accounting_support_schema_ready();
        $data['klasifikasi_options'] = $this->M_Keuangan->accounting_klasifikasi_options();
        $data['saldo_normal_options'] = $this->M_Keuangan->accounting_saldo_normal_options();
        $data['tipe_kontrol_options'] = $this->M_Keuangan->accounting_tipe_kontrol_options();
        $data['support_cards'] = $this->accounting_support_cards();
        $data['summary'] = $this->M_Keuangan->accounting_account_summary();
        $data['fiscal_periods'] = $data['schema_ready'] ? $this->accounting_service->fiscal_period_rows('', 18) : [];
        $data['closing_schema_ready'] = $this->closing_service->schema_ready();
        $data['closing_rows'] = $data['closing_schema_ready'] ? $this->closing_service->closing_rows(36) : [];
        $data['reopen_rows'] = $data['closing_schema_ready'] ? $this->closing_service->reopen_rows(36) : [];

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/keuangan/jurnal.php', $data);
        $this->load->view('partial/main/footergdg.php');
        $this->load->view('content/keuangan/ajax/ajax_jurnal.php', $data);
    }

    public function jurnal_pembelian()
    {
        if (!$this->require_jurnal_access()) {
            return;
        }

        $data['page_title'] = 'KARISMA - JURNAL PEMBELIAN';
        $data['schema_ready'] = $this->M_Keuangan->accounting_schema_ready();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/keuangan/jurnal_pembelian.php', $data);
        $this->load->view('partial/main/footergdg.php');
    }

    public function jurnal_penjualan()
    {
        if (!$this->require_jurnal_access()) {
            return;
        }

        $data['page_title'] = 'KARISMA - JURNAL PENJUALAN';
        $data['schema_ready'] = $this->M_Keuangan->accounting_schema_ready();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/keuangan/jurnal_penjualan.php', $data);
        $this->load->view('partial/main/footergdg.php');
    }

    public function jurnal_pembayaran()
    {
        if (!$this->require_jurnal_access()) {
            return;
        }

        $data['page_title'] = 'KARISMA - JURNAL PEMBAYARAN';
        $data['schema_ready'] = $this->M_Keuangan->accounting_schema_ready();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/keuangan/jurnal_pembayaran.php', $data);
        $this->load->view('partial/main/footergdg.php');
    }

    public function jurnal_retur_penjualan()
    {
        if (!$this->require_jurnal_access()) {
            return;
        }

        $data['page_title'] = 'KARISMA - JURNAL RETUR PENJUALAN';
        $data['schema_ready'] = $this->M_Keuangan->accounting_schema_ready();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/keuangan/jurnal_retur_penjualan.php', $data);
        $this->load->view('partial/main/footergdg.php');
    }

    public function jurnal_retur_pembelian()
    {
        if (!$this->require_jurnal_access()) {
            return;
        }

        $data['page_title'] = 'KARISMA - JURNAL RETUR PEMBELIAN';
        $data['schema_ready'] = $this->M_Keuangan->accounting_schema_ready();
        $data['journal_title'] = 'Jurnal Retur Pembelian';
        $data['journal_list_title'] = 'Daftar Jurnal Retur';
        $data['journal_info'] = 'Klik baris untuk melihat jurnal retur pembelian.';
        $data['journal_search_placeholder'] = 'Cari retur, LPB, supplier...';
        $data['journal_list_endpoint'] = 'purchase-return-list';
        $data['journal_columns'] = ['Referensi', 'Tanggal', 'LPB', 'Supplier', 'Kurs', 'Nilai'];
        $data['journal_row_type'] = 'purchase_return';

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/keuangan/jurnal_pembelian_related.php', $data);
        $this->load->view('partial/main/footergdg.php');
    }

    public function jurnal_pelunasan_utang()
    {
        if (!$this->require_jurnal_access()) {
            return;
        }

        $data['page_title'] = 'KARISMA - JURNAL PELUNASAN UTANG';
        $data['schema_ready'] = $this->M_Keuangan->accounting_schema_ready();
        $data['journal_title'] = 'Jurnal Pelunasan Utang Perusahaan';
        $data['journal_list_title'] = 'Daftar Jurnal Pelunasan Utang Perusahaan';
        $data['journal_info'] = 'Klik baris untuk melihat detail jurnal pembayaran supplier dan potong hutang.';
        $data['journal_search_placeholder'] = 'Cari nomor bayar, supplier, keterangan...';
        $data['journal_list_endpoint'] = 'supplier-payment-list';
        $data['journal_columns'] = ['Referensi', 'Tanggal', 'Jenis', 'Supplier', 'Kurs', 'Nilai'];
        $data['journal_row_type'] = 'supplier_payment';

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/keuangan/jurnal_pembelian_related.php', $data);
        $this->load->view('partial/main/footergdg.php');
    }

    public function menu_pembelian()
    {
        if (!$this->require_jurnal_access()) {
            return;
        }

        $data['page_title'] = 'KARISMA - MENU PEMBELIAN';
        $data['schema_ready'] = $this->M_Keuangan->accounting_schema_ready();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/keuangan/menu_pembelian.php', $data);
        $this->load->view('partial/main/footergdg.php');
    }

    public function menu_penjualan()
    {
        if (!$this->require_jurnal_access()) {
            return;
        }

        $data['page_title'] = 'KARISMA - MENU PENJUALAN';
        $data['schema_ready'] = $this->M_Keuangan->accounting_schema_ready();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/keuangan/menu_penjualan.php', $data);
        $this->load->view('partial/main/footergdg.php');
    }

    public function jurnal_neraca()
    {
        $this->jurnal_financial_report('neraca');
    }

    public function jurnal_laba_rugi()
    {
        $this->jurnal_financial_report('laba_rugi');
    }

    private function jurnal_financial_report($type)
    {
        if (!$this->require_jurnal_access()) {
            return;
        }

        $type = $type === 'laba_rugi' ? 'laba_rugi' : 'neraca';
        $periodRows = $this->accounting_service->fiscal_period_rows('', 60);
        $periodFilterProvided = $this->input->get('id_periode', true) !== null;
        $selectedPeriodId = (int)$this->input->get('id_periode', true);
        $selectedPeriod = null;
        foreach ($periodRows as $periodRow) {
            if ($selectedPeriodId > 0 && (int)$periodRow->id_periode === $selectedPeriodId) {
                $selectedPeriod = $periodRow;
                break;
            }
        }
        if (!$selectedPeriod && !$periodFilterProvided) {
            foreach ($periodRows as $periodRow) {
                if ($periodRow->status === 'OPEN') {
                    $selectedPeriod = $periodRow;
                    $selectedPeriodId = (int)$periodRow->id_periode;
                    break;
                }
            }
        }

        $dateTo = trim((string)$this->input->get('date_to', true));
        $dateFrom = trim((string)$this->input->get('date_from', true));
        $hasExplicitDates = $this->valid_report_date($dateFrom) && $this->valid_report_date($dateTo);
        if ($selectedPeriod) {
            $dateFrom = $selectedPeriod->tanggal_mulai;
            $dateTo = $selectedPeriod->tanggal_selesai;
        } elseif (!$this->valid_report_date($dateTo)) {
            $dateTo = date('Y-m-d');
        }
        if (!$this->valid_report_date($dateFrom)) {
            $dateFrom = $type === 'laba_rugi' ? date('Y-m-01', strtotime($dateTo)) : date('Y-01-01', strtotime($dateTo));
        }

        $accountGroup = strtoupper(trim((string)$this->input->get('account_group', true)));
        if (!in_array($accountGroup, ['A', 'Q', 'ALL'], true)) {
            $accountGroup = 'ALL';
        }
        $filterGroup = $accountGroup === 'ALL' ? '' : $accountGroup;

        $schemaReady = $this->M_Keuangan->accounting_schema_ready() && $this->M_Keuangan->accounting_journal_schema_ready();
        $rows = $schemaReady ? $this->accounting_service->reports($type, $dateFrom, $dateTo, 0, $filterGroup) : [];
        $incomeRows = $schemaReady ? $this->accounting_service->reports('laba_rugi', $dateFrom, $dateTo, 0, $filterGroup) : [];
        $prepared = $type === 'laba_rugi'
            ? $this->prepare_income_statement($rows)
            : $this->prepare_balance_sheet($rows, $incomeRows);

        if ($accountGroup !== 'ALL') {
            $prepared['audit_notes'][] = 'Filter aktif: Menampilkan data transaksi dan akun terkait kelompok ' . $accountGroup . ' (termasuk piutang, persediaan, dan hutang terkait transaksi kelompok ini).';
        }

        $data['page_title'] = $type === 'laba_rugi' ? 'KARISMA - LABA RUGI' : 'KARISMA - NERACA';
        $data['report_type'] = $type;
        $data['report_title'] = $type === 'laba_rugi' ? 'Laporan Laba Rugi' : 'Laporan Neraca';
        $data['date_from'] = $dateFrom;
        $data['date_to'] = $dateTo;
        $data['account_group'] = $accountGroup;
        $data['fiscal_periods'] = $periodRows;
        $data['selected_period_id'] = $selectedPeriodId;
        $data['selected_period'] = $selectedPeriod;
        $data['schema_ready'] = $schemaReady;
        $data['sections'] = $prepared['sections'];
        $data['totals'] = $prepared['totals'];
        $data['audit_notes'] = $prepared['audit_notes'];

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/keuangan/jurnal_laporan.php', $data);
        $this->load->view('partial/main/footergdg.php');
    }

    private function valid_report_date($date)
    {
        $date = trim((string)$date);
        if ($date === '') {
            return false;
        }
        $parsed = DateTime::createFromFormat('Y-m-d', $date);
        return $parsed && $parsed->format('Y-m-d') === $date;
    }

    private function prepare_income_statement($rows)
    {
        $sections = $this->group_financial_rows($rows);
        $totalRevenue = 0.0;
        $totalCost = 0.0;
        $totalOperatingExpense = 0.0;
        $totalOtherRevenue = 0.0;
        $totalOtherExpense = 0.0;

        foreach ($sections as $section) {
            $name = strtolower($section['name']);
            $code = (string)($section['code'] ?? '');
            $amount = (float)$section['total'];

            if ($code === '5' || strpos($name, 'harga pokok') !== false || strpos($name, 'atas pendapatan') !== false || strpos($name, 'hpp') !== false || strpos($name, 'cost of revenue') !== false) {
                $totalCost += $amount;
            } elseif ($code === '8' || strpos($name, 'pendapatan lain') !== false || strpos($name, 'other revenue') !== false) {
                $totalOtherRevenue += $amount;
            } elseif ($code === '7' || $code === '9' || strpos($name, 'beban lain') !== false || strpos($name, 'non operasional') !== false || strpos($name, 'other expense') !== false) {
                $totalOtherExpense += $amount;
            } elseif ($code === '4' || strpos($name, 'penjualan') !== false || (strpos($name, 'pendapatan') !== false && strpos($name, 'biaya') === false && strpos($name, 'non') === false)) {
                $totalRevenue += $amount;
            } else {
                $totalOperatingExpense += $amount;
            }
        }

        $grossProfit = $totalRevenue - $totalCost;
        $operatingProfit = $grossProfit - $totalOperatingExpense;
        $netIncome = $operatingProfit + $totalOtherRevenue - $totalOtherExpense;

        return [
            'sections' => $sections,
            'totals' => [
                'total_revenue' => $totalRevenue,
                'total_cost' => $totalCost,
                'gross_profit' => $grossProfit,
                'total_operating_expense' => $totalOperatingExpense,
                'operating_profit' => $operatingProfit,
                'total_other_revenue' => $totalOtherRevenue,
                'total_other_expense' => $totalOtherExpense,
                'net_income' => $netIncome,
            ],
            'audit_notes' => [
                'Laporan membaca jurnal berstatus POSTED pada rentang periode yang dipilih.',
                'Akun bersaldo normal KREDIT dihitung kredit dikurangi debit; akun DEBIT dihitung debit dikurangi kredit.',
                'Laba bersih dihitung dari pendapatan dikurangi beban sesuai klasifikasi akun laba rugi.',
            ],
        ];
    }

    private function prepare_balance_sheet($balanceRows, $incomeRows)
    {
        $sections = $this->group_financial_rows($balanceRows);
        $income = $this->prepare_income_statement($incomeRows);
        $netIncome = (float)$income['totals']['net_income'];

        $asset = 0.0;
        $liability = 0.0;
        $equity = 0.0;
        $equityIndex = null;

        foreach ($sections as $index => $section) {
            $name = strtolower($section['name']);
            $code = (string)($section['code'] ?? '');
            $codePrefix = substr($code, 0, 1);
            $amount = (float)$section['total'];
            if ($codePrefix === '1' || strpos($name, 'harta') !== false || strpos($name, 'asset') !== false) {
                $asset += $amount;
            } elseif ($codePrefix === '2' || strpos($name, 'kewajiban') !== false || strpos($name, 'liabilit') !== false || strpos($name, 'hutang') !== false) {
                $liability += $amount;
            } elseif ($codePrefix === '3' || strpos($name, 'modal') !== false || strpos($name, 'equity') !== false || strpos($name, 'ekuitas') !== false) {
                $equity += $amount;
                $equityIndex = $index;
            }
        }

        if ($equityIndex === null) {
            $sections[] = [
                'name' => 'Modal / Ekuitas',
                'code' => '3',
                'alias' => 'Equity',
                'normal_balance' => 'KREDIT',
                'rows' => [],
                'debit' => 0.0,
                'kredit' => 0.0,
                'total' => 0.0,
            ];
            $equityIndex = count($sections) - 1;
        }

        $debit_val = 0.0;
        $kredit_val = 0.0;
        if ($netIncome >= 0) {
            $kredit_val = $netIncome;
        } else {
            $debit_val = abs($netIncome);
        }

        $sections[$equityIndex]['rows'][] = [
            'kode_akun' => '32020',
            'nama_akun' => 'Laba Tahun Berjalan',
            'saldo_normal' => 'KREDIT',
            'debit' => $debit_val,
            'kredit' => $kredit_val,
            'amount' => $netIncome,
            'is_summary' => true,
        ];
        $sections[$equityIndex]['debit'] = (float)$sections[$equityIndex]['debit'] + $debit_val;
        $sections[$equityIndex]['kredit'] = (float)$sections[$equityIndex]['kredit'] + $kredit_val;
        $sections[$equityIndex]['total'] = (float)$sections[$equityIndex]['total'] + $netIncome;
        $equity += $netIncome;

        $liabilityEquity = $liability + $equity;
        $difference = $asset - $liabilityEquity;

        return [
            'sections' => $sections,
            'totals' => [
                'asset' => $asset,
                'liability' => $liability,
                'equity' => $equity,
                'liability_equity' => $liabilityEquity,
                'difference' => $difference,
                'net_income' => $netIncome,
            ],
            'audit_notes' => [
                'Neraca membaca seluruh jurnal POSTED sampai tanggal akhir/cut-off.',
                'Laba/Rugi Berjalan ditambahkan ke ekuitas agar persamaan Aset = Kewajiban + Ekuitas dapat diaudit sebelum closing.',
                'Selisih neraca idealnya 0,00; jika tidak, periksa mapping klasifikasi, saldo normal, atau jurnal yang belum POSTED.',
            ],
        ];
    }

    private function group_financial_rows($rows)
    {
        $sections = [];
        foreach ($rows as $row) {
            $name = trim((string)($row->nama_klasifikasi ?? 'Tanpa Klasifikasi'));
            if ($name === '') {
                $name = 'Tanpa Klasifikasi';
            }
            if (!isset($sections[$name])) {
                $sections[$name] = [
                    'name' => $name,
                    'code' => trim((string)($row->kode_klasifikasi ?? '')),
                    'alias' => trim((string)($row->alias_klasifikasi ?? '')),
                    'normal_balance' => strtoupper(trim((string)($row->klasifikasi_saldo_normal ?? $row->saldo_normal ?? ''))),
                    'rows' => [],
                    'debit' => 0.0,
                    'kredit' => 0.0,
                    'total' => 0.0,
                ];
            }

            $debit = (float)($row->debit ?? 0);
            $kredit = (float)($row->kredit ?? 0);
            $amount = $this->financial_row_amount($row);
            $sections[$name]['debit'] += $debit;
            $sections[$name]['kredit'] += $kredit;
            $sections[$name]['total'] += $amount;
            $sections[$name]['rows'][] = [
                'kode_akun' => trim((string)($row->kode_akun ?? '')),
                'nama_akun' => trim((string)($row->nama_akun ?? '')),
                'saldo_normal' => strtoupper(trim((string)($row->saldo_normal ?? ''))),
                'debit' => $debit,
                'kredit' => $kredit,
                'amount' => $amount,
                'is_summary' => false,
            ];
        }

        return array_values($sections);
    }

    private function financial_row_amount($row)
    {
        $debit = (float)($row->debit ?? 0);
        $kredit = (float)($row->kredit ?? 0);
        $saldoNormalAkun = strtoupper(trim((string)($row->saldo_normal ?? '')));
        $saldoNormalKlasifikasi = strtoupper(trim((string)($row->klasifikasi_saldo_normal ?? $saldoNormalAkun ?: 'DEBIT')));

        // Klasifikasi KREDIT (seperti Pendapatan, Modal, Kewajiban):
        // Total = Kredit - Debit (sehingga akun Contra seperti Potongan Penjualan [Debit] menjadi bernilai negatif/mengurangi).
        // Klasifikasi DEBIT (seperti Harta, Beban):
        // Total = Debit - Kredit.
        return $saldoNormalKlasifikasi === 'KREDIT' ? ($kredit - $debit) : ($debit - $kredit);
    }

    public function jurnal_list()
    {
        if (!$this->require_jurnal_access(true)) {
            return;
        }

        if (!$this->M_Keuangan->accounting_schema_ready()) {
            return $this->accounting_ajax_response(false, 'Schema accounting belum tersedia.', null, [
                'code' => 'SCHEMA_NOT_READY',
                'details' => [],
            ], 409);
        }

        $search = trim((string)$this->input->post('search', true));
        $klasifikasiId = (int)$this->input->post('id_klasifikasi', true);
        $rows = $this->M_Keuangan->accounting_accounts($search, $klasifikasiId);

        return $this->accounting_ajax_response(true, 'Data akun berhasil dimuat.', [
            'rows' => $rows,
            'summary' => $this->M_Keuangan->accounting_account_summary(),
            'klasifikasi_options' => $this->M_Keuangan->accounting_klasifikasi_options(),
            'saldo_normal_options' => $this->M_Keuangan->accounting_saldo_normal_options(),
            'tipe_kontrol_options' => $this->M_Keuangan->accounting_tipe_kontrol_options(),
        ]);
    }

    public function jurnal_detail()
    {
        if (!$this->require_jurnal_access(true)) {
            return;
        }

        $id = (int)$this->input->post('id', true);
        $row = $id > 0 ? $this->M_Keuangan->accounting_account_by_id($id) : null;
        if (!$row) {
            return $this->accounting_ajax_response(false, 'Data akun tidak ditemukan.', null, [
                'code' => 'ACCOUNT_NOT_FOUND',
                'details' => [],
            ], 404);
        }

        return $this->accounting_ajax_response(true, 'Detail akun berhasil dimuat.', ['row' => $row]);
    }

    public function jurnal_account_journal()
    {
        if (!$this->require_jurnal_access(true)) {
            return;
        }

        if (!$this->M_Keuangan->accounting_schema_ready()) {
            return $this->accounting_ajax_response(false, 'Schema accounting belum tersedia.', null, [
                'code' => 'SCHEMA_NOT_READY',
                'details' => [],
            ], 409);
        }

        $id = (int)$this->input->post('id_akun', true);
        $row = $id > 0 ? $this->M_Keuangan->accounting_account_by_id($id) : null;
        if (!$row) {
            return $this->accounting_ajax_response(false, 'Data akun tidak ditemukan.', null, [
                'code' => 'ACCOUNT_NOT_FOUND',
                'details' => [],
            ], 404);
        }

        return $this->accounting_ajax_response(true, 'Data jurnal akun berhasil dimuat.', [
            'account' => $row,
            'rows' => $this->M_Keuangan->accounting_account_journal_rows($id),
            'journal_schema_ready' => $this->M_Keuangan->accounting_journal_schema_ready(),
        ]);
    }

    public function jurnal_sales_list()
    {
        if (!$this->require_jurnal_access(true)) {
            return;
        }

        $this->load->model('M_Journal');
        if (!$this->M_Journal->accounting_journal_schema_ready()) {
            return $this->accounting_ajax_response(false, 'Schema jurnal accounting belum tersedia.', null, [
                'code' => 'SCHEMA_NOT_READY',
                'details' => [],
            ], 409);
        }

        $search = trim((string)$this->input->post('search', true));
        return $this->accounting_ajax_response(true, 'Daftar jurnal penjualan berhasil dimuat.', [
            'rows' => $this->M_Journal->accounting_sales_journal_rows($search, 150),
        ]);
    }

    public function jurnal_sales_report_data()
    {
        if (!$this->require_jurnal_access(true)) {
            return;
        }

        $this->load->model('M_Journal');
        if (!$this->M_Journal->accounting_journal_schema_ready()) {
            return $this->accounting_ajax_response(false, 'Schema jurnal accounting belum tersedia.', null, [
                'code' => 'SCHEMA_NOT_READY',
                'details' => [],
            ], 409);
        }

        $start_date = trim((string)$this->input->post('start_date', true));
        $end_date = trim((string)$this->input->post('end_date', true));
        $keteranganJurnal = trim((string)$this->input->post('keterangan_jurnal', true));
        $nomorJurnal = trim((string)$this->input->post('nomor_jurnal', true));

        // Basic validation if dates are empty, maybe default to current month
        if (empty($start_date)) {
            $start_date = date('Y-m-01');
        }
        if (empty($end_date)) {
            $end_date = date('Y-m-t');
        }

        return $this->accounting_ajax_response(true, 'Data laporan jurnal penjualan berhasil dimuat.', [
            'data' => $this->M_Journal->accounting_sales_journal_report($start_date, $end_date, $keteranganJurnal, $nomorJurnal),
            'start_date' => $start_date,
            'end_date' => $end_date
        ]);
    }

    /**
     * Endpoint data laporan Jurnal Potongan Penjualan.
     */
    public function jurnal_sales_discount_report_data()
    {
        if (!$this->require_jurnal_access(true)) {
            return;
        }

        $this->load->model('M_Journal');
        if (!$this->M_Journal->accounting_journal_schema_ready()) {
            return $this->accounting_ajax_response(false, 'Schema jurnal accounting belum tersedia.', null, [
                'code' => 'SCHEMA_NOT_READY',
                'details' => [],
            ], 409);
        }

        $start_date = trim((string)$this->input->post('start_date', true));
        $end_date = trim((string)$this->input->post('end_date', true));
        $keteranganJurnal = trim((string)$this->input->post('keterangan_jurnal', true));
        $nomorJurnal = trim((string)$this->input->post('nomor_jurnal', true));

        if (empty($start_date)) {
            $start_date = date('Y-m-01');
        }
        if (empty($end_date)) {
            $end_date = date('Y-m-t');
        }

        return $this->accounting_ajax_response(true, 'Data laporan jurnal potongan penjualan berhasil dimuat.', [
            'data' => $this->M_Journal->accounting_sales_discount_journal_report($start_date, $end_date, $keteranganJurnal, $nomorJurnal),
            'start_date' => $start_date,
            'end_date' => $end_date
        ]);
    }

    public function jurnal_payment_list()
    {
        if (!$this->require_jurnal_access(true)) {
            return;
        }

        $this->load->model('M_Journal');
        if (!$this->M_Journal->accounting_journal_schema_ready()) {
            return $this->accounting_ajax_response(false, 'Schema jurnal accounting belum tersedia.', null, [
                'code' => 'SCHEMA_NOT_READY',
                'details' => [],
            ], 409);
        }

        $search = trim((string)$this->input->post('search', true));
        return $this->accounting_ajax_response(true, 'Daftar jurnal pembayaran berhasil dimuat.', [
            'rows' => $this->M_Journal->accounting_payment_journal_rows($search, 150),
        ]);
    }

    public function jurnal_retur_list()
    {
        if (!$this->require_jurnal_access(true)) {
            return;
        }

        $this->load->model('M_Journal');
        if (!$this->M_Journal->accounting_journal_schema_ready()) {
            return $this->accounting_ajax_response(false, 'Schema jurnal accounting belum tersedia.', null, [
                'code' => 'SCHEMA_NOT_READY',
                'details' => [],
            ], 409);
        }

        $search = trim((string)$this->input->post('search', true));
        return $this->accounting_ajax_response(true, 'Daftar jurnal retur berhasil dimuat.', [
            'rows' => $this->M_Journal->accounting_retur_journal_rows($search, 150),
        ]);
    }

    public function jurnal_purchase_return_list()
    {
        if (!$this->require_jurnal_access(true)) {
            return;
        }

        $this->load->model('M_Journal');
        if (!$this->M_Journal->accounting_journal_schema_ready()) {
            return $this->accounting_ajax_response(false, 'Schema jurnal accounting belum tersedia.', null, [
                'code' => 'SCHEMA_NOT_READY',
                'details' => [],
            ], 409);
        }

        $search = trim((string)$this->input->post('search', true));
        return $this->accounting_ajax_response(true, 'Daftar jurnal retur pembelian berhasil dimuat.', [
            'rows' => $this->M_Journal->accounting_purchase_return_journal_rows($search, 150),
        ]);
    }

    public function jurnal_supplier_payment_list()
    {
        if (!$this->require_jurnal_access(true)) {
            return;
        }

        $this->load->model('M_Journal');
        if (!$this->M_Journal->accounting_journal_schema_ready()) {
            return $this->accounting_ajax_response(false, 'Schema jurnal accounting belum tersedia.', null, [
                'code' => 'SCHEMA_NOT_READY',
                'details' => [],
            ], 409);
        }

        $search = trim((string)$this->input->post('search', true));
        return $this->accounting_ajax_response(true, 'Daftar jurnal pelunasan utang berhasil dimuat.', [
            'rows' => $this->M_Journal->accounting_supplier_payment_journal_rows($search, 150),
        ]);
    }

    public function jurnal_purchase_list()
    {
        if (!$this->require_jurnal_access(true)) {
            return;
        }

        if (!$this->M_Keuangan->accounting_journal_schema_ready()) {
            return $this->accounting_ajax_response(false, 'Schema jurnal accounting belum tersedia.', null, [
                'code' => 'SCHEMA_NOT_READY',
                'details' => [],
            ], 409);
        }

        $search = trim((string)$this->input->post('search', true));
        return $this->accounting_ajax_response(true, 'Daftar jurnal pembelian berhasil dimuat.', [
            'rows' => $this->M_Keuangan->accounting_purchase_journal_rows($search, 150),
        ]);
    }

    public function jurnal_sales_detail()
    {
        if (!$this->require_jurnal_access(true)) {
            return;
        }

        $this->load->model('M_Journal');
        $id = (int)$this->input->post('id_jurnal', true);
        $detail = $id > 0 ? $this->M_Journal->accounting_sales_journal_detail($id) : null;
        if (!$detail) {
            return $this->accounting_ajax_response(false, 'Jurnal penjualan tidak ditemukan.', null, [
                'code' => 'JOURNAL_NOT_FOUND',
                'details' => [],
            ], 404);
        }

        return $this->accounting_ajax_response(true, 'Detail jurnal penjualan berhasil dimuat.', $detail);
    }

    public function jurnal_purchase_detail()
    {
        if (!$this->require_jurnal_access(true)) {
            return;
        }

        $id = (int)$this->input->post('id_jurnal', true);
        $detail = $id > 0 ? $this->M_Keuangan->accounting_purchase_journal_detail($id) : null;
        if (!$detail) {
            return $this->accounting_ajax_response(false, 'Jurnal pembelian tidak ditemukan.', null, [
                'code' => 'JOURNAL_NOT_FOUND',
                'details' => [],
            ], 404);
        }

        return $this->accounting_ajax_response(true, 'Detail jurnal pembelian berhasil dimuat.', $detail);
    }

    public function jurnal_general_detail()
    {
        if (!$this->require_jurnal_access(true)) {
            return;
        }

        $this->load->model('M_Journal');
        $id = (int)$this->input->post('id_jurnal', true);
        $detail = $id > 0 ? $this->M_Journal->accounting_journal_detail_with_accounts($id) : null;
        if (!$detail) {
            return $this->accounting_ajax_response(false, 'Jurnal tidak ditemukan.', null, [
                'code' => 'JOURNAL_NOT_FOUND',
                'details' => [],
            ], 404);
        }

        return $this->accounting_ajax_response(true, 'Detail jurnal berhasil dimuat.', $detail);
    }

    public function jurnal_period_store()
    {
        if (!$this->require_jurnal_access(true)) {
            return;
        }

        $result = $this->accounting_service->save_fiscal_period([
            'id_periode' => (int)$this->input->post('id_periode', true),
            'kode_periode' => trim((string)$this->input->post('kode_periode', true)),
            'nama_periode' => trim((string)$this->input->post('nama_periode', true)),
            'tanggal_mulai' => trim((string)$this->input->post('tanggal_mulai', true)),
            'tanggal_selesai' => trim((string)$this->input->post('tanggal_selesai', true)),
            'reason' => trim((string)$this->input->post('reason', true)),
        ], (int)$this->session->userdata('id') ?: null);

        return $this->accounting_ajax_response(
            (bool)$result['success'],
            $result['message'],
            $result['data'],
            $result['errors'],
            $result['success'] ? 201 : 422
        );
    }

    public function jurnal_period_action()
    {
        if (!$this->require_jurnal_access(true)) {
            return;
        }

        $result = $this->accounting_service->change_fiscal_period_status(
            (int)$this->input->post('id_periode', true),
            trim((string)$this->input->post('action', true)),
            trim((string)$this->input->post('reason', true)),
            (int)$this->session->userdata('id') ?: null
        );

        return $this->accounting_ajax_response(
            (bool)$result['success'],
            $result['message'],
            $result['data'],
            $result['errors'],
            $result['success'] ? 200 : 422
        );
    }

    private function can_approve_reopen($level)
    {
        $jobdesk = strtoupper(trim((string)$this->session->userdata('jobdesk')));
        $username = strtolower(trim((string)$this->session->userdata('username')));
        if ($username === 'admin' || (bool)$this->session->userdata('is_admin_dashboard')) {
            return true;
        }
        if ($level === 'MANAGER') {
            return in_array($jobdesk, ['MANAGERKEU', 'MANAGER ACCOUNTING', 'KEPALA ACCOUNTING', 'MT MANAGER ACCOUNTING & TAX', 'MT MANAGER KEUANGAN', 'MT KADEP KEUANGAN & SALES'], true);
        }
        return $level === 'DIRECTOR' && in_array($jobdesk, ['DIREKTUR', 'DIRECTOR', 'DIREKSI', 'MT DIREKTUR OPERASIONAL'], true);
    }

    private function can_approve_closing()
    {
        $jobdesk = strtoupper(trim((string)$this->session->userdata('jobdesk')));
        $username = strtolower(trim((string)$this->session->userdata('username')));
        return $username === 'admin'
            || (bool)$this->session->userdata('is_admin_dashboard')
            || in_array($jobdesk, ['MANAGERKEU', 'MANAGER ACCOUNTING', 'KEPALA ACCOUNTING', 'MT MANAGER ACCOUNTING & TAX', 'MT MANAGER KEUANGAN', 'MT KADEP KEUANGAN & SALES'], true);
    }

    private function is_closing_superuser()
    {
        return strtolower(trim((string)$this->session->userdata('username'))) === 'admin'
            || (bool)$this->session->userdata('is_admin_dashboard');
    }

    public function jurnal_closing_request()
    {
        if (!$this->require_jurnal_access(true)) return;
        $result = $this->closing_service->request_closing(
            (int)$this->input->post('id_periode', true),
            trim((string)$this->input->post('closing_type', true)),
            trim((string)$this->input->post('notes', true)),
            (int)$this->session->userdata('id')
        );
        return $this->accounting_ajax_response((bool)$result['success'], $result['message'], $result['data'], $result['errors'], $result['success'] ? 201 : 422);
    }

    public function jurnal_closing_approve()
    {
        if (!$this->require_jurnal_access(true)) return;
        if (!$this->can_approve_closing()) {
            return $this->accounting_ajax_response(false, 'Tutup buku hanya dapat disetujui oleh Manager Accounting atau admin berwenang.', null, ['FORBIDDEN_CLOSING_APPROVAL'], 403);
        }
        $result = $this->closing_service->approve_and_execute(
            (int)$this->input->post('id_closing', true),
            (int)$this->session->userdata('id'),
            $this->is_closing_superuser()
        );
        return $this->accounting_ajax_response((bool)$result['success'], $result['message'], $result['data'], $result['errors'], $result['success'] ? 200 : 422);
    }

    public function jurnal_closing_validate()
    {
        if (!$this->require_jurnal_access(true)) return;
        $result = $this->closing_service->run_validation(
            (int)$this->input->post('id_closing', true),
            (int)$this->session->userdata('id')
        );
        return $this->accounting_ajax_response((bool)$result['success'], $result['message'], $result['data'], $result['errors'], $result['success'] ? 200 : 422);
    }

    public function jurnal_reopen_request()
    {
        if (!$this->require_jurnal_access(true)) return;
        $result = $this->closing_service->request_reopen(
            (int)$this->input->post('id_periode', true),
            trim((string)$this->input->post('reason', true)),
            trim((string)$this->input->post('correction_plan', true)),
            (int)$this->session->userdata('id')
        );
        return $this->accounting_ajax_response((bool)$result['success'], $result['message'], $result['data'], $result['errors'], $result['success'] ? 201 : 422);
    }

    public function jurnal_reopen_approve()
    {
        if (!$this->require_jurnal_access(true)) return;
        $level = strtoupper(trim((string)$this->input->post('approval_level', true)));
        if (!$this->can_approve_reopen($level)) {
            return $this->accounting_ajax_response(false, 'Jabatan pengguna tidak berwenang untuk tingkat approval ini.', null, ['FORBIDDEN_APPROVAL_LEVEL'], 403);
        }
        $result = $this->closing_service->approve_reopen(
            (int)$this->input->post('id_reopen', true), $level,
            trim((string)$this->input->post('note', true)), (int)$this->session->userdata('id'),
            $this->is_closing_superuser()
        );
        return $this->accounting_ajax_response((bool)$result['success'], $result['message'], $result['data'], $result['errors'], $result['success'] ? 200 : 422);
    }

    public function jurnal_store()
    {
        if (!$this->require_jurnal_access(true)) {
            return;
        }

        $payload = $this->jurnal_payload();
        $error = $this->validate_jurnal_payload($payload);
        if ($error !== '') {
            return $this->accounting_ajax_response(false, $error, null, [
                'code' => 'VALIDATION_ERROR',
                'details' => [$error],
            ], 422);
        }

        $id = $this->M_Keuangan->accounting_account_store($payload, $this->session->userdata('id'));
        if (!$id) {
            return $this->accounting_ajax_response(false, 'Gagal menyimpan akun jurnal.', null, [
                'code' => 'DATABASE_ERROR',
                'details' => [],
            ], 500);
        }

        return $this->accounting_ajax_response(true, 'Akun jurnal berhasil disimpan.', ['id_akun' => $id], [], 201);
    }

    public function jurnal_update()
    {
        if (!$this->require_jurnal_access(true)) {
            return;
        }

        $id = (int)$this->input->post('id_akun', true);
        if ($id <= 0 || !$this->M_Keuangan->accounting_account_by_id($id)) {
            return $this->accounting_ajax_response(false, 'Data akun tidak ditemukan.', null, [
                'code' => 'ACCOUNT_NOT_FOUND',
                'details' => [],
            ], 404);
        }

        $payload = $this->jurnal_payload();
        $error = $this->validate_jurnal_payload($payload, $id);
        if ($error !== '') {
            return $this->accounting_ajax_response(false, $error, null, [
                'code' => 'VALIDATION_ERROR',
                'details' => [$error],
            ], 422);
        }

        $ok = $this->M_Keuangan->accounting_account_update($id, $payload, $this->session->userdata('id'));
        return $this->accounting_ajax_response((bool)$ok, $ok ? 'Akun jurnal berhasil diupdate.' : 'Gagal update akun jurnal.', ['id_akun' => $id], [
            'code' => 'DATABASE_ERROR',
            'details' => [],
        ], $ok ? 200 : 500);
    }

    public function jurnal_deactivate()
    {
        if (!$this->require_jurnal_access(true)) {
            return;
        }

        $id = (int)$this->input->post('id_akun', true);
        if ($id <= 0 || !$this->M_Keuangan->accounting_account_by_id($id)) {
            return $this->accounting_ajax_response(false, 'Data akun tidak ditemukan.', null, [
                'code' => 'ACCOUNT_NOT_FOUND',
                'details' => [],
            ], 404);
        }

        $ok = $this->M_Keuangan->accounting_account_deactivate($id, $this->session->userdata('id'));
        return $this->accounting_ajax_response((bool)$ok, $ok ? 'Akun jurnal berhasil dinonaktifkan.' : 'Gagal menonaktifkan akun.', ['id_akun' => $id], [
            'code' => 'DATABASE_ERROR',
            'details' => [],
        ], $ok ? 200 : 500);
    }

    public function jurnal_delete()
    {
        if (!$this->require_jurnal_access(true)) {
            return;
        }

        $id = (int)$this->input->post('id_akun', true);
        if ($id <= 0 || !$this->M_Keuangan->accounting_account_by_id($id)) {
            return $this->accounting_ajax_response(false, 'Data akun tidak ditemukan.', null, [
                'code' => 'ACCOUNT_NOT_FOUND',
                'details' => [],
            ], 404);
        }

        if ($this->M_Keuangan->accounting_account_used($id) || $this->M_Keuangan->accounting_account_has_children($id)) {
            return $this->accounting_ajax_response(false, 'Akun sudah dipakai atau memiliki child account. Gunakan nonaktifkan.', null, [
                'code' => 'ACCOUNT_DELETE_RESTRICTED',
                'details' => [],
            ], 409);
        }

        $ok = $this->M_Keuangan->accounting_account_delete($id);
        return $this->accounting_ajax_response((bool)$ok, $ok ? 'Akun jurnal berhasil dihapus.' : 'Gagal menghapus akun.', [], [
            'code' => 'DATABASE_ERROR',
            'details' => [],
        ], $ok ? 200 : 500);
    }

    private function jurnal_master_payload($master)
    {
        if ($master === 'klasifikasi') {
            return [
                'id_klasifikasi' => (int)$this->input->post('id_klasifikasi', true),
                'kode_klasifikasi' => trim((string)$this->input->post('kode_klasifikasi', true)),
                'nama_klasifikasi' => trim((string)$this->input->post('nama_klasifikasi', true)),
                'alias_klasifikasi' => trim((string)$this->input->post('alias_klasifikasi', true)),
                'jenis_laporan' => strtoupper(trim((string)$this->input->post('jenis_laporan', true))),
                'saldo_normal' => strtoupper(trim((string)$this->input->post('saldo_normal', true))),
                'urutan' => (int)$this->input->post('urutan', true),
                'is_active' => (int)$this->input->post('is_active', true) === 0 ? 0 : 1,
            ];
        }

        if ($master === 'saldo-normal') {
            return [
                'kode_saldo' => strtoupper(trim((string)$this->input->post('kode_saldo', true))),
                'nama_saldo' => trim((string)$this->input->post('nama_saldo', true)),
                'keterangan' => trim((string)$this->input->post('keterangan', true)),
                'urutan' => (int)$this->input->post('urutan', true),
                'is_active' => (int)$this->input->post('is_active', true) === 0 ? 0 : 1,
            ];
        }

        if ($master === 'tipe-kontrol') {
            return [
                'kode_tipe_kontrol' => strtoupper(trim((string)$this->input->post('kode_tipe_kontrol', true))),
                'nama_tipe_kontrol' => trim((string)$this->input->post('nama_tipe_kontrol', true)),
                'keterangan' => trim((string)$this->input->post('keterangan', true)),
                'urutan' => (int)$this->input->post('urutan', true),
                'is_active' => (int)$this->input->post('is_active', true) === 0 ? 0 : 1,
            ];
        }

        if ($master === 'parent-subclass') {
            $payload = $this->jurnal_payload();
            $payload['tipe_akun'] = 'HEADER';
            $payload['allow_manual_journal'] = 0;
            return $payload;
        }

        return [];
    }

    private function validate_jurnal_master_payload($master, $payload, $id = 0)
    {
        if (!$this->M_Keuangan->accounting_schema_ready()) {
            return 'Schema accounting belum tersedia.';
        }

        if (in_array($master, ['saldo-normal', 'tipe-kontrol'], true) && !$this->M_Keuangan->accounting_support_schema_ready()) {
            return 'Schema master pendukung belum tersedia. Jalankan SQL migration master pendukung jurnal.';
        }

        if ($master === 'klasifikasi') {
            if ((int)$id > 0 && (int)$payload['id_klasifikasi'] !== (int)$id) {
                return 'ID klasifikasi tidak dapat diubah. Buat data baru jika membutuhkan ID lain.';
            }

            if ((int)$payload['id_klasifikasi'] <= 0 || $payload['kode_klasifikasi'] === '' || $payload['nama_klasifikasi'] === '') {
                return 'ID, kode, dan nama klasifikasi wajib diisi.';
            }

            if (!in_array($payload['jenis_laporan'], ['NERACA', 'LABA_RUGI'], true)) {
                return 'Jenis laporan tidak valid.';
            }

            if (!$this->M_Keuangan->accounting_saldo_normal_by_code($payload['saldo_normal'])) {
                return 'Saldo normal klasifikasi tidak valid.';
            }

            if ($this->M_Keuangan->accounting_klasifikasi_duplicate($payload['id_klasifikasi'], $payload['kode_klasifikasi'], $id)) {
                return 'ID atau kode klasifikasi sudah digunakan.';
            }

            return '';
        }

        if ($master === 'saldo-normal') {
            if ((string)$id !== '' && $payload['kode_saldo'] !== (string)$id) {
                return 'Kode saldo normal tidak dapat diubah. Buat data baru jika membutuhkan kode lain.';
            }

            if ($payload['kode_saldo'] === '' || $payload['nama_saldo'] === '') {
                return 'Kode dan nama saldo normal wajib diisi.';
            }

            if ($this->M_Keuangan->accounting_saldo_normal_duplicate($payload['kode_saldo'], $id)) {
                return 'Kode saldo normal sudah digunakan.';
            }

            return '';
        }

        if ($master === 'tipe-kontrol') {
            if ((string)$id !== '' && $payload['kode_tipe_kontrol'] !== (string)$id) {
                return 'Kode tipe kontrol tidak dapat diubah. Buat data baru jika membutuhkan kode lain.';
            }

            if ($payload['kode_tipe_kontrol'] === '' || $payload['nama_tipe_kontrol'] === '') {
                return 'Kode dan nama tipe kontrol wajib diisi.';
            }

            if ($this->M_Keuangan->accounting_tipe_kontrol_duplicate($payload['kode_tipe_kontrol'], $id)) {
                return 'Kode tipe kontrol sudah digunakan.';
            }

            return '';
        }

        if ($master === 'parent-subclass') {
            return $this->validate_jurnal_payload($payload, $id);
        }

        return 'Master tidak valid.';
    }

    public function jurnal_master_list($master)
    {
        if (!$this->require_jurnal_access(true)) {
            return;
        }

        $rows = $this->M_Keuangan->accounting_master_rows($master);
        return $this->accounting_ajax_response(true, 'Data master berhasil dimuat.', ['rows' => $rows]);
    }

    public function jurnal_master_detail($master)
    {
        if (!$this->require_jurnal_access(true)) {
            return;
        }

        $id = $this->input->post('id', true);
        $row = $this->M_Keuangan->accounting_master_row($master, $id);
        if (!$row) {
            return $this->accounting_ajax_response(false, 'Data master tidak ditemukan.', null, [
                'code' => 'MASTER_NOT_FOUND',
                'details' => [],
            ], 404);
        }

        return $this->accounting_ajax_response(true, 'Detail master berhasil dimuat.', ['row' => $row]);
    }

    public function jurnal_master_store($master)
    {
        if (!$this->require_jurnal_access(true)) {
            return;
        }

        $payload = $this->jurnal_master_payload($master);
        $error = $this->validate_jurnal_master_payload($master, $payload);
        if ($error !== '') {
            return $this->accounting_ajax_response(false, $error, null, [
                'code' => 'VALIDATION_ERROR',
                'details' => [$error],
            ], 422);
        }

        $id = $this->M_Keuangan->accounting_master_store($master, $payload, $this->session->userdata('id'));
        return $this->accounting_ajax_response((bool)$id, $id ? 'Data master berhasil disimpan.' : 'Gagal menyimpan master.', ['id' => $id], [
            'code' => 'DATABASE_ERROR',
            'details' => [],
        ], $id ? 201 : 500);
    }

    public function jurnal_master_update($master)
    {
        if (!$this->require_jurnal_access(true)) {
            return;
        }

        $id = $this->input->post('id', true);
        if (!$this->M_Keuangan->accounting_master_row($master, $id)) {
            return $this->accounting_ajax_response(false, 'Data master tidak ditemukan.', null, [
                'code' => 'MASTER_NOT_FOUND',
                'details' => [],
            ], 404);
        }

        $payload = $this->jurnal_master_payload($master);
        $error = $this->validate_jurnal_master_payload($master, $payload, $id);
        if ($error !== '') {
            return $this->accounting_ajax_response(false, $error, null, [
                'code' => 'VALIDATION_ERROR',
                'details' => [$error],
            ], 422);
        }

        $ok = $this->M_Keuangan->accounting_master_update($master, $id, $payload, $this->session->userdata('id'));
        return $this->accounting_ajax_response((bool)$ok, $ok ? 'Data master berhasil diupdate.' : 'Gagal update master.', ['id' => $id], [
            'code' => 'DATABASE_ERROR',
            'details' => [],
        ], $ok ? 200 : 500);
    }

    public function jurnal_master_delete($master)
    {
        if (!$this->require_jurnal_access(true)) {
            return;
        }

        $id = $this->input->post('id', true);
        if (!$this->M_Keuangan->accounting_master_row($master, $id)) {
            return $this->accounting_ajax_response(false, 'Data master tidak ditemukan.', null, [
                'code' => 'MASTER_NOT_FOUND',
                'details' => [],
            ], 404);
        }

        if ($this->M_Keuangan->accounting_master_used($master, $id)) {
            return $this->accounting_ajax_response(false, 'Data master sudah digunakan. Nonaktifkan data, jangan dihapus.', null, [
                'code' => 'MASTER_DELETE_RESTRICTED',
                'details' => [],
            ], 409);
        }

        $ok = $this->M_Keuangan->accounting_master_delete($master, $id);
        return $this->accounting_ajax_response((bool)$ok, $ok ? 'Data master berhasil dihapus.' : 'Gagal hapus master.', [], [
            'code' => 'DATABASE_ERROR',
            'details' => [],
        ], $ok ? 200 : 500);
    }

    public function pricelist_online()
    {
        $data['page_title']     = 'KARISMA - KEUANGAN';
        $data['pricelist']      = $this->M_Keuangan->get_pricelist();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/keuangan/body_pl.php', $data);
        $this->load->view('partial/main/footer.php');
    }
}
