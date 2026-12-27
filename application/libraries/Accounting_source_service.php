<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Adapter transaksi sumber ke jurnal. Seluruh nominal dibaca ulang dari tabel
 * final; controller tidak boleh mengirim nominal buatan sendiri ke accounting.
 */
class Accounting_source_service
{
    private $CI;

    public function __construct()
    {
        $this->CI = &get_instance();
        $this->CI->load->database();
        $this->CI->load->library('Accounting_service');
    }

    public function post_sales_invoice($noFaktur, $kdDo = '', $userId = null, $postGoodsIssue = true)
    {
        $noFaktur = trim((string)$noFaktur);
        if ($noFaktur === '') {
            return $this->fail('Nomor faktur kosong.', ['SOURCE_ID_REQUIRED']);
        }

        // Faktur barang konsinyasi (kode berawalan 'K' atau 'T') tidak dijurnal saat penerbitan faktur
        if (strtoupper(substr($noFaktur, 0, 1)) === 'K') {
            return [
                'success' => true,
                'message' => 'Faktur konsinyasi tidak dijurnal otomatis saat penerbitan faktur.',
                'data' => [
                    'sales_invoice' => null,
                    'goods_issue' => null,
                    'source_id' => $noFaktur,
                    'is_consignment' => true,
                    'posted' => false
                ],
                'errors' => []
            ];
        }

        $header = $this->CI->db
            ->where('no_faktur', $noFaktur)
            ->get('tbso_faktur_penjualan')
            ->row();
        if (!$header || strtolower((string)$header->status) === 'cancelled') {
            return $this->record_failure('SALES_INVOICE', [
                'source_module' => 'SALES',
                'source_type' => 'FAKTUR_PENJUALAN',
                'source_id' => $noFaktur,
                'source_no' => $noFaktur,
            ], 'Faktur final tidak ditemukan atau sudah dibatalkan.', ['SOURCE_NOT_POSTABLE']);
        }

        // Cek jika gudang pada header faktur adalah gudang konsinyasi
        $isKonsinyasi = false;
        if (!empty($header->gudang_id)) {
            if ((int)$header->gudang_id === 13) {
                $isKonsinyasi = true;
            } else {
                $gdgRow = $this->CI->db->select('nama_gudang, tipe')->where('id_gudang', (int)$header->gudang_id)->get('tb_gudang')->row();
                if ($gdgRow && (strpos(strtolower((string)$gdgRow->nama_gudang), 'konsi') !== false || strtoupper((string)$gdgRow->tipe) === 'KONSINYASI')) {
                    $isKonsinyasi = true;
                }
            }
        }
        if ($isKonsinyasi) {
            return [
                'success' => true,
                'message' => 'Faktur konsinyasi tidak dijurnal otomatis saat penerbitan faktur.',
                'data' => [
                    'sales_invoice' => null,
                    'goods_issue' => null,
                    'source_id' => $noFaktur,
                    'is_consignment' => true,
                    'posted' => false
                ],
                'errors' => []
            ];
        }

        $items = $this->CI->db->query(
            "SELECT d.*, b.kelompok_dagang, b.is_inventori, b.kode_akun_penjualan, b.kode_akun_harga_pokok, b.kode_akun_persediaan,
                    b.hpp_average, b.hpp_fifo, b.hpp_lifo
             FROM tbso_faktur_detail d
             LEFT JOIN tbpo_barang b ON d.kd_barang = b.kode_barang
             WHERE d.id_faktur = ? AND d.no_faktur = ?",
            [(int)$header->id_faktur, $noFaktur]
        )->result();

        if (empty($items)) {
            return $this->record_failure('SALES_INVOICE', [
                'source_module' => 'SALES',
                'source_type' => 'FAKTUR_PENJUALAN',
                'source_id' => $noFaktur,
                'source_no' => $noFaktur,
            ], 'Detail atau nilai faktur final belum valid.', ['SOURCE_AMOUNT_INVALID']);
        }

        $goodsIssueKey = 'GOODS_ISSUE-FAKTUR-' . $noFaktur;
        $goodsIssueAlreadyPosted = $this->CI->db->table_exists('tbkeu_jurnal')
            && $this->CI->db->field_exists('idempotency_key', 'tbkeu_jurnal')
            && $this->CI->db->where('idempotency_key', $goodsIssueKey)->count_all_results('tbkeu_jurnal') > 0;

        // Ambil average pada tanggal faktur agar dokumen bertanggal setelahnya
        // tidak mengubah HPP transaksi ini.
        $this->CI->load->model('M_PenyesuaianBarang');
        $averageHppMap = [];
        foreach ($items as $item) {
            $itemCode = trim((string)($item->kd_barang ?? ''));
            $usesAverage = strtoupper(trim((string)($item->hpp_average ?? 'T'))) === 'T';
            $isInventory = strtoupper(trim((string)($item->is_inventori ?? 'T'))) === 'T';
            if ($itemCode === '' || !$usesAverage || !$isInventory) {
                continue;
            }

            if (!array_key_exists($itemCode, $averageHppMap)) {
                $averageHppMap[$itemCode] = (float)$this->CI->M_PenyesuaianBarang->get_item_hpp(
                    $itemCode,
                    !empty($header->gudang_id) ? (int)$header->gudang_id : null,
                    $header->tanggal_faktur ?? null
                );
            }

            if ($averageHppMap[$itemCode] > 0) {
                // Detail faktur menyimpan HPP dua angka desimal; jurnal memakai snapshot presisi yang sama.
                $item->hrg_pokok = round($averageHppMap[$itemCode], 2);
            } elseif ((float)($item->qty ?? 0) > 0
                && (float)($item->hrg_satuan ?? 0) > 0
                && (float)($item->subtotal_after_disc ?? 0) > 0) {
                return $this->record_failure('SALES_INVOICE', [
                    'source_module' => 'SALES',
                    'source_type' => 'FAKTUR_PENJUALAN',
                    'source_id' => $noFaktur,
                    'source_no' => $noFaktur,
                ], 'HPP moving average tidak ditemukan untuk barang ' . $itemCode . ' pada tanggal faktur. Posting dibatalkan agar jurnal HPP tidak bernilai nol atau memakai harga lama.', ['INVENTORY_COST_MISSING']);
            }
        }

        $kodes = [];
        foreach ($items as $item) {
            if (!empty($item->kode_akun_penjualan)) $kodes[] = $item->kode_akun_penjualan;
            if (!empty($item->kode_akun_harga_pokok)) $kodes[] = $item->kode_akun_harga_pokok;
            if (!empty($item->kode_akun_persediaan)) $kodes[] = $item->kode_akun_persediaan;
        }
        $akunMap = [];
        if (!empty($kodes)) {
            $akuns = $this->CI->db->where_in('kode_akun', array_unique($kodes))->get('tbkeu_akun')->result();
            foreach ($akuns as $a) {
                $akunMap[$a->kode_akun] = $a->id_akun;
            }
        }

        $normal_amount = 0.0;
        $normal_cogs = 0.0;
        $promo_value = 0.0;
        $taxRate = 0.0;

        $is_bkps = false;
        $groupRev = [];
        $groupCogs = [];
        $groupInv = [];
        $groupPromoCogs = [];
        $groupPromoInv = [];

        foreach ($items as $item) {
            $kelompok = (int)($item->kelompok_dagang ?? 0);
            
            $subtotal = (float)$item->subtotal_after_disc;
            $hrg_satuan = (float)($item->hrg_satuan ?? 0);

            // Item dengan harga 0 (faktur harga 0 / sampel / replacement) tidak memiliki jurnal HPP (hanya kartu stok)
            $is_zero_price = ($hrg_satuan <= 0 || $subtotal <= 0);
            $cogs = $is_zero_price ? 0.0 : ((float)$item->qty * (float)$item->hrg_pokok);
            
            $normal_amount += $subtotal;
            $normal_cogs += $cogs;
            if ((float)$item->pajak > $taxRate) {
                $taxRate = (float)$item->pajak;
            }

            if ($kelompok === 5) {
                $promo_value += $cogs;
                
                if ($cogs > 0) {
                    $id_cogs = isset($akunMap[$item->kode_akun_harga_pokok]) ? $akunMap[$item->kode_akun_harga_pokok] : 0;
                    if (!isset($groupPromoCogs[$id_cogs])) $groupPromoCogs[$id_cogs] = 0.0;
                    $groupPromoCogs[$id_cogs] += $cogs;
                    
                    $id_inv = isset($akunMap[$item->kode_akun_persediaan]) ? $akunMap[$item->kode_akun_persediaan] : 0;
                    if (!isset($groupPromoInv[$id_inv])) $groupPromoInv[$id_inv] = 0.0;
                    $groupPromoInv[$id_inv] += $cogs;
                }
            }

            if ($subtotal > 0) {
                $id_rev = isset($akunMap[$item->kode_akun_penjualan]) ? $akunMap[$item->kode_akun_penjualan] : 0;
                if (!isset($groupRev[$id_rev])) $groupRev[$id_rev] = 0.0;
                $groupRev[$id_rev] += $subtotal;
            }

            if ($kelompok !== 5) {
                if ($cogs > 0) {
                    $id_cogs = isset($akunMap[$item->kode_akun_harga_pokok]) ? $akunMap[$item->kode_akun_harga_pokok] : 0;
                    if (!isset($groupCogs[$id_cogs])) $groupCogs[$id_cogs] = 0.0;
                    $groupCogs[$id_cogs] += $cogs;
                    
                    $id_inv = isset($akunMap[$item->kode_akun_persediaan]) ? $akunMap[$item->kode_akun_persediaan] : 0;
                    if (!isset($groupInv[$id_inv])) $groupInv[$id_inv] = 0.0;
                    $groupInv[$id_inv] += $cogs;
                }
            }

            if ($kelompok > 0) {
                $group = $this->CI->db->get_where('tbkeu_kelompok_dagang', ['NOINDEX' => $kelompok])->row();
                if ($group) {
                    $desc = strtoupper(trim($group->DESKRIPSI));
                    if (strpos($desc, 'BKPS') !== false) {
                        $is_bkps = true;
                    }
                }
            }
        }

        // Jika faktur penjualan bernilai 0 (faktur dengan harga 0 / sampel / replacement):
        // Tidak perlu ada jurnal penjualan, HPP, maupun promosi; hanya tercatat mutasi fisik di kartu stok
        if ($normal_amount <= 0) {
            return [
                'success' => true,
                'message' => 'Faktur penjualan dengan harga 0 berhasil diproses tanpa pencatatan jurnal akuntansi (hanya tercatat mutasi pada kartu stok).',
                'data' => ['sales_invoice' => null, 'goods_issue' => null],
                'errors' => [],
            ];
        }

        $customerName = '';
        if (!empty($header->kd_customer)) {
            $cust = $this->CI->db->select('nama_customer')->where('kd_customer', $header->kd_customer)->get('tb_customer')->row();
            if ($cust) {
                $customerName = trim($cust->nama_customer);
            }
        }

        $base = [
            'journal_type' => 'SJ',
            'tanggal_transaksi' => $header->tanggal_faktur,
            'source_module' => 'SALES',
            'source_type' => 'FAKTUR_PENJUALAN',
            'source_id' => $noFaktur,
            'source_no' => $noFaktur,
            'scope_type' => 'WAREHOUSE',
            'scope_key' => trim((string)$header->gudang_id) !== '' ? (string)$header->gudang_id : '*',
            'tanggal_jatuh_tempo' => $header->tanggal_jatuh_tempo,
            'keterangan' => 'Penjualan, ' . $customerName,
        ];

        $is_pajak = $this->CI->db->query(
            "SELECT COUNT(*) AS count FROM tbso_faktur_detail WHERE id_faktur = ? AND kd_barang LIKE 'Q%'",
            [(int)$header->id_faktur]
        )->row()->count > 0;

        $is_promosi = $this->CI->db->query(
            "SELECT COUNT(*) AS count FROM tbso_faktur_detail WHERE id_faktur = ? AND kd_barang LIKE 'Z%'",
            [(int)$header->id_faktur]
        )->row()->count > 0;

        $is_dagangan = $this->CI->db->query(
            "SELECT COUNT(*) AS count FROM tbso_faktur_detail WHERE id_faktur = ? AND kd_barang LIKE 'A%'",
            [(int)$header->id_faktur]
        )->row()->count > 0;

        $invoice_data = null;
        if ($normal_amount > 0) {
            $amount = 0.0;
            $tax = 0.0;
            $divFactor = ($taxRate > 0) ? 1 + ($taxRate / 100) : 1;
            $sales_revenue_lines = [];
            
            foreach ($groupRev as $id_akun => $val) {
                $line_amt = round($val / $divFactor, 5);
                $amount += $line_amt;
                if ($id_akun > 0) {
                    $sales_revenue_lines[] = ['amount' => $line_amt, 'id_akun' => $id_akun];
                }
            }
            $tax = round($normal_amount - $amount, 5);

            $invoice = $this->CI->accounting_service->post_auto('SALES_INVOICE', $base + [
                'idempotency_key' => 'SALES_INVOICE-FAKTUR-' . $noFaktur,
                'amount' => $amount,
                'tax' => $tax,
                'cogs' => '0.00000',
                'is_pajak' => $is_pajak,
                'is_bkps' => $is_bkps,
                'is_promosi' => $is_promosi,
                'is_dagangan' => $is_dagangan,
                'sales_revenue_lines' => $sales_revenue_lines
            ], $userId);
            if (!$invoice['success']) {
                return $invoice;
            }
            $invoice_data = $invoice['data'];
        }

        $issue_data = null;
        if ($postGoodsIssue && $normal_cogs > 0) {
            $standard_cogs = $normal_cogs - $promo_value;
            if ($standard_cogs > 0) {
                $cogs_lines = [];
                $inventory_lines = [];
                foreach ($groupCogs as $id_akun => $val) {
                    if ($id_akun > 0) $cogs_lines[] = ['amount' => round($val, 5), 'id_akun' => $id_akun];
                }
                foreach ($groupInv as $id_akun => $val) {
                    if ($id_akun > 0) $inventory_lines[] = ['amount' => round($val, 5), 'id_akun' => $id_akun];
                }

                $issue = $this->CI->accounting_service->post_auto('GOODS_ISSUE', array_merge($base, [
                    'keterangan' => 'Penyesuaian persediaan, untuk [NOMOR_JURNAL]',
                    'idempotency_key' => 'GOODS_ISSUE-FAKTUR-' . $noFaktur,
                    'amount' => '0.00000',
                    'tax' => '0.00000',
                    'cogs' => round($standard_cogs, 5),
                    'cogs_lines' => $cogs_lines,
                    'inventory_lines' => $inventory_lines
                ]), $userId);
                if ($issue['success']) {
                    $issue_data = $issue['data'];
                } else {
                    return $issue;
                }
            }
        }

        // Post Journal for Promotional Items
        if ($promo_value > 0) {
            $this->CI->load->model('M_Journal');
            $nomor_jurnal_prm = $this->CI->M_Journal->generate_no_jurnal('promosi', 'PRM');
            
            $jurnal_prm_data = [
                'nomor_jurnal' => $nomor_jurnal_prm,
                'tanggal_transaksi' => $header->tanggal_faktur,
                'keterangan' => 'Promosi Penjualan Faktur ' . $noFaktur,
                'status' => 'POSTED',
                'source_module' => 'SALES',
                'source_type' => 'PROMOSI_PENJUALAN',
                'source_id' => $header->id_faktur,
                'source_no' => $noFaktur,
                'total_debit' => $promo_value,
                'total_kredit' => $promo_value,
                'created_by' => $userId,
                'created_at' => date('Y-m-d H:i:s'),
                'posted_by' => $userId,
                'posted_at' => date('Y-m-d H:i:s')
            ];
            
            $id_jurnal_prm = $this->CI->M_Journal->insert_jurnal_periode($jurnal_prm_data);
            if (!$id_jurnal_prm) {
                return [
                    'success' => false,
                    'message' => 'Periode fiskal promosi tidak ditemukan atau sudah CLOSED.',
                    'errors' => ['PERIOD_NOT_OPEN'],
                ];
            }

            $baris = 1;
            
            // Debit: Biaya Promosi
            foreach ($groupPromoCogs as $id_akun => $val) {
                $akun_biaya = ($id_akun > 0) ? $id_akun : 360; // fallback to 360
                $this->CI->db->insert('tbkeu_jurnal_detail', [
                    'id_jurnal' => $id_jurnal_prm,
                    'nomor_baris' => $baris++,
                    'id_akun' => $akun_biaya,
                    'keterangan' => 'Biaya Promosi Faktur ' . $noFaktur,
                    'debit' => $val,
                    'kredit' => 0
                ]);
            }
            
            // Kredit: Persediaan Barang Promosi
            foreach ($groupPromoInv as $id_akun => $val) {
                $akun_persediaan = ($id_akun > 0) ? $id_akun : 226; // fallback to 226
                $this->CI->db->insert('tbkeu_jurnal_detail', [
                    'id_jurnal' => $id_jurnal_prm,
                    'nomor_baris' => $baris++,
                    'id_akun' => $akun_persediaan,
                    'keterangan' => 'Persediaan Barang Promosi Faktur ' . $noFaktur,
                    'debit' => 0,
                    'kredit' => $val
                ]);
            }
        }

        // Simpan snapshot HPP yang sama dengan jurnal agar detail faktur,
        // ledger barang keluar, dan COGS memakai angka yang identik.
        if (!$goodsIssueAlreadyPosted && $postGoodsIssue && $this->CI->db->field_exists('hrg_pokok', 'tbso_faktur_detail')) {
            foreach ($items as $item) {
                if (strtoupper(trim((string)($item->hpp_average ?? 'T'))) !== 'T'
                    || (float)($item->hrg_pokok ?? 0) <= 0) {
                    continue;
                }
                $unitCost = (float)$item->hrg_pokok;
                $this->CI->db->where('id', (int)$item->id)->where('id_faktur', (int)$header->id_faktur)
                    ->update('tbso_faktur_detail', ['hrg_pokok' => $unitCost]);

                if ($this->CI->db->table_exists('tberp_stock_ledger')
                    && $this->CI->db->field_exists('inventory_value', 'tberp_stock_ledger')
                    && $this->CI->db->field_exists('source_detail_id', 'tberp_stock_ledger')) {
                    $this->CI->db->set('unit_cost', $unitCost);
                    $this->CI->db->set('inventory_value', 'qty * ' . $unitCost, false);
                    $this->CI->db->where('source_detail_id', (int)$item->id);
                    $this->CI->db->update('tberp_stock_ledger');
                }
            }
        }

        return [
            'success' => true,
            'message' => 'Faktur penjualan berhasil diposting.',
            'data' => ['sales_invoice' => $invoice_data, 'goods_issue' => $issue_data],
            'errors' => [],
        ];
    }

