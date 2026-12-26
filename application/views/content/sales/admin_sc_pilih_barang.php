<!-- views/content/sales/admin_sc_pilih_barang.php -->
<style>
    .tax-choice-group {
        display: inline-flex;
        gap: 4px;
    }
    .tax-choice-btn {
        border: 1px solid #ced4da;
        background: #fff;
        color: #495057;
        border-radius: 4px;
        padding: 4px 10px;
        font-size: 12px;
        font-weight: 700;
        line-height: 1.2;
        cursor: pointer;
    }
    .tax-choice-btn.active {
        border-color: #007bff;
        background: #007bff;
        color: #fff;
    }
    .tax-choice-btn:disabled {
        opacity: .55;
        cursor: not-allowed;
    }
    .tax-badge {
        display: inline-block;
        margin-top: 3px;
        padding: 2px 6px;
        border-radius: 4px;
        font-size: 10.5px;
        font-weight: 700;
    }
    .tax-badge-pajak {
        background: #e0f2fe;
        color: #0369a1;
    }
    .tax-badge-non {
        background: #f1f5f9;
        color: #475569;
    }
    tr.tax-hidden {
        display: none;
    }
    .admin-sc-table-wrap {
        max-width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        overscroll-behavior-x: contain;
        touch-action: pan-x pan-y;
    }
    .admin-sc-table-wrap table {
        min-width: 760px;
    }
    @media (max-width: 575.98px) {
        #btnLanjutFaktur {
            display: block;
            width: 100%;
        }
    }
