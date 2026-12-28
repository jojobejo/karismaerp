<?php
defined('BASEPATH') or exit('No direct script access allowed');

class C_PiutangSaldoAwal extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->database();
        $this->load->library(['session']);
        $this->load->helper(['url', 'form']);
        if (!$this->session->userdata('logged_in')) redirect('Auth');
        $this->load->model('M_PiutangSaldoAwal');
    }

    public function index()
    {
        $data = [
            'page_title' => 'KARISMA - Saldo Awal Piutang',
            'piutang' => $this->M_PiutangSaldoAwal->list_opening_balances(),
            'preview' => $this->session->flashdata('piutang_preview'),
            'pesan' => $this->session->flashdata('piutang_pesan'),
        ];
        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/keuangan/piutang_saldo_awal.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function template()
    {
        $this->output->set_content_type('text/csv; charset=utf-8');
        $this->output->set_header('Content-Disposition: attachment; filename="template_saldo_awal_piutang.csv"');
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, ['no_faktur', 'kd_customer', 'tanggal_faktur', 'tanggal_jatuh_tempo', 'nilai_faktur', 'pembayaran_cutoff', 'kredit_cutoff', 'saldo_awal', 'keterangan']);
        fputcsv($stream, ['ZH-INV-001', 'CUST001', '2026-12-10', '2027-01-09', '1500000', '500000', '0', '1000000', 'Contoh: hapus baris ini sebelum impor']);
        rewind($stream);
        $this->output->set_output(stream_get_contents($stream));
        fclose($stream);
    }

    public function preview()
    {
        if ($this->input->method(true) !== 'POST' || empty($_FILES['file_piutang']['tmp_name']) || (int)($_FILES['file_piutang']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $this->session->set_flashdata('piutang_pesan', ['status' => false, 'message' => 'Pilih file CSV terlebih dahulu.']);
            redirect('keuangan/piutang-saldo-awal');
            return;
        }
        $extension = strtolower(pathinfo((string)$_FILES['file_piutang']['name'], PATHINFO_EXTENSION));
        if ($extension !== 'csv' || (int)$_FILES['file_piutang']['size'] > 10 * 1024 * 1024) {
            $this->session->set_flashdata('piutang_pesan', ['status' => false, 'message' => 'File harus berupa CSV dengan ukuran maksimal 10 MB.']);
            redirect('keuangan/piutang-saldo-awal');
            return;
        }
        $cutoff = trim((string)$this->input->post('tanggal_cutoff', true));
        $rows = $this->read_csv($_FILES['file_piutang']['tmp_name']);
        if (!$rows) {
            $this->session->set_flashdata('piutang_pesan', ['status' => false, 'message' => 'File kosong atau header CSV tidak sesuai template.']);
            redirect('keuangan/piutang-saldo-awal');
            return;
        }
        $validated = $this->M_PiutangSaldoAwal->validate_rows($rows, $cutoff);
        $this->session->set_userdata('piutang_saldo_awal_draft', ['rows' => $rows, 'cutoff' => $cutoff]);
        $this->session->set_flashdata('piutang_preview', $validated);
        redirect('keuangan/piutang-saldo-awal');
    }

    public function import()
    {
        $draft = $this->session->userdata('piutang_saldo_awal_draft');
        if (!$draft || $this->input->method(true) !== 'POST') {
            $this->session->set_flashdata('piutang_pesan', ['status' => false, 'message' => 'Preview impor sudah tidak tersedia. Unggah file kembali.']);
            redirect('keuangan/piutang-saldo-awal');
            return;
        }
        $result = $this->M_PiutangSaldoAwal->import_rows($draft['rows'], $draft['cutoff'], (string)$this->session->userdata('username'));
        $this->session->unset_userdata('piutang_saldo_awal_draft');
        $this->session->set_flashdata('piutang_pesan', $result);
        redirect('keuangan/piutang-saldo-awal');
    }

    public function bayar($id)
    {
        if ($this->input->method(true) !== 'POST') show_error('Metode request tidak diizinkan.', 405);
        $result = $this->M_PiutangSaldoAwal->post_payment((int)$id, [
            'tanggal_pembayaran' => $this->input->post('tanggal_pembayaran', true),
            'jumlah_pembayaran' => $this->input->post('jumlah_pembayaran', true),
            'jumlah_diskon' => $this->input->post('jumlah_diskon', true),
            'metode_pembayaran' => $this->input->post('metode_pembayaran', true),
            'keterangan' => $this->input->post('keterangan', true),
        ], (string)$this->session->userdata('username'));
        $this->session->set_flashdata('piutang_pesan', $result);
        redirect('keuangan/piutang-saldo-awal');
    }

    private function read_csv($path)
    {
        $handle = fopen($path, 'r');
        if (!$handle) return [];
        $firstLine = fgets($handle);
        if ($firstLine === false) { fclose($handle); return []; }
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        rewind($handle);
        $headers = fgetcsv($handle, 0, $delimiter);
        if (!$headers) { fclose($handle); return []; }
        $headers = array_map(function ($header) { return strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string)$header))); }, $headers);
        $required = ['no_faktur', 'kd_customer', 'tanggal_faktur', 'tanggal_jatuh_tempo', 'nilai_faktur', 'pembayaran_cutoff', 'kredit_cutoff', 'saldo_awal'];
        if (array_diff($required, $headers)) { fclose($handle); return []; }
        $rows = [];
        while (($values = fgetcsv($handle, 0, $delimiter)) !== false) {
            if (count($values) === 1 && trim((string)$values[0]) === '') continue;
            $row = [];
            foreach ($headers as $index => $header) $row[$header] = $values[$index] ?? '';
            $rows[] = $row;
        }
        fclose($handle);
        return $rows;
    }
}