    public function post_goods_receipt($idLpb, $userId = null)
    {
        $idLpb = (int)$idLpb;
        // LPB Manual tidak mempunyai relasi PO, sehingga supplier harus dapat
        // dibaca langsung dari header LPB dengan fallback ke supplier PO.
        $hasManualSupplier = $this->CI->db->field_exists('kd_suplier', 'tb_lpb');
        $hasManualSupplierName = $this->CI->db->field_exists('nama_suplier', 'tb_lpb');
        $supplierCodeExpression = $hasManualSupplier
            ? "COALESCE(NULLIF(h.kd_suplier, ''), p.kd_suplier)"
            : 'p.kd_suplier';
        $supplierNameExpression = $hasManualSupplierName
            ? "COALESCE(NULLIF(h.nama_suplier, ''), s.nama_suplier, '')"
            : "COALESCE(s.nama_suplier, '')";

        $this->CI->db->select("h.*, {$supplierCodeExpression} AS kd_suplier_source, COALESCE(s.id_suplier, 0) AS id_supplier_source, {$supplierNameExpression} AS nama_suplier_source", false);
        $this->CI->db->from('tb_lpb h');
        $this->CI->db->join('tbpo_po p', 'p.kd_po = h.kd_po AND p.no_po = h.no_po', 'left');
        $this->CI->db->join('vw_tbpo_supplier_by_code s', "s.kd_suplier = {$supplierCodeExpression}", 'left', false);
        $this->CI->db->where('h.id_lpb', $idLpb);
        $header = $this->CI->db->get()->row();
        if (!$header) {
            return $this->fail('LPB final tidak ditemukan.', ['SOURCE_NOT_FOUND']);
        }

        // Tentukan mode pengakuan pembelian untuk LPB Konsinyasi:
        // - SAAT_TERJUAL: hanya titipan fisik, jurnal terbit di akhir saat settlement
        // - SAAT_LPB: langsung diakui pembelian dan dijurnal saat LPB datang (atau saat faktur pajak sudah ada)
        $jenisLpb = trim((string)($header->jenis_lpb ?? ''));
        $nomorLpbCheck = trim((string)($header->nomor_lpb ?? ''));
        $isConsignment = (stripos($jenisLpb, 'konsinyasi') !== false) || (strtoupper(substr($nomorLpbCheck, -1)) === 'K' && strlen($nomorLpbCheck) >= 5);
        if ($isConsignment) {
            $recognitionMode = $this->resolve_consignment_recognition_mode($header);
            if ($recognitionMode === 'SAAT_TERJUAL') {
                return [
                    'success' => true,
                    'message' => 'LPB Konsinyasi (mode pengakuan saat terjual) dilewati dari jurnal pembelian awal. Jurnal akan diterbitkan saat Penyelesaian (Settlement) setelah barang laku.',
                    'data'    => null,
                    'errors'  => []
                ];
            }
        }

        $nomorLpb = trim((string)($header->nomor_lpb ?? ''));
        $sourceNo = $nomorLpb !== '' ? $nomorLpb : trim((string)$header->no_po);
        $payload = [
            'tanggal_transaksi' => $header->tgl_sj ?: date('Y-m-d'),
            'journal_type' => 'PJ',
            'keterangan' => 'Pembelian, ' . (trim((string)$header->nama_suplier_source) !== '' ? $header->nama_suplier_source : 'Supplier'),
            'source_module' => 'LOGISTIK',
            'source_type' => 'LPB_FINAL',
            'source_id' => (string)$idLpb,
            'source_no' => $sourceNo,
            'idempotency_key' => 'GOODS_RECEIPT-LPB-' . $idLpb,
            'scope_type' => 'WAREHOUSE',
            'scope_key' => (string)$header->gudang_id,
            'id_supplier' => (int)($header->id_supplier_source ?? 0),
            'id_gudang' => (int)$header->gudang_id,
        ];

        if ($nomorLpb === '') {
            return $this->record_failure(
                'GOODS_RECEIPT',
                $payload,
                'Nomor LPB belum tersedia. Jurnal pembelian hanya terbit setelah nomor LPB final terbentuk.',
                ['LPB_NUMBER_REQUIRED']
            );
        }

        $totals = $this->CI->db->query(
            "SELECT COUNT(*) AS line_count,
                    SUM(CASE WHEN COALESCE(b.kelompok_posting, '') NOT IN ('2', '3') THEN 1 ELSE 0 END) AS unsupported_count,
                    SUM(CASE
                        WHEN COALESCE(NULLIF(d.total_harga, 0), 0) <= 0
                         AND COALESCE(
                            NULLIF(d.harga_satuan, 0),
                            NULLIF(pp.harga_satuan_kecil_exclude, 0),
                            NULLIF(pp.harga_satuan_exclude, 0)
                         ) IS NULL
                        THEN 1 ELSE 0
                    END) AS unresolved_count,
                    COALESCE(SUM(CASE WHEN b.kelompok_posting = '2' THEN
                        COALESCE(
                            NULLIF(d.total_harga, 0),
                            d.qty_diterima * COALESCE(NULLIF(d.harga_satuan, 0), NULLIF(pp.harga_satuan_kecil_exclude, 0), NULLIF(pp.harga_satuan_exclude, 0), 0)
                        )
                    ELSE 0 END), 0) AS amount_bkp,
                    COALESCE(SUM(CASE WHEN b.kelompok_posting = '2' THEN
                        CASE
                            WHEN LOWER(COALESCE(NULLIF(TRIM(pp.keterangan_harga_ppn), ''), 'exclude')) = 'include'
                             AND COALESCE(NULLIF(pp.harga_satuan_kecil, 0), NULLIF(pp.hrg_satuan, 0)) IS NOT NULL
                            THEN d.qty_diterima * COALESCE(NULLIF(pp.harga_satuan_kecil, 0), NULLIF(pp.hrg_satuan, 0))
                            ELSE COALESCE(
                                NULLIF(d.total_harga, 0),
                                d.qty_diterima * COALESCE(NULLIF(d.harga_satuan, 0), NULLIF(pp.harga_satuan_kecil_exclude, 0), NULLIF(pp.harga_satuan_exclude, 0), 0)
                            ) * 1.11
                        END
                    ELSE 0 END), 0) AS gross_bkp,
                    COALESCE(SUM(CASE WHEN b.kelompok_posting = '3' THEN
                        COALESCE(
                            NULLIF(d.total_harga, 0),
                            d.qty_diterima * COALESCE(NULLIF(d.harga_satuan, 0), NULLIF(pp.harga_satuan_kecil_exclude, 0), NULLIF(pp.harga_satuan_exclude, 0), 0)
                        )
                    ELSE 0 END), 0) AS amount_bkps
             FROM tb_lpb h
             INNER JOIN tb_lpb_detail d ON d.id_lpb = h.id_lpb
             LEFT JOIN tbpo_detail_po pp
               ON pp.no_po = h.no_po
              AND pp.kd_po = h.kd_po
              AND pp.kd_barang = d.kd_barang
             LEFT JOIN (
                SELECT kode_barang,
                    CASE
                        WHEN COUNT(DISTINCT NULLIF(NULLIF(UPPER(TRIM(kelompok_dagang)), 'NULL'), '')) = 1
                         AND MAX(NULLIF(NULLIF(UPPER(TRIM(kelompok_dagang)), 'NULL'), '')) IN ('2', '3')
                        THEN MAX(NULLIF(NULLIF(UPPER(TRIM(kelompok_dagang)), 'NULL'), ''))
                        WHEN COUNT(DISTINCT NULLIF(NULLIF(UPPER(TRIM(kelompok_dagang)), 'NULL'), '')) = 0
                         AND COUNT(DISTINCT CASE
                            WHEN NULLIF(NULLIF(UPPER(TRIM(kelompok_barang)), 'NULL'), '') IN ('2', '3')
                            THEN NULLIF(NULLIF(UPPER(TRIM(kelompok_barang)), 'NULL'), '')
                            ELSE NULL
                         END) = 1
                        THEN MAX(CASE
                            WHEN NULLIF(NULLIF(UPPER(TRIM(kelompok_barang)), 'NULL'), '') IN ('2', '3')
                            THEN NULLIF(NULLIF(UPPER(TRIM(kelompok_barang)), 'NULL'), '')
                            ELSE NULL
                        END)
                        ELSE NULL
                    END AS kelompok_posting
                FROM tbpo_barang
                GROUP BY kode_barang
             ) b ON b.kode_barang = d.kd_barang
             WHERE h.id_lpb = ?",
            [$idLpb]
        )->row();

        if (!$totals || (int)$totals->line_count < 1 || (int)$totals->unresolved_count > 0) {
            return $this->record_failure(
                'GOODS_RECEIPT',
                $payload,
                'Harga perolehan LPB belum tersedia untuk seluruh detail. Lengkapi harga dari PO/detail LPB sebelum retry.',
                ['LPB_COST_UNRESOLVED']
            );
        }

        if ((int)$totals->unsupported_count > 0) {
            return $this->record_failure(
                'GOODS_RECEIPT',
                $payload,
                'Kelompok dagang LPB belum masuk rule hardcode pembelian. Saat ini hanya kelompok dagang 2 BKP dan 3 BKPS.',
                ['LPB_PURCHASE_GROUP_UNSUPPORTED']
            );
        }

        // Nominal disimpan dengan presisi database empat desimal. Pembulatan dua
        // desimal hanya menjadi tanggung jawab tampilan jurnal.
        $grossBkp = $this->money($totals->gross_bkp ?? 0);
        $amountBkp = bcdiv($grossBkp, '1.11', 4);
        $vatBkp = bcdiv(bcmul($grossBkp, '11', 4), '111', 4);
        $amountBkps = $this->money($totals->amount_bkps ?? 0);
        // Kredit mengikuti jumlah detail debit agar jurnal tetap seimbang sampai
        // empat desimal, termasuk selisih truncation sebesar 0,0001.
        $totalPayable = bcadd(bcadd($amountBkp, $vatBkp, 4), $amountBkps, 4);

        if (bccomp($totalPayable, '0', 4) <= 0) {
            return $this->record_failure(
                'GOODS_RECEIPT',
                $payload,
                'Nilai LPB pembelian tidak valid untuk diposting.',
                ['LPB_AMOUNT_INVALID']
            );
        }

        $lines = [];
        if (bccomp($amountBkp, '0', 4) === 1) {
            $lines[] = $this->purchase_line_by_code('14010', 'Persediaan # 1', $amountBkp, '0.0000', $payload);
            $lines[] = $this->purchase_line_by_code('13017', 'Q PPN M Ymh Diterima', $vatBkp, '0.0000', $payload);
        }
        if (bccomp($amountBkps, '0', 4) === 1) {
            $lines[] = $this->purchase_line_by_code('14011', 'Q Persediaan Brg Dagangan BKPS', $amountBkps, '0.0000', $payload);
        }
        $lines[] = $this->purchase_line_by_code('21098', 'Hutang Usaha', '0.0000', $totalPayable, $payload);

        foreach ($lines as $line) {
            if (empty($line['id_akun'])) {
                return $this->record_failure(
                    'GOODS_RECEIPT',
                    $payload,
                    'Akun hardcode jurnal pembelian LPB belum valid di Chart of Accounts.',
                    ['LPB_PURCHASE_ACCOUNT_NOT_FOUND']
                );
            }
        }

        $payload['amount'] = bcadd($amountBkp, $amountBkps, 4);
        $payload['tax'] = $vatBkp;
        $payload['cogs'] = '0.0000';
        $payload['lines'] = $lines;

        $receiptJournalAlreadyPosted = $this->CI->db->table_exists('tbkeu_jurnal')
            && $this->CI->db->field_exists('idempotency_key', 'tbkeu_jurnal')
            && $this->CI->db->where('idempotency_key', $payload['idempotency_key'])->count_all_results('tbkeu_jurnal') > 0;
        $result = $this->CI->accounting_service->post_auto('GOODS_RECEIPT', $payload, $userId);
        if (!$receiptJournalAlreadyPosted
            && !empty($result['success'])
            && $this->CI->db->table_exists('tberp_stock_ledger')
            && $this->CI->db->field_exists('source_detail_id', 'tberp_stock_ledger')) {
            $receiptLines = $this->CI->db->query(
                "SELECT d.id_detail_lpb, d.qty_diterima,
                        COALESCE(NULLIF(d.harga_satuan, 0),
                            (SELECT NULLIF(pp.harga_satuan_kecil_exclude, 0)
                             FROM tbpo_detail_po pp
                             WHERE pp.no_po = h.no_po AND pp.kd_po = h.kd_po AND pp.kd_barang = d.kd_barang
                             ORDER BY pp.id_det_po DESC LIMIT 1),
                            (SELECT NULLIF(pp.harga_satuan_exclude, 0)
                             FROM tbpo_detail_po pp
                             WHERE pp.no_po = h.no_po AND pp.kd_po = h.kd_po AND pp.kd_barang = d.kd_barang
                             ORDER BY pp.id_det_po DESC LIMIT 1), 0) AS unit_cost
                 FROM tb_lpb h
                 JOIN tb_lpb_detail d ON d.id_lpb = h.id_lpb
                 WHERE h.id_lpb = ?",
                [$idLpb]
            )->result_array();
            foreach ($receiptLines as $line) {
                $unitCost = (float)($line['unit_cost'] ?? 0);
                $this->CI->db->set('unit_cost', $unitCost);
                $this->CI->db->set('inventory_value', 'qty * ' . $unitCost, false);
                $this->CI->db->where('source_detail_id', (int)$line['id_detail_lpb']);
                $this->CI->db->where('tipe', 'IN');
                $this->CI->db->update('tberp_stock_ledger');
            }
        }
        return $result;
    }

