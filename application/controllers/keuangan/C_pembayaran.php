<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class C_pembayaran extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('M_pembayaran');
        $this->load->model('M_TestMarket');
        $this->load->library(['session', 'form_validation']);
        $this->load->helper(['url', 'form']);
        $this->load->database();
        $this->_ensure_access();
    }

    private function _ensure_access()
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('Auth');
        }

        // Menonaktifkan sementara blokir jobdesk KIUKEU untuk testing/akses fleksibel
        // if (strtoupper((string)$this->session->userdata('jobdesk')) !== 'KIUKEU') {
        //     $this->session->set_flashdata('error', 'Halaman pembayaran faktur hanya untuk user KIU KEU.');
        //     redirect('dashboard');
        // }
    }

    public function index()
    {
        $jobdesk = strtoupper(trim((string)$this->session->userdata('jobdesk')));
        if (in_array($jobdesk, ['COLLECTION', 'TEAM COLLECTION'], true)) {
            redirect('keuangan/pembayaran/collection');
        }

        $keyword = trim((string)$this->input->get('q', true));

        $data['page_title'] = 'KARISMA - PEMBAYARAN FAKTUR';
        $data['keyword'] = $keyword;
        $data['customers'] = $this->M_pembayaran->get_customers_with_unpaid_faktur($keyword);
        $data['due_payments'] = $this->M_pembayaran->get_due_pending_payments();
        $data['pending_kasir'] = $this->M_pembayaran->get_pending_kasir_payments();
        
        $pending_retur_query = "SELECT h.*, c.nama_customer, c.nama_kios, f.id_faktur FROM tbrp_retur_penjualan_header h LEFT JOIN tb_customer c ON h.kd_customer = c.kd_customer LEFT JOIN tbso_faktur_penjualan f ON h.no_faktur_potong = f.no_faktur WHERE h.no_faktur_potong IS NOT NULL AND h.no_faktur_potong != '' AND NOT EXISTS (SELECT 1 FROM tbkeu_pembayaran_faktur p WHERE p.no_faktur = h.no_faktur_potong AND p.metode_pembayaran = 'retur')";
        $pending_returs = $this->db->query($pending_retur_query)->result_array();
        
        foreach ($pending_returs as &$pr) {
            $pr['sisa_tagihan'] = 0;
            if (!empty($pr['id_faktur'])) {
                $faktur_summary = $this->M_pembayaran->get_faktur_summary($pr['id_faktur']);
                if ($faktur_summary) {
                    $pr['sisa_tagihan'] = $faktur_summary['sisa_tagihan'];
                }
            }
        }
        
        $data['pending_returs'] = $pending_returs;
        $data['pending_retur_count'] = count($pending_returs);

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/keuangan/pembayaran_customer.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function collection()
    {
        $data['page_title'] = 'KARISMA - PIUTANG CUSTOMER (COLLECTION)';
        $data['fakturs'] = $this->M_pembayaran->get_all_unpaid_fakturs();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/keuangan/piutang_collection.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function export_excel()
    {
        require_once APPPATH . 'libraries/PhpSpreadsheet.php';
        $fakturs = $this->M_pembayaran->get_all_unpaid_fakturs();

        $ps = new PhpSpreadsheetLib();
        $spreadsheet = $ps->spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Headers
        $headers = [
            'No Faktur', 'Tanggal Faktur', 'Tanggal Tempo', 'Sisa Hari', 'Customer',
            'Total Piutang', 'Total Pembayaran', 'BG Belum Cair', 'Sisa Piutang', 'Saldo pd Faktur',
            'Status Bayar', 'Overdue', 'Frekuensi Bayar', 'Cara Pembayaran'
        ];

        $col = 1;
        foreach ($headers as $h) {
            $sheet->setCellValueByColumnAndRow($col, 1, $h);
            $col++;
        }

        $rowNum = 2;
        foreach ($fakturs as $faktur) {
            $status_bayar = strtolower($faktur['status_pembayaran']);
            $status_label = [
                'lunas'       => 'Lunas',
                'sebagian'    => 'Sebagian',
                'belum_lunas' => 'Belum Lunas',
            ][$status_bayar] ?? $faktur['status_pembayaran'];
            
            $sisa = (int)$faktur['sisa_hari'];
            $sisa_label = $sisa . ' hari';

            // Get payment history details
            $history = $this->M_pembayaran->get_payment_history($faktur['id_faktur']);
            $frekuensi = count($history);
            
            $methods = [];
            foreach ($history as $h_item) {
                $m = $h_item['cara_pembayaran'] ?: $h_item['metode_pembayaran'] ?: '-';
                if ($m !== '-' && in_array(strtolower($m), ['cash', 'transfer', 'bg', 'tempo'], true)) {
                    $m = ucfirst(strtolower($m));
                }
                if (!in_array($m, $methods, true)) {
                    $methods[] = $m;
                }
            }
            $methods_str = empty($methods) ? '-' : implode(', ', $methods);

            $sheet->setCellValueByColumnAndRow(1, $rowNum, $faktur['no_faktur']);
            $sheet->setCellValueByColumnAndRow(2, $rowNum, !empty($faktur['tanggal_faktur']) ? date('d/m/Y', strtotime($faktur['tanggal_faktur'])) : '-');
            $sheet->setCellValueByColumnAndRow(3, $rowNum, !empty($faktur['tanggal_jatuh_tempo']) ? date('d/m/Y', strtotime($faktur['tanggal_jatuh_tempo'])) : '-');
            $sheet->setCellValueByColumnAndRow(4, $rowNum, $sisa_label);
            $sheet->setCellValueByColumnAndRow(5, $rowNum, $faktur['nama_customer'] . " (" . $faktur['kd_customer'] . ")");
            $sheet->setCellValueByColumnAndRow(6, $rowNum, (float)$faktur['total_tagihan']);
            $sheet->setCellValueByColumnAndRow(7, $rowNum, (float)$faktur['total_pembayaran']);
            $sheet->setCellValueByColumnAndRow(8, $rowNum, (float)($faktur['total_bg_pending'] ?? 0));
            $sheet->setCellValueByColumnAndRow(9, $rowNum, (float)$faktur['sisa_tagihan']);
            $sheet->setCellValueByColumnAndRow(10, $rowNum, max((float)$faktur['sisa_tagihan'] - (float)($faktur['total_bg_pending'] ?? 0), 0));
            $sheet->setCellValueByColumnAndRow(11, $rowNum, $status_label);
            $sheet->setCellValueByColumnAndRow(12, $rowNum, $faktur['status_overdue']);
            $sheet->setCellValueByColumnAndRow(13, $rowNum, $frekuensi);
            $sheet->setCellValueByColumnAndRow(14, $rowNum, $methods_str);

            $rowNum++;
        }

        $filename = 'laporan_piutang_customer_' . date('Ymd_His') . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = $ps->writer($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    public function get_pecahan_faktur_h_json()
    {
        $id_faktur = (int)$this->input->get('id_faktur', true);
        if ($id_faktur <= 0) {
            echo json_encode(['status' => false, 'message' => 'ID Faktur tidak valid']);
            return;
        }

        if (!$this->db->table_exists('tbso_faktur_z_pecah')) {
            echo json_encode(['status' => false, 'message' => 'Tabel pecahan tidak tersedia']);
            return;
        }

        $faktur = $this->db->get_where('tbso_faktur_penjualan', ['id_faktur' => $id_faktur])->row_array();
        if (!$faktur) {
            echo json_encode(['status' => false, 'message' => 'Faktur induk tidak ditemukan']);
            return;
        }

        // Ambil seluruh faktur pecahan H dengan urutan prioritas pecahan lama dahulu
        $pecahans = $this->db
            ->select('p.*, COALESCE(SUM(pd.total_harga), 0) AS total_tagihan_h')
            ->from('tbso_faktur_z_pecah p')
            ->join('tbso_faktur_z_pecah_detail pd', 'pd.id_pecah = p.id_pecah', 'left')
            ->where('p.parent_id_faktur', $id_faktur)
            ->where("p.status !=", 'cancelled')
            ->group_by('p.id_pecah')
            ->order_by('p.tanggal_faktur', 'ASC')
            ->order_by('p.no_faktur', 'ASC')
            ->order_by('p.id_pecah', 'ASC')
            ->get()
            ->result_array();

        // Cari jurnal yang terkait dengan masing-masing Faktur H dan hitung status pembayarannya
        foreach ($pecahans as &$pec) {
            $jurnal_rows = [];
            if ($this->db->table_exists('tbkeu_jurnal')) {
                $jurnal_rows = $this->db
                    ->select('id_jurnal, nomor_jurnal, tanggal_transaksi, status, keterangan, total_debit, total_kredit')
                    ->from('tbkeu_jurnal')
                    ->where('source_module', 'KEUANGAN')
                    ->where('source_no', $pec['no_faktur'])
                    ->order_by('id_jurnal', 'DESC')
                    ->get()
                    ->result_array();
            }
            $pec['jurnals'] = $jurnal_rows;

            // Hitung status pembayaran faktur H berdasarkan jurnal yang terposting (kecualikan Jurnal A potongan 'PND u/Pot')
            $skema = (int)($pec['skema_potongan'] ?? 20);
            $factor_netto = ($skema === 40) ? 0.6 : (($skema === 20) ? 0.8 : 1.0);

            $total_bayar_bruto = 0.0;
            foreach ($jurnal_rows as $j) {
                if ($j['status'] === 'POSTED') {
                    if (stripos((string)($j['keterangan'] ?? ''), 'PND u/Pot') !== false) {
                        continue;
                    }
                    $total_bayar_bruto += (float)$j['total_debit'];
                }
            }
            $total_bayar_netto = round($total_bayar_bruto * $factor_netto, 2);
            $total_tagihan_netto = (float)$pec['total_tagihan_h'];
            $sisa_tagihan_netto = max(0.0, round($total_tagihan_netto - $total_bayar_netto, 2));

            if ($sisa_tagihan_netto <= 0.01 && $total_tagihan_netto > 0 && $total_bayar_netto > 0) {
                $status_bayar_h = 'lunas';
            } elseif ($total_bayar_netto > 0) {
                $status_bayar_h = 'sebagian';
            } else {
                $status_bayar_h = 'belum_lunas';
            }

            $pec['total_terbayar_h']  = $total_bayar_netto;
            $pec['total_bayar_bruto'] = $total_bayar_bruto;
            $pec['sisa_tagihan_h']    = $sisa_tagihan_netto;
            $pec['status_bayar_h']    = $status_bayar_h;
        }
        unset($pec);

        echo json_encode([
            'status'       => true,
            'parent_faktur' => $faktur,
            'data'          => $pecahans
        ]);
    }

    public function get_payment_history_json()
    {
        $id_faktur = $this->input->get('id_faktur', true);
        if (empty($id_faktur)) {
            echo json_encode(['status' => false, 'message' => 'ID Faktur tidak valid']);
            return;
        }
        $history = $this->M_pembayaran->get_payment_history($id_faktur);
        echo json_encode(['status' => true, 'data' => $history]);
    }

    public function history()
    {
        $keyword = trim((string)$this->input->get('q', true));

        $data['page_title'] = 'KARISMA - HISTORI PEMBAYARAN FAKTUR';
        $data['keyword'] = $keyword;
        $data['recent_payments'] = $this->M_pembayaran->get_recent_payments($keyword, 250);

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/keuangan/pembayaran_history.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function customer($kd_customer = null)
    {
        if (empty($kd_customer)) {
            $this->session->set_flashdata('error', 'Customer tidak ditemukan.');
            redirect('keuangan/pembayaran');
        }

        $kd_customer = rawurldecode($kd_customer);
        // Faktur yang sudah lunas tetap ditampilkan apabila mempunyai histori
        // pembayaran agar jurnalnya masih dapat ditelusuri dari halaman customer.
        $fakturs = $this->M_pembayaran->get_faktur_with_payment_history_by_customer($kd_customer);

        $data['page_title'] = 'KARISMA - DETAIL PEMBAYARAN CUSTOMER';
        $data['kd_customer'] = $kd_customer;
        $data['fakturs'] = $fakturs;
        $data['customer_name'] = !empty($fakturs) ? $fakturs[0]['nama_customer'] : $kd_customer;

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/keuangan/pembayaran_faktur_detail.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function bayar($id_faktur = null)
    {
        $faktur = $this->_get_valid_faktur($id_faktur, true);

        $data['page_title'] = 'KARISMA - INPUT PEMBAYARAN FAKTUR';
        $data['faktur'] = $faktur;
        $data['is_lunas'] = (float)$faktur['sisa_tagihan'] <= 0;
        $data['history'] = $this->M_pembayaran->get_payment_history($faktur['id_faktur'], true);
        $data['pending_bg'] = $this->M_pembayaran->get_pending_bg_payment($faktur['id_faktur']);
        $data['saldo_retur'] = $this->M_pembayaran->get_customer_saldo_retur($faktur['kd_customer']);

        // Mode edit draft pembayaran yang belum terposting
        $draft_id = $this->input->get('draft');
        $data['draft_payment'] = null;
        $data['is_draft_mode'] = false;
        if ($draft_id && is_numeric($draft_id)) {
            $draft_row = $this->db->get_where('tbkeu_pembayaran_faktur', [
                'id_pembayaran' => (int)$draft_id,
                'id_faktur'     => (int)$faktur['id_faktur']
            ])->row_array();
            if ($draft_row && in_array(strtoupper((string)($draft_row['status'] ?? '')), ['DRAFT', 'UNPOST'], true)) {
                $data['is_draft_mode'] = true;
                $data['draft_payment'] = $draft_row;
            }
        }

        $validasi_kasir_id = $this->input->get('validasi_kasir');
        $data['validasi_kasir'] = null;
        $data['is_validasi_kasir_mode'] = false;
        if ($validasi_kasir_id) {
            $data['validasi_kasir'] = $this->db->get_where('tbkeu_pembayaran_faktur', [
                'id_pembayaran' => $validasi_kasir_id, 
                'status_kasir' => 'pending_kasir'
            ])->row_array();
            if ($data['validasi_kasir']) {
                $data['is_validasi_kasir_mode'] = true;
            }
        }

        // Mode konfirmasi pencairan BG hanya aktif jika diakses dengan parameter ?cair_bg=id_pembayaran
        $cair_bg_id = $this->input->get('cair_bg');
        $data['is_bg_cair_mode'] = false;
        if ($cair_bg_id) {
            $cair_bg = null;
            if (is_numeric($cair_bg_id) && (int)$cair_bg_id > 0) {
                $cair_bg = $this->db->get_where('tbkeu_pembayaran_faktur', [
                    'id_pembayaran' => (int)$cair_bg_id,
                    'id_faktur'     => (int)$faktur['id_faktur'],
                    'status_bg'     => 'pending',
                ])->row_array();
            }
            if (!$cair_bg) {
                $cair_bg = $this->M_pembayaran->get_pending_bg_payment($faktur['id_faktur']);
            }
            if ($cair_bg) {
                $data['is_bg_cair_mode'] = true;
                $data['pending_bg']      = $cair_bg;
            }
        }

        // Fetch returns linked by Collection to this invoice
        $data['linked_returs'] = $this->db
            ->select('h.id_retur, h.no_retur, h.no_spr, h.tipe_retur, h.tanggal_retur, h.status_retur, h.catatan_collection, COALESCE(SUM(d.qty_retur * d.harga_satuan), 0) AS total_retur')
            ->from('tbrp_retur_penjualan_header h')
            ->join('tbrp_retur_penjualan_detail d', 'd.id_retur = h.id_retur', 'left')
            ->where('h.no_faktur_potong', $faktur['no_faktur'])
            ->where_in('h.status_retur', ['menunggu_collection', 'menunggu_kasir', 'selesai'])
            ->group_by('h.id_retur')
            ->get()
            ->result_array();

        $data['akun_harta'] = $this->M_pembayaran->get_harta_accounts();

        // Data Faktur Z dan pecahan untuk opsi potongan jurnal
        $is_faktur_z = strtoupper(substr((string)$faktur['no_faktur'], 0, 1)) === 'Z';
        $pecahan_faktur_z = [];
        if ($this->db->table_exists('tbso_faktur_z_pecah')) {
            $pecahan_faktur_z = $this->db
                ->select('p.id_pecah, p.no_faktur, p.kd_customer, p.customer_name, COALESCE(SUM(pd.total_harga), 0) AS total_pecahan')
                ->from('tbso_faktur_z_pecah p')
                ->join('tbso_faktur_z_pecah_detail pd', 'pd.id_pecah = p.id_pecah', 'left')
                ->where('p.parent_id_faktur', (int)$faktur['id_faktur'])
                ->where("p.status !=", 'cancelled')
                ->group_by('p.id_pecah')
                ->order_by('p.id_pecah', 'ASC')
                ->get()
                ->result_array();
        }
        if (!empty($pecahan_faktur_z)) {
            $is_faktur_z = true;
        }
        $data['is_faktur_z'] = $is_faktur_z;
        $data['pecahan_faktur_z'] = $pecahan_faktur_z;

        // ── Data Barang Konsinyasi untuk Input Qty Pelunasan ────────
        $is_konsinyasi = strtoupper(substr((string)$faktur['no_faktur'], 0, 1)) === 'K';
        $is_test_market = !empty($faktur['is_test_market']) || strtoupper(substr((string)$faktur['no_faktur'], 0, 1)) === 'T';
        $data['is_konsinyasi'] = $is_konsinyasi;
        $data['is_test_market'] = $is_test_market;
        $data['is_realisasi_barang'] = $is_konsinyasi || $is_test_market;
        $data['konsinyasi_items'] = [];
        $data['first_item'] = null;

        if ($is_konsinyasi) {
            $k_items = $this->db->select('d.*, b.satuan AS b_satuan, b.nama_barang AS b_nama_barang')
                ->from('tbso_faktur_detail d')
                ->join('tbpo_barang b', 'b.kode_barang = d.kd_barang', 'left')
                ->where('d.id_faktur', (int)$faktur['id_faktur'])
                ->order_by('d.id', 'ASC')
                ->get()
                ->result_array();

            $first_available = null;
            foreach ($k_items as &$it) {
                $this->db->group_start()
                    ->where('id_faktur', (int)$faktur['id_faktur'])
                    ->or_where('no_faktur', $faktur['no_faktur']);
                if (!empty($faktur['id_so'])) {
                    $this->db->or_where('id_so', (int)$faktur['id_so']);
                }
                if (!empty($faktur['no_so'])) {
                    $this->db->or_where('no_so', $faktur['no_so']);
                }
                $this->db->group_end();
                $this->db->where('kd_barang', $it['kd_barang']);
                if (!empty($it['no_lot'])) {
                    $this->db->where('no_lot', $it['no_lot']);
                }
                $settlements = $this->db->order_by('id_settlement', 'ASC')->get('tb_konsinyasi_settlement')->result_array();

                if (empty($settlements) && !empty($it['no_lot'])) {
                    $this->db->group_start()
                        ->where('id_faktur', (int)$faktur['id_faktur'])
                        ->or_where('no_faktur', $faktur['no_faktur']);
                    if (!empty($faktur['id_so'])) {
                        $this->db->or_where('id_so', (int)$faktur['id_so']);
                    }
                    if (!empty($faktur['no_so'])) {
                        $this->db->or_where('no_so', $faktur['no_so']);
                    }
                    $this->db->group_end();
                    $this->db->where('kd_barang', $it['kd_barang']);
                    $settlements = $this->db->order_by('id_settlement', 'ASC')->get('tb_konsinyasi_settlement')->result_array();
                }
                
                $qty_di_kios = 0;
                $qty_laku = 0;
                $active_id_settlement = null;
                if (!empty($settlements)) {
                    foreach ($settlements as $st) {
                        if (in_array($st['status'], ['DI_KIOS', 'PENDING', ''], true)) {
                            $qty_di_kios += (float)$st['qty_net'];
                            if (!$active_id_settlement) {
                                $active_id_settlement = (int)$st['id_settlement'];
                            }
                        } elseif (in_array($st['status'], ['LAKU', 'BILLED'], true)) {
                            $qty_laku += (float)$st['qty_net'];
                        }
                    }
                }
                if ($qty_di_kios <= 0 && $qty_laku <= 0) {
                    $qty_di_kios = (float)$it['qty'];
                }
                $it['nama_barang'] = !empty($it['nama_barang']) ? $it['nama_barang'] : (!empty($it['b_nama_barang']) ? $it['b_nama_barang'] : $it['kd_barang']);
                $it['qty_di_kios'] = $qty_di_kios;
                $it['qty_laku'] = $qty_laku;
                $it['id_settlement'] = $active_id_settlement;
                $it['satuan'] = !empty($it['satuan']) ? $it['satuan'] : (!empty($it['b_satuan']) ? $it['b_satuan'] : 'PCS');

                // ── Ambil Data LPB Asal, Nomor PO, dan Harga ketika PO Barang Konsinyasi ──
                $nomor_lpb = null;
                $no_po = null;
                $hrg_po = 0;

                // 1. Cek dari settlement terlebih dahulu
                if (!empty($settlements)) {
                    foreach ($settlements as $st) {
                        if (!empty($st['nomor_lpb_asal'])) {
                            $nomor_lpb = $st['nomor_lpb_asal'];
                        }
                        if (!empty($st['hrg_beli_satuan']) && (float)$st['hrg_beli_satuan'] > 0) {
                            $hrg_po = (float)$st['hrg_beli_satuan'];
                        }
                    }
                }

                // 2. Query ke tb_lpb dan tbpo_detail_po berdasarkan kd_barang & no_lot
                $this->db->select('l.id_lpb, l.nomor_lpb, l.no_po, l.kd_po, ld.harga_satuan AS hrg_lpb, pd.hrg_satuan AS hrg_po, pd.harga_satuan_exclude AS hrg_po_exclude, pd.keterangan_harga_ppn');
                $this->db->from('tb_lpb_detail ld');
                $this->db->join('tb_lpb l', 'l.id_lpb = ld.id_lpb', 'inner');
                $this->db->join('tbpo_detail_po pd', 'pd.kd_po = l.kd_po AND pd.no_po = l.no_po AND pd.kd_barang = ld.kd_barang', 'left');
                $this->db->where('ld.kd_barang', $it['kd_barang']);
                if (!empty($it['no_lot'])) {
                    $this->db->where('ld.no_lot', trim((string)$it['no_lot']));
                }
                if (!empty($nomor_lpb)) {
                    $this->db->order_by("(CASE WHEN l.nomor_lpb = " . $this->db->escape($nomor_lpb) . " THEN 1 ELSE 2 END)", 'ASC', false);
                }
                $this->db->order_by('l.id_lpb', 'DESC');
                $this->db->limit(1);
                $lpb_row = $this->db->get()->row_array();

                if ($lpb_row) {
                    if (!empty($lpb_row['nomor_lpb'])) {
                        $nomor_lpb = $lpb_row['nomor_lpb'];
                    }
                    if (!empty($lpb_row['no_po'])) {
                        $no_po = $lpb_row['no_po'];
                    }
                    if (!empty($lpb_row['hrg_po']) && (float)$lpb_row['hrg_po'] > 0) {
                        $hrg_po = (float)$lpb_row['hrg_po'];
                    } elseif (!empty($lpb_row['hrg_po_exclude']) && (float)$lpb_row['hrg_po_exclude'] > 0) {
                        $hrg_po = (float)$lpb_row['hrg_po_exclude'];
                    } elseif (!empty($lpb_row['hrg_lpb']) && (float)$lpb_row['hrg_lpb'] > 0) {
                        $hrg_po = (float)$lpb_row['hrg_lpb'];
                    }
                }

                if ($hrg_po <= 0 && !empty($it['hrg_pokok']) && (float)$it['hrg_pokok'] > 0) {
                    $hrg_po = (float)$it['hrg_pokok'];
                }

                $it['nomor_lpb'] = !empty($nomor_lpb) ? $nomor_lpb : '-';
                $it['no_po'] = !empty($no_po) ? $no_po : '-';
                $it['hrg_po'] = $hrg_po;
                $it['hrg_po_formatted'] = ($hrg_po > 0) ? 'Rp ' . number_format($hrg_po, 0, ',', '.') : '-';

                if ($first_available === null && $qty_di_kios > 0) {
                    $first_available = $it;
                }
            }
            unset($it);
            $data['konsinyasi_items'] = $k_items;
            $data['first_item'] = $first_available ?: (!empty($k_items) ? $k_items[0] : null);
        }

        if ($is_test_market) {
            $tmItems = $this->M_TestMarket->get_payment_items((int)$faktur['id_faktur']);
            foreach ($tmItems as &$item) {
                $item['id'] = (int)$item['id_faktur_detail'];
                $item['qty_di_kios'] = (float)$item['qty_sisa'];
                $item['qty_laku'] = (float)$item['qty_terjual'];
                $item['hrg_satuan'] = (float)$item['harga_jual'];
                $item['id_settlement'] = 0;
                $item['b_nama_barang'] = $item['nama_barang'];
                $item['b_satuan'] = $item['satuan'];
            }
            unset($item);
            $data['konsinyasi_items'] = $tmItems;
            $data['first_item'] = null;
            foreach ($tmItems as $item) {
                if ((float)$item['qty_sisa'] > 0) {
                    $data['first_item'] = $item;
                    break;
                }
            }
            if (!$data['first_item'] && !empty($tmItems)) {
                $data['first_item'] = $tmItems[0];
            }
        }

        // Prioritaskan item barang dari pembayaran aktif jika mode cair_bg, draft, atau validasi kasir
        $active_payment_row = null;
        if (!empty($data['is_bg_cair_mode']) && !empty($data['pending_bg'])) {
            $active_payment_row = $data['pending_bg'];
        } elseif (!empty($data['is_draft_mode']) && !empty($data['draft_payment'])) {
            $active_payment_row = $data['draft_payment'];
        } elseif (!empty($data['is_validasi_kasir_mode']) && !empty($data['validasi_kasir'])) {
            $active_payment_row = $data['validasi_kasir'];
        }

        if ($active_payment_row && !empty($data['konsinyasi_items'])) {
            $target_detail_id = (int)($active_payment_row['id_faktur_detail'] ?? 0);
            $target_kd_barang = trim((string)($active_payment_row['kd_barang'] ?? ''));
            foreach ($data['konsinyasi_items'] as $itemCandidate) {
                $candidateId = (int)($itemCandidate['id'] ?? ($itemCandidate['id_faktur_detail'] ?? 0));
                if ($target_detail_id > 0 && $candidateId === $target_detail_id) {
                    $data['first_item'] = $itemCandidate;
                    break;
                }
                if ($target_kd_barang !== '' && ($itemCandidate['kd_barang'] ?? '') === $target_kd_barang) {
                    $data['first_item'] = $itemCandidate;
                    break;
                }
            }
        }

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/keuangan/pembayaran_form.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function simpan($id_faktur = null)
    {
        $faktur = $this->_get_valid_faktur($id_faktur);

        $this->form_validation->set_rules('tanggal_pembayaran', 'Tanggal Pembayaran', 'required');
        $this->form_validation->set_rules('jumlah_pembayaran', 'Jumlah Pembayaran', 'required');
        $this->form_validation->set_rules('metode_pembayaran', 'Metode Pembayaran', 'required');

        if (!$this->form_validation->run()) {
            $this->session->set_flashdata('error', validation_errors('', '<br>'));
            redirect('keuangan/pembayaran/bayar/' . $faktur['id_faktur']);
        }

        $tanggal_pembayaran = $this->input->post('tanggal_pembayaran', true);
        $jumlah_pembayaran = $this->_normalize_amount($this->input->post('jumlah_pembayaran', true));
        $jumlah_diskon = $this->_normalize_amount($this->input->post('jumlah_diskon', true));
        $skema_potongan_z = (int)$this->input->post('skema_potongan_z', true);
        if (!in_array($skema_potongan_z, [0, 20, 40], true)) {
            $skema_potongan_z = 0;
        }
        $metode_pembayaran = trim((string)$this->input->post('metode_pembayaran', true));

        // Validasi metode pembayaran secara dinamis berdasarkan akun Harta aktif di database
        $harta_accounts = $this->M_pembayaran->get_harta_accounts();
        $allowed_account_names = !empty($harta_accounts) ? array_column($harta_accounts, 'nama_akun') : [];

        $is_retur_metode = (
            $metode_pembayaran === 'Q Hutang Non Dagang (Retur Penjualan yg blm dipot)' ||
            $metode_pembayaran === 'Q Hutang Non Dagang' ||
            strtolower($metode_pembayaran) === 'retur'
        );

        $is_valid_metode = (
            $is_retur_metode ||
            $metode_pembayaran === 'bg' ||
            in_array($metode_pembayaran, $allowed_account_names, true)
        );

        // Fallback jika ada akun aktif di master tbkeu_akun
        if (!$is_valid_metode && !empty($metode_pembayaran) && $this->db->table_exists('tbkeu_akun')) {
            $is_valid_metode = $this->db->where('nama_akun', $metode_pembayaran)->where('is_active', 1)->count_all_results('tbkeu_akun') > 0;
        }

        if (!$is_valid_metode) {
            $this->session->set_flashdata('error', 'Metode pembayaran tidak valid.');
            redirect('keuangan/pembayaran/bayar/' . $faktur['id_faktur']);
        }

        if ($is_retur_metode) {
            $saldo_retur = $this->M_pembayaran->get_customer_saldo_retur($faktur['kd_customer']);
            if ($jumlah_pembayaran + $jumlah_diskon > $saldo_retur) {
                $this->session->set_flashdata('error', 'Jumlah pembayaran retur dan diskon melebihi saldo retur customer.');
                redirect('keuangan/pembayaran/bayar/' . $faktur['id_faktur']);
            }
        }
        $tanggal_bg_cair = $this->input->post('tanggal_bg_cair', true);
        $no_bg = trim((string)$this->input->post('no_bg', true));
        $nama_bank = trim((string)$this->input->post('nama_bank', true));
        $keterangan = trim((string)$this->input->post('keterangan', true));
        $is_bg_checked = !empty($this->input->post('is_bg', true));
        $is_pending = ($is_bg_checked || $metode_pembayaran === 'bg');
        $cara_pembayaran_faktur = $is_pending ? 'bg' : strtolower(trim((string)($faktur['cara_pembayaran'] ?? 'cash')));

        if ($is_pending && $this->M_pembayaran->get_pending_bg_payment($faktur['id_faktur'])) {
            $this->session->set_flashdata('warning', 'Masih ada pembayaran BG yang belum cair untuk faktur ini. Anda dapat melakukan pembayaran menggunakan metode lain (seperti Kas atau Transfer) atau mencairkan BG yang ada terlebih dahulu.');
            redirect('keuangan/pembayaran/bayar/' . $faktur['id_faktur']);
        }

        if ($is_pending && empty($tanggal_bg_cair)) {
            $this->session->set_flashdata('error', 'Tanggal cair wajib diisi jika pembayaran adalah BG.');
            redirect('keuangan/pembayaran/bayar/' . $faktur['id_faktur']);
        }

        if ($jumlah_pembayaran <= 0) {
            $this->session->set_flashdata('error', 'Jumlah pembayaran harus lebih dari 0.');
            redirect('keuangan/pembayaran/bayar/' . $faktur['id_faktur']);
        }

        if ($jumlah_pembayaran + $jumlah_diskon > (float)$faktur['sisa_tagihan'] + 1) { // Adding small buffer for floating point
            $this->session->set_flashdata('error', 'Jumlah pembayaran dan diskon tidak boleh melebihi sisa tagihan.');
            redirect('keuangan/pembayaran/bayar/' . $faktur['id_faktur']);
        }

        $created_by = $this->session->userdata('nm_karyawan')
            ?: $this->session->userdata('nama')
            ?: $this->session->userdata('username')
            ?: 'system';

        $qty_konsinyasi = (float)$this->input->post('qty_konsinyasi', true);
        $kd_barang_konsinyasi = trim((string)$this->input->post('kd_barang_konsinyasi', true));
        $id_settlement_konsinyasi = (int)$this->input->post('id_settlement_konsinyasi', true);
        $id_faktur_detail_realisasi = (int)$this->input->post('id_faktur_detail_realisasi', true);

        // Validasi khusus faktur konsinyasi: Qty yang dibeli harus valid
        $is_konsinyasi = strtoupper(substr((string)$faktur['no_faktur'], 0, 1)) === 'K';
        $is_test_market = !empty($faktur['is_test_market']) || strtoupper(substr((string)$faktur['no_faktur'], 0, 1)) === 'T';
        $is_realisasi_barang = $is_konsinyasi || $is_test_market;

        if ($is_realisasi_barang && $qty_konsinyasi <= 0) {
            $this->session->set_flashdata('error', 'Qty barang yang dibeli kios harus lebih dari 0.');
            redirect('keuangan/pembayaran/bayar/' . $faktur['id_faktur']);
            return;
        }

        if ($is_test_market) {
            $position = $this->M_TestMarket->get_position($id_faktur_detail_realisasi, (int)$faktur['id_faktur']);
            if (!$position || $qty_konsinyasi > (float)$position['qty_sisa'] + 0.0001) {
                $this->session->set_flashdata('error', 'Barang Test Market tidak valid atau qty melebihi sisa titipan di kios.');
                redirect('keuangan/pembayaran/bayar/' . $faktur['id_faktur']);
                return;
            }
            $kd_barang_konsinyasi = $position['kd_barang'];
            $nilaiRealisasi = round($qty_konsinyasi * (float)$position['harga_jual'], 2);
            if (abs(($jumlah_pembayaran + $jumlah_diskon) - $nilaiRealisasi) > 1) {
                $this->session->set_flashdata('error', 'Jumlah pembayaran dan diskon harus sesuai dengan qty barang Test Market yang dibeli kios.');
                redirect('keuangan/pembayaran/bayar/' . $faktur['id_faktur']);
                return;
            }
        }

        $no_faktur_konsinyasi = null;
        if ($is_konsinyasi || $is_test_market) {
            $countExisting = $this->db
                ->where('id_faktur', (int)$faktur['id_faktur'])
                ->where('status !=', 'CANCELLED')
                ->count_all_results('tbkeu_pembayaran_faktur');
            $terminKe = $countExisting + 1;
            $no_faktur_konsinyasi = $faktur['no_faktur'] . '-' . $terminKe;
        }

        $data = [
            'id_faktur'           => $faktur['id_faktur'],
            'no_faktur'           => $faktur['no_faktur'],
            'no_faktur_konsinyasi'=> $no_faktur_konsinyasi,
            'tanggal_pembayaran'  => $tanggal_pembayaran,
            'jumlah_pembayaran'   => $jumlah_pembayaran,
            'jumlah_diskon'       => $jumlah_diskon,
            'skema_potongan_z'    => $skema_potongan_z,
            'qty_konsinyasi'      => ($is_realisasi_barang && $qty_konsinyasi > 0) ? $qty_konsinyasi : null,
            'kd_barang'           => ($is_realisasi_barang && !empty($kd_barang_konsinyasi)) ? $kd_barang_konsinyasi : null,
            'id_settlement'       => ($is_konsinyasi && $id_settlement_konsinyasi > 0) ? $id_settlement_konsinyasi : null,
            'id_faktur_detail'    => ($is_realisasi_barang && $id_faktur_detail_realisasi > 0) ? $id_faktur_detail_realisasi : null,
            'qty_realisasi'       => ($is_realisasi_barang && $qty_konsinyasi > 0) ? $qty_konsinyasi : null,
            'metode_pembayaran'   => $metode_pembayaran !== '' ? $metode_pembayaran : null,
            'no_bg'               => $no_bg !== '' ? $no_bg : null,
            'nama_bank'           => $nama_bank !== '' ? $nama_bank : null,
            'cara_pembayaran'     => !empty($cara_pembayaran_faktur) ? $cara_pembayaran_faktur : null,
            'tanggal_bg_cair'     => $is_pending ? $tanggal_bg_cair : null,
            'status_bg'           => $is_pending ? 'pending' : 'not_bg',
            'keterangan'          => $keterangan !== '' ? $keterangan : null,
            'create_by'           => $created_by,
            'create_at'           => date('Y-m-d H:i:s'),
        ];

        $id_pembayaran_draft = (int)$this->input->post('id_pembayaran_draft');
        $save_success = false;

        if ($id_pembayaran_draft > 0) {
            $save_success = $this->M_pembayaran->update_and_post_draft($id_pembayaran_draft, $data);
        } else {
            $save_success = $this->M_pembayaran->insert_payment($data);
        }

        if ($save_success) {
            // Pengembalian plafon: HANYA jika faktur sebelumnya memotong plafon (transfer, bg, tempo)
            if (!$is_pending && ($jumlah_pembayaran + $jumlah_diskon) > 0) {
                $faktur_cp = strtolower(trim((string)($faktur['cara_pembayaran'] ?? '')));
                if (in_array($faktur_cp, ['transfer', 'bg', 'tempo'], true)) {
                    $customer_check = $this->db->get_where('tb_customer', ['kd_customer' => $faktur['kd_customer']])->row_array();
                    if ($customer_check && isset($customer_check['plafon_aktif']) && (float)$customer_check['plafon_aktif'] != 1000) {
                        $restore_amount = (float)($jumlah_pembayaran + $jumlah_diskon);
                        $this->db->set('plafon_aktif', 'plafon_aktif + ' . $restore_amount, FALSE);
                        $this->db->where('kd_customer', $faktur['kd_customer']);
                        $this->db->update('tb_customer');
                    }
                }
            }

            if (!empty($cara_pembayaran_faktur) && in_array($cara_pembayaran_faktur, ['cash', 'transfer', 'bg', 'tempo'], true)) {
                $this->M_pembayaran->update_cara_pembayaran($faktur['id_faktur'], $cara_pembayaran_faktur);
            }

            // Keluarkan stok konsinyasi dari Gdg. Titipan di Kios (gudang_id = 14) senilai qty yang dibeli kios
            if ($is_konsinyasi && !$is_pending && $qty_konsinyasi > 0 && $kd_barang_konsinyasi !== '' && $this->db->table_exists('tberp_stock_ledger')) {
                $this->db->insert('tberp_stock_ledger', [
                    'kd_barang'    => $kd_barang_konsinyasi,
                    'gudang_id'    => '14',
                    'no_lot'       => '',
                    'expired_date' => null,
                    'qty'          => $qty_konsinyasi,
                    'tipe'         => 'OUT',
                    'ref_no'       => $no_faktur_konsinyasi ?: $faktur['no_faktur'],
                    'ref_type'     => 'PEMBAYARAN_KONSINYASI',
                    'created_at'   => date('Y-m-d H:i:s'),
                ]);
            }
            $msg_sukses = ($id_pembayaran_draft > 0) ? 'Draft pembayaran faktur berhasil diposting.' : 'Pembayaran faktur berhasil disimpan.';
            $this->session->set_flashdata('success', $msg_sukses);
            redirect('keuangan/pembayaran/customer/' . rawurlencode($faktur['kd_customer']));
        }

        $this->session->set_flashdata('error', 'Pembayaran gagal disimpan.');
        redirect('keuangan/pembayaran/bayar/' . $faktur['id_faktur']);
    }

    public function cair($id_pembayaran = null)
    {
        $payment = $this->M_pembayaran->get_payment((int)$id_pembayaran);

        if (!$payment) {
            $this->session->set_flashdata('error', 'Data pembayaran tidak ditemukan.');
            redirect('keuangan/pembayaran');
        }

        if (($payment['status_bg'] ?? 'not_bg') === 'not_bg') {
            $this->session->set_flashdata('error', 'Hanya pembayaran tunda/BG yang bisa ditandai cair.');
            redirect('keuangan/pembayaran/bayar/' . $payment['id_faktur']);
        }

        if (($payment['status_bg'] ?? '') === 'cair') {
            $this->session->set_flashdata('warning', 'Pembayaran tunda/BG tersebut sudah ditandai cair.');
            redirect('keuangan/pembayaran/bayar/' . $payment['id_faktur']);
        }

        $user = $this->session->userdata('nm_karyawan')
            ?: $this->session->userdata('nama')
            ?: $this->session->userdata('username')
            ?: 'system';

        $faktur = $this->M_pembayaran->get_faktur_summary((int)$payment['id_faktur']);
        $kd_customer = $faktur ? $faktur['kd_customer'] : '';

        $update_data = [];
        if ($this->input->method() === 'post') {
            $tanggal_pembayaran = $this->input->post('tanggal_pembayaran', true);
            $jumlah_pembayaran = $this->_normalize_amount($this->input->post('jumlah_pembayaran', true));
            $metode_pembayaran = trim((string)$this->input->post('metode_pembayaran', true));
            $no_bg = trim((string)$this->input->post('no_bg', true));
            $nama_bank = trim((string)$this->input->post('nama_bank', true));
            $tanggal_bg_cair = $this->input->post('tanggal_bg_cair', true);
            $keterangan = trim((string)$this->input->post('keterangan', true));
            $cara_pembayaran_faktur = strtolower(trim((string)$this->input->post('cara_pembayaran_faktur', true)));

            if (!empty($tanggal_pembayaran)) {
                $update_data['tanggal_pembayaran'] = $tanggal_pembayaran;
            }
            if ($jumlah_pembayaran > 0) {
                $update_data['jumlah_pembayaran'] = $jumlah_pembayaran;
            }
            if (!empty($metode_pembayaran)) {
                $update_data['metode_pembayaran'] = $metode_pembayaran;
            }
            $update_data['no_bg'] = $no_bg !== '' ? $no_bg : null;
            $update_data['nama_bank'] = $nama_bank !== '' ? $nama_bank : null;
            if (!empty($tanggal_bg_cair)) {
                $update_data['tanggal_bg_cair'] = $tanggal_bg_cair;
            }
            $qty_konsinyasi = (float)$this->input->post('qty_konsinyasi', true);
            $kd_barang_konsinyasi = trim((string)$this->input->post('kd_barang_konsinyasi', true));
            $id_settlement_konsinyasi = (int)$this->input->post('id_settlement_konsinyasi', true);
            $id_faktur_detail_realisasi = (int)$this->input->post('id_faktur_detail_realisasi', true);

            if ($qty_konsinyasi > 0) {
                $update_data['qty_konsinyasi'] = $qty_konsinyasi;
                $update_data['qty_realisasi'] = $qty_konsinyasi;
            }
            if (!empty($kd_barang_konsinyasi)) {
                $update_data['kd_barang'] = $kd_barang_konsinyasi;
            }
            if ($id_settlement_konsinyasi > 0) {
                $update_data['id_settlement'] = $id_settlement_konsinyasi;
            }
            if ($id_faktur_detail_realisasi > 0) {
                $update_data['id_faktur_detail'] = $id_faktur_detail_realisasi;
            }

            if (!empty($cara_pembayaran_faktur) && in_array($cara_pembayaran_faktur, ['cash', 'transfer', 'bg', 'tempo'], true)) {
                $this->M_pembayaran->update_cara_pembayaran($payment['id_faktur'], $cara_pembayaran_faktur);
            }
        }

        if ($this->M_pembayaran->mark_bg_cair($payment['id_pembayaran'], $user, $update_data)) {
            // Restore plafon
            $final_jumlah = isset($update_data['jumlah_pembayaran']) ? (float)$update_data['jumlah_pembayaran'] : (float)$payment['jumlah_pembayaran'];
            $diskon = (float)$payment['jumlah_diskon']; // assuming discount is not updated during cair
            $restore_amount = $final_jumlah + $diskon;
            
            if ($restore_amount > 0 && !empty($kd_customer)) {
                $customer_check = $this->db->get_where('tb_customer', ['kd_customer' => $kd_customer])->row_array();
                if ($customer_check && isset($customer_check['plafon_aktif']) && (float)$customer_check['plafon_aktif'] != 1000) {
                    $this->db->set('plafon_aktif', 'plafon_aktif + ' . $restore_amount, FALSE);
                    $this->db->where('kd_customer', $kd_customer);
                    $this->db->update('tb_customer');
                }
            }

            $this->session->set_flashdata('success', 'Pembayaran BG berhasil ditandai sudah cair dan masuk ke total pembayaran.');
        } else {
            $this->session->set_flashdata('error', 'Status BG gagal diperbarui.');
        }

        if (!empty($kd_customer)) {
            redirect('keuangan/pembayaran/customer/' . rawurlencode($kd_customer));
        } else {
            redirect('keuangan/pembayaran/bayar/' . $payment['id_faktur']);
        }
    }

    public function approve_kasir($id_pembayaran)
    {
        $user = $this->session->userdata('nm_karyawan')
            ?: $this->session->userdata('nama')
            ?: $this->session->userdata('username')
            ?: 'system';
        
        // Cek apakah ada POST data (dari form validasi)
        if ($this->input->server('REQUEST_METHOD') === 'POST') {
            $jumlah_pembayaran = $this->_normalize_amount($this->input->post('jumlah_pembayaran', true));
            $tanggal_pembayaran = $this->input->post('tanggal_pembayaran', true);
            $keterangan = trim((string)$this->input->post('keterangan', true));
            
            // Update the pending payment first
            $this->db->where('id_pembayaran', $id_pembayaran);
            $this->db->where('status_kasir', 'pending_kasir');
            $this->db->update('tbkeu_pembayaran_faktur', [
                'jumlah_pembayaran' => $jumlah_pembayaran,
                'tanggal_pembayaran' => $tanggal_pembayaran,
                'keterangan' => $keterangan !== '' ? $keterangan : null
            ]);
        }

        if ($this->M_pembayaran->approve_kasir_payment($id_pembayaran, $user)) {
            $this->session->set_flashdata('success', 'Pembayaran kasir berhasil divalidasi dan jurnal diterbitkan.');
        } else {
            $this->session->set_flashdata('error', 'Gagal memvalidasi pembayaran kasir.');
        }
        
        $payment = $this->db->get_where('tbkeu_pembayaran_faktur', ['id_pembayaran' => $id_pembayaran])->row_array();
        if ($payment && isset($payment['id_faktur'])) {
            redirect('keuangan/pembayaran/bayar/' . $payment['id_faktur']);
        } else {
            redirect('keuangan/pembayaran');
        }
    }

    private function _get_valid_faktur($id_faktur, $allow_lunas = false)
    {
        $faktur = $this->M_pembayaran->get_faktur_summary($id_faktur);

        if (!$faktur || !in_array($faktur['status'], ['selesai', 'selesai_do'], true)) {
            $this->session->set_flashdata('error', 'Faktur tidak ditemukan atau belum selesai DO.');
            redirect('keuangan/pembayaran');
        }

        if (!$allow_lunas && (float)$faktur['sisa_tagihan'] <= 0) {
            $this->session->set_flashdata('warning', 'Faktur tersebut sudah lunas.');
            redirect('keuangan/pembayaran/customer/' . rawurlencode($faktur['kd_customer']));
        }

        return $faktur;
    }

    private function _normalize_amount($value)
    {
        $value = trim((string)$value);
        $value = str_replace(['Rp', 'rp', ' ', '.'], '', $value);
        $value = str_replace(',', '.', $value);

        return (float)$value;
    }

    // --- KASIR METHODS ---

    public function kasir()
    {
        $keyword = trim((string)$this->input->get('q', true));

        $data['page_title'] = 'KARISMA - KASIR PEMBAYARAN CASH';
        $data['keyword'] = $keyword;
        // Get all unpaid faktur directly instead of grouped by customer
        $data['fakturs'] = $this->M_pembayaran->get_all_unpaid_fakturs_kasir($keyword);
        
        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/keuangan/kasir_customer.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function kasir_customer($kd_customer = null)
    {
        if (empty($kd_customer)) {
            $this->session->set_flashdata('error', 'Customer tidak ditemukan.');
            redirect('keuangan/pembayaran/kasir');
        }

        $kd_customer = rawurldecode($kd_customer);
        $fakturs = $this->M_pembayaran->get_unpaid_faktur_by_customer($kd_customer);

        $data['page_title'] = 'KARISMA - DETAIL PEMBAYARAN KASIR';
        $data['kd_customer'] = $kd_customer;
        $data['fakturs'] = $fakturs;
        $data['customer_name'] = !empty($fakturs) ? $fakturs[0]['nama_customer'] : $kd_customer;

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/keuangan/kasir_faktur_detail.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function kasir_bayar($id_faktur = null)
    {
        $faktur = $this->_get_valid_faktur_kasir($id_faktur, true);
        if (!empty($faktur['is_test_market']) || strtoupper(substr((string)$faktur['no_faktur'], 0, 1)) === 'T') {
            $this->session->set_flashdata('warning', 'Pembayaran Test Market harus memilih barang dan qty yang dibeli kios.');
            redirect('keuangan/pembayaran/bayar/' . $faktur['id_faktur']);
            return;
        }

        $data['page_title'] = 'KARISMA - INPUT PEMBAYARAN CASH KASIR';
        $data['faktur'] = $faktur;
        $data['is_lunas'] = (float)$faktur['sisa_tagihan'] <= 0;
        $data['history'] = $this->M_pembayaran->get_payment_history($faktur['id_faktur'], true);

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/keuangan/kasir_pembayaran_form.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function kasir_simpan($id_faktur = null)
    {
        $faktur = $this->_get_valid_faktur_kasir($id_faktur);
        if (!empty($faktur['is_test_market']) || strtoupper(substr((string)$faktur['no_faktur'], 0, 1)) === 'T') {
            $this->session->set_flashdata('warning', 'Pembayaran Test Market harus memilih barang dan qty yang dibeli kios.');
            redirect('keuangan/pembayaran/bayar/' . $faktur['id_faktur']);
            return;
        }

        $this->form_validation->set_rules('tanggal_pembayaran', 'Tanggal Pembayaran', 'required');
        $this->form_validation->set_rules('jumlah_pembayaran', 'Jumlah Pembayaran', 'required');

        if (!$this->form_validation->run()) {
            $this->session->set_flashdata('error', validation_errors('', '<br>'));
            redirect('keuangan/pembayaran/kasir_bayar/' . $faktur['id_faktur']);
        }

        $tanggal_pembayaran = $this->input->post('tanggal_pembayaran', true);
        $jumlah_pembayaran = $this->_normalize_amount($this->input->post('jumlah_pembayaran', true));
        $keterangan = trim((string)$this->input->post('keterangan', true));

        if ($jumlah_pembayaran <= 0) {
            $this->session->set_flashdata('error', 'Jumlah pembayaran harus lebih dari 0.');
            redirect('keuangan/pembayaran/kasir_bayar/' . $faktur['id_faktur']);
        }

        if ($jumlah_pembayaran > (float)$faktur['sisa_tagihan'] + 1) { 
            $this->session->set_flashdata('error', 'Jumlah pembayaran tidak boleh melebihi sisa tagihan.');
            redirect('keuangan/pembayaran/kasir_bayar/' . $faktur['id_faktur']);
        }

        $created_by = $this->session->userdata('nm_karyawan')
            ?: $this->session->userdata('nama')
            ?: $this->session->userdata('username')
            ?: 'system';

        $data = [
            'id_faktur'           => $faktur['id_faktur'],
            'no_faktur'           => $faktur['no_faktur'],
            'tanggal_pembayaran'  => $tanggal_pembayaran,
            'jumlah_pembayaran'   => $jumlah_pembayaran,
            'jumlah_diskon'       => 0,
            'metode_pembayaran'   => 'Q Kas',
            'cara_pembayaran'     => 'cash',
            'status_bg'           => 'not_bg',
            'status_kasir'        => 'pending_kasir',
            'keterangan'          => $keterangan !== '' ? $keterangan : null,
            'create_by'           => $created_by,
            'create_at'           => date('Y-m-d H:i:s'),
        ];

        if ($this->M_pembayaran->insert_payment($data)) {
            $this->session->set_flashdata('success', 'Pembayaran cash berhasil disubmit. Menunggu validasi dari KIU KEU.');
            redirect('keuangan/pembayaran/kasir_customer/' . rawurlencode($faktur['kd_customer']));
        }

        $this->session->set_flashdata('error', 'Pembayaran gagal disimpan.');
        redirect('keuangan/pembayaran/kasir_bayar/' . $faktur['id_faktur']);
    }

    private function _get_valid_faktur_kasir($id_faktur, $allow_lunas = false)
    {
        $faktur = $this->M_pembayaran->get_faktur_summary($id_faktur);

        if (!$faktur || !in_array($faktur['status'], ['selesai', 'selesai_do'], true)) {
            $this->session->set_flashdata('error', 'Faktur tidak ditemukan atau belum selesai DO.');
            redirect('keuangan/pembayaran/kasir');
        }

        if (!$allow_lunas && (float)$faktur['sisa_tagihan'] <= 0) {
            $this->session->set_flashdata('warning', 'Faktur tersebut sudah lunas.');
            redirect('keuangan/pembayaran/kasir_customer/' . rawurlencode($faktur['kd_customer']));
        }

        return $faktur;
    }

    /**
     * AJAX endpoint untuk unpost pembayaran faktur dan membatalkan jurnal terkait
     */
    public function ajax_unpost_pembayaran()
    {
        if ($this->input->method() !== 'post') {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['success' => false, 'message' => 'Metode request tidak valid.']));
        }

        $id_pembayaran = (int)$this->input->post('id_pembayaran');
        $reason = trim((string)$this->input->post('reason', true));

        if ($id_pembayaran <= 0) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['success' => false, 'message' => 'ID Pembayaran tidak valid.']));
        }

        $user = $this->session->userdata('nm_karyawan')
            ?: $this->session->userdata('nama')
            ?: $this->session->userdata('username')
            ?: 'User Keuangan';

        $result = $this->M_pembayaran->unpost_payment($id_pembayaran, $user, $reason);

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($result));
    }

    /**
     * AJAX endpoint untuk posting kembali pembayaran faktur yang unposted
     */
    public function ajax_post_pembayaran()
    {
        if ($this->input->method() !== 'post') {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['success' => false, 'message' => 'Metode request tidak valid.']));
        }

        $id_pembayaran = (int)$this->input->post('id_pembayaran');

        if ($id_pembayaran <= 0) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['success' => false, 'message' => 'ID Pembayaran tidak valid.']));
        }

        $user = $this->session->userdata('nm_karyawan')
            ?: $this->session->userdata('nama')
            ?: $this->session->userdata('username')
            ?: 'User Keuangan';

        $result = $this->M_pembayaran->post_payment($id_pembayaran, $user);

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($result));
    }

    /**
     * Tampilan cetak bukti/voucher pembayaran faktur
     */
    public function print_bukti($id_pembayaran = null)
    {
        $id_pembayaran = (int)$id_pembayaran;
        if ($id_pembayaran <= 0) {
            show_404();
        }

        $payment = $this->M_pembayaran->get_payment_detail_for_print($id_pembayaran);
        if (!$payment) {
            show_404();
        }

        $total_bayar = (float)$payment['jumlah_pembayaran'] + (float)($payment['jumlah_diskon'] ?? 0);
        $data['payment'] = $payment;
        $data['terbilang'] = $this->M_pembayaran->terbilang($total_bayar);
        $data['page_title'] = 'BUKTI PEMBAYARAN FAKTUR - ' . ($payment['no_faktur'] ?? '');

        $this->load->view('content/keuangan/pembayaran_bukti_print.php', $data);
    }

    /**
     * Cetak Faktur Realisasi Penjualan Konsinyasi untuk dilaporkan ke Supplier
     */
    public function print_faktur_konsinyasi($id_pembayaran = null)
    {
        $id_pembayaran = (int)$id_pembayaran;
        $payment = $this->db->get_where('tbkeu_pembayaran_faktur', ['id_pembayaran' => $id_pembayaran])->row_array();
        if (!$payment) {
            show_404();
            return;
        }

        $this->load->model('M_Konsinyasi');

        // Ambil entitas faktur konsinyasi resmi dari tb_konsinyasi_faktur
        $fakturKonsinyasi = $this->M_Konsinyasi->get_faktur_konsinyasi_by_payment($id_pembayaran);

        // Cari nomor urutan pembayaran ke berapa untuk faktur ini
        $allPayments = $this->db
            ->select('id_pembayaran')
            ->where('id_faktur', (int)$payment['id_faktur'])
            ->where('status !=', 'CANCELLED')
            ->order_by('id_pembayaran', 'ASC')
            ->get('tbkeu_pembayaran_faktur')
            ->result_array();

        $paymentIndex = 1;
        foreach ($allPayments as $idx => $p) {
            if ((int)$p['id_pembayaran'] === $id_pembayaran) {
                $paymentIndex = $idx + 1;
                break;
            }
        }

        $noFakturKonsinyasi = !empty($fakturKonsinyasi['no_faktur_konsinyasi'])
            ? $fakturKonsinyasi['no_faktur_konsinyasi']
            : (!empty($payment['no_faktur_konsinyasi']) ? $payment['no_faktur_konsinyasi'] : ($payment['no_faktur'] . '-' . $paymentIndex));

        // Cari settlement terkait faktur ini:
        $settlement = null;
        if (!empty($fakturKonsinyasi['id_settlement'])) {
            $settlement = $this->db->get_where('tb_konsinyasi_settlement', ['id_settlement' => (int)$fakturKonsinyasi['id_settlement']])->row_array();
        }
        if (!$settlement && $this->db->field_exists('id_pembayaran', 'tb_konsinyasi_settlement')) {
            $settlement = $this->db
                ->where('id_pembayaran', $id_pembayaran)
                ->order_by('id_settlement', 'DESC')
                ->get('tb_konsinyasi_settlement')
                ->row_array();
        }
        if (!$settlement) {
            $settlement = $this->db
                ->where('id_faktur', (int)$payment['id_faktur'])
                ->where_in('status', ['LAKU', 'BILLED'])
                ->order_by('id_settlement', 'DESC')
                ->get('tb_konsinyasi_settlement')
                ->row_array();
        }
        if (!$settlement) {
            $settlement = $this->db
                ->where('id_faktur', (int)$payment['id_faktur'])
                ->order_by('id_settlement', 'DESC')
                ->get('tb_konsinyasi_settlement')
                ->row_array();
        }

        if (!$settlement) {
            if (!empty($fakturKonsinyasi)) {
                $settlement = [
                    'id_settlement'       => null,
                    'id_faktur'           => (int)$payment['id_faktur'],
                    'no_faktur'           => $fakturKonsinyasi['no_faktur_konsinyasi'],
                    'kd_barang'           => $fakturKonsinyasi['kd_barang'],
                    'nama_barang'         => $fakturKonsinyasi['nama_barang'],
                    'satuan'              => $fakturKonsinyasi['satuan'] ?: 'PCS',
                    'hrg_jual'            => (float)$fakturKonsinyasi['hrg_satuan'],
                    'qty_terjual'         => (float)$fakturKonsinyasi['qty'],
                    'qty_net'             => (float)$fakturKonsinyasi['qty'],
                    'subtotal_jual'       => (float)$fakturKonsinyasi['subtotal'],
                    'customer_name'       => $fakturKonsinyasi['nama_customer'],
                    'tanggal_settlement'  => $fakturKonsinyasi['tanggal_faktur'],
                    'status'              => 'LAKU',
                ];
            } else {
                $this->session->set_flashdata('error', 'Data penyelesaian faktur tidak ditemukan.');
                redirect('keuangan/pembayaran');
                return;
            }
        }

        // Pastikan kuantitas laku yang dicetak sesuai kuantitas yang dibayar pada pembayaran ini
        $qtyCetak = !empty($fakturKonsinyasi['qty']) && (float)$fakturKonsinyasi['qty'] > 0
            ? (float)$fakturKonsinyasi['qty']
            : ((!empty($payment['qty_konsinyasi']) && (float)$payment['qty_konsinyasi'] > 0) ? (float)$payment['qty_konsinyasi'] : (float)$settlement['qty_net']);

        $settlement['qty_terjual']   = $qtyCetak;
        $settlement['qty_net']       = $qtyCetak;
        $settlement['subtotal_jual'] = round((float)$settlement['qty_net'] * (float)$settlement['hrg_jual'], 2);

        // Sematkan nomor faktur konsinyasi resmi
        $settlement['no_faktur_asli']       = $payment['no_faktur'];
        $settlement['no_faktur_konsinyasi'] = $noFakturKonsinyasi;
        $settlement['payment_ke']           = $paymentIndex;
        $settlement['total_termin']         = count($allPayments);

        $fakturDetail = $this->db
            ->where('id_faktur', (int) $settlement['id_faktur'])
            ->where('kd_barang', $settlement['kd_barang'])
            ->get('tbso_faktur_detail')
            ->row_array();

        $fakturInduk = $this->db->get_where('tbso_faktur_penjualan', ['id_faktur' => (int) $payment['id_faktur']])->row_array();
        $customer = null;
        if ($fakturInduk && !empty($fakturInduk['kd_customer'])) {
            $customer = $this->db->get_where('tb_customer', ['kd_customer' => $fakturInduk['kd_customer']])->row_array();
        }

        $so = null;
        if (!empty($settlement['id_so'])) {
            $so = $this->db->get_where('tbso_sales_order', ['id_so' => (int) $settlement['id_so']])->row_array();
        } elseif ($fakturInduk && !empty($fakturInduk['id_so'])) {
            $so = $this->db->get_where('tbso_sales_order', ['id_so' => (int) $fakturInduk['id_so']])->row_array();
        }

        $totalJual = (float) ($fakturKonsinyasi['subtotal'] ?? $settlement['subtotal_jual'] ?? 0);
        $terbilang = $this->M_pembayaran->terbilang($totalJual);

        $data['page_title']           = 'Faktur Realisasi Penjualan Konsinyasi - ' . $noFakturKonsinyasi;
        $data['no_faktur_konsinyasi'] = $noFakturKonsinyasi;
        $data['faktur_konsinyasi']    = $fakturKonsinyasi;
        $data['payment']              = $payment;
        $data['settlement']           = $settlement;
        $data['faktur_detail']        = $fakturDetail;
        $data['faktur_induk']         = $fakturInduk;
        $data['customer']             = $customer;
        $data['so']                   = $so;
        $data['terbilang']            = $terbilang;
        $data['total_jual']           = $totalJual;

        $this->load->view('content/purchasing/konsinyasi/faktur_konsinyasi_print.php', $data);
    }

    /**
     * AJAX endpoint: Hapus pembayaran berstatus draft secara permanen
     */
    public function ajax_delete_pembayaran()
    {
        $id_pembayaran = (int)$this->input->post('id_pembayaran');
        if ($id_pembayaran <= 0) {
            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['success' => false, 'message' => 'ID pembayaran tidak valid.']));
        }

        $result = $this->M_pembayaran->delete_draft_payment($id_pembayaran);

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($result));
    }
}