</style>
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
                    <div class="col-sm-7">
                        <h1 class="m-0">
                            <i class="fas fa-boxes mr-2"></i> Pilih Barang Faktur
                        </h1>
                    </div>
                    <div class="col-sm-5">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="<?= base_url('dashboard') ?>">Home</a></li>
                            <li class="breadcrumb-item"><a href="<?= base_url('sales_order/admin_sc') ?>">Admin SC</a></li>
                            <li class="breadcrumb-item active"><?= htmlspecialchars($so['no_so']) ?></li>
                        </ol>
                    </div>
                </div>
                <a href="<?= base_url('sales_order/admin_sc') ?>" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left mr-1"></i> Kembali
                </a>
            </div>
        </div>

        <section class="content">
            <div class="container-fluid">
                <?php foreach (['success' => 'success', 'error' => 'danger', 'warning' => 'warning'] as $key => $cls): ?>
                    <?php if ($msg = $this->session->flashdata($key)): ?>
                        <div class="alert alert-<?= $cls ?> alert-dismissible fade show">
                            <?= $msg ?>
                            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>

                <div class="card card-outline card-primary mb-3">
                    <div class="card-header bg-primary text-white">
                        <h3 class="card-title">
                            <i class="fas fa-file-invoice mr-2"></i><?= htmlspecialchars($so['no_so']) ?>
                        </h3>
                        <div class="card-tools">
                            <?php if (($so['status'] ?? '') === 'partial'): ?>
                                <span class="badge badge-warning">Partial</span>
                            <?php else: ?>
                                <span class="badge badge-light">Siap Faktur</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="small text-muted">Customer</div>
                                <div class="font-weight-bold"><?= htmlspecialchars($so['customer_name'] ?: ($so['nama_customer'] ?? '-')) ?></div>
                            </div>
                            <div class="col-md-3">
                                <div class="small text-muted">Tanggal SO</div>
                                <div class="font-weight-bold"><?= !empty($so['tanggal_transaksi']) ? date('d/m/Y', strtotime($so['tanggal_transaksi'])) : '-' ?></div>
                            </div>
                            <div class="col-md-3">
                                <div class="small text-muted">Sales</div>
                                <div class="font-weight-bold"><?= htmlspecialchars($so['create_by'] ?? '-') ?></div>
                            </div>
                            <div class="col-md-2">
                                <div class="small text-muted">Rute</div>
                                <div class="font-weight-bold"><?= htmlspecialchars($so['kd_rute'] ?: ($so['customer_kd_rute'] ?? '-')) ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <form action="<?= base_url('sales_order/admin_sc/form_faktur/' . $so['id_so']) ?>" method="get" id="formPilihFaktur">
                    <input type="hidden" name="tax_mode" id="taxMode" value="pajak">
                    <input type="hidden" name="kelompok_filter" id="kelompokFilter" value="bkp">
                    <input type="hidden" name="tempo_filter" id="tempoFilter" value="">
                    <div class="card card-outline card-success">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-list-ul mr-1"></i> Barang Terverifikasi
                            </h3>
                            <div class="card-tools">
                                <div class="form-inline d-flex align-items-center flex-wrap">
                                    <label class="mr-2 mb-0 small font-weight-bold">Pilih Kategori Faktur</label>
                                    <div class="tax-choice-group mr-3" role="group" aria-label="Kategori Faktur">
                                        <button type="button" class="tax-choice-btn active" data-kategori="bkp">
                                            BKP (Pajak)
                                        </button>
                                        <button type="button" class="tax-choice-btn" data-kategori="bkps">
                                            BKPS (Non Pajak)
                                        </button>
                                        <button type="button" class="tax-choice-btn" data-kategori="dagangan">
                                            Dagangan (Non Pajak)
                                        </button>
                                        <button type="button" class="tax-choice-btn" data-kategori="promosi">
                                            Promosi (Non Pajak)
                                        </button>
                                    </div>
                                    <label class="mr-2 mb-0 small font-weight-bold">Tempo</label>
                                    <div class="tax-choice-group" id="tempoChoiceGroup" role="group" aria-label="Filter Tempo"></div>
                                </div>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <div class="admin-sc-table-wrap">
                            <table class="table table-bordered table-hover table-sm mb-0">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Barang</th>
                                        <th class="text-center">Tempo</th>
                                        <th>Lot / Exp</th>
                                        <th class="text-right">Harga</th>
                                        <th class="text-right">Qty</th>
                                        <th>Catatan Verifikasi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                     <?php foreach ($details as $detail):
                                         $available = (float)($detail['qty_available_faktur'] ?? 0);
                                         $kd_barang = trim((string)($detail['kd_barang'] ?? ''));
                                         $first_char = strtoupper(substr($kd_barang, 0, 1));
                                         $desc = strtoupper(trim((string)($detail['kelompok_dagang_deskripsi'] ?? '')));
                                         $is_bkps = (strpos($desc, 'BKPS') !== false);

                                         $isi = max(1, (int)($detail['isi_per_box'] ?? 1));
                                         $box = floor($available / $isi);
                                         $pcs = fmod($available, $isi);

                                         $item_category = 'other';
                                         $is_pajak_item = false;
                                         if ($first_char === 'Z') {
                                             $item_category = 'promosi';
                                             $is_pajak_item = false;
                                         } elseif ($first_char === 'A') {
                                             $item_category = 'dagangan';
                                             $is_pajak_item = false;
                                         } elseif ($first_char === 'Q') {
                                             if ($is_bkps) {
                                                 $item_category = 'bkps';
                                                 $is_pajak_item = false;
                                             } else {
                                                 $item_category = 'bkp';
                                                 $is_pajak_item = true;
                                             }
                                         }
                                         
                                         $badge_color = '#17a2b8'; // default blue
                                         if ($item_category === 'bkps') {
                                             $badge_color = '#f0ad4e'; // yellow/orange
                                         } elseif ($item_category === 'promosi') {
                                             $badge_color = '#dc3545'; // red
                                         } elseif ($item_category === 'dagangan') {
                                             $badge_color = '#28a745'; // green
                                         }
                                         $item_tempo = (int)($detail['tempo_hari'] ?? 30);
                                         $item_tempo_master = (int)($detail['tempo_master_hari'] ?? $item_tempo);
                                     ?>
                                         <tr data-kategori="<?= $item_category ?>" data-tempo="<?= $item_tempo ?>">
                                             <td>
                                                 <strong><?= htmlspecialchars($detail['nama_barang']) ?></strong>
                                                 <br><small class="text-muted"><?= htmlspecialchars($kd_barang) ?></small>
                                                 <br><span class="tax-badge <?= $is_pajak_item ? 'tax-badge-pajak' : 'tax-badge-non' ?>">
                                                     <?= $is_pajak_item ? 'Pajak 11%' : 'Non Pajak' ?>
                                                 </span>
                                                 <span class="tax-badge" style="color: #fff; background-color: <?= $badge_color ?>;">
                                                     <?= strtoupper($item_category) ?>
                                                 </span>
                                             </td>
                                             <td class="text-center align-middle">
                                                 <span class="badge <?= $item_tempo <= 0 ? 'badge-success' : ($item_tempo <= 30 ? 'badge-info' : ($item_tempo <= 60 ? 'badge-danger' : 'badge-dark')) ?>">
                                                     <?= $item_tempo ?> hari
                                                 </span>
                                                 <?php if (empty($so['is_test_market']) && $item_tempo !== $item_tempo_master): ?>
                                                     <br><small class="text-warning font-weight-bold">Master: <?= $item_tempo_master ?> hari</small>
                                                 <?php endif; ?>
                                             </td>
                                             <td>
                                                 <small>
                                                     <?php if (!empty($detail['no_lot'])): ?>
                                                         Lot: <code><?= htmlspecialchars($detail['no_lot']) ?></code><br>
                                                     <?php endif; ?>
                                                     Exp: <?= !empty($detail['expired_date']) ? date('d/m/Y', strtotime($detail['expired_date'])) : '-' ?>
                                                 </small>
                                             </td>
                                             <?php
                                                 $is_below_pl = !empty($detail['is_below_pricelist']);
                                                 $harga_pl = isset($detail['harga_pricelist']) ? (float)$detail['harga_pricelist'] : 0.0;
                                             ?>
                                             <td class="text-right">
                                                 <span class="<?= $is_below_pl ? 'text-danger font-weight-bold' : '' ?>">
                                                     Rp <?= number_format((float)($detail['hrg_satuan'] ?? 0), 0, ',', '.') ?>
                                                 </span>
                                                 <?php if ($is_below_pl): ?>
                                                     <br><small class="text-danger font-weight-bold"><i class="fas fa-exclamation-circle mr-1"></i>Di bawah pricelist<?= $harga_pl > 0 ? ' (Rp ' . number_format($harga_pl, 0, ',', '.') . ')' : '' ?></small>
                                                 <?php elseif ($harga_pl > 0): ?>
                                                     <br><small class="text-muted">PL: Rp <?= number_format($harga_pl, 0, ',', '.') ?></small>
                                                 <?php endif; ?>
                                             </td>
                                             <td class="text-right font-weight-bold text-success">
                                                 <?php if ($box > 0): ?>
                                                     <?= (int)$box ?> box
                                                 <?php endif; ?>
                                                 <?php if ($pcs > 0): ?>
                                                     <?= ($box > 0 ? ' + ' : '') . (int)$pcs . ' pcs' ?>
                                                 <?php endif; ?>
                                                 <?php if ($box == 0 && $pcs == 0): ?>
                                                     <?= number_format($available, 0) ?> pcs
                                                 <?php endif; ?>
                                                 <?php if ($isi > 1 && $box > 0): ?>
                                                     <br><small class="text-muted">(<?= number_format($available, 0) ?> pcs)</small>
                                                 <?php endif; ?>
                                             </td>
                                             <td>
                                                 <?= !empty($detail['verifikasi_loading_note'])
                                                     ? htmlspecialchars($detail['verifikasi_loading_note'])
                                                     : '<span class="text-muted">-</span>' ?>
                                             </td>
                                         </tr>
                                     <?php endforeach; ?>
                                </tbody>
                            </table>
                            </div>
                        </div>
                    </div>

                    <div class="text-right mt-2">
                        <button type="submit" class="btn btn-success" id="btnLanjutFaktur" disabled>
                            <i class="fas fa-file-invoice-dollar mr-1"></i> Fakturkan Barang Sesuai Jenis
                        </button>
                    </div>
                </form>
            </div>
        </section>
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
    function activeKategori() {
        return $('#kelompokFilter').val() || 'bkp';
    }

    function activeTempo() {
        return $('#tempoFilter').val();
    }

    // Menyusun tombol pilihan tempo sesuai barang yang tersedia di kategori aktif
    function renderTempoButtons(kategori) {
        var tempos = [];
        $('tbody tr[data-kategori="' + kategori + '"]').each(function () {
            var t = String($(this).data('tempo'));
            if (tempos.indexOf(t) === -1) tempos.push(t);
        });
        tempos.sort(function (a, b) { return parseInt(a, 10) - parseInt(b, 10); });

        var currentTempo = $('#tempoFilter').val();
        if (tempos.length && tempos.indexOf(String(currentTempo)) === -1) {
            currentTempo = tempos[0];
            $('#tempoFilter').val(currentTempo);
        } else if (!tempos.length) {
            currentTempo = '';
            $('#tempoFilter').val('');
        }

        var $group = $('#tempoChoiceGroup').empty();
        if (!tempos.length) {
            $group.append('<span class="text-muted small">-</span>');
            return;
        }
        tempos.forEach(function (t) {
            var $btn = $('<button type="button" class="tax-choice-btn"></button>')
                .attr('data-tempo', t)
                .text(t + ' Hari')
                .toggleClass('active', String(t) === String(currentTempo));
            $group.append($btn);
        });
    }

    function applyFilters() {
        var kategori = activeKategori();
        renderTempoButtons(kategori);
        var tempo = activeTempo();

        // Update button states
        $('.tax-choice-btn[data-kategori]')
            .removeClass('active')
            .filter('[data-kategori="' + kategori + '"]')
            .addClass('active');

        $('tbody tr[data-kategori]').each(function () {
            var matchKat = $(this).data('kategori') === kategori;
            var matchTempo = tempo === '' || String($(this).data('tempo')) === String(tempo);
            $(this).toggleClass('tax-hidden', !(matchKat && matchTempo));
        });

        updateButton();
    }

    function updateButton() {
        var visibleRows = $('tbody tr[data-kategori]:not(.tax-hidden)').length;
        $('#btnLanjutFaktur').prop('disabled', visibleRows < 1);
    }

    $(document).on('click', '#tempoChoiceGroup .tax-choice-btn[data-tempo]', function () {
        $('#tempoFilter').val(String($(this).data('tempo')));
        applyFilters();
    });

    $('.tax-choice-btn[data-kategori]').on('click', function () {
        var kat = $(this).data('kategori');
        $('#kelompokFilter').val(kat);
        
        // Set taxMode automatically based on kategori
        if (kat === 'bkp') {
            $('#taxMode').val('pajak');
        } else {
            $('#taxMode').val('non_pajak');
        }
        
        applyFilters();
    });

    $('#formPilihFaktur').on('submit', function (e) {
        var $visible = $('tbody tr[data-kategori]:not(.tax-hidden)');
        if ($visible.length < 1) {
            e.preventDefault();
            alert('Tidak ada barang untuk kategori dan tempo yang dipilih.');
            return;
        }
        var tempos = {};
        $visible.each(function () {
            tempos[String($(this).data('tempo'))] = true;
        });
        if (Object.keys(tempos).length > 1) {
            e.preventDefault();
            alert('Barang dengan tempo berbeda tidak boleh dijadikan dalam 1 faktur.');
        }
    });

    applyFilters();
});
</script>