    /**
     * Menentukan mode pengakuan pembelian untuk LPB konsinyasi (SAAT_LPB atau SAAT_TERJUAL)
     * berdasarkan keberadaan faktur pajak pada LPB atau pengaturan di tbpo_suplier.
     */
    private function resolve_consignment_recognition_mode($header)
    {
        $kodeFakturPajak = trim((string)($header->kode_faktur_pajak ?? ''));
        $hasTaxInvoice = ($kodeFakturPajak !== '' && $kodeFakturPajak !== '-');

        // Jika faktur pajak sudah ada pada LPB, pembelian wajib diakui saat LPB
        if ($hasTaxInvoice) {
            return 'SAAT_LPB';
        }

        $kdSuplier = trim((string)($header->kd_suplier_source ?? ''));
        if ($kdSuplier !== '' && $this->CI->db->field_exists('pengakuan_konsinyasi', 'tbpo_suplier')) {
            $sup = $this->CI->db
                ->select('pengakuan_konsinyasi')
                ->where('kd_suplier', $kdSuplier)
                ->get('tbpo_suplier')
                ->row();
            if ($sup && in_array($sup->pengakuan_konsinyasi, ['SAAT_LPB', 'SAAT_TERJUAL'], true)) {
                return $sup->pengakuan_konsinyasi;
            }
        }

        return 'SAAT_LPB';
    }

