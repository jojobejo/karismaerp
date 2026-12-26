<!-- views/content/sales/faktur_form.php -->
<style>
    .faktur-items-table-wrap {
        max-width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        overscroll-behavior-x: contain;
        touch-action: pan-x pan-y;
    }
    #tblItem {
        min-width: 880px;
    }
    @media (max-width: 575.98px) {
        #btnSimpanFaktur {
            width: 100%;
        }
    }
</style>
<?php
$jobdesk = strtoupper((string)$this->session->userdata('jobdesk'));
$is_admin_sc_context = !empty($is_admin_sc_context)
    || in_array($jobdesk, ['ADMINSC', 'ADMSC', 'ADMIN SALES COUNTER', 'MT ADMIN SALES COUNTER', 'SALESCOUNTER'], true);
$so_rute = trim((string)($so['kd_rute'] ?? ($so['customer_kd_rute'] ?? '')));
$faktur_back_url = $is_admin_sc_context
    ? base_url('sales_order/admin_sc' . ($so_rute !== '' ? '?rute=' . rawurlencode($so_rute) : ''))
    : base_url('sales_order/detail/' . $so['id_so']);
?>
<body class="hold-transition sidebar-mini sidebar-collapse sales-modern-page">
<div class="wrapper">

    <div class="preloader flex-column justify-content-center align-items-center">
        <img class="animation__shake" src="<?= base_url('assets/images/Karisma.png') ?>"
             alt="Logo" height="150" width="300">
    </div>

    <?php $this->load->view('partial/main/navbar') ?>
    <?php $this->load->view('partial/main/sidebar') ?>
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-file-invoice-dollar mr-2"></i>
                        Buat Faktur Penjualan
                    </h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>">Home</a></li>
                        <?php if ($is_admin_sc_context): ?>
                            <li class="breadcrumb-item"><a href="<?= base_url('sales_order/admin_sc') ?>">Admin SC</a></li>
                            <?php if ($so_rute !== ''): ?>
                                <li class="breadcrumb-item">
                                    <a href="<?= base_url('sales_order/admin_sc?rute=' . rawurlencode($so_rute)) ?>">
                                        Rute <?= htmlspecialchars($so_rute) ?>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <li class="breadcrumb-item">
                                <a href="<?= base_url('sales_order/admin_sc/pilih_barang/' . $so['id_so']) ?>">
                                    Pilih Barang
                                </a>
                            </li>
                        <?php else: ?>
                            <li class="breadcrumb-item"><a href="<?= base_url('sales_order') ?>">Sales Order</a></li>
                            <li class="breadcrumb-item">
                                <a href="<?= base_url('sales_order/detail/' . $so['id_so']) ?>">
                                    <?= htmlspecialchars($so['no_so']) ?>
                                </a>
                            </li>
                        <?php endif; ?>
                        <?php if ($is_admin_sc_context): ?>
                            <li class="breadcrumb-item"><?= htmlspecialchars($so['no_so']) ?></li>
                        <?php endif; ?>
                        <li class="breadcrumb-item active">Buat Faktur</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">

            <!-- Flash -->
            <?php if ($msg = $this->session->flashdata('error')): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?= $msg ?>
                    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                </div>
            <?php endif; ?>

            <!-- Info SO -->
            <div class="alert alert-info mb-3">
                <i class="fas fa-info-circle mr-1"></i>
                Membuat Faktur Penjualan dari SO <strong><?= htmlspecialchars($so['no_so']) ?></strong>
                &mdash; Customer: <strong><?= htmlspecialchars($so['customer_name']) ?></strong>
                &mdash; SO dibuat: <strong><?= !empty($so['create_at']) ? date('d/m/Y H:i', strtotime($so['create_at'])) : '-' ?></strong>
                Jenis faktur:
                <strong>
                    <?= (($tax_rate ?? 0) > 0) ? 'Pajak 11% (BKP / Kode Barang Q Non Benih)' : 'Non Pajak' ?>
                    <?php if (!empty($so['is_faktur_z'])): ?>
                        (Faktur Z)
                    <?php endif; ?>
                    <?php if (!empty($is_konsinyasi)): ?>
                        <span class="badge badge-warning text-dark ml-1"><i class="fas fa-boxes mr-1"></i>Gudang Konsinyasi</span>
                    <?php endif; ?>
                </strong>.
                Rute / Regional: <strong><?= !empty($so['customer_kd_rute']) ? htmlspecialchars($so['customer_kd_rute']) : '<span class="text-muted">-</span>' ?></strong>
            </div>

            <form action="<?= base_url('sales_order/simpan_faktur/' . $so['id_so']) ?>" method="post"
                  id="formFaktur">
                <input type="hidden" name="tax_mode" value="<?= htmlspecialchars($tax_mode ?? 'non_pajak') ?>">
                <?php if ($is_admin_sc_context): ?>
                    <input type="hidden" name="return_context" value="admin_sc">
                <?php endif; ?>

                <div class="row">
                    <!-- Kolom kiri: header faktur -->
                    <div class="col-md-4">
                        <div class="card card-outline card-primary">
                            <div class="card-header">
                                <h3 class="card-title">Header Faktur</h3>
                            </div>
                            <div class="card-body">
                                <div class="form-group">
                                    <label>No. Faktur <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="no_faktur"
                                           value="<?= htmlspecialchars($no_faktur) ?>" readonly>
                                    <?php if (!empty($so['is_faktur_z'])): ?>
                                        <small class="text-info">
                                             <i class="fas fa-check-circle mr-1"></i>Mode Faktur Z dari Sales Order.
                                        </small>
                                    <?php endif; ?>
                                    <?php if (!empty($is_konsinyasi)): ?>
                                        <small class="text-warning font-weight-bold d-block mt-1">
                                            <i class="fas fa-info-circle mr-1"></i>Faktur Barang Konsinyasi (Kode Awalan <b>K</b> &bull; Tidak Terjurnal Otomatis).
                                        </small>
                                    <?php endif; ?>
                                </div>
                                <div class="form-group">
                                    <label>Tanggal Faktur <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" name="tanggal_faktur"
                                           id="tanggalFaktur"
                                           value="<?= date('Y-m-d') ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Tempo <span class="text-danger">*</span></label>
                                    <?php
                                    $selected_tempo = isset($faktur_tempo) ? (int)$faktur_tempo : 0;
                                    $tempo_options  = [0, 30, 60, 90];
                                    if (!in_array($selected_tempo, $tempo_options, true)) {
                                        $tempo_options[] = $selected_tempo;
                                        sort($tempo_options);
                                    }
                                    ?>
                                    <select class="form-control" name="jtempo" id="jtempo" required <?= !empty($is_test_market) ? 'disabled' : '' ?>>
                                        <?php foreach ($tempo_options as $opt_tempo): ?>
                                            <option value="<?= $opt_tempo ?>" <?= (!empty($is_test_market) ? $opt_tempo === 0 : $selected_tempo === $opt_tempo) ? 'selected' : '' ?>><?= $opt_tempo ?> Hari</option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if (!empty($is_test_market)): ?>
                                        <input type="hidden" name="jtempo" value="0">
                                        <small class="text-info"><i class="fas fa-info-circle mr-1"></i>Tempo barang Test Market otomatis 0 hari.</small>
                                    <?php endif; ?>
                                </div>
                                <div class="form-group">
                                    <label>Tgl Jatuh Tempo <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" name="tanggal_jatuh_tempo"
                                           id="tanggalJatuhTempo"
                                           value="<?= date('Y-m-d') ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Salesman</label>
                                    <?php
                                    $salesman_value = trim((string)($so['create_by'] ?? ''));
                                    ?>
                                    <input type="text" class="form-control" name="salesman"
                                           value="<?= htmlspecialchars($salesman_value, ENT_QUOTES, 'UTF-8') ?>"
                                           placeholder="Nama salesman" readonly>
                                    <small class="text-muted">Mengikuti pembuat Sales Order.</small>
                                </div>

                                <div class="form-group">
                                    <label>Cara Pembayaran</label>
                                    <?php
                                    $cp_labels = ['cash' => 'Cash', 'transfer' => 'Transfer', 'bg' => 'BG', 'tempo' => 'Tempo'];
                                    $cp_key    = strtolower(trim((string)($so['cara_pembayaran'] ?? 'cash')));
                                    $cp_label  = $cp_labels[$cp_key] ?? ucfirst($cp_key);
                                    ?>
                                    <input type="text" class="form-control" value="<?= htmlspecialchars($cp_label) ?>" readonly>
                                    <input type="hidden" name="cara_pembayaran" value="<?= htmlspecialchars($cp_key, ENT_QUOTES, 'UTF-8') ?>">
                                    <small class="text-muted">Mengikuti cara pembayaran Sales Order.</small>
                                </div>

                                <div class="form-group">
                                    <label>Catatan</label>
                                    <textarea class="form-control" name="catatan" rows="3"
                                              placeholder="Catatan pengiriman (opsional)..."></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Kolom kanan: item -->
                    <div class="col-md-8">
                        <div class="card card-outline card-success">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-boxes mr-1"></i>
                                    Item - Qty Faktur Otomatis
                                </h3>
                            </div>
                            <div class="card-body p-0">
                                <div class="faktur-items-table-wrap">
                                <table class="table table-bordered table-sm mb-0" id="tblItem">
                                    <thead class="thead-light">
                                        <tr>
                                            <th width="35%">Barang</th>
                                            <th>Lot / Exp</th>
                                            <th class="text-right">Qty Faktur</th>
                                            <th class="text-right">Harga Satuan</th>
                                            <th class="text-right">Subtotal</th>
                                            <th class="text-center" width="8%">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($details as $i => $d):
                                            $outstanding = (float)($d['qty_available_faktur'] ?? ((float)$d['qty'] - (float)$d['qty_faktur']));
                                            $isi         = max(1, (int)($d['isi_per_box'] ?? 1));
                                            $out_box     = floor($outstanding / $isi);
                                            $out_pcs     = fmod($outstanding, $isi);
                                        ?>
                                        <tr>
                                            <!-- Hidden fields -->
                                            <input type="hidden" name="id_so_detail[]"  value="<?= $d['id_so_detail'] ?>">
                                            <input type="hidden" name="kd_barang[]"      value="<?= htmlspecialchars($d['kd_barang']) ?>">
                                            <input type="hidden" name="nama_barang[]"    value="<?= htmlspecialchars($d['nama_barang']) ?>">
                                            <input type="hidden" name="no_lot[]"         value="<?= htmlspecialchars($d['no_lot'] ?? '') ?>">
                                            <input type="hidden" name="expired_date[]"   value="<?= htmlspecialchars($d['expired_date'] ?? '') ?>">
                                            <input type="hidden" name="isi_per_box[]"    value="<?= $isi ?>">
                                            <input type="hidden" name="satuan[]"         value="<?= htmlspecialchars($d['satuan'] ?? '') ?>">
                                            <input type="hidden" name="hrg_pokok[]"      value="<?= $d['hrg_pokok'] ?>">
                                            <input type="hidden" name="disc[]"           value="<?= $d['disc'] ?>">
                                            <input type="hidden" name="pajak[]"          value="<?= (float)($d['pajak'] ?? 0) ?>">
                                            <input type="hidden" name="berat_gram[]"     value="<?= $d['berat_gram'] ?>">
                                            <input type="hidden" name="kubikasi_m3[]"    value="<?= $d['kubikasi_m3'] ?>">
                                            <input type="hidden" name="qty_faktur[]"     class="qty-faktur"
                                                   value="<?= $outstanding ?>"
                                                   data-harga="<?= $d['hrg_satuan'] ?>"
                                                   data-disc="<?= $d['disc'] ?>"
                                                   data-pajak="<?= $d['pajak'] ?? 0 ?>"
                                                   data-row="<?= $i ?>"
                                                   data-isi="<?= $isi ?>"
                                                   data-outstanding="<?= $outstanding ?>">

                                            <td>
                                                <strong><?= htmlspecialchars($d['nama_barang']) ?></strong>
                                                <br><small class="text-muted"><?= htmlspecialchars($d['kd_barang']) ?></small>
                                            </td>
                                            <td>
                                                <small>
                                                    <?php if (!empty($d['no_lot'])): ?>
                                                        Lot: <code><?= htmlspecialchars($d['no_lot']) ?></code><br>
                                                    <?php endif; ?>
                                                    Exp: <?= !empty($d['expired_date']) ? date('d/m/Y', strtotime($d['expired_date'])) : '-' ?>
                                                </small>
                                            </td>
                                            <td class="text-right">
                                                <strong class="text-danger">
                                                    <?= $out_box > 0 ? $out_box . ' box' : '' ?>
                                                    <?= $out_pcs > 0 ? ($out_box > 0 ? '+ ' : '') . (int)$out_pcs . ' pcs' : '' ?>
                                                    <?php if ($out_box == 0 && $out_pcs == 0): ?>
                                                        <span class="text-muted"><?= number_format($outstanding) ?> pcs</span>
                                                    <?php endif; ?>
                                                </strong>
                                                <br>
                                                <small class="text-muted"><?= number_format($outstanding) ?> pcs</small>
                                                <input type="hidden" class="max-outstanding" value="<?= $outstanding ?>">
                                            </td>
                                            <td class="text-right" style="min-width:150px;">
                                                <?php
                                                    $is_below_pl = !empty($d['is_below_pricelist']);
                                                    $harga_pl = isset($d['harga_pricelist']) ? (float)$d['harga_pricelist'] : 0.0;
                                                ?>
                                                <input type="hidden"
                                                       class="harga-satuan-input"
                                                       name="hrg_satuan[]"
                                                       value="<?= (float)$d['hrg_satuan'] ?>"
                                                       data-row="<?= $i ?>"
                                                       data-pricelist="<?= $harga_pl ?>">
                                                <div class="d-flex align-items-center justify-content-end">
                                                    <span class="harga-satuan-text mr-2 <?= $is_below_pl ? 'text-danger font-weight-bold' : '' ?>" data-row="<?= $i ?>">
                                                        Rp <?= number_format($d['hrg_satuan'], 0, ',', '.') ?>
                                                    </span>
                                                    <button type="button"
                                                            class="btn btn-sm btn-outline-primary btn-edit-harga"
                                                            data-row="<?= $i ?>"
                                                            data-detail="<?= (int)$d['id_so_detail'] ?>"
                                                            data-barang="<?= htmlspecialchars($d['nama_barang'], ENT_QUOTES, 'UTF-8') ?>">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                </div>
                                                <small class="text-danger font-weight-bold text-right pricelist-below-label <?= $is_below_pl ? 'd-block' : 'd-none' ?>" data-row="<?= $i ?>">
                                                    <i class="fas fa-exclamation-circle mr-1"></i>Di bawah pricelist<?= $harga_pl > 0 ? ' (Rp ' . number_format($harga_pl, 0, ',', '.') . ')' : '' ?>
                                                </small>
                                                <?php if ($harga_pl > 0): ?>
                                                    <small class="text-muted text-right pricelist-ref-label <?= $is_below_pl ? 'd-none' : 'd-block' ?>" data-row="<?= $i ?>">
                                                        PL: Rp <?= number_format($harga_pl, 0, ',', '.') ?>
                                                    </small>
                                                <?php endif; ?>
                                                <?php if (!empty($d['hrg_awal_so']) && !empty($is_faktur_z)): ?>
                                                    <small class="text-muted d-block text-right" style="text-decoration: line-through; font-size: 10.5px;">
                                                        Semula: Rp <?= number_format($d['hrg_awal_so'], 0, ',', '.') ?>
                                                    </small>
                                                    <span class="badge badge-warning text-dark float-right mt-1" style="font-size: 10px;">
                                                        <i class="fas fa-tag mr-1"></i>Potongan 20% (Faktur Z)
                                                    </span>
                                                <?php endif; ?>
                                                <?php if ($d['disc'] > 0): ?>
                                                    <br><small class="text-danger">disc <?= $d['disc'] ?>%</small>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-right subtotal" data-row="<?= $i ?>">
                                                Rp 0
                                            </td>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-sm btn-danger btn-remove-item" title="Hapus Item">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot class="thead-light">
                                        <tr>
                                            <th colspan="5" class="text-right">Total Nilai Faktur:</th>
                                            <th class="text-right" id="totalNilaiFaktur">Rp 0</th>
                                        </tr>
                                        <tr>
                                            <th colspan="5" class="text-right">
                                                Tax: <?= number_format((float)($tax_rate ?? 0), 0) ?>(%)
                                                <?php if (!empty($so['is_faktur_z'])): ?>
                                                    <br><small class="text-muted">Faktur Z</small>
                                                <?php endif; ?>
                                            </th>
                                            <th class="text-right" id="totalTax">Rp 0</th>
                                        </tr>
                                        <tr>
                                            <th colspan="5" class="text-right">Grand Total Harga:</th>
                                            <th class="text-right" id="grandTotalHarga">Rp 0</th>
                                        </tr>
                                        <tr id="zeroPriceNoteRow" style="display: none;">
                                            <td colspan="6" class="text-right py-2 bg-light">
                                                <small class="text-info font-weight-bold">
                                                    <i class="fas fa-info-circle mr-1"></i>Faktur dengan harga Rp 0 tidak membentuk jurnal akuntansi/HPP (hanya tercatat mutasi pada kartu stok).
                                                </small>
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- Tombol -->
                <div class="row mt-2">
                    <div class="col-12 text-right d-flex flex-column flex-sm-row justify-content-sm-end">
                        <a href="<?= $faktur_back_url ?>"
                           class="btn btn-secondary mr-sm-2 mb-2 mb-sm-0">
                            <i class="fas fa-times"></i> Batal
                        </a>
                        <button type="submit" class="btn btn-success" id="btnSimpanFaktur">
                            <i class="fas fa-save"></i> Simpan Faktur Penjualan
                        </button>
                    </div>
                </div>

            </form>
        </div>
    </section>
    </div>

    <div class="modal fade" id="modalEditHarga" tabindex="-1" role="dialog" aria-labelledby="modalEditHargaLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalEditHargaLabel">Edit Harga Satuan</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="editHargaRow">
                    <input type="hidden" id="editHargaDetail">
                    <div class="form-group">
                        <label>Barang</label>
                        <input type="text" class="form-control" id="editHargaBarang" readonly>
                    </div>
                    <div class="form-group mb-0">
                        <label>Harga Satuan</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text">Rp</span>
                            </div>
                            <input type="number" class="form-control text-right" id="editHargaValue" min="0" step="0.01">
                        </div>
                    </div>
                    <div class="form-group mt-3" id="approvalStatusContainer" style="display: none;">
                        <label>Status Persetujuan Manager SC:</label>
                        <div id="approvalStatusBadge" class="p-2 rounded font-weight-bold text-center"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-warning" id="btnMintaApproval" style="display: none;">Minta Approval Manager</button>
                    <button type="button" class="btn btn-primary" id="btnSimpanHarga">Simpan Harga</button>
                </div>
            </div>
        </div>
    </div>

    <footer class="main-footer">
        <strong>Copyright &copy; 2022 <a href="https://kiu.co.id">PT.KARISMA INDOARGO UNIVERSAL</a>.</strong>
        All rights reserved.
        <div class="float-right d-none d-sm-inline-block"><b>Version</b> 1.0</div>
    </footer>
    <aside class="control-sidebar control-sidebar-dark"></aside>
