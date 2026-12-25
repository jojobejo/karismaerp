<?php
defined('BASEPATH') or exit('No direct script access allowed');

class M_KasKeluar extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }

    public function generate_ref_no($idAkunKas = null, $transactionDate = null)
    {
        $account = null;
        if ((int)$idAkunKas > 0) {
            $account = $this->db->select('kode_akun, nama_akun, tipe_kontrol')
                ->where('id_akun', (int)$idAkunKas)
                ->get('tbkeu_akun')->row_array();
        }

        $accountCode = strtoupper(trim((string)($account['kode_akun'] ?? 'A')));
        $accountType = strtoupper(trim((string)($account['tipe_kontrol'] ?? 'KAS')));
        $accountName = strtoupper(trim((string)($account['nama_akun'] ?? '')));
        $accountPrefix = (strpos($accountCode, 'Q') === 0 || preg_match('/^Q(?:\s|$)/', $accountName)) ? 'Q' : 'A';
        $transactionPrefix = ($accountType === 'BANK') ? 'MR' : 'KK';
        if ($accountPrefix === 'A') {
            $transactionPrefix = ($accountType === 'BANK') ? 'AMR' : 'AKK';
        }

        $date = DateTime::createFromFormat('!Y-m-d', (string)$transactionDate);
        if (!$date || $date->format('Y-m-d') !== (string)$transactionDate) {
            $date = new DateTime('today');
        }
        $dateStr = $date->format('dmy');
        $prefix = $transactionPrefix . $dateStr . '-';
        $rows = $this->db->select('no_referensi')
            ->like('no_referensi', $prefix, 'after')
            ->get('tbkeu_kas_keluar')->result_array();
        $nextNumber = 1;
        foreach ($rows as $row) {
            $suffix = substr((string)$row['no_referensi'], strlen($prefix));
            if (ctype_digit($suffix)) {
                $nextNumber = max($nextNumber, (int)$suffix + 1);
            }
        }

        return $prefix . sprintf('%02d', $nextNumber);
    }

    public function get_all($filters = [], $limit = 250)
    {
        $this->db->select('kk.*, a.nama_akun as nama_akun_kas, a.kode_akun as kode_akun_kas');
        $this->db->from('tbkeu_kas_keluar kk');
        $this->db->join('tbkeu_akun a', 'a.id_akun = kk.id_akun_kas', 'left');

        if (!empty($filters['date_from'])) {
            $this->db->where('kk.tanggal >=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $this->db->where('kk.tanggal <=', $filters['date_to']);
        }
        if (!empty($filters['search'])) {
            $this->db->group_start();
            $this->db->like('kk.no_referensi', $filters['search']);
            $this->db->or_like('kk.penerima', $filters['search']);
            $this->db->or_like('kk.memo', $filters['search']);
            $this->db->group_end();
        }
        if (!empty($filters['status']) && $filters['status'] !== 'Semua') {
            $this->db->where('kk.status', $filters['status']);
        }

        $this->db->order_by('kk.tanggal', 'DESC');
        $this->db->order_by('kk.id_kas_keluar', 'DESC');
        $this->db->limit($limit);

        return $this->db->get()->result_array();
    }

    public function get_by_id($id)
    {
        $this->db->select('kk.*, a.nama_akun as nama_akun_kas, a.kode_akun as kode_akun_kas');
        $this->db->from('tbkeu_kas_keluar kk');
        $this->db->join('tbkeu_akun a', 'a.id_akun = kk.id_akun_kas', 'left');
        $this->db->where('kk.id_kas_keluar', $id);
        $header = $this->db->get()->row_array();

        if ($header) {
            $this->db->select('d.*, a.kode_akun, a.nama_akun');
            $this->db->from('tbkeu_kas_keluar_detail d');
            $this->db->join('tbkeu_akun a', 'a.id_akun = d.id_akun', 'left');
            $this->db->where('d.id_kas_keluar', $id);
            $this->db->order_by('d.nomor_baris', 'ASC');
            $header['details'] = $this->db->get()->result_array();
        }

        return $header;
    }

    public function save($data, $details, $userId = null)
    {
        $this->db->trans_begin();

        $id = isset($data['id_kas_keluar']) ? (int)$data['id_kas_keluar'] : 0;

        if ($id > 0) {
            $existing = $this->db->query(
                'SELECT status, id_jurnal, no_referensi FROM tbkeu_kas_keluar WHERE id_kas_keluar = ? FOR UPDATE',
                [$id]
            )->row_array();
            if (!$existing) {
                $this->db->trans_rollback();
                return false;
            }

            if (($existing['status'] ?? '') === 'POSTED' && !empty($existing['id_jurnal'])) {
                $this->load->library('Accounting_service');
                $reversal = $this->accounting_service->reverse_journal(
                    (int)$existing['id_jurnal'],
                    'Revisi transaksi kas keluar ' . ($existing['no_referensi'] ?? ''),
                    $userId
                );
                if (empty($reversal['success'])) {
                    $this->db->trans_rollback();
                    return [
                        'success' => false,
                        'message' => $reversal['message'] ?? 'Jurnal kas keluar lama gagal direversal.'
                    ];
                }
                $this->tandai_reversal_revisi($id);
                $data['id_jurnal'] = null;
            }

            $this->db->where('id_kas_keluar', $id)->update('tbkeu_kas_keluar', $data);
            $this->db->where('id_kas_keluar', $id)->delete('tbkeu_kas_keluar_detail');
        } else {
            $this->db->insert('tbkeu_kas_keluar', $data);
            $id = $this->db->insert_id();
        }

        $baris = 1;
        foreach ($details as $detail) {
            $this->db->insert('tbkeu_kas_keluar_detail', [
                'id_kas_keluar' => $id,
                'id_akun' => $detail['id_akun'],
                'nilai' => $detail['nilai'],
                'nomor_baris' => $baris++
            ]);
        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            return false;
        }

        $this->db->trans_commit();
        return $id;
    }

    public function post_to_journal($id_kas_keluar, $userId = null)
    {
        $this->load->library('Accounting_service');
        $data = $this->get_by_id($id_kas_keluar);

        if (!$data || $data['status'] === 'POSTED') {
            return false;
        }

        $this->db->trans_start();

        $journalCount = (int)$this->db
            ->where('source_module', 'KEUANGAN')
            ->where('source_type', 'KAS_KELUAR')
            ->where('source_id', (string)$id_kas_keluar)
            ->count_all_results('tbkeu_jurnal');
        $revision = $journalCount + 1;
        $postingEvent = $revision === 1
            ? 'KAS_KELUAR_POSTING'
            : 'KAS_KELUAR_POSTING_R' . $revision;
        $journalNumber = $revision === 1
            ? $data['no_referensi']
            : $data['no_referensi'] . '-R' . $revision;

        // 1. Prepare Jurnal Lines
        $lines = [];
        
        // Debit Side: the allocated details
        foreach ($data['details'] as $detail) {
            $lines[] = [
                'id_akun' => $detail['id_akun'],
                'keterangan' => $data['memo'] ?: 'Alokasi Dana Kas Keluar',
                'debit' => $detail['nilai'],
                'kredit' => 0,
                'nomor_dokumen' => $data['no_referensi']
            ];
        }

        // Credit Side: the source cash/bank account
        $lines[] = [
            'id_akun' => $data['id_akun_kas'],
            'keterangan' => $data['memo'] ?: ('Kas Keluar via ' . $data['nama_akun_kas']),
            'debit' => 0,
            'kredit' => $data['total_amount'],
            'nomor_dokumen' => $data['no_referensi']
        ];

        // 2. Insert Journal using Accounting_service
        $payload = [
            'nomor_jurnal' => $journalNumber,
            'tanggal_transaksi' => $data['tanggal'],
            'keterangan' => $data['memo'] ?: ('Kas Keluar ke ' . $data['penerima']),
            'journal_type' => 'CD',
            'source_module' => 'KEUANGAN',
            'source_type' => 'KAS_KELUAR',
            'source_id' => $id_kas_keluar,
            'source_no' => $data['no_referensi'],
            'posting_event' => $postingEvent,
            'lines' => $lines
        ];

        $journal_res = $this->accounting_service->create_source_journal($payload, $userId, false);
        if (!$journal_res['success']) {
            $this->db->trans_rollback();
            return $journal_res;
        }

        $id_jurnal = $journal_res['data']['id_jurnal'];
        $post_res = $this->accounting_service->post_manual_journal($id_jurnal, $userId);
        if (!$post_res['success']) {
            $this->db->trans_rollback();
            return $post_res;
        }

        // 3. Update status to POSTED
        $this->db->where('id_kas_keluar', $id_kas_keluar)->update('tbkeu_kas_keluar', [
            'status' => 'POSTED',
            'id_jurnal' => $id_jurnal,
            'updated_at' => date('Y-m-d H:i:s')
        ]);

        $this->db->trans_complete();
        return ['success' => $this->db->trans_status(), 'message' => 'Jurnal berhasil diposting.'];
    }

    public function tandai_reversal_revisi($id_kas_keluar)
    {
        if (!$this->db->field_exists('reversal_of_journal_id', 'tbkeu_jurnal')) {
            return;
        }

        $jurnalLama = $this->db
            ->select('id_jurnal')
            ->where('source_module', 'KEUANGAN')
            ->where('source_type', 'KAS_KELUAR')
            ->where('source_id', (string)$id_kas_keluar)
            ->get('tbkeu_jurnal')
            ->result_array();
        $ids = array_map('intval', array_column($jurnalLama, 'id_jurnal'));
        if (empty($ids)) {
            return;
        }

        $this->db->where('source_type', 'REVERSAL')
            ->where('source_module', 'ACCOUNTING')
            ->where_in('reversal_of_journal_id', $ids)
            ->update('tbkeu_jurnal', [
                'source_module' => 'KEUANGAN',
                'source_type' => 'KAS_KELUAR_REVISION',
                'source_id' => (string)$id_kas_keluar,
            ]);
    }

    public function simpan_dan_post($data, $details, $userId = null)
    {
        $this->db->trans_begin();
        $savedId = $this->save($data, $details, $userId);
        if (is_array($savedId) || !$savedId) {
            $this->db->trans_rollback();
            return $savedId;
        }

        $postResult = $this->post_to_journal($savedId, $userId);
        if ($postResult === false || empty($postResult['success'])) {
            $this->db->trans_rollback();
            return is_array($postResult) ? $postResult : [
                'success' => false,
                'message' => 'Jurnal kas keluar gagal diposting.'
            ];
        }

        $this->db->trans_commit();
        return $savedId;
    }

    public function delete($id)
    {
        $data = $this->get_by_id($id);
        if (!$data) return false;

        $this->db->trans_start();

        $sourceJournals = $this->db
            ->select('id_jurnal')
            ->where('source_module', 'KEUANGAN')
            ->where('source_type', 'KAS_KELUAR')
            ->where('source_id', (string)$id)
            ->get('tbkeu_jurnal')
            ->result_array();
        $journalIds = array_values(array_unique(array_map('intval', array_column($sourceJournals, 'id_jurnal'))));
        if (!empty($data['id_jurnal'])) {
            $journalIds[] = (int)$data['id_jurnal'];
            $journalIds = array_values(array_unique(array_filter($journalIds)));
        }
        $reversalIds = [];

        if (!empty($journalIds) && $this->db->field_exists('reversal_of_journal_id', 'tbkeu_jurnal')) {
            $reversals = $this->db
                ->select('id_jurnal')
                ->where_in('reversal_of_journal_id', $journalIds)
                ->get('tbkeu_jurnal')
                ->result_array();
            $reversalIds = array_values(array_unique(array_map('intval', array_column($reversals, 'id_jurnal'))));
        }

        $allJournalIds = array_values(array_unique(array_merge($journalIds, $reversalIds)));
        if (!empty($allJournalIds)) {
            $this->db->where_in('id_jurnal', $allJournalIds)->delete('tbkeu_jurnal_log');
            $this->db->where_in('id_jurnal', $allJournalIds)->delete('tbkeu_jurnal_detail');
            if (!empty($reversalIds)) {
                $this->db->where_in('id_jurnal', $reversalIds)->delete('tbkeu_jurnal');
            }
            if (!empty($journalIds)) {
                $this->db->where_in('id_jurnal', $journalIds)->delete('tbkeu_jurnal');
            }
        }

        $this->db->where('id_kas_keluar', $id)->delete('tbkeu_kas_keluar_detail');
        $this->db->where('id_kas_keluar', $id)->delete('tbkeu_kas_keluar');

        $this->db->trans_complete();
        return $this->db->trans_status();
    }

    public function terbilang($nilai)
    {
        $nilai = abs($nilai);
        $huruf = array("", "satu", "dua", "tiga", "empat", "lima", "enam", "tujuh", "delapan", "sembilan", "sepuluh", "sebelas");
        $temp = "";
        if ($nilai < 12) {
            $temp = " " . $huruf[$nilai];
        } else if ($nilai < 20) {
            $temp = $this->terbilang($nilai - 10) . " belas";
        } else if ($nilai < 100) {
            $temp = $this->terbilang((int)($nilai / 10)) . " puluh" . $this->terbilang($nilai % 10);
        } else if ($nilai < 200) {
            $temp = " seratus" . $this->terbilang($nilai - 100);
        } else if ($nilai < 1000) {
            $temp = $this->terbilang((int)($nilai / 100)) . " ratus" . $this->terbilang($nilai % 100);
        } else if ($nilai < 2000) {
            $temp = " seribu" . $this->terbilang($nilai - 1000);
        } else if ($nilai < 1000000) {
            $temp = $this->terbilang((int)($nilai / 1000)) . " ribu" . $this->terbilang($nilai % 1000);
        } else if ($nilai < 1000000000) {
            $temp = $this->terbilang((int)($nilai / 1000000)) . " juta" . $this->terbilang($nilai % 1000000);
        } else if ($nilai < 1000000000000) {
            $temp = $this->terbilang((int)($nilai / 1000000000)) . " milyar" . $this->terbilang(fmod($nilai, 1000000000));
        } else if ($nilai < 1000000000000000) {
            $temp = $this->terbilang((int)($nilai / 1000000000000)) . " trilyun" . $this->terbilang(fmod($nilai, 1000000000000));
        }
        
        $spelled = trim($temp);
        return empty($spelled) ? 'Nol' : ucwords($spelled) . ' Rupiah';
    }
}