    /**
     * Mengambil id_jurnal dari berbagai kemungkinan struktur respons accounting_service.
     */
    private function extract_journal_id_from_result(array $result)
    {
        if (empty($result['data'])) {
            return 0;
        }
        $data = $result['data'];
        if (is_array($data)) {
            if (!empty($data['id_jurnal'])) {
                return (int)$data['id_jurnal'];
            }
            if (!empty($data['journal'])) {
                $j = $data['journal'];
                return is_object($j) ? (int)($j->id_jurnal ?? 0) : (int)($j['id_jurnal'] ?? 0);
            }
        } elseif (is_object($data)) {
            return (int)($data->id_jurnal ?? 0);
        }
        return 0;
    }

    public function post_consignment_settlement($idSettlement, $userId = null)
    {
        $idSettlement = (int)$idSettlement;
        $settlement = $this->CI->db
            ->where('id_settlement', $idSettlement)
            ->get('tb_konsinyasi_settlement')
            ->row();

        if (!$settlement) {
            return $this->fail('Data settlement konsinyasi tidak ditemukan.', ['SOURCE_NOT_FOUND']);
        }

        $sourceNo = trim((string)$settlement->no_settlement);
        $totalTagihan = $this->money($settlement->total_tagihan_beli);
        $subtotalBeli = $this->money($settlement->subtotal_beli);
        $nilaiPpn = $this->money($settlement->nilai_ppn);

        if (bccomp($totalTagihan, '0', 4) <= 0) {
            return $this->fail('Nilai tagihan pembelian konsinyasi tidak boleh 0.', ['AMOUNT_INVALID']);
        }

        $supRow = $this->CI->db
            ->select('id_suplier')
            ->where('kd_suplier', $settlement->kd_suplier)
            ->get('tbpo_suplier')
            ->row();
        $idSupplier = $supRow ? (int)$supRow->id_suplier : 0;

        // Tanggal jurnal pembelian konsinyasi mengikuti tanggal barang masuk pada
        // LPB asal, bukan tanggal invoice supplier yang diinput saat settlement.
        $lpbRow = null;
        if (!empty($settlement->id_lpb_asal)) {
            $lpbRow = $this->CI->db
                ->select('id_lpb, nomor_lpb, tgl_sj, input_at')
                ->where('id_lpb', (int)$settlement->id_lpb_asal)
                ->get('tb_lpb')
                ->row();
        }
        if (!$lpbRow && !empty($settlement->nomor_lpb_asal)) {
            $lpbRow = $this->CI->db
                ->select('id_lpb, nomor_lpb, tgl_sj, input_at')
                ->where('nomor_lpb', $settlement->nomor_lpb_asal)
                ->get('tb_lpb')
                ->row();
        }
        if (!$lpbRow) {
            $this->CI->db
                ->select('h.id_lpb, h.nomor_lpb, h.tgl_sj, h.input_at')
                ->from('tb_lpb h')
                ->join('tb_lpb_detail d', 'd.id_lpb = h.id_lpb', 'inner')
                ->where('h.gudang_id', (int)$settlement->gudang_id)
                ->where('d.kd_barang', $settlement->kd_barang);
            if (!empty($settlement->no_lot)) {
                $this->CI->db->where('d.no_lot', $settlement->no_lot);
            }
            $lpbRow = $this->CI->db
                ->order_by('h.id_lpb', 'DESC')
                ->limit(1)
                ->get()
                ->row();
        }

        $tanggalLpb = '';
        if ($lpbRow && !empty($lpbRow->tgl_sj) && $lpbRow->tgl_sj !== '0000-00-00') {
            $tanggalLpb = $lpbRow->tgl_sj;
        } elseif ($lpbRow && !empty($lpbRow->input_at)) {
            $tanggalLpb = date('Y-m-d', strtotime($lpbRow->input_at));
        }

        if ($tanggalLpb === '') {
            return $this->record_failure(
                'CONSIGNMENT_SETTLEMENT',
                ['source_id' => (string)$idSettlement, 'source_no' => $sourceNo],
                'Tanggal LPB asal konsinyasi tidak ditemukan. Lengkapi relasi LPB sebelum posting jurnal.',
                ['CONSIGNMENT_LPB_DATE_NOT_FOUND']
            );
        }

        $referensiNo = ($lpbRow && !empty($lpbRow->nomor_lpb))
            ? trim((string)$lpbRow->nomor_lpb)
            : (trim((string)($settlement->nomor_lpb_asal ?? '')) ?: $sourceNo);

        $payload = [
            'tanggal_transaksi' => $tanggalLpb,
            'journal_type'      => 'PJ',
            'keterangan'        => 'Pembelian Konsinyasi: ' . $settlement->nama_barang . ' (' . (float)$settlement->qty_net . ' ' . $settlement->satuan . '), Supplier: ' . $settlement->nama_suplier . ' [Inv: ' . ($settlement->no_invoice_supplier ?: '-') . ']',
            'source_module'     => 'PURCHASING',
            'source_type'       => 'CONSIGNMENT_SETTLEMENT',
            'source_id'         => (string)$idSettlement,
            'source_no'         => $referensiNo,
            'idempotency_key'   => 'CONSIGNMENT_SETTLEMENT-' . $idSettlement,
            'scope_type'        => 'WAREHOUSE',
            'scope_key'         => (string)$settlement->gudang_id,
            'id_supplier'       => $idSupplier,
            'id_gudang'         => (int)$settlement->gudang_id,
        ];

        $lines = [];
        // Pengakuan tagihan supplier konsinyasi menggunakan akun pembelian yang
        // sama dengan LPB reguler. Perbedaannya hanya pada waktu/event posting.
        $lines[] = $this->purchase_line_by_code('14010', 'Persediaan # 1', $subtotalBeli, '0.0000', $payload);

        if (bccomp($nilaiPpn, '0', 4) === 1) {
            $lines[] = $this->purchase_line_by_code('13017', 'Q PPN M Ymh Diterima', $nilaiPpn, '0.0000', $payload);
        }

        $lines[] = $this->purchase_line_by_code('21098', 'Hutang Usaha', '0.0000', $totalTagihan, $payload);

        foreach ($lines as $line) {
            if (empty($line['id_akun'])) {
                return $this->record_failure(
                    'CONSIGNMENT_SETTLEMENT',
                    $payload,
                    'Akun jurnal pembelian konsinyasi belum valid di Chart of Accounts.',
                    ['CONSIGNMENT_ACCOUNT_NOT_FOUND']
                );
            }
        }

        $payload['amount'] = $subtotalBeli;
        $payload['tax'] = $nilaiPpn;
        $payload['cogs'] = '0.0000';
        $payload['lines'] = $lines;

        return $this->CI->accounting_service->post_auto('CONSIGNMENT_SETTLEMENT', $payload, $userId);
    }