</div>

<script>
$(document).ready(function () {
    function salesToast(type, message) {
        if (window.Swal) {
            Swal.fire({ toast:true, position:'top-end', icon:type || 'info', title:message || '', timer:2600, showConfirmButton:false });
        } else {
            alert(message || '');
        }
    }

    function salesConfirm(options) {
        options = options || {};
        if (window.Swal) {
            return Swal.fire({
                title: options.title || 'Konfirmasi',
                text: options.text || 'Lanjutkan proses ini?',
                icon: options.icon || 'question',
                showCancelButton: true,
                confirmButtonText: options.confirmText || 'Ya',
                cancelButtonText: 'Batal',
                confirmButtonColor: options.confirmColor || '#28a745'
            }).then(function(result){ return result.isConfirmed; });
        }
        return Promise.resolve(confirm((options.title ? options.title + '\n' : '') + (options.text || 'Lanjutkan proses ini?')));
    }

    function setButtonLoading(button, loading, text) {
        if (!button) return;
        var $btn = $(button);
        if (loading) {
            if (!$btn.data('original-html')) $btn.data('original-html', $btn.html());
            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>' + (text || 'Memproses'));
        } else {
            $btn.prop('disabled', false).html($btn.data('original-html'));
        }
    }

    function updateTanggalJatuhTempo() {
        const tanggalFaktur = $('#tanggalFaktur').val();
        const tempo = parseInt($('#jtempo').val(), 10) || 0;
        if (!tanggalFaktur) return;

        const date = new Date(tanggalFaktur + 'T00:00:00');
        date.setDate(date.getDate() + tempo);
        
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        $('#tanggalJatuhTempo').val(`${year}-${month}-${day}`);
    }

    function hitungSubtotal() {
        let totalNilaiFaktur = 0;
        let totalTax = 0;
        let grandTotalHarga = 0;

        $('.qty-faktur').each(function () {
            const row    = $(this).data('row');
            const qty    = parseFloat($(this).val()) || 0;
            const harga  = parseFloat($('.harga-satuan-input[data-row="' + row + '"]').val()) || 0;
            const disc   = parseFloat($(this).data('disc'))  || 0;
            const pajak  = parseFloat($(this).data('pajak')) || 0;

            const sub    = qty * harga;
            const afterD = sub  * (1 - disc / 100);

            grandTotalHarga += afterD;

            $('[data-row="' + row + '"].subtotal').text(
                'Rp ' + afterD.toLocaleString('id-ID', { minimumFractionDigits: 0 })
            );
        });

        const taxRate = parseFloat('<?= $tax_rate ?? 0 ?>') || 0;
        const divFactor = 1 + (taxRate / 100);

        totalNilaiFaktur = grandTotalHarga / divFactor;
        totalTax = grandTotalHarga - totalNilaiFaktur;

        $('#totalNilaiFaktur').text('Rp ' + Math.round(totalNilaiFaktur).toLocaleString('id-ID', { minimumFractionDigits: 0 }));
        $('#totalTax').text('Rp ' + Math.round(totalTax).toLocaleString('id-ID', { minimumFractionDigits: 0 }));
        $('#grandTotalHarga').text('Rp ' + Math.round(grandTotalHarga).toLocaleString('id-ID', { minimumFractionDigits: 0 }));

        if (grandTotalHarga <= 0) {
            $('#zeroPriceNoteRow').show();
        } else {
            $('#zeroPriceNoteRow').hide();
        }
    }

    function formatRupiah(value) {
        return 'Rp ' + (parseFloat(value) || 0).toLocaleString('id-ID', { minimumFractionDigits: 0 });
    }

    function setHargaButtonLoading(loading) {
        var $btn = $('#btnSimpanHarga');
        if (loading) {
            if (!$btn.data('original-html')) $btn.data('original-html', $btn.html());
            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>Menyimpan');
        } else {
            $btn.prop('disabled', false).html($btn.data('original-html') || 'Simpan Harga');
        }
    }

    // Hitung saat pertama kali dan saat nilai berubah
    updateTanggalJatuhTempo();
    $('#tanggalFaktur, #jtempo').on('change', updateTanggalJatuhTempo);
 
    hitungSubtotal();

    const isManagerSc = <?= in_array($jobdesk, ['MNGSC', 'MANAGER SC', 'MANAGERSC', 'ADMIN'], true) ? 'true' : 'false' ?>;
    let soApprovals = [];
    let originalPrices = {};

    function fetchApprovals() {
        $.ajax({
            url: "<?= base_url('sales_order/admin_sc/get_approval_status/' . $so['id_so']) ?>",
            type: "GET",
            dataType: "JSON",
            success: function(res) {
                if (res && res.msg === 'success') {
                    soApprovals = res.data || [];
                    updatePriceUIWithApprovals();
                }
            }
        });
    }

    function updatePriceUIWithApprovals() {
        $('.approval-badge-inline').remove();
        
        soApprovals.forEach(function(app) {
            let rowBtn = $('.btn-edit-harga[data-detail="' + app.id_so_detail + '"]');
            if (rowBtn.length) {
                let badgeHtml = '';
                if (app.status === 'pending') {
                    badgeHtml = '<span class="badge badge-warning approval-badge-inline ml-2"><i class="fas fa-hourglass-half mr-1"></i>Menunggu Persetujuan Manager (Rp ' + parseFloat(app.harga_baru).toLocaleString('id-ID') + ')</span>';
                } else if (app.status === 'approved') {
                    badgeHtml = '<span class="badge badge-success approval-badge-inline ml-2"><i class="fas fa-check mr-1"></i>Disetujui Manager (Rp ' + parseFloat(app.harga_baru).toLocaleString('id-ID') + ')</span>';
                    let row = rowBtn.data('row');
                    $('.harga-satuan-input[data-row="' + row + '"]').val(app.harga_baru);
                    $('.harga-satuan-text[data-row="' + row + '"]').text(formatRupiah(app.harga_baru));
                } else if (app.status === 'rejected') {
                    badgeHtml = '<span class="badge badge-danger approval-badge-inline ml-2"><i class="fas fa-times mr-1"></i>Ditolak (Rp ' + parseFloat(app.harga_baru).toLocaleString('id-ID') + ')</span>';
                }
                rowBtn.closest('div').after(badgeHtml);
            }
        });
        hitungSubtotal();
    }

    fetchApprovals();

    $(document).on('click', '.btn-remove-item', function() {
        if ($('.btn-remove-item').length <= 1) {
            salesToast('warning', 'Faktur harus berisi minimal 1 item.');
            return;
        }
        $(this).closest('tr').remove();
        hitungSubtotal();
    });

    $(document).on('click', '.btn-edit-harga', function() {
        const row = $(this).data('row');
        const idSoDetail = $(this).data('detail');
        const currentHarga = $('.harga-satuan-input[data-row="' + row + '"]').val() || 0;
        
        if (originalPrices[idSoDetail] === undefined) {
            originalPrices[idSoDetail] = parseFloat(currentHarga);
        }
        
        $('#editHargaRow').val(row);
        $('#editHargaDetail').val(idSoDetail);
        $('#editHargaBarang').val($(this).data('barang') || '');
        $('#editHargaValue').val(currentHarga);
        
        let approval = soApprovals.find(x => parseInt(x.id_so_detail) === parseInt(idSoDetail));
        
        $('#approvalStatusContainer').hide();
        $('#btnMintaApproval').hide();
        $('#btnSimpanHarga').show();
        $('#editHargaValue').prop('readonly', false);
        
        if (!isManagerSc) {
            if (approval) {
                $('#approvalStatusContainer').show();
                let badge = $('#approvalStatusBadge');
                badge.removeClass('bg-warning bg-success bg-danger text-white text-dark');
                
                if (approval.status === 'pending') {
                    badge.addClass('bg-warning text-dark').text('Menunggu Persetujuan Manager (Rp ' + parseFloat(approval.harga_baru).toLocaleString('id-ID') + ')');
                    $('#editHargaValue').val(approval.harga_baru);
                    $('#editHargaValue').prop('readonly', true);
                    $('#btnSimpanHarga').hide();
                } else if (approval.status === 'approved') {
                    badge.addClass('bg-success text-white').text('Telah Disetujui Manager (Rp ' + parseFloat(approval.harga_baru).toLocaleString('id-ID') + ')');
                    $('#editHargaValue').val(approval.harga_baru);
                    $('#editHargaValue').prop('readonly', true);
                } else if (approval.status === 'rejected') {
                    badge.addClass('bg-danger text-white').text('Ditolak Manager (Rp ' + parseFloat(approval.harga_baru).toLocaleString('id-ID') + ')');
                }
            }
        }
        
        $('#modalEditHarga').modal('show');
    });

    $('#modalEditHarga').on('shown.bs.modal', function() {
        $('#editHargaValue').trigger('focus').trigger('select');
    });

    $(document).on('input change', '#editHargaValue', function() {
        if (isManagerSc) return;
        
        const idSoDetail = $('#editHargaDetail').val();
        const enteredVal = parseFloat($(this).val()) || 0;
        const origVal = originalPrices[idSoDetail];
        
        let approval = soApprovals.find(x => parseInt(x.id_so_detail) === parseInt(idSoDetail) && parseFloat(x.harga_baru) === enteredVal);
        
        if (Math.abs(enteredVal - origVal) < 0.01) {
            $('#btnMintaApproval').hide();
            $('#btnSimpanHarga').show();
            $('#approvalStatusContainer').hide();
        } else if (approval && approval.status === 'approved') {
            $('#btnMintaApproval').hide();
            $('#btnSimpanHarga').show();
            $('#approvalStatusContainer').show().find('#approvalStatusBadge').removeClass().addClass('p-2 rounded font-weight-bold text-center bg-success text-white').text('Telah Disetujui Manager (Rp ' + enteredVal.toLocaleString('id-ID') + ')');
        } else {
            $('#btnSimpanHarga').hide();
            $('#btnMintaApproval').show();
            if (approval && approval.status === 'pending') {
                $('#approvalStatusContainer').show().find('#approvalStatusBadge').removeClass().addClass('p-2 rounded font-weight-bold text-center bg-warning text-dark').text('Menunggu Persetujuan Manager (Rp ' + enteredVal.toLocaleString('id-ID') + ')');
                $('#btnMintaApproval').hide();
            } else if (approval && approval.status === 'rejected') {
                $('#approvalStatusContainer').show().find('#approvalStatusBadge').removeClass().addClass('p-2 rounded font-weight-bold text-center bg-danger text-white').text('Ditolak Manager (Rp ' + enteredVal.toLocaleString('id-ID') + ')');
            } else {
                $('#approvalStatusContainer').hide();
            }
        }
    });

    $('#btnMintaApproval').on('click', function() {
        const idSoDetail = $('#editHargaDetail').val();
        const harga = parseFloat($('#editHargaValue').val()) || 0;
        if (harga <= 0) {
            salesToast('error', 'Harga satuan harus lebih dari 0.');
            return;
        }
        if (!idSoDetail) {
            salesToast('error', 'Data item SO tidak valid.');
            return;
        }
        
        var $btn = $(this);
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>Mengirim');
        
        $.ajax({
            url: "<?= base_url('sales_order/admin_sc/minta_approval_harga/' . $so['id_so']) ?>",
            type: "POST",
            dataType: "JSON",
            data: {
                id_so_detail: idSoDetail,
                harga: harga
            },
            success: function(response) {
                if (response && response.msg === 'success') {
                    salesToast('success', response.message);
                    $('#modalEditHarga').modal('hide');
                    fetchApprovals();
                } else {
                    salesToast('error', (response && response.message) || 'Gagal mengajukan persetujuan.');
                }
            },
            error: function(xhr, status, error) {
                salesToast('error', 'Terjadi kesalahan: ' + error);
            },
            complete: function() {
                $btn.prop('disabled', false).html('Minta Approval Manager');
            }
        });
    });

    $('#btnSimpanHarga').on('click', function() {
        const row = $('#editHargaRow').val();
        const idSoDetail = $('#editHargaDetail').val();
        const harga = parseFloat($('#editHargaValue').val()) || 0;
        if (harga <= 0) {
            salesToast('error', 'Harga satuan harus lebih dari 0.');
            return;
        }
        if (!idSoDetail) {
            salesToast('error', 'Data item SO tidak valid.');
            return;
        }

        setHargaButtonLoading(true);
        $.ajax({
            url: "<?= base_url('sales_order/admin_sc/update_harga_faktur/' . $so['id_so']) ?>",
            type: "POST",
            dataType: "JSON",
            data: {
                id_so_detail: idSoDetail,
                harga: harga
            },
            success: function(response) {
                if (!response || response.msg !== 'success') {
                    salesToast('error', (response && response.message) || 'Gagal menyimpan harga.');
                    return;
                }

                const savedHarga = parseFloat(response.harga) || harga;
                const $hargaInput = $('.harga-satuan-input[data-row="' + row + '"]');
                const $hargaText = $('.harga-satuan-text[data-row="' + row + '"]');
                const plVal = (response.harga_pricelist !== undefined && response.harga_pricelist !== null)
                    ? parseFloat(response.harga_pricelist)
                    : parseFloat($hargaInput.data('pricelist') || 0);
                const isBelowPl = response.is_below_pricelist !== undefined
                    ? parseInt(response.is_below_pricelist, 10) === 1
                    : (plVal > 0 && savedHarga > 0 && (savedHarga + 0.0001) < plVal);

                $hargaInput.val(savedHarga);
                $hargaText.text(formatRupiah(savedHarga))
                    .toggleClass('text-danger font-weight-bold', isBelowPl);
                $('.pricelist-below-label[data-row="' + row + '"]')
                    .toggleClass('d-block', isBelowPl)
                    .toggleClass('d-none', !isBelowPl);
                $('.pricelist-ref-label[data-row="' + row + '"]')
                    .toggleClass('d-block', !isBelowPl && plVal > 0)
                    .toggleClass('d-none', isBelowPl || plVal <= 0);
                hitungSubtotal();
                $('#modalEditHarga').modal('hide');
                salesToast('success', response.message || 'Harga SO berhasil diperbarui.');
                fetchApprovals();
            },
            error: function(xhr, status, error) {
                salesToast('error', 'Terjadi kesalahan: ' + error);
            },
            complete: function() {
                setHargaButtonLoading(false);
            }
        });
    });
    $(document).on('focus', '#editHargaValue', function() {
        this.select();
    });
    $('#formFaktur').on('keydown', 'input, select, textarea', function(e) {
        if (e.key !== 'Enter' || $(this).is('textarea')) return;
        e.preventDefault();
        const focusables = $('#formFaktur')
            .find('input:not([type="hidden"]), select, textarea, button')
            .filter(':visible:not(:disabled)');
        const idx = focusables.index(this);
        if (idx >= 0 && idx < focusables.length - 1) {
            focusables.eq(idx + 1).focus();
        } else {
            $('#btnSimpanFaktur').focus();
        }
    });
    let fakturSubmitConfirmed = false;

    // Validasi sebelum submit
    $('#formFaktur').on('submit', function (e) {
        hitungSubtotal();
        let adaQty = false;
        let adaMelewati = false;
        let hargaTidakValid = false;

        // Cek apakah ada harga yang masih pending approval
        let adaPending = false;
        if (typeof soApprovals !== 'undefined' && soApprovals.length > 0) {
            soApprovals.forEach(function(app) {
                if (app.status === 'pending') {
                    adaPending = true;
                }
            });
        }

        if (adaPending) {
            e.preventDefault();
            salesToast('error', 'Faktur tidak dapat disimpan karena masih ada perubahan harga yang menunggu persetujuan Manager SC.');
            return;
        }

        $('.qty-faktur').each(function () {
            const qty    = parseFloat($(this).val()) || 0;
            const maxQty = parseFloat($(this).data('outstanding')) || 0;
            if (qty > 0)      adaQty = true;
            if (qty > maxQty) adaMelewati = true;
        });
        $('.harga-satuan-input').each(function () {
            if ((parseFloat($(this).val()) || 0) <= 0) {
                hargaTidakValid = true;
            }
        });

        if (!adaQty) {
            e.preventDefault();
            salesToast('warning', 'Minimal 1 item harus memiliki qty lebih dari 0.');
            return;
        }
        if (adaMelewati) {
            e.preventDefault();
            salesToast('error', 'Qty faktur tidak boleh melebihi qty outstanding.');
            return;
        }
        if (hargaTidakValid) {
            e.preventDefault();
            salesToast('error', 'Harga satuan harus lebih dari 0.');
            return;
        }

        if (!fakturSubmitConfirmed) {
            e.preventDefault();
            salesConfirm({
                title: 'Simpan Faktur?',
                text: 'Pastikan data faktur sudah benar.',
                icon: 'question',
                confirmText: 'Ya, simpan faktur',
                confirmColor: '#16a34a'
            }).then(function(ok) {
                if (!ok) return;
                fakturSubmitConfirmed = true;
                $('#formFaktur').trigger('submit');
            });
            return;
        }

        setButtonLoading(document.getElementById('btnSimpanFaktur'), true, 'Menyimpan');
    });
});
</script>
