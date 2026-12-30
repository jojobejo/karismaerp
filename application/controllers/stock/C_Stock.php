<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class C_Stock extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('M_Stock');
        $this->load->library('session');
        $this->load->helper(['url', 'login_auth', 'stock_buffer_auth']);
        is_logged_in();
    }

    private function _filters()
    {
        return [
            'kd_barang' => $this->input->get('kd_barang', true),
            'gudang_id' => $this->input->get('gudang_id', true),
            'expired_from' => $this->input->get('expired_from', true),
            'expired_to' => $this->input->get('expired_to', true),
            'date_from' => $this->input->get('date_from', true),
            'date_to' => $this->input->get('date_to', true),
            'tipe' => $this->input->get('tipe', true),
            'kd_suplier' => $this->input->get('kd_suplier', true),
            'status_alert' => $this->input->get('status_alert', true),
            'note_barang' => $this->input->get('note_barang', true),
            'notepo' => $this->input->get('notepo', true),
            'search' => $this->input->get('search', true),
            'include_zero' => $this->input->get('include_zero', true) === '1',
            'limit' => $this->input->get('limit', true),
            'page' => $this->input->get('page', true),
            'per_page' => $this->input->get('per_page', true),
        ];
    }

    private function _json($payload, $statusCode = 200)
    {
        if (ob_get_level()) ob_end_clean();
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    }

    private function _normalize_opening_expiry_date($value)
    {
        $value = trim((string)$value);
        if ($value === '' || $value === '0' || $value === '0000-00-00' || $value === '1000-01-01') return null;

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'm/d/Y'] as $format) {
            $date = DateTime::createFromFormat('!' . $format, $value);
            $errors = DateTime::getLastErrors();
            if ($date && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0)) && $date->format($format) === $value) {
                return $date->format('Y-m-d');
            }
        }

        if (is_numeric($value) && (float)$value > 0 && (float)$value < 100000) {
            try {
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float)$value)->format('Y-m-d');
            } catch (Throwable $e) {
                return false;
            }
        }

        return false;
    }

    public function index()
    {
        $data['page_title'] = 'KARISMA - Stock';
        $data['gudang_summary'] = $this->M_Stock->get_gudang_summary();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/stock/stock_control.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function summary()
    {
        try {
            $this->_json([
                'status' => 'ok',
                'data' => $this->M_Stock->get_summary($this->_filters()),
            ]);
        } catch (Exception $e) {
            $this->_json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function gudangs()
    {
        try {
            $filters = $this->_filters();
            unset($filters['gudang_id']);

            $this->_json([
                'status' => 'ok',
                'data' => $this->M_Stock->get_gudang_summary($filters),
            ]);
        } catch (Exception $e) {
            $this->_json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function available()
    {
        try {
            $this->_json([
                'status' => 'ok',
                'data' => $this->M_Stock->get_available_for_sales($this->_filters()),
            ]);
        } catch (Exception $e) {
            $this->_json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function items()
    {
        try {
            $filters = $this->_filters();
            if (empty($filters['per_page'])) {
                $filters['per_page'] = 15;
            }

            $this->_json([
                'status' => 'ok',
                'data' => $this->M_Stock->get_item_rows($filters),
            ]);
        } catch (Exception $e) {
            $this->_json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function detail($kdBarang = '')
    {
        $kdBarang = rawurldecode((string)$kdBarang);
        if ($kdBarang === '') {
            $kdBarang = (string)$this->input->get('kd_barang', true);
        }

        if ($kdBarang === '') {
            show_404();
        }

        $gudangId = (string)$this->input->get('gudang_id', true);
        $detail = $this->M_Stock->get_stock_item_detail($kdBarang, $gudangId);
        if (empty($detail['item']) && empty($detail['ledger_history'])) {
            show_404();
        }

        $data['page_title'] = 'KARISMA - Detail Stock';
        $data['kd_barang'] = $kdBarang;
        $data['gudang_id'] = $gudangId;
        $data['detail'] = $detail;

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/stock/stock_detail.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    public function batches()
    {
        try {
            $this->_json([
                'status' => 'ok',
                'data' => $this->M_Stock->get_batch_rows($this->_filters()),
            ]);
        } catch (Exception $e) {
            $this->_json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function ledger()
    {
        try {
            $this->_json([
                'status' => 'ok',
                'data' => $this->M_Stock->get_ledger_rows($this->_filters()),
            ]);
        } catch (Exception $e) {
            $this->_json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function reconciliation()
    {
        try {
            $this->_json([
                'status' => 'ok',
                'data' => $this->M_Stock->get_reconciliation($this->_filters()),
            ]);
        } catch (Exception $e) {
            $this->_json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function sync()
    {
        try {
            $dryRun = $this->input->method() !== 'post' || $this->input->post('apply', true) !== '1';
            $filters = $this->_filters();
            if ($this->input->post('kd_barang', true)) $filters['kd_barang'] = $this->input->post('kd_barang', true);
            if ($this->input->post('gudang_id', true)) $filters['gudang_id'] = $this->input->post('gudang_id', true);

            $this->_json([
                'status' => 'ok',
                'data' => $this->M_Stock->sync_batch_from_ledger($filters, $dryRun),
            ]);
        } catch (Exception $e) {
            $this->_json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function import_template()
    {
        $filename = 'template_import_stock_gudang.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $output = fopen('php://output', 'w');
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, ['id', 'kd_barang', 'gudang_id', 'no_lot', 'expired_date', 'qty_on_hand', 'qty_reserved', 'created_at', 'update_at']);
        fputcsv($output, ['', 'KODE-BARANG', '2', 'LOT-001', '2027-12-31', '100', '0', '', '']);
        fclose($output);
        exit;
    }

    public function opening_import_template()
    {
        $filename = 'template_saldo_awal_stok_dan_nilai.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $output = fopen('php://output', 'w');
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, ['kd_barang', 'gudang_id', 'no_lot', 'expired_date', 'qty_on_hand', 'unit_cost', 'inventory_value']);
        fputcsv($output, ['KODE-BARANG', '2', 'LOT-001', '2027-12-31', '100', '125000', '12500000']);
        fclose($output);
        exit;
    }

    public function opening_import()
    {
        $previousDbDebug = $this->db->db_debug;
        $this->db->db_debug = false;
        try {
            return $this->_opening_import_process();
        } catch (Throwable $e) {
            log_message('error', 'Impor saldo awal stok gagal: ' . $e->getMessage());
            return $this->_json(['status' => 'error', 'message' => 'Server gagal memproses impor saldo awal. Periksa log aplikasi untuk rincian.'], 500);
        } finally {
            $this->db->db_debug = $previousDbDebug;
        }
    }

    private function _opening_import_process()
    {
        if ($this->input->method() !== 'post') return $this->_json(['status' => 'error', 'message' => 'Metode permintaan tidak valid.'], 405);
        if (empty($_FILES['file']['tmp_name']) || !is_uploaded_file($_FILES['file']['tmp_name'])) return $this->_json(['status' => 'error', 'message' => 'Pilih file CSV atau Excel terlebih dahulu.'], 422);
        $extension = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, ['csv', 'xlsx', 'xls'], true) || (int)$_FILES['file']['size'] > 10 * 1024 * 1024) return $this->_json(['status' => 'error', 'message' => 'File harus CSV, XLS, atau XLSX dan maksimal 10 MB.'], 422);

        $cutoff = trim((string)$this->input->post('cutoff_date', true));
        $cutoffDate = DateTime::createFromFormat('!Y-m-d', $cutoff);
        if (!$cutoffDate || $cutoffDate->format('Y-m-d') !== $cutoff) return $this->_json(['status' => 'error', 'message' => 'Tanggal cut-off wajib berformat YYYY-MM-DD.'], 422);
        $this->load->library('Stock_cost_schema');
        if (!$this->stock_cost_schema->ensure()) return $this->_json(['status' => 'error', 'message' => 'Tabel stok belum tersedia.'], 500);

        $expected = ['kd_barang', 'gudang_id', 'no_lot', 'expired_date', 'qty_on_hand', 'unit_cost', 'inventory_value'];
        $dataRows = [];
        if ($extension === 'csv') {
            $handle = fopen($_FILES['file']['tmp_name'], 'r');
            if (!$handle) return $this->_json(['status' => 'error', 'message' => 'File CSV tidak dapat dibaca.'], 422);
            $firstLine = fgets($handle);
            rewind($handle);
            if (strncmp((string)$firstLine, "\xEF\xBB\xBF", 3) === 0) fseek($handle, 3);
            $delimiter = substr_count((string)$firstLine, ';') > substr_count((string)$firstLine, ',') ? ';' : ',';
            $header = fgetcsv($handle, 0, $delimiter);
            while (($values = fgetcsv($handle, 0, $delimiter)) !== false) $dataRows[] = $values;
            fclose($handle);
        } else {
            if (!file_exists(FCPATH . 'vendor/autoload.php')) return $this->_json(['status' => 'error', 'message' => 'Library pembaca Excel tidak ditemukan.'], 500);
            require_once FCPATH . 'vendor/autoload.php';
            try {
                $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($_FILES['file']['tmp_name']);
                $sheetRows = $spreadsheet->getSheet(0)->toArray(null, true, false, false);
                $header = array_shift($sheetRows);
                $dataRows = $sheetRows;
            } catch (Throwable $e) {
                return $this->_json(['status' => 'error', 'message' => 'File Excel tidak dapat dibaca. Pastikan file tidak rusak.'], 422);
            }
        }
        $trimEmptyColumns = function(array $values) {
            while ($values && ($values[count($values) - 1] === null || trim((string)$values[count($values) - 1]) === '')) {
                array_pop($values);
            }
            return $values;
        };
        $header = $trimEmptyColumns((array)$header);
        $header = array_map(function($value) { return strtolower(trim((string)$value)); }, (array)$header);
        if ($header !== $expected) return $this->_json(['status' => 'error', 'message' => 'Header file harus: ' . implode(', ', $expected) . '.'], 422);

        $rows = [];
        $errors = [];
        $seen = [];
        $line = 1;
        foreach ($dataRows as $values) {
            $line++;
            $values = $trimEmptyColumns((array)$values);
            if (!array_filter((array)$values, function($value) { return trim((string)$value) !== ''; })) continue;
            if (count($values) !== count($expected)) { $errors[] = ['baris' => $line, 'pesan' => 'Jumlah kolom tidak sesuai header.']; continue; }
            $row = array_combine($expected, array_map('trim', $values));
            $row['kd_barang'] = trim($row['kd_barang']);
            $row['gudang_id'] = trim($row['gudang_id']);
            $row['no_lot'] = trim($row['no_lot']) ?: 'SALDO-AWAL';
            $row['expired_date'] = $this->_normalize_opening_expiry_date($row['expired_date']);
            $qty = str_replace(',', '.', $row['qty_on_hand']);
            $unitCost = str_replace(',', '.', $row['unit_cost']);
            $value = str_replace(',', '.', $row['inventory_value']);
            $normalizedQty = is_numeric($qty) ? round((float)$qty, 3) : 0;
            $key = implode('|', [$row['kd_barang'], $row['gudang_id'], $row['no_lot'], $row['expired_date']]);
            if ($row['kd_barang'] === '' || $row['gudang_id'] === '' || $row['expired_date'] === false) {
                $errors[] = ['baris' => $line, 'kd_barang' => $row['kd_barang'], 'pesan' => 'Kode barang, gudang, atau tanggal expired tidak valid.']; continue;
            }
            $valueTolerance = $normalizedQty * 0.000000005 + 0.01;
            if (!is_numeric($qty) || !is_numeric($unitCost) || !is_numeric($value) || (float)$qty < 0 || (float)$unitCost < 0 || (float)$value < 0 || (float)$qty > 999999999999.999 || (float)$unitCost > 999999999999999.99999999 || (float)$value > 999999999999999999.99 || ($normalizedQty == 0.0 && ((float)$unitCost != 0.0 || (float)$value != 0.0)) || ($normalizedQty > 0 && abs(round($normalizedQty * (float)$unitCost, 2) - round((float)$value, 2)) > $valueTolerance)) {
                $errors[] = ['baris' => $line, 'kd_barang' => $row['kd_barang'], 'pesan' => 'Qty, HPP satuan, dan nilai persediaan harus angka nol atau lebih; qty nol harus memiliki nilai nol dan qty × HPP satuan harus sama dengan nilai persediaan.']; continue;
            }
            if (isset($seen[$key])) { $errors[] = ['baris' => $line, 'kd_barang' => $row['kd_barang'], 'pesan' => 'Kombinasi barang, gudang, lot, dan expired duplikat.']; continue; }
            $seen[$key] = true;
            if (!$this->db->where('kode_barang', $row['kd_barang'])->limit(1)->get('tbpo_barang')->num_rows()) { $errors[] = ['baris' => $line, 'kd_barang' => $row['kd_barang'], 'pesan' => 'Kode barang tidak ditemukan.']; continue; }
            if (!$this->db->where('id_gudang', $row['gudang_id'])->limit(1)->get('tb_gudang')->num_rows()) { $errors[] = ['baris' => $line, 'kd_barang' => $row['kd_barang'], 'pesan' => 'Gudang tidak ditemukan.']; continue; }
            $row['qty_on_hand'] = $normalizedQty;
            $row['inventory_value'] = round((float)$value, 2);
            $row['unit_cost'] = round((float)$unitCost, 8);
            $row['line'] = $line;
            $rows[] = $row;
            if (count($rows) > 5000) return $this->_json(['status' => 'error', 'message' => 'Maksimal 5.000 baris per impor.'], 422);
        }
        $apply = $this->input->post('apply', true) === '1';
        if (!$apply) return $this->_json(['status' => 'ok', 'preview' => true, 'apply' => false, 'total_valid' => count($rows), 'errors' => $errors, 'rows' => array_slice($rows, 0, 100), 'message' => 'Pratinjau saldo awal: cek kuantitas dan nilai sebelum diterapkan.']);
        if (!$rows) return $this->_json(['status' => 'error', 'message' => 'Tidak ada baris valid untuk diterapkan.'], 422);
        if ($errors) return $this->_json(['status' => 'error', 'message' => 'Masih ada baris bermasalah. Perbaiki seluruh baris sebelum saldo awal diterapkan.', 'errors' => $errors], 422);

        // Saldo awal hanya boleh dipasang pada database stok yang masih kosong.
        if ($this->db->count_all('tberp_stock_ledger') > 0 || $this->db->count_all('tberp_stock_batch') > 0) return $this->_json(['status' => 'error', 'message' => 'Impor saldo awal dibatalkan karena tabel stok sudah berisi data. Gunakan hanya sesudah cut-over dan rekonsiliasi database.'], 409);
        $reference = 'OPENING-' . str_replace('-', '', $cutoff) . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $createdAt = $cutoff . ' 23:59:59';
        $this->db->trans_begin();
        foreach ($rows as $row) {
            $base = ['kd_barang' => $row['kd_barang'], 'gudang_id' => $row['gudang_id'], 'no_lot' => $row['no_lot'], 'expired_date' => $row['expired_date']];
            $this->db->insert('tberp_stock_batch', $base + ['qty_on_hand' => $row['qty_on_hand'], 'qty_reserved' => 0, 'unit_cost' => $row['unit_cost'], 'inventory_value' => $row['inventory_value'], 'created_at' => $createdAt, 'update_at' => $createdAt]);
            if ($row['qty_on_hand'] > 0) $this->db->insert('tberp_stock_ledger', $base + ['qty' => $row['qty_on_hand'], 'tipe' => 'SALDO_AWAL', 'unit_cost' => $row['unit_cost'], 'inventory_value' => $row['inventory_value'], 'ref_no' => $reference, 'ref_type' => 'OPENING_BALANCE', 'created_at' => $createdAt]);
        }
        if ($this->db->trans_status() === false) { $this->db->trans_rollback(); return $this->_json(['status' => 'error', 'message' => 'Impor gagal; seluruh perubahan dibatalkan.'], 500); }
        $this->db->trans_commit();
        return $this->_json(['status' => 'ok', 'preview' => false, 'apply' => true, 'mode' => 'opening', 'reference' => $reference, 'total_updated' => count($rows), 'total_skipped' => 0, 'errors' => [], 'message' => 'Saldo awal kuantitas dan nilai berhasil diterapkan ke batch dan ledger.']);
    }

    public function import()
    {
        if ($this->input->method() !== 'post') {
            return $this->_json(['status' => 'error', 'message' => 'Metode permintaan tidak valid.'], 405);
        }
        if (empty($_FILES['file']['tmp_name']) || !is_uploaded_file($_FILES['file']['tmp_name'])) {
            return $this->_json(['status' => 'error', 'message' => 'Pilih file CSV terlebih dahulu.'], 422);
        }
        if (strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION)) !== 'csv') {
            return $this->_json(['status' => 'error', 'message' => 'Format file harus CSV. Unduh template yang tersedia.'], 422);
        }
        if ((int)$_FILES['file']['size'] > 10 * 1024 * 1024) {
            return $this->_json(['status' => 'error', 'message' => 'Ukuran file maksimal 10 MB.'], 422);
        }

        $mode = trim((string)$this->input->post('mode', true));
        if (!in_array($mode, ['add', 'update', 'sync'], true)) {
            return $this->_json(['status' => 'error', 'message' => 'Pilih mode tambah, update, atau sinkronkan stok.'], 422);
        }

        $handle = fopen($_FILES['file']['tmp_name'], 'r');
        if (!$handle) return $this->_json(['status' => 'error', 'message' => 'File CSV tidak dapat dibaca.'], 422);
        $firstLine = fgets($handle);
        rewind($handle);
        if (strncmp((string)$firstLine, "\xEF\xBB\xBF", 3) === 0) {
            fseek($handle, 3);
        }
        $delimiter = substr_count((string)$firstLine, ';') > substr_count((string)$firstLine, ',') ? ';' : ',';
        $header = fgetcsv($handle, 0, $delimiter);
        if (!$header) {
            fclose($handle);
            return $this->_json(['status' => 'error', 'message' => 'Header CSV tidak ditemukan.'], 422);
        }

        $header = array_map(function ($value) {
            $value = strtolower(trim((string)$value));
            return preg_replace('/^\xEF\xBB\xBF/', '', $value);
        }, $header);
        $legacyHeader = ['kd_barang', 'gudang_id', 'no_lot', 'expired_date', 'qty_on_hand'];
        $batchHeader = ['id', 'kd_barang', 'gudang_id', 'no_lot', 'expired_date', 'qty_on_hand', 'qty_reserved', 'created_at', 'update_at'];
        $isBatchFormat = array_values($header) === $batchHeader;
        $required = $isBatchFormat ? $batchHeader : $legacyHeader;
        if (!$isBatchFormat && array_values($header) !== $legacyHeader) {
            fclose($handle);
            return $this->_json(['status' => 'error', 'message' => 'Header harus mengikuti format batch: id, kd_barang, gudang_id, no_lot, expired_date, qty_on_hand, qty_reserved, created_at, update_at. Format lama tanpa id dan kolom waktu juga tetap didukung.'], 422);
        }
        $rows = [];
        $errors = [];
        $seen = [];
        $line = 1;
        while (($values = fgetcsv($handle, 0, $delimiter)) !== false) {
            $line++;
            if (count($values) === 1 && trim((string)$values[0]) === '') continue;
            if (count($values) !== count($required)) {
                $errors[] = ['baris' => $line, 'pesan' => 'Jumlah kolom tidak sesuai dengan header.'];
                continue;
            }

            $row = array_combine($required, array_map('trim', $values));
            if ($isBatchFormat) {
                unset($row['id'], $row['created_at'], $row['update_at']);
                $row['qty_reserved'] = str_replace(',', '.', $row['qty_reserved']);
            } else {
                $row['qty_reserved'] = null;
            }
            $row['kd_barang'] = trim($row['kd_barang']);
            $row['gudang_id'] = trim($row['gudang_id']);
            $row['no_lot'] = trim($row['no_lot']);
            if ($row['expired_date'] === '' || $row['expired_date'] === '0' || $row['expired_date'] === '0000-00-00') {
                $row['expired_date'] = $isBatchFormat ? null : '1000-01-01';
            } elseif (preg_match('/^(\d{2})[\/-](\d{2})[\/-](\d{4})$/', $row['expired_date'], $dateParts)) {
                $row['expired_date'] = $dateParts[3] . '-' . $dateParts[2] . '-' . $dateParts[1];
            }
            $date = $row['expired_date'] === null ? null : DateTime::createFromFormat('!Y-m-d', $row['expired_date']);
            $qty = str_replace(',', '.', $row['qty_on_hand']);
            $reserved = $row['qty_reserved'] === null ? null : $row['qty_reserved'];
            $key = implode('|', [$row['kd_barang'], $row['gudang_id'], $row['no_lot'], $row['expired_date']]);

            if ($row['kd_barang'] === '' || $row['gudang_id'] === '' || $row['no_lot'] === '') {
                $errors[] = ['baris' => $line, 'kd_barang' => $row['kd_barang'], 'pesan' => 'Kode barang, gudang, dan nomor lot wajib diisi.'];
                continue;
            }
            if ($row['expired_date'] !== null && (!$date || $date->format('Y-m-d') !== $row['expired_date'])) {
                $errors[] = ['baris' => $line, 'kd_barang' => $row['kd_barang'], 'pesan' => 'Tanggal expired harus YYYY-MM-DD atau DD/MM/YYYY.'];
                continue;
            }
            if (!is_numeric($qty) || (float)$qty < 0 || (float)$qty > 999999999999.999) {
                $errors[] = ['baris' => $line, 'kd_barang' => $row['kd_barang'], 'pesan' => 'Qty on hand harus angka nol atau lebih.'];
                continue;
            }
            if ($reserved !== null && (!is_numeric($reserved) || (float)$reserved < 0 || (float)$reserved > 999999999999.999)) {
                $errors[] = ['baris' => $line, 'kd_barang' => $row['kd_barang'], 'pesan' => 'Qty reserved harus angka nol atau lebih.'];
                continue;
            }
            if (isset($seen[$key])) {
                $errors[] = ['baris' => $line, 'kd_barang' => $row['kd_barang'], 'pesan' => 'Kombinasi barang, gudang, lot, dan expired muncul lebih dari sekali.'];
                continue;
            }
            $seen[$key] = true;

            if (!$this->db->where('kode_barang', $row['kd_barang'])->limit(1)->get('tbpo_barang')->num_rows()) {
                $errors[] = ['baris' => $line, 'kd_barang' => $row['kd_barang'], 'pesan' => 'Kode barang tidak ditemukan di master barang.'];
                continue;
            }
            if (!$this->db->where('id_gudang', $row['gudang_id'])->limit(1)->get('tb_gudang')->num_rows()) {
                $errors[] = ['baris' => $line, 'kd_barang' => $row['kd_barang'], 'pesan' => 'Gudang tidak ditemukan.'];
                continue;
            }

            $exists = $this->_stock_import_combination_exists($row);
            if ($mode === 'add' && $exists) {
                $errors[] = ['baris' => $line, 'kd_barang' => $row['kd_barang'], 'pesan' => 'Kombinasi barang, gudang, lot, dan expired sudah ada. Gunakan mode update stok.'];
                continue;
            }
            if ($mode === 'update' && !$exists) {
                $errors[] = ['baris' => $line, 'kd_barang' => $row['kd_barang'], 'pesan' => 'Kombinasi stok belum ada. Gunakan mode tambah data baru.'];
                continue;
            }

            $row['qty_on_hand'] = round((float)$qty, 3);
            // Reservasi aktif bersumber dari SO, bukan nilai snapshot CSV.
            $activeReservedQty = $this->_stock_import_active_reserved_qty($row);
            if ($row['qty_on_hand'] + 0.0009 < $activeReservedQty) {
                $errors[] = [
                    'baris' => $line,
                    'kd_barang' => $row['kd_barang'],
                    'pesan' => 'Qty fisik impor lebih kecil daripada reservasi SO aktif (' . $activeReservedQty . '). Selesaikan atau alihkan reservasi SO terlebih dahulu.',
                ];
                continue;
            }
            $row['qty_reserved'] = round($activeReservedQty, 3);
            $row['line'] = $line;
            $rows[] = $row;
            if (count($rows) > 5000) {
                fclose($handle);
                return $this->_json(['status' => 'error', 'message' => 'Maksimal 5.000 baris per impor.'], 422);
            }
        }
        fclose($handle);

        $apply = $this->input->post('apply', true) === '1';
        if (!$apply) {
            return $this->_json([
                'status' => 'ok',
                'preview' => true,
                'apply' => false,
                'mode' => $mode,
                'total_valid' => count($rows),
                'errors' => $errors,
                'rows' => array_slice($rows, 0, 100),
                'message' => $errors
                    ? 'Baris bermasalah akan dilewati. Periksa baris valid sebelum menerapkan.'
                    : 'Validasi lolos. Periksa pratinjau sebelum menerapkan.',
            ]);
        }
        if (!$rows) return $this->_json(['status' => 'error', 'message' => 'Tidak ada baris valid untuk diimpor.'], 422);

        $reference = 'STKIMP-' . date('YmdHis') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $now = date('Y-m-d H:i:s');
        $this->db->trans_begin();
        foreach ($rows as $row) {
            $existsNow = $this->_stock_import_combination_exists($row);
            if (($mode === 'add' && $existsNow) || ($mode === 'update' && !$existsNow)) {
                $this->db->trans_rollback();
                return $this->_json([
                    'status' => 'error',
                    'message' => 'Kondisi stok berubah setelah pratinjau. Validasi ulang file sebelum menerapkan.',
                ], 409);
            }

            // Cegah impor menghilangkan reservasi SO yang dibuat setelah pratinjau.
            $reservedQty = $this->_stock_import_active_reserved_qty($row);
            if ((float)$row['qty_on_hand'] + 0.0009 < $reservedQty) {
                $this->db->trans_rollback();
                return $this->_json([
                    'status' => 'error',
                    'message' => 'Qty fisik batch ' . $row['kd_barang'] . ' lebih kecil daripada reservasi SO aktif (' . $reservedQty . '). Impor dibatalkan; alihkan atau selesaikan SO terkait terlebih dahulu.',
                ], 409);
            }

            $this->db->from('tberp_stock_ledger');
            $this->db->where('kd_barang', $row['kd_barang']);
            $this->db->where('gudang_id', $row['gudang_id']);
            $this->db->where('no_lot', $row['no_lot']);
            $this->db->where('expired_date', $row['expired_date']);
            $ledgerRows = $this->db->get()->result_array();
            $currentQty = 0.0;
            $ledgerReservedQty = 0.0;
            foreach ($ledgerRows as $ledgerRow) {
                if (in_array($ledgerRow['tipe'], ['SALDO_AWAL', 'IN', 'RJUAL', 'ADJIN'], true)) $currentQty += (float)$ledgerRow['qty'];
                if (in_array($ledgerRow['tipe'], ['OUT', 'RBELI', 'ADJOUT'], true)) $currentQty -= (float)$ledgerRow['qty'];
                if ($ledgerRow['tipe'] === 'RESERVE') $ledgerReservedQty += (float)$ledgerRow['qty'];
                if ($ledgerRow['tipe'] === 'RELEASE') $ledgerReservedQty -= (float)$ledgerRow['qty'];
            }

            $delta = round($row['qty_on_hand'] - $currentQty, 3);
            if (abs($delta) > 0.0009) {
                $this->db->insert('tberp_stock_ledger', [
                    'kd_barang' => $row['kd_barang'], 'gudang_id' => $row['gudang_id'],
                    'no_lot' => $row['no_lot'], 'expired_date' => $row['expired_date'],
                    'qty' => abs($delta), 'tipe' => $delta > 0 ? 'ADJIN' : 'ADJOUT',
                    'ref_no' => $reference, 'ref_type' => 'IMPORT_STOCK', 'created_at' => $now,
                ]);
            }

            $reservedDelta = round($reservedQty - $ledgerReservedQty, 3);
            if (abs($reservedDelta) > 0.0009) {
                $this->db->insert('tberp_stock_ledger', [
                    'kd_barang' => $row['kd_barang'], 'gudang_id' => $row['gudang_id'],
                    'no_lot' => $row['no_lot'], 'expired_date' => $row['expired_date'],
                    'qty' => abs($reservedDelta), 'tipe' => $reservedDelta > 0 ? 'RESERVE' : 'RELEASE',
                    'ref_no' => $reference, 'ref_type' => 'IMPORT_STOCK', 'created_at' => $now,
                ]);
            }

            $this->db->where('kd_barang', $row['kd_barang']);
            $this->db->where('gudang_id', $row['gudang_id']);
            $this->db->where('no_lot', $row['no_lot']);
            $this->db->where('expired_date', $row['expired_date']);
            $batch = $this->db->get('tberp_stock_batch')->row_array();
            $batchData = ['qty_on_hand' => $row['qty_on_hand'], 'qty_reserved' => max(0, $reservedQty), 'update_at' => $now];
            if ($batch) {
                $this->db->where('id', $batch['id'])->update('tberp_stock_batch', $batchData);
            } else {
                $batchData += [
                    'kd_barang' => $row['kd_barang'], 'gudang_id' => $row['gudang_id'],
                    'no_lot' => $row['no_lot'], 'expired_date' => $row['expired_date'], 'created_at' => $now,
                ];
                $this->db->insert('tberp_stock_batch', $batchData);
            }
        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return $this->_json(['status' => 'error', 'message' => 'Impor gagal; seluruh perubahan dibatalkan.'], 500);
        }
        $this->db->trans_commit();
        return $this->_json([
            'status' => 'ok', 'preview' => false, 'apply' => true,
            'mode' => $mode,
            'reference' => $reference, 'total_updated' => count($rows),
            'total_skipped' => count($errors),
            'errors' => $errors,
            'message' => 'Data stok valid berhasil diterapkan ke batch dan ledger; baris bermasalah dilewati.',
        ]);
    }

    private function _stock_import_combination_exists(array $row)
    {
        $this->db->from('tberp_stock_batch');
        $this->db->where('kd_barang', $row['kd_barang']);
        $this->db->where('gudang_id', $row['gudang_id']);
        $this->db->where('no_lot', $row['no_lot']);
        $this->db->where('expired_date', $row['expired_date']);
        if ($this->db->limit(1)->count_all_results() > 0) {
            return true;
        }

        $this->db->from('tberp_stock_ledger');
        $this->db->where('kd_barang', $row['kd_barang']);
        $this->db->where('gudang_id', $row['gudang_id']);
        $this->db->where('no_lot', $row['no_lot']);
        $this->db->where('expired_date', $row['expired_date']);
        return $this->db->limit(1)->count_all_results() > 0;
    }

    /** Hitung reservasi dari seluruh SO yang belum selesai atau dibatalkan. */
    private function _stock_import_active_reserved_qty(array $row)
    {
        if (!$this->db->table_exists('tbso_sales_order') || !$this->db->table_exists('tbso_sales_order_detail')) {
            return 0.0;
        }

        $qtyOutstanding = $this->db->field_exists('qty_faktur', 'tbso_sales_order_detail')
            ? 'GREATEST(COALESCE(d.qty, 0) - COALESCE(d.qty_faktur, 0), 0)'
            : 'GREATEST(COALESCE(d.qty, 0), 0)';

        $this->db->select('COALESCE(SUM(' . $qtyOutstanding . '), 0) AS qty_reserved', false);
        $this->db->from('tbso_sales_order_detail d');
        $this->db->join('tbso_sales_order so', 'so.id_so = d.id_so', 'inner');
        $this->db->where('d.kd_barang', $row['kd_barang']);
        $this->db->where('so.gudang_id', $row['gudang_id']);
        $this->db->where('d.no_lot', $row['no_lot']);
        if ($row['expired_date'] === null) {
            $this->db->where('d.expired_date IS NULL', null, false);
        } else {
            $this->db->where('d.expired_date', $row['expired_date']);
        }
        $this->db->where_not_in('so.status', ['completed', 'cancelled']);
        $result = $this->db->get()->row_array();

        return max(0, (float)($result['qty_reserved'] ?? 0));
    }

    /**
     * Memastikan modul Buffer Stock hanya dapat diakses oleh Purchasing, Sales, dan Admin.
     *
     * @param bool $isJson
     * @return bool
     */
    private function _requireBufferAccess($isJson = false)
    {
        if (!stock_buffer_can_access($this->session)) {
            $message = 'Akses ditolak. Modul Buffer Stock hanya dapat diakses oleh Purchasing, Sales, dan Admin.';
            if ($isJson) {
                $this->_json(['status' => 'error', 'message' => $message], 403);
                return false;
            }
            if (isset($this->session) && method_exists($this->session, 'set_flashdata')) {
                $this->session->set_flashdata('error', $message);
            }
            redirect('dashboard');
            return false;
        }
        return true;
    }

    public function buffer()
    {
        if (!$this->_requireBufferAccess(false)) {
            return;
        }

        $data['page_title'] = 'KARISMA - Buffer Stock Control';
        $data['gudang_summary'] = $this->M_Stock->get_gudang_summary();
        $data['buffer_read_only'] = stock_buffer_is_read_only($this->session);
        $data['can_edit_note'] = $this->_canEditPurchasingNote();

        $this->load->view('partial/main/header.php', $data);
        $this->load->view('content/stock/stock_buffer.php', $data);
        $this->load->view('partial/main/footer.php');
    }

    /**
     * Hak akses ubah Note Barang & Note PO: hanya Purchasing dan Admin.
     * Akun Sales/SC selalu dibatasi baca saja meskipun memiliki atribut tambahan.
     */
    private function _canEditPurchasingNote()
    {
        if (stock_buffer_is_read_only($this->session)) {
            return false;
        }

        return stock_buffer_is_purchasing($this->session)
            || stock_buffer_is_strict_admin($this->session);
    }

    public function buffer_update_note()
    {
        try {
            if (!$this->_requireBufferAccess(true)) {
                return;
            }
            if (!$this->_canEditPurchasingNote()) {
                $this->_json(['status' => 'error', 'message' => 'Hanya Purchasing dan Admin yang dapat mengubah note barang.'], 403);
                return;
            }

            $kdBarang = trim((string)$this->input->post('kd_barang', true));
            if ($kdBarang === '') {
                $this->_json(['status' => 'error', 'message' => 'Kode barang wajib diisi.'], 400);
                return;
            }

            $ok = $this->M_Stock->update_purchasing_note(
                $kdBarang,
                $this->input->post('note_barang', true),
                $this->input->post('notepo', true)
            );

            if ($ok) {
                $this->_json(['status' => 'ok', 'message' => 'Note barang berhasil diperbarui.']);
            } else {
                $this->_json(['status' => 'error', 'message' => 'Gagal memperbarui note barang.'], 500);
            }
        } catch (Exception $e) {
            $this->_json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function buffer_summary()
    {
        try {
            if (!$this->_requireBufferAccess(true)) {
                return;
            }
            $this->_json([
                'status' => 'ok',
                'data' => $this->M_Stock->get_buffer_summary($this->_filters()),
            ]);
        } catch (Exception $e) {
            $this->_json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function buffer_items()
    {
        try {
            if (!$this->_requireBufferAccess(true)) {
                return;
            }
            $filters = $this->_filters();
            if (empty($filters['per_page'])) {
                $filters['per_page'] = 15;
            }

            $this->_json([
                'status' => 'ok',
                'data' => $this->M_Stock->get_buffer_rows($filters),
            ]);
        } catch (Exception $e) {
            $this->_json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function buffer_update_min()
    {
        try {
            if (!$this->_requireBufferAccess(true)) {
                return;
            }
            if (stock_buffer_is_read_only($this->session)) {
                $this->_json(['status' => 'error', 'message' => 'Akun sales/SC hanya dapat melihat data buffer stock.'], 403);
                return;
            }

            $kdBarang = $this->input->post('kd_barang', true);
            $stockMinimum = $this->input->post('stock_minimum', true);

            if (empty($kdBarang)) {
                $this->_json(['status' => 'error', 'message' => 'Kode barang wajib diisi.'], 400);
                return;
            }

            $success = $this->M_Stock->update_stock_minimum($kdBarang, $stockMinimum);
            if ($success) {
                $this->_json([
                    'status' => 'ok',
                    'message' => 'Berhasil memperbarui target minimum buffer stock barang.',
                ]);
            } else {
                $this->_json(['status' => 'error', 'message' => 'Gagal mengedit minimum stock.'], 500);
            }
        } catch (Exception $e) {
            $this->_json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function buffer_export()
    {
        try {
            if (!$this->_requireBufferAccess(true)) {
                return;
            }
            if (stock_buffer_is_read_only($this->session)) {
                $this->_json(['status' => 'error', 'message' => 'Akun sales/SC hanya dapat melihat data buffer stock.'], 403);
                return;
            }

            $filters = $this->_filters();
            $filters['per_page'] = 999999;
            $filters['page'] = 1;

            $result = $this->M_Stock->get_buffer_rows($filters);
            $rows = $result['rows'];

            $filename = 'buffer_stock_report_' . date('Ymd_His') . '.csv';

            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');

            $output = fopen('php://output', 'w');
            fputcsv($output, [
                'Kode Barang',
                'Nama Barang',
                'Supplier',
                'Note Barang',
                'Status Note PO',
                'Satuan',
                'Dimensi (PxLxT)',
                'Isi per Box',
                'Min Buffer (Box)',
                'Min Buffer (Pcs)',
                'Stok Fisik (Box)',
                'Stok Fisik (Pcs)',
                'Reserved (Box)',
                'Reserved (Pcs)',
                'Stok Available (Box)',
                'Stok Available (Pcs)',
                'Defisit (Box)',
                'Defisit (Pcs)',
                'Rekomendasi Reorder (Box)',
                'Rekomendasi Reorder (Pcs)',
                'Status Alert'
            ]);

            foreach ($rows as $r) {
                fputcsv($output, [
                    $r['kd_barang'],
                    $r['nama_barang'],
                    $r['nama_suplier'],
                    $r['note_barang_label'] ?: '-',
                    $r['notepo_label'] ?: '-',
                    $r['satuan'],
                    $r['dimensi_label'] ?: '-',
                    $r['isi_per_box'],
                    $r['stock_minimum_box'],
                    $r['stock_minimum_pcs'],
                    $r['qty_on_hand_box'],
                    $r['qty_on_hand_pcs'],
                    $r['qty_reserved_box'],
                    $r['qty_reserved_pcs'],
                    $r['qty_available_box'],
                    $r['qty_available_pcs'],
                    $r['defisit_box'],
                    $r['defisit_pcs'],
                    $r['reorder_box'],
                    $r['reorder_pcs'],
                    $r['status_alert']
                ]);
            }

            fclose($output);
            exit;
        } catch (Exception $e) {
            show_error($e->getMessage(), 500);
        }
    }
}