    private function purchase_line_by_code($kodeAkun, $label, $debit, $kredit, $payload)
    {
        return [
            'id_akun' => $this->account_id_by_code($kodeAkun),
            'keterangan' => $label,
            'debit' => $this->money($debit),
            'kredit' => $this->money($kredit),
            'id_customer' => 0,
            'id_supplier' => (int)($payload['id_supplier'] ?? 0),
            'id_barang' => 0,
            'id_gudang' => (int)($payload['id_gudang'] ?? 0),
            'id_departemen' => 0,
            'tanggal_jatuh_tempo' => '',
            'nomor_dokumen' => trim((string)($payload['source_no'] ?? '')),
        ];
    }

    private function account_id_by_code($kodeAkun)
    {
        $row = $this->CI->db
            ->select('id_akun')
            ->where('kode_akun', trim((string)$kodeAkun))
            ->get('tbkeu_akun')
            ->row();

        return $row ? (int)$row->id_akun : 0;
    }

    private function money($value)
    {
        $value = trim((string)$value);
        if ($value === '') {
            return '0.0000';
        }

        $value = str_replace(' ', '', $value);
        if (strpos($value, ',') !== false && strpos($value, '.') !== false) {
            if (strrpos($value, ',') > strrpos($value, '.')) {
                $value = str_replace('.', '', $value);
                $value = str_replace(',', '.', $value);
            } else {
                $value = str_replace(',', '', $value);
            }
        } elseif (strpos($value, ',') !== false) {
            $value = str_replace(',', '.', $value);
        }

        if (!preg_match('/^-?\d+(?:\.\d+)?$/', $value)) {
            return '0.0000';
        }

        return bcadd($value, '0', 4);
    }

    private function record_failure($event, $payload, $message, $errors)
    {
        $this->CI->accounting_service->capture_posting_exception($event, $payload, $message, $errors);
        return $this->fail($message, $errors);
    }

    private function fail($message, $errors)
    {
        return ['success' => false, 'message' => $message, 'data' => null, 'errors' => $errors];
    }
}
