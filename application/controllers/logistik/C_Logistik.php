<!-- controller/C_Logistik.php -->
<?php
defined('BASEPATH') or exit('No direct script access allowed');

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class C_Logistik extends CI_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->model('M_Logistik');
        $this->load->model('M_Keuangan');
        $this->load->model('M_Checker');
        $this->load->helper('stock_helper');
        $this->load->helper('login_auth');
        is_logged_in();
    }

    private function _ensureSoRouteColumn()
    {
        if ($this->db->field_exists('kd_rute', 'tbso_sales_order')) {
            return;
        }

        $this->load->dbforge();
        $this->dbforge->add_column('tbso_sales_order', [
            'kd_rute' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
                'after'      => 'kd_customer',
            ],
        ]);
    }

    private function _ensureSoSedangVerifikasiStatus()
    {
        $column = $this->db->query("SHOW COLUMNS FROM tbso_sales_order LIKE 'status'")->row_array();
        $type = strtolower((string)($column['Type'] ?? ''));
        if (strpos($type, "'sedang_verifikasi'") !== false && strpos($type, "'siap_faktur'") !== false && strpos($type, "'partial'") !== false) {
            return;
        }

        $this->db->query("
            ALTER TABLE tbso_sales_order
            MODIFY COLUMN status ENUM('draft','open','sedang_verifikasi','siap_faktur','partial','completed','cancelled')
            NOT NULL DEFAULT 'draft'
        ");
    }

    private function _ensureFakturStatusEnum()
    {
        $column = $this->db->query("SHOW COLUMNS FROM tbso_faktur_penjualan LIKE 'status'")->row_array();
        $type = strtolower((string)($column['Type'] ?? ''));
        if (strpos($type, "'selesai'") !== false && strpos($type, "'draft'") !== false && strpos($type, "'proses_do'") !== false) {
            return;
        }

        $this->db->query("
            ALTER TABLE tbso_faktur_penjualan
            MODIFY COLUMN status ENUM('draft','confirmed','proses_do','selesai','selesai_do','cancelled')
            NOT NULL DEFAULT 'confirmed' COMMENT 'draft | confirmed | proses_do | selesai | cancelled'
        ");
    }

    private function _ensureSoLoadingVerificationColumns()
    {
        $this->load->dbforge();

        if (!$this->db->field_exists('qty_siap_faktur', 'tbso_sales_order_detail')) {
            $this->dbforge->add_column('tbso_sales_order_detail', [
                'qty_siap_faktur' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '12,3',
                    'null'       => true,
                    'after'      => 'qty_faktur',
                ],
            ]);
        }
        if (!$this->db->field_exists('qty_tidak_terkirim', 'tbso_sales_order_detail')) {
            $this->dbforge->add_column('tbso_sales_order_detail', [
                'qty_tidak_terkirim' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '12,3',
                    'default'    => 0,
                    'null'       => false,
                    'after'      => 'qty_siap_faktur',
                ],
            ]);
        }
        if (!$this->db->field_exists('verifikasi_loading_status', 'tbso_sales_order_detail')) {
            $this->dbforge->add_column('tbso_sales_order_detail', [
                'verifikasi_loading_status' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'default'    => 'pending',
                    'null'       => false,
                    'after'      => 'qty_tidak_terkirim',
                ],
            ]);
        }
        if (!$this->db->field_exists('verifikasi_loading_note', 'tbso_sales_order_detail')) {
            $this->dbforge->add_column('tbso_sales_order_detail', [
                'verifikasi_loading_note' => [
                    'type' => 'TEXT',
                    'null' => true,
                    'after' => 'verifikasi_loading_status',
                ],
            ]);
        }
        if (!$this->db->field_exists('verifikasi_loading_by', 'tbso_sales_order_detail')) {
            $this->dbforge->add_column('tbso_sales_order_detail', [
                'verifikasi_loading_by' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'null'       => true,
                    'after'      => 'verifikasi_loading_note',
                ],
            ]);
        }
        if (!$this->db->field_exists('verifikasi_loading_at', 'tbso_sales_order_detail')) {
            $this->dbforge->add_column('tbso_sales_order_detail', [
                'verifikasi_loading_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                    'after' => 'verifikasi_loading_by',
                ],
            ]);
        }
        if (!$this->db->field_exists('checker_loaded', 'tbso_sales_order_detail')) {
            $this->dbforge->add_column('tbso_sales_order_detail', [
                'checker_loaded' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                    'null'       => false,
                    'after'      => 'verifikasi_loading_at',
                ],
            ]);
        }
    }

    private function _ensureSoLoadingPlanColumns()
    {
        $this->load->dbforge();

        $columns = [
            'loading_tgl_pengiriman' => [
                'type' => 'DATE',
                'null' => true,
                'after' => 'kd_rute',
            ],
            'loading_jenis_pengiriman' => [
                'type' => 'VARCHAR',
                'constraint' => 30,
                'default' => 'expedisi_kantor',
                'null' => false,
                'after' => 'loading_tgl_pengiriman',
            ],
            'loading_driver' => [
                'type' => 'VARCHAR',
                'constraint' => 100,
                'null' => true,
                'after' => 'loading_jenis_pengiriman',
            ],
            'loading_nolambung' => [
                'type' => 'VARCHAR',
                'constraint' => 100,
                'null' => true,
                'after' => 'loading_driver',
            ],
            'loading_urutan' => [
                'type' => 'INT',
                'constraint' => 11,
                'default' => 0,
                'null' => false,
                'after' => 'loading_nolambung',
            ],
        ];

        foreach ($columns as $field => $definition) {
            if (!$this->db->field_exists($field, 'tbso_sales_order')) {
                $this->dbforge->add_column('tbso_sales_order', [$field => $definition]);
            }
        }
    }

    private function _ensureOpPlatMetadataColumns()
    {
        if ($this->db->field_exists('tipe_kendaraan', 'tb_op_plat') && $this->db->field_exists('tahun', 'tb_op_plat')) {
            return;
        }

        $this->load->dbforge();
        if (!$this->db->field_exists('tipe_kendaraan', 'tb_op_plat')) {
            $this->dbforge->add_column('tb_op_plat', [
                'tipe_kendaraan' => [
                    'type' => 'VARCHAR',
                    'constraint' => 20,
                    'null' => true,
                    'after' => 'nm_truk',
                ],
            ]);
        }
        if (!$this->db->field_exists('tahun', 'tb_op_plat')) {
            $this->dbforge->add_column('tb_op_plat', [
                'tahun' => [
                    'type' => 'SMALLINT',
                    'unsigned' => true,
                    'null' => true,
                    'after' => 'tipe_kendaraan',
                ],
            ]);
        }
    }

    public function index()
    {
        $this->_ensureOpPlatMetadataColumns();
        $data['page_title'] = 'KARISMA - LOGISTIK';
        $data['dataplat']   = $this->M_Logistik->getallplat();
        $data['driver']    = $this->M_Logistik->getAllDriver();
        $data['driverurut']   = $this->M_Logistik->getnorutdriveractive();
        $data['helper']    = $this->M_Logistik->getAllHelper();
        $data['kd_driver']  = $this->M_Logistik->kd_driver();
        $data['kd_helper']  = $this->M_Logistik->kd_helper();


        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/bodylogistik.php', $data);
        $this->load->view('partial/main/footer.php');
        $this->load->view('content/logistik/ajaxlogistik');
    }


    public function addplat()
    {
        $kdplat = $this->input->post('kd_plat_isi');
        $noplat = $this->input->post('plat_isi');

        $dataplat = array(
            'noplat'    => $noplat,
            'nm_truk'   => $kdplat,
            'tipe_kendaraan' => strtoupper(trim((string)$this->input->post('tipe_kendaraan', true))),
            'tahun' => (int)$this->input->post('tahun', true),
        );
        $this->M_Logistik->addnoplatbaru($dataplat);
        redirect('truckoprational');
    }
    public function editplat()
    {
        $id     = $this->input->post('id_isi');
        $kdplat = $this->input->post('kd_plat_isi');
        $noplat = $this->input->post('plat_isi');

        $dataplat = array(
            'noplat'    => $noplat,
            'nm_truk'   => $kdplat,
            'tipe_kendaraan' => strtoupper(trim((string)$this->input->post('tipe_kendaraan', true))),
            'tahun' => (int)$this->input->post('tahun', true),
        );
        $this->M_Logistik->editnoplat($id, $dataplat);
        redirect('truckoprational');
    }
    public function hapusplat()
    {
        $id     = $this->input->post('id_isi');

        $this->M_Logistik->deletenoplat($id);
        redirect('truckoprational');
    }
    public function addriver()
    {
        $kd_driver  = $this->input->post('kd_driver');
        $nmdriver   = $this->input->post('driver_isi');
        $stsisi     = $this->input->post('sts_select');

        $dataplat = array(
            'kd_driver' => $kd_driver,
            'nama_driver'   => $nmdriver,
            'status'   => $stsisi
        );
        $this->M_Logistik->adddriverbaru($dataplat);
        redirect('truckoprational');
    }
    public function editdriver()
    {
        $kd_driver  = $this->input->post('kd_driver');
        $nmdriver   = $this->input->post('driver_isi');

        $dataplat = array(
            'kd_driver' => $kd_driver,
            'nama_driver'   => $nmdriver,
        );
        $this->M_Logistik->editdriver($kd_driver, $dataplat);
        redirect('truckoprational');
    }
    public function activedrver($kd_driver)
    {
        $dataupdate = array(
            'status' => 'ACTIVE'
        );
        $this->M_Logistik->editdriver($kd_driver, $dataupdate);
        redirect('truckoprational');
    }
    public function nonactivedriver($kd_driver)
    {
        $dataupdate = array(
            'status' => 'NON-ACTIVE'
        );
        $this->M_Logistik->editdriver($kd_driver, $dataupdate);
        redirect('truckoprational');
    }
    public function hapusdriver()
    {
        $id     = $this->input->post('id_isi');

        $this->M_Logistik->hapusdriver($id);
        redirect('truckoprational');
    }
    public function tambahpenggunadriver()
    {
    }
    public function deleveriorder()
    {
        $data['page_title'] = 'KARISMA - LOGISTIK';
        $data['deliveri']   = $this->M_Logistik->get_deliv_logistik()->result();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/orderdriver.php', $data);
        $this->load->view('partial/main/footer.php');
        $this->load->view('content/logistik/ajaxorderdriver');
    }
    public function tambahorderdriver()
    {
        $data['page_title'] = 'KARISMA - LOGISTIK';
        $data['driver'] = $this->M_Logistik->get_all_driver();
        $data['helper'] = $this->M_Logistik->select_kd_helper();
        $data['kdorder'] = $this->M_Logistik->get_kd_order();
        $data['kdtruk'] = $this->M_Logistik->select_kd_truk();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/tambahorderdriver.php', $data);
        $this->load->view('partial/main/footer.php');
        $this->load->view('content/logistik/ajaxorderdriver');
    }
    public function editdeliv($kd)
    {
        $data['page_title'] = 'KARISMA - LOGISTIK';
        $data['deliv'] = $this->M_Logistik->get_deliv($kd);
        $data['kdtruk'] = $this->M_Logistik->select_kd_truk();
        $data['driver'] = $this->M_Logistik->get_all_driver();
        $data['helper'] = $this->M_Logistik->select_kd_helper();
        $data['status'] = $this->M_Logistik->detail_deliv($kd);

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/editorderdriver.php', $data);
        $this->load->view('partial/main/footer.php');
        $this->load->view('content/logistik/ajaxorderdriver');
    }
    // public function addorderdeliv1()
    // {
    //     $kdorder    = $this->input->post('kd_order_i');
    //     $tglorder   = $this->input->post('tgl_deliv_i');
    //     $nmdriver   = $this->input->post('nm_driver_i');
    //     $kdtruk     = $this->input->post('kd_truk_i');
    //     $destinasi  = $this->input->post('destinsasi_i');
    //     $nmtoko     = $this->input->post('nm_toko_i');
    //     if (!empty($kdorder) && !empty($tglorder) && !empty($nmdriver) && !empty($kdtruk) && !empty($destinasi) && !empty($nmtoko)) {
    //         foreach ($kdorder as $key => $value) {
    //             $this->db->insert('tb_log_tracking', $value);
    //         }
    //     }
    //     redirect('deliveriorder');
    // }

    public function addorderdeliv()
    {
        $kdorder    = $this->input->post('kd_order_i');
        $tglorder   = $this->input->post('tgl_deliv_i');

        $dataOrder  = array(
            'kd_order'  => $kdorder,
            'tgl_jalan' => $tglorder,
        );

        $jumlah = count($this->input->post('nm_driver_i[]'));
        for ($i = 0; $i < $jumlah; $i++) {
            $data = array(
                'norut' => $this->input->post('no_urut_i')[$i],
                'kd_deliveri' => $this->input->post('kd_order_i'),
                'tgl_jalan' => $this->input->post('tgl_deliv_i'),
                'kd_driver' => $this->input->post('kd_driver_i')[$i],
                'kd_helper' => $this->input->post('helper_i')[$i],
                'kd_truk' => $this->input->post('kd_truk_i')[$i],
                'destinasi' => $this->input->post('destinsasi_i')[$i],
                'jml_kios' => $this->input->post('jml_kios')[$i],
                'tonase' => $this->input->post('tonase_i')[$i],
                'kubikasi' => $this->input->post('kubikasi_i')[$i],
                'sts_driver' => $this->input->post('sts_driver[]')[$i],
                'keterangan' => $this->input->post('keterangan_i[]')[$i]
            );

            $datatmp = array(
                'kd_deliveri' => $this->input->post('kd_order_i'),
                'tgl_jalan' => $this->input->post('tgl_deliv_i'),
                'kd_driver' => $this->input->post('kd_driver_i')[$i],
                'kd_helper' => $this->input->post('helper_i')[$i],
                'kd_truk' => $this->input->post('kd_truk_i')[$i],
                'destinasi' => $this->input->post('destinsasi_i')[$i],
                'status' => $this->input->post('sts_driver[]')[$i],
            );
            $this->M_Logistik->insert_tmp_lap_distribusi($datatmp);
            $this->M_Logistik->insert_detail_order_driver($data);
        }
        $this->M_Logistik->insert_deliveri_order($dataOrder);
        redirect('deliveriorder');
    }
    public function editorderdeliver()
    {
        $kdorder    = $this->input->post('kd_order_i');
        $tglorder   = $this->input->post('tgl_deliv_i');

        $dataOrder  = array(
            'kd_order'  => $kdorder,
            'tgl_jalan' => $tglorder,
        );

        $jumlah = count($this->input->post('nm_driver_i[]'));
        for ($i = 0; $i < $jumlah; $i++) {
            $data = array(
                'norut' => $this->input->post('no_urut_i')[$i],
                'kd_deliveri' => $this->input->post('kd_order_i'),
                'tgl_jalan' => $this->input->post('tgl_deliv_i'),
                'kd_driver' => $this->input->post('kd_driver_i')[$i],
                'kd_helper' => $this->input->post('helper_i')[$i],
                'kd_truk' => $this->input->post('kd_truk_i')[$i],
                'destinasi' => $this->input->post('destinsasi_i')[$i],
                'jml_kios' => $this->input->post('jml_kios')[$i],
                'tonase' => $this->input->post('tonase_i')[$i],
                'kubikasi' => $this->input->post('kubikasi_i')[$i],
                'sts_driver' => $this->input->post('sts_driver[]')[$i],
                'keterangan' => $this->input->post('keterangan_i[]')[$i]
            );
            $this->M_Logistik->insert_detail_order_driver($data);
        }
        $this->M_Logistik->insert_deliveri_order($dataOrder);
        redirect('deliveriorder');
    }

    function select_kd_truk()
    {
        $nm_truk = $this->input->post('nm_truk[]');
        $data = $this->M_Logistik->select_kd_truk($nm_truk);

        echo json_encode($data);
    }

    // public function addorderdeliv()
    // {
    //     $kdorder    = $this->input->post('kd_order_i');
    //     $tglorder   = $this->input->post('tgl_deliv_i');

    //     $dataOrder  = array(
    //         'kd_order'  => $kdorder,
    //         'tgl_jalan' => $tglorder,
    //     );

    //     $jumlah = count($this->input->post('nm_driver_i'));
    //     for ($i = 0; $i < $jumlah; $i++) {
    //         $data = array(
    //             'kd_deliveri' => $this->input->post('kd_order_i'),
    //             'tgl_jalan' => $this->input->post('tgl_deliv_i'),
    //             'kd_driver' => $this->input->post('nm_driver_i')[$i],
    //             'kd_truk' => $this->input->post('kd_truk_i')[$i],
    //             'destinasi' => $this->input->post('destinsasi_i')[$i],
    //             'nm_toko' => $this->input->post('nm_toko_i')[$i]
    //         );
    //         $this->M_Logistik->insert_detail_order_driver($data);
    //     }
    //     $this->M_Logistik->insert_deliveri_order($dataOrder);
    //     redirect('deliveriorder');
    // }

    function select2driver()
    {
        $kduser = $this->input->post('nm_driver_i')[''];
        $data   = $this->M_Logistik->get_driver($kduser);
        echo json_encode($data);
    }

    public function det_deliveri($kd_deliveri)
    {
        $data['page_title'] = 'KARISMA - LOGISTIK';
        $data['kd'] = $kd_deliveri;
        $data['order_deliv'] = $this->M_Logistik->get_order($kd_deliveri);
        $data['detail']   = $this->M_Logistik->get_det_deliv($kd_deliveri)->result();
        $data['helper'] = $this->M_Logistik->select_kd_helper();
        $data['kdtruk'] = $this->M_Logistik->select_kd_truk();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/detailorder.php', $data);
        $this->load->view('partial/main/footer.php');
        $this->load->view('content/logistik/ajaxlogistik.php');
        $this->load->view('content/logistik/modaldetaildriverorder.php');
    }
    public function add_pending_driver()
    {
        $id    = $this->input->post('id_isi');
        $pending    = $this->input->post('pnd_isi');

        $result = array();
        foreach ($_POST['kd_deliv_isi'] as $i => $val) {
            $result[] = array(
                'kd_deliveri' => $this->input->post('kd_deliv_isi')[$i],
                'tgl_jalan' => $this->input->post('tgl_isi')[$i],
                'kd_driver' => $this->input->post('driver_isi')[$i],
                'kd_truk' => $this->input->post('truk_isi')[$i],
                'destinasi' => $this->input->post('destinasi_isi')[$i],
                'nm_toko' => $this->input->post('tko_isi')[$i],
                'note_pending' => $pending
            );
        }
        $this->db->insert_batch('tb_driver_pending', $result);
        $this->db->where_in('id', $id);
        $this->db->delete('tb_det_tracking_driver');

        redirect('deliveriorder');
    }
    public function det_driver($kdorder, $kddriver)
    {
        $data['page_title'] = 'KARISMA - LOGISTIK';
        $data['kd'] = $this->M_Logistik->get_kd($kdorder)->result();
        $data['detail']   = $this->M_Logistik->get_det_jalan_driver($kdorder, $kddriver)->result();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/detaildriver.php', $data);
        $this->load->view('partial/main/footer.php');
        $this->load->view('content/logistik/ajaxlogistik.php');
        $this->load->view('content/logistik/modaldetaildriverorder.php');
    }
    public function driver_pending()
    {
        $data['page_title'] = 'KARISMA - LOGISTIK';
        $data['driver'] = $this->M_Logistik->get_pnd_driver()->result();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/driverpending.php', $data);
        $this->load->view('partial/main/footer.php');
    }
    public function det_pnd_driver($kdorder, $kddriver)
    {
        $data['page_title'] = 'KARISMA - LOGISTIK';
        $data['kd']         = $this->M_Logistik->get_kd_det_pnd($kdorder)->result();
        $data['detail']     = $this->M_Logistik->get_det_driver_pnd($kdorder, $kddriver)->result();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/det_pnd_driver.php', $data);
        $this->load->view('partial/main/footer.php');
        $this->load->view('content/logistik/ajaxlogistik.php');
        $this->load->view('content/logistik/modaldetaildriverorder.php');
    }
    public function tracking_driver()
    {
        $data['page_title'] = 'KARISMA - LOGISTIK';
        $data['driver'] = $this->M_Logistik->get_data_driver()->result();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/driver_tracking.php', $data);
        $this->load->view('partial/main/footer.php');
    }
    public function detail_tracking_driver($kd)
    {
        $data['page_title'] = 'KARISMA - LOGISTIK';
        $data['driver'] = $this->M_Logistik->get_det_data_driver($kd)->result();
        $data['detail'] = $this->M_Logistik->get_det_tracking($kd)->result();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/det_tracking_driver.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    // public function export_tracking_driver()
    // {
    //     include APPPATH . 'third_party/PHPExcel/PHPExcel.php';
    //     $excel->getProperties()->setCreator('it_karisma')
    //         ->setLastModifiedBy('tracking_driver_')
    //         ->setTitle("Tracking All Driver")
    //         ->setSubject("Tracking All Driver")
    //         ->setDescription("Tracking All Driver")
    //         ->setKeywords("Tracking Driver");

    //     $style_col = array(
    //         'font' => array('bold' => true),
    //         'alignment' => array(
    //             'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
    //             'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER
    //         ),
    //         'borders' => array(
    //             'top' => array('style'  => PHPExcel_Style_Border::BORDER_THIN),
    //             'right' => array('style'  => PHPExcel_Style_Border::BORDER_THIN),
    //             'bottom' => array('style'  => PHPExcel_Style_Border::BORDER_THIN),
    //             'left' => array('style'  => PHPExcel_Style_Border::BORDER_THIN)
    //         )
    //     );

    //     $style_row = array(
    //         'alignment' => array(
    //             'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER
    //         ),
    //         'borders' => array(
    //             'top' => array('style'  => PHPExcel_Style_Border::BORDER_THIN),
    //             'right' => array('style'  => PHPExcel_Style_Border::BORDER_THIN),
    //             'bottom' => array('style'  => PHPExcel_Style_Border::BORDER_THIN),
    //             'left' => array('style'  => PHPExcel_Style_Border::BORDER_THIN)
    //         )
    //     );

    //     $excel->setActiveSheetIndex(0)->setCellValue('A1', "Tracking Driver");
    //     $excel->getActiveSheet()->mergeCells('A1:J1');
    //     $excel->getActiveSheet()->getStyle('A1')->getFont()->setBold(TRUE);
    //     $excel->getActiveSheet()->getStyle('A1')->getFont()->setSize(15);
    //     $excel->getActiveSheet()->getStyle('A1')->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);

    //     $excel->setActiveSheetIndex(0)->setCellValue('A3', "NO");
    //     $excel->setActiveSheetIndex(0)->setCellValue('B3', "KODE DELIVERI");
    //     $excel->setActiveSheetIndex(0)->setCellValue('C3', "TANGGAL JALAN");
    //     $excel->setActiveSheetIndex(0)->setCellValue('D3', "NO JALAN");
    //     $excel->setActiveSheetIndex(0)->setCellValue('E3', "NAMA DRIVER");
    //     $excel->setActiveSheetIndex(0)->setCellValue('F3', "KODE TRUK");
    //     $excel->setActiveSheetIndex(0)->setCellValue('G3', "NOMOR PLAT");
    //     $excel->setActiveSheetIndex(0)->setCellValue('H3', "STATUS DRIVER");
    //     $excel->setActiveSheetIndex(0)->setCellValue('I3', "DESTINASI");
    //     $excel->setActiveSheetIndex(0)->setCellValue('J3', "KETERANGAN");

    //     $excel->getActiveSheet()->getStyle('A3')->applyFromArray($style_col);
    //     $excel->getActiveSheet()->getStyle('B3')->applyFromArray($style_col);
    //     $excel->getActiveSheet()->getStyle('C3')->applyFromArray($style_col);
    //     $excel->getActiveSheet()->getStyle('D3')->applyFromArray($style_col);
    //     $excel->getActiveSheet()->getStyle('E3')->applyFromArray($style_col);
    //     $excel->getActiveSheet()->getStyle('F3')->applyFromArray($style_col);
    //     $excel->getActiveSheet()->getStyle('G3')->applyFromArray($style_col);
    //     $excel->getActiveSheet()->getStyle('H3')->applyFromArray($style_col);
    //     $excel->getActiveSheet()->getStyle('I3')->applyFromArray($style_col);
    //     $excel->getActiveSheet()->getStyle('J3')->applyFromArray($style_col);

    //     $tracking = $this->M_Logistik->export_tracking()->result();

    //     $no = 1;
    //     $numrow = 4;
    //     foreach ($tracking as $data) {
    //         $excel->setActiveSheetIndex(0)->setCellValue('A' . $numrow, $no);
    //         $excel->setActiveSheetIndex(0)->setCellValue('B' . $numrow, $data->kd_deliveri);
    //         $excel->setActiveSheetIndex(0)->setCellValue('C' . $numrow, format_indo($data->tgl_jalan));
    //         $excel->setActiveSheetIndex(0)->setCellValue('D' . $numrow, $data->norut);
    //         $excel->setActiveSheetIndex(0)->setCellValue('E' . $numrow, $data->nama_driver);
    //         $excel->setActiveSheetIndex(0)->setCellValue('F' . $numrow, $data->kd_truk);
    //         $excel->setActiveSheetIndex(0)->setCellValue('G' . $numrow, $data->noplat);
    //         $excel->setActiveSheetIndex(0)->setCellValue('H' . $numrow, $data->sts_driver);
    //         $excel->setActiveSheetIndex(0)->setCellValue('I' . $numrow, $data->destinasi);
    //         $excel->setActiveSheetIndex(0)->setCellValue('J' . $numrow, $data->keterangan);
    //         $excel->getActiveSheet()->getStyle('A' . $numrow)->applyFromArray($style_row);
    //         $excel->getActiveSheet()->getStyle('B' . $numrow)->applyFromArray($style_row);
    //         $excel->getActiveSheet()->getStyle('C' . $numrow)->applyFromArray($style_row);
    //         $excel->getActiveSheet()->getStyle('D' . $numrow)->applyFromArray($style_row);
    //         $excel->getActiveSheet()->getStyle('E' . $numrow)->applyFromArray($style_row);
    //         $excel->getActiveSheet()->getStyle('F' . $numrow)->applyFromArray($style_row);
    //         $excel->getActiveSheet()->getStyle('G' . $numrow)->applyFromArray($style_row);
    //         $excel->getActiveSheet()->getStyle('H' . $numrow)->applyFromArray($style_row);
    //         $excel->getActiveSheet()->getStyle('I' . $numrow)->applyFromArray($style_row);
    //         $excel->getActiveSheet()->getStyle('J' . $numrow)->applyFromArray($style_row);
    //         $no++;
    //         $numrow++;
    //     }

    //     $excel->getActiveSheet()->getColumnDimension('A')->setWidth(5);
    //     $excel->getActiveSheet()->getColumnDimension('B')->setWidth(15);
    //     $excel->getActiveSheet()->getColumnDimension('C')->setWidth(20);
    //     $excel->getActiveSheet()->getColumnDimension('D')->setWidth(10);
    //     $excel->getActiveSheet()->getColumnDimension('E')->setWidth(20);
    //     $excel->getActiveSheet()->getColumnDimension('F')->setWidth(11);
    //     $excel->getActiveSheet()->getColumnDimension('G')->setWidth(13);
    //     $excel->getActiveSheet()->getColumnDimension('H')->setWidth(15);
    //     $excel->getActiveSheet()->getColumnDimension('I')->setWidth(20);
    //     $excel->getActiveSheet()->getColumnDimension('J')->setWidth(20);
    //     $excel->getActiveSheet()->getDefaultRowDimension()->setRowHeight(-1);
    //     $excel->getActiveSheet()->getPageSetup()->setOrientation(PHPExcel_Worksheet_PageSetup::ORIENTATION_LANDSCAPE);
    //     $excel->getActiveSheet(0)->setTitle("Rekap Tracking Driver ");
    //     $excel->setActiveSheetIndex(0);
    //     header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    //     header('Content-Disposition: attachment; filename="rekap_tracking_driver.xlsx"');
    //     header('Cache-Control: max-age=0');

    //     $write = PHPExcel_IOFactory::createWriter($excel, 'Excel2007');
    //     $write->save('php://output');
    // }
    // public function export_lap_distribusi()
    // {
    //     include APPPATH . 'third_party/PHPExcel/PHPExcel.php';
    //     $excel->getProperties()->setCreator('it_karisma')
    //         ->setLastModifiedBy('lap_distribusi_')
    //         ->setTitle("Laporan Keluar Masuk Distribusi")
    //         ->setSubject("Laporan Distribusi Logistik")
    //         ->setDescription("Laporan Keluar Masuk Distribusi Logistik")
    //         ->setKeywords("Laporan Distribusi");

    //     $style_col = array(
    //         'font' => array('bold' => true),
    //         'alignment' => array(
    //             'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
    //             'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER
    //         ),
    //         'borders' => array(
    //             'top' => array('style'  => PHPExcel_Style_Border::BORDER_THIN),
    //             'right' => array('style'  => PHPExcel_Style_Border::BORDER_THIN),
    //             'bottom' => array('style'  => PHPExcel_Style_Border::BORDER_THIN),
    //             'left' => array('style'  => PHPExcel_Style_Border::BORDER_THIN)
    //         )
    //     );

    //     $style_row = array(
    //         'alignment' => array(
    //             'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER
    //         ),
    //         'borders' => array(
    //             'top' => array('style'  => PHPExcel_Style_Border::BORDER_THIN),
    //             'right' => array('style'  => PHPExcel_Style_Border::BORDER_THIN),
    //             'bottom' => array('style'  => PHPExcel_Style_Border::BORDER_THIN),
    //             'left' => array('style'  => PHPExcel_Style_Border::BORDER_THIN)
    //         )
    //     );

    //     $excel->setActiveSheetIndex(0)->setCellValue('A1', "Laporan Distribusi");
    //     $excel->getActiveSheet()->mergeCells('A1:M1');
    //     $excel->getActiveSheet()->getStyle('A1')->getFont()->setBold(TRUE);
    //     $excel->getActiveSheet()->getStyle('A1')->getFont()->setSize(15);
    //     $excel->getActiveSheet()->getStyle('A1')->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);

    //     $excel->setActiveSheetIndex(0)->setCellValue('A3', "NO");
    //     $excel->setActiveSheetIndex(0)->setCellValue('B3', "NOPOL");
    //     $excel->setActiveSheetIndex(0)->setCellValue('C3', "NOMOR LAMBUNG");
    //     $excel->setActiveSheetIndex(0)->setCellValue('D3', "NAMA DRIVER");
    //     $excel->setActiveSheetIndex(0)->setCellValue('E3', "NAMA HELPER");
    //     $excel->setActiveSheetIndex(0)->setCellValue('F3', "TUJUAN");
    //     $excel->setActiveSheetIndex(0)->setCellValue('G3', "TGL KELUAR");
    //     $excel->setActiveSheetIndex(0)->setCellValue('H3', "JAM KELUAR");
    //     $excel->setActiveSheetIndex(0)->setCellValue('I3', "KM KELUAR");
    //     $excel->setActiveSheetIndex(0)->setCellValue('J3', "TGL MASUK");
    //     $excel->setActiveSheetIndex(0)->setCellValue('K3', "JAM MASUK");
    //     $excel->setActiveSheetIndex(0)->setCellValue('L3', "KM MASUK");
    //     $excel->setActiveSheetIndex(0)->setCellValue('M3', "KETERANGAN");

    //     $excel->getActiveSheet()->getStyle('A3')->applyFromArray($style_col);
    //     $excel->getActiveSheet()->getStyle('B3')->applyFromArray($style_col);
    //     $excel->getActiveSheet()->getStyle('C3')->applyFromArray($style_col);
    //     $excel->getActiveSheet()->getStyle('D3')->applyFromArray($style_col);
    //     $excel->getActiveSheet()->getStyle('E3')->applyFromArray($style_col);
    //     $excel->getActiveSheet()->getStyle('F3')->applyFromArray($style_col);
    //     $excel->getActiveSheet()->getStyle('G3')->applyFromArray($style_col);
    //     $excel->getActiveSheet()->getStyle('H3')->applyFromArray($style_col);
    //     $excel->getActiveSheet()->getStyle('I3')->applyFromArray($style_col);
    //     $excel->getActiveSheet()->getStyle('J3')->applyFromArray($style_col);
    //     $excel->getActiveSheet()->getStyle('K3')->applyFromArray($style_col);
    //     $excel->getActiveSheet()->getStyle('L3')->applyFromArray($style_col);
    //     $excel->getActiveSheet()->getStyle('M3')->applyFromArray($style_col);

    //     $export = $this->M_Logistik->export_lap_distribusi();

    //     $no = 1;
    //     $numrow = 4;
    //     foreach ($export as $data) {
    //         $excel->setActiveSheetIndex(0)->setCellValue('A' . $numrow, $no);
    //         $excel->setActiveSheetIndex(0)->setCellValue('B' . $numrow, $data->nopol);
    //         $excel->setActiveSheetIndex(0)->setCellValue('C' . $numrow, $data->nolambung);
    //         $excel->setActiveSheetIndex(0)->setCellValue('D' . $numrow, $data->namadriver);
    //         $excel->setActiveSheetIndex(0)->setCellValue('E' . $numrow, $data->namahelper);
    //         $excel->setActiveSheetIndex(0)->setCellValue('F' . $numrow, $data->tujuan);
    //         $excel->setActiveSheetIndex(0)->setCellValue('G' . $numrow, $data->tglkeluar);
    //         $excel->setActiveSheetIndex(0)->setCellValue('H' . $numrow, $data->jamkeluar);
    //         $excel->setActiveSheetIndex(0)->setCellValue('I' . $numrow, $data->kmkeluar);
    //         $excel->setActiveSheetIndex(0)->setCellValue('J' . $numrow, $data->tglmasuk);
    //         $excel->setActiveSheetIndex(0)->setCellValue('K' . $numrow, $data->jammasuk);
    //         $excel->setActiveSheetIndex(0)->setCellValue('L' . $numrow, $data->kmmasuk);
    //         $excel->setActiveSheetIndex(0)->setCellValue('M' . $numrow, $data->keterangan);
    //         $excel->getActiveSheet()->getStyle('A' . $numrow)->applyFromArray($style_row);
    //         $excel->getActiveSheet()->getStyle('B' . $numrow)->applyFromArray($style_row);
    //         $excel->getActiveSheet()->getStyle('C' . $numrow)->applyFromArray($style_row);
    //         $excel->getActiveSheet()->getStyle('D' . $numrow)->applyFromArray($style_row);
    //         $excel->getActiveSheet()->getStyle('E' . $numrow)->applyFromArray($style_row);
    //         $excel->getActiveSheet()->getStyle('F' . $numrow)->applyFromArray($style_row);
    //         $excel->getActiveSheet()->getStyle('G' . $numrow)->applyFromArray($style_row);
    //         $excel->getActiveSheet()->getStyle('H' . $numrow)->applyFromArray($style_row);
    //         $excel->getActiveSheet()->getStyle('I' . $numrow)->applyFromArray($style_row);
    //         $excel->getActiveSheet()->getStyle('J' . $numrow)->applyFromArray($style_row);
    //         $excel->getActiveSheet()->getStyle('K' . $numrow)->applyFromArray($style_row);
    //         $excel->getActiveSheet()->getStyle('L' . $numrow)->applyFromArray($style_row);
    //         $excel->getActiveSheet()->getStyle('M' . $numrow)->applyFromArray($style_row);
    //         $no++;
    //         $numrow++;
    //     }

    //     $excel->getActiveSheet()->getColumnDimension('A')->setWidth(5);
    //     $excel->getActiveSheet()->getColumnDimension('B')->setWidth(15);
    //     $excel->getActiveSheet()->getColumnDimension('C')->setWidth(15);
    //     $excel->getActiveSheet()->getColumnDimension('D')->setWidth(20);
    //     $excel->getActiveSheet()->getColumnDimension('E')->setWidth(20);
    //     $excel->getActiveSheet()->getColumnDimension('F')->setWidth(15);
    //     $excel->getActiveSheet()->getColumnDimension('G')->setWidth(15);
    //     $excel->getActiveSheet()->getColumnDimension('H')->setWidth(15);
    //     $excel->getActiveSheet()->getColumnDimension('I')->setWidth(15);
    //     $excel->getActiveSheet()->getColumnDimension('J')->setWidth(15);
    //     $excel->getActiveSheet()->getColumnDimension('K')->setWidth(15);
    //     $excel->getActiveSheet()->getColumnDimension('L')->setWidth(15);
    //     $excel->getActiveSheet()->getColumnDimension('M')->setWidth(15);
    //     $excel->getActiveSheet()->getDefaultRowDimension()->setRowHeight(-1);
    //     $excel->getActiveSheet()->getPageSetup()->setOrientation(PHPExcel_Worksheet_PageSetup::ORIENTATION_LANDSCAPE);
    //     $excel->getActiveSheet(0)->setTitle("Laporan Keluar Masuk Kendaraan ");
    //     $excel->setActiveSheetIndex(0);
    //     header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    //     header('Content-Disposition: attachment; filename="laporan_keluar_masuk_kendaraan.xlsx"');
    //     header('Cache-Control: max-age=0');

    //     $write = PHPExcel_IOFactory::createWriter($excel, 'Excel2007');
    //     $write->save('php://output');
    // }

    public function editnorut()
    {
        $id    = $this->input->post('id_isi');
        $no    = $this->input->post('norut');

        $result = array();
        foreach ($_POST['id_isi'] as $i => $val) {
            $result[] = array(
                'id' => $this->input->post('id_isi')[$i],
                'no_urut_hr_i' => $this->input->post('norut')[$i],
            );
        }
        $this->db->update_batch('tb_op_driver', $result, 'id');

        redirect('truckoprational');
    }
    public function tambahhelper()
    {
        $kd_driver  = $this->input->post('kd_driver');
        $nmdriver   = $this->input->post('driver_isi');
        $stsisi     = $this->input->post('sts_select');

        $dataplat = array(
            'kd_helper' => $kd_driver,
            'nama_helper'   => $nmdriver,
            'status'   => $stsisi
        );
        $this->M_Logistik->addhelperbaru($dataplat);
        redirect('truckoprational');
    }
    public function edithelper()
    {
        $kd_driver  = $this->input->post('kd_driver');
        $nmdriver   = $this->input->post('driver_isi');

        $dataplat = array(
            'kd_helper' => $kd_driver,
            'nama_helper'   => $nmdriver,
        );
        $this->M_Logistik->edithelper($kd_driver, $dataplat);
        redirect('truckoprational');
    }
    public function activehelper($kd_driver)
    {
        $dataupdate = array(
            'status' => 'ACTIVE'
        );
        $this->M_Logistik->edithelper($kd_driver, $dataupdate);
        redirect('truckoprational');
    }
    public function nonactivehelper($kd_driver)
    {
        $dataupdate = array(
            'status' => 'NON-ACTIVE'
        );
        $this->M_Logistik->edithelper($kd_driver, $dataupdate);
        redirect('truckoprational');
    }
    public function hapushelper()
    {
        $id     = $this->input->post('id_isi');

        $this->M_Logistik->hapushelper($id);
        redirect('truckoprational');
    }
    public function editdetaildriver()
    {
        $kd         = $this->input->post('kdorder');
        $id         = $this->input->post('id_i');
        $norut      = $this->input->post('no_jalan_i');
        $kdriver    = $this->input->post('kddriver');
        $kdhelper   = $this->input->post('helper_i');
        $kdtruk     = $this->input->post('kd_truk_i');
        $destinasi  = $this->input->post('destinasi_i');
        $jmlkios    = $this->input->post('jml_kios_i');
        $tonase     = $this->input->post('tonase_i');
        $kubikasi   = $this->input->post('kubikasi_i');
        $stsdriver  = $this->input->post('sts_isi');
        $keterangan = $this->input->post('keterangan_i');

        $data = array(
            'norut'     => $norut,
            'kd_driver' => $kdriver,
            'kd_helper' => $kdhelper,
            'kd_truk'   => $kdtruk,
            'destinasi' => $destinasi,
            'jml_kios'  => $jmlkios,
            'tonase'    => $tonase,
            'kubikasi'  => $kubikasi,
            'sts_driver' => $stsdriver,
            'keterangan' => $keterangan
        );
        $this->M_Logistik->edit_detail_order_driver($id, $data);
        redirect('detail_deliveri/' . $kd);
    }
    public function hapus_detail_order()
    {
        $kd = $this->input->post('id_isi');

        $this->M_Logistik->deletedetailorder($kd);
        $this->M_Logistik->deleteorder($kd);
        redirect('deliveriorder');
    }

    // public function export_rekap_laporan_driver()
    // {
    //     include APPPATH . 'third_party/PHPExcel/PHPExcel.php';
    //     $excel->getProperties()->setCreator('it_karisma')
    //         ->setLastModifiedBy('rekap_driver_order_')
    //         ->setTitle("Rekap Laporan Driver Order")
    //         ->setSubject("Rekap Laporan Driver Order")
    //         ->setDescription("Rekap Laporan DO")
    //         ->setKeywords("Rekap DO");

    //     $style_col = array(
    //         'font' => array('bold' => true),
    //         'alignment' => array(
    //             'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
    //             'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER
    //         ),
    //         'borders' => array(
    //             'top' => array('style'  => PHPExcel_Style_Border::BORDER_THIN),
    //             'right' => array('style'  => PHPExcel_Style_Border::BORDER_THIN),
    //             'bottom' => array('style'  => PHPExcel_Style_Border::BORDER_THIN),
    //             'left' => array('style'  => PHPExcel_Style_Border::BORDER_THIN)
    //         )
    //     );

    //     $style_row = array(
    //         'alignment' => array(
    //             'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER
    //         ),
    //         'borders' => array(
    //             'top' => array('style'  => PHPExcel_Style_Border::BORDER_THIN),
    //             'right' => array('style'  => PHPExcel_Style_Border::BORDER_THIN),
    //             'bottom' => array('style'  => PHPExcel_Style_Border::BORDER_THIN),
    //             'left' => array('style'  => PHPExcel_Style_Border::BORDER_THIN)
    //         )
    //     );

    //     $excel->setActiveSheetIndex(0)->setCellValue('A1', "Rekap Laporan Driver Order");
    //     $excel->getActiveSheet()->mergeCells('A1:J1');
    //     $excel->getActiveSheet()->getStyle('A1')->getFont()->setBold(TRUE);
    //     $excel->getActiveSheet()->getStyle('A1')->getFont()->setSize(15);
    //     $excel->getActiveSheet()->getStyle('A1')->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);

    //     $excel->setActiveSheetIndex(0)->setCellValue('A3', "NO");
    //     $excel->setActiveSheetIndex(0)->setCellValue('B3', "KODE DELIVERI");
    //     $excel->setActiveSheetIndex(0)->setCellValue('C3', "TANGGAL JALAN");
    //     $excel->setActiveSheetIndex(0)->setCellValue('D3', "NO JALAN");
    //     $excel->setActiveSheetIndex(0)->setCellValue('E3', "NAMA DRIVER");
    //     $excel->setActiveSheetIndex(0)->setCellValue('F3', "NAMA HELPER");
    //     $excel->setActiveSheetIndex(0)->setCellValue('G3', "KODE TRUK");
    //     $excel->setActiveSheetIndex(0)->setCellValue('H3', "NOMOR PLAT");
    //     $excel->setActiveSheetIndex(0)->setCellValue('I3', "DESTINASI");
    //     $excel->setActiveSheetIndex(0)->setCellValue('J3', "JUMLAH KIOS");
    //     $excel->setActiveSheetIndex(0)->setCellValue('K3', "TONASE");
    //     $excel->setActiveSheetIndex(0)->setCellValue('L3', "KUBIKASI");
    //     $excel->setActiveSheetIndex(0)->setCellValue('M3', "STATUS DRIVER");
    //     $excel->setActiveSheetIndex(0)->setCellValue('N3', "KETERANGAN");

    //     $excel->getActiveSheet()->getStyle('A3')->applyFromArray($style_col);
    //     $excel->getActiveSheet()->getStyle('B3')->applyFromArray($style_col);
    //     $excel->getActiveSheet()->getStyle('C3')->applyFromArray($style_col);
    //     $excel->getActiveSheet()->getStyle('D3')->applyFromArray($style_col);
    //     $excel->getActiveSheet()->getStyle('E3')->applyFromArray($style_col);
    //     $excel->getActiveSheet()->getStyle('F3')->applyFromArray($style_col);
    //     $excel->getActiveSheet()->getStyle('G3')->applyFromArray($style_col);
    //     $excel->getActiveSheet()->getStyle('H3')->applyFromArray($style_col);
    //     $excel->getActiveSheet()->getStyle('I3')->applyFromArray($style_col);
    //     $excel->getActiveSheet()->getStyle('J3')->applyFromArray($style_col);
    //     $excel->getActiveSheet()->getStyle('K3')->applyFromArray($style_col);
    //     $excel->getActiveSheet()->getStyle('L3')->applyFromArray($style_col);
    //     $excel->getActiveSheet()->getStyle('M3')->applyFromArray($style_col);
    //     $excel->getActiveSheet()->getStyle('N3')->applyFromArray($style_col);

    //     $tracking = $this->M_Logistik->export_tracking()->result();

    //     $no = 1;
    //     $numrow = 4;
    //     foreach ($tracking as $data) {
    //         $excel->setActiveSheetIndex(0)->setCellValue('A' . $numrow, $no);
    //         $excel->setActiveSheetIndex(0)->setCellValue('B' . $numrow, $data->kd_deliveri);
    //         $excel->setActiveSheetIndex(0)->setCellValue('C' . $numrow, $data->tgl_jalan);
    //         $excel->setActiveSheetIndex(0)->setCellValue('D' . $numrow, $data->norut);
    //         $excel->setActiveSheetIndex(0)->setCellValue('E' . $numrow, $data->nama_driver);
    //         $excel->setActiveSheetIndex(0)->setCellValue('F' . $numrow, $data->nama_helper);
    //         $excel->setActiveSheetIndex(0)->setCellValue('G' . $numrow, $data->kd_truk);
    //         $excel->setActiveSheetIndex(0)->setCellValue('H' . $numrow, $data->noplat);
    //         $excel->setActiveSheetIndex(0)->setCellValue('I' . $numrow, $data->destinasi);
    //         $excel->setActiveSheetIndex(0)->setCellValue('J' . $numrow, $data->jml_kios);
    //         $excel->setActiveSheetIndex(0)->setCellValue('K' . $numrow, $data->tonase);
    //         $excel->setActiveSheetIndex(0)->setCellValue('L' . $numrow, $data->kubikasi);
    //         $excel->setActiveSheetIndex(0)->setCellValue('M' . $numrow, $data->sts_driver);
    //         $excel->setActiveSheetIndex(0)->setCellValue('N' . $numrow, $data->keterangan);
    //         $excel->getActiveSheet()->getStyle('A' . $numrow)->applyFromArray($style_row);
    //         $excel->getActiveSheet()->getStyle('B' . $numrow)->applyFromArray($style_row);
    //         $excel->getActiveSheet()->getStyle('C' . $numrow)->applyFromArray($style_row);
    //         $excel->getActiveSheet()->getStyle('D' . $numrow)->applyFromArray($style_row);
    //         $excel->getActiveSheet()->getStyle('E' . $numrow)->applyFromArray($style_row);
    //         $excel->getActiveSheet()->getStyle('F' . $numrow)->applyFromArray($style_row);
    //         $excel->getActiveSheet()->getStyle('G' . $numrow)->applyFromArray($style_row);
    //         $excel->getActiveSheet()->getStyle('H' . $numrow)->applyFromArray($style_row);
    //         $excel->getActiveSheet()->getStyle('I' . $numrow)->applyFromArray($style_row);
    //         $excel->getActiveSheet()->getStyle('J' . $numrow)->applyFromArray($style_row);
    //         $excel->getActiveSheet()->getStyle('K' . $numrow)->applyFromArray($style_row);
    //         $excel->getActiveSheet()->getStyle('L' . $numrow)->applyFromArray($style_row);
    //         $excel->getActiveSheet()->getStyle('M' . $numrow)->applyFromArray($style_row);
    //         $excel->getActiveSheet()->getStyle('N' . $numrow)->applyFromArray($style_row);
    //         $no++;
    //         $numrow++;
    //     }

    //     $excel->getActiveSheet()->getColumnDimension('A')->setWidth(4);
    //     $excel->getActiveSheet()->getColumnDimension('B')->setWidth(16);
    //     $excel->getActiveSheet()->getColumnDimension('C')->setWidth(16);
    //     $excel->getActiveSheet()->getColumnDimension('D')->setWidth(10);
    //     $excel->getActiveSheet()->getColumnDimension('E')->setWidth(14);
    //     $excel->getActiveSheet()->getColumnDimension('F')->setWidth(14);
    //     $excel->getActiveSheet()->getColumnDimension('G')->setWidth(12);
    //     $excel->getActiveSheet()->getColumnDimension('H')->setWidth(13);
    //     $excel->getActiveSheet()->getColumnDimension('I')->setWidth(20);
    //     $excel->getActiveSheet()->getColumnDimension('J')->setWidth(13);
    //     $excel->getActiveSheet()->getColumnDimension('K')->setWidth(8);
    //     $excel->getActiveSheet()->getColumnDimension('L')->setWidth(9);
    //     $excel->getActiveSheet()->getColumnDimension('M')->setWidth(15);
    //     $excel->getActiveSheet()->getColumnDimension('N')->setWidth(55);
    //     $excel->getActiveSheet()->getDefaultRowDimension()->setRowHeight(-1);
    //     $excel->getActiveSheet()->getPageSetup()->setOrientation(PHPExcel_Worksheet_PageSetup::ORIENTATION_LANDSCAPE);
    //     $excel->getActiveSheet(0)->setTitle("Rekap Driver Order");
    //     $excel->setActiveSheetIndex(0);
    //     header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    //     header('Content-Disposition: attachment; filename="rekap_driver_order.xlsx"');
    //     header('Cache-Control: max-age=0');

    //     $write = PHPExcel_IOFactory::createWriter($excel, 'Excel2007');
    //     $write->save('php://output');
    // }

    public function tmp_lap_distribusi()
    {
        $data['page_title'] = 'KARISMA - LOGISTIK';
        $data['data'] = $this->M_Logistik->get_tmp_distribusi()->result();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/tmp_lap_distribusi', $data);
        $this->load->view('partial/main/footer.php');
        $this->load->view('content/logistik/ajaxlogistik');
    }
    public function edit_laporan_tmp_dis()
    {
        $id         = $this->input->post('id_isi');
        $tglmasuk   = $this->input->post('tgl_masuk_i');
        $jmin       = $this->input->post('jm_masuk');
        $kmin       = $this->input->post('km_masuk');
        $tglout     = $this->input->post('tgl_keluar');
        $jmout      = $this->input->post('jm_keluar');
        $kmout      = $this->input->post('km_keluar');

        $datatmp = array(
            'tgl_masuk' => $tglmasuk,
            'jm_masuk'  => $jmin,
            'km_masuk'  => $kmin,
            'tgl_keluar' => $tglout,
            'jm_keluar' => $jmout,
            'km_keluar' => $kmout
        );
        $this->M_Logistik->edited_tmp_lap_dis($id, $datatmp);
        redirect('tmp_logistik_distribusi');
    }
    public function insert_laporan_tmp_dis()
    {
        $id         = $this->input->post('id_isi');
        $nmdriver   = $this->input->post('driver_isi');
        $nmhelper   = $this->input->post('helper_isi');
        $nolambung  = $this->input->post('nmlambung');
        $noplat     = $this->input->post('plat_isi');
        $destinasi  = $this->input->post('destinasi_i');
        $tglmasuk   = $this->input->post('tgl_masuk_i');
        $jmin       = $this->input->post('jm_masuk');
        $kmin       = $this->input->post('km_masuk');
        $tglout     = $this->input->post('tgl_keluar');
        $jmout      = $this->input->post('jm_keluar');
        $kmout      = $this->input->post('km_keluar');
        $ket        = $this->input->post('keterangan');

        $datatmp = array(
            'nopol'      => $noplat,
            'nolambung'  => $nolambung,
            'namadriver' => $nmdriver,
            'namahelper' => $nmhelper,
            'tujuan'     => $destinasi,
            'tglkeluar' => $tglout,
            'jamkeluar'  => $jmout,
            'kmkeluar' => $kmout,
            'tglmasuk' => $tglmasuk,
            'jammasuk'  => $jmin,
            'kmmasuk'  => $kmin,
            'keterangan' => $ket,
            'inputer'   => 'Security'

        );
        $this->M_Logistik->insert_lap_distribusi($datatmp);
        $this->M_Logistik->delete_tmp_lap_dis($id);
        redirect('tmp_logistik_distribusi');
    }

    // PENTING UNTUK DI INGAT DAN DI PAHAMI 
    // DATA PRE-DO DIDAPATI DARI ZAHIR DIGITAL

    // DATA STATUS PRE-DO 
    // 1   = DATA TIDAK ADA DI DRAFT
    // 2   = DATA TERINPUT DI DRAFT LIST

    // 3   = PENDING DATA BARANG / TIDAK DIMASUKAN PADA DATA FAKTUR YANG TELAH TERINPUT PADA DRAFT

    // DATA STATUS UPLOAD UPDATE PENJUALAN
    // 1   = DATA UPDATE PAGI
    // 2   = DATA UPDATE SORE

    public function delivery_order()
    {
        $this->_ensureSoRouteColumn();
        $this->_ensureSoSedangVerifikasiStatus(); $this->_ensureFakturStatusEnum();

        $data['page_title']     = 'KARISMA - LOGISTIK';
        $data['kdgenerate']     = $this->M_Keuangan->generate_update();
        $data['list_faktur']    = $this->M_Logistik->get_data_penjualan_zahir();
        $data['updated']        = $this->M_Logistik->get_updated_data_preparation();
        $data['listdo']         = $this->M_Logistik->getdo();
        $data['total_so_siap_loading'] = $this->M_Logistik->count_so_siap_loading();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/body.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function so_siap_loading()
    {
        $this->_ensureSoRouteColumn();
        $this->_ensureSoSedangVerifikasiStatus(); $this->_ensureFakturStatusEnum();
        $this->_ensureSoLoadingVerificationColumns();
        $this->_ensureSoLoadingPlanColumns();

        $selected_rute = trim((string)($this->input->get('rute', true) ?? ''));
        $routes = $this->M_Logistik->get_so_siap_loading_rute_summary();
        if ($selected_rute === '' && !empty($routes)) {
            $selected_rute = $routes[0]->kd_rute;
        }

        $active_trip = null;
        if ($selected_rute !== '') {
            $active_trip = $this->M_Logistik->get_active_loading_trip_for_route($selected_rute);
        }
        $loadingOrders = $active_trip
            ? $this->M_Logistik->get_so_siap_loading_by_trip($active_trip['id_trip'])
            : [];
        $routeOrders = $this->M_Logistik->get_so_siap_loading_by_rute($selected_rute);
        $orderMap = [];
        foreach (array_merge($routeOrders, $loadingOrders) as $order) {
            $orderMap[(int)$order->id_so] = $order;
        }

        $data['page_title']    = 'KARISMA - LOGISTIK - SO Siap Loading';
        $data['total_so_online_menunggu_plot'] = count($this->M_Logistik->get_online_so_route_candidates());
        $data['routes']        = $routes;
        $data['selected_rute'] = $selected_rute;
        $data['active_trip'] = $active_trip;
        $data['so_list'] = array_values($orderMap);
        $data['loading_plan'] = !empty($active_trip)
            ? $this->M_Logistik->get_so_siap_loading_plan_by_trip($active_trip['id_trip'])
            : $this->M_Logistik->get_so_siap_loading_plan_by_rute($selected_rute);
        $data['is_additional_loading'] = !empty($active_trip)
            ? $this->M_Logistik->is_additional_loading_trip($active_trip['id_trip'])
            : $this->M_Logistik->is_additional_loading_route($selected_rute);
        $data['driver']        = $this->M_Logistik->getalldriver();
        $data['truck']         = $this->M_Logistik->getallplat();
        $data['is_online_route_manager'] = $this->_isOnlineRouteManager();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/so_siap_loading.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    private function _isOnlineRouteManager()
    {
        $jobdesk = strtoupper(trim((string)$this->session->userdata('jobdesk')));
        $level = (int)$this->session->userdata('lv');
        $isAdmin = $level >= 99
            || (bool)$this->session->userdata('is_admin_dashboard')
            || in_array($jobdesk, ['ADMIN', 'SUPER ADMIN', 'SUPERADMIN'], true);

        return $jobdesk === 'MT MANAGER DISTRIBUSI' || $isAdmin;
    }

    private function _requireOnlineRouteManager()
    {
        if ($this->_isOnlineRouteManager()) return true;
        show_error('Fitur penentuan rute SO Sales Online hanya dapat digunakan oleh Manager Distribusi atau Administrator.', 403);
        return false;
    }

    public function so_online_rute()
    {
        if (!$this->_requireOnlineRouteManager()) return;
        $this->load->model('M_DeliveryTrip');
        $data['page_title'] = 'KARISMA - Plot SO Online';
        $data['so_list'] = $this->M_Logistik->get_online_so_route_candidates();
        $data['total_so_online_menunggu_plot'] = count($data['so_list']);
        $data['trips'] = $this->M_DeliveryTrip->get_active_trips_for_online();
        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/so_online_plot.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function simpan_so_online_rute()
    {
        if (!$this->_requireOnlineRouteManager()) return;
        if ($this->input->method() !== 'post') show_404();
        $id_trip = (int)$this->input->post('id_trip');
        $ids_so = array_values(array_unique(array_filter(array_map('intval', (array)$this->input->post('id_so')))));
        $nama = $this->session->userdata('nama')
            ?? $this->session->userdata('nm_karyawan')
            ?? $this->session->userdata('username')
            ?? 'system';
        $this->load->model('M_DeliveryTrip');
        $this->load->model('M_SalesOrder');
        $trip = $this->M_DeliveryTrip->get_active_by_id($id_trip);
        if (!$trip || empty($ids_so)) {
            $this->session->set_flashdata('msg', 'Pilih trip aktif dan minimal satu SO Online.');
            redirect('logistik/so_online_rute');
            return;
        }
        $tripHasDo = $this->M_DeliveryTrip->check_has_do($id_trip);
        $isAdditional = in_array($trip['status'], ['MENUNGGU_TAMBAHAN', 'PROSES_TAMBAHAN'], true);
        if ($tripHasDo && !$isAdditional) {
            $this->session->set_flashdata('msg', 'Trip sudah memiliki DO dan tidak sedang menerima muatan tambahan.');
            redirect('logistik/so_online_rute');
            return;
        }
        if (!$isAdditional && in_array($trip['status'], ['PROSES_LOADING', 'PROSES_FAKTUR', 'SIAP_BERANGKAT'], true)) {
            $this->session->set_flashdata('msg', 'Trip sedang diproses. SO baru hanya dapat ditambahkan melalui alur Tambahan Muatan.');
            redirect('logistik/so_online_rute');
            return;
        }
        $capacity = $this->M_DeliveryTrip->capacity_summary($id_trip);
        $addedTonase = 0;
        $addedKubikasi = 0;
        $orders = [];
        foreach ($ids_so as $id_so) {
            $so = $this->M_SalesOrder->get_so($id_so);
            if (!$so) {
                $this->session->set_flashdata('msg', 'Ada SO yang sudah diproses atau tidak lagi tersedia. Tidak ada SO yang dipindahkan.');
                redirect('logistik/so_online_rute');
                return;
            }
            $effectiveRoute = strtoupper(trim((string)($so['kd_rute'] ?: ($so['customer_kd_rute'] ?? ''))));
            if (strtoupper((string)($so['so_source'] ?? '')) !== 'ONLINE'
                || !in_array($so['status'] ?? '', ['open', 'partial'], true) || !empty($so['id_trip'])
                || $effectiveRoute === 'OL SHOP') {
                $this->session->set_flashdata('msg', 'Ada SO yang sudah diproses atau tidak lagi tersedia. Tidak ada SO yang dipindahkan.');
                redirect('logistik/so_online_rute');
                return;
            }
            $orders[] = $so;
            $addedTonase += (float)($so['total_tonase'] ?? 0);
            $addedKubikasi += (float)($so['total_kubikasi'] ?? 0);
        }
        if ($capacity && (((float)$capacity['loaded_tonase'] + (float)$capacity['reserved_tonase'] + $addedTonase) > (float)$capacity['kapasitas_tonase'] + 0.000001
            || ((float)$capacity['loaded_kubikasi'] + (float)$capacity['reserved_kubikasi'] + $addedKubikasi) > (float)$capacity['kapasitas_kubikasi'] + 0.000001)) {
            $this->session->set_flashdata('msg', 'Total muatan SO melebihi kapasitas trip yang dipilih.');
            redirect('logistik/so_online_rute');
            return;
        }
        $this->db->trans_begin();
        $failed = false;
        foreach ($orders as $so) {
            $id_so = (int)$so['id_so'];
            if (!$this->M_SalesOrder->assign_online_so_to_trip($id_so, $id_trip, $nama, $isAdditional)
                || !$this->M_DeliveryTrip->attach_so($id_trip, $id_so, $isAdditional)
                || !$this->M_SalesOrder->update_status($id_so, 'sedang_verifikasi', $nama)) {
                $failed = true;
                break;
            }
        }
        if (!$failed && $isAdditional) {
            $this->M_DeliveryTrip->set_status($id_trip, 'PROSES_TAMBAHAN');
            $trip['status'] = 'PROSES_TAMBAHAN';
        }
        if ($failed || !$this->db->trans_status()) {
            $this->db->trans_rollback();
            $this->session->set_flashdata('msg', 'SO Online gagal ditambahkan ke trip. Periksa kembali status SO dan trip.');
            redirect('logistik/so_online_rute');
            return;
        }
        $this->db->trans_commit();
        $this->load->model('M_ActivityLog');
        foreach ($orders as $so) {
            $this->M_ActivityLog->log($so['no_so'] ?? '', '', 'PLOT_SO_ONLINE', 'SO Online dimasukkan ke trip ' . ($trip['kode_trip'] ?? $id_trip) . ' rute ' . $trip['kd_rute'] . '.', $nama);
        }
        $this->session->set_flashdata('msg', count($orders) . ' SO Online berhasil dimasukkan ke trip ' . html_escape($trip['kode_trip'] ?? $trip['kd_rute']) . ' dan antrean loading.');
        redirect('logistik/so_siap_loading?rute=' . rawurlencode($trip['kd_rute']));
    }

    public function tambah_so_siap_loading()
    {
        $this->_ensureSoRouteColumn();
        $this->_ensureSoSedangVerifikasiStatus(); $this->_ensureFakturStatusEnum();
        $this->_ensureSoLoadingVerificationColumns();
        $this->_ensureSoLoadingPlanColumns();

        $data['page_title'] = 'KARISMA - Tambah SO Siap Loading';
        $data['so_list'] = $this->M_Logistik->get_so_siap_loading_candidates();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/so_siap_loading_tambah.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function simpan_tambah_so_siap_loading($id_so)
    {
        if ($this->input->method() !== 'post') show_404();

        $this->_ensureSoRouteColumn();
        $this->_ensureSoSedangVerifikasiStatus(); $this->_ensureFakturStatusEnum();
        $this->_ensureSoLoadingVerificationColumns();
        $this->_ensureSoLoadingPlanColumns();

        $user = $this->session->userdata('username')
            ?? $this->session->userdata('nama')
            ?? $this->session->userdata('nm_karyawan')
            ?? 'system';

        $result = $this->M_Logistik->move_so_to_siap_loading($id_so, $user);
        if (!empty($result['errors'])) {
            $this->session->set_flashdata('msg', implode('<br>', $result['errors']));
            redirect('logistik/so_siap_loading/tambah');
            return;
        }

        $no_so = htmlspecialchars($result['no_so'] ?? 'SO');
        $kd_rute = (string)($result['kd_rute'] ?? '');
        $this->session->set_flashdata('msg', '<b>' . $no_so . '</b> berhasil ditambahkan ke SO Siap Loading untuk diverifikasi.');
        redirect('logistik/so_siap_loading' . ($kd_rute !== '' ? '?rute=' . rawurlencode($kd_rute) : ''));
    }

    public function verifikasi_barang_so_siap_loading($id_so)
    {
        $this->_ensureSoRouteColumn();
        $this->_ensureSoSedangVerifikasiStatus(); $this->_ensureFakturStatusEnum();
        $this->_ensureSoLoadingVerificationColumns();
        $this->_ensureSoLoadingPlanColumns();

        $so = $this->M_Logistik->get_so_siap_loading_verification($id_so);
        if (!$so) {
            $this->session->set_flashdata('msg', 'SO tidak ditemukan atau sudah tidak berstatus Sedang Verifikasi.');
            redirect('logistik/so_siap_loading');
            return;
        }

        $data['page_title'] = 'KARISMA - Verifikasi Barang SO ' . $so->no_so;
        $data['so'] = $so;
        $data['details'] = $this->M_Logistik->get_so_siap_loading_verification_detail($id_so);

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/so_verifikasi_barang.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function simpan_verifikasi_barang_so_siap_loading($id_so)
    {
        if ($this->input->method() !== 'post') show_404();

        $this->_ensureSoSedangVerifikasiStatus(); $this->_ensureFakturStatusEnum();
        $this->_ensureSoLoadingVerificationColumns();
        $this->_ensureSoLoadingPlanColumns();

        $so = $this->M_Logistik->get_so_siap_loading_verification($id_so);
        $redirect_rute = trim((string)$this->input->post('current_rute', true));
        if (!$so) {
            $this->session->set_flashdata('msg', 'SO tidak ditemukan atau sudah tidak berstatus Sedang Verifikasi.');
            redirect('logistik/so_siap_loading' . ($redirect_rute !== '' ? '?rute=' . rawurlencode($redirect_rute) : ''));
            return;
        }

        $post = $this->input->post(null, true);
        $items = [];
        $ids = $post['id_so_detail'] ?? [];
        foreach ((array)$ids as $idx => $id_detail) {
            $items[] = [
                'id_so_detail' => (int)$id_detail,
                'qty_siap'     => (float)($post['qty_siap_faktur'][$idx] ?? 0),
                'note'         => trim((string)($post['verifikasi_loading_note'][$idx] ?? '')),
            ];
        }

        $result = $this->M_Logistik->save_so_siap_loading_verification($id_so, $items, $this->session->userdata('username') ?? '');
        if (isset($result['errors']) && !empty($result['errors'])) {
            $this->session->set_flashdata('msg', implode('<br>', $result['errors']));
            redirect('logistik/so_siap_loading/verifikasi/' . $id_so);
            return;
        }

        $this->session->set_flashdata('msg', 'Verifikasi barang SO <b>' . htmlspecialchars($so->no_so) . '</b> berhasil disimpan.');
        redirect('logistik/so_siap_loading' . ($redirect_rute !== '' ? '?rute=' . rawurlencode($redirect_rute) : ''));
    }

    private function _collectSoLoadingPlanPost()
    {
        $jenis_pengiriman = trim((string)$this->input->post('jenis_pengiriman', true));
        if (!in_array($jenis_pengiriman, ['expedisi_kantor', 'expedisi_luar'], true)) {
            $jenis_pengiriman = 'expedisi_kantor';
        }

        $driver = $jenis_pengiriman === 'expedisi_luar'
            ? trim((string)$this->input->post('driver_luar_isi', true))
            : trim((string)$this->input->post('driver_isi', true));

        $nolambung = $jenis_pengiriman === 'expedisi_luar'
            ? trim((string)$this->input->post('truck_luar_isi', true))
            : trim((string)$this->input->post('truck_isi', true));

        return [
            'tgl_pengiriman' => trim((string)$this->input->post('tgl_isi', true)),
            'jenis_pengiriman' => $jenis_pengiriman,
            'driver' => $driver,
            'nolambung' => $nolambung,
        ];
    }

    public function update_urutan_so_siap_loading()
    {
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/json; charset=utf-8');

        if ($this->input->method() !== 'post') {
            echo json_encode(['msg' => 'error', 'message' => 'Method tidak valid']);
            exit;
        }

        $this->_ensureSoLoadingPlanColumns();

        $kd_rute = trim((string)$this->input->post('current_rute', true));
        $urutan = $this->input->post('urutan');
        $urutan = array_values(array_unique(array_filter(array_map('intval', (array)$urutan))));

        if ($kd_rute === '' || empty($urutan)) {
            echo json_encode(['msg' => 'error', 'message' => 'Data urutan SO tidak lengkap.']);
            exit;
        }

        $updated = $this->M_Logistik->update_urutan_so_siap_loading($kd_rute, $urutan);
        echo json_encode([
            'msg' => $updated ? 'success' : 'error',
            'message' => $updated ? 'Urutan SO berhasil disimpan.' : 'Gagal menyimpan urutan SO.',
        ]);
        exit;
    }

    public function siap_faktur_so_siap_loading()
    {
        if ($this->input->method() !== 'post') show_404();

        $this->_ensureSoSedangVerifikasiStatus(); $this->_ensureFakturStatusEnum();
        $this->_ensureSoLoadingVerificationColumns();
        $this->_ensureSoLoadingPlanColumns();

        $kd_rute = trim((string)$this->input->post('current_rute', true));
        if ($kd_rute === '') {
            $this->session->set_flashdata('msg', 'Pilih rute terlebih dahulu.');
            redirect('logistik/so_siap_loading');
            return;
        }

        $trip_for_route = $this->M_Logistik->get_active_loading_trip_for_route($kd_rute);
        $is_additional_loading = $trip_for_route && in_array($trip_for_route['status'], ['MENUNGGU_TAMBAHAN', 'PROSES_TAMBAHAN'], true);
        $inherited_plan = $is_additional_loading
            ? $this->M_Logistik->get_so_siap_loading_plan_by_rute($kd_rute)
            : null;
        $plan = $inherited_plan ? [
            'tgl_pengiriman' => (string)$inherited_plan->loading_tgl_pengiriman,
            'jenis_pengiriman' => (string)$inherited_plan->loading_jenis_pengiriman,
            'driver' => (string)$inherited_plan->loading_driver,
            'nolambung' => (string)$inherited_plan->loading_nolambung,
        ] : $this->_collectSoLoadingPlanPost();
        if ($plan['tgl_pengiriman'] === '' || $plan['driver'] === '' || $plan['nolambung'] === '') {
            $this->session->set_flashdata('msg', 'Lengkapi tanggal pengiriman, driver, dan kendaraan sebelum menjadikan SO siap faktur.');
            redirect('logistik/so_siap_loading?rute=' . rawurlencode($kd_rute));
            return;
        }
        if (!$is_additional_loading && ($plan['tgl_pengiriman'] < date('Y-m-01') || $plan['tgl_pengiriman'] > date('Y-m-d'))) {
            $this->session->set_flashdata('msg', 'Tanggal pengiriman harus berada pada bulan berjalan.');
            redirect('logistik/so_siap_loading?rute=' . rawurlencode($kd_rute));
            return;
        }
        if ($trip_for_route) {
            $saved = $this->M_Logistik->save_so_siap_loading_plan_by_trip($trip_for_route['id_trip'], $plan);
            if (!$saved) {
                $this->session->set_flashdata('msg', 'Gagal menyimpan plan trip.');
                redirect('logistik/so_siap_loading?rute=' . rawurlencode($kd_rute));
                return;
            }
        } else {
            $this->M_Logistik->save_so_siap_loading_plan_by_rute($kd_rute, $plan);
        }

        $result = $this->M_Logistik->mark_so_siap_loading_route_ready_for_faktur(
            $kd_rute,
            $this->session->userdata('username') ?? '',
            $trip_for_route['id_trip'] ?? null
        );

        if (!empty($result['errors'])) {
            $this->session->set_flashdata('msg', implode('<br>', $result['errors']));
            redirect('logistik/so_siap_loading?rute=' . rawurlencode($kd_rute));
            return;
        }

        $this->session->set_flashdata('msg', '<b>' . (int)$result['updated'] . ' SO</b> rute <b>' . htmlspecialchars($kd_rute) . '</b> sudah siap difakturkan oleh Admin Sales.');
        redirect('logistik/so_siap_loading');
    }

    public function kembalikan_so_siap_loading($id_so)
    {
        if ($this->input->method() !== 'post') show_404();

        $this->_ensureSoSedangVerifikasiStatus(); $this->_ensureFakturStatusEnum();
        $this->_ensureSoLoadingVerificationColumns();
        $this->_ensureSoLoadingPlanColumns();
        $current_rute = trim((string)$this->input->post('current_rute', true));
        $catatan_logistik = trim((string)$this->input->post('catatan_logistik', true));
        $redirect_url = 'logistik/so_siap_loading' . ($current_rute !== '' ? '?rute=' . rawurlencode($current_rute) : '');

        if ($catatan_logistik === '') {
            $this->session->set_flashdata('msg', 'Catatan logistik wajib diisi saat mengembalikan SO ke status Open/Partial.');
            redirect($redirect_url);
            return;
        }

        $so = $this->M_Logistik->get_so_siap_loading_by_id($id_so);
        if (!$so) {
            $this->session->set_flashdata('msg', 'SO tidak ditemukan atau statusnya sudah bukan Sedang Verifikasi.');
            redirect($redirect_url);
            return;
        }

        $user = $this->session->userdata('nama')
            ?? $this->session->userdata('nm_karyawan')
            ?? $this->session->userdata('username')
            ?? 'system';

        $updated = $this->M_Logistik->kembalikan_so_siap_loading($id_so, $user, $catatan_logistik);
        if (!empty($updated['success'])) {
            $status_label = ($updated['status'] ?? 'open') === 'partial' ? 'Partial' : 'Open';
            $this->session->set_flashdata('msg', 'SO <b>' . htmlspecialchars($so['no_so']) . '</b> dikembalikan ke status ' . $status_label . ' dengan catatan logistik.');
        } else {
            $this->session->set_flashdata('msg', 'Gagal mengembalikan SO ke status Open/Partial.');
        }

        redirect($redirect_url);
    }

    public function create_do()
    {
        $data['page_title']             = 'KARISMA - LOGISTIK';
        $data['list_faktur']            = $this->M_Logistik->get_data_penjualan_zahir();
        $data['tmp_faktur']             = $this->M_Logistik->get_tmp_do();
        $data['generate_do']            = $this->M_Logistik->generate_kd_do();
        $data['qcount_tonase_kubikasi'] = $this->M_Logistik->get_tonase_kubikasi();
        $data['rute_options']           = $this->M_Logistik->get_rute_do_options();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/createdo.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function view_faktur_not_list()
    {
        $data['page_title'] = 'KARISMA - LOGISTIK';

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/view_faktur_not_list.php', $data);
        $this->load->view('partial/main/footer.php');
        $this->load->view('content/logistik/ajax_view_faktur_not_list.php');
    }

    public function ajax_view_faktur_not_list()
    {
        $data = $this->M_Logistik->get_master_barang_not_listed();

        echo json_encode([
            'status' => true,
            'data' => $data
        ]);
    }

    public function ajax_update_kd_barang_not_list()
    {
        $kd_faktur = trim((string) $this->input->post('kd_faktur'));
        $old_kd_barang = trim((string) $this->input->post('old_kd_barang'));
        $new_kd_barang = trim((string) $this->input->post('new_kd_barang'));

        if ($kd_faktur === '' || $old_kd_barang === '' || $new_kd_barang === '') {
            echo json_encode([
                'status' => false,
                'message' => 'Data tidak lengkap'
            ]);
            return;
        }

        $affected = $this->M_Logistik->update_kd_barang_pre_do_by_faktur($kd_faktur, $old_kd_barang, $new_kd_barang);

        if ($affected < 1) {
            echo json_encode([
                'status' => false,
                'message' => 'Data tidak ditemukan atau tidak ada perubahan'
            ]);
            return;
        }

        echo json_encode([
            'status' => true,
            'message' => 'Kode barang berhasil diupdate',
            'affected_rows' => $affected
        ]);
    }

    public function get_list_faktur_ajax() ///ppp///
    {
        while (ob_get_level()) ob_end_clean();

        try {
            $data = $this->M_Logistik->get_data_penjualan_zahir();

            $result = [];
            foreach ($data as $row) {
                $result[] = [
                    'kd_faktur'     => $row->kd_faktur     ?? '-',
                    'tgl_inputer'   => $row->tgl_inputer_fmt ?? ($row->tgl_inputer ?? '-'),
                    'nama_customer' => $row->nama_customer  ?? '-',
                    'nama_kios'     => $row->nama_kios      ?? '-',
                    'alamat_kios'   => $row->alamat_kios    ?? '-',
                    'kd_rute'       => $row->kd_rute        ?? '-',
                    'regional'      => $row->regional       ?? '-',
                    'total_barang'  => $row->total_barang   ?? 0,
                    'data_sts'      => $row->data_sts       ?? '-',
                ];
            }

            header('Content-Type: application/json');
            echo json_encode(['status' => true, 'data' => $result]);

        } catch (Exception $e) {
            header('Content-Type: application/json');
            echo json_encode(['status' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }

    public function cancel_fk($kd_faktur, $kd_do)
    {
        $this->M_Logistik->delete_faktur_customer($kd_faktur);
        $this->M_Logistik->delete_faktur_cus($kd_faktur);
        redirect('detail_do/' . $kd_do);
    }

    public function detail_do($kd_do)
    {
        if ($this->input->method(TRUE) === 'POST') {
            $kd_faktur = trim($this->input->post('kd_faktur'));
            $note_faktur = trim($this->input->post('note_faktur'));

            if ($kd_faktur !== '') {
                $this->M_Logistik->update_note_faktur($kd_faktur, $note_faktur);
            }

            redirect('detail_do/' . $kd_do);
            return;
        }

        $query = $this->db->query("SELECT
            x.norut,d.nama_customer AS nama_kios,d.telp1,d.telp2,x.kd_rute,d.regional,x.id,x.kd_faktur,x.tgl_transaksi,COALESCE(NULLIF(x.note_faktur, ''), fp.catatan, '') AS note_faktur,c.kode_barang AS kd_system,c.nama_barang AS nm_barang,
            x.no_lot,x.nominal_p,x.jtempo,x.tgl_exp,x.satuan,x.status,x.kd_do,x.qty,(c.kotak * c.pcs * c.dus)      AS dimensi,FLOOR(x.qty / NULLIF((c.kotak * c.pcs * c.dus), 0)) AS qty_box,
            (x.qty % NULLIF((c.kotak * c.pcs * c.dus), 0)) AS qty_pcs
        FROM (
            SELECT
                a.id,
                a.norut,
                a.kd_do,
                a.kd_customer,
                a.kd_rute,
                a.kd_faktur,
                a.tgl_transaksi,
                a.kd_barang,
                a.no_lot,
                a.tgl_exp,
                a.nominal_p,
                a.jtempo,
                a.note_faktur,
                a.satuan,
                a.status,
                SUM(a.qty) AS qty
            FROM tb_detail_do a
            JOIN tb_do b ON b.kd_do = a.kd_do
            WHERE b.kd_do = '$kd_do'
            GROUP BY
                a.id,
                a.norut,
                a.kd_do,
                a.kd_customer,
                a.kd_rute,
                a.kd_faktur,
                a.tgl_transaksi,
                a.kd_barang,
                a.no_lot,
                a.tgl_exp,
                a.nominal_p,
                a.jtempo,
                a.note_faktur,
                a.satuan,
                a.status
        ) x
        JOIN tbpo_barang c ON c.kode_barang = x.kd_barang
        JOIN tb_customer d ON d.kd_customer = x.kd_customer
        JOIN tb_do bd ON bd.kd_do = x.kd_do
        LEFT JOIN tb_log_confirm_sales lcs
            ON lcs.id = (
                SELECT l2.id
                FROM tb_log_confirm_sales l2
                WHERE l2.kd_do = bd.kd_do
                ORDER BY l2.confirm_at DESC, l2.id DESC
                LIMIT 1
            )
        LEFT JOIN tbso_faktur_penjualan fp ON fp.no_faktur = x.kd_faktur
        ORDER BY
            x.norut ASC,
            x.kd_faktur ASC,
            c.nama_barang ASC;", array($kd_do));

        $querytc = $this->db->query("SELECT 
				a.norut, d.nama_customer as nama_kios, d.telp1, d.telp2, a.kd_rute ,d.regional, a.id,
                a.kd_faktur,a.tgl_transaksi, a.nominal_p , a.jtempo,    
                a.tgl_exp, a.satuan, a.status, a.kd_do
                FROM tb_detail_do a
                JOIN tb_customer d ON d.kd_customer = a.kd_customer
                JOIN tb_do b ON b.kd_do = a.kd_do
                WHERE b.kd_do = '$kd_do'
                GROUP BY a.kd_faktur
                ORDER BY a.norut
            ", array($kd_do));

        $querysts = $this->db->query("SELECT a.* FROM tb_do a where a.kd_do = '$kd_do'")->result();

        $query1 = $this->db->query("SELECT
            b.id,
            b.kd_do,
            b.regional,
            b.nolambung,
            b.driver,
            b.tgl_pengiriman,
            COALESCE(plat.noplat, b.nolambung) AS noplat,
            plat.nm_truk,
            COALESCE(driver.nama_driver, b.driver) AS nama_driver,
            COUNT(DISTINCT a.kd_barang) AS total_barang,
                ROUND(SUM(a.qty * m.berat)/1000000,2) AS total_tonase_faktur,
                ROUND(SUM(a.qty * COALESCE(m.kubikasi, 0)),2) AS total_kubikasi,
            COUNT(DISTINCT a.kd_customer) AS total_customer,
            COUNT(DISTINCT a.kd_faktur) AS total_faktur,
            COUNT(DISTINCT a.kd_customer) AS totalfaktur
            FROM tb_detail_do a
            JOIN tb_do b
                ON b.kd_do = a.kd_do
            JOIN tbpo_barang m
                ON m.kode_barang = a.kd_barang
            LEFT JOIN tb_op_plat plat
                ON plat.id = b.nolambung
            LEFT JOIN tb_op_driver driver
                ON driver.kd_driver = b.driver
            WHERE b.kd_do = '$kd_do'
            GROUP BY b.id,b.kd_do,b.regional,b.nolambung,b.driver,b.tgl_pengiriman,plat.noplat,plat.nm_truk,driver.nama_driver;
        ");
        $query2 = $this->db->query("
            SELECT
                a.*,
                lcs.action AS sales_confirm_status,
                lcs.confirm_by AS sales_confirm_by,
                lcs.confirm_at AS sales_confirm_at,
                lcs.note AS sales_confirm_note
            FROM tb_do a
            LEFT JOIN tb_log_confirm_sales lcs
                ON lcs.id = (
                    SELECT l2.id
                    FROM tb_log_confirm_sales l2
                    WHERE l2.kd_do = a.kd_do
                    ORDER BY l2.confirm_at DESC, l2.id DESC
                    LIMIT 1
                )
            WHERE a.kd_do = ?
        ", [$kd_do]);
        $query3 = $this->db->where('kd_do', $kd_do)->get('tb_detail_do');

        $data['page_title']     = 'KARISMA - LOGISTIK';
        $data['kdo']            = $query1->result();
        $data['dostatus']       = $query2->result();
        $data['dostatuss']      = $query3->result();
        $data['data_list']      = $query->result();
        $data['datatc']         = $querytc->result();
        $data['doprintsts']     = $querysts;

        $data['driver']         = $this->M_Logistik->getalldriver();
        $data['truck']          = $this->M_Logistik->getallplat();
        $data['rute_options']   = $this->M_Logistik->get_rute_do_options();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/body_detaildo.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function update_urutan_faktur_do()
    {
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/json; charset=utf-8');

        $kd_do = trim($this->input->post('kd_do'));
        $urutan = $this->input->post('urutan');

        if ($kd_do === '' || !is_array($urutan) || empty($urutan)) {
            echo json_encode(['msg' => 'error', 'message' => 'Data urutan faktur tidak lengkap']);
            exit;
        }

        $urutan = array_values(array_unique(array_filter(array_map('trim', $urutan))));
        if (empty($urutan)) {
            echo json_encode(['msg' => 'error', 'message' => 'Data faktur tidak valid']);
            exit;
        }

        $existing = $this->db->select('kd_faktur')
            ->distinct()
            ->where('kd_do', $kd_do)
            ->get('tb_detail_do')
            ->result_array();

        $existing_faktur = array_column($existing, 'kd_faktur');
        sort($existing_faktur);
        $posted_faktur = $urutan;
        sort($posted_faktur);

        if ($existing_faktur !== $posted_faktur) {
            echo json_encode(['msg' => 'error', 'message' => 'Ada faktur yang tidak ditemukan pada DO ini']);
            exit;
        }

        $updated = $this->M_Logistik->update_urutan_faktur_do($kd_do, $urutan);

        echo json_encode([
            'msg' => $updated ? 'success' : 'error',
            'message' => $updated ? 'Urutan faktur berhasil disimpan' : 'Gagal menyimpan urutan faktur'
        ]);
        exit;
    }

    public function edited_rute_do()
    {
        $id         = $this->input->post('id');
        $kd_do      = $this->input->post('kddo');
        $regional   = $this->input->post('regional');

        if (!$this->M_Logistik->get_rute_do($regional)) {
            $this->session->set_flashdata('error', 'Rute tidak valid atau belum memiliki tipe LK/KK.');
            redirect('detail_do/' . $kd_do);
            return;
        }

        $edit   = array(
            'regional'  => $regional
        );

        $this->M_Logistik->edited_rute_do($id, $edit);
        redirect('detail_do/' . $kd_do);
    }

    public function acc_check($id, $action, $kd)
    {
        switch ($action) {

            case '1':
                $update_sts = array(
                    'status'    => '2'
                );
                $this->M_Logistik->update_sts_detail_checker($update_sts, $id);
                redirect('detail_do/' . $kd);
                break;

            case '2':
                $update_sts = array(
                    'status'    => '3'
                );
                $this->M_Logistik->update_sts_detail_checker($update_sts, $id);
                redirect('detail_do/' . $kd);
                break;
            case '3':
                $update_sts = array(
                    'status'    => '1   '
                );
                $this->M_Logistik->update_sts_detail_checker($update_sts, $id);
                redirect('detail_do/' . $kd);
                break;
        }
    }

    public function rekam_order_check()
    {
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/json; charset=utf-8');

        date_default_timezone_set("Asia/Jakarta");

        $kd               = $this->input->post('kd_do');
        $nolambung        = $this->input->post('platno');
        $tgldeliv         = $this->input->post('tgl_krim');
        $driver           = $this->input->post('driver');
        $jenis_pengiriman = $this->input->post('jenis_pengiriman');
        $dateprenow       = date("Y-m-d");
        $datenow          = date('d/m/Y');

        if (!$kd || !$nolambung || !$tgldeliv || !$driver) {
            echo json_encode(['msg' => 'error', 'message' => 'Data tidak lengkap']);
            exit;
        }

        if (!in_array($jenis_pengiriman, ['expedisi_kantor', 'expedisi_luar'])) {
            $jenis_pengiriman = 'expedisi_kantor';
        }

        $getdetail = $this->M_Logistik->get_do_cust_byfaktur_ics($kd);

        if (empty($getdetail)) {
            echo json_encode(['msg' => 'error', 'message' => 'Detail DO tidak ditemukan untuk kode: ' . $kd]);
            exit;
        }

        $do_before_rekam = $this->db
            ->select('status')
            ->where('kd_do', $kd)
            ->limit(1)
            ->get('tb_do')
            ->row();

        // Rekam DO yang sudah Siap Loading menjadi On Delivery.
        $dataupdated_do = [
            'nolambung'             => $nolambung,
            'driver'                => $driver,
            'tgl_pengiriman'        => $tgldeliv,
            'status'                => 5,
        ];

        $dataupdateddetail_do = [
            'dt_status' => 1,
            'status'    => 4,
            'input_at'  => $datenow
        ];

        $datalog = [
            'kd_do'      => $kd,
            'tgl_input'  => date('d/m/Y'),
            'keterangan' => "REKAM ORDER - ON DELIVERY",
            'inputer'    => $this->session->userdata('nama')
        ];

        $insert_batch   = [];
        $kd_faktur_list = [];

        foreach ($getdetail as $det) {
            $insert_batch[] = [
                'kd_do'         => $kd,
                'kd_faktur'     => $det->kd_faktur,
                'tgl_transaksi' => $det->tgl_transaksi,
                'kd_barang'     => $det->kd_barang,
                'nama_barang'   => $det->nama_barang,
                'qty'           => $det->qty,
                'no_lot'        => $det->no_lot,
                'exp_date'      => date('m/d/Y', strtotime($det->tgl_exp)),
                'input_at'      => $datenow
            ];

            $kd_faktur_list[] = $det->kd_faktur;
        }

        $kd_faktur_list = array_unique($kd_faktur_list);

        $this->M_Logistik->update_pre_do_delivery_at($kd_faktur_list, $dateprenow);
        $this->M_Logistik->insert_batch_do_detail_ics($insert_batch);
        $this->M_Logistik->insertlog_do($datalog);
        $this->M_Logistik->update_checker_done($kd, $dataupdated_do);
        $this->M_Logistik->update_checker_detail_done($kd, 1, $dataupdateddetail_do);
        $this->M_Logistik->sync_faktur_status_by_do($kd, 'selesai');

        if ($do_before_rekam && (string)$do_before_rekam->status === '3') {
            $this->M_Checker->sync_do_activity($kd, 'cetak_do', $this->session->userdata('nama'));
        }

        echo json_encode(['msg' => 'success', 'message' => 'DO berhasil direkam menjadi On Delivery.']);
        exit;
    }

    /**
     * Endpoint konfirmasi sales — dipanggil dari halaman Sales
     * POST: kd_do, action (siap/belum_siap), note
     */
    public function confirm_sales()
    {
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/json; charset=utf-8');

        $kd_do      = $this->input->post('kd_do');
        $action     = $this->input->post('action');     // 'siap' atau 'belum_siap'
        $note       = $this->input->post('note') ?? '';
        $confirm_by = $this->session->userdata('nama');

        if (!$kd_do || !in_array($action, ['siap', 'belum_siap'])) {
            echo json_encode(['msg' => 'error', 'message' => 'Data tidak valid']);
            exit;
        }

        // Pastikan DO ada dan statusnya 2 (menunggu konfirmasi)
        $do = $this->db->where('kd_do', $kd_do)->where('status', 2)->get('tb_do')->row();
        if (!$do) {
            echo json_encode(['msg' => 'error', 'message' => 'DO tidak ditemukan atau status tidak sesuai']);
            exit;
        }

        $affected = $this->M_Logistik->update_sales_confirm($kd_do, $action, $confirm_by, $note);

        if ($affected > 0 || $this->db->affected_rows() >= 0) {
            $msg = ($action === 'siap')
                ? 'DO dikonfirmasi Siap Loading. Status berubah ke On Delivery.'
                : 'DO ditandai Belum Siap Loading. Menunggu konfirmasi ulang.';

            // Jika siap → insert ledger finalize (opsional, sesuai kebutuhan)
            if ($action === 'siap') {
                $datalog = [
                    'kd_do'      => $kd_do,
                    'tgl_input'  => date('d/m/Y'),
                    'keterangan' => "KONFIRMASI SALES - SIAP LOADING oleh " . $confirm_by,
                    'inputer'    => $confirm_by
                ];
                $this->M_Logistik->insertlog_do($datalog);
                $this->M_Checker->sync_do_activity($kd_do, 'siap_loading', $confirm_by);

                // Update status faktur sesuai status DO.
                $this->M_Logistik->sync_faktur_status_by_do($kd_do, 'selesai');
            }

            echo json_encode([
                'msg' => 'success',
                'message' => $msg,
                'action' => $action,
                'accounting' => isset($accountingResults) ? $accountingResults : [],
            ]);
        } else {
            echo json_encode(['msg' => 'error', 'message' => 'Gagal menyimpan konfirmasi']);
        }
        exit;
    }

    private function post_accounting_sales_invoice_for_do($kd_do, array $faktur_list)
    {
        if (!$this->db->table_exists('tbkeu_jurnal') || !$this->db->table_exists('tbkeu_mapping_akun')) {
            return [];
        }

        $this->load->library('Accounting_source_service');
        $results = [];
        foreach ($faktur_list as $fk) {
            $kdFaktur = is_array($fk) ? ($fk['kd_faktur'] ?? '') : (string)$fk;
            $kdFaktur = trim((string)$kdFaktur);
            if ($kdFaktur === '') {
                continue;
            }
            $results[$kdFaktur] = $this->accounting_source_service->post_sales_invoice(
                $kdFaktur,
                $kd_do,
                (int)$this->session->userdata('id') ?: null
            );
        }

        return $results;
    }

    public function repost_status()
    {
        $kd_do = $this->input->post('kd_do');
        $status = $this->input->post('status');

        if (!$kd_do || $status === null) {
            echo json_encode(['msg' => 'error', 'message' => 'Data tidak lengkap']);
            return;
        }

        $this->db->where('kd_do', $kd_do);

        $updated        = $this->db->update('tb_do', ['status' => $status]);

        if ($updated) {
            echo json_encode(['msg' => 'success']);
            $datalog = [
                'kd_do'         => $kd_do,
                'tgl_input'     => date('d/m/Y'),
                'keterangan'    => "REPOST",
                'inputer'       => $this->session->userdata('nama')
            ];
            $repostdo = [
                'status'    => '1'
            ];

            $this->M_Logistik->insertlog_do($datalog);
            $this->M_Logistik->updated_repost_do($kd_do, $repostdo);

            $this->M_Logistik->sync_faktur_status_by_do($kd_do, 'draft');
        } else {
            echo json_encode(['msg' => 'error', 'message' => 'Gagal update status']);
        }
    }

    public function delete_ics_do()
    {
        $kd_do = $this->input->post('kd_do');

        if (!$kd_do) {
            echo json_encode(['msg' => 'error', 'message' => 'Kode DO tidak ditemukan']);
            return;
        }

        $exists = $this->db->get_where('tb_ics_do', ['kd_do' => $kd_do])->num_rows();
        if ($exists == 0) {
            echo json_encode(['msg' => 'error', 'message' => 'Data tidak ditemukan']);
            return;
        }

        $this->db->where('kd_do', $kd_do);
        $deleted = $this->db->delete('tb_ics_do');

        if ($deleted) {
            echo json_encode(['msg' => 'success', 'message' => 'Data berhasil dihapus']);
        } else {
            echo json_encode(['msg' => 'error', 'message' => 'Gagal menghapus data']);
        }
    }

    // public function list_faktur_sortby_rute($kdfaktur, $rute)
    // {
    //     $data['page_title']     = 'KARISMA - LOGISTIK';
    //     $data['kdfaktur']       = $kdfaktur;
    //     $data['list_faktur']    = $this->M_Logistik->get_list_by_rute($rute);

    //     $this->load->view('partial/main/header.php', $data);
    //     $this->load->view('content/logistik/list_faktur_by_rute.php', $data);
    //     $this->load->view('partial/main/footer.php');
    // }

    public function list_faktur_sortby_rute($kdfaktur)
    {
        $data['page_title']     = 'KARISMA - LOGISTIK';
        $data['kdfaktur']       = $kdfaktur;
        $data['list_faktur']    = $this->M_Logistik->get_list_by_rute();
        $data['do_summary']     = $this->M_Logistik->get_do_tonase_kubikasi_summary($kdfaktur);

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/list_faktur_by_rute.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function insertfromdraft($kddo = null, $kdfaktur = null)
    {
        $kddo = $kddo !== null ? rawurldecode($kddo) : trim((string)$this->input->get('kddo', true));
        $kdfaktur = $kdfaktur !== null ? rawurldecode($kdfaktur) : trim((string)$this->input->get('kd_faktur', true));

        if ($kddo === '' || $kdfaktur === '') {
            show_404();
            return;
        }

        $this->_insert_faktur_to_do($kddo, $kdfaktur);
        redirect('list_faktur/' . $kddo);
    }

    public function insertfromdraft_batch()
    {
        $kddo = trim((string)$this->input->post('kddo', true));
        $fakturs = $this->input->post('kd_faktur', true);

        if ($kddo === '' || empty($fakturs) || !is_array($fakturs)) {
            $this->session->set_flashdata('warning', 'Pilih minimal 1 faktur terlebih dahulu.');
            redirect($kddo !== '' ? 'list_faktur/' . $kddo : 'logistik');
            return;
        }

        $success = 0;
        foreach (array_unique($fakturs) as $kd_faktur) {
            $kd_faktur = trim((string)$kd_faktur);
            if ($kd_faktur !== '' && $this->_insert_faktur_to_do($kddo, $kd_faktur)) {
                $success++;
            }
        }

        if ($success > 0) {
            $this->session->set_flashdata('success', $success . ' faktur berhasil ditambahkan ke DO.');
        } else {
            $this->session->set_flashdata('warning', 'Tidak ada faktur yang berhasil ditambahkan.');
        }

        redirect('list_faktur/' . $kddo);
    }

    private function _insert_faktur_to_do($kddo, $kdfaktur)
    {
        date_default_timezone_set("Asia/Jakarta");
        $get_pre_do = $this->M_Logistik->get_do_cust($kdfaktur);
        $getdetail  = $this->M_Logistik->get_do_cust_byfaktur($kdfaktur);

        $now = date("Y-m-d H:i:s");
        $inserted = false;

        if ($get_pre_do) {
            $data_tmp_det_do = [];
            $kdfaktur = null;

            foreach ($get_pre_do as $g) {
                $kdfaktur = $g->kd_faktur;
            }

            if ($getdetail) {
                foreach ($getdetail as $det) {
                    $data_tmp_det_do[] = array(
                        'id_pre_do'     => $det->id,
                        'kd_do'         => $kddo,
                        'kd_faktur'     => $det->kd_faktur,
                        'tgl_transaksi' => $det->tgl_inputer,
                        'kd_rute'       => $det->kd_rute,
                        'kd_customer'   => $det->kd_customer,
                        'kd_barang'     => $det->kd_barang,
                        'nama_barang'   => $det->nama_barang,
                        'qty'           => $det->qty,
                        'satuan'        => $det->satuan,
                        'no_lot'        => $det->no_lot,
                        'tgl_exp'       => $det->tgl_exp,
                        'norut'         => 0,
                        'note_faktur'   => $det->note_faktur ?? '',
                        'dt_status'     => 1,
                        'status'        => 1,
                        'create_at'     => $now
                    );
                }
                if (!empty($data_tmp_det_do)) {
                    $this->M_Logistik->insert_fakturfrom_draft_batch($data_tmp_det_do);
                    $inserted = true;
                }
                $update_pre_do = array(
                    'data_sts' => '3'
                );
                $this->M_Logistik->update_sts_pre_do($kdfaktur, $update_pre_do);
            }
        }
        return $inserted;
    }

    public function print_do($kd_do)
    {
        $do = $this->db
            ->where('kd_do', $kd_do)
            ->limit(1)
            ->get('tb_do')
            ->row();

        if (!$do) {
            show_404();
        }
        $status = $do->status;
        $query = $this->db->query("SELECT
            x.norut,
            d.nama_customer AS nama_kios,
            d.telp1,
            d.telp2,
            x.kd_rute,
            d.regional,
            x.id,
            x.kd_faktur,
            x.tgl_transaksi,
            c.nama_barang AS nm_barang,
            x.no_lot,
            x.tgl_exp,
            x.satuan,
            x.status,
            x.kd_do,
            d.jam_buka_tutup,
            d.karakteristik_kios,
            x.qty,
            (c.kotak * c.pcs * c.dus) AS dimensi,
            COALESCE(FLOOR(x.qty / NULLIF((c.kotak * c.pcs * c.dus), 0)), 0) AS qty_box,
            COALESCE((x.qty % NULLIF((c.kotak * c.pcs * c.dus), 0)), x.qty) AS qty_pcs
        FROM (
            SELECT
                a.id,
                a.norut,
                a.kd_do,
                a.kd_customer,
                a.kd_rute,
                a.kd_faktur,
                a.tgl_transaksi,
                a.kd_barang,
                a.no_lot,
                a.tgl_exp,
                a.satuan,
                a.status,
                SUM(a.qty) AS qty
            FROM tb_detail_do a
            LEFT JOIN tb_do b ON b.kd_do = a.kd_do
            WHERE b.kd_do = ?
            GROUP BY
                a.id, a.norut, a.kd_do, a.kd_customer,
                a.kd_rute, a.kd_faktur, a.tgl_transaksi,
                a.kd_barang, a.no_lot, a.tgl_exp,
                a.satuan, a.status
        ) x
        LEFT JOIN tbpo_barang c ON c.kode_barang = x.kd_barang
        LEFT JOIN tb_customer d ON d.kd_customer = x.kd_customer
        ORDER BY x.norut ASC, x.kd_faktur ASC, c.nama_barang ASC", [$kd_do]);

        $querysts = $this->db->query("SELECT
            b.kd_do,
            b.regional,
            b.nolambung,
            b.driver,
            COALESCE(plat.noplat, b.nolambung) AS noplat,
            plat.nm_truk,
            COALESCE(driver.nama_driver, b.driver) AS nama_driver,
            b.tgl_pengiriman,
            COUNT(DISTINCT a.kd_barang) AS total_barang,
            ROUND(SUM(a.qty * c.berat)/1000000,2) AS total_tonase_faktur,
            ROUND(SUM(a.qty * COALESCE(c.kubikasi, 0)),2) AS total_kubikasi,
            COUNT(DISTINCT a.kd_customer) AS totalfaktur
        FROM tb_detail_do a
        LEFT JOIN tb_do b ON b.kd_do = a.kd_do
        LEFT JOIN tbpo_barang c ON c.kode_barang = a.kd_barang
        LEFT JOIN tb_op_plat plat ON plat.id = b.nolambung
        LEFT JOIN tb_op_driver driver ON driver.kd_driver = b.driver
        WHERE b.kd_do = ?
        GROUP BY b.kd_do, b.regional, b.nolambung, b.driver", [$kd_do])->row();

        if ($status == 1) {

            $kd_driver = $this->input->get('driver');
            $nolambung = $this->input->get('plat');

            if ($kd_driver) {
                $driver = $this->M_Logistik->get_driver_name_by_kd($kd_driver);

                if ($driver) {
                    $querysts->nama_driver = $driver->nama_driver;
                } else {
                    $querysts->nama_driver = $kd_driver;
                }
            }

            if ($nolambung) {
                $plat = $this->M_Logistik->get_truck_plate_by_id($nolambung);

                if ($plat) {
                    $querysts->noplat = $plat->noplat;
                } else {
                    $querysts->noplat = $nolambung;
                }
            }
        }

        $data['page_title']  = 'KARISMA - LOGISTIK';
        $data['kdo']         = [$do];
        $data['dostatus']    = [$do];
        $data['data_list']   = $query->result();
        $data['doprintsts']  = $querysts;

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/printout_do.php', $data);
        $this->load->view('partial/main/footerprint.php');
    }


    public function print_regis($kd_do)
    {
        $query = $this->db->query("SELECT 
				a.norut, d.nama_customer as nama_kios, d.telp1, d.telp2, a.kd_rute ,d.regional, a.id,
                a.kd_faktur, a.tgl_transaksi, c.nm_barang, a.no_lot, 
                a.tgl_exp, a.satuan,a.nominal_p AS valuep, a.jtempo AS tempo,
                a.status, a.kd_do,d.jam_buka_tutup AS jam_buka_tutup, d.karakteristik_kios AS karakteristik_kios,
                (SELECT SUM(f.qty) FROM tb_detail_do f WHERE a.kd_faktur = f.kd_faktur 
                AND a.kd_barang = f.kd_barang AND a.no_lot = f.no_lot ) AS qty,
                (c.p*c.l*c.t) AS dimensi,
                FLOOR((SELECT SUM(f.qty) FROM tb_detail_do f WHERE a.kd_faktur = f.kd_faktur 
                AND a.kd_barang = f.kd_barang AND a.no_lot = f.no_lot )/(c.p*c.l*c.t)) AS qty_box,
                ((SELECT SUM(f.qty) FROM tb_detail_do f WHERE a.kd_faktur = f.kd_faktur 
                AND a.kd_barang = f.kd_barang AND a.no_lot = f.no_lot)-((FLOOR((SELECT SUM(f.qty) FROM tb_detail_do f WHERE a.kd_faktur = f.kd_faktur 
                AND a.kd_barang = f.kd_barang AND a.no_lot = f.no_lot )/(c.p*c.l*c.t)))*(c.p*c.l*c.t))) AS qty_pcs
                FROM tb_detail_do a
                JOIN tb_do b ON b.kd_do = a.kd_do
                JOIN tb_master_barang c ON c.kode_barang = a.kd_barang
                JOIN tb_customer d ON d.kd_customer = a.kd_customer
                WHERE b.kd_do = '$kd_do'
                GROUP BY a.kd_barang , a.no_lot
                ORDER BY MIN(a.norut) ASC, a.kd_faktur ASC, c.nm_barang ASC
            ", array($kd_do));

        $querytc = $this->db->query("SELECT 
				a.norut, d.nama_customer as nama_kios, d.telp1, d.telp2, a.kd_rute ,d.regional, a.id,
                a.kd_faktur,a.tgl_transaksi, a.nominal_p , a.jtempo, 
                a.tgl_exp, a.satuan, a.status, a.kd_do,d.alamat_kios
                FROM tb_detail_do a
                JOIN tb_customer d ON d.kd_customer = a.kd_customer
                JOIN tb_do b ON b.kd_do = a.kd_do
                WHERE b.kd_do = '$kd_do'
                GROUP BY a.kd_faktur
                ORDER BY a.norut ASC, a.kd_faktur ASC
            ", array($kd_do));

        $querysts = $this->db->query("SELECT
                b.kd_do,
                b.regional,
                b.nolambung,
                b.driver,
                COALESCE(plat.noplat, b.nolambung) AS noplat,
                plat.nm_truk,
                COALESCE(driver.nama_driver, b.driver) AS nama_driver,
                b.tgl_pengiriman,
                COUNT(DISTINCT a.kd_barang) AS total_barang,
                ROUND(SUM(a.qty * c.berat)/1000,2) AS total_tonase_faktur,
                ROUND(SUM(a.qty * COALESCE(c.kubikasi, 0)),2) AS total_kubikasi,
                COUNT(DISTINCT a.kd_faktur) AS totalfaktur
            FROM
                tb_detail_do a
            JOIN tb_do b ON b.kd_do = a.kd_do
            JOIN tb_master_barang c ON c.kode_barang = a.kd_barang
            LEFT JOIN tb_op_plat plat ON plat.id = b.nolambung
            LEFT JOIN tb_op_driver driver ON driver.kd_driver = b.driver
            WHERE
                b.kd_do = '$kd_do'
            GROUP BY
                b.kd_do, b.regional, b.nolambung, b.driver, b.tgl_pengiriman, plat.noplat, plat.nm_truk, driver.nama_driver
            ")->result();

        $data['page_title']  = 'KARISMA - LOGISTIK';
        $query1 = $this->db->where('kd_do', $kd_do)->limit(1)->get('tb_detail_do');
        $query2 = $this->db->where('kd_do', $kd_do)->get('tb_do');
        $data['kdo'] = $query1->result();
        $data['dostatus'] = $query2->result();
        $data['data_list'] = $query->result();
        $data['datatc'] = $querytc->result();
        $data['doprintsts'] = $querysts;

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/printout_regis.php', $data);
        $this->load->view('partial/main/footerprint.php');
    }

    public function print_checker($kd_do)
    {
        $query = $this->db->query("SELECT
            ROW_NUMBER() OVER (ORDER BY a.nama_barang) AS nomor_urut,
            a.nama_barang,
            a.no_lot,
            a.tgl_exp,
            (b.p*b.l*b.t) AS dimensi,
            sum(a.qty) AS qty,
            COALESCE(FLOOR(sum(a.qty) / NULLIF((b.kotak * b.pcs * b.dus), 0)), 0) AS qty_box,
            COALESCE((sum(a.qty) - FLOOR(sum(a.qty) / NULLIF((b.kotak * b.pcs * b.dus), 0)) * (b.kotak * b.pcs * b.dus)), sum(a.qty)) AS qty_pcs
            FROM tb_detail_do a
            JOIN tbpo_barang b ON b.kode_barang = a.kd_barang
            WHERE a.kd_do = '$kd_do'
            GROUP BY a.kd_barang , a.tgl_exp , a.no_lot");

        $query1 = $this->db->where('kd_do', $kd_do)->limit(1)->get('tb_detail_do');
        $query2 = $this->db->where('kd_do', $kd_do)->get('tb_do');

        $data['page_title']  = 'KARISMA - LOGISTIK';
        $data['kdo'] = $query1->result();
        $data['dostatus'] = $query2->result();
        $data['data_list'] = $query->result();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/printout_checker.php', $data);
        $this->load->view('partial/main/footerprint.php');
    }

    public function get_driver()
    {
        $data = $this->M_Logistik->select_driver();
        echo json_encode($data);
    }

    public function get_noplat()
    {
        $data = $this->M_Logistik->select_plat();
        echo json_encode($data);
    }

    public function insert_tmp($kd = null, $action = null)
    {
        $kd = $kd !== null ? rawurldecode($kd) : trim((string)$this->input->get('kd_faktur', true));
        $action = $action !== null ? $action : trim((string)$this->input->get('action', true));

        if ($kd === '' || $action === '') {
            show_404();
            return;
        }

        switch ($action) {

            case 'formdetail':

                date_default_timezone_set("Asia/Jakarta");
                $get_pre_do = $this->M_Logistik->get_do_cust($kd);
                $det_pre_do = $this->M_Logistik->det_do_cust($kd);
                $kddo       = $this->M_Logistik->generate_kd_do();
                $now        = date("Y-m-d h:i:sa");

                if ($get_pre_do) {
                    foreach ($get_pre_do as $g) {
                        $kdfaktur = $g->kd_faktur;
                    }

                    if ($det_pre_do) {
                        foreach ($det_pre_do as $det) {
                            $tmp_det_do  = array(
                                'id_pre_do'     => $det->id,
                                'kd_do'         => $kddo,
                                'tgl_transaksi' => $det->tgl_inputer,
                                'kd_faktur'     => $det->kd_faktur,
                                'kd_rute'       => $det->kd_rute,
                                'kd_customer'   => $det->kd_customer,
                                'kd_barang'     => $det->kd_barang,
                                'nm_barang'     => $det->nama_barang,
                                'qty'           => $det->qty,
                                'satuan'        => $det->satuan,
                                'no_lot'        => $det->no_lot,
                                'tgl_exp'       => $det->tgl_exp,
                                'nominal_p'     => $det->nominal_p,
                                'jtempo'        => $det->jtempo,
                                'note_faktur'   => $det->note_faktur ?? '',
                                'barang_sts'    => $det->barang_sts,
                            );
                            $this->M_Logistik->insert_tmp_detdo($tmp_det_do);
                        }
                    }

                    $datainsert = array(
                        'kd_do'      => $kddo,
                        'kd_faktur'  => $kdfaktur,
                        'input_at'   => $now
                    );

                    $update_pre_do = array(
                        'data_sts'    => '2'
                    );

                    $this->M_Logistik->insert_tmp_do($datainsert);
                    $this->M_Logistik->update_sts_pre_do($kdfaktur, $update_pre_do);
                    redirect('detail_fk?kd_faktur=' . rawurlencode($kd));
                }
                break;

            case 'formlist':
                date_default_timezone_set("Asia/Jakarta");
                $get_pre_do = $this->M_Logistik->get_do_cust($kd);
                $getdetail  = $this->M_Logistik->get_do_cust_byfaktur($kd);
                $kddo       = $this->M_Logistik->generate_kd_do();
                $now        = date("Y-m-d H:i:s");

                if ($get_pre_do) {
                    $data_tmp_det_do = [];
                    $kdfaktur = null;
                    foreach ($get_pre_do as $g) {
                        $kdfaktur = $g->kd_faktur;
                    }
                    if ($getdetail) {
                        foreach ($getdetail as $det) {
                            $data_tmp_det_do[] = array(
                                'id_pre_do'     => $det->id,
                                'kd_do'         => $kddo,
                                'tgl_transaksi' => $det->tgl_inputer,
                                'kd_faktur'     => $det->kd_faktur,
                                'kd_rute'       => $det->kd_rute,
                                'kd_customer'   => $det->kd_customer,
                                'kd_barang'     => $det->kd_barang,
                                'nm_barang'     => $det->nama_barang,
                                'qty'           => $det->qty,
                                'satuan'        => $det->satuan,
                                'no_lot'        => $det->no_lot,
                                'tgl_exp'       => $det->tgl_exp,
                                'nominal_p'     => $det->nominal_p,
                                'jtempo'        => $det->jtempo,
                                'note_faktur'   => $det->note_faktur ?? '',
                                'barang_sts'    => $det->barang_sts,
                                'create_at'     => $now
                            );
                        }
                        if (!empty($data_tmp_det_do)) {
                            $this->M_Logistik->insert_tmp_detdo_batch($data_tmp_det_do);
                        }

                        $datainsert = array(
                            'kd_do'     => $kddo,
                            'kd_faktur' => $kdfaktur,
                            'input_at'  => $now
                        );
                        $this->M_Logistik->insert_tmp_do($datainsert);

                        $update_pre_do = array('data_sts' => '2');
                        $this->M_Logistik->update_sts_pre_do($kdfaktur, $update_pre_do);
                    }
                }
                redirect('create_do');
                break;

                redirect('create_do');
                break;

            case 'formlist_pending':

                date_default_timezone_set("Asia/Jakarta");
                $get_pre_do = $this->M_Logistik->get_do_cust($kd);
                $getdetail  = $this->M_Logistik->get_do_cust_byfaktur($kd);
                $kddo       = $this->M_Logistik->generate_kd_do();
                $now        = date("Y-m-d H:i:s");

                if ($get_pre_do) {
                    $data_tmp_det_do = [];
                    $kdfaktur = null;
                    foreach ($get_pre_do as $g) {
                        $kdfaktur = $g->kd_faktur;
                    }
                    if ($getdetail) {
                        foreach ($getdetail as $det) {
                            $data_tmp_det_do[] = array(
                                'id_pre_do'     => $det->id,
                                'kd_do'         => $kddo,
                                'tgl_transaksi' => $det->tgl_inputer,
                                'kd_faktur'     => $det->kd_faktur,
                                'kd_rute'       => $det->kd_rute,
                                'kd_customer'   => $det->kd_customer,
                                'kd_barang'     => $det->kd_barang,
                                'nm_barang'     => $det->nama_barang,
                                'qty'           => $det->qty,
                                'satuan'        => $det->satuan,
                                'no_lot'        => $det->no_lot,
                                'tgl_exp'       => $det->tgl_exp,
                                'nominal_p'     => $det->nominal_p,
                                'jtempo'        => $det->jtempo,
                                'note_faktur'   => $det->note_faktur ?? '',
                                'barang_sts'    => $det->barang_sts,
                                'create_at'     => $now
                            );
                        }
                        if (!empty($data_tmp_det_do)) {
                            $this->M_Logistik->insert_pnd_batch($data_tmp_det_do);
                        }

                        $update_pre_do = array(
                            'data_sts' => '4',
                            'barang_sts' => '2'
                        );

                        $this->M_Logistik->update_sts_pre_do($kdfaktur, $update_pre_do);
                    }
                }

                redirect('detail_fk_pnd/' . rawurlencode($kdfaktur));
                break;

            case 'formonsite':

                date_default_timezone_set("Asia/Jakarta");
                $get_pre_do = $this->M_Logistik->get_do_cust($kd);
                $getdetail  = $this->M_Logistik->get_do_cust_byfaktur($kd);
                $kddo       = $this->M_Logistik->generate_kd_do_onsite();
                $now        = date("Y-m-d H:i:s");
                $nowtoday   = date("Y-m-d");
                $todaydo    = date("d/m/Y");

                if ($get_pre_do) {
                    $data_tmp_det_do = [];
                    $kdfaktur = null;
                    foreach ($get_pre_do as $g) {
                        $kdfaktur = $g->kd_faktur;
                    }
                    if ($getdetail) {
                        foreach ($getdetail as $det) {
                            $data_tmp_det_do[] = array(
                                'id_pre_do'     => $det->id,
                                'kd_do'         => $kddo,
                                'kd_faktur'     => $det->kd_faktur,
                                'tgl_transaksi' => $det->tgl_inputer,
                                'kd_rute'       => $det->kd_rute,
                                'kd_customer'   => $det->kd_customer,
                                'kd_barang'     => $det->kd_barang,
                                'nama_barang'   => $det->nama_barang,
                                'qty'           => $det->qty,
                                'satuan'        => $det->satuan,
                                'no_lot'        => $det->no_lot,
                                'tgl_exp'       => date('m/d/Y', strtotime($det->tgl_exp)),
                                'norut'         => '0',
                                'nominal_p'     => $det->nominal_p,
                                'jtempo'        => $det->jtempo,
                                'note_faktur'   => $det->note_faktur ?? '',
                                'dt_status'     => '1',
                                'status'        => '4',
                                'input_at'      => $todaydo,
                                'create_at'     => $now
                            );

                            $data_onsite_ics[] = array(
                                'kd_do'             => $kddo,
                                'kd_faktur'         => $det->kd_faktur,
                                'tgl_transaksi'     => $det->tgl_inputer,
                                'kd_barang'         => $det->kd_barang,
                                'nama_barang'       => $det->nama_barang,
                                'qty'               => $det->qty,
                                'no_lot'            => $det->no_lot,
                                'exp_date'          => date('m/d/Y', strtotime($det->tgl_exp)),
                                'input_at'          => $todaydo
                            );
                        }

                        $data_onsite = array(
                            'kd_do'             => $kddo,
                            'nolambung'         => 'onsite',
                            'regional'          => 'onsite',
                            'driver'            => 'onsite',
                            'tgl_pengiriman'    => $nowtoday,
                            'tgl_create'        => $now,
                            'status'            => '4'
                        );
                        $this->M_Logistik->insert_do($data_onsite);
                        $this->M_Logistik->insertics_det_do($data_onsite_ics);

                        if (!empty($data_tmp_det_do)) {
                            $this->M_Logistik->insert_fakturfrom_draft_batch($data_tmp_det_do);
                        }
                        $update_pre_do = array(
                            'data_sts' => '2'
                        );
                        $this->M_Logistik->update_sts_pre_do($kdfaktur, $update_pre_do);
                    }
                }
                redirect('faktur_on_site');
                break;
        }
    }

    public function get_faktur()
    {
        $id = $this->input->post('kdfaktur');
        $this->db->select('a.nama_barang AS nama_barang, a.qty AS qty, a.satuan AS satuan');
        $this->db->from('tbso_faktur_detail a');
        $this->db->where('a.no_faktur', $id);
        $query = $this->db->get()->row();

        echo json_encode($query);
    }

    public function revert_do($kd = null, $action = null)
    {
        $kd = $kd !== null ? rawurldecode($kd) : trim((string)$this->input->get('kd_faktur', true));
        $action = $action !== null ? $action : trim((string)$this->input->get('action', true));

        if ($kd === '' || $action === '') {
            show_404();
            return;
        }

        switch ($action) {
            case 'revertdetail':
                $update_pre_do = [
                    'data_sts'   => '1',
                    'barang_sts' => '1'
                ];

                // Update status SO kembali ke draft
                $this->M_Logistik->update_sts_pre_do($kd, $update_pre_do);
                $this->M_Logistik->del_tmp_do($kd);
                $this->M_Logistik->del_tmp_do_det($kd);

                // ✅ Redirect ke create_do bukan detail_fk
                redirect('create_do');
                break;

            case 'formlist':
                $update_pre_do = [
                    'data_sts'   => '1',
                    'barang_sts' => '1'
                ];

                $this->M_Logistik->update_sts_pre_do($kd, $update_pre_do);
                $this->M_Logistik->del_tmp_do($kd);
                $this->M_Logistik->del_tmp_do_det($kd);

                redirect('create_do');
                break;
        }
    }

    public function truncatelog($kdupdate, $sts)
    {

        $this->M_Logistik->truncateitm($kdupdate, $sts);
        $this->M_Logistik->truncatests($kdupdate);

        redirect('logistik');
    }

    public function get_tmp_do()
    {
        $data = $this->M_Logistik->get_tmp_do();
        echo json_encode($data);
    }

    public function rekam_do()
    {
        // Bersihkan output buffer untuk pastikan response murni JSON
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/json');

        date_default_timezone_set("Asia/Jakarta");

        $kd_do     = $this->input->post('kd_do');
        $nolambung = $this->input->post('platno');
        $tgldeliv  = $this->input->post('tgl_krim');
        $kota      = $this->input->post('kota');
        $driver    = $this->input->post('driver');
        $now       = date("Y-m-d H:i:s");

        if (!$kd_do || !$kota) {
            echo json_encode(['msg' => 'error', 'message' => 'Data tidak lengkap']);
            exit;
        }

        if (!$this->M_Logistik->get_rute_do($kota)) {
            echo json_encode(['msg' => 'error', 'message' => 'Rute tidak valid atau belum memiliki tipe LK/KK']);
            exit;
        }

        $tmpdetail = $this->M_Logistik->get_tmp_dokd($kd_do);

        $datado = array(
            'kd_do'          => $kd_do,
            'nolambung'      => $nolambung,
            'regional'       => $kota,
            'driver'         => $driver,
            'tgl_pengiriman' => $tgldeliv,
            'tgl_create'     => $now,
            'status'         => '1'
        );

        $this->M_Logistik->insert_do($datado);

        if ($tmpdetail) {
            $update_ids = [];

            foreach ($tmpdetail as $tmp) {
                $kdfaktur    = $tmp->kd_faktur;
                $getkdfaktur = $this->M_Logistik->getkdfaktur($kdfaktur)->result();
                $norut       = 0;

                foreach ($getkdfaktur as $get_faktur_detail) {
                    $norut = $get_faktur_detail->norut_do;
                }

                $detaildo = array(
                    'id_pre_do'     => $tmp->id_pre_do,
                    'kd_do'         => $kd_do,
                    'kd_faktur'     => $tmp->kd_faktur,
                    'tgl_transaksi' => $tmp->tgl_transaksi,
                    'kd_rute'       => $tmp->kd_rute,
                    'kd_customer'   => $tmp->kd_customer,
                    'kd_barang'     => $tmp->kd_barang,
                    'nama_barang'   => $tmp->nm_barang,
                    'qty'           => $tmp->qty,
                    'satuan'        => $tmp->satuan,
                    'no_lot'        => $tmp->no_lot,
                    'tgl_exp'       => $tmp->tgl_exp,
                    'norut'         => $norut,
                    'nominal_p'     => $tmp->nominal_p,
                    'jtempo'        => $tmp->jtempo,
                    'dt_status'     => '1',
                    'status'        => '1',
                    'create_at'     => $tmp->create_at
                );

                $this->M_Logistik->insert_det_do($detaildo);
                $update_ids[] = $tmp->id_pre_do;
            }

            $kd_faktur_list = array_unique(array_column(
                array_map(function($t){ return ['kd_faktur' => $t->kd_faktur]; }, $tmpdetail),
                'kd_faktur'
            ));
            foreach ($kd_faktur_list as $fk) {
                $this->M_Logistik->update_sts_pre_do($fk, ['data_sts' => '2']);
            }

            $this->M_Logistik->deletetmp_detdo($kd_do);
            $this->M_Logistik->deletetmp_do($kd_do);

            echo json_encode(['msg' => 'success']);
        } else {
            echo json_encode(['msg' => 'error', 'message' => 'Data tmp tidak ditemukan']);
        }
        exit;
    }

    public function ics($gudang)
    {
        switch ($gudang) {
            case 'global':

                $data['page_title'] = 'KARISMA - ICS';
                $data['listics'] = $this->M_Logistik->getbarangics();
                $data['data_ics'] = $this->M_Logistik->getAllICS();
                $data['fefo'] = $this->M_Logistik->compareFEFO();
                $data['allbarang'] = $this->M_Logistik->compareAllBarang();
                $data['stat_fefo'] = $this->M_Logistik->statistikFEFO();
                $data['stat_allbarang'] = $this->M_Logistik->statistikAllBarang();

                $this->load->view('partial/main/header.php', $data);
                $this->load->view('content/logistik/ics/ics.php', $data);
                $this->load->view('partial/main/footer.php');
                $this->load->view('content/logistik/ics/ajaxics.php', $data);
                break;

            case 'induk':
                break;
        }
    }

    public function detail_fk($kd = null)
    {
        $kd = $kd !== null ? rawurldecode($kd) : trim((string)$this->input->get('kd_faktur', true));
        if ($kd === '') {
            show_404();
            return;
        }

        if (substr($kd, -3) === 'PND') {
            $kd_bersih = substr($kd, 0, -3);
        } else {
            $kd_bersih = $kd;
        }

        $data['page_title']     = 'KARISMA - LOGISTIK';
        $data['detail_fk']      = $this->M_Logistik->detail_fk($kd);
        $data['customer']       = $this->M_Logistik->det_customer($kd);
        $data['master_faktur']  = $this->M_Logistik->get_faktur_master($kd_bersih);
        $data['kdfaktur']       = $kd;

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/detailfk.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function detail_fk_pnd($kd)
    {
        if (substr($kd, -3) === 'PND') {
            $kd_bersih = substr($kd, 0, -3);
        } else {
            $kd_bersih = $kd;
        }

        $data['page_title']     = 'KARISMA - LOGISTIK';
        $data['detail_fk']      = $this->M_Logistik->detail_pending_fk($kd);
        $data['customer']       = $this->M_Logistik->det_customer($kd);
        $data['master_faktur']  = $this->M_Logistik->get_faktur_master($kd_bersih);
        $data['kdfaktur']       = $kd_bersih;

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/detail_fk_pnd.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function get_barang_pending_detail()
    {
        $idbarang = $this->input->post('id');

        $this->db->select('a.*, b.nm_barang');
        $this->db->from('tb_pnd_do a');
        $this->db->join('tb_master_barang b', 'b.kode_barang = a.kd_barang', 'left');
        $this->db->where('a.id', $idbarang);

        $data = $this->db->get()->row();

        echo json_encode($data);
    }

    public function get_barang()
    {
        $idbarang = $this->input->post('id');

        $this->db->select('a.*, b.nm_barang');
        $this->db->from('tb_pre_do a');
        $this->db->join('tb_master_barang b', 'b.kode_barang = a.kd_barang', 'left');
        $this->db->where('a.id', $idbarang);

        $data = $this->db->get()->row();

        echo json_encode($data);
    }

    public function get_tmpdonorut()
    {
        $idtmp = $this->input->post('id');

        $this->db->select('a.id,a.norut_do');
        $this->db->from('tb_tmp_do a');
        $this->db->where('a.id', $idtmp);

        $data = $this->db->get()->row();

        echo json_encode($data);
    }

    public function update_norut()
    {
        $idbarang  = $this->input->post('id');

        $data = [
            'norut_do'       => $this->input->post('nourut'),
        ];

        $this->db->where('id', $idbarang);
        $this->db->update('tb_tmp_do', $data);

        echo json_encode(['status' => 'success']);
    }

    public function update_barang()
    {

        date_default_timezone_set("Asia/Jakarta");
        $idbarang  = $this->input->post('id');
        $items = $this->db->get_where('tb_pre_do', ['id' => $idbarang])->row();

        $log_data = [
            'kd_faktur'    => $items->kd_faktur,
            'kd_customer'  => $items->kd_customer,
            'kd_barang'    => $items->kd_barang,
            'keterangan'   => "Edited;" . $items->kd_faktur . ";" . $items->kd_barang,
            'edit_by'      => $this->session->userdata('nik'),
            'edit_at'      => date('Y-m-d H:i:s')
        ];

        $this->db->insert('tb_editlog_faktur', $log_data);

        $data = [
            'qty'       => $this->input->post('qty'),
            'satuan'    => $this->input->post('satuan'),
            'no_lot'    => $this->input->post('no_lot'),
            'tgl_exp'   => $this->input->post('tgl_exp')
        ];

        $this->db->where('id', $idbarang);
        $this->db->update('tb_pre_do', $data);
        echo json_encode(['status' => 'success']);
    }

    public function update_barang_pending()
    {

        date_default_timezone_set("Asia/Jakarta");
        $idbarang  = $this->input->post('id');
        $items = $this->db->get_where('tb_pnd_do', ['id' => $idbarang])->row();

        $log_data = [
            'kd_faktur'    => $items->kd_faktur,
            'kd_customer'  => $items->kd_customer,
            'kd_barang'    => $items->kd_barang,
            'keterangan'   => "Edited;" . "fakturpnd;" . $items->kd_faktur . ";" . $items->kd_barang,
            'edit_by'      => $this->session->userdata('nik'),
            'edit_at'      => date('Y-m-d H:i:s')
        ];

        $this->db->insert('tb_editlog_faktur', $log_data);

        $data = [
            'qty'       => $this->input->post('qty'),
            'satuan'    => $this->input->post('satuan'),
            'no_lot'    => $this->input->post('no_lot'),
            'tgl_exp'   => $this->input->post('tgl_exp')
        ];

        $this->db->where('id', $idbarang);
        $this->db->update('tb_pnd_do', $data);
        echo json_encode(['status' => 'success']);
    }

    public function create_pending_do($kdfaktur)
    {
        date_default_timezone_set("Asia/Jakarta");

        $get_pre_do = $this->M_Logistik->get_detail_pnd_do($kdfaktur);
        $getdetail  = $this->M_Logistik->get_do_cust_byfaktur_pnd($kdfaktur);
        $kddo       = $this->M_Logistik->generate_kd_do();

        $now = date("Y-m-d H:i:s");

        if ($get_pre_do) {
            $data_tmp_det_do = [];
            $data_pre_do = [];
            $kdfaktur = null;

            foreach ($get_pre_do as $g) {
                $kdfaktur = $g->kd_faktur;
            }

            if ($getdetail) {
                foreach ($getdetail as $det) {
                    $data_tmp_det_do[] = array(
                        'id_pre_do'     => $det->id_pre_do,
                        'kd_do'         => $det->kd_do,
                        'kd_faktur'     => $det->kd_faktur . "PND",
                        'tgl_transaksi' => $det->tgl_transaksi,
                        'kd_rute'       => $det->kd_rute,
                        'kd_customer'   => $det->kd_customer,
                        'kd_barang'     => $det->kd_barang,
                        'nm_barang'     => $det->nm_barang,
                        'qty'           => $det->qty,
                        'satuan'        => $det->satuan,
                        'no_lot'        => $det->no_lot,
                        'tgl_exp'       => $det->tgl_exp,
                        'barang_sts'    => 1,
                        'create_at'     => $now
                    );
                }

                foreach ($getdetail as $det) {
                    $data_pre_do[] = array(
                        'tgl_inputer'   => $det->tgl_transaksi,
                        'kd_faktur'     => $det->kd_faktur . "PND",
                        'kd_rute'       => $det->kd_rute,
                        'kd_customer'   => $det->kd_customer,
                        'kd_barang'     => $det->kd_barang,
                        'nama_barang'   => $det->nm_barang,
                        'qty'           => $det->qty,
                        'satuan'        => $det->satuan,
                        'no_lot'        => $det->no_lot,
                        'tgl_exp'       => $det->tgl_exp,
                        'nominal_p'     => $det->nominal_p,
                        'jtempo'        => $det->jtempo,
                        'upload_sts'    => '1',
                        'data_sts'      => '4',
                        'barang_sts'    => '4'
                    );
                }

                if (!empty($data_tmp_det_do)) {
                    $this->M_Logistik->insert_tmp_detdo_batch($data_tmp_det_do);
                }

                if (!empty($data_pre_do)) {
                    $this->M_Logistik->insert_pnd_pre_batch($data_pre_do);
                }

                $update_pre_do = array(
                    'barang_sts' => '3'
                );

                $this->M_Logistik->update_sts_pnd_detail($kdfaktur, $update_pre_do);
            }

            $datainsert = array(
                'kd_do'      => $kddo,
                'kd_faktur'  => $kdfaktur . "PND",
                'input_at'   => $now
            );

            $this->M_Logistik->insert_tmp_do($datainsert);
        }
        redirect('detail_fk_pnd/' . $kdfaktur);
    }

    public function pnd_br_detpo($id, $kd, $action)
    {
        switch ($action) {
            case 'pending':
                $updatebr = array(
                    'barang_sts'     => '3 '
                );
                $this->M_Logistik->updatedsts($id, $updatebr);
                redirect('detail_fk/' . $kd);
                break;
            case 'revert':
                $updatebr = array(
                    'barang_sts'     => '1'
                );
                $this->M_Logistik->updatedsts($id, $updatebr);
                redirect('detail_fk/' . $kd);
                break;
        }
    }

    public function admstocktracking()
    {
        $data['page_title'] = 'KARISMA - ICS';
        $result_t1 = $this->M_Logistik->all_barang_match_t1();
        $result_t2 = $this->M_Logistik->all_barang_match_t2();
        $resultexp_t1 = $this->M_Logistik->fefo_match_t1();
        $resultexp_t2 = $this->M_Logistik->fefo_match_t2();

        $res_t1 = $result_t1[0];
        $res_t2 = $result_t2[0];

        $resexp_t1 = $resultexp_t1[0];
        $resexp_t2 = $resultexp_t2[0];

        $data['stat_t1'] = [
            'total_barang'   => $res_t1->total_barang,
            'total_match'    => $res_t1->total_match,
            'total_notmatch' => $res_t1->total_notmatch,
            'persen_match'   => $res_t1->total_barang > 0 ? round(($res_t1->total_match / $res_t1->total_barang) * 100, 2) : 0,
            'persen_notmatch' => $res_t1->total_barang > 0 ? round(($res_t1->total_notmatch / $res_t1->total_barang) * 100, 2) : 0
        ];

        $data['statexp_t1'] = [
            'total_barang'   => $resexp_t1->total_barang,
            'total_match'    => $resexp_t1->total_match,
            'total_notmatch' => $resexp_t1->total_notmatch,
            'persen_match'   => $resexp_t1->total_barang > 0 ? round(($resexp_t1->total_match / $resexp_t1->total_barang) * 100, 2) : 0,
            'persen_notmatch' => $resexp_t1->total_barang > 0 ? round(($resexp_t1->total_notmatch / $resexp_t1->total_barang) * 100, 2) : 0
        ];

        $data['stat_t2'] = [
            'total_barang'   => $res_t2->total_barang,
            'total_match'    => $res_t2->total_match,
            'total_notmatch' => $res_t2->total_notmatch,
            'persen_match'   => $res_t2->total_barang > 0 ? round(($res_t2->total_match / $res_t2->total_barang) * 100, 2) : 0,
            'persen_notmatch' => $res_t2->total_barang > 0 ? round(($res_t2->total_notmatch / $res_t2->total_barang) * 100, 2) : 0
        ];

        $data['statexp_t2'] = [
            'total_barang'   => $resexp_t2->total_barang,
            'total_match'    => $resexp_t2->total_match,
            'total_notmatch' => $resexp_t2->total_notmatch,
            'persen_match'   => $resexp_t2->total_barang > 0 ? round(($resexp_t2->total_match / $resexp_t2->total_barang) * 100, 2) : 0,
            'persen_notmatch' => $resexp_t2->total_barang > 0 ? round(($resexp_t2->total_notmatch / $resexp_t2->total_barang) * 100, 2) : 0
        ];

        $data['all_t1'] = $result_t1;
        $data['all_t2'] = $result_t2;

        $data['allexp_t1'] = $resultexp_t1;
        $data['allexp_t2'] = $resultexp_t2;

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/ics/adminstockopname.php', $data);
        $this->load->view('partial/main/footer.php');
        $this->load->view('content/logistik/ics/ajaxics.php', $data);
    }

    public function detail_tracking_input($kdbarang, $action)
    {
        $tim1   = '1';
        $tim2   = '2';

        switch ($action) {
            case 'allbarang':
                $data['page_title']     = 'Opname Detail Inputer';
                $data['list1']          = $this->M_Logistik->list_inputer_by_expdate($kdbarang, $tim1);
                $data['list2']          = $this->M_Logistik->list_inputer_by_expdate($kdbarang, $tim2);
                $data['detailqtyt1']    = $this->M_Logistik->detail_opname_barang($kdbarang, $tim1);
                $data['detailqtyt2']    = $this->M_Logistik->detail_opname_barang($kdbarang, $tim2);
                $data['nmbarang']       = $this->M_Logistik->get_nmbarang($kdbarang);
                $data['opnametodo']     = $this->M_Logistik->getallopnametodo($kdbarang);
                $data['result_1']       = $this->M_Logistik->rekapopnamebarang($kdbarang, $tim1);
                $data['result_2']       = $this->M_Logistik->rekapopnamebarang($kdbarang, $tim2);
                $data['countreq1']      = $this->M_Logistik->countrequseropname($kdbarang, $tim1);
                $data['countreq2']      = $this->M_Logistik->countrequseropname($kdbarang, $tim2);
                $data['kdbarang']       = $kdbarang;

                $this->load->view('partial/main/header.php', $data);
                $this->load->view('content/logistik/ics/detail_tracking.php', $data);
                $this->load->view('partial/main/footer.php');
                $this->load->view('content/logistik/ics/ajaxics.php', $data);
                break;
        }
    }

    public function final_result_opname()
    {
        $data['page_title']         = 'KARISMA - ICS';

        $result_t1 = $this->M_Logistik->final_opname_allbarang_statis();
        $resultexp_t1 = $this->M_Logistik->final_opname_expdate_statis();

        $res_t1 = $result_t1[0];
        $resexp_t1 = $resultexp_t1[0];

        $data['stat_t1'] = [
            'total_barang'   => $res_t1->total_barang,
            'total_match'    => $res_t1->total_match,
            'total_notmatch' => $res_t1->total_notmatch,
            'persen_match'   => $res_t1->total_barang > 0 ? round(($res_t1->total_match / $res_t1->total_barang) * 100, 2) : 0,
            'persen_notmatch' => $res_t1->total_barang > 0 ? round(($res_t1->total_notmatch / $res_t1->total_barang) * 100, 2) : 0
        ];

        $data['statexp_t1'] = [
            'total_barang'   => $resexp_t1->total_barang,
            'total_match'    => $resexp_t1->total_match,
            'total_notmatch' => $resexp_t1->total_notmatch,
            'persen_match'   => $resexp_t1->total_barang > 0 ? round(($resexp_t1->total_match / $resexp_t1->total_barang) * 100, 2) : 0,
            'persen_notmatch' => $resexp_t1->total_barang > 0 ? round(($resexp_t1->total_notmatch / $resexp_t1->total_barang) * 100, 2) : 0
        ];

        $data['all_t1'] = $result_t1;
        $data['allexp_t1'] = $resultexp_t1;

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/ics/final_result.php', $data);
        $this->load->view('partial/main/footer.php');
        $this->load->view('content/logistik/ics/ajaxics.php', $data);
    }

    public function data_final_input_opname()
    {
        $data['page_title']         = 'KARISMA - ICS';
        $data['listallbarang']      = $this->M_Logistik->list_final_data();
        $data['fefo_final']         = $this->M_Logistik->list_final_datafefo();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/ics/final_data.php', $data);
        $this->load->view('partial/main/footer.php');
        $this->load->view('content/logistik/ics/ajaxics.php', $data);
    }

    public function compare_opname()
    {
        $data['page_title']         = 'KARISMA - ICS';
        $data['allbarang']          = $this->M_Logistik->admin_compareuser_all();
        $data['expired_date']       = $this->M_Logistik->admin_compareuser_exp();
        $data['wilayah']            = $this->M_Logistik->get_wilayah();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/ics/compare_opname.php', $data);
        $this->load->view('partial/main/footer.php');
        $this->load->view('content/logistik/ics/ajaxics.php', $data);
    }

    public function compare_wilayah($id)
    {
        $data['page_title']         = 'KARISMA - ICS';
        $data['list']               = $this->M_Logistik->list_opname_user_wilayah($id);

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/ics/compare_wilayah.php', $data);
        $this->load->view('partial/main/footer.php');
        $this->load->view('content/logistik/ics/ajaxics.php', $data);
    }

    public function opname_datapending()
    {
        $data['page_title']         = 'KARISMA - ICS';
        $data['pending']            = $this->M_Logistik->opname_pending();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/ics/brpending_opname.php', $data);
        $this->load->view('partial/main/footer.php');
        $this->load->view('content/logistik/ics/ajaxics.php', $data);
    }

    public function cek_req_user_opname($kdbarang, $tim)
    {
        $data['page_title']     = 'KARISMA - OPNNAME';
        $data['request']        = $this->M_Logistik->getreqbr_opname($kdbarang, $tim);

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/ics/request_user_opname.php', $data);
        $this->load->view('partial/main/footer.php');
        $this->load->view('content/logistik/ics/ajaxics.php', $data);
    }

    public function stockopname()
    {
        $data['page_title'] = 'KARISMA - ICS';
        $data['data_ics'] = $this->M_Logistik->getAllICS();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/ics/icsopname.php', $data);
        $this->load->view('partial/main/footeropname.php');
    }

    public function searchbarang()
    {
        $search = $this->input->get('search');
        $result = $this->db->like('nama_barang', $search)
            ->group_by('nama_barang')
            ->get('tb_ics')->result();

        $data = [];
        foreach ($result as $row) {
            $data[] = ['id' => $row->nama_barang, 'text' => $row->nama_barang];
        }
        echo json_encode($data);
    }

    public function search_get_exp_date()
    {
        $nama_barang = $this->input->post('nama_barang');

        $exp_dates = $this->db->select('exp_date')
            ->where('nama_barang', $nama_barang)
            ->group_by('exp_date')
            ->order_by('exp_date', 'ASC')
            ->get('tb_ics')
            ->result();

        $dimensi = $this->db->select('p, l, t')
            ->where('nm_barang', $nama_barang)
            ->get('tb_mbarang')
            ->row();

        $data_dimensi = [
            'p' => $dimensi ? $dimensi->p : null,
            'l' => $dimensi ? $dimensi->l : null,
            't' => $dimensi ? $dimensi->t : null,
        ];

        $result = [
            'exp_dates' => $exp_dates,
            'dimensi' => $data_dimensi
        ];

        echo json_encode($result);
    }

    public function save_opname()
    {
        $nmbarang   = $this->input->post('nama_barang');
        $box        = $this->input->post('qty_box');
        $pcs        = $this->input->post('qty_pcs');

        $dimensi    = $this->M_Logistik->getDimensi($nmbarang);
        $total_qty  = hitung_qty($box, $pcs, $dimensi);

        $opname = [
            'nama_barang'   => $nmbarang,
            'exp_date'      => $this->input->post('exp_date'),
            'qty'           => $total_qty,
            'qty_box'       => $box,
            'qty_pcs'       => $pcs,
            'inputer'       => $this->session->userdata('nama'),
            'tim'           => $this->session->userdata('tim'),
            'wilayah'       => $this->session->userdata('wilayah'),
            'input_at'      => date('d/m/Y')
        ];

        $log = [
            'nama_user'     => $this->session->userdata('nama'),
            'nama_barang'   => $nmbarang,
            'qty'           => $total_qty,
            'qty_box'       => $box,
            'qty_pcs'       => $pcs,
            'no_lot'        => '-',
            'exp_date'      => $this->input->post('exp_date'),
            'inputer'       => $this->session->userdata('nik'),
            'tgl_input'     => date('Y-m-d'),
            'keterangan'    => 'Stock Opname'
        ];

        $this->db->insert('tb_ics_opname', $opname);
        $this->db->insert('tb_log_ics', $log);
        echo 'ok';
    }

    public function save_edit_opname()
    {
        $id         = $this->input->post('id');
        $kdbarang   = $this->input->post('kd_barang');
        $pcs        = $this->input->post('qty_pcs');
        $box        = $this->input->post('qty_box');
        $dimensi    = $this->input->post('dimensi');
        $total_qty  = hitung_qty($box, $pcs, $dimensi);

        $data = array(
            'qty'      => $total_qty,
            'qty_box'  => $box,
            'qty_pcs'  => $pcs
        );

        $log = [
            'nama_user'     => $this->session->userdata('nama'),
            'nama_barang'   => $this->input->post('nama_barang'),
            'qty'           => $total_qty,
            'qty_box'       => $box,
            'qty_pcs'       => $pcs,
            'no_lot'        => '-',
            'exp_date'      => $this->input->post('exp_date'),
            'inputer'       => $this->session->userdata('nik'),
            'tgl_input'     => date('Y-m-d'),
            'keterangan'    => 'Edited Opname By Admin'
        ];

        $this->db->where('id', $id);
        $this->db->update('tb_ics_opname', $data);
        $this->db->insert('tb_log_ics', $log);

        $this->session->set_flashdata('success', 'Data opname berhasil diperbarui.');
        redirect('detailtrack/' . $kdbarang . '/allbarang');
    }

    public function request_opname()
    {
        $nmbarang   = $this->input->post('nama_barang');
        $box        = $this->input->post('qty_box_manual');
        $pcs        = $this->input->post('qty_pcs_manual');

        $dimensi    = $this->M_Logistik->getDimensi($nmbarang);
        $total_qty  = hitung_qty($box, $pcs, $dimensi);

        $opname = [
            'nama_barang'   => $nmbarang,
            'exp_date'      => $this->input->post('exp_date_manual'),
            'qty'           => $total_qty,
            'qty_box'       => $box,
            'qty_pcs'       => $pcs,
            'inputer'       => $this->session->userdata('nama'),
            'tim'           => $this->session->userdata('tim'),
            'wilayah'       => $this->session->userdata('wilayah'),
            'status'        => '1',
            'acc_with'      => '-',
            'input_at'      => date('d/m/Y')
        ];

        $log = [
            'nama_user'     => $this->session->userdata('nama'),
            'nama_barang'   => $nmbarang,
            'qty'           => $total_qty,
            'qty_box'       => $box,
            'qty_pcs'       => $pcs,
            'no_lot'        => '-',
            'exp_date'      => $this->input->post('exp_date_manual'),
            'inputer'       => $this->session->userdata('nik'),
            'tgl_input'     => date('Y-m-d'),
            'keterangan'    => 'expired-date tidak-ada'
        ];

        $this->db->insert('tb_req_opname', $opname);
        $this->db->insert('tb_log_ics', $log);
        echo 'ok';
    }

    public function request_opname_admin()
    {
        $data['page_title']     = 'KARISMA - ICS';
        $data['request']        = $this->M_Logistik->opname_req_user();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/ics/requestopname.php', $data);
        $this->load->view('partial/main/footer.php');
        $this->load->view('content/logistik/ics/ajaxics.php', $data);
    }

    public function req_opname_acc($id)
    {
        $req = $this->M_Logistik->get_requestbr($id);

        if ($req) {
            $datareq = array(
                'nama_barang' => $req->nama_barang,
                'exp_date'    => $req->exp_date,
                'qty'         => $req->qty,
                'qty_box'     => $req->qty_box,
                'qty_pcs'     => $req->qty_pcs,
                'inputer'     => $req->inputer,
                'tim'         => $req->tim,
                'wilayah'     => $req->wilayah,
                'input_at'    => date('d/m/Y')
            );

            $log = array(
                'nama_user'   => $req->inputer,
                'nama_barang' => $req->nama_barang,
                'qty'         => $req->qty,
                'qty_box'     => $req->qty_box,
                'qty_pcs'     => $req->qty_pcs,
                'no_lot'      => '-',
                'exp_date'    => $req->exp_date,
                'keterangan'  => 'Input Request Expired Tidak Ada',
                'inputer'     => $this->session->userdata('nik'),
                'tgl_input'   => date('d/m/Y')
            );

            $this->db->insert('tb_ics_opname', $datareq);
            $this->db->insert('tb_log_ics', $log);
            $this->db->where('id', $id)->update('tb_req_opname', [
                'status'   => 2,
                'acc_with' => $this->session->userdata('nik')
            ]);
        }
        redirect('request_opname_admin');
    }


    public function forminput($nama_barang, $exp_date)
    {
        $data['barang'] = $this->M_Logistik->getBarangByNama($nama_barang);
        $data['exp_date'] = $exp_date;
        $this->load->view('content/logistik/ics/modalopname.php', $data);
    }

    public function stkopname_tracking()
    {
        $user                   = $this->session->userdata('nama');
        $data['page_title']     = 'KARISMA - ICS';
        $data['trkopname']      = $this->M_Logistik->trackingopname($user);
        $data['resultcompare']  = $this->M_Logistik->compareinputer($user);

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/ics/stocktracking.php', $data);
        $this->load->view('partial/main/footer.php');
        $this->load->view('content/logistik/ics/ajaxics.php', $data);
    }

    public function admtrackingtim($tim)

    {
        $data['page_title']             = 'KARISMA - ICS';

        $data['trkopname']              = $this->M_Logistik->adm_trackingopname($tim);
        $data['resultcomparebyexp']     = $this->M_Logistik->compareinputerexp($tim);
        $data['resultcompare']          = $this->M_Logistik->compareinputer($tim);

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/ics/admstocktracking_tim.php', $data);
        $this->load->view('partial/main/footer.php');
        $this->load->view('content/logistik/ics/ajaxics.php', $data);
    }

    public function detailbarang($kdbarang)
    {
        $data['page_title'] = 'KARISMA - ICS';
        $data['detailbr']   = $this->M_Logistik->detailbrics($kdbarang)->result();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/ics/deatilics.php', $data);
        $this->load->view('partial/main/footer.php');
        $this->load->view('content/logistik/ics/ajaxics.php', $data);
    }

    public function usropname_input()
    {
        $user = $this->session->userdata('nama');

        $data['page_title']     = 'KARISMA - ICS';
        $data['inputopname']    = $this->M_Logistik->getinputopname($user);

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/ics/histori_input.php', $data);
        $this->load->view('partial/main/footer.php');
        $this->load->view('content/logistik/ics/ajaxics.php', $data);
    }

    public function delete_opname($id)
    {
        $getdataopname = $this->M_Logistik->getdataopname($id);

        if (!$getdataopname) {
            redirect('usropname_input');
            return;
        }

        $log = [
            'nama_user'   => $getdataopname->inputer,
            'nama_barang' => $getdataopname->nama_barang,
            'qty'         => $getdataopname->qty,
            'qty_box'     => $getdataopname->qty_box,
            'qty_pcs'     => $getdataopname->qty_pcs,
            'no_lot'      => '-',
            'exp_date'    => $getdataopname->exp_date,
            'keterangan'  => 'Delete User Opname',
            'inputer'     => $this->session->userdata('nik'),
            'tgl_input'   => date('d/m/Y')
        ];

        $this->db->insert('tb_log_ics', $log);
        $this->M_Logistik->deleteopnameinputuser($id);
        redirect('usropname_input');
    }

    public function preview_csv()
    {
        $data['page_title']     = 'KARISMA - ICS';

        if (!isset($_FILES['file_csv']['name']) || $_FILES['file_csv']['size'] <= 0) {
            $this->session->set_flashdata('error', 'Pilih file CSV terlebih dahulu.');
            redirect('pre_do');
        }

        $file = fopen($_FILES['file_csv']['tmp_name'], 'r');
        $header = fgetcsv($file);

        $data_baru = [];
        $data_duplikat = [];

        while (($row = fgetcsv($file, 1000, ",")) !== FALSE) {
            $kdupdate       = $this->M_Logistik->generate_kd_do();
            $tgl_inputer    = trim($row[0]);
            $kd_faktur      = trim($row[1]);
            $kd_rute        = trim($row[2]);
            $salesman       = trim($row[3]);
            $kd_customer    = trim($row[4]);
            $kd_barang      = trim($row[5]);
            $nama_barang    = trim($row[6]);
            $qty            = trim($row[7]);
            $satuan         = trim($row[8]);
            $no_lot         = trim($row[9]);
            $tgl_exp        = trim($row[10]);
            $nominal_p      = trim($row[11]);
            $jtempo         = trim($row[12]);

            $row_data = [
                'kdupdate'          => $kdupdate,
                'tgl_inputer'       => $tgl_inputer,
                'kd_faktur'         => $kd_faktur,
                'kd_rute'           => $kd_rute,
                'salesman'          => $salesman,
                'kd_customer'       => $kd_customer,
                'kd_barang'         => $kd_barang,
                'nama_barang'       => $nama_barang,
                'qty'               => $qty,
                'satuan'            => $satuan,
                'no_lot'            => $no_lot,
                'tgl_exp'           => $tgl_exp,
                'nominal_p'         => $nominal_p,
                'jtempo'            => $jtempo,
                'upload_sts'        => '1',
                'data_sts'          => '1',
                'barang_sts'        => '1'
            ];

            if ($this->M_Logistik->is_exist($kd_faktur)) {
                $data_duplikat[] = $row_data;
            } else {
                $data_baru[] = $row_data;
            }
        }

        fclose($file);

        $data['data_baru'] = $data_baru;
        $data['data_duplikat'] = $data_duplikat;

        if (!empty($data_baru)) {
            foreach ($data_baru as $row) {
                $this->M_Logistik->insert_data($row);
            }
            $this->session->unset_userdata('data_baru_csv');
            $this->session->set_flashdata('success', count($data_baru) . " data berhasil diinsert.");
        } else {
            $this->session->set_flashdata('error', 'Tidak ada data untuk diinsert.');
        }
        redirect('logistik');
    }

    public function insert_csv()
    {
        $data_baru = $this->session->userdata('data_baru_csv');

        if (!empty($data_baru)) {
            foreach ($data_baru as $row) {
                $this->M_Logistik->insert_data($row);
            }
            $this->session->unset_userdata('data_baru_csv');
            $this->session->set_flashdata('success', count($data_baru) . " data berhasil diinsert.");
        } else {
            $this->session->set_flashdata('error', 'Tidak ada data untuk diinsert.');
        }
        redirect('logistik');
    }

    public function custupdate()
    {
        $file_mimes = array('text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel');

        if (isset($_FILES['fileCSV']['name']) && in_array($_FILES['fileCSV']['type'], $file_mimes)) {
            $csvFile = fopen($_FILES['fileCSV']['tmp_name'], 'r');
            $header = fgetcsv($csvFile);
            $this->db->truncate('tb_customer');
            $count = 0;

            while (($row = fgetcsv($csvFile)) !== FALSE) {
                $data = array(
                    "kd_customer"         => $row[0],
                    "nama_customer"       => $row[1],
                    "nama_kios"           => $row[2],
                    "alamat_kios"         => $row[4],
                    "telp1"               => $row[9],
                    "telp2"               => $row[10],
                    "regional"            => $row[8],
                    "jam_buka_tutup"      => "-",
                    "karakteristik_kios"  => "-",
                );

                $this->db->insert("tb_customer", $data);
                $count++;
            }
            fclose($csvFile);
            $this->session->set_flashdata('msg', "Import berhasil! Jumlah data: " . $count);
            redirect('logistik');
        } else {
            $this->session->set_flashdata('msg', "Format file tidak valid. Harap upload file CSV!");
            redirect('logistik');
        }
    }

    public function faktur_on_site()
    {
        $data['page_title']     = 'KARISMA - LOGISTIK';
        $data['list_faktur']    = $this->M_Logistik->get_data_penjualan_zahir();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/fakturonsite.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function stock_control()
    {
        $data['page_title']     = 'KARISMA - LOGISTIK';

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/stock/stock_control.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function tonase_report()
    {
        $data['page_title']     = 'KARISMA - LOGISTIK';

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/tonase_report.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function faktur_bintang()
    {
        $data['page_title']           = 'KARISMA - LOGISTIK';
        $data['fakturbintang']        = $this->M_Logistik->get_faktur_bintang();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/logistik/faktur_bintang.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function get_fktur_bintang()
    {
        $id = $this->input->post('id');

        if (!$id) {
            echo json_encode([
                'status' => 'error',
                'message' => 'ID tidak valid'
            ]);
            return;
        }

        $data = $this->M_Logistik->get_cust_bintang($id);

        if ($data) {
            echo json_encode([
                'status' => 'ok',
                'data' => $data
            ]);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Data tidak ditemukan'
            ]);
        }
    }

    public function get_customer_bintang()
    {
        $search     = $this->input->get('search');
        $data       = $this->M_Logistik->get_customer_bintang($search);

        $result = [];
        foreach ($data as $d) {
            $result[] = [
                'id' => $d->kd_customer,
                'text' => $d->nama_customer
            ];
        }

        echo json_encode($result);
    }

    public function update_customer_faktur()
    {
        $kd_faktur = $this->input->post('kdfaktur');
        $new_kd_customer = $this->input->post('new_kd_customer');

        if (!$kd_faktur || !$new_kd_customer) {
            echo json_encode([
                'status' => 'error',
                'message' => 'Data tidak lengkap'
            ]);
            return;
        }

        $update = $this->M_Logistik->update_customer_by_faktur(
            $kd_faktur,
            $new_kd_customer
        );

        if ($update) {
            $cust = $this->M_Logistik->get_customer_by_kd($new_kd_customer);
            echo json_encode([
                'status' => 'ok',
                'nama_customer' => $cust->nama_customer
            ]);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Gagal update faktur'
            ]);
        }
    }
}
