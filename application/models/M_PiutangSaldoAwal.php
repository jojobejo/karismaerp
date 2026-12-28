<?php
defined('BASEPATH') or exit('No direct script access allowed');

class M_PiutangSaldoAwal extends CI_Model
{
    private $table = 'tbkeu_piutang_saldo_awal';
    private $payment_table = 'tbkeu_piutang_saldo_awal_pembayaran';

    public function __construct()
    {
        parent::__construct();
        $this->ensure_tables();
    }

    public function ensure_tables()
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS `tbkeu_piutang_saldo_awal` (
            `id_piutang_awal` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `no_faktur` VARCHAR(60) NOT NULL,
            `kd_customer` VARCHAR(50) NOT NULL,
            `tanggal_faktur` DATE NOT NULL,
            `tanggal_jatuh_tempo` DATE NOT NULL,
            `nilai_faktur` DECIMAL(16,2) NOT NULL DEFAULT 0,
            `pembayaran_cutoff` DECIMAL(16,2) NOT NULL DEFAULT 0,
            `kredit_cutoff` DECIMAL(16,2) NOT NULL DEFAULT 0,
            `saldo_awal` DECIMAL(16,2) NOT NULL DEFAULT 0,
            `tanggal_cutoff` DATE NOT NULL,
            `keterangan` VARCHAR(255) NULL,
            `created_by` VARCHAR(100) NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id_piutang_awal`),
            UNIQUE KEY `uq_piutang_awal_faktur` (`no_faktur`),
            KEY `idx_piutang_awal_customer_tempo` (`kd_customer`, `tanggal_jatuh_tempo`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $this->db->query("CREATE TABLE IF NOT EXISTS `tbkeu_piutang_saldo_awal_pembayaran` (
            `id_pembayaran_awal` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_piutang_awal` BIGINT UNSIGNED NOT NULL,
            `tanggal_pembayaran` DATE NOT NULL,
            `jumlah_pembayaran` DECIMAL(16,2) NOT NULL DEFAULT 0,
            `jumlah_diskon` DECIMAL(16,2) NOT NULL DEFAULT 0,
            `metode_pembayaran` VARCHAR(100) NOT NULL,
            `keterangan` VARCHAR(255) NULL,
            `status` VARCHAR(20) NOT NULL DEFAULT 'POSTED',
            `id_jurnal` BIGINT UNSIGNED NULL,
            `created_by` VARCHAR(100) NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id_pembayaran_awal`),
            KEY `idx_piutang_awal_bayar` (`id_piutang_awal`, `status`, `tanggal_pembayaran`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    }

    public function list_opening_balances()
    {
        $sql = "SELECT a.*, c.nama_customer,
                    a.saldo_awal - COALESCE(p.total_lunas, 0) AS sisa_piutang
                FROM {$this->table} a
                LEFT JOIN tb_customer c ON c.kd_customer COLLATE utf8mb4_general_ci = a.kd_customer COLLATE utf8mb4_general_ci
                LEFT JOIN (
                    SELECT id_piutang_awal, SUM(jumlah_pembayaran + jumlah_diskon) AS total_lunas
                    FROM {$this->payment_table} WHERE status = 'POSTED' GROUP BY id_piutang_awal
                ) p ON p.id_piutang_awal = a.id_piutang_awal
                ORDER BY a.tanggal_jatuh_tempo, a.no_faktur";
        return $this->db->query($sql)->result_array();
    }

    public function validate_rows(array $rows, $cutoff)
    {
        $result = [];
        $seen = [];
        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $invoice = trim((string)($row['no_faktur'] ?? ''));
            $customer = trim((string)($row['kd_customer'] ?? ''));
            $invoiceDate = trim((string)($row['tanggal_faktur'] ?? ''));
            $dueDate = trim((string)($row['tanggal_jatuh_tempo'] ?? ''));
            $invoiceAmount = $this->money($row['nilai_faktur'] ?? null);
            $paid = $this->money($row['pembayaran_cutoff'] ?? 0);
            $credit = $this->money($row['kredit_cutoff'] ?? 0);
            $opening = $this->money($row['saldo_awal'] ?? null);
            $errors = [];

            if ($invoice === '') $errors[] = 'no_faktur wajib diisi';
            if (strlen($invoice) > 60) $errors[] = 'no_faktur maksimal 60 karakter';
            if ($customer === '') $errors[] = 'kd_customer wajib diisi';
            if (strlen($customer) > 50) $errors[] = 'kd_customer maksimal 50 karakter';
            if (!$this->valid_date($invoiceDate)) $errors[] = 'tanggal_faktur tidak valid (YYYY-MM-DD)';
            if (!$this->valid_date($dueDate)) $errors[] = 'tanggal_jatuh_tempo tidak valid (YYYY-MM-DD)';
            if (!$this->valid_date($cutoff)) $errors[] = 'tanggal_cutoff tidak valid (YYYY-MM-DD)';
            if ($invoiceAmount <= 0) $errors[] = 'nilai_faktur harus lebih dari 0';
            if ($paid < 0 || $credit < 0 || $opening <= 0) $errors[] = 'nilai pembayaran/kredit/saldo tidak valid';
            if (abs(($invoiceAmount - $paid - $credit) - $opening) > 0.01) $errors[] = 'saldo_awal harus sama dengan nilai_faktur - pembayaran_cutoff - kredit_cutoff';
            if ($dueDate < $invoiceDate) $errors[] = 'jatuh tempo tidak boleh sebelum tanggal faktur';
            if ($this->valid_date($invoiceDate) && $this->valid_date($cutoff) && $invoiceDate > $cutoff) $errors[] = 'tanggal_faktur tidak boleh sesudah tanggal_cutoff';
            if ($invoice !== '' && isset($seen[strtolower($invoice)])) $errors[] = 'no_faktur duplikat dalam file';
            if ($invoice !== '') $seen[strtolower($invoice)] = true;

            if ($customer !== '' && !$this->db->get_where('tb_customer', ['kd_customer' => $customer])->row()) {
                $errors[] = 'kd_customer tidak ditemukan di master customer KARISMA';
            }
            if ($invoice !== '' && $this->db->get_where($this->table, ['no_faktur' => $invoice])->row()) {
                $errors[] = 'no_faktur sudah pernah diimpor';
            }

            $result[] = [
                'baris' => $line,
                'no_faktur' => $invoice,
                'kd_customer' => $customer,
                'tanggal_faktur' => $invoiceDate,
                'tanggal_jatuh_tempo' => $dueDate,
                'nilai_faktur' => $invoiceAmount,
                'pembayaran_cutoff' => $paid,
                'kredit_cutoff' => $credit,
                'saldo_awal' => $opening,
                'tanggal_cutoff' => $cutoff,
                'keterangan' => trim((string)($row['keterangan'] ?? '')),
                'errors' => $errors,
            ];
        }
        return $result;
    }

    public function import_rows(array $rows, $cutoff, $username)
    {
        $validated = $this->validate_rows($rows, $cutoff);
        foreach ($validated as $row) {
            if (!empty($row['errors'])) return ['status' => false, 'message' => 'Validasi gagal pada baris ' . $row['baris'] . ': ' . implode('; ', $row['errors'])];
        }
        if (!$validated) return ['status' => false, 'message' => 'Tidak ada baris piutang untuk diimpor.'];

        $this->db->trans_begin();
        foreach ($validated as $row) {
            unset($row['baris'], $row['errors']);
            $row['created_by'] = $username;
            if (!$this->db->insert($this->table, $row)) {
                $this->db->trans_rollback();
                return ['status' => false, 'message' => 'Gagal menyimpan faktur ' . $row['no_faktur'] . '. Tidak ada data yang diimpor.'];
            }
        }
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['status' => false, 'message' => 'Transaksi impor gagal dan dibatalkan.'];
        }
        $this->db->trans_commit();
        return ['status' => true, 'message' => count($validated) . ' faktur saldo awal berhasil diimpor.'];
    }

    public function post_payment($id, array $data, $username)
    {
        $this->db->trans_begin();
        $invoice = $this->db->query("SELECT a.*, c.nama_customer,
                a.saldo_awal - COALESCE((SELECT SUM(p.jumlah_pembayaran + p.jumlah_diskon) FROM {$this->payment_table} p WHERE p.id_piutang_awal = a.id_piutang_awal AND p.status = 'POSTED'), 0) AS sisa_piutang
            FROM {$this->table} a LEFT JOIN tb_customer c ON c.kd_customer COLLATE utf8mb4_general_ci = a.kd_customer COLLATE utf8mb4_general_ci
            WHERE a.id_piutang_awal = ? FOR UPDATE", [(int)$id])->row_array();
        $amount = round((float)($data['jumlah_pembayaran'] ?? 0), 2);
        $discount = round((float)($data['jumlah_diskon'] ?? 0), 2);
        $method = trim((string)($data['metode_pembayaran'] ?? ''));
        $date = trim((string)($data['tanggal_pembayaran'] ?? ''));
        if (!$invoice || $amount < 0 || $discount < 0 || $amount + $discount <= 0 || $amount + $discount > (float)$invoice['sisa_piutang'] + 0.01 || !$this->valid_date($date) || $method === '' || (string)$date <= (string)($invoice['tanggal_cutoff'] ?? '')) {
            $this->db->trans_rollback();
            return ['status' => false, 'message' => 'Tanggal pelunasan harus sesudah cutoff dan jumlahnya tidak boleh melebihi sisa piutang.'];
        }
        $this->load->model('M_Journal');
        if (!$this->M_Journal->periode_fiskal_terbuka($date)) {
            $this->db->trans_rollback();
            return ['status' => false, 'message' => 'Periode fiskal tanggal pembayaran belum berstatus OPEN.'];
        }
        $payment = [
            'id_piutang_awal' => (int)$id,
            'tanggal_pembayaran' => $date,
            'jumlah_pembayaran' => $amount,
            'jumlah_diskon' => $discount,
            'metode_pembayaran' => $method,
            'keterangan' => trim((string)($data['keterangan'] ?? '')),
            'created_by' => $username,
        ];
        $this->db->insert($this->payment_table, $payment);
        $paymentId = (int)$this->db->insert_id();
        $journalId = $this->M_Journal->post_jurnal_pembayaran_saldo_awal($paymentId, $payment, $invoice);
        if (!$journalId) {
            $this->db->trans_rollback();
            return ['status' => false, 'message' => 'Pembayaran dibatalkan karena jurnal penerimaan tidak dapat diposting. Periksa periode, metode pembayaran, dan akun Piutang Usaha.'];
        }
        $this->db->where('id_pembayaran_awal', $paymentId)->update($this->payment_table, ['id_jurnal' => $journalId]);
        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return ['status' => false, 'message' => 'Penyimpanan pelunasan atau jurnal gagal dan sudah dibatalkan.'];
        }
        $this->db->trans_commit();
        return ['status' => true, 'message' => 'Pelunasan saldo awal berhasil disimpan dan dijurnal.'];
    }

    private function money($value)
    {
        if ($value === null || trim((string)$value) === '') return 0.0;
        $value = trim((string)$value);
        if (strpos($value, ',') !== false && strpos($value, '.') !== false) {
            if (strrpos($value, ',') > strrpos($value, '.')) $value = str_replace(',', '.', str_replace('.', '', $value));
            else $value = str_replace(',', '', $value);
        } elseif (strpos($value, ',') !== false) {
            $value = strlen($value) - strrpos($value, ',') - 1 === 3 ? str_replace(',', '', $value) : str_replace(',', '.', $value);
        } elseif (substr_count($value, '.') > 1 || (strpos($value, '.') !== false && strlen($value) - strrpos($value, '.') - 1 === 3)) {
            $value = str_replace('.', '', $value);
        }
        return is_numeric($value) ? round((float)$value, 2) : -1.0;
    }

    private function valid_date($value)
    {
        $date = DateTime::createFromFormat('Y-m-d', (string)$value);
        return $date && $date->format('Y-m-d') === $value;
    }
}
